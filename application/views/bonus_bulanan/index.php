<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<!-- ============================================
     FILE: application/views/bonus_bulanan/index.php
     VERSION: 2.2 - External CSS & JS
     ============================================ -->

<!-- External CSS -->
<link rel="stylesheet" href="<?= base_url('assets/css/custom/bonus_bulanan/index.css') ?>">

<!-- Main content -->
<div class="col-sm-6 text-right">
    <a href="<?= base_url('bonus_bulanan/proses'); ?>" class="btn btn-success btn-sm"><i class="fas fa-plus mr-1"></i>Proses Bonus</a>
    <a href="<?= base_url('bonus_bulanan/monitoring_omset'); ?>" class="btn btn-outline-primary btn-sm"><i class="fas fa-chart-line mr-1"></i>Monitoring Omset</a>
    <a href="<?= base_url('bonus_bulanan/monitoring_lapak'); ?>" class="btn btn-outline-info btn-sm"><i class="fas fa-store mr-1"></i>Monitoring Lapak</a>
    <a href="<?= base_url('bonus_bulanan/monitoring_bensin'); ?>" class="btn btn-outline-warning btn-sm"><i class="fas fa-gas-pump mr-1"></i>Monitoring BBM</a>
</div>

<section class="content">
    <div class="container-fluid">
        
        <!-- CSRF Token -->
        <input type="hidden" id="csrf_name" value="<?= $this->security->get_csrf_token_name(); ?>">
        <input type="hidden" id="csrf_hash" value="<?= $this->security->get_csrf_hash(); ?>">
        
        <!-- Flash Messages -->
        <?php if ($this->session->flashdata('success')): ?>
        <div class="alert alert-success alert-dismissible">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            <i class="fas fa-check-circle mr-1"></i><?= $this->session->flashdata('success'); ?>
        </div>
        <?php endif; ?>
        <?php if ($this->session->flashdata('error')): ?>
        <div class="alert alert-danger alert-dismissible">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            <i class="fas fa-exclamation-circle mr-1"></i><?= $this->session->flashdata('error'); ?>
        </div>
        <?php endif; ?>
        <?php if ($this->session->flashdata('warning')): ?>
        <div class="alert alert-warning alert-dismissible">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            <i class="fas fa-exclamation-triangle mr-1"></i><?= $this->session->flashdata('warning'); ?>
        </div>
        <?php endif; ?>
        
        <!-- Statistics -->
        <?php if (isset($stats)): ?>
        <div class="row">
            <div class="col-lg-3 col-6">
                <div class="small-box bg-info">
                    <div class="inner">
                        <h3><?= number_format($stats->total_karyawan ?? 0); ?></h3>
                        <p>Total Karyawan</p>
                    </div>
                    <div class="icon"><i class="fas fa-users"></i></div>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="small-box bg-success">
                    <div class="inner">
                        <h3><?= number_format($stats->karyawan_dapat_bonus ?? 0); ?></h3>
                        <p>Dapat Bonus (<?= $stats->persentase_dapat_bonus ?? 0; ?>%)</p>
                    </div>
                    <div class="icon"><i class="fas fa-trophy"></i></div>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="small-box bg-warning">
                    <div class="inner">
                        <h3 style="font-size:1.2rem;">Rp <?= number_format($stats->total_bonus ?? 0, 0, ',', '.'); ?></h3>
                        <p>Total Bonus</p>
                    </div>
                    <div class="icon"><i class="fas fa-money-bill-wave"></i></div>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="small-box bg-primary">
                    <div class="inner">
                        <p class="mb-2">Status Pembayaran</p>
                        <div>
                            <span class="badge badge-warning mr-1"><?= $stats->pending_count ?? 0; ?> Pending</span>
                            <span class="badge badge-success mr-1"><?= $stats->paid_count ?? 0; ?> Paid</span>
                            <span class="badge badge-danger"><?= $stats->cancelled_count ?? 0; ?> Cancel</span>
                        </div>
                    </div>
                    <div class="icon"><i class="fas fa-chart-pie"></i></div>
                </div>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Statistik per Status Karyawan -->
        <?php if (isset($stats_per_status_karyawan) && !empty($stats_per_status_karyawan)): ?>
        <div class="card status-stats-card">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-user-friends mr-2"></i>Statistik per Status Karyawan</h3>
                <div class="card-tools"><button type="button" class="btn btn-tool" data-card-widget="collapse"><i class="fas fa-minus"></i></button></div>
            </div>
            <div class="card-body">
                <div class="row">
                    <?php foreach ($stats_per_status_karyawan as $sk_stat): ?>
                    <div class="col-lg-4 col-md-6 col-sm-12 mb-3">
                        <div class="card h-100 border-0 shadow-sm">
                            <div class="card-body py-3">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="status-karyawan-badge <?= $sk_stat->status_karyawan ?? ''; ?>"><?= ucfirst($sk_stat->status_karyawan ?? 'Lainnya'); ?></span>
                                    <span class="badge badge-light"><?= $sk_stat->total_karyawan ?? 0; ?> orang</span>
                                </div>
                                <div class="row text-center">
                                    <div class="col-6 border-right">
                                        <div class="text-muted small">Dapat Bonus</div>
                                        <div class="font-weight-bold text-success"><?= $sk_stat->karyawan_dapat_bonus ?? 0; ?></div>
                                    </div>
                                    <div class="col-6">
                                        <div class="text-muted small">Tidak Dapat</div>
                                        <div class="font-weight-bold text-danger"><?= ($sk_stat->total_karyawan ?? 0) - ($sk_stat->karyawan_dapat_bonus ?? 0); ?></div>
                                    </div>
                                </div>
                                <hr class="my-2">
                                <div class="d-flex justify-content-between">
                                    <span class="text-muted small">Total Bonus:</span>
                                    <span class="font-weight-bold text-success">Rp <?= number_format($sk_stat->total_bonus ?? 0, 0, ',', '.'); ?></span>
                                </div>
                                <div class="d-flex justify-content-between">
                                    <span class="text-muted small">Total Omset:</span>
                                    <span class="font-weight-bold">Rp <?= number_format($sk_stat->total_omset ?? 0, 0, ',', '.'); ?></span>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Statistik per Jenis Penugasan -->
        <?php if (isset($stats_per_jenis_penugasan) && !empty($stats_per_jenis_penugasan)): ?>
        <div class="card penugasan-stats-card">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-user-tag mr-2"></i>Statistik per Jenis Penugasan</h3>
                <div class="card-tools"><button type="button" class="btn btn-tool" data-card-widget="collapse"><i class="fas fa-minus"></i></button></div>
            </div>
            <div class="card-body">
                <div class="row">
                    <?php foreach ($stats_per_jenis_penugasan as $jp_stat): ?>
                    <div class="col-lg-3 col-md-4 col-sm-6 mb-3">
                        <div class="card h-100 border-0 shadow-sm">
                            <div class="card-body py-3">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="penugasan-badge <?= $jp_stat->jenis_penugasan ?? 'tidak_ada_penugasan'; ?>"><?= ucfirst(str_replace('_', ' ', $jp_stat->jenis_penugasan ?? 'Tidak Ada')); ?></span>
                                    <?php if (isset($jp_stat->is_primary) && $jp_stat->is_primary == 1): ?><span class="primary-badge yes">PJ</span><?php endif; ?>
                                </div>
                                <div class="row text-center">
                                    <div class="col-6 border-right">
                                        <div class="text-muted small">Karyawan</div>
                                        <div class="font-weight-bold"><?= $jp_stat->total_karyawan ?? 0; ?></div>
                                    </div>
                                    <div class="col-6">
                                        <div class="text-muted small">Dapat Bonus</div>
                                        <div class="font-weight-bold text-success"><?= $jp_stat->karyawan_dapat_bonus ?? 0; ?></div>
                                    </div>
                                </div>
                                <hr class="my-2">
                                <div class="d-flex justify-content-between">
                                    <span class="text-muted small">Total Bonus:</span>
                                    <span class="font-weight-bold text-success">Rp <?= number_format($jp_stat->total_bonus ?? 0, 0, ',', '.'); ?></span>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Statistik per Lapak -->
        <?php if (isset($stats_per_lapak) && !empty($stats_per_lapak)): ?>
        <div class="card">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-store mr-2"></i>Statistik Bonus per Lapak</h3>
                <div class="card-tools"><button type="button" class="btn btn-tool" data-card-widget="collapse"><i class="fas fa-minus"></i></button></div>
            </div>
            <div class="card-body">
                <div class="row">
                    <?php foreach ($stats_per_lapak as $lapak_stat): ?>
                    <div class="col-lg-3 col-md-4 col-sm-6 mb-3">
                        <div class="card h-100 border-left-primary" style="border-left: 4px solid #007bff;">
                            <div class="card-body py-2">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <h6 class="mb-0 text-truncate" title="<?= htmlspecialchars($lapak_stat->nama_lapak ?? '-'); ?>"><?= htmlspecialchars($lapak_stat->nama_lapak ?? '-'); ?></h6>
                                    <span class="lapak-badge <?= $lapak_stat->jenis_lokasi ?? ''; ?>"><?= ucfirst(str_replace('_', ' ', $lapak_stat->jenis_lokasi ?? '-')); ?></span>
                                </div>
                                <div class="row text-center">
                                    <div class="col-6 border-right">
                                        <div class="text-muted small">Karyawan</div>
                                        <div class="font-weight-bold"><?= $lapak_stat->total_karyawan ?? 0; ?></div>
                                    </div>
                                    <div class="col-6">
                                        <div class="text-muted small">Dapat Bonus</div>
                                        <div class="font-weight-bold text-success"><?= $lapak_stat->karyawan_dapat_bonus ?? 0; ?></div>
                                    </div>
                                </div>
                                <hr class="my-2">
                                <div class="d-flex justify-content-between">
                                    <span class="text-muted small">Total Bonus:</span>
                                    <span class="font-weight-bold text-success">Rp <?= number_format($lapak_stat->total_bonus ?? 0, 0, ',', '.'); ?></span>
                                </div>
                                <div class="d-flex justify-content-between">
                                    <span class="text-muted small">Total Omset:</span>
                                    <span class="font-weight-bold">Rp <?= number_format($lapak_stat->total_omset ?? 0, 0, ',', '.'); ?></span>
                                </div>
                                <?php if (isset($lapak_stat->lapak_uang_bensin) && $lapak_stat->lapak_uang_bensin > 0): ?>
                                <div class="d-flex justify-content-between">
                                    <span class="text-muted small"><i class="fas fa-gas-pump"></i> BBM:</span>
                                    <span class="font-weight-bold text-warning">Rp <?= number_format($lapak_stat->lapak_uang_bensin, 0, ',', '.'); ?></span>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Filter Card -->
        <div class="card filter-card">
            <div class="card-body py-2">
                <form method="GET" action="<?= base_url('bonus_bulanan'); ?>" id="formFilter">
                    <div class="row align-items-center">
                        <div class="col-lg-1 col-md-2 col-6 mb-2 mb-md-0">
                            <label class="small text-muted mb-1">Bulan</label>
                            <select class="form-control form-control-sm" name="bulan" id="filterBulan">
                                <?php foreach ($bulan_list as $key => $nama): ?>
                                <option value="<?= $key; ?>" <?= (isset($filter['bulan']) && $filter['bulan'] == $key) ? 'selected' : ''; ?>><?= $nama; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-lg-1 col-md-2 col-6 mb-2 mb-md-0">
                            <label class="small text-muted mb-1">Tahun</label>
                            <select class="form-control form-control-sm" name="tahun" id="filterTahun">
                                <?php foreach ($tahun_list as $thn): ?>
                                <option value="<?= $thn; ?>" <?= (isset($filter['tahun']) && $filter['tahun'] == $thn) ? 'selected' : ''; ?>><?= $thn; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-lg-2 col-md-3 col-6 mb-2 mb-md-0">
                            <label class="small text-muted mb-1">Lapak</label>
                            <select class="form-control form-control-sm" name="lapak_id" id="filterLapak">
                                <option value="">Semua Lapak</option>
                                <?php if (isset($lapak_list) && !empty($lapak_list)): ?>
                                <?php foreach ($lapak_list as $lapak): ?>
                                <option value="<?= $lapak->id; ?>" <?= (isset($filter['lapak_id']) && $filter['lapak_id'] == $lapak->id) ? 'selected' : ''; ?>><?= htmlspecialchars($lapak->nama_lapak); ?></option>
                                <?php endforeach; ?>
                                <?php endif; ?>
                            </select>
                        </div>
                        <div class="col-lg-1 col-md-2 col-6 mb-2 mb-md-0">
                            <label class="small text-muted mb-1">Penugasan</label>
                            <select class="form-control form-control-sm" name="jenis_penugasan" id="filterJenisPenugasan">
                                <option value="">Semua</option>
                                <?php if (isset($jenis_penugasan_list) && !empty($jenis_penugasan_list)): ?>
                                <?php foreach ($jenis_penugasan_list as $key => $label): ?>
                                <option value="<?= $key; ?>" <?= (isset($filter['jenis_penugasan']) && $filter['jenis_penugasan'] == $key) ? 'selected' : ''; ?>><?= $label; ?></option>
                                <?php endforeach; ?>
                                <?php endif; ?>
                            </select>
                        </div>
                        <div class="col-lg-1 col-md-2 col-6 mb-2 mb-md-0">
                            <label class="small text-muted mb-1">Primary</label>
                            <select class="form-control form-control-sm" name="is_primary" id="filterIsPrimary">
                                <option value="">Semua</option>
                                <option value="1" <?= (isset($filter['is_primary']) && $filter['is_primary'] === '1') ? 'selected' : ''; ?>>PJ (Primary)</option>
                                <option value="0" <?= (isset($filter['is_primary']) && $filter['is_primary'] === '0') ? 'selected' : ''; ?>>Pendamping</option>
                            </select>
                        </div>
                        <div class="col-lg-1 col-md-2 col-6 mb-2 mb-md-0">
                            <label class="small text-muted mb-1">Status</label>
                            <select class="form-control form-control-sm" name="status_karyawan" id="filterStatusKaryawan">
                                <option value="">Semua</option>
                                <option value="tetap" <?= (isset($filter['status_karyawan']) && $filter['status_karyawan'] == 'tetap') ? 'selected' : ''; ?>>Tetap</option>
                                <option value="kontrak" <?= (isset($filter['status_karyawan']) && $filter['status_karyawan'] == 'kontrak') ? 'selected' : ''; ?>>Kontrak</option>
                                <option value="magang" <?= (isset($filter['status_karyawan']) && $filter['status_karyawan'] == 'magang') ? 'selected' : ''; ?>>Magang</option>
                            </select>
                        </div>
                        <div class="col-lg-1 col-md-2 col-6 mb-2 mb-md-0">
                            <label class="small text-muted mb-1">Target</label>
                            <select class="form-control form-control-sm" name="target_tercapai">
                                <option value="">Semua</option>
                                <option value="1" <?= (isset($filter['target_tercapai']) && $filter['target_tercapai'] === '1') ? 'selected' : ''; ?>>Tercapai</option>
                                <option value="0" <?= (isset($filter['target_tercapai']) && $filter['target_tercapai'] === '0') ? 'selected' : ''; ?>>Tidak</option>
                            </select>
                        </div>
                        <div class="col-lg-2 col-md-3 col-6 mb-2 mb-md-0">
                            <label class="small text-muted mb-1">Cari</label>
                            <input type="text" class="form-control form-control-sm" name="search" placeholder="NIK/Nama..." value="<?= htmlspecialchars($filter['search'] ?? ''); ?>">
                        </div>
                        <div class="col-lg-2 col-md-3 col-6 mb-2 mb-md-0">
                            <label class="small text-muted mb-1">&nbsp;</label>
                            <div class="d-flex">
                                <button type="submit" class="btn btn-success btn-sm flex-grow-1 mr-1"><i class="fas fa-search"></i> Filter</button>
                                <a href="<?= base_url('bonus_bulanan'); ?>" class="btn btn-secondary btn-sm"><i class="fas fa-redo"></i></a>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Bulk Action Bar -->
        <div class="bulk-action-bar" id="bulkBar">
            <div class="info">
                <i class="fas fa-check-circle mr-2"></i>
                <strong><span id="selectedCount">0</span></strong> data dipilih
                <span class="ml-2">(Total Bonus: <span id="selectedTotal">Rp 0</span>)</span>
                <small class="ml-2 d-block d-md-inline" id="bulkStatusInfo"></small>
            </div>
            <div class="actions">
                <button type="button" class="btn btn-light btn-sm" id="btnBulkPending" disabled><i class="fas fa-clock mr-1"></i>Set Pending <span class="badge badge-dark" id="countPaid2">0</span></button>
                <button type="button" class="btn btn-light btn-sm" id="btnBulkPaid" disabled><i class="fas fa-check mr-1"></i>Set Dibayar <span class="badge badge-dark" id="countPending">0</span></button>
                <button type="button" class="btn btn-danger btn-sm" id="btnBulkCancel" disabled><i class="fas fa-times mr-1"></i>Batalkan <span class="badge badge-light" id="countActive">0</span></button>
                <button type="button" class="btn btn-outline-light btn-sm" id="btnClearSelect"><i class="fas fa-times"></i></button>
            </div>
        </div>
        
        <!-- Data Table Card -->
        <div class="card">
            <div class="card-header">
                <div class="d-flex justify-content-between align-items-center flex-wrap">
                    <div class="mb-2 mb-md-0">
                        <h3 class="card-title">Data Bonus Bulanan</h3>
                        <small class="text-muted ml-2">
                            Periode: <span class="period-badge"><?= isset($filter['bulan']) && $filter['bulan'] ? $bulan_list[$filter['bulan']] : 'Semua'; ?> <?= $filter['tahun'] ?? date('Y'); ?></span>
                            <?php if (!empty($filter['lapak_id'])): ?>
                            <span class="badge badge-info ml-1"><i class="fas fa-store mr-1"></i><?php foreach ($lapak_list as $l) { if ($l->id == $filter['lapak_id']) { echo htmlspecialchars($l->nama_lapak); break; } } ?></span>
                            <?php endif; ?>
                            <?php if (!empty($filter['jenis_penugasan'])): ?>
                            <span class="badge badge-purple ml-1"><i class="fas fa-user-tag mr-1"></i><?= ucfirst($filter['jenis_penugasan']); ?></span>
                            <?php endif; ?>
                            <?php if (!empty($filter['status_karyawan'])): ?>
                            <span class="badge badge-cyan ml-1"><i class="fas fa-user mr-1"></i><?= ucfirst($filter['status_karyawan']); ?></span>
                            <?php endif; ?>
                            <?php if (isset($filter['is_primary']) && $filter['is_primary'] !== ''): ?>
                            <span class="badge badge-primary ml-1"><?= $filter['is_primary'] == '1' ? 'PJ Only' : 'Pendamping Only'; ?></span>
                            <?php endif; ?>
                        </small>
                    </div>
                    <div class="btn-group">
                        <a href="<?= base_url('bonus_bulanan/export_excel?' . http_build_query($filter ?? [])); ?>" class="btn btn-success btn-sm"><i class="fas fa-file-excel mr-1"></i>Export Excel</a>
                        <a href="<?= base_url('bonus_bulanan/print_laporan?' . http_build_query($filter ?? [])); ?>" class="btn btn-outline-secondary btn-sm" target="_blank"><i class="fas fa-print mr-1"></i>Print</a>
                    </div>
                </div>
            </div>
            
            <?php if (!empty($bonus_list)): ?>
            <div class="card-body p-0">
                <div class="table-container">
                    <table class="table table-striped table-hover">
                        <thead>
                            <tr>
                                <th style="width:40px;"><input type="checkbox" id="checkAll"></th>
                                <th>No</th>
                                <th>Karyawan</th>
                                <th>Lapak</th>
                                <th class="text-center">Penugasan</th>
                                <th class="text-center">Periode</th>
                                <th class="text-center">Hari Kerja</th>
                                <th class="text-right">Total Omset</th>
                                <th class="text-center">Target</th>
                                <th class="text-right">Bonus</th>
                                <th class="text-center">Status</th>
                                <th class="text-center" style="width:120px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $no = 1; foreach ($bonus_list as $bonus): 
                                $avatar_class = '';
                                if (isset($bonus->status_karyawan)) {
                                    if ($bonus->status_karyawan == 'magang') $avatar_class = 'magang';
                                    elseif ($bonus->status_karyawan == 'kontrak') $avatar_class = 'kontrak';
                                    elseif (isset($bonus->is_primary) && $bonus->is_primary == 1) $avatar_class = 'primary';
                                } elseif (isset($bonus->is_primary) && $bonus->is_primary == 1) $avatar_class = 'primary';
                            ?>
                            <tr>
                                <td><input type="checkbox" class="row-check" value="<?= $bonus->id; ?>" data-status="<?= $bonus->status_pembayaran; ?>" data-nama="<?= htmlspecialchars($bonus->nama_karyawan ?? '-'); ?>" data-bonus="<?= $bonus->bonus_amount; ?>" data-lapak="<?= htmlspecialchars($bonus->nama_lapak ?? '-'); ?>"></td>
                                <td><?= $no++; ?></td>
                                <td>
                                    <div class="employee-info">
                                        <div class="employee-avatar <?= $avatar_class; ?>"><?= strtoupper(substr($bonus->nama_karyawan ?? 'K', 0, 2)); ?></div>
                                        <div class="employee-details">
                                            <div class="name">
                                                <?= htmlspecialchars($bonus->nama_karyawan ?? '-'); ?>
                                                <?php if (isset($bonus->is_primary) && $bonus->is_primary == 1): ?><span class="primary-badge yes ml-1" title="Penanggung Jawab">PJ</span><?php endif; ?>
                                                <?php if (isset($bonus->status_karyawan) && $bonus->status_karyawan != 'tetap'): ?><span class="status-karyawan-badge <?= $bonus->status_karyawan; ?> ml-1"><?= ucfirst($bonus->status_karyawan); ?></span><?php endif; ?>
                                            </div>
                                            <div class="meta"><?= htmlspecialchars($bonus->nik ?? '-'); ?> &bull; <?= htmlspecialchars($bonus->nama_divisi ?? '-'); ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <?php if (!empty($bonus->nama_lapak)): ?>
                                    <span class="lapak-badge <?= $bonus->jenis_lokasi ?? ''; ?>"><i class="fas fa-store mr-1"></i><?= htmlspecialchars($bonus->nama_lapak); ?></span>
                                    <?php if (!empty($bonus->kode_lapak)): ?><br><small class="text-muted"><?= htmlspecialchars($bonus->kode_lapak); ?></small><?php endif; ?>
                                    <?php else: ?><span class="text-muted">-</span><?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <?php if (!empty($bonus->jenis_penugasan)): ?><span class="penugasan-badge <?= $bonus->jenis_penugasan; ?>"><?= ucfirst($bonus->jenis_penugasan); ?></span>
                                    <?php else: ?><span class="penugasan-badge tidak_ada_penugasan">-</span><?php endif; ?>
                                </td>
                                <td class="text-center"><span class="badge badge-light"><?= isset($bulan_list[$bonus->bulan]) ? $bulan_list[$bonus->bulan] : $bonus->bulan; ?> <?= $bonus->tahun; ?></span></td>
                                <td class="text-center"><span class="badge badge-secondary"><?= $bonus->total_hari_kerja ?? 0; ?> hari</span></td>
                                <td class="text-right money">Rp <?= number_format($bonus->total_omset_bulanan ?? 0, 0, ',', '.'); ?></td>
                                <td class="text-center">
                                    <?php if ($bonus->target_tercapai): ?><span class="target-badge tercapai"><i class="fas fa-check"></i> <?= $bonus->nama_target ?? 'Tercapai'; ?></span>
                                    <?php else: ?><span class="target-badge tidak-tercapai"><i class="fas fa-times"></i> Tidak</span><?php endif; ?>
                                </td>
                                <td class="text-right money <?= ($bonus->bonus_amount > 0) ? 'money-positive' : ''; ?>">
                                    <?php if ($bonus->bonus_amount > 0): ?><strong>Rp <?= number_format($bonus->bonus_amount ?? 0, 0, ',', '.'); ?></strong>
                                    <?php else: ?><span class="text-muted">Rp 0</span><?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <?php
                                    $badgeClass = 'badge-warning'; $statusText = 'Pending';
                                    if ($bonus->status_pembayaran == 'paid') { $badgeClass = 'badge-success'; $statusText = 'Dibayar'; }
                                    elseif ($bonus->status_pembayaran == 'cancelled') { $badgeClass = 'badge-danger'; $statusText = 'Dibatalkan'; }
                                    ?>
                                    <span class="badge <?= $badgeClass; ?>"><?= $statusText; ?></span>
                                    <?php if ($bonus->tanggal_dibayar): ?><br><small class="text-muted"><?= date('d/m/Y', strtotime($bonus->tanggal_dibayar)); ?></small><?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <div class="btn-group-action">
                                        <a href="<?= base_url('bonus_bulanan/detail/' . $bonus->id); ?>" class="btn btn-outline-info btn-sm" title="Detail"><i class="fas fa-eye"></i></a>
                                        <?php if ($bonus->status_pembayaran == 'pending'): ?>
                                        <button type="button" class="btn btn-outline-success btn-sm btn-paid" data-id="<?= $bonus->id; ?>" data-nama="<?= htmlspecialchars($bonus->nama_karyawan ?? '-'); ?>" data-bonus="<?= $bonus->bonus_amount; ?>" data-lapak="<?= htmlspecialchars($bonus->nama_lapak ?? '-'); ?>" data-is-primary="<?= $bonus->is_primary ?? 0; ?>" data-status-karyawan="<?= $bonus->status_karyawan ?? ''; ?>" title="Set Dibayar"><i class="fas fa-check"></i></button>
                                        <button type="button" class="btn btn-outline-danger btn-sm btn-delete" data-id="<?= $bonus->id; ?>" data-nama="<?= htmlspecialchars($bonus->nama_karyawan ?? '-'); ?>" title="Hapus"><i class="fas fa-trash"></i></button>
                                        <?php endif; ?>
                                        <?php if ($bonus->status_pembayaran == 'paid'): ?>
                                        <button type="button" class="btn btn-outline-warning btn-sm btn-pending" data-id="<?= $bonus->id; ?>" data-nama="<?= htmlspecialchars($bonus->nama_karyawan ?? '-'); ?>" title="Set Pending"><i class="fas fa-undo"></i></button>
                                        <?php endif; ?>
                                        <?php if ($bonus->status_pembayaran == 'cancelled'): ?>
                                        <button type="button" class="btn btn-outline-primary btn-sm btn-restore" data-id="<?= $bonus->id; ?>" data-nama="<?= htmlspecialchars($bonus->nama_karyawan ?? '-'); ?>" title="Restore"><i class="fas fa-redo"></i></button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="card-footer">
                <div class="row align-items-center">
                    <div class="col-md-6"><small class="text-muted">Menampilkan <?= count($bonus_list); ?> data</small></div>
                    <div class="col-md-6 text-right"><strong>Total Bonus: </strong><span class="text-success font-weight-bold">Rp <?= number_format(array_sum(array_column($bonus_list, 'bonus_amount')), 0, ',', '.'); ?></span></div>
                </div>
            </div>
            <?php else: ?>
            <div class="card-body">
                <div class="empty-state">
                    <i class="fas fa-gift"></i>
                    <h5>Tidak Ada Data</h5>
                    <p>Belum ada data bonus untuk periode ini.</p>
                    <a href="<?= base_url('bonus_bulanan/proses'); ?>" class="btn btn-success btn-sm"><i class="fas fa-plus mr-1"></i>Proses Bonus Sekarang</a>
                </div>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- Target Bonus Reference -->
        <?php if (isset($target_bonus_list) && !empty($target_bonus_list)): ?>
        <div class="card">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-bullseye mr-2"></i>Referensi Target Bonus</h3>
                <div class="card-tools"><button type="button" class="btn btn-tool" data-card-widget="collapse"><i class="fas fa-minus"></i></button></div>
            </div>
            <div class="card-body p-0">
                <div class="table-container">
                    <table class="table table-sm mb-0">
                        <thead>
                            <tr><th>Level</th><th>Target Harian</th><th>Omset Minimum</th><th>Omset Maximum</th><th class="text-right">Bonus</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($target_bonus_list as $tb): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($tb->nama_target); ?></strong></td>
                                <td><?= isset($tb->target_harian) ? number_format($tb->target_harian) . ' pcs' : '-'; ?></td>
                                <td>Rp <?= number_format($tb->omset_min, 0, ',', '.'); ?></td>
                                <td><?= $tb->omset_max ? 'Rp ' . number_format($tb->omset_max, 0, ',', '.') : '<span class="text-muted">Tidak terbatas</span>'; ?></td>
                                <td class="text-right text-success"><strong>Rp <?= number_format($tb->bonus, 0, ',', '.'); ?></strong></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <?php endif; ?>
        
    </div>
