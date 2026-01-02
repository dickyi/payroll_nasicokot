/**
 * ============================================
 * FILE: assets/js/custom/lapak/edit.js
 * JavaScript untuk halaman Edit Lapak
 * VERSION: 2.1
 * ============================================
 * 
 * FEATURES:
 * - BBM calculation with rounding methods
 * - Image preview and validation (with change photo flow)
 * - GPS location fetching
 * - Currency formatting
 * - Form validation
 * - Select2 initialization
 * - Auto uppercase kode lapak
 * - Status kepemilikan handler
 * - Confirm delete
 * - Wait for jQuery pattern
 * ============================================
 */

// ============================================
// GLOBAL CONFIG (set from PHP)
// ============================================
var LAPAK_EDIT_CONFIG = {
    baseUrl: '',
    lapakId: 0,
    lapakNama: '',
    defaultImage: '',
    currentImage: '',
    hasPhoto: false,
    csrfName: '',
    csrfHash: ''
};

// ============================================
// SET CONFIG FROM PHP
// ============================================
function setLapakEditConfig(config) {
    LAPAK_EDIT_CONFIG = Object.assign(LAPAK_EDIT_CONFIG, config);
}

// ============================================
// FORMAT RUPIAH
// ============================================
function formatRupiah(angka) {
    return 'Rp ' + Math.round(angka).toLocaleString('id-ID');
}

// ============================================
// PEMBULATAN CALCULATION
// ============================================
function hitungPembulatan(nilaiAsli, metode, nilaiManual) {
    if (metode === 'manual' && nilaiManual) {
        return parseFloat(nilaiManual);
    }
    
    switch (metode) {
        case 'round_5000':
            return Math.round(nilaiAsli / 5000) * 5000;
        case 'round_10000':
            return Math.round(nilaiAsli / 10000) * 10000;
        case 'ceil_5000':
            return Math.ceil(nilaiAsli / 5000) * 5000;
        case 'ceil_10000':
            return Math.ceil(nilaiAsli / 10000) * 10000;
        case 'none':
        default:
            return nilaiAsli;
    }
}

