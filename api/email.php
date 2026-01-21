<?php
/**
 * SIG Posgrado UNAC - Email API
 * 
 * Endpoints para gestión de correo electrónico
 * Cuenta: posgrado.admision@unac.edu.pe
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

require_once dirname(__DIR__) . '/vendor/autoload.php';

use App\Services\GmailService;
use App\Services\GoogleSheetsService;

try {
    $gmail = new GmailService();
    $action = $_GET['action'] ?? 'inbox';
    
    // Endpoint para verificar estado de autorización
    if ($action === 'auth_status') {
        echo json_encode([
            'success' => true,
            'configured' => $gmail->isConfigured(),
            'authorized' => $gmail->isAuthorized(),
            'needsAuth' => $gmail->needsAuthorization(),
            'authUrl' => $gmail->isConfigured() && $gmail->needsAuthorization() ? 'api/gmail_auth.php' : null
        ]);
        exit;
    }
    
    // Verificar configuración
    if (!$gmail->isConfigured()) {
        throw new Exception('Gmail API no configurado. Falta oauth_credentials.json');
    }
    
    // Verificar autorización
    if ($gmail->needsAuthorization()) {
        echo json_encode([
            'success' => false,
            'needsAuth' => true,
            'authUrl' => 'api/gmail_auth.php',
            'message' => 'Necesita autorizar acceso a Gmail'
        ]);
        exit;
    }
    
    switch ($action) {
        case 'inbox':
            // GET: Lista de mensajes
            $maxResults = intval($_GET['max'] ?? 50);
            $labelId = $_GET['label'] ?? 'INBOX';
            $query = $_GET['q'] ?? '';
            
            $labelIds = $labelId ? [$labelId] : ['INBOX'];
            $messages = $gmail->getInbox($maxResults, $labelIds, $query);
            
            echo json_encode([
                'success' => true,
                'messages' => $messages,
                'count' => count($messages)
            ]);
            break;
            
        case 'message':
            // GET: Detalle de un mensaje
            $messageId = $_GET['id'] ?? '';
            if (empty($messageId)) {
                throw new Exception('ID de mensaje requerido');
            }
            
            $message = $gmail->getMessage($messageId);
            
            // Marcar como leído automáticamente al abrir
            if ($message && $message['isUnread']) {
                $gmail->markAsRead($messageId);
                $message['isUnread'] = false;
            }
            
            echo json_encode([
                'success' => true,
                'message' => $message
            ]);
            break;
            
        case 'attachment':
            // GET: Obtener un adjunto
            $messageId = $_GET['messageId'] ?? '';
            $attachmentId = $_GET['attachmentId'] ?? '';
            $mimeType = $_GET['mimeType'] ?? 'application/octet-stream';
            $filename = $_GET['filename'] ?? 'attachment';
            
            if (empty($messageId) || empty($attachmentId)) {
                throw new Exception('messageId y attachmentId requeridos');
            }
            
            $content = $gmail->getAttachment($messageId, $attachmentId);
            
            if (!$content) {
                throw new Exception('No se pudo obtener el adjunto');
            }
            
            // Servir el archivo directamente
            header('Content-Type: ' . $mimeType);
            header('Content-Disposition: inline; filename="' . $filename . '"');
            echo $content;
            exit;
            
        case 'attachment_base64':
            // GET: Obtener un adjunto como base64 (para mostrar en img src)
            $messageId = $_GET['messageId'] ?? '';
            $attachmentId = $_GET['attachmentId'] ?? '';
            $mimeType = $_GET['mimeType'] ?? 'image/jpeg';
            
            if (empty($messageId) || empty($attachmentId)) {
                throw new Exception('messageId y attachmentId requeridos');
            }
            
            $content = $gmail->getAttachment($messageId, $attachmentId);
            
            if (!$content) {
                echo json_encode(['success' => false, 'error' => 'No se pudo obtener']);
                exit;
            }
            
            // Devolver como data URL
            $base64 = base64_encode($content);
            echo json_encode([
                'success' => true,
                'dataUrl' => "data:{$mimeType};base64,{$base64}"
            ]);
            break;
            
        case 'reply':
            // POST: Enviar respuesta
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception('Método no permitido');
            }
            
            $data = json_decode(file_get_contents('php://input'), true);
            $messageId = $data['messageId'] ?? '';
            $body = $data['body'] ?? '';
            
            if (empty($messageId) || empty($body)) {
                throw new Exception('messageId y body son requeridos');
            }
            
            $success = $gmail->sendReply($messageId, $body);
            
            echo json_encode([
                'success' => $success,
                'message' => $success ? 'Respuesta enviada' : 'Error al enviar'
            ]);
            break;
            
        case 'send':
            // POST: Enviar nuevo correo
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception('Método no permitido');
            }
            
            $data = json_decode(file_get_contents('php://input'), true);
            $to = $data['to'] ?? '';
            $subject = $data['subject'] ?? '';
            $body = $data['body'] ?? '';
            
            if (empty($to) || empty($subject) || empty($body)) {
                throw new Exception('to, subject y body son requeridos');
            }
            
            $success = $gmail->sendEmail($to, $subject, $body);
            
            echo json_encode([
                'success' => $success,
                'message' => $success ? 'Correo enviado' : 'Error al enviar'
            ]);
            break;
            
        case 'labels':
            // GET: Lista de etiquetas
            $labels = $gmail->getLabels();
            
            echo json_encode([
                'success' => true,
                'labels' => $labels
            ]);
            break;
            
        case 'create_label':
            // POST: Crear nueva etiqueta
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception('Método no permitido');
            }
            
            $data = json_decode(file_get_contents('php://input'), true);
            $name = $data['name'] ?? '';
            $bgColor = $data['backgroundColor'] ?? null;
            $textColor = $data['textColor'] ?? null;
            
            if (empty($name)) {
                throw new Exception('name es requerido');
            }
            
            $label = $gmail->createLabel($name, $bgColor, $textColor);
            
            echo json_encode([
                'success' => $label !== null,
                'label' => $label
            ]);
            break;
            
        case 'apply_label':
            // POST: Aplicar etiqueta a mensaje
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception('Método no permitido');
            }
            
            $data = json_decode(file_get_contents('php://input'), true);
            $messageId = $data['messageId'] ?? '';
            $labelId = $data['labelId'] ?? '';
            
            if (empty($messageId) || empty($labelId)) {
                throw new Exception('messageId y labelId son requeridos');
            }
            
            $success = $gmail->applyLabel($messageId, $labelId);
            
            echo json_encode([
                'success' => $success
            ]);
            break;
            
        case 'remove_label':
            // POST: Remover etiqueta de mensaje
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception('Método no permitido');
            }
            
            $data = json_decode(file_get_contents('php://input'), true);
            $messageId = $data['messageId'] ?? '';
            $labelId = $data['labelId'] ?? '';
            
            if (empty($messageId) || empty($labelId)) {
                throw new Exception('messageId y labelId son requeridos');
            }
            
            $success = $gmail->removeLabel($messageId, $labelId);
            
            echo json_encode([
                'success' => $success
            ]);
            break;
            
        case 'mark_read':
            // POST: Marcar como leído
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception('Método no permitido');
            }
            
            $data = json_decode(file_get_contents('php://input'), true);
            $messageId = $data['messageId'] ?? '';
            
            if (empty($messageId)) {
                throw new Exception('messageId es requerido');
            }
            
            $success = $gmail->markAsRead($messageId);
            
            echo json_encode([
                'success' => $success
            ]);
            break;
            
        case 'mark_unread':
            // POST: Marcar como no leído
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception('Método no permitido');
            }
            
            $data = json_decode(file_get_contents('php://input'), true);
            $messageId = $data['messageId'] ?? '';
            
            if (empty($messageId)) {
                throw new Exception('messageId es requerido');
            }
            
            $success = $gmail->markAsUnread($messageId);
            
            echo json_encode([
                'success' => $success
            ]);
            break;
            
        case 'toggle_star':
            // POST: Alternar estrella
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception('Método no permitido');
            }
            
            $data = json_decode(file_get_contents('php://input'), true);
            $messageId = $data['messageId'] ?? '';
            $starred = $data['starred'] ?? true;
            
            if (empty($messageId)) {
                throw new Exception('messageId es requerido');
            }
            
            $success = $gmail->toggleStar($messageId, $starred);
            
            echo json_encode([
                'success' => $success
            ]);
            break;
            
        case 'search':
            // GET: Buscar mensajes
            $query = $_GET['q'] ?? '';
            $maxResults = intval($_GET['max'] ?? 20);
            
            if (empty($query)) {
                throw new Exception('Parámetro q es requerido');
            }
            
            $messages = $gmail->searchMessages($query, $maxResults);
            
            echo json_encode([
                'success' => true,
                'messages' => $messages,
                'count' => count($messages)
            ]);
            break;
            
        case 'stats':
            // GET: Estadísticas
            $stats = $gmail->getStats();
            
            echo json_encode([
                'success' => true,
                'stats' => $stats
            ]);
            break;
            
        case 'attachment':
            // GET: Descargar adjunto
            $messageId = $_GET['messageId'] ?? '';
            $attachmentId = $_GET['attachmentId'] ?? '';
            $filename = $_GET['filename'] ?? 'attachment';
            $mimeType = $_GET['mimeType'] ?? 'application/octet-stream';
            
            if (empty($messageId) || empty($attachmentId)) {
                throw new Exception('messageId y attachmentId son requeridos');
            }
            
            $content = $gmail->getAttachment($messageId, $attachmentId);
            
            if ($content === null) {
                throw new Exception('No se pudo obtener el adjunto');
            }
            
            // Cambiar headers para descarga de archivo
            header('Content-Type: ' . $mimeType);
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            header('Content-Length: ' . strlen($content));
            echo $content;
            exit;

        case 'save_to_crm':
            // POST: Guardar email en Google Sheets CRM
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception('Método no permitido');
            }
            
            $data = json_decode(file_get_contents('php://input'), true);
            $messageId = $data['messageId'] ?? '';
            $type = $data['type'] ?? 'CONSULTA'; // CONSULTA, VOUCHER, etc.
            
            if (empty($messageId)) {
                throw new Exception('messageId es requerido');
            }
            
            // 1. Obtener detalles del mensaje
            $message = $gmail->getMessage($messageId);
            if (!$message) {
                throw new Exception('Mensaje no encontrado');
            }
            
            // 2. Extraer datos para el CRM
            $fromName = $message['from']['name'] ?? '';
            $fromEmail = $message['from']['email'] ?? '';
            $subject = $message['subject'] ?? '';
            $date = date('d/m/Y H:i:s', strtotime($message['date'])); // Formato Sheets
            $bodyPreview = mb_substr($message['snippet'] ?? '', 0, 200) . '...';
            
            // 3. Preparar fila para Google Sheets
            // Asumimos columnas: [DNI, Nombres, Apellidos, Correo, Telefono, Programa, Fecha, Estado, Observacion]
            // Adaptar según estructura real de CRM_GESTION
            
            // Intentar inferir nombres y apellidos
            $parts = explode(' ', $fromName);
            $apellido = array_pop($parts);
            $nombre = implode(' ', $parts);
            
            $rowData = [
                '', // DNI (Desconocido)
                $nombre ?: 'Desconocido', // Nombres
                $apellido ?: '', // Apellidos
                $fromEmail, // Correo
                '', // Telefono
                '', // Programa
                $date, // Fecha Registro
                'NUEVO', // Estado
                "[$type] $subject - $bodyPreview" // Observación
            ];
            
            // 4. Guardar en Sheets
            $sheets = new GoogleSheetsService();
            if (!$sheets->isConfigured()) {
                throw new Exception('Google Sheets no configurado');
            }
            
            $success = $sheets->appendCrmRecord($rowData);
            
            if ($success) {
                // 5. Etiquetar email como guardado
                $labelName = 'CRM_GUARDADO';
                // Verificar si existe la etiqueta, si no crearla (simplificado: asumimos que se gestiona o se intenta crear)
                // Para este paso, simplemente intentaremos aplicar una etiqueta visual si ya existe o el usuario la creó.
                // Podríamos buscar la etiqueta ID primero.
                
                $labels = $gmail->getLabels();
                $crmLabelId = null;
                foreach ($labels as $label) {
                    if ($label['name'] === $labelName) {
                        $crmLabelId = $label['id'];
                        break;
                    }
                }
                
                if (!$crmLabelId) {
                    // Crear etiqueta si no existe
                    $newLabel = $gmail->createLabel($labelName, '#000000', '#FFFFFF');
                    $crmLabelId = $newLabel['id'] ?? null;
                }
                
                if ($crmLabelId) {
                    $gmail->applyLabel($messageId, $crmLabelId);
                }
            }
            
            echo json_encode([
                'success' => $success,
                'message' => $success ? 'Guardado en CRM exitosamente' : 'Error al guardar en Sheets'
            ]);
            break;
            
        case 'analyze_inbox':
            // POST: Analizar bandeja de entrada
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception('Método no permitido');
            }
            
            $analyzer = new \App\Services\EmailAnalyzerService();
            $sheets = new GoogleSheetsService();
            
            // 1. Obtener correos recientes no leídos (o todos los recientes)
            // Filtramos por asunto para ser más eficientes
            $query = 'subject:voucher OR subject:"constancia de pago" OR subject:inscripcion OR subject:inscripción -label:CRM_ANALIZADO';
            $messages = $gmail->searchMessages($query, 10); // Límite 10 para no saturar
            
            $results = [
                'processed' => 0,
                'updated' => 0,
                'created' => 0,
                'details' => []
            ];
            
            foreach ($messages as $msgPreview) {
                // Obtener detalle completo
                $fullMsg = $gmail->getMessage($msgPreview['id']);
                if (!$fullMsg) continue;
                
                // 2. Analizar contenido
                $analysis = $analyzer->analyzeMessage($fullMsg);
                
                if (!empty($analysis['data']['dni'])) {
                    // Datos extraídos
                    $dni = $analysis['data']['dni'];
                    $nombre = $analysis['data']['nombres'] ?? '';
                    $celular = $analysis['data']['celular'] ?? '';
                    $especialidad = $analysis['data']['especialidad'] ?? '';
                    
                    // 3. Buscar en Sheets
                    $rowIndex = $sheets->findLeadRow($dni, $fullMsg['from']['email'], $celular);
                    
                    $action = '';
                    $status = '';
                    
                    if ($rowIndex) {
                        // ACTUALIZAR EXISTENTE
                        // Construir la cadena de observación, preservando lo que haya (si quisiéramos leer primero, pero append es seguro para no borrar)
                        // Para simplificar, sobrescribimos 'Observaciones' con el nuevo evento
                        $updateData = [
                            'Observaciones' => "Auto-Análisis: Pago/Inscripción detectado. Programa: $especialidad. Cel: $celular"
                        ];
            
                        $sheets->updateLeadRow($rowIndex, $updateData);
                        $action = 'Actualizado fila ' . $rowIndex;
                        $results['updated']++;
                        
                    } else {
                        // CREAR NUEVO
                        $fecha = date('d/m/Y H:i:s');
                        $newRow = [
                            $dni, // DNI
                            $nombre, // Nombres
                            '', // Apellidos (difícil separar con certeza absoluta)
                            $fullMsg['from']['email'], // Correo
                            $celular, // Telefono
                            $especialidad, // Programa
                            $fecha, // Fecha Registro
                            'NUEVO', // Estado
                            "Auto-Creado desde Email" // Observacion
                        ];
                        
                        $sheets->appendCrmRecord($newRow);
                        $action = 'Creado nuevo lead';
                        $results['created']++;
                    }
                    
                    // 4. Etiquetar en Gmail para no repetir
                    $labelName = 'CRM_ANALIZADO';
                    $labels = $gmail->getLabels();
                    $labelId = null;
                    foreach ($labels as $l) {
                        if ($l['name'] === $labelName) $labelId = $l['id'];
                    }
                    if (!$labelId) {
                        $newLabel = $gmail->createLabel($labelName, '#6622CC', '#FFFFFF');
                        $labelId = $newLabel['id'] ?? null;
                    }
                    
                    if ($labelId) {
                        $gmail->applyLabel($fullMsg['id'], $labelId);
                    }
                    
                    // Etiqueta visual de tipo (Voucher)
                    if ($analysis['type'] === 'VOUCHER') {
                        // Lógica similar para etiqueta visual 'Voucher de pago'
                        // ...
                        $voucherLabelName = 'Voucher de Pago';
                         $voucherLabelId = null;
                        foreach ($labels as $l) {
                            if ($l['name'] === $voucherLabelName) $voucherLabelId = $l['id'];
                        }
                         if (!$voucherLabelId) {
                            $newVoucherLabel = $gmail->createLabel($voucherLabelName, '#16a765', '#FFFFFF');
                            $voucherLabelId = $newVoucherLabel['id'] ?? null;
                        }
                        if ($voucherLabelId) {
                            $gmail->applyLabel($fullMsg['id'], $voucherLabelId);
                        }
                    }

                    $results['details'][] = [
                        'subject' => $fullMsg['subject'],
                        'dni' => $dni,
                        'action' => $action
                    ];
                    $results['processed']++;
                }
            }
            
            echo json_encode([
                'success' => true,
                'results' => $results
            ]);
            break;

        case 'send_confirmation':
            // POST: Enviar correo de confirmación de inscripción
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception('Método no permitido');
            }
            
            $input = json_decode(file_get_contents('php://input'), true);
            $to = $input['to'] ?? '';
            $nombre = $input['nombre'] ?? 'Postulante';
            $programa = $input['programa'] ?? 'la Maestría';
            
            if (empty($to)) {
                throw new Exception('Correo destino requerido');
            }
            
            // Template de confirmación
            $subject = "Confirmación de Registro - $programa";
            
            $body = "Estimado/a $nombre,\n\n";
            $body .= "Confirmamos la recepción de su pago y su registro exitoso en el sistema ✅.\n\n";
            $body .= "⚠️ Siguiente paso: Por favor, proceda con el envío de su carpeta de postulante para continuar con el proceso.\n\n";
            $body .= "Para cualquier duda, estamos a su disposición en el 912594832.\n\n";
            $body .= "Atentamente,\n\n";
            $body .= "Oficina de Admisión\n";
            $body .= "Escuela de Posgrado UNAC\n";
            $body .= "posgrado.admision@unac.edu.pe";
            
            // Enviar correo
            $success = $gmail->sendEmail($to, $subject, $body);
            
            echo json_encode([
                'success' => $success,
                'message' => $success ? "Confirmación enviada a $to" : 'Error al enviar'
            ]);
            break;

        case 'send_bulk_confirmation':
            // POST: Enviar confirmación masiva a todos los PAGO_INSCRIPCION
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception('Método no permitido');
            }
            
            // Leer cache de emails
            $cacheFile = dirname(__DIR__) . '/data/emails_cache.json';
            if (!file_exists($cacheFile)) {
                throw new Exception('Cache no existe');
            }
            
            $emails = json_decode(file_get_contents($cacheFile), true) ?? [];
            $sent = 0;
            $failed = 0;
            $details = [];
            
            foreach ($emails as $email) {
                // Solo procesar PAGO_INSCRIPCION no confirmados
                if ($email['classification'] !== 'PAGO_INSCRIPCION') continue;
                if (!empty($email['confirmation_sent'])) continue;
                
                $to = $email['from_email'] ?? '';
                if (empty($to)) continue;
                
                // Extraer datos del body
                $body = $email['body'] ?? '';
                $nombre = 'Postulante';
                $programa = 'la Maestría';
                
                // Intentar extraer nombre
                if (preg_match('/(?:nombre[s]?\s*y\s*apellido[s]?)\s*[:\.\-]*\s*([A-Za-záéíóúñÁÉÍÓÚÑ\s]+?)(?=\s*(?:dni|con|•|\d|$))/i', $body, $m)) {
                    $nombre = trim($m[1]);
                }
                
                // Intentar extraer programa
                if (preg_match('/(?:maestr[ií]a|especialidad|programa)\s*(?:en|de)?\s*[:\.\-]*\s*([A-Za-záéíóúñÁÉÍÓÚÑ\s,\-]+?)(?=\s*(?:celular|tel|dni|quedo|$))/i', $body, $m)) {
                    $programa = trim($m[1]);
                }
                
                // Crear mensaje
                $subject = "Confirmación de Registro - $programa";
                $msgBody = "Estimado/a $nombre,\n\n";
                $msgBody .= "Confirmamos la recepción de su pago y su registro exitoso en el sistema ✅.\n\n";
                $msgBody .= "⚠️ Siguiente paso: Por favor, proceda con el envío de su carpeta de postulante.\n\n";
                $msgBody .= "Para dudas: 912594832\n\n";
                $msgBody .= "Atentamente,\nOficina de Admisión - Posgrado UNAC";
                
                try {
                    $success = $gmail->sendEmail($to, $subject, $msgBody);
                    if ($success) {
                        $sent++;
                        $details[] = ['to' => $to, 'status' => 'sent'];
                    } else {
                        $failed++;
                        $details[] = ['to' => $to, 'status' => 'failed'];
                    }
                } catch (Exception $e) {
                    $failed++;
                    $details[] = ['to' => $to, 'status' => 'error', 'error' => $e->getMessage()];
                }
            }
            
            echo json_encode([
                'success' => true,
                'sent' => $sent,
                'failed' => $failed,
                'details' => $details
            ]);
            break;

        default:
            throw new Exception('Acción no válida: ' . $action);
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
