#!/usr/bin/env bash
# =====================================================================
#  Pruebas automáticas del API — Agenda de Contactos
#  Uso:   bash pruebas_api.sh [URL_DEL_API]
#  Ej.:   bash pruebas_api.sh http://localhost:8080/api
#         bash pruebas_api.sh https://api-equipo2.alwaysdata.net/api (otro equipo)
#  Requiere: curl y (opcional) jq. Ejecutar desde la carpeta pruebas/.
# =====================================================================

API="${1:-http://localhost:8080/api}"
API="${API%/}"
DIR="$(cd "$(dirname "$0")" && pwd)"
FOTO="$DIR/foto_prueba.jpg"
FOTO2="$DIR/foto_prueba2.png"
SUF="$(date +%s)$RANDOM"
U1="prueba_a_$SUF"; U2="prueba_b_$SUF"; PASS="secreto123"
OK=0; FAIL=0

verde() { printf "\033[32m✔ %s\033[0m\n" "$1"; OK=$((OK+1)); }
rojo()  { printf "\033[31m✘ %s\033[0m\n   → %s\n" "$1" "$2"; FAIL=$((FAIL+1)); }

# req METODO RUTA [args curl...]  → deja el código en $CODE y el cuerpo en $BODY
req() {
  local m="$1" r="$2"; shift 2
  local out; out="$(curl -s -w $'\n%{http_code}' -X "$m" "$API/$r" "$@")"
  CODE="${out##*$'\n'}"; BODY="${out%$'\n'*}"
}
campo() { # extrae un campo simple del JSON (sin depender de jq)
  if command -v jq >/dev/null; then echo "$BODY" | jq -r "if $1 == null then \"\" else $1 end"
  else php -r '$d=json_decode(stream_get_contents(STDIN),true);$p=array_filter(explode(".",ltrim($argv[1],".")),"strlen");foreach($p as $k){if(!is_array($d)||!array_key_exists($k,$d)){$d=null;break;}$d=$d[$k];}if(is_bool($d))$d=$d?"true":"false";if(is_scalar($d))echo $d;' "$1" <<<"$BODY"; fi
}
espera() { # espera NOMBRE CODIGO_ESPERADO SUCCESS_ESPERADO
  local s; s="$(campo .success)"
  if [[ "$CODE" == "$2" && "$s" == "$3" ]]; then verde "$1 ($CODE)"; else rojo "$1" "HTTP $CODE · $BODY"; fi
}

echo "API: $API"
echo "────────────────────────────────────────────"

# ─── Registro ───────────────────────────────────────────────────────
req POST auth/registrar.php -F "nombre_de_usuario=$U1" -F "password=$PASS" -F "foto=@$FOTO;type=image/jpeg"
espera "Registro con foto" 201 true
req POST auth/registrar.php -F "nombre_de_usuario=$U2" -F "password=$PASS"
espera "Registro sin foto" 201 true
req POST auth/registrar.php -F "nombre_de_usuario=$U1" -F "password=$PASS"
espera "Registro duplicado rechazado" 409 false
req POST auth/registrar.php -F "nombre_de_usuario=ab" -F "password=1"
espera "Registro con datos inválidos rechazado" 400 false

