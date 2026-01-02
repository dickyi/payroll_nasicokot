<!-- 
/**
 * View: Daftar Cicilan Pinjaman per Periode
 * File: application/views/pinjaman/cicilan.php
 * 
 * @version 2.0 - External CSS & JS
 * @update  26 Desember 2025
 * 
 * Data dari Controller:
 * - $bulan        : int - Bulan filter
 * - $tahun        : int - Tahun filter
 * - $bulan_list   : array - List nama bulan
 * - $tahun_list   : array - List tahun
 * - $cicilan_list : array - Daftar cicilan
 * - $total_cicilan: float - Total cicilan bulan ini
 */
-->

<?php
// Calculate prev/next month
$prev_bulan = $bulan - 1;
$prev_tahun = $tahun;
if ($prev_bulan < 1) {
    $prev_bulan = 12;
    $prev_tahun--;
}

$next_bulan = $bulan + 1;
$next_tahun = $tahun;
if ($next_bulan > 12) {
    $next_bulan = 1;
    $next_tahun++;
}

$list = $cicilan_list ?? [];
?>

<!-- External CSS -->
<link rel="stylesheet" href="<?= base_url('assets/css/custom/pinjaman/cicilan.css') ?>">

<!-- Main content -->
<section class="content">
    <div class="container-fluid">
        
        <!-- Filter -->
        <div class="card card-outline card-primary">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-filter mr-1"></i> Filter Periode</h3>
            </div>
            <div class="card-body">
                <form method="get" action="<?= base_url('pinjaman/cicilan') ?>" id="form-filter">
                    <div class="row">
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Bulan</label>
                                <select name="bulan" class="form-control" id="filter-bulan">
                                    <?php foreach($bulan_list as $key => $nama): ?>
                                    <option value="<?= (int)$key ?>" <?= $bulan == $key ? 'selected' : '' ?>><?= htmlspecialchars($nama) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Tahun</label>
                                <select name="tahun" class="form-control" id="filter-tahun">
                                    <?php foreach($tahun_list as $t): ?>
                                    <option value="<?= (int)$t ?>" <?= $tahun == $t ? 'selected' : '' ?>><?= (int)$t ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>&nbsp;</label>
                                <div>
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-search mr-1"></i> Tampilkan
                                    </button>
                                    <a href="<?= base_url('pinjaman/cicilan') ?>" class="btn btn-secondary" title="Reset ke bulan ini">
                                        <i class="fas fa-sync"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>&nbsp;</label>
                                <div class="alert alert-info mb-0 py-2">
                                    <strong>Total Cicilan:</strong><br>
                                    <span class="h5">Rp <?= number_format($total_cicilan ?? 0, 0, ',', '.') ?></span>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Quick Navigation -->
        <div class="row mb-3">
            <div class="col-12">
                <div class="btn-group" role="group">
                    <a href="<?= base_url('pinjaman/cicilan?bulan=' . $prev_bulan . '&tahun=' . $prev_tahun) ?>" class="btn btn-outline-secondary btn-sm">
                        <i class="fas fa-chevron-left mr-1"></i> <?= $bulan_list[$prev_bulan] ?? '' ?> <?= $prev_tahun ?>
                    </a>
                    <button type="button" class="btn btn-primary btn-sm" disabled>
                        <i class="fas fa-calendar mr-1"></i> <?= $bulan_list[$bulan] ?? '' ?> <?= $tahun ?>
                    </button>
                    <a href="<?= base_url('pinjaman/cicilan?bulan=' . $next_bulan . '&tahun=' . $next_tahun) ?>" class="btn btn-outline-secondary btn-sm">
                        <?= $bulan_list[$next_bulan] ?? '' ?> <?= $next_tahun ?> <i class="fas fa-chevron-right ml-1"></i>
                    </a>
                </div>
            </div>
        </div>
        
        <!-- Data Cicilan -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="fas fa-list mr-1"></i> 
                    Daftar Cicilan Pinjaman - <?= htmlspecialchars($bulan_list[$bulan] ?? '') ?> <?= (int)$tahun ?>
                    <span class="badge badge-primary ml-2"><?= count($list) ?> karyawan</span>
                </h3>
                <?php if(!empty($list)): ?>
                <div class="card-tools">
                    <a href="<?= base_url('pinjaman/export_cicilan?bulan=' . $bulan . '&tahun=' . $tahun) ?>" class="btn btn-success btn-sm" title="Export Excel">
                        <i class="fas fa-file-excel mr-1"></i> Export
                    </a>
                </div>
                <?php endif; ?>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-striped table-hover" id="tabel-cicilan">
                        <thead class="bg-info">
                            <tr>
                                <th class="text-center" width="5%">No</th>
                                <th>Karyawan</th>
                                <th>Divisi / Lapak</th>
                                <th>Kode Pinjaman</th>
                                <th>Keperluan</th>
                                <th class="text-center">Cicilan Ke</th>
                                <th class="text-right">Jumlah</th>
                                <th class="text-right">Sisa Hutang</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if(empty($list)): ?>
                            <tr>
                                <td colspan="8" class="text-center text-muted py-4">
                                    <i class="fas fa-check-circle fa-3x mb-3 text-success d-block"></i>
                                    Tidak ada cicilan pinjaman untuk periode ini
                                </td>
                            </tr>
                            <?php else: ?>
                            <?php $no = 1; foreach($list as $c): ?>
                            <tr>
                                <td class="text-center"><?= $no++ ?></td>
                                <td>
                                    <strong><?= htmlspecialchars($c->nama_karyawan ?? '-') ?></strong>
                                    <br><small class="text-muted"><?= htmlspecialchars($c->nik ?? '-') ?></small>
                                </td>
                                <td>
                                    <?= htmlspecialchars($c->nama_divisi ?? '-') ?>
                                    <?php if(!empty($c->nama_lapak)): ?>
                                    <br><small class="text-info"><i class="fas fa-store"></i> <?= htmlspecialchars($c->nama_lapak) ?></small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <a href="<?= base_url('pinjaman/detail/' . (int)$c->pinjaman_id) ?>" class="text-primary font-weight-bold">
                                        <?= htmlspecialchars($c->kode_pinjaman ?? '-') ?>
                                    </a>
                                </td>
                                <td><?= htmlspecialchars($c->keperluan ?? '-') ?></td>
                                <td class="text-center">
                                    <span class="badge badge-info"><?= (int)($c->cicilan_ke ?? 0) ?>/<?= (int)($c->total_cicilan ?? 0) ?></span>
                                    <?php if(isset($c->cicilan_ke, $c->total_cicilan) && $c->cicilan_ke == $c->total_cicilan): ?>
                                    <br><small class="text-success"><i class="fas fa-flag-checkered"></i> Terakhir</small>
                                    <?php endif; ?>
                                </td>
                                <td class="text-right font-weight-bold">Rp <?= number_format($c->jumlah ?? 0, 0, ',', '.') ?></td>
                                <td class="text-right">
                                    <?php $sisa = $c->sisa_pinjaman ?? 0; ?>
                                    <?php if($sisa > 0): ?>
                                    <span class="text-danger">Rp <?= number_format($sisa, 0, ',', '.') ?></span>
                                    <?php else: ?>
                                    <span class="text-success"><i class="fas fa-check"></i> Lunas</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                        <?php if(!empty($list)): ?>
                        <tfoot class="bg-light">
                            <tr>
                                <th colspan="6" class="text-right">Total Cicilan Bulan Ini:</th>
                                <th class="text-right text-primary h5">Rp <?= number_format($total_cicilan ?? 0, 0, ',', '.') ?></th>
                                <th></th>
                            </tr>
                        </tfoot>
                        <?php endif; ?>
                    </table>
                </div>
            </div>
        </div>
        
        <!-- Summary Cards -->
        <?php if(!empty($list)): ?>
        <div class="row">
            <div class="col-md-4">
                <div class="info-box bg-info">
                    <span class="info-box-icon"><i class="fas fa-users"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">Jumlah Karyawan</span>
                        <span class="info-box-number"><?= count($list) ?></span>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="info-box bg-warning">
                    <span class="info-box-icon"><i class="fas fa-money-bill-wave"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">Total Potongan</span>
                        <span class="info-box-number">Rp <?= number_format($total_cicilan ?? 0, 0, ',', '.') ?></span>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="info-box bg-success">
                    <span class="info-box-icon"><i class="fas fa-calculator"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">Rata-rata per Karyawan</span>
                        <span class="info-box-number">Rp <?= count($list) > 0 ? number_format(($total_cicilan ?? 0) / count($list), 0, ',', '.') : '0' ?></span>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Info -->
        <div class="callout callout-info">
            <h5><i class="fas fa-info-circle mr-1"></i> Informasi</h5>
            <p class="mb-0">
                Data di atas adalah cicilan pinjaman yang akan dipotong dari gaji karyawan pada periode 
                <strong><?= htmlspecialchars($bulan_list[$bulan] ?? '') ?> <?= (int)$tahun ?></strong>. 
                Potongan ini akan otomatis muncul saat proses penggajian.
            </p>
        </div>
        
        <!-- Back -->
        <a href="<?= base_url('pinjaman') ?>" class="btn btn-secondary">
            <i class="fas fa-arrow-left mr-1"></i> Kembali
        </a>
        
    </div>
</section>

<!-- External JavaScript -->
<script src="<?= base_url('assets/js/custom/pinjaman/cicilan.js') ?>"></script>