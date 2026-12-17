package main

import (
	"go/parser"
	"go/token"
	"io/fs"
	"os"
	"path/filepath"
	"strconv"
	"strings"
	"testing"
)

// El puente no usa la red: ningún archivo propio importa paquetes de red, de
// servidores ni de telemetría. (Algunas librerías del sistema enlazan «net» por
// sus tipos, pero nuestro código nunca abre conexiones ni escucha puertos.)
func TestSinRed(t *testing.T) {
	prohibidos := []string{"net", "net/http", "net/http/httptest", "net/rpc", "net/smtp", "net/url", "net/netip", "crypto/tls", "expvar", "log/syslog"}
	err := filepath.WalkDir(".", func(ruta string, d fs.DirEntry, err error) error {
		if err != nil || d.IsDir() || !strings.HasSuffix(ruta, ".go") {
			return err
		}
		f, err := parser.ParseFile(token.NewFileSet(), ruta, nil, parser.ImportsOnly)
		if err != nil {
			return err
		}
		for _, imp := range f.Imports {
			p, _ := strconv.Unquote(imp.Path.Value)
			for _, x := range prohibidos {
				if p == x {
					t.Errorf("%s importa %s: el puente no debe usar la red", ruta, p)
				}
			}
		}
		return nil
	})
	if err != nil {
		t.Fatal(err)
	}
}

// El registro nunca recibe el UID completo: cada renglón que lo menciona pasa por uid.Ocultar.
func TestElRegistroNoAnotaElUIDCompleto(t *testing.T) {
	fuente, err := os.ReadFile("main.go")
	if err != nil {
		t.Fatal(err)
	}
	for i, renglon := range strings.Split(string(fuente), "\n") {
		if strings.Contains(renglon, "Anotar(") && strings.Contains(renglon, "texto") && !strings.Contains(renglon, "uid.Ocultar(texto)") {
			t.Errorf("main.go:%d anota el texto de la tarjeta sin ocultarlo", i+1)
		}
	}
}
