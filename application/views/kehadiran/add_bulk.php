<?php 
/**
 * View: Input Kehadiran Massal (Bulk)
 * 
 * @package     Payroll Nasi Cokot
 * @version     3.1 - Fixed jQuery Reference & Image Path
 * 
 * CHANGELOG v3.1:
 * - Fixed: Image path from assets/images/karyawan to uploads/karyawan
 * - Fixed: jQuery reference issue (wait for jQuery)
 * - Updated status enum: kerja, sakit, izin, alpha, libur_massal
 */
defined('BASEPATH') OR exit('No direct script access allowed'); 

// Initialize variables with defaults
$karyawan_list = isset($karyawan_list) ? $karyawan_list : [];
$divisi_list = isset($divisi_list) ? $divisi_list : [];
$lapak_list = isset($lapak_list) ? $lapak_list : [];

// Status options - UPDATED v3.0
$status_options = isset($status_options) ? $status_options : [
    'kerja'        => 'Kerja',
    'sakit'        => 'Sakit',
    'izin'         => 'Izin',
    'alpha'        => 'Alpha',
    'libur_massal' => 'Libur Massal'
];

// Check if today is libur massal
$is_libur_massal = isset($is_libur_massal) ? $is_libur_massal : false;
$libur_massal_info = isset($libur_massal_info) ? $libur_massal_info : null;

// Helper function untuk warna badge divisi
function getBadgeColorDivisi($kode) {
    $colors = [
        'PNJ' => 'success',
        'MSK' => 'warning', 
        'CCI' => 'info',
        'CCIAA' => 'info',
        'CCIAS' => 'secondary'
    ];
    return isset($colors[$kode]) ? $colors[$kode] : 'primary';
}

// Helper function untuk icon status
function getStatusIcon($status) {
    $icons = [
        'kerja'        => '✅',
        'sakit'        => '🏥',
        'izin'         => '📝',
        'alpha'        => '❌',
        'libur_massal' => '🎉'
    ];
    return isset($icons[$status]) ? $icons[$status] : '⚪';
}
?>

<!-- External CSS -->
<link rel="stylesheet" href="<?= base_url('assets/css/custom/kehadiran/add_bulk.css'); ?>">

