<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/init.php';

require_login();

$pageTitle = 'Inicio';
$navActive = 'inicio';

$user = current_user();
$errorMsg = null;
$stats = ['clubes' => 0, 'nadadores' => 0, 'competiciones' => 0];

try {
    $pdo = db();
    $stats['clubes'] = (int) $pdo->query('SELECT COUNT(*) FROM club')->fetchColumn();
    $stats['nadadores'] = (int) $pdo->query('SELECT COUNT(*) FROM nadador WHERE activo = 1')->fetchColumn();
    $stats['competiciones'] = (int) $pdo->query('SELECT COUNT(*) FROM competicion')->fetchColumn();
} catch (Throwable $e) {
    $errorMsg = $e instanceof RuntimeException ? $e->getMessage() : 'Sin conexión a la base de datos.';
}

require __DIR__ . '/includes/header.php';
?>

        <div class="row mb-4">
            <div class="col-lg-8 mx-auto text-center">
                <h1 class="h2 mb-2">SwimRanksFederators</h1>
                <p class="lead text-muted mb-0">Rankings, clubes y competiciones de natación federada.</p>
            </div>
        </div>

        <?php if ($errorMsg !== null): ?>
            <div class="alert alert-warning"><?= e($errorMsg) ?> · <a href="<?= e(url('pages/diagnostico.php')) ?>">Diagnóstico</a></div>
        <?php endif; ?>

        <div class="alert alert-light border mb-4">
            Hola, <strong><?= e($user['nombre']) ?></strong>.
            Rol: <span class="badge bg-secondary"><?= e(rol_etiqueta($user['rol'])) ?></span>
            <?php if (user_es_staff_federacion($user)): ?>
                · <a href="<?= e(url('admin/index.php')) ?>">Ir al panel Admin</a>
            <?php endif; ?>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-md-4">
                <div class="card h-100 shadow-sm border-0 bg-primary text-white">
                    <div class="card-body">
                        <div class="fs-2 fw-bold"><?= $stats['clubes'] ?></div>
                        <div class="opacity-75">Clubes</div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card h-100 shadow-sm border-0 bg-primary text-white bg-opacity-90">
                    <div class="card-body">
                        <div class="fs-2 fw-bold"><?= $stats['nadadores'] ?></div>
                        <div class="opacity-75">Nadadores</div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card h-100 shadow-sm border-0 bg-primary text-white bg-opacity-75">
                    <div class="card-body">
                        <div class="fs-2 fw-bold"><?= $stats['competiciones'] ?></div>
                        <div class="opacity-75">Competiciones</div>
                    </div>
                </div>
            </div>
        </div>

        <h2 class="h5 mb-3">Accesos rápidos</h2>
        <div class="row g-3">
            <div class="col-6 col-md-4 col-lg-2">
                <a href="<?= e(url('pages/clubes.php')) ?>" class="card text-decoration-none text-dark h-100 shadow-sm">
                    <div class="card-body text-center py-3">
                        <span class="small fw-semibold">Clubes</span>
                    </div>
                </a>
            </div>
            <div class="col-6 col-md-4 col-lg-2">
                <a href="<?= e(url('pages/competiciones.php')) ?>" class="card text-decoration-none text-dark h-100 shadow-sm">
                    <div class="card-body text-center py-3">
                        <span class="small fw-semibold">Competiciones</span>
                    </div>
                </a>
            </div>
            <div class="col-6 col-md-4 col-lg-2">
                <a href="<?= e(url('pages/rankings.php')) ?>" class="card text-decoration-none text-dark h-100 shadow-sm">
                    <div class="card-body text-center py-3">
                        <span class="small fw-semibold">Rankings</span>
                    </div>
                </a>
            </div>
            <div class="col-6 col-md-4 col-lg-2">
                <a href="<?= e(url('pages/pruebas.php')) ?>" class="card text-decoration-none text-dark h-100 shadow-sm">
                    <div class="card-body text-center py-3">
                        <span class="small fw-semibold">Pruebas</span>
                    </div>
                </a>
            </div>
            <div class="col-6 col-md-4 col-lg-2">
                <a href="<?= e(url('pages/perfil.php')) ?>" class="card text-decoration-none text-dark h-100 shadow-sm">
                    <div class="card-body text-center py-3">
                        <span class="small fw-semibold">Mi perfil</span>
                    </div>
                </a>
            </div>
        </div>

<?php require __DIR__ . '/includes/footer.php'; ?>
