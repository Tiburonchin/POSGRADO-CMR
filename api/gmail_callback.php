<?php
/**
 * Gmail OAuth2 Callback Handler
 * 
 * Este archivo recibe la respuesta de Google después de que el usuario autoriza la aplicación.
 * Procesa el código de autorización ('code') y lo intercambia por un token de acceso.
 */

require_once dirname(__DIR__) . '/vendor/autoload.php';

use App\Services\GmailService;

// Iniciar sesión para mensajes flash si es necesario
session_start();

try {
    // Verificar si hay error en la respuesta
    if (isset($_GET['error'])) {
        throw new Exception('Error de autorización: ' . $_GET['error']);
    }

    // Verificar si recibimos el código
    if (!isset($_GET['code'])) {
        throw new Exception('No se recibió el código de autorización.');
    }

    $gmail = new GmailService();
    
    // Intercambiar código por token
    $success = $gmail->handleAuthCode($_GET['code']);
    
    if ($success) {
        // Redirigir a la bandeja de entrada con éxito
        // Usamos una redirección limpia
        echo "
        <!DOCTYPE html>
        <html>
        <head>
            <title>Conexión Exitosa</title>
            <script src='https://cdn.tailwindcss.com'></script>
        </head>
        <body class='bg-slate-50 flex items-center justify-center h-screen font-sans'>
            <div class='bg-white p-8 rounded-2xl shadow-xl text-center max-w-md'>
                <div class='w-16 h-16 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-4'>
                    <svg class='w-8 h-8 text-green-600' fill='none' stroke='currentColor' viewBox='0 0 24 24'>
                        <path stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='M5 13l4 4L19 7'></path>
                    </svg>
                </div>
                <h1 class='text-2xl font-bold text-slate-800 mb-2'>¡Conexión Exitosa!</h1>
                <p class='text-slate-600 mb-6'>Tu cuenta de Gmail ha sido vinculada correctamente al CRM.</p>
                <a href='../templates/email_inbox.php' class='inline-block px-6 py-3 bg-indigo-600 text-white font-medium rounded-lg hover:bg-indigo-700 transition'>
                    Ir a la Bandeja de Entrada
                </a>
                <script>
                    // Redirigir automáticamente después de 3 segundos
                    setTimeout(() => {
                        window.location.href = '../templates/email_inbox.php';
                    }, 3000);
                </script>
            </div>
        </body>
        </html>";
        exit;
    } else {
        throw new Exception('No se pudo obtener el token de acceso.');
    }

} catch (Exception $e) {
    // Mostrar error amigable
    echo "
    <!DOCTYPE html>
    <html>
    <head>
        <title>Error de Conexión</title>
        <script src='https://cdn.tailwindcss.com'></script>
    </head>
    <body class='bg-slate-50 flex items-center justify-center h-screen font-sans'>
        <div class='bg-white p-8 rounded-2xl shadow-xl text-center max-w-md'>
            <div class='w-16 h-16 bg-red-100 rounded-full flex items-center justify-center mx-auto mb-4'>
                <svg class='w-8 h-8 text-red-600' fill='none' stroke='currentColor' viewBox='0 0 24 24'>
                    <path stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='M6 18L18 6M6 6l12 12'></path>
                </svg>
            </div>
            <h1 class='text-2xl font-bold text-slate-800 mb-2'>Error de Conexión</h1>
            <p class='text-slate-600 mb-6'>" . htmlspecialchars($e->getMessage()) . "</p>
            <a href='gmail_auth.php' class='inline-block px-6 py-3 bg-slate-200 text-slate-700 font-medium rounded-lg hover:bg-slate-300 transition'>
                Intentar de nuevo
            </a>
        </div>
    </body>
    </html>";
    exit;
}
