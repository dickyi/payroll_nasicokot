/**
 * ============================================
 * FILE: assets/js/custom/laporan/kehadiran.js
 * JavaScript untuk halaman Laporan Kehadiran
 * VERSION: 2.0
 * ============================================
 * 
 * FEATURES:
 * - Select2 initialization
 * - DataTable initialization (inline language - CORS fix)
 * - Chart.js doughnut chart for attendance distribution
 * - Wait for dependencies pattern
 * ============================================
 */

// ============================================
// GLOBAL CONFIG (set from PHP)
// ============================================
var LAPORAN_KEHADIRAN_CONFIG = {
    baseUrl: '',
    chartData: {
        kerja: 0,
        izin: 0,
        sakit: 0,
        alpha: 0,
        libur: 0
    }
};

// ============================================
// SET CONFIG FROM PHP
// ============================================
function setLaporanKehadiranConfig(config) {
    LAPORAN_KEHADIRAN_CONFIG = Object.assign(LAPORAN_KEHADIRAN_CONFIG, config);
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

// Chart instance
var chartKehadiran = null;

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
// INITIALIZE DATATABLE
// ============================================
function initDataTable($) {
    if (!$.fn.DataTable) {
        console.warn('DataTable not available');
        return;
    }
    
    var table = $('#tableKehadiran');
    if (!table.length) {
        console.warn('Table #tableKehadiran not found');
        return;
    }
    
    // Check if already initialized
    if ($.fn.DataTable.isDataTable('#tableKehadiran')) {
        console.log('DataTable already initialized');
        return;
    }
    
    // Get the number of columns from first header row
    var headerCols = table.find('thead tr:last th').length + 4; // Adjust for rowspan columns
    console.log('Estimated columns:', headerCols);
    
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
            "order": [[2, 'asc']], // Order by nama karyawan
            "language": DATATABLE_INDONESIA,
            "columnDefs": [
                { "orderable": false, "targets": [0, -1] } // First and last column
            ]
        });
        
        console.log('✓ DataTable initialized');
    } catch (error) {
        console.error('DataTable initialization error:', error);
        // Fallback: try with minimal options
        try {
            table.DataTable({
                "paging": true,
                "searching": true,
                "info": true,
                "language": DATATABLE_INDONESIA
            });
            console.log('✓ DataTable initialized (fallback mode)');
        } catch (e) {
            console.error('DataTable fallback failed:', e);
        }
    }
}

// ============================================
// INITIALIZE CHART
// ============================================
function initChart() {
    var canvas = document.getElementById('chartKehadiran');
    if (!canvas || typeof Chart === 'undefined') {
        console.warn('Chart canvas or Chart.js not found');
        return;
    }
    
    var ctx = canvas.getContext('2d');
    var data = LAPORAN_KEHADIRAN_CONFIG.chartData;
    
    chartKehadiran = new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: ['Kerja', 'Izin', 'Sakit', 'Alpha', 'Libur Massal'],
            datasets: [{
                data: [
                    data.kerja || 0,
                    data.izin || 0,
                    data.sakit || 0,
                    data.alpha || 0,
                    data.libur || 0
                ],
                backgroundColor: [
                    '#28a745', // success - Kerja
                    '#17a2b8', // info - Izin
                    '#ffc107', // warning - Sakit
                    '#dc3545', // danger - Alpha
                    '#6c757d'  // secondary - Libur Massal
                ],
                borderWidth: 2,
                borderColor: '#fff'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        padding: 15,
                        usePointStyle: true
                    }
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            var total = context.dataset.data.reduce(function(a, b) { return a + b; }, 0);
                            var value = context.raw;
                            var percentage = total > 0 ? ((value / total) * 100).toFixed(1) : 0;
                            return context.label + ': ' + value + ' (' + percentage + '%)';
                        }
                    }
                }
            }
        }
    });
    
    console.log('✓ Chart initialized');
}

// ============================================
// INITIALIZE PAGE
// ============================================
function initPage() {
    var $ = jQuery;
    
    console.log('=== Laporan Kehadiran v2.0 INITIALIZED ===');
    
    // Initialize components
    initSelect2($);
    initDataTable($);
    initChart();
    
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
    
    // Check for Chart.js
    if (typeof Chart === 'undefined') {
        setTimeout(waitForDependencies, 100);
        return;
    }
    
    jQuery(document).ready(initPage);
})();