// Package aviso muestra un mensaje sencillo en una ventana del sistema y abre
// carpetas o ajustes del sistema.
package aviso

// Mostrar abre una ventana con título y mensaje y un botón Aceptar. No bloquea
// en Mac; en Windows bloquea solo a la gorutina que la llama.
func Mostrar(titulo, mensaje string) { mostrar(titulo, mensaje) }

// Abrir abre una carpeta o una dirección del sistema (Explorador / Finder / Ajustes).
func Abrir(destino string) error { return abrir(destino) }
