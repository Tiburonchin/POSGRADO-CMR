<?php
/**
 * Email CRM - Dashboard de Control con IA
 * Interfaz con sincronización JSON y clasificación ML
 */
?>

<div x-data="emailDashboard()" x-init="init()" class="min-h-screen bg-slate-50 font-sans text-slate-800 p-6">
    
    <!-- Top Bar -->
    <div class="mb-6 flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">🎯 Centro de Control de Admisión</h1>
            <p class="text-slate-500 text-sm flex items-center gap-2">
                <span class="w-2 h-2 rounded-full" :class="cacheLoaded ? 'bg-emerald-500' : 'bg-amber-500'"></span>
                <span x-text="cacheLoaded ? ('Cache: ' + emails.length + ' correos') : 'Sin datos locales'"></span>
            </p>
        </div>
        
        <div class="flex items-center gap-3">
            <!-- Sync Button -->
            <button @click="syncEmails()" 
                    :disabled="syncing"
                    class="px-5 py-2.5 bg-white border border-slate-200 text-slate-700 rounded-xl shadow-sm hover:shadow-md transition flex items-center gap-2">
                <svg x-show="!syncing" class="w-5 h-5 text-blue-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                </svg>
                <svg x-show="syncing" class="w-5 h-5 animate-spin text-blue-500" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                </svg>
                <span x-text="syncing ? 'Sincronizando...' : 'Sincronizar Gmail'"></span>
            </button>
            
            <!-- Auto-Label Button -->
            <button @click="autoLabel()" 
                    :disabled="labeling"
                    class="px-5 py-2.5 bg-amber-100 text-amber-800 rounded-xl hover:bg-amber-200 transition flex items-center gap-2">
                <span>🏷️</span>
                <span x-text="labeling ? 'Etiquetando...' : 'Auto-Etiquetar'"></span>
            </button>
            
            <!-- Train Button -->
            <button @click="trainModel()" 
                    :disabled="training"
                    class="px-5 py-2.5 bg-purple-600 text-white rounded-xl hover:bg-purple-700 shadow-lg shadow-purple-200 transition flex items-center gap-2">
                <svg x-show="!training" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                </svg>
                <svg x-show="training" class="w-5 h-5 animate-spin" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                </svg>
                <span x-text="training ? 'Entrenando IA...' : 'Entrenar Modelo'"></span>
            </button>
            
            <!-- Bulk Confirmation Button -->
            <button @click="sendBulkConfirmation()" 
                    :disabled="sendingBulk"
                    class="px-5 py-2.5 bg-green-600 text-white rounded-xl hover:bg-green-700 shadow-lg shadow-green-200 transition flex items-center gap-2">
                <svg x-show="!sendingBulk" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 19v-8.93a2 2 0 01.89-1.664l7-4.666a2 2 0 012.22 0l7 4.666A2 2 0 0121 10.07V19M3 19a2 2 0 002 2h14a2 2 0 002-2M3 19l6.75-4.5M21 19l-6.75-4.5M3 10l6.75 4.5M21 10l-6.75 4.5m0 0l-1.14.76a2 2 0 01-2.22 0l-1.14-.76" />
                </svg>
                <svg x-show="sendingBulk" class="w-5 h-5 animate-spin" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                </svg>
                <span x-text="sendingBulk ? 'Enviando...' : '📧 Confirmar Pagos'"></span>
            </button>
        </div>
    </div>

    <!-- Stats Cards -->
    <div class="grid grid-cols-2 md:grid-cols-5 gap-4 mb-6">
        <div class="bg-white rounded-2xl p-4 shadow-sm border border-slate-100">
            <p class="text-3xl font-bold text-slate-800" x-text="emails.length">0</p>
            <p class="text-xs text-slate-500 uppercase tracking-wider">Total</p>
        </div>
        <div class="bg-emerald-50 rounded-2xl p-4 border border-emerald-100">
            <p class="text-3xl font-bold text-emerald-700" x-text="countByLabel('PAGO_INSCRIPCION')">0</p>
            <p class="text-xs text-emerald-600 uppercase tracking-wider">💰 Pagos</p>
        </div>
        <div class="bg-blue-50 rounded-2xl p-4 border border-blue-100">
            <p class="text-3xl font-bold text-blue-700" x-text="countByLabel('CONSULTA')">0</p>
            <p class="text-xs text-blue-600 uppercase tracking-wider">❓ Consultas</p>
        </div>
        <div class="bg-amber-50 rounded-2xl p-4 border border-amber-100">
            <p class="text-3xl font-bold text-amber-700" x-text="countByLabel('SGD')">0</p>
            <p class="text-xs text-amber-600 uppercase tracking-wider">📄 SGD</p>
        </div>
        <div class="bg-slate-100 rounded-2xl p-4 border border-slate-200">
            <p class="text-3xl font-bold text-slate-600" x-text="countByLabel('OTRO') + countByLabel('SPAM')">0</p>
            <p class="text-xs text-slate-500 uppercase tracking-wider">📧 Otros</p>
        </div>
    </div>

    <!-- Main Grid -->
    <div class="grid grid-cols-12 gap-6" style="height: calc(100vh - 280px);">
        
        <!-- Left: Email List with Filters -->
        <div class="col-span-12 lg:col-span-5 bg-white rounded-2xl shadow-sm border border-slate-100 flex flex-col overflow-hidden">
            
            <!-- Filters -->
            <div class="p-4 border-b border-slate-100 flex gap-2 flex-wrap">
                <button @click="filter = 'ALL'" 
                        :class="filter === 'ALL' ? 'bg-slate-800 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'"
                        class="px-3 py-1.5 rounded-lg text-sm font-medium transition">
                    Todos
                </button>
                <button @click="filter = 'PAGO_INSCRIPCION'" 
                        :class="filter === 'PAGO_INSCRIPCION' ? 'bg-emerald-600 text-white' : 'bg-emerald-100 text-emerald-700 hover:bg-emerald-200'"
                        class="px-3 py-1.5 rounded-lg text-sm font-medium transition">
                    💰 Pagos
                </button>
                <button @click="filter = 'CONSULTA'" 
                        :class="filter === 'CONSULTA' ? 'bg-blue-600 text-white' : 'bg-blue-100 text-blue-700 hover:bg-blue-200'"
                        class="px-3 py-1.5 rounded-lg text-sm font-medium transition">
                    ❓ Consultas
                </button>
                <button @click="filter = 'SGD'" 
                        :class="filter === 'SGD' ? 'bg-amber-600 text-white' : 'bg-amber-100 text-amber-700 hover:bg-amber-200'"
                        class="px-3 py-1.5 rounded-lg text-sm font-medium transition">
                    📄 SGD
                </button>
                <button @click="filter = 'UNCLASSIFIED'" 
                        :class="filter === 'UNCLASSIFIED' ? 'bg-red-600 text-white' : 'bg-red-100 text-red-700 hover:bg-red-200'"
                        class="px-3 py-1.5 rounded-lg text-sm font-medium transition">
                    ⏳ Pendientes
                </button>
            </div>
            
            <!-- List -->
            <div class="flex-1 overflow-y-auto p-3 space-y-2">
                <template x-for="email in filteredEmails" :key="email.id">
                    <div @click="selectEmail(email)" 
                         :class="selectedEmail?.id === email.id ? 'ring-2 ring-indigo-500 bg-indigo-50' : 'bg-slate-50 hover:bg-slate-100'"
                         class="p-3 rounded-xl cursor-pointer transition border border-slate-100">
                        
                        <div class="flex justify-between items-start mb-1">
                            <span class="text-sm font-bold text-slate-800 truncate flex-1" x-text="email.from_name || email.from_email"></span>
                            <span class="text-[10px] px-2 py-0.5 rounded-full font-bold uppercase ml-2"
                                  :class="{
                                      'bg-emerald-100 text-emerald-700': email.classification === 'PAGO_INSCRIPCION',
                                      'bg-blue-100 text-blue-700': email.classification === 'CONSULTA',
                                      'bg-amber-100 text-amber-700': email.classification === 'SGD',
                                      'bg-red-100 text-red-600': email.classification === 'SPAM',
                                      'bg-slate-200 text-slate-600': email.classification === 'OTRO',
                                      'bg-gray-100 text-gray-500': !email.classification
                                  }"
                                  x-text="email.classification || 'PENDIENTE'"></span>
                        </div>
                        
                        <p class="text-sm font-medium text-slate-700 truncate" x-text="email.subject"></p>
                        <p class="text-xs text-slate-400 truncate mt-1" x-text="email.snippet"></p>
                    </div>
                </template>
                
                <div x-show="filteredEmails.length === 0" class="text-center py-10 text-slate-400">
                    <p>No hay correos con este filtro</p>
                </div>
            </div>
        </div>

        <!-- Right: Detail + Classification -->
        <div class="col-span-12 lg:col-span-7 flex flex-col gap-4 overflow-hidden">
            
            <!-- Empty State -->
            <div x-show="!selectedEmail" class="flex-1 flex items-center justify-center bg-white rounded-2xl border-2 border-dashed border-slate-200">
                <div class="text-center text-slate-400">
                    <p class="text-6xl mb-4">📬</p>
                    <p class="text-lg font-medium">Selecciona un correo para analizar</p>
                </div>
            </div>

            <!-- Email Detail -->
            <template x-if="selectedEmail">
                <div class="flex-1 flex flex-col gap-4 overflow-auto">
                    
                    <!-- Classification Panel -->
                    <div class="bg-gradient-to-br from-indigo-600 to-purple-700 rounded-2xl p-6 text-white relative overflow-hidden">
                        <div class="absolute top-0 right-0 w-40 h-40 bg-white/10 rounded-full blur-3xl -mr-20 -mt-20"></div>
                        
                        <div class="flex items-center justify-between relative z-10">
                            <div>
                                <p class="text-indigo-200 text-sm mb-1">Clasificación Actual</p>
                                <h3 class="text-3xl font-bold" x-text="selectedEmail.classification || 'SIN CLASIFICAR'"></h3>
                                <p class="text-indigo-200 text-xs mt-1" x-show="selectedEmail.confidence">
                                    Confianza: <span x-text="(selectedEmail.confidence * 100).toFixed(0) + '%'"></span>
                                </p>
                            </div>
                            
                            <div class="flex gap-2 flex-wrap">
                                <button @click="classifyEmail('PAGO_INSCRIPCION')" class="px-4 py-2 bg-white/20 hover:bg-white/30 rounded-lg text-sm font-medium transition">
                                    💰 Pago
                                </button>
                                <button @click="classifyEmail('CONSULTA')" class="px-4 py-2 bg-white/20 hover:bg-white/30 rounded-lg text-sm font-medium transition">
                                    ❓ Consulta
                                </button>
                                <button @click="classifyEmail('SGD')" class="px-4 py-2 bg-white/20 hover:bg-white/30 rounded-lg text-sm font-medium transition">
                                    📄 SGD
                                </button>
                                <button @click="classifyEmail('SPAM')" class="px-4 py-2 bg-white/20 hover:bg-white/30 rounded-lg text-sm font-medium transition">
                                    🚫 Spam
                                </button>
                                <button @click="classifyEmail('OTRO')" class="px-4 py-2 bg-white/20 hover:bg-white/30 rounded-lg text-sm font-medium transition">
                                    📧 Otro
                                </button>
                            </div>
                        </div>
                        
                        <!-- AI Prediction Button -->
                        <button @click="predictWithAI()" 
                                :disabled="predicting"
                                class="mt-4 w-full py-3 bg-white text-indigo-700 rounded-xl font-bold hover:bg-indigo-50 transition flex items-center justify-center gap-2">
                            <svg x-show="predicting" class="w-5 h-5 animate-spin" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                            </svg>
                            <span x-text="predicting ? 'Analizando con IA...' : '🤖 Clasificar con IA'"></span>
                        </button>
                        
                        <!-- Send Confirmation Button (only for PAGO_INSCRIPCION) -->
                        <button x-show="selectedEmail?.classification === 'PAGO_INSCRIPCION'"
                                @click="sendConfirmation(selectedEmail)" 
                                :disabled="sendingConfirmation"
                                class="mt-2 w-full py-3 bg-green-100 text-green-700 rounded-xl font-bold hover:bg-green-200 transition flex items-center justify-center gap-2 border border-green-200">
                            <svg x-show="!sendingConfirmation" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 19v-8.93a2 2 0 01.89-1.664l7-4.666a2 2 0 012.22 0l7 4.666A2 2 0 0121 10.07V19M3 19a2 2 0 002 2h14a2 2 0 002-2M3 19l6.75-4.5M21 19l-6.75-4.5" />
                            </svg>
                            <svg x-show="sendingConfirmation" class="w-5 h-5 animate-spin" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                            </svg>
                            <span x-text="sendingConfirmation ? 'Enviando...' : '✅ Enviar Confirmación de Pago'"></span>
                        </button>
                    </div>

                    <!-- Data Extraction -->
                    <div class="bg-white rounded-2xl p-6 border border-slate-100 shadow-sm">
                        <h4 class="font-bold text-slate-800 mb-4 flex items-center gap-2">
                            <span>📊</span> Datos Detectados
                        </h4>
                        
                        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                            <div class="bg-slate-50 rounded-xl p-3">
                                <p class="text-[10px] font-bold text-slate-400 uppercase">DNI</p>
                                <p class="text-lg font-mono font-bold text-slate-800" x-text="extractDNI(selectedEmail.body) || '---'"></p>
                            </div>
                            <div class="bg-slate-50 rounded-xl p-3">
                                <p class="text-[10px] font-bold text-slate-400 uppercase">Celular</p>
                                <p class="text-base font-medium text-slate-800" x-text="extractPhone(selectedEmail.body) || '---'"></p>
                            </div>
                            <div class="col-span-2 bg-slate-50 rounded-xl p-3">
                                <p class="text-[10px] font-bold text-slate-400 uppercase">Programa</p>
                                <p class="text-base font-medium text-slate-800 truncate" x-text="extractProgram(selectedEmail.body) || 'No detectado'"></p>
                            </div>
                        </div>
                    </div>

                    <!-- Attachments Section -->
                    <div x-show="selectedEmail?.attachments?.length > 0" class="bg-white rounded-2xl p-4 border border-slate-100 shadow-sm">
                        <h4 class="font-bold text-slate-800 mb-3 flex items-center gap-2">
                            <span>📎</span> Adjuntos (<span x-text="selectedEmail?.attachments?.length || 0"></span>)
                        </h4>
                        <div class="grid grid-cols-2 md:grid-cols-3 gap-3">
                            <template x-for="att in (selectedEmail?.attachments || [])" :key="att.id">
                                <div class="relative group">
                                    <!-- Image Preview -->
                                    <template x-if="att.mimeType?.startsWith('image/')">
                                        <div class="aspect-square rounded-xl overflow-hidden bg-slate-100 border border-slate-200 cursor-pointer hover:shadow-lg transition"
                                             @click="openAttachment(att)">
                                            <img :src="getAttachmentUrl(att)" 
                                                 :alt="att.filename"
                                                 class="w-full h-full object-cover"
                                                 loading="lazy">
                                        </div>
                                    </template>
                                    <!-- Non-image file -->
                                    <template x-if="!att.mimeType?.startsWith('image/')">
                                        <a :href="getAttachmentDownloadUrl(att)" 
                                           target="_blank"
                                           class="aspect-square rounded-xl bg-slate-100 border border-slate-200 flex flex-col items-center justify-center p-3 hover:shadow-lg transition">
                                            <svg class="w-10 h-10 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                            </svg>
                                            <span class="text-xs text-slate-500 mt-2 truncate max-w-full" x-text="att.filename"></span>
                                        </a>
                                    </template>
                                    <!-- Filename overlay for images -->
                                    <template x-if="att.mimeType?.startsWith('image/')">
                                        <div class="absolute bottom-0 left-0 right-0 bg-black/60 text-white text-xs p-2 truncate rounded-b-xl opacity-0 group-hover:opacity-100 transition"
                                             x-text="att.filename"></div>
                                    </template>
                                </div>
                            </template>
                        </div>
                    </div>

                    <!-- Email Content -->
                    <div class="bg-white rounded-2xl border border-slate-100 shadow-sm flex-1 flex flex-col min-h-[300px]">
                        <div class="p-4 border-b border-slate-100">
                            <h3 class="font-bold text-slate-800" x-text="selectedEmail.subject"></h3>
                            <p class="text-sm text-slate-500 mt-1">
                                De: <span x-text="selectedEmail.from_name"></span> &lt;<span x-text="selectedEmail.from_email"></span>&gt;
                            </p>
                        </div>
                        <div class="p-6 flex-1 overflow-y-auto text-slate-700 leading-relaxed whitespace-pre-wrap font-mono text-sm bg-slate-50" x-text="selectedEmail.body || selectedEmail.snippet"></div>
                    </div>
                </div>
            </template>
        </div>
    </div>
    
    <!-- Toast Notifications -->
    <div id="toast-container" class="fixed bottom-4 right-4 z-50 space-y-2"></div>
