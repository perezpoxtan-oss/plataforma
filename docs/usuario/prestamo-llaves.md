---
titulo: Préstamo de llaves
modulos: [prestamo_llaves]
seccion: Operación
orden: 20
resumen: Prestar una llave a un colaborador, a una persona externa o a una empresa, recibirla cuando la regresa (también en la misma ventana) y marcar las que no regresaron.
---
# Préstamo de llaves

**¿Para qué sirve?** Aquí la caseta anota **quién se lleva una llave** (un colaborador, el técnico de un proveedor o una empresa externa), qué identificación deja **en garantía** y **cuándo la regresa**. Así siempre sabes dónde está cada llave, y la que no regresa queda marcada para cobrarla a quien la tenía.

**Antes de empezar:** necesitas que tu rol pueda **ver** y **crear** en Préstamo de llaves. Las llaves se dan de alta antes en el [Catálogo de llaves](llaves.md); aquí solo se prestan y se reciben. Si no ves el botón **Prestar Llave**, pide a tu administrador que revise tu rol.

## Cómo leer la pantalla

1. Entra a **Operación → Caseta → Préstamo de llaves**.
2. Tienes dos pestañas:

| Pestaña | Qué ves |
|---|---|
| **Llaves en Uso** | Las llaves que están **fuera** ahora (borde ámbar, **LLAVE FUERA**). |
| **Historial de Entregas** | Las que ya regresaron (**EN CASETA**, borde verde) y los préstamos **ANULADOS** (gris). |

![Llaves en uso](img/prestamo-llaves/llaves-en-uso.png)

**Qué debes ver:** en cada ficha, el colaborador y su número de nómina, el nombre de la llave en rojo, lo que abre, la garantía que dejó y a qué hora salió y quién se la entregó.

## Cómo prestar una llave

La ventana **Prestar llave** tiene tres pasos numerados. Cada número se vuelve una **✓ verde** cuando lo completas, y el botón grande de abajo dice qué llave vas a entregar.

1. Toca **Prestar Llave**. El cursor ya está en **① Llave**.
2. **Busca la llave**: escanea el QR del llavero con la cámara, acerca su etiqueta NFC, usa el lector USB (para un lector NFC USB como el ACS ACR1252U instala antes el [Lector NFC para computadora](lector-nfc-computadora.md)), o escribe su **nombre** (`HDC-101`), su **ID externo** (el código de la cerradura electrónica, por ejemplo `VC-000187`) o **lo que abre** («vista al mar»). Si escribes, aparece una lista: toca la llave. Si la escaneas, se elige sola.
3. La llave queda en una tarjeta verde con su tipo, su ID externo y lo que abre. Si te equivocaste, toca **Cambiar**.
4. En **② ¿Quién la recibe?** escanea su gafete o escribe su nombre, su número de empleado o el nombre de su empresa. En la lista, cada renglón dice si es **Colaborador**, **Externo** (alguien del [Padrón de personas](personas.md)) o **Empresa** (ver [Empresas externas](proveedores.md)): toca el que corresponde. En condominio y fraccionamiento los residentes salen con la insignia **Residente**.
5. En **③ ¿Qué deja en garantía?** toca la identificación: **Credencial de empleado**, **INE / IFE**, **Licencia de Conducir**, **Pasaporte** o **Ninguna (Riesgo)**. Ya viene marcada la credencial.
6. Si quieres, escribe el **Folio de la identificación (opcional)** debajo. Con **Credencial de empleado** se llena solo con el número de la credencial que escaneaste.
7. Toca **Dar salida a …** (el botón dice el nombre de la llave, por ejemplo **Dar salida a HDC-VISTA-MAR**).

![Prestar una llave](img/prestamo-llaves/prestar.png)

**Qué debes ver:** el aviso verde «Llave … entregada a …». La ventana **no se cierra**: queda limpia para la siguiente llave y abajo dice «La ventana sigue abierta para la siguiente llave · llevas 2 en esta sesión» (cuenta las que prestas y las que recibes ahí). Cuando termines, toca la **✕** de arriba. La llave aparece en **Llaves en Uso**.

