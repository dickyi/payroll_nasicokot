<!-- 
    View: views/dashboard/super_admin.php
    Dashboard Super Admin - Terintegrasi dengan Header Template
    
    External CSS: assets/css/custom/dashboard/super_admin.css
    External JS: assets/js/custom/dashboard/super_admin.js
-->

<!-- Load Custom Dashboard CSS -->
<link rel="stylesheet" href="<?= base_url('assets/css/custom/dashboard/super_admin.css'); ?>">

<?php
// Helper function format rupiah
if (!function_exists('format_rp')) {
    function format_rp($angka) {
        return 'Rp ' . number_format($angka ?? 0, 0, ',', '.');
    }
}

// Default values untuk mencegah error
$quick_stats = $quick_stats ?? [];
$karyawan_stats = $karyawan_stats ?? [];
$kehadiran_today = $kehadiran_today ?? [];
$penggajian_stats = $penggajian_stats ?? [];
$summary_bulan = $summary_bulan ?? [];
$pinjaman_stats = $pinjaman_stats ?? [];
$notifications = $notifications ?? [];
$belum_absen = $belum_absen ?? [];
$pending_approvals = $pending_approvals ?? [];
$top_lapak = $top_lapak ?? [];
$chart_penggajian = $chart_penggajian ?? [];
$chart_kehadiran = $chart_kehadiran ?? [];
$chart_omset = $chart_omset ?? [];
?>

