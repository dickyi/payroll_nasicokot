<!-- 
/**
 * View: Laporan Lapak
 * 
 * @version 2.0 - External CSS & JS
 * @update  26 Desember 2025
 */
-->

<?php
// Prepare data
$nama_bulan = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

// Hitung summary dari data
$total_omset = 0;
$total_lapak = count($ranking);
$total_biaya = 0;
$total_profit = 0;

foreach ($ranking as $row) {
    $total_omset += $row->total_omset ?? 0;
}
foreach ($biaya_operasional as $row) {
    $total_biaya += $row->total_biaya ?? 0;
}
foreach ($profit as $row) {
    $total_profit += $row->profit ?? 0;
}

$avg_omset = $total_lapak > 0 ? $total_omset / $total_lapak : 0;
$margin = $total_omset > 0 ? ($total_profit / $total_omset) * 100 : 0;

// Prepare ranking data for JavaScript
$ranking_js = [];
foreach ($ranking as $row) {
    $ranking_js[] = [
        'kode_lapak' => $row->kode_lapak,
        'nama_lapak' => $row->nama_lapak,
        'total_omset' => $row->total_omset ?? 0
    ];
}

// Calculate totals for footer
$total_bensin = 0;
$total_uang_bersih = 0;
foreach ($biaya_operasional as $row) {
    $total_bensin += $row->biaya_bensin ?? 0;
    $total_uang_bersih += $row->biaya_uang_bersih_alat ?? 0;
}
?>

