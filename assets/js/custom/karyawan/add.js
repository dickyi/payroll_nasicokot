/**
 * Karyawan Add Page Scripts
 * Path: assets/js/custom/karyawan/add.js
 * Version: 2.4 - Wait for jQuery
 */

// ============================================
// GLOBAL CONFIGURATION
// ============================================
var KaryawanAddConfig = {
    baseUrl: '',
    csrfName: '',
    csrfHash: ''
};

var gajiDivisiData = {};
var gajiStatusCache = {};

// ============================================
// FORMAT RUPIAH
// ============================================
function formatRupiah(angka) {
    if (!angka || angka === 0) return 'Rp 0';
    return 'Rp ' + parseInt(angka).toLocaleString('id-ID');
}

// ============================================
// PREVIEW IMAGE
// ============================================
function previewImage(input) {
    var preview = document.getElementById('imagePreview');
    var previewImg = document.getElementById('previewImg');
    
    if (!input.files || !input.files[0]) {
        if (preview) preview.style.display = 'none';
        return;
    }
    
    var file = input.files[0];
    
    // Validasi ukuran (max 2MB)
    if (file.size > 2 * 1024 * 1024) {
        alert('Ukuran file maksimal 2MB!');
        removeImage();
        return;
    }
    
    // Validasi tipe
    if (['image/jpeg', 'image/jpg', 'image/png'].indexOf(file.type) === -1) {
        alert('Gunakan format JPG, JPEG, atau PNG!');
        removeImage();
        return;
    }
    
    var reader = new FileReader();
    reader.onload = function(e) {
        if (previewImg) previewImg.src = e.target.result;
        if (preview) preview.style.display = 'block';
    };
    reader.readAsDataURL(file);
}

// ============================================
// REMOVE IMAGE
// ============================================
function removeImage() {
    var fotoInput = document.getElementById('foto');
    var preview = document.getElementById('imagePreview');
    var previewImg = document.getElementById('previewImg');
    
    if (fotoInput) {
        fotoInput.value = '';
        var label = fotoInput.nextElementSibling;
        if (label) label.textContent = 'Pilih foto...';
    }
    if (preview) preview.style.display = 'none';
    if (previewImg) previewImg.src = '';
}

