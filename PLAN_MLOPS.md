# Plan MLOps - Sistema de Gestión de Modelos de ML
## Arquitectura Profesional y Escalable

---

## 🎯 **OBJETIVO**
Implementar un sistema profesional donde:
- ✅ El modelo NO se sube al repositorio Git
- ✅ Los datos de entrenamiento y etiquetas SÍ están en el repositorio
- ✅ El modelo se entrena localmente en tu PC
- ✅ El modelo se sincroniza automáticamente al servidor web
- ✅ La aplicación web consume el modelo actualizado
- ✅ Sistema escalable y con versionado

---

## 📐 **ARQUITECTURA PROPUESTA**

```
┌─────────────────────────────────────────────────────────────┐
│                      TU PC (LOCAL)                          │
│  ┌──────────────────────────────────────────────────────┐  │
│  │  1. Etiquetar datos (data/train_data.csv)           │  │
│  │  2. Entrenar modelo (train_model.py)                │  │
│  │  3. Validar modelo (tests/test_model.py)            │  │
│  │  4. Versionar modelo (models/v1.0.0/)               │  │
│  │  5. Subir a almacenamiento (S3/Drive/Server)        │  │
│  └──────────────────────────────────────────────────────┘  │
└─────────────────────────────────────────────────────────────┘
                            ↓
                   [Sincronización]
                            ↓
┌─────────────────────────────────────────────────────────────┐
│              ALMACENAMIENTO DE MODELOS                      │
│  Opciones:                                                  │
│  • Google Drive (GRATIS)                                    │
│  • AWS S3 (PROFESIONAL)                                     │
│  • Azure Blob Storage                                       │
│  • Servidor FTP/SFTP                                        │
└─────────────────────────────────────────────────────────────┘
                            ↓
                      [Descarga]
                            ↓
┌─────────────────────────────────────────────────────────────┐
│                   SERVIDOR WEB (PRODUCCIÓN)                 │
│  ┌──────────────────────────────────────────────────────┐  │
│  │  1. API detecta nueva versión del modelo            │  │
│  │  2. Descarga modelo automáticamente                 │  │
│  │  3. Carga modelo en memoria                         │  │
│  │  4. Sirve predicciones (POST /api/classify)         │  │
│  └──────────────────────────────────────────────────────┘  │
└─────────────────────────────────────────────────────────────┘
```

---

## 🗂️ **ESTRUCTURA DE ARCHIVOS PROPUESTA**

```
plataforma_B/
├── .gitignore                          # Ignora modelos .pkl
├── composer.json
├── PLAN_MLOPS.md                       # Este documento
│
├── data/                               # ✅ SE SUBE AL REPO
│   ├── train_data.csv                  # Datos etiquetados
│   ├── labels_config.json              # Configuración de etiquetas
│   └── dataset_metadata.json           # Metadatos del dataset
│
├── models/                             # ❌ NO SE SUBE (en .gitignore)
│   ├── .gitkeep                        # Solo para mantener carpeta
│   ├── current/                        # Modelo actual en uso
│   │   ├── email_classifier.pkl
│   │   ├── tfidf_vectorizer.pkl
│   │   └── metadata.json               # Info de versión
│   └── archive/                        # Modelos antiguos (local)
│       └── v1.0.0/
│           ├── email_classifier.pkl
│           └── metadata.json
│
├── config/
│   ├── ml_config.json                  # ✅ SE SUBE
│   │   # Contiene: versión esperada, URL de descarga, checksum
│   └── model_storage.json              # ❌ NO SE SUBE (credenciales)
│
├── scripts/
│   ├── ml/
│   │   ├── train_model.py              # ✅ SE SUBE
│   │   ├── classify.py                 # ✅ SE SUBE
│   │   ├── preprocess.py               # ✅ SE SUBE
│   │   ├── validate_model.py           # ✅ SE SUBE (NUEVO)
│   │   ├── version_model.py            # ✅ SE SUBE (NUEVO)
│   │   └── requirements.txt            # ✅ SE SUBE
│   │
│   └── deploy/
│       ├── upload_model.py             # ✅ SE SUBE (NUEVO)
│       ├── download_model.py           # ✅ SE SUBE (NUEVO)
│       └── sync_model.py               # ✅ SE SUBE (NUEVO)
│
├── api/
│   ├── ml_classifier.php               # ✅ SE SUBE (NUEVO)
│   └── model_sync.php                  # ✅ SE SUBE (NUEVO)
│
└── tests/
    └── test_model.py                   # ✅ SE SUBE (NUEVO)
```

