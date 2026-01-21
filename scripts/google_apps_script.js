/**
 * SIG POSGRADO UNAC - SCRIPT FINAL SIN DUPLICADOS
 *
 * Deduplicación ESTRICTA por DNI y Teléfono
 * Actualizado: Lógica de Auto-Estados (Seguimiento/Inscrito)
 */

const CONFIG = {
  SPREADSHEET_ORIGEN_ID: "1W4Fz25lZjDCtq_PnlHajwnqzYi29IyPLWbFYLXYqyjM",
  HOJA_ORIGEN: "Inscripciones",
  HOJA_CRM: "CRM_LEADS",
  COL_DNI: 2,
  COL_TELEFONO: 10,
  COL_PAGO: 12, // Nueva constante
  COL_CARPETA: 14, // Nueva constante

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
    "INSCRITO", // Cambiado de MATRICULADO a INSCRITO para coincidir con reglas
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
  Logger.log("🔄 SYNC INTELIGENTE: " + new Date().toLocaleString());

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
  // 1. MAPEAR EXISTENTES (DNI/Tel -> Indice Fila)
  // ═══════════════════════════════════════════════════════════════════════
  const datosCRM = hojaCRM.getDataRange().getValues();
  // Mapas para ubicar filas rápidamente: Clave -> {fila: Index, estado: String}
  const mapaDNI = new Map();
  const mapaTel = new Map();
  
  let ultimoId = 0;
  const colId = CONFIG.HEADERS_ORIGEN.length + CONFIG.HEADERS_CRM.indexOf("id");
  const colEstadoIndex = CONFIG.HEADERS_ORIGEN.length; // Índice de columna 'estado_crm' en el array (0-based)

  for (let i = 1; i < datosCRM.length; i++) {
    const dni = normalizarDNI(datosCRM[i][CONFIG.COL_DNI]);
    const tel = normalizarTelefono(datosCRM[i][CONFIG.COL_TELEFONO]);
    const estado = datosCRM[i][colEstadoIndex];
    const info = { indice: i, estado: estado, filaReal: i + 1 };

    if (dni) mapaDNI.set(dni, info);
    if (tel) mapaTel.set(tel, info);

    const id = parseInt(datosCRM[i][colId]);
    if (!isNaN(id) && id > ultimoId) ultimoId = id;
  }

  Logger.log("📊 Indices cargados. Max ID: " + ultimoId);

  // ═══════════════════════════════════════════════════════════════════════
  // 2. PROCESAR ORIGEN
  // ═══════════════════════════════════════════════════════════════════════
  const datosOrigen = hojaOrigen.getDataRange().getValues();
  const nuevos = [];
  const actualizaciones = []; // {fila: number, valores: [col, val], estado: string}
  
  const ahora = new Date();
  let nuevoId = ultimoId;
  let contNuevos = 0;
  let contUpdates = 0;
  let contIgnorados = 0;

  for (let i = 1; i < datosOrigen.length; i++) {
    const fila = datosOrigen[i];
    const dni = normalizarDNI(fila[CONFIG.COL_DNI]);
    const tel = normalizarTelefono(fila[CONFIG.COL_TELEFONO]);

    // Buscar si existe
    let match = null;
    if (dni && mapaDNI.has(dni)) match = mapaDNI.get(dni);
    else if (tel && mapaTel.has(tel)) match = mapaTel.get(tel);

    // Calcular Estado "Automático" según Origen
    const valPago = fila[CONFIG.COL_PAGO];
    const valCarpeta = fila[CONFIG.COL_CARPETA];
    let estadoCalculado = "NUEVO";
    
    const tieneCarpeta =
      String(valCarpeta).toUpperCase().includes("SÍ") ||
      String(valCarpeta).toUpperCase().includes("SI");
    const pagoStr = String(valPago).toUpperCase();
    const tienePago =
      pagoStr.includes("SI") ||
      pagoStr.includes("SÍ") ||
      pagoStr.includes("PAGADO") ||
      pagoStr.includes("CONFIRMADO");

    if (tieneCarpeta) {
      estadoCalculado = tienePago ? "INSCRITO" : "SEGUIMIENTO";
    }

    if (match) {
        // ─── EXISTE: VERIFICAR ACTUALIZACIÓN ───
        const estadoActual = match.estado;
        
        // CRÍTICO: Si el estado actual es "BAJA", MANTENERLO.
        // No permitir que la lógica automática lo sobrescriba.
        if (estadoActual === "BAJA") {
            contIgnorados++;
            continue; 
        }
        
        // Si no es BAJA, permitimos 'evolucionar' el estado si el origen trae novedades (ej. NUEVO -> INSCRITO)
        if (estadoCalculado !== estadoActual && estadoCalculado === "INSCRITO" && estadoActual !== "INSCRITO") {
             // Detectamos pago reciente o carpeta completa
             actualizaciones.push({
                 fila: match.filaReal,
                 columna: colEstadoIndex + 1, // 1-based para setValue
                 valor: estadoCalculado
             });
             contUpdates++;
             Logger.log(`🔄 Update Fila ${match.filaReal}: ${estadoActual} -> ${estadoCalculado}`);
        } else {
            contIgnorados++; 
        }

    } else {
        // ─── NUEVO: INSERTAR ───
        if (!dni && !tel) continue; // Leads sin identificador válido

        nuevoId++;
        const nueva = [];
        // Copiar datos origen
        for (let j = 0; j < CONFIG.HEADERS_ORIGEN.length; j++) {
           nueva.push(fila[j] !== undefined ? fila[j] : "");
        }
        
        // Datos CRM
        nueva.push(estadoCalculado); // estado_crm
        nueva.push(""); // asesor_asignado
        nueva.push(ahora); // fecha_gestion
        nueva.push(ahora); // ultima_actualizacion
        nueva.push(""); // observaciones_crm
        nueva.push(nuevoId); // id
        
        nuevos.push(nueva);
        contNuevos++;
        
        // Agregar a mapa para evitar duplicar en esta misma corrida
        const info = {indice: -1, estado: estadoCalculado, filaReal: -1}; 
        if (dni) mapaDNI.set(dni, info);
        if (tel) mapaTel.set(tel, info);
    }
  }

  // ═══════════════════════════════════════════════════════════════════════
  // 3. APLICAR CAMBIOS
  // ═══════════════════════════════════════════════════════════════════════
  
  // A) Insertar Nuevos
  if (nuevos.length > 0) {
    const startRow = hojaCRM.getLastRow() + 1;
    hojaCRM.getRange(startRow, 1, nuevos.length, nuevos[0].length).setValues(nuevos);
  }

  // B) Aplicar Updates 
  actualizaciones.forEach(u => {
      // Actualizamos estado y fecha de update
      hojaCRM.getRange(u.fila, u.columna).setValue(u.valor);
      
      // Actualizar columna 'ultima_actualizacion' (col index + 3)
      // HEADERS_CRM: [estado, asesor, fecha_gestion, ultima_act, ...]
      // u.columna apunta a 'estado_crm'
      hojaCRM.getRange(u.fila, u.columna + 3).setValue(new Date()); 
  });

  const msg = `✅ Sync: Nuevos=${contNuevos}, Actualizados=${contUpdates}`;
  Logger.log(msg);
  
  if (contNuevos > 0 || contUpdates > 0) {
      try { SpreadsheetApp.getUi().alert(msg); } catch(e) {}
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
        CONFIG.HEADERS_CRM.length,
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
    CONFIG.HOJA_CRM,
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
  
  // ASEGURAR QUE HAYA AL MENOS UNA HOJA ANTES DE BORRAR
  if (ss.getNumSheets() === 1 && ss.getSheets()[0].getName() === CONFIG.HOJA_CRM) {
      ss.insertSheet("Temp_" + new Date().getTime());
  }

  const existente = ss.getSheetByName(CONFIG.HOJA_CRM);
  if (existente) ss.deleteSheet(existente);

  syncFromOrigen();
  
  // Limpiar hoja temp si existe (las que empiezan con Temp_)
  const sheets = ss.getSheets();
  for (let i = 0; i < sheets.length; i++) {
    if (sheets[i].getName().startsWith("Temp_")) {
      ss.deleteSheet(sheets[i]);
    }
  }
}

// ══════════════════════════════════════════════════════════════════════════
// ESTADÍSTICAS
// ══════════════════════════════════════════════════════════════════════════

function estadisticas() {
  const hoja = SpreadsheetApp.getActiveSpreadsheet().getSheetByName(
    CONFIG.HOJA_CRM,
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
    (e) => (msg += e + ": " + porEstado[e] + "\n"),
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
        .addItem("🗑️ Desactivar", "desactivarSync"),
    )
    .addToUi();
}
