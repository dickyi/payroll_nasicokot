/**
 * Kehadiran Add Bulk Page Scripts
 * Path: assets/js/custom/kehadiran/add_bulk.js
 * Version: 3.1 - Wait for jQuery
 * 
 * CHANGELOG v3.1:
 * - Fixed: Wait for jQuery before initialization
 * - Updated status enum: kerja, sakit, izin, alpha, libur_massal
 */

// ============================================
// STATUS CONFIGURATION - v3.0 (New enum)
// ============================================
var STATUS_CONFIG = {
    'kerja': { 
        class: 'success', 
        text: 'Kerja', 
        icon: 'fa-briefcase',
        rowClass: 'status-kerja',
        enableFields: true 
    },
    'sakit': { 
        class: 'warning', 
        text: 'Sakit', 
        icon: 'fa-user-injured',
        rowClass: 'status-sakit-izin',
        enableFields: false,
        affectsQuota: true
    },
    'izin': { 
        class: 'primary', 
        text: 'Izin', 
        icon: 'fa-calendar-check',
        rowClass: 'status-sakit-izin',
        enableFields: false,
        affectsQuota: true
    },
    'alpha': { 
        class: 'danger', 
        text: 'Alpha', 
        icon: 'fa-user-times',
        rowClass: 'status-alpha',
        enableFields: false,
        hasPotongan: true
    },
    'libur_massal': { 
        class: 'info', 
        text: 'Libur Massal', 
        icon: 'fa-calendar-times',
        rowClass: 'status-libur-massal',
        enableFields: false,
        affectsQuota: false
    }
};

// ============================================
// GLOBAL CONFIGURATION
// ============================================
var AddBulkKehadiranConfig = {
    baseUrl: '',
    csrfName: '',
    csrfHash: '',
    totalKaryawan: 0,
    currentDateIsLiburMassal: false
};

// ============================================
// INITIALIZATION FUNCTION (Global)
// ============================================
function initAddBulkKehadiran(config) {
    AddBulkKehadiranConfig.baseUrl = config.baseUrl || '';
    AddBulkKehadiranConfig.csrfName = config.csrfName || '';
    AddBulkKehadiranConfig.csrfHash = config.csrfHash || '';
    AddBulkKehadiranConfig.totalKaryawan = config.totalKaryawan || 0;
    AddBulkKehadiranConfig.currentDateIsLiburMassal = config.isLiburMassal || false;
    
    console.log('=== Add Bulk Kehadiran Config Set ===');
    console.log('Config:', AddBulkKehadiranConfig);
}

// ============================================
// CHECK LIBUR MASSAL FOR SELECTED DATE
// ============================================
function checkLiburMassal(tanggal) {
    if (!tanggal || typeof jQuery === 'undefined') return;
    
    var $ = jQuery;
    var postData = {
        tanggal: tanggal
    };
    postData[AddBulkKehadiranConfig.csrfName] = AddBulkKehadiranConfig.csrfHash;
    
    $.ajax({
        url: AddBulkKehadiranConfig.baseUrl + 'kehadiran/ajax_check_libur_massal',
        type: 'POST',
        data: postData,
        dataType: 'json',
        success: function(response) {
            if (response && response.status === 'success') {
                AddBulkKehadiranConfig.currentDateIsLiburMassal = response.is_libur_massal;
                
                if (response.is_libur_massal) {
                    $('#liburMassalIndicator').show();
                    $('#liburMassalNama').text(response.nama_libur || '');
                    
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            icon: 'info',
                            title: 'Hari Libur Massal',
                            html: 'Tanggal <strong>' + tanggal + '</strong> adalah <strong>' + (response.nama_libur || 'Libur Massal') + '</strong>.<br><br>' +
                                  'Apakah Anda ingin set semua karyawan ke status <span class="badge badge-info">Libur Massal</span>?',
                            showCancelButton: true,
                            confirmButtonColor: '#17a2b8',
                            confirmButtonText: '<i class="fas fa-check"></i> Ya, Set Semua',
                            cancelButtonText: 'Tidak, Biarkan'
                        }).then(function(result) {
                            if (result.isConfirmed) {
                                checkAll();
                                setAllStatus('libur_massal');
                            }
                        });
                    }
                } else {
                    $('#liburMassalIndicator').hide();
                    $('#liburMassalNama').text('');
                }
            }
        },
        error: function() {
            console.log('Failed to check libur massal');
        }
    });
}

