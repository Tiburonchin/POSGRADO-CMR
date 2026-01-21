<?php
/**
 * Debug Sheets - Endpoint de diagnóstico
 * 
 * Muestra estadísticas de los datos leídos desde Google Sheets
 * para diagnosticar problemas de duplicación
 */

require_once __DIR__ . '/../vendor/autoload.php';

use App\Services\GoogleSheetsService;

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

try {
    $sheetsService = new GoogleSheetsService();
    
    if (!$sheetsService->isConfigured()) {
        echo json_encode([
            'success' => false,
            'error' => 'Google Sheets no está configurado'
        ]);
        exit;
    }
    
    $leads = $sheetsService->getCrmLeadsDirect();
    
    // Estadísticas de los datos
    $stats = [
        'total_after_dedup' => count($leads),
        'with_valid_dni' => 0,
        'with_valid_phone' => 0,
        'unique_dnis' => [],
        'unique_phones' => [],
        'sample_leads' => []
    ];
    
    foreach ($leads as $index => $lead) {
        $dni = trim($lead['dni'] ?? $lead['ref_dni'] ?? '');
        $phone = preg_replace('/\D/', '', $lead['telefono'] ?? $lead['celular'] ?? '');
        $phone = substr($phone, -9);
        
        if (!empty($dni) && strlen($dni) >= 8) {
            $stats['with_valid_dni']++;
            $stats['unique_dnis'][$dni] = true;
        }
        
        if (!empty($phone) && strlen($phone) >= 9) {
            $stats['with_valid_phone']++;
            $stats['unique_phones'][$phone] = true;
        }
        
        // Guardar primeros 5 leads como muestra
        if ($index < 5) {
            $stats['sample_leads'][] = [
                'dni' => $dni,
                'nombre' => $lead['nombre'] ?? '',
                'telefono' => $phone,
                'estado' => $lead['estado_actual'] ?? $lead['estado'] ?? 'N/A'
            ];
        }
    }
    
    echo json_encode([
        'success' => true,
        'timestamp' => date('Y-m-d H:i:s'),
        'stats' => [
            'total_after_dedup' => $stats['total_after_dedup'],
            'with_valid_dni' => $stats['with_valid_dni'],
            'unique_dnis_count' => count($stats['unique_dnis']),
            'with_valid_phone' => $stats['with_valid_phone'],
            'unique_phones_count' => count($stats['unique_phones'])
        ],
        'sample_leads' => $stats['sample_leads'],
        'message' => 'Estos datos ya pasaron por la deduplicación mejorada (DNI + teléfono)'
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
