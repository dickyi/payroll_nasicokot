<!-- 
/**
 * View: Laporan Rekap Tahunan
 * 
 * @version 2.0 - External CSS & JS
 * @update  26 Desember 2025
 * 
 * Data dari Controller:
 * - $rekap           : object - Rekap tahunan
 * - $trend           : array - Trend bulanan
 * - $top_performer   : array - Top performer
 * - $tahun_list      : array - List tahun
 * - $filter_tahun    : int - Tahun yang dipilih
 */
-->

<?php 
// Default values
$rekap = $rekap ?? (object)[
    'tahun' => date('Y'),
    'gaji' => (object)['total_gaji_pokok' => 0, 'total_bonus_omset' => 0, 'total_uang_bensin' => 0, 
                       'total_uang_bersih_alat' => 0, 'total_bonus_tidak_libur' => 0, 
                       'total_potongan_absensi' => 0, 'total_potongan' => 0, 'total_gaji_bersih' => 0, 
                       'jumlah_karyawan' => 0],
    'total_omset' => 0,
    'total_bonus' => 0,
    'pinjaman' => (object)['total_pinjaman' => 0, 'jumlah_pinjaman' => 0],
    'kehadiran' => (object)['total_kerja' => 0, 'total_sakit' => 0, 'total_izin' => 0, 
                            'total_alpha' => 0, 'total_libur_massal' => 0],
    'top_lapak' => []
];
$trend = $trend ?? [];
$top_performer = $top_performer ?? [];
$filter_tahun = $filter_tahun ?? date('Y');

// Helper function
if (!function_exists('format_rp')) {
    function format_rp($angka) {
        return 'Rp ' . number_format($angka ?? 0, 0, ',', '.');
    }
}

// Prepare trend data for JavaScript
$trend_labels = [];
$trend_omset = [];
$trend_gaji = [];
$trend_bonus = [];

if (!empty($trend)) {
    foreach ($trend as $t) {
        $trend_labels[] = substr($t['nama_bulan'], 0, 3);
        $trend_omset[] = $t['total_omset'] ?? 0;
        $trend_gaji[] = $t['total_gaji'] ?? 0;
        $trend_bonus[] = $t['total_bonus'] ?? 0;
    }
}

// Prepare kehadiran data
$kehadiran_data = [
    'kerja' => $rekap->kehadiran->total_kerja ?? 0,
    'sakit' => $rekap->kehadiran->total_sakit ?? 0,
    'izin' => $rekap->kehadiran->total_izin ?? 0,
    'alpha' => $rekap->kehadiran->total_alpha ?? 0,
    'libur' => $rekap->kehadiran->total_libur_massal ?? 0
];

// Calculate totals for trend table
$total_omset_trend = 0;
$total_gaji_trend = 0;
$total_bonus_trend = 0;
$total_hadir_trend = 0;
?>

<!-- External CSS -->
<link rel="stylesheet" href="<?= base_url('assets/css/custom/laporan/rekap_tahunan.css') ?>">

<!-- Main content -->
<section class="content">
    <div class="container-fluid">
        
        <!-- Filter Card -->
        <div class="card card-outline card-primary">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-filter"></i> Pilih Tahun</h3>
                <div class="card-tools"><button type="button" class="btn btn-tool" data-card-widget="collapse"><i class="fas fa-minus"></i></button></div>
            </div>
            <div class="card-body">
                <form method="get" action="<?= base_url('laporan/rekap_tahunan') ?>" class="form-inline">
                    <div class="form-group mr-3">
                        <label class="mr-2">Tahun:</label>
                        <select name="tahun" class="form-control" onchange="this.form.submit()">
                            <?php for ($y = date('Y'); $y >= date('Y') - 5; $y--): ?>
                                <option value="<?= $y ?>" <?= $filter_tahun == $y ? 'selected' : '' ?>><?= $y ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary mr-2"><i class="fas fa-search"></i> Tampilkan</button>
                    <a href="<?= base_url('laporan/perbandingan_tahun') ?>" class="btn btn-info mr-2"><i class="fas fa-exchange-alt"></i> Bandingkan Tahun</a>
                  <!-- Export Rekap Tahunan saja -->
