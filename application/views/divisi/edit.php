<!-- ============================================
     FILE: application/views/divisi/edit.php
     VERSION: 2.5 - External CSS & JS
     ============================================ -->

<!-- External CSS -->
<link rel="stylesheet" href="<?= base_url('assets/css/custom/divisi/edit.css') ?>">

<!-- Main content -->
<section class="content">
    <div class="container-fluid">
        
        <!-- Flash Messages -->
        <?php if ($this->session->flashdata('error')): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <button type="button" class="close" data-dismiss="alert">&times;</button>
                <i class="fas fa-ban"></i> <?= $this->session->flashdata('error') ?>
            </div>
        <?php endif; ?>
        
        <?php if ($this->session->flashdata('success')): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <button type="button" class="close" data-dismiss="alert">&times;</button>
                <i class="fas fa-check"></i> <?= $this->session->flashdata('success') ?>
            </div>
        <?php endif; ?>

        <!-- Form Card -->
        <div class="card card-warning card-outline">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-edit mr-2"></i>Form Edit Divisi</h3>
                <div class="card-tools">
                    <a href="<?= site_url('divisi') ?>" class="btn btn-secondary btn-sm"><i class="fas fa-arrow-left mr-1"></i>Kembali</a>
                    <a href="<?= site_url('divisi/detail/'.$divisi->id) ?>" class="btn btn-info btn-sm"><i class="fas fa-eye mr-1"></i>Lihat Detail</a>
                </div>
            </div>
            
            <form action="<?= site_url('divisi/edit/'.$divisi->id) ?>" method="post" id="formDivisi">
                <?php if (function_exists('form_hidden')): ?>
                    <?= form_hidden($this->security->get_csrf_token_name(), $this->security->get_csrf_hash()); ?>
                <?php endif; ?>
                
                <div class="card-body">
                    
                    <?php if (validation_errors()): ?>
                        <div class="alert alert-danger alert-dismissible fade show">
                            <button type="button" class="close" data-dismiss="alert">&times;</button>
                            <h6><i class="fas fa-exclamation-triangle mr-1"></i>Terjadi Kesalahan:</h6>
                            <?= validation_errors('<small class="d-block">• ', '</small>') ?>
                        </div>
                    <?php endif; ?>
                    
                    <div class="row">
                        <!-- KOLOM KIRI -->
                        <div class="col-lg-6">
                            
                            <!-- Data Divisi -->
                            <div class="card card-outline card-info mb-3">
                                <div class="card-header py-2">
                                    <h6 class="card-title mb-0"><i class="fas fa-info-circle mr-1"></i>Informasi Divisi</h6>
                                </div>
                                <div class="card-body">
                                    
                                    <div class="form-group">
                                        <label for="kode_divisi">Kode Divisi <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control <?= form_error('kode_divisi') ? 'is-invalid' : '' ?>" id="kode_divisi" name="kode_divisi" placeholder="Contoh: PNJ, MSK, CCI" value="<?= set_value('kode_divisi', $divisi->kode_divisi) ?>" maxlength="10" style="text-transform: uppercase;" required>
                                        <?php if (form_error('kode_divisi')): ?><div class="invalid-feedback"><?= form_error('kode_divisi') ?></div><?php endif; ?>
                                        <small class="form-text text-muted">Kode singkat untuk divisi (maks 10 karakter, harus unik)</small>
                                    </div>

                                    <div class="form-group">
                                        <label for="nama_divisi">Nama Divisi <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control <?= form_error('nama_divisi') ? 'is-invalid' : '' ?>" id="nama_divisi" name="nama_divisi" placeholder="Contoh: Penjual Nasi Cokot" value="<?= set_value('nama_divisi', $divisi->nama_divisi) ?>" maxlength="100" required>
                                        <?php if (form_error('nama_divisi')): ?><div class="invalid-feedback"><?= form_error('nama_divisi') ?></div><?php endif; ?>
                                    </div>

                                    <div class="form-group">
                                        <label for="deskripsi">Deskripsi / Keterangan</label>
                                        <textarea class="form-control" id="deskripsi" name="deskripsi" rows="3" placeholder="Deskripsi tentang divisi ini..."><?= set_value('deskripsi', $divisi->deskripsi) ?></textarea>
                                    </div>

                                    <div class="form-group mb-0">
                                        <label for="is_active">Status <span class="text-danger">*</span></label>
                                        <select class="form-control" id="is_active" name="is_active" required>
                                            <option value="1" <?= set_select('is_active', '1', $divisi->is_active == 1) ?>>✓ Aktif</option>
                                            <option value="0" <?= set_select('is_active', '0', $divisi->is_active == 0) ?>>✗ Non-Aktif</option>
                                        </select>
                                        <small class="form-text text-muted">Non-Aktif = divisi tidak muncul di dropdown</small>
                                    </div>
                                    
                                </div>
                            </div>

                            <!-- Gaji Base & Transportasi -->
                            <div class="card card-outline card-success mb-3">
                                <div class="card-header py-2">
                                    <h6 class="card-title mb-0"><i class="fas fa-money-bill-wave mr-1"></i>Gaji Pokok & Transportasi</h6>
                                </div>
                                <div class="card-body">
                                    
                                    <div class="form-group">
                                        <label for="gaji_pokok_bulanan_display">Gaji Pokok Bulanan (Base) <span class="text-danger">*</span></label>
                                        <div class="input-group">
                                            <div class="input-group-prepend"><span class="input-group-text">Rp</span></div>
                                            <input type="text" class="form-control currency-input <?= form_error('gaji_pokok_bulanan') ? 'is-invalid' : '' ?>" id="gaji_pokok_bulanan_display" placeholder="Contoh: 800.000" data-target="gaji_pokok_bulanan" value="<?= number_format(set_value('gaji_pokok_bulanan', $divisi->gaji_pokok_bulanan), 0, ',', '.') ?>" required>
                                            <input type="hidden" name="gaji_pokok_bulanan" id="gaji_pokok_bulanan" value="<?= set_value('gaji_pokok_bulanan', $divisi->gaji_pokok_bulanan) ?>">
                                            <?php if (form_error('gaji_pokok_bulanan')): ?><div class="invalid-feedback"><?= form_error('gaji_pokok_bulanan') ?></div><?php endif; ?>
                                        </div>
                                        <small class="form-text text-muted">Gaji dasar yang digunakan sebagai acuan perhitungan</small>
                                    </div>

                                    <div class="form-group">
                                        <label>Gaji Pokok Harian <span class="badge badge-info"><i class="fas fa-calculator mr-1"></i>GENERATED</span></label>
                                        <div class="input-group">
                                            <div class="input-group-prepend"><span class="input-group-text">Rp</span></div>
                                            <input type="text" class="form-control bg-light" id="gaji_pokok_harian_display" readonly value="<?= number_format($divisi->gaji_pokok_harian, 0, ',', '.') ?>" placeholder="0">
                                            <div class="input-group-append"><span class="input-group-text">/hari</span></div>
                                        </div>
                                        <small class="form-text text-info"><i class="fas fa-database mr-1"></i>Dihitung otomatis oleh database (Gaji Bulanan ÷ 30)</small>
                                    </div>

                                    <div class="form-group mb-0">
                                        <label for="uang_bensin_per_km_display">Tarif Uang Bensin per KM</label>
                                        <div class="input-group">
                                            <div class="input-group-prepend"><span class="input-group-text">Rp</span></div>
                                            <input type="text" class="form-control currency-input" id="uang_bensin_per_km_display" placeholder="Contoh: 1.000" data-target="uang_bensin_per_km" value="<?= ($divisi->uang_bensin_per_km ?? 0) > 0 ? number_format($divisi->uang_bensin_per_km, 0, ',', '.') : '' ?>">
                                            <input type="hidden" name="uang_bensin_per_km" id="uang_bensin_per_km" value="<?= set_value('uang_bensin_per_km', $divisi->uang_bensin_per_km ?? 0) ?>">
                                            <div class="input-group-append"><span class="input-group-text">/km</span></div>
                                        </div>
                                        <small class="form-text text-muted"><i class="fas fa-gas-pump mr-1"></i>Tarif × jarak lapak dari gudang = uang bensin bulanan</small>
                                    </div>

                                </div>
                            </div>

                        </div>

                        <!-- KOLOM KANAN -->
                        <div class="col-lg-6">

                            <!-- Gaji Per Status Karyawan -->
                            <div class="card card-outline card-warning mb-3">
                                <div class="card-header py-2">
                                    <h6 class="card-title mb-0"><i class="fas fa-users-cog mr-1"></i>Gaji Per Status Karyawan</h6>
                                </div>
                                <div class="card-body">
                                    
                                    <div class="alert alert-light border mb-3 py-2">
                                        <small>
                                            <i class="fas fa-info-circle text-info mr-1"></i>
                                            Kosongkan untuk menggunakan persentase otomatis dari <strong>Gaji Base</strong>:
                                            <span class="badge badge-success">Tetap: 100%</span>
                                            <span class="badge badge-warning">Kontrak: 80%</span>
                                            <span class="badge badge-info">Magang: 60%</span>
                                        </small>
                                    </div>
                                    
                                    <?php 
                                    $gaji_tetap_value = isset($gaji_per_status['tetap']['is_custom']) && $gaji_per_status['tetap']['is_custom'] ? $gaji_per_status['tetap']['gaji_pokok_bulanan'] : '';
                                    $gaji_kontrak_value = isset($gaji_per_status['kontrak']['is_custom']) && $gaji_per_status['kontrak']['is_custom'] ? $gaji_per_status['kontrak']['gaji_pokok_bulanan'] : '';
                                    $gaji_magang_value = isset($gaji_per_status['magang']['is_custom']) && $gaji_per_status['magang']['is_custom'] ? $gaji_per_status['magang']['gaji_pokok_bulanan'] : '';
                                    ?>
                                    
                                    <div class="form-group">
                                        <label for="gaji_tetap_display">
                                            <i class="fas fa-user-tie text-success mr-1"></i>Gaji Karyawan Tetap
                                            <span class="badge badge-secondary">Opsional</span>
                                            <?php if (isset($gaji_per_status['tetap']['is_custom']) && $gaji_per_status['tetap']['is_custom']): ?>
                                                <span class="badge badge-warning"><i class="fas fa-edit"></i> Custom</span>
                                            <?php endif; ?>
                                        </label>
                                        <div class="input-group">
                                            <div class="input-group-prepend"><span class="input-group-text">Rp</span></div>
                                            <input type="text" class="form-control currency-input" id="gaji_tetap_display" placeholder="Kosongkan = 100% dari gaji base" data-target="gaji_tetap" value="<?= $gaji_tetap_value ? number_format($gaji_tetap_value, 0, ',', '.') : '' ?>">
                                            <input type="hidden" name="gaji_tetap" id="gaji_tetap" value="<?= set_value('gaji_tetap', $gaji_tetap_value) ?>">
                                        </div>
                                        <small class="form-text text-muted">Default: <strong id="default_tetap" class="text-success">Rp 0</strong></small>
                                    </div>

                                    <div class="form-group">
                                        <label for="gaji_kontrak_display">
                                            <i class="fas fa-user-clock text-warning mr-1"></i>Gaji Karyawan Kontrak
                                            <span class="badge badge-secondary">Opsional</span>
                                            <?php if (isset($gaji_per_status['kontrak']['is_custom']) && $gaji_per_status['kontrak']['is_custom']): ?>
                                                <span class="badge badge-warning"><i class="fas fa-edit"></i> Custom</span>
                                            <?php endif; ?>
                                        </label>
                                        <div class="input-group">
                                            <div class="input-group-prepend"><span class="input-group-text">Rp</span></div>
                                            <input type="text" class="form-control currency-input" id="gaji_kontrak_display" placeholder="Kosongkan = 80% dari gaji base" data-target="gaji_kontrak" value="<?= $gaji_kontrak_value ? number_format($gaji_kontrak_value, 0, ',', '.') : '' ?>">
                                            <input type="hidden" name="gaji_kontrak" id="gaji_kontrak" value="<?= set_value('gaji_kontrak', $gaji_kontrak_value) ?>">
                                        </div>
                                        <small class="form-text text-muted">Default: <strong id="default_kontrak" class="text-warning">Rp 0</strong></small>
                                    </div>

                                    <div class="form-group mb-0">
                                        <label for="gaji_magang_display">
                                            <i class="fas fa-user-graduate text-info mr-1"></i>Gaji Karyawan Magang
                                            <span class="badge badge-secondary">Opsional</span>
                                            <?php if (isset($gaji_per_status['magang']['is_custom']) && $gaji_per_status['magang']['is_custom']): ?>
                                                <span class="badge badge-warning"><i class="fas fa-edit"></i> Custom</span>
                                            <?php endif; ?>
                                        </label>
                                        <div class="input-group">
                                            <div class="input-group-prepend"><span class="input-group-text">Rp</span></div>
                                            <input type="text" class="form-control currency-input" id="gaji_magang_display" placeholder="Kosongkan = 60% dari gaji base" data-target="gaji_magang" value="<?= $gaji_magang_value ? number_format($gaji_magang_value, 0, ',', '.') : '' ?>">
                                            <input type="hidden" name="gaji_magang" id="gaji_magang" value="<?= set_value('gaji_magang', $gaji_magang_value) ?>">
                                        </div>
                                        <small class="form-text text-muted">Default: <strong id="default_magang" class="text-info">Rp 0</strong></small>
                                    </div>

                                </div>
                            </div>

                            <!-- Preview Gaji -->
                            <div class="card card-outline card-secondary">
                                <div class="card-header py-2">
                                    <h6 class="card-title mb-0"><i class="fas fa-eye mr-1"></i>Preview Gaji yang Akan Disimpan</h6>
                                </div>
                                <div class="card-body p-0">
                                    <table class="table table-sm table-striped mb-0">
                                        <thead class="thead-light">
                                            <tr><th>Status</th><th class="text-right">Gaji/Bulan</th><th class="text-right">Gaji/Hari</th></tr>
                                        </thead>
                                        <tbody>
                                            <tr>
                                                <td><i class="fas fa-user-tie text-success mr-1"></i>Tetap</td>
                                                <td class="text-right"><strong id="preview_tetap_bulanan">Rp <?= number_format($gaji_per_status['tetap']['gaji_pokok_bulanan'] ?? 0, 0, ',', '.') ?></strong></td>
                                                <td class="text-right"><span id="preview_tetap_harian" class="text-muted">Rp <?= number_format($gaji_per_status['tetap']['gaji_pokok_harian'] ?? 0, 0, ',', '.') ?></span></td>
                                            </tr>
                                            <tr>
                                                <td><i class="fas fa-user-clock text-warning mr-1"></i>Kontrak</td>
                                                <td class="text-right"><strong id="preview_kontrak_bulanan" class="text-warning">Rp <?= number_format($gaji_per_status['kontrak']['gaji_pokok_bulanan'] ?? 0, 0, ',', '.') ?></strong></td>
                                                <td class="text-right"><span id="preview_kontrak_harian" class="text-muted">Rp <?= number_format($gaji_per_status['kontrak']['gaji_pokok_harian'] ?? 0, 0, ',', '.') ?></span></td>
                                            </tr>
                                            <tr>
                                                <td><i class="fas fa-user-graduate text-info mr-1"></i>Magang</td>
                                                <td class="text-right"><strong id="preview_magang_bulanan" class="text-info">Rp <?= number_format($gaji_per_status['magang']['gaji_pokok_bulanan'] ?? 0, 0, ',', '.') ?></strong></td>
                                                <td class="text-right"><span id="preview_magang_harian" class="text-muted">Rp <?= number_format($gaji_per_status['magang']['gaji_pokok_harian'] ?? 0, 0, ',', '.') ?></span></td>
                                            </tr>
                                        </tbody>
                                        <tfoot class="bg-light">
                                            <tr><td colspan="3"><small><i class="fas fa-gas-pump mr-1"></i>Tarif Bensin: <strong id="preview_bensin">Rp <?= number_format($divisi->uang_bensin_per_km ?? 0, 0, ',', '.') ?>/km</strong></small></td></tr>
                                        </tfoot>
                                    </table>
                                </div>
                            </div>

                        </div>
                    </div>

                    <!-- Info Box -->
                    <div class="callout callout-warning mt-3">
                        <h6><i class="fas fa-exclamation-triangle mr-1"></i>Perhatian:</h6>
                        <div class="row">
                            <div class="col-md-6">
                                <ul class="mb-0 small">
                                    <li>Perubahan <strong>Gaji Base</strong> akan mempengaruhi perhitungan default untuk semua status karyawan</li>
                                    <li>Field bertanda <span class="text-danger">*</span> wajib diisi</li>
                                    <li><strong>Gaji Pokok Harian</strong> adalah <code>GENERATED COLUMN</code></li>
                                </ul>
                            </div>
                            <div class="col-md-6">
                                <ul class="mb-0 small">
                                    <li>Jika mengubah status menjadi <strong>Non-Aktif</strong>, divisi tidak akan muncul di dropdown</li>
                                    <li>Data karyawan yang sudah ada <strong>tetap tersimpan</strong></li>
                                    <li><strong>Uang Bersih Alat</strong> dikelola per lapak, bukan per divisi</li>
                                </ul>
                            </div>
                        </div>
                    </div>

                </div>

                <div class="card-footer bg-light">
                    <div class="d-flex justify-content-between align-items-center">
                        <small class="text-muted">
                            <i class="fas fa-clock mr-1"></i>Terakhir diupdate: <?= isset($divisi->updated_at) && $divisi->updated_at ? date('d/m/Y H:i', strtotime($divisi->updated_at)) : '-' ?>
                        </small>
                        <div>
                            <a href="<?= site_url('divisi') ?>" class="btn btn-secondary"><i class="fas fa-times mr-1"></i>Batal</a>
                            <button type="button" class="btn btn-info" onclick="resetForm()"><i class="fas fa-undo mr-1"></i>Reset Perubahan</button>
                            <button type="submit" class="btn btn-warning" id="btnSubmit"><i class="fas fa-save mr-1"></i>Update Divisi</button>
                        </div>
                    </div>
                </div>
            </form>
        </div>

    </div>
