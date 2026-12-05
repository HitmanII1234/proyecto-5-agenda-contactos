# Agenda de Contactos — Back-End (API PHP)

API REST en **PHP 7.4+ / 8.x** con **PDO** y **MySQL/MariaDB**. Responde siempre JSON con `success` y
`message`. Autenticación con **token propietario** guardado en la base de datos (no JWT, no sesiones PHP).

## Estructura

```
backend/
├── api/
│   ├── auth/         login.php · registrar.php · perfil.php · editar.php · logout.php
│   ├── contactos/    listar.php · detalle.php · crear.php · actualizar.php · eliminar.php
│   ├── config/       database.php · cors.php · auth.php · helpers.php · .htaccess (bloquea acceso directo)
│   ├── uploads/      usuarios/ · contactos/ · .htaccess (sólo imágenes, PHP desactivado)
│   └── .htaccess     reenvía el header Authorization a PHP
├── pruebas/          pruebas_api.sh · imágenes de prueba
├── database.sql
└── README.md
```

`helpers.php` reúne lo que comparten todos los endpoints (respuestas JSON, validaciones, subida de
imágenes y formato de salida) para no repetir código.

---

## 1. Requisitos del hosting

- PHP 7.4 o superior (recomendado 8.x) con extensiones `pdo_mysql`, `fileinfo` y `mbstring` (habituales).
- MySQL 5.7+ o MariaDB 10.2+.
- Apache con `.htaccess` habilitado (AlwaysData, AwardSpace, cPanel) o contenedor PHP (Railway, Render).
- Hosting **sin** bloqueo anti-bot JS (no usar InfinityFree ni entornos `localhost`/túneles `ngrok` para la entrega).
- HTTPS (GitHub Pages es HTTPS y el navegador bloquea llamadas a un API `http://`).
- Subida de archivos habilitada (`file_uploads = On`, `upload_max_filesize` ≥ 2M).

## 2. Crear la base de datos e importar `database.sql`

**Local (XAMPP/Laragon/MariaDB):**

```bash
mysql -u root -p < database.sql
```

o en phpMyAdmin → *Importar* → `database.sql`. Crea la base `agenda_contactos`, las tablas
`usuarios` y `contactos` (utf8mb4, clave foránea con `ON DELETE CASCADE`, índices) y un usuario de prueba:

> Usuario **admin** · Contraseña **123456** (bórralo en producción si no lo usas).

**Hosting remoto (AlwaysData / AwardSpace / cPanel):** normalmente no se permite `CREATE DATABASE` desde SQL.
1. Crea la base desde el panel (*Databases → MySQL*). Anota host, nombre, usuario y contraseña.
2. Abre phpMyAdmin (o conéctate por cliente MySQL), selecciona esa base.
3. En `database.sql` **borra o comenta** las dos líneas marcadas con `[LOCAL]`
   (`CREATE DATABASE…` y `USE…`) e impórtalo.

## 3. Configurar credenciales

Edita `api/config/database.php` (o define las variables de entorno `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`):

```php
define('DB_HOST', getenv('DB_HOST') ?: 'mysql-tuusuario.alwaysdata.net');
define('DB_PORT', getenv('DB_PORT') ?: '3306');
define('DB_NAME', getenv('DB_NAME') ?: 'tuusuario_agenda');
define('DB_USER', getenv('DB_USER') ?: 'tuusuario');
define('DB_PASS', getenv('DB_PASS') ?: 'tu_contraseña');
```

Si falla la conexión, el cliente sólo recibe `"Error de conexión con la base de datos"`; el detalle
va al log del servidor (nunca se exponen credenciales).

Otros ajustes en `api/config/helpers.php`:

| Constante | Valor | Uso |
|---|---|---|
| `TOKEN_HORAS_VALIDEZ` | `24` | Horas de vida del token tras el login |
| `MAX_IMAGEN_BYTES` | 2 MB | Tamaño máximo por foto |
| `FOTO_CONTACTO_OBLIGATORIA` | `true` | El contrato exige foto al crear contacto |
| `API_PUBLIC_URL` | `''` | Déjalo vacío (se detecta solo). Si las URLs de las fotos salen mal detrás de un proxy, pon `'https://api-equipo1.alwaysdata.net/api'` |

## 4. Subir al hosting

1. Sube la carpeta **`api/` completa** a `htdocs/` (o `public_html/`) con el administrador de
   archivos o FTP (FileZilla). Incluye los archivos `.htaccess` (son ocultos: activa "mostrar ocultos").
2. Verifica que `api/uploads/usuarios/` y `api/uploads/contactos/` tengan permiso de escritura (755).
3. La URL del API será: `https://hitman.alwaysdata.net/api` → esa es la que va en `config.json` del Front-End.
4. Prueba en el navegador `https://hitman.alwaysdata.net/api/auth/perfil.php`: debe responder
   `{"success":false,"message":"Token no proporcionado"}`.

## 5. Configurar CORS (GitHub Pages)

En `api/config/cors.php`:

```php
define('CORS_ORIGINS', [
    'http://localhost:5173',
    'http://localhost:4173',
    'https://hitmanii1234.github.io',   // ← tu GitHub Pages: esquema + dominio, sin ruta ni "/" final
]);
define('CORS_ALLOW_GITHUB_PAGES', true);
define('CORS_ALLOW_ALL', true);
```

