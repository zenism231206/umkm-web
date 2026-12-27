<?php
declare(strict_types=1);

/**
 * ZEN COFFEE — Application Configuration & Path Detection
 */

define('APP_NAME', 'ZEN COFFEE');
define('APP_TAGLINE', 'Good Coffee. Good Mood.');
define('APP_EST', '2025');
define('APP_STATEMENT', 'Kopi pilihan Nusantara, racikan barista yang teliti, dan ruang hangat untuk setiap cerita.');

define('ROOT_PATH', dirname(__DIR__));
define('UPLOAD_DIR', ROOT_PATH . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'uploads');
define('MAX_UPLOAD_BYTES', 2 * 1024 * 1024); // 2 MB
define('LOW_STOCK_THRESHOLD', 5);
define('ZEN_WEBHOOK_SECRET', getenv('ZEN_WEBHOOK_SECRET') ?: '');

function detect_base_url(): string
{
    if (PHP_SAPI === 'cli' || empty($_SERVER['DOCUMENT_ROOT'])) {
        return '';
    }

    $docRoot = realpath($_SERVER['DOCUMENT_ROOT']);
    $appRoot = realpath(ROOT_PATH);

    if ($docRoot === false || $appRoot === false) {
        return '';
    }

    $docRootNorm = rtrim(str_replace('\\', '/', $docRoot), '/');
    $appRootNorm = rtrim(str_replace('\\', '/', $appRoot), '/');

    if (stripos($appRootNorm, $docRootNorm) === 0) {
        $relative = substr($appRootNorm, strlen($docRootNorm));
        return rtrim($relative, '/');
    }

    return '';
}

define('BASE_URL', detect_base_url());
