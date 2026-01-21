<?php
/**
 * SIG Posgrado UNAC - MediaFile Model
 * 
 * Modelo que representa un archivo de Google Drive
 */

namespace App\Models;

class MediaFile
{
    public string $id;
    public string $name;
    public string $mimeType;
    public ?string $thumbnailLink;
    public ?string $webViewLink;
    public ?string $webContentLink;
    public ?string $path;
    public ?\DateTime $createdTime;
    public ?int $size;
    public bool $isImage;
    public bool $isVideo;

    /**
     * Crea una instancia desde array de datos de Drive API
     */
    public static function fromArray(array $data): self
    {
        $file = new self();
        
        $file->id = $data['id'] ?? '';
        $file->name = $data['name'] ?? '';
        $file->mimeType = $data['mimeType'] ?? '';
        $file->thumbnailLink = $data['thumbnailLink'] ?? null;
        $file->webViewLink = $data['webViewLink'] ?? null;
        $file->webContentLink = $data['webContentLink'] ?? null;
        $file->path = $data['path'] ?? null;
        $file->size = isset($data['size']) ? (int)$data['size'] : null;
        $file->isImage = $data['isImage'] ?? (strpos($file->mimeType, 'image/') !== false);
        $file->isVideo = $data['isVideo'] ?? (strpos($file->mimeType, 'video/') !== false);
        
        if (!empty($data['createdTime'])) {
            $file->createdTime = new \DateTime($data['createdTime']);
        }
        
        return $file;
    }

    /**
     * Obtiene la extensión del archivo
     */
    public function getExtension(): string
    {
        return pathinfo($this->name, PATHINFO_EXTENSION);
    }

    /**
     * Obtiene el nombre sin extensión
     */
    public function getBaseName(): string
    {
        return pathinfo($this->name, PATHINFO_FILENAME);
    }

    /**
     * Obtiene el tamaño formateado
     */
    public function getFormattedSize(): string
    {
        if ($this->size === null) {
            return 'N/A';
        }

        $units = ['B', 'KB', 'MB', 'GB'];
        $size = $this->size;
        $unit = 0;

        while ($size >= 1024 && $unit < count($units) - 1) {
            $size /= 1024;
            $unit++;
        }

        return round($size, 2) . ' ' . $units[$unit];
    }

    /**
     * Obtiene icono según tipo de archivo
     */
    public function getIcon(): string
    {
        if ($this->isImage) return 'photograph';
        if ($this->isVideo) return 'film';
        
        $extension = strtolower($this->getExtension());
        
        return match($extension) {
            'pdf' => 'document-text',
            'doc', 'docx' => 'document',
            'xls', 'xlsx' => 'table',
            'ppt', 'pptx' => 'presentation-chart-bar',
            default => 'document'
        };
    }

    /**
     * Obtiene thumbnail optimizado o placeholder
     */
    public function getThumbnail(): string
    {
        if ($this->thumbnailLink) {
            // Aumentar tamaño del thumbnail
            return str_replace('=s220', '=s400', $this->thumbnailLink);
        }
        
        // Placeholder según tipo
        if ($this->isVideo) {
            return '/assets/img/video-placeholder.png';
        }
        
        return '/assets/img/file-placeholder.png';
    }

    /**
     * Obtiene fecha formateada
     */
    public function getFormattedDate(): string
    {
        if (!$this->createdTime) {
            return 'Sin fecha';
        }
        
        return $this->createdTime->format('d/m/Y');
    }

    /**
     * Extrae facultad del path
     */
    public function getFacultad(): ?string
    {
        if (!$this->path) {
            return null;
        }

        $parts = explode('/', $this->path);
        foreach ($parts as $part) {
            if (preg_match('/^(FCS|FIEE|FCE|FIPA|FIIS|FIQ|FCA|FCC)/', $part, $matches)) {
                return $matches[1];
            }
        }
        
        return null;
    }

    /**
     * Convierte a array para serialización JSON
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'mimeType' => $this->mimeType,
            'thumbnailLink' => $this->getThumbnail(),
            'webViewLink' => $this->webViewLink,
            'webContentLink' => $this->webContentLink,
            'path' => $this->path,
            'size' => $this->getFormattedSize(),
            'createdTime' => $this->getFormattedDate(),
            'isImage' => $this->isImage,
            'isVideo' => $this->isVideo,
            'icon' => $this->getIcon(),
            'facultad' => $this->getFacultad(),
        ];
    }
}
