//go:build !windows && !darwin

package inicio

import "errors"

func activo() bool         { return false }
func activar(string) error { return errors.New("sistema no soportado") }
func desactivar() error    { return nil }
