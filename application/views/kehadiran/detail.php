<?php
/**
 * View: Detail Kehadiran Karyawan
 * @version 2.1 - Fixed jQuery Reference & Image Path
 * 
 * CHANGELOG v2.1:
 * - Fixed: jQuery reference issue (wait for jQuery)
 * - Fixed: Image path from assets/img/karyawan to uploads/karyawan
 * - Removed $(document).ready from inline script
 */
defined('BASEPATH') OR exit('No direct script access allowed');

// Initialize variables with defaults
$nama_bulan = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 
               'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
$hari_indo = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

$karyawan = isset($karyawan) ? $karyawan : null;
$kehadiran = isset($kehadiran) ? $kehadiran : [];
$rekap = isset($rekap) ? $rekap : null;
$lapak_aktif = isset($lapak_aktif) ? $lapak_aktif : null;
$lapak_dikunjungi = isset($lapak_dikunjungi) ? $lapak_dikunjungi : [];
$all_penugasan = isset($all_penugasan) ? $all_penugasan : [];
$calendar_data = isset($calendar_data) ? $calendar_data : [];
$bulan = isset($bulan) ? $bulan : date('m');
$tahun = isset($tahun) ? $tahun : date('Y');

// Safety check
if (!$karyawan) {
    echo '<div class="alert alert-danger">Data karyawan tidak ditemukan!</div>';
    return;
}

// Calculate derived values
$gaji_pokok_harian = isset($karyawan->gaji_pokok_harian) ? (float)$karyawan->gaji_pokok_harian : 0;
$jarak_tempuh_km = isset($karyawan->jarak_tempuh_km) ? (float)$karyawan->jarak_tempuh_km : 0;
$uang_bensin_per_km = isset($karyawan->uang_bensin_per_km) ? (float)$karyawan->uang_bensin_per_km : 0;
$uang_bensin_per_hari = $jarak_tempuh_km * $uang_bensin_per_km;

// Rekap values with defaults
$total_kerja = isset($rekap->total_kerja) ? (int)$rekap->total_kerja : 0;
$total_libur_wajib = isset($rekap->total_libur_wajib) ? (int)$rekap->total_libur_wajib : 0;
$total_libur_tambahan = isset($rekap->total_libur_tambahan) ? (int)$rekap->total_libur_tambahan : 0;
$total_sakit = isset($rekap->total_sakit) ? (int)$rekap->total_sakit : 0;
$total_izin = isset($rekap->total_izin) ? (int)$rekap->total_izin : 0;
$total_alpha = isset($rekap->total_alpha) ? (int)$rekap->total_alpha : 0;
$total_libur_massal = isset($rekap->total_libur_massal) ? (int)$rekap->total_libur_massal : 0;
$total_omset = isset($rekap->total_omset) ? (float)$rekap->total_omset : 0;
$total_porsi = isset($rekap->total_porsi) ? (int)$rekap->total_porsi : 0;
$total_bonus = isset($rekap->total_bonus) ? (float)$rekap->total_bonus : 0;
$total_lapak_dikunjungi = isset($rekap->total_lapak_dikunjungi) ? (int)$rekap->total_lapak_dikunjungi : count($lapak_dikunjungi);
$total_tidak_masuk = isset($rekap->total_tidak_masuk) ? (int)$rekap->total_tidak_masuk : ($total_sakit + $total_izin + $total_alpha);

// Calculate uang bensin bulanan (berdasarkan hari kerja)
$total_uang_bensin = $total_kerja * $uang_bensin_per_hari;
?>

<!-- External CSS -->
<link rel="stylesheet" href="<?= base_url('assets/css/custom/kehadiran/detail.css'); ?>">

<!-- Content Header -->
<section class="content-header">
    <div class="container-fluid">
        <div class="row mb-2">
            <div class="col-sm-6">
                <h1><i class="fas fa-user-clock"></i> Detail Kehadiran Karyawan</h1>
            </div>
            <div class="col-sm-6">
                <ol class="breadcrumb float-sm-right">
                    <li class="breadcrumb-item"><a href="<?= base_url('dashboard') ?>">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="<?= base_url('kehadiran') ?>">Kehadiran</a></li>
                    <li class="breadcrumb-item active">Detail</li>
                </ol>
            </div>
        </div>
    </div>
