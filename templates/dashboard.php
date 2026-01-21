<?php
/**
 * SIG Posgrado UNAC - Dashboard Mejorado
 * 
 * Panel de control con métricas, gráficos Chart.js y resumen visual
 */
?>

<div x-data="dashboard()" x-init="init()" class="space-y-6">
    
    <!-- Stats Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 lg:gap-6">
        
        <!-- Total Leads -->
        <div class="bg-white rounded-2xl p-6 shadow-sm hover-lift border border-slate-100">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-slate-500">Total Leads</p>
                    <p class="text-3xl font-bold text-slate-800 mt-1" x-text="stats.total_leads">-</p>
                </div>
                <div class="w-14 h-14 rounded-2xl bg-gradient-to-br from-slate-100 to-slate-200 flex items-center justify-center">
                    <svg class="w-7 h-7 text-slate-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                    </svg>
                </div>
            </div>
            <div class="mt-4 flex items-center text-sm">
                <a href="<?= $baseUrl ?>/crm" class="text-primary-600 hover:text-primary-700 font-medium flex items-center gap-1">
                    Ver CRM completo
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                    </svg>
                </a>
            </div>
        </div>
        
        <!-- Nuevos (Estado NUEVO) -->
        <a href="<?= $baseUrl ?>/crm?filter=nuevo" class="bg-white rounded-2xl p-6 shadow-sm hover-lift border border-blue-100 block cursor-pointer transition-all hover:border-blue-300">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-slate-500">🔵 Nuevos</p>
                    <p class="text-3xl font-bold text-blue-600 mt-1" x-text="stats.nuevos">-</p>
                </div>
                <div class="w-14 h-14 rounded-2xl bg-gradient-to-br from-blue-100 to-blue-200 flex items-center justify-center">
                    <svg class="w-7 h-7 text-blue-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z" />
                    </svg>
                </div>
            </div>
            <div class="mt-4 flex items-center text-sm">
                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-700">
                    <span class="w-1.5 h-1.5 bg-blue-500 rounded-full mr-1 animate-pulse"></span>
                    Pendientes de contactar
                </span>
            </div>
        </a>
        
        <!-- Inscritos (Carpeta Enviada) -->
        <a href="<?= $baseUrl ?>/crm?filterCarpeta=enviada" class="bg-white rounded-2xl p-6 shadow-sm hover-lift border border-yellow-100 block cursor-pointer transition-all hover:border-yellow-300">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-slate-500">📁 Inscritos</p>
                    <p class="text-3xl font-bold text-yellow-600 mt-1" x-text="stats.inscritos">-</p>
                </div>
                <div class="w-14 h-14 rounded-2xl bg-gradient-to-br from-yellow-100 to-yellow-200 flex items-center justify-center">
                    <svg class="w-7 h-7 text-yellow-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                </div>
            </div>
            <div class="mt-4 flex items-center text-sm">
                <span class="text-yellow-600 font-medium">Con carpeta enviada</span>
            </div>
        </a>
        
        <!-- Pagados -->
        <a href="<?= $baseUrl ?>/crm?filterPago=si" class="bg-white rounded-2xl p-6 shadow-sm hover-lift border border-green-100 block cursor-pointer transition-all hover:border-green-300">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-slate-500">💳 Pagados</p>
                    <p class="text-3xl font-bold text-green-600 mt-1" x-text="stats.pagados">-</p>
                </div>
                <div class="w-14 h-14 rounded-2xl bg-gradient-to-br from-green-100 to-green-200 flex items-center justify-center">
                    <svg class="w-7 h-7 text-green-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
            </div>
            <div class="mt-4">
                <div class="w-full bg-slate-100 rounded-full h-2">
                    <div class="bg-gradient-to-r from-green-500 to-emerald-500 h-2 rounded-full transition-all duration-500" :style="'width: ' + stats.tasa_pago + '%'"></div>
                </div>
                <p class="text-xs text-slate-500 mt-1"><span x-text="stats.tasa_pago">0</span>% del total con pago</p>
            </div>
        </a>
    </div>
    
    <!-- Charts Row -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        
        <!-- Gráfico de Estados (Dona) -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-6">
            <div class="flex items-center justify-between mb-4">
                <h3 class="font-bold text-slate-800">Distribución por Estado</h3>
                <span class="text-xs text-slate-400" x-text="'Total: ' + stats.total_leads + ' leads'">Total: 0 leads</span>
            </div>
            <div class="h-64 flex items-center justify-center">
                <canvas id="chartEstados"></canvas>
            </div>
        </div>
        
        <!-- Gráfico de Facultades (Barras) -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-6">
            <div class="flex items-center justify-between mb-4">
                <h3 class="font-bold text-slate-800">Leads por Facultad</h3>
                <span class="text-xs text-slate-400">Top facultades</span>
            </div>
            <div class="h-64">
                <canvas id="chartFacultades"></canvas>
            </div>
        </div>
    </div>
    
    <!-- Main Content Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        
        <!-- Leads Prioritarios (2 columns) -->
        <div class="lg:col-span-2 bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
            <div class="p-6 border-b border-slate-100 flex items-center justify-between">
                <div>
                    <h2 class="text-lg font-bold text-slate-800">Leads Prioritarios</h2>
                    <p class="text-sm text-slate-500">Requieren atención inmediata</p>
                </div>
                <a href="<?= $baseUrl ?>/crm" class="text-sm font-medium text-primary-600 hover:text-primary-700 flex items-center gap-1">
                    Ver todos
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                    </svg>
                </a>
            </div>
            
            <div class="divide-y divide-slate-100 max-h-96 overflow-y-auto">
                <template x-for="lead in priorityLeads" :key="lead.dni || lead.telefono">
                    <div class="p-4 hover:bg-slate-50 transition-colors cursor-pointer"
                         :class="'semaforo-' + (lead.semaforo || 'blue')">
                        <div class="flex items-center gap-4">
                            <!-- Avatar -->
                            <div class="w-12 h-12 rounded-full bg-gradient-to-br from-primary-400 to-accent-500 flex items-center justify-center text-white font-bold text-lg flex-shrink-0"
                                 x-text="getInitials(lead)">
                            </div>
                            
                            <!-- Info -->
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center gap-2">
                                    <h3 class="font-semibold text-slate-800 truncate" x-text="getFullName(lead)"></h3>
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium"
                                          :class="getEstadoClass(lead.estado)"
                                          x-text="lead.estado || 'NUEVO'">
                                    </span>
                                </div>
                                <div class="flex items-center gap-3 mt-1 text-sm text-slate-500">
                                    <span x-text="(lead.unidad || '') + ' - ' + (lead.programa || '')"></span>
                                    <span>•</span>
                                    <span x-text="lead.telefono || lead.correo || ''"></span>
                                </div>
                            </div>
                            
                            <!-- Actions -->
                            <div class="flex items-center gap-2">
                                <a :href="'https://wa.me/51' + (lead.telefono || '')" 
                                   target="_blank"
                                   x-show="lead.telefono"
                                   class="p-2 rounded-lg btn-whatsapp text-white hover:scale-110 transition-transform"
                                   title="WhatsApp">
                                    <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24">
                                        <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/>
                                    </svg>
                                </a>
                            </div>
                        </div>
                    </div>
                </template>
                
                <!-- Empty State -->
                <div x-show="priorityLeads.length === 0 && !loading" class="p-8 text-center">
                    <div class="w-16 h-16 mx-auto rounded-full bg-green-100 flex items-center justify-center mb-4">
                        <svg class="w-8 h-8 text-green-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                    <p class="text-slate-600 font-medium">¡Excelente trabajo!</p>
                    <p class="text-slate-400 text-sm">No hay leads urgentes por atender</p>
                </div>
                
                <!-- Loading State -->
                <div x-show="loading" class="p-8 text-center">
                    <div class="animate-spin w-8 h-8 border-4 border-primary-500 border-t-transparent rounded-full mx-auto mb-4"></div>
                    <p class="text-slate-500">Cargando datos...</p>
                </div>
            </div>
        </div>
        
        <!-- Side Panel -->
        <div class="space-y-6">
            
            <!-- KPIs Adicionales -->
            <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-6">
                <h3 class="font-bold text-slate-800 mb-4">📊 Estado de Leads</h3>
                <div class="space-y-3">
                    <a href="<?= $baseUrl ?>/crm?filterEstado=INSCRITO" class="flex items-center justify-between p-3 bg-green-50 rounded-xl hover:bg-green-100 transition-colors">
                        <span class="text-sm text-slate-600">✅ Inscritos</span>
                        <span class="font-bold text-green-600" x-text="stats.matriculados || 0">0</span>
                    </a>
                    <a href="<?= $baseUrl ?>/crm?filterEstado=CONTACTADO" class="flex items-center justify-between p-3 bg-purple-50 rounded-xl hover:bg-purple-100 transition-colors">
                        <span class="text-sm text-slate-600">🟣 Contactados</span>
                        <span class="font-bold text-purple-600" x-text="stats.contactados || 0">0</span>
                    </a>
                    <a href="<?= $baseUrl ?>/crm?filterEstado=SEGUIMIENTO" class="flex items-center justify-between p-3 bg-yellow-50 rounded-xl hover:bg-yellow-100 transition-colors">
                        <span class="text-sm text-slate-600">🟡 En Seguimiento</span>
                        <span class="font-bold text-yellow-600" x-text="stats.en_seguimiento || 0">0</span>
                    </a>
                    <a href="<?= $baseUrl ?>/crm?filterEstado=INTERESADO" class="flex items-center justify-between p-3 bg-emerald-50 rounded-xl hover:bg-emerald-100 transition-colors">
                        <span class="text-sm text-slate-600">🟢 Interesados</span>
                        <span class="font-bold text-emerald-600" x-text="stats.interesados || 0">0</span>
                    </a>
                    <a href="<?= $baseUrl ?>/crm?filterEstado=BAJA" class="flex items-center justify-between p-3 bg-red-50 rounded-xl hover:bg-red-100 transition-colors">
                        <span class="text-sm text-slate-600">❌ Bajas</span>
                        <span class="font-bold text-red-600" x-text="stats.bajas || 0">0</span>
                    </a>
                </div>
            </div>
            
            <!-- Acciones Rápidas -->
            <div class="bg-gradient-to-br from-primary-500 to-accent-600 rounded-2xl shadow-lg p-6 text-white">
                <h3 class="font-bold mb-3">⚡ Acciones Rápidas</h3>
                <div class="space-y-2">
                    <a href="#crm" @click="$dispatch('navigate-to', 'crm')" class="flex items-center gap-3 p-3 rounded-xl bg-white/10 hover:bg-white/20 transition-colors">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z" />
                        </svg>
                        <span class="text-sm font-medium">Procesar nuevos leads</span>
                    </a>
                    <button @click="refreshData()"
                            class="w-full flex items-center gap-3 p-3 rounded-xl bg-white/10 hover:bg-white/20 transition-colors"
                            :disabled="loading">
                        <svg class="w-5 h-5" :class="{'animate-spin': loading}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                        </svg>
                        <span class="text-sm font-medium" x-text="loading ? 'Sincronizando...' : 'Actualizar datos'"></span>
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function dashboard() {
    return {
        stats: {
            total_leads: 0,
            nuevos: 0,
            inscritos: 0,
            pagados: 0,
            en_seguimiento: 0,
            interesados: 0,
            contactados: 0,
            matriculados: 0,
            bajas: 0,
            urgentes: 0,
            tasa_pago: 0,
            por_facultad: {},
            por_estado: {}
        },
        leads: [],
        priorityLeads: [],
        loading: true,
        chartEstados: null,
        chartFacultades: null,
        
        async init() {
            await this.loadLeads();
            this.calculateStats();
            this.renderCharts();
            this.loading = false;
        },
        
        async refreshData() {
            this.loading = true;
            await this.loadLeads();
            this.calculateStats();
            this.updateCharts();
            this.loading = false;
            window.dispatchEvent(new CustomEvent('notify', {
                detail: { type: 'success', message: 'Datos actualizados correctamente' }
            }));
        },

        async loadLeads() {
            try {
                const response = await fetch('<?= $baseUrl ?>/api/sheets-leads');
                const data = await response.json();
                
                if (data.success) {
                    this.leads = data.leads || [];
                } else {
                    console.error('Error loading leads:', data.error);
                    this.leads = [];
                }
                
                // Filtrar leads prioritarios (nuevos y urgentes)
                this.priorityLeads = this.leads.filter(l => 
                    l.semaforo === 'red' || l.semaforo === 'yellow' || 
                    (l.estado || l.estado_crm || 'NUEVO').toUpperCase() === 'NUEVO'
                ).slice(0, 10);
                
            } catch (error) {
                console.error('Error loading leads:', error);
                this.leads = [];
            }
        },
        
        calculateStats() {
            const leads = this.leads;
            
            this.stats.total_leads = leads.length;
            
            const porEstado = {};
            const porFacultad = {};
            let urgentes = 0, nuevos = 0, inscritos = 0, pagados = 0;
            let matriculados = 0, enSeguimiento = 0, interesados = 0, contactados = 0, bajas = 0;
            
            leads.forEach(lead => {
                // Estado normalizado
                let estado = lead.estado || lead.estado_crm || 'NUEVO';
                if (estado === 'PENDIENTE') estado = 'NUEVO';
                estado = estado.toUpperCase();
                
                porEstado[estado] = (porEstado[estado] || 0) + 1;
                
                // Contadores por estado
                if (estado === 'NUEVO') nuevos++;
                else if (estado === 'INSCRITO') matriculados++;
                else if (estado === 'SEGUIMIENTO') enSeguimiento++;
                else if (estado === 'INTERESADO') interesados++;
                else if (estado === 'CONTACTADO') contactados++;
                else if (estado === 'BAJA') bajas++;
                
                // Facultad normalizada
                let facultad = this.normalizarFacultad(lead.unidad);
                porFacultad[facultad] = (porFacultad[facultad] || 0) + 1;
                
                // Urgentes
                if (lead.semaforo === 'red') urgentes++;
                
                // Inscritos (con carpeta enviada)
                if (this.tieneCarpetaEnviada(lead)) inscritos++;
                
                // Pagados
                if (this.tienePago(lead)) pagados++;
            });
            
            // Asignar stats
            this.stats.por_estado = porEstado;
            this.stats.por_facultad = porFacultad;
            this.stats.urgentes = urgentes;
            this.stats.nuevos = nuevos;
            this.stats.inscritos = inscritos;
            this.stats.pagados = pagados;
            this.stats.matriculados = matriculados;
            this.stats.en_seguimiento = enSeguimiento;
            this.stats.interesados = interesados;
            this.stats.contactados = contactados;
            this.stats.bajas = bajas;
            this.stats.tasa_pago = leads.length > 0 ? ((pagados / leads.length) * 100).toFixed(1) : 0;
        },
        
        // Función para verificar si tiene carpeta enviada
        tieneCarpetaEnviada(lead) {
            const campos = ['envio_carpeta', 'envío_carpeta', 'confirmacion_carpeta', 'confirmación_carpeta', 'revision_carpeta', 'revisión_carpeta'];
            for (const campo of campos) {
                const valor = lead[campo];
                if (valor && String(valor).trim() !== '' && String(valor).toUpperCase() !== 'NO' && String(valor).toUpperCase() !== 'PENDIENTE') {
                    return true;
                }
            }
            return false;
        },
        
        // Función para verificar si tiene pago
        tienePago(lead) {
            const campos = ['conocimiento_pago', 'pago', 'voucher', 'comprobante_pago'];
            for (const campo of campos) {
                const valor = lead[campo];
                if (!valor) continue;
                
                const v = String(valor).trim().toUpperCase();
                if (v === '' || v === 'NO' || v === 'PENDIENTE' || v === 'SIN PAGO' || v === 'N/A') continue;
                
                // Si tiene contenido válido, consideramos que pagó
                if (v === 'SI' || v === 'SÍ' || v === 'PAGADO' || v === 'CONFIRMADO' || v.length > 3) {
                    return true;
                }
            }
            return false;
        },
        
        normalizarFacultad(unidad) {
            if (!unidad) return 'OTROS';
            const u = String(unidad).toUpperCase();
            if (u.includes('SALUD')) return 'FCS';
            if (u.includes('ECONÓMICAS')) return 'FCE';
            if (u.includes('ADMINISTRATIVAS')) return 'FCA';
            if (u.includes('INDUSTRIAL')) return 'FIIS';
            if (u.includes('QUÍMICA')) return 'FIQ';
            if (u.includes('PESQUERA')) return 'FIPA';
            if (u.includes('CONTABLES')) return 'FCC';
            if (u.includes('ELÉCTRICA')) return 'FIEE';
            if (u.includes('MECÁNICA')) return 'FIME';
            if (u.includes('AMBIENTAL')) return 'FIARN';
            return u.substring(0, 10);
        },
        
        parseFecha(str) {
            if (!str) return null;
            try {
                const parts = String(str).split('/');
                if (parts.length === 3) {
                    return new Date(`${parts[2]}-${parts[1]}-${parts[0]}T00:00:00`);
                }
                return new Date(str);
            } catch (e) {
                return null;
            }
        },
        
        renderCharts() {
            this.renderEstadosChart();
            this.renderFacultadesChart();
        },
        
        updateCharts() {
            if (this.chartEstados) {
                this.chartEstados.data.datasets[0].data = Object.values(this.stats.por_estado);
                this.chartEstados.data.labels = Object.keys(this.stats.por_estado);
                this.chartEstados.update();
            }
            if (this.chartFacultades) {
                const sorted = Object.entries(this.stats.por_facultad).sort((a, b) => b[1] - a[1]).slice(0, 8);
                this.chartFacultades.data.labels = sorted.map(x => x[0]);
                this.chartFacultades.data.datasets[0].data = sorted.map(x => x[1]);
                this.chartFacultades.update();
            }
        },
        
        renderEstadosChart() {
            const ctx = document.getElementById('chartEstados');
            if (!ctx) return;
            
            const estados = this.stats.por_estado;
            const colors = {
                'NUEVO': '#3B82F6',
                'CONTACTADO': '#8B5CF6',
                'SEGUIMIENTO': '#F59E0B',
                'INTERESADO': '#10B981',
                'INSCRITO': '#059669',
                'BAJA': '#EF4444'
            };
            
            this.chartEstados = new Chart(ctx, {
                type: 'doughnut',
                data: {
                    labels: Object.keys(estados),
                    datasets: [{
                        data: Object.values(estados),
                        backgroundColor: Object.keys(estados).map(e => colors[e] || '#64748B'),
                        borderWidth: 0
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '65%',
                    plugins: {
                        legend: {
                            position: 'right',
                            labels: {
                                boxWidth: 12,
                                font: { size: 11 }
                            }
                        }
                    }
                }
            });
        },
        
        renderFacultadesChart() {
            const ctx = document.getElementById('chartFacultades');
            if (!ctx) return;
            
            const sorted = Object.entries(this.stats.por_facultad).sort((a, b) => b[1] - a[1]).slice(0, 8);
            
            this.chartFacultades = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: sorted.map(x => x[0]),
                    datasets: [{
                        label: 'Leads',
                        data: sorted.map(x => x[1]),
                        backgroundColor: '#3B82F6',
                        borderRadius: 8
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    indexAxis: 'y',
                    plugins: {
                        legend: { display: false }
                    },
                    scales: {
                        x: { grid: { display: false } },
                        y: { grid: { display: false } }
                    }
                }
            });
        },
        
        getInitials(lead) {
            const nombre = lead.nombre || '';
            const apellidos = lead.apellidos || '';
            return (nombre.charAt(0) + apellidos.charAt(0)).toUpperCase() || '?';
        },
        
        getFullName(lead) {
            const nombre = lead.nombre || '';
            const apellidos = lead.apellidos || '';
            return (nombre + ' ' + apellidos).trim() || 'Sin nombre';
        },
        
        getEstadoClass(estado) {
            const classes = {
                'NUEVO': 'bg-blue-100 text-blue-700',
                'CONTACTADO': 'bg-purple-100 text-purple-700',
                'SEGUIMIENTO': 'bg-yellow-100 text-yellow-700',
                'INTERESADO': 'bg-emerald-100 text-emerald-700',
                'INSCRITO': 'bg-green-100 text-green-700',
                'BAJA': 'bg-red-100 text-red-700'
            };
            return classes[estado] || 'bg-slate-100 text-slate-700';
        }
    }
}
</script>
