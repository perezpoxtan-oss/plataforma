# Préstamo de llaves

Réplica de la "Bitácora de Llaves" de SEGCAT (`modules/llaves/bitacora_llaves.php`, `bitacora_llaves_proceso.php`, `llave_historial_ajax.php`, `reporte_llaves_excel.php`; §4.16 del inventario funcional). Menú **Operación → Caseta y Control → Préstamo de llaves**. Usa el [Catálogo de llaves](llaves.md), los [Colaboradores](colaboradores.md) y el [lector universal](lector.md).

## Piezas

| Pieza | Archivo |
|---|---|
| Modelo | `app/Models/PrestamoLlave.php` (+ `Llave::prestamoAbierto()`) |
| Reglas | `app/Services/PrestamoLlaves/AdministradorPrestamosLlaves.php` |
| Búsquedas de «Prestar llave» | `app/Services/PrestamoLlaves/BuscadorPrestamo.php` (la llave; quién la recibe) |
| Pantalla | `app/Http/Controllers/Operacion/PrestamoLlaveController.php` |
| Vistas | `resources/views/operacion/prestamo-llaves/index.blade.php`, `_ficha.blade.php` (ficha "LLAVE FUERA"), `_historial.blade.php`, `_sede-prestar.blade.php` (píldora de sede del diálogo) |
| Comportamiento | bloque "Operación: Préstamo de llaves y Responsivas" al final de `public/js/plataforma.js` |
| Estilos | bloque del mismo nombre al final de `public/css/plataforma.css` y `public/css/modos-pantalla.css` |
| Pruebas | `tests/Feature/Seguridad/PrestamoLlavesTest.php`, `EtapaDosActivosTest.php` (reglas C-17 y nota de otro departamento), `PrestarLlaveTresPasosTest.php` (tres pasos, búsquedas y campos enviados) |

## Tabla (migración `2026_10_10_000210_crear_prestamos_llaves_y_responsivas`)

**`prestamos_llaves`** (SEGCAT: `bitacora_llaves`):

| Columna | Qué guarda |
|---|---|
| `empresa_id`, `sede_id` | Empresa y sede (la de la llave) |
| `llave_id`, `colaborador_id` | Qué llave y quién se la llevó |
| `tipo_garantia` | `gafete_interno`, `ine`, `licencia`, `pasaporte`, `ninguna` (en pantalla: GAFETE INTERNO, INE…) |
| `folio_garantia` | Folio o detalle de la identificación (mayúsculas, opcional, 80) |
| `estado` | `en_uso` → `devuelta` |
| `prestado_en`, `entregado_por` | Salida (UTC) y guardia que entregó |
| `devuelto_en`, `recibido_por` | Regreso (UTC) y guardia que recibió |
| `anulado`, `anulado_en`, `anulado_por` | Captura equivocada (no se borra) |
| `excepcion_motivo` | Motivo escrito al prestar sin cumplir una regla (vencida, horario, responsable permanente) |
| `nota_departamento` | Nota automática si quien se la lleva no es del departamento o puesto de la llave (4 dic 2026) |
| `llave_en_uso` | Columna generada: `llave_id` si está en uso y no anulado; `NULL` si no. **Única**: la base impide que una llave quede prestada dos veces |
| `creado_por`, `actualizado_por`, timestamps | Auditoría |

`colaborador_id` está registrado en `AdministradorColaboradores::REFERENCIAS` (al unir un provisional, sus préstamos pasan al registro correcto).

## Endpoints

