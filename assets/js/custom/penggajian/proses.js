/**
 * Proses Gaji JavaScript v3.6
 * Handles preview calculation, form processing, and AJAX operations
 * With Lapak Integration, Bonus Tidak Libur (MAX 50K), & Fuel Rounding Feature
 * Updated: 22 Desember 2025
 */

var ProsesGaji = (function() {
    'use strict';
    
    // Private variables
    var baseUrl = '';
    var csrfName = '';
    var csrfHash = '';
    var previewData = null;
    var metodePembulatanLabels = {};
    
    // Initialize
    function init(config) {
        baseUrl = config.baseUrl;
        csrfName = config.csrfName;
        csrfHash = config.csrfHash;
        metodePembulatanLabels = config.metodePembulatanLabels || {
            'none': 'Tidak Dibulatkan',
            'round_5000': 'Ke Rp 5.000 Terdekat',
            'round_10000': 'Ke Rp 10.000 Terdekat',
            'ceil_5000': 'Keatas Rp 5.000',
            'ceil_10000': 'Keatas Rp 10.000',
            'manual': 'Manual'
        };
        
        console.log('=== PROSES GAJI v3.6 INITIALIZED ===');
        console.log('Features: Lapak Integration, Bonus Tidak Libur (MAX 50K), Fuel Rounding');
        
        bindEvents();
    }
    
    // Bind all event handlers
    function bindEvents() {
        // Karyawan mode change
        jQuery('#karyawan_mode').on('change', handleKaryawanModeChange);
        
        // Filter divisi change
        jQuery('#divisi_id').on('change', handleFilterChange);
        
        // Filter lapak change
        jQuery('#lapak_id').on('change', handleLapakFilterChange);
        
        // Clear lapak filter
        jQuery('#btnClearLapakFilter').on('click', clearLapakFilter);
        
        // Check all
        jQuery('#checkAll').on('change', handleCheckAll);
        
        // Individual checkbox
        jQuery(document).on('change', '.karyawan-check', handleCheckboxChange);
        
        // Preview button
        jQuery('#btnPreview').on('click', handlePreview);
        
        // Proses button
        jQuery('#btnProses').on('click', handleProses);
        
        // Reset buttons
        jQuery('#btnReset').on('click', handleReset);
        jQuery('#btnReset2').on('click', handleReset2);
        
        console.log('All event handlers registered successfully');
    }
    
    // ================================
    // UTILITY FUNCTIONS
    // ================================
    
    function formatRupiah(num) {
        if (num === null || num === undefined) num = 0;
        return 'Rp ' + new Intl.NumberFormat('id-ID').format(num);
    }
    
    function formatNumber(num) {
        if (num === null || num === undefined) num = 0;
        return new Intl.NumberFormat('id-ID').format(num);
    }
    
    function formatSelisih(num) {
        if (num === null || num === undefined) num = 0;
        var prefix = num >= 0 ? '+' : '';
        return prefix + 'Rp ' + new Intl.NumberFormat('id-ID').format(num);
    }
    
    function updateCsrfToken(newToken) {
        if (newToken) {
            csrfHash = newToken;
            jQuery('#csrf_token').val(newToken);
            console.log('CSRF token updated');
        }
    }
    
    function updateSelectedCount() {
        var count = jQuery('.karyawan-check:checked').length;
        jQuery('#selectedCount').text(count);
    }
    
    function updateVisibleCount() {
        var visibleCount = jQuery('.karyawan-item:visible').length;
        var totalCount = jQuery('.karyawan-item').length;
        
        if (visibleCount < totalCount) {
            jQuery('#filteredInfo').show();
            jQuery('#visibleCount').text(visibleCount);
        } else {
            jQuery('#filteredInfo').hide();
        }
    }
    
    function updateCheckAllState() {
        var total = jQuery('.karyawan-item:visible .karyawan-check').length;
        var checked = jQuery('.karyawan-item:visible .karyawan-check:checked').length;
        jQuery('#checkAll').prop('checked', total > 0 && total === checked);
    }
    
    function escapeHtml(text) {
        if (!text) return '';
        var map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
        return String(text).replace(/[&<>"']/g, function(m) { return map[m]; });
    }
    
    function getMetodeLabel(metode) {
        return metodePembulatanLabels[metode] || metode || '-';
    }
    
    function getMetodeShortLabel(metode) {
        var shortLabels = {
            'none': 'Tanpa',
            'round_5000': '5rb',
            'round_10000': '10rb',
            'ceil_5000': '↑5rb',
            'ceil_10000': '↑10rb',
            'manual': 'Manual'
        };
        return shortLabels[metode] || metode || '-';
    }
    
    // ================================
    // EVENT HANDLERS
    // ================================
    
    function handleKaryawanModeChange() {
        var mode = jQuery(this).val();
        console.log('Karyawan mode changed to:', mode);
        
        if (mode === 'select') {
            jQuery('#selectKaryawanWrapper').slideDown(300);
        } else {
            jQuery('#selectKaryawanWrapper').slideUp(300);
            jQuery('.karyawan-check').prop('checked', false);
            jQuery('#checkAll').prop('checked', false);
            updateSelectedCount();
        }
    }
    
    function handleFilterChange() {
        console.log('Filter changed');
        filterKaryawanList();
    }
    
    function handleLapakFilterChange() {
        var lapakId = jQuery(this).val();
        var $selected = jQuery('#lapak_id option:selected');
        var lapakName = $selected.text();
        var lapakKode = $selected.data('kode') || '';
        var lapakMetode = $selected.data('metode') || 'ceil_5000';
        
        console.log('Filter lapak changed to:', lapakId, 'Metode:', lapakMetode);
        
        if (lapakId) {
            jQuery('#lapakFilterName').text(lapakName.split('(')[0].trim());
            jQuery('#lapakFilterKode').text(lapakKode);
            jQuery('#lapakFilterMetode').text(getMetodeShortLabel(lapakMetode));
            jQuery('#lapakFilterInfo').slideDown(200);
        } else {
            jQuery('#lapakFilterInfo').slideUp(200);
        }
        
        filterKaryawanList();
    }
    
    function clearLapakFilter() {
        jQuery('#lapak_id').val('');
        jQuery('#lapakFilterInfo').slideUp(200);
        filterKaryawanList();
    }
    
    function filterKaryawanList() {
        var divisiId = jQuery('#divisi_id').val();
        var lapakId = jQuery('#lapak_id').val();
        
        jQuery('.karyawan-item').each(function() {
            var $item = jQuery(this);
            var itemDivisi = $item.data('divisi');
            var itemLapak = $item.data('lapak');
            
            var showByDivisi = !divisiId || itemDivisi == divisiId;
            var showByLapak = !lapakId || itemLapak == lapakId;
            
            if (showByDivisi && showByLapak) {
                $item.show();
            } else {
                $item.hide();
                $item.find('.karyawan-check').prop('checked', false);
            }
        });
        
        updateSelectedCount();
        updateVisibleCount();
        updateCheckAllState();
    }
    
    function handleCheckAll() {
        var isChecked = jQuery(this).is(':checked');
        jQuery('.karyawan-item:visible .karyawan-check').prop('checked', isChecked);
        updateSelectedCount();
    }
    
    function handleCheckboxChange() {
        updateSelectedCount();
        updateCheckAllState();
    }
    
    // ================================
    // PREVIEW HANDLER
    // ================================
    
    function handlePreview() {
        console.log('Preview button clicked');
        
        var bulan = jQuery('#bulan').val();
        var tahun = jQuery('#tahun').val();
        var mode = jQuery('#karyawan_mode').val();
        var divisiId = jQuery('#divisi_id').val();
        var lapakId = jQuery('#lapak_id').val();
        var karyawanIds = 'all';
        
        if (mode === 'select') {
            karyawanIds = [];
            jQuery('.karyawan-check:checked').each(function() {
                karyawanIds.push(jQuery(this).val());
            });
            
            if (karyawanIds.length === 0) {
                alert('Pilih minimal satu karyawan!');
                return;
            }
        }
        
        console.log('Preview params:', { 
            bulan: bulan, 
            tahun: tahun, 
            mode: mode, 
            divisiId: divisiId, 
            lapakId: lapakId,
            karyawanIds: karyawanIds 
        });
        
        // Hide all states, show loading
        jQuery('#emptyState, #previewTable, #hasilProses, #summaryCards, #summaryBonusCards, #summaryFuelCards, #errorState').hide();
        jQuery('#loadingState').show();
        
        // Update badge
        var namaBulan = jQuery('#bulan option:selected').text();
        var badgeText = namaBulan + ' ' + tahun;
        if (lapakId) {
            var namaLapak = jQuery('#lapak_id option:selected').text().split('(')[0].trim();
            badgeText += ' - ' + namaLapak;
        }
        jQuery('#periodeBadge').text(badgeText);
        
        // Prepare data
        var postData = {
            bulan: bulan,
            tahun: tahun,
            karyawan_ids: karyawanIds,
            divisi_id: divisiId,
            lapak_id: lapakId
        };
        postData[csrfName] = csrfHash;
        
        console.log('Sending AJAX with CSRF:', csrfName, '=', csrfHash);
        
        // AJAX Request
        jQuery.ajax({
            url: baseUrl + 'penggajian/preview_proses',
            type: 'POST',
            data: postData,
            dataType: 'json',
            timeout: 60000,
            success: function(response, textStatus, xhr) {
                console.log('Preview response:', response);
                jQuery('#loadingState').hide();
                
                var newCsrf = xhr.getResponseHeader('X-CSRF-TOKEN');
                if (newCsrf) {
                    updateCsrfToken(newCsrf);
                }
                
                if (response && response.success) {
                    previewData = response;
                    
                    if (response.csrf_hash) {
                        updateCsrfToken(response.csrf_hash);
                    }
                    
                    // Update main summary
                    jQuery('#summaryTotal').text(response.summary.total_karyawan);
                    jQuery('#summaryPendapatan').text(formatRupiah(response.summary.total_pendapatan));
                    jQuery('#summaryPotongan').text(formatRupiah(response.summary.total_potongan));
                    jQuery('#summaryBersih').text(formatRupiah(response.summary.total_gaji_bersih));
                    jQuery('#summaryCards').show();
                    
                    // Update bonus summary
                    if (response.summary.total_bonus_tidak_libur !== undefined) {
                        jQuery('#summaryBonusTidakLibur').text(formatRupiah(response.summary.total_bonus_tidak_libur));
                        jQuery('#summaryBersihAlat').text(formatRupiah(response.summary.total_uang_bersih_alat || 0));
                        jQuery('#summaryBonusCards').show();
                    }
                    
                    // Update fuel rounding summary (v3.6 feature)
                    if (response.summary.total_bensin_asli !== undefined || response.summary.total_bensin_slip !== undefined) {
                        var bensinAsli = parseFloat(response.summary.total_bensin_asli) || 0;
                        var bensinSlip = parseFloat(response.summary.total_bensin_slip) || 0;
                        var bensinSelisih = parseFloat(response.summary.total_bensin_selisih) || (bensinSlip - bensinAsli);
                        
                        jQuery('#summaryBensinAsli').text(formatRupiah(bensinAsli));
                        jQuery('#summaryBensinSlip').text(formatRupiah(bensinSlip));
                        jQuery('#summaryBensinSelisih').text(formatSelisih(bensinSelisih));
                        
                        // Color based on selisih
                        if (bensinSelisih > 0) {
                            jQuery('#summaryBensinSelisih').removeClass('text-danger text-muted').addClass('text-success');
                        } else if (bensinSelisih < 0) {
                            jQuery('#summaryBensinSelisih').removeClass('text-success text-muted').addClass('text-danger');
                        } else {
                            jQuery('#summaryBensinSelisih').removeClass('text-success text-danger').addClass('text-muted');
                        }
                        
                        jQuery('#summaryFuelCards').show();
                    }
                    
                    // Build table
                    buildPreviewTable(response.data);
                    jQuery('#previewTable').show();
                    jQuery('#btnProses').prop('disabled', false);
                    
                } else {
                    jQuery('#errorMessage').text(response.message || 'Terjadi kesalahan');
                    jQuery('#errorState').show();
                }
            },
            error: function(xhr, status, error) {
                console.error('AJAX Error:', error);
                console.error('Status:', status);
                console.error('Response:', xhr.responseText);
                
                jQuery('#loadingState').hide();
                
                if (xhr.status === 403) {
                    jQuery('#errorMessage').html('Session expired atau token tidak valid.<br><strong>Silakan refresh halaman ini.</strong>');
                } else if (status === 'timeout') {
                    jQuery('#errorMessage').text('Request timeout. Silakan coba lagi.');
                } else {
                    jQuery('#errorMessage').text('Error: ' + error);
                }
                jQuery('#errorState').show();
            }
        });
    }
    
    // ================================
    // BUILD PREVIEW TABLE (v3.6)
    // ================================
    
    function buildPreviewTable(data) {
        var html = '';
        var no = 1;
        
        if (data && data.length > 0) {
            jQuery.each(data, function(index, item) {
                // Status badge
                var statusBadge = '';
                if (item.status_existing === 'update') {
                    if (item.existing_status === 'approved') {
                        statusBadge = '<span class="badge badge-warning">Approved</span>';
                    } else if (item.existing_status === 'paid') {
                        statusBadge = '<span class="badge badge-success">Paid</span>';
                    } else if (item.existing_status === 'sent') {
                        statusBadge = '<span class="badge badge-info">Sent</span>';
                    } else {
                        statusBadge = '<span class="badge badge-secondary">Update</span>';
                    }
                } else {
                    statusBadge = '<span class="badge badge-primary">Baru</span>';
                }
                
                // Calculate bonus (omset + tidak libur)
                var totalBonus = (parseFloat(item.total_bonus_omset) || 0) + (parseFloat(item.bonus_tidak_libur) || 0);
                
                // Fuel values (v3.6)
                var bensinAsli = parseFloat(item.uang_bensin_asli) || 0;
                var bensinSlip = parseFloat(item.uang_bensin_slip) || parseFloat(item.total_uang_bensin) || 0;
                var bensinSelisih = parseFloat(item.bensin_selisih) || (bensinSlip - bensinAsli);
                var metodePembulatan = item.metode_pembulatan || 'ceil_5000';
                
                // Calculate other tunjangan (bersih alat only, bensin is separate column)
                var totalTunjangan = (parseFloat(item.total_uang_bersih_alat) || 0);
                
                // Lapak info
                var lapakHtml = '<span class="text-muted">-</span>';
                if (item.nama_lapak || item.lapak_utama) {
                    var namaLapak = item.nama_lapak || item.lapak_utama;
                    var kodeLapak = item.kode_lapak || item.kode_lapak_utama || '';
                    var jenisLokasi = item.jenis_lokasi_lapak || item.jenis_lokasi || '';
                    
                    var jenisClass = 'badge-secondary';
                    if (jenisLokasi === 'pasar') jenisClass = 'badge-success';
                    else if (jenisLokasi === 'kampus') jenisClass = 'badge-info';
                    else if (jenisLokasi === 'perumahan') jenisClass = 'badge-warning';
                    else if (jenisLokasi === 'perkantoran') jenisClass = 'badge-primary';
                    
                    lapakHtml = '<div class="lapak-cell">';
                    lapakHtml += '<span class="text-info"><i class="fas fa-store mr-1"></i>' + escapeHtml(namaLapak) + '</span>';
                    if (kodeLapak) {
                        lapakHtml += '<br><small class="text-muted">' + escapeHtml(kodeLapak) + '</small>';
                    }
                    // Multi lapak indicator
                    var jumlahLapak = parseInt(item.jumlah_lapak_berbeda) || 1;
                    if (jumlahLapak > 1) {
                        lapakHtml += '<br><span class="badge badge-warning badge-sm" title="Bekerja di ' + jumlahLapak + ' lapak">';
                        lapakHtml += '<i class="fas fa-exchange-alt mr-1"></i>' + jumlahLapak + ' lapak</span>';
                    }
                    lapakHtml += '</div>';
                }
                
                // Bonus tooltip
                var bonusTitle = 'Bonus Omset: ' + formatNumber(item.total_bonus_omset || 0);
                bonusTitle += '\nBonus Tdk Libur: ' + formatNumber(item.bonus_tidak_libur || 0);
                if (parseFloat(item.bonus_tidak_libur) >= 50000) {
                    bonusTitle += ' (MAX)';
                }
                
                // Fuel tooltip (v3.6)
                var fuelTitle = 'Bensin Asli: ' + formatNumber(bensinAsli);
                fuelTitle += '\nBensin Slip: ' + formatNumber(bensinSlip);
                fuelTitle += '\nSelisih: ' + (bensinSelisih >= 0 ? '+' : '') + formatNumber(bensinSelisih);
                fuelTitle += '\nMetode: ' + getMetodeLabel(metodePembulatan);
                
                // Fuel cell HTML (v3.6)
                var fuelHtml = '<div class="fuel-cell">';
                fuelHtml += '<span class="fuel-slip">' + formatNumber(bensinSlip) + '</span>';
                if (bensinAsli > 0 && bensinAsli !== bensinSlip) {
                    fuelHtml += '<br><span class="fuel-asli">' + formatNumber(bensinAsli) + '</span>';
                    if (bensinSelisih !== 0) {
                        var selisihClass = bensinSelisih > 0 ? 'positive' : 'negative';
                        fuelHtml += '<span class="fuel-badge ' + selisihClass + '">' + (bensinSelisih > 0 ? '+' : '') + formatNumber(bensinSelisih) + '</span>';
                    }
                }
                fuelHtml += '<br><span class="fuel-metode">' + getMetodeShortLabel(metodePembulatan) + '</span>';
                fuelHtml += '</div>';
                
                // Tunjangan tooltip (bersih alat only)
                var tunjanganTitle = 'Bersih Alat: ' + formatNumber(item.total_uang_bersih_alat || 0);
                
                // Potongan tooltip
                var potonganTitle = 'Libur: ' + formatNumber(item.potongan_libur || 0);
                potonganTitle += '\nAlpha: ' + formatNumber(item.potongan_alpha || 0);
                potonganTitle += '\nPinjaman: ' + formatNumber(item.potongan_pinjaman || 0);
                
                html += '<tr>';
                html += '<td class="text-center">' + no++ + '</td>';
                html += '<td>';
                html += '<strong>' + escapeHtml(item.nik || '-') + '</strong><br>';
                html += '<small>' + escapeHtml(item.nama_karyawan || '-') + '</small><br>';
                html += '<small class="text-muted">' + escapeHtml(item.nama_divisi || '-') + '</small>';
                html += '</td>';
                html += '<td>' + lapakHtml + '</td>';
                html += '<td class="text-center"><span class="badge badge-light">' + (item.total_hari_kerja || 0) + '</span></td>';
                html += '<td class="text-right">' + formatNumber(item.gaji_pokok_bersih || 0) + '</td>';
                html += '<td class="text-right text-success" title="' + bonusTitle + '">+' + formatNumber(totalBonus) + '</td>';
                html += '<td class="text-right" title="' + fuelTitle + '">' + fuelHtml + '</td>';
                html += '<td class="text-right text-primary" title="' + tunjanganTitle + '">+' + formatNumber(totalTunjangan) + '</td>';
                html += '<td class="text-right text-danger" title="' + potonganTitle + '">-' + formatNumber(item.total_potongan || 0) + '</td>';
                html += '<td class="text-right"><strong>' + formatRupiah(item.gaji_bersih || 0) + '</strong></td>';
                html += '<td class="text-center">' + statusBadge + '</td>';
                html += '</tr>';
            });
        } else {
            html = '<tr><td colspan="11" class="text-center text-muted py-4">';
            html += '<i class="fas fa-inbox fa-2x mb-2 d-block"></i>';
            html += 'Tidak ada data karyawan untuk diproses';
            html += '</td></tr>';
        }
        
        jQuery('#previewBody').html(html);
        
        // Enable tooltips
        jQuery('[title]').tooltip({ placement: 'top', html: true });
    }
    
    // ================================
    // PROSES HANDLER
    // ================================
    
    function handleProses() {
        console.log('Proses button clicked');
        
        if (!previewData) {
            alert('Silakan preview data terlebih dahulu');
            return;
        }
        
        var confirmMsg = 'Apakah Anda yakin ingin memproses gaji untuk ' + previewData.summary.total_karyawan + ' karyawan?\n\n';
        confirmMsg += 'Total Gaji Bersih: ' + formatRupiah(previewData.summary.total_gaji_bersih);
        
        if (previewData.summary.total_bonus_tidak_libur > 0) {
            confirmMsg += '\nBonus Tidak Libur: ' + formatRupiah(previewData.summary.total_bonus_tidak_libur);
        }
        
        // v3.6: Show fuel rounding info
        if (previewData.summary.total_bensin_slip > 0) {
            confirmMsg += '\nTotal Bensin (dibulatkan): ' + formatRupiah(previewData.summary.total_bensin_slip);
            if (previewData.summary.total_bensin_selisih > 0) {
                confirmMsg += '\nSelisih Pembulatan: +' + formatRupiah(previewData.summary.total_bensin_selisih);
            }
        }
        
        if (!confirm(confirmMsg)) return;
        
        var bulan = jQuery('#bulan').val();
        var tahun = jQuery('#tahun').val();
        var mode = jQuery('#karyawan_mode').val();
        var divisiId = jQuery('#divisi_id').val();
        var lapakId = jQuery('#lapak_id').val();
        var overwrite = jQuery('#overwrite').is(':checked') ? 1 : 0;
        var karyawanIds = 'all';
        
        if (mode === 'select') {
            karyawanIds = [];
            jQuery('.karyawan-check:checked').each(function() {
                karyawanIds.push(jQuery(this).val());
            });
        }
        
        jQuery('#previewTable, #summaryCards, #summaryBonusCards, #summaryFuelCards').hide();
        jQuery('#loadingState').show();
        
        var postData = {
            bulan: bulan,
            tahun: tahun,
            karyawan_ids: karyawanIds,
            divisi_id: divisiId,
            lapak_id: lapakId,
            overwrite: overwrite
        };
        postData[csrfName] = csrfHash;
        
        jQuery.ajax({
            url: baseUrl + 'penggajian/eksekusi_proses',
            type: 'POST',
            data: postData,
            dataType: 'json',
            timeout: 120000, // 2 minutes
            success: function(response) {
                console.log('Eksekusi response:', response);
                jQuery('#loadingState').hide();
                
                if (response && response.csrf_hash) {
                    updateCsrfToken(response.csrf_hash);
                }
                
                if (response && response.success) {
                    jQuery('#hasilSuccess').text(response.summary.success || 0);
                    jQuery('#hasilUpdated').text(response.summary.updated || 0);
                    jQuery('#hasilSkipped').text(response.summary.skipped || 0);
                    jQuery('#hasilFailed').text(response.summary.failed || 0);
                    
                    var pesan = 'Total ' + (response.summary.total || 0) + ' karyawan telah diproses.';
                    if (response.summary.total_gaji_bersih) {
                        pesan += ' Total Gaji: ' + formatRupiah(response.summary.total_gaji_bersih);
                    }
                    pesan += '\nUang bensin telah dibulatkan sesuai metode per lapak.';
                    jQuery('#hasilPesan').text(pesan);
                    
                    jQuery('#hasilProses').show();
                    
                    previewData = null;
                    jQuery('#btnProses').prop('disabled', true);
                } else {
                    alert(response.message || 'Terjadi kesalahan');
                    jQuery('#previewTable, #summaryCards, #summaryBonusCards, #summaryFuelCards').show();
                }
            },
            error: function(xhr, status, error) {
                console.error('AJAX Error:', error);
                jQuery('#loadingState').hide();
                jQuery('#previewTable, #summaryCards, #summaryBonusCards, #summaryFuelCards').show();
                
                if (xhr.status === 403) {
                    alert('Session expired. Silakan refresh halaman.');
                } else if (status === 'timeout') {
                    alert('Request timeout. Proses mungkin masih berjalan di server.');
                } else {
                    alert('Terjadi kesalahan: ' + error);
                }
            }
        });
    }
    
    // ================================
    // RESET HANDLERS
    // ================================
    
    function handleReset() {
        var bulan = jQuery('#bulan').val();
        var tahun = jQuery('#tahun').val();
        var namaBulan = jQuery('#bulan option:selected').text();
        
        var konfirmasi = confirm(
            'PERINGATAN!\n\n' +
            'Anda akan menghapus SEMUA data gaji dengan status DRAFT pada periode:\n' +
            namaBulan + ' ' + tahun + '\n\n' +
            'Data yang sudah APPROVED atau PAID tidak akan dihapus.\n\n' +
            'Lanjutkan?'
        );
        
        if (!konfirmasi) return;
        
        var postData = { bulan: bulan, tahun: tahun };
        postData[csrfName] = csrfHash;
        
        jQuery.ajax({
            url: baseUrl + 'penggajian/reset_periode',
            type: 'POST',
            data: postData,
            dataType: 'json',
            success: function(response) {
                if (response.csrf_hash) {
                    updateCsrfToken(response.csrf_hash);
                }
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
    }
    
    function handleReset2() {
        jQuery('#hasilProses').hide();
        jQuery('#emptyState').show();
        previewData = null;
        jQuery('#btnProses').prop('disabled', true);
    }
    
    // Public API
    return {
        init: init
    };
})();

// Initialize when jQuery is ready
(function() {
    function waitForJQuery() {
        if (typeof jQuery !== 'undefined') {
            console.log('jQuery is available, initializing ProsesGaji v3.6...');
            jQuery(document).ready(function() {
                if (typeof prosesGajiConfig !== 'undefined') {
                    ProsesGaji.init(prosesGajiConfig);
                } else {
                    console.warn('prosesGajiConfig not found!');
                }
            });
        } else {
            console.log('Waiting for jQuery...');
            setTimeout(waitForJQuery, 100);
        }
    }
    
    waitForJQuery();
})();