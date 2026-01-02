/**
 * Kehadiran Index Page Scripts
 * Path: assets/js/custom/kehadiran/index.js
 * Version: 4.3
 */

// =============================================
// GLOBAL VARIABLES
// =============================================
var KehadiranIndex = {
    baseUrl: '', // Will be set on init
    todayDate: '', // Will be set on init
    serverDate: '' // Will be set on init
};

// =============================================
// NAVIGATION FUNCTIONS
// =============================================

/**
 * Navigate to specific date card
 * @param {string} targetId - The ID of the target date card
 */
function navigateToDate(targetId) {
    console.log('Navigate to:', targetId);
    
    var targetCard = document.getElementById(targetId);
    if (!targetCard) {
        console.log('Card not found:', targetId);
        return;
    }
    
    // Collapse all cards
    var allCollapses = document.querySelectorAll('#accordionKehadiran .collapse');
    for (var i = 0; i < allCollapses.length; i++) {
        allCollapses[i].classList.remove('show');
    }
    
    // Update all icons
    var allIcons = document.querySelectorAll('#accordionKehadiran .collapse-icon');
    for (var i = 0; i < allIcons.length; i++) {
        allIcons[i].classList.remove('rotated');
    }
    
    // Expand target after delay
    setTimeout(function() {
        var targetCollapse = targetCard.querySelector('.collapse');
        var targetIcon = targetCard.querySelector('.collapse-icon');
        var targetHeader = targetCard.querySelector('.collapsed-header');
        
        if (targetCollapse) {
            targetCollapse.classList.add('show');
        }
        if (targetIcon) {
            targetIcon.classList.add('rotated');
        }
        if (targetHeader) {
            targetHeader.setAttribute('aria-expanded', 'true');
        }
        
        // Scroll to target
        var rect = targetCard.getBoundingClientRect();
        var scrollTop = window.pageYOffset || document.documentElement.scrollTop;
        var targetPosition = rect.top + scrollTop - 130;
        
        window.scrollTo({
            top: targetPosition,
            behavior: 'smooth'
        });
        
        // Highlight effect
        targetCard.classList.add('highlight-effect');
        setTimeout(function() {
            targetCard.classList.remove('highlight-effect');
        }, 2500);
        
    }, 250);
}

/**
 * Expand all accordion cards
 */
function expandAllCards() {
    console.log('Expand All');
    var allCollapses = document.querySelectorAll('#accordionKehadiran .collapse');
    var allIcons = document.querySelectorAll('#accordionKehadiran .collapse-icon');
    var allHeaders = document.querySelectorAll('#accordionKehadiran .collapsed-header');
    
    for (var i = 0; i < allCollapses.length; i++) {
        allCollapses[i].classList.add('show');
    }
    for (var i = 0; i < allIcons.length; i++) {
        allIcons[i].classList.add('rotated');
    }
    for (var i = 0; i < allHeaders.length; i++) {
        allHeaders[i].setAttribute('aria-expanded', 'true');
    }
}

/**
 * Collapse all accordion cards
 */
function collapseAllCards() {
    console.log('Collapse All');
    var allCollapses = document.querySelectorAll('#accordionKehadiran .collapse');
    var allIcons = document.querySelectorAll('#accordionKehadiran .collapse-icon');
    var allHeaders = document.querySelectorAll('#accordionKehadiran .collapsed-header');
    
    for (var i = 0; i < allCollapses.length; i++) {
        allCollapses[i].classList.remove('show');
    }
    for (var i = 0; i < allIcons.length; i++) {
        allIcons[i].classList.remove('rotated');
    }
    for (var i = 0; i < allHeaders.length; i++) {
        allHeaders[i].setAttribute('aria-expanded', 'false');
    }
}

/**
 * Toggle icon on header click
 * @param {HTMLElement} header - The header element
 */
function toggleCardIcon(header) {
    var icon = header.querySelector('.collapse-icon');
    if (icon) {
        icon.classList.toggle('rotated');
    }
}

// =============================================
// DELETE FUNCTIONS
// =============================================

/**
 * Delete single kehadiran record
 * @param {number} id - Record ID
 * @param {string} nama - Employee name
 * @param {string} tanggal - Date string
 */
function hapusKehadiran(id, nama, tanggal) {
    if (typeof Swal !== 'undefined') {
        Swal.fire({
            title: 'Hapus Data?',
            html: '<p>Hapus kehadiran <strong>' + nama + '</strong><br>Tanggal: ' + tanggal + '</p>',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc3545',
            confirmButtonText: '<i class="fas fa-trash"></i> Hapus',
            cancelButtonText: 'Batal'
        }).then(function(result) {
            if (result.isConfirmed) {
                window.location.href = KehadiranIndex.baseUrl + 'kehadiran/delete/' + id;
            }
        });
    } else {
        if (confirm('Hapus kehadiran ' + nama + ' tanggal ' + tanggal + '?')) {
            window.location.href = KehadiranIndex.baseUrl + 'kehadiran/delete/' + id;
        }
    }
}

