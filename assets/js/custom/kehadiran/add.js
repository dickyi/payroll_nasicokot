/**
 * Kehadiran Add Page Scripts
 * Path: assets/js/custom/kehadiran/add.js
 * Version: 2.1 - Wait for jQuery
 * 
 * CHANGELOG v2.1:
 * - Fixed: Wait for jQuery before initialization
 * - All functions in global scope
 */

// ============================================
// GLOBAL CONFIGURATION
// ============================================
var KehadiranAddConfig = {
    baseUrl: '',
    csrfName: '',
    csrfHash: '',
    defaultDate: '',
    endpoints: {
        getLapakKaryawan: 'kehadiran/ajax_get_lapak_karyawan',
        checkDuplicate: 'kehadiran/ajax_check_duplicate'
    }
};

// ============================================
// STATE
// ============================================
var KehadiranAddState = {
    selectedKaryawan: null,
    karyawanLapakData: {
        lapak_aktif: null,
        all_penugasan: []
    },
    isDuplicateChecking: false,
    hasDuplicate: false
};

// ============================================
// UTILITY FUNCTIONS (Global)
// ============================================
function formatNumberKehadiran(num) {
    return new Intl.NumberFormat('id-ID').format(num || 0);
}

function parseNumberKehadiran(str) {
    if (!str) return 0;
    return parseInt(str.toString().replace(/[^0-9]/g, ''), 10) || 0;
}