</section>

<!-- Main content -->
<section class="content">
    <div class="container-fluid">

        <!-- Flash Messages -->
        <?php if ($this->session->flashdata('success')): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            <i class="fas fa-check-circle"></i> <?= $this->session->flashdata('success') ?>
        </div>
        <?php endif; ?>
        
        <?php if ($this->session->flashdata('error')): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            <i class="fas fa-exclamation-circle"></i> <?= $this->session->flashdata('error') ?>
        </div>
        <?php endif; ?>

        <!-- Alert Info Bonus Bulanan -->
        <div class="alert alert-info alert-dismissible fade show">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            <h5><i class="fas fa-info-circle"></i> Informasi Perhitungan</h5>
            <ul class="mb-0">
                <li>Bonus dihitung berdasarkan <strong>total omset bulanan</strong>, bukan harian</li>
                <li>Uang bensin dihitung: <strong>Jarak (<?= number_format($jarak_tempuh_km, 1) ?> km) × Rp <?= number_format($uang_bensin_per_km, 0, ',', '.') ?>/km × Hari Kerja</strong></li>
                <li>Lihat perhitungan gaji lengkap di halaman <a href="<?= base_url('penggajian') ?>" class="alert-link"><strong>Penggajian</strong></a></li>
            </ul>
        </div>

        <div class="row">
            <!-- Profile Card -->
            <div class="col-md-4">
                <div class="card card-primary card-outline">
                    <div class="card-body box-profile">
                        <div class="text-center">
                            <!-- Image with proper fallback -->
                            <?php 
                            $foto = $karyawan->foto ?? '';
                            $foto_path = '';
                            if (!empty($foto) && $foto != 'default.png') {
                                $foto_path = base_url('uploads/karyawan/' . $foto);
                            } else {
                                $foto_path = base_url('assets/img/default-avatar.svg');
                            }
                            ?>
                            <img class="profile-user-img img-fluid img-circle" 
                                 src="<?= $foto_path ?>" 
                                 alt="Photo"
                                 onerror="this.src='<?= base_url('assets/img/default-avatar.svg') ?>'"
                                 style="width: 100px; height: 100px; object-fit: cover; border: 3px solid #adb5bd;">
                        </div>
                        <h3 class="profile-username text-center mt-3">
                            <?= htmlspecialchars($karyawan->nama_lengkap ?? '-') ?>
                        </h3>
                        <p class="text-muted text-center">
                            <span class="badge badge-secondary"><?= htmlspecialchars($karyawan->nik ?? '-') ?></span>
                            <?php if (!empty($karyawan->nama_divisi)): ?>
                            <span class="badge badge-info"><?= htmlspecialchars($karyawan->nama_divisi) ?></span>
                            <?php endif; ?>
                            <?php if (!empty($karyawan->status_karyawan) && $karyawan->status_karyawan != 'tetap'): ?>
                            <span class="badge badge-warning"><?= ucfirst($karyawan->status_karyawan) ?></span>
                            <?php endif; ?>
                        </p>

                        <ul class="list-group list-group-unbordered mb-3">
                            <li class="list-group-item d-flex justify-content-between">
                                <b><i class="fas fa-money-bill text-success"></i> Gaji Harian</b> 
                                <span>Rp <?= number_format($gaji_pokok_harian, 0, ',', '.') ?></span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between">
                                <b><i class="fas fa-road text-info"></i> Jarak Tempuh</b> 
                                <span><?= number_format($jarak_tempuh_km, 1) ?> km</span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between">
                                <b><i class="fas fa-gas-pump text-warning"></i> Bensin/km</b> 
                                <span>Rp <?= number_format($uang_bensin_per_km, 0, ',', '.') ?></span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between bg-light">
                                <b><i class="fas fa-calculator text-primary"></i> Bensin/Hari</b> 
                                <span class="font-weight-bold">Rp <?= number_format($uang_bensin_per_hari, 0, ',', '.') ?></span>
                            </li>
                        </ul>
                        
                        <!-- Info Lapak Aktif -->
                        <?php if ($lapak_aktif): ?>
                        <div class="callout callout-success">
                            <h6><i class="fas fa-store"></i> Lapak Penugasan Utama</h6>
                            <p class="mb-0">
                                <strong><?= htmlspecialchars($lapak_aktif->kode_lapak ?? '-') ?></strong><br>
                                <small><?= htmlspecialchars($lapak_aktif->nama_lapak ?? '-') ?></small>
                                <?php if (!empty($lapak_aktif->jenis_penugasan)): ?>
                                <br><span class="badge badge-sm badge-info mt-1"><?= ucfirst($lapak_aktif->jenis_penugasan) ?></span>
                                <?php endif; ?>
                            </p>
                        </div>
                        <?php else: ?>
                        <div class="callout callout-warning">
                            <h6><i class="fas fa-exclamation-triangle"></i> Belum Ada Penugasan</h6>
                            <p class="mb-0 small">Karyawan belum memiliki penugasan lapak aktif</p>
                        </div>
                        <?php endif; ?>
                        
                        <!-- Semua Penugasan -->
                        <?php if (!empty($all_penugasan) && count($all_penugasan) > 1): ?>
                        <div class="mt-2">
                            <small class="text-muted"><i class="fas fa-list"></i> Penugasan Lainnya:</small>
                            <ul class="list-unstyled mb-0 mt-1">
                                <?php foreach($all_penugasan as $pg): ?>
                                <?php if (!$pg->is_primary): ?>
                                <li class="small">
                                    <span class="badge badge-light"><?= htmlspecialchars($pg->kode_lapak) ?></span>
                                    <span class="text-muted"><?= ucfirst($pg->jenis_penugasan ?? 'backup') ?></span>
                                </li>
                                <?php endif; ?>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Period Filter -->
                <div class="card card-primary card-outline">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-calendar"></i> Pilih Periode</h3>
                    </div>
                    <div class="card-body">
                        <form method="get" action="<?= base_url('kehadiran/detail/'.$karyawan->id) ?>" id="formPeriode">
                            <div class="row">
                                <div class="col-6">
                                    <div class="form-group mb-2">
                                        <label class="small">Bulan</label>
                                        <select name="bulan" class="form-control form-control-sm">
                                            <?php for($i = 1; $i <= 12; $i++): ?>
                                            <option value="<?= str_pad($i, 2, '0', STR_PAD_LEFT) ?>" 
                                                    <?= $bulan == str_pad($i, 2, '0', STR_PAD_LEFT) ? 'selected' : '' ?>>
                                                <?= $nama_bulan[$i] ?>
                                            </option>
                                            <?php endfor; ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="form-group mb-2">
                                        <label class="small">Tahun</label>
                                        <select name="tahun" class="form-control form-control-sm">
                                            <?php for($i = date('Y'); $i >= date('Y')-5; $i--): ?>
                                            <option value="<?= $i ?>" <?= $tahun == $i ? 'selected' : '' ?>><?= $i ?></option>
                                            <?php endfor; ?>
                                        </select>
                                    </div>
                                </div>
                            </div>
                            <noscript>
                                <button type="submit" class="btn btn-primary btn-sm btn-block mt-2">
                                    <i class="fas fa-search"></i> Tampilkan
                                </button>
                            </noscript>
                        </form>
                    </div>
                </div>
                
                <!-- Lapak Dikunjungi Bulan Ini -->
                <?php if (!empty($lapak_dikunjungi)): ?>
                <div class="card card-warning card-outline">
                    <div class="card-header bg-warning">
                        <h3 class="card-title text-dark">
                            <i class="fas fa-map-marked-alt"></i> Lapak Dikunjungi
                        </h3>
                        <div class="card-tools">
                            <span class="badge badge-dark"><?= count($lapak_dikunjungi) ?> lapak</span>
                        </div>
                    </div>
                    <div class="card-body p-0">
                        <table class="table table-sm table-striped mb-0">
                            <thead>
                                <tr>
                                    <th>Lapak</th>
                                    <th class="text-center">Kunjungan</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($lapak_dikunjungi as $ldk): ?>
                                <tr>
                                    <td>
                                        <strong><?= htmlspecialchars($ldk->kode_lapak ?? '-') ?></strong><br>
                                        <small class="text-muted"><?= htmlspecialchars($ldk->nama_lapak ?? '-') ?></small>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge badge-info"><?= $ldk->total_kunjungan ?? 0 ?> hari</span>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="card-footer text-muted small py-2">
                        <i class="fas fa-info-circle"></i> 
                        Total <?= count($lapak_dikunjungi) ?> lapak dikunjungi bulan ini
                    </div>
                </div>
                <?php endif; ?>
                
                <!-- Quick Links -->
                <div class="card">
                    <div class="card-body p-2">
                        <a href="<?= base_url('kehadiran/add?karyawan_id='.$karyawan->id) ?>" class="btn btn-success btn-sm btn-block">
                            <i class="fas fa-plus"></i> Tambah Kehadiran
                        </a>
                        <a href="<?= base_url('karyawan/detail/'.$karyawan->id) ?>" class="btn btn-info btn-sm btn-block">
                            <i class="fas fa-user"></i> Profil Karyawan
                        </a>
                    </div>
                </div>
            </div>

            <div class="col-md-8">
                <!-- Summary Cards -->
                <div class="row">
                    <div class="col-md-3 col-6">
                        <div class="small-box bg-success">
                            <div class="inner">
                                <h3><?= $total_kerja ?></h3>
                                <p>Hari Kerja</p>
                            </div>
                            <div class="icon"><i class="fas fa-briefcase"></i></div>
                        </div>
                    </div>
                    <div class="col-md-3 col-6">
                        <div class="small-box bg-primary">
                            <div class="inner">
                                <h3><?= $total_libur_wajib + $total_libur_tambahan ?></h3>
                                <p>Hari Libur</p>
                            </div>
                            <div class="icon"><i class="fas fa-calendar-minus"></i></div>
                        </div>
                    </div>
                    <div class="col-md-3 col-6">
                        <div class="small-box bg-warning">
                            <div class="inner">
                                <h3><?= $total_sakit + $total_izin ?></h3>
                                <p>Sakit/Izin</p>
                            </div>
                            <div class="icon"><i class="fas fa-user-injured"></i></div>
                        </div>
                    </div>
                    <div class="col-md-3 col-6">
                        <div class="small-box bg-danger">
                            <div class="inner">
                                <h3><?= $total_alpha ?></h3>
                                <p>Alpha</p>
                            </div>
                            <div class="icon"><i class="fas fa-user-times"></i></div>
                        </div>
                    </div>
                </div>

                <!-- Summary Earnings -->
                <div class="card card-info card-outline">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-money-bill-wave"></i> Ringkasan Pendapatan - 
                            <?= $nama_bulan[(int)$bulan] ?> <?= $tahun ?>
                        </h3>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <table class="table table-sm table-borderless">
                                    <tr>
                                        <td><i class="fas fa-chart-line text-primary"></i> Total Omset</td>
                                        <td class="text-right font-weight-bold">
                                            Rp <?= number_format($total_omset, 0, ',', '.') ?>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td><i class="fas fa-boxes text-info"></i> Total Porsi Terjual</td>
                                        <td class="text-right font-weight-bold">
                                            <?= number_format($total_porsi, 0, ',', '.') ?> porsi
                                        </td>
                                    </tr>
                                    <tr>
                                        <td><i class="fas fa-store text-success"></i> Lapak Dikunjungi</td>
                                        <td class="text-right font-weight-bold">
                                            <?= $total_lapak_dikunjungi ?> lapak
                                        </td>
                                    </tr>
                                </table>
                            </div>
                            <div class="col-md-6">
                                <table class="table table-sm table-borderless">
                                    <tr>
                                        <td><i class="fas fa-gas-pump text-warning"></i> Estimasi Uang Bensin</td>
                                        <td class="text-right font-weight-bold">
                                            Rp <?= number_format($total_uang_bensin, 0, ',', '.') ?>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td colspan="2">
                                            <small class="text-muted">
                                                <?= $total_kerja ?> hari × Rp <?= number_format($uang_bensin_per_hari, 0, ',', '.') ?>/hari
                                            </small>
                                        </td>
                                    </tr>
                                    <tr class="border-top">
                                        <td><strong><i class="fas fa-trophy text-success"></i> Bonus Bulanan</strong></td>
                                        <td class="text-right">
                                            <span class="badge badge-<?= $total_bonus > 0 ? 'success' : 'secondary' ?> p-2" style="font-size: 14px;">
                                                <?php if ($total_bonus > 0): ?>
                                                    🏆 Rp <?= number_format($total_bonus, 0, ',', '.') ?>
                                                <?php else: ?>
                                                    Tidak ada bonus
                                                <?php endif; ?>
                                            </span>
                                        </td>
                                    </tr>
                                    <?php if (isset($rekap->nama_target) && $rekap->nama_target != 'Tidak ada target'): ?>
                                    <tr>
                                        <td colspan="2">
                                            <small class="text-muted">Target: <?= htmlspecialchars($rekap->nama_target) ?></small>
                                        </td>
                                    </tr>
                                    <?php endif; ?>
                                </table>
                            </div>
                        </div>
                        
                        <hr>
                        
                        <!-- Estimasi Gaji -->
                        <div class="callout callout-success">
                            <div class="row align-items-center">
                                <div class="col-md-6">
                                    <strong><i class="fas fa-calculator"></i> Estimasi Gaji Pokok:</strong>
                                    <br>
                                    <small class="text-muted">
                                        <?= $total_kerja ?> hari × Rp <?= number_format($gaji_pokok_harian, 0, ',', '.') ?>
                                    </small>
                                </div>
                                <div class="col-md-6 text-right">
                                    <?php $gaji_pokok = $total_kerja * $gaji_pokok_harian; ?>
                                    <h4 class="mb-0 text-success">Rp <?= number_format($gaji_pokok, 0, ',', '.') ?></h4>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Estimasi Total Pendapatan -->
                        <div class="callout callout-info">
                            <div class="row align-items-center">
                                <div class="col-md-6">
                                    <strong><i class="fas fa-wallet"></i> Estimasi Total Pendapatan:</strong>
                                    <br>
                                    <small class="text-muted">
                                        Gaji + Bensin + Bonus
                                    </small>
                                </div>
                                <div class="col-md-6 text-right">
                                    <?php $total_pendapatan = $gaji_pokok + $total_uang_bensin + $total_bonus; ?>
                                    <h4 class="mb-0 text-primary">Rp <?= number_format($total_pendapatan, 0, ',', '.') ?></h4>
                                </div>
                            </div>
                        </div>
                        
                        <div class="text-center mt-3">
                            <a href="<?= base_url('kehadiran/rekap?bulan='.$bulan.'&tahun='.$tahun) ?>" class="btn btn-primary">
                                <i class="fas fa-chart-bar"></i> Lihat Rekap Semua Karyawan
                            </a>
                            <a href="<?= base_url('penggajian?bulan='.$bulan.'&tahun='.$tahun.'&karyawan_id='.$karyawan->id) ?>" class="btn btn-success">
                                <i class="fas fa-file-invoice-dollar"></i> Lihat Slip Gaji
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Rekap Detail Card -->
                <div class="card card-secondary card-outline">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-clipboard-list"></i> Rekap Detail Kehadiran</h3>
                        <div class="card-tools">
                            <button type="button" class="btn btn-tool" data-card-widget="collapse">
                                <i class="fas fa-minus"></i>
                            </button>
                        </div>
                    </div>
                    <div class="card-body p-0">
                        <table class="table table-sm mb-0">
                            <tr>
                                <td style="width: 40%;"><span class="badge badge-success">Kerja</span> Hari Kerja Efektif</td>
                                <td class="text-right font-weight-bold"><?= $total_kerja ?> hari</td>
                            </tr>
                            <tr>
                                <td><span class="badge badge-primary">Libur Wajib</span> Libur Mingguan</td>
                                <td class="text-right"><?= $total_libur_wajib ?> hari</td>
                            </tr>
                            <tr>
                                <td><span class="badge badge-info">Libur Tambahan</span> Di luar jatah</td>
                                <td class="text-right"><?= $total_libur_tambahan ?> hari</td>
                            </tr>
                            <tr>
                                <td><span class="badge badge-warning text-dark">Sakit</span> Tidak masuk sakit</td>
                                <td class="text-right"><?= $total_sakit ?> hari</td>
                            </tr>
                            <tr>
                                <td><span class="badge badge-secondary">Izin</span> Tidak masuk izin</td>
                                <td class="text-right"><?= $total_izin ?> hari</td>
                            </tr>
                            <tr class="bg-light">
                                <td><span class="badge badge-danger">Alpha</span> Tanpa keterangan</td>
                                <td class="text-right font-weight-bold text-danger"><?= $total_alpha ?> hari</td>
                            </tr>
                            <?php if ($total_libur_massal > 0): ?>
                            <tr>
                                <td><span class="badge badge-dark">Libur Massal</span> Libur bersama</td>
                                <td class="text-right"><?= $total_libur_massal ?> hari</td>
                            </tr>
                            <?php endif; ?>
                            <tr class="bg-light font-weight-bold">
                                <td>Total Tidak Masuk (S+I+A)</td>
                                <td class="text-right text-danger"><?= $total_tidak_masuk ?> hari</td>
                            </tr>
                        </table>
                    </div>
                </div>

                <!-- Daily Attendance Table -->
                <div class="card card-primary card-outline">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-table"></i> Riwayat Kehadiran Harian - 
                            <?= $nama_bulan[(int)$bulan] ?> <?= $tahun ?>
                        </h3>
                        <div class="card-tools">
                            <span class="badge badge-primary"><?= count($kehadiran) ?> data</span>
                        </div>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover table-striped mb-0" id="tableKehadiran">
                                <thead class="bg-primary text-white">
                                    <tr>
                                        <th style="width: 5%;" class="text-center">No</th>
                                        <th style="width: 12%;">Tanggal</th>
                                        <th style="width: 10%;">Hari</th>
                                        <th style="width: 12%;">Status</th>
                                        <th style="width: 18%;">Lapak</th>
                                        <th style="width: 15%;" class="text-right">Omset</th>
                                        <th style="width: 10%;" class="text-right">Porsi</th>
                                        <th style="width: 12%;">Jam Kerja</th>
                                        <th style="width: 6%;" class="text-center">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($kehadiran)): ?>
                                    <?php $no = 1; foreach($kehadiran as $row): ?>
                                    <?php
                                    $status_badges = [
                                        'kerja' => ['success', '✅ Kerja'],
                                        'libur_wajib' => ['primary', '📅 Libur'],
                                        'libur_tambahan' => ['info', '🗓️ Libur+'],
                                        'sakit' => ['warning', '🤒 Sakit'],
                                        'izin' => ['secondary', '📝 Izin'],
                                        'alpha' => ['danger', '❌ Alpha']
                                    ];
                                    $badge = isset($status_badges[$row->status]) ? $status_badges[$row->status] : ['light', $row->status];
                                    $is_kerja = ($row->status == 'kerja');
                                    $is_libur_massal = isset($row->is_libur_massal) && $row->is_libur_massal;
                                    ?>
                                    <tr class="<?= $is_libur_massal ? 'table-secondary' : '' ?>">
                                        <td class="text-center"><?= $no++ ?></td>
                                        <td>
                                            <?= date('d/m/Y', strtotime($row->tanggal)) ?>
                                            <?php if ($is_libur_massal): ?>
                                            <br><small class="badge badge-dark badge-sm">Libur Massal</small>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= $hari_indo[date('w', strtotime($row->tanggal))] ?></td>
                                        <td>
                                            <span class="badge badge-<?= $badge[0] ?>"><?= $badge[1] ?></span>
                                        </td>
                                        <td>
                                            <?php if (!empty($row->kode_lapak)): ?>
                                            <span class="badge badge-success">
                                                <?= htmlspecialchars($row->kode_lapak) ?>
                                            </span>
                                            <br><small class="text-muted"><?= htmlspecialchars($row->nama_lapak ?? '') ?></small>
                                            <?php else: ?>
                                            <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-right">
                                            <?php if ($is_kerja && ($row->omset_harian ?? 0) > 0): ?>
                                            <strong>Rp <?= number_format($row->omset_harian, 0, ',', '.') ?></strong>
                                            <?php elseif ($is_kerja): ?>
                                            <span class="text-warning">Rp 0</span>
                                            <?php else: ?>
                                            <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-right">
                                            <?php if ($is_kerja && ($row->target_penjualan ?? 0) > 0): ?>
                                            <?= number_format($row->target_penjualan, 0, ',', '.') ?>
                                            <?php elseif ($is_kerja): ?>
                                            <span class="text-muted">0</span>
                                            <?php else: ?>
                                            <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-center">
                                            <?php if ($is_kerja && !empty($row->jam_masuk)): ?>
                                            <small>
                                                <i class="fas fa-clock text-success"></i>
                                                <?= date('H:i', strtotime($row->jam_masuk)) ?>
                                                <?php if (!empty($row->jam_keluar)): ?>
                                                - <?= date('H:i', strtotime($row->jam_keluar)) ?>
                                                <?php endif; ?>
                                            </small>
                                            <?php else: ?>
                                            <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-center">
                                            <a href="<?= base_url('kehadiran/edit/'.$row->id) ?>" 
                                               class="btn btn-xs btn-warning" title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                        </td>
                                    </tr>
                                    <?php if (!empty($row->keterangan)): ?>
                                    <tr class="bg-light">
                                        <td></td>
                                        <td colspan="8">
                                            <small class="text-muted">
                                                <i class="fas fa-comment"></i> <?= htmlspecialchars($row->keterangan) ?>
                                            </small>
                                        </td>
                                    </tr>
                                    <?php endif; ?>
                                    <?php endforeach; ?>
                                    <?php else: ?>
                                    <tr>
                                        <td colspan="9" class="text-center py-5">
                                            <i class="fas fa-inbox fa-3x text-muted mb-3 d-block"></i>
                                            <p class="text-muted mb-3">Tidak ada data kehadiran untuk periode ini</p>
                                            <a href="<?= base_url('kehadiran/add?karyawan_id='.$karyawan->id) ?>" class="btn btn-primary">
                                                <i class="fas fa-plus"></i> Tambah Kehadiran
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endif; ?>
                                </tbody>
                                <?php if (!empty($kehadiran)): ?>
                                <tfoot class="bg-light font-weight-bold">
                                    <tr>
                                        <td colspan="5" class="text-right">TOTAL BULAN INI:</td>
                                        <td class="text-right bg-info text-white">
                                            Rp <?= number_format($total_omset, 0, ',', '.') ?>
                                        </td>
                                        <td class="text-right">
                                            <?= number_format($total_porsi, 0, ',', '.') ?>
                                        </td>
                                        <td colspan="2" class="text-center">
                                            <small>
                                                <?= $total_kerja ?> hari kerja
                                            </small>
                                        </td>
                                    </tr>
                                </tfoot>
                                <?php endif; ?>
                            </table>
                        </div>
                    </div>
                    <div class="card-footer">
                        <div class="row">
                            <div class="col-md-6">
                                <a href="<?= base_url('kehadiran') ?>" class="btn btn-secondary">
                                    <i class="fas fa-arrow-left"></i> Kembali ke Daftar
                                </a>
                            </div>
                            <div class="col-md-6 text-right">
                                <a href="<?= base_url('kehadiran/rekap?bulan='.$bulan.'&tahun='.$tahun) ?>" 
                                   class="btn btn-info">
                                    <i class="fas fa-chart-bar"></i> Lihat Rekap Lengkap
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
    </div>
</section>

<!-- External JS -->
<script src="<?= base_url('assets/js/custom/kehadiran/detail.js'); ?>"></script>

<!-- Initialize Script - Config only, no $(document).ready -->
<script>
// Set config immediately (before jQuery loads)
KehadiranDetail.init({
    baseUrl: '<?= base_url() ?>',
    karyawanId: <?= $karyawan->id ?>,
    bulan: '<?= $bulan ?>',
    tahun: '<?= $tahun ?>'
});
console.log('Kehadiran Detail config initialized');
</script>