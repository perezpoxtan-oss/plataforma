//go:build windows || darwin

package lector

import (
	"context"
	"errors"
	"fmt"
	"slices"
	"time"

	"github.com/ebfe/scard"

	"puentenfc/internal/rebote"
	"puentenfc/internal/uid"
)

const (
	// Cada cuánto se revisa si se conectó o desconectó un lector.
	revision = 1 * time.Second
	// Espera antes de reintentar cuando el servicio de tarjetas no responde
	// (en Windows se apaga solo al desconectar el último lector).
	reintento = 2 * time.Second
)

func dormir(ctx context.Context, d time.Duration) bool {
	t := time.NewTimer(d)
	defer t.Stop()
	select {
	case <-ctx.Done():
		return false
	case <-t.C:
		return true
	}
}

func vigilar(ctx context.Context, op Opciones) {
	// Solo se anota cuando el error cambia: en Windows, sin lectores conectados el
	// servicio «Tarjeta inteligente» se apaga y cada reintento daría el mismo error.
	var ultimo string
	anotar := func(formato string, err error) {
		if t := fmt.Sprintf(formato, err); t != ultimo {
			op.Anotar("%s", t)
			ultimo = t
		}
	}
	for ctx.Err() == nil {
		c, err := scard.EstablishContext()
		if err != nil {
			anotar("Servicio de tarjetas (PC/SC) no disponible: %v", err)
			op.AlCambiar(nil, "")
			if !dormir(ctx, reintento) {
				return
			}
			continue
		}
		// Al cerrar el programa, Cancel despierta a GetStatusChange
		parar := context.AfterFunc(ctx, func() { _ = c.Cancel() })
		err = sesion(ctx, c, op, func() { ultimo = "" })
		parar()
		_ = c.Release()
		if ctx.Err() != nil {
			return
		}
		anotar("Servicio de tarjetas (PC/SC) reiniciado: %v", err)
		op.AlCambiar(nil, "")
		if !dormir(ctx, reintento) {
			return
		}
	}
}

// sesion vigila con un contexto PC/SC hasta que falle o se cierre el programa.
func sesion(ctx context.Context, c *scard.Context, op Opciones, listo func()) error {
	estados := map[string]scard.StateFlag{} // último estado visto de cada lector
	defer func() {
		// Con otro contexto, cada lector empieza de cero (una tarjeta ya puesta no se escribe)
		for n := range estados {
			op.Rebote.Quitar(n)
		}
	}()
	var listos []string
	avisar := func(nuevos []string) {
		if !slices.Equal(nuevos, listos) {
			for _, n := range nuevos {
				if !slices.Contains(listos, n) {
					op.Anotar("Lector conectado: %s", n)
				}
			}
			for _, n := range listos {
				if !slices.Contains(nuevos, n) {
					op.Anotar("Lector desconectado: %s", n)
				}
			}
			listos = nuevos
			op.AlCambiar(slices.Clone(nuevos), "")
		}
	}
	op.AlCambiar(nil, "")

	for ctx.Err() == nil {
		nombres, err := c.ListReaders()
		if errors.Is(err, scard.ErrNoReadersAvailable) {
			nombres, err = nil, nil
		}
		if err != nil {
			return err
		}
		var vigentes []string
		for _, n := range nombres {
			if !op.Ignorar(n) {
				vigentes = append(vigentes, n)
			}
		}
		for n := range estados {
			if !slices.Contains(vigentes, n) {
				delete(estados, n)
				op.Rebote.Quitar(n)
			}
		}
		avisar(vigentes)
		if len(vigentes) > 0 {
			listo() // ya funciona: el siguiente error se vuelve a anotar
		}
		if len(vigentes) == 0 {
			if !dormir(ctx, revision) {
				return nil
			}
			continue
		}

		rs := make([]scard.ReaderState, len(vigentes))
		for i, n := range vigentes {
			rs[i] = scard.ReaderState{Reader: n, CurrentState: estados[n]} // 0 = StateUnaware: responde al momento
		}
		err = c.GetStatusChange(rs, revision)
		switch {
		case err == nil:
		case errors.Is(err, scard.ErrTimeout):
			continue // nada cambió: revisar la lista de lectores otra vez
		case errors.Is(err, scard.ErrCancelled):
			return nil
		case errors.Is(err, scard.ErrUnknownReader), errors.Is(err, scard.ErrReaderUnavailable):
			continue // se desconectó a media espera
		default:
			// Servicio apagado o reiniciado (Windows lo apaga al quitar el último
			// lector), contexto inválido…: se abre otro contexto
			return err
		}

		for _, r := range rs {
			ev := r.EventState
			estados[r.Reader] = ev &^ scard.StateChanged
			if ev&(scard.StateUnavailable|scard.StateIgnore|scard.StateUnknown) != 0 {
				continue
			}
			presente := ev&scard.StatePresent != 0 && ev&scard.StateMute == 0
			if op.Rebote.Evento(r.Reader, presente) == rebote.Leer {
				u, err := leerUID(c, r.Reader)
				op.AlLeer(r.Reader, u, err)
			}
		}
	}
	return nil
}

// leerUID se conecta a la tarjeta y le pide su número de serie con la APDU
// estándar FF CA 00 00 00.
func leerUID(c *scard.Context, lector string) ([]byte, error) {
	card, err := c.Connect(lector, scard.ShareShared, scard.ProtocolAny)
	if err != nil {
		return nil, err
	}
	defer card.Disconnect(scard.LeaveCard)
	resp, err := card.Transmit(uid.APDUObtenerUID)
	if err != nil {
		return nil, err
	}
	return uid.DeRespuesta(resp)
}
