/**
 * ============================================
 * FILE: assets/js/custom/bonus_bulanan/detail.js
 * JavaScript untuk halaman Detail Bonus Karyawan
 * VERSION: 2.1
 * ============================================
 * 
 * FEATURES:
 * - Chart.js for omset harian visualization
 * - Modal status update toggle
 * - Wait for jQuery pattern
 * ============================================
 */

// ============================================
// GLOBAL CONFIG (set from PHP)
// ============================================
var DETAIL_CONFIG = {
    chartLabels: [],
    chartData: []
};

// ============================================
// SET CONFIG FROM PHP
// ============================================
function setDetailConfig(config) {
    DETAIL_CONFIG = Object.assign(DETAIL_CONFIG, config);
}

// ============================================
// SETUP STATUS MODAL
// ============================================
function setupStatusModal($) {
    $('#statusPembayaran').on('change', function() {
        if ($(this).val() == 'paid') {
            $('#divTanggalBayar').slideDown();
        } else {
            $('#divTanggalBayar').slideUp();
        }
    });
}

// ============================================
// INITIALIZE CHART
// ============================================
function initChart() {
    var ctx = document.getElementById('chartOmsetHarian');
    
    if (!ctx) {
        console.log('Chart canvas not found');
        return;
    }
    
    if (!DETAIL_CONFIG.chartLabels || DETAIL_CONFIG.chartLabels.length === 0) {
        console.log('No chart data available');
        return;
    }
    
    var chartLabels = DETAIL_CONFIG.chartLabels;
    var chartData = DETAIL_CONFIG.chartData;
    
    // Calculate average for target line
    var avgOmset = chartData.length > 0 
        ? chartData.reduce(function(a, b) { return a + b; }, 0) / chartData.length 
        : 0;
    var avgLine = chartData.map(function() { return avgOmset; });
    
    new Chart(ctx.getContext('2d'), {
        type: 'line',
        data: {
            labels: chartLabels,
            datasets: [{
                label: 'Omset Harian (Rp)',
                data: chartData,
                backgroundColor: 'rgba(40, 167, 69, 0.2)',
                borderColor: 'rgba(40, 167, 69, 1)',
                borderWidth: 2,
                fill: true,
                tension: 0.3
            }, {
                label: 'Rata-rata',
                data: avgLine,
                borderColor: 'rgba(255, 193, 7, 1)',
                borderWidth: 2,
                borderDash: [5, 5],
                fill: false,
                pointRadius: 0
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: true,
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
                            return 'Rp ' + (value / 1000) + 'K';
                        }
                    }
                }
            }
        }
    });
    
    console.log('Chart initialized with', chartLabels.length, 'data points');
}

// ============================================
// INITIALIZE PAGE
// ============================================
function initPage() {
    console.log('=== BONUS BULANAN DETAIL v2.1 INITIALIZED ===');
    
    var $ = jQuery;
    
    // Setup modal
    setupStatusModal($);
    
    // Initialize chart (wait for Chart.js)
    if (typeof Chart !== 'undefined') {
        initChart();
    } else {
        console.log('Waiting for Chart.js...');
        var checkChart = setInterval(function() {
            if (typeof Chart !== 'undefined') {
                clearInterval(checkChart);
                initChart();
            }
        }, 100);
    }
    
    console.log('All handlers registered');
}

// ============================================
// WAIT FOR JQUERY PATTERN
// ============================================
(function waitForJQuery() {
    if (typeof jQuery !== 'undefined') {
        jQuery(document).ready(function() {
            initPage();
        });
    } else {
        console.log('Waiting for jQuery...');
        setTimeout(waitForJQuery, 100);
    }
})();