// ============================================
// UPDATE GAJI PREVIEW - MAIN FUNCTION
// ============================================
function updateGajiPreview() {
    console.log('updateGajiPreview() called');
    
    // Gunakan jQuery jika tersedia, atau native
    var divisiId = '';
    var statusKaryawan = 'tetap';
    var gajiOverride = '';
    
    var divisiEl = document.getElementById('divisi_id');
    var statusEl = document.getElementById('status_karyawan');
    var overrideEl = document.getElementById('gaji_pokok_override');
    
    if (divisiEl) divisiId = divisiEl.value;
    if (statusEl) statusKaryawan = statusEl.value;
    if (overrideEl) gajiOverride = overrideEl.value;
    
    console.log('Values - Divisi:', divisiId, 'Status:', statusKaryawan, 'Override:', gajiOverride);
    
    // Jika ada override dan valid, gunakan langsung
    if (gajiOverride && parseInt(gajiOverride) > 0) {
        var gajiBulanan = parseInt(gajiOverride);
        var gajiHarian = Math.round(gajiBulanan / 30);
        var bensinPerKm = 0;
        
        if (divisiId && gajiDivisiData[divisiId]) {
            bensinPerKm = gajiDivisiData[divisiId].bensin_per_km || 0;
        }
        
        updatePreviewDisplay(gajiBulanan, gajiHarian, bensinPerKm, 'Override');
        console.log('Using Override:', gajiBulanan);
        return;
    }
    
    // Jika tidak ada divisi
    if (!divisiId) {
        updatePreviewDisplay(0, 0, 0, 'Pilih Divisi');
        return;
    }
    
    // Cek cache
    var cacheKey = divisiId + '_' + statusKaryawan;
    if (gajiStatusCache[cacheKey]) {
        var cached = gajiStatusCache[cacheKey];
        updatePreviewDisplay(cached.gaji_bulanan, cached.gaji_harian, cached.bensin_per_km, cached.sumber);
        console.log('Using Cache:', cacheKey);
        return;
    }
    
    // Loading state
    updatePreviewDisplay(0, 0, 0, 'Loading...');
    
    // AJAX call - cek jQuery dulu
    if (typeof jQuery !== 'undefined') {
        jQuery.ajax({
            url: KaryawanAddConfig.baseUrl + 'karyawan/get_gaji_by_status',
            type: 'GET',
            data: { divisi_id: divisiId, status_karyawan: statusKaryawan },
            dataType: 'json',
            success: function(response) {
                console.log('AJAX Response:', response);
                
                if (response.success && response.data) {
                    var data = response.data;
                    var gajiBulanan = data.gaji_pokok_bulanan || 0;
                    var gajiHarian = data.gaji_pokok_harian || Math.round(gajiBulanan / 30);
                    var bensinPerKm = data.uang_bensin_per_km || 0;
                    var sumber = data.sumber || 'Database';
                    
                    // Cache
                    gajiStatusCache[cacheKey] = {
                        gaji_bulanan: gajiBulanan,
                        gaji_harian: gajiHarian,
                        bensin_per_km: bensinPerKm,
                        sumber: sumber
                    };
                    
                    var sumberDisplay = 'Divisi';
                    if (sumber === 'gaji_status_karyawan') {
                        sumberDisplay = statusKaryawan.charAt(0).toUpperCase() + statusKaryawan.slice(1);
                    }
                    
                    updatePreviewDisplay(gajiBulanan, gajiHarian, bensinPerKm, sumberDisplay);
                } else {
                    useFallbackData(divisiId);
                }
            },
            error: function(xhr, status, error) {
                console.log('AJAX Error:', error);
                useFallbackData(divisiId);
            }
        });
    } else {
        // Fallback jika jQuery tidak ada
        useFallbackData(divisiId);
    }
}

// ============================================
// FALLBACK DATA
// ============================================
function useFallbackData(divisiId) {
    if (divisiId && gajiDivisiData[divisiId]) {
        var d = gajiDivisiData[divisiId];
        updatePreviewDisplay(d.gaji_bulanan || 0, d.gaji_harian || 0, d.bensin_per_km || 0, 'Divisi');
    } else {
        updatePreviewDisplay(0, 0, 0, 'Data tidak tersedia');
    }
}

