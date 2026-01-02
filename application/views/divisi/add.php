<!-- ============================================
     FILE: application/views/divisi/add.php
     VERSION: 2.5 - External CSS & JS
     
     CHANGELOG v2.5:
     - CSS extracted to: assets/css/custom/divisi/add.css
     - JS extracted to: assets/js/custom/divisi/add.js
     - Clean view without inline styles/scripts
     ============================================ -->

<!-- External CSS -->
<link rel="stylesheet" href="<?= base_url('assets/css/custom/divisi/add.css') ?>">

<!-- Main content -->
<section class="content">
    <div class="container-fluid">
        
        <!-- Flash Messages -->
        <?php if ($this->session->flashdata('error')): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <button type="button" class="close" data-dismiss="alert" onclick="this.parentElement.style.display='none'">&times;</button>
                <i class="fas fa-ban"></i> <?= $this->session->flashdata('error') ?>
            </div>
        <?php endif; ?>

        <!-- Form Card -->
        <div class="card card-primary card-outline">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="fas fa-plus-circle mr-2"></i>Form Tambah Divisi
                </h3>
                <div class="card-tools">
                    <a href="<?= site_url('divisi') ?>" class="btn btn-secondary btn-sm">
                        <i class="fas fa-arrow-left mr-1"></i>Kembali
                    </a>
                </div>
            </div>
            
            <form action="<?= site_url('divisi/add') ?>" method="post" id="formDivisi">
                <!-- CSRF Token -->
                <?php if (function_exists('form_hidden')): ?>
                    <?= form_hidden($this->security->get_csrf_token_name(), $this->security->get_csrf_hash()); ?>
                <?php endif; ?>
                
                <div class="card-body">
                    
                    <!-- Validation Errors -->
                    <?php if (validation_errors()): ?>
                        <div class="alert alert-danger alert-dismissible fade show">
                            <button type="button" class="close" data-dismiss="alert">&times;</button>
                            <h6><i class="fas fa-exclamation-triangle mr-1"></i>Terjadi Kesalahan:</h6>
                            <?= validation_errors('<small class="d-block">• ', '</small>') ?>
                        </div>
                    <?php endif; ?>
                    
                    <div class="row">
                        <!-- ============================================
                             KOLOM KIRI: Informasi Divisi & Gaji Base
                             ============================================ -->
                        <div class="col-lg-6">
                            
                            <!-- Data Divisi -->
                            <div class="card card-outline card-info mb-3">
                                <div class="card-header py-2">
                                    <h6 class="card-title mb-0">
                                        <i class="fas fa-info-circle mr-1"></i>Informasi Divisi
                                    </h6>
                                </div>
                                <div class="card-body">
                                    
                                    <!-- Kode Divisi -->
                                    <div class="form-group">
                                        <label for="kode_divisi">
                                            Kode Divisi <span class="text-danger">*</span>
                                        </label>
                                        <input type="text" 
                                               class="form-control <?= form_error('kode_divisi') ? 'is-invalid' : '' ?>" 
                                               id="kode_divisi" 
                                               name="kode_divisi" 
                                               placeholder="Contoh: PNJ, MSK, CCI"
                                               value="<?= set_value('kode_divisi') ?>"
                                               maxlength="10"
                                               style="text-transform: uppercase;"
                                               required>
                                        <?php if (form_error('kode_divisi')): ?>
                                            <div class="invalid-feedback">
                                                <?= form_error('kode_divisi') ?>
                                            </div>
                                        <?php endif; ?>
                                        <small class="form-text text-muted">
                                            Kode singkat untuk divisi (maks 10 karakter, harus unik)
                                        </small>
                                    </div>

                                    <!-- Nama Divisi -->
                                    <div class="form-group">
                                        <label for="nama_divisi">
                                            Nama Divisi <span class="text-danger">*</span>
                                        </label>
                                        <input type="text" 
                                               class="form-control <?= form_error('nama_divisi') ? 'is-invalid' : '' ?>" 
                                               id="nama_divisi" 
                                               name="nama_divisi" 
                                               placeholder="Contoh: Penjual Nasi Cokot"
                                               value="<?= set_value('nama_divisi') ?>"
                                               maxlength="100"
                                               required>
                                        <?php if (form_error('nama_divisi')): ?>
                                            <div class="invalid-feedback">
                                                <?= form_error('nama_divisi') ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>

                                    <!-- Deskripsi -->
                                    <div class="form-group mb-0">
                                        <label for="deskripsi">Deskripsi / Keterangan</label>
                                        <textarea class="form-control" 
                                                  id="deskripsi" 
                                                  name="deskripsi" 
                                                  rows="3"
                                                  placeholder="Deskripsi tentang divisi ini..."><?= set_value('deskripsi') ?></textarea>
                                    </div>
                                    
                                </div>
                            </div>

                            <!-- Gaji Base & Transportasi -->
                            <div class="card card-outline card-success mb-3">
                                <div class="card-header py-2">
                                    <h6 class="card-title mb-0">
                                        <i class="fas fa-money-bill-wave mr-1"></i>Gaji Pokok & Transportasi
                                    </h6>
                                </div>
                                <div class="card-body">
                                    
                                    <!-- Gaji Pokok Bulanan (Base) -->
                                    <div class="form-group">
                                        <label for="gaji_pokok_bulanan_display">
                                            Gaji Pokok Bulanan (Base) <span class="text-danger">*</span>
                                        </label>
                                        <div class="input-group">
                                            <div class="input-group-prepend">
                                                <span class="input-group-text">Rp</span>
                                            </div>
                                            <input type="text" 
                                                   class="form-control currency-input <?= form_error('gaji_pokok_bulanan') ? 'is-invalid' : '' ?>" 
                                                   id="gaji_pokok_bulanan_display" 
                                                   placeholder="Contoh: 800.000"
                                                   data-target="gaji_pokok_bulanan"
                                                   value="<?= set_value('gaji_pokok_bulanan') ? number_format(set_value('gaji_pokok_bulanan'), 0, ',', '.') : '' ?>"
                                                   required>
                                            <input type="hidden" 
                                                   name="gaji_pokok_bulanan" 
                                                   id="gaji_pokok_bulanan"
                                                   value="<?= set_value('gaji_pokok_bulanan') ?>">
                                            <?php if (form_error('gaji_pokok_bulanan')): ?>
                                                <div class="invalid-feedback">
                                                    <?= form_error('gaji_pokok_bulanan') ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                        <small class="form-text text-muted">
                                            Gaji dasar yang digunakan sebagai acuan perhitungan
                                        </small>
                                    </div>

                                    <!-- Gaji Pokok Harian (Auto Calculate) -->
                                    <div class="form-group">
                                        <label>
                                            Gaji Pokok Harian 
                                            <span class="badge badge-info">
                                                <i class="fas fa-calculator mr-1"></i>GENERATED
                                            </span>
                                        </label>
                                        <div class="input-group">
                                            <div class="input-group-prepend">
                                                <span class="input-group-text">Rp</span>
                                            </div>
                                            <input type="text" 
                                                   class="form-control bg-light" 
                                                   id="gaji_pokok_harian_display" 
                                                   readonly
                                                   placeholder="0">
                                            <div class="input-group-append">
                                                <span class="input-group-text">/hari</span>
                                            </div>
                                        </div>
                                        <small class="form-text text-info">
                                            <i class="fas fa-database mr-1"></i>
                                            Dihitung otomatis oleh database (Gaji Bulanan ÷ 30)
                                        </small>
                                    </div>

                                    <!-- Tarif Bensin per KM -->
                                    <div class="form-group mb-0">
                                        <label for="uang_bensin_per_km_display">
                                            Tarif Uang Bensin per KM
                                        </label>
                                        <div class="input-group">
                                            <div class="input-group-prepend">
                                                <span class="input-group-text">Rp</span>
                                            </div>
                                            <input type="text" 
                                                   class="form-control currency-input" 
                                                   id="uang_bensin_per_km_display" 
                                                   placeholder="Contoh: 1.000"
                                                   data-target="uang_bensin_per_km"
                                                   value="<?= set_value('uang_bensin_per_km') ? number_format(set_value('uang_bensin_per_km'), 0, ',', '.') : '' ?>">
                                            <input type="hidden" 
                                                   name="uang_bensin_per_km" 
                                                   id="uang_bensin_per_km"
                                                   value="<?= set_value('uang_bensin_per_km', 0) ?>">
                                            <div class="input-group-append">
                                                <span class="input-group-text">/km</span>
                                            </div>
                                        </div>
                                        <small class="form-text text-muted">
                                            <i class="fas fa-gas-pump mr-1"></i>
                                            Tarif × jarak lapak dari gudang = uang bensin bulanan
                                        </small>
                                    </div>

                                </div>
                            </div>

                        </div>

                        <!-- ============================================
                             KOLOM KANAN: Gaji Per Status Karyawan
                             ============================================ -->
                        <div class="col-lg-6">

                            <!-- Gaji Per Status Karyawan -->
                            <div class="card card-outline card-warning mb-3">
                                <div class="card-header py-2">
                                    <h6 class="card-title mb-0">
                                        <i class="fas fa-users-cog mr-1"></i>Gaji Per Status Karyawan
                                    </h6>
                                </div>
                                <div class="card-body">
                                    
                                    <!-- Info Box -->
                                    <div class="alert alert-light border mb-3 py-2">
                                        <small>
                                            <i class="fas fa-info-circle text-info mr-1"></i>
                                            Kosongkan untuk menggunakan persentase otomatis dari <strong>Gaji Base</strong>:
                                            <span class="badge badge-success">Tetap: 100%</span>
                                            <span class="badge badge-warning">Kontrak: 80%</span>
                                            <span class="badge badge-info">Magang: 60%</span>
                                        </small>
                                    </div>
                                    
                                    <!-- Gaji Karyawan Tetap -->
                                    <div class="form-group">
                                        <label for="gaji_tetap_display">
                                            <i class="fas fa-user-tie text-success mr-1"></i>
                                            Gaji Karyawan Tetap
                                            <span class="badge badge-secondary">Opsional</span>
                                        </label>
                                        <div class="input-group">
                                            <div class="input-group-prepend">
                                                <span class="input-group-text">Rp</span>
                                            </div>
                                            <input type="text" 
                                                   class="form-control currency-input" 
                                                   id="gaji_tetap_display" 
                                                   placeholder="Kosongkan = 100% dari gaji base"
                                                   data-target="gaji_tetap"
                                                   value="<?= set_value('gaji_tetap') ? number_format(set_value('gaji_tetap'), 0, ',', '.') : '' ?>">
                                            <input type="hidden" 
                                                   name="gaji_tetap" 
                                                   id="gaji_tetap"
                                                   value="<?= set_value('gaji_tetap') ?>">
                                        </div>
                                        <small class="form-text text-muted">
                                            Default: <strong id="default_tetap" class="text-success">Rp 0</strong> (100% dari gaji base)
                                        </small>
                                    </div>

                                    <!-- Gaji Karyawan Kontrak -->
                                    <div class="form-group">
                                        <label for="gaji_kontrak_display">
                                            <i class="fas fa-user-clock text-warning mr-1"></i>
                                            Gaji Karyawan Kontrak
                                            <span class="badge badge-secondary">Opsional</span>
                                        </label>
                                        <div class="input-group">
                                            <div class="input-group-prepend">
                                                <span class="input-group-text">Rp</span>
                                            </div>
                                            <input type="text" 
                                                   class="form-control currency-input" 
                                                   id="gaji_kontrak_display" 
                                                   placeholder="Kosongkan = 80% dari gaji base"
                                                   data-target="gaji_kontrak"
                                                   value="<?= set_value('gaji_kontrak') ? number_format(set_value('gaji_kontrak'), 0, ',', '.') : '' ?>">
                                            <input type="hidden" 
                                                   name="gaji_kontrak" 
                                                   id="gaji_kontrak"
                                                   value="<?= set_value('gaji_kontrak') ?>">
                                        </div>
                                        <small class="form-text text-muted">
                                            Default: <strong id="default_kontrak" class="text-warning">Rp 0</strong> (80% dari gaji base)
                                        </small>
                                    </div>

                                    <!-- Gaji Karyawan Magang -->
                                    <div class="form-group mb-0">
                                        <label for="gaji_magang_display">
                                            <i class="fas fa-user-graduate text-info mr-1"></i>
                                            Gaji Karyawan Magang
                                            <span class="badge badge-secondary">Opsional</span>
                                        </label>
                                        <div class="input-group">
                                            <div class="input-group-prepend">
                                                <span class="input-group-text">Rp</span>
                                            </div>
                                            <input type="text" 
                                                   class="form-control currency-input" 
                                                   id="gaji_magang_display" 
                                                   placeholder="Kosongkan = 60% dari gaji base"
                                                   data-target="gaji_magang"
                                                   value="<?= set_value('gaji_magang') ? number_format(set_value('gaji_magang'), 0, ',', '.') : '' ?>">
                                            <input type="hidden" 
                                                   name="gaji_magang" 
                                                   id="gaji_magang"
                                                   value="<?= set_value('gaji_magang') ?>">
                                        </div>
                                        <small class="form-text text-muted">
                                            Default: <strong id="default_magang" class="text-info">Rp 0</strong> (60% dari gaji base)
                                        </small>
                                    </div>

                                </div>
                            </div>

                            <!-- Preview Gaji -->
                            <div class="card card-outline card-secondary">
                                <div class="card-header py-2">
                                    <h6 class="card-title mb-0">
                                        <i class="fas fa-eye mr-1"></i>Preview Gaji yang Akan Disimpan
                                    </h6>
                                </div>
                                <div class="card-body p-0">
                                    <table class="table table-sm table-striped mb-0">
                                        <thead class="thead-light">
                                            <tr>
                                                <th>Status</th>
                                                <th class="text-right">Gaji/Bulan</th>
                                                <th class="text-right">Gaji/Hari</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr>
                                                <td>
                                                    <i class="fas fa-user-tie text-success mr-1"></i>
                                                    Tetap
                                                </td>
                                                <td class="text-right">
                                                    <strong id="preview_tetap_bulanan">Rp 0</strong>
                                                </td>
                                                <td class="text-right">
                                                    <span id="preview_tetap_harian" class="text-muted">Rp 0</span>
                                                </td>
                                            </tr>
                                            <tr>
                                                <td>
                                                    <i class="fas fa-user-clock text-warning mr-1"></i>
                                                    Kontrak
                                                </td>
                                                <td class="text-right">
                                                    <strong id="preview_kontrak_bulanan" class="text-warning">Rp 0</strong>
                                                </td>
                                                <td class="text-right">
                                                    <span id="preview_kontrak_harian" class="text-muted">Rp 0</span>
                                                </td>
                                            </tr>
                                            <tr>
                                                <td>
                                                    <i class="fas fa-user-graduate text-info mr-1"></i>
                                                    Magang
                                                </td>
                                                <td class="text-right">
                                                    <strong id="preview_magang_bulanan" class="text-info">Rp 0</strong>
                                                </td>
                                                <td class="text-right">
                                                    <span id="preview_magang_harian" class="text-muted">Rp 0</span>
                                                </td>
                                            </tr>
                                        </tbody>
                                        <tfoot class="bg-light">
                                            <tr>
                                                <td colspan="3">
                                                    <small>
                                                        <i class="fas fa-gas-pump mr-1"></i>
                                                        Tarif Bensin: <strong id="preview_bensin">Rp 0/km</strong>
                                                    </small>
                                                </td>
                                            </tr>
                                        </tfoot>
                                    </table>
                                </div>
                            </div>

                        </div>
                    </div>

                    <!-- Info Box -->
                    <div class="callout callout-info mt-3">
                        <h6><i class="fas fa-lightbulb mr-1"></i>Catatan Penting:</h6>
                        <div class="row">
                            <div class="col-md-6">
                                <ul class="mb-0 small">
                                    <li>Field bertanda <span class="text-danger">*</span> wajib diisi</li>
                                    <li>Kode divisi harus unik dan akan otomatis uppercase</li>
                                    <li><strong>Gaji Pokok Harian</strong> adalah <code>GENERATED COLUMN</code> - dihitung otomatis oleh database</li>
                                </ul>
                            </div>
                            <div class="col-md-6">
                                <ul class="mb-0 small">
                                    <li>Gaji per status karyawan akan otomatis dibuat saat divisi disimpan</li>
                                    <li><strong>Tarif Bensin/KM</strong> × jarak lapak = uang bensin bulanan</li>
                                    <li><strong>Uang Bersih Alat</strong> dikelola per lapak, bukan per divisi</li>
                                </ul>
                            </div>
                        </div>
                    </div>

                </div>

                <div class="card-footer bg-light">
                    <div class="d-flex justify-content-between align-items-center">
                        <small class="text-muted">
                            <span class="text-danger">*</span> Wajib diisi
                        </small>
                        <div>
                            <a href="<?= site_url('divisi') ?>" class="btn btn-secondary">
                                <i class="fas fa-times mr-1"></i>Batal
                            </a>
                            <button type="button" class="btn btn-warning" onclick="resetForm()">
                                <i class="fas fa-redo mr-1"></i>Reset
                            </button>
                            <button type="submit" class="btn btn-primary" id="btnSubmit">
                                <i class="fas fa-save mr-1"></i>Simpan Divisi
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        </div>

    </div>
</section>

<!-- External JavaScript -->
<script src="<?= base_url('assets/js/custom/divisi/add.js') ?>"></script>