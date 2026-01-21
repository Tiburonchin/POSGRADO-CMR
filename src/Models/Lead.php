<?php
/**
 * SIG Posgrado UNAC - Lead Model
 * 
 * Modelo que representa un prospecto/alumno con lógica de negocio
 * Incluye cálculo de semáforo y generación de enlaces
 */

namespace App\Models;

class Lead
{
    // Datos de origen (inmutables)
    public string $dni;
    public string $nombre;
    public string $apellidos;
    public string $telefono;
    public string $correo;
    public string $unidad;
    public string $programa;
    public string $detallePrograma;
    public ?\DateTime $fechaRegistro;
    
    // Datos CRM (operativos)
    public ?string $estado;
    public ?string $asesor;
    public ?\DateTime $ultimoContacto;
    public ?\DateTime $proximaAccion;
    public ?string $notas;
    public ?bool $confirmacionCarpeta;
    public bool $hasCrm;

    private array $config;

    /**
     * Crea una instancia de Lead desde un array de datos
     * @param array $data Datos del lead (fusionados de Sheets)
     * @return Lead
     */
    public static function fromArray(array $data): self
    {
        $lead = new self();
        
        // Datos de origen
        $lead->dni = $data['dni'] ?? '';
        $lead->nombre = self::titleCase($data['nombre'] ?? $data['nombres'] ?? '');
        $lead->apellidos = self::titleCase($data['apellidos'] ?? $data['apellido'] ?? '');
        $lead->telefono = self::sanitizePhone($data['telefono'] ?? $data['celular'] ?? '');
        $lead->correo = strtolower(trim($data['correo'] ?? $data['email'] ?? ''));
        $lead->unidad = strtoupper(trim($data['unidad'] ?? $data['facultad'] ?? ''));
        $lead->programa = $data['programa'] ?? '';
        $lead->detallePrograma = $data['detalle_programa'] ?? $data['programa_detalle'] ?? '';
        $lead->fechaRegistro = self::parseDate($data['fecha_registro'] ?? $data['timestamp'] ?? '');
        
        // Datos CRM
        $lead->estado = $data['estado_actual'] ?? $data['estado'] ?? 'NUEVO';
        $lead->asesor = $data['asesor'] ?? null;
        $lead->ultimoContacto = self::parseDate($data['ultimo_contacto'] ?? '');
        $lead->proximaAccion = self::parseDate($data['proxima_accion'] ?? '');
        $lead->notas = $data['notas'] ?? null;
        $lead->confirmacionCarpeta = ($data['confirmacion_carpeta'] ?? '') === 'TRUE';
        $lead->hasCrm = $data['has_crm'] ?? false;
        
        $lead->config = require dirname(__DIR__, 2) . '/config/app.php';
        
        return $lead;
    }

    /**
     * Obtiene el nombre completo formateado
     */
    public function getNombreCompleto(): string
    {
        return trim($this->nombre . ' ' . $this->apellidos);
    }

    /**
     * Calcula el color del semáforo de atención
     * 🔴 ROJO: Estado NUEVO y registro > 48h
     * 🟡 AMARILLO: Estado SEGUIMIENTO y sin contacto > 7 días
     * 🟢 VERDE: Matriculado o contacto reciente
     * 
     * @return string Color del semáforo (red, yellow, green)
     */
    public function getSemaforoColor(): string
    {
        $now = new \DateTime();
        
        // Verde si está matriculado
        if ($this->estado === 'MATRICULADO') {
            return 'green';
        }
        
        // Calcular horas desde registro
        if ($this->fechaRegistro) {
            $horasDesdeRegistro = ($now->getTimestamp() - $this->fechaRegistro->getTimestamp()) / 3600;
            
            // Rojo si es NUEVO y han pasado más de 48 horas
            if ($this->estado === 'NUEVO' && $horasDesdeRegistro > 48) {
                return 'red';
            }
        }
        
        // Calcular días desde último contacto
        if ($this->ultimoContacto) {
            $diasDesdeContacto = ($now->getTimestamp() - $this->ultimoContacto->getTimestamp()) / 86400;
            
            // Amarillo si está en seguimiento y sin contacto > 7 días
            if (in_array($this->estado, ['SEGUIMIENTO', 'CONTACTADO']) && $diasDesdeContacto > 7) {
                return 'yellow';
            }
            
            // Verde si hay contacto reciente (< 24h)
            if ($diasDesdeContacto < 1) {
                return 'green';
            }
        }
        
        // Nuevo sin procesar aún (dentro de 48h)
        if ($this->estado === 'NUEVO') {
            return 'blue';
        }
        
        // Default: amarillo para estados intermedios
        return 'yellow';
    }

    /**
     * Obtiene la configuración visual del semáforo
     */
    public function getSemaforoConfig(): array
    {
        $colors = [
            'red' => [
                'bg' => 'bg-red-100',
                'border' => 'border-red-500',
                'text' => 'text-red-700',
                'icon' => 'exclamation-circle',
                'label' => 'Urgente'
            ],
            'yellow' => [
                'bg' => 'bg-yellow-100',
                'border' => 'border-yellow-500',
                'text' => 'text-yellow-700',
                'icon' => 'clock',
                'label' => 'Seguimiento'
            ],
            'green' => [
                'bg' => 'bg-green-100',
                'border' => 'border-green-500',
                'text' => 'text-green-700',
                'icon' => 'check-circle',
                'label' => 'Al día'
            ],
            'blue' => [
                'bg' => 'bg-blue-100',
                'border' => 'border-blue-500',
                'text' => 'text-blue-700',
                'icon' => 'sparkles',
                'label' => 'Nuevo'
            ]
        ];

        return $colors[$this->getSemaforoColor()] ?? $colors['yellow'];
    }

