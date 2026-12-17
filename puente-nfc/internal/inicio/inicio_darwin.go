//go:build darwin

package inicio

import (
	"errors"
	"os"
	"path/filepath"
	"strings"
)

func plist() (string, error) {
	home, err := os.UserHomeDir()
	if err != nil {
		return "", err
	}
	return filepath.Join(home, "Library", "LaunchAgents", EtiquetaMac+".plist"), nil
}

func activo() bool {
	p, err := plist()
	if err != nil {
		return false
	}
	_, err = os.Stat(p)
	return err == nil
}

// Contenido del LaunchAgent (exportado para las pruebas).
func contenido(exe string) string {
	esc := strings.NewReplacer("&", "&amp;", "<", "&lt;", ">", "&gt;", `"`, "&quot;").Replace(exe)
	return `<?xml version="1.0" encoding="UTF-8"?>
<!DOCTYPE plist PUBLIC "-//Apple//DTD PLIST 1.0//EN" "http://www.apple.com/DTDs/PropertyList-1.0.dtd">
<plist version="1.0">
<dict>
	<key>Label</key>
	<string>` + EtiquetaMac + `</string>
	<key>ProgramArguments</key>
	<array>
		<string>` + esc + `</string>
	</array>
	<key>RunAtLoad</key>
	<true/>
	<key>LimitLoadToSessionType</key>
	<string>Aqua</string>
	<key>ProcessType</key>
	<string>Interactive</string>
</dict>
</plist>
`
}

func activar(exe string) error {
	// Una app abierta desde Descargas sin moverla corre desde una carpeta temporal
	// de macOS («App Translocation») que cambia en cada arranque
	if strings.Contains(exe, "/AppTranslocation/") {
		return errors.New("mueve la app a la carpeta Aplicaciones y ábrela desde ahí")
	}
	p, err := plist()
	if err != nil {
		return err
	}
	if err := os.MkdirAll(filepath.Dir(p), 0o755); err != nil {
		return err
	}
	return os.WriteFile(p, []byte(contenido(exe)), 0o644)
}

func desactivar() error {
	p, err := plist()
	if err != nil {
		return err
	}
	if err := os.Remove(p); err != nil && !errors.Is(err, os.ErrNotExist) {
		return err
	}
	return nil
}
