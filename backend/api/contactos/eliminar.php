<?php
/**
 * POST /api/contactos/eliminar.php
 * Header: Authorization: Bearer TOKEN
 * Body JSON { "id": 1 }  ·  form-data id=1  ·  o query ?id=1
 *
 * Respuesta: { success, message }
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';

requireMethod('POST');

$pdo = getConnection();
$usuario = requireAuth($pdo);
$id = inputId('id');

$stmt = $pdo->prepare('SELECT foto FROM contactos WHERE id = ? AND usuario_id = ? LIMIT 1');
$stmt->execute([$id, $usuario['id']]);
$contacto = $stmt->fetch();

if (!$contacto) {
    jsonError('Contacto no encontrado', 404);
}

$stmt = $pdo->prepare('DELETE FROM contactos WHERE id = ? AND usuario_id = ?');
$stmt->execute([$id, $usuario['id']]);

if ($stmt->rowCount() === 0) {
    jsonError('Contacto no encontrado', 404);
}

deleteImage($contacto['foto']);

jsonSuccess('Contacto eliminado correctamente', ['id' => $id]);
