<?php



declare(strict_types=1);



require_once dirname(__DIR__) . '/includes/init.php';



$pageTitle = 'Clubes';

$navActive = 'clubes';



$clubDetalleId = isset($_GET['club']) ? (int) $_GET['club'] : 0;

$errorMsg = null;

$clubes = [];

$clubDetalle = null;

$nadadoresClub = [];



try {

    $pdo = db();



    if ($clubDetalleId > 0) {

        $st = $pdo->prepare(

            'SELECT c.id_club, c.nombre, c.codigo_federacion, c.ciudad

             FROM club c

             WHERE c.id_club = ?'

        );

        $st->execute([$clubDetalleId]);

        $clubDetalle = $st->fetch() ?: null;



        if ($clubDetalle !== null) {

            $pageTitle = 'Club: ' . $clubDetalle['nombre'];

            $st2 = $pdo->prepare(

                'SELECT n.id_nadador, n.nombre, n.apellidos, n.fecha_nacimiento, n.sexo, n.licencia_federacion

                 FROM nadador n

                 WHERE n.id_club = ? AND n.activo = 1

                 ORDER BY n.apellidos, n.nombre'

            );

            $st2->execute([$clubDetalleId]);

            $nadadoresClub = $st2->fetchAll();

        }

    } else {

        $clubes = $pdo->query(

            'SELECT c.id_club, c.nombre, c.codigo_federacion, c.ciudad,

                    (SELECT COUNT(*) FROM nadador n WHERE n.id_club = c.id_club AND n.activo = 1) AS num_nadadores

             FROM club c

             ORDER BY c.nombre'

        )->fetchAll();

    }

} catch (Throwable $e) {

    $errorMsg = $e instanceof RuntimeException ? $e->getMessage() : 'No se pudo cargar el listado.';

}



require dirname(__DIR__) . '/includes/header.php';

?>



        <?php if ($clubDetalleId > 0): ?>



            <nav aria-label="Migas" class="mb-2">

                <ol class="breadcrumb mb-0 small">

                    <li class="breadcrumb-item"><a href="<?= e(url('pages/clubes.php')) ?>">Clubes</a></li>

                    <li class="breadcrumb-item active" aria-current="page"><?= e($clubDetalle['nombre'] ?? 'Club') ?></li>

                </ol>

            </nav>



            <h1 class="h3 mb-2"><?= e($clubDetalle['nombre'] ?? 'Club') ?></h1>



            <?php if ($errorMsg !== null): ?>

                <div class="alert alert-danger"><?= e($errorMsg) ?></div>

            <?php elseif ($clubDetalle === null): ?>

                <div class="alert alert-warning">No existe ese club o el identificador no es válido.</div>

                <p class="mb-0"><a href="<?= e(url('pages/clubes.php')) ?>" class="btn btn-outline-primary btn-sm">Volver al listado de clubes</a></p>

            <?php else: ?>

                <p class="text-muted mb-3">

                    Código federación: <code><?= e($clubDetalle['codigo_federacion'] ?? '—') ?></code>

                    · Ciudad: <?= e($clubDetalle['ciudad'] ?? '—') ?>

                </p>

                <h2 class="h6 text-uppercase text-muted">Nadadores federados (activos)</h2>

                <?php if ($nadadoresClub === []): ?>

                    <p class="text-muted">Este club no tiene nadadores activos en el sistema.</p>

                <?php else: ?>

                    <div class="table-responsive shadow-sm bg-white rounded">

                        <table class="table table-hover mb-0 align-middle small">

                            <thead class="table-light">

                                <tr>

                                    <th>Nombre</th>

                                    <th>Nacimiento</th>

                                    <th>Sexo</th>

                                    <th>Licencia</th>

                                </tr>

                            </thead>

                            <tbody>

                                <?php foreach ($nadadoresClub as $n): ?>

                                    <tr>

                                        <td><?= e($n['nombre'] . ' ' . $n['apellidos']) ?></td>

                                        <td><?= e($n['fecha_nacimiento']) ?></td>

                                        <td><?= e($n['sexo']) ?></td>

                                        <td><code><?= e($n['licencia_federacion'] ?? '—') ?></code></td>

                                    </tr>

                                <?php endforeach; ?>

                            </tbody>

                        </table>

                    </div>

                <?php endif; ?>

                <p class="mt-3 mb-0">

                    <a href="<?= e(url('pages/clubes.php')) ?>" class="btn btn-outline-secondary btn-sm">Volver a clubes</a>

                </p>

            <?php endif; ?>



        <?php else: ?>



            <h1 class="h3 mb-3">Clubes registrados</h1>

            <p class="text-muted">Entra en un club para ver la relación de nadadores federados en este momento.</p>



            <?php if ($errorMsg !== null): ?>

                <div class="alert alert-danger"><?= e($errorMsg) ?></div>

            <?php elseif ($clubes === []): ?>

                <div class="alert alert-info">No hay clubes en la base de datos.</div>

            <?php else: ?>

                <div class="table-responsive shadow-sm bg-white rounded">

                    <table class="table table-hover mb-0 align-middle">

                        <thead class="table-light">

                            <tr>

                                <th>Club</th>

                                <th>Código federación</th>

                                <th>Ciudad</th>

                                <th class="text-end">Nadadores</th>

                            </tr>

                        </thead>

                        <tbody>

                            <?php foreach ($clubes as $c): ?>

                                <tr>

                                    <td>

                                        <a href="<?= e(url('pages/clubes.php?club=' . (int) $c['id_club'])) ?>" class="fw-semibold text-decoration-none">

                                            <?= e($c['nombre']) ?>

                                        </a>

                                    </td>

                                    <td><?= e($c['codigo_federacion'] ?? '—') ?></td>

                                    <td><?= e($c['ciudad'] ?? '—') ?></td>

                                    <td class="text-end">

                                        <a href="<?= e(url('pages/clubes.php?club=' . (int) $c['id_club'])) ?>" class="badge text-bg-primary text-decoration-none">

                                            <?= (int) $c['num_nadadores'] ?>

                                        </a>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

            <?php endif; ?>



        <?php endif; ?>



<?php require dirname(__DIR__) . '/includes/footer.php'; ?>

