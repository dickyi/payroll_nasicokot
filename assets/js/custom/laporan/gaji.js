/**
 * ============================================
 * FILE: assets/js/custom/laporan/gaji.js
 * JavaScript untuk halaman Laporan Gaji
 * VERSION: 2.0
 * ============================================
 * 
 * FEATURES:
 * - Select2 initialization
 * - DataTable initialization
 * - Wait for jQuery pattern
 * ============================================
 */

// ============================================
// GLOBAL CONFIG (set from PHP)
// ============================================
var LAPORAN_GAJI_CONFIG = {
    baseUrl: ''
};

// ============================================
// SET CONFIG FROM PHP
// ============================================
function setLaporanGajiConfig(config) {
    LAPORAN_GAJI_CONFIG = Object.assign(LAPORAN_GAJI_CONFIG, config);
}

// ============================================
// INITIALIZE SELECT2
// ============================================
function initSelect2($) {
    if ($.fn.select2) {
        $('.select2').select2({
            theme: 'bootstrap4',
            allowClear: true,
            placeholder: 'Pilih...'
        });
        
        console.log('✓ Select2 initialized');
    }
}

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
// INITIALIZE DATATABLE
// ============================================
function initDataTable($) {
    if (!$.fn.DataTable || !$('#tableGaji').length) {
        return;
    }
    
    // Check if already initialized
    if ($.fn.DataTable.isDataTable('#tableGaji')) {
        return;
    }
    
    try {
        $('#tableGaji').DataTable({
            "paging": true,
            "lengthChange": true,
            "searching": true,
            "ordering": true,
            "info": true,
            "autoWidth": false,
            "responsive": true,
            "pageLength": 25,
            "order": [[2, 'asc']], // Order by nama karyawan ascending
            "language": DATATABLE_INDONESIA,
            "columnDefs": [
                { "orderable": false, "targets": [0, 11] }
            ]
        });
        
        console.log('✓ DataTable initialized');
    } catch (error) {
        console.error('DataTable error:', error);
    }
}

// ============================================
// INITIALIZE PAGE
// ============================================
function initPage() {
    var $ = jQuery;
    
    console.log('=== Laporan Gaji v2.0 INITIALIZED ===');
    
    // Initialize components
    initSelect2($);
    initDataTable($);
    
    console.log('✓ All components initialized');
}

// ============================================
// WAIT FOR JQUERY PATTERN
// ============================================
(function waitForjQuery() {
    if (typeof jQuery === 'undefined') {
        setTimeout(waitForjQuery, 100);
        return;
    }
    
    jQuery(document).ready(initPage);
})();