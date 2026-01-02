<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<!-- ============================================
     FILE: application/views/lapak/omset_input.php
     VERSION: 2.1 - External CSS & JS
     ============================================ -->

<!-- External CSS -->
<link rel="stylesheet" href="<?= base_url('assets/css/custom/lapak/omset_input.css') ?>">

<?php
// Initialize variables with default values
if (!isset($lapak_list) || !is_array($lapak_list)) $lapak_list = [];
if (!isset($karyawan_list) || !is_array($karyawan_list)) $karyawan_list = [];
if (!isset($cuaca_list) || !is_array($cuaca_list)) $cuaca_list = ['cerah' => 'Cerah', 'mendung' => 'Mendung', 'hujan' => 'Hujan'];
if (!isset($selected_lapak)) $selected_lapak = null;
if (!isset($tanggal)) $tanggal = date('Y-m-d');
if (!isset($is_libur_massal)) $is_libur_massal = null;
if (!isset($omset_terakhir) || !is_array($omset_terakhir)) $omset_terakhir = [];

// Cuaca icons mapping
$cuaca_icons = [
    'cerah' => ['sun', 'warning', 'Cerah'],
    'mendung' => ['cloud', 'secondary', 'Mendung'],
    'berawan' => ['cloud', 'secondary', 'Berawan'],
    'hujan' => ['cloud-rain', 'info', 'Hujan'],
    'hujan_lebat' => ['cloud-showers-heavy', 'primary', 'Hujan Lebat']
];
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

        <!-- Libur Massal Warning -->
        <?php if ($is_libur_massal): ?>
        <div class="alert alert-warning alert-dismissible fade show">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            <h5><i class="fas fa-calendar-times mr-2"></i>Perhatian: Tanggal Libur Massal!</h5>
            <p class="mb-0">Tanggal <strong><?= date('d/m/Y', strtotime($tanggal)) ?></strong> adalah <strong><?= htmlspecialchars($is_libur_massal->nama_libur ?? 'Libur') ?></strong>. Pastikan data omset yang diinput sudah benar.</p>
        </div>
        <?php endif; ?>

        <div class="row">
            <div class="col-lg-8 offset-lg-2">
                
                <!-- Info Card -->
                <div class="callout callout-info mb-4">
                    <div class="d-flex justify-content-between align-items-center flex-wrap">
                        <div>
                            <h5 class="mb-1"><i class="fas fa-cash-register mr-2"></i>Input Omset Harian</h5>
                            <p class="mb-0 text-muted">Masukkan data penjualan harian untuk setiap lapak.</p>
                        </div>
                        <div class="mt-2 mt-md-0">
                            <a href="<?= base_url('lapak/omset') ?>" class="btn btn-outline-secondary"><i class="fas fa-list mr-1"></i>Lihat Data Omset</a>
                        </div>
                    </div>
                </div>

                <!-- Form Card -->
                <div class="card card-success card-outline">
                    <div class="card-header"><h3 class="card-title"><i class="fas fa-receipt mr-2"></i>Form Input Omset</h3></div>

                    <form action="<?= base_url('lapak/omset_input') ?>" method="post" id="formOmset">
                        <input type="hidden" name="<?= $this->security->get_csrf_token_name() ?>" value="<?= $this->security->get_csrf_hash() ?>">

                        <div class="card-body">
                            
                            <?php if (validation_errors()): ?>
                            <div class="alert alert-danger alert-dismissible fade show"><button type="button" class="close" data-dismiss="alert">&times;</button><h6><i class="fas fa-exclamation-triangle mr-1"></i>Terjadi Kesalahan:</h6><?= validation_errors('<small class="d-block">• ', '</small>') ?></div>
                            <?php endif; ?>

                            <!-- Row 1: Tanggal & Lapak -->
                            <div class="row">
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="tanggal"><i class="fas fa-calendar-day mr-1 text-success"></i>Tanggal <span class="text-danger">*</span></label>
                                        <input type="date" name="tanggal" id="tanggal" class="form-control <?= form_error('tanggal') ? 'is-invalid' : '' ?>" value="<?= set_value('tanggal', $tanggal) ?>" max="<?= date('Y-m-d') ?>" required>
                                        <?php if (form_error('tanggal')): ?><div class="invalid-feedback"><?= form_error('tanggal') ?></div><?php endif; ?>
                                        <small id="tanggalInfo" class="text-muted"></small>
                                    </div>
                                </div>
                                <div class="col-md-8">
                                    <div class="form-group">
                                        <label for="lapak_id"><i class="fas fa-store mr-1 text-success"></i>Pilih Lapak <span class="text-danger">*</span></label>
                                        <select name="lapak_id" id="lapak_id" class="form-control select2 <?= form_error('lapak_id') ? 'is-invalid' : '' ?>" required style="width: 100%;">
                                            <option value="">-- Pilih Lapak --</option>
                                            <?php foreach ($lapak_list as $l): ?>
                                            <option value="<?= $l->id ?>" data-alamat="<?= htmlspecialchars($l->alamat ?? '') ?>" data-kapasitas="<?= $l->kapasitas_jualan ?? 0 ?>" <?= set_select('lapak_id', $l->id, ($selected_lapak == $l->id)) ?>><?= $l->kode_lapak ?? '' ?> - <?= htmlspecialchars($l->nama_lapak ?? '') ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <?php if (form_error('lapak_id')): ?><div class="invalid-feedback d-block"><?= form_error('lapak_id') ?></div><?php endif; ?>
                                        <small id="lapakInfo" class="text-muted" style="display: none;"><i class="fas fa-map-marker-alt mr-1"></i><span id="lapakAlamat"></span></small>
                                    </div>
                                </div>
                            </div>

                            <!-- Karyawan -->
                            <div class="form-group">
                                <label for="karyawan_id"><i class="fas fa-user mr-1 text-success"></i>Karyawan <span class="text-danger">*</span></label>
                                <select name="karyawan_id" id="karyawan_id" class="form-control select2 <?= form_error('karyawan_id') ? 'is-invalid' : '' ?>" required style="width: 100%;">
                                    <option value="">-- Pilih Karyawan --</option>
                                    <?php foreach ($karyawan_list as $k): ?>
                                    <option value="<?= $k->id ?>" data-foto="<?= $k->foto ?? '' ?>" <?= set_select('karyawan_id', $k->id) ?>><?= $k->nik ?? '' ?> - <?= htmlspecialchars($k->nama_lengkap ?? '') ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <?php if (form_error('karyawan_id')): ?><div class="invalid-feedback d-block"><?= form_error('karyawan_id') ?></div><?php endif; ?>
                                <small class="text-muted">Karyawan yang bertugas/menjual di lapak pada tanggal tersebut</small>
                            </div>

                            <hr>

                            <!-- Row 2: Omset, Porsi, Modal -->
                            <div class="row">
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="omset_harian"><i class="fas fa-money-bill-wave mr-1 text-success"></i>Omset Harian <span class="text-danger">*</span></label>
                                        <div class="input-group"><div class="input-group-prepend"><span class="input-group-text">Rp</span></div><input type="text" name="omset_harian" id="omset_harian" class="form-control currency-input text-right <?= form_error('omset_harian') ? 'is-invalid' : '' ?>" value="<?= set_value('omset_harian', '0') ?>" required placeholder="0"></div>
                                        <?php if (form_error('omset_harian')): ?><div class="invalid-feedback d-block"><?= form_error('omset_harian') ?></div><?php endif; ?>
                                        <small class="text-muted">Total penjualan kotor</small>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="jumlah_porsi"><i class="fas fa-utensils mr-1 text-success"></i>Jumlah Porsi</label>
                                        <div class="input-group"><input type="number" name="jumlah_porsi" id="jumlah_porsi" class="form-control <?= form_error('jumlah_porsi') ? 'is-invalid' : '' ?>" value="<?= set_value('jumlah_porsi', '0') ?>" min="0" placeholder="0"><div class="input-group-append"><span class="input-group-text">porsi</span></div></div>
                                        <?php if (form_error('jumlah_porsi')): ?><div class="invalid-feedback d-block"><?= form_error('jumlah_porsi') ?></div><?php endif; ?>
                                        <small id="kapasitasInfo" class="text-muted" style="display: none;">Kapasitas: <span id="kapasitasValue">-</span> porsi/hari</small>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="modal_harian"><i class="fas fa-coins mr-1 text-warning"></i>Modal Harian</label>
                                        <div class="input-group"><div class="input-group-prepend"><span class="input-group-text">Rp</span></div><input type="text" name="modal_harian" id="modal_harian" class="form-control currency-input text-right" value="<?= set_value('modal_harian', '0') ?>" placeholder="0"></div>
                                        <small class="text-muted">Biaya bahan baku (opsional)</small>
                                    </div>
                                </div>
                            </div>

                            <!-- Laba Kotor Preview -->
                            <div class="alert alert-light border">
                                <div class="row align-items-center">
                                    <div class="col-md-8"><i class="fas fa-calculator mr-2 text-primary"></i><strong>Laba Kotor (Otomatis):</strong><span class="text-muted ml-2">Omset - Modal</span></div>
                                    <div class="col-md-4 text-right"><h4 class="mb-0 text-success" id="labaKotorPreview">Rp 0</h4></div>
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
                                    $first = true;
                                    foreach ($cuaca_list as $cuaca_key => $cuaca_label): 
                                        $icon_config = $cuaca_icons[$cuaca_key] ?? ['question', 'muted', $cuaca_label];
                                    ?>
                                    <div class="<?= $col_class ?> col-6 mb-2">
                                        <div class="custom-control custom-radio">
                                            <input type="radio" id="cuaca_<?= $cuaca_key ?>" name="cuaca" value="<?= $cuaca_key ?>" class="custom-control-input" <?= set_radio('cuaca', $cuaca_key, $first) ?>>
                                            <label class="custom-control-label cuaca-label" for="cuaca_<?= $cuaca_key ?>"><i class="fas fa-<?= $icon_config[0] ?> fa-2x text-<?= $icon_config[1] ?> mb-2"></i><span class="d-block"><?= htmlspecialchars($cuaca_label) ?></span></label>
                                        </div>
                                    </div>
                                    <?php $first = false; endforeach; ?>
                                </div>
                            </div>

                            <hr>

                            <!-- Catatan -->
                            <div class="form-group">
                                <label for="catatan"><i class="fas fa-sticky-note mr-1 text-secondary"></i>Catatan</label>
                                <textarea name="catatan" id="catatan" class="form-control" rows="3" placeholder="Catatan tambahan (kondisi pasar, event khusus, kendala, dll)..."><?= set_value('catatan') ?></textarea>
                                <small class="text-muted">Opsional - catat hal-hal penting yang mempengaruhi penjualan</small>
                            </div>

                        </div>

                        <!-- Card Footer -->
                        <div class="card-footer">
                            <div class="row">
                                <div class="col-md-8">
                                    <button type="submit" class="btn btn-success btn-lg" id="btnSubmit"><i class="fas fa-save mr-2"></i>Simpan Omset</button>
                                    <button type="submit" name="save_and_new" value="1" class="btn btn-primary btn-lg ml-2"><i class="fas fa-plus mr-2"></i>Simpan & Input Lagi</button>
                                </div>
                                <div class="col-md-4 text-right"><a href="<?= base_url('lapak/omset') ?>" class="btn btn-secondary btn-lg"><i class="fas fa-times mr-2"></i>Batal</a></div>
                            </div>
                            <hr>
                            <small class="text-muted"><span class="text-danger">*</span> Wajib diisi | <kbd>Ctrl</kbd>+<kbd>S</kbd> untuk simpan cepat</small>
                        </div>

                    </form>
                </div>

                <!-- Quick Input Cards - Only show if data exists -->
                <?php if (!empty($omset_terakhir)): ?>
                <div class="card card-outline card-secondary collapsed-card">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-history mr-2"></i>Data Omset Terakhir</h3>
                        <div class="card-tools"><button type="button" class="btn btn-tool" data-card-widget="collapse"><i class="fas fa-plus"></i></button></div>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-sm table-bordered table-striped">
                                <thead class="bg-light"><tr><th>Tanggal</th><th>Lapak</th><th>Karyawan</th><th class="text-right">Omset</th><th class="text-center">Porsi</th></tr></thead>
                                <tbody>
                                    <?php foreach ($omset_terakhir as $ot): ?>
                                    <tr>
                                        <td><?= !empty($ot->tanggal) ? date('d/m/Y', strtotime($ot->tanggal)) : '-' ?></td>
                                        <td><?= htmlspecialchars($ot->nama_lapak ?? '-') ?></td>
                                        <td><?= htmlspecialchars($ot->nama_lengkap ?? '-') ?></td>
                                        <td class="text-right text-success">Rp <?= number_format($ot->omset_harian ?? 0, 0, ',', '.') ?></td>
                                        <td class="text-center"><?= number_format($ot->jumlah_porsi ?? 0) ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Tips Card -->
                <div class="card card-outline card-info collapsed-card">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-lightbulb mr-2"></i>Tips Input Omset</h3>
                        <div class="card-tools"><button type="button" class="btn btn-tool" data-card-widget="collapse"><i class="fas fa-plus"></i></button></div>
                    </div>
                    <div class="card-body">
                        <ul class="mb-0">
                            <li><strong>Omset:</strong> Total uang yang diterima dari penjualan hari itu (sebelum dikurangi modal/biaya)</li>
                            <li><strong>Porsi:</strong> Jumlah porsi nasi cokot yang terjual</li>
                            <li><strong>Modal:</strong> Biaya bahan baku yang dikeluarkan hari itu (opsional, untuk menghitung laba)</li>
                            <li><strong>Cuaca:</strong> Kondisi cuaca mempengaruhi analisis performa penjualan</li>
                            <li><strong>Catatan:</strong> Catat hal-hal khusus seperti event, kendala, atau kondisi pasar</li>
                        </ul>
                    </div>
                </div>

            </div>
        </div>

    </div>
</section>

<!-- External JavaScript -->
<script src="<?= base_url('assets/js/custom/lapak/omset_input.js') ?>"></script>

<!-- Configuration Script -->
<script>
if (typeof setOmsetInputConfig === 'function') {
    setOmsetInputConfig({
        baseUrl: <?= json_encode(base_url()) ?>,
        csrfName: <?= json_encode($this->security->get_csrf_token_name()) ?>,
        csrfHash: <?= json_encode($this->security->get_csrf_hash()) ?>,
        selectedLapak: <?= json_encode($selected_lapak) ?>
    });
}
</script>