<?php
/**
 * SIG Posgrado UNAC - API para obtener todos los teléfonos
 * 
 * Usado por el servidor Node.js para construir el caché de leads conocidos
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

require_once dirname(__DIR__) . '/vendor/autoload.php';

use App\Services\GoogleSheetsService;

try {
    $sheetsService = new GoogleSheetsService();
    
    // Obtener todos los leads del CRM
    $leads = $sheetsService->getCrmLeadsDirect();
    
    $phones = [];
    
    foreach ($leads as $lead) {
        // Extraer teléfono de diferentes campos posibles
        $phone = $lead['telefono'] ?? $lead['celular'] ?? $lead['phone'] ?? '';
        
        if (!empty($phone)) {
            // Normalizar: solo últimos 9 dígitos
            $cleanPhone = preg_replace('/\D/', '', $phone);
            $cleanPhone = substr($cleanPhone, -9);
            
            if (strlen($cleanPhone) === 9) {
                $phones[] = $cleanPhone;
            }
        }
    }
    
    // Eliminar duplicados
    $phones = array_unique($phones);
    
    echo json_encode([
        'success' => true,
        'count' => count($phones),
        'phones' => array_values($phones),
        'timestamp' => date('Y-m-d H:i:s')
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'phones' => []
    ]);
}
