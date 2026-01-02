/**
 * Kehadiran Detail Page Scripts
 * Path: assets/js/custom/kehadiran/detail.js
 * Version: 2.1 - Wait for jQuery
 * 
 * CHANGELOG v2.1:
 * - Fixed: Wait for jQuery before initialization
 * - All functions in global scope
 */

// ============================================
// GLOBAL CONFIGURATION
// ============================================
var KehadiranDetailConfig = {
    baseUrl: '',
    karyawanId: 0,
    bulan: '',
    tahun: ''
};

// ============================================
// UTILITY FUNCTIONS (Global)
// ============================================
function formatNumberDetail(num) {
    return new Intl.NumberFormat('id-ID').format(num || 0);
}

function formatCurrencyDetail(num) {
    return 'Rp ' + formatNumberDetail(num);
}

function showToastDetail(type, message) {
    if (typeof Swal !== 'undefined') {
        Swal.fire({
            icon: type,
            title: message,
            toast: true,
            position: 'top-end',
            showConfirmButton: false,
            timer: 3000,
            timerProgressBar: true
        });
    } else if (typeof toastr !== 'undefined') {
        toastr[type](message);
    } else {
        alert(message);
    }
}

// ============================================
// UI FUNCTIONS (Global)
// ============================================
function autoDismissAlerts(delay) {
    if (typeof jQuery === 'undefined') return;
    var $ = jQuery;
    
    delay = delay || 5000;
    setTimeout(function() {
        $('.alert-success, .alert-danger, .alert-warning').fadeOut('slow');
    }, delay);
}

function initTooltipsDetail() {
    if (typeof jQuery === 'undefined') return;
    var $ = jQuery;
    
    if ($.fn.tooltip) {
        $('[data-toggle="tooltip"]').tooltip();
    }
}

function initTableHover() {
    if (typeof jQuery === 'undefined') return;
    var $ = jQuery;
    
    $('#tableKehadiran tbody tr').hover(
        function() {
            $(this).addClass('table-active');
        },
        function() {
            $(this).removeClass('table-active');
        }
    );
}

function highlightToday() {
    if (typeof jQuery === 'undefined') return;
    var $ = jQuery;
    
    var today = new Date();
    var currentMonth = (today.getMonth() + 1).toString().padStart(2, '0');
    var currentYear = today.getFullYear().toString();
    
    if (KehadiranDetailConfig.bulan === currentMonth && KehadiranDetailConfig.tahun === currentYear) {
        var todayDate = today.getDate().toString().padStart(2, '0');
        
        $('#tableKehadiran tbody tr').each(function() {
            var rowDate = $(this).find('td:eq(1)').text().trim();
            if (rowDate.indexOf(todayDate + '/') === 0) {
                $(this).addClass('table-primary');
            }
        });
    }
}

// ============================================
// PERIOD FILTER FUNCTIONS (Global)
// ============================================
function initPeriodFilter() {
    if (typeof jQuery === 'undefined') return;
    var $ = jQuery;
    
    $('#formPeriode select').on('change', function() {
        submitPeriodFilter();
    });
}

function submitPeriodFilter() {
    var form = document.getElementById('formPeriode');
    if (form) {
        form.submit();
    }
}

// ============================================
// PRINT FUNCTIONS (Global)
// ============================================
function printPageDetail() {
    window.print();
}

function printTableDetail() {
    var tableEl = document.getElementById('tableKehadiran');
    if (!tableEl) return;
    
    var printContent = tableEl.outerHTML;
    var printWindow = window.open('', '_blank');
    
    printWindow.document.write('<html><head><title>Riwayat Kehadiran</title>');
    printWindow.document.write('<style>');
    printWindow.document.write('table { width: 100%; border-collapse: collapse; font-size: 12px; }');
    printWindow.document.write('th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }');
    printWindow.document.write('th { background-color: #007bff; color: white; }');
    printWindow.document.write('.badge { padding: 2px 6px; border-radius: 3px; font-size: 10px; }');
    printWindow.document.write('.text-right { text-align: right; }');
    printWindow.document.write('.text-center { text-align: center; }');
    printWindow.document.write('</style>');
    printWindow.document.write('</head><body>');
    printWindow.document.write('<h2>Riwayat Kehadiran - ' + KehadiranDetailConfig.bulan + '/' + KehadiranDetailConfig.tahun + '</h2>');
    printWindow.document.write(printContent);
    printWindow.document.write('</body></html>');
    
    printWindow.document.close();
    printWindow.print();
}

