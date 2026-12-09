---
titulo: Departamentos y puestos
modulos: [departamentos, puestos]
seccion: Estructura
orden: 60
resumen: Catálogos de áreas (departamentos) y rangos (puestos) que se eligen al dar de alta a un colaborador.
---

# Departamentos y puestos

**¿Para qué sirve?** Los **departamentos** son las áreas de la empresa (Seguridad, Recepción, Ama de Llaves…). Los **puestos** son los rangos (Agente, Supervisor, Gerente…). Al dar de alta a un [colaborador](colaboradores.md) eliges su departamento, su puesto y su sede; los préstamos de llaves y las autorizaciones también usan estos catálogos.

![Departamentos](img/departamentos/1-departamentos.png)

## Antes de empezar

- Para ver estas pantallas tu rol debe poder consultar *Departamentos* y *Puestos*. Si no aparecen en el menú, pide el permiso a tu administrador.
- Vienen en **todos los planes**, en el menú **Estructura**.
- Son catálogos de **toda la empresa**: solo los modifica quien tiene alcance de empresa (por ejemplo el administrador). Si tu rol es de una sede, los verás en modo consulta.

## Cómo crear un departamento

1. Entra a **Estructura → Departamentos**.
2. Toca la tarjeta **Nuevo Departamento**. Se abre **Alta Departamento**.
3. Escribe el **Nombre del Departamento**. Mientras escribes te avisa si ya existe o se parece a otro.
4. En **Sedes donde aplica** deja **Todas las sedes** (incluye las que abras después) o desmárcala y elige solo algunas (por ejemplo, un *Club de Playa* que solo existe en una sede).
5. Toca **Guardar**.

![Sedes donde aplica](img/departamentos/2-sedes-donde-aplica.png)

**Qué debes ver:** «Departamento «Spa y Bienestar» creado correctamente.» y, debajo, **Siguiente paso:** el botón **Nombrar responsable** (si puedes nombrar responsables): te lleva a **Responsables por departamento** con la ventana de ese departamento abierta, para elegir quién autoriza sus visitas. La ficha dice en qué sedes aplica, cuántos puestos tiene ligados y cuántos colaboradores activos tiene.

### Nombrar al responsable del departamento

Un departamento recién creado no tiene quien autorice: su tarjeta lo avisa con **Sin quien autorice en** (las sedes donde falta) y qué pasa con sus visitas (de fábrica, **esperan al supervisor o al jefe de seguridad**). La tarjeta usa la misma regla que la caseta: no basta con nombrar a alguien; su cuenta debe estar activa, tener el permiso **Responder** y entrar a esa sede. Además, cada tarjeta dice por sede qué cubre: «**Autoriza visitas:** Sí/No · **Firma pases:** Sí/No (lo firma …)», porque los pases de salida los puede firmar otra persona (ver [Autorizaciones](autorizaciones.md)). Toca **Nombrar responsable** (o el botón **Responsables** de arriba) para abrir **Responsables por departamento** y elegir al titular y a sus suplentes; ahí mismo se configura qué espera en la caseta (ver [Autorizaciones](autorizaciones.md)). Necesitas el permiso **Configurar** de *Autorizaciones*.

![Departamento sin responsable](img/departamentos/8-sin-responsable.png)

### Avisos mientras escribes el nombre

- **Verde:** «Nombre disponible.»
- **Rojo:** «Ya existe un departamento «…» en esta empresa. No se puede repetir.» Si está dado de baja, aparece **Reactivar**: úsalo en lugar de crearlo otra vez.
- **Amarillo:** «Se parece a uno que ya existe (sin contar acentos, mayúsculas ni signos). Revisa que no sea el mismo:». Por ejemplo «Recepcion» y «Recepción».

![Departamento parecido](img/departamentos/6-parecido.png)

## Cómo crear un puesto

1. Entra a **Estructura → Puestos**.
2. Toca la tarjeta **Nuevo Puesto**. Se abre **Alta de Puesto**.
3. Escribe el **Nombre del Puesto** (también te avisa si ya existe o se parece).
4. Si quieres, marca los **Departamentos donde aplica**. Si no marcas ninguno, el puesto sirve para cualquier departamento.
5. Toca **Guardar**.

![Puestos](img/departamentos/3-puestos.png)

