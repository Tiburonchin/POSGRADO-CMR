<?php
/**
 * SIG Posgrado UNAC - Gmail Service
 * 
 * Servicio para conexión con Gmail API usando OAuth2
 * Bandeja de entrada, lectura, envío y gestión de etiquetas
 * 
 * Cuenta configurada: posgrado.admision@unac.edu.pe
 */

namespace App\Services;

use Google\Client;
use Google\Service\Gmail;
use Google\Service\Gmail\Message;
use Google\Service\Gmail\ModifyMessageRequest;
use Google\Service\Gmail\Label;

class GmailService
{
    private Client $client;
    private ?Gmail $service = null;
    private array $config;
    private string $userId = 'me'; // 'me' refers to authenticated user
    private string $tokenPath;
    private string $oauthCredentialsPath;

    public function __construct()
    {
        $this->config = require dirname(__DIR__, 2) . '/config/app.php';
        $this->tokenPath = dirname(__DIR__, 2) . '/config/gmail_token.json';
        $this->oauthCredentialsPath = dirname(__DIR__, 2) . '/config/oauth_credentials.json';
        $this->initializeClient();
    }

    /**
     * Inicializa el cliente de Google con OAuth2
     */
    private function initializeClient(): void
    {
        $this->client = new Client();
        $this->client->setApplicationName($this->config['name']);
        $this->client->setScopes([
            Gmail::GMAIL_READONLY,
            Gmail::GMAIL_SEND,
            Gmail::GMAIL_LABELS,
            Gmail::GMAIL_MODIFY,
        ]);
        $this->client->setAccessType('offline');
        $this->client->setPrompt('select_account consent');
        
        // Cargar credenciales OAuth2
        if (file_exists($this->oauthCredentialsPath)) {
            $this->client->setAuthConfig($this->oauthCredentialsPath);
        }
        
        // Cargar token guardado si existe
        if (file_exists($this->tokenPath)) {
            $accessToken = json_decode(file_get_contents($this->tokenPath), true);
            $this->client->setAccessToken($accessToken);
            
            // Refrescar token si expiró
            if ($this->client->isAccessTokenExpired()) {
                if ($this->client->getRefreshToken()) {
                    $this->client->fetchAccessTokenWithRefreshToken($this->client->getRefreshToken());
                    $this->saveToken($this->client->getAccessToken());
                }
            }
            
            $this->service = new Gmail($this->client);
        }
    }

    /**
     * Guarda el token de acceso
     */
    public function saveToken(array $token): void
    {
        if (!empty($token['refresh_token']) || file_exists($this->tokenPath)) {
            // Mantener el refresh_token si ya existe
            if (file_exists($this->tokenPath) && empty($token['refresh_token'])) {
                $existingToken = json_decode(file_get_contents($this->tokenPath), true);
                $token['refresh_token'] = $existingToken['refresh_token'] ?? null;
            }
            file_put_contents($this->tokenPath, json_encode($token));
        }
    }

    /**
     * Obtiene la URL de autorización OAuth2
     */
    public function getAuthUrl(): string
    {
        return $this->client->createAuthUrl();
    }

