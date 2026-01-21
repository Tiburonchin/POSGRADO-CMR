<?php
/**
 * SIG Posgrado UNAC - Gestión de Usuarios
 * 
 * Panel integrado para ver y gestionar usuarios del sistema
 */

// La sesión ya se inicia en layout.php
$currentUserId = $_SESSION['user_id'] ?? 'default';
$currentUserRol = $_SESSION['rol'] ?? 'user';
$isAdmin = ($currentUserRol === 'admin');
?>

<div x-data="usersManager()" x-init="init()" class="space-y-6">
    
    <!-- Header -->
    <div class="bg-gradient-to-r from-violet-600 to-purple-500 rounded-2xl p-6 text-white">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-4">
                <div class="w-14 h-14 bg-white/20 rounded-xl flex items-center justify-center">
                    <svg class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                    </svg>
                </div>
                <div>
                    <h1 class="text-2xl font-bold">Gestión de Usuarios</h1>
                    <p class="text-purple-100" x-text="'Total: ' + users.length + ' usuarios'"></p>
                </div>
            </div>
            
            <div class="flex items-center gap-3">
                <!-- Botón Nuevo Usuario (solo admin) -->
                <template x-if="isAdmin">
                    <button @click="showCreateModal = true" 
                            class="flex items-center gap-2 bg-white text-purple-600 px-5 py-2.5 rounded-lg font-semibold hover:bg-purple-50 transition-all">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6" />
                        </svg>
                        Nuevo Usuario
                    </button>
                </template>
                
                <!-- Refrescar -->
                <button @click="loadUsers()" 
                        :disabled="loading"
                        class="p-2.5 bg-white/20 rounded-lg hover:bg-white/30 transition-all">
                    <svg class="w-5 h-5" :class="loading ? 'animate-spin' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                    </svg>
                </button>
            </div>
        </div>
        
        <!-- Stats -->
        <div class="grid grid-cols-3 gap-4 mt-6">
            <div class="bg-white/10 rounded-xl p-4 text-center">
                <p class="text-3xl font-bold" x-text="stats.total">0</p>
                <p class="text-purple-100 text-sm">Total Usuarios</p>
            </div>
            <div class="bg-white/10 rounded-xl p-4 text-center">
                <p class="text-3xl font-bold" x-text="stats.admins">0</p>
                <p class="text-purple-100 text-sm">Administradores</p>
            </div>
            <div class="bg-white/10 rounded-xl p-4 text-center">
                <p class="text-3xl font-bold" x-text="stats.activos">0</p>
                <p class="text-purple-100 text-sm">Activos</p>
            </div>
        </div>
    </div>
    
    <!-- Tabla de Usuarios -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-slate-50 text-left">
                    <tr>
                        <th class="px-6 py-4 text-xs font-medium text-slate-500 uppercase">Usuario</th>
                        <th class="px-6 py-4 text-xs font-medium text-slate-500 uppercase">Nombre</th>
                        <th class="px-6 py-4 text-xs font-medium text-slate-500 uppercase">Empresa</th>
                        <th class="px-6 py-4 text-xs font-medium text-slate-500 uppercase">Rol</th>
                        <th class="px-6 py-4 text-xs font-medium text-slate-500 uppercase">Estado</th>
                        <th class="px-6 py-4 text-xs font-medium text-slate-500 uppercase">Último acceso</th>
                        <th class="px-6 py-4 text-xs font-medium text-slate-500 uppercase" x-show="isAdmin">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <template x-for="user in users" :key="user.id">
                        <tr class="hover:bg-slate-50 transition-colors">
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-full flex items-center justify-center text-white font-bold"
                                         :class="user.rol === 'admin' ? 'bg-gradient-to-br from-violet-500 to-purple-600' : 'bg-gradient-to-br from-blue-400 to-cyan-500'">
                                        <span x-text="(user.nombre || user.username).charAt(0).toUpperCase()"></span>
                                    </div>
                                    <div>
                                        <p class="font-medium text-slate-800" x-text="user.username"></p>
                                        <p class="text-xs text-slate-400" x-text="'ID: ' + user.id"></p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <span class="text-slate-700" x-text="user.nombre || '-'"></span>
                            </td>
                            <td class="px-6 py-4">
                                <span class="text-slate-600" x-text="user.empresa || '-'"></span>
                            </td>
                            <td class="px-6 py-4">
                                <span class="px-3 py-1 rounded-full text-xs font-medium"
                                      :class="user.rol === 'admin' ? 'bg-purple-100 text-purple-700' : 'bg-blue-100 text-blue-700'"
                                      x-text="user.rol === 'admin' ? 'Admin' : 'Usuario'">
                                </span>
                            </td>
                            <td class="px-6 py-4">
                                <span class="flex items-center gap-2">
                                    <span class="w-2 h-2 rounded-full" :class="user.activo == 1 ? 'bg-green-500' : 'bg-red-500'"></span>
                                    <span class="text-sm" x-text="user.activo == 1 ? 'Activo' : 'Inactivo'"></span>
                                </span>
                            </td>
                            <td class="px-6 py-4">
                                <span class="text-sm text-slate-500" x-text="formatDate(user.last_login) || 'Nunca'"></span>
                            </td>
                            <td class="px-6 py-4" x-show="isAdmin">
                                <div class="flex items-center gap-2">
                                    <button @click="editUser(user)" 
                                            class="p-2 text-slate-400 hover:text-blue-600 hover:bg-blue-50 rounded-lg transition-colors"
                                            title="Editar">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                        </svg>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
            
            <!-- Empty State -->
            <div x-show="!loading && users.length === 0" class="p-12 text-center">
                <div class="w-16 h-16 bg-slate-100 rounded-full flex items-center justify-center mx-auto mb-4">
                    <svg class="w-8 h-8 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                    </svg>
                </div>
                <p class="text-slate-500">No hay usuarios registrados</p>
            </div>
            
            <!-- Loading State -->
            <div x-show="loading" class="p-12 text-center">
                <svg class="w-8 h-8 text-purple-500 animate-spin mx-auto" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
                <p class="text-slate-500 mt-2">Cargando usuarios...</p>
            </div>
        </div>
    </div>

    <!-- No Admin Message -->
    <div x-show="!isAdmin" class="bg-amber-50 border border-amber-200 rounded-xl p-4">
        <div class="flex items-center gap-3">
            <svg class="w-5 h-5 text-amber-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <p class="text-amber-800 text-sm">Solo los administradores pueden crear y editar usuarios.</p>
        </div>
    </div>
    
    <!-- Modal: Crear Usuario -->
    <div x-show="showCreateModal" 
         class="fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4"
         x-transition>
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-lg" @click.outside="showCreateModal = false">
            <div class="bg-gradient-to-r from-violet-500 to-purple-500 px-6 py-4 rounded-t-2xl">
                <h3 class="text-lg font-bold text-white">Nuevo Usuario</h3>
            </div>
            <form @submit.prevent="createUser()" class="p-6 space-y-4">
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Usuario *</label>
                        <input type="text" x-model="newUser.username" required
                               class="w-full px-3 py-2 border border-slate-200 rounded-lg focus:border-purple-500 outline-none"
                               placeholder="nombre_usuario">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Contraseña *</label>
                        <input type="password" x-model="newUser.password" required
                               class="w-full px-3 py-2 border border-slate-200 rounded-lg focus:border-purple-500 outline-none"
                               placeholder="••••••••">
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Nombre Completo *</label>
                    <input type="text" x-model="newUser.nombre" required
                           class="w-full px-3 py-2 border border-slate-200 rounded-lg focus:border-purple-500 outline-none"
                           placeholder="Juan Pérez">
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Empresa</label>
                        <input type="text" x-model="newUser.empresa"
                               class="w-full px-3 py-2 border border-slate-200 rounded-lg focus:border-purple-500 outline-none"
                               placeholder="Mi Empresa">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Rol</label>
                        <select x-model="newUser.rol" class="w-full px-3 py-2 border border-slate-200 rounded-lg focus:border-purple-500 outline-none">
                            <option value="user">Usuario</option>
                            <option value="admin">Administrador</option>
                        </select>
                    </div>
                </div>
                <div class="flex gap-3 pt-4">
                    <button type="button" @click="showCreateModal = false"
                            class="flex-1 px-4 py-2.5 border border-slate-200 rounded-lg hover:bg-slate-50 transition-colors">
                        Cancelar
                    </button>
                    <button type="submit" :disabled="saving"
                            class="flex-1 px-4 py-2.5 bg-purple-500 text-white rounded-lg hover:bg-purple-600 disabled:opacity-50 transition-colors">
                        <span x-text="saving ? 'Guardando...' : 'Crear Usuario'"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function usersManager() {
    return {
        users: [],
        loading: false,
        saving: false,
        showCreateModal: false,
        isAdmin: <?php echo json_encode($isAdmin); ?>,
        
        newUser: {
            username: '',
            password: '',
            nombre: '',
            empresa: 'Mi Empresa',
            rol: 'user'
        },
        
        stats: {
            total: 0,
            admins: 0,
            activos: 0
        },
        
        async init() {
            await this.loadUsers();
        },
        
        async loadUsers() {
            this.loading = true;
            try {
                const res = await fetch('api/auth.php?action=users');
                const data = await res.json();
                
                if (data.success) {
                    this.users = data.users;
                    this.updateStats();
                } else {
                    // Si no es admin, mostrar solo su propio usuario
                    if (!this.isAdmin) {
                        this.users = [{
                            id: <?php echo json_encode($_SESSION['user_id'] ?? 0); ?>,
                            username: <?php echo json_encode($_SESSION['username'] ?? 'demo'); ?>,
                            nombre: <?php echo json_encode($_SESSION['nombre'] ?? 'Usuario Demo'); ?>,
                            empresa: <?php echo json_encode($_SESSION['empresa'] ?? 'Mi Empresa'); ?>,
                            rol: <?php echo json_encode($_SESSION['rol'] ?? 'user'); ?>,
                            activo: 1
                        }];
                        this.updateStats();
                    }
                }
            } catch (err) {
                console.error('Error cargando usuarios:', err);
            }
            this.loading = false;
        },
        
        updateStats() {
            this.stats.total = this.users.length;
            this.stats.admins = this.users.filter(u => u.rol === 'admin').length;
            this.stats.activos = this.users.filter(u => u.activo == 1).length;
        },
        
        async createUser() {
            this.saving = true;
            try {
                const res = await fetch('api/auth.php?action=register', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(this.newUser)
                });
                const data = await res.json();
                
                if (data.success) {
                    this.showCreateModal = false;
                    window.dispatchEvent(new CustomEvent('notify', {
                        detail: { type: 'success', message: 'Usuario creado exitosamente' }
                    }));
                    this.resetNewUser();
                    await this.loadUsers();
                } else {
                    throw new Error(data.error);
                }
            } catch (err) {
                window.dispatchEvent(new CustomEvent('notify', {
                    detail: { type: 'error', message: err.message }
                }));
            }
            this.saving = false;
        },
        
        resetNewUser() {
            this.newUser = {
                username: '',
                password: '',
                nombre: '',
                empresa: 'Mi Empresa',
                rol: 'user'
            };
        },
        
        editUser(user) {
            // Por ahora solo mostrar info
            window.dispatchEvent(new CustomEvent('notify', {
                detail: { type: 'info', message: 'Función de edición próximamente' }
            }));
        },
        
        formatDate(dateStr) {
            if (!dateStr) return null;
            const date = new Date(dateStr);
            return date.toLocaleDateString('es-PE', { 
                day: '2-digit', 
                month: 'short', 
                year: 'numeric',
                hour: '2-digit',
                minute: '2-digit'
            });
        }
    }
}
</script>
