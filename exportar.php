<?php
require_once __DIR__ . '/auth.php';
requireLogin();
$pdo  = getDB();
$user = currentUser();

/**
 * Comprueba si una columna existe en una tabla (SQLite)
 */
function columnaExiste(PDO $pdo, string $tabla, string $columna): bool
{
    $stmt = $pdo->query("PRAGMA table_info($tabla)");
    $cols = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($cols as $c) {
        if (isset($c['name']) && $c['name'] === $columna) {
            return true;
        }
    }
    return false;
}

// --------------------------------------------------------
// Exportar SOLO SOCIOS (tabla socios tal cual)
// --------------------------------------------------------
function exportSoloSociosCSV(PDO $pdo)
{
    $stmt = $pdo->query("SELECT * FROM socios ORDER BY id ASC");
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $fecha    = date('Ymd_His');
    $filename = "socios_" . $fecha . ".csv";

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');

    $out = fopen('php://output', 'w');

    if (!empty($rows)) {
        fputcsv($out, array_keys($rows[0]), ';');
        foreach ($rows as $r) {
            fputcsv($out, $r, ';');
        }
    } else {
        fputcsv($out, ['Mensaje'], ';');
        fputcsv($out, ['No hay socios para exportar'], ';');
    }

    fclose($out);
    exit;
}

// --------------------------------------------------------
// Exportar SOCIOS + FAMILIARES (con parentesco)
// --------------------------------------------------------
function exportSociosYFamiliaresCSV(PDO $pdo)
{
    // Vemos si existe la columna whatsapp en socios
    $tieneWhatsapp = columnaExiste($pdo, 'socios', 'whatsapp');

    if ($tieneWhatsapp) {
        $sql = "
            SELECT
                s.id            AS socio_id,
                s.nombre        AS socio_nombre,
                s.apellidos     AS socio_apellidos,
                s.email         AS socio_email,
                s.telefono      AS socio_telefono,
                s.whatsapp      AS socio_whatsapp,
                s.tipo_socio    AS socio_tipo,
                s.fecha_alta    AS socio_fecha_alta,
                s.estado        AS socio_estado,
                s.rgpd_aceptado AS socio_rgpd_aceptado,
                s.nota_interna  AS socio_nota_interna,

                f.id            AS familiar_id,
                f.nombre        AS familiar_nombre,
                f.apellidos     AS familiar_apellidos,
                f.telefono      AS familiar_telefono,
                f.parentesco    AS familiar_parentesco,
                f.whatsapp      AS familiar_whatsapp_raw
            FROM socios s
            LEFT JOIN familiares f ON f.socio_id = s.id
            ORDER BY s.id ASC, f.id ASC
        ";
    } else {
        // Si no existe la columna, devolvemos cadena vacía como socio_whatsapp
        $sql = "
            SELECT
                s.id            AS socio_id,
                s.nombre        AS socio_nombre,
                s.apellidos     AS socio_apellidos,
                s.email         AS socio_email,
                s.telefono      AS socio_telefono,
                ''              AS socio_whatsapp,
                s.tipo_socio    AS socio_tipo,
                s.fecha_alta    AS socio_fecha_alta,
                s.estado        AS socio_estado,
                s.rgpd_aceptado AS socio_rgpd_aceptado,
                s.nota_interna  AS socio_nota_interna,

                f.id            AS familiar_id,
                f.nombre        AS familiar_nombre,
                f.apellidos     AS familiar_apellidos,
                f.telefono      AS familiar_telefono,
                f.parentesco    AS familiar_parentesco,
                f.whatsapp      AS familiar_whatsapp_raw
            FROM socios s
            LEFT JOIN familiares f ON f.socio_id = s.id
            ORDER BY s.id ASC, f.id ASC
        ";
    }

    $stmt = $pdo->query($sql);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $fecha    = date('Ymd_His');
    $filename = "socios_y_familiares_" . $fecha . ".csv";

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');

    $out = fopen('php://output', 'w');

    // Cabecera fija
    $header = [
        'socio_id',
        'socio_nombre',
        'socio_apellidos',
        'socio_email',
        'socio_telefono',
        'socio_whatsapp',
        'socio_tipo',
        'socio_fecha_alta',
        'socio_estado',
        'socio_rgpd_aceptado',
        'socio_nota_interna',
        'familiar_id',
        'familiar_nombre',
        'familiar_apellidos',
        'familiar_telefono',
        'familiar_parentesco',
        'familiar_whatsapp'
    ];
    fputcsv($out, $header, ';');

    if (!empty($rows)) {
        foreach ($rows as $r) {
            // Normalizamos el whatsapp del familiar a 'si' / 'no' / vacío
            $fw = $r['familiar_whatsapp_raw'];
            if ($fw === 1 || $fw === '1' || $fw === 'si' || $fw === 'Sí' || $fw === 'SI') {
                $whatsFam = 'si';
            } elseif ($fw === 0 || $fw === '0' || $fw === 'no' || $fw === 'No' || $fw === 'NO') {
                $whatsFam = 'no';
            } else {
                $whatsFam = $fw;
            }

            $line = [
                $r['socio_id'],
                $r['socio_nombre'],
                $r['socio_apellidos'],
                $r['socio_email'],
                $r['socio_telefono'],
                $r['socio_whatsapp'],
                $r['socio_tipo'],
                $r['socio_fecha_alta'],
                $r['socio_estado'],
                $r['socio_rgpd_aceptado'],
                $r['socio_nota_interna'],
                $r['familiar_id'],
                $r['familiar_nombre'],
                $r['familiar_apellidos'],
                $r['familiar_telefono'],
                $r['familiar_parentesco'],
                $whatsFam
            ];

            fputcsv($out, $line, ';');
        }
    }

    fclose($out);
    exit;
}

