<?php
// Mostrar errores SOLO mientras probamos (si luego quieres, puedes comentar estas dos líneas)
ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/db.php';

$error   = '';
$mensaje = '';
$pdo     = null;

// Intentamos obtener la conexión usando la misma función que usa toda la app
try {
    $pdo = getDB();
} catch (Throwable $e) {
    // Si falla la conexión, mostramos mensaje genérico (y evitamos error 500)
    $error = "No se ha podido conectar con la base de datos. Inténtalo de nuevo más tarde.";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$error) {
    $email = trim($_POST['email'] ?? '');

    if ($email === '') {
        $error = "Por favor, introduce el correo electrónico con el que accedes al panel.";
    } else {
        try {
            // IMPORTANTE:
            // Aquí asumimos que la tabla se llama 'usuarios' y que el campo del correo es 'email'
            // y la contraseña hasheada está en 'password_hash', igual que en el panel de usuarios.
            $stmt = $pdo->prepare("SELECT id, nombre, email FROM usuarios WHERE email = :email LIMIT 1");
            $stmt->execute([':email' => $email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            // Mensaje genérico SIEMPRE (para no decir si existe o no el correo)
            $mensaje = "Si el correo introducido está registrado, recibirás en unos minutos un email con una nueva contraseña temporal.";

            if ($user) {
                // Generamos nueva contraseña temporal
                $nuevaPass = 'Hipo' . rand(1000, 9999) . '!';

                // Hasheamos igual que en el panel cuando haces "Reset pass"
                $hash = password_hash($nuevaPass, PASSWORD_DEFAULT);

                $upd = $pdo->prepare("UPDATE usuarios SET password_hash = :hash WHERE id = :id");
                $upd->execute([
                    ':hash' => $hash,
                    ':id'   => $user['id'],
                ]);

                // Enviamos email con la nueva contraseña
                $para   = $user['email'];
                $asunto = "Nueva contraseña para el panel de socios - Asociación Hippocampus";
                $cuerpo = "Hola " . $user['nombre'] . ",\n\n"
                    . "Has solicitado restablecer tu contraseña de acceso al panel de socios.\n\n"
                    . "Tu nueva contraseña temporal es:\n"
                    . "    " . $nuevaPass . "\n\n"
                    . "Te recomendamos cambiarla cuanto antes (pidiéndolo a administración) "
                    . "y borrar este correo cuando la hayas utilizado.\n\n"
                    . "Si no has solicitado este cambio, contacta con la asociación cuanto antes.\n\n"
                    . "Asociación Hippocampus.";
                $cabeceras  = "From: secretaria@asociacionhippocampus.com\r\n";
                $cabeceras .= "Reply-To: secretaria@asociacionhippocampus.com\r\n";

                // Silenciamos posibles avisos del servidor de correo
                @mail($para, $asunto, $cuerpo, $cabeceras);
            }
        } catch (Throwable $e) {
            // Si hay algún error de SQL (tabla, columnas, etc.) evitamos 500 igualmente
            $error = "Se ha producido un error al procesar la solicitud. Inténtalo de nuevo más tarde.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Recuperar contraseña - Panel de socios</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<style>
    body {
        margin: 0;
        font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
        background: radial-gradient(circle at top, #1f2937 0, #020617 50%, #000 100%);
        color: #e5e7eb;
        min-height: 100vh;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 24px 12px;
    }
    .box {
        width: 100%;
        max-width: 420px;
        background: #344266;
        border-radius: 24px;
        padding: 22px 20px 20px;
        box-shadow: 0 24px 60px rgba(15,23,42,0.9);
        border: 1px solid rgba(148,163,184,0.4);
    }
    h1 {
        margin: 0 0 6px;
        font-size: 20px;
        color: #fff;
    }
    p.subtitle {
        margin: 0 0 18px;
        font-size: 13px;
        color: #d1d5db;
    }
    .form-group {
        margin-bottom: 14px;
    }
    .form-group label {
        display: block;
        font-size: 14px;
        margin-bottom: 6px;
        color: #e5e7eb;
    }
    .form-group input[type="email"] {
        width: 100%;
        border-radius: 14px;
        border: none;
        padding: 10px 12px;
        font-size: 14px;
        background: #55679b;
        color: #f9fafb;
    }
    .form-group input::placeholder {
        color: #e5e7eb;
        opacity: 0.85;
    }
    .form-group input:focus {
        outline: 2px solid #38bdf8;
    }
    .btn-primary {
        width: 100%;
        border-radius: 999px;
        border: none;
        padding: 10px 16px;
        font-size: 15px;
        font-weight: 600;
        background: linear-gradient(135deg,#38bdf8,#22c55e);
        color: #020617;
        cursor: pointer;
        margin-top: 4px;
    }
    .btn-primary:hover {
        filter: brightness(1.06);
    }
    .alert {
        border-radius: 12px;
        padding: 9px 10px;
        font-size: 13px;
        margin-bottom: 12px;
    }
    .alert-error {
        background: rgba(248,113,113,0.18);
        border: 1px solid rgba(248,113,113,0.7);
        color: #fee2e2;
    }
    .alert-success {
        background: rgba(34,197,94,0.18);
        border: 1px solid rgba(34,197,94,0.7);
        color: #bbf7d0;
    }
    a.back-link {
        display: inline-block;
        margin-top: 10px;
        font-size: 13px;
        color: #7dd3fc;
        text-decoration: underline;
    }
</style>
</head>
<body>
<div class="box">
    <h1>Recuperar contraseña</h1>
    <p class="subtitle">
        Introduce el correo con el que accedes al panel. Si está registrado, te enviaremos una nueva contraseña temporal.
    </p>

    <?php if ($error): ?>
        <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>
    <?php if ($mensaje): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($mensaje); ?></div>
    <?php endif; ?>

    <form method="post">
        <div class="form-group">
            <label for="email">Correo electrónico de acceso</label>
            <input type="email" id="email" name="email" required placeholder="tucorreo@ejemplo.com">
        </div>
        <button type="submit" class="btn-primary">Enviar nueva contraseña</button>
    </form>

    <a href="login.php" class="back-link">Volver a la pantalla de acceso</a>
</div>
</body>
</html>
