<?php
/**
 * SIG Posgrado UNAC - Google Sheets Service
 * 
 * Servicio para conexión con Google Sheets API v4
 * Maneja lectura y escritura de datos con exponential backoff
 */

namespace App\Services;

use Google\Client;
use Google\Service\Sheets;
use Google\Service\Sheets\ValueRange;

class GoogleSheetsService
{
    private Client $client;
    private Sheets $service;
    private string $spreadsheetId;
    private array $config;

    public function __construct()
    {
        $this->config = require dirname(__DIR__, 2) . '/config/app.php';
        $this->spreadsheetId = $this->config['google']['spreadsheet_id'];
        $this->initializeClient();
    }

    /**
     * Inicializa el cliente de Google con Service Account
     */
    private function initializeClient(): void
    {
        $this->client = new Client();
        $this->client->setApplicationName($this->config['name']);
        
        $credentialsPath = $this->config['google']['credentials_path'];
        
        if (file_exists($credentialsPath)) {
            $this->client->setAuthConfig($credentialsPath);
            $this->client->setScopes($this->config['google']['scopes']);
            $this->service = new Sheets($this->client);
        }
    }

    /**
     * Verifica si el servicio está configurado correctamente
     */
    public function isConfigured(): bool
    {
        return !empty($this->spreadsheetId) && 
               file_exists($this->config['google']['credentials_path']);
    }

    /**
     * Obtiene todos los datos de ORIGEN_DATOS
     * @return array Lista de leads crudos
     */
    public function getOrigenDatos(): array
    {
        $range = $this->config['sheets']['origen_datos'] . '!A:Z';
        return $this->getSheetData($range);
    }

    /**
     * Obtiene todos los datos de CRM_GESTION
     * @return array Lista de registros CRM
     */
    public function getCrmGestion(): array
    {
        $range = $this->config['sheets']['crm_gestion'] . '!A:Z';
        return $this->getSheetData($range);
    }

    // NOTE: getCrmLeadsDirect() and getMergedLeads() are defined below
    // with full implementations (lines ~291 and ~252 respectively)

    /**
     * Obtiene datos del catálogo de archivos
     * @return array Mapeo de programas a archivos
     */
    public function getCatalogoArchivos(): array
    {
        $range = $this->config['sheets']['catalogo_archivos'] . '!A:Z';
        return $this->getSheetData($range);
    }

    /**
     * Lee datos de un rango específico con exponential backoff
     * @param string $range Rango a leer (ej: HOJA!A1:Z100)
     * @return array Datos como array asociativo
     */
    private function getSheetData(string $range): array
    {
        $maxRetries = 3;
        $retryDelay = 1;

        for ($attempt = 0; $attempt < $maxRetries; $attempt++) {
            try {
                $response = $this->service->spreadsheets_values->get(
                    $this->spreadsheetId,
                    $range
                );
                
                $values = $response->getValues();
                
                if (empty($values)) {
                    return [];
                }

                // Convertir a array asociativo usando primera fila como headers
                return $this->arrayToAssociative($values);

            } catch (\Google\Service\Exception $e) {
                if ($e->getCode() === 429) {
                    // Rate limit - aplicar exponential backoff
                    sleep($retryDelay);
                    $retryDelay *= 2;
                    continue;
                }
                throw $e;
            }
        }

        return [];
    }

