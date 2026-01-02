/**
 * ============================================
 * FILE: assets/js/custom/lapak/index.js
 * JavaScript untuk halaman Data Lapak Penjualan
 * VERSION: 2.0
 * ============================================
 * 
 * FEATURES:
 * - Delete/Deactivate lapak with SweetAlert2
 * - Show BBM info modal via AJAX
 * - DataTable initialization
 * - Tooltip initialization
 * - Auto-dismiss alerts
 * - Filter card expansion
 * - Wait for jQuery pattern
 * ============================================
 */

// ============================================
// GLOBAL CONFIG (set from PHP)
// ============================================
var LAPAK_CONFIG = {
    baseUrl: '',
    csrfName: '',
    csrfHash: ''
};

// ============================================
// SET CONFIG FROM PHP
// ============================================
function setLapakConfig(config) {
    LAPAK_CONFIG = Object.assign(LAPAK_CONFIG, config);
}

// ============================================
// DELETE/DEACTIVATE LAPAK
// ============================================
function hapusLapak(id, nama) {
    if (typeof Swal === 'undefined') {
        if (confirm('Anda yakin ingin menonaktifkan lapak: ' + nama + '?')) {
            window.location.href = LAPAK_CONFIG.baseUrl + 'lapak/delete/' + id;
        }
        return;
    }
    
    Swal.fire({
        title: 'Konfirmasi Nonaktifkan Lapak',
        html: '\
            <div class="text-center mb-3">\
                <i class="fas fa-store-slash fa-4x text-danger mb-3"></i>\
            </div>\
            <p>Anda akan menonaktifkan lapak:</p>\
            <h5 class="text-danger mb-3"><strong>' + nama + '</strong></h5>\
            <div class="alert alert-warning text-left">\
                <small>\
                    <i class="fas fa-exclamation-triangle mr-1"></i>\
                    <strong>Perhatian:</strong>\
                    <ul class="mb-0 mt-2 pl-3">\
                        <li>Lapak akan dinonaktifkan (tidak dihapus permanen)</li>\
                        <li>Data omset, BBM, dan penugasan tetap tersimpan</li>\
                        <li>Lapak bisa diaktifkan kembali melalui menu Edit</li>\
                    </ul>\
                </small>\
            </div>\
        ',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc3545',
        cancelButtonColor: '#6c757d',
        confirmButtonText: '<i class="fas fa-power-off mr-1"></i>Ya, Nonaktifkan!',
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
                title: 'Memproses...',
                text: 'Mohon tunggu sebentar',
                allowOutsideClick: false,
                allowEscapeKey: false,
                didOpen: function() {
                    Swal.showLoading();
                }
            });
            
            window.location.href = LAPAK_CONFIG.baseUrl + 'lapak/delete/' + id;
        }
    });
}

