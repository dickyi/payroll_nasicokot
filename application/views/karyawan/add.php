<!-- ============================================
     FILE: application/views/karyawan/add.php
     VERSION: 2.3 - Fixed JS Integration
     ============================================ -->

<!-- External CSS -->
<link rel="stylesheet" href="<?= base_url('assets/css/custom/karyawan/add.css'); ?>">

<div class="card card-primary card-outline">
    <div class="card-header">
        <h3 class="card-title">
            <i class="fas fa-user-plus mr-2"></i>Form Tambah Karyawan Baru
        </h3>
        <div class="card-tools">
            <a href="<?= base_url('karyawan') ?>" class="btn btn-secondary btn-sm">
                <i class="fas fa-arrow-left mr-1"></i>Kembali
            </a>
        </div>
    </div>
    
    <form action="<?= base_url('karyawan/add') ?>" method="post" enctype="multipart/form-data" id="formKaryawan">
        
        <!-- CSRF Token -->
        <input type="hidden" name="<?= $this->security->get_csrf_token_name() ?>" value="<?= $this->security->get_csrf_hash() ?>">
        
        <div class="card-body">
            
            <!-- Alert untuk Error Validasi -->
            <?php if (validation_errors()): ?>
                <div class="alert alert-danger alert-dismissible fade show">
                    <button type="button" class="close" data-dismiss="alert">&times;</button>
                    <h6><i class="fas fa-exclamation-triangle mr-1"></i>Terjadi Kesalahan:</h6>
                    <?= validation_errors('<small class="d-block">• ', '</small>') ?>
                </div>
            <?php endif; ?>
            
            <div class="row">
                <!-- ============================================
                     KOLOM KIRI: Data Pribadi
                     ============================================ -->
                <div class="col-md-6">
                    <div class="card card-outline card-info mb-3">
                        <div class="card-header py-2">
                            <h6 class="card-title mb-0">
                                <i class="fas fa-user mr-1"></i>Data Pribadi
                            </h6>
                        </div>
                        <div class="card-body">
                            
                            <!-- NIK -->
                            <div class="form-group">
                                <label for="nik">NIK <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <input type="text" name="nik" id="nik" 
                                           class="form-control <?= form_error('nik') ? 'is-invalid' : '' ?>" 
                                           placeholder="Contoh: PNJ001, MSK001, CCI001" 
                                           value="<?= set_value('nik') ?>" 
                                           required 
                                           maxlength="20"
                                           style="text-transform: uppercase;">
                                    <div class="input-group-append">
                                        <button type="button" class="btn btn-outline-secondary" id="btnGenerateNIK" data-toggle="tooltip" title="Generate NIK otomatis">
                                            <i class="fas fa-magic"></i>
                                        </button>
                                    </div>
                                    <?php if (form_error('nik')): ?>
                                        <div class="invalid-feedback"><?= form_error('nik') ?></div>
                                    <?php endif; ?>
                                </div>
                                <small class="text-muted">
                                    <i class="fas fa-info-circle mr-1"></i>
                                    Format: PNJ (Penjual), MSK (Masak), CCI (Cuci) + nomor urut
                                </small>
                            </div>
                            
                            <!-- Nama Lengkap -->
                            <div class="form-group">
                                <label for="nama_lengkap">Nama Lengkap <span class="text-danger">*</span></label>
                                <input type="text" name="nama_lengkap" id="nama_lengkap"
                                       class="form-control <?= form_error('nama_lengkap') ? 'is-invalid' : '' ?>" 
                                       placeholder="Nama lengkap karyawan" 
                                       value="<?= set_value('nama_lengkap') ?>" 
                                       required>
                                <?php if (form_error('nama_lengkap')): ?>
                                    <div class="invalid-feedback"><?= form_error('nama_lengkap') ?></div>
                                <?php endif; ?>
                            </div>
                            
                            <!-- Tempat & Tanggal Lahir -->
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="tempat_lahir">Tempat Lahir</label>
                                        <input type="text" name="tempat_lahir" id="tempat_lahir"
                                               class="form-control" 
                                               placeholder="Contoh: Surabaya" 
                                               value="<?= set_value('tempat_lahir') ?>">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="tanggal_lahir">Tanggal Lahir</label>
                                        <input type="date" name="tanggal_lahir" id="tanggal_lahir"
                                               class="form-control" 
                                               value="<?= set_value('tanggal_lahir') ?>"
                                               max="<?= date('Y-m-d', strtotime('-17 years')) ?>">
                                        <small class="text-muted">Minimal usia 17 tahun</small>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Jenis Kelamin -->
                            <div class="form-group">
                                <label>Jenis Kelamin <span class="text-danger">*</span></label>
                                <div class="d-flex mt-2">
                                    <div class="custom-control custom-radio mr-4">
                                        <input type="radio" id="laki" name="jenis_kelamin" value="L" 
                                               class="custom-control-input"
                                               <?= set_radio('jenis_kelamin', 'L', true) ?> required>
                                        <label class="custom-control-label" for="laki">
                                            <i class="fas fa-mars text-primary mr-1"></i>Laki-laki
                                        </label>
                                    </div>
                                    <div class="custom-control custom-radio">
                                        <input type="radio" id="perempuan" name="jenis_kelamin" value="P" 
                                               class="custom-control-input"
                                               <?= set_radio('jenis_kelamin', 'P') ?>>
                                        <label class="custom-control-label" for="perempuan">
                                            <i class="fas fa-venus text-danger mr-1"></i>Perempuan
                                        </label>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Alamat -->
                            <div class="form-group">
                                <label for="alamat">Alamat Lengkap</label>
                                <textarea name="alamat" id="alamat" class="form-control" rows="3" 
                                          placeholder="Alamat lengkap karyawan"><?= set_value('alamat') ?></textarea>
                            </div>
                            
                        </div>
                    </div>
                    
                    <!-- Upload Foto -->
                    <div class="card card-outline card-secondary">
                        <div class="card-header py-2">
                            <h6 class="card-title mb-0">
                                <i class="fas fa-camera mr-1"></i>Foto Karyawan
                            </h6>
                        </div>
                        <div class="card-body">
                            <div class="form-group mb-0">
                                <div class="custom-file">
                                    <input type="file" name="foto" id="foto" 
                                           class="custom-file-input" 
                                           accept="image/jpeg,image/jpg,image/png"
                                           onchange="previewImage(this)">
                                    <label class="custom-file-label" for="foto" data-browse="Pilih">
                                        Pilih foto...
                                    </label>
                                </div>
                                <small class="text-muted d-block mt-2">
                                    <i class="fas fa-info-circle mr-1"></i>
                                    Format: JPG, JPEG, PNG. Maksimal 2MB
                                </small>
                                
                                <!-- Preview Foto -->
                                <div id="imagePreview" class="mt-3 text-center" style="display: none;">
                                    <p class="text-muted mb-2"><small>Preview:</small></p>
                                    <img id="previewImg" src="" alt="Preview" 
                                         class="img-thumbnail"
                                         style="max-width: 150px; max-height: 150px; object-fit: cover;">
                                    <br>
                                    <button type="button" onclick="removeImage()" class="btn btn-sm btn-outline-danger mt-2">
                                        <i class="fas fa-times mr-1"></i>Hapus
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- ============================================
                     KOLOM KANAN: Data Kepegawaian & Gaji
                     ============================================ -->
                <div class="col-md-6">
                    
                    <!-- Data Kepegawaian -->
                    <div class="card card-outline card-success mb-3">
                        <div class="card-header py-2">
                            <h6 class="card-title mb-0">
                                <i class="fas fa-briefcase mr-1"></i>Data Kepegawaian
                            </h6>
                        </div>
                        <div class="card-body">
                            
                            <!-- Divisi -->
                            <div class="form-group">
                                <label for="divisi_id">Divisi/Jabatan <span class="text-danger">*</span></label>
                                <select name="divisi_id" id="divisi_id" 
                                        class="form-control select2 <?= form_error('divisi_id') ? 'is-invalid' : '' ?>" 
                                        required style="width: 100%;">
                                    <option value="">-- Pilih Divisi --</option>
                                    <?php foreach ($divisi_list as $div): 
                                        $gaji_display = $div->gaji_pokok_bulanan ?? $div->gaji_pokok ?? 0;
                                    ?>
                                        <option value="<?= $div->id ?>" 
                                                data-kode="<?= $div->kode_divisi ?? '' ?>"
                                                data-gaji="<?= $gaji_display ?>"
                                                <?= set_select('divisi_id', $div->id) ?>>
                                            <?= $div->nama_divisi ?> - Gaji: Rp <?= number_format($gaji_display, 0, ',', '.') ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <?php if (form_error('divisi_id')): ?>
                                    <div class="invalid-feedback"><?= form_error('divisi_id') ?></div>
                                <?php endif; ?>
                            </div>
                            
                            <!-- Status Karyawan -->
                            <div class="form-group">
                                <label for="status_karyawan">Tipe Karyawan <span class="text-danger">*</span></label>
                                <select name="status_karyawan" id="status_karyawan" class="form-control" required>
                                    <option value="tetap" <?= set_select('status_karyawan', 'tetap', true) ?>>Karyawan Tetap</option>
                                    <option value="kontrak" <?= set_select('status_karyawan', 'kontrak') ?>>Karyawan Kontrak</option>
                                    <option value="magang" <?= set_select('status_karyawan', 'magang') ?>>Karyawan Magang</option>
                                </select>
                                <small class="text-muted">
                                    <i class="fas fa-info-circle mr-1"></i>
                                    Gaji pokok dapat berbeda per tipe karyawan
                                </small>
                            </div>
                            
                            <!-- Tanggal Masuk -->
                            <div class="form-group">
                                <label for="tanggal_masuk">Tanggal Masuk <span class="text-danger">*</span></label>
                                <input type="date" name="tanggal_masuk" id="tanggal_masuk"
                                       class="form-control <?= form_error('tanggal_masuk') ? 'is-invalid' : '' ?>" 
                                       value="<?= set_value('tanggal_masuk', date('Y-m-d')) ?>" 
                                       max="<?= date('Y-m-d') ?>"
                                       required>
                                <small class="text-muted">Tanggal mulai bekerja</small>
                                <?php if (form_error('tanggal_masuk')): ?>
                                    <div class="invalid-feedback"><?= form_error('tanggal_masuk') ?></div>
                                <?php endif; ?>
                            </div>
                            
                        </div>
                    </div>
                    
                    <!-- Data Kontak -->
                    <div class="card card-outline card-warning mb-3">
                        <div class="card-header py-2">
                            <h6 class="card-title mb-0">
                                <i class="fas fa-address-card mr-1"></i>Kontak
                            </h6>
                        </div>
                        <div class="card-body">
                            <div class="form-group mb-0">
                                <label for="no_hp">No HP/WhatsApp <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <div class="input-group-prepend">
                                        <span class="input-group-text">
                                            <i class="fab fa-whatsapp text-success"></i>
                                        </span>
                                    </div>
                                    <input type="text" name="no_hp" id="no_hp" 
                                           class="form-control <?= form_error('no_hp') ? 'is-invalid' : '' ?>" 
                                           placeholder="08xxxxxxxxxx" 
                                           value="<?= set_value('no_hp') ?>" 
                                           required
                                           pattern="[0-9]{10,15}"
                                           maxlength="15">
                                    <?php if (form_error('no_hp')): ?>
                                        <div class="invalid-feedback"><?= form_error('no_hp') ?></div>
                                    <?php endif; ?>
                                </div>
                                <small class="text-muted">
                                    <i class="fas fa-info-circle mr-1"></i>
                                    Untuk komunikasi & pengiriman slip gaji
                                </small>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Pengaturan Gaji -->
                    <div class="card card-outline card-primary mb-3">
                        <div class="card-header py-2">
                            <h6 class="card-title mb-0">
                                <i class="fas fa-money-bill-wave mr-1"></i>Pengaturan Gaji
                            </h6>
                        </div>
                        <div class="card-body">
                            
                            <!-- Gaji Pokok Override -->
                            <div class="form-group">
                                <label for="gaji_pokok_override">
                                    Gaji Pokok Override 
                                    <span class="badge badge-secondary">Opsional</span>
                                </label>
                                <div class="input-group">
                                    <div class="input-group-prepend">
                                        <span class="input-group-text">Rp</span>
                                    </div>
                                    <input type="number" name="gaji_pokok_override" id="gaji_pokok_override" 
                                           class="form-control" 
                                           placeholder="Kosongkan jika ikut gaji divisi"
                                           value="<?= set_value('gaji_pokok_override') ?>"
                                           min="0"
                                           step="1000">
                                </div>
                                <small class="text-muted">
                                    <i class="fas fa-info-circle mr-1"></i>
                                    Isi jika gaji berbeda dari standar divisi/tipe. Kosongkan untuk mengikuti gaji divisi.
                                </small>
                            </div>
                            
                            <!-- Alert Info Gaji -->
                            <div class="alert alert-light border mb-3" id="alertInfoGaji">
                                <div class="d-flex align-items-center">
                                    <i class="fas fa-info-circle text-info fa-lg mr-2"></i>
                                    <span id="infoGajiText">Pilih <strong>Divisi</strong> dan <strong>Tipe Karyawan</strong> untuk melihat preview gaji</span>
                                </div>
                            </div>
                            
                            <!-- Main Gaji Display Card -->
                            <div class="card bg-secondary text-white mb-3" id="cardGajiUtama">
                                <div class="card-body py-3">
                                    <div class="row align-items-center">
                                        <div class="col-auto">
                                            <i class="fas fa-wallet fa-3x" style="opacity: 0.5;"></i>
                                        </div>
                                        <div class="col">
                                            <small style="opacity: 0.7;">GAJI POKOK / BULAN</small>
                                            <h2 class="mb-0" id="previewGajiPokok" style="font-weight: 700;">Rp 0</h2>
                                            <small>
                                                <span class="badge badge-light" id="previewSumberGaji">Pilih Divisi</span>
                                            </small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Detail Gaji Row -->
                            <div class="row">
                                <div class="col-6">
                                    <div class="card bg-info text-white mb-2">
                                        <div class="card-body py-2 text-center">
                                            <i class="fas fa-calendar-day mb-1"></i>
                                            <h5 class="mb-0" id="previewGajiHarian">Rp 0</h5>
                                            <small>Gaji/Hari</small>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="card bg-warning text-dark mb-2">
                                        <div class="card-body py-2 text-center">
                                            <i class="fas fa-gas-pump mb-1"></i>
                                            <h5 class="mb-0" id="previewTarifBensin">Rp 0</h5>
                                            <small>Tarif Bensin/km</small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Perbandingan Gaji -->
                            <div id="gajiComparisonSection" style="display: none;">
                                <hr class="my-3">
                                <div class="alert alert-light border-0 bg-light p-2 mb-2">
                                    <i class="fas fa-balance-scale mr-1 text-primary"></i>
                                    <strong>Perbandingan Gaji Divisi Ini:</strong>
                                </div>
                                <div class="row">
                                    <div class="col-4">
                                        <div class="card card-outline card-primary mb-2" id="cardGajiTetap">
                                            <div class="card-body p-2 text-center">
                                                <i class="fas fa-user-tie text-primary"></i>
                                                <div class="font-weight-bold text-primary small">TETAP</div>
                                                <h6 class="mb-0 text-success" id="compGajiTetapBulanan">-</h6>
                                                <small class="text-muted" id="compGajiTetapHarian">-</small>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-4">
                                        <div class="card card-outline card-warning mb-2" id="cardGajiKontrak">
                                            <div class="card-body p-2 text-center">
                                                <i class="fas fa-file-signature text-warning"></i>
                                                <div class="font-weight-bold text-warning small">KONTRAK</div>
                                                <h6 class="mb-0 text-success" id="compGajiKontrakBulanan">-</h6>
                                                <small class="text-muted" id="compGajiKontrakHarian">-</small>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-4">
                                        <div class="card card-outline card-info mb-2" id="cardGajiMagang">
                                            <div class="card-body p-2 text-center">
                                                <i class="fas fa-user-graduate text-info"></i>
                                                <div class="font-weight-bold text-info small">MAGANG</div>
                                                <h6 class="mb-0 text-success" id="compGajiMagangBulanan">-</h6>
                                                <small class="text-muted" id="compGajiMagangHarian">-</small>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                        </div>
                    </div>
                    
                    <!-- Info Uang Bensin -->
                    <div class="callout callout-info">
                        <h6><i class="fas fa-gas-pump mr-1"></i>Tentang Uang Bensin</h6>
                        <p class="mb-0 small">
                            Uang bensin akan dihitung otomatis berdasarkan <strong>jarak lapak dari rumah produksi</strong> 
                            setelah karyawan ditugaskan ke lapak.
                            <br>
                            <code>Uang Bensin = Jarak Lapak (km) × Tarif per km</code>
                        </p>
                    </div>
                    
                </div>
            </div>
            
        </div>
        
        <!-- Card Footer -->
        <div class="card-footer bg-light">
            <div class="d-flex justify-content-between align-items-center">
                <small class="text-muted">
                    <span class="text-danger">*</span> Wajib diisi
                </small>
                <div>
                    <a href="<?= base_url('karyawan') ?>" class="btn btn-secondary">
                        <i class="fas fa-times mr-1"></i>Batal
                    </a>
                    <button type="reset" class="btn btn-warning" onclick="return confirm('Reset semua data form?')">
                        <i class="fas fa-redo mr-1"></i>Reset
                    </button>
                    <button type="submit" class="btn btn-primary" id="btnSubmit">
                        <i class="fas fa-save mr-1"></i>Simpan Karyawan
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>

