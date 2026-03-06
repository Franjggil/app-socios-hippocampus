<?php
require_once __DIR__ . '/config.php';

function getDB() {
    static $pdo = null;
    if ($pdo !== null) return $pdo;

    $needInit = !file_exists(DB_PATH);

    // Conexión a SQLite
    $pdo = new PDO('sqlite:' . DB_PATH);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // 🔹 IMPORTANTE: activar claves foráneas (para que ON DELETE CASCADE funcione)
    $pdo->exec('PRAGMA foreign_keys = ON');

    if ($needInit) {
        initSchema($pdo);
        seedAdminUser($pdo);
    }
    return $pdo;
}

function initSchema($pdo) {
    $pdo->exec("CREATE TABLE IF NOT EXISTS usuarios (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        nombre TEXT,
        email TEXT UNIQUE,
        usuario TEXT UNIQUE,
        rol TEXT,
        password_hash TEXT,
        tfa_codigo TEXT,
        tfa_expira INTEGER,
        tfa_intentos INTEGER DEFAULT 0,
        activo INTEGER DEFAULT 1
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS socios (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        nombre TEXT,
        apellidos TEXT,
        email TEXT,
        telefono TEXT,
        whatsapp TEXT,
        tipo_socio TEXT,
        fecha_alta TEXT,
        estado TEXT DEFAULT 'pendiente',
        rgpd_aceptado INTEGER DEFAULT 0,
        nota_interna TEXT
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS familiares (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        socio_id INTEGER,
        nombre TEXT,
        apellidos TEXT,
        telefono TEXT,
        whatsapp INTEGER DEFAULT 0,
        parentesco TEXT,
        FOREIGN KEY(socio_id) REFERENCES socios(id) ON DELETE CASCADE
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS cuotas (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        socio_id INTEGER,
        anio INTEGER,
        tipo_socio TEXT,
        importe REAL,
        estado TEXT DEFAULT 'pendiente',
        fecha_validacion TEXT,
        FOREIGN KEY(socio_id) REFERENCES socios(id) ON DELETE CASCADE
    )");
}

function seedAdminUser($pdo) {
    // Crear usuario admin inicial solo si no hay usuarios
    $stmt = $pdo->query("SELECT COUNT(*) FROM usuarios");
    if ((int)$stmt->fetchColumn() > 0) return;

    $hash = password_hash('Cambiar123!', PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("INSERT INTO usuarios (nombre, email, usuario, rol, password_hash, activo)
        VALUES (:n, :e, :u, 'admin', :p, 1)");
    $stmt->execute([
        ':n' => 'Administrador',
        ':e' => 'admin@asociacionhippocampus.com',
        ':u' => 'admin',
        ':p' => $hash
    ]);
}
