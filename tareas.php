<?php
// tareas.php
require_once __DIR__ . '/auth.php';
requireLogin();
$pdo = getDB();

// Año de gestión definido en auth.php
$anioGestion = ANIO_GESTION ?? (int)date('Y');

// Conteos generales
$totalSociosPendientes = (int)$pdo->query("SELECT COUNT(*) FROM socios WHERE estado = 'pendiente'")->fetchColumn();
$totalSociosInactivos  = (int)$pdo->query("SELECT COUNT(*) FROM socios WHERE estado = 'inactivo'")->fetchColumn();

// 🔹 IMPORTANTE: solo contamos cuotas pendientes que tengan socio asociado
$stmtCuPendTotal = $pdo->prepare("
    SELECT COUNT(*)
    FROM cuotas c
    JOIN socios s ON s.id = c.socio_id
    WHERE c.anio = :a
      AND c.estado = 'pendiente'
");
$stmtCuPendTotal->execute([':a' => $anioGestion]);
$totalCuotasPendientes = (int)$stmtCuPendTotal->fetchColumn();

// Listado de socios pendientes
$sociosPendientes = $pdo->query("
    SELECT id, nombre, apellidos, email, telefono, tipo_socio, fecha_alta, nota_interna
    FROM socios
    WHERE estado = 'pendiente'
    ORDER BY fecha_alta DESC, apellidos, nombre
")->fetchAll(PDO::FETCH_ASSOC);

// Listado de cuotas pendientes del año de gestión
$stmt = $pdo->prepare("
    SELECT c.*, s.nombre, s.apellidos, s.email
    FROM cuotas c
    JOIN socios s ON s.id = c.socio_id
    WHERE c.anio = :a AND c.estado = 'pendiente'
    ORDER BY s.apellidos, s.nombre
");
$stmt->execute([':a' => $anioGestion]);
$cuotasPendientes = $stmt->fetchAll(PDO::FETCH_ASSOC);

include __DIR__ . '/includes/header.php';
?>
<h1 style="margin-bottom:16px;">Tareas pendientes para Secretaría</h1>
<p class="form-help" style="margin-bottom:16px;">
    Resumen de pendientes relacionados con altas de socios y cuotas del año de gestión <strong><?php echo htmlspecialchars($anioGestion); ?></strong>.
</p>

<div class="cards-grid" style="margin-bottom:20px;">
    <div class="card">
        <h3>Altas de socios pendientes</h3>
        <div class="card-number"><?php echo $totalSociosPendientes; ?></div>
        <p class="form-help" style="margin-top:4px;">
            Socios que han enviado el formulario o se han dado de alta, pero todavía no se ha validado su pago.
        </p>
    </div>
    <div class="card">
        <h3>Cuotas pendientes (<?php echo htmlspecialchars($anioGestion); ?>)</h3>
        <div class="card-number"><?php echo $totalCuotasPendientes; ?></div>
        <p class="form-help" style="margin-top:4px;">
            Cuotas del año de gestión cuya transferencia aún no se ha marcado como pagada.
        </p>
    </div>
    <div class="card">
        <h3>Socios inactivos</h3>
        <div class="card-number"><?php echo $totalSociosInactivos; ?></div>
        <p class="form-help" style="margin-top:4px;">
            Socios marcados como inactivos (bajas, impagos antiguos, etc.).
        </p>
    </div>
</div>

<div class="table-wrapper" style="margin-bottom:20px;">
    <h3 style="margin-bottom:8px;">Altas de socios pendientes de validar</h3>
    <p class="form-help" style="margin-bottom:12px;">
        Revisa estos socios, comprueba el ingreso en el banco y, si todo está correcto, marca la cuota como pagada desde su ficha o desde <strong>Cuotas y renovaciones</strong>.
    </p>
    <table>
        <thead>
            <tr>
                <th>Nombre</th>
                <th>Tipo de socio</th>
                <th>Fecha alta</th>
                <th>Origen</th>
                <th>Email</th>
                <th>Teléfono</th>
                <th>Acción</th>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($sociosPendientes)): ?>
            <tr>
                <td colspan="7" style="text-align:center; padding:12px;">
                    No hay socios pendientes de validar.
                </td>
            </tr>
        <?php else: ?>
            <?php foreach ($sociosPendientes as $s): ?>
                <tr>
                    <td><?php echo htmlspecialchars($s['nombre'] . ' ' . $s['apellidos']); ?></td>
                    <td><?php echo htmlspecialchars($s['tipo_socio']); ?></td>
                    <td><?php echo htmlspecialchars($s['fecha_alta']); ?></td>
                    <td>
                        <?php
                            $origen = 'Desconocido';
                            if (stripos($s['nota_interna'] ?? '', 'formulario web') !== false) {
                                $origen = 'Formulario web';
                            } elseif (stripos($s['nota_interna'] ?? '', 'alta manual') !== false) {
                                $origen = 'Alta manual';
                            }
                            echo htmlspecialchars($origen);
                        ?>
                    </td>
                    <td><?php echo htmlspecialchars($s['email']); ?></td>
                    <td><?php echo htmlspecialchars($s['telefono']); ?></td>
                    <td>
                        <a class="btn btn-primary" href="socio-ficha.php?id=<?php echo (int)$s['id']; ?>">
                            Ver ficha
                        </a>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>
</div>

<div class="table-wrapper">
    <h3 style="margin-bottom:8px;">Cuotas pendientes del año <?php echo htmlspecialchars($anioGestion); ?></h3>
    <p class="form-help" style="margin-bottom:12px;">
        Estas cuotas están creadas pero no marcadas como pagadas. Cuando revises el banco, puedes validarlas desde aquí o desde la ficha del socio.
    </p>
    <table>
        <thead>
            <tr>
                <th>Socio</th>
                <th>Tipo de socio</th>
                <th>Importe</th>
                <th>Estado</th>
                <th>Fecha validación</th>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($cuotasPendientes)): ?>
            <tr>
                <td colspan="5" style="text-align:center; padding:12px;">
                    No hay cuotas pendientes para el año seleccionado.
                </td>
            </tr>
        <?php else: ?>
            <?php foreach ($cuotasPendientes as $c): ?>
                <tr>
                    <td><?php echo htmlspecialchars($c['nombre'] . ' ' . $c['apellidos']); ?></td>
                    <td><?php echo htmlspecialchars($c['tipo_socio']); ?></td>
                    <td><?php echo htmlspecialchars(number_format((float)$c['importe'], 2, ',', '.')); ?> €</td>
                    <td><span class="badge badge-pendiente">🔴 Pendiente</span></td>
                    <td><?php echo htmlspecialchars($c['fecha_validacion']); ?></td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
