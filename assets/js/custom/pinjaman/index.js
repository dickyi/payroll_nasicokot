/**
 * ============================================
 * FILE: assets/js/custom/pinjaman/index.js
 * JavaScript untuk halaman Daftar Pinjaman
 * VERSION: 2.0
 * ============================================
 * 
 * FEATURES:
 * - Select2 initialization
 * - DataTable initialization (inline language - CORS fix)
 * - SweetAlert2 confirmations (batalkan, lunasi, hapus)
 * - Wait for dependencies pattern
 * ============================================
 */

// ============================================
// INDONESIAN LANGUAGE FOR DATATABLE (INLINE - CORS fix)
// ============================================
var DATATABLE_INDONESIA = {
    "emptyTable": "Tidak ada data yang tersedia",
    "info": "Menampilkan _START_ sampai _END_ dari _TOTAL_ entri",
    "infoEmpty": "Menampilkan 0 sampai 0 dari 0 entri",
    "infoFiltered": "(disaring dari _MAX_ total entri)",
    "thousands": ".",
    "lengthMenu": "Tampilkan _MENU_ entri",
    "loadingRecords": "Memuat...",
    "processing": "Memproses...",
    "search": "Cari:",
    "zeroRecords": "Tidak ditemukan data yang cocok",
    "paginate": {
        "first": "Pertama",
        "last": "Terakhir",
        "next": "Selanjutnya",
        "previous": "Sebelumnya"
    }
};

// ============================================
// INITIALIZE SELECT2
// ============================================
function initSelect2($) {
    if ($.fn.select2) {
        $('.select2').select2({
            theme: 'bootstrap4',
            width: '100%',
            allowClear: true,
            placeholder: 'Pilih...'
        });
        
        console.log('✓ Select2 initialized');
    }
}

// ============================================
// INITIALIZE DATATABLE
// ============================================
function initDataTable($) {
    if (!$.fn.DataTable) {
        console.warn('DataTable not available');
        return;
    }
    
    var table = $('#tabel-pinjaman');
    if (!table.length) {
        console.warn('Table #tabel-pinjaman not found');
        return;
    }
    
    // Check if already initialized
    if ($.fn.DataTable.isDataTable('#tabel-pinjaman')) {
        console.log('DataTable already initialized');
        return;
    }
    
    try {
        table.DataTable({
            "paging": true,
            "lengthChange": true,
            "searching": true,
            "ordering": true,
            "info": true,
            "autoWidth": false,
            "responsive": true,
            "pageLength": 25,
            "order": [[1, 'desc']], // Order by kode pinjaman descending
            "language": DATATABLE_INDONESIA,
            "columnDefs": [
                { "orderable": false, "targets": [0, 9] } // No, Aksi tidak bisa di-sort
            ]
        });
        
        console.log('✓ DataTable initialized');
    } catch (error) {
        console.error('DataTable initialization error:', error);
        // Fallback
        try {
            table.DataTable({
                "paging": true,
                "searching": true,
                "language": DATATABLE_INDONESIA
            });
            console.log('✓ DataTable initialized (fallback)');
        } catch (e) {
            console.error('DataTable fallback failed:', e);
        }
    }
}

// ============================================
// INITIALIZE SWEETALERT CONFIRMATIONS
// ============================================
function initConfirmations($) {
    // Check if SweetAlert2 is available
    if (typeof Swal === 'undefined') {
        console.warn('SweetAlert2 not available, using native confirm');
        initNativeConfirmations($);
        return;
    }
    
    // Konfirmasi Batalkan Pinjaman
    $(document).on('click', '.btn-batalkan', function(e) {
        e.preventDefault();
        var url = $(this).attr('href');
        var kode = $(this).data('kode');
        
        Swal.fire({
            title: 'Batalkan Pinjaman?',
            html: 'Pinjaman <strong>' + kode + '</strong> akan dibatalkan.<br>Semua cicilan yang belum terbayar akan dihapus.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: '<i class="fas fa-ban"></i> Ya, Batalkan!',
            cancelButtonText: '<i class="fas fa-times"></i> Tidak',
            reverseButtons: true
        }).then(function(result) {
            if (result.isConfirmed) {
                window.location.href = url;
            }
        });
    });
    
    // Konfirmasi Lunasi Pinjaman
    $(document).on('click', '.btn-lunasi', function(e) {
        e.preventDefault();
        var url = $(this).attr('href');
        var kode = $(this).data('kode');
        var sisa = $(this).data('sisa');
        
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
                window.location.href = url;
            }
        });
    });
    
    // Konfirmasi Hapus Permanen
    $(document).on('click', '.btn-hapus', function(e) {
        e.preventDefault();
        var url = $(this).attr('href');
        var kode = $(this).data('kode');
        
        Swal.fire({
            title: 'Hapus Permanen?',
            html: 'Pinjaman <strong>' + kode + '</strong> akan dihapus permanen.<br>' +
                  '<span class="text-danger">Aksi ini tidak bisa dibatalkan!</span>',
            icon: 'error',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: '<i class="fas fa-trash"></i> Ya, Hapus!',
            cancelButtonText: '<i class="fas fa-times"></i> Batal',
            reverseButtons: true
        }).then(function(result) {
            if (result.isConfirmed) {
                window.location.href = url;
            }
        });
    });
    
    console.log('✓ SweetAlert2 confirmations initialized');
}

// ============================================
// FALLBACK: NATIVE CONFIRMATIONS
// ============================================
function initNativeConfirmations($) {
    // Konfirmasi Batalkan
    $(document).on('click', '.btn-batalkan', function(e) {
        var kode = $(this).data('kode');
        if (!confirm('Batalkan pinjaman ' + kode + '?\n\nSemua cicilan yang belum terbayar akan dihapus.')) {
            e.preventDefault();
        }
    });
    
    // Konfirmasi Lunasi
    $(document).on('click', '.btn-lunasi', function(e) {
        var kode = $(this).data('kode');
        var sisa = $(this).data('sisa');
        if (!confirm('Lunasi pinjaman ' + kode + ' sekarang?\n\nSisa hutang: Rp ' + sisa)) {
            e.preventDefault();
        }
    });
    
    // Konfirmasi Hapus
    $(document).on('click', '.btn-hapus', function(e) {
        var kode = $(this).data('kode');
        if (!confirm('HAPUS PERMANEN pinjaman ' + kode + '?\n\nAksi ini tidak bisa dibatalkan!')) {
            e.preventDefault();
        }
    });
    
    console.log('✓ Native confirmations initialized');
}

// ============================================
// INITIALIZE PAGE
// ============================================
function initPage() {
    var $ = jQuery;
    
    console.log('=== Pinjaman Index v2.0 INITIALIZED ===');
    
    // Initialize components
    initSelect2($);
    initDataTable($);
    initConfirmations($);
    
    console.log('✓ All components initialized');
}

// ============================================
// WAIT FOR DEPENDENCIES
// ============================================
(function waitForDependencies() {
    // Check for jQuery
    if (typeof jQuery === 'undefined') {
        setTimeout(waitForDependencies, 100);
        return;
    }
    
    jQuery(document).ready(initPage);
})();