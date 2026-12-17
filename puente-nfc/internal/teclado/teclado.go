// Package teclado escribe texto donde esté el cursor, como si se tecleara.
//
// Los caracteres se mandan como Unicode (no como teclas físicas), así que no
// dependen del idioma del teclado (español, inglés, latinoamericano…). El
// sufijo (Enter o Tab) sí se manda como tecla real, para que las páginas que
// esperan la tecla Enter la reciban igual que con un lector tipo teclado.
package teclado

import "puentenfc/internal/uid"

// Escribir teclea texto y luego el sufijo.
func Escribir(texto string, sufijo uid.Sufijo) error {
	return escribir(texto, sufijo)
}

// Permitido indica si el sistema deja escribir (en Mac hace falta el permiso de
// Accesibilidad). Con pedir=true, Mac muestra su aviso para darlo.
func Permitido(pedir bool) bool {
	return permitido(pedir)
}
