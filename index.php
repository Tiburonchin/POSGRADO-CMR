<?php
/**
 * SIG Posgrado UNAC - Punto de Entrada Único
 * 
 * Router simple MVC sin frameworks pesados
 * Maneja todas las rutas de la aplicación
 */

// Habilitar reporte de errores en desarrollo
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Definir constantes de ruta
define('ROOT_PATH', __DIR__);
define('CONFIG_PATH', ROOT_PATH . '/config');
define('SRC_PATH', ROOT_PATH . '/src');
define('TEMPLATES_PATH', ROOT_PATH . '/templates');
define('CACHE_PATH', ROOT_PATH . '/cache');
define('ASSETS_PATH', ROOT_PATH . '/assets');

// Autoloader de Composer
if (file_exists(ROOT_PATH . '/vendor/autoload.php')) {
    require ROOT_PATH . '/vendor/autoload.php';
}

// Cargar configuración
$config = require CONFIG_PATH . '/app.php';
date_default_timezone_set($config['timezone']);

// Obtener la ruta solicitada
$requestUri = $_SERVER['REQUEST_URI'] ?? '/';
$basePath = dirname($_SERVER['SCRIPT_NAME']);
$path = str_replace($basePath, '', $requestUri);
$path = strtok($path, '?'); // Remover query string
$path = trim($path, '/');

// Si no hay path, redirigir a dashboard
if (empty($path)) {
    $path = 'dashboard';
}

// Parsear la ruta
$segments = explode('/', $path);
$page = $segments[0] ?? 'dashboard';
$action = $segments[1] ?? 'index';
$id = $segments[2] ?? null;

// Definir rutas disponibles
$routes = [
    'dashboard' => 'dashboard.php',
    'crm' => 'crm_list.php',
    'whatsapp' => 'whatsapp_crm.php',
    'lead' => 'lead_detail.php',
    'drive' => 'drive_gallery.php',
    'catalogo' => 'catalogo.php',
    'login' => 'login.php',
    'api' => null, // Manejado aparte
];

// Manejar rutas de API
if ($page === 'api') {
    header('Content-Type: application/json');
    handleApiRequest($action, $id, $config);
    exit;
}

// Verificar si la ruta existe
if (!isset($routes[$page])) {
    http_response_code(404);
    $page = 'dashboard'; // Fallback a dashboard
}

// Variables disponibles para las vistas
$viewData = [
    'config' => $config,
    'currentPage' => $page,
    'action' => $action,
    'id' => $id,
    'baseUrl' => $config['base_url'],
];

// Obtener datos según la página
switch ($page) {
    case 'dashboard':
        $viewData['pageTitle'] = 'Dashboard';
        $viewData['pageIcon'] = 'home';
        break;
        
    case 'crm':
        $viewData['pageTitle'] = 'CRM - Gestión de Admisión';
        $viewData['pageIcon'] = 'users';
        break;
        
    case 'lead':
        $viewData['pageTitle'] = 'Detalle del Prospecto';
        $viewData['pageIcon'] = 'user';
        $viewData['leadId'] = $id;
        break;
        
    case 'drive':
        $viewData['pageTitle'] = 'DAM - Galería Multimedia';
        $viewData['pageIcon'] = 'photograph';
        break;
        
    case 'catalogo':
        $viewData['pageTitle'] = 'Catálogo de Programas';
        $viewData['pageIcon'] = 'book-open';
        break;
        
    case 'whatsapp':
        $viewData['pageTitle'] = 'WhatsApp CRM';
        $viewData['pageIcon'] = 'chat';
        break;
}

// Renderizar la página
extract($viewData);
require TEMPLATES_PATH . '/layout.php';

/**
 * Manejador de rutas API (AJAX)
 */
