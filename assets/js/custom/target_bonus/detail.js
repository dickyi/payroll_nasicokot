/**
 * ============================================
 * FILE: assets/js/custom/target_bonus/detail.js
 * JavaScript untuk halaman Detail Target Bonus
 * VERSION: 2.0
 * ============================================
 * 
 * FEATURES:
 * - Confirm toggle status with SweetAlert2 fallback
 * - Confirm delete with SweetAlert2 fallback
 * - Auto initialize on DOM ready
 * ============================================
 */

// ============================================
// GLOBAL CONFIG (set from PHP)
// ============================================
var TARGET_BONUS_DETAIL_CONFIG = {
    baseUrl: '',
    targetId: 0,
    targetName: '',
    isActive: false,
    toggleStatusUrl: '',
    deleteUrl: ''
};

// ============================================
// SET CONFIG FROM PHP
// ============================================
function setTargetBonusDetailConfig(config) {
    TARGET_BONUS_DETAIL_CONFIG = Object.assign(TARGET_BONUS_DETAIL_CONFIG, config);
}

// ============================================
// CONFIRM TOGGLE STATUS
// ============================================
function confirmToggleStatus(event) {
    event.preventDefault();
    
    var isActive = TARGET_BONUS_DETAIL_CONFIG.isActive;
    var action = isActive ? 'menonaktifkan' : 'mengaktifkan';
    var targetName = TARGET_BONUS_DETAIL_CONFIG.targetName;
    var url = TARGET_BONUS_DETAIL_CONFIG.toggleStatusUrl;
    
    if (typeof Swal !== 'undefined') {
        Swal.fire({
            title: 'Konfirmasi',
            html: 'Yakin ingin <strong>' + action + '</strong> target bonus:<br><strong>' + escapeHtml(targetName) + '</strong>?',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: isActive ? '#6c757d' : '#28a745',
            cancelButtonColor: '#858796',
            confirmButtonText: '<i class="fas fa-check"></i> Ya, ' + (isActive ? 'Nonaktifkan' : 'Aktifkan'),
            cancelButtonText: 'Batal'
        }).then(function(result) {
            if (result.isConfirmed) {
                window.location.href = url;
            }
        });
    } else {
        if (confirm('Yakin ingin ' + action + ' target ini?')) {
            window.location.href = url;
        }
    }
}

// ============================================
// CONFIRM DELETE
// ============================================
function confirmDelete(event) {
    event.preventDefault();
    
    var targetName = TARGET_BONUS_DETAIL_CONFIG.targetName;
    var url = TARGET_BONUS_DETAIL_CONFIG.deleteUrl;
    
    if (typeof Swal !== 'undefined') {
        Swal.fire({
            title: 'Hapus Target Bonus?',
            html: 'Yakin ingin menghapus target bonus:<br><strong>' + escapeHtml(targetName) + '</strong>?<br><br><span class="text-danger">Data yang dihapus tidak dapat dikembalikan!</span>',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#e74a3b',
            cancelButtonColor: '#858796',
            confirmButtonText: '<i class="fas fa-trash"></i> Ya, Hapus',
            cancelButtonText: 'Batal'
        }).then(function(result) {
            if (result.isConfirmed) {
                window.location.href = url;
            }
        });
    } else {
        if (confirm('Yakin ingin menghapus target bonus ini?\nData yang dihapus tidak dapat dikembalikan!')) {
            window.location.href = url;
        }
    }
}

// ============================================
// ESCAPE HTML
// ============================================
function escapeHtml(text) {
    if (!text) return '';
    var map = {
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;'
    };
    return text.replace(/[&<>"']/g, function(m) { return map[m]; });
}

// ============================================
// SETUP EVENT LISTENERS
// ============================================
function setupEventListeners() {
    // Toggle status button
    var toggleBtn = document.getElementById('btnToggleStatus');
    if (toggleBtn) {
        toggleBtn.addEventListener('click', confirmToggleStatus);
    }
    
    // Delete button
    var deleteBtn = document.getElementById('btnDelete');
    if (deleteBtn) {
        deleteBtn.addEventListener('click', confirmDelete);
    }
    
    console.log('✓ Event listeners setup');
}

// ============================================
// INITIALIZE PAGE
// ============================================
function initPage() {
    console.log('=== Target Bonus Detail v2.0 INITIALIZED ===');
    
    // Setup event listeners
    setupEventListeners();
    
    console.log('✓ All handlers initialized');
}

// ============================================
// DOM READY
// ============================================
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initPage);
} else {
    initPage();
}