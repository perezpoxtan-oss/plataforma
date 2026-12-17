# Lector NFC para computadora (programa puente, Windows y Mac)

Pedido del dueño (16 dic 2026): usar lectores NFC USB en la computadora desde el portal web. El ACS ACR1252U (y la mayoría de los lectores NFC de 13.56 MHz) son lectores **PC/SC** de tarjetas inteligentes: **no** emulan teclado, así que el navegador no puede leerlos. El puente es un programa pequeño de Windows y Mac que vigila los lectores PC/SC, lee el UID de cada tarjeta y lo **escribe como teclado seguido de Enter** donde esté el cursor.

**La plataforma web no cambia para leer:** el lector universal ya acepta lectores tipo teclado (Enter busca) y reconoce el mismo chip en hexadecimal, decimal y con los bytes invertidos (`App\Support\Lector\Etiqueta::candidatos`, ver [lector.md](lector.md)). Lo único nuevo en la plataforma es la **descarga** (Mi cuenta → Lector NFC para computadora).

Manual: [docs/usuario/lector-nfc-computadora.md](../usuario/lector-nfc-computadora.md). Lección 74.

## Decisión: Go, un solo código para Windows y Mac

| Opción | Por qué no / por qué sí |
|---|---|
| **Go** (elegida) | Un ejecutable sin instalador ni dependencias (Windows sin cgo: winscard y user32 por `syscall`), compilación cruzada simple, binarios pequeños (≈ 4 MB Windows, ≈ 9 MB Mac universal sin comprimir), pruebas unitarias de la lógica en cualquier sistema. |
| .NET / C# | Windows sí; en Mac exige otro código de bandeja y de teclado, y un runtime grande (o un binario autocontenido de 60+ MB). |
| Python + pyscard | Empaquetar (PyInstaller) da binarios grandes y frágiles, más falsos positivos de antivirus. |
| Electron / Tauri | Mucho más pesado para un ícono de bandeja. |
| WebUSB / WebHID desde el navegador | El lector PC/SC lo toma el sistema (driver CCID): el navegador no lo puede abrir. |

Librerías (fijadas en `go.mod`, huellas en `go.sum`, la CI corre `go mod verify`):

| Módulo | Para qué |
|---|---|
| `github.com/ebfe/scard` | PC/SC: `winscard.dll` en Windows (sin cgo), `PCSC.framework` en Mac (cgo). |
| `fyne.io/systray` v1.12.2 | Ícono y menú en la bandeja (Windows) y la barra de menú (Mac). |
| `golang.org/x/sys` | Registro de Windows (`Iniciar con el sistema`) y mutex de instancia única. |
| `github.com/godbus/dbus/v5` | Indirecta de systray (solo Linux; en Windows/Mac no se usa). |

## Arquitectura (`puente-nfc/`)

| Paquete | Qué hace |
|---|---|
| `main.go` | Bandeja y menú, une las piezas; versión por `-ldflags -X main.version=…` (la de la plataforma). |
| `internal/lector` | Bucle PC/SC: `SCardEstablishContext` → `SCardListReaders` → `SCardGetStatusChange` (espera de 1 s) → al llegar una tarjeta `SCardConnect` (compartido, T0/T1) + APDU **`FF CA 00 00 00`** + `SCardDisconnect(LEAVE_CARD)`. |
| `internal/rebote` | Anti-rebote por lector (máquina de estados probada): ver abajo. |
| `internal/uid` | Formato del UID (hex / decimal / invertido), sufijo, separar UID y SW1 SW2, `Ocultar` (últimos 4). |
| `internal/teclado` | Escritura independiente del idioma del teclado. Windows: `SendInput` con `KEYEVENTF_UNICODE` por carácter + `VK_RETURN`/`VK_TAB` como tecla real, todo en una sola llamada. Mac: `CGEventKeyboardSetUnicodeString` por carácter (pausa de 4 ms) + tecla real 36 (Return) / 48 (Tab), `CGEventPost(kCGHIDEventTap)`; exige permiso de **Accesibilidad** (`AXIsProcessTrustedWithOptions`). |
| `internal/config` | `config.json` (ver abajo). |
| `internal/registro` | Registro con rotación (512 KB, se conserva `registro.log.1`). |
| `internal/inicio` | «Iniciar con el sistema»: Windows `HKCU\Software\Microsoft\Windows\CurrentVersion\Run` valor `SmartCentinelLectorNFC`; Mac `~/Library/LaunchAgents/mx.smartcentinel.lectornfc.plist` (`RunAtLoad`, `LimitLoadToSessionType Aqua`). Se enciende solo la **primera vez** que se abre el programa (sin `config.json` del usuario). |
| `internal/instancia` | Una sola copia por sesión (dos copias escribirían cada tarjeta dos veces): mutex `Local\SmartCentinelLectorNFC` (Windows), `flock` en la carpeta de configuración (Mac). La segunda copia avisa «El lector NFC ya está abierto» y sale. |
| `internal/aviso` | Ventanas simples: `MessageBoxW` (Windows), `CFUserNotificationDisplayNotice` (Mac); abrir carpeta/ajustes con `explorer.exe` / `open`. |
| `iconos/`, `empaque/` | Íconos embebidos (activo azul / inactivo gris; plantilla negra en Mac), `app.png` 1024 para el ícono del `.exe` y del `.icns`, `Info.plist`, `iconos.py` (los regenera). |

