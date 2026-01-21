<?php
require_once dirname(__DIR__) . '/vendor/autoload.php';
use App\Services\GoogleSheetsService;

header('Content-Type: application/json');

try {
    $service = new GoogleSheetsService();
    if (!$service->isConfigured()) {
        echo json_encode(['error' => 'Not configured']);
        exit;
    }
    
    // Config needs to be loaded to access protected properties or we need to reflect/inspect
    // Actually GoogleSheetsService doesn't expose headers public method.
    // But we can use getCrmLeadsDirect() and check keys of first item.
    
    $leads = $service->getCrmLeadsDirect();
    if (empty($leads)) {
        echo json_encode(['headers' => [], 'message' => 'No leads found']);
        exit;
    }
    
    $firstLead = $leads[0];
    $headers = array_keys($firstLead);
    
    echo json_encode([
        'headers' => $headers,
        'count' => count($leads)
    ]);

} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