// --------------------------------------------------------
// Exportar CUOTAS
// --------------------------------------------------------
function exportCuotasCSV(PDO $pdo)
{
    $stmt = $pdo->query("SELECT * FROM cuotas ORDER BY anio DESC, socio_id ASC");
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $fecha    = date('Ymd_His');
    $filename = "cuotas_" . $fecha . ".csv";

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');

    $out = fopen('php://output', 'w');

    if (!empty($rows)) {
        fputcsv($out, array_keys($rows[0]), ';');
        foreach ($rows as $r) {
            fputcsv($out, $r, ';');
        }
    } else {
        fputcsv($out, ['Mensaje'], ';');
        fputcsv($out, ['No hay cuotas para exportar'], ';');
    }

    fclose($out);
    exit;
}

// --------------------------------------------------------
// Control de descarga
// --------------------------------------------------------
if (isset($_GET['download'])) {
    $tipo = $_GET['download'];

    if ($tipo === 'socios') {
        exportSoloSociosCSV($pdo);
    } elseif ($tipo === 'socios_familiares') {
        exportSociosYFamiliaresCSV($pdo);
    } elseif ($tipo === 'cuotas') {
        exportCuotasCSV($pdo);
    } else {
        http_response_code(400);
        echo "Tipo de exportación no válido.";
        exit;
    }
}

include __DIR__ . '/includes/header.php';
?>

<h1 style="margin-bottom:12px;">Exportar datos</h1>
<p class="form-help" style="margin-bottom:16px;">
    Desde aquí puedes descargar los datos en formato CSV para abrirlos en Excel, LibreOffice u otras
    hojas de cálculo.
</p>

<div class="cards-grid">
    <div class="card">
        <h3>Exportar solo socios</h3>
        <p class="form-help">
            Descarga un listado completo con todos los campos de la tabla <code>socios</code>.
        </p>
        <a href="exportar.php?download=socios" class="btn btn-primary">
            Descargar solo socios (CSV)
        </a>
    </div>

    <div class="card">
        <h3>Exportar socios + familiares</h3>
        <p class="form-help">
            Descarga un listado donde cada fila incluye un socio y, si tiene, un familiar asociado
            (con parentesco y WhatsApp).
        </p>
        <a href="exportar.php?download=socios_familiares" class="btn btn-secondary">
            Descargar socios y familiares (CSV)
        </a>
    </div>

    <div class="card">
        <h3>Exportar cuotas</h3>
        <p class="form-help">
            Descarga un listado completo con todos los registros de la tabla <code>cuotas</code>
            (cuotas por socio y año).
        </p>
        <a href="exportar.php?download=cuotas" class="btn btn-secondary">
            Descargar cuotas (CSV)
        </a>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
