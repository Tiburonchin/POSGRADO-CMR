<?php
/**
 * Gmail OAuth2 Authorization Initiation
 * 
 * Este archivo inicia el flujo de autorización OAuth2.
 * Redirige al usuario a Google para que autorice el acceso.
 */

require_once dirname(__DIR__) . '/vendor/autoload.php';

use App\Services\GmailService;

try {
    $gmail = new GmailService();
    
    if (!$gmail->isConfigured()) {
        die('Error: Falta el archivo oauth_credentials.json. Sigue la guía de configuración.');
    }
    
    // Obtener URL de autorización y redirigir
    $authUrl = $gmail->getAuthUrl();
    header('Location: ' . $authUrl);
    exit;

} catch (Exception $e) {
    die('Error: ' . $e->getMessage());
}