---

## 🔧 **COMPONENTES A IMPLEMENTAR**

### **1. Sistema de Versionado de Modelos**

**Archivo: `config/ml_config.json`** (SE SUBE AL REPO)
```json
{
  "model_version": "1.0.0",
  "model_url": "https://drive.google.com/uc?id=FILE_ID",
  "checksum": "sha256:abc123...",
  "min_accuracy": 0.75,
  "labels": ["COTIZACION", "CONSULTA", "RECLAMO", "SPAM"],
  "last_updated": "2026-01-20T10:30:00Z",
  "training_samples": 150
}
```

**Archivo: `config/model_storage.json`** (NO SE SUBE - CREDENCIALES)
```json
{
  "storage_type": "google_drive",
  "credentials": {
    "client_id": "...",
    "client_secret": "...",
    "refresh_token": "..."
  },
  "folder_id": "1ABC...",
  "backup_enabled": true
}
```

---

### **2. Script de Versionado Local**

**Archivo: `scripts/ml/version_model.py`** (NUEVO)
```python
"""
Versiona el modelo entrenado con metadata
"""
import json
import hashlib
import shutil
from datetime import datetime
from pathlib import Path

def version_model(version, accuracy, samples):
    BASE_DIR = Path(__file__).resolve().parent.parent.parent
    MODELS_DIR = BASE_DIR / 'models'
    CONFIG_DIR = BASE_DIR / 'config'
    
    current_model = MODELS_DIR / 'current' / 'email_classifier.pkl'
    
    if not current_model.exists():
        print("❌ No hay modelo para versionar")
        return False
    
    # Calcular checksum
    with open(current_model, 'rb') as f:
        checksum = hashlib.sha256(f.read()).hexdigest()
    
    # Crear metadata
    metadata = {
        'version': version,
        'created_at': datetime.now().isoformat(),
        'accuracy': accuracy,
        'training_samples': samples,
        'checksum': checksum,
        'size_bytes': current_model.stat().st_size
    }
    
    # Guardar en archive
    archive_dir = MODELS_DIR / 'archive' / f'v{version}'
    archive_dir.mkdir(parents=True, exist_ok=True)
    
    shutil.copy(current_model, archive_dir / 'email_classifier.pkl')
    
    with open(archive_dir / 'metadata.json', 'w') as f:
        json.dump(metadata, f, indent=2)
    
    # Actualizar ml_config.json
    config_file = CONFIG_DIR / 'ml_config.json'
    with open(config_file, 'r') as f:
        config = json.load(f)
    
    config['model_version'] = version
    config['checksum'] = f'sha256:{checksum}'
    config['last_updated'] = metadata['created_at']
    config['training_samples'] = samples
    
    with open(config_file, 'w') as f:
        json.dump(config, f, indent=2)
    
    print(f"✅ Modelo versionado: v{version}")
    print(f"   Checksum: {checksum[:16]}...")
    return True
```

---

### **3. Script de Subida al Almacenamiento**

**Archivo: `scripts/deploy/upload_model.py`** (NUEVO)