<!-- External CSS -->
<link rel="stylesheet" href="<?= base_url('assets/css/custom/laporan/lapak.css') ?>">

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
                <form method="GET" action="<?= base_url('laporan/lapak') ?>" id="formFilter">
                    <div class="row">
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Bulan</label>
                                <select name="bulan" class="form-control">
                                    <?php for ($i = 1; $i <= 12; $i++): ?>
                                    <option value="<?= $i ?>" <?= $filter_bulan == $i ? 'selected' : '' ?>><?= $nama_bulan[$i] ?></option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Tahun</label>
                                <select name="tahun" class="form-control">
                                    <?php $current_year = date('Y'); for ($y = $current_year; $y >= $current_year - 5; $y--): ?>
                                    <option value="<?= $y ?>" <?= $filter_tahun == $y ? 'selected' : '' ?>><?= $y ?></option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>&nbsp;</label>
                                <div>
                                    <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i> Tampilkan</button>
                                    <a href="<?= base_url('laporan/lapak') ?>" class="btn btn-secondary"><i class="fas fa-sync"></i> Reset</a>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>&nbsp;</label>
                                <div><a href="<?= base_url('laporan/export_lapak?bulan=' . $filter_bulan . '&tahun=' . $filter_tahun) ?>" class="btn btn-success float-right"><i class="fas fa-file-excel"></i> Export Excel</a></div>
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
                    <div class="inner"><h3><?= $total_lapak ?></h3><p>Total Lapak</p></div>
                    <div class="icon"><i class="fas fa-store"></i></div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="small-box bg-success">
                    <div class="inner"><h3>Rp <?= number_format($total_omset / 1000000, 1) ?>jt</h3><p>Total Omset</p></div>
                    <div class="icon"><i class="fas fa-chart-line"></i></div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="small-box bg-warning">
                    <div class="inner"><h3>Rp <?= number_format($total_biaya / 1000000, 1) ?>jt</h3><p>Total Biaya Operasional</p></div>
                    <div class="icon"><i class="fas fa-money-bill-wave"></i></div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="small-box bg-<?= $total_profit >= 0 ? 'primary' : 'danger' ?>">
                    <div class="inner"><h3>Rp <?= number_format($total_profit / 1000000, 1) ?>jt</h3><p>Total Profit</p></div>
                    <div class="icon"><i class="fas fa-<?= $total_profit >= 0 ? 'arrow-up' : 'arrow-down' ?>"></i></div>
                </div>
            </div>
        </div>

        <!-- Additional Info -->
        <div class="row">
            <div class="col-lg-4 col-md-6">
                <div class="info-box">
                    <span class="info-box-icon bg-olive"><i class="fas fa-calculator"></i></span>
                    <div class="info-box-content"><span class="info-box-text">Rata-rata Omset/Lapak</span><span class="info-box-number">Rp <?= number_format($avg_omset, 0, ',', '.') ?></span></div>
                </div>
            </div>
            <div class="col-lg-4 col-md-6">
                <div class="info-box">
                    <span class="info-box-icon bg-teal"><i class="fas fa-percentage"></i></span>
                    <div class="info-box-content"><span class="info-box-text">Margin Profit</span><span class="info-box-number"><?= number_format($margin, 1) ?>%</span></div>
                </div>
            </div>
            <div class="col-lg-4 col-md-6">
                <div class="info-box">
                    <span class="info-box-icon bg-purple"><i class="fas fa-calendar-alt"></i></span>
                    <div class="info-box-content"><span class="info-box-text">Periode</span><span class="info-box-number"><?= $nama_bulan[$filter_bulan] ?> <?= $filter_tahun ?></span></div>
                </div>
            </div>
        </div>

        <!-- Charts Row -->
        <div class="row">
            <!-- Bar Chart Omset per Lapak -->
            <div class="col-md-8">
                <div class="card card-outline card-success">
                    <div class="card-header"><h3 class="card-title"><i class="fas fa-chart-bar"></i> Omset per Lapak</h3></div>
                    <div class="card-body"><canvas id="chartOmsetLapak" style="height: 300px;"></canvas></div>
                </div>
            </div>
            
            <!-- Pie Chart Distribusi -->
            <div class="col-md-4">
                <div class="card card-outline card-info">
                    <div class="card-header"><h3 class="card-title"><i class="fas fa-chart-pie"></i> Distribusi Omset</h3></div>
                    <div class="card-body"><canvas id="chartDistribusi" style="height: 300px;"></canvas></div>
                </div>
            </div>
        </div>

        <!-- Ranking & Profit Row -->
        <div class="row">
            <!-- Top Lapak Ranking -->
            <div class="col-md-6">
                <div class="card card-outline card-warning">
                    <div class="card-header"><h3 class="card-title"><i class="fas fa-trophy"></i> Ranking Lapak by Omset</h3></div>
                    <div class="card-body p-0">
                        <table class="table table-sm table-striped mb-0">
                            <thead class="bg-warning"><tr><th width="40" class="text-center">Rank</th><th>Nama Lapak</th><th class="text-right">Total Omset</th><th class="text-center">Kontribusi</th></tr></thead>
                            <tbody>
                                <?php if (!empty($ranking)): $rank = 1; foreach ($ranking as $row): $kontribusi = $total_omset > 0 ? (($row->total_omset ?? 0) / $total_omset) * 100 : 0; ?>
                                <tr>
                                    <td class="text-center"><?php if ($rank <= 3): ?><span class="badge badge-<?= $rank == 1 ? 'warning' : ($rank == 2 ? 'secondary' : 'danger') ?>" style="font-size: 14px;"><?php if ($rank == 1): ?><i class="fas fa-crown"></i><?php endif; ?> <?= $rank ?></span><?php else: ?><span class="badge badge-light"><?= $rank ?></span><?php endif; ?></td>
                                    <td><strong><?= htmlspecialchars($row->nama_lapak) ?></strong><br><small class="text-muted"><?= htmlspecialchars($row->kode_lapak) ?></small></td>
                                    <td class="text-right"><strong>Rp <?= number_format($row->total_omset ?? 0, 0, ',', '.') ?></strong></td>
                                    <td class="text-center"><span class="badge badge-info"><?= number_format($kontribusi, 1) ?>%</span></td>
                                </tr>
                                <?php $rank++; endforeach; else: ?>
                                    <tr><td colspan="4" class="text-center text-muted py-3">Tidak ada data ranking</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Profit per Lapak -->
            <div class="col-md-6">
                <div class="card card-outline card-primary">
                    <div class="card-header"><h3 class="card-title"><i class="fas fa-chart-line"></i> Profit per Lapak</h3></div>
                    <div class="card-body p-0">
                        <table class="table table-sm table-striped mb-0">
                            <thead class="bg-primary text-white"><tr><th>Nama Lapak</th><th class="text-right">Omset</th><th class="text-right">Biaya</th><th class="text-right">Profit</th><th class="text-center">Margin</th></tr></thead>
                            <tbody>
                                <?php if (!empty($profit)): foreach ($profit as $row): $profit_margin = ($row->total_omset ?? 0) > 0 ? (($row->profit ?? 0) / $row->total_omset) * 100 : 0; $profit_class = ($row->profit ?? 0) >= 0 ? 'success' : 'danger'; ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($row->nama_lapak) ?></strong><br><small class="text-muted"><?= htmlspecialchars($row->kode_lapak ?? '') ?></small></td>
                                    <td class="text-right"><small>Rp <?= number_format($row->total_omset ?? 0, 0, ',', '.') ?></small></td>
                                    <td class="text-right"><small class="text-danger">Rp <?= number_format($row->total_biaya ?? 0, 0, ',', '.') ?></small></td>
                                    <td class="text-right"><strong class="text-<?= $profit_class ?>"><?= ($row->profit ?? 0) < 0 ? '-' : '' ?>Rp <?= number_format(abs($row->profit ?? 0), 0, ',', '.') ?></strong></td>
                                    <td class="text-center"><span class="badge badge-<?= $profit_class ?>"><?= number_format($profit_margin, 1) ?>%</span></td>
                                </tr>
                                <?php endforeach; else: ?>
                                    <tr><td colspan="5" class="text-center text-muted py-3">Tidak ada data profit</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Biaya Operasional Table -->
        <div class="card card-outline card-danger">
            <div class="card-header"><h3 class="card-title"><i class="fas fa-file-invoice-dollar"></i> Detail Biaya Operasional per Lapak</h3></div>
            <div class="card-body">
                <div class="table-responsive">
                    <table id="tableBiayaOperasional" class="table table-bordered table-striped table-hover table-sm">
                        <thead class="bg-danger text-white">
                            <tr>
                                <th class="text-center" width="40">No</th>
                                <th>Kode</th>
                                <th>Nama Lapak</th>
                                <th class="text-right">Uang Bensin</th>
                                <th class="text-right">Uang Bersih Alat</th>
                                <th class="text-right">Total Biaya</th>
                                <th class="text-center" width="80">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($biaya_operasional)): $no = 1; foreach ($biaya_operasional as $row): ?>
                            <tr>
                                <td class="text-center"><?= $no++ ?></td>
                                <td><strong><?= htmlspecialchars($row->kode_lapak) ?></strong></td>
                                <td><?= htmlspecialchars($row->nama_lapak) ?></td>
                                <td class="text-right">Rp <?= number_format($row->biaya_bensin ?? 0, 0, ',', '.') ?></td>
                                <td class="text-right">Rp <?= number_format($row->biaya_uang_bersih_alat ?? 0, 0, ',', '.') ?></td>
                                <td class="text-right"><strong class="text-danger">Rp <?= number_format($row->total_biaya ?? 0, 0, ',', '.') ?></strong></td>
                                <td class="text-center"><a href="<?= base_url('laporan/performa_lapak/' . $row->lapak_id . '?bulan=' . $filter_bulan . '&tahun=' . $filter_tahun) ?>" class="btn btn-xs btn-info" title="Lihat Performa"><i class="fas fa-chart-line"></i></a></td>
                            </tr>
                            <?php endforeach; endif; ?>
                        </tbody>
                        <?php if (!empty($biaya_operasional)): ?>
                        <tfoot class="bg-light font-weight-bold">
                            <tr>
                                <td colspan="3" class="text-right">TOTAL</td>
                                <td class="text-right">Rp <?= number_format($total_bensin, 0, ',', '.') ?></td>
                                <td class="text-right">Rp <?= number_format($total_uang_bersih, 0, ',', '.') ?></td>
                                <td class="text-right">Rp <?= number_format($total_biaya, 0, ',', '.') ?></td>
                                <td></td>
                            </tr>
                        </tfoot>
                        <?php endif; ?>
                    </table>
                </div>
                
                <?php if (empty($biaya_operasional)): ?>
                <!-- Empty State -->
                <div class="text-center text-muted py-4">
                    <i class="fas fa-inbox fa-3x mb-3 d-block"></i>
                    <p>Tidak ada data biaya operasional</p>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Legend -->
        <div class="card">
            <div class="card-body py-2">
                <small class="text-muted">
                    <strong>Keterangan:</strong>
                    <span class="text-success ml-2"><i class="fas fa-arrow-up"></i> Profit Positif</span> = Lapak menguntungkan
                    <span class="text-danger ml-3"><i class="fas fa-arrow-down"></i> Profit Negatif</span> = Lapak merugi
                    <span class="ml-3">| <strong>Margin</strong> = (Profit / Omset) × 100%</span>
                </small>
            </div>
        </div>

    </div>
</section>

<!-- Chart.js CDN -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<!-- JavaScript Configuration -->
<script>
var LAPORAN_LAPAK_CONFIG = {
    baseUrl: <?= json_encode(base_url()) ?>,
    ranking: <?= json_encode($ranking_js) ?>,
    totalOmset: <?= json_encode($total_omset) ?>
};

if (typeof setLaporanLapakConfig === 'function') {
    setLaporanLapakConfig(LAPORAN_LAPAK_CONFIG);
}
</script>

<!-- External JavaScript -->
<script src="<?= base_url('assets/js/custom/laporan/lapak.js') ?>"></script>