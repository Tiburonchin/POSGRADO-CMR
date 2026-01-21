<?php
/**
 * SIG Posgrado UNAC - API de Autenticación
 * 
 * Endpoints:
 * - POST ?action=login   - Iniciar sesión
 * - POST ?action=logout  - Cerrar sesión
 * - GET  ?action=check   - Verificar sesión
 * - POST ?action=register - Registrar usuario (solo admin)
 */

session_start();
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Content-Type');

// Ruta a la base de datos SQLite
$dbPath = dirname(__DIR__) . '/data/users.db';

// Verificar que existe la base de datos
if (!file_exists($dbPath)) {
    // Inicializar DB si no existe
    require_once dirname(__DIR__) . '/config/init_db.php';
}

$action = $_GET['action'] ?? $_POST['action'] ?? '';

try {
    $db = new PDO("sqlite:$dbPath");
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    switch ($action) {
        case 'login':
            handleLogin($db);
            break;
            
        case 'logout':
            handleLogout();
            break;
            
        case 'check':
            handleCheck();
            break;
            
        case 'register':
            handleRegister($db);
            break;
            
        case 'users':
            handleGetUsers($db);
            break;
            
        default:
            echo json_encode(['success' => false, 'error' => 'Acción no válida']);
    }
    
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}

/**
 * Iniciar sesión
 */
function handleLogin($db) {
    $input = json_decode(file_get_contents('php://input'), true);
    
    $username = $input['username'] ?? $_POST['username'] ?? '';
    $password = $input['password'] ?? $_POST['password'] ?? '';
    
    if (empty($username) || empty($password)) {
        echo json_encode(['success' => false, 'error' => 'Usuario y contraseña requeridos']);
        return;
    }
    
    $stmt = $db->prepare("SELECT * FROM users WHERE username = ? AND activo = 1");
    $stmt->execute([$username]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$user) {
        echo json_encode(['success' => false, 'error' => 'Usuario no encontrado']);
        return;
    }
    
    if (!password_verify($password, $user['password_hash'])) {
        echo json_encode(['success' => false, 'error' => 'Contraseña incorrecta']);
        return;
    }
    
    // Actualizar último login
    $stmt = $db->prepare("UPDATE users SET last_login = datetime('now') WHERE id = ?");
    $stmt->execute([$user['id']]);
    
    // Crear sesión
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['nombre'] = $user['nombre'];
    $_SESSION['empresa'] = $user['empresa'];
    $_SESSION['rol'] = $user['rol'];
    $_SESSION['logged_in'] = true;
    
    echo json_encode([
        'success' => true,
        'message' => 'Sesión iniciada',
        'user' => [
            'id' => $user['id'],
            'username' => $user['username'],
            'nombre' => $user['nombre'],
            'empresa' => $user['empresa'],
            'rol' => $user['rol']
        ]
    ]);
}

/**
 * Cerrar sesión
 */
function handleLogout() {
    session_destroy();
    echo json_encode(['success' => true, 'message' => 'Sesión cerrada']);
}

/**
 * Verificar si hay sesión activa
 */
function handleCheck() {
    if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true) {
        echo json_encode([
            'success' => true,
            'logged_in' => true,
            'user' => [
                'id' => $_SESSION['user_id'],
                'username' => $_SESSION['username'],
                'nombre' => $_SESSION['nombre'],
                'empresa' => $_SESSION['empresa'],
                'rol' => $_SESSION['rol']
            ]
        ]);
    } else {
        echo json_encode(['success' => true, 'logged_in' => false]);
    }
}

/**
 * Registrar nuevo usuario (solo admin)
 */
function handleRegister($db) {
    // Verificar que es admin
    if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'admin') {
        echo json_encode(['success' => false, 'error' => 'No autorizado']);
        return;
    }
    
    $input = json_decode(file_get_contents('php://input'), true);
    
    $username = $input['username'] ?? '';
    $password = $input['password'] ?? '';
    $nombre = $input['nombre'] ?? '';
    $empresa = $input['empresa'] ?? 'Mi Empresa';
    $rol = $input['rol'] ?? 'user';
    
    if (empty($username) || empty($password) || empty($nombre)) {
        echo json_encode(['success' => false, 'error' => 'Datos incompletos']);
        return;
    }
    
    // Verificar que no existe
    $stmt = $db->prepare("SELECT COUNT(*) FROM users WHERE username = ?");
    $stmt->execute([$username]);
    if ($stmt->fetchColumn() > 0) {
        echo json_encode(['success' => false, 'error' => 'El usuario ya existe']);
        return;
    }
    
    $hash = password_hash($password, PASSWORD_DEFAULT);
    
    $stmt = $db->prepare("INSERT INTO users (username, password_hash, nombre, empresa, rol) VALUES (?, ?, ?, ?, ?)");
    
    if ($stmt->execute([$username, $hash, $nombre, $empresa, $rol])) {
        echo json_encode(['success' => true, 'message' => 'Usuario creado']);
    } else {
        echo json_encode(['success' => false, 'error' => 'Error al crear usuario']);
    }
}

/**
 * Obtener lista de usuarios (solo admin)
 */
function handleGetUsers($db) {
    if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'admin') {
        echo json_encode(['success' => false, 'error' => 'No autorizado']);
        return;
    }
    
    $stmt = $db->query("SELECT id, username, nombre, empresa, rol, activo, created_at, last_login FROM users");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode(['success' => true, 'users' => $users]);
}

/**
 * Helper: Obtener usuario actual de la sesión
 */
function getCurrentUser() {
    if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true) {
        return [
            'id' => $_SESSION['user_id'],
            'username' => $_SESSION['username'],
            'nombre' => $_SESSION['nombre'],
            'empresa' => $_SESSION['empresa'],
            'rol' => $_SESSION['rol']
        ];
    }
    return null;
}

/**
 * Helper: Verificar si el usuario está logueado
 */
function isLoggedIn() {
    return isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
}

/**
 * Helper: Obtener ID del usuario actual
 */
function getCurrentUserId() {
    return $_SESSION['user_id'] ?? null;
}
