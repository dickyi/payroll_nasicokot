/**
 * ============================================
 * FILE: assets/js/custom/lapak/omset_edit.js
 * JavaScript untuk halaman Edit Omset Harian
 * VERSION: 2.0
 * ============================================
 * 
 * FEATURES:
 * - Select2 for karyawan dropdown
 * - Currency formatting for omset and modal
 * - Laba kotor calculation (omset - modal)
 * - Comparison table with diff badges
 * - Form validation before submit
 * - Keyboard shortcuts (Ctrl+S to save)
 * - Delete confirmation with SweetAlert2
 * - Tooltip initialization
 * - Auto-dismiss alerts
 * - Wait for jQuery pattern
 * ============================================
 */

// ============================================
// GLOBAL CONFIG (set from PHP)
// ============================================
var OMSET_EDIT_CONFIG = {
    baseUrl: '',
    csrfName: '',
    csrfHash: '',
    omsetId: 0,
    originalValues: {
        omset: 0,
        porsi: 0,
        modal: 0,
        laba: 0
    }
};

// ============================================
// SET CONFIG FROM PHP
// ============================================
function setOmsetEditConfig(config) {
    OMSET_EDIT_CONFIG = Object.assign(OMSET_EDIT_CONFIG, config);
}

// ============================================
// FORMAT RUPIAH
// ============================================
function formatRupiah(angka) {
    return 'Rp ' + Math.round(angka).toLocaleString('id-ID');
}

// ============================================
// UPDATE CALCULATIONS
// ============================================
function updateCalculations() {
    var omsetInput = document.getElementById('omset_harian');
    var modalInput = document.getElementById('modal_harian');
    var porsiInput = document.getElementById('jumlah_porsi');
    var labaPreview = document.getElementById('labaKotorPreview');
    
    if (!omsetInput || !modalInput || !porsiInput || !labaPreview) return;
    
    var omset = parseInt(omsetInput.value.replace(/[^0-9]/g, '')) || 0;
    var modal = parseInt(modalInput.value.replace(/[^0-9]/g, '')) || 0;
    var porsi = parseInt(porsiInput.value) || 0;
    var laba = omset - modal;
    
    // Update laba preview
    labaPreview.textContent = formatRupiah(laba);
    
    if (laba > 0) {
        labaPreview.className = 'mb-0 text-success';
    } else if (laba < 0) {
        labaPreview.className = 'mb-0 text-danger';
    } else {
        labaPreview.className = 'mb-0 text-muted';
    }

    // Update comparison table
    updateComparison(omset, porsi, modal, laba);
}

// ============================================
// UPDATE COMPARISON TABLE
// ============================================
function updateComparison(omset, porsi, modal, laba) {
    var newOmsetEl = document.getElementById('newOmset');
    var newPorsiEl = document.getElementById('newPorsi');
    var newModalEl = document.getElementById('newModal');
    var newLabaEl = document.getElementById('newLaba');
    
    if (newOmsetEl) newOmsetEl.textContent = formatRupiah(omset);
    if (newPorsiEl) newPorsiEl.textContent = porsi.toLocaleString('id-ID');
    if (newModalEl) newModalEl.textContent = formatRupiah(modal);
    if (newLabaEl) newLabaEl.textContent = formatRupiah(laba);

    // Calculate and show differences
    updateDiff('diffOmset', omset - OMSET_EDIT_CONFIG.originalValues.omset, true);
    updateDiff('diffPorsi', porsi - OMSET_EDIT_CONFIG.originalValues.porsi, false);
    updateDiff('diffModal', modal - OMSET_EDIT_CONFIG.originalValues.modal, true);
    updateDiff('diffLaba', laba - OMSET_EDIT_CONFIG.originalValues.laba, true);
}

// ============================================
// UPDATE DIFF BADGE
// ============================================
function updateDiff(elementId, diff, isCurrency) {
    var el = document.getElementById(elementId);
    if (!el) return;
    
    var text = '';
    var badgeClass = '';

    if (diff > 0) {
        text = '+' + (isCurrency ? 'Rp ' : '') + Math.abs(diff).toLocaleString('id-ID');
        badgeClass = 'badge badge-change-up';
    } else if (diff < 0) {
        text = '-' + (isCurrency ? 'Rp ' : '') + Math.abs(diff).toLocaleString('id-ID');
        badgeClass = 'badge badge-change-down';
    } else {
        text = '0';
        badgeClass = 'badge badge-change-same';
    }

    el.innerHTML = '<span class="' + badgeClass + '">' + text + '</span>';
}

