<?php
require_once __DIR__ . '/auth.php';
requireLogin();

$pdo  = getDB();
$user = currentUser();

// Solo admin puede entrar aquí
if (!$user || ($user['rol'] ?? '') !== 'admin') {
    http_response_code(403);
    echo "Acceso restringido.";
    exit;
}

// ✅ CÓDIGO DE ACCESO EXTRA (CAMBIA ESTO SI QUIERES)
$CODIGO_AUDITORIA = 'HIPPO-SEGURIDAD-2026';

// Si aún no se ha validado el código extra, mostramos el formulario
if (empty($_SESSION['audit_ok']) || $_SESSION['audit_ok'] !== true) {
    $errorCode = '';

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $codigo = trim($_POST['codigo'] ?? '');

        // Comparamos el código
        if ($codigo === $CODIGO_AUDITORIA) {
            $_SESSION['audit_ok'] = true;
            header("Location: auditoria.php");
            exit;
        } else {
            $errorCode = "Código incorrecto.";
        }
    }

    include __DIR__ . '/includes/header.php';
    ?>
    <h1 style="margin-bottom:16px;">Acceso al registro de cambios</h1>
    <div class="form-card" style="max-width:400px;">
        <p class="form-help" style="margin-bottom:12px;">
            Esta sección está protegida. Introduce el código de acceso facilitado por el administrador.
        </p>
        <?php if ($errorCode): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($errorCode); ?></div>
        <?php endif; ?>
        <form method="post">
            <div class="form-group">
                <label>Código de acceso</label>
                <input type="password" name="codigo" required>
            </div>
            <button class="btn btn-primary" type="submit">Entrar</button>
        </form>
    </div>
    <?php
    include __DIR__ . '/includes/footer.php';
    exit;
}

// 🔹 Si estamos aquí, el usuario es admin y ya ha pasado el código extra

$errorAuditoria = '';
$eventos = [];

try {
    // Cargamos los últimos 200 eventos de auditoría
    $stmt = $pdo->query("
        SELECT a.*, s.nombre AS socio_nombre, s.apellidos AS socio_apellidos
        FROM auditoria a
        LEFT JOIN socios s ON s.id = a.socio_id
        ORDER BY a.fecha_hora DESC
        LIMIT 200
    ");
    $eventos = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $errorAuditoria = "No se ha podido leer la tabla de auditoría: " . $e->getMessage();
}

include __DIR__ . '/includes/header.php';
?>
<h1 style="margin-bottom:16px;">Registro de cambios (auditoría)</h1>
<p class="form-help" style="margin-bottom:16px;">
    Aquí se registran las acciones importantes realizadas por los usuarios del sistema
    (secretaría, tesorería, administración…). Solo accesible con código de seguridad.
</p>

<?php if ($errorAuditoria): ?>
    <div class="alert alert-error" style="margin-bottom:16px;">
        <?php echo htmlspecialchars($errorAuditoria); ?>
    </div>
<?php endif; ?>

<div class="table-wrapper">
    <table>
        <thead>
            <tr>
                <th>Fecha / hora</th>
                <th>Usuario</th>
                <th>Rol</th>
                <th>Socio afectado</th>
                <th>Acción</th>
                <th>Detalle</th>
                <th>IP</th>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($eventos)): ?>
            <tr>
                <td colspan="7" style="text-align:center; padding:12px;">
                    No hay registros de auditoría aún.
                </td>
            </tr>
        <?php else: ?>
            <?php foreach ($eventos as $e): ?>
                <tr>
                    <td><?php echo htmlspecialchars($e['fecha_hora']); ?></td>
                    <td><?php echo htmlspecialchars($e['usuario'] ?? ('ID ' . $e['usuario_id'])); ?></td>
                    <td><?php echo htmlspecialchars($e['rol']); ?></td>
                    <td>
                        <?php if (!empty($e['socio_id'])): ?>
                            <a href="socio-ficha.php?id=<?php echo (int)$e['socio_id']; ?>">
                                <?php
                                    $nombreCompleto = trim((string)($e['socio_nombre'] ?? '') . ' ' . (string)($e['socio_apellidos'] ?? ''));
                                    echo htmlspecialchars($nombreCompleto !== '' ? $nombreCompleto : 'Socio #' . $e['socio_id']);
                                ?>
                            </a>
                        <?php else: ?>
                            -
                        <?php endif; ?>
                    </td>
                    <td><?php echo htmlspecialchars($e['accion']); ?></td>
                    <td style="max-width:260px;"><?php echo nl2br(htmlspecialchars($e['detalle'])); ?></td>
                    <td><?php echo htmlspecialchars($e['ip']); ?></td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