    /**
     * Procesa el código de autorización y guarda el token
     */
    public function handleAuthCode(string $code): bool
    {
        try {
            $token = $this->client->fetchAccessTokenWithAuthCode($code);
            if (isset($token['error'])) {
                error_log('OAuth Error: ' . $token['error']);
                return false;
            }
            $this->saveToken($token);
            $this->client->setAccessToken($token);
            $this->service = new Gmail($this->client);
            return true;
        } catch (\Exception $e) {
            error_log('OAuth Exception: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Verifica si el servicio está configurado correctamente
     */
    public function isConfigured(): bool
    {
        return file_exists($this->oauthCredentialsPath);
    }

    /**
     * Verifica si hay un token válido (usuario ya autorizó)
     */
    public function isAuthorized(): bool
    {
        return $this->service !== null && !$this->client->isAccessTokenExpired();
    }

    /**
     * Verifica si necesita autorización
     */
    public function needsAuthorization(): bool
    {
        return !file_exists($this->tokenPath) || $this->client->isAccessTokenExpired();
    }

    /**
     * Obtiene la lista de mensajes de la bandeja de entrada
     * @param int $maxResults Número máximo de mensajes
     * @param array $labelIds IDs de etiquetas para filtrar (ej: ['INBOX', 'UNREAD'])
     * @param string $query Búsqueda tipo Gmail (ej: 'from:email@example.com')
     * @return array Lista de mensajes con metadata
     */
    public function getInbox(int $maxResults = 50, array $labelIds = ['INBOX'], string $query = ''): array
    {
        try {
            $params = [
                'maxResults' => $maxResults,
                'labelIds' => $labelIds
            ];
            
            if (!empty($query)) {
                $params['q'] = $query;
            }
            
            $messages = $this->service->users_messages->listUsersMessages($this->userId, $params);
            
            $result = [];
            foreach ($messages->getMessages() ?? [] as $message) {
                $fullMessage = $this->getMessage($message->getId());
                if ($fullMessage) {
                    $result[] = $fullMessage;
                }
            }
            
            return $result;
            
        } catch (\Exception $e) {
            error_log('GmailService::getInbox error: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Obtiene el detalle completo de un mensaje
     * @param string $messageId ID del mensaje
     * @return array|null Mensaje con headers, body y metadata
     */
    public function getMessage(string $messageId): ?array
    {
        try {
            $message = $this->service->users_messages->get($this->userId, $messageId, [
                'format' => 'full'
            ]);
            
            return $this->parseMessage($message);
            
        } catch (\Exception $e) {
            error_log('GmailService::getMessage error: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Parsea un mensaje de Gmail a formato legible
     */
    private function parseMessage($message): array
    {
        $headers = [];
        $payload = $message->getPayload();
        
        // Extraer headers importantes
        foreach ($payload->getHeaders() ?? [] as $header) {
            $name = strtolower($header->getName());
            if (in_array($name, ['from', 'to', 'subject', 'date', 'cc', 'reply-to'])) {
                $headers[$name] = $header->getValue();
            }
        }
        
        // Extraer cuerpo del mensaje
        $body = $this->getMessageBody($payload);
        
        // Extraer attachments
        $attachments = $this->getAttachments($payload, $message->getId());
        
        return [
            'id' => $message->getId(),
            'threadId' => $message->getThreadId(),
            'labelIds' => $message->getLabelIds() ?? [],
            'snippet' => $message->getSnippet(),
            'internalDate' => $message->getInternalDate(),
            'date' => $headers['date'] ?? '',
            'from' => $this->parseEmailAddress($headers['from'] ?? ''),
            'to' => $headers['to'] ?? '',
            'subject' => $headers['subject'] ?? '(Sin asunto)',
            'body' => $body,
            'bodyHtml' => $body['html'] ?? '',
            'bodyText' => $body['text'] ?? '',
            'attachments' => $attachments,
            'isUnread' => in_array('UNREAD', $message->getLabelIds() ?? []),
            'isStarred' => in_array('STARRED', $message->getLabelIds() ?? []),
        ];
    }

    /**
     * Extrae el cuerpo del mensaje (HTML y texto plano)
     */
    private function getMessageBody($payload): array
    {
        $body = ['html' => '', 'text' => ''];
        
        $mimeType = $payload->getMimeType();
        
        if ($mimeType === 'text/plain') {
            $body['text'] = $this->decodeBody($payload->getBody()->getData() ?? '');
        } elseif ($mimeType === 'text/html') {
            $body['html'] = $this->decodeBody($payload->getBody()->getData() ?? '');
        } elseif (strpos($mimeType, 'multipart/') === 0) {
            // Mensaje multipart - buscar en las partes
            foreach ($payload->getParts() ?? [] as $part) {
                $partMime = $part->getMimeType();
                if ($partMime === 'text/plain' && empty($body['text'])) {
                    $body['text'] = $this->decodeBody($part->getBody()->getData() ?? '');
                } elseif ($partMime === 'text/html' && empty($body['html'])) {
                    $body['html'] = $this->decodeBody($part->getBody()->getData() ?? '');
                } elseif (strpos($partMime, 'multipart/') === 0) {
                    // Nested multipart
                    foreach ($part->getParts() ?? [] as $subPart) {
                        $subMime = $subPart->getMimeType();
                        if ($subMime === 'text/plain' && empty($body['text'])) {
                            $body['text'] = $this->decodeBody($subPart->getBody()->getData() ?? '');
                        } elseif ($subMime === 'text/html' && empty($body['html'])) {
                            $body['html'] = $this->decodeBody($subPart->getBody()->getData() ?? '');
                        }
                    }
                }
            }
        }
        
        return $body;
    }

    /**
     * Decodifica el contenido base64url de Gmail
     */
    private function decodeBody(string $data): string
    {
        $data = str_replace(['-', '_'], ['+', '/'], $data);
        return base64_decode($data) ?: '';
    }

    /**
     * Extrae información de adjuntos
     */
    private function getAttachments($payload, string $messageId): array
    {
        $attachments = [];
        
        foreach ($payload->getParts() ?? [] as $part) {
            $filename = $part->getFilename();
            if (!empty($filename)) {
                $attachments[] = [
                    'id' => $part->getBody()->getAttachmentId(),
                    'filename' => $filename,
                    'mimeType' => $part->getMimeType(),
                    'size' => $part->getBody()->getSize(),
                    'messageId' => $messageId
                ];
            }
        }
        
        return $attachments;
    }

    /**
     * Parsea una dirección de email (extrae nombre y email)
     */
    private function parseEmailAddress(string $address): array
    {
        $result = ['name' => '', 'email' => $address];
        
        if (preg_match('/^(.+?)\s*<(.+?)>$/', $address, $matches)) {
            $result['name'] = trim($matches[1], '"\'');
            $result['email'] = $matches[2];
        }
        
        return $result;
    }

    /**
     * Envía una respuesta a un mensaje
     * @param string $messageId ID del mensaje original
     * @param string $body Cuerpo de la respuesta (HTML)
     * @return bool Éxito
     */
    public function sendReply(string $messageId, string $body): bool
    {
        try {
            // Obtener mensaje original para extraer headers
            $original = $this->service->users_messages->get($this->userId, $messageId, [
                'format' => 'metadata',
                'metadataHeaders' => ['From', 'To', 'Subject', 'Message-ID', 'References', 'In-Reply-To']
            ]);
            
            $headers = [];
            foreach ($original->getPayload()->getHeaders() as $header) {
                $headers[strtolower($header->getName())] = $header->getValue();
            }
            
            // Construir el email de respuesta
            $replyTo = $headers['reply-to'] ?? $headers['from'];
            $subject = $headers['subject'] ?? '';
            if (stripos($subject, 'Re:') !== 0) {
                $subject = 'Re: ' . $subject;
            }
            
            $references = $headers['references'] ?? '';
            $originalMessageId = $headers['message-id'] ?? '';
            if ($originalMessageId) {
                $references = trim($references . ' ' . $originalMessageId);
            }
            
            // Crear mensaje MIME
            $rawMessage = $this->createMimeMessage(
                $replyTo,
                $subject,
                $body,
                $original->getThreadId(),
                $originalMessageId,
                $references
            );
            
            $message = new Message();
            $message->setRaw($rawMessage);
            $message->setThreadId($original->getThreadId());
            
            $this->service->users_messages->send($this->userId, $message);
            
            return true;
            
        } catch (\Exception $e) {
            error_log('GmailService::sendReply error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Envía un nuevo correo
     * @param string $to Destinatario
     * @param string $subject Asunto
     * @param string $body Cuerpo (HTML)
     * @return bool Éxito
     */
    public function sendEmail(string $to, string $subject, string $body): bool
    {
        try {
            $rawMessage = $this->createMimeMessage($to, $subject, $body);
            
            $message = new Message();
            $message->setRaw($rawMessage);
            
            $this->service->users_messages->send($this->userId, $message);
            
            return true;
            
        } catch (\Exception $e) {
            error_log('GmailService::sendEmail error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Crea un mensaje MIME en formato base64url
     */
    private function createMimeMessage(
        string $to, 
        string $subject, 
        string $body,
        ?string $threadId = null,
        ?string $inReplyTo = null,
        ?string $references = null
    ): string {
        $boundary = uniqid('boundary_');
        
        $headers = [
            'MIME-Version: 1.0',
            'From: posgrado.admision@unac.edu.pe',
            'To: ' . $to,
            'Subject: =?UTF-8?B?' . base64_encode($subject) . '?=',
            'Content-Type: multipart/alternative; boundary="' . $boundary . '"'
        ];
        
        if ($inReplyTo) {
            $headers[] = 'In-Reply-To: ' . $inReplyTo;
        }
        if ($references) {
            $headers[] = 'References: ' . $references;
        }
        
        $rawMessage = implode("\r\n", $headers) . "\r\n\r\n";
        
        // Parte texto plano
        $textBody = strip_tags($body);
        $rawMessage .= "--{$boundary}\r\n";
        $rawMessage .= "Content-Type: text/plain; charset=UTF-8\r\n";
        $rawMessage .= "Content-Transfer-Encoding: base64\r\n\r\n";
        $rawMessage .= base64_encode($textBody) . "\r\n\r\n";
        
        // Parte HTML
        $rawMessage .= "--{$boundary}\r\n";
        $rawMessage .= "Content-Type: text/html; charset=UTF-8\r\n";
        $rawMessage .= "Content-Transfer-Encoding: base64\r\n\r\n";
        $rawMessage .= base64_encode($body) . "\r\n\r\n";
        
        $rawMessage .= "--{$boundary}--";
        
        // Codificar en base64url
        return rtrim(strtr(base64_encode($rawMessage), '+/', '-_'), '=');
    }

    /**
     * Obtiene todas las etiquetas del usuario
     * @return array Lista de etiquetas
     */
    public function getLabels(): array
    {
        try {
            $labels = $this->service->users_labels->listUsersLabels($this->userId);
            
            $result = [];
            foreach ($labels->getLabels() ?? [] as $label) {
                // Filtrar etiquetas del sistema que no queremos mostrar
                $type = $label->getType();
                if ($type === 'user' || in_array($label->getId(), ['INBOX', 'STARRED', 'IMPORTANT', 'SENT', 'DRAFT', 'SPAM', 'TRASH', 'UNREAD'])) {
                    $result[] = [
                        'id' => $label->getId(),
                        'name' => $label->getName(),
                        'type' => $type,
                        'color' => $label->getColor() ? [
                            'background' => $label->getColor()->getBackgroundColor(),
                            'text' => $label->getColor()->getTextColor()
                        ] : null,
                        'messagesTotal' => $label->getMessagesTotal(),
                        'messagesUnread' => $label->getMessagesUnread(),
                    ];
                }
            }
            
            return $result;
            
        } catch (\Exception $e) {
            error_log('GmailService::getLabels error: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Crea una nueva etiqueta
     * @param string $name Nombre de la etiqueta
     * @param string|null $backgroundColor Color de fondo (hex)
     * @param string|null $textColor Color del texto (hex)
     * @return array|null Etiqueta creada
     */
    public function createLabel(string $name, ?string $backgroundColor = null, ?string $textColor = null): ?array
    {
        try {
            $label = new Label();
            $label->setName($name);
            $label->setLabelListVisibility('labelShow');
            $label->setMessageListVisibility('show');
            
            if ($backgroundColor && $textColor) {
                $color = new \Google\Service\Gmail\LabelColor();
                $color->setBackgroundColor($backgroundColor);
                $color->setTextColor($textColor);
                $label->setColor($color);
            }
            
            $created = $this->service->users_labels->create($this->userId, $label);
            
            return [
                'id' => $created->getId(),
                'name' => $created->getName(),
                'type' => 'user'
            ];
            
        } catch (\Exception $e) {
            error_log('GmailService::createLabel error: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Aplica una etiqueta a un mensaje
     * @param string $messageId ID del mensaje
     * @param string $labelId ID de la etiqueta
     * @return bool Éxito
     */
    public function applyLabel(string $messageId, string $labelId): bool
    {
        try {
            $modify = new ModifyMessageRequest();
            $modify->setAddLabelIds([$labelId]);
            
            $this->service->users_messages->modify($this->userId, $messageId, $modify);
            
            return true;
            
        } catch (\Exception $e) {
            error_log('GmailService::applyLabel error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Remueve una etiqueta de un mensaje
     * @param string $messageId ID del mensaje
     * @param string $labelId ID de la etiqueta
     * @return bool Éxito
     */
    public function removeLabel(string $messageId, string $labelId): bool
    {
        try {
            $modify = new ModifyMessageRequest();
            $modify->setRemoveLabelIds([$labelId]);
            
            $this->service->users_messages->modify($this->userId, $messageId, $modify);
            
            return true;
            
        } catch (\Exception $e) {
            error_log('GmailService::removeLabel error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Marca un mensaje como leído
     * @param string $messageId ID del mensaje
     * @return bool Éxito
     */
    public function markAsRead(string $messageId): bool
    {
        return $this->removeLabel($messageId, 'UNREAD');
    }

    /**
     * Marca un mensaje como no leído
     * @param string $messageId ID del mensaje
     * @return bool Éxito
     */
    public function markAsUnread(string $messageId): bool
    {
        return $this->applyLabel($messageId, 'UNREAD');
    }

    /**
     * Agrega/quita estrella a un mensaje
     * @param string $messageId ID del mensaje
     * @param bool $starred True para agregar estrella
     * @return bool Éxito
     */
    public function toggleStar(string $messageId, bool $starred): bool
    {
        if ($starred) {
            return $this->applyLabel($messageId, 'STARRED');
        } else {
            return $this->removeLabel($messageId, 'STARRED');
        }
    }

    /**
     * Busca mensajes con query tipo Gmail
     * @param string $query Query de búsqueda (ej: "from:user@example.com subject:voucher")
     * @param int $maxResults Máximo de resultados
     * @return array Mensajes encontrados
     */
    public function searchMessages(string $query, int $maxResults = 20): array
    {
        return $this->getInbox($maxResults, [], $query);
    }

    /**
     * Obtiene un adjunto
     * @param string $messageId ID del mensaje
     * @param string $attachmentId ID del adjunto
     * @return string|null Contenido del adjunto en base64
     */
    public function getAttachment(string $messageId, string $attachmentId): ?string
    {
        try {
            $attachment = $this->service->users_messages_attachments->get(
                $this->userId,
                $messageId,
                $attachmentId
            );
            
            return $this->decodeBody($attachment->getData());
            
        } catch (\Exception $e) {
            error_log('GmailService::getAttachment error: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Obtiene estadísticas de la bandeja
     * @return array Contadores
     */
    public function getStats(): array
    {
        try {
            $labels = $this->service->users_labels->listUsersLabels($this->userId);
            
            $stats = [
                'inbox' => 0,
                'unread' => 0,
                'sent' => 0,
                'drafts' => 0
            ];
            
            foreach ($labels->getLabels() ?? [] as $label) {
                switch ($label->getId()) {
                    case 'INBOX':
                        $stats['inbox'] = $label->getMessagesTotal() ?? 0;
                        break;
                    case 'UNREAD':
                        $stats['unread'] = $label->getMessagesUnread() ?? 0;
                        break;
                    case 'SENT':
                        $stats['sent'] = $label->getMessagesTotal() ?? 0;
                        break;
                    case 'DRAFT':
                        $stats['drafts'] = $label->getMessagesTotal() ?? 0;
                        break;
                }
            }
            
            return $stats;
            
        } catch (\Exception $e) {
            error_log('GmailService::getStats error: ' . $e->getMessage());
            return ['inbox' => 0, 'unread' => 0, 'sent' => 0, 'drafts' => 0];
        }
    }
}
