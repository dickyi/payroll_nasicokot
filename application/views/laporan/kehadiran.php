<!-- 
/**
 * View: Laporan Kehadiran
 * 
 * @version 2.0 - External CSS & JS
 * @update  26 Desember 2025
 */
-->

<?php
// Prepare data
$nama_bulan = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

// Chart data for JavaScript
$chart_data = [
    'kerja' => $statistik->total_kerja ?? $statistik->total_hadir ?? 0,
    'izin' => $statistik->total_izin ?? 0,
    'sakit' => $statistik->total_sakit ?? 0,
    'alpha' => $statistik->total_alpha ?? 0,
    'libur' => $statistik->total_libur_massal ?? $statistik->total_libur ?? 0
];
?>

<!-- External CSS -->
<link rel="stylesheet" href="<?= base_url('assets/css/custom/laporan/kehadiran.css') ?>">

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
                <form method="GET" action="<?= base_url('laporan/kehadiran') ?>" id="formFilter">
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
                                <label>Status Karyawan</label>
                                <select name="status_karyawan" class="form-control">
                                    <option value="aktif" <?= isset($filters['status_karyawan']) && $filters['status_karyawan'] == 'aktif' ? 'selected' : '' ?>>Aktif</option>
                                    <option value="nonaktif" <?= isset($filters['status_karyawan']) && $filters['status_karyawan'] == 'nonaktif' ? 'selected' : '' ?>>Non-Aktif</option>
                                    <option value="">Semua</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-12">
                            <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i> Tampilkan</button>
                            <a href="<?= base_url('laporan/kehadiran') ?>" class="btn btn-secondary"><i class="fas fa-sync"></i> Reset</a>
                            <div class="btn-group float-right">
                                <a href="<?= base_url('laporan/kehadiran_harian') ?>" class="btn btn-info"><i class="fas fa-calendar-day"></i> Lihat Harian</a>
                                <a href="<?= base_url('laporan/export_kehadiran?bulan=' . $filter_bulan . '&tahun=' . $filter_tahun) ?>" class="btn btn-success"><i class="fas fa-file-excel"></i> Export Excel</a>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Statistics Cards -->
        <div class="row">
            <div class="col-lg-2 col-md-4 col-6">
                <div class="small-box bg-success">
                    <div class="inner"><h3><?= number_format($statistik->total_kerja ?? $statistik->total_hadir ?? 0) ?></h3><p>Total Kerja</p></div>
                    <div class="icon"><i class="fas fa-check"></i></div>
                </div>
            </div>
            <div class="col-lg-2 col-md-4 col-6">
                <div class="small-box bg-info">
                    <div class="inner"><h3><?= number_format($statistik->total_izin ?? 0) ?></h3><p>Total Izin</p></div>
                    <div class="icon"><i class="fas fa-clipboard-check"></i></div>
                </div>
            </div>
            <div class="col-lg-2 col-md-4 col-6">
                <div class="small-box bg-warning">
                    <div class="inner"><h3><?= number_format($statistik->total_sakit ?? 0) ?></h3><p>Total Sakit</p></div>
                    <div class="icon"><i class="fas fa-notes-medical"></i></div>
                </div>
            </div>
            <div class="col-lg-2 col-md-4 col-6">
                <div class="small-box bg-danger">
                    <div class="inner"><h3><?= number_format($statistik->total_alpha ?? 0) ?></h3><p>Total Alpha</p></div>
                    <div class="icon"><i class="fas fa-times-circle"></i></div>
                </div>
            </div>
            <div class="col-lg-2 col-md-4 col-6">
                <div class="small-box bg-secondary">
                    <div class="inner"><h3><?= number_format($statistik->total_libur_massal ?? $statistik->total_libur ?? 0) ?></h3><p>Libur Massal</p></div>
                    <div class="icon"><i class="fas fa-calendar-times"></i></div>
                </div>
            </div>
            <div class="col-lg-2 col-md-4 col-6">
                <div class="small-box bg-primary">
                    <div class="inner"><h3>Rp <?= number_format(($statistik->total_omset ?? 0) / 1000000, 1) ?>jt</h3><p>Total Omset</p></div>
                    <div class="icon"><i class="fas fa-money-bill-wave"></i></div>
                </div>
            </div>
        </div>

        <!-- Additional Stats Row -->
        <?php if (isset($statistik->total_porsi) || isset($statistik->total_karyawan)): ?>
        <div class="row">
            <div class="col-lg-3 col-md-6">
                <div class="info-box">
                    <span class="info-box-icon bg-olive"><i class="fas fa-users"></i></span>
                    <div class="info-box-content"><span class="info-box-text">Total Karyawan</span><span class="info-box-number"><?= $statistik->total_karyawan ?? 0 ?> orang</span></div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="info-box">
                    <span class="info-box-icon bg-teal"><i class="fas fa-utensils"></i></span>
                    <div class="info-box-content"><span class="info-box-text">Total Porsi</span><span class="info-box-number"><?= number_format($statistik->total_porsi ?? 0) ?> pcs</span></div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="info-box">
                    <span class="info-box-icon bg-purple"><i class="fas fa-store"></i></span>
                    <div class="info-box-content"><span class="info-box-text">Lapak Aktif</span><span class="info-box-number"><?= $statistik->total_lapak_aktif ?? 0 ?> lokasi</span></div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="info-box">
                    <span class="info-box-icon bg-maroon"><i class="fas fa-file-alt"></i></span>
                    <div class="info-box-content"><span class="info-box-text">Total Record</span><span class="info-box-number"><?= number_format($statistik->total_record ?? 0) ?></span></div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Charts Row -->
        <div class="row">
            <!-- Pie Chart Kehadiran -->
            <div class="col-md-4">
                <div class="card card-outline card-info">
                    <div class="card-header"><h3 class="card-title"><i class="fas fa-chart-pie"></i> Distribusi Kehadiran</h3></div>
                    <div class="card-body"><canvas id="chartKehadiran" style="height: 250px;"></canvas></div>
                </div>
            </div>
            
            <!-- Top Hadir -->
            <div class="col-md-4">
                <div class="card card-outline card-success">
                    <div class="card-header"><h3 class="card-title"><i class="fas fa-trophy"></i> Top 5 Kehadiran Terbaik</h3></div>
                    <div class="card-body p-0">
                        <table class="table table-sm table-striped mb-0">
                            <thead><tr><th width="30">#</th><th>Nama</th><th class="text-center">Kerja</th></tr></thead>
                            <tbody>
                                <?php if (!empty($statistik->top_hadir)): $rank = 1; foreach ($statistik->top_hadir as $top): ?>
                                <tr>
                                    <td><?php if ($rank <= 3): ?><span class="badge badge-<?= $rank == 1 ? 'warning' : ($rank == 2 ? 'secondary' : 'danger') ?>"><?= $rank ?></span><?php else: ?><?= $rank ?><?php endif; ?></td>
                                    <td><?= htmlspecialchars($top->nama_lengkap) ?></td>
                                    <td class="text-center"><span class="badge badge-success"><?= $top->jumlah_kerja ?? $top->jumlah_hadir ?? 0 ?> hari</span></td>
                                </tr>
                                <?php $rank++; endforeach; else: ?>
                                    <tr><td colspan="3" class="text-center text-muted">Tidak ada data</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            
            <!-- Top Alpha -->
            <div class="col-md-4">
                <div class="card card-outline card-danger">
                    <div class="card-header"><h3 class="card-title"><i class="fas fa-exclamation-triangle"></i> Top 5 Alpha Terbanyak</h3></div>
                    <div class="card-body p-0">
                        <table class="table table-sm table-striped mb-0">
                            <thead><tr><th width="30">#</th><th>Nama</th><th class="text-center">Alpha</th></tr></thead>
                            <tbody>
                                <?php if (!empty($statistik->top_alpha)): $rank = 1; foreach ($statistik->top_alpha as $top): ?>
                                <tr>
                                    <td><?= $rank ?></td>
                                    <td><?= htmlspecialchars($top->nama_lengkap) ?></td>
                                    <td class="text-center"><span class="badge badge-danger"><?= $top->jumlah_alpha ?> hari</span></td>
                                </tr>
                                <?php $rank++; endforeach; else: ?>
                                    <tr><td colspan="3" class="text-center text-muted">Tidak ada data alpha</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Top Omset -->
        <?php if (!empty($statistik->top_omset)): ?>
        <div class="row">
            <div class="col-md-12">
                <div class="card card-outline card-primary">
                    <div class="card-header"><h3 class="card-title"><i class="fas fa-star"></i> Top 5 Omset Tertinggi</h3></div>
                    <div class="card-body p-0">
                        <table class="table table-sm table-striped mb-0">
                            <thead><tr><th width="30">#</th><th>Nama Karyawan</th><th class="text-right">Total Omset</th></tr></thead>
                            <tbody>
                                <?php $rank = 1; foreach ($statistik->top_omset as $top): ?>
                                <tr>
                                    <td><?php if ($rank <= 3): ?><span class="badge badge-<?= $rank == 1 ? 'warning' : ($rank == 2 ? 'secondary' : 'info') ?>"><?= $rank ?></span><?php else: ?><?= $rank ?><?php endif; ?></td>
                                    <td><?= htmlspecialchars($top->nama_lengkap) ?></td>
                                    <td class="text-right"><strong>Rp <?= number_format($top->total_omset, 0, ',', '.') ?></strong></td>
                                </tr>
                                <?php $rank++; endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Data Table -->
        <div class="card card-outline card-primary">
            <div class="card-header"><h3 class="card-title"><i class="fas fa-table"></i> Rekap Kehadiran - <?= htmlspecialchars($statistik->periode) ?></h3></div>
            <div class="card-body">
                <div class="table-responsive">
                    <table id="tableKehadiran" class="table table-bordered table-striped table-hover table-sm">
                        <thead class="bg-primary text-white">
                            <tr>
                                <th class="text-center" rowspan="2" width="40">No</th>
                                <th rowspan="2">NIK</th>
                                <th rowspan="2">Nama Karyawan</th>
                                <th rowspan="2">Divisi</th>
                                <th class="text-center" colspan="5">Status Kehadiran</th>
                                <th class="text-center" rowspan="2">%</th>
                                <th class="text-right" rowspan="2">Total Omset</th>
                                <th class="text-center" colspan="3">Bonus/Potongan</th>
                                <th class="text-center" rowspan="2" width="60">Aksi</th>
                            </tr>
                            <tr>
                                <th class="text-center bg-success">Kerja</th>
                                <th class="text-center bg-info">Izin</th>
                                <th class="text-center bg-warning">Sakit</th>
                                <th class="text-center bg-danger">Alpha</th>
                                <th class="text-center bg-secondary">Libur</th>
                                <th class="text-center bg-teal">Bonus</th>
                                <th class="text-center bg-orange">Pot. Libur</th>
                                <th class="text-center bg-maroon">Pot. Alpha</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($laporan)): $no = 1; foreach ($laporan as $row): 
                                $persen = $row->persentase_kehadiran ?? 0;
                                $badge = 'success';
                                if ($persen < 70) $badge = 'danger';
                                elseif ($persen < 85) $badge = 'warning';
                            ?>
                            <tr>
                                <td class="text-center"><?= $no++ ?></td>
                                <td><?= htmlspecialchars($row->nik) ?></td>
                                <td><?= htmlspecialchars($row->nama_lengkap) ?></td>
                                <td><?= htmlspecialchars($row->nama_divisi) ?></td>
                                <td class="text-center"><span class="badge badge-success"><?= $row->total_kerja ?? $row->total_hadir ?? 0 ?></span></td>
                                <td class="text-center"><span class="badge badge-info"><?= $row->total_izin ?? 0 ?></span></td>
                                <td class="text-center"><span class="badge badge-warning"><?= $row->total_sakit ?? 0 ?></span></td>
                                <td class="text-center"><span class="badge badge-danger"><?= $row->total_alpha ?? 0 ?></span></td>
                                <td class="text-center"><span class="badge badge-secondary"><?= $row->total_libur_massal ?? $row->total_libur ?? 0 ?></span></td>
                                <td class="text-center"><span class="badge badge-<?= $badge ?>"><?= $persen ?>%</span></td>
                                <td class="text-right">Rp <?= number_format($row->total_omset ?? 0, 0, ',', '.') ?></td>
                                <td class="text-right text-success"><?php if (isset($row->bonus_tidak_libur) && $row->bonus_tidak_libur > 0): ?>+<?= number_format($row->bonus_tidak_libur, 0, ',', '.') ?><?php else: ?>-<?php endif; ?></td>
                                <td class="text-right text-danger"><?php if (isset($row->potongan_libur) && $row->potongan_libur > 0): ?>-<?= number_format($row->potongan_libur, 0, ',', '.') ?><?php else: ?>-<?php endif; ?></td>
                                <td class="text-right text-danger"><?php if (isset($row->potongan_alpha) && $row->potongan_alpha > 0): ?>-<?= number_format($row->potongan_alpha, 0, ',', '.') ?><?php else: ?>-<?php endif; ?></td>
                                <td class="text-center"><a href="<?= base_url('laporan/kalender_kehadiran/' . $row->karyawan_id . '?bulan=' . $filter_bulan . '&tahun=' . $filter_tahun) ?>" class="btn btn-xs btn-info" title="Lihat Kalender"><i class="fas fa-calendar-alt"></i></a></td>
                            </tr>
                            <?php endforeach; endif; ?>
                        </tbody>
                        <?php if (!empty($laporan)): ?>
                        <tfoot class="bg-light font-weight-bold">
                            <tr>
                                <td colspan="4" class="text-right">TOTAL</td>
                                <td class="text-center"><?= $statistik->total_kerja ?? $statistik->total_hadir ?? 0 ?></td>
                                <td class="text-center"><?= $statistik->total_izin ?? 0 ?></td>
                                <td class="text-center"><?= $statistik->total_sakit ?? 0 ?></td>
                                <td class="text-center"><?= $statistik->total_alpha ?? 0 ?></td>
                                <td class="text-center"><?= $statistik->total_libur_massal ?? $statistik->total_libur ?? 0 ?></td>
                                <td class="text-center">-</td>
                                <td class="text-right">Rp <?= number_format($statistik->total_omset ?? 0, 0, ',', '.') ?></td>
                                <td colspan="3" class="text-center">-</td>
                                <td></td>
                            </tr>
                        </tfoot>
                        <?php endif; ?>
                    </table>
                </div>
                
                <?php if (empty($laporan)): ?>
                <!-- Empty State - Outside table to prevent DataTable issues -->
                <div class="text-center text-muted py-4">
                    <i class="fas fa-inbox fa-3x mb-3 d-block"></i>
                    <p>Tidak ada data kehadiran untuk periode ini</p>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Legend -->
        <div class="card">
            <div class="card-body py-2">
                <small class="text-muted">
                    <strong>Keterangan Status:</strong>
                    <span class="badge badge-success ml-2">Kerja</span> = Masuk kerja normal
                    <span class="badge badge-info ml-2">Izin</span> = Izin dengan keterangan
                    <span class="badge badge-warning ml-2">Sakit</span> = Tidak masuk karena sakit
                    <span class="badge badge-danger ml-2">Alpha</span> = Tidak hadir tanpa keterangan
                    <span class="badge badge-secondary ml-2">Libur Massal</span> = Hari libur bersama
                </small>
                <br>
                <small class="text-muted">
                    <strong>Keterangan Jatah Libur:</strong>
                    Jatah libur = 2 hari/bulan | 
                    <span class="text-success">Bonus tidak libur = Rp 25.000/hari (max Rp 50.000)</span> | 
                    <span class="text-danger">Potongan melebihi jatah = Rp 25.000/hari</span> | 
                    <span class="text-danger">Potongan alpha = Rp 25.000/hari</span>
                </small>
            </div>
        </div>

    </div>
</section>

<!-- Chart.js CDN -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<!-- JavaScript Configuration -->
<script>
var LAPORAN_KEHADIRAN_CONFIG = {
    baseUrl: <?= json_encode(base_url()) ?>,
    chartData: <?= json_encode($chart_data) ?>
};

if (typeof setLaporanKehadiranConfig === 'function') {
    setLaporanKehadiranConfig(LAPORAN_KEHADIRAN_CONFIG);
}
</script>

<!-- External JavaScript -->
<script src="<?= base_url('assets/js/custom/laporan/kehadiran.js') ?>"></script>