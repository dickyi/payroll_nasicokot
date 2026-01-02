/**
 * ============================================
 * FILE: assets/js/custom/target_bonus/index.js
 * JavaScript untuk halaman Index Target Bonus
 * VERSION: 2.0
 * ============================================
 * 
 * FEATURES:
 * - Delete confirmation modal
 * - Toggle status confirmation modal
 * - Bonus calculator with AJAX
 * - Format number input
 * - DataTable initialization
 * - No jQuery dependency for core functions
 * ============================================
 */

// ============================================
// GLOBAL CONFIG (set from PHP)
// ============================================
var TARGET_BONUS_CONFIG = {
    baseUrl: '',
    deleteUrl: '',
    toggleStatusUrl: '',
    calculateBonusUrl: '',
    csrfName: '',
    csrfHash: ''
};

// ============================================
// SET CONFIG FROM PHP
// ============================================
function setTargetBonusConfig(config) {
    TARGET_BONUS_CONFIG = Object.assign(TARGET_BONUS_CONFIG, config);
}

// ============================================
// CONFIRM DELETE
// ============================================
function confirmDelete(id, namaTarget, bonus) {
    console.log('Delete clicked:', id, namaTarget, bonus);
    
    // Set modal content
    document.getElementById('delete_nama_target').textContent = namaTarget;
    document.getElementById('delete_bonus').textContent = bonus;
    document.getElementById('confirmDeleteBtn').href = TARGET_BONUS_CONFIG.deleteUrl + id;
    
    // Show modal
    showModal('deleteModal');
}

// Make available globally
window.confirmDelete = confirmDelete;

// ============================================
// CONFIRM TOGGLE STATUS
// ============================================
function confirmToggleStatus(id, namaTarget, currentStatus) {
    console.log('Toggle status:', id, namaTarget, currentStatus);
    
    var isActive = currentStatus == 1;
    var action = isActive ? 'menonaktifkan' : 'mengaktifkan';
    var headerClass = isActive ? 'bg-secondary text-white' : 'bg-success text-white';
    var iconClass = isActive ? 'text-secondary' : 'text-success';
    var alertClass = isActive ? 'alert-secondary' : 'alert-success';
    var btnClass = isActive ? 'btn-secondary' : 'btn-success';
    var btnText = isActive ? 'Ya, Nonaktifkan' : 'Ya, Aktifkan';
    
    // Set modal content
    document.getElementById('toggleStatusHeader').className = 'modal-header ' + headerClass;
    document.getElementById('toggleStatusTitle').innerHTML = '<i class="fas fa-toggle-' + (isActive ? 'off' : 'on') + '"></i> Konfirmasi ' + (isActive ? 'Nonaktifkan' : 'Aktifkan');
    document.getElementById('toggleStatusIcon').className = 'fas fa-question-circle fa-4x ' + iconClass;
    document.getElementById('toggleStatusMessage').innerHTML = 'Anda akan <strong>' + action + '</strong> target bonus ini:';
    document.getElementById('toggleStatusAlert').className = 'alert ' + alertClass;
    document.getElementById('toggle_nama_target').textContent = namaTarget;
    document.getElementById('confirmToggleBtn').className = 'btn ' + btnClass;
    document.getElementById('toggleBtnText').textContent = btnText;
    document.getElementById('confirmToggleBtn').href = TARGET_BONUS_CONFIG.toggleStatusUrl + id;
    
    // Show modal
    showModal('toggleStatusModal');
}

// Make available globally
window.confirmToggleStatus = confirmToggleStatus;

// ============================================
// SHOW MODAL
// ============================================
function showModal(modalId) {
    var modal = document.getElementById(modalId);
    
    if (typeof jQuery !== 'undefined' && jQuery.fn.modal) {
        jQuery('#' + modalId).modal('show');
    } else {
        // Fallback tanpa jQuery
        modal.style.display = 'block';
        modal.classList.add('show');
        document.body.classList.add('modal-open');
        
        // Add backdrop
        var backdrop = document.createElement('div');
        backdrop.className = 'modal-backdrop fade show';
        backdrop.id = modalId + '-backdrop';
        document.body.appendChild(backdrop);
    }
}

// ============================================
// CLOSE MODAL
// ============================================
function closeModal(modalId) {
    var modal = document.getElementById(modalId);
    
    if (typeof jQuery !== 'undefined' && jQuery.fn.modal) {
        jQuery('#' + modalId).modal('hide');
    } else {
        // Fallback tanpa jQuery
        modal.style.display = 'none';
        modal.classList.remove('show');
        document.body.classList.remove('modal-open');
        
        // Remove backdrop
        var backdrop = document.getElementById(modalId + '-backdrop');
        if (backdrop) {
            backdrop.remove();
        }
    }
}

// Make available globally
window.closeModal = closeModal;

// ============================================
// FORMAT OMSET INPUT
// ============================================
function formatOmsetInput(input) {
    var value = input.value.replace(/\D/g, '');
    input.value = value.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
}

// Make available globally
window.formatOmsetInput = formatOmsetInput;

// ============================================
// HANDLE ENTER KEY
// ============================================
function handleEnterKey(event) {
    if (event.which === 13 || event.keyCode === 13) {
        hitungBonus();
        return false;
    }
    return true;
}

// Make available globally
window.handleEnterKey = handleEnterKey;

// ============================================
// FORMAT NUMBER (Indonesian)
// ============================================
function formatNumber(num) {
    return new Intl.NumberFormat('id-ID').format(num);
}

