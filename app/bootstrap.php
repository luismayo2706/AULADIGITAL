<?php
/**
 * Arranque común de la plataforma AULA DIGITAL UNOi.
 * Carga configuración, helpers, sesión segura y conexión a MySQL.
 */
if (!defined('RAIZ')) {
    define('RAIZ', dirname(__DIR__));
}

$config = require RAIZ . '/app/config.php';
$dbLocal = require RAIZ . '/config/database.local.php';
$config['db'] = $dbLocal;

// Autodetecta base_url (funciona en local /open_code/cobach-ada y en hosting en raíz).
if (empty($config['base_url'])) {
    $script = str_replace('\\', '/', dirname((string)($_SERVER['SCRIPT_NAME'] ?? '')));
    $base = preg_replace('#/admin$#', '', $script);
    if ($base === '/' || $base === '.' || $base === '\\') {
        $base = '';
    }
    $config['base_url'] = $base;
}
$GLOBALS['config'] = $config;

date_default_timezone_set($config['timezone']);
if (function_exists('mb_internal_encoding')) {
    mb_internal_encoding('UTF-8');
}

error_reporting(E_ALL);
ini_set('display_errors', $config['debug'] ? '1' : '0');
ini_set('log_errors', '1');
ini_set('error_log', RAIZ . '/app/error.log');

require RAIZ . '/app/helpers.php';
require RAIZ . '/app/Database.php';
require RAIZ . '/app/Auth.php';
require RAIZ . '/app/Repositorios.php';
require RAIZ . '/app/Graficas.php';

// Sesión segura (cookie HttpOnly + SameSite Lax).
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_name($config['session_name']);
    $cookieParams = [
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ];
    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
        $cookieParams['secure'] = true;
    }
    session_set_cookie_params($cookieParams);
    session_start();
}

// Cabeceras de seguridad básicas.
if (!headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: same-origin');
    header('X-XSS-Protection: 0');
}
