<?php

declare(strict_types=1);

$pageTitle = $pageTitle ?? 'SwimRanksFederators';
$navActive = $navActive ?? '';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
</head>
<body class="bg-light">
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary mb-4">
        <div class="container">
            <a class="navbar-brand fw-semibold" href="<?= e(url('index.php')) ?>">SwimRanks</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMain">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navMain">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item"><a class="nav-link <?= $navActive === 'inicio' ? 'active' : '' ?>" href="<?= e(url('index.php')) ?>">Inicio</a></li>
                    <li class="nav-item"><a class="nav-link <?= $navActive === 'clubes' ? 'active' : '' ?>" href="<?= e(url('pages/clubes.php')) ?>">Clubes</a></li>
                    <li class="nav-item"><a class="nav-link <?= $navActive === 'competiciones' ? 'active' : '' ?>" href="<?= e(url('pages/competiciones.php')) ?>">Competiciones</a></li>
                    <li class="nav-item"><a class="nav-link <?= $navActive === 'rankings' ? 'active' : '' ?>" href="<?= e(url('pages/rankings.php')) ?>">Rankings</a></li>
                    <li class="nav-item"><a class="nav-link <?= $navActive === 'pruebas' ? 'active' : '' ?>" href="<?= e(url('pages/pruebas.php')) ?>">Pruebas</a></li>
                    <?php
                    $navUser = current_user();
                    if ($navUser !== null && user_es_staff_federacion($navUser)): ?>
                        <li class="nav-item"><a class="nav-link <?= $navActive === 'admin' ? 'active' : '' ?>" href="<?= e(url('admin/index.php')) ?>">Admin</a></li>
                    <?php endif; ?>
                </ul>
                <ul class="navbar-nav ms-auto">
                    <?php if ($navUser !== null): ?>
                        <li class="nav-item"><a class="nav-link <?= ($navActive ?? '') === 'perfil' ? 'active' : '' ?>" href="<?= e(url('pages/perfil.php')) ?>">Mi perfil</a></li>
                        <li class="nav-item"><span class="navbar-text text-white me-2 small"><?= e($navUser['nombre']) ?></span></li>
                        <li class="nav-item">
                            <a class="btn btn-outline-light btn-sm ms-1" href="<?= e(url('auth/logout.php')) ?>">Cerrar sesión</a>
                        </li>
                    <?php else: ?>
                        <li class="nav-item"><a class="nav-link" href="<?= e(url('auth/login.php')) ?>">Entrar</a></li>
                        <li class="nav-item"><a class="nav-link" href="<?= e(url('auth/register.php')) ?>">Registro</a></li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>
    <main class="container pb-5">
        <?php
        $flash = get_flash();
        if ($flash !== null):
            $cls = match ($flash['type']) {
                'success' => 'alert-success',
                'danger' => 'alert-danger',
                'warning' => 'alert-warning',
                default => 'alert-info',
            };
        ?>
            <div class="alert <?= $cls ?> alert-dismissible fade show" role="alert">
                <?= e($flash['message']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
