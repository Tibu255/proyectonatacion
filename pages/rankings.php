<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/init.php';

$pageTitle = 'Rankings';
$navActive = 'rankings';

$errorMsg = null;
$filas = [];
$categoriasOpts = [];
$piscinasOpts = [];
$pruebasOpts = [];
$temporadasOpts = [];

$idTemporada = isset($_GET['temporada']) ? (int) $_GET['temporada'] : 0;
$idCategoria = isset($_GET['categoria']) ? (int) $_GET['categoria'] : 0;
$idTipoPiscina = isset($_GET['piscina']) ? (int) $_GET['piscina'] : 0;
$idPrueba = isset($_GET['prueba']) ? (int) $_GET['prueba'] : 0;
$generoRaw = isset($_GET['genero']) ? (string) $_GET['genero'] : '';
$genero = ($generoRaw === 'M' || $generoRaw === 'F') ? $generoRaw : '';
$filtersActive = $idTemporada > 0 || $idCategoria > 0 || $idTipoPiscina > 0 || $idPrueba > 0 || $genero !== '';

try {
    $pdo = db();

    $categoriasOpts = $pdo->query(
        'SELECT id_categoria, codigo, nombre, sexo FROM categoria ORDER BY orden ASC, edad_min ASC'
    )->fetchAll();

    $piscinasOpts = $pdo->query(
        'SELECT id_tipo_piscina, codigo, nombre, longitud_vano_m FROM tipo_piscina ORDER BY id_tipo_piscina'
    )->fetchAll();

    $pruebasOpts = $pdo->query(
        'SELECT id_prueba, nombre_corto, distancia_m, es_relevo FROM prueba ORDER BY orden_listado ASC, distancia_m ASC'
    )->fetchAll();

    $temporadasOpts = $pdo->query(
        'SELECT id_temporada, nombre, fecha_inicio, fecha_fin FROM temporada ORDER BY fecha_inicio DESC'
    )->fetchAll();

    $sqlInd = 'SELECT n.nombre, n.apellidos, n.sexo AS nadador_sexo, cl.nombre AS club, p.nombre_corto, p.es_relevo AS es_relevo,
                      co.nombre AS competicion, co.fecha_inicio, r.tiempo_centesimas, r.puesto, tp.codigo AS piscina,
                      pis.nombre AS instalacion_nombre,
                      cat.codigo AS categoria_codigo, cat.nombre AS categoria_nombre,
                      tem.nombre AS temporada_nombre, NULL AS etiqueta, NULL AS categoria_sexo
               FROM resultado r
               INNER JOIN inscripcion i ON i.id_inscripcion = r.id_inscripcion
               INNER JOIN nadador n ON n.id_nadador = i.id_nadador
               INNER JOIN club cl ON cl.id_club = n.id_club
               INNER JOIN prueba p ON p.id_prueba = i.id_prueba
               INNER JOIN competicion co ON co.id_competicion = i.id_competicion
               INNER JOIN tipo_piscina tp ON tp.id_tipo_piscina = co.id_tipo_piscina
               LEFT JOIN piscina pis ON pis.id_piscina = co.id_piscina
               INNER JOIN categoria cat ON cat.id_categoria = i.id_categoria
               LEFT JOIN temporada tem ON tem.id_temporada = co.id_temporada
               WHERE r.tiempo_centesimas IS NOT NULL';
    $paramsInd = [];
    if ($idTemporada > 0) {
        $sqlInd .= ' AND co.id_temporada = ?';
        $paramsInd[] = $idTemporada;
    }
    if ($genero !== '') {
        $sqlInd .= ' AND n.sexo = ?';
        $paramsInd[] = $genero;
    }
    if ($idCategoria > 0) {
        $sqlInd .= ' AND i.id_categoria = ?';
        $paramsInd[] = $idCategoria;
    }
    if ($idTipoPiscina > 0) {
        $sqlInd .= ' AND co.id_tipo_piscina = ?';
        $paramsInd[] = $idTipoPiscina;
    }
    if ($idPrueba > 0) {
        $sqlInd .= ' AND i.id_prueba = ?';
        $paramsInd[] = $idPrueba;
    }
    if ($filtersActive) {
        $sqlInd .= ' ORDER BY r.tiempo_centesimas ASC, co.fecha_inicio DESC LIMIT 500';
    } else {
        $sqlInd .= ' ORDER BY co.fecha_inicio DESC, p.orden_listado, r.tiempo_centesimas ASC LIMIT 80';
    }

    $stInd = $pdo->prepare($sqlInd);
    $stInd->execute($paramsInd);
    $individual = $stInd->fetchAll();

    $sqlRel = 'SELECT NULL AS nombre, NULL AS apellidos, NULL AS nadador_sexo, cl.nombre AS club, p.nombre_corto, p.es_relevo AS es_relevo,
                      co.nombre AS competicion, co.fecha_inicio, r.tiempo_centesimas, r.puesto, tp.codigo AS piscina,
                      pis.nombre AS instalacion_nombre,
                      cat.codigo AS categoria_codigo, cat.nombre AS categoria_nombre,
                      tem.nombre AS temporada_nombre, er.etiqueta, cat.sexo AS categoria_sexo
               FROM resultado r
               INNER JOIN equipo_relevo er ON er.id_equipo_relevo = r.id_equipo_relevo
               INNER JOIN club cl ON cl.id_club = er.id_club
               INNER JOIN prueba p ON p.id_prueba = er.id_prueba
               INNER JOIN competicion co ON co.id_competicion = er.id_competicion
               INNER JOIN tipo_piscina tp ON tp.id_tipo_piscina = co.id_tipo_piscina
               LEFT JOIN piscina pis ON pis.id_piscina = co.id_piscina
               INNER JOIN categoria cat ON cat.id_categoria = er.id_categoria
               LEFT JOIN temporada tem ON tem.id_temporada = co.id_temporada
               WHERE r.tiempo_centesimas IS NOT NULL';
    $paramsRel = [];
    if ($idTemporada > 0) {
        $sqlRel .= ' AND co.id_temporada = ?';
        $paramsRel[] = $idTemporada;
    }
    if ($genero !== '') {
        $sqlRel .= ' AND cat.sexo = ?';
        $paramsRel[] = $genero;
    }
    if ($idCategoria > 0) {
        $sqlRel .= ' AND er.id_categoria = ?';
        $paramsRel[] = $idCategoria;
    }
    if ($idTipoPiscina > 0) {
        $sqlRel .= ' AND co.id_tipo_piscina = ?';
        $paramsRel[] = $idTipoPiscina;
    }
    if ($idPrueba > 0) {
        $sqlRel .= ' AND er.id_prueba = ?';
        $paramsRel[] = $idPrueba;
    }
    if ($filtersActive) {
        $sqlRel .= ' ORDER BY r.tiempo_centesimas ASC, co.fecha_inicio DESC LIMIT 300';
    } else {
        $sqlRel .= ' ORDER BY co.fecha_inicio DESC, r.tiempo_centesimas ASC LIMIT 40';
    }

    $stRel = $pdo->prepare($sqlRel);
    $stRel->execute($paramsRel);
    $relevos = $stRel->fetchAll();

    $filas = array_merge($individual, $relevos);
    if ($filtersActive) {
        usort(
            $filas,
            static function (array $a, array $b): int {
                $ta = (int) ($a['tiempo_centesimas'] ?? 0);
                $tb = (int) ($b['tiempo_centesimas'] ?? 0);
                if ($ta !== $tb) {
                    return $ta <=> $tb;
                }

                return strcmp((string) ($b['fecha_inicio'] ?? ''), (string) ($a['fecha_inicio'] ?? ''));
            }
        );
    } else {
        usort(
            $filas,
            static function (array $a, array $b): int {
                $fa = strtotime((string) ($a['fecha_inicio'] ?? ''));
                $fb = strtotime((string) ($b['fecha_inicio'] ?? ''));
                if ($fa !== $fb) {
                    return $fb <=> $fa;
                }
                $ta = (int) ($a['tiempo_centesimas'] ?? 0);
                $tb = (int) ($b['tiempo_centesimas'] ?? 0);

                return $ta <=> $tb;
            }
        );
        $filas = array_slice($filas, 0, 120);
    }
} catch (Throwable $e) {
    $errorMsg = $e instanceof RuntimeException ? $e->getMessage() : 'No se pudieron cargar los resultados.';
}

