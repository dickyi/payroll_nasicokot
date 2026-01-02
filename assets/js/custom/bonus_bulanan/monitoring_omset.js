/**
 * ============================================
 * FILE: assets/js/custom/bonus_bulanan/monitoring_omset.js
 * JavaScript untuk halaman Monitoring Omset Karyawan
 * VERSION: 2.1
 * ============================================
 * 
 * FEATURES:
 * - Chart.js for daily and per-lapak visualization
 * - Auto refresh for current period
 * - Tab switching with chart resize
 * - Number formatting
 * - Wait for jQuery pattern
 * ============================================
 */

// ============================================
// GLOBAL CONFIG (set from PHP)
// ============================================
var MONITORING_CONFIG = {
    baseUrl: '',
    chartDataHarian: [],
    chartDataLapak: [],
    isCurrentPeriod: false,
    filterBulan: '',
    filterTahun: ''
};

// ============================================
// SET CONFIG FROM PHP
// ============================================
function setMonitoringConfig(config) {
    MONITORING_CONFIG = Object.assign(MONITORING_CONFIG, config);
}

// ============================================
// FORMAT NUMBER
// ============================================
function formatNumber(num) {
    return new Intl.NumberFormat('id-ID').format(num);
}

// ============================================
// CHART INSTANCES
// ============================================
var chartHarian = null;
var chartLapak = null;

// ============================================
// INITIALIZE CHART HARIAN
// ============================================
function initChartHarian() {
    var ctxHarian = document.getElementById('chartOmsetHarian');
    
    if (!ctxHarian) {
        console.log('Chart canvas (harian) not found');
        return;
    }
    
    var chartDataHarian = MONITORING_CONFIG.chartDataHarian || [];
    
    if (chartDataHarian.length === 0) {
        ctxHarian.parentElement.innerHTML = '<div class="text-center py-5"><i class="fas fa-chart-line fa-3x text-muted mb-3"></i><p class="text-muted">Belum ada data grafik harian</p></div>';
        return;
    }
    
    chartHarian = new Chart(ctxHarian.getContext('2d'), {
        type: 'line',
        data: {
            labels: chartDataHarian.map(function(d) {
                var date = new Date(d.tanggal);
                return date.getDate() + '/' + (date.getMonth() + 1);
            }),
            datasets: [{
                label: 'Total Omset',
                data: chartDataHarian.map(function(d) {
                    return parseFloat(d.total_omset) || 0;
                }),
                borderColor: '#4CAF50',
                backgroundColor: 'rgba(76, 175, 80, 0.1)',
                fill: true,
                tension: 0.4,
                pointRadius: 3,
                pointHoverRadius: 6
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return 'Omset: Rp ' + formatNumber(context.parsed.y);
                        }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(value) {
                            if (value >= 1000000) {
                                return 'Rp ' + (value / 1000000).toFixed(1) + ' Jt';
                            } else if (value >= 1000) {
                                return 'Rp ' + (value / 1000).toFixed(0) + ' Rb';
                            }
                            return 'Rp ' + formatNumber(value);
                        }
                    }
                },
                x: {
                    ticks: { maxRotation: 45, minRotation: 0 }
                }
            }
        }
    });
    
    console.log('Chart Harian initialized with', chartDataHarian.length, 'data points');
}

// ============================================
// INITIALIZE CHART LAPAK
// ============================================
function initChartLapak() {
    var ctxLapak = document.getElementById('chartOmsetLapak');
    
    if (!ctxLapak) {
        console.log('Chart canvas (lapak) not found');
        return;
    }
    
    var chartDataLapak = MONITORING_CONFIG.chartDataLapak || [];
    
    if (chartDataLapak.length === 0) {
        ctxLapak.parentElement.innerHTML = '<div class="text-center py-5"><i class="fas fa-store fa-3x text-muted mb-3"></i><p class="text-muted">Belum ada data per lapak</p></div>';
        return;
    }
    
    // Generate colors for each lapak
    var colors = chartDataLapak.map(function(_, i) {
        var hue = (i * 137.508) % 360; // Golden angle approximation
        return 'hsl(' + hue + ', 70%, 50%)';
    });
    
    chartLapak = new Chart(ctxLapak.getContext('2d'), {
        type: 'bar',
        data: {
            labels: chartDataLapak.map(function(d) {
                return d.nama_lapak || d.kode_lapak || '-';
            }),
            datasets: [{
                label: 'Total Omset',
                data: chartDataLapak.map(function(d) {
                    return parseFloat(d.total_omset) || 0;
                }),
                backgroundColor: colors.map(function(c) {
                    return c.replace('50%)', '50%, 0.7)');
                }),
                borderColor: colors,
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            indexAxis: 'y',
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            var data = chartDataLapak[context.dataIndex];
                            return [
                                'Omset: Rp ' + formatNumber(context.parsed.x),
                                'Porsi: ' + formatNumber(data.total_porsi || 0)
                            ];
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
                                return 'Rp ' + (value / 1000000).toFixed(1) + ' Jt';
                            }
                            return 'Rp ' + formatNumber(value);
                        }
                    }
                }
            }
        }
    });
    
    console.log('Chart Lapak initialized with', chartDataLapak.length, 'data points');
}

// ============================================
// SETUP REFRESH BUTTON
// ============================================
function setupRefreshButton($) {
    $('#btnRefresh').on('click', function() {
        var btn = $(this);
        btn.find('i').addClass('fa-spin');
        
        setTimeout(function() {
            location.reload();
        }, 500);
    });
}

// ============================================
// SETUP AUTO REFRESH
// ============================================
function setupAutoRefresh() {
    if (MONITORING_CONFIG.isCurrentPeriod) {
        setInterval(function() {
            var el = document.getElementById('lastUpdate');
            if (el) {
                el.textContent = 'Update: ' + new Date().toLocaleTimeString('id-ID');
            }
        }, 300000); // 5 minutes
    }
}

// ============================================
// SETUP TAB SWITCHING
// ============================================
function setupTabSwitching() {
    var triggerTabList = [].slice.call(document.querySelectorAll('[data-bs-toggle="pill"]'));
    triggerTabList.forEach(function(triggerEl) {
        triggerEl.addEventListener('shown.bs.tab', function(event) {
            // Resize charts when tab becomes visible
            if (event.target.id === 'chart-harian-tab' && chartHarian) {
                chartHarian.resize();
            }
            if (event.target.id === 'chart-lapak-tab' && chartLapak) {
                chartLapak.resize();
            }
        });
    });
}

// ============================================
// INITIALIZE PAGE
// ============================================
function initPage() {
    console.log('=== MONITORING OMSET v2.1 INITIALIZED ===');
    
    var $ = jQuery;
    
    // Initialize charts (wait for Chart.js)
    if (typeof Chart !== 'undefined') {
        initChartHarian();
        initChartLapak();
    } else {
        console.log('Waiting for Chart.js...');
        var checkChart = setInterval(function() {
            if (typeof Chart !== 'undefined') {
                clearInterval(checkChart);
                initChartHarian();
                initChartLapak();
            }
        }, 100);
    }
    
    // Setup handlers
    setupRefreshButton($);
    setupAutoRefresh();
    setupTabSwitching();
    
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