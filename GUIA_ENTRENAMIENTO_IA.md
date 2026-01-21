# 📚 Guía de Entrenamiento del Modelo de IA para Correos

## Introducción

Este documento explica cómo entrenar el modelo de Machine Learning para clasificar correctamente los correos de admisión.

---

## 1. Preparar Datos de Entrenamiento

### Paso 1: Sincronizar Correos

1. Ve al **Centro de Control de Admisión** (módulo Email)
2. Clic en **"Sincronizar Gmail"**
3. Espera a que se complete (verás un mensaje con el total)

### Paso 2: Auto-Etiquetar

1. Clic en **"Auto-Etiquetar"**
2. El sistema clasificará automáticamente usando reglas de palabras clave:
   - **VOUCHER**: voucher, comprobante, pago, depósito, transferencia, constancia de pago
   - **INSCRIPCION**: inscripción, matrícula, postulante, admisión
   - **OTRO**: cualquier otro correo

### Paso 3: Revisar y Corregir (MUY IMPORTANTE)

1. Revisa los correos en la lista
2. Si la clasificación es incorrecta:
   - Selecciona el correo
   - Clic en el botón de la categoría correcta (💶 Voucher, 📝 Inscripción, 📧 Otro)
3. **Entre más correcciones hagas, mejor será el modelo**

---

## 2. Entrenar el Modelo

### Paso 1: Verificar Datos

Asegúrate de tener al menos **30-50 correos etiquetados** para un buen entrenamiento.

### Paso 2: Ejecutar Entrenamiento

1. Clic en **"Entrenar Modelo"** (botón morado)
2. Espera el proceso (puede tardar 10-30 segundos)
3. Verás un mensaje de confirmación

### Paso 3: Verificar Resultados

El sistema mostrará:

- **Accuracy**: Precisión general (busca >80%)
- **Cross-Validation Score**: Consistencia del modelo

---

## 3. Usar el Modelo

### Clasificación Manual

1. Selecciona un correo nuevo (sin clasificar)
2. Clic en **"🤖 Clasificar con IA"**
3. El sistema mostrará la predicción con porcentaje de confianza

### Clasificación Automática

- Los correos nuevos serán clasificados automáticamente al sincronizar
- Los correos clasificados con >80% confianza se etiquetarán en Gmail

---

## 4. Mejorar el Modelo (Aprendizaje Continuo)

### Proceso de Mejora

1. **Corregir errores**: Cuando el modelo se equivoque, corrige la clasificación
2. **Re-entrenar**: Después de 20-30 correcciones, entrena de nuevo
3. **Repetir**: El modelo mejora con más datos correctos

### Consejos para Mejores Resultados

| ✅ Hacer                                    | ❌ Evitar                   |
| ------------------------------------------- | --------------------------- |
| Etiquetar mínimo 50 correos                 | Entrenar con <20 correos    |
| Incluir ejemplos variados                   | Usar solo correos similares |
| Corregir todas las predicciones incorrectas | Ignorar errores del modelo  |
| Re-entrenar periódicamente                  | Entrenar una sola vez       |

---

## 5. Archivos del Sistema

| Archivo                | Ubicación                     | Descripción           |
| ---------------------- | ----------------------------- | --------------------- |
| Cache de correos       | `data/emails_cache.json`      | Correos sincronizados |
| Datos de entrenamiento | `data/train_data.csv`         | Datos procesados      |
| Modelo entrenado       | `models/email_classifier.pkl` | Modelo ML             |

---

## 6. Ejecutar Manualmente (Avanzado)

Si prefieres ejecutar desde la terminal:

```bash
# 1. Preprocesar datos
python scripts/ml/preprocess.py

# 2. Entrenar modelo
python scripts/ml/train_model.py

# 3. Clasificar un texto
python scripts/ml/classify.py "Envío mi voucher de pago para inscripción"
```

---

## 7. Solución de Problemas

### "Modelo no entrenado"

- Ejecuta primero "Auto-Etiquetar" y luego "Entrenar Modelo"

### Baja precisión (<70%)

- Necesitas más datos etiquetados
- Revisa que las etiquetas sean correctas

### Python no encontrado

- Verifica que Python esté en el PATH del sistema
- Ejecuta: `pip install -r scripts/ml/requirements.txt`
