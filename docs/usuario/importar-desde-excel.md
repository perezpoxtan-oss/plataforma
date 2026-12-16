---
titulo: Importar desde Excel
modulos: [colaboradores.importar, visitantes.importar, proveedores.importar, vehiculos.importar, espacios.importar, llaves.importar, departamentos.importar]
seccion: Primeros pasos
orden: 45
resumen: Cargar de una vez colaboradores, departamentos y puestos, personas, empresas externas, vehículos, llaves o zonas y edificios desde un archivo de Excel, revisando antes cómo quedará cada fila.
---

# Importar desde Excel

**¿Para qué sirve?** Para dar de alta muchos registros de una vez en lugar de capturarlos uno por uno: tu plantilla de personal, las empresas externas que te visitan, el padrón de personas, los vehículos o las zonas, pisos y habitaciones de cada sede. Antes de guardar ves una **vista previa** con cada fila marcada como **Nueva**, **Ya existe** o **Con error**; nada se guarda hasta que tú lo decides.

**Antes de empezar:**

- Necesitas que tu rol pueda **Importar** en el módulo (Colaboradores, Departamentos, Padrón de personas, Empresas externas, Padrón vehicular, Zonas y edificios o Catálogo de llaves). Si no ves el botón **Importar** en la lista, pide a tu administrador ese permiso.
- Para dar de alta registros nuevos tu rol también debe poder **Crear**; para actualizar los que ya existen, **Editar**.
- Si solo administras algunas sedes, solo puedes importar en tus sedes.
- Ten listas las **sedes**, y si vas a importar colaboradores, los **departamentos**, **puestos** y **turnos**: el archivo los escribe por su nombre y deben existir antes. Los departamentos y puestos los puedes cargar primero con su propio archivo (ver abajo).

## Qué puedes importar

| Lista | Dónde está el botón **Importar** | Con qué se reconoce si ya existe |
|---|---|---|
| Colaboradores | **Estructura → Colaboradores** | Número de empleado (o el nombre completo de un alta de la caseta por verificar) |
| Departamentos y puestos | **Estructura → Departamentos** o **Estructura → Puestos** (junto al buscador) | Departamento + puesto (sin importar mayúsculas ni acentos) |
| Padrón de personas | **Padrones → Padrón de personas** | Folio de identificación (o el nombre completo si no lo trae) |
| Empresas externas | **Padrones → Empresas externas** | Razón social o nombre comercial |
| Padrón vehicular | **Padrones → Padrón vehicular** | Placas |
| Zonas y edificios | **Estructura → Zonas y edificios** | Sede + zona + piso + habitación |
| Catálogo de llaves | **Padrones → Catálogo de llaves** (junto al buscador) | Sede + nombre de la llave |

Para cargar **sedes completas** (la sede con sus zonas, pisos, habitaciones y las áreas de cada habitación) en un solo archivo, usa **Estructura → Sedes → Importar estructura**: ver [Importar estructura](importar-estructura.md).

## Cómo descargar la plantilla

1. Entra a la lista que vas a llenar, por ejemplo **Estructura → Colaboradores**.
2. Toca **Importar** (arriba a la derecha de la lista; en Colaboradores está junto al título, con **Credenciales** y **Exportar a Excel**).

![Botón Importar en la lista](img/importar-desde-excel/00-boton.png)

3. En **Descarga la plantilla**, toca **Descargar plantilla**. Se descarga un archivo de Excel (CSV) con los encabezados en español y una fila de ejemplo. En **Departamentos y puestos** y en el **Catálogo de llaves** la plantilla es un libro de Excel (.xlsx) con una segunda hoja, **Instrucciones**, que dice qué va en cada columna y qué valores acepta.
4. Ábrelo en Excel, **borra la fila de ejemplo** y copia tus datos debajo de los encabezados, una fila por registro.

![Descargar la plantilla y subir el archivo](img/importar-desde-excel/01-plantilla-y-archivo.png)

**Qué debes ver:** el archivo abre en Excel con los encabezados en el renglón 1. Las columnas que llevan **\*** (por ejemplo «Número de empleado \*») son obligatorias; las demás las puedes dejar vacías y completarlas después en la ficha.

> Toca **Qué va en cada columna** (en la misma pantalla) para ver qué escribir en cada columna y un ejemplo. La tabla de abajo («Hoja de instrucciones») dice lo mismo.

