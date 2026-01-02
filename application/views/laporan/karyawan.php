<!-- 
/**
 * View: Laporan Karyawan
 * 
 * @version 2.0 - External CSS & JS
 * @update  26 Desember 2025
 */
-->

<?php 
// Default values jika variabel tidak terdefinisi
$karyawan = $karyawan ?? [];
$statistik = $statistik ?? (object)[
    'total_aktif' => 0,
    'total_nonaktif' => 0,
    'total_resign' => 0,
    'karyawan_baru' => 0,
    'rata_rata_masa_kerja' => 0,
    'per_divisi' => []
];
$divisi_list = $divisi_list ?? [];
$filter_status = $filter_status ?? '';
$filter_divisi = $filter_divisi ?? '';
$filter_tgl_dari = $filter_tgl_dari ?? '';
$filter_tgl_sampai = $filter_tgl_sampai ?? '';

// Prepare chart data
$divisi_labels = [];
$divisi_data = [];
$divisi_colors = [
    'rgba(54, 162, 235, 0.8)',
    'rgba(255, 99, 132, 0.8)',
    'rgba(255, 206, 86, 0.8)',
    'rgba(75, 192, 192, 0.8)',
    'rgba(153, 102, 255, 0.8)',
    'rgba(255, 159, 64, 0.8)',
    'rgba(199, 199, 199, 0.8)',
    'rgba(83, 102, 255, 0.8)',
    'rgba(255, 99, 255, 0.8)',
    'rgba(99, 255, 132, 0.8)'
];

if (!empty($statistik->per_divisi)) {
    foreach ($statistik->per_divisi as $div) {
        $divisi_labels[] = $div->nama_divisi;
        $divisi_data[] = $div->jumlah;
    }
}

// Calculate totals
$total = ($statistik->total_aktif ?? 0) + ($statistik->total_nonaktif ?? 0) + ($statistik->total_resign ?? 0);
$persen_aktif = $total > 0 ? (($statistik->total_aktif ?? 0) / $total) * 100 : 0;
$rata_bulan = $statistik->rata_rata_masa_kerja ?? 0;
$rata_tahun = floor($rata_bulan / 12);
$sisa_bulan = $rata_bulan % 12;
$total_aktif = $statistik->total_aktif ?? 1;
?>

<!-- External CSS -->
<link rel="stylesheet" href="<?= base_url('assets/css/custom/laporan/karyawan.css') ?>">

