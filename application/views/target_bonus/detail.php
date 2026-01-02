<!-- 
/**
 * View: Detail Target Bonus
 * 
 * @version 2.0 - External CSS & JS
 * @update  26 Desember 2025
 */
-->

<!-- External CSS -->
<link rel="stylesheet" href="<?= base_url('assets/css/custom/target_bonus/detail.css') ?>">

<!-- Begin Page Content -->
<div class="container-fluid">

    <!-- Page Heading -->
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800"><i class="fas fa-bullseye text-primary"></i> Detail Target Bonus</h1>
        <div>
            <a href="<?= base_url('target_bonus/edit/' . $target->id) ?>" class="btn btn-warning btn-sm shadow-sm"><i class="fas fa-edit fa-sm text-white-50"></i> Edit</a>
            <a href="<?= base_url('target_bonus') ?>" class="btn btn-secondary btn-sm shadow-sm"><i class="fas fa-arrow-left fa-sm text-white-50"></i> Kembali</a>
        </div>
    </div>

    <div class="row">
        <!-- Detail Card -->
        <div class="col-lg-8">
            <div class="card shadow mb-4">
                <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                    <h6 class="m-0 font-weight-bold text-primary"><?= htmlspecialchars($target->nama_target) ?></h6>
                    <?php if ($target->is_active): ?>
                        <span class="badge badge-success badge-pill"><i class="fas fa-check-circle"></i> Aktif</span>
                    <?php else: ?>
                        <span class="badge badge-secondary badge-pill"><i class="fas fa-times-circle"></i> Nonaktif</span>
                    <?php endif; ?>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <table class="table table-borderless">
                                <tr><td width="40%"><strong>ID</strong></td><td>: <?= $target->id ?></td></tr>
                                <tr><td><strong>Nama Target</strong></td><td>: <?= htmlspecialchars($target->nama_target) ?></td></tr>
                                <tr><td><strong>Omset Minimum</strong></td><td>: <span class="text-success font-weight-bold">Rp <?= number_format($target->omset_min, 0, ',', '.') ?></span></td></tr>
                                <tr>
                                    <td><strong>Omset Maximum</strong></td>
                                    <td>: 
                                        <?php if ($target->omset_max): ?>
                                            <span class="text-danger font-weight-bold">Rp <?= number_format($target->omset_max, 0, ',', '.') ?></span>
                                        <?php else: ?>
                                            <span class="text-muted">Tidak terbatas</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            </table>
                        </div>
                        <div class="col-md-6">
                            <table class="table table-borderless">
                                <tr><td width="40%"><strong>Bonus</strong></td><td>: <span class="text-primary font-weight-bold h5">Rp <?= number_format($target->bonus, 0, ',', '.') ?></span></td></tr>
                                <tr><td><strong>Target Harian</strong></td><td>: <span class="badge badge-info badge-pill"><?= $target->target_harian ?> pcs/porsi</span></td></tr>
                                <tr><td><strong>Dibuat</strong></td><td>: <?= date('d F Y H:i', strtotime($target->created_at)) ?></td></tr>
                                <tr><td><strong>Diperbarui</strong></td><td>: <?= date('d F Y H:i', strtotime($target->updated_at)) ?></td></tr>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Info Card -->
        <div class="col-lg-4">
            <!-- Visual Range Card -->
            <div class="card shadow mb-4 border-left-primary">
                <div class="card-body text-center">
                    <h6 class="font-weight-bold text-primary mb-3">Range Omset</h6>
                    <div class="progress mb-3" style="height: 25px;">
                        <div class="progress-bar bg-success" role="progressbar" style="width: 100%">
                            Rp <?= number_format($target->omset_min, 0, ',', '.') ?> - <?= $target->omset_max ? 'Rp ' . number_format($target->omset_max, 0, ',', '.') : '∞' ?>
                        </div>
                    </div>
                    <hr>
                    <div class="row text-center">
                        <div class="col-6">
                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">Minimum</div>
                            <div class="h6 mb-0 font-weight-bold text-gray-800">Rp <?= number_format($target->omset_min, 0, ',', '.') ?></div>
                        </div>
                        <div class="col-6">
                            <div class="text-xs font-weight-bold text-danger text-uppercase mb-1">Maximum</div>
                            <div class="h6 mb-0 font-weight-bold text-gray-800"><?= $target->omset_max ? 'Rp ' . number_format($target->omset_max, 0, ',', '.') : '∞' ?></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Bonus Highlight Card -->
            <div class="card shadow mb-4 bg-gradient-primary text-white">
                <div class="card-body text-center">
                    <i class="fas fa-gift fa-3x mb-3 opacity-50"></i>
                    <h4 class="font-weight-bold">BONUS</h4>
                    <h2 class="font-weight-bold mb-0">Rp <?= number_format($target->bonus, 0, ',', '.') ?></h2>
                </div>
            </div>

            <!-- Target Harian Card -->
            <div class="card shadow mb-4 border-left-info">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-info text-uppercase mb-1">Target Harian</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?= $target->target_harian ?> pcs/porsi</div>
                        </div>
                        <div class="col-auto"><i class="fas fa-utensils fa-2x text-gray-300"></i></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Action Buttons -->
    <div class="card shadow mb-4">
        <div class="card-body">
            <div class="d-flex justify-content-between">
                <div>
                    <a href="<?= base_url('target_bonus/edit/' . $target->id) ?>" class="btn btn-warning"><i class="fas fa-edit mr-1"></i> Edit Target</a>
                    <a href="<?= base_url('target_bonus/toggle_status/' . $target->id) ?>" id="btnToggleStatus" class="btn btn-<?= $target->is_active ? 'secondary' : 'success' ?>"><i class="fas fa-<?= $target->is_active ? 'toggle-off' : 'toggle-on' ?> mr-1"></i> <?= $target->is_active ? 'Nonaktifkan' : 'Aktifkan' ?></a>
                </div>
                <div>
                    <a href="<?= base_url('target_bonus/delete/' . $target->id) ?>" id="btnDelete" class="btn btn-danger"><i class="fas fa-trash mr-1"></i> Hapus</a>
                </div>
            </div>
        </div>
    </div>

</div>
<!-- /.container-fluid -->

<!-- JavaScript Configuration -->
<script>
var TARGET_BONUS_DETAIL_CONFIG = {
    baseUrl: <?= json_encode(base_url()) ?>,
    targetId: <?= json_encode($target->id) ?>,
    targetName: <?= json_encode($target->nama_target) ?>,
    isActive: <?= json_encode((bool)$target->is_active) ?>,
    toggleStatusUrl: <?= json_encode(base_url('target_bonus/toggle_status/' . $target->id)) ?>,
    deleteUrl: <?= json_encode(base_url('target_bonus/delete/' . $target->id)) ?>
};

if (typeof setTargetBonusDetailConfig === 'function') {
    setTargetBonusDetailConfig(TARGET_BONUS_DETAIL_CONFIG);
}
</script>

<!-- External JavaScript -->
<script src="<?= base_url('assets/js/custom/target_bonus/detail.js') ?>"></script>