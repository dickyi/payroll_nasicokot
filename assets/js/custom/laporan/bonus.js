/**
 * ============================================
 * FILE: assets/js/custom/laporan/bonus.js
 * JavaScript untuk halaman Laporan Bonus
 * VERSION: 2.0
 * ============================================
 * 
 * FEATURES:
 * - Select2 initialization
 * - DataTable initialization
 * - Chart.js for pencapaian target
 * - Trend bonus modal with AJAX
 * - Wait for jQuery pattern
 * ============================================
 */

// ============================================
// GLOBAL CONFIG (set from PHP)
// ============================================
var LAPORAN_BONUS_CONFIG = {
    baseUrl: '',
    trendBonusUrl: '',
    filterTahun: 2025,
    pencapaianData: []
};

// ============================================
// SET CONFIG FROM PHP
// ============================================
function setLaporanBonusConfig(config) {
    LAPORAN_BONUS_CONFIG = Object.assign(LAPORAN_BONUS_CONFIG, config);
}

// Chart instances
var chartPencapaian = null;
var trendChart = null;

// ============================================
// INITIALIZE SELECT2
// ============================================
function initSelect2($) {
    $('.select2').select2({
        theme: 'bootstrap4',
        allowClear: true,
        placeholder: 'Pilih...'
    });
    
    console.log('✓ Select2 initialized');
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

// ============================================
// INITIALIZE DATATABLE
// ============================================
function initDataTable($) {
    if (!$.fn.DataTable || !$('#tableBonus').length) {
        return;
    }
    
    // Check if already initialized
    if ($.fn.DataTable.isDataTable('#tableBonus')) {
        return;
    }
    
    try {
        $('#tableBonus').DataTable({
            "paging": true,
            "lengthChange": true,
            "searching": true,
            "ordering": true,
            "info": true,
            "autoWidth": false,
            "responsive": true,
            "pageLength": 25,
            "order": [[4, 'desc']], // Order by omset descending
            "language": DATATABLE_INDONESIA,
            "columnDefs": [
                { "orderable": false, "targets": [0, 8] }
            ]
        });
        
        console.log('✓ DataTable initialized');
    } catch (error) {
        console.error('DataTable error:', error);
    }
}

// ============================================
// INITIALIZE PENCAPAIAN CHART
// ============================================
function initPencapaianChart() {
    var canvas = document.getElementById('chartPencapaian');
    if (!canvas || typeof Chart === 'undefined') {
        console.warn('Chart canvas or Chart.js not found');
        return;
    }
    
    var ctx = canvas.getContext('2d');
    var data = LAPORAN_BONUS_CONFIG.pencapaianData;
    
    // Prepare data
    var labels = data.map(function(item) { return item.nama_target; });
    var values = data.map(function(item) { return item.jumlah_karyawan || 0; });
    
    var colors = [
        '#28a745',
        '#17a2b8',
        '#ffc107',
        '#dc3545',
        '#6f42c1',
        '#fd7e14',
        '#20c997'
    ];
    
    chartPencapaian = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [{
                label: 'Jumlah Karyawan',
                data: values,
                backgroundColor: colors.slice(0, labels.length),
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
                            return context.raw + ' karyawan';
                        }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        stepSize: 1
                    }
                }
            }
        }
    });
    
    console.log('✓ Pencapaian chart initialized');
}

// ============================================
// SHOW TREND BONUS MODAL
// ============================================
function showTrendBonus(karyawanId, namaKaryawan) {
    var $ = jQuery;
    
    $('#trendNamaKaryawan').text(namaKaryawan);
    $('#modalTrendBonus').modal('show');
    
    // Fetch data via AJAX
    $.ajax({
        url: LAPORAN_BONUS_CONFIG.trendBonusUrl + karyawanId,
        type: 'GET',
        data: { tahun: LAPORAN_BONUS_CONFIG.filterTahun },
        dataType: 'json',
        success: function(response) {
            if (response.success && response.data) {
                renderTrendChart(response.data);
            } else {
                showAlert('warning', 'Data trend tidak ditemukan');
            }
        },
        error: function() {
            showAlert('error', 'Gagal memuat data trend bonus');
        }
    });
}

// Make available globally
window.showTrendBonus = showTrendBonus;

// ============================================
// RENDER TREND CHART
// ============================================
function renderTrendChart(data) {
    var canvas = document.getElementById('chartTrendBonus');
    if (!canvas || typeof Chart === 'undefined') return;
    
    var ctx = canvas.getContext('2d');
    
    // Destroy existing chart if exists
    if (trendChart) {
        trendChart.destroy();
    }
    
    var labels = data.map(function(item) { return item.nama_bulan; });
    var omsetData = data.map(function(item) { return item.omset; });
    var bonusData = data.map(function(item) { return item.bonus; });
    
    trendChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: labels,
            datasets: [
                {
                    label: 'Omset (Rp)',
                    data: omsetData,
                    borderColor: '#17a2b8',
                    backgroundColor: 'rgba(23, 162, 184, 0.1)',
                    fill: true,
                    tension: 0.4,
                    yAxisID: 'y'
                },
                {
                    label: 'Bonus (Rp)',
                    data: bonusData,
                    borderColor: '#28a745',
                    backgroundColor: 'rgba(40, 167, 69, 0.1)',
                    fill: true,
                    tension: 0.4,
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
                            return context.dataset.label + ': Rp ' + context.raw.toLocaleString('id-ID');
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
                            return 'Rp ' + (value / 1000000).toFixed(1) + 'jt';
                        }
                    }
                },
                y1: {
                    type: 'linear',
                    display: true,
                    position: 'right',
                    title: {
                        display: true,
                        text: 'Bonus (Rp)'
                    },
                    ticks: {
                        callback: function(value) {
                            return 'Rp ' + value.toLocaleString('id-ID');
                        }
                    },
                    grid: {
                        drawOnChartArea: false
                    }
                }
            }
        }
    });
    
    console.log('✓ Trend chart rendered');
}

// ============================================
// SHOW ALERT
// ============================================
function showAlert(type, message) {
    if (typeof Swal !== 'undefined') {
        Swal.fire({
            icon: type,
            title: type === 'error' ? 'Error!' : 'Perhatian!',
            text: message,
            confirmButtonColor: '#3085d6'
        });
    } else {
        alert(message);
    }
}

// ============================================
// INITIALIZE PAGE
// ============================================
function initPage() {
    var $ = jQuery;
    
    console.log('=== Laporan Bonus v2.0 INITIALIZED ===');
    
    // Initialize components
    initSelect2($);
    initDataTable($);
    initPencapaianChart();
    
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