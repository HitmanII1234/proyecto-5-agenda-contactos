<?php
/**
 * Conexión PDO a MySQL / MariaDB.
 *
 * ▸ EDITA AQUÍ los datos de tu base de datos remota (AlwaysData, AwardSpace,
 *   Railway, Render, Aiven, Clever Cloud o VPS) o define las variables de
 *   entorno DB_HOST, DB_PORT, DB_NAME, DB_USER y DB_PASS en tu servidor.
 */

declare(strict_types=1);

require_once __DIR__ . '/helpers.php';

define('DB_HOST', getenv('DB_HOST') ?: 'mysql-TU-USUARIO.alwaysdata.net'); // Servidor MySQL remoto
define('DB_PORT', getenv('DB_PORT') ?: '3306');                            // Puerto MySQL
define('DB_NAME', getenv('DB_NAME') ?: 'agenda_contactos');                // Nombre de la base de datos
define('DB_USER', getenv('DB_USER') ?: 'root');                            // Usuario de MySQL
define('DB_PASS', getenv('DB_PASS') ?: '');                                // Contraseña de MySQL

/**
 * Devuelve una única conexión PDO por petición.
 * Si falla, responde un JSON genérico sin exponer credenciales.
 */
function getConnection(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
        DB_HOST,
        DB_PORT,
        DB_NAME
    );

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
        $pdo->exec("SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci");
    } catch (PDOException $e) {
        // El detalle sólo va al log del servidor, nunca al cliente.
        error_log('[agenda-api] Error de conexión: ' . $e->getMessage());
        jsonError('Error de conexión con la base de datos', 500);
    }

    return $pdo;
}
