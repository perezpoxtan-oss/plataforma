package registro

import (
	"os"
	"strings"
	"testing"
	"time"
)

func TestAnotaYRota(t *testing.T) {
	r, err := Abrir(t.TempDir())
	if err != nil {
		t.Fatal(err)
	}
	r.maximo = 200
	r.ahora = func() time.Time { return time.Date(2026, 12, 16, 9, 30, 0, 0, time.Local) }
	r.Anotar("Lector conectado: %s", "ACS ACR1252 1S CL Reader PICC 0")
	datos, _ := os.ReadFile(r.Ruta())
	if !strings.HasPrefix(string(datos), "2026-12-16 09:30:00 Lector conectado: ACS") {
		t.Fatalf("renglón: %q", datos)
	}
	for i := 0; i < 20; i++ {
		r.Anotar("Tarjeta leída en %s: …%04d", "L1", i)
	}
	if _, err := os.Stat(r.Ruta() + ".1"); err != nil {
		t.Fatal("debió rotar a registro.log.1")
	}
	fi, _ := os.Stat(r.Ruta())
	if fi.Size() > 400 {
		t.Fatalf("el registro actual creció de más: %d", fi.Size())
	}
}

func TestNilNoFalla(t *testing.T) {
	var r *Registro
	r.Anotar("nada")
}
