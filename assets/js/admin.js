/**
 * Admin Panel JavaScript
 */

function toggleSidebar() {
    const sidebar = document.getElementById('adminSidebar');
    if (sidebar) {
        sidebar.classList.toggle('active');
    }
}

function clearCache() {
    if (!confirm('Are you sure you want to clear the cache?')) {
        return;
    }
    
    showLoading();
    
    fetch('/admin/api/clear-cache.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        }
    })
    .then(response => response.json())
    .then(data => {
        hideLoading();
        if (data.success) {
            showToast('Cache cleared successfully', 'success');
        } else {
            showToast('Failed to clear cache', 'error');
        }
    })
    .catch(error => {
        hideLoading();
        showToast('Error clearing cache', 'error');
        console.error('Error:', error);
    });
}

function showLoading() {
    const loader = document.createElement('div');
    loader.className = 'loading-overlay';
    loader.id = 'loadingOverlay';
    loader.innerHTML = '<div class="spinner"></div>';
    document.body.appendChild(loader);
}

function hideLoading() {
    const loader = document.getElementById('loadingOverlay');
    if (loader) {
        loader.remove();
    }
}

function showToast(message, type = 'info') {
    const toast = document.createElement('div');
    toast.className = `toast toast-${type}`;
    toast.textContent = message;
    
    document.body.appendChild(toast);
    
    setTimeout(() => {
        toast.classList.add('show');
    }, 100);
    
    setTimeout(() => {
        toast.classList.remove('show');
        setTimeout(() => toast.remove(), 300);
    }, 3000);
}

if (typeof Plyr !== 'undefined') {
    window.showLoading = showLoading;
    window.hideLoading = hideLoading;
    window.showToast = showToast;
}
