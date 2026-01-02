/**
 * ============================================
 * FILE: assets/js/custom/laporan/pinjaman.js
 * JavaScript untuk halaman Laporan Pinjaman
 * VERSION: 2.0
 * ============================================
 * 
 * FEATURES:
 * - Select2 initialization
 * - DataTable initialization (inline language - CORS fix)
 * - Chart.js doughnut chart for status distribution
 * - Chart.js horizontal bar chart for payment progress
 * - Wait for dependencies pattern
 * ============================================
 */

// ============================================
// GLOBAL CONFIG (set from PHP)
// ============================================
var LAPORAN_PINJAMAN_CONFIG = {
    baseUrl: '',
    chartStatus: {
        aktif: 0,
        lunas: 0,
        pending: 0,
        ditolak: 0
    },
    chartPembayaran: {
        terbayar: 0,
        sisa: 0
    }
};

// ============================================
// SET CONFIG FROM PHP
// ============================================
function setLaporanPinjamanConfig(config) {
    LAPORAN_PINJAMAN_CONFIG = Object.assign(LAPORAN_PINJAMAN_CONFIG, config);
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
var chartStatus = null;
var chartPembayaran = null;

// ============================================
// INITIALIZE SELECT2
// ============================================
function initSelect2($) {
    if ($.fn.select2) {
        $('.select2').select2({
            theme: 'bootstrap4',
            allowClear: true,
            placeholder: 'Pilih...'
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
    
    var table = $('#tablePinjaman');
    if (!table.length) {
        console.warn('Table #tablePinjaman not found');
        return;
    }
    
    // Check if already initialized
    if ($.fn.DataTable.isDataTable('#tablePinjaman')) {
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
            "pageLength": 25,
            "order": [[4, 'desc']], // Order by tanggal pengajuan descending
            "language": DATATABLE_INDONESIA,
            "columnDefs": [
                { "orderable": false, "targets": [0, 9, 11] }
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
// INITIALIZE STATUS CHART (DOUGHNUT)
// ============================================
function initStatusChart() {
    var canvas = document.getElementById('chartStatusPinjaman');
    if (!canvas || typeof Chart === 'undefined') {
        console.warn('Status chart canvas or Chart.js not found');
        return;
    }
    
    var config = LAPORAN_PINJAMAN_CONFIG;
    var data = config.chartStatus;
    
    var ctx = canvas.getContext('2d');
    chartStatus = new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: ['Aktif', 'Lunas', 'Pending', 'Ditolak'],
            datasets: [{
                data: [
                    data.aktif || 0,
                    data.lunas || 0,
                    data.pending || 0,
                    data.ditolak || 0
                ],
                backgroundColor: [
                    '#ffc107', // warning - Aktif
                    '#28a745', // success - Lunas
                    '#6c757d', // secondary - Pending
                    '#dc3545'  // danger - Ditolak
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
                            return context.label + ': ' + value + ' (' + percentage + '%)';
                        }
                    }
                }
            }
        }
    });
    
    console.log('✓ Status chart initialized');
}

// ============================================
// INITIALIZE PEMBAYARAN CHART (HORIZONTAL BAR)
// ============================================
function initPembayaranChart() {
    var canvas = document.getElementById('chartPembayaran');
    if (!canvas || typeof Chart === 'undefined') {
        console.warn('Pembayaran chart canvas or Chart.js not found');
        return;
    }
    
    var config = LAPORAN_PINJAMAN_CONFIG;
    var data = config.chartPembayaran;
    
    var ctx = canvas.getContext('2d');
    chartPembayaran = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: ['Total Pinjaman'],
            datasets: [
                {
                    label: 'Sudah Dibayar',
                    data: [data.terbayar || 0],
                    backgroundColor: '#28a745',
                    borderWidth: 0
                },
                {
                    label: 'Sisa Pinjaman',
                    data: [data.sisa || 0],
                    backgroundColor: '#dc3545',
                    borderWidth: 0
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            indexAxis: 'y',
            plugins: {
                legend: {
                    position: 'bottom'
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
                x: {
                    stacked: true,
                    ticks: {
                        callback: function(value) {
                            return 'Rp ' + (value / 1000000).toFixed(0) + 'jt';
                        }
                    }
                },
                y: {
                    stacked: true
                }
            }
        }
    });
    
    console.log('✓ Pembayaran chart initialized');
}

// ============================================
// INITIALIZE PAGE
// ============================================
function initPage() {
    var $ = jQuery;
    
    console.log('=== Laporan Pinjaman v2.0 INITIALIZED ===');
    
    // Initialize components
    initSelect2($);
    initDataTable($);
    initStatusChart();
    initPembayaranChart();
    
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