/**
 * Delete all kehadiran records for a specific date
 * @param {string} tanggal - Date in Y-m-d format
 * @param {string} tanggalText - Formatted date text
 * @param {number} jumlahData - Number of records
 */
function hapusSemuaKehadiran(tanggal, tanggalText, jumlahData) {
    if (typeof Swal !== 'undefined') {
        Swal.fire({
            title: 'Hapus Semua Data?',
            html: '<div class="alert alert-danger">' +
                  '<strong>' + tanggalText + '</strong><br>' +
                  '<h4>' + jumlahData + ' Karyawan</h4>' +
                  '</div>' +
                  '<p class="text-muted">Ketik <strong>HAPUS</strong> untuk konfirmasi:</p>' +
                  '<input type="text" id="confirmInput" class="form-control text-center" placeholder="HAPUS">',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc3545',
            confirmButtonText: '<i class="fas fa-trash-alt"></i> Hapus Semua',
            cancelButtonText: 'Batal',
            preConfirm: function() {
                var input = document.getElementById('confirmInput');
                if (!input || input.value !== 'HAPUS') {
                    Swal.showValidationMessage('Ketik HAPUS untuk melanjutkan');
                    return false;
                }
                return true;
            }
        }).then(function(result) {
            if (result.isConfirmed) {
                window.location.href = KehadiranIndex.baseUrl + 'kehadiran/delete_by_date/' + tanggal;
            }
        });
    } else {
        var konfirmasi = prompt('Ketik HAPUS untuk menghapus ' + jumlahData + ' data tanggal ' + tanggalText);
        if (konfirmasi === 'HAPUS') {
            window.location.href = KehadiranIndex.baseUrl + 'kehadiran/delete_by_date/' + tanggal;
        }
    }
}

// =============================================
// UTILITY FUNCTIONS
// =============================================

/**
 * Auto scroll to today's card
 */
function scrollToToday() {
    if (KehadiranIndex.todayDate) {
        var todayCard = document.getElementById('date-' + KehadiranIndex.todayDate);
        if (todayCard) {
            var rect = todayCard.getBoundingClientRect();
            var scrollTop = window.pageYOffset || document.documentElement.scrollTop;
            window.scrollTo({
                top: rect.top + scrollTop - 130,
                behavior: 'smooth'
            });
        }
    }
}

/**
 * Initialize the page
 * @param {object} config - Configuration object
 */
function initKehadiranIndex(config) {
    // Set configuration
    KehadiranIndex.baseUrl = config.baseUrl || '';
    KehadiranIndex.todayDate = config.todayDate || '';
    KehadiranIndex.serverDate = config.serverDate || '';
    
    console.log('=== Kehadiran v4.3 Ready ===');
    console.log('Server Date (Jakarta):', KehadiranIndex.serverDate);
    console.log('Today:', KehadiranIndex.todayDate);
    
    // Add click handler to headers for icon toggle
    var headers = document.querySelectorAll('.collapsed-header');
    for (var i = 0; i < headers.length; i++) {
        headers[i].addEventListener('click', function() {
            toggleCardIcon(this);
        });
    }
    
    // Add today-highlight class to today's card
    if (KehadiranIndex.todayDate) {
        var todayCard = document.getElementById('date-' + KehadiranIndex.todayDate);
        if (todayCard) {
            todayCard.classList.add('today-highlight');
        }
    }
    
    // Auto scroll to today if configured
    if (config.autoScrollToToday) {
        setTimeout(scrollToToday, 500);
    }
    
    console.log('✅ Navigation functions loaded!');
}

// =============================================
// JQUERY INITIALIZATION (if available)
// =============================================
if (typeof jQuery !== 'undefined') {
    jQuery(function($) {
        // Initialize Select2
        if ($.fn.select2) {
            $('.select2').select2({
                theme: 'bootstrap4',
                allowClear: true
            });
        }
        
        // Initialize Tooltips
        $('[data-toggle="tooltip"]').tooltip();
        
        // Auto-hide alerts
        setTimeout(function() {
            $('.alert-success, .alert-warning').fadeOut('slow');
        }, 4000);
    });
}

// =============================================
// DOM READY (Vanilla JS fallback)
// =============================================
document.addEventListener('DOMContentLoaded', function() {
    // Check if initKehadiranIndex was called
    if (!KehadiranIndex.baseUrl) {
        console.warn('Kehadiran Index not initialized. Call initKehadiranIndex() with config.');
    }
});