/**
 * ============================================
 * FILE: assets/js/custom/bonus_bulanan/index.js
 * JavaScript untuk halaman Index Bonus Bulanan
 * VERSION: 2.1
 * ============================================
 * 
 * FEATURES:
 * - Bulk actions (paid, pending, cancel)
 * - Single actions (paid, pending, delete, restore)
 * - CSRF token handling
 * - Auto filter on change
 * - Wait for jQuery pattern
 * ============================================
 */

// ============================================
// GLOBAL CONFIG (set from PHP)
// ============================================
var BONUS_CONFIG = {
    baseUrl: '',
    csrfName: '',
    csrfHash: ''
};

var selectedId = null;
var selectedIds = [];

// ============================================
// SET CONFIG FROM PHP
// ============================================
function setBonusConfig(config) {
    BONUS_CONFIG = Object.assign(BONUS_CONFIG, config);
}

// ============================================
// FORMAT RUPIAH
// ============================================
function formatRupiah(num) {
    return 'Rp ' + new Intl.NumberFormat('id-ID').format(num);
}

// ============================================
// UPDATE CSRF TOKEN
// ============================================
function updateCsrf(newHash) {
    if (newHash) {
        BONUS_CONFIG.csrfHash = newHash;
        var csrfEl = document.getElementById('csrf_hash');
        if (csrfEl) csrfEl.value = newHash;
    }
}

// ============================================
// UPDATE BULK BAR
// ============================================
function updateBulkBar($) {
    selectedIds = [];
    var totalBonus = 0;
    var countPending = 0;
    var countPaid = 0;
    var countActive = 0;
    
    $('.row-check:checked').each(function() {
        var status = $(this).data('status');
        
        selectedIds.push({
            id: $(this).val(),
            status: status,
            nama: $(this).data('nama'),
            bonus: $(this).data('bonus'),
            lapak: $(this).data('lapak')
        });
        totalBonus += parseInt($(this).data('bonus') || 0);
        
        if (status === 'pending') {
            countPending++;
            countActive++;
        }
        if (status === 'paid') {
            countPaid++;
            countActive++;
        }
    });
    
    $('#selectedCount').text(selectedIds.length);
    $('#selectedTotal').text(formatRupiah(totalBonus));
    $('#countPending').text(countPending);
    $('#countPaid2').text(countPaid);
    $('#countActive').text(countActive);
    
    $('#btnBulkPaid').prop('disabled', countPending === 0);
    $('#btnBulkPending').prop('disabled', countPaid === 0);
    $('#btnBulkCancel').prop('disabled', countActive === 0);
    
    var statusInfo = [];
    if (countPending > 0) statusInfo.push(countPending + ' Pending');
    if (countPaid > 0) statusInfo.push(countPaid + ' Paid');
    $('#bulkStatusInfo').text(statusInfo.join(' • '));
    
    if (selectedIds.length > 0) {
        $('#bulkBar').addClass('active');
    } else {
        $('#bulkBar').removeClass('active');
    }
}

// ============================================
// SETUP CHECKBOX HANDLERS
// ============================================
function setupCheckboxHandlers($) {
    // Check All
    $('#checkAll').on('change', function() {
        $('.row-check').prop('checked', $(this).is(':checked'));
        updateBulkBar($);
    });
    
    // Row check
    $(document).on('change', '.row-check', function() {
        updateBulkBar($);
        var total = $('.row-check').length;
        var checked = $('.row-check:checked').length;
        $('#checkAll').prop('checked', total === checked);
    });
    
    // Clear selection
    $('#btnClearSelect').on('click', function() {
        $('#checkAll, .row-check').prop('checked', false);
        updateBulkBar($);
    });
}

// ============================================
// SETUP SINGLE PAID
// ============================================
function setupSinglePaid($) {
    $(document).on('click', '.btn-paid', function() {
        selectedId = $(this).data('id');
        $('#paidNama').text($(this).data('nama'));
        $('#paidLapak').text($(this).data('lapak') || '-');
        $('#paidBonus').text(formatRupiah($(this).data('bonus')));
        
        // Show status info
        var isPrimary = $(this).data('is-primary');
        var statusKaryawan = $(this).data('status-karyawan') || 'tetap';
        var statusHtml = '';
        
        if (isPrimary == 1) {
            statusHtml += '<span class="badge badge-primary mr-1">PJ (Primary)</span>';
        }
        var badgeClass = statusKaryawan == 'magang' ? 'info' : (statusKaryawan == 'kontrak' ? 'purple' : 'success');
        statusHtml += '<span class="badge badge-' + badgeClass + '">' + statusKaryawan.charAt(0).toUpperCase() + statusKaryawan.slice(1) + '</span>';
        
        $('#paidStatus').html(statusHtml);
        $('#modalPaid').modal('show');
    });
    
    $('#btnConfirmPaid').on('click', function() {
        if (!selectedId) return;
        var btn = $(this);
        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i>Proses...');
        
        var postData = { 
            id: selectedId, 
            status_pembayaran: 'paid',
            tanggal_dibayar: $('#paidTanggal').val()
        };
        postData[BONUS_CONFIG.csrfName] = BONUS_CONFIG.csrfHash;
        
        $.ajax({
            url: BONUS_CONFIG.baseUrl + 'bonus_bulanan/update_status/' + selectedId,
            type: 'POST',
            data: postData,
            dataType: 'json',
            success: function(res) {
                if (res.csrf_hash) updateCsrf(res.csrf_hash);
                $('#modalPaid').modal('hide');
                if (res.success) { 
                    alert(res.message || 'Berhasil!'); 
                    location.reload(); 
                } else { 
                    alert('Error: ' + (res.message || 'Gagal')); 
                }
            },
            error: function() { 
                alert('Terjadi kesalahan!'); 
            },
            complete: function() {
                btn.prop('disabled', false).html('<i class="fas fa-check mr-1"></i>Ya, Sudah Dibayar');
            }
        });
    });
}

