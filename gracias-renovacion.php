<?php
require_once __DIR__ . '/config.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Gracias por tu renovación</title>
<link rel="stylesheet" href="assets/style.css">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta http-equiv="refresh" content="4;url=<?php echo WP_URL_RENOVACION; ?>">
</head>
<body style="display:flex; align-items:center; justify-content:center; min-height:100vh; background:#e5e7eb;">
<div class="form-card" style="text-align:center;">
    <h2>¡Gracias por renovar!</h2>
    <p style="margin-top:8px;">Hemos registrado tu renovación. Revisa tu correo para ver los datos de la cuenta bancaria.</p>
    <p class="form-help" style="margin-top:8px;">En unos segundos volverás a la página de renovación de socios.</p>
</div>
</body>
</html>