    /**
     * Obtiene la configuración visual del estado CRM
     */
    public function getEstadoConfig(): array
    {
        $estados = $this->config['crm_estados'] ?? [];
        $estado = $this->estado ?? 'NUEVO';
        
        if (isset($estados[$estado])) {
            return $estados[$estado];
        }
        
        return [
            'label' => $estado,
            'color' => '#6B7280',
            'icon' => 'question-mark-circle'
        ];
    }

    /**
     * Genera enlace de WhatsApp con mensaje personalizado
     * @param string $templateType Tipo de template (primer_contacto, seguimiento, bienvenida)
     * @return string URL completa de wa.me
     */
    public function getWhatsAppLink(string $templateType = 'primer_contacto'): string
    {
        $helper = new \App\Helpers\WhatsAppLinker();
        return $helper->generateLink($this, $templateType);
    }

    /**
     * Genera enlace al brochure correspondiente
     * @return string URL del brochure o string vacío
     */
    public function getBrochureLink(): string
    {
        $baseUrl = $this->config['base_url'] ?? '';
        $fileName = $this->generateBrochureFileName();
        
        $filePath = dirname(__DIR__, 2) . '/assets/brochures/' . $fileName . '.pdf';
        
        if (file_exists($filePath)) {
            return $baseUrl . '/assets/brochures/' . $fileName . '.pdf';
        }
        
        return '';
    }

    /**
     * Genera el nombre de archivo de brochure basado en programa
     */
    private function generateBrochureFileName(): string
    {
        $unidad = strtoupper(preg_replace('/[^A-Za-z]/', '', $this->unidad));
        $programa = strtoupper(preg_replace('/[^A-Za-z]/', '', $this->programa));
        
        return $unidad . '_' . $programa;
    }

    /**
     * Obtiene tiempo transcurrido desde registro en formato legible
     */
    public function getTiempoDesdeRegistro(): string
    {
        if (!$this->fechaRegistro) {
            return 'Sin fecha';
        }

        $now = new \DateTime();
        $diff = $now->diff($this->fechaRegistro);

        if ($diff->days == 0) {
            if ($diff->h == 0) {
                return 'Hace ' . $diff->i . ' min';
            }
            return 'Hace ' . $diff->h . ' horas';
        } elseif ($diff->days == 1) {
            return 'Ayer';
        } elseif ($diff->days < 7) {
            return 'Hace ' . $diff->days . ' días';
        } else {
            return $this->fechaRegistro->format('d/m/Y');
        }
    }

    /**
     * Convierte a array para serialización
     */
    public function toArray(): array
    {
        return [
            'dni' => $this->dni,
            'nombre' => $this->nombre,
            'apellidos' => $this->apellidos,
            'nombre_completo' => $this->getNombreCompleto(),
            'telefono' => $this->telefono,
            'correo' => $this->correo,
            'unidad' => $this->unidad,
            'programa' => $this->programa,
            'detalle_programa' => $this->detallePrograma,
            'fecha_registro' => $this->fechaRegistro?->format('Y-m-d H:i:s'),
            'estado' => $this->estado,
            'asesor' => $this->asesor,
            'ultimo_contacto' => $this->ultimoContacto?->format('Y-m-d H:i:s'),
            'proxima_accion' => $this->proximaAccion?->format('Y-m-d'),
            'notas' => $this->notas,
            'confirmacion_carpeta' => $this->confirmacionCarpeta,
            'semaforo' => $this->getSemaforoColor(),
            'tiempo_registro' => $this->getTiempoDesdeRegistro(),
        ];
    }

    // === HELPERS ESTÁTICOS ===

    /**
     * Convierte string a Title Case
     */
    private static function titleCase(string $str): string
    {
        return mb_convert_case(mb_strtolower(trim($str)), MB_CASE_TITLE, 'UTF-8');
    }

    /**
     * Sanitiza número de teléfono para formato peruano
     */
    private static function sanitizePhone(string $phone): string
    {
        // Eliminar todo excepto números
        $phone = preg_replace('/[^0-9]/', '', $phone);
        
        // Si empieza con 51, quitarlo
        if (str_starts_with($phone, '51') && strlen($phone) > 9) {
            $phone = substr($phone, 2);
        }
        
        // Si empieza con 9 y tiene 9 dígitos, es válido
        if (str_starts_with($phone, '9') && strlen($phone) === 9) {
            return $phone;
        }
        
        return $phone;
    }

    /**
     * Parsea fecha desde múltiples formatos
     */
    private static function parseDate(string $dateStr): ?\DateTime
    {
        if (empty($dateStr)) {
            return null;
        }

        $formats = [
            'Y-m-d H:i:s',
            'Y-m-d\TH:i:s',
            'd/m/Y H:i:s',
            'd/m/Y',
            'Y-m-d',
            'm/d/Y H:i:s',
            'm/d/Y',
        ];

        foreach ($formats as $format) {
            $date = \DateTime::createFromFormat($format, $dateStr);
            if ($date !== false) {
                return $date;
            }
        }

        // Intentar con strtotime como fallback
        $timestamp = strtotime($dateStr);
        if ($timestamp !== false) {
            return (new \DateTime())->setTimestamp($timestamp);
        }

        return null;
    }
}
