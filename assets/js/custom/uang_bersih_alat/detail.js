/**
 * ============================================
 * FILE: assets/js/custom/uang_bersih_alat/detail.js
 * JavaScript untuk halaman Detail Uang Bersih Alat
 * VERSION: 2.0
 * ============================================
 * 
 * FEATURES:
 * - Chart.js for history visualization
 * - Delete confirmation with SweetAlert2 fallback
 * - Auto dismiss alerts
 * - Wait for jQuery/Chart.js pattern
 * ============================================
 */

// ============================================
// GLOBAL CONFIG (set from PHP)
// ============================================
var UBA_DETAIL_CONFIG = {
    baseUrl: '',
    ubaId: 0,
    chartLabels: [],
    chartData: []
};

// ============================================
// SET CONFIG FROM PHP
// ============================================
function setUBADetailConfig(config) {
    UBA_DETAIL_CONFIG = Object.assign(UBA_DETAIL_CONFIG, config);
}

// ============================================
// INITIALIZE CHART
// ============================================
function initChart() {
    var ctx = document.getElementById('chartRiwayat');
    
    if (!ctx) {
        console.warn('Chart canvas not found');
        return;
    }
    
    if (typeof Chart === 'undefined') {
        console.warn('Chart.js not loaded');
        return;
    }
    
    var chartRiwayat = new Chart(ctx.getContext('2d'), {
        type: 'bar',
        data: {
            labels: UBA_DETAIL_CONFIG.chartLabels,
            datasets: [{
                label: 'Jumlah (Rp)',
                data: UBA_DETAIL_CONFIG.chartData,
                backgroundColor: 'rgba(40, 167, 69, 0.7)',
                borderColor: 'rgba(40, 167, 69, 1)',
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            plugins: {
                legend: {
                    display: false
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(value) {
                            return 'Rp ' + value.toLocaleString('id-ID');
                        }
                    }
                }
            }
        }
    });
    
    console.log('✓ Chart initialized');
}

// ============================================
// CONFIRM DELETE
// ============================================
function confirmDelete(id) {
    // Try SweetAlert2 first
    if (typeof Swal !== 'undefined') {
        Swal.fire({
            title: 'Hapus Data?',
            text: 'Data yang dihapus tidak dapat dikembalikan!',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Ya, Hapus!',
            cancelButtonText: 'Batal'
        }).then(function(result) {
            if (result.isConfirmed) {
                document.getElementById('deleteForm').submit();
            }
        });
    } else {
        // Fallback to confirm
        if (confirm('Hapus Data?\n\nData yang dihapus tidak dapat dikembalikan!')) {
            document.getElementById('deleteForm').submit();
        }
    }
}

// Make confirmDelete available globally
window.confirmDelete = confirmDelete;

// ============================================
// PRINT DETAIL
// ============================================
function printDetail() {
    window.print();
}

// Make printDetail available globally
window.printDetail = printDetail;

// ============================================
// SETUP AUTO DISMISS ALERTS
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
    console.log('=== UBA DETAIL v2.0 INITIALIZED ===');
    
    // Initialize chart
    initChart();
    
    // Setup auto dismiss (if jQuery available)
    if (typeof jQuery !== 'undefined') {
        setupAutoDismissAlerts(jQuery);
    }
    
    console.log('✓ All handlers initialized');
}

// ============================================
// WAIT FOR DEPENDENCIES PATTERN
// ============================================
(function waitForDependencies() {
    // Check for Chart.js
    if (typeof Chart === 'undefined') {
        setTimeout(waitForDependencies, 100);
        return;
    }
    
    // DOM ready check
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initPage);
    } else {
        initPage();
    }
})();