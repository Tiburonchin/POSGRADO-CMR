"""
Email Classifier - Preprocessing Script
Prepara los datos del JSON para entrenamiento
"""
import json
import os
import re
import pandas as pd
from pathlib import Path

# Rutas
BASE_DIR = Path(__file__).resolve().parent.parent.parent
DATA_DIR = BASE_DIR / 'data'
CACHE_FILE = DATA_DIR / 'emails_cache.json'
TRAIN_FILE = DATA_DIR / 'train_data.csv'

def clean_text(text):
    """Limpia y normaliza el texto"""
    if not text:
        return ""
    
    # Minúsculas
    text = text.lower()
    
    # Eliminar URLs
    text = re.sub(r'http\S+|www\S+', '', text)
    
    # Eliminar emails
    text = re.sub(r'\S+@\S+', '', text)
    
    # Eliminar caracteres especiales pero mantener acentos
    text = re.sub(r'[^\w\sáéíóúñü]', ' ', text)
    
    # Eliminar múltiples espacios
    text = re.sub(r'\s+', ' ', text).strip()
    
    return text

def prepare_training_data():
    """Lee el cache JSON y genera CSV para entrenamiento"""
    
    if not CACHE_FILE.exists():
        print(f"❌ Error: No existe {CACHE_FILE}")
        print("   Ejecuta primero la sincronización desde el dashboard.")
        return False
    
    with open(CACHE_FILE, 'r', encoding='utf-8') as f:
        emails = json.load(f)
    
    print(f"📧 Cargados {len(emails)} correos del cache")
    
    # Filtrar solo los que tienen clasificación
    labeled = [e for e in emails if e.get('classification')]
    print(f"🏷️  {len(labeled)} correos con etiqueta")
    
    if len(labeled) < 10:
        print("⚠️  Muy pocos datos etiquetados. Se recomienda mínimo 50.")
        print("   Usa 'auto_label' en la API para etiquetar automáticamente.")
    
    # Crear DataFrame
    data = []
    for email in labeled:
        text = clean_text(email.get('subject', '') + ' ' + email.get('body', ''))
        label = email.get('classification', 'OTRO')
        
        if text.strip():
            data.append({
                'text': text,
                'label': label,
                'verified': email.get('manually_verified', False)
            })
    
    df = pd.DataFrame(data)
    
    # Guardar CSV
    df.to_csv(TRAIN_FILE, index=False, encoding='utf-8')
    print(f"✅ Guardado {TRAIN_FILE}")
    print(f"   - Total ejemplos: {len(df)}")
    print(f"   - Distribución de clases:")
    print(df['label'].value_counts().to_string())
    
    return True

if __name__ == '__main__':
    print("=" * 50)
    print("📊 Preparación de Datos para Entrenamiento")
    print("=" * 50)
    prepare_training_data()
