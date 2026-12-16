//go:build darwin

package inicio

import (
	"encoding/xml"
	"strings"
	"testing"
)

func TestContenidoEsXMLValido(t *testing.T) {
	c := contenido("/Applications/Lector NFC & <Smart>.app/Contents/MacOS/lector")
	d := xml.NewDecoder(strings.NewReader(c))
	d.Strict = false
	for {
		if _, err := d.Token(); err != nil {
			if err.Error() == "EOF" {
				break
			}
			t.Fatalf("XML inválido: %v", err)
		}
	}
	if !strings.Contains(c, "Lector NFC &amp; &lt;Smart&gt;.app") || !strings.Contains(c, "<string>"+EtiquetaMac+"</string>") {
		t.Fatalf("contenido: %s", c)
	}
}
