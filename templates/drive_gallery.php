<?php
/**
 * SIG Posgrado UNAC - Drive Gallery (DAM)
 * 
 * Galería multimedia con búsqueda, filtros y lightbox
 */
?>

<div x-data="driveGallery()" x-init="init()" class="space-y-6">
    
    <!-- Header -->
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Galería Multimedia</h1>
            <p class="text-slate-500">Gestión de Activos Digitales - Drive Institucional</p>
        </div>
        
        <!-- Upload Button -->
        <button @click="showUploadModal = true"
                class="inline-flex items-center gap-2 px-6 py-3 bg-gradient-to-r from-primary-500 to-accent-500 text-white font-medium rounded-xl shadow-lg shadow-primary-500/25 hover:shadow-primary-500/40 hover:scale-105 transition-all">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12" />
            </svg>
            Subir Archivos
        </button>
    </div>
    
    <!-- Filters Bar -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-4">
        <div class="flex flex-col lg:flex-row lg:items-center gap-4">
            
            <!-- Search -->
            <div class="relative flex-1">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                    <svg class="w-5 h-5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                </div>
                <input type="text" 
                       x-model="searchQuery"
                       @input="filterFiles()"
                       placeholder="Buscar archivos, carpetas, eventos..."
                       class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500/20 focus:border-primary-500 focus:bg-white transition-all">
            </div>
            
            <!-- Filter Dropdowns -->
            <div class="flex flex-wrap items-center gap-3">
                <!-- Type Filter -->
                <select x-model="filterType" @change="filterFiles()"
                        class="px-4 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500/20 focus:border-primary-500">
                    <option value="">Todos los tipos</option>
                    <option value="image">📷 Solo Imágenes</option>
                    <option value="video">🎬 Solo Videos</option>
                    <option value="document">📄 Documentos</option>
                </select>
                
                <!-- Facultad Filter -->
                <select x-model="filterFacultad" @change="filterFiles()"
                        class="px-4 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500/20 focus:border-primary-500">
                    <option value="">Todas las facultades</option>
                    <option value="FCS">FCS</option>
                    <option value="FIEE">FIEE</option>
                    <option value="FCE">FCE</option>
                    <option value="FIIS">FIIS</option>
                    <option value="FIQ">FIQ</option>
                    <option value="FIPA">FIPA</option>
                </select>
                
                <!-- Grid Size -->
                <div class="flex items-center gap-1 bg-slate-100 rounded-lg p-1">
                    <button @click="gridSize = 'small'" 
                            :class="gridSize === 'small' ? 'bg-white shadow-sm' : ''"
                            class="p-2 rounded-lg transition-all">
                        <svg class="w-4 h-4 text-slate-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
                        </svg>
                    </button>
                    <button @click="gridSize = 'large'" 
                            :class="gridSize === 'large' ? 'bg-white shadow-sm' : ''"
                            class="p-2 rounded-lg transition-all">
                        <svg class="w-4 h-4 text-slate-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 5a1 1 0 011-1h14a1 1 0 011 1v2a1 1 0 01-1 1H5a1 1 0 01-1-1V5zM4 13a1 1 0 011-1h6a1 1 0 011 1v6a1 1 0 01-1 1H5a1 1 0 01-1-1v-6zM16 13a1 1 0 011-1h2a1 1 0 011 1v6a1 1 0 01-1 1h-2a1 1 0 01-1-1v-6z" />
                        </svg>
                    </button>
                </div>
            </div>
        </div>
        
        <!-- Results count -->
        <div class="mt-3 flex items-center justify-between">
            <p class="text-sm text-slate-500">
                <span class="font-semibold text-slate-700" x-text="filteredFiles.length"></span> archivos encontrados
            </p>
            <button @click="refreshIndex()" 
                    class="text-sm text-primary-600 hover:text-primary-700 flex items-center gap-1">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                </svg>
                Actualizar
            </button>
        </div>
    </div>
    
    <!-- Error State -->
    <div x-show="apiError" class="bg-red-50 border border-red-200 rounded-2xl p-6 text-center">
        <div class="w-16 h-16 mx-auto rounded-full bg-red-100 flex items-center justify-center mb-4">
            <svg class="w-8 h-8 text-red-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
            </svg>
        </div>
        <p class="text-red-700 font-medium" x-text="apiError"></p>
        <p class="text-red-500 text-sm mt-2">Verifica la configuración de Google Drive en el archivo .env</p>
    </div>
    
    <!-- Folder Navigation -->
    <div x-show="!apiError && (folderHistory.length > 0 || folders.length > 0)" class="space-y-4">
        <!-- Breadcrumb / Back button -->
        <div x-show="folderHistory.length > 0" class="flex items-center gap-2">
            <button @click="goBack()" class="flex items-center gap-2 px-4 py-2 bg-slate-100 hover:bg-slate-200 rounded-xl text-slate-700 transition-colors">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                </svg>
                Volver
            </button>
            <button @click="goToRoot()" class="flex items-center gap-2 px-4 py-2 bg-slate-100 hover:bg-slate-200 rounded-xl text-slate-700 transition-colors">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                </svg>
                Inicio
            </button>
        </div>
        
        <!-- Folders Grid -->
        <div x-show="folders.length > 0" class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-3">
            <template x-for="folder in folders" :key="folder.id">
                <div @click="openFolder(folder)" 
                     class="group flex items-center gap-3 p-4 bg-white rounded-xl border border-slate-100 shadow-sm cursor-pointer hover:shadow-md hover:border-primary-200 transition-all">
                    <div class="w-10 h-10 rounded-lg bg-amber-100 flex items-center justify-center flex-shrink-0">
                        <svg class="w-6 h-6 text-amber-600" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M10 4H4a2 2 0 00-2 2v12a2 2 0 002 2h16a2 2 0 002-2V8a2 2 0 00-2-2h-8l-2-2z" />
                        </svg>
                    </div>
                    <span class="text-sm font-medium text-slate-700 truncate" x-text="folder.name"></span>
                </div>
            </template>
        </div>
    </div>
    
    <!-- Gallery Grid -->
    <div :class="gridSize === 'small' ? 'grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 xl:grid-cols-6' : 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4'"
         class="grid gap-4" x-show="!apiError">
        
        <template x-for="(file, index) in filteredFiles" :key="file.id">
            <div @click="openLightbox(index)"
                 class="group relative bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden cursor-pointer hover-lift">
                
                <!-- Thumbnail -->
                <div class="aspect-square bg-slate-100 overflow-hidden">
                    <template x-if="file.isImage">
                        <img :src="file.thumbnailLink" 
                             :alt="file.name"
                             class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-300"
                             loading="lazy">
                    </template>
                    <template x-if="file.isVideo">
                        <div class="w-full h-full flex items-center justify-center bg-gradient-to-br from-slate-800 to-slate-900">
                            <div class="w-16 h-16 rounded-full bg-white/20 flex items-center justify-center backdrop-blur-sm group-hover:scale-110 transition-transform">
                                <svg class="w-8 h-8 text-white ml-1" fill="currentColor" viewBox="0 0 24 24">
                                    <path d="M8 5v14l11-7z"/>
                                </svg>
                            </div>
                        </div>
                    </template>
                    <template x-if="!file.isImage && !file.isVideo">
                        <div class="w-full h-full flex items-center justify-center bg-slate-50">
                            <svg class="w-12 h-12 text-slate-300" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                            </svg>
                        </div>
                    </template>
                </div>
                
                <!-- Info Overlay -->
                <div class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-black/70 to-transparent p-3 translate-y-full group-hover:translate-y-0 transition-transform">
                    <p class="text-white text-sm font-medium truncate" x-text="file.name"></p>
                    <p class="text-white/70 text-xs" x-text="file.createdTime"></p>
                </div>
                
                <!-- Badges -->
                <div class="absolute top-2 left-2 flex gap-1">
                    <template x-if="file.isImage">
                        <span class="px-2 py-0.5 rounded-full text-xs font-medium bg-blue-500 text-white">IMG</span>
                    </template>
                    <template x-if="file.isVideo">
                        <span class="px-2 py-0.5 rounded-full text-xs font-medium bg-purple-500 text-white">VID</span>
                    </template>
                </div>
                
                <!-- Quick Actions -->
                <div class="absolute top-2 right-2 flex gap-1 opacity-0 group-hover:opacity-100 transition-opacity">
                    <a :href="getDownloadUrl(file)" 
                       @click.stop
                       class="p-2 rounded-lg bg-green-500/90 text-white hover:bg-green-600 shadow-lg"
                       title="Descargar">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                        </svg>
                    </a>
                    <button @click.stop="copyLink(file)" 
                            class="p-2 rounded-lg bg-white/90 text-slate-700 hover:bg-white shadow-lg"
                            title="Copiar enlace">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 5H6a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2v-1M8 5a2 2 0 002 2h2a2 2 0 002-2M8 5a2 2 0 012-2h2a2 2 0 012 2m0 0h2a2 2 0 012 2v3m2 4H10m0 0l3-3m-3 3l3 3" />
                        </svg>
                    </button>
                    <a :href="file.webViewLink" 
                       target="_blank"
                       @click.stop
                       class="p-2 rounded-lg bg-white/90 text-slate-700 hover:bg-white shadow-lg"
                       title="Ver en Drive">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                        </svg>
                    </a>
                    <button @click.stop="confirmDelete(file)" 
                            class="p-2 rounded-lg bg-red-500/90 text-white hover:bg-red-600 shadow-lg"
                            title="Eliminar">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                        </svg>
                    </button>
                </div>
            </div>
        </template>
    </div>
    
    <!-- Empty State -->
    <div x-show="filteredFiles.length === 0 && !loading" class="bg-white rounded-2xl shadow-sm border border-slate-100 p-12 text-center">
        <div class="w-20 h-20 mx-auto rounded-full bg-slate-100 flex items-center justify-center mb-4">
            <svg class="w-10 h-10 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
            </svg>
        </div>
        <p class="text-slate-600 font-medium text-lg">No hay archivos</p>
        <p class="text-slate-400 mt-1">Sube archivos o configura el índice de Drive</p>
        <button @click="showUploadModal = true"
                class="mt-4 inline-flex items-center gap-2 px-6 py-3 bg-primary-500 text-white font-medium rounded-xl hover:bg-primary-600 transition-colors">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
            </svg>
            Subir primer archivo
        </button>
    </div>
    
    <!-- Loading State -->
    <div x-show="loading" class="flex items-center justify-center py-12">
        <div class="animate-spin rounded-full h-12 w-12 border-b-2 border-primary-500"></div>
    </div>
    
    <!-- Lightbox -->
    <div x-show="showLightbox" 
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-200"
         class="fixed inset-0 z-50 bg-black/95 flex items-center justify-center"
         @keydown.escape.window="showLightbox = false"
         @keydown.left.window="prevImage()"
         @keydown.right.window="nextImage()"
         x-cloak>
        
        <!-- Close Button -->
        <button @click="showLightbox = false" 
                class="absolute top-4 right-4 p-3 rounded-full bg-white/10 text-white hover:bg-white/20 transition-colors z-10">
            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>
        
        <!-- Navigation -->
        <button @click="prevImage()" 
                class="absolute left-4 p-3 rounded-full bg-white/10 text-white hover:bg-white/20 transition-colors">
            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
            </svg>
        </button>
        <button @click="nextImage()" 
                class="absolute right-4 p-3 rounded-full bg-white/10 text-white hover:bg-white/20 transition-colors">
            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
            </svg>
        </button>
        
        <!-- Image -->
        <template x-if="currentFile && currentFile.isImage">
            <img :src="getPreviewUrl(currentFile)" 
                 :alt="currentFile.name"
                 class="max-w-[90vw] max-h-[85vh] object-contain rounded-lg shadow-2xl"
                 @error="$event.target.src = currentFile.thumbnailLink">
        </template>
        
        <!-- Video -->
        <template x-if="currentFile && currentFile.isVideo">
            <div class="flex flex-col items-center gap-4">
                <div class="w-[80vw] max-w-4xl aspect-video bg-slate-900 rounded-lg flex items-center justify-center">
                    <a :href="currentFile.webViewLink" 
                       target="_blank"
                       class="flex flex-col items-center gap-3 text-white">
                        <div class="w-20 h-20 rounded-full bg-white/20 flex items-center justify-center">
                            <svg class="w-10 h-10 ml-1" fill="currentColor" viewBox="0 0 24 24">
                                <path d="M8 5v14l11-7z"/>
                            </svg>
                        </div>
                        <span>Ver video en Drive</span>
                    </a>
                </div>
            </div>
        </template>
        
        <!-- Info Bar -->
        <div class="absolute bottom-0 left-0 right-0 p-4 bg-gradient-to-t from-black/80 to-transparent">
            <div class="flex items-center justify-between max-w-4xl mx-auto">
                <div>
                    <p class="text-white font-medium" x-text="currentFile?.name"></p>
                    <p class="text-white/60 text-sm" x-text="currentFile?.path"></p>
                </div>
                <div class="flex items-center gap-3">
                    <a :href="getDownloadUrl(currentFile)"
                       class="px-4 py-2 rounded-lg bg-green-500 text-white hover:bg-green-600 text-sm font-medium transition-colors flex items-center gap-2">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                        </svg>
                        Descargar
                    </a>
                    <button @click="copyLink(currentFile)"
                            class="px-4 py-2 rounded-lg bg-white/10 text-white hover:bg-white/20 text-sm font-medium transition-colors">
                        Copiar enlace
                    </button>
                    <a :href="currentFile?.webViewLink" 
                       target="_blank"
                       class="px-4 py-2 rounded-lg bg-primary-500 text-white hover:bg-primary-600 text-sm font-medium transition-colors">
                        Ver en Drive
                    </a>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Upload Modal -->
    <div x-show="showUploadModal" 
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-sm"
         @click.self="showUploadModal = false"
         x-cloak>
        
        <div class="bg-white rounded-2xl shadow-2xl max-w-lg w-full">
            <div class="p-6 border-b border-slate-100">
                <h2 class="text-xl font-bold text-slate-800">Subir Archivos</h2>
                <p class="text-slate-500 text-sm">Arrastra archivos o haz clic para seleccionar</p>
            </div>
            
            <div class="p-6">
                <!-- Drop Zone -->
                <div x-data="{ dragover: false }"
                     @dragover.prevent="dragover = true"
                     @dragleave.prevent="dragover = false"
                     @drop.prevent="dragover = false; handleDrop($event)"
                     :class="dragover ? 'border-primary-500 bg-primary-50' : 'border-slate-300'"
                     class="border-2 border-dashed rounded-2xl p-8 text-center transition-colors">
                    
                    <div class="w-16 h-16 mx-auto rounded-full bg-slate-100 flex items-center justify-center mb-4">
                        <svg class="w-8 h-8 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12" />
                        </svg>
                    </div>
                    
                    <p class="text-slate-600 font-medium">Arrastra tus archivos aquí</p>
                    <p class="text-slate-400 text-sm mt-1">o haz clic para buscar</p>
                    
                    <input type="file" 
                           multiple 
                           accept="image/*,video/*"
                           @change="handleFileSelect($event)"
                           class="hidden"
                           x-ref="fileInput">
                    
                    <button @click="$refs.fileInput.click()"
                            class="mt-4 px-6 py-2 bg-primary-500 text-white rounded-xl hover:bg-primary-600 transition-colors">
                        Seleccionar archivos
                    </button>
                </div>
                
                <!-- Upload Progress -->
                <template x-if="uploadQueue.length > 0">
                    <div class="mt-4 space-y-2">
                        <template x-for="file in uploadQueue" :key="file.name">
                            <div class="flex items-center gap-3 p-3 bg-slate-50 rounded-xl">
                                <svg class="w-5 h-5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                </svg>
                                <span class="flex-1 truncate text-sm text-slate-700" x-text="file.name"></span>
                                <span class="text-xs text-slate-400" x-text="formatBytes(file.size)"></span>
                            </div>
                        </template>
                    </div>
                </template>
            </div>
            
            <div class="p-6 border-t border-slate-100 bg-slate-50 flex justify-end gap-3">
                <button @click="showUploadModal = false"
                        class="px-6 py-2.5 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-100 transition-colors">
                    Cancelar
                </button>
                <button @click="uploadFiles()"
                        :disabled="uploadQueue.length === 0"
                        class="px-6 py-2.5 rounded-xl bg-primary-500 text-white hover:bg-primary-600 disabled:opacity-50 disabled:cursor-not-allowed transition-colors">
                    Subir archivos
                </button>
            </div>
        </div>
    </div>
    
    <!-- Delete Confirmation Modal -->
    <div x-show="showDeleteModal" 
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-sm"
         @click.self="showDeleteModal = false"
         x-cloak>
        
        <div class="bg-white rounded-2xl shadow-2xl max-w-md w-full">
            <div class="p-6 text-center">
                <div class="w-16 h-16 mx-auto rounded-full bg-red-100 flex items-center justify-center mb-4">
                    <svg class="w-8 h-8 text-red-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                    </svg>
                </div>
                <h3 class="text-xl font-bold text-slate-800 mb-2">¿Eliminar archivo?</h3>
                <p class="text-slate-500 mb-2">Esta acción no se puede deshacer.</p>
                <p class="text-slate-700 font-medium truncate" x-text="fileToDelete?.name"></p>
            </div>
            
            <div class="p-6 border-t border-slate-100 bg-slate-50 flex justify-center gap-3">
                <button @click="showDeleteModal = false; fileToDelete = null"
                        class="px-6 py-2.5 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-100 transition-colors">
                    Cancelar
                </button>
                <button @click="deleteFile()"
                        class="px-6 py-2.5 rounded-xl bg-red-500 text-white hover:bg-red-600 transition-colors">
                    Sí, eliminar
                </button>
            </div>
        </div>
    </div>
