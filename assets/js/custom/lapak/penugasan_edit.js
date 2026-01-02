/**
 * ============================================
 * FILE: assets/js/custom/lapak/penugasan_edit.js
 * JavaScript untuk halaman Form Edit Penugasan Karyawan
 * VERSION: 2.0
 * ============================================
 * 
 * FEATURES:
 * - Jenis penugasan radio handler
 * - Status penugasan radio handler
 * - Auto-fill tanggal selesai when status = selesai
 * - Date validation (mulai < selesai)
 * - Form submission with validation
 * - End assignment with SweetAlert2
 * - Delete confirmation with SweetAlert2
 * - Tooltip initialization
 * - Auto-dismiss alerts
 * - Wait for jQuery pattern
 * ============================================
 */

// ============================================
// GLOBAL CONFIG (set from PHP)
// ============================================
var PENUGASAN_EDIT_CONFIG = {
    baseUrl: '',
    csrfName: '',
    csrfHash: '',
    penugasanId: 0,
    namaKaryawan: '',
    currentJenis: 'tetap',
    currentStatus: 'aktif'
};

// ============================================
// SET CONFIG FROM PHP
// ============================================
function setPenugasanEditConfig(config) {
    PENUGASAN_EDIT_CONFIG = Object.assign(PENUGASAN_EDIT_CONFIG, config);
}

// ============================================
// UPDATE JENIS WARNING
// ============================================
function updateJenisWarning() {
    var $ = jQuery;
    var jenis = $('input[name="jenis_penugasan"]:checked').val();
    
    // Hide all warnings first
    $('#warningTetap').hide();
    $('#warningMagang').hide();
    $('#labelMagangRequired').hide();
    $('#tanggalSelesaiHelp').text('Kosongkan jika penugasan tidak ada batas waktu');
    
    if (jenis === 'tetap') {
        $('#warningTetap').slideDown();
    } else if (jenis === 'magang') {
        $('#warningMagang').slideDown();
        $('#labelMagangRequired').show();
        $('#tanggalSelesaiHelp').text('Tentukan batas waktu masa magang (disarankan)');
    }
}

// ============================================
// UPDATE STATUS WARNING
// ============================================
function updateStatusWarning() {
    var $ = jQuery;
    var status = $('input[name="status"]:checked').val();
    
    // Hide all warnings
    $('#warningSelesai').hide();
    $('#warningDibatalkan').hide();
    
    if (status === 'selesai') {
        $('#warningSelesai').slideDown();
        // Suggest setting tanggal_selesai if empty
        if (!$('#tanggal_selesai').val()) {
            var today = new Date().toISOString().split('T')[0];
            $('#tanggal_selesai').val(today);
        }
    } else if (status === 'dibatalkan') {
        $('#warningDibatalkan').slideDown();
    }
}

// ============================================
// VALIDATE DATES
// ============================================
function validateDates() {
    var $ = jQuery;
    var mulai = $('#tanggal_mulai').val();
    var selesai = $('#tanggal_selesai').val();
    
    if (mulai && selesai && selesai < mulai) {
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                icon: 'error',
                title: 'Tanggal Tidak Valid',
                text: 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai!',
                confirmButtonColor: '#3085d6'
            });
        }
        $('#tanggal_selesai').val('');
    }
}

// ============================================
// AKHIRI PENUGASAN
// ============================================
function akhiriPenugasan(id, namaKaryawan) {
    if (typeof Swal === 'undefined') {
        if (confirm('Akhiri penugasan untuk ' + namaKaryawan + '?')) {
            window.location.href = PENUGASAN_EDIT_CONFIG.baseUrl + 'lapak/penugasan_end/' + id;
        }
        return;
    }
    
    Swal.fire({
        title: 'Akhiri Penugasan',
        html: '\
            <div class="text-center mb-3">\
                <i class="fas fa-user-times fa-4x text-info mb-3"></i>\
            </div>\
            <p>Anda akan mengakhiri penugasan untuk:</p>\
            <h5 class="text-info"><strong>' + namaKaryawan + '</strong></h5>\
            <p class="text-muted small mt-3">\
                <i class="fas fa-info-circle mr-1"></i>\
                Penugasan akan diakhiri per hari ini. Data historis tetap tersimpan.\
            </p>\
        ',
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#17a2b8',
        cancelButtonColor: '#6c757d',
        confirmButtonText: '<i class="fas fa-stop-circle mr-1"></i>Ya, Akhiri!',
        cancelButtonText: '<i class="fas fa-times mr-1"></i>Batal',
        customClass: {
            confirmButton: 'btn btn-info',
            cancelButton: 'btn btn-secondary'
        },
        buttonsStyling: false,
        reverseButtons: true
    }).then(function(result) {
        if (result.isConfirmed) {
            Swal.fire({
                title: 'Memproses...',
                allowOutsideClick: false,
                didOpen: function() {
                    Swal.showLoading();
                }
            });
            window.location.href = PENUGASAN_EDIT_CONFIG.baseUrl + 'lapak/penugasan_end/' + id;
        }
    });
}

// ============================================
// HAPUS PENUGASAN
// ============================================
function hapusPenugasan(id, namaKaryawan) {
    if (typeof Swal === 'undefined') {
        if (confirm('Hapus penugasan untuk ' + namaKaryawan + '? Data akan dihapus permanen!')) {
            window.location.href = PENUGASAN_EDIT_CONFIG.baseUrl + 'lapak/penugasan_delete/' + id;
        }
        return;
    }
    
    Swal.fire({
        title: 'Hapus Penugasan',
        html: '\
            <div class="text-center mb-3">\
                <i class="fas fa-trash-alt fa-4x text-danger mb-3"></i>\
            </div>\
            <p>Anda akan menghapus penugasan untuk:</p>\
            <h5 class="text-danger"><strong>' + namaKaryawan + '</strong></h5>\
            <div class="alert alert-danger text-left mt-3">\
                <small>\
                    <i class="fas fa-exclamation-triangle mr-1"></i>\
                    <strong>Peringatan:</strong>\
                    <ul class="mb-0 mt-2 pl-3">\
                        <li>Data penugasan akan dihapus permanen</li>\
                        <li>Tindakan ini tidak dapat dibatalkan</li>\
                    </ul>\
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
            window.location.href = PENUGASAN_EDIT_CONFIG.baseUrl + 'lapak/penugasan_delete/' + id;
        }
    });
}

// ============================================
// SETUP EVENT HANDLERS
// ============================================
function setupEventHandlers($) {
    // Jenis penugasan change
    $('input[name="jenis_penugasan"]').on('change', updateJenisWarning);
    
    // Status change
    $('input[name="status"]').on('change', updateStatusWarning);
    
    // Date validation
    $('#tanggal_selesai').on('change', validateDates);
    $('#tanggal_mulai').on('change', function() {
        var mulai = $(this).val();
        var selesai = $('#tanggal_selesai').val();
        if (mulai && selesai && selesai < mulai) {
            $('#tanggal_selesai').val('');
        }
    });
    
    console.log('✓ Event handlers setup');
}

// ============================================
// SETUP FORM SUBMISSION
// ============================================
function setupFormSubmission($) {
    var formModified = false;
    var form = document.getElementById('formPenugasan');
    
    if (form) {
        form.addEventListener('change', function() {
            formModified = true;
        });
        
        form.addEventListener('submit', function(e) {
            // Validate required fields
            var jenisPenugasan = $('input[name="jenis_penugasan"]:checked').val();
            var tanggalMulai = $('#tanggal_mulai').val();
            var status = $('input[name="status"]:checked').val();
            
            if (!jenisPenugasan || !tanggalMulai || !status) {
                e.preventDefault();
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'error',
                        title: 'Data Belum Lengkap',
                        text: 'Mohon lengkapi semua field yang wajib diisi!',
                        confirmButtonColor: '#3085d6'
                    });
                }
                return false;
            }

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
    console.log('=== FORM EDIT PENUGASAN v2.0 INITIALIZED ===');
    
    var $ = jQuery;
    
    // Initialize all components
    setupEventHandlers($);
    setupFormSubmission($);
    setupAutoDismissAlerts($);
    initTooltips($);
    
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