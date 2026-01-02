<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<!-- ============================================
     FILE: application/views/lapak/penugasan_add.php
     VERSION: 2.3 - External CSS & JS
     ============================================ -->

<!-- External CSS -->
<link rel="stylesheet" href="<?= base_url('assets/css/custom/lapak/penugasan_add.css') ?>">

<?php
// Initialize variables with default values
if (!isset($lapak_list) || !is_array($lapak_list)) $lapak_list = [];
if (!isset($karyawan_list) || !is_array($karyawan_list)) $karyawan_list = [];
if (!isset($penugasan_aktif) || !is_array($penugasan_aktif)) $penugasan_aktif = [];

// Get preselect values
$preselect_lapak_id = '';
if (isset($selected_lapak) && !empty($selected_lapak)) $preselect_lapak_id = $selected_lapak;
elseif (isset($preselect_lapak) && !empty($preselect_lapak)) $preselect_lapak_id = $preselect_lapak;
elseif ($this->input->get('lapak_id')) $preselect_lapak_id = $this->input->get('lapak_id');
$preselect_jenis = $this->input->get('jenis') ?? 'tetap';

// Group penugasan by lapak and collect assigned karyawan
$slot_by_lapak = [];
$karyawan_sudah_ditugaskan = [];
foreach ($penugasan_aktif as $pa) {
    $lid = $pa->lapak_id ?? 0;
    $kid = $pa->karyawan_id ?? 0;
    $jenis = $pa->jenis_penugasan ?? '';
    if ($kid > 0) $karyawan_sudah_ditugaskan[$kid] = true;
    if (!isset($slot_by_lapak[$lid])) $slot_by_lapak[$lid] = ['tetap' => null, 'magang' => null, 'count_tetap' => 0, 'count_magang' => 0];
    if ($jenis == 'tetap') { $slot_by_lapak[$lid]['tetap'] = $pa; $slot_by_lapak[$lid]['count_tetap']++; }
    if ($jenis == 'magang') { $slot_by_lapak[$lid]['magang'] = $pa; $slot_by_lapak[$lid]['count_magang']++; }
}

// Filter available karyawan
$karyawan_tersedia = [];
foreach ($karyawan_list as $k) {
    $kid = $k->id ?? 0;
    if (!isset($karyawan_sudah_ditugaskan[$kid])) $karyawan_tersedia[] = $k;
}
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
            <div class="col-md-8 offset-md-2">
                
                <!-- Info Card -->
                <div class="callout callout-info mb-4">
                    <h5><i class="fas fa-info-circle mr-2"></i>Penugasan Karyawan ke Lapak</h5>
                    <p class="mb-0">
                        <span class="badge badge-success"><i class="fas fa-user-tie mr-1"></i>Karyawan Tetap</span> <strong class="text-danger ml-1">WAJIB</strong> ada di setiap lapak (1 orang pengelola utama)<br>
                        <span class="badge badge-info mt-1"><i class="fas fa-user-graduate mr-1"></i>Karyawan Magang</span> <span class="ml-1">Opsional, untuk karyawan baru yang sedang training ikut karyawan tetap</span>
                    </p>
                </div>

                <!-- Info Karyawan Tersedia -->
                <div class="alert alert-<?= empty($karyawan_tersedia) ? 'warning' : 'light border' ?> mb-4">
                    <div class="d-flex justify-content-between align-items-center flex-wrap">
                        <div>
                            <i class="fas fa-users mr-2 text-<?= empty($karyawan_tersedia) ? 'warning' : 'primary' ?>"></i>
                            <strong>Karyawan Tersedia:</strong> <span class="badge badge-<?= empty($karyawan_tersedia) ? 'warning' : 'primary' ?>"><?= count($karyawan_tersedia) ?></span> orang
                            <?php if (count($karyawan_sudah_ditugaskan) > 0): ?><small class="text-muted ml-2">(<?= count($karyawan_sudah_ditugaskan) ?> sudah ditugaskan)</small><?php endif; ?>
                        </div>
                        <div class="mt-2 mt-md-0"><small class="text-muted"><i class="fas fa-info-circle mr-1"></i>Hanya karyawan yang belum ditugaskan yang ditampilkan</small></div>
                    </div>
                </div>

                <!-- Alert jika tidak ada karyawan tersedia -->
                <?php if (empty($karyawan_tersedia)): ?>
                <div class="alert alert-danger">
                    <h5><i class="fas fa-exclamation-triangle mr-2"></i>Tidak Ada Karyawan Tersedia!</h5>
                    <p class="mb-2">Semua karyawan sudah memiliki penugasan aktif.</p>
                    <hr>
                    <p class="mb-0"><strong>Solusi:</strong><ul class="mb-0 mt-2"><li>Akhiri penugasan karyawan yang sudah tidak aktif di lapak</li><li>Atau tambah karyawan baru di menu <a href="<?= base_url('karyawan/add') ?>" class="alert-link">Tambah Karyawan</a></li></ul></p>
                </div>
                <?php endif; ?>

                <!-- Form Card -->
                <div class="card card-primary card-outline">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-user-plus mr-2"></i>Form Penugasan Baru</h3>
                        <div class="card-tools"><a href="<?= base_url('lapak/penugasan') ?>" class="btn btn-tool" data-toggle="tooltip" title="Kembali ke Daftar"><i class="fas fa-arrow-left"></i></a></div>
                    </div>

                    <form action="<?= base_url('lapak/penugasan_add') ?>" method="post" id="formPenugasan">
                        <input type="hidden" name="<?= $this->security->get_csrf_token_name() ?>" value="<?= $this->security->get_csrf_hash() ?>">

                        <div class="card-body">
                            
                            <?php if (validation_errors()): ?>
                            <div class="alert alert-danger alert-dismissible fade show"><button type="button" class="close" data-dismiss="alert">&times;</button><h6><i class="fas fa-exclamation-triangle mr-1"></i>Terjadi Kesalahan:</h6><?= validation_errors('<small class="d-block">• ', '</small>') ?></div>
                            <?php endif; ?>

                            <!-- Jenis Penugasan -->
                            <div class="form-group">
                                <label><i class="fas fa-tags mr-1 text-primary"></i>Jenis Penugasan <span class="text-danger">*</span></label>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="custom-control custom-radio custom-control-inline w-100">
                                            <input type="radio" id="jenis_tetap" name="jenis_penugasan" value="tetap" class="custom-control-input" <?= set_radio('jenis_penugasan', 'tetap', ($preselect_jenis == 'tetap')) ?>>
                                            <label class="custom-control-label d-block p-3 border rounded jenis-label" for="jenis_tetap">
                                                <div class="d-flex align-items-center"><span class="badge badge-success p-2 mr-3"><i class="fas fa-user-tie fa-2x"></i></span><div><strong class="d-block">Karyawan Tetap</strong><small class="text-muted">Pengelola utama lapak (WAJIB)</small></div></div>
                                            </label>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="custom-control custom-radio custom-control-inline w-100">
                                            <input type="radio" id="jenis_magang" name="jenis_penugasan" value="magang" class="custom-control-input" <?= set_radio('jenis_penugasan', 'magang', ($preselect_jenis == 'magang')) ?>>
                                            <label class="custom-control-label d-block p-3 border rounded jenis-label" for="jenis_magang">
                                                <div class="d-flex align-items-center"><span class="badge badge-info p-2 mr-3"><i class="fas fa-user-graduate fa-2x"></i></span><div><strong class="d-block">Karyawan Magang</strong><small class="text-muted">Training ikut karyawan tetap</small></div></div>
                                            </label>
                                        </div>
                                    </div>
                                </div>
                                <?php if (form_error('jenis_penugasan')): ?><div class="invalid-feedback d-block"><?= form_error('jenis_penugasan') ?></div><?php endif; ?>
                            </div>

                            <!-- Warning Messages -->
                            <div id="warningTetap" class="alert alert-warning" style="display: none;"><i class="fas fa-exclamation-triangle mr-2"></i><strong>Perhatian:</strong> Jika lapak sudah memiliki karyawan tetap, penugasan lama akan otomatis diakhiri dan diganti dengan yang baru.</div>
                            <div id="warningMagang" class="alert alert-info" style="display: none;"><i class="fas fa-info-circle mr-2"></i><strong>Info:</strong> Karyawan magang akan ikut training bersama karyawan tetap di lapak yang dipilih.</div>
                            <div id="errorMagangNoTetap" class="alert alert-danger" style="display: none;"><i class="fas fa-times-circle mr-2"></i><strong>Tidak Bisa!</strong> Lapak ini belum memiliki karyawan tetap. Tambahkan karyawan tetap terlebih dahulu sebelum menambah magang.</div>

                            <hr>

                            <div class="row">
                                <!-- Pilih Lapak -->
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="lapak_id"><i class="fas fa-store mr-1 text-primary"></i>Pilih Lapak <span class="text-danger">*</span></label>
                                        <select name="lapak_id" id="lapak_id" class="form-control select2 <?= form_error('lapak_id') ? 'is-invalid' : '' ?>" required style="width: 100%;">
                                            <option value="">-- Pilih Lapak --</option>
                                            <?php foreach ($lapak_list as $l): ?>
                                            <?php
                                            $lid = $l->id;
                                            $has_tetap = isset($slot_by_lapak[$lid]['tetap']) && $slot_by_lapak[$lid]['tetap'] != null;
                                            $has_magang = isset($slot_by_lapak[$lid]['magang']) && $slot_by_lapak[$lid]['magang'] != null;
                                            $count_tetap = $slot_by_lapak[$lid]['count_tetap'] ?? 0;
                                            $count_magang = $slot_by_lapak[$lid]['count_magang'] ?? 0;
                                            $tetap_nama = ($has_tetap && isset($slot_by_lapak[$lid]['tetap']->nama_lengkap)) ? $slot_by_lapak[$lid]['tetap']->nama_lengkap : '';
                                            $status_parts = [];
                                            if ($count_tetap > 0) $status_parts[] = $count_tetap . ' Karyawan Tetap';
                                            if ($count_magang > 0) $status_parts[] = $count_magang . ' Magang';
                                            $status_text = !empty($status_parts) ? ' (' . implode(', ', $status_parts) . ')' : ' (Belum Ada Karyawan)';
                                            $lapak_is_active = isset($l->is_active) ? $l->is_active : 1;
                                            if (!$lapak_is_active) $status_text .= ' [Non-Aktif]';
                                            ?>
                                            <option value="<?= $l->id ?>" data-kode="<?= htmlspecialchars($l->kode_lapak ?? '') ?>" data-nama="<?= htmlspecialchars($l->nama_lapak ?? '') ?>" data-alamat="<?= htmlspecialchars($l->alamat ?? '') ?>" data-is-active="<?= $lapak_is_active ?>" data-has-tetap="<?= $has_tetap ? '1' : '0' ?>" data-has-magang="<?= $has_magang ? '1' : '0' ?>" data-count-tetap="<?= $count_tetap ?>" data-count-magang="<?= $count_magang ?>" data-tetap-nama="<?= htmlspecialchars($tetap_nama) ?>" <?= set_select('lapak_id', $l->id, ($preselect_lapak_id == $l->id)) ?>><?= htmlspecialchars($l->kode_lapak ?? '') ?> - <?= htmlspecialchars($l->nama_lapak ?? '') ?><?= $status_text ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <?php if (form_error('lapak_id')): ?><div class="invalid-feedback d-block"><?= form_error('lapak_id') ?></div><?php endif; ?>
                                        <small id="lapakInfo" class="text-muted" style="display: none;"><i class="fas fa-map-marker-alt mr-1"></i><span id="lapakAlamat"></span></small>
                                        <div id="lapakSlotInfo" class="mt-2" style="display: none;"></div>
                                    </div>
                                </div>

                                <!-- Pilih Karyawan -->
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="karyawan_id"><i class="fas fa-user mr-1 text-primary"></i>Pilih Karyawan <span class="text-danger">*</span> <small class="text-muted ml-2">(<?= count($karyawan_tersedia) ?> tersedia)</small></label>
                                        <select name="karyawan_id" id="karyawan_id" class="form-control select2 <?= form_error('karyawan_id') ? 'is-invalid' : '' ?>" required style="width: 100%;" <?= empty($karyawan_tersedia) ? 'disabled' : '' ?>>
                                            <option value="">-- Pilih Karyawan --</option>
                                            <?php foreach ($karyawan_tersedia as $k): ?>
                                            <?php
                                            $k_status_karyawan = $k->status_karyawan ?? 'tetap';
                                            $k_status_text = ($k_status_karyawan == 'magang') ? ' [Karyawan Magang]' : (($k_status_karyawan == 'kontrak') ? ' [Kontrak]' : '');
                                            $nama_divisi = $k->nama_divisi ?? '-';
                                            ?>
                                            <option value="<?= $k->id ?>" data-nik="<?= htmlspecialchars($k->nik ?? '') ?>" data-nama="<?= htmlspecialchars($k->nama_lengkap ?? '') ?>" data-divisi="<?= htmlspecialchars($nama_divisi) ?>" data-foto="<?= htmlspecialchars($k->foto ?? '') ?>" data-status-karyawan="<?= $k_status_karyawan ?>" <?= set_select('karyawan_id', $k->id) ?>><?= htmlspecialchars($k->nik ?? '') ?> - <?= htmlspecialchars($k->nama_lengkap ?? '') ?><?= $k_status_text ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <?php if (form_error('karyawan_id')): ?><div class="invalid-feedback d-block"><?= form_error('karyawan_id') ?></div><?php endif; ?>
                                        <small id="karyawanInfo" class="text-muted" style="display: none;"><i class="fas fa-building mr-1"></i>Divisi: <span id="karyawanDivisi"></span></small>
                                    </div>
                                </div>
                            </div>

                            <!-- Preview Karyawan Terpilih -->
                            <div id="karyawanPreview" class="alert alert-light mb-3" style="display: none;">
                                <div class="d-flex align-items-center">
                                    <img id="previewFoto" src="<?= base_url('assets/img/default-avatar.svg') ?>" class="img-circle mr-3" style="width: 60px; height: 60px; object-fit: cover; border: 2px solid #dee2e6;" onerror="this.src='<?= base_url('assets/img/default-avatar.svg') ?>'">
                                    <div><strong id="previewNama">-</strong><br><small class="text-muted"><span class="badge badge-secondary" id="previewNIK">-</span> <span class="ml-2" id="previewDivisi">-</span></small></div>
                                </div>
                            </div>

                            <!-- Trainer Info (untuk magang) -->
                            <div id="trainerInfo" class="alert alert-success mb-3" style="display: none;">
                                <div class="d-flex align-items-center"><span class="badge badge-success p-2 mr-3"><i class="fas fa-chalkboard-teacher fa-lg"></i></span><div><small class="text-muted d-block">Akan ditraining oleh:</small><strong id="trainerNama">-</strong> <small class="text-muted">(Karyawan Tetap)</small></div></div>
                            </div>

                            <hr>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="tanggal_mulai"><i class="fas fa-calendar-check mr-1 text-success"></i>Tanggal Mulai <span class="text-danger">*</span></label>
                                        <input type="date" name="tanggal_mulai" id="tanggal_mulai" class="form-control <?= form_error('tanggal_mulai') ? 'is-invalid' : '' ?>" value="<?= set_value('tanggal_mulai', date('Y-m-d')) ?>" required>
                                        <?php if (form_error('tanggal_mulai')): ?><div class="invalid-feedback"><?= form_error('tanggal_mulai') ?></div><?php endif; ?>
                                        <small class="text-muted">Tanggal karyawan mulai bertugas di lapak</small>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="tanggal_selesai"><i class="fas fa-calendar-times mr-1 text-danger"></i>Tanggal Selesai <span id="labelMagangRequired" class="text-danger" style="display: none;">*</span></label>
                                        <input type="date" name="tanggal_selesai" id="tanggal_selesai" class="form-control <?= form_error('tanggal_selesai') ? 'is-invalid' : '' ?>" value="<?= set_value('tanggal_selesai') ?>">
                                        <?php if (form_error('tanggal_selesai')): ?><div class="invalid-feedback"><?= form_error('tanggal_selesai') ?></div><?php endif; ?>
                                        <small id="tanggalSelesaiHelp" class="text-muted">Kosongkan jika penugasan tidak ada batas waktu</small>
                                    </div>
                                </div>
                            </div>

                            <!-- Catatan -->
                            <div class="form-group">
                                <label for="catatan"><i class="fas fa-sticky-note mr-1 text-secondary"></i>Catatan</label>
                                <textarea name="catatan" id="catatan" class="form-control" rows="3" placeholder="Catatan tambahan tentang penugasan ini (opsional)..."><?= set_value('catatan') ?></textarea>
                            </div>

                        </div>

                        <div class="card-footer">
                            <div class="row align-items-center">
                                <div class="col-md-6">
                                    <button type="submit" class="btn btn-primary btn-lg" id="btnSubmit" <?= empty($karyawan_tersedia) ? 'disabled' : '' ?>><i class="fas fa-save mr-2"></i>Simpan Penugasan</button>
                                    <a href="<?= base_url('lapak/penugasan') ?>" class="btn btn-secondary btn-lg ml-2"><i class="fas fa-times mr-2"></i>Batal</a>
                                </div>
                                <div class="col-md-6 text-right"><small class="text-muted"><span class="text-danger">*</span> Wajib diisi</small></div>
                            </div>
                        </div>

                    </form>
                </div>

                <!-- Quick Info Card -->
                <div class="card card-outline card-secondary collapsed-card">
                    <div class="card-header"><h3 class="card-title"><i class="fas fa-question-circle mr-2"></i>Panduan Jenis Penugasan</h3><div class="card-tools"><button type="button" class="btn btn-tool" data-card-widget="collapse"><i class="fas fa-plus"></i></button></div></div>
                    <div class="card-body">
                        <table class="table table-sm table-bordered mb-0">
                            <thead class="bg-light"><tr><th width="20%">Jenis</th><th>Penjelasan</th><th width="25%">Ketentuan</th></tr></thead>
                            <tbody>
                                <tr><td><span class="badge badge-success"><i class="fas fa-user-tie mr-1"></i>Tetap</span></td><td>Karyawan tetap yang menjadi pengelola utama lapak. Bertanggung jawab penuh atas operasional harian.</td><td><span class="text-danger font-weight-bold">WAJIB</span> ada 1 orang di setiap lapak</td></tr>
                                <tr><td><span class="badge badge-info"><i class="fas fa-user-graduate mr-1"></i>Magang</span></td><td>Karyawan baru yang sedang training. Akan belajar dari karyawan tetap di lapak tersebut.</td><td><span class="text-muted">Opsional</span>, maks 1 per lapak</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>
        </div>

    </div>
</section>

<!-- External JavaScript -->
<script src="<?= base_url('assets/js/custom/lapak/penugasan_add.js') ?>"></script>

<!-- Configuration Script -->
<script>
if (typeof setPenugasanAddConfig === 'function') {
    setPenugasanAddConfig({
        baseUrl: <?= json_encode(base_url()) ?>,
        csrfName: <?= json_encode($this->security->get_csrf_token_name()) ?>,
        csrfHash: <?= json_encode($this->security->get_csrf_hash()) ?>,
        karyawanTersedia: <?= json_encode(count($karyawan_tersedia)) ?>,
        preselectLapakId: <?= json_encode($preselect_lapak_id) ?>,
        preselectJenis: <?= json_encode($preselect_jenis) ?>
    });
}
</script>