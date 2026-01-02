<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<!-- ============================================
     FILE: application/views/lapak/ranking.php
     VERSION: 2.0 - External CSS & JS
     ============================================ -->

<!-- External CSS -->
<link rel="stylesheet" href="<?= base_url('assets/css/custom/lapak/ranking.css') ?>">

<?php
// Initialize variables with default values
if (!isset($filter) || !is_array($filter)) $filter = [];
$filter = array_merge(['bulan' => date('m'), 'tahun' => date('Y')], $filter);

if (!isset($nama_bulan) || !is_array($nama_bulan)) {
    $nama_bulan = [1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'];
}

if (!isset($ranking) || !is_array($ranking)) $ranking = [];

$current_bulan = (int)($filter['bulan'] ?? date('m'));
$current_tahun = (int)($filter['tahun'] ?? date('Y'));
$bulan_nama = $nama_bulan[$current_bulan] ?? 'Bulan ' . $current_bulan;

// Helper function for getting values with fallback
if (!function_exists('get_ranking_value')) {
    function get_ranking_value($obj, $keys, $default = 0) {
        if (!is_object($obj)) return $default;
        foreach ((array)$keys as $key) {
            if (isset($obj->$key) && $obj->$key !== null) return $obj->$key;
        }
        return $default;
    }
}
?>

<!-- Main content -->
<section class="content">
    <div class="container-fluid">

        <!-- Alert Messages -->
        <?php if ($this->session->flashdata('success')): ?>
        <div class="alert alert-success alert-dismissible fade show"><button type="button" class="close" data-dismiss="alert">&times;</button><i class="fas fa-check-circle mr-2"></i><?= $this->session->flashdata('success') ?></div>
        <?php endif; ?>
        <?php if ($this->session->flashdata('error')): ?>
        <div class="alert alert-danger alert-dismissible fade show"><button type="button" class="close" data-dismiss="alert">&times;</button><i class="fas fa-exclamation-circle mr-2"></i><?= $this->session->flashdata('error') ?></div>
        <?php endif; ?>

        <!-- Period Header -->
        <div class="callout callout-warning mb-4">
            <div class="d-flex justify-content-between align-items-center flex-wrap">
                <div>
                    <h4 class="mb-1"><i class="fas fa-trophy text-warning mr-2"></i>Ranking Lapak: <?= $bulan_nama ?> <?= $current_tahun ?></h4>
                    <p class="mb-0 text-muted">Peringkat lapak berdasarkan performa penjualan</p>
                </div>
                <div class="mt-2 mt-md-0">
                    <form method="get" action="<?= base_url('lapak/ranking') ?>" class="form-inline">
                        <select name="bulan" class="form-control form-control-sm mr-2">
                            <?php for ($i = 1; $i <= 12; $i++): ?><option value="<?= $i ?>" <?= ($current_bulan == $i) ? 'selected' : '' ?>><?= $nama_bulan[$i] ?></option><?php endfor; ?>
                        </select>
                        <select name="tahun" class="form-control form-control-sm mr-2">
                            <?php for ($y = date('Y'); $y >= date('Y') - 3; $y--): ?><option value="<?= $y ?>" <?= ($current_tahun == $y) ? 'selected' : '' ?>><?= $y ?></option><?php endfor; ?>
                        </select>
                        <button type="submit" class="btn btn-warning btn-sm"><i class="fas fa-filter mr-1"></i>Filter</button>
                    </form>
                </div>
            </div>
        </div>

        <?php if (!empty($ranking) && count($ranking) > 0): ?>
        
        <!-- Podium Section - Top 3 -->
        <?php if (count($ranking) >= 3): ?>
        <?php $top1 = $ranking[0] ?? null; $top2 = $ranking[1] ?? null; $top3 = $ranking[2] ?? null; ?>
        <div class="row mb-4">
            <div class="col-12">
                <div class="card bg-gradient-dark">
                    <div class="card-body">
                        <div class="row align-items-end justify-content-center">
                            
                            <!-- 2nd Place -->
                            <div class="col-md-3 col-4 text-center order-1 order-md-1">
                                <div class="podium-card podium-silver">
                                    <div class="podium-medal"><i class="fas fa-medal fa-3x text-secondary"></i></div>
                                    <div class="podium-rank">#2</div>
                                    <h5 class="podium-name text-white"><?= htmlspecialchars($top2->nama_lapak ?? '-') ?></h5>
                                    <span class="badge badge-light mb-2"><?= $top2->kode_lapak ?? '-' ?></span>
                                    <div class="podium-stats">
                                        <span class="text-warning h4">Rp <?= number_format(get_ranking_value($top2, ['total_omset']), 0, ',', '.') ?></span><br>
                                        <small class="text-light"><?= number_format(get_ranking_value($top2, ['total_porsi'])) ?> porsi | <?= get_ranking_value($top2, ['total_hari_buka', 'total_hari']) ?> hari</small>
                                    </div>
                                    <div class="podium-base podium-base-silver"></div>
                                </div>
                            </div>

                            <!-- 1st Place -->
                            <div class="col-md-4 col-4 text-center order-0 order-md-0">
                                <div class="podium-card podium-gold">
                                    <div class="podium-crown"><i class="fas fa-crown fa-2x text-warning"></i></div>
                                    <div class="podium-medal"><i class="fas fa-trophy fa-4x text-warning"></i></div>
                                    <div class="podium-rank">#1</div>
                                    <h4 class="podium-name text-white"><?= htmlspecialchars($top1->nama_lapak ?? '-') ?></h4>
                                    <span class="badge badge-warning mb-2"><?= $top1->kode_lapak ?? '-' ?></span>
                                    <div class="podium-stats">
                                        <span class="text-warning h3">Rp <?= number_format(get_ranking_value($top1, ['total_omset']), 0, ',', '.') ?></span><br>
                                        <small class="text-light"><?= number_format(get_ranking_value($top1, ['total_porsi'])) ?> porsi | <?= get_ranking_value($top1, ['total_hari_buka', 'total_hari']) ?> hari</small>
                                    </div>
                                    <div class="podium-base podium-base-gold"></div>
                                </div>
                            </div>

                            <!-- 3rd Place -->
                            <div class="col-md-3 col-4 text-center order-2 order-md-2">
                                <div class="podium-card podium-bronze">
                                    <div class="podium-medal"><i class="fas fa-award fa-3x text-orange"></i></div>
                                    <div class="podium-rank">#3</div>
                                    <h5 class="podium-name text-white"><?= htmlspecialchars($top3->nama_lapak ?? '-') ?></h5>
                                    <span class="badge badge-light mb-2"><?= $top3->kode_lapak ?? '-' ?></span>
                                    <div class="podium-stats">
                                        <span class="text-warning h4">Rp <?= number_format(get_ranking_value($top3, ['total_omset']), 0, ',', '.') ?></span><br>
                                        <small class="text-light"><?= number_format(get_ranking_value($top3, ['total_porsi'])) ?> porsi | <?= get_ranking_value($top3, ['total_hari_buka', 'total_hari']) ?> hari</small>
                                    </div>
                                    <div class="podium-base podium-base-bronze"></div>
                                </div>
                            </div>

                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Summary Stats -->
        <?php
        $total_omset_all = 0; $total_porsi_all = 0; $total_hari_all = 0;
        foreach ($ranking as $r) {
            $total_omset_all += get_ranking_value($r, ['total_omset']);
            $total_porsi_all += get_ranking_value($r, ['total_porsi']);
            $total_hari_all += get_ranking_value($r, ['total_hari_buka', 'total_hari']);
        }
        $avg_omset = count($ranking) > 0 ? $total_omset_all / count($ranking) : 0;
        ?>
        
        <div class="row">
            <div class="col-lg-3 col-6">
                <div class="small-box bg-success"><div class="inner"><h3><?= number_format($total_omset_all, 0, ',', '.') ?></h3><p>Total Omset Semua Lapak</p></div><div class="icon"><i class="fas fa-money-bill-wave"></i></div><span class="small-box-footer"><?= $bulan_nama ?> <?= $current_tahun ?></span></div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="small-box bg-info"><div class="inner"><h3><?= number_format($total_porsi_all, 0, ',', '.') ?></h3><p>Total Porsi Terjual</p></div><div class="icon"><i class="fas fa-utensils"></i></div><span class="small-box-footer">Seluruh Lapak</span></div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="small-box bg-warning"><div class="inner"><h3><?= count($ranking) ?></h3><p>Lapak Aktif</p></div><div class="icon"><i class="fas fa-store"></i></div><span class="small-box-footer">Dengan Data Omset</span></div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="small-box bg-primary"><div class="inner"><h3><?= number_format($avg_omset, 0, ',', '.') ?></h3><p>Rata-rata Omset/Lapak</p></div><div class="icon"><i class="fas fa-chart-line"></i></div><span class="small-box-footer">Per Bulan</span></div>
            </div>
        </div>

        <div class="row">
            <!-- Ranking Table -->
            <div class="col-md-8">
                <div class="card card-outline card-warning">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-list-ol mr-2"></i>Tabel Ranking Lengkap <span class="badge badge-warning ml-2"><?= count($ranking) ?> lapak</span></h3>
                        <div class="card-tools">
                            <a href="<?= base_url('lapak/omset?bulan=' . $current_bulan . '&tahun=' . $current_tahun) ?>" class="btn btn-success btn-sm"><i class="fas fa-chart-bar mr-1"></i>Lihat Omset</a>
                            <button type="button" class="btn btn-tool" data-card-widget="collapse"><i class="fas fa-minus"></i></button>
                        </div>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-striped table-hover mb-0" id="rankingTable">
                                <thead class="bg-warning">
                                    <tr><th width="8%" class="text-center">Rank</th><th width="20%">Lapak</th><th width="12%">Lokasi</th><th width="15%" class="text-right">Total Omset</th><th width="10%" class="text-center">Porsi</th><th width="8%" class="text-center">Hari</th><th width="12%" class="text-right">Rata-rata/Hari</th><th width="15%">Progress</th></tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    $max_omset = isset($ranking[0]) ? get_ranking_value($ranking[0], ['total_omset']) : 1;
                                    if ($max_omset == 0) $max_omset = 1;
                                    $rank = 1;
                                    foreach ($ranking as $r): 
                                        $r_lapak_id = get_ranking_value($r, ['lapak_id', 'id'], 0);
                                        $r_nama_lapak = $r->nama_lapak ?? '-';
                                        $r_kode_lapak = $r->kode_lapak ?? '-';
                                        $r_jenis_lokasi = $r->jenis_lokasi ?? '-';
                                        $r_omset = get_ranking_value($r, ['total_omset']);
                                        $r_porsi = get_ranking_value($r, ['total_porsi']);
                                        $r_hari = get_ranking_value($r, ['total_hari_buka', 'total_hari']);
                                        $r_rata = get_ranking_value($r, ['rata_omset_harian', 'rata_omset']);
                                        $persen = ($r_omset / $max_omset) * 100;
                                        $jenis_lokasi_display = ucfirst(str_replace('_', ' ', $r_jenis_lokasi));
                                    ?>
                                    <tr>
                                        <td class="text-center">
                                            <?php if ($rank == 1): ?><span class="badge badge-warning badge-rank"><i class="fas fa-trophy mr-1"></i><?= $rank ?></span>
                                            <?php elseif ($rank == 2): ?><span class="badge badge-secondary badge-rank"><i class="fas fa-medal mr-1"></i><?= $rank ?></span>
                                            <?php elseif ($rank == 3): ?><span class="badge badge-danger badge-rank"><i class="fas fa-award mr-1"></i><?= $rank ?></span>
                                            <?php else: ?><span class="badge badge-light badge-rank"><?= $rank ?></span><?php endif; ?>
                                        </td>
                                        <td><a href="<?= base_url('lapak/detail/' . $r_lapak_id) ?>" class="text-dark"><strong><?= htmlspecialchars($r_nama_lapak) ?></strong></a><br><small class="text-muted"><?= htmlspecialchars($r_kode_lapak) ?></small></td>
                                        <td><small class="badge badge-light"><i class="fas fa-map-marker-alt mr-1"></i><?= $jenis_lokasi_display ?></small></td>
                                        <td class="text-right"><strong class="text-success">Rp <?= number_format($r_omset, 0, ',', '.') ?></strong></td>
                                        <td class="text-center"><span class="badge badge-info"><?= number_format($r_porsi) ?></span></td>
                                        <td class="text-center"><?= $r_hari ?></td>
                                        <td class="text-right"><small>Rp <?= number_format($r_rata, 0, ',', '.') ?></small></td>
                                        <td><div class="progress progress-sm"><div class="progress-bar bg-<?= $rank <= 3 ? 'warning' : 'success' ?>" style="width: <?= $persen ?>%"></div></div><small class="text-muted"><?= number_format($persen, 1) ?>%</small></td>
                                    </tr>
                                    <?php $rank++; endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="card-footer bg-light"><small class="text-muted"><i class="fas fa-info-circle mr-1"></i>Progress bar menunjukkan persentase terhadap omset tertinggi</small></div>
                </div>
            </div>

            <!-- Side Charts & Info -->
            <div class="col-md-4">
                
                <!-- Bar Chart - Top 10 -->
                <div class="card card-outline card-info">
                    <div class="card-header"><h3 class="card-title"><i class="fas fa-chart-bar mr-2"></i>Grafik Top 10</h3><div class="card-tools"><button type="button" class="btn btn-tool" data-card-widget="collapse"><i class="fas fa-minus"></i></button></div></div>
                    <div class="card-body"><canvas id="topChart" style="height: 300px;"></canvas></div>
                </div>

                <!-- Pie Chart - Distribution -->
                <div class="card card-outline card-success">
                    <div class="card-header"><h3 class="card-title"><i class="fas fa-chart-pie mr-2"></i>Distribusi Omset</h3><div class="card-tools"><button type="button" class="btn btn-tool" data-card-widget="collapse"><i class="fas fa-minus"></i></button></div></div>
                    <div class="card-body"><canvas id="pieChart" style="height: 250px;"></canvas></div>
                </div>

                <!-- Quick Stats -->
                <?php
                $omset_tertinggi = isset($ranking[0]) ? get_ranking_value($ranking[0], ['total_omset']) : 0;
                $ranking_last = !empty($ranking) ? end($ranking) : null;
                $omset_terendah = $ranking_last ? get_ranking_value($ranking_last, ['total_omset']) : 0;
                $selisih_omset = $omset_tertinggi - $omset_terendah;
                $avg_porsi = count($ranking) > 0 ? $total_porsi_all / count($ranking) : 0;
                if (!empty($ranking)) reset($ranking);
                ?>
                <div class="card card-outline card-secondary">
                    <div class="card-header"><h3 class="card-title"><i class="fas fa-chart-area mr-2"></i>Statistik Tambahan</h3></div>
                    <div class="card-body p-0">
                        <ul class="list-group list-group-flush">
                            <li class="list-group-item d-flex justify-content-between align-items-center"><span><i class="fas fa-arrow-up text-success mr-2"></i>Omset Tertinggi</span><strong class="text-success">Rp <?= number_format($omset_tertinggi, 0, ',', '.') ?></strong></li>
                            <li class="list-group-item d-flex justify-content-between align-items-center"><span><i class="fas fa-arrow-down text-danger mr-2"></i>Omset Terendah</span><strong class="text-danger">Rp <?= number_format($omset_terendah, 0, ',', '.') ?></strong></li>
                            <li class="list-group-item d-flex justify-content-between align-items-center"><span><i class="fas fa-balance-scale text-info mr-2"></i>Selisih Max-Min</span><strong class="text-info">Rp <?= number_format($selisih_omset, 0, ',', '.') ?></strong></li>
                            <li class="list-group-item d-flex justify-content-between align-items-center"><span><i class="fas fa-utensils text-warning mr-2"></i>Avg Porsi/Lapak</span><strong><?= number_format($avg_porsi, 0, ',', '.') ?></strong></li>
                            <li class="list-group-item d-flex justify-content-between align-items-center"><span><i class="fas fa-calendar-check text-primary mr-2"></i>Total Hari Operasi</span><strong><?= number_format($total_hari_all) ?></strong></li>
                        </ul>
                    </div>
                </div>

                <!-- Quick Links -->
                <div class="card card-outline card-dark">
                    <div class="card-header"><h3 class="card-title"><i class="fas fa-link mr-2"></i>Menu Terkait</h3></div>
                    <div class="card-body p-0">
                        <div class="list-group list-group-flush">
                            <a href="<?= base_url('lapak/omset') ?>" class="list-group-item list-group-item-action"><i class="fas fa-receipt mr-2 text-success"></i>Data Omset Harian</a>
                            <a href="<?= base_url('lapak/omset_input') ?>" class="list-group-item list-group-item-action"><i class="fas fa-plus-circle mr-2 text-primary"></i>Input Omset Baru</a>
                            <a href="<?= base_url('lapak') ?>" class="list-group-item list-group-item-action"><i class="fas fa-store mr-2 text-info"></i>Data Lapak</a>
                            <a href="<?= base_url('lapak/penugasan') ?>" class="list-group-item list-group-item-action"><i class="fas fa-user-tag mr-2 text-warning"></i>Penugasan Karyawan</a>
                        </div>
                    </div>
                </div>

            </div>
        </div>

        <?php else: ?>
        
        <!-- No Data -->
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-body text-center py-5">
                        <i class="fas fa-trophy fa-5x text-muted mb-4"></i>
                        <h4 class="text-muted">Belum Ada Data Ranking</h4>
                        <p class="text-muted">Tidak ada data omset untuk periode <?= $bulan_nama ?> <?= $current_tahun ?></p>
                        <div class="mt-4">
                            <a href="<?= base_url('lapak/omset_input') ?>" class="btn btn-primary mr-2"><i class="fas fa-plus mr-1"></i>Input Omset</a>
                            <a href="<?= base_url('lapak') ?>" class="btn btn-outline-secondary"><i class="fas fa-store mr-1"></i>Lihat Data Lapak</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <?php endif; ?>

    </div>
</section>

<!-- Chart.js CDN -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<!-- External JavaScript -->
<script src="<?= base_url('assets/js/custom/lapak/ranking.js') ?>"></script>

<!-- Configuration Script -->
<script>
<?php
// Prepare chart data
$chart_data = array_map(function($r) {
    return ['nama_lapak' => $r->nama_lapak ?? '-', 'total_omset' => get_ranking_value($r, ['total_omset'])];
}, array_slice($ranking, 0, 10));

$top5_data = array_map(function($r) {
    return ['nama_lapak' => $r->nama_lapak ?? '-', 'total_omset' => get_ranking_value($r, ['total_omset'])];
}, array_slice($ranking, 0, 5));

$other_ranking = array_slice($ranking, 5);
$other_total = 0;
foreach ($other_ranking as $or) { $other_total += get_ranking_value($or, ['total_omset']); }
?>
if (typeof setRankingConfig === 'function') {
    setRankingConfig({
        baseUrl: <?= json_encode(base_url()) ?>,
        csrfName: <?= json_encode($this->security->get_csrf_token_name()) ?>,
        csrfHash: <?= json_encode($this->security->get_csrf_hash()) ?>,
        hasData: <?= json_encode(!empty($ranking)) ?>,
        chartData: <?= json_encode($chart_data) ?>,
        pieData: <?= json_encode($top5_data) ?>,
        otherTotal: <?= json_encode($other_total) ?>
    });
}
</script>