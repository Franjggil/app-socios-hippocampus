<?php
require_once __DIR__ . '/auth.php';
requireLogin();
$pdo = getDB();

// Año que se muestra: si no hay parámetro, usamos el año de gestión
$anio = isset($_GET['anio']) ? (int)$_GET['anio'] : ANIO_GESTION;

// Estado opcional (pagado / pendiente)
$estado = $_GET['estado'] ?? '';
if ($estado !== 'pagado' && $estado !== 'pendiente') {
    $estado = ''; // valor inválido → sin filtro por estado
}

// Marcar cuota como pagada
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['marcar_pagado'])) {
    $cid = (int)$_POST['cuota_id'];

    // Marcamos cuota pagada y fecha de validación
    $stmt = $pdo->prepare("
        UPDATE cuotas
        SET estado = 'pagado',
            fecha_validacion = :f
        WHERE id = :id
    ");
    $stmt->execute([
        ':f'  => date('Y-m-d'),
        ':id' => $cid
    ]);

    // Ponemos socio como activo
    $pdo->exec("
        UPDATE socios
        SET estado = 'activo'
        WHERE id IN (SELECT socio_id FROM cuotas WHERE id = " . $cid . ")
    ");

    // Redirigimos para evitar reenvío de formulario
    $redir = "cuotas.php?anio={$anio}";
    if ($estado) {
        $redir .= "&estado={$estado}";
    }
    header("Location: {$redir}");
    exit;
}

// Construimos la consulta con filtros
$sql = "
    SELECT c.*, s.nombre, s.apellidos
    FROM cuotas c
    JOIN socios s ON c.socio_id = s.id
    WHERE c.anio = :a
";
$params = [':a' => $anio];

if ($estado) {
    $sql .= " AND c.estado = :estado";
    $params[':estado'] = $estado;
}

$sql .= " ORDER BY s.apellidos, s.nombre";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$cuotas = $stmt->fetchAll(PDO::FETCH_ASSOC);

include __DIR__ . '/includes/header.php';
?>
<h1 style="margin-bottom:16px;">Cuotas y renovaciones</h1>

<form method="get" style="margin-bottom:12px; display:flex; gap:8px; flex-wrap:wrap; align-items:center;">
    <label>
        Año:
        <input type="number" name="anio"
               value="<?php echo htmlspecialchars($anio); ?>"
               style="width:100px; margin-left:4px;">
    </label>

    <label>
        Estado:
        <select name="estado" style="margin-left:4px;">
            <option value="">Todos</option>
            <option value="pagado"    <?php if ($estado === 'pagado')    echo 'selected'; ?>>Pagado</option>
            <option value="pendiente" <?php if ($estado === 'pendiente') echo 'selected'; ?>>Pendiente</option>
        </select>
    </label>

    <button class="btn btn-secondary" type="submit">Ver</button>
</form>

<?php if ($estado): ?>
    <p class="form-help" style="margin-bottom:8px;">
        Mostrando cuotas con estado <strong><?php echo htmlspecialchars($estado); ?></strong>
        para el año <strong><?php echo htmlspecialchars($anio); ?></strong>.
    </p>
<?php endif; ?>

<div class="table-wrapper">
<table>
    <thead>
        <tr>
            <th>Socio</th>
            <th>Tipo</th>
            <th>Importe</th>
            <th>Estado</th>
            <th>Fecha validación</th>
            <th>Acción</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($cuotas as $c): ?>
        <tr>
            <td><?php echo htmlspecialchars($c['nombre'] . ' ' . $c['apellidos']); ?></td>
            <td><?php echo htmlspecialchars($c['tipo_socio']); ?></td>
            <td><?php echo htmlspecialchars($c['importe']); ?> €</td>
            <td>
                <?php if ($c['estado'] === 'pagado'): ?>
                    <span class="badge badge-activo">🟢 Pagado</span>
                <?php else: ?>
                    <span class="badge badge-pendiente">🔴 Pendiente</span>
                <?php endif; ?>
            </td>
            <td><?php echo htmlspecialchars($c['fecha_validacion']); ?></td>
            <td>
                <?php if ($c['estado'] !== 'pagado'): ?>
                <form method="post" style="display:inline;">
                    <input type="hidden" name="cuota_id" value="<?php echo (int)$c['id']; ?>">
                    <button class="btn btn-success" type="submit" name="marcar_pagado"
                            onclick="return confirm('¿Seguro que has comprobado el pago en el banco?');">
                        Marcar pagado
                    </button>
                </form>
                <?php endif; ?>
            </td>
        </tr>
        <?php endforeach; ?>

        <?php if (empty($cuotas)): ?>
        <tr>
            <td colspan="6" style="text-align:center; font-size:14px; color:#6b7280;">
                No hay cuotas para los filtros seleccionados.
            </td>
        </tr>
        <?php endif; ?>
    </tbody>
</table>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