// ============================================
// SETUP SINGLE PENDING
// ============================================
function setupSinglePending($) {
    $(document).on('click', '.btn-pending', function() {
        selectedId = $(this).data('id');
        $('#pendingNama').text($(this).data('nama'));
        $('#modalPending').modal('show');
    });
    
    $('#btnConfirmPending').on('click', function() {
        if (!selectedId) return;
        var btn = $(this);
        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i>Proses...');
        
        var postData = { 
            id: selectedId, 
            status_pembayaran: 'pending'
        };
        postData[BONUS_CONFIG.csrfName] = BONUS_CONFIG.csrfHash;
        
        $.ajax({
            url: BONUS_CONFIG.baseUrl + 'bonus_bulanan/update_status/' + selectedId,
            type: 'POST',
            data: postData,
            dataType: 'json',
            success: function(res) {
                if (res.csrf_hash) updateCsrf(res.csrf_hash);
                $('#modalPending').modal('hide');
                if (res.success) { 
                    alert(res.message || 'Berhasil!'); 
                    location.reload(); 
                } else { 
                    alert('Error: ' + (res.message || 'Gagal')); 
                }
            },
            error: function() { 
                alert('Terjadi kesalahan!'); 
            },
            complete: function() {
                btn.prop('disabled', false).html('<i class="fas fa-clock mr-1"></i>Ya, Set Pending');
            }
        });
    });
}

// ============================================
// SETUP DELETE
// ============================================
function setupDelete($) {
    $(document).on('click', '.btn-delete', function() {
        selectedId = $(this).data('id');
        $('#deleteNama').text($(this).data('nama'));
        $('#modalDelete').modal('show');
    });
    
    $('#btnConfirmDelete').on('click', function() {
        if (!selectedId) return;
        var btn = $(this);
        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i>Proses...');
        
        var postData = {};
        postData[BONUS_CONFIG.csrfName] = BONUS_CONFIG.csrfHash;
        
        $.ajax({
            url: BONUS_CONFIG.baseUrl + 'bonus_bulanan/delete/' + selectedId,
            type: 'POST',
            data: postData,
            dataType: 'json',
            success: function(res) {
                if (res.csrf_hash) updateCsrf(res.csrf_hash);
                $('#modalDelete').modal('hide');
                if (res.success) { 
                    alert(res.message || 'Berhasil dihapus!'); 
                    location.reload(); 
                } else { 
                    alert('Error: ' + (res.message || 'Gagal')); 
                }
            },
            error: function() { 
                alert('Terjadi kesalahan!'); 
            },
            complete: function() {
                btn.prop('disabled', false).html('<i class="fas fa-trash mr-1"></i>Ya, Hapus');
            }
        });
    });
}

// ============================================
// SETUP RESTORE
// ============================================
function setupRestore($) {
    $(document).on('click', '.btn-restore', function() {
        selectedId = $(this).data('id');
        var nama = $(this).data('nama');
        
        if (!confirm('Restore data bonus untuk ' + nama + ' ke status PENDING?')) return;
        
        var postData = { 
            id: selectedId, 
            status_pembayaran: 'pending'
        };
        postData[BONUS_CONFIG.csrfName] = BONUS_CONFIG.csrfHash;
        
        $.ajax({
            url: BONUS_CONFIG.baseUrl + 'bonus_bulanan/update_status/' + selectedId,
            type: 'POST',
            data: postData,
            dataType: 'json',
            success: function(res) {
                if (res.csrf_hash) updateCsrf(res.csrf_hash);
                if (res.success) { 
                    alert(res.message || 'Berhasil!'); 
                    location.reload(); 
                } else { 
                    alert('Error: ' + (res.message || 'Gagal')); 
                }
            },
            error: function() { 
                alert('Terjadi kesalahan!'); 
            }
        });
    });
}

