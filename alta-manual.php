<?php
require_once __DIR__ . '/auth.php';
requireLogin();
$pdo = getDB();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre     = trim($_POST['nombre'] ?? '');
    $apellidos  = trim($_POST['apellidos'] ?? '');
    $email      = trim($_POST['email'] ?? '');
    $telefono   = trim($_POST['telefono'] ?? '');
    $tipo_socio = trim($_POST['tipo_socio'] ?? '');
    $whatsapp   = trim($_POST['whatsapp'] ?? ''); // 'si', 'no' o vacío

    if ($nombre === '' || $apellidos === '' || $email === '' || $telefono === '' || $tipo_socio === '') {
        $error = "Por favor, completa todos los campos obligatorios.";
    } else {
        // Comprobar si ya existe socio con mismo email y teléfono
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM socios WHERE email = :e AND telefono = :t");
        $stmt->execute([':e' => $email, ':t' => $telefono]);
        if ($stmt->fetchColumn() > 0) {
            $error = "Ya existe un socio con ese correo y teléfono. Revisa antes de crear uno nuevo.";
        } else {
            // Calcular importe según tipo (usamos los textos largos del formulario público)
            $precio = 0;
            if ($tipo_socio === 'Socio individual – 20€ anual') {
                $precio = 20;
            } elseif ($tipo_socio === 'Socio familiar – 30€ anual') {
                $precio = 30;
            } elseif ($tipo_socio === 'Socio protector – 50€ o más anual') {
                $precio = 50;
            }

            try {
                $pdo->beginTransaction();

                // Insertar socio principal (ahora con whatsapp)
                $stmtIns = $pdo->prepare("
                    INSERT INTO socios
                    (nombre, apellidos, email, telefono, whatsapp, tipo_socio, fecha_alta, estado, rgpd_aceptado, nota_interna)
                    VALUES
                    (:n,:a,:e,:t,:w,:tipo,:f,'pendiente',1,:nota)
                ");
                $stmtIns->execute([
                    ':n'    => $nombre,
                    ':a'    => $apellidos,
                    ':e'    => $email,
                    ':t'    => $telefono,
                    ':w'    => $whatsapp, // 'si' / 'no' / ''
                    ':tipo' => $tipo_socio,
                    ':f'    => date('Y-m-d'),
                    ':nota' => 'Alta manual desde el panel (' . date('Y-m-d H:i') . ').'
                ]);
                $socioId = $pdo->lastInsertId();

                // Familiares (hasta 4), ahora con parentesco
                for ($i = 1; $i <= 4; $i++) {
                    $fn = trim($_POST["fam_nombre_$i"] ?? '');
                    $fa = trim($_POST["fam_apellidos_$i"] ?? '');
                    $ft = trim($_POST["fam_telefono_$i"] ?? '');
                    $fp = trim($_POST["fam_parentesco_$i"] ?? '');
                    $fw = isset($_POST["fam_whatsapp_$i"]) ? 1 : 0; // 1 = sí, 0 = no

                    if ($fn !== '' || $fa !== '' || $ft !== '') {
                        $stf = $pdo->prepare("
                            INSERT INTO familiares (socio_id, nombre, apellidos, telefono, whatsapp, parentesco)
                            VALUES (:sid,:n,:a,:t,:w,:p)
                        ");
                        $stf->execute([
                            ':sid' => $socioId,
                            ':n'   => $fn,
                            ':a'   => $fa,
                            ':t'   => $ft,
                            ':w'   => $fw,
                            ':p'   => $fp
                        ]);
                    }
                }

                // Cuota del año actual
                $anio = (int)date('Y');
                $stmtC = $pdo->prepare("
                    INSERT INTO cuotas (socio_id, anio, tipo_socio, importe, estado)
                    VALUES (:id,:anio,:tipo,:imp,'pendiente')
                ");
                $stmtC->execute([
                    ':id'   => $socioId,
                    ':anio' => $anio,
                    ':tipo' => $tipo_socio,
                    ':imp'  => $precio
                ]);

                $pdo->commit();

                header("Location: socio-ficha.php?id=" . $socioId);
                exit;

            } catch (Exception $e) {
                $pdo->rollBack();
                $error = "Se ha producido un error al guardar el socio. Inténtalo de nuevo.";
            }
        }
    }
}

include __DIR__ . '/includes/header.php';
?>
<h1 style="margin-bottom:12px;">Alta manual de socio</h1>
<p class="form-help" style="margin-bottom:16px;">
    Utiliza este formulario para dar de alta manualmente a un socio desde el panel, por ejemplo
    si se ha inscrito en papel o por otro canal. Los datos se guardarán igual que si el socio se
    hubiera dado de alta desde la web pública.
</p>

<?php if ($error): ?>
<div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
<?php endif; ?>

<div class="form-card" style="max-width:780px;">
    <form method="post">
        <h3 style="margin-bottom:8px;">Datos del socio</h3>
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
            <input type="text" name="telefono" required>
        </div>
        <div class="form-group">
            <label>¿Quiere estar en el grupo de WhatsApp?</label>
            <select name="whatsapp">
                <option value="">Sin especificar</option>
                <option value="si">Sí</option>
                <option value="no">No</option>
            </select>
        </div>
        <div class="form-group">
            <label>Tipo de socio *</label>
            <select name="tipo_socio" required>
                <option value="">Selecciona...</option>
                <option value="Socio individual – 20€ anual">Socio individual – 20€ anual</option>
                <option value="Socio familiar – 30€ anual">Socio familiar – 30€ anual</option>
                <option value="Socio protector – 50€ o más anual">Socio protector – 50€ o más anual</option>
            </select>
        </div>

        <h3 style="margin:16px 0 8px;">Familiares (solo si es socio familiar)</h3>
        <p class="form-help">
            Puedes añadir hasta 4 familiares de primer grado (hasta 2º grado de consanguinidad). Deja en blanco los que no uses.
        </p>

        <?php for ($i=1; $i<=4; $i++): ?>
        <div class="form-group" style="border:1px dashed #d1d5db; padding:8px; border-radius:8px; margin-bottom:8px;">
            <label>Familiar <?php echo $i; ?> – Nombre</label>
            <input type="text" name="fam_nombre_<?php echo $i; ?>">
            <label>Apellidos</label>
            <input type="text" name="fam_apellidos_<?php echo $i; ?>">
            <label>Teléfono</label>
            <input type="text" name="fam_telefono_<?php echo $i; ?>">

            <label>Parentesco</label>
            <select name="fam_parentesco_<?php echo $i; ?>">
                <option value="">Selecciona...</option>
                <option value="hijo/a">Hijo/a</option>
                <option value="pareja">Pareja</option>
                <option value="padre/madre">Padre / madre</option>
                <option value="abuelo/a">Abuelo/a</option>
                <option value="nieto/a">Nieto/a</option>
                <option value="hermano/a">Hermano/a</option>
                <option value="otro">Otro (hasta 2º grado)</option>
            </select>

            <label style="margin-top:6px;">
                <input type="checkbox" name="fam_whatsapp_<?php echo $i; ?>">
                Incluir en grupo de WhatsApp
            </label>
        </div>
        <?php endfor; ?>

        <button class="btn btn-primary" type="submit">Crear socio manualmente</button>
    </form>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
