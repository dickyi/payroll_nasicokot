/**
 * ============================================
 * FILE: assets/js/custom/lapak/penugasan_add.js
 * JavaScript untuk halaman Form Tambah Penugasan Karyawan
 * VERSION: 2.0
 * ============================================
 * 
 * FEATURES:
 * - Select2 for lapak and karyawan dropdowns
 * - Jenis penugasan radio handler
 * - Lapak slot validation (tetap/magang)
 * - Karyawan preview with photo
 * - Trainer info display for magang
 * - Date validation (mulai < selesai)
 * - Form submission with validation
 * - SweetAlert2 confirmations
 * - Tooltip initialization
 * - Auto-dismiss alerts
 * - Wait for jQuery pattern
 * ============================================
 */

// ============================================
// GLOBAL CONFIG (set from PHP)
// ============================================
var PENUGASAN_ADD_CONFIG = {
    baseUrl: '',
    csrfName: '',
    csrfHash: '',
    karyawanTersedia: 0,
    preselectLapakId: '',
    preselectJenis: 'tetap'
};

// ============================================
// SET CONFIG FROM PHP
// ============================================
function setPenugasanAddConfig(config) {
    PENUGASAN_ADD_CONFIG = Object.assign(PENUGASAN_ADD_CONFIG, config);
}

// ============================================
// FORMAT KARYAWAN IN SELECT2
// ============================================
function formatKaryawan(karyawan) {
    if (!karyawan.id) return karyawan.text;
    
    var $option = jQuery(karyawan.element);
    var foto = $option.data('foto');
    var fotoUrl = foto 
        ? PENUGASAN_ADD_CONFIG.baseUrl + 'uploads/karyawan/' + foto 
        : PENUGASAN_ADD_CONFIG.baseUrl + 'assets/img/default-avatar.svg';
    
    return jQuery(
        '<span class="d-flex align-items-center">' +
            '<img src="' + fotoUrl + '" class="img-circle mr-2" ' +
            'style="width:30px;height:30px;object-fit:cover;" ' +
            'onerror="this.src=\'' + PENUGASAN_ADD_CONFIG.baseUrl + 'assets/img/default-avatar.svg\'"> ' +
            '<span>' + karyawan.text + '</span>' +
        '</span>'
    );
}

function formatKaryawanSelection(karyawan) {
    return karyawan.text;
}

// ============================================
// UPDATE JENIS WARNING
// ============================================
function updateJenisWarning() {
    var $ = jQuery;
    var jenis = $('input[name="jenis_penugasan"]:checked').val();
    
    // Hide all warnings first
    $('#warningTetap, #warningMagang, #errorMagangNoTetap, #trainerInfo, #labelMagangRequired').hide();
    $('#tanggalSelesaiHelp').text('Kosongkan jika penugasan tidak ada batas waktu');
    
    // Enable/disable submit based on karyawan availability
    var isDisabled = PENUGASAN_ADD_CONFIG.karyawanTersedia <= 0;
    $('#btnSubmit').prop('disabled', isDisabled);
    
    if (jenis === 'tetap') {
        $('#warningTetap').slideDown();
    } else if (jenis === 'magang') {
        $('#warningMagang').slideDown();
        $('#labelMagangRequired').show();
        $('#tanggalSelesaiHelp').text('Tentukan batas waktu masa magang');
    }
    
    // Validate lapak for magang
    validateLapakForMagang();
}

