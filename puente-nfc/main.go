// Lector NFC para computadora (puente): lee el número de serie (UID) de las
// tarjetas y etiquetas que se acercan a un lector NFC USB (PC/SC, p. ej. ACS
// ACR1252U) y lo escribe donde esté el cursor, seguido de Enter, como un
// lector tipo teclado. Vive como ícono junto al reloj (Windows) o en la barra
// de menú (Mac).
//
// Sin red, sin servicios escuchando y sin telemetría. Ver docs/tecnico/puente-nfc.md.
package main

import (
	"context"
	"fmt"
	"os"
	"path/filepath"
	"runtime"
	"strings"
	"sync"
	"time"

	"fyne.io/systray"

	"puentenfc/iconos"
	"puentenfc/internal/aviso"
	"puentenfc/internal/config"
	"puentenfc/internal/inicio"
	"puentenfc/internal/instancia"
	"puentenfc/internal/lector"
	"puentenfc/internal/rebote"
	"puentenfc/internal/registro"
	"puentenfc/internal/teclado"
	"puentenfc/internal/uid"
)

// version la pone la compilación (-ldflags "-X main.version=…"): la misma de la plataforma.
var version = "desarrollo"

const nombre = "Lector NFC Smart Centinel"

func init() {
	// La bandeja (sobre todo en Mac) debe correr en el hilo principal
	runtime.LockOSThread()
}

type app struct {
	mu        sync.Mutex
	rutas     config.Rutas
	cfg       config.Config
	pausado   bool
	lectores  []string
	problema  string
	permiso   bool // Mac: permiso de Accesibilidad
	reg       *registro.Registro
	rebote    *rebote.Control
	cancelar  context.CancelFunc
	mEstado   *systray.MenuItem
	mPermiso  *systray.MenuItem
	formatos  map[uid.Formato]*systray.MenuItem
	sufijos   map[uid.Sufijo]*systray.MenuItem
	mPausa    *systray.MenuItem
	mInicio   *systray.MenuItem
	primeraVz bool
}

func main() {
	if !instancia.Tomar() {
		aviso.Mostrar(nombre, "El lector NFC ya está abierto.\n\nBúscalo en el ícono junto al reloj (Windows) o en la barra de menú (Mac).")
		return
	}
	a := &app{rebote: rebote.Nuevo(), permiso: true}
	if dir, err := registro.Carpeta(config.Carpeta); err == nil {
		a.reg, _ = registro.Abrir(dir)
	}
	a.reg.Anotar("Inicio · versión %s · %s/%s", version, runtime.GOOS, runtime.GOARCH)
	var err error
	if a.rutas, err = config.RutasDelSistema(); err != nil {
		a.reg.Anotar("Configuración: %v", err)
	}
	_, errUsuario := os.Stat(a.rutas.Usuario)
	a.primeraVz = a.rutas.Usuario != "" && os.IsNotExist(errUsuario)
	if a.cfg, err = config.Cargar(a.rutas); err != nil {
		a.reg.Anotar("Configuración: %v (se usa la predeterminada)", err)
	}
	systray.Run(a.listo, a.salir)
}

