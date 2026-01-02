/**
 * ============================================
 * FILE: assets/js/custom/divisi/add.js
 * JavaScript untuk halaman Tambah Divisi
 * VERSION: 2.4 - With Thousand Separator Formatting
 * ============================================
 * 
 * FEATURES:
 * - Thousand separator formatting (800000 → 800.000)
 * - Real-time preview calculation
 * - Form validation
 * - Auto uppercase kode divisi
 * - Wait for jQuery pattern
 * ============================================
 */

// ============================================
// KONSTANTA
// ============================================
var PERCENTAGE = {
    TETAP: 1.00,    // 100%
    KONTRAK: 0.80,  // 80%
    MAGANG: 0.60    // 60%
};

// ============================================
// FORMAT RUPIAH (dengan titik ribuan)
// ============================================
function formatRupiah(angka) {
    if (!angka || angka === 0 || isNaN(angka)) return '0';
    var numberString = Math.round(angka).toString();
    var sisa = numberString.length % 3;
    var rupiah = numberString.substr(0, sisa);
    var ribuan = numberString.substr(sisa).match(/\d{3}/g);
    
    if (ribuan) {
        var separator = sisa ? '.' : '';
        rupiah += separator + ribuan.join('.');
    }
    
    return rupiah;
}

// ============================================
// PARSE RUPIAH (hapus titik, kembalikan angka)
// ============================================
function parseRupiah(rupiahString) {
    if (!rupiahString) return 0;
    // Hapus semua karakter non-digit
    var angka = rupiahString.toString().replace(/\D/g, '');
    return parseInt(angka) || 0;
}

// ============================================
// FORMAT INPUT CURRENCY (saat mengetik)
// ============================================
function formatCurrencyInput(input) {
    // Simpan posisi cursor
    var cursorPos = input.selectionStart;
    var oldLength = input.value.length;
    
    // Parse dan format ulang
    var value = parseRupiah(input.value);
    var formatted = formatRupiah(value);
    
    // Update display
    input.value = formatted;
    
    // Update hidden input
    var targetId = input.getAttribute('data-target');
    if (targetId) {
        var hiddenInput = document.getElementById(targetId);
        if (hiddenInput) {
            hiddenInput.value = value;
        }
    }
    
    // Restore cursor position (adjusted for formatting)
    var newLength = formatted.length;
    var newPos = cursorPos + (newLength - oldLength);
    if (newPos < 0) newPos = 0;
    if (newPos > newLength) newPos = newLength;
    
    // Set cursor position after a small delay
    setTimeout(function() {
        input.setSelectionRange(newPos, newPos);
    }, 0);
    
    // Trigger preview update
    hitungPreview();
}

// ============================================
// GET VALUE FROM HIDDEN INPUT
// ============================================
function getHiddenValue(id) {
    var el = document.getElementById(id);
    return el ? (parseFloat(el.value) || 0) : 0;
}

// ============================================
// HELPER: SET TEXT CONTENT
// ============================================
function setText(id, text) {
    var el = document.getElementById(id);
    if (el) el.textContent = text;
}

// ============================================
// HELPER: SET HTML CONTENT
// ============================================
function setHTML(id, html) {
    var el = document.getElementById(id);
    if (el) el.innerHTML = html;
}

