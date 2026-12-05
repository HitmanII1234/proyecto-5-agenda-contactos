<?php
/**
 * GET /api/auth/perfil.php
 * Header: Authorization: Bearer TOKEN
 *
 * Respuesta: { success, message, usuario: { id, nombre_de_usuario, foto, fecha_registro } }
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';

requireMethod('GET');

$pdo = getConnection();
$usuario = requireAuth($pdo);

$stmt = $pdo->prepare('SELECT COUNT(*) FROM contactos WHERE usuario_id = ?');
$stmt->execute([$usuario['id']]);
$totalContactos = (int) $stmt->fetchColumn();

$datos = formatUsuario($usuario);
$datos['total_contactos'] = $totalContactos;

jsonSuccess('Perfil obtenido correctamente', [
    'data'    => $datos,
    'usuario' => $datos,
]);
