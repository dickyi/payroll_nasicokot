/**
 * ============================================
 * FILE: assets/js/custom/uang_bersih_alat/index.js
 * JavaScript untuk halaman Uang Bersih Alat Index
 * VERSION: 2.0
 * ============================================
 * 
 * FEATURES:
 * - Delete modal with vanilla JS fallback
 * - DataTable initialization
 * - Select2 initialization
 * - Auto-dismiss flash messages
 * - Smooth scroll
 * - Wait for jQuery pattern
 * ============================================
 */

// ============================================
// GLOBAL CONFIG (set from PHP)
// ============================================
var UBA_CONFIG = {
    baseUrl: ''
};

// ============================================
// SET CONFIG FROM PHP
// ============================================
function setUBAConfig(config) {
    UBA_CONFIG = Object.assign(UBA_CONFIG, config);
}

// ============================================
// SHOW DELETE MODAL
// ============================================
function showDeleteModal() {
    var modal = document.getElementById('deleteModal');
    
    // Try jQuery/Bootstrap first
    if (typeof jQuery !== 'undefined' && typeof jQuery.fn.modal !== 'undefined') {
        jQuery('#deleteModal').modal('show');
        return;
    }
    
    // Try Bootstrap 5 native
    if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
        var bsModal = new bootstrap.Modal(modal);
        bsModal.show();
        return;
    }
    
    // Fallback - manual show
    modal.classList.add('show');
    modal.style.display = 'block';
    modal.setAttribute('aria-hidden', 'false');
    document.body.classList.add('modal-open');
    
    // Create backdrop
    var backdrop = document.createElement('div');
    backdrop.className = 'modal-backdrop fade show';
    backdrop.id = 'modal-backdrop-custom';
    document.body.appendChild(backdrop);
}

// ============================================
// HIDE DELETE MODAL
// ============================================
function hideDeleteModal() {
    var modal = document.getElementById('deleteModal');
    
    // Try jQuery first
    if (typeof jQuery !== 'undefined' && typeof jQuery.fn.modal !== 'undefined') {
        jQuery('#deleteModal').modal('hide');
        return;
    }
    
    // Manual hide
    modal.classList.remove('show');
    modal.style.display = 'none';
    modal.setAttribute('aria-hidden', 'true');
    document.body.classList.remove('modal-open');
    
    // Remove backdrop
    var backdrop = document.getElementById('modal-backdrop-custom');
    if (backdrop) {
        backdrop.remove();
    }
}

// ============================================
// DELETE HANDLER - Event Delegation (Vanilla JS)
// ============================================
function setupDeleteHandler() {
    document.addEventListener('click', function(e) {
        // Check if clicked element or its parent has btn-delete-item class
        var target = e.target;
        while (target && target !== document) {
            if (target.classList && target.classList.contains('btn-delete-item')) {
                e.preventDefault();
                
                var id = target.getAttribute('data-id');
                var nama = target.getAttribute('data-nama');
                var nik = target.getAttribute('data-nik');
                var lapak = target.getAttribute('data-lapak');
                var kode = target.getAttribute('data-kode');
                var jumlah = target.getAttribute('data-jumlah');
                
                // Set modal content
                document.getElementById('deleteNama').textContent = nama;
                document.getElementById('deleteNik').textContent = nik;
                document.getElementById('deleteLapak').textContent = lapak;
                document.getElementById('deleteKodeLapak').textContent = kode;
                document.getElementById('deleteJumlah').textContent = 'Rp ' + jumlah;
                
                // Set delete URL
                var deleteUrl = UBA_CONFIG.baseUrl + 'uang_bersih_alat/delete/' + id;
                document.getElementById('deleteConfirmBtn').href = deleteUrl;
                
                // Show modal
                showDeleteModal();
                return;
            }
            target = target.parentNode;
        }
    });
    
    // Close modal handler
    document.addEventListener('click', function(e) {
        if (e.target.getAttribute('data-dismiss') === 'modal' || 
            e.target.closest('[data-dismiss="modal"]')) {
            hideDeleteModal();
        }
    });
    
    console.log('✓ Delete handler setup');
}

