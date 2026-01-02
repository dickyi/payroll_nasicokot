/**
 * Karyawan Edit Page Scripts
 * Path: assets/js/custom/karyawan/edit.js
 * Version: 2.1 - Wait for jQuery
 */

// ============================================
// GLOBAL CONFIGURATION
// ============================================
var KaryawanEditConfig = {
    baseUrl: '',
    csrfName: '',
    csrfHash: '',
    karyawanId: 0,
    currentTanggalLahir: '',
    currentFoto: 'default.png'
};

// Data gaji divisi (will be set from PHP)
var gajiDivisiData = {};

// Cache untuk menyimpan hasil AJAX
var gajiStatusCache = {};

// Current gaji override value
var currentGajiOverride = 0;

// Form modified flag
var formModified = false;

// ============================================
// UTILITY FUNCTIONS (Global)
// ============================================
function formatRupiah(angka) {
    if (!angka || angka === 0) return 'Rp 0';
    return 'Rp ' + parseInt(angka).toLocaleString('id-ID');
}

function showToastKaryawan(type, message) {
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

// ============================================
// PHOTO UPLOAD FUNCTIONS (Global)
// ============================================
function showUploadForm() {
    var currentPhoto = document.getElementById('currentPhoto');
    var uploadForm = document.getElementById('uploadForm');
    
    if (currentPhoto) currentPhoto.style.display = 'none';
    if (uploadForm) uploadForm.style.display = 'block';
}

function cancelUpload() {
    var uploadForm = document.getElementById('uploadForm');
    var currentPhoto = document.getElementById('currentPhoto');
    var fotoInput = document.getElementById('foto');
    var imagePreview = document.getElementById('imagePreview');
    
    if (uploadForm) uploadForm.style.display = 'none';
    if (currentPhoto) currentPhoto.style.display = 'block';
    
    if (fotoInput) {
        fotoInput.value = '';
        if (fotoInput.nextElementSibling) {
            fotoInput.nextElementSibling.textContent = 'Pilih foto baru...';
        }
    }
    
    if (imagePreview) imagePreview.style.display = 'none';
}

function previewImage(input) {
    var preview = document.getElementById('imagePreview');
    var previewImg = document.getElementById('previewImg');
    var currentPhoto = document.getElementById('currentPhoto');
    
    if (!preview || !previewImg) return;
    
    if (input.files && input.files[0]) {
        // Validasi ukuran file (max 2MB)
        var maxSize = 2 * 1024 * 1024;
        if (input.files[0].size > maxSize) {
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'error',
                    title: 'File Terlalu Besar',
                    text: 'Ukuran file maksimal 2MB!',
                    confirmButtonColor: '#3085d6'
                });
            } else {
                alert('Ukuran file maksimal 2MB!');
            }
            input.value = '';
            if (input.nextElementSibling) {
                input.nextElementSibling.textContent = 'Pilih foto baru...';
            }
            preview.style.display = 'none';
            return;
        }
        
        // Validasi tipe file
        var allowedTypes = ['image/jpeg', 'image/jpg', 'image/png'];
        if (allowedTypes.indexOf(input.files[0].type) === -1) {
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'error',
                    title: 'Format Tidak Didukung',
                    text: 'Gunakan format JPG, JPEG, atau PNG!',
                    confirmButtonColor: '#3085d6'
                });
            } else {
                alert('Gunakan format JPG, JPEG, atau PNG!');
            }
            input.value = '';
            if (input.nextElementSibling) {
                input.nextElementSibling.textContent = 'Pilih foto baru...';
            }
            preview.style.display = 'none';
            return;
        }
        
        // Show preview
        var reader = new FileReader();
        reader.onload = function(e) {
            previewImg.src = e.target.result;
            preview.style.display = 'block';
            
            // Hide current photo when preview shown
            if (currentPhoto) currentPhoto.style.display = 'none';
        };
        reader.readAsDataURL(input.files[0]);
    } else {
        preview.style.display = 'none';
    }
}

