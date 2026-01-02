<?php
/**
 * View: Rekap Kehadiran Bulanan
 * @version 2.1 - Fixed jQuery Reference
 * 
 * CHANGELOG v2.1:
 * - Fixed: jQuery reference issue (wait for jQuery)
 * - Removed $(document).ready from inline script
 */
defined('BASEPATH') OR exit('No direct script access allowed');

$nama_bulan = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 
               'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

// Initialize variables with proper defaults
$lapak_list = isset($lapak_list) ? $lapak_list : [];
$rekap_lapak = isset($rekap_lapak) ? $rekap_lapak : [];
$rekap = isset($rekap) ? $rekap : [];
$divisi_list = isset($divisi_list) ? $divisi_list : [];
$stats = isset($stats) ? $stats : null;
$filter_bulan = isset($filter_bulan) ? $filter_bulan : date('m');
$filter_tahun = isset($filter_tahun) ? $filter_tahun : date('Y');
$filter_divisi_id = isset($filter_divisi_id) ? $filter_divisi_id : '';
$filter_lapak_id = isset($filter_lapak_id) ? $filter_lapak_id : '';

// Pre-calculate totals
$total_kerja = 0;
$total_libur_wajib = 0;
$total_libur_tambahan = 0;
$total_sakit = 0;
$total_izin = 0;
$total_alpha = 0;
$total_omset = 0;
$total_bonus = 0;
$total_porsi = 0;

if (!empty($rekap)) {
    foreach($rekap as $row) {
        $total_kerja += isset($row->total_kerja) ? (int)$row->total_kerja : 0;
        $total_libur_wajib += isset($row->total_libur_wajib) ? (int)$row->total_libur_wajib : 0;
        $total_libur_tambahan += isset($row->total_libur_tambahan) ? (int)$row->total_libur_tambahan : 0;
        $total_sakit += isset($row->total_sakit) ? (int)$row->total_sakit : 0;
        $total_izin += isset($row->total_izin) ? (int)$row->total_izin : 0;
        $total_alpha += isset($row->total_alpha) ? (int)$row->total_alpha : 0;
        $total_omset += isset($row->total_omset) ? (float)$row->total_omset : 0;
        $total_bonus += isset($row->total_bonus) ? (float)$row->total_bonus : 0;
        $total_porsi += isset($row->total_porsi) ? (int)$row->total_porsi : 0;
    }
}
?>

<!-- External CSS -->
<link rel="stylesheet" href="<?= base_url('assets/css/custom/kehadiran/rekap.css'); ?>">