// ============================================
// SHOW BBM INFO MODAL
// ============================================
function showBBMInfo(lapakId) {
    var $ = jQuery;
    
    $('#bbmInfoModal').modal('show');
    $('#bbmInfoContent').html('<div class="text-center py-4"><i class="fas fa-spinner fa-spin fa-2x"></i><p class="mt-2">Memuat data...</p></div>');
    
    $.ajax({
        url: LAPAK_CONFIG.baseUrl + 'lapak/ajax_get_info_bensin/' + lapakId,
        type: 'GET',
        dataType: 'json',
        success: function(response) {
            if (response.status === 'success') {
                var data = response.data;
                var html = '\
                    <div class="row">\
                        <div class="col-md-6">\
                            <table class="table table-sm table-bordered">\
                                <tr><th colspan="2" class="bg-light">Data KM</th></tr>\
                                <tr><td>KM Awal</td><td class="text-right">' + parseFloat(data.km_awal).toLocaleString('id-ID') + ' km</td></tr>\
                                <tr><td>KM Akhir</td><td class="text-right">' + parseFloat(data.km_akhir).toLocaleString('id-ID') + ' km</td></tr>\
                                <tr><td><strong>Total KM</strong></td><td class="text-right"><strong>' + parseFloat(data.total_km).toLocaleString('id-ID') + ' km</strong></td></tr>\
                            </table>\
                        </div>\
                        <div class="col-md-6">\
                            <table class="table table-sm table-bordered">\
                                <tr><th colspan="2" class="bg-light">Perhitungan BBM</th></tr>\
                                <tr><td>Efisiensi</td><td class="text-right">' + data.km_per_liter + ' km/liter</td></tr>\
                                <tr><td>BBM Keluar/Hari</td><td class="text-right">' + parseFloat(data.bbm_keluar_harian).toFixed(3) + ' liter</td></tr>\
                                <tr><td>Harga Bensin</td><td class="text-right">Rp ' + parseInt(data.harga_bensin_per_liter).toLocaleString('id-ID') + '/L</td></tr>\
                            </table>\
                        </div>\
                    </div>\
                    <div class="row mt-3">\
                        <div class="col-12">\
                            <div class="alert alert-success mb-0">\
                                <div class="row text-center">\
                                    <div class="col-6">\
                                        <h5 class="mb-0">Rp ' + parseInt(data.bbm_harian).toLocaleString('id-ID') + '</h5>\
                                        <small>BBM per Hari</small>\
                                    </div>\
                                    <div class="col-6">\
                                        <h4 class="mb-0"><strong>Rp ' + parseInt(data.uang_bensin_bulanan).toLocaleString('id-ID') + '</strong></h4>\
                                        <small>BBM per Bulan (30 hari)</small>\
                                    </div>\
                                </div>\
                            </div>\
                        </div>\
                    </div>\
                ';
                $('#bbmInfoContent').html(html);
            } else {
                $('#bbmInfoContent').html('<div class="alert alert-danger">' + response.message + '</div>');
            }
        },
        error: function() {
            $('#bbmInfoContent').html('<div class="alert alert-danger">Gagal memuat data BBM</div>');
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
// INITIALIZE DATATABLE
// ============================================
function initDataTable($) {
    if (!$.fn.DataTable) {
        console.log('DataTable plugin not available');
        return;
    }
    
    if ($.fn.DataTable.isDataTable('#lapakTable')) {
        $('#lapakTable').DataTable().destroy();
    }
    
    var table = $('#lapakTable').DataTable({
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
                "targets": [0, 1, 9] // No, Foto, Aksi
            },
            {
                "className": "text-center",
                "targets": [0, 1, 7, 8, 9]
            }
        ],
        "order": [[3, 'asc']], // Default sort by nama
        "dom": '<"row"<"col-sm-12 col-md-6"l><"col-sm-12 col-md-6"f>>' +
               '<"row"<"col-sm-12"tr>>' +
               '<"row"<"col-sm-12 col-md-5"i><"col-sm-12 col-md-7"p>>',
        "initComplete": function() {
            console.log('✓ DataTable initialized');
        }
    });
    
    return table;
}

// ============================================
// AUTO-DISMISS ALERTS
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
// EXPAND FILTER IF HAS VALUE
// ============================================
function setupFilterExpansion($) {
    var hasFilter = false;
    $('#filterForm select, #filterForm input').each(function() {
        if ($(this).val() != '') {
            hasFilter = true;
        }
    });
    
    if (hasFilter) {
        var $card = $('.collapsed-card');
        $card.removeClass('collapsed-card');
        $card.find('.card-body').show();
        $card.find('.btn-tool i').removeClass('fa-plus').addClass('fa-minus');
        console.log('✓ Filter card expanded');
    }
}

// ============================================
// SETUP BBM INFO CLICK HANDLER
// ============================================
function setupBBMInfoHandler($) {
    $(document).on('click', '.bbm-info-trigger', function() {
        var lapakId = $(this).data('lapak-id');
        showBBMInfo(lapakId);
    });
    console.log('✓ BBM info handler setup');
}

// ============================================
// INITIALIZE PAGE
// ============================================
function initPage() {
    console.log('=== LAPAK INDEX v2.0 INITIALIZED ===');
    
    var $ = jQuery;
    
    // Initialize all components
    initTooltips($);
    initDataTable($);
    setupAutoDismissAlerts($);
    setupFilterExpansion($);
    setupBBMInfoHandler($);
    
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