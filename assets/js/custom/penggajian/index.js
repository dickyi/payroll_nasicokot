/**
 * Penggajian Index JavaScript - v3.6
 * Handles CRUD operations and WhatsApp PDF Integration
 * With Fuel Rounding Feature Support
 * Updated: 22 Desember 2025
 */

var PenggajianIndex = (function() {
    'use strict';
    
    // Private variables
    var baseUrl = '';
    var csrfName = '';
    var csrfHash = '';
    var selectedId = null;
    var selectedIds = [];
    var metodePembulatanLabels = {};
    
    // Initialize
    function init(config) {
        baseUrl = config.baseUrl;
        csrfName = config.csrfName;
        csrfHash = config.csrfHash;
        metodePembulatanLabels = config.metodePembulatanLabels || {
            'none': 'Tidak Dibulatkan',
            'round_5000': 'Ke Rp 5.000 Terdekat',
            'round_10000': 'Ke Rp 10.000 Terdekat',
            'ceil_5000': 'Keatas Rp 5.000',
            'ceil_10000': 'Keatas Rp 10.000',
            'manual': 'Manual'
        };
        
        console.log('=== PENGGAJIAN INDEX v3.6 INITIALIZED ===');
        console.log('Features: PDF WhatsApp, Lapak Integration, Bonus Tidak Libur, Fuel Rounding');
        
        // Bind all events
        bindEvents();
    }
    
    // Bind all event handlers
    function bindEvents() {
        // Check All
        jQuery('#checkAll').on('change', handleCheckAll);
        
        // Row check
        jQuery(document).on('change', '.row-check', handleRowCheck);
        
        // Clear selection
        jQuery('#btnClearSelect').on('click', clearSelection);
        
        // Approve handlers
        jQuery(document).on('click', '.btn-approve', showApproveModal);
        jQuery('#btnConfirmApprove').on('click', confirmApprove);
        jQuery('#btnBulkApprove').on('click', bulkApprove);
        
        // Delete handlers
        jQuery(document).on('click', '.btn-delete', showDeleteModal);
        jQuery('#btnConfirmDelete').on('click', confirmDelete);
        
        // Paid handlers
        jQuery(document).on('click', '.btn-paid', showPaidModal);
        jQuery('#btnConfirmPaid').on('click', confirmPaid);
        jQuery('#btnBulkPaid').on('click', bulkPaid);
        
        // WhatsApp handlers (PDF)
        jQuery(document).on('click', '.btn-send-wa, .btn-resend-wa', showWhatsAppModal);
        jQuery('#btnConfirmWhatsapp').on('click', confirmWhatsApp);
        jQuery('#btnBulkWhatsapp').on('click', showBatchWhatsAppModal);
        jQuery('#btnConfirmBatchWhatsapp').on('click', confirmBatchWhatsApp);
        
        // Auto filter on change
        jQuery('#filterBulan, #filterTahun, #filterStatus').on('change', function() {
            jQuery('#formFilter').submit();
        });
        
        console.log('All event handlers registered successfully');
    }
    
    // ============================================
    // UTILITY FUNCTIONS
    // ============================================
    
    function formatRupiah(num) {
        if (num === null || num === undefined) num = 0;
        return 'Rp ' + new Intl.NumberFormat('id-ID').format(num);
    }
    
    function formatNumber(num) {
        if (num === null || num === undefined) num = 0;
        return new Intl.NumberFormat('id-ID').format(num);
    }
    
    function formatSelisih(num) {
        if (num === null || num === undefined) num = 0;
        var prefix = num >= 0 ? '+' : '';
        return prefix + 'Rp ' + new Intl.NumberFormat('id-ID').format(num);
    }
    
    function getMetodeLabel(metode) {
        return metodePembulatanLabels[metode] || metode || '-';
    }
    
    function updateCsrf(newHash) {
        if (newHash) {
            csrfHash = newHash;
            jQuery('#csrf_hash').val(newHash);
            jQuery('#csrf_token').val(newHash);
        }
    }
    
    function showAlert(message, type) {
        type = type || 'info';
        alert(message);
    }
    
    function escapeHtml(text) {
        if (!text) return '';
        var map = {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        };
        return text.replace(/[&<>"']/g, function(m) { return map[m]; });
    }
    
    // ============================================
    // BULK ACTION BAR
    // ============================================
    
    function updateBulkBar() {
        selectedIds = [];
        var totalGaji = 0;
        var countDraft = 0;
        var countApproved = 0;
        var countPaid = 0;
        var countPaidWithHp = 0;
        
        jQuery('.row-check:checked').each(function() {
            var status = jQuery(this).data('status');
            var hp = jQuery(this).data('hp');
            
            selectedIds.push({
                id: jQuery(this).val(),
                status: status,
                nama: jQuery(this).data('nama'),
                gaji: jQuery(this).data('gaji'),
                hp: hp,
                lapak: jQuery(this).data('lapak') || ''
            });
            totalGaji += parseInt(jQuery(this).data('gaji') || 0);
            
            if (status === 'draft') countDraft++;
            if (status === 'approved') countApproved++;
            if (status === 'paid') {
                countPaid++;
                if (hp) countPaidWithHp++;
            }
        });
        
        jQuery('#selectedCount').text(selectedIds.length);
        jQuery('#selectedTotal').text(formatRupiah(totalGaji));
        jQuery('#countDraft').text(countDraft);
        jQuery('#countApproved').text(countApproved);
        jQuery('#countPaid').text(countPaidWithHp);
        
        jQuery('#btnBulkApprove').prop('disabled', countDraft === 0);
        jQuery('#btnBulkPaid').prop('disabled', countApproved === 0);
        jQuery('#btnBulkWhatsapp').prop('disabled', countPaidWithHp === 0);
        
        var statusInfo = [];
        if (countDraft > 0) statusInfo.push(countDraft + ' Draft');
        if (countApproved > 0) statusInfo.push(countApproved + ' Approved');
        if (countPaid > 0) statusInfo.push(countPaid + ' Paid');
        jQuery('#bulkStatusInfo').text(statusInfo.join(' • '));
        
        if (selectedIds.length > 0) {
            jQuery('#bulkBar').addClass('active');
        } else {
            jQuery('#bulkBar').removeClass('active');
        }
    }
    
    // ============================================
    // EVENT HANDLERS
    // ============================================
    
    function handleCheckAll() {
        jQuery('.row-check').prop('checked', jQuery(this).is(':checked'));
        updateBulkBar();
    }
    
    function handleRowCheck() {
        updateBulkBar();
        var total = jQuery('.row-check').length;
        var checked = jQuery('.row-check:checked').length;
        jQuery('#checkAll').prop('checked', total === checked);
    }
    
    function clearSelection() {
        jQuery('#checkAll, .row-check').prop('checked', false);
        updateBulkBar();
    }
    
    // ============================================
    // APPROVE
    // ============================================
    
    function showApproveModal() {
        selectedId = jQuery(this).data('id');
        var nama = jQuery(this).data('nama');
        var lapak = jQuery(this).data('lapak');
        
        jQuery('#approveNama').text(nama);
        
        if (lapak) {
            jQuery('#approveLapak').text(lapak);
            jQuery('#approveLapakInfo').show();
        } else {
            jQuery('#approveLapakInfo').hide();
        }
        
        jQuery('#modalApprove').modal('show');
    }
    
    function confirmApprove() {
        if (!selectedId) return;
        
        var btn = jQuery(this);
        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i>Proses...');
        
        var postData = { id: selectedId };
        postData[csrfName] = csrfHash;
        
        jQuery.ajax({
            url: baseUrl + 'penggajian/approve',
            type: 'POST',
            data: postData,
            dataType: 'json',
            success: function(res) {
                if (res.csrf_hash) updateCsrf(res.csrf_hash);
                jQuery('#modalApprove').modal('hide');
                
                if (res.success) { 
                    showAlert(res.message || 'Berhasil di-approve!', 'success'); 
                    location.reload(); 
                } else { 
                    showAlert('Error: ' + (res.message || 'Gagal'), 'error'); 
                }
            },
            error: function(xhr, status, error) { 
                console.error('Approve error:', error);
                showAlert('Terjadi kesalahan!', 'error'); 
            },
            complete: function() {
                btn.prop('disabled', false).html('<i class="fas fa-check mr-1"></i>Ya, Approve');
            }
        });
    }
    
    function bulkApprove() {
        var draftIds = selectedIds.filter(function(i) { return i.status === 'draft'; }).map(function(i) { return i.id; });
        
        if (draftIds.length === 0) { 
            showAlert('Tidak ada data DRAFT yang dipilih!', 'warning'); 
            return; 
        }
        
        if (!confirm('Approve ' + draftIds.length + ' data gaji?')) return;
        
        var postData = { ids: draftIds };
        postData[csrfName] = csrfHash;
        
        jQuery.ajax({
            url: baseUrl + 'penggajian/approve_batch',
            type: 'POST',
            data: postData,
            dataType: 'json',
            success: function(res) {
                if (res.csrf_hash) updateCsrf(res.csrf_hash);
                showAlert(res.message || 'Selesai', res.success ? 'success' : 'error');
                if (res.success) location.reload();
            },
            error: function() { 
                showAlert('Terjadi kesalahan!', 'error'); 
            }
        });
    }
    
    // ============================================
    // DELETE
    // ============================================
    
    function showDeleteModal() {
        selectedId = jQuery(this).data('id');
        var nama = jQuery(this).data('nama');
        jQuery('#deleteNama').text(nama);
        jQuery('#modalDelete').modal('show');
    }
    
    function confirmDelete() {
        if (!selectedId) return;
        
        var btn = jQuery(this);
        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i>Proses...');
        
        var postData = { id: selectedId };
        postData[csrfName] = csrfHash;
        
        jQuery.ajax({
            url: baseUrl + 'penggajian/delete',
            type: 'POST',
            data: postData,
            dataType: 'json',
            success: function(res) {
                if (res.csrf_hash) updateCsrf(res.csrf_hash);
                jQuery('#modalDelete').modal('hide');
                
                if (res.success) { 
                    showAlert(res.message || 'Berhasil dihapus!', 'success'); 
                    location.reload(); 
                } else { 
                    showAlert('Error: ' + (res.message || 'Gagal'), 'error'); 
                }
            },
            error: function() { 
                showAlert('Terjadi kesalahan!', 'error'); 
            },
            complete: function() {
                btn.prop('disabled', false).html('<i class="fas fa-trash mr-1"></i>Ya, Hapus');
            }
        });
    }
    
    // ============================================
    // MARK AS PAID
    // ============================================
    
    function showPaidModal() {
        selectedId = jQuery(this).data('id');
        var nama = jQuery(this).data('nama');
        var gaji = jQuery(this).data('gaji');
        var lapak = jQuery(this).data('lapak');
        
        jQuery('#paidNama').text(nama);
        jQuery('#paidGaji').text(formatRupiah(gaji));
        
        if (lapak) {
            jQuery('#paidLapak').text(lapak);
            jQuery('#paidLapakRow').show();
        } else {
            jQuery('#paidLapakRow').hide();
        }
        
        jQuery('#modalPaid').modal('show');
    }
    
    function confirmPaid() {
        if (!selectedId) return;
        
        var btn = jQuery(this);
        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i>Proses...');
        
        var postData = { id: selectedId };
        postData[csrfName] = csrfHash;
        
        jQuery.ajax({
            url: baseUrl + 'penggajian/mark_paid',
            type: 'POST',
            data: postData,
            dataType: 'json',
            success: function(res) {
                if (res.csrf_hash) updateCsrf(res.csrf_hash);
                jQuery('#modalPaid').modal('hide');
                
                if (res.success) { 
                    showAlert(res.message || 'Berhasil ditandai dibayar!', 'success'); 
                    location.reload(); 
                } else { 
                    showAlert('Error: ' + (res.message || 'Gagal'), 'error'); 
                }
            },
            error: function() { 
                showAlert('Terjadi kesalahan!', 'error'); 
            },
            complete: function() {
                btn.prop('disabled', false).html('<i class="fas fa-check mr-1"></i>Ya, Sudah Dibayar');
            }
        });
    }
    
    function bulkPaid() {
        var approvedIds = selectedIds.filter(function(i) { return i.status === 'approved'; }).map(function(i) { return i.id; });
        
        if (approvedIds.length === 0) { 
            showAlert('Tidak ada data APPROVED yang dipilih!', 'warning'); 
            return; 
        }
        
        if (!confirm('Tandai ' + approvedIds.length + ' data sebagai dibayar?')) return;
        
        var postData = { ids: approvedIds };
        postData[csrfName] = csrfHash;
        
        jQuery.ajax({
            url: baseUrl + 'penggajian/mark_paid_batch',
            type: 'POST',
            data: postData,
            dataType: 'json',
            success: function(res) {
                if (res.csrf_hash) updateCsrf(res.csrf_hash);
                showAlert(res.message || 'Selesai', res.success ? 'success' : 'error');
                if (res.success) location.reload();
            },
            error: function() { 
                showAlert('Terjadi kesalahan!', 'error'); 
            }
        });
    }
    
    // ============================================
    // WHATSAPP PDF - Single
    // ============================================
    
    function showWhatsAppModal() {
        selectedId = jQuery(this).data('id');
        var nama = jQuery(this).data('nama');
        var hp = jQuery(this).data('hp');
        var gaji = jQuery(this).data('gaji');
        var lapak = jQuery(this).data('lapak');
        
        if (!hp) { 
            showAlert('Nomor WhatsApp tidak tersedia untuk karyawan ini!\n\nSilakan lengkapi data nomor HP karyawan terlebih dahulu.', 'warning'); 
            return; 
        }
        
        jQuery('#waNama').text(nama);
        jQuery('#waHp').text(hp);
        jQuery('#waGaji').text(formatRupiah(gaji));
        
        if (lapak) {
            jQuery('#waLapak').text(lapak);
            jQuery('#waLapakInfo').show();
        } else {
            jQuery('#waLapakInfo').hide();
        }
        
        jQuery('#modalWhatsapp').modal('show');
    }
    
    function confirmWhatsApp() {
        if (!selectedId) {
            console.error('No selected ID');
            return;
        }
        
        var btn = jQuery(this);
        var originalHtml = btn.html();
        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i>Mengirim PDF...');
        
        var postData = {};
        postData[csrfName] = csrfHash;
        
        console.log('=== SENDING WHATSAPP PDF ===');
        console.log('ID:', selectedId);
        console.log('URL:', baseUrl + 'penggajian/kirim_whatsapp/' + selectedId);
        
        jQuery.ajax({
            url: baseUrl + 'penggajian/kirim_whatsapp/' + selectedId,
            type: 'POST',
            data: postData,
            dataType: 'json',
            timeout: 60000,
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': csrfHash
            },
            success: function(response) {
                console.log('Response:', response);
                
                if (response.csrf_hash) {
                    updateCsrf(response.csrf_hash);
                }
                
                jQuery('#modalWhatsapp').modal('hide');
                
                if (response.success) {
                    var msg = '✅ ' + (response.message || 'Slip PDF berhasil dikirim via WhatsApp!');
                    if (response.fuel_note) {
                        msg += '\n\n⛽ ' + response.fuel_note;
                    }
                    alert(msg);
                    setTimeout(function() {
                        location.reload();
                    }, 1000);
                } else {
                    alert('❌ Gagal: ' + (response.message || 'Terjadi kesalahan'));
                    btn.prop('disabled', false).html(originalHtml);
                }
            },
            error: function(xhr, status, error) {
                console.error('AJAX Error:', status, error);
                console.error('Response:', xhr.responseText);
                
                jQuery('#modalWhatsapp').modal('hide');
                
                var errorMsg = 'Terjadi kesalahan saat mengirim!';
                
                if (xhr.status === 400) {
                    errorMsg = 'Error 400: Request tidak valid. Kemungkinan CSRF token bermasalah.';
                } else if (xhr.status === 404) {
                    errorMsg = 'Error 404: URL tidak ditemukan.';
                } else if (xhr.status === 500) {
                    errorMsg = 'Error 500: Server error. Cek application/logs/.';
                } else if (status === 'timeout') {
                    errorMsg = 'Timeout: Server tidak merespons dalam 60 detik.';
                }
                
                alert('❌ ' + errorMsg);
                btn.prop('disabled', false).html(originalHtml);
            }
        });
    }
    
    // ============================================
    // WHATSAPP PDF - Batch
    // ============================================
    
    function showBatchWhatsAppModal() {
        var paidItems = selectedIds.filter(function(i) { return i.status === 'paid' && i.hp; });
        
        if (paidItems.length === 0) {
            var approvedCount = selectedIds.filter(function(i) { return i.status === 'approved'; }).length;
            var paidNoHp = selectedIds.filter(function(i) { return i.status === 'paid' && !i.hp; }).length;
            
            var msg = '⚠️ Tidak dapat mengirim WhatsApp!\n\n';
            
            if (approvedCount > 0) {
                msg += '📋 ' + approvedCount + ' data masih status APPROVED\n';
                msg += '   → Klik "Tandai Dibayar" terlebih dahulu\n\n';
            }
            if (paidNoHp > 0) {
                msg += '📱 ' + paidNoHp + ' data PAID tapi tidak punya nomor HP\n';
                msg += '   → Lengkapi data No. HP karyawan\n\n';
            }
            if (approvedCount === 0 && paidNoHp === 0) {
                msg += 'Pilih data dengan:\n';
                msg += '1. Status = PAID\n';
                msg += '2. Karyawan memiliki nomor WhatsApp';
            }
            
            showAlert(msg, 'warning');
            return;
        }
        
        var html = '';
        paidItems.forEach(function(item, idx) {
            html += '<tr>';
            html += '<td class="text-center">' + (idx+1) + '</td>';
            html += '<td>' + escapeHtml(item.nama) + '</td>';
            html += '<td>';
            if (item.lapak) {
                html += '<i class="fas fa-store text-info mr-1"></i>' + escapeHtml(item.lapak);
            } else {
                html += '<span class="text-muted">-</span>';
            }
            html += '</td>';
            html += '<td><span class="text-success"><i class="fab fa-whatsapp mr-1"></i>' + item.hp + '</span></td>';
            html += '<td class="text-right">' + formatRupiah(item.gaji) + '</td>';
            html += '</tr>';
        });
        
        jQuery('#batchWaCount').text(paidItems.length);
        jQuery('#batchWaList').html(html);
        jQuery('#modalBatchWhatsapp').modal('show');
    }
    
    function confirmBatchWhatsApp() {
        var paidItems = selectedIds.filter(function(i) { return i.status === 'paid' && i.hp; });
        
        if (paidItems.length === 0) return;
        
        var btn = jQuery(this);
        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i>Mengirim ' + paidItems.length + ' PDF...');
        
        var postData = { ids: paidItems.map(function(i) { return i.id; }) };
        postData[csrfName] = csrfHash;
        
        jQuery.ajax({
            url: baseUrl + 'penggajian/kirim_whatsapp_batch',
            type: 'POST',
            data: postData,
            dataType: 'json',
            timeout: 300000,
            success: function(res) {
                if (res.csrf_hash) updateCsrf(res.csrf_hash);
                jQuery('#modalBatchWhatsapp').modal('hide');
                
                if (res.success) { 
                    var summary = res.summary || {};
                    var msg = '✅ Pengiriman Selesai!\n\n';
                    msg += '📤 Berhasil: ' + (summary.success || 0) + '\n';
                    msg += '❌ Gagal: ' + (summary.failed || 0);
                    if (summary.fuel_rounded) {
                        msg += '\n\n⛽ Uang bensin pada slip sudah dibulatkan sesuai metode per lapak.';
                    }
                    showAlert(msg, 'success'); 
                    location.reload(); 
                } else { 
                    showAlert('❌ Gagal: ' + (res.message || 'Error'), 'error'); 
                }
            },
            error: function(xhr, status, error) { 
                console.error('Batch WhatsApp error:', status, error);
                if (status === 'timeout') {
                    showAlert('Timeout! Pengiriman batch terlalu lama. Cek halaman Riwayat WA untuk status.', 'warning');
                } else {
                    showAlert('Terjadi kesalahan saat mengirim batch!', 'error'); 
                }
            },
            complete: function() {
                btn.prop('disabled', false).html('<i class="fab fa-whatsapp mr-1"></i>Kirim Semua PDF');
            }
        });
    }
    
    // Public API
    return {
        init: init,
        formatRupiah: formatRupiah,
        formatNumber: formatNumber,
        getMetodeLabel: getMetodeLabel
    };
})();

// Initialize when DOM ready
(function() {
    function initModule() {
        if (typeof penggajianConfig !== 'undefined') {
            PenggajianIndex.init(penggajianConfig);
        } else {
            console.warn('penggajianConfig not found!');
        }
    }
    
    if (typeof jQuery !== 'undefined') {
        jQuery(document).ready(initModule);
    } else {
        var checkJQuery = setInterval(function() {
            if (typeof jQuery !== 'undefined') {
                clearInterval(checkJQuery);
                jQuery(document).ready(initModule);
            }
        }, 100);
    }
})();