<?php
require_once dirname(__DIR__) . '/vendor/autoload.php';
use Google\Client;
use Google\Service\Sheets;

header('Content-Type: application/json');

$debug = [];
$dni = '40639832';
$campo = 'ASESOR_ASIGNADO';
$valor = 'Test Advisor';

function removeAccents($str) {
    $unwanted = [
        'á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u',
        'Á' => 'A', 'É' => 'E', 'Í' => 'I', 'Ó' => 'O', 'Ú' => 'U',
        'ñ' => 'n', 'Ñ' => 'N'
    ];
    return strtr($str, $unwanted);
}

try {
    $config = require dirname(__DIR__) . '/config/app.php';
    $spreadsheetId = $config['google']['spreadsheet_id'];
    $sheetName = $config['sheets']['crm_gestion'];
    
    $debug[] = "Config loaded. Spreadsheet ID: $spreadsheetId, Sheet: $sheetName";
    
    $client = new Client();
    $client->setApplicationName($config['name']);
    $client->setAuthConfig($config['google']['credentials_path']);
    $client->setScopes($config['google']['scopes']);
    $service = new Sheets($client);
    
    $debug[] = "Service initialized";
    
    // 1. Get Headers
    $headersRange = $sheetName . '!1:1';
    $headersResponse = $service->spreadsheets_values->get($spreadsheetId, $headersRange);
    $headers = $headersResponse->getValues()[0] ?? [];
    
    $debug[] = "Headers found: " . implode(', ', $headers);
    
    // 2. Find Col Index
    $campoNormalizado = strtolower(str_replace(' ', '_', $campo));
    $campoNormalizado = removeAccents($campoNormalizado);
    
    $debug[] = "Looking for field: $campo (normalized: $campoNormalizado)";
    
    $colIndex = -1;
    foreach ($headers as $idx => $header) {
        $headerNorm = strtolower(str_replace(' ', '_', $header));
        $headerNorm = removeAccents($headerNorm);
        if ($headerNorm === $campoNormalizado) {
            $colIndex = $idx;
            $debug[] = "MATCH: Header '$header' at index $idx matches";
            break;
        }
    }
    
    if ($colIndex === -1) {
        throw new Exception("Column not found for $campo");
    }
    
    // 3. Find DNI Column
    $dniColIndex = -1;
    foreach ($headers as $idx => $header) {
        $h = strtolower($header);
        if ($h === 'dni' || $h === 'ref_dni') {
            $dniColIndex = $idx;
            $debug[] = "DNI Column found at index $idx ($header)";
            break;
        }
    }
    
    if ($dniColIndex === -1) {
        throw new Exception("DNI Column not found");
    }
    
    // 4. Find Row
    $colLetter = chr(65 + $dniColIndex);
    $dniRange = $sheetName . '!' . $colLetter . ':' . $colLetter;
    
    $debug[] = "Fetching DNI range: $dniRange";
    
    $dniResponse = $service->spreadsheets_values->get($spreadsheetId, $dniRange);
    $dniValues = $dniResponse->getValues() ?? [];
    
    $debug[] = "Found " . count($dniValues) . " rows";
    
    $rowIndex = -1;
    foreach ($dniValues as $idx => $row) {
        // Log first few
        if ($idx < 5) $debug[] = "Row $idx: " . ($row[0] ?? '(empty)');
        
        if (isset($row[0]) && trim($row[0]) === trim($dni)) {
            $rowIndex = $idx + 1; // 1-indexed
            $debug[] = "FOUND DNI $dni at row $rowIndex";
            break;
        }
    }
    
    if ($rowIndex === -1) {
        throw new Exception("DNI $dni not found in rows");
    }
    
    // 5. Update
    $targetColLetter = chr(65 + $colIndex);
    $updateRange = $sheetName . '!' . $targetColLetter . $rowIndex;
    
    $debug[] = "Updating cell: $updateRange with value '$valor'";
    
    // Don't actually update in debug script, or strictly verify logic
    // We want to see if we get here.
    
    // If we reached here, logic is sound. We can return the debug trace.
    echo json_encode(['success' => true, 'debug' => $debug]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage(), 'debug' => $debug]);
}