**Qué debes ver:** «Puesto «…» creado correctamente.» Para encontrar un puesto usa **Buscar puesto o departamento...**.

## Cómo importar departamentos y puestos desde Excel

Para dar de alta muchos departamentos con sus puestos de una vez, en lugar de capturarlos uno por uno. Necesitas que tu rol pueda **Importar** en *Departamentos*; si no ves el botón **Importar**, pide ese permiso a tu administrador. Para dar de alta departamentos necesitas además **Crear** en *Departamentos*; para dar de alta puestos, **Crear** en *Puestos*, y para agregar un departamento a un puesto que ya existe, **Editar** en *Puestos* (todos con alcance de toda la empresa).

1. Entra a **Estructura → Departamentos** y toca **Importar** (junto al buscador). En **Estructura → Puestos** está el mismo botón: lleva al mismo lugar.

![Botón Importar en Departamentos](img/departamentos/9-boton-importar.png)

2. Toca **Descargar plantilla**. Se descarga un libro de Excel con dos hojas: **Departamentos y puestos** (encabezados y una fila de ejemplo) e **Instrucciones** (qué va en cada columna, un ejemplo y tus sedes con su código).
3. Borra la fila de ejemplo y escribe **una fila por puesto**, repitiendo el departamento en cada fila:

   | Departamento \* | Puesto | Sedes del departamento |
   |---|---|---|
   | Seguridad | Agente de seguridad | |
   | Seguridad | Supervisor de seguridad | |
   | Recepción | | |
   | Mantenimiento | Técnico de mantenimiento | Hotel Playa |

   - **Puesto** vacío = solo el departamento, sin puestos.
   - **Sedes del departamento** vacía o «Todas» = todas las sedes. Para algunas, escribe sus nombres o códigos separados por «;» (`Hotel Centro; Hotel Playa`). Si repites el departamento en otra fila, deja la celda vacía o escribe las mismas sedes.
4. Sube el archivo en **Sube tu archivo** y toca **Revisar archivo**.
5. Revisa la vista previa: cada fila sale **Nueva** (con lo que se va a crear, por ejemplo «Se crea el departamento «Seguridad» (todas las sedes); se crea el puesto «Agente de seguridad» en «Seguridad».»), **Ya existe** o **Con error** (la celda que falló dice por qué).

![Vista previa de departamentos y puestos](img/departamentos/10-vista-previa-importar.png)

6. Si hay filas que **Ya existen**, elige **Dejarlos como están** o **Actualizar sus datos con los del archivo**, y toca **Guardar**.

**Qué debes ver:** «Listo: … nuevos.» y el botón **Ir a Departamentos y puestos**. Cada departamento se crea **una sola vez** aunque venga en varias filas, y cada puesto queda ligado a su departamento.

- Un departamento o puesto **ya existe** si se llama igual, sin importar mayúsculas, acentos ni espacios («Ama de Llaves» y «ama de llaves» son el mismo).
- Si el puesto ya existe ligado a otro departamento (por ejemplo *Supervisor* en *Limpieza*) y lo escribes con *Seguridad*, se le **agrega** *Seguridad*: no pierde *Limpieza*.
- Una fila **Ya existe** cuando el departamento existe y, si trae puesto, ese puesto ya está ligado a él. **Actualizar** solo cambia las **sedes del departamento**, y solo si la celda trae algo: una celda vacía no borra nada.
- Importar nunca crea sedes, ni da de baja ni reactiva departamentos o puestos. A un departamento **dado de baja** no se le pueden agregar puestos: reactívalo primero.
- La lista completa de columnas está en [Importar desde Excel](importar-desde-excel.md).

## Cómo editar un departamento o un puesto

1. Toca el **lápiz** (Editar) de la ficha.
2. Corrige el nombre, las sedes (departamento) o los departamentos (puesto).
3. Toca **Guardar**.

![Editar puesto](img/departamentos/4-editar-puesto.png)

**Qué debes ver:** «Departamento «…» actualizado correctamente.» o «Puesto «…» actualizado correctamente.»

## Cómo dar de baja o reactivar

1. Toca el **círculo rojo** (Dar de baja) y confirma con **Aceptar**.
2. Para regresarlo, toca la **flecha circular** (Reactivar).

**Qué debes ver:** la ficha en gris con **DE BAJA**. No se borra el historial. Un puesto ligado a un departamento dado de baja conserva esa liga: se ve tachada en su ficha.

> Si tiene cosas vigentes (colaboradores, responsables, llaves o vacantes), antes de confirmar se abre [Antes de dar de baja](antes-de-dar-de-baja.md) con la lista y lo que pasará con cada una.

## En el celular

![Celular](img/departamentos/5-celular.png)

## Si algo sale mal

Los mensajes salen en rojo dentro de la ventana; lo que escribiste se conserva.

![Error dentro de la ventana](img/departamentos/7-error-en-dialogo.png)

| Mensaje o síntoma | Qué significa | Qué hacer |
|---|---|---|
| Ya existe un departamento con ese nombre en esta empresa. | El nombre ya se usa (sin importar mayúsculas). | Usa el existente o reactívalo. |
| Ya existe un puesto con ese nombre en esta empresa. | El puesto ya existe. | Usa el existente o reactívalo. |
| Marca al menos una sede o elige «Todas las sedes». | Quitaste todas las sedes. | Marca al menos una sede. |
| Aparece el globo «Completa este campo». | El nombre está vacío. | Escribe el nombre. |
| No veo **Nuevo Departamento** ni el lápiz. | Tu rol no tiene alcance de empresa. | Pide el cambio a tu administrador. |
| Un departamento no aparece al dar de alta a un colaborador. | No aplica en la sede elegida o está dado de baja. | Agrégale la sede o reactívalo. |
| Al importar: «… ya trae otras sedes en la fila 2 (…): todas las filas del mismo departamento deben decir las mismas sedes…» | Escribiste sedes distintas para el mismo departamento en dos filas. | Escribe las mismas sedes en todas sus filas o deja la celda vacía en las demás. |
| Al importar: «No existe la sede «…» en esta empresa…» | La sede está mal escrita o no existe. | Escríbela como en **Estructura → Sedes** (nombre o código). Las sedes no se crean al importar. |
| Al importar: «El departamento «…» está dado de baja: reactívalo…» | Quieres agregarle puestos a un departamento de baja. | Reactívalo con la flecha circular y vuelve a subir el archivo. |
| Al importar: «… no tienes permiso para dar de alta puestos…» o «… pide «Editar» en Puestos…» | Tu rol puede importar pero no crear o editar puestos. | Pide ese permiso a tu administrador (con alcance de toda la empresa). |

## Preguntas frecuentes

**¿Qué diferencia hay entre departamento y puesto?** El departamento es el área donde trabaja (Recepción); el puesto es su rango o posición (Recepcionista, Gerente).

**¿Para qué sirve «Departamentos donde aplica» en un puesto?** Para que al dar de alta a un colaborador solo aparezcan los puestos de su departamento. Los puestos sin departamento salen siempre.

**¿Puedo borrar un departamento?** No; se da de baja para conservar el historial.

**¿Cuál es la diferencia entre puesto y departamento?** El **puesto** es el rango (Agente, Supervisor, Camarista); el **departamento** es el área (Seguridad, Ama de Llaves). La pantalla de Puestos lo recuerda debajo del título.

**No me deja nombrar al responsable de un departamento.** Se necesita el permiso **Configurar** de **Autorizaciones departamentales** en la Matriz de permisos; la tarjeta «Sin quien autorice» te lo dice si no lo tienes.

**¿Dos departamentos pueden llamarse igual?** No dentro de la misma empresa.

**¿Puedo cargar todos mis departamentos y puestos de una vez?** Sí: toca **Importar** en **Estructura → Departamentos** (o en **Puestos**) y llena la plantilla con una fila por puesto. Ver «Cómo importar departamentos y puestos desde Excel» arriba.

**¿Qué hace el responsable de un departamento?** Autoriza las visitas que llegan a la caseta para su departamento y entrevista a los candidatos que Recursos Humanos le canaliza. Se nombra en **Responsables** (desde Departamentos, Recepción → Ajustes o Autorizaciones).

## Relacionado

- [Colaboradores](colaboradores.md)
- [Turnos](turnos.md)
- [Autorizaciones](autorizaciones.md)
- [Importar desde Excel](importar-desde-excel.md)