func (a *app) listo() {
	systray.SetTooltip(nombre)
	a.iconos(false)

	a.mEstado = systray.AddMenuItem("Buscando lectores…", "")
	a.mEstado.Disable()
	a.mPermiso = systray.AddMenuItem("Dar permiso de Accesibilidad…", "Sin este permiso, macOS no deja escribir")
	a.mPermiso.Hide()
	systray.AddSeparator()

	mFormato := systray.AddMenuItem("Formato del número", "")
	a.formatos = map[uid.Formato]*systray.MenuItem{}
	for _, f := range uid.Formatos {
		a.formatos[f] = mFormato.AddSubMenuItemCheckbox(f.Nombre(), "", f == a.cfg.Formato)
	}
	mSufijo := systray.AddMenuItem("Al terminar, teclear", "")
	a.sufijos = map[uid.Sufijo]*systray.MenuItem{}
	for _, s := range uid.Sufijos {
		a.sufijos[s] = mSufijo.AddSubMenuItemCheckbox(s.Nombre(), "", s == a.cfg.Sufijo)
	}
	a.mPausa = systray.AddMenuItemCheckbox("Pausar", "No escribir nada hasta quitar la pausa", false)
	a.mInicio = systray.AddMenuItemCheckbox("Iniciar con el sistema", "Abrir el lector NFC al entrar a la computadora", inicio.Activo())
	systray.AddSeparator()
	mRegistro := systray.AddMenuItem("Abrir carpeta del registro", "")
	mAcerca := systray.AddMenuItem("Acerca de", "")
	mSalir := systray.AddMenuItem("Salir", "")

	// La primera vez se enciende «Iniciar con el sistema» (se puede apagar en el menú)
	if a.primeraVz {
		if err := config.Guardar(a.rutas, a.cfg); err != nil {
			a.reg.Anotar("No se pudo guardar la configuración: %v", err)
		}
		if exe, err := ejecutable(); err == nil && !inicio.Activo() {
			if err := inicio.Activar(exe); err == nil {
				a.mInicio.Check()
				a.reg.Anotar("Iniciar con el sistema: encendido (primera vez)")
			} else {
				a.reg.Anotar("Iniciar con el sistema: %v", err)
			}
		}
	}

	for f, m := range a.formatos {
		go func(f uid.Formato, m *systray.MenuItem) {
			for range m.ClickedCh {
				a.cambiar(func(c *config.Config) { c.Formato = f })
			}
		}(f, m)
	}
	for s, m := range a.sufijos {
		go func(s uid.Sufijo, m *systray.MenuItem) {
			for range m.ClickedCh {
				a.cambiar(func(c *config.Config) { c.Sufijo = s })
			}
		}(s, m)
	}
	go func() {
		for range a.mPausa.ClickedCh {
			a.mu.Lock()
			a.pausado = !a.pausado
			p := a.pausado
			a.mu.Unlock()
			if p {
				a.mPausa.Check()
			} else {
				a.mPausa.Uncheck()
			}
			a.reg.Anotar("Pausa: %v", p)
			a.refrescar()
		}
	}()
	go func() {
		for range a.mInicio.ClickedCh {
			a.alternarInicio()
		}
	}()
	go func() {
		for range a.mPermiso.ClickedCh {
			teclado.Permitido(true)
			_ = aviso.Abrir("x-apple.systempreferences:com.apple.preference.security?Privacy_Accessibility")
		}
	}()
	go func() {
		for range mRegistro.ClickedCh {
			if a.reg != nil {
				_ = aviso.Abrir(filepath.Dir(a.reg.Ruta()))
			}
		}
	}()
	go func() {
		for range mAcerca.ClickedCh {
			go a.acercaDe()
		}
	}()
	go func() {
		<-mSalir.ClickedCh
		systray.Quit()
	}()

	// Mac: el permiso de Accesibilidad (la primera vez macOS muestra su aviso)
	if runtime.GOOS == "darwin" {
		a.mu.Lock()
		a.permiso = teclado.Permitido(true)
		a.mu.Unlock()
		go func() {
			for range time.Tick(3 * time.Second) {
				p := teclado.Permitido(false)
				a.mu.Lock()
				cambio := p != a.permiso
				a.permiso = p
				a.mu.Unlock()
				if cambio {
					a.reg.Anotar("Permiso de Accesibilidad: %v", p)
					a.refrescar()
				}
			}
		}()
	}

	ctx, cancelar := context.WithCancel(context.Background())
	a.cancelar = cancelar
	go lector.Vigilar(ctx, lector.Opciones{
		Rebote: a.rebote,
		Ignorar: func(n string) bool {
			a.mu.Lock()
			defer a.mu.Unlock()
			return a.cfg.IgnorarLector(n)
		},
		AlLeer: a.alLeer,
		AlCambiar: func(l []string, problema string) {
			a.mu.Lock()
			a.lectores, a.problema = l, problema
			a.mu.Unlock()
			a.refrescar()
		},
		Anotar: a.reg.Anotar,
	})
	a.refrescar()
}

func (a *app) salir() {
	if a.cancelar != nil {
		a.cancelar()
	}
	a.reg.Anotar("Salir")
}

// alLeer recibe cada tarjeta nueva y la escribe.
func (a *app) alLeer(lector string, u []byte, err error) {
	if err != nil {
		a.rebote.Leida(lector, "")
		a.reg.Anotar("No se pudo leer la tarjeta en %s: %v", lector, err)
		return
	}
	a.mu.Lock()
	cfg, pausado, permiso := a.cfg, a.pausado, a.permiso
	a.mu.Unlock()
	texto, err := uid.Formatear(u, cfg.Formato)
	if err != nil {
		a.rebote.Leida(lector, "")
		a.reg.Anotar("No se pudo leer la tarjeta en %s: %v", lector, err)
		return
	}
	if pausado {
		a.rebote.Ignorar(lector)
		a.reg.Anotar("Tarjeta en %s sin escribir (en pausa)", lector)
		return
	}
	if !a.rebote.Leida(lector, texto) {
		a.reg.Anotar("Tarjeta %s en %s: la misma de hace un momento, no se repite", uid.Ocultar(texto), lector)
		return
	}
	if !permiso {
		a.reg.Anotar("Tarjeta %s en %s sin escribir: falta el permiso de Accesibilidad", uid.Ocultar(texto), lector)
		return
	}
	if err := teclado.Escribir(texto, cfg.Sufijo); err != nil {
		a.reg.Anotar("Tarjeta %s en %s sin escribir: %v", uid.Ocultar(texto), lector, err)
		return
	}
	a.reg.Anotar("Tarjeta %s escrita (%d bytes, %s) desde %s", uid.Ocultar(texto), len(u), cfg.Formato, lector)
}