</div>

<script>
function emailDashboard() {
    return {
        emails: [],
        selectedEmail: null,
        filter: 'ALL',
        cacheLoaded: false,
        syncing: false,
        labeling: false,
        training: false,
        predicting: false,
        
        async init() {
            await this.loadCache();
        },
        
        async loadCache() {
            try {
                const res = await fetch('api/email_sync.php?action=get_cache');
                const data = await res.json();
                if (data.success) {
                    this.emails = data.emails || [];
                    this.cacheLoaded = true;
                }
            } catch(e) {
                console.error(e);
            }
        },
        
        async syncEmails() {
            this.syncing = true;
            try {
                const res = await fetch('api/email_sync.php?action=sync&max=100');
                const data = await res.json();
                if (data.success) {
                    this.toast(`✅ Sincronizados ${data.new} correos nuevos (Total: ${data.total})`);
                    await this.loadCache();
                } else {
                    this.toast('❌ Error: ' + data.error, 'error');
                }
            } catch(e) {
                this.toast('❌ Error de conexión', 'error');
            }
            this.syncing = false;
        },
        
        async autoLabel() {
            this.labeling = true;
            try {
                const res = await fetch('api/email_sync.php?action=auto_label');
                const data = await res.json();
                if (data.success) {
                    this.toast(`🏷️ ${data.labeled} correos etiquetados automáticamente`);
                    await this.loadCache();
                }
            } catch(e) {
                this.toast('❌ Error', 'error');
            }
            this.labeling = false;
        },
        
        async trainModel() {
            this.training = true;
            this.toast('🧠 Iniciando entrenamiento... (esto puede tardar)');
            
            try {
                // Primero preprocesar
                const preRes = await fetch('api/email_sync.php?action=run_script&script=preprocess');
                
                // Luego entrenar
                const trainRes = await fetch('api/email_sync.php?action=run_script&script=train');
                const data = await trainRes.json();
                
                if (data.success) {
                    this.toast('🎉 Modelo entrenado exitosamente!');
                } else {
                    this.toast('⚠️ ' + (data.output || 'Error en entrenamiento'), 'warning');
                }
            } catch(e) {
                this.toast('❌ Error: ' + e.message, 'error');
            }
            this.training = false;
        },
        
        async predictWithAI() {
            if (!this.selectedEmail) return;
            this.predicting = true;
            
            try {
                const text = this.selectedEmail.subject + ' ' + this.selectedEmail.body;
                const res = await fetch('api/email_sync.php?action=classify', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({ text })
                });
                const data = await res.json();
                
                if (data.success) {
                    this.selectedEmail.classification = data.prediction;
                    this.selectedEmail.confidence = data.confidence;
                    this.toast(`🤖 Predicción: ${data.prediction} (${(data.confidence*100).toFixed(0)}%)`);
                    
                    // Actualizar en cache
                    await this.saveClassification(this.selectedEmail.id, data.prediction);
                } else {
                    this.toast('⚠️ ' + data.error, 'warning');
                }
            } catch(e) {
                this.toast('❌ Error: ' + e.message, 'error');
            }
            this.predicting = false;
        },
        
        async classifyEmail(classification) {
            if (!this.selectedEmail) return;
            this.selectedEmail.classification = classification;
            await this.saveClassification(this.selectedEmail.id, classification);
            this.toast(`✅ Clasificado como ${classification}`);
        },
        
        async saveClassification(id, classification) {
            try {
                await fetch('api/email_sync.php?action=update_classification', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({ id, classification })
                });
                await this.loadCache();
            } catch(e) {
                console.error(e);
            }
        },
        
        selectEmail(email) {
            this.selectedEmail = email;
        },
        
        get filteredEmails() {
            if (this.filter === 'ALL') return this.emails;
            if (this.filter === 'UNCLASSIFIED') return this.emails.filter(e => !e.classification);
            return this.emails.filter(e => e.classification === this.filter);
        },
        
        countByLabel(label) {
            return this.emails.filter(e => e.classification === label).length;
        },
        
        // ============ CONFIRMACIÓN DE REGISTRO ============
        sendingBulk: false,
        sendingConfirmation: false,
        
        async sendBulkConfirmation() {
            if (!confirm('¿Enviar confirmación a TODOS los clasificados como PAGO_INSCRIPCION?')) return;
            this.sendingBulk = true;
            this.toast('📧 Enviando confirmaciones...');
            try {
                const res = await fetch('api/email.php?action=send_bulk_confirmation', { method: 'POST' });
                const data = await res.json();
                this.toast(data.success ? `✅ Enviados: ${data.sent} | Fallidos: ${data.failed}` : '❌ ' + data.error, data.success ? 'success' : 'error');
            } catch(e) { this.toast('❌ ' + e.message, 'error'); }
            this.sendingBulk = false;
        },
        
        async sendConfirmation(email) {
            if (!email) return;
            const to = email.from_email;
            const nombre = this.extractName(email.body) || email.from_name || 'Postulante';
            const programa = this.extractProgram(email.body) || 'la Maestría';
            if (!confirm(`¿Enviar confirmación a ${nombre} (${to})?`)) return;
            this.sendingConfirmation = true;
            try {
                const res = await fetch('api/email.php?action=send_confirmation', {
                    method: 'POST', headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({ to, nombre, programa })
                });
                const data = await res.json();
                this.toast(data.success ? `✅ ${data.message}` : '❌ ' + data.error, data.success ? 'success' : 'error');
            } catch(e) { this.toast('❌ ' + e.message, 'error'); }
            this.sendingConfirmation = false;
        },
        
        extractName(text) {
            const patterns = [/(?:nombre[s]?\s*y\s*apellido[s]?)\s*[:\.\-]*\s*([A-Za-záéíóúñÁÉÍÓÚÑ\s]+?)(?=\s*(?:dni|con|•|\d|$))/i];
            for (const p of patterns) { const m = (text || '').match(p); if (m && m[1].trim().includes(' ')) return m[1].trim(); }
            return null;
        },
        
        // Extraction helpers
        extractDNI(text) {
            const m = (text || '').match(/DNI\s*[:\.]\s*(\d{8})/i);
            return m ? m[1] : null;
        },
        extractPhone(text) {
            const m = (text || '').match(/CELULAR\s*[:\.]\s*([\d\s]{9,12})/i);
            return m ? m[1] : null;
        },
        extractProgram(text) {
            const m = (text || '').match(/(?:ESPECIALIDAD|PROGRAMA)\s*[:\.]\s*([^\n\r]+)/i);
            return m ? m[1].replace(/[:\.]/g, '').trim() : null;
        },
        
        // ============ ATTACHMENT HELPERS ============
        getAttachmentUrl(att) {
            if (!att) return '';
            return `api/email.php?action=attachment&messageId=${att.messageId}&attachmentId=${att.id}&mimeType=${encodeURIComponent(att.mimeType)}&filename=${encodeURIComponent(att.filename)}`;
        },
        
        getAttachmentDownloadUrl(att) {
            return this.getAttachmentUrl(att);
        },
        
        openAttachment(att) {
            if (!att) return;
            window.open(this.getAttachmentUrl(att), '_blank');
        },
        
        toast(message, type = 'success') {
            const container = document.getElementById('toast-container');
            const toast = document.createElement('div');
            toast.className = `px-6 py-3 rounded-xl shadow-lg text-white ${type === 'error' ? 'bg-red-600' : type === 'warning' ? 'bg-amber-600' : 'bg-slate-800'}`;
            toast.textContent = message;
            container.appendChild(toast);
            setTimeout(() => toast.remove(), 4000);
        }
    }
}
</script>
