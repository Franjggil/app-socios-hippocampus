<?php
// Mostrar errores mientras depuramos (si luego quieres, puedes comentar estas dos líneas)
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Lógica de autenticación común
require_once __DIR__ . '/auth.php';

$error = '';

// Procesar envío del formulario de login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuario  = trim($_POST['usuario'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($usuario === '' || $password === '') {
        $error = "Por favor, introduce tu usuario y contraseña.";
    } else {
        try {
            // login() está definido en auth.php
            if (login($usuario, $password)) {
                // Login correcto → al panel
                header('Location: dashboard.php');
                exit;
            } else {
                // Usuario/contraseña no coinciden
                $error = "Usuario o contraseña incorrectos.";
            }
        } catch (Throwable $e) {
            // Mostramos detalle del error para poder depurar
            $error = "Error interno en el inicio de sesión: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Acceso al panel de socios - Asociación Hippocampus</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<style>
    :root {
        --bg-main: #111827;
        --card-bg: #344266;
        --input-bg: #55679b;
        --input-text: #f9fafb;
        --accent: #38bdf8;
        --accent-soft: #7dd3fc;
    }
    * {
        box-sizing: border-box;
    }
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
    .login-wrapper {
        width: 100%;
        max-width: 420px;
    }
    .login-card {
        background: var(--card-bg);
        border-radius: 24px;
        padding: 24px 22px 22px;
        box-shadow: 0 24px 60px rgba(15,23,42,0.9);
        border: 1px solid rgba(148,163,184,0.4);
    }
    .logo-circle {
        width: 52px;
        height: 52px;
        border-radius: 999px;
        background: radial-gradient(circle at 30% 20%, #22c55e, #0ea5e9);
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 700;
        font-size: 26px;
        color: #020617;
        margin-bottom: 8px;
    }
    .login-header-title {
        margin: 0;
        font-size: 20px;
        color: #ffffff;
    }
    .login-header-subtitle {
        margin: 4px 0 18px;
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
    .form-group input[type="text"],
    .form-group input[type="password"] {
        width: 100%;
        border-radius: 14px;
        border: none;
        padding: 10px 12px;
        font-size: 14px;
        background: var(--input-bg);
        color: var(--input-text);
    }
    .form-group input::placeholder {
        color: #e5e7eb;
        opacity: 0.85;
    }
    .form-group input:focus {
        outline: 2px solid var(--accent);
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
    .login-footer {
        margin-top: 14px;
        font-size: 12px;
        color: #d1d5db;
        display: flex;
        flex-direction: column;
        gap: 6px;
    }
    .login-footer a {
        color: var(--accent-soft);
        text-decoration: underline;
    }
    .forgot-link {
        font-size: 13px;
        align-self: flex-start;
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
    @media (max-width: 640px) {
        body {
            padding: 16px 10px;
        }
        .login-card {
            padding: 20px 16px 18px;
            border-radius: 0;
        }
    }
</style>
</head>
<body>
<div class="login-wrapper">
    <div class="login-card">
        <div style="display:flex; align-items:center; gap:10px; margin-bottom:10px;">
            <div class="logo-circle">H</div>
            <div>
                <h1 class="login-header-title">Acceso al panel de socios</h1>
                <p class="login-header-subtitle">Introduce tu usuario y contraseña para entrar en la gestión de socios.</p>
            </div>
        </div>

        <?php if (!empty($error)): ?>
            <div class="alert alert-error">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <form method="post">
            <div class="form-group">
                <label for="usuario">Usuario</label>
                <input
                    type="text"
                    id="usuario"
                    name="usuario"
                    autocomplete="username"
                    placeholder="Tu usuario"
                    required
                >
            </div>
            <div class="form-group">
                <label for="password">Contraseña</label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    autocomplete="current-password"
                    placeholder="Tu contraseña"
                    required
                >
            </div>
            <button type="submit" class="btn-primary">Acceder</button>
        </form>

        <div class="login-footer">
            <a class="forgot-link" href="forgot.php">¿Has olvidado tu contraseña?</a>
            <span style="opacity:0.7;">
                Si no deberías tener acceso a este panel, cierra esta ventana.
            </span>
        </div>
    </div>
</div>
</body>
</html>
