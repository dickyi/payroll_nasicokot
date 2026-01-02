<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<!-- ============================================
     FILE: application/views/lapak/index.php
     VERSION: 2.1 - External CSS & JS
     ============================================ -->

<!-- External CSS -->
<link rel="stylesheet" href="<?= base_url('assets/css/custom/lapak/index.css') ?>">

<!-- Main content -->
<section class="content">
    <div class="container-fluid">

        <!-- Alert Messages -->
        <?php if ($this->session->flashdata('success')): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <button type="button" class="close" data-dismiss="alert">&times;</button>
                <i class="fas fa-check-circle mr-2"></i><?= $this->session->flashdata('success') ?>
            </div>
        <?php endif; ?>
        
        <?php if ($this->session->flashdata('error')): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <button type="button" class="close" data-dismiss="alert">&times;</button>
                <i class="fas fa-exclamation-circle mr-2"></i><?= $this->session->flashdata('error') ?>
            </div>
        <?php endif; ?>

        <!-- Statistics Cards Row 1 -->
        <div class="row">
            <div class="col-lg-3 col-6">
                <div class="small-box bg-info">
                    <div class="inner">
                        <h3><?= $stats->total ?? 0 ?></h3>
                        <p>Total Lapak</p>
                    </div>
                    <div class="icon"><i class="fas fa-store"></i></div>
                    <a href="<?= base_url('lapak') ?>" class="small-box-footer">Semua Lapak <i class="fas fa-arrow-circle-right"></i></a>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="small-box bg-success">
                    <div class="inner">
                        <h3><?= $stats->aktif ?? 0 ?></h3>
                        <p>Lapak Aktif</p>
                    </div>
                    <div class="icon"><i class="fas fa-check-circle"></i></div>
                    <a href="<?= base_url('lapak?status=1') ?>" class="small-box-footer">Lihat Detail <i class="fas fa-arrow-circle-right"></i></a>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="small-box bg-warning">
                    <div class="inner">
                        <h3><?= $stats->non_aktif ?? 0 ?></h3>
                        <p>Non-Aktif</p>
                    </div>
                    <div class="icon"><i class="fas fa-pause-circle"></i></div>
                    <a href="<?= base_url('lapak?status=0') ?>" class="small-box-footer">Lihat Detail <i class="fas fa-arrow-circle-right"></i></a>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="small-box bg-primary">
                    <div class="inner">
                        <h3><?= count($stats->per_jenis ?? []) ?></h3>
                        <p>Jenis Lokasi</p>
                    </div>
                    <div class="icon"><i class="fas fa-map-marker-alt"></i></div>
                    <a href="#jenisLokasiModal" data-toggle="modal" class="small-box-footer">Lihat Sebaran <i class="fas fa-arrow-circle-right"></i></a>
                </div>
            </div>
        </div>

        <!-- Statistics Cards Row 2 - BBM Info -->
        <?php if (isset($stats_bbm)): ?>
        <div class="row">
            <div class="col-lg-4 col-6">
                <div class="small-box bg-gradient-olive">
                    <div class="inner">
                        <h3><?= number_format($stats_bbm->total_km ?? 0, 1, ',', '.') ?> <small>km</small></h3>
                        <p>Total Jarak Tempuh</p>
                    </div>
                    <div class="icon"><i class="fas fa-road"></i></div>
                    <a href="<?= base_url('lapak/laporan_bensin') ?>" class="small-box-footer">Laporan BBM <i class="fas fa-arrow-circle-right"></i></a>
                </div>
            </div>
            <div class="col-lg-4 col-6">
                <div class="small-box bg-gradient-teal">
                    <div class="inner">
                        <h3>Rp <?= number_format($stats_bbm->total_bbm_harian ?? 0, 0, ',', '.') ?></h3>
                        <p>Total BBM/Hari</p>
                    </div>
                    <div class="icon"><i class="fas fa-gas-pump"></i></div>
                    <a href="<?= base_url('lapak/laporan_bensin') ?>" class="small-box-footer">Detail <i class="fas fa-arrow-circle-right"></i></a>
                </div>
            </div>
            <div class="col-lg-4 col-6">
                <div class="small-box bg-gradient-lime">
                    <div class="inner">
                        <h3>Rp <?= number_format($stats_bbm->total_bbm_bulanan ?? 0, 0, ',', '.') ?></h3>
                        <p>Total BBM/Bulan</p>
                    </div>
                    <div class="icon"><i class="fas fa-calculator"></i></div>
                    <a href="<?= base_url('lapak/laporan_bensin') ?>" class="small-box-footer">Rekap Bulanan <i class="fas fa-arrow-circle-right"></i></a>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Filter Card -->
        <div class="row">
            <div class="col-12">
                <div class="card card-outline card-primary collapsed-card">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-filter mr-2"></i>Filter Data Lapak</h3>
                        <div class="card-tools"><button type="button" class="btn btn-tool" data-card-widget="collapse"><i class="fas fa-plus"></i></button></div>
                    </div>
                    <div class="card-body">
                        <form method="get" action="<?= base_url('lapak') ?>" id="filterForm">
                            <div class="row">
                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label><i class="fas fa-toggle-on mr-1"></i>Status:</label>
                                        <select name="status" class="form-control">
                                            <option value="">-- Semua Status --</option>
                                            <option value="1" <?= (isset($filter['is_active']) && $filter['is_active'] == '1') ? 'selected' : '' ?>>Aktif</option>
                                            <option value="0" <?= (isset($filter['is_active']) && $filter['is_active'] == '0') ? 'selected' : '' ?>>Non-Aktif</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label><i class="fas fa-map-marker-alt mr-1"></i>Jenis Lokasi:</label>
                                        <select name="jenis_lokasi" class="form-control">
                                            <option value="">-- Semua Jenis --</option>
                                            <?php foreach ($jenis_lokasi_list as $key => $value): ?>
                                            <option value="<?= $key ?>" <?= (isset($filter['jenis_lokasi']) && $filter['jenis_lokasi'] == $key) ? 'selected' : '' ?>><?= $value ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label><i class="fas fa-search mr-1"></i>Pencarian:</label>
                                        <input type="text" name="search" class="form-control" placeholder="Cari kode, nama, atau alamat lapak..." value="<?= htmlspecialchars($filter['search'] ?? '') ?>">
                                    </div>
                                </div>
                                <div class="col-md-2">
                                    <div class="form-group">
                                        <label>&nbsp;</label>
                                        <div class="d-flex">
                                            <button type="submit" class="btn btn-primary"><i class="fas fa-search mr-1"></i>Filter</button>
                                            <a href="<?= base_url('lapak') ?>" class="btn btn-secondary ml-2"><i class="fas fa-redo mr-1"></i>Reset</a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main Data Table -->
        <div class="row">
            <div class="col-12">
                <div class="card card-outline card-primary">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-store mr-2"></i>Daftar Lapak Penjualan
                            <span class="badge badge-info ml-2"><?= count($lapak) ?> data</span>
                        </h3>
                        <div class="card-tools">
                            <?php if ($this->session->userdata('role') == 'super_admin' || $this->session->userdata('role') == 'admin'): ?>
                            <a href="<?= base_url('lapak/add') ?>" class="btn btn-primary btn-sm"><i class="fas fa-plus mr-1"></i>Tambah Lapak</a>
                            <?php endif; ?>
                            <a href="<?= base_url('lapak/penugasan') ?>" class="btn btn-info btn-sm ml-1"><i class="fas fa-users mr-1"></i>Penugasan</a>
                            <a href="<?= base_url('lapak/omset') ?>" class="btn btn-success btn-sm ml-1"><i class="fas fa-chart-line mr-1"></i>Omset</a>
                            <a href="<?= base_url('lapak/laporan_bensin') ?>" class="btn btn-warning btn-sm ml-1"><i class="fas fa-gas-pump mr-1"></i>BBM</a>
                            <button type="button" class="btn btn-tool" data-card-widget="collapse"><i class="fas fa-minus"></i></button>
                        </div>
                    </div>

                    <div class="card-body">
                        <div class="table-responsive">
                            <table id="lapakTable" class="table table-bordered table-striped table-hover">
                                <thead class="bg-primary text-white">
                                    <tr>
                                        <th width="4%">No</th>
                                        <th width="6%">Foto</th>
                                        <th width="8%">Kode</th>
                                        <th width="15%">Nama Lapak</th>
                                        <th width="10%">Jenis</th>
                                        <th width="15%">Alamat</th>
                                        <th width="12%">BBM/Bulan</th>
                                        <th width="6%">Karyawan</th>
                                        <th width="6%">Status</th>
                                        <th width="10%">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($lapak) && count($lapak) > 0): ?>
                                    <?php $no = 1; foreach ($lapak as $l): 
                                        $foto_file = $l->foto_lapak ?? '';
                                        $foto_path = FCPATH . 'uploads/lapak/' . $foto_file;
                                        $foto_url = (!empty($foto_file) && file_exists($foto_path)) ? base_url('uploads/lapak/' . $foto_file) : base_url('assets/img/default-avatar.svg');
                                        $jenis_badge = ['pasar' => 'warning', 'perumahan' => 'info', 'pinggir_jalan' => 'secondary', 'kampus' => 'primary', 'perkantoran' => 'success', 'mall' => 'danger', 'lainnya' => 'dark'];
                                        $badge_color = $jenis_badge[$l->jenis_lokasi] ?? 'secondary';
                                        $total_km = (float)($l->total_km ?? 0);
                                        $bbm_harian = (float)($l->bbm_harian ?? 0);
                                        $uang_bensin_bulanan = (float)($l->uang_bensin_bulanan ?? 0);
                                        $km_per_liter = (float)($l->km_per_liter ?? 45);
                                        $jml_karyawan = $l->jumlah_karyawan_aktif ?? 0;
                                        $is_active = isset($l->is_active) ? (int)$l->is_active : 0;
                                    ?>
                                    <tr>
                                        <td class="text-center"><?= $no++ ?></td>
                                        <td class="text-center">
                                            <img src="<?= $foto_url ?>" alt="<?= htmlspecialchars($l->nama_lapak) ?>" class="img-thumbnail" style="width: 45px; height: 45px; object-fit: cover;" onerror="this.src='<?= base_url('assets/img/default-avatar.svg') ?>'">
                                        </td>
                                        <td><span class="badge badge-secondary font-weight-normal"><?= htmlspecialchars($l->kode_lapak) ?></span></td>
                                        <td>
                                            <strong><?= htmlspecialchars($l->nama_lapak) ?></strong>
                                            <?php if (!empty($l->jam_buka) && !empty($l->jam_tutup)): ?>
                                            <br><small class="text-muted"><i class="fas fa-clock mr-1"></i><?= substr($l->jam_buka, 0, 5) ?> - <?= substr($l->jam_tutup, 0, 5) ?></small>
                                            <?php endif; ?>
                                            <?php if (!empty($l->hari_operasional)): ?>
                                            <br><small class="text-info"><i class="fas fa-calendar-alt mr-1"></i><?= htmlspecialchars($l->hari_operasional) ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="badge badge-<?= $badge_color ?>"><?= $jenis_lokasi_list[$l->jenis_lokasi] ?? ucfirst($l->jenis_lokasi) ?></span>
                                            <?php if (($l->biaya_sewa_bulanan ?? 0) > 0): ?>
                                            <br><small class="text-muted"><i class="fas fa-money-bill mr-1"></i>Rp <?= number_format($l->biaya_sewa_bulanan, 0, ',', '.') ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <small><i class="fas fa-map-marker-alt text-danger mr-1"></i><?= htmlspecialchars(substr($l->alamat ?? '-', 0, 40)) ?><?= strlen($l->alamat ?? '') > 40 ? '...' : '' ?></small>
                                            <?php if (!empty($l->koordinat_lat) && !empty($l->koordinat_lng)): ?>
                                            <a href="https://maps.google.com/?q=<?= $l->koordinat_lat ?>,<?= $l->koordinat_lng ?>" target="_blank" class="badge badge-light ml-1" title="Buka di Google Maps"><i class="fas fa-external-link-alt"></i></a>
                                            <?php endif; ?>
                                            <?php if (!empty($l->kecamatan)): ?>
                                            <br><small class="text-muted"><?= htmlspecialchars($l->kecamatan) ?><?= !empty($l->kota) ? ', ' . htmlspecialchars($l->kota) : '' ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-right">
                                            <?php if ($uang_bensin_bulanan > 0): ?>
                                            <strong class="text-success">Rp <?= number_format($uang_bensin_bulanan, 0, ',', '.') ?></strong>
                                            <br><small class="text-muted"><i class="fas fa-road mr-1"></i><?= number_format($total_km, 1, ',', '.') ?> km</small>
                                            <br><small class="text-info" title="Efisiensi: <?= $km_per_liter ?> km/L"><i class="fas fa-tachometer-alt mr-1"></i><?= $km_per_liter ?> km/L</small>
                                            <?php else: ?>
                                            <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-center">
                                            <span class="badge badge-<?= ($jml_karyawan > 0) ? 'success' : 'secondary' ?>" data-toggle="tooltip" title="Karyawan aktif di lapak ini"><i class="fas fa-users mr-1"></i><?= $jml_karyawan ?></span>
                                            <?php if (!empty($l->kapasitas_jualan)): ?>
                                            <br><small class="text-muted" title="Kapasitas jualan"><i class="fas fa-box mr-1"></i><?= $l->kapasitas_jualan ?> pcs</small>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-center">
                                            <?php if ($is_active == 1): ?>
                                            <span class="badge badge-success"><i class="fas fa-check-circle mr-1"></i>Aktif</span>
                                            <?php else: ?>
                                            <span class="badge badge-danger"><i class="fas fa-times-circle mr-1"></i>Non-Aktif</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-center">
                                            <div class="btn-group" role="group">
                                                <a href="<?= base_url('lapak/detail/' . $l->id) ?>" class="btn btn-info btn-sm" data-toggle="tooltip" title="Lihat Detail"><i class="fas fa-eye"></i></a>
                                                <?php if ($this->session->userdata('role') == 'super_admin' || $this->session->userdata('role') == 'admin'): ?>
                                                <a href="<?= base_url('lapak/edit/' . $l->id) ?>" class="btn btn-warning btn-sm" data-toggle="tooltip" title="Edit Data"><i class="fas fa-edit"></i></a>
                                                <a href="<?= base_url('lapak/input_km/' . $l->id) ?>" class="btn btn-success btn-sm" data-toggle="tooltip" title="Input KM Bensin"><i class="fas fa-gas-pump"></i></a>
                                                <button type="button" class="btn btn-danger btn-sm" onclick="hapusLapak(<?= $l->id ?>, '<?= htmlspecialchars($l->nama_lapak, ENT_QUOTES) ?>')" data-toggle="tooltip" title="Nonaktifkan"><i class="fas fa-trash"></i></button>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                    <?php else: ?>
                                    <tr>
                                        <td colspan="10" class="text-center py-4">
                                            <div class="text-muted">
                                                <i class="fas fa-store-slash fa-3x mb-3"></i>
                                                <p class="mb-0">Tidak ada data lapak</p>
                                                <?php if ($this->session->userdata('role') == 'super_admin' || $this->session->userdata('role') == 'admin'): ?>
                                                <a href="<?= base_url('lapak/add') ?>" class="btn btn-primary btn-sm mt-2"><i class="fas fa-plus mr-1"></i>Tambah Lapak Baru</a>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endif; ?>
                                </tbody>
                                <?php if (!empty($lapak) && count($lapak) > 0): 
                                    $grand_total_bbm = 0; $grand_total_km = 0;
                                    foreach ($lapak as $l) { $grand_total_bbm += (float)($l->uang_bensin_bulanan ?? 0); $grand_total_km += (float)($l->total_km ?? 0); }
                                ?>
                                <tfoot class="bg-light">
                                    <tr>
                                        <th colspan="6" class="text-right">Total BBM Semua Lapak:</th>
                                        <th class="text-right">
                                            <strong class="text-success">Rp <?= number_format($grand_total_bbm, 0, ',', '.') ?></strong>
                                            <br><small class="text-muted"><?= number_format($grand_total_km, 1, ',', '.') ?> km</small>
                                        </th>
                                        <th colspan="3"></th>
                                    </tr>
                                </tfoot>
                                <?php endif; ?>
                            </table>
                        </div>
                    </div>

                    <div class="card-footer bg-light">
                        <div class="row">
                            <div class="col-md-6"><small class="text-muted"><i class="fas fa-info-circle mr-1"></i>Klik <i class="fas fa-gas-pump text-success"></i> untuk input data KM bensin</small></div>
                            <div class="col-md-6 text-right"><small class="text-muted">Total: <strong><?= count($lapak) ?></strong> lapak | BBM/Bulan: <strong class="text-success">Rp <?= number_format($grand_total_bbm ?? 0, 0, ',', '.') ?></strong></small></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </div>
