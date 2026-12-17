#!/bin/bash
# =============================================================================
# desplegar.sh — instala en el servidor la version publicada en GitHub.
#
#   Uso (desde cron):  /bin/bash $HOME/desplegar.sh qa
#                      /bin/bash $HOME/desplegar.sh prod
#
#   qa   -> instala siempre la ultima entrega aprobada en develop (version "qa")
#   prod -> instala la version escrita en $HOME/desplegar_version.txt (p. ej. v0.1.0)
#           Borrar o cambiar ese archivo = autorizar otra version o regresar a una anterior.
#
# Si no hay nada nuevo no hace nada (sale en silencio). El resultado de cada
# instalacion queda en $HOME/despliegue_<ambiente>_estado.txt (visible en el
# Administrador de archivos) y el detalle en <carpeta>/despliegue.log.
#
# Archivos que se suben una sola vez al inicio de $HOME (el script los guarda en
# un lugar privado y los borra):
#   github_token.txt  token de GitHub de SOLO LECTURA
#   env_<amb>.txt     configuracion (.env) del ambiente, con la contrasena de la base
#   <amb>_inicial.txt correo, nombre y contrasena para crear el Super Administrador
#                     (en QA tambien la empresa demo, solo si existe $APP/shared/demo_encendido)
# =============================================================================
set -u
# Archivos legibles por el servidor web (Apache necesita leer .htaccess, css, js...).
# Lo privado (.env, token) se protege explicitamente con chmod 600/700.
umask 022

REPO="perezpoxtan-oss/plataforma"
AMB="${1:-}"
case "$AMB" in
  qa)
    APP="$HOME/apps/plataforma-qa"
    PUB="$HOME/qa.vdcp.com.mx"
    URL="https://qa.vdcp.com.mx"
    ;;
  prod)
    APP="$HOME/apps/plataforma-produccion"
    PUB="$HOME/app.vdcp.com.mx"
    URL="https://app.vdcp.com.mx"
    ;;
  *)
    echo "Uso: desplegar.sh qa|prod"
    exit 1
    ;;
esac

PRIVADO="$HOME/.config/plataforma"
ESTADO="$HOME/despliegue_${AMB}_estado.txt"
LOG="$APP/despliegue.log"
mkdir -p "$APP/releases" "$PRIVADO"
chmod 700 "$PRIVADO"
chmod 750 "$APP"

ahora() { date '+%Y-%m-%d %H:%M:%S'; }
log() { echo "[$(ahora)] $*" >> "$LOG"; }
estado() {
  {
    echo "Ambiente:        $AMB ($URL)"
    echo "Ultima revision: $(ahora)"
    echo "Version actual:  $(cat "$APP/.release_actual" 2>/dev/null || echo 'ninguna')"
    echo "Resultado:       $1"
    echo "PHP del cron:    ${PHP_CLI_VERSION:-sin detectar}"
    [ -f "$APP/.limpieza_qa_resumen" ] && echo "Limpieza QA:     $(head -1 "$APP/.limpieza_qa_resumen")"
    echo
    echo "Detalle en: $LOG"
  } > "$ESTADO"
}
fallo() {
  log "ERROR: $*"
  estado "ERROR: $*"
  exit 1
}