<!-- Content Header -->
<section class="content-header">
    <div class="container-fluid">
        <div class="row mb-2">
            <div class="col-sm-6">
                <h1><i class="fas fa-users-cog"></i> Input Kehadiran Massal</h1>
            </div>
            <div class="col-sm-6">
                <ol class="breadcrumb float-sm-right">
                    <li class="breadcrumb-item"><a href="<?= base_url('dashboard') ?>">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="<?= base_url('kehadiran') ?>">Kehadiran</a></li>
                    <li class="breadcrumb-item active">Input Massal</li>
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
        <div class="alert alert-danger alert-dismissible">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            <i class="icon fas fa-ban"></i> <?= $this->session->flashdata('error') ?>
        </div>
        <?php endif; ?>
        
        <?php if ($this->session->flashdata('warning')): ?>
        <div class="alert alert-warning alert-dismissible">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            <i class="icon fas fa-exclamation-triangle"></i> <?= $this->session->flashdata('warning') ?>
        </div>
        <?php endif; ?>
        
        <?php if ($this->session->flashdata('success')): ?>
        <div class="alert alert-success alert-dismissible">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            <i class="icon fas fa-check"></i> <?= $this->session->flashdata('success') ?>
        </div>
        <?php endif; ?>

        <!-- Libur Massal Alert -->
        <?php if ($is_libur_massal && $libur_massal_info): ?>
        <div class="alert alert-info alert-dismissible">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            <h5><i class="fas fa-calendar-times"></i> Hari Ini adalah Libur Massal!</h5>
            <p class="mb-0">
                <strong><?= htmlspecialchars($libur_massal_info->nama_libur ?? 'Libur Massal') ?></strong>
                <?php if (isset($libur_massal_info->keterangan) && $libur_massal_info->keterangan): ?>
                - <?= htmlspecialchars($libur_massal_info->keterangan) ?>
                <?php endif; ?>
            </p>
            <small class="text-muted">Status akan otomatis diset ke "Libur Massal" untuk semua karyawan.</small>
        </div>
        <?php endif; ?>
        
        <!-- Info Card -->
        <div class="card card-info collapsed-card">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-info-circle"></i> Petunjuk & Sistem Perhitungan Libur</h3>
                <div class="card-tools">
                    <button type="button" class="btn btn-tool" data-card-widget="collapse">
                        <i class="fas fa-plus"></i>
                    </button>
                </div>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <h6 class="text-primary"><i class="fas fa-clipboard-list"></i> Petunjuk Input</h6>
                        <ul class="mb-3">
                            <li>Pilih <strong>tanggal</strong> dan filter <strong>divisi/lapak</strong> jika diperlukan</li>
                            <li>Centang karyawan yang akan diinput, lalu pilih <strong>status kehadiran</strong></li>
                            <li>Untuk status <strong>Kerja</strong>, isi juga <strong>Lapak</strong>, <strong>Omset</strong>, dan <strong>Porsi</strong></li>
                            <li>Lapak akan otomatis terisi dari penugasan aktif karyawan</li>
                            <li>Data yang sudah ada untuk tanggal yang sama akan di-<strong>update</strong></li>
                        </ul>
                    </div>
                    <div class="col-md-6">
                        <h6 class="text-success"><i class="fas fa-calculator"></i> Sistem Jatah Libur</h6>
                        <table class="table table-sm table-bordered mb-0">
                            <tr class="bg-light">
                                <td><strong>Jatah Libur</strong></td>
                                <td>2 hari/bulan</td>
                            </tr>
                            <tr>
                                <td><strong>Yang Mengurangi Jatah</strong></td>
                                <td><span class="badge badge-warning">Sakit</span> + <span class="badge badge-primary">Izin</span></td>
                            </tr>
                            <tr>
                                <td><strong>Tidak Mengurangi Jatah</strong></td>
                                <td><span class="badge badge-info">Libur Massal</span></td>
                            </tr>
                            <tr class="table-success">
                                <td><strong>Bonus Tidak Libur</strong></td>
                                <td>Rp 25.000/hari sisa (max Rp 50.000)</td>
                            </tr>
                            <tr class="table-danger">
                                <td><strong>Potongan Libur Lebih</strong></td>
                                <td>Rp 25.000/hari melebihi jatah</td>
                            </tr>
                            <tr class="table-danger">
                                <td><strong>Potongan Alpha</strong></td>
                                <td>Rp 25.000/hari</td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <form action="<?= base_url('kehadiran/store_bulk') ?>" method="post" id="formKehadiran">
            <?php echo form_hidden($this->security->get_csrf_token_name(), $this->security->get_csrf_hash()); ?>
            
            <!-- Filter Section -->
            <div class="card card-primary card-outline">
                <div class="card-header">
                    <h3 class="card-title"><i class="fas fa-filter"></i> Filter & Tanggal</h3>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-3">
                            <div class="form-group">
                                <label><i class="fas fa-calendar"></i> Tanggal Kehadiran <span class="text-danger">*</span></label>
                                <input type="date" name="tanggal" id="tanggal" class="form-control form-control-lg" 
                                       value="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d') ?>" required>
                                <small class="text-muted">Tidak boleh tanggal masa depan</small>
                                <div id="liburMassalIndicator" class="mt-2" style="display: none;">
                                    <span class="badge badge-info"><i class="fas fa-calendar-times"></i> Libur Massal</span>
                                    <span id="liburMassalNama" class="text-info ml-1"></span>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                <label><i class="fas fa-building"></i> Filter Divisi</label>
                                <select name="filter_divisi" id="filter_divisi" class="form-control">
                                    <option value="">-- Semua --</option>
                                    <?php foreach($divisi_list as $divisi): ?>
                                    <option value="<?= $divisi->id ?>"><?= htmlspecialchars($divisi->nama_divisi) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label><i class="fas fa-store"></i> Filter Lapak</label>
                                <select name="filter_lapak" id="filter_lapak" class="form-control">
                                    <option value="">-- Semua --</option>
                                    <?php foreach($lapak_list as $lapak): ?>
                                    <option value="<?= $lapak->id ?>"><?= htmlspecialchars($lapak->kode_lapak . ' - ' . $lapak->nama_lapak) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label><i class="fas fa-clock"></i> Jam Default (untuk status Kerja)</label>
                                <div class="row">
                                    <div class="col-6">
                                        <input type="time" id="default_jam_masuk" class="form-control" value="08:00">
                                        <small class="text-muted">Jam Masuk</small>
                                    </div>
                                    <div class="col-6">
                                        <input type="time" id="default_jam_keluar" class="form-control" value="17:00">
                                        <small class="text-muted">Jam Keluar</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="card card-secondary card-outline">
                <div class="card-header">
                    <h3 class="card-title"><i class="fas fa-bolt"></i> Aksi Cepat</h3>
                </div>
                <div class="card-body py-2">
                    <div class="row align-items-center">
                        <div class="col-md-9">
                            <div class="btn-group mr-2 mb-1">
                                <button type="button" class="btn btn-outline-primary btn-sm" onclick="checkAll()">
                                    <i class="fas fa-check-double"></i> Pilih Semua
                                </button>
                                <button type="button" class="btn btn-outline-secondary btn-sm" onclick="uncheckAll()">
                                    <i class="fas fa-times"></i> Batal Pilih
                                </button>
                            </div>
                            
                            <div class="btn-group mr-2 mb-1">
                                <button type="button" class="btn btn-success btn-sm" onclick="setAllStatus('kerja')">
                                    <i class="fas fa-briefcase"></i> Semua Kerja
                                </button>
                                <button type="button" class="btn btn-info btn-sm" onclick="setAllStatus('libur_massal')">
                                    <i class="fas fa-calendar-times"></i> Semua Libur Massal
                                </button>
                            </div>
                            
                            <div class="btn-group mr-2 mb-1">
                                <button type="button" class="btn btn-warning btn-sm" onclick="setAllStatus('sakit')">
                                    <i class="fas fa-user-injured"></i> Sakit
                                </button>
                                <button type="button" class="btn btn-primary btn-sm" onclick="setAllStatus('izin')">
                                    <i class="fas fa-calendar-check"></i> Izin
                                </button>
                                <button type="button" class="btn btn-danger btn-sm" onclick="setAllStatus('alpha')">
                                    <i class="fas fa-user-times"></i> Alpha
                                </button>
                            </div>
                            
                            <div class="btn-group mb-1">
                                <button type="button" class="btn btn-outline-success btn-sm" onclick="setDefaultLapak()">
                                    <i class="fas fa-store"></i> Set Lapak Default
                                </button>
                                <button type="button" class="btn btn-outline-dark btn-sm" onclick="setDefaultJam()">
                                    <i class="fas fa-clock"></i> Set Jam Default
                                </button>
                            </div>
                        </div>
                        <div class="col-md-3 text-right">
                            <span class="badge badge-primary badge-lg" id="countSelected">0 karyawan dipilih</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Data Karyawan -->
            <div class="card card-success card-outline">
                <div class="card-header">
                    <h3 class="card-title"><i class="fas fa-users"></i> Daftar Karyawan</h3>
                    <div class="card-tools">
                        <span class="badge badge-success" id="totalKaryawan"><?= count($karyawan_list) ?> Karyawan</span>
                        <button type="button" class="btn btn-tool" data-card-widget="collapse">
                            <i class="fas fa-minus"></i>
                        </button>
                    </div>
                </div>
                <div class="card-body table-responsive p-0" style="max-height: 600px;">
                    <table class="table table-hover table-striped table-head-fixed" id="tableKehadiran">
                        <thead class="bg-gradient-dark">
                            <tr>
                                <th width="35" class="text-center">
                                    <div class="custom-control custom-checkbox">
                                        <input type="checkbox" class="custom-control-input" id="checkAllHeader" onclick="toggleCheckAll()">
                                        <label class="custom-control-label" for="checkAllHeader"></label>
                                    </div>
                                </th>
                                <th width="40">Foto</th>
                                <th width="80">NIK</th>
                                <th width="150">Nama Karyawan</th>
                                <th width="90">Divisi</th>
                                <th width="130">Status <span class="text-danger">*</span></th>
                                <th width="150">Lapak</th>
                                <th width="110">Omset (Rp)</th>
                                <th width="70">Porsi</th>
                                <th width="80">Jam Masuk</th>
                                <th width="80">Jam Keluar</th>
                                <th width="120">Keterangan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if(!empty($karyawan_list)): ?>
                                <?php foreach($karyawan_list as $k): ?>
                                <?php 
                                    $kar_id = isset($k->karyawan_id) ? $k->karyawan_id : (isset($k->id) ? $k->id : 0);
                                    $default_lapak_id = isset($k->lapak_id) ? $k->lapak_id : '';
                                    $default_lapak_kode = isset($k->kode_lapak) ? $k->kode_lapak : '';
                                    $default_lapak_nama = isset($k->nama_lapak) ? $k->nama_lapak : '';
                                    $divisi_id = isset($k->divisi_id) ? $k->divisi_id : '';
                                    $kode_divisi = isset($k->kode_divisi) ? $k->kode_divisi : '';
                                    $nama_divisi = isset($k->nama_divisi) ? $k->nama_divisi : '-';
                                    $is_penjual = (strtoupper($kode_divisi) == 'PNJ');
                                    $status_karyawan = isset($k->status_karyawan) ? $k->status_karyawan : 'tetap';
                                    $is_magang = ($status_karyawan == 'magang');
                                    $nik = isset($k->nik) ? $k->nik : '-';
                                    $nama_lengkap = isset($k->nama_lengkap) ? $k->nama_lengkap : '-';
                                    $foto = isset($k->foto) && !empty($k->foto) ? $k->foto : 'default.png';
                                ?>
                                <tr class="row-karyawan" 
                                    data-karyawan-id="<?= $kar_id ?>"
                                    data-divisi="<?= $divisi_id ?>" 
                                    data-kode-divisi="<?= htmlspecialchars($kode_divisi) ?>"
                                    data-default-lapak="<?= $default_lapak_id ?>"
                                    data-is-penjual="<?= $is_penjual ? '1' : '0' ?>"
                                    data-is-magang="<?= $is_magang ? '1' : '0' ?>">
                                    <td class="text-center">
                                        <div class="custom-control custom-checkbox">
                                            <input type="checkbox" class="custom-control-input check-karyawan" 
                                                   id="check_<?= $kar_id ?>" 
                                                   name="selected_ids[]" 
                                                   value="<?= $kar_id ?>"
                                                   onchange="updateCount()">
                                            <label class="custom-control-label" for="check_<?= $kar_id ?>"></label>
                                        </div>
                                    </td>
                                    <td>
                                        <!-- FIXED: Path from uploads/karyawan -->
                                        <img src="<?= base_url('uploads/karyawan/' . $foto) ?>" 
                                             class="img-circle elevation-1" 
                                             alt="Foto" 
                                             style="width: 35px; height: 35px; object-fit: cover;"
                                             onerror="this.src='<?= base_url('assets/img/default-avatar.svg') ?>'">
                                    </td>
                                    <td><span class="badge badge-secondary"><?= htmlspecialchars($nik) ?></span></td>
                                    <td>
                                        <strong><?= htmlspecialchars($nama_lengkap) ?></strong>
                                        <?php if($status_karyawan != 'tetap'): ?>
                                        <br><small class="badge badge-outline-warning"><?= ucfirst($status_karyawan) ?></small>
                                        <?php endif; ?>
                                        <?php if($default_lapak_kode): ?>
                                        <br><small class="text-muted"><i class="fas fa-store"></i> <?= htmlspecialchars($default_lapak_kode) ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge badge-<?= getBadgeColorDivisi($kode_divisi) ?>">
                                            <?= htmlspecialchars($nama_divisi) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <select name="status_<?= $kar_id ?>" id="status_<?= $kar_id ?>" 
                                                class="form-control form-control-sm select-status"
                                                onchange="toggleFields(<?= $kar_id ?>)">
                                            <option value="">-- Pilih --</option>
                                            <?php foreach($status_options as $key => $label): ?>
                                            <option value="<?= $key ?>"><?= getStatusIcon($key) ?> <?= $label ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </td>
                                    <td>
                                        <select name="lapak_id_<?= $kar_id ?>" id="lapak_id_<?= $kar_id ?>" 
                                                class="form-control form-control-sm select-lapak"
                                                disabled>
                                            <option value="">-- Pilih --</option>
                                            <?php foreach($lapak_list as $lapak): ?>
                                            <option value="<?= $lapak->id ?>" <?= ($default_lapak_id == $lapak->id) ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($lapak->kode_lapak) ?>
                                            </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <?php if($default_lapak_nama): ?>
                                        <small class="text-muted d-block"><?= htmlspecialchars($default_lapak_nama) ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <input type="text" 
                                               name="omset_<?= $kar_id ?>" 
                                               id="omset_<?= $kar_id ?>" 
                                               class="form-control form-control-sm input-omset text-right" 
                                               placeholder="0"
                                               disabled
                                               onkeyup="formatRupiah(this)">
                                    </td>
                                    <td>
                                        <input type="number" 
                                               name="porsi_<?= $kar_id ?>" 
                                               id="porsi_<?= $kar_id ?>" 
                                               class="form-control form-control-sm input-porsi text-right" 
                                               placeholder="0"
                                               min="0"
                                               disabled>
                                    </td>
                                    <td>
                                        <input type="time" 
                                               name="jam_masuk_<?= $kar_id ?>" 
                                               id="jam_masuk_<?= $kar_id ?>" 
                                               class="form-control form-control-sm input-jam"
                                               disabled>
                                    </td>
                                    <td>
                                        <input type="time" 
                                               name="jam_keluar_<?= $kar_id ?>" 
                                               id="jam_keluar_<?= $kar_id ?>" 
                                               class="form-control form-control-sm input-jam"
                                               disabled>
                                    </td>
                                    <td>
                                        <input type="text" 
                                               name="keterangan_<?= $kar_id ?>" 
                                               id="keterangan_<?= $kar_id ?>" 
                                               class="form-control form-control-sm input-keterangan" 
                                               placeholder="Opsional"
                                               maxlength="255">
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="12" class="text-center py-4">
                                        <i class="fas fa-users fa-3x text-muted mb-3"></i>
                                        <p class="text-muted">Tidak ada karyawan aktif</p>
                                        <a href="<?= base_url('karyawan/add') ?>" class="btn btn-primary btn-sm">
                                            <i class="fas fa-plus"></i> Tambah Karyawan
                                        </a>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <div class="card-footer">
                    <div class="row">
                        <div class="col-md-6">
                            <a href="<?= base_url('kehadiran') ?>" class="btn btn-secondary">
                                <i class="fas fa-arrow-left"></i> Kembali
                            </a>
                            <button type="button" class="btn btn-warning" onclick="resetForm()">
                                <i class="fas fa-undo"></i> Reset
                            </button>
                        </div>
                        <div class="col-md-6 text-right">
                            <button type="submit" class="btn btn-primary btn-lg" id="btnSubmit">
                                <i class="fas fa-save"></i> Simpan Kehadiran
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </form>

    </div>
</section>

<!-- External JS -->
<script src="<?= base_url('assets/js/custom/kehadiran/add_bulk.js'); ?>"></script>

<!-- Initialize Script - Config only, no $(document).ready -->
<script>
// Set config immediately (before jQuery loads)
initAddBulkKehadiran({
    baseUrl: '<?= base_url() ?>',
    csrfName: '<?= $this->security->get_csrf_token_name() ?>',
    csrfHash: '<?= $this->security->get_csrf_hash() ?>',
    totalKaryawan: <?= count($karyawan_list) ?>,
    isLiburMassal: <?= $is_libur_massal ? 'true' : 'false' ?>
});
console.log('Add Bulk Kehadiran config initialized');
</script>