| Método y ruta | Nombre | Permiso | Qué hace |
|---|---|---|---|
| `GET /prestamo-llaves` | `prestamo_llaves.index` | `prestamo_llaves.ver` | Pestañas Llaves en Uso / Historial de Entregas (últimos 300) y el diálogo "Prestar Llave" |
| `GET /prestamo-llaves/revisar?sede_id=&llave_id=&colaborador_id=` (o `receptor_tipo`/`receptor_id`) | `prestamo_llaves.revisar` | `prestamo_llaves.crear` | Solo informa, antes de guardar: `{nota, reglas, mensaje}` (nota de otro departamento; reglas que pedirán motivo). Datos incompletos, de otra sede o fuera del alcance: todo `null`/vacío. `prestar()` revisa todo de nuevo |
| `GET /prestamo-llaves/buscar-llave?entrada=&sede_id=` | `prestamo_llaves.buscar-llave` | `prestamo_llaves.crear` | Paso ① de «Prestar llave». `{resultados: [...]}` como el lector universal. Exactas (QR/URL, etiqueta NFC, nombre o **ID externo** completos, aunque estén de baja) y, desde 2 letras, parecidas por nombre, ID externo o descripción (solo activas). Solo en las sedes donde presta; primero las de `sede_id`. Cada una: `estado` (`disponible`, `en_uso`, `no_regreso`, `baja`), `estado_texto` («En uso: Juan Pérez»), `seleccionable`, `exacto`, `vencida`, `id_externo`, `detalle` y `recibir` (16 dic 2026: `null`, o el préstamo por recibir si el actor tiene `prestamo_llaves.editar` en su sede: `{id, folio, url, quien, quien_detalle, desde, hace, garantia, sin_garantia, no_regreso}`). Límite 120/min |
| `GET /prestamo-llaves/receptores?entrada=&sede_id=` | `prestamo_llaves.receptores` | `prestamo_llaves.crear` | Paso ② («¿Quién la recibe?»): un solo buscador. Colaboradores activos que trabajan en `sede_id` (o en las sedes donde presta) o corporativos, **solo si el rol tiene `colaboradores.ver`** (como el lector de siempre), por nombre, número de empleado o gafete/QR; personas del padrón (nombre o su empresa) y empresas externas (como el selector C-16: sin pedir permiso del padrón, solo nombre y empresa). Cada una: `tipo`, `insignia` (Colaborador / Residente / Externo / Empresa), `detalle`, `iniciales`, `restringido`, `seleccionable`, `exacto`. Límite 120/min |
| `POST /prestamo-llaves` | `prestamo_llaves.store` | `prestamo_llaves.crear` | Prestar. Con `Accept: application/json` responde **201** `{ok, mensaje, llave_id, ficha}` (la ficha ya dibujada) o **422** `{errores}`; sin JavaScript redirige |
| `PATCH /prestamo-llaves/{id}/recibir` (`resultado=ok\|danado\|no_regreso`) | `prestamo_llaves.recibir` | `prestamo_llaves.editar` | EN USO (o NO REGRESÓ) → DEVUELTA; `no_regreso` = lo mismo que `.../no-regreso`. Sin JavaScript redirige; con `Accept: application/json` (ventana «Recibir llave») responde **200** `{ok, tipo (ok\|aviso), mensaje, prestamo_id, llave_id, siguientes: [{texto, url}]}` o **422** `{ok: false, mensaje}` |
| `PATCH /prestamo-llaves/{id}/no-regreso` | `prestamo_llaves.no-regreso` | `prestamo_llaves.editar` | EN USO → NO REGRESÓ (también JSON con `Accept: application/json`) |
| `PATCH /prestamo-llaves/{id}/anular` | `prestamo_llaves.anular` | `prestamo_llaves.eliminar` | Anular (captura equivocada) |
| `PATCH /prestamo-llaves/{id}/reactivar` | `prestamo_llaves.reactivar` | `prestamo_llaves.eliminar` | Quitar la anulación |
| `GET /prestamo-llaves/llaves/{llave}/historial` | `prestamo_llaves.historial` | `prestamo_llaves.ver` | Fragmento HTML "Historial de Movimientos" (últimos 15) |
| `GET /prestamo-llaves/exportar?sede=&estado=en_uso\|devuelta\|anulado&desde=&hasta=` | `prestamo_llaves.exportar` | `prestamo_llaves.exportar` | CSV `Auditoria_Llaves_<fecha>.csv` (UTF-8 con BOM); `desde`/`hasta` son días de la hora local |

