//go:build windows

package teclado

import (
	"fmt"
	"syscall"
	"unicode/utf16"
	"unsafe"

	"puentenfc/internal/uid"
)

var (
	user32        = syscall.NewLazyDLL("user32.dll")
	procSendInput = user32.NewProc("SendInput")
)

const (
	inputKeyboard    = 1
	keyeventfKeyUp   = 0x0002
	keyeventfUnicode = 0x0004
	vkReturn         = 0x0D
	vkTab            = 0x09
)

// input es INPUT con KEYBDINPUT (40 bytes en 64 bits, igual que en C).
type input struct {
	tipo      uint32
	_         uint32
	vk        uint16
	scan      uint16
	flags     uint32
	time      uint32
	_         uint32
	extraInfo uintptr
	_         [8]byte
}

func tecla(vk uint16, flags uint32) input {
	return input{tipo: inputKeyboard, vk: vk, flags: flags}
}

func escribir(texto string, sufijo uid.Sufijo) error {
	var ev []input
	for _, u := range utf16.Encode([]rune(texto)) {
		ev = append(ev,
			input{tipo: inputKeyboard, scan: u, flags: keyeventfUnicode},
			input{tipo: inputKeyboard, scan: u, flags: keyeventfUnicode | keyeventfKeyUp})
	}
	switch sufijo {
	case uid.Enter, "":
		ev = append(ev, tecla(vkReturn, 0), tecla(vkReturn, keyeventfKeyUp))
	case uid.Tab:
		ev = append(ev, tecla(vkTab, 0), tecla(vkTab, keyeventfKeyUp))
	}
	if len(ev) == 0 {
		return nil
	}
	n, _, err := procSendInput.Call(uintptr(len(ev)), uintptr(unsafe.Pointer(&ev[0])), unsafe.Sizeof(ev[0]))
	if int(n) != len(ev) {
		// Pasa si la ventana activa es de administrador (Windows no deja que un
		// programa normal escriba en ella) o si la pantalla está bloqueada.
		return fmt.Errorf("Windows aceptó %d de %d teclas: %v", n, len(ev), err)
	}
	return nil
}

func permitido(bool) bool { return true }