function removeImage() {
    var fotoInput = document.getElementById('foto');
    var preview = document.getElementById('imagePreview');
    var previewImg = document.getElementById('previewImg');
    var currentPhoto = document.getElementById('currentPhoto');
    
    if (fotoInput) {
        fotoInput.value = '';
        if (fotoInput.nextElementSibling) {
            fotoInput.nextElementSibling.textContent = 'Pilih foto baru...';
        }
    }
    
    if (preview) preview.style.display = 'none';
    if (previewImg) previewImg.src = '';
    if (currentPhoto) currentPhoto.style.display = 'block';
}

// ============================================
// GAJI PREVIEW FUNCTIONS (Global)
// ============================================
function updateGajiPreview() {
    console.log('=== updateGajiPreview called ===');
    
    if (typeof jQuery === 'undefined') {
        console.log('jQuery not available for updateGajiPreview');
        return;
    }
    
    var $ = jQuery;
    
    var divisiSelect = document.getElementById('divisi_id');
    var statusSelect = document.getElementById('status_karyawan');
    var gajiOverrideInput = document.getElementById('gaji_pokok_override');
    
    var divisiId = divisiSelect ? divisiSelect.value : '';
    var statusKaryawan = statusSelect ? statusSelect.value : 'tetap';
    var gajiOverride = gajiOverrideInput ? gajiOverrideInput.value : '';
    
    console.log('Divisi ID:', divisiId, 'Status:', statusKaryawan, 'Override:', gajiOverride);
    
    // Jika ada override, gunakan itu
    if (gajiOverride && parseInt(gajiOverride) > 0) {
        var gajiBulanan = parseInt(gajiOverride);
        var gajiHarian = Math.round(gajiBulanan / 30);
        var bensinPerKm = 0;
        
        // Ambil tarif bensin dari divisi
        if (divisiId && gajiDivisiData[divisiId]) {
            bensinPerKm = gajiDivisiData[divisiId].bensin_per_km || 0;
        }
        
        updatePreviewDisplay(gajiBulanan, gajiHarian, bensinPerKm, 'Override');
        
        // Still load comparison if divisi selected
        if (divisiId) {
            loadGajiComparison(divisiId);
        }
        return;
    }
    
    // Jika tidak ada divisi, reset preview
    if (!divisiId) {
        updatePreviewDisplay(0, 0, 0, 'Pilih Divisi');
        return;
    }
    
    // Cek cache dulu
    var cacheKey = divisiId + '_' + statusKaryawan;
    if (gajiStatusCache[cacheKey]) {
        console.log('Using cached data for:', cacheKey);
        var cached = gajiStatusCache[cacheKey];
        updatePreviewDisplay(cached.gaji_bulanan, cached.gaji_harian, cached.bensin_per_km, cached.sumber);
        loadGajiComparison(divisiId);
        return;
    }
    
    // Show loading
    updatePreviewDisplay(0, 0, 0, 'Loading...');
    
    // AJAX call untuk get gaji berdasarkan divisi + status
    $.ajax({
        url: KaryawanEditConfig.baseUrl + 'karyawan/get_gaji_by_status',
        type: 'GET',
        data: {
            divisi_id: divisiId,
            status_karyawan: statusKaryawan
        },
        dataType: 'json',
        success: function(response) {
            console.log('AJAX Response:', response);
            
            if (response.success && response.data) {
                var data = response.data;
                var gajiBulanan = data.gaji_pokok_bulanan || 0;
                var gajiHarian = data.gaji_pokok_harian || Math.round(gajiBulanan / 30);
                var bensinPerKm = data.uang_bensin_per_km || 0;
                var sumber = data.sumber || 'Database';
                
                // Simpan ke cache
                gajiStatusCache[cacheKey] = {
                    gaji_bulanan: gajiBulanan,
                    gaji_harian: gajiHarian,
                    bensin_per_km: bensinPerKm,
                    sumber: sumber
                };
                
                // Format sumber untuk display
                var sumberDisplay = 'Divisi';
                if (sumber === 'gaji_status_karyawan') {
                    sumberDisplay = statusKaryawan.charAt(0).toUpperCase() + statusKaryawan.slice(1);
                } else if (sumber === 'divisi_default') {
                    sumberDisplay = 'Divisi (Default)';
                }
                
                updatePreviewDisplay(gajiBulanan, gajiHarian, bensinPerKm, sumberDisplay);
                loadGajiComparison(divisiId);
            } else {
                // Fallback ke data divisi jika AJAX gagal
                console.log('AJAX failed, using fallback');
                useFallbackData(divisiId, statusKaryawan);
            }
        },
        error: function(xhr, status, error) {
            console.log('AJAX Error:', error);
            // Fallback ke data divisi
            useFallbackData(divisiId, statusKaryawan);
        }
    });
}