// ============================================
// UPDATE PREVIEW DISPLAY - Native JS
// ============================================
function updatePreviewDisplay(gajiBulanan, gajiHarian, bensinPerKm, sumber) {
    console.log('updatePreviewDisplay:', gajiBulanan, gajiHarian, bensinPerKm, sumber);
    
    // Update text values - Native JS
    var previewGajiPokok = document.getElementById('previewGajiPokok');
    var previewGajiHarian = document.getElementById('previewGajiHarian');
    var previewTarifBensin = document.getElementById('previewTarifBensin');
    var previewSumberGaji = document.getElementById('previewSumberGaji');
    var infoGajiText = document.getElementById('infoGajiText');
    var alertInfoGaji = document.getElementById('alertInfoGaji');
    var cardGajiUtama = document.getElementById('cardGajiUtama');
    
    if (previewGajiPokok) previewGajiPokok.textContent = formatRupiah(gajiBulanan);
    if (previewGajiHarian) previewGajiHarian.textContent = formatRupiah(Math.round(gajiHarian));
    if (previewTarifBensin) previewTarifBensin.textContent = formatRupiah(bensinPerKm);
    
    // Update badge
    if (previewSumberGaji) {
        previewSumberGaji.textContent = sumber;
        previewSumberGaji.className = 'badge';
        if (sumber === 'Override') {
            previewSumberGaji.className = 'badge badge-warning';
        } else if (sumber === 'Loading...') {
            previewSumberGaji.className = 'badge badge-secondary';
        } else {
            previewSumberGaji.className = 'badge badge-light';
        }
    }
    
    // Update card color and info text
    if (cardGajiUtama && infoGajiText && alertInfoGaji) {
        if (sumber === 'Pilih Divisi' || !gajiBulanan) {
            cardGajiUtama.className = 'card bg-secondary text-white mb-3';
            alertInfoGaji.className = 'alert alert-light border mb-3';
            infoGajiText.innerHTML = 'Pilih <strong>Divisi</strong> dan <strong>Tipe Karyawan</strong> untuk melihat preview gaji';
        } else if (sumber === 'Loading...') {
            cardGajiUtama.className = 'card bg-secondary text-white mb-3';
            alertInfoGaji.className = 'alert alert-warning mb-3';
            infoGajiText.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Memuat data gaji...';
        } else if (sumber === 'Override') {
            cardGajiUtama.className = 'card bg-warning text-dark mb-3';
            alertInfoGaji.className = 'alert alert-warning mb-3';
            infoGajiText.innerHTML = '<i class="fas fa-star text-warning mr-1"></i> Menggunakan <strong>Gaji Override</strong>';
        } else {
            cardGajiUtama.className = 'card bg-gradient-success text-white mb-3';
            alertInfoGaji.className = 'alert alert-success mb-3';
            var statusEl = document.getElementById('status_karyawan');
            var tipe = statusEl ? statusEl.value : 'tetap';
            tipe = tipe.charAt(0).toUpperCase() + tipe.slice(1);
            infoGajiText.innerHTML = '<i class="fas fa-check-circle text-success mr-1"></i> Gaji <strong>' + tipe + '</strong>: <strong>' + formatRupiah(gajiBulanan) + '</strong>/bulan';
        }
    }
}

// ============================================
// LOAD GAJI COMPARISON
// ============================================
function loadGajiComparison(divisiId) {
    var section = document.getElementById('gajiComparisonSection');
    
    if (!divisiId) {
        if (section) section.style.display = 'none';
        return;
    }
    
    if (typeof jQuery === 'undefined') {
        if (section) section.style.display = 'none';
        return;
    }
    
    jQuery.ajax({
        url: KaryawanAddConfig.baseUrl + 'karyawan/get_all_gaji_status',
        type: 'GET',
        data: { divisi_id: divisiId },
        dataType: 'json',
        success: function(response) {
            if (response.success && response.data) {
                var data = response.data;
                
                // Tetap
                var compTetapBulanan = document.getElementById('compGajiTetapBulanan');
                var compTetapHarian = document.getElementById('compGajiTetapHarian');
                if (data.tetap) {
                    if (compTetapBulanan) compTetapBulanan.innerHTML = formatRupiah(data.tetap.gaji_pokok_bulanan);
                    if (compTetapHarian) compTetapHarian.textContent = formatRupiah(Math.round(data.tetap.gaji_pokok_harian)) + '/hari';
                }
                
                // Kontrak
                var compKontrakBulanan = document.getElementById('compGajiKontrakBulanan');
                var compKontrakHarian = document.getElementById('compGajiKontrakHarian');
                if (data.kontrak) {
                    if (compKontrakBulanan) compKontrakBulanan.innerHTML = formatRupiah(data.kontrak.gaji_pokok_bulanan);
                    if (compKontrakHarian) compKontrakHarian.textContent = formatRupiah(Math.round(data.kontrak.gaji_pokok_harian)) + '/hari';
                }
                
                // Magang
                var compMagangBulanan = document.getElementById('compGajiMagangBulanan');
                var compMagangHarian = document.getElementById('compGajiMagangHarian');
                if (data.magang) {
                    if (compMagangBulanan) compMagangBulanan.innerHTML = formatRupiah(data.magang.gaji_pokok_bulanan);
                    if (compMagangHarian) compMagangHarian.textContent = formatRupiah(Math.round(data.magang.gaji_pokok_harian)) + '/hari';
                }
                
                var statusEl = document.getElementById('status_karyawan');
                highlightSelectedTypeCard(statusEl ? statusEl.value : 'tetap');
                if (section) section.style.display = 'block';
            }
        },
        error: function() {
            if (section) section.style.display = 'none';
        }
    });
}

