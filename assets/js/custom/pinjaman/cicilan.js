/**
 * ============================================
 * FILE: assets/js/custom/pinjaman/cicilan.js
 * JavaScript untuk halaman Daftar Cicilan Pinjaman
 * VERSION: 2.0
 * ============================================
 * 
 * FEATURES:
 * - DataTable initialization (inline language - CORS fix)
 * - Custom sorting for formatted numbers
 * - Optional auto-submit on filter change
 * - Wait for dependencies pattern
 * ============================================
 */

// ============================================
// INDONESIAN LANGUAGE FOR DATATABLE (INLINE - CORS fix)
// ============================================
var DATATABLE_INDONESIA = {
    "emptyTable": "Tidak ada cicilan untuk periode ini",
    "info": "Menampilkan _START_ sampai _END_ dari _TOTAL_ entri",
    "infoEmpty": "Menampilkan 0 sampai 0 dari 0 entri",
    "infoFiltered": "(disaring dari _MAX_ total entri)",
    "thousands": ".",
    "lengthMenu": "Tampilkan _MENU_ entri",
    "loadingRecords": "Memuat...",
    "processing": "Memproses...",
    "search": "Cari:",
    "zeroRecords": "Tidak ada data ditemukan",
    "paginate": {
        "first": "Pertama",
        "last": "Terakhir",
        "next": "Selanjutnya",
        "previous": "Sebelumnya"
    }
};

// ============================================
// MAIN INITIALIZATION
// ============================================
(function waitForDependencies() {
    if (typeof jQuery === 'undefined') {
        setTimeout(waitForDependencies, 100);
        return;
    }
    
    jQuery(document).ready(function($) {
        
        console.log('=== Pinjaman Cicilan v2.0 INITIALIZED ===');
        
        // ============================================
        // INITIALIZE DATATABLE
        // ============================================
        initDataTable($);
        
        // ============================================
        // FILTER AUTO-SUBMIT (Optional)
        // ============================================
        initFilterAutoSubmit($);
        
        console.log('✓ All components initialized');
        
    });
})();

// ============================================
// INITIALIZE DATATABLE
// ============================================
function initDataTable($) {
    if (!$.fn.DataTable) {
        console.warn('DataTable not available');
        return;
    }
    
    var $table = $('#tabel-cicilan');
    if (!$table.length) {
        console.warn('Table #tabel-cicilan not found');
        return;
    }
    
    // Check if already initialized
    if ($.fn.DataTable.isDataTable('#tabel-cicilan')) {
        console.log('DataTable already initialized');
        return;
    }
    
    try {
        $table.DataTable({
            "paging": false,
            "lengthChange": false,
            "searching": true,
            "ordering": true,
            "info": false,
            "autoWidth": false,
            "responsive": true,
            "order": [[1, 'asc']], // Sort by nama karyawan
            "columnDefs": [
                { "orderable": false, "targets": [0] }, // No tidak bisa di-sort
                { 
                    // Custom sorting untuk kolom jumlah (hapus Rp dan titik)
                    "type": "num",
                    "targets": [6, 7],
                    "render": function(data, type, row) {
                        if (type === 'sort' || type === 'type') {
                            // Extract number for sorting
                            var num = data.replace(/[^\d]/g, '');
                            return parseInt(num) || 0;
                        }
                        return data;
                    }
                }
            ],
            "language": DATATABLE_INDONESIA
        });
        
        console.log('✓ DataTable initialized');
    } catch (error) {
        console.error('DataTable initialization error:', error);
        
        // Fallback - simple DataTable
        try {
            $table.DataTable({
                "paging": false,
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
// FILTER AUTO-SUBMIT (Optional - Uncomment to enable)
// ============================================
function initFilterAutoSubmit($) {
    // Uncomment baris di bawah untuk enable auto-submit saat filter berubah
    /*
    $('#filter-bulan, #filter-tahun').on('change', function() {
        console.log('Filter changed, auto-submitting...');
        $('#form-filter').submit();
    });
    
    console.log('✓ Filter auto-submit enabled');
    */
    
    // Disabled by default - user harus klik tombol Tampilkan
    console.log('✓ Filter handlers initialized (manual submit)');
}