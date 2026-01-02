/**
 * Karyawan Index Page Scripts
 * Path: assets/js/custom/karyawan/index.js
 * Version: 2.4 - Wait for jQuery
 */

// ============================================
// GLOBAL CONFIGURATION
// ============================================
var KaryawanIndexConfig = {
    baseUrl: '',
    defaultAvatar: 'assets/img/default-avatar.png'
};

// ============================================
// UTILITY FUNCTIONS
// ============================================
function formatWhatsApp(phone) {
    phone = phone.replace(/\D/g, '');
    if (phone.startsWith('0')) {
        phone = '62' + phone.substring(1);
    }
    return phone;
}

function showLoading(title, text) {
    if (typeof Swal !== 'undefined') {
        Swal.fire({
            title: title || 'Memproses...',
            text: text || 'Mohon tunggu sebentar',
            allowOutsideClick: false,
            allowEscapeKey: false,
            didOpen: function() {
                Swal.showLoading();
            }
        });
    }
}

// ============================================
// DELETE KARYAWAN FUNCTION (Global)
// ============================================
function hapusKaryawan(id, nama) {
    if (typeof Swal === 'undefined') {
        if (confirm('Apakah Anda yakin ingin menghapus karyawan ' + nama + '?')) {
            window.location.href = KaryawanIndexConfig.baseUrl + 'karyawan/delete/' + id;
        }
        return;
    }
    
    Swal.fire({
        title: 'Konfirmasi Hapus',
        html: '<div class="text-center mb-3">' +
                '<i class="fas fa-user-times fa-4x text-danger mb-3"></i>' +
              '</div>' +
              '<p>Anda akan menghapus karyawan:</p>' +
              '<h5 class="text-danger mb-3"><strong>' + nama + '</strong></h5>' +
              '<div class="alert alert-warning text-left">' +
                '<small>' +
                  '<i class="fas fa-exclamation-triangle mr-1"></i>' +
                  '<strong>Perhatian:</strong>' +
                  '<ul class="mb-0 mt-2 pl-3">' +
                    '<li>Data karyawan akan di-nonaktifkan</li>' +
                    '<li>Data kehadiran tetap tersimpan</li>' +
                    '<li>Data penggajian tetap tersimpan</li>' +
                    '<li>Penugasan lapak akan dinonaktifkan</li>' +
                  '</ul>' +
                '</small>' +
              '</div>',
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
            showLoading('Menghapus data...', 'Mohon tunggu sebentar');
            window.location.href = KaryawanIndexConfig.baseUrl + 'karyawan/delete/' + id;
        }
    });
}

// ============================================
// TOGGLE STATUS FUNCTION (Global)
// ============================================
function toggleStatus(id, nama, currentStatus) {
    var newStatus = (currentStatus == 'aktif') ? 'non-aktif' : 'aktif';
    var actionText = (currentStatus == 'aktif') ? 'menonaktifkan' : 'mengaktifkan';
    var iconClass = (currentStatus == 'aktif') ? 'fa-user-slash text-warning' : 'fa-user-check text-success';
    
    if (typeof Swal === 'undefined') {
        if (confirm('Apakah Anda yakin ingin ' + actionText + ' karyawan ' + nama + '?')) {
            window.location.href = KaryawanIndexConfig.baseUrl + 'karyawan/toggle_status/' + id;
        }
        return;
    }
    
    Swal.fire({
        title: 'Konfirmasi Ubah Status',
        html: '<div class="text-center mb-3">' +
                '<i class="fas ' + iconClass + ' fa-4x mb-3"></i>' +
              '</div>' +
              '<p>Anda akan <strong>' + actionText + '</strong> karyawan:</p>' +
              '<h5 class="mb-3"><strong>' + nama + '</strong></h5>',
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: (currentStatus == 'aktif') ? '#ffc107' : '#28a745',
        cancelButtonColor: '#6c757d',
        confirmButtonText: '<i class="fas fa-check mr-1"></i>Ya, Ubah!',
        cancelButtonText: '<i class="fas fa-times mr-1"></i>Batal',
        customClass: {
            confirmButton: 'btn btn-' + ((currentStatus == 'aktif') ? 'warning' : 'success'),
            cancelButton: 'btn btn-secondary'
        },
        buttonsStyling: false,
        reverseButtons: true
    }).then(function(result) {
        if (result.isConfirmed) {
            showLoading('Memproses...', 'Mohon tunggu sebentar');
            window.location.href = KaryawanIndexConfig.baseUrl + 'karyawan/toggle_status/' + id;
        }
    });
}

