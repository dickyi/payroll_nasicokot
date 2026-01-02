/**
 * ============================================
 * FILE: assets/js/custom/bonus_bulanan/proses.js
 * JavaScript untuk halaman Proses Bonus Bulanan
 * VERSION: 2.0
 * ============================================
 * 
 * FEATURES:
 * - Preview bonus calculation
 * - Process bonus execution
 * - Filter by lapak, jenis_penugasan, is_primary
 * - Karyawan selection
 * - Quick process per lapak
 * - Reset period
 * - CSRF token handling
 * - Wait for jQuery pattern
 * ============================================
 */

// ============================================
// GLOBAL CONFIG (set from PHP)
// ============================================
var PROSES_CONFIG = {
    baseUrl: '',
    csrfName: '',
    csrfHash: ''
};

var previewData = null;

// ============================================
// SET CONFIG FROM PHP
// ============================================
function setProsesConfig(config) {
    PROSES_CONFIG = Object.assign(PROSES_CONFIG, config);
}

// ============================================
// FORMAT RUPIAH
// ============================================
function formatRupiah(num) {
    if (num === null || num === undefined) num = 0;
    return 'Rp ' + new Intl.NumberFormat('id-ID').format(num);
}

// ============================================
// UPDATE CSRF TOKEN
// ============================================
function updateCsrfToken(newToken) {
    if (newToken) {
        PROSES_CONFIG.csrfHash = newToken;
        var el = document.getElementById('csrf_token');
        if (el) el.value = newToken;
    }
}

// ============================================
// GET CSRF DATA FOR AJAX
// ============================================
function getCsrfData() {
    var data = {};
    data[PROSES_CONFIG.csrfName] = PROSES_CONFIG.csrfHash;
    return data;
}

// ============================================
// APPLY ALL FILTERS
// ============================================
function applyAllFilters($) {
    var lapakFilter = $('#lapak_id').val();
    var jenisPenugasanFilter = $('#jenis_penugasan').val();
    var isPrimaryFilter = $('#is_primary').val();
    var keyword = $('#searchKaryawan').val().toLowerCase();
    
    $('.karyawan-item').each(function() {
        var nama = $(this).data('nama') || '';
        var nik = $(this).data('nik') || '';
        var itemLapak = $(this).data('lapak');
        var itemJenisPenugasan = $(this).data('jenis-penugasan');
        var itemIsPrimary = $(this).data('is-primary');
        
        var matchKeyword = !keyword || nama.indexOf(keyword) > -1 || nik.toString().indexOf(keyword) > -1;
        var matchLapak = !lapakFilter || itemLapak == lapakFilter || !itemLapak;
        var matchJenisPenugasan = !jenisPenugasanFilter || itemJenisPenugasan == jenisPenugasanFilter;
        var matchIsPrimary = isPrimaryFilter === '' || itemIsPrimary == isPrimaryFilter;
        
        if (matchKeyword && matchLapak && matchJenisPenugasan && matchIsPrimary) {
            $(this).show();
        } else {
            $(this).hide();
            $(this).find('.karyawan-check').prop('checked', false);
        }
    });
}

// ============================================
// UPDATE SELECTED COUNT
// ============================================
function updateSelectedCount($) {
    var count = $('.karyawan-check:checked').length;
    $('#selectedCount').text(count);
}

// ============================================
// UPDATE CHECK ALL STATE
// ============================================
function updateCheckAllState($) {
    var total = $('.karyawan-item:visible .karyawan-check').length;
    var checked = $('.karyawan-item:visible .karyawan-check:checked').length;
    $('#checkAll').prop('checked', total > 0 && total === checked);
}

