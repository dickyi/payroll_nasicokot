/**
 * ============================================
 * FILE: assets/js/custom/lapak/add.js
 * JavaScript untuk halaman Tambah Lapak
 * VERSION: 2.1
 * ============================================
 * 
 * FEATURES:
 * - BBM calculation with rounding methods
 * - Image preview and validation
 * - GPS location fetching
 * - Currency formatting
 * - Form validation
 * - Select2 initialization
 * - Auto uppercase kode lapak
 * - Status kepemilikan handler
 * - Wait for jQuery pattern
 * ============================================
 */

// ============================================
// GLOBAL CONFIG (set from PHP)
// ============================================
var LAPAK_ADD_CONFIG = {
    baseUrl: '',
    defaultImage: '',
    csrfName: '',
    csrfHash: ''
};

// ============================================
// SET CONFIG FROM PHP
// ============================================
function setLapakAddConfig(config) {
    LAPAK_ADD_CONFIG = Object.assign(LAPAK_ADD_CONFIG, config);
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
// PREVIEW IMAGE FUNCTION
// ============================================
function previewImage(input) {
    var preview = document.getElementById('previewImg');
    var removeBtn = document.getElementById('btnRemoveFoto');
    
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
            input.nextElementSibling.textContent = 'Pilih foto...';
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
            input.nextElementSibling.textContent = 'Pilih foto...';
            return;
        }
        
        var reader = new FileReader();
        reader.onload = function(e) {
            preview.src = e.target.result;
            if (removeBtn) removeBtn.style.display = 'inline-block';
        };
        reader.readAsDataURL(input.files[0]);
    }
}

// ============================================
// REMOVE IMAGE FUNCTION
// ============================================
function removeImage() {
    var input = document.getElementById('foto_lapak');
    var preview = document.getElementById('previewImg');
    var removeBtn = document.getElementById('btnRemoveFoto');
    
    if (input) {
        input.value = '';
        if (input.nextElementSibling) {
            input.nextElementSibling.textContent = 'Pilih foto...';
        }
    }
    if (preview) {
        preview.src = LAPAK_ADD_CONFIG.defaultImage || '';
    }
    if (removeBtn) {
        removeBtn.style.display = 'none';
    }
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
            var fileName = this.files[0] ? this.files[0].name : 'Pilih foto...';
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
        updateMapPreview();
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
                manualInputGroup.style.display = 'block';
                if (uangBensinManual) {
                    uangBensinManual.focus();
                }
            } else {
                manualInputGroup.style.display = 'none';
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
            document.getElementById('metode_description').innerHTML = descriptions[this.value] || '';
            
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
        statusKepemilikan.addEventListener('change', function() {
            if (this.value === 'milik_sendiri' || this.value === 'titipan') {
                biayaSewaInput.value = '0';
                biayaSewaGroup.style.opacity = '0.5';
            } else {
                biayaSewaGroup.style.opacity = '1';
            }
        });
        
        // Trigger on load
        if (statusKepemilikan.value === 'milik_sendiri' || statusKepemilikan.value === 'titipan') {
            biayaSewaGroup.style.opacity = '0.5';
        }
        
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
    console.log('=== FORM TAMBAH LAPAK v2.1 INITIALIZED ===');
    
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