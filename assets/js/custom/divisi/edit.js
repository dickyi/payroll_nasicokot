/**
 * ============================================
 * FILE: assets/js/custom/divisi/edit.js
 * JavaScript untuk halaman Edit Divisi
 * VERSION: 2.4 - With Thousand Separator Formatting
 * ============================================
 * 
 * FEATURES:
 * - Thousand separator formatting (800000 → 800.000)
 * - Real-time preview calculation
 * - Form validation
 * - Change detection & highlighting
 * - Reset to original values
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

// Original values untuk reset (will be set from PHP)
var ORIGINAL_VALUES = {};

// ============================================
// SET ORIGINAL VALUES FROM PHP
// ============================================
function setOriginalValues(values) {
    ORIGINAL_VALUES = values;
}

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
    var angka = rupiahString.toString().replace(/\D/g, '');
    return parseInt(angka) || 0;
}

// ============================================
// FORMAT INPUT CURRENCY (saat mengetik)
// ============================================
function formatCurrencyInput(input) {
    var cursorPos = input.selectionStart;
    var oldLength = input.value.length;
    
    var value = parseRupiah(input.value);
    var formatted = value > 0 ? formatRupiah(value) : '';
    
    input.value = formatted;
    
    // Update hidden input
    var targetId = input.getAttribute('data-target');
    if (targetId) {
        var hiddenInput = document.getElementById(targetId);
        if (hiddenInput) {
            hiddenInput.value = value > 0 ? value : '';
        }
    }
    
    // Restore cursor position
    var newLength = formatted.length;
    var newPos = cursorPos + (newLength - oldLength);
    if (newPos < 0) newPos = 0;
    if (newPos > newLength) newPos = newLength;
    
    setTimeout(function() {
        input.setSelectionRange(newPos, newPos);
    }, 0);
    
    // Trigger preview update
    hitungPreview();
    
    // Highlight if changed
    highlightChanged(input);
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
    
    // Hitung gaji harian base
    var gajiHarianBase = gajiBase / 30;
    var harianDisplay = document.getElementById('gaji_pokok_harian_display');
    if (harianDisplay) {
        harianDisplay.value = formatRupiah(gajiHarianBase);
    }
    
    // Hitung gaji per status
    var gajiTetapFinal = gajiTetapInput > 0 ? gajiTetapInput : (gajiBase * PERCENTAGE.TETAP);
    var gajiKontrakFinal = gajiKontrakInput > 0 ? gajiKontrakInput : (gajiBase * PERCENTAGE.KONTRAK);
    var gajiMagangFinal = gajiMagangInput > 0 ? gajiMagangInput : (gajiBase * PERCENTAGE.MAGANG);
    
    // Update default labels
    setText('default_tetap', 'Rp ' + formatRupiah(gajiBase * PERCENTAGE.TETAP) + ' (100%)');
    setText('default_kontrak', 'Rp ' + formatRupiah(gajiBase * PERCENTAGE.KONTRAK) + ' (80%)');
    setText('default_magang', 'Rp ' + formatRupiah(gajiBase * PERCENTAGE.MAGANG) + ' (60%)');
    
    // Update preview table - Bulanan
    setHTML('preview_tetap_bulanan', 'Rp ' + formatRupiah(gajiTetapFinal) + (gajiTetapInput > 0 ? ' <i class="fas fa-edit text-warning" title="Custom"></i>' : ''));
    setHTML('preview_kontrak_bulanan', 'Rp ' + formatRupiah(gajiKontrakFinal) + (gajiKontrakInput > 0 ? ' <i class="fas fa-edit text-warning" title="Custom"></i>' : ''));
    setHTML('preview_magang_bulanan', 'Rp ' + formatRupiah(gajiMagangFinal) + (gajiMagangInput > 0 ? ' <i class="fas fa-edit text-warning" title="Custom"></i>' : ''));
    
    // Update preview table - Harian
    setText('preview_tetap_harian', 'Rp ' + formatRupiah(gajiTetapFinal / 30));
    setText('preview_kontrak_harian', 'Rp ' + formatRupiah(gajiKontrakFinal / 30));
    setText('preview_magang_harian', 'Rp ' + formatRupiah(gajiMagangFinal / 30));
    
    // Update preview bensin
    setText('preview_bensin', 'Rp ' + formatRupiah(bensinPerKm) + '/km');
}

// ============================================
// HIGHLIGHT CHANGED VALUES
// ============================================
function highlightChanged(input) {
    var targetId = input.getAttribute('data-target');
    if (!targetId) return;
    
    var currentValue = getHiddenValue(targetId);
    var originalValue = ORIGINAL_VALUES[targetId] || 0;
    
    if (currentValue !== originalValue) {
        input.classList.add('border-warning');
    } else {
        input.classList.remove('border-warning');
    }
}

// ============================================
// CHECK IF FORM HAS CHANGES
// ============================================
function hasChanges() {
    var kodeDivisi = document.getElementById('kode_divisi');
    var namaDivisi = document.getElementById('nama_divisi');
    var deskripsi = document.getElementById('deskripsi');
    var isActive = document.getElementById('is_active');
    
    return (
        (kodeDivisi && kodeDivisi.value !== ORIGINAL_VALUES.kode_divisi) ||
        (namaDivisi && namaDivisi.value !== ORIGINAL_VALUES.nama_divisi) ||
        (deskripsi && deskripsi.value !== ORIGINAL_VALUES.deskripsi) ||
        (isActive && isActive.value !== ORIGINAL_VALUES.is_active.toString()) ||
        getHiddenValue('gaji_pokok_bulanan') !== ORIGINAL_VALUES.gaji_pokok_bulanan ||
        getHiddenValue('uang_bensin_per_km') !== ORIGINAL_VALUES.uang_bensin_per_km ||
        getHiddenValue('gaji_tetap') !== ORIGINAL_VALUES.gaji_tetap ||
        getHiddenValue('gaji_kontrak') !== ORIGINAL_VALUES.gaji_kontrak ||
        getHiddenValue('gaji_magang') !== ORIGINAL_VALUES.gaji_magang
    );
}

// ============================================
// RESET FORM
// ============================================
function resetForm() {
    if (typeof Swal !== 'undefined') {
        Swal.fire({
            title: 'Reset Perubahan?',
            text: 'Semua perubahan yang belum disimpan akan dibatalkan.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#17a2b8',
            cancelButtonColor: '#6c757d',
            confirmButtonText: '<i class="fas fa-undo mr-1"></i>Ya, Reset',
            cancelButtonText: 'Batal'
        }).then(function(result) {
            if (result.isConfirmed) {
                doReset();
                Swal.fire({
                    icon: 'success',
                    title: 'Form Direset',
                    text: 'Semua perubahan dibatalkan',
                    timer: 1500,
                    showConfirmButton: false
                });
            }
        });
    } else {
        if (confirm('Reset semua perubahan?')) {
            doReset();
        }
    }
}

// ============================================
// DO RESET (actual reset logic)
// ============================================
function doReset() {
    // Reset text inputs
    var kodeDivisi = document.getElementById('kode_divisi');
    var namaDivisi = document.getElementById('nama_divisi');
    var deskripsi = document.getElementById('deskripsi');
    var isActive = document.getElementById('is_active');
    
    if (kodeDivisi) kodeDivisi.value = ORIGINAL_VALUES.kode_divisi || '';
    if (namaDivisi) namaDivisi.value = ORIGINAL_VALUES.nama_divisi || '';
    if (deskripsi) deskripsi.value = ORIGINAL_VALUES.deskripsi || '';
    if (isActive) isActive.value = ORIGINAL_VALUES.is_active || '1';
    
    // Reset hidden inputs
    var gajiBulanan = document.getElementById('gaji_pokok_bulanan');
    var bensinPerKm = document.getElementById('uang_bensin_per_km');
    var gajiTetap = document.getElementById('gaji_tetap');
    var gajiKontrak = document.getElementById('gaji_kontrak');
    var gajiMagang = document.getElementById('gaji_magang');
    
    if (gajiBulanan) gajiBulanan.value = ORIGINAL_VALUES.gaji_pokok_bulanan || 0;
    if (bensinPerKm) bensinPerKm.value = ORIGINAL_VALUES.uang_bensin_per_km || 0;
    if (gajiTetap) gajiTetap.value = ORIGINAL_VALUES.gaji_tetap || '';
    if (gajiKontrak) gajiKontrak.value = ORIGINAL_VALUES.gaji_kontrak || '';
    if (gajiMagang) gajiMagang.value = ORIGINAL_VALUES.gaji_magang || '';
    
    // Reset display inputs
    var gajiBulananDisplay = document.getElementById('gaji_pokok_bulanan_display');
    var bensinDisplay = document.getElementById('uang_bensin_per_km_display');
    var tetapDisplay = document.getElementById('gaji_tetap_display');
    var kontrakDisplay = document.getElementById('gaji_kontrak_display');
    var magangDisplay = document.getElementById('gaji_magang_display');
    
    if (gajiBulananDisplay) gajiBulananDisplay.value = formatRupiah(ORIGINAL_VALUES.gaji_pokok_bulanan);
    if (bensinDisplay) bensinDisplay.value = ORIGINAL_VALUES.uang_bensin_per_km > 0 ? formatRupiah(ORIGINAL_VALUES.uang_bensin_per_km) : '';
    if (tetapDisplay) tetapDisplay.value = ORIGINAL_VALUES.gaji_tetap > 0 ? formatRupiah(ORIGINAL_VALUES.gaji_tetap) : '';
    if (kontrakDisplay) kontrakDisplay.value = ORIGINAL_VALUES.gaji_kontrak > 0 ? formatRupiah(ORIGINAL_VALUES.gaji_kontrak) : '';
    if (magangDisplay) magangDisplay.value = ORIGINAL_VALUES.gaji_magang > 0 ? formatRupiah(ORIGINAL_VALUES.gaji_magang) : '';
    
    // Remove highlights
    var inputs = document.querySelectorAll('.currency-input');
    for (var i = 0; i < inputs.length; i++) {
        inputs[i].classList.remove('border-warning');
    }
    
    // Recalculate preview
    hitungPreview();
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
    
    // Check if any changes
    if (!hasChanges()) {
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                icon: 'info',
                title: 'Tidak Ada Perubahan',
                text: 'Tidak ada data yang diubah.',
                confirmButtonColor: '#17a2b8'
            });
        } else {
            alert('Tidak ada data yang diubah.');
        }
        return false;
    }
    
    // Show loading state on button
    var btnSubmit = document.getElementById('btnSubmit');
    if (btnSubmit) {
        btnSubmit.disabled = true;
        btnSubmit.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i>Mengupdate...';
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
            if (charCode === 8 || charCode === 9 || charCode === 27 || charCode === 13 || charCode === 46) {
                return;
            }
            if (e.ctrlKey || e.metaKey) {
                return;
            }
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
// WARN BEFORE LEAVING WITH UNSAVED CHANGES
// ============================================
function setupBeforeUnload() {
    window.addEventListener('beforeunload', function(e) {
        if (hasChanges()) {
            e.preventDefault();
            e.returnValue = 'Ada perubahan yang belum disimpan. Yakin ingin meninggalkan halaman?';
            return e.returnValue;
        }
    });
}

// ============================================
// INITIALIZE PAGE
// ============================================
function initPage() {
    console.log('=== Initializing Edit Divisi v2.4 ===');
    
    // Setup all components
    setupCurrencyInputs();
    setupKodeDivisi();
    setupFormSubmit();
    setupAlertAutoDismiss();
    setupBeforeUnload();
    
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
    
    console.log('✅ Edit Divisi v2.4 Ready!');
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