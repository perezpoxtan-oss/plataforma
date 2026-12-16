package rebote

import (
	"testing"
	"time"
)

type reloj struct{ t time.Time }

func (r *reloj) ahora() time.Time     { return r.t }
func (r *reloj) pasa(d time.Duration) { r.t = r.t.Add(d) }
func nuevo() (*Control, *reloj) {
	r := &reloj{t: time.Date(2026, 12, 16, 9, 0, 0, 0, time.UTC)}
	c := Nuevo()
	c.Ahora = r.ahora
	return c, r
}

// acercar simula una tarjeta que llega y se lee; devuelve si se escribe.
func acercar(t *testing.T, c *Control, lector, texto string) bool {
	t.Helper()
	if a := c.Evento(lector, true); a != Leer {
		t.Fatalf("al acercar debió pedir leer, pidió %v", a)
	}
	return c.Leida(lector, texto)
}

func TestUnaTarjetaSeEscribeUnaSolaVezMientrasSigaEnElLector(t *testing.T) {
	c, _ := nuevo()
	c.Evento("L1", false)
	if !acercar(t, c, "L1", "04A1B2C3") {
		t.Fatal("la primera lectura se escribe")
	}
	for i := 0; i < 5; i++ {
		if a := c.Evento("L1", true); a != Nada {
			t.Fatalf("con la tarjeta todavía encima no se vuelve a leer (vuelta %d)", i)
		}
	}
	if c.Leida("L1", "04A1B2C3") {
		t.Fatal("una lectura sin pedirla no se escribe")
	}
}

func TestAlRetirarYAcercarOtraVezSeEscribe(t *testing.T) {
	c, r := nuevo()
	c.Evento("L1", false)
	acercar(t, c, "L1", "04A1B2C3")
	c.Evento("L1", false)
	r.pasa(3 * time.Second)
	if !acercar(t, c, "L1", "04A1B2C3") {
		t.Fatal("la misma tarjeta, retirada y acercada otra vez, se escribe")
	}
}

func TestParpadeoEnElBordeNoRepite(t *testing.T) {
	c, r := nuevo()
	c.Evento("L1", false)
	acercar(t, c, "L1", "04A1B2C3")
	c.Evento("L1", false)
	r.pasa(300 * time.Millisecond)
	if acercar(t, c, "L1", "04A1B2C3") {
		t.Fatal("la misma tarjeta que vuelve en menos de la ventana no se escribe otra vez")
	}
	// Otra tarjeta sí, aunque sea dentro de la ventana
	c.Evento("L1", false)
	r.pasa(100 * time.Millisecond)
	if !acercar(t, c, "L1", "99887766") {
		t.Fatal("una tarjeta distinta se escribe aunque sea enseguida")
	}
}

func TestTarjetaQueYaEstabaAlIniciarNoSeEscribe(t *testing.T) {
	c, _ := nuevo()
	if a := c.Evento("L1", true); a != Nada {
		t.Fatal("una tarjeta que ya estaba al ver el lector por primera vez no se lee")
	}
	if a := c.Evento("L1", true); a != Nada {
		t.Fatal("sigue sin leerse mientras no se retire")
	}
	c.Evento("L1", false)
	if !acercar(t, c, "L1", "04A1B2C3") {
		t.Fatal("después de retirarla, se lee normal")
	}
}

func TestLecturaFallidaNoSeReintentaHastaRetirar(t *testing.T) {
	c, _ := nuevo()
	c.Evento("L1", false)
	if acercar(t, c, "L1", "") {
		t.Fatal("una lectura fallida no escribe")
	}
	if a := c.Evento("L1", true); a != Nada {
		t.Fatal("no reintenta con la tarjeta todavía encima")
	}
	c.Evento("L1", false)
	if !acercar(t, c, "L1", "04A1B2C3") {
		t.Fatal("al acercarla otra vez se lee")
	}
}

func TestLectoresIndependientes(t *testing.T) {
	c, _ := nuevo()
	c.Evento("L1", false)
	c.Evento("L2", false)
	if !acercar(t, c, "L1", "AAAA0001") || !acercar(t, c, "L2", "AAAA0001") {
		t.Fatal("cada lector lleva su propio estado")
	}
	if c.Conocidos() != 2 {
		t.Fatalf("conocidos = %d", c.Conocidos())
	}
}

func TestIgnorarEnPausa(t *testing.T) {
	c, _ := nuevo()
	c.Evento("L1", false)
	if a := c.Evento("L1", true); a != Leer {
		t.Fatal("pide leer")
	}
	c.Ignorar("L1")
	if a := c.Evento("L1", true); a != Nada {
		t.Fatal("ignorada hasta retirarla")
	}
	c.Evento("L1", false)
	if !acercar(t, c, "L1", "04A1B2C3") {
		t.Fatal("al quitar la pausa y acercarla, se escribe")
	}
}

func TestLectorQueSeDesconectaEmpiezaDeCero(t *testing.T) {
	c, _ := nuevo()
	c.Evento("L1", false)
	acercar(t, c, "L1", "04A1B2C3")
	c.Quitar("L1")
	if c.Conocidos() != 0 {
		t.Fatal("se olvidó")
	}
	if a := c.Evento("L1", true); a != Nada {
		t.Fatal("al reconectarlo con la tarjeta encima no se escribe")
	}
}
