// Package uid convierte el número de serie (UID) de una tarjeta o etiqueta en el
// texto que el puente escribe como teclado.
//
// La plataforma reconoce el mismo chip en cualquiera de los tres formatos
// (hexadecimal, decimal y bytes invertidos): ver docs/tecnico/lector.md.
package uid

import (
	"fmt"
	"math/big"
	"strings"
)

// Formato del texto que se escribe.
type Formato string

const (
	// Hex: hexadecimal en mayúsculas, sin separadores, en el orden en que lo
	// entrega el lector (04A1B2C3D4E580). Predeterminado.
	Hex Formato = "hex"
	// Decimal: el UID como número entero (bytes en el orden del lector). Un UID
	// de 4 bytes se completa a 10 cifras, como lo imprimen la mayoría de los
	// gafetes (0012345678).
	Decimal Formato = "decimal"
	// Invertido: hexadecimal con los bytes en orden inverso (C3B2A104).
	Invertido Formato = "invertido"
)

// Formatos en el orden en que se muestran en el menú.
var Formatos = []Formato{Hex, Decimal, Invertido}

// Valido indica si f es un formato conocido.
func (f Formato) Valido() bool {
	for _, c := range Formatos {
		if f == c {
			return true
		}
	}
	return false
}

// Nombre para el menú.
func (f Formato) Nombre() string {
	switch f {
	case Decimal:
		return "Decimal (0012345678)"
	case Invertido:
		return "Bytes invertidos (C3B2A104)"
	default:
		return "Hexadecimal (04A1B2C3)"
	}
}

// Sufijo que se teclea después del UID.
type Sufijo string

const (
	Enter Sufijo = "enter" // predeterminado: la plataforma busca al recibir Enter
	Tab   Sufijo = "tab"
	Nada  Sufijo = "nada"
)

// Sufijos en el orden del menú.
var Sufijos = []Sufijo{Enter, Tab, Nada}

// Valido indica si s es un sufijo conocido.
func (s Sufijo) Valido() bool {
	for _, c := range Sufijos {
		if s == c {
			return true
		}
	}
	return false
}

// Nombre para el menú.
func (s Sufijo) Nombre() string {
	switch s {
	case Tab:
		return "Tab"
	case Nada:
		return "Nada"
	default:
		return "Enter"
	}
}

// Formatear devuelve el texto del UID en el formato pedido. Un UID vacío es un
// error (el lector no entregó nada).
func Formatear(u []byte, f Formato) (string, error) {
	if len(u) == 0 {
		return "", fmt.Errorf("UID vacío")
	}
	switch f {
	case Hex, "":
		return hexa(u), nil
	case Invertido:
		r := make([]byte, len(u))
		for i, b := range u {
			r[len(u)-1-i] = b
		}
		return hexa(r), nil
	case Decimal:
		n := new(big.Int).SetBytes(u).String()
		if len(u) == 4 && len(n) < 10 {
			n = strings.Repeat("0", 10-len(n)) + n
		}
		return n, nil
	default:
		return "", fmt.Errorf("formato desconocido: %q", string(f))
	}
}

func hexa(u []byte) string {
	const digitos = "0123456789ABCDEF"
	var b strings.Builder
	b.Grow(len(u) * 2)
	for _, c := range u {
		b.WriteByte(digitos[c>>4])
		b.WriteByte(digitos[c&0x0f])
	}
	return b.String()
}

// Ocultar deja ver solo los últimos 4 caracteres (para el registro: nunca el UID completo).
func Ocultar(texto string) string {
	if len(texto) <= 4 {
		return strings.Repeat("•", len(texto))
	}
	return "…" + texto[len(texto)-4:]
}

// APDU estándar PC/SC «Get Data / UID» (PC/SC parte 3): FF CA 00 00 00.
var APDUObtenerUID = []byte{0xFF, 0xCA, 0x00, 0x00, 0x00}

// DeRespuesta separa el UID de la palabra de estado (SW1 SW2) de la respuesta a
// APDUObtenerUID. Solo 90 00 es éxito; cualquier otra es un error con su código.
func DeRespuesta(r []byte) ([]byte, error) {
	if len(r) < 2 {
		return nil, fmt.Errorf("respuesta incompleta del lector (%d bytes)", len(r))
	}
	sw1, sw2 := r[len(r)-2], r[len(r)-1]
	if sw1 != 0x90 || sw2 != 0x00 {
		return nil, fmt.Errorf("el lector rechazó la lectura del número de serie (código %02X %02X)", sw1, sw2)
	}
	u := r[:len(r)-2]
	if len(u) == 0 || len(u) > 16 {
		return nil, fmt.Errorf("número de serie de largo inesperado (%d bytes)", len(u))
	}
	return append([]byte(nil), u...), nil
}
