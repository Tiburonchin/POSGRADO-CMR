<?php
/**
 * SIG Posgrado UNAC - Google Drive Service
 * 
 * Servicio para conexión con Google Drive API v3
 * Maneja listado, búsqueda, subida y generación de enlaces públicos
 */

namespace App\Services;

use Google\Client;
use Google\Service\Drive;
use Google\Service\Drive\DriveFile;

class GoogleDriveService
{
    private Client $client;
    private Drive $service;
    private string $rootFolderId;
    private array $config;
    private string $cacheFile;

    public function __construct()
    {
        $this->config = require dirname(__DIR__, 2) . '/config/app.php';
        $this->rootFolderId = $this->config['google']['drive_folder_id'];
        $this->cacheFile = $this->config['cache']['path'] . '/drive_index.json';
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
            $this->service = new Drive($this->client);
        }
    }

    /**
     * Verifica si el servicio está configurado correctamente
     */
    public function isConfigured(): bool
    {
        return !empty($this->rootFolderId) && 
               file_exists($this->config['google']['credentials_path']);
    }

    /**
     * Lista archivos de una carpeta con thumbnails
     * @param string|null $folderId ID de carpeta (null = carpeta raíz)
     * @param int $pageSize Cantidad de archivos por página
     * @return array Lista de archivos
     */
    public function listFiles(?string $folderId = null, int $pageSize = 50): array
    {
        $folderId = $folderId ?? $this->rootFolderId;
        
        $query = "'{$folderId}' in parents and trashed = false";
        
        $optParams = [
            'q' => $query,
            'pageSize' => $pageSize,
            'fields' => 'files(id, name, mimeType, thumbnailLink, webViewLink, webContentLink, createdTime, size, parents)',
            'orderBy' => 'createdTime desc'
        ];

        try {
            $results = $this->service->files->listFiles($optParams);
            return $this->formatFilesList($results->getFiles());
        } catch (\Exception $e) {
            error_log('Error listing Drive files: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Lista solo carpetas (para navegación)
     * @param string|null $folderId ID de carpeta padre
     * @return array Lista de carpetas
     */
    public function listFolders(?string $folderId = null): array
    {
        $folderId = $folderId ?? $this->rootFolderId;
        
        $query = "'{$folderId}' in parents and mimeType = 'application/vnd.google-apps.folder' and trashed = false";
        
        $optParams = [
            'q' => $query,
            'pageSize' => 100,
            'fields' => 'files(id, name, createdTime)',
            'orderBy' => 'name'
        ];

        try {
            $results = $this->service->files->listFiles($optParams);
            return $this->formatFoldersList($results->getFiles());
        } catch (\Exception $e) {
            error_log('Error listing Drive folders: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Lista solo imágenes y videos (para galería multimedia)
     * @param string|null $folderId ID de carpeta
     * @return array Lista de archivos multimedia
     */
    public function listMedia(?string $folderId = null): array
    {
        $folderId = $folderId ?? $this->rootFolderId;
        
        $query = "'{$folderId}' in parents and trashed = false and (mimeType contains 'image/' or mimeType contains 'video/')";
        
        $optParams = [
            'q' => $query,
            'pageSize' => 100,
            'fields' => 'files(id, name, mimeType, thumbnailLink, webViewLink, webContentLink, createdTime, size)',
            'orderBy' => 'createdTime desc'
        ];

        try {
            $results = $this->service->files->listFiles($optParams);
            return $this->formatFilesList($results->getFiles());
        } catch (\Exception $e) {
            error_log('Error listing Drive media: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Construye índice local para búsqueda rápida (recursivo)
     * @param string|null $folderId Carpeta inicial
     * @param string $path Ruta actual
     * @return array Índice completo de archivos
     */
    public function buildIndex(?string $folderId = null, string $path = ''): array
    {
        $folderId = $folderId ?? $this->rootFolderId;
        $index = [];

        // Obtener archivos de la carpeta actual
        $files = $this->listFiles($folderId, 100);
        foreach ($files as $file) {
            $file['path'] = $path;
            $index[] = $file;
        }

        // Obtener subcarpetas y recursivamente indexar
        $folders = $this->listFolders($folderId);
        foreach ($folders as $folder) {
            $subPath = $path ? $path . '/' . $folder['name'] : $folder['name'];
            $subIndex = $this->buildIndex($folder['id'], $subPath);
            $index = array_merge($index, $subIndex);
        }

        return $index;
    }

    /**
     * Guarda índice en caché local
     * @return bool Éxito
     */
    public function saveIndexToCache(): bool
    {
        $index = $this->buildIndex();
        $cacheData = [
            'updated_at' => date('Y-m-d H:i:s'),
            'count' => count($index),
            'files' => $index
        ];

        $dir = dirname($this->cacheFile);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        return file_put_contents($this->cacheFile, json_encode($cacheData, JSON_PRETTY_PRINT)) !== false;
    }

    /**
     * Obtiene índice desde caché
     * @return array|null Índice cacheado o null si no existe
     */
    public function getIndexFromCache(): ?array
    {
        if (!file_exists($this->cacheFile)) {
            return null;
        }

        $data = json_decode(file_get_contents($this->cacheFile), true);
        
        // Verificar TTL
        if (isset($data['updated_at'])) {
            $updatedAt = strtotime($data['updated_at']);
            $ttl = $this->config['cache']['ttl'];
            
            if ((time() - $updatedAt) > $ttl) {
                return null; // Caché expirado
            }
        }

        return $data;
    }

    /**
     * Busca archivos en el índice local
     * @param string $query Término de búsqueda
     * @param array $filters Filtros opcionales (type, folder)
     * @return array Resultados de búsqueda
     */
    public function search(string $query, array $filters = []): array
    {
        $cache = $this->getIndexFromCache();
        
        if (!$cache) {
            // Reconstruir caché si no existe o expiró
            $this->saveIndexToCache();
            $cache = $this->getIndexFromCache();
        }

        $files = $cache['files'] ?? [];
        $query = strtolower($query);
        $results = [];

        foreach ($files as $file) {
            // Filtrar por nombre
            if (!empty($query) && stripos($file['name'], $query) === false && 
                stripos($file['path'] ?? '', $query) === false) {
                continue;
            }

            // Filtrar por tipo
            if (!empty($filters['type'])) {
                $isImage = strpos($file['mimeType'], 'image/') !== false;
                $isVideo = strpos($file['mimeType'], 'video/') !== false;
                
                if ($filters['type'] === 'image' && !$isImage) continue;
                if ($filters['type'] === 'video' && !$isVideo) continue;
            }

            // Filtrar por carpeta/facultad
            if (!empty($filters['folder']) && 
                stripos($file['path'] ?? '', $filters['folder']) === false) {
                continue;
            }

            $results[] = $file;
        }

        return $results;
    }

    /**
     * Sube un archivo a Drive
     * @param string $filePath Ruta local del archivo
     * @param string $fileName Nombre del archivo
     * @param string|null $folderId Carpeta destino
     * @return array|null Información del archivo subido
     */
    public function uploadFile(string $filePath, string $fileName, ?string $folderId = null): ?array
    {
        $folderId = $folderId ?? $this->rootFolderId;

        $fileMetadata = new DriveFile([
            'name' => $fileName,
            'parents' => [$folderId]
        ]);

        $content = file_get_contents($filePath);
        $mimeType = mime_content_type($filePath);

        try {
            $file = $this->service->files->create($fileMetadata, [
                'data' => $content,
                'mimeType' => $mimeType,
                'uploadType' => 'multipart',
                'fields' => 'id, name, webViewLink, thumbnailLink'
            ]);

            return [
                'id' => $file->getId(),
                'name' => $file->getName(),
                'webViewLink' => $file->getWebViewLink(),
                'thumbnailLink' => $file->getThumbnailLink()
            ];
        } catch (\Exception $e) {
            error_log('Error uploading to Drive: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Genera enlace público para un archivo
     * @param string $fileId ID del archivo
     * @return string|null URL pública
     */
    public function getPublicLink(string $fileId): ?string
    {
        try {
            // Crear permiso público de lectura
            $permission = new \Google\Service\Drive\Permission([
                'type' => 'anyone',
                'role' => 'reader'
            ]);

            $this->service->permissions->create($fileId, $permission);

            // Obtener enlace
            $file = $this->service->files->get($fileId, ['fields' => 'webViewLink']);
            return $file->getWebViewLink();
        } catch (\Exception $e) {
            error_log('Error creating public link: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Elimina un archivo de Drive
     * @param string $fileId ID del archivo a eliminar
     * @return bool Éxito de la operación
     */
    public function deleteFile(string $fileId): bool
    {
        try {
            $this->service->files->delete($fileId);
            return true;
        } catch (\Exception $e) {
            error_log('Error deleting Drive file: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Crea una nueva carpeta en Drive
     * @param string $folderName Nombre de la carpeta
     * @param string|null $parentId ID de la carpeta padre
     * @return array|null Información de la carpeta creada
     */
    public function createFolder(string $folderName, ?string $parentId = null): ?array
    {
        $parentId = $parentId ?? $this->rootFolderId;

        $folderMetadata = new DriveFile([
            'name' => $folderName,
            'mimeType' => 'application/vnd.google-apps.folder',
            'parents' => [$parentId]
        ]);

        try {
            $folder = $this->service->files->create($folderMetadata, [
                'fields' => 'id, name, webViewLink'
            ]);

            return [
                'id' => $folder->getId(),
                'name' => $folder->getName(),
                'webViewLink' => $folder->getWebViewLink()
            ];
        } catch (\Exception $e) {
            error_log('Error creating Drive folder: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Formatea lista de archivos de la API
     */
    private function formatFilesList(array $files): array
    {
        $formatted = [];
        foreach ($files as $file) {
            $fileId = $file->getId();
            $mimeType = $file->getMimeType();
            $isImage = strpos($mimeType, 'image/') !== false;
            $isVideo = strpos($mimeType, 'video/') !== false;
            
            // Generar thumbnail público (no requiere autenticación)
            // Formato: https://drive.google.com/thumbnail?id=FILE_ID&sz=w400
            $publicThumbnail = null;
            if ($isImage || $isVideo) {
                $publicThumbnail = "https://drive.google.com/thumbnail?id={$fileId}&sz=w400";
            }
            
            // URL para vista previa de alta calidad
            $previewUrl = $isImage ? "https://drive.google.com/uc?id={$fileId}" : null;
            
            $formatted[] = [
                'id' => $fileId,
                'name' => $file->getName(),
                'mimeType' => $mimeType,
                'thumbnailLink' => $publicThumbnail ?? $file->getThumbnailLink(),
                'webViewLink' => $file->getWebViewLink(),
                'webContentLink' => $file->getWebContentLink(),
                'previewUrl' => $previewUrl,
                'createdTime' => $file->getCreatedTime(),
                'size' => $file->getSize(),
                'isImage' => $isImage,
                'isVideo' => $isVideo,
            ];
        }
        return $formatted;
    }

    /**
     * Formatea lista de carpetas de la API
     */
    private function formatFoldersList(array $folders): array
    {
        $formatted = [];
        foreach ($folders as $folder) {
            $formatted[] = [
                'id' => $folder->getId(),
                'name' => $folder->getName(),
                'createdTime' => $folder->getCreatedTime(),
            ];
        }
        return $formatted;
    }
}