function useFallbackData(divisiId, statusKaryawan) {
    if (divisiId && gajiDivisiData[divisiId]) {
        var divisi = gajiDivisiData[divisiId];
        updatePreviewDisplay(
            divisi.gaji_bulanan || 0,
            divisi.gaji_harian || 0,
            divisi.bensin_per_km || 0,
            'Divisi (Fallback)'
        );
    } else {
        updatePreviewDisplay(0, 0, 0, 'Data tidak tersedia');
    }
}

function updatePreviewDisplay(gajiBulanan, gajiHarian, bensinPerKm, sumber) {
    var previewGajiPokok = document.getElementById('previewGajiPokok');
    var previewGajiHarian = document.getElementById('previewGajiHarian');
    var previewTarifBensin = document.getElementById('previewTarifBensin');
    var previewSumberGaji = document.getElementById('previewSumberGaji');
    var infoGajiText = document.getElementById('infoGajiText');
    var alertInfoGaji = document.getElementById('alertInfoGaji');
    var cardGajiUtama = document.getElementById('cardGajiUtama');
    
    // Update main values
    if (previewGajiPokok) previewGajiPokok.textContent = formatRupiah(gajiBulanan);
    if (previewGajiHarian) previewGajiHarian.textContent = formatRupiah(Math.round(gajiHarian));
    if (previewTarifBensin) previewTarifBensin.textContent = formatRupiah(bensinPerKm);
    
    // Update sumber badge
    if (previewSumberGaji) {
        previewSumberGaji.textContent = sumber;
        previewSumberGaji.className = 'badge';
        
        if (sumber === 'Override') {
            previewSumberGaji.classList.add('badge-warning');
        } else if (sumber === 'Loading...') {
            previewSumberGaji.classList.add('badge-secondary');
        } else if (sumber.indexOf('Fallback') > -1 || sumber.indexOf('Default') > -1) {
            previewSumberGaji.classList.add('badge-info');
        } else if (sumber === 'Pilih Divisi' || sumber === 'Data tidak tersedia') {
            previewSumberGaji.classList.add('badge-secondary');
        } else {
            previewSumberGaji.classList.add('badge-light');
        }
    }
    
    // Update info text and card color
    if (infoGajiText && alertInfoGaji && cardGajiUtama) {
        if (sumber === 'Pilih Divisi' || !gajiBulanan) {
            infoGajiText.innerHTML = 'Pilih <strong>Divisi</strong> dan <strong>Tipe Karyawan</strong> untuk melihat preview gaji';
            alertInfoGaji.className = 'alert alert-light border mb-3';
            cardGajiUtama.className = 'card bg-secondary text-white mb-3';
        } else if (sumber === 'Loading...') {
            infoGajiText.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Memuat data gaji...';
            alertInfoGaji.className = 'alert alert-warning mb-3';
        } else if (sumber === 'Override') {
            infoGajiText.innerHTML = '<i class="fas fa-star text-warning mr-1"></i> Menggunakan <strong>Gaji Override</strong> (custom untuk karyawan ini)';
            alertInfoGaji.className = 'alert alert-warning mb-3';
            cardGajiUtama.className = 'card bg-warning text-dark mb-3';
        } else {
            var statusKaryawan = document.getElementById('status_karyawan');
            var tipeText = statusKaryawan ? statusKaryawan.value : 'tetap';
            tipeText = tipeText.charAt(0).toUpperCase() + tipeText.slice(1);
            
            infoGajiText.innerHTML = '<i class="fas fa-check-circle text-success mr-1"></i> Gaji untuk <strong>Karyawan ' + tipeText + '</strong>: <strong>' + formatRupiah(gajiBulanan) + '</strong> / bulan';
            alertInfoGaji.className = 'alert alert-success mb-3';
            cardGajiUtama.className = 'card bg-gradient-success text-white mb-3';
        }
    }
    
    console.log('Preview Updated - Bulanan:', gajiBulanan, 'Harian:', gajiHarian, 'Sumber:', sumber);
}

