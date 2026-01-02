/**
 * ============================================
 * FILE: assets/js/custom/laporan/karyawan.js
 * JavaScript untuk halaman Laporan Karyawan
 * VERSION: 2.1 - Fixed CORS & CellIndex issues
 * ============================================
 * 
 * FEATURES:
 * - Select2 initialization
 * - DataTable initialization (inline language)
 * - Chart.js doughnut chart
 * - Export Excel & PDF functions
 * - Wait for dependencies pattern
 * 
 * FIXES v2.1:
 * - Changed CDN language URL to inline object (CORS fix)
 * - Added error handling for DataTable
 * ============================================
 */

// ============================================
// GLOBAL CONFIG (set from PHP)
// ============================================
var LAPORAN_KARYAWAN_CONFIG = {
    baseUrl: '',
    exportUrl: '',
    chartLabels: [],
    chartData: [],
    chartColors: []
};

// ============================================
// SET CONFIG FROM PHP
// ============================================
function setLaporanKaryawanConfig(config) {
    LAPORAN_KARYAWAN_CONFIG = Object.assign(LAPORAN_KARYAWAN_CONFIG, config);
}

// Chart instance
var chartDivisi = null;

// ============================================
// INDONESIAN LANGUAGE FOR DATATABLE (INLINE)
// ============================================
var DATATABLE_INDONESIA = {
    "emptyTable": "Tidak ada data yang tersedia",
    "info": "Menampilkan _START_ sampai _END_ dari _TOTAL_ entri",
    "infoEmpty": "Menampilkan 0 sampai 0 dari 0 entri",
    "infoFiltered": "(disaring dari _MAX_ total entri)",
    "infoPostFix": "",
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
    },
    "aria": {
        "sortAscending": ": aktifkan untuk mengurutkan kolom secara ascending",
        "sortDescending": ": aktifkan untuk mengurutkan kolom secara descending"
    }
};

// ============================================
// INITIALIZE SELECT2
// ============================================
function initSelect2($) {
    if ($.fn.select2) {
        $('.select2').select2({
            theme: 'bootstrap4'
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
    
    var table = $('#tableKaryawan');
    if (!table.length) {
        console.warn('Table #tableKaryawan not found');
        return;
    }
    
    // Check if already initialized
    if ($.fn.DataTable.isDataTable('#tableKaryawan')) {
        console.log('DataTable already initialized');
        return;
    }
    
    // Get the number of columns from thead
    var headerCols = table.find('thead tr th').length;
    console.log('Header columns:', headerCols);
    
    // Validate tbody rows - check each row has correct number of cells
    var isValid = true;
    table.find('tbody tr').each(function(index) {
        var cells = $(this).find('td').length;
        // Skip rows with colspan (empty state rows)
        var hasColspan = $(this).find('td[colspan]').length > 0;
        if (!hasColspan && cells !== headerCols && cells > 0) {
            console.error('Row ' + index + ' has ' + cells + ' cells, expected ' + headerCols);
            isValid = false;
        }
    });
    
    if (!isValid) {
        console.error('Table structure invalid - skipping DataTable init');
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
            "order": [[2, 'asc']], // Order by nama
            "language": DATATABLE_INDONESIA, // Use inline language object (CORS fix)
            "columnDefs": [
                { "orderable": false, "targets": [0, headerCols - 1] } // Dynamic last column
            ]
        });
        
        console.log('✓ DataTable initialized');
    } catch (error) {
        console.error('DataTable initialization error:', error);
        // Try without ordering/columnDefs as fallback
        try {
            table.DataTable({
                "paging": true,
                "searching": true,
                "info": true,
                "autoWidth": false,
                "language": DATATABLE_INDONESIA
            });
            console.log('✓ DataTable initialized (fallback mode)');
        } catch (e) {
            console.error('DataTable fallback also failed:', e);
        }
    }
}

// ============================================
// INITIALIZE CHART
// ============================================
function initChart() {
    var canvas = document.getElementById('chartDivisi');
    if (!canvas || typeof Chart === 'undefined') {
        console.warn('Chart canvas or Chart.js not found');
        return;
    }
    
    var ctx = canvas.getContext('2d');
    var config = LAPORAN_KARYAWAN_CONFIG;
    
    // Default colors if not provided
    var defaultColors = [
        'rgba(54, 162, 235, 0.8)',
        'rgba(255, 99, 132, 0.8)',
        'rgba(255, 206, 86, 0.8)',
        'rgba(75, 192, 192, 0.8)',
        'rgba(153, 102, 255, 0.8)',
        'rgba(255, 159, 64, 0.8)',
        'rgba(199, 199, 199, 0.8)',
        'rgba(83, 102, 255, 0.8)',
        'rgba(255, 99, 255, 0.8)',
        'rgba(99, 255, 132, 0.8)'
    ];
    
    var colors = config.chartColors.length > 0 
        ? config.chartColors 
        : defaultColors.slice(0, config.chartData.length);
    
    chartDivisi = new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: config.chartLabels,
            datasets: [{
                data: config.chartData,
                backgroundColor: colors,
                borderWidth: 2,
                borderColor: '#fff'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'right',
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
                            var percentage = ((value / total) * 100).toFixed(1);
                            return context.label + ': ' + value + ' orang (' + percentage + '%)';
                        }
                    }
                }
            }
        }
    });
    
    console.log('✓ Chart initialized');
}

// ============================================
// EXPORT EXCEL
// ============================================
function exportExcel() {
    var params = new URLSearchParams(window.location.search);
    params.set('export', 'excel');
    window.location.href = LAPORAN_KARYAWAN_CONFIG.exportUrl + '?' + params.toString();
}

// Make available globally
window.exportExcel = exportExcel;

// ============================================
// EXPORT PDF
// ============================================
function exportPDF() {
    var params = new URLSearchParams(window.location.search);
    params.set('export', 'pdf');
    window.location.href = LAPORAN_KARYAWAN_CONFIG.exportUrl + '?' + params.toString();
}

// Make available globally
window.exportPDF = exportPDF;

// ============================================
// INITIALIZE PAGE
// ============================================
function initPage() {
    var $ = jQuery;
    
    console.log('=== Laporan Karyawan v2.0 INITIALIZED ===');
    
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