# Apache lee la carpeta publica con otro usuario: todo debe ser legible (644 / 755)
permisos_publicos() {
  [ -d "$PUB" ] && chmod -R go+rX "$PUB" 2>/dev/null
}
# cPanel (MultiPHP Manager) guarda la version de PHP del sitio en un bloque al
# final de su .htaccess. Al copiar el .htaccess de la version ese bloque se
# conserva; sin el, el sitio regresaria a la version de PHP por omision.
INICIO_MANEJADOR='# php -- BEGIN cPanel-generated handler'
FIN_MANEJADOR='# php -- END cPanel-generated handler'
manejador_cpanel() {
  sed -n "/^$INICIO_MANEJADOR/,/^$FIN_MANEJADOR/p" "$PUB/.htaccess" 2>/dev/null
}
# Copia los archivos publicos de una version ($1) al subdominio y escribe el
# index.php que apunta a la version activa (se usa al instalar y al regresar)
publicar() {
  mkdir -p "$PUB"
  local MANEJADOR
  MANEJADOR="$(manejador_cpanel)"
  cp -a "$1/public/." "$PUB/"
  if [ -n "$MANEJADOR" ] && ! grep -q "^$INICIO_MANEJADOR" "$PUB/.htaccess" 2>/dev/null; then
    printf '\n%s\n' "$MANEJADOR" >> "$PUB/.htaccess"
  fi
  rm -f "$PUB/index.html" "$PUB/default.html"
  cat > "$PUB/index.php" <<PHPEOF
<?php

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// Generado por desplegar.sh: el codigo vive fuera de la carpeta publica.
// Se lee el destino de "actual" en cada visita (readlink no usa la cache de
// rutas de PHP), asi el cambio de version es inmediato.
\$base = '$APP/'.readlink('$APP/actual');

if (file_exists(\$mantenimiento = \$base.'/storage/framework/maintenance.php')) {
    require \$mantenimiento;
}

require \$base.'/vendor/autoload.php';

/** @var Application \$app */
\$app = require_once \$base.'/bootstrap/app.php';

\$app->handleRequest(Request::capture());
PHPEOF
  # Si public/storage es una carpeta real (instalacion manual anterior o creada
  # a mano), "ln -sfn" pondria el enlace DENTRO de ella y los logos y fotos
  # subidos saldrian rotos: se aparta (sin borrar nada) y se crea el enlace.
  if [ -d "$PUB/storage" ] && [ ! -L "$PUB/storage" ]; then
    mv "$PUB/storage" "$PUB/.storage-anterior-$(date +%Y%m%d%H%M%S)"
    log "public/storage era una carpeta; se aparto y se creo el enlace a los archivos subidos"
  fi
  ln -sfn "$APP/shared/storage/app/public" "$PUB/storage"
  permisos_publicos
}
# --- App de Android (Mi cuenta -> App para tu celular) -------------------------
# El paquete trae app-movil/smart-centinel.apk y app-movil/app-movil.json (los
# arma la CI, apk.yml). Se copian a una carpeta NO publica de storage compartido,
# con el nombre smart-centinel-<sha256>.apk, solo si el APK coincide con la huella
# de su JSON. Primero el APK y al final el JSON: la plataforma nunca ve un JSON que
# apunte a un archivo a medias. Si el paquete no trae app (p. ej. sin la llave de
# firma) no se toca nada y se conserva la que ya habia. Sin descargas extra.
APP_MOVIL="$APP/shared/storage/app/private/app-movil"
instalar_app_movil() {  # $1 = carpeta de la version activa
  local ORIGEN="$1/app-movil" DATOS ESPERADA LINEA
  [ -f "$ORIGEN/smart-centinel.apk" ] && [ -f "$ORIGEN/app-movil.json" ] || return 0
  # Ya instalada (se compara con la copia original del JSON del paquete)
  cmp -s "$ORIGEN/app-movil.json" "$APP_MOVIL/.paquete.json" && [ -f "$APP_MOVIL/app-movil.json" ] && return 0
  # Seguridad: el JSON se valida con PHP (sin eval); sale "<sha256> <renglon JSON compacto>"
  DATOS="$("$PHP" -r '
    $j = json_decode((string) file_get_contents($argv[1]), true);
    $ok = is_array($j) && is_string($j["sha256"] ?? null) && preg_match("/^[0-9a-f]{64}$/", $j["sha256"])
      && is_string($j["version"] ?? null) && preg_match("/^[A-Za-z0-9._-]{1,40}$/", $j["version"])
      && is_int($j["tamano"] ?? null) && $j["tamano"] > 0;
    if (! $ok) { exit(1); }
    $j["instalado_en"] = gmdate("Y-m-d\TH:i:s\Z");
    echo $j["sha256"], " ", json_encode($j, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
  ' "$ORIGEN/app-movil.json" 2>/dev/null)" || { log "ADVERTENCIA: app-movil.json del paquete no es valido; no se instala la app de Android"; return 0; }
  ESPERADA="${DATOS%% *}"; LINEA="${DATOS#* }"
  if [ "$(sha256sum "$ORIGEN/smart-centinel.apk" | cut -d' ' -f1)" != "$ESPERADA" ]; then
    log "ADVERTENCIA: la app de Android del paquete no coincide con su huella (sha256); no se instala"
    return 0
  fi
  mkdir -p "$APP_MOVIL" && chmod 750 "$APP_MOVIL"
  cp "$ORIGEN/smart-centinel.apk" "$APP_MOVIL/.nuevo.apk" && mv -f "$APP_MOVIL/.nuevo.apk" "$APP_MOVIL/smart-centinel-$ESPERADA.apk" \
    || { log "ADVERTENCIA: no se pudo copiar la app de Android"; return 0; }
  printf '%s\n' "$LINEA" > "$APP_MOVIL/.nuevo.json" && mv -f "$APP_MOVIL/.nuevo.json" "$APP_MOVIL/app-movil.json"
  cp "$ORIGEN/app-movil.json" "$APP_MOVIL/.paquete.json"
  # Historial (lo ve el Super Administrador): las ultimas 20 versiones instaladas
  printf '%s\n' "$LINEA" >> "$APP_MOVIL/historial.jsonl"
  tail -n 20 "$APP_MOVIL/historial.jsonl" > "$APP_MOVIL/.historial" && mv -f "$APP_MOVIL/.historial" "$APP_MOVIL/historial.jsonl"
  # Solo queda el APK vigente (quien lo descarga en este instante lo termina: Linux no lo corta)
  find "$APP_MOVIL" -maxdepth 1 -type f -name 'smart-centinel-*.apk' ! -name "smart-centinel-$ESPERADA.apk" -delete
  log "App de Android instalada: $(printf '%s' "$LINEA" | grep -o '"version":"[^"]*"' | cut -d'"' -f4) (sha256 $ESPERADA)"
}
# --- Lector NFC para computadora (Mi cuenta -> Lector NFC para computadora) ----
# El paquete trae lector-nfc/lector-nfc.json y los programas de Windows (.exe) y
# Mac (.zip) que compila la CI (puente-nfc.yml). Igual que la app de Android: se
# copian a una carpeta NO publica como lector-nfc-<sistema>-<sha256>.<ext>, solo
# si cada archivo coincide con su huella; primero los archivos y al final el JSON.
# Si el paquete no lo trae, no se toca nada y se conserva el que habia.
LECTOR_NFC="$APP/shared/storage/app/private/lector-nfc"
instalar_lector_nfc() {  # $1 = carpeta de la version activa
  local ORIGEN="$1/lector-nfc" DATOS LINEA RENGLON SISTEMA ARCHIVO SHA EXT VIGENTES=""
  [ -f "$ORIGEN/lector-nfc.json" ] || return 0
  cmp -s "$ORIGEN/lector-nfc.json" "$LECTOR_NFC/.paquete.json" && [ -f "$LECTOR_NFC/lector-nfc.json" ] && return 0
  # Seguridad: el JSON se valida con PHP (sin eval). Sale el JSON compacto con
  # instalado_en y, por sistema valido, "<sistema> <archivo> <sha256>"
  DATOS="$("$PHP" -r '
    $j = json_decode((string) file_get_contents($argv[1]), true);
    if (! is_array($j) || ! is_string($j["version"] ?? null) || ! preg_match("/^[A-Za-z0-9._-]{1,40}$/", $j["version"]) || ! is_array($j["archivos"] ?? null)) { exit(1); }
    $lineas = [];
    foreach (["windows", "mac"] as $s) {
      $a = $j["archivos"][$s] ?? null;
      if (is_array($a) && is_string($a["archivo"] ?? null) && preg_match("/^[A-Za-z0-9._-]{1,80}$/", $a["archivo"])
        && is_string($a["sha256"] ?? null) && preg_match("/^[0-9a-f]{64}$/", $a["sha256"]) && is_int($a["tamano"] ?? null) && $a["tamano"] > 0) {
        $lineas[] = $s." ".$a["archivo"]." ".$a["sha256"];
      }
    }
    if ($lineas === []) { exit(1); }
    $j["instalado_en"] = gmdate("Y-m-d\TH:i:s\Z");
    echo json_encode($j, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), "\n", implode("\n", $lineas);
  ' "$ORIGEN/lector-nfc.json" 2>/dev/null)" || { log "ADVERTENCIA: lector-nfc.json del paquete no es valido; no se instala el lector NFC"; return 0; }
  LINEA="$(printf '%s\n' "$DATOS" | head -1)"
  mkdir -p "$LECTOR_NFC" && chmod 750 "$LECTOR_NFC"
  while read -r SISTEMA ARCHIVO SHA; do
    [ -n "$SISTEMA" ] || continue
    case "$SISTEMA" in windows) EXT=exe ;; mac) EXT=zip ;; *) continue ;; esac
    if [ ! -f "$ORIGEN/$ARCHIVO" ] || [ "$(sha256sum "$ORIGEN/$ARCHIVO" | cut -d' ' -f1)" != "$SHA" ]; then
      log "ADVERTENCIA: el lector NFC de $SISTEMA no coincide con su huella (sha256); no se instala"
      return 0
    fi
    cp "$ORIGEN/$ARCHIVO" "$LECTOR_NFC/.nuevo" && mv -f "$LECTOR_NFC/.nuevo" "$LECTOR_NFC/lector-nfc-$SISTEMA-$SHA.$EXT" \
      || { log "ADVERTENCIA: no se pudo copiar el lector NFC de $SISTEMA"; return 0; }
    VIGENTES="$VIGENTES lector-nfc-$SISTEMA-$SHA.$EXT"
  done <<< "$(printf '%s\n' "$DATOS" | tail -n +2)"
  printf '%s\n' "$LINEA" > "$LECTOR_NFC/.nuevo.json" && mv -f "$LECTOR_NFC/.nuevo.json" "$LECTOR_NFC/lector-nfc.json"
  cp "$ORIGEN/lector-nfc.json" "$LECTOR_NFC/.paquete.json"
  # Solo quedan los archivos vigentes
  for RENGLON in "$LECTOR_NFC"/lector-nfc-*-*.*; do
    [ -f "$RENGLON" ] || continue
    case " $VIGENTES " in *" $(basename "$RENGLON") "*) ;; *) rm -f "$RENGLON" ;; esac
  done
  log "Lector NFC para computadora instalado: $(printf '%s' "$LINEA" | grep -o '"version":"[^"]*"' | head -1 | cut -d'"' -f4)"
}
responde() {  # codigo HTTP de /up
  curl -s -o /dev/null -w '%{http_code}' --max-time 30 "$URL/up"
}