### Lectores y hot-plug

- Cada vuelta del bucle vuelve a listar lectores (cada segundo sin eventos): los lectores conectados **después** se ven en ≤ 1 s; los que se desconectan se olvidan (y su estado de anti-rebote también).
- Se ignoran los lectores cuyo nombre contiene una palabra de `ignorar_lectores` (por omisión `SAM`: la ranura SAM del ACR1252U no es de tarjetas).
- `SCARD_E_TIMEOUT` → otra vuelta; `SCARD_E_UNKNOWN_READER`/`READER_UNAVAILABLE` (se quitó a media espera) → otra vuelta; cualquier otro error del contexto (p. ej. `SCARD_E_SERVICE_STOPPED`: Windows apaga el servicio «Tarjeta inteligente» al quitar el último lector, o `SCARD_E_NO_SERVICE`) → se libera el contexto y se abre otro a los 2 s. Nunca se cierra por un error.
- Tarjeta presente = `SCARD_STATE_PRESENT` sin `SCARD_STATE_MUTE`.

### APDU

`FF CA 00 00 00` es «Get Data / UID» de PC/SC parte 3 (pseudo-APDU que el lector contesta él mismo, sin hablar con la tarjeta): funciona con ISO 14443 A/B, MIFARE Classic/Ultralight/DESFire, NTAG, y en muchos lectores con FeliCa e ISO 15693. Respuesta `<UID> 90 00` (4, 7 o 10 bytes). Cualquier otra palabra de estado (p. ej. `6A 81` función no soportada, `63 00` falla) se anota («el lector rechazó la lectura del número de serie (código 6A 81)») y no se reintenta hasta retirar la tarjeta.

### Anti-rebote (`internal/rebote`, con pruebas)

| Situación | Resultado |
|---|---|
| Tarjeta nueva en un lector que se vio vacío | Se lee y se escribe **una vez**. |
| La misma tarjeta sigue en el lector | No se vuelve a leer. |
| Se retira y se acerca otra vez (más de 1.5 s después) | Se escribe otra vez. |
| «Parpadeo»: la **misma** tarjeta se retira y vuelve en menos de 1.5 s | No se repite (una **distinta** sí). |
| Tarjeta que ya estaba al abrir el programa o al conectar el lector | **No** se escribe hasta retirarla (así un lector con una tarjeta olvidada no escribe al iniciar sesión). |
| Lectura fallida | Se anota; no se reintenta hasta retirarla. |
| **Pausar** | La tarjeta se marca como atendida sin escribir. |

### Formatos

| Formato (`formato`) | 4 bytes `00 BC 61 4E` | 7 bytes `04 A2 3B 1C 5D 80 00` |
|---|---|---|
| `hex` (predeterminado) | `00BC614E` | `04A23B1C5D8000` |
| `decimal` (entero big-endian; 4 bytes a 10 cifras) | `0012345678` | `1304274669502464` |
| `invertido` (hex, bytes al revés) | `4E61BC00` | `00805D1C3BA204` |

`Etiqueta::candidatos` convierte hex de 4 a 7 bytes y decimal de hasta 19 cifras, así que con UID de 4 o 7 bytes la misma tarjeta coincide en cualquier formato. Con **10 bytes** (raros) usa `hex`: el decimal tiene 24+ cifras y no se convierte. Sufijo (`sufijo`): `enter` (predeterminado), `tab`, `nada`.

