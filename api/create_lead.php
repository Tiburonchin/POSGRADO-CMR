<?php
/**
 * SIG Posgrado UNAC - API para crear nuevo lead desde WhatsApp
 * 
 * Recibe datos de contacto detectado y lo agrega al CRM
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Método no permitido']);
    exit;
}

require_once dirname(__DIR__) . '/vendor/autoload.php';

use App\Services\GoogleSheetsService;

try {
    // Obtener datos del body
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        throw new Exception('Datos inválidos');
    }
    
    // Validar campos requeridos
    $telefono = $input['telefono'] ?? $input['phone'] ?? '';
    if (empty($telefono)) {
        throw new Exception('El teléfono es requerido');
    }
    
    // Normalizar teléfono
    $telefono = preg_replace('/\D/', '', $telefono);
    $telefono = substr($telefono, -9);
    
    // Preparar datos del lead
    $leadData = [
        'dni' => $input['dni'] ?? '',
        'nombre' => $input['nombre'] ?? $input['name'] ?? '',
        'apellidos' => $input['apellidos'] ?? '',
        'telefono' => $telefono,
        'correo' => $input['correo'] ?? $input['email'] ?? '',
        'programa' => $input['programa'] ?? '',
        'unidad' => $input['unidad'] ?? $input['facultad'] ?? '',
        'estado_actual' => $input['estado'] ?? 'NUEVO',
        'fuente' => 'WhatsApp',
        'notas' => $input['notas'] ?? 'Lead capturado desde WhatsApp CRM',
        'fecha_registro' => date('Y-m-d H:i:s'),
        'asesor' => $input['asesor'] ?? ''
    ];
    
    // Obtener sesión del usuario si existe
    session_start();
    if (isset($_SESSION['user'])) {
        $leadData['asesor'] = $_SESSION['user']['nombre'] ?? $_SESSION['user']['email'] ?? '';
        $leadData['unidad'] = $leadData['unidad'] ?: ($_SESSION['user']['facultad'] ?? '');
    }
    
    // Guardar en Google Sheets
    $sheetsService = new GoogleSheetsService();
    $result = $sheetsService->appendCrmRecord($leadData);
    
    if ($result) {
        echo json_encode([
            'success' => true,
            'message' => 'Lead creado exitosamente',
            'lead' => [
                'telefono' => $telefono,
                'nombre' => $leadData['nombre'],
                'estado' => $leadData['estado_actual']
            ]
        ]);
    } else {
        throw new Exception('Error al guardar en Google Sheets');
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