    /**
     * Actualiza un registro en CRM_GESTION
     * @param int $row Número de fila (1-indexed)
     * @param array $data Datos a actualizar
     * @return bool Éxito de la operación
     */
    public function updateCrmRecord(int $row, array $data): bool
    {
        $range = $this->config['sheets']['crm_gestion'] . '!A' . $row;
        
        $values = new ValueRange([
            'values' => [array_values($data)]
        ]);

        $params = ['valueInputOption' => 'USER_ENTERED'];

        try {
            $this->service->spreadsheets_values->update(
                $this->spreadsheetId,
                $range,
                $values,
                $params
            );
            return true;
        } catch (\Exception $e) {
            error_log('Error updating CRM record: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Añade un nuevo registro a CRM_GESTION
     * @param array $data Datos del nuevo registro
     * @return bool Éxito de la operación
     */
    public function appendCrmRecord(array $data): bool
    {
        $range = $this->config['sheets']['crm_gestion'] . '!A:Z';
        
        $values = new ValueRange([
            'values' => [array_values($data)]
        ]);

        $params = ['valueInputOption' => 'USER_ENTERED'];

        try {
            $this->service->spreadsheets_values->append(
                $this->spreadsheetId,
                $range,
                $values,
                $params
            );
            return true;
        } catch (\Exception $e) {
            error_log('Error appending CRM record: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Convierte array 2D a array asociativo usando primera fila como headers
     * @param array $data Datos con headers en primera fila
     * @return array Array de objetos asociativos
     */
    private function arrayToAssociative(array $data): array
    {
        if (count($data) < 2) {
            return [];
        }

        $headers = array_map(function($header) {
            // Normalizar headers: minúsculas, sin espacios, sin acentos
            $header = strtolower(trim($header));
            $header = str_replace(' ', '_', $header);
            return $this->removeAccents($header);
        }, $data[0]);

        $result = [];
        
        for ($i = 1; $i < count($data); $i++) {
            $row = [];
            foreach ($headers as $index => $header) {
                $row[$header] = $data[$i][$index] ?? '';
            }
            $result[] = $row;
        }

        return $result;
    }

    /**
     * Elimina acentos de un string
     */
    private function removeAccents(string $str): string
    {
        $unwanted = [
            'á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u',
            'Á' => 'A', 'É' => 'E', 'Í' => 'I', 'Ó' => 'O', 'Ú' => 'U',
            'ñ' => 'n', 'Ñ' => 'N'
        ];
        return strtr($str, $unwanted);
    }

    /**
     * Obtiene datos fusionados de ORIGEN + CRM (LEFT JOIN)
     * NO aplica filtros de deduplicación - Apps Script ya los aplica
     * @return array Leads con datos de CRM asociados
     */
    public function getMergedLeads(): array
    {
        $origen = $this->getOrigenDatos();
        $crm = $this->getCrmGestion();

        // Indexar CRM por DNI para búsqueda rápida O(1)
        $crmByDni = [];
        foreach ($crm as $record) {
            $dni = trim($record['ref_dni'] ?? $record['dni'] ?? '');
            if (!empty($dni)) {
                $crmByDni[$dni] = $record;
            }
        }

        // Fusionar datos sin deduplicación adicional
        // Los filtros ya se aplican en Apps Script
        $merged = [];
        
        foreach ($origen as $lead) {
            $dni = trim($lead['dni'] ?? '');
            
            // Buscar datos CRM por DNI
            if (!empty($dni) && isset($crmByDni[$dni])) {
                $mergedLead = array_merge($lead, $crmByDni[$dni]);
                $mergedLead['has_crm'] = true;
            } else {
                $mergedLead = $lead;
                
                // Regla de Negocio: Si envió carpeta, estado automático SEGUIMIENTO
                $envioCarpeta = $lead['envio_carpeta'] ?? '';
                if (stripos($envioCarpeta, 'Sí') !== false || stripos($envioCarpeta, 'Si') !== false) {
                    $mergedLead['estado_actual'] = 'SEGUIMIENTO';
                } else {
                    $mergedLead['estado_actual'] = 'NUEVO';
                }
                
                $mergedLead['has_crm'] = false;
            }
            
            $merged[] = $mergedLead;
        }

        return $merged;
    }

    /**
     * Obtiene todos los leads del CRM directamente (sin merge)
     * Lee toda la hoja CRM_LEADS con todas las columnas
     * NO aplica filtros - los filtros ya se aplican en Apps Script
     * @return array Lista de todos los leads
     */
    public function getCrmLeadsDirect(): array
    {
        $sheetName = $this->config['sheets']['crm_gestion'];
        $range = $sheetName . '!A:Z';
        
        $maxRetries = 3;
        $retryDelay = 1;

        for ($attempt = 0; $attempt < $maxRetries; $attempt++) {
            try {
                $response = $this->service->spreadsheets_values->get(
                    $this->spreadsheetId,
                    $range
                );
                
                $values = $response->getValues();
                
                if (empty($values)) {
                    return [];
                }

                // Convertir a array asociativo y devolver TODOS los registros
                // Sin filtrar - los filtros ya se aplican en Apps Script
                $leads = $this->arrayToAssociative($values);
                
                // Filtrar solo filas completamente vacías
                $result = [];
                foreach ($leads as $lead) {
                    // Solo omitir si la fila está completamente vacía
                    $hasData = false;
                    foreach ($lead as $value) {
                        if (!empty(trim($value))) {
                            $hasData = true;
                            break;
                        }
                    }
                    if ($hasData) {
                        $result[] = $lead;
                    }
                }
                
                return $result;

            } catch (\Google\Service\Exception $e) {
                if ($e->getCode() === 429) {
                    sleep($retryDelay);
                    $retryDelay *= 2;
                    continue;
                }
                error_log('Error getCrmLeadsDirect: ' . $e->getMessage());
                return [];
            } catch (\Exception $e) {
                error_log('Error getCrmLeadsDirect: ' . $e->getMessage());
                return [];
            }
        }

        return [];
    }

    /**
     * Actualiza un campo específico de un lead por DNI
     * @param string $dni DNI del lead
     * @param string $campo Nombre del campo a actualizar
     * @param mixed $valor Nuevo valor
     * @return bool Éxito de la operación
     */
    public function updateLeadField(string $dni, string $campo, $valor): bool
    {
        $sheetName = $this->config['sheets']['crm_gestion'];
        
        try {
            // Primero obtener los headers para saber en qué columna está el campo
            $headersRange = $sheetName . '!1:1';
            $headersResponse = $this->service->spreadsheets_values->get(
                $this->spreadsheetId,
                $headersRange
            );
            $headers = $headersResponse->getValues()[0] ?? [];
            
            // Normalizar el nombre del campo
            $campoNormalizado = strtolower(str_replace(' ', '_', $campo));
            $campoNormalizado = $this->removeAccents($campoNormalizado);
            
            // Buscar la columna del campo
            $colIndex = -1;
            foreach ($headers as $idx => $header) {
                $headerNorm = strtolower(str_replace(' ', '_', $header));
                $headerNorm = $this->removeAccents($headerNorm);
                if ($headerNorm === $campoNormalizado) {
                    $colIndex = $idx;
                    break;
                }
            }
            
            if ($colIndex === -1) {
                error_log("Campo '$campo' no encontrado en headers");
                return false;
            }
            
            // Buscar la fila del DNI
            $dniColIndex = -1;
            foreach ($headers as $idx => $header) {
                $h = strtolower($header);
                if ($h === 'dni' || $h === 'ref_dni') {
                    $dniColIndex = $idx;
                    break;
                }
            }
            
            if ($dniColIndex === -1) {
                error_log('Columna DNI no encontrada');
                return false;
            }
            
            // Obtener todos los DNIs para encontrar la fila
            $colLetter = chr(65 + $dniColIndex); // A, B, C, etc.
            $dniRange = $sheetName . '!' . $colLetter . ':' . $colLetter;
            $dniResponse = $this->service->spreadsheets_values->get(
                $this->spreadsheetId,
                $dniRange
            );
            $dniValues = $dniResponse->getValues() ?? [];
            
            $rowIndex = -1;
            foreach ($dniValues as $idx => $row) {
                if (isset($row[0]) && trim($row[0]) === trim($dni)) {
                    $rowIndex = $idx + 1; // 1-indexed
                    break;
                }
            }
            
            if ($rowIndex === -1) {
                error_log("DNI '$dni' no encontrado");
                return false;
            }
            
            // Actualizar la celda específica
            $targetColLetter = chr(65 + $colIndex);
            $updateRange = $sheetName . '!' . $targetColLetter . $rowIndex;
            
            $values = new ValueRange(['values' => [[$valor]]]);
            $params = ['valueInputOption' => 'USER_ENTERED'];
            
            $this->service->spreadsheets_values->update(
                $this->spreadsheetId,
                $updateRange,
                $values,
                $params
            );
            
            return true;
            
        } catch (\Exception $e) {
            error_log('Error updateLeadField: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Obtiene el número total de filas en el CRM
     * @return int Número de filas
     */
    public function getCrmRowCount(): int
    {
        $sheetName = $this->config['sheets']['crm_gestion'];
        
        try {
            $response = $this->service->spreadsheets_values->get(
                $this->spreadsheetId,
                $sheetName . '!A:A'
            );
            
            $values = $response->getValues();
            return count($values ?? []) - 1; // Menos el header
            
        } catch (\Exception $e) {
            return 0;
        }
    }

    /**
     * Busca leads por nombre o teléfono
     * @param string $query Término de búsqueda
     * @param string $facultad Facultad para filtrar (opcional)
     * @param int $limit Límite de resultados
     * @return array Lista de leads que coinciden
     */
    public function searchLeads(string $query, string $facultad = '', int $limit = 10): array
    {
        try {
            // Obtener todos los leads
            $leads = $this->getCrmLeadsDirect();
            
            if (empty($leads)) {
                return [];
            }
            
            $query = strtolower(trim($query));
            $results = [];
            
            foreach ($leads as $lead) {
                // Construir campos de búsqueda
                $nombre = strtolower($lead['nombre'] ?? $lead['nombres'] ?? '');
                $apellidos = strtolower($lead['apellidos'] ?? $lead['apellido'] ?? '');
                $nombreCompleto = $nombre . ' ' . $apellidos;
                $telefono = preg_replace('/\D/', '', $lead['telefono'] ?? $lead['celular'] ?? '');
                $email = strtolower($lead['correo'] ?? $lead['email'] ?? '');
                
                // Verificar si coincide
                $matches = false;
                
                if (strpos($nombreCompleto, $query) !== false) {
                    $matches = true;
                } elseif (strpos($telefono, $query) !== false) {
                    $matches = true;
                } elseif (strpos($email, $query) !== false) {
                    $matches = true;
                }
                
                if ($matches) {
                    // Formatear para el frontend
                    $results[] = [
                        'id' => $lead['dni'] ?? $lead['id'] ?? uniqid(),
                        'dni' => $lead['dni'] ?? '',
                        'nombre' => ucwords($nombreCompleto),
                        'telefono' => $lead['telefono'] ?? $lead['celular'] ?? '',
                        'celular' => $lead['celular'] ?? $lead['telefono'] ?? '',
                        'email' => $lead['correo'] ?? $lead['email'] ?? '',
                        'programa' => $lead['programa'] ?? '',
                        'estado' => $lead['estado_actual'] ?? $lead['estado'] ?? 'Nuevo',
                        'facultad' => $lead['unidad'] ?? $lead['facultad'] ?? ''
                    ];
                    
                    if (count($results) >= $limit) {
                        break;
                    }
                }
            }
            
            return $results;
            
        } catch (\Exception $e) {
            error_log('Error searchLeads: ' . $e->getMessage());
            return [];
        }
    }
    /**
     * Busca la fila de un lead usando DNI, Correo o Teléfono
     * @param string $dni
     * @param string $email
     * @param string $phone
     * @return int|null Número de fila (1-indexed) o null si no existe
     */
    public function findLeadRow(string $dni, string $email, string $phone): ?int
    {
        try {
            // Obtener todos los datos para buscar en memoria (más rápido que múltiples llamadas API)
            $sheetName = $this->config['sheets']['crm_gestion'];
            $range = $sheetName . '!A:Z';
            
            $response = $this->service->spreadsheets_values->get(
                $this->spreadsheetId,
                $range
            );
            
            $values = $response->getValues();
            if (empty($values) || count($values) < 2) return null; // Solo headers o vacío
            
            // Mapear índices de columnas
            $headers = array_map(function($h) {
                return strtolower(trim($this->removeAccents($h)));
            }, $values[0]);
            
            $idxDni = array_search('dni', $headers);
            if ($idxDni === false) $idxDni = array_search('ref_dni', $headers);
            
            $idxEmail = array_search('correo', $headers);
            if ($idxEmail === false) $idxEmail = array_search('email', $headers);
            
            $idxPhone = array_search('telefono', $headers);
            if ($idxPhone === false) $idxPhone = array_search('celular', $headers);
            
            // Buscar coincidencias
            $dni = trim($dni);
            $email = strtolower(trim($email));
            $phone = preg_replace('/\D/', '', $phone);
            
            foreach ($values as $index => $row) {
                if ($index === 0) continue; // Saltar headers
                
                $rowDni = trim($row[$idxDni] ?? '');
                $rowEmail = strtolower(trim($row[$idxEmail] ?? ''));
                $rowPhone = preg_replace('/\D/', '', $row[$idxPhone] ?? '');
                
                // Prioridad 1: DNI (ID Único)
                if (!empty($dni) && $rowDni === $dni) return $index + 1;
                
                // Prioridad 2: Email (si DNI no coincide/existe)
                if (!empty($email) && !empty($rowEmail) && $rowEmail === $email) return $index + 1;
                
                // Prioridad 3: Teléfono
                if (!empty($phone) && !empty($rowPhone) && strlen($phone) >= 9 && strpos($rowPhone, $phone) !== false) return $index + 1;
            }
            
            return null;
            
        } catch (\Exception $e) {
            error_log('Error findLeadRow: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Actualiza columnas específicas de una fila conocida
     * @param int $row Número de fila (1-indexed)
     * @param array $data Mapa de Columna => Valor (ej: ['DNI' => '123', 'Estado' => 'Inscrito'])
     */
    public function updateLeadRow(int $row, array $data): bool
    {
        try {
            $sheetName = $this->config['sheets']['crm_gestion'];
            
            // 1. Obtener headers para saber índices
            $headersResponse = $this->service->spreadsheets_values->get(
                $this->spreadsheetId,
                $sheetName . '!1:1'
            );
            $headers = $headersResponse->getValues()[0] ?? [];
            
            // Normalizar headers mapa
            $headerMap = [];
            foreach ($headers as $idx => $h) {
                $norm = strtolower(trim($this->removeAccents($h)));
                $headerMap[$norm] = $idx;
            }
            
            // 2. Preparar batch updates
            $dataToUpdate = [];
            
            foreach ($data as $colName => $value) {
                $colNorm = strtolower(trim($this->removeAccents($colName)));
                
                // Mapeos comunes
                if ($colNorm === 'celular') $colNorm = 'telefono';
                if ($colNorm === 'email') $colNorm = 'correo';
                
                if (isset($headerMap[$colNorm])) {
                    $colIndex = $headerMap[$colNorm];
                    $colLetter = $this->indexToColumn($colIndex);
                    
                    $dataToUpdate[] = [
                        'range' => $sheetName . '!' . $colLetter . $row,
                        'values' => [[$value]]
                    ];
                }
            }
            
            if (empty($dataToUpdate)) return false;
            
            // 3. Ejecutar BatchUpdate
            $batchData = [];
            foreach ($dataToUpdate as $item) {
                $batchData[] = new ValueRange([
                    'range' => $item['range'],
                    'values' => $item['values']
                ]);
            }
            
            $body = new \Google\Service\Sheets\BatchUpdateValuesRequest([
                'valueInputOption' => 'USER_ENTERED',
                'data' => $batchData
            ]);
            
            $this->service->spreadsheets_values->batchUpdate($this->spreadsheetId, $body);
            
            return true;
            
        } catch (\Exception $e) {
            error_log('Error updateLeadRow: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Helper: Convierte índice 0-based a letra columna (0->A, 25->Z, 26->AA)
     */
    private function indexToColumn(int $index): string
    {
        $column = "";
        $index++;
        while ($index > 0) {
            $mod = ($index - 1) % 26;
            $column = chr(65 + $mod) . $column;
            $index = intval(($index - $mod) / 26);
        }
        return $column;
    }
}
