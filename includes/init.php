<?php

declare(strict_types=1);

/*
 * Rutas en PHP (por si ves __DIR__ o dirname en los archivos):
 * - __DIR__ es la carpeta donde está el archivo que se está ejecutando.
 * - dirname(__DIR__) sube un nivel (ej. desde includes/ va a la raíz del proyecto).
 * Así los require funcionan aunque ejecutes PHP desde otra carpeta.
 */

if (session_status() !== PHP_SESSION_ACTIVE) {
    $secure = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== '' && $_SERVER['HTTPS'] !== 'off';
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => $secure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/config/app.php';
require_once __DIR__ . '/helpers.php';
