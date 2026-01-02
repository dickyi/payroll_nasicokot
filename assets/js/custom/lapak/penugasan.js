/**
 * ============================================
 * FILE: assets/js/custom/lapak/penugasan.js
 * JavaScript untuk halaman Penugasan Karyawan ke Lapak
 * VERSION: 2.0
 * ============================================
 * 
 * FEATURES:
 * - DataTable initialization with Indonesian language
 * - Select2 for filter dropdown
 * - Tooltip initialization
 * - End assignment confirmation with SweetAlert2
 * - Delete confirmation with SweetAlert2
 * - Auto-dismiss alerts
 * - Auto-expand filter if has active filter
 * - Wait for jQuery pattern
 * ============================================
 */

// ============================================
// GLOBAL CONFIG (set from PHP)
// ============================================
var PENUGASAN_CONFIG = {
    baseUrl: '',
    csrfName: '',
    csrfHash: '',
    totalUnknown: 0
};

// ============================================
// SET CONFIG FROM PHP
// ============================================
function setPenugasanConfig(config) {
    PENUGASAN_CONFIG = Object.assign(PENUGASAN_CONFIG, config);
}

// ============================================
// AKHIRI PENUGASAN
// ============================================
function akhiriPenugasan(id, namaKaryawan, namaLapak, jenis) {
    if (typeof Swal === 'undefined') {
        if (confirm('Akhiri penugasan ' + namaKaryawan + ' di ' + namaLapak + '?')) {
            window.location.href = PENUGASAN_CONFIG.baseUrl + 'lapak/penugasan_end/' + id;
        }
        return;
    }
    
    var jenisLabel = jenis == 'magang' ? 'Magang' : (jenis == 'tetap' ? 'Tetap' : 'Tidak Valid');
    var badgeClass = jenis == 'magang' ? 'info' : (jenis == 'tetap' ? 'success' : 'warning');
    
    var warningText = jenis == 'tetap' 
        ? '<div class="alert alert-warning text-left mt-3"><small><i class="fas fa-exclamation-triangle mr-1"></i><strong>Perhatian:</strong> Mengakhiri karyawan tetap akan membuat lapak ini tidak memiliki pengelola!</small></div>'
        : '<p class="text-muted small mt-3"><i class="fas fa-info-circle mr-1"></i>Masa training karyawan magang akan diakhiri.</p>';
    
    Swal.fire({
        title: 'Akhiri Penugasan',
        html: '\
            <div class="text-center mb-3">\
                <i class="fas fa-user-times fa-4x text-info mb-3"></i>\
            </div>\
            <p>Anda akan mengakhiri penugasan:</p>\
            <div class="alert alert-light text-left">\
                <strong><i class="fas fa-user mr-2"></i>Karyawan:</strong> ' + namaKaryawan + '<br>\
                <strong><i class="fas fa-store mr-2"></i>Lapak:</strong> ' + namaLapak + '<br>\
                <strong><i class="fas fa-tag mr-2"></i>Jenis:</strong> <span class="badge badge-' + badgeClass + '">' + jenisLabel + '</span>\
            </div>' + warningText,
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
            window.location.href = PENUGASAN_CONFIG.baseUrl + 'lapak/penugasan_end/' + id;
        }
    });
}

// ============================================
// HAPUS PENUGASAN
// ============================================
function hapusPenugasan(id, namaKaryawan, jenis) {
    if (typeof Swal === 'undefined') {
        if (confirm('Hapus penugasan ' + namaKaryawan + '?')) {
            window.location.href = PENUGASAN_CONFIG.baseUrl + 'lapak/penugasan_delete/' + id;
        }
        return;
    }
    
    var jenisLabel = jenis == 'magang' ? 'Magang' : (jenis == 'tetap' ? 'Tetap' : 'Tidak Valid');
    
    Swal.fire({
        title: 'Hapus Penugasan',
        html: '\
            <div class="text-center mb-3">\
                <i class="fas fa-trash-alt fa-4x text-danger mb-3"></i>\
            </div>\
            <p>Anda akan menghapus penugasan:</p>\
            <h5 class="text-danger"><strong>' + namaKaryawan + '</strong></h5>\
            <p class="text-muted">(' + jenisLabel + ')</p>\
            <div class="alert alert-danger text-left mt-3">\
                <small>\
                    <i class="fas fa-exclamation-triangle mr-1"></i>\
                    <strong>Peringatan:</strong> Data akan dihapus permanen!\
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
            window.location.href = PENUGASAN_CONFIG.baseUrl + 'lapak/penugasan_delete/' + id;
        }
    });
}

