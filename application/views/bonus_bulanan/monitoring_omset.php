<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<!-- ============================================
     FILE: application/views/bonus_bulanan/monitoring_omset.php
     VERSION: 2.2 - External CSS & JS
     ============================================ -->

<!-- External CSS -->
<link rel="stylesheet" href="<?= base_url('assets/css/custom/bonus_bulanan/monitoring_omset.css') ?>">

<div class="container-fluid py-4">
    
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card bg-gradient-success shadow-success border-radius-lg">
                <div class="card-body p-3">
                    <div class="row">
                        <div class="col-8">
                            <div class="numbers">
                                <p class="text-white text-sm mb-0 text-uppercase font-weight-bold opacity-7">Bonus &amp; Insentif</p>
                                <h5 class="text-white font-weight-bolder mb-0">Monitoring Omset - <?= $nama_bulan; ?> <?= $filter['tahun']; ?></h5>
                            </div>
                        </div>
                        <div class="col-4 text-end">
                            <div class="icon icon-shape bg-white shadow text-center border-radius-md rounded-circle">
                                <i class="fas fa-chart-line text-success text-lg opacity-10" aria-hidden="true"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Flash Messages -->
    <?php if ($this->session->flashdata('success')): ?><?= $this->session->flashdata('success'); ?><?php endif; ?>
    <?php if ($this->session->flashdata('error')): ?><?= $this->session->flashdata('error'); ?><?php endif; ?>
    
    <!-- Filter & Actions -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <form method="GET" action="<?= base_url('bonus_bulanan/monitoring_omset'); ?>" class="row g-3 align-items-end">
                        <div class="col-md-2">
                            <label class="form-label">Bulan</label>
                            <select class="form-select form-select-sm" name="bulan">
                                <?php foreach ($bulan_list as $key => $nama): ?>
                                <option value="<?= $key; ?>" <?= $key == $filter['bulan'] ? 'selected' : ''; ?>><?= $nama; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-1">
                            <label class="form-label">Tahun</label>
                            <select class="form-select form-select-sm" name="tahun">
                                <?php foreach ($tahun_list as $thn): ?>
                                <option value="<?= $thn; ?>" <?= $thn == $filter['tahun'] ? 'selected' : ''; ?>><?= $thn; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Lapak</label>
                            <select class="form-select form-select-sm" name="lapak_id" id="filterLapak">
                                <option value="">Semua Lapak</option>
                                <?php if (!empty($lapak_list)): ?>
                                <?php foreach ($lapak_list as $l): ?>
                                <option value="<?= $l->id; ?>" <?= (isset($filter['lapak_id']) && $filter['lapak_id'] == $l->id) ? 'selected' : ''; ?>><?= htmlspecialchars($l->kode_lapak); ?> - <?= htmlspecialchars($l->nama_lapak); ?></option>
                                <?php endforeach; ?>
                                <?php endif; ?>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Status Karyawan</label>
                            <select class="form-select form-select-sm" name="status_karyawan">
                                <option value="">Semua Status</option>
                                <?php if (isset($status_karyawan_list)): ?>
                                <?php foreach ($status_karyawan_list as $sk): ?>
                                <option value="<?= $sk; ?>" <?= (isset($filter['status_karyawan']) && $filter['status_karyawan'] == $sk) ? 'selected' : ''; ?>><?= ucfirst($sk); ?></option>
                                <?php endforeach; ?>
                                <?php endif; ?>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Jenis Penugasan</label>
                            <select class="form-select form-select-sm" name="jenis_penugasan">
                                <option value="">Semua Jenis</option>
                                <?php if (isset($jenis_penugasan_list)): ?>
                                <?php foreach ($jenis_penugasan_list as $jp): ?>
                                <option value="<?= $jp; ?>" <?= (isset($filter['jenis_penugasan']) && $filter['jenis_penugasan'] == $jp) ? 'selected' : ''; ?>><?= ucfirst($jp); ?></option>
                                <?php endforeach; ?>
                                <?php endif; ?>
                            </select>
                        </div>
                        <div class="col-md-1">
                            <label class="form-label">Jabatan</label>
                            <select class="form-select form-select-sm" name="is_primary">
                                <option value="">Semua</option>
                                <option value="1" <?= (isset($filter['is_primary']) && $filter['is_primary'] == '1') ? 'selected' : ''; ?>>PJ</option>
                                <option value="0" <?= (isset($filter['is_primary']) && $filter['is_primary'] === '0') ? 'selected' : ''; ?>>Pendamping</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <div class="btn-group w-100" role="group">
                                <button type="submit" class="btn btn-sm btn-primary"><i class="fas fa-filter me-1"></i>Filter</button>
                                <a href="<?= base_url('bonus_bulanan/monitoring_omset'); ?>" class="btn btn-sm btn-outline-secondary" title="Reset"><i class="fas fa-times"></i></a>
                            </div>
                        </div>
                    </form>
                    <div class="row mt-2">
                        <div class="col-12 text-end">
                            <div class="btn-group" role="group">
                                <a href="<?= base_url('bonus_bulanan/export_monitoring?bulan=' . $filter['bulan'] . '&tahun=' . $filter['tahun'] . (isset($filter['lapak_id']) && $filter['lapak_id'] ? '&lapak_id=' . $filter['lapak_id'] : '')); ?>" class="btn btn-sm btn-success" title="Export Excel"><i class="fas fa-file-excel me-1"></i>Export</a>
                                <a href="<?= base_url('bonus_bulanan/monitoring_lapak?bulan=' . $filter['bulan'] . '&tahun=' . $filter['tahun']); ?>" class="btn btn-sm btn-info" title="Monitoring per Lapak"><i class="fas fa-store me-1"></i>Per Lapak</a>
                                <button type="button" class="btn btn-sm btn-secondary" id="btnRefresh" title="Refresh"><i class="fas fa-sync-alt"></i></button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Statistics Cards -->
    <div class="row mb-4">
        <div class="col-xl-3 col-sm-6 mb-xl-0 mb-4">
            <div class="card">
                <div class="card-body p-3">
                    <div class="row">
                        <div class="col-8">
                            <div class="numbers">
                                <p class="text-sm mb-0 text-uppercase font-weight-bold">Total Omset</p>
                                <h5 class="font-weight-bolder text-success">Rp <?= number_format($stats->total_omset ?? 0, 0, ',', '.'); ?></h5>
                                <p class="mb-0 text-sm"><span class="text-success font-weight-bolder"><?= $stats->total_porsi ?? 0; ?></span> porsi</p>
                            </div>
                        </div>
                        <div class="col-4 text-end"><div class="icon icon-shape bg-gradient-success shadow-success text-center rounded-circle"><i class="fas fa-money-bill-wave text-lg opacity-10" aria-hidden="true"></i></div></div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-sm-6 mb-xl-0 mb-4">
            <div class="card">
                <div class="card-body p-3">
                    <div class="row">
                        <div class="col-8">
                            <div class="numbers">
                                <p class="text-sm mb-0 text-uppercase font-weight-bold">Karyawan & Lapak</p>
                                <h5 class="font-weight-bolder"><?= $stats->total_karyawan ?? 0; ?> / <?= $stats->total_lapak ?? 0; ?></h5>
                                <p class="mb-0 text-sm"><span class="text-info font-weight-bolder"><?= $stats->karyawan_dengan_omset ?? 0; ?></span> karyawan aktif</p>
                            </div>
                        </div>
                        <div class="col-4 text-end"><div class="icon icon-shape bg-gradient-primary shadow-primary text-center rounded-circle"><i class="fas fa-users text-lg opacity-10" aria-hidden="true"></i></div></div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-sm-6 mb-xl-0 mb-4">
            <div class="card">
                <div class="card-body p-3">
                    <div class="row">
                        <div class="col-8">
                            <div class="numbers">
                                <p class="text-sm mb-0 text-uppercase font-weight-bold">Mencapai Target</p>
                                <h5 class="font-weight-bolder text-success"><?= $stats->mencapai_target ?? 0; ?> <small class="text-muted">/ <?= $stats->total_karyawan ?? 0; ?></small></h5>
                                <p class="mb-0 text-sm"><span class="text-success font-weight-bolder"><?= $stats->persentase_mencapai ?? 0; ?>%</span> tercapai</p>
                            </div>
                        </div>
                        <div class="col-4 text-end"><div class="icon icon-shape bg-gradient-warning shadow-warning text-center rounded-circle"><i class="fas fa-bullseye text-lg opacity-10" aria-hidden="true"></i></div></div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-sm-6">
            <div class="card">
                <div class="card-body p-3">
                    <div class="row">
                        <div class="col-8">
                            <div class="numbers">
                                <p class="text-sm mb-0 text-uppercase font-weight-bold">Rata-rata Omset</p>
                                <h5 class="font-weight-bolder">Rp <?= number_format($stats->rata_rata_omset ?? 0, 0, ',', '.'); ?></h5>
                                <p class="mb-0 text-sm"><span class="text-info"><?= $stats->total_hari_kerja ?? 0; ?></span> total hari kerja</p>
                            </div>
                        </div>
                        <div class="col-4 text-end"><div class="icon icon-shape bg-gradient-info shadow-info text-center rounded-circle"><i class="fas fa-chart-bar text-lg opacity-10" aria-hidden="true"></i></div></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Statistics per Status Karyawan -->
    <?php if (isset($stats_per_status_karyawan) && !empty($stats_per_status_karyawan)): ?>
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header pb-0"><h6 class="mb-0"><i class="fas fa-user-tag me-2"></i>Statistik per Status Karyawan</h6></div>
                <div class="card-body pt-2">
                    <div class="row">
                        <?php foreach ($stats_per_status_karyawan as $sk_stat): 
                            $sk_class = $sk_stat->status_karyawan ?? 'tetap';
                            $sk_icon = 'user';
                            if ($sk_class == 'magang') $sk_icon = 'user-graduate';
                            elseif ($sk_class == 'kontrak') $sk_icon = 'file-signature';
                        ?>
                        <div class="col-md-4 mb-3">
                            <div class="card shadow-none border status-stat-card <?= $sk_class ?>">
                                <div class="card-body p-3">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <span class="status-karyawan-badge <?= $sk_class ?> mb-1"><i class="fas fa-<?= $sk_icon ?> me-1"></i><?= ucfirst($sk_class); ?></span>
                                            <h5 class="mb-0 mt-1"><?= $sk_stat->total_karyawan ?? 0; ?> karyawan</h5>
                                            <small class="text-muted"><?= $sk_stat->karyawan_dapat_bonus ?? 0; ?> dapat bonus</small>
                                        </div>
                                        <div class="text-end">
                                            <h6 class="text-success mb-0">Rp <?= number_format($sk_stat->total_bonus ?? 0, 0, ',', '.'); ?></h6>
                                            <small class="text-muted">total bonus</small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
    
    <!-- Statistics per Jenis Penugasan -->
    <?php if (isset($stats_per_jenis_penugasan) && !empty($stats_per_jenis_penugasan)): ?>
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header pb-0"><h6 class="mb-0"><i class="fas fa-tasks me-2"></i>Statistik per Jenis Penugasan</h6></div>
                <div class="card-body pt-2">
                    <div class="row">
                        <?php foreach ($stats_per_jenis_penugasan as $jp_stat): 
                            $jp = $jp_stat->jenis_penugasan ?? 'tetap';
                            $is_pj = isset($jp_stat->is_primary) && $jp_stat->is_primary == 1;
                        ?>
                        <div class="col-md-3 col-sm-6 mb-3">
                            <div class="card shadow-none border status-stat-card <?= $is_pj ? 'pj' : 'pendamping' ?>">
                                <div class="card-body p-3">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <span class="penugasan-badge <?= $jp ?>"><?= ucfirst($jp); ?></span>
                                        <?php if ($is_pj): ?><span class="primary-badge yes">PJ</span><?php else: ?><span class="primary-badge no">Pendamping</span><?php endif; ?>
                                    </div>
                                    <h5 class="mb-0"><?= $jp_stat->total_karyawan ?? 0; ?></h5>
                                    <small class="text-muted">karyawan</small>
                                    <div class="mt-1"><small class="text-success"><?= $jp_stat->karyawan_dapat_bonus ?? 0; ?> dapat bonus</small></div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
    
    <!-- Progress Hari Ini -->
    <?php if (isset($progress_hari_ini) && $progress_hari_ini && date('n') == $filter['bulan'] && date('Y') == $filter['tahun']): ?>
    <div class="row mb-4">
        <div class="col-12">
            <div class="card bg-gradient-dark">
                <div class="card-body p-3">
                    <div class="row align-items-center">
                        <div class="col-md-6">
                            <h6 class="text-white mb-0"><i class="fas fa-clock me-2"></i>Progress Hari Ini (<?= date('d M Y'); ?>)</h6>
                            <p class="text-white text-sm mb-0 mt-2"><strong><?= $progress_hari_ini->jumlah_karyawan ?? 0; ?></strong> karyawan di <strong><?= $progress_hari_ini->jumlah_lapak ?? 0; ?></strong> lapak sudah input omset</p>
                        </div>
                        <div class="col-md-3 text-center border-start border-end border-white border-opacity-25">
                            <h4 class="text-white mb-0">Rp <?= number_format($progress_hari_ini->total_omset ?? 0, 0, ',', '.'); ?></h4>
                            <small class="text-white opacity-8">total omset hari ini</small>
                        </div>
                        <div class="col-md-3 text-end">
                            <h5 class="text-white mb-0"><?= number_format($progress_hari_ini->total_porsi ?? 0, 0, ',', '.'); ?> porsi</h5>
                            <small class="text-white opacity-8">rata-rata: Rp <?= number_format($progress_hari_ini->rata_rata ?? 0, 0, ',', '.'); ?></small>
                        </div>
                    </div>
                    <?php if (!empty($progress_hari_ini->breakdown_lapak)): ?>
                    <hr class="horizontal light my-3">
                    <div class="row">
                        <?php foreach (array_slice($progress_hari_ini->breakdown_lapak, 0, 4) as $bl): ?>
                        <div class="col-md-3 col-6">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="text-white text-sm"><?= htmlspecialchars($bl->nama_lapak ?? '-'); ?></span>
                                <span class="text-success text-sm font-weight-bold">Rp <?= number_format($bl->omset ?? 0, 0, ',', '.'); ?></span>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
    
    <div class="row">
        <!-- Chart Omset -->
        <div class="col-lg-8 mb-4">
            <div class="card h-100">
                <div class="card-header pb-0 d-flex justify-content-between align-items-center">
                    <h6><i class="fas fa-chart-area me-2"></i>Grafik Omset</h6>
                    <ul class="nav nav-pills nav-pills-custom" id="chartTabs" role="tablist">
                        <li class="nav-item" role="presentation"><button class="nav-link active" id="chart-harian-tab" data-bs-toggle="pill" data-bs-target="#chart-harian" type="button" role="tab">Harian</button></li>
                        <li class="nav-item" role="presentation"><button class="nav-link" id="chart-lapak-tab" data-bs-toggle="pill" data-bs-target="#chart-lapak" type="button" role="tab">Per Lapak</button></li>
                    </ul>
                </div>
                <div class="card-body">
                    <div class="tab-content" id="chartTabsContent">
                        <div class="tab-pane fade show active" id="chart-harian" role="tabpanel"><div style="height: 280px;"><canvas id="chartOmsetHarian"></canvas></div></div>
                        <div class="tab-pane fade" id="chart-lapak" role="tabpanel"><div style="height: 280px;"><canvas id="chartOmsetLapak"></canvas></div></div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Top Performers & Top Lapak -->
        <div class="col-lg-4 mb-4">
            <div class="card h-100">
                <div class="card-header pb-0">
                    <ul class="nav nav-pills nav-pills-custom nav-fill" id="topTabs" role="tablist">
                        <li class="nav-item" role="presentation"><button class="nav-link active" id="top-karyawan-tab" data-bs-toggle="pill" data-bs-target="#top-karyawan" type="button" role="tab"><i class="fas fa-trophy text-warning me-1"></i>Top Karyawan</button></li>
                        <li class="nav-item" role="presentation"><button class="nav-link" id="top-lapak-tab" data-bs-toggle="pill" data-bs-target="#top-lapak" type="button" role="tab"><i class="fas fa-store text-info me-1"></i>Top Lapak</button></li>
                    </ul>
                </div>
                <div class="card-body pt-2 pb-2">
                    <div class="tab-content" id="topTabsContent">
                        <!-- Top Karyawan -->
                        <div class="tab-pane fade show active" id="top-karyawan" role="tabpanel">
                            <?php if (!empty($top_performers)): ?>
                            <ul class="list-group list-group-flush">
                                <?php $rank = 1; foreach ($top_performers as $tp): ?>
                                <li class="list-group-item d-flex justify-content-between align-items-center px-0 py-2">
                                    <div class="d-flex align-items-center">
                                        <span class="me-2">
                                            <?php if ($rank == 1): ?><span class="badge bg-warning text-dark">🥇</span>
                                            <?php elseif ($rank == 2): ?><span class="badge bg-secondary">🥈</span>
                                            <?php elseif ($rank == 3): ?><span class="badge" style="background: #CD7F32;">🥉</span>
                                            <?php else: ?><span class="badge bg-light text-dark"><?= $rank; ?></span><?php endif; ?>
                                        </span>
                                        <div>
                                            <h6 class="mb-0 text-sm"><?= htmlspecialchars($tp->nama_karyawan ?? ''); ?><?php if (isset($tp->is_primary) && $tp->is_primary == 1): ?> <span class="primary-badge yes">PJ</span><?php endif; ?></h6>
                                            <small class="text-muted"><?= $tp->nik ?? ''; ?><?php if (isset($tp->status_karyawan) && $tp->status_karyawan != 'tetap'): ?> <span class="status-karyawan-badge <?= $tp->status_karyawan ?> ms-1"><?= ucfirst($tp->status_karyawan); ?></span><?php endif; ?><?php if (!empty($tp->nama_lapak)): ?> • <span class="text-info"><?= htmlspecialchars($tp->nama_lapak); ?></span><?php endif; ?></small>
                                        </div>
                                    </div>
                                    <span class="text-success font-weight-bold text-sm">Rp <?= number_format($tp->total_omset_bulanan ?? 0, 0, ',', '.'); ?></span>
                                </li>
                                <?php $rank++; endforeach; ?>
                            </ul>
                            <?php else: ?>
                            <div class="text-center py-4"><i class="fas fa-inbox fa-2x text-muted mb-2"></i><p class="text-muted mb-0">Belum ada data</p></div>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Top Lapak -->
                        <div class="tab-pane fade" id="top-lapak" role="tabpanel">
                            <?php if (!empty($top_lapak)): ?>
                            <ul class="list-group list-group-flush">
                                <?php $rank = 1; foreach ($top_lapak as $tl): ?>
                                <li class="list-group-item d-flex justify-content-between align-items-center px-0 py-2">
                                    <div class="d-flex align-items-center">
                                        <span class="me-2">
                                            <?php if ($rank == 1): ?><span class="badge bg-warning text-dark">🏆</span>
                                            <?php elseif ($rank == 2): ?><span class="badge bg-secondary">2</span>
                                            <?php elseif ($rank == 3): ?><span class="badge" style="background: #CD7F32; color: white;">3</span>
                                            <?php else: ?><span class="badge bg-light text-dark"><?= $rank; ?></span><?php endif; ?>
                                        </span>
                                        <div>
                                            <h6 class="mb-0 text-sm"><?= htmlspecialchars($tl->nama_lapak ?? ''); ?></h6>
                                            <small class="text-muted"><?= $tl->kode_lapak ?? ''; ?> • <span class="badge badge-lapak bg-<?= ($tl->jenis_lokasi ?? '') == 'tetap' ? 'primary' : 'info'; ?>"><?= ucfirst(str_replace('_', ' ', $tl->jenis_lokasi ?? '-')); ?></span> • <?= $tl->jumlah_karyawan ?? 0; ?> org</small>
                                        </div>
                                    </div>
                                    <div class="text-end">
                                        <span class="text-success font-weight-bold text-sm d-block">Rp <?= number_format($tl->total_omset ?? 0, 0, ',', '.'); ?></span>
                                        <small class="text-muted"><?= number_format($tl->total_porsi ?? 0, 0, ',', '.'); ?> porsi</small>
                                    </div>
                                </li>
                                <?php $rank++; endforeach; ?>
                            </ul>
                            <div class="text-center mt-2"><a href="<?= base_url('bonus_bulanan/monitoring_lapak?bulan=' . $filter['bulan'] . '&tahun=' . $filter['tahun']); ?>" class="btn btn-sm btn-outline-info">Lihat Semua Lapak <i class="fas fa-arrow-right ms-1"></i></a></div>
                            <?php else: ?>
                            <div class="text-center py-4"><i class="fas fa-store fa-2x text-muted mb-2"></i><p class="text-muted mb-0">Belum ada data lapak</p></div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Target Reference -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header pb-0 d-flex justify-content-between align-items-center">
                    <h6><i class="fas fa-bullseye me-2"></i>Referensi Target Bonus</h6>
                    <a href="<?= base_url('target_bonus'); ?>" class="btn btn-sm btn-outline-primary"><i class="fas fa-cog me-1"></i>Kelola Target</a>
                </div>
                <div class="card-body pt-0">
                    <div class="row">
                        <?php if (!empty($target_bonus_list)): ?>
                        <?php foreach ($target_bonus_list as $tb): ?>
                        <div class="col-xl-2 col-lg-3 col-md-4 col-sm-6 mb-3">
                            <div class="card card-body border shadow-none p-2 card-lapak">
                                <h6 class="text-primary mb-1 text-sm"><?= htmlspecialchars($tb->nama_target); ?></h6>
                                <p class="text-xs mb-1">Min: <strong>Rp <?= number_format($tb->omset_min, 0, ',', '.'); ?></strong><?php if ($tb->omset_max): ?><br>Max: <strong>Rp <?= number_format($tb->omset_max, 0, ',', '.'); ?></strong><?php endif; ?></p>
                                <p class="text-success font-weight-bold mb-0 text-sm">Bonus: Rp <?= number_format($tb->bonus, 0, ',', '.'); ?></p>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        <?php else: ?>
                        <div class="col-12"><div class="alert alert-info mb-0"><i class="fas fa-info-circle me-2"></i>Belum ada target bonus yang dikonfigurasi. <a href="<?= base_url('target_bonus/tambah'); ?>">Tambah target bonus</a></div></div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Data Table -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header pb-0 d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="mb-0"><i class="fas fa-table me-2"></i>Data Omset Karyawan</h6>
                        <small class="text-muted">Total: <?= count($monitoring_data ?? []); ?> karyawan<?php if (!empty($filter['lapak_id'])): ?> • Filter: Lapak tertentu<?php endif; ?><?php if (!empty($filter['status_karyawan'])): ?> • Status: <?= ucfirst($filter['status_karyawan']); ?><?php endif; ?></small>
                    </div>
                    <small class="text-muted" id="lastUpdate">Update: <?= date('H:i:s'); ?></small>
                </div>
                <div class="card-body px-0 pt-0 pb-2">
                    <div class="table-responsive p-0">
                        <table class="table align-items-center mb-0" id="tableMonitoring">
                            <thead>
                                <tr>
                                    <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-3">No</th>
                                    <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Karyawan</th>
                                    <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Lapak</th>
                                    <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 text-center">Hari</th>
                                    <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 text-end">Omset</th>
                                    <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 text-end">Rata2</th>
                                    <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Progress</th>
                                    <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Status</th>
                                    <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 text-end">Bonus</th>
                                    <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($monitoring_data)): ?>
                                <?php $no = 1; foreach ($monitoring_data as $data): 
                                    $rata_rata = $data->total_hari_kerja > 0 ? $data->total_omset / $data->total_hari_kerja : 0;
                                    $progress_persen = isset($data->persentase_target) ? $data->persentase_target : 0;
                                    $progress_class = 'bg-danger';
                                    if ($progress_persen >= 100) $progress_class = 'bg-success';
                                    elseif ($progress_persen >= 75) $progress_class = 'bg-info';
                                    elseif ($progress_persen >= 50) $progress_class = 'bg-warning';
                                    
                                    $bonus_status_class = 'secondary'; $bonus_status_text = 'Belum';
                                    if (isset($data->bonus_status)) {
                                        switch ($data->bonus_status) {
                                            case 'pending': $bonus_status_class = 'warning'; $bonus_status_text = 'Pending'; break;
                                            case 'paid': $bonus_status_class = 'success'; $bonus_status_text = 'Paid'; break;
                                            case 'cancelled': $bonus_status_class = 'danger'; $bonus_status_text = 'Batal'; break;
                                        }
                                    }
                                    
                                    $avatar_class = 'bg-gradient-primary';
                                    if (isset($data->status_karyawan)) {
                                        if ($data->status_karyawan == 'magang') $avatar_class = 'bg-gradient-info';
                                        elseif ($data->status_karyawan == 'kontrak') $avatar_class = 'bg-gradient-purple';
                                    }
                                ?>
                                <tr>
                                    <td class="ps-3"><span class="text-secondary text-xs font-weight-bold"><?= $no++; ?></span></td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="avatar-wrapper me-2">
                                                <?php if (!empty($data->foto_karyawan) && file_exists(FCPATH . 'uploads/karyawan/' . $data->foto_karyawan)): ?>
                                                <img src="<?= base_url('uploads/karyawan/' . $data->foto_karyawan); ?>" alt="<?= htmlspecialchars($data->nama_karyawan); ?>" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                                <div class="avatar-initials <?= $avatar_class ?> text-white" style="display: none;"><?= strtoupper(substr($data->nama_karyawan ?? 'X', 0, 1)); ?></div>
                                                <?php else: ?>
                                                <div class="avatar-initials <?= $avatar_class ?> text-white"><?= strtoupper(substr($data->nama_karyawan ?? 'X', 0, 1)); ?></div>
                                                <?php endif; ?>
                                                <?php if (isset($data->is_primary) && $data->is_primary == 1): ?><span class="avatar-status-indicator primary" title="PJ">★</span>
                                                <?php elseif (isset($data->status_karyawan) && $data->status_karyawan == 'magang'): ?><span class="avatar-status-indicator magang" title="Magang">M</span>
                                                <?php elseif (isset($data->status_karyawan) && $data->status_karyawan == 'kontrak'): ?><span class="avatar-status-indicator kontrak" title="Kontrak">K</span><?php endif; ?>
                                            </div>
                                            <div>
                                                <h6 class="mb-0 text-sm"><?= htmlspecialchars($data->nama_karyawan ?? '-'); ?><?php if (isset($data->is_primary) && $data->is_primary == 1): ?> <span class="primary-badge yes">PJ</span><?php endif; ?></h6>
                                                <p class="text-xs text-secondary mb-0"><?= $data->nik ?? '-'; ?><?php if (isset($data->status_karyawan) && $data->status_karyawan != 'tetap'): ?> <span class="status-karyawan-badge <?= $data->status_karyawan ?> ms-1"><?= ucfirst($data->status_karyawan); ?></span><?php endif; ?></p>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <?php if (!empty($data->nama_lapak)): ?>
                                        <div>
                                            <span class="text-sm font-weight-bold"><?= htmlspecialchars($data->nama_lapak); ?></span><br>
                                            <span class="badge badge-lapak bg-<?= ($data->jenis_lokasi ?? '') == 'tetap' ? 'primary' : 'info'; ?>"><?= $data->kode_lapak ?? '-'; ?></span>
                                            <?php if (isset($data->jenis_penugasan) && $data->jenis_penugasan): ?><span class="penugasan-badge <?= $data->jenis_penugasan ?> ms-1"><?= ucfirst($data->jenis_penugasan); ?></span><?php endif; ?>
                                        </div>
                                        <?php else: ?><span class="text-muted text-xs">Belum ditugaskan</span><?php endif; ?>
                                    </td>
                                    <td class="text-center"><span class="text-secondary text-xs font-weight-bold"><?= $data->total_hari_kerja ?? 0; ?></span></td>
                                    <td class="text-end"><span class="text-dark text-sm font-weight-bold">Rp <?= number_format($data->total_omset ?? 0, 0, ',', '.'); ?></span></td>
                                    <td class="text-end"><span class="text-secondary text-xs">Rp <?= number_format($rata_rata, 0, ',', '.'); ?></span></td>
                                    <td><div class="progress-wrapper"><span class="text-xs font-weight-bold"><?= min(round($progress_persen), 100); ?>%</span><div class="progress"><div class="progress-bar <?= $progress_class; ?>" role="progressbar" style="width: <?= min($progress_persen, 100); ?>%"></div></div></div></td>
                                    <td><?php if (!empty($data->target_tercapai) && $data->target_tercapai): ?><span class="badge bg-success" title="Target: <?= $data->nama_target ?? ''; ?>"><?= $data->nama_target ?? 'Tercapai'; ?></span><?php else: ?><span class="badge bg-<?= $bonus_status_class; ?>"><?= $bonus_status_text; ?></span><?php endif; ?></td>
                                    <td class="text-end"><?php if (!empty($data->estimasi_bonus) && $data->estimasi_bonus > 0): ?><span class="text-success text-sm font-weight-bold">Rp <?= number_format($data->estimasi_bonus, 0, ',', '.'); ?></span><?php else: ?><span class="text-muted">-</span><?php endif; ?></td>
                                    <td class="text-center">
                                        <div class="btn-group" role="group">
                                            <a href="<?= base_url('bonus_bulanan/monitoring_detail/' . $data->karyawan_id . '?bulan=' . $filter['bulan'] . '&tahun=' . $filter['tahun']); ?>" class="btn btn-link text-info p-0 mb-0 me-2" title="Lihat Detail"><i class="fas fa-eye"></i></a>
                                            <?php if (!empty($data->lapak_id)): ?><a href="<?= base_url('bonus_bulanan/detail_lapak/' . $data->lapak_id . '?bulan=' . $filter['bulan'] . '&tahun=' . $filter['tahun']); ?>" class="btn btn-link text-primary p-0 mb-0" title="Lihat Lapak"><i class="fas fa-store"></i></a><?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                <?php else: ?>
                                <tr><td colspan="10" class="text-center py-4"><i class="fas fa-inbox fa-2x text-muted mb-2 d-block"></i><p class="text-muted mb-0">Tidak ada data omset untuk periode ini</p><small class="text-muted">Pastikan sudah ada data kehadiran atau omset lapak</small></td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
</div>

<!-- Chart.js Library -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<!-- External JavaScript -->
<script src="<?= base_url('assets/js/custom/bonus_bulanan/monitoring_omset.js') ?>"></script>

<!-- Configuration Script -->
<?php 
$chart_data_safe = isset($chart_data) && is_array($chart_data) ? $chart_data : [];
$chart_per_lapak_safe = isset($chart_per_lapak) && is_array($chart_per_lapak) ? $chart_per_lapak : [];
$is_current_period = (date('n') == $filter['bulan'] && date('Y') == $filter['tahun']);
?>
<script>
if (typeof setMonitoringConfig === 'function') {
    setMonitoringConfig({
        baseUrl: <?= json_encode(base_url()) ?>,
        chartDataHarian: <?= json_encode($chart_data_safe) ?>,
        chartDataLapak: <?= json_encode($chart_per_lapak_safe) ?>,
        isCurrentPeriod: <?= $is_current_period ? 'true' : 'false' ?>,
        filterBulan: <?= json_encode($filter['bulan']) ?>,
        filterTahun: <?= json_encode($filter['tahun']) ?>
    });
}
</script>