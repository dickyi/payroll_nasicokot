/**
 * Kehadiran Edit Page Scripts
 * Path: assets/js/custom/kehadiran/edit.js
 * Version: 2.1 - Wait for jQuery
 * 
 * CHANGELOG v2.1:
 * - Fixed: Wait for jQuery before initialization
 * - All functions in global scope
 */

// ============================================
// GLOBAL CONFIGURATION
// ============================================
var KehadiranEditConfig = {
    baseUrl: '',
    csrfName: '',
    csrfHash: '',
    kehadiranId: 0,
    karyawanId: 0,
    currentLapakId: null
};

// ============================================
// UTILITY FUNCTIONS (Global)
// ============================================
function formatNumberEdit(num) {
    return new Intl.NumberFormat('id-ID').format(num || 0);
}

function parseNumberEdit(str) {
    if (!str) return 0;
    return parseInt(str.toString().replace(/[^0-9]/g, ''), 10) || 0;
}

function escapeHtmlEdit(text) {
    if (!text) return '';
    var div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function showToastEdit(type, message) {
    if (typeof Swal !== 'undefined') {
        Swal.fire({
            icon: type,
            title: message,
            toast: true,
            position: 'top-end',
            showConfirmButton: false,
            timer: 3000,
            timerProgressBar: true
        });
    } else if (typeof toastr !== 'undefined') {
        toastr[type](message);
    } else {
        alert(message);
    }
}

function showLoadingEdit(element, show) {
    if (typeof jQuery === 'undefined') return;
    var $ = jQuery;
    
    var $el = $(element);
    if (show) {
        $el.addClass('btn-loading').prop('disabled', true);
        if ($el.is('button')) {
            $el.data('original-html', $el.html());
            $el.html('<i class="fas fa-spinner fa-spin"></i> Loading...');
        }
    } else {
        $el.removeClass('btn-loading').prop('disabled', false);
        if ($el.is('button') && $el.data('original-html')) {
            $el.html($el.data('original-html'));
        }
    }
}

// ============================================
// UI FUNCTIONS (Global)
// ============================================
function initSelect2Edit() {
    if (typeof jQuery === 'undefined') return;
    var $ = jQuery;
    
    if ($.fn.select2) {
        $('#lapak_id').select2({
            theme: 'bootstrap4',
            placeholder: '-- Gunakan Lapak Default --',
            allowClear: true,
            width: '100%'
        });
        console.log('✓ Select2 initialized');
    }
}

function showSectionKerjaEdit(show) {
    if (typeof jQuery === 'undefined') return;
    var $ = jQuery;
    
    if (show) {
        $('#sectionKerja').slideDown(300);
    } else {
        $('#sectionKerja').slideUp(300);
    }
}

function highlightSelectedLapakEdit(lapakId) {
    if (typeof jQuery === 'undefined') return;
    var $ = jQuery;
    
    $('#tableLapakKaryawan tbody tr').removeClass('selected');
    if (lapakId) {
        $('#tableLapakKaryawan tbody tr').each(function() {
            var btnOnclick = $(this).find('.btn-pilih-lapak').attr('onclick');
            if (btnOnclick && btnOnclick.indexOf(lapakId) > -1) {
                $(this).addClass('selected');
            }
        });
    }
}

// ============================================
// EVENT HANDLER FUNCTIONS (Global)
// ============================================
function onStatusChangeEdit() {
    if (typeof jQuery === 'undefined') return;
    var $ = jQuery;
    
    var status = $('input[name="status"]:checked').val();
    
    if (status === 'kerja') {
        showSectionKerjaEdit(true);
    } else {
        showSectionKerjaEdit(false);
        $('#omset_harian').val('0');
        $('#target_penjualan').val('0');
    }
}

function onOmsetInputEdit() {
    var input = document.getElementById('omset_harian');
    if (!input) return;
    var value = input.value.replace(/[^0-9]/g, '');
    input.value = value ? formatNumberEdit(parseInt(value, 10)) : '';
}

function onKeteranganInputEdit() {
    if (typeof jQuery === 'undefined') return;
    var $ = jQuery;
    var length = $('#keterangan').val().length;
    $('#keteranganCount').text(length);
}

function onLapakChangeEdit() {
    if (typeof jQuery === 'undefined') return;
    var $ = jQuery;
    var lapakId = $('#lapak_id').val();
    highlightSelectedLapakEdit(lapakId);
}

function onFormSubmitEdit(e) {
    if (typeof jQuery === 'undefined') return true;
    var $ = jQuery;
    
    var status = $('input[name="status"]:checked').val();
    
    if (!status) {
        e.preventDefault();
        showToastEdit('error', 'Pilih status kehadiran!');
        return false;
    }
    
    // Clean omset value before submit
    var omsetRaw = $('#omset_harian').val();
    if (omsetRaw) {
        $('#omset_harian').val(parseNumberEdit(omsetRaw));
    }
    
    // Confirm before submit
    if (typeof Swal !== 'undefined') {
        e.preventDefault();
        
        Swal.fire({
            title: 'Konfirmasi Update',
            text: 'Apakah Anda yakin ingin mengupdate data kehadiran ini?',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#ffc107',
            confirmButtonText: '<i class="fas fa-save"></i> Ya, Update!',
            cancelButtonText: 'Batal'
        }).then(function(result) {
            if (result.isConfirmed) {
                showLoadingEdit('#btnSubmit', true);
                document.getElementById('formKehadiran').submit();
            }
        });
        
        return false;
    }
    
    // Fallback confirmation
    if (!confirm('Apakah Anda yakin ingin mengupdate data kehadiran ini?')) {
        e.preventDefault();
        return false;
    }
    
    showLoadingEdit('#btnSubmit', true);
    return true;
}

// ============================================
// PUBLIC FUNCTIONS (Global - for onclick)
// ============================================
function pilihLapak(lapakId) {
    if (typeof jQuery === 'undefined') return;
    var $ = jQuery;
    
    $('#lapak_id').val(lapakId);
    if ($.fn.select2) {
        $('#lapak_id').trigger('change.select2');
    }
    highlightSelectedLapakEdit(lapakId);
    showToastEdit('success', 'Lapak berhasil dipilih!');
}

function confirmDelete(id) {
    if (typeof Swal !== 'undefined') {
        Swal.fire({
            title: 'Konfirmasi Hapus',
            text: 'Apakah Anda yakin ingin menghapus data kehadiran ini?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc3545',
            confirmButtonText: '<i class="fas fa-trash"></i> Ya, Hapus!',
            cancelButtonText: 'Batal'
        }).then(function(result) {
            if (result.isConfirmed) {
                window.location.href = KehadiranEditConfig.baseUrl + 'kehadiran/delete/' + id;
            }
        });
    } else {
        if (confirm('Apakah Anda yakin ingin menghapus data kehadiran ini?')) {
            window.location.href = KehadiranEditConfig.baseUrl + 'kehadiran/delete/' + id;
        }
    }
}

// ============================================
// PUBLIC API
// ============================================
var KehadiranEdit = {
    init: function(config) {
        console.log('=== KehadiranEdit.init() called ===');
        KehadiranEditConfig.baseUrl = config.baseUrl || '';
        KehadiranEditConfig.csrfName = config.csrfName || '';
        KehadiranEditConfig.csrfHash = config.csrfHash || '';
        KehadiranEditConfig.kehadiranId = config.kehadiranId || 0;
        KehadiranEditConfig.karyawanId = config.karyawanId || 0;
        KehadiranEditConfig.currentLapakId = config.currentLapakId || null;
        console.log('Config:', KehadiranEditConfig);
    },
    
    pilihLapak: pilihLapak,
    confirmDelete: confirmDelete
};

// ============================================
// MAIN INITIALIZATION
// ============================================
function initKehadiranEditPage() {
    console.log('=== initKehadiranEditPage() called ===');
    
    var $ = jQuery;
    
    // Initialize Select2
    initSelect2Edit();
    
    // Bind events
    $('input[name="status"]').on('change', onStatusChangeEdit);
    $('#omset_harian').on('input', onOmsetInputEdit);
    $('#keterangan').on('input', onKeteranganInputEdit);
    $('#lapak_id').on('change', onLapakChangeEdit);
    $('#formKehadiran').on('submit', onFormSubmitEdit);
    
    // Initialize current status display
    var currentStatus = $('input[name="status"]:checked').val();
    if (currentStatus === 'kerja') {
        $('#sectionKerja').show();
    }
    
    // Highlight selected lapak
    if (KehadiranEditConfig.currentLapakId) {
        highlightSelectedLapakEdit(KehadiranEditConfig.currentLapakId);
    }
    
    // Format initial omset value
    var initialOmset = $('#omset_harian').val();
    if (initialOmset) {
        $('#omset_harian').val(formatNumberEdit(parseNumberEdit(initialOmset)));
    }
    
    // Auto-dismiss alerts
    setTimeout(function() {
        $('.alert-success, .alert-danger').fadeOut('slow');
    }, 5000);
    
    console.log('=== Kehadiran Edit v2.1 Ready ===');
    console.log('Kehadiran ID:', KehadiranEditConfig.kehadiranId);
    console.log('Karyawan ID:', KehadiranEditConfig.karyawanId);
}

// ============================================
// WAIT FOR JQUERY THEN INIT
// ============================================
function waitForJQueryKehadiranEdit() {
    if (typeof jQuery !== 'undefined') {
        jQuery(document).ready(function() {
            initKehadiranEditPage();
        });
    } else {
        console.log('Waiting for jQuery...');
        setTimeout(waitForJQueryKehadiranEdit, 100);
    }
}

// Start waiting for jQuery
waitForJQueryKehadiranEdit();