// ============================================
// CHECK EXISTING DATA FOR DATE
// ============================================
function checkExistingData(tanggal) {
    if (!tanggal || typeof jQuery === 'undefined') return;
    
    var $ = jQuery;
    var postData = {
        tanggal: tanggal
    };
    postData[AddBulkKehadiranConfig.csrfName] = AddBulkKehadiranConfig.csrfHash;
    
    $.ajax({
        url: AddBulkKehadiranConfig.baseUrl + 'kehadiran/ajax_get_belum_absen',
        type: 'POST',
        data: postData,
        dataType: 'json',
        success: function(response) {
            if (response && response.status === 'success') {
                var totalKaryawan = AddBulkKehadiranConfig.totalKaryawan;
                var belumAbsen = response.count || 0;
                var sudahAbsen = totalKaryawan - belumAbsen;
                
                if (sudahAbsen > 0 && typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'info',
                        title: 'Informasi',
                        html: 'Sudah ada <strong>' + sudahAbsen + '</strong> data kehadiran untuk tanggal ini.<br>' +
                              '<small class="text-muted">Data yang sudah ada akan di-update jika Anda input ulang.</small>',
                        confirmButtonText: 'OK, Lanjutkan'
                    });
                }
            }
        },
        error: function() {
            console.log('Failed to check existing data');
        }
    });
}

// ============================================
// FILTER FUNCTIONS
// ============================================
function filterKaryawan() {
    if (typeof jQuery === 'undefined') return;
    
    var $ = jQuery;
    var divisiId = $('#filter_divisi').val();
    var lapakId = $('#filter_lapak').val();
    var visibleCount = 0;
    
    $('.row-karyawan').each(function() {
        var row = $(this);
        var rowDivisi = row.data('divisi');
        var rowLapak = row.data('default-lapak');
        
        var showByDivisi = (divisiId === '' || rowDivisi == divisiId);
        var showByLapak = (lapakId === '' || rowLapak == lapakId);
        
        if (showByDivisi && showByLapak) {
            row.removeClass('filtered-out').show();
            visibleCount++;
        } else {
            row.addClass('filtered-out').hide();
            row.find('.check-karyawan').prop('checked', false);
        }
    });
    
    updateCount();
    $('#totalKaryawan').text(visibleCount + ' Karyawan');
}

// ============================================
// CHECKBOX FUNCTIONS (Global)
// ============================================
function toggleCheckAll() {
    if (typeof jQuery === 'undefined') return;
    var $ = jQuery;
    var isChecked = $('#checkAllHeader').prop('checked');
    $('.row-karyawan:visible .check-karyawan').prop('checked', isChecked);
    updateCount();
}

function checkAll() {
    if (typeof jQuery === 'undefined') return;
    var $ = jQuery;
    $('.row-karyawan:visible .check-karyawan').prop('checked', true);
    $('#checkAllHeader').prop('checked', true);
    updateCount();
}

function uncheckAll() {
    if (typeof jQuery === 'undefined') return;
    var $ = jQuery;
    $('.check-karyawan').prop('checked', false);
    $('#checkAllHeader').prop('checked', false);
    updateCount();
}

function updateCount() {
    if (typeof jQuery === 'undefined') return;
    var $ = jQuery;
    var count = $('.check-karyawan:checked').length;
    $('#countSelected').text(count + ' karyawan dipilih');
    
    var totalVisible = $('.row-karyawan:visible .check-karyawan').length;
    var checkedVisible = $('.row-karyawan:visible .check-karyawan:checked').length;
    $('#checkAllHeader').prop('checked', totalVisible > 0 && totalVisible === checkedVisible);
}

// ============================================
// STATUS FUNCTIONS (Global)
// ============================================
function setAllStatus(status) {
    if (typeof jQuery === 'undefined') return;
    var $ = jQuery;
    var count = 0;
    
    if (!STATUS_CONFIG[status]) {
        console.error('Invalid status:', status);
        if (typeof Swal !== 'undefined') {
            Swal.fire('Error', 'Status tidak valid: ' + status, 'error');
        }
        return;
    }
    
    $('.row-karyawan:visible').each(function() {
        var checkbox = $(this).find('.check-karyawan');
        if (checkbox.is(':checked')) {
            var karyawanId = checkbox.val();
            $('#status_' + karyawanId).val(status).trigger('change');
            count++;
        }
    });
    
    if (count === 0) {
        if (typeof Swal !== 'undefined') {
            Swal.fire('Info', 'Pilih minimal satu karyawan terlebih dahulu!', 'info');
        } else {
            alert('Pilih minimal satu karyawan terlebih dahulu!');
        }
    } else {
        var statusText = STATUS_CONFIG[status].text;
        if (typeof toastr !== 'undefined') {
            toastr.success(count + ' karyawan diset status: ' + statusText);
        }
    }
}

