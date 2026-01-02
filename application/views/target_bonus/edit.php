<!-- 
/**
 * View: Edit Target Bonus
 * 
 * @version 2.0 - External CSS & JS
 * @update  26 Desember 2025
 */
-->

<!-- External CSS -->
<link rel="stylesheet" href="<?= base_url('assets/css/custom/target_bonus/edit.css') ?>">

<!-- Main content -->
<section class="content">
    <div class="container-fluid">

        <!-- Button Kembali -->
        <div class="row mb-3">
            <div class="col-12">
                <a href="<?= base_url('target_bonus') ?>" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Kembali</a>
            </div>
        </div>

        <!-- Form Card -->
        <div class="card card-warning">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-edit"></i> Form Edit Target Bonus</h3>
            </div>
            <div class="card-body">
                <?= form_open('target_bonus/edit/' . $target->id, ['class' => 'needs-validation', 'novalidate' => '', 'id' => 'formTargetBonus']) ?>
                
                <div class="row">
                    <div class="col-md-6">
                        <!-- Nama Target -->
                        <div class="form-group">
                            <label for="nama_target">Nama Target <span class="text-danger">*</span></label>
                            <input type="text" class="form-control <?= form_error('nama_target') ? 'is-invalid' : '' ?>" id="nama_target" name="nama_target" value="<?= set_value('nama_target', $target->nama_target) ?>" placeholder="Contoh: Target Level 1" required>
                            <?php if (form_error('nama_target')): ?><div class="invalid-feedback"><?= form_error('nama_target') ?></div><?php endif; ?>
                        </div>

                        <!-- Omset Minimum -->
                        <div class="form-group">
                            <label for="omset_min">Omset Minimum <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <div class="input-group-prepend"><span class="input-group-text">Rp</span></div>
                                <input type="text" class="form-control money-format <?= form_error('omset_min') ? 'is-invalid' : '' ?>" id="omset_min" name="omset_min" value="<?= set_value('omset_min', number_format($target->omset_min, 0, ',', '.')) ?>" placeholder="0" required>
                                <?php if (form_error('omset_min')): ?><div class="invalid-feedback"><?= form_error('omset_min') ?></div><?php endif; ?>
                            </div>
                            <small class="text-muted">Batas bawah omset untuk mendapatkan bonus ini</small>
                        </div>

                        <!-- Omset Maximum -->
                        <div class="form-group">
                            <label for="omset_max">Omset Maximum</label>
                            <div class="input-group">
                                <div class="input-group-prepend"><span class="input-group-text">Rp</span></div>
                                <input type="text" class="form-control money-format <?= form_error('omset_max') ? 'is-invalid' : '' ?>" id="omset_max" name="omset_max" value="<?= set_value('omset_max', $target->omset_max ? number_format($target->omset_max, 0, ',', '.') : '') ?>" placeholder="Kosongkan jika tidak ada batas">
                                <?php if (form_error('omset_max')): ?><div class="invalid-feedback"><?= form_error('omset_max') ?></div><?php endif; ?>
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
                                <input type="text" class="form-control money-format <?= form_error('bonus') ? 'is-invalid' : '' ?>" id="bonus" name="bonus" value="<?= set_value('bonus', number_format($target->bonus, 0, ',', '.')) ?>" placeholder="0" required>
                                <?php if (form_error('bonus')): ?><div class="invalid-feedback"><?= form_error('bonus') ?></div><?php endif; ?>
                            </div>
                            <small class="text-muted">Bonus yang didapat jika mencapai target</small>
                        </div>

                        <!-- Target Harian -->
                        <div class="form-group">
                            <label for="target_harian">Target Harian <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <input type="number" class="form-control <?= form_error('target_harian') ? 'is-invalid' : '' ?>" id="target_harian" name="target_harian" value="<?= set_value('target_harian', $target->target_harian) ?>" placeholder="0" min="0" required>
                                <div class="input-group-append"><span class="input-group-text">pcs/porsi</span></div>
                                <?php if (form_error('target_harian')): ?><div class="invalid-feedback"><?= form_error('target_harian') ?></div><?php endif; ?>
                            </div>
                            <small class="text-muted">Jumlah penjualan harian yang harus dicapai</small>
                        </div>

                        <!-- Status -->
                        <div class="form-group">
                            <label>Status</label>
                            <div class="custom-control custom-switch">
                                <input type="checkbox" class="custom-control-input" id="is_active" name="is_active" value="1" <?= $target->is_active ? 'checked' : '' ?>>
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

                <!-- Info Card -->
                <div class="alert alert-warning">
                    <h5><i class="fas fa-info-circle"></i> Info</h5>
                    <p class="mb-0">Terakhir diubah pada <strong><?= date('d F Y H:i', strtotime($target->updated_at)) ?> WIB</strong></p>
                </div>

                <hr>

                <div class="form-group mb-0">
                    <button type="submit" class="btn btn-warning"><i class="fas fa-save mr-1"></i> Simpan Perubahan</button>
                    <a href="<?= base_url('target_bonus') ?>" class="btn btn-secondary"><i class="fas fa-times mr-1"></i> Batal</a>
                </div>

                <?= form_close() ?>
            </div>
        </div>

    </div>
</section>

<!-- JavaScript Configuration -->
<script>
var TARGET_BONUS_EDIT_CONFIG = {
    baseUrl: <?= json_encode(base_url()) ?>,
    targetId: <?= json_encode($target->id) ?>
};

if (typeof setTargetBonusEditConfig === 'function') {
    setTargetBonusEditConfig(TARGET_BONUS_EDIT_CONFIG);
}
</script>

<!-- External JavaScript -->
<script src="<?= base_url('assets/js/custom/target_bonus/edit.js') ?>"></script>