La **sede** está junto al título, en una píldora (por ejemplo **Hotel Centro**). Si tienes varias sedes, tócala para cambiarla; si eliges una llave de otra de tus sedes, la píldora cambia sola a la sede de esa llave. Si solo tienes una, no hace falta tocarla. A un lado verás **Lector listo**: puedes escanear sin tocar nada más.

Reglas: solo se prestan llaves **activas**, de la **sede elegida**, que **no estén fuera** y que **no estén marcadas «No regresó»**. El colaborador debe estar activo y trabajar en esa sede (un colaborador provisional dado de alta en caseta también puede llevarse una llave).

## Cómo buscar una llave por su ID externo

Las tarjetas y llaves electrónicas traen el código de la plataforma que las programa (VingCard, Salto…). Se anota en el [Catálogo de llaves](llaves.md) como **ID externo**.

1. En **① Llave** escribe el ID externo completo o una parte (por ejemplo `VC-000`).
2. En la lista, la parte que coincide se ve **resaltada** en amarillo. Cada renglón dice si la llave está **Disponible** o **En uso** (y quién la tiene).
3. Toca la llave **Disponible**. Si una dice **En uso: … · tócala para recibirla**, al tocarla la ventana pasa a **Recibir llave** (ver «Cómo recibir una llave en la misma ventana»). Las dadas de baja, y las que están fuera cuando tu rol no puede recibir llaves, se ven en gris y no se pueden elegir.

![Buscar la llave por su ID externo](img/prestamo-llaves/prestar-buscar-id-externo.png)

**Qué debes ver:** la llave en la tarjeta verde y el **①** con una **✓**. El ID externo completo también sirve en **Recibir: escanea la llave que te devuelven** y en cualquier lector de la plataforma.

## Cómo prestar a alguien de fuera

Para el técnico del elevador, un contratista o una empresa que se hace responsable:

1. En **② ¿Quién la recibe?** escribe al menos dos letras de su nombre o del nombre de su empresa.
2. Toca su renglón: **Externo** para una persona, **Empresa** para la empresa.
3. Sigue con la garantía y toca **Dar salida a …**.

**Qué debes ver:** la ficha dice su nombre y su empresa, por ejemplo «Juan Pérez (Elevadores del Sur)». Si no aparece en la lista, regístralo primero en la caseta o en el padrón. Quien tiene el **acceso restringido** aparece en gris con «Acceso restringido: no se le puede entregar nada» y no se puede elegir.

## Si quien se la lleva no es del departamento de la llave

En el [Catálogo de llaves](llaves.md) una llave puede ir dirigida a un **departamento** o a un **puesto** (por ejemplo, «Ama de Llaves»). Si se la lleva alguien de otro departamento, **sí puedes prestarla** sin escribir ningún motivo:

1. Al elegir la llave y a la persona, aparece debajo de la persona un aviso amarillo de una línea, por ejemplo «No pertenece al departamento «Ama de Llaves». Puedes entregarla; quedará anotado.».
2. Toca **Dar salida a …** como siempre.

![Aviso de otro departamento](img/prestamo-llaves/prestar-otro-departamento.png)

**Qué debes ver:** la ficha de la llave dice **Nota: Mariana López no pertenece al departamento «Ama de Llaves».** La nota también queda en el historial de la llave, en el **Historial de Entregas**, en **Entregas y recepciones** de la llave y en la bitácora de auditoría («Préstamo a otro departamento»). Si la llave es para un **puesto**, la nota dice «no tiene el puesto …»; si se la lleva una persona o empresa externa, «no es colaborador del departamento …».

## Si la llave no cumple sus reglas

Una llave también puede tener **fecha de caducidad**, **horarios** o un **responsable permanente**. Si al prestarla no se cumple alguna, la tarjeta de la llave se pone roja con un **!** y aparece la caja naranja **Aprobar por excepción**, por ejemplo «La llave está VENCIDA desde el 10/10/2026. Si de todos modos la entregas, escribe por qué.».

