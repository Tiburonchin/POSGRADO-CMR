# Guía de Configuración: CRM de Correo (Gmail API)

Sigue estos pasos detallados para conectar tu cuenta institucional `posgrado.admision@unac.edu.pe` con el sistema CRM.

## Paso 1: Crear Proyecto en Google Cloud

1.  Ve a [Google Cloud Console](https://console.cloud.google.com/).
2.  Inicia sesión con `posgrado.admision@unac.edu.pe`.
3.  Haz clic en el selector de proyectos (arriba a la izquierda) y selecciona **"New Project"**.
4.  Nombre del proyecto: `SIG Posgrado CRM` (o similar).
5.  Haz clic en **Create**.

## Paso 2: Habilitar Gmail API

1.  En el menú lateral, ve a **APIs & Services** > **Library**.
2.  Busca "Gmail API".
3.  Haz clic en el resultado y luego en el botón **Enable**.

## Paso 3: Configurar Pantalla de Consentimiento (OAuth Consent Screen)

1.  En el menú lateral, ve a **APIs & Services** > **OAuth consent screen**.
2.  Tipo de usuario: Selecciona **External** (para pruebas iniciales) o **Internal** (si solo usarás correos @unac.edu.pe y la organización lo permite). Recomendado: **External**.
3.  Haz clic en **Create**.
4.  Llena los campos obligatorios:
    - **App name**: `SIG Posgrado CRM`
    - **User support email**: `posgrado.admision@unac.edu.pe`
    - **Developer contact information**: `posgrado.admision@unac.edu.pe`
5.  Haz clic en **Save and Continue**.
6.  En **Scopes**, no es necesario agregar nada manualmente por ahora (el código pedirá los permisos). Haz clic en **Save and Continue**.
7.  En **Test Users** (si elegiste External):
    - Haz clic en **Add Users**.
    - Agrega `posgrado.admision@unac.edu.pe`.
    - Haz clic en **Save and Continue**.

## Paso 4: Crear Credenciales OAuth 2.0

1.  Ve a **APIs & Services** > **Credentials**.
2.  Haz clic en **+ CREATE CREDENTIALS** > **OAuth client ID**.
3.  **Application type**: Selecciona **Web application**.
4.  **Name**: `Cliente Web CRM`.
5.  **Authorized Javascript origins**: `http://localhost`
6.  **Authorized redirect URIs** (¡MUY IMPORTANTE!):
    - Agrega exactamente: `http://localhost/PLATAFORMA/plataforma_B/api/gmail_callback.php`
7.  Haz clic en **Create**.
8.  Aparecerá una ventana con tu Client ID y Client Secret. **Descarga el archivo JSON** (clic en "Download JSON").

## Paso 5: Colocar el Archivo de Credenciales

1.  Busca el archivo descargado (probablemente se llame `client_secret_xxxx...json`).
2.  Renómbralo a: `oauth_credentials.json`.
3.  Copia este archivo dentro de la carpeta `config` de tu proyecto:
    `c:\xampp\htdocs\PLATAFORMA\plataforma_B\config\oauth_credentials.json`

## Paso 6: Conectar

1.  Asegúrate de que tu servidor (XAMPP) esté corriendo.
2.  Abre tu navegador y ve a:
    `http://localhost/PLATAFORMA/plataforma_B/api/gmail_auth.php`
3.  Serás redirigido a Google. Selecciona la cuenta `posgrado.admision@unac.edu.pe`.
4.  Si aparece "Google hasn't verified this app", haz clic en **Advanced** > **Go to SIG Posgrado CRM (unsafe)** (esto es normal en modo de prueba).
5.  Acepta los permisos (Leer, redactar, enviar y eliminar correos).
6.  Serás redirigido de vuelta al CRM con un mensaje de "¡Conexión Exitosa!".
7.  Automáticamente irás a la bandeja de entrada y verás el indicador "Conectado" en verde.

¡Listo! Tu CRM ya puede gestionar correos.
