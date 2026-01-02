<!-- 
/**
 * View: Laporan Pinjaman
 * 
 * @version 2.0 - External CSS & JS
 * @update  26 Desember 2025
 */
-->

<?php
// Hitung summary dari data
$total_pinjaman = 0;
$total_sisa = 0;
$total_terbayar = 0;
$pinjaman_aktif_count = 0;
$pinjaman_lunas_count = 0;
$pending_count = 0;
$ditolak_count = 0;

foreach ($laporan as $row) {
    $total_pinjaman += $row->jumlah_pinjaman ?? 0;
    $total_sisa += $row->sisa_pinjaman ?? 0;
    $total_terbayar += ($row->jumlah_pinjaman ?? 0) - ($row->sisa_pinjaman ?? 0);
    
    $status = $row->status ?? '';
    if ($status == 'aktif') $pinjaman_aktif_count++;
    elseif ($status == 'lunas') $pinjaman_lunas_count++;
    elseif ($status == 'pending') $pending_count++;
    elseif ($status == 'ditolak') $ditolak_count++;
}

// Chart data for JavaScript
$chart_status = [
    'aktif' => $pinjaman_aktif_count,
    'lunas' => $pinjaman_lunas_count,
    'pending' => $pending_count,
    'ditolak' => $ditolak_count
];

$chart_pembayaran = [
    'terbayar' => $total_terbayar,
    'sisa' => $total_sisa
];
?>

<!-- External CSS -->
<link rel="stylesheet" href="<?= base_url('assets/css/custom/laporan/pinjaman.css') ?>">