<a href="<?= base_url('laporan/export_rekap_tahunan?tahun=' . $filter_tahun) ?>" class="btn btn-success">
    <i class="fas fa-file-excel"></i> Export Rekap
</a>

<!-- Export Semua Laporan (Multiple Sheets) -->
<a href="<?= base_url('laporan/export_all?bulan=' . date('m') . '&tahun=' . $filter_tahun) ?>" class="btn btn-primary">
    <i class="fas fa-file-excel"></i> Export Semua Laporan
</a>

<!-- Export Bulanan (4 Sheets) -->
<a href="<?= base_url('laporan/export_bulanan?bulan=' . date('m') . '&tahun=' . $filter_tahun) ?>" class="btn btn-info">
    <i class="fas fa-file-excel"></i> Export Bulanan
</a>
                </form>
            </div>
        </div>
        
        <!-- Summary Cards Row 1 - Financial -->
        <div class="row">
            <div class="col-lg-3 col-6">
                <div class="small-box bg-gradient-primary">
                    <div class="inner"><h3><?= format_rp($rekap->total_omset) ?></h3><p>Total Omset</p></div>
                    <div class="icon"><i class="fas fa-chart-line"></i></div>
                    <a href="<?= base_url('laporan/lapak?tahun=' . $filter_tahun) ?>" class="small-box-footer">Detail Lapak <i class="fas fa-arrow-circle-right"></i></a>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="small-box bg-gradient-success">
                    <div class="inner"><h3><?= format_rp($rekap->gaji->total_gaji_bersih ?? 0) ?></h3><p>Total Pengeluaran Gaji</p></div>
                    <div class="icon"><i class="fas fa-money-bill-wave"></i></div>
                    <a href="<?= base_url('laporan/gaji?tahun=' . $filter_tahun) ?>" class="small-box-footer">Detail Gaji <i class="fas fa-arrow-circle-right"></i></a>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="small-box bg-gradient-warning">
                    <div class="inner"><h3><?= format_rp($rekap->total_bonus) ?></h3><p>Total Bonus Dibayarkan</p></div>
                    <div class="icon"><i class="fas fa-gift"></i></div>
                    <a href="<?= base_url('laporan/bonus?tahun=' . $filter_tahun) ?>" class="small-box-footer">Detail Bonus <i class="fas fa-arrow-circle-right"></i></a>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="small-box bg-gradient-danger">
                    <div class="inner"><h3><?= format_rp($rekap->pinjaman->total_pinjaman ?? 0) ?></h3><p>Total Pinjaman (<?= $rekap->pinjaman->jumlah_pinjaman ?? 0 ?> transaksi)</p></div>
                    <div class="icon"><i class="fas fa-hand-holding-usd"></i></div>
                    <a href="<?= base_url('laporan/pinjaman') ?>" class="small-box-footer">Detail Pinjaman <i class="fas fa-arrow-circle-right"></i></a>
                </div>
            </div>
        </div>
        
        <!-- Summary Cards Row 2 - Operational -->
        <div class="row">
            <div class="col-lg-3 col-6">
                <div class="info-box bg-gradient-info">
                    <span class="info-box-icon"><i class="fas fa-users"></i></span>
                    <div class="info-box-content"><span class="info-box-text">Jumlah Karyawan Digaji</span><span class="info-box-number"><?= number_format($rekap->gaji->jumlah_karyawan ?? 0) ?></span></div>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="info-box bg-gradient-success">
                    <span class="info-box-icon"><i class="fas fa-check-circle"></i></span>
                    <div class="info-box-content"><span class="info-box-text">Total Hari Kerja</span><span class="info-box-number"><?= number_format($rekap->kehadiran->total_kerja ?? 0) ?></span></div>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="info-box bg-gradient-warning">
                    <span class="info-box-icon"><i class="fas fa-user-clock"></i></span>
                    <div class="info-box-content"><span class="info-box-text">Sakit + Izin</span><span class="info-box-number"><?= number_format(($rekap->kehadiran->total_sakit ?? 0) + ($rekap->kehadiran->total_izin ?? 0)) ?></span></div>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="info-box bg-gradient-danger">
                    <span class="info-box-icon"><i class="fas fa-times-circle"></i></span>
                    <div class="info-box-content"><span class="info-box-text">Total Alpha</span><span class="info-box-number"><?= number_format($rekap->kehadiran->total_alpha ?? 0) ?></span></div>
                </div>
            </div>
        </div>
        
        <!-- Charts Row -->
        <div class="row">
            <!-- Trend Omset & Gaji Chart -->
            <div class="col-md-8">
                <div class="card card-outline card-primary">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-chart-area"></i> Trend Omset vs Pengeluaran Gaji <?= $filter_tahun ?></h3>
                        <div class="card-tools"><button type="button" class="btn btn-tool" data-card-widget="collapse"><i class="fas fa-minus"></i></button></div>
                    </div>
                    <div class="card-body">
                        <div class="chart-container"><canvas id="chartTrend"></canvas></div>
                    </div>
                </div>
            </div>
            
            <!-- Kehadiran Pie Chart -->
            <div class="col-md-4">
                <div class="card card-outline card-success">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-chart-pie"></i> Distribusi Kehadiran</h3>
                        <div class="card-tools"><button type="button" class="btn btn-tool" data-card-widget="collapse"><i class="fas fa-minus"></i></button></div>
                    </div>
                    <div class="card-body">
                        <div class="chart-container"><canvas id="chartKehadiran"></canvas></div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Detail Breakdown Row -->
        <div class="row">
            <!-- Rincian Pengeluaran Gaji -->
            <div class="col-md-6">
                <div class="card card-outline card-info">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-file-invoice-dollar"></i> Rincian Pengeluaran Gaji</h3>
                        <div class="card-tools"><button type="button" class="btn btn-tool" data-card-widget="collapse"><i class="fas fa-minus"></i></button></div>
                    </div>
                    <div class="card-body p-0">
                        <table class="table table-striped">
                            <tbody>
                                <tr><td><i class="fas fa-wallet text-primary"></i> Gaji Pokok</td><td class="text-right"><strong><?= format_rp($rekap->gaji->total_gaji_pokok ?? 0) ?></strong></td></tr>
                                <tr><td><i class="fas fa-trophy text-warning"></i> Bonus Omset</td><td class="text-right"><strong><?= format_rp($rekap->gaji->total_bonus_omset ?? 0) ?></strong></td></tr>
                                <tr><td><i class="fas fa-gas-pump text-info"></i> Uang Bensin</td><td class="text-right"><strong><?= format_rp($rekap->gaji->total_uang_bensin ?? 0) ?></strong></td></tr>
                                <tr><td><i class="fas fa-broom text-secondary"></i> Uang Bersih Alat</td><td class="text-right"><strong><?= format_rp($rekap->gaji->total_uang_bersih_alat ?? 0) ?></strong></td></tr>
                                <tr><td><i class="fas fa-star text-success"></i> Bonus Tidak Libur</td><td class="text-right"><strong class="text-success"><?= format_rp($rekap->gaji->total_bonus_tidak_libur ?? 0) ?></strong></td></tr>
                                <tr class="bg-light"><td><i class="fas fa-minus-circle text-danger"></i> Potongan Absensi</td><td class="text-right"><strong class="text-danger">-<?= format_rp($rekap->gaji->total_potongan_absensi ?? 0) ?></strong></td></tr>
                                <tr class="bg-light"><td><i class="fas fa-cut text-danger"></i> Total Potongan Lain</td><td class="text-right"><strong class="text-danger">-<?= format_rp($rekap->gaji->total_potongan ?? 0) ?></strong></td></tr>
                            </tbody>
                            <tfoot class="bg-primary text-white">
                                <tr><th><i class="fas fa-calculator"></i> TOTAL DIBAYARKAN</th><th class="text-right"><?= format_rp($rekap->gaji->total_gaji_bersih ?? 0) ?></th></tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>
            
            <!-- Top 5 Lapak -->
            <div class="col-md-6">
                <div class="card card-outline card-warning">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-store"></i> Top 5 Lapak Tahun <?= $filter_tahun ?></h3>
                        <div class="card-tools"><button type="button" class="btn btn-tool" data-card-widget="collapse"><i class="fas fa-minus"></i></button></div>
                    </div>
                    <div class="card-body p-0">
                        <table class="table table-striped">
                            <thead class="bg-warning"><tr><th width="10%">#</th><th>Nama Lapak</th><th class="text-right">Total Omset</th><th width="20%">Progress</th></tr></thead>
                            <tbody>
                                <?php 
                                $max_omset = !empty($rekap->top_lapak) ? ($rekap->top_lapak[0]->total_omset ?? 1) : 1;
                                if (!empty($rekap->top_lapak)): $rank = 1; foreach ($rekap->top_lapak as $lapak): $persen = ($lapak->total_omset / $max_omset) * 100; ?>
                                <tr>
                                    <td><?php if ($rank == 1): ?><span class="badge badge-warning"><i class="fas fa-crown"></i> <?= $rank ?></span><?php elseif ($rank == 2): ?><span class="badge badge-secondary"><?= $rank ?></span><?php elseif ($rank == 3): ?><span class="badge badge-danger"><?= $rank ?></span><?php else: ?><span class="badge badge-light"><?= $rank ?></span><?php endif; ?></td>
                                    <td><strong><?= htmlspecialchars($lapak->nama_lapak) ?></strong></td>
                                    <td class="text-right"><?= format_rp($lapak->total_omset) ?></td>
                                    <td><div class="progress progress-sm"><div class="progress-bar bg-warning" style="width: <?= $persen ?>%"></div></div></td>
                                </tr>
                                <?php $rank++; endforeach; else: ?>
                                <tr><td colspan="4" class="text-center text-muted py-3"><i class="fas fa-inbox"></i> Tidak ada data lapak</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="card-footer text-center"><a href="<?= base_url('laporan/lapak?tahun=' . $filter_tahun) ?>" class="btn btn-sm btn-warning"><i class="fas fa-eye"></i> Lihat Semua Lapak</a></div>
                </div>
            </div>
        </div>
        
        <!-- Trend Bulanan Table -->
        <div class="card card-outline card-secondary">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-table"></i> Detail Trend Bulanan <?= $filter_tahun ?></h3>
                <div class="card-tools"><button type="button" class="btn btn-tool" data-card-widget="collapse"><i class="fas fa-minus"></i></button></div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-bordered table-striped table-hover mb-0">
                        <thead class="bg-secondary text-white">
                            <tr><th class="text-center">Bulan</th><th class="text-right">Total Omset</th><th class="text-right">Total Gaji</th><th class="text-right">Total Bonus</th><th class="text-center">Hari Kerja</th><th class="text-right">Margin</th></tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($trend)): foreach ($trend as $t): 
                                $margin = ($t['total_omset'] ?? 0) - ($t['total_gaji'] ?? 0);
                                $total_omset_trend += $t['total_omset'] ?? 0;
                                $total_gaji_trend += $t['total_gaji'] ?? 0;
                                $total_bonus_trend += $t['total_bonus'] ?? 0;
                                $total_hadir_trend += $t['total_hadir'] ?? 0;
                            ?>
                            <tr>
                                <td class="text-center"><a href="<?= base_url('laporan/gaji?bulan=' . $t['bulan'] . '&tahun=' . $filter_tahun) ?>"><?= htmlspecialchars($t['nama_bulan']) ?></a></td>
                                <td class="text-right"><?= format_rp($t['total_omset'] ?? 0) ?></td>
                                <td class="text-right"><?= format_rp($t['total_gaji'] ?? 0) ?></td>
                                <td class="text-right"><?= format_rp($t['total_bonus'] ?? 0) ?></td>
                                <td class="text-center"><span class="badge badge-success"><?= number_format($t['total_hadir'] ?? 0) ?></span></td>
                                <td class="text-right"><?php if ($margin >= 0): ?><span class="text-success"><i class="fas fa-arrow-up"></i> <?= format_rp($margin) ?></span><?php else: ?><span class="text-danger"><i class="fas fa-arrow-down"></i> <?= format_rp(abs($margin)) ?></span><?php endif; ?></td>
                            </tr>
                            <?php endforeach; endif; ?>
                        </tbody>
                        <tfoot class="bg-light font-weight-bold">
                            <tr>
                                <th class="text-center">TOTAL</th>
                                <th class="text-right"><?= format_rp($total_omset_trend) ?></th>
                                <th class="text-right"><?= format_rp($total_gaji_trend) ?></th>
                                <th class="text-right"><?= format_rp($total_bonus_trend) ?></th>
                                <th class="text-center"><span class="badge badge-primary"><?= number_format($total_hadir_trend) ?></span></th>
                                <th class="text-right"><?php $total_margin = $total_omset_trend - $total_gaji_trend; if ($total_margin >= 0): ?><span class="text-success"><?= format_rp($total_margin) ?></span><?php else: ?><span class="text-danger"><?= format_rp(abs($total_margin)) ?></span><?php endif; ?></th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
        
        <!-- Top Performer Table -->
        <div class="card card-outline card-success">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-medal"></i> Top 10 Performer Tahun <?= $filter_tahun ?></h3>
                <div class="card-tools"><button type="button" class="btn btn-tool" data-card-widget="collapse"><i class="fas fa-minus"></i></button></div>
            </div>
            <div class="card-body">
                <table id="tablePerformer" class="table table-bordered table-striped table-hover">
                    <thead class="bg-success text-white">
                        <tr><th class="text-center" width="5%">Rank</th><th>NIK</th><th>Nama Karyawan</th><th>Divisi</th><th class="text-right">Total Omset</th><th class="text-right">Total Bonus</th><th class="text-center">Hari Kerja</th><th class="text-center">Alpha</th><th class="text-center">Aksi</th></tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($top_performer)): $rank = 1; foreach ($top_performer as $row): ?>
                        <tr>
                            <td class="text-center"><?php if ($rank == 1): ?><span class="badge badge-warning badge-lg"><i class="fas fa-trophy"></i> 1</span><?php elseif ($rank == 2): ?><span class="badge badge-secondary"><?= $rank ?></span><?php elseif ($rank == 3): ?><span class="badge badge-danger"><?= $rank ?></span><?php else: ?><?= $rank ?><?php endif; ?></td>
                            <td><code><?= htmlspecialchars($row->nik) ?></code></td>
                            <td><strong><?= htmlspecialchars($row->nama_lengkap) ?></strong><?php if ($rank <= 3): ?><i class="fas fa-star text-warning ml-1"></i><?php endif; ?></td>
                            <td><span class="badge badge-info"><?= htmlspecialchars($row->nama_divisi) ?></span></td>
                            <td class="text-right"><strong><?= format_rp($row->total_omset ?? 0) ?></strong></td>
                            <td class="text-right"><span class="text-success"><?= format_rp($row->total_bonus ?? 0) ?></span></td>
                            <td class="text-center"><span class="badge badge-success"><?= number_format($row->total_kerja ?? 0) ?></span></td>
                            <td class="text-center"><?php if (($row->total_alpha ?? 0) > 0): ?><span class="badge badge-danger"><?= $row->total_alpha ?></span><?php else: ?><span class="badge badge-success">0</span><?php endif; ?></td>
                            <td class="text-center"><a href="<?= base_url('laporan/profil_karyawan/' . $row->karyawan_id . '?tahun=' . $filter_tahun) ?>" class="btn btn-xs btn-info" title="Lihat Profil"><i class="fas fa-eye"></i></a></td>
                        </tr>
                        <?php $rank++; endforeach; else: ?>
                        <tr><td colspan="9" class="text-center text-muted py-4"><i class="fas fa-inbox fa-3x mb-3 d-block"></i>Tidak ada data performer untuk tahun ini</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <!-- Statistik Kehadiran Detail -->
        <div class="card card-outline card-primary">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-clipboard-check"></i> Statistik Kehadiran Tahun <?= $filter_tahun ?></h3>
                <div class="card-tools"><button type="button" class="btn btn-tool" data-card-widget="collapse"><i class="fas fa-minus"></i></button></div>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-2 col-sm-4 col-6">
                        <div class="description-block border-right">
                            <span class="description-percentage text-success"><i class="fas fa-check"></i></span>
                            <h5 class="description-header"><?= number_format($rekap->kehadiran->total_kerja ?? 0) ?></h5>
                            <span class="description-text">HARI KERJA</span>
                        </div>
                    </div>
                    <div class="col-md-2 col-sm-4 col-6">
                        <div class="description-block border-right">
                            <span class="description-percentage text-warning"><i class="fas fa-bed"></i></span>
                            <h5 class="description-header"><?= number_format($rekap->kehadiran->total_sakit ?? 0) ?></h5>
                            <span class="description-text">SAKIT</span>
                        </div>
                    </div>
                    <div class="col-md-2 col-sm-4 col-6">
                        <div class="description-block border-right">
                            <span class="description-percentage text-info"><i class="fas fa-envelope"></i></span>
                            <h5 class="description-header"><?= number_format($rekap->kehadiran->total_izin ?? 0) ?></h5>
                            <span class="description-text">IZIN</span>
                        </div>
                    </div>
                    <div class="col-md-2 col-sm-4 col-6">
                        <div class="description-block border-right">
                            <span class="description-percentage text-danger"><i class="fas fa-times"></i></span>
                            <h5 class="description-header"><?= number_format($rekap->kehadiran->total_alpha ?? 0) ?></h5>
                            <span class="description-text">ALPHA</span>
                        </div>
                    </div>
                    <div class="col-md-2 col-sm-4 col-6">
                        <div class="description-block border-right">
                            <span class="description-percentage text-secondary"><i class="fas fa-calendar-times"></i></span>
                            <h5 class="description-header"><?= number_format($rekap->kehadiran->total_libur_massal ?? 0) ?></h5>
                            <span class="description-text">LIBUR MASSAL</span>
                        </div>
                    </div>
                    <div class="col-md-2 col-sm-4 col-6">
                        <div class="description-block">
                            <span class="description-percentage text-primary"><i class="fas fa-calculator"></i></span>
                            <?php $total_record = ($rekap->kehadiran->total_kerja ?? 0) + ($rekap->kehadiran->total_sakit ?? 0) + ($rekap->kehadiran->total_izin ?? 0) + ($rekap->kehadiran->total_alpha ?? 0) + ($rekap->kehadiran->total_libur_massal ?? 0); ?>
                            <h5 class="description-header"><?= number_format($total_record) ?></h5>
                            <span class="description-text">TOTAL RECORD</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
    </div>