# --- Una sola corrida a la vez -------------------------------------------------
# Seguridad: el candado guarda el numero de proceso. Se considera abandonado solo
# si ese proceso ya no existe (o lleva mas de 3 horas: ninguna corrida tarda eso),
# o si no tiene numero y pasa de 30 minutos. Antes bastaban 30 minutos aunque la
# corrida siguiera viva, y una instalacion lenta podia encimarse con otra.
CANDADO="$APP/.desplegando"
if ! mkdir "$CANDADO" 2>/dev/null; then
  DUENO="$(cat "$CANDADO/pid" 2>/dev/null)"
  if [[ "$DUENO" =~ ^[0-9]+$ ]]; then
    kill -0 "$DUENO" 2>/dev/null && [ -z "$(find "$CANDADO" -maxdepth 0 -mmin +180 2>/dev/null)" ] && exit 0
  elif [ -z "$(find "$CANDADO" -maxdepth 0 -mmin +30 2>/dev/null)" ]; then
    exit 0
  fi
  # Abandonado: se toma con un cambio de nombre atomico (solo una corrida lo logra);
  # si lo movido ya no es el candado abandonado, otra corrida gano: se devuelve
  mv -T "$CANDADO" "$CANDADO.viejo.$$" 2>/dev/null || exit 0
  if [ "$(cat "$CANDADO.viejo.$$/pid" 2>/dev/null)" != "$DUENO" ]; then
    mv -T "$CANDADO.viejo.$$" "$CANDADO" 2>/dev/null
    exit 0
  fi
  rm -rf "$CANDADO.viejo.$$"
  mkdir "$CANDADO" 2>/dev/null || exit 0
fi
echo $$ > "$CANDADO/pid"
# Al salir solo se quita el candado propio
trap '[ "$(cat "$CANDADO/pid" 2>/dev/null)" = "$$" ] && rm -rf "$CANDADO"' EXIT

# --- PHP de linea de comandos ---------------------------------------------------
# Minimo 8.4.1 (lo piden las librerias de composer.lock); probado en 8.4 y 8.5.
# Orden de busqueda:
#  1. $HOME/.php_cli_path, si existe y es PHP 8.4.1+ de linea de comandos (fija la ruta);
#  2. la misma version que cPanel asigno al sitio (bloque de MultiPHP en su .htaccess,
#     p. ej. ea-php85 o alt-php85), en /opt/alt y /opt/cpanel;
#  3. PHP 8.4, luego 8.5, luego /usr/local/bin/php.
# PLATAFORMA_RAIZ_PHP solo se usa para probar el script fuera del servidor.
php_valido() {
  [ -n "$1" ] && [ -x "$1" ] && "$1" -r 'exit(PHP_SAPI === "cli" && PHP_VERSION_ID >= 80401 ? 0 : 1);' >/dev/null 2>&1
}
RAIZ_PHP="${PLATAFORMA_RAIZ_PHP:-}"
PHP="$(head -1 "$HOME/.php_cli_path" 2>/dev/null | tr -d '\r')"
if ! php_valido "$PHP"; then
  [ -n "$PHP" ] && log "ADVERTENCIA: .php_cli_path ($PHP) no es PHP 8.4.1+ de linea de comandos; se busca otro"
  PHP=""
  VERSION_WEB="$(manejador_cpanel | grep -oE '(ea|alt)-php[0-9]{2}' | head -1 | grep -oE '[0-9]{2}$')"
  for v in $VERSION_WEB 84 85; do
    for c in "$RAIZ_PHP/opt/alt/php$v/usr/bin/php" "$RAIZ_PHP/opt/cpanel/ea-php$v/root/usr/bin/php"; do
      php_valido "$c" && { PHP="$c"; break 2; }
    done
  done
  [ -n "$PHP" ] || { php_valido "$RAIZ_PHP/usr/local/bin/php" && PHP="$RAIZ_PHP/usr/local/bin/php"; }
fi
[ -n "$PHP" ] && PHP_CLI_VERSION="$("$PHP" -r 'echo PHP_VERSION;' 2>/dev/null) ($PHP)"
[ -n "$PHP" ] || fallo "No se encontro PHP 8.4.1+ de linea de comandos (escribe la ruta en .php_cli_path, p. ej. /opt/alt/php85/usr/bin/php)"
P=("$PHP" -d disable_functions= -d memory_limit=-1)

# --- Archivos de configuracion subidos por el usuario ---------------------------
guardar_privado() {  # $1 = archivo visible en $HOME, $2 = destino privado
  if [ -f "$HOME/$1" ]; then
    tr -d '\r' < "$HOME/$1" > "$2" && chmod 600 "$2" && rm -f "$HOME/$1"
    log "Se guardo $1 en un lugar privado y se borro el original"
  fi
}
guardar_privado github_token.txt "$PRIVADO/github_token"
TOKEN="$(tr -d ' \n' < "$PRIVADO/github_token" 2>/dev/null)"
[ -n "$TOKEN" ] || fallo "Falta el token de GitHub: sube github_token.txt a tu carpeta principal"
# Seguridad: un token de GitHub solo tiene letras, numeros y guion bajo
[[ "$TOKEN" =~ ^[A-Za-z0-9_]+$ ]] || fallo "github_token.txt no parece un token de GitHub (solo letras, numeros y _)"

