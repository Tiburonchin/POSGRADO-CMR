<?php
/**
 * SIG Posgrado UNAC - Sidebar Component (Clean Design)
 * 
 * Navegación lateral minimalista con micro-interacciones
 */

$menuItems = [
    ['id' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'home'],
    ['id' => 'crm', 'label' => 'CRM Admisión', 'icon' => 'users', 'badge' => 3],
    ['id' => 'email', 'label' => 'Email CRM', 'icon' => 'mail'],
    ['id' => 'drive', 'label' => 'Galería DAM', 'icon' => 'photograph'],
    ['id' => 'catalogo', 'label' => 'Catálogos', 'icon' => 'book-open'],
    ['id' => 'usuarios', 'label' => 'Usuarios', 'icon' => 'settings'],
];
?>

<!-- Mobile Overlay -->
<div x-show="mobileMenuOpen" 
     x-transition:enter="transition-opacity ease-out duration-200"
     x-transition:enter-start="opacity-0"
     x-transition:enter-end="opacity-100"
     x-transition:leave="transition-opacity ease-in duration-150"
     @click="mobileMenuOpen = false"
     class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-40 lg:hidden"
     x-cloak>
</div>

<!-- Sidebar -->
<aside :class="[
           sidebarOpen ? 'w-60' : 'w-[72px]',
           mobileMenuOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'
       ]"
       class="fixed inset-y-0 left-0 z-50 flex flex-col bg-slate-900 transition-all duration-200 ease-out">
    
    <!-- Logo -->
    <div class="flex items-center h-14 px-4">
        <button @click="navigateTo('dashboard')" class="flex items-center gap-3 group">
            <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-blue-500 to-violet-500 flex items-center justify-center shadow-lg shadow-blue-500/20 group-hover:shadow-blue-500/40 group-hover:scale-105 transition-all duration-200">
                <svg class="w-5 h-5 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                </svg>
            </div>
            <span x-show="sidebarOpen" x-transition.opacity.duration.150ms class="text-white font-semibold">SIG Posgrado</span>
        </button>
    </div>
    
    <!-- Navigation -->
    <nav class="flex-1 py-4 px-3 overflow-y-auto">
        <ul class="space-y-1">
            <?php foreach ($menuItems as $item): ?>
            <li>
                <button @click="navigateTo('<?= $item['id'] ?>')" 
                        class="w-full flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-all duration-150 group"
                        :class="currentPage === '<?= $item['id'] ?>' 
                            ? 'bg-white/10 text-white' 
                            : 'text-slate-400 hover:text-white hover:bg-white/5'">
                    
                    <!-- Icon -->
                    <div class="w-8 h-8 rounded-lg flex items-center justify-center transition-all duration-150"
                         :class="currentPage === '<?= $item['id'] ?>' 
                             ? 'bg-gradient-to-br from-blue-500 to-violet-500 text-white shadow-lg shadow-blue-500/25' 
                             : 'text-slate-400 group-hover:text-white'">
                        <?php include TEMPLATES_PATH . '/components/icons/' . $item['icon'] . '.php'; ?>
                    </div>
                    
                    <!-- Label -->
                    <span x-show="sidebarOpen" x-transition.opacity.duration.150ms class="flex-1 text-left"><?= $item['label'] ?></span>
                    
                    <!-- Badge -->
                    <?php if ($item['id'] === 'crm'): ?>
                    <span x-show="sidebarOpen && newLeadsCount > 0" 
                          x-transition
                          class="w-5 h-5 flex items-center justify-center text-[10px] font-bold rounded-full bg-red-500 text-white"
                          x-text="newLeadsCount">
                    </span>
                    <?php endif; ?>
                </button>
            </li>
            <?php endforeach; ?>
        </ul>
    </nav>
    
    <!-- Notification Logic -->
    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.store('notifications', {
                count: 0
            });
            
            // Comprobar nuevos leads
            checkNewLeads();
        });

        async function checkNewLeads() {
            try {
                const response = await fetch('<?= $baseUrl ?>/api/sheets-leads');
                const data = await response.json();
                
                if (data.success && data.leads) {
                    const lastVisit = localStorage.getItem('crm_last_visit');
                    
                    if (!lastVisit) {
                        // Primera vez, marcar todos como nuevos o ninguno según preferencia
                        // Asumimos 0 si nunca ha entrado para no espantar
                        document.querySelector('[x-data]').__x.$data.newLeadsCount = 0;
                        return;
                    }
                    
                    const lastVisitDate = new Date(lastVisit);
                    let newCount = 0;
                    
                    data.leads.forEach(lead => {
                        const fechaRegistro = lead.fecha_registro || lead.fecha_registro_crm;
                        if (fechaRegistro) {
                            // Convertir DD/MM/YYYY a Date
                            const parts = fechaRegistro.split('/');
                            // Asumimos formato DD/MM/YYYY
                            if (parts.length === 3) {
                                const leadDate = new Date(`${parts[2]}-${parts[1]}-${parts[0]}`);
                                if (leadDate > lastVisitDate) {
                                    newCount++;
                                }
                            }
                        }
                    });
                    
                    // Actualizar contador en el componente padre (layout)
                    // Asumimos que sidebar está dentro del layout principal con x-data="{ ..., newLeadsCount: 0 }"
                    // Si no, despachamos evento
                    window.dispatchEvent(new CustomEvent('update-badges', { detail: { count: newCount } }));
                }
            } catch (e) {
                console.error('Error checking notifications:', e);
            }
        }
    </script>
    
    <!-- Toggle -->
    <button @click="sidebarOpen = !sidebarOpen" 
            class="hidden lg:flex absolute -right-3 top-16 w-6 h-6 rounded-full bg-slate-800 border border-slate-700 text-slate-400 items-center justify-center hover:text-white hover:bg-slate-700 transition-colors shadow-lg">
        <svg :class="sidebarOpen ? '' : 'rotate-180'" class="w-3 h-3 transition-transform duration-200" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
        </svg>
    </button>
    
    <!-- User -->
    <div class="p-3 border-t border-slate-800">
        <div class="flex items-center gap-3 p-2 rounded-lg hover:bg-white/5 cursor-pointer transition-colors group">
            <div class="w-8 h-8 rounded-full bg-gradient-to-br from-emerald-400 to-cyan-500 flex items-center justify-center text-white text-sm font-bold group-hover:scale-105 transition-transform">
                U
            </div>
            <div x-show="sidebarOpen" x-transition.opacity.duration.150ms class="flex-1 min-w-0">
                <p class="text-sm font-medium text-white truncate">Usuario Demo</p>
                <p class="text-xs text-slate-500 truncate">Asesor</p>
            </div>
        </div>
    </div>
</aside>
