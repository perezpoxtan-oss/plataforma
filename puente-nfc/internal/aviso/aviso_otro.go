//go:build !windows && !darwin

package aviso

import "errors"

func mostrar(string, string) {}

func abrir(string) error { return errors.New("sistema no soportado") }
