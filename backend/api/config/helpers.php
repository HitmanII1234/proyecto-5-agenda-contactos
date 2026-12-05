<?php
/**
 * Utilidades compartidas por todos los endpoints:
 * respuestas JSON, lectura de datos, validaciones, subida de imágenes
 * y formato de usuarios/contactos.
 */

declare(strict_types=1);

// ─────────────────────────────────────────────────────────────────────
//  Ajustes de la aplicación (puedes modificarlos)
// ─────────────────────────────────────────────────────────────────────

/** Horas de validez del token después del login. */
define('TOKEN_HORAS_VALIDEZ', 24);

/** Tamaño máximo por imagen (bytes). 2 MB. */
define('MAX_IMAGEN_BYTES', 2 * 1024 * 1024);

/** El contrato exige fotografía al crear un contacto. */
define('FOTO_CONTACTO_OBLIGATORIA', true);

/**
 * URL pública de la carpeta /api. Déjala vacía para detectarla
 * automáticamente. Si tu hosting usa un proxy y las URLs de las fotos salen
 * mal, escríbela completa, por ejemplo: 'https://api-equipo1.alwaysdata.net/api'.
 */
define('API_PUBLIC_URL', '');

// Nunca mostrar errores de PHP en la respuesta (romperían el JSON).
ini_set('display_errors', '0');
error_reporting(E_ALL);

set_exception_handler(function (Throwable $e): void {
    error_log('[agenda-api] ' . get_class($e) . ': ' . $e->getMessage() . ' en ' . $e->getFile() . ':' . $e->getLine());
    jsonError('Error interno del servidor', 500);
});

// ─────────────────────────────────────────────────────────────────────
//  Respuestas
// ─────────────────────────────────────────────────────────────────────

