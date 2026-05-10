<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/init.php';

require_federacion_staff();

$pageTitle = 'Nueva competición';
$navActive = 'admin';

$errors = [];
$plantillas = [];
$temporadas = [];

try {
    $pdo = db();
    $plantillas = $pdo->query(
        'SELECT pl.id_plantilla, pl.nombre, pl.notas, tp.codigo AS tipo_codigo, pi.nombre AS piscina_nombre, pi.ciudad AS piscina_ciudad
         FROM plantilla_competicion pl
         INNER JOIN tipo_piscina tp ON tp.id_tipo_piscina = pl.id_tipo_piscina
         LEFT JOIN piscina pi ON pi.id_piscina = pl.id_piscina
         ORDER BY pl.nombre ASC'
    )->fetchAll();
    $temporadas = $pdo->query(
        'SELECT id_temporada, nombre FROM temporada ORDER BY fecha_inicio DESC'
    )->fetchAll();
} catch (Throwable $e) {
    $errors[] = $e instanceof RuntimeException ? $e->getMessage() : 'No se pudo cargar el formulario.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $errors === []) {
    if (!csrf_verify($_POST['csrf'] ?? null)) {
        $errors[] = 'Sesión de seguridad inválida. Vuelve a intentarlo.';
    } else {
        $idPlantilla = (int) ($_POST['id_plantilla'] ?? 0);
        $idTemporada = (int) ($_POST['id_temporada'] ?? 0);
        $nombre = trim((string) ($_POST['nombre'] ?? ''));
        $fechaIni = trim((string) ($_POST['fecha_inicio'] ?? ''));
        $fechaFin = trim((string) ($_POST['fecha_fin'] ?? ''));
        $estado = (string) ($_POST['estado'] ?? 'borrador');
        $notas = trim((string) ($_POST['notas'] ?? ''));

        $estadosOk = ['borrador', 'publicada', 'en_curso', 'finalizada', 'cancelada'];
        if (!in_array($estado, $estadosOk, true)) {
            $estado = 'borrador';
        }

        if ($idPlantilla <= 0) {
            $errors[] = 'Elige una plantilla de competición.';
        }
        if ($nombre === '') {
            $errors[] = 'Indica el nombre de esta edición.';
        }
        if ($fechaIni === '' || $fechaFin === '') {
            $errors[] = 'Indica fecha de inicio y fin.';
        }
        if ($fechaIni !== '' && $fechaFin !== '' && $fechaIni > $fechaFin) {
            $errors[] = 'La fecha de fin debe ser posterior o igual a la de inicio.';
        }

        if ($errors === []) {
            try {
                $st = db()->prepare(
                    'SELECT id_plantilla, nombre AS plantilla_nombre, id_temporada, id_club_organizador, id_tipo_piscina, id_piscina
                     FROM plantilla_competicion WHERE id_plantilla = ? LIMIT 1'
                );
                $st->execute([$idPlantilla]);
                $pl = $st->fetch();
                if ($pl === false) {
                    $errors[] = 'Plantilla no encontrada.';
                } else {
                    $idTempFinal = $idTemporada > 0 ? $idTemporada : ($pl['id_temporada'] !== null ? (int) $pl['id_temporada'] : null);
                    $ins = db()->prepare(
                        'INSERT INTO competicion (id_temporada, id_plantilla, nombre, fecha_inicio, fecha_fin, id_tipo_piscina, id_piscina, sede, id_club_organizador, estado, notas)
                         VALUES (?, ?, ?, ?, ?, ?, ?, NULL, ?, ?, ?)'
                    );
                    $ins->execute([
                        $idTempFinal,
                        $idPlantilla,
                        $nombre,
                        $fechaIni,
                        $fechaFin,
                        (int) $pl['id_tipo_piscina'],
                        $pl['id_piscina'] !== null ? (int) $pl['id_piscina'] : null,
                        $pl['id_club_organizador'] !== null ? (int) $pl['id_club_organizador'] : null,
                        $estado,
                        $notas === '' ? null : $notas,
                    ]);
                    $newId = (int) db()->lastInsertId();
                    set_flash('success', 'Competición creada. Puedes añadir pruebas al calendario desde la base de datos o en una próxima pantalla.');
                    redirect('pages/competiciones.php?id=' . $newId);
                }
            } catch (Throwable $e) {
                $errors[] = $e instanceof RuntimeException ? $e->getMessage() : 'No se pudo guardar.';
            }
        }
    }
}

require dirname(__DIR__) . '/includes/header.php';
?>

        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="<?= e(url('admin/index.php')) ?>">Admin</a></li>
                <li class="breadcrumb-item active" aria-current="page">Nueva competición</li>
            </ol>
        </nav>

        <h1 class="h3 mb-3">Nueva competición desde plantilla</h1>
        <p class="text-muted">Se rellenan vaso, instalación y club organizador según la plantilla. Indica el nombre de esta edición y las fechas.</p>

        <?php foreach ($errors as $msg): ?>
            <div class="alert alert-danger py-2"><?= e($msg) ?></div>
        <?php endforeach; ?>

        <?php if ($plantillas === [] && $errors === []): ?>
            <div class="alert alert-warning">No hay plantillas. Importa la base actualizada o inserta filas en <code>plantilla_competicion</code>.</div>
        <?php else: ?>
            <div class="card shadow-sm">
                <div class="card-body">
                    <form method="post" action="<?= e(url('admin/competicion_nueva.php')) ?>" class="row g-3">
                        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

                        <div class="col-12">
                            <label class="form-label" for="id_plantilla">Plantilla</label>
                            <select class="form-select" name="id_plantilla" id="id_plantilla" required>
                                <option value="">— Elegir —</option>
                                <?php foreach ($plantillas as $p): ?>
                                    <option value="<?= (int) $p['id_plantilla'] ?>">
                                        <?= e($p['nombre']) ?> (<?= e($p['tipo_codigo']) ?><?= $p['piscina_nombre'] ? ' · ' . e($p['piscina_nombre']) : '' ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?php foreach ($plantillas as $p): ?>
                                <?php if (trim((string) ($p['notas'] ?? '')) !== ''): ?>
                                    <div class="form-text plantilla-nota d-none" data-plantilla-id="<?= (int) $p['id_plantilla'] ?>"><?= e((string) $p['notas']) ?></div>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label" for="nombre">Nombre de esta edición</label>
                            <input type="text" class="form-control" name="nombre" id="nombre" required maxlength="200"
                                   value="<?= e($_POST['nombre'] ?? '') ?>"
                                   placeholder="Ej. Trofeo SwimRanks 2027">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label" for="id_temporada">Temporada</label>
                            <select class="form-select" name="id_temporada" id="id_temporada">
                                <option value="0">Usar la de la plantilla (si tiene)</option>
                                <?php foreach ($temporadas as $t): ?>
                                    <option value="<?= (int) $t['id_temporada'] ?>"<?= isset($_POST['id_temporada']) && (int) $_POST['id_temporada'] === (int) $t['id_temporada'] ? ' selected' : '' ?>>
                                        <?= e($t['nombre']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label" for="fecha_inicio">Fecha inicio</label>
                            <input type="date" class="form-control" name="fecha_inicio" id="fecha_inicio" required
                                   value="<?= e($_POST['fecha_inicio'] ?? '') ?>">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label" for="fecha_fin">Fecha fin</label>
                            <input type="date" class="form-control" name="fecha_fin" id="fecha_fin" required
                                   value="<?= e($_POST['fecha_fin'] ?? '') ?>">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label" for="estado">Estado</label>
                            <select class="form-select" name="estado" id="estado">
                                <?php
                                $est = $_POST['estado'] ?? 'borrador';
                                foreach (['borrador' => 'Borrador', 'publicada' => 'Publicada', 'en_curso' => 'En curso', 'finalizada' => 'Finalizada', 'cancelada' => 'Cancelada'] as $val => $lab):
                                    ?>
                                    <option value="<?= e($val) ?>"<?= $est === $val ? ' selected' : '' ?>><?= e($lab) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-12">
                            <label class="form-label" for="notas">Notas (opcional)</label>
                            <textarea class="form-control" name="notas" id="notas" rows="2" maxlength="500"><?= e($_POST['notas'] ?? '') ?></textarea>
                        </div>

                        <div class="col-12">
                            <button type="submit" class="btn btn-primary">Crear competición</button>
                            <a href="<?= e(url('admin/index.php')) ?>" class="btn btn-outline-secondary">Cancelar</a>
                        </div>
                    </form>
                </div>
            </div>
        <?php endif; ?>

        <script>
        (function () {
            var sel = document.getElementById('id_plantilla');
            var notas = document.querySelectorAll('.plantilla-nota');
            function update() {
                var id = sel && sel.value;
                notas.forEach(function (el) {
                    el.classList.toggle('d-none', el.getAttribute('data-plantilla-id') !== id);
                });
            }
            if (sel) { sel.addEventListener('change', update); update(); }
        })();
        </script>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