- Todo corre con la empresa de trabajo fijada en el Tenant. Un préstamo o una llave de otra empresa, o fuera del alcance, responde **404**.
- **Alcance** (`AdministradorPrestamosLlaves::limitar()`): con alcance de sede se ve, presta, recibe, anula y exporta solo en sus sedes; con "propios", además, solo lo que él registró.

## Permisos

SEGCAT usaba `llaves.ver | crear | editar | eliminar`. Ahora el módulo tiene los suyos (`prestamo_llaves.*`), separados del Catálogo:

| Acción | Permiso | Plantillas que lo traen |
|---|---|---|
| Ver la bitácora y el historial | `prestamo_llaves.ver` | todas las de Seguridad |
| Prestar | `prestamo_llaves.crear` | Administrador, Jefe, Asistente de seguridad, Supervisor, **Agente** |
| Recibir | `prestamo_llaves.editar` | ídem |
| Anular / Reactivar | `prestamo_llaves.eliminar` | Administrador, Jefe (el Agente **no** anula) |
| Excel (Auditoría) | `prestamo_llaves.exportar` | Administrador, Director, Jefe, Asistente de seguridad, Supervisor |

El lector necesita además `llaves.ver` (tipo `llave`) y `colaboradores.ver` (tipo `colaborador`), que todas esas plantillas ya tienen.

## Reglas

- **Prestar** (todo se revalida en el servidor, en una transacción con la llave bloqueada):
  - la **sede** debe ser activa y de las del usuario (`prestamo_llaves.crear`);
  - la **llave** debe existir en la empresa, estar **activa**, ser **de esa sede** y **no estar en uso** (un préstamo anulado no cuenta). El mensaje dice quién la tiene;
  - el **colaborador** debe estar activo, no ser un duplicado ya unido, y trabajar en la sede (sede principal o adicional) o ser corporativo (sin sede fija). **Los provisionales sí cuentan** (SEGCAT: solo "estatus = 1"; RH los valida después y, si eran duplicados, el préstamo se mueve);
  - la **garantía** es obligatoria (GAFETE INTERNO por omisión, como SEGCAT); el folio es opcional.
- **Recibir**: solo EN USO y no anulado. Guarda `devuelto_en` y `recibido_por`.
- **Anular**: solo un préstamo EN USO no anulado. La llave queda libre de inmediato y el préstamo pasa al Historial marcado ANULADO.
- **Reactivar**: solo un anulado. Si estaba EN USO y esa llave ya se volvió a prestar, se rechaza ("No se puede reactivar — esa llave ya se volvió a prestar…").
- **Transiciones prohibidas** (mensaje claro, sin cambios): recibir dos veces, recibir o anular un anulado, anular uno devuelto, reactivar uno que no está anulado.
- **Dar salida** (antes «Guardar y capturar siguiente»): el diálogo se envía por `fetch`; al guardar pinta la ficha nueva, limpia llave, colaborador y garantía, deja la sede y vuelve a poner el cursor en la llave (el lector USB escribe ahí). Avisa en pantalla si la llave escaneada ya está fuera o es de otra sede.
- **Sede sugerida**: si el usuario tiene una sola sede, ya viene elegida; si no, la de su colaborador.
- **Auditoría**: `prestamo_llaves.otro_departamento` (`{llave, nota}`; «Préstamo a otro departamento»), `prestamo_llaves.excepcion`, `prestamo_llaves.creado` (su foto lleva `nota_departamento`), `prestamo_llaves.recibido`, `prestamo_llaves.anulado`, `prestamo_llaves.reactivado` (con llave, garantía y estado).
- **Fechas**: se guardan en UTC y se muestran con `@fecha` (hora local). En "Llaves en Uso" la salida de hoy se ve solo con la hora; la de otro día, con la fecha.
- Sin N+1: la lista carga sede, llave, colaborador y guardias con `with()`.

## «Prestar llave» en tres pasos (pedido del dueño, 4 dic 2026, sobre el boceto aprobado)

Reemplaza el diálogo simple de abajo (la nota de otro departamento y las reglas siguen igual).