// ============================================
// VALIDATE LAPAK FOR MAGANG
// ============================================
function validateLapakForMagang() {
    var $ = jQuery;
    var selected = $('#lapak_id').find(':selected');
    var jenis = $('input[name="jenis_penugasan"]:checked').val();
    var hasTetap = selected.data('has-tetap') == '1';
    var hasMagang = selected.data('has-magang') == '1';
    var tetapNama = selected.data('tetap-nama') || '';
    
    // Hide error messages
    $('#errorMagangNoTetap, #trainerInfo').hide();
    
    // Reset submit button state
    var isDisabled = PENUGASAN_ADD_CONFIG.karyawanTersedia <= 0;
    $('#btnSubmit').prop('disabled', isDisabled);
    
    // Exit if no lapak selected
    if (!selected.val()) return;
    
    if (jenis === 'magang') {
        if (!hasTetap) {
            // Lapak belum punya tetap, tidak bisa tambah magang
            $('#errorMagangNoTetap').slideDown();
            $('#warningMagang').hide();
            $('#btnSubmit').prop('disabled', true);
        } else {
            // Show trainer info
            $('#trainerNama').text(tetapNama);
            $('#trainerInfo').slideDown();
            
            // Warn if already has magang
            if (hasMagang && typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'warning',
                    title: 'Sudah Ada Magang',
                    text: 'Lapak ini sudah memiliki magang. Penugasan magang lama akan diakhiri.',
                    confirmButtonColor: '#3085d6'
                });
            }
        }
    } else if (jenis === 'tetap' && hasTetap) {
        // Warn if replacing existing tetap
        $('#warningTetap')
            .html('<i class="fas fa-exclamation-triangle mr-2"></i><strong>Perhatian:</strong> Lapak ini sudah ada karyawan tetap (<strong>' + tetapNama + '</strong>). Penugasan lama akan diakhiri.')
            .slideDown();
    }
}

// ============================================
// HANDLE LAPAK CHANGE
// ============================================
function handleLapakChange() {
    var $ = jQuery;
    var selected = $('#lapak_id').find(':selected');
    var alamat = selected.data('alamat');
    var isActive = selected.data('is-active');
    var hasTetap = selected.data('has-tetap') == '1';
    var hasMagang = selected.data('has-magang') == '1';
    var countTetap = selected.data('count-tetap') || 0;
    var countMagang = selected.data('count-magang') || 0;
    var tetapNama = selected.data('tetap-nama') || '';
    
    if (selected.val()) {
        // Show alamat
        if (alamat) {
            $('#lapakAlamat').text(alamat);
            $('#lapakInfo').show();
        } else {
            $('#lapakInfo').hide();
        }
        
        // Build slot info HTML
        var slotHtml = '<small>';
        if (hasTetap) {
            slotHtml += '<span class="badge badge-success slot-badge mr-1">';
            slotHtml += '<i class="fas fa-user-tie mr-1"></i>' + countTetap + ' Karyawan Tetap';
            if (tetapNama) slotHtml += ': ' + tetapNama;
            slotHtml += '</span>';
        } else {
            slotHtml += '<span class="badge badge-danger slot-badge mr-1">';
            slotHtml += '<i class="fas fa-exclamation mr-1"></i>Belum Ada Karyawan Tetap</span>';
        }
        if (hasMagang) {
            slotHtml += '<span class="badge badge-info slot-badge">';
            slotHtml += '<i class="fas fa-user-graduate mr-1"></i>' + countMagang + ' Magang</span>';
        }
        slotHtml += '</small>';
        $('#lapakSlotInfo').html(slotHtml).show();
        
        // Warn if lapak non-aktif
        if ((isActive == 0 || isActive == '0') && typeof Swal !== 'undefined') {
            Swal.fire({
                icon: 'warning',
                title: 'Lapak Non-Aktif',
                text: 'Lapak yang dipilih sedang tidak aktif.',
                confirmButtonColor: '#3085d6'
            });
        }
    } else {
        $('#lapakInfo, #lapakSlotInfo').hide();
    }
    
    // Re-validate for magang
    validateLapakForMagang();
}

