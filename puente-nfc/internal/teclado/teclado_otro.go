//go:build !windows && !darwin

package teclado

import (
	"errors"

	"puentenfc/internal/uid"
)

// Solo Windows y Mac (este archivo existe para compilar las pruebas en Linux).
func escribir(string, uid.Sufijo) error { return errors.New("sistema no soportado") }

func permitido(bool) bool { return false }