// Toggle fields based on status (Global)
function toggleFields(karyawanId) {
    if (typeof jQuery === 'undefined') return;
    var $ = jQuery;
    
    var status = $('#status_' + karyawanId).val();
    var row = $('#check_' + karyawanId).closest('.row-karyawan');
    var defaultLapak = row.data('default-lapak');
    
    var omsetInput = $('#omset_' + karyawanId);
    var porsiInput = $('#porsi_' + karyawanId);
    var lapakSelect = $('#lapak_id_' + karyawanId);
    var jamMasuk = $('#jam_masuk_' + karyawanId);
    var jamKeluar = $('#jam_keluar_' + karyawanId);
    
    // Reset row classes
    row.removeClass('status-kerja status-libur-massal status-sakit-izin status-alpha');
    
    if (status === 'kerja') {
        jamMasuk.prop('disabled', false).val($('#default_jam_masuk').val());
        jamKeluar.prop('disabled', false).val($('#default_jam_keluar').val());
        lapakSelect.prop('disabled', false);
        omsetInput.prop('disabled', false);
        porsiInput.prop('disabled', false);
        
        if (defaultLapak) {
            lapakSelect.val(defaultLapak);
        }
        
        $('#check_' + karyawanId).prop('checked', true);
        row.addClass('status-kerja');
        
    } else if (status === 'libur_massal') {
        jamMasuk.prop('disabled', true).val('');
        jamKeluar.prop('disabled', true).val('');
        omsetInput.prop('disabled', true).val('');
        porsiInput.prop('disabled', true).val('');
        lapakSelect.prop('disabled', true);
        
        $('#check_' + karyawanId).prop('checked', true);
        row.addClass('status-libur-massal');
        
    } else if (status === 'sakit' || status === 'izin') {
        jamMasuk.prop('disabled', true).val('');
        jamKeluar.prop('disabled', true).val('');
        omsetInput.prop('disabled', true).val('');
        porsiInput.prop('disabled', true).val('');
        lapakSelect.prop('disabled', true);
        
        $('#check_' + karyawanId).prop('checked', true);
        row.addClass('status-sakit-izin');
        
    } else if (status === 'alpha') {
        jamMasuk.prop('disabled', true).val('');
        jamKeluar.prop('disabled', true).val('');
        omsetInput.prop('disabled', true).val('');
        porsiInput.prop('disabled', true).val('');
        lapakSelect.prop('disabled', true);
        
        $('#check_' + karyawanId).prop('checked', true);
        row.addClass('status-alpha');
        
    } else {
        jamMasuk.prop('disabled', true).val('');
        jamKeluar.prop('disabled', true).val('');
        omsetInput.prop('disabled', true).val('');
        porsiInput.prop('disabled', true).val('');
        lapakSelect.prop('disabled', true);
    }
    
    updateCount();
}

// ============================================
// HELPER FUNCTIONS (Global)
// ============================================
function setDefaultLapak() {
    if (typeof jQuery === 'undefined') return;
    var $ = jQuery;
    var count = 0;
    
    $('.row-karyawan:visible').each(function() {
        var checkbox = $(this).find('.check-karyawan');
        if (checkbox.is(':checked')) {
            var karyawanId = checkbox.val();
            var defaultLapak = $(this).data('default-lapak');
            var status = $('#status_' + karyawanId).val();
            
            if (status === 'kerja' && defaultLapak) {
                $('#lapak_id_' + karyawanId).val(defaultLapak);
                count++;
            }
        }
    });
    
    if (count > 0) {
        if (typeof toastr !== 'undefined') {
            toastr.success('Lapak default diset untuk ' + count + ' karyawan');
        }
    } else {
        if (typeof Swal !== 'undefined') {
            Swal.fire('Info', 'Pastikan karyawan sudah dipilih dan statusnya "Kerja"', 'info');
        }
    }
}

