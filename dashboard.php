<?php
require_once __DIR__ . '/auth.php';
requireLogin();
$pdo = getDB();

// ============================
// MÉTRICAS BÁSICAS
// ============================

// Socios activos / pendientes
$totalActivosStmt = $pdo->query("SELECT COUNT(*) FROM socios WHERE estado = 'activo'");
$totalActivos     = (int)$totalActivosStmt->fetchColumn();

$totalPendientesStmt = $pdo->query("SELECT COUNT(*) FROM socios WHERE estado = 'pendiente'");
$totalPendientes     = (int)$totalPendientesStmt->fetchColumn();

// Año de gestión (constante definida en auth.php)
$anioActual = ANIO_GESTION;

// Cuotas asociadas al año de gestión
$totalCuotasPagadasStmt = $pdo->prepare("
    SELECT COUNT(*) FROM cuotas
    WHERE anio = :a AND estado = 'pagado'
");
$totalCuotasPagadasStmt->execute([':a' => $anioActual]);
$totalCuotasPagadas = (int)$totalCuotasPagadasStmt->fetchColumn();

$totalCuotasPendientesStmt = $pdo->prepare("
    SELECT COUNT(*) FROM cuotas
    WHERE anio = :a AND estado = 'pendiente'
");
$totalCuotasPendientesStmt->execute([':a' => $anioActual]);
$totalCuotasPendientes = (int)$totalCuotasPendientesStmt->fetchColumn();

// ============================
// VISTA
// ============================

include __DIR__ . '/includes/header.php';
?>
<h1 style="margin-bottom:16px;">Panel principal</h1>
<p style="margin-bottom:16px;">
    Resumen general de socios y cuotas del año <?php echo $anioActual; ?>.
</p>

<div class="cards-grid">
    <!-- SOCIOS ACTIVOS -->
    <div class="card">
        <h3>Socios activos</h3>
        <div class="card-number"><?php echo $totalActivos; ?></div>
        <a href="socios.php?estado=activo"
           style="display:inline-block;margin-top:8px;font-size:13px;text-decoration:underline;">
           Ver socios activos
        </a>
    </div>

    <!-- SOCIOS PENDIENTES -->
    <div class="card">
        <h3>Socios pendientes</h3>
        <div class="card-number"><?php echo $totalPendientes; ?></div>
        <a href="socios.php?estado=pendiente"
           style="display:inline-block;margin-top:8px;font-size:13px;text-decoration:underline;">
           Ver socios pendientes
        </a>
    </div>

    <!-- CUOTAS PAGADAS AÑO GESTIÓN -->
    <div class="card">
        <h3>Cuotas pagadas <?php echo $anioActual; ?></h3>
        <div class="card-number"><?php echo $totalCuotasPagadas; ?></div>
        <a href="cuotas.php?anio=<?php echo $anioActual; ?>&estado=pagado"
           style="display:inline-block;margin-top:8px;font-size:13px;text-decoration:underline;">
           Ver cuotas pagadas
        </a>
    </div>

    <!-- CUOTAS PENDIENTES AÑO GESTIÓN -->
    <div class="card">
        <h3>Cuotas pendientes <?php echo $anioActual; ?></h3>
        <div class="card-number"><?php echo $totalCuotasPendientes; ?></div>
        <a href="cuotas.php?anio=<?php echo $anioActual; ?>&estado=pendiente"
           style="display:inline-block;margin-top:8px;font-size:13px;text-decoration:underline;">
           Ver cuotas pendientes
        </a>
    </div>
</div>

<div class="table-wrapper" style="margin-top:24px;">
    <h3 style="margin-bottom:8px;">Últimos socios dados de alta</h3>
    <table>
        <thead>
            <tr>
                <th>Nombre</th>
                <th>Tipo</th>
                <th>Estado</th>
                <th>Fecha alta</th>
            </tr>
        </thead>
        <tbody>
        <?php
        $stmt = $pdo->query("SELECT * FROM socios ORDER BY id DESC LIMIT 10");
        while ($s = $stmt->fetch(PDO::FETCH_ASSOC)): ?>
            <tr>
                <td><?php echo htmlspecialchars($s['nombre'] . ' ' . $s['apellidos']); ?></td>
                <td><?php echo htmlspecialchars($s['tipo_socio']); ?></td>
                <td>
                    <?php if ($s['estado'] === 'activo'): ?>
                        <span class="badge badge-activo">🟢 Activo</span>
                    <?php elseif ($s['estado'] === 'pendiente'): ?>
                        <span class="badge badge-pendiente">🔴 Pendiente</span>
                    <?php else: ?>
                        <span class="badge" style="background:#e5e7eb;color:#4b5563;">⚪ Inactivo</span>
                    <?php endif; ?>
                </td>
                <td><?php echo htmlspecialchars($s['fecha_alta']); ?></td>
            </tr>
        <?php endwhile; ?>
        </tbody>
    </table>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
