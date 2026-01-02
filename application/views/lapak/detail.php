<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<!-- ============================================
     FILE: application/views/lapak/detail.php
     VERSION: 2.1 - External CSS & JS
     ============================================ -->

<!-- External CSS -->
<link rel="stylesheet" href="<?= base_url('assets/css/custom/lapak/detail.css') ?>">

<?php 
// Prepare variables with null checks
$is_active = isset($lapak->is_active) ? (int)$lapak->is_active : 0;
$koordinat_lat = $lapak->koordinat_lat ?? null;
$koordinat_lng = $lapak->koordinat_lng ?? null;
$jam_buka = $lapak->jam_buka ?? null;
$jam_tutup = $lapak->jam_tutup ?? null;
$catatan = $lapak->catatan ?? '';

// BBM Data from generated columns
$km_awal = (float)($lapak->km_awal ?? 0);
$km_akhir = (float)($lapak->km_akhir ?? 0);
$total_km = (float)($lapak->total_km ?? 0);
$km_per_liter = (float)($lapak->km_per_liter ?? 45);
$harga_bensin_per_liter = (float)($lapak->harga_bensin_per_liter ?? 10000);
$bbm_keluar_harian = (float)($lapak->bbm_keluar_harian ?? 0);
$bbm_harian = (float)($lapak->bbm_harian ?? 0);
$uang_bensin_bulanan = (float)($lapak->uang_bensin_bulanan ?? 0);
$jarak_dari_gudang_km = (float)($lapak->jarak_dari_gudang_km ?? 0);

// Ensure arrays have defaults
if (!isset($karyawan_lapak) || !is_array($karyawan_lapak)) $karyawan_lapak = [];
if (!isset($omset_harian) || !is_array($omset_harian)) $omset_harian = [];
if (!isset($performa_karyawan) || !is_array($performa_karyawan)) $performa_karyawan = [];
if (!isset($trend_omset) || !is_array($trend_omset)) $trend_omset = [];
if (!isset($statistik_bulan_ini)) $statistik_bulan_ini = new stdClass();

