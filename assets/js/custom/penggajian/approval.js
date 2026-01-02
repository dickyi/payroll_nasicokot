/**
 * Approval Penggajian JavaScript
 * Handles approval functionality for salary management
 */
(function() {
    'use strict';
    
    // Global variables - will be set from PHP
    var ApprovalConfig = window.ApprovalConfig || {
        baseUrl: '',
        csrfName: '',
        csrfHash: ''
    };
    
    var selectedId = null;
    var selectedIds = [];
    var selectedData = [];
    
    /**
     * Format number to Indonesian Rupiah format
     */
    function formatRupiah(num) {
        return new Intl.NumberFormat('id-ID').format(num);
    }
    
    /**
     * Update CSRF token after AJAX request
     */
    function updateCsrfToken(newToken) {
        if (newToken) {
            ApprovalConfig.csrfHash = newToken;
            jQuery('#csrf_token_hash').val(newToken);
        }
    }
    
    /**
     * Update bulk action bar based on selected items
     */
    function updateBulkBar() {
        selectedIds = [];
        selectedData = [];
        var totalGaji = 0;
        
        jQuery('.row-check:checked').each(function() {
            selectedIds.push(jQuery(this).val());
            selectedData.push({
                id: jQuery(this).val(),
                nama: jQuery(this).data('nama'),
                gaji: jQuery(this).data('gaji'),
                lapak: jQuery(this).data('lapak') || ''
            });
            totalGaji += parseInt(jQuery(this).data('gaji') || 0);
        });
        
        jQuery('#selectedCount').text(selectedIds.length);
        jQuery('#selectedTotal').text(formatRupiah(totalGaji));
        
        if (selectedIds.length > 0) {
            jQuery('#bulkBar').addClass('show');
        } else {
            jQuery('#bulkBar').removeClass('show');
        }
        
        // Update row selection visual
        jQuery('tbody tr').removeClass('selected');
        jQuery('.row-check:checked').closest('tr').addClass('selected');
    }
    
    /**
     * Initialize checkbox handlers
     */
    function initCheckboxHandlers() {
        // Check All checkbox
        jQuery('#checkAll').on('change', function() {
            jQuery('.row-check').prop('checked', jQuery(this).is(':checked'));
            updateBulkBar();
        });
        
        // Individual row checkbox
        jQuery(document).on('change', '.row-check', function() {
            updateBulkBar();
            var total = jQuery('.row-check').length;
            var checked = jQuery('.row-check:checked').length;
            jQuery('#checkAll').prop('checked', total === checked);
        });
        
        // Clear selection button
        jQuery('#btnClearSelection').on('click', function() {
            jQuery('#checkAll, .row-check').prop('checked', false);
            updateBulkBar();
        });
    }
    
    /**
     * Initialize quick select handlers
     */
    function initQuickSelectHandlers() {
        // Quick select buttons
        jQuery(document).on('click', '.quick-select', function() {
            var action = jQuery(this).data('action');
            
            jQuery('.row-check').prop('checked', false);
            
            if (action === 'all') {
                jQuery('.row-check').prop('checked', true);
            } else if (action === 'above') {
                var amount = jQuery(this).data('amount');
                jQuery('tbody tr').each(function() {
                    var gaji = parseInt(jQuery(this).data('gaji') || 0);
                    if (gaji > amount) {
                        jQuery(this).find('.row-check').prop('checked', true);
                    }
                });
            } else if (action === 'below') {
                var amount = jQuery(this).data('amount');
                jQuery('tbody tr').each(function() {
                    var gaji = parseInt(jQuery(this).data('gaji') || 0);
                    if (gaji > 0 && gaji < amount) {
                        jQuery(this).find('.row-check').prop('checked', true);
                    }
                });
            }
            
            updateBulkBar();
            
            var total = jQuery('.row-check').length;
            var checked = jQuery('.row-check:checked').length;
            jQuery('#checkAll').prop('checked', total === checked);
        });
        
        // Quick select by lapak
        jQuery(document).on('click', '.quick-select-lapak', function() {
            var lapakId = jQuery(this).data('lapak-id');
            
            jQuery('.row-check').prop('checked', false);
            
            if (lapakId) {
                jQuery('tr[data-lapak="' + lapakId + '"] .row-check').prop('checked', true);
            }
            
            updateBulkBar();
            
            var total = jQuery('.row-check').length;
            var checked = jQuery('.row-check:checked').length;
            jQuery('#checkAll').prop('checked', total === checked);
        });
    }
    
    /**
     * Initialize single approve handlers
     */
    function initSingleApproveHandlers() {
        // Open single approve modal
        jQuery(document).on('click', '.btn-approve', function(e) {
            e.preventDefault();
            
            selectedId = jQuery(this).data('id');
            var nama = jQuery(this).data('nama');
            var gaji = jQuery(this).data('gaji');
            var lapak = jQuery(this).data('lapak');
            
            jQuery('#approveNama').text(nama);
            jQuery('#approveGaji').text('Rp ' + formatRupiah(gaji));
            
            if (lapak && lapak !== '') {
                jQuery('#approveLapak').text(lapak);
                jQuery('#approveLapakRow').show();
            } else {
                jQuery('#approveLapakRow').hide();
            }
            
            var modal = new bootstrap.Modal(document.getElementById('modalApprove'));
            modal.show();
        });
        
        // Confirm single approve
        jQuery('#btnConfirmApprove').on('click', function() {
            if (!selectedId) {
                alert('ID tidak valid!');
                return;
            }
            
            var btn = jQuery(this);
            btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-1"></i>Processing...');
            
            var postData = { id: selectedId };
            postData[ApprovalConfig.csrfName] = ApprovalConfig.csrfHash;
            
            jQuery.ajax({
                url: ApprovalConfig.baseUrl + 'penggajian/approve',
                type: 'POST',
                data: postData,
                dataType: 'json',
                success: function(response) {
                    if (response.csrf_hash) {
                        updateCsrfToken(response.csrf_hash);
                    }
                    
                    if (response.success) {
                        alert(response.message || 'Berhasil di-approve!');
                        location.reload();
                    } else {
                        alert('Error: ' + (response.message || 'Gagal approve'));
                        btn.prop('disabled', false).html('<i class="fas fa-check me-1"></i>Ya, Approve');
                    }
                },
                error: function(xhr, status, error) {
                    if (xhr.status === 403) {
                        alert('Session expired. Halaman akan di-refresh.');
                        location.reload();
                    } else {
                        alert('Terjadi kesalahan: ' + error);
                        btn.prop('disabled', false).html('<i class="fas fa-check me-1"></i>Ya, Approve');
                    }
                }
            });
        });
    }
    
    /**
     * Initialize batch approve handlers
     */
    function initBatchApproveHandlers() {
        // Open batch approve modal
        jQuery('#btnApproveSelected').on('click', function() {
            if (selectedIds.length === 0) {
                alert('Pilih data terlebih dahulu!');
                return;
            }
            
            var html = '';
            var totalGaji = 0;
            
            selectedData.forEach(function(item) {
                html += '<div class="preview-item">';
                html += '<div>';
                html += '<span class="name">' + item.nama + '</span>';
                if (item.lapak) {
                    html += '<span class="lapak-badge"><i class="fas fa-store me-1"></i>' + item.lapak + '</span>';
                }
                html += '</div>';
                html += '<span class="amount">Rp ' + formatRupiah(item.gaji) + '</span>';
                html += '</div>';
                totalGaji += parseInt(item.gaji);
            });
            
            jQuery('#previewList').html(html);
            jQuery('#batchCount').text(selectedData.length);
            jQuery('#summaryCount').text(selectedData.length + ' orang');
            jQuery('#summaryTotal').text('Rp ' + formatRupiah(totalGaji));
            
            var modal = new bootstrap.Modal(document.getElementById('modalApproveBatch'));
            modal.show();
        });
        
        // Confirm batch approve
        jQuery('#btnConfirmBatchApprove').on('click', function() {
            if (selectedIds.length === 0) {
                alert('Tidak ada data yang dipilih!');
                return;
            }
            
            var btn = jQuery(this);
            btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-1"></i>Processing...');
            
            var postData = { ids: selectedIds };
            postData[ApprovalConfig.csrfName] = ApprovalConfig.csrfHash;
            
            jQuery.ajax({
                url: ApprovalConfig.baseUrl + 'penggajian/approve_batch',
                type: 'POST',
                data: postData,
                dataType: 'json',
                success: function(response) {
                    if (response.csrf_hash) {
                        updateCsrfToken(response.csrf_hash);
                    }
                    
                    var modal = bootstrap.Modal.getInstance(document.getElementById('modalApproveBatch'));
                    if (modal) modal.hide();
                    
                    if (response.success) {
                        alert(response.message || 'Berhasil di-approve!');
                        location.reload();
                    } else {
                        alert('Error: ' + (response.message || 'Gagal approve'));
                        btn.prop('disabled', false).html('<i class="fas fa-check-double me-1"></i>Approve Semua');
                    }
                },
                error: function(xhr, status, error) {
                    if (xhr.status === 403) {
                        alert('Session expired. Halaman akan di-refresh.');
                        location.reload();
                    } else {
                        alert('Terjadi kesalahan: ' + error);
                        btn.prop('disabled', false).html('<i class="fas fa-check-double me-1"></i>Approve Semua');
                    }
                }
            });
        });
    }
    
    /**
     * Initialize filter handlers
     */
    function initFilterHandlers() {
        // Auto submit on filter change
        jQuery('#filterBulan, #filterTahun, #filterDivisi, #filterLapak, #filterSort').on('change', function() {
            jQuery('#formFilter').submit();
        });
    }
    
    /**
     * Initialize card collapse toggle
     */
    function initCardCollapseHandlers() {
        jQuery(document).on('click', '[data-card-widget="collapse"]', function() {
            var card = jQuery(this).closest('.statistik-card');
            var cardBody = card.find('.card-body');
            var icon = jQuery(this).find('i');
            
            if (card.hasClass('collapsed-card')) {
                card.removeClass('collapsed-card');
                cardBody.slideDown(200);
                icon.removeClass('fa-plus').addClass('fa-minus');
            } else {
                card.addClass('collapsed-card');
                cardBody.slideUp(200);
                icon.removeClass('fa-minus').addClass('fa-plus');
            }
        });
    }
    
    /**
     * Initialize all handlers
     */
    function initApproval() {
        console.log('=== APPROVAL PAGE INITIALIZED ===');
        
        initCheckboxHandlers();
        initQuickSelectHandlers();
        initSingleApproveHandlers();
        initBatchApproveHandlers();
        initFilterHandlers();
        initCardCollapseHandlers();
    }
    
    /**
     * Wait for jQuery and initialize
     */
    function waitForJQuery() {
        if (typeof jQuery !== 'undefined') {
            jQuery(document).ready(function() {
                initApproval();
            });
        } else {
            setTimeout(waitForJQuery, 100);
        }
    }
    
    // Start initialization
    waitForJQuery();
    
    // Expose config setter for PHP
    window.setApprovalConfig = function(config) {
        ApprovalConfig = config;
    };
    
})();