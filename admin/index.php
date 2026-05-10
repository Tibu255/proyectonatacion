<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/init.php';

require_federacion_staff();

$pageTitle = 'Administración';
$navActive = 'admin';

$errorMsg = null;
$stats = [];

try {
    $pdo = db();
    $stats = [
        'clubes' => (int) $pdo->query('SELECT COUNT(*) FROM club')->fetchColumn(),
        'nadadores' => (int) $pdo->query('SELECT COUNT(*) FROM nadador WHERE activo = 1')->fetchColumn(),
        'competiciones' => (int) $pdo->query('SELECT COUNT(*) FROM competicion')->fetchColumn(),
        'usuarios' => (int) $pdo->query('SELECT COUNT(*) FROM usuario WHERE activo = 1')->fetchColumn(),
    ];
} catch (Throwable $e) {
    $errorMsg = $e instanceof RuntimeException ? $e->getMessage() : 'Error de conexión.';
}

require dirname(__DIR__) . '/includes/header.php';
?>

        <h1 class="h3 mb-3">Panel federación</h1>
        <p class="text-muted">Resumen del sistema (administrador o personal federación).</p>

        <?php if ($errorMsg !== null): ?>
            <div class="alert alert-danger"><?= e($errorMsg) ?></div>
        <?php else: ?>
            <div class="row g-3 mb-4">
                <?php foreach (['clubes' => 'Clubes', 'nadadores' => 'Nadadores activos', 'competiciones' => 'Competiciones', 'usuarios' => 'Usuarios'] as $key => $label): ?>
                    <div class="col-6 col-md-3">
                        <div class="card shadow-sm h-100 border-primary border-opacity-25">
                            <div class="card-body text-center">
                                <div class="display-6 text-primary"><?= $stats[$key] ?></div>
                                <div class="small text-muted"><?= e($label) ?></div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="list-group shadow-sm">
                <a href="<?= e(url('admin/competicion_nueva.php')) ?>" class="list-group-item list-group-item-action list-group-item-primary">Nueva competición (desde plantilla)</a>
                <a href="<?= e(url('pages/clubes.php')) ?>" class="list-group-item list-group-item-action">Gestionar vista → Clubes</a>
                <a href="<?= e(url('pages/competiciones.php')) ?>" class="list-group-item list-group-item-action">Gestionar vista → Competiciones</a>
                <a href="<?= e(url('pages/clubes.php')) ?>" class="list-group-item list-group-item-action">Gestionar vista → Clubes y nadadores</a>
                <a href="<?= e(url('pages/rankings.php')) ?>" class="list-group-item list-group-item-action">Ver rankings</a>
            </div>
            <p class="small text-muted mt-3 mb-0">
                Las plantillas de competición viven en la tabla <code>plantilla_competicion</code> (puedes ampliarlas desde phpMyAdmin o nuevas pantallas).
            </p>
        <?php endif; ?>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
