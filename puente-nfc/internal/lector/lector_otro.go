//go:build !windows && !darwin

package lector

import "context"

// Solo Windows y Mac (este archivo existe para compilar las pruebas en Linux).
func vigilar(ctx context.Context, op Opciones) {
	op.AlCambiar(nil, "Este sistema no es compatible: usa Windows o Mac")
	<-ctx.Done()
}