function loadGajiComparison(divisiId) {
    if (typeof jQuery === 'undefined') return;
    var $ = jQuery;
    
    var compSection = document.getElementById('gajiComparisonSection');
    
    if (!divisiId) {
        if (compSection) compSection.style.display = 'none';
        return;
    }
    
    $.ajax({
        url: KaryawanEditConfig.baseUrl + 'karyawan/get_all_gaji_status',
        type: 'GET',
        data: { divisi_id: divisiId },
        dataType: 'json',
        success: function(response) {
            console.log('Comparison Response:', response);
            
            if (response.success && response.data) {
                var data = response.data;
                var statusKaryawan = document.getElementById('status_karyawan');
                var currentStatus = statusKaryawan ? statusKaryawan.value : 'tetap';
                
                // Update Tetap
                if (data.tetap) {
                    $('#compGajiTetapBulanan').html(formatRupiah(data.tetap.gaji_pokok_bulanan));
                    $('#compGajiTetapHarian').text(formatRupiah(Math.round(data.tetap.gaji_pokok_harian)) + '/hari');
                } else {
                    $('#compGajiTetapBulanan').text('-');
                    $('#compGajiTetapHarian').text('-');
                }
                
                // Update Kontrak
                if (data.kontrak) {
                    $('#compGajiKontrakBulanan').html(formatRupiah(data.kontrak.gaji_pokok_bulanan));
                    $('#compGajiKontrakHarian').text(formatRupiah(Math.round(data.kontrak.gaji_pokok_harian)) + '/hari');
                } else {
                    $('#compGajiKontrakBulanan').text('-');
                    $('#compGajiKontrakHarian').text('-');
                }
                
                // Update Magang
                if (data.magang) {
                    $('#compGajiMagangBulanan').html(formatRupiah(data.magang.gaji_pokok_bulanan));
                    $('#compGajiMagangHarian').text(formatRupiah(Math.round(data.magang.gaji_pokok_harian)) + '/hari');
                } else {
                    $('#compGajiMagangBulanan').text('-');
                    $('#compGajiMagangHarian').text('-');
                }
                
                // Highlight current selection
                highlightSelectedTypeCard(currentStatus);
                
                // Show comparison section
                if (compSection) compSection.style.display = 'block';
            }
        },
        error: function() {
            console.log('Failed to load comparison');
            if (compSection) compSection.style.display = 'none';
        }
    });
}

function highlightSelectedTypeCard(currentStatus) {
    if (typeof jQuery === 'undefined') return;
    var $ = jQuery;
    
    // Reset all cards
    $('#cardGajiTetap, #cardGajiKontrak, #cardGajiMagang').removeClass('bg-primary bg-warning bg-info').addClass('card-outline');
    $('#cardGajiTetap .card-body, #cardGajiKontrak .card-body, #cardGajiMagang .card-body').removeClass('text-white');
    
    // Reset text colors
    $('#cardGajiTetap .card-body h5').removeClass('text-white').addClass('text-success');
    $('#cardGajiTetap .card-body small').removeClass('text-white-50').addClass('text-muted');
    $('#cardGajiTetap .card-body i, #cardGajiTetap .card-body div.font-weight-bold').removeClass('text-white').addClass('text-primary');
    
    $('#cardGajiKontrak .card-body h5').removeClass('text-dark').addClass('text-success');
    $('#cardGajiKontrak .card-body small').removeClass('text-dark').addClass('text-muted');
    $('#cardGajiKontrak .card-body i, #cardGajiKontrak .card-body div.font-weight-bold').removeClass('text-dark').addClass('text-warning');
    
    $('#cardGajiMagang .card-body h5').removeClass('text-white').addClass('text-success');
    $('#cardGajiMagang .card-body small').removeClass('text-white-50').addClass('text-muted');
    $('#cardGajiMagang .card-body i, #cardGajiMagang .card-body div.font-weight-bold').removeClass('text-white').addClass('text-info');
    
    // Highlight selected card
    if (currentStatus === 'tetap') {
        $('#cardGajiTetap').removeClass('card-outline').addClass('bg-primary');
        $('#cardGajiTetap .card-body').addClass('text-white');
        $('#cardGajiTetap .card-body h5').removeClass('text-success').addClass('text-white');
        $('#cardGajiTetap .card-body small').removeClass('text-muted').addClass('text-white-50');
        $('#cardGajiTetap .card-body i, #cardGajiTetap .card-body div.font-weight-bold').removeClass('text-primary').addClass('text-white');
    } else if (currentStatus === 'kontrak') {
        $('#cardGajiKontrak').removeClass('card-outline').addClass('bg-warning');
        $('#cardGajiKontrak .card-body h5').removeClass('text-success').addClass('text-dark');
        $('#cardGajiKontrak .card-body small').removeClass('text-muted').addClass('text-dark');
        $('#cardGajiKontrak .card-body i, #cardGajiKontrak .card-body div.font-weight-bold').removeClass('text-warning').addClass('text-dark');
    } else if (currentStatus === 'magang') {
        $('#cardGajiMagang').removeClass('card-outline').addClass('bg-info');
        $('#cardGajiMagang .card-body').addClass('text-white');
        $('#cardGajiMagang .card-body h5').removeClass('text-success').addClass('text-white');
        $('#cardGajiMagang .card-body small').removeClass('text-muted').addClass('text-white-50');
        $('#cardGajiMagang .card-body i, #cardGajiMagang .card-body div.font-weight-bold').removeClass('text-info').addClass('text-white');
    }
}