# ─── Login ──────────────────────────────────────────────────────────
req POST auth/login.php -H 'Content-Type: application/json' -d "{\"nombre_de_usuario\":\"$U1\",\"password\":\"mala\"}"
espera "Login con contraseña incorrecta" 401 false
req POST auth/login.php -H 'Content-Type: application/json' -d "{\"nombre_de_usuario\":\"$U1\",\"password\":\"$PASS\"}"
espera "Login correcto (JSON)" 200 true
T1="$(campo .token)"
[[ ${#T1} -eq 64 ]] && verde "Token propietario de 64 hex (no JWT)" || rojo "Formato del token" "$T1"
[[ -n "$(campo .usuario.id)" && "$(campo .usuario.nombre_de_usuario)" == "$U1" ]] && verde "Login devuelve usuario.id y usuario.nombre_de_usuario" || rojo "Estructura de usuario" "$BODY"
[[ "$(campo .usuario.foto)" == http* ]] && verde "Login devuelve URL absoluta de la foto" || rojo "URL de foto" "$(campo .usuario.foto)"
req POST auth/login.php -H 'Content-Type: application/json' -d "{\"nombre_de_usuario\":\"$U2\",\"password\":\"$PASS\"}"
T2="$(campo .token)"

# ─── Autenticación ──────────────────────────────────────────────────
req GET auth/perfil.php
espera "Perfil sin token rechazado" 401 false
req GET auth/perfil.php -H "Authorization: Bearer $(printf 'f%.0s' {1..64})"
espera "Perfil con token falso rechazado" 401 false
req GET auth/perfil.php -H "Authorization: Bearer $T1"
espera "Perfil con token válido" 200 true
[[ -n "$(campo .usuario.fecha_registro)" ]] && verde "Perfil incluye fecha_registro" || rojo "fecha_registro" "$BODY"

req POST auth/editar.php -H "Authorization: Bearer $T1" -F "nombre_de_usuario=${U1}x" -F "foto=@$FOTO2;type=image/png"
espera "Editar perfil (nombre + foto)" 200 true
[[ "$(campo .usuario.nombre_de_usuario)" == "${U1}x" ]] && verde "Nombre de usuario actualizado" || rojo "Editar nombre" "$BODY"
req POST auth/editar.php -H "Authorization: Bearer $T1" -F "nombre_de_usuario=$U2"
espera "Editar con nombre ya usado rechazado" 409 false

# ─── CRUD de contactos ──────────────────────────────────────────────
req POST contactos/crear.php -H "Authorization: Bearer $T1" -F "nombre=Ana" -F "telefono=9611234567"
espera "Crear contacto sin foto rechazado (foto obligatoria)" 400 false
req POST contactos/crear.php -H "Authorization: Bearer $T1" -F "nombre=Ana" -F "telefono=abc" -F "foto=@$FOTO;type=image/jpeg"
espera "Crear contacto con teléfono inválido rechazado" 400 false
req POST contactos/crear.php -H "Authorization: Bearer $T1" \
    -F "nombre=Ana" -F "apellido=López" -F "telefono=961 123 4567" -F "email=ana@correo.com" \
    -F "direccion=Av. Central 123" -F "notas=Compañera de clase" -F "foto=@$FOTO;type=image/jpeg"
espera "Crear contacto completo" 201 true
C1="$(campo .contacto.id)"
FOTO_C1="$(campo .contacto.foto)"

req GET contactos/listar.php -H "Authorization: Bearer $T1"
espera "Listar contactos" 200 true
[[ "$(campo .total)" == "1" ]] && verde "El listado contiene sólo el contacto del usuario" || rojo "Total" "$BODY"
[[ -n "$(campo .data.0.id)" ]] && verde "Listar incluye arreglo data[]" || rojo "Estructura data[]" "$BODY"

req GET "contactos/detalle.php?id=$C1" -H "Authorization: Bearer $T1"
espera "Detalle de contacto propio" 200 true
[[ "$(campo .contacto.apellido)" == "López" ]] && verde "UTF-8 correcto (López)" || rojo "UTF-8" "$BODY"

req POST contactos/actualizar.php -H "Authorization: Bearer $T1" -F "id=$C1" -F "nombre=Ana María" -F "telefono=9610000000" -F "email="
espera "Actualizar sin foto nueva" 200 true
[[ "$(campo .contacto.foto)" == "$FOTO_C1" ]] && verde "Se conserva la foto existente" || rojo "Conservar foto" "$BODY"
[[ -z "$(campo .contacto.email)" ]] && verde "Email vacío se guarda como null" || rojo "Email null" "$BODY"

req POST contactos/actualizar.php -H "Authorization: Bearer $T1" -F "id=$C1" -F "nombre=Ana María" -F "telefono=9610000000" -F "foto=@$FOTO2;type=image/png"
espera "Actualizar con foto nueva" 200 true
[[ "$(campo .contacto.foto)" != "$FOTO_C1" ]] && verde "La foto se reemplazó" || rojo "Reemplazo de foto" "$BODY"
FOTO_URL="$(campo .contacto.foto)"
IMG_CODE="$(curl -s -o /dev/null -w '%{http_code}' "$FOTO_URL")"
[[ "$IMG_CODE" == "200" ]] && verde "La imagen es accesible por URL" || rojo "Imagen accesible" "HTTP $IMG_CODE $FOTO_URL"

# ─── Seguridad: acceso a contactos ajenos ───────────────────────────
req GET "contactos/detalle.php?id=$C1" -H "Authorization: Bearer $T2"
espera "Otro usuario NO puede ver el contacto" 404 false
req POST contactos/actualizar.php -H "Authorization: Bearer $T2" -F "id=$C1" -F "nombre=Hack" -F "telefono=0000000"
espera "Otro usuario NO puede editar el contacto" 404 false
req POST contactos/eliminar.php -H "Authorization: Bearer $T2" -H 'Content-Type: application/json' -d "{\"id\":$C1}"
espera "Otro usuario NO puede eliminar el contacto" 404 false
req GET contactos/listar.php -H "Authorization: Bearer $T2"
[[ "$(campo .total)" == "0" ]] && verde "El listado del otro usuario está vacío" || rojo "Aislamiento" "$BODY"

# ─── Seguridad: subida de archivos ──────────────────────────────────
TMP_PHP="$(mktemp --suffix=.jpg)"; echo '<?php echo "hack"; ?>' > "$TMP_PHP"
req POST contactos/crear.php -H "Authorization: Bearer $T1" -F "nombre=X" -F "telefono=9611111111" -F "foto=@$TMP_PHP;type=image/jpeg;filename=shell.php.jpg"
espera "Archivo PHP disfrazado de JPG rechazado" 415 false
rm -f "$TMP_PHP"

# ─── Eliminar ───────────────────────────────────────────────────────
req POST contactos/eliminar.php -H "Authorization: Bearer $T1" -H 'Content-Type: application/json' -d "{\"id\":$C1}"
espera "Eliminar contacto propio (JSON)" 200 true
req GET "contactos/detalle.php?id=$C1" -H "Authorization: Bearer $T1"
espera "El contacto eliminado ya no existe" 404 false

# ─── Método y CORS ──────────────────────────────────────────────────
req GET auth/login.php
espera "Método incorrecto rechazado" 405 false
PRE="$(curl -s -i -X OPTIONS "$API/contactos/crear.php" -H 'Origin: https://equipo-x.github.io' -H 'Access-Control-Request-Method: POST' -H 'Access-Control-Request-Headers: authorization')"
if grep -qi "access-control-allow-origin: https://equipo-x.github.io" <<<"$PRE" && grep -qi "authorization" <<<"$PRE"; then
  verde "Preflight CORS desde GitHub Pages permitido"
else rojo "Preflight CORS" "$(head -15 <<<"$PRE")"; fi

# ─── Logout ─────────────────────────────────────────────────────────
req POST auth/logout.php -H "Authorization: Bearer $T1"
espera "Logout" 200 true
req GET auth/perfil.php -H "Authorization: Bearer $T1"
espera "Token invalidado tras logout" 401 false

echo "────────────────────────────────────────────"
echo "Correctas: $OK   Fallidas: $FAIL"
[[ $FAIL -eq 0 ]]