// ============================================
// INITIALIZE TOOLTIPS
// ============================================
function initTooltips($) {
    $('[data-toggle="tooltip"]').tooltip();
    console.log('✓ Tooltips initialized');
}

// ============================================
// INITIALIZE SELECT2
// ============================================
function initSelect2($) {
    if (typeof $.fn.select2 !== 'undefined') {
        $('.select2').select2({
            theme: 'bootstrap4',
            placeholder: '-- Pilih --',
            allowClear: true
        });
        console.log('✓ Select2 initialized');
    }
}

// ============================================
// INITIALIZE DATATABLE
// ============================================
function initDataTable($) {
    if (typeof $.fn.DataTable === 'undefined') {
        console.log('DataTable not available');
        return;
    }
    
    // Destroy existing instance if exists
    if ($.fn.DataTable.isDataTable('#penugasanTable')) {
        $('#penugasanTable').DataTable().destroy();
    }
    
    $('#penugasanTable').DataTable({
        "responsive": true,
        "lengthChange": true,
        "autoWidth": false,
        "pageLength": 25,
        "lengthMenu": [[10, 25, 50, -1], [10, 25, 50, "Semua"]],
        "language": {
            "processing": '<i class="fas fa-spinner fa-spin"></i> Memproses...',
            "lengthMenu": "Tampilkan _MENU_",
            "zeroRecords": '<div class="text-center py-3"><i class="fas fa-search fa-2x text-muted mb-2"></i><br>Tidak ada data</div>',
            "info": "_START_-_END_ dari _TOTAL_",
            "infoEmpty": "Tidak ada data",
            "infoFiltered": "(dari _MAX_ total)",
            "search": '<i class="fas fa-search"></i>',
            "searchPlaceholder": "Cari...",
            "paginate": {
                "first": '<i class="fas fa-angle-double-left"></i>',
                "last": '<i class="fas fa-angle-double-right"></i>',
                "next": '<i class="fas fa-angle-right"></i>',
                "previous": '<i class="fas fa-angle-left"></i>'
            }
        },
        "columnDefs": [
            { 
                "orderable": false, 
                "targets": [0, 7]
            },
            {
                "className": "text-center",
                "targets": [0, 3, 6, 7]
            }
        ],
        "order": [[3, 'asc'], [4, 'desc']]
    });
    
    console.log('✓ DataTable initialized');
}

// ============================================
// SETUP AUTO-DISMISS ALERTS
// ============================================
function setupAutoDismissAlerts($) {
    setTimeout(function() {
        $('.alert-dismissible:not(.alert-danger):not(.alert-warning)').fadeOut('slow', function() {
            $(this).remove();
        });
    }, 5000);
    console.log('✓ Auto-dismiss alerts setup');
}

// ============================================
// SETUP AUTO-EXPAND FILTER
// ============================================
function setupAutoExpandFilter($) {
    var hasFilter = false;
    $('#filterForm select').each(function() {
        if ($(this).val() !== '') {
            hasFilter = true;
        }
    });
    
    if (hasFilter) {
        var $collapsedCard = $('.collapsed-card').first();
        $collapsedCard.removeClass('collapsed-card');
        $collapsedCard.find('.card-body').show();
        $collapsedCard.find('.btn-tool i').removeClass('fa-plus').addClass('fa-minus');
        console.log('✓ Filter card expanded (has active filter)');
    }
}

// ============================================
// INITIALIZE PAGE
// ============================================
function initPage() {
    console.log('=== PENUGASAN PAGE v2.0 INITIALIZED ===');
    console.log('Total Unknown Jenis:', PENUGASAN_CONFIG.totalUnknown);
    
    var $ = jQuery;
    
    // Initialize all components
    initTooltips($);
    initSelect2($);
    initDataTable($);
    setupAutoDismissAlerts($);
    setupAutoExpandFilter($);
    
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