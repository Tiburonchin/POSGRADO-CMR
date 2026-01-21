<?php
/**
 * SIG Posgrado UNAC - API de Búsqueda de Leads
 * 
 * Endpoint para buscar leads por nombre o teléfono
 * Usado por el panel CRM de WhatsApp
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

// Incluir autoloader
require_once dirname(__DIR__) . '/vendor/autoload.php';

use App\Services\GoogleSheetsService;

try {
    // Obtener término de búsqueda
    $query = trim($_GET['q'] ?? '');
    
    if (strlen($query) < 2) {
        echo json_encode([
            'success' => false,
            'error' => 'Término de búsqueda muy corto',
            'leads' => []
        ]);
        exit;
    }
    
    // Obtener facultad de la sesión si existe
    session_start();
    $facultad = $_SESSION['user']['facultad'] ?? 'FCS';
    
    // Inicializar servicio de Google Sheets
    $sheetsService = new GoogleSheetsService();
    
    // Buscar en los leads
    $leads = $sheetsService->searchLeads($query, $facultad, 10);
    
    echo json_encode([
        'success' => true,
        'query' => $query,
        'count' => count($leads),
        'leads' => $leads
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'leads' => []
    ]);
}