1. Si de verdad se debe prestar, escribe el **Motivo** (por ejemplo, quién lo autorizó).
2. Toca **Dar salida por excepción**.

![Llave que pide motivo](img/prestamo-llaves/prestar-excepcion.png)

**Qué debes ver:** la ficha dice **Prestada por excepción: …** y el motivo queda en el historial de cambios. Si además la persona es de otro departamento, también queda su **Nota**.

## Si la llave no regresó

1. En su ficha de **Llaves en Uso** toca **No regresó** y confirma.
2. Si tu rol puede dar de baja llaves, se abre el [Catálogo de llaves](llaves.md) con su baja lista: el voucher ya propone a quien la tenía. Si no, tu supervisor recibe el aviso en la **campana** con el botón **Dar de baja**.

![Llave que no regresó](img/prestamo-llaves/no-regreso.png)

**Qué debes ver:** la ficha queda con la etiqueta naranja **NO REGRESÓ** y la llave ya no se puede prestar. Si después aparece, recíbela como siempre (escaneándola o con **Recibir Llave a Caseta**): vuelve a estar disponible y el aviso se quita. Si escaneas su QR o su etiqueta NFC desde cualquier pantalla, la tarjeta dice **No regresó** y te ofrece **Recibir** (nunca «Prestar»).

## Cómo recibir una llave

**Lo más rápido: escanéala.**

1. Arriba de las pestañas está **Recibir: escanea la llave que te devuelven**.
2. **Escanea la llave**: el QR del llavero con la cámara (botón **QR**), su etiqueta NFC (botón de la **antena**), el lector USB, o escribe su nombre y toca **Recibir**.
3. **Devuelve la identificación** que dejó en garantía: el aviso verde te dice cuál.

![Recibir escaneando la llave](img/prestamo-llaves/recibir-escaneando.png)

**Desde la ficha:**

1. Busca su ficha en **Llaves en Uso** (puedes escribir el nombre, la nómina o la llave en **Buscar**).
2. Toca **Recibir Llave a Caseta** y confirma. Si la llave **viene dañada**, antes abre **¿Viene dañada?** y marca **Dañado**: se recibe igual y, si puedes dar de baja llaves, el aviso te ofrece **Dar de baja la llave**.
3. **Devuelve la identificación** que dejó en garantía.

**Qué debes ver:** el aviso «Llave … recibida de … Devuelve su garantía: …» y la ficha pasa a **Historial de Entregas** con la hora de regreso y quién la recibió.

## Cómo recibir una llave en la misma ventana

No necesitas cerrar **Prestar llave** para recibir: si escaneas, acercas o eliges una llave que está **prestada**, la misma ventana cambia a **Recibir llave**.

1. Con la ventana abierta, escanea la llave que te devuelven, acércala al celular o escribe su nombre y toca su renglón (**En uso: … · tócala para recibirla**).
2. El título cambia a **Recibir llave** y ves **La tiene** (quién se la llevó), **Salió hoy a las … · fuera hace …** y **Regrésale su garantía: …** (la identificación que dejó). Si no dejó nada, dice «No dejó identificación en garantía.».
3. En **¿Cómo regresa?** ya viene marcado **OK**. Si viene dañada marca **Dañado**; si no la trajo, **No regresó** (el botón se pone rojo y te avisa que ya no se podrá prestar).
4. Toca el botón verde **Recibir …** (dice el nombre de la llave, por ejemplo **Recibir HDC-BOD-01**).
5. **Devuelve la identificación** que dejó en garantía.

![Recibir una llave en la misma ventana](img/prestamo-llaves/recibir-en-ventana.png)

**Qué debes ver:** el aviso verde «Llave … recibida de … Devuelve su garantía: …». La ventana **no se cierra**: vuelve a **Prestar llave**, limpia, lista para la siguiente lectura, y la ficha sale de **Llaves en Uso**. Si marcaste **Dañado** o **No regresó** y tu rol puede dar de baja llaves, el aviso trae el enlace **Dar de baja la llave →**.

