/**
 * ============================================
 * FILE: assets/js/custom/uang_bersih_alat/edit.js
 * JavaScript untuk halaman Edit Uang Bersih Alat
 * VERSION: 2.0
 * ============================================
 * 
 * FEATURES:
 * - Select2 initialization
 * - Quick nominal buttons
 * - Form validation with SweetAlert2
 * - Delete confirmation
 * - Wait for jQuery pattern
 * ============================================
 */

// ============================================
// GLOBAL CONFIG (set from PHP)
// ============================================
var UBA_EDIT_CONFIG = {
    baseUrl: '',
    ubaId: 0,
    deleteUrl: ''
};

// ============================================
// SET CONFIG FROM PHP
// ============================================
function setUBAEditConfig(config) {
    UBA_EDIT_CONFIG = Object.assign(UBA_EDIT_CONFIG, config);
}

// ============================================
// INITIALIZE SELECT2
// ============================================
function initSelect2($) {
    if ($.fn.select2) {
        $('.select2').select2({
            theme: 'bootstrap4',
            width: '100%'
        });
        console.log('✓ Select2 initialized');
    }
}

// ============================================
// SETUP QUICK NOMINAL BUTTONS
// ============================================
function setupQuickNominal($) {
    // Click handler for nominal buttons
    $('.btn-nominal').on('click', function() {
        var nominal = $(this).data('nominal');
        $('#jumlah').val(nominal);
        
        // Update button states
        $('.btn-nominal').removeClass('active btn-primary').addClass('btn-outline-secondary');
        $(this).removeClass('btn-outline-secondary').addClass('active btn-primary');
    });
    
    // Highlight current nominal button on page load
    highlightCurrentNominal($);
    
    // Update button states when input changes manually
    $('#jumlah').on('change keyup', function() {
        highlightCurrentNominal($);
    });
    
    console.log('✓ Quick nominal buttons setup');
}

// ============================================
// HIGHLIGHT CURRENT NOMINAL
// ============================================
function highlightCurrentNominal($) {
    var currentNominal = parseInt($('#jumlah').val()) || 0;
    
    $('.btn-nominal').removeClass('active btn-primary').addClass('btn-outline-secondary');
    
    $('.btn-nominal').each(function() {
        if ($(this).data('nominal') === currentNominal) {
            $(this).removeClass('btn-outline-secondary').addClass('active btn-primary');
        }
    });
}

// ============================================
// SETUP FORM VALIDATION
// ============================================
function setupFormValidation($) {
    $('#formEdit').on('submit', function(e) {
        var lapak = $('#lapak_id').val();
        var karyawan = $('#karyawan_id').val();
        var jumlah = $('#jumlah').val();
        
        // Check required fields
        if (!lapak || !karyawan || !jumlah) {
            e.preventDefault();
            showValidationError('Form Tidak Lengkap', 'Mohon lengkapi semua field yang wajib diisi!');
            return false;
        }
        
        // Check jumlah is positive
        if (parseInt(jumlah) <= 0) {
            e.preventDefault();
            showValidationError('Jumlah Tidak Valid', 'Jumlah harus lebih dari 0!');
            return false;
        }
        
        return true;
    });
    
    console.log('✓ Form validation setup');
}

// ============================================
// SHOW VALIDATION ERROR
// ============================================
function showValidationError(title, text) {
    // Try SweetAlert2 first
    if (typeof Swal !== 'undefined') {
        Swal.fire({
            icon: 'error',
            title: title,
            text: text,
            confirmButtonColor: '#3085d6'
        });
    } else {
        // Fallback to alert
        alert(title + '\n\n' + text);
    }
}

// ============================================
// CONFIRM DELETE
// ============================================
function confirmDelete(id) {
    // Try SweetAlert2 first
    if (typeof Swal !== 'undefined') {
        Swal.fire({
            title: 'Hapus Data?',
            text: 'Data yang dihapus tidak dapat dikembalikan!',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Ya, Hapus!',
            cancelButtonText: 'Batal'
        }).then(function(result) {
            if (result.isConfirmed) {
                document.getElementById('deleteForm').submit();
            }
        });
    } else {
        // Fallback to confirm
        if (confirm('Hapus Data?\n\nData yang dihapus tidak dapat dikembalikan!')) {
            document.getElementById('deleteForm').submit();
        }
    }
}

// Make confirmDelete available globally
window.confirmDelete = confirmDelete;

// ============================================
// SETUP AUTO DISMISS ALERTS
// ============================================
function setupAutoDismissAlerts($) {
    setTimeout(function() {
        $('.alert-dismissible').fadeOut('slow', function() {
            $(this).remove();
        });
    }, 5000);
    
    console.log('✓ Auto-dismiss alerts setup');
}

// ============================================
// INITIALIZE PAGE
// ============================================
function initPage() {
    var $ = jQuery;
    
    console.log('=== UBA EDIT v2.0 INITIALIZED ===');
    
    // Initialize all components
    initSelect2($);
    setupQuickNominal($);
    setupFormValidation($);
    setupAutoDismissAlerts($);
    
    console.log('✓ All handlers initialized');
}

// ============================================
// WAIT FOR JQUERY PATTERN
// ============================================
(function waitForjQuery() {
    if (typeof jQuery === 'undefined') {
        setTimeout(waitForjQuery, 100);
        return;
    }
    
    jQuery(document).ready(initPage);
})();