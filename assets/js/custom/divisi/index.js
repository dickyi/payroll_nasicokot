/**
 * ============================================
 * FILE: assets/js/custom/divisi/index.js
 * JavaScript untuk halaman Index Divisi
 * VERSION: 2.2
 * ============================================
 * 
 * FEATURES:
 * - DataTables initialization
 * - Delete confirmation with modal/SweetAlert
 * - Tooltips initialization
 * - Select2 initialization
 * - Flash messages with SweetAlert
 * - Wait for jQuery pattern
 * ============================================
 */

// ============================================
// GLOBAL VARIABLES (set from PHP)
// ============================================
var DIVISI_CONFIG = {
    baseUrl: '',
    deleteUrl: '',
    flashSuccess: '',
    flashError: ''
};

// ============================================
// SET CONFIG FROM PHP
// ============================================
function setDivisiConfig(config) {
    DIVISI_CONFIG = Object.assign(DIVISI_CONFIG, config);
}

// ============================================
// INITIALIZE TOOLTIPS
// ============================================
function initTooltips($) {
    if (typeof $.fn.tooltip !== 'undefined') {
        $('[data-toggle="tooltip"]').tooltip({
            trigger: 'hover'
        });
    }
}

// ============================================
// INITIALIZE SELECT2
// ============================================
function initSelect2($) {
    if (typeof $.fn.select2 !== 'undefined') {
        $('.select2').select2({
            theme: 'bootstrap4',
            width: '100%'
        });
    }
}

// ============================================
// INITIALIZE DATATABLE
// ============================================
function initDataTable($) {
    if (typeof $.fn.DataTable === 'undefined') {
        console.warn('DataTables not loaded');
        return null;
    }
    
    // Destroy existing DataTable if exists
    if ($.fn.DataTable.isDataTable('#divisiTable')) {
        $('#divisiTable').DataTable().destroy();
    }
    
    var table = $('#divisiTable').DataTable({
        "responsive": true,
        "lengthChange": true,
        "autoWidth": false,
        "processing": true,
        "stateSave": true,
        "order": [[2, 'asc']], // Order by Nama Divisi
        "pageLength": 25,
        "lengthMenu": [[10, 25, 50, 100, -1], [10, 25, 50, 100, "Semua"]],
        "language": {
            "processing": '<i class="fas fa-spinner fa-spin"></i> Sedang memproses...',
            "lengthMenu": "Tampilkan _MENU_ data per halaman",
            "zeroRecords": '<div class="text-center py-3"><i class="fas fa-search fa-2x mb-2 text-muted"></i><br>Data tidak ditemukan</div>',
            "info": "Menampilkan _START_ - _END_ dari _TOTAL_ data",
            "infoEmpty": "Menampilkan 0 - 0 dari 0 data",
            "infoFiltered": "(disaring dari _MAX_ total data)",
            "search": '<i class="fas fa-search"></i>',
            "searchPlaceholder": "Cari...",
            "paginate": {
                "first": '<i class="fas fa-angle-double-left"></i>',
                "last": '<i class="fas fa-angle-double-right"></i>',
                "next": '<i class="fas fa-angle-right"></i>',
                "previous": '<i class="fas fa-angle-left"></i>'
            }
        },
        "columnDefs": [
            {
                "targets": [0],      // Column No
                "orderable": false,
                "searchable": false
            },
            {
                "targets": [8],      // Column Actions
                "orderable": false,
                "searchable": false
            },
            {
                "targets": [3, 4, 5], // Columns with currency
                "type": "num-fmt"
            }
        ],
        "dom": '<"row"<"col-sm-12 col-md-6"l><"col-sm-12 col-md-6"f>>' +
               '<"row"<"col-sm-12"tr>>' +
               '<"row"<"col-sm-12 col-md-5"i><"col-sm-12 col-md-7"p>>',
        "drawCallback": function(settings) {
            // Re-initialize tooltips after table redraw
            initTooltips($);
        }
    });
    
    console.log('DataTable initialized successfully');
    return table;
}