Si te equivocaste de llave, toca **Cambiar** en su tarjeta: la ventana regresa a **Prestar llave**. Una llave marcada **No regresó** que apareció también se recibe así (solo con **OK** o **Dañado**).

Esto solo aparece si tu rol puede **recibir** llaves en la sede de la llave. Si no, la llave prestada se ve en gris en la lista, como siempre, y te dice que no se puede prestar ahora.

También puedes escanear el QR del llavero **con la cámara del celular, fuera de la plataforma**: si la llave está prestada te ofrece **Recibir** (con **OK** marcado, o **Dañado** / **No regresó**), y si está en caseta, **Prestar** (ver [Etiquetas QR](etiquetas-qr.md)).

## Llaves que llevan mucho tiempo fuera

Cada ficha de **Llaves en Uso** dice **Fuera hace …** y cambia de color. Viene encendido: ámbar a las **12 horas** y rojo a las **24** (tu empresa lo cambia o lo apaga en **Estructura → Configuración → Activos, transporte y pases**):

| Color | Qué significa | Quién recibe el aviso |
|---|---|---|
| Verde | Está en tiempo. | Nadie. |
| **Ámbar** | Pasó las horas del recordatorio: «pide que la regresen». | La caseta de esa sede, en la **campana** y en **Mis pendientes → Llaves fuera de tiempo**. |
| **Rojo** | Pasó las horas límite: «pasó del límite». | Además, el jefe de seguridad de la sede. Si la llave ya estaba en rojo la primera vez que se revisa, llegan los dos avisos: a la caseta y al jefe. |

![Llave fuera de tiempo](img/prestamo-llaves/semaforo.png)

Al recibir la llave, los avisos se quitan solos. Si tu empresa lo apagó (0 horas), las fichas se ven sin color.

![Historial de entregas](img/prestamo-llaves/historial-entregas.png)

## Cómo anular un préstamo capturado por error

1. En la ficha, toca el botón gris **⊘** (Anular préstamo) y confirma.
2. Si después necesitas deshacerlo, en el historial toca **Reactivar**.

**Qué debes ver:** la llave queda disponible de inmediato y el préstamo aparece como **ANULADO**. Solo se anula una llave **en uso**; esta opción la tienen el Jefe de seguridad y el Administrador.

## Cómo ver el historial de una llave

1. Toca el **reloj** junto al nombre de la llave.
2. Revisa sus últimos movimientos: quién la usó, quién la entregó y quién la recibió.

![Historial de una llave](img/prestamo-llaves/historial-llave.png)

**Qué debes ver:** si la llave sigue fuera, dice **AÚN EN USO**.

> Todo préstamo, recepción y «No regresó» también queda en **Entregas y recepciones** de la ficha de la llave (botón de las dos flechas en **Padrones → Catálogo de llaves**). Ver [Entregar y recibir](entregar-y-recibir.md).
>
> Si tu empresa pide **identificación obligatoria** (Configuración → Activos, transporte y pases → Avanzado: garantía de la llave), la opción **Ninguna (Riesgo)** no aparece.

## Cómo descargar el reporte

1. Toca **Excel (Auditoría)**.
2. Si elegiste una sede en el filtro, solo baja esa sede.

**Qué debes ver:** un archivo de Excel (CSV) con folio, sede, llave, colaborador, garantía, salida, regreso, guardias y estado.

## En el celular

La pantalla se acomoda al celular: una ficha por renglón y la ventana de préstamo a pantalla completa, con el botón **Dar salida** siempre a la vista abajo. El folio de la identificación está detrás de **+ Agregar folio de la identificación** (tócalo si lo quieres anotar).

### El NFC ya viene encendido

En un celular Android con NFC, al abrir **Prestar llave** el NFC empieza a escuchar solo: no tienes que tocar el botón de la antena. Arriba de los pasos verás el aviso verde **NFC listo · acerca la llave o el gafete**.

