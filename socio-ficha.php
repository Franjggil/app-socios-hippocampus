<?php
require_once __DIR__ . '/auth.php';
requireLogin();

$pdo  = getDB();
$user = currentUser();

// =====================
// Helpers
// =====================
function safeRegistrarAuditoria($pdo, $user, $socioId, $accion, $detalle) {
    try {
        if (function_exists('registrarAuditoria')) {
            registrarAuditoria($pdo, $user, $socioId, $accion, $detalle);
        }
    } catch (Throwable $e) {
        // No rompemos la app si auditoría falla
    }
}

function calcularImporteDesdeTipo($tipoTexto) {
    $t = mb_strtolower(trim((string)$tipoTexto));

    // Si el texto contiene importes, intentamos extraerlos.
    // Ej: "Socio protector – 50€ o más anual"
    if (preg_match('/(\d+)\s*€/', $t, $m)) {
        return (float)$m[1];
    }

    // Fallbacks por palabras clave
    if (strpos($t, 'protector') !== false) return 50.0;
    if (strpos($t, 'familiar') !== false)  return 30.0;
    return 20.0; // individual por defecto
}

function updateCuotaPagada($pdo, $cuotaId) {
    // Intento con fecha_validacion; si la columna no existe, reintento sin ella
    try {
        $upd = $pdo->prepare("UPDATE cuotas SET estado = 'pagado', fecha_validacion = :f WHERE id = :cid");
        $upd->execute([':f' => date('Y-m-d'), ':cid' => $cuotaId]);
        return true;
    } catch (Throwable $e) {
        $upd = $pdo->prepare("UPDATE cuotas SET estado = 'pagado' WHERE id = :cid");
        $upd->execute([':cid' => $cuotaId]);
        return true;
    }
}

// =====================
// Cargar socio
// =====================
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$stmt = $pdo->prepare("SELECT * FROM socios WHERE id = :id");
$stmt->execute([':id' => $id]);
$socio = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$socio) {
    header("Location: socios.php");
    exit;
}

$mensaje = '';
$mensaje_error = '';