function handleApiRequest(string $action, ?string $id, array $config): void
{
    switch ($action) {
        case 'leads':
            // Obtener leads (con o sin caché)
            $cacheFile = CACHE_PATH . '/leads_data.json';
            $useCaché = isset($_GET['fresh']) ? false : true;
            
            if ($useCaché && file_exists($cacheFile)) {
                $data = json_decode(file_get_contents($cacheFile), true);
                if (isset($data['updated_at'])) {
                    $updatedAt = strtotime($data['updated_at']);
                    if ((time() - $updatedAt) < $config['cache']['ttl']) {
                        echo json_encode($data);
                        return;
                    }
                }
            }
            
            // Si no hay caché válido, devolver datos de demostración
            echo json_encode(getDemoLeads());
            break;
            
        case 'lead':
            if ($id) {
                // Buscar lead específico
                $leads = getDemoLeads()['leads'];
                $found = array_filter($leads, fn($l) => $l['dni'] === $id);
                echo json_encode(array_values($found)[0] ?? null);
            }
            break;
            
        case 'drive':
            // API de Drive con múltiples acciones
            handleDriveApi($id, $config);
            break;
            
        case 'drive-folders':
            // Listar solo carpetas
            handleDriveFolders($_GET['parent'] ?? null, $config);
            break;
            
        case 'drive-upload':
            // Subir archivo
            handleDriveUpload($config);
            break;
            
        case 'drive-delete':
            // Eliminar archivo
            handleDriveDelete($id, $config);
            break;
            
        case 'stats':
            // Estadísticas para el dashboard
            echo json_encode(getDemoStats());
            break;
            
        case 'sheets-leads':
            // Obtener leads desde Google Sheets (datos reales)
            handleSheetsLeads($config);
            break;
            
        case 'lead-update':
            // Actualizar datos de un lead
            handleLeadUpdate($config);
            break;
            
        case 'brochures':
            // Listar brochures de Drive
            handleBrochures($config);
            break;
            
        case 'filters':
            // Obtener facultades y programas únicos para filtros
            handleFilters($config);
            break;
            
        default:
            echo json_encode(['error' => 'Acción no encontrada']);
    }
}

/**
 * Datos de demostración para leads
 */
function getDemoLeads(): array
{
    return [
        'updated_at' => date('Y-m-d H:i:s'),
        'count' => 8,
        'leads' => [
            [
                'dni' => '12345678',
                'nombre' => 'María Elena',
                'apellidos' => 'García Rodríguez',
                'telefono' => '987654321',
                'correo' => 'maria.garcia@email.com',
                'unidad' => 'FCS',
                'programa' => 'Maestría',
                'detalle_programa' => 'Maestría en Salud Pública',
                'fecha_registro' => date('Y-m-d H:i:s', strtotime('-2 hours')),
                'estado' => 'NUEVO',
                'asesor' => null,
                'semaforo' => 'blue',
            ],
            [
                'dni' => '23456789',
                'nombre' => 'Carlos Alberto',
                'apellidos' => 'López Mendoza',
                'telefono' => '912345678',
                'correo' => 'carlos.lopez@email.com',
                'unidad' => 'FIEE',
                'programa' => 'Maestría',
                'detalle_programa' => 'Maestría en Ingeniería Electrónica',
                'fecha_registro' => date('Y-m-d H:i:s', strtotime('-3 days')),
                'estado' => 'NUEVO',
                'asesor' => null,
                'semaforo' => 'red',
            ],
            [
                'dni' => '34567890',
                'nombre' => 'Ana Lucía',
                'apellidos' => 'Fernández Torres',
                'telefono' => '923456789',
                'correo' => 'ana.fernandez@email.com',
                'unidad' => 'FCE',
                'programa' => 'Doctorado',
                'detalle_programa' => 'Doctorado en Economía',
                'fecha_registro' => date('Y-m-d H:i:s', strtotime('-1 week')),
                'estado' => 'SEGUIMIENTO',
                'asesor' => 'Juan Pérez',
                'ultimo_contacto' => date('Y-m-d H:i:s', strtotime('-8 days')),
                'semaforo' => 'yellow',
            ],
            [
                'dni' => '45678901',
                'nombre' => 'Roberto',
                'apellidos' => 'Sánchez Vargas',
                'telefono' => '934567890',
                'correo' => 'roberto.sanchez@email.com',
                'unidad' => 'FIIS',
                'programa' => 'Maestría',
                'detalle_programa' => 'Maestría en Ingeniería Industrial',
                'fecha_registro' => date('Y-m-d H:i:s', strtotime('-2 weeks')),
                'estado' => 'INTERESADO',
                'asesor' => 'María Gómez',
                'ultimo_contacto' => date('Y-m-d H:i:s', strtotime('-1 day')),
                'semaforo' => 'green',
            ],
            [
                'dni' => '56789012',
                'nombre' => 'Patricia',
                'apellidos' => 'Huamán Quispe',
                'telefono' => '945678901',
                'correo' => 'patricia.huaman@email.com',
                'unidad' => 'FCS',
                'programa' => 'Segunda Especialidad',
                'detalle_programa' => 'Especialidad en Enfermería Oncológica',
                'fecha_registro' => date('Y-m-d H:i:s', strtotime('-3 weeks')),
                'estado' => 'MATRICULADO',
                'asesor' => 'Juan Pérez',
                'semaforo' => 'green',
            ],
            [
                'dni' => '67890123',
                'nombre' => 'Luis Fernando',
                'apellidos' => 'Castillo Ramos',
                'telefono' => '956789012',
                'correo' => 'luis.castillo@email.com',
                'unidad' => 'FIQ',
                'programa' => 'Maestría',
                'detalle_programa' => 'Maestría en Ingeniería Química',
                'fecha_registro' => date('Y-m-d H:i:s', strtotime('-5 days')),
                'estado' => 'CONTACTADO',
                'asesor' => 'María Gómez',
                'ultimo_contacto' => date('Y-m-d H:i:s', strtotime('-4 days')),
                'semaforo' => 'yellow',
            ],
            [
                'dni' => '78901234',
                'nombre' => 'Claudia',
                'apellidos' => 'Morales Díaz',
                'telefono' => '967890123',
                'correo' => 'claudia.morales@email.com',
                'unidad' => 'FCA',
                'programa' => 'Maestría',
                'detalle_programa' => 'Maestría en Administración',
                'fecha_registro' => date('Y-m-d H:i:s', strtotime('-1 day')),
                'estado' => 'NUEVO',
                'asesor' => null,
                'semaforo' => 'blue',
            ],
            [
                'dni' => '89012345',
                'nombre' => 'Jorge',
                'apellidos' => 'Vásquez Pinto',
                'telefono' => '978901234',
                'correo' => 'jorge.vasquez@email.com',
                'unidad' => 'FIPA',
                'programa' => 'Doctorado',
                'detalle_programa' => 'Doctorado en Ingeniería Pesquera',
                'fecha_registro' => date('Y-m-d H:i:s', strtotime('-4 days')),
                'estado' => 'BAJA',
                'asesor' => 'Juan Pérez',
                'notas' => 'No está interesado por el momento. Volver a contactar en 2026.',
                'semaforo' => 'red',
            ],
        ]
    ];
}

