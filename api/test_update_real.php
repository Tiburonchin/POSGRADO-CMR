<?php
require_once dirname(__DIR__) . '/vendor/autoload.php';
use App\Services\GoogleSheetsService;

header('Content-Type: application/json');

$dni = '40639832';
$campo = 'ASESOR_ASIGNADO';
$valor = 'Test Advisor ' . time(); // Unique value

try {
    $service = new GoogleSheetsService();
    
    // 1. Update
    $result = $service->updateLeadField($dni, $campo, $valor);
    
    // 2. Read back
    // We can use getCrmLeadsDirect or search
    $leads = $service->getCrmLeadsDirect();
    $found = null;
    foreach ($leads as $lead) {
        if (($lead['dni'] ?? '') === $dni) {
            $found = $lead;
            break;
        }
    }
    
    $actualValue = $found['asesor_asignado'] ?? '(not found)';
    
    echo json_encode([
        'update_success' => $result,
        'expected_value' => $valor,
        'actual_value_read_back' => $actualValue,
        'match' => ($valor === $actualValue)
    ]);

} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
