<?php
/**
 * GET /api/contactos/listar.php
 * Header: Authorization: Bearer TOKEN
 *
 * Devuelve SÓLO los contactos del usuario autenticado.
 * Respuesta: { success, message, data: [ ... ], total, contactos: [ ... ] }
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';

requireMethod('GET');

$pdo = getConnection();
$usuario = requireAuth($pdo);

$stmt = $pdo->prepare(
    'SELECT id, usuario_id, nombre, apellido, telefono, email, direccion, notas, foto, fecha_creacion
       FROM contactos
      WHERE usuario_id = ?
      ORDER BY nombre ASC, apellido ASC, id ASC'
);
$stmt->execute([$usuario['id']]);

$contactos = array_map('formatContacto', $stmt->fetchAll());

jsonSuccess('Contactos obtenidos correctamente', [
    'data'      => $contactos,
    'total'     => count($contactos),
    'contactos' => $contactos,
]);
