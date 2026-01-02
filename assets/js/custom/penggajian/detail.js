/**
 * Detail Slip Gaji - JavaScript
 * Handle approve, delete, bayar, and WhatsApp PDF actions
 */

(function() {
    'use strict';
    
    // Configuration - will be set from PHP
    var config = {
        baseUrl: '',
        penggajianId: 0,
        csrfName: '',
        csrfHash: ''
    };
    
    /**
     * Initialize configuration from PHP
     */
    function setConfig(baseUrl, penggajianId, csrfName, csrfHash) {
        config.baseUrl = baseUrl;
        config.penggajianId = penggajianId;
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
     * Handle Approve button click
     */
    function handleApproveClick() {
        showModal('modalApprove');
    }
    
    /**
     * Handle Delete button click
     */
    function handleDeleteClick() {
        showModal('modalDelete');
    }
    
    /**
     * Handle Bayar button click
     */
    function handleBayarClick() {
        showModal('modalBayar');
    }
    
    /**
     * Handle Confirm Bayar button click
     */
    function handleConfirmBayar() {
        var btn = document.getElementById('btnConfirmBayar');
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i>Memproses...';
        
        window.location.href = config.baseUrl + 'penggajian/mark_paid/' + config.penggajianId;
    }
    
    /**
     * Handle WhatsApp button click
     */
    function handleWhatsappClick() {
        showModal('modalWhatsapp');
    }
    
    /**
     * Handle Confirm WhatsApp button click
     */
    function handleConfirmWhatsapp() {
        var btn = document.getElementById('btnConfirmWhatsapp');
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i>Mengirim PDF...';
        
        var postData = {};
        postData[config.csrfName] = config.csrfHash;
        
        jQuery.ajax({
            url: config.baseUrl + 'penggajian/kirim_whatsapp/' + config.penggajianId,
            type: 'POST',
            data: postData,
            dataType: 'json',
            timeout: 60000,
            success: function(response) {
                hideModal('modalWhatsapp');
                
                if (response.csrf_hash) {
                    updateCsrf(response.csrf_hash);
                }
                
                if (response.success) {
                    alert('✅ Slip gaji PDF berhasil dikirim via WhatsApp!');
                    location.reload();
                } else {
                    alert('❌ Gagal mengirim: ' + (response.message || 'Unknown error'));
                }
            },
            error: function(xhr, status, error) {
                if (status === 'timeout') {
                    alert('Timeout! Pengiriman terlalu lama. Silakan coba lagi.');
                } else {
                    alert('Terjadi kesalahan: ' + error);
                }
            },
            complete: function() {
                btn.disabled = false;
                btn.innerHTML = '<i class="fab fa-whatsapp mr-1"></i>Kirim PDF Sekarang';
            }
        });
    }
    
    /**
     * Attach event listeners
     */
    function attachEventListeners() {
        // Approve button
        var btnApprove = document.getElementById('btnApprove');
        if (btnApprove) {
            btnApprove.addEventListener('click', handleApproveClick);
        }
        
        // Delete button
        var btnDelete = document.getElementById('btnDelete');
        if (btnDelete) {
            btnDelete.addEventListener('click', handleDeleteClick);
        }
        
        // Bayar button
        var btnBayar = document.getElementById('btnBayar');
        if (btnBayar) {
            btnBayar.addEventListener('click', handleBayarClick);
        }
        
        // Confirm Bayar button
        var btnConfirmBayar = document.getElementById('btnConfirmBayar');
        if (btnConfirmBayar) {
            btnConfirmBayar.addEventListener('click', handleConfirmBayar);
        }
        
        // WhatsApp button
        var btnWhatsapp = document.getElementById('btnWhatsapp');
        if (btnWhatsapp) {
            btnWhatsapp.addEventListener('click', handleWhatsappClick);
        }
        
        // Confirm WhatsApp button
        var btnConfirmWhatsapp = document.getElementById('btnConfirmWhatsapp');
        if (btnConfirmWhatsapp) {
            btnConfirmWhatsapp.addEventListener('click', handleConfirmWhatsapp);
        }
        
        console.log('Detail slip gaji event handlers attached');
    }
    
    /**
     * Initialize the module
     */
    function init() {
        console.log('=== DETAIL SLIP GAJI INITIALIZED ===');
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
    window.DetailSlipGaji = {
        setConfig: setConfig,
        init: init
    };
    
    // Auto-initialize when DOM is ready
    waitForJQuery();
    
})();