**Pasos.** Una sola ventana con ① **Llave** → ② **¿Quién la recibe?** → ③ **¿Qué deja en garantía?**. Cada número se vuelve ✓ verde al completarse (② cuando hay persona; ③ cuando la persona toca una garantía) y ① se vuelve **!** rojo con la tarjeta roja cuando aparece «Aprobar por excepción». Los pasos que faltan se ven atenuados y el ③ no muestra sus botones hasta tener llave y persona (solo con JavaScript: sin él todo está a la vista). Botón principal grande abajo que nombra la llave («Dar salida a HDC-VISTA-MAR»; «Dar salida por excepción» si hay excepción; claro mientras falta algo, pero tocarlo dice qué falta). Cerrar solo con la ✕. La sede es una píldora junto al título (un `<select>` estilizado; con una sola sede no se puede tocar) y al elegir una llave de otra sede donde presta, la píldora cambia sola a la de la llave. «Lector listo» con punto verde (se oculta en el celular).

**Búsquedas.** Los dos campos son el mismo `componentes.lector` (QR con cámara, NFC del celular, lector USB que termina con Enter, pegar o teclear) con dos parámetros nuevos: `url` (busca en `prestamo_llaves.buscar-llave` o `prestamo_llaves.receptores` en vez del lector universal) y `listaPropia` (el lector avisa con el evento `lector:resultados` y la pantalla dibuja la lista). Se elige sola si hay **una** coincidencia exacta disponible (escaneo o nombre completo); si no, lista con el nombre en negritas y una línea pequeña: «ID externo **VC-0001**87 · Electrónica · Disponible» (lo que coincide resaltado con `<mark>`, sin HTML del servidor) o «Mariana López · [Colaborador] · Núm. 1007 · Recepción». Lo que no se puede elegir (en uso, «No regresó», de baja, acceso restringido) sale deshabilitado. Elegido, queda en una tarjeta verde de dos renglones (`detalle` del lector, también nuevo) con «Cambiar»; la persona lleva sus iniciales.

**Mismos campos.** `sede_id`, `llave_id`, `receptor_tipo` + `colaborador_id` (colaborador) o `receptor_id` (persona o empresa; el otro va deshabilitado y no viaja), `tipo_garantia` (ahora radios con los valores reales de `PrestamoLlave::GARANTIAS_OPCIONES`; «Ninguna (Riesgo)» solo si la empresa no exige garantía), `folio_garantia` y `excepcion_motivo`. El folio está debajo de la garantía en la computadora y detrás de «+ Agregar folio de la identificación» en el celular (se abre solo si trae algo; con «Credencial de empleado» se sigue llenando solo con el número de la credencial). Tras un error sin JavaScript la ventana vuelve con la llave y la persona elegidas (`old()`).

**ID externo en el lector universal.** `Llave::scopeCoincideConLectura()` agrega `id_externo` exacto a lo del trait (`TieneIdentificador`): escanear o teclear «VC-000187» encuentra la llave en cualquier lector, incluido «Recibir: escanea la llave que te devuelven».

**Tamaño.** Computadora: 560 px y sin scroll con llave, persona, nota y garantía (la caja de excepción sí puede pedir scroll). Celular (≤ 575 px): pantalla completa, botón fijo abajo, toques ≥ 44 px. Fuente y colores de `plataforma.css` (Plus Jakarta Sans y `--color-primario`); Noche y Sol en `modos-pantalla.css`.

## NFC activo de entrada y recibir en la misma ventana (pedido del dueño, 16 dic 2026)

> «quiero que en la versión móvil la función de lectura NFC que venga activa y que también podamos hacer la devolución de la llave dentro del mismo modal»

**NFC activo de entrada (solo celular).** `PrestamoLlaveController::nfcAutomatico()` decide por el user-agent: `app` (la app de Android, `AppMovil::es()`), `web` (cualquier otro Android: Chrome con Web NFC) o `null` (computadora, iPhone). Con valor, el `<dialog>` lleva `data-nfc-auto="app|web"` y una línea de estado `[data-nfc-auto-estado]` arriba de los pasos; sin valor no se dibuja nada y la ventana es la de siempre (opt-in: el resto de pantallas con el lector universal no cambian). `plataforma.js` (bloque «NFC activo de entrada», dentro de Préstamo de llaves) vigila el atributo `open` del diálogo (`MutationObserver`) y:

- **app**: llama a `NDEFReader.scan()` del puente nativo (`nfc-app.js`) al abrir; no pide permiso ni toque. Sin plugin: «Actualiza la app…»; NFC apagado: aviso + **Abrir ajustes de NFC** y, al volver a la app (`visibilitychange`), vuelve a intentar solo; sin NFC: «Este teléfono no tiene NFC: usa la búsqueda, el QR o el lector.».
- **web**: `navigator.permissions.query({name: 'nfc'})`. `granted` → `scan()` sin tocar nada; `prompt` (o sin API de permisos) → un solo botón grande **Activar NFC** (`scan()` dentro del toque; desde ahí el permiso queda dado y las siguientes veces arranca solo); `denied` → mensaje para permitirlo en los ajustes del navegador. Navegador sin Web NFC: «Este navegador no lee NFC…».
- Escuchando: clase `nfc-escuchando` en el diálogo (oculta los botones de antena de cada campo: una sola lectura a la vez) y «NFC listo · acerca la llave o el gafete» con punto verde. Al cerrar: `AbortController.abort()` (deja de escuchar; en la app el polyfill quita al lector de su lista).
- **A qué paso va lo leído** (`leerNfcAuto`): sin llave, o en modo Recibir → ① Llave (si había una, se suelta primero); con llave → ② ¿Quién la recibe? (reemplaza a la persona). El texto se saca igual que el botón de la antena (`Lector.textoNfc`: registro de texto o dirección; si no hay, número de serie) y se busca con `Lector.leer(caja, texto)` como si se hubiera escaneado en ese campo. La misma etiqueta pegada al teléfono no se lee dos veces en 2 s; cada lectura vibra 60 ms si el teléfono puede.
- **Sin cambio en la app nativa**: `LectorNfcPlugin` ya deja el NFC en modo lector mientras la app está en primer plano y emite cada lectura; solo hacía falta que la ventana empezara a escuchar sola. **No hay que actualizar la app** (cualquier versión con el plugin `LectorNfc`).

**Recibir en la misma ventana.** `BuscadorPrestamo::llaves()` agrega `recibir` a cada llave en uso (o «No regresó») cuando el actor puede recibirla: misma consulta y alcance que el botón de la ficha (`AdministradorPrestamosLlaves::limitar(…, 'prestamo_llaves.editar')`: sede y «propios»), préstamo no anulado y, para «No regresó», solo si la llave sigue NO REGRESÓ (como `recibirEscaneada`). Sin permiso (o fuera de su sede) `recibir` es `null` y la llave se ve como antes: deshabilitada «En uso: …» con su aviso. El panel `[data-panel-recibir]` (un `<fieldset disabled>` que solo se dibuja con `puede.recibir`) trae «La tiene», «Salió … · fuera hace …», «Regrésale su garantía: …» (o «No dejó identificación en garantía.»), el aviso de «No regresó» y `componentes.recepcion-activo` (OK / Dañado / No regresó; con un préstamo ya «No regresó» se oculta esa opción, como en la ficha).

