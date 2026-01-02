/**
 * Karyawan Detail Page Scripts
 * Path: assets/js/custom/karyawan/detail.js
 * Version: 2.4.1 - Wait for jQuery
 */

// ============================================
// GLOBAL CONFIGURATION
// ============================================
var KaryawanDetailConfig = {
    baseUrl: '',
    csrfName: '',
    csrfHash: '',
    karyawanId: 0,
    divisiId: 0,
    uangBensinDisplay: 0,
    uangBensinSource: '',
    uangBersihAlatDisplay: 0
};

// ============================================
// UTILITY FUNCTIONS (Global)
// ============================================
function formatRupiah(angka) {
    if (!angka || angka === 0) return 'Rp 0';
    return 'Rp ' + parseInt(angka).toLocaleString('id-ID');
}

function showToastKaryawanDetail(type, message) {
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

// ============================================
// CONFIRM DELETE FUNCTION (Global)
// ============================================
function confirmDelete(id, nama) {
    if (typeof Swal === 'undefined') {
        if (confirm('Yakin ingin menghapus karyawan ' + nama + '?')) {
            window.location.href = KaryawanDetailConfig.baseUrl + 'karyawan/delete/' + id;
        }
        return;
    }
    
    Swal.fire({
        title: 'Konfirmasi Hapus',
        html: '\
            <div class="text-center mb-3">\
                <i class="fas fa-user-times fa-4x text-danger mb-3"></i>\
            </div>\
            <p>Anda akan menghapus karyawan:</p>\
            <h5 class="text-danger mb-3"><strong>' + nama + '</strong></h5>\
            <div class="alert alert-danger text-left">\
                <small>\
                    <i class="fas fa-exclamation-triangle mr-1"></i>\
                    <strong>Peringatan:</strong>\
                    <ul class="mb-0 mt-2 pl-3">\
                        <li>Data karyawan akan di-nonaktifkan</li>\
                        <li>Data kehadiran tetap tersimpan</li>\
                        <li>Data penggajian tetap tersimpan</li>\
                        <li>Penugasan lapak akan dinonaktifkan</li>\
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
                title: 'Menghapus data...',
                text: 'Mohon tunggu sebentar',
                allowOutsideClick: false,
                allowEscapeKey: false,
                didOpen: function() {
                    Swal.showLoading();
                }
            });
            
            window.location.href = KaryawanDetailConfig.baseUrl + 'karyawan/delete/' + id;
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
        if (confirm('Yakin ingin ' + actionText + ' karyawan ' + nama + '?')) {
            window.location.href = KaryawanDetailConfig.baseUrl + 'karyawan/toggle_status/' + id;
        }
        return;
    }
    
    Swal.fire({
        title: 'Konfirmasi Ubah Status',
        html: '\
            <div class="text-center mb-3">\
                <i class="fas ' + iconClass + ' fa-4x mb-3"></i>\
            </div>\
            <p>Anda akan <strong>' + actionText + '</strong> karyawan:</p>\
            <h5 class="mb-3"><strong>' + nama + '</strong></h5>\
        ',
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
            Swal.fire({
                title: 'Memproses...',
                text: 'Mohon tunggu sebentar',
                allowOutsideClick: false,
                allowEscapeKey: false,
                didOpen: function() {
                    Swal.showLoading();
                }
            });
            
            window.location.href = KaryawanDetailConfig.baseUrl + 'karyawan/toggle_status/' + id;
        }
    });
}

