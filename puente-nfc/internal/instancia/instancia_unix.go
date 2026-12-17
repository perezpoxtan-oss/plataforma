//go:build !windows

package instancia

import (
	"os"
	"path/filepath"
	"syscall"
)

var archivo *os.File

func tomar() bool {
	dir, err := os.UserConfigDir()
	if err != nil {
		return true
	}
	dir = filepath.Join(dir, "SmartCentinelLectorNFC")
	if os.MkdirAll(dir, 0o700) != nil {
		return true
	}
	f, err := os.OpenFile(filepath.Join(dir, ".abierto"), os.O_CREATE|os.O_RDWR, 0o600)
	if err != nil {
		return true
	}
	if err := syscall.Flock(int(f.Fd()), syscall.LOCK_EX|syscall.LOCK_NB); err != nil {
		f.Close()
		return false
	}
	archivo = f // el candado se suelta solo al cerrar el programa
	return true
}