### Configuración (`config.json`)

```json
{ "formato": "hex", "sufijo": "enter", "ignorar_lectores": ["SAM"] }
```

Se busca en la carpeta del usuario (Windows `%APPDATA%\SmartCentinelLectorNFC\config.json`, Mac `~/Library/Application Support/SmartCentinelLectorNFC/config.json`) y, si ahí no hay, **junto al ejecutable** (para que sistemas reparta una configuración inicial). El menú guarda siempre en la del usuario (archivo temporal + renombrar). Valores desconocidos o archivo dañado → predeterminados (se anota). La pausa no se guarda.

### Registro y privacidad

- Windows `%LOCALAPPDATA%\SmartCentinelLectorNFC\registro.log`, Mac `~/Library/Logs/SmartCentinelLectorNFC/registro.log`; 512 KB + uno anterior.
- Solo hora, lector y evento. El UID **nunca completo**: `…8000` (prueba `TestElRegistroNoAnotaElUIDCompleto`). Sin nombres de personas (el puente no los conoce).
- **Sin red:** ningún archivo propio importa paquetes de red (prueba `TestSinRed`); no abre puertos, no consulta la plataforma, sin telemetría ni actualizaciones automáticas. (`golang.org/x/sys/windows` enlaza el paquete `net` por sus tipos, pero no se usa.)

### Menú del ícono

Estado (deshabilitado): «Lector listo: <nombre>» / «Lectores listos (N): …» / «Sin lector» (también si el servicio PC/SC no responde: en Windows se apaga solo sin lectores; se anota una vez en el registro) / «En pausa» / «Falta permiso de Accesibilidad» (Mac). Ícono azul = listo; gris = cualquier otra cosa. Luego: **Dar permiso de Accesibilidad…** (solo Mac sin permiso), **Formato del número** (3), **Al terminar, teclear** (Enter/Tab/Nada), **Pausar**, **Iniciar con el sistema**, **Abrir carpeta del registro**, **Acerca de** (versión), **Salir**.

### Límites conocidos

- **Windows (UIPI):** `SendInput` no escribe en ventanas de programas abiertos como administrador. Tampoco con la pantalla bloqueada.
- **Mac:** el permiso de Accesibilidad va ligado a la firma; con firma ad hoc **cada versión nueva** puede pedirlo otra vez (quitar y volver a agregar la app en la lista). Una app abierta desde Descargas corre «trasladada» (App Translocation): «Iniciar con el sistema» se niega con un mensaje claro hasta moverla a Aplicaciones.
- Escribe en la ventana con el foco, sea cual sea (como cualquier lector tipo teclado).
- Lectores de 125 kHz no son PC/SC (ya son de tipo teclado): no aplican.
- No probado aquí con hardware real (no hay lector ni Windows/Mac con escritorio en el equipo de desarrollo): ver «Cómo probarlo».

## Compilación (GitHub Actions)

`.github/workflows/puente-nfc.yml` (`workflow_call`, entradas `destino` = `qa`/`produccion` y `publicar`), acciones fijadas por SHA, sin secretos:

| Job | Runner | Qué hace |
|---|---|---|
| Versión | ubuntu | `qa-<sha de 7>` o la etiqueta `vX.Y.Z` (Producción solo desde una etiqueta exacta). Número para recursos: `X.Y.Z` o `0.0.0`. |
| Windows | `windows-latest` | `go mod verify`, `go vet`, `go test`; `go-winres simply` (ícono, manifiesto GUI con DPI, versión de archivo/producto) → `rsrc_windows_amd64.syso`; `CGO_ENABLED=0 GOOS=windows GOARCH=amd64 go build -trimpath -ldflags "-s -w -H=windowsgui -X main.version=…"` → **`smart-centinel-lector-nfc-windows.exe`**. Artefacto `lector-nfc-windows` (7 días). |
| Mac | `macos-15-intel` (Intel: los runners arm64 de GitHub se cancelaban por falta de capacidad en dic 2026; el build sigue siendo universal y las pruebas corren en x86_64; cuando haya capacidad se puede volver a `macos-latest`) | `go mod verify`, `go vet`, `go test` (con cgo); compila arm64 y amd64 (`CC="clang -arch …"`, mínimo macOS 11) y los une con `lipo` (universal); arma **`Lector NFC Smart Centinel.app`** (`Info.plist` con `LSUIElement` = sin ícono en el Dock, `.icns` con `sips`+`iconutil`), firma **ad hoc** (`codesign -s -`, obligatoria en Apple Silicon), `ditto` → **`smart-centinel-lector-nfc-mac.zip`**; `.dmg` con acceso a Aplicaciones (`hdiutil`, 3 intentos; si falla, solo zip). Artefactos `lector-nfc-mac` y `lector-nfc-mac-dmg`. |
| Datos | ubuntu | `lector-nfc.json` (versión, servidor, commit, fecha y por sistema `archivo`, `sha256`, `tamano`) y resumen. Con `publicar`: artefacto `lector-nfc` (3 días) para el paquete. |

