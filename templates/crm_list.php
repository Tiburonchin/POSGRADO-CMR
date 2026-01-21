<?php
/**
 * SIG Posgrado UNAC - CRM List
 * 
 * Tabla de prospectos con filtros, búsqueda y acciones
 */
?>

<div x-data="crmList()" x-init="init()" class="space-y-6">
    
    <!-- Filters Bar -->
    <div class="bg-white rounded-xl shadow-sm border border-slate-100 p-4">
        <!-- Search Row -->
        <div class="relative mb-4">
            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                <svg class="w-5 h-5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                </svg>
            </div>
            <input type="text" 
                   x-model="searchQuery"
                   @input="filterLeads()"
                   placeholder="Buscar por nombre, DNI, teléfono, correo..."
                   class="w-full pl-10 pr-4 py-2.5 rounded-lg border border-slate-200 bg-slate-50 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 focus:bg-white transition-all">
        </div>
        
        <!-- Filters Row -->
        <div class="flex flex-wrap gap-2 mb-4">
            <!-- Estado Filter -->
            <select x-model="filterEstado" @change="filterLeads()"
                    class="px-3 py-2 rounded-lg border border-slate-200 bg-white text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 min-w-[140px]">
                <option value="">Estado</option>
                <option value="NUEVO">🔵 Nuevo</option>
                <option value="CONTACTADO">🟣 Contactado</option>
                <option value="SEGUIMIENTO">🟡 Seguimiento</option>
                <option value="INTERESADO">🟢 Interesado</option>
                <option value="INSCRITO">✅ Inscrito</option>
                <option value="BAJA">🔴 Baja</option>
            </select>
            
            <!-- Facultad Filter (Dinámico) -->
            <select x-model="filterFacultad" @change="filterLeads()"
                    class="px-3 py-2 rounded-lg border border-slate-200 bg-white text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 min-w-[120px]">
                <option value="">Facultad</option>
                <template x-for="unidad in filtrosUnidades" :key="unidad">
                    <option :value="unidad" x-text="unidad"></option>
                </template>
            </select>
            
            <!-- Programa Filter (Dinámico) -->
            <select x-model="filterPrograma" @change="filterLeads()"
                    class="px-3 py-2 rounded-lg border border-slate-200 bg-white text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 min-w-[140px]">
                <option value="">Programa</option>
                <template x-for="programa in filtrosProgramas" :key="programa">
                    <option :value="programa" x-text="programa"></option>
                </template>
            </select>
            
            <!-- Pago Filter -->
            <select x-model="filterPago" @change="filterLeads()"
                    class="px-3 py-2 rounded-lg border border-slate-200 bg-white text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 min-w-[120px]">
                <option value="">💳 Pago</option>
                <option value="si">✅ Pagó</option>
                <option value="no">❌ No pagó</option>
            </select>
            
            <!-- Clear Filters -->
            <button @click="clearFilters()" 
                    x-show="searchQuery || filterEstado || filterFacultad || filterPrograma || filterPago"
                    x-transition
                    class="px-3 py-2 rounded-lg text-red-600 text-sm font-medium hover:bg-red-50 transition-colors">
                ✕ Limpiar
            </button>
        </div>
        
        <!-- Results & View Toggle -->
        <div class="flex items-center justify-between pt-3 border-t border-slate-100">
            <p class="text-sm text-slate-600">
                <span class="font-semibold" x-text="filteredLeads.length"></span> 
                <span class="text-slate-400">de</span> 
                <span class="font-semibold" x-text="leads.length"></span> 
                <span class="text-slate-400">leads</span>
            </p>
            <div class="flex items-center gap-1 bg-slate-100 p-1 rounded-lg">
                <button @click="viewMode = 'table'" 
                        :class="viewMode === 'table' ? 'bg-white shadow-sm text-slate-800' : 'text-slate-500 hover:text-slate-700'"
                        class="p-1.5 rounded transition-all">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16" />
                    </svg>
                </button>
                <button @click="viewMode = 'cards'" 
                        :class="viewMode === 'cards' ? 'bg-white shadow-sm text-slate-800' : 'text-slate-500 hover:text-slate-700'"
                        class="p-1.5 rounded transition-all">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    
    <!-- Table View -->
    <div x-show="viewMode === 'table'" class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-slate-50 border-b border-slate-200">
                    <tr>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Lead</th>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Contacto</th>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Programa</th>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Estado</th>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Carpeta/Pago</th>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Asesor</th>
                        <th class="px-6 py-4 text-center text-xs font-semibold text-slate-500 uppercase tracking-wider">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <!-- Skeleton Loader -->
                    <template x-if="loading">
                        <template x-for="i in 10">
                            <tr class="animate-pulse border-b border-slate-100">
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-3">
                                        <div class="w-10 h-10 rounded-full bg-slate-200"></div>
                                        <div class="space-y-2">
                                            <div class="h-4 bg-slate-200 rounded w-32"></div>
                                            <div class="h-3 bg-slate-200 rounded w-20"></div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="space-y-2">
                                        <div class="h-4 bg-slate-200 rounded w-24"></div>
                                        <div class="h-3 bg-slate-200 rounded w-32"></div>
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="space-y-2">
                                        <div class="h-4 bg-slate-200 rounded w-16"></div>
                                        <div class="h-3 bg-slate-200 rounded w-24"></div>
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="h-8 bg-slate-200 rounded-lg w-24"></div>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="h-8 bg-slate-200 rounded-lg w-28"></div>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="h-6 bg-slate-200 rounded-full w-20"></div>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="flex justify-center gap-2">
                                        <div class="w-8 h-8 bg-slate-200 rounded-lg"></div>
                                        <div class="w-8 h-8 bg-slate-200 rounded-lg"></div>
                                        <div class="w-8 h-8 bg-slate-200 rounded-lg"></div>
                                    </div>
                                </td>
                            </tr>
                        </template>
                    </template>

                    <template x-for="(lead, index) in filteredLeads" :key="index">
                        <tr class="transition-colors border-b border-slate-100" 
                            :class="{
                                'bg-blue-50/70 hover:bg-blue-100/50': lead.estado === 'NUEVO',
                                'bg-purple-50/70 hover:bg-purple-100/50': lead.estado === 'CONTACTADO',
                                'bg-yellow-50/70 hover:bg-yellow-100/50': lead.estado === 'SEGUIMIENTO',
                                'bg-emerald-50/70 hover:bg-emerald-100/50': lead.estado === 'INTERESADO',
                                'bg-green-50/70 hover:bg-green-100/50': lead.estado === 'INSCRITO',
                                'bg-red-50/70 hover:bg-red-100/50': lead.estado === 'BAJA',
                                'hover:bg-slate-50': !lead.estado
                            }">
                            <!-- Lead Info -->
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-full bg-gradient-to-br from-primary-400 to-accent-500 flex items-center justify-center text-white font-bold text-sm flex-shrink-0"
                                         x-text="lead.nombre.charAt(0) + (lead.apellidos?.charAt(0) || '')">
                                    </div>
                                    <div>
                                        <p class="font-semibold text-slate-800" x-text="lead.nombre + ' ' + lead.apellidos"></p>
                                        <p class="text-xs text-slate-500" x-text="'DNI: ' + lead.dni"></p>
                                    </div>
                                </div>
                            </td>
                            
                            <!-- Contact -->
                            <td class="px-6 py-4">
                                <div class="text-sm">
                                    <p class="text-slate-800" x-text="lead.telefono"></p>
                                    <p class="text-slate-500 text-xs truncate max-w-[200px]" x-text="lead.correo"></p>
                                </div>
                            </td>
                            
                            <!-- Programa -->
                            <td class="px-6 py-4">
                                <div class="text-sm">
                                    <span class="inline-flex px-2 py-0.5 rounded-full text-xs font-medium bg-slate-100 text-slate-700" 
                                          x-text="lead.unidad"></span>
                                    <p class="text-slate-600 mt-1 text-xs" x-text="lead.programa"></p>
                                </div>
                            </td>
                            
                            <!-- Estado -->
                            <td class="px-6 py-4">
                                <select x-model="lead.estado" 
                                        @change="updateLeadStatus(lead)"
                                        class="px-3 py-1.5 rounded-lg text-xs font-medium border-0 cursor-pointer focus:ring-2 focus:ring-primary-500"
                                        :class="{
                                            'bg-blue-100 text-blue-700': lead.estado === 'NUEVO',
                                            'bg-purple-100 text-purple-700': lead.estado === 'CONTACTADO',
                                            'bg-yellow-100 text-yellow-700': lead.estado === 'SEGUIMIENTO',
                                            'bg-emerald-100 text-emerald-700': lead.estado === 'INTERESADO',
                                            'bg-green-100 text-green-700': lead.estado === 'INSCRITO',
                                            'bg-red-100 text-red-700': lead.estado === 'BAJA',
                                        }">
                                    <option value="NUEVO">Nuevo</option>
                                    <option value="CONTACTADO">Contactado</option>
                                    <option value="SEGUIMIENTO">Seguimiento</option>
                                    <option value="INTERESADO">Interesado</option>
                                    <option value="INSCRITO">Inscrito</option>
                                    <option value="BAJA">Baja</option>
                                </select>
                            </td>
                            
                            <!-- Carpeta y Pago -->
                            <td class="px-6 py-4">
                                <div class="flex flex-col gap-1">
                                    <!-- Estado Carpeta -->
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-xs font-medium"
                                          :class="{
                                              'bg-green-100 text-green-700': getCarpetaStatus(lead) === 'confirmada',
                                              'bg-blue-100 text-blue-700': getCarpetaStatus(lead) === 'revisada',
                                              'bg-yellow-100 text-yellow-700': getCarpetaStatus(lead) === 'enviada',
                                              'bg-slate-100 text-slate-500': getCarpetaStatus(lead) === 'pendiente'
                                          }">
                                        <span x-text="getCarpetaIcon(lead)"></span>
                                        <span x-text="getCarpetaLabel(lead)"></span>
                                    </span>
                                    <!-- Estado Pago (Editable) -->
                                    <select x-value="hasPago(lead) ? 'Sí' : 'No'"
                                            @change="updatePago(lead, $event.target.value)"
                                            class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-xs font-medium border-0 cursor-pointer focus:ring-1 focus:ring-emerald-500"
                                            :class="hasPago(lead) ? 'bg-emerald-100 text-emerald-700' : 'bg-red-50 text-red-500'">
                                        <option value="No" :selected="!hasPago(lead)">⏳ Sin pago</option>
                                        <option value="Sí" :selected="hasPago(lead)">💳 Pagó</option>
                                    </select>
                                </div>
                            </td>
                            
                            <!-- Asesor (Dropdown) -->
                            <td class="px-6 py-4">
                                <select x-model="lead.asesor_asignado" 
                                        @change="updateAsesor(lead, $event.target.value)"
                                        class="px-2 py-1 text-sm border border-slate-200 rounded-lg bg-white focus:border-primary-500 focus:ring-1 focus:ring-primary-500/20 cursor-pointer">
                                    <option value="">Sin asignar</option>
                                    <option value="TIBURONCIN">TIBURONCIN</option>
                                    <option value="RATIZAL MAVERICK">RATIZAL MAVERICK</option>
                                    <option value="JEYSON">JEYSON</option>
                                    <option value="FERNANDITO">FERNANDITO</option>
                                </select>
                            </td>
                            
                            <!-- Actions -->
                            <td class="px-6 py-4">
                                <div class="flex items-center justify-center gap-2">
                                    <a :href="'https://wa.me/51' + lead.telefono + '?text=' + getWhatsAppMessage(lead)" 
                                       target="_blank"
                                       class="p-2 rounded-lg btn-whatsapp text-white hover:scale-110 transition-transform"
                                       title="Enviar WhatsApp">
                                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24">
                                            <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/>
                                        </svg>
                                    </a>
                                    <a :href="'mailto:' + lead.correo" 
                                       class="p-2 rounded-lg bg-slate-100 text-slate-600 hover:bg-slate-200 transition-colors"
                                       title="Enviar email">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                                        </svg>
                                    </a>
                                    <button @click="openLeadModal(lead)"
                                            class="p-2 rounded-lg bg-primary-100 text-primary-600 hover:bg-primary-200 transition-colors"
                                            title="Ver detalle">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                        </svg>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
        
        <!-- Empty State -->
        <div x-show="filteredLeads.length === 0" class="p-12 text-center">
            <div class="w-16 h-16 mx-auto rounded-full bg-slate-100 flex items-center justify-center mb-4">
                <svg class="w-8 h-8 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <p class="text-slate-600 font-medium">No se encontraron leads</p>
            <p class="text-slate-400 text-sm">Intenta con otros filtros de búsqueda</p>
        </div>
    </div>
    
    <!-- Cards View -->
    <div x-show="viewMode === 'cards'" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
        <template x-for="(lead, index) in filteredLeads" :key="index">
            <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden hover-lift"
                 :class="'semaforo-' + lead.semaforo">
                <div class="p-5">
                    <!-- Header -->
                    <div class="flex items-start justify-between mb-4">
                        <div class="flex items-center gap-3">
                            <div class="w-12 h-12 rounded-full bg-gradient-to-br from-primary-400 to-accent-500 flex items-center justify-center text-white font-bold"
                                 x-text="lead.nombre.charAt(0) + (lead.apellidos?.charAt(0) || '')">
                            </div>
                            <div>
                                <h3 class="font-bold text-slate-800" x-text="lead.nombre + ' ' + lead.apellidos"></h3>
                                <p class="text-xs text-slate-500" x-text="'DNI: ' + lead.dni"></p>
                            </div>
                        </div>
                        <span class="inline-flex px-2.5 py-1 rounded-full text-xs font-semibold"
                              :class="{
                                  'bg-blue-100 text-blue-700': lead.estado === 'NUEVO',
                                  'bg-purple-100 text-purple-700': lead.estado === 'CONTACTADO',
                                  'bg-yellow-100 text-yellow-700': lead.estado === 'SEGUIMIENTO',
                                  'bg-emerald-100 text-emerald-700': lead.estado === 'INTERESADO',
                                  'bg-green-100 text-green-700': lead.estado === 'INSCRITO',
                                  'bg-red-100 text-red-700': lead.estado === 'BAJA',
                              }"
                              x-text="lead.estado">
                        </span>
                    </div>
                    
                    <!-- Info -->
                    <div class="space-y-2 mb-4">
                        <div class="flex items-center gap-2 text-sm">
                            <svg class="w-4 h-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" />
                            </svg>
                            <span class="text-slate-600" x-text="lead.telefono"></span>
                        </div>
                        <div class="flex items-center gap-2 text-sm">
                            <svg class="w-4 h-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                            </svg>
                            <span class="text-slate-600 truncate" x-text="lead.correo"></span>
                        </div>
                        <div class="flex items-center gap-2 text-sm">
                            <svg class="w-4 h-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                            </svg>
                            <span class="text-slate-600" x-text="lead.unidad + ' - ' + lead.programa"></span>
                        </div>
                        
                        <!-- Carpeta y Pago Badges -->
                        <div class="flex items-center gap-2 mt-2">
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-xs font-medium"
                                  :class="{
                                      'bg-green-100 text-green-700': getCarpetaStatus(lead) === 'confirmada',
                                      'bg-blue-100 text-blue-700': getCarpetaStatus(lead) === 'revisada',
                                      'bg-yellow-100 text-yellow-700': getCarpetaStatus(lead) === 'enviada',
                                      'bg-slate-100 text-slate-500': getCarpetaStatus(lead) === 'pendiente'
                                  }">
                                <span x-text="getCarpetaIcon(lead)"></span>
                                <span x-text="getCarpetaLabel(lead)"></span>
                            </span>
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-xs font-medium"
                                  :class="hasPago(lead) ? 'bg-emerald-100 text-emerald-700' : 'bg-red-50 text-red-500'">
                                <span x-text="hasPago(lead) ? '💳' : '⏳'"></span>
                                <span x-text="hasPago(lead) ? 'Pagó' : 'Sin pago'"></span>
                            </span>
                        </div>
                    </div>
                    
                    <!-- Actions -->
                    <div class="flex items-center gap-2 pt-4 border-t border-slate-100">
                        <a :href="'https://wa.me/51' + lead.telefono + '?text=' + getWhatsAppMessage(lead)" 
                           target="_blank"
                           class="flex-1 flex items-center justify-center gap-2 py-2.5 rounded-xl btn-whatsapp text-white text-sm font-medium hover:scale-105 transition-transform">
                            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24">
                                <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/>
                            </svg>
                            WhatsApp
                        </a>
                        <button @click="openLeadModal(lead)"
                                class="px-4 py-2.5 rounded-xl bg-slate-100 text-slate-600 text-sm font-medium hover:bg-slate-200 transition-colors">
                            Ver más
                        </button>
                    </div>
                </div>
            </div>
        </template>
    </div>
    
    <!-- Lead Detail Modal -->
    <div x-show="showModal" 
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-200"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-sm"
         @click.self="showModal = false"
         x-cloak>
        <div x-show="showModal"
             x-transition:enter="transition ease-out duration-300"
             x-transition:enter-start="opacity-0 scale-95"
             x-transition:enter-end="opacity-100 scale-100"
             class="bg-white rounded-2xl shadow-2xl max-w-lg w-full max-h-[90vh] overflow-y-auto">
            
            <template x-if="selectedLead">
                <div>
                    <!-- Modal Header -->
                    <div class="p-6 border-b border-slate-100 bg-gradient-to-r from-primary-50 to-accent-50">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-4">
                                <div class="w-16 h-16 rounded-full bg-gradient-to-br from-primary-400 to-accent-500 flex items-center justify-center text-white font-bold text-xl"
                                     x-text="selectedLead.nombre.charAt(0) + (selectedLead.apellidos?.charAt(0) || '')">
                                </div>
                                <div>
                                    <h2 class="text-xl font-bold text-slate-800" x-text="selectedLead.nombre + ' ' + selectedLead.apellidos"></h2>
                                    <p class="text-sm text-slate-500" x-text="'DNI: ' + selectedLead.dni"></p>
                                </div>
                            </div>
                            <button @click="showModal = false" class="p-2 rounded-lg hover:bg-white/50 transition-colors">
                                <svg class="w-5 h-5 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            </button>
                        </div>
                    </div>
                    
                    <!-- Modal Body -->
                    <div class="p-6 space-y-4">
                        <div class="grid grid-cols-2 gap-4">
                            <div class="p-4 rounded-xl bg-slate-50">
                                <p class="text-xs text-slate-500 mb-1">Teléfono</p>
                                <p class="font-semibold text-slate-800" x-text="selectedLead.telefono"></p>
                            </div>
                            <div class="p-4 rounded-xl bg-slate-50">
                                <p class="text-xs text-slate-500 mb-1">Correo</p>
                                <p class="font-semibold text-slate-800 text-sm truncate" x-text="selectedLead.correo"></p>
                            </div>
                            <div class="p-4 rounded-xl bg-slate-50">
                                <p class="text-xs text-slate-500 mb-1">Facultad</p>
                                <p class="font-semibold text-slate-800" x-text="selectedLead.unidad"></p>
                            </div>
                            <div class="p-4 rounded-xl bg-slate-50">
                                <p class="text-xs text-slate-500 mb-1">Programa</p>
                                <p class="font-semibold text-slate-800" x-text="selectedLead.programa"></p>
                            </div>
                        </div>
                        
                        <div class="p-4 rounded-xl bg-slate-50">
                            <p class="text-xs text-slate-500 mb-1">Detalle del Programa</p>
                            <p class="font-semibold text-slate-800" x-text="selectedLead.detalle_programa || 'No especificado'"></p>
                        </div>
                        
                        <!-- WhatsApp Templates -->
                        <div class="border-t border-slate-100 pt-4">
                            <p class="text-sm font-semibold text-slate-700 mb-3">Enviar mensaje de WhatsApp:</p>
                            <div class="space-y-2">
                                <a :href="'https://wa.me/51' + selectedLead.telefono + '?text=' + getWhatsAppMessage(selectedLead, 'primer_contacto')"
                                   target="_blank"
                                   class="flex items-center gap-3 p-3 rounded-xl bg-green-50 text-green-700 hover:bg-green-100 transition-colors">
                                    <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24">
                                        <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347z"/>
                                    </svg>
                                    <span class="font-medium">Primer Contacto</span>
                                </a>
                                <a :href="'https://wa.me/51' + selectedLead.telefono + '?text=' + getWhatsAppMessage(selectedLead, 'seguimiento')"
                                   target="_blank"
                                   class="flex items-center gap-3 p-3 rounded-xl bg-yellow-50 text-yellow-700 hover:bg-yellow-100 transition-colors">
                                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    <span class="font-medium">Seguimiento</span>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </template>
        </div>
    </div>