// ============================================
// CALCULATE BBM + PEMBULATAN
// ============================================
function calculateBBM() {
    var kmAwal = parseFloat(document.getElementById('km_awal').value) || 0;
    var kmAkhir = parseFloat(document.getElementById('km_akhir').value) || 0;
    var kmPerLiter = parseFloat(document.getElementById('km_per_liter').value) || 45;
    var hargaBensin = parseFloat(document.getElementById('harga_bensin_per_liter').value) || 10000;
    
    // Rumus 1: Total KM
    var totalKm = kmAkhir - kmAwal;
    if (totalKm < 0) totalKm = 0;
    
    // Rumus 2: BBM Keluar/Hari (liter)
    var bbmKeluar = kmPerLiter > 0 ? totalKm / kmPerLiter : 0;
    
    // Rumus 3: BBM/Hari (Rp)
    var bbmHarian = bbmKeluar * hargaBensin;
    
    // Rumus 4: BBM/Bulan (Rp) - Nilai Asli
    var bbmBulanan = bbmHarian * 30;
    
    // Update preview BBM
    document.getElementById('preview_total_km').innerHTML = 
        totalKm.toLocaleString('id-ID', {minimumFractionDigits: 1, maximumFractionDigits: 1}) + ' <small>km</small>';
    document.getElementById('preview_bbm_keluar').innerHTML = 
        bbmKeluar.toLocaleString('id-ID', {minimumFractionDigits: 3, maximumFractionDigits: 3}) + ' <small>liter</small>';
    document.getElementById('preview_bbm_harian').textContent = formatRupiah(bbmHarian);
    document.getElementById('preview_bbm_bulanan').textContent = formatRupiah(bbmBulanan);
    
    // ==========================================
    // PEMBULATAN CALCULATION
    // ==========================================
    var metodePembulatan = document.getElementById('metode_pembulatan');
    var uangBensinManual = document.getElementById('uang_bensin_manual');
    var metode = metodePembulatan ? metodePembulatan.value : 'ceil_5000';
    var nilaiManual = uangBensinManual ? parseFloat(uangBensinManual.value) : null;
    var bbmSlip = hitungPembulatan(bbmBulanan, metode, nilaiManual);
    var selisih = bbmSlip - bbmBulanan;
    
    // Update preview pembulatan
    document.getElementById('preview_bensin_asli').textContent = formatRupiah(bbmBulanan);
    document.getElementById('preview_bensin_slip').textContent = formatRupiah(bbmSlip);
    
    // Update selisih dengan warna
    var selisihEl = document.getElementById('preview_selisih');
    if (selisih > 0) {
        selisihEl.innerHTML = '<span class="badge badge-success">+' + formatRupiah(selisih) + '</span>';
    } else if (selisih < 0) {
        selisihEl.innerHTML = '<span class="badge badge-danger">' + formatRupiah(selisih) + '</span>';
    } else {
        selisihEl.innerHTML = '<span class="badge badge-secondary">Rp 0</span>';
    }
    
    // ==========================================
    // UPDATE SIDEBAR SUMMARY
    // ==========================================
    document.getElementById('summary_total_km').textContent = 
        totalKm.toLocaleString('id-ID', {minimumFractionDigits: 1}) + ' km';
    document.getElementById('summary_nilai_asli').textContent = formatRupiah(bbmBulanan);
    document.getElementById('summary_nilai_slip').textContent = formatRupiah(bbmSlip);
    
    // Update badge metode
    var metodeLabels = {
        'none': '<span class="badge badge-secondary">Tidak Dibulatkan</span>',
        'round_5000': '<span class="badge badge-info">Terdekat 5rb</span>',
        'round_10000': '<span class="badge badge-info">Terdekat 10rb</span>',
        'ceil_5000': '<span class="badge badge-warning">Keatas 5rb</span>',
        'ceil_10000': '<span class="badge badge-warning">Keatas 10rb</span>',
        'manual': '<span class="badge badge-primary">Manual</span>'
    };
    document.getElementById('summary_metode').innerHTML = metodeLabels[metode] || metodeLabels['ceil_5000'];
    
    // Color indicator untuk BBM bulanan
    var bbmBulananEl = document.getElementById('preview_bbm_bulanan');
    if (bbmBulanan > 0) {
        bbmBulananEl.classList.remove('text-muted');
        bbmBulananEl.classList.add('text-primary');
    } else {
        bbmBulananEl.classList.remove('text-primary');
        bbmBulananEl.classList.add('text-muted');
    }
}

// ============================================
// SHOW UPLOAD FORM
// ============================================
function showUploadForm() {
    var currentPhotoArea = document.getElementById('currentPhotoArea');
    var uploadFormArea = document.getElementById('uploadFormArea');
    
    if (currentPhotoArea) currentPhotoArea.style.display = 'none';
    if (uploadFormArea) uploadFormArea.style.display = 'block';
}

// ============================================
// CANCEL UPLOAD
// ============================================
function cancelUpload() {
    var uploadFormArea = document.getElementById('uploadFormArea');
    var currentPhotoArea = document.getElementById('currentPhotoArea');
    var fotoInput = document.getElementById('foto_lapak');
    var newPhotoPreview = document.getElementById('newPhotoPreview');
    var btnRemoveNewFoto = document.getElementById('btnRemoveNewFoto');
    
    if (uploadFormArea) uploadFormArea.style.display = 'none';
    if (currentPhotoArea) currentPhotoArea.style.display = 'block';
    
    if (fotoInput) {
        fotoInput.value = '';
        if (fotoInput.nextElementSibling) {
            fotoInput.nextElementSibling.textContent = 'Pilih foto baru...';
        }
    }
    
    if (newPhotoPreview) newPhotoPreview.style.display = 'none';
    if (btnRemoveNewFoto) btnRemoveNewFoto.style.display = 'none';
}

// ============================================
// PREVIEW IMAGE FUNCTION
// ============================================
function previewImage(input) {
    var preview = document.getElementById('previewImg');
    var previewArea = document.getElementById('newPhotoPreview');
    var removeBtn = document.getElementById('btnRemoveNewFoto');
    
    if (input.files && input.files[0]) {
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
            return;
        }
        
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
            return;
        }
        
        var reader = new FileReader();
        reader.onload = function(e) {
            if (preview) preview.src = e.target.result;
            if (previewArea) previewArea.style.display = 'block';
            if (removeBtn) removeBtn.style.display = 'inline-block';
        };
        reader.readAsDataURL(input.files[0]);
    }
}