<!-- Main content -->
<section class="content">
    <div class="container-fluid">
        
        <!-- Filter Card -->
        <div class="card card-outline card-primary">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-filter"></i> Filter Laporan</h3>
                <div class="card-tools"><button type="button" class="btn btn-tool" data-card-widget="collapse"><i class="fas fa-minus"></i></button></div>
            </div>
            <div class="card-body">
                <form method="GET" action="<?= base_url('laporan/pinjaman') ?>" id="formFilter">
                    <div class="row">
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Karyawan</label>
                                <select name="karyawan_id" class="form-control select2">
                                    <option value="">-- Semua Karyawan --</option>
                                    <?php foreach ($karyawan_list as $karyawan): ?>
                                    <option value="<?= $karyawan->id ?>" <?= isset($filters['karyawan_id']) && $filters['karyawan_id'] == $karyawan->id ? 'selected' : '' ?>><?= htmlspecialchars($karyawan->nik) ?> - <?= htmlspecialchars($karyawan->nama_lengkap) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                <label>Status Pinjaman</label>
                                <select name="status" class="form-control">
                                    <option value="">-- Semua --</option>
                                    <option value="aktif" <?= isset($filters['status']) && $filters['status'] == 'aktif' ? 'selected' : '' ?>>Aktif</option>
                                    <option value="lunas" <?= isset($filters['status']) && $filters['status'] == 'lunas' ? 'selected' : '' ?>>Lunas</option>
                                    <option value="ditolak" <?= isset($filters['status']) && $filters['status'] == 'ditolak' ? 'selected' : '' ?>>Ditolak</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                <label>Periode Dari</label>
                                <input type="date" name="periode_awal" class="form-control" value="<?= isset($filters['periode_awal']) ? $filters['periode_awal'] : '' ?>">
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                <label>Periode Sampai</label>
                                <input type="date" name="periode_akhir" class="form-control" value="<?= isset($filters['periode_akhir']) ? $filters['periode_akhir'] : '' ?>">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>&nbsp;</label>
                                <div>
                                    <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i> Tampilkan</button>
                                    <a href="<?= base_url('laporan/pinjaman') ?>" class="btn btn-secondary"><i class="fas fa-sync"></i> Reset</a>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-12">
                            <div class="btn-group float-right">
                                <a href="<?= base_url('laporan/jadwal_cicilan') ?>" class="btn btn-info"><i class="fas fa-calendar-alt"></i> Jadwal Cicilan</a>
                                <a href="<?= base_url('laporan/export_pinjaman?status=' . (isset($filters['status']) ? $filters['status'] : 'aktif')) ?>" class="btn btn-success"><i class="fas fa-file-excel"></i> Export Excel</a>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Summary Cards -->
        <div class="row">
            <div class="col-lg-3 col-md-6">
                <div class="small-box bg-info">
                    <div class="inner"><h3><?= count($laporan) ?></h3><p>Total Pinjaman</p></div>
                    <div class="icon"><i class="fas fa-file-invoice-dollar"></i></div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="small-box bg-warning">
                    <div class="inner"><h3><?= $pinjaman_aktif_count ?></h3><p>Pinjaman Aktif</p></div>
                    <div class="icon"><i class="fas fa-clock"></i></div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="small-box bg-success">
                    <div class="inner"><h3><?= $pinjaman_lunas_count ?></h3><p>Sudah Lunas</p></div>
                    <div class="icon"><i class="fas fa-check-circle"></i></div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="small-box bg-danger">
                    <div class="inner"><h3>Rp <?= number_format($total_sisa / 1000000, 1) ?>jt</h3><p>Total Piutang</p></div>
                    <div class="icon"><i class="fas fa-exclamation-triangle"></i></div>
                </div>
            </div>
        </div>

        <!-- Additional Summary -->
        <div class="row">
            <div class="col-lg-4 col-md-6">
                <div class="info-box">
                    <span class="info-box-icon bg-primary"><i class="fas fa-money-bill-wave"></i></span>
                    <div class="info-box-content"><span class="info-box-text">Total Dana Dipinjamkan</span><span class="info-box-number">Rp <?= number_format($total_pinjaman, 0, ',', '.') ?></span></div>
                </div>
            </div>
            <div class="col-lg-4 col-md-6">
                <div class="info-box">
                    <span class="info-box-icon bg-success"><i class="fas fa-hand-holding-usd"></i></span>
                    <div class="info-box-content"><span class="info-box-text">Total Sudah Dibayar</span><span class="info-box-number">Rp <?= number_format($total_terbayar, 0, ',', '.') ?></span></div>
                </div>
            </div>
            <div class="col-lg-4 col-md-6">
                <div class="info-box">
                    <span class="info-box-icon bg-danger"><i class="fas fa-file-invoice"></i></span>
                    <div class="info-box-content"><span class="info-box-text">Sisa Harus Dibayar</span><span class="info-box-number">Rp <?= number_format($total_sisa, 0, ',', '.') ?></span></div>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Pinjaman Aktif Card -->
            <div class="col-md-6">
                <div class="card card-outline card-warning">
                    <div class="card-header"><h3 class="card-title"><i class="fas fa-exclamation-circle"></i> Pinjaman Aktif Terbesar</h3></div>
                    <div class="card-body p-0">
                        <table class="table table-sm table-striped mb-0">
                            <thead class="bg-warning"><tr><th width="30">#</th><th>Nama Karyawan</th><th class="text-right">Sisa Pinjaman</th><th class="text-center">Progress</th></tr></thead>
                            <tbody>
                                <?php if (!empty($pinjaman_aktif)): $rank = 1; foreach (array_slice($pinjaman_aktif, 0, 5) as $row): $progress = ($row->jumlah_pinjaman ?? 0) > 0 ? (($row->jumlah_pinjaman - $row->sisa_pinjaman) / $row->jumlah_pinjaman) * 100 : 0; ?>
                                <tr>
                                    <td><?= $rank++ ?></td>
                                    <td><strong><?= htmlspecialchars($row->nama_lengkap) ?></strong><br><small class="text-muted"><?= htmlspecialchars($row->nik) ?></small></td>
                                    <td class="text-right"><strong class="text-danger">Rp <?= number_format($row->sisa_pinjaman ?? 0, 0, ',', '.') ?></strong></td>
                                    <td style="width: 100px;"><div class="progress progress-sm"><div class="progress-bar bg-success" style="width: <?= $progress ?>%"></div></div><small class="text-muted"><?= number_format($progress, 0) ?>% lunas</small></td>
                                </tr>
                                <?php endforeach; else: ?>
                                    <tr><td colspan="4" class="text-center text-muted py-3">Tidak ada pinjaman aktif</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Piutang per Karyawan -->
            <div class="col-md-6">
                <div class="card card-outline card-danger">
                    <div class="card-header"><h3 class="card-title"><i class="fas fa-users"></i> Total Piutang per Karyawan</h3></div>
                    <div class="card-body p-0">
                        <table class="table table-sm table-striped mb-0">
                            <thead class="bg-danger text-white"><tr><th width="30">#</th><th>Nama Karyawan</th><th class="text-center">Jml Pinjaman</th><th class="text-right">Total Piutang</th></tr></thead>
                            <tbody>
                                <?php if (!empty($piutang_karyawan)): $rank = 1; foreach (array_slice($piutang_karyawan, 0, 5) as $row): ?>
                                <tr>
                                    <td><?= $rank++ ?></td>
                                    <td><strong><?= htmlspecialchars($row->nama_lengkap) ?></strong><br><small class="text-muted"><?= htmlspecialchars($row->nik) ?></small></td>
                                    <td class="text-center"><span class="badge badge-info"><?= $row->jumlah_pinjaman_aktif ?? 0 ?> pinjaman</span></td>
                                    <td class="text-right"><strong class="text-danger">Rp <?= number_format($row->total_piutang ?? 0, 0, ',', '.') ?></strong></td>
                                </tr>
                                <?php endforeach; else: ?>
                                    <tr><td colspan="4" class="text-center text-muted py-3">Tidak ada piutang</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Chart Row -->
        <div class="row">
            <div class="col-md-6">
                <div class="card card-outline card-info">
                    <div class="card-header"><h3 class="card-title"><i class="fas fa-chart-pie"></i> Distribusi Status Pinjaman</h3></div>
                    <div class="card-body"><canvas id="chartStatusPinjaman" style="height: 250px;"></canvas></div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card card-outline card-success">
                    <div class="card-header"><h3 class="card-title"><i class="fas fa-chart-bar"></i> Pembayaran vs Sisa</h3></div>
                    <div class="card-body"><canvas id="chartPembayaran" style="height: 250px;"></canvas></div>
                </div>
            </div>
        </div>

        <!-- Main Data Table -->
        <div class="card card-outline card-primary">
            <div class="card-header"><h3 class="card-title"><i class="fas fa-table"></i> Daftar Pinjaman</h3></div>
            <div class="card-body">
                <div class="table-responsive">
                    <table id="tablePinjaman" class="table table-bordered table-striped table-hover table-sm">
                        <thead class="bg-primary text-white">
                            <tr>
                                <th class="text-center" width="40">No</th>
                                <th>No. Pinjaman</th>
                                <th>NIK</th>
                                <th>Nama Karyawan</th>
                                <th>Tgl Pengajuan</th>
                                <th class="text-right">Jumlah Pinjaman</th>
                                <th class="text-right">Cicilan/Bulan</th>
                                <th class="text-center">Tenor</th>
                                <th class="text-right">Sisa Pinjaman</th>
                                <th class="text-center">Progress</th>
                                <th class="text-center">Status</th>
                                <th class="text-center" width="80">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($laporan)): $no = 1; foreach ($laporan as $row): 
                                $progress = ($row->jumlah_pinjaman ?? 0) > 0 ? (($row->jumlah_pinjaman - $row->sisa_pinjaman) / $row->jumlah_pinjaman) * 100 : 0;
                                $status = $row->status ?? 'pending';
                                $status_badge = ['pending' => 'secondary', 'disetujui' => 'info', 'aktif' => 'warning', 'lunas' => 'success', 'ditolak' => 'danger'];
                                $badge_class = $status_badge[$status] ?? 'secondary';
                            ?>
                            <tr>
                                <td class="text-center"><?= $no++ ?></td>
                                <td><strong><?= htmlspecialchars($row->no_pinjaman ?? '-') ?></strong></td>
                                <td><?= htmlspecialchars($row->nik) ?></td>
                                <td><?= htmlspecialchars($row->nama_lengkap) ?></td>
                                <td><?= date('d/m/Y', strtotime($row->tanggal_pengajuan ?? $row->created_at ?? 'now')) ?></td>
                                <td class="text-right">Rp <?= number_format($row->jumlah_pinjaman ?? 0, 0, ',', '.') ?></td>
                                <td class="text-right">Rp <?= number_format($row->cicilan_per_bulan ?? 0, 0, ',', '.') ?></td>
                                <td class="text-center"><?= $row->cicilan_terbayar ?? 0 ?>/<?= $row->tenor ?? 0 ?> bln</td>
                                <td class="text-right"><?php if ($status == 'lunas'): ?><span class="text-success"><i class="fas fa-check"></i> Lunas</span><?php else: ?><strong class="text-danger">Rp <?= number_format($row->sisa_pinjaman ?? 0, 0, ',', '.') ?></strong><?php endif; ?></td>
                                <td style="width: 100px;"><div class="progress progress-sm"><div class="progress-bar bg-<?= $progress >= 100 ? 'success' : ($progress >= 50 ? 'info' : 'warning') ?>" style="width: <?= min($progress, 100) ?>%"></div></div><small class="text-muted"><?= number_format($progress, 0) ?>%</small></td>
                                <td class="text-center"><span class="badge badge-<?= $badge_class ?>"><?= ucfirst($status) ?></span></td>
                                <td class="text-center"><a href="<?= base_url('laporan/history_cicilan/' . $row->id) ?>" class="btn btn-xs btn-info" title="History Cicilan"><i class="fas fa-history"></i></a></td>
                            </tr>
                            <?php endforeach; endif; ?>
                        </tbody>
                        <?php if (!empty($laporan)): ?>
                        <tfoot class="bg-light font-weight-bold">
                            <tr>
                                <td colspan="5" class="text-right">TOTAL</td>
                                <td class="text-right">Rp <?= number_format($total_pinjaman, 0, ',', '.') ?></td>
                                <td></td>
                                <td></td>
                                <td class="text-right">Rp <?= number_format($total_sisa, 0, ',', '.') ?></td>
                                <td colspan="3"></td>
                            </tr>
                        </tfoot>
                        <?php endif; ?>
                    </table>
                </div>
                
                <?php if (empty($laporan)): ?>
                <!-- Empty State -->
                <div class="text-center text-muted py-4">
                    <i class="fas fa-inbox fa-3x mb-3 d-block"></i>
                    <p>Tidak ada data pinjaman</p>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Legend -->
        <div class="card">
            <div class="card-body py-2">
                <small class="text-muted">
                    <strong>Keterangan Status:</strong>
                    <span class="badge badge-secondary ml-2">Pending</span> = Menunggu persetujuan
                    <span class="badge badge-info ml-2">Disetujui</span> = Sudah disetujui, belum dicairkan
                    <span class="badge badge-warning ml-2">Aktif</span> = Sedang berjalan (cicilan aktif)
                    <span class="badge badge-success ml-2">Lunas</span> = Sudah lunas
                    <span class="badge badge-danger ml-2">Ditolak</span> = Pengajuan ditolak
                </small>
            </div>
        </div>

    </div>
</section>

<!-- Chart.js CDN -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<!-- JavaScript Configuration -->
<script>
var LAPORAN_PINJAMAN_CONFIG = {
    baseUrl: <?= json_encode(base_url()) ?>,
    chartStatus: <?= json_encode($chart_status) ?>,
    chartPembayaran: <?= json_encode($chart_pembayaran) ?>
};

if (typeof setLaporanPinjamanConfig === 'function') {
    setLaporanPinjamanConfig(LAPORAN_PINJAMAN_CONFIG);
}
</script>

<!-- External JavaScript -->
<script src="<?= base_url('assets/js/custom/laporan/pinjaman.js') ?>"></script>