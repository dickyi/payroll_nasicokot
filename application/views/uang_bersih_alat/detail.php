<?php 
/**
 * View: Detail Uang Bersih Alat
 * 
 * @version 2.0 - External CSS & JS
 * @update  26 Desember 2025
 * 
 * Menampilkan detail lengkap data uang bersih alat
 * termasuk informasi karyawan, lapak, dan riwayat
 */
defined('BASEPATH') OR exit('No direct script access allowed'); 

// Initialize variables
$uba = isset($uba) ? $uba : null;
$riwayat = isset($riwayat) ? $riwayat : [];
$total_karyawan = isset($total_karyawan) ? $total_karyawan : 0;

$nama_bulan_arr = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

// Data dari $uba
$id = $uba ? $uba->id : 0;
$lapak_id = $uba ? $uba->lapak_id : '';
$kode_lapak = $uba && isset($uba->kode_lapak) ? $uba->kode_lapak : '-';
$nama_lapak = $uba && isset($uba->nama_lapak) ? $uba->nama_lapak : '-';
$karyawan_id = $uba ? $uba->karyawan_id : '';
$nik = $uba && isset($uba->nik) ? $uba->nik : '-';
$nama_lengkap = $uba && isset($uba->nama_lengkap) ? $uba->nama_lengkap : '-';
$nama_divisi = $uba && isset($uba->nama_divisi) ? $uba->nama_divisi : '-';
$bulan = $uba ? $uba->bulan : date('m');
$tahun = $uba ? $uba->tahun : date('Y');
$jumlah = $uba ? $uba->jumlah : 0;
$keterangan = $uba && isset($uba->keterangan) ? $uba->keterangan : '';
$created_at = $uba && isset($uba->created_at) ? $uba->created_at : null;
$updated_at = $uba && isset($uba->updated_at) ? $uba->updated_at : null;

// Prepare chart data
$chart_riwayat = array_reverse($riwayat);
$chart_labels = [];
$chart_data = [];
foreach ($chart_riwayat as $r) {
    $chart_labels[] = $nama_bulan_arr[$r->bulan] . ' ' . substr($r->tahun, 2);
    $chart_data[] = $r->jumlah;
}
?>

<!-- External CSS -->
<link rel="stylesheet" href="<?= base_url('assets/css/custom/uang_bersih_alat/detail.css') ?>">

<!-- Content Header -->
<section class="content-header">
    <div class="container-fluid">
        <div class="row mb-2">
            <div class="col-sm-6">
                <h1><i class="fas fa-info-circle"></i> Detail Uang Bersih Alat</h1>
            </div>
            <div class="col-sm-6">
                <ol class="breadcrumb float-sm-right">
                    <li class="breadcrumb-item"><a href="<?= base_url('dashboard') ?>">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="<?= base_url('uang_bersih_alat') ?>">Uang Bersih Alat</a></li>
                    <li class="breadcrumb-item active">Detail #<?= $id ?></li>
                </ol>
            </div>
        </div>
    </div>
</section>

