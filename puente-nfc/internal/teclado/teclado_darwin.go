//go:build darwin

package teclado

/*
#cgo LDFLAGS: -framework ApplicationServices -framework CoreFoundation
#include <ApplicationServices/ApplicationServices.h>

// Un carácter Unicode como evento de teclado (tecla 0 + texto): no depende de la
// distribución del teclado.
static int tecleaUnicode(UniChar c) {
	CGEventSourceRef src = CGEventSourceCreate(kCGEventSourceStateHIDSystemState);
	CGEventRef abajo = CGEventCreateKeyboardEvent(src, 0, true);
	CGEventRef arriba = CGEventCreateKeyboardEvent(src, 0, false);
	if (abajo == NULL || arriba == NULL) {
		if (abajo) CFRelease(abajo);
		if (arriba) CFRelease(arriba);
		if (src) CFRelease(src);
		return 0;
	}
	CGEventSetFlags(abajo, 0);
	CGEventSetFlags(arriba, 0);
	CGEventKeyboardSetUnicodeString(abajo, 1, &c);
	CGEventKeyboardSetUnicodeString(arriba, 1, &c);
	CGEventPost(kCGHIDEventTap, abajo);
	CGEventPost(kCGHIDEventTap, arriba);
	CFRelease(abajo);
	CFRelease(arriba);
	if (src) CFRelease(src);
	return 1;
}

// Una tecla real (Enter = 36, Tab = 48).
static int teclaReal(CGKeyCode k) {
	CGEventSourceRef src = CGEventSourceCreate(kCGEventSourceStateHIDSystemState);
	CGEventRef abajo = CGEventCreateKeyboardEvent(src, k, true);
	CGEventRef arriba = CGEventCreateKeyboardEvent(src, k, false);
	if (abajo == NULL || arriba == NULL) {
		if (abajo) CFRelease(abajo);
		if (arriba) CFRelease(arriba);
		if (src) CFRelease(src);
		return 0;
	}
	CGEventSetFlags(abajo, 0);
	CGEventSetFlags(arriba, 0);
	CGEventPost(kCGHIDEventTap, abajo);
	CGEventPost(kCGHIDEventTap, arriba);
	CFRelease(abajo);
	CFRelease(arriba);
	if (src) CFRelease(src);
	return 1;
}

// Permiso de Accesibilidad (sin él, macOS descarta las teclas en silencio).
static int confiable(int pedir) {
	if (!pedir) return AXIsProcessTrusted() ? 1 : 0;
	const void *claves[] = { kAXTrustedCheckOptionPrompt };
	const void *valores[] = { kCFBooleanTrue };
	CFDictionaryRef op = CFDictionaryCreate(NULL, claves, valores, 1,
		&kCFCopyStringDictionaryKeyCallBacks, &kCFTypeDictionaryValueCallBacks);
	Boolean r = AXIsProcessTrustedWithOptions(op);
	CFRelease(op);
	return r ? 1 : 0;
}
*/
import "C"

import (
	"errors"
	"time"
	"unicode/utf16"

	"puentenfc/internal/uid"
)

// Pausa entre teclas: algunas apps pierden teclas si llegan todas de golpe.
const pausa = 4 * time.Millisecond

func escribir(texto string, sufijo uid.Sufijo) error {
	if C.confiable(0) == 0 {
		return errors.New("falta el permiso de Accesibilidad (Ajustes del Sistema → Privacidad y seguridad → Accesibilidad)")
	}
	for _, u := range utf16.Encode([]rune(texto)) {
		if C.tecleaUnicode(C.UniChar(u)) == 0 {
			return errors.New("macOS no aceptó la tecla")
		}
		time.Sleep(pausa)
	}
	var k C.CGKeyCode
	switch sufijo {
	case uid.Enter, "":
		k = 36
	case uid.Tab:
		k = 48
	default:
		return nil
	}
	time.Sleep(pausa)
	if C.teclaReal(k) == 0 {
		return errors.New("macOS no aceptó la tecla final")
	}
	return nil
}

func permitido(pedir bool) bool {
	p := 0
	if pedir {
		p = 1
	}
	return C.confiable(C.int(p)) == 1
}
