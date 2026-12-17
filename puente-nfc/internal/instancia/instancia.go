// Package instancia evita que el puente corra dos veces en la misma sesión
// (cada tarjeta se escribiría dos veces).
package instancia

// Tomar devuelve true si esta es la única copia abierta. La marca dura mientras
// el programa siga abierto.
func Tomar() bool { return tomar() }
