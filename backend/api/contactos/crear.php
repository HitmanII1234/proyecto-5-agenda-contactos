<?php
/**
 * POST /api/contactos/crear.php
 * Header: Authorization: Bearer TOKEN
 * Body multipart/form-data:
 *   nombre (obligatorio), apellido, telefono (obligatorio), email,
 *   direccion, notas, foto (archivo obligatorio: jpg, png, webp)
 *
 * Respuesta 201: { success, message, contacto: { ... } }
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';

requireMethod('POST');

$pdo = getConnection();
$usuario = requireAuth($pdo);

$datos = contactFieldsFromInput();
$errores = validateContact($datos);

$hayFoto = isset($_FILES['foto']) && is_array($_FILES['foto'])
    && ($_FILES['foto']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;

if (FOTO_CONTACTO_OBLIGATORIA && !$hayFoto) {
    $errores['foto'] = 'La fotografía es obligatoria';
}

if (!empty($errores)) {
    jsonError(reset($errores), 400, ['errores' => $errores]);
}

$foto = handleImageUpload('foto', 'contactos');

try {
    $stmt = $pdo->prepare(
        'INSERT INTO contactos (usuario_id, nombre, apellido, telefono, email, direccion, notas, foto)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([
        $usuario['id'],
        $datos['nombre'],
        $datos['apellido'],
        $datos['telefono'],
        $datos['email'],
        $datos['direccion'],
        $datos['notas'],
        $foto,
    ]);
} catch (Throwable $e) {
    deleteImage($foto);
    throw $e;
}

$id = (int) $pdo->lastInsertId();
$stmt = $pdo->prepare(
    'SELECT id, usuario_id, nombre, apellido, telefono, email, direccion, notas, foto, fecha_creacion
       FROM contactos WHERE id = ? AND usuario_id = ?'
);
$stmt->execute([$id, $usuario['id']]);

$contactoFormateado = formatContacto($stmt->fetch());

jsonSuccess('Contacto creado correctamente', [
    'data'     => $contactoFormateado,
    'contacto' => $contactoFormateado,
], 201);
