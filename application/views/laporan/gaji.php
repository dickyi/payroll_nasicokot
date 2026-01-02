<!-- 
/**
 * View: Laporan Gaji
 * 
 * @version 2.0 - External CSS & JS
 * @update  26 Desember 2025
 */
-->

<?php
// Prepare data
$nama_bulan = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
?>

<!-- External CSS -->
<link rel="stylesheet" href="<?= base_url('assets/css/custom/laporan/gaji.css') ?>">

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
                <form method="GET" action="<?= base_url('laporan/gaji') ?>" id="formFilter">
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
                                <label>Status</label>
                                <select name="status" class="form-control">
                                    <option value="">-- Semua --</option>
                                    <option value="draft" <?= isset($filters['status']) && $filters['status'] == 'draft' ? 'selected' : '' ?>>Draft</option>
                                    <option value="final" <?= isset($filters['status']) && $filters['status'] == 'final' ? 'selected' : '' ?>>Final</option>
                                    <option value="dibayar" <?= isset($filters['status']) && $filters['status'] == 'dibayar' ? 'selected' : '' ?>>Dibayar</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-12">
                            <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i> Tampilkan</button>
                            <a href="<?= base_url('laporan/gaji') ?>" class="btn btn-secondary"><i class="fas fa-sync"></i> Reset</a>
                            <a href="<?= base_url('laporan/export_gaji?bulan=' . $filter_bulan . '&tahun=' . $filter_tahun) ?>" class="btn btn-success float-right"><i class="fas fa-file-excel"></i> Export Excel</a>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Summary Cards -->
        <div class="row">
            <div class="col-lg-3 col-6">
                <div class="small-box bg-info">
                    <div class="inner"><h3><?= $summary->total_karyawan ?></h3><p>Total Karyawan</p></div>
                    <div class="icon"><i class="fas fa-users"></i></div>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="small-box bg-success">
                    <div class="inner"><h3>Rp <?= number_format($summary->grand_total / 1000000, 1) ?>jt</h3><p>Total Gaji Bersih</p></div>
                    <div class="icon"><i class="fas fa-money-bill-wave"></i></div>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="small-box bg-warning">
                    <div class="inner"><h3><?= $summary->sudah_dibayar ?></h3><p>Sudah Dibayar</p></div>
                    <div class="icon"><i class="fas fa-check-circle"></i></div>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="small-box bg-danger">
                    <div class="inner"><h3><?= $summary->belum_dibayar ?></h3><p>Belum Dibayar</p></div>
                    <div class="icon"><i class="fas fa-clock"></i></div>
                </div>
            </div>
        </div>

        <!-- Summary Detail Cards -->
        <div class="row">
            <div class="col-md-6">
                <div class="card card-outline card-info">
                    <div class="card-header"><h3 class="card-title"><i class="fas fa-chart-pie"></i> Ringkasan Komponen Gaji</h3></div>
                    <div class="card-body p-0">
                        <table class="table table-sm table-striped mb-0">
                            <tbody>
                                <tr><td>Total Gaji Pokok</td><td class="text-right font-weight-bold">Rp <?= number_format($summary->total_gaji_pokok, 0, ',', '.') ?></td></tr>
                                <tr><td>Total Bonus Omset</td><td class="text-right font-weight-bold text-success">Rp <?= number_format($summary->total_bonus_omset, 0, ',', '.') ?></td></tr>
                                <tr><td>Total Uang Bensin</td><td class="text-right font-weight-bold">Rp <?= number_format($summary->total_uang_bensin, 0, ',', '.') ?></td></tr>
                                <tr><td>Total Uang Bersih Alat</td><td class="text-right font-weight-bold">Rp <?= number_format($summary->total_uang_bersih_alat, 0, ',', '.') ?></td></tr>
                                <tr><td>Total Bonus Tidak Libur</td><td class="text-right font-weight-bold text-success">Rp <?= number_format($summary->total_bonus_tidak_libur, 0, ',', '.') ?></td></tr>
                                <tr class="bg-light"><td>Total Potongan Libur</td><td class="text-right font-weight-bold text-danger">- Rp <?= number_format($summary->total_potongan_libur, 0, ',', '.') ?></td></tr>
                                <tr class="bg-light"><td>Total Potongan Alpha</td><td class="text-right font-weight-bold text-danger">- Rp <?= number_format($summary->total_potongan_alpha, 0, ',', '.') ?></td></tr>
                                <tr class="bg-light"><td>Total Potongan Lain</td><td class="text-right font-weight-bold text-danger">- Rp <?= number_format($summary->total_potongan, 0, ',', '.') ?></td></tr>
                                <tr class="bg-primary text-white"><td><strong>GRAND TOTAL</strong></td><td class="text-right"><strong>Rp <?= number_format($summary->grand_total, 0, ',', '.') ?></strong></td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card card-outline card-success">
                    <div class="card-header"><h3 class="card-title"><i class="fas fa-building"></i> Rekap per Divisi</h3></div>
                    <div class="card-body p-0">
                        <table class="table table-sm table-striped mb-0">
                            <thead><tr><th>Divisi</th><th class="text-center">Jml</th><th class="text-right">Total Gaji</th><th class="text-right">Rata-rata</th></tr></thead>
                            <tbody>
                                <?php if (!empty($gaji_per_divisi)): ?>
                                    <?php foreach ($gaji_per_divisi as $divisi): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($divisi->nama_divisi) ?></td>
                                        <td class="text-center"><?= $divisi->jumlah_karyawan ?></td>
                                        <td class="text-right">Rp <?= number_format($divisi->total_gaji_bersih, 0, ',', '.') ?></td>
                                        <td class="text-right">Rp <?= number_format($divisi->rata_rata_gaji, 0, ',', '.') ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr><td colspan="4" class="text-center text-muted py-3">Tidak ada data</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Data Table -->
        <div class="card card-outline card-primary">
            <div class="card-header"><h3 class="card-title"><i class="fas fa-table"></i> Detail Laporan Gaji - <?= htmlspecialchars($summary->periode) ?></h3></div>
            <div class="card-body">
                <div class="table-responsive">
                    <table id="tableGaji" class="table table-bordered table-striped table-hover table-sm">
                        <thead class="bg-primary text-white">
                            <tr>
                                <th class="text-center" width="40">No</th>
                                <th>NIK</th>
                                <th>Nama Karyawan</th>
                                <th>Divisi</th>
                                <th class="text-right">Gaji Pokok</th>
                                <th class="text-right">Bonus</th>
                                <th class="text-right">U. Bensin</th>
                                <th class="text-right">U. Bersih Alat</th>
                                <th class="text-right">Potongan</th>
                                <th class="text-right">Gaji Bersih</th>
                                <th class="text-center">Status</th>
                                <th class="text-center" width="80">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($laporan)): ?>
                                <?php $no = 1; foreach ($laporan as $row): ?>
                                <tr>
                                    <td class="text-center"><?= $no++ ?></td>
                                    <td><?= htmlspecialchars($row->nik) ?></td>
                                    <td><?= htmlspecialchars($row->nama_lengkap) ?></td>
                                    <td><?= htmlspecialchars($row->nama_divisi) ?></td>
                                    <td class="text-right"><?= number_format($row->gaji_pokok_bersih, 0, ',', '.') ?></td>
                                    <td class="text-right text-success"><?= number_format($row->bonus_omset + $row->bonus_tidak_libur, 0, ',', '.') ?></td>
                                    <td class="text-right"><?= number_format($row->total_uang_bensin, 0, ',', '.') ?></td>
                                    <td class="text-right"><?= number_format($row->uang_bersih_alat, 0, ',', '.') ?></td>
                                    <td class="text-right text-danger"><?= number_format($row->total_potongan + $row->potongan_libur + $row->potongan_alpha, 0, ',', '.') ?></td>
                                    <td class="text-right font-weight-bold"><?= number_format($row->gaji_bersih, 0, ',', '.') ?></td>
                                    <td class="text-center"><?php $badge_class = ['draft' => 'badge-secondary', 'final' => 'badge-info', 'dibayar' => 'badge-success']; $class = $badge_class[$row->status] ?? 'badge-secondary'; ?><span class="badge <?= $class ?>"><?= ucfirst($row->status) ?></span></td>
                                    <td class="text-center">
                                        <div class="btn-group">
                                            <a href="<?= base_url('laporan/slip_gaji/' . $row->id) ?>" class="btn btn-xs btn-info" title="Lihat Slip"><i class="fas fa-eye"></i></a>
                                            <a href="<?= base_url('laporan/print_slip_gaji/' . $row->id) ?>" class="btn btn-xs btn-secondary" title="Print" target="_blank"><i class="fas fa-print"></i></a>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="12" class="text-center text-muted py-4"><i class="fas fa-inbox fa-3x mb-3 d-block"></i>Tidak ada data gaji untuk periode ini</td></tr>
                            <?php endif; ?>
                        </tbody>
                        <?php if (!empty($laporan)): ?>
                        <tfoot class="bg-light font-weight-bold">
                            <tr>
                                <td colspan="4" class="text-right">TOTAL</td>
                                <td class="text-right"><?= number_format($summary->total_gaji_pokok, 0, ',', '.') ?></td>
                                <td class="text-right text-success"><?= number_format($summary->total_bonus_omset + $summary->total_bonus_tidak_libur, 0, ',', '.') ?></td>
                                <td class="text-right"><?= number_format($summary->total_uang_bensin, 0, ',', '.') ?></td>
                                <td class="text-right"><?= number_format($summary->total_uang_bersih_alat, 0, ',', '.') ?></td>
                                <td class="text-right text-danger"><?= number_format($summary->total_potongan + $summary->total_potongan_libur + $summary->total_potongan_alpha, 0, ',', '.') ?></td>
                                <td class="text-right"><?= number_format($summary->grand_total, 0, ',', '.') ?></td>
                                <td colspan="2"></td>
                            </tr>
                        </tfoot>
                        <?php endif; ?>
                    </table>
                </div>
            </div>
        </div>

        <!-- Legend -->
        <div class="card">
            <div class="card-body py-2">
                <small class="text-muted"><strong>Keterangan Status:</strong><span class="badge badge-secondary ml-2">Draft</span> = Gaji masih draft<span class="badge badge-info ml-2">Final</span> = Gaji sudah final<span class="badge badge-success ml-2">Dibayar</span> = Gaji sudah dibayarkan</small>
            </div>
        </div>

    </div>
</section>

<!-- JavaScript Configuration -->
<script>
var LAPORAN_GAJI_CONFIG = {
    baseUrl: <?= json_encode(base_url()) ?>
};

if (typeof setLaporanGajiConfig === 'function') {
    setLaporanGajiConfig(LAPORAN_GAJI_CONFIG);
}
</script>

<!-- External JavaScript -->
<script src="<?= base_url('assets/js/custom/laporan/gaji.js') ?>"></script>