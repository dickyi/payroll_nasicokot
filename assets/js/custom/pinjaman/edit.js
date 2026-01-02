/**
 * ============================================
 * FILE: assets/js/custom/pinjaman/edit.js
 * JavaScript untuk halaman Edit Pinjaman
 * VERSION: 2.0
 * ============================================
 * 
 * FEATURES:
 * - Format money input (auto format Rupiah)
 * - Auto calculate cicilan per bulan
 * - Preview jadwal cicilan (toggle show/hide)
 * - Form validation before submit
 * - Wait for dependencies pattern
 * ============================================
 */

// ============================================
// NAMA BULAN INDONESIA
// ============================================
var NAMA_BULAN = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 
                  'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

// ============================================
// HELPER FUNCTIONS
// ============================================

/**
 * Format number to Rupiah string (dengan titik)
 */
function formatRupiah(angka) {
    if (!angka) return '0';
    var number_string = angka.toString().replace(/[^,\d]/g, ''),
        split = number_string.split(','),
        sisa = split[0].length % 3,
        rupiah = split[0].substr(0, sisa),
        ribuan = split[0].substr(sisa).match(/\d{3}/gi);
    
    if (ribuan) {
        var separator = sisa ? '.' : '';
        rupiah += separator + ribuan.join('.');
    }
    
    return rupiah;
}

/**
 * Parse Rupiah string to number
 */