// ============================================
// BUILD PENUGASAN BREAKDOWN
// ============================================
function buildPenugasanBreakdown($, data) {
    var breakdown = {
        tetap: { count: 0, bonus: 0, label: 'Tetap', class: 'success' },
        magang: { count: 0, bonus: 0, label: 'Magang', class: 'info' },
        rotasi: { count: 0, bonus: 0, label: 'Rotasi', class: 'warning' },
        backup: { count: 0, bonus: 0, label: 'Backup', class: 'secondary' }
    };
    
    var primaryCount = 0;
    var pendampingCount = 0;
    
    $.each(data, function(index, item) {
        var jenis = item.jenis_penugasan || 'tetap';
        if (breakdown[jenis]) {
            breakdown[jenis].count++;
            breakdown[jenis].bonus += parseFloat(item.bonus_amount) || 0;
        }
        
        if (item.is_primary == 1) {
            primaryCount++;
        } else {
            pendampingCount++;
        }
    });
    
    var html = '';
    for (var key in breakdown) {
        if (breakdown[key].count > 0) {
            html += '<div class="col-md-3 col-6 mb-2">';
            html += '<div class="card border-' + breakdown[key].class + ' h-100">';
            html += '<div class="card-body py-2 px-3">';
            html += '<div class="d-flex justify-content-between align-items-center">';
            html += '<span class="badge bg-' + breakdown[key].class + '">' + breakdown[key].label + '</span>';
            html += '<strong>' + breakdown[key].count + '</strong>';
            html += '</div>';
            html += '<div class="text-end mt-1">';
            html += '<small class="text-success">' + formatRupiah(breakdown[key].bonus) + '</small>';
            html += '</div>';
            html += '</div>';
            html += '</div>';
            html += '</div>';
        }
    }
    
    html += '<div class="col-12 mt-2">';
    html += '<div class="d-flex justify-content-center gap-3">';
    html += '<span class="badge bg-primary"><i class="fas fa-star me-1"></i>PJ (Primary): ' + primaryCount + '</span>';
    html += '<span class="badge bg-secondary"><i class="fas fa-user me-1"></i>Pendamping: ' + pendampingCount + '</span>';
    html += '</div>';
    html += '</div>';
    
    $('#penugasanBreakdownContent').html(html);
    $('#penugasanBreakdown').show();
}

// ============================================
// BUILD PREVIEW TABLE ROW
// ============================================
function buildPreviewRow(no, item) {
    var statusBadge = item.status_existing === 'update' 
        ? '<span class="badge bg-info">Update</span>'
        : '<span class="badge bg-primary">Baru</span>';
    
    var targetBadge = item.target_tercapai 
        ? '<span class="badge bg-success">' + (item.nama_target || 'Tercapai') + '</span>'
        : '<span class="badge bg-danger">Tidak Tercapai</span>';
    
    // Penugasan badge
    var penugasanBadge = '-';
    if (item.jenis_penugasan) {
        var penugasanClass = 'bg-secondary';
        if (item.jenis_penugasan === 'tetap') penugasanClass = 'bg-success';
        else if (item.jenis_penugasan === 'magang') penugasanClass = 'bg-info';
        else if (item.jenis_penugasan === 'rotasi') penugasanClass = 'bg-warning text-dark';
        else if (item.jenis_penugasan === 'backup') penugasanClass = 'bg-secondary';
        
        penugasanBadge = '<span class="badge ' + penugasanClass + '">' + 
            item.jenis_penugasan.charAt(0).toUpperCase() + item.jenis_penugasan.slice(1) + '</span>';
        
        if (item.is_primary == 1) {
            penugasanBadge += ' <span class="badge bg-primary">PJ</span>';
        }
    }
    
    // Bensin display
    var bensinDisplay = '-';
    var uangBensin = parseFloat(item.uang_bensin) || 0;
    if (uangBensin > 0) {
        var sumberClass = item.sumber_bensin === 'lapak' ? 'fuel-badge lapak' : 'fuel-badge karyawan';
        var sumberLabel = item.sumber_bensin === 'lapak' ? 'Lapak' : 'Divisi';
        bensinDisplay = formatRupiah(uangBensin) + '<br><span class="' + sumberClass + '">' + sumberLabel + '</span>';
    }
    
    var html = '<tr>';
    html += '<td class="text-center">' + no + '</td>';
    html += '<td>';
    html += '<strong>' + (item.nik || '-') + '</strong>';
    if (item.is_primary == 1) html += ' <span class="primary-badge">PJ</span>';
    html += '<br><small class="text-muted">' + (item.nama_karyawan || '-') + '</small>';
    html += '</td>';
    html += '<td>';
    if (item.nama_lapak && item.nama_lapak !== '-') {
        html += '<span class="lapak-info-badge"><i class="fas fa-store me-1"></i>' + item.nama_lapak + '</span>';
    } else {
        html += '<span class="text-muted">-</span>';
    }
    html += '</td>';
    html += '<td class="text-center">' + penugasanBadge + '</td>';
    html += '<td class="text-center"><span class="badge bg-light text-dark">' + (item.total_hari_kerja || 0) + ' hari</span></td>';
    html += '<td class="text-end">' + formatRupiah(item.total_omset) + '</td>';
    html += '<td>' + targetBadge + '</td>';
    html += '<td class="text-end ' + (item.bonus_amount > 0 ? 'text-success fw-bold' : '') + '">' + formatRupiah(item.bonus_amount) + '</td>';
    html += '<td class="text-end">' + bensinDisplay + '</td>';
    html += '<td class="text-center">' + statusBadge + '</td>';
    html += '</tr>';
    
    return html;
}

