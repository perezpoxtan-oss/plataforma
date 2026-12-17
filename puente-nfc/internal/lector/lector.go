// Package lector vigila los lectores PC/SC (los que conecte la persona, también
// los que conecte después) y lee el número de serie de cada tarjeta que llega.
package lector

import (
	"context"

	"puentenfc/internal/rebote"
)

// Opciones de Vigilar.
type Opciones struct {
	// Rebote decide cuándo leer (obligatorio).
	Rebote *rebote.Control
	// Ignorar dice si un lector se ignora por su nombre (p. ej. la ranura SAM).
	Ignorar func(nombre string) bool
	// AlLeer recibe el UID leído (o el error). Debe llamar a Rebote.Leida o
	// Rebote.Ignorar para ese lector.
	AlLeer func(lector string, u []byte, err error)
	// AlCambiar avisa la lista de lectores listos y, si no se puede usar PC/SC,
	// el problema en palabras sencillas ("" si todo bien).
	AlCambiar func(lectores []string, problema string)
	// Anotar escribe en el registro.
	Anotar func(formato string, args ...any)
}

// Vigilar corre hasta que ctx termine. Nunca se detiene por un error de un
// lector: lo anota, espera y vuelve a intentar.
func Vigilar(ctx context.Context, op Opciones) {
	if op.Ignorar == nil {
		op.Ignorar = func(string) bool { return false }
	}
	if op.AlCambiar == nil {
		op.AlCambiar = func([]string, string) {}
	}
	if op.Anotar == nil {
		op.Anotar = func(string, ...any) {}
	}
	vigilar(ctx, op)
}
