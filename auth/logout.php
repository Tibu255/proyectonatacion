<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/init.php';

$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    $path = ($p['path'] !== '' && $p['path'] !== '/') ? $p['path'] : '/';
    setcookie(session_name(), '', ['expires' => time() - 42000, 'path' => $path, 'domain' => $p['domain'], 'secure' => (bool) $p['secure'], 'httponly' => (bool) $p['httponly'], 'samesite' => $p['samesite'] ?: 'Lax']);
}
session_destroy();

session_start();
set_flash('success', 'Sesión cerrada. Puedes iniciar sesión o registrarte de nuevo.');
redirect('auth/login.php');