function setDefaultJam() {
    if (typeof jQuery === 'undefined') return;
    var $ = jQuery;
    
    var jamMasuk = $('#default_jam_masuk').val();
    var jamKeluar = $('#default_jam_keluar').val();
    var count = 0;
    
    $('.row-karyawan:visible').each(function() {
        var checkbox = $(this).find('.check-karyawan');
        if (checkbox.is(':checked')) {
            var karyawanId = checkbox.val();
            var status = $('#status_' + karyawanId).val();
            
            if (status === 'kerja') {
                $('#jam_masuk_' + karyawanId).val(jamMasuk);
                $('#jam_keluar_' + karyawanId).val(jamKeluar);
                count++;
            }
        }
    });
    
    if (count > 0) {
        if (typeof toastr !== 'undefined') {
            toastr.success('Jam default diset untuk ' + count + ' karyawan');
        }
    } else {
        if (typeof Swal !== 'undefined') {
            Swal.fire('Info', 'Pastikan karyawan sudah dipilih dan statusnya "Kerja"', 'info');
        }
    }
}

function formatRupiah(input) {
    var value = input.value.replace(/[^0-9]/g, '');
    if (value === '') {
        input.value = '';
        return;
    }
    input.value = new Intl.NumberFormat('id-ID').format(value);
}

function resetForm() {
    if (typeof jQuery === 'undefined') return;
    var $ = jQuery;
    
    var doReset = function() {
        $('.select-status').val('').removeClass('is-invalid');
        $('.select-lapak').val('').prop('disabled', true);
        $('.input-omset').val('').prop('disabled', true);
        $('.input-porsi').val('').prop('disabled', true);
        $('.input-jam').val('').prop('disabled', true);
        $('.input-keterangan').val('');
        $('.check-karyawan').prop('checked', false);
        $('#checkAllHeader').prop('checked', false);
        
        $('.row-karyawan').removeClass('status-kerja status-libur-massal status-sakit-izin status-alpha');
        
        $('#filter_divisi').val('');
        $('#filter_lapak').val('');
        filterKaryawan();
        
        var today = new Date().toISOString().split('T')[0];
        $('#tanggal').val(today);
        
        updateCount();
        
        if (typeof toastr !== 'undefined') {
            toastr.info('Form telah direset');
        }
    };
    
    if (typeof Swal !== 'undefined') {
        Swal.fire({
            title: 'Reset Form?',
            text: 'Semua data yang sudah diisi akan dihapus',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Ya, Reset',
            cancelButtonText: 'Batal'
        }).then(function(result) {
            if (result.isConfirmed) {
                doReset();
            }
        });
    } else if (confirm('Reset semua data form?')) {
        doReset();
    }
}

