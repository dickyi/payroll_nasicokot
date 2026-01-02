/**
 * ============================================
 * FILE: assets/js/custom/lapak/detail.js
 * JavaScript untuk halaman Detail Lapak
 * VERSION: 2.0
 * ============================================
 * 
 * FEATURES:
 * - Chart.js for trend omset (line chart with dual axis)
 * - DataTable for omset history
 * - Tab state persistence
 * - Confirm delete with SweetAlert2
 * - Tooltip initialization
 * - Auto-dismiss alerts
 * - Wait for jQuery pattern
 * ============================================
 */

// ============================================
// GLOBAL CONFIG (set from PHP)
// ============================================
var LAPAK_DETAIL_CONFIG = {
    baseUrl: '',
    lapakId: 0,
    lapakNama: '',
    trendOmset: []
};

// ============================================
// SET CONFIG FROM PHP
// ============================================
function setLapakDetailConfig(config) {
    LAPAK_DETAIL_CONFIG = Object.assign(LAPAK_DETAIL_CONFIG, config);
}

// ============================================
// CONFIRM DELETE
// ============================================
function confirmDelete(id, nama) {
    if (typeof Swal === 'undefined') {
        if (confirm('Anda yakin ingin menonaktifkan lapak: ' + nama + '?')) {
            window.location.href = LAPAK_DETAIL_CONFIG.baseUrl + 'lapak/delete/' + id;
        }
        return;
    }
    
    Swal.fire({
        title: 'Konfirmasi Nonaktifkan',
        html: '\
            <div class="text-center mb-3">\
                <i class="fas fa-store-slash fa-4x text-danger mb-3"></i>\
            </div>\
            <p>Anda akan menonaktifkan lapak:</p>\
            <h5 class="text-danger mb-3"><strong>' + nama + '</strong></h5>\
            <div class="alert alert-warning text-left">\
                <small>\
                    <i class="fas fa-exclamation-triangle mr-1"></i>\
                    <strong>Perhatian:</strong>\
                    <ul class="mb-0 mt-2 pl-3">\
                        <li>Lapak akan dinonaktifkan</li>\
                        <li>Data omset dan BBM tetap tersimpan</li>\
                        <li>Penugasan karyawan tidak terpengaruh</li>\
                        <li>Bisa diaktifkan kembali nanti</li>\
                    </ul>\
                </small>\
            </div>\
        ',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc3545',
        cancelButtonColor: '#6c757d',
        confirmButtonText: '<i class="fas fa-power-off mr-1"></i>Ya, Nonaktifkan!',
        cancelButtonText: '<i class="fas fa-times mr-1"></i>Batal',
        customClass: {
            confirmButton: 'btn btn-danger',
            cancelButton: 'btn btn-secondary'
        },
        buttonsStyling: false,
        reverseButtons: true
    }).then(function(result) {
        if (result.isConfirmed) {
            Swal.fire({
                title: 'Memproses...',
                allowOutsideClick: false,
                didOpen: function() {
                    Swal.showLoading();
                }
            });
            window.location.href = LAPAK_DETAIL_CONFIG.baseUrl + 'lapak/delete/' + id;
        }
    });
}

// ============================================
// INITIALIZE TOOLTIPS
// ============================================
function initTooltips($) {
    $('[data-toggle="tooltip"]').tooltip();
    console.log('✓ Tooltips initialized');
}

// ============================================
// INITIALIZE DATATABLE FOR OMSET
// ============================================
function initDataTable($) {
    if (!$.fn.DataTable) {
        console.log('DataTable plugin not available');
        return;
    }
    
    if ($('#tableOmset').length === 0) {
        console.log('Table omset not found');
        return;
    }
    
    $('#tableOmset').DataTable({
        "responsive": true,
        "pageLength": 10,
        "order": [[0, 'desc']],
        "language": {
            "lengthMenu": "Tampilkan _MENU_ data",
            "zeroRecords": "Data tidak ditemukan",
            "info": "Menampilkan _START_ - _END_ dari _TOTAL_ data",
            "infoEmpty": "Tidak ada data",
            "search": "Cari:",
            "paginate": {
                "next": '<i class="fas fa-angle-right"></i>',
                "previous": '<i class="fas fa-angle-left"></i>'
            }
        }
    });
    
    console.log('✓ DataTable initialized');
}