<!-- Content Header -->
<section class="content-header">
    <div class="container-fluid">
        <div class="row mb-2">
            <div class="col-sm-6">
                <h1><i class="fas fa-chart-bar"></i> Rekap Kehadiran</h1>
            </div>
            <div class="col-sm-6">
                <ol class="breadcrumb float-sm-right">
                    <li class="breadcrumb-item"><a href="<?= base_url('dashboard') ?>">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="<?= base_url('kehadiran') ?>">Kehadiran</a></li>
                    <li class="breadcrumb-item active">Rekap</li>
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

        <!-- Info Alert -->
        <div class="alert alert-info alert-dismissible fade show">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            <strong><i class="fas fa-info-circle"></i> Informasi:</strong> 
            Bonus dihitung berdasarkan total omset bulanan.
            <br><small class="text-muted">* Porsi = jumlah pcs/porsi terjual | Omset = total penjualan dalam rupiah</small>
        </div>

        <!-- Filter Card -->
        <div class="card card-primary card-outline">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-filter"></i> Filter Periode</h3>
                <div class="card-tools">
                    <button type="button" class="btn btn-tool" data-card-widget="collapse">
                        <i class="fas fa-minus"></i>
                    </button>
                </div>
            </div>
            <div class="card-body">
                <form method="get" action="<?= base_url('kehadiran/rekap') ?>" id="formFilter">
                    <div class="row">
                        <div class="col-md-2">
                            <div class="form-group">
                                <label><i class="fas fa-calendar"></i> Bulan</label>
                                <select name="bulan" class="form-control">
                                    <?php for($i = 1; $i <= 12; $i++): ?>
                                    <option value="<?= str_pad($i, 2, '0', STR_PAD_LEFT) ?>" 
                                            <?= $filter_bulan == str_pad($i, 2, '0', STR_PAD_LEFT) ? 'selected' : '' ?>>
                                        <?= $nama_bulan[$i] ?>
                                    </option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                        </div>
                        
                        <div class="col-md-2">
                            <div class="form-group">
                                <label><i class="fas fa-calendar-alt"></i> Tahun</label>
                                <select name="tahun" class="form-control">
                                    <?php for($i = date('Y'); $i >= date('Y')-5; $i--): ?>
                                    <option value="<?= $i ?>" <?= $filter_tahun == $i ? 'selected' : '' ?>><?= $i ?></option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                        </div>
                        
                        <div class="col-md-2">
                            <div class="form-group">
                                <label><i class="fas fa-building"></i> Divisi</label>
                                <select name="divisi_id" class="form-control">
                                    <option value="">Semua Divisi</option>
                                    <?php foreach($divisi_list as $d): ?>
                                    <option value="<?= $d->id ?>" <?= $filter_divisi_id == $d->id ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($d->nama_divisi) ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        
                        <div class="col-md-2">
                            <div class="form-group">
                                <label><i class="fas fa-store"></i> Lapak</label>
                                <select name="lapak_id" class="form-control">
                                    <option value="">Semua Lapak</option>
                                    <?php foreach($lapak_list as $l): ?>
                                    <option value="<?= $l->id ?>" <?= $filter_lapak_id == $l->id ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($l->kode_lapak . ' - ' . $l->nama_lapak) ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>&nbsp;</label>
                                <div class="btn-group btn-block">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-search"></i> Filter
                                    </button>
                                    <a href="<?= base_url('kehadiran/export_excel?bulan='.$filter_bulan.'&tahun='.$filter_tahun.($filter_divisi_id ? '&divisi_id='.$filter_divisi_id : '').($filter_lapak_id ? '&lapak_id='.$filter_lapak_id : '')) ?>" 
                                       class="btn btn-success">
                                        <i class="fas fa-file-excel"></i> Export
                                    </a>
                                    <a href="<?= base_url('kehadiran/print_rekap?bulan='.$filter_bulan.'&tahun='.$filter_tahun.($filter_divisi_id ? '&divisi_id='.$filter_divisi_id : '').($filter_lapak_id ? '&lapak_id='.$filter_lapak_id : '')) ?>" 
                                       class="btn btn-secondary" target="_blank">
                                        <i class="fas fa-print"></i> Print
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Statistics Summary -->
        <?php if ($stats): ?>
        <div class="row">
            <div class="col-lg-3 col-6">
                <div class="info-box bg-gradient-success">
                    <span class="info-box-icon"><i class="fas fa-users"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">Total Karyawan</span>
                        <span class="info-box-number"><?= number_format($stats->total_karyawan ?? 0) ?></span>
                        <span class="progress-description">
                            <?= number_format($stats->total_hari ?? 0) ?> hari data
                        </span>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="info-box bg-gradient-primary">
                    <span class="info-box-icon"><i class="fas fa-briefcase"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">Total Hari Kerja</span>
                        <span class="info-box-number"><?= number_format($stats->total_kerja ?? 0) ?></span>
                        <span class="progress-description">
                            <?= number_format($stats->total_lapak_aktif ?? 0) ?> lapak aktif
                        </span>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="info-box bg-gradient-warning">
                    <span class="info-box-icon"><i class="fas fa-money-bill-wave"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">Total Omset</span>
                        <span class="info-box-number"><?= number_format(($stats->total_omset ?? 0) / 1000000, 1) ?> Jt</span>
                        <span class="progress-description">
                            Rp <?= number_format($stats->total_omset ?? 0, 0, ',', '.') ?>
                        </span>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="info-box bg-gradient-danger">
                    <span class="info-box-icon"><i class="fas fa-user-times"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">Tidak Masuk</span>
                        <span class="info-box-number"><?= number_format(($stats->total_sakit ?? 0) + ($stats->total_izin ?? 0) + ($stats->total_alpha ?? 0)) ?></span>
                        <span class="progress-description">
                            S:<?= $stats->total_sakit ?? 0 ?> I:<?= $stats->total_izin ?? 0 ?> A:<?= $stats->total_alpha ?? 0 ?>
                        </span>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Rekap Per Lapak -->
        <?php if (!empty($rekap_lapak)): ?>
        <div class="card card-warning card-outline">
            <div class="card-header bg-warning">
                <h3 class="card-title text-dark">
                    <i class="fas fa-store"></i> Rekap Per Lapak - <?= $nama_bulan[(int)$filter_bulan] ?> <?= $filter_tahun ?>
                </h3>
                <div class="card-tools">
                    <button type="button" class="btn btn-tool text-dark" data-card-widget="collapse">
                        <i class="fas fa-minus"></i>
                    </button>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-sm table-hover mb-0">
                        <thead class="bg-warning">
                            <tr>
                                <th class="text-center">#</th>
                                <th>Lapak</th>
                                <th>Jenis Lokasi</th>
                                <th>Kecamatan</th>
                                <th class="text-center">Hari Kerja</th>
                                <th class="text-center">Karyawan</th>
                                <th class="text-right">Total Omset</th>
                                <th class="text-right">Total Porsi</th>
                                <th class="text-right">Rata-rata/Hari</th>
                                <th class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $no_lapak = 1;
                            $grand_omset_lapak = 0;
                            $grand_porsi_lapak = 0;
                            $grand_hari_kerja_lapak = 0;
                            $grand_karyawan_lapak = 0;
                            
                            foreach($rekap_lapak as $rl): 
                                $rl_total_hari = isset($rl->total_hari_kerja) ? $rl->total_hari_kerja : 0;
                                $rl_total_omset = isset($rl->total_omset) ? $rl->total_omset : 0;
                                $rl_total_porsi = isset($rl->total_porsi) ? $rl->total_porsi : 0;
                                $rl_rata_omset = isset($rl->rata_omset) ? $rl->rata_omset : 0;
                                $rl_total_karyawan = isset($rl->total_karyawan) ? $rl->total_karyawan : 0;
                                
                                $grand_omset_lapak += $rl_total_omset;
                                $grand_porsi_lapak += $rl_total_porsi;
                                $grand_hari_kerja_lapak += $rl_total_hari;
                                $grand_karyawan_lapak += $rl_total_karyawan;
                            ?>
                            <tr>
                                <td class="text-center"><?= $no_lapak++ ?></td>
                                <td>
                                    <strong><?= htmlspecialchars($rl->kode_lapak ?? '-') ?></strong><br>
                                    <small class="text-muted"><?= htmlspecialchars($rl->nama_lapak ?? '-') ?></small>
                                </td>
                                <td>
                                    <?php 
                                    $jenis_badge = [
                                        'pusat' => 'primary',
                                        'cabang' => 'info',
                                        'kios' => 'warning',
                                        'gerobak' => 'secondary'
                                    ];
                                    $jenis = strtolower($rl->jenis_lokasi ?? 'kios');
                                    $badge_class = isset($jenis_badge[$jenis]) ? $jenis_badge[$jenis] : 'light';
                                    ?>
                                    <span class="badge badge-<?= $badge_class ?>">
                                        <?= ucfirst($rl->jenis_lokasi ?? '-') ?>
                                    </span>
                                </td>
                                <td><?= htmlspecialchars($rl->kecamatan ?? '-') ?></td>
                                <td class="text-center">
                                    <span class="badge badge-success"><?= number_format($rl_total_hari) ?></span>
                                </td>
                                <td class="text-center">
                                    <span class="badge badge-info"><?= number_format($rl_total_karyawan) ?></span>
                                </td>
                                <td class="text-right">
                                    <strong>Rp <?= number_format($rl_total_omset, 0, ',', '.') ?></strong>
                                </td>
                                <td class="text-right">
                                    <?= number_format($rl_total_porsi, 0, ',', '.') ?>
                                </td>
                                <td class="text-right">
                                    <small>Rp <?= number_format($rl_rata_omset, 0, ',', '.') ?></small>
                                </td>
                                <td class="text-center">
                                    <a href="<?= base_url('kehadiran/by_lapak/'.$rl->lapak_id.'?bulan='.$filter_bulan.'&tahun='.$filter_tahun) ?>" 
                                       class="btn btn-xs btn-info" title="Detail Lapak">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot class="bg-light font-weight-bold">
                            <tr>
                                <td colspan="4" class="text-right">TOTAL:</td>
                                <td class="text-center"><?= number_format($grand_hari_kerja_lapak) ?></td>
                                <td class="text-center"><?= number_format($grand_karyawan_lapak) ?></td>
                                <td class="text-right">Rp <?= number_format($grand_omset_lapak, 0, ',', '.') ?></td>
                                <td class="text-right"><?= number_format($grand_porsi_lapak, 0, ',', '.') ?></td>
                                <td class="text-right">
                                    <?php if ($grand_hari_kerja_lapak > 0): ?>
                                    <small>Rp <?= number_format($grand_omset_lapak / $grand_hari_kerja_lapak, 0, ',', '.') ?></small>
                                    <?php else: ?>
                                    <small>-</small>
                                    <?php endif; ?>
                                </td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
            <div class="card-footer">
                <a href="<?= base_url('kehadiran/statistik_lapak?bulan='.$filter_bulan.'&tahun='.$filter_tahun) ?>" 
                   class="btn btn-warning">
                    <i class="fas fa-chart-pie"></i> Lihat Statistik Lengkap Per Lapak
                </a>
            </div>
        </div>
        <?php endif; ?>

        <!-- Rekap Per Karyawan Table -->
        <div class="card card-primary card-outline">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="fas fa-users"></i> Rekap Kehadiran Per Karyawan - <?= $nama_bulan[(int)$filter_bulan] ?> <?= $filter_tahun ?>
                </h3>
                <div class="card-tools">
                    <button type="button" class="btn btn-tool" data-card-widget="collapse">
                        <i class="fas fa-minus"></i>
                    </button>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-bordered table-hover mb-0" id="rekapTable">
                        <thead class="bg-primary text-white">
                            <tr>
                                <th class="text-center" style="width: 40px;">No</th>
                                <th class="text-center" style="width: 80px;">NIK</th>
                                <th style="min-width: 150px;">Nama Karyawan</th>
                                <th class="text-center" style="width: 100px;">Divisi</th>
                                <th class="text-center" style="width: 120px;">Lapak</th>
                                <th class="text-center" style="width: 40px;" title="Kerja">K</th>
                                <th class="text-center" style="width: 40px;" title="Libur Wajib">LW</th>
                                <th class="text-center" style="width: 40px;" title="Libur Tambahan">LT</th>
                                <th class="text-center" style="width: 40px;" title="Sakit">S</th>
                                <th class="text-center" style="width: 40px;" title="Izin">I</th>
                                <th class="text-center" style="width: 40px;" title="Alpha">A</th>
                                <th class="text-center" style="width: 70px;">Porsi</th>
                                <th class="text-center" style="width: 110px;">Total Omset</th>
                                <th class="text-center" style="width: 100px;">Bonus</th>
                                <th class="text-center" style="width: 50px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($rekap)): ?>
                            <?php 
                            $no = 1;
                            foreach($rekap as $row): 
                                $row_kerja = isset($row->total_kerja) ? (int)$row->total_kerja : 0;
                                $row_libur_wajib = isset($row->total_libur_wajib) ? (int)$row->total_libur_wajib : 0;
                                $row_libur_tambahan = isset($row->total_libur_tambahan) ? (int)$row->total_libur_tambahan : 0;
                                $row_sakit = isset($row->total_sakit) ? (int)$row->total_sakit : 0;
                                $row_izin = isset($row->total_izin) ? (int)$row->total_izin : 0;
                                $row_alpha = isset($row->total_alpha) ? (int)$row->total_alpha : 0;
                                $row_omset = isset($row->total_omset) ? (float)$row->total_omset : 0;
                                $row_bonus = isset($row->total_bonus) ? (float)$row->total_bonus : 0;
                                $row_porsi = isset($row->total_porsi) ? (int)$row->total_porsi : 0;
                            ?>
                            <tr>
                                <td class="text-center"><?= $no++ ?></td>
                                <td class="text-center">
                                    <span class="badge badge-secondary"><?= htmlspecialchars($row->nik ?? '-') ?></span>
                                </td>
                                <td>
                                    <strong><?= htmlspecialchars($row->nama_lengkap ?? '-') ?></strong>
                                    <?php if (isset($row->status_karyawan) && $row->status_karyawan != 'tetap'): ?>
                                    <br><small class="text-muted"><?= ucfirst($row->status_karyawan) ?></small>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <?php if (!empty($row->nama_divisi)): ?>
                                    <span class="badge badge-info"><?= htmlspecialchars($row->nama_divisi) ?></span>
                                    <?php else: ?>
                                    <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <?php if (!empty($row->nama_lapak)): ?>
                                    <span class="badge badge-warning"><?= htmlspecialchars(substr($row->nama_lapak, 0, 15)) ?></span>
                                    <?php else: ?>
                                    <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <strong class="text-success"><?= $row_kerja ?></strong>
                                </td>
                                <td class="text-center">
                                    <?= $row_libur_wajib > 0 ? $row_libur_wajib : '-' ?>
                                </td>
                                <td class="text-center">
                                    <?= $row_libur_tambahan > 0 ? '<span class="text-info">'.$row_libur_tambahan.'</span>' : '-' ?>
                                </td>
                                <td class="text-center">
                                    <?= $row_sakit > 0 ? '<span class="text-warning">'.$row_sakit.'</span>' : '-' ?>
                                </td>
                                <td class="text-center">
                                    <?= $row_izin > 0 ? $row_izin : '-' ?>
                                </td>
                                <td class="text-center">
                                    <?= $row_alpha > 0 ? '<span class="text-danger font-weight-bold">'.$row_alpha.'</span>' : '-' ?>
                                </td>
                                <td class="text-right">
                                    <?php if ($row_porsi > 0): ?>
                                    <?= number_format($row_porsi, 0, ',', '.') ?>
                                    <?php else: ?>
                                    <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-right">
                                    <?php if ($row_omset > 0): ?>
                                    <strong>Rp <?= number_format($row_omset, 0, ',', '.') ?></strong>
                                    <?php else: ?>
                                    <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-right">
                                    <?php if ($row_bonus > 0): ?>
                                    <strong class="text-success">Rp <?= number_format($row_bonus, 0, ',', '.') ?></strong>
                                    <?php else: ?>
                                    <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <a href="<?= base_url('kehadiran/detail/'.$row->karyawan_id.'?bulan='.$filter_bulan.'&tahun='.$filter_tahun) ?>" 
                                       class="btn btn-xs btn-info" title="Detail">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php else: ?>
                            <tr>
                                <td colspan="15" class="text-center py-5">
                                    <i class="fas fa-inbox fa-3x text-muted mb-3 d-block"></i>
                                    <p class="text-muted mb-2"><strong>Tidak Ada Data</strong></p>
                                    <a href="<?= base_url('kehadiran/add_bulk') ?>" class="btn btn-primary mt-2">
                                        <i class="fas fa-plus"></i> Input Kehadiran
                                    </a>
                                </td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                        <?php if (!empty($rekap)): ?>
                        <tfoot class="bg-light font-weight-bold">
                            <tr>
                                <td colspan="5" class="text-right">TOTAL</td>
                                <td class="text-center text-success"><?= number_format($total_kerja) ?></td>
                                <td class="text-center"><?= number_format($total_libur_wajib) ?></td>
                                <td class="text-center"><?= number_format($total_libur_tambahan) ?></td>
                                <td class="text-center text-warning"><?= number_format($total_sakit) ?></td>
                                <td class="text-center"><?= number_format($total_izin) ?></td>
                                <td class="text-center text-danger"><?= number_format($total_alpha) ?></td>
                                <td class="text-right"><?= number_format($total_porsi, 0, ',', '.') ?></td>
                                <td class="text-right">Rp <?= number_format($total_omset, 0, ',', '.') ?></td>
                                <td class="text-right text-success">Rp <?= number_format($total_bonus, 0, ',', '.') ?></td>
                                <td></td>
                            </tr>
                        </tfoot>
                        <?php endif; ?>
                    </table>
                </div>
            </div>
            <div class="card-footer">
                <a href="<?= base_url('kehadiran') ?>" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Kembali
                </a>
                <a href="<?= base_url('kehadiran/add_bulk') ?>" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Input Kehadiran
                </a>
                <span class="float-right text-muted">
                    <small>Total: <?= !empty($rekap) ? count($rekap) : 0 ?> karyawan</small>
                </span>
            </div>
        </div>

        <!-- Summary Cards & Charts -->
        <?php if (!empty($rekap)): ?>
        <div class="row">
            <div class="col-md-2 col-6">
                <div class="small-box bg-success">
                    <div class="inner">
                        <h3><?= number_format($total_kerja) ?></h3>
                        <p>Hari Kerja</p>
                    </div>
                    <div class="icon"><i class="fas fa-briefcase"></i></div>
                </div>
            </div>
            <div class="col-md-2 col-6">
                <div class="small-box bg-primary">
                    <div class="inner">
                        <h3><?= number_format($total_omset / 1000000, 1) ?><small>Jt</small></h3>
                        <p>Total Omset</p>
                    </div>
                    <div class="icon"><i class="fas fa-money-bill-wave"></i></div>
                </div>
            </div>
            <div class="col-md-2 col-6">
                <div class="small-box bg-warning">
                    <div class="inner">
                        <h3><?= number_format($total_porsi / 1000, 1) ?><small>Rb</small></h3>
                        <p>Total Porsi</p>
                    </div>
                    <div class="icon"><i class="fas fa-boxes"></i></div>
                </div>
            </div>
            <div class="col-md-2 col-6">
                <div class="small-box bg-info">
                    <div class="inner">
                        <h3><?= number_format($total_bonus / 1000000, 1) ?><small>Jt</small></h3>
                        <p>Total Bonus</p>
                    </div>
                    <div class="icon"><i class="fas fa-trophy"></i></div>
                </div>
            </div>
            <div class="col-md-2 col-6">
                <div class="small-box bg-secondary">
                    <div class="inner">
                        <h3><?= count($rekap) ?></h3>
                        <p>Karyawan</p>
                    </div>
                    <div class="icon"><i class="fas fa-users"></i></div>
                </div>
            </div>
            <div class="col-md-2 col-6">
                <div class="small-box bg-danger">
                    <div class="inner">
                        <h3><?= number_format($total_alpha) ?></h3>
                        <p>Total Alpha</p>
                    </div>
                    <div class="icon"><i class="fas fa-user-times"></i></div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-chart-bar"></i> Statistik Kehadiran</h3>
                    </div>
                    <div class="card-body">
                        <canvas id="chartKehadiran" height="250"></canvas>
                    </div>
                </div>
            </div>
            
            <?php if (!empty($rekap_lapak) && count($rekap_lapak) > 0): ?>
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-chart-pie"></i> Distribusi Omset Per Lapak</h3>
                    </div>
                    <div class="card-body">
                        <canvas id="chartOmsetLapak" height="250"></canvas>
                    </div>
                </div>
            </div>
            <?php else: ?>
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-info-circle"></i> Keterangan Status</h3>
                    </div>
                    <div class="card-body p-0">
                        <table class="table table-sm mb-0">
                            <tr>
                                <td><span class="badge badge-success">Kerja (K)</span></td>
                                <td>Karyawan masuk kerja</td>
                                <td class="text-right font-weight-bold"><?= number_format($total_kerja) ?> hari</td>
                            </tr>
                            <tr>
                                <td><span class="badge badge-primary">Libur Wajib (LW)</span></td>
                                <td>Libur rutin mingguan</td>
                                <td class="text-right font-weight-bold"><?= number_format($total_libur_wajib) ?> hari</td>
                            </tr>
                            <tr>
                                <td><span class="badge badge-info">Libur Tambahan (LT)</span></td>
                                <td>Libur di luar jatah</td>
                                <td class="text-right font-weight-bold"><?= number_format($total_libur_tambahan) ?> hari</td>
                            </tr>
                            <tr>
                                <td><span class="badge badge-warning text-dark">Sakit (S)</span></td>
                                <td>Tidak masuk karena sakit</td>
                                <td class="text-right font-weight-bold"><?= number_format($total_sakit) ?> hari</td>
                            </tr>
                            <tr>
                                <td><span class="badge badge-secondary">Izin (I)</span></td>
                                <td>Tidak masuk dengan izin</td>
                                <td class="text-right font-weight-bold"><?= number_format($total_izin) ?> hari</td>
                            </tr>
                            <tr>
                                <td><span class="badge badge-danger">Alpha (A)</span></td>
                                <td>Tanpa keterangan</td>
                                <td class="text-right font-weight-bold text-danger"><?= number_format($total_alpha) ?> hari</td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>

    </div>
