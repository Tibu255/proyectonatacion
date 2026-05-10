<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/init.php';

header('Content-Type: text/html; charset=utf-8');

$mysqlPort = 3308;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Diagnóstico SwimRanks / XAMPP</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light p-4">
    <div class="container" style="max-width: 640px;">
        <h1 class="h4 mb-3">Diagnóstico de conexión</h1>
        <ul class="list-group">
            <li class="list-group-item d-flex justify-content-between">
                Extensión <code>pdo_mysql</code>
                <?php if (extension_loaded('pdo_mysql')): ?>
                    <span class="badge text-bg-success">OK</span>
                <?php else: ?>
                    <span class="badge text-bg-danger">Falta</span>
                <?php endif; ?>
            </li>
            <li class="list-group-item d-flex justify-content-between">
                Conexión a <code>127.0.0.1:<?= (int) $mysqlPort ?></code> (MySQL)
                <?php
                $ok = false;
                $msg = '';
                try {
                    $t = new PDO('mysql:host=127.0.0.1;port=' . (int) $mysqlPort . ';charset=utf8mb4', 'root', '', [
                        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    ]);
                    $ok = true;
                } catch (Throwable $e) {
                    $msg = $e->getMessage();
                }
                ?>
                <?php if ($ok): ?>
                    <span class="badge text-bg-success">OK</span>
                <?php else: ?>
                    <span class="badge text-bg-danger">Error</span>
                <?php endif; ?>
            </li>
            <?php if (!$ok && $msg !== ''): ?>
                <li class="list-group-item small text-danger"><?= e($msg) ?></li>
            <?php endif; ?>
            <li class="list-group-item d-flex justify-content-between">
                Base <code>swimranks_federators</code>
                <?php
                $dbOk = false;
                try {
                    $t = new PDO('mysql:host=127.0.0.1;port=' . (int) $mysqlPort . ';dbname=swimranks_federators;charset=utf8mb4', 'root', '', [
                        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    ]);
                    $dbOk = true;
                } catch (Throwable $e) {
                    $dbMsg = $e->getMessage();
                }
                ?>
                <?php if ($dbOk): ?>
                    <span class="badge text-bg-success">Existe</span>
                <?php else: ?>
                    <span class="badge text-bg-warning">No accesible</span>
                <?php endif; ?>
            </li>
        </ul>

        <?php if (!$ok): ?>
            <div class="alert alert-warning mt-3">
                <strong>MySQL no está arrancado.</strong><br>
                Abre <strong>XAMPP Control Panel</strong> y pulsa <strong>Start</strong> junto a <strong>MySQL</strong>.
            </div>
        <?php elseif (!$dbOk): ?>
            <div class="alert alert-info mt-3">
                MySQL funciona, pero falta la base de datos. En phpMyAdmin importa el archivo<br>
                <code>database/swimranks_natacion.sql</code>
                <?php if (isset($dbMsg)): ?>
                    <br><small class="text-muted"><?= e($dbMsg) ?></small>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="alert alert-success mt-3">
                Todo listo. Prueba <a href="<?= e(url('auth/login.php')) ?>">login</a> o <a href="<?= e(url('auth/register.php')) ?>">registro</a>.
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
