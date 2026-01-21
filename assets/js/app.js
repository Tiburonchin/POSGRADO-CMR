/**
 * SIG Posgrado UNAC - Main JavaScript
 * 
 * Funciones globales y utilidades
 */

// Keyboard shortcuts
document.addEventListener('keydown', function(e) {
    // Cmd/Ctrl + K for search
    if ((e.metaKey || e.ctrlKey) && e.key === 'k') {
        e.preventDefault();
        const searchInput = document.querySelector('input[type="text"][placeholder*="Buscar"]');
        if (searchInput) {
            searchInput.focus();
        }
    }
});

// Toast notification helper
function showNotification(type, message) {
    window.dispatchEvent(new CustomEvent('notify', {
        detail: { type, message }
    }));
}

// Format phone number for WhatsApp
function formatWhatsAppNumber(phone) {
    // Remove all non-digits
    phone = phone.replace(/\D/g, '');
    
    // Remove country code if present
    if (phone.startsWith('51') && phone.length > 9) {
        phone = phone.substring(2);
    }
    
    return phone;
}

// Generate WhatsApp link
function generateWhatsAppLink(phone, message = '') {
    const formattedPhone = formatWhatsAppNumber(phone);
    const baseUrl = 'https://wa.me/51' + formattedPhone;
    
    if (message) {
        return baseUrl + '?text=' + encodeURIComponent(message);
    }
    
    return baseUrl;
}

// Copy to clipboard
async function copyToClipboard(text) {
    try {
        await navigator.clipboard.writeText(text);
        showNotification('success', 'Copiado al portapapeles');
        return true;
    } catch (err) {
        showNotification('error', 'Error al copiar');
        return false;
    }
}

// Format date
function formatDate(dateString) {
    if (!dateString) return 'Sin fecha';
    
    const date = new Date(dateString);
    const now = new Date();
    const diffMs = now - date;
    const diffMins = Math.floor(diffMs / 60000);
    const diffHours = Math.floor(diffMs / 3600000);
    const diffDays = Math.floor(diffMs / 86400000);
    
    if (diffMins < 1) return 'Ahora';
    if (diffMins < 60) return `Hace ${diffMins} min`;
    if (diffHours < 24) return `Hace ${diffHours} horas`;
    if (diffDays === 1) return 'Ayer';
    if (diffDays < 7) return `Hace ${diffDays} días`;
    
    return date.toLocaleDateString('es-PE', {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric'
    });
}

// Debounce function
function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

// Semaphore color class
function getSemaforoClass(semaforo) {
    const classes = {
        red: 'semaforo-red',
        yellow: 'semaforo-yellow',
        green: 'semaforo-green',
        blue: 'semaforo-blue'
    };
    return classes[semaforo] || 'semaforo-yellow';
}

// Auto-refresh data periodically
let refreshInterval;
function startAutoRefresh(callback, intervalMs = 300000) { // 5 minutes
    if (refreshInterval) {
        clearInterval(refreshInterval);
    }
    refreshInterval = setInterval(callback, intervalMs);
}

function stopAutoRefresh() {
    if (refreshInterval) {
        clearInterval(refreshInterval);
        refreshInterval = null;
    }
}

// Initialize on DOM ready
document.addEventListener('DOMContentLoaded', function() {
    console.log('SIG Posgrado UNAC - Sistema iniciado');
    
    // Add smooth scrolling
    document.documentElement.style.scrollBehavior = 'smooth';
    
    // Handle external links
    document.querySelectorAll('a[href^="http"]').forEach(link => {
        if (!link.hasAttribute('target')) {
            link.setAttribute('target', '_blank');
            link.setAttribute('rel', 'noopener noreferrer');
        }
    });
});

// Export functions for global use
window.SIG = {
    showNotification,
    formatWhatsAppNumber,
    generateWhatsAppLink,
    copyToClipboard,
    formatDate,
    debounce,
    getSemaforoClass,
    startAutoRefresh,
    stopAutoRefresh
};
