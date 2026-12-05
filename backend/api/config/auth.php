<?php
/**
 * Validación del token propietario (NO JWT, NO sesiones PHP).
 *
 * Uso en un endpoint protegido:
 *     $pdo = getConnection();
 *     $usuario = requireAuth($pdo);   // termina con 401 si el token no sirve
 */

declare(strict_types=1);

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/database.php';

/** Lee "Authorization: Bearer <token>" de forma compatible con Apache/Nginx/CGI. */
function getBearerToken(): ?string
{
    $header = $_SERVER['HTTP_AUTHORIZATION']
        ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION']
        ?? '';

    if ($header === '' && function_exists('getallheaders')) {
        foreach (getallheaders() as $name => $value) {
            if (strcasecmp((string) $name, 'Authorization') === 0) {
                $header = (string) $value;
                break;
            }
        }
    }

    if (preg_match('/^\s*Bearer\s+(\S+)\s*$/i', $header, $matches)) {
        return $matches[1];
    }

    return null;
}

/** Genera un token aleatorio criptográficamente seguro (64 caracteres hex). */
function generateToken(): string
{
    return bin2hex(random_bytes(32));
}

/**
 * Valida el token y devuelve el registro del usuario autenticado.
 * Rechaza con 401 tokens ausentes, inválidos o expirados.
 */
function requireAuth(PDO $pdo): array
{
    $token = getBearerToken();

    if ($token === null || $token === '') {
        jsonError('Token no proporcionado', 401);
    }
    if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
        jsonError('Token inválido', 401);
    }

    $stmt = $pdo->prepare(
        'SELECT id, nombre_de_usuario, foto, fecha_registro,
                (token_expiracion IS NOT NULL AND token_expiracion > NOW()) AS vigente
           FROM usuarios
          WHERE token = ?
          LIMIT 1'
    );
    $stmt->execute([$token]);
    $usuario = $stmt->fetch();

    if (!$usuario) {
        jsonError('Token inválido', 401);
    }

    if ((int) $usuario['vigente'] !== 1) {
        $clear = $pdo->prepare('UPDATE usuarios SET token = NULL, token_expiracion = NULL WHERE id = ?');
        $clear->execute([$usuario['id']]);
        jsonError('Token expirado. Inicia sesión nuevamente', 401);
    }

    unset($usuario['vigente']);
    $usuario['id'] = (int) $usuario['id'];
    $usuario['token'] = $token;

    return $usuario;
}
