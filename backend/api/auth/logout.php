<?php
/**
 * POST /api/auth/logout.php
 * Header: Authorization: Bearer TOKEN
 *
 * Invalida el token en la base de datos: después de esto ya no sirve.
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';

requireMethod('POST');

$pdo = getConnection();
$usuario = requireAuth($pdo);

$stmt = $pdo->prepare(
    'UPDATE usuarios SET token = NULL, token_expiracion = NULL WHERE id = ? AND token = ?'
);
$stmt->execute([$usuario['id'], $usuario['token']]);

jsonSuccess('Sesión cerrada correctamente');
