<?php
/**
 * View: Edit Kehadiran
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
$lapak_list = isset($lapak_list) ? $lapak_list : [];
$karyawan_lapak_list = isset($karyawan_lapak_list) ? $karyawan_lapak_list : [];
$target_bonus = isset($target_bonus) ? $target_bonus : [];
$status_options = isset($status_options) ? $status_options : [
    'kerja' => 'Kerja',
    'libur_wajib' => 'Libur Wajib',
    'libur_tambahan' => 'Libur Tambahan',
    'sakit' => 'Sakit',
    'izin' => 'Izin',
    'alpha' => 'Alpha'
];

// Get current values safely
$current_status = isset($kehadiran->status) ? $kehadiran->status : 'kerja';
$current_omset = isset($kehadiran->omset_harian) ? $kehadiran->omset_harian : 0;
$current_porsi = isset($kehadiran->target_penjualan) ? $kehadiran->target_penjualan : 0;
$current_lapak_id = isset($kehadiran->lapak_id) ? $kehadiran->lapak_id : '';
$current_jam_masuk = isset($kehadiran->jam_masuk) ? $kehadiran->jam_masuk : '';
$current_jam_keluar = isset($kehadiran->jam_keluar) ? $kehadiran->jam_keluar : '';
$current_keterangan = isset($kehadiran->keterangan) ? $kehadiran->keterangan : '';
?>

<!-- External CSS -->
<link rel="stylesheet" href="<?= base_url('assets/css/custom/kehadiran/edit.css'); ?>">

<!-- Content Header -->
<section class="content-header">
    <div class="container-fluid">
        <div class="row mb-2">
            <div class="col-sm-6">
                <h1><i class="fas fa-edit text-warning"></i> Edit Data Kehadiran</h1>
            </div>
            <div class="col-sm-6">
                <ol class="breadcrumb float-sm-right">
                    <li class="breadcrumb-item"><a href="<?= base_url('dashboard') ?>">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="<?= base_url('kehadiran') ?>">Kehadiran</a></li>
                    <li class="breadcrumb-item active">Edit</li>
                </ol>
            </div>
        </div>
    </div>
</section>

<!-- Main content -->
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
            <!-- Form Card -->
            <div class="col-md-8">
                <div class="card card-warning card-outline">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-edit"></i> Form Edit Kehadiran
                        </h3>
                    </div>
                    
                    <?= form_open('kehadiran/update/'.$kehadiran->id, ['id' => 'formKehadiran', 'autocomplete' => 'off']) ?>
                        <div class="card-body">
                            
                            <!-- Info Karyawan Panel (Read Only) -->
                            <div class="card bg-light mb-3" id="infoKaryawan">
                                <div class="card-body py-3">
                                    <div class="row">
                                        <div class="col-md-3">
                                            <small class="text-muted">NIK</small>
                                            <div class="font-weight-bold"><?= htmlspecialchars($kehadiran->nik ?? '-') ?></div>
                                        </div>
                                        <div class="col-md-4">
                                            <small class="text-muted">Nama Karyawan</small>
                                            <div class="font-weight-bold h5 mb-0"><?= htmlspecialchars($kehadiran->nama_lengkap ?? '-') ?></div>
                                        </div>
                                        <div class="col-md-3">
                                            <small class="text-muted">Divisi</small>
                                            <div>
                                                <span class="badge badge-info"><?= htmlspecialchars($kehadiran->nama_divisi ?? '-') ?></span>
                                            </div>
                                        </div>
                                        <div class="col-md-2">
                                            <small class="text-muted">Status</small>
                                            <div>
                                                <?php 
                                                $status_karyawan = $kehadiran->status_karyawan ?? 'tetap';
                                                $badge_status = $status_karyawan == 'tetap' ? 'success' : 'warning';
                                                ?>
                                                <span class="badge badge-<?= $badge_status ?>"><?= ucfirst($status_karyawan) ?></span>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <!-- Info Tanggal -->
                                    <div class="row mt-2">
                                        <div class="col-md-6">
                                            <small class="text-muted">
                                                <i class="fas fa-calendar"></i> Tanggal Kehadiran
                                            </small>
                                            <div class="font-weight-bold text-primary">
                                                <?= date('l, d F Y', strtotime($kehadiran->tanggal)) ?>
                                            </div>
                                        </div>
                                        <?php if (!empty($kehadiran->nama_lapak)): ?>
                                        <div class="col-md-6">
                                            <small class="text-muted">
                                                <i class="fas fa-store"></i> Lapak Tercatat
                                            </small>
                                            <div>
                                                <span class="badge badge-success">
                                                    <?= htmlspecialchars(($kehadiran->kode_lapak ?? '') . ' - ' . ($kehadiran->nama_lapak ?? '')) ?>
                                                </span>
                                            </div>
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>

                            <!-- Status Kehadiran -->
                            <div class="form-group">
                                <label>
                                    <i class="fas fa-check-circle"></i> Status Kehadiran <span class="text-danger">*</span>
                                </label>
                                <div class="row">
                                    <div class="col-md-4">
                                        <div class="custom-control custom-radio custom-control-inline-block mb-2">
                                            <input type="radio" class="custom-control-input" id="status_kerja" 
                                                   name="status" value="kerja" <?= $current_status == 'kerja' ? 'checked' : '' ?> required>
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
                                                   name="status" value="libur_wajib" <?= $current_status == 'libur_wajib' ? 'checked' : '' ?>>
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
                                                   name="status" value="libur_tambahan" <?= $current_status == 'libur_tambahan' ? 'checked' : '' ?>>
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
                                                   name="status" value="sakit" <?= $current_status == 'sakit' ? 'checked' : '' ?>>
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
                                                   name="status" value="izin" <?= $current_status == 'izin' ? 'checked' : '' ?>>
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
                                                   name="status" value="alpha" <?= $current_status == 'alpha' ? 'checked' : '' ?>>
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
                            <div id="sectionKerja" class="border rounded p-3 bg-light" style="<?= $current_status == 'kerja' ? '' : 'display: none;' ?>">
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
                                                   class="form-control" 
                                                   value="<?= $current_jam_masuk ? date('H:i', strtotime($current_jam_masuk)) : '08:00' ?>">
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="jam_keluar">
                                                <i class="fas fa-sign-out-alt text-danger"></i> Jam Keluar
                                            </label>
                                            <input type="time" name="jam_keluar" id="jam_keluar" 
                                                   class="form-control" 
                                                   value="<?= $current_jam_keluar ? date('H:i', strtotime($current_jam_keluar)) : '17:00' ?>">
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
                                                <?= ($current_lapak_id == $lapak->id) ? 'selected' : '' ?>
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
                                                           value="<?= number_format($current_omset, 0, '', '.') ?>"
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
                                                           value="<?= (int) $current_porsi ?>"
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
                                          maxlength="500"><?= htmlspecialchars($current_keterangan) ?></textarea>
                                <small class="text-muted">
                                    <span id="keteranganCount"><?= strlen($current_keterangan) ?></span>/500 karakter
                                </small>
                            </div>

                            <!-- Info Libur Massal -->
                            <?php if (!empty($kehadiran->is_libur_massal) && $kehadiran->is_libur_massal == 1): ?>
                            <div class="alert alert-info mt-3">
                                <i class="fas fa-info-circle"></i>
                                <strong>Catatan:</strong> Tanggal ini tercatat sebagai <strong>Libur Massal</strong>. 
                                Status libur akan otomatis diatur oleh sistem.
                            </div>
                            <?php endif; ?>

                        </div>
                        
                        <div class="card-footer">
                            <a href="<?= base_url('kehadiran') ?>" class="btn btn-secondary">
                                <i class="fas fa-arrow-left"></i> Kembali
                            </a>
                            <button type="submit" class="btn btn-warning float-right" id="btnSubmit">
                                <i class="fas fa-save"></i> Update
                            </button>
                            <button type="button" class="btn btn-outline-danger float-right mr-2" id="btnDelete"
                                    onclick="confirmDelete(<?= $kehadiran->id ?>)">
                                <i class="fas fa-trash"></i> Hapus
                            </button>
                        </div>
                    <?= form_close() ?>
                </div>
            </div>

            <!-- Sidebar -->
            <div class="col-md-4">
                
                <!-- Card Lapak Penugasan Karyawan -->
                <?php if (!empty($karyawan_lapak_list)): ?>
                <div class="card card-warning card-outline" id="cardLapakKaryawan">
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
                        <table class="table table-sm table-striped table-hover mb-0" id="tableLapakKaryawan">
                            <thead class="thead-dark">
                                <tr>
                                    <th>Lapak</th>
                                    <th class="text-center">Jenis</th>
                                    <th class="text-center" width="50">Pilih</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($karyawan_lapak_list as $lk): ?>
                                <?php 
                                $is_primary = isset($lk->is_primary) && $lk->is_primary == 1;
                                $is_selected = $current_lapak_id == $lk->lapak_id;
                                ?>
                                <tr class="<?= $is_primary ? 'table-success' : '' ?> <?= $is_selected ? 'selected' : '' ?>">
                                    <td>
                                        <strong><?= htmlspecialchars($lk->kode_lapak ?? '') ?></strong>
                                        <?php if ($is_primary): ?>
                                        <i class="fas fa-star text-warning" title="Primary"></i>
                                        <?php endif; ?>
                                        <br>
                                        <small class="text-muted"><?= htmlspecialchars($lk->nama_lapak ?? '') ?></small>
                                    </td>
                                    <td class="text-center">
                                        <?php
                                        $jenis = $lk->jenis_penugasan ?? 'tetap';
                                        $badge_class = 'secondary';
                                        if ($jenis == 'tetap') $badge_class = 'success';
                                        elseif ($jenis == 'rotasi') $badge_class = 'warning';
                                        elseif ($jenis == 'backup') $badge_class = 'secondary';
                                        elseif ($jenis == 'magang') $badge_class = 'info';
                                        ?>
                                        <span class="badge badge-<?= $badge_class ?>">
                                            <?= ucfirst($jenis) ?>
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <button type="button" class="btn btn-xs btn-primary btn-pilih-lapak" 
                                                onclick="pilihLapak(<?= $lk->lapak_id ?>)" title="Pilih">
                                            <i class="fas fa-check"></i>
                                        </button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="card-footer text-muted small">
                        <i class="fas fa-info-circle"></i> 
                        Klik tombol <i class="fas fa-check text-primary"></i> untuk memilih lapak
                    </div>
                </div>
                <?php endif; ?>
                
                <!-- Info Data Saat Ini -->
                <div class="card card-secondary card-outline">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-info-circle"></i> Data Tercatat
                        </h3>
                        <div class="card-tools">
                            <button type="button" class="btn btn-tool" data-card-widget="collapse">
                                <i class="fas fa-minus"></i>
                            </button>
                        </div>
                    </div>
                    <div class="card-body p-0">
                        <table class="table table-sm table-borderless mb-0">
                            <tr>
                                <td width="40%"><i class="fas fa-check-circle"></i> Status</td>
                                <td>
                                    <?php
                                    $status_config = [
                                        'kerja' => ['success', 'Kerja', 'briefcase'],
                                        'libur_wajib' => ['primary', 'Libur Wajib', 'calendar-times'],
                                        'libur_tambahan' => ['secondary', 'Libur Tambahan', 'umbrella-beach'],
                                        'sakit' => ['warning', 'Sakit', 'hospital'],
                                        'izin' => ['info', 'Izin', 'file-alt'],
                                        'alpha' => ['danger', 'Alpha', 'times-circle']
                                    ];
                                    $cfg = $status_config[$current_status] ?? ['light', $current_status, 'question'];
                                    ?>
                                    <span class="badge badge-<?= $cfg[0] ?>">
                                        <i class="fas fa-<?= $cfg[2] ?>"></i> <?= $cfg[1] ?>
                                    </span>
                                </td>
                            </tr>
                            <tr>
                                <td><i class="fas fa-money-bill-wave"></i> Omset</td>
                                <td class="font-weight-bold text-success">
                                    Rp <?= number_format($current_omset, 0, ',', '.') ?>
                                </td>
                            </tr>
                            <tr>
                                <td><i class="fas fa-utensils"></i> Porsi</td>
                                <td class="font-weight-bold">
                                    <?= number_format($current_porsi, 0, ',', '.') ?> pcs
                                </td>
                            </tr>
                            <?php if (!empty($kehadiran->nama_lapak)): ?>
                            <tr>
                                <td><i class="fas fa-store"></i> Lapak</td>
                                <td>
                                    <span class="badge badge-success">
                                        <?= htmlspecialchars($kehadiran->kode_lapak ?? '') ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endif; ?>
                            <?php if (!empty($current_jam_masuk) || !empty($current_jam_keluar)): ?>
                            <tr>
                                <td><i class="fas fa-clock"></i> Jam Kerja</td>
                                <td>
                                    <?= $current_jam_masuk ? date('H:i', strtotime($current_jam_masuk)) : '-' ?>
                                    -
                                    <?= $current_jam_keluar ? date('H:i', strtotime($current_jam_keluar)) : '-' ?>
                                </td>
                            </tr>
                            <?php endif; ?>
                            <tr class="border-top">
                                <td><i class="fas fa-building"></i> Gaji Harian</td>
                                <td class="font-weight-bold text-primary">
                                    Rp <?= number_format($kehadiran->gaji_pokok_harian ?? 0, 0, ',', '.') ?>
                                </td>
                            </tr>
                            <tr>
                                <td><i class="fas fa-clock"></i> Terakhir Update</td>
                                <td class="small text-muted">
                                    <?= isset($kehadiran->updated_at) ? date('d/m/Y H:i', strtotime($kehadiran->updated_at)) : '-' ?>
                                </td>
                            </tr>
                        </table>
                    </div>
                    <div class="card-footer">
                        <div class="callout callout-info mb-0 py-2">
                            <small>
                                <i class="fas fa-trophy"></i> <strong>Bonus Bulanan:</strong>
                                Dihitung dari total omset bulan ini. Lihat detail di 
                                <a href="<?= base_url('kehadiran/detail/' . $kehadiran->karyawan_id) ?>">
                                    <strong>Detail Karyawan</strong>
                                </a>
                            </small>
                        </div>
                    </div>
                </div>

                <!-- Target Bonus -->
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
                                <?php if (!empty($target_bonus)): ?>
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
                        <a href="<?= base_url('kehadiran/add') ?>" class="btn btn-block btn-primary mb-2">
                            <i class="fas fa-plus"></i> Tambah Kehadiran Baru
                        </a>
                        <a href="<?= base_url('kehadiran/detail/' . $kehadiran->karyawan_id) ?>" class="btn btn-block btn-outline-info mb-2">
                            <i class="fas fa-user"></i> Detail Karyawan Ini
                        </a>
                        <a href="<?= base_url('kehadiran/rekap') ?>" class="btn btn-block btn-outline-success mb-2">
                            <i class="fas fa-chart-bar"></i> Rekap Bulanan
                        </a>
                        <a href="<?= base_url('kehadiran') ?>" class="btn btn-block btn-outline-secondary">
                            <i class="fas fa-list"></i> Kembali ke Daftar
                        </a>
                    </div>
                </div>
                
            </div>
        </div>
        
    </div>
</section>

<!-- External JS -->
<script src="<?= base_url('assets/js/custom/kehadiran/edit.js'); ?>"></script>

<!-- Initialize Script - Config only, no $(document).ready -->
<script>
// Set config immediately (before jQuery loads)
KehadiranEdit.init({
    baseUrl: '<?= base_url() ?>',
    csrfName: '<?= $this->security->get_csrf_token_name() ?>',
    csrfHash: '<?= $this->security->get_csrf_hash() ?>',
    kehadiranId: <?= $kehadiran->id ?>,
    karyawanId: <?= $kehadiran->karyawan_id ?>,
    currentLapakId: <?= $current_lapak_id ? $current_lapak_id : 'null' ?>
});
console.log('Kehadiran Edit config initialized');
</script>