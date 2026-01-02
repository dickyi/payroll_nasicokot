/**
 * Kehadiran Rekap Page Scripts
 * Path: assets/js/custom/kehadiran/rekap.js
 * Version: 2.1 - Wait for jQuery
 * 
 * CHANGELOG v2.1:
 * - Fixed: Wait for jQuery before initialization
 * - All functions in global scope
 */

// ============================================
// GLOBAL CONFIGURATION
// ============================================
var KehadiranRekapConfig = {
    baseUrl: '',
    filterBulan: '',
    filterTahun: '',
    chartData: {
        kehadiran: {
            kerja: 0,
            libur_wajib: 0,
            libur_tambahan: 0,
            sakit: 0,
            izin: 0,
            alpha: 0
        },
        lapak: []
    }
};

// ============================================
// CHART VARIABLES
// ============================================
var kehadiranChart = null;
var lapakChart = null;

// ============================================
// CHART FUNCTIONS (Global)
// ============================================
function initKehadiranChart() {
    var ctx = document.getElementById('chartKehadiran');
    if (!ctx || typeof Chart === 'undefined') {
        console.log('Chart.js or canvas not available for kehadiran chart');
        return;
    }
    
    var data = KehadiranRekapConfig.chartData.kehadiran;
    
    kehadiranChart = new Chart(ctx.getContext('2d'), {
        type: 'bar',
        data: {
            labels: ['Kerja', 'Libur Wajib', 'Libur Tambahan', 'Sakit', 'Izin', 'Alpha'],
            datasets: [{
                label: 'Jumlah Hari',
                data: [
                    data.kerja,
                    data.libur_wajib,
                    data.libur_tambahan,
                    data.sakit,
                    data.izin,
                    data.alpha
                ],
                backgroundColor: [
                    'rgba(40, 167, 69, 0.8)',
                    'rgba(0, 123, 255, 0.8)',
                    'rgba(23, 162, 184, 0.8)',
                    'rgba(255, 193, 7, 0.8)',
                    'rgba(108, 117, 125, 0.8)',
                    'rgba(220, 53, 69, 0.8)'
                ],
                borderColor: [
                    '#28a745',
                    '#007bff',
                    '#17a2b8',
                    '#ffc107',
                    '#6c757d',
                    '#dc3545'
                ],
                borderWidth: 1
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
                            return context.parsed.y + ' hari';
                        }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        stepSize: 1,
                        callback: function(value) {
                            return value + ' hari';
                        }
                    }
                }
            }
        }
    });
    
    console.log('✓ Kehadiran chart initialized');
}

function initLapakChart() {
    var ctx = document.getElementById('chartOmsetLapak');
    if (!ctx || typeof Chart === 'undefined') {
        console.log('Chart.js or canvas not available for lapak chart');
        return;
    }
    
    var lapakData = KehadiranRekapConfig.chartData.lapak;
    if (!lapakData || lapakData.length === 0) {
        console.log('No lapak data for chart');
        return;
    }
    
    var lapakColors = [
        'rgba(0, 123, 255, 0.8)',
        'rgba(40, 167, 69, 0.8)',
        'rgba(255, 193, 7, 0.8)',
        'rgba(220, 53, 69, 0.8)',
        'rgba(23, 162, 184, 0.8)',
        'rgba(108, 117, 125, 0.8)',
        'rgba(253, 126, 20, 0.8)',
        'rgba(102, 16, 242, 0.8)',
        'rgba(232, 62, 140, 0.8)',
        'rgba(32, 201, 151, 0.8)'
    ];
    
    var labels = [];
    var data = [];
    
    for (var i = 0; i < lapakData.length; i++) {
        labels.push(lapakData[i].kode_lapak || 'N/A');
        data.push(lapakData[i].total_omset || 0);
    }
    
    lapakChart = new Chart(ctx.getContext('2d'), {
        type: 'doughnut',
        data: {
            labels: labels,
            datasets: [{
                data: data,
                backgroundColor: lapakColors.slice(0, lapakData.length),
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
                        boxWidth: 12,
                        padding: 10,
                        font: { size: 11 }
                    }
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            var value = context.raw || 0;
                            var total = 0;
                            for (var i = 0; i < context.dataset.data.length; i++) {
                                total += context.dataset.data[i];
                            }
                            var percentage = total > 0 ? ((value / total) * 100).toFixed(1) : 0;
                            return context.label + ': Rp ' + value.toLocaleString('id-ID') + ' (' + percentage + '%)';
                        }
                    }
                }
            }
        }
    });
    
    console.log('✓ Lapak chart initialized');
}

function destroyCharts() {
    if (kehadiranChart) {
        kehadiranChart.destroy();
        kehadiranChart = null;
    }
    if (lapakChart) {
        lapakChart.destroy();
        lapakChart = null;
    }
}

function refreshCharts() {
    destroyCharts();
    initKehadiranChart();
    initLapakChart();
}

