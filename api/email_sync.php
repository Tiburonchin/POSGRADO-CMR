<?php
/**
 * Email Sync API
 * 
 * Sincroniza correos de Gmail a un archivo JSON local
 * para procesamiento offline y entrenamiento de IA.
 */

header('Content-Type: application/json');

require_once dirname(__DIR__) . '/vendor/autoload.php';

use App\Services\GmailService;

$dataDir = dirname(__DIR__) . '/data';
$cacheFile = $dataDir . '/emails_cache.json';

try {
    $action = $_GET['action'] ?? 'sync';
    $gmail = new GmailService();
    
    if (!$gmail->isAuthorized()) {
        throw new Exception('Gmail no autorizado');
    }
    
    switch ($action) {
        case 'sync':
            // Sincronizar correos a JSON
            $maxResults = intval($_GET['max'] ?? 100);
            
            // Obtener correos de Gmail
            $messages = $gmail->getInbox($maxResults, ['INBOX'], '');
            
            // Cargar cache existente
            $existingData = [];
            if (file_exists($cacheFile)) {
                $existingData = json_decode(file_get_contents($cacheFile), true) ?? [];
            }
            
            // Indexar existentes por ID
            $existingById = [];
            foreach ($existingData as $item) {
                $existingById[$item['id']] = $item;
            }
            
            // Procesar nuevos/actualizar
            $newCount = 0;
            foreach ($messages as $msg) {
                $id = $msg['id'];
                
                if (!isset($existingById[$id])) {
                    // Nuevo correo - agregar con clasificación inicial vacía
                    $existingById[$id] = [
                        'id' => $id,
                        'subject' => $msg['subject'] ?? '',
                        'body' => $msg['bodyText'] ?? $msg['snippet'] ?? '',
                        'snippet' => $msg['snippet'] ?? '',
                        'from_email' => $msg['from']['email'] ?? '',
                        'from_name' => $msg['from']['name'] ?? '',
                        'date' => $msg['date'] ?? '',
                        'timestamp' => $msg['internalDate'] ?? '',
                        'labels' => $msg['labelIds'] ?? [],
                        'classification' => '', // Para ML
                        'confidence' => 0,
                        'manually_verified' => false
                    ];
                    $newCount++;
                }
            }
            
            // Guardar
            $allData = array_values($existingById);
            file_put_contents($cacheFile, json_encode($allData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
            
            echo json_encode([
                'success' => true,
                'total' => count($allData),
                'new' => $newCount,
                'file' => $cacheFile
            ]);
            break;
            
        case 'get_cache':
            // Devolver datos del cache
            if (!file_exists($cacheFile)) {
                echo json_encode(['success' => true, 'emails' => []]);
                exit;
            }
            
            $data = json_decode(file_get_contents($cacheFile), true) ?? [];
            echo json_encode(['success' => true, 'emails' => $data, 'count' => count($data)]);
            break;
            
        case 'update_classification':
            // Actualizar clasificación manual de un email
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception('Método no permitido');
            }
            
            $input = json_decode(file_get_contents('php://input'), true);
            $emailId = $input['id'] ?? '';
            $classification = $input['classification'] ?? '';
            
            if (empty($emailId) || empty($classification)) {
                throw new Exception('ID y clasificación requeridos');
            }
            
            $data = json_decode(file_get_contents($cacheFile), true) ?? [];
            $found = false;
            
            foreach ($data as &$item) {
                if ($item['id'] === $emailId) {
                    $item['classification'] = strtoupper($classification);
                    $item['manually_verified'] = true;
                    $found = true;
                    break;
                }
            }
            
            if (!$found) {
                throw new Exception('Email no encontrado en cache');
            }
            
            file_put_contents($cacheFile, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
            
            echo json_encode(['success' => true, 'message' => 'Clasificación actualizada']);
            break;
            
        case 'auto_label':
            // Pre-etiquetar automáticamente para datos de entrenamiento
            if (!file_exists($cacheFile)) {
                throw new Exception('Cache no existe. Sincroniza primero.');
            }
            
            $data = json_decode(file_get_contents($cacheFile), true) ?? [];
            $labeled = 0;
            
            // CATEGORÍAS ACTUALIZADAS
            // 1. PAGO_INSCRIPCION: Vouchers + Inscripciones (son lo mismo)
            $pagoInscripcionKw = ['voucher', 'comprobante', 'pago', 'deposito', 'depósito', 
                'transferencia', 'constancia de pago', 'envío de voucher', 'envio de voucher',
                'comprobante de pago', 'inscripcion', 'inscripción', 'matricula', 'matrícula',
                'proceso de admision', 'admisión', 'datos solicitados'];
            
            // 2. CONSULTA: Preguntas y solicitudes de información
            $consultaKw = ['información', 'informacion', 'consulta', 'pregunta', 'quisiera saber',
                'ayuda', 'requisitos', 'como puedo', 'cómo puedo', 'cuanto cuesta', 'cuando inicia'];
            
            // 3. SGD: Sistema de Gestión Documental
            $sgdKw = ['sgd', 'memorando', 'oficio', 'resolución', 'tramite documentario'];
            
            // 4. SPAM
            $spamKw = ['unsubscribe', 'newsletter', 'promoción', 'oferta especial', 'noreply', 'no-reply'];
            
            foreach ($data as &$item) {
                if (!empty($item['classification'])) continue;
                
                $text = strtolower($item['subject'] . ' ' . $item['body']);
                $from = strtolower($item['from_email'] ?? '');
                
                // Detectar SPAM primero
                $isSpam = false;
                foreach ($spamKw as $kw) {
                    if (strpos($text, $kw) !== false || strpos($from, $kw) !== false) {
                        $isSpam = true; break;
                    }
                }
                
                // Detectar SGD
                $isSgd = false;
                foreach ($sgdKw as $kw) {
                    if (strpos($text, $kw) !== false) {
                        $isSgd = true; break;
                    }
                }
                
                // Detectar PAGO_INSCRIPCION
                $isPago = false;
                foreach ($pagoInscripcionKw as $kw) {
                    if (strpos($text, $kw) !== false) {
                        $isPago = true; break;
                    }
                }
                
                // Detectar CONSULTA
                $isConsulta = false;
                foreach ($consultaKw as $kw) {
                    if (strpos($text, $kw) !== false) {
                        $isConsulta = true; break;
                    }
                }
                
                // Clasificar por prioridad
                if ($isSpam) {
                    $item['classification'] = 'SPAM';
                } elseif ($isSgd) {
                    $item['classification'] = 'SGD';
                } elseif ($isPago) {
                    $item['classification'] = 'PAGO_INSCRIPCION';
                } elseif ($isConsulta) {
                    $item['classification'] = 'CONSULTA';
                } else {
                    $item['classification'] = 'OTRO';
                }
                $labeled++;
            }
            
            file_put_contents($cacheFile, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
            
            echo json_encode(['success' => true, 'labeled' => $labeled]);
            break;
            
        case 'classify':
            // Clasificar un email usando el modelo Python
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception('Método no permitido');
            }
            
            $input = json_decode(file_get_contents('php://input'), true);
            $text = $input['text'] ?? '';
            
            if (empty($text)) {
                throw new Exception('Texto requerido');
            }
            
            // Llamar a Python
            $pythonScript = dirname(__DIR__) . '/scripts/ml/classify.py';
            $modelPath = dirname(__DIR__) . '/models/email_classifier.pkl';
            
            if (!file_exists($modelPath)) {
                throw new Exception('Modelo no entrenado. Ejecuta train_model.py primero.');
            }
            
            // Escapar texto para línea de comandos
            $escapedText = escapeshellarg($text);
            // Usar venv Python
            $pythonBin = dirname(__DIR__) . '/venv/Scripts/python.exe';
            if (!file_exists($pythonBin)) $pythonBin = 'python'; // Fallback
            $cmd = "\"$pythonBin\" \"$pythonScript\" $escapedText 2>&1";
            
            $output = shell_exec($cmd);
            $result = json_decode($output, true);
            
            if (!$result) {
                throw new Exception('Error al clasificar: ' . $output);
            }
            
            echo json_encode([
                'success' => true,
                'prediction' => $result['prediction'] ?? 'DESCONOCIDO',
                'confidence' => $result['confidence'] ?? 0
            ]);
            break;
            
        case 'run_script':
            // Ejecutar script de Python (preprocess o train)
            $script = $_GET['script'] ?? '';
            $scriptsDir = dirname(__DIR__) . '/scripts/ml';
            
            $allowed = [
                'preprocess' => $scriptsDir . '/preprocess.py',
                'train' => $scriptsDir . '/train_model.py'
            ];
            
            if (!isset($allowed[$script])) {
                throw new Exception('Script no permitido');
            }
            
            $scriptPath = $allowed[$script];
            
            if (!file_exists($scriptPath)) {
                throw new Exception('Script no encontrado: ' . $scriptPath);
            }
            
            // Ejecutar Python (usar venv)
            $pythonBin = dirname(__DIR__) . '/venv/Scripts/python.exe';
            if (!file_exists($pythonBin)) $pythonBin = 'python'; // Fallback
            $cmd = "\"$pythonBin\" \"$scriptPath\" 2>&1";
            $output = shell_exec($cmd);
            
            echo json_encode([
                'success' => true,
                'script' => $script,
                'output' => $output
            ]);
            break;

        default:
            throw new Exception('Acción no válida');
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
