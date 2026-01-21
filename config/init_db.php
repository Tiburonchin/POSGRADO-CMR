<?php
/**
 * SIG Posgrado UNAC - Inicialización de Base de Datos SQLite (usando PDO)
 * 
 * Crea la base de datos de usuarios si no existe
 */

$dbPath = dirname(__DIR__) . '/data/users.db';
$dataDir = dirname($dbPath);

// Crear directorio data si no existe
if (!is_dir($dataDir)) {
    mkdir($dataDir, 0755, true);
}

try {
    $db = new PDO("sqlite:$dbPath");
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Crear tabla de usuarios
    $db->exec("
        CREATE TABLE IF NOT EXISTS users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            username TEXT UNIQUE NOT NULL,
            password_hash TEXT NOT NULL,
            nombre TEXT NOT NULL,
            empresa TEXT DEFAULT 'Mi Empresa',
            rol TEXT DEFAULT 'user',
            activo INTEGER DEFAULT 1,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            last_login DATETIME
        )
    ");
    
    // Crear tabla de sesiones WhatsApp
    $db->exec("
        CREATE TABLE IF NOT EXISTS whatsapp_sessions (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER NOT NULL,
            status TEXT DEFAULT 'disconnected',
            last_sync DATETIME,
            sync_count INTEGER DEFAULT 0,
            FOREIGN KEY (user_id) REFERENCES users(id)
        )
    ");
    
    // Crear tabla de rate limiting
    $db->exec("
        CREATE TABLE IF NOT EXISTS rate_limits (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER NOT NULL,
            action TEXT NOT NULL,
            last_action DATETIME DEFAULT CURRENT_TIMESTAMP,
            count INTEGER DEFAULT 1,
            UNIQUE(user_id, action)
        )
    ");
    
    // Insertar usuario de prueba si no existe
    $stmt = $db->prepare("SELECT COUNT(*) FROM users WHERE username = 'admin'");
    $stmt->execute();
    $count = $stmt->fetchColumn();
    
    if ($count == 0) {
        $hash = password_hash('admin123', PASSWORD_DEFAULT);
        $stmt = $db->prepare("INSERT INTO users (username, password_hash, nombre, empresa, rol) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute(['admin', $hash, 'Administrador', 'Mi Empresa', 'admin']);
        echo "✓ Usuario admin creado (contraseña: admin123)\n";
    } else {
        echo "✓ Usuario admin ya existe\n";
    }
    
    echo "✓ Base de datos inicializada correctamente en: $dbPath\n";
    
} catch (PDOException $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
    exit(1);
}
