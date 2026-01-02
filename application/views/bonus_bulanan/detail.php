<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<!-- ============================================
     FILE: application/views/bonus_bulanan/detail.php
     VERSION: 2.2 - External CSS & JS
     ============================================ -->

<!-- External CSS -->
<link rel="stylesheet" href="<?= base_url('assets/css/custom/bonus_bulanan/detail.css') ?>">

<!-- Content Header -->
<div class="content-header">
    <div class="container-fluid">
        <div class="row mb-2">
            <div class="col-sm-6">
                <h1 class="m-0"><i class="fas fa-gift text-success"></i> <?= $page_title ?></h1>
            </div>
            <div class="col-sm-6">
                <ol class="breadcrumb float-sm-right">
                    <li class="breadcrumb-item"><a href="<?= base_url('dashboard') ?>"><i class="fas fa-home"></i> Home</a></li>
                    <?php foreach ($breadcrumb as $bc): ?>
                    <li class="breadcrumb-item <?= ($bc == end($breadcrumb)) ? 'active' : '' ?>"><?= ($bc == 'Data Bonus') ? '<a href="' . base_url('bonus_bulanan') . '">' . $bc . '</a>' : $bc ?></li>
                    <?php endforeach; ?>
                </ol>
            </div>
        </div>
    </div>
</div>