function jsonResponse(array $data, int $status = 200): void
{
    if (!headers_sent()) {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        header('X-Content-Type-Options: nosniff');
    }
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function jsonSuccess(string $message, array $extra = [], int $status = 200): void
{
    jsonResponse(array_merge(['success' => true, 'message' => $message], $extra), $status);
}

function jsonError(string $message, int $status = 400, array $extra = []): void
{
    jsonResponse(array_merge(['success' => false, 'message' => $message], $extra), $status);
}

function requireMethod(string ...$methods): void
{
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    if (!in_array($method, $methods, true)) {
        header('Allow: ' . implode(', ', $methods) . ', OPTIONS');
        jsonError('Método no permitido. Usa ' . implode(' o ', $methods), 405);
    }
}

// ─────────────────────────────────────────────────────────────────────
//  Lectura de datos (JSON, form-data o x-www-form-urlencoded)
// ─────────────────────────────────────────────────────────────────────

function iniBytes(string $value): int
{
    $value = trim($value);
    $unit = strtolower(substr($value, -1));
    $number = (int) $value;
    switch ($unit) {
        case 'g': return $number * 1024 * 1024 * 1024;
        case 'm': return $number * 1024 * 1024;
        case 'k': return $number * 1024;
        default:  return $number;
    }
}

function getRequestData(): array
{
    static $data = null;
    if ($data !== null) {
        return $data;
    }

    $contentType = $_SERVER['CONTENT_TYPE'] ?? $_SERVER['HTTP_CONTENT_TYPE'] ?? '';

    if (stripos($contentType, 'application/json') !== false) {
        $raw = (string) file_get_contents('php://input');
        if (trim($raw) === '') {
            $data = [];
        } else {
            $decoded = json_decode($raw, true);
            if (!is_array($decoded)) {
                jsonError('El cuerpo de la petición no es un JSON válido', 400);
            }
            $data = $decoded;
        }
        return $data;
    }

    // Si el cuerpo excede post_max_size PHP vacía $_POST y $_FILES.
    $length = (int) ($_SERVER['CONTENT_LENGTH'] ?? 0);
    $postMax = iniBytes((string) ini_get('post_max_size'));
    if ($length > 0 && $postMax > 0 && $length > $postMax && empty($_POST) && empty($_FILES)) {
        jsonError('La petición es demasiado grande. Reduce el tamaño de la imagen', 413);
    }

    $data = $_POST;
    return $data;
}

/** Texto recortado; null si no se envió. */
function inputString(string $key): ?string
{
    $data = getRequestData();
    if (!array_key_exists($key, $data) || $data[$key] === null) {
        return null;
    }
    if (is_array($data[$key])) {
        jsonError("El campo {$key} tiene un formato inválido", 400);
    }
    return trim((string) $data[$key]);
}

/** Texto sin recortar (contraseñas). */
function inputRaw(string $key): ?string
{
    $data = getRequestData();
    if (!array_key_exists($key, $data) || $data[$key] === null || is_array($data[$key])) {
        return null;
    }
    return (string) $data[$key];
}

/** ID positivo desde el cuerpo o la query string. */
function inputId(string $key = 'id'): int
{
    $value = getRequestData()[$key] ?? $_GET[$key] ?? null;
    $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($id === false || $id === null) {
        jsonError('El ID es obligatorio y debe ser un número válido', 400);
    }
    return (int) $id;
}

function textLength(string $value): int
{
    return function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
}

/** Convierte cadenas vacías en null. */
function nullIfEmpty(?string $value): ?string
{
    return ($value === null || $value === '') ? null : $value;
}

// ─────────────────────────────────────────────────────────────────────
//  Validaciones
// ─────────────────────────────────────────────────────────────────────

function validateUsername(?string $username): ?string
{
    if ($username === null || $username === '') {
        return 'El nombre de usuario es obligatorio';
    }
    $len = textLength($username);
    if ($len < 3 || $len > 50) {
        return 'El nombre de usuario debe tener entre 3 y 50 caracteres';
    }
    if (!preg_match('/^[A-Za-z0-9_.\-]+$/', $username)) {
        return 'El nombre de usuario sólo puede contener letras, números, punto, guion y guion bajo';
    }
    return null;
}

function validatePassword(?string $password): ?string
{
    if ($password === null || $password === '') {
        return 'La contraseña es obligatoria';
    }
    if (textLength($password) < 6) {
        return 'La contraseña debe tener al menos 6 caracteres';
    }
    if (strlen($password) > 72) {
        return 'La contraseña no puede superar 72 caracteres';
    }
    return null;
}

/**
 * Valida los campos de un contacto ya combinados.
 * Devuelve un arreglo campo => mensaje (vacío si todo es correcto).
 */
function validateContact(array $c): array
{
    $errors = [];

    if ($c['nombre'] === null || $c['nombre'] === '') {
        $errors['nombre'] = 'El nombre es obligatorio';
    } elseif (textLength($c['nombre']) > 100) {
        $errors['nombre'] = 'El nombre no puede superar 100 caracteres';
    }

    if ($c['apellido'] !== null && textLength($c['apellido']) > 100) {
        $errors['apellido'] = 'El apellido no puede superar 100 caracteres';
    }

    if ($c['telefono'] === null || $c['telefono'] === '') {
        $errors['telefono'] = 'El teléfono es obligatorio';
    } elseif (!preg_match('/^[0-9+()\-.\s]{7,20}$/', $c['telefono'])) {
        $errors['telefono'] = 'El teléfono debe tener entre 7 y 20 caracteres (números, espacios, +, -, paréntesis)';
    }

    if ($c['email'] !== null) {
        if (textLength($c['email']) > 120) {
            $errors['email'] = 'El email no puede superar 120 caracteres';
        } elseif (!filter_var($c['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'El email no tiene un formato válido';
        }
    }

    if ($c['direccion'] !== null && textLength($c['direccion']) > 255) {
        $errors['direccion'] = 'La dirección no puede superar 255 caracteres';
    }

    if ($c['notas'] !== null && textLength($c['notas']) > 5000) {
        $errors['notas'] = 'Las notas no pueden superar 5000 caracteres';
    }

    return $errors;
}

/**
 * Arma los campos de un contacto a partir de la petición.
 * En una edición ($actual), los campos que no se envían conservan su valor.
 */
function contactFieldsFromInput(?array $actual = null): array
{
    $campos = ['nombre', 'apellido', 'telefono', 'email', 'direccion', 'notas'];
    $resultado = [];

    foreach ($campos as $campo) {
        $valor = inputString($campo);
        if ($valor === null && $actual !== null) {
            $resultado[$campo] = $actual[$campo];
            continue;
        }
        $resultado[$campo] = in_array($campo, ['nombre', 'telefono'], true)
            ? $valor
            : nullIfEmpty($valor);
    }

    return $resultado;
}

// ─────────────────────────────────────────────────────────────────────
//  URLs públicas
// ─────────────────────────────────────────────────────────────────────

/** URL absoluta de la carpeta /api (p. ej. https://equipo1.free.nf/api). */
function apiBaseUrl(): string
{
    if (API_PUBLIC_URL !== '') {
        return rtrim(API_PUBLIC_URL, '/');
    }

    $https = (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off')
        || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https'
        || (string) ($_SERVER['SERVER_PORT'] ?? '') === '443';

    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    if (!preg_match('/^[A-Za-z0-9.\-]+(:\d+)?$/', $host)) {
        $host = 'localhost';
    }

    // Todos los endpoints están en /api/<carpeta>/<archivo>.php
    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/api/x/y.php');
    $apiPath = rtrim(str_replace('\\', '/', dirname(dirname($script))), '/');

    return ($https ? 'https' : 'http') . '://' . $host . $apiPath;
}

/** Convierte la ruta guardada en BD en URL absoluta ("" si no hay foto). */
function publicFileUrl(?string $path): string
{
    if ($path === null || $path === '') {
        return '';
    }
    if (preg_match('#^https?://#i', $path)) {
        return $path;
    }
    return apiBaseUrl() . '/' . ltrim($path, '/');
}

// ─────────────────────────────────────────────────────────────────────
//  Subida segura de imágenes
// ─────────────────────────────────────────────────────────────────────

/**
 * Guarda la imagen recibida en $_FILES[$field] dentro de uploads/$folder.
 * Devuelve la ruta relativa ("uploads/contactos/abc.jpg") o null si no se
 * envió archivo. Termina la petición con error JSON si el archivo no es válido.
 */
function handleImageUpload(string $field, string $folder): ?string
{
    if (!in_array($folder, ['usuarios', 'contactos'], true)) {
        throw new InvalidArgumentException('Carpeta de subida no permitida');
    }

    if (!isset($_FILES[$field]) || !is_array($_FILES[$field])) {
        return null;
    }

    $file = $_FILES[$field];

    if (is_array($file['error'])) {
        jsonError('Sólo se permite subir una imagen', 400);
    }

    switch ((int) $file['error']) {
        case UPLOAD_ERR_OK:
            break;
        case UPLOAD_ERR_NO_FILE:
            return null;
        case UPLOAD_ERR_INI_SIZE:
        case UPLOAD_ERR_FORM_SIZE:
            jsonError('La imagen supera el tamaño máximo permitido (2 MB)', 413);
            break;
        case UPLOAD_ERR_PARTIAL:
            jsonError('La imagen se subió de forma incompleta. Inténtalo de nuevo', 400);
            break;
        default:
            jsonError('No se pudo procesar la imagen en el servidor', 500);
    }

    if ((int) $file['size'] <= 0) {
        jsonError('La imagen está vacía', 400);
    }
    if ((int) $file['size'] > MAX_IMAGEN_BYTES) {
        jsonError('La imagen supera el tamaño máximo permitido (2 MB)', 413);
    }
    if (!is_uploaded_file($file['tmp_name'])) {
        jsonError('Archivo de imagen inválido', 400);
    }

    // Tipo REAL del archivo (por su contenido, no por la extensión).
    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    $mime = null;
    if (class_exists('finfo')) {
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']) ?: null;
    }
    $imageInfo = @getimagesize($file['tmp_name']);
    if ($mime === null && $imageInfo !== false) {
        $mime = $imageInfo['mime'] ?? null;
    }

    if ($mime === null || !isset($allowed[$mime]) || $imageInfo === false) {
        jsonError('Formato de imagen no permitido. Usa JPG, PNG o WEBP', 415);
    }
    if (($imageInfo['mime'] ?? '') !== $mime) {
        jsonError('El contenido de la imagen no coincide con su tipo', 415);
    }

    // Nombre aleatorio generado por el servidor (nunca el del usuario).
    $filename = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
    $directory = dirname(__DIR__) . '/uploads/' . $folder;

    if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
        error_log('[agenda-api] No se pudo crear ' . $directory);
        jsonError('No se pudo guardar la imagen en el servidor', 500);
    }

    $destination = $directory . '/' . $filename;
    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        error_log('[agenda-api] move_uploaded_file falló hacia ' . $destination);
        jsonError('No se pudo guardar la imagen en el servidor', 500);
    }
    @chmod($destination, 0644);

    return 'uploads/' . $folder . '/' . $filename;
}

/** Borra una imagen previamente subida (sólo rutas generadas por el API). */
function deleteImage(?string $relativePath): void
{
    if ($relativePath === null || $relativePath === '') {
        return;
    }
    if (!preg_match('#^uploads/(usuarios|contactos)/[a-f0-9]{32}\.(jpg|png|webp)$#', $relativePath)) {
        return;
    }
    $fullPath = dirname(__DIR__) . '/' . $relativePath;
    if (is_file($fullPath)) {
        @unlink($fullPath);
    }
}

// ─────────────────────────────────────────────────────────────────────
//  Formato de salida
// ─────────────────────────────────────────────────────────────────────

function formatUsuario(array $row): array
{
    return [
        'id'                => (int) $row['id'],
        'nombre_de_usuario' => $row['nombre_de_usuario'],
        'foto'              => publicFileUrl($row['foto'] ?? null),
        'fecha_registro'    => $row['fecha_registro'] ?? null,
    ];
}

function formatContacto(array $row): array
{
    return [
        'id'             => (int) $row['id'],
        'usuario_id'     => (int) $row['usuario_id'],
        'nombre'         => $row['nombre'],
        'apellido'       => $row['apellido'],
        'telefono'       => $row['telefono'],
        'email'          => $row['email'],
        'direccion'      => $row['direccion'],
        'notas'          => $row['notas'],
        'foto'           => publicFileUrl($row['foto'] ?? null),
        'fecha_creacion' => $row['fecha_creacion'] ?? null,
    ];
}