## Cómo subir tu archivo y revisar la vista previa

1. En la misma pantalla, en **Sube tu archivo**, toca **Elegir archivo** y elige tu archivo. Sirve el libro de Excel (.xlsx) o el archivo CSV.
2. Toca **Revisar archivo**.
3. Revisa la **vista previa**: arriba ves cuántas filas son **Nuevas**, cuántas **Ya existen** y cuántas tienen **error**. Toca cualquiera de esos números para ver solo esas filas.
4. En las filas con error, la celda que falló se ve en rojo con el motivo debajo (por ejemplo «No existe la sede «Sede Luna» en esta empresa» o «El CURP no tiene el formato correcto»).

![Vista previa con filas nuevas, que ya existen y con error](img/importar-desde-excel/02-vista-previa.png)

**Qué debes ver:** la tabla con todas tus filas y el aviso «Todavía no se ha guardado nada».

## Cómo guardar

1. Si hay filas que **Ya existen**, elige qué hacer con ellas:
   - **Dejarlos como están (se omiten)**: no se toca lo que ya tienes.
   - **Actualizar sus datos con los del archivo**: se cambian con lo que trae tu archivo. Una celda vacía **no borra** el dato que ya tienen.
2. Toca **Guardar**.
3. El aviso verde dice cuántos se crearon, cuántos se actualizaron y cuántos tenían error, con los botones **Ir a …** (la lista) y **Descargar resultado**.

![Resultado después de guardar](img/importar-desde-excel/03-resultado.png)

**Qué debes ver:** la pantalla **Resultado** con cada fila marcada como **Creada**, **Actualizada**, **Omitida (ya existía)** o **Con error**. Las filas con error no se guardaron: corrígelas en tu archivo y vuelve a subirlo (las que ya se guardaron saldrán como «Ya existe»).

## Cómo descargar el resultado o el archivo original

1. Entra a **Importar** en la lista.
2. Abajo, en **Archivos anteriores**, toca **Ver** en el archivo que buscas.
3. Toca **Descargar resultado** (tu archivo con la columna «resultado» y el detalle de cada fila) o **Descargar archivo original** (tal como lo subiste).

**Qué debes ver:** el archivo se descarga y abre en Excel. En Colaboradores, si tu rol no ve datos personales, el CURP, RFC y NSS salen ocultos y no puedes bajar el archivo original.

## Borrar archivos que ya no ocupas

Cada archivo que subes se guarda para que puedas ver su vista previa y descargar el resultado o el original. Cuando ya no lo ocupas, puedes borrarlo para no ocupar espacio. **Lo que importaste no cambia:** tus colaboradores, departamentos, padrones o zonas se quedan como están.

1. Entra a **Importar** en la lista (por ejemplo **Estructura → Colaboradores → Importar**).
2. Abajo, en **Archivos anteriores**, mira cuánto ocupan: «Los archivos que tu empresa ha subido para importar ocupan …».
3. En el archivo que ya no ocupas, toca **Dar de baja** (también está en la pantalla del archivo: **Dar de baja el archivo** en el resultado, o **Dar de baja · descartar este archivo** en la vista previa).
4. Lee el aviso y confirma.

![Archivos anteriores con cuánto ocupan y el botón Dar de baja](img/importar-desde-excel/04-archivos-anteriores.png)

**Qué debes ver:**

- Si el archivo **ya se había guardado**: «Listo: se borró el archivo … y el detalle de cada fila. Lo que se importó sigue igual.» En **Archivos anteriores** queda con «Archivo borrado el …», quién lo subió y su resumen (cuántos nuevos, actualizados, sin cambios y con error). Al abrirlo dice que el archivo y el detalle se borraron; ya no se puede descargar el resultado ni el original.
- Si era una **vista previa** (no se había guardado nada): «Listo: se descartó …» y el archivo desaparece de la lista.

![Importación con el archivo borrado: queda el resumen](img/importar-desde-excel/05-archivo-borrado.png)

> No se puede deshacer. Si después necesitas el resultado, descárgalo **antes** de dar de baja el archivo.

### Cuándo se borran solos

No tienes que hacer nada: cuando alguien abre **Importar** o sube otro archivo, la plataforma revisa y borra lo que ya pasó su tiempo.