<!-- Content -->
<section class="content">
    <div class="container-fluid">
        
        <!-- Alert Messages -->
        <?php if ($this->session->flashdata('success')): ?>
        <div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert">&times;</button><i class="icon fas fa-check"></i> <?= $this->session->flashdata('success') ?></div>
        <?php endif; ?>
        
        <?php if ($this->session->flashdata('error')): ?>
        <div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert">&times;</button><i class="icon fas fa-ban"></i> <?= $this->session->flashdata('error') ?></div>
        <?php endif; ?>
        
        <div class="row">
            
            <!-- Main Info Card -->
            <div class="col-lg-8">
                
                <!-- Detail Utama -->
                <div class="card card-primary card-outline">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-hand-holding-usd mr-2"></i> Informasi Uang Bersih Alat</h3>
                        <div class="card-tools"><span class="badge badge-primary badge-lg">ID: #<?= $id ?></span></div>
                    </div>
                    <div class="card-body">
                        
                        <div class="row">
                            <!-- Kolom Kiri -->
                            <div class="col-md-6">
                                
                                <!-- Periode -->
                                <div class="info-box bg-gradient-info mb-3">
                                    <span class="info-box-icon"><i class="fas fa-calendar-alt"></i></span>
                                    <div class="info-box-content">
                                        <span class="info-box-text">Periode</span>
                                        <span class="info-box-number"><?= $nama_bulan_arr[$bulan] ?> <?= $tahun ?></span>
                                    </div>
                                </div>
                                
                                <!-- Lapak -->
                                <div class="card card-outline card-info mb-3">
                                    <div class="card-header py-2"><h6 class="card-title mb-0"><i class="fas fa-store mr-2"></i> Informasi Lapak</h6></div>
                                    <div class="card-body py-2">
                                        <table class="table table-sm table-borderless mb-0">
                                            <tr><td width="100">Kode</td><td><span class="badge badge-info"><?= htmlspecialchars($kode_lapak) ?></span></td></tr>
                                            <tr><td>Nama</td><td><strong><?= htmlspecialchars($nama_lapak) ?></strong></td></tr>
                                        </table>
                                        <a href="<?= base_url('uang_bersih_alat/detail_lapak/' . $lapak_id) ?>" class="btn btn-xs btn-outline-info mt-2"><i class="fas fa-external-link-alt mr-1"></i> Lihat Semua Data Lapak Ini</a>
                                    </div>
                                </div>
                                
                            </div>
                            
                            <!-- Kolom Kanan -->
                            <div class="col-md-6">
                                
                                <!-- Jumlah/Nominal -->
                                <div class="info-box bg-gradient-success mb-3">
                                    <span class="info-box-icon"><i class="fas fa-money-bill-wave"></i></span>
                                    <div class="info-box-content">
                                        <span class="info-box-text">Jumlah/Nominal</span>
                                        <span class="info-box-number">Rp <?= number_format($jumlah, 0, ',', '.') ?></span>
                                    </div>
                                </div>
                                
                                <!-- Karyawan -->
                                <div class="card card-outline card-success mb-3">
                                    <div class="card-header py-2"><h6 class="card-title mb-0"><i class="fas fa-user mr-2"></i> Informasi Karyawan</h6></div>
                                    <div class="card-body py-2">
                                        <table class="table table-sm table-borderless mb-0">
                                            <tr><td width="100">NIK</td><td><span class="badge badge-secondary"><?= htmlspecialchars($nik) ?></span></td></tr>
                                            <tr><td>Nama</td><td><strong><?= htmlspecialchars($nama_lengkap) ?></strong></td></tr>
                                            <tr><td>Divisi</td><td><span class="badge badge-warning"><?= htmlspecialchars($nama_divisi) ?></span></td></tr>
                                        </table>
                                        <a href="<?= base_url('uang_bersih_alat/detail_karyawan/' . $karyawan_id) ?>" class="btn btn-xs btn-outline-success mt-2"><i class="fas fa-external-link-alt mr-1"></i> Lihat Semua Data Karyawan Ini</a>
                                    </div>
                                </div>
                                
                            </div>
                        </div>
                        
                        <!-- Keterangan -->
                        <?php if (!empty($keterangan)): ?>
                        <div class="callout callout-info">
                            <h6><i class="fas fa-sticky-note mr-2"></i> Keterangan:</h6>
                            <p class="mb-0"><?= nl2br(htmlspecialchars($keterangan)) ?></p>
                        </div>
                        <?php endif; ?>
                        
                        <!-- Total Periode -->
                        <div class="row mt-3">
                            <div class="col-12">
                                <div class="callout callout-success">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <h6><i class="fas fa-calculator mr-2"></i> Total Uang Bersih Alat Karyawan Ini</h6>
                                            <p class="mb-0">Periode <?= $nama_bulan_arr[$bulan] ?> <?= $tahun ?></p>
                                        </div>
                                        <div class="col-md-6 text-right">
                                            <h3 class="text-success mb-0">Rp <?= number_format($total_karyawan, 0, ',', '.') ?></h3>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                    </div>
                </div>
                
                <!-- Riwayat Karyawan -->
                <div class="card card-secondary card-outline">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-history mr-2"></i> Riwayat Uang Bersih Alat - <?= htmlspecialchars($nama_lengkap) ?></h3>
                        <div class="card-tools"><span class="badge badge-secondary"><?= count($riwayat) ?> data terakhir</span></div>
                    </div>
                    <div class="card-body p-0">
                        <?php if (count($riwayat) > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-hover table-striped mb-0">
                                <thead class="thead-light">
                                    <tr>
                                        <th width="50" class="text-center">#</th>
                                        <th>Periode</th>
                                        <th>Lapak</th>
                                        <th class="text-right">Jumlah</th>
                                        <th width="100" class="text-center">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php $no = 1; foreach ($riwayat as $r): ?>
                                    <tr class="<?= ($r->id == $id) ? 'table-primary' : '' ?>">
                                        <td class="text-center"><?= $no++ ?><?php if ($r->id == $id): ?><i class="fas fa-arrow-left text-primary ml-1" title="Data saat ini"></i><?php endif; ?></td>
                                        <td><strong><?= $nama_bulan_arr[$r->bulan] ?> <?= $r->tahun ?></strong></td>
                                        <td><span class="badge badge-info"><?= isset($r->kode_lapak) ? htmlspecialchars($r->kode_lapak) : '-' ?></span> <?= isset($r->nama_lapak) ? htmlspecialchars($r->nama_lapak) : '-' ?></td>
                                        <td class="text-right"><strong class="text-success">Rp <?= number_format($r->jumlah, 0, ',', '.') ?></strong></td>
                                        <td class="text-center">
                                            <?php if ($r->id == $id): ?>
                                            <span class="badge badge-primary">Ini</span>
                                            <?php else: ?>
                                            <a href="<?= base_url('uang_bersih_alat/detail/' . $r->id) ?>" class="btn btn-xs btn-info" title="Lihat Detail"><i class="fas fa-eye"></i></a>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                                <tfoot class="bg-light">
                                    <tr>
                                        <th colspan="3" class="text-right">Total Riwayat:</th>
                                        <th class="text-right text-success">Rp <?= number_format(array_sum(array_column($riwayat, 'jumlah')), 0, ',', '.') ?></th>
                                        <th></th>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                        <?php else: ?>
                        <div class="text-center py-4">
                            <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                            <p class="text-muted mb-0">Belum ada riwayat lainnya</p>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                
            </div>
            
            <!-- Sidebar -->
            <div class="col-lg-4">
                
                <!-- Action Buttons -->
                <div class="card card-primary">
                    <div class="card-header"><h3 class="card-title"><i class="fas fa-cogs mr-2"></i> Aksi</h3></div>
                    <div class="card-body">
                        <a href="<?= base_url('uang_bersih_alat/edit/' . $id) ?>" class="btn btn-warning btn-block mb-2"><i class="fas fa-edit mr-2"></i> Edit Data</a>
                        <button type="button" class="btn btn-danger btn-block mb-2" onclick="confirmDelete(<?= $id ?>)"><i class="fas fa-trash mr-2"></i> Hapus Data</button>
                        <hr>
                        <a href="<?= base_url('uang_bersih_alat?bulan=' . $bulan . '&tahun=' . $tahun) ?>" class="btn btn-default btn-block"><i class="fas fa-arrow-left mr-2"></i> Kembali ke Daftar</a>
                    </div>
                </div>
                
                <!-- Info Metadata -->
                <div class="card card-outline card-secondary">
                    <div class="card-header"><h3 class="card-title"><i class="fas fa-info mr-2"></i> Metadata</h3></div>
                    <div class="card-body p-0">
                        <table class="table table-sm table-striped mb-0">
                            <tr><td><i class="fas fa-hashtag mr-2"></i> ID</td><td class="text-right"><strong>#<?= $id ?></strong></td></tr>
                            <tr>
                                <td><i class="fas fa-plus-circle mr-2"></i> Dibuat</td>
                                <td class="text-right">
                                    <?php if ($created_at): ?>
                                    <small><?= date('d/m/Y', strtotime($created_at)) ?></small><br><small class="text-muted"><?= date('H:i:s', strtotime($created_at)) ?></small>
                                    <?php else: ?><small class="text-muted">-</small><?php endif; ?>
                                </td>
                            </tr>
                            <tr>
                                <td><i class="fas fa-edit mr-2"></i> Diubah</td>
                                <td class="text-right">
                                    <?php if ($updated_at): ?>
                                    <small><?= date('d/m/Y', strtotime($updated_at)) ?></small><br><small class="text-muted"><?= date('H:i:s', strtotime($updated_at)) ?></small>
                                    <?php else: ?><small class="text-muted">Belum pernah diubah</small><?php endif; ?>
                                </td>
                            </tr>
                        </table>
                    </div>
                </div>
                
                <!-- Quick Links -->
                <div class="card card-outline card-info">
                    <div class="card-header"><h3 class="card-title"><i class="fas fa-link mr-2"></i> Link Terkait</h3></div>
                    <div class="card-body">
                        <a href="<?= base_url('uang_bersih_alat/detail_karyawan/' . $karyawan_id) ?>" class="btn btn-outline-success btn-block btn-sm mb-2"><i class="fas fa-user mr-2"></i> Detail Karyawan: <?= htmlspecialchars($nama_lengkap) ?></a>
                        <a href="<?= base_url('uang_bersih_alat/detail_lapak/' . $lapak_id) ?>" class="btn btn-outline-info btn-block btn-sm mb-2"><i class="fas fa-store mr-2"></i> Detail Lapak: <?= htmlspecialchars($nama_lapak) ?></a>
                        <a href="<?= base_url('uang_bersih_alat/laporan_karyawan?karyawan_id=' . $karyawan_id) ?>" class="btn btn-outline-primary btn-block btn-sm mb-2"><i class="fas fa-file-alt mr-2"></i> Laporan Karyawan</a>
                        <a href="<?= base_url('uang_bersih_alat/laporan_lapak?lapak_id=' . $lapak_id) ?>" class="btn btn-outline-primary btn-block btn-sm"><i class="fas fa-file-alt mr-2"></i> Laporan Lapak</a>
                    </div>
                </div>
                
                <!-- Chart Summary (Mini) -->
                <div class="card card-outline card-warning">
                    <div class="card-header"><h3 class="card-title"><i class="fas fa-chart-bar mr-2"></i> Ringkasan Visual</h3></div>
                    <div class="card-body"><canvas id="chartRiwayat" height="200"></canvas></div>
                </div>
                
            </div>
            
        </div>
        
    </div>
</section>

<!-- Delete Form (Hidden) -->
<form id="deleteForm" action="<?= base_url('uang_bersih_alat/delete/' . $id) ?>" method="post" style="display:none;">
    <?= form_hidden($this->security->get_csrf_token_name(), $this->security->get_csrf_hash()) ?>
</form>

<!-- Chart.js CDN -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<!-- JavaScript Configuration -->
<script>
var UBA_DETAIL_CONFIG = {
    baseUrl: <?= json_encode(base_url()) ?>,
    ubaId: <?= json_encode($id) ?>,
    chartLabels: <?= json_encode($chart_labels) ?>,
    chartData: <?= json_encode($chart_data) ?>
};

if (typeof setUBADetailConfig === 'function') {
    setUBADetailConfig(UBA_DETAIL_CONFIG);
}
</script>

<!-- External JavaScript -->
<script src="<?= base_url('assets/js/custom/uang_bersih_alat/detail.js') ?>"></script>