// ============================================
// PUBLIC API
// ============================================
var KaryawanIndex = {
    init: function(config) {
        console.log('=== KaryawanIndex.init() called ===');
        KaryawanIndexConfig.baseUrl = config.baseUrl || '';
        KaryawanIndexConfig.defaultAvatar = config.defaultAvatar || 'assets/img/default-avatar.png';
        console.log('Config:', KaryawanIndexConfig);
    },
    
    getConfig: function() {
        return KaryawanIndexConfig;
    },
    
    refreshTable: function() {
        if (typeof jQuery !== 'undefined' && jQuery.fn.DataTable && jQuery.fn.DataTable.isDataTable('#karyawanTable')) {
            jQuery('#karyawanTable').DataTable().ajax.reload();
        }
    }
};

// ============================================
// INIT FUNCTION - Called when jQuery is ready
// ============================================
function initKaryawanIndexPage() {
    console.log('=== initKaryawanIndexPage() called ===');
    
    var $ = jQuery;
    
    // ========================================
    // INIT TOOLTIPS
    // ========================================
    if ($.fn.tooltip) {
        $('[data-toggle="tooltip"]').tooltip({
            html: true
        });
        console.log('✓ Tooltips initialized');
    }
    
    // ========================================
    // INIT SELECT2
    // ========================================
    if ($.fn.select2) {
        $('.select2').select2({
            theme: 'bootstrap4',
            placeholder: '-- Pilih --',
            allowClear: true
        });
        console.log('✓ Select2 initialized');
    }
    
    // ========================================
    // INIT DATATABLE
    // ========================================
    if ($.fn.DataTable) {
        // Destroy existing if any
        if ($.fn.DataTable.isDataTable('#karyawanTable')) {
            $('#karyawanTable').DataTable().destroy();
        }
        
        $('#karyawanTable').DataTable({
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
                    "targets": [0, 1, 10] // No, Foto, Aksi tidak bisa disort
                },
                {
                    "className": "text-center",
                    "targets": [0, 1, 8, 9, 10]
                },
                {
                    "className": "text-right",
                    "targets": [6] // Uang bensin
                }
            ],
            "order": [[3, 'asc']], // Default sort by nama
            "dom": '<"row"<"col-sm-12 col-md-6"l><"col-sm-12 col-md-6"f>>' +
                   '<"row"<"col-sm-12"tr>>' +
                   '<"row"<"col-sm-12 col-md-5"i><"col-sm-12 col-md-7"p>>'
        });
        console.log('✓ DataTable initialized');
    }
    
    // ========================================
    // AUTO-DISMISS ALERTS
    // ========================================
    setTimeout(function() {
        $('.alert-dismissible').fadeOut('slow', function() {
            $(this).remove();
        });
    }, 5000);
    
    // ========================================
    // IMAGE ERROR HANDLER
    // ========================================
    $('img').on('error', function() {
        $(this).attr('src', KaryawanIndexConfig.baseUrl + KaryawanIndexConfig.defaultAvatar);
    });
    
    // ========================================
    // INFO BOX CLICK HANDLER (Quick Filter)
    // ========================================
    $('.info-box').css('cursor', 'pointer').on('click', function() {
        var text = $(this).find('.info-box-text').text().toLowerCase();
        var filterValue = '';
        
        if (text.includes('tetap')) {
            filterValue = 'tetap';
        } else if (text.includes('kontrak')) {
            filterValue = 'kontrak';
        } else if (text.includes('magang')) {
            filterValue = 'magang';
        }
        
        if (filterValue) {
            window.location.href = KaryawanIndexConfig.baseUrl + 'karyawan?status=aktif&status_karyawan=' + filterValue;
        }
    });
    
    console.log('=== Karyawan Index Page v2.4 Ready ===');
}

// ============================================
// WAIT FOR JQUERY THEN INIT
// ============================================
function waitForJQueryIndex() {
    if (typeof jQuery !== 'undefined') {
        jQuery(document).ready(function() {
            initKaryawanIndexPage();
        });
    } else {
        console.log('Waiting for jQuery...');
        setTimeout(waitForJQueryIndex, 100);
    }
}

// Mulai tunggu jQuery
waitForJQueryIndex();