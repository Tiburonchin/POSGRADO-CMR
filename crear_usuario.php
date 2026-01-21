<?php
/**
 * SIG Posgrado UNAC - Crear Usuario (Ejecutar desde línea de comandos)
 * 
 * USO: php crear_usuario.php
 * 
 * Modifica las variables de abajo antes de ejecutar
 */

// =============================================
// CONFIGURACIÓN DEL NUEVO USUARIO
// =============================================

$username = 'usuario1';           // Nombre de usuario único (ej: pedro, maria, user1)
$password = 'password123';        // Contraseña
$nombre   = 'Usuario Ejemplo';    // Nombre completo
$empresa  = 'Mi Empresa';         // Nombre de la empresa
$rol      = 'user';               // 'user' o 'admin'

// =============================================
// NO MODIFICAR DEBAJO DE ESTA LÍNEA
// =============================================

$dbPath = __DIR__ . '/data/users.db';

// Verificar que existe la base de datos
if (!file_exists($dbPath)) {
    echo "❌ Base de datos no encontrada en: $dbPath\n";
    echo "   Ejecuta primero: php config/init_db.php\n";
    exit(1);
}

try {
    $db = new PDO("sqlite:$dbPath");
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Verificar que no existe
    $stmt = $db->prepare("SELECT COUNT(*) FROM users WHERE username = ?");
    $stmt->execute([$username]);
    
    if ($stmt->fetchColumn() > 0) {
        echo "❌ El usuario '$username' ya existe\n";
        exit(1);
    }
    
    // Crear hash de contraseña
    $hash = password_hash($password, PASSWORD_DEFAULT);
    
    // Insertar usuario
    $stmt = $db->prepare("INSERT INTO users (username, password_hash, nombre, empresa, rol) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$username, $hash, $nombre, $empresa, $rol]);
    
    $userId = $db->lastInsertId();
    
    echo "\n";
    echo "✅ Usuario creado exitosamente!\n";
    echo "=========================================\n";
    echo "   ID:       $userId\n";
    echo "   Usuario:  $username\n";
    echo "   Nombre:   $nombre\n";
    echo "   Empresa:  $empresa\n";
    echo "   Rol:      $rol\n";
    echo "=========================================\n";
    echo "\n";
    echo "Para iniciar sesión:\n";
    echo "  - Usuario: $username\n";
    echo "  - Contraseña: $password\n";
    echo "\n";
    
} catch (PDOException $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
    exit(1);
}
