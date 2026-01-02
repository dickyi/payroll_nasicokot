/**
 * ============================================
 * FILE: assets/js/custom/divisi/detail.js
 * JavaScript untuk halaman Detail Divisi
 * VERSION: 2.3
 * ============================================
 * 
 * FEATURES:
 * - DataTables for karyawan list
 * - SweetAlert confirmations
 * - Wait for jQuery pattern
 * ============================================
 */

// ============================================
// GLOBAL CONFIG (set from PHP)
// ============================================
var DETAIL_CONFIG = {
    isActive: 1,
    hasKaryawan: false
};

// ============================================
// SET CONFIG FROM PHP
// ============================================
function setDetailConfig(config) {
    DETAIL_CONFIG = Object.assign(DETAIL_CONFIG, config);
}

// ============================================
// INITIALIZE DATATABLE
// ============================================
function initDataTable($) {
    if (typeof $.fn.DataTable === 'undefined') {
        console.warn('DataTables not loaded');
        return;
    }
    
    if (!DETAIL_CONFIG.hasKaryawan) {
        return;
    }
    
    if ($.fn.DataTable.isDataTable('#tableKaryawan')) {
        return; // Already initialized
    }
    
    $('#tableKaryawan').DataTable({
        "responsive": true,
        "lengthChange": false,
        "autoWidth": false,
        "pageLength": 10,
        "language": {
            "search": "Cari:",
            "paginate": {
                "first": "Pertama",
                "last": "Terakhir",
                "next": "Selanjutnya",
                "previous": "Sebelumnya"
            },
            "info": "Menampilkan _START_ sampai _END_ dari _TOTAL_ karyawan",
            "infoEmpty": "Menampilkan 0 sampai 0 dari 0 karyawan",
            "infoFiltered": "(difilter dari _MAX_ total karyawan)",
            "zeroRecords": "Tidak ada data yang cocok",
            "emptyTable": "Tidak ada data tersedia"
        },
        "order": [[1, "asc"]] // Sort by NIK
    });
    
    console.log('DataTable initialized');
}

// ============================================
// SETUP TOGGLE STATUS CONFIRMATION
// ============================================
function setupToggleStatus($) {
    $(document).on('click', 'a[href*="toggle_status"]', function(e) {
        e.preventDefault();
        var href = $(this).attr('href');
        var isActive = DETAIL_CONFIG.isActive;
        var action = isActive ? 'Non-Aktifkan' : 'Aktifkan';
        
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                title: action + ' Divisi?',
                text: 'Yakin ingin ' + action.toLowerCase() + ' divisi ini?',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: isActive ? '#6c757d' : '#28a745',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Ya, ' + action,
                cancelButtonText: 'Batal'
            }).then(function(result) {
                if (result.isConfirmed) {
                    window.location.href = href;
                }
            });
        } else {
            if (confirm('Yakin ingin ' + action.toLowerCase() + ' divisi ini?')) {
                window.location.href = href;
            }
        }
    });
}

// ============================================
// SETUP DELETE CONFIRMATION
// ============================================
function setupDeleteConfirm($) {
    $(document).on('click', 'a[href*="divisi/delete"]', function(e) {
        e.preventDefault();
        var href = $(this).attr('href');
        
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                title: 'Hapus Divisi?',
                html: '<strong>PERHATIAN!</strong><br>Data yang dihapus tidak dapat dikembalikan.<br>Yakin ingin menghapus divisi ini?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
                cancelButtonColor: '#6c757d',
                confirmButtonText: '<i class="fas fa-trash mr-1"></i>Ya, Hapus',
                cancelButtonText: 'Batal'
            }).then(function(result) {
                if (result.isConfirmed) {
                    window.location.href = href;
                }
            });
        } else {
            if (confirm('PERHATIAN! Yakin ingin menghapus divisi ini? Data tidak dapat dikembalikan!')) {
                window.location.href = href;
            }
        }
    });
}

// ============================================
// INITIALIZE PAGE
// ============================================
function initPage() {
    console.log('Detail Divisi v2.3 - Initializing...');
    
    var $ = jQuery;
    
    // Initialize components
    initDataTable($);
    setupToggleStatus($);
    setupDeleteConfirm($);
    
    // Initialize tooltips
    if (typeof $.fn.tooltip !== 'undefined') {
        $('[data-toggle="tooltip"], [title]').tooltip({
            trigger: 'hover'
        });
    }
    
    console.log('Detail Divisi v2.3 - Ready');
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