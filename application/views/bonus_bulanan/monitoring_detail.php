<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<!-- ============================================
     FILE: application/views/bonus_bulanan/monitoring_detail.php
     VERSION: 2.2 - External CSS & JS
     ============================================ -->

<!-- External CSS -->
<link rel="stylesheet" href="<?= base_url('assets/css/custom/bonus_bulanan/monitoring_detail.css') ?>">

<div class="container-fluid py-4">
    
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card bg-gradient-info shadow-info border-radius-lg">
                <div class="card-body p-3">
                    <div class="row align-items-center">
                        <div class="col-md-8">
                            <div class="numbers">
                                <p class="text-white text-sm mb-0 text-uppercase font-weight-bold opacity-7">Detail Monitoring Omset</p>
                                <h5 class="text-white font-weight-bolder mb-0">
                                    <?= htmlspecialchars($karyawan->nama_lengkap); ?>
                                    <?php if (isset($lapak_info) && $lapak_info && isset($lapak_info->is_primary) && $lapak_info->is_primary == 1): ?>
                                    <span class="badge bg-light text-primary ms-2">PJ</span>
                                    <?php endif; ?>
                                    <?php if (isset($karyawan->status_karyawan) && $karyawan->status_karyawan != 'tetap'): ?>
                                    <span class="badge bg-<?= $karyawan->status_karyawan == 'magang' ? 'info' : 'purple' ?> ms-1"><?= ucfirst($karyawan->status_karyawan); ?></span>
                                    <?php endif; ?>
                                    - <?= $nama_bulan; ?> <?= $tahun; ?>
                                </h5>
                                <?php if (isset($lapak_info) && $lapak_info): ?>
                                <p class="text-white text-sm mb-0 opacity-8">
                                    <i class="fas fa-store me-1"></i><?= htmlspecialchars($lapak_info->nama_lapak); ?> (<?= $lapak_info->kode_lapak; ?>)
                                    <?php if (isset($lapak_info->jenis_penugasan)): ?>
                                    <span class="badge bg-light text-dark ms-1"><?= ucfirst($lapak_info->jenis_penugasan); ?></span>
                                    <?php endif; ?>
                                </p>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="col-md-4 text-end">
                            <a href="<?= base_url('bonus_bulanan/monitoring_omset?bulan=' . $bulan . '&tahun=' . $tahun); ?>" class="btn btn-sm btn-white me-2"><i class="fas fa-arrow-left me-2"></i>Kembali</a>
                            <?php if (isset($lapak_info) && $lapak_info): ?>
                            <a href="<?= base_url('bonus_bulanan/detail_lapak/' . $lapak_info->lapak_id . '?bulan=' . $bulan . '&tahun=' . $tahun); ?>" class="btn btn-sm btn-outline-light"><i class="fas fa-store me-1"></i>Lihat Lapak</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Filter Periode -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-body py-2">
                    <form method="GET" class="row g-3 align-items-center">
                        <div class="col-md-2">
                            <select class="form-select form-select-sm" name="bulan">
                                <?php foreach ($bulan_list as $key => $nama): ?>
                                <option value="<?= $key; ?>" <?= $key == $bulan ? 'selected' : ''; ?>><?= $nama; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <select class="form-select form-select-sm" name="tahun">
                                <?php foreach ($tahun_list as $thn): ?>
                                <option value="<?= $thn; ?>" <?= $thn == $tahun ? 'selected' : ''; ?>><?= $thn; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-sm btn-primary"><i class="fas fa-filter me-1"></i>Filter</button>
                        </div>
                        <div class="col-md-6 text-end">
                            <a href="<?= base_url('bonus_bulanan/proses_individual/' . $karyawan->id . '?bulan=' . $bulan . '&tahun=' . $tahun); ?>" class="btn btn-sm btn-success" onclick="return confirm('Proses bonus untuk karyawan ini?')"><i class="fas fa-calculator me-1"></i>Proses Bonus</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    
    <div class="row">
        <!-- Info Karyawan & Ringkasan -->
        <div class="col-lg-4">
            
            <!-- Profil Karyawan -->
            <div class="card mb-4">
                <div class="card-body text-center">
                    <div class="avatar-container mb-3">
                        <?php if (!empty($karyawan->foto) && $karyawan->foto != 'default.png' && file_exists(FCPATH . 'uploads/karyawan/' . $karyawan->foto)): ?>
                        <div style="width: 100px; height: 100px; margin: 0 auto; overflow: hidden; border-radius: 50%; border: 3px solid #e9ecef;">
                            <img src="<?= base_url('uploads/karyawan/' . $karyawan->foto); ?>" alt="<?= htmlspecialchars($karyawan->nama_lengkap); ?>" style="width: 100%; height: 100%; object-fit: cover;" onerror="this.parentElement.innerHTML='<div class=\'d-flex align-items-center justify-content-center bg-gradient-primary text-white h-100\' style=\'font-size: 2rem;\'><?= strtoupper(substr($karyawan->nama_lengkap, 0, 1)); ?></div>'">
                        </div>
                        <?php else: ?>
                        <div style="width: 100px; height: 100px; margin: 0 auto; overflow: hidden; border-radius: 50%; border: 3px solid #e9ecef;" class="d-flex align-items-center justify-content-center bg-gradient-primary">
                            <span class="text-white" style="font-size: 2rem;"><?= strtoupper(substr($karyawan->nama_lengkap, 0, 1)); ?></span>
                        </div>
                        <?php endif; ?>
                        
                        <?php if (isset($lapak_info) && $lapak_info && isset($lapak_info->is_primary) && $lapak_info->is_primary == 1): ?>
                        <span class="profile-status-indicator primary" title="Penanggung Jawab (PJ)"><i class="fas fa-star"></i></span>
                        <?php elseif (isset($karyawan->status_karyawan) && $karyawan->status_karyawan == 'magang'): ?>
                        <span class="profile-status-indicator magang" title="Karyawan Magang">M</span>
                        <?php elseif (isset($karyawan->status_karyawan) && $karyawan->status_karyawan == 'kontrak'): ?>
                        <span class="profile-status-indicator kontrak" title="Karyawan Kontrak">K</span>
                        <?php endif; ?>
                    </div>
                    
                    <h5 class="mb-1"><?= htmlspecialchars($karyawan->nama_lengkap); ?><?php if (isset($lapak_info) && $lapak_info && isset($lapak_info->is_primary) && $lapak_info->is_primary == 1): ?> <span class="primary-badge yes ms-1" title="Penanggung Jawab Lapak">PJ</span><?php endif; ?></h5>
                    <p class="text-muted mb-2"><?= $karyawan->nik; ?></p>
                    
                    <div class="mb-2">
                        <span class="badge bg-primary"><?= htmlspecialchars($karyawan->nama_divisi ?? 'Penjual'); ?></span>
                        <?php if (isset($karyawan->status_karyawan)): ?>
                        <span class="status-karyawan-badge <?= $karyawan->status_karyawan ?> ms-1"><?= ucfirst($karyawan->status_karyawan); ?></span>
                        <?php endif; ?>
                    </div>
                    
                    <?php if (isset($lapak_info) && $lapak_info): ?>
                    <hr>
                    <div class="text-start">
                        <p class="text-sm mb-1"><i class="fas fa-store text-info me-2"></i><strong>Lapak:</strong> <?= htmlspecialchars($lapak_info->nama_lapak); ?></p>
                        <p class="text-sm mb-1"><i class="fas fa-map-marker-alt text-danger me-2"></i><strong>Lokasi:</strong> <span class="badge bg-<?= $lapak_info->jenis_lokasi == 'tetap' ? 'primary' : 'info'; ?>"><?= ucfirst(str_replace('_', ' ', $lapak_info->jenis_lokasi)); ?></span></p>
                        <?php if (isset($lapak_info->jenis_penugasan)): ?>
                        <p class="text-sm mb-1"><i class="fas fa-user-tag text-purple me-2"></i><strong>Penugasan:</strong> <span class="penugasan-badge <?= $lapak_info->jenis_penugasan ?>"><?= ucfirst($lapak_info->jenis_penugasan); ?></span></p>
                        <?php endif; ?>
                        <p class="text-sm mb-1"><i class="fas fa-star text-warning me-2"></i><strong>Status:</strong> <?php if (isset($lapak_info->is_primary) && $lapak_info->is_primary == 1): ?><span class="badge bg-primary">Penanggung Jawab (PJ)</span><?php else: ?><span class="badge bg-secondary">Pendamping</span><?php endif; ?></p>
                        <?php if (!empty($lapak_info->alamat)): ?>
                        <p class="text-sm mb-0 text-muted"><i class="fas fa-location-dot me-2"></i><?= htmlspecialchars($lapak_info->alamat); ?></p>
                        <?php endif; ?>
                    </div>
                    <?php else: ?>
                    <hr>
                    <p class="text-sm text-muted mb-0"><i class="fas fa-exclamation-triangle text-warning me-1"></i>Belum ditugaskan ke lapak</p>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Card Info Uang Bensin dari Lapak -->
            <?php if (isset($lapak_info) && $lapak_info && isset($lapak_info->lapak_uang_bensin) && $lapak_info->lapak_uang_bensin > 0): ?>
            <div class="card mb-4 fuel-info-card">
                <div class="card-header bg-transparent border-0 pb-0"><h6 class="text-white mb-0"><i class="fas fa-gas-pump me-2"></i>Info BBM Lapak</h6></div>
                <div class="card-body pt-2">
                    <div class="text-center mb-3">
                        <h4 class="text-white mb-0">Rp <?= number_format($lapak_info->lapak_uang_bensin, 0, ',', '.'); ?></h4>
                        <small class="opacity-8">per bulan</small>
                    </div>
                    <div class="row text-center">
                        <div class="col-4"><small class="d-block opacity-8">Total KM</small><strong><?= number_format($lapak_info->lapak_total_km ?? 0, 1); ?></strong></div>
                        <div class="col-4"><small class="d-block opacity-8">BBM/Hari</small><strong><?= number_format($lapak_info->lapak_bbm_harian ?? 0, 2); ?> L</strong></div>
                        <div class="col-4"><small class="d-block opacity-8">KM/Liter</small><strong><?= $lapak_info->lapak_km_per_liter ?? 45; ?></strong></div>
                    </div>
                    <?php if (isset($lapak_info->is_primary) && $lapak_info->is_primary == 1): ?>
                    <div class="mt-2 text-center"><span class="badge bg-light text-success"><i class="fas fa-check me-1"></i>PJ mendapat uang bensin dari lapak</span></div>
                    <?php else: ?>
                    <div class="mt-2 text-center"><span class="badge bg-light text-secondary"><i class="fas fa-info me-1"></i>Uang bensin untuk PJ lapak</span></div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Ringkasan Omset -->
            <div class="card mb-4">
                <div class="card-header pb-0"><h6><i class="fas fa-chart-pie me-2"></i>Ringkasan Bulan Ini</h6></div>
                <div class="card-body">
                    <div class="d-flex justify-content-between mb-3"><span class="text-muted">Total Hari Kerja</span><strong><?= $ringkasan->total_hari_kerja ?? 0; ?> hari</strong></div>
                    <div class="d-flex justify-content-between mb-3"><span class="text-muted">Total Omset</span><strong class="text-success">Rp <?= number_format($ringkasan->total_omset ?? 0, 0, ',', '.'); ?></strong></div>
                    <div class="d-flex justify-content-between mb-3"><span class="text-muted">Rata-rata/Hari</span><strong>Rp <?= number_format($ringkasan->rata_rata_omset ?? 0, 0, ',', '.'); ?></strong></div>
                    <div class="d-flex justify-content-between mb-3"><span class="text-muted">Omset Tertinggi</span><strong>Rp <?= number_format($ringkasan->omset_tertinggi ?? 0, 0, ',', '.'); ?></strong></div>
                    <div class="d-flex justify-content-between mb-3"><span class="text-muted">Omset Terendah</span><strong>Rp <?= number_format($ringkasan->omset_terendah ?? 0, 0, ',', '.'); ?></strong></div>
                    <?php if (isset($ringkasan->total_penjualan_pcs) && $ringkasan->total_penjualan_pcs > 0): ?>
                    <div class="d-flex justify-content-between mb-3"><span class="text-muted">Total Penjualan</span><strong><?= number_format($ringkasan->total_penjualan_pcs, 0, ',', '.'); ?> pcs</strong></div>
                    <?php endif; ?>
                    <hr>
                    <div class="d-flex justify-content-between mb-3"><span class="text-muted">Uang Bensin</span><strong>Rp <?= number_format($ringkasan->total_uang_bensin ?? 0, 0, ',', '.'); ?></strong></div>
                    <?php if (isset($uang_bensin_info) && $uang_bensin_info): ?>
                    <div class="d-flex justify-content-between mb-3"><span class="text-muted">Sumber BBM</span><?php if (isset($uang_bensin_info->sumber) && $uang_bensin_info->sumber == 'lapak'): ?><span class="badge bg-success">Dari Lapak</span><?php elseif (isset($uang_bensin_info->sumber) && $uang_bensin_info->sumber == 'karyawan'): ?><span class="badge bg-info">Perhitungan</span><?php else: ?><span class="badge bg-secondary">-</span><?php endif; ?></div>
                    <?php endif; ?>
                    <div class="d-flex justify-content-between"><span class="text-muted">Uang Bersih Alat</span><strong>Rp <?= number_format($ringkasan->total_uang_bersih_alat ?? 0, 0, ',', '.'); ?></strong></div>
                    
                    <?php if (isset($ringkasan->total_libur) || isset($ringkasan->total_izin) || isset($ringkasan->total_sakit)): ?>
                    <hr>
                    <small class="text-muted d-block mb-2">Status Kehadiran:</small>
                    <div class="d-flex flex-wrap gap-2">
                        <?php if (($ringkasan->total_libur ?? 0) > 0): ?><span class="badge bg-info"><?= $ringkasan->total_libur; ?> Libur</span><?php endif; ?>
                        <?php if (($ringkasan->total_izin ?? 0) > 0): ?><span class="badge bg-warning"><?= $ringkasan->total_izin; ?> Izin</span><?php endif; ?>
                        <?php if (($ringkasan->total_sakit ?? 0) > 0): ?><span class="badge bg-warning"><?= $ringkasan->total_sakit; ?> Sakit</span><?php endif; ?>
                        <?php if (($ringkasan->total_alpha ?? 0) > 0): ?><span class="badge bg-danger"><?= $ringkasan->total_alpha; ?> Alpha</span><?php endif; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Status Target -->
            <div class="card mb-4">
                <div class="card-header pb-0"><h6><i class="fas fa-bullseye me-2"></i>Status Target</h6></div>
                <div class="card-body text-center">
                    <?php if ($ringkasan->target_tercapai ?? false): ?>
                    <div class="bg-success text-white rounded p-3 mb-3">
                        <i class="fas fa-check-circle fa-2x mb-2"></i>
                        <h6 class="text-white mb-0">TARGET TERCAPAI!</h6>
                        <p class="mb-0"><?= htmlspecialchars($ringkasan->nama_target ?? ''); ?></p>
                    </div>
                    <h4 class="text-success">Bonus: Rp <?= number_format($ringkasan->estimasi_bonus ?? 0, 0, ',', '.'); ?></h4>
                    <?php else: ?>
                    <div class="bg-warning text-dark rounded p-3 mb-3">
                        <i class="fas fa-clock fa-2x mb-2"></i>
                        <h6 class="mb-0">BELUM TERCAPAI</h6>
                        <p class="mb-0">Terus semangat!</p>
                    </div>
                    
                    <?php if (isset($next_target) && $next_target): ?>
                    <div class="alert alert-info text-start mb-0">
                        <small class="d-block mb-1"><strong>Target Terdekat:</strong></small>
                        <p class="mb-1"><span class="badge bg-primary"><?= htmlspecialchars($next_target->nama_target); ?></span></p>
                        <p class="text-sm mb-1">Min: <strong>Rp <?= number_format($next_target->omset_min, 0, ',', '.'); ?></strong></p>
                        <p class="text-sm mb-1">Kurang: <strong class="text-danger">Rp <?= number_format($next_target->selisih_omset ?? ($next_target->omset_min - ($ringkasan->total_omset ?? 0)), 0, ',', '.'); ?></strong></p>
                        <p class="text-sm mb-0 text-success">Bonus jika tercapai: <strong>Rp <?= number_format($next_target->bonus, 0, ',', '.'); ?></strong></p>
                    </div>
                    <?php else: ?>
                    <?php 
                        $target_terdekat = null;
                        if (isset($all_targets)) {
                            foreach ($all_targets as $t) {
                                if ($t->omset_min > ($ringkasan->total_omset ?? 0)) {
                                    $target_terdekat = $t;
                                    break;
                                }
                            }
                        }
                    ?>
                    <?php if ($target_terdekat): ?>
                    <p class="text-muted mb-1">Target terdekat: <strong><?= htmlspecialchars($target_terdekat->nama_target); ?></strong></p>
                    <p class="text-muted mb-0">Kurang <strong class="text-danger">Rp <?= number_format($target_terdekat->omset_min - ($ringkasan->total_omset ?? 0), 0, ',', '.'); ?></strong></p>
                    <?php endif; ?>
                    <?php endif; ?>
                    <?php endif; ?>
                    
                    <?php if (isset($ringkasan->sisa_hari) && $ringkasan->sisa_hari > 0): ?>
                    <hr>
                    <div class="text-start">
                        <small class="text-muted d-block mb-2"><i class="fas fa-calendar-alt me-1"></i>Sisa <?= $ringkasan->sisa_hari; ?> hari lagi di bulan ini</small>
                        <?php if (isset($ringkasan->proyeksi_omset) && $ringkasan->proyeksi_omset > 0): ?>
                        <p class="text-sm mb-1">Proyeksi Omset Akhir Bulan: <strong class="text-info">Rp <?= number_format($ringkasan->proyeksi_omset, 0, ',', '.'); ?></strong></p>
                        <?php if (isset($ringkasan->proyeksi_bonus) && $ringkasan->proyeksi_bonus > 0): ?>
                        <p class="text-sm mb-0">Proyeksi Bonus: <strong class="text-success">Rp <?= number_format($ringkasan->proyeksi_bonus, 0, ',', '.'); ?></strong><span class="badge bg-primary ms-1"><?= $ringkasan->proyeksi_nama_target ?? ''; ?></span></p>
                        <?php endif; ?>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Penugasan History -->
            <?php if (isset($penugasan_history) && !empty($penugasan_history)): ?>
            <div class="card mb-4">
                <div class="card-header pb-0"><h6><i class="fas fa-history me-2"></i>Riwayat Penugasan</h6></div>
                <div class="card-body p-0">
                    <ul class="list-group list-group-flush">
                        <?php foreach ($penugasan_history as $ph): ?>
                        <li class="list-group-item <?= ($ph->status == 'aktif') ? 'bg-light' : ''; ?>">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <strong><?= htmlspecialchars($ph->nama_lapak ?? '-'); ?></strong>
                                    <?php if ($ph->status == 'aktif'): ?><span class="badge bg-success ms-1">Aktif</span><?php endif; ?>
                                    <br><small class="text-muted"><?= $ph->kode_lapak ?? ''; ?> • <span class="penugasan-badge <?= $ph->jenis_penugasan ?? '' ?>"><?= ucfirst($ph->jenis_penugasan ?? '-'); ?></span><?php if (isset($ph->is_primary) && $ph->is_primary == 1): ?> <span class="primary-badge yes ms-1">PJ</span><?php endif; ?></small>
                                </div>
                                <div class="text-end"><small class="text-muted"><?= date('d/m/Y', strtotime($ph->tanggal_mulai)); ?><?php if ($ph->tanggal_selesai): ?> - <?= date('d/m/Y', strtotime($ph->tanggal_selesai)); ?><?php else: ?> - sekarang<?php endif; ?></small></div>
                            </div>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Referensi Target -->
            <div class="card">
                <div class="card-header pb-0"><h6><i class="fas fa-list me-2"></i>Daftar Target</h6></div>
                <div class="card-body p-0">
                    <ul class="list-group list-group-flush">
                        <?php if (isset($all_targets) && !empty($all_targets)): ?>
                        <?php foreach ($all_targets as $t): 
                            $is_current = (isset($target_tercapai) && $target_tercapai && isset($target_tercapai->id) && $target_tercapai->id == $t->id);
                            $is_achieved = ($ringkasan->total_omset ?? 0) >= $t->omset_min;
                        ?>
                        <li class="list-group-item d-flex justify-content-between align-items-center <?= $is_current ? 'bg-success bg-opacity-10' : ''; ?>">
                            <div>
                                <strong><?= htmlspecialchars($t->nama_target); ?></strong>
                                <?php if ($is_current): ?><span class="badge bg-success ms-2">Tercapai!</span><?php elseif ($is_achieved): ?><span class="badge bg-info ms-2">✓</span><?php endif; ?>
                                <br><small class="text-muted">Min: Rp <?= number_format($t->omset_min, 0, ',', '.'); ?></small>
                                <?php if ($t->omset_max): ?><small class="text-muted">- Max: Rp <?= number_format($t->omset_max, 0, ',', '.'); ?></small><?php endif; ?>
                            </div>
                            <span class="<?= $is_achieved ? 'text-success' : 'text-muted'; ?> font-weight-bold">Rp <?= number_format($t->bonus, 0, ',', '.'); ?></span>
                        </li>
                        <?php endforeach; ?>
                        <?php else: ?>
                        <li class="list-group-item text-center text-muted"><small>Tidak ada target tersedia</small></li>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>
        </div>
        
        <!-- Detail Harian & Riwayat -->
        <div class="col-lg-8">
            
            <!-- Grafik Omset Harian -->
            <div class="card mb-4">
                <div class="card-header pb-0 d-flex justify-content-between align-items-center">
                    <h6><i class="fas fa-chart-line me-2"></i>Grafik Omset Harian</h6>
                    <?php if (isset($lapak_info) && $lapak_info): ?>
                    <div><span class="badge bg-info"><?= htmlspecialchars($lapak_info->nama_lapak); ?></span><?php if (isset($lapak_info->is_primary) && $lapak_info->is_primary == 1): ?> <span class="primary-badge yes ms-1">PJ</span><?php endif; ?></div>
                    <?php endif; ?>
                </div>
                <div class="card-body"><div style="height: 250px;"><canvas id="chartOmsetHarian"></canvas></div></div>
            </div>
            
            <!-- Detail Kehadiran & Omset -->
            <div class="card mb-4">
                <div class="card-header pb-0 d-flex justify-content-between align-items-center">
                    <h6><i class="fas fa-calendar-alt me-2"></i>Detail Kehadiran & Omset</h6>
                    <span class="badge bg-secondary"><?= count($detail_omset ?? []); ?> hari</span>
                </div>
                <div class="card-body px-0 pt-0 pb-2">
                    <div class="table-responsive" style="max-height: 400px; overflow-y: auto;">
                        <table class="table align-items-center mb-0">
                            <thead class="sticky-top bg-white">
                                <tr>
                                    <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-3">Tanggal</th>
                                    <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 text-center">Status</th>
                                    <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Lapak</th>
                                    <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 text-end">Omset</th>
                                    <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 text-end">Uang Bensin</th>
                                    <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 text-center">Jam Kerja</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($detail_omset)): ?>
                                <?php 
                                $hari_indonesia = ['Sunday' => 'Minggu', 'Monday' => 'Senin', 'Tuesday' => 'Selasa', 'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu'];
                                foreach ($detail_omset as $detail): 
                                    $status_badge = 'secondary'; $status_text = ucfirst($detail->status ?? 'unknown');
                                    switch ($detail->status ?? '') {
                                        case 'kerja': $status_badge = 'success'; break;
                                        case 'libur_wajib': $status_badge = 'info'; $status_text = 'Libur'; break;
                                        case 'libur_tambahan': $status_badge = 'info'; $status_text = 'Libur+'; break;
                                        case 'izin': $status_badge = 'warning'; break;
                                        case 'sakit': $status_badge = 'warning'; break;
                                        case 'alpha': $status_badge = 'danger'; break;
                                    }
                                    $hari_en = date('l', strtotime($detail->tanggal));
                                    $hari_id = $hari_indonesia[$hari_en] ?? $hari_en;
                                ?>
                                <tr>
                                    <td class="ps-3"><span class="text-secondary text-sm"><?= date('d M Y', strtotime($detail->tanggal)); ?><small class="text-muted d-block"><?= $hari_id; ?></small></span></td>
                                    <td class="text-center"><span class="badge bg-<?= $status_badge; ?>"><?= $status_text; ?></span><?php if (isset($detail->is_libur_massal) && $detail->is_libur_massal): ?><br><small class="text-info"><i class="fas fa-calendar-times"></i></small><?php endif; ?></td>
                                    <td><?php if (!empty($detail->nama_lapak)): ?><span class="text-xs"><?= htmlspecialchars($detail->nama_lapak); ?></span><?php if (!empty($detail->kode_lapak)): ?><br><small class="text-muted"><?= $detail->kode_lapak; ?></small><?php endif; ?><?php else: ?><span class="text-muted text-xs">-</span><?php endif; ?></td>
                                    <td class="text-end"><?php if (($detail->status ?? '') == 'kerja'): ?><span class="text-success font-weight-bold">Rp <?= number_format($detail->omset_harian ?? 0, 0, ',', '.'); ?></span><?php if (!empty($detail->target_penjualan) && $detail->target_penjualan > 0): ?><br><small class="text-muted"><?= $detail->target_penjualan; ?> pcs</small><?php endif; ?><?php else: ?><span class="text-muted">-</span><?php endif; ?></td>
                                    <td class="text-end"><?php if (($detail->uang_bensin ?? 0) > 0): ?><span class="text-sm">Rp <?= number_format($detail->uang_bensin, 0, ',', '.'); ?></span><?php else: ?><span class="text-muted">-</span><?php endif; ?></td>
                                    <td class="text-center"><?php if (!empty($detail->jam_masuk) && !empty($detail->jam_keluar)): ?><small class="text-muted"><?= substr($detail->jam_masuk, 0, 5); ?> - <?= substr($detail->jam_keluar, 0, 5); ?></small><?php elseif (!empty($detail->jam_masuk)): ?><small class="text-muted"><?= substr($detail->jam_masuk, 0, 5); ?> - ?</small><?php else: ?><span class="text-muted">-</span><?php endif; ?></td>
                                </tr>
                                <?php endforeach; ?>
                                <?php else: ?>
                                <tr><td colspan="6" class="text-center py-4"><i class="fas fa-inbox fa-2x text-muted mb-2 d-block"></i><p class="text-muted mb-0">Tidak ada data kehadiran</p></td></tr>
                                <?php endif; ?>
                            </tbody>
                            <?php if (!empty($detail_omset)): ?>
                            <tfoot class="bg-light">
                                <tr>
                                    <td colspan="3" class="ps-3"><strong>TOTAL</strong></td>
                                    <td class="text-end"><strong class="text-success">Rp <?= number_format($ringkasan->total_omset ?? 0, 0, ',', '.'); ?></strong></td>
                                    <td class="text-end"><strong>Rp <?= number_format($ringkasan->total_uang_bensin ?? 0, 0, ',', '.'); ?></strong></td>
                                    <td class="text-center"><strong><?= $ringkasan->total_hari_kerja ?? 0; ?> hari</strong></td>
                                </tr>
                            </tfoot>
                            <?php endif; ?>
                        </table>
                    </div>
                </div>
            </div>
            
            <!-- Riwayat Omset Bulanan -->
            <div class="card">
                <div class="card-header pb-0 d-flex justify-content-between align-items-center"><h6><i class="fas fa-history me-2"></i>Riwayat 6 Bulan Terakhir</h6></div>
                <div class="card-body px-0 pt-0 pb-2">
                    <div class="table-responsive">
                        <table class="table align-items-center mb-0">
                            <thead>
                                <tr>
                                    <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-3">Periode</th>
                                    <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 text-center">Hari Kerja</th>
                                    <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 text-end">Total Omset</th>
                                    <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 text-end">Rata-rata</th>
                                    <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Target</th>
                                    <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 text-end">Bonus</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($riwayat_omset)): ?>
                                <?php foreach ($riwayat_omset as $riwayat): 
                                    $nama_bulan_riwayat = $bulan_list[$riwayat->bulan] ?? '';
                                    $is_current_period = ($riwayat->bulan == $bulan && $riwayat->tahun == $tahun);
                                ?>
                                <tr class="<?= $is_current_period ? 'bg-light' : ''; ?>">
                                    <td class="ps-3"><span class="text-secondary text-sm font-weight-bold"><?= $nama_bulan_riwayat; ?> <?= $riwayat->tahun; ?><?php if ($is_current_period): ?> <span class="badge bg-info ms-1">Bulan Ini</span><?php endif; ?></span></td>
                                    <td class="text-center"><span class="text-sm"><?= $riwayat->total_hari_kerja ?? 0; ?> hari</span></td>
                                    <td class="text-end"><span class="font-weight-bold">Rp <?= number_format($riwayat->total_omset ?? 0, 0, ',', '.'); ?></span></td>
                                    <td class="text-end"><span class="text-sm">Rp <?= number_format($riwayat->rata_rata_omset ?? 0, 0, ',', '.'); ?></span></td>
                                    <td><?php if ($riwayat->target_tercapai ?? false): ?><span class="badge bg-success"><?= $riwayat->nama_target ?? 'Tercapai'; ?></span><?php else: ?><span class="badge bg-secondary">Tidak Tercapai</span><?php endif; ?></td>
                                    <td class="text-end"><?php if (($riwayat->bonus ?? 0) > 0): ?><span class="text-success font-weight-bold">Rp <?= number_format($riwayat->bonus, 0, ',', '.'); ?></span><?php else: ?><span class="text-muted">-</span><?php endif; ?></td>
                                </tr>
                                <?php endforeach; ?>
                                <?php else: ?>
                                <tr><td colspan="6" class="text-center py-4"><i class="fas fa-inbox fa-2x text-muted mb-2 d-block"></i><p class="text-muted mb-0">Tidak ada riwayat</p></td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                
                <?php if (!empty($riwayat_omset) && count($riwayat_omset) > 1): ?>
                <div class="card-footer"><div style="height: 150px;"><canvas id="chartRiwayat"></canvas></div></div>
                <?php endif; ?>
            </div>
            
        </div>
    </div>
    
</div>

<!-- Chart.js Library -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<!-- External JavaScript -->
<script src="<?= base_url('assets/js/custom/bonus_bulanan/monitoring_detail.js') ?>"></script>

<!-- Configuration Script -->
<script>
if (typeof setMonitoringDetailConfig === 'function') {
    setMonitoringDetailConfig({
        detailOmset: <?= json_encode($detail_omset ?? []) ?>,
        riwayatOmset: <?= json_encode($riwayat_omset ?? []) ?>,
        bulanList: <?= json_encode($bulan_list) ?>
    });
}
</script>