</section>

<!-- Modal Jenis Lokasi -->
<div class="modal fade" id="jenisLokasiModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title"><i class="fas fa-map-marker-alt mr-2"></i>Sebaran Lapak per Jenis Lokasi</h5>
                <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <?php if (!empty($stats->per_jenis)): ?>
                <div class="table-responsive">
                    <table class="table table-sm table-hover">
                        <thead><tr><th>Jenis Lokasi</th><th class="text-center">Jumlah</th><th>Persentase</th></tr></thead>
                        <tbody>
                            <?php foreach ($stats->per_jenis as $jenis): $persen = ($stats->aktif > 0) ? round(($jenis->jumlah / $stats->aktif) * 100) : 0; ?>
                            <tr>
                                <td><i class="fas fa-map-marker-alt mr-2 text-primary"></i><?= $jenis_lokasi_list[$jenis->jenis_lokasi] ?? ucfirst($jenis->jenis_lokasi) ?></td>
                                <td class="text-center"><span class="badge badge-info"><?= $jenis->jumlah ?></span></td>
                                <td><div class="progress" style="height: 20px;"><div class="progress-bar bg-primary" role="progressbar" style="width: <?= $persen ?>%"><?= $persen ?>%</div></div></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <div class="alert alert-info mb-0"><i class="fas fa-info-circle mr-2"></i>Belum ada data sebaran lokasi</div>
                <?php endif; ?>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-secondary" data-dismiss="modal"><i class="fas fa-times mr-1"></i>Tutup</button></div>
        </div>
    </div>
</div>

<!-- Modal Quick BBM Info -->
<div class="modal fade" id="bbmInfoModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title"><i class="fas fa-gas-pump mr-2"></i>Informasi BBM Lapak</h5>
                <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body" id="bbmInfoContent"><div class="text-center py-4"><i class="fas fa-spinner fa-spin fa-2x"></i><p class="mt-2">Memuat data...</p></div></div>
            <div class="modal-footer"><button type="button" class="btn btn-secondary" data-dismiss="modal"><i class="fas fa-times mr-1"></i>Tutup</button></div>
        </div>
    </div>
</div>

<!-- External JavaScript -->
<script src="<?= base_url('assets/js/custom/lapak/index.js') ?>"></script>

<!-- Configuration Script -->
<script>
if (typeof setLapakConfig === 'function') {
    setLapakConfig({
        baseUrl: <?= json_encode(base_url()) ?>,
        csrfName: <?= json_encode($this->security->get_csrf_token_name()) ?>,
        csrfHash: <?= json_encode($this->security->get_csrf_hash()) ?>
    });
}
</script>