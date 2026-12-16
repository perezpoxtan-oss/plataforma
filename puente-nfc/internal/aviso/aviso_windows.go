//go:build windows

package aviso

import (
	"os/exec"
	"syscall"
	"unsafe"
)

var procMessageBox = syscall.NewLazyDLL("user32.dll").NewProc("MessageBoxW")

const (
	mbOk              = 0x0
	mbIconInformation = 0x40
	mbSetForeground   = 0x10000
	mbTopmost         = 0x40000
)

func mostrar(titulo, mensaje string) {
	t, err1 := syscall.UTF16PtrFromString(titulo)
	m, err2 := syscall.UTF16PtrFromString(mensaje)
	if err1 != nil || err2 != nil {
		return
	}
	procMessageBox.Call(0, uintptr(unsafe.Pointer(m)), uintptr(unsafe.Pointer(t)), mbOk|mbIconInformation|mbSetForeground|mbTopmost)
}

func abrir(destino string) error {
	return exec.Command("explorer.exe", destino).Start()
}