# Seguridad: el token viaja a curl por la entrada estandar (-K -), no como argumento,
# para que no aparezca en la lista de procesos del servidor compartido
github() {
  printf 'header = "Authorization: Bearer %s"\nheader = "X-GitHub-Api-Version: 2022-11-28"\n' "$TOKEN" | curl -K - "$@"
}

mkdir -p "$APP/shared/storage/app/public" "$APP/shared/storage/framework/cache/data" \
         "$APP/shared/storage/framework/sessions" "$APP/shared/storage/framework/views" \
         "$APP/shared/storage/logs"

# Seguridad: en la carpeta de imágenes subidas (public/storage) no se ejecuta
# ni se sirve nada que no sea imagen, y el navegador no adivina el tipo
cat > "$APP/shared/storage/app/public/.htaccess" <<'HTEOF'
<FilesMatch "(?i)\.(php[0-9]?|phtml|phar|pht|pl|py|cgi|sh|s?html?|svg|svgz|xml|js|htaccess)$">
    Require all denied
</FilesMatch>
<IfModule mod_headers.c>
    Header set X-Content-Type-Options "nosniff"
    Header set Content-Security-Policy "default-src 'none'; sandbox"
</IfModule>
HTEOF

if [ -f "$HOME/env_${AMB}.txt" ]; then
  if grep -q "\[CONTRASENA" "$HOME/env_${AMB}.txt"; then
    fallo "env_${AMB}.txt todavia dice [CONTRASENA...]: escribe la contrasena real de la base y guarda"
  fi
  CLAVE="$(grep -E '^APP_KEY=base64:' "$APP/shared/.env" 2>/dev/null | head -1)"
  [ -n "$CLAVE" ] || CLAVE="APP_KEY=base64:$(head -c 32 /dev/urandom | base64)"
  [ -f "$APP/shared/.env" ] && cp "$APP/shared/.env" "$APP/shared/.env.respaldo.$(date +%Y%m%d%H%M%S)"
  # Seguridad: el .env nace con permisos 600 (umask 077), sin un instante legible por otros
  ( umask 077; { echo "$CLAVE"; tr -d '\r' < "$HOME/env_${AMB}.txt" | grep -v '^APP_KEY='; } > "$APP/shared/.env.nuevo" ) \
    && mv -f "$APP/shared/.env.nuevo" "$APP/shared/.env"
  chmod 600 "$APP/shared/.env" "$APP/shared/.env.respaldo."* 2>/dev/null
  # Seguridad: cada respaldo del .env tiene la contrasena de la base; se guardan solo los 3 mas recientes
  ls -1t "$APP/shared/".env.respaldo.* 2>/dev/null | tail -n +4 | while read -r viejo; do rm -f "$viejo"; done
  rm -f "$HOME/env_${AMB}.txt"
  log "Configuracion (.env) actualizada desde env_${AMB}.txt (APP_KEY conservada)"
  ENV_NUEVO=1
fi
[ -f "$APP/shared/.env" ] || fallo "Falta la configuracion: sube env_${AMB}.txt a tu carpeta principal"

# Seguridad: Produccion nunca corre en modo depuracion ni con otro nombre de ambiente
# (APP_ENV distinto de "production" desactiva los candados de Produccion).
valor_env() { grep -E "^$1=" "$APP/shared/.env" | tail -1 | cut -d= -f2- | tr -d "\"' \r"; }
if [ "$AMB" = "prod" ]; then
  [ "$(valor_env APP_ENV)" = "production" ] || fallo "env_prod.txt debe decir APP_ENV=production (dice: $(valor_env APP_ENV))"
  case "$(valor_env APP_DEBUG)" in
    ""|false|0) ;;
    *) fallo "env_prod.txt debe decir APP_DEBUG=false: en Produccion los errores no deben mostrar detalles internos" ;;
  esac
  case "$(valor_env APP_URL)" in
    https://*) ;;
    *) fallo "env_prod.txt debe tener APP_URL con https://" ;;
  esac
fi

# --- Que version toca instalar ---------------------------------------------------
if [ "$AMB" = "prod" ]; then
  # Primera linea: "v0.1.0" y, opcionalmente, la huella autorizada: "v0.1.0 sha256:<64 hex>"
  ETIQUETA=""; HUELLA_AUTORIZADA=""
  # Sin "< <(...)": en el cron del hospedaje (CageFS) no existe /dev/fd y la lectura salia vacia
  LINEA_VERSION="$(head -1 "$HOME/desplegar_version.txt" 2>/dev/null | tr -d '\r')"
  read -r ETIQUETA HUELLA_AUTORIZADA _ <<< "$LINEA_VERSION"
  [ -n "$ETIQUETA" ] || { estado "Sin version autorizada (falta desplegar_version.txt)"; exit 0; }
  [[ "$ETIQUETA" =~ ^v[0-9]+\.[0-9]+\.[0-9]+$ ]] || fallo "desplegar_version.txt debe decir algo como v0.1.0 (dice: ${ETIQUETA:0:40})"
  [ -z "$HUELLA_AUTORIZADA" ] || [[ "$HUELLA_AUTORIZADA" =~ ^sha256:[0-9a-f]{64}$ ]] \
    || fallo "La huella en desplegar_version.txt debe tener la forma sha256:<64 caracteres 0-9a-f>"
else
  ETIQUETA="qa"
fi

# PLATAFORMA_API / PLATAFORMA_URL solo se usan para probar el script fuera del servidor
API="${PLATAFORMA_API:-https://api.github.com}/repos/$REPO"
URL="${PLATAFORMA_URL:-$URL}"
JSON="$(github -fsS --max-time 60 -H "Accept: application/vnd.github+json" "$API/releases/tags/$ETIQUETA" 2>&1)" \
  || fallo "GitHub no respondio la version $ETIQUETA (revisa el token o que la version exista): $(echo "$JSON" | head -c 200)"

read -r ACTIVO_ID DIGESTO <<< "$(printf '%s' "$JSON" | "$PHP" -r '
  $r = json_decode(stream_get_contents(STDIN), true);
  foreach ($r["assets"] ?? [] as $a) {
      if ($a["name"] === "paquete.tar.gz") { echo $a["id"], " ", ($a["digest"] ?? "-"); exit; }
  }
  echo "- -";')"
[ "$ACTIVO_ID" != "-" ] || fallo "La version $ETIQUETA no tiene paquete.tar.gz todavia"
# Seguridad: el numero del paquete forma rutas (releases/<nombre>) y la huella es obligatoria:
# sin ella no hay forma de saber que lo descargado es lo que publico la CI
[[ "$ACTIVO_ID" =~ ^[0-9]+$ ]] || fallo "GitHub devolvio un identificador de paquete no valido"
[[ "$DIGESTO" =~ ^sha256:[0-9a-f]{64}$ ]] || fallo "GitHub no dio la huella sha256 del paquete de $ETIQUETA; no se instala sin poder verificarlo"

