<?php
/**
 * SIG Posgrado UNAC - Layout Principal (SPA Mode)
 * 
 * Template base con navegación sin recarga de página
 */

// Iniciar sesión
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Forzar UTF-8 para emojis
header('Content-Type: text/html; charset=UTF-8');

// Definir las vistas disponibles
$availableViews = ['dashboard', 'crm', 'drive', 'catalogo', 'email', 'usuarios'];
$defaultView = 'dashboard';

// Variable global para userId (disponible en templates incluidos)
$currentUserId = $_SESSION['user_id'] ?? 'default';
?>
<!DOCTYPE html>
<html lang="es" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Sistema Integrado de Gestión - Escuela de Posgrado UNAC">
    <title>SIG Posgrado | UNAC</title>
    
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: {
                            50: '#f0f9ff',
                            100: '#e0f2fe',
                            200: '#bae6fd',
                            300: '#7dd3fc',
                            400: '#38bdf8',
                            500: '#0ea5e9',
                            600: '#0284c7',
                            700: '#0369a1',
                            800: '#075985',
                            900: '#0c4a6e',
                        },
                        accent: {
                            400: '#a78bfa',
                            500: '#8b5cf6',
                            600: '#7c3aed',
                        },
                        dark: {
                            800: '#1e293b',
                            900: '#0f172a',
                            950: '#020617',
                        }
                    },
                    fontFamily: {
                        sans: ['Inter', 'system-ui', 'sans-serif'],
                    },
                    animation: {
                        'fade-in': 'fadeIn 0.3s ease-out',
                        'slide-up': 'slideUp 0.3s ease-out',
                        'pulse-slow': 'pulse 3s infinite',
                    },
                }
            }
        }
    </script>
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Alpine.js -->
    <script defer src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js"></script>
    
    <!-- Chart.js para gráficos -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    
    <!-- Custom Styles -->
    <style>
        [x-cloak] { display: none !important; }
        
        .glass {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        
        .bg-gradient-sidebar {
            background: linear-gradient(180deg, #0f172a 0%, #1e293b 100%);
        }
        
        .hover-lift {
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        .hover-lift:hover {
            transform: translateY(-4px);
            box-shadow: 0 20px 40px -10px rgba(0, 0, 0, 0.15);
        }
        
        ::-webkit-scrollbar { width: 6px; height: 6px; }
        ::-webkit-scrollbar-track { background: #1e293b; }
        ::-webkit-scrollbar-thumb { background: #475569; border-radius: 3px; }
        ::-webkit-scrollbar-thumb:hover { background: #64748b; }
        
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        
        @keyframes slideUp {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .semaforo-red { 
            background: linear-gradient(135deg, #fecaca 0%, #fca5a5 100%);
            border-left: 4px solid #ef4444;
        }
        .semaforo-yellow { 
            background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%);
            border-left: 4px solid #f59e0b;
        }
        .semaforo-green { 
            background: linear-gradient(135deg, #d1fae5 0%, #a7f3d0 100%);
            border-left: 4px solid #10b981;
        }
        .semaforo-blue { 
            background: linear-gradient(135deg, #dbeafe 0%, #bfdbfe 100%);
            border-left: 4px solid #3b82f6;
        }
        
        .btn-whatsapp {
            background: linear-gradient(135deg, #25d366 0%, #128c7e 100%);
        }
        .btn-whatsapp:hover {
            background: linear-gradient(135deg, #128c7e 0%, #075e54 100%);
        }
        
        /* Page transition */
        .page-content {
            animation: fadeIn 0.3s ease-out;
        }
    </style>
</head>
<body class="h-full bg-slate-100 font-sans antialiased" 
      x-data="sigApp()" 
      x-init="init()">
    
    <div class="flex h-full">
        <!-- Sidebar -->
        <?php include TEMPLATES_PATH . '/components/sidebar.php'; ?>
        
        <!-- Main Content Area -->
        <div class="flex-1 flex flex-col min-h-screen overflow-hidden" :class="sidebarOpen ? 'lg:ml-60' : 'lg:ml-[72px]'">
            
            <!-- Top Header -->
            <?php include TEMPLATES_PATH . '/components/header.php'; ?>
            
            <!-- Page Content -->
            <main class="flex-1 overflow-y-auto p-4 lg:p-6 bg-gradient-to-br from-slate-100 via-slate-50 to-blue-50">
                <div class="page-content" :key="currentPage">
                    <!-- Dashboard -->
                    <div x-show="currentPage === 'dashboard'" x-cloak>
                        <?php include TEMPLATES_PATH . '/dashboard.php'; ?>
                    </div>
                    
                    <!-- CRM -->
                    <div x-show="currentPage === 'crm'" x-cloak>
                        <?php include TEMPLATES_PATH . '/crm_list.php'; ?>
                    </div>
                    
                    <!-- Drive Gallery -->
                    <div x-show="currentPage === 'drive'" x-cloak>
                        <?php include TEMPLATES_PATH . '/drive_gallery.php'; ?>
                    </div>
                    
                    <!-- Catálogo -->
                    <div x-show="currentPage === 'catalogo'" x-cloak>
                        <?php include TEMPLATES_PATH . '/catalogo.php'; ?>
                    </div>

                    <!-- Email CRM -->
                    <div x-show="currentPage === 'email'" x-cloak>
                        <?php include TEMPLATES_PATH . '/email_inbox.php'; ?>
                    </div>

                    <!-- Usuarios -->
                    <div x-show="currentPage === 'usuarios'" x-cloak>
                        <?php include TEMPLATES_PATH . '/usuarios.php'; ?>
                    </div>
                </div>
            </main>
            
            <!-- Footer -->
            <footer class="bg-white border-t border-slate-200 py-3 px-6">
                <div class="flex items-center justify-between text-sm text-slate-500">
                    <span>© 2026 Escuela de Posgrado UNAC - Sistema Integrado de Gestión</span>
                    <span class="flex items-center gap-2">
                        <span class="w-2 h-2 bg-green-500 rounded-full animate-pulse"></span>
                        Conectado
                    </span>
                </div>
            </footer>
        </div>
    </div>
    
    <!-- Toast Notifications Container -->
    <div x-data="{ notifications: [] }" 
         @notify.window="notifications.push({id: Date.now(), ...$event.detail}); setTimeout(() => notifications.shift(), 5000)"
         class="fixed bottom-4 right-4 z-50 flex flex-col gap-2">
        <template x-for="notification in notifications" :key="notification.id">
            <div x-show="true"
                 x-transition:enter="transition ease-out duration-300"
                 x-transition:enter-start="opacity-0 transform translate-x-8"
                 x-transition:enter-end="opacity-100 transform translate-x-0"
                 x-transition:leave="transition ease-in duration-200"
                 class="flex items-center gap-3 px-4 py-3 rounded-lg shadow-lg"
                 :class="{
                     'bg-green-500 text-white': notification.type === 'success',
                     'bg-red-500 text-white': notification.type === 'error',
                     'bg-blue-500 text-white': notification.type === 'info',
                     'bg-yellow-500 text-white': notification.type === 'warning'
                 }">
                <span x-text="notification.message"></span>
            </div>
        </template>
    </div>
    
    <!-- Scripts -->
    <script>
        // Main SIG App with SPA Navigation
        function sigApp() {
            return {
                sidebarOpen: true,
                mobileMenuOpen: false,
                currentPage: '<?= $currentPage ?>',
                pageTitle: 'Dashboard',
                pageIcon: 'home',
                
                newLeadsCount: 0,
                
                init() {
                    // Check URL hash for initial page
                    this.handleHashChange();
                    
                    // Listen for hash changes (browser back/forward)
                    window.addEventListener('hashchange', () => this.handleHashChange());
                    
                    // Escuchar actualizaciones de badges desde el sidebar
                    window.addEventListener('update-badges', (e) => {
                        this.newLeadsCount = e.detail.count;
                    });
                },
                
                handleHashChange() {
                    const hash = window.location.hash.replace('#', '') || 'dashboard';
                    const validPages = ['dashboard', 'crm', 'email', 'drive', 'catalogo', 'usuarios'];
                    
                    if (validPages.includes(hash)) {
                        this.navigateTo(hash, false);
                    }
                },
                
                navigateTo(page, updateHash = true) {
                    this.currentPage = page;
                    this.mobileMenuOpen = false;
                    
                    // Si entra al CRM, actualizar ultima visita y resetear badge
                    if (page === 'crm') {
                        localStorage.setItem('crm_last_visit', new Date().toISOString());
                        this.newLeadsCount = 0;
                    }
                    
                    // Update page title and icon
                    const pageConfig = {
                        dashboard: { title: 'Dashboard', icon: 'home' },
                        crm: { title: 'CRM - Gestión de Admisión', icon: 'users' },
                        email: { title: 'Email CRM', icon: 'mail' },
                        drive: { title: 'DAM - Galería Multimedia', icon: 'photograph' },
                        catalogo: { title: 'Catálogo de Programas', icon: 'book-open' },
                        usuarios: { title: 'Gestión de Usuarios', icon: 'settings' }
                    };
                    
                    const config = pageConfig[page] || pageConfig.dashboard;
                    this.pageTitle = config.title;
                    this.pageIcon = config.icon;
                    
                    // Update URL hash (for bookmarking and back button)
                    if (updateHash) {
                        window.location.hash = page;
                    }
                    
                    // Update document title
                    document.title = config.title + ' | SIG UNAC';
                    
                    // Scroll to top
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                    
                    // Dispatch event for components that need to reinitialize
                    window.dispatchEvent(new CustomEvent('page-changed', { detail: { page } }));
                }
            }
        }
    </script>
    <script src="<?= $baseUrl ?>/assets/js/app.js"></script>
</body>
</html>