/**
 * Estadísticas de demostración
 */
function getDemoStats(): array
{
    return [
        'total_leads' => 8,
        'nuevos_hoy' => 2,
        'en_seguimiento' => 3,
        'matriculados' => 1,
        'urgentes' => 1,
        'por_facultad' => [
            'FCS' => 2,
            'FIEE' => 1,
            'FCE' => 1,
            'FIIS' => 1,
            'FIQ' => 1,
            'FCA' => 1,
            'FIPA' => 1,
        ],
        'por_estado' => [
            'NUEVO' => 3,
            'CONTACTADO' => 1,
            'SEGUIMIENTO' => 1,
            'INTERESADO' => 1,
            'MATRICULADO' => 1,
            'BAJA' => 1,
        ]
    ];
}

/**
 * API de Drive - Listar archivos y carpetas
 */
function handleDriveApi(?string $folderId, array $config): void
{
    try {
        $driveService = new \App\Services\GoogleDriveService();
        
        if (!$driveService->isConfigured()) {
            echo json_encode([
                'success' => false,
                'error' => 'Google Drive no está configurado. Revisa credentials.json y .env'
            ]);
            return;
        }
        
        // Obtener carpeta actual (de query param o root)
        $currentFolder = $_GET['folder'] ?? $folderId ?? null;
        
        // Listar archivos y carpetas
        $files = $driveService->listFiles($currentFolder);
        $folders = $driveService->listFolders($currentFolder);
        
        echo json_encode([
            'success' => true,
            'currentFolder' => $currentFolder,
            'folders' => $folders,
            'files' => $files,
            'breadcrumb' => [] // TODO: Implementar breadcrumb
        ]);
        
    } catch (\Exception $e) {
        echo json_encode([
            'success' => false,
            'error' => $e->getMessage()
        ]);
    }
}

/**
 * API de Drive - Listar solo carpetas (para navegación)
 */
