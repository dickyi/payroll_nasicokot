/**
 * ============================================
 * FILE: assets/js/custom/lapak/ranking.js
 * JavaScript untuk halaman Ranking Lapak
 * VERSION: 2.0
 * ============================================
 * 
 * FEATURES:
 * - Top 10 Bar Chart (horizontal)
 * - Pie/Doughnut Chart for distribution
 * - Auto-dismiss alerts
 * - Responsive chart handling
 * - Wait for jQuery pattern
 * ============================================
 */

// ============================================
// GLOBAL CONFIG (set from PHP)
// ============================================
var RANKING_CONFIG = {
    baseUrl: '',
    csrfName: '',
    csrfHash: '',
    hasData: false,
    chartData: [],
    pieData: [],
    otherTotal: 0
};

// ============================================
// SET CONFIG FROM PHP
// ============================================
function setRankingConfig(config) {
    RANKING_CONFIG = Object.assign(RANKING_CONFIG, config);
}

// ============================================
// INITIALIZE TOP 10 BAR CHART
// ============================================
function initTopChart() {
    if (!RANKING_CONFIG.hasData || RANKING_CONFIG.chartData.length === 0) {
        console.log('No data for top chart');
        return;
    }
    
    var topCtx = document.getElementById('topChart');
    if (!topCtx) {
        console.log('Top chart canvas not found');
        return;
    }
    
    var topData = RANKING_CONFIG.chartData;
    
    var topLabels = topData.map(function(item) {
        var name = item.nama_lapak || '-';
        return name.substring(0, 15) + (name.length > 15 ? '...' : '');
    });
    
    var topValues = topData.map(function(item) {
        return parseInt(item.total_omset) || 0;
    });
    
    var topColors = [
        '#ffc107', // Gold - 1st
        '#adb5bd', // Silver - 2nd
        '#cd7f32', // Bronze - 3rd
        '#28a745', '#28a745', '#28a745', '#28a745', '#28a745', '#28a745', '#28a745'
    ];
    
    new Chart(topCtx.getContext('2d'), {
        type: 'bar',
        data: {
            labels: topLabels,
            datasets: [{
                label: 'Total Omset',
                data: topValues,
                backgroundColor: topColors.slice(0, topData.length),
                borderColor: topColors.slice(0, topData.length),
                borderWidth: 1
            }]
        },
        options: {
            indexAxis: 'y',
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return 'Rp ' + context.parsed.x.toLocaleString('id-ID');
                        }
                    }
                }
            },
            scales: {
                x: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(value) {
                            if (value >= 1000000) {
                                return (value / 1000000).toFixed(1) + 'jt';
                            } else if (value >= 1000) {
                                return (value / 1000).toFixed(0) + 'rb';
                            }
                            return value;
                        }
                    }
                }
            }
        }
    });
    
    console.log('✓ Top 10 bar chart initialized');
}

// ============================================
// INITIALIZE PIE/DOUGHNUT CHART
// ============================================
function initPieChart() {
    if (!RANKING_CONFIG.hasData || RANKING_CONFIG.pieData.length === 0) {
        console.log('No data for pie chart');
        return;
    }
    
    var pieCtx = document.getElementById('pieChart');
    if (!pieCtx) {
        console.log('Pie chart canvas not found');
        return;
    }
    
    var pieData = RANKING_CONFIG.pieData;
    var otherTotal = RANKING_CONFIG.otherTotal;
    
    var pieLabels = pieData.map(function(item) {
        var name = item.nama_lapak || '-';
        return name.substring(0, 12) + (name.length > 12 ? '...' : '');
    });
    
    var pieValues = pieData.map(function(item) {
        return parseInt(item.total_omset) || 0;
    });
    
    // Add "Others" if there's remaining data
    if (otherTotal > 0) {
        pieLabels.push('Lainnya');
        pieValues.push(otherTotal);
    }
    
    var pieColors = [
        '#ffc107', // Gold
        '#17a2b8', // Info/Cyan
        '#28a745', // Green
        '#dc3545', // Red
        '#6f42c1', // Purple
        '#adb5bd'  // Gray (Others)
    ];
    
    new Chart(pieCtx.getContext('2d'), {
        type: 'doughnut',
        data: {
            labels: pieLabels,
            datasets: [{
                data: pieValues,
                backgroundColor: pieColors.slice(0, pieValues.length),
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
                        boxWidth: 12,
                        padding: 10
                    }
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            var total = context.dataset.data.reduce(function(a, b) { return a + b; }, 0);
                            var persen = total > 0 ? ((context.parsed / total) * 100).toFixed(1) : 0;
                            return context.label + ': Rp ' + context.parsed.toLocaleString('id-ID') + ' (' + persen + '%)';
                        }
                    }
                }
            }
        }
    });
    
    console.log('✓ Pie/Doughnut chart initialized');
}

// ============================================
// SETUP AUTO-DISMISS ALERTS
// ============================================
function setupAutoDismissAlerts($) {
    setTimeout(function() {
        $('.alert-dismissible:not(.alert-danger)').fadeOut('slow', function() {
            $(this).remove();
        });
    }, 5000);
    console.log('✓ Auto-dismiss alerts setup');
}

// ============================================
// INITIALIZE PAGE
// ============================================
function initPage() {
    console.log('=== RANKING PAGE v2.0 INITIALIZED ===');
    console.log('Has data:', RANKING_CONFIG.hasData);
    
    var $ = jQuery;
    
    // Initialize charts if data exists
    if (RANKING_CONFIG.hasData) {
        initTopChart();
        initPieChart();
    }
    
    // Setup alerts
    setupAutoDismissAlerts($);
    
    console.log('✓ All handlers initialized');
}

// ============================================
// WAIT FOR JQUERY AND CHART.JS PATTERN
// ============================================
(function waitForDependencies() {
    if (typeof jQuery !== 'undefined' && typeof Chart !== 'undefined') {
        jQuery(document).ready(function() {
            initPage();
        });
    } else {
        console.log('Waiting for dependencies (jQuery, Chart.js)...');
        setTimeout(waitForDependencies, 100);
    }
})();