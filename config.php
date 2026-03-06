<?php
// CONFIGURACIÓN GENERAL GESTIO SOCIOS HIPPOCAMPUS

// Ruta del archivo SQLite (BD independiente de WordPress)
define('DB_PATH', __DIR__ . '/data/gestio_socios.db');

// Correo remitente
define('MAIL_FROM', 'no-reply@asociacionhippocampus.com');

// Correo de la secretaría
define('MAIL_SECRETARIA', 'secretaria@asociacionhippocampus.com');

// URL base de la app (ajusta al dominio real en el hosting)
define('APP_BASE_URL', 'https://www.asociacionhippocampus.com/app-socios');

// URL de la página de "Hazte socio" en WordPress
define('WP_URL_HAZTE_SOCIO', 'https://www.asociacionhippocampus.com/hazte-socio/');

// URL de la página de "Renovación socios" en WordPress
define('WP_URL_RENOVACION', 'https://www.asociacionhippocampus.com/renovacion-socios/');

// URL de política de privacidad
define('URL_PRIVACIDAD', 'https://asociacionhippocampus.com/politicadeprivacidad/');

// Ajustes de 2FA
define('TFA_EXPIRACION_MINUTOS', 5);
define('TFA_INTENTOS_MAX', 5);
