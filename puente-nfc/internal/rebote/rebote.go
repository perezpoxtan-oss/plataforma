// Package rebote decide, por lector, cuándo hay que leer una tarjeta y cuándo
// escribir lo leído, para que una tarjeta se escriba UNA sola vez por cada vez
// que se acerca:
//
//   - La misma tarjeta, mientras siga en el lector, no se vuelve a escribir.
//   - Una tarjeta que ya estaba en el lector al abrir el programa (o al conectar
//     el lector) no se escribe: hay que retirarla y acercarla otra vez. Así un
//     lector con una tarjeta olvidada encima no escribe nada al iniciar sesión.
//   - Si la tarjeta «parpadea» en el borde del lector (se retira y vuelve en
//     menos de Ventana), la misma tarjeta no se escribe dos veces.
//   - Si la lectura falla, no se reintenta hasta que la tarjeta se retire.
package rebote

import (
	"sync"
	"time"
)

// Ventana predeterminada para el parpadeo de una tarjeta en el borde.
const Ventana = 1500 * time.Millisecond

// Accion que debe tomar el lector ante un cambio de estado.
type Accion int

const (
	Nada Accion = iota // no hacer nada
	Leer               // leer el UID y luego llamar a Leida
)

type fase int

const (
	vacio     fase = iota + 1 // sin tarjeta: la siguiente que llegue se lee
	ignorada                  // había tarjeta antes de que lo viéramos vacío
	pendiente                 // se pidió leer
	leida                     // ya se leyó (o falló): esperar a que se retire
)

type estado struct {
	fase   fase
	ultimo string    // último UID escrito en este lector
	retiro time.Time // cuándo se retiró la última tarjeta
}

// Control guarda el estado de cada lector. Seguro para usar desde varias gorutinas.
type Control struct {
	mu       sync.Mutex
	lectores map[string]*estado
	Ventana  time.Duration
	Ahora    func() time.Time // para las pruebas
}

// Nuevo crea un Control con la ventana predeterminada.
func Nuevo() *Control {
	return &Control{lectores: map[string]*estado{}, Ventana: Ventana, Ahora: time.Now}
}

// Evento informa si el lector tiene tarjeta ahora. Devuelve Leer solo cuando
// una tarjeta llega a un lector que se vio vacío.
func (c *Control) Evento(lector string, presente bool) Accion {
	c.mu.Lock()
	defer c.mu.Unlock()
	e, ok := c.lectores[lector]
	if !ok {
		e = &estado{}
		c.lectores[lector] = e
		if presente {
			e.fase = ignorada
		} else {
			e.fase = vacio
		}
		return Nada
	}
	if !presente {
		if e.fase == leida || e.fase == pendiente {
			e.retiro = c.Ahora()
		}
		e.fase = vacio
		return Nada
	}
	if e.fase == vacio {
		e.fase = pendiente
		return Leer
	}
	return Nada
}

// Leida informa el UID leído (texto ya formateado; "" si la lectura falló).
// Devuelve true si hay que escribirlo.
func (c *Control) Leida(lector, texto string) bool {
	c.mu.Lock()
	defer c.mu.Unlock()
	e, ok := c.lectores[lector]
	if !ok || e.fase != pendiente {
		return false
	}
	e.fase = leida
	if texto == "" {
		return false
	}
	if texto == e.ultimo && !e.retiro.IsZero() && c.Ahora().Sub(e.retiro) < c.Ventana {
		return false // parpadeo de la misma tarjeta
	}
	e.ultimo = texto
	return true
}

// Ignorar marca la tarjeta actual del lector como ya atendida (p. ej. en pausa):
// no se escribirá hasta que se retire y se acerque otra vez.
func (c *Control) Ignorar(lector string) {
	c.mu.Lock()
	defer c.mu.Unlock()
	if e, ok := c.lectores[lector]; ok && e.fase == pendiente {
		e.fase = ignorada
	}
}

// Quitar olvida un lector desconectado: si vuelve, empieza de cero.
func (c *Control) Quitar(lector string) {
	c.mu.Lock()
	defer c.mu.Unlock()
	delete(c.lectores, lector)
}

// Conocidos devuelve cuántos lectores se están siguiendo.
func (c *Control) Conocidos() int {
	c.mu.Lock()
	defer c.mu.Unlock()
	return len(c.lectores)
}