- Al leer (o tocar en la lista) una llave con `recibir`, el formulario pasa a `modo-recibir`: la tarjeta de la llave queda ámbar con «Prestada · …», ② y ③ se ocultan, el título dice **Recibir llave** y el botón verde **Recibir HDC-101** (rojo «Recibir HDC-101 · no regresó» si se marca No regresó). «Cambiar» o una lectura nueva regresan a **Prestar llave**.
- **Decisión del título:** cambia según el modo («Prestar llave» ↔ «Recibir llave») en vez de un fijo «Prestar o recibir llave»: criterios UX regla 4 (el título dice la acción con su verbo, igual que el botón) y el caso común (prestar) no carga texto de más. El botón de la pantalla sigue siendo **Prestar Llave**.
- Al enviar, `fetch` `PATCH` (`_method`) a `prestamo_llaves.recibir` con `resultado`: **el mismo método del controlador y del servicio** (`AdministradorPrestamosLlaves::recibir()` / `noRegreso()`, con `HistorialActivos::conResultado('danado', …)`), mismas reglas (no se recibe dos veces, anulado no), misma auditoría (`prestamo_llaves.recibido` / `.no_regreso`) y mismo movimiento en Entregas y recepciones. Con `Accept: application/json` responde JSON en vez de redirigir; los mensajes de error del servicio llegan en `mensaje` (422). La ficha sale de «Llaves en Uso» (contador y vacío al día), la llave sale de `data-llaves-fuera`, el contador «llevas N» suma (cuenta préstamos y recepciones: «La ventana sigue abierta para la siguiente llave · llevas N…») y la ventana vuelve a Prestar, limpia, con el foco en la llave. Dañado o No regresó con `llaves.eliminar`: el aviso trae el enlace **Dar de baja la llave →** (criterio 5).
- Sin JavaScript nada cambia: la ficha sigue con **Recibir Llave a Caseta** (redirige como antes).
- **Criterios UX:** 2 (lo que la plataforma sabe —quién la tiene, desde cuándo, la garantía— se muestra, no se pregunta), 4 (**Dar salida** / **Recibir**; «Activar NFC» y «Abrir ajustes de NFC» encienden el NFC del teléfono, no son acciones de la plataforma: misma excepción anotada en `app-movil.md`), 5 (aviso con la garantía a devolver y, si aplica, la baja), 7 (el modo Recibir aparece solo cuando hace falta), 1, 3, 6 y 8 no aplican (no hay nada que espere a alguien, ni cuentas, ni altas).
- Pruebas: `PrestarRecibirNfcTest` (configuración por user-agent, datos de `recibir` solo con permiso y en su sede, JSON de recibir OK / Dañado / No regresó con auditoría y movimiento, sin permiso 403, otra empresa 404, otra sede sin `recibir` y 404). En navegador (Playwright con NFC simulado, Chrome de Android y la app con `Capacitor` simulado): arranque solo con permiso, «Activar NFC» la primera vez y solo después, NFC apagado → ajustes → reintento al volver, lectura de llave prestada → Recibir → recibida → siguiente lectura llena ① y luego ②, cierre deja de escuchar, computadora sin cambios. Capturas `nfc-listo-celular`, `activar-nfc-celular`, `recibir-en-ventana-celular`, `recibir-en-ventana` (`pantallas.mjs`: opciones `contexto` e `inicio` nuevas en `capturas.mjs` para el user-agent y el NFC simulado).

## Diálogo «Prestar Llave» simple y nota de otro departamento (pedido del dueño, 4 dic 2026)

**Diálogo (reemplazado por los tres pasos de arriba).** Lo esencial a la vista: Llave (lector), «¿A quién se la entregas?» (receptor general con los tres tipos como botones de 44 px), aviso de nota, aviso «Aprobar por excepción · motivo», ID Dejada en Garantía y **Dar salida**. En **Más datos** (`<details>` plegado): la sede cuando el usuario tiene una sola y el folio de la identificación (se abre solo si vuelve con `old('folio_garantia')`). Con varias sedes, la sede queda arriba. Mismos nombres de campos (`sede_id`, `llave_id`, `colaborador_id`, `receptor_tipo`, `receptor_id`, `tipo_garantia`, `folio_garantia`, `excepcion_motivo`) y misma etiqueta `<dialog>`. Ya elegida la llave o la persona, solo se ve su renglón verde con «Cambiar» (CSS con `:has`, solo en este diálogo). En el celular (≤ 575 px) es de pantalla completa (`100dvh`) con los botones fijos abajo; en escritorio, 560 px de ancho y sin scroll en el caso común. Modo Noche y Sol en `modos-pantalla.css`. Estilos: bloque «Diálogo Prestar Llave» de `plataforma.css`.