#### **Opción A: Google Drive (GRATIS)**
```python
"""
Sube el modelo versionado a Google Drive
"""
import json
from pathlib import Path
from googleapiclient.discovery import build
from googleapiclient.http import MediaFileUpload
from google.oauth2.credentials import Credentials

def upload_to_drive():
    BASE_DIR = Path(__file__).resolve().parent.parent.parent
    
    # Leer configuración
    with open(BASE_DIR / 'config/model_storage.json') as f:
        storage_config = json.load(f)
    
    with open(BASE_DIR / 'config/ml_config.json') as f:
        ml_config = json.load(f)
    
    version = ml_config['model_version']
    model_file = BASE_DIR / 'models/current/email_classifier.pkl'
    
    # Autenticar con Google Drive
    creds = Credentials(
        token=None,
        refresh_token=storage_config['credentials']['refresh_token'],
        token_uri='https://oauth2.googleapis.com/token',
        client_id=storage_config['credentials']['client_id'],
        client_secret=storage_config['credentials']['client_secret']
    )
    
    service = build('drive', 'v3', credentials=creds)
    
    # Subir archivo
    file_metadata = {
        'name': f'email_classifier_v{version}.pkl',
        'parents': [storage_config['folder_id']]
    }
    
    media = MediaFileUpload(str(model_file), mimetype='application/octet-stream')
    
    file = service.files().create(
        body=file_metadata,
        media_body=media,
        fields='id, webContentLink'
    ).execute()
    
    # Hacer público (o compartir)
    service.permissions().create(
        fileId=file['id'],
        body={'type': 'anyone', 'role': 'reader'}
    ).execute()
    
    file_url = f"https://drive.google.com/uc?id={file['id']}"
    
    # Actualizar ml_config.json con la nueva URL
    ml_config['model_url'] = file_url
    
    with open(BASE_DIR / 'config/ml_config.json', 'w') as f:
        json.dump(ml_config, f, indent=2)
    
    print(f"✅ Modelo subido a Google Drive")
    print(f"   URL: {file_url}")
    print(f"   File ID: {file['id']}")
    
    return file_url
```

#### **Opción B: AWS S3 (PROFESIONAL)**
```python
"""
Sube el modelo a AWS S3
"""
import boto3
import json
from pathlib import Path

def upload_to_s3():
    BASE_DIR = Path(__file__).resolve().parent.parent.parent
    
    with open(BASE_DIR / 'config/model_storage.json') as f:
        storage_config = json.load(f)
    
    with open(BASE_DIR / 'config/ml_config.json') as f:
        ml_config = json.load(f)
    
    version = ml_config['model_version']
    model_file = BASE_DIR / 'models/current/email_classifier.pkl'
    
    # Cliente S3
    s3 = boto3.client(
        's3',
        aws_access_key_id=storage_config['credentials']['access_key'],
        aws_secret_access_key=storage_config['credentials']['secret_key'],
        region_name=storage_config.get('region', 'us-east-1')
    )
    
    bucket = storage_config['bucket_name']
    key = f"models/email_classifier_v{version}.pkl"
    
    # Subir
    s3.upload_file(
        str(model_file),
        bucket,
        key,
        ExtraArgs={'ACL': 'private'}
    )
    
    # Generar URL firmada (válida 7 días)
    url = s3.generate_presigned_url(
        'get_object',
        Params={'Bucket': bucket, 'Key': key},
        ExpiresIn=604800  # 7 días
    )
    
    # O URL pública si el bucket es público
    public_url = f"https://{bucket}.s3.amazonaws.com/{key}"
    
    ml_config['model_url'] = public_url
    
    with open(BASE_DIR / 'config/ml_config.json', 'w') as f:
        json.dump(ml_config, f, indent=2)
    
    print(f"✅ Modelo subido a S3")
    print(f"   Bucket: {bucket}")
    print(f"   Key: {key}")
    
    return public_url
```

---

### **4. Script de Descarga en el Servidor**