// ============================================
// AUTO DISMISS FLASH MESSAGES
// ============================================
function setupAutoDismissAlerts() {
    setTimeout(function() {
        var alerts = document.querySelectorAll('.alert-dismissible');
        alerts.forEach(function(alert) {
            alert.style.transition = 'opacity 0.5s';
            alert.style.opacity = '0';
            setTimeout(function() {
                alert.style.display = 'none';
            }, 500);
        });
    }, 5000);
    console.log('✓ Auto-dismiss alerts setup');
}

// ============================================
// INITIALIZE DATATABLE
// ============================================
function initDataTable($) {
    if ($.fn.DataTable && !$.fn.DataTable.isDataTable('#dataTable')) {
        $('#dataTable').DataTable({
            "responsive": true,
            "autoWidth": false,
            "pageLength": 25,
            "lengthMenu": [[10, 25, 50, 100, -1], [10, 25, 50, 100, "Semua"]],
            "order": [[1, 'asc'], [3, 'asc']],
            "language": {
                "emptyTable": "Tidak ada data",
                "info": "Menampilkan _START_ - _END_ dari _TOTAL_ data",
                "infoEmpty": "Menampilkan 0 data",
                "infoFiltered": "(difilter dari _MAX_ total data)",
                "lengthMenu": "Tampilkan _MENU_ data",
                "search": "Cari:",
                "zeroRecords": "Tidak ditemukan data yang cocok",
                "paginate": {
                    "first": "Pertama",
                    "last": "Terakhir",
                    "next": "Selanjutnya",
                    "previous": "Sebelumnya"
                }
            },
            "columnDefs": [
                { "orderable": false, "targets": [8] },
                { "className": "text-center", "targets": [0, 5, 8] }
            ]
        });
        console.log('✓ DataTable initialized');
    }
}

// ============================================
// INITIALIZE SELECT2
// ============================================
function initSelect2($) {
    if ($.fn.select2) {
        $('.select2bs4').select2({
            theme: 'bootstrap4',
            allowClear: true,
            placeholder: 'Pilih...',
            width: '100%'
        });
        console.log('✓ Select2 initialized');
    }
}

// ============================================
// INITIALIZE TOOLTIPS
// ============================================
function initTooltips($) {
    if ($.fn.tooltip) {
        $('[data-toggle="tooltip"]').tooltip();
        console.log('✓ Tooltips initialized');
    }
}

// ============================================
// SETUP SMOOTH SCROLL
// ============================================
function setupSmoothScroll($) {
    $('.scroll-to-data').click(function(e) {
        e.preventDefault();
        $('html, body').animate({
            scrollTop: $('#dataCard').offset().top - 70
        }, 500);
    });
    console.log('✓ Smooth scroll setup');
}

// ============================================
// INITIALIZE PAGE (jQuery dependent)
// ============================================
function initPageWithjQuery() {
    var $ = jQuery;
    
    console.log('=== UBA Index: jQuery Ready ===');
    
    initDataTable($);
    initSelect2($);
    initTooltips($);
    setupSmoothScroll($);
    
    console.log('✓ All jQuery components initialized');
}

// ============================================
// INITIALIZE PAGE (Vanilla JS - runs immediately)
// ============================================
function initPage() {
    console.log('=== UBA INDEX v2.0 INITIALIZED ===');
    
    // Setup vanilla JS handlers (no jQuery needed)
    setupDeleteHandler();
    setupAutoDismissAlerts();
    
    console.log('✓ Vanilla JS handlers initialized');
}

// ============================================
// RUN VANILLA JS IMMEDIATELY
// ============================================
document.addEventListener('DOMContentLoaded', initPage);

// ============================================
// WAIT FOR JQUERY PATTERN
// ============================================
(function waitForjQuery() {
    if (typeof jQuery === 'undefined') {
        setTimeout(waitForjQuery, 100);
        return;
    }
    
    jQuery(document).ready(initPageWithjQuery);
})();