// ============================================
// HIGHLIGHT SELECTED TYPE CARD - Native JS
// ============================================
function highlightSelectedTypeCard(status) {
    var cardTetap = document.getElementById('cardGajiTetap');
    var cardKontrak = document.getElementById('cardGajiKontrak');
    var cardMagang = document.getElementById('cardGajiMagang');
    
    // Reset semua
    if (cardTetap) cardTetap.className = 'card card-outline card-primary mb-2';
    if (cardKontrak) cardKontrak.className = 'card card-outline card-warning mb-2';
    if (cardMagang) cardMagang.className = 'card card-outline card-info mb-2';
    
    // Highlight yang dipilih
    if (status === 'tetap' && cardTetap) {
        cardTetap.className = 'card bg-primary text-white mb-2';
    } else if (status === 'kontrak' && cardKontrak) {
        cardKontrak.className = 'card bg-warning mb-2';
    } else if (status === 'magang' && cardMagang) {
        cardMagang.className = 'card bg-info text-white mb-2';
    }
}

// ============================================
// GENERATE NIK
// ============================================
function generateNIK() {
    var divisiEl = document.getElementById('divisi_id');
    var divisiId = divisiEl ? divisiEl.value : '';
    
    if (!divisiId) {
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                icon: 'warning',
                title: 'Pilih Divisi',
                text: 'Silakan pilih divisi terlebih dahulu!',
                confirmButtonColor: '#3085d6'
            });
        } else {
            alert('Silakan pilih divisi terlebih dahulu!');
        }
        return;
    }
    
    var btn = document.getElementById('btnGenerateNIK');
    if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
    }
    
    if (typeof jQuery !== 'undefined') {
        jQuery.ajax({
            url: KaryawanAddConfig.baseUrl + 'karyawan/generate_nik',
            type: 'GET',
            data: { divisi_id: divisiId },
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    var nikEl = document.getElementById('nik');
                    if (nikEl) nikEl.value = response.nik;
                    
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            icon: 'success',
                            title: 'NIK Generated',
                            text: 'NIK: ' + response.nik,
                            timer: 1500,
                            showConfirmButton: false
                        });
                    } else {
                        alert('NIK Generated: ' + response.nik);
                    }
                } else {
                    alert(response.message || 'Gagal generate NIK');
                }
            },
            error: function() {
                alert('Terjadi kesalahan saat generate NIK');
            },
            complete: function() {
                if (btn) {
                    btn.disabled = false;
                    btn.innerHTML = '<i class="fas fa-magic"></i>';
                }
            }
        });
    } else {
        alert('jQuery tidak tersedia');
        if (btn) {
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-magic"></i>';
        }
    }
}