// ============================================
// SETUP KARYAWAN MODE
// ============================================
function setupKaryawanMode($) {
    $('#karyawan_mode').on('change', function() {
        var mode = $(this).val();
        if (mode === 'select') {
            $('#selectKaryawanWrapper').slideDown(300);
        } else {
            $('#selectKaryawanWrapper').slideUp(300);
            $('.karyawan-check').prop('checked', false);
            $('#checkAll').prop('checked', false);
            updateSelectedCount($);
        }
    });
}

// ============================================
// SETUP FILTER HANDLERS
// ============================================
function setupFilterHandlers($) {
    // Lapak filter
    $('#lapak_id').on('change', function() {
        var lapakId = $(this).val();
        var lapakNama = $(this).find('option:selected').text();
        
        if (lapakId) {
            $('#lapakBadge').text(lapakNama).show();
        } else {
            $('#lapakBadge').hide();
        }
        
        applyAllFilters($);
        updateSelectedCount($);
        updateCheckAllState($);
    });
    
    // Jenis penugasan filter
    $('#jenis_penugasan').on('change', function() {
        var jenisPenugasan = $(this).val();
        
        if (jenisPenugasan) {
            var label = $(this).find('option:selected').text();
            $('#penugasanBadge').text(label).show();
        } else {
            $('#penugasanBadge').hide();
        }
        
        applyAllFilters($);
        updateSelectedCount($);
        updateCheckAllState($);
    });
    
    // Is primary filter
    $('#is_primary').on('change', function() {
        applyAllFilters($);
        updateSelectedCount($);
        updateCheckAllState($);
    });
    
    // Search karyawan
    $('#searchKaryawan').on('keyup', function() {
        applyAllFilters($);
        updateCheckAllState($);
    });
}

// ============================================
// SETUP CHECKBOX HANDLERS
// ============================================
function setupCheckboxHandlers($) {
    // Check all
    $('#checkAll').on('change', function() {
        var isChecked = $(this).is(':checked');
        $('.karyawan-item:visible .karyawan-check').prop('checked', isChecked);
        updateSelectedCount($);
    });
    
    // Individual checkbox
    $(document).on('change', '.karyawan-check', function() {
        updateSelectedCount($);
        updateCheckAllState($);
    });
}

