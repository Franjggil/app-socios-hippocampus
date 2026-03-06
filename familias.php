<?php
require_once __DIR__ . '/auth.php';
requireLogin();
$pdo  = getDB();
$user = currentUser();

include __DIR__ . '/includes/header.php';

// Obtenemos socios de tipo "familiar" correctamente
$sql = "
    SELECT 
        s.id           AS socio_id,
        s.nombre       AS socio_nombre,
        s.apellidos    AS socio_apellidos,
        s.email        AS socio_email,
        s.telefono     AS socio_telefono,
        s.tipo_socio   AS socio_tipo,
        s.estado       AS socio_estado,
        s.fecha_alta   AS socio_fecha_alta,
        f.id           AS fam_id,
        f.nombre       AS fam_nombre,
        f.apellidos    AS fam_apellidos,
        f.telefono     AS fam_telefono,
        f.whatsapp     AS fam_whatsapp
    FROM socios s
    LEFT JOIN familiares f ON f.socio_id = s.id
    WHERE s.tipo_socio LIKE '%familiar%'
    ORDER BY s.apellidos, s.nombre, f.id
";

$stmt = $pdo->query($sql);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Agrupamos por socio
$familias = [];
foreach ($rows as $r) {
    $sid = (int)$r['socio_id'];
    if (!isset($familias[$sid])) {
        $familias[$sid] = [
            'socio' => [
                'id'         => $sid,
                'nombre'     => $r['socio_nombre'],
                'apellidos'  => $r['socio_apellidos'],
                'email'      => $r['socio_email'],
                'telefono'   => $r['socio_telefono'],
                'tipo'       => $r['socio_tipo'],
                'estado'     => $r['socio_estado'],
                'fecha_alta' => $r['socio_fecha_alta'],
            ],
            'miembros' => []
        ];
    }

    if (!empty($r['fam_id'])) {
        $familias[$sid]['miembros'][] = [
            'id'        => (int)$r['fam_id'],
            'nombre'    => $r['fam_nombre'],
            'apellidos' => $r['fam_apellidos'],
            'telefono'  => $r['fam_telefono'],
            'whatsapp'  => $r['fam_whatsapp'],
        ];
    }
}
?>

<h1 style="margin-bottom:12px;">Familias</h1>
<p class="form-help" style="margin-bottom:16px;">
    En esta sección puedes consultar los socios familiares y las personas que tienen asociadas
    como miembros de la familia. La edición de datos se realiza desde las altas y renovaciones.
</p>

<div class="cards-grid">
    <div class="card">
        <h3>Listado de familias</h3>

        <?php if (empty($familias)): ?>
            <p>No hay socios familiares registrados todavía.</p>
        <?php else: ?>
            <?php foreach ($familias as $fam): 
                $s = $fam['socio'];
            ?>
            <div class="card" style="margin-bottom:12px; border:1px solid #e5e7eb;">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
                    <div>
                        <strong><?= htmlspecialchars($s['apellidos'] . ', ' . $s['nombre']) ?></strong><br>
                        <small>
                            Tipo: <?= htmlspecialchars($s['tipo']) ?> ·
                            Estado cuota: <?= htmlspecialchars($s['estado']) ?> ·
                            Alta: <?= htmlspecialchars($s['fecha_alta']) ?>
                        </small>
                    </div>
                    <div style="text-align:right; font-size:13px; color:#6b7280;">
                        <div><?= htmlspecialchars($s['email']) ?></div>
                        <div><?= htmlspecialchars($s['telefono']) ?></div>
                    </div>
                </div>

                <?php if (empty($fam['miembros'])): ?>
                    <p style="font-size:13px; color:#6b7280; margin:0;">
                        No hay familiares asociados registrados.
                    </p>
                <?php else: ?>
                    <div class="table-wrapper" style="margin-top:8px;">
                        <table>
                            <thead>
                                <tr>
                                    <th>Nombre</th>
                                    <th>Teléfono</th>
                                    <th>Grupo WhatsApp</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($fam['miembros'] as $m): ?>
                                <tr>
                                    <td><?= htmlspecialchars($m['nombre'] . ' ' . $m['apellidos']) ?></td>
                                    <td><?= htmlspecialchars($m['telefono']) ?></td>
                                    <td><?= ($m['whatsapp'] === 'si' ? 'Sí' : 'No') ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
