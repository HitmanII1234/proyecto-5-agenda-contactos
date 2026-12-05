<?php
/**
 * POST /api/auth/registrar.php
 * Body (multipart/form-data o JSON):
 *   nombre_de_usuario  (obligatorio)
 *   password           (obligatorio)
 *   foto               (archivo opcional: jpg, png, webp)
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/database.php';

requireMethod('POST');

$nombreDeUsuario = inputString('nombre_de_usuario');
$password        = inputRaw('password');

if ($error = validateUsername($nombreDeUsuario)) {
    jsonError($error, 400);
}
if ($error = validatePassword($password)) {
    jsonError($error, 400);
}

$pdo = getConnection();

$stmt = $pdo->prepare('SELECT id FROM usuarios WHERE nombre_de_usuario = ? LIMIT 1');
$stmt->execute([$nombreDeUsuario]);
if ($stmt->fetch()) {
    jsonError('El nombre de usuario ya está registrado', 409);
}

// La foto se guarda sólo después de validar los datos.
$foto = handleImageUpload('foto', 'usuarios');

try {
    $insert = $pdo->prepare(
        'INSERT INTO usuarios (nombre_de_usuario, password, foto) VALUES (?, ?, ?)'
    );
    $insert->execute([
        $nombreDeUsuario,
        password_hash($password, PASSWORD_DEFAULT),
        $foto,
    ]);
} catch (PDOException $e) {
    deleteImage($foto);
    if ($e->getCode() === '23000') {
        jsonError('El nombre de usuario ya está registrado', 409);
    }
    throw $e;
}

$id = (int) $pdo->lastInsertId();
$stmt = $pdo->prepare('SELECT id, nombre_de_usuario, foto, fecha_registro FROM usuarios WHERE id = ?');
$stmt->execute([$id]);

$usuarioFormateado = formatUsuario($stmt->fetch());

jsonSuccess('Usuario registrado correctamente', [
    'data'    => $usuarioFormateado,
    'usuario' => $usuarioFormateado,
], 201);