</section>

<!-- Chart.js CDN -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<!-- JavaScript Configuration -->
<script>
var REKAP_TAHUNAN_CONFIG = {
    baseUrl: <?= json_encode(base_url()) ?>,
    filterTahun: <?= json_encode($filter_tahun) ?>,
    exportUrl: <?= json_encode(base_url('laporan/export_rekap_tahunan')) ?>,
    trendLabels: <?= json_encode($trend_labels) ?>,
    trendOmset: <?= json_encode($trend_omset) ?>,
    trendGaji: <?= json_encode($trend_gaji) ?>,
    trendBonus: <?= json_encode($trend_bonus) ?>,
    kehadiran: <?= json_encode($kehadiran_data) ?>
};

// Export Excel function - inline untuk memastikan selalu tersedia
function exportExcel() {
    var url = '<?= base_url('laporan/export_rekap_tahunan') ?>?tahun=<?= $filter_tahun ?>';
    console.log('Exporting to:', url);
    window.location.href = url;
}

if (typeof setRekapTahunanConfig === 'function') {
    setRekapTahunanConfig(REKAP_TAHUNAN_CONFIG);
}
</script>

<!-- External JavaScript -->
<script src="<?= base_url('assets/js/custom/laporan/rekap_tahunan.js') ?>"></script>