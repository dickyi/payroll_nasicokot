<!-- 
/**
 * View: Laporan Bonus
 * 
 * @version 2.0 - External CSS & JS
 * @update  26 Desember 2025
 */
-->

<?php
// Prepare data
$nama_bulan = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

// Hitung total dari laporan
$total_omset = 0;
$total_bonus = 0;
$total_karyawan = count($laporan);
$karyawan_dapat_bonus = 0;

foreach ($laporan as $row) {
    $total_omset += $row->total_omset_bulanan ?? 0;
    $total_bonus += $row->bonus_amount ?? 0;
    if (($row->bonus_amount ?? 0) > 0) {
        $karyawan_dapat_bonus++;
    }
}

// Prepare pencapaian data for JavaScript
$pencapaian_js = [];
if (!empty($pencapaian_target)) {
    foreach ($pencapaian_target as $target) {
        $pencapaian_js[] = [
            'nama_target' => $target->nama_target,
            'jumlah_karyawan' => $target->jumlah_karyawan ?? 0
        ];
    }
}
?>

<!-- External CSS -->
<link rel="stylesheet" href="<?= base_url('assets/css/custom/laporan/bonus.css') ?>">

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
                <form method="GET" action="<?= base_url('laporan/bonus') ?>" id="formFilter">
                    <div class="row">
                        <div class="col-md-2">
                            <div class="form-group">
                                <label>Bulan</label>
                                <select name="bulan" class="form-control">
                                    <?php for ($i = 1; $i <= 12; $i++): ?>
                                    <option value="<?= $i ?>" <?= $filter_bulan == $i ? 'selected' : '' ?>><?= $nama_bulan[$i] ?></option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-2">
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
                                <label>Divisi</label>
                                <select name="divisi_id" class="form-control select2">
                                    <option value="">-- Semua Divisi --</option>
                                    <?php foreach ($divisi_list as $divisi): ?>
                                    <option value="<?= $divisi->id ?>" <?= isset($filters['divisi_id']) && $filters['divisi_id'] == $divisi->id ? 'selected' : '' ?>><?= htmlspecialchars($divisi->nama_divisi) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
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
                                <label>Status Pembayaran</label>
                                <select name="status_pembayaran" class="form-control">
                                    <option value="">-- Semua --</option>
                                    <option value="pending" <?= isset($filters['status_pembayaran']) && $filters['status_pembayaran'] == 'pending' ? 'selected' : '' ?>>Pending</option>
                                    <option value="dibayar" <?= isset($filters['status_pembayaran']) && $filters['status_pembayaran'] == 'dibayar' ? 'selected' : '' ?>>Dibayar</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-12">
                            <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i> Tampilkan</button>
                            <a href="<?= base_url('laporan/bonus') ?>" class="btn btn-secondary"><i class="fas fa-sync"></i> Reset</a>
                            <a href="<?= base_url('laporan/export_bonus?bulan=' . $filter_bulan . '&tahun=' . $filter_tahun) ?>" class="btn btn-success float-right"><i class="fas fa-file-excel"></i> Export Excel</a>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Summary Cards -->
        <div class="row">
            <div class="col-lg-3 col-md-6">
                <div class="small-box bg-info">
                    <div class="inner"><h3><?= $total_karyawan ?></h3><p>Total Karyawan</p></div>
                    <div class="icon"><i class="fas fa-users"></i></div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="small-box bg-success">
                    <div class="inner"><h3><?= $karyawan_dapat_bonus ?></h3><p>Dapat Bonus</p></div>
                    <div class="icon"><i class="fas fa-award"></i></div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="small-box bg-primary">
                    <div class="inner"><h3>Rp <?= number_format($total_omset / 1000000, 1) ?>jt</h3><p>Total Omset</p></div>
                    <div class="icon"><i class="fas fa-chart-line"></i></div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="small-box bg-warning">
                    <div class="inner"><h3>Rp <?= number_format($total_bonus / 1000000, 1) ?>jt</h3><p>Total Bonus</p></div>
                    <div class="icon"><i class="fas fa-money-bill-wave"></i></div>
                </div>
            </div>
        </div>

        <!-- Charts & Rankings Row -->
        <div class="row">
            <!-- Pencapaian Target Chart -->
            <div class="col-md-6">
                <div class="card card-outline card-info">
                    <div class="card-header"><h3 class="card-title"><i class="fas fa-chart-bar"></i> Pencapaian Target Bonus</h3></div>
                    <div class="card-body"><canvas id="chartPencapaian" style="height: 300px;"></canvas></div>
                </div>
            </div>
            
            <!-- Ranking Top 10 -->
            <div class="col-md-6">
                <div class="card card-outline card-success">
                    <div class="card-header"><h3 class="card-title"><i class="fas fa-trophy"></i> Top 10 Performer</h3></div>
                    <div class="card-body p-0">
                        <table class="table table-sm table-striped mb-0">
                            <thead class="bg-success text-white">
                                <tr><th width="40" class="text-center">Rank</th><th>Nama Karyawan</th><th>Divisi</th><th class="text-right">Omset</th><th class="text-right">Bonus</th></tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($ranking)): ?>
                                    <?php foreach ($ranking as $idx => $row): ?>
                                    <tr>
                                        <td class="text-center">
                                            <?php if ($idx < 3): ?>
                                                <span class="badge badge-<?= $idx == 0 ? 'warning' : ($idx == 1 ? 'secondary' : 'danger') ?>" style="font-size: 14px;"><?php if ($idx == 0): ?><i class="fas fa-crown"></i><?php endif; ?> <?= $idx + 1 ?></span>
                                            <?php else: ?>
                                                <span class="badge badge-light"><?= $idx + 1 ?></span>
                                            <?php endif; ?>
                                        </td>
                                        <td><strong><?= htmlspecialchars($row->nama_lengkap) ?></strong><?php if (!empty($row->nama_target)): ?><br><small class="text-success"><i class="fas fa-medal"></i> <?= htmlspecialchars($row->nama_target) ?></small><?php endif; ?></td>
                                        <td><small><?= htmlspecialchars($row->nama_divisi) ?></small></td>
                                        <td class="text-right"><small>Rp <?= number_format($row->total_omset_bulanan ?? 0, 0, ',', '.') ?></small></td>
                                        <td class="text-right"><strong class="text-success">Rp <?= number_format($row->bonus_amount ?? 0, 0, ',', '.') ?></strong></td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr><td colspan="5" class="text-center text-muted py-3">Tidak ada data ranking</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Target Bonus Table -->
        <div class="card card-outline card-warning">
            <div class="card-header"><h3 class="card-title"><i class="fas fa-bullseye"></i> Rekap Pencapaian per Level Target</h3></div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-striped">
                        <thead class="bg-warning">
                            <tr><th>Level Target</th><th class="text-right">Omset Min</th><th class="text-right">Omset Max</th><th class="text-right">Bonus per Orang</th><th class="text-center">Jumlah Karyawan</th><th class="text-right">Total Bonus Dibayar</th></tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($pencapaian_target)): ?>
                                <?php $grand_total_karyawan = 0; $grand_total_bonus = 0; foreach ($pencapaian_target as $target): $grand_total_karyawan += $target->jumlah_karyawan ?? 0; $grand_total_bonus += $target->total_bonus_dibayar ?? 0; ?>
                                <tr>
                                    <td><span class="badge badge-info"><?= htmlspecialchars($target->nama_target) ?></span></td>
                                    <td class="text-right">Rp <?= number_format($target->omset_min ?? 0, 0, ',', '.') ?></td>
                                    <td class="text-right"><?php if ($target->omset_max): ?>Rp <?= number_format($target->omset_max, 0, ',', '.') ?><?php else: ?><span class="text-muted">∞</span><?php endif; ?></td>
                                    <td class="text-right">Rp <?= number_format($target->bonus ?? 0, 0, ',', '.') ?></td>
                                    <td class="text-center"><?php if (($target->jumlah_karyawan ?? 0) > 0): ?><span class="badge badge-success"><?= $target->jumlah_karyawan ?> orang</span><?php else: ?><span class="badge badge-secondary">0</span><?php endif; ?></td>
                                    <td class="text-right"><strong>Rp <?= number_format($target->total_bonus_dibayar ?? 0, 0, ',', '.') ?></strong></td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="6" class="text-center text-muted py-3">Tidak ada data target bonus</td></tr>
                            <?php endif; ?>
                        </tbody>
                        <?php if (!empty($pencapaian_target)): ?>
                        <tfoot class="bg-light font-weight-bold">
                            <tr><td colspan="4" class="text-right">TOTAL</td><td class="text-center"><?= $grand_total_karyawan ?> orang</td><td class="text-right">Rp <?= number_format($grand_total_bonus, 0, ',', '.') ?></td></tr>
                        </tfoot>
                        <?php endif; ?>
                    </table>
                </div>
            </div>
        </div>

        <!-- Main Data Table -->
        <div class="card card-outline card-primary">
            <div class="card-header"><h3 class="card-title"><i class="fas fa-table"></i> Detail Bonus Karyawan - <?= $nama_bulan[$filter_bulan] ?> <?= $filter_tahun ?></h3></div>
            <div class="card-body">
                <div class="table-responsive">
                    <table id="tableBonus" class="table table-bordered table-striped table-hover table-sm">
                        <thead class="bg-primary text-white">
                            <tr><th class="text-center" width="40">No</th><th>NIK</th><th>Nama Karyawan</th><th>Divisi</th><th class="text-right">Total Omset</th><th class="text-center">Target Tercapai</th><th class="text-right">Bonus</th><th class="text-center">Status</th><th class="text-center" width="80">Aksi</th></tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($laporan)): ?>
                                <?php $no = 1; foreach ($laporan as $row): ?>
                                <tr>
                                    <td class="text-center"><?= $no++ ?></td>
                                    <td><?= htmlspecialchars($row->nik) ?></td>
                                    <td><?= htmlspecialchars($row->nama_lengkap) ?></td>
                                    <td><?= htmlspecialchars($row->nama_divisi) ?></td>
                                    <td class="text-right"><strong>Rp <?= number_format($row->total_omset_bulanan ?? 0, 0, ',', '.') ?></strong></td>
                                    <td class="text-center"><?php if (!empty($row->nama_target)): ?><span class="badge badge-success"><i class="fas fa-check"></i> <?= htmlspecialchars($row->nama_target) ?></span><?php else: ?><span class="badge badge-secondary"><i class="fas fa-times"></i> Tidak</span><?php endif; ?></td>
                                    <td class="text-right"><?php if (($row->bonus_amount ?? 0) > 0): ?><strong class="text-success">Rp <?= number_format($row->bonus_amount, 0, ',', '.') ?></strong><?php else: ?><span class="text-muted">Rp 0</span><?php endif; ?></td>
                                    <td class="text-center"><?php $status = $row->status_pembayaran ?? 'pending'; $badge_class = $status == 'dibayar' ? 'success' : 'warning'; $status_text = $status == 'dibayar' ? 'Dibayar' : 'Pending'; ?><span class="badge badge-<?= $badge_class ?>"><?= $status_text ?></span></td>
                                    <td class="text-center"><button type="button" class="btn btn-xs btn-info" onclick="showTrendBonus(<?= $row->karyawan_id ?>, '<?= htmlspecialchars($row->nama_lengkap, ENT_QUOTES) ?>')" title="Lihat Trend"><i class="fas fa-chart-line"></i></button></td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="9" class="text-center text-muted py-4"><i class="fas fa-inbox fa-3x mb-3 d-block"></i>Tidak ada data bonus untuk periode ini</td></tr>
                            <?php endif; ?>
                        </tbody>
                        <?php if (!empty($laporan)): ?>
                        <tfoot class="bg-light font-weight-bold">
                            <tr><td colspan="4" class="text-right">TOTAL</td><td class="text-right">Rp <?= number_format($total_omset, 0, ',', '.') ?></td><td class="text-center"><?= $karyawan_dapat_bonus ?> orang dapat bonus</td><td class="text-right">Rp <?= number_format($total_bonus, 0, ',', '.') ?></td><td colspan="2"></td></tr>
                        </tfoot>
                        <?php endif; ?>
                    </table>
                </div>
            </div>
        </div>

        <!-- Legend -->
        <div class="card">
            <div class="card-body py-2">
                <small class="text-muted"><strong>Keterangan:</strong><span class="badge badge-success ml-2"><i class="fas fa-check"></i> Target Tercapai</span> = Karyawan mencapai target omset bulanan<span class="badge badge-warning ml-2">Pending</span> = Bonus belum dibayarkan<span class="badge badge-success ml-2">Dibayar</span> = Bonus sudah dibayarkan</small>
            </div>
        </div>

    </div>
</section>

<!-- Modal Trend Bonus -->
<div class="modal fade" id="modalTrendBonus" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header bg-info text-white">
                <h5 class="modal-title"><i class="fas fa-chart-line"></i> Trend Bonus - <span id="trendNamaKaryawan"></span></h5>
                <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body"><canvas id="chartTrendBonus" style="height: 300px;"></canvas></div>
            <div class="modal-footer"><button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup</button></div>
        </div>
    </div>
</div>

<!-- Chart.js CDN -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<!-- JavaScript Configuration -->
<script>
var LAPORAN_BONUS_CONFIG = {
    baseUrl: <?= json_encode(base_url()) ?>,
    trendBonusUrl: <?= json_encode(base_url('laporan/trend_bonus/')) ?>,
    filterTahun: <?= json_encode($filter_tahun) ?>,
    pencapaianData: <?= json_encode($pencapaian_js) ?>
};

if (typeof setLaporanBonusConfig === 'function') {
    setLaporanBonusConfig(LAPORAN_BONUS_CONFIG);
}
</script>

<!-- External JavaScript -->
<script src="<?= base_url('assets/js/custom/laporan/bonus.js') ?>"></script>