/**
 * ============================================
 * FILE: assets/js/custom/laporan/lapak.js
 * JavaScript untuk halaman Laporan Lapak
 * VERSION: 2.0
 * ============================================
 * 
 * FEATURES:
 * - DataTable initialization (inline language - CORS fix)
 * - Chart.js bar chart for omset per lapak
 * - Chart.js doughnut chart for distribution
 * - Wait for dependencies pattern
 * ============================================
 */

// ============================================
// GLOBAL CONFIG (set from PHP)
// ============================================
var LAPORAN_LAPAK_CONFIG = {
    baseUrl: '',
    ranking: [],
    totalOmset: 0
};

// ============================================
// SET CONFIG FROM PHP
// ============================================
function setLaporanLapakConfig(config) {
    LAPORAN_LAPAK_CONFIG = Object.assign(LAPORAN_LAPAK_CONFIG, config);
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

// Chart instances
var chartOmset = null;
var chartDistribusi = null;

// ============================================
// INITIALIZE DATATABLE
// ============================================
function initDataTable($) {
    if (!$.fn.DataTable) {
        console.warn('DataTable not available');
        return;
    }
    
    var table = $('#tableBiayaOperasional');
    if (!table.length) {
        console.warn('Table #tableBiayaOperasional not found');
        return;
    }
    
    // Check if already initialized
    if ($.fn.DataTable.isDataTable('#tableBiayaOperasional')) {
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
            "pageLength": 10,
            "order": [[5, 'desc']], // Order by total biaya descending
            "language": DATATABLE_INDONESIA,
            "columnDefs": [
                { "orderable": false, "targets": [0, 6] }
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
// INITIALIZE BAR CHART (OMSET PER LAPAK)
// ============================================
function initBarChart() {
    var canvas = document.getElementById('chartOmsetLapak');
    if (!canvas || typeof Chart === 'undefined') {
        console.warn('Bar chart canvas or Chart.js not found');
        return;
    }
    
    var config = LAPORAN_LAPAK_CONFIG;
    var ranking = config.ranking || [];
    
    if (ranking.length === 0) {
        console.log('No ranking data for bar chart');
        return;
    }
    
    var labels = ranking.map(function(r) { return r.kode_lapak; });
    var data = ranking.map(function(r) { return r.total_omset || 0; });
    
    var colors = [
        '#28a745', '#17a2b8', '#ffc107', '#dc3545', '#6f42c1',
        '#fd7e14', '#20c997', '#e83e8c', '#6c757d', '#007bff',
        '#28a745', '#17a2b8', '#ffc107', '#dc3545', '#6f42c1'
    ];
    
    var ctx = canvas.getContext('2d');
    chartOmset = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [{
                label: 'Omset (Rp)',
                data: data,
                backgroundColor: colors.slice(0, data.length),
                borderWidth: 1,
                borderColor: '#fff'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return 'Rp ' + context.raw.toLocaleString('id-ID');
                        }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(value) {
                            return 'Rp ' + (value / 1000000).toFixed(0) + 'jt';
                        }
                    }
                }
            }
        }
    });
    
    console.log('✓ Bar chart initialized');
}

// ============================================
// INITIALIZE DOUGHNUT CHART (DISTRIBUSI)
// ============================================
function initDoughnutChart() {
    var canvas = document.getElementById('chartDistribusi');
    if (!canvas || typeof Chart === 'undefined') {
        console.warn('Doughnut chart canvas or Chart.js not found');
        return;
    }
    
    var config = LAPORAN_LAPAK_CONFIG;
    var ranking = config.ranking || [];
    var totalOmset = config.totalOmset || 0;
    
    if (ranking.length === 0) {
        console.log('No ranking data for doughnut chart');
        return;
    }
    
    // Get top 5 and calculate "Lainnya"
    var top5 = ranking.slice(0, 5);
    var top5Total = top5.reduce(function(sum, r) { return sum + (r.total_omset || 0); }, 0);
    var lainnya = totalOmset - top5Total;
    
    var labels = top5.map(function(r) { return r.kode_lapak; });
    var data = top5.map(function(r) { return r.total_omset || 0; });
    
    if (ranking.length > 5 && lainnya > 0) {
        labels.push('Lainnya');
        data.push(lainnya);
    }
    
    var colors = [
        '#28a745',
        '#17a2b8',
        '#ffc107',
        '#dc3545',
        '#6f42c1',
        '#6c757d'
    ];
    
    var ctx = canvas.getContext('2d');
    chartDistribusi = new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: labels,
            datasets: [{
                data: data,
                backgroundColor: colors.slice(0, data.length),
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
                        padding: 10,
                        usePointStyle: true,
                        font: {
                            size: 10
                        }
                    }
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            var total = context.dataset.data.reduce(function(a, b) { return a + b; }, 0);
                            var value = context.raw;
                            var percentage = total > 0 ? ((value / total) * 100).toFixed(1) : 0;
                            return context.label + ': Rp ' + value.toLocaleString('id-ID') + ' (' + percentage + '%)';
                        }
                    }
                }
            }
        }
    });
    
    console.log('✓ Doughnut chart initialized');
}

// ============================================
// INITIALIZE PAGE
// ============================================
function initPage() {
    var $ = jQuery;
    
    console.log('=== Laporan Lapak v2.0 INITIALIZED ===');
    
    // Initialize components
    initDataTable($);
    initBarChart();
    initDoughnutChart();
    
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