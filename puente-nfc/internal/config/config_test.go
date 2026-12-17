package config

import (
	"os"
	"path/filepath"
	"testing"

	"puentenfc/internal/uid"
)

func rutas(t *testing.T) Rutas {
	d := t.TempDir()
	return Rutas{Usuario: filepath.Join(d, "usuario", "config.json"), Ejecutable: filepath.Join(d, "config.json")}
}

func TestSinArchivoEsLaPredeterminada(t *testing.T) {
	c, err := Cargar(rutas(t))
	if err != nil {
		t.Fatal(err)
	}
	if c.Formato != uid.Hex || c.Sufijo != uid.Enter || len(c.Ignorar) != 1 {
		t.Fatalf("predeterminada: %+v", c)
	}
}

func TestGuardarYCargar(t *testing.T) {
	r := rutas(t)
	if err := Guardar(r, Config{Formato: uid.Decimal, Sufijo: uid.Tab}); err != nil {
		t.Fatal(err)
	}
	c, err := Cargar(r)
	if err != nil {
		t.Fatal(err)
	}
	if c.Formato != uid.Decimal || c.Sufijo != uid.Tab || len(c.Ignorar) != 1 {
		t.Fatalf("leída: %+v", c)
	}
}

func TestJuntoAlEjecutableSiNoHayDelUsuario(t *testing.T) {
	r := rutas(t)
	if err := os.WriteFile(r.Ejecutable, []byte(`{"formato":"invertido","sufijo":"nada"}`), 0o600); err != nil {
		t.Fatal(err)
	}
	c, _ := Cargar(r)
	if c.Formato != uid.Invertido || c.Sufijo != uid.Nada {
		t.Fatalf("junto al ejecutable: %+v", c)
	}
	// La del usuario manda
	if err := Guardar(r, Config{Formato: uid.Hex, Sufijo: uid.Enter}); err != nil {
		t.Fatal(err)
	}
	c, _ = Cargar(r)
	if c.Formato != uid.Hex {
		t.Fatalf("la del usuario manda: %+v", c)
	}
}

func TestArchivoDanadoOValoresRaros(t *testing.T) {
	r := rutas(t)
	os.MkdirAll(filepath.Dir(r.Usuario), 0o700)
	os.WriteFile(r.Usuario, []byte(`{no es json`), 0o600)
	c, err := Cargar(r)
	if err == nil || c.Formato != uid.Hex {
		t.Fatalf("dañado: %+v %v", c, err)
	}
	os.WriteFile(r.Usuario, []byte(`{"formato":"octal","sufijo":"espacio","ignorar_lectores":[" ", "Hello"]}`), 0o600)
	c, err = Cargar(r)
	if err != nil || c.Formato != uid.Hex || c.Sufijo != uid.Enter || len(c.Ignorar) != 1 || c.Ignorar[0] != "Hello" {
		t.Fatalf("valores raros: %+v %v", c, err)
	}
}

func TestIgnorarLector(t *testing.T) {
	c := Predeterminada()
	if !c.IgnorarLector("ACS ACR1252 1S CL Reader SAM 0") {
		t.Error("la ranura SAM se ignora")
	}
	for _, n := range []string{"ACS ACR1252 1S CL Reader PICC 0", "Samsung lector", "HID OMNIKEY 5422CL Smartcard Reader"} {
		if c.IgnorarLector(n) {
			t.Errorf("%q no se ignora", n)
		}
	}
}