function escapeHtmlKehadiran(text) {
    if (!text) return '';
    var div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function getJenisPenugasanBadge(jenis) {
    var badges = {
        'tetap': '<span class="badge badge-success">Tetap</span>',
        'rotasi': '<span class="badge badge-warning">Rotasi</span>',
        'backup': '<span class="badge badge-secondary">Backup</span>',
        'magang': '<span class="badge badge-info">Magang</span>'
    };
    return badges[jenis] || '<span class="badge badge-light">' + escapeHtmlKehadiran(jenis || '-') + '</span>';
}

function showToastKehadiran(type, message) {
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

function showLoadingKehadiran(element, show) {
    if (typeof jQuery === 'undefined') return;
    var $ = jQuery;
    var $el = $(element);
    if (show) {
        $el.addClass('btn-loading').prop('disabled', true);
        if ($el.is('button')) {
            $el.data('original-html', $el.html());
            $el.html('<i class="fas fa-spinner fa-spin"></i> Loading...');
        }
    } else {
        $el.removeClass('btn-loading').prop('disabled', false);
        if ($el.is('button') && $el.data('original-html')) {
            $el.html($el.data('original-html'));
        }
    }
}

// ============================================
// AJAX FUNCTIONS (Global)
// ============================================
function ajaxPostKehadiran(endpoint, data, successCallback, errorCallback) {
    if (typeof jQuery === 'undefined') return;
    var $ = jQuery;
    
    data[KehadiranAddConfig.csrfName] = KehadiranAddConfig.csrfHash;
    
    $.ajax({
        url: KehadiranAddConfig.baseUrl + endpoint,
        type: 'POST',
        data: data,
        dataType: 'json',
        success: function(response) {
            if (response && response.csrf_hash) {
                KehadiranAddConfig.csrfHash = response.csrf_hash;
            }
            if (typeof successCallback === 'function') {
                successCallback(response);
            }
        },
        error: function(xhr, status, error) {
            console.error('AJAX Error:', status, error);
            if (typeof errorCallback === 'function') {
                errorCallback(xhr, status, error);
            }
        }
    });
}

function loadKaryawanLapak(karyawanId, callback) {
    if (typeof jQuery === 'undefined') return;
    var $ = jQuery;
    
    $('#loadingLapak').show();
    $('#tableLapakKaryawan tbody').empty();
    $('#noLapakMessage').hide();
    
    ajaxPostKehadiran(
        KehadiranAddConfig.endpoints.getLapakKaryawan,
        { karyawan_id: karyawanId },
        function(response) {
            $('#loadingLapak').hide();
            
            if (response && response.status === 'success') {
                KehadiranAddState.karyawanLapakData = {
                    lapak_aktif: response.lapak_aktif || null,
                    all_penugasan: response.all_penugasan || []
                };
                
                if (typeof callback === 'function') {
                    callback(KehadiranAddState.karyawanLapakData);
                }
            } else {
                KehadiranAddState.karyawanLapakData = { lapak_aktif: null, all_penugasan: [] };
                $('#noLapakMessage').show();
            }
        },
        function() {
            $('#loadingLapak').hide();
            $('#noLapakMessage').show();
            KehadiranAddState.karyawanLapakData = { lapak_aktif: null, all_penugasan: [] };
        }
    );
}

function checkDuplicateKehadiran(karyawanId, tanggal, callback) {
    if (KehadiranAddState.isDuplicateChecking) return;
    
    KehadiranAddState.isDuplicateChecking = true;
    
    ajaxPostKehadiran(
        KehadiranAddConfig.endpoints.checkDuplicate,
        { karyawan_id: karyawanId, tanggal: tanggal },
        function(response) {
            KehadiranAddState.isDuplicateChecking = false;
            KehadiranAddState.hasDuplicate = response && response.exists;
            
            if (typeof callback === 'function') {
                callback(KehadiranAddState.hasDuplicate);
            }
        },
        function() {
            KehadiranAddState.isDuplicateChecking = false;
            KehadiranAddState.hasDuplicate = false;
        }
    );
}

// ============================================
// UI FUNCTIONS (Global)
// ============================================
function updateKaryawanInfo(data) {
    if (typeof jQuery === 'undefined') return;
    var $ = jQuery;
    
    if (!data) {
        $('#infoKaryawan').hide();
        return;
    }
    
    $('#infoNik').text(data.nik || '-');
    $('#infoDivisi').text(data.divisi || '-');
    $('#infoStatusKaryawan').text(data.statusKaryawan ? data.statusKaryawan.charAt(0).toUpperCase() + data.statusKaryawan.slice(1) : '-');
    $('#infoKaryawan').show();
}

function updateLapakInfo(lapakData) {
    if (typeof jQuery === 'undefined') return;
    var $ = jQuery;
    
    if (lapakData && lapakData.lapak_aktif) {
        var la = lapakData.lapak_aktif;
        $('#infoLapakDefault').text((la.kode_lapak || '') + ' - ' + (la.nama_lapak || ''));
        $('#infoJenisPenugasan').html(getJenisPenugasanBadge(la.jenis_penugasan));
        $('#infoLapakRow').show();
    } else {
        $('#infoLapakRow').hide();
    }
}

function updateLapakTable(penugasanList) {
    if (typeof jQuery === 'undefined') return;
    var $ = jQuery;
    
    var tbody = $('#tableLapakKaryawan tbody');
    tbody.empty();
    
    if (!penugasanList || penugasanList.length === 0) {
        $('#noLapakMessage').show();
        $('#cardLapakKaryawan').show();
        return;
    }
    
    $('#noLapakMessage').hide();
    
    penugasanList.forEach(function(item) {
        var isPrimary = item.is_primary == 1;
        var row = $('<tr>')
            .addClass(isPrimary ? 'table-success' : '')
            .attr('data-lapak-id', item.lapak_id)
            .append(
                $('<td>').html(
                    '<strong>' + escapeHtmlKehadiran(item.kode_lapak || '') + '</strong>' +
                    (isPrimary ? ' <i class="fas fa-star text-warning" title="Primary"></i>' : '') +
                    '<br><small class="text-muted">' + escapeHtmlKehadiran(item.nama_lapak || '') + '</small>'
                )
            )
            .append(
                $('<td>').addClass('text-center').html(getJenisPenugasanBadge(item.jenis_penugasan))
            )
            .append(
                $('<td>').addClass('text-center').html(
                    '<button type="button" class="btn btn-xs btn-primary btn-pilih-lapak" ' +
                    'data-lapak-id="' + item.lapak_id + '" title="Pilih">' +
                    '<i class="fas fa-check"></i></button>'
                )
            );
        tbody.append(row);
    });
    
    $('#cardLapakKaryawan').show();
}

function showSectionKerja(show) {
    if (typeof jQuery === 'undefined') return;
    var $ = jQuery;
    
    if (show) {
        $('#sectionKerja').slideDown(300);
    } else {
        $('#sectionKerja').slideUp(300);
    }
}

function showDuplicateWarning(show) {
    if (typeof jQuery === 'undefined') return;
    var $ = jQuery;
    
    if (show) {
        $('#duplicateWarning').show();
        $('#btnSubmit').prop('disabled', true);
    } else {
        $('#duplicateWarning').hide();
        $('#btnSubmit').prop('disabled', false);
    }
}

function setDefaultLapak() {
    if (typeof jQuery === 'undefined') return;
    var $ = jQuery;
    
    var lapakAktif = KehadiranAddState.karyawanLapakData.lapak_aktif;
    if (lapakAktif && lapakAktif.lapak_id) {
        $('#lapak_id').val(lapakAktif.lapak_id);
        if ($.fn.select2) {
            $('#lapak_id').trigger('change.select2');
        }
    }
}

function highlightSelectedLapak(lapakId) {
    if (typeof jQuery === 'undefined') return;
    var $ = jQuery;
    
    $('#tableLapakKaryawan tbody tr').removeClass('selected');
    if (lapakId) {
        $('#tableLapakKaryawan tbody tr[data-lapak-id="' + lapakId + '"]').addClass('selected');
    }
}

// ============================================
// EVENT HANDLER FUNCTIONS (Global)
// ============================================
function onKaryawanChange() {
    if (typeof jQuery === 'undefined') return;
    var $ = jQuery;
    
    var $select = $('#karyawan_id');
    var karyawanId = $select.val();
    var $selected = $select.find(':selected');
    
    KehadiranAddState.selectedKaryawan = null;
    KehadiranAddState.karyawanLapakData = { lapak_aktif: null, all_penugasan: [] };
    
    $('#cardLapakKaryawan').hide();
    $('#tableLapakKaryawan tbody').empty();
    showDuplicateWarning(false);
    
    if (!karyawanId) {
        updateKaryawanInfo(null);
        return;
    }
    
    KehadiranAddState.selectedKaryawan = {
        id: karyawanId,
        nik: $selected.data('nik'),
        nama: $selected.data('nama'),
        divisiId: $selected.data('divisi-id'),
        divisi: $selected.data('divisi'),
        kodeDivisi: $selected.data('kode-divisi'),
        statusKaryawan: $selected.data('status-karyawan'),
        jarak: $selected.data('jarak')
    };
    
    updateKaryawanInfo(KehadiranAddState.selectedKaryawan);
    
    loadKaryawanLapak(karyawanId, function(lapakData) {
        updateLapakInfo(lapakData);
        updateLapakTable(lapakData.all_penugasan);
        
        var status = $('input[name="status"]:checked').val();
        if (status === 'kerja') {
            setDefaultLapak();
        }
    });
    
    var tanggal = $('#tanggal').val();
    if (tanggal) {
        checkDuplicateEntry();
    }
}

function onTanggalChange() {
    checkDuplicateEntry();
}

function onStatusChange() {
    if (typeof jQuery === 'undefined') return;
    var $ = jQuery;
    
    var status = $('input[name="status"]:checked').val();
    
    if (status === 'kerja') {
        showSectionKerja(true);
        setDefaultLapak();
    } else {
        showSectionKerja(false);
        $('#omset_harian').val('');
        $('#target_penjualan').val('');
        $('#lapak_id').val('');
        if ($.fn.select2) {
            $('#lapak_id').trigger('change.select2');
        }
    }
}

function onOmsetInput() {
    var input = document.getElementById('omset_harian');
    if (!input) return;
    var value = input.value.replace(/[^0-9]/g, '');
    input.value = value ? formatNumberKehadiran(parseInt(value, 10)) : '';
}

function onKeteranganInput() {
    if (typeof jQuery === 'undefined') return;
    var $ = jQuery;
    var length = $('#keterangan').val().length;
    $('#keteranganCount').text(length);
}

function onLapakChange() {
    if (typeof jQuery === 'undefined') return;
    var $ = jQuery;
    var lapakId = $('#lapak_id').val();
    highlightSelectedLapak(lapakId);
}

function checkDuplicateEntry() {
    if (typeof jQuery === 'undefined') return;
    var $ = jQuery;
    
    var karyawanId = $('#karyawan_id').val();
    var tanggal = $('#tanggal').val();
    
    if (!karyawanId || !tanggal) {
        showDuplicateWarning(false);
        return;
    }
    
    checkDuplicateKehadiran(karyawanId, tanggal, function(isDuplicate) {
        showDuplicateWarning(isDuplicate);
    });
}

function onFormSubmitKehadiran(e) {
    if (typeof jQuery === 'undefined') return true;
    var $ = jQuery;
    
    var karyawan = $('#karyawan_id').val();
    var tanggal = $('#tanggal').val();
    var status = $('input[name="status"]:checked').val();
    
    if (!karyawan) {
        e.preventDefault();
        showToastKehadiran('error', 'Pilih karyawan terlebih dahulu!');
        $('#karyawan_id').focus();
        return false;
    }
    
    if (!tanggal) {
        e.preventDefault();
        showToastKehadiran('error', 'Tanggal harus diisi!');
        $('#tanggal').focus();
        return false;
    }
    
    if (!status) {
        e.preventDefault();
        showToastKehadiran('error', 'Pilih status kehadiran!');
        return false;
    }
    
    if (KehadiranAddState.hasDuplicate) {
        e.preventDefault();
        showToastKehadiran('error', 'Data kehadiran untuk tanggal ini sudah ada!');
        return false;
    }
    
    var omsetRaw = $('#omset_harian').val();
    if (omsetRaw) {
        $('#omset_harian').val(parseNumberKehadiran(omsetRaw));
    }
    
    showLoadingKehadiran('#btnSubmit', true);
    
    return true;
}

function onFormResetKehadiran() {
    if (typeof jQuery === 'undefined') return;
    var $ = jQuery;
    
    KehadiranAddState.selectedKaryawan = null;
    KehadiranAddState.karyawanLapakData = { lapak_aktif: null, all_penugasan: [] };
    KehadiranAddState.hasDuplicate = false;
    
    $('#infoKaryawan').hide();
    $('#cardLapakKaryawan').hide();
    showSectionKerja(false);
    showDuplicateWarning(false);
    $('#keteranganCount').text('0');
    
    if ($.fn.select2) {
        $('#karyawan_id').val('').trigger('change.select2');
        $('#lapak_id').val('').trigger('change.select2');
    }
    
    $('input[name="status"]').prop('checked', false);
    $('#tanggal').val(KehadiranAddConfig.defaultDate);
}

// ============================================
// PUBLIC API
// ============================================
var KehadiranAdd = {
    pilihLapak: function(lapakId) {
        if (typeof jQuery === 'undefined') return;
        var $ = jQuery;
        
        $('#lapak_id').val(lapakId);
        if ($.fn.select2) {
            $('#lapak_id').trigger('change.select2');
        }
        highlightSelectedLapak(lapakId);
        showToastKehadiran('success', 'Lapak berhasil dipilih!');
    },
    
    init: function(config) {
        console.log('=== KehadiranAdd.init() called ===');
        KehadiranAddConfig.baseUrl = config.baseUrl || '';
        KehadiranAddConfig.csrfName = config.csrfName || '';
        KehadiranAddConfig.csrfHash = config.csrfHash || '';
        KehadiranAddConfig.defaultDate = config.defaultDate || '';
        console.log('Config:', KehadiranAddConfig);
    }
};

// For backward compatibility
window.Kehadiran = KehadiranAdd;

// ============================================
// MAIN INITIALIZATION
// ============================================
function initKehadiranAddPage() {
    console.log('=== initKehadiranAddPage() called ===');
    
    var $ = jQuery;
    
    // Initialize Select2
    if ($.fn.select2) {
        $('#karyawan_id').select2({
            theme: 'bootstrap4',
            placeholder: '-- Pilih Karyawan --',
            allowClear: true,
            width: '100%'
        });
        
        $('#lapak_id').select2({
            theme: 'bootstrap4',
            placeholder: '-- Gunakan Lapak Default --',
            allowClear: true,
            width: '100%'
        });
        console.log('✓ Select2 initialized');
    }
    
    // Bind events
    $('#karyawan_id').on('change', onKaryawanChange);
    $('#tanggal').on('change', onTanggalChange);
    $('input[name="status"]').on('change', onStatusChange);
    $('#omset_harian').on('input', onOmsetInput);
    $('#keterangan').on('input', onKeteranganInput);
    $('#lapak_id').on('change', onLapakChange);
    
    // Delegated event for pilih lapak buttons
    $(document).on('click', '.btn-pilih-lapak', function(e) {
        e.preventDefault();
        var lapakId = $(this).data('lapak-id');
        KehadiranAdd.pilihLapak(lapakId);
    });
    
    $('#formKehadiran').on('submit', onFormSubmitKehadiran);
    $('#btnReset').on('click', onFormResetKehadiran);
    
    // Auto-dismiss alerts
    setTimeout(function() {
        $('.alert-success, .alert-danger').fadeOut('slow');
    }, 5000);
    
    console.log('=== Kehadiran Add v2.1 Ready ===');
}

// ============================================
// WAIT FOR JQUERY THEN INIT
// ============================================
function waitForJQueryKehadiranAdd() {
    if (typeof jQuery !== 'undefined') {
        jQuery(document).ready(function() {
            initKehadiranAddPage();
        });
    } else {
        console.log('Waiting for jQuery...');
        setTimeout(waitForJQueryKehadiranAdd, 100);
    }
}

// Start waiting for jQuery
waitForJQueryKehadiranAdd();