// ============================================
// HITUNG DAN UPDATE PREVIEW
// ============================================
function hitungPreview() {
    var gajiBase = getHiddenValue('gaji_pokok_bulanan');
    var gajiTetapInput = getHiddenValue('gaji_tetap');
    var gajiKontrakInput = getHiddenValue('gaji_kontrak');
    var gajiMagangInput = getHiddenValue('gaji_magang');
    var bensinPerKm = getHiddenValue('uang_bensin_per_km');
    
    // Hitung gaji harian base (preview only - actual by MySQL)
    var gajiHarianBase = gajiBase / 30;
    var harianDisplay = document.getElementById('gaji_pokok_harian_display');
    if (harianDisplay) {
        harianDisplay.value = formatRupiah(gajiHarianBase);
    }
    
    // Hitung gaji per status (jika tidak diisi manual, gunakan persentase)
    var gajiTetapFinal = gajiTetapInput > 0 ? gajiTetapInput : (gajiBase * PERCENTAGE.TETAP);
    var gajiKontrakFinal = gajiKontrakInput > 0 ? gajiKontrakInput : (gajiBase * PERCENTAGE.KONTRAK);
    var gajiMagangFinal = gajiMagangInput > 0 ? gajiMagangInput : (gajiBase * PERCENTAGE.MAGANG);
    
    // Update default labels
    setText('default_tetap', 'Rp ' + formatRupiah(gajiBase * PERCENTAGE.TETAP));
    setText('default_kontrak', 'Rp ' + formatRupiah(gajiBase * PERCENTAGE.KONTRAK));
    setText('default_magang', 'Rp ' + formatRupiah(gajiBase * PERCENTAGE.MAGANG));
    
    // Update preview table - Bulanan
    setHTML('preview_tetap_bulanan', 'Rp ' + formatRupiah(gajiTetapFinal) + (gajiTetapInput > 0 ? ' <i class="fas fa-edit text-muted" title="Nilai custom"></i>' : ''));
    setHTML('preview_kontrak_bulanan', 'Rp ' + formatRupiah(gajiKontrakFinal) + (gajiKontrakInput > 0 ? ' <i class="fas fa-edit text-muted" title="Nilai custom"></i>' : ''));
    setHTML('preview_magang_bulanan', 'Rp ' + formatRupiah(gajiMagangFinal) + (gajiMagangInput > 0 ? ' <i class="fas fa-edit text-muted" title="Nilai custom"></i>' : ''));
    
    // Update preview table - Harian
    setText('preview_tetap_harian', 'Rp ' + formatRupiah(gajiTetapFinal / 30));
    setText('preview_kontrak_harian', 'Rp ' + formatRupiah(gajiKontrakFinal / 30));
    setText('preview_magang_harian', 'Rp ' + formatRupiah(gajiMagangFinal / 30));
    
    // Update preview bensin
    setText('preview_bensin', 'Rp ' + formatRupiah(bensinPerKm) + '/km');
}

// ============================================
// RESET FORM
// ============================================
function resetForm() {
    if (typeof Swal !== 'undefined') {
        Swal.fire({
            title: 'Reset Form?',
            text: 'Semua data yang sudah diisi akan dihapus.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#ffc107',
            cancelButtonColor: '#6c757d',
            confirmButtonText: '<i class="fas fa-redo mr-1"></i>Ya, Reset',
            cancelButtonText: 'Batal'
        }).then(function(result) {
            if (result.isConfirmed) {
                doReset();
            }
        });
    } else {
        if (confirm('Reset semua data?')) {
            doReset();
        }
    }
}

// ============================================
// DO RESET (actual reset logic)
// ============================================
function doReset() {
    // Reset form
    var form = document.getElementById('formDivisi');
    if (form) form.reset();
    
    // Reset all hidden inputs
    var hiddenInputs = ['gaji_pokok_bulanan', 'uang_bensin_per_km', 'gaji_tetap', 'gaji_kontrak', 'gaji_magang'];
    for (var i = 0; i < hiddenInputs.length; i++) {
        var el = document.getElementById(hiddenInputs[i]);
        if (el) el.value = '';
    }
    
    // Reset all display inputs
    var displayInputs = document.querySelectorAll('.currency-input');
    for (var j = 0; j < displayInputs.length; j++) {
        displayInputs[j].value = '';
    }
    
    // Recalculate preview
    hitungPreview();
    
    // Focus on first input
    var kodeDivisi = document.getElementById('kode_divisi');
    if (kodeDivisi) kodeDivisi.focus();
}

// ============================================
// SHOW ERROR MESSAGE
// ============================================
function showError(message) {
    if (typeof Swal !== 'undefined') {
        Swal.fire({
            icon: 'error',
            title: 'Validasi Gagal',
            text: message,
            confirmButtonColor: '#dc3545'
        });
    } else {
        alert('Error: ' + message);
    }
}