**Archivo: `scripts/deploy/download_model.py`** (NUEVO)
```python
"""
Descarga el modelo desde el almacenamiento al servidor
"""
import json
import hashlib
import requests
from pathlib import Path

def download_model():
    BASE_DIR = Path(__file__).resolve().parent.parent.parent
    
    with open(BASE_DIR / 'config/ml_config.json') as f:
        ml_config = json.load(f)
    
    model_url = ml_config['model_url']
    expected_checksum = ml_config['checksum'].replace('sha256:', '')
    version = ml_config['model_version']
    
    model_file = BASE_DIR / 'models/current/email_classifier.pkl'
    model_file.parent.mkdir(parents=True, exist_ok=True)
    
    print(f"📥 Descargando modelo v{version}...")
    
    # Descargar
    response = requests.get(model_url, stream=True)
    response.raise_for_status()
    
    # Guardar y calcular checksum
    hasher = hashlib.sha256()
    
    with open(model_file, 'wb') as f:
        for chunk in response.iter_content(chunk_size=8192):
            f.write(chunk)
            hasher.update(chunk)
    
    actual_checksum = hasher.hexdigest()
    
    # Verificar integridad
    if actual_checksum != expected_checksum:
        model_file.unlink()  # Eliminar archivo corrupto
        raise ValueError(f"❌ Checksum no coincide. Archivo corrupto.")
    
    print(f"✅ Modelo descargado correctamente")
    print(f"   Versión: {version}")
    print(f"   Checksum: {actual_checksum[:16]}...")
    
    return True

if __name__ == '__main__':
    download_model()
```

---

### **5. API PHP para Sincronización Automática**

**Archivo: `api/model_sync.php`** (NUEVO)
```php
<?php
/**
 * API para sincronizar modelo automáticamente
 * Verifica si hay nueva versión y descarga
 */

require_once __DIR__ . '/../vendor/autoload.php';

header('Content-Type: application/json');

$configFile = __DIR__ . '/../config/ml_config.json';
$localMetadataFile = __DIR__ . '/../models/current/metadata.json';

// Leer configuración
$mlConfig = json_decode(file_get_contents($configFile), true);

// Verificar si hay modelo local
$needsDownload = false;

if (!file_exists($localMetadataFile)) {
    $needsDownload = true;
    $reason = "No hay modelo local";
} else {
    $localMetadata = json_decode(file_get_contents($localMetadataFile), true);
    
    // Comparar versiones
    if ($localMetadata['version'] !== $mlConfig['model_version']) {
        $needsDownload = true;
        $reason = "Nueva versión disponible: {$mlConfig['model_version']}";
    }
}

if ($needsDownload) {
    // Ejecutar script de descarga
    $pythonExe = 'python';  // o ruta completa
    $scriptPath = __DIR__ . '/../scripts/deploy/download_model.py';
    
    $output = [];
    $returnCode = 0;
    
    exec("$pythonExe $scriptPath 2>&1", $output, $returnCode);
    
    if ($returnCode === 0) {
        // Guardar metadata local
        file_put_contents($localMetadataFile, json_encode([
            'version' => $mlConfig['model_version'],
            'downloaded_at' => date('c'),
            'checksum' => $mlConfig['checksum']
        ], JSON_PRETTY_PRINT));
        
        echo json_encode([
            'success' => true,
            'action' => 'downloaded',
            'version' => $mlConfig['model_version'],
            'reason' => $reason,
            'output' => implode("\n", $output)
        ]);
    } else {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'error' => 'Error al descargar modelo',
            'output' => implode("\n", $output)
        ]);
    }
} else {
    echo json_encode([
        'success' => true,
        'action' => 'up_to_date',
        'version' => $mlConfig['model_version']
    ]);
}
```

---

### **6. API PHP para Clasificación**

**Archivo: `api/ml_classifier.php`** (NUEVO)
```php
<?php
/**
 * API para clasificar emails usando el modelo ML
 * POST /api/ml_classifier.php
 * Body: { "text": "contenido del email" }
 */

require_once __DIR__ . '/../vendor/autoload.php';

header('Content-Type: application/json');

// Sincronizar modelo si es necesario (cache 1 hora)
$lastSyncFile = __DIR__ . '/../cache/last_model_sync.txt';
$needsSync = true;

if (file_exists($lastSyncFile)) {
    $lastSync = (int)file_get_contents($lastSyncFile);
    if (time() - $lastSync < 3600) {  // 1 hora
        $needsSync = false;
    }
}

if ($needsSync) {
    $ch = curl_init('http://localhost/api/model_sync.php');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_exec($ch);
    curl_close($ch);
    
    file_put_contents($lastSyncFile, time());
}

// Procesar solicitud
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Método no permitido']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

if (!isset($input['text']) || empty($input['text'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Campo "text" requerido']);
    exit;
}

$text = $input['text'];

// Ejecutar clasificación con Python
$pythonExe = 'python';
$scriptPath = __DIR__ . '/../scripts/ml/classify.py';

$escapedText = escapeshellarg($text);
$command = "$pythonExe $scriptPath $escapedText 2>&1";

$output = shell_exec($command);
$result = json_decode($output, true);

if ($result === null) {
    http_response_code(500);
    echo json_encode([
        'error' => 'Error al procesar clasificación',
        'output' => $output
    ]);
    exit;
}

echo json_encode($result);
```

