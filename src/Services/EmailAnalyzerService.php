<?php
/**
 * SIG Posgrado UNAC - Email Analyzer Service (v2)
 * 
 * CATEGORÍAS DE CORREO:
 * 1. PAGO_INSCRIPCION - Vouchers, comprobantes, pagos de inscripción (son lo mismo)
 * 2. CONSULTA - Solicita información, necesita ayuda con un proceso
 * 3. SGD - Sistema de Gestión Documental (correos internos)
 * 4. SPAM - Publicidad, correos no solicitados
 * 5. OTRO - Cualquier otro tipo
 */

namespace App\Services;

class EmailAnalyzerService
{
    // =====================================================
    // CATEGORÍAS Y PALABRAS CLAVE
    // =====================================================
    
    // PAGO_INSCRIPCION: Vouchers, comprobantes, pagos (todo es inscripción)
    private array $pagoInscripcionKeywords = [
        // Voucher / Comprobante
        'voucher', 'comprobante', 'comprobante de pago', 'constancia de pago',
        'envío de voucher', 'envio de voucher', 'envío del voucher',
        'envío de comprobante', 'envio de comprobante',
        // Pago
        'pago', 'deposito', 'depósito', 'transferencia', 'operación bancaria',
        'abono', 'he realizado el pago',
        // Inscripción
        'inscripcion', 'inscripción', 'matricula', 'matrícula',
        'proceso de admision', 'proceso de admisión',
        // Datos de inscripción
        'datos solicitados', 'envío mis datos', 'adjunto mis datos'
    ];
    
    // CONSULTA: Preguntas, solicitud de información
    private array $consultaKeywords = [
        'información', 'informacion', 'consulta', 'pregunta',
        'quisiera saber', 'deseo saber', 'me gustaría saber',
        'podría informarme', 'podria informarme',
        'ayuda', 'orientación', 'orientacion',
        'cuando inicia', 'cuándo inicia', 'cuanto cuesta', 'cuánto cuesta',
        'requisitos', 'como puedo', 'cómo puedo',
        'necesito información', 'solicito información'
    ];
    
    // SGD: Sistema de Gestión Documental
    private array $sgdKeywords = [
        'sgd', 'sistema de gestión documental', 'sistema de gestion documental',
        'documento oficial', 'memorando', 'oficio', 'resolución',
        'carta', 'informe', 'acta', 'expediente',
        'trámite documentario', 'tramite documentario'
    ];
    
    // SPAM: Publicidad, no solicitado
    private array $spamKeywords = [
        'unsubscribe', 'suscripción', 'newsletter', 'promoción',
        'oferta especial', 'gana dinero', 'felicitaciones has ganado',
        'click aquí', 'haz clic aquí', 'enlace directo',
        'no-reply', 'noreply', 'automated', 'automatic reply'
    ];

    /**
     * Analiza un mensaje y extrae datos estructurados
     */
    public function analyzeMessage(array $message): array
    {
        $subject = $message['subject'] ?? '';
        $body = $message['bodyText'] ?? $message['snippet'] ?? '';
        $from = $message['from']['email'] ?? '';
        
        $fullText = $subject . ' ' . $body;
        
        // Clasificar tipo
        $type = $this->classifyType($subject, $body, $from);
        
        // Extraer datos siempre
        $data = $this->extractData($fullText);
        
        return [
            'messageId' => $message['id'],
            'type' => $type,
            'data' => $data,
            'isAnalyzed' => true,
            'processedAt' => date('Y-m-d H:i:s')
        ];
    }

    /**
     * Clasifica el tipo de correo
     */
    private function classifyType(string $subject, string $body, string $from): string
    {
        $text = mb_strtolower($subject . ' ' . $body);
        $from = mb_strtolower($from);
        
        // Prioridad 1: SPAM (detectar primero para filtrar)
        foreach ($this->spamKeywords as $keyword) {
            if (strpos($text, $keyword) !== false) {
                return 'SPAM';
            }
        }
        
        // Prioridad 2: SGD (correos internos institucionales)
        foreach ($this->sgdKeywords as $keyword) {
            if (strpos($text, $keyword) !== false) {
                return 'SGD';
            }
        }
        
        // Prioridad 3: PAGO_INSCRIPCION (vouchers, pagos, inscripciones)
        foreach ($this->pagoInscripcionKeywords as $keyword) {
            if (strpos($text, $keyword) !== false) {
                return 'PAGO_INSCRIPCION';
            }
        }
        
        // Prioridad 4: CONSULTA
        foreach ($this->consultaKeywords as $keyword) {
            if (strpos($text, $keyword) !== false) {
                return 'CONSULTA';
            }
        }
        
        return 'OTRO';
    }

