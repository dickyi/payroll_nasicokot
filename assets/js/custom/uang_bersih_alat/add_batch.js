/**
 * ============================================
 * FILE: assets/js/custom/uang_bersih_alat/add_batch.js
 * JavaScript untuk halaman Tambah Batch Uang Bersih Alat
 * VERSION: 2.0
 * ============================================
 * 
 * FEATURES:
 * - Batch checkbox selection
 * - Per-lapak checkbox with indeterminate state
 * - Summary calculation
 * - Format number input
 * - Wait for jQuery pattern
 * ============================================
 */

// ============================================
// GLOBAL CONFIG (set from PHP)
// ============================================
var UBA_BATCH_CONFIG = {
    baseUrl: '',
    selectedBulan: '',
    selectedTahun: '',
    nominalDefault: 40000
};

// ============================================
// SET CONFIG FROM PHP
// ============================================
function setUBABatchConfig(config) {
    UBA_BATCH_CONFIG = Object.assign(UBA_BATCH_CONFIG, config);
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
// UPDATE LAPAK CHECKBOX STATE
// ============================================
function updateLapakCheckbox(lapakId) {
    var $ = jQuery;
    var selectableInLapak = $('.chk-karyawan[data-lapak="' + lapakId + '"][data-selectable="true"]');
    var checkedInLapak = selectableInLapak.filter(':checked');
    var checkbox = $('#chkLapak' + lapakId);
    
    if (selectableInLapak.length === 0) {
        // No selectable items in this lapak
        checkbox.prop('checked', false).prop('indeterminate', false);
    } else if (checkedInLapak.length === selectableInLapak.length) {
        // All selectable items are checked
        checkbox.prop('checked', true).prop('indeterminate', false);
    } else if (checkedInLapak.length === 0) {
        // No items checked
        checkbox.prop('checked', false).prop('indeterminate', false);
    } else {
        // Some items checked (indeterminate state)
        checkbox.prop('checked', false).prop('indeterminate', true);
    }
}

// ============================================
// UPDATE SUMMARY
// ============================================
function updateSummary() {
    var $ = jQuery;
    var willAdd = $('.chk-karyawan:checked[data-selectable="true"]').length;
    var jumlah = unformatNumber($('#inputJumlahDisplay').val());
    var total = willAdd * jumlah;
    
    $('#countWillAdd').text(willAdd);
    $('#totalAmount').text(formatNumber(total));
    $('#btnCount').text(willAdd);
    $('#countSelected').text(willAdd + ' dipilih');
    
    // Enable/disable submit button
    $('#btnSubmit').prop('disabled', willAdd === 0);
}

// ============================================
// SETUP JUMLAH INPUT HANDLER
// ============================================
function setupJumlahInput($) {
    $('#inputJumlahDisplay').on('input', function() {
        var value = unformatNumber($(this).val());
        $(this).val(formatNumber(value));
        $('#inputJumlah').val(value);
        updateSummary();
    });
    
    // Focus handler
    $('#inputJumlahDisplay').on('focus', function() {
        $(this).select();
    });
    
    console.log('✓ Jumlah input handler setup');
}

// ============================================
// SETUP REFRESH BUTTON
// ============================================
function setupRefreshButton($) {
    $('#btnRefresh').click(function() {
        var bulan = $('#inputBulan').val();
        var tahun = $('#inputTahun').val();
        window.location.href = UBA_BATCH_CONFIG.baseUrl + 'uang_bersih_alat/add_batch?bulan=' + bulan + '&tahun=' + tahun;
    });
    
    console.log('✓ Refresh button setup');
}

// ============================================
// SETUP LAPAK CHECKBOX HANDLER
// ============================================
function setupLapakCheckbox($) {
    $('.chk-lapak').change(function() {
        var lapakId = $(this).data('lapak');
        var isChecked = $(this).is(':checked');
        
        // Only check/uncheck SELECTABLE items (not existing, not duplicate)
        $('.chk-karyawan[data-lapak="' + lapakId + '"][data-selectable="true"]').prop('checked', isChecked);
        updateSummary();
    });
    
    console.log('✓ Lapak checkbox handler setup');
}

// ============================================
// SETUP KARYAWAN CHECKBOX HANDLER
// ============================================
function setupKaryawanCheckbox($) {
    $('.chk-karyawan').change(function() {
        updateSummary();
        
        // Update lapak checkbox state
        var lapakId = $(this).data('lapak');
        updateLapakCheckbox(lapakId);
    });
    
    console.log('✓ Karyawan checkbox handler setup');
}

// ============================================
// SETUP CHECK ALL NEW BUTTON
// ============================================
function setupCheckAllNew($) {
    $('#btnCheckAllNew').click(function() {
        $('.chk-karyawan[data-selectable="true"]').prop('checked', true);
        
        // Update all lapak checkboxes
        $('.chk-lapak').each(function() {
            updateLapakCheckbox($(this).data('lapak'));
        });
        
        updateSummary();
    });
    
    console.log('✓ Check all new button setup');
}

// ============================================
// SETUP UNCHECK ALL BUTTON
// ============================================
function setupUncheckAll($) {
    $('#btnUncheckAll').click(function() {
        $('.chk-karyawan[data-selectable="true"]').prop('checked', false);
        $('.chk-lapak').prop('checked', false).prop('indeterminate', false);
        updateSummary();
    });
    
    console.log('✓ Uncheck all button setup');
}

// ============================================
// SETUP FORM SUBMIT HANDLER
// ============================================
function setupFormSubmit($) {
    $('#formBatch').submit(function(e) {
        var count = $('.chk-karyawan:checked[data-selectable="true"]').length;
        
        if (count === 0) {
            e.preventDefault();
            alert('Pilih minimal 1 karyawan baru!');
            return false;
        }
        
        // Show loading state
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
        $('.alert-dismissible').not('.alert-info').fadeOut('slow', function() {
            $(this).remove();
        });
    }, 5000);
    
    console.log('✓ Auto-dismiss alerts setup');
}

// ============================================
// INITIALIZE ALL LAPAK CHECKBOXES
// ============================================
function initLapakCheckboxes($) {
    $('.chk-lapak').each(function() {
        updateLapakCheckbox($(this).data('lapak'));
    });
    
    console.log('✓ Lapak checkboxes initialized');
}

// ============================================
// INITIALIZE PAGE
// ============================================
function initPage() {
    var $ = jQuery;
    
    console.log('=== UBA ADD BATCH v2.0 INITIALIZED ===');
    
    // Setup all handlers
    setupJumlahInput($);
    setupRefreshButton($);
    setupLapakCheckbox($);
    setupKaryawanCheckbox($);
    setupCheckAllNew($);
    setupUncheckAll($);
    setupFormSubmit($);
    setupAutoDismissAlerts($);
    
    // Initialize states
    initLapakCheckboxes($);
    updateSummary();
    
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