<!-- Main content -->
<section class="content">
    <div class="container-fluid">
        
        <!-- NOTIFICATIONS / ALERTS -->
        <?php if (!empty($notifications)): ?>
        <div class="row notifications-container">
            <div class="col-12">
                <?php foreach ($notifications as $notif): ?>
                <div class="alert alert-<?= $notif['type'] ?> alert-dismissible fade show">
                    <i class="<?= $notif['icon'] ?> mr-2"></i>
                    <?= $notif['message'] ?>
                    <a href="<?= $notif['url'] ?>" class="btn btn-sm btn-<?= $notif['type'] ?> ml-3">
                        Lihat <i class="fas fa-arrow-right"></i>
                    </a>
                    <button type="button" class="close" data-dismiss="alert">
                        <span>&times;</span>
                    </button>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- QUICK STATS CARDS - Row 1 -->
        <div class="row">
            <!-- Karyawan Aktif -->
            <div class="col-lg-3 col-6">
                <div class="small-box bg-gradient-primary">
                    <div class="inner">
                        <h3 data-stat="karyawan_aktif"><?= $quick_stats['karyawan_aktif'] ?? 0 ?></h3>
                        <p>Karyawan Aktif</p>
                    </div>
                    <div class="icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <a href="<?= base_url('karyawan') ?>" class="small-box-footer">
                        Lihat Detail <i class="fas fa-arrow-circle-right"></i>
                    </a>
                </div>
            </div>
            
            <!-- Hadir Hari Ini -->
            <div class="col-lg-3 col-6">
                <div class="small-box bg-gradient-success">
                    <div class="inner">
                        <h3 data-stat="hadir_hari_ini"><?= $quick_stats['hadir_hari_ini'] ?? 0 ?></h3>
                        <p>Hadir Hari Ini</p>
                    </div>
                    <div class="icon">
                        <i class="fas fa-user-check"></i>
                    </div>
                    <a href="<?= base_url('kehadiran') ?>" class="small-box-footer">
                        Lihat Detail <i class="fas fa-arrow-circle-right"></i>
                    </a>
                </div>
            </div>
            
            <!-- Omset Hari Ini -->
            <div class="col-lg-3 col-6">
                <div class="small-box bg-gradient-info">
                    <div class="inner">
                        <h3 style="font-size: 1.5rem;" data-stat="omset_hari_ini"><?= format_rp($quick_stats['omset_hari_ini'] ?? 0) ?></h3>
                        <p>Omset Hari Ini</p>
                    </div>
                    <div class="icon">
                        <i class="fas fa-cash-register"></i>
                    </div>
                    <a href="<?= base_url('lapak/omset') ?>" class="small-box-footer">
                        Lihat Detail <i class="fas fa-arrow-circle-right"></i>
                    </a>
                </div>
            </div>
            
            <!-- Pending Approval -->
            <div class="col-lg-3 col-6">
                <div class="small-box bg-gradient-warning">
                    <div class="inner">
                        <h3 data-stat="pending_approval"><?= $quick_stats['pending_approval'] ?? 0 ?></h3>
                        <p>Gaji Pending Approval</p>
                    </div>
                    <div class="icon">
                        <i class="fas fa-file-invoice-dollar"></i>
                    </div>
                    <a href="<?= base_url('penggajian/approval') ?>" class="small-box-footer">
                        Lihat Detail <i class="fas fa-arrow-circle-right"></i>
                    </a>
                </div>
            </div>
        </div>
        
        <!-- QUICK STATS CARDS - Row 2 -->
        <div class="row">
            <!-- Total Gaji Bulan Ini -->
            <div class="col-lg-3 col-6">
                <div class="info-box bg-gradient-success">
                    <span class="info-box-icon"><i class="fas fa-money-bill-wave"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">Total Gaji Bulan Ini</span>
                        <span class="info-box-number"><?= format_rp($quick_stats['total_gaji_bulan_ini'] ?? 0) ?></span>
                        <small><?= $penggajian_stats['jumlah_karyawan'] ?? 0 ?> karyawan digaji</small>
                    </div>
                </div>
            </div>
            
            <!-- Total Omset Bulan Ini -->
            <div class="col-lg-3 col-6">
                <div class="info-box bg-gradient-info">
                    <span class="info-box-icon"><i class="fas fa-chart-line"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">Omset Bulan Ini</span>
                        <span class="info-box-number"><?= format_rp($summary_bulan['total_omset'] ?? 0) ?></span>
                        <small>Rata-rata: <?= format_rp($summary_bulan['avg_omset'] ?? 0) ?>/hari</small>
                    </div>
                </div>
            </div>
            
            <!-- Total Lapak Aktif -->
            <div class="col-lg-3 col-6">
                <div class="info-box bg-gradient-warning">
                    <span class="info-box-icon"><i class="fas fa-store"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">Lapak Aktif</span>
                        <span class="info-box-number"><?= $quick_stats['lapak_aktif'] ?? 0 ?></span>
                        <small><a href="<?= base_url('lapak') ?>" class="text-dark">Kelola Lapak</a></small>
                    </div>
                </div>
            </div>
            
            <!-- Pinjaman Aktif -->
            <div class="col-lg-3 col-6">
                <div class="info-box bg-gradient-danger">
                    <span class="info-box-icon"><i class="fas fa-hand-holding-usd"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">Sisa Pinjaman</span>
                        <span class="info-box-number"><?= format_rp($pinjaman_stats['total_sisa_pinjaman'] ?? 0) ?></span>
                        <small><?= $pinjaman_stats['jumlah_peminjam'] ?? 0 ?> peminjam aktif</small>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- AKSI CEPAT -->
        <div class="row">
            <div class="col-12">
                <div class="card card-outline card-primary">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-bolt mr-2"></i>Aksi Cepat
                        </h3>
                        <div class="card-tools">
                            <button type="button" class="btn btn-tool" data-card-widget="collapse">
                                <i class="fas fa-minus"></i>
                            </button>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-lg-2 col-md-3 col-sm-4 col-6 mb-3">
                                <a href="<?= base_url('kehadiran/add') ?>" class="btn btn-app bg-primary w-100">
                                    <i class="fas fa-calendar-check"></i> Input Kehadiran
                                </a>
                            </div>
                            <div class="col-lg-2 col-md-3 col-sm-4 col-6 mb-3">
                                <a href="<?= base_url('karyawan/add') ?>" class="btn btn-app bg-success w-100">
                                    <i class="fas fa-user-plus"></i> Tambah Karyawan
                                </a>
                            </div>
                            <div class="col-lg-2 col-md-3 col-sm-4 col-6 mb-3">
                                <a href="<?= base_url('penggajian/proses') ?>" class="btn btn-app bg-info w-100">
                                    <i class="fas fa-calculator"></i> Proses Gaji
                                </a>
                            </div>
                            <div class="col-lg-2 col-md-3 col-sm-4 col-6 mb-3">
                                <a href="<?= base_url('penggajian/approval') ?>" class="btn btn-app bg-warning w-100">
                                    <i class="fas fa-check-circle"></i> Approval Gaji
                                </a>
                            </div>
                            <div class="col-lg-2 col-md-3 col-sm-4 col-6 mb-3">
                                <a href="<?= base_url('pinjaman/tambah') ?>" class="btn btn-app bg-danger w-100">
                                    <i class="fas fa-hand-holding-usd"></i> Input Pinjaman
                                </a>
                            </div>
                            <div class="col-lg-2 col-md-3 col-sm-4 col-6 mb-3">
                                <a href="<?= base_url('laporan/rekap_tahunan') ?>" class="btn btn-app bg-secondary w-100">
                                    <i class="fas fa-chart-pie"></i> Laporan
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- KEHADIRAN HARI INI & BELUM ABSEN -->
        <div class="row">
            <!-- Statistik Kehadiran Hari Ini -->
            <div class="col-md-6">
                <div class="card card-outline card-success">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-calendar-check mr-2"></i>Kehadiran Hari Ini
                        </h3>
                        <div class="card-tools">
                            <span class="badge badge-primary"><?= date('d M Y') ?></span>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="row text-center">
                            <div class="col-4 col-sm-2">
                                <div class="description-block border-right">
                                    <span class="description-text text-success">HADIR</span>
                                    <h5 class="description-header"><?= $kehadiran_today['hadir'] ?? 0 ?></h5>
                                </div>
                            </div>
                            <div class="col-4 col-sm-2">
                                <div class="description-block border-right">
                                    <span class="description-text text-info">LIBUR</span>
                                    <h5 class="description-header"><?= $kehadiran_today['libur'] ?? 0 ?></h5>
                                </div>
                            </div>
                            <div class="col-4 col-sm-2">
                                <div class="description-block border-right">
                                    <span class="description-text text-warning">SAKIT</span>
                                    <h5 class="description-header"><?= $kehadiran_today['sakit'] ?? 0 ?></h5>
                                </div>
                            </div>
                            <div class="col-4 col-sm-2">
                                <div class="description-block border-right">
                                    <span class="description-text text-secondary">IZIN</span>
                                    <h5 class="description-header"><?= $kehadiran_today['izin'] ?? 0 ?></h5>
                                </div>
                            </div>
                            <div class="col-4 col-sm-2">
                                <div class="description-block border-right">
                                    <span class="description-text text-danger">ALPHA</span>
                                    <h5 class="description-header"><?= $kehadiran_today['alpha'] ?? 0 ?></h5>
                                </div>
                            </div>
                            <div class="col-4 col-sm-2">
                                <div class="description-block">
                                    <span class="description-text text-muted">BELUM</span>
                                    <h5 class="description-header"><?= $kehadiran_today['belum_absen'] ?? 0 ?></h5>
                                </div>
                            </div>
                        </div>
                        <div class="mt-3">
                            <div class="progress progress-sm">
                                <div class="progress-bar bg-success" style="width: <?= $kehadiran_today['persentase'] ?? 0 ?>%"></div>
                            </div>
                            <small class="text-muted">Tingkat Kehadiran: <strong><?= $kehadiran_today['persentase'] ?? 0 ?>%</strong></small>
                        </div>
                    </div>
                    <div class="card-footer text-center">
                        <a href="<?= base_url('kehadiran/add') ?>" class="btn btn-sm btn-success">
                            <i class="fas fa-plus"></i> Input Kehadiran
                        </a>
                        <a href="<?= base_url('kehadiran') ?>" class="btn btn-sm btn-outline-success">
                            <i class="fas fa-list"></i> Lihat Semua
                        </a>
                    </div>
                </div>
            </div>
            
            <!-- Karyawan Belum Absen -->
            <div class="col-md-6">
                <div class="card card-outline card-warning">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-user-clock mr-2"></i>Belum Absen Hari Ini
                        </h3>
                        <div class="card-tools">
                            <span class="badge badge-warning"><?= count($belum_absen) ?> orang</span>
                        </div>
                    </div>
                    <div class="card-body p-0" style="max-height: 250px; overflow-y: auto;">
                        <?php if (!empty($belum_absen)): ?>
                        <ul class="list-group list-group-flush">
                            <?php foreach (array_slice($belum_absen, 0, 10) as $karyawan): ?>
                            <li class="list-group-item d-flex justify-content-between align-items-center py-2">
                                <div>
                                    <strong><?= $karyawan->nama_lengkap ?></strong>
                                    <br><small class="text-muted"><?= $karyawan->nama_divisi ?? '-' ?></small>
                                </div>
                                <span class="badge badge-secondary"><?= $karyawan->nik ?></span>
                            </li>
                            <?php endforeach; ?>
                        </ul>
                        <?php if (count($belum_absen) > 10): ?>
                        <div class="text-center py-2 bg-light">
                            <small class="text-muted">+ <?= count($belum_absen) - 10 ?> karyawan lainnya</small>
                        </div>
                        <?php endif; ?>
                        <?php else: ?>
                        <div class="empty-state">
                            <i class="fas fa-check-circle text-success"></i>
                            <p>Semua karyawan sudah absen!</p>
                        </div>
                        <?php endif; ?>
                    </div>
                    <?php if (!empty($belum_absen)): ?>
                    <div class="card-footer text-center">
                        <a href="<?= base_url('kehadiran/add') ?>" class="btn btn-sm btn-warning">
                            <i class="fas fa-calendar-plus"></i> Input Kehadiran Sekarang
                        </a>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- CHARTS ROW -->
        <div class="row">
            <!-- Chart Omset 7 Hari Terakhir -->
            <div class="col-md-8">
                <div class="card card-outline card-info">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-chart-area mr-2"></i>Omset 7 Hari Terakhir
                        </h3>
                        <div class="card-tools">
                            <button type="button" class="btn btn-tool" data-card-widget="collapse">
                                <i class="fas fa-minus"></i>
                            </button>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="chart-container" style="position: relative; height: 300px;">
                            <canvas id="chartOmset"></canvas>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Chart Kehadiran Bulan Ini -->
            <div class="col-md-4">
                <div class="card card-outline card-success">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-chart-pie mr-2"></i>Kehadiran Bulan Ini
                        </h3>
                        <div class="card-tools">
                            <button type="button" class="btn btn-tool" data-card-widget="collapse">
                                <i class="fas fa-minus"></i>
                            </button>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="chart-container" style="position: relative; height: 300px;">
                            <canvas id="chartKehadiran"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- PENDING APPROVALS & TOP LAPAK -->
        <div class="row">
            <!-- Pending Approvals -->
            <div class="col-md-6">
                <div class="card card-outline card-danger">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-file-invoice-dollar mr-2"></i>Gaji Menunggu Approval
                        </h3>
                        <div class="card-tools">
                            <span class="badge badge-danger"><?= count($pending_approvals) ?></span>
                        </div>
                    </div>
                    <div class="card-body p-0">
                        <?php if (!empty($pending_approvals)): ?>
                        <table class="table table-striped table-sm mb-0">
                            <thead>
                                <tr>
                                    <th>Karyawan</th>
                                    <th>Divisi</th>
                                    <th class="text-right">Gaji Bersih</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($pending_approvals as $gaji): ?>
                                <tr>
                                    <td>
                                        <strong><?= $gaji->nama_lengkap ?></strong>
                                        <br><small class="text-muted"><?= $gaji->nik ?></small>
                                    </td>
                                    <td><span class="badge badge-info"><?= $gaji->nama_divisi ?></span></td>
                                    <td class="text-right">
                                        <strong><?= format_rp($gaji->gaji_bersih ?? 0) ?></strong>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                        <?php else: ?>
                        <div class="empty-state">
                            <i class="fas fa-check-circle text-success"></i>
                            <p>Tidak ada gaji pending approval</p>
                        </div>
                        <?php endif; ?>
                    </div>
                    <?php if (!empty($pending_approvals)): ?>
                    <div class="card-footer text-center">
                        <a href="<?= base_url('penggajian/approval') ?>" class="btn btn-sm btn-danger">
                            <i class="fas fa-check-double"></i> Proses Approval
                        </a>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Top Lapak -->
            <div class="col-md-6">
                <div class="card card-outline card-warning">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-trophy mr-2"></i>Top 5 Lapak Bulan Ini
                        </h3>
                        <div class="card-tools">
                            <a href="<?= base_url('lapak/ranking') ?>" class="btn btn-tool">
                                <i class="fas fa-external-link-alt"></i>
                            </a>
                        </div>
                    </div>
                    <div class="card-body p-0">
                        <?php if (!empty($top_lapak)): ?>
                        <?php 
                        $max_omset = $top_lapak[0]->total_omset ?? 1;
                        $rank = 1;
                        ?>
                        <table class="table table-striped table-sm mb-0">
                            <tbody>
                                <?php foreach ($top_lapak as $lapak): ?>
                                <?php $persen = ($lapak->total_omset / $max_omset) * 100; ?>
                                <tr>
                                    <td width="40">
                                        <?php if ($rank == 1): ?>
                                            <span class="badge badge-warning"><i class="fas fa-crown"></i></span>
                                        <?php elseif ($rank == 2): ?>
                                            <span class="badge badge-secondary"><?= $rank ?></span>
                                        <?php elseif ($rank == 3): ?>
                                            <span class="badge badge-danger"><?= $rank ?></span>
                                        <?php else: ?>
                                            <span class="badge badge-light"><?= $rank ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <strong><?= $lapak->nama_lapak ?></strong>
                                        <div class="progress progress-xs mt-1">
                                            <div class="progress-bar bg-warning" style="width: <?= $persen ?>%"></div>
                                        </div>
                                    </td>
                                    <td class="text-right">
                                        <strong><?= format_rp($lapak->total_omset) ?></strong>
                                    </td>
                                </tr>
                                <?php $rank++; endforeach; ?>
                            </tbody>
                        </table>
                        <?php else: ?>
                        <div class="empty-state">
                            <i class="fas fa-store"></i>
                            <p>Belum ada data omset lapak</p>
                        </div>
                        <?php endif; ?>
                    </div>
                    <div class="card-footer text-center">
                        <a href="<?= base_url('lapak/omset') ?>" class="btn btn-sm btn-warning">
                            <i class="fas fa-chart-bar"></i> Lihat Semua Omset
                        </a>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- CHART PENGGAJIAN 6 BULAN -->
        <div class="row">
            <div class="col-12">
                <div class="card card-outline card-primary">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-chart-line mr-2"></i>Trend Penggajian 6 Bulan Terakhir
                        </h3>
                        <div class="card-tools">
                            <button type="button" class="btn btn-tool" data-card-widget="collapse">
                                <i class="fas fa-minus"></i>
                            </button>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="chart-container" style="position: relative; height: 350px;">
                            <canvas id="chartPenggajian"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- STATISTIK KARYAWAN -->
        <div class="row">
            <!-- By Divisi -->
            <div class="col-md-6">
                <div class="card card-outline card-secondary">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-building mr-2"></i>Karyawan per Divisi
                        </h3>
                    </div>
                    <div class="card-body p-0">
                        <?php if (!empty($karyawan_stats['by_divisi'])): ?>
                        <table class="table table-striped table-sm mb-0">
                            <tbody>
                                <?php foreach ($karyawan_stats['by_divisi'] as $divisi): ?>
                                <tr>
                                    <td><?= $divisi->nama_divisi ?></td>
                                    <td class="text-right">
                                        <span class="badge badge-primary"><?= $divisi->total ?> orang</span>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot class="bg-light">
                                <tr>
                                    <th>Total Aktif</th>
                                    <th class="text-right">
                                        <span class="badge badge-success"><?= $karyawan_stats['aktif'] ?? 0 ?> orang</span>
                                    </th>
                                </tr>
                            </tfoot>
                        </table>
                        <?php else: ?>
                        <div class="empty-state">
                            <i class="fas fa-building"></i>
                            <p>Belum ada data divisi</p>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <!-- By Status -->
            <div class="col-md-6">
                <div class="card card-outline card-secondary">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-user-tag mr-2"></i>Status Karyawan
                        </h3>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-4 text-center">
                                <div class="info-box-content">
                                    <span class="info-box-text">Aktif</span>
                                    <span class="info-box-number text-success"><?= $karyawan_stats['aktif'] ?? 0 ?></span>
                                </div>
                            </div>
                            <div class="col-4 text-center">
                                <div class="info-box-content">
                                    <span class="info-box-text">Non-Aktif</span>
                                    <span class="info-box-number text-warning"><?= $karyawan_stats['non_aktif'] ?? 0 ?></span>
                                </div>
                            </div>
                            <div class="col-4 text-center">
                                <div class="info-box-content">
                                    <span class="info-box-text">Resign</span>
                                    <span class="info-box-number text-danger"><?= $karyawan_stats['resign'] ?? 0 ?></span>
                                </div>
                            </div>
                        </div>
                        <hr>
                        <div class="row">
                            <?php if (!empty($karyawan_stats['by_status_karyawan'])): ?>
                            <?php foreach ($karyawan_stats['by_status_karyawan'] as $status): ?>
                            <div class="col-4 text-center">
                                <small class="text-muted"><?= ucfirst($status->status_karyawan) ?></small>
                                <h5><?= $status->total ?></h5>
                            </div>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
    </div>
</section>

<!-- Chart Data Variables (untuk diakses oleh JS) -->
<script>
    var BASE_URL = '<?= base_url() ?>';
    var CHART_OMSET = <?= json_encode($chart_omset) ?>;
    var CHART_KEHADIRAN = <?= json_encode($chart_kehadiran) ?>;
    var CHART_PENGGAJIAN = <?= json_encode($chart_penggajian) ?>;
</script>

<!-- Load Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<!-- Load Custom Dashboard JS -->
<script src="<?= base_url('assets/js/custom/dashboard/super_admin.js'); ?>"></script>