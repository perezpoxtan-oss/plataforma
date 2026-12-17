---
titulo: Lector NFC para computadora
modulos: []
seccion: Primeros pasos
orden: 27
resumen: Usar un lector NFC USB (por ejemplo ACS ACR1252U) en la computadora para leer llaves, gafetes y credenciales: instalar el programa en Windows o Mac, probarlo y usarlo.
---
# Lector NFC para computadora

**¿Para qué sirve?** Para leer llaves, gafetes y credenciales con un **lector NFC USB** conectado a la computadora. Instalas un programa pequeño que vive junto al reloj (Windows) o en la barra de arriba (Mac): cuando acercas una tarjeta, **escribe su número donde esté el cursor y oprime Enter por ti**. La plataforma lo busca al momento, como si lo hubieras tecleado.

**Antes de empezar:** solo necesitas haber entrado con tu usuario; no hace falta ningún permiso en la plataforma. Necesitas:

- Una computadora con **Windows 10 u 11** o una **Mac con macOS 11 o más nuevo**.
- Un **lector NFC USB de 13.56 MHz** (ver la tabla de abajo).
- Para instalar el programa, poder abrir archivos descargados en esa computadora. Si tu empresa tiene la computadora bloqueada, pide a sistemas que lo instale.

## Qué lectores sirven

| Sirve | No sirve |
|---|---|
| Lectores NFC USB de **13.56 MHz** que trabajan como lector de tarjetas inteligentes: **ACS ACR1252U**, **ACS ACR122U**, **Identiv** (uTrust 3700 F, CLOUD 3700 F), **HID Omnikey** (5022, 5422…) y otros parecidos. | Tarjetas y lectores de **125 kHz** (las tarjetas de proximidad «gruesas» de muchas puertas). Esos lectores ya escriben como teclado y no necesitan este programa. |
| Tarjetas y etiquetas **MIFARE** (Classic, Ultralight, DESFire), **NTAG** (llaveros y etiquetas NFC) y credenciales de 13.56 MHz. | Lectores que no se conectan por USB (por ejemplo, los que solo funcionan con una app del celular). |

Si tu lector **ya escribe solo** el número cuando acercas una tarjeta (aunque no tengas el programa), no necesitas instalar nada: úsalo directo.

## Cómo descargar el programa

1. Abre **Mi cuenta** (toca tu nombre arriba a la derecha).
2. Baja a la tarjeta **Lector NFC para computadora**.
3. Toca **Descargar para Windows** o **Descargar para Mac**, según tu computadora. Junto al botón ves el tamaño del archivo.

![Lector NFC para computadora en Mi cuenta](img/mi-cuenta/lector-nfc-computadora.png)

**Qué debes ver:** el archivo en tu carpeta **Descargas**: en Windows se llama `smart-centinel-lector-nfc-windows-….exe`; en Mac, `smart-centinel-lector-nfc-mac-….zip`. Abajo de los botones, en **Huella de los archivos**, está un código que sirve para comprobar que el archivo es el original (no tienes que hacer nada con él).

Si dice **«El lector NFC para computadora todavía no está disponible en esta versión»**, aún no hay programa para descargar. Vuelve a revisar más tarde.

## Cómo instalarlo en Windows

1. Conecta el lector NFC a un puerto USB. Windows lo reconoce solo (la primera vez puede tardar un minuto en instalar su controlador).
2. Abre el archivo descargado (doble clic).
3. Windows muestra **«Windows protegió su PC»**. Es normal: el programa todavía no está firmado. Toca **Más información** y luego **Ejecutar de todas formas**.
4. Busca el ícono azul con ondas **junto al reloj**, abajo a la derecha. Si no lo ves, toca la flecha **^** que está junto al reloj.
5. Haz clic en el ícono: arriba del menú debe decir **Lector listo:** y el nombre de tu lector.

**Qué debes ver:** el ícono azul junto al reloj y, en su menú, **Lector listo: ACS ACR1252 1S CL Reader PICC 0** (o el nombre de tu lector). Si el ícono está **gris**, lee la tabla «Si algo sale mal».

> Te recomendamos guardar el archivo en una carpeta fija (por ejemplo **Documentos**) antes de abrirlo, y no borrarlo: es el programa.