// ============================================
// EXPORT FUNCTIONS (Global)
// ============================================
function exportExcelDetail() {
    var url = KehadiranDetailConfig.baseUrl + 'kehadiran/export_excel_detail';
    url += '?karyawan_id=' + KehadiranDetailConfig.karyawanId;
    url += '&bulan=' + KehadiranDetailConfig.bulan;
    url += '&tahun=' + KehadiranDetailConfig.tahun;
    
    window.location.href = url;
}

function exportPDFDetail() {
    var url = KehadiranDetailConfig.baseUrl + 'kehadiran/export_pdf_detail';
    url += '?karyawan_id=' + KehadiranDetailConfig.karyawanId;
    url += '&bulan=' + KehadiranDetailConfig.bulan;
    url += '&tahun=' + KehadiranDetailConfig.tahun;
    
    window.open(url, '_blank');
}

// ============================================
// PUBLIC API
// ============================================
var KehadiranDetail = {
    init: function(config) {
        console.log('=== KehadiranDetail.init() called ===');
        KehadiranDetailConfig.baseUrl = config.baseUrl || '';
        KehadiranDetailConfig.karyawanId = config.karyawanId || 0;
        KehadiranDetailConfig.bulan = config.bulan || '';
        KehadiranDetailConfig.tahun = config.tahun || '';
        console.log('Config:', KehadiranDetailConfig);
    },
    
    print: printPageDetail,
    printTable: printTableDetail,
    exportExcel: exportExcelDetail,
    exportPDF: exportPDFDetail
};

// ============================================
// MAIN INITIALIZATION
// ============================================
function initKehadiranDetailPage() {
    console.log('=== initKehadiranDetailPage() called ===');
    
    var $ = jQuery;
    
    // Initialize components
    initPeriodFilter();
    initTooltipsDetail();
    initTableHover();
    highlightToday();
    
    // Auto-dismiss alerts
    setTimeout(function() {
        $('.alert-success, .alert-danger').fadeOut('slow');
    }, 5000);
    
    // Info alert dismiss after longer delay
    setTimeout(function() {
        $('.alert-info').fadeOut('slow');
    }, 10000);
    
    // Card collapse functionality
    $('.card-tools .btn-tool[data-card-widget="collapse"]').on('click', function() {
        var card = $(this).closest('.card');
        var cardBody = card.find('.card-body');
        var icon = $(this).find('i');
        
        cardBody.slideToggle(300);
        
        if (icon.hasClass('fa-minus')) {
            icon.removeClass('fa-minus').addClass('fa-plus');
        } else {
            icon.removeClass('fa-plus').addClass('fa-minus');
        }
    });
    
    // Smooth scroll to sections (ignore empty # links)
    $('a[href^="#"]').on('click', function(e) {
        var href = this.getAttribute('href');
        // Skip if href is just "#" or empty
        if (!href || href === '#' || href.length <= 1) {
            return;
        }
        try {
            var target = $(href);
            if (target.length) {
                e.preventDefault();
                $('html, body').animate({
                    scrollTop: target.offset().top - 70
                }, 500);
            }
        } catch (err) {
            // Ignore invalid selectors
            console.log('Invalid selector:', href);
        }
    });
    
    console.log('=== Kehadiran Detail v2.1 Ready ===');
    console.log('Karyawan ID:', KehadiranDetailConfig.karyawanId);
    console.log('Period:', KehadiranDetailConfig.bulan + '/' + KehadiranDetailConfig.tahun);
}

// ============================================
// WAIT FOR JQUERY THEN INIT
// ============================================
function waitForJQueryKehadiranDetail() {
    if (typeof jQuery !== 'undefined') {
        jQuery(document).ready(function() {
            initKehadiranDetailPage();
        });
    } else {
        console.log('Waiting for jQuery...');
        setTimeout(waitForJQueryKehadiranDetail, 100);
    }
}

// Start waiting for jQuery
waitForJQueryKehadiranDetail();