// ============================================
// HAPUS OMSET
// ============================================
function hapusOmset(id, tanggal, lapak) {
    if (typeof Swal === 'undefined') {
        if (confirm('Hapus data omset tanggal ' + tanggal + ' lapak ' + lapak + '?')) {
            window.location.href = OMSET_EDIT_CONFIG.baseUrl + 'lapak/omset_delete/' + id;
        }
        return;
    }
    
    Swal.fire({
        title: 'Hapus Data Omset',
        html: '\
            <div class="text-center mb-3">\
                <i class="fas fa-trash-alt fa-4x text-danger mb-3"></i>\
            </div>\
            <p>Anda akan menghapus data omset:</p>\
            <table class="table table-sm table-borderless mx-auto" style="max-width: 300px;">\
                <tr>\
                    <td class="text-right"><strong>Tanggal:</strong></td>\
                    <td class="text-left text-danger">' + tanggal + '</td>\
                </tr>\
                <tr>\
                    <td class="text-right"><strong>Lapak:</strong></td>\
                    <td class="text-left">' + lapak + '</td>\
                </tr>\
            </table>\
            <div class="alert alert-danger text-left mt-3">\
                <small>\
                    <i class="fas fa-exclamation-triangle mr-1"></i>\
                    <strong>Peringatan:</strong> Data yang dihapus tidak dapat dikembalikan!\
                </small>\
            </div>\
        ',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc3545',
        cancelButtonColor: '#6c757d',
        confirmButtonText: '<i class="fas fa-trash mr-1"></i>Ya, Hapus!',
        cancelButtonText: '<i class="fas fa-times mr-1"></i>Batal',
        customClass: {
            confirmButton: 'btn btn-danger',
            cancelButton: 'btn btn-secondary'
        },
        buttonsStyling: false,
        reverseButtons: true
    }).then(function(result) {
        if (result.isConfirmed) {
            Swal.fire({
                title: 'Menghapus...',
                allowOutsideClick: false,
                didOpen: function() {
                    Swal.showLoading();
                }
            });
            window.location.href = OMSET_EDIT_CONFIG.baseUrl + 'lapak/omset_delete/' + id;
        }
    });
}

// ============================================
// INITIALIZE SELECT2
// ============================================
function initSelect2($) {
    if (typeof $.fn.select2 !== 'undefined') {
        $('#karyawan_id').select2({
            theme: 'bootstrap4',
            placeholder: '-- Pilih Karyawan --',
            allowClear: true
        });
        console.log('✓ Select2 initialized');
    }
}

// ============================================
// SETUP CURRENCY FORMAT
// ============================================
function setupCurrencyFormat() {
    var currencyInputs = document.querySelectorAll('.currency-input');
    
    currencyInputs.forEach(function(input) {
        // Format on load
        if (input.value && input.value !== '0') {
            var value = input.value.replace(/[^0-9]/g, '');
            if (value) {
                input.value = parseInt(value).toLocaleString('id-ID');
            }
        }

        input.addEventListener('input', function() {
            var value = this.value.replace(/[^0-9]/g, '');
            if (value) {
                value = parseInt(value).toLocaleString('id-ID');
            }
            this.value = value;
            updateCalculations();
        });

        input.addEventListener('blur', function() {
            if (this.value === '') {
                this.value = '0';
                updateCalculations();
            }
        });

        input.addEventListener('focus', function() {
            if (this.value === '0') {
                this.select();
            }
        });
    });
    
    console.log('✓ Currency format setup');
}

// ============================================
// SETUP PORSI INPUT HANDLER
// ============================================
function setupPorsiHandler() {
    var porsiInput = document.getElementById('jumlah_porsi');
    if (porsiInput) {
        porsiInput.addEventListener('input', updateCalculations);
        console.log('✓ Porsi handler setup');
    }
}

// ============================================
// SETUP FORM SUBMISSION
// ============================================
function setupFormSubmission($) {
    var formModified = false;
    var form = document.getElementById('formOmset');
    
    if (form) {
        form.addEventListener('change', function() {
            formModified = true;
        });
        
        form.addEventListener('submit', function(e) {
            // Clean currency input before submit
            document.querySelectorAll('.currency-input').forEach(function(input) {
                input.value = input.value.replace(/[^0-9]/g, '') || '0';
            });

            formModified = false;
            
            // Disable submit button
            var btnSubmit = document.getElementById('btnSubmit');
            if (btnSubmit) {
                btnSubmit.disabled = true;
                btnSubmit.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Menyimpan...';
            }
        });
    }

    // Warn before leaving
    window.addEventListener('beforeunload', function(e) {
        if (formModified) {
            e.preventDefault();
            e.returnValue = '';
        }
    });
    
    console.log('✓ Form submission setup');
}

// ============================================
// SETUP KEYBOARD SHORTCUTS
// ============================================
function setupKeyboardShortcuts() {
    document.addEventListener('keydown', function(e) {
        // Ctrl+S to save
        if (e.ctrlKey && e.key === 's') {
            e.preventDefault();
            var form = document.getElementById('formOmset');
            if (form) form.submit();
        }
    });
    console.log('✓ Keyboard shortcuts setup');
}

// ============================================
// SETUP AUTO-DISMISS ALERTS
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
// INITIALIZE TOOLTIPS
// ============================================
function initTooltips($) {
    $('[data-toggle="tooltip"]').tooltip();
    console.log('✓ Tooltips initialized');
}

// ============================================
// INITIALIZE PAGE
// ============================================
function initPage() {
    console.log('=== FORM EDIT OMSET v2.0 INITIALIZED ===');
    
    var $ = jQuery;
    
    // Initialize all components
    initSelect2($);
    setupCurrencyFormat();
    setupPorsiHandler();
    setupFormSubmission($);
    setupKeyboardShortcuts();
    setupAutoDismissAlerts($);
    initTooltips($);
    
    // Initial calculation
    updateCalculations();
    
    console.log('✓ All handlers initialized');
}

// ============================================
// WAIT FOR JQUERY PATTERN
// ============================================
(function waitForJQuery() {
    if (typeof jQuery !== 'undefined') {
        jQuery(document).ready(function() {
            initPage();
        });
    } else {
        console.log('Waiting for jQuery...');
        setTimeout(waitForJQuery, 100);
    }
})();