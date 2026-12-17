// Package config lee y guarda la configuración del puente (config.json).
//
// Dónde se busca, en este orden:
//  1. La carpeta de configuración del usuario:
//     Windows %APPDATA%\SmartCentinelLectorNFC\config.json
//     Mac     ~/Library/Application Support/SmartCentinelLectorNFC/config.json
//  2. Si ahí no hay, config.json junto al ejecutable (para que sistemas deje
//     una configuración inicial en todas las computadoras).
//
// Lo que se cambia en el menú del ícono se guarda siempre en (1).
package config

import (
	"encoding/json"
	"errors"
	"fmt"
	"io/fs"
	"os"
	"path/filepath"
	"regexp"
	"strings"

	"puentenfc/internal/uid"
)

// Carpeta es el nombre de la carpeta del programa en las carpetas del usuario.
const Carpeta = "SmartCentinelLectorNFC"

// Config del puente.
type Config struct {
	// Formato del número: "hex" (predeterminado), "decimal" o "invertido".
	Formato uid.Formato `json:"formato"`
	// Qué se teclea al final: "enter" (predeterminado), "tab" o "nada".
	Sufijo uid.Sufijo `json:"sufijo"`
	// Palabras que, si aparecen en el nombre de un lector, hacen que se ignore
	// (p. ej. la ranura SAM del ACR1252U, que no es de tarjetas). Predeterminado: ["SAM"].
	Ignorar []string `json:"ignorar_lectores"`
}

// Predeterminada devuelve la configuración de fábrica.
func Predeterminada() Config {
	return Config{Formato: uid.Hex, Sufijo: uid.Enter, Ignorar: []string{"SAM"}}
}

// Normalizar corrige valores desconocidos a los predeterminados.
func (c Config) Normalizar() Config {
	p := Predeterminada()
	if !c.Formato.Valido() {
		c.Formato = p.Formato
	}
	if !c.Sufijo.Valido() {
		c.Sufijo = p.Sufijo
	}
	if c.Ignorar == nil {
		c.Ignorar = p.Ignorar
	}
	limpias := make([]string, 0, len(c.Ignorar))
	for _, s := range c.Ignorar {
		if s = strings.TrimSpace(s); s != "" && len(s) <= 64 {
			limpias = append(limpias, s)
		}
	}
	c.Ignorar = limpias
	return c
}

// IgnorarLector indica si el lector se ignora: alguna palabra de Ignorar aparece
// en su nombre como palabra completa («SAM» ignora «ACS ACR1252 1S CL Reader SAM 0»,
// no «Samsung»).
func (c Config) IgnorarLector(nombre string) bool {
	for _, p := range c.Ignorar {
		re, err := regexp.Compile(`(^|[^A-Za-z0-9])` + regexp.QuoteMeta(p) + `($|[^A-Za-z0-9])`)
		if err == nil && re.MatchString(nombre) {
			return true
		}
	}
	return false
}

// Rutas donde se busca (usuario, junto al ejecutable).
type Rutas struct {
	Usuario    string
	Ejecutable string
}

// RutasDelSistema calcula las rutas reales.
func RutasDelSistema() (Rutas, error) {
	var r Rutas
	dir, err := os.UserConfigDir()
	if err != nil {
		return r, fmt.Errorf("sin carpeta de configuración del usuario: %w", err)
	}
	r.Usuario = filepath.Join(dir, Carpeta, "config.json")
	if exe, err := os.Executable(); err == nil {
		r.Ejecutable = filepath.Join(filepath.Dir(exe), "config.json")
	}
	return r, nil
}

// Cargar lee la configuración; si no hay archivo, la predeterminada. Un archivo
// dañado no detiene el programa: se usa la predeterminada y se devuelve el error
// para anotarlo.
func Cargar(r Rutas) (Config, error) {
	for _, ruta := range []string{r.Usuario, r.Ejecutable} {
		if ruta == "" {
			continue
		}
		datos, err := os.ReadFile(ruta)
		if errors.Is(err, fs.ErrNotExist) {
			continue
		}
		if err != nil {
			return Predeterminada(), fmt.Errorf("no se pudo leer %s: %w", ruta, err)
		}
		c := Predeterminada()
		if err := json.Unmarshal(datos, &c); err != nil {
			return Predeterminada(), fmt.Errorf("%s no es válido: %w", ruta, err)
		}
		return c.Normalizar(), nil
	}
	return Predeterminada(), nil
}

// Guardar escribe la configuración en la carpeta del usuario (archivo temporal
// y cambio de nombre, para no dejarlo a medias).
func Guardar(r Rutas, c Config) error {
	if r.Usuario == "" {
		return errors.New("sin carpeta de configuración del usuario")
	}
	if err := os.MkdirAll(filepath.Dir(r.Usuario), 0o700); err != nil {
		return err
	}
	datos, err := json.MarshalIndent(c.Normalizar(), "", "  ")
	if err != nil {
		return err
	}
	tmp := r.Usuario + ".tmp"
	if err := os.WriteFile(tmp, append(datos, '\n'), 0o600); err != nil {
		return err
	}
	return os.Rename(tmp, r.Usuario)
}
