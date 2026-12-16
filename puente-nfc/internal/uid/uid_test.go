package uid

import (
	"bytes"
	"testing"
)

func TestFormatear(t *testing.T) {
	u4 := []byte{0x00, 0xBC, 0x61, 0x4E}                                      // el ejemplo de docs/tecnico/lector.md
	u7 := []byte{0x04, 0xA2, 0x3B, 0x1C, 0x5D, 0x80, 0x00}                    // NTAG / MIFARE Ultralight
	u10 := []byte{0x08, 0x01, 0x02, 0x03, 0x04, 0x05, 0x06, 0x07, 0x08, 0xFF} // triple tamaño
	casos := []struct {
		nombre string
		u      []byte
		f      Formato
		quiere string
	}{
		{"4 hex", u4, Hex, "00BC614E"},
		{"4 decimal con ceros a 10 cifras", u4, Decimal, "0012345678"},
		{"4 invertido", u4, Invertido, "4E61BC00"},
		{"4 vacío es hex", u4, "", "00BC614E"},
		{"4 decimal grande", []byte{0xFF, 0xFF, 0xFF, 0xFF}, Decimal, "4294967295"},
		{"7 hex", u7, Hex, "04A23B1C5D8000"},
		{"7 decimal", u7, Decimal, "1304274669502464"},
		{"7 invertido", u7, Invertido, "00805D1C3BA204"},
		{"10 hex", u10, Hex, "080102030405060708FF"},
		{"10 decimal", u10, Decimal, "37797523571063499720959"},
		{"10 invertido", u10, Invertido, "FF080706050403020108"},
	}
	for _, c := range casos {
		got, err := Formatear(c.u, c.f)
		if err != nil {
			t.Fatalf("%s: error %v", c.nombre, err)
		}
		if got != c.quiere {
			t.Errorf("%s: obtuvo %q, quería %q", c.nombre, got, c.quiere)
		}
	}
}

func TestFormatearNoCambiaLaEntrada(t *testing.T) {
	u := []byte{1, 2, 3, 4}
	if _, err := Formatear(u, Invertido); err != nil {
		t.Fatal(err)
	}
	if !bytes.Equal(u, []byte{1, 2, 3, 4}) {
		t.Fatalf("Formatear cambió el UID: %v", u)
	}
}

func TestFormatearErrores(t *testing.T) {
	if _, err := Formatear(nil, Hex); err == nil {
		t.Error("UID vacío debe ser error")
	}
	if _, err := Formatear([]byte{1}, "octal"); err == nil {
		t.Error("formato desconocido debe ser error")
	}
}

func TestValidos(t *testing.T) {
	for _, f := range Formatos {
		if !f.Valido() || f.Nombre() == "" {
			t.Errorf("%s debe ser válido y tener nombre", f)
		}
	}
	for _, s := range Sufijos {
		if !s.Valido() || s.Nombre() == "" {
			t.Errorf("%s debe ser válido y tener nombre", s)
		}
	}
	if Formato("x").Valido() || Sufijo("x").Valido() {
		t.Error("valores desconocidos no son válidos")
	}
}

func TestOcultar(t *testing.T) {
	casos := map[string]string{"04A23B1C5D8000": "…8000", "0012345678": "…5678", "ABCD": "••••", "": ""}
	for entrada, quiere := range casos {
		if got := Ocultar(entrada); got != quiere {
			t.Errorf("Ocultar(%q) = %q, quería %q", entrada, got, quiere)
		}
	}
}

func TestDeRespuesta(t *testing.T) {
	u, err := DeRespuesta([]byte{0x04, 0xA2, 0x3B, 0x1C, 0x90, 0x00})
	if err != nil || !bytes.Equal(u, []byte{0x04, 0xA2, 0x3B, 0x1C}) {
		t.Fatalf("respuesta correcta: %v %v", u, err)
	}
	malas := [][]byte{
		nil,
		{0x90},
		{0x90, 0x00},             // sin UID
		{0x6A, 0x81},             // función no soportada
		{0x01, 0x02, 0x63, 0x00}, // falla
		append(bytes.Repeat([]byte{1}, 17), 0x90, 0x00),
	}
	for _, r := range malas {
		if _, err := DeRespuesta(r); err == nil {
			t.Errorf("DeRespuesta(% X) debió fallar", r)
		}
	}
	if !bytes.Equal(APDUObtenerUID, []byte{0xFF, 0xCA, 0x00, 0x00, 0x00}) {
		t.Error("la APDU de Get UID cambió")
	}
}
