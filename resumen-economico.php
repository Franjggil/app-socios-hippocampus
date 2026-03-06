<?php
require_once __DIR__ . '/auth.php';
requireLogin();
$pdo = getDB();

// Año por defecto: año de gestión definido en auth.php
$anioPorDefecto = defined('ANIO_GESTION') ? ANIO_GESTION : (int)date('Y');
$anio = isset($_GET['anio']) ? (int)$_GET['anio'] : $anioPorDefecto;

// Resumen económico por tipo de socio para el año seleccionado
// 🔹 IMPORTANTE: solo contamos cuotas de socios que EXISTEN (JOIN socios)
$resumenStmt = $pdo->prepare("
    SELECT
        c.tipo_socio AS tipo_socio,
        COUNT(*) AS num_cuotas,
        SUM(c.importe) AS total_importe,
        SUM(CASE WHEN c.estado = 'pagado' THEN c.importe ELSE 0 END) AS total_pagado,
        SUM(CASE WHEN c.estado = 'pendiente' THEN c.importe ELSE 0 END) AS total_pendiente,
        SUM(CASE WHEN c.estado = 'pagado' THEN 1 ELSE 0 END) AS num_pagadas,
        SUM(CASE WHEN c.estado = 'pendiente' THEN 1 ELSE 0 END) AS num_pendientes
    FROM cuotas c
    JOIN socios s ON s.id = c.socio_id
    WHERE c.anio = :a
    GROUP BY c.tipo_socio
");
$resumenStmt->execute([':a' => $anio]);
$resumenCuotas = $resumenStmt->fetchAll(PDO::FETCH_ASSOC);

// Totales globales
$totalGlobalPagado = 0;
$totalGlobalPendiente = 0;
$totalGlobalTeorico = 0;
$totalGlobalCuotas = 0;
$totalGlobalPagadas = 0;
$totalGlobalPendientes = 0;

foreach ($resumenCuotas as $fila) {
    $totalGlobalPagado      += (float)$fila['total_pagado'];
    $totalGlobalPendiente   += (float)$fila['total_pendiente'];
    $totalGlobalTeorico     += (float)$fila['total_importe'];
    $totalGlobalCuotas      += (int)$fila['num_cuotas'];
    $totalGlobalPagadas     += (int)$fila['num_pagadas'];
    $totalGlobalPendientes  += (int)$fila['num_pendientes'];
}

include __DIR__ . '/includes/header.php';
?>

<h1 style="margin-bottom:12px;">Resumen económico</h1>
<p class="form-help" style="margin-bottom:16px;">
    Aquí puedes ver un resumen de las cuotas por año, desglosado por tipo de socio.
    Los importes se calculan a partir de los registros de la tabla <code>cuotas</code>.
</p>

<form method="get" style="margin-bottom:16px; display:flex; gap:8px; flex-wrap:wrap; align-items:center;">
    <label>
        Año:
        <input type="number" name="anio" value="<?php echo htmlspecialchars($anio); ?>" style="width:100px;">
    </label>
    <button class="btn btn-secondary" type="submit">Ver resumen</button>
    <span class="form-help">Por defecto se muestra el año de gestión actual (<?php echo $anioPorDefecto; ?>).</span>
</form>

<?php if (empty($resumenCuotas)): ?>
    <div class="alert alert-error">
        No hay cuotas registradas para el año <?php echo htmlspecialchars($anio); ?>.
    </div>
<?php else: ?>
    <div class="cards-grid" style="margin-bottom:20px;">
        <div class="card">
            <h3>Total teórico del año</h3>
            <div class="card-number">
                <?php echo number_format($totalGlobalTeorico, 2, ',', '.'); ?> €
            </div>
            <p class="form-help">Suma de todas las cuotas (pagadas + pendientes).</p>
        </div>
        <div class="card">
            <h3>Total cobrado</h3>
            <div class="card-number">
                <?php echo number_format($totalGlobalPagado, 2, ',', '.'); ?> €
            </div>
            <p class="form-help">Importe ya marcado como pagado en el sistema.</p>
        </div>
        <div class="card">
            <h3>Total pendiente</h3>
            <div class="card-number">
                <?php echo number_format($totalGlobalPendiente, 2, ',', '.'); ?> €
            </div>
            <p class="form-help">Cuotas pendientes de validar / cobrar.</p>
        </div>
        <div class="card">
            <h3>Nº cuotas (pagadas / pendientes)</h3>
            <div class="card-number">
                <?php echo (int)$totalGlobalPagadas; ?> / <?php echo (int)$totalGlobalPendientes; ?>
            </div>
            <p class="form-help">Sobre un total de <?php echo (int)$totalGlobalCuotas; ?> cuotas.</p>
        </div>
    </div>

    <div class="table-wrapper">
        <h3 style="margin-bottom:8px;">Detalle por tipo de socio (año <?php echo htmlspecialchars($anio); ?>)</h3>
        <table>
            <thead>
                <tr>
                    <th>Tipo de socio</th>
                    <th>Nº cuotas</th>
                    <th>Pagadas</th>
                    <th>Pendientes</th>
                    <th>Pagado (€)</th>
                    <th>Pendiente (€)</th>
                    <th>Total teórico (€)</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($resumenCuotas as $r): ?>
                <tr>
                    <td><?php echo htmlspecialchars($r['tipo_socio']); ?></td>
                    <td><?php echo (int)$r['num_cuotas']; ?></td>
                    <td><?php echo (int)$r['num_pagadas']; ?></td>
                    <td><?php echo (int)$r['num_pendientes']; ?></td>
                    <td><?php echo number_format((float)$r['total_pagado'], 2, ',', '.'); ?></td>
                    <td><?php echo number_format((float)$r['total_pendiente'], 2, ',', '.'); ?></td>
                    <td><?php echo number_format((float)$r['total_importe'], 2, ',', '.'); ?></td>
                </tr>
                <?php endforeach; ?>
                <tr>
                    <th style="text-align:right;">TOTAL</th>
                    <th><?php echo (int)$totalGlobalCuotas; ?></th>
                    <th><?php echo (int)$totalGlobalPagadas; ?></th>
                    <th><?php echo (int)$totalGlobalPendientes; ?></th>
                    <th><?php echo number_format($totalGlobalPagado, 2, ',', '.'); ?></th>
                    <th><?php echo number_format($totalGlobalPendiente, 2, ',', '.'); ?></th>
                    <th><?php echo number_format($totalGlobalTeorico, 2, ',', '.'); ?></th>
                </tr>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>