</section>

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js"></script>

<!-- External JS -->
<script src="<?= base_url('assets/js/custom/kehadiran/rekap.js'); ?>"></script>

<!-- Initialize Script - Config only, no $(document).ready -->
<script>
// Set config immediately (before jQuery loads)
KehadiranRekap.init({
    baseUrl: '<?= base_url() ?>',
    filterBulan: '<?= $filter_bulan ?>',
    filterTahun: '<?= $filter_tahun ?>',
    chartData: {
        kehadiran: {
            kerja: <?= $total_kerja ?>,
            libur_wajib: <?= $total_libur_wajib ?>,
            libur_tambahan: <?= $total_libur_tambahan ?>,
            sakit: <?= $total_sakit ?>,
            izin: <?= $total_izin ?>,
            alpha: <?= $total_alpha ?>
        },
        lapak: [
            <?php if (!empty($rekap_lapak)): ?>
            <?php foreach($rekap_lapak as $index => $rl): ?>
            {
                kode_lapak: '<?= addslashes($rl->kode_lapak ?? '') ?>',
                nama_lapak: '<?= addslashes($rl->nama_lapak ?? '') ?>',
                total_omset: <?= isset($rl->total_omset) ? $rl->total_omset : 0 ?>
            }<?= $index < count($rekap_lapak) - 1 ? ',' : '' ?>
            <?php endforeach; ?>
            <?php endif; ?>
        ]
    }
});
console.log('Kehadiran Rekap config initialized');
</script>