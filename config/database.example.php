<?php
declare(strict_types=1);

/**
 * MySQLi OOP Database Connection (Example Template)
 * Copy this file to config/database.php and adjust credentials for your environment.
 */

define('DB_HOST', getenv('UMKM_DB_HOST') ?: '127.0.0.1');
define('DB_USER', getenv('UMKM_DB_USER') ?: 'your_db_user');
define('DB_PASS', getenv('UMKM_DB_PASS') !== false ? (string) getenv('UMKM_DB_PASS') : '');
define('DB_NAME', getenv('UMKM_DB_NAME') ?: 'umkm_store');
define('DB_PORT', (int) (getenv('UMKM_DB_PORT') ?: 3306));

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

/**
 * Returns a shared MySQLi OOP connection instance.
 */
function db(): mysqli
{
    static $conn = null;

    if ($conn instanceof mysqli) {
        return $conn;
    }

    try {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT);
        $conn->set_charset('utf8mb4');
        return $conn;
    } catch (mysqli_sql_exception $e) {
        error_log('Database connection error: ' . $e->getMessage());
        if (PHP_SAPI === 'cli') {
            fwrite(STDERR, "Koneksi database gagal: " . $e->getMessage() . PHP_EOL);
            exit(1);
        }
        http_response_code(500);
        exit('Terjadi gangguan koneksi database.');
    }
}
