<?php
/**
 * Conexión PDO a MySQL / MariaDB.
 *
 * ▸ EDITA AQUÍ los datos de tu hosting. En InfinityFree/cPanel los
 *   encuentras en "MySQL Databases" (el host NO suele ser "localhost",
 *   por ejemplo: sql123.infinityfree.com).
 */

declare(strict_types=1);

require_once __DIR__ . '/helpers.php';

define('DB_HOST', 'localhost');          // Servidor MySQL
define('DB_PORT', '3306');               // Puerto (normalmente 3306)
define('DB_NAME', 'agenda_contactos');   // Nombre de la base de datos
define('DB_USER', 'root');               // Usuario de MySQL
define('DB_PASS', '');                   // Contraseña de MySQL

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
