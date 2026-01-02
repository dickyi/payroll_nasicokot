/**
 * ============================================
 * FILE: assets/js/custom/bonus_bulanan/monitoring_detail.js
 * JavaScript untuk halaman Detail Monitoring Omset per Karyawan
 * VERSION: 2.1
 * ============================================
 * 
 * FEATURES:
 * - Chart.js for daily omset bar chart
 * - Chart.js for monthly history line chart
 * - Number formatting
 * - Wait for jQuery pattern
 * ============================================
 */

// ============================================
// GLOBAL CONFIG (set from PHP)
// ============================================
var MONITORING_DETAIL_CONFIG = {
    detailOmset: [],
    riwayatOmset: [],
    bulanList: {}
};

// ============================================
// SET CONFIG FROM PHP
// ============================================
function setMonitoringDetailConfig(config) {
    MONITORING_DETAIL_CONFIG = Object.assign(MONITORING_DETAIL_CONFIG, config);
}

// ============================================
// FORMAT NUMBER
// ============================================
function formatNumber(num) {
    return new Intl.NumberFormat('id-ID').format(num);
}

// ============================================
// INITIALIZE CHART HARIAN
// ============================================
function initChartHarian() {
    var ctxHarian = document.getElementById('chartOmsetHarian');
    
    if (!ctxHarian) {
        console.log('Chart canvas (harian) not found');
        return;
    }
    
    var detailOmset = MONITORING_DETAIL_CONFIG.detailOmset || [];
    var dataKerja = detailOmset.filter(function(d) {
        return d.status === 'kerja';
    });
    
    if (dataKerja.length === 0) {
        ctxHarian.parentElement.innerHTML = '<div class="text-center py-4"><i class="fas fa-chart-bar fa-2x text-muted mb-2"></i><p class="text-muted">Belum ada data omset</p></div>';
        return;
    }
    
    new Chart(ctxHarian.getContext('2d'), {
        type: 'bar',
        data: {
            labels: dataKerja.map(function(d) {
                var date = new Date(d.tanggal);
                return date.getDate() + '/' + (date.getMonth() + 1);
            }),
            datasets: [{
                label: 'Omset Harian',
                data: dataKerja.map(function(d) {
                    return parseFloat(d.omset_harian) || 0;
                }),
                backgroundColor: 'rgba(76, 175, 80, 0.7)',
                borderColor: '#4CAF50',
                borderWidth: 1,
                borderRadius: 4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        title: function(context) {
                            var idx = context[0].dataIndex;
                            return dataKerja[idx].tanggal;
                        },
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
    
    console.log('Chart Harian initialized with', dataKerja.length, 'data points');
}

// ============================================
// INITIALIZE CHART RIWAYAT
// ============================================
function initChartRiwayat() {
    var ctxRiwayat = document.getElementById('chartRiwayat');
    
    if (!ctxRiwayat) {
        console.log('Chart canvas (riwayat) not found');
        return;
    }
    
    var riwayatOmset = MONITORING_DETAIL_CONFIG.riwayatOmset || [];
    var bulanList = MONITORING_DETAIL_CONFIG.bulanList || {};
    
    if (riwayatOmset.length <= 1) {
        console.log('Not enough data for riwayat chart');
        return;
    }
    
    // Reverse for chronological order
    var riwayatReversed = riwayatOmset.slice().reverse();
    
    new Chart(ctxRiwayat.getContext('2d'), {
        type: 'line',
        data: {
            labels: riwayatReversed.map(function(r) {
                var namaBulan = bulanList[r.bulan] || r.bulan;
                return namaBulan.substring(0, 3) + ' ' + r.tahun;
            }),
            datasets: [{
                label: 'Total Omset',
                data: riwayatReversed.map(function(r) {
                    return parseFloat(r.total_omset) || 0;
                }),
                borderColor: '#2196F3',
                backgroundColor: 'rgba(33, 150, 243, 0.1)',
                fill: true,
                tension: 0.4,
                pointRadius: 4,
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
                                return (value / 1000000).toFixed(1) + ' Jt';
                            }
                            return formatNumber(value);
                        }
                    }
                }
            }
        }
    });
    
    console.log('Chart Riwayat initialized with', riwayatReversed.length, 'data points');
}

// ============================================
// INITIALIZE PAGE
// ============================================
function initPage() {
    console.log('=== MONITORING DETAIL v2.1 INITIALIZED ===');
    
    // Initialize charts (wait for Chart.js)
    if (typeof Chart !== 'undefined') {
        initChartHarian();
        initChartRiwayat();
    } else {
        console.log('Waiting for Chart.js...');
        var checkChart = setInterval(function() {
            if (typeof Chart !== 'undefined') {
                clearInterval(checkChart);
                initChartHarian();
                initChartRiwayat();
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