# Apps Script FINAL - SIG Posgrado UNAC

**SIN DUPLICADOS** - Verificación estricta por DNI + Teléfono

---

## 📝 Script Completo

```javascript
/**
 * SIG POSGRADO UNAC - SCRIPT FINAL SIN DUPLICADOS
 *
 * Deduplicación ESTRICTA por DNI y Teléfono
 */

const CONFIG = {
  SPREADSHEET_ORIGEN_ID: "1W4Fz25lZjDCtq_PnlHajwnqzYi29IyPLWbFYLXYqyjM",
  HOJA_ORIGEN: "Inscripciones",
  HOJA_CRM: "CRM_LEADS",
  COL_DNI: 2,
  COL_TELEFONO: 10,

  HEADERS_ORIGEN: [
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

  HEADERS_CRM: [
    "estado_crm",
    "asesor_asignado",
    "fecha_gestion",
    "ultima_actualizacion",
    "observaciones_crm",
    "id",
  ],

  ESTADOS: [
    "NUEVO",
    "CONTACTADO",
    "SEGUIMIENTO",
    "INTERESADO",
    "MATRICULADO",
    "BAJA",
  ],
};

// ══════════════════════════════════════════════════════════════════════════
// NORMALIZACIÓN ESTRICTA
// ══════════════════════════════════════════════════════════════════════════

function normalizarDNI(valor) {
  if (!valor) return null;
  // Remover TODO excepto dígitos, luego tomar los últimos 8 dígitos
  let dni = String(valor).replace(/[^0-9]/g, "");
  if (dni.length < 8) return null;
  // Tomar SOLO los últimos 8 dígitos para comparación
  return dni.slice(-8);
}

function normalizarTelefono(valor) {
  if (!valor) return null;
  let tel = String(valor).replace(/[^0-9]/g, "");
  if (tel.length < 9) return null;
  // Tomar SOLO los últimos 9 dígitos
  return tel.slice(-9);
}

// ══════════════════════════════════════════════════════════════════════════
// SINCRONIZACIÓN SIN DUPLICADOS
// ══════════════════════════════════════════════════════════════════════════

function syncFromOrigen() {
  Logger.log("═══════════════════════════════════════════");
  Logger.log("🔄 SYNC: " + new Date().toLocaleString());

  let ssOrigen;
  try {
    ssOrigen = SpreadsheetApp.openById(CONFIG.SPREADSHEET_ORIGEN_ID);
  } catch (e) {
    Logger.log("❌ Sin acceso al origen");
    return;
  }

  const hojaOrigen = ssOrigen.getSheetByName(CONFIG.HOJA_ORIGEN);
  if (!hojaOrigen) {
    Logger.log("❌ Hoja origen no encontrada");
    return;
  }

  const ssCRM = SpreadsheetApp.getActiveSpreadsheet();
  const hojaCRM = crearObtenerHojaCRM(ssCRM);

  // ═══════════════════════════════════════════════════════════════════════
  // CONSTRUIR SET DE CLAVES EXISTENTES (DNI + TELÉFONO)
  // ═══════════════════════════════════════════════════════════════════════
  const datosCRM = hojaCRM.getDataRange().getValues();
  const dniExistentes = new Set();
  const telExistentes = new Set();
  let ultimoId = 0;

  const colId = CONFIG.HEADERS_ORIGEN.length + CONFIG.HEADERS_CRM.indexOf("id");

  for (let i = 1; i < datosCRM.length; i++) {
    const dni = normalizarDNI(datosCRM[i][CONFIG.COL_DNI]);
    const tel = normalizarTelefono(datosCRM[i][CONFIG.COL_TELEFONO]);

    if (dni) dniExistentes.add(dni);
    if (tel) telExistentes.add(tel);

    const id = parseInt(datosCRM[i][colId]);
    if (!isNaN(id) && id > ultimoId) ultimoId = id;
  }

  Logger.log("📊 DNIs existentes: " + dniExistentes.size);
  Logger.log("📊 Teléfonos existentes: " + telExistentes.size);
  Logger.log("📊 Último ID: " + ultimoId);

  // ═══════════════════════════════════════════════════════════════════════
  // PROCESAR ORIGEN - VERIFICAR DUPLICADOS
  // ═══════════════════════════════════════════════════════════════════════
  const datosOrigen = hojaOrigen.getDataRange().getValues();
  const nuevos = [];
  const ahora = new Date();
  let nuevoId = ultimoId;
  let duplicados = 0;
  let sinId = 0;

  for (let i = 1; i < datosOrigen.length; i++) {
    const fila = datosOrigen[i];
    const dniRaw = fila[CONFIG.COL_DNI];
    const telRaw = fila[CONFIG.COL_TELEFONO];

    const dni = normalizarDNI(dniRaw);
    const tel = normalizarTelefono(telRaw);

    // ═══ VERIFICACIÓN ESTRICTA DE DUPLICADOS ═══
    let esDuplicado = false;

    // Si tiene DNI y ya existe → duplicado
    if (dni && dniExistentes.has(dni)) {
      esDuplicado = true;
      Logger.log("⏭️ Duplicado DNI: " + dni + " (fila " + (i + 1) + ")");
    }

    // Si tiene teléfono y ya existe → duplicado
    if (tel && telExistentes.has(tel)) {
      esDuplicado = true;
      Logger.log("⏭️ Duplicado Tel: " + tel + " (fila " + (i + 1) + ")");
    }

    if (esDuplicado) {
      duplicados++;
      continue;
    }

    // Debe tener al menos DNI o teléfono válido
    if (!dni && !tel) {
      sinId++;
      continue;
    }

    // ═══ NUEVO LEAD ═══
    nuevoId++;

    const nueva = [];
    for (let j = 0; j < CONFIG.HEADERS_ORIGEN.length; j++) {
      nueva.push(fila[j] !== undefined ? fila[j] : "");
    }

    nueva.push("NUEVO"); // estado_crm
    nueva.push(""); // asesor_asignado
    nueva.push(ahora); // fecha_gestion
    nueva.push(ahora); // ultima_actualizacion
    nueva.push(""); // observaciones_crm
    nueva.push(nuevoId); // id

    nuevos.push(nueva);

    // Agregar a sets para evitar duplicados en el mismo lote
    if (dni) dniExistentes.add(dni);
    if (tel) telExistentes.add(tel);

    Logger.log("✅ Nuevo: DNI=" + dni + ", Tel=" + tel + ", ID=" + nuevoId);
  }

  Logger.log("═══════════════════════════════════════════");
  Logger.log("� Duplicados omitidos: " + duplicados);
  Logger.log("📊 Sin identificador: " + sinId);
  Logger.log("� Nuevos para agregar: " + nuevos.length);

  // ═══════════════════════════════════════════════════════════════════════
  // AGREGAR NUEVOS
  // ═══════════════════════════════════════════════════════════════════════
  if (nuevos.length > 0) {
    const ultima = hojaCRM.getLastRow();
    const cols = CONFIG.HEADERS_ORIGEN.length + CONFIG.HEADERS_CRM.length;
    hojaCRM.getRange(ultima + 1, 1, nuevos.length, cols).setValues(nuevos);

    Logger.log("✅ Agregados: " + nuevos.length);
    try {
      SpreadsheetApp.getUi().alert(
        "✅ Sincronización\n\n" +
          "Nuevos: " +
          nuevos.length +
          "\n" +
          "Duplicados omitidos: " +
          duplicados
      );
    } catch (e) {}
  } else {
    Logger.log("ℹ️ Sin nuevos leads");
    try {
      SpreadsheetApp.getUi().alert("ℹ️ No hay nuevos leads (todos ya existen)");
    } catch (e) {}
  }
}

// ══════════════════════════════════════════════════════════════════════════
// CREAR HOJA CRM
// ══════════════════════════════════════════════════════════════════════════

function crearObtenerHojaCRM(ss) {
  let hoja = ss.getSheetByName(CONFIG.HOJA_CRM);

  if (!hoja) {
    Logger.log("📝 Creando hoja CRM...");
    hoja = ss.insertSheet(CONFIG.HOJA_CRM);

    const headers = [...CONFIG.HEADERS_ORIGEN, ...CONFIG.HEADERS_CRM];
    hoja.getRange(1, 1, 1, headers.length).setValues([headers]);

    hoja
      .getRange(1, 1, 1, CONFIG.HEADERS_ORIGEN.length)
      .setBackground("#1a73e8")
      .setFontColor("#fff")
      .setFontWeight("bold");
    hoja
      .getRange(
        1,
        CONFIG.HEADERS_ORIGEN.length + 1,
        1,
        CONFIG.HEADERS_CRM.length
      )
      .setBackground("#0f9d58")
      .setFontColor("#fff")
      .setFontWeight("bold");
    hoja.setFrozenRows(1);

    const regla = SpreadsheetApp.newDataValidation()
      .requireValueInList(CONFIG.ESTADOS, true)
      .build();
    hoja
      .getRange(2, CONFIG.HEADERS_ORIGEN.length + 1, 5000, 1)
      .setDataValidation(regla);
  }

  return hoja;
}

// ══════════════════════════════════════════════════════════════════════════
// LIMPIAR DUPLICADOS EXISTENTES
// ══════════════════════════════════════════════════════════════════════════

function limpiarDuplicados() {
  const hoja = SpreadsheetApp.getActiveSpreadsheet().getSheetByName(
    CONFIG.HOJA_CRM
  );
  if (!hoja) return;

  const datos = hoja.getDataRange().getValues();
  const dniVisto = new Set();
  const telVisto = new Set();
  const eliminar = [];

  for (let i = 1; i < datos.length; i++) {
    const dni = normalizarDNI(datos[i][CONFIG.COL_DNI]);
    const tel = normalizarTelefono(datos[i][CONFIG.COL_TELEFONO]);

    let esDup = false;

    if (dni && dniVisto.has(dni)) esDup = true;
    if (tel && telVisto.has(tel)) esDup = true;

    if (esDup || (!dni && !tel)) {
      eliminar.push(i + 1);
    } else {
      if (dni) dniVisto.add(dni);
      if (tel) telVisto.add(tel);
    }
  }

  if (eliminar.length > 0) {
    eliminar.sort((a, b) => b - a).forEach((f) => hoja.deleteRow(f));
    SpreadsheetApp.getUi().alert("✅ Eliminadas " + eliminar.length + " filas");
  } else {
    SpreadsheetApp.getUi().alert("✅ Sin duplicados");
  }
}

// ══════════════════════════════════════════════════════════════════════════
// RECREAR DESDE CERO
// ══════════════════════════════════════════════════════════════════════════

function recrearHojaCRM() {
  const ui = SpreadsheetApp.getUi();
  if (
    ui.alert("⚠️ ¿Eliminar y recrear?", ui.ButtonSet.YES_NO) !== ui.Button.YES
  )
    return;

  const ss = SpreadsheetApp.getActiveSpreadsheet();
  const existente = ss.getSheetByName(CONFIG.HOJA_CRM);
  if (existente) ss.deleteSheet(existente);

  syncFromOrigen();
}

// ══════════════════════════════════════════════════════════════════════════
// ESTADÍSTICAS
// ══════════════════════════════════════════════════════════════════════════

function estadisticas() {
  const hoja = SpreadsheetApp.getActiveSpreadsheet().getSheetByName(
    CONFIG.HOJA_CRM
  );
  if (!hoja) return;

  const datos = hoja.getDataRange().getValues();
  const total = datos.length - 1;
  const porEstado = {};
  const porUnidad = {};

  for (let i = 1; i < datos.length; i++) {
    const estado = datos[i][CONFIG.HEADERS_ORIGEN.length] || "SIN";
    const unidad = String(datos[i][5] || "OTROS").toUpperCase();
    porEstado[estado] = (porEstado[estado] || 0) + 1;
    porUnidad[unidad] = (porUnidad[unidad] || 0) + 1;
  }

  let msg = "📊 Total: " + total + "\n\nPor Estado:\n";
  Object.keys(porEstado).forEach(
    (e) => (msg += e + ": " + porEstado[e] + "\n")
  );
  msg += "\nPor Facultad:\n";
  Object.keys(porUnidad)
    .sort((a, b) => porUnidad[b] - porUnidad[a])
    .forEach((u) => {
      msg += u + ": " + porUnidad[u] + "\n";
    });

  SpreadsheetApp.getUi().alert(msg);
}

// ══════════════════════════════════════════════════════════════════════════
// DIAGNÓSTICO
// ══════════════════════════════════════════════════════════════════════════

function diagnosticar() {
  const ss = SpreadsheetApp.getActiveSpreadsheet();
  const hoja = ss.getSheetByName(CONFIG.HOJA_CRM);

  let msg = "🔍 DIAGNÓSTICO\n\n";
  msg += "CRM: " + ss.getName() + "\n";
  msg += "ID: " + ss.getId() + "\n\n";

  if (hoja) {
    const headers = hoja.getRange(1, 1, 1, hoja.getLastColumn()).getValues()[0];
    msg += "Headers: " + headers.length + "\n";
    msg += "Filas: " + (hoja.getLastRow() - 1) + "\n\n";
    msg += "Columnas:\n";
    headers.forEach((h, i) => (msg += i + 1 + ". " + h + "\n"));
  } else {
    msg += "⚠️ Hoja CRM no existe";
  }

  SpreadsheetApp.getUi().alert(msg);
}

function testConexion() {
  let msg = "🔍 CONEXIÓN\n\n";

  msg += "📊 CRM: " + SpreadsheetApp.getActiveSpreadsheet().getName() + "\n";

  try {
    const origen = SpreadsheetApp.openById(CONFIG.SPREADSHEET_ORIGEN_ID);
    const hoja = origen.getSheetByName(CONFIG.HOJA_ORIGEN);
    msg += "📥 Origen: " + origen.getName() + "\n";
    msg += "   Filas: " + (hoja ? hoja.getLastRow() - 1 : "N/A");
  } catch (e) {
    msg += "❌ Sin acceso al origen";
  }

  SpreadsheetApp.getUi().alert(msg);
}

// ══════════════════════════════════════════════════════════════════════════
// TRIGGERS
// ══════════════════════════════════════════════════════════════════════════

function activarSync1Min() {
  ScriptApp.getProjectTriggers().forEach((t) => ScriptApp.deleteTrigger(t));
  ScriptApp.newTrigger("syncFromOrigen").timeBased().everyMinutes(1).create();
  SpreadsheetApp.getUi().alert("✅ Sync cada 1 min");
}

function activarSync5Min() {
  ScriptApp.getProjectTriggers().forEach((t) => ScriptApp.deleteTrigger(t));
  ScriptApp.newTrigger("syncFromOrigen").timeBased().everyMinutes(5).create();
  SpreadsheetApp.getUi().alert("✅ Sync cada 5 min");
}

function desactivarSync() {
  ScriptApp.getProjectTriggers().forEach((t) => ScriptApp.deleteTrigger(t));
  SpreadsheetApp.getUi().alert("🗑️ Sync desactivado");
}

// ══════════════════════════════════════════════════════════════════════════
// MENÚ
// ══════════════════════════════════════════════════════════════════════════

function onOpen() {
  SpreadsheetApp.getUi()
    .createMenu("🔄 SIG Posgrado")
    .addItem("📥 Sincronizar", "syncFromOrigen")
    .addItem("🔍 Test Conexión", "testConexion")
    .addSeparator()
    .addItem("📊 Estadísticas", "estadisticas")
    .addItem("🧹 Limpiar Duplicados", "limpiarDuplicados")
    .addItem("🔧 Diagnosticar", "diagnosticar")
    .addItem("🔄 Recrear Hoja", "recrearHojaCRM")
    .addSeparator()
    .addSubMenu(
      SpreadsheetApp.getUi()
        .createMenu("⚙️ Sync Auto")
        .addItem("⚡ 1 min", "activarSync1Min")
        .addItem("🕐 5 min", "activarSync5Min")
        .addItem("🗑️ Desactivar", "desactivarSync")
    )
    .addToUi();
}
```

---

## 🚀 Pasos

1. Reemplaza el código en Apps Script
2. Guarda y autoriza
3. **Menú → 🧹 Limpiar Duplicados** (elimina los duplicados existentes)
4. **Menú → � Sincronizar** (no debería agregar nuevos si ya existen)
5. Recarga tu plataforma PHP

La deduplicación ahora es **estricta**: compara los últimos 8 dígitos del DNI y los últimos 9 del teléfono, ignorando formatos diferentes.
