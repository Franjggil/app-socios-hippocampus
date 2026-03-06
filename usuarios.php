<?php
require_once __DIR__ . '/auth.php';
requireLogin();
$pdo = getDB();

$user = currentUser();
if (!$user || $user['rol'] !== 'admin') {
    // Solo el admin puede gestionar usuarios del sistema
    header('Location: dashboard.php');
    exit;
}

$mensaje = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';

    if ($accion === 'crear') {
        $nombre   = trim($_POST['nombre'] ?? '');
        $usuario  = trim($_POST['usuario'] ?? '');
        $email    = trim($_POST['email'] ?? '');
        $rol      = trim($_POST['rol'] ?? 'secretaria');
        $pass1    = $_POST['password'] ?? '';
        $pass2    = $_POST['password2'] ?? '';

        if ($nombre === '' || $usuario === '' || $email === '' || $pass1 === '' || $pass2 === '') {
            $error = "Por favor, completa todos los campos obligatorios para crear un usuario.";
        } elseif ($pass1 !== $pass2) {
            $error = "Las contraseñas no coinciden.";
        } elseif (strlen($pass1) < 8) {
            $error = "La contraseña debe tener al menos 8 caracteres.";
        } else {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM usuarios WHERE usuario = :u OR email = :e");
            $stmt->execute([':u' => $usuario, ':e' => $email]);
            if ($stmt->fetchColumn() > 0) {
                $error = "Ya existe un usuario con ese nombre de usuario o correo electrónico.";
            } else {
                $hash = password_hash($pass1, PASSWORD_DEFAULT);
                $stmtIns = $pdo->prepare("INSERT INTO usuarios (usuario, nombre, email, rol, password_hash)
                                          VALUES (:u,:n,:e,:r,:p)");
                $stmtIns->execute([
                    ':u' => $usuario,
                    ':n' => $nombre,
                    ':e' => $email,
                    ':r' => $rol,
                    ':p' => $hash
                ]);
                $mensaje = "Usuario creado correctamente. Recuerda comunicarle al usuario su contraseña de acceso.";
            }
        }
    } elseif ($accion === 'borrar') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id === (int)$user['id']) {
            $error = "No puedes borrar tu propio usuario para evitar quedarte sin acceso.";
        } else {
            $stmt = $pdo->prepare("DELETE FROM usuarios WHERE id = :id");
            $stmt->execute([':id' => $id]);
            $mensaje = "Usuario eliminado correctamente.";
        }
    } elseif ($accion === 'reset_pass') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) {
            $error = "Usuario no válido para restablecer la contraseña.";
        } else {
            $nuevaPass = 'Hipo' . rand(1000, 9999) . '!';
            $hash = password_hash($nuevaPass, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE usuarios SET password_hash = :p WHERE id = :id");
            $stmt->execute([':p' => $hash, ':id' => $id]);
            $mensaje = "Contraseña restablecida. Nueva contraseña temporal: " . htmlspecialchars($nuevaPass);
        }
    }
}

$stmt = $pdo->query("SELECT id, usuario, nombre, email, rol FROM usuarios ORDER BY id DESC");
$usuarios = $stmt->fetchAll(PDO::FETCH_ASSOC);

include __DIR__ . '/includes/header.php';
?>
<h1 style="margin-bottom:12px;">Usuarios del sistema</h1>
<p class="form-help" style="margin-bottom:16px;">
    Desde aquí puedes dar de alta a las personas que tendrán acceso al panel de gestión
    (por ejemplo, la secretaria o más administradores). Solo el perfil <strong>admin</strong> puede ver esta pantalla.
</p>

<?php if ($mensaje): ?>
<div class="alert alert-success"><?php echo $mensaje; ?></div>
<?php endif; ?>
<?php if ($error): ?>
<div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
<?php endif; ?>

<div class="cards-grid">
    <div class="card">
        <h3>Usuarios existentes</h3>
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>Nombre</th>
                        <th>Usuario</th>
                        <th>Correo</th>
                        <th>Rol</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($usuarios as $u): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($u['nombre']); ?></td>
                        <td><?php echo htmlspecialchars($u['usuario']); ?></td>
                        <td><?php echo htmlspecialchars($u['email']); ?></td>
                        <td><?php echo htmlspecialchars($u['rol']); ?></td>
                        <td>

                            <!-- Reset pass -->
                            <form method="post" style="display:inline;" onsubmit="return confirm('¿Restablecer la contraseña de este usuario?');">
                                <input type="hidden" name="accion" value="reset_pass">
                                <input type="hidden" name="id" value="<?php echo (int)$u['id']; ?>">
                                <button type="submit" class="btn btn-secondary" style="font-size:12px; padding:4px 8px;">Reset pass</button>
                            </form>

                            <!-- NUEVO BOTÓN CAMBIAR CONTRASEÑA -->
                            <a href="usuario-password.php?id=<?php echo (int)$u['id']; ?>"
                               class="btn btn-secondary"
                               style="font-size:12px; padding:4px 8px; margin-left:4px;">
                               Cambiar pass
                            </a>

                            <!-- Borrar usuario -->
                            <?php if ((int)$u['id'] !== (int)$user['id']): ?>
                            <form method="post" style="display:inline;" onsubmit="return confirm('¿Seguro que quieres borrar este usuario?');">
                                <input type="hidden" name="accion" value="borrar">
                                <input type="hidden" name="id" value="<?php echo (int)$u['id']; ?>">
                                <button type="submit" class="btn btn-danger" style="font-size:12px; padding:4px 8px;">Borrar</button>
                            </form>
                            <?php else: ?>
                                <span style="font-size:11px; color:#9ca3af;">(tú mismo)</span>
                            <?php endif; ?>

                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($usuarios)): ?>
                    <tr>
                        <td colspan="5">No hay usuarios dados de alta todavía.</td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <h3>Crear nuevo usuario</h3>
        <form method="post" class="stacked-form">
            <input type="hidden" name="accion" value="crear">
            <div class="form-group">
                <label>Nombre completo *</label>
                <input type="text" name="nombre" required>
            </div>
            <div class="form-group">
                <label>Nombre de usuario *</label>
                <input type="text" name="usuario" required>
            </div>
            <div class="form-group">
                <label>Correo electrónico *</label>
                <input type="email" name="email" required>
            </div>
            <div class="form-group">
                <label>Rol *</label>
                <select name="rol" required>
                    <option value="secretaria">Secretaria / Gestión</option>
                    <option value="admin">Admin (control total)</option>
                </select>
            </div>
            <div class="form-group">
                <label>Contraseña *</label>
                <input type="password" name="password" required>
            </div>
            <div class="form-group">
                <label>Repite la contraseña *</label>
                <input type="password" name="password2" required>
            </div>
            <button type="submit" class="btn btn-primary">Crear usuario</button>
        </form>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
