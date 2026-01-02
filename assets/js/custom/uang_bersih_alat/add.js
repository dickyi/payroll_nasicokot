/**
 * ============================================
 * FILE: assets/js/custom/uang_bersih_alat/add.js
 * JavaScript untuk halaman Tambah Uang Bersih Alat
 * VERSION: 2.0
 * ============================================
 * 
 * FEATURES:
 * - Format number input (Rupiah)
 * - Quick nominal selection
 * - Karyawan selection with duplicate check
 * - Preview before submit
 * - Select2 initialization
 * - Wait for jQuery pattern
 * ============================================
 */

// ============================================
// GLOBAL CONFIG (set from PHP)
// ============================================
var UBA_ADD_CONFIG = {
    baseUrl: '',
    nominalDefault: 40000
};

// ============================================
// SET CONFIG FROM PHP
// ============================================
function setUBAAddConfig(config) {
    UBA_ADD_CONFIG = Object.assign(UBA_ADD_CONFIG, config);
}

// ============================================
// FORMAT NUMBER (Indonesian style)
// ============================================
function formatNumber(num) {
    if (num === null || num === undefined) num = 0;
    return num.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ".");
}

// ============================================
// UNFORMAT NUMBER
// ============================================
function unformatNumber(str) {
    if (!str) return 0;
    return parseInt(str.toString().replace(/\./g, '')) || 0;
}

// ============================================
// UPDATE PREVIEW
// ============================================
function updatePreview() {
    var $ = jQuery;
    var karyawanVal = $('#inputKaryawan').val();
    var karyawanText = $('#inputKaryawan option:selected').text().replace(' (Sudah ada)', '');
    var jumlah = $('#inputJumlahDisplay').val();
    
    if (karyawanVal) {
        $('#alertPreview').removeClass('d-none');
        $('#previewMessage').html('<strong>' + escapeHtml(karyawanText) + '</strong> akan menerima <strong class="text-success">Rp ' + jumlah + '</strong>');
    } else {
        $('#alertPreview').addClass('d-none');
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
// SETUP JUMLAH INPUT HANDLER
// ============================================
function setupJumlahInput($) {
    $('#inputJumlahDisplay').on('input', function() {
        var value = unformatNumber($(this).val());
        $(this).val(formatNumber(value));
        $('#inputJumlah').val(value);
        updatePreview();
    });
    
    // Focus handler - select all text
    $('#inputJumlahDisplay').on('focus', function() {
        $(this).select();
    });
    
    console.log('✓ Jumlah input handler setup');
}

// ============================================
// SETUP QUICK NOMINAL HANDLER
// ============================================
function setupQuickNominal($) {
    $('.quick-nominal').click(function(e) {
        e.preventDefault();
        var value = $(this).data('value');
        $('#inputJumlahDisplay').val(formatNumber(value));
        $('#inputJumlah').val(value);
        updatePreview();
    });
    
    console.log('✓ Quick nominal handler setup');
}

// ============================================
// SETUP PILIH KARYAWAN FROM SIDEBAR
// ============================================
function setupPilihKaryawan($) {
    $('.btn-pilih-karyawan').click(function() {
        var id = $(this).data('id');
        $('#inputKaryawan').val(id).trigger('change');
        
        // Scroll to form if on mobile
        if ($(window).width() < 992) {
            $('html, body').animate({
                scrollTop: $('#inputKaryawan').offset().top - 100
            }, 300);
        }
    });
    
    console.log('✓ Pilih karyawan handler setup');
}

// ============================================
// SETUP KARYAWAN CHANGE HANDLER
// ============================================
function setupKaryawanChange($) {
    $('#inputKaryawan').change(function() {
        var karyawanId = $(this).val();
        var selectedOption = $(this).find('option:selected');
        var isExisting = selectedOption.data('existing');
        
        // Hide all alerts first
        $('#alertDuplicate, #alertPreview').addClass('d-none');
        $('#btnSubmit').prop('disabled', true);
        
        if (!karyawanId) {
            return;
        }
        
        // Check if already exists
        if (isExisting === 'true' || isExisting === true) {
            $('#alertDuplicate').removeClass('d-none');
            return;
        }
        
        // Show preview and enable submit
        updatePreview();
        $('#btnSubmit').prop('disabled', false);
    });
    
    console.log('✓ Karyawan change handler setup');
}

// ============================================
// SETUP FORM SUBMIT HANDLER
// ============================================
function setupFormSubmit($) {
    $('#formAddSingle').submit(function(e) {
        var karyawanVal = $('#inputKaryawan').val();
        
        if (!karyawanVal) {
            e.preventDefault();
            alert('Pilih karyawan terlebih dahulu!');
            $('#inputKaryawan').focus();
            return false;
        }
        
        // Disable button and show loading
        $('#btnSubmit')
            .prop('disabled', true)
            .html('<i class="fas fa-spinner fa-spin mr-2"></i> Menyimpan...');
    });
    
    console.log('✓ Form submit handler setup');
}

// ============================================
// SETUP AUTO DISMISS ALERTS
// ============================================
function setupAutoDismissAlerts($) {
    setTimeout(function() {
        $('.alert-dismissible').not('#alertDuplicate, #alertPreview').fadeOut('slow', function() {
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
    
    console.log('=== UBA ADD v2.0 INITIALIZED ===');
    
    // Initialize all components
    initSelect2($);
    setupJumlahInput($);
    setupQuickNominal($);
    setupPilihKaryawan($);
    setupKaryawanChange($);
    setupFormSubmit($);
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