// ============================================
// REMOVE NEW IMAGE FUNCTION
// ============================================
function removeNewImage() {
    var input = document.getElementById('foto_lapak');
    var previewArea = document.getElementById('newPhotoPreview');
    var removeBtn = document.getElementById('btnRemoveNewFoto');
    
    if (input) {
        input.value = '';
        if (input.nextElementSibling) {
            input.nextElementSibling.textContent = 'Pilih foto baru...';
        }
    }
    if (previewArea) previewArea.style.display = 'none';
    if (removeBtn) removeBtn.style.display = 'none';
}

// ============================================
// GET CURRENT LOCATION
// ============================================
function getLocation() {
    if (navigator.geolocation) {
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                title: 'Mengambil Lokasi...',
                text: 'Mohon tunggu dan izinkan akses lokasi',
                allowOutsideClick: false,
                didOpen: function() {
                    Swal.showLoading();
                }
            });
        }

        navigator.geolocation.getCurrentPosition(
            function(position) {
                var latInput = document.getElementById('koordinat_lat');
                var lngInput = document.getElementById('koordinat_lng');
                
                if (latInput) latInput.value = position.coords.latitude.toFixed(8);
                if (lngInput) lngInput.value = position.coords.longitude.toFixed(8);
                
                var mapPreview = document.getElementById('mapPreview');
                var mapLink = document.getElementById('mapLink');
                if (mapPreview && mapLink) {
                    mapPreview.style.display = 'block';
                    mapLink.href = 'https://maps.google.com/?q=' + position.coords.latitude + ',' + position.coords.longitude;
                }
                
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'success',
                        title: 'Lokasi Ditemukan!',
                        text: 'Lat: ' + position.coords.latitude.toFixed(7) + ', Lng: ' + position.coords.longitude.toFixed(7),
                        timer: 2000,
                        showConfirmButton: false
                    });
                }
            },
            function(error) {
                var errorMessage = 'Gagal mendapatkan lokasi.';
                switch(error.code) {
                    case error.PERMISSION_DENIED:
                        errorMessage = 'Akses lokasi ditolak. Silakan izinkan akses lokasi di browser.';
                        break;
                    case error.POSITION_UNAVAILABLE:
                        errorMessage = 'Informasi lokasi tidak tersedia.';
                        break;
                    case error.TIMEOUT:
                        errorMessage = 'Waktu permintaan lokasi habis.';
                        break;
                }
                
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal!',
                        text: errorMessage,
                        confirmButtonColor: '#3085d6'
                    });
                } else {
                    alert(errorMessage);
                }
            },
            {
                enableHighAccuracy: true,
                timeout: 10000,
                maximumAge: 0
            }
        );
    } else {
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                icon: 'error',
                title: 'Tidak Didukung',
                text: 'Browser Anda tidak mendukung Geolocation.',
                confirmButtonColor: '#3085d6'
            });
        } else {
            alert('Browser Anda tidak mendukung Geolocation.');
        }
    }
}

// ============================================
// CONFIRM DELETE
// ============================================
function confirmDelete(id, nama) {
    if (typeof Swal === 'undefined') {
        if (confirm('Anda yakin ingin menonaktifkan lapak: ' + nama + '?')) {
            window.location.href = LAPAK_EDIT_CONFIG.baseUrl + 'lapak/delete/' + id;
        }
        return;
    }
    
    Swal.fire({
        title: 'Konfirmasi Nonaktifkan',
        html: '\
            <div class="text-center mb-3">\
                <i class="fas fa-store-slash fa-4x text-danger mb-3"></i>\
            </div>\
            <p>Anda akan menonaktifkan lapak:</p>\
            <h5 class="text-danger mb-3"><strong>' + nama + '</strong></h5>\
            <div class="alert alert-warning text-left">\
                <small>\
                    <i class="fas fa-exclamation-triangle mr-1"></i>\
                    <strong>Perhatian:</strong>\
                    <ul class="mb-0 mt-2 pl-3">\
                        <li>Lapak akan dinonaktifkan</li>\
                        <li>Data omset dan BBM tetap tersimpan</li>\
                        <li>Bisa diaktifkan kembali nanti</li>\
                    </ul>\
                </small>\
            </div>\
        ',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc3545',
        cancelButtonColor: '#6c757d',
        confirmButtonText: '<i class="fas fa-power-off mr-1"></i>Ya, Nonaktifkan!',
        cancelButtonText: '<i class="fas fa-times mr-1"></i>Batal',
        customClass: {
            confirmButton: 'btn btn-danger',
            cancelButton: 'btn btn-secondary'
        },
        buttonsStyling: false,
        reverseButtons: true
    }).then(function(result) {
        if (result.isConfirmed) {
            window.location.href = LAPAK_EDIT_CONFIG.baseUrl + 'lapak/delete/' + id;
        }
    });
}