- **PR** (`ci.yml`, job `lector-nfc`): compila y prueba; artefactos para probar (pestaña *Summary* de la corrida → *Artifacts*). No se publica.
- **develop / etiqueta** (`paquete.yml`, job `lector_nfc`): el job `paquete` espera `[apk, lector_nfc]` con `if: !cancelled()`; descarga `lector-nfc` con `continue-on-error`, comprueba el sha256 de cada archivo contra el JSON (nombres sin carpetas) y lo deja en `lector-nfc/` del paquete; si falta o no cuadra: aviso «Paquete sin lector NFC» y el paquete sale igual. El código `puente-nfc/` **no** viaja (`--exclude=./puente-nfc`). Suma ≈ 8 MB al paquete (≈ 67 MB hoy).
- Go: versión de `go.mod` (`go-version-file`), caché de módulos por `go.sum`. `go.sum` va en el repositorio; si cambian las dependencias, regenerarlo con `go mod tidy` en una máquina con acceso a proxy.golang.org.

### Compilar a mano

```bash
cd puente-nfc
go test ./... && go vet ./...
# Windows (desde cualquier sistema)
GOOS=windows GOARCH=amd64 go build -trimpath -ldflags "-s -w -H=windowsgui -X main.version=local" -o lector-nfc.exe .
# Mac (en una Mac, con Xcode Command Line Tools)
CGO_ENABLED=1 go build -ldflags "-X main.version=local" -o lector-nfc .
```

## Descarga desde la plataforma

| Pieza | Detalle |
|---|---|
| Dónde vive | `storage/app/private/lector-nfc/` (`app_movil.lector_nfc_carpeta`; en el servidor `shared/storage/…`, no pública): `lector-nfc.json`, `lector-nfc-windows-<sha256>.exe`, `lector-nfc-mac-<sha256>.zip`. Lo copia `desplegar.sh` (`instalar_lector_nfc`, en cada revisión, después de la app de Android): valida el JSON con PHP (versión `[A-Za-z0-9._-]{1,40}`, nombre de archivo sin carpetas, sha256 de 64 hex, tamaño entero), comprueba cada sha256, copia primero los archivos y al final el JSON, borra los anteriores. Sin lector en el paquete o con huella distinta no toca nada. |
| `App\Services\AppMovil\LectorNfcInstalado` | Lee y valida el JSON; ofrece cada sistema solo si su archivo existe con ese tamaño. La ruta se arma con el sistema y el sha256 (nunca con un nombre del JSON). |
| `GET /mi-cuenta/lector-nfc/{sistema}` (`mi-cuenta.lector-nfc.descargar`, `sistema` ∈ `windows`, `mac`) | `Cuenta\LectorNfcController::descargar`. Con sesión, **sin permiso propio** (como la app: es de la plataforma y no lleva datos), `throttle:lector-nfc-descargar` (5 por minuto por cuenta). `Content-Type` `application/vnd.microsoft.portable-executable` / `application/zip`, `attachment; filename=smart-centinel-lector-nfc-<sistema>-<versión>.<ext>`, `Cache-Control: no-store, private`, `nosniff`, `Repr-Digest: sha-256=:…:`. 404 si no hay. |
| Mi cuenta | Tarjeta **Lector NFC para computadora** (después de «App para tu celular»): versión y fecha, **Descargar para Windows** / **Descargar para Mac** con su tamaño (o «Mac: todavía no disponible en esta versión»), enlace al manual y, plegada, la **huella SHA-256** de cada archivo. Sin programa: «El lector NFC para computadora todavía no está disponible en esta versión.». **No se muestra dentro de la app de Android** (`AppMovil::es`). |

