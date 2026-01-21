# Guía de Apps Script - Sincronización Automática

Esta guía te ayudará a configurar Apps Script para sincronizar automáticamente los nuevos leads hacia el CRM.

---

## 📋 Tu Configuración

| Elemento               | Valor                                          |
| ---------------------- | ---------------------------------------------- |
| **Spreadsheet Origen** | `1W4Fz25lZjDCtq_PnlHajwnqzYi29IyPLWbFYLXYqyjM` |
| **Hoja Origen**        | `Inscripciones`                                |
| **Spreadsheet CRM**    | `1OvUj30VDxOLJuya0Kzi-k4Esac_F-_p8_N_XnP6YOms` |
| **Hoja CRM**           | `CRM_LEADS` (se crea automáticamente)          |

---

## 📋 Requisitos Previos

- ✅ Cuenta de servicio con acceso de **Lector** al spreadsheet origen
- ✅ Cuenta de servicio con acceso de **Editor** al spreadsheet CRM
- ✅ **La hoja `CRM_LEADS` se crea automáticamente con todos los datos** 🎉

---

## Paso 1: Abrir el Editor de Apps Script

1. Abre el spreadsheet **CRM** (destino): [Abrir CRM](https://docs.google.com/spreadsheets/d/1OvUj30VDxOLJuya0Kzi-k4Esac_F-_p8_N_XnP6YOms/edit)
2. Menú → **Extensiones** → **Apps Script**
3. Se abrirá el editor en una nueva pestaña

---

## Paso 2: Copiar el Código

1. **Borra** todo el contenido existente en `Código.gs`
2. **Copia y pega** el siguiente código:

```javascript
/**
 * SIG Posgrado UNAC - Sincronización entre Spreadsheets
 *
 * Este script sincroniza los datos de inscripciones desde el spreadsheet
 * de origen hacia el spreadsheet CRM, agregando columnas de gestión.
 *
 * ✨ Copia datos del origen + agrega columnas CRM automáticamente
 */

// ═══════════════════════════════════════════════════════════
// CONFIGURACIÓN - IDs de tus spreadsheets
// ═══════════════════════════════════════════════════════════
const CONFIG = {
  // Spreadsheet de ORIGEN (formularios de inscripción)
  SPREADSHEET_ORIGEN_ID: "1W4Fz25lZjDCtq_PnlHajwnqzYi29IyPLWbFYLXYqyjM",
  HOJA_ORIGEN: "Inscripciones",

  // Este spreadsheet (CRM - donde estás ejecutando el script)
  HOJA_CRM: "CRM_LEADS",

  // Columna del DNI en la hoja origen (C = 3)
  COLUMNA_DNI_ORIGEN: 3,

  // Columnas del origen que se copiarán
  COLUMNAS_ORIGEN: [
    "Fecha Registro",
    "Correo",
    "DNI",
    "Nombre",
    "Apellidos",
    "Unidad",
    "Programa",
    "Detalle_programa",
    "Domicilio",
    "Fecha_Nacimiento",
    "Teléfono",
    "Medio_Conocimiento",
    "Conocimiento_Pago",
    "Conocimiento_Inscripcion",
    "Envío Carpeta",
    "Revisión Carpeta",
    "Confirmación Carpeta",
  ],

  // Columnas adicionales para gestión CRM
  COLUMNAS_CRM: [
    "ESTADO_CRM",
    "ASESOR_ASIGNADO",
    "FECHA_GESTION",
    "ULTIMA_ACTUALIZACION",
    "OBSERVACIONES_CRM",
  ],

  // Estados posibles del CRM
  ESTADOS: {
    PENDIENTE: "PENDIENTE",
    CONTACTADO: "CONTACTADO",
    SEGUIMIENTO: "SEGUIMIENTO",
    INTERESADO: "INTERESADO",
    MATRICULADO: "MATRICULADO",
    BAJA: "BAJA",
  },
};

// ═══════════════════════════════════════════════════════════
// FUNCIÓN PRINCIPAL - Sincronizar datos
// ═══════════════════════════════════════════════════════════

/**
 * Sincroniza los datos del spreadsheet origen al CRM
 * Detecta nuevos registros por DNI y los agrega con columnas CRM
 */
function syncFromOrigen() {
  const ssCRM = SpreadsheetApp.getActiveSpreadsheet();

  // Abrir spreadsheet de origen
  let ssOrigen;
  try {
    ssOrigen = SpreadsheetApp.openById(CONFIG.SPREADSHEET_ORIGEN_ID);
  } catch (e) {
    Logger.log(
      "❌ Error: No se pudo acceder al spreadsheet origen. Verifica los permisos."
    );
    SpreadsheetApp.getUi().alert(
      "❌ Error: No se pudo acceder al spreadsheet origen.\n\n" +
        "Verifica que la cuenta de servicio tenga acceso de lectura."
    );
    return;
  }

  const hojaOrigen = ssOrigen.getSheetByName(CONFIG.HOJA_ORIGEN);
  if (!hojaOrigen) {
    Logger.log("❌ Error: No se encontró la hoja " + CONFIG.HOJA_ORIGEN);
    SpreadsheetApp.getUi().alert(
      "❌ Error: No se encontró la hoja '" + CONFIG.HOJA_ORIGEN + "'"
    );
    return;
  }

  // Crear o obtener hoja CRM
  const hojaCRM = createOrGetCrmSheet(ssCRM);

  // Obtener DNIs existentes en CRM
  const datosCRM = hojaCRM.getDataRange().getValues();
  const dnisExistentes = new Set();
  const colDniCRM = 2; // Columna C (DNI) en el CRM (índice 2)

  for (let i = 1; i < datosCRM.length; i++) {
    const dni = String(datosCRM[i][colDniCRM]).trim();
    if (dni) dnisExistentes.add(dni);
  }

  Logger.log("📊 DNIs existentes en CRM: " + dnisExistentes.size);

  // Obtener datos de origen
  const datosOrigen = hojaOrigen.getDataRange().getValues();
  const nuevosLeads = [];
  const ahora = new Date();

  for (let i = 1; i < datosOrigen.length; i++) {
    const fila = datosOrigen[i];
    const dni = String(fila[CONFIG.COLUMNA_DNI_ORIGEN - 1]).trim();

    // Si el DNI existe y NO está en el CRM
    if (dni && !dnisExistentes.has(dni)) {
      // Copiar todas las columnas del origen
      const nuevaFila = [];
      for (let j = 0; j < CONFIG.COLUMNAS_ORIGEN.length; j++) {
        nuevaFila.push(fila[j] || "");
      }

      // Agregar columnas CRM con valores iniciales
      nuevaFila.push(CONFIG.ESTADOS.PENDIENTE); // ESTADO_CRM
      nuevaFila.push(""); // ASESOR_ASIGNADO
      nuevaFila.push(ahora); // FECHA_GESTION
      nuevaFila.push(ahora); // ULTIMA_ACTUALIZACION
      nuevaFila.push(""); // OBSERVACIONES_CRM

      nuevosLeads.push(nuevaFila);
      dnisExistentes.add(dni);
    }
  }

  // Agregar nuevos leads al CRM
  if (nuevosLeads.length > 0) {
    const ultimaFila = hojaCRM.getLastRow();
    const totalColumnas =
      CONFIG.COLUMNAS_ORIGEN.length + CONFIG.COLUMNAS_CRM.length;

    hojaCRM
      .getRange(ultimaFila + 1, 1, nuevosLeads.length, totalColumnas)
      .setValues(nuevosLeads);

    Logger.log(
      "✅ Se agregaron " + nuevosLeads.length + " nuevos leads al CRM"
    );
    SpreadsheetApp.getUi().alert(
      "✅ Sincronización completada!\n\n" +
        "Se agregaron " +
        nuevosLeads.length +
        " nuevos leads al CRM."
    );
  } else {
    Logger.log("ℹ️ No hay nuevos leads para sincronizar");
    SpreadsheetApp.getUi().alert(
      "ℹ️ No hay nuevos leads para sincronizar.\n\nTodos los registros ya están en el CRM."
    );
  }

  return nuevosLeads.length;
}

// ═══════════════════════════════════════════════════════════
// FUNCIÓN PARA CREAR LA HOJA CRM
// ═══════════════════════════════════════════════════════════

/**
 * Crea la hoja CRM con encabezados combinados (origen + CRM)
 */
function createOrGetCrmSheet(ss) {
  let hojaCRM = ss.getSheetByName(CONFIG.HOJA_CRM);

  if (!hojaCRM) {
    Logger.log("📝 Creando hoja " + CONFIG.HOJA_CRM + "...");

    // Crear la hoja
    hojaCRM = ss.insertSheet(CONFIG.HOJA_CRM);

    // Combinar headers: columnas origen + columnas CRM
    const todosHeaders = [...CONFIG.COLUMNAS_ORIGEN, ...CONFIG.COLUMNAS_CRM];

    // Agregar encabezados
    const headerRange = hojaCRM.getRange(1, 1, 1, todosHeaders.length);
    headerRange.setValues([todosHeaders]);

    // Formatear encabezados de origen (azul)
    hojaCRM
      .getRange(1, 1, 1, CONFIG.COLUMNAS_ORIGEN.length)
      .setBackground("#1a73e8")
      .setFontColor("#ffffff")
      .setFontWeight("bold")
      .setHorizontalAlignment("center");

    // Formatear encabezados CRM (verde)
    hojaCRM
      .getRange(
        1,
        CONFIG.COLUMNAS_ORIGEN.length + 1,
        1,
        CONFIG.COLUMNAS_CRM.length
      )
      .setBackground("#0f9d58")
      .setFontColor("#ffffff")
      .setFontWeight("bold")
      .setHorizontalAlignment("center");

    // Congelar primera fila
    hojaCRM.setFrozenRows(1);

    // Agregar validación de datos para ESTADO_CRM (dropdown)
    const estadosLista = Object.values(CONFIG.ESTADOS);
    const reglaEstados = SpreadsheetApp.newDataValidation()
      .requireValueInList(estadosLista, true)
      .setAllowInvalid(false)
      .build();

    // Columna de ESTADO_CRM
    const colEstado = CONFIG.COLUMNAS_ORIGEN.length + 1;
    hojaCRM.getRange(2, colEstado, 998, 1).setDataValidation(reglaEstados);

    Logger.log("✅ Hoja " + CONFIG.HOJA_CRM + " creada exitosamente");
    SpreadsheetApp.getUi().alert(
      '✅ Hoja "' +
        CONFIG.HOJA_CRM +
        '" creada!\n\n' +
        "Columnas azules = Datos del origen\n" +
        "Columnas verdes = Gestión CRM"
    );
  }

  return hojaCRM;
}

/**
 * Función para crear la hoja desde el menú
 */
function crearHojaCRM() {
  createOrGetCrmSheet(SpreadsheetApp.getActiveSpreadsheet());
}

// ═══════════════════════════════════════════════════════════
// TRIGGERS AUTOMÁTICOS
// ═══════════════════════════════════════════════════════════

/**
 * Configura trigger para sincronización cada 5 minutos
 */
function setupTriggers() {
  // Eliminar triggers existentes
  ScriptApp.getProjectTriggers().forEach((t) => ScriptApp.deleteTrigger(t));

  // Crear trigger cada 5 minutos
  ScriptApp.newTrigger("syncFromOrigen").timeBased().everyMinutes(5).create();

  Logger.log("✅ Trigger configurado");
  SpreadsheetApp.getUi().alert(
    "✅ Sincronización automática activada!\n\n" +
      "Los nuevos leads se importarán cada 5 minutos."
  );
}

/**
 * Elimina todos los triggers
 */
function removeTriggers() {
  ScriptApp.getProjectTriggers().forEach((t) => ScriptApp.deleteTrigger(t));
  SpreadsheetApp.getUi().alert("🗑️ Sincronización automática desactivada");
}

// ═══════════════════════════════════════════════════════════
// UTILIDADES
// ═══════════════════════════════════════════════════════════

/**
 * Prueba la conexión a ambos spreadsheets
 */
function testConnection() {
  let mensaje = "📊 CONEXIÓN\n\n";

  // CRM (este spreadsheet)
  const ssCRM = SpreadsheetApp.getActiveSpreadsheet();
  mensaje += "✅ CRM: " + ssCRM.getName() + "\n";

  // Origen
  try {
    const ssOrigen = SpreadsheetApp.openById(CONFIG.SPREADSHEET_ORIGEN_ID);
    const hojaOrigen = ssOrigen.getSheetByName(CONFIG.HOJA_ORIGEN);
    if (hojaOrigen) {
      mensaje += "✅ Origen: " + ssOrigen.getName() + "\n";
      mensaje +=
        "   Hoja: " +
        CONFIG.HOJA_ORIGEN +
        " (" +
        hojaOrigen.getLastRow() +
        " filas)\n";
    } else {
      mensaje += "⚠️ Origen: Hoja '" + CONFIG.HOJA_ORIGEN + "' no encontrada\n";
    }
  } catch (e) {
    mensaje += "❌ Origen: Sin acceso\n";
  }

  Logger.log(mensaje);
  SpreadsheetApp.getUi().alert(mensaje);
}

/**
 * Menú personalizado
 */
function onOpen() {
  SpreadsheetApp.getUi()
    .createMenu("🔄 SIG Posgrado")
    .addItem("📥 Sincronizar ahora", "syncFromOrigen")
    .addItem("📋 Crear hoja CRM", "crearHojaCRM")
    .addSeparator()
    .addItem("⚙️ Activar sync automático (5 min)", "setupTriggers")
    .addItem("🗑️ Desactivar sync automático", "removeTriggers")
    .addSeparator()
    .addItem("🔍 Probar conexión", "testConnection")
    .addToUi();
}
```

---

## Paso 3: Guardar y Autorizar

1. Clic en **💾 Guardar** (Ctrl+S)
2. Nombra el proyecto: `SIG Posgrado Sync`
3. Clic en **Ejecutar** → selecciona `testConnection`
4. Aparecerá ventana de autorización:
   - Clic en **"Revisar permisos"**
   - Selecciona tu cuenta
   - Clic en **"Avanzado"** → **"Ir a SIG Posgrado Sync"**
   - Clic en **"Permitir"**

---

## Paso 4: Probar la Sincronización

1. **Recarga** la hoja de Google Sheets (F5)
2. Verás el menú **🔄 SIG Posgrado**
3. Clic en **🔍 Probar conexión** - debe mostrar ✅ para ambos spreadsheets
4. Clic en **📥 Sincronizar ahora** - importará todos los leads nuevos

---

## Paso 5: Activar Sync Automático

1. Menú **🔄 SIG Posgrado** → **⚙️ Activar sync automático**
2. Cada 5 minutos se verificarán nuevos leads

---

## 📊 Estructura de la Hoja CRM

La hoja `CRM_LEADS` tendrá:

| Columnas Origen (Azul)     | Columnas CRM (Verde) |
| -------------------------- | -------------------- |
| Fecha Registro             | ESTADO_CRM           |
| Correo                     | ASESOR_ASIGNADO      |
| DNI                        | FECHA_GESTION        |
| Nombre                     | ULTIMA_ACTUALIZACION |
| Apellidos                  | OBSERVACIONES_CRM    |
| Unidad                     |                      |
| Programa                   |                      |
| ... (todas las originales) |                      |

---

## ❓ Solución de Problemas

| Problema                                   | Solución                                                             |
| ------------------------------------------ | -------------------------------------------------------------------- |
| "No se pudo acceder al spreadsheet origen" | Comparte el spreadsheet origen con la cuenta de servicio como Lector |
| No aparece el menú                         | Recarga la página (F5)                                               |
| Error de permisos                          | Autoriza el script (Paso 3)                                          |

---

## 🔗 Conexión con la Plataforma PHP

Actualiza tu archivo `.env`:

```env
GOOGLE_SPREADSHEET_ID=1OvUj30VDxOLJuya0Kzi-k4Esac_F-_p8_N_XnP6YOms
```

La plataforma PHP leerá la hoja `CRM_LEADS` que contiene todos los datos fusionados.
