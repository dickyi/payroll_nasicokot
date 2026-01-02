/**
 * ============================================
 * FILE: assets/js/custom/lapak/omset_input.js
 * JavaScript untuk halaman Input Omset Harian
 * VERSION: 2.0
 * ============================================
 * 
 * FEATURES:
 * - Select2 initialization for lapak and karyawan
 * - Currency formatting for omset and modal
 * - Laba kotor calculation (omset - modal)
 * - Cuaca selection handling
 * - Date validation and day name display
 * - Libur massal check via AJAX
 * - Karyawan by lapak AJAX loading
 * - Porsi validation against kapasitas
 * - Form validation before submit
 * - Keyboard shortcuts (Ctrl+S to save)
 * - Auto-dismiss alerts
 * - Wait for jQuery pattern
 * ============================================
 */

// ============================================
// GLOBAL CONFIG (set from PHP)
// ============================================
var OMSET_INPUT_CONFIG = {
    baseUrl: '',
    csrfName: '',
    csrfHash: '',
    selectedLapak: null,
    hariNames: ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu']
};

// ============================================
// SET CONFIG FROM PHP
// ============================================
function setOmsetInputConfig(config) {
    OMSET_INPUT_CONFIG = Object.assign(OMSET_INPUT_CONFIG, config);
}

// ============================================
// FORMAT RUPIAH
// ============================================
function formatRupiah(angka) {
    return 'Rp ' + Math.round(angka).toLocaleString('id-ID');
}

// ============================================
// UPDATE LABA KOTOR
// ============================================
function updateLabaKotor() {
    var omsetInput = document.getElementById('omset_harian');
    var modalInput = document.getElementById('modal_harian');
    var labaPreview = document.getElementById('labaKotorPreview');
    
    if (!omsetInput || !modalInput || !labaPreview) return;
    
    var omset = parseInt(omsetInput.value.replace(/[^0-9]/g, '')) || 0;
    var modal = parseInt(modalInput.value.replace(/[^0-9]/g, '')) || 0;
    var laba = omset - modal;
    
    labaPreview.textContent = formatRupiah(laba);
    
    // Color based on profit
    if (laba > 0) {
        labaPreview.className = 'mb-0 text-success';
    } else if (laba < 0) {
        labaPreview.className = 'mb-0 text-danger';
    } else {
        labaPreview.className = 'mb-0 text-muted';
    }
}

// ============================================
// UPDATE TANGGAL INFO
// ============================================
function updateTanggalInfo() {
    var tanggalInput = document.getElementById('tanggal');
    var tanggalInfo = document.getElementById('tanggalInfo');
    
    if (!tanggalInput || !tanggalInfo) return;
    
    if (tanggalInput.value) {
        var date = new Date(tanggalInput.value);
        var hari = OMSET_INPUT_CONFIG.hariNames[date.getDay()];
        tanggalInfo.innerHTML = '<i class="fas fa-calendar-check mr-1 text-success"></i>Hari ' + hari;
        
        // Check libur massal via AJAX
        checkLiburMassal(tanggalInput.value);
    } else {
        tanggalInfo.innerHTML = '';
    }
}

// ============================================
// CHECK LIBUR MASSAL VIA AJAX
// ============================================
function checkLiburMassal(tanggal) {
    if (typeof jQuery === 'undefined') return;
    
    var $ = jQuery;
    
    // Build data object with CSRF token
    var postData = {
        tanggal: tanggal
    };
    postData[OMSET_INPUT_CONFIG.csrfName] = OMSET_INPUT_CONFIG.csrfHash;
    
    $.ajax({
        url: OMSET_INPUT_CONFIG.baseUrl + 'lapak/ajax_check_libur_massal',
        type: 'POST',
        data: postData,
        dataType: 'json',
        success: function(response) {
            // Update CSRF hash for next request (if regenerated)
            if (response.csrf_hash) {
                OMSET_INPUT_CONFIG.csrfHash = response.csrf_hash;
            }
            
            if (response.status && response.is_libur) {
                var tanggalInfo = document.getElementById('tanggalInfo');
                if (tanggalInfo) {
                    tanggalInfo.innerHTML += ' <span class="badge badge-warning ml-2"><i class="fas fa-calendar-times mr-1"></i>' + 
                        (response.data ? response.data.nama_libur : 'Libur Massal') + '</span>';
                }
            }
        },
        error: function(xhr, status, error) {
            console.log('Failed to check libur massal:', error);
        }
    });
}

// ============================================
// LOAD KARYAWAN BY LAPAK VIA AJAX
// ============================================
function loadKaryawanByLapak(lapakId) {
    if (typeof jQuery === 'undefined') return;
    
    var $ = jQuery;
    
    // Build data object with CSRF token
    var postData = {
        lapak_id: lapakId
    };
    postData[OMSET_INPUT_CONFIG.csrfName] = OMSET_INPUT_CONFIG.csrfHash;
    
    $.ajax({
        url: OMSET_INPUT_CONFIG.baseUrl + 'lapak/ajax_get_karyawan_by_lapak',
        type: 'POST',
        data: postData,
        dataType: 'json',
        success: function(response) {
            // Update CSRF hash for next request (if regenerated)
            if (response.csrf_hash) {
                OMSET_INPUT_CONFIG.csrfHash = response.csrf_hash;
            }
            
            if (response.status && response.data && response.data.length > 0) {
                // Show info about assigned employees
                var info = '<i class="fas fa-users mr-1 text-info"></i>Karyawan di lapak ini: ';
                info += response.data.map(function(k) { return k.nama_lengkap; }).join(', ');
                $('#lapakInfo').html(info).show();
            }
        },
        error: function(xhr, status, error) {
            console.log('Failed to load karyawan by lapak:', error);
        }
    });
}