</section>

<!-- External JavaScript -->
<script src="<?= base_url('assets/js/custom/divisi/edit.js') ?>"></script>

<!-- Configuration Script (set original values from PHP) -->
<script>
<?php
// Prepare original values for reset functionality
$gaji_tetap_orig = isset($gaji_per_status['tetap']['is_custom']) && $gaji_per_status['tetap']['is_custom'] ? $gaji_per_status['tetap']['gaji_pokok_bulanan'] : 0;
$gaji_kontrak_orig = isset($gaji_per_status['kontrak']['is_custom']) && $gaji_per_status['kontrak']['is_custom'] ? $gaji_per_status['kontrak']['gaji_pokok_bulanan'] : 0;
$gaji_magang_orig = isset($gaji_per_status['magang']['is_custom']) && $gaji_per_status['magang']['is_custom'] ? $gaji_per_status['magang']['gaji_pokok_bulanan'] : 0;

// Safely encode strings for JavaScript (handles newlines, quotes, special chars)
$safe_kode = json_encode($divisi->kode_divisi ?? '');
$safe_nama = json_encode($divisi->nama_divisi ?? '');
$safe_deskripsi = json_encode($divisi->deskripsi ?? '');
?>
// Set original values for reset functionality
if (typeof setOriginalValues === 'function') {
    setOriginalValues({
        kode_divisi: <?= $safe_kode ?>,
        nama_divisi: <?= $safe_nama ?>,
        deskripsi: <?= $safe_deskripsi ?>,
        is_active: '<?= $divisi->is_active ?>',
        gaji_pokok_bulanan: <?= $divisi->gaji_pokok_bulanan ?? 0 ?>,
        uang_bensin_per_km: <?= $divisi->uang_bensin_per_km ?? 0 ?>,
        gaji_tetap: <?= $gaji_tetap_orig ?>,
        gaji_kontrak: <?= $gaji_kontrak_orig ?>,
        gaji_magang: <?= $gaji_magang_orig ?>
    });
}
</script>