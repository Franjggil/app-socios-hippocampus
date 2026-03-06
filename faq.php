<?php
require_once __DIR__ . '/auth.php';
requireLogin();
include __DIR__ . '/includes/header.php';
?>
<h1 style="margin-bottom:16px;">Ayuda / FAQ</h1>

<div class="faq-section">
    <h2 style="margin-bottom:12px;">Preguntas frecuentes sobre Gestión de Socios Hippocampus</h2>
    <p class="form-help" style="margin-bottom:20px;">
        En esta página encontrarás respuestas rápidas sobre cómo funciona la aplicación:
        altas, renovaciones, cuotas, estados de socios y exportaciones.
    </p>

    <div class="faq-item">
        <h3>¿Dónde accedo al panel de gestión?</h3>
        <p>
            Siempre desde
            <code><?php echo APP_BASE_URL; ?>/login.php</code>.
            Solo el personal autorizado con usuario y contraseña puede entrar.
        </p>
    </div>

    <div class="faq-item">
        <h3>¿Qué es la verificación en dos pasos (2FA)?</h3>
        <p>
            Cada vez que accedes al panel, introduces usuario y contraseña y, a continuación,
            recibes un código de 6 dígitos en tu correo electrónico. Solo si introduces ese
            código correctamente podrás acceder.
        </p>
        <p>
            Es una capa extra de seguridad para proteger los datos personales de los socios.
        </p>
    </div>

    <div class="faq-item">
        <h3>¿Qué sucede cuando un socio envía el formulario de alta o de renovación?</h3>
        <p>
            La aplicación registra los datos del socio, crea la
            <strong>cuota del año correspondiente en estado pendiente</strong>
            y envía un correo al socio con:
        </p>
        <ul style="margin-left:18px; font-size:14px;">
            <li>Confirmación de la solicitud de alta / renovación.</li>
            <li>Los datos bancarios para hacer el ingreso de la cuota.</li>
        </ul>
        <p>
            La secretaría verá ese socio y su cuota pendiente en las secciones
            <strong>Socios</strong> y <strong>Cuotas y renovaciones</strong> del panel.
        </p>
    </div>

    <div class="faq-item">
        <h3>¿Cuándo un socio aparece como ACTIVO en la app?</h3>
        <p>
            Un socio <strong>solo aparece como
            <span class="badge badge-activo">🟢 ACTIVO</span></strong>
            cuando la secretaría ha comprobado el ingreso en el banco y ha pulsado el botón
            <strong>“Marcar como pagado”</strong> en la ficha del socio o en la tabla de cuotas.
        </p>
        <p>
            Antes de eso, tanto el socio como su cuota del año permanecerán en estado
            <span class="badge badge-pendiente">🔴 pendiente</span>.
            La app nunca activa automáticamente a un socio solo porque haya enviado el formulario:
            la activación depende siempre de la validación manual tras comprobar el pago en el banco.
        </p>
    </div>

    <div class="faq-item">
        <h3>¿Qué se muestra exactamente en la sección “Cuotas y renovaciones”?</h3>
        <p>
            Esta pantalla muestra <strong>todas las cuotas del año seleccionado</strong>, tanto si
            se han generado por:
        </p>
        <ul style="margin-left:18px; font-size:14px;">
            <li>Altas nuevas de socios (formulario público o alta manual).</li>
            <li>Renovaciones de socios (cuando se active el formulario de renovación).</li>
        </ul>
        <p>
            Desde aquí puedes ver el tipo de socio, el importe, el estado
            (<span class="badge badge-activo">🟢 pagado</span> /
            <span class="badge badge-pendiente">🔴 pendiente</span>) y la fecha de validación,
            además de marcar una cuota como pagada cuando confirmes el ingreso.
        </p>
    </div>

    <div class="faq-item">
        <h3>¿Cuándo empezarán a aparecer las renovaciones año tras año?</h3>
        <p>
            Las renovaciones empezarán a aparecer cuando se active el formulario específico de
            renovación en el área privada de la web. Por ejemplo:
        </p>
        <ul style="margin-left:18px; font-size:14px;">
            <li>Durante <strong>2026</strong> verás las cuotas de 2026 (altas nuevas y las renovaciones que se hagan para ese año).</li>
            <li>En diciembre de 2026, cuando se publique el formulario de renovación para 2027, las solicitudes generarán cuotas del año 2027.</li>
            <li>Esas cuotas de 2027 se verán en la misma pantalla, seleccionando el año 2027 en el filtro.</li>
        </ul>
        <p>
            De esta forma, la aplicación guarda un <strong>histórico año por año</strong> de todas las cuotas
            emitidas y de su estado.
        </p>
    </div>

    <div class="faq-item">
        <h3>¿Qué hago si un socio antiguo rellena el formulario de alta en lugar del de renovación?</h3>
        <p>
            No pasa nada. El sistema lo registrará como un nuevo alta pendiente.
            La secretaría puede revisar el registro, comprobar si era un socio anterior
            y tratarlo en la práctica como una renovación:
        </p>
        <ul style="margin-left:18px; font-size:14px;">
            <li>Marcando la cuota del año como pagada cuando se reciba el ingreso.</li>
            <li>Añadiendo una nota interna en la ficha del socio, si es necesario.</li>
        </ul>
    </div>

    <div class="faq-item">
        <h3>¿Puedo cambiar el tipo de socio (por ejemplo, de familiar a individual)?</h3>
        <p>
            Sí. En la renovación, el socio puede indicar el tipo de socio que desea para ese año.
            La secretaría puede actualizar el tipo en la ficha del socio.
        </p>
        <p>
            Los familiares asociados se conservan como histórico, pero a efectos de cuota
            se tomará el tipo de socio elegido para ese año concreto.
        </p>
    </div>

    <div class="faq-item">
        <h3>¿Dónde veo los socios activos, pendientes o inactivos?</h3>
        <p>
            En el menú <strong>Socios</strong> tienes un listado completo con filtros por estado
            (<em>activo, pendiente, inactivo</em>) y por tipo de socio. Desde ahí puedes acceder
            a la ficha de cada socio para ver sus datos, familiares asociados y su historial de cuotas.
        </p>
    </div>

    <div class="faq-item">
        <h3>¿Dónde veo las cuotas pagadas y pendientes de un año?</h3>
        <p>
            En el menú <strong>Cuotas y renovaciones</strong> puedes seleccionar el año y ver
            todas las cuotas emitidas ese año, con su estado (pagado o pendiente).
            Desde allí también puedes marcar una cuota como pagada cuando compruebes el ingreso.
        </p>
    </div>

    <div class="faq-item">
        <h3>¿Puedo exportar la información?</h3>
        <p>
            Sí. En <strong>Exportar datos</strong> puedes descargar ficheros CSV con:
        </p>
        <ul style="margin-left:18px; font-size:14px;">
            <li>Socios registrados (con sus datos principales).</li>
            <li>Familiares asociados a cada socio.</li>
            <li>Cuotas (pagadas y pendientes) de todos los años.</li>
        </ul>
        <p>
            Estos ficheros se pueden abrir en Excel, LibreOffice o Google Sheets para
            hacer listados, informes o copias de seguridad manuales.
        </p>
    </div>

    <div class="faq-item">
        <h3>¿Qué pasa si pierdo mi contraseña?</h3>
        <p>
            Contacta con el administrador (usuario con rol <strong>admin</strong>).
            Desde el menú <strong>Usuarios del sistema</strong>, el administrador puede
            restablecer tu contraseña y, si es necesario, actualizar tus datos de acceso.
        </p>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