// ============================================
// INITIALIZE SELECT2
// ============================================
function initSelect2($) {
    if (typeof $.fn.select2 === 'undefined') {
        console.log('Select2 not available');
        return;
    }
    
    $('#lapak_id').select2({
        theme: 'bootstrap4',
        placeholder: '-- Pilih Lapak --',
        allowClear: true
    });
    
    $('#karyawan_id').select2({
        theme: 'bootstrap4',
        placeholder: '-- Pilih Karyawan --',
        allowClear: true
    });
    
    console.log('✓ Select2 initialized');
}

// ============================================
// SETUP TANGGAL HANDLER
// ============================================
function setupTanggalHandler() {
    var tanggalInput = document.getElementById('tanggal');
    if (tanggalInput) {
        tanggalInput.addEventListener('change', updateTanggalInfo);
        updateTanggalInfo(); // Initial
        console.log('✓ Tanggal handler setup');
    }
}

// ============================================
// SETUP LAPAK CHANGE HANDLER
// ============================================
function setupLapakHandler($) {
    $('#lapak_id').on('change', function() {
        var selected = $(this).find(':selected');
        var alamat = selected.data('alamat');
        var kapasitas = selected.data('kapasitas');
        
        if (alamat) {
            $('#lapakAlamat').text(alamat);
            $('#lapakInfo').show();
        } else {
            $('#lapakInfo').hide();
        }
        
        if (kapasitas && kapasitas > 0) {
            $('#kapasitasValue').text(kapasitas);
            $('#kapasitasInfo').show();
        } else {
            $('#kapasitasInfo').hide();
        }

        // Load karyawan for this lapak (optional - AJAX)
        if ($(this).val()) {
            loadKaryawanByLapak($(this).val());
        }
    });
    
    console.log('✓ Lapak handler setup');
}

// ============================================
// SETUP CURRENCY FORMAT
// ============================================
function setupCurrencyFormat() {
    var currencyInputs = document.querySelectorAll('.currency-input');
    
    currencyInputs.forEach(function(input) {
        // Format on load if has value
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
            updateLabaKotor();
        });

        input.addEventListener('blur', function() {
            if (this.value === '') {
                this.value = '0';
                updateLabaKotor();
            }
        });

        input.addEventListener('focus', function() {
            if (this.value === '0') {
                this.select();
            }
        });
    });
    
    // Initial calculation
    updateLabaKotor();
    
    console.log('✓ Currency format setup');
}

// ============================================
// SETUP PORSI VALIDATION
// ============================================
function setupPorsiValidation($) {
    var porsiInput = document.getElementById('jumlah_porsi');
    if (porsiInput) {
        porsiInput.addEventListener('change', function() {
            var kapasitas = parseInt($('#kapasitasValue').text()) || 0;
            var porsi = parseInt(this.value) || 0;
            
            if (kapasitas > 0 && porsi > kapasitas) {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Melebihi Kapasitas',
                        text: 'Jumlah porsi (' + porsi + ') melebihi kapasitas lapak (' + kapasitas + ' porsi/hari). Pastikan data sudah benar.',
                        confirmButtonColor: '#28a745'
                    });
                } else {
                    alert('Jumlah porsi (' + porsi + ') melebihi kapasitas lapak (' + kapasitas + ' porsi/hari).');
                }
            }
        });
        console.log('✓ Porsi validation setup');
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

            // Validate
            var lapakId = $('#lapak_id').val();
            var karyawanId = $('#karyawan_id').val();
            var tanggal = $('#tanggal').val();
            
            if (!lapakId || !karyawanId || !tanggal) {
                e.preventDefault();
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'error',
                        title: 'Data Belum Lengkap',
                        text: 'Mohon lengkapi Tanggal, Lapak, dan Karyawan!',
                        confirmButtonColor: '#28a745'
                    });
                } else {
                    alert('Mohon lengkapi Tanggal, Lapak, dan Karyawan!');
                }
                return false;
            }

            formModified = false;
            
            // Disable submit button
            var btnSubmit = document.getElementById('btnSubmit');
            if (btnSubmit && (!e.submitter || !e.submitter.name)) {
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
        $('.alert-dismissible:not(.alert-warning)').fadeOut('slow', function() {
            $(this).remove();
        });
    }, 5000);
    console.log('✓ Auto-dismiss alerts setup');
}

// ============================================
// TRIGGER PRESELECT
// ============================================
function triggerPreselect($) {
    if (OMSET_INPUT_CONFIG.selectedLapak) {
        $('#lapak_id').trigger('change');
    }
}

// ============================================
// INITIALIZE PAGE
// ============================================
function initPage() {
    console.log('=== FORM INPUT OMSET v2.0 INITIALIZED ===');
    
    var $ = jQuery;
    
    // Initialize all components
    initSelect2($);
    setupTanggalHandler();
    setupLapakHandler($);
    setupCurrencyFormat();
    setupPorsiValidation($);
    setupFormSubmission($);
    setupKeyboardShortcuts();
    setupAutoDismissAlerts($);
    triggerPreselect($);
    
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