</section>

<!-- Modal Set Paid -->
<div class="modal fade" id="modalPaid" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header bg-success">
                <h5 class="modal-title"><i class="fas fa-check-circle mr-2"></i>Konfirmasi Pembayaran</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <p>Tandai bonus sudah dibayar:</p>
                <div class="info-box-modal">
                    <div class="row-item"><span>Karyawan</span><strong id="paidNama">-</strong></div>
                    <div class="row-item"><span>Lapak</span><strong id="paidLapak">-</strong></div>
                    <div class="row-item"><span>Status</span><strong id="paidStatus">-</strong></div>
                    <div class="row-item"><span>Bonus</span><strong class="text-success" id="paidBonus">Rp 0</strong></div>
                </div>
                <div class="form-group mt-3">
                    <label>Tanggal Dibayar</label>
                    <input type="date" class="form-control" id="paidTanggal" value="<?= date('Y-m-d'); ?>">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal"><i class="fas fa-times mr-1"></i>Batal</button>
                <button type="button" class="btn btn-success" id="btnConfirmPaid"><i class="fas fa-check mr-1"></i>Ya, Sudah Dibayar</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Delete -->
<div class="modal fade" id="modalDelete" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header bg-danger">
                <h5 class="modal-title"><i class="fas fa-trash mr-2"></i>Konfirmasi Hapus</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <p>Yakin ingin menghapus data bonus untuk <strong id="deleteNama">-</strong>?</p>
                <p class="text-danger small mb-0"><i class="fas fa-exclamation-triangle mr-1"></i>Tindakan ini tidak dapat dibatalkan!</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal"><i class="fas fa-times mr-1"></i>Batal</button>
                <button type="button" class="btn btn-danger" id="btnConfirmDelete"><i class="fas fa-trash mr-1"></i>Ya, Hapus</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Pending -->
