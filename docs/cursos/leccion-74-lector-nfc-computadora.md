# Lección 74 · Lector NFC para computadora

**Duración:** 20 minutos · **Para:** Operador de caseta, Supervisor y Administrador del cliente. La práctica 5 es para el Integrador técnico.

Aprenderás:

1. Qué lectores NFC USB sirven y cuáles no.
2. A instalar el programa **Lector NFC Smart Centinel** en Windows o en Mac desde **Mi cuenta**.
3. A probarlo en el Bloc de notas (o TextEdit).
4. A usarlo al prestar y recibir llaves.
5. (Integrador técnico) Cómo comprobar que el archivo es el original y qué hace el programa.

## Antes de empezar

Necesitas tu usuario, una computadora con Windows 10/11 o una Mac con macOS 11 o más nuevo, un **lector NFC USB de 13.56 MHz** (por ejemplo ACS ACR1252U) y una llave o gafete con etiqueta NFC asignada en la plataforma. Los lectores de **125 kHz** no sirven con este programa (esos ya escriben solos).

## Práctica 1 · Descargar

1. Toca tu **nombre** (arriba a la derecha) para abrir **Mi cuenta**.
2. Baja a **Lector NFC para computadora** y toca **Descargar para Windows** o **Descargar para Mac**.

Comprueba: ves la versión y el tamaño junto al botón, y el archivo queda en **Descargas**.

## Práctica 2 · Instalar

**Windows:** guarda el archivo en **Documentos**, ábrelo, y en **Windows protegió su PC** toca **Más información → Ejecutar de todas formas**.

**Mac:** abre el `.zip`, arrastra la app a **Aplicaciones**, ábrela con **clic derecho → Abrir** (en macOS 15: **Ajustes del Sistema → Privacidad y seguridad → Abrir de todos modos**) y da el permiso de **Accesibilidad**.

Comprueba: el ícono azul con ondas está junto al reloj (o en la barra de arriba en Mac) y su menú dice **Lector listo:** con el nombre del lector.

Luego, en el menú del ícono, marca **Iniciar con el sistema** si quieres que se abra solo al entrar a la computadora (viene apagada). Si el antivirus pone el archivo en cuarentena, no lo saques tú: pide a tu equipo de seguridad una excepción por la **huella SHA-256** que muestra **Mi cuenta** (manual: «Si el antivirus lo bloquea»).

## Práctica 3 · Probar

1. Abre el **Bloc de notas** (o **TextEdit**).
2. Acerca la llave al lector.
3. Acércala otra vez **sin retirarla**: no se escribe de nuevo. Retírala y acércala: sí.
4. En el menú del ícono toca **Pausar** y acerca la llave: no se escribe nada. Quita la pausa.

Comprueba: cada vez que acercas la llave aparece un número (por ejemplo `04A23B1C5D8000`) y el cursor baja de renglón.

## Práctica 4 · Prestar y recibir una llave

1. Entra a **Operación → Caseta → Préstamo de llaves** y toca **Prestar Llave**.
2. Con el cursor en **① Llave**, acerca el llavero al lector: la llave se elige sola.
3. En **② ¿Quién la recibe?** acerca el gafete del colaborador y termina el préstamo.
4. Cierra la ventana; en **Recibir: escanea la llave que te devuelven** acerca el llavero.

Comprueba: la llave se prestó y se recibió sin teclear nada.

## Práctica 5 · Lo que hace el programa (Integrador técnico)

1. En **Mi cuenta**, abre **Huella de los archivos (SHA-256)** y compárala con la del archivo descargado (en Windows: `Get-FileHash` en PowerShell; en Mac: `shasum -a 256` en Terminal). Deben ser iguales.
2. En el menú del ícono toca **Abrir carpeta del registro** y abre `registro.log`: verás la hora, el lector y solo los **últimos 4** caracteres de cada tarjeta.
3. Cambia **Formato del número** a **Decimal** y vuelve a prestar la llave: la plataforma la encuentra igual.

Comprueba: puedes explicar que el programa no usa internet ni abre puertos, que solo escribe como un teclado, y que una tarjeta que ya estaba en el lector al abrirlo no se escribe hasta retirarla.

## Para recordar

- Primero haz clic en el campo, después acerca la tarjeta.
- Una tarjeta se escribe **una vez** por cada vez que la acercas.
- Si el ícono está gris: revisa el cable, la pausa y, en Mac, el permiso de **Accesibilidad**.
- Manual: [Lector NFC para computadora](../usuario/lector-nfc-computadora.md).