    /**
     * Extrae datos específicos (DNI, Celular, Programa, Nombres)
     */
    private function extractData(string $body): array
    {
        $data = [
            'nombres' => null,
            'dni' => null,
            'especialidad' => null,
            'celular' => null
        ];
        
        $cleanBody = $this->cleanText($body);
        
        // ============== DNI (8 dígitos) ==============
        $dniPatterns = [
            '/DNI\s*[:\.\-°#]*\s*(\d{8})/i',
            '/con\s+DNI\s*[:\.\-°#]*\s*(\d{8})/i',
            '/\*DNI\*\s*[:\.\-°#]*\s*(\d{8})/i',
            '/documento\s+(?:de\s+)?identidad\s*[:\.\-°#]*\s*(\d{8})/i'
        ];
        
        foreach ($dniPatterns as $pattern) {
            if (preg_match($pattern, $cleanBody, $matches)) {
                $data['dni'] = $matches[1];
                break;
            }
        }
        
        // ============== CELULAR (9 dígitos) ==============
        $celularPatterns = [
            '/(?:celular|telefono|teléfono|móvil|movil|número|numero)\s*(?:es|de celular|de contacto)?\s*[:\.\-°#]*\s*(9\d{8})/i',
            '/\*(?:celular|número de celular|teléfono)\*\s*[:\.\-]*\s*(9\d{8})/i',
            '/whatsapp\s*[:\.\-]*\s*(9\d{8})/i'
        ];
        
        foreach ($celularPatterns as $pattern) {
            if (preg_match($pattern, $cleanBody, $matches)) {
                $data['celular'] = preg_replace('/\D/', '', $matches[1]);
                break;
            }
        }
        
        // Fallback: cualquier 9 dígitos que empiece con 9
        if (empty($data['celular'])) {
            if (preg_match('/\b(9\d{8})\b/', $cleanBody, $matches)) {
                $data['celular'] = $matches[1];
            }
        }
        
        // ============== PROGRAMA / ESPECIALIDAD ==============
        $programaPatterns = [
            '/(?:maestr[ií]a|especialidad|programa)\s*(?:en|de)?\s*[:\.\-]*\s*([A-Za-záéíóúñÁÉÍÓÚÑ\s,\-]+?)(?=\s*(?:celular|tel[eé]fono|dni|quedo|saludos|número|\d|$))/i',
            '/para\s+la\s+especialidad\s+([A-Za-záéíóúñÁÉÍÓÚÑ\s,\-]+?)(?=\s*[,\.]|\s+mi\s+)/i',
            '/menci[oó]n\s+(?:en)?\s*([A-Za-záéíóúñÁÉÍÓÚÑ\s,\-]+?)(?=\s*(?:celular|•|número|$))/i'
        ];
        
        foreach ($programaPatterns as $pattern) {
            if (preg_match($pattern, $cleanBody, $matches)) {
                $esp = trim(preg_replace('/[\*•\-]+$/', '', $matches[1]));
                if (strlen($esp) > 5) {
                    $data['especialidad'] = $esp;
                    break;
                }
            }
        }
        
        // ============== NOMBRES ==============
        $nombresPatterns = [
            '/(?:nombre[s]?\s*y\s*apellido[s]?)\s*[:\.\-]*\s*([A-Za-záéíóúñÁÉÍÓÚÑ\s]+?)(?=\s*(?:dni|con|•|\d|$))/i',
            '/soy\s+(?:la?\s+)?(?:licenciada?|ingeniera?|doctor[a]?|abogad[ao]|magister|bach\.)?\s*([A-Za-záéíóúñÁÉÍÓÚÑ\s]+?)(?=\s*,\s*con)/i',
            '/mi\s+nombre\s+es\s+([A-Za-záéíóúñÁÉÍÓÚÑ\s]+?)(?=\s*(?:dni|,|y\s+mi|\d))/i'
        ];
        
        foreach ($nombresPatterns as $pattern) {
            if (preg_match($pattern, $cleanBody, $matches)) {
                $nom = trim(preg_replace('/[\*•\-]+$/', '', $matches[1]));
                if (strlen($nom) > 5 && preg_match('/\s/', $nom)) {
                    $data['nombres'] = $nom;
                    break;
                }
            }
        }
        
        return $data;
    }
    
    /**
     * Limpia texto de markdown
     */
    private function cleanText(string $text): string
    {
        $text = preg_replace('/\*{1,2}([^*]+)\*{1,2}/', '$1', $text);
        $text = preg_replace('/^[\s•\-\*]+/m', '', $text);
        $text = preg_replace('/\s+/', ' ', $text);
        return trim($text);
    }
}