</div>

<script>
function driveGallery() {
    return {
        files: [],
        folders: [],
        filteredFiles: [],
        searchQuery: '',
        filterType: '',
        filterFacultad: '',
        gridSize: 'small',
        loading: true,
        showLightbox: false,
        showUploadModal: false,
        showDeleteModal: false,
        currentIndex: 0,
        uploadQueue: [],
        currentFolder: null,
        folderHistory: [],
        fileToDelete: null,
        apiError: null,
        
        get currentFile() {
            return this.filteredFiles[this.currentIndex] || null;
        },
        
        async init() {
            await this.loadFiles();
        },
        
        async loadFiles(folderId = null) {
            this.loading = true;
            this.apiError = null;
            
            try {
                const url = folderId 
                    ? `api/drive.php?folder=${folderId}`
                    : 'api/drive.php';
                    
                const response = await fetch(url);
                const data = await response.json();
                
                if (data.success) {
                    this.files = data.files || [];
                    this.folders = data.folders || [];
                    this.currentFolder = data.currentFolder;
                    this.filteredFiles = this.files;
                } else {
                    this.apiError = data.error || 'Error desconocido';
                    console.error('API Error:', data.error);
                }
            } catch (error) {
                console.error('Error loading files:', error);
                this.apiError = 'Error de conexión con el servidor';
            }
            this.loading = false;
        },
        
        // Navegar a una carpeta
        async openFolder(folder) {
            this.folderHistory.push(this.currentFolder);
            await this.loadFiles(folder.id);
        },
        
        // Volver a la carpeta anterior
        async goBack() {
            const previousFolder = this.folderHistory.pop();
            await this.loadFiles(previousFolder);
        },
        
        // Ir a la raíz
        async goToRoot() {
            this.folderHistory = [];
            await this.loadFiles(null);
        },
        
        getDemoFiles() {
            return [
                {
                    id: '1',
                    name: 'Ceremonia_Graduacion_2025.jpg',
                    thumbnailLink: 'https://picsum.photos/seed/grad1/400/400',
                    webViewLink: '#',
                    isImage: true,
                    isVideo: false,
                    createdTime: '15/01/2026',
                    path: '2026/01_ENERO/FCS_CEREMONIA'
                },
                {
                    id: '2',
                    name: 'Sustentacion_Tesis_FIEE.jpg',
                    thumbnailLink: 'https://picsum.photos/seed/tesis1/400/400',
                    webViewLink: '#',
                    isImage: true,
                    isVideo: false,
                    createdTime: '10/01/2026',
                    path: '2026/01_ENERO/FIEE_SUSTENTACION'
                },
                {
                    id: '3',
                    name: 'Inauguracion_Laboratorio.jpg',
                    thumbnailLink: 'https://picsum.photos/seed/lab1/400/400',
                    webViewLink: '#',
                    isImage: true,
                    isVideo: false,
                    createdTime: '05/01/2026',
                    path: '2026/01_ENERO/FIIS_LABORATORIO'
                },
                {
                    id: '4',
                    name: 'Conferencia_Internacional.mp4',
                    thumbnailLink: '',
                    webViewLink: '#',
                    isImage: false,
                    isVideo: true,
                    createdTime: '03/01/2026',
                    path: '2026/01_ENERO/FCE_CONFERENCIA'
                },
                {
                    id: '5',
                    name: 'Reunion_Docentes_2026.jpg',
                    thumbnailLink: 'https://picsum.photos/seed/reunion1/400/400',
                    webViewLink: '#',
                    isImage: true,
                    isVideo: false,
                    createdTime: '02/01/2026',
                    path: '2026/01_ENERO/ADMIN'
                },
                {
                    id: '6',
                    name: 'Workshop_Investigacion.jpg',
                    thumbnailLink: 'https://picsum.photos/seed/work1/400/400',
                    webViewLink: '#',
                    isImage: true,
                    isVideo: false,
                    createdTime: '01/01/2026',
                    path: '2026/01_ENERO/FIQ_WORKSHOP'
                }
            ];
        },
        
        filterFiles() {
            this.filteredFiles = this.files.filter(file => {
                // Search query
                if (this.searchQuery) {
                    const query = this.searchQuery.toLowerCase();
                    if (!file.name.toLowerCase().includes(query) && 
                        !(file.path && file.path.toLowerCase().includes(query))) {
                        return false;
                    }
                }
                
                // Type filter
                if (this.filterType === 'image' && !file.isImage) return false;
                if (this.filterType === 'video' && !file.isVideo) return false;
                if (this.filterType === 'document' && (file.isImage || file.isVideo)) return false;
                
                // Facultad filter
                if (this.filterFacultad && file.path && !file.path.includes(this.filterFacultad)) {
                    return false;
                }
                
                return true;
            });
        },
        
        openLightbox(index) {
            this.currentIndex = index;
            this.showLightbox = true;
        },
        
        // Generar URL de descarga directa de Google Drive
        getDownloadUrl(file) {
            if (!file || !file.id) return '#';
            // URL de descarga directa de Google Drive
            return `https://drive.google.com/uc?export=download&id=${file.id}`;
        },
        
        // Generar URL de preview de alta calidad
        getPreviewUrl(file) {
            if (!file) return '';
            // Si tiene thumbnailLink, usar versión de alta resolución
            if (file.thumbnailLink) {
                // Cambiar tamaño a máximo s2000 para mejor calidad
                return file.thumbnailLink.replace(/=s\d+/, '=s2000');
            }
            // Fallback: usar webContentLink o generar URL de Drive
            if (file.webContentLink) {
                return file.webContentLink;
            }
            // URL de visualización de Drive
            return `https://drive.google.com/uc?id=${file.id}`;
        },
        
        nextImage() {
            this.currentIndex = (this.currentIndex + 1) % this.filteredFiles.length;
        },
        
        prevImage() {
            this.currentIndex = (this.currentIndex - 1 + this.filteredFiles.length) % this.filteredFiles.length;
        },
        
        copyLink(file) {
            if (file && file.webViewLink) {
                navigator.clipboard.writeText(file.webViewLink).then(() => {
                    window.dispatchEvent(new CustomEvent('notify', {
                        detail: { type: 'success', message: 'Enlace copiado al portapapeles' }
                    }));
                });
            }
        },
        
        async refreshIndex() {
            window.dispatchEvent(new CustomEvent('notify', {
                detail: { type: 'info', message: 'Actualizando índice de Drive...' }
            }));
            await this.loadFiles();
        },
        
        handleFileSelect(event) {
            const files = Array.from(event.target.files);
            this.uploadQueue = files;
        },
        
        handleDrop(event) {
            const files = Array.from(event.dataTransfer.files);
            this.uploadQueue = files;
        },
        
        async uploadFiles() {
            if (this.uploadQueue.length === 0) return;
            
            window.dispatchEvent(new CustomEvent('notify', {
                detail: { type: 'info', message: `Subiendo ${this.uploadQueue.length} archivo(s)...` }
            }));
            
            let successCount = 0;
            
            for (const file of this.uploadQueue) {
                const formData = new FormData();
                formData.append('file', file);
                if (this.currentFolder) {
                    formData.append('folderId', this.currentFolder);
                }
                
                try {
                    const response = await fetch('<?= $baseUrl ?>/api/drive-upload', {
                        method: 'POST',
                        body: formData
                    });
                    const result = await response.json();
                    
                    if (result.success) {
                        successCount++;
                    }
                } catch (error) {
                    console.error('Error uploading:', error);
                }
            }
            
            if (successCount > 0) {
                window.dispatchEvent(new CustomEvent('notify', {
                    detail: { type: 'success', message: `${successCount} archivo(s) subidos correctamente` }
                }));
                await this.loadFiles(this.currentFolder);
            }
            
            this.uploadQueue = [];
            this.showUploadModal = false;
        },
        
        // Confirmar eliminación
        confirmDelete(file) {
            this.fileToDelete = file;
            this.showDeleteModal = true;
        },
        
        // Eliminar archivo
        async deleteFile() {
            if (!this.fileToDelete) return;
            
            try {
                const response = await fetch(`<?= $baseUrl ?>/api/drive-delete/${this.fileToDelete.id}`, {
                    method: 'POST'
                });
                const result = await response.json();
                
                if (result.success) {
                    window.dispatchEvent(new CustomEvent('notify', {
                        detail: { type: 'success', message: 'Archivo eliminado correctamente' }
                    }));
                    await this.loadFiles(this.currentFolder);
                } else {
                    window.dispatchEvent(new CustomEvent('notify', {
                        detail: { type: 'error', message: result.error || 'Error al eliminar' }
                    }));
                }
            } catch (error) {
                console.error('Error deleting:', error);
            }
            
            this.fileToDelete = null;
            this.showDeleteModal = false;
        },
        
        formatBytes(bytes) {
            if (bytes === 0) return '0 Bytes';
            const k = 1024;
            const sizes = ['Bytes', 'KB', 'MB', 'GB'];
            const i = Math.floor(Math.log(bytes) / Math.log(k));
            return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
        }
    }
}
</script>