# Seguridad (Produccion): una version autorizada no cambia de contenido. Si el paquete
# de la misma etiqueta se reemplaza en GitHub (otra huella), no se instala.
HUELLAS="$APP/.huellas"
if [ "$AMB" = "prod" ]; then
  if [ -n "$HUELLA_AUTORIZADA" ] && [ "$HUELLA_AUTORIZADA" != "$DIGESTO" ]; then
    fallo "El paquete de $ETIQUETA no coincide con la huella escrita en desplegar_version.txt"
  fi
  CONOCIDA="$(awk -v t="$ETIQUETA" '$1 == t { print $2 }' "$HUELLAS" 2>/dev/null | tail -1)"
  if [ -n "$CONOCIDA" ] && [ "$CONOCIDA" != "$DIGESTO" ]; then
    fallo "El paquete de $ETIQUETA cambio en GitHub despues de autorizarse (huella distinta); publica una version nueva (otra etiqueta)"
  fi
fi

NOMBRE="${ETIQUETA}-${ACTIVO_ID}"
ACTUAL="$(cat "$APP/.release_actual" 2>/dev/null)"

# Una version que ya fallo no se reintenta en cada corrida (se espera la siguiente)
if [ "$NOMBRE" != "$ACTUAL" ] && [ -z "${ENV_NUEVO:-}" ] && [ "$NOMBRE" = "$(cat "$APP/.release_fallida" 2>/dev/null)" ]; then
  estado "ERROR: la version $NOMBRE fallo y se mantiene $ACTUAL; se espera una version corregida"
  exit 0
fi