- El origen es sólo `https://hitmanii1234.github.io`, **aunque** la app esté en `/proyecto-5-agenda-contactos/`.
- `CORS_ALLOW_GITHUB_PAGES = true` acepta cualquier `https://*.github.io`. Se deja activo porque el
  profesor conectará el Front-End de **otro equipo** a este API. Es seguro porque la autenticación va en
  el header `Authorization` y no en cookies. Si quieres restringirlo, ponlo en `false` y agrega a la
  lista los orígenes exactos de los equipos.
- `CORS_ALLOW_ALL` sólo para depurar.
- Se responden las solicitudes `OPTIONS` (preflight) con 204 y se permiten `Authorization` y `Content-Type`.

## 6. Seguridad implementada

- Contraseñas con `password_hash()` / `password_verify()`.
- Token `bin2hex(random_bytes(32))` con `token_expiracion`; un token expirado se borra y responde 401.
- Logout pone `token = NULL`.
- **Todas** las consultas de contactos usan `WHERE id = ? AND usuario_id = ?` con el usuario del token:
  un contacto ajeno responde 404 igual que uno inexistente.
- Sólo consultas preparadas (`ATTR_EMULATE_PREPARES = false`).
- Imágenes: tipo real con `finfo` + `getimagesize` (no se confía en la extensión), JPG/PNG/WEBP,
  máximo 2 MB, nombre aleatorio generado por el servidor, `uploads/.htaccess` desactiva PHP.
- Al reemplazar o eliminar se borra la imagen anterior del disco.

## 7. Probar los endpoints

### Script automático (40 pruebas)

```bash
cd pruebas
bash pruebas_api.sh http://localhost:8080/api       # local
bash pruebas_api.sh https://api-equipo2.alwaysdata.net/api     # API de otro equipo
```

### Servidor local rápido

```bash
cd backend
php -S localhost:8080        # el API queda en http://localhost:8080/api
```

### Ejemplos con curl

```bash
API=http://localhost:8080/api

# Registro (foto opcional)
curl -X POST $API/auth/registrar.php -F nombre_de_usuario=ana -F password=secreto123 -F foto=@foto.jpg

# Login
curl -X POST $API/auth/login.php -H "Content-Type: application/json" \
     -d '{"nombre_de_usuario":"ana","password":"secreto123"}'
TOKEN=pega_aqui_el_token

# Perfil y editar
curl $API/auth/perfil.php -H "Authorization: Bearer $TOKEN"
curl -X POST $API/auth/editar.php -H "Authorization: Bearer $TOKEN" -F foto=@nueva.png

# Contactos
curl -X POST $API/contactos/crear.php -H "Authorization: Bearer $TOKEN" \
     -F nombre=Carlos -F apellido=Ruiz -F telefono="961 555 0192" -F email=carlos@correo.com -F foto=@foto.jpg
curl $API/contactos/listar.php -H "Authorization: Bearer $TOKEN"
curl "$API/contactos/detalle.php?id=1" -H "Authorization: Bearer $TOKEN"
curl -X POST $API/contactos/actualizar.php -H "Authorization: Bearer $TOKEN" -F id=1 -F telefono="961 999 8888"
curl -X POST $API/contactos/eliminar.php -H "Authorization: Bearer $TOKEN" \
     -H "Content-Type: application/json" -d '{"id":1}'

# Logout
curl -X POST $API/auth/logout.php -H "Authorization: Bearer $TOKEN"
```

Respuesta de login:

```json
{
  "success": true,
  "message": "Inicio de sesión exitoso",
  "token": "9f2c…(64 hex)…",
  "token_expiracion": "2026-12-01 22:00:18",
  "usuario": { "id": 1, "nombre_de_usuario": "ana", "foto": "https://equipo1.free.nf/api/uploads/usuarios/3fa1….jpg", "fecha_registro": "2026-11-30 22:00:17" }
}
```

## 8. Errores comunes

| Síntoma | Causa y solución |
|---|---|
| Siempre `401 Token no proporcionado` aunque se envía | El servidor elimina `Authorization`. Sube `api/.htaccess` (está oculto). |
| `Error de conexión con la base de datos` | Credenciales o host mal en `database.php`. En hosting remoto el host **no** es `localhost`. |
| Error de CORS en la consola del navegador | Falta tu origen en `cors.php`, o la URL de `config.json` está mal y el servidor devuelve un 404 HTML sin headers. |
| `Mixed Content` | `config.json` usa `http://` y GitHub Pages es `https://`. Usa `https://` en el API. |
| "El servidor respondió con un formato inválido" | El hosting devolvió HTML en lugar de JSON (p. ej. bloqueo anti-bot JS como en InfinityFree, o un 404/error PHP). Prueba la URL del API en el navegador y usa un hosting permitido como AlwaysData, AwardSpace, Railway o Render. |
| `La imagen supera el tamaño máximo` | Reduce la foto (< 2 MB) o aumenta `upload_max_filesize` si el hosting lo permite. |
| `No se pudo guardar la imagen` | Faltan permisos de escritura en `api/uploads/…` (755). |
| Las fotos no cargan (URL incorrecta) | Define `API_PUBLIC_URL` en `helpers.php`. |
| `#1044 Access denied` al importar | Quitaste mal las líneas `[LOCAL]` de `database.sql` en hosting compartido. |
