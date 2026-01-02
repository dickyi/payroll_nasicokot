/**
 * ============================================
 * FILE: assets/js/custom/uang_bersih_alat/generate.js
 * JavaScript untuk halaman Generate Uang Bersih Alat
 * VERSION: 2.0
 * ============================================
 * 
 * FEATURES:
 * - Quick nominal buttons
 * - Check all/uncheck all lapak
 * - Accordion expand/collapse all
 * - Generate confirmation with SweetAlert2
 * - Copy periode confirmation
 * - Wait for jQuery pattern
 * ============================================
 */

// ============================================
// GLOBAL CONFIG (set from PHP)
// ============================================
var UBA_GENERATE_CONFIG = {
    baseUrl: '',
    bulan: '',
    tahun: '',
    totalNew: 0,
    nominalDefault: 40000
};

// ============================================
// SET CONFIG FROM PHP
// ============================================
function setUBAGenerateConfig(config) {
    UBA_GENERATE_CONFIG = Object.assign(UBA_GENERATE_CONFIG, config);
}

// ============================================
// SETUP QUICK NOMINAL BUTTONS
// ============================================
function setupQuickNominal($) {
    $('.btn-nominal').on('click', function() {
        var nominal = $(this).data('nominal');
        $('#jumlah').val(nominal);
        
        // Update button states
        $('.btn-nominal').removeClass('active btn-primary').addClass('btn-outline-secondary');
        $(this).removeClass('btn-outline-secondary').addClass('active btn-primary');
    });
    
    // Highlight current nominal on load
    highlightCurrentNominal($);
    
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
// SETUP CHECK ALL LAPAK
// ============================================
function setupCheckAllLapak($) {
    // Check all handler
    $('#checkAllLapak').on('change', function() {
        $('.lapak-checkbox').prop('checked', $(this).is(':checked'));
    });
    
    // Update check all state when individual changes
    $('.lapak-checkbox').on('change', function() {
        var total = $('.lapak-checkbox').length;
        var checked = $('.lapak-checkbox:checked').length;
        $('#checkAllLapak').prop('checked', total === checked);
        $('#checkAllLapak').prop('indeterminate', checked > 0 && checked < total);
    });
    
    console.log('✓ Check all lapak setup');
}

// ============================================
// SETUP EXPAND/COLLAPSE ALL
// ============================================
function setupExpandCollapseAll($) {
    $('#btnExpandAll').on('click', function() {
        $('#accordionLapak .collapse').collapse('show');
    });
    
    $('#btnCollapseAll').on('click', function() {
        $('#accordionLapak .collapse').collapse('hide');
    });
    
    console.log('✓ Expand/collapse all setup');
}

// ============================================
// SHOW VALIDATION WARNING
// ============================================
function showValidationWarning(title, text) {
    if (typeof Swal !== 'undefined') {
        Swal.fire({
            icon: 'warning',
            title: title,
            text: text,
            confirmButtonColor: '#3085d6'
        });
    } else {
        alert(title + '\n\n' + text);
    }
}

// ============================================
// SHOW LOADING
// ============================================
function showLoading(title, html) {
    if (typeof Swal !== 'undefined') {
        Swal.fire({
            title: title,
            html: html,
            allowOutsideClick: false,
            didOpen: function() {
                Swal.showLoading();
            }
        });
    }
}

// ============================================
// SETUP GENERATE FORM
// ============================================
function setupGenerateForm($) {
    $('#formGenerate').on('submit', function(e) {
        var checkedLapak = $('.lapak-checkbox:checked').length;
        var jumlah = parseInt($('#jumlah').val()) || 0;
        
        // Validation
        if (checkedLapak === 0) {
            e.preventDefault();
            showValidationWarning('Tidak Ada Lapak Dipilih', 'Pilih minimal satu lapak untuk generate!');
            return false;
        }
        
        if (jumlah <= 0) {
            e.preventDefault();
            showValidationWarning('Nominal Tidak Valid', 'Nominal harus lebih dari 0!');
            return false;
        }
        
        // Show confirmation
        e.preventDefault();
        var form = this;
        
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                title: 'Konfirmasi Generate',
                html: 'Generate uang bersih alat untuk <strong>' + checkedLapak + '</strong> lapak?<br>' +
                      'Nominal: <strong>Rp ' + jumlah.toLocaleString('id-ID') + '</strong> per karyawan',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#28a745',
                cancelButtonColor: '#6c757d',
                confirmButtonText: '<i class="fas fa-magic mr-1"></i> Ya, Generate!',
                cancelButtonText: 'Batal'
            }).then(function(result) {
                if (result.isConfirmed) {
                    showLoading('Memproses...', 'Sedang generate data uang bersih alat');
                    form.submit();
                }
            });
        } else {
            if (confirm('Generate uang bersih alat untuk ' + checkedLapak + ' lapak?\nNominal: Rp ' + jumlah.toLocaleString('id-ID') + ' per karyawan')) {
                form.submit();
            }
        }
    });
    
    console.log('✓ Generate form setup');
}

// ============================================
// SETUP COPY FORM
// ============================================
function setupCopyForm($) {
    $('#formCopy').on('submit', function(e) {
        e.preventDefault();
        var form = this;
        
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                title: 'Konfirmasi Copy',
                text: 'Copy data dari periode yang dipilih?',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#ffc107',
                cancelButtonColor: '#6c757d',
                confirmButtonText: '<i class="fas fa-copy mr-1"></i> Ya, Copy!',
                cancelButtonText: 'Batal'
            }).then(function(result) {
                if (result.isConfirmed) {
                    showLoading('Memproses...', 'Sedang copy data');
                    form.submit();
                }
            });
        } else {
            if (confirm('Copy data dari periode yang dipilih?')) {
                form.submit();
            }
        }
    });
    
    console.log('✓ Copy form setup');
}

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
    
    console.log('=== UBA GENERATE v2.0 INITIALIZED ===');
    
    // Setup all handlers
    setupQuickNominal($);
    setupCheckAllLapak($);
    setupExpandCollapseAll($);
    setupGenerateForm($);
    setupCopyForm($);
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