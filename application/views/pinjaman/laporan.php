<!-- 
/**
 * View: Laporan Pinjaman Karyawan
 * File: application/views/pinjaman/laporan.php
 * 
 * @version 2.0 - External CSS & JS
 * @update  26 Desember 2025
 * 
 * Data dari Controller:
 * - $tahun            : int - Tahun filter
 * - $tahun_list       : array - List tahun
 * - $statistik        : object - Statistik pinjaman
 * - $summary_karyawan : array - Rekap per karyawan
 * - $pinjaman_aktif   : array - List pinjaman aktif
 */
-->

<?php
// Calculate percentages
$pct_aktif = ($statistik->total_pinjaman ?? 0) > 0 
    ? ($statistik->aktif / $statistik->total_pinjaman) * 100 : 0;
$pct_lunas = ($statistik->total_pinjaman ?? 0) > 0 
    ? ($statistik->lunas / $statistik->total_pinjaman) * 100 : 0;
$pct_sisa = ($statistik->total_nominal ?? 0) > 0 
    ? ($statistik->total_sisa / $statistik->total_nominal) * 100 : 0;
?>

<!-- External CSS -->
<link rel="stylesheet" href="<?= base_url('assets/css/custom/pinjaman/laporan.css') ?>">

<!-- Main content -->
<section class="content">
    <div class="container-fluid">
        
        <!-- Filter Tahun -->
        <div class="card card-outline card-primary">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-filter mr-1"></i> Filter Tahun</h3>
            </div>
            <div class="card-body">
                <form method="get" action="<?= base_url('pinjaman/laporan') ?>" class="form-inline">
                    <label class="mr-2">Tahun:</label>
                    <select name="tahun" class="form-control mr-2">
                        <?php foreach($tahun_list as $t): ?>
                        <option value="<?= $t ?>" <?= $tahun == $t ? 'selected' : '' ?>><?= $t ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-search mr-1"></i> Tampilkan
                    </button>
                </form>
            </div>
        </div>
        
        <!-- Statistik -->
        <div class="row">
            <div class="col-lg-3 col-6">
                <div class="info-box bg-info">
                    <span class="info-box-icon"><i class="fas fa-hand-holding-usd"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">Total Pinjaman</span>
                        <span class="info-box-number"><?= $statistik->total_pinjaman ?? 0 ?></span>
                        <div class="progress"><div class="progress-bar" style="width: 100%"></div></div>
                        <span class="progress-description">Rp <?= number_format($statistik->total_nominal ?? 0, 0, ',', '.') ?></span>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="info-box bg-warning">
                    <span class="info-box-icon"><i class="fas fa-clock"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">Pinjaman Aktif</span>
                        <span class="info-box-number"><?= $statistik->aktif ?? 0 ?></span>
                        <div class="progress"><div class="progress-bar" style="width: <?= $pct_aktif ?>%"></div></div>
                        <span class="progress-description"><?= round($pct_aktif) ?>% dari total</span>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="info-box bg-success">
                    <span class="info-box-icon"><i class="fas fa-check-circle"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">Sudah Lunas</span>
                        <span class="info-box-number"><?= $statistik->lunas ?? 0 ?></span>
                        <div class="progress"><div class="progress-bar" style="width: <?= $pct_lunas ?>%"></div></div>
                        <span class="progress-description">Rp <?= number_format($statistik->total_terbayar ?? 0, 0, ',', '.') ?> terbayar</span>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="info-box bg-danger">
                    <span class="info-box-icon"><i class="fas fa-exclamation-triangle"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">Total Sisa Hutang</span>
                        <span class="info-box-number" style="font-size: 1.2rem;">Rp <?= number_format($statistik->total_sisa ?? 0, 0, ',', '.') ?></span>
                        <div class="progress"><div class="progress-bar" style="width: <?= $pct_sisa ?>%"></div></div>
                        <span class="progress-description"><?= round($pct_sisa) ?>% belum terbayar</span>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="row">
            <!-- Summary per Karyawan -->
            <div class="col-md-7">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-users mr-1"></i> 
                            Rekap Hutang per Karyawan
                            <span class="badge badge-primary ml-2"><?= count($summary_karyawan ?? []) ?> karyawan</span>
                        </h3>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-striped table-hover mb-0" id="tabel-summary">
                                <thead>
                                    <tr>
                                        <th>Karyawan</th>
                                        <th>Divisi</th>
                                        <th class="text-center">Pinjaman</th>
                                        <th class="text-right">Total Nominal</th>
                                        <th class="text-right">Sisa Hutang</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if(empty($summary_karyawan)): ?>
                                    <tr>
                                        <td colspan="5" class="text-center text-muted py-4">Tidak ada data</td>
                                    </tr>
                                    <?php else: ?>
                                    <?php foreach($summary_karyawan as $s): ?>
                                    <tr>
                                        <td>
                                            <strong><?= htmlspecialchars($s->nama_karyawan) ?></strong>
                                            <br><small class="text-muted"><?= htmlspecialchars($s->nik) ?></small>
                                        </td>
                                        <td>
                                            <?= htmlspecialchars($s->nama_divisi ?: '-') ?>
                                            <?php if($s->nama_lapak): ?>
                                            <br><small class="text-info"><?= htmlspecialchars($s->nama_lapak) ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-center">
                                            <span class="badge badge-info"><?= $s->total_pinjaman ?></span>
                                            <?php if($s->pinjaman_aktif > 0): ?>
                                            <br><small class="text-warning"><?= $s->pinjaman_aktif ?> aktif</small>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-right">Rp <?= number_format($s->total_nominal, 0, ',', '.') ?></td>
                                        <td class="text-right">
                                            <?php if($s->total_sisa_hutang > 0): ?>
                                            <span class="text-danger font-weight-bold">Rp <?= number_format($s->total_sisa_hutang, 0, ',', '.') ?></span>
                                            <?php else: ?>
                                            <span class="text-success">Lunas</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Pinjaman Aktif -->
            <div class="col-md-5">
                <div class="card card-warning">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-clock mr-1"></i> 
                            Pinjaman Aktif
                            <span class="badge badge-light ml-2"><?= count($pinjaman_aktif ?? []) ?></span>
                        </h3>
                    </div>
                    <div class="card-body p-0" style="max-height: 400px; overflow-y: auto;">
                        <?php if(empty($pinjaman_aktif)): ?>
                        <div class="text-center text-muted py-4">
                            <i class="fas fa-check-circle fa-3x mb-2 text-success"></i>
                            <p>Tidak ada pinjaman aktif</p>
                        </div>
                        <?php else: ?>
                        <ul class="list-group list-group-flush">
                            <?php foreach($pinjaman_aktif as $p): 
                                $progress = ($p->jumlah_cicilan > 0) ? ($p->cicilan_terbayar / $p->jumlah_cicilan) * 100 : 0;
                            ?>
                            <li class="list-group-item">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <a href="<?= base_url('pinjaman/detail/' . $p->id) ?>">
                                            <strong><?= htmlspecialchars($p->kode_pinjaman) ?></strong>
                                        </a>
                                        <br><small><?= htmlspecialchars($p->nama_karyawan) ?></small>
                                    </div>
                                    <div class="text-right">
                                        <span class="text-danger">Rp <?= number_format($p->sisa_pinjaman, 0, ',', '.') ?></span>
                                        <br><small class="badge badge-info"><?= $p->cicilan_terbayar ?>/<?= $p->jumlah_cicilan ?></small>
                                    </div>
                                </div>
                                <div class="progress mt-2" style="height: 5px;">
                                    <div class="progress-bar bg-success" style="width: <?= $progress ?>%"></div>
                                </div>
                            </li>
                            <?php endforeach; ?>
                        </ul>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Chart -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-chart-pie mr-1"></i> Distribusi Status</h3>
                    </div>
                    <div class="card-body">
                        <canvas id="chartStatus" style="height: 200px;"></canvas>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Back -->
        <a href="<?= base_url('pinjaman') ?>" class="btn btn-secondary">
            <i class="fas fa-arrow-left mr-1"></i> Kembali
        </a>
        
    </div>
</section>

<!-- Chart.js CDN -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<!-- JavaScript Configuration -->
<script>
var PINJAMAN_LAPORAN_CONFIG = {
    chartData: {
        aktif: <?= (int)($statistik->aktif ?? 0) ?>,
        lunas: <?= (int)($statistik->lunas ?? 0) ?>,
        cancelled: <?= (int)($statistik->cancelled ?? 0) ?>
    }
};

if (typeof setPinjamanLaporanConfig === 'function') {
    setPinjamanLaporanConfig(PINJAMAN_LAPORAN_CONFIG);
}
</script>

<!-- External JavaScript -->
<script src="<?= base_url('assets/js/custom/pinjaman/laporan.js') ?>"></script>