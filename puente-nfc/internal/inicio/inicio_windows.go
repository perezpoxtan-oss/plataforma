//go:build windows

package inicio

import (
	"errors"

	"golang.org/x/sys/windows/registry"
)

const clave = `Software\Microsoft\Windows\CurrentVersion\Run`

func activo() bool {
	k, err := registry.OpenKey(registry.CURRENT_USER, clave, registry.QUERY_VALUE)
	if err != nil {
		return false
	}
	defer k.Close()
	_, _, err = k.GetStringValue(NombreWindows)
	return err == nil
}

func activar(exe string) error {
	k, _, err := registry.CreateKey(registry.CURRENT_USER, clave, registry.SET_VALUE)
	if err != nil {
		return err
	}
	defer k.Close()
	return k.SetStringValue(NombreWindows, `"`+exe+`"`)
}

func desactivar() error {
	k, err := registry.OpenKey(registry.CURRENT_USER, clave, registry.SET_VALUE)
	if err != nil {
		return err
	}
	defer k.Close()
	if err := k.DeleteValue(NombreWindows); err != nil && !errors.Is(err, registry.ErrNotExist) {
		return err
	}
	return nil
}
