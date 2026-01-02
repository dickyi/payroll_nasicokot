/**
 * Riwayat Pengiriman WhatsApp - JavaScript
 * Handle retry single, retry all, and modal interactions
 */

(function() {
    'use strict';
    
    // Configuration - will be set from PHP
    var config = {
        baseUrl: '',
        csrfName: '',
        csrfHash: ''
    };
    
    var currentRetryId = null;
    
    /**
     * Initialize configuration from PHP
     */
    function setConfig(baseUrl, csrfName, csrfHash) {
        config.baseUrl = baseUrl;
        config.csrfName = csrfName;
        config.csrfHash = csrfHash;
    }
    
    /**
     * Update CSRF hash after AJAX response
     */
    function updateCsrf(newHash) {
        if (newHash) {
            config.csrfHash = newHash;
        }
    }
    
    /**
     * Show modal (compatible with Bootstrap 4 & 5)
     */
    function showModal(modalId) {
        var modalElement = document.getElementById(modalId);
        if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
            var modal = new bootstrap.Modal(modalElement);
            modal.show();
        } else if (typeof jQuery !== 'undefined') {
            jQuery('#' + modalId).modal('show');
        }
    }
    
    /**
     * Hide modal (compatible with Bootstrap 4 & 5)
     */
    function hideModal(modalId) {
        var modalElement = document.getElementById(modalId);
        if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
            var modalInstance = bootstrap.Modal.getInstance(modalElement);
            if (modalInstance) {
                modalInstance.hide();
            } else if (typeof jQuery !== 'undefined') {
                jQuery('#' + modalId).modal('hide');
            }
        } else if (typeof jQuery !== 'undefined') {
            jQuery('#' + modalId).modal('hide');
        }
    }
    
    /**
     * Handle single retry button click
     */
    function handleRetryClick(e) {
        e.preventDefault();
        var button = this;
        currentRetryId = button.getAttribute('data-id');
        var namaKaryawan = button.getAttribute('data-nama');
        
        document.getElementById('retryNama').textContent = namaKaryawan;
        showModal('modalRetry');
    }
    
    /**
     * Handle confirm retry button click
     */
    function handleConfirmRetry() {
        if (!currentRetryId) return;
        
        var btn = document.getElementById('btnConfirmRetry');
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Mengirim...';
        
        var postData = {};
        postData[config.csrfName] = config.csrfHash;
        
        jQuery.ajax({
            url: config.baseUrl + 'penggajian/kirim_whatsapp/' + currentRetryId,
            type: 'POST',
            data: postData,
            dataType: 'json',
            success: function(res) {
                if (res.csrf_hash) {
                    updateCsrf(res.csrf_hash);
                }
                
                hideModal('modalRetry');
                
                if (res.success) {
                    alert(res.message || 'Berhasil dikirim ulang!');
                    location.reload();
                } else {
                    alert('Gagal: ' + (res.message || 'Unknown error'));
                }
            },
            error: function(xhr) {
                console.error('AJAX Error:', xhr.responseText);
                alert('Terjadi kesalahan! Silakan refresh halaman.');
            },
            complete: function() {
                btn.disabled = false;
                btn.innerHTML = '<i class="fab fa-whatsapp me-1"></i>Kirim Sekarang';
                currentRetryId = null;
            }
        });
    }
    
    /**
     * Handle retry all failed button click
     */
    function handleRetryAllFailed() {
        if (!confirm('Kirim ulang semua slip yang gagal?')) {
            return;
        }
        
        var btn = this;
        var originalText = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Mengirim...';
        
        var postData = {};
        postData[config.csrfName] = config.csrfHash;
        
        jQuery.ajax({
            url: config.baseUrl + 'penggajian/retry_all_failed',
            type: 'POST',
            data: postData,
            dataType: 'json',
            success: function(res) {
                if (res.csrf_hash) {
                    updateCsrf(res.csrf_hash);
                }
                
                if (res.success) {
                    alert(res.message || 'Selesai mengirim ulang!');
                    location.reload();
                } else {
                    alert('Gagal: ' + (res.message || 'Unknown error'));
                }
            },
            error: function(xhr) {
                console.error('AJAX Error:', xhr.responseText);
                alert('Terjadi kesalahan! Silakan refresh halaman.');
            },
            complete: function() {
                btn.disabled = false;
                btn.innerHTML = originalText;
            }
        });
    }
    
    /**
     * Attach event listeners using event delegation
     */
    function attachEventListeners() {
        // Single retry buttons (using event delegation)
        jQuery(document).on('click', '.btn-retry', handleRetryClick);
        
        // Confirm retry button
        var btnConfirmRetry = document.getElementById('btnConfirmRetry');
        if (btnConfirmRetry) {
            btnConfirmRetry.addEventListener('click', handleConfirmRetry);
        }
        
        // Retry all failed button
        var btnRetryAll = document.getElementById('btnRetryAll');
        if (btnRetryAll) {
            btnRetryAll.addEventListener('click', handleRetryAllFailed);
        }
        
        console.log('All event handlers registered');
    }
    
    /**
     * Initialize the module
     */
    function init() {
        console.log('=== RIWAYAT PENGIRIMAN INITIALIZED ===');
        attachEventListeners();
    }
    
    /**
     * Wait for jQuery to be available
     */
    function waitForJQuery() {
        if (typeof jQuery !== 'undefined') {
            jQuery(document).ready(init);
        } else {
            setTimeout(waitForJQuery, 100);
        }
    }
    
    // Public API
    window.RiwayatPengiriman = {
        setConfig: setConfig,
        init: init
    };
    
    // Auto-initialize when DOM is ready
    waitForJQuery();
    
})();