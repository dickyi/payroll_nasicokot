/**
 * ============================================
 * FILE: assets/js/custom/pinjaman/tambah.js
 * JavaScript untuk halaman Tambah Pinjaman
 * VERSION: 2.3 - Info karyawan tetap tampil
 * ============================================
 */

// ============================================
// HELPER FUNCTIONS
// ============================================
function formatRupiah(angka) {
    if (!angka || isNaN(angka)) return '0';
    var num = parseInt(angka);
    return num.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ".");
}

function showEmptyPreview() {
    var html = '<div class="text-center text-muted py-4">' +
               '<i class="fas fa-info-circle fa-3x mb-3"></i>' +
               '<p>Isi form di samping untuk melihat preview cicilan</p>' +
               '</div>';
    jQuery('#preview-container').html(html);
}

function buildPreviewTable(preview) {
    var html = '<table class="table table-sm table-bordered">';
    html += '<thead class="bg-light"><tr>';
    html += '<th class="text-center">Cicilan Ke</th>';
    html += '<th>Periode</th>';
    html += '<th class="text-right">Jumlah</th>';
    html += '</tr></thead><tbody>';
    
    jQuery.each(preview, function(index, item) {
        html += '<tr>';
        html += '<td class="text-center">' + item.cicilan_ke + '</td>';
        html += '<td>' + item.bulan + ' ' + item.tahun + '</td>';
        html += '<td class="text-right">' + item.jumlah_formatted + '</td>';
        html += '</tr>';
    });
    
    html += '</tbody></table>';
    return html;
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
        
        console.log('=== Pinjaman Tambah v2.3 INITIALIZED ===');
        
        // ============================================
        // GET CSRF FROM CONFIG (set by PHP)
        // ============================================
        var csrfName = '';
        var csrfHash = '';
        var ajaxGetKaryawanUrl = '';
        var ajaxPreviewUrl = '';
        
        if (typeof PINJAMAN_TAMBAH_CONFIG !== 'undefined') {
            csrfName = PINJAMAN_TAMBAH_CONFIG.csrfName || '';
            csrfHash = PINJAMAN_TAMBAH_CONFIG.csrfHash || '';
            ajaxGetKaryawanUrl = PINJAMAN_TAMBAH_CONFIG.ajaxGetKaryawanUrl || '';
            ajaxPreviewUrl = PINJAMAN_TAMBAH_CONFIG.ajaxPreviewUrl || '';
            console.log('✓ Config loaded');
        }
        
        function getCsrfData() {
            var data = {};
            if (csrfName && csrfHash) {
                data[csrfName] = csrfHash;
            }
            return data;
        }
        
        function updateCsrf(xhr) {
            var newCsrf = xhr.getResponseHeader('X-CSRF-TOKEN');
            if (newCsrf) {
                csrfHash = newCsrf;
            }
        }
        
        // ============================================
        // INITIALIZE SELECT2
        // ============================================
        if ($.fn.select2) {
            $('#karyawan_id').select2({
                theme: 'bootstrap4',
                width: '100%',
                placeholder: '-- Pilih Karyawan --',
                allowClear: true
            });
            console.log('✓ Select2 initialized');
        }
        
        // ============================================
        // JUMLAH PINJAMAN INPUT
        // ============================================
        var $jumlahInput = $('#jumlah_pinjaman');
        
        $jumlahInput.on('input', function() {
            var value = $(this).val().replace(/[^\d]/g, '');
            $(this).val(value);
            updateCicilan();
        });
        
        $jumlahInput.on('keypress', function(e) {
            if ($.inArray(e.keyCode, [46, 8, 9, 27, 13]) !== -1 ||
                (e.keyCode === 65 && e.ctrlKey === true) ||
                (e.keyCode === 67 && e.ctrlKey === true) ||
                (e.keyCode === 86 && e.ctrlKey === true) ||
                (e.keyCode === 88 && e.ctrlKey === true) ||
                (e.keyCode >= 35 && e.keyCode <= 39)) {
                return;
            }
            if ((e.shiftKey || (e.keyCode < 48 || e.keyCode > 57)) && (e.keyCode < 96 || e.keyCode > 105)) {
                e.preventDefault();
            }
        });
        
        $jumlahInput.on('paste', function() {
            var $this = $(this);
            setTimeout(function() {
                var value = $this.val().replace(/[^\d]/g, '');
                $this.val(value);
                updateCicilan();
            }, 10);
        });
        
        // ============================================
        // KARYAWAN CHANGE HANDLER
        // Info akan TETAP TAMPIL setelah dipilih
        // ============================================
        $('#karyawan_id').on('change', function() {
            var karyawan_id = $(this).val();
            
            // Jika kosong (clear), hide info
            if (!karyawan_id) {
                $('#info-karyawan').slideUp(200);
                return;
            }
            
            if (!ajaxGetKaryawanUrl) {
                return;
            }
            
            var postData = getCsrfData();
            postData.karyawan_id = karyawan_id;
            
            // Show loading state
            $('#info-karyawan').html(
                '<div class="text-center py-2">' +
                '<i class="fas fa-spinner fa-spin mr-2"></i> Memuat data karyawan...' +
                '</div>'
            ).slideDown(200);
            
            $.ajax({
                url: ajaxGetKaryawanUrl,
                type: 'POST',
                data: postData,
                dataType: 'json',
                success: function(res, textStatus, xhr) {
                    updateCsrf(xhr);
                    
                    if (res.success) {
                        // Build info HTML - AKAN TETAP TAMPIL
                        var infoHtml = '<div class="row">' +
                            '<div class="col-md-6">' +
                                '<strong>Nama:</strong> <span id="info-nama">' + (res.karyawan.nama_lengkap || '-') + '</span><br>' +
                                '<strong>Divisi:</strong> <span id="info-divisi">' + (res.karyawan.nama_divisi || '-') + '</span><br>' +
                                '<strong>Lapak:</strong> <span id="info-lapak">' + (res.karyawan.nama_lapak || '-') + '</span>' +
                            '</div>' +
                            '<div class="col-md-6">' +
                                '<strong>Pinjaman Aktif:</strong> <span id="info-pinjaman-aktif" class="badge badge-warning">' + (res.jumlah_pinjaman_aktif || 0) + '</span><br>' +
                                '<strong>Total Hutang:</strong> <span id="info-total-hutang" class="text-danger font-weight-bold">Rp ' + formatRupiah(parseInt(res.total_hutang) || 0) + '</span>' +
                            '</div>' +
                        '</div>';
                        
                        // Update content dan TETAP TAMPILKAN
                        $('#info-karyawan').html(infoHtml).show();
                        
                        console.log('✓ Info karyawan loaded dan tetap tampil');
                    } else {
                        $('#info-karyawan').html(
                            '<div class="text-danger"><i class="fas fa-exclamation-circle mr-1"></i> Gagal memuat data</div>'
                        );
                    }
                },
                error: function(xhr, status, error) {
                    console.error('AJAX Error:', xhr.status, error);
                    
                    if (xhr.status === 403) {
                        alert('Session expired. Halaman akan di-reload.');
                        location.reload();
                    } else {
                        $('#info-karyawan').html(
                            '<div class="text-danger"><i class="fas fa-exclamation-circle mr-1"></i> Error: ' + error + '</div>'
                        );
                    }
                }
            });
        });
        
        // Handle Select2 clear button
        $('#karyawan_id').on('select2:clear', function() {
            $('#info-karyawan').slideUp(200);
        });
        
        // ============================================
        // CICILAN CALCULATION
        // ============================================
        $('#jumlah_cicilan, #bulan_mulai_potong, #tahun_mulai_potong').on('change', function() {
            updateCicilan();
        });
        
        function updateCicilan() {
            var jumlah = parseInt($('#jumlah_pinjaman').val()) || 0;
            var cicilan = parseInt($('#jumlah_cicilan').val()) || 0;
            
            if (jumlah > 0 && cicilan > 0) {
                var perBulan = Math.floor(jumlah / cicilan);
                $('#cicilan-per-bulan').text('Rp ' + formatRupiah(perBulan));
                $('#info-cicilan').slideDown(200);
                loadPreview();
            } else {
                $('#info-cicilan').slideUp(200);
                showEmptyPreview();
            }
        }
        
        // ============================================
        // PREVIEW JADWAL CICILAN
        // ============================================
        var previewTimeout = null;
        
        function loadPreview() {
            var jumlah = parseInt($('#jumlah_pinjaman').val()) || 0;
            var cicilan = parseInt($('#jumlah_cicilan').val()) || 0;
            var bulan = parseInt($('#bulan_mulai_potong').val()) || 0;
            var tahun = parseInt($('#tahun_mulai_potong').val()) || 0;
            
            if (jumlah <= 0 || cicilan <= 0 || bulan <= 0 || tahun <= 0) {
                return;
            }
            
            if (!ajaxPreviewUrl) {
                return;
            }
            
            // Debounce
            if (previewTimeout) {
                clearTimeout(previewTimeout);
            }
            
            previewTimeout = setTimeout(function() {
                var postData = getCsrfData();
                postData.jumlah_pinjaman = jumlah;
                postData.jumlah_cicilan = cicilan;
                postData.bulan_mulai = bulan;
                postData.tahun_mulai = tahun;
                
                $.ajax({
                    url: ajaxPreviewUrl,
                    type: 'POST',
                    data: postData,
                    dataType: 'json',
                    success: function(res, textStatus, xhr) {
                        updateCsrf(xhr);
                        
                        if (res.success) {
                            var html = buildPreviewTable(res.preview);
                            $('#preview-container').html(html);
                            $('#modal-preview-body').html(html);
                        }
                    },
                    error: function(xhr, status, error) {
                        if (xhr.status === 403) {
                            location.reload();
                        }
                    }
                });
            }, 300);
        }
        
        // ============================================
        // PREVIEW MODAL
        // ============================================
        $('#btn-preview').on('click', function() {
            $('#modal-preview').modal('show');
        });
        
        // ============================================
        // FORM VALIDATION
        // ============================================
        $('#form-pinjaman').on('submit', function(e) {
            var isValid = true;
            var errorMsg = [];
            
            if (!$('#karyawan_id').val()) {
                errorMsg.push('Pilih karyawan terlebih dahulu');
                isValid = false;
            }
            
            var jumlahVal = $('#jumlah_pinjaman').val();
            var jumlah = parseInt(jumlahVal.replace(/[^\d]/g, '')) || 0;
            $('#jumlah_pinjaman').val(jumlahVal.replace(/[^\d]/g, ''));
            
            if (jumlah <= 0) {
                errorMsg.push('Jumlah pinjaman harus lebih dari 0');
                isValid = false;
            }
            
            if (!$('#jumlah_cicilan').val()) {
                errorMsg.push('Pilih jumlah cicilan');
                isValid = false;
            }
            
            if (!isValid) {
                e.preventDefault();
                
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        title: 'Validasi Error',
                        html: 'Mohon perbaiki:<br><br>• ' + errorMsg.join('<br>• '),
                        icon: 'error'
                    });
                } else {
                    alert('Error:\n- ' + errorMsg.join('\n- '));
                }
                
                return false;
            }
            
            $('#btn-submit').prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Menyimpan...');
            return true;
        });
        
        // ============================================
        // INITIAL LOAD
        // ============================================
        if ($('#karyawan_id').val()) {
            $('#karyawan_id').trigger('change');
        }
        
        if ($('#jumlah_pinjaman').val()) {
            updateCicilan();
        }
        
        console.log('✓ All initialized');
        
    });
})();