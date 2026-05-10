<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/init.php';

$pageTitle = 'Pruebas homologadas';
$navActive = 'pruebas';

$errorMsg = null;
$filas = [];

try {
    $filas = db()->query(
        'SELECT p.codigo_oficial, p.nombre_corto, p.nombre_largo, p.distancia_m, p.es_relevo,
                e.nombre AS estilo_nombre,
                GROUP_CONCAT(DISTINCT tp.codigo ORDER BY tp.id_tipo_piscina SEPARATOR ", ") AS vanos
         FROM prueba p
         INNER JOIN estilo e ON e.id_estilo = p.id_estilo
         LEFT JOIN prueba_tipo_piscina ptp ON ptp.id_prueba = p.id_prueba
         LEFT JOIN tipo_piscina tp ON tp.id_tipo_piscina = ptp.id_tipo_piscina
         GROUP BY p.id_prueba, p.codigo_oficial, p.nombre_corto, p.nombre_largo, p.distancia_m, p.es_relevo, e.nombre
         ORDER BY p.orden_listado, p.distancia_m'
    )->fetchAll();
} catch (Throwable $e) {
    $errorMsg = $e instanceof RuntimeException ? $e->getMessage() : 'No se pudo cargar el catálogo.';
}

require dirname(__DIR__) . '/includes/header.php';
?>

        <h1 class="h3 mb-3">Catálogo de pruebas en piscina</h1>
        <p class="text-muted">Pruebas admitidas según tipo de piscina (25 m / 50 m).</p>

        <?php if ($errorMsg !== null): ?>
            <div class="alert alert-danger"><?= e($errorMsg) ?></div>
        <?php elseif ($filas === []): ?>
            <div class="alert alert-info">No hay pruebas definidas.</div>
        <?php else: ?>
            <div class="table-responsive shadow-sm bg-white rounded">
                <table class="table table-hover mb-0 align-middle small">
                    <thead class="table-light">
                        <tr>
                            <th>Código</th>
                            <th>Prueba</th>
                            <th>Estilo</th>
                            <th class="text-end">Dist. (m)</th>
                            <th>Vanos</th>
                            <th>Tipo</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($filas as $p): ?>
                            <tr>
                                <td><code><?= e($p['codigo_oficial']) ?></code></td>
                                <td><?= e($p['nombre_corto']) ?></td>
                                <td><?= e($p['estilo_nombre']) ?></td>
                                <td class="text-end"><?= (int) $p['distancia_m'] ?></td>
                                <td><?= e($p['vanos'] ?? '—') ?></td>
                                <td>
                                    <?php if ((int) $p['es_relevo'] === 1): ?>
                                        <span class="badge bg-info text-dark">Relevo</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Individual</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