Sin QR ni enlace firmado: el programa se baja en la misma computadora donde se usa, con sesión.

Pruebas: `LectorNfcDescargaTest` (con y sin programa, un solo sistema, tipos y huella, sin sesión, límite, JSON alterado, dentro de la app), `DesplegarScriptTest` (instalación, reemplazo, conservar, huella distinta, JSON con rutas o comandos), `FlujosAppAndroidTest` (flujo nuevo: SHA fijados, YAML, pruebas de Go en Windows y Mac, no detiene el paquete), `MatrizDeRutasTest` (ruta libre con sesión). En Go: `uid`, `rebote`, `config`, `registro`, tamaño de `INPUT` (Windows), plist (Mac), sin red, registro sin UID.

**Criterios UX:** (2) versión, tamaño y huella los escribe la CI; (4) «Descargar para Windows/Mac» son **enlaces** de descarga, no botones de enviar (como «Descargar app»); (5) no hay formulario; (7) la huella va plegada; 1, 3, 6 y 8 no aplican. Sin tablas, migraciones ni permisos nuevos; Accidentes no se toca.

## Cómo probarlo

1. Descarga el `.exe` o el `.zip` (artefactos del PR o Mi cuenta en QA).
2. Windows: ábrelo (SmartScreen → Más información → Ejecutar de todas formas). Mac: a Aplicaciones, clic derecho → Abrir, permiso de Accesibilidad.
3. Conecta el ACR1252U: el menú dice «Lector listo: ACS ACR1252 1S CL Reader PICC 0» (la ranura SAM no aparece).
4. Bloc de notas: acerca una tarjeta → UID + salto de renglón; déjala encima → no se repite; retírala y acércala → se repite; desconecta y conecta el lector → «Sin lector» y de vuelta «Lector listo».
5. Plataforma: **Prestar llave** con una llave que tenga esa etiqueta asignada → se elige sola.
6. Registro: «Tarjeta …8000 escrita (7 bytes, hex) desde ACS …».

## Firma de código (futuro)

Hoy **no hay certificado**: Windows SmartScreen avisa «Windows protegió su PC» y Gatekeeper pide abrir con clic derecho (en macOS 15, «Abrir de todos modos» en Privacidad y seguridad). Para quitar los avisos:

- **Windows:** certificado de firma de código (OV, o mejor EV/Azure Trusted Signing para reputación inmediata en SmartScreen). En el job de Windows, después de compilar: `signtool sign /fd SHA256 /tr http://timestamp.digicert.com /td SHA256 /f cert.pfx /p $env:PASS smart-centinel-lector-nfc-windows.exe` con el `.pfx` y su contraseña como **secretos** (mismo patrón que la llave de Android: variables de entorno, archivo en `$RUNNER_TEMP`, borrado con `if: always()`), o la acción de Azure Trusted Signing.
- **Mac:** cuenta Apple Developer (99 USD/año), certificado **Developer ID Application** como secreto (p12 en base64), `codesign --force --options runtime --timestamp --sign "Developer ID Application: …" "<app>"` (en lugar de `-s -`), luego `xcrun notarytool submit … --wait` con una clave de App Store Connect y `xcrun stapler staple`. Con firma estable, el permiso de Accesibilidad se conserva entre versiones.
- El hash del archivo cambiará (lo calcula el job de datos después de firmar: firmar **antes** de `juntar`).

## Cómo revertir

- **Código:** «Revert» del PR. Se quitan `puente-nfc/`, el flujo, los jobs de `ci.yml`/`paquete.yml`, la ruta, la tarjeta de Mi cuenta y el paso de `desplegar.sh`. Sin migraciones ni permisos.
- **Servidor:** `shared/storage/app/private/lector-nfc/` queda sin usarse; se puede borrar con el Administrador de archivos.
- **Computadoras:** el programa sigue funcionando (no depende del servidor). Para quitarlo: menú → apagar **Iniciar con el sistema** → **Salir** y borrar el `.exe` (Windows) o la app de Aplicaciones (Mac); opcional borrar las carpetas `SmartCentinelLectorNFC` de configuración y registro.