// ============================================
// SETUP PREVIEW BUTTON
// ============================================
function setupPreviewButton($) {
    $('#btnPreview').on('click', function() {
        var bulan = $('#bulan').val();
        var tahun = $('#tahun').val();
        var mode = $('#karyawan_mode').val();
        var lapakId = $('#lapak_id').val();
        var jenisPenugasan = $('#jenis_penugasan').val();
        var isPrimary = $('#is_primary').val();
        var karyawanIds = 'all';
        
        if (mode === 'select') {
            karyawanIds = [];
            $('.karyawan-check:checked').each(function() {
                karyawanIds.push($(this).val());
            });
            
            if (karyawanIds.length === 0) {
                alert('Pilih minimal satu karyawan!');
                return;
            }
        }
        
        // Hide all states, show loading
        $('#emptyState, #previewTable, #hasilProses, #summaryCards, #omsetSummary, #penugasanBreakdown, #errorState').hide();
        $('#loadingState').show();
        
        // Update period badge
        var namaBulan = $('#bulan option:selected').text();
        $('#periodeBadge').text(namaBulan + ' ' + tahun);
        
        // Update filter badges
        if (lapakId) {
            var namaLapak = $('#lapak_id option:selected').text();
            $('#lapakBadge').text(namaLapak).show();
        } else {
            $('#lapakBadge').hide();
        }
        
        if (jenisPenugasan) {
            var labelPenugasan = $('#jenis_penugasan option:selected').text();
            $('#penugasanBadge').text(labelPenugasan).show();
        } else {
            $('#penugasanBadge').hide();
        }
        
        // Prepare post data
        var postData = getCsrfData();
        postData.bulan = bulan;
        postData.tahun = tahun;
        postData.karyawan_ids = karyawanIds;
        postData.lapak_id = lapakId;
        postData.jenis_penugasan = jenisPenugasan;
        postData.is_primary = isPrimary;
        
        $.ajax({
            url: PROSES_CONFIG.baseUrl + 'bonus_bulanan/preview_proses',
            type: 'POST',
            data: postData,
            dataType: 'json',
            success: function(response) {
                $('#loadingState').hide();
                
                if (response && response.csrf_hash) {
                    updateCsrfToken(response.csrf_hash);
                }
                
                if (response && response.success) {
                    previewData = response;
                    
                    // Update summary cards
                    $('#summaryTotal').text(response.summary.total_karyawan || 0);
                    $('#summaryDapat').text(response.summary.karyawan_dapat_bonus || 0);
                    $('#summaryTidak').text(response.summary.karyawan_tidak_dapat_bonus || 0);
                    $('#summaryBonus').text(formatRupiah(response.summary.total_bonus));
                    $('#summaryCards').show();
                    
                    // Update omset summary
                    $('#summaryOmset').text(formatRupiah(response.summary.total_omset));
                    $('#summaryBensin').text(formatRupiah(response.summary.total_uang_bensin || 0));
                    $('#omsetSummary').show();
                    
                    // Build penugasan breakdown
                    if (response.data && response.data.length > 0) {
                        buildPenugasanBreakdown($, response.data);
                    }
                    
                    // Build table
                    var html = '';
                    var no = 1;
                    var totalOmset = 0;
                    var totalBonus = 0;
                    var totalBensin = 0;
                    
                    if (response.data && response.data.length > 0) {
                        $.each(response.data, function(index, item) {
                            html += buildPreviewRow(no++, item);
                            totalOmset += parseFloat(item.total_omset) || 0;
                            totalBonus += parseFloat(item.bonus_amount) || 0;
                            totalBensin += parseFloat(item.uang_bensin) || 0;
                        });
                    } else {
                        html = '<tr><td colspan="10" class="text-center text-muted py-4">Tidak ada data karyawan</td></tr>';
                    }
                    
                    $('#previewBody').html(html);
                    
                    // Build footer
                    var footHtml = '<tr>';
                    footHtml += '<td colspan="5" class="text-end fw-bold">TOTAL:</td>';
                    footHtml += '<td class="text-end fw-bold">' + formatRupiah(totalOmset) + '</td>';
                    footHtml += '<td></td>';
                    footHtml += '<td class="text-end fw-bold text-success">' + formatRupiah(totalBonus) + '</td>';
                    footHtml += '<td class="text-end fw-bold text-warning">' + formatRupiah(totalBensin) + '</td>';
                    footHtml += '<td></td>';
                    footHtml += '</tr>';
                    $('#previewFoot').html(footHtml);
                    
                    $('#previewTable').show();
                    $('#btnProses').prop('disabled', false);
                    
                } else {
                    $('#errorMessage').text(response.message || 'Terjadi kesalahan');
                    $('#errorState').show();
                }
            },
            error: function(xhr, status, error) {
                $('#loadingState').hide();
                if (xhr.status === 403) {
                    $('#errorMessage').html('Session expired atau token tidak valid.<br><strong>Silakan refresh halaman ini.</strong>');
                } else {
                    $('#errorMessage').text('Error: ' + error);
                }
                $('#errorState').show();
            }
        });
    });
}