# --- Instalar la version nueva ---------------------------------------------------
if [ "$NOMBRE" != "$ACTUAL" ] || [ -n "${ENV_NUEVO:-}" ]; then
  log "=== Instalando $NOMBRE (antes: ${ACTUAL:-ninguna}) con PHP $PHP_CLI_VERSION ==="
  REL="$APP/releases/$NOMBRE"

  if [ "$NOMBRE" != "$ACTUAL" ]; then
    TMP="$APP/paquete.tmp.tar.gz"
    rm -f "$TMP"
    github -fsSL --max-time 600 -H "Accept: application/octet-stream" \
      "$API/releases/assets/$ACTIVO_ID" -o "$TMP" || fallo "No se pudo descargar el paquete"
    [ "sha256:$(sha256sum "$TMP" | cut -d' ' -f1)" = "$DIGESTO" ] || { rm -f "$TMP"; fallo "El paquete descargado no coincide con su huella (sha256)"; }
    if [ "$AMB" = "prod" ] && ! awk -v t="$ETIQUETA" '$1 == t { e = 1 } END { exit !e }' "$HUELLAS" 2>/dev/null; then
      echo "$ETIQUETA $DIGESTO" >> "$HUELLAS"
    fi
    rm -rf "$REL" && mkdir -p "$REL"
    tar -xzf "$TMP" -C "$REL" || fallo "No se pudo descomprimir el paquete"
    rm -f "$TMP"
    log "Paquete descargado y verificado: $(head -2 "$REL/VERSION" 2>/dev/null | tr '\n' ' ')"
  fi

  # Piezas compartidas entre versiones: configuracion, archivos subidos, sesiones y bitacoras
  rm -rf "$REL/storage"
  ln -sfn "$APP/shared/storage" "$REL/storage"
  ln -sfn "$APP/shared/.env" "$REL/.env"
  echo "$PUB" > "$REL/.public_path"
  mkdir -p "$REL/bootstrap/cache"
  # Cache de arranque siempre limpia: se regenera abajo con la configuracion de este servidor
  rm -f "$REL"/bootstrap/cache/*.php

  cd "$REL" || fallo "No existe $REL"
  "${P[@]}" artisan package:discover >> "$LOG" 2>&1 || fallo "Laravel no arranca con esta version (package:discover)"

  # Modo mantenimiento mientras se actualiza la base (lo comparten ambas versiones)
  [ -n "$ACTUAL" ] && "${P[@]}" artisan down --retry=30 >> "$LOG" 2>&1

  # Respaldo de la base antes de tocarla (si no hay comando aun, se sigue: versiones viejas)
  if [ -n "$ACTUAL" ] && "${P[@]}" artisan list --raw 2>/dev/null | grep -q '^plataforma:respaldar'; then
    "${P[@]}" artisan plataforma:respaldar --motivo=antes-de-actualizar >> "$LOG" 2>&1 \
      || log "ADVERTENCIA: no se pudo respaldar antes de actualizar (se continua)"
  fi

  if ! "${P[@]}" artisan migrate --force >> "$LOG" 2>&1; then
    "${P[@]}" artisan up >> "$LOG" 2>&1
    echo "$NOMBRE" > "$APP/.release_fallida"
    fallo "Fallo la actualizacion de la base (migrate); se queda la version anterior"
  fi
  "${P[@]}" artisan db:seed --force >> "$LOG" 2>&1 || log "Aviso: db:seed reporto un problema"
  "${P[@]}" artisan config:cache >> "$LOG" 2>&1
  "${P[@]}" artisan route:cache >> "$LOG" 2>&1
  "${P[@]}" artisan view:cache >> "$LOG" 2>&1

  # Archivos publicos al subdominio + index.php que apunta a la version activa
  publicar "$REL"

  # Cambio instantaneo a la version nueva
  ln -sfn "releases/$NOMBRE" "$APP/actual.nuevo" && mv -T "$APP/actual.nuevo" "$APP/actual"
  echo "$NOMBRE" > "$APP/.release_actual"
  "${P[@]}" artisan up >> "$LOG" 2>&1

  # Comprobar que el sitio responde; si no, regresar a la version anterior
  sleep 2
  CODIGO="$(responde)"
  if [ "$CODIGO" != "200" ]; then
    if [ -n "$ACTUAL" ] && [ "$ACTUAL" != "$NOMBRE" ] && [ -d "$APP/releases/$ACTUAL" ]; then
      echo "$NOMBRE" > "$APP/.release_fallida"
      ln -sfn "releases/$ACTUAL" "$APP/actual.nuevo" && mv -T "$APP/actual.nuevo" "$APP/actual"
      echo "$ACTUAL" > "$APP/.release_actual"
      # Seguridad/continuidad: tambien regresan .htaccess, css y js de la version anterior
      publicar "$APP/releases/$ACTUAL"
      rm -rf "$REL"
      fallo "El sitio respondio $CODIGO con $NOMBRE; se regreso a $ACTUAL"
    fi
    # Sin version anterior (primera instalacion): queda instalada y se vuelve a
    # comprobar en cada revision (p. ej. mientras se emite el certificado SSL)
    fallo "El sitio respondio $CODIGO con $NOMBRE; se volvera a comprobar en la siguiente revision"
  fi

  # Conservar solo las 3 versiones mas recientes (para poder regresar)
  cd "$APP/releases" && ls -1t | grep -vx "$NOMBRE" | tail -n +3 | while read -r viejo; do rm -rf "$APP/releases/$viejo"; done

  rm -f "$APP/.release_fallida"
  log "Instalada $NOMBRE; el sitio responde 200"
  estado "OK: instalada $NOMBRE"

  # El propio script se actualiza con la copia que trae el paquete
  if [ -f "$REL/despliegue/desplegar.sh" ] && ! cmp -s "$REL/despliegue/desplegar.sh" "$HOME/desplegar.sh"; then
    cp "$REL/despliegue/desplegar.sh" "$HOME/desplegar.sh.nuevo" && mv "$HOME/desplegar.sh.nuevo" "$HOME/desplegar.sh"
    log "desplegar.sh se actualizo con la version del paquete"
  fi
else
  # Sin version nueva: se revisa que el sitio siga respondiendo
  permisos_publicos
  CODIGO="$(responde)"
  if [ "$CODIGO" = "200" ]; then
    estado "OK: sin cambios"
  else
    log "ADVERTENCIA: el sitio responde $CODIGO"
    estado "ADVERTENCIA: el sitio responde $CODIGO (si es 000, revisa el certificado SSL; si es 403/500, avisame)"
  fi
fi

# App de Android de la version activa (tambien se pone al dia si una corrida anterior
# no alcanzo a copiarla). Va despues de comprobar que el sitio responde.
[ -d "$APP/actual" ] && instalar_app_movil "$APP/actual"
[ -d "$APP/actual" ] && instalar_lector_nfc "$APP/actual"

# --- QA: limpieza unica de la base (solo QA, una vez por solicitud del dueño) ---
# El identificador de la solicitud vive en el codigo (LimpiarQa::SOLICITUD) y se
# pregunta con --solicitud; la marca $APP/.limpieza_qa_completada guarda el ultimo
# ya hecho (mismo patron que .demo_completado). El comando respalda primero
# (motivo antes-de-limpiar-qa) y, si el respaldo falla, no borra nada. Si falla
# se reintenta en las siguientes revisiones, maximo 3 veces por solicitud.
# Nunca corre en Produccion (el script lo limita a qa y el comando se niega).
if [ "$AMB" = "qa" ] && [ -d "$APP/actual" ]; then
  ID_LIMPIEZA="$(cd "$APP/actual" && "${P[@]}" artisan plataforma:limpiar-qa --solicitud 2>/dev/null | tail -1 | tr -cd '0-9A-Za-z._-')"
  INTENTOS_LIMPIEZA="$(awk -v i="$ID_LIMPIEZA" '$1 == i { print $2 }' "$APP/.limpieza_qa_intentos" 2>/dev/null | tail -1)"
  if [ -n "$ID_LIMPIEZA" ] && [ "$ID_LIMPIEZA" != "$(cat "$APP/.limpieza_qa_completada" 2>/dev/null)" ] \
     && [ "${INTENTOS_LIMPIEZA:-0}" -lt 3 ]; then
    log "Limpieza de la base de QA (solicitud $ID_LIMPIEZA), intento $(( ${INTENTOS_LIMPIEZA:-0} + 1 ))"
    SALIDA_LIMPIEZA="$(cd "$APP/actual" && "${P[@]}" artisan plataforma:limpiar-qa --confirmar 2>&1)"; RC_LIMPIEZA=$?
    printf '%s\n' "$SALIDA_LIMPIEZA" >> "$LOG"
    if [ $RC_LIMPIEZA -eq 0 ]; then
      echo "$ID_LIMPIEZA" > "$APP/.limpieza_qa_completada"
      rm -f "$APP/.limpieza_qa_intentos"
      # Queda a la vista en despliegue_qa_estado.txt en cada revision (no solo en esta)
      echo "$(ahora) · solicitud $ID_LIMPIEZA · $(printf '%s\n' "$SALIDA_LIMPIEZA" | grep 'Base de QA limpiada' | tail -1 | cut -c1-300)" > "$APP/.limpieza_qa_resumen"
      RESUMEN_LIMPIEZA="$(printf '%s\n' "$SALIDA_LIMPIEZA" | grep 'Base de QA limpiada' | tail -1 | cut -c1-300)"
      log "Base de QA limpiada (solicitud $ID_LIMPIEZA)"
      estado "OK: $(cat "$APP/.release_actual") · ${RESUMEN_LIMPIEZA:-Base de QA limpiada} (solicitud $ID_LIMPIEZA)"
    else
      echo "$ID_LIMPIEZA $(( ${INTENTOS_LIMPIEZA:-0} + 1 ))" > "$APP/.limpieza_qa_intentos"
      log "ERROR: no se pudo limpiar la base de QA (solicitud $ID_LIMPIEZA)"
      estado "ERROR: no se pudo limpiar la base de QA (intento $(( ${INTENTOS_LIMPIEZA:-0} + 1 )) de 3; no se borro nada si fallo el respaldo): $(printf '%s\n' "$SALIDA_LIMPIEZA" | grep -v '^\s*$' | tail -1 | cut -c1-200)"
    fi
  fi
fi

# --- QA: datos demo, solo con el interruptor encendido --------------------------
# Desde la limpieza de la base de QA (2026-11-02), QA ya NO siembra los datos demo
# en cada version. Se encienden creando el archivo $APP/shared/demo_encendido
# (vacio, desde el Administrador de archivos) y se apagan borrandolo.
# Con el interruptor encendido se completan una vez por version, como antes:
# lo que ya existe no se toca y, si no hay contraseña guardada, las cuentas
# nuevas reciben la de admin.demo.
DEMO_ENCENDIDO="$APP/shared/demo_encendido"
if [ "$AMB" = "qa" ] && [ -d "$APP/actual" ] && [ -f "$DEMO_ENCENDIDO" ] \
   && [ "$(cat "$APP/.release_actual" 2>/dev/null)" != "$(cat "$APP/.demo_completado" 2>/dev/null)" ]; then
  PLATAFORMA_CONTRASENA="$(grep -E '^CONTRASENA=' "$PRIVADO/qa_inicial" 2>/dev/null | cut -d= -f2-)"
  export PLATAFORMA_CONTRASENA
  [ -n "$PLATAFORMA_CONTRASENA" ] || unset PLATAFORMA_CONTRASENA
  SALIDA_DEMO="$(cd "$APP/actual" && "${P[@]}" artisan plataforma:demo 2>&1)"; RC_DEMO=$?
  printf '%s\n' "$SALIDA_DEMO" >> "$LOG"
  if [ $RC_DEMO -eq 0 ]; then
    cat "$APP/.release_actual" > "$APP/.demo_completado"
    log "Datos demo completados para $(cat "$APP/.release_actual")"
    NUEVOS="$(printf '%s\n' "$SALIDA_DEMO" | grep -o 'Usuario demo creado: [a-z0-9.]*' | sed 's/Usuario demo creado: //' | tr '\n' ' ')"
    SIN="$(printf '%s\n' "$SALIDA_DEMO" | grep 'Partes del demo sin completar' | head -1)"
    estado "OK: $(cat "$APP/.release_actual") · datos demo al dia${NUEVOS:+ · usuarios nuevos: $NUEVOS}${SIN:+ · $SIN}"
  else
    log "ADVERTENCIA: no se pudieron completar los datos demo"
    estado "ADVERTENCIA: no se pudieron completar los datos demo: $(printf '%s\n' "$SALIDA_DEMO" | grep -v '^\s*$' | tail -1 | cut -c1-200)"
  fi
  unset PLATAFORMA_CONTRASENA
fi

# --- Respaldo diario de la base (uno por dia, despues de las 3:00) ---------------
if [ -d "$APP/actual" ] && (cd "$APP/actual" && "${P[@]}" artisan list --raw 2>/dev/null | grep -q '^plataforma:respaldar'); then
  (cd "$APP/actual" && "${P[@]}" artisan plataforma:respaldar --si-toca >> "$LOG" 2>&1) \
    || estado "ADVERTENCIA: no se pudo hacer el respaldo diario (revisa despliegue.log)"
fi

# --- Pases de salida: recordatorio diario de vencidos (despues de las 8:00 de cada sede) ---
if [ -d "$APP/actual" ] && (cd "$APP/actual" && "${P[@]}" artisan list --raw 2>/dev/null | grep -q '^plataforma:pases-vencidos'); then
  (cd "$APP/actual" && "${P[@]}" artisan plataforma:pases-vencidos --si-toca >> "$LOG" 2>&1) \
    || estado "ADVERTENCIA: no se pudieron enviar los recordatorios de pases vencidos (revisa despliegue.log)"
fi
# --- Fin Pases de salida ---
# --- Procedimientos: recordatorio de acuses «Leí y entendí» pendientes (después de las 8:00, máximo uno cada 3 días por persona) ---
if [ -d "$APP/actual" ] && (cd "$APP/actual" && "${P[@]}" artisan list --raw 2>/dev/null | grep -q '^plataforma:procedimientos-pendientes'); then
  (cd "$APP/actual" && "${P[@]}" artisan plataforma:procedimientos-pendientes --si-toca >> "$LOG" 2>&1) \
    || estado "ADVERTENCIA: no se pudieron enviar los recordatorios de procedimientos (revisa despliegue.log)"
fi
# --- Fin Procedimientos ---
# --- Autorizaciones de caseta que tardan: recordatorio y escalamiento (minutos por empresa en Recepción → Ajustes) ---
if [ -d "$APP/actual" ] && (cd "$APP/actual" && "${P[@]}" artisan list --raw 2>/dev/null | grep -q '^plataforma:escalar-autorizaciones'); then
  (cd "$APP/actual" && "${P[@]}" artisan plataforma:escalar-autorizaciones --si-toca >> "$LOG" 2>&1) \
    || estado "ADVERTENCIA: no se pudieron escalar las autorizaciones que tardan (revisa despliegue.log)"
fi
# --- Fin Autorizaciones ---
# --- Reloj y suplente (C-22): recordatorio y paso al suplente de todo lo que espera (en proceso; la campana también lo corre) ---
if [ -d "$APP/actual" ] && (cd "$APP/actual" && "${P[@]}" artisan list --raw 2>/dev/null | grep -q '^plataforma:relojes'); then
  (cd "$APP/actual" && "${P[@]}" artisan plataforma:relojes --si-toca >> "$LOG" 2>&1) \
    || estado "ADVERTENCIA: no se pudo correr «Reloj y suplente» (revisa despliegue.log)"
fi
# --- Fin Reloj y suplente ---
# --- Candidatos: plazos con recordatorio único, «no se presentó» propuesto y caducidad (archivar y borrar; plazos por empresa en Candidatos → Documentos y plazos) ---
if [ -d "$APP/actual" ] && (cd "$APP/actual" && "${P[@]}" artisan list --raw 2>/dev/null | grep -q '^plataforma:candidatos-pendientes'); then
  (cd "$APP/actual" && "${P[@]}" artisan plataforma:candidatos-pendientes --si-toca >> "$LOG" 2>&1) \
    || estado "ADVERTENCIA: no se pudieron revisar los plazos y la caducidad de candidatos (revisa despliegue.log)"
fi
# --- Fin Candidatos ---
# --- Mejoras Incidentes: «Pendiente de turno» avisa al turno que lo recibe y al jefe si nadie lo atendió ---
if [ -d "$APP/actual" ] && (cd "$APP/actual" && "${P[@]}" artisan list --raw 2>/dev/null | grep -q '^plataforma:novedades-pendientes'); then
  (cd "$APP/actual" && "${P[@]}" artisan plataforma:novedades-pendientes --si-toca >> "$LOG" 2>&1) \
    || estado "ADVERTENCIA: no se pudieron revisar los tickets pendientes de turno (revisa despliegue.log)"
fi
# --- Pases de salida: firmas que tardan (horas por empresa en el Circuito; apagado por omisión) ---
if [ -d "$APP/actual" ] && (cd "$APP/actual" && "${P[@]}" artisan list --raw 2>/dev/null | grep -q '^plataforma:escalar-pases'); then
  (cd "$APP/actual" && "${P[@]}" artisan plataforma:escalar-pases --si-toca >> "$LOG" 2>&1) \
    || estado "ADVERTENCIA: no se pudieron recordar las firmas de pases que tardan (revisa despliegue.log)"
fi
# --- Fin Mejoras Incidentes ---
# --- Mejoras activos: llaves fuera de tiempo y equipos de turno sin regresar (horas por empresa en Configuración → Caseta y activos; ADR-0014) ---
if [ -d "$APP/actual" ] && (cd "$APP/actual" && "${P[@]}" artisan list --raw 2>/dev/null | grep -q '^plataforma:activos-pendientes'); then
  (cd "$APP/actual" && "${P[@]}" artisan plataforma:activos-pendientes --si-toca >> "$LOG" 2>&1) \
    || estado "ADVERTENCIA: no se pudieron revisar las llaves y los equipos de turno pendientes (revisa despliegue.log)"
fi
# --- Fin Mejoras activos ---
# --- Suscripciones: estado por fechas y avisos (antes de vencer, al vencer, mitad de la gracia, solo consulta), una vez al día después de las 8:00 ---
if [ -d "$APP/actual" ] && (cd "$APP/actual" && "${P[@]}" artisan list --raw 2>/dev/null | grep -q '^plataforma:suscripciones'); then
  (cd "$APP/actual" && "${P[@]}" artisan plataforma:suscripciones --si-toca >> "$LOG" 2>&1) \
    || estado "ADVERTENCIA: no se pudieron revisar las suscripciones (revisa despliegue.log)"
fi
# --- Fin Suscripciones ---
# --- Respaldos y traslado: termina los paquetes que quedaron a medias y, si está encendido, el paquete semanal (base + archivos) ---
if [ -d "$APP/actual" ] && (cd "$APP/actual" && "${P[@]}" artisan list --raw 2>/dev/null | grep -q '^plataforma:traslado'); then
  (cd "$APP/actual" && "${P[@]}" artisan plataforma:traslado --si-toca >> "$LOG" 2>&1) \
    || estado "ADVERTENCIA: no se pudieron avanzar los paquetes de traslado (revisa despliegue.log)"
fi
# --- Fin Respaldos y traslado ---
# --- Privacidad: conservación de datos personales (solo empresas que la encendieron) y plazos de solicitudes ARCO, una vez al día después de las 2:00 ---
if [ -d "$APP/actual" ] && (cd "$APP/actual" && "${P[@]}" artisan list --raw 2>/dev/null | grep -q '^plataforma:privacidad'); then
  (cd "$APP/actual" && "${P[@]}" artisan plataforma:privacidad --si-toca >> "$LOG" 2>&1) \
    || estado "ADVERTENCIA: no se pudo revisar la conservación de datos y las solicitudes ARCO (revisa despliegue.log)"
fi
# --- Fin Privacidad ---
# --- Reservas de áreas: aprobaciones que tardan (recordatorio y aviso al responsable general; horas por empresa en Configuración → Reservas de áreas) ---
if [ -d "$APP/actual" ] && (cd "$APP/actual" && "${P[@]}" artisan list --raw 2>/dev/null | grep -q '^plataforma:reservas-pendientes'); then
  (cd "$APP/actual" && "${P[@]}" artisan plataforma:reservas-pendientes --si-toca >> "$LOG" 2>&1) \
    || estado "ADVERTENCIA: no se pudieron recordar las aprobaciones de reservas que tardan (revisa despliegue.log)"
fi
# --- Fin Reservas de áreas ---
# --- Mantenimiento de la base: coherencia de los datos que se guardan dos veces (resumen de rutas, etapa del candidato, empresa de los pasajeros), una vez al día después de las 4:00 (después del respaldo); corrige desde la fuente y lo anota en la auditoría ---
if [ -d "$APP/actual" ] && (cd "$APP/actual" && "${P[@]}" artisan list --raw 2>/dev/null | grep -q '^plataforma:revisar-coherencia'); then
  (cd "$APP/actual" && "${P[@]}" artisan plataforma:revisar-coherencia --si-toca --reparar >> "$LOG" 2>&1) \
    || estado "ADVERTENCIA: no se pudo revisar la coherencia de la base (revisa despliegue.log)"
fi
# --- Fin Mantenimiento de la base ---

# --- Super Administrador inicial (una vez): qa_inicial.txt en QA, prod_inicial.txt en Produccion ---
# En Produccion solo se crea el Super Administrador; nunca la empresa demo.
# Subir el archivo otra vez con la misma CORREO restablece su contrasena (recuperacion sin terminal).
INICIAL_TXT="$HOME/${AMB}_inicial.txt"
if [ -f "$INICIAL_TXT" ] && grep -Eq "EscribeAqui|tu-correo@" "$INICIAL_TXT"; then
  estado "ERROR: ${AMB}_inicial.txt todavia tiene los datos de ejemplo; escribe tu correo y una contrasena nueva"
elif [ -f "$INICIAL_TXT" ] && [ -d "$APP/actual" ]; then
  INICIAL="$PRIVADO/${AMB}_inicial"
  guardar_privado "${AMB}_inicial.txt" "$INICIAL"
  CORREO="$(grep -E '^CORREO=' "$INICIAL" | cut -d= -f2- | tr -d ' ')"
  NOMBRE_SA="$(grep -E '^NOMBRE=' "$INICIAL" | cut -d= -f2-)"
  USUARIO_SA="$(grep -E '^USUARIO=' "$INICIAL" | cut -d= -f2- | tr -d ' ')"
  PLATAFORMA_CONTRASENA="$(grep -E '^CONTRASENA=' "$INICIAL" | cut -d= -f2-)"
  export PLATAFORMA_CONTRASENA
  cd "$APP/actual" || fallo "No hay version instalada para crear usuarios"
  if [ -n "$CORREO" ] && [ -n "$PLATAFORMA_CONTRASENA" ] \
     && "${P[@]}" artisan plataforma:superadmin --nombre="${NOMBRE_SA:-Super Administrador}" --usuario="${USUARIO_SA}" -- "$CORREO" >> "$LOG" 2>&1 \
     && { [ "$AMB" != "qa" ] || [ ! -f "$DEMO_ENCENDIDO" ] || "${P[@]}" artisan plataforma:demo >> "$LOG" 2>&1; }; then
    # La empresa demo solo en QA y con el interruptor encendido ($APP/shared/demo_encendido)
    if [ "$AMB" = "qa" ] && [ -f "$DEMO_ENCENDIDO" ]; then
      log "Usuarios de prueba creados (Super Administrador y empresa demo)"
      estado "OK: $(cat "$APP/.release_actual") · usuarios de prueba creados (Super Administrador y empresa demo)"
    elif [ "$AMB" = "qa" ]; then
      log "Super Administrador creado (datos demo apagados)"
      estado "OK: $(cat "$APP/.release_actual") · Super Administrador creado (datos demo apagados)"
    else
      log "Super Administrador de Produccion creado o actualizado"
      estado "OK: $(cat "$APP/.release_actual") · Super Administrador creado o actualizado"
    fi
  else
    log "ERROR: no se pudo crear el Super Administrador (revisa CORREO y CONTRASENA en ${AMB}_inicial.txt)"
    estado "ERROR: no se pudo crear el Super Administrador"
  fi
  unset PLATAFORMA_CONTRASENA
  rm -f "$INICIAL"
fi

exit 0