<!-- External JS - Load setelah jQuery -->
<script src="<?= base_url('assets/js/custom/karyawan/add.js'); ?>"></script>

<!-- Initialize Configuration - HARUS setelah load JS -->
<script>
// Set konfigurasi SEBELUM document ready
KaryawanAddConfig.baseUrl = '<?= base_url() ?>';
KaryawanAddConfig.csrfName = '<?= $this->security->get_csrf_token_name() ?>';
KaryawanAddConfig.csrfHash = '<?= $this->security->get_csrf_hash() ?>';

// Set data gaji divisi
<?php foreach ($divisi_list as $div): 
    $gaji_bulanan = $div->gaji_pokok_bulanan ?? $div->gaji_pokok ?? 0;
    $gaji_harian = $div->gaji_pokok_harian ?? round($gaji_bulanan / 30);
    $bensin_km = $div->uang_bensin_per_km ?? $div->tarif_bensin ?? 0;
?>
gajiDivisiData[<?= $div->id ?>] = {
    kode: '<?= $div->kode_divisi ?? '' ?>',
    nama: '<?= $div->nama_divisi ?? '' ?>',
    gaji_bulanan: <?= $gaji_bulanan ?>,
    gaji_harian: <?= $gaji_harian ?>,
    bensin_per_km: <?= $bensin_km ?>
};
<?php endforeach; ?>

console.log('Config initialized:', KaryawanAddConfig);
console.log('Gaji Divisi Data:', gajiDivisiData);
</script>