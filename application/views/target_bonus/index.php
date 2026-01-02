<!-- 
/**
 * View: Index Target Bonus
 * 
 * @version 2.0 - External CSS & JS
 * @update  26 Desember 2025
 */
-->

<!-- External CSS -->
<link rel="stylesheet" href="<?= base_url('assets/css/custom/target_bonus/index.css') ?>">

<!-- Main content -->
<section class="content">
    <div class="container-fluid">

        <!-- Flash Messages -->
        <?php if ($this->session->flashdata('success')): ?>
        <div class="alert alert-success alert-dismissible">
            <button type="button" class="close" data-dismiss="alert" onclick="this.parentElement.style.display='none'">&times;</button>
            <i class="fas fa-check-circle"></i> <?= $this->session->flashdata('success') ?>
        </div>
        <?php endif; ?>
        
        <?php if ($this->session->flashdata('error')): ?>
        <div class="alert alert-danger alert-dismissible">
            <button type="button" class="close" data-dismiss="alert" onclick="this.parentElement.style.display='none'">&times;</button>
            <i class="fas fa-ban"></i> <?= $this->session->flashdata('error') ?>
        </div>
        <?php endif; ?>

        <!-- Button Tambah -->
        <div class="row mb-3">
            <div class="col-12">
                <a href="<?= base_url('target_bonus/add') ?>" class="btn btn-primary"><i class="fas fa-plus"></i> Tambah Target Bonus</a>
            </div>
        </div>

        <!-- Info Card -->
        <div class="row mb-3">
            <div class="col-12">
                <div class="alert alert-info">
                    <h5><i class="fas fa-info-circle"></i> Informasi</h5>
                    <p class="mb-0">Target bonus dihitung berdasarkan <strong>total omset bulanan</strong> yang dihasilkan oleh karyawan penjual. Bonus akan diberikan jika karyawan mencapai target omset dalam satu bulan. Target harian (pcs) adalah acuan jumlah barang yang harus terjual per hari.</p>
                </div>
            </div>
        </div>

        <!-- DataTable Card -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-bullseye"></i> Daftar Target Bonus</h3>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-striped table-hover" id="dataTable">
                        <thead>
                            <tr>
                                <th width="5%" class="text-center">No</th>
                                <th>Nama Target</th>
                                <th class="text-right">Omset Min (Bulanan)</th>
                                <th class="text-right">Omset Max (Bulanan)</th>
                                <th class="text-right">Bonus (Bulanan)</th>
                                <th class="text-center">Target Harian (pcs)</th>
                                <th class="text-center">Status</th>
                                <th width="15%" class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($target_bonus)): ?>
                                <?php $no = 1; foreach ($target_bonus as $row): ?>
                                    <tr>
                                        <td class="text-center"><?= $no++ ?></td>
                                        <td><strong><?= htmlspecialchars($row->nama_target) ?></strong></td>
                                        <td class="text-right"><span class="text-success">Rp <?= number_format($row->omset_min, 0, ',', '.') ?></span></td>
                                        <td class="text-right">
                                            <?php if ($row->omset_max): ?>
                                                <span class="text-danger">Rp <?= number_format($row->omset_max, 0, ',', '.') ?></span>
                                            <?php else: ?>
                                                <span class="text-muted">Tidak terbatas</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-right"><strong class="text-primary">Rp <?= number_format($row->bonus, 0, ',', '.') ?></strong></td>
                                        <td class="text-center"><span class="badge badge-info"><?= $row->target_harian ?> pcs</span></td>
                                        <td class="text-center">
                                            <?php if ($row->is_active): ?>
                                                <span class="badge badge-success"><i class="fas fa-check-circle"></i> Aktif</span>
                                            <?php else: ?>
                                                <span class="badge badge-secondary"><i class="fas fa-times-circle"></i> Nonaktif</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-center">
                                            <div class="btn-group" role="group">
                                                <a href="<?= base_url('target_bonus/detail/' . $row->id) ?>" class="btn btn-info btn-sm" title="Detail"><i class="fas fa-eye"></i></a>
                                                <a href="<?= base_url('target_bonus/edit/' . $row->id) ?>" class="btn btn-warning btn-sm" title="Edit"><i class="fas fa-edit"></i></a>
                                                <button type="button" class="btn btn-<?= $row->is_active ? 'secondary' : 'success' ?> btn-sm" onclick="confirmToggleStatus(<?= $row->id ?>, '<?= htmlspecialchars($row->nama_target, ENT_QUOTES) ?>', <?= $row->is_active ?>)" title="<?= $row->is_active ? 'Nonaktifkan' : 'Aktifkan' ?>"><i class="fas fa-<?= $row->is_active ? 'toggle-off' : 'toggle-on' ?>"></i></button>
                                                <button type="button" class="btn btn-danger btn-sm" onclick="confirmDelete(<?= $row->id ?>, '<?= htmlspecialchars($row->nama_target, ENT_QUOTES) ?>', 'Rp <?= number_format($row->bonus, 0, ',', '.') ?>')" title="Hapus"><i class="fas fa-trash"></i></button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="8" class="text-center text-muted py-4">
                                        <i class="fas fa-inbox fa-3x mb-3"></i>
                                        <p>Belum ada data target bonus</p>
                                        <a href="<?= base_url('target_bonus/add') ?>" class="btn btn-primary btn-sm"><i class="fas fa-plus"></i> Tambah Target Bonus</a>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Kalkulator Bonus Card -->
        <div class="card mt-3">
            <div class="card-header bg-primary">
                <h3 class="card-title text-white"><i class="fas fa-calculator mr-2"></i>Kalkulator Bonus</h3>
            </div>
            <div class="card-body">
                <p class="text-muted small mb-3"><i class="fas fa-info-circle"></i> Masukkan total omset bulanan untuk mengetahui bonus yang akan diterima karyawan.</p>
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="input_omset">Masukkan Total Omset Bulanan</label>
                            <div class="input-group">
                                <div class="input-group-prepend"><span class="input-group-text">Rp</span></div>
                                <input type="text" class="form-control" id="input_omset" placeholder="Contoh: 7500000" onkeypress="return handleEnterKey(event)" oninput="formatOmsetInput(this)">
                                <div class="input-group-append"><button class="btn btn-primary" type="button" onclick="hitungBonus()"><i class="fas fa-search"></i> Hitung</button></div>
                            </div>
                            <small class="form-text text-muted">Masukkan total omset yang dihasilkan dalam satu bulan</small>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div id="hasil_bonus" class="alert alert-light border" style="display: none;">
                            <h5 class="alert-heading mb-3">Hasil Perhitungan:</h5>
                            <div id="bonus_content"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </div>
</section>

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteModal" tabindex="-1" role="dialog" aria-labelledby="deleteModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title" id="deleteModalLabel"><i class="fas fa-exclamation-triangle"></i> Konfirmasi Hapus</h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close" onclick="closeModal('deleteModal')"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="text-center mb-3"><i class="fas fa-trash-alt fa-4x text-danger"></i></div>
                <p class="text-center mb-3">Anda akan menghapus target bonus:</p>
                <div class="alert alert-warning">
                    <table class="w-100">
                        <tr><td width="40%"><strong>Nama Target:</strong></td><td><span id="delete_nama_target" class="font-weight-bold"></span></td></tr>
                        <tr><td><strong>Bonus:</strong></td><td><span id="delete_bonus" class="text-success font-weight-bold"></span></td></tr>
                    </table>
                </div>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle"></i> <strong>Perhatian!</strong>
                    <ul class="mb-0 mt-2 pl-3">
                        <li>Data yang dihapus <strong>tidak dapat dikembalikan</strong></li>
                        <li>Karyawan yang terkait akan kehilangan target bonus ini</li>
                        <li>Perhitungan bonus bulanan akan terpengaruh</li>
                    </ul>
                </div>
            </div>
            <div class="modal-footer justify-content-between">
                <button type="button" class="btn btn-secondary" data-dismiss="modal" onclick="closeModal('deleteModal')"><i class="fas fa-times"></i> Batal</button>
                <a href="#" id="confirmDeleteBtn" class="btn btn-danger"><i class="fas fa-trash"></i> Ya, Hapus Data</a>
            </div>
        </div>
    </div>
</div>

<!-- Toggle Status Confirmation Modal -->
<div class="modal fade" id="toggleStatusModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header" id="toggleStatusHeader">
                <h5 class="modal-title" id="toggleStatusTitle"><i class="fas fa-toggle-on"></i> Konfirmasi Ubah Status</h5>
                <button type="button" class="close" data-dismiss="modal" onclick="closeModal('toggleStatusModal')"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="text-center mb-3"><i class="fas fa-question-circle fa-4x" id="toggleStatusIcon"></i></div>
                <p class="text-center" id="toggleStatusMessage"></p>
                <div class="alert" id="toggleStatusAlert"><strong>Target:</strong> <span id="toggle_nama_target"></span></div>
            </div>
            <div class="modal-footer justify-content-between">
                <button type="button" class="btn btn-secondary" data-dismiss="modal" onclick="closeModal('toggleStatusModal')"><i class="fas fa-times"></i> Batal</button>
                <a href="#" id="confirmToggleBtn" class="btn"><i class="fas fa-check"></i> <span id="toggleBtnText">Ya, Ubah Status</span></a>
            </div>
        </div>
    </div>
</div>

<!-- JavaScript Configuration -->
<script>
var TARGET_BONUS_CONFIG = {
    baseUrl: <?= json_encode(base_url()) ?>,
    deleteUrl: <?= json_encode(base_url('target_bonus/delete/')) ?>,
    toggleStatusUrl: <?= json_encode(base_url('target_bonus/toggle_status/')) ?>,
    calculateBonusUrl: <?= json_encode(base_url('target_bonus/calculate_bonus')) ?>,
    csrfName: <?= json_encode($this->security->get_csrf_token_name()) ?>,
    csrfHash: <?= json_encode($this->security->get_csrf_hash()) ?>
};

if (typeof setTargetBonusConfig === 'function') {
    setTargetBonusConfig(TARGET_BONUS_CONFIG);
}
</script>

<!-- External JavaScript -->
<script src="<?= base_url('assets/js/custom/target_bonus/index.js') ?>"></script>