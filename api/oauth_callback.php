<?php
/**
 * OAuth2 Callback Handler for Gmail
 * 
 * Este archivo maneja el callback después de que el usuario
 * autoriza acceso a su cuenta de Gmail.
 */

require_once dirname(__DIR__) . '/vendor/autoload.php';

use App\Services\GmailService;

session_start();

try {
    // Verificar que hay un código de autorización
    if (!isset($_GET['code'])) {
        throw new Exception('No authorization code received');
    }

    $gmail = new GmailService();
    $success = $gmail->handleAuthCode($_GET['code']);

    if ($success) {
        // Redirigir al Email CRM con mensaje de éxito
        header('Location: ../index.php?page=email_inbox&auth=success');
    } else {
        throw new Exception('Failed to authenticate');
    }

} catch (Exception $e) {
    // Mostrar error
    error_log('OAuth Callback Error: ' . $e->getMessage());
    header('Location: ../index.php?page=email_inbox&auth=error&message=' . urlencode($e->getMessage()));
}
