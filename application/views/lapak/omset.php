<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<!-- ============================================
     FILE: application/views/lapak/omset.php
     VERSION: 2.1 - External CSS & JS
     ============================================ -->

<!-- External CSS -->
<link rel="stylesheet" href="<?= base_url('assets/css/custom/lapak/omset.css') ?>">

<?php
// Initialize variables with default values
if (!isset($omset) || !is_array($omset)) $omset = [];
if (!isset($lapak_list) || !is_array($lapak_list)) $lapak_list = [];
if (!isset($cuaca_list) || !is_array($cuaca_list)) $cuaca_list = ['cerah' => 'Cerah', 'mendung' => 'Mendung', 'hujan' => 'Hujan'];
if (!isset($rekap_bulanan) || !is_array($rekap_bulanan)) $rekap_bulanan = [];
if (!isset($libur_massal) || !is_array($libur_massal)) $libur_massal = [];
if (!isset($filter) || !is_array($filter)) $filter = [];
$filter = array_merge(['bulan' => date('m'), 'tahun' => date('Y'), 'lapak_id' => ''], $filter);

// Nama bulan Indonesia
$nama_bulan = [1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'];

// Get selected lapak name
$selected_lapak_nama = '';
if (!empty($filter['lapak_id'])) {
    foreach ($lapak_list as $l) {
        if ($l->id == $filter['lapak_id']) { $selected_lapak_nama = $l->nama_lapak ?? ''; break; }
    }
}

// Calculate statistics
$total_omset = 0; $total_porsi = 0; $total_modal = 0; $total_laba = 0; $total_hari = count($omset);
foreach ($omset as $o) {
    $total_omset += ($o->omset_harian ?? 0);
    $total_porsi += ($o->jumlah_porsi ?? 0);
    $total_modal += ($o->modal_harian ?? 0);
    $laba = isset($o->laba_kotor) ? $o->laba_kotor : (($o->omset_harian ?? 0) - ($o->modal_harian ?? 0));
    $total_laba += $laba;
}
$rata_omset = $total_hari > 0 ? $total_omset / $total_hari : 0;
$rata_porsi = $total_hari > 0 ? $total_porsi / $total_hari : 0;

// Cuaca config
$cuaca_config = [
    'cerah' => ['sun', 'warning', 'Cerah'],
    'mendung' => ['cloud', 'secondary', 'Mendung'],
    'berawan' => ['cloud', 'secondary', 'Berawan'],
    'hujan' => ['cloud-rain', 'info', 'Hujan'],
    'hujan_lebat' => ['cloud-showers-heavy', 'primary', 'Hujan Lebat']
];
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
        <?php if ($this->session->flashdata('warning')): ?>
        <div class="alert alert-warning alert-dismissible fade show"><button type="button" class="close" data-dismiss="alert">&times;</button><i class="fas fa-exclamation-triangle mr-2"></i><?= $this->session->flashdata('warning') ?></div>
        <?php endif; ?>

        <!-- Libur Massal Info -->
        <?php if (!empty($libur_massal)): ?>
        <div class="alert alert-info alert-dismissible fade show">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            <h5><i class="fas fa-calendar-times mr-2"></i>Libur Massal Bulan Ini:</h5>
            <ul class="mb-0"><?php foreach ($libur_massal as $lm): ?><li><strong><?= date('d/m/Y', strtotime($lm->tanggal)) ?></strong> - <?= htmlspecialchars($lm->nama_libur ?? 'Libur') ?></li><?php endforeach; ?></ul>
        </div>
        <?php endif; ?>

        <!-- Period Info -->
        <div class="callout callout-info mb-4">
            <div class="d-flex justify-content-between align-items-center flex-wrap">
                <div>
                    <h5 class="mb-1"><i class="fas fa-calendar-alt mr-2"></i>Data Omset: <?= $nama_bulan[(int)$filter['bulan']] ?? $filter['bulan'] ?> <?= $filter['tahun'] ?></h5>
                    <p class="mb-0 text-muted">
                        <?php if (!empty($filter['lapak_id']) && !empty($selected_lapak_nama)): ?><span class="badge badge-info"><i class="fas fa-store mr-1"></i><?= htmlspecialchars($selected_lapak_nama) ?></span><?php else: ?>Menampilkan data omset semua lapak<?php endif; ?>
                        <?php if (!empty($libur_massal)): ?><span class="badge badge-warning ml-2"><i class="fas fa-calendar-times mr-1"></i><?= count($libur_massal) ?> hari libur</span><?php endif; ?>
                    </p>
                </div>
                <div class="mt-2 mt-md-0">
                    <a href="<?= base_url('lapak/omset_input') ?>" class="btn btn-primary"><i class="fas fa-plus mr-1"></i>Input Omset</a>
                    <a href="<?= base_url('lapak/laporan?bulan=' . $filter['bulan'] . '&tahun=' . $filter['tahun']) ?>" class="btn btn-success ml-1"><i class="fas fa-file-alt mr-1"></i>Laporan</a>
                </div>
            </div>
        </div>

        <!-- Statistics Cards -->
        <div class="row">
            <div class="col-lg-3 col-6">
                <div class="small-box bg-success">
                    <div class="inner"><h3><?= number_format($total_omset, 0, ',', '.') ?></h3><p>Total Omset</p></div>
                    <div class="icon"><i class="fas fa-money-bill-wave"></i></div>
                    <span class="small-box-footer"><i class="fas fa-chart-line mr-1"></i>Rata-rata: Rp <?= number_format($rata_omset, 0, ',', '.') ?>/hari</span>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="small-box bg-info">
                    <div class="inner"><h3><?= number_format($total_porsi, 0, ',', '.') ?></h3><p>Total Porsi Terjual</p></div>
                    <div class="icon"><i class="fas fa-utensils"></i></div>
                    <span class="small-box-footer"><i class="fas fa-chart-pie mr-1"></i>Rata-rata: <?= number_format($rata_porsi, 0, ',', '.') ?> porsi/hari</span>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="small-box bg-warning">
                    <div class="inner"><h3><?= number_format($total_modal, 0, ',', '.') ?></h3><p>Total Modal</p></div>
                    <div class="icon"><i class="fas fa-coins"></i></div>
                    <span class="small-box-footer"><i class="fas fa-percentage mr-1"></i><?= $total_omset > 0 ? number_format(($total_modal / $total_omset) * 100, 1) : 0 ?>% dari omset</span>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="small-box bg-primary">
                    <div class="inner"><h3><?= number_format($total_laba, 0, ',', '.') ?></h3><p>Total Laba Kotor</p></div>
                    <div class="icon"><i class="fas fa-hand-holding-usd"></i></div>
                    <span class="small-box-footer"><i class="fas fa-percentage mr-1"></i>Margin: <?= $total_omset > 0 ? number_format(($total_laba / $total_omset) * 100, 1) : 0 ?>%</span>
                </div>
            </div>
        </div>

        <!-- Filter Card -->
        <div class="row">
            <div class="col-12">
                <div class="card card-outline card-primary">
                    <div class="card-header"><h3 class="card-title"><i class="fas fa-filter mr-2"></i>Filter Data Omset</h3><div class="card-tools"><button type="button" class="btn btn-tool" data-card-widget="collapse"><i class="fas fa-minus"></i></button></div></div>
                    <div class="card-body">
                        <form method="get" action="<?= base_url('lapak/omset') ?>" id="filterForm">
                            <div class="row">
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label><i class="fas fa-store mr-1"></i>Lapak:</label>
                                        <select name="lapak_id" class="form-control select2" style="width: 100%;">
                                            <option value="">-- Semua Lapak --</option>
                                            <?php foreach ($lapak_list as $l): ?><option value="<?= $l->id ?>" <?= ($filter['lapak_id'] == $l->id) ? 'selected' : '' ?>><?= $l->kode_lapak ?? '' ?> - <?= htmlspecialchars($l->nama_lapak ?? '') ?></option><?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label><i class="fas fa-calendar mr-1"></i>Bulan:</label>
                                        <select name="bulan" class="form-control"><?php for ($i = 1; $i <= 12; $i++): ?><option value="<?= $i ?>" <?= ($filter['bulan'] == $i) ? 'selected' : '' ?>><?= $nama_bulan[$i] ?></option><?php endfor; ?></select>
                                    </div>
                                </div>
                                <div class="col-md-2">
                                    <div class="form-group">
                                        <label><i class="fas fa-calendar-alt mr-1"></i>Tahun:</label>
                                        <select name="tahun" class="form-control"><?php for ($y = date('Y'); $y >= date('Y') - 3; $y--): ?><option value="<?= $y ?>" <?= ($filter['tahun'] == $y) ? 'selected' : '' ?>><?= $y ?></option><?php endfor; ?></select>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group"><label>&nbsp;</label><div class="d-flex"><button type="submit" class="btn btn-primary flex-fill"><i class="fas fa-search mr-1"></i>Filter</button><a href="<?= base_url('lapak/omset') ?>" class="btn btn-secondary ml-2" data-toggle="tooltip" title="Reset Filter"><i class="fas fa-redo"></i></a></div></div>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Main Data Table -->
            <div class="col-lg-8">
                <div class="card card-outline card-success">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-receipt mr-2"></i>Data Omset Harian<span class="badge badge-success ml-2"><?= count($omset) ?> data</span></h3>
                        <div class="card-tools">
                            <?php if ($this->session->userdata('role') == 'super_admin' || $this->session->userdata('role') == 'admin'): ?>
                            <a href="<?= base_url('lapak/omset_input') ?>" class="btn btn-primary btn-sm"><i class="fas fa-plus mr-1"></i>Input</a>
                            <a href="<?= base_url('lapak/omset_sync?tanggal=' . date('Y-m-d')) ?>" class="btn btn-info btn-sm ml-1" onclick="return confirm('Sinkronkan data omset dari kehadiran hari ini?')" data-toggle="tooltip" title="Sync dari Kehadiran"><i class="fas fa-sync"></i></a>
                            <?php endif; ?>
                            <button type="button" class="btn btn-tool" data-card-widget="collapse"><i class="fas fa-minus"></i></button>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table id="omsetTable" class="table table-bordered table-striped table-hover table-sm">
                                <thead class="bg-success text-white">
                                    <tr><th width="5%">No</th><th width="12%">Tanggal</th><th width="18%">Lapak</th><th width="18%">Karyawan</th><th width="13%" class="text-right">Omset</th><th width="8%" class="text-center">Porsi</th><th width="13%" class="text-right">Laba</th><th width="8%">Cuaca</th><th width="5%">Aksi</th></tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($omset) && count($omset) > 0): ?>
                                    <?php $no = 1; foreach ($omset as $o): ?>
                                    <?php $laba_kotor = isset($o->laba_kotor) ? $o->laba_kotor : (($o->omset_harian ?? 0) - ($o->modal_harian ?? 0)); ?>
                                    <tr>
                                        <td class="text-center"><?= $no++ ?></td>
                                        <td><?= !empty($o->tanggal) ? date('d/m/Y', strtotime($o->tanggal)) : '-' ?><br><small class="text-muted"><?php if (!empty($o->tanggal)) { $hari = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu']; echo $hari[date('w', strtotime($o->tanggal))]; } ?></small></td>
                                        <td><strong><?= htmlspecialchars($o->nama_lapak ?? '-') ?></strong><br><small class="badge badge-light"><?= $o->kode_lapak ?? '-' ?></small></td>
                                        <td><?= htmlspecialchars($o->nama_lengkap ?? '-') ?><?php if (!empty($o->nik)): ?><br><small class="text-muted"><?= $o->nik ?></small><?php endif; ?></td>
                                        <td class="text-right"><strong class="text-success"><?= number_format($o->omset_harian ?? 0, 0, ',', '.') ?></strong></td>
                                        <td class="text-center"><span class="badge badge-info"><?= number_format($o->jumlah_porsi ?? 0) ?></span></td>
                                        <td class="text-right"><strong class="<?= $laba_kotor >= 0 ? 'text-primary' : 'text-danger' ?>"><?= number_format($laba_kotor, 0, ',', '.') ?></strong></td>
                                        <td class="text-center"><?php if (!empty($o->cuaca)): $cfg = $cuaca_config[$o->cuaca] ?? ['question', 'muted', ucfirst($o->cuaca)]; ?><i class="fas fa-<?= $cfg[0] ?> text-<?= $cfg[1] ?>" data-toggle="tooltip" title="<?= $cfg[2] ?>"></i><?php else: ?><span class="text-muted">-</span><?php endif; ?></td>
                                        <td class="text-center">
                                            <div class="btn-group btn-group-sm">
                                                <?php if ($this->session->userdata('role') == 'super_admin' || $this->session->userdata('role') == 'admin'): ?>
                                                <a href="<?= base_url('lapak/omset_edit/' . $o->id) ?>" class="btn btn-warning btn-xs" data-toggle="tooltip" title="Edit"><i class="fas fa-edit"></i></a>
                                                <?php if ($this->session->userdata('role') == 'super_admin'): ?>
                                                <button type="button" class="btn btn-danger btn-xs" onclick="hapusOmset(<?= $o->id ?>, '<?= !empty($o->tanggal) ? date('d/m/Y', strtotime($o->tanggal)) : '-' ?>', '<?= htmlspecialchars($o->nama_lapak ?? '', ENT_QUOTES) ?>')" data-toggle="tooltip" title="Hapus"><i class="fas fa-trash"></i></button>
                                                <?php endif; ?>
                                                <?php else: ?><span class="text-muted">-</span><?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                    <?php else: ?>
                                    <tr><td colspan="9" class="text-center py-4"><div class="text-muted"><i class="fas fa-receipt fa-3x mb-3"></i><p class="mb-0">Tidak ada data omset untuk periode ini</p><?php if ($this->session->userdata('role') == 'super_admin' || $this->session->userdata('role') == 'admin'): ?><a href="<?= base_url('lapak/omset_input') ?>" class="btn btn-primary btn-sm mt-2"><i class="fas fa-plus mr-1"></i>Input Omset Baru</a><?php endif; ?></div></td></tr>
                                    <?php endif; ?>
                                </tbody>
                                <?php if (!empty($omset) && count($omset) > 0): ?>
                                <tfoot class="bg-light font-weight-bold"><tr><th colspan="4" class="text-right">TOTAL:</th><th class="text-right text-success"><?= number_format($total_omset, 0, ',', '.') ?></th><th class="text-center"><?= number_format($total_porsi) ?></th><th class="text-right text-primary"><?= number_format($total_laba, 0, ',', '.') ?></th><th colspan="2"></th></tr></tfoot>
                                <?php endif; ?>
                            </table>
                        </div>
                    </div>
                    <div class="card-footer bg-light">
                        <div class="d-flex justify-content-between align-items-center flex-wrap">
                            <small class="text-muted"><i class="fas fa-info-circle mr-1"></i>Laba Kotor = Omset - Modal</small>
                            <div class="mt-2 mt-md-0">
                                <a href="<?= base_url('lapak/export_excel?bulan=' . $filter['bulan'] . '&tahun=' . $filter['tahun'] . '&jenis_laporan=bulanan') ?>" class="btn btn-success btn-sm"><i class="fas fa-file-excel mr-1"></i>Export Excel</a>
                                <a href="<?= base_url('lapak/print_laporan?bulan=' . $filter['bulan'] . '&tahun=' . $filter['tahun'] . '&jenis_laporan=bulanan') ?>" class="btn btn-secondary btn-sm ml-1" target="_blank"><i class="fas fa-print mr-1"></i>Print</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Sidebar -->
            <div class="col-lg-4">
                
                <!-- Rekap Bulanan per Lapak -->
                <div class="card card-outline card-info">
                    <div class="card-header"><h3 class="card-title"><i class="fas fa-chart-bar mr-2"></i>Rekap per Lapak</h3><div class="card-tools"><button type="button" class="btn btn-tool" data-card-widget="collapse"><i class="fas fa-minus"></i></button></div></div>
                    <div class="card-body p-0" style="max-height: 400px; overflow-y: auto;">
                        <?php if (!empty($rekap_bulanan) && count($rekap_bulanan) > 0): ?>
                        <ul class="list-group list-group-flush">
                            <?php $rank = 1; $max_omset_rekap = $rekap_bulanan[0]->total_omset ?? 1; foreach ($rekap_bulanan as $r): ?>
                            <li class="list-group-item">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <?php if ($rank <= 3): ?><span class="badge badge-<?= $rank == 1 ? 'warning' : ($rank == 2 ? 'secondary' : 'danger') ?> mr-1"><?php if ($rank == 1): ?><i class="fas fa-trophy"></i><?php elseif ($rank == 2): ?><i class="fas fa-medal"></i><?php else: ?><i class="fas fa-award"></i><?php endif; ?></span><?php else: ?><span class="badge badge-light mr-1">#<?= $rank ?></span><?php endif; ?>
                                        <strong><?= htmlspecialchars($r->nama_lapak ?? '-') ?></strong><br>
                                        <small class="text-muted ml-4"><i class="fas fa-calendar mr-1"></i><?= $r->total_hari ?? 0 ?> hari<i class="fas fa-utensils ml-2 mr-1"></i><?= number_format($r->total_porsi ?? 0) ?> porsi</small>
                                    </div>
                                    <div class="text-right"><span class="text-success font-weight-bold"><?= number_format($r->total_omset ?? 0, 0, ',', '.') ?></span><br><small class="text-muted">avg: <?= number_format($r->rata_omset ?? 0, 0, ',', '.') ?></small></div>
                                </div>
                                <?php $persen = $max_omset_rekap > 0 ? (($r->total_omset ?? 0) / $max_omset_rekap) * 100 : 0; ?>
                                <div class="progress mt-2" style="height: 4px;"><div class="progress-bar bg-<?= $rank <= 3 ? 'success' : 'info' ?>" style="width: <?= $persen ?>%"></div></div>
                            </li>
                            <?php $rank++; endforeach; ?>
                        </ul>
                        <?php else: ?>
                        <div class="p-3 text-center text-muted"><i class="fas fa-chart-bar fa-2x mb-2"></i><p class="mb-0">Belum ada data rekap</p></div>
                        <?php endif; ?>
                    </div>
                    <?php if (!empty($rekap_bulanan)): ?>
                    <div class="card-footer"><a href="<?= base_url('lapak/ranking?bulan=' . $filter['bulan'] . '&tahun=' . $filter['tahun']) ?>" class="btn btn-outline-info btn-sm btn-block"><i class="fas fa-trophy mr-1"></i>Lihat Ranking Lengkap</a></div>
                    <?php endif; ?>
                </div>

                <!-- Quick Stats -->
                <div class="card card-outline card-warning">
                    <div class="card-header"><h3 class="card-title"><i class="fas fa-chart-pie mr-2"></i>Statistik Cepat</h3></div>
                    <div class="card-body">
                        <?php
                        $max_omset = 0; $min_omset = PHP_INT_MAX; $max_date = ''; $min_date = ''; $max_lapak = ''; $min_lapak = '';
                        foreach ($omset as $o) {
                            $omset_val = $o->omset_harian ?? 0;
                            if ($omset_val > $max_omset) { $max_omset = $omset_val; $max_date = $o->tanggal ?? ''; $max_lapak = $o->nama_lapak ?? ''; }
                            if ($omset_val < $min_omset && $omset_val > 0) { $min_omset = $omset_val; $min_date = $o->tanggal ?? ''; $min_lapak = $o->nama_lapak ?? ''; }
                        }
                        if ($min_omset == PHP_INT_MAX) $min_omset = 0;
                        ?>
                        <div class="row">
                            <div class="col-12">
                                <div class="info-box bg-gradient-success mb-3"><span class="info-box-icon"><i class="fas fa-arrow-up"></i></span><div class="info-box-content"><span class="info-box-text">Omset Tertinggi</span><span class="info-box-number">Rp <?= number_format($max_omset, 0, ',', '.') ?></span><span class="progress-description"><?= $max_date ? date('d/m', strtotime($max_date)) . ' - ' . htmlspecialchars($max_lapak) : '-' ?></span></div></div>
                                <div class="info-box bg-gradient-danger mb-3"><span class="info-box-icon"><i class="fas fa-arrow-down"></i></span><div class="info-box-content"><span class="info-box-text">Omset Terendah</span><span class="info-box-number">Rp <?= number_format($min_omset, 0, ',', '.') ?></span><span class="progress-description"><?= $min_date ? date('d/m', strtotime($min_date)) . ' - ' . htmlspecialchars($min_lapak) : '-' ?></span></div></div>
                                <div class="info-box bg-gradient-info mb-0"><span class="info-box-icon"><i class="fas fa-calendar-check"></i></span><div class="info-box-content"><span class="info-box-text">Total Data Omset</span><span class="info-box-number"><?= $total_hari ?> record</span><span class="progress-description"><?= $nama_bulan[(int)$filter['bulan']] ?? $filter['bulan'] ?> <?= $filter['tahun'] ?></span></div></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Quick Links -->
                <div class="card card-outline card-secondary">
                    <div class="card-header"><h3 class="card-title"><i class="fas fa-link mr-2"></i>Menu Terkait</h3></div>
                    <div class="card-body p-0">
                        <div class="list-group list-group-flush">
                            <a href="<?= base_url('lapak') ?>" class="list-group-item list-group-item-action"><i class="fas fa-store mr-2 text-primary"></i>Data Lapak</a>
                            <a href="<?= base_url('lapak/penugasan') ?>" class="list-group-item list-group-item-action"><i class="fas fa-user-tag mr-2 text-info"></i>Penugasan Karyawan</a>
                            <a href="<?= base_url('lapak/uang_bensin') ?>" class="list-group-item list-group-item-action"><i class="fas fa-gas-pump mr-2 text-success"></i>Uang Bensin</a>
                            <a href="<?= base_url('lapak/ranking') ?>" class="list-group-item list-group-item-action"><i class="fas fa-trophy mr-2 text-warning"></i>Ranking Lapak</a>
                            <a href="<?= base_url('lapak/laporan') ?>" class="list-group-item list-group-item-action"><i class="fas fa-file-alt mr-2 text-danger"></i>Laporan Omset</a>
                        </div>
                    </div>
                </div>

            </div>
        </div>

    </div>
</section>

<!-- External JavaScript -->
<script src="<?= base_url('assets/js/custom/lapak/omset.js') ?>"></script>

<!-- Configuration Script -->
<script>
if (typeof setOmsetConfig === 'function') {
    setOmsetConfig({
        baseUrl: <?= json_encode(base_url()) ?>,
        csrfName: <?= json_encode($this->security->get_csrf_token_name()) ?>,
        csrfHash: <?= json_encode($this->security->get_csrf_hash()) ?>
    });
}
</script>