// ============================================
// INITIALIZE SELECT2
// ============================================
function initSelect2($) {
    if (typeof $.fn.select2 !== 'undefined') {
        $('.select2').select2({
            theme: 'bootstrap4',
            placeholder: '-- Pilih --',
            allowClear: true
        });
        console.log('✓ Select2 initialized');
    }
}

// ============================================
// SETUP KODE LAPAK UPPERCASE
// ============================================
function setupKodeLapak() {
    var kodeInput = document.getElementById('kode_lapak');
    if (kodeInput) {
        kodeInput.addEventListener('input', function() {
            this.value = this.value.toUpperCase();
        });
        console.log('✓ Kode lapak uppercase setup');
    }
}

// ============================================
// SETUP CURRENCY FORMAT
// ============================================
function setupCurrencyFormat() {
    var currencyInputs = document.querySelectorAll('.currency-input');
    currencyInputs.forEach(function(input) {
        // Format on load
        var initialValue = input.value.replace(/[^0-9]/g, '');
        if (initialValue) {
            input.value = parseInt(initialValue).toLocaleString('id-ID');
        }

        input.addEventListener('input', function() {
            var value = this.value.replace(/[^0-9]/g, '');
            if (value) {
                value = parseInt(value).toLocaleString('id-ID');
            }
            this.value = value;
        });

        input.addEventListener('blur', function() {
            if (this.value === '') {
                this.value = '0';
            }
        });
    });
    console.log('✓ Currency format setup');
}

// ============================================
// SETUP FILE INPUT LABEL
// ============================================
function setupFileInput() {
    var fotoInput = document.getElementById('foto_lapak');
    if (fotoInput) {
        fotoInput.addEventListener('change', function() {
            var fileName = this.files[0] ? this.files[0].name : 'Pilih foto baru...';
            var label = this.nextElementSibling;
            if (label) {
                label.textContent = fileName;
            }
        });
        console.log('✓ File input setup');
    }
}

// ============================================
// SETUP MAP PREVIEW
// ============================================
function setupMapPreview() {
    var latInput = document.getElementById('koordinat_lat');
    var lngInput = document.getElementById('koordinat_lng');
    
    function updateMapPreview() {
        var lat = latInput ? latInput.value : '';
        var lng = lngInput ? lngInput.value : '';
        var mapPreview = document.getElementById('mapPreview');
        var mapLink = document.getElementById('mapLink');
        
        if (lat && lng && mapPreview && mapLink) {
            mapPreview.style.display = 'block';
            mapLink.href = 'https://maps.google.com/?q=' + lat + ',' + lng;
        } else if (mapPreview) {
            mapPreview.style.display = 'none';
        }
    }

    if (latInput && lngInput) {
        latInput.addEventListener('input', updateMapPreview);
        lngInput.addEventListener('input', updateMapPreview);
        console.log('✓ Map preview setup');
    }
}

