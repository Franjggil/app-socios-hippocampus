<?php
// auth.php
// Gestión de sesión y autenticación para el panel de socios

require_once __DIR__ . '/db.php';

// Año de gestión (si no está definido en otro sitio)
if (!defined('ANIO_GESTION')) {
    define('ANIO_GESTION', 2026);
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Inicia sesión para un usuario del panel.
 *
 * @param string $usuario   Nombre de usuario (campo "usuario" en la tabla usuarios)
 * @param string $password  Contraseña en texto plano introducida en el login
 * @return bool             true si el login es correcto, false si falla
 */
function login(string $usuario, string $password): bool
{
    $pdo = getDB();

    $stmt = $pdo->prepare("
        SELECT id, usuario, nombre, email, password_hash, rol
        FROM usuarios
        WHERE usuario = :usuario
        LIMIT 1
    ");
    $stmt->execute([':usuario' => $usuario]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        return false; // usuario no existe
    }

    if (!password_verify($password, $user['password_hash'])) {
        return false; // contraseña incorrecta
    }

    // Datos en sesión (nuevo esquema)
    $_SESSION['user_id']      = $user['id'];
    $_SESSION['user_usuario'] = $user['usuario'];
    $_SESSION['user_nombre']  = $user['nombre'];
    $_SESSION['user_email']   = $user['email'];
    $_SESSION['user_rol']     = $user['rol'] ?? 'user';

    // Compatibilidad con código antiguo
    $_SESSION['id']      = $user['id'];
    $_SESSION['usuario'] = $user['usuario'];
    $_SESSION['nombre']  = $user['nombre'];
    $_SESSION['email']   = $user['email'];
    $_SESSION['rol']     = $user['rol'] ?? 'user';

    return true;
}

/**
 * Obliga a estar logueado para ver una página.
 */
function requireLogin(): void
{
    if (empty($_SESSION['user_id']) && empty($_SESSION['id'])) {
        header('Location: login.php');
        exit;
    }
}

/**
 * Devuelve los datos básicos del usuario actual desde la sesión.
 *
 * @return array|null
 */
function currentUser(): ?array
{
    if (!empty($_SESSION['user_id'])) {
        return [
            'id'      => $_SESSION['user_id'],
            'usuario' => $_SESSION['user_usuario'] ?? null,
            'nombre'  => $_SESSION['user_nombre'] ?? null,
            'email'   => $_SESSION['user_email'] ?? null,
            'rol'     => $_SESSION['user_rol'] ?? null,
        ];
    }

    if (!empty($_SESSION['id'])) {
        return [
            'id'      => $_SESSION['id'],
            'usuario' => $_SESSION['usuario'] ?? null,
            'nombre'  => $_SESSION['nombre'] ?? null,
            'email'   => $_SESSION['email'] ?? null,
            'rol'     => $_SESSION['rol'] ?? null,
        ];
    }

    return null;
}

/**
 * Hace una copia de seguridad diaria de la base de datos SQLite.
 * - Copias en /app-socios/backups
 * - Una copia por día: socios_YYYYMMDD.sqlite
 * - Limpia copias con más de X días
 * - Escribe log en backups/backup_log.txt
 */
function hacerBackupDiario(): void
{
    // DB_PATH viene de config.php (incluido en db.php)
    if (!defined('DB_PATH')) {
        return;
    }

    $dbPath = DB_PATH;
    $fechaAhora = date('Y-m-d H:i:s');

    $backupDir = __DIR__ . '/backups';
    $logFile   = $backupDir . '/backup_log.txt';

    // Asegurar carpeta backups
    if (!is_dir($backupDir)) {
        @mkdir($backupDir, 0775, true);
    }

    if (!is_dir($backupDir)) {
        // No se ha podido crear la carpeta, dejamos constancia
        @file_put_contents($logFile, "[$fechaAhora] ERROR: No se pudo crear la carpeta backups.\n", FILE_APPEND);
        return;
    }

    // Comprobar que existe la BD
    if (!file_exists($dbPath)) {
        @file_put_contents($logFile, "[$fechaAhora] ERROR: No se encuentra la BD en: $dbPath\n", FILE_APPEND);
        return;
    }

    // Nombre para HOY
    $hoy = date('Ymd');
    $backupFile = $backupDir . "/socios_{$hoy}.sqlite";

    // Si hoy ya existe copia, nada que hacer (solo lo dejamos registrado en log)
    if (file_exists($backupFile)) {
        @file_put_contents($logFile, "[$fechaAhora] INFO: Backup de hoy ya existe ($backupFile), no se crea otro.\n", FILE_APPEND);
        return;
    }

    // Intentar copiar
    if (@copy($dbPath, $backupFile)) {
        @file_put_contents($logFile, "[$fechaAhora] OK: Backup creado en $backupFile\n", FILE_APPEND);

        // Limpieza de copias antiguas
        $diasConservar = 60;
        $limiteTiempo  = time() - ($diasConservar * 86400);

        if ($gestor = @opendir($backupDir)) {
            while (($fich = readdir($gestor)) !== false) {
                if ($fich === '.' || $fich === '..' || $fich === 'backup_log.txt') {
                    continue;
                }
                $ruta = $backupDir . '/' . $fich;
                if (is_file($ruta) && filemtime($ruta) < $limiteTiempo) {
                    @unlink($ruta);
                }
            }
            closedir($gestor);
        }
    } else {
        @file_put_contents($logFile, "[$fechaAhora] ERROR: Fallo al copiar BD a $backupFile\n", FILE_APPEND);
    }
}

/**
 * Cierra sesión y muestra una página de cierre informando del backup.
 */
function logout(): void
{
    // 1) Hacemos el backup diario ANTES de cerrar la sesión
    hacerBackupDiario();

    // 2) Cerramos la sesión
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }

    session_destroy();

    // 3) Mostramos la pantalla de "sesión cerrada"
    ?>
    <!DOCTYPE html>
    <html lang="es">
    <head>
        <meta charset="UTF-8">
        <title>Sesión cerrada</title>
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <style>
            body {
                margin: 0;
                font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
                background: #0f172a;
                color: #e5e7eb;
                display: flex;
                align-items: center;
                justify-content: center;
                min-height: 100vh;
            }
            .card {
                background: #111827;
                border-radius: 16px;
                padding: 24px 28px;
                max-width: 420px;
                text-align: center;
                box-shadow: 0 20px 40px rgba(0, 0, 0, .5);
            }
            h1 {
                font-size: 20px;
                margin-bottom: 12px;
            }
            p {
                font-size: 14px;
                margin-bottom: 16px;
                color: #d1d5db;
            }
            .btn {
                display: inline-block;
                padding: 8px 16px;
                border-radius: 999px;
                border: none;
                text-decoration: none;
                font-size: 14px;
                background: #22c55e;
                color: #022c22;
                font-weight: 600;
            }
            .small {
                font-size: 12px;
                color: #9ca3af;
                margin-top: 8px;
            }
        </style>
    </head>
    <body>
        <div class="card">
            <h1>Sesión cerrada</h1>
            <p>
                Hemos cerrado tu sesión correctamente.<br>
                Si hoy aún no existía copia, se ha realizado una copia de seguridad de los datos.
            </p>
            <a class="btn" href="login.php">Volver a iniciar sesión</a>
            <div class="small">
                Copia automática diaria al cerrar sesión.
            </div>
        </div>
    </body>
    </html>
    <?php
    exit;
}
