<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<!-- ============================================
     FILE: application/views/lapak/omset_edit.php
     VERSION: 2.1 - External CSS & JS
     ============================================ -->

<!-- External CSS -->
<link rel="stylesheet" href="<?= base_url('assets/css/custom/lapak/omset_edit.css') ?>">

<?php
// Initialize variables with default values
if (!isset($omset) || !is_object($omset)) {
    echo '<div class="alert alert-danger">Data omset tidak ditemukan!</div>';
    return;
}
if (!isset($karyawan_list) || !is_array($karyawan_list)) $karyawan_list = [];
if (!isset($lapak_list) || !is_array($lapak_list)) $lapak_list = [];
if (!isset($cuaca_list) || !is_array($cuaca_list)) $cuaca_list = ['cerah' => 'Cerah', 'mendung' => 'Mendung', 'hujan' => 'Hujan'];

// Cuaca icons mapping
$cuaca_icons = ['cerah' => ['sun', 'warning', 'Cerah'], 'mendung' => ['cloud', 'secondary', 'Mendung'], 'berawan' => ['cloud', 'secondary', 'Berawan'], 'hujan' => ['cloud-rain', 'info', 'Hujan'], 'hujan_lebat' => ['cloud-showers-heavy', 'primary', 'Hujan Lebat']];

// Ensure omset properties have defaults
$omset->omset_harian = $omset->omset_harian ?? 0;
$omset->jumlah_porsi = $omset->jumlah_porsi ?? 0;
$omset->modal_harian = $omset->modal_harian ?? 0;
$omset->laba_kotor = $omset->laba_kotor ?? ($omset->omset_harian - $omset->modal_harian);
$omset->cuaca = $omset->cuaca ?? '';
$omset->catatan = $omset->catatan ?? ($omset->keterangan ?? '');
$omset->tanggal = $omset->tanggal ?? date('Y-m-d');
$omset->nama_lapak = $omset->nama_lapak ?? '-';
$omset->kode_lapak = $omset->kode_lapak ?? '-';
$omset->nama_lengkap = $omset->nama_lengkap ?? '-';
$omset->nik = $omset->nik ?? '';
$omset->karyawan_id = $omset->karyawan_id ?? null;

// Day names
$hari = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
$tanggal_obj = new DateTime($omset->tanggal);
?>

<!-- Main content -->
<section class="content">
    <div class="container-fluid">

        <!-- Alert Messages -->
        <?php if ($this->session->flashdata('success')): ?>
        <div class="alert alert-success alert-dismissible fade show"><button type="button" class="close" data-dismiss="alert">&times;</button><i class="fas fa-check-circle mr-2"></i><?= $this->session->flashdata('success') ?></div>
        <?php endif; ?>
        <?php if ($this->session->flashdata('error')): ?>
        <div class="alert alert-danger alert-dismissible fade show"><button type="button" class="close" data-dismiss="alert">&times;</button><i class="fas fa-exclamation-circle mr-2"></i><?= $this->session->flashdata('error') ?></div>
        <?php endif; ?>
        <?php if ($this->session->flashdata('warning')): ?>
        <div class="alert alert-warning alert-dismissible fade show"><button type="button" class="close" data-dismiss="alert">&times;</button><i class="fas fa-exclamation-triangle mr-2"></i><?= $this->session->flashdata('warning') ?></div>
        <?php endif; ?>

        <div class="row">
            <div class="col-lg-8 offset-lg-2">
                
                <!-- Current Data Header -->
                <div class="card card-widget widget-user-2 mb-4">
                    <div class="widget-user-header bg-gradient-success">
                        <div class="d-flex align-items-center">
                            <div class="icon-circle bg-white text-success mr-3"><i class="fas fa-receipt fa-2x"></i></div>
                            <div class="text-white">
                                <h4 class="mb-1">Edit Data Omset</h4>
                                <p class="mb-0"><?= $hari[$tanggal_obj->format('w')] . ', ' . $tanggal_obj->format('d/m/Y') ?></p>
                            </div>
                            <div class="ml-auto text-right text-white">
                                <h3 class="mb-0">Rp <?= number_format($omset->omset_harian, 0, ',', '.') ?></h3>
                                <small><?= number_format($omset->jumlah_porsi) ?> porsi</small>
                            </div>
                        </div>
                    </div>
                    <div class="card-footer bg-light">
                        <div class="row text-center">
                            <div class="col-4 border-right"><span class="text-muted d-block small">Lapak</span><strong><?= htmlspecialchars($omset->nama_lapak) ?></strong><br><small class="badge badge-secondary"><?= htmlspecialchars($omset->kode_lapak) ?></small></div>
                            <div class="col-4 border-right"><span class="text-muted d-block small">Karyawan</span><strong><?= htmlspecialchars($omset->nama_lengkap) ?></strong><?php if (!empty($omset->nik)): ?><br><small class="text-muted"><?= htmlspecialchars($omset->nik) ?></small><?php endif; ?></div>
                            <div class="col-4"><span class="text-muted d-block small">Laba Kotor</span><strong class="text-<?= $omset->laba_kotor >= 0 ? 'success' : 'danger' ?>">Rp <?= number_format($omset->laba_kotor, 0, ',', '.') ?></strong></div>
                        </div>
                    </div>
                </div>

                <!-- Form Card -->
                <div class="card card-success card-outline">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-edit mr-2"></i>Form Edit Omset</h3>
                        <div class="card-tools"><a href="<?= base_url('lapak/omset') ?>" class="btn btn-tool" data-toggle="tooltip" title="Kembali ke daftar"><i class="fas fa-arrow-left"></i></a></div>
                    </div>

                    <form action="<?= base_url('lapak/omset_edit/' . $omset->id) ?>" method="post" id="formOmset">
                        <input type="hidden" name="<?= $this->security->get_csrf_token_name() ?>" value="<?= $this->security->get_csrf_hash() ?>">

                        <div class="card-body">
                            
                            <?php if (validation_errors()): ?>
                            <div class="alert alert-danger alert-dismissible fade show"><button type="button" class="close" data-dismiss="alert">&times;</button><h6><i class="fas fa-exclamation-triangle mr-1"></i>Terjadi Kesalahan:</h6><?= validation_errors('<small class="d-block">• ', '</small>') ?></div>
                            <?php endif; ?>

                            <!-- Row 1: Tanggal, Lapak, Karyawan -->
                            <div class="row">
                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label><i class="fas fa-calendar-day mr-1 text-success"></i>Tanggal</label>
                                        <div class="form-control bg-light"><?= $hari[$tanggal_obj->format('w')] . ', ' . $tanggal_obj->format('d/m/Y') ?></div>
                                        <small class="text-muted"><i class="fas fa-lock mr-1"></i>Tidak dapat diubah</small>
                                    </div>
                                </div>
                                <div class="col-md-5">
                                    <div class="form-group">
                                        <label><i class="fas fa-store mr-1 text-success"></i>Lapak</label>
                                        <div class="form-control bg-light"><strong><?= htmlspecialchars($omset->kode_lapak) ?></strong> - <?= htmlspecialchars($omset->nama_lapak) ?></div>
                                        <small class="text-muted"><i class="fas fa-lock mr-1"></i>Tidak dapat diubah</small>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="karyawan_id"><i class="fas fa-user mr-1 text-success"></i>Karyawan</label>
                                        <select name="karyawan_id" id="karyawan_id" class="form-control select2 <?= form_error('karyawan_id') ? 'is-invalid' : '' ?>" style="width: 100%;">
                                            <option value="">-- Pilih Karyawan --</option>
                                            <?php foreach ($karyawan_list as $k): ?><option value="<?= $k->id ?>" <?= set_select('karyawan_id', $k->id, ($omset->karyawan_id == $k->id)) ?>><?= $k->nik ?? '' ?> - <?= htmlspecialchars($k->nama_lengkap ?? '') ?></option><?php endforeach; ?>
                                        </select>
                                        <?php if (form_error('karyawan_id')): ?><div class="invalid-feedback d-block"><?= form_error('karyawan_id') ?></div><?php endif; ?>
                                    </div>
                                </div>
                            </div>

                            <hr>

                            <!-- Row 2: Omset, Porsi, Modal -->
                            <div class="row">
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="omset_harian"><i class="fas fa-money-bill-wave mr-1 text-success"></i>Omset Harian <span class="text-danger">*</span></label>
                                        <div class="input-group"><div class="input-group-prepend"><span class="input-group-text">Rp</span></div><input type="text" name="omset_harian" id="omset_harian" class="form-control currency-input text-right <?= form_error('omset_harian') ? 'is-invalid' : '' ?>" value="<?= set_value('omset_harian', number_format($omset->omset_harian, 0, '', '')) ?>" required placeholder="0"></div>
                                        <?php if (form_error('omset_harian')): ?><div class="invalid-feedback d-block"><?= form_error('omset_harian') ?></div><?php endif; ?>
                                        <small class="text-muted"><i class="fas fa-history mr-1"></i>Sebelumnya: Rp <?= number_format($omset->omset_harian, 0, ',', '.') ?></small>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="jumlah_porsi"><i class="fas fa-utensils mr-1 text-success"></i>Jumlah Porsi</label>
                                        <div class="input-group"><input type="number" name="jumlah_porsi" id="jumlah_porsi" class="form-control <?= form_error('jumlah_porsi') ? 'is-invalid' : '' ?>" value="<?= set_value('jumlah_porsi', $omset->jumlah_porsi) ?>" min="0" placeholder="0"><div class="input-group-append"><span class="input-group-text">porsi</span></div></div>
                                        <?php if (form_error('jumlah_porsi')): ?><div class="invalid-feedback d-block"><?= form_error('jumlah_porsi') ?></div><?php endif; ?>
                                        <small class="text-muted"><i class="fas fa-history mr-1"></i>Sebelumnya: <?= number_format($omset->jumlah_porsi) ?> porsi</small>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="modal_harian"><i class="fas fa-coins mr-1 text-warning"></i>Modal Harian</label>
                                        <div class="input-group"><div class="input-group-prepend"><span class="input-group-text">Rp</span></div><input type="text" name="modal_harian" id="modal_harian" class="form-control currency-input text-right" value="<?= set_value('modal_harian', number_format($omset->modal_harian, 0, '', '')) ?>" placeholder="0"></div>
                                        <small class="text-muted"><i class="fas fa-history mr-1"></i>Sebelumnya: Rp <?= number_format($omset->modal_harian, 0, ',', '.') ?></small>
                                    </div>
                                </div>
                            </div>

                            <!-- Laba Kotor Preview -->
                            <div class="alert alert-light border">
                                <div class="row align-items-center">
                                    <div class="col-md-6"><i class="fas fa-calculator mr-2 text-primary"></i><strong>Laba Kotor (Otomatis):</strong><span class="text-muted ml-2">Omset - Modal</span></div>
                                    <div class="col-md-3 text-center"><small class="text-muted d-block">Sebelumnya</small><span class="text-<?= $omset->laba_kotor >= 0 ? 'success' : 'danger' ?>">Rp <?= number_format($omset->laba_kotor, 0, ',', '.') ?></span></div>
                                    <div class="col-md-3 text-right"><small class="text-muted d-block">Laba Baru</small><h5 class="mb-0 text-success" id="labaKotorPreview">Rp 0</h5></div>
                                </div>
                            </div>

                            <hr>

                            <!-- Cuaca -->
                            <div class="form-group">
                                <label><i class="fas fa-cloud-sun mr-1 text-info"></i>Kondisi Cuaca</label>
                                <div class="row">
                                    <?php 
                                    $cuaca_count = count($cuaca_list);
                                    $col_class = $cuaca_count <= 3 ? 'col-md-4' : 'col-md-3';
                                    foreach ($cuaca_list as $cuaca_key => $cuaca_label): 
                                        $icon_config = $cuaca_icons[$cuaca_key] ?? ['question', 'muted', $cuaca_label];
                                        $is_selected = ($omset->cuaca == $cuaca_key);
                                    ?>
                                    <div class="<?= $col_class ?> col-6 mb-2">
                                        <div class="custom-control custom-radio">
                                            <input type="radio" id="cuaca_<?= $cuaca_key ?>" name="cuaca" value="<?= $cuaca_key ?>" class="custom-control-input" <?= set_radio('cuaca', $cuaca_key, $is_selected) ?>>
                                            <label class="custom-control-label cuaca-label" for="cuaca_<?= $cuaca_key ?>"><i class="fas fa-<?= $icon_config[0] ?> fa-2x text-<?= $icon_config[1] ?> mb-2"></i><span class="d-block"><?= htmlspecialchars($cuaca_label) ?></span></label>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                                <?php if (!empty($omset->cuaca)): ?><small class="text-muted"><i class="fas fa-history mr-1"></i>Sebelumnya: <?= htmlspecialchars($cuaca_list[$omset->cuaca] ?? ucfirst(str_replace('_', ' ', $omset->cuaca))) ?></small><?php endif; ?>
                            </div>

                            <hr>

                            <!-- Catatan -->
                            <div class="form-group">
                                <label for="catatan"><i class="fas fa-sticky-note mr-1 text-secondary"></i>Catatan</label>
                                <textarea name="catatan" id="catatan" class="form-control" rows="3" placeholder="Catatan tambahan..."><?= set_value('catatan', $omset->catatan) ?></textarea>
                                <?php if (!empty($omset->catatan)): ?><small class="text-muted"><i class="fas fa-history mr-1"></i>Catatan sebelumnya tersimpan</small><?php endif; ?>
                            </div>

                        </div>

                        <!-- Card Footer -->
                        <div class="card-footer">
                            <div class="row align-items-center">
                                <div class="col-md-8">
                                    <button type="submit" class="btn btn-success btn-lg" id="btnSubmit"><i class="fas fa-save mr-2"></i>Update Omset</button>
                                    <a href="<?= base_url('lapak/omset') ?>" class="btn btn-secondary btn-lg ml-2"><i class="fas fa-times mr-2"></i>Batal</a>
                                </div>
                                <div class="col-md-4 text-right"><small class="text-muted"><kbd>Ctrl</kbd>+<kbd>S</kbd> untuk simpan cepat</small></div>
                            </div>
                        </div>

                    </form>
                </div>

                <!-- Quick Actions (Super Admin Only) -->
                <?php if ($this->session->userdata('role') == 'super_admin'): ?>
                <div class="card card-outline card-danger collapsed-card">
                    <div class="card-header"><h3 class="card-title"><i class="fas fa-exclamation-triangle mr-2"></i>Danger Zone</h3><div class="card-tools"><button type="button" class="btn btn-tool" data-card-widget="collapse"><i class="fas fa-plus"></i></button></div></div>
                    <div class="card-body"><p class="text-muted small">Tindakan di bawah ini bersifat permanen dan tidak dapat dibatalkan.</p><button type="button" class="btn btn-danger btn-block" onclick="hapusOmset(<?= $omset->id ?>, '<?= $tanggal_obj->format('d/m/Y') ?>', '<?= htmlspecialchars($omset->nama_lapak, ENT_QUOTES) ?>')"><i class="fas fa-trash mr-2"></i>Hapus Data Omset Ini</button></div>
                </div>
                <?php endif; ?>

                <!-- Change Comparison Card -->
                <div class="card card-outline card-info collapsed-card">
                    <div class="card-header"><h3 class="card-title"><i class="fas fa-exchange-alt mr-2"></i>Perbandingan Perubahan</h3><div class="card-tools"><button type="button" class="btn btn-tool" data-card-widget="collapse"><i class="fas fa-plus"></i></button></div></div>
                    <div class="card-body p-0">
                        <table class="table table-sm table-striped mb-0">
                            <thead class="bg-light"><tr><th>Field</th><th class="text-right">Nilai Lama</th><th class="text-right">Nilai Baru</th><th class="text-center">Selisih</th></tr></thead>
                            <tbody>
                                <tr><td>Omset Harian</td><td class="text-right" id="oldOmset">Rp <?= number_format($omset->omset_harian, 0, ',', '.') ?></td><td class="text-right" id="newOmset">Rp 0</td><td class="text-center" id="diffOmset">-</td></tr>
                                <tr><td>Jumlah Porsi</td><td class="text-right" id="oldPorsi"><?= number_format($omset->jumlah_porsi) ?></td><td class="text-right" id="newPorsi">0</td><td class="text-center" id="diffPorsi">-</td></tr>
                                <tr><td>Modal Harian</td><td class="text-right" id="oldModal">Rp <?= number_format($omset->modal_harian, 0, ',', '.') ?></td><td class="text-right" id="newModal">Rp 0</td><td class="text-center" id="diffModal">-</td></tr>
                                <tr class="table-primary"><td><strong>Laba Kotor</strong></td><td class="text-right" id="oldLaba">Rp <?= number_format($omset->laba_kotor, 0, ',', '.') ?></td><td class="text-right" id="newLaba">Rp 0</td><td class="text-center" id="diffLaba">-</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Timestamps Card -->
                <div class="card bg-light">
                    <div class="card-body py-2">
                        <div class="row">
                            <div class="col-md-6"><small class="text-muted"><i class="fas fa-plus-circle mr-1"></i>Dibuat: <?= isset($omset->created_at) && $omset->created_at ? date('d M Y, H:i', strtotime($omset->created_at)) : '-' ?></small></div>
                            <div class="col-md-6 text-md-right"><small class="text-muted"><i class="fas fa-edit mr-1"></i>Diupdate: <?= isset($omset->updated_at) && $omset->updated_at ? date('d M Y, H:i', strtotime($omset->updated_at)) : '-' ?></small></div>
                        </div>
                    </div>
                </div>

            </div>
        </div>

    </div>
</section>

<!-- External JavaScript -->
<script src="<?= base_url('assets/js/custom/lapak/omset_edit.js') ?>"></script>

<!-- Configuration Script -->
<script>
if (typeof setOmsetEditConfig === 'function') {
    setOmsetEditConfig({
        baseUrl: <?= json_encode(base_url()) ?>,
        csrfName: <?= json_encode($this->security->get_csrf_token_name()) ?>,
        csrfHash: <?= json_encode($this->security->get_csrf_hash()) ?>,
        omsetId: <?= json_encode($omset->id) ?>,
        originalValues: {
            omset: <?= (int)$omset->omset_harian ?>,
            porsi: <?= (int)$omset->jumlah_porsi ?>,
            modal: <?= (int)$omset->modal_harian ?>,
            laba: <?= (int)$omset->laba_kotor ?>
        }
    });
}
</script>