// ============================================
// HANDLE DELETE BUTTON CLICK
// ============================================
function handleDeleteClick($, e) {
    e.preventDefault();
    e.stopPropagation();
    
    var $btn = $(e.currentTarget);
    var divisi_id = $btn.data('id');
    var nama = $btn.data('nama');
    var jumlah = parseInt($btn.data('jumlah')) || 0;
    
    console.log('Delete clicked - ID:', divisi_id, 'Nama:', nama, 'Jumlah Karyawan:', jumlah);
    
    // Hide tooltip first
    $btn.tooltip('hide');
    
    // Check if divisi has employees
    if (jumlah > 0) {
        showCannotDeleteAlert(nama, jumlah);
        return;
    }
    
    // Show delete confirmation modal
    $('#deleteNama').text(nama);
    $('#confirmDeleteBtn').attr('href', DIVISI_CONFIG.deleteUrl + divisi_id);
    $('#deleteModal').modal('show');
}

// ============================================
// SHOW CANNOT DELETE ALERT
// ============================================
function showCannotDeleteAlert(nama, jumlah) {
    if (typeof Swal !== 'undefined') {
        Swal.fire({
            icon: 'warning',
            title: 'Tidak Dapat Menghapus!',
            html: '<p>Divisi <strong>"' + nama + '"</strong> masih memiliki <strong>' + jumlah + ' karyawan</strong>.</p>' +
                  '<p class="mb-0">Silakan pindahkan karyawan terlebih dahulu atau ubah status divisi menjadi Non-Aktif.</p>',
            confirmButtonText: '<i class="fas fa-check"></i> OK',
            confirmButtonColor: '#ffc107',
            customClass: {
                confirmButton: 'btn btn-warning'
            }
        });
    } else {
        alert('Tidak dapat menghapus divisi "' + nama + '" karena masih memiliki ' + jumlah + ' karyawan.\n\nSilakan pindahkan karyawan terlebih dahulu.');
    }
}

// ============================================
// SHOW FLASH MESSAGES
// ============================================
function showFlashMessages() {
    if (typeof Swal === 'undefined') return;
    
    if (DIVISI_CONFIG.flashSuccess) {
        Swal.fire({
            icon: 'success',
            title: 'Berhasil!',
            text: DIVISI_CONFIG.flashSuccess,
            timer: 3000,
            timerProgressBar: true,
            showConfirmButton: false,
            toast: true,
            position: 'top-end'
        });
    }
    
    if (DIVISI_CONFIG.flashError) {
        Swal.fire({
            icon: 'error',
            title: 'Gagal!',
            text: DIVISI_CONFIG.flashError,
            confirmButtonText: '<i class="fas fa-check"></i> OK',
            confirmButtonColor: '#dc3545'
        });
    }
}

// ============================================
// SETUP EVENT LISTENERS
// ============================================
function setupEventListeners($) {
    // Delete Button Handler
    $(document).on('click', '.btn-delete', function(e) {
        handleDeleteClick($, e);
    });
    
    // Enter key on search field
    $('#filterForm input[name="search"]').on('keypress', function(e) {
        if (e.which === 13) {
            e.preventDefault();
            $('#filterForm').submit();
        }
    });
}

// ============================================
// INITIALIZE PAGE
// ============================================
function initPage() {
    console.log('Divisi Index v2.2 - Initializing...');
    
    // Use jQuery reference
    var $ = jQuery;
    
    console.log('jQuery version:', $.fn.jquery);
    console.log('Bootstrap loaded:', typeof $.fn.modal !== 'undefined');
    console.log('DataTables loaded:', typeof $.fn.DataTable !== 'undefined');
    
    // Initialize components
    initTooltips($);
    initSelect2($);
    initDataTable($);
    setupEventListeners($);
    showFlashMessages();
    
    console.log('Divisi Index v2.2 - Initialization complete');
}

// ============================================
// WAIT FOR JQUERY PATTERN
// ============================================
(function waitForJQuery() {
    if (typeof jQuery !== 'undefined') {
        // jQuery is ready
        jQuery(document).ready(function() {
            initPage();
        });
    } else {
        // Wait and check again
        console.log('Waiting for jQuery...');
        setTimeout(waitForJQuery, 100);
    }
})();