// ============================================
// LOAD GAJI COMPARISON FUNCTION (Global)
// ============================================
function loadGajiComparison(divisiId) {
    // Wait for jQuery
    if (typeof jQuery === 'undefined') {
        setTimeout(function() { loadGajiComparison(divisiId); }, 100);
        return;
    }
    
    var $ = jQuery;
    
    if (!divisiId) {
        $('#compGajiTetapBulanan, #compGajiKontrakBulanan, #compGajiMagangBulanan').text('-');
        $('#compGajiTetapHarian, #compGajiKontrakHarian, #compGajiMagangHarian').text('-/hari');
        return;
    }
    
    $.ajax({
        url: KaryawanDetailConfig.baseUrl + 'karyawan/get_all_gaji_status',
        type: 'GET',
        data: { divisi_id: divisiId },
        dataType: 'json',
        success: function(response) {
            console.log('Gaji Comparison Response:', response);
            
            if (response.success && response.data) {
                var data = response.data;
                
                // Update Tetap
                if (data.tetap) {
                    $('#compGajiTetapBulanan').html(formatRupiah(data.tetap.gaji_pokok_bulanan));
                    $('#compGajiTetapHarian').text(formatRupiah(Math.round(data.tetap.gaji_pokok_harian)) + '/hari');
                } else {
                    $('#compGajiTetapBulanan').text('-');
                    $('#compGajiTetapHarian').text('-');
                }
                
                // Update Kontrak
                if (data.kontrak) {
                    $('#compGajiKontrakBulanan').html(formatRupiah(data.kontrak.gaji_pokok_bulanan));
                    $('#compGajiKontrakHarian').text(formatRupiah(Math.round(data.kontrak.gaji_pokok_harian)) + '/hari');
                } else {
                    $('#compGajiKontrakBulanan').text('-');
                    $('#compGajiKontrakHarian').text('-');
                }
                
                // Update Magang
                if (data.magang) {
                    $('#compGajiMagangBulanan').html(formatRupiah(data.magang.gaji_pokok_bulanan));
                    $('#compGajiMagangHarian').text(formatRupiah(Math.round(data.magang.gaji_pokok_harian)) + '/hari');
                } else {
                    $('#compGajiMagangBulanan').text('-');
                    $('#compGajiMagangHarian').text('-');
                }
            } else {
                // Set default values if no data
                $('#compGajiTetapBulanan, #compGajiKontrakBulanan, #compGajiMagangBulanan').text('-');
                $('#compGajiTetapHarian, #compGajiKontrakHarian, #compGajiMagangHarian').text('-/hari');
            }
        },
        error: function(xhr, status, error) {
            console.log('Failed to load gaji comparison:', error);
            $('#compGajiTetapBulanan, #compGajiKontrakBulanan, #compGajiMagangBulanan').text('-');
            $('#compGajiTetapHarian, #compGajiKontrakHarian, #compGajiMagangHarian').text('-/hari');
        }
    });
}

// ============================================
// PUBLIC API
// ============================================
var KaryawanDetail = {
    init: function(config) {
        console.log('=== KaryawanDetail.init() called ===');
        KaryawanDetailConfig.baseUrl = config.baseUrl || '';
        KaryawanDetailConfig.csrfName = config.csrfName || '';
        KaryawanDetailConfig.csrfHash = config.csrfHash || '';
        KaryawanDetailConfig.karyawanId = config.karyawanId || 0;
        KaryawanDetailConfig.divisiId = config.divisiId || 0;
        KaryawanDetailConfig.uangBensinDisplay = config.uangBensinDisplay || 0;
        KaryawanDetailConfig.uangBensinSource = config.uangBensinSource || '';
        KaryawanDetailConfig.uangBersihAlatDisplay = config.uangBersihAlatDisplay || 0;
        
        console.log('Config:', KaryawanDetailConfig);
    },
    
    confirmDelete: confirmDelete,
    toggleStatus: toggleStatus,
    loadGajiComparison: loadGajiComparison,
    formatRupiah: formatRupiah
};

// ============================================
// MAIN INITIALIZATION
// ============================================
function initKaryawanDetailPage() {
    console.log('=== initKaryawanDetailPage() called ===');
    
    var $ = jQuery;
    
    // Initialize tooltips
    if ($.fn.tooltip) {
        $('[data-toggle="tooltip"]').tooltip();
    }
    
    // Store active tab in localStorage
    $('a[data-toggle="pill"]').on('shown.bs.tab', function(e) {
        localStorage.setItem('karyawanDetailTab', $(e.target).attr('href'));
    });
    
    // Restore active tab
    var activeTab = localStorage.getItem('karyawanDetailTab');
    if (activeTab) {
        $('#custom-tabs a[href="' + activeTab + '"]').tab('show');
    }
    
    // Load gaji comparison data
    if (KaryawanDetailConfig.divisiId) {
        loadGajiComparison(KaryawanDetailConfig.divisiId);
    }
    
    // Auto-dismiss alerts
    setTimeout(function() {
        $('.alert-success, .alert-danger').not('.alert-dismissible').fadeOut('slow');
    }, 5000);
    
    console.log('=== Karyawan Detail v2.4.1 Ready ===');
    console.log('  - Uang Bensin: ' + formatRupiah(KaryawanDetailConfig.uangBensinDisplay) + ' (' + KaryawanDetailConfig.uangBensinSource + ')');
    console.log('  - Uang Bersih Alat: ' + formatRupiah(KaryawanDetailConfig.uangBersihAlatDisplay));
}

// ============================================
// WAIT FOR JQUERY THEN INIT
// ============================================
function waitForJQueryKaryawanDetail() {
    if (typeof jQuery !== 'undefined') {
        jQuery(document).ready(function() {
            initKaryawanDetailPage();
        });
    } else {
        console.log('Waiting for jQuery...');
        setTimeout(waitForJQueryKaryawanDetail, 100);
    }
}

// Start waiting for jQuery
waitForJQueryKaryawanDetail();