---

## 🚀 **FLUJO DE TRABAJO COMPLETO**

### **EN TU PC (LOCAL)**

```bash
# 1. Etiquetar nuevos datos
# Editar manualmente: data/train_data.csv

# 2. Entrenar modelo
cd scripts/ml
python train_model.py

# 3. Validar modelo
python validate_model.py

# 4. Versionar modelo
python version_model.py --version 1.0.1 --accuracy 0.85 --samples 200

# 5. Subir a almacenamiento
cd ../deploy
python upload_model.py

# 6. Commit y push SOLO de código y configuración
cd ../..
git add config/ml_config.json data/train_data.csv scripts/
git commit -m "Modelo v1.0.1 - Mejoras en clasificación"
git push origin main
```

### **EN EL SERVIDOR (AUTOMÁTICO)**

```bash
# 1. Pull de cambios
git pull origin main

# 2. Sincronización automática de modelo
# Se ejecuta automáticamente al hacer request a ml_classifier.php
# O manualmente:
cd scripts/deploy
python download_model.py

# 3. El modelo está listo para usar
```

---

## 📊 **MONITOREO Y MÉTRICAS**

**Archivo: `scripts/ml/validate_model.py`** (NUEVO)
```python
"""
Valida el modelo entrenado con métricas de calidad
"""
import json
import pickle
import pandas as pd
from pathlib import Path
from sklearn.metrics import classification_report, confusion_matrix

def validate():
    BASE_DIR = Path(__file__).resolve().parent.parent.parent
    MODEL_FILE = BASE_DIR / 'models/current/email_classifier.pkl'
    TEST_FILE = BASE_DIR / 'data/test_data.csv'  # Separado del train
    
    if not MODEL_FILE.exists():
        print("❌ Modelo no encontrado")
        return False
    
    if not TEST_FILE.exists():
        print("⚠️  No hay datos de prueba")
        return True
    
    # Cargar modelo y datos
    with open(MODEL_FILE, 'rb') as f:
        model = pickle.load(f)
    
    df = pd.read_csv(TEST_FILE)
    X_test = df['text']
    y_test = df['label']
    
    # Predecir
    y_pred = model.predict(X_test)
    
    # Métricas
    print("\n📊 REPORTE DE VALIDACIÓN")
    print("=" * 60)
    print(classification_report(y_test, y_pred))
    
    print("\nMatriz de Confusión:")
    print(confusion_matrix(y_test, y_pred))
    
    # Guardar métricas
    metrics = {
        'accuracy': (y_pred == y_test).mean(),
        'samples_tested': len(y_test),
        'report': classification_report(y_test, y_pred, output_dict=True)
    }
    
    with open(BASE_DIR / 'models/current/validation_metrics.json', 'w') as f:
        json.dump(metrics, f, indent=2)
    
    print(f"\n✅ Accuracy: {metrics['accuracy']:.2%}")
    
    return metrics['accuracy'] >= 0.75  # Umbral mínimo

if __name__ == '__main__':
    success = validate()
    exit(0 if success else 1)
```

---

## 🔐 **SEGURIDAD Y MEJORES PRÁCTICAS**

### **.gitignore actualizado**
```gitignore
# Modelos (muy pesados)
models/*.pkl
models/*/email_classifier.pkl
models/*/tfidf_vectorizer.pkl

# Mantener estructura
!models/.gitkeep
!models/current/.gitkeep

# Credenciales de almacenamiento
config/model_storage.json

# Cache
cache/last_model_sync.txt

# Python
__pycache__/
*.pyc
venv/
```