// ============================================
// SETUP BULK PAID
// ============================================
function setupBulkPaid($) {
    $('#btnBulkPaid').on('click', function() {
        var pendingIds = selectedIds.filter(function(i) { return i.status === 'pending'; });
        if (pendingIds.length === 0) { 
            alert('Tidak ada data PENDING yang dipilih!'); 
            return; 
        }
        
        $('#batchPaidCount').text(pendingIds.length);
        $('#modalBatchPaid').modal('show');
    });
    
    $('#btnConfirmBatchPaid').on('click', function() {
        var pendingIds = selectedIds.filter(function(i) { return i.status === 'pending'; }).map(function(i) { return i.id; });
        if (pendingIds.length === 0) return;
        
        var btn = $(this);
        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i>Proses...');
        
        var postData = { 
            bonus_ids: pendingIds, 
            status_pembayaran: 'paid',
            tanggal_dibayar: $('#batchPaidTanggal').val()
        };
        postData[BONUS_CONFIG.csrfName] = BONUS_CONFIG.csrfHash;
        
        $.ajax({
            url: BONUS_CONFIG.baseUrl + 'bonus_bulanan/update_status_batch',
            type: 'POST',
            data: postData,
            dataType: 'json',
            success: function(res) {
                if (res.csrf_hash) updateCsrf(res.csrf_hash);
                $('#modalBatchPaid').modal('hide');
                alert(res.message || 'Selesai');
                if (res.success) location.reload();
            },
            error: function() { 
                alert('Terjadi kesalahan!'); 
            },
            complete: function() {
                btn.prop('disabled', false).html('<i class="fas fa-check mr-1"></i>Ya, Set Dibayar');
            }
        });
    });
}

// ============================================
// SETUP BULK PENDING
// ============================================
function setupBulkPending($) {
    $('#btnBulkPending').on('click', function() {
        var paidIds = selectedIds.filter(function(i) { return i.status === 'paid'; }).map(function(i) { return i.id; });
        if (paidIds.length === 0) { 
            alert('Tidak ada data PAID yang dipilih!'); 
            return; 
        }
        if (!confirm('Set ' + paidIds.length + ' data menjadi PENDING?')) return;
        
        var postData = { 
            bonus_ids: paidIds, 
            status_pembayaran: 'pending'
        };
        postData[BONUS_CONFIG.csrfName] = BONUS_CONFIG.csrfHash;
        
        $.ajax({
            url: BONUS_CONFIG.baseUrl + 'bonus_bulanan/update_status_batch',
            type: 'POST',
            data: postData,
            dataType: 'json',
            success: function(res) {
                if (res.csrf_hash) updateCsrf(res.csrf_hash);
                alert(res.message || 'Selesai');
                if (res.success) location.reload();
            },
            error: function() { 
                alert('Terjadi kesalahan!'); 
            }
        });
    });
}

// ============================================
// SETUP BULK CANCEL
// ============================================
function setupBulkCancel($) {
    $('#btnBulkCancel').on('click', function() {
        var activeIds = selectedIds.filter(function(i) { 
            return i.status === 'pending' || i.status === 'paid'; 
        }).map(function(i) { return i.id; });
        
        if (activeIds.length === 0) { 
            alert('Tidak ada data yang dapat dibatalkan!'); 
            return; 
        }
        if (!confirm('Batalkan ' + activeIds.length + ' data bonus?')) return;
        
        var postData = { 
            bonus_ids: activeIds, 
            status_pembayaran: 'cancelled'
        };
        postData[BONUS_CONFIG.csrfName] = BONUS_CONFIG.csrfHash;
        
        $.ajax({
            url: BONUS_CONFIG.baseUrl + 'bonus_bulanan/update_status_batch',
            type: 'POST',
            data: postData,
            dataType: 'json',
            success: function(res) {
                if (res.csrf_hash) updateCsrf(res.csrf_hash);
                alert(res.message || 'Selesai');
                if (res.success) location.reload();
            },
            error: function() { 
                alert('Terjadi kesalahan!'); 
            }
        });
    });
}

// ============================================
// SETUP AUTO FILTER
// ============================================
function setupAutoFilter($) {
    $('#filterBulan, #filterTahun, #filterLapak, #filterJenisPenugasan, #filterIsPrimary, #filterStatusKaryawan').on('change', function() {
        $('#formFilter').submit();
    });
}

// ============================================
// INITIALIZE PAGE
// ============================================
function initPage() {
    console.log('=== BONUS BULANAN INDEX v2.1 INITIALIZED ===');
    
    var $ = jQuery;
    
    // Setup all handlers
    setupCheckboxHandlers($);
    setupSinglePaid($);
    setupSinglePending($);
    setupDelete($);
    setupRestore($);
    setupBulkPaid($);
    setupBulkPending($);
    setupBulkCancel($);
    setupAutoFilter($);
    
    console.log('All handlers registered successfully');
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