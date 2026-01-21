"""
Email Classifier - Classification Script
Clasifica un texto de email usando el modelo entrenado
Uso: python classify.py "texto del email"
"""
import sys
import json
import pickle
from pathlib import Path

# Rutas
BASE_DIR = Path(__file__).resolve().parent.parent.parent
MODEL_FILE = BASE_DIR / 'models' / 'email_classifier.pkl'

def classify(text):
    """Clasifica el texto y devuelve la predicción con confianza"""
    
    if not MODEL_FILE.exists():
        return {
            'error': 'Modelo no encontrado',
            'prediction': 'DESCONOCIDO',
            'confidence': 0
        }
    
    try:
        # Cargar modelo
        with open(MODEL_FILE, 'rb') as f:
            model = pickle.load(f)
        
        # Predecir
        prediction = model.predict([text])[0]
        
        # Obtener confianza (distancia al hiperplano para SVM)
        try:
            decision = model.decision_function([text])
            # Normalizar a pseudo-probabilidad
            confidence = float(max(abs(decision[0])) / (1 + max(abs(decision[0]))))
        except:
            confidence = 0.8  # Default si no hay decision_function
        
        return {
            'prediction': prediction,
            'confidence': round(confidence, 2)
        }
        
    except Exception as e:
        return {
            'error': str(e),
            'prediction': 'ERROR',
            'confidence': 0
        }

if __name__ == '__main__':
    if len(sys.argv) < 2:
        print(json.dumps({'error': 'Texto requerido', 'prediction': 'ERROR', 'confidence': 0}))
        sys.exit(1)
    
    text = ' '.join(sys.argv[1:])
    result = classify(text)
    print(json.dumps(result))
