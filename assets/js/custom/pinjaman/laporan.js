/**
 * ============================================
 * FILE: assets/js/custom/pinjaman/laporan.js
 * JavaScript untuk halaman Laporan Pinjaman
 * VERSION: 2.0
 * ============================================
 * 
 * FEATURES:
 * - DataTable initialization (inline language - CORS fix)
 * - Chart.js doughnut chart for status distribution
 * - Wait for dependencies pattern
 * ============================================
 */

// ============================================
// INDONESIAN LANGUAGE FOR DATATABLE (INLINE - CORS fix)
// ============================================
var DATATABLE_INDONESIA = {
    "emptyTable": "Tidak ada data",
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
// GLOBAL CONFIG (set from PHP)
// ============================================
var PINJAMAN_LAPORAN_CONFIG = {
    chartData: {
        aktif: 0,
        lunas: 0,
        cancelled: 0
    }
};

// ============================================
// SET CONFIG FROM PHP
// ============================================
function setPinjamanLaporanConfig(config) {
    PINJAMAN_LAPORAN_CONFIG = Object.assign(PINJAMAN_LAPORAN_CONFIG, config);
}

// ============================================
// INITIALIZE DATATABLE
// ============================================
function initDataTable($) {
    if (!$.fn.DataTable) {
        console.warn('DataTable not available');
        return;
    }
    
    var $table = $('#tabel-summary');
    if (!$table.length) {
        console.warn('Table #tabel-summary not found');
        return;
    }
    
    // Check if already initialized
    if ($.fn.DataTable.isDataTable('#tabel-summary')) {
        console.log('DataTable already initialized');
        return;
    }
    
    try {
        $table.DataTable({
            "paging": true,
            "lengthChange": false,
            "searching": true,
            "ordering": true,
            "info": false,
            "autoWidth": false,
            "pageLength": 10,
            "order": [[4, 'desc']], // Sort by sisa hutang descending
            "columnDefs": [
                {
                    // Custom sorting untuk kolom angka
                    "type": "num",
                    "targets": [3, 4],
                    "render": function(data, type, row) {
                        if (type === 'sort' || type === 'type') {
                            var num = data.replace(/[^\d]/g, '');
                            return parseInt(num) || 0;
                        }
                        return data;
                    }
                }
            ],
            "language": DATATABLE_INDONESIA
        });
        
        console.log('✓ DataTable initialized');
    } catch (error) {
        console.error('DataTable initialization error:', error);
        
        // Fallback
        try {
            $table.DataTable({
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
// INITIALIZE CHART
// ============================================
function initChart() {
    if (typeof Chart === 'undefined') {
        console.warn('Chart.js not available');
        return;
    }
    
    var canvas = document.getElementById('chartStatus');
    if (!canvas) {
        console.warn('Canvas #chartStatus not found');
        return;
    }
    
    var ctx = canvas.getContext('2d');
    var data = PINJAMAN_LAPORAN_CONFIG.chartData;
    
    // Check if all values are 0
    var total = data.aktif + data.lunas + data.cancelled;
    if (total === 0) {
        // Show empty state
        canvas.style.display = 'none';
        var parent = canvas.parentElement;
        var emptyDiv = document.createElement('div');
        emptyDiv.className = 'text-center text-muted py-4';
        emptyDiv.innerHTML = '<i class="fas fa-chart-pie fa-3x mb-2" style="opacity: 0.3;"></i><p>Tidak ada data untuk ditampilkan</p>';
        parent.appendChild(emptyDiv);
        console.log('✓ Chart empty state shown');
        return;
    }
    
    try {
        new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: ['Aktif', 'Lunas', 'Dibatalkan'],
                datasets: [{
                    data: [data.aktif, data.lunas, data.cancelled],
                    backgroundColor: ['#ffc107', '#28a745', '#6c757d'],
                    borderWidth: 0,
                    hoverOffset: 4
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
                            usePointStyle: true,
                            font: {
                                size: 12
                            }
                        }
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                var label = context.label || '';
                                var value = context.raw || 0;
                                var total = context.dataset.data.reduce(function(a, b) { return a + b; }, 0);
                                var percentage = total > 0 ? Math.round((value / total) * 100) : 0;
                                return label + ': ' + value + ' (' + percentage + '%)';
                            }
                        }
                    }
                },
                cutout: '60%'
            }
        });
        
        console.log('✓ Chart initialized');
    } catch (error) {
        console.error('Chart initialization error:', error);
    }
}

// ============================================
// MAIN INITIALIZATION
// ============================================
(function waitForDependencies() {
    if (typeof jQuery === 'undefined') {
        setTimeout(waitForDependencies, 100);
        return;
    }
    
    jQuery(document).ready(function($) {
        
        console.log('=== Pinjaman Laporan v2.0 INITIALIZED ===');
        
        // Initialize DataTable
        initDataTable($);
        
        // Initialize Chart (wait a bit for Chart.js to load)
        setTimeout(function() {
            initChart();
        }, 100);
        
        console.log('✓ All components initialized');
        
    });
})();