<?php
require_once __DIR__ . '/db.php';

$pdo = getDB();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $nombre     = trim($_POST['nombre'] ?? '');
    $apellidos  = trim($_POST['apellidos'] ?? '');
    $email      = trim($_POST['email'] ?? '');
    $telefono   = trim($_POST['telefono'] ?? '');
    $whatsapp   = $_POST['whatsapp_socio'] ?? 'no';
    $tipo       = $_POST['tipo_socio'] ?? '';
    $privacidad = isset($_POST['privacidad']) ? 1 : 0;

    if ($nombre === '' || $apellidos === '' || $email === '' || $telefono === '' || $tipo === '') {
        $error = 'Por favor, completa todos los campos obligatorios.';
    } elseif (!$privacidad) {
        $error = 'Debes aceptar la política de privacidad.';
    } else {
        try {
            $pdo->beginTransaction();

            // Insertar socio principal
            $stmt = $pdo->prepare("
                INSERT INTO socios
                (nombre, apellidos, email, telefono, tipo_socio, fecha_alta, estado, rgpd_aceptado, nota_interna)
                VALUES
                (:nombre, :apellidos, :email, :telefono, :tipo_socio, :fecha_alta, :estado, :rgpd_aceptado, :nota_interna)
            ");

            $stmt->execute([
                ':nombre'        => $nombre,
                ':apellidos'     => $apellidos,
                ':email'         => $email,
                ':telefono'      => $telefono,
                ':tipo_socio'    => $tipo,
                ':fecha_alta'    => date('Y-m-d'),
                ':estado'        => 'pendiente',
                ':rgpd_aceptado' => $privacidad,
                ':nota_interna'  => 'Alta vía formulario web pública - ' . date('Y-m-d'),
            ]);

            $socioId = (int)$pdo->lastInsertId();

            // =======================
            // ====== FAMILIARES ======
            // =======================
            // OJO: aquí comparamos EXACTO con el value del select
            if ($tipo === 'Socio familiar – 30€ anual') {

                if (($_POST['tiene_familiares'] ?? 'no') === 'si') {

                    $famNombre    = $_POST['fam_nombre']    ?? [];
                    $famApellidos = $_POST['fam_apellidos'] ?? [];
                    $famTelefono  = $_POST['fam_telefono']  ?? [];

                    // WhatsApp viene como fam_whatsapp[0..3] (o similar).
                    // Lo normalizamos a array plano por orden.
                    $famWhatsRaw = $_POST['fam_whatsapp'] ?? [];
                    $famWhats = array_values($famWhatsRaw);

                    $stmtFam = $pdo->prepare("
                        INSERT INTO familiares (socio_id, nombre, apellidos, telefono, whatsapp)
                        VALUES (:sid, :nom, :ape, :tel, :ws)
                    ");

                    $max = max(count($famNombre), count($famApellidos), count($famTelefono), count($famWhats));
                    for ($i = 0; $i < $max; $i++) {

                        $fn = trim($famNombre[$i] ?? '');
                        $fa = trim($famApellidos[$i] ?? '');
                        $ft = trim($famTelefono[$i] ?? '');
                        $fw = $famWhats[$i] ?? 'no';

                        // Si está todo vacío, no insertamos
                        if ($fn === '' && $fa === '' && $ft === '') continue;

                        $stmtFam->execute([
                            ':sid' => $socioId,
                            ':nom' => $fn,
                            ':ape' => $fa,
                            ':tel' => $ft,
                            ':ws'  => $fw
                        ]);
                    }
                }
            }

            $pdo->commit();

            // ===========================================
            // = AVISO INTERNO: SOCIOS PENDIENTES VALIDAR =
            // ===========================================
            $avisosDestinatarios = [
                "info@geasistemas.com",
            ];

            $pendientes = null;
            try {
                $stmtPend = $pdo->query("SELECT COUNT(*) FROM socios WHERE estado = 'pendiente'");
                $pendientes = (int)$stmtPend->fetchColumn();
            } catch (Throwable $e) {
                $pendientes = null;
            }

            $avisoAsunto = "Hippocampus: hay socios pendientes de validar";

            $avisoMensaje  = "<h3>Socio pendiente de validación</h3>";
            $avisoMensaje .= "<p>Se ha recibido una nueva solicitud de alta y queda <strong>PENDIENTE</strong>.</p>";
            if ($pendientes !== null) {
                $avisoMensaje .= "<p><strong>Total pendientes ahora:</strong> {$pendientes}</p>";
            }
            $avisoMensaje .= "<p><strong>Datos recibidos:</strong><br>";
            $avisoMensaje .= "Nombre: <strong>" . htmlspecialchars($nombre . ' ' . $apellidos) . "</strong><br>";
            $avisoMensaje .= "Tipo de socio: <strong>" . htmlspecialchars($tipo) . "</strong><br>";
            $avisoMensaje .= "Email: " . htmlspecialchars($email) . "<br>";
            $avisoMensaje .= "Teléfono: " . htmlspecialchars($telefono) . "<br>";
            $avisoMensaje .= "Fecha/hora: " . date('Y-m-d H:i') . "<br>";
            $avisoMensaje .= "</p>";
            $avisoMensaje .= "<p>Entra en el panel para validarlo (marcar cuota pagada / activar).</p>";

            $avisoCabeceras  = "MIME-Version: 1.0\r\n";
            $avisoCabeceras .= "Content-type: text/html; charset=UTF-8\r\n";
            $avisoCabeceras .= "From: Notificaciones Hippocampus <no-reply@asociacionhippocampus.com>\r\n";

            foreach ($avisosDestinatarios as $dest) {
                @mail($dest, $avisoAsunto, $avisoMensaje, $avisoCabeceras);
            }

            // =======================
            // === EMAIL AL SOCIO ====
            // =======================
            $mensaje  = "<h3>Gracias por elegirnos $nombre</h3>";
            $mensaje .= "<h3>Pero aún te queda un paso para ser socio de Hippocampus</h3>";
            $mensaje .= "$nombre $apellidos has elegido ser <strong>$tipo</strong><br><br>";
            $mensaje .= "<h3>Ahora tan solo te queda realizar el ingreso en nuestra cuenta</h3>";
            $mensaje .= "<h4>ES27 2100 2310 8402 0042 5453 – Caixabank</h4>";
            $mensaje .= "Nos pondremos en contacto contigo lo antes posible.<br><br>";
            $mensaje .= "Teléfono: $telefono<br>";
            $mensaje .= "Correo: $email<br><br>";
            $mensaje .= "$nombre ha leído y aceptado la política de protección de datos.<br><br>";
            $mensaje .= "Un saludo $nombre.<br><br>";
            $mensaje .= "--<br>Este mensaje se ha enviado desde el formulario web de la Asociación Hippocampus.";

            $cabeceras  = "MIME-Version: 1.0\r\n";
            $cabeceras .= "Content-type: text/html; charset=UTF-8\r\n";
            $cabeceras .= "From: Asociación Hippocampus <no-reply@asociacionhippocampus.com>\r\n";

            @mail($email, "Confirmación de alta como socio", $mensaje, $cabeceras);

            header("Location: gracias-alta.php");
            exit;

        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $error = "Error técnico al guardar: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Formulario de alta de nuevos socios</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<style>
    body{
        margin:0;
        font-family:system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;
        background:linear-gradient(180deg,#0f172a,#1e293b 40%,#e5edf7);
        padding:32px 12px;
        display:flex;
        justify-content:center;
        min-height:100vh;
    }
    .form-wrapper{
        width:100%;
        max-width:900px;
        background:#fff;
        border-radius:24px;
        padding:26px;
        box-shadow:0 25px 60px rgba(15,23,42,.4);
    }
    h1{margin:0 0 14px;font-size:26px;}
    .grid-2{display:grid;grid-template-columns:1fr 1fr;gap:14px 20px;}
    .form-group{margin-bottom:14px;}
    label{display:block;margin-bottom:6px;}
    input,select{
        width:100%;
        border-radius:12px;
        border:1px solid #cfcfcf;
        padding:10px 12px;
        font-size:16px; /* iOS: evita zoom raro */
        background:#fff;
    }

    /* Radios bien en móvil: alineación + click cómodo */
    .radio-row{
        display:flex;
        flex-wrap:wrap;
        gap:14px 18px;
        align-items:center;
    }
    .radio-row label{
        display:inline-flex;
        align-items:center;
        gap:10px;
        margin:0;
        cursor:pointer;
        font-size:16px;
        line-height:1.2;
    }
    .radio-row input[type="radio"]{
        width:22px;
        height:22px;
        margin:0;
        flex:0 0 auto;
    }

    .familia-card{
        border:1px solid #ddd;
        border-radius:14px;
        padding:14px;
        margin-bottom:10px;
        background:#f3f8ff;
    }

    .btn-primary{
        background:linear-gradient(135deg,#0ea5e9,#22c55e);
        color:#000;
        border:none;
        padding:12px 24px;
        border-radius:999px;
        font-weight:600;
        font-size:16px;
        cursor:pointer;
        min-width:160px;
    }
    .btn-secondary{
        background:#eee;
        border:none;
        padding:12px 24px;
        border-radius:999px;
        font-weight:600;
        font-size:16px;
        cursor:pointer;
        min-width:160px;
    }

    .alert-error{
        background:#fee2e2;
        border:1px solid #fecaca;
        color:#991b1b;
        padding:10px;
        border-radius:12px;
        margin-bottom:12px;
    }

    @media (max-width: 768px){
        .grid-2{grid-template-columns:1fr;}
        .form-wrapper{border-radius:22px;padding:18px;}
        h1{font-size:24px;}
        .btn-primary,.btn-secondary{width:100%;min-width:auto;}
    }
</style>
</head>
<body>
<div class="form-wrapper">

    <h1>Formulario de alta de nuevos socios</h1>

    <?php if ($error): ?>
        <div class="alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="post" novalidate>

        <div class="grid-2">
            <div class="form-group">
                <label>Nombre *</label>
                <input type="text" name="nombre" required>
            </div>

            <div class="form-group">
                <label>Apellidos *</label>
                <input type="text" name="apellidos" required>
            </div>

            <div class="form-group">
                <label>Correo electrónico *</label>
                <input type="email" name="email" required>
            </div>

            <div class="form-group">
                <label>Teléfono *</label>
                <input type="tel" name="telefono" required>
            </div>
        </div>

        <div class="form-group">
            <label>¿Grupo de WhatsApp?</label>
            <div class="radio-row">
                <label><input type="radio" name="whatsapp_socio" value="si"> Sí</label>
                <label><input type="radio" name="whatsapp_socio" value="no" checked> No</label>
            </div>
        </div>

        <div class="form-group">
            <label>Tipo de socio *</label>
            <select name="tipo_socio" id="tipo_socio" required>
                <option value="">Selecciona...</option>
                <option value="Socio individual – 20€ anual">Socio individual – 20€ anual</option>
                <option value="Socio familiar – 30€ anual">Socio familiar – 30€ anual</option>
                <option value="Socio protector – 50€ o más anual">Socio protector – 50€ o más anual</option>
            </select>
        </div>

        <!-- ================== FAMILIARES =================== -->
        <div id="bloque-familias" style="display:none;">
            <h3>Familiares</h3>

            <div class="form-group">
                <label>¿Quieres añadir familiares?</label>
                <div class="radio-row">
                    <label><input type="radio" name="tiene_familiares" value="no" checked> No</label>
                    <label><input type="radio" name="tiene_familiares" value="si"> Sí</label>
                </div>
            </div>

            <?php for ($i=1;$i<=4;$i++): ?>
            <div class="familia-card" id="fam<?= $i ?>" style="display:none;">
                <strong>Familiar <?= $i ?></strong>

                <div class="grid-2" style="margin-top:10px;">
                    <div class="form-group">
                        <label>Nombre</label>
                        <input type="text" name="fam_nombre[]">
                    </div>

                    <div class="form-group">
                        <label>Apellidos</label>
                        <input type="text" name="fam_apellidos[]">
                    </div>

                    <div class="form-group">
                        <label>Teléfono</label>
                        <input type="tel" name="fam_telefono[]">
                    </div>

                    <div class="form-group">
                        <label>WhatsApp</label>
                        <div class="radio-row">
                            <!-- IMPORTANTE: index 0..3 en backend, aquí usaremos 0..3 -->
                            <?php $idx = $i-1; ?>
                            <label><input type="radio" name="fam_whatsapp[<?= $idx ?>]" value="si"> Sí</label>
                            <label><input type="radio" name="fam_whatsapp[<?= $idx ?>]" value="no" checked> No</label>
                        </div>
                    </div>
                </div>

                <?php if ($i < 4): ?>
                <div class="form-group">
                    <label>¿Añadir otro?</label>
                    <div class="radio-row">
                        <label><input type="radio" name="add_fam<?= $i+1 ?>" value="no" checked> No</label>
                        <label><input type="radio" name="add_fam<?= $i+1 ?>" value="si"> Sí</label>
                    </div>
                </div>
                <?php endif; ?>
            </div>
            <?php endfor; ?>

        </div>

        <!-- PRIVACIDAD -->
        <div class="form-group" style="margin-top:18px;">
            <label style="display:flex;align-items:center;gap:10px;font-size:16px;cursor:pointer;">
                <input type="checkbox" name="privacidad" required style="width:20px;height:20px;cursor:pointer;">
                <span>
                    Acepto la
                    <a href="https://asociacionhippocampus.com/politica-de-privacidad/" target="_blank" style="color:#1d4ed8;text-decoration:none;font-weight:600;">
                        Política de Privacidad
                    </a>
                </span>
            </label>
        </div>

        <div style="display:flex;gap:10px;margin-top:20px;flex-wrap:wrap;">
            <button type="button" class="btn-secondary" onclick="window.location.href='https://asociacionhippocampus.com/hazte-socio/';">Volver atrás</button>
            <button type="submit" class="btn-primary">Enviar solicitud</button>
        </div>

    </form>
</div>

<script>
(function(){
    const tipoSelect = document.getElementById('tipo_socio');
    const famBlock   = document.getElementById('bloque-familias');
    const famCards   = [1,2,3,4].map(i => document.getElementById('fam'+i));

    function ocultarTodoFamilia(){
        famCards.forEach(c => { if (c) c.style.display = 'none'; });
        const rNo = document.querySelector('input[name="tiene_familiares"][value="no"]');
        if (rNo) rNo.checked = true;

        // resetea radios "añadir otro"
        [2,3,4].forEach(n => {
            const r = document.querySelector('input[name="add_fam'+n+'"][value="no"]');
            if (r) r.checked = true;
        });
    }

    function actualizarBloqueFamilias(){
        // Comparación exacta con el value del option
        if (tipoSelect.value === 'Socio familiar – 30€ anual') {
            famBlock.style.display = 'block';
        } else {
            famBlock.style.display = 'none';
            ocultarTodoFamilia();
        }
    }

    tipoSelect.addEventListener('change', actualizarBloqueFamilias);
    actualizarBloqueFamilias();

    // Mostrar/ocultar Familiar 1
    document.querySelectorAll('input[name="tiene_familiares"]').forEach(r => {
        r.addEventListener('change', () => {
            const val = document.querySelector('input[name="tiene_familiares"]:checked')?.value || 'no';
            if (val === 'si') {
                if (famCards[0]) famCards[0].style.display = 'block';
            } else {
                ocultarTodoFamilia();
            }
        });
    });

    function activarCadena(n){
        const name = 'add_fam'+n; // n=2 -> controla fam2, etc
        document.querySelectorAll(`input[name="${name}"]`).forEach(r => {
            r.addEventListener('change', () => {
                const val = document.querySelector(`input[name="${name}"]:checked`)?.value || 'no';
                if (val === 'si') {
                    if (famCards[n-1]) famCards[n-1].style.display = 'block';
                } else {
                    for (let i = n-1; i < famCards.length; i++){
                        if (famCards[i]) famCards[i].style.display = 'none';
                    }
                    // además, resetea los siguientes "añadir otro" a NO
                    for (let k = n+1; k <= 4; k++){
                        const rNo = document.querySelector(`input[name="add_fam${k}"][value="no"]`);
                        if (rNo) rNo.checked = true;
                    }
                }
            });
        });
    }

    activarCadena(2);
    activarCadena(3);
    activarCadena(4);
})();
</script>

</body>
</html>