function handleDriveFolders(?string $parentId, array $config): void
{
    try {
        $driveService = new \App\Services\GoogleDriveService();
        
        if (!$driveService->isConfigured()) {
            echo json_encode(['success' => false, 'error' => 'No configurado']);
            return;
        }
        
        $folders = $driveService->listFolders($parentId);
        
        echo json_encode([
            'success' => true,
            'folders' => $folders
        ]);
        
    } catch (\Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
}

/**
 * API de Drive - Subir archivo
 */
function handleDriveUpload(array $config): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        echo json_encode(['success' => false, 'error' => 'Método no permitido']);
        return;
    }
    
    if (!isset($_FILES['file'])) {
        echo json_encode(['success' => false, 'error' => 'No se recibió archivo']);
        return;
    }
    
    try {
        $driveService = new \App\Services\GoogleDriveService();
        
        if (!$driveService->isConfigured()) {
            echo json_encode(['success' => false, 'error' => 'No configurado']);
            return;
        }
        
        $file = $_FILES['file'];
        $folderId = $_POST['folderId'] ?? null;
        
        $result = $driveService->uploadFile(
            $file['tmp_name'],
            $file['name'],
            $folderId
        );
        
        if ($result) {
            echo json_encode([
                'success' => true,
                'message' => 'Archivo subido correctamente',
                'file' => $result
            ]);
        } else {
            echo json_encode(['success' => false, 'error' => 'Error al subir archivo']);
        }
        
    } catch (\Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
}

/**
 * API de Drive - Eliminar archivo
 */
function handleDriveDelete(?string $fileId, array $config): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' && $_SERVER['REQUEST_METHOD'] !== 'DELETE') {
        echo json_encode(['success' => false, 'error' => 'Método no permitido']);
        return;
    }
    
    if (!$fileId) {
        echo json_encode(['success' => false, 'error' => 'ID de archivo requerido']);
        return;
    }
    
    try {
        $driveService = new \App\Services\GoogleDriveService();
        
        if (!$driveService->isConfigured()) {
            echo json_encode(['success' => false, 'error' => 'No configurado']);
            return;
        }
        
        $result = $driveService->deleteFile($fileId);
        
        if ($result) {
            echo json_encode([
                'success' => true,
                'message' => 'Archivo eliminado correctamente'
            ]);
        } else {
            echo json_encode(['success' => false, 'error' => 'Error al eliminar archivo']);
        }
        
    } catch (\Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
}

/**
 * API - Obtener leads desde Google Sheets (datos reales)
 */
function handleSheetsLeads(array $config): void
{
    try {
        $sheetsService = new \App\Services\GoogleSheetsService();
        
        if (!$sheetsService->isConfigured()) {
            echo json_encode([
                'success' => false,
                'error' => 'Google Sheets no está configurado. Verifica credentials.json y .env'
            ]);
            return;
        }
        
        // Obtener leads directamente del CRM_LEADS (que ya contiene toda la información)
        $leads = $sheetsService->getCrmLeadsDirect();
        
        // Calcular semáforo para cada lead
        $leadsWithSemaforo = array_map(function($lead) use ($config) {
            $lead['semaforo'] = calculateSemaforo($lead, $config);
            // Normalizar el estado
            $lead['estado'] = $lead['estado_crm'] ?? $lead['estado_actual'] ?? $lead['estado'] ?? 'NUEVO';
            return $lead;
        }, $leads);
        
        echo json_encode([
            'success' => count($leadsWithSemaforo) > 0, // Solo true si hay datos
            'count' => count($leadsWithSemaforo),
            'leads' => $leadsWithSemaforo,
            'updated_at' => date('Y-m-d H:i:s')
        ]);
        
    } catch (\Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
}

/**
 * API - Actualizar datos de un lead en CRM
 */
function handleLeadUpdate(array $config): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        echo json_encode(['success' => false, 'error' => 'Método no permitido']);
        return;
    }
    
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($input['dni'])) {
        echo json_encode(['success' => false, 'error' => 'DNI requerido']);
        return;
    }
    
    $dni = $input['dni'];
    $data = $input['data'] ?? [];
    
    try {
        $sheetsService = new \App\Services\GoogleSheetsService();
        
        if (!$sheetsService->isConfigured()) {
            echo json_encode(['success' => false, 'error' => 'Sheets no configurado']);
            return;
        }
        
        $updated = false;
        $errors = [];
        
        // AUTO-CREACIÓN: Asegurar que el lead existe en CRM antes de actualizar
        if (!$sheetsService->ensureLeadInCrm($dni)) {
            echo json_encode(['success' => false, 'error' => 'No se pudo crear el registro en CRM para este lead.']);
            return;
        }
        
        // Actualizar cada campo proporcionado
        foreach ($data as $campo => $valor) {
            $result = $sheetsService->updateLeadField($dni, $campo, $valor);
            if ($result) {
                $updated = true;
            } else {
                $errors[] = "No se pudo actualizar '$campo'";
            }
        }
        
        if ($updated) {
            echo json_encode([
                'success' => true,
                'message' => 'Lead actualizado correctamente',
                'errors' => $errors
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'error' => 'No se pudo actualizar ningún campo',
                'details' => $errors
            ]);
        }
        
    } catch (\Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
}

