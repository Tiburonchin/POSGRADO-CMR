"""
Email Classifier - Model Training Script
Entrena un modelo de clasificación usando TF-IDF + SVM
"""
import os
import sys
import json
import pickle
import pandas as pd
from pathlib import Path

# Rutas
BASE_DIR = Path(__file__).resolve().parent.parent.parent
DATA_DIR = BASE_DIR / 'data'
MODELS_DIR = BASE_DIR / 'models'
TRAIN_FILE = DATA_DIR / 'train_data.csv'
MODEL_FILE = MODELS_DIR / 'email_classifier.pkl'
VECTORIZER_FILE = MODELS_DIR / 'tfidf_vectorizer.pkl'

def train_model():
    """Entrena el modelo de clasificación"""
    
    # Verificar datos
    if not TRAIN_FILE.exists():
        print("❌ Error: No existe train_data.csv")
        print("   Ejecuta primero: python preprocess.py")
        return False
    
    # Cargar datos
    df = pd.read_csv(TRAIN_FILE)
    print(f"📊 Cargados {len(df)} ejemplos de entrenamiento")
    
    if len(df) < 10:
        print("⚠️  Muy pocos datos. Se recomienda mínimo 50 ejemplos.")
        print("   Continúa de todos modos para fines demostrativos...")
    
    # Importar sklearn
    try:
        from sklearn.feature_extraction.text import TfidfVectorizer
        from sklearn.svm import LinearSVC
        from sklearn.pipeline import Pipeline
        from sklearn.model_selection import train_test_split, cross_val_score
        from sklearn.metrics import classification_report
    except ImportError:
        print("❌ Error: sklearn no instalado")
        print("   Ejecuta: pip install scikit-learn pandas")
        return False
    
    X = df['text'].fillna('')
    y = df['label']
    
    # Split train/test
    X_train, X_test, y_train, y_test = train_test_split(
        X, y, test_size=0.2, random_state=42, stratify=y if len(df) >= 5 else None
    )
    
    print(f"   Train: {len(X_train)}, Test: {len(X_test)}")
    
    # Crear pipeline
    pipeline = Pipeline([
        ('tfidf', TfidfVectorizer(
            max_features=5000,
            ngram_range=(1, 2),  # Unigramas y bigramas
            min_df=1,
            max_df=0.95,
            sublinear_tf=True
        )),
        ('classifier', LinearSVC(
            C=1.0,
            class_weight='balanced',
            max_iter=10000,
            random_state=42
        ))
    ])
    
    # Entrenar
    print("\n🤖 Entrenando modelo...")
    pipeline.fit(X_train, y_train)
    
    # Evaluar
    print("\n📈 Evaluación en conjunto de prueba:")
    y_pred = pipeline.predict(X_test)
    
    if len(X_test) >= 3:
        print(classification_report(y_test, y_pred, zero_division=0))
    else:
        accuracy = (y_pred == y_test).mean()
        print(f"   Accuracy: {accuracy:.2%}")
    
    # Cross-validation si hay suficientes datos
    if len(df) >= 10:
        cv_scores = cross_val_score(pipeline, X, y, cv=min(5, len(df) // 2))
        print(f"\n🔄 Cross-Validation Score: {cv_scores.mean():.2%} (+/- {cv_scores.std() * 2:.2%})")
    
    # Guardar modelo
    MODELS_DIR.mkdir(exist_ok=True)
    
    with open(MODEL_FILE, 'wb') as f:
        pickle.dump(pipeline, f)
    
    print(f"\n✅ Modelo guardado en: {MODEL_FILE}")
    
    # Guardar vocabulario para debug
    vocab_sample = list(pipeline.named_steps['tfidf'].vocabulary_.keys())[:50]
    print(f"\n📝 Muestra de vocabulario TF-IDF: {vocab_sample[:10]}...")
    
    return True

if __name__ == '__main__':
    print("=" * 50)
    print("🧠 Entrenamiento de Clasificador de Emails")
    print("=" * 50)
    
    success = train_model()
    
    if success:
        print("\n🎉 Entrenamiento completado exitosamente!")
        print("   El modelo está listo para clasificar nuevos correos.")
    else:
        print("\n😞 El entrenamiento falló. Revisa los errores arriba.")
        sys.exit(1)