// ============================================
// PUBLIC API
// ============================================
var KaryawanEdit = {
    init: function(config) {
        console.log('=== KaryawanEdit.init() called ===');
        KaryawanEditConfig.baseUrl = config.baseUrl || '';
        KaryawanEditConfig.csrfName = config.csrfName || '';
        KaryawanEditConfig.csrfHash = config.csrfHash || '';
        KaryawanEditConfig.karyawanId = config.karyawanId || 0;
        KaryawanEditConfig.currentTanggalLahir = config.currentTanggalLahir || '';
        KaryawanEditConfig.currentFoto = config.currentFoto || 'default.png';
        
        // Set gaji data if provided
        if (config.gajiDivisiData) {
            gajiDivisiData = config.gajiDivisiData;
        }
        
        // Set current override
        if (config.currentGajiOverride) {
            currentGajiOverride = config.currentGajiOverride;
        }
        
        console.log('Config:', KaryawanEditConfig);
    },
    
    updateGajiPreview: updateGajiPreview,
    loadGajiComparison: loadGajiComparison,
    showUploadForm: showUploadForm,
    cancelUpload: cancelUpload,
    previewImage: previewImage,
    removeImage: removeImage
};

// ============================================
// MAIN INITIALIZATION
// ============================================
function initKaryawanEditPage() {
    console.log('=== initKaryawanEditPage() called ===');
    
    var $ = jQuery;
    
    // ========================================
    // 1. INITIALIZE SELECT2
    // ========================================
    if ($.fn.select2) {
        $('.select2').select2({
            theme: 'bootstrap4',
            placeholder: '-- Pilih --',
            allowClear: true
        });
        
        // Trigger change on select2 change
        $('#divisi_id').on('change select2:select select2:clear', function() {
            console.log('Divisi changed:', $(this).val());
            gajiStatusCache = {}; // Clear cache
            updateGajiPreview();
            loadGajiComparison($(this).val());
        });
        
        console.log('✓ Select2 initialized');
    }
    
    // ========================================
    // 2. AUTO UPPERCASE NIK
    // ========================================
    var nikInput = document.getElementById('nik');
    if (nikInput) {
        nikInput.addEventListener('input', function() {
            this.value = this.value.toUpperCase();
        });
    }
    
    // ========================================
    // 3. VALIDASI NO HP (hanya angka)
    // ========================================
    var noHpInput = document.getElementById('no_hp');
    if (noHpInput) {
        noHpInput.addEventListener('input', function() {
            this.value = this.value.replace(/[^0-9]/g, '');
        });
    }
    
    // ========================================
    // 4. VALIDASI TANGGAL LAHIR
    // ========================================
    var tanggalLahirInput = document.getElementById('tanggal_lahir');
    if (tanggalLahirInput) {
        tanggalLahirInput.addEventListener('change', function() {
            var tanggalLahir = new Date(this.value);
            var today = new Date();
            var age = today.getFullYear() - tanggalLahir.getFullYear();
            var monthDiff = today.getMonth() - tanggalLahir.getMonth();
            
            if (monthDiff < 0 || (monthDiff === 0 && today.getDate() < tanggalLahir.getDate())) {
                age--;
            }
            
            if (age < 17) {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Validasi Usia',
                        text: 'Usia minimal karyawan adalah 17 tahun!',
                        confirmButtonColor: '#3085d6'
                    });
                } else {
                    alert('Usia minimal karyawan adalah 17 tahun!');
                }
                this.value = KaryawanEditConfig.currentTanggalLahir;
            }
        });
    }
    
    // ========================================
    // 5. CUSTOM FILE INPUT LABEL
    // ========================================
    var fotoInput = document.getElementById('foto');
    if (fotoInput) {
        fotoInput.addEventListener('change', function() {
            var fileName = this.files[0] ? this.files[0].name : 'Pilih foto baru...';
            var label = this.nextElementSibling;
            if (label) {
                label.textContent = fileName;
            }
        });
    }
    
    // ========================================
    // 6. UPDATE GAJI PREVIEW ON CHANGE
    // ========================================
    var divisiSelect = document.getElementById('divisi_id');
    var statusSelect = document.getElementById('status_karyawan');
    var gajiOverrideInput = document.getElementById('gaji_pokok_override');
    
    if (divisiSelect) {
        divisiSelect.addEventListener('change', function() {
            console.log('Native divisi change');
            gajiStatusCache = {};
            updateGajiPreview();
            loadGajiComparison(this.value);
        });
    }
    
    if (statusSelect) {
        statusSelect.addEventListener('change', function() {
            console.log('Status karyawan changed:', this.value);
            updateGajiPreview();
            highlightSelectedTypeCard(this.value);
        });
    }
    
    if (gajiOverrideInput) {
        gajiOverrideInput.addEventListener('input', updateGajiPreview);
        gajiOverrideInput.addEventListener('blur', function() {
            if (this.value && this.value > 0) {
                // Round to nearest 1000
                this.value = Math.round(this.value / 1000) * 1000;
                updateGajiPreview();
            }
        });
    }
    
    // ========================================
    // 7. INITIAL UPDATE
    // ========================================
    setTimeout(function() {
        updateGajiPreview();
        
        var divisiId = document.getElementById('divisi_id').value;
        if (divisiId) {
            loadGajiComparison(divisiId);
        }
        
        console.log('Initial gaji preview updated');
    }, 500);
    
    // ========================================
    // 8. FORM CHANGE DETECTION
    // ========================================
    var form = document.getElementById('formKaryawan');
    
    if (form) {
        form.addEventListener('change', function() {
            formModified = true;
        });
        
        form.addEventListener('input', function() {
            formModified = true;
        });
        
        // Form submit handler
        form.addEventListener('submit', function(e) {
            if (!confirm('Apakah Anda yakin ingin menyimpan perubahan data karyawan ini?')) {
                e.preventDefault();
                return false;
            }
            
            formModified = false;
            
            var btnSubmit = document.getElementById('btnSubmit');
            if (btnSubmit) {
                btnSubmit.disabled = true;
                btnSubmit.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i>Menyimpan...';
            }
        });
    }
    
    // Warn before leaving
    window.addEventListener('beforeunload', function(e) {
        if (formModified) {
            e.preventDefault();
            e.returnValue = '';
        }
    });
    
    // Auto-dismiss alerts
    setTimeout(function() {
        $('.alert-success, .alert-danger').not('.alert-dismissible').fadeOut('slow');
    }, 5000);
    
    console.log('=== Karyawan Edit v2.1 Ready ===');
}

// ============================================
// WAIT FOR JQUERY THEN INIT
// ============================================
function waitForJQueryKaryawanEdit() {
    if (typeof jQuery !== 'undefined') {
        jQuery(document).ready(function() {
            initKaryawanEditPage();
        });
    } else {
        console.log('Waiting for jQuery...');
        setTimeout(waitForJQueryKaryawanEdit, 100);
    }
}

// Start waiting for jQuery
waitForJQueryKaryawanEdit();