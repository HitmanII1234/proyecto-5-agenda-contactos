<?php
/**
 * POST /api/auth/login.php
 * Body JSON: { "nombre_de_usuario": "admin", "password": "123456" }
 * (también acepta form-data / x-www-form-urlencoded)
 *
 * Respuesta: { success, message, token, usuario: { id, nombre_de_usuario, foto } }
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';

requireMethod('POST');

$nombreDeUsuario = inputString('nombre_de_usuario');
$password        = inputRaw('password');

if ($nombreDeUsuario === null || $nombreDeUsuario === '' || $password === null || $password === '') {
    jsonError('El nombre de usuario y la contraseña son obligatorios', 400);
}

$pdo = getConnection();

// 1. Buscar al usuario
$stmt = $pdo->prepare(
    'SELECT id, nombre_de_usuario, password, foto, fecha_registro
       FROM usuarios
      WHERE nombre_de_usuario = ?
      LIMIT 1'
);
$stmt->execute([$nombreDeUsuario]);
$usuario = $stmt->fetch();

// 2-3. Verificar contraseña (mensaje genérico para no revelar qué falló)
if (!$usuario || !password_verify($password, $usuario['password'])) {
    jsonError('Usuario o contraseña incorrectos', 401);
}

// Actualiza el hash si el algoritmo por defecto de PHP cambió
if (password_needs_rehash($usuario['password'], PASSWORD_DEFAULT)) {
    $rehash = $pdo->prepare('UPDATE usuarios SET password = ? WHERE id = ?');
    $rehash->execute([password_hash($password, PASSWORD_DEFAULT), $usuario['id']]);
}

// 4-6. Token aleatorio seguro + expiración guardados en BD
$token = generateToken();
$update = $pdo->prepare(
    'UPDATE usuarios
        SET token = ?, token_expiracion = DATE_ADD(NOW(), INTERVAL ? HOUR)
      WHERE id = ?'
);
$update->execute([$token, TOKEN_HORAS_VALIDEZ, $usuario['id']]);

$exp = $pdo->prepare('SELECT token_expiracion FROM usuarios WHERE id = ?');
$exp->execute([$usuario['id']]);

// 7. Respuesta con la estructura del contrato
jsonResponse([
    'success'          => true,
    'message'          => 'Inicio de sesión exitoso',
    'token'            => $token,
    'token_expiracion' => $exp->fetchColumn(),
    'usuario'          => formatUsuario($usuario),
]);
