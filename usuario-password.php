<?php
// usuario-password.php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/db.php';

requireLogin();

// Solo admin puede cambiar contraseñas
if (empty($_SESSION['rol']) || $_SESSION['rol'] !== 'admin') {
    http_response_code(403);
    echo "No tienes permiso para cambiar contraseñas.";
    exit;
}

$pdo   = getDB();
$error = '';
$ok    = '';
$id    = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {
    die("Usuario no válido.");
}

// Cargar datos del usuario a editar
$stmt = $pdo->prepare("SELECT id, nombre, usuario, email, rol FROM usuarios WHERE id = :id");
$stmt->execute([':id' => $id]);
$target = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$target) {
    die("Usuario no encontrado.");
}

// Procesar formulario de cambio de contraseña
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pass1 = $_POST['password']  ?? '';
    $pass2 = $_POST['password2'] ?? '';

    if ($pass1 === '' || $pass2 === '') {
        $error = "Rellena ambos campos de contraseña.";
    } elseif ($pass1 !== $pass2) {
        $error = "Las contraseñas no coinciden.";
    } elseif (strlen($pass1) < 8) {
        $error = "La contraseña debe tener al menos 8 caracteres.";
    } else {
        $hash = password_hash($pass1, PASSWORD_DEFAULT);
        $upd  = $pdo->prepare("UPDATE usuarios SET password_hash = :hash WHERE id = :id");
        $upd->execute([
            ':hash' => $hash,
            ':id'   => $target['id'],
        ]);
        $ok = "Contraseña actualizada correctamente.";
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Cambiar contraseña - Panel de socios</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<style>
    body {
        margin:0;
        font-family: system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;
        background:#f3f4f6;
    }
    .wrap {
        max-width: 960px;
        margin: 40px auto;
        padding: 16px;
    }
    .card {
        background:#ffffff;
        border-radius:16px;
        padding:24px;
        box-shadow:0 10px 30px rgba(15,23,42,0.12);
    }
    h1 {
        margin-top:0;
        margin-bottom:12px;
        font-size:22px;
    }
    .user-info {
        font-size:14px;
        margin-bottom:18px;
        color:#4b5563;
    }
    .user-info strong {
        color:#111827;
    }
    .alert {
        border-radius:10px;
        padding:10px 12px;
        font-size:14px;
        margin-bottom:12px;
    }
    .alert-error {
        background:#fee2e2;
        color:#991b1b;
        border:1px solid #fecaca;
    }
    .alert-ok {
        background:#dcfce7;
        color:#166534;
        border:1px solid #bbf7d0;
    }
    label {
        display:block;
        font-size:14px;
        margin-bottom:4px;
        color:#111827;
    }
    input[type="password"] {
        width:100%;
        border-radius:10px;
        border:1px solid #d1d5db;
        padding:8px 10px;
        font-size:14px;
        margin-bottom:12px;
    }
    button {
        border:none;
        border-radius:999px;
        padding:9px 18px;
        font-size:14px;
        font-weight:600;
        background:linear-gradient(135deg,#38bdf8,#22c55e);
        color:#02131f;
        cursor:pointer;
    }
    a.volver {
        display:inline-block;
        margin-top:14px;
        font-size:14px;
        color:#2563eb;
        text-decoration:none;
    }
</style>
</head>
<body>
<div class="wrap">
    <div class="card">
        <h1>Cambiar contraseña</h1>

        <div class="user-info">
            <div><strong>Nombre:</strong> <?= htmlspecialchars($target['nombre']) ?></div>
            <div><strong>Usuario:</strong> <?= htmlspecialchars($target['usuario']) ?></div>
            <div><strong>Correo:</strong> <?= htmlspecialchars($target['email']) ?></div>
            <div><strong>Rol:</strong> <?= htmlspecialchars($target['rol']) ?></div>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <?php if ($ok): ?>
            <div class="alert alert-ok"><?= htmlspecialchars($ok) ?></div>
        <?php endif; ?>

        <form method="post">
            <label for="password">Nueva contraseña</label>
            <input type="password" id="password" name="password" required>

            <label for="password2">Repite la contraseña</label>
            <input type="password" id="password2" name="password2" required>

            <button type="submit">Guardar contraseña</button>
        </form>

        <a href="usuarios.php" class="volver">← Volver a usuarios del sistema</a>
    </div>
</div>
</body>
</html>
