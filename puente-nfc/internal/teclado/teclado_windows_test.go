//go:build windows

package teclado

import (
	"testing"
	"unsafe"
)

// SendInput rechaza todo si el tamaño de INPUT no es el de Windows (40 bytes en 64 bits).
func TestTamanoDeInput(t *testing.T) {
	if unsafe.Sizeof(uintptr(0)) == 8 && unsafe.Sizeof(input{}) != 40 {
		t.Fatalf("INPUT mide %d bytes; Windows espera 40", unsafe.Sizeof(input{}))
	}
}