// Match database enum values
if (!isset($jenis_lokasi_list) || !is_array($jenis_lokasi_list)) {
    $jenis_lokasi_list = ['pasar' => 'Pasar', 'perumahan' => 'Perumahan', 'pinggir_jalan' => 'Pinggir Jalan', 'mall' => 'Mall', 'kampus' => 'Kampus', 'perkantoran' => 'Perkantoran', 'lainnya' => 'Lainnya'];
}
$status_kepemilikan_list = ['milik_sendiri' => 'Milik Sendiri', 'sewa' => 'Sewa', 'titipan' => 'Titipan'];
?>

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

        <!-- Action Buttons -->
        <div class="row mb-3">
            <div class="col-12">
                <a href="<?= base_url('lapak') ?>" class="btn btn-secondary"><i class="fas fa-arrow-left mr-1"></i>Kembali</a>
                <?php if ($this->session->userdata('role') == 'super_admin' || $this->session->userdata('role') == 'admin'): ?>
                <a href="<?= base_url('lapak/edit/' . $lapak->id) ?>" class="btn btn-warning"><i class="fas fa-edit mr-1"></i>Edit</a>
                <a href="<?= base_url('lapak/input_km/' . $lapak->id) ?>" class="btn btn-success"><i class="fas fa-gas-pump mr-1"></i>Input KM</a>
                <button type="button" class="btn btn-danger" onclick="confirmDelete(<?= $lapak->id ?>, '<?= htmlspecialchars($lapak->nama_lapak ?? '', ENT_QUOTES) ?>')"><i class="fas fa-power-off mr-1"></i>Nonaktifkan</button>
                <?php endif; ?>
                <a href="<?= base_url('lapak/omset?lapak_id=' . $lapak->id) ?>" class="btn btn-info"><i class="fas fa-chart-line mr-1"></i>Lihat Omset</a>
                <?php if (!empty($koordinat_lat) && !empty($koordinat_lng)): ?>
                <a href="https://maps.google.com/?q=<?= $koordinat_lat ?>,<?= $koordinat_lng ?>" class="btn btn-primary float-right" target="_blank"><i class="fas fa-map-marker-alt mr-1"></i>Buka di Maps</a>
                <?php endif; ?>
            </div>
        </div>

        <div class="row">
            <!-- Kolom Kiri: Info Lapak -->
            <div class="col-md-4">
                
                <!-- Card Profile Lapak -->
                <div class="card card-primary card-outline">
                    <div class="card-body box-profile">
                        <div class="text-center">
                            <?php 
                            $foto_lapak = $lapak->foto_lapak ?? '';
                            $foto_path = FCPATH . 'uploads/lapak/' . $foto_lapak;
                            $foto_url = (!empty($foto_lapak) && file_exists($foto_path)) ? base_url('uploads/lapak/' . $foto_lapak) : base_url('assets/img/default-avatar.svg');
                            ?>
                            <img class="profile-user-img img-fluid img-circle elevation-2" src="<?= $foto_url ?>" alt="Foto <?= htmlspecialchars($lapak->nama_lapak ?? '') ?>" style="width: 150px; height: 150px; object-fit: cover;" onerror="this.src='<?= base_url('assets/img/default-avatar.svg') ?>'">
                        </div>
                        <h3 class="profile-username text-center mt-3"><?= htmlspecialchars($lapak->nama_lapak ?? '-') ?></h3>
                        <p class="text-muted text-center"><span class="badge badge-secondary"><?= $lapak->kode_lapak ?? '-' ?></span></p>
                        <ul class="list-group list-group-unbordered mb-3">
                            <li class="list-group-item"><b><i class="fas fa-toggle-on mr-2 text-muted"></i>Status</b><span class="float-right"><?php if ($is_active == 1): ?><span class="badge badge-success"><i class="fas fa-check-circle mr-1"></i>Aktif</span><?php else: ?><span class="badge badge-danger"><i class="fas fa-times-circle mr-1"></i>Non-Aktif</span><?php endif; ?></span></li>
                            <li class="list-group-item"><b><i class="fas fa-map-marker-alt mr-2 text-muted"></i>Jenis Lokasi</b><span class="float-right"><span class="badge badge-info"><?php $jenis_lokasi = $lapak->jenis_lokasi ?? ''; echo $jenis_lokasi_list[$jenis_lokasi] ?? ucfirst(str_replace('_', ' ', $jenis_lokasi)); ?></span></span></li>
                            <li class="list-group-item"><b><i class="fas fa-users mr-2 text-muted"></i>Karyawan Aktif</b><span class="float-right"><span class="badge badge-primary"><?= count($karyawan_lapak) ?> orang</span></span></li>
                        </ul>
                    </div>
                </div>

                <!-- Card BBM / Bensin -->
                <div class="card card-success">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-gas-pump mr-2"></i>Informasi BBM</h3>
                        <div class="card-tools">
                            <?php if ($this->session->userdata('role') == 'super_admin' || $this->session->userdata('role') == 'admin'): ?>
                            <a href="<?= base_url('lapak/input_km/' . $lapak->id) ?>" class="btn btn-tool" title="Update KM"><i class="fas fa-edit"></i></a>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="card-body">
                        <?php if ($uang_bensin_bulanan > 0): ?>
                        <div class="text-center mb-3">
                            <h2 class="text-success mb-0">Rp <?= number_format($uang_bensin_bulanan, 0, ',', '.') ?></h2>
                            <small class="text-muted">Uang Bensin per Bulan</small>
                        </div>
                        <div class="row text-center mb-3">
                            <div class="col-6"><div class="border-right"><h5 class="mb-0 text-info"><?= number_format($total_km, 1, ',', '.') ?></h5><small class="text-muted">Total KM</small></div></div>
                            <div class="col-6"><h5 class="mb-0 text-warning">Rp <?= number_format($bbm_harian, 0, ',', '.') ?></h5><small class="text-muted">BBM/Hari</small></div>
                        </div>
                        <hr>
                        <table class="table table-sm table-borderless mb-0">
                            <tr><td class="text-muted"><i class="fas fa-tachometer-alt mr-2"></i>KM Awal</td><td class="text-right"><?= number_format($km_awal, 1, ',', '.') ?> km</td></tr>
                            <tr><td class="text-muted"><i class="fas fa-tachometer-alt mr-2"></i>KM Akhir</td><td class="text-right"><?= number_format($km_akhir, 1, ',', '.') ?> km</td></tr>
                            <tr class="border-top"><td class="text-muted"><i class="fas fa-road mr-2"></i>Total Jarak</td><td class="text-right"><strong><?= number_format($total_km, 1, ',', '.') ?> km</strong></td></tr>
                            <tr><td class="text-muted"><i class="fas fa-cog mr-2"></i>Efisiensi</td><td class="text-right"><?= number_format($km_per_liter, 0, ',', '.') ?> km/liter</td></tr>
                            <tr><td class="text-muted"><i class="fas fa-dollar-sign mr-2"></i>Harga Bensin</td><td class="text-right">Rp <?= number_format($harga_bensin_per_liter, 0, ',', '.') ?>/L</td></tr>
                            <tr class="border-top"><td class="text-muted"><i class="fas fa-fill-drip mr-2"></i>BBM Keluar/Hari</td><td class="text-right"><?= number_format($bbm_keluar_harian, 3, ',', '.') ?> liter</td></tr>
                        </table>
                        <div class="alert alert-light mt-3 mb-0 py-2"><small class="text-muted"><i class="fas fa-calculator mr-1"></i><strong>Rumus:</strong> <?= number_format($total_km, 1) ?> km ÷ <?= $km_per_liter ?> km/L × Rp <?= number_format($harga_bensin_per_liter, 0) ?> × 30 hari</small></div>
                        <?php else: ?>
                        <div class="text-center py-4">
                            <i class="fas fa-gas-pump fa-3x text-muted mb-3"></i>
                            <p class="text-muted mb-2">Belum ada data BBM</p>
                            <?php if ($this->session->userdata('role') == 'super_admin' || $this->session->userdata('role') == 'admin'): ?>
                            <a href="<?= base_url('lapak/input_km/' . $lapak->id) ?>" class="btn btn-success btn-sm"><i class="fas fa-plus mr-1"></i>Input Data KM</a>
                            <?php endif; ?>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Card Detail Info -->
                <div class="card card-secondary">
                    <div class="card-header"><h3 class="card-title"><i class="fas fa-info-circle mr-2"></i>Informasi Detail</h3></div>
                    <div class="card-body">
                        <strong><i class="fas fa-home mr-2 text-primary"></i>Alamat</strong>
                        <p class="text-muted"><?= htmlspecialchars($lapak->alamat ?? '-') ?></p>
                        <?php if (!empty($lapak->kelurahan) || !empty($lapak->kecamatan) || !empty($lapak->kota)): ?>
                        <p class="text-muted mb-0"><small><?= htmlspecialchars($lapak->kelurahan ?? '') ?><?= !empty($lapak->kecamatan) ? ', ' . htmlspecialchars($lapak->kecamatan) : '' ?><?= !empty($lapak->kota) ? ', ' . htmlspecialchars($lapak->kota) : '' ?></small></p>
                        <?php endif; ?>
                        <hr>
                        <strong><i class="fas fa-file-contract mr-2 text-primary"></i>Status Kepemilikan</strong>
                        <p class="text-muted"><?php $status_kepemilikan = $lapak->status_kepemilikan ?? ''; echo $status_kepemilikan_list[$status_kepemilikan] ?? ucfirst(str_replace('_', ' ', $status_kepemilikan)); ?></p>
                        <hr>
                        <?php $biaya_sewa = $lapak->biaya_sewa_bulanan ?? 0; if ($biaya_sewa > 0): ?>
                        <strong><i class="fas fa-money-bill mr-2 text-primary"></i>Biaya Sewa</strong>
                        <p class="text-muted">Rp <?= number_format($biaya_sewa, 0, ',', '.') ?> / bulan</p>
                        <hr>
                        <?php endif; ?>
                        <?php if ($jarak_dari_gudang_km > 0): ?>
                        <strong><i class="fas fa-route mr-2 text-primary"></i>Jarak dari Gudang</strong>
                        <p class="text-muted"><?= number_format($jarak_dari_gudang_km, 2, ',', '.') ?> km</p>
                        <hr>
                        <?php endif; ?>
                        <strong><i class="fas fa-clock mr-2 text-primary"></i>Jam Operasional</strong>
                        <p class="text-muted"><?php if (!empty($jam_buka) && !empty($jam_tutup)): ?><i class="fas fa-door-open text-success mr-1"></i><?= substr($jam_buka, 0, 5) ?> - <?= substr($jam_tutup, 0, 5) ?><i class="fas fa-door-closed text-danger ml-1"></i><?php else: ?><span class="text-muted">-</span><?php endif; ?></p>
                        <?php if (!empty($lapak->hari_operasional)): ?>
                        <hr>
                        <strong><i class="fas fa-calendar-alt mr-2 text-primary"></i>Hari Operasional</strong>
                        <p class="text-muted"><?= htmlspecialchars($lapak->hari_operasional) ?></p>
                        <?php endif; ?>
                        <hr>
                        <strong><i class="fas fa-box mr-2 text-primary"></i>Kapasitas Jualan</strong>
                        <p class="text-muted"><?php $kapasitas = $lapak->kapasitas_jualan ?? 0; echo $kapasitas > 0 ? number_format($kapasitas) . ' porsi/hari' : '-'; ?></p>
                        <hr>
                        <strong><i class="fas fa-map-marked-alt mr-2 text-primary"></i>Koordinat GPS</strong>
                        <p class="text-muted"><?php if (!empty($koordinat_lat) && !empty($koordinat_lng)): ?><small>Lat: <?= $koordinat_lat ?><br>Lng: <?= $koordinat_lng ?></small><br><a href="https://maps.google.com/?q=<?= $koordinat_lat ?>,<?= $koordinat_lng ?>" target="_blank" class="btn btn-sm btn-outline-info mt-1"><i class="fas fa-external-link-alt mr-1"></i>Buka Maps</a><?php else: ?><span class="text-muted">Belum diatur</span><?php endif; ?></p>
                        <?php if (!empty($catatan)): ?>
                        <hr>
                        <strong><i class="fas fa-sticky-note mr-2 text-primary"></i>Catatan</strong>
                        <p class="text-muted"><?= nl2br(htmlspecialchars($catatan)) ?></p>
                        <?php endif; ?>
                    </div>
                </div>

            </div>

            <!-- Kolom Kanan: Statistik & Data -->
            <div class="col-md-8">
                
                <!-- Statistik Bulan Ini -->
                <div class="card card-info">
                    <div class="card-header"><h3 class="card-title"><i class="fas fa-chart-bar mr-2"></i>Statistik Bulan Ini - <?= date('F Y') ?></h3></div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-3 col-sm-6 col-6">
                                <div class="info-box bg-success mb-3"><span class="info-box-icon"><i class="fas fa-money-bill-wave"></i></span><div class="info-box-content"><span class="info-box-text">Total Omset</span><span class="info-box-number"><?= number_format($statistik_bulan_ini->total_omset ?? 0, 0, ',', '.') ?></span></div></div>
                            </div>
                            <div class="col-md-3 col-sm-6 col-6">
                                <div class="info-box bg-info mb-3"><span class="info-box-icon"><i class="fas fa-utensils"></i></span><div class="info-box-content"><span class="info-box-text">Total Porsi</span><span class="info-box-number"><?= number_format($statistik_bulan_ini->total_porsi ?? 0, 0, ',', '.') ?></span></div></div>
                            </div>
                            <div class="col-md-3 col-sm-6 col-6">
                                <div class="info-box bg-warning mb-3"><span class="info-box-icon"><i class="fas fa-calendar-check"></i></span><div class="info-box-content"><span class="info-box-text">Hari Aktif</span><span class="info-box-number"><?= $statistik_bulan_ini->total_hari ?? 0 ?> hari</span></div></div>
                            </div>
                            <div class="col-md-3 col-sm-6 col-6">
                                <div class="info-box bg-primary mb-3"><span class="info-box-icon"><i class="fas fa-chart-line"></i></span><div class="info-box-content"><span class="info-box-text">Rata-rata/Hari</span><span class="info-box-number"><?= number_format($statistik_bulan_ini->rata_omset ?? 0, 0, ',', '.') ?></span></div></div>
                            </div>
                        </div>
                        <div class="row mt-2">
                            <div class="col-md-4">
                                <div class="card bg-light mb-0"><div class="card-body py-3"><div class="d-flex justify-content-between align-items-center"><div><small class="text-muted">Omset Tertinggi</small><h5 class="mb-0 text-success">Rp <?= number_format($statistik_bulan_ini->max_omset ?? 0, 0, ',', '.') ?></h5></div><i class="fas fa-arrow-up fa-2x text-success opacity-50"></i></div></div></div>
                            </div>
                            <div class="col-md-4">
                                <div class="card bg-light mb-0"><div class="card-body py-3"><div class="d-flex justify-content-between align-items-center"><div><small class="text-muted">Omset Terendah</small><h5 class="mb-0 text-danger">Rp <?= number_format($statistik_bulan_ini->min_omset ?? 0, 0, ',', '.') ?></h5></div><i class="fas fa-arrow-down fa-2x text-danger opacity-50"></i></div></div></div>
                            </div>
                            <div class="col-md-4">
                                <div class="card bg-gradient-olive mb-0"><div class="card-body py-3"><div class="d-flex justify-content-between align-items-center"><div><small class="text-white-50">BBM Bulan Ini</small><h5 class="mb-0 text-white">Rp <?= number_format($uang_bensin_bulanan, 0, ',', '.') ?></h5></div><i class="fas fa-gas-pump fa-2x text-white opacity-50"></i></div></div></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Chart Trend Omset -->
                <div class="card card-primary">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-chart-area mr-2"></i>Trend Omset 12 Bulan Terakhir</h3>
                        <div class="card-tools"><button type="button" class="btn btn-tool" data-card-widget="collapse"><i class="fas fa-minus"></i></button></div>
                    </div>
                    <div class="card-body"><canvas id="trendOmsetChart" style="min-height: 250px; height: 250px;"></canvas></div>
                </div>

                <!-- Tabs: Karyawan, Riwayat Omset, Performa, BBM Detail -->
                <div class="card card-primary card-outline card-outline-tabs">
                    <div class="card-header p-0 border-bottom-0">
                        <ul class="nav nav-tabs" id="detailTabs" role="tablist">
                            <li class="nav-item"><a class="nav-link active" id="karyawan-tab" data-toggle="pill" href="#karyawan" role="tab"><i class="fas fa-users mr-1"></i>Karyawan<span class="badge badge-primary ml-1"><?= count($karyawan_lapak) ?></span></a></li>
                            <li class="nav-item"><a class="nav-link" id="omset-tab" data-toggle="pill" href="#omset" role="tab"><i class="fas fa-receipt mr-1"></i>Riwayat Omset</a></li>
                            <li class="nav-item"><a class="nav-link" id="performa-tab" data-toggle="pill" href="#performa" role="tab"><i class="fas fa-trophy mr-1"></i>Performa</a></li>
                            <li class="nav-item"><a class="nav-link" id="bbm-tab" data-toggle="pill" href="#bbm_detail" role="tab"><i class="fas fa-gas-pump mr-1"></i>Detail BBM</a></li>
                        </ul>
                    </div>
                    <div class="card-body">
                        <div class="tab-content" id="detailTabsContent">
                            
                            <!-- Tab Karyawan -->
                            <div class="tab-pane fade show active" id="karyawan" role="tabpanel">
                                <?php if (!empty($karyawan_lapak)): ?>
                                <div class="row">
                                    <?php foreach ($karyawan_lapak as $k): 
                                        $foto_k = $k->foto ?? '';
                                        $foto_karyawan = FCPATH . 'uploads/karyawan/' . $foto_k;
                                        $foto_karyawan_url = (!empty($foto_k) && file_exists($foto_karyawan)) ? base_url('uploads/karyawan/' . $foto_k) : base_url('assets/img/default-avatar.svg');
                                        $jenis_penugasan = $k->jenis_penugasan ?? 'tetap';
                                        $jenis_badge = ['tetap' => 'success', 'rotasi' => 'info', 'backup' => 'warning'];
                                    ?>
                                    <div class="col-md-6 col-lg-4">
                                        <div class="card card-widget widget-user-2 shadow-sm">
                                            <div class="widget-user-header bg-light">
                                                <div class="widget-user-image"><img class="img-circle elevation-2" src="<?= $foto_karyawan_url ?>" alt="<?= htmlspecialchars($k->nama_lengkap ?? '') ?>" style="width: 50px; height: 50px; object-fit: cover;" onerror="this.src='<?= base_url('assets/img/default-avatar.svg') ?>'"></div>
                                                <h5 class="widget-user-username ml-5"><?= htmlspecialchars($k->nama_lengkap ?? '-') ?></h5>
                                                <p class="widget-user-desc ml-5"><span class="badge badge-secondary"><?= $k->nik ?? '-' ?></span><span class="badge badge-<?= $jenis_badge[$jenis_penugasan] ?? 'secondary' ?>"><?= ucfirst($jenis_penugasan) ?></span></p>
                                            </div>
                                            <div class="card-footer p-2">
                                                <div class="d-flex justify-content-between align-items-center">
                                                    <small class="text-muted"><i class="fas fa-calendar mr-1"></i>Sejak <?= !empty($k->tanggal_mulai) ? date('d/m/Y', strtotime($k->tanggal_mulai)) : '-' ?></small>
                                                    <?php if (!empty($k->no_hp)): ?><a href="https://wa.me/<?= preg_replace('/^0/', '62', $k->no_hp) ?>" target="_blank" class="btn btn-sm btn-success"><i class="fab fa-whatsapp"></i></a><?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                                <div class="mt-3"><a href="<?= base_url('lapak/penugasan?lapak_id=' . $lapak->id) ?>" class="btn btn-outline-primary"><i class="fas fa-user-plus mr-1"></i>Kelola Penugasan</a></div>
                                <?php else: ?>
                                <div class="alert alert-info mb-0"><i class="fas fa-info-circle mr-2"></i>Belum ada karyawan yang ditugaskan di lapak ini.<?php if ($this->session->userdata('role') == 'super_admin' || $this->session->userdata('role') == 'admin'): ?><a href="<?= base_url('lapak/penugasan_add?lapak_id=' . $lapak->id) ?>" class="alert-link ml-2">Tambah Penugasan <i class="fas fa-arrow-right ml-1"></i></a><?php endif; ?></div>
                                <?php endif; ?>
                            </div>

                            <!-- Tab Riwayat Omset -->
                            <div class="tab-pane fade" id="omset" role="tabpanel">
                                <?php if (!empty($omset_harian)): ?>
                                <div class="table-responsive">
                                    <table class="table table-bordered table-striped table-hover table-sm" id="tableOmset">
                                        <thead class="bg-primary text-white"><tr><th>Tanggal</th><th>Karyawan</th><th class="text-right">Omset</th><th class="text-right">Porsi</th><th>Cuaca</th><th>Keterangan</th></tr></thead>
                                        <tbody>
                                            <?php $hari = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu']; foreach ($omset_harian as $o): $cuaca_icon = ['cerah' => 'sun text-warning', 'berawan' => 'cloud text-secondary', 'hujan' => 'cloud-rain text-info', 'hujan_lebat' => 'cloud-showers-heavy text-primary']; $icon = $cuaca_icon[$o->cuaca ?? ''] ?? 'question text-muted'; ?>
                                            <tr>
                                                <td><?= !empty($o->tanggal) ? date('d/m/Y', strtotime($o->tanggal)) : '-' ?><br><small class="text-muted"><?= !empty($o->tanggal) ? $hari[date('w', strtotime($o->tanggal))] : '' ?></small></td>
                                                <td><?= htmlspecialchars($o->nama_lengkap ?? '-') ?></td>
                                                <td class="text-right"><strong class="text-success">Rp <?= number_format($o->omset_harian ?? 0, 0, ',', '.') ?></strong></td>
                                                <td class="text-right"><?= number_format($o->jumlah_porsi ?? 0) ?></td>
                                                <td><?php if (!empty($o->cuaca)): ?><i class="fas fa-<?= $icon ?>"></i><small><?= ucfirst(str_replace('_', ' ', $o->cuaca)) ?></small><?php else: ?><span class="text-muted">-</span><?php endif; ?></td>
                                                <td><small><?= htmlspecialchars($o->keterangan ?? '-') ?></small></td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                                <?php else: ?>
                                <div class="alert alert-info mb-0"><i class="fas fa-info-circle mr-2"></i>Belum ada data omset bulan ini.<a href="<?= base_url('lapak/omset_input?lapak_id=' . $lapak->id) ?>" class="alert-link ml-2">Input Omset <i class="fas fa-arrow-right ml-1"></i></a></div>
                                <?php endif; ?>
                            </div>

                            <!-- Tab Performa -->
                            <div class="tab-pane fade" id="performa" role="tabpanel">
                                <?php if (!empty($performa_karyawan)): ?>
                                <div class="table-responsive">
                                    <table class="table table-bordered table-hover">
                                        <thead class="bg-warning"><tr><th width="5%">#</th><th>Karyawan</th><th class="text-center">Hari Kerja</th><th class="text-right">Total Omset</th><th class="text-right">Total Porsi</th><th class="text-right">Rata-rata</th></tr></thead>
                                        <tbody>
                                            <?php $rank = 1; foreach ($performa_karyawan as $p): $foto_perf = $p->foto ?? ''; $foto_p = FCPATH . 'uploads/karyawan/' . $foto_perf; $foto_p_url = (!empty($foto_perf) && file_exists($foto_p)) ? base_url('uploads/karyawan/' . $foto_perf) : base_url('assets/img/default-avatar.svg'); ?>
                                            <tr>
                                                <td class="text-center"><?php if ($rank == 1): ?><span class="badge badge-warning"><i class="fas fa-trophy"></i></span><?php elseif ($rank == 2): ?><span class="badge badge-secondary"><i class="fas fa-medal"></i></span><?php elseif ($rank == 3): ?><span class="badge badge-danger"><i class="fas fa-award"></i></span><?php else: ?><?= $rank ?><?php endif; ?></td>
                                                <td><div class="d-flex align-items-center"><img src="<?= $foto_p_url ?>" class="img-circle mr-2" style="width: 35px; height: 35px; object-fit: cover;" onerror="this.src='<?= base_url('assets/img/default-avatar.svg') ?>'"><div><strong><?= htmlspecialchars($p->nama_lengkap ?? '-') ?></strong><br><small class="text-muted"><?= $p->nik ?? '-' ?></small></div></div></td>
                                                <td class="text-center"><span class="badge badge-info"><?= $p->total_hari ?? 0 ?> hari</span></td>
                                                <td class="text-right"><strong class="text-success">Rp <?= number_format($p->total_omset ?? 0, 0, ',', '.') ?></strong></td>
                                                <td class="text-right"><?= number_format($p->total_porsi ?? 0) ?></td>
                                                <td class="text-right">Rp <?= number_format($p->rata_omset ?? 0, 0, ',', '.') ?></td>
                                            </tr>
                                            <?php $rank++; endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                                <?php else: ?>
                                <div class="alert alert-info mb-0"><i class="fas fa-info-circle mr-2"></i>Belum ada data performa bulan ini.</div>
                                <?php endif; ?>
                            </div>

                            <!-- Tab Detail BBM -->
                            <div class="tab-pane fade" id="bbm_detail" role="tabpanel">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="card bg-light">
                                            <div class="card-header"><h6 class="mb-0"><i class="fas fa-calculator mr-2"></i>Perhitungan BBM</h6></div>
                                            <div class="card-body">
                                                <table class="table table-sm table-borderless mb-0">
                                                    <tr><td width="50%">KM Awal (Odometer)</td><td class="text-right"><strong><?= number_format($km_awal, 1, ',', '.') ?></strong> km</td></tr>
                                                    <tr><td>KM Akhir (Odometer)</td><td class="text-right"><strong><?= number_format($km_akhir, 1, ',', '.') ?></strong> km</td></tr>
                                                    <tr class="border-top"><td><strong>Total Jarak Tempuh</strong></td><td class="text-right text-primary"><strong><?= number_format($total_km, 1, ',', '.') ?></strong> km</td></tr>
                                                </table>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="card bg-light">
                                            <div class="card-header"><h6 class="mb-0"><i class="fas fa-cog mr-2"></i>Parameter</h6></div>
                                            <div class="card-body">
                                                <table class="table table-sm table-borderless mb-0">
                                                    <tr><td width="50%">Efisiensi Kendaraan</td><td class="text-right"><strong><?= number_format($km_per_liter, 0, ',', '.') ?></strong> km/liter</td></tr>
                                                    <tr><td>Harga Bensin per Liter</td><td class="text-right"><strong>Rp <?= number_format($harga_bensin_per_liter, 0, ',', '.') ?></strong></td></tr>
                                                    <tr><td>Jarak dari Gudang</td><td class="text-right"><strong><?= number_format($jarak_dari_gudang_km, 2, ',', '.') ?></strong> km</td></tr>
                                                </table>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="card bg-success mt-3">
                                    <div class="card-header"><h6 class="mb-0 text-white"><i class="fas fa-money-bill-wave mr-2"></i>Hasil Perhitungan</h6></div>
                                    <div class="card-body">
                                        <div class="row text-center text-white">
                                            <div class="col-md-4"><h4 class="mb-0"><?= number_format($bbm_keluar_harian, 3, ',', '.') ?></h4><small>Liter BBM/Hari</small><p class="mb-0 mt-2"><small class="bg-white text-success px-2 py-1 rounded"><?= number_format($total_km, 1) ?> ÷ <?= $km_per_liter ?> = <?= number_format($bbm_keluar_harian, 3) ?></small></p></div>
                                            <div class="col-md-4"><h4 class="mb-0">Rp <?= number_format($bbm_harian, 0, ',', '.') ?></h4><small>Uang BBM/Hari</small><p class="mb-0 mt-2"><small class="bg-white text-success px-2 py-1 rounded"><?= number_format($bbm_keluar_harian, 3) ?> × Rp <?= number_format($harga_bensin_per_liter, 0) ?></small></p></div>
                                            <div class="col-md-4"><h3 class="mb-0">Rp <?= number_format($uang_bensin_bulanan, 0, ',', '.') ?></h3><small>Uang BBM/Bulan</small><p class="mb-0 mt-2"><small class="bg-white text-success px-2 py-1 rounded">Rp <?= number_format($bbm_harian, 0) ?> × 30 hari</small></p></div>
                                        </div>
                                    </div>
                                </div>
                                <div class="alert alert-info mt-3 mb-0"><i class="fas fa-info-circle mr-2"></i><strong>Catatan:</strong> Perhitungan BBM dihitung otomatis oleh sistem berdasarkan data KM yang diinput.<?php if ($this->session->userdata('role') == 'super_admin' || $this->session->userdata('role') == 'admin'): ?><a href="<?= base_url('lapak/input_km/' . $lapak->id) ?>" class="btn btn-info btn-sm ml-2"><i class="fas fa-edit mr-1"></i>Update Data KM</a><?php endif; ?></div>
                            </div>

                        </div>
                    </div>
                </div>

            </div>
        </div>

        <!-- Info Timestamps -->
        <div class="row">
            <div class="col-12">
                <div class="card bg-light">
                    <div class="card-body py-2">
                        <div class="row">
                            <div class="col-md-6"><small class="text-muted"><i class="fas fa-plus-circle mr-1"></i>Dibuat: <?= isset($lapak->created_at) ? date('d M Y, H:i', strtotime($lapak->created_at)) : '-' ?></small></div>
                            <div class="col-md-6 text-md-right"><small class="text-muted"><i class="fas fa-edit mr-1"></i>Diupdate: <?= isset($lapak->updated_at) ? date('d M Y, H:i', strtotime($lapak->updated_at)) : '-' ?></small></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </div>
</section>

<!-- Chart.js Library -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<!-- External JavaScript -->
<script src="<?= base_url('assets/js/custom/lapak/detail.js') ?>"></script>

<!-- Configuration Script -->
<script>
if (typeof setLapakDetailConfig === 'function') {
    setLapakDetailConfig({
        baseUrl: <?= json_encode(base_url()) ?>,
        lapakId: <?= json_encode($lapak->id) ?>,
        lapakNama: <?= json_encode($lapak->nama_lapak ?? '') ?>,
        trendOmset: <?= json_encode($trend_omset) ?>
    });
}
</script>