// ============================================
// DATATABLE FUNCTIONS (Global)
// ============================================
var rekapDataTable = null;

function initRekapDataTable() {
    if (typeof jQuery === 'undefined') return;
    var $ = jQuery;
    
    if (typeof $.fn.DataTable === 'undefined') {
        console.log('DataTable not available');
        return;
    }
    
    var tableEl = $('#rekapTable');
    if (!tableEl.length) return;
    
    // Check if table has actual data (not just empty state)
    if (tableEl.find('tbody tr td[colspan]').length > 0) {
        console.log('DataTable skipped: empty state detected');
        return;
    }
    if (tableEl.find('tbody tr').length === 0) {
        console.log('DataTable skipped: no data rows');
        return;
    }
    
    // Check if already initialized
    if ($.fn.DataTable.isDataTable('#rekapTable')) {
        console.log('DataTable already initialized');
        return;
    }
    
    try {
        rekapDataTable = tableEl.DataTable({
            "paging": true,
            "lengthChange": true,
            "searching": true,
            "ordering": true,
            "info": true,
            "autoWidth": false,
            "responsive": false, // Disable responsive for complex header
            "pageLength": 25,
            "language": {
                "processing": "Sedang memproses...",
                "lengthMenu": "Tampilkan _MENU_ data",
                "zeroRecords": "Data tidak ditemukan",
                "info": "Menampilkan _START_ sampai _END_ dari _TOTAL_ data",
                "infoEmpty": "Menampilkan 0 data",
                "infoFiltered": "(dari _MAX_ total data)",
                "search": "Cari:",
                "paginate": {
                    "first": "Pertama",
                    "last": "Terakhir",
                    "next": "Selanjutnya",
                    "previous": "Sebelumnya"
                }
            },
            "order": [[2, "asc"]], // Sort by nama
            "columnDefs": [
                { "targets": [0, 14], "orderable": false }, // No, Aksi not sortable
                { "targets": [5, 6, 7, 8, 9, 10], "className": "text-center" } // K, LW, LT, S, I, A
            ]
        });
        
        console.log('✓ DataTable initialized');
    } catch (e) {
        console.error('DataTable initialization error:', e.message);
        console.log('Skipping DataTable due to complex header structure');
    }
}

function destroyRekapDataTable() {
    if (rekapDataTable) {
        rekapDataTable.destroy();
        rekapDataTable = null;
    }
}

// ============================================
// UI FUNCTIONS (Global)
// ============================================
function initTooltipsRekap() {
    if (typeof jQuery === 'undefined') return;
    var $ = jQuery;
    
    if ($.fn.tooltip) {
        $('[data-toggle="tooltip"], [title]').tooltip();
    }
}

function autoDismissAlertsRekap(delay) {
    if (typeof jQuery === 'undefined') return;
    var $ = jQuery;
    
    delay = delay || 5000;
    setTimeout(function() {
        $('.alert-success, .alert-danger').fadeOut('slow');
    }, delay);
}

// ============================================
// PUBLIC API
// ============================================
var KehadiranRekap = {
    init: function(config) {
        console.log('=== KehadiranRekap.init() called ===');
        KehadiranRekapConfig.baseUrl = config.baseUrl || '';
        KehadiranRekapConfig.filterBulan = config.filterBulan || '';
        KehadiranRekapConfig.filterTahun = config.filterTahun || '';
        
        if (config.chartData) {
            KehadiranRekapConfig.chartData = config.chartData;
        }
        
        console.log('Config:', KehadiranRekapConfig);
    },
    
    refreshCharts: refreshCharts,
    
    getConfig: function() {
        return KehadiranRekapConfig;
    }
};

// ============================================
// MAIN INITIALIZATION
// ============================================
function initKehadiranRekapPage() {
    console.log('=== initKehadiranRekapPage() called ===');
    
    var $ = jQuery;
    
    // Initialize UI components
    initTooltipsRekap();
    autoDismissAlertsRekap();
    
    // Initialize DataTable
    initRekapDataTable();
    
    // Initialize Charts (wait a bit for Chart.js to load)
    setTimeout(function() {
        initKehadiranChart();
        initLapakChart();
    }, 100);
    
    console.log('=== Kehadiran Rekap v2.1 Ready ===');
    console.log('Period:', KehadiranRekapConfig.filterBulan + '/' + KehadiranRekapConfig.filterTahun);
}

// ============================================
// WAIT FOR JQUERY THEN INIT
// ============================================
function waitForJQueryKehadiranRekap() {
    if (typeof jQuery !== 'undefined') {
        jQuery(document).ready(function() {
            initKehadiranRekapPage();
        });
    } else {
        console.log('Waiting for jQuery...');
        setTimeout(waitForJQueryKehadiranRekap, 100);
    }
}

// Start waiting for jQuery
waitForJQueryKehadiranRekap();