<!-- Main content -->
<section class="content">
    <div class="container-fluid">
        
        <!-- Flash Messages -->
        <?php if ($this->session->flashdata('success')): ?><?= $this->session->flashdata('success') ?><?php endif; ?>
        <?php if ($this->session->flashdata('error')): ?><?= $this->session->flashdata('error') ?><?php endif; ?>
        
        <!-- Back Button & Actions -->
        <div class="mb-3 d-flex justify-content-between align-items-center flex-wrap">
            <div class="mb-2 mb-md-0">
                <a href="<?= base_url('bonus_bulanan?bulan=' . $bonus->bulan . '&tahun=' . $bonus->tahun) ?>" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Kembali ke Daftar Bonus</a>
                <a href="<?= base_url('bonus_bulanan/monitoring_detail/' . $bonus->karyawan_id . '?bulan=' . $bonus->bulan . '&tahun=' . $bonus->tahun) ?>" class="btn btn-info"><i class="fas fa-chart-line"></i> Lihat Monitoring Omset</a>
            </div>
            <?php if (isset($bonus->lapak_id) && $bonus->lapak_id): ?>
            <a href="<?= base_url('bonus_bulanan/detail_lapak/' . $bonus->lapak_id . '?bulan=' . $bonus->bulan . '&tahun=' . $bonus->tahun) ?>" class="btn btn-outline-primary"><i class="fas fa-store"></i> Lihat Detail Lapak</a>
            <?php endif; ?>
        </div>
        
        <?php
        $bulan_list = array(1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember');
        ?>
        
        <div class="row">
            <!-- Left Column - Info Karyawan & Bonus -->
            <div class="col-md-4">
                
                <!-- Card Profil Karyawan -->
                <div class="card card-success card-outline">
                    <div class="card-body box-profile">
                        <div class="text-center position-relative" style="display: inline-block; width: 100%;">
                            <img class="profile-user-img img-fluid img-circle" src="<?= base_url('uploads/karyawan/' . ($bonus->foto_karyawan ?: 'default.png')) ?>" alt="Foto Karyawan" style="width: 100px; height: 100px; object-fit: cover;">
                            <?php if (isset($bonus->is_primary) && $bonus->is_primary == 1): ?>
                            <span class="profile-status-indicator primary" title="Penanggung Jawab (PJ)"></span>
                            <?php elseif (isset($bonus->status_karyawan) && $bonus->status_karyawan == 'magang'): ?>
                            <span class="profile-status-indicator magang" title="Karyawan Magang"></span>
                            <?php elseif (isset($bonus->status_karyawan) && $bonus->status_karyawan == 'kontrak'): ?>
                            <span class="profile-status-indicator kontrak" title="Karyawan Kontrak"></span>
                            <?php endif; ?>
                        </div>
                        
                        <h3 class="profile-username text-center">
                            <?= htmlspecialchars($bonus->nama_karyawan) ?>
                            <?php if (isset($bonus->is_primary) && $bonus->is_primary == 1): ?>
                            <span class="primary-badge yes ml-1" title="Penanggung Jawab Lapak">PJ</span>
                            <?php endif; ?>
                        </h3>
                        
                        <p class="text-muted text-center mb-2">
                            <span class="badge badge-info"><?= $bonus->nik ?></span>
                            <span class="badge badge-secondary"><?= htmlspecialchars($bonus->nama_divisi) ?></span>
                            <?php if (isset($bonus->status_karyawan)): ?>
                            <span class="status-karyawan-badge <?= $bonus->status_karyawan ?>"><?= ucfirst($bonus->status_karyawan) ?></span>
                            <?php endif; ?>
                        </p>
                        
                        <?php if (isset($bonus->nama_lapak) && $bonus->nama_lapak): ?>
                        <div class="text-center mb-3">
                            <span class="badge badge-primary p-2"><i class="fas fa-store mr-1"></i><?= htmlspecialchars($bonus->nama_lapak) ?><?php if (isset($bonus->jenis_lokasi)): ?> <small>(<?= ucfirst(str_replace('_', ' ', $bonus->jenis_lokasi)) ?>)</small><?php endif; ?></span>
                            <?php if (isset($bonus->jenis_penugasan) && $bonus->jenis_penugasan): ?>
                            <br><span class="penugasan-badge <?= $bonus->jenis_penugasan ?> mt-1">Penugasan: <?= ucfirst($bonus->jenis_penugasan) ?></span>
                            <?php endif; ?>
                        </div>
                        <?php endif; ?>
                        
                        <ul class="list-group list-group-unbordered mb-3">
                            <li class="list-group-item"><b><i class="fas fa-envelope mr-2"></i>Email</b><a class="float-right"><?= $bonus->email ?: '-' ?></a></li>
                            <li class="list-group-item"><b><i class="fas fa-phone mr-2"></i>No. HP</b><a class="float-right"><?= $bonus->no_hp ?: '-' ?></a></li>
                            <li class="list-group-item"><b><i class="fas fa-calendar mr-2"></i>Tanggal Masuk</b><a class="float-right"><?= $bonus->tanggal_masuk ? date('d M Y', strtotime($bonus->tanggal_masuk)) : '-' ?></a></li>
                            <li class="list-group-item">
                                <b><i class="fas fa-user-check mr-2"></i>Status Aktif</b>
                                <a class="float-right">
                                    <?php $status_aktif = isset($bonus->status_karyawan_aktif) ? $bonus->status_karyawan_aktif : (isset($bonus->status) ? $bonus->status : 'aktif'); ?>
                                    <span class="badge badge-<?= ($status_aktif == 'aktif') ? 'success' : 'danger' ?>"><?= strtoupper($status_aktif) ?></span>
                                </a>
                            </li>
                            <li class="list-group-item"><b><i class="fas fa-user-tag mr-2"></i>Status Karyawan</b><a class="float-right"><span class="status-karyawan-badge <?= $bonus->status_karyawan ?? 'tetap' ?>"><?= ucfirst($bonus->status_karyawan ?? 'Tetap') ?></span></a></li>
                            <li class="list-group-item">
                                <b><i class="fas fa-star mr-2"></i>Penanggung Jawab</b>
                                <a class="float-right">
                                    <?php if (isset($bonus->is_primary) && $bonus->is_primary == 1): ?>
                                    <span class="badge badge-primary"><i class="fas fa-check"></i> Ya (PJ)</span>
                                    <?php else: ?>
                                    <span class="badge badge-secondary">Pendamping</span>
                                    <?php endif; ?>
                                </a>
                            </li>
                            <?php if (isset($bonus->nama_lapak) && $bonus->nama_lapak): ?>
                            <li class="list-group-item"><b><i class="fas fa-store mr-2"></i>Lapak</b><a class="float-right"><?= $bonus->kode_lapak ?> - <?= htmlspecialchars($bonus->nama_lapak) ?></a></li>
                            <?php if (isset($bonus->alamat_lapak) && $bonus->alamat_lapak): ?>
                            <li class="list-group-item"><b><i class="fas fa-map-marker-alt mr-2"></i>Lokasi Lapak</b><br><small class="text-muted"><?= htmlspecialchars($bonus->alamat_lapak) ?></small></li>
                            <?php endif; ?>
                            <?php endif; ?>
                        </ul>
                    </div>
                </div>
                
                <!-- Card Info Uang Bensin -->
                <?php if (isset($bonus->uang_bensin_bulanan) && $bonus->uang_bensin_bulanan > 0): ?>
                <div class="card">
                    <div class="card-header bg-warning"><h3 class="card-title text-dark"><i class="fas fa-gas-pump"></i> Info Uang Bensin</h3></div>
                    <div class="card-body">
                        <div class="text-center mb-3">
                            <h4 class="text-warning mb-1">Rp <?= number_format($bonus->uang_bensin_bulanan, 0, ',', '.') ?></h4>
                            <small class="text-muted">per bulan</small>
                        </div>
                        <table class="table table-sm table-borderless">
                            <tr>
                                <td><i class="fas fa-info-circle text-muted mr-2"></i>Sumber</td>
                                <td class="text-right">
                                    <?php if (isset($bonus->sumber_uang_bensin)): ?>
                                    <?php if ($bonus->sumber_uang_bensin == 'lapak'): ?><span class="badge badge-success">Dari Lapak</span>
                                    <?php elseif ($bonus->sumber_uang_bensin == 'karyawan'): ?><span class="badge badge-info">Perhitungan Karyawan</span>
                                    <?php else: ?><span class="badge badge-secondary">-</span><?php endif; ?>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php if (isset($bonus->sumber_uang_bensin) && $bonus->sumber_uang_bensin == 'lapak'): ?>
                            <tr><td><i class="fas fa-road text-muted mr-2"></i>Total KM Lapak</td><td class="text-right"><strong><?= number_format($bonus->lapak_total_km ?? 0, 1) ?> km</strong></td></tr>
                            <tr><td><i class="fas fa-tachometer-alt text-muted mr-2"></i>BBM Harian</td><td class="text-right"><strong><?= number_format($bonus->lapak_bbm_harian ?? 0, 2) ?> L</strong></td></tr>
                            <?php elseif (isset($bonus->jarak_tempuh_km) && $bonus->jarak_tempuh_km > 0): ?>
                            <tr><td><i class="fas fa-road text-muted mr-2"></i>Jarak Tempuh</td><td class="text-right"><strong><?= $bonus->jarak_tempuh_km ?> km</strong></td></tr>
                            <tr><td><i class="fas fa-money-bill text-muted mr-2"></i>Per KM</td><td class="text-right"><strong>Rp <?= number_format($bonus->uang_bensin_per_km ?? 0, 0, ',', '.') ?></strong></td></tr>
                            <?php endif; ?>
                        </table>
                    </div>
                </div>
                <?php endif; ?>
                
                <!-- Card Info Bonus -->
                <div class="card card-primary card-outline">
                    <div class="card-header"><h3 class="card-title"><i class="fas fa-gift"></i> Info Bonus</h3></div>
                    <div class="card-body">
                        <div class="text-center mb-4">
                            <h5 class="text-muted">Periode</h5>
                            <h3 class="text-primary"><?= $bulan_list[$bonus->bulan] ?> <?= $bonus->tahun ?></h3>
                        </div>
                        <div class="row">
                            <div class="col-6 text-center border-right">
                                <h5 class="text-muted mb-1">Total Omset</h5>
                                <h4 class="text-info">Rp <?= number_format($bonus->total_omset_bulanan, 0, ',', '.') ?></h4>
                            </div>
                            <div class="col-6 text-center">
                                <h5 class="text-muted mb-1">Total Bonus</h5>
                                <h4 class="text-success">Rp <?= number_format($bonus->bonus_amount, 0, ',', '.') ?></h4>
                            </div>
                        </div>
                        <hr>
                        <table class="table table-sm table-borderless">
                            <tr><td><i class="fas fa-calendar-check text-muted mr-2"></i>Hari Kerja</td><td class="text-right"><strong><?= $bonus->total_hari_kerja ?> hari</strong></td></tr>
                            <tr>
                                <td><i class="fas fa-bullseye text-muted mr-2"></i>Target</td>
                                <td class="text-right">
                                    <?php if ($bonus->target_tercapai): ?><span class="badge badge-success"><i class="fas fa-check"></i> <?= $bonus->nama_target ?: $bonus->target_nama ?: 'Tercapai' ?></span>
                                    <?php else: ?><span class="badge badge-danger"><i class="fas fa-times"></i> Tidak Tercapai</span><?php endif; ?>
                                </td>
                            </tr>
                            <tr><td><i class="fas fa-boxes text-muted mr-2"></i>Target Harian</td><td class="text-right"><strong><?= $bonus->target_harian_pcs ?: $bonus->target_harian_pcs_ref ?: 0 ?> pcs/hari</strong></td></tr>
                            <tr><td><i class="fas fa-chart-line text-muted mr-2"></i>Rata-rata Omset/Hari</td><td class="text-right"><strong>Rp <?= number_format($statistik_detail->rata_rata_omset_harian ?? 0, 0, ',', '.') ?></strong></td></tr>
                            <?php if (isset($bonus->nama_lapak) && $bonus->nama_lapak): ?>
                            <tr><td><i class="fas fa-store text-muted mr-2"></i>Lapak</td><td class="text-right"><span class="badge badge-info"><?= htmlspecialchars($bonus->nama_lapak) ?></span></td></tr>
                            <?php endif; ?>
                        </table>
                        
                        <?php if (isset($statistik_detail->proyeksi_akhir_bulan) && $statistik_detail->proyeksi_akhir_bulan > 0): ?>
                        <hr>
                        <div class="bg-light p-3 rounded">
                            <h6 class="text-muted mb-2"><i class="fas fa-chart-line mr-1"></i> Proyeksi Akhir Bulan</h6>
                            <div class="row">
                                <div class="col-6"><small class="text-muted">Proyeksi Omset</small><h5 class="mb-0 text-info">Rp <?= number_format($statistik_detail->proyeksi_akhir_bulan, 0, ',', '.') ?></h5></div>
                                <div class="col-6"><small class="text-muted">Sisa Hari</small><h5 class="mb-0"><?= isset($statistik_detail->sisa_hari) ? $statistik_detail->sisa_hari : '-' ?> hari</h5></div>
                            </div>
                        </div>
                        <?php endif; ?>
                        
                        <hr>
                        <div class="text-center">
                            <h5 class="text-muted mb-2">Status Pembayaran</h5>
                            <?php 
                            $status_class = array('pending' => 'warning', 'paid' => 'success', 'cancelled' => 'danger');
                            $status_icon = array('pending' => 'clock', 'paid' => 'check-circle', 'cancelled' => 'times-circle');
                            $status_text = array('pending' => 'PENDING', 'paid' => 'SUDAH DIBAYAR', 'cancelled' => 'DIBATALKAN');
                            ?>
                            <span class="badge badge-<?= $status_class[$bonus->status_pembayaran] ?> p-2" style="font-size: 1rem;"><i class="fas fa-<?= $status_icon[$bonus->status_pembayaran] ?>"></i> <?= $status_text[$bonus->status_pembayaran] ?></span>
                            <?php if ($bonus->tanggal_dibayar): ?><p class="mt-2 mb-0"><small class="text-muted">Dibayar tanggal: <?= date('d M Y', strtotime($bonus->tanggal_dibayar)) ?></small></p><?php endif; ?>
                            <?php if ($bonus->keterangan): ?><p class="mt-2 mb-0"><small class="text-muted">Keterangan: <?= htmlspecialchars($bonus->keterangan) ?></small></p><?php endif; ?>
                        </div>
                        
                        <?php if ($bonus->status_pembayaran == 'pending'): ?>
                        <hr>
                        <div class="text-center"><button type="button" class="btn btn-success btn-sm" data-toggle="modal" data-target="#modalUpdateStatus"><i class="fas fa-edit"></i> Update Status</button></div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Next Target Info -->
                <?php if (isset($next_target) && $next_target && !$bonus->target_tercapai): ?>
                <div class="card card-outline card-warning">
                    <div class="card-header"><h3 class="card-title"><i class="fas fa-arrow-up"></i> Target Selanjutnya</h3></div>
                    <div class="card-body">
                        <div class="text-center">
                            <h5 class="text-warning"><?= htmlspecialchars($next_target->nama_target) ?></h5>
                            <p class="mb-2"><small class="text-muted">Omset Minimum:</small><br><strong>Rp <?= number_format($next_target->omset_min, 0, ',', '.') ?></strong></p>
                            <p class="mb-2"><small class="text-muted">Bonus:</small><br><strong class="text-success">Rp <?= number_format($next_target->bonus, 0, ',', '.') ?></strong></p>
                            <hr>
                            <p class="mb-0"><small class="text-muted">Selisih dari target:</small><br><strong class="text-danger">Rp <?= number_format($next_target->selisih_omset, 0, ',', '.') ?></strong></p>
                            <?php if (isset($statistik_detail->sisa_hari) && $statistik_detail->sisa_hari > 0): $rata_rata_dibutuhkan = $next_target->selisih_omset / $statistik_detail->sisa_hari; ?>
                            <p class="mt-2 mb-0"><small class="text-muted">Rata-rata/hari dibutuhkan:</small><br><strong class="text-info">Rp <?= number_format($rata_rata_dibutuhkan, 0, ',', '.') ?></strong></p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
                
                <!-- Riwayat Bonus -->
                <div class="card card-outline card-secondary">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-history"></i> Riwayat Bonus (6 Bulan Terakhir)</h3>
                        <div class="card-tools"><button type="button" class="btn btn-tool" data-card-widget="collapse"><i class="fas fa-minus"></i></button></div>
                    </div>
                    <div class="card-body p-0">
                        <ul class="list-group list-group-flush">
                            <?php if (empty($riwayat_bonus)): ?>
                            <li class="list-group-item text-center text-muted">Belum ada riwayat bonus</li>
                            <?php else: ?>
                            <?php foreach ($riwayat_bonus as $rb): ?>
                            <li class="list-group-item d-flex justify-content-between align-items-center <?= ($rb->id == $bonus->id) ? 'bg-light' : '' ?>">
                                <div>
                                    <strong><?= $bulan_list[$rb->bulan] ?> <?= $rb->tahun ?></strong>
                                    <?php if ($rb->id == $bonus->id): ?><span class="badge badge-primary">Current</span><?php endif; ?>
                                    <br><small class="text-muted">Omset: Rp <?= number_format($rb->total_omset_bulanan, 0, ',', '.') ?></small>
                                </div>
                                <div class="text-right">
                                    <?php if ($rb->target_tercapai): ?>
                                    <span class="text-success font-weight-bold">Rp <?= number_format($rb->bonus_amount, 0, ',', '.') ?></span><br><small class="badge badge-success"><?= $rb->target_nama ?: 'Tercapai' ?></small>
                                    <?php else: ?>
                                    <span class="text-muted">Rp 0</span><br><small class="badge badge-secondary">Tidak Tercapai</small>
                                    <?php endif; ?>
                                </div>
                            </li>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </ul>
                    </div>
                </div>
                
            </div>
            
            <!-- Right Column - Detail Kehadiran & Omset -->
            <div class="col-md-8">
                
                <!-- Summary Cards -->
                <div class="row">
                    <div class="col-md-3"><div class="info-box bg-info"><span class="info-box-icon"><i class="fas fa-calendar-check"></i></span><div class="info-box-content"><span class="info-box-text">Hari Kerja</span><span class="info-box-number"><?= $bonus->total_hari_kerja ?></span></div></div></div>
                    <div class="col-md-3"><div class="info-box bg-success"><span class="info-box-icon"><i class="fas fa-chart-line"></i></span><div class="info-box-content"><span class="info-box-text">Rata-rata/Hari</span><span class="info-box-number"><?= number_format(($statistik_detail->rata_rata_omset_harian ?? 0) / 1000, 0) ?>K</span></div></div></div>
                    <div class="col-md-3"><div class="info-box bg-warning"><span class="info-box-icon"><i class="fas fa-bullseye"></i></span><div class="info-box-content"><span class="info-box-text">Pencapaian</span><span class="info-box-number"><?= number_format($statistik_detail->persentase_pencapaian ?? 0, 1) ?>%</span></div></div></div>
                    <div class="col-md-3"><div class="info-box bg-<?= $statistik_detail->status_class ?? 'secondary' ?>"><span class="info-box-icon"><i class="fas fa-trophy"></i></span><div class="info-box-content"><span class="info-box-text">Status Target</span><span class="info-box-number"><?= $statistik_detail->status_pencapaian ?? '-' ?></span></div></div></div>
                </div>
                
                <!-- Info Lapak Card -->
                <?php if (isset($bonus->nama_lapak) && $bonus->nama_lapak): ?>
                <div class="card card-outline card-primary mb-4">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-store"></i> Informasi Lapak Penugasan</h3>
                        <div class="card-tools">
                            <?php if (isset($bonus->is_primary) && $bonus->is_primary == 1): ?><span class="badge badge-primary mr-1"><i class="fas fa-star"></i> PJ Lapak</span><?php else: ?><span class="badge badge-secondary mr-1">Pendamping</span><?php endif; ?>
                            <?php if (isset($bonus->jenis_penugasan) && $bonus->jenis_penugasan): ?><span class="penugasan-badge <?= $bonus->jenis_penugasan ?>"><?= ucfirst($bonus->jenis_penugasan) ?></span><?php endif; ?>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <table class="table table-sm table-borderless">
                                    <tr><td width="40%"><strong>Kode Lapak</strong></td><td><?= $bonus->kode_lapak ?></td></tr>
                                    <tr><td><strong>Nama Lapak</strong></td><td><?= htmlspecialchars($bonus->nama_lapak) ?></td></tr>
                                    <tr><td><strong>Jenis Lokasi</strong></td><td><span class="badge badge-info"><?= ucfirst(str_replace('_', ' ', $bonus->jenis_lokasi ?? '-')) ?></span></td></tr>
                                    <tr><td><strong>Jenis Penugasan</strong></td><td><span class="penugasan-badge <?= $bonus->jenis_penugasan ?? '' ?>"><?= ucfirst($bonus->jenis_penugasan ?? '-') ?></span></td></tr>
                                </table>
                            </div>
                            <div class="col-md-6">
                                <table class="table table-sm table-borderless">
                                    <?php if (isset($bonus->alamat_lapak) && $bonus->alamat_lapak): ?><tr><td width="40%"><strong>Alamat</strong></td><td><?= htmlspecialchars($bonus->alamat_lapak) ?></td></tr><?php endif; ?>
                                    <?php if (isset($bonus->lapak_total_km) && $bonus->lapak_total_km > 0): ?><tr><td><strong>Total KM</strong></td><td><?= number_format($bonus->lapak_total_km, 1) ?> km</td></tr><?php endif; ?>
                                    <?php if (isset($bonus->lapak_uang_bensin_bulanan) && $bonus->lapak_uang_bensin_bulanan > 0): ?><tr><td><strong>Uang Bensin</strong></td><td class="text-warning font-weight-bold">Rp <?= number_format($bonus->lapak_uang_bensin_bulanan, 0, ',', '.') ?>/bln</td></tr><?php endif; ?>
                                    <tr><td><strong>Status PJ</strong></td><td><?php if (isset($bonus->is_primary) && $bonus->is_primary == 1): ?><span class="badge badge-primary"><i class="fas fa-check"></i> Penanggung Jawab</span><?php else: ?><span class="badge badge-secondary">Pendamping</span><?php endif; ?></td></tr>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
                
                <!-- Progress Target -->
                <div class="card">
                    <div class="card-header"><h3 class="card-title"><i class="fas fa-chart-bar"></i> Progress Target Omset Bulanan</h3></div>
                    <div class="card-body">
                        <?php if (isset($target_info) && !empty($target_info)): ?>
                        <?php foreach ($target_info as $idx => $ti): 
                            $progress = 0;
                            if ($ti->omset_min > 0) $progress = min(100, ($bonus->total_omset_bulanan / $ti->omset_min) * 100);
                            $is_achieved = ($bonus->target_bonus_id == $ti->id);
                            $is_current_level = ($progress >= 100 && !$is_achieved);
                        ?>
                        <div class="mb-3">
                            <div class="d-flex justify-content-between mb-1">
                                <span><?= htmlspecialchars($ti->nama_target) ?><?php if ($is_achieved): ?><span class="badge badge-success ml-2"><i class="fas fa-check"></i> Tercapai!</span><?php elseif ($is_current_level): ?><span class="badge badge-info ml-2"><i class="fas fa-star"></i> Level Ini</span><?php endif; ?></span>
                                <span><small class="text-muted">Min: Rp <?= number_format($ti->omset_min, 0, ',', '.') ?></small><strong class="ml-2 text-success">Bonus: Rp <?= number_format($ti->bonus, 0, ',', '.') ?></strong></span>
                            </div>
                            <div class="progress" style="height: 20px;"><div class="progress-bar <?= $is_achieved ? 'bg-success' : ($progress >= 100 ? 'bg-info' : 'bg-primary') ?>" role="progressbar" style="width: <?= min(100, $progress) ?>%"><?= number_format($progress, 0) ?>%</div></div>
                            <?php if ($progress < 100): ?><small class="text-muted">Kurang: Rp <?= number_format($ti->omset_min - $bonus->total_omset_bulanan, 0, ',', '.') ?></small><?php endif; ?>
                        </div>
                        <?php endforeach; ?>
                        <?php else: ?>
                        <div class="text-center text-muted py-4"><i class="fas fa-info-circle fa-2x mb-2"></i><p>Belum ada target bonus yang dikonfigurasi</p></div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Detail Omset per Lapak -->
                <?php if (isset($omset_lapak_detail) && !empty($omset_lapak_detail)): ?>
                <div class="card card-outline card-success">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-store"></i> Detail Omset di Lapak: <?= htmlspecialchars($bonus->nama_lapak) ?></h3>
                        <div class="card-tools"><span class="badge badge-success"><?= count($omset_lapak_detail) ?> transaksi</span></div>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive" style="max-height: 300px; overflow-y: auto;">
                            <table class="table table-sm table-striped mb-0">
                                <thead class="bg-success text-white sticky-top"><tr><th>Tanggal</th><th class="text-right">Omset</th><th class="text-center">Jumlah Porsi</th></tr></thead>
                                <tbody>
                                    <?php $total_omset_lapak = 0; $total_porsi_lapak = 0; foreach ($omset_lapak_detail as $old): $total_omset_lapak += $old->omset_harian; $total_porsi_lapak += isset($old->jumlah_porsi) ? $old->jumlah_porsi : 0; ?>
                                    <tr><td><?= date('d M Y', strtotime($old->tanggal)) ?></td><td class="text-right"><strong>Rp <?= number_format($old->omset_harian, 0, ',', '.') ?></strong></td><td class="text-center"><?php if (isset($old->jumlah_porsi) && $old->jumlah_porsi > 0): ?><span class="badge badge-light"><?= $old->jumlah_porsi ?> porsi</span><?php else: ?><span class="text-muted">-</span><?php endif; ?></td></tr>
                                    <?php endforeach; ?>
                                </tbody>
                                <tfoot class="bg-light"><tr><th>Total</th><th class="text-right text-success">Rp <?= number_format($total_omset_lapak, 0, ',', '.') ?></th><th class="text-center"><?= $total_porsi_lapak ?> porsi</th></tr></tfoot>
                            </table>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
                
                <!-- Detail Kehadiran & Omset Harian -->
                <div class="card card-outline card-primary">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-calendar-alt"></i> Detail Kehadiran & Omset Harian</h3>
                        <div class="card-tools"><span class="badge badge-info"><?= count($detail_kehadiran) ?> hari tercatat</span></div>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive" style="max-height: 500px; overflow-y: auto;">
                            <table class="table table-sm table-striped table-hover mb-0">
                                <thead class="bg-primary text-white sticky-top"><tr><th>Tanggal</th><th>Hari</th><th class="text-center">Status</th><th class="text-right">Omset Harian</th><th class="text-center">Target (pcs)</th><th class="text-center">Jam Kerja</th><th>Lapak</th><th>Keterangan</th></tr></thead>
                                <tbody>
                                    <?php 
                                    $hari_indo = array('Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu');
                                    $total_omset_harian = 0; $total_target = 0;
                                    if (empty($detail_kehadiran)): ?>
                                    <tr><td colspan="8" class="text-center text-muted py-4"><i class="fas fa-inbox fa-2x mb-2"></i><p class="mb-0">Belum ada data kehadiran untuk periode ini</p></td></tr>
                                    <?php else: ?>
                                    <?php foreach ($detail_kehadiran as $kh): 
                                        $tanggal_obj = new DateTime($kh->tanggal); $hari = $hari_indo[$tanggal_obj->format('w')];
                                        if ($kh->status == 'kerja') { $total_omset_harian += $kh->omset_harian; $total_target += isset($kh->target_penjualan) ? $kh->target_penjualan : 0; }
                                        $status_badge = array('kerja' => 'success', 'libur_wajib' => 'info', 'libur_tambahan' => 'secondary', 'sakit' => 'warning', 'izin' => 'primary', 'alpha' => 'danger');
                                        $status_text_arr = array('kerja' => 'Kerja', 'libur_wajib' => 'Libur Wajib', 'libur_tambahan' => 'Libur Tambahan', 'sakit' => 'Sakit', 'izin' => 'Izin', 'alpha' => 'Alpha');
                                    ?>
                                    <tr class="<?= ($kh->status != 'kerja') ? 'table-secondary' : '' ?>">
                                        <td><strong><?= date('d', strtotime($kh->tanggal)) ?></strong> <small class="text-muted"><?= date('M Y', strtotime($kh->tanggal)) ?></small></td>
                                        <td><?= $hari ?></td>
                                        <td class="text-center"><span class="badge badge-<?= isset($status_badge[$kh->status]) ? $status_badge[$kh->status] : 'secondary' ?>"><?= isset($status_text_arr[$kh->status]) ? $status_text_arr[$kh->status] : $kh->status ?></span><?php if (isset($kh->is_libur_massal) && $kh->is_libur_massal): ?><br><small class="text-info"><i class="fas fa-calendar-times"></i> Libur Massal</small><?php endif; ?></td>
                                        <td class="text-right"><?php if ($kh->status == 'kerja' && $kh->omset_harian > 0): ?><strong>Rp <?= number_format($kh->omset_harian, 0, ',', '.') ?></strong><?php else: ?><span class="text-muted">-</span><?php endif; ?></td>
                                        <td class="text-center"><?php if ($kh->status == 'kerja' && isset($kh->target_penjualan) && $kh->target_penjualan > 0): ?><span class="badge badge-light"><?= $kh->target_penjualan ?> pcs</span><?php else: ?><span class="text-muted">-</span><?php endif; ?></td>
                                        <td class="text-center"><?php if (isset($kh->jam_masuk) && isset($kh->jam_keluar) && $kh->jam_masuk && $kh->jam_keluar): ?><small><?= date('H:i', strtotime($kh->jam_masuk)) ?> - <?= date('H:i', strtotime($kh->jam_keluar)) ?></small><?php else: ?><span class="text-muted">-</span><?php endif; ?></td>
                                        <td><?php if (isset($kh->nama_lapak) && $kh->nama_lapak): ?><small class="badge badge-info"><?= htmlspecialchars($kh->nama_lapak) ?></small><?php elseif (isset($kh->kode_lapak) && $kh->kode_lapak): ?><small class="badge badge-info"><?= $kh->kode_lapak ?></small><?php else: ?><span class="text-muted">-</span><?php endif; ?></td>
                                        <td><?php if (isset($kh->keterangan) && $kh->keterangan): ?><small><?= htmlspecialchars($kh->keterangan) ?></small><?php else: ?><span class="text-muted">-</span><?php endif; ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                                <?php if (!empty($detail_kehadiran)): ?>
                                <tfoot class="bg-light"><tr><th colspan="3" class="text-right">Total:</th><th class="text-right"><strong class="text-success">Rp <?= number_format($total_omset_harian, 0, ',', '.') ?></strong></th><th class="text-center"><strong><?= $total_target ?> pcs</strong></th><th colspan="3"></th></tr></tfoot>
                                <?php endif; ?>
                            </table>
                        </div>
                    </div>
                </div>
                
                <!-- Grafik Omset Harian -->
                <div class="card card-outline card-info">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-chart-area"></i> Grafik Omset Harian</h3>
                        <div class="card-tools"><button type="button" class="btn btn-tool" data-card-widget="collapse"><i class="fas fa-minus"></i></button></div>
                    </div>
                    <div class="card-body"><canvas id="chartOmsetHarian" style="height: 300px;"></canvas></div>
                </div>
                
            </div>
        </div>
        
    </div>
</section>

<!-- Modal Update Status -->
<div class="modal fade" id="modalUpdateStatus" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-primary">
                <h5 class="modal-title text-white"><i class="fas fa-edit"></i> Update Status Pembayaran</h5>
                <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <form method="post" action="<?= base_url('bonus_bulanan/update_status/' . $bonus->id) ?>">
                <div class="modal-body">
                    <div class="alert alert-info">
                        <strong>Karyawan:</strong> <?= htmlspecialchars($bonus->nama_karyawan) ?>
                        <?php if (isset($bonus->is_primary) && $bonus->is_primary == 1): ?><span class="badge badge-primary ml-1">PJ</span><?php endif; ?>
                        <?php if (isset($bonus->status_karyawan) && $bonus->status_karyawan != 'tetap'): ?><span class="status-karyawan-badge <?= $bonus->status_karyawan ?> ml-1"><?= ucfirst($bonus->status_karyawan) ?></span><?php endif; ?>
                        <br><strong>Periode:</strong> <?= $bulan_list[$bonus->bulan] ?> <?= $bonus->tahun ?><br><strong>Bonus:</strong> Rp <?= number_format($bonus->bonus_amount, 0, ',', '.') ?>
                        <?php if (isset($bonus->nama_lapak) && $bonus->nama_lapak): ?><br><strong>Lapak:</strong> <?= htmlspecialchars($bonus->nama_lapak) ?><?php endif; ?>
                    </div>
                    <div class="form-group">
                        <label>Status Pembayaran <span class="text-danger">*</span></label>
                        <select name="status_pembayaran" id="statusPembayaran" class="form-control" required>
                            <option value="pending" <?= ($bonus->status_pembayaran == 'pending') ? 'selected' : '' ?>>Pending</option>
                            <option value="paid" <?= ($bonus->status_pembayaran == 'paid') ? 'selected' : '' ?>>Sudah Dibayar</option>
                            <option value="cancelled" <?= ($bonus->status_pembayaran == 'cancelled') ? 'selected' : '' ?>>Dibatalkan</option>
                        </select>
                    </div>
                    <div class="form-group" id="divTanggalBayar" style="<?= ($bonus->status_pembayaran != 'paid') ? 'display:none;' : '' ?>">
                        <label>Tanggal Dibayar <span class="text-danger">*</span></label>
                        <input type="date" name="tanggal_dibayar" class="form-control" value="<?= $bonus->tanggal_dibayar ?: date('Y-m-d') ?>">
                    </div>
                    <div class="form-group">
                        <label>Keterangan</label>
                        <textarea name="keterangan" class="form-control" rows="3" placeholder="Opsional..."><?= htmlspecialchars($bonus->keterangan ?? '') ?></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Chart.js Library -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<!-- External JavaScript -->
<script src="<?= base_url('assets/js/custom/bonus_bulanan/detail.js') ?>"></script>

<!-- Configuration Script -->
<script>
<?php
// Build chart data from PHP
$chart_labels = [];
$chart_data = [];
if (!empty($detail_kehadiran)) {
    foreach ($detail_kehadiran as $kh) {
        if ($kh->status == 'kerja') {
            $chart_labels[] = date('d M', strtotime($kh->tanggal));
            $chart_data[] = (int) $kh->omset_harian;
        }
    }
}
?>
if (typeof setDetailConfig === 'function') {
    setDetailConfig({
        chartLabels: <?= json_encode($chart_labels) ?>,
        chartData: <?= json_encode($chart_data) ?>
    });
}
</script>