// ============================================
// SETUP PROSES BUTTON
// ============================================
function setupProsesButton($) {
    $('#btnProses').on('click', function() {
        if (!previewData) {
            alert('Silakan preview data terlebih dahulu');
            return;
        }
        
        var konfirmasi = confirm(
            'Apakah Anda yakin ingin memproses bonus untuk ' + previewData.summary.total_karyawan + ' karyawan?\n\n' +
            'Total Bonus: ' + formatRupiah(previewData.summary.total_bonus) + '\n' +
            'Total Uang Bensin: ' + formatRupiah(previewData.summary.total_uang_bensin || 0)
        );
        
        if (!konfirmasi) return;
        
        var bulan = $('#bulan').val();
        var tahun = $('#tahun').val();
        var mode = $('#karyawan_mode').val();
        var lapakId = $('#lapak_id').val();
        var jenisPenugasan = $('#jenis_penugasan').val();
        var overwrite = $('#overwrite').is(':checked') ? 1 : 0;
        var karyawanIds = 'all';
        
        if (mode === 'select') {
            karyawanIds = [];
            $('.karyawan-check:checked').each(function() {
                karyawanIds.push($(this).val());
            });
        }
        
        $('#previewTable, #summaryCards, #omsetSummary, #penugasanBreakdown').hide();
        $('#loadingState').show();
        
        var postData = getCsrfData();
        postData.bulan = bulan;
        postData.tahun = tahun;
        postData.karyawan_ids = karyawanIds;
        postData.lapak_id = lapakId;
        postData.jenis_penugasan = jenisPenugasan;
        postData.overwrite = overwrite;
        
        $.ajax({
            url: PROSES_CONFIG.baseUrl + 'bonus_bulanan/eksekusi_proses',
            type: 'POST',
            data: postData,
            dataType: 'json',
            success: function(response) {
                $('#loadingState').hide();
                
                if (response && response.csrf_hash) {
                    updateCsrfToken(response.csrf_hash);
                }
                
                if (response && response.success) {
                    $('#hasilSuccess').text(response.summary.success || 0);
                    $('#hasilUpdated').text(response.summary.updated || 0);
                    $('#hasilSkipped').text(response.summary.skipped || 0);
                    $('#hasilFailed').text(response.summary.failed || 0);
                    $('#hasilPesan').text('Total ' + (response.summary.total || 0) + ' karyawan telah diproses.');
                    $('#hasilProses').show();
                    
                    previewData = null;
                    $('#btnProses').prop('disabled', true);
                } else {
                    alert(response.message || 'Terjadi kesalahan');
                    $('#previewTable, #summaryCards, #omsetSummary, #penugasanBreakdown').show();
                }
            },
            error: function(xhr, status, error) {
                $('#loadingState').hide();
                $('#previewTable, #summaryCards, #omsetSummary, #penugasanBreakdown').show();
                
                if (xhr.status === 403) {
                    alert('Session expired. Silakan refresh halaman.');
                } else {
                    alert('Terjadi kesalahan: ' + error);
                }
            }
        });
    });
}

