<?php

declare(strict_types=1);

/**
 * Prefijo URL del proyecto en el servidor (ej. /proyecto).
 * Sirve para enlaces y redirecciones desde auth/, pages/, admin/.
 */
function project_web_base(): string
{
    static $cached = null;
    if ($cached !== null) {
        return $cached;
    }

    $script = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
    $script = str_replace('\\', '/', $script);
    $dir = dirname($script);

    foreach (['/pages', '/auth', '/admin'] as $suffix) {
        if (str_ends_with($dir, $suffix)) {
            $parent = dirname($dir);
            $cached = ($parent === '/' || $parent === '.') ? '' : rtrim($parent, '/');

            return $cached;
        }
    }

    if ($dir === '/' || $dir === '.') {
        $cached = '';
    } else {
        $cached = rtrim($dir, '/');
    }

    return $cached;
}

/** Ruta absoluta en el sitio, ej. url('auth/login.php') → /proyecto/auth/login.php */
function url(string $path): string
{
    $path = ltrim(str_replace('\\', '/', $path), '/');
    $base = project_web_base();

    return ($base === '' ? '' : $base) . '/' . $path;
}