### **Variables de Entorno**
```bash
# .env (NO SE SUBE)
MODEL_STORAGE_TYPE=google_drive
MODEL_STORAGE_FOLDER_ID=1ABC...
GOOGLE_DRIVE_CLIENT_ID=...
GOOGLE_DRIVE_CLIENT_SECRET=...
GOOGLE_DRIVE_REFRESH_TOKEN=...

# O para S3
AWS_ACCESS_KEY_ID=...
AWS_SECRET_ACCESS_KEY=...
AWS_S3_BUCKET=my-ml-models
```

---

## 🎓 **VENTAJAS DE ESTA ARQUITECTURA**

✅ **Separación de Responsabilidades**
- Código y datos de entrenamiento en Git
- Modelos pesados en almacenamiento externo

✅ **Versionado Profesional**
- Cada modelo tiene versión, checksum y metadata
- Trazabilidad completa

✅ **Sincronización Automática**
- El servidor descarga modelos automáticamente
- No necesitas FTP/SSH manual

✅ **Escalabilidad**
- Fácil agregar más modelos
- Múltiples servidores pueden usar el mismo modelo

✅ **Seguridad**
- Checksum verifica integridad
- Credenciales separadas del código

✅ **CI/CD Ready**
- Integrable con GitHub Actions
- Despliegue automatizado

---

## 📦 **COSTOS Y OPCIONES**

| Opción | Costo | Límites | Recomendación |
|--------|-------|---------|---------------|
| **Google Drive** | GRATIS | 15 GB | ⭐ Ideal para empezar |
| **AWS S3** | ~$0.023/GB/mes | Ilimitado | ⭐⭐⭐ Producción |
| **Azure Blob** | ~$0.02/GB/mes | Ilimitado | ⭐⭐ Alternativa |
| **Servidor propio** | Variable | Espacio servidor | ⭐ Solo si ya tienes |

---

## 🔄 **PRÓXIMOS PASOS**

### **Fase 1: Setup Inicial (1-2 horas)**
1. ✅ Crear estructura de carpetas
2. ✅ Configurar .gitignore
3. ✅ Crear archivos de configuración
4. ✅ Configurar almacenamiento (Google Drive o S3)

### **Fase 2: Scripts de Deploy (2-3 horas)**
1. ✅ Implementar version_model.py
2. ✅ Implementar upload_model.py
3. ✅ Implementar download_model.py
4. ✅ Probar flujo completo local

### **Fase 3: Integración con Servidor (1-2 horas)**
1. ✅ Crear model_sync.php
2. ✅ Crear ml_classifier.php
3. ✅ Configurar cron job (opcional)
4. ✅ Probar desde servidor

### **Fase 4: Automatización (Opcional)**
1. ✅ GitHub Actions para validación
2. ✅ Webhooks para notificaciones
3. ✅ Dashboard de métricas
4. ✅ A/B testing de modelos

---

## 📞 **SOPORTE Y MANTENIMIENTO**

### **Comandos Útiles**
```bash
# Ver versión actual del modelo
cat config/ml_config.json | grep model_version

# Forzar sincronización en servidor
curl http://tu-dominio.com/api/model_sync.php

# Validar modelo local
python scripts/ml/validate_model.py

# Ver historial de versiones
ls -la models/archive/
```

### **Troubleshooting**
- **Error de checksum**: Resubir modelo
- **Modelo no descarga**: Verificar permisos de archivo
- **Predicciones incorrectas**: Reentrenar con más datos
- **Error de memoria**: Aumentar memory_limit en PHP

---

## 🎯 **CONCLUSIÓN**

Este plan te permite:
1. 🚀 **Entrenar localmente** sin preocuparte por Git
2. 📤 **Subir automáticamente** a la nube
3. 📥 **Descargar automáticamente** en producción
4. 🔄 **Versionar profesionalmente** todos los cambios
5. 📈 **Escalar** cuando tu proyecto crezca

**Siguiente paso:** ¿Quieres que implemente estos scripts ahora?