1. Abre **Prestar Llave** y acerca la llave a la parte trasera del celular: se llena **① Llave**.
2. Acerca el gafete: se llena **② ¿Quién la recibe?**.
3. Si acercas una llave que está prestada, la ventana pasa a **Recibir llave** (ver «Cómo recibir una llave en la misma ventana»).

![NFC listo en el celular](img/prestamo-llaves/nfc-listo-celular.png)

**Qué debes ver:** cada vez que acercas una etiqueta el celular vibra un poco y se llena el paso que sigue. Al cerrar la ventana el NFC deja de escuchar.

- **En la app de Android** el NFC arranca siempre solo.
- **En el navegador Chrome del celular** la **primera vez** aparece el botón grande **Activar NFC**: tócalo y acepta el permiso. Desde ahí, cada vez que abras la ventana el NFC arranca solo.

![Activar NFC la primera vez](img/prestamo-llaves/activar-nfc-celular.png)

![Recibir en la misma ventana desde el celular](img/prestamo-llaves/recibir-en-ventana-celular.png)

Si el celular no tiene NFC o lo tienes apagado, la ventana te lo dice en una línea (en la app, con el botón **Abrir ajustes de NFC**; al volver, el NFC arranca solo). Mientras, puedes buscar escribiendo, con el QR o con el lector USB, como siempre. En la computadora no cambia nada.

![Préstamo de llaves en el celular](img/prestamo-llaves/celular.png)

![Prestar una llave en el celular](img/prestamo-llaves/prestar-celular.png)

## Si algo sale mal

| Mensaje o síntoma | Qué significa | Qué hacer |
|---|---|---|
| «Esa llave ya está fuera — la tiene … en este momento.» | Alguien no la ha regresado. | Pide que la regresen y recíbela antes de prestarla otra vez. |
| «Esa llave no está prestada: ya está en caseta.» | Escaneaste para recibir una llave que nadie tiene. | Revisa que sea la llave correcta. |
| «No encontré ninguna llave con «…».» | La etiqueta no se leyó bien o la llave no está en el catálogo. | Vuelve a escanear o escribe su nombre completo. |
| «Esa llave está prestada en una sede donde no puedes recibir llaves.» | Es de otra caseta. | Que la reciba la caseta de su sede. |
| «La llave … es de otra sede. Elige la sede correcta o escanea otra llave.» | La llave no es de la sede elegida. | Cambia la sede o usa otra llave. |
| «La llave … está dada de baja: no se puede prestar.» | La llave ya no se usa. | Avisa a tu supervisor. |
| «La llave … está marcada «No regresó»…» | Se marcó que no regresó. | Si ya apareció, recíbela; si no, usa otra. |
| Caja naranja **Aprobar por excepción** («La llave está VENCIDA…», «…fuera de su horario…», «…ASIGNADA a…») | Está vencida, fuera de horario o tiene responsable permanente. | Préstala solo si se autorizó: escribe el **Motivo** y toca **Dar salida por excepción**. |
| «No pertenece al departamento …. Puedes entregarla; quedará anotado.» | La llave es de otro departamento (o puesto). | Nada: toca **Dar salida a …**; la nota queda en el préstamo. |
| «Sin coincidencias con «…» todavía. Sigue escribiendo o escanea la etiqueta.» | Nada coincide con lo que llevas escrito. | Escribe más letras, revisa el ID externo o escanea la etiqueta. |
| En la lista la llave dice **En uso: …** y no se puede tocar | Esa llave ya está fuera y tu rol no puede recibir llaves en su sede. | Pide a quien puede recibir que la reciba; después ya se puede prestar. |
| «El NFC del teléfono está apagado: enciéndelo para leer llaves y gafetes.» | El NFC del celular está apagado. | Enciéndelo (en la app, toca **Abrir ajustes de NFC**); al volver arranca solo. |
| «Este teléfono no tiene NFC: usa la búsqueda, el QR o el lector.» | El celular no lee etiquetas NFC. | Busca escribiendo, con la cámara (QR) o con el lector USB. |
| «El NFC está bloqueado para este sitio: permítelo en los ajustes del navegador…» | Alguna vez se negó el permiso de NFC en Chrome. | En Chrome, toca el candado junto a la dirección → **Permisos** → **NFC** → **Permitir**. |
| «Esta llave ya se había recibido en caseta.» | Otra persona la recibió mientras tenías la ventana abierta. | Nada: ya está en caseta. Toca **Cambiar** para seguir. |
| «La sede cambió a …, la de esta llave.» | Elegiste una llave de otra de tus sedes. | Nada: el préstamo queda en la sede de la llave. |
| ««…» tiene el acceso restringido: no se le puede entregar nada.» | Esa persona o empresa está restringida. | Llama a tu supervisor. |
| «Escanea el gafete o busca al colaborador que se lleva la llave.» | Falta quién la recibe. | Escanea su gafete o búscalo en **② ¿Quién la recibe?**. |
| «Elige la identificación que deja en garantía (o «Ninguna»).» | Falta la garantía. | Toca una de las opciones de **③**. |
| «No se puede reactivar — esa llave ya se volvió a prestar…» | La llave ya tiene otro préstamo. | Deja el préstamo anulado. |
| «No se puede reactivar — la llave … ahora está NO REGRESÓ (o DE BAJA)…» | Mientras tanto la llave no regresó o se dio de baja. | Si ya regresó, recíbela primero; si no, deja el préstamo anulado. |
| No veo el botón **⊘** | Tu rol no puede anular. | Pide a tu jefe de seguridad que lo anule. |

## Preguntas frecuentes

- **¿Puedo prestar varias llaves seguidas?** Sí: después de **Dar salida** la ventana se queda abierta y limpia para la siguiente, y abajo te dice cuántas llevas.
- **¿Puedo buscar la llave por el código de la tarjeta electrónica?** Sí: escribe su **ID externo** (o una parte) en **① Llave**.
- **¿Tengo que decir primero si es colaborador o alguien de fuera?** No: escribe su nombre o el de su empresa y en la lista cada uno dice si es **Colaborador**, **Externo** o **Empresa**.
- **¿Puedo prestar una llave a alguien de otro departamento?** Sí, sin motivo: queda una nota en el préstamo para que se sepa.
- **¿Dónde está el folio de la identificación?** Debajo de la garantía; en el celular, toca **+ Agregar folio de la identificación**.
- **¿Y recibir varias seguidas?** Sí: escanea una tras otra en **Recibir: escanea la llave que te devuelven**, o déjalas pasar por la ventana **Prestar llave**: cada llave prestada que escaneas cambia la ventana a **Recibir llave**.
- **¿Tengo que tocar el botón de la antena para usar el NFC del celular?** No: en el celular el NFC se enciende solo al abrir la ventana. En el navegador, solo la primera vez tocas **Activar NFC**.
- **¿Por qué no veo «Recibir llave» al escanear una llave prestada?** Tu rol no puede recibir llaves en esa sede; pide que la reciba quien puede.
- **¿Quién decide cuántas horas puede estar fuera una llave?** El administrador, en **Configuración → Activos, transporte y pases** (ver [Configuración](configuracion.md)).
- **¿Qué pasa si el colaborador no deja identificación?** Elige **Ninguna (Riesgo)**; queda anotado.
- **¿Dónde veo quién tiene una llave desde el catálogo?** En el [Catálogo de llaves](llaves.md) la llave dice **EN USO por …**.
- **¿Se le puede prestar a un proveedor?** Sí: a una persona del padrón o a una empresa externa (ver «Cómo prestar a alguien de fuera»).
- **¿Qué hago con una llave que se perdió?** Márcala **No regresó**; después se da de baja con su voucher a nombre de quien la tenía.
- **¿Puedo borrar un préstamo?** No; se anula para que quede constancia.

## Relacionado

- [Catálogo de llaves](llaves.md)
- [Vouchers de reposición](vouchers.md)
- [Bitácora de accesos](accesos.md)
- [Configuración](configuracion.md)
- [Lector NFC para computadora](lector-nfc-computadora.md)