| Qué | Cuándo se borra | Qué queda |
|---|---|---|
| Una vista previa que nadie guardó | A los **7 días** de subirla | Nada (se descarta) |
| Un archivo que sí se guardó | A los **90 días** de guardarlo (tu administrador puede cambiarlo) | El resumen: archivo, quién, cuándo y cuántos se crearon y actualizaron |

Los días de los archivos guardados se cambian en **Configuración → Seguridad y privacidad**, tarjeta **Conservación de datos personales**, campo **Importar desde Excel: borrar el archivo subido a los (días)** (de 7 a 3650). Se aplica siempre, aunque la casilla «Quitar automáticamente los datos que pasaron sus días» esté apagada. Cada borrado queda en la **Bitácora de auditoría**.

## Hoja de instrucciones: qué va en cada columna

**Colaboradores**

| Columna | Qué escribir |
|---|---|
| Número de empleado \* | El número de nómina. No se repite en la empresa. |
| Nombre(s) \*, Apellido paterno \*, Apellido materno | Como en su identificación. |
| Teléfono | De 10 a 15 dígitos (los espacios y guiones se quitan solos). |
| Sede | El nombre o el código de la sede, como en **Estructura → Sedes**. |
| Departamento, Puesto, Turno | El nombre tal como aparece en **Estructura → Departamentos**, **Puestos** y **Turnos**. |
| CURP, RFC, NSS, Fecha de nacimiento, Estado de nacimiento, Nacionalidad, Correo personal, Dirección completa | Solo si tu rol ve datos personales. Fecha como día/mes/año (31/12/1990). |

**Departamentos y puestos:** una fila por puesto; el departamento se repite en cada fila y se crea una sola vez.

| Columna | Qué escribir | Ejemplo |
|---|---|---|
| Departamento \* | El área. Si ya existe con ese nombre (sin importar mayúsculas ni acentos) se usa el que hay. | Seguridad |
| Puesto | Un puesto por fila. Vacío = solo el departamento. Si el puesto ya existe se le agrega este departamento, sin quitarle los que tiene. | Agente de seguridad |
| Sedes del departamento | Nombres o códigos de las sedes separados por «;». Vacío o «Todas» = todas las sedes. Todas las filas del mismo departamento deben decir las mismas sedes o dejar la celda vacía. | Hotel Centro; Hotel Playa |

Al actualizar lo que ya existe solo cambian las sedes del departamento, y solo si la celda trae algo. Ver [Departamentos y puestos](departamentos-y-puestos.md).

**Padrón de personas:** Tipo \* (Visitante, Proveedor o Contratista), Nombre completo \*, Empresa que representa (se liga sola si ya está en Empresas externas; si hay varias parecidas y ninguna se llama exactamente igual, el renglón marca el error para que escribas el nombre exacto), Tipo de identificación (INE, Pasaporte, Licencia de conducir…), Folio de identificación, Teléfono, Categoría (solo visitantes: General, Prospecto de RR. HH. o Familiar) y Motivo de la visita.

**Empresas externas:** Razón social o nombre comercial \*, Categoría \* (Proveedor de insumos / alimentos, Transporte de personal, Contratista, Taxi…), RFC, Teléfono, Dirección y Sedes donde opera («Todas» o los nombres de las sedes separados por coma).

**Padrón vehicular:** Placas \*, Categoría \* («Particular» o «De una empresa»), Tipo \* (Sedán, SUV / Camioneta, Pick-up, Autobús…), Marca \*, Color \*, Modelo, Capacidad, Número económico y Empresa propietaria (obligatorios en los de una empresa; la empresa debe existir en Empresas externas) y Número de empleado del dueño (opcional en los particulares).

**Zonas y edificios:** Sede \*, Zona o edificio \*, Piso y Habitación (u Oficina, según tu giro). Cada fila es un lugar: si la zona o el piso ya existen se usan los que hay y solo se crea lo que falta. Deja vacío el piso si la habitación va directo en la zona.

**Catálogo de llaves:** una fila por llave. Todo lo demás es opcional:

| Columna | Qué escribir | Ejemplo |
|---|---|---|
| Sede \* | Nombre o código de la sede, como en **Estructura → Sedes**. | Hotel Centro |
| Nombre de la llave \* | Único en su sede (se guarda en mayúsculas). Con la sede, es lo que reconoce una llave que ya existe. | LL-SITE-01 |
| Descripción de accesos \* | Qué abre. | Site central de TI |
| Tipo de dispositivo | Metálica tradicional, Electrónica (Magnética/RFID), Biométrica / Huella o Clave / PIN. También sirven «metálica», «tarjeta», «magnética», «RFID», «huella», «PIN». Vacío = Metálica tradicional. | Tarjeta |
| Alcance de apertura | Global (Master Key), Edificio / Zona completa, Piso, Área específica / Cuarto, Sección (grupo de habitaciones) u Otra. También sirven «maestra», «edificio», «cuarto», «sección». Vacío = Global. | Cuarto |
| Lugares que abre | Solo con alcance Edificio, Piso, Área o Sección. Lugares de **Zonas y edificios** de esa sede, separados por «;», con «>» entre niveles. Si el último nivel no se repite en la sede, basta ese nombre. Con Sección, los nombres de las secciones. | Torre A > Piso 1 > 101; Torre A > Piso 1 > 102 |
| Especificar espacio | Solo con alcance «Otra»: el lugar que abre. | Cuarto de máquinas |
| Departamento, Puesto objetivo | Como en **Estructura → Departamentos** y **Puestos**. | Sistemas |
| Responsable permanente | Número de empleado del colaborador (solo en casos excepcionales). | E-1001 |
| ID externo, Plataforma que lo generó | Solo en llaves electrónicas, biométricas o de clave. | VC-000187 · VingCard |
| Fecha de caducidad | Día/mes/año. | 31/12/2027 |
| Costo de reposición, Costo variable | Cantidad en pesos; «Sí» si el monto se pregunta en cada baja. | 350 · No |
| Horarios de apertura | Varios separados por «;», cada uno «Nombre HH:MM-HH:MM». Vacío = 24 horas. | Matutino 07:00-15:00; Vespertino 15:00-23:00 |
| Etiqueta NFC / RFID | El código de la tarjeta o llavero (escríbelo como texto para no perder ceros). | 04A1B2C3 |

Los lugares y las secciones deben existir antes: al importar llaves no se crean. Ver [Catálogo de llaves](llaves.md), «Importar llaves desde Excel».

**Límites:** hasta **2,000 filas** y **5 MB** por archivo (si tienes más, divídelo). Del libro de Excel se lee solo la **primera hoja**, a partir del renglón 1 con los encabezados; las fórmulas toman el último valor que Excel guardó. Las columnas que no son de la plantilla no se toman en cuenta (la vista previa te dice cuáles).

## Cómo crear los departamentos, puestos y turnos que faltan

Si al revisar un archivo de **colaboradores** hay filas con error porque su departamento, puesto o turno no existe en tus catálogos, arriba aparece **Faltan en tus catálogos** con la lista.

1. Revisa los nombres (si alguno está mal escrito, corrígelo en tu archivo y súbelo otra vez).
2. Toca **Guardar · crear los que faltan**.

**Qué debes ver:** «Listo: se crearon … Revisamos el archivo otra vez.» y las filas que ya tienen su catálogo pasan a **Nuevas**. Los departamentos se crean para todas las sedes (ajústalos después en **Estructura → Departamentos**) y cada puesto queda ligado a su departamento. Un turno solo se crea si su nombre trae el horario, por ejemplo «Matutino 07:00-15:00»; si no, créalo en **Estructura → Turnos**. Todavía no se guarda ningún colaborador: sigue con el paso 3. Necesitas poder crear en esos catálogos con alcance de toda la empresa.

## Si algo sale mal