<div class="modal fade" id="modalPending" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header bg-warning">
                <h5 class="modal-title"><i class="fas fa-clock mr-2"></i>Konfirmasi Set Pending</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <p>Ubah status bonus untuk <strong id="pendingNama">-</strong> menjadi PENDING?</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal"><i class="fas fa-times mr-1"></i>Batal</button>
                <button type="button" class="btn btn-warning" id="btnConfirmPending"><i class="fas fa-clock mr-1"></i>Ya, Set Pending</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Batch Paid -->
<div class="modal fade" id="modalBatchPaid" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header bg-success">
                <h5 class="modal-title"><i class="fas fa-check-circle mr-2"></i>Pembayaran Batch</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <p>Tandai <strong id="batchPaidCount">0</strong> data bonus sebagai DIBAYAR?</p>
                <div class="form-group">
                    <label>Tanggal Dibayar</label>
                    <input type="date" class="form-control" id="batchPaidTanggal" value="<?= date('Y-m-d'); ?>">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal"><i class="fas fa-times mr-1"></i>Batal</button>
                <button type="button" class="btn btn-success" id="btnConfirmBatchPaid"><i class="fas fa-check mr-1"></i>Ya, Set Dibayar</button>
            </div>
        </div>
    </div>
</div>

<!-- External JavaScript -->
<script src="<?= base_url('assets/js/custom/bonus_bulanan/index.js') ?>"></script>

<!-- Configuration Script -->
<script>
if (typeof setBonusConfig === 'function') {
    setBonusConfig({
        baseUrl: <?= json_encode(base_url()) ?>,
        csrfName: <?= json_encode($this->security->get_csrf_token_name()) ?>,
        csrfHash: <?= json_encode($this->security->get_csrf_hash()) ?>
    });
}
</script>