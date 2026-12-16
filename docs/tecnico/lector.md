# Lector universal y base de inventarios

Decisión y razones: [ADR-0005](../decisiones/ADR-0005-lector-universal-nfc-rfid-qr.md).

## Piezas

| Pieza | Archivo |
|---|---|
| Normalización de lo leído | `app/Support/Lector/Etiqueta.php` |
| Contrato de un registro identificable | `app/Support/Lector/Identificable.php` |
| `codigo_qr` + `etiqueta_nfc` listos | `app/Models/Concerns/TieneIdentificador.php` |
| Búsqueda | `app/Services/Lector/Lector.php` |
| Tipos registrados | `config/lector.php` |
| Endpoints | `app/Http/Controllers/LectorController.php` |
| Componente | `resources/views/componentes/lector.blade.php` + bloque "Lector universal" en `public/js/plataforma.js` |
| Lectores NFC USB en la computadora (PC/SC, p. ej. ACS ACR1252U) | Programa puente de Windows y Mac (`puente-nfc/`): lee el UID con `FF CA 00 00 00` y lo escribe como teclado + Enter; la plataforma no cambia. Ver [puente-nfc.md](puente-nfc.md) |
| NFC dentro de la app de Android | `public/js/nfc-app.js` (`NDEFReader` sobre el plugin nativo `LectorNfc`; solo con el user-agent de la app). Ver [app-movil.md → NFC en la app](app-movil.md#nfc-en-la-app) |
| Lectura de QR sin `BarcodeDetector` | `public/vendor/jsqr/jsQR.js` (jsQR 1.4.0, Apache-2.0; se carga solo al abrir la cámara) |
| Bajas con voucher | `app/Services/Inventarios/Vouchers.php`, `app/Models/VoucherReposicion.php` |

## Endpoints

| Método y ruta | Qué hace |
|---|---|
| `GET /lector/resolver?entrada=…&tipos=llave,colaborador` | JSON `{resultados: [{tipo, id, titulo, detalle, activo, sede_id, url}]}`, con un máximo de 5 resultados (primero los activos) |
| `GET /e/{codigo}` | Abre la pantalla del registro (`urlLector()`), o 404 |

- Ambos requieren sesión. Sin sesión, `/e/{codigo}` pide entrar y luego continúa.
- Solo buscan en la empresa de trabajo y en los tipos con permiso `permisoLector()`.
- `resolver` tiene un límite de 120 consultas por minuto.

## Cómo se busca

Para cada lectura se arma una lista de candidatos:

1. **Si es una dirección** `/e/{codigo}` o `/qr/{codigo}`, se busca solo por `codigo_qr`.
2. **Si no, se buscan todas las formas del mismo chip.** Se quitan separadores y se pasa a mayúsculas. Si es decimal, se convierte a hexadecimal (normal y con los bytes invertidos); si es hexadecimal de 4 a 7 bytes, a decimal (con y sin ceros a la izquierda). Ejemplo: `00:bc:61:4e` = `0012345678` = `4E61BC00`.
3. **Coincide** si alguno de los candidatos es igual a `etiqueta_nfc`, a `codigo_qr` o a la columna legible del modelo (`$columnaLegible`: `num_empleado`, `placas`, `nomenclatura`…).

## Usar el componente

```blade
{{-- Buscar: guarda el id elegido en "colaborador_id" --}}
@include('componentes.lector', ['id' => 'prestamo_colaborador', 'etiqueta' => 'Colaborador solicitante',
    'tipos' => 'colaborador', 'nombre' => 'colaborador_id', 'requerido' => true])

{{-- Asignar una tarjeta a un registro: guarda lo leído en "etiqueta_nfc" --}}
@include('componentes.lector', ['id' => 'llave_nfc', 'etiqueta' => 'Etiqueta NFC / RFID (opcional)',
    'modo' => 'capturar', 'nombre' => 'etiqueta_nfc', 'valor' => $llave->etiqueta_nfc])
```

- **Eventos:**
  - `lector:elegido`: `detail` es el registro.
  - `lector:capturado`: `detail` es el texto leído.
- **Al editar,** `window.Lector.elegir(caja, {id, titulo, detalle, activo})` llena un lector de búsqueda.
- **Al cerrar** el `<dialog>` que lo contiene, el lector vuelve a su estado inicial.
- **Al asignar una etiqueta,** el servidor normaliza con el trait y valida que no esté ocupada (`Modelo::etiquetaOcupada($valor, $exceptoId)`). El mensaje debe decir qué registro la tiene.

## Búsqueda sin Enter (Ronda 5, LL-04)

En modo **buscar**, el lector consulta solo mientras se escribe: espera **350 ms** sin teclear y al menos **2 caracteres** (`ESPERA_MS`, `MINIMO` en el bloque "Lector universal"). Reglas:

- **Enter** (lo que mandan los lectores USB/Bluetooth tipo teclado al terminar) cancela la espera y busca al momento; pegar también busca al momento.
- Solo cuenta la respuesta de la última búsqueda (`_turnoLector`); si la persona siguió escribiendo, la respuesta vieja se descarta.
- Con un resultado se elige solo; con varios se muestran para tocar; sin resultados, en la búsqueda automática el aviso es informativo («Sin coincidencias… todavía»), y con Enter es el error de siempre.
- El modo **capturar** no busca: solo guarda lo leído.

## Código e identificación (Ronda 5)

Diálogo común «Código e identificación» para **todas** las fichas con QR, en lugar de abrir otra página (petición del dueño en LL-05 y VE-04).

| Pieza | Archivo |
|---|---|
| Botón de la ficha | `resources/views/componentes/boton-identificacion.blade.php` (parámetros con prefijo `ident…`, porque un `@include` hereda las variables de la vista) |
| Diálogo (uno por página) | `resources/views/componentes/codigo-identificacion.blade.php` |
| Servicio | `app/Services/Lector/Identificacion.php` |
| Controlador | `app/Http/Controllers/IdentificacionController.php` |
| Comportamiento y estilos | bloque "Ajustes Ronda 5" de `plataforma.js`, `plataforma.css` y `modos-pantalla.css` |

| Método y ruta | Nombre | Permiso | Qué hace |
|---|---|---|---|
| `GET /identificacion/{tipo}/{id}/qr` | `identificacion.qr` | `<modulo>.ver` | QR en SVG (local, `bacon/bacon-qr-code`) con `/e/{codigo_qr}` |
| `PUT /identificacion/{tipo}/{id}/etiqueta` (`etiqueta_nfc`, vacío = quitar) | `identificacion.etiqueta` | `<modulo>.editar` | Asigna o quita la etiqueta NFC/RFID; JSON `{ok, etiqueta, mensaje}`; 60 por minuto |

- `{tipo}` es la clave de `config/lector.php`; el módulo de permisos sale de `permisoLector()` (`llaves.ver` → `llaves`). Tipo desconocido → 404.
- Empresa de trabajo (tenant), sedes del permiso (el `sede_id` de `resumenLector()`) y alcance «propios» (`creado_por`): fuera de eso → **404**; sin el permiso → **403**.
- La etiqueta se normaliza (`Etiqueta::normalizar`) y no puede estar en **ningún** registro de la empresa de **ningún** tipo registrado (el lector no sabría cuál abrir): «Esa tarjeta o etiqueta NFC/RFID ya está asignada a la llave «HDC-101». Quítala de ahí primero o usa otra.».
- Auditoría: `<modulo>.etiqueta_asignada` / `<modulo>.etiqueta_quitada` con antes y después.
- El diálogo: título y detalle, QR, dirección con **Copiar** (portapapeles o selección), **Imprimir …** (abre la página de impresión del módulo, si hay permiso) y, con permiso de editar, **Asignar etiqueta NFC / RFID** con `componentes.lector` en modo capturar: lo leído con Enter o NFC se guarda solo.
- Fichas que lo usan: Vehículos (Imprimir calcomanía), Llaves (Imprimir etiqueta; se abre solo después de reactivar con `session('identificacion')`), Gafetes, Equipos de seguridad, Equipos de Protección Civil, Colaboradores (sin imprimir), Lost & Found (lista y ficha). Procedimientos aún no existe en `develop`: cuando llegue, solo agrega el botón y el diálogo. Se retiraron los diálogos propios «Ver QR» de Equipos y Equipos PC (las rutas `equipos.qr` y `equipos_pc.qr` siguen existiendo).

```blade
@include('componentes.boton-identificacion', ['identTipo' => 'llave', 'identRegistro' => $l, 'identTitulo' => $l->nomenclatura,
    'identDetalle' => $l->sede?->nombre, 'identImprimir' => route('llaves.imprimir', ['llaves' => [$l->id]]),
    'identImprimirTexto' => 'Imprimir etiqueta', 'identEditable' => $editable])
{{-- …y una vez al final de la página: --}}
@include('componentes.codigo-identificacion')
```

## Agregar un tipo nuevo

1. **Migración:** `codigo_qr` (string 32, único) y `etiqueta_nfc` (string 64, nullable, `unique(['empresa_id','etiqueta_nfc'])`).
2. **Modelo:** `implements Identificable`, `use TieneIdentificador`, `$columnaLegible` opcional, y los métodos `tipoLector()`, `permisoLector()`, `resumenLector()` y `urlLector()`.
3. **Registro:** su línea en `config/lector.php`.
4. **Etiquetas impresas:** el QR codifica `route('lector.ir', $registro->codigo_qr)`. Se genera localmente con `bacon/bacon-qr-code`, como la calcomanía vehicular.
5. **Ficha:** el botón `componentes.boton-identificacion` y el diálogo `componentes.codigo-identificacion` (sección anterior). Agrega el nombre del tipo en `Identificacion::NOMBRES` para el mensaje de etiqueta ocupada.

## Vouchers de reposición (base)

`Vouchers::validar($request->all())` valida el formulario de baja:

- `motivo`: extraviado, dañado o robado;
- `descripcion`;
- `aplica_cobro`;
- `monto` y `colaborador_id`, obligatorios si hay cobro; el colaborador debe ser de la empresa.

`Vouchers::darDeBaja($actor, $origen, 'llave'|'gafete'|'equipo', $descripcion, $datos, fn () => …marcar baja…, $referenciaCosto)`:

- marca la baja y crea el voucher en una sola transacción;
- el folio tiene la forma `VR-aamm-nnnnn`, único;
- recuerda el costo para sugerirlo después (`costoSugerido()`);
- audita `vouchers.creado`.

La pantalla de Vouchers y la impresión triple viven en su propio módulo.

## Qué se corrigió respecto a SEGCAT

- **Web NFC (solo Android)** deja de ser la única vía para NFC: se suman lectores en modo teclado (PC, Mac, iPhone, iPad) y QR con cámara también en iPhone.
- **jsQR** ya no se carga de un CDN en cada pantalla: se aloja en la plataforma y solo se descarga al abrir la cámara.
- **El número de serie** de la tarjeta se guarda normalizado y se reconoce aunque el lector lo entregue en otro formato.
- **Los QR** dejan de llevar consecutivos adivinables (`id`) y ya no se generan en `api.qrserver.com`, que filtraba datos a terceros.
- **La baja con voucher** era código repetido en cada módulo. Ahora es un servicio con transacción y auditoría.

## Ronda 6

- **GV-03**: el componente acepta `'duplicado' => route('identificacion.etiqueta-duplicado', ['<tipo>', 0])` en modo capturar: el aviso «ya la tiene X» sale en vivo debajo del lector al teclear o al leer la tarjeta (ver `avisos-duplicado.md`). Lo usan las ediciones de Llaves, Gafetes, Equipos y Equipos PC y el diálogo «Código e identificación».
- **LL-06**: la impresión masiva de etiquetas de todos los tipos está en Padrones → **Etiquetas QR** (ver `etiquetas-qr.md`). Un tipo nuevo de `config/lector.php` aparece ahí solo.
- El título de los equipos de seguridad es «Serie: …» (EQ-04).

## Ronda 8: etiqueta NFC/RFID única en todos los formularios

`App\Services\Lector\Identificacion::exigirEtiquetaLibre($etiqueta, $registroActual)` es la **única** regla: la etiqueta (normalizada) no puede estar en otro registro de la empresa de **ningún** tipo de `config/lector.php` (el registro que se edita no choca consigo mismo). La usan el diálogo «Código e identificación» (todos los tipos: colaboradores, vehículos, Lost & Found, procedimientos…) y los formularios propios de Llaves, Gafetes, Equipos y Equipos PC; antes Llaves y Gafetes solo revisaban su propio tipo, así que el aviso en vivo decía «ya la tiene…» pero al guardar se aceptaba. Mensaje único: «Esa etiqueta ya la tiene <la llave / el gafete / el colaborador / el vehículo…> «<nombre>». Quítasela primero o usa otra.» Un tipo nuevo solo necesita estar en `config/lector.php` y en `Identificacion::NOMBRES`.

## Acción más probable al escanear fuera de un formulario (ADR-0014)

`GET /e/{codigo}` consulta `App\Services\Lector\AccionesLector`: con una llave prestada ofrece **Recibir**, con una llave en caseta **Prestar** y con un equipo en una responsiva **Recibir (OK)**, en la vista `lector.acciones` (con «Solo ver la ficha»). Sin acción probable o sin permiso, redirige a `urlLector()` como antes; el gafete en uso sigue yendo directo a «Dar salida». Detalle: [caseta-y-activos.md](caseta-y-activos.md).

## Etapa 8 · C-44: personas y empresas externas

- `Persona` (tipo `persona`, permiso `visitantes.ver`) y `Proveedor` (tipo `proveedor`, permiso `proveedores.ver`) implementan `Identificable` con `TieneIdentificador`. Migración `2026_11_18_000100_personas_y_empresas_externas_en_el_lector`: `codigo_qr` (único, se llena a los existentes) y `etiqueta_nfc` (`unique(empresa_id, etiqueta_nfc)`); `down()` quita índices y columnas.
- Columna legible: la empresa externa se encuentra por `rfc`. La persona **no** por el folio de su identificación (dato personal enmascarado para quien solo consulta).
- Sin sede: `resumenLector()['sede_id']` es `null` (el padrón es de toda la empresa).
- Fichas: botón «Código e identificación» en Personas (visible también para quien solo consulta; asignar tarjeta pide `visitantes.editar`) y en Empresas externas; «Imprimir su etiqueta» lleva a Etiquetas QR filtrada (`etiquetas_qr.ver` + permiso de imprimir del padrón). Etiquetas QR los ofrece solos («Personas externas», «Empresas externas»).
- Regla única de tarjeta: `Identificacion::NOMBRES` agrega «la persona» y «la empresa externa».
- Pruebas: `tests/Feature/Seguridad/EtapaOchoLectorTest.php`.

### Acción probable de la caseta (C-44)

`AccionesLector::deCaseta()` para `colaborador`, `vehiculo`, `persona` y `proveedor` (`AccionesLector::DE_CASETA`, tipo → columna de `accesos`):

| Situación | Acción |
|---|---|
| Acceso `en_sitio` de entrada con esa columna, en el alcance de `accesos.editar` | **Dar salida** → `accesos.index?salida=<nombre o placas>` (la salida a la vista con la revisión de gafete e identificación de C-15) |
| Restringido (`RestringibleEnAcceso`) | Aviso con `textoRestriccion()` y sin acción (`aviso => true`: la vista se muestra aunque no haya botones) |
| Activo, con `accesos.crear` y alguna sede para registrar | **Nuevo ingreso** → `GET /accesos/ingreso/{tipo}/{id}` (`accesos.ingreso-desde-lector`) |
| Otro caso | Redirige a la ficha, como antes |

`AccesoController::ingresoDesdeLector` no guarda nada: arma la entrada anterior (`withInput`, `_dialogo=ingreso`) y la bitácora reabre el Registro Inteligente de Ingreso como tras un aviso: colaborador (`colaborador_id`, su sede si la atiende), persona (`persona_id`, `nombre`, su tipo y su empresa), empresa externa (`proveedor_id`, `empresa_procedencia`; contratista si su categoría lo es) y vehículo (`modo_arribo=auto`, `vehiculo_id`, `placas` y su dueño: colaborador, empresa o visita). Con una sola sede, se elige sola. Registro de otra empresa o de baja → 404; sin `accesos.crear` → 403. Pruebas: `EtapaOchoAccionesLectorTest`.

### Dar salida con la tarjeta o el QR del padrón (C-44)

`ConsultaAccesos::buscarEnSitio()` (salida a la vista y «Buscar y Dar Salida») también busca, con `padronesLeidos()`, el colaborador, la persona, la empresa externa o el vehículo cuyo `codigo_qr` (dirección `/e/…`) o `etiqueta_nfc` (cualquiera de sus formas) coincide con lo leído, y devuelve sus accesos en sitio. Solo con una sola palabra: un nombre completo se busca como siempre.

## Búsqueda propia y lista dibujada por la pantalla (4 dic 2026, «Prestar llave» en tres pasos)

- Parámetros nuevos del componente (modo buscar): `url` (otra dirección que responde igual, `{resultados: [...]}`; si ya trae `?`, el lector agrega `&entrada=…`), `listaPropia` (el lector no elige ni pinta: dispara `lector:resultados` con `{texto, lista, automatica}` y la pantalla dibuja la lista dentro de `[data-lector-opciones]`, y elige con `window.Lector.elegir()`) y `detalle` (lo elegido se muestra en dos renglones: `<strong>` y `<small>`; con `listaPropia` siempre). Cámara, NFC, lector USB, pegar, la espera de 350 ms y el «solo cuenta la última respuesta» siguen en el lector.
- **Llave por ID externo**: `Llave::scopeCoincideConLectura()` agrega `id_externo` (exacto, en mayúsculas) a lo de `TieneIdentificador`, en todos los lectores con `tipos=llave`.
- Lo usa la ventana «Prestar llave» (ver [prestamo-llaves.md](prestamo-llaves.md)).

## Lecturas que llegan de fuera del campo (16 dic 2026, NFC activo en «Prestar llave»)

- `window.Lector.leer(caja, texto)`: busca `texto` en ese campo como si se hubiera escaneado ahí (misma ruta que Enter del lector USB: `resolver(caja, texto, false)`, respeta `url` y `listaPropia`).
- `window.Lector.textoNfc(evento, capturar)`: lo que se busca con una lectura NFC (primer registro de texto o dirección; si no hay o `capturar`, el número de serie). Lo usan el botón de la antena y el NFC que escucha solo.
- El NFC que arranca solo es **opt-in por pantalla** (`dialog[data-nfc-auto]`, hoy solo «Prestar llave» en el celular; ver [prestamo-llaves.md](prestamo-llaves.md), «NFC activo de entrada…»). Las demás pantallas con el lector siguen con el botón de la antena.