Si el antivirus de la computadora borra o bloquea el archivo, lee [Si el antivirus lo bloquea](#si-el-antivirus-lo-bloquea).

## Cómo instalarlo en Mac

1. Conecta el lector NFC a un puerto USB (con adaptador si tu Mac solo tiene USB-C).
2. Abre el archivo `.zip` descargado (doble clic): aparece la app **Lector NFC Smart Centinel**. Si usas Safari, puede que ya esté abierto y solo veas la app.
3. **Arrastra la app a la carpeta Aplicaciones** (en el Finder, en la barra de la izquierda). Es importante: si la abres desde Descargas, no se puede encender **Iniciar con el sistema**.
4. La primera vez ábrela con **clic derecho** (o Control + clic) sobre la app → **Abrir** → **Abrir**.
   - En **macOS 15 o más nuevo**, si dice que no se puede abrir, toca **Aceptar**, ve a **Ajustes del Sistema → Privacidad y seguridad**, baja hasta el aviso sobre «Lector NFC Smart Centinel» y toca **Abrir de todos modos**. Escribe tu contraseña de la Mac.
5. La Mac pide permiso de **Accesibilidad** («Lector NFC Smart Centinel quiere controlar esta computadora…»). Toca **Abrir Ajustes del Sistema**, y en **Privacidad y seguridad → Accesibilidad** activa **Lector NFC Smart Centinel**. Sin este permiso el programa lee la tarjeta pero **no puede escribir**.
6. Si la Mac también pide **Monitoreo de entrada**, actívalo igual en **Privacidad y seguridad → Monitoreo de entrada**.
7. Busca el ícono de ondas en la **barra de arriba**, cerca del reloj, y haz clic en él.

**Qué debes ver:** en el menú del ícono, **Lector listo:** y el nombre de tu lector. Si dice **Falta permiso de Accesibilidad**, toca **Dar permiso de Accesibilidad…** y activa el interruptor (paso 5).

> Cada vez que instalas una **versión nueva** en Mac, vuelve a revisar el permiso de **Accesibilidad**: si el programa ya no escribe, quítalo de la lista con el botón **−** y vuelve a agregarlo (o apágalo y préndelo).

## Cómo probar que funciona

1. Abre el **Bloc de notas** (Windows) o **TextEdit** (Mac) y deja el cursor en la hoja.
2. Acerca una tarjeta, un gafete o un llavero NFC al lector y déjalo quieto un segundo.

**Qué debes ver:** un número como `04A23B1C5D8000` y el cursor en el renglón de abajo (el programa oprimió **Enter**). Cada tarjeta se escribe **una sola vez**: para leerla otra vez, retírala y vuelve a acercarla.

Si no aparece nada, revisa que el ícono diga **Lector listo** y que no esté en **Pausar**.

## Cómo hacer que se abra solo al prender la computadora

El programa **no** se agrega solo al inicio de la computadora: tú decides.

1. Haz clic en el ícono del programa (junto al reloj en Windows, en la barra de arriba en Mac).
2. Toca **Iniciar con el sistema**.

**Qué debes ver:** la palomita junto a **Iniciar con el sistema**. La próxima vez que entres a la computadora, el ícono aparece solo. Para quitarlo, tócala otra vez y la palomita desaparece.

En Mac, primero mueve la app a **Aplicaciones** (si la abres desde Descargas, no se puede encender).

## Si el antivirus lo bloquea

Algunos antivirus de empresa ponen en cuarentena (apartan o borran) los programas que no conocen, sobre todo si son nuevos y todavía no están firmados. No quiere decir que el programa tenga un virus: el antivirus no lo ha visto antes.

1. **No** lo saques de la cuarentena por tu cuenta ni apagues el antivirus.
2. En **Mi cuenta**, en la tarjeta **Lector NFC para computadora**, abre **Huella de los archivos (SHA-256)** y copia el código de tu sistema (Windows o Mac). Es la «huella digital» del archivo: identifica ese archivo exacto y cambia si alguien lo modifica.
3. Pide a tu **equipo de sistemas o de seguridad informática** una **excepción por esa huella SHA-256**. Mándales:
   - El nombre del programa: **Lector NFC**.
   - La huella SHA-256 que copiaste y la versión que dice la tarjeta.
   - Para qué sirve: lee el número de tarjetas NFC en un lector USB y lo escribe como teclado; no usa internet ni abre puertos.
4. Cuando te avisen que ya está la excepción, vuelve a descargarlo y ábrelo.

**Qué debes ver:** el archivo se queda en tu carpeta y el ícono aparece junto al reloj.

> Cada **versión nueva** tiene otra huella, así que la excepción se pide otra vez con cada versión. Cuando el programa esté **firmado**, tu equipo de seguridad podrá autorizar **una sola vez** a quien lo firma (el certificado) y servirá para todas las versiones.

## Cómo usarlo en la plataforma

El programa escribe en **cualquier** campo donde esté el cursor. En la plataforma:

- **Prestar llave** ([Préstamo de llaves](prestamo-llaves.md)): con el cursor en **① Llave**, acerca el llavero; la llave se elige sola. Luego, en **② ¿Quién la recibe?**, acerca el gafete del colaborador.
- **Recibir una llave**: en **Recibir: escanea la llave que te devuelven**, acerca el llavero.
- **Bitácora de accesos** ([Bitácora de accesos](accesos.md)): haz clic en el campo **Escanea el gafete o escribe nombre, placas o habitación** y acerca el gafete que te devuelven: aparece su tarjeta con **Dar salida**. En el **Registro Inteligente de Ingreso**, los campos con lector también lo aceptan.
- **Asignar una tarjeta** a una llave o a un colaborador ([Catálogo de llaves](llaves.md), [Colaboradores](colaboradores.md)): en **Asignar etiqueta NFC / RFID**, acerca la tarjeta y toca **Guardar etiqueta**.

Primero **haz clic en el campo** y después acerca la tarjeta: el número se escribe donde esté el cursor, aunque sea otro programa.

## Cómo cambiar el formato del número

Casi siempre no hace falta: la plataforma reconoce la misma tarjeta en cualquiera de los tres formatos.

1. Haz clic en el ícono del programa → **Formato del número**.
2. Elige:
   - **Hexadecimal (04A1B2C3)**: el que viene puesto. Úsalo si no sabes cuál.
   - **Decimal (0012345678)**: el número que traen impreso muchos gafetes.
   - **Bytes invertidos (C3B2A104)**: el mismo número al revés, como lo dan algunos lectores viejos.
3. En **Al terminar, teclear** puedes elegir **Enter** (el que viene puesto), **Tab** (pasa al siguiente campo) o **Nada**.

**Qué debes ver:** la palomita junto a lo que elegiste. Se guarda para la próxima vez.

## Las otras opciones del menú

| Opción | Para qué |
|---|---|
| **Pausar** | Deja de escribir mientras está marcada (por ejemplo, si vas a escribir un documento con la tarjeta encima del lector). Tócala otra vez para seguir. |
| **Iniciar con el sistema** | Abre el programa solo al entrar a la computadora. Viene **apagada**: márcala si la quieres (ver [Cómo hacer que se abra solo al prender la computadora](#cómo-hacer-que-se-abra-solo-al-prender-la-computadora)). |
| **Abrir carpeta del registro** | Abre la carpeta del archivo de registro, por si sistemas te lo pide. El registro **no guarda el número completo** de ninguna tarjeta. |
| **Acerca de** | Muestra la versión del programa. |
| **Salir** | Cierra el programa. Para abrirlo otra vez, ábrelo desde donde lo guardaste (Windows) o desde **Aplicaciones** (Mac). |

## Cómo actualizarlo

Cuando haya una versión nueva, la tarjeta **Lector NFC para computadora** de **Mi cuenta** muestra su número.

1. En el ícono toca **Salir**.
2. Descarga la versión nueva.
3. **Windows:** reemplaza el archivo anterior por el nuevo (con el mismo nombre que le pusiste o en la misma carpeta) y ábrelo. Si cambiaste la carpeta, apaga y prende **Iniciar con el sistema** en el menú para que apunte al nuevo. **Mac:** arrastra la app nueva a **Aplicaciones**, toca **Reemplazar** y ábrela; revisa el permiso de **Accesibilidad**.

## Si algo sale mal

| Mensaje o síntoma | Qué significa | Qué hacer |
|---|---|---|
| **El lector NFC para computadora todavía no está disponible en esta versión** | Esta versión de la plataforma no trae el programa. | Vuelve a revisar más tarde. |
| **Demasiados intentos** | Se descargó muchas veces seguidas en un minuto. | Espera un minuto y vuelve a tocar **Descargar para Windows** o **Descargar para Mac**. |
| **Windows protegió su PC** | El programa todavía no está firmado; Windows avisa con todo programa nuevo. | Toca **Más información → Ejecutar de todas formas**. |
| El antivirus borra el archivo, lo pone en cuarentena o dice que es peligroso | El antivirus no conoce el programa (todavía no está firmado). | No lo saques de la cuarentena tú. Pide a tu equipo de seguridad una excepción por la **huella SHA-256** (ver [Si el antivirus lo bloquea](#si-el-antivirus-lo-bloquea)). |
| Mac: **No se puede abrir porque es de un desarrollador no identificado** / **Apple no pudo verificar…** | La Mac pide confirmar la primera vez. | Clic derecho → **Abrir**; en macOS 15, **Ajustes del Sistema → Privacidad y seguridad → Abrir de todos modos**. |
| El menú dice **Sin lector** (ícono gris) | El programa no encuentra ningún lector NFC. | Revisa el cable, conéctalo en otro puerto USB y espera unos segundos: el programa lo encuentra solo. Si es un lector de 125 kHz, no sirve con este programa (ve «Qué lectores sirven»). Si en Windows sigue igual con el lector conectado, pide a sistemas que revise el servicio **Tarjeta inteligente**. |
| El menú dice **Falta permiso de Accesibilidad** (Mac) | La Mac no deja que el programa escriba. | Toca **Dar permiso de Accesibilidad…** y activa **Lector NFC Smart Centinel**. |
| La tarjeta suena o parpadea en el lector pero no se escribe nada | El programa está en **Pausar**, el cursor no está en un campo, o (Mac) falta el permiso. | Quita la pausa, haz clic en el campo y vuelve a acercar la tarjeta. En Mac revisa **Accesibilidad**. |
| No escribe en un programa abierto **como administrador** (Windows) | Windows no deja escribir en esos programas. | Usa la plataforma en el navegador normal (sin «Ejecutar como administrador»). |
| Al iniciar sesión no escribe la tarjeta que dejé encima del lector | A propósito: una tarjeta que ya estaba en el lector no se escribe. | Retírala y vuelve a acercarla. |
| Al abrirlo dice **El lector NFC ya está abierto** | Ya hay una copia abierta. | Busca el ícono junto al reloj (Windows) o en la barra de arriba (Mac). |
| La plataforma dice que no encuentra la tarjeta | Esa tarjeta aún no está asignada a ninguna llave ni colaborador. | Asígnala en su ficha (**Asignar etiqueta NFC / RFID**). |
| Mac: no puedo encender **Iniciar con el sistema** | La app se abrió desde **Descargas**. | Sal, arrastra la app a **Aplicaciones** y ábrela desde ahí. |

## Preguntas frecuentes

- **¿El programa usa internet o manda datos a algún lado?** No. Solo lee el lector y escribe en tu computadora. No se conecta a internet ni a la plataforma.
- **¿Sirve con varios lectores a la vez?** Sí. Lee todos los que estén conectados, y también los que conectes después.
- **¿Tengo que abrirlo cada vez?** Solo si no marcas **Iniciar con el sistema**. Viene apagada; al marcarla en el menú, se abre solo al entrar a la computadora.
- **¿Funciona con las tarjetas de 125 kHz?** No. Esas usan otro tipo de lector, que ya escribe como teclado sin este programa.
- **¿Cuál formato elijo?** Deja **Hexadecimal**. La plataforma reconoce la misma tarjeta en los tres formatos; cámbialo solo si sistemas te lo pide.
- **¿Y en el celular?** En el celular Android no necesitas este programa: usa el NFC del teléfono con la [app para tu celular](app-movil.md).

## Relacionado

- [Mi cuenta](mi-cuenta.md)
- [Préstamo de llaves](prestamo-llaves.md)
- [Catálogo de llaves](llaves.md)
- [Bitácora de accesos](accesos.md)
- [Colaboradores](colaboradores.md)
- [App para tu celular](app-movil.md)
