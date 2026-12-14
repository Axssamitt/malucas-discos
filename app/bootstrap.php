<?php
declare(strict_types=1);

/** Ponto de entrada comum de todas as páginas públicas e do admin. */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/security.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/cart.php';

date_default_timezone_set(md_config()['timezone']);
md_security_headers();
md_session_start();

if (md_config()['app_env'] !== 'production') {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
    error_reporting(E_ALL & ~E_DEPRECATED);
}