// ============================================
// FORM VALIDATION & SUBMISSION
// ============================================
function validateAndSubmitForm(e) {
    if (typeof jQuery === 'undefined') return true;
    var $ = jQuery;
    
    var tanggal = $('#tanggal').val();
    var selectedCount = $('.check-karyawan:checked').length;
    
    if (!tanggal) {
        e.preventDefault();
        if (typeof Swal !== 'undefined') {
            Swal.fire('Error', 'Tanggal harus diisi!', 'error');
        } else {
            alert('Tanggal harus diisi!');
        }
        $('#tanggal').focus();
        return false;
    }
    
    if (selectedCount === 0) {
        e.preventDefault();
        if (typeof Swal !== 'undefined') {
            Swal.fire('Error', 'Pilih minimal satu karyawan!', 'error');
        } else {
            alert('Pilih minimal satu karyawan!');
        }
        return false;
    }
    
    // Validasi status
    var hasError = false;
    var errorList = [];
    
    $('.check-karyawan:checked').each(function() {
        var id = $(this).val();
        var status = $('#status_' + id).val();
        var namaKaryawan = $(this).closest('tr').find('td:eq(3) strong').text();
        
        if (!status || !STATUS_CONFIG[status]) {
            hasError = true;
            $('#status_' + id).addClass('is-invalid');
            errorList.push(namaKaryawan);
        } else {
            $('#status_' + id).removeClass('is-invalid');
        }
    });
    
    if (hasError) {
        e.preventDefault();
        var errorMsg = 'Pilih status kehadiran untuk:<br><ul class="text-left">';
        errorList.slice(0, 5).forEach(function(nama) {
            errorMsg += '<li>' + nama + '</li>';
        });
        if (errorList.length > 5) {
            errorMsg += '<li>... dan ' + (errorList.length - 5) + ' lainnya</li>';
        }
        errorMsg += '</ul>';
        
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                icon: 'error',
                title: 'Status Belum Dipilih',
                html: errorMsg
            });
        } else {
            alert('Pilih status kehadiran untuk semua karyawan yang dipilih!');
        }
        return false;
    }
    
    // Confirm before submit
    e.preventDefault();
    
    var countKerja = 0, countLiburMassal = 0, countSakitIzin = 0, countAlpha = 0;
    var totalOmset = 0;
    
    $('.check-karyawan:checked').each(function() {
        var id = $(this).val();
        var status = $('#status_' + id).val();
        
        if (status === 'kerja') {
            countKerja++;
            var omset = $('#omset_' + id).val().replace(/[^0-9]/g, '') || 0;
            totalOmset += parseInt(omset);
        } else if (status === 'libur_massal') {
            countLiburMassal++;
        } else if (status === 'sakit' || status === 'izin') {
            countSakitIzin++;
        } else if (status === 'alpha') {
            countAlpha++;
        }
    });
    
    var summaryHtml = '<table class="table table-sm table-bordered mb-0">';
    summaryHtml += '<tr><td><i class="fas fa-calendar"></i> Tanggal</td><td><strong>' + tanggal + '</strong></td></tr>';
    summaryHtml += '<tr><td><i class="fas fa-users"></i> Total</td><td><strong>' + selectedCount + '</strong></td></tr>';
    
    if (countKerja > 0) summaryHtml += '<tr class="table-success"><td>✅ Kerja</td><td>' + countKerja + '</td></tr>';
    if (countLiburMassal > 0) summaryHtml += '<tr class="table-info"><td>🎉 Libur Massal</td><td>' + countLiburMassal + '</td></tr>';
    if (countSakitIzin > 0) summaryHtml += '<tr class="table-warning"><td>🏥📝 Sakit/Izin</td><td>' + countSakitIzin + '</td></tr>';
    if (countAlpha > 0) summaryHtml += '<tr class="table-danger"><td>❌ Alpha</td><td>' + countAlpha + '</td></tr>';
    if (totalOmset > 0) summaryHtml += '<tr class="table-primary"><td>💰 Total Omset</td><td>Rp ' + new Intl.NumberFormat('id-ID').format(totalOmset) + '</td></tr>';
    summaryHtml += '</table>';
    
    if (typeof Swal !== 'undefined') {
        Swal.fire({
            title: 'Konfirmasi Simpan',
            html: summaryHtml,
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#28a745',
            confirmButtonText: '<i class="fas fa-save"></i> Simpan',
            cancelButtonText: 'Batal',
            reverseButtons: true
        }).then(function(result) {
            if (result.isConfirmed) {
                $('#btnSubmit').prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Menyimpan...');
                document.getElementById('formKehadiran').submit();
            }
        });
    } else if (confirm('Simpan ' + selectedCount + ' data kehadiran?')) {
        $('#btnSubmit').prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Menyimpan...');
        document.getElementById('formKehadiran').submit();
    }
    
    return false;
}

// ============================================
// MAIN INITIALIZATION - WAIT FOR JQUERY
// ============================================
function initAddBulkPage() {
    console.log('=== initAddBulkPage() called ===');
    
    var $ = jQuery;
    
    // Filter divisi
    $('#filter_divisi').on('change', function() {
        filterKaryawan();
    });
    
    // Filter lapak
    $('#filter_lapak').on('change', function() {
        filterKaryawan();
    });
    
    // Tanggal change
    $('#tanggal').on('change', function() {
        var tanggal = $(this).val();
        var today = new Date().toISOString().split('T')[0];
        
        if (tanggal > today) {
            if (typeof Swal !== 'undefined') {
                Swal.fire('Error', 'Tanggal tidak boleh di masa depan!', 'error');
            } else {
                alert('Tanggal tidak boleh di masa depan!');
            }
            $(this).val(today);
            return;
        }
        
        checkExistingData(tanggal);
        checkLiburMassal(tanggal);
    });
    
    // Initial check
    var initialDate = $('#tanggal').val();
    if (initialDate) {
        checkExistingData(initialDate);
        checkLiburMassal(initialDate);
    }
    
    // Form submission
    $('#formKehadiran').on('submit', function(e) {
        return validateAndSubmitForm(e);
    });
    
    // Initialize toastr
    if (typeof toastr !== 'undefined') {
        toastr.options = {
            closeButton: true,
            progressBar: true,
            positionClass: 'toast-top-right',
            timeOut: 3000
        };
    }
    
    console.log('=== Add Bulk Kehadiran v3.1 Ready ===');
}

// ============================================
// WAIT FOR JQUERY THEN INIT
// ============================================
function waitForJQueryAddBulk() {
    if (typeof jQuery !== 'undefined') {
        jQuery(document).ready(function() {
            initAddBulkPage();
        });
    } else {
        console.log('Waiting for jQuery...');
        setTimeout(waitForJQueryAddBulk, 100);
    }
}

// Start waiting for jQuery
waitForJQueryAddBulk();