// ============================================
// SETUP BBM CALCULATION
// ============================================
function setupBBMCalculation() {
    var bbmInputs = document.querySelectorAll('.bbm-input');
    var metodePembulatan = document.getElementById('metode_pembulatan');
    var manualInputGroup = document.getElementById('manual_input_group');
    var uangBensinManual = document.getElementById('uang_bensin_manual');
    
    // Event listener untuk input BBM
    bbmInputs.forEach(function(input) {
        input.addEventListener('input', calculateBBM);
        input.addEventListener('change', calculateBBM);
    });
    
    // Metode pembulatan handler
    if (metodePembulatan) {
        metodePembulatan.addEventListener('change', function() {
            // Show/hide manual input
            if (this.value === 'manual') {
                if (manualInputGroup) manualInputGroup.style.display = 'block';
                if (uangBensinManual) uangBensinManual.focus();
            } else {
                if (manualInputGroup) manualInputGroup.style.display = 'none';
                if (uangBensinManual) uangBensinManual.value = '';
            }
            
            // Update description text
            var descriptions = {
                'none': '<i class="fas fa-minus-circle mr-1"></i>Nilai asli tanpa pembulatan',
                'round_5000': '<i class="fas fa-arrows-alt-h mr-1"></i>Dibulatkan ke kelipatan Rp 5.000 terdekat',
                'round_10000': '<i class="fas fa-arrows-alt-h mr-1"></i>Dibulatkan ke kelipatan Rp 10.000 terdekat',
                'ceil_5000': '<i class="fas fa-arrow-up mr-1"></i>Nilai akan dibulatkan keatas ke kelipatan Rp 5.000',
                'ceil_10000': '<i class="fas fa-arrow-up mr-1"></i>Nilai akan dibulatkan keatas ke kelipatan Rp 10.000',
                'manual': '<i class="fas fa-edit mr-1"></i>Owner dapat menentukan nilai sendiri'
            };
            var descEl = document.getElementById('metode_description');
            if (descEl) descEl.innerHTML = descriptions[this.value] || '';
            
            // Recalculate
            calculateBBM();
        });
    }
    
    // Event listener untuk manual input
    if (uangBensinManual) {
        uangBensinManual.addEventListener('input', calculateBBM);
        uangBensinManual.addEventListener('change', calculateBBM);
    }
    
    // Initial calculation
    calculateBBM();
    console.log('✓ BBM calculation setup');
}

// ============================================
// SETUP FORM CHANGE DETECTION
// ============================================
function setupFormChangeDetection($) {
    var formModified = false;
    var form = document.getElementById('formLapak');
    
    if (form) {
        form.addEventListener('change', function() {
            formModified = true;
        });
        
        form.addEventListener('input', function() {
            formModified = true;
        });
        
        form.addEventListener('submit', function(e) {
            // Clean currency input before submit
            var biayaSewa = document.getElementById('biaya_sewa_bulanan');
            if (biayaSewa) {
                biayaSewa.value = biayaSewa.value.replace(/[^0-9]/g, '') || '0';
            }

            formModified = false;
            
            var btnSubmit = document.getElementById('btnSubmit');
            if (btnSubmit) {
                btnSubmit.disabled = true;
                btnSubmit.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Menyimpan...';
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
    
    console.log('✓ Form change detection setup');
}

// ============================================
// SETUP STATUS KEPEMILIKAN HANDLER
// ============================================
function setupStatusKepemilikan() {
    var statusKepemilikan = document.getElementById('status_kepemilikan');
    var biayaSewaInput = document.getElementById('biaya_sewa_bulanan');
    var biayaSewaGroup = biayaSewaInput ? biayaSewaInput.closest('.form-group') : null;

    if (statusKepemilikan && biayaSewaGroup) {
        // Initial check
        if (statusKepemilikan.value === 'milik_sendiri' || statusKepemilikan.value === 'titipan') {
            biayaSewaGroup.style.opacity = '0.5';
        }

        statusKepemilikan.addEventListener('change', function() {
            if (this.value === 'milik_sendiri' || this.value === 'titipan') {
                biayaSewaInput.value = '0';
                biayaSewaGroup.style.opacity = '0.5';
            } else {
                biayaSewaGroup.style.opacity = '1';
            }
        });
        
        console.log('✓ Status kepemilikan handler setup');
    }
}

// ============================================
// SETUP AUTO-DISMISS ALERTS
// ============================================
function setupAutoDismissAlerts($) {
    setTimeout(function() {
        $('.alert-dismissible').fadeOut('slow', function() {
            $(this).remove();
        });
    }, 5000);
    console.log('✓ Auto-dismiss alerts setup');
}

// ============================================
// INITIALIZE PAGE
// ============================================
function initPage() {
    console.log('=== FORM EDIT LAPAK v2.1 INITIALIZED ===');
    
    var $ = jQuery;
    
    // Initialize all components
    initSelect2($);
    setupKodeLapak();
    setupCurrencyFormat();
    setupFileInput();
    setupMapPreview();
    setupBBMCalculation();
    setupFormChangeDetection($);
    setupStatusKepemilikan();
    setupAutoDismissAlerts($);
    
    console.log('✓ All handlers initialized');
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