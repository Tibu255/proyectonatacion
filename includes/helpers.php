<?php

declare(strict_types=1);

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_verify(?string $token): bool
{
    return $token !== null
        && isset($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

function redirect(string $path): never
{
    if (preg_match('#^https?://#i', $path)) {
        header('Location: ' . $path);
        exit;
    }
    header('Location: ' . url($path));
    exit;
}

function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function get_flash(): ?array
{
    if (empty($_SESSION['flash'])) {
        return null;
    }
    $f = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $f;
}

function current_user(): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }
    return [
        'id' => (int) $_SESSION['user_id'],
        'email' => $_SESSION['user_email'] ?? '',
        'nombre' => $_SESSION['user_nombre'] ?? '',
        'rol' => $_SESSION['user_rol'] ?? '',
    ];
}

function require_login(): void
{
    if (current_user() === null) {
        set_flash('warning', 'Inicia sesión para continuar.');
        redirect('auth/login.php');
    }
}

function e(?string $s): string
{
    return htmlspecialchars($s ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Tiempo almacenado en centésimas de segundo totales → m:ss.cs */
function format_swim_time(?int $centesimas): string
{
    if ($centesimas === null) {
        return '—';
    }
    $frac = $centesimas % 100;
    $totalSeg = intdiv($centesimas, 100);
    $min = intdiv($totalSeg, 60);
    $seg = $totalSeg % 60;

    return sprintf('%d:%02d.%02d', $min, $seg, $frac);
}

function require_role(string ...$roles): void
{
    require_login();
    $u = current_user();
    if ($u === null || !in_array($u['rol'], $roles, true)) {
        set_flash('danger', 'No tienes permiso para acceder a esa sección.');
        redirect('index.php');
    }
}

/** Personal de federación: administrador del sistema o usuario con rol federación. */
function user_es_staff_federacion(?array $user = null): bool
{
    $u = $user ?? current_user();
    if ($u === null) {
        return false;
    }

    return in_array($u['rol'], ['admin', 'federacion'], true);
}

function require_federacion_staff(): void
{
    require_login();
    if (!user_es_staff_federacion()) {
        set_flash('danger', 'No tienes permiso para acceder a esa sección.');
        redirect('index.php');
    }
}

function rol_etiqueta(string $rol): string
{
    return match ($rol) {
        'admin' => 'Administrador',
        'federacion' => 'Federación',
        'club' => 'Club',
        'entrenador' => 'Entrenador',
        'nadador' => 'Nadador',
        default => $rol,
    };
}
