package main

import (
	"go/ast"
	"go/parser"
	"go/token"
	"testing"
)

// «Iniciar con el sistema» viene apagado de fábrica: el programa nunca se
// agrega solo al arranque. inicio.Activar solo se llama desde alternarInicio
// (cuando la persona lo marca en el menú).
func TestIniciarConElSistemaApagadoDeFabrica(t *testing.T) {
	f, err := parser.ParseFile(token.NewFileSet(), "main.go", nil, 0)
	if err != nil {
		t.Fatal(err)
	}
	encontradas := 0
	for _, d := range f.Decls {
		fn, ok := d.(*ast.FuncDecl)
		if !ok {
			continue
		}
		ast.Inspect(fn, func(n ast.Node) bool {
			sel, ok := n.(*ast.SelectorExpr)
			if !ok {
				return true
			}
			if id, ok := sel.X.(*ast.Ident); ok && id.Name == "inicio" && sel.Sel.Name == "Activar" {
				encontradas++
				if fn.Name.Name != "alternarInicio" {
					t.Errorf("%s llama a inicio.Activar: solo el menú (alternarInicio) puede encenderlo", fn.Name.Name)
				}
			}
			return true
		})
	}
	if encontradas == 0 {
		t.Error("alternarInicio ya no llama a inicio.Activar: el menú no podría encenderlo")
	}
}