/**
 * API - Listar brochures de Drive (PDFs de la carpeta de brochures)
 */
function handleBrochures(array $config): void
{
    try {
        $driveService = new \App\Services\GoogleDriveService();
        
        if (!$driveService->isConfigured()) {
            echo json_encode(['success' => false, 'error' => 'Drive no configurado']);
            return;
        }
        
        // Buscar PDFs en la carpeta de Drive
        $files = $driveService->listFiles(null, 100);
        
        // Filtrar solo PDFs (brochures)
        $brochures = array_filter($files, function($file) {
            return strpos($file['mimeType'] ?? '', 'pdf') !== false ||
                   stripos($file['name'] ?? '', 'brochure') !== false ||
                   stripos($file['name'] ?? '', 'folleto') !== false;
        });
        
        echo json_encode([
            'success' => true,
            'brochures' => array_values($brochures)
        ]);
        
    } catch (\Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
}

/**
 * API - Obtener filtros dinámicos (facultades y programas únicos)
 */
function handleFilters(array $config): void
{
    try {
        $sheetsService = new \App\Services\GoogleSheetsService();
        
        if (!$sheetsService->isConfigured()) {
            // Retornar filtros estáticos de config
            echo json_encode([
                'success' => true,
                'unidades' => array_keys($config['unidades'] ?? []),
                'programas' => [],
                'source' => 'config'
            ]);
            return;
        }
        
        // Obtener leads y extraer valores únicos
        $leads = $sheetsService->getMergedLeads();
        
        $unidades = [];
        $programas = [];
        $detalles = [];
        
        foreach ($leads as $lead) {
            // Unidades/Facultades
            $unidad = trim($lead['unidad'] ?? '');
            if ($unidad && !in_array($unidad, $unidades)) {
                $unidades[] = $unidad;
            }
            
            // Programas (Maestría, Doctorado, etc.)
            $programa = trim($lead['programa'] ?? '');
            if ($programa && !in_array($programa, $programas)) {
                $programas[] = $programa;
            }
            
            // Detalle del programa
            $detalle = trim($lead['detalle_programa'] ?? $lead['detalle programa'] ?? '');
            if ($detalle && !in_array($detalle, $detalles)) {
                $detalles[] = $detalle;
            }
        }
        
        sort($unidades);
        sort($programas);
        sort($detalles);
        
        echo json_encode([
            'success' => true,
            'unidades' => $unidades,
            'programas' => $programas,
            'detalles' => $detalles,
            'source' => 'sheets'
        ]);
        
    } catch (\Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
}

/**
 * Calcula el semáforo de atención basado en tiempo sin contacto
 */
function calculateSemaforo(array $lead, array $config): string
{
    $estado = $lead['estado_actual'] ?? $lead['estado'] ?? 'NUEVO';
    
    // Si está matriculado o dado de baja, verde/rojo respectivamente
    if ($estado === 'MATRICULADO') return 'green';
    if ($estado === 'BAJA') return 'red';
    
    // Si es nuevo, azul
    if ($estado === 'NUEVO') return 'blue';
    
    // Calcular tiempo desde último contacto
    $ultimoContacto = $lead['ultima_actualizacion'] ?? $lead['fecha_registro'] ?? null;
    
    if (!$ultimoContacto) {
        return 'yellow';
    }
    
    $timestamp = strtotime($ultimoContacto);
    if (!$timestamp) {
        return 'yellow';
    }
    
    $horasSinContacto = (time() - $timestamp) / 3600;
    
    // Aplicar reglas del semáforo
    if ($horasSinContacto > ($config['semaforo']['rojo'] ?? 48)) {
        return 'red';
    } elseif ($horasSinContacto > 24) {
        return 'yellow';
    }
    
    return 'green';
}