// ============================================
// INITIALIZE TREND OMSET CHART
// ============================================
function initTrendChart() {
    var ctx = document.getElementById('trendOmsetChart');
    
    if (!ctx) {
        console.log('Chart canvas not found');
        return;
    }
    
    var trendData = LAPAK_DETAIL_CONFIG.trendOmset || [];
    
    if (trendData.length === 0) {
        // No data - show message
        var context = ctx.getContext('2d');
        context.font = '16px Arial';
        context.textAlign = 'center';
        context.fillStyle = '#6c757d';
        context.fillText('Belum ada data trend omset', ctx.width / 2, ctx.height / 2);
        console.log('No trend data available');
        return;
    }
    
    var bulanNama = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    
    var labels = trendData.map(function(item) {
        return bulanNama[item.bulan] + ' ' + item.tahun;
    });
    
    var omsetValues = trendData.map(function(item) {
        return parseInt(item.total_omset) || 0;
    });
    
    var porsiValues = trendData.map(function(item) {
        return parseInt(item.total_porsi) || 0;
    });

    new Chart(ctx.getContext('2d'), {
        type: 'line',
        data: {
            labels: labels,
            datasets: [
                {
                    label: 'Total Omset (Rp)',
                    data: omsetValues,
                    borderColor: 'rgb(40, 167, 69)',
                    backgroundColor: 'rgba(40, 167, 69, 0.1)',
                    tension: 0.3,
                    fill: true,
                    yAxisID: 'y'
                },
                {
                    label: 'Total Porsi',
                    data: porsiValues,
                    borderColor: 'rgb(23, 162, 184)',
                    backgroundColor: 'rgba(23, 162, 184, 0.1)',
                    tension: 0.3,
                    fill: false,
                    yAxisID: 'y1'
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: {
                mode: 'index',
                intersect: false
            },
            plugins: {
                legend: {
                    position: 'top'
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            if (context.datasetIndex === 0) {
                                return 'Omset: Rp ' + context.parsed.y.toLocaleString('id-ID');
                            } else {
                                return 'Porsi: ' + context.parsed.y.toLocaleString('id-ID');
                            }
                        }
                    }
                }
            },
            scales: {
                y: {
                    type: 'linear',
                    display: true,
                    position: 'left',
                    title: {
                        display: true,
                        text: 'Omset (Rp)'
                    },
                    ticks: {
                        callback: function(value) {
                            return 'Rp ' + value.toLocaleString('id-ID');
                        }
                    }
                },
                y1: {
                    type: 'linear',
                    display: true,
                    position: 'right',
                    title: {
                        display: true,
                        text: 'Porsi'
                    },
                    grid: {
                        drawOnChartArea: false
                    }
                }
            }
        }
    });
    
    console.log('✓ Trend chart initialized with', trendData.length, 'data points');
}

// ============================================
// SETUP TAB STATE PERSISTENCE
// ============================================
function setupTabPersistence($) {
    $('a[data-toggle="pill"]').on('shown.bs.tab', function(e) {
        localStorage.setItem('lapakDetailTab', $(e.target).attr('href'));
    });
    
    // Restore active tab
    var activeTab = localStorage.getItem('lapakDetailTab');
    if (activeTab) {
        $('#detailTabs a[href="' + activeTab + '"]').tab('show');
    }
    
    console.log('✓ Tab persistence setup');
}

// ============================================
// SETUP AUTO-DISMISS ALERTS
// ============================================
function setupAutoDismissAlerts($) {
    setTimeout(function() {
        $('.alert-dismissible').fadeOut('slow', function() {
            $(this).remove();
        });
    }, 5000);
    console.log('✓ Auto-dismiss alerts setup');
}

// ============================================
// INITIALIZE PAGE
// ============================================
function initPage() {
    console.log('=== DETAIL LAPAK v2.0 INITIALIZED ===');
    
    var $ = jQuery;
    
    // Initialize all components
    initTooltips($);
    initDataTable($);
    setupTabPersistence($);
    setupAutoDismissAlerts($);
    
    // Initialize chart (wait for Chart.js)
    if (typeof Chart !== 'undefined') {
        initTrendChart();
    } else {
        console.log('Waiting for Chart.js...');
        var checkChart = setInterval(function() {
            if (typeof Chart !== 'undefined') {
                clearInterval(checkChart);
                initTrendChart();
            }
        }, 100);
    }
    
    console.log('✓ All handlers initialized');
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