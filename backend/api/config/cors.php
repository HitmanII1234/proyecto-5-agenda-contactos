<?php
/**
 * Configuración CORS.
 *
 * El Front-End vive en GitHub Pages (https://USUARIO.github.io) y el API en
 * otro dominio, así que el navegador exige estos encabezados.
 *
 * ▸ CORS_ORIGINS: orígenes exactos permitidos (esquema + dominio [+ puerto],
 *   SIN ruta y SIN "/" final). Agrega aquí el de tu GitHub Pages.
 *
 * ▸ CORS_ALLOW_GITHUB_PAGES: si es true, acepta cualquier origen
 *   https://<algo>.github.io. Se deja activo porque el profesor conectará el
 *   Front-End de OTRO equipo con este API. Es seguro porque la autenticación
 *   viaja en el header Authorization (no en cookies), así que otro sitio no
 *   puede actuar en nombre del usuario sin conocer su token.
 *
 * ▸ CORS_ALLOW_ALL: sólo para depurar. Déjalo en false en producción.
 */

declare(strict_types=1);

require_once __DIR__ . '/helpers.php';

define('CORS_ORIGINS', [
    'http://localhost:5173',     // npm run dev
    'http://127.0.0.1:5173',
    'http://localhost:4173',     // npm run preview
    'http://127.0.0.1:4173',
    'https://hitmanii1234.github.io',
]);
define('CORS_ALLOW_GITHUB_PAGES', true);
// Permitimos peticiones desde cualquier origen por interoperabilidad entre equipos
// (la autenticación viaja en el header Authorization: Bearer, no en cookies).
define('CORS_ALLOW_ALL', true);

function isOriginAllowed(string $origin): bool
{
    if (CORS_ALLOW_ALL) {
        return true;
    }
    if (in_array($origin, CORS_ORIGINS, true)) {
        return true;
    }
    if (CORS_ALLOW_GITHUB_PAGES && preg_match('#^https://[a-z0-9-]+\.github\.io$#i', $origin)) {
        return true;
    }
    return false;
}

$requestOrigin = rtrim($_SERVER['HTTP_ORIGIN'] ?? '', '/');

if ($requestOrigin !== '' && isOriginAllowed($requestOrigin)) {
    header('Access-Control-Allow-Origin: ' . $requestOrigin);
} else {
    header('Access-Control-Allow-Origin: *');
}
header('Vary: Origin');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Authorization, Content-Type, Accept, X-Requested-With');
header('Access-Control-Max-Age: 86400');

// Solicitud de verificación previa (preflight)
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    http_response_code(200);
    exit;
}
