<?php
/**
 * POST /api/auth/editar.php
 * Header: Authorization: Bearer TOKEN
 * Body (multipart/form-data o JSON), todos opcionales:
 *   nombre_de_usuario   nuevo nombre
 *   password            nueva contraseña
 *   foto                nueva fotografía (jpg, png, webp)
 * Los campos no enviados conservan su valor actual.
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';

requireMethod('POST');

$pdo = getConnection();
$usuario = requireAuth($pdo);

$campos = [];
$valores = [];

// Nombre de usuario
$nuevoNombre = inputString('nombre_de_usuario');
if ($nuevoNombre !== null && $nuevoNombre !== '' && $nuevoNombre !== $usuario['nombre_de_usuario']) {
    if ($error = validateUsername($nuevoNombre)) {
        jsonError($error, 400);
    }
    $stmt = $pdo->prepare('SELECT id FROM usuarios WHERE nombre_de_usuario = ? AND id <> ? LIMIT 1');
    $stmt->execute([$nuevoNombre, $usuario['id']]);
    if ($stmt->fetch()) {
        jsonError('El nombre de usuario ya está registrado', 409);
    }
    $campos[] = 'nombre_de_usuario = ?';
    $valores[] = $nuevoNombre;
}

// Contraseña
$nuevaPassword = inputRaw('password');
if ($nuevaPassword !== null && $nuevaPassword !== '') {
    if ($error = validatePassword($nuevaPassword)) {
        jsonError($error, 400);
    }
    $campos[] = 'password = ?';
    $valores[] = password_hash($nuevaPassword, PASSWORD_DEFAULT);
}

// Fotografía (si no se envía, se conserva la actual)
$nuevaFoto = handleImageUpload('foto', 'usuarios');
if ($nuevaFoto !== null) {
    $campos[] = 'foto = ?';
    $valores[] = $nuevaFoto;
}

if (empty($campos)) {
    $usuarioFormateado = formatUsuario($usuario);
    jsonSuccess('No hubo cambios en el perfil', [
        'data'    => $usuarioFormateado,
        'usuario' => $usuarioFormateado,
    ]);
}

$valores[] = $usuario['id'];

try {
    $stmt = $pdo->prepare('UPDATE usuarios SET ' . implode(', ', $campos) . ' WHERE id = ?');
    $stmt->execute($valores);
} catch (PDOException $e) {
    deleteImage($nuevaFoto);
    if ($e->getCode() === '23000') {
        jsonError('El nombre de usuario ya está registrado', 409);
    }
    throw $e;
}

// Si se cambió la foto, se elimina la anterior del disco
if ($nuevaFoto !== null) {
    deleteImage($usuario['foto']);
}

$stmt = $pdo->prepare('SELECT id, nombre_de_usuario, foto, fecha_registro FROM usuarios WHERE id = ?');
$stmt->execute([$usuario['id']]);

$usuarioFormateado = formatUsuario($stmt->fetch());

jsonSuccess('Perfil actualizado correctamente', [
    'data'    => $usuarioFormateado,
    'usuario' => $usuarioFormateado,
]);
