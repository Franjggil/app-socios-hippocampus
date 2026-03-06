<?php
require_once __DIR__ . '/auth.php';
requireLogin();
$pdo = getDB();

// =========================
//  Filtros de búsqueda
// =========================
$busqueda = trim($_GET['q'] ?? '');
$estado   = $_GET['estado'] ?? '';
$tipo     = $_GET['tipo'] ?? '';

// =========================
//  Construcción de la query
// =========================
$sql = "SELECT * FROM socios WHERE 1=1";
$params = [];

// Búsqueda libre (nombre, apellidos, email, teléfono)
if ($busqueda !== '') {
    $sql .= " AND (
        nombre   LIKE :q
        OR apellidos LIKE :q
        OR email     LIKE :q
        OR telefono  LIKE :q
    )";
    $params[':q'] = '%' . $busqueda . '%';
}

// Filtro por estado
if ($estado !== '') {
    $sql .= " AND estado = :estado";
    $params[':estado'] = $estado;
}

// Filtro por tipo (coincidencia parcial, insensible a mayúsculas)
if ($tipo !== '') {
    // ejemplo: 'individual' -> buscará '%individual%'
    $sql .= " AND lower(tipo_socio) LIKE :tipo";
    $params[':tipo'] = '%' . strtolower($tipo) . '%';
}

// Orden
$sql .= " ORDER BY apellidos, nombre";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

include __DIR__ . '/includes/header.php';
?>
<h1 style="margin-bottom:16px;">Socios</h1>

<form method="get" style="margin-bottom:12px; display:flex; gap:8px; flex-wrap:wrap; align-items:flex-end;">

    <div style="flex:1 1 260px;">
        <label for="q" class="form-help" style="display:block;margin-bottom:4px;">
            Buscar (nombre, apellidos, email o teléfono)
        </label>
        <input
            type="text"
            id="q"
            name="q"
            placeholder="Ej.: Ana, García, 600..., correo@..."
            value="<?php echo htmlspecialchars($busqueda); ?>"
            style="width:100%;"
        >
    </div>

    <div>
        <label for="estado" class="form-help" style="display:block;margin-bottom:4px;">Estado</label>
        <select name="estado" id="estado">
            <option value="">Todos</option>
            <option value="activo"    <?php if ($estado === 'activo')    echo 'selected'; ?>>Activos</option>
            <option value="pendiente" <?php if ($estado === 'pendiente') echo 'selected'; ?>>Pendientes</option>
            <option value="inactivo"  <?php if ($estado === 'inactivo')  echo 'selected'; ?>>Inactivos</option>
        </select>
    </div>

    <div>
        <label for="tipo" class="form-help" style="display:block;margin-bottom:4px;">Tipo de socio</label>
        <select name="tipo" id="tipo">
            <option value="">Todos</option>
            <option value="individual" <?php if ($tipo === 'individual') echo 'selected'; ?>>Individual</option>
            <option value="familiar"   <?php if ($tipo === 'familiar')   echo 'selected'; ?>>Familiar</option>
            <option value="protector"  <?php if ($tipo === 'protector')  echo 'selected'; ?>>Protector</option>
        </select>
    </div>

    <div style="display:flex; gap:8px;">
        <button class="btn btn-secondary" type="submit">Filtrar</button>
        <button class="btn btn-primary" type="button"
                onclick="window.location.href='socios.php';">
            Limpiar
        </button>
    </div>
</form>

<div class="table-wrapper">
    <table>
        <thead>
            <tr>
                <th>Nombre</th>
                <th>Tipo</th>
                <th>Estado</th>
                <th>Teléfono</th>
                <th>Email</th>
                <th>Acción</th>
            </tr>
        </thead>
        <tbody>
        <?php while ($s = $stmt->fetch(PDO::FETCH_ASSOC)): ?>
            <tr>
                <td><?php echo htmlspecialchars($s['nombre'] . ' ' . $s['apellidos']); ?></td>
                <td><?php echo htmlspecialchars($s['tipo_socio']); ?></td>
                <td>
                    <?php if ($s['estado'] === 'activo'): ?>
                        <span class="badge badge-activo">🟢 Activo</span>
                    <?php elseif ($s['estado'] === 'inactivo'): ?>
                        <span class="badge" style="background:#e5e7eb; color:#4b5563;">⚪ Inactivo</span>
                    <?php else: ?>
                        <span class="badge badge-pendiente">🔴 Pendiente</span>
                    <?php endif; ?>
                </td>
                <td><?php echo htmlspecialchars($s['telefono']); ?></td>
                <td><?php echo htmlspecialchars($s['email']); ?></td>
                <td>
                    <a class="btn btn-primary" href="socio-ficha.php?id=<?php echo $s['id']; ?>">
                        Ver ficha
                    </a>
                </td>
            </tr>
        <?php endwhile; ?>
        </tbody>
    </table>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