function parseRupiah(rupiahString) {
    if (!rupiahString) return 0;
    return parseInt(rupiahString.toString().replace(/[^\d]/g, '')) || 0;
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
        
        console.log('=== Pinjaman Edit v2.0 INITIALIZED ===');
        
        // ============================================
        // FORMAT MONEY INPUT
        // ============================================
        var $jumlahInput = $('#jumlah_pinjaman');
        
        // Format on input
        $jumlahInput.on('input', function() {
            var value = parseRupiah($(this).val());
            $(this).val(formatRupiah(value));
            updateCicilan();
        });
        
        // Format on focus (select all for easy replace)
        $jumlahInput.on('focus', function() {
            $(this).select();
        });
        
        console.log('✓ Money input initialized');
        
        // ============================================
        // ON CHANGE EVENTS
        // ============================================
        $('#jumlah_cicilan, #bulan_mulai_potong, #tahun_mulai_potong').on('change', function() {
            updateCicilan();
            hidePreview();
        });
        
        // ============================================
        // UPDATE CICILAN CALCULATION
        // ============================================
        function updateCicilan() {
            var jumlah = parseRupiah($('#jumlah_pinjaman').val());
            var cicilan = parseInt($('#jumlah_cicilan').val()) || 0;
            
            if (jumlah > 0 && cicilan > 0) {
                var perBulan = Math.floor(jumlah / cicilan);
                $('#cicilan-per-bulan').text('Rp ' + formatRupiah(perBulan));
                $('#info-cicilan').removeClass('alert-danger').addClass('alert-success');
            } else {
                $('#cicilan-per-bulan').text('Rp 0');
                $('#info-cicilan').removeClass('alert-success').addClass('alert-danger');
            }
        }
        
        console.log('✓ Cicilan calculation initialized');
        
        // ============================================
        // PREVIEW CICILAN - TOGGLE SHOW/HIDE
        // ============================================
        var previewVisible = false;
        
        // Show preview button click
        $(document).on('click', '#btn-preview', function() {
            var jumlah = parseRupiah($('#jumlah_pinjaman').val());
            var cicilan = parseInt($('#jumlah_cicilan').val()) || 0;
            var bulanMulai = parseInt($('#bulan_mulai_potong').val()) || 1;
            var tahunMulai = parseInt($('#tahun_mulai_potong').val()) || new Date().getFullYear();
            
            if (jumlah <= 0 || cicilan <= 0) {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        title: 'Data Belum Lengkap',
                        text: 'Silakan isi jumlah pinjaman dan cicilan terlebih dahulu',
                        icon: 'warning'
                    });
                } else {
                    alert('Silakan isi jumlah pinjaman dan cicilan terlebih dahulu');
                }
                return;
            }
            
            generatePreview(jumlah, cicilan, bulanMulai, tahunMulai);
            $('#preview-cicilan').slideDown(300);
            
            // Change button to hide
            $(this)
                .html('<i class="fas fa-eye-slash mr-1"></i> Sembunyikan Preview')
                .attr('id', 'btn-hide-preview')
                .removeClass('btn-outline-success')
                .addClass('btn-outline-secondary');
            
            previewVisible = true;
        });
        
        // Hide preview button click
        $(document).on('click', '#btn-hide-preview', function() {
            hidePreview();
        });
        
        /**
         * Hide preview and reset button
         */
        function hidePreview() {
            if (!previewVisible) return;
            
            $('#preview-cicilan').slideUp(300);
            
            // Change button back to show
            $('#btn-hide-preview')
                .html('<i class="fas fa-eye mr-1"></i> Lihat Preview Cicilan')
                .attr('id', 'btn-preview')
                .removeClass('btn-outline-secondary')
                .addClass('btn-outline-success');
            
            previewVisible = false;
        }
        
        /**
         * Generate preview table
         */
        function generatePreview(jumlah, cicilan, bulanMulai, tahunMulai) {
            var perBulan = Math.floor(jumlah / cicilan);
            var sisa = jumlah - (perBulan * cicilan);
            
            var bulanCurrent = bulanMulai;
            var tahunCurrent = tahunMulai;
            
            var html = '';
            var totalCheck = 0;
            
            for (var i = 1; i <= cicilan; i++) {
                var jumlahCicilan = perBulan;
                
                // Sisa pembulatan ditambahkan ke cicilan terakhir
                if (i == cicilan && sisa > 0) {
                    jumlahCicilan += sisa;
                }
                
                totalCheck += jumlahCicilan;
                
                // Highlight cicilan terakhir jika ada sisa
                var rowClass = '';
                if (i == cicilan && sisa > 0) {
                    rowClass = 'table-warning';
                }
                
                html += '<tr class="' + rowClass + '">';
                html += '<td class="text-center"><span class="badge badge-secondary">' + i + '</span></td>';
                html += '<td>' + NAMA_BULAN[bulanCurrent] + ' ' + tahunCurrent + '</td>';
                html += '<td class="text-right">Rp ' + formatRupiah(jumlahCicilan) + '</td>';
                html += '</tr>';
                
                // Next month
                bulanCurrent++;
                if (bulanCurrent > 12) {
                    bulanCurrent = 1;
                    tahunCurrent++;
                }
            }
            
            // Total row
            html += '<tr class="table-success font-weight-bold">';
            html += '<td colspan="2" class="text-right">TOTAL</td>';
            html += '<td class="text-right">Rp ' + formatRupiah(totalCheck) + '</td>';
            html += '</tr>';
            
            $('#preview-tbody').html(html);
        }
        
        console.log('✓ Preview cicilan initialized');
        
        // ============================================
        // FORM VALIDATION & SUBMIT
        // ============================================
        $('#form-edit').on('submit', function(e) {
            var jumlah = parseRupiah($('#jumlah_pinjaman').val());
            var cicilan = parseInt($('#jumlah_cicilan').val()) || 0;
            var tanggal = $('#tanggal_pinjam').val();
            
            var errors = [];
            
            // Validasi tanggal
            if (!tanggal) {
                errors.push('Tanggal pinjam wajib diisi');
            }
            
            // Validasi jumlah
            if (jumlah <= 0) {
                errors.push('Jumlah pinjaman harus lebih dari 0');
            }
            
            // Validasi cicilan
            if (cicilan <= 0 || cicilan > 24) {
                errors.push('Jumlah cicilan harus antara 1-24 bulan');
            }
            
            // Jika ada error
            if (errors.length > 0) {
                e.preventDefault();
                
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        title: 'Validasi Error',
                        html: 'Mohon perbaiki:<br><br>• ' + errors.join('<br>• '),
                        icon: 'error'
                    });
                } else {
                    alert('Error:\n- ' + errors.join('\n- '));
                }
                
                return false;
            }
            
            // Bersihkan format sebelum submit (kirim angka murni)
            $('#jumlah_pinjaman').val(jumlah);
            
            // Disable button untuk mencegah double submit
            $('#btn-submit')
                .prop('disabled', true)
                .html('<i class="fas fa-spinner fa-spin mr-1"></i> Menyimpan...');
            
            return true;
        });
        
        console.log('✓ Form validation initialized');
        
        // ============================================
        // INITIAL CALCULATION
        // ============================================
        updateCicilan();
        
        console.log('✓ All components initialized');
        
    });
})();