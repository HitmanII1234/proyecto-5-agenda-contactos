<?php
/**
 * POST /api/contactos/actualizar.php
 * Header: Authorization: Bearer TOKEN
 * Body multipart/form-data (o JSON si no hay foto):
 *   id (obligatorio), nombre, apellido, telefono, email, direccion, notas,
 *   foto (archivo opcional; si no se envía se conserva la actual)
 *
 * Respuesta: { success, message, contacto: { ... } }
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';

requireMethod('POST');

$pdo = getConnection();
$usuario = requireAuth($pdo);
$id = inputId('id');

$columnas = 'id, usuario_id, nombre, apellido, telefono, email, direccion, notas, foto, fecha_creacion';

// Verifica propiedad: el contacto debe ser del usuario autenticado
$stmt = $pdo->prepare("SELECT {$columnas} FROM contactos WHERE id = ? AND usuario_id = ? LIMIT 1");
$stmt->execute([$id, $usuario['id']]);
$actual = $stmt->fetch();

if (!$actual) {
    jsonError('Contacto no encontrado', 404);
}

$datos = contactFieldsFromInput($actual);
$errores = validateContact($datos);
if (!empty($errores)) {
    jsonError(reset($errores), 400, ['errores' => $errores]);
}

$nuevaFoto = handleImageUpload('foto', 'contactos');
$foto = $nuevaFoto ?? $actual['foto'];

try {
    $stmt = $pdo->prepare(
        'UPDATE contactos
            SET nombre = ?, apellido = ?, telefono = ?, email = ?, direccion = ?, notas = ?, foto = ?
          WHERE id = ? AND usuario_id = ?'
    );
    $stmt->execute([
        $datos['nombre'],
        $datos['apellido'],
        $datos['telefono'],
        $datos['email'],
        $datos['direccion'],
        $datos['notas'],
        $foto,
        $id,
        $usuario['id'],
    ]);
} catch (Throwable $e) {
    deleteImage($nuevaFoto);
    throw $e;
}

if ($nuevaFoto !== null) {
    deleteImage($actual['foto']);
}

$stmt = $pdo->prepare("SELECT {$columnas} FROM contactos WHERE id = ? AND usuario_id = ?");
$stmt->execute([$id, $usuario['id']]);

$contactoFormateado = formatContacto($stmt->fetch());

jsonSuccess('Contacto actualizado correctamente', [
    'data'     => $contactoFormateado,
    'contacto' => $contactoFormateado,
]);