// =====================
// Acciones POST
// =====================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';

    if ($accion === 'marcar_pagado') {
        try {
            $anio = (int)date('Y');

            // 1) Buscar cuota del año
            $stmtC = $pdo->prepare("SELECT * FROM cuotas WHERE socio_id = :id AND anio = :a LIMIT 1");
            $stmtC->execute([':id' => $id, ':a' => $anio]);
            $cuota = $stmtC->fetch(PDO::FETCH_ASSOC);

            // 2) Si no existe, crearla
            if (!$cuota) {
                $tipoCuota = $socio['tipo_socio'] ?? 'Socio individual – 20€ anual';
                $importe   = calcularImporteDesdeTipo($tipoCuota);

                $ins = $pdo->prepare("
                    INSERT INTO cuotas (socio_id, anio, tipo_socio, importe, estado, fecha_validacion)
                    VALUES (:sid, :anio, :tipo, :imp, 'pendiente', NULL)
                ");

                // Si fecha_validacion no existe, reintentamos sin esa columna
                try {
                    $ins->execute([
                        ':sid'  => $id,
                        ':anio' => $anio,
                        ':tipo' => $tipoCuota,
                        ':imp'  => $importe
                    ]);
                } catch (Throwable $e) {
                    $ins2 = $pdo->prepare("
                        INSERT INTO cuotas (socio_id, anio, tipo_socio, importe, estado)
                        VALUES (:sid, :anio, :tipo, :imp, 'pendiente')
                    ");
                    $ins2->execute([
                        ':sid'  => $id,
                        ':anio' => $anio,
                        ':tipo' => $tipoCuota,
                        ':imp'  => $importe
                    ]);
                }

                // Recargar cuota creada
                $stmtC = $pdo->prepare("SELECT * FROM cuotas WHERE socio_id = :id AND anio = :a LIMIT 1");
                $stmtC->execute([':id' => $id, ':a' => $anio]);
                $cuota = $stmtC->fetch(PDO::FETCH_ASSOC);
            }

            // 3) Marcar cuota como pagada
            if ($cuota && isset($cuota['id'])) {
                updateCuotaPagada($pdo, $cuota['id']);

                safeRegistrarAuditoria(
                    $pdo,
                    $user,
                    $id,
                    'Marcar cuota pagada desde ficha',
                    "Cuota año {$anio} marcada como PAGADA (cuota ID {$cuota['id']}, importe " . ($cuota['importe'] ?? '') . " €)."
                );
            }

            // 4) Socio activo
            $pdo->prepare("UPDATE socios SET estado = 'activo' WHERE id = :id")->execute([':id' => $id]);

            safeRegistrarAuditoria(
                $pdo,
                $user,
                $id,
                'Cambiar estado socio',
                'Estado establecido a ACTIVO desde ficha del socio.'
            );

            $mensaje = "La cuota del año actual se ha marcado como pagada y el socio está ahora ACTIVO.";

        } catch (Throwable $e) {
            $mensaje_error = "Error interno al marcar como pagado. Revisa la base de datos (tabla cuotas) o auditoría.";
            // Para depurar puntualmente:
            // $mensaje_error .= " Detalle: " . $e->getMessage();
        }

    } elseif ($accion === 'marcar_inactivo') {
        try {
            $estadoAnterior = $socio['estado'] ?? '';
            $pdo->prepare("UPDATE socios SET estado = 'inactivo' WHERE id = :id")->execute([':id' => $id]);

            safeRegistrarAuditoria(
                $pdo,
                $user,
                $id,
                'Cambiar estado socio',
                "Estado cambiado de '{$estadoAnterior}' a 'inactivo' desde ficha del socio."
            );

            $mensaje = "El socio se ha marcado como INACTIVO. No se ha borrado su historial.";

        } catch (Throwable $e) {
            $mensaje_error = "Error interno al marcar como INACTIVO. Revisa la base de datos o auditoría.";
            // $mensaje_error .= " Detalle: " . $e->getMessage();
        }

    } elseif ($accion === 'editar_socio') {
        $nombre     = trim($_POST['nombre'] ?? '');
        $apellidos  = trim($_POST['apellidos'] ?? '');
        $email      = trim($_POST['email'] ?? '');
        $telefono   = trim($_POST['telefono'] ?? '');
        $tipo_socio = trim($_POST['tipo_socio'] ?? '');
        $nota       = trim($_POST['nota_interna'] ?? '');

        if ($nombre === '' || $apellidos === '' || $email === '' || $telefono === '' || $tipo_socio === '') {
            $mensaje_error = "Por favor, completa todos los campos obligatorios del socio.";
        } else {
            $antiguo = $socio;

            $upd = $pdo->prepare("
                UPDATE socios
                SET nombre = :n,
                    apellidos = :a,
                    email = :e,
                    telefono = :t,
                    tipo_socio = :tipo,
                    nota_interna = :nota
                WHERE id = :id
            ");
            $upd->execute([
                ':n'    => $nombre,
                ':a'    => $apellidos,
                ':e'    => $email,
                ':t'    => $telefono,
                ':tipo' => $tipo_socio,
                ':nota' => $nota,
                ':id'   => $id
            ]);

            $mensaje = "Datos del socio actualizados correctamente.";

            $detalle = "Datos del socio editados.\n";
            if (($antiguo['nombre'] ?? '') !== $nombre || ($antiguo['apellidos'] ?? '') !== $apellidos) {
                $detalle .= "Nombre: {$antiguo['nombre']} {$antiguo['apellidos']} → {$nombre} {$apellidos}\n";
            }
            if (($antiguo['email'] ?? '') !== $email) {
                $detalle .= "Email: {$antiguo['email']} → {$email}\n";
            }
            if (($antiguo['telefono'] ?? '') !== $telefono) {
                $detalle .= "Teléfono: {$antiguo['telefono']} → {$telefono}\n";
            }
            if (($antiguo['tipo_socio'] ?? '') !== $tipo_socio) {
                $detalle .= "Tipo socio: {$antiguo['tipo_socio']} → {$tipo_socio}\n";
            }

            safeRegistrarAuditoria($pdo, $user, $id, 'Editar datos del socio', trim($detalle));
        }

    } elseif ($accion === 'eliminar_socio') {
        try {
            $pdo->beginTransaction();

            // Auditoría antes (si falla, no bloquea)
            safeRegistrarAuditoria(
                $pdo,
                $user,
                $id,
                'Eliminar socio definitivamente',
                "Se ha eliminado al socio {$socio['nombre']} {$socio['apellidos']} (ID {$id}) y todo su historial."
            );

            // Familiares
            try { $pdo->prepare("DELETE FROM familiares WHERE socio_id = :id")->execute([':id' => $id]); } catch (Throwable $e) {}

            // Cuotas
            try { $pdo->prepare("DELETE FROM cuotas WHERE socio_id = :id")->execute([':id' => $id]); } catch (Throwable $e) {}

            // Auditoría / registros (por si existen)
            foreach (['auditoria', 'registro_cambios', 'historial_cambios'] as $tabla) {
                try { $pdo->prepare("DELETE FROM {$tabla} WHERE socio_id = :id")->execute([':id' => $id]); } catch (Throwable $e) {}
            }

            // Socio
            $pdo->prepare("DELETE FROM socios WHERE id = :id")->execute([':id' => $id]);

            $pdo->commit();

            header("Location: socios.php");
            exit;

        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $mensaje_error = "No se ha podido eliminar el socio. Puede haber datos relacionados o un problema en la base de datos.";
            // $mensaje_error .= " Detalle: " . $e->getMessage();
        }
    }

    // Recargar socio actualizado
    $stmt = $pdo->prepare("SELECT * FROM socios WHERE id = :id");
    $stmt->execute([':id' => $id]);
    $socio = $stmt->fetch(PDO::FETCH_ASSOC);
}

// =====================
// Cargar cuotas y familiares (tolerante)
// =====================
$cuotas = [];
try {
    $stmtCu = $pdo->prepare("SELECT * FROM cuotas WHERE socio_id = :id ORDER BY anio DESC");
    $stmtCu->execute([':id' => $id]);
    $cuotas = $stmtCu->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    $cuotas = [];
}

$familiares = [];
try {
    $stmtFam = $pdo->prepare("
        SELECT id, nombre, apellidos, telefono, whatsapp, parentesco
        FROM familiares
        WHERE socio_id = :id
        ORDER BY id
    ");
    $stmtFam->execute([':id' => $id]);
    $familiares = $stmtFam->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    $familiares = [];
}

include __DIR__ . '/includes/header.php';
?>
<h1 style="margin-bottom:12px;">Ficha de socio</h1>
<p style="margin-bottom:16px;"><?php echo htmlspecialchars(($socio['nombre'] ?? '') . ' ' . ($socio['apellidos'] ?? '')); ?></p>

<?php if ($mensaje): ?>
<div class="alert alert-success"><?php echo htmlspecialchars($mensaje); ?></div>
<?php endif; ?>
<?php if ($mensaje_error): ?>
<div class="alert alert-error"><?php echo htmlspecialchars($mensaje_error); ?></div>
<?php endif; ?>

<div class="cards-grid">
    <div class="card">
        <h3>Datos básicos</h3>
        <p><strong>Email:</strong> <?php echo htmlspecialchars($socio['email'] ?? ''); ?></p>
        <p><strong>Teléfono:</strong> <?php echo htmlspecialchars($socio['telefono'] ?? ''); ?></p>
        <p><strong>Tipo de socio:</strong> <?php echo htmlspecialchars($socio['tipo_socio'] ?? ''); ?></p>
        <p><strong>Estado:</strong>
        <?php if (($socio['estado'] ?? '') === 'activo'): ?>
            <span class="badge badge-activo">🟢 Activo</span>
        <?php elseif (($socio['estado'] ?? '') === 'inactivo'): ?>
            <span class="badge" style="background:#e5e7eb; color:#4b5563;">⚪ Inactivo</span>
        <?php else: ?>
            <span class="badge badge-pendiente">🔴 Pendiente</span>
        <?php endif; ?>
        </p>
        <p><strong>Fecha alta:</strong> <?php echo htmlspecialchars($socio['fecha_alta'] ?? ''); ?></p>
    </div>

    <div class="card">
        <h3>Acciones rápidas</h3>

        <form method="post" style="margin-bottom:8px;">
            <input type="hidden" name="accion" value="marcar_pagado">
            <button class="btn btn-success" type="submit">Marcar cuota actual como pagada</button>
        </form>

        <form method="post" style="margin-bottom:8px;">
            <input type="hidden" name="accion" value="marcar_inactivo">
            <button class="btn btn-secondary" type="submit">Marcar como INACTIVO</button>
        </form>

        <form method="post" onsubmit="return confirm('¿Seguro que quieres eliminar completamente este socio y todo su historial? Esta acción no se puede deshacer.');">
            <input type="hidden" name="accion" value="eliminar_socio">
            <button class="btn btn-danger" type="submit">Eliminar socio definitivamente</button>
        </form>

        <p class="form-help" style="margin-top:8px;">
            Utiliza estas acciones solo después de comprobar la situación real del socio
            (pagos en banco, bajas voluntarias, errores de alta, etc.).
        </p>
    </div>
</div>

<h3 style="margin-top:20px; margin-bottom:8px;">Editar datos del socio</h3>
<div class="form-card" style="margin:0; max-width:none;">
    <form method="post">
        <input type="hidden" name="accion" value="editar_socio">

        <div class="form-group">
            <label>Nombre *</label>
            <input type="text" name="nombre" value="<?php echo htmlspecialchars($socio['nombre'] ?? ''); ?>" required>
        </div>

        <div class="form-group">
            <label>Apellidos *</label>
            <input type="text" name="apellidos" value="<?php echo htmlspecialchars($socio['apellidos'] ?? ''); ?>" required>
        </div>

        <div class="form-group">
            <label>Correo electrónico *</label>
            <input type="email" name="email" value="<?php echo htmlspecialchars($socio['email'] ?? ''); ?>" required>
        </div>

        <div class="form-group">
            <label>Teléfono *</label>
            <input type="text" name="telefono" value="<?php echo htmlspecialchars($socio['telefono'] ?? ''); ?>" required>
        </div>

        <div class="form-group">
            <label>Tipo de socio *</label>
            <select name="tipo_socio" required>
                <option value="Socio individual – 20€ anual" <?php if(($socio['tipo_socio'] ?? '')==='Socio individual – 20€ anual') echo 'selected'; ?>>Socio individual – 20€ anual</option>
                <option value="Socio familiar – 30€ anual" <?php if(($socio['tipo_socio'] ?? '')==='Socio familiar – 30€ anual') echo 'selected'; ?>>Socio familiar – 30€ anual</option>
                <option value="Socio protector – 50€ o más anual" <?php if(($socio['tipo_socio'] ?? '')==='Socio protector – 50€ o más anual') echo 'selected'; ?>>Socio protector – 50€ o más anual</option>
            </select>
        </div>

        <div class="form-group">
            <label>Notas internas</label>
            <textarea name="nota_interna" rows="3"><?php echo htmlspecialchars($socio['nota_interna'] ?? ''); ?></textarea>
        </div>

        <button class="btn btn-primary" type="submit">Guardar cambios</button>
    </form>
</div>

<h3 style="margin-top:20px; margin-bottom:8px;">Familiares asociados</h3>

<?php if (empty($familiares)): ?>
    <p style="font-size:14px;color:#6b7280;">Este socio no tiene familiares registrados.</p>
<?php else: ?>
    <div class="table-wrapper" style="margin-bottom:20px;">
        <table>
            <thead>
                <tr>
                    <th>Nombre</th>
                    <th>Parentesco</th>
                    <th>Teléfono</th>
                    <th>Grupo WhatsApp</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($familiares as $f): ?>
                <tr>
                    <td><?php echo htmlspecialchars(trim(($f['nombre'] ?? '') . ' ' . ($f['apellidos'] ?? ''))); ?></td>
                    <td><?php echo htmlspecialchars($f['parentesco'] ?? ''); ?></td>
                    <td><?php echo htmlspecialchars($f['telefono'] ?? ''); ?></td>
                    <td>
                        <?php
                            $w = $f['whatsapp'] ?? '';
                            echo ((string)$w === '1' || $w === 'si' || $w === 'Sí' || $w === 'SI') ? 'Sí' : 'No';
                        ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<h3 style="margin-top:20px; margin-bottom:8px;">Historial de cuotas</h3>

<?php if (empty($cuotas)): ?>
    <p style="font-size:14px;color:#6b7280;">No hay cuotas registradas para este socio.</p>
<?php else: ?>
<div class="table-wrapper">
<table>
    <thead>
        <tr>
            <th>Año</th>
            <th>Tipo</th>
            <th>Importe</th>
            <th>Estado</th>
            <th>Fecha validación</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach($cuotas as $c): ?>
        <tr>
            <td><?php echo htmlspecialchars($c['anio'] ?? ''); ?></td>
            <td><?php echo htmlspecialchars($c['tipo_socio'] ?? ''); ?></td>
            <td><?php echo htmlspecialchars($c['importe'] ?? ''); ?> €</td>
            <td>
                <?php if (($c['estado'] ?? '') === 'pagado'): ?>
                    <span class="badge badge-activo">🟢 Pagado</span>
                <?php else: ?>
                    <span class="badge badge-pendiente">🔴 Pendiente</span>
                <?php endif; ?>
            </td>
            <td><?php echo htmlspecialchars($c['fecha_validacion'] ?? ''); ?></td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>
</div>
<?php endif; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>