// ============================================
// INIT FUNCTION - Called when jQuery is ready
// ============================================
function initKaryawanAddPage() {
    console.log('=== initKaryawanAddPage() called ===');
    console.log('Base URL:', KaryawanAddConfig.baseUrl);
    console.log('Gaji Divisi Data:', gajiDivisiData);
    
    var $ = jQuery;
    
    // ========================================
    // INIT SELECT2
    // ========================================
    if ($.fn.select2) {
        $('.select2').select2({
            theme: 'bootstrap4',
            placeholder: '-- Pilih --',
            allowClear: true
        });
        console.log('✓ Select2 initialized');
    }
    
    // ========================================
    // INIT TOOLTIPS
    // ========================================
    if ($.fn.tooltip) {
        $('[data-toggle="tooltip"]').tooltip();
        console.log('✓ Tooltips initialized');
    }
    
    // ========================================
    // EVENT: DIVISI CHANGE
    // ========================================
    $('#divisi_id').on('change', function() {
        console.log('Divisi changed:', $(this).val());
        gajiStatusCache = {}; // Clear cache
        updateGajiPreview();
        loadGajiComparison($(this).val());
    });
    
    // ========================================
    // EVENT: STATUS KARYAWAN CHANGE
    // ========================================
    $('#status_karyawan').on('change', function() {
        console.log('Status changed:', $(this).val());
        updateGajiPreview();
        highlightSelectedTypeCard($(this).val());
    });
    
    // ========================================
    // EVENT: GAJI OVERRIDE INPUT
    // ========================================
    $('#gaji_pokok_override').on('input', function() {
        console.log('Override input:', $(this).val());
        updateGajiPreview();
    }).on('blur', function() {
        var val = $(this).val();
        if (val && parseInt(val) > 0) {
            $(this).val(Math.round(parseInt(val) / 1000) * 1000);
            updateGajiPreview();
        }
    });
    
    // ========================================
    // EVENT: GENERATE NIK BUTTON
    // ========================================
    $('#btnGenerateNIK').on('click', function(e) {
        e.preventDefault();
        console.log('Generate NIK clicked');
        generateNIK();
    });
    
    // ========================================
    // EVENT: NIK UPPERCASE
    // ========================================
    $('#nik').on('input', function() {
        this.value = this.value.toUpperCase();
    });
    
    // ========================================
    // EVENT: NO HP (hanya angka)
    // ========================================
    $('#no_hp').on('input', function() {
        this.value = this.value.replace(/[^0-9]/g, '');
    });
    
    // ========================================
    // EVENT: TANGGAL LAHIR VALIDATION
    // ========================================
    $('#tanggal_lahir').on('change', function() {
        if (!this.value) return;
        
        var birthDate = new Date(this.value);
        var today = new Date();
        var age = today.getFullYear() - birthDate.getFullYear();
        var m = today.getMonth() - birthDate.getMonth();
        if (m < 0 || (m === 0 && today.getDate() < birthDate.getDate())) age--;
        
        if (age < 17) {
            alert('Usia minimal karyawan adalah 17 tahun!');
            this.value = '';
        }
    });
    
    // ========================================
    // EVENT: TANGGAL MASUK VALIDATION
    // ========================================
    $('#tanggal_masuk').on('change', function() {
        if (!this.value) return;
        
        var inputDate = new Date(this.value);
        var today = new Date();
        today.setHours(0, 0, 0, 0);
        
        if (inputDate > today) {
            alert('Tanggal masuk tidak boleh di masa depan!');
            this.value = new Date().toISOString().split('T')[0];
        }
    });
    
    // ========================================
    // EVENT: FILE INPUT LABEL
    // ========================================
    $('#foto').on('change', function() {
        var fileName = this.files[0] ? this.files[0].name : 'Pilih foto...';
        $(this).next('.custom-file-label').text(fileName);
    });
    
    // ========================================
    // EVENT: FORM SUBMIT
    // ========================================
    $('#formKaryawan').on('submit', function() {
        $('#btnSubmit').prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i>Menyimpan...');
    });
    
    // ========================================
    // INITIAL UPDATE
    // ========================================
    updateGajiPreview();
    var divisiId = $('#divisi_id').val();
    if (divisiId) {
        loadGajiComparison(divisiId);
    }
    
    console.log('=== Karyawan Add Page v2.4 Ready ===');
}

// ============================================
// WAIT FOR JQUERY THEN INIT
// ============================================
function waitForJQuery() {
    if (typeof jQuery !== 'undefined') {
        jQuery(document).ready(function() {
            initKaryawanAddPage();
        });
    } else {
        // jQuery belum ada, tunggu 100ms lalu cek lagi
        console.log('Waiting for jQuery...');
        setTimeout(waitForJQuery, 100);
    }
}

// Mulai tunggu jQuery
waitForJQuery();