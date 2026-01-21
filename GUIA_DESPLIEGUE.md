# 🚀 Guía de Despliegue - CRM Posgrado UNAC

## Requisitos del Servidor

### Software Necesario

| Componente | Versión Mínima | Notas                                          |
| ---------- | -------------- | ---------------------------------------------- |
| PHP        | 8.1+           | Con extensiones: curl, json, mbstring, openssl |
| Composer   | 2.x            | Para instalar dependencias PHP                 |
| Python     | 3.10+          | Para clasificación ML                          |
| pip        | 21+            | Para instalar librerías Python                 |

### Extensiones PHP Requeridas

```bash
# Verificar extensiones
php -m | grep -E 'curl|json|mbstring|openssl'

# Instalar en Ubuntu/Debian
sudo apt install php8.1-curl php8.1-mbstring php8.1-xml
```

---

## Pasos de Despliegue

### 1. Subir Archivos al Servidor

```bash
# Opción A: Desde GitHub
git clone https://github.com/Tiburonchin/POSGRADO-CMR.git
cd POSGRADO-CMR

# Opción B: Subir via FTP/SFTP
# Sube toda la carpeta excepto: venv/, vendor/, data/, models/
```

### 2. Instalar Dependencias PHP

```bash
cd /ruta/al/proyecto
composer install --no-dev --optimize-autoloader
```

### 3. Configurar Entorno Python

```bash
# Crear entorno virtual
python -m venv venv

# Activar (Linux/Mac)
source venv/bin/activate

# Activar (Windows)
.\venv\Scripts\activate

# Instalar dependencias
pip install -r scripts/ml/requirements.txt
```

### 4. Configurar Variables de Entorno

Edita `config/.env`:

```env
# Base URL de tu servidor
APP_URL=https://tudominio.com

# Google OAuth (obtener de Google Cloud Console)
GOOGLE_CLIENT_ID=tu-client-id.apps.googleusercontent.com
GOOGLE_CLIENT_SECRET=tu-client-secret

# Google Drive
GOOGLE_DRIVE_FOLDER_ID=id-de-carpeta-drive

# Google Sheets
GOOGLE_SHEET_ID=id-de-tu-hoja
```

### 5. Configurar Credenciales de Google

#### A. OAuth Credentials

1. Ve a [Google Cloud Console](https://console.cloud.google.com)
2. Crea un proyecto o selecciona existente
3. Habilita APIs: Gmail, Drive, Sheets
4. Credenciales → Crear credenciales → ID de cliente OAuth
5. Tipo: Aplicación web
6. URIs de redirección autorizados:
   - `https://tudominio.com/api/gmail_auth.php`
7. Descarga JSON y guárdalo como `config/oauth_credentials.json`

#### B. Service Account (para Drive/Sheets)

1. Credenciales → Crear credenciales → Cuenta de servicio
2. Descarga JSON y guárdalo como `config/service_account.json`
3. Comparte tu carpeta de Drive con el email de la cuenta de servicio

### 6. Crear Directorios Necesarios

```bash
mkdir -p data cache models config/tokens
chmod 775 data cache models config/tokens
```

### 7. Configurar Servidor Web

#### Apache (.htaccess ya incluido)

```apache
# Asegúrate de que mod_rewrite esté habilitado
sudo a2enmod rewrite
sudo systemctl restart apache2
```

#### Nginx

```nginx
location / {
    try_files $uri $uri/ /index.php?$query_string;
}

location ~ \.php$ {
    fastcgi_pass unix:/var/run/php/php8.1-fpm.sock;
    fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
    include fastcgi_params;
}
```

---

## Verificación

### Checklist Post-Despliegue

- [ ] `https://tudominio.com` carga el dashboard
- [ ] `https://tudominio.com/api/gmail_auth.php` redirige a Google
- [ ] Después de autorizar, los correos se sincronizan
- [ ] El modelo ML entrena correctamente

### Pruebas

```bash
# Verificar PHP
php -v

# Verificar dependencias
composer check-platform-reqs

# Verificar Python
./venv/bin/python --version

# Probar clasificación
./venv/bin/python scripts/ml/classify.py "test voucher de pago"
```

---

## Archivos Sensibles (NO subir a Git)

| Archivo                         | Descripción           |
| ------------------------------- | --------------------- |
| `config/.env`                   | Variables de entorno  |
| `config/oauth_credentials.json` | Credenciales OAuth    |
| `config/service_account.json`   | Cuenta de servicio    |
| `config/token.json`             | Token de acceso Gmail |
| `data/emails_cache.json`        | Cache de correos      |
| `models/*.pkl`                  | Modelos entrenados    |

---

## Solución de Problemas

### "Gmail no autorizado"

1. Ve a `https://tudominio.com/api/gmail_auth.php`
2. Autoriza con la cuenta de Gmail
3. Verifica que `config/token.json` se haya creado

### "Python no encontrado"

- Verifica la ruta del venv en `api/email_sync.php`
- Cambia `/venv/Scripts/python.exe` a `/venv/bin/python` en Linux

### Permisos de escritura

```bash
sudo chown -R www-data:www-data data cache models config/tokens
sudo chmod -R 775 data cache models config/tokens
```
