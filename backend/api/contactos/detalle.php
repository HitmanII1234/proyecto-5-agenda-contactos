<?php
/**
 * GET /api/contactos/detalle.php?id=1
 * Header: Authorization: Bearer TOKEN
 *
 * Respuesta: { success, message, contacto: { ... } }
 * Si el contacto no existe o pertenece a otro usuario → 404.
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';

requireMethod('GET');

$pdo = getConnection();
$usuario = requireAuth($pdo);
$id = inputId('id');

// La consulta siempre filtra por el usuario autenticado
$stmt = $pdo->prepare(
    'SELECT id, usuario_id, nombre, apellido, telefono, email, direccion, notas, foto, fecha_creacion
       FROM contactos
      WHERE id = ? AND usuario_id = ?
      LIMIT 1'
);
$stmt->execute([$id, $usuario['id']]);
$contacto = $stmt->fetch();

if (!$contacto) {
    jsonError('Contacto no encontrado', 404);
}

$contactoFormateado = formatContacto($contacto);

jsonSuccess('Contacto obtenido correctamente', [
    'data'     => $contactoFormateado,
    'contacto' => $contactoFormateado,
]);