| Mensaje o síntoma | Qué significa | Qué hacer |
|---|---|---|
| «Faltan las columnas «Número de empleado»…» | Tu archivo no trae los encabezados de la plantilla en el renglón 1. | Descarga la plantilla y copia tus datos en ella sin cambiar los encabezados. |
| «El archivo trae 2,500 filas y el máximo es 2,000 por archivo…» | El archivo es muy grande. | Divídelo en dos o más archivos y súbelos uno por uno. |
| «El archivo no es un libro de Excel (.xlsx) válido…» | El archivo está dañado o no es de Excel. | Ábrelo en Excel y guárdalo de nuevo, o guárdalo como «CSV UTF-8». |
| «No existe la sede «…» en esta empresa…» | La sede está mal escrita o no existe. | Escríbela como en **Estructura → Sedes** (nombre o código). Las sedes no se crean al importar. |
| «Repetido en el archivo: es el mismo … de la fila 5.» | Dos filas tienen el mismo número de empleado, folio o placas. | Deja solo una fila de cada uno. |
| «Elige una de tus sedes: solo puedes registrar colaboradores en ellas.» | Solo administras algunas sedes. | Importa solo las filas de tus sedes o pide a quien administra toda la empresa que lo haga. |
| «No tienes permiso para dar de alta…» | Tu rol puede importar pero no crear. | Pide a tu administrador el permiso «Crear» del módulo. |
| La opción «Actualizar sus datos…» está gris | Tu rol no puede editar ese módulo. | Guarda con «Dejarlos como están» o pide el permiso «Editar». |
| «Este archivo ya se guardó…» | Tocaste **Guardar** dos veces. | Revisa el resultado: ya se guardó una vez. |
| «El archivo de esta importación ya se borró: no hay archivo ni resultado que descargar…» | Alguien le dio de baja al archivo o pasó su tiempo y se borró solo. | El resumen sigue en la pantalla; lo importado está en su lista. Si necesitas el detalle, vuelve a subir tu archivo. |
| «Este archivo se acaba de guardar…» al dar de baja una vista previa | Alguien tocó **Guardar** al mismo tiempo. | Revisa el resultado; si ya no lo ocupas, dale de baja desde ahí. |
| «Tu suscripción está suspendida; tienes acceso de solo consulta…» | La plataforma está en solo consulta. | Puedes descargar plantillas y ver resultados, pero no importar; contacta a quien te vende la plataforma. |

## Preguntas frecuentes

**La caseta ya registró a alguien de mi plantilla sin número, ¿se duplica?** No. Si una fila tiene el mismo nombre que un alta de la caseta por verificar, la vista previa la marca **Ya existe** con «alta de la caseta por verificar: al actualizar se une con ella y queda verificada». Elige actualizar lo que ya existe: el alta toma el número de tu archivo y queda verificada. Solo pasa si no hay duda: si hay otra persona con el mismo nombre o el alta de la caseta es de otra sede que la de tu fila, se da de alta como nueva y el alta de la caseta queda en **Altas por verificar** para que la unas a mano con **Aprobar · es el mismo**. La búsqueda revisa a todo tu personal, aunque tu plantilla sea grande.

**¿Se guarda algo cuando reviso el archivo?** No. La vista previa solo te muestra cómo quedaría cada fila. Se guarda cuando tocas **Guardar**.

**¿Qué pasa con las filas que tienen error?** No se guardan; las demás sí. Descarga el resultado, corrige esas filas y súbelas en otro archivo.

**Si actualizo, ¿se borran los datos que dejé vacíos?** No. Una celda vacía conserva el dato que ya tenía el registro.

**¿Puedo usar mi propio Excel con otras columnas?** Sí, mientras el renglón 1 tenga los encabezados de la plantilla (en cualquier orden). Las columnas de más no se toman en cuenta.

**¿Mi Excel guarda los acentos raros?** La plataforma entiende el CSV que guarda Excel en español y también el «CSV UTF-8»; los acentos y la ñ se respetan.

**¿Queda registro de quién importó?** Sí. Cada archivo guardado deja un registro en la Bitácora de auditoría con el nombre del archivo y cuántos registros se crearon, actualizaron u omitieron. El archivo original se conserva para descargarlo después hasta que le das de baja o pasan sus días (90 si tu administrador no los cambió).

**Si doy de baja un archivo, ¿se borran los colaboradores que importé?** No. Solo se borra el archivo que subiste y el detalle de cada fila. Para dar de baja a un colaborador o un registro, hazlo en su lista.

**¿Quién puede dar de baja un archivo?** Quien puede **Importar** en esa lista. No hace falta ser quien lo subió.

## Relacionado

- [Importar estructura](importar-estructura.md)
- [Configura tu empresa](configura-tu-empresa.md)
- [Colaboradores](colaboradores.md)
- [Departamentos y puestos](departamentos-y-puestos.md)
- [Padrón de personas](personas.md)
- [Empresas externas](proveedores.md)
- [Padrón vehicular](vehiculos.md)
- [Zonas y edificios](zonas-y-areas.md)
- [Catálogo de llaves](llaves.md)