// ============================================
// SETUP PROSES PER LAPAK
// ============================================
function setupProsesLapak($) {
    // Open modal
    $('.btn-proses-lapak').on('click', function() {
        var lapakId = $(this).data('lapak-id');
        var lapakNama = $(this).data('lapak-nama');
        var uangBensin = $(this).data('uang-bensin') || 0;
        var bulan = $('#bulan option:selected').text();
        var tahun = $('#tahun').val();
        
        $('#modalLapakId').val(lapakId);
        $('#modalLapakNama').text(lapakNama);
        $('#modalPeriode').text(bulan + ' ' + tahun);
        $('#modalUangBensin').text(formatRupiah(uangBensin));
        
        $('#modalProsesLapak').modal('show');
    });
    
    // Confirm proses
    $('#btnConfirmProsesLapak').on('click', function() {
        var lapakId = $('#modalLapakId').val();
        var bulan = $('#bulan').val();
        var tahun = $('#tahun').val();
        
        $('#modalProsesLapak').modal('hide');
        
        $('#emptyState, #previewTable, #hasilProses, #summaryCards, #omsetSummary, #penugasanBreakdown, #errorState').hide();
        $('#loadingState').show();
        
        var postData = getCsrfData();
        postData.lapak_id = lapakId;
        postData.bulan = bulan;
        postData.tahun = tahun;
        
        $.ajax({
            url: PROSES_CONFIG.baseUrl + 'bonus_bulanan/proses_by_lapak',
            type: 'POST',
            data: postData,
            dataType: 'json',
            success: function(response) {
                $('#loadingState').hide();
                
                if (response && response.csrf_hash) {
                    updateCsrfToken(response.csrf_hash);
                }
                
                if (response && response.success) {
                    var data = response.data || {};
                    $('#hasilSuccess').text(data.success || 0);
                    $('#hasilUpdated').text(data.updated || 0);
                    $('#hasilSkipped').text(data.skipped || 0);
                    $('#hasilFailed').text(data.failed || 0);
                    $('#hasilPesan').text('Proses bonus per lapak berhasil.');
                    $('#hasilProses').show();
                } else {
                    $('#errorMessage').text(response.message || 'Gagal memproses');
                    $('#errorState').show();
                }
            },
            error: function(xhr, status, error) {
                $('#loadingState').hide();
                $('#errorMessage').text('Error: ' + error);
                $('#errorState').show();
            }
        });
    });
}

// ============================================
// SETUP RESET BUTTON
// ============================================
function setupResetButton($) {
    $('#btnReset').on('click', function() {
        var bulan = $('#bulan').val();
        var tahun = $('#tahun').val();
        var lapakId = $('#lapak_id').val();
        var namaBulan = $('#bulan option:selected').text();
        
        var pesan = 'PERINGATAN!\n\nAnda akan menghapus SEMUA data bonus yang belum dibayar pada periode:\n' +
            namaBulan + ' ' + tahun;
        
        if (lapakId) {
            var namaLapak = $('#lapak_id option:selected').text();
            pesan += '\nLapak: ' + namaLapak;
        }
        
        pesan += '\n\nLanjutkan?';
        
        if (!confirm(pesan)) return;
        
        var postData = getCsrfData();
        postData.bulan = bulan;
        postData.tahun = tahun;
        postData.lapak_id = lapakId;
        
        $.ajax({
            url: PROSES_CONFIG.baseUrl + 'bonus_bulanan/reset_periode',
            type: 'POST',
            data: postData,
            dataType: 'json',
            success: function(response) {
                alert(response.message);
                if (response.success) {
                    location.reload();
                }
            },
            error: function(xhr, status, error) {
                if (xhr.status === 403) {
                    alert('Session expired. Silakan refresh halaman.');
                    location.reload();
                } else {
                    alert('Terjadi kesalahan: ' + error);
                }
            }
        });
    });
    
    // Reset2 button (after proses complete)
    $('#btnReset2').on('click', function() {
        $('#hasilProses').hide();
        $('#emptyState').show();
        previewData = null;
        $('#btnProses').prop('disabled', true);
    });
}

// ============================================
// INITIALIZE PAGE
// ============================================
function initPage() {
    console.log('=== PROSES BONUS v2.0 INITIALIZED ===');
    
    var $ = jQuery;
    
    // Setup all handlers
    setupKaryawanMode($);
    setupFilterHandlers($);
    setupCheckboxHandlers($);
    setupPreviewButton($);
    setupProsesButton($);
    setupProsesLapak($);
    setupResetButton($);
    
    console.log('All event handlers registered');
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