// ============================================
// HITUNG BONUS
// ============================================
function hitungBonus() {
    var inputOmset = document.getElementById('input_omset');
    var omset = inputOmset.value.replace(/\./g, '');
    
    if (!omset || omset == 0) {
        showAlert('warning', 'Silakan masukkan nilai omset!');
        inputOmset.focus();
        return;
    }
    
    // Show loading
    document.getElementById('hasil_bonus').style.display = 'block';
    document.getElementById('bonus_content').innerHTML = '<div class="text-center"><i class="fas fa-spinner fa-spin fa-2x"></i><p class="mt-2">Menghitung...</p></div>';
    
    // AJAX request
    var xhr = new XMLHttpRequest();
    xhr.open('POST', TARGET_BONUS_CONFIG.calculateBonusUrl, true);
    xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
    xhr.onreadystatechange = function() {
        if (xhr.readyState === 4) {
            if (xhr.status === 200) {
                try {
                    var response = JSON.parse(xhr.responseText);
                    if (response.success) {
                        var data = response.data;
                        var html = '';
                        
                        if (data.found) {
                            html = '<div class="text-success">' +
                                '<p class="mb-2"><strong>Level:</strong> <span class="text-primary">' + escapeHtml(data.nama_target) + '</span></p>' +
                                '<p class="mb-2"><strong>Range Omset Bulanan:</strong> Rp ' + formatNumber(data.omset_min) + ' - ' + (data.omset_max ? 'Rp ' + formatNumber(data.omset_max) : 'Tidak terbatas') + '</p>' +
                                '<p class="mb-2"><strong>Target Harian:</strong> ' + data.target_harian + ' pcs</p>' +
                                '<hr>' +
                                '<h4 class="text-success mb-0"><i class="fas fa-gift mr-2"></i>Bonus Bulanan: Rp ' + formatNumber(data.bonus) + '</h4>' +
                                '<small class="text-muted">Bonus akan diterima di akhir bulan jika mencapai target</small>' +
                                '</div>';
                        } else {
                            html = '<p class="text-warning mb-0"><i class="fas fa-exclamation-triangle mr-2"></i>Omset belum memenuhi target minimum bulanan. Tidak ada bonus.</p>';
                        }
                        
                        document.getElementById('bonus_content').innerHTML = html;
                    } else {
                        document.getElementById('bonus_content').innerHTML = '<p class="text-danger">Gagal menghitung bonus.</p>';
                    }
                } catch (e) {
                    document.getElementById('bonus_content').innerHTML = '<p class="text-danger">Error parsing response.</p>';
                }
            } else {
                document.getElementById('bonus_content').innerHTML = '<p class="text-danger">Terjadi kesalahan. Silakan coba lagi.</p>';
            }
        }
    };
    xhr.send('omset=' + omset + '&' + TARGET_BONUS_CONFIG.csrfName + '=' + TARGET_BONUS_CONFIG.csrfHash);
}

// Make available globally
window.hitungBonus = hitungBonus;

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
// SHOW ALERT (SweetAlert fallback)
// ============================================
function showAlert(type, message) {
    if (typeof Swal !== 'undefined') {
        Swal.fire({
            icon: type,
            title: type === 'warning' ? 'Perhatian!' : (type === 'error' ? 'Error!' : 'Info'),
            text: message,
            confirmButtonColor: '#3085d6'
        });
    } else if (typeof toastr !== 'undefined') {
        toastr[type](message);
    } else {
        alert(message);
    }
}

// ============================================
// AUTO DISMISS ALERTS
// ============================================
function setupAutoDismissAlerts() {
    setTimeout(function() {
        var alerts = document.querySelectorAll('.alert-dismissible');
        for (var i = 0; i < alerts.length; i++) {
            alerts[i].style.transition = 'opacity 0.5s';
            alerts[i].style.opacity = '0';
            (function(el) {
                setTimeout(function() {
                    el.style.display = 'none';
                }, 500);
            })(alerts[i]);
        }
    }, 5000);
}

// ============================================
// INITIALIZE DATATABLE
// ============================================
function initDataTable() {
    if (typeof jQuery !== 'undefined' && jQuery.fn.DataTable) {
        jQuery('#dataTable').DataTable({
            "language": {
                "url": "//cdn.datatables.net/plug-ins/1.10.24/i18n/Indonesian.json"
            },
            "order": [[0, 'asc']],
            "responsive": true
        });
        console.log('✓ DataTable initialized');
    }
}

// ============================================
// INITIALIZE TOOLTIPS
// ============================================
function initTooltips() {
    if (typeof jQuery !== 'undefined' && jQuery.fn.tooltip) {
        jQuery('[title]').tooltip();
        console.log('✓ Tooltips initialized');
    }
}

// ============================================
// INITIALIZE PAGE
// ============================================
function initPage() {
    console.log('=== Target Bonus Index v2.0 INITIALIZED ===');
    
    // Setup auto dismiss alerts
    setupAutoDismissAlerts();
    
    console.log('✓ All handlers initialized');
}

// ============================================
// DOCUMENT READY
// ============================================
document.addEventListener('DOMContentLoaded', initPage);

// ============================================
// JQUERY-DEPENDENT FEATURES
// ============================================
(function waitForjQuery() {
    if (typeof jQuery === 'undefined') {
        setTimeout(waitForjQuery, 100);
        return;
    }
    
    jQuery(document).ready(function() {
        initDataTable();
        initTooltips();
    });
})();

console.log('✅ Target Bonus functions loaded!');