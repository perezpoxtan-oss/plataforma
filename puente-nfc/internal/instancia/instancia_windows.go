//go:build windows

package instancia

import (
	"errors"

	"golang.org/x/sys/windows"
)

var mutex windows.Handle

func tomar() bool {
	nombre, err := windows.UTF16PtrFromString(`Local\SmartCentinelLectorNFC`)
	if err != nil {
		return true
	}
	h, err := windows.CreateMutex(nil, false, nombre)
	if errors.Is(err, windows.ERROR_ALREADY_EXISTS) {
		if h != 0 {
			windows.CloseHandle(h)
		}
		return false
	}
	mutex = h // se libera al cerrar el programa
	return true
}
