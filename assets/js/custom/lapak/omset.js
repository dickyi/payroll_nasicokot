/**
 * ============================================
 * FILE: assets/js/custom/lapak/omset.js
 * JavaScript untuk halaman Data Omset Lapak
 * VERSION: 2.0
 * ============================================
 * 
 * FEATURES:
 * - DataTable initialization with Indonesian language
 * - Select2 for filter dropdown
 * - Tooltip initialization
 * - Delete confirmation with SweetAlert2
 * - Auto-dismiss alerts
 * - Wait for jQuery pattern
 * ============================================
 */

// ============================================
// GLOBAL CONFIG (set from PHP)
// ============================================
var OMSET_CONFIG = {
    baseUrl: '',
    csrfName: '',
    csrfHash: ''
};

// ============================================
// SET CONFIG FROM PHP
// ============================================
function setOmsetConfig(config) {
    OMSET_CONFIG = Object.assign(OMSET_CONFIG, config);
}

// ============================================
// HAPUS OMSET
// ============================================
function hapusOmset(id, tanggal, lapak) {
    if (typeof Swal === 'undefined') {
        if (confirm('Hapus data omset tanggal ' + tanggal + ' lapak ' + lapak + '?')) {
            window.location.href = OMSET_CONFIG.baseUrl + 'lapak/omset_delete/' + id;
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
            window.location.href = OMSET_CONFIG.baseUrl + 'lapak/omset_delete/' + id;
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
    if ($.fn.DataTable.isDataTable('#omsetTable')) {
        $('#omsetTable').DataTable().destroy();
    }
    
    $('#omsetTable').DataTable({
        "responsive": true,
        "lengthChange": true,
        "autoWidth": false,
        "processing": true,
        "pageLength": 25,
        "lengthMenu": [[10, 25, 50, 100, -1], [10, 25, 50, 100, "Semua"]],
        "language": {
            "processing": '<i class="fas fa-spinner fa-spin"></i> Memproses...',
            "lengthMenu": "Tampilkan _MENU_ data",
            "zeroRecords": '<div class="text-center py-3"><i class="fas fa-search fa-2x text-muted mb-2"></i><br>Data tidak ditemukan</div>',
            "info": "Menampilkan _START_ - _END_ dari _TOTAL_ data",
            "infoEmpty": "Tidak ada data",
            "infoFiltered": "(disaring dari _MAX_ total data)",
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
                "targets": [0, 7, 8]
            },
            {
                "className": "text-center",
                "targets": [0, 5, 7, 8]
            }
        ],
        "order": [[1, 'desc']]
    });
    
    console.log('✓ DataTable initialized');
}

// ============================================
// SETUP AUTO-DISMISS ALERTS
// ============================================
function setupAutoDismissAlerts($) {
    setTimeout(function() {
        $('.alert-dismissible:not(.alert-info)').fadeOut('slow', function() {
            $(this).remove();
        });
    }, 5000);
    console.log('✓ Auto-dismiss alerts setup');
}

// ============================================
// INITIALIZE PAGE
// ============================================
function initPage() {
    console.log('=== OMSET PAGE v2.0 INITIALIZED ===');
    
    var $ = jQuery;
    
    // Initialize all components
    initTooltips($);
    initSelect2($);
    initDataTable($);
    setupAutoDismissAlerts($);
    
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