<?php
require_once __DIR__ . '/db.php';

$pdo = getDB();
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $telefono = trim($_POST['telefono'] ?? '');
    $tipo_socio = trim($_POST['tipo_socio'] ?? '');
    $comentario = trim($_POST['comentario'] ?? '');
    $rgpd = isset($_POST['rgpd']) ? 1 : 0;

    if ($email === '' || $telefono === '' || $tipo_socio === '') {
        $error = "Por favor, completa todos los campos obligatorios.";
    } elseif (!$rgpd) {
        $error = "Debes aceptar la Política de Privacidad.";
    } else {
        $stmt = $pdo->prepare("SELECT * FROM socios WHERE email = :e AND telefono = :t LIMIT 1");
        $stmt->execute([':e' => $email, ':t' => $telefono]);
        $socio = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$socio) {
            $error = "No se ha encontrado un socio con esos datos. Comprueba el email y el teléfono.";
        } else {
            $socioId = $socio['id'];
            // Calcular importe según tipo elegido para este año
            $precio = 0;
            if ($tipo_socio === 'individual') $precio = 20;
            elseif ($tipo_socio === 'familiar') $precio = 30;
            elseif ($tipo_socio === 'protector') $precio = 50;

            $anio = (int)date('Y');

            // Buscar cuota de este año
            $stmtC = $pdo->prepare("SELECT * FROM cuotas WHERE socio_id = :id AND anio = :anio LIMIT 1");
            $stmtC->execute([':id' => $socioId, ':anio' => $anio]);
            $cuota = $stmtC->fetch(PDO::FETCH_ASSOC);
            if ($cuota) {
                $upd = $pdo->prepare("UPDATE cuotas SET tipo_socio = :tipo, importe = :imp, estado = 'pendiente' WHERE id = :cid");
                $upd->execute([
                    ':tipo' => $tipo_socio,
                    ':imp' => $precio,
                    ':cid' => $cuota['id']
                ]);
            } else {
                $ins = $pdo->prepare("INSERT INTO cuotas (socio_id, anio, tipo_socio, importe, estado) VALUES (:id,:anio,:tipo,:imp,'pendiente')");
                $ins->execute([
                    ':id' => $socioId,
                    ':anio' => $anio,
                    ':tipo' => $tipo_socio,
                    ':imp' => $precio
                ]);
            }

            // Actualizar tipo de socio general
            $updSoc = $pdo->prepare("UPDATE socios SET tipo_socio = :tipo WHERE id = :id");
            $updSoc->execute([':tipo' => $tipo_socio, ':id' => $socioId]);

            // Correo al socio
            $nombre = $socio['nombre'];
            $apellidos = $socio['apellidos'];
            $message = "<h3>Gracias por renovar tu cuota, " . htmlspecialchars($nombre) . "</h3>".
                "<p>Has elegido renovar este año como <strong>" . htmlspecialchars($tipo_socio) . "</strong> para el año " . $anio . ".</p>".
                "<h3>Para completar la renovación, realiza el ingreso en nuestra cuenta:</h3>".
                "<h4>ES27 2100 2310 8402 0042 5453 Caixabank</h4>".
                "<p>En los próximos días validaremos tu pago y actualizaremos tu estado en el sistema.</p>".
                "<p><strong>Teléfono de contacto:</strong> " . htmlspecialchars($telefono) . "<br>".
                "<strong>Correo electrónico:</strong> " . htmlspecialchars($email) . "</p>".
                "<p>Has leído y aceptado la política de protección de datos:<br>".
                "<a href='" . URL_PRIVACIDAD . "'>" . URL_PRIVACIDAD . "</a></p>".
                "<hr><p style='font-size:12px;color:#777'>Este mensaje se ha enviado desde el formulario de renovación de la Asociación Hippocampus.</p>";
            $headers = "From: " . MAIL_FROM . "\r\n" .
                       "Reply-To: " . MAIL_FROM . "\r\n" .
                       "MIME-Version: 1.0\r\n" .
                       "Content-Type: text/html; charset=UTF-8\r\n";
            @mail($email, "Renovación cuota " . $anio . " – Asociación Hippocampus", $message, $headers);

            // Correo a secretaría
            $msgAdm = "Se ha registrado una nueva renovación en Gestio Socios Hippocampus.\n\n".
                "Nombre: $nombre $apellidos\n".
                "Tipo socio año $anio: $tipo_socio\n".
                "Email: $email\n".
                "Teléfono: $telefono\n".
                "Comentario del socio: $comentario\n\n".
                "Accede al panel para revisarlo: " . APP_BASE_URL . "/login.php";
            $headersAdm = "From: " . MAIL_FROM . "\r\n" .
                          "Reply-To: " . MAIL_FROM . "\r\n" .
                          "Content-Type: text/plain; charset=UTF-8\r\n";
            @mail(MAIL_SECRETARIA, "Nueva renovación registrada – Gestio Socios Hippocampus", $msgAdm, $headersAdm);

            header("Location: gracias-renovacion.php");
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Renovación de socios – Asociación Hippocampus</title>
<link rel="stylesheet" href="assets/style.css">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
</head>
<body style="background:#e5e7eb; padding:16px;">
<div class="form-card">
    <h2 style="margin-bottom:8px;">Renovación de socios</h2>
    <p class="form-help" style="margin-bottom:12px;">
        Introduce el mismo correo y teléfono con el que te diste de alta y elige el tipo de socio con el que quieres renovar este año.
    </p>
    <?php if ($error): ?>
    <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>
    <form method="post">
        <div class="form-group">
            <label>Correo electrónico con el que te diste de alta *</label>
            <input type="email" name="email" required>
        </div>
        <div class="form-group">
            <label>Teléfono con el que te diste de alta *</label>
            <input type="tel" name="telefono" required>
        </div>
        <div class="form-group">
            <label>Tipo de socio para este año *</label>
            <select name="tipo_socio" required>
                <option value="">Selecciona...</option>
                <option value="individual">Socio individual – 20€</option>
                <option value="familiar">Socio familiar – 30€</option>
                <option value="protector">Socio protector – +50€</option>
            </select>
        </div>
        <div class="form-group">
            <label>¿Quieres hacer cambios en tus familiares? (opcional)</label>
            <textarea name="comentario" rows="3" placeholder="Indica aquí los familiares que quieres quitar o cambiar. La secretaría lo revisará."></textarea>
        </div>
        <div class="form-group">
            <label>
                <input type="checkbox" name="rgpd" value="1" required>
                He leído y acepto la <a href="<?php echo URL_PRIVACIDAD; ?>" target="_blank">Política de Privacidad</a>.
            </label>
        </div>
        <button class="btn btn-primary" type="submit">Solicitar renovación</button>
    </form>
</div>
</body>
</html>
