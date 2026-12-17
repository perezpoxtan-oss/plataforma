// Package registro escribe el archivo de registro del puente, con rotación.
//
// Sin datos personales: solo la hora, el lector y lo que pasó. El número de la
// tarjeta NUNCA se anota completo (uid.Ocultar deja ver los últimos 4).
//
//	Windows %LOCALAPPDATA%\SmartCentinelLectorNFC\registro.log
//	Mac     ~/Library/Logs/SmartCentinelLectorNFC/registro.log
//
// Al pasar de Maximo bytes, el archivo pasa a registro.log.1 (se conserva uno).
package registro

import (
	"fmt"
	"os"
	"path/filepath"
	"runtime"
	"sync"
	"time"
)

// Maximo tamaño del registro antes de rotarlo.
const Maximo = 512 * 1024

// Registro es un archivo de registro con rotación. Seguro entre gorutinas.
type Registro struct {
	mu     sync.Mutex
	ruta   string
	maximo int64
	ahora  func() time.Time
}

// Carpeta devuelve la carpeta del registro según el sistema.
func Carpeta(nombre string) (string, error) {
	if runtime.GOOS == "darwin" {
		home, err := os.UserHomeDir()
		if err != nil {
			return "", err
		}
		return filepath.Join(home, "Library", "Logs", nombre), nil
	}
	dir, err := os.UserCacheDir() // Windows: %LOCALAPPDATA%
	if err != nil {
		return "", err
	}
	return filepath.Join(dir, nombre), nil
}

// Abrir prepara el registro en la carpeta indicada.
func Abrir(carpeta string) (*Registro, error) {
	if err := os.MkdirAll(carpeta, 0o700); err != nil {
		return nil, err
	}
	return &Registro{ruta: filepath.Join(carpeta, "registro.log"), maximo: Maximo, ahora: time.Now}, nil
}

// Ruta del archivo actual.
func (r *Registro) Ruta() string { return r.ruta }

// Anotar escribe un renglón con la hora local.
func (r *Registro) Anotar(formato string, args ...any) {
	if r == nil {
		return
	}
	r.mu.Lock()
	defer r.mu.Unlock()
	if fi, err := os.Stat(r.ruta); err == nil && fi.Size() >= r.maximo {
		_ = os.Remove(r.ruta + ".1")
		_ = os.Rename(r.ruta, r.ruta+".1")
	}
	f, err := os.OpenFile(r.ruta, os.O_CREATE|os.O_WRONLY|os.O_APPEND, 0o600)
	if err != nil {
		return
	}
	defer f.Close()
	fmt.Fprintf(f, "%s %s\n", r.ahora().Format("2006-01-02 15:04:05"), fmt.Sprintf(formato, args...))
}
