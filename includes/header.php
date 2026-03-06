<?php
require_once __DIR__ . '/../auth.php';
$user = currentUser();
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Gestión Socios Hippocampus</title>

<link rel="stylesheet" href="/app-socios/assets/style.css?v=1">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
</head>
<body>
<div class="app-layout">
    <aside class="sidebar">
        <div class="sidebar-logo">
            <div class="logo-circle" style="background:none; padding:0;">
                <img src="https://asociacionhippocampus.com/wp-content/uploads/2024/01/asociacion-hippocampus-logo.png"
                     alt="Logo Hippocampus"
                     style="
                        width:48px;
                        height:48px;
                        border-radius:50%;
                        object-fit:cover;
                        display:block;
                     ">
            </div>
            <div class="logo-text">
                <span>Asociación</span>
                <strong>Hippocampus</strong>
            </div>
        </div>
        <nav class="sidebar-nav">
            <a href="dashboard.php">📋 Panel</a>
            <a href="tareas.php">🔔 Tareas</a>
            <a href="socios.php">🧍 Socios</a>
            <a href="alta-manual.php">➕ Alta manual</a>
            <a href="cuotas.php">📅 Cuotas y renovaciones</a>
            <a href="familias.php">👨‍👩‍👧 Familias</a>
            <a href="resumen-economico.php">💶 Resumen económico</a>
            <a href="exportar.php">📤 Exportar datos</a>
            <a href="faq.php">❓ Ayuda / FAQ</a>

            <?php if ($user && $user['rol'] === 'admin'): ?>
                <a href="auditoria.php">📜 Registro de cambios</a>
                <a href="usuarios.php">👤 Usuarios del sistema</a>
            <?php endif; ?>
        </nav>
        <div class="sidebar-footer">
            <?php if ($user): ?>
                <div class="user-info">
                    <span><?php echo htmlspecialchars($user['nombre']); ?></span>
                    <small><?php echo htmlspecialchars($user['rol']); ?></small>
                </div>
                <a href="logout.php" class="btn-logout">Cerrar sesión</a>
            <?php endif; ?>
        </div>
    </aside>
    <main class="main-content">