require dirname(__DIR__) . '/includes/header.php';
?>

        <h1 class="h3 mb-3">Rankings y marcas</h1>
        <p class="text-muted">Filtra por temporada, categoría, género, piscina y <strong>prueba</strong> (individual o relevo según el tipo de prueba). Una sola tabla unifica ambos resultados.</p>

        <form method="get" action="<?= e(url('pages/rankings.php')) ?>" class="card shadow-sm mb-4">
            <div class="card-body row g-3 align-items-end">
                <div class="col-6 col-lg-2">
                    <label class="form-label small text-muted mb-0" for="f-temporada">Temporada</label>
                    <select class="form-select form-select-sm" name="temporada" id="f-temporada">
                        <option value="0">Todas</option>
                        <?php foreach ($temporadasOpts as $t): ?>
                            <option value="<?= (int) $t['id_temporada'] ?>"<?= $idTemporada === (int) $t['id_temporada'] ? ' selected' : '' ?>>
                                <?= e($t['nombre']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-6 col-lg-2">
                    <label class="form-label small text-muted mb-0" for="f-categoria">Categoría</label>
                    <select class="form-select form-select-sm" name="categoria" id="f-categoria">
                        <option value="0">Todas</option>
                        <?php foreach ($categoriasOpts as $c): ?>
                            <option value="<?= (int) $c['id_categoria'] ?>"<?= $idCategoria === (int) $c['id_categoria'] ? ' selected' : '' ?>>
                                <?= e($c['codigo'] . ' — ' . $c['nombre']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-6 col-lg-2">
                    <label class="form-label small text-muted mb-0" for="f-genero">Género</label>
                    <select class="form-select form-select-sm" name="genero" id="f-genero">
                        <option value=""<?= $genero === '' ? ' selected' : '' ?>>Todos</option>
                        <option value="M"<?= $genero === 'M' ? ' selected' : '' ?>>Masculino</option>
                        <option value="F"<?= $genero === 'F' ? ' selected' : '' ?>>Femenino</option>
                    </select>
                </div>
                <div class="col-6 col-lg-2">
                    <label class="form-label small text-muted mb-0" for="f-piscina">Piscina</label>
                    <select class="form-select form-select-sm" name="piscina" id="f-piscina">
                        <option value="0">Todas</option>
                        <?php foreach ($piscinasOpts as $tp): ?>
                            <option value="<?= (int) $tp['id_tipo_piscina'] ?>"<?= $idTipoPiscina === (int) $tp['id_tipo_piscina'] ? ' selected' : '' ?>>
                                <?= e($tp['codigo']) ?> (<?= (int) $tp['longitud_vano_m'] ?> m)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-6 col-lg-2">
                    <label class="form-label small text-muted mb-0" for="f-prueba">Prueba</label>
                    <select class="form-select form-select-sm" name="prueba" id="f-prueba">
                        <option value="0">Todas</option>
                        <?php foreach ($pruebasOpts as $pr): ?>
                            <option value="<?= (int) $pr['id_prueba'] ?>"<?= $idPrueba === (int) $pr['id_prueba'] ? ' selected' : '' ?>>
                                <?= e($pr['nombre_corto']) ?><?= (int) $pr['es_relevo'] === 1 ? ' (relevo)' : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12 col-lg-2">
                    <button type="submit" class="btn btn-primary btn-sm">Filtrar</button>
                </div>
            </div>
            <?php if ($filtersActive): ?>
                <div class="card-footer bg-white py-2 small">
                    <span class="text-muted">Filtros activos.</span>
                    <a href="<?= e(url('pages/rankings.php')) ?>">Quitar filtros</a>
                </div>
            <?php endif; ?>
        </form>

        <?php if ($filtersActive): ?>
            <p class="small text-muted mb-2">
                Orden: mejor tiempo primero (todas las competiciones que cumplan el filtro).
            </p>
        <?php endif; ?>

        <?php if ($errorMsg !== null): ?>
            <div class="alert alert-danger"><?= e($errorMsg) ?></div>
        <?php endif; ?>

        <?php if ($filas === [] && $errorMsg === null): ?>
            <p class="text-muted mt-4">No hay marcas que mostrar con los filtros actuales.</p>
        <?php elseif ($errorMsg === null): ?>
            <div class="table-responsive shadow-sm bg-white rounded mt-4">
                <table class="table table-sm table-hover mb-0 align-middle">
                    <thead class="table-light">
                        <tr>
                            <?php if ($filtersActive): ?>
                                <th class="text-center" style="width:3rem">#</th>
                            <?php endif; ?>
                            <th>Tipo</th>
                            <th>Participante</th>
                            <th>Club</th>
                            <th>Género</th>
                            <th>Categoría</th>
                            <th>Prueba</th>
                            <th>Competición</th>
                            <th>Temporada</th>
                            <th>Vaso / instalación</th>
                            <th class="text-end">Tiempo</th>
                            <th class="text-center">Puesto</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $rank = 0;
                        foreach ($filas as $row):
                            $esRelevo = (int) ($row['es_relevo'] ?? 0) === 1;
                            if ($filtersActive) {
                                $rank++;
                            }
                            ?>
                            <tr>
                                <?php if ($filtersActive): ?>
                                    <td class="text-center text-muted small"><?= $rank ?></td>
                                <?php endif; ?>
                                <td>
                                    <?php if ($esRelevo): ?>
                                        <span class="badge bg-secondary">Relevo</span>
                                    <?php else: ?>
                                        <span class="badge bg-light text-dark border">Individual</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php
                                    if ($esRelevo) {
                                        echo e('Equipo ' . (string) ($row['etiqueta'] ?? ''));
                                    } else {
                                        echo e(trim((string) ($row['nombre'] ?? '') . ' ' . (string) ($row['apellidos'] ?? '')));
                                    }
                                ?></td>
                                <td><?= e($row['club'] ?? '') ?></td>
                                <td><small><?php
                                    if ($esRelevo) {
                                        $sx = $row['categoria_sexo'] ?? '';
                                        echo e(match ($sx) {
                                            'M' => 'Masculino',
                                            'F' => 'Femenino',
                                            'X' => 'Mixto',
                                            default => '—',
                                        });
                                    } else {
                                        $gNad = $row['nadador_sexo'] ?? '';
                                        echo e(match ($gNad) {
                                            'M' => 'Masculino',
                                            'F' => 'Femenino',
                                            default => '—',
                                        });
                                    }
                                ?></small></td>
                                <td><small><?= e($row['categoria_codigo'] ?? '') ?></small></td>
                                <td><?= e($row['nombre_corto'] ?? '') ?></td>
                                <td><small><?= e($row['competicion'] ?? '') ?></small></td>
                                <td><small class="text-muted"><?= e($row['temporada_nombre'] ?? '—') ?></small></td>
                                <td>
                                    <span class="badge bg-light text-dark border"><?= e($row['piscina'] ?? '') ?></span>
                                    <?php if (trim((string) ($row['instalacion_nombre'] ?? '')) !== ''): ?>
                                        <br><small class="text-muted"><?= e((string) $row['instalacion_nombre']) ?></small>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end font-monospace"><?= e(format_swim_time($row['tiempo_centesimas'] !== null ? (int) $row['tiempo_centesimas'] : null)) ?></td>
                                <td class="text-center"><?= $row['puesto'] !== null ? (int) $row['puesto'] : '—' ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
