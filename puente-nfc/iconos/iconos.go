// Package iconos guarda dentro del ejecutable los íconos de la bandeja (Windows)
// y de la barra de menú (Mac). Se generan con empaque/iconos.py.
package iconos

import _ "embed"

var (
	//go:embed bandeja-activo.ico
	WindowsActivo []byte
	//go:embed bandeja-inactivo.ico
	WindowsInactivo []byte
	//go:embed bandeja-mac.png
	MacActivo []byte
	//go:embed bandeja-mac-inactivo.png
	MacInactivo []byte
)
