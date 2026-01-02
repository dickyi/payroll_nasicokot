<!-- 
/**
 * View: Tambah Target Bonus
 * 
 * @version 2.0 - External CSS & JS
 * @update  26 Desember 2025
 */
-->

<!-- External CSS -->
<link rel="stylesheet" href="<?= base_url('assets/css/custom/target_bonus/add.css') ?>">

<!-- Begin Page Content -->
<div class="container-fluid">

    <!-- Page Heading -->
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800"><i class="fas fa-plus-circle text-primary"></i> Tambah Target Bonus</h1>
        <a href="<?= base_url('target_bonus') ?>" class="btn btn-secondary btn-sm shadow-sm"><i class="fas fa-arrow-left fa-sm text-white-50"></i> Kembali</a>
    </div>

    <!-- Form Card -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Form Tambah Target Bonus</h6>
        </div>
        <div class="card-body">
            <?= form_open('target_bonus/add', ['class' => 'needs-validation', 'novalidate' => '', 'id' => 'formTargetBonus']) ?>
            
            <div class="row">
                <div class="col-md-6">
                    <!-- Nama Target -->
                    <div class="form-group">
                        <label for="nama_target">Nama Target <span class="text-danger">*</span></label>
                        <input type="text" class="form-control <?= form_error('nama_target') ? 'is-invalid' : '' ?>" id="nama_target" name="nama_target" value="<?= set_value('nama_target') ?>" placeholder="Contoh: Target Level 1" required>
                        <div class="invalid-feedback"><?= form_error('nama_target') ?></div>
                    </div>

                    <!-- Omset Minimum -->
                    <div class="form-group">
                        <label for="omset_min">Omset Minimum <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <div class="input-group-prepend"><span class="input-group-text">Rp</span></div>
                            <input type="text" class="form-control money-format <?= form_error('omset_min') ? 'is-invalid' : '' ?>" id="omset_min" name="omset_min" value="<?= set_value('omset_min') ?>" placeholder="0" required>
                            <div class="invalid-feedback"><?= form_error('omset_min') ?></div>
                        </div>
                        <small class="text-muted">Batas bawah omset untuk mendapatkan bonus ini</small>
                    </div>

                    <!-- Omset Maximum -->
                    <div class="form-group">
                        <label for="omset_max">Omset Maximum</label>
                        <div class="input-group">
                            <div class="input-group-prepend"><span class="input-group-text">Rp</span></div>
                            <input type="text" class="form-control money-format <?= form_error('omset_max') ? 'is-invalid' : '' ?>" id="omset_max" name="omset_max" value="<?= set_value('omset_max') ?>" placeholder="Kosongkan jika tidak ada batas">
                            <div class="invalid-feedback"><?= form_error('omset_max') ?></div>
                        </div>
                        <small class="text-muted">Kosongkan jika tidak ada batas atas (untuk level tertinggi)</small>
                    </div>
                </div>

                <div class="col-md-6">
                    <!-- Bonus -->
                    <div class="form-group">
                        <label for="bonus">Jumlah Bonus <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <div class="input-group-prepend"><span class="input-group-text">Rp</span></div>
                            <input type="text" class="form-control money-format <?= form_error('bonus') ? 'is-invalid' : '' ?>" id="bonus" name="bonus" value="<?= set_value('bonus') ?>" placeholder="0" required>
                            <div class="invalid-feedback"><?= form_error('bonus') ?></div>
                        </div>
                        <small class="text-muted">Bonus yang didapat jika mencapai target</small>
                    </div>

                    <!-- Target Harian -->
                    <div class="form-group">
                        <label for="target_harian">Target Harian <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="number" class="form-control <?= form_error('target_harian') ? 'is-invalid' : '' ?>" id="target_harian" name="target_harian" value="<?= set_value('target_harian') ?>" placeholder="0" min="0" required>
                            <div class="input-group-append"><span class="input-group-text">pcs/porsi</span></div>
                            <div class="invalid-feedback"><?= form_error('target_harian') ?></div>
                        </div>
                        <small class="text-muted">Jumlah penjualan harian yang harus dicapai</small>
                    </div>

                    <!-- Status -->
                    <div class="form-group">
                        <label>Status</label>
                        <div class="custom-control custom-switch">
                            <input type="checkbox" class="custom-control-input" id="is_active" name="is_active" value="1" checked>
                            <label class="custom-control-label" for="is_active">Aktif</label>
                        </div>
                        <small class="text-muted">Target yang tidak aktif tidak akan diperhitungkan</small>
                    </div>
                </div>
            </div>

            <!-- Preview Card -->
            <div class="card bg-light mb-4">
                <div class="card-body">
                    <h6 class="font-weight-bold text-primary mb-3"><i class="fas fa-eye mr-2"></i>Preview</h6>
                    <div id="preview_content"><p class="text-muted mb-0">Isi form di atas untuk melihat preview</p></div>
                </div>
            </div>

            <hr>

            <div class="form-group mb-0">
                <button type="submit" class="btn btn-primary"><i class="fas fa-save mr-1"></i> Simpan</button>
                <a href="<?= base_url('target_bonus') ?>" class="btn btn-secondary"><i class="fas fa-times mr-1"></i> Batal</a>
            </div>

            <?= form_close() ?>
        </div>
    </div>

</div>
<!-- /.container-fluid -->

<!-- JavaScript Configuration -->
<script>
var TARGET_BONUS_ADD_CONFIG = {
    baseUrl: <?= json_encode(base_url()) ?>
};

if (typeof setTargetBonusAddConfig === 'function') {
    setTargetBonusAddConfig(TARGET_BONUS_ADD_CONFIG);
}
</script>

<!-- External JavaScript -->
<script src="<?= base_url('assets/js/custom/target_bonus/add.js') ?>"></script>