// ============================================
// HANDLE KARYAWAN CHANGE
// ============================================
function handleKaryawanChange() {
    var $ = jQuery;
    var selected = $('#karyawan_id').find(':selected');
    var nik = selected.data('nik');
    var nama = selected.data('nama');
    var divisi = selected.data('divisi');
    var foto = selected.data('foto');
    
    if (nik) {
        // Show divisi info
        $('#karyawanDivisi').text(divisi || '-');
        $('#karyawanInfo').show();
        
        // Show preview
        var fotoUrl = foto 
            ? PENUGASAN_ADD_CONFIG.baseUrl + 'uploads/karyawan/' + foto 
            : PENUGASAN_ADD_CONFIG.baseUrl + 'assets/img/default-avatar.svg';
        
        $('#previewFoto').attr('src', fotoUrl);
        $('#previewNama').text(nama || '-');
        $('#previewNIK').text(nik);
        $('#previewDivisi').text('Divisi: ' + (divisi || '-'));
        $('#karyawanPreview').slideDown();
    } else {
        $('#karyawanInfo').hide();
        $('#karyawanPreview').slideUp();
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
// INITIALIZE SELECT2
// ============================================
function initSelect2($) {
    if (typeof $.fn.select2 !== 'undefined') {
        $('#lapak_id').select2({
            theme: 'bootstrap4',
            placeholder: '-- Pilih Lapak --',
            allowClear: true
        });
        
        $('#karyawan_id').select2({
            theme: 'bootstrap4',
            placeholder: '-- Pilih Karyawan --',
            allowClear: true,
            templateResult: formatKaryawan,
            templateSelection: formatKaryawanSelection
        });
        
        console.log('✓ Select2 initialized');
    }
}

// ============================================
// SETUP EVENT HANDLERS
// ============================================
function setupEventHandlers($) {
    // Jenis penugasan change
    $('input[name="jenis_penugasan"]').on('change', updateJenisWarning);
    
    // Lapak change
    $('#lapak_id').on('change', handleLapakChange);
    
    // Karyawan change
    $('#karyawan_id').on('change', handleKaryawanChange);
    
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
            // Check if no karyawan available
            if (PENUGASAN_ADD_CONFIG.karyawanTersedia <= 0) {
                e.preventDefault();
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'error',
                        title: 'Tidak Ada Karyawan Tersedia',
                        text: 'Semua karyawan sudah ditugaskan.',
                        confirmButtonColor: '#3085d6'
                    });
                }
                return false;
            }
            
            // Validate required fields
            var lapakId = $('#lapak_id').val();
            var karyawanId = $('#karyawan_id').val();
            var jenisPenugasan = $('input[name="jenis_penugasan"]:checked').val();
            var tanggalMulai = $('#tanggal_mulai').val();
            
            if (!lapakId || !karyawanId || !jenisPenugasan || !tanggalMulai) {
                e.preventDefault();
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'error',
                        title: 'Data Belum Lengkap',
                        text: 'Mohon lengkapi semua field wajib!',
                        confirmButtonColor: '#3085d6'
                    });
                }
                return false;
            }
            
            // Validate magang requires tetap
            var selected = $('#lapak_id').find(':selected');
            if (jenisPenugasan === 'magang' && selected.data('has-tetap') != '1') {
                e.preventDefault();
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'error',
                        title: 'Tidak Bisa Menambah Magang',
                        html: 'Lapak belum memiliki karyawan tetap!',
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
// TRIGGER PRESELECT
// ============================================
function triggerPreselect($) {
    if (PENUGASAN_ADD_CONFIG.preselectLapakId) {
        setTimeout(function() {
            $('#lapak_id').trigger('change');
        }, 100);
    }
}

// ============================================
// INITIALIZE PAGE
// ============================================
function initPage() {
    console.log('=== FORM TAMBAH PENUGASAN v2.0 INITIALIZED ===');
    console.log('Karyawan tersedia:', PENUGASAN_ADD_CONFIG.karyawanTersedia);
    
    var $ = jQuery;
    
    // Initialize all components
    initSelect2($);
    setupEventHandlers($);
    setupFormSubmission($);
    setupAutoDismissAlerts($);
    initTooltips($);
    
    // Initial state
    updateJenisWarning();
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