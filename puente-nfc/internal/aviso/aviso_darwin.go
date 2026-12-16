//go:build darwin

package aviso

/*
#cgo LDFLAGS: -framework CoreFoundation
#include <stdlib.h>
#include <CoreFoundation/CoreFoundation.h>

static void aviso(const char *titulo, const char *mensaje) {
	CFStringRef t = CFStringCreateWithCString(NULL, titulo, kCFStringEncodingUTF8);
	CFStringRef m = CFStringCreateWithCString(NULL, mensaje, kCFStringEncodingUTF8);
	CFStringRef b = CFSTR("Aceptar");
	CFUserNotificationDisplayNotice(0, kCFUserNotificationNoteAlertLevel, NULL, NULL, NULL, t, m, b);
	if (t) CFRelease(t);
	if (m) CFRelease(m);
}
*/
import "C"

import (
	"os/exec"
	"unsafe"
)

func mostrar(titulo, mensaje string) {
	t := C.CString(titulo)
	m := C.CString(mensaje)
	defer C.free(unsafe.Pointer(t))
	defer C.free(unsafe.Pointer(m))
	C.aviso(t, m)
}

func abrir(destino string) error {
	return exec.Command("/usr/bin/open", destino).Start()
}