**Regla.** `reglasNoCumplidas()` ya no incluye el departamento ni el puesto objetivo: solo caducidad, horario y responsable permanente (piden motivo, como antes). `notaDepartamento(Llave, receptor)` arma la nota (el puesto manda sobre el departamento, como antes): «X no pertenece al departamento «D».», «X no tiene el puesto «P».» o, para persona del padrón o empresa externa, «X no es colaborador del departamento «D».». Se guarda en **`prestamos_llaves.nota_departamento`** (string 255, nullable; migración `2026_12_04_000100_nota_departamento_en_prestamos` con `down()`). Se eligió una columna nueva en vez de reutilizar `excepcion_motivo` para no mezclar «lo que escribió la caseta» con «lo que la plataforma anotó» y para que los informes de excepciones sigan contando solo las que pidieron motivo. Se muestra en la ficha, el Historial de Entregas, el historial de la llave, el aviso verde al guardar y el detalle de **Entregas y recepciones** (`HistorialActivos`). El Excel (Auditoría) no cambió de columnas.

**Antes de guardar.** `plataforma.js` (bloque Prestar Llave) llama a `prestamo_llaves.revisar` al elegir llave y persona (lector, renglón del padrón o cambio de sede) y pinta la nota (amarillo, «Puedes entregarla; quedará anotado.») y, si hay otra regla, abre de una vez «Aprobar por excepción · motivo». Si la respuesta llega tarde (ya cambió la llave o la persona) se descarta.

## Qué se corrigió respecto a SEGCAT

| SEGCAT | Ahora |
|---|---|
| Permisos prestados de `llaves.*` (quien edita el catálogo también recibía y anulaba) | Permisos propios `prestamo_llaves.*` |
| `recibir` no revisaba el estado: se podía recibir dos veces (cambiaba la hora de regreso) o "recibir" un anulado | Solo EN USO y no anulado |
| Nada impedía dos préstamos vigentes de la misma llave si dos casetas guardaban a la vez | Transacción con bloqueo y columna única `llave_en_uso` en la base |
| El Excel usaba el permiso `ver`, no filtraba por sede ni marcaba los anulados | Permiso `exportar`, alcance por sede, filtros (sede, estado, fechas) y columnas de anulación |
| El historial de la llave mezclaba anulados como si fueran préstamos | Los anulados se marcan ANULADO con quién y cuándo |
| Select2 + jQuery + jsQR desde CDN + Web NFC repetidos en la pantalla | Lector universal (USB/Bluetooth, cámara también en iPhone, NFC de Android) |
| Fechas en la hora del servidor | UTC guardado, hora local mostrada |
| Mensajes de error por URL (`?error=llave_ya_prestada`) | Dentro del diálogo, sin perder lo capturado |
| "Instalación (Hotel)" | "Sede" |
| Colaborador validado contra `id_hotel` o NULL | Sede principal, sedes adicionales o corporativo |

## Pendiente / notas para el integrador

- El Catálogo de llaves permite dar de baja una llave que está **EN USO** (no lo bloquea); el préstamo sigue abierto y se recibe normalmente. Conviene decidir si la baja debe pedir recibirla antes.

## Caseta y activos (ADR-0014)

- `POST /prestamo-llaves/recibir` (`prestamo_llaves.recibir-escaneada`, `prestamo_llaves.editar`): recibe la llave escaneada desde la pantalla principal («Recibir: escanea la llave que te devuelven»).
- Con «Gafete interno», el folio de la garantía se llena con el número del gafete escaneado (JS).
- Semáforo y avisos de llaves fuera mucho tiempo (horas por empresa; apagado por omisión), comando `plataforma:activos-pendientes`, Mis pendientes «Llaves fuera de tiempo».
- `?prestar={llave}` abre «Prestar Llave» con la llave elegida (desde el lector).

Detalle: [caseta-y-activos.md](caseta-y-activos.md).

> **Etapa 2 (bajas y ciclo de vida de los activos):** estados únicos, receptor general, «Antes de dar de baja», «Restringir acceso» y «Liberar lugar» se describen en [bajas-y-activos.md](bajas-y-activos.md).
