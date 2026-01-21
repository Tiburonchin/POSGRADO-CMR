<?php
/**
 * Google Drive API Endpoint
 * 
 * Maneja listado de archivos, carpetas y descarga
 */

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../src/Services/GoogleDriveService.php';

use App\Services\GoogleDriveService;

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

try {
    $driveService = new GoogleDriveService();
    
    // Verificar si está configurado
    if (!$driveService->isConfigured()) {
        echo json_encode([
            'success' => false,
            'error' => 'Google Drive no está configurado. Verifica el archivo .env y las credenciales.',
            'files' => [],
            'folders' => []
        ]);
        exit;
    }
    
    $action = $_GET['action'] ?? 'list';
    $folderId = $_GET['folder'] ?? null;
    
    switch ($action) {
        case 'list':
            // Listar archivos y carpetas de una ubicación
            $files = $driveService->listFiles($folderId);
            $folders = $driveService->listFolders($folderId);
            
            echo json_encode([
                'success' => true,
                'files' => $files,
                'folders' => $folders,
                'currentFolder' => $folderId
            ]);
            break;
            
        case 'media':
            // Solo imágenes y videos
            $files = $driveService->listMedia($folderId);
            
            echo json_encode([
                'success' => true,
                'files' => $files
            ]);
            break;
            
        case 'search':
            $query = $_GET['q'] ?? '';
            $type = $_GET['type'] ?? '';
            
            $results = $driveService->search($query, [
                'type' => $type,
                'folder' => $_GET['folder'] ?? ''
            ]);
            
            echo json_encode([
                'success' => true,
                'files' => $results,
                'query' => $query
            ]);
            break;
            
        case 'download':
            // Generar enlace de descarga directa
            $fileId = $_GET['fileId'] ?? null;
            if (!$fileId) {
                throw new Exception('Se requiere fileId');
            }
            
            $link = $driveService->getPublicLink($fileId);
            
            echo json_encode([
                'success' => true,
                'downloadLink' => $link,
                'directLink' => "https://drive.google.com/uc?export=download&id={$fileId}"
            ]);
            break;
            
        case 'refresh':
            // Reconstruir índice de caché
            $success = $driveService->saveIndexToCache();
            
            echo json_encode([
                'success' => $success,
                'message' => $success ? 'Índice actualizado' : 'Error actualizando índice'
            ]);
            break;
            
        default:
            echo json_encode([
                'success' => false,
                'error' => 'Acción no reconocida'
            ]);
    }
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'files' => [],
        'folders' => []
    ]);
}