// ============================================
// FORM VALIDATION
// ============================================
function validateForm() {
    var kodeDivisi = document.getElementById('kode_divisi');
    var namaDivisi = document.getElementById('nama_divisi');
    var gajiBase = getHiddenValue('gaji_pokok_bulanan');
    
    if (!kodeDivisi || !kodeDivisi.value.trim()) {
        showError('Kode Divisi wajib diisi!');
        if (kodeDivisi) kodeDivisi.focus();
        return false;
    }
    
    if (!namaDivisi || !namaDivisi.value.trim()) {
        showError('Nama Divisi wajib diisi!');
        if (namaDivisi) namaDivisi.focus();
        return false;
    }
    
    if (gajiBase <= 0) {
        showError('Gaji Pokok Bulanan (Base) harus lebih dari 0!');
        var gajiDisplay = document.getElementById('gaji_pokok_bulanan_display');
        if (gajiDisplay) gajiDisplay.focus();
        return false;
    }
    
    // Show loading state on button
    var btnSubmit = document.getElementById('btnSubmit');
    if (btnSubmit) {
        btnSubmit.disabled = true;
        btnSubmit.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i>Menyimpan...';
    }
    
    return true;
}

// ============================================
// SETUP CURRENCY INPUT LISTENERS
// ============================================
function setupCurrencyInputs() {
    var currencyInputs = document.querySelectorAll('.currency-input');
    
    for (var i = 0; i < currencyInputs.length; i++) {
        var input = currencyInputs[i];
        
        // Format on input
        input.addEventListener('input', function() {
            formatCurrencyInput(this);
        });
        
        // Format on blur (cleanup)
        input.addEventListener('blur', function() {
            formatCurrencyInput(this);
        });
        
        // Select all on focus
        input.addEventListener('focus', function() {
            this.select();
        });
        
        // Prevent non-numeric input
        input.addEventListener('keypress', function(e) {
            var charCode = e.which || e.keyCode;
            // Allow: backspace, delete, tab, escape, enter, decimal point
            if (charCode === 8 || charCode === 9 || charCode === 27 || charCode === 13 || charCode === 46) {
                return;
            }
            // Allow: Ctrl+A, Ctrl+C, Ctrl+V, Ctrl+X
            if (e.ctrlKey || e.metaKey) {
                return;
            }
            // Block non-numeric
            if (charCode < 48 || charCode > 57) {
                e.preventDefault();
            }
        });
    }
}

// ============================================
// SETUP KODE DIVISI AUTO UPPERCASE
// ============================================
function setupKodeDivisi() {
    var kodeDivisi = document.getElementById('kode_divisi');
    if (kodeDivisi) {
        kodeDivisi.addEventListener('input', function() {
            this.value = this.value.toUpperCase().replace(/[^A-Z0-9]/g, '');
        });
    }
}

// ============================================
// SETUP FORM SUBMIT HANDLER
// ============================================
function setupFormSubmit() {
    var form = document.getElementById('formDivisi');
    if (form) {
        form.addEventListener('submit', function(e) {
            if (!validateForm()) {
                e.preventDefault();
                return false;
            }
        });
    }
}

// ============================================
// AUTO DISMISS ALERTS
// ============================================
function setupAlertAutoDismiss() {
    setTimeout(function() {
        var alerts = document.querySelectorAll('.alert-dismissible');
        for (var j = 0; j < alerts.length; j++) {
            var alert = alerts[j];
            alert.style.transition = 'opacity 0.5s';
            alert.style.opacity = '0';
            (function(el) {
                setTimeout(function() {
                    el.style.display = 'none';
                }, 500);
            })(alert);
        }
    }, 5000);
}

// ============================================
// INITIALIZE PAGE
// ============================================
function initPage() {
    console.log('=== Initializing Add Divisi v2.4 ===');
    
    // Setup all components
    setupCurrencyInputs();
    setupKodeDivisi();
    setupFormSubmit();
    setupAlertAutoDismiss();
    
    // Initial preview calculation
    hitungPreview();
    
    // jQuery enhancements (if available)
    if (typeof jQuery !== 'undefined') {
        jQuery(function($) {
            // Initialize tooltips
            if ($.fn.tooltip) {
                $('[title]').tooltip();
            }
        });
    }
    
    console.log('✅ Add Divisi v2.4 Ready!');
}

// ============================================
// WAIT FOR JQUERY PATTERN
// ============================================
(function waitForJQuery() {
    if (typeof jQuery !== 'undefined') {
        // jQuery is ready
        jQuery(document).ready(function() {
            initPage();
        });
    } else {
        // Fallback: use DOMContentLoaded if jQuery not needed
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', initPage);
        } else {
            // DOM already loaded
            initPage();
        }
    }
})();