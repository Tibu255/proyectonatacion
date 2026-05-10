<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/init.php';

require_login();

$pageTitle = 'Mi perfil';
$navActive = 'perfil';

$user = current_user();
$errorMsg = null;
$ficha = null;
$marcasIndividual = [];
$marcasRelevo = [];
$temporadas = [];
$tiposPiscina = [];
$pruebasLista = [];
$temporadaFiltro = isset($_GET['temporada']) ? (int) $_GET['temporada'] : 0;
$pruebaFiltro = isset($_GET['prueba']) ? (int) $_GET['prueba'] : 0;
$eventoFiltro = isset($_GET['evento']) ? (string) $_GET['evento'] : 'todos';
if (!in_array($eventoFiltro, ['todos', 'individual', 'relevos'], true)) {
    $eventoFiltro = 'todos';
}
$piscinaFiltro = isset($_GET['piscina']) ? (int) $_GET['piscina'] : 0;

try {
    $pdo = db();
    $temporadas = $pdo->query(
        'SELECT id_temporada, nombre FROM temporada ORDER BY fecha_inicio DESC'
    )->fetchAll();
    $tiposPiscina = $pdo->query(
        'SELECT id_tipo_piscina, codigo, nombre FROM tipo_piscina ORDER BY codigo'
    )->fetchAll();
    $pruebasLista = $pdo->query(
        'SELECT id_prueba, codigo_oficial, nombre_corto, es_relevo FROM prueba ORDER BY es_relevo ASC, orden_listado ASC'
    )->fetchAll();
    $validTemp = [];
    foreach ($temporadas as $tr) {
        $validTemp[(int) $tr['id_temporada']] = true;
    }
    if ($temporadaFiltro > 0 && !isset($validTemp[$temporadaFiltro])) {
        $temporadaFiltro = 0;
    }
    $validPiscina = [];
    foreach ($tiposPiscina as $tp) {
        $validPiscina[(int) $tp['id_tipo_piscina']] = true;
    }
    if ($piscinaFiltro > 0 && !isset($validPiscina[$piscinaFiltro])) {
        $piscinaFiltro = 0;
    }
    $validPrueba = [];
    foreach ($pruebasLista as $prow) {
        $validPrueba[(int) $prow['id_prueba']] = true;
    }
    if ($pruebaFiltro > 0 && !isset($validPrueba[$pruebaFiltro])) {
        $pruebaFiltro = 0;
    }

    $st = $pdo->prepare(
        'SELECT n.*, cl.nombre AS club_nombre, cl.codigo_federacion AS club_codigo,
                e.nombre AS entrenador_nombre, e.apellidos AS entrenador_apellidos
         FROM nadador n
         INNER JOIN club cl ON cl.id_club = n.id_club
         LEFT JOIN entrenador e ON e.id_entrenador = n.id_entrenador
         WHERE n.id_usuario = ? AND n.activo = 1
         LIMIT 1'
    );
    $st->execute([$user['id']]);
    $ficha = $st->fetch() ?: null;

    if ($ficha !== null) {
        $idNad = (int) $ficha['id_nadador'];

        $filtroSql = '';
        $paramsFiltro = [];
        if ($temporadaFiltro > 0) {
            $filtroSql = ' AND (
                co.id_temporada = ?
                OR (
                    co.id_temporada IS NULL
                    AND co.fecha_inicio <= (SELECT fecha_fin FROM temporada WHERE id_temporada = ?)
                    AND co.fecha_fin >= (SELECT fecha_inicio FROM temporada WHERE id_temporada = ?)
                )
            )';
            $paramsFiltro = [$temporadaFiltro, $temporadaFiltro, $temporadaFiltro];
        }
        if ($piscinaFiltro > 0) {
            $filtroSql .= ' AND co.id_tipo_piscina = ?';
            $paramsFiltro[] = $piscinaFiltro;
        }
        if ($pruebaFiltro > 0) {
            $filtroSql .= ' AND p.id_prueba = ?';
            $paramsFiltro[] = $pruebaFiltro;
        }

        $mostrarIndividual = $eventoFiltro === 'todos' || $eventoFiltro === 'individual';
        $mostrarRelevos = $eventoFiltro === 'todos' || $eventoFiltro === 'relevos';

        $stInd = $pdo->prepare(
            'SELECT p.nombre_corto, co.nombre AS competicion, co.fecha_inicio, tp.codigo AS piscina,
                    pis.nombre AS instalacion_nombre,
                    t.nombre AS temporada_nombre,
                    cat.codigo AS categoria_codigo, r.tiempo_centesimas, r.puesto
             FROM resultado r
             INNER JOIN inscripcion i ON i.id_inscripcion = r.id_inscripcion
             INNER JOIN prueba p ON p.id_prueba = i.id_prueba
             INNER JOIN competicion co ON co.id_competicion = i.id_competicion
             INNER JOIN tipo_piscina tp ON tp.id_tipo_piscina = co.id_tipo_piscina
             LEFT JOIN piscina pis ON pis.id_piscina = co.id_piscina
             LEFT JOIN temporada t ON t.id_temporada = co.id_temporada
             INNER JOIN categoria cat ON cat.id_categoria = i.id_categoria
             WHERE i.id_nadador = ? AND r.tiempo_centesimas IS NOT NULL' . $filtroSql . '
             ORDER BY co.fecha_inicio DESC, p.orden_listado ASC'
        );
        if ($mostrarIndividual) {
            $stInd->execute(array_merge([$idNad], $paramsFiltro));
            $marcasIndividual = $stInd->fetchAll();
        }

        $stRel = $pdo->prepare(
            'SELECT p.nombre_corto, co.nombre AS competicion, co.fecha_inicio, tp.codigo AS piscina,
                    pis.nombre AS instalacion_nombre,
                    t.nombre AS temporada_nombre,
                    cat.codigo AS categoria_codigo, r.tiempo_centesimas, r.puesto,
                    er.etiqueta, cl.nombre AS club, rn.posicion
             FROM resultado r
             INNER JOIN equipo_relevo er ON er.id_equipo_relevo = r.id_equipo_relevo
             INNER JOIN relevo_nadador rn ON rn.id_equipo_relevo = er.id_equipo_relevo AND rn.id_nadador = ?
             INNER JOIN club cl ON cl.id_club = er.id_club
             INNER JOIN prueba p ON p.id_prueba = er.id_prueba
             INNER JOIN competicion co ON co.id_competicion = er.id_competicion
             INNER JOIN tipo_piscina tp ON tp.id_tipo_piscina = co.id_tipo_piscina
             LEFT JOIN piscina pis ON pis.id_piscina = co.id_piscina
             LEFT JOIN temporada t ON t.id_temporada = co.id_temporada
             INNER JOIN categoria cat ON cat.id_categoria = er.id_categoria
             WHERE r.tiempo_centesimas IS NOT NULL' . $filtroSql . '
             ORDER BY co.fecha_inicio DESC, p.orden_listado ASC'
        );
        if ($mostrarRelevos) {
            $stRel->execute(array_merge([$idNad], $paramsFiltro));
            $marcasRelevo = $stRel->fetchAll();
        }
    }
} catch (Throwable $e) {
    $errorMsg = $e instanceof RuntimeException ? $e->getMessage() : 'Error al cargar el perfil.';
}

require dirname(__DIR__) . '/includes/header.php';
?>

        <h1 class="h3 mb-3">Mi perfil</h1>

        <div class="card shadow-sm mb-4">
            <div class="card-body">
                <h2 class="h6 text-muted text-uppercase">Cuenta</h2>
                <p class="mb-1"><strong>Nombre:</strong> <?= e($user['nombre']) ?></p>
                <p class="mb-1"><strong>Email:</strong> <?= e($user['email']) ?></p>
                <p class="mb-0"><strong>Rol:</strong> <span class="badge bg-secondary"><?= e(rol_etiqueta($user['rol'])) ?></span></p>
            </div>
        </div>

        <?php if ($errorMsg !== null): ?>
            <div class="alert alert-danger"><?= e($errorMsg) ?></div>
        <?php endif; ?>

        <div class="card shadow-sm">
            <div class="card-body">
                <h2 class="h6 text-muted text-uppercase">Ficha de nadador</h2>
                <?php if ($ficha === null): ?>
                    <p class="mb-0 text-muted">
                        Tu cuenta no está vinculada a una ficha de nadador.
                        Si ya tienes licencia, pide al club o la federación que asocien tu usuario.
                    </p>
                <?php else: ?>
                    <dl class="row mb-0">
                        <dt class="col-sm-3">Nombre completo</dt>
                        <dd class="col-sm-9"><?= e($ficha['nombre'] . ' ' . $ficha['apellidos']) ?></dd>
                        <dt class="col-sm-3">Club</dt>
                        <dd class="col-sm-9"><?= e($ficha['club_nombre']) ?> <small class="text-muted"><?= e($ficha['club_codigo'] ?? '') ?></small></dd>
                        <dt class="col-sm-3">Nacimiento</dt>
                        <dd class="col-sm-9"><?= e($ficha['fecha_nacimiento']) ?></dd>
                        <dt class="col-sm-3">Sexo</dt>
                        <dd class="col-sm-9"><?= e($ficha['sexo']) ?></dd>
                        <dt class="col-sm-3">Licencia</dt>
                        <dd class="col-sm-9"><code><?= e($ficha['licencia_federacion'] ?? '—') ?></code></dd>
                        <dt class="col-sm-3">Entrenador</dt>
                        <dd class="col-sm-9">
                            <?php if ($ficha['entrenador_nombre'] !== null): ?>
                                <?= e($ficha['entrenador_nombre'] . ' ' . $ficha['entrenador_apellidos']) ?>
                            <?php else: ?>
                                —
                            <?php endif; ?>
                        </dd>
                    </dl>
                    <a href="<?= e(url('pages/rankings.php')) ?>" class="btn btn-outline-primary btn-sm mt-3">Ver rankings</a>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($ficha !== null && $errorMsg === null): ?>
            <?php
            $mostrarIndividualUi = $eventoFiltro === 'todos' || $eventoFiltro === 'individual';
            $mostrarRelevosUi = $eventoFiltro === 'todos' || $eventoFiltro === 'relevos';
            ?>
            <div class="card shadow-sm mt-4">
                <div class="card-body">
                    <h2 class="h6 text-muted text-uppercase mb-2">Historial de marcas</h2>

                    <div class="bg-light border rounded p-3 mb-4">
                        <form method="get" action="<?= e(url('pages/perfil.php')) ?>" class="mb-0">
                            <div class="row g-3 align-items-end">
                                <div class="col-md-4 col-lg-3">
                                    <label for="perfil_evento" class="form-label small mb-1">Tipo de evento <span class="text-danger" title="Obligatorio">*</span></label>
                                    <select class="form-select" id="perfil_evento" name="evento" required>
                                        <option value="todos"<?= $eventoFiltro === 'todos' ? ' selected' : '' ?>>Todos</option>
                                        <option value="individual"<?= $eventoFiltro === 'individual' ? ' selected' : '' ?>>Individual</option>
                                        <option value="relevos"<?= $eventoFiltro === 'relevos' ? ' selected' : '' ?>>Relevos</option>
                                    </select>
                                </div>
                                <div class="col-md-4 col-lg-3">
                                    <label for="perfil_piscina" class="form-label small mb-1">Piscina</label>
                                    <select class="form-select" id="perfil_piscina" name="piscina">
                                        <option value="0"<?= $piscinaFiltro === 0 ? ' selected' : '' ?>>Todos</option>
                                        <?php foreach ($tiposPiscina as $tp): ?>
                                            <option value="<?= (int) $tp['id_tipo_piscina'] ?>"<?= (int) $tp['id_tipo_piscina'] === $piscinaFiltro ? ' selected' : '' ?>>
                                                <?= e($tp['codigo']) ?> — <?= e($tp['nombre']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-6 col-lg-3">
                                    <label for="perfil_prueba" class="form-label small mb-1">Prueba</label>
                                    <select class="form-select" id="perfil_prueba" name="prueba">
                                        <option value="0"<?= $pruebaFiltro === 0 ? ' selected' : '' ?>>Todas las pruebas</option>
                                        <?php
                                        $tieneInd = false;
                                        $tieneRel = false;
                                        foreach ($pruebasLista as $pr) {
                                            if ((int) $pr['es_relevo'] === 0) {
                                                $tieneInd = true;
                                            } else {
                                                $tieneRel = true;
                                            }
                                        }
                                        ?>
                                        <?php if ($tieneInd): ?>
                                            <optgroup label="Individual">
                                                <?php foreach ($pruebasLista as $pr): ?>
                                                    <?php if ((int) $pr['es_relevo'] !== 0) {
                                                        continue;
                                                    } ?>
                                                    <option value="<?= (int) $pr['id_prueba'] ?>"<?= (int) $pr['id_prueba'] === $pruebaFiltro ? ' selected' : '' ?>>
                                                        <?= e($pr['nombre_corto']) ?> (<?= e($pr['codigo_oficial']) ?>)
                                                    </option>
                                                <?php endforeach; ?>
                                            </optgroup>
                                        <?php endif; ?>
                                        <?php if ($tieneRel): ?>
                                            <optgroup label="Relevos">
                                                <?php foreach ($pruebasLista as $pr): ?>
                                                    <?php if ((int) $pr['es_relevo'] === 0) {
                                                        continue;
                                                    } ?>
                                                    <option value="<?= (int) $pr['id_prueba'] ?>"<?= (int) $pr['id_prueba'] === $pruebaFiltro ? ' selected' : '' ?>>
                                                        <?= e($pr['nombre_corto']) ?> (<?= e($pr['codigo_oficial']) ?>)
                                                    </option>
                                                <?php endforeach; ?>
                                            </optgroup>
                                        <?php endif; ?>
                                    </select>
                                </div>
                                <div class="col-md-4 col-lg-3">
                                    <label for="perfil_temporada" class="form-label small mb-1">Temporada</label>
                                    <select class="form-select" id="perfil_temporada" name="temporada">
                                        <option value="0"<?= $temporadaFiltro === 0 ? ' selected' : '' ?>>Todos</option>
                                        <?php foreach ($temporadas as $trow): ?>
                                            <option value="<?= (int) $trow['id_temporada'] ?>"<?= (int) $trow['id_temporada'] === $temporadaFiltro ? ' selected' : '' ?>>
                                                <?= e($trow['nombre']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="d-flex justify-content-end mt-3">
                                <button type="submit" class="btn btn-primary d-inline-flex align-items-center gap-2">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-search" viewBox="0 0 16 16" aria-hidden="true">
                                        <path d="M11.742 10.344a6.5 6.5 0 1 0-1.397 1.398h-.001c.03.04.062.078.098.115l3.85 3.85a1 1 0 0 0 1.415-1.414l-3.85-3.85a1.007 1.007 0 0 0-.115-.1zM12 6.5a5.5 5.5 0 1 1-11 0 5.5 5.5 0 0 1 11 0z"/>
                                    </svg>
                                    Mostrar
                                </button>
                            </div>
                        </form>
                    </div>

                    <?php if ($mostrarIndividualUi && $marcasIndividual !== []): ?>
                        <div class="table-responsive shadow-sm bg-white rounded mb-4">
                            <table class="table table-sm table-hover mb-0 align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th>Fecha</th>
                                        <th>Prueba</th>
                                        <th>Competición</th>
                                        <th>Temporada</th>
                                        <th>Categoría</th>
                                        <th>Vaso / instalación</th>
                                        <th class="text-end">Tiempo</th>
                                        <th class="text-center">Puesto</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($marcasIndividual as $m): ?>
                                        <tr>
                                            <td><small><?= e(substr((string) $m['fecha_inicio'], 0, 10)) ?></small></td>
                                            <td><?= e($m['nombre_corto']) ?></td>
                                            <td><small><?= e($m['competicion']) ?></small></td>
                                            <td><small><?= trim((string) ($m['temporada_nombre'] ?? '')) !== '' ? e((string) $m['temporada_nombre']) : '—' ?></small></td>
                                            <td><small><?= e($m['categoria_codigo']) ?></small></td>
                                            <td>
                                                <span class="badge bg-light text-dark border"><?= e($m['piscina']) ?></span>
                                                <?php if (trim((string) ($m['instalacion_nombre'] ?? '')) !== ''): ?>
                                                    <br><small class="text-muted"><?= e((string) $m['instalacion_nombre']) ?></small>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-end font-monospace"><?= e(format_swim_time($m['tiempo_centesimas'] !== null ? (int) $m['tiempo_centesimas'] : null)) ?></td>
                                            <td class="text-center"><?= $m['puesto'] !== null ? (int) $m['puesto'] : '—' ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>

                    <?php if ($mostrarRelevosUi && $marcasRelevo !== []): ?>
                        <div class="table-responsive shadow-sm bg-white rounded">
                            <table class="table table-sm table-hover mb-0 align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th>Fecha</th>
                                        <th>Prueba</th>
                                        <th>Competición</th>
                                        <th>Temporada</th>
                                        <th>Club</th>
                                        <th>Equipo</th>
                                        <th class="text-center">Pos.</th>
                                        <th>Categoría</th>
                                        <th>Vaso / instalación</th>
                                        <th class="text-end">Tiempo</th>
                                        <th class="text-center">Puesto</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($marcasRelevo as $m): ?>
                                        <tr>
                                            <td><small><?= e(substr((string) $m['fecha_inicio'], 0, 10)) ?></small></td>
                                            <td><?= e($m['nombre_corto']) ?></td>
                                            <td><small><?= e($m['competicion']) ?></small></td>
                                            <td><small><?= trim((string) ($m['temporada_nombre'] ?? '')) !== '' ? e((string) $m['temporada_nombre']) : '—' ?></small></td>
                                            <td><?= e($m['club']) ?></td>
                                            <td><?= e($m['etiqueta']) ?></td>
                                            <td class="text-center"><?= (int) $m['posicion'] ?></td>
                                            <td><small><?= e($m['categoria_codigo']) ?></small></td>
                                            <td>
                                                <span class="badge bg-light text-dark border"><?= e($m['piscina']) ?></span>
                                                <?php if (trim((string) ($m['instalacion_nombre'] ?? '')) !== ''): ?>
                                                    <br><small class="text-muted"><?= e((string) $m['instalacion_nombre']) ?></small>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-end font-monospace"><?= e(format_swim_time($m['tiempo_centesimas'] !== null ? (int) $m['tiempo_centesimas'] : null)) ?></td>
                                            <td class="text-center"><?= $m['puesto'] !== null ? (int) $m['puesto'] : '—' ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
