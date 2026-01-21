# Guía de Despliegue - WhatsApp CRM

## ✅ Requisitos del Servidor

### Software necesario:

| Software         | Versión mínima | Para qué                 |
| ---------------- | -------------- | ------------------------ |
| **Node.js**      | 18+            | Servidor WhatsApp Bridge |
| **PHP**          | 8.0+           | Backend y APIs           |
| **Composer**     | 2.0+           | Dependencias PHP         |
| **Apache/Nginx** | -              | Servidor web             |
| **SQLite**       | 3+             | Base de datos usuarios   |

### Extensiones PHP requeridas:

```
php-sqlite3
php-curl
php-json
php-mbstring
```

---

## 📁 Archivos a subir

```
plataforma_A/
├── api/                    # APIs PHP
├── config/                 # Configuración
├── data/                   # Base de datos SQLite
│   └── users.db
├── public/                 # Assets públicos
├── src/
│   ├── Services/           # Servicios PHP
│   └── whatsapp-bridge/    # Servidor Node.js
│       ├── server.js
│       ├── package.json
│       └── data/           # Mensajes (se crea solo)
├── templates/              # Vistas PHP
├── vendor/                 # Dependencias (Composer)
├── composer.json
└── index.php
```

---

## 🚀 Pasos de Instalación

### 1. Subir archivos

```bash
# Subir todo el proyecto a tu servidor
scp -r plataforma_A/ usuario@servidor:/var/www/html/
```

### 2. Instalar dependencias PHP

```bash
cd /var/www/html/plataforma_A
composer install --no-dev
```

### 3. Instalar dependencias Node.js

```bash
cd /var/www/html/plataforma_A/src/whatsapp-bridge
npm install
```

### 4. Configurar permisos

```bash
chmod -R 755 /var/www/html/plataforma_A
chmod -R 777 data/
chmod -R 777 src/whatsapp-bridge/data/
```

### 5. Configurar Google Sheets (si usas)

- Subir `credentials.json` a `config/`
- Ajustar rutas en `config/app.php`

---

## ⚙️ Configuración del Servidor

### Apache Virtual Host

```apache
<VirtualHost *:80>
    ServerName tudominio.com
    DocumentRoot /var/www/html/plataforma_A/public

    <Directory /var/www/html/plataforma_A/public>
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

### Nginx

```nginx
server {
    listen 80;
    server_name tudominio.com;
    root /var/www/html/plataforma_A/public;
    index index.php;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.0-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        include fastcgi_params;
    }
}
```

---

## 🟢 Ejecutar Node.js en Producción

### Opción 1: PM2 (Recomendado)

```bash
# Instalar PM2
npm install -g pm2

# Iniciar servidor
cd /var/www/html/plataforma_A/src/whatsapp-bridge
pm2 start server.js --name "whatsapp-crm"

# Hacer que inicie con el sistema
pm2 startup
pm2 save
```

### Opción 2: Systemd

Crear `/etc/systemd/system/whatsapp-crm.service`:

```ini
[Unit]
Description=WhatsApp CRM Bridge
After=network.target

[Service]
Type=simple
User=www-data
WorkingDirectory=/var/www/html/plataforma_A/src/whatsapp-bridge
ExecStart=/usr/bin/node server.js
Restart=on-failure

[Install]
WantedBy=multi-user.target
```

```bash
sudo systemctl enable whatsapp-crm
sudo systemctl start whatsapp-crm
```

---

## 🔒 Configuración de Seguridad

### 1. Cambiar contraseña admin

```sql
-- Genera hash en PHP: echo password_hash('nueva_contraseña', PASSWORD_DEFAULT);
UPDATE users SET password_hash = '$2y$10$...' WHERE username = 'admin';
```

### 2. Configurar HTTPS

```bash
# Con Certbot (Let's Encrypt)
sudo certbot --apache -d tudominio.com
```

### 3. Ajustar URL del servidor Node.js

En `templates/whatsapp_crm.php`, cambiar:

```javascript
apiBase: "http://localhost:3000";
// Por:
apiBase: "https://tudominio.com:3000";
```

---

## 🔧 Verificación

```bash
# Verificar PHP
php -v

# Verificar Node
node -v

# Verificar servidor Node corriendo
pm2 status

# Ver logs
pm2 logs whatsapp-crm

# Probar endpoint
curl http://localhost:3000/status?userId=1
```

---

## ⚠️ Notas Importantes

1. **WhatsApp limita sesiones**: Máximo 4 dispositivos vinculados
2. **El servidor Node.js debe estar siempre corriendo**
3. **Los datos de sesión se guardan en `src/whatsapp-bridge/.wwebjs_auth/`**
4. **Hacer backup de `data/users.db` regularmente**
5. **Puerto 3000 debe estar abierto en firewall**

---

## 📞 Puertos a abrir

| Puerto | Servicio         |
| ------ | ---------------- |
| 80     | HTTP (Apache)    |
| 443    | HTTPS (Apache)   |
| 3000   | Node.js WhatsApp |