</div>

<script>
function crmList() {
    return {
        leads: [],
        filteredLeads: [],
        filtrosUnidades: [],
        filtrosProgramas: [],
        searchQuery: '',
        filterEstado: '',
        filterFacultad: '',
        filterPrograma: '',
        filterCarpeta: '',
        filterPago: '',
        filterSemaforo: '',
        viewMode: 'table',
        showModal: false,
        selectedLead: null,
        loading: true,
        
        async init() {
            await Promise.all([
                this.loadLeads(),
                this.loadFilters()
            ]);
            this.filteredLeads = this.leads;
            this.loading = false;
            
            // Check URL params for filters
            const params = new URLSearchParams(window.location.search);
            
            // Filtro de semáforo urgente
            if (params.get('filter') === 'urgente') {
                this.filterSemaforo = 'red';
            }
            // Filtro de nuevos
            if (params.get('filter') === 'nuevo') {
                this.filterEstado = 'NUEVO';
            }
            // Filtro de estado desde URL
            if (params.get('filterEstado')) {
                this.filterEstado = params.get('filterEstado');
            }
            // Filtro de carpeta desde URL
            if (params.get('filterCarpeta')) {
                this.filterCarpeta = params.get('filterCarpeta');
            }
            // Filtro de pago desde URL
            if (params.get('filterPago')) {
                this.filterPago = params.get('filterPago');
            }
            
            // Aplicar filtros si hay alguno activo
            if (this.filterSemaforo || this.filterEstado || this.filterCarpeta || this.filterPago) {
                this.filterLeads();
            }
        },
        
        async loadFilters() {
            // Ya no cargamos de API separada porque los datos vienen en los leads
            // Se procesará en loadLeads
        },
        
        extractFiltersFromLeads() {
            const unidades = new Set();
            const programas = new Set();
            
            this.leads.forEach(lead => {
                if (lead.unidad) unidades.add(lead.unidad);
                if (lead.programa) programas.add(lead.programa);
            });
            
            this.filtrosUnidades = Array.from(unidades).sort();
            this.filtrosProgramas = Array.from(programas).sort();
        },
        
        async loadLeads() {
            this.loading = true;
            try {
                // Intentar cargar desde Google Sheets
                // Intentar cargar desde Google Sheets (con timestamp para evitar caché)
                const response = await fetch('<?= $baseUrl ?>/api/sheets-leads?t=' + new Date().getTime());
                const data = await response.json();
                
                if (data.success) {
                    // Normalizar datos antes de asignar
                    this.leads = (data.leads || []).map(lead => {
                        // Normalizar Estado (PENDIENTE/Pendiente -> NUEVO)
                        let estado = (lead.estado || lead.estado_crm || '').toUpperCase();
                        if (estado === 'PENDIENTE' || estado === 'NUEVO' || !estado) {
                            lead.estado = 'NUEVO';
                        } else {
                            lead.estado = estado;
                        }
                        
                        // Normalizar otros campos si es necesario
                        if (lead.unidad) lead.unidad = lead.unidad.trim();
                        if (lead.programa) lead.programa = lead.programa.trim();
                        
                        return lead;
                    });
                    
                    this.extractFiltersFromLeads();
                } else {
                    console.error('Error loading sheets leads:', data.error);
                    this.leads = [];
                }
            } catch (error) {
                console.error('Error loading leads:', error);
            }
        },
        
        filterLeads() {
            this.filteredLeads = this.leads.filter(lead => {
                // Search query
                if (this.searchQuery) {
                    const query = this.searchQuery.toLowerCase();
                    const matchesSearch = 
                        lead.nombre?.toLowerCase().includes(query) ||
                        lead.apellidos?.toLowerCase().includes(query) ||
                        lead.dni?.includes(query) ||
                        lead.telefono?.includes(query) ||
                        lead.correo?.toLowerCase().includes(query);
                    if (!matchesSearch) return false;
                }
                
                // Estado filter
                if (this.filterEstado && lead.estado !== this.filterEstado) {
                    return false;
                }
                
                // Facultad filter
                if (this.filterFacultad && lead.unidad !== this.filterFacultad) {
                    return false;
                }
                
                // Programa filter
                if (this.filterPrograma && lead.programa !== this.filterPrograma) {
                    return false;
                }

                // Carpeta filter
                if (this.filterCarpeta) {
                    const carpetaStatus = this.getCarpetaStatus(lead);
                    if (this.filterCarpeta !== carpetaStatus) {
                        return false;
                    }
                }

                // Pago filter
                if (this.filterPago) {
                    const tienePago = this.hasPago(lead);
                    if (this.filterPago === 'si' && !tienePago) return false;
                    if (this.filterPago === 'no' && tienePago) return false;
                }

                // Semaforo filter (Hidden in UI but used by Dashboard)
                if (this.filterSemaforo && lead.semaforo !== this.filterSemaforo) {
                    return false;
                }
                
                return true;
            });
        },
        
        clearFilters() {
            this.searchQuery = '';
            this.filterEstado = '';
            this.filterFacultad = '';
            this.filterPrograma = '';
            this.filterCarpeta = '';
            this.filterPago = '';
            this.filteredLeads = this.leads;
        },
        
        openLeadModal(lead) {
            this.selectedLead = lead;
            this.showModal = true;
        },
        
        async updateLeadStatus(lead) {
            try {
                const response = await fetch('<?= $baseUrl ?>/api/lead-update', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        dni: lead.dni,
                        data: { 'ESTADO_CRM': lead.estado }
                    })
                });
                const result = await response.json();
                
                if (result.success) {
                    window.dispatchEvent(new CustomEvent('notify', {
                        detail: { type: 'success', message: `Estado actualizado a ${lead.estado}` }
                    }));
                } else {
                    window.dispatchEvent(new CustomEvent('notify', {
                        detail: { type: 'error', message: result.error || 'Error al actualizar' }
                    }));
                }
            } catch (error) {
                console.error('Error updating status:', error);
            }
        },
        
        async updateAsesor(lead, nuevoAsesor) {
            if (nuevoAsesor === (lead.asesor_asignado || lead.asesor || '')) {
                return; // No hay cambio
            }
            
            try {
                const response = await fetch('<?= $baseUrl ?>/api/lead-update', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        dni: lead.dni,
                        data: { 'ASESOR_ASIGNADO': nuevoAsesor }
                    })
                });
                const result = await response.json();
                
                if (result.success) {
                    lead.asesor_asignado = nuevoAsesor;
                    lead.asesor = nuevoAsesor;
                    window.dispatchEvent(new CustomEvent('notify', {
                        detail: { type: 'success', message: `Asesor asignado: ${nuevoAsesor || 'Sin asignar'}` }
                    }));
                } else {
                    window.dispatchEvent(new CustomEvent('notify', {
                        detail: { type: 'error', message: result.error || 'Error al asignar asesor' }
                    }));
                }
            } catch (error) {
                console.error('Error updating asesor:', error);
            }
        },

        async updatePago(lead, nuevoEstado) {
            try {
                // Actualizar optimísticamente UI
                const originalValue = lead.conocimiento_pago;
                lead.conocimiento_pago = nuevoEstado;
                
                const response = await fetch('<?= $baseUrl ?>/api/lead-update', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        dni: lead.dni,
                        data: { 'CONOCIMIENTO_PAGO': nuevoEstado }
                    })
                });
                const result = await response.json();
                
                if (result.success) {
                    window.dispatchEvent(new CustomEvent('notify', {
                        detail: { type: 'success', message: `Pago actualizado: ${nuevoEstado}` }
                    }));
                } else {
                    // Revertir si falla
                    lead.conocimiento_pago = originalValue;
                    window.dispatchEvent(new CustomEvent('notify', {
                        detail: { type: 'error', message: result.error || 'Error al actualizar pago' }
                    }));
                }
            } catch (error) {
                console.error('Error updating pago:', error);
            }
        },
        
        // ═══════════════════════════════════════════════════════════════
        // FUNCIONES PARA CARPETA Y PAGO
        // ═══════════════════════════════════════════════════════════════
        
        getCarpetaStatus(lead) {
            // Prioridad: confirmada > revisada > enviada > pendiente
            // Los campos vienen como: envio_carpeta, revision_carpeta, confirmacion_carpeta
            const confirmada = lead.confirmacion_carpeta || lead['confirmación_carpeta'] || '';
            const revisada = lead.revision_carpeta || lead['revisión_carpeta'] || '';
            const enviada = lead.envio_carpeta || lead['envío_carpeta'] || '';
            
            // Verificar si tienen valor (no vacío, no "NO", no "PENDIENTE")
            const hasValue = (val) => {
                if (!val) return false;
                const v = String(val).trim().toUpperCase();
                return v !== '' && v !== 'NO' && v !== 'PENDIENTE' && v !== 'N/A';
            };
            
            if (hasValue(confirmada)) return 'confirmada';
            if (hasValue(revisada)) return 'revisada';
            if (hasValue(enviada)) return 'enviada';
            return 'pendiente';
        },
        
        getCarpetaIcon(lead) {
            const status = this.getCarpetaStatus(lead);
            const icons = {
                'confirmada': '✅',
                'revisada': '👀',
                'enviada': '📤',
                'pendiente': '⏳'
            };
            return icons[status] || '📁';
        },
        
        getCarpetaLabel(lead) {
            const status = this.getCarpetaStatus(lead);
            const labels = {
                'confirmada': 'Confirmada',
                'revisada': 'Revisada',
                'enviada': 'Enviada',
                'pendiente': 'Pendiente'
            };
            return labels[status] || 'Sin estado';
        },
        
        hasPago(lead) {
            // Buscar columna de pago - puede ser: conocimiento_pago, pago, voucher, etc.
            const campoPago = lead.conocimiento_pago || lead.pago || lead.voucher || lead.comprobante_pago || '';
            
            if (!campoPago) return false;
            
            const valor = String(campoPago).trim().toUpperCase();
            
            // Valores que indican que SÍ pagó
            const valoresPago = ['SI', 'SÍ', 'PAGADO', 'PAGÓ', 'CONFIRMADO', 'REALIZADO', 'OK', '1', 'TRUE'];
            
            // Si contiene alguno de estos valores, consideramos que pagó
            for (const v of valoresPago) {
                if (valor.includes(v)) return true;
            }
            
            // Si el valor no está vacío y no es un valor negativo, asumimos que tiene info de pago
            const valoresNoPago = ['NO', 'PENDIENTE', 'SIN PAGO', 'FALTA', 'N/A', '0', 'FALSE'];
            for (const v of valoresNoPago) {
                if (valor.includes(v)) return false;
            }
            
            // Si tiene contenido pero no matchea ningún patrón, verificar si parece un voucher
            return valor.length > 3;
        },
        
        isProvince(lead) {
            const domicilio = (lead.domicilio || lead.direccion || '').toLowerCase();
            const limaTerms = ['lima', 'callao', 'san isidro', 'miraflores', 'surco', 'la molina', 'san borja', 'jesús maría', 'lince', 'pueblo libre', 'magdalena', 'san miguel', 'breña', 'cercado', 'rimac', 'los olivos', 'san martín', 'independencia', 'comas', 'carabayllo', 'puente piedra', 'ventanilla', 'ate', 'santa anita', 'chaclacayo', 'lurín', 'villa el salvador', 'villa maría', 'san juan de lurigancho', 'sjl', 'chorrillos', 'barranco', 'surquillo'];
            
            // Si está vacío, asumimos Lima
            if (!domicilio) return false;
            
            // Verificar si contiene algún término de Lima
            for (const term of limaTerms) {
                if (domicilio.includes(term)) {
                    return false;
                }
            }
            
            // Si no contiene términos de Lima, es provincia
            return true;
        },
        
        getWhatsAppMessage(lead, type = null) {
            const nombre = lead.nombre || '';
            const apellidos = lead.apellidos || '';
            const nombreCompleto = (nombre + ' ' + apellidos).trim();
            // Priorizar el nombre detallado del programa (ej: "Maestría en Tributación")
            const programa = lead.detalle_programa || lead.programa || 'Posgrado';
            
            // Mensaje personalizado con el programa directo entre paréntesis
            const msg = `Hola ${nombreCompleto}, te saluda Edgar Alexis Ramos Trujillo de la Escuela de Posgrado de la UNAC, referente al programa ( "${programa}" ).`;
            
            return encodeURIComponent(msg);
        }
    }
}
</script>