func (a *app) cambiar(f func(*config.Config)) {
	a.mu.Lock()
	f(&a.cfg)
	a.cfg = a.cfg.Normalizar()
	cfg := a.cfg
	a.mu.Unlock()
	for k, m := range a.formatos {
		if k == cfg.Formato {
			m.Check()
		} else {
			m.Uncheck()
		}
	}
	for k, m := range a.sufijos {
		if k == cfg.Sufijo {
			m.Check()
		} else {
			m.Uncheck()
		}
	}
	if err := config.Guardar(a.rutas, cfg); err != nil {
		a.reg.Anotar("No se pudo guardar la configuración: %v", err)
	}
	a.reg.Anotar("Configuración: formato %s, al terminar %s", cfg.Formato, cfg.Sufijo)
}

func (a *app) alternarInicio() {
	if inicio.Activo() {
		if err := inicio.Desactivar(); err != nil {
			a.reg.Anotar("Iniciar con el sistema: %v", err)
			go aviso.Mostrar(nombre, "No se pudo apagar «Iniciar con el sistema»: "+err.Error())
		}
	} else {
		exe, err := ejecutable()
		if err == nil {
			err = inicio.Activar(exe)
		}
		if err != nil {
			a.reg.Anotar("Iniciar con el sistema: %v", err)
			go aviso.Mostrar(nombre, "No se pudo encender «Iniciar con el sistema»: "+err.Error())
		}
	}
	if inicio.Activo() {
		a.mInicio.Check()
	} else {
		a.mInicio.Uncheck()
	}
	a.reg.Anotar("Iniciar con el sistema: %v", inicio.Activo())
}

func (a *app) acercaDe() {
	ruta := "—"
	if a.reg != nil {
		ruta = a.reg.Ruta()
	}
	aviso.Mostrar("Acerca de", fmt.Sprintf("%s\nVersión %s\n\n"+
		"Lee el número de las tarjetas y etiquetas NFC en lectores USB (PC/SC) y lo escribe donde esté el cursor.\n\n"+
		"No usa internet, no abre puertos y no guarda datos de las personas.\n\nRegistro: %s", nombre, version, ruta))
}

// texto del estado e ícono según la situación.
func (a *app) refrescar() {
	a.mu.Lock()
	lectores, problema, pausado, permiso := a.lectores, a.problema, a.pausado, a.permiso
	a.mu.Unlock()
	var estado string
	activo := false
	switch {
	case problema != "":
		estado = problema
	case !permiso:
		estado = "Falta permiso de Accesibilidad"
	case pausado:
		estado = "En pausa"
	case len(lectores) == 0:
		estado = "Sin lector"
	case len(lectores) == 1:
		estado, activo = "Lector listo: "+lectores[0], true
	default:
		estado, activo = fmt.Sprintf("Lectores listos (%d): %s", len(lectores), strings.Join(lectores, "; ")), true
	}
	if len([]rune(estado)) > 80 {
		estado = string([]rune(estado)[:79]) + "…"
	}
	if a.mEstado != nil {
		a.mEstado.SetTitle(estado)
	}
	if a.mPermiso != nil {
		if permiso {
			a.mPermiso.Hide()
		} else {
			a.mPermiso.Show()
		}
	}
	systray.SetTooltip(nombre + " · " + estado)
	a.iconos(activo)
}

func (a *app) iconos(activo bool) {
	if runtime.GOOS == "darwin" {
		if activo {
			systray.SetTemplateIcon(iconos.MacActivo, iconos.MacActivo)
		} else {
			systray.SetTemplateIcon(iconos.MacInactivo, iconos.MacInactivo)
		}
		return
	}
	if activo {
		systray.SetIcon(iconos.WindowsActivo)
	} else {
		systray.SetIcon(iconos.WindowsInactivo)
	}
}

func ejecutable() (string, error) {
	exe, err := os.Executable()
	if err != nil {
		return "", err
	}
	if r, err := filepath.EvalSymlinks(exe); err == nil {
		exe = r
	}
	return exe, nil
}