<!-- Main content -->
<section class="content">
    <div class="container-fluid">
        
        <!-- Filter Card -->
        <div class="card card-outline card-primary">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-filter"></i> Filter Data</h3>
                <div class="card-tools"><button type="button" class="btn btn-tool" data-card-widget="collapse"><i class="fas fa-minus"></i></button></div>
            </div>
            <div class="card-body">
                <form method="get" action="<?= base_url('laporan/karyawan') ?>">
                    <div class="row">
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Status Karyawan</label>
                                <select name="status" class="form-control select2" style="width: 100%;">
                                    <option value="">-- Semua Status --</option>
                                    <option value="aktif" <?= $filter_status == 'aktif' ? 'selected' : '' ?>>Aktif</option>
                                    <option value="non-aktif" <?= $filter_status == 'non-aktif' ? 'selected' : '' ?>>Non-Aktif</option>
                                    <option value="resign" <?= $filter_status == 'resign' ? 'selected' : '' ?>>Resign</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Divisi</label>
                                <select name="divisi" class="form-control select2" style="width: 100%;">
                                    <option value="">-- Semua Divisi --</option>
                                    <?php if (!empty($divisi_list)): foreach ($divisi_list as $div): ?>
                                        <option value="<?= $div->id ?>" <?= $filter_divisi == $div->id ? 'selected' : '' ?>><?= htmlspecialchars($div->nama_divisi) ?></option>
                                    <?php endforeach; endif; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                <label>Tanggal Masuk Dari</label>
                                <input type="date" name="tgl_dari" class="form-control" value="<?= $filter_tgl_dari ?>">
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                <label>Tanggal Masuk Sampai</label>
                                <input type="date" name="tgl_sampai" class="form-control" value="<?= $filter_tgl_sampai ?>">
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                <label>&nbsp;</label>
                                <div>
                                    <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i> Filter</button>
                                    <a href="<?= base_url('laporan/karyawan') ?>" class="btn btn-secondary"><i class="fas fa-sync"></i> Reset</a>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Summary Cards -->
        <div class="row">
            <div class="col-lg-3 col-6">
                <div class="small-box bg-success">
                    <div class="inner"><h3><?= number_format($statistik->total_aktif ?? 0) ?></h3><p>Karyawan Aktif</p></div>
                    <div class="icon"><i class="fas fa-user-check"></i></div>
                    <a href="<?= base_url('laporan/karyawan?status=aktif') ?>" class="small-box-footer">Lihat Detail <i class="fas fa-arrow-circle-right"></i></a>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="small-box bg-warning">
                    <div class="inner"><h3><?= number_format($statistik->total_nonaktif ?? 0) ?></h3><p>Karyawan Non-Aktif</p></div>
                    <div class="icon"><i class="fas fa-user-clock"></i></div>
                    <a href="<?= base_url('laporan/karyawan?status=non-aktif') ?>" class="small-box-footer">Lihat Detail <i class="fas fa-arrow-circle-right"></i></a>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="small-box bg-danger">
                    <div class="inner"><h3><?= number_format($statistik->total_resign ?? 0) ?></h3><p>Karyawan Resign</p></div>
                    <div class="icon"><i class="fas fa-user-times"></i></div>
                    <a href="<?= base_url('laporan/karyawan?status=resign') ?>" class="small-box-footer">Lihat Detail <i class="fas fa-arrow-circle-right"></i></a>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="small-box bg-info">
                    <div class="inner"><h3><?= number_format($statistik->karyawan_baru ?? 0) ?></h3><p>Karyawan Baru (Bulan Ini)</p></div>
                    <div class="icon"><i class="fas fa-user-plus"></i></div>
                    <a href="#" class="small-box-footer"><i class="fas fa-calendar-alt"></i> <?= date('F Y') ?></a>
                </div>
            </div>
        </div>
        
        <!-- Info Boxes Row -->
        <div class="row">
            <div class="col-md-4">
                <div class="info-box bg-gradient-primary">
                    <span class="info-box-icon"><i class="fas fa-users"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">Total Karyawan</span>
                        <span class="info-box-number"><?= number_format($total) ?></span>
                        <div class="progress"><div class="progress-bar" style="width: <?= $persen_aktif ?>%"></div></div>
                        <span class="progress-description"><?= number_format($persen_aktif, 1) ?>% karyawan aktif</span>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="info-box bg-gradient-success">
                    <span class="info-box-icon"><i class="fas fa-clock"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">Rata-rata Masa Kerja</span>
                        <span class="info-box-number"><?= $rata_tahun ?> Tahun <?= round($sisa_bulan) ?> Bulan</span>
                        <span class="progress-description">Total <?= round($rata_bulan) ?> bulan rata-rata</span>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="info-box bg-gradient-warning">
                    <span class="info-box-icon"><i class="fas fa-building"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">Jumlah Divisi Aktif</span>
                        <span class="info-box-number"><?= count($statistik->per_divisi ?? []) ?></span>
                        <span class="progress-description">Dengan karyawan aktif</span>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Charts Row -->
        <div class="row">
            <!-- Distribusi Per Divisi -->
            <div class="col-md-6">
                <div class="card card-outline card-primary">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-chart-pie"></i> Distribusi Karyawan per Divisi</h3>
                        <div class="card-tools"><button type="button" class="btn btn-tool" data-card-widget="collapse"><i class="fas fa-minus"></i></button></div>
                    </div>
                    <div class="card-body">
                        <div class="chart-container"><canvas id="chartDivisi"></canvas></div>
                    </div>
                </div>
            </div>
            
            <!-- Statistik per Divisi Table -->
            <div class="col-md-6">
                <div class="card card-outline card-success">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-table"></i> Detail per Divisi</h3>
                        <div class="card-tools"><button type="button" class="btn btn-tool" data-card-widget="collapse"><i class="fas fa-minus"></i></button></div>
                    </div>
                    <div class="card-body p-0">
                        <table class="table table-striped table-sm mb-0">
                            <thead class="bg-light"><tr><th>Divisi</th><th class="text-center">Jumlah</th><th class="text-center">Persentase</th><th>Progress</th></tr></thead>
                            <tbody>
                                <?php if (!empty($statistik->per_divisi)): foreach ($statistik->per_divisi as $div): $persen = ($div->jumlah / $total_aktif) * 100; ?>
                                <tr>
                                    <td><?= htmlspecialchars($div->nama_divisi) ?></td>
                                    <td class="text-center"><span class="badge badge-primary"><?= $div->jumlah ?></span></td>
                                    <td class="text-center"><?= number_format($persen, 1) ?>%</td>
                                    <td><div class="progress progress-sm"><div class="progress-bar bg-primary" style="width: <?= $persen ?>%"></div></div></td>
                                </tr>
                                <?php endforeach; endif; ?>
                            </tbody>
                            <tfoot class="bg-light"><tr><th>Total</th><th class="text-center"><span class="badge badge-success"><?= $statistik->total_aktif ?? 0 ?></span></th><th class="text-center">100%</th><th></th></tr></tfoot>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Main Data Table -->
        <div class="card card-outline card-info">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-list"></i> Daftar Karyawan<?php if (!empty($filter_status) || !empty($filter_divisi)): ?> <small class="text-muted">(Filtered)</small><?php endif; ?></h3>
                <div class="card-tools">
                    <button type="button" class="btn btn-sm btn-success" onclick="exportExcel()"><i class="fas fa-file-excel"></i> Export Excel</button>
                    <button type="button" class="btn btn-sm btn-danger" onclick="exportPDF()"><i class="fas fa-file-pdf"></i> Export PDF</button>
                    <button type="button" class="btn btn-tool" data-card-widget="collapse"><i class="fas fa-minus"></i></button>
                </div>
            </div>
            <div class="card-body">
                <table id="tableKaryawan" class="table table-bordered table-striped table-hover">
                    <thead class="bg-primary text-white">
                        <tr>
                            <th class="text-center" width="5%">No</th>
                            <th>NIK</th>
                            <th>Nama Lengkap</th>
                            <th>Divisi</th>
                            <th class="text-center">Status</th>
                            <th class="text-center">Tipe</th>
                            <th class="text-center">Masa Kerja</th>
                            <th class="text-right">Gaji Pokok</th>
                            <th class="text-center">Lapak</th>
                            <th class="text-right">Hutang</th>
                            <th class="text-center">Tgl Masuk</th>
                            <th class="text-center" width="8%">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($karyawan)): $no = 1; foreach ($karyawan as $row): 
                            $status_class = ['aktif' => 'success', 'non-aktif' => 'warning', 'resign' => 'danger'];
                            $status_icon = ['aktif' => 'check-circle', 'non-aktif' => 'pause-circle', 'resign' => 'times-circle'];
                            $class = $status_class[$row->status] ?? 'secondary';
                            $icon = $status_icon[$row->status] ?? 'question-circle';
                            $tipe_class = ['tetap' => 'primary', 'kontrak' => 'info', 'magang' => 'warning'];
                            $tipe = $row->status_karyawan ?? 'tetap';
                            $tahun = $row->masa_kerja_tahun ?? 0;
                            $bulan = $row->masa_kerja_bulan ?? 0;
                        ?>
                        <tr>
                            <td class="text-center"><?= $no++ ?></td>
                            <td><code><?= htmlspecialchars($row->nik) ?></code></td>
                            <td><strong><?= htmlspecialchars($row->nama_lengkap) ?></strong><?php if (!empty($row->no_hp)): ?><br><small class="text-muted"><i class="fas fa-phone"></i> <?= htmlspecialchars($row->no_hp) ?></small><?php endif; ?></td>
                            <td><span class="badge badge-secondary"><?= htmlspecialchars($row->nama_divisi) ?></span></td>
                            <td class="text-center"><span class="badge badge-<?= $class ?>"><i class="fas fa-<?= $icon ?>"></i> <?= ucfirst($row->status) ?></span></td>
                            <td class="text-center"><span class="badge badge-<?= $tipe_class[$tipe] ?? 'secondary' ?>"><?= ucfirst($tipe) ?></span></td>
                            <td class="text-center"><?php if ($tahun > 0): ?><span class="badge badge-success"><?= $tahun ?> thn</span><?php endif; ?><?php if ($bulan > 0): ?><span class="badge badge-info"><?= $bulan ?> bln</span><?php endif; ?><?php if ($tahun == 0 && $bulan == 0): ?><span class="badge badge-warning">Baru</span><?php endif; ?></td>
                            <td class="text-right"><strong>Rp <?= number_format($row->gaji_pokok_bulanan ?? 0, 0, ',', '.') ?></strong></td>
                            <td class="text-center"><?php if (($row->jumlah_lapak ?? 0) > 0): ?><span class="badge badge-primary"><i class="fas fa-store"></i> <?= $row->jumlah_lapak ?></span><?php else: ?><span class="badge badge-secondary">-</span><?php endif; ?></td>
                            <td class="text-right"><?php if (($row->total_hutang ?? 0) > 0): ?><span class="text-danger"><strong>Rp <?= number_format($row->total_hutang, 0, ',', '.') ?></strong></span><?php else: ?><span class="text-success">-</span><?php endif; ?></td>
                            <td class="text-center"><?= date('d/m/Y', strtotime($row->tanggal_masuk)) ?></td>
                            <td class="text-center">
                                <div class="btn-group">
                                    <a href="<?= base_url('laporan/karyawan/detail/' . $row->id) ?>" class="btn btn-xs btn-info" title="Detail"><i class="fas fa-eye"></i></a>
                                    <a href="<?= base_url('laporan/karyawan/history/' . $row->id) ?>" class="btn btn-xs btn-warning" title="History Gaji"><i class="fas fa-history"></i></a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
                
                <?php if (empty($karyawan)): ?>
                <!-- Empty State - Outside table to prevent DataTable issues -->
                <div class="text-center text-muted py-4">
                    <i class="fas fa-inbox fa-3x mb-3 d-block"></i>
                    <p>Tidak ada data karyawan untuk filter ini</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Keterangan -->
        <div class="card card-outline card-secondary">
            <div class="card-body">
                <h6><i class="fas fa-info-circle"></i> Keterangan Status & Tipe:</h6>
                <div class="row">
                    <div class="col-md-6">
                        <p class="mb-1"><strong>Status Karyawan:</strong></p>
                        <span class="badge badge-success mr-2"><i class="fas fa-check-circle"></i> Aktif</span> = Karyawan yang sedang bekerja<br>
                        <span class="badge badge-warning mr-2"><i class="fas fa-pause-circle"></i> Non-Aktif</span> = Karyawan yang sedang tidak aktif sementara<br>
                        <span class="badge badge-danger mr-2"><i class="fas fa-times-circle"></i> Resign</span> = Karyawan yang sudah keluar
                    </div>
                    <div class="col-md-6">
                        <p class="mb-1"><strong>Tipe Karyawan:</strong></p>
                        <span class="badge badge-primary mr-2">Tetap</span> = Karyawan tetap<br>
                        <span class="badge badge-info mr-2">Kontrak</span> = Karyawan kontrak<br>
                        <span class="badge badge-warning mr-2">Magang</span> = Karyawan magang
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
var LAPORAN_KARYAWAN_CONFIG = {
    baseUrl: <?= json_encode(base_url()) ?>,
    exportUrl: <?= json_encode(base_url('laporan/karyawan/export')) ?>,
    chartLabels: <?= json_encode($divisi_labels) ?>,
    chartData: <?= json_encode($divisi_data) ?>,
    chartColors: <?= json_encode(array_slice($divisi_colors, 0, count($divisi_data))) ?>
};

if (typeof setLaporanKaryawanConfig === 'function') {
    setLaporanKaryawanConfig(LAPORAN_KARYAWAN_CONFIG);
}
</script>

<!-- External JavaScript -->
<script src="<?= base_url('assets/js/custom/laporan/karyawan.js') ?>"></script>