/**
 * ============================================
 * FILE: assets/js/custom/laporan/rekap_tahunan.js
 * JavaScript untuk halaman Laporan Rekap Tahunan
 * VERSION: 2.0
 * ============================================
 * 
 * FEATURES:
 * - DataTable initialization (minimal options)
 * - Chart.js line chart for trend omset/gaji/bonus
 * - Chart.js doughnut chart for kehadiran distribution
 * - Export Excel function
 * - Wait for dependencies pattern
 * ============================================
 */

// ============================================
// GLOBAL CONFIG (set from PHP)
// ============================================
var REKAP_TAHUNAN_CONFIG = {
    baseUrl: '',
    filterTahun: '',
    exportUrl: '',
    trendLabels: [],
    trendOmset: [],
    trendGaji: [],
    trendBonus: [],
    kehadiran: {
        kerja: 0,
        sakit: 0,
        izin: 0,
        alpha: 0,
        libur: 0
    }
};

// ============================================
// SET CONFIG FROM PHP
// ============================================
function setRekapTahunanConfig(config) {
    REKAP_TAHUNAN_CONFIG = Object.assign(REKAP_TAHUNAN_CONFIG, config);
}

// Chart instances
var chartTrend = null;
var chartKehadiran = null;

// ============================================
// INITIALIZE DATATABLE (Minimal)
// ============================================
function initDataTable($) {
    if (!$.fn.DataTable) {
        console.warn('DataTable not available');
        return;
    }
    
    var table = $('#tablePerformer');
    if (!table.length) {
        console.warn('Table #tablePerformer not found');
        return;
    }
    
    // Check if already initialized
    if ($.fn.DataTable.isDataTable('#tablePerformer')) {
        console.log('DataTable already initialized');
        return;
    }
    
    try {
        table.DataTable({
            "paging": false,
            "lengthChange": false,
            "searching": false,
            "ordering": false,
            "info": false,
            "autoWidth": false,
            "responsive": true
        });
        
        console.log('✓ DataTable initialized');
    } catch (error) {
        console.error('DataTable initialization error:', error);
    }
}

// ============================================
// INITIALIZE TREND CHART (LINE)
// ============================================
function initTrendChart() {
    var canvas = document.getElementById('chartTrend');
    if (!canvas || typeof Chart === 'undefined') {
        console.warn('Trend chart canvas or Chart.js not found');
        return;
    }
    
    var config = REKAP_TAHUNAN_CONFIG;
    
    var ctx = canvas.getContext('2d');
    chartTrend = new Chart(ctx, {
        type: 'line',
        data: {
            labels: config.trendLabels || [],
            datasets: [
                {
                    label: 'Total Omset',
                    data: config.trendOmset || [],
                    borderColor: 'rgba(54, 162, 235, 1)',
                    backgroundColor: 'rgba(54, 162, 235, 0.1)',
                    fill: true,
                    tension: 0.3,
                    borderWidth: 3
                },
                {
                    label: 'Total Gaji',
                    data: config.trendGaji || [],
                    borderColor: 'rgba(255, 99, 132, 1)',
                    backgroundColor: 'rgba(255, 99, 132, 0.1)',
                    fill: true,
                    tension: 0.3,
                    borderWidth: 3
                },
                {
                    label: 'Total Bonus',
                    data: config.trendBonus || [],
                    borderColor: 'rgba(255, 206, 86, 1)',
                    backgroundColor: 'rgba(255, 206, 86, 0.1)',
                    fill: false,
                    tension: 0.3,
                    borderWidth: 2,
                    borderDash: [5, 5]
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: {
                intersect: false,
                mode: 'index'
            },
            plugins: {
                legend: {
                    position: 'top'
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return context.dataset.label + ': Rp ' + context.raw.toLocaleString('id-ID');
                        }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(value) {
                            if (value >= 1000000000) {
                                return (value / 1000000000).toFixed(1) + ' M';
                            } else if (value >= 1000000) {
                                return (value / 1000000).toFixed(0) + ' Jt';
                            }
                            return value.toLocaleString('id-ID');
                        }
                    }
                }
            }
        }
    });
    
    console.log('✓ Trend chart initialized');
}

// ============================================
// INITIALIZE KEHADIRAN CHART (DOUGHNUT)
// ============================================
function initKehadiranChart() {
    var canvas = document.getElementById('chartKehadiran');
    if (!canvas || typeof Chart === 'undefined') {
        console.warn('Kehadiran chart canvas or Chart.js not found');
        return;
    }
    
    var config = REKAP_TAHUNAN_CONFIG;
    var data = config.kehadiran || {};
    
    var ctx = canvas.getContext('2d');
    chartKehadiran = new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: ['Kerja', 'Sakit', 'Izin', 'Alpha', 'Libur Massal'],
            datasets: [{
                data: [
                    data.kerja || 0,
                    data.sakit || 0,
                    data.izin || 0,
                    data.alpha || 0,
                    data.libur || 0
                ],
                backgroundColor: [
                    'rgba(40, 167, 69, 0.8)',
                    'rgba(255, 193, 7, 0.8)',
                    'rgba(23, 162, 184, 0.8)',
                    'rgba(220, 53, 69, 0.8)',
                    'rgba(108, 117, 125, 0.8)'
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
                            return context.label + ': ' + value.toLocaleString('id-ID') + ' (' + percentage + '%)';
                        }
                    }
                }
            }
        }
    });
    
    console.log('✓ Kehadiran chart initialized');
}

// ============================================
// EXPORT EXCEL
// ============================================
function exportExcel() {
    var config = REKAP_TAHUNAN_CONFIG;
    window.location.href = config.exportUrl + '?tahun=' + config.filterTahun;
}

// Make available globally
window.exportExcel = exportExcel;

// ============================================
// INITIALIZE PAGE
// ============================================
function initPage() {
    var $ = jQuery;
    
    console.log('=== Laporan Rekap Tahunan v2.0 INITIALIZED ===');
    
    // Initialize components
    initDataTable($);
    initTrendChart();
    initKehadiranChart();
    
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