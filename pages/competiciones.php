<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/init.php';

$pageTitle = 'Competiciones';
$navActive = 'competiciones';

$detalleId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$errorMsg = null;
$lista = [];
$listaProximas = [];
$listaPasadas = [];
$temporadas = [];
$temporadaSeleccionId = 0;
$today = (new DateTimeImmutable('today'))->format('Y-m-d');
$detalle = null;
$pruebasMeet = [];

$estadoBadge = static function (string $estado): string {
    return match ($estado) {
        'publicada' => 'success',
        'en_curso' => 'primary',
        'finalizada' => 'secondary',
        'cancelada' => 'danger',
        default => 'warning',
    };
};

try {
    $pdo = db();
    $temporadas = $pdo->query(
        'SELECT id_temporada, nombre, fecha_inicio, fecha_fin FROM temporada ORDER BY fecha_inicio DESC'
    )->fetchAll();

    $idsTemporada = [];
    foreach ($temporadas as $trow) {
        $idsTemporada[(int) $trow['id_temporada']] = true;
    }

    if ($temporadas !== []) {
        $temporadaSeleccionId = isset($_GET['temporada']) ? (int) $_GET['temporada'] : 0;
        if ($temporadaSeleccionId === 0 || !isset($idsTemporada[$temporadaSeleccionId])) {
            $stCur = $pdo->query(
                'SELECT id_temporada FROM temporada
                 WHERE CURDATE() BETWEEN fecha_inicio AND fecha_fin
                 ORDER BY fecha_inicio DESC LIMIT 1'
            );
            $cur = $stCur->fetch();
            if ($cur !== false) {
                $temporadaSeleccionId = (int) $cur['id_temporada'];
            } else {
                $temporadaSeleccionId = (int) $temporadas[0]['id_temporada'];
            }
        }
    }

    $sqlLista = 'SELECT c.id_competicion, c.nombre, c.fecha_inicio, c.fecha_fin, c.sede, c.estado,
                c.id_temporada,
                tp.codigo AS piscina_codigo, tp.nombre AS piscina_nombre,
                pi.nombre AS instalacion_nombre, pi.ciudad AS instalacion_ciudad,
                pl.nombre AS plantilla_nombre,
                cl.nombre AS organizador,
                tem.nombre AS temporada_nombre
         FROM competicion c
         INNER JOIN tipo_piscina tp ON tp.id_tipo_piscina = c.id_tipo_piscina
         LEFT JOIN piscina pi ON pi.id_piscina = c.id_piscina
         LEFT JOIN plantilla_competicion pl ON pl.id_plantilla = c.id_plantilla
         LEFT JOIN club cl ON cl.id_club = c.id_club_organizador
         LEFT JOIN temporada tem ON tem.id_temporada = c.id_temporada';

    if ($temporadas === [] || $temporadaSeleccionId === 0) {
        $lista = $pdo->query(
            $sqlLista . ' ORDER BY c.fecha_inicio DESC'
        )->fetchAll();
    } else {
        $stL = $pdo->prepare(
            $sqlLista . ' WHERE (
                c.id_temporada = ?
                OR (
                    c.id_temporada IS NULL
                    AND c.fecha_inicio <= (SELECT fecha_fin FROM temporada WHERE id_temporada = ?)
                    AND c.fecha_fin >= (SELECT fecha_inicio FROM temporada WHERE id_temporada = ?)
                )
            ) ORDER BY c.fecha_inicio DESC'
        );
        $stL->execute([$temporadaSeleccionId, $temporadaSeleccionId, $temporadaSeleccionId]);
        $lista = $stL->fetchAll();
    }

    foreach ($lista as $row) {
        if ((string) $row['fecha_fin'] >= $today) {
            $listaProximas[] = $row;
        } else {
            $listaPasadas[] = $row;
        }
    }
    usort($listaProximas, static function (array $a, array $b): int {
        return strcmp((string) $a['fecha_inicio'], (string) $b['fecha_inicio']);
    });
    usort($listaPasadas, static function (array $a, array $b): int {
        return -strcmp((string) $a['fecha_inicio'], (string) $b['fecha_inicio']);
    });

    if ($detalleId > 0) {
        $st = $pdo->prepare(
            'SELECT c.*, tp.codigo AS piscina_codigo, tp.nombre AS piscina_nombre, tp.longitud_vano_m,
                    pi.nombre AS instalacion_nombre, pi.ciudad AS instalacion_ciudad,
                    pl.nombre AS plantilla_nombre,
                    cl.nombre AS organizador,
                    tem.nombre AS temporada_nombre
             FROM competicion c
             INNER JOIN tipo_piscina tp ON tp.id_tipo_piscina = c.id_tipo_piscina
             LEFT JOIN piscina pi ON pi.id_piscina = c.id_piscina
             LEFT JOIN plantilla_competicion pl ON pl.id_plantilla = c.id_plantilla
             LEFT JOIN club cl ON cl.id_club = c.id_club_organizador
             LEFT JOIN temporada tem ON tem.id_temporada = c.id_temporada
             WHERE c.id_competicion = ?'
        );
        $st->execute([$detalleId]);
        $detalle = $st->fetch() ?: null;

        if ($detalle !== null) {
            $st2 = $pdo->prepare(
                'SELECT cp.dia_evento, cp.sesion, cp.orden_calendario, p.nombre_corto, p.nombre_largo, p.codigo_oficial
                 FROM competicion_prueba cp
                 INNER JOIN prueba p ON p.id_prueba = cp.id_prueba
                 WHERE cp.id_competicion = ?
                 ORDER BY cp.orden_calendario, p.orden_listado'
            );
            $st2->execute([$detalleId]);
            $pruebasMeet = $st2->fetchAll();
        }
    }
} catch (Throwable $e) {
    $errorMsg = $e instanceof RuntimeException ? $e->getMessage() : 'No se pudo cargar la información.';
}

require dirname(__DIR__) . '/includes/header.php';
?>

        <h1 class="h3 mb-3">Competiciones</h1>

        <?php if (user_es_staff_federacion()): ?>
            <p class="mb-3">
                <a href="<?= e(url('admin/competicion_nueva.php')) ?>" class="btn btn-primary btn-sm">Nueva competición desde plantilla</a>
            </p>
        <?php endif; ?>

        <?php if ($errorMsg !== null): ?>
            <div class="alert alert-danger"><?= e($errorMsg) ?></div>
        <?php endif; ?>

        <?php if ($detalle !== null): ?>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="<?= e($temporadaSeleccionId > 0 ? url('pages/competiciones.php') . '?temporada=' . $temporadaSeleccionId : url('pages/competiciones.php')) ?>">Competiciones</a></li>
                    <li class="breadcrumb-item active" aria-current="page"><?= e($detalle['nombre']) ?></li>
                </ol>
            </nav>
            <div class="card shadow-sm mb-4">
                <div class="card-body">
                    <h2 class="h5"><?= e($detalle['nombre']) ?></h2>
                    <?php if (trim((string) ($detalle['plantilla_nombre'] ?? '')) !== ''): ?>
                        <p class="mb-1 small text-muted">Plantilla: <strong><?= e((string) $detalle['plantilla_nombre']) ?></strong></p>
                    <?php endif; ?>
                    <?php if (trim((string) ($detalle['temporada_nombre'] ?? '')) !== ''): ?>
                        <p class="mb-1"><strong>Temporada:</strong> <?= e((string) $detalle['temporada_nombre']) ?></p>
                    <?php endif; ?>
                    <p class="mb-1"><strong>Fechas:</strong> <?= e($detalle['fecha_inicio']) ?> → <?= e($detalle['fecha_fin']) ?></p>
                    <p class="mb-1"><strong>Instalación:</strong> <?php
                        $ins = trim((string) ($detalle['instalacion_nombre'] ?? ''));
                        $ciu = trim((string) ($detalle['instalacion_ciudad'] ?? ''));
                        if ($ins !== '') {
                            echo e($ins . ($ciu !== '' ? ' · ' . $ciu : ''));
                        } elseif (trim((string) ($detalle['sede'] ?? '')) !== '') {
                            echo e((string) $detalle['sede']);
                        } else {
                            echo '—';
                        }
                    ?></p>
                    <p class="mb-1"><strong>Piscina:</strong> <?= e($detalle['piscina_nombre']) ?> (<?= e((string) $detalle['longitud_vano_m']) ?> m)</p>
                    <p class="mb-1"><strong>Organiza:</strong> <?= e($detalle['organizador'] ?? '—') ?></p>
                    <p class="mb-0">
                        <span class="badge bg-<?= e($estadoBadge($detalle['estado'])) ?>"><?= e($detalle['estado']) ?></span>
                    </p>
                </div>
            </div>

            <h3 class="h6">Pruebas del encuentro</h3>
            <?php if ($pruebasMeet === []): ?>
                <p class="text-muted">No hay pruebas programadas.</p>
            <?php else: ?>
                <ul class="list-group shadow-sm mb-4">
                    <?php foreach ($pruebasMeet as $cp): ?>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <span><?= e($cp['nombre_corto']) ?> — <small class="text-muted"><?= e($cp['codigo_oficial']) ?></small></span>
                            <small class="text-muted"><?= e($cp['sesion'] ?? '') ?> <?= e($cp['dia_evento'] ?? '') ?></small>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
            <?php
            $qsVolver = 'pages/competiciones.php';
            if ($temporadaSeleccionId > 0) {
                $qsVolver .= '?temporada=' . $temporadaSeleccionId;
            }
            ?>
            <a href="<?= e(url($qsVolver)) ?>" class="btn btn-outline-secondary btn-sm">← Volver al listado</a>

        <?php elseif ($detalleId > 0 && $detalle === null): ?>
            <div class="alert alert-warning">No existe esa competición.</div>
            <?php
            $qsVolver = 'pages/competiciones.php';
            if ($temporadaSeleccionId > 0) {
                $qsVolver .= '?temporada=' . $temporadaSeleccionId;
            }
            ?>
            <a href="<?= e(url($qsVolver)) ?>" class="btn btn-outline-secondary btn-sm">← Volver al listado</a>

        <?php else: ?>
            <?php if ($temporadas !== []): ?>
                <form method="get" action="<?= e(url('pages/competiciones.php')) ?>" class="row g-2 align-items-end mb-4">
                    <div class="col-auto">
                        <label for="filtro_temporada" class="form-label mb-0 small text-muted">Temporada</label>
                        <select class="form-select form-select-sm" id="filtro_temporada" name="temporada" onchange="this.form.submit()">
                            <?php foreach ($temporadas as $trow): ?>
                                <option value="<?= (int) $trow['id_temporada'] ?>"<?= (int) $trow['id_temporada'] === $temporadaSeleccionId ? ' selected' : '' ?>>
                                    <?= e($trow['nombre']) ?> (<?= e($trow['fecha_inicio']) ?> — <?= e($trow['fecha_fin']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </form>
            <?php endif; ?>

            <?php if ($lista === [] && $errorMsg === null): ?>
                <div class="alert alert-info">
                    <?php if ($temporadas === []): ?>
                        No hay competiciones registradas.
                    <?php else: ?>
                        No hay competiciones en la temporada seleccionada.
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <?php
                $qDet = static function (int $idComp) use ($temporadaSeleccionId): string {
                    $q = ['id' => (string) $idComp];
                    if ($temporadaSeleccionId > 0) {
                        $q['temporada'] = (string) $temporadaSeleccionId;
                    }
                    return url('pages/competiciones.php') . '?' . http_build_query($q);
                };
                $celdaInst = static function (array $row): void {
                    $ins = trim((string) ($row['instalacion_nombre'] ?? ''));
                    $ciu = trim((string) ($row['instalacion_ciudad'] ?? ''));
                    if ($ins !== '') {
                        echo e($ins . ($ciu !== '' ? ' · ' . $ciu : ''));
                    } elseif (trim((string) ($row['sede'] ?? '')) !== '') {
                        echo e((string) $row['sede']);
                    } else {
                        echo '—';
                    }
                };
                ?>

                <h2 class="h5 mb-3">Próximas y en curso</h2>
                <?php if ($listaProximas === []): ?>
                    <p class="text-muted small mb-4">No hay competiciones programadas en esta temporada (con fecha de fin hoy o posterior).</p>
                <?php else: ?>
                    <div class="table-responsive shadow-sm bg-white rounded mb-4">
                        <table class="table table-hover mb-0 align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>Nombre</th>
                                    <th>Fechas</th>
                                    <th>Temporada</th>
                                    <th>Vaso</th>
                                    <th>Instalación</th>
                                    <th>Plantilla</th>
                                    <th>Estado</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($listaProximas as $row): ?>
                                    <tr>
                                        <td><strong><?= e($row['nombre']) ?></strong></td>
                                        <td><?= e($row['fecha_inicio']) ?> — <?= e($row['fecha_fin']) ?></td>
                                        <td><small><?= trim((string) ($row['temporada_nombre'] ?? '')) !== '' ? e((string) $row['temporada_nombre']) : '—' ?></small></td>
                                        <td><span class="badge bg-light text-dark border"><?= e($row['piscina_codigo']) ?></span></td>
                                        <td><small><?php $celdaInst($row); ?></small></td>
                                        <td><small><?= trim((string) ($row['plantilla_nombre'] ?? '')) !== '' ? e((string) $row['plantilla_nombre']) : '—' ?></small></td>
                                        <td><span class="badge bg-<?= e($estadoBadge($row['estado'])) ?>"><?= e($row['estado']) ?></span></td>
                                        <td><a class="btn btn-sm btn-outline-primary" href="<?= e($qDet((int) $row['id_competicion'])) ?>">Detalle</a></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>

                <h2 class="h5 mb-3">Celebradas (pasadas)</h2>
                <?php if ($listaPasadas === []): ?>
                    <p class="text-muted small mb-0">No hay competiciones ya celebradas en esta temporada.</p>
                <?php else: ?>
                    <div class="table-responsive shadow-sm bg-white rounded">
                        <table class="table table-hover mb-0 align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>Nombre</th>
                                    <th>Fechas</th>
                                    <th>Temporada</th>
                                    <th>Vaso</th>
                                    <th>Instalación</th>
                                    <th>Plantilla</th>
                                    <th>Estado</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($listaPasadas as $row): ?>
                                    <tr>
                                        <td><strong><?= e($row['nombre']) ?></strong></td>
                                        <td><?= e($row['fecha_inicio']) ?> — <?= e($row['fecha_fin']) ?></td>
                                        <td><small><?= trim((string) ($row['temporada_nombre'] ?? '')) !== '' ? e((string) $row['temporada_nombre']) : '—' ?></small></td>
                                        <td><span class="badge bg-light text-dark border"><?= e($row['piscina_codigo']) ?></span></td>
                                        <td><small><?php $celdaInst($row); ?></small></td>
                                        <td><small><?= trim((string) ($row['plantilla_nombre'] ?? '')) !== '' ? e((string) $row['plantilla_nombre']) : '—' ?></small></td>
                                        <td><span class="badge bg-<?= e($estadoBadge($row['estado'])) ?>"><?= e($row['estado']) ?></span></td>
                                        <td><a class="btn btn-sm btn-outline-primary" href="<?= e($qDet((int) $row['id_competicion'])) ?>">Detalle</a></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        <?php endif; ?>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
