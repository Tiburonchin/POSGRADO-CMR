<?php
/**
 * SIG Posgrado UNAC - Configuración Global
 * 
 * Este archivo contiene todas las configuraciones del sistema.
 * Las credenciales sensibles se cargan desde variables de entorno.
 */

// Cargar variables de entorno solo si Dotenv está disponible
$envPath = __DIR__;
if (file_exists($envPath . '/.env') && class_exists('Dotenv\Dotenv')) {
    $dotenv = Dotenv\Dotenv::createImmutable($envPath);
    $dotenv->load();
}


return [
    // Información de la aplicación
    'name' => 'SIG Posgrado UNAC',
    'version' => '1.0.0',
    'base_url' => $_ENV['APP_URL'] ?? 'http://localhost/PLATAFORMA/plataforma_A',
    'timezone' => 'America/Lima',
    
    // Configuración de caché
    'cache' => [
        'enabled' => true,
        'path' => dirname(__DIR__) . '/cache',
        'ttl' => 900, // 15 minutos en segundos
    ],
    
    // Configuración de Google APIs
    'google' => [
        'spreadsheet_id' => $_ENV['GOOGLE_SPREADSHEET_ID'] ?? '',
        'drive_folder_id' => $_ENV['GOOGLE_DRIVE_FOLDER_ID'] ?? '',
        'credentials_path' => __DIR__ . '/credentials.json',
        'scopes' => [
            'https://www.googleapis.com/auth/spreadsheets',
            'https://www.googleapis.com/auth/drive.readonly',
            'https://www.googleapis.com/auth/drive.file',
            'https://www.googleapis.com/auth/gmail.readonly',
            'https://www.googleapis.com/auth/gmail.send',
            'https://www.googleapis.com/auth/gmail.labels',
            'https://www.googleapis.com/auth/gmail.modify',
        ],
    ],
    
    // Configuración de pestañas de Sheets
    // Estos nombres deben coincidir EXACTAMENTE con las pestañas en tu Google Sheets
    'sheets' => [
        'origen_datos' => 'Inscripciones',      // Pestaña con datos de formulario
        'crm_gestion' => 'CRM_LEADS',            // Pestaña CRM creada por Apps Script
        'catalogo_archivos' => 'CATALOGO_ARCHIVOS',
    ],
    
    // Estados del CRM
    'crm_estados' => [
        'NUEVO' => ['label' => 'Nuevo', 'color' => '#3B82F6', 'icon' => 'sparkles'],
        'CONTACTADO' => ['label' => 'Contactado', 'color' => '#8B5CF6', 'icon' => 'phone'],
        'SEGUIMIENTO' => ['label' => 'En Seguimiento', 'color' => '#F59E0B', 'icon' => 'clock'],
        'INTERESADO' => ['label' => 'Interesado', 'color' => '#10B981', 'icon' => 'star'],
        'INSCRITO' => ['label' => 'Inscrito', 'color' => '#059669', 'icon' => 'check-circle'],
        'BAJA' => ['label' => 'Baja', 'color' => '#EF4444', 'icon' => 'x-circle'],
    ],
    
    // Facultades/Unidades
    'unidades' => [
        'FCS' => 'Facultad de Ciencias de la Salud',
        'FIEE' => 'Facultad de Ingeniería Eléctrica y Electrónica',
        'FCE' => 'Facultad de Ciencias Económicas',
        'FIPA' => 'Facultad de Ingeniería Pesquera y de Alimentos',
        'FIIS' => 'Facultad de Ingeniería Industrial y de Sistemas',
        'FIQ' => 'Facultad de Ingeniería Química',
        'FCA' => 'Facultad de Ciencias Administrativas',
        'FCC' => 'Facultad de Ciencias Contables',
    ],
    
    // Reglas del semáforo de atención (en horas)
    'semaforo' => [
        'rojo' => 48,    // Sin contacto > 48h = Crítico
        'amarillo' => 168, // Sin contacto > 7 días = Advertencia
    ],
    
    // Configuración de debug
    'debug' => $_ENV['APP_DEBUG'] ?? false,
];
