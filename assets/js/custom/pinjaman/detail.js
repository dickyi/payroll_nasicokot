/**
 * ============================================
 * FILE: assets/js/custom/pinjaman/detail.js
 * JavaScript untuk halaman Detail Pinjaman
 * VERSION: 2.0
 * ============================================
 * 
 * FEATURES:
 * - SweetAlert2 confirmation dialogs
 * - Batalkan pinjaman action
 * - Lunasi pinjaman action
 * - Hapus permanen action
 * - Form submit with CSRF
 * - Fallback to native confirm
 * - Wait for dependencies pattern
 * ============================================
 */

// ============================================
// GLOBAL CONFIG (set from PHP)
// ============================================
var PINJAMAN_DETAIL_CONFIG = {
    baseUrl: '',
    batalkanUrl: '',
    lunasiUrl: '',
    hapusUrl: ''
};

// ============================================
// SET CONFIG FROM PHP
// ============================================
function setPinjamanDetailConfig(config) {
    PINJAMAN_DETAIL_CONFIG = Object.assign(PINJAMAN_DETAIL_CONFIG, config);
}

// ============================================
// MAIN INITIALIZATION
// ============================================
(function waitForDependencies() {
    if (typeof jQuery === 'undefined') {
        setTimeout(waitForDependencies, 100);
        return;
    }
    
    jQuery(document).ready(function($) {
        
        console.log('=== Pinjaman Detail v2.0 INITIALIZED ===');
        
        // Check if SweetAlert2 is available
        var hasSwal = (typeof Swal !== 'undefined');
        
        if (!hasSwal) {
            console.warn('SweetAlert2 not available, using native confirm');
        }
        
        // ============================================
        // BATALKAN PINJAMAN
        // ============================================
        $(document).on('click', '.btn-batalkan', function(e) {
            e.preventDefault();
            
            var id = $(this).data('id');
            var kode = $(this).data('kode');
            var $form = $('#form-batalkan');
            var actionUrl = PINJAMAN_DETAIL_CONFIG.batalkanUrl + id;
            
            if (hasSwal) {
                Swal.fire({
                    title: 'Batalkan Pinjaman?',
                    html: 'Pinjaman <strong>' + kode + '</strong> akan dibatalkan.<br>Semua cicilan akan dihapus.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#3085d6',
                    confirmButtonText: '<i class="fas fa-ban"></i> Ya, Batalkan!',
                    cancelButtonText: '<i class="fas fa-times"></i> Tidak',
                    reverseButtons: true
                }).then(function(result) {
                    if (result.isConfirmed) {
                        $form.attr('action', actionUrl);
                        $form.submit();
                    }
                });
            } else {
                if (confirm('Batalkan pinjaman ' + kode + '?\n\nSemua cicilan akan dihapus.')) {
                    $form.attr('action', actionUrl);
                    $form.submit();
                }
            }
        });
        
        console.log('✓ Batalkan handler initialized');
        
        // ============================================
        // LUNASI PINJAMAN
        // ============================================
        $(document).on('click', '.btn-lunasi', function(e) {
            e.preventDefault();
            
            var id = $(this).data('id');
            var kode = $(this).data('kode');
            var sisa = $(this).data('sisa');
            var $form = $('#form-lunasi');
            var actionUrl = PINJAMAN_DETAIL_CONFIG.lunasiUrl + id;
            
            if (hasSwal) {
                Swal.fire({
                    title: 'Lunasi Pinjaman Sekarang?',
                    html: 'Pinjaman <strong>' + kode + '</strong> akan dilunasi.<br>' +
                          'Sisa hutang: <strong class="text-danger">Rp ' + sisa + '</strong><br><br>' +
                          '<small class="text-muted">Cicilan yang belum dibayar akan dihapus dari tabel potongan.</small>',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonColor: '#28a745',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: '<i class="fas fa-check-double"></i> Ya, Lunasi!',
                    cancelButtonText: '<i class="fas fa-times"></i> Batal',
                    reverseButtons: true
                }).then(function(result) {
                    if (result.isConfirmed) {
                        $form.attr('action', actionUrl);
                        $form.submit();
                    }
                });
            } else {
                if (confirm('Lunasi pinjaman ' + kode + ' sekarang?\n\nSisa hutang: Rp ' + sisa)) {
                    $form.attr('action', actionUrl);
                    $form.submit();
                }
            }
        });
        
        console.log('✓ Lunasi handler initialized');
        
        // ============================================
        // HAPUS PINJAMAN PERMANEN
        // ============================================
        $(document).on('click', '.btn-hapus', function(e) {
            e.preventDefault();
            
            var id = $(this).data('id');
            var kode = $(this).data('kode');
            var $form = $('#form-hapus');
            var actionUrl = PINJAMAN_DETAIL_CONFIG.hapusUrl + id;
            
            if (hasSwal) {
                Swal.fire({
                    title: 'Hapus Pinjaman Permanen?',
                    html: 'Pinjaman <strong>' + kode + '</strong> akan dihapus secara permanen.<br>' +
                          '<span class="text-danger"><strong>Data tidak dapat dikembalikan!</strong></span>',
                    icon: 'error',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: '<i class="fas fa-trash"></i> Ya, Hapus Permanen!',
                    cancelButtonText: '<i class="fas fa-times"></i> Batal',
                    reverseButtons: true
                }).then(function(result) {
                    if (result.isConfirmed) {
                        $form.attr('action', actionUrl);
                        $form.submit();
                    }
                });
            } else {
                if (confirm('HAPUS PERMANEN pinjaman ' + kode + '?\n\nData tidak dapat dikembalikan!')) {
                    $form.attr('action', actionUrl);
                    $form.submit();
                }
            }
        });
        
        console.log('✓ Hapus handler initialized');
        console.log('✓ All components initialized');
        
    });
})();