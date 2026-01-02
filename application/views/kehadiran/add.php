<?php 
/**
 * View: Input Kehadiran Satuan
 * 
 * @package     Payroll Nasi Cokot
 * @version     2.1 - Fixed jQuery Reference
 * 
 * CHANGELOG v2.1:
 * - Fixed: jQuery reference issue (wait for jQuery)
 * - Removed $(document).ready from inline script
 */
defined('BASEPATH') OR exit('No direct script access allowed'); 

// Initialize variables with defaults
$karyawan_list = isset($karyawan_list) ? $karyawan_list : [];
$lapak_list = isset($lapak_list) ? $lapak_list : [];
$target_bonus = isset($target_bonus) ? $target_bonus : [];
$status_options = isset($status_options) ? $status_options : [
    'kerja' => 'Kerja',
    'libur_wajib' => 'Libur Wajib',
    'libur_tambahan' => 'Libur Tambahan',
    'sakit' => 'Sakit',
    'izin' => 'Izin',
    'alpha' => 'Alpha'
];
?>

<!-- External CSS -->
<link rel="stylesheet" href="<?= base_url('assets/css/custom/kehadiran/add.css'); ?>">

<!-- Content Header -->
<section class="content-header">
    <div class="container-fluid">
        <div class="row mb-2">
            <div class="col-sm-6">
                <h1><i class="fas fa-calendar-plus"></i> Tambah Data Kehadiran</h1>
            </div>
            <div class="col-sm-6">
                <ol class="breadcrumb float-sm-right">
                    <li class="breadcrumb-item"><a href="<?= base_url('dashboard') ?>">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="<?= base_url('kehadiran') ?>">Kehadiran</a></li>
                    <li class="breadcrumb-item active">Tambah</li>
                </ol>
            </div>
        </div>
    </div>
</section>

<!-- Content -->
<section class="content">
    <div class="container-fluid">
        
        <!-- Alert Messages -->
        <?php if ($this->session->flashdata('error')): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            <i class="fas fa-exclamation-circle"></i> <?= $this->session->flashdata('error') ?>
        </div>
        <?php endif; ?>
        
        <?php if ($this->session->flashdata('success')): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            <i class="fas fa-check-circle"></i> <?= $this->session->flashdata('success') ?>
        </div>
        <?php endif; ?>
        
        <div class="row">
            <div class="col-md-8">
                <!-- Form Card -->
                <div class="card card-primary card-outline">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-calendar-plus"></i> Form Input Kehadiran</h3>
                    </div>
                    <?= form_open('kehadiran/store', ['id' => 'formKehadiran', 'autocomplete' => 'off']) ?>
                        <div class="card-body">
                            
                            <!-- Karyawan -->
                            <div class="form-group">
                                <label for="karyawan_id">
                                    <i class="fas fa-user"></i> Karyawan <span class="text-danger">*</span>
                                </label>
                                <select name="karyawan_id" id="karyawan_id" class="form-control" required>
                                    <option value="">-- Pilih Karyawan --</option>
                                    <?php foreach($karyawan_list as $k): ?>
                                    <option value="<?= $k->id ?>" 
                                            data-nik="<?= htmlspecialchars($k->nik ?? '') ?>"
                                            data-nama="<?= htmlspecialchars($k->nama_lengkap ?? '') ?>"
                                            data-divisi-id="<?= $k->divisi_id ?? '' ?>"
                                            data-divisi="<?= htmlspecialchars($k->nama_divisi ?? '') ?>"
                                            data-kode-divisi="<?= htmlspecialchars($k->kode_divisi ?? '') ?>"
                                            data-status-karyawan="<?= htmlspecialchars($k->status_karyawan ?? 'tetap') ?>"
                                            data-jarak="<?= $k->jarak_tempuh_km ?? 0 ?>">
                                        <?= htmlspecialchars($k->nik ?? '') ?> - <?= htmlspecialchars($k->nama_lengkap ?? '') ?> 
                                        (<?= htmlspecialchars($k->nama_divisi ?? '-') ?>)
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                                <div class="invalid-feedback">Pilih karyawan terlebih dahulu</div>
                            </div>
                            
                            <!-- Info Karyawan Panel -->
                            <div id="infoKaryawan" class="card bg-light mb-3" style="display: none;">
                                <div class="card-body py-2">
                                    <div class="row">
                                        <div class="col-md-4">
                                            <small class="text-muted">NIK</small>
                                            <div class="font-weight-bold" id="infoNik">-</div>
                                        </div>
                                        <div class="col-md-4">
                                            <small class="text-muted">Divisi</small>
                                            <div><span class="badge badge-info" id="infoDivisi">-</span></div>
                                        </div>
                                        <div class="col-md-4">
                                            <small class="text-muted">Status</small>
                                            <div><span class="badge badge-secondary" id="infoStatusKaryawan">-</span></div>
                                        </div>
                                    </div>
                                    <div class="row mt-2" id="infoLapakRow" style="display: none;">
                                        <div class="col-12">
                                            <small class="text-muted">
                                                <i class="fas fa-store"></i> Lapak Penugasan Aktif
                                            </small>
                                            <div>
                                                <span class="badge badge-success" id="infoLapakDefault">-</span>
                                                <small class="text-muted" id="infoJenisPenugasan"></small>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Tanggal -->
                            <div class="form-group">
                                <label for="tanggal">
                                    <i class="fas fa-calendar"></i> Tanggal <span class="text-danger">*</span>
                                </label>
                                <input type="date" name="tanggal" id="tanggal" class="form-control" 
                                       value="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d') ?>" required>
                                <small class="text-muted">
                                    <i class="fas fa-info-circle"></i> Tanggal tidak boleh di masa depan
                                </small>
                                <div class="invalid-feedback">Tanggal harus diisi</div>
                            </div>
                            
                            <!-- Duplicate Warning -->
                            <div id="duplicateWarning" class="alert alert-warning" style="display: none;">
                                <i class="fas fa-exclamation-triangle"></i>
                                <span id="duplicateMessage">Data kehadiran untuk karyawan dan tanggal ini sudah ada!</span>
                            </div>
                            
                            <!-- Status -->
                            <div class="form-group">
                                <label>
                                    <i class="fas fa-check-circle"></i> Status Kehadiran <span class="text-danger">*</span>
                                </label>
                                <div class="row">
                                    <div class="col-md-4">
                                        <div class="custom-control custom-radio custom-control-inline-block mb-2">
                                            <input type="radio" class="custom-control-input" id="status_kerja" 
                                                   name="status" value="kerja" required>
                                            <label class="custom-control-label" for="status_kerja">
                                                <span class="badge badge-success">
                                                    <i class="fas fa-briefcase"></i> Kerja
                                                </span>
                                            </label>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="custom-control custom-radio custom-control-inline-block mb-2">
                                            <input type="radio" class="custom-control-input" id="status_libur_wajib" 
                                                   name="status" value="libur_wajib">
                                            <label class="custom-control-label" for="status_libur_wajib">
                                                <span class="badge badge-primary">
                                                    <i class="fas fa-calendar-times"></i> Libur Wajib
                                                </span>
                                            </label>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="custom-control custom-radio custom-control-inline-block mb-2">
                                            <input type="radio" class="custom-control-input" id="status_libur_tambahan" 
                                                   name="status" value="libur_tambahan">
                                            <label class="custom-control-label" for="status_libur_tambahan">
                                                <span class="badge badge-secondary">
                                                    <i class="fas fa-umbrella-beach"></i> Libur Tambahan
                                                </span>
                                            </label>
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-4">
                                        <div class="custom-control custom-radio custom-control-inline-block mb-2">
                                            <input type="radio" class="custom-control-input" id="status_sakit" 
                                                   name="status" value="sakit">
                                            <label class="custom-control-label" for="status_sakit">
                                                <span class="badge badge-warning text-dark">
                                                    <i class="fas fa-hospital"></i> Sakit
                                                </span>
                                            </label>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="custom-control custom-radio custom-control-inline-block mb-2">
                                            <input type="radio" class="custom-control-input" id="status_izin" 
                                                   name="status" value="izin">
                                            <label class="custom-control-label" for="status_izin">
                                                <span class="badge badge-info">
                                                    <i class="fas fa-file-alt"></i> Izin
                                                </span>
                                            </label>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="custom-control custom-radio custom-control-inline-block mb-2">
                                            <input type="radio" class="custom-control-input" id="status_alpha" 
                                                   name="status" value="alpha">
                                            <label class="custom-control-label" for="status_alpha">
                                                <span class="badge badge-danger">
                                                    <i class="fas fa-times-circle"></i> Alpha
                                                </span>
                                            </label>
                                        </div>
                                    </div>
                                </div>
                                <div class="invalid-feedback">Pilih status kehadiran</div>
                            </div>
                            
                            <!-- Section Kerja -->
                            <div id="sectionKerja" class="border rounded p-3 bg-light" style="display: none;">
                                <h5 class="text-success mb-3">
                                    <i class="fas fa-briefcase"></i> Detail Kerja
                                </h5>
                                
                                <!-- Jam Kerja -->
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="jam_masuk">
                                                <i class="fas fa-sign-in-alt text-success"></i> Jam Masuk
                                            </label>
                                            <input type="time" name="jam_masuk" id="jam_masuk" 
                                                   class="form-control" value="08:00">
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="jam_keluar">
                                                <i class="fas fa-sign-out-alt text-danger"></i> Jam Keluar
                                            </label>
                                            <input type="time" name="jam_keluar" id="jam_keluar" 
                                                   class="form-control" value="17:00">
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Lapak Selection -->
                                <div class="form-group">
                                    <label for="lapak_id">
                                        <i class="fas fa-store"></i> Lapak / Lokasi Kerja
                                    </label>
                                    <select name="lapak_id" id="lapak_id" class="form-control">
                                        <option value="">-- Gunakan Lapak Default --</option>
                                        <?php foreach($lapak_list as $lapak): ?>
                                        <option value="<?= $lapak->id ?>"
                                                data-kode="<?= htmlspecialchars($lapak->kode_lapak ?? '') ?>"
                                                data-nama="<?= htmlspecialchars($lapak->nama_lapak ?? '') ?>">
                                            <?= htmlspecialchars(($lapak->kode_lapak ?? '') . ' - ' . ($lapak->nama_lapak ?? '')) ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <small class="text-muted">
                                        <i class="fas fa-info-circle"></i> 
                                        Kosongkan untuk menggunakan lapak dari penugasan aktif karyawan
                                    </small>
                                </div>
                                
                                <!-- Omset Section -->
                                <div id="sectionOmset">
                                    <hr>
                                    <h6 class="text-primary">
                                        <i class="fas fa-cash-register"></i> Data Penjualan
                                    </h6>
                                    <div class="row">
                                        <div class="col-md-7">
                                            <div class="form-group">
                                                <label for="omset_harian">
                                                    <i class="fas fa-money-bill-wave"></i> Omset Harian
                                                </label>
                                                <div class="input-group">
                                                    <div class="input-group-prepend">
                                                        <span class="input-group-text">Rp</span>
                                                    </div>
                                                    <input type="text" name="omset_harian" id="omset_harian" 
                                                           class="form-control form-control-lg text-right" 
                                                           placeholder="0" autocomplete="off">
                                                </div>
                                                <small class="text-muted">
                                                    <i class="fas fa-calculator"></i> 
                                                    Omset akan dijumlahkan untuk perhitungan bonus bulanan
                                                </small>
                                            </div>
                                        </div>
                                        <div class="col-md-5">
                                            <div class="form-group">
                                                <label for="target_penjualan">
                                                    <i class="fas fa-utensils"></i> Jumlah Porsi/Pcs
                                                </label>
                                                <div class="input-group">
                                                    <input type="number" name="target_penjualan" id="target_penjualan" 
                                                           class="form-control form-control-lg text-right" 
                                                           placeholder="0" min="0">
                                                    <div class="input-group-append">
                                                        <span class="input-group-text">pcs</span>
                                                    </div>
                                                </div>
                                                <small class="text-muted">Jumlah porsi yang terjual</small>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Keterangan -->
                            <div class="form-group mt-3">
                                <label for="keterangan">
                                    <i class="fas fa-sticky-note"></i> Keterangan
                                </label>
                                <textarea name="keterangan" id="keterangan" class="form-control" rows="2" 
                                          placeholder="Keterangan tambahan (opsional)"
                                          maxlength="500"></textarea>
                                <small class="text-muted">
                                    <span id="keteranganCount">0</span>/500 karakter
                                </small>
                            </div>
                            
                        </div>
                        <div class="card-footer">
                            <a href="<?= base_url('kehadiran') ?>" class="btn btn-secondary">
                                <i class="fas fa-arrow-left"></i> Kembali
                            </a>
                            <button type="submit" class="btn btn-primary float-right" id="btnSubmit">
                                <i class="fas fa-save"></i> Simpan
                            </button>
                            <button type="reset" class="btn btn-outline-secondary float-right mr-2" id="btnReset">
                                <i class="fas fa-undo"></i> Reset
                            </button>
                        </div>
                    <?= form_close() ?>
                </div>
            </div>
            
            <!-- Sidebar -->
            <div class="col-md-4">
                <!-- Info Lapak Karyawan -->
                <div class="card card-warning card-outline" id="cardLapakKaryawan" style="display: none;">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-store"></i> Lapak Penugasan Karyawan
                        </h3>
                        <div class="card-tools">
                            <button type="button" class="btn btn-tool" data-card-widget="collapse">
                                <i class="fas fa-minus"></i>
                            </button>
                        </div>
                    </div>
                    <div class="card-body p-0">
                        <div id="loadingLapak" class="text-center py-3" style="display: none;">
                            <i class="fas fa-spinner fa-spin fa-2x text-warning"></i>
                            <p class="mt-2 mb-0 text-muted">Memuat data lapak...</p>
                        </div>
                        <table class="table table-sm table-striped table-hover mb-0" id="tableLapakKaryawan">
                            <thead class="thead-dark">
                                <tr>
                                    <th>Lapak</th>
                                    <th class="text-center">Jenis</th>
                                    <th class="text-center" width="50">Pilih</th>
                                </tr>
                            </thead>
                            <tbody>
                                <!-- Diisi via JavaScript -->
                            </tbody>
                        </table>
                        <div id="noLapakMessage" class="text-center py-3 text-muted" style="display: none;">
                            <i class="fas fa-store-slash fa-2x mb-2"></i>
                            <p class="mb-0">Karyawan belum memiliki penugasan lapak</p>
                        </div>
                    </div>
                    <div class="card-footer text-muted small">
                        <i class="fas fa-info-circle"></i> 
                        Klik tombol <i class="fas fa-check text-primary"></i> untuk memilih lapak
                    </div>
                </div>
                
                <!-- Info Target Bonus -->
                <div class="card card-success card-outline">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-bullseye"></i> Target Bonus Bulanan
                        </h3>
                        <div class="card-tools">
                            <button type="button" class="btn btn-tool" data-card-widget="collapse">
                                <i class="fas fa-minus"></i>
                            </button>
                        </div>
                    </div>
                    <div class="card-body p-0">
                        <table class="table table-sm table-striped mb-0">
                            <thead class="thead-dark">
                                <tr>
                                    <th>Level</th>
                                    <th class="text-right">Min Omset/Bln</th>
                                    <th class="text-right">Bonus</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if(!empty($target_bonus)): ?>
                                    <?php foreach($target_bonus as $tb): ?>
                                    <tr>
                                        <td>
                                            <i class="fas fa-medal text-warning"></i>
                                            <?= htmlspecialchars($tb->nama_target ?? '') ?>
                                        </td>
                                        <td class="text-right">
                                            <?= number_format($tb->omset_min ?? 0, 0, ',', '.') ?>
                                        </td>
                                        <td class="text-right">
                                            <strong class="text-success">
                                                Rp <?= number_format($tb->bonus ?? 0, 0, ',', '.') ?>
                                            </strong>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="3" class="text-center text-muted py-3">
                                            <i class="fas fa-info-circle"></i> Tidak ada target bonus
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="card-footer text-muted small">
                        <i class="fas fa-calculator"></i> 
                        Bonus dihitung dari total omset dalam 1 bulan penuh
                    </div>
                </div>
                
                <!-- Quick Links -->
                <div class="card card-info card-outline">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-bolt"></i> Aksi Cepat
                        </h3>
                        <div class="card-tools">
                            <button type="button" class="btn btn-tool" data-card-widget="collapse">
                                <i class="fas fa-minus"></i>
                            </button>
                        </div>
                    </div>
                    <div class="card-body">
                        <a href="<?= base_url('kehadiran/add_bulk') ?>" class="btn btn-block btn-primary mb-2">
                            <i class="fas fa-users"></i> Input Massal
                        </a>
                        <a href="<?= base_url('kehadiran') ?>" class="btn btn-block btn-outline-secondary mb-2">
                            <i class="fas fa-list"></i> Lihat Data Kehadiran
                        </a>
                        <a href="<?= base_url('kehadiran/rekap') ?>" class="btn btn-block btn-outline-success mb-2">
                            <i class="fas fa-chart-bar"></i> Rekap Bulanan
                        </a>
                        <a href="<?= base_url('kehadiran/statistik_lapak') ?>" class="btn btn-block btn-outline-warning">
                            <i class="fas fa-store"></i> Statistik Per Lapak
                        </a>
                    </div>
                </div>
            </div>
        </div>
        
    </div>
</section>

<!-- External JS -->
<script src="<?= base_url('assets/js/custom/kehadiran/add.js'); ?>"></script>

<!-- Initialize Script - Config only, no $(document).ready -->
<script>
// Set config immediately (before jQuery loads)
KehadiranAdd.init({
    baseUrl: '<?= base_url() ?>',
    csrfName: '<?= $this->security->get_csrf_token_name() ?>',
    csrfHash: '<?= $this->security->get_csrf_hash() ?>',
    defaultDate: '<?= date('Y-m-d') ?>'
});
console.log('Kehadiran Add config initialized');
</script>