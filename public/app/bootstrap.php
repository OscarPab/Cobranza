<?php
declare(strict_types=1);

date_default_timezone_set('America/Mexico_City');
mb_internal_encoding('UTF-8');

// La configuración con contraseñas vive FUERA de public_html en el servidor (~/cobranza-private/config.php).
// Local/Docker: config.php en la raíz del proyecto.
$__cfg = null;
foreach ([dirname(__DIR__, 4) . '/cobranza-private', dirname(__DIR__, 4) . '/app-private', dirname(__DIR__, 2)] as $__dir) {
    if (is_file($__dir . '/config.php')) {
        $__cfg = require $__dir . '/config.php';
        define('APP_PRIVATE', $__dir);
        break;
    }
}
if (!is_array($__cfg)) {
    http_response_code(500);
    exit('Falta config.php. Copia config.example.php a config.php y rellénalo.');
}
$GLOBALS['CONFIG'] = $__cfg;

// Las páginas dinámicas nunca se guardan en caché (el hosting cachea incluso respuestas 404 por unos segundos).
if (PHP_SAPI !== 'cli') { header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0'); header('Pragma: no-cache'); }

if (!empty($__cfg['debug'])) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
}

require __DIR__ . '/db.php';
require __DIR__ . '/helpers.php';
require __DIR__ . '/pey.php';
require __DIR__ . '/auth.php';
require __DIR__ . '/billing.php';
