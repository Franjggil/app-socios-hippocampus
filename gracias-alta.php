<?php
// gracias-alta.php
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Gracias por tu solicitud de alta</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<style>
    :root{
        --bg-body:#e5edf7;
        --card-bg:#ffffff;
        --primary:#1d4ed8;
        --primary-soft:#eff6ff;
        --text-main:#111827;
        --text-muted:#6b7280;
    }
    *{box-sizing:border-box;}
    body{
        margin:0;
        font-family:system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;
        background:linear-gradient(180deg,#0f172a 0,#1e293b 40%,#e5edf7 100%);
        min-height:100vh;
        display:flex;
        align-items:center;
        justify-content:center;
        padding:32px 12px;
    }
    .card{
        width:100%;
        max-width:700px;
        background:var(--card-bg);
        border-radius:24px;
        padding:26px 24px 24px;
        box-shadow:0 25px 60px rgba(15,23,42,0.4);
    }
    h1{
        margin:0 0 10px;
        font-size:26px;
        color:var(--text-main);
    }
    p{
        margin:0 0 10px;
        font-size:15px;
        color:var(--text-main);
    }
    .muted{
        color:var(--text-muted);
        font-size:14px;
    }
    .iban-box{
        margin:16px 0;
        padding:14px 16px;
        border-radius:14px;
        background:var(--primary-soft);
        border:1px solid #bfdbfe;
    }
    .iban-box h2{
        margin:0 0 8px;
        font-size:18px;
        color:var(--primary);
    }
    .iban{
        font-weight:700;
        font-size:18px;
        letter-spacing:0.06em;
    }
    .btn-row{
        margin-top:20px;
        display:flex;
        flex-wrap:wrap;
        gap:10px;
    }
    .btn-primary,
    .btn-secondary{
        border:none;
        border-radius:999px;
        padding:10px 22px;
        font-size:15px;
        font-weight:600;
        cursor:pointer;
        text-decoration:none;
        display:inline-flex;
        align-items:center;
        justify-content:center;
    }
    .btn-primary{
        background:linear-gradient(135deg,#0ea5e9,#22c55e);
        color:#02131f;
    }
    .btn-secondary{
        background:#e5e7eb;
        color:#111827;
    }
    @media(max-width:600px){
        .card{border-radius:18px;padding:20px 16px;}
    }
</style>
</head>
<body>
<div class="card">
    <h1>¡Gracias por tu solicitud de alta!</h1>
    <p>
        Hemos recibido correctamente tu formulario de alta como socio/a de la
        <strong>Asociación Hippocampus</strong>.
    </p>

    <p>
        Para completar el proceso solo falta que realices el ingreso de la cuota anual
        en la siguiente cuenta bancaria:
    </p>

    <div class="iban-box">
        <h2>Cuenta para el ingreso de la cuota</h2>
        <p class="iban">ES27 2100 2310 8402 0042 5453</p>
        <p class="muted">
            Titular: Asociación Hippocampus – Entidad: CaixaBank.
        </p>
    </div>

    <p>
        Te acabamos de enviar un <strong>correo electrónico de confirmación</strong> con estos
        mismos datos de la cuenta y el resumen de tu solicitud, para que lo tengas guardado.
    </p>

    <p class="muted">
        Cuando Secretaría compruebe el pago en el banco, validará tu alta y recibirás
        un nuevo correo confirmando que ya eres socio/a activo/a.
    </p>

    <div class="btn-row">
        <a href="https://asociacionhippocampus.com/" class="btn-primary">
            Volver a la página principal
        </a>
        <a href="https://asociacionhippocampus.com/hazte-socio/" class="btn-secondary">
            Ver información sobre hacerse socio
        </a>
    </div>
</div>
</body>
</html>

