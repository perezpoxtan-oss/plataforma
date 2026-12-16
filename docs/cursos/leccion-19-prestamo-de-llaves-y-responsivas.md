# Lección 19 — Préstamo de llaves y Responsivas

**Para:** Operador de caseta (Agente), Supervisor, Jefe de seguridad y Administrador · **Duración:** 25 minutos

## Lo que vas a aprender

- Prestar una llave escaneando la llave y el gafete, y capturar varias seguidas sin cerrar el cuadro.
- Recibir, anular y reactivar un préstamo.
- Entregar equipo con un resguardo firmado, imprimir la hoja y recibir el lote.

## Práctica (en QA)

### Préstamo de llaves

1. **`agente.demo`:** abre Operación → Préstamo de llaves.
   - En **Llaves en Uso** están `HDC-MASTER-01` (Roberto Hernández) y `HDC-BOD-01` (Guadalupe Chan). Solo ves las de **Hotel Demo Centro**: es tu sede.
   - Abre **Historial de Entregas**: `HDC-TA-ZONA` regresó y `HDC-P1-AMA` está **ANULADO**.
2. Toca el **reloj** de `HDC-MASTER-01`: revisa quién la entregó y que sigue **AÚN EN USO**.
3. Toca **Prestar Llave**. La ventana tiene tres pasos numerados (① Llave, ② ¿Quién la recibe?, ③ ¿Qué deja en garantía?) y la sede va en la píldora junto al título.
   - En la llave escribe `VC-000`: aparece la lista por **ID externo**, con lo que coincide resaltado y el estado de cada una (la que está **En uso** dice «tócala para recibirla»). Borra y escribe `hdc-101` y Enter: queda en la tarjeta y el ① se vuelve ✓ (como está vencida, aparece **Aprobar por excepción**: escribe el motivo).
   - En **¿Quién la recibe?** escribe `1007` y Enter (Mariana López, insignia **Colaborador**). Prueba también escribir `elev`: en el mismo buscador salen personas del padrón (**Externo**) y empresas (**Empresa**).
   - Toca **INE**, folio `ine-1234`. El botón dice **Dar salida por excepción**: tócalo.
   - Sin cerrar: llave `hdc-vista-mar`, colaborador `1009`, garantía **Ninguna (Riesgo)**. Registra. El contador dice 2.
   - Escanea o escribe otra vez `hdc-101` y Enter: como ya está fuera, la ventana cambia a **Recibir llave** con quién la tiene, desde cuándo y la garantía que hay que regresarle. Deja **OK** y toca **Recibir HDC-101**: la ventana vuelve a **Prestar llave** y el contador dice 3.
   - Prueba la llave `hdc-site-ti` con el colaborador `1008` (Daniela, de Playa): el aviso rojo sale dentro del cuadro.
   - Prueba la llave `hdc-bod-01` (es de **Ama de Llaves**) cuando esté en caseta, con el colaborador `1007` (Mariana, de Recepción): sale el aviso amarillo «no pertenece al departamento…»; toca **Dar salida** sin escribir motivo y revisa la **Nota** en su ficha.
4. Cierra el cuadro y toca **Recibir Llave a Caseta** en `HDC-BOD-01` (la otra forma de recibir, desde la ficha). Ahora está en el historial con la hora de regreso.
   - **En un celular Android** abre la misma ventana: arriba dice **NFC listo · acerca la llave o el gafete** (en Chrome, la primera vez toca **Activar NFC**). Acerca una etiqueta de llave y luego un gafete: se llenan los pasos solos.
5. Fíjate: como Agente **no** ves el botón de anular ni el **Excel (Auditoría)**.
6. **`jefe.demo`:** abre Préstamo de llaves. Ves las dos sedes.
   - Anula el préstamo de `HDC-VISTA-MAR` (botón gris ⊘): la llave queda libre.
   - En el historial, **Reactívalo**.
   - Descarga el **Excel (Auditoría)** y ábrelo.
7. **`admin.demo`:** abre Padrones → Catálogo de llaves: `HDC-MASTER-01` dice **EN USO** y **Usada por: Roberto Hernández Cruz**. Toca **Historial de préstamos**.

### Responsivas

8. **`agente.demo`:** abre Operación → Responsivas. En **Equipos en Campo** está la responsiva `CENRES-000002` de Andrea Agente (radio y lámpara, **TURNO**).
   - Toca **Firma** y luego **Hoja**: es la *Responsiva de equipo de seguridad*.
9. Toca **Nueva responsiva**:
   - Colaborador `1005` (Roberto Hernández).
   - En «Escanea un equipo» escribe `752tsfq505` y Enter; luego `ch-001` y Enter. Se agregan solos.
   - Pon el chaleco en **Fijo**.
   - Firma en el recuadro y toca **Guardar responsiva**. Anota el folio.
10. Abre Padrones → Equipos de seguridad: el radio `752TSFQ505` está **ASIGNADO** y dice **A cargo de: Roberto Hernández Cruz**.
11. Vuelve a Responsivas, toca **Recibir** en tu responsiva nueva (los dos equipos ya vienen marcados) y luego **Recibir marcados (OK)**: los equipos vuelven a **DISPONIBLE** y la responsiva pasa a **Historial Devueltos**.
12. Toca el **reloj** de un equipo para ver su historial.
13. **`agente2.demo`** (Playa): solo ve la responsiva `PLARES-000003`.

## Para recordar

- **Escanear primero**: la llave (o el equipo) y luego el gafete. Con un lector USB no hace falta tocar nada más que Enter.
- **Dar salida** deja el cuadro abierto y limpio («llevas N»); la sede se queda. Si escaneas una llave **prestada**, la misma ventana pasa a **Recibir llave** (si tu rol puede recibir); en el celular el NFC ya viene encendido. La llave también se busca por su **ID externo** o por lo que abre, y quien la recibe sale de un solo buscador.
- Otro departamento o puesto **no** pide motivo: se presta y queda una **Nota**. Vencida, fuera de horario o con responsable permanente sí piden **Aprobar por excepción** con su motivo.
- Una llave **no se presta dos veces**: el sistema y la base lo impiden.
- **Anular** es para errores de captura, no se borra nada. Solo Jefe y Administrador.
- Una responsiva **no se guarda sin la firma**. La firma solo la ve quien tiene permiso en esa sede.
- Si un equipo se perdió en campo: baja con voucher en Equipos y después **Recibir** con ese equipo desmarcado (o **Dañado o falta** → Faltante).

## Autoevaluación

1. ¿Qué pasa si escaneo en «Prestar llave» una llave que ya está fuera? *(La ventana pasa a «Recibir llave» para recibirla ahí mismo; si tu rol no puede recibir, avisa en rojo y no la deja elegir)*
2. ¿El Agente puede anular un préstamo? *(No; lo hacen el Jefe de seguridad o el Administrador)*
3. ¿Qué identificación se elige si la persona no deja nada? *(Ninguna (Riesgo))*
4. ¿Puedo entregar un equipo EN MANTENIMIENTO? *(No, solo DISPONIBLES de la sede)*
5. ¿Dónde se guarda la firma del resguardo? *(En la plataforma, fuera de la carpeta pública; solo se ve con permiso)*
6. ¿Qué estado tiene un equipo mientras está en un resguardo? *(ASIGNADO)*
