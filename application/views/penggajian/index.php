<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<?php
/**
 * Penggajian Index View v3.7
 * Updated: 25 Desember 2025
 * - FIXED: jQuery is not defined error
 * - Integrated fuel rounding feature (bensin_slip vs bensin_asli)
 * - Shows rounding method per lapak
 * - Displays fuel comparison in statistics
 */
?>

<!-- Link CSS External -->
<link rel="stylesheet" href="<?= base_url('assets/css/custom/penggajian/index.css'); ?>">

<!-- Content Header (Page header) -->
<section class="content-header">
    <div class="container-fluid">
        <div class="row mb-2">
            <div class="col-sm-6">
                <h1><i class="fas fa-money-check-alt mr-2"></i>Data Penggajian</h1>
            </div>
            <div class="col-sm-6 text-right">
                <a href="<?= base_url('penggajian/proses'); ?>" class="btn btn-primary btn-sm">
                    <i class="fas fa-calculator mr-1"></i>Proses Gaji
                </a>
                <a href="<?= base_url('penggajian/approval'); ?>" class="btn btn-outline-warning btn-sm">
                    <i class="fas fa-check-double mr-1"></i>Approval
                </a>
                <a href="<?= base_url('penggajian/laporan_lapak'); ?>" class="btn btn-outline-info btn-sm">
                    <i class="fas fa-store mr-1"></i>Laporan Lapak
                </a>
                <a href="<?= base_url('penggajian/riwayat_pengiriman'); ?>" class="btn btn-outline-success btn-sm">
                    <i class="fab fa-whatsapp mr-1"></i>Riwayat WA
                </a>
            </div>
        </div>
    </div>
</section>

<!-- Main content -->
<section class="content">
    <div class="container-fluid">
        
        <!-- CSRF Token -->
        <input type="hidden" id="csrf_name" value="<?= $this->security->get_csrf_token_name(); ?>">
        <input type="hidden" id="csrf_hash" value="<?= $this->security->get_csrf_hash(); ?>">
        <input type="hidden" name="<?= $this->security->get_csrf_token_name() ?>" value="<?= $this->security->get_csrf_hash() ?>" id="csrf_token">
        
        <!-- Flash Messages -->
        <?php if ($this->session->flashdata('success')): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            <i class="fas fa-check-circle mr-1"></i><?= $this->session->flashdata('success'); ?>
        </div>
        <?php endif; ?>
        <?php if ($this->session->flashdata('error')): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            <i class="fas fa-exclamation-circle mr-1"></i><?= $this->session->flashdata('error'); ?>
        </div>
        <?php endif; ?>
        
        <!-- Statistics Cards -->
        <?php if (isset($statistik)): ?>
        <div class="row">
            <div class="col-lg-3 col-6">
                <div class="small-box bg-info">
                    <div class="inner">
                        <h3><?= number_format($statistik->total_karyawan ?? 0); ?></h3>
                        <p>Total Karyawan</p>
                    </div>
                    <div class="icon"><i class="fas fa-users"></i></div>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="small-box bg-success">
                    <div class="inner">
                        <h3 class="gaji-total">Rp <?= number_format($statistik->total_gaji_bersih ?? 0, 0, ',', '.'); ?></h3>
                        <p>Total Gaji Bersih</p>
                    </div>
                    <div class="icon"><i class="fas fa-money-bill-wave"></i></div>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="small-box bg-warning">
                    <div class="inner">
                        <h3 class="gaji-total">Rp <?= number_format(($statistik->total_bonus ?? 0) + ($statistik->total_bonus_tidak_libur ?? 0), 0, ',', '.'); ?></h3>
                        <p>Total Bonus + Tdk Libur</p>
                    </div>
                    <div class="icon"><i class="fas fa-gift"></i></div>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="small-box bg-primary">
                    <div class="inner">
                        <p class="mb-2">Status Penggajian</p>
                        <div>
                            <span class="badge badge-secondary mr-1"><?= $statistik->draft_count ?? 0; ?> Draft</span>
                            <span class="badge badge-warning mr-1"><?= $statistik->approved_count ?? 0; ?> Approved</span>
                            <span class="badge badge-success mr-1"><?= $statistik->paid_count ?? 0; ?> Paid</span>
                            <span class="badge badge-info"><?= $statistik->sent_count ?? 0; ?> Sent</span>
                        </div>
                    </div>
                    <div class="icon"><i class="fas fa-chart-pie"></i></div>
                </div>
            </div>
        </div>
        
        <!-- Ringkasan Komponen Gaji -->
        <div class="row">
            <div class="col-lg-3 col-6">
                <div class="info-box bg-light">
                    <span class="info-box-icon bg-danger"><i class="fas fa-minus-circle"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">Total Potongan</span>
                        <span class="info-box-number">Rp <?= number_format($statistik->total_potongan ?? 0, 0, ',', '.'); ?></span>
                        <small class="text-muted">
                            Libur: <?= number_format($statistik->total_potongan_libur ?? 0, 0, ',', '.'); ?> |
                            Alpha: <?= number_format($statistik->total_potongan_alpha ?? 0, 0, ',', '.'); ?>
                        </small>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="info-box bg-light info-box-fuel">
                    <span class="info-box-icon bg-info"><i class="fas fa-gas-pump"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">Total Uang Bensin <small class="text-info">(Dibulatkan)</small></span>
                        <span class="info-box-number">Rp <?= number_format($statistik->total_uang_bensin ?? 0, 0, ',', '.'); ?></span>
                        <?php if (isset($statistik->total_bensin_asli) && $statistik->total_bensin_asli > 0): ?>
                        <small class="fuel-comparison">
                            <span class="text-muted">Asli: <?= number_format($statistik->total_bensin_asli, 0, ',', '.'); ?></span>
                            <?php 
                            $selisih_bensin = ($statistik->total_uang_bensin ?? 0) - ($statistik->total_bensin_asli ?? 0);
                            if ($selisih_bensin > 0): ?>
                            <span class="text-success ml-1">+<?= number_format($selisih_bensin, 0, ',', '.'); ?></span>
                            <?php elseif ($selisih_bensin < 0): ?>
                            <span class="text-danger ml-1"><?= number_format($selisih_bensin, 0, ',', '.'); ?></span>
                            <?php endif; ?>
                        </small>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="info-box bg-light">
                    <span class="info-box-icon bg-success"><i class="fas fa-tools"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">Total Uang Bersih Alat</span>
                        <span class="info-box-number">Rp <?= number_format($statistik->total_uang_bersih_alat ?? 0, 0, ',', '.'); ?></span>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="info-box bg-light">
                    <span class="info-box-icon bg-warning"><i class="fas fa-calendar-check"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">Bonus Tidak Libur</span>
                        <span class="info-box-number">Rp <?= number_format($statistik->total_bonus_tidak_libur ?? 0, 0, ',', '.'); ?></span>
                        <small class="text-muted">Max Rp 50.000/karyawan</small>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Statistik per Lapak (Collapsible) -->
        <?php if (isset($statistik->stats_per_lapak) && !empty($statistik->stats_per_lapak)): ?>
        <div class="card card-outline card-info collapsed-card mb-3">
            <div class="card-header py-2">
                <h3 class="card-title">
                    <i class="fas fa-store mr-2"></i>Statistik per Lapak
                    <span class="badge badge-info ml-2"><?= count($statistik->stats_per_lapak); ?> Lapak</span>
                </h3>
                <div class="card-tools">
                    <button type="button" class="btn btn-tool" data-card-widget="collapse">
                        <i class="fas fa-plus"></i>
                    </button>
                </div>
            </div>
            <div class="card-body p-0" style="display: none;">
                <div class="table-responsive">
                    <table class="table table-sm table-striped mb-0">
                        <thead class="thead-light">
                            <tr>
                                <th>Lapak</th>
                                <th class="text-center">Jenis</th>
                                <th class="text-center">Karyawan</th>
                                <th class="text-right">Total Gaji</th>
                                <th class="text-right">Bonus Omset</th>
                                <th class="text-right">Uang Bensin</th>
                                <th class="text-center">Pembulatan</th>
                                <th class="text-right">Bonus Tdk Libur</th>
                                <th class="text-right">Rata-rata</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($statistik->stats_per_lapak as $stat): ?>
                            <tr>
                                <td>
                                    <a href="<?= base_url('penggajian/detail_lapak/' . $stat->lapak_id . '?bulan=' . ($filter['bulan'] ?? date('n')) . '&tahun=' . ($filter['tahun'] ?? date('Y'))); ?>" class="text-primary">
                                        <strong><?= htmlspecialchars($stat->nama_lapak ?? ''); ?></strong>
                                    </a>
                                    <br><small class="text-muted"><?= htmlspecialchars($stat->kode_lapak ?? ''); ?></small>
                                </td>
                                <td class="text-center">
                                    <?php
                                    $jenisClass = 'badge-secondary';
                                    $jenisLokasi = $stat->jenis_lokasi ?? '';
                                    if ($jenisLokasi == 'pasar') $jenisClass = 'badge-success';
                                    elseif ($jenisLokasi == 'kampus') $jenisClass = 'badge-info';
                                    elseif ($jenisLokasi == 'perumahan') $jenisClass = 'badge-warning';
                                    elseif ($jenisLokasi == 'perkantoran') $jenisClass = 'badge-primary';
                                    ?>
                                    <span class="badge <?= $jenisClass; ?>"><?= ucfirst($jenisLokasi); ?></span>
                                </td>
                                <td class="text-center"><?= $stat->jumlah_karyawan ?? 0; ?></td>
                                <td class="text-right money">Rp <?= number_format($stat->total_gaji ?? 0, 0, ',', '.'); ?></td>
                                <td class="text-right money money-positive">Rp <?= number_format($stat->total_bonus ?? 0, 0, ',', '.'); ?></td>
                                <td class="text-right">
                                    <span class="money money-positive">Rp <?= number_format($stat->total_bensin ?? 0, 0, ',', '.'); ?></span>
                                    <?php if (isset($stat->total_bensin_selisih) && $stat->total_bensin_selisih != 0): ?>
                                    <br><small class="<?= $stat->total_bensin_selisih > 0 ? 'text-success' : 'text-danger'; ?>">
                                        <?= $stat->total_bensin_selisih > 0 ? '+' : ''; ?><?= number_format($stat->total_bensin_selisih, 0, ',', '.'); ?>
                                    </small>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <?php 
                                    $metode = $stat->metode_pembulatan ?? 'ceil_5000';
                                    $metodeLabels = [
                                        'none' => ['label' => 'Tidak', 'class' => 'badge-secondary'],
                                        'round_5000' => ['label' => '5rb', 'class' => 'badge-info'],
                                        'round_10000' => ['label' => '10rb', 'class' => 'badge-info'],
                                        'ceil_5000' => ['label' => '↑5rb', 'class' => 'badge-success'],
                                        'ceil_10000' => ['label' => '↑10rb', 'class' => 'badge-success'],
                                        'manual' => ['label' => 'Manual', 'class' => 'badge-warning']
                                    ];
                                    $metodeCfg = $metodeLabels[$metode] ?? ['label' => $metode, 'class' => 'badge-secondary'];
                                    ?>
                                    <span class="badge <?= $metodeCfg['class']; ?>" title="Metode Pembulatan Bensin"><?= $metodeCfg['label']; ?></span>
                                </td>
                                <td class="text-right money money-positive">Rp <?= number_format($stat->total_bonus_tidak_libur ?? 0, 0, ',', '.'); ?></td>
                                <td class="text-right money">Rp <?= number_format($stat->rata_gaji ?? 0, 0, ',', '.'); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Filter Card -->
        <div class="card filter-card">
            <div class="card-body py-2">
                <form method="GET" action="<?= base_url('penggajian'); ?>" id="formFilter">
                    <div class="row align-items-center">
                        <div class="col-md-2 col-6 mb-2 mb-md-0">
                            <label class="small text-muted mb-1">Bulan</label>
                            <select class="form-control form-control-sm" name="bulan" id="filterBulan">
                                <option value="">Semua</option>
                                <?php foreach ($bulan_list as $key => $nama): ?>
                                <option value="<?= $key; ?>" <?= (isset($filter['bulan']) && $filter['bulan'] == $key) ? 'selected' : ''; ?>><?= $nama; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-1 col-6 mb-2 mb-md-0">
                            <label class="small text-muted mb-1">Tahun</label>
                            <select class="form-control form-control-sm" name="tahun" id="filterTahun">
                                <?php foreach ($tahun_list as $thn): ?>
                                <option value="<?= $thn; ?>" <?= (isset($filter['tahun']) && $filter['tahun'] == $thn) ? 'selected' : ''; ?>><?= $thn; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-2 col-6 mb-2 mb-md-0">
                            <label class="small text-muted mb-1">Status</label>
                            <select class="form-control form-control-sm" name="status" id="filterStatus">
                                <option value="">Semua</option>
                                <option value="draft" <?= (isset($filter['status']) && $filter['status'] == 'draft') ? 'selected' : ''; ?>>Draft</option>
                                <option value="approved" <?= (isset($filter['status']) && $filter['status'] == 'approved') ? 'selected' : ''; ?>>Approved</option>
                                <option value="paid" <?= (isset($filter['status']) && $filter['status'] == 'paid') ? 'selected' : ''; ?>>Paid</option>
                                <option value="sent" <?= (isset($filter['status']) && $filter['status'] == 'sent') ? 'selected' : ''; ?>>Sent</option>
                            </select>
                        </div>
                        <div class="col-md-2 col-6 mb-2 mb-md-0">
                            <label class="small text-muted mb-1">Divisi</label>
                            <select class="form-control form-control-sm" name="divisi_id" id="filterDivisi">
                                <option value="">Semua</option>
                                <?php if (isset($divisi_list)): foreach ($divisi_list as $d): ?>
                                <option value="<?= $d->id; ?>" <?= (isset($filter['divisi_id']) && $filter['divisi_id'] == $d->id) ? 'selected' : ''; ?>><?= htmlspecialchars($d->nama_divisi); ?></option>
                                <?php endforeach; endif; ?>
                            </select>
                        </div>
                        <div class="col-md-2 col-6 mb-2 mb-md-0">
                            <label class="small text-muted mb-1"><i class="fas fa-store mr-1"></i>Lapak</label>
                            <select class="form-control form-control-sm" name="lapak_id" id="filterLapak">
                                <option value="">Semua Lapak</option>
                                <?php if (isset($lapak_list) && !empty($lapak_list)): ?>
                                <?php foreach ($lapak_list as $lpk): ?>
                                <option value="<?= $lpk->id; ?>" <?= (isset($filter['lapak_id']) && $filter['lapak_id'] == $lpk->id) ? 'selected' : ''; ?>>
                                    <?= htmlspecialchars($lpk->nama_lapak); ?> (<?= $lpk->kode_lapak; ?>)
                                </option>
                                <?php endforeach; ?>
                                <?php endif; ?>
                            </select>
                        </div>
                        <div class="col-md-2 col-6 mb-2 mb-md-0">
                            <label class="small text-muted mb-1">Cari</label>
                            <input type="text" class="form-control form-control-sm" name="search" placeholder="NIK/Nama/Lapak..." value="<?= isset($filter['search']) ? htmlspecialchars($filter['search']) : ''; ?>">
                        </div>
                        <div class="col-md-1 col-6 mb-2 mb-md-0">
                            <label class="small text-muted mb-1">&nbsp;</label>
                            <div class="d-flex">
                                <button type="submit" class="btn btn-primary btn-sm flex-grow-1 mr-1">
                                    <i class="fas fa-search"></i>
                                </button>
                                <a href="<?= base_url('penggajian'); ?>" class="btn btn-secondary btn-sm" title="Reset Filter">
                                    <i class="fas fa-redo"></i>
                                </a>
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
                <span class="ml-2">(Total: <span id="selectedTotal">Rp 0</span>)</span>
                <small class="ml-2 d-block d-md-inline" id="bulkStatusInfo"></small>
            </div>
            <div class="actions">
                <button type="button" class="btn btn-light btn-sm" id="btnBulkApprove" disabled>
                    <i class="fas fa-check mr-1"></i>Approve <span class="badge badge-dark" id="countDraft">0</span>
                </button>
                <button type="button" class="btn btn-light btn-sm" id="btnBulkPaid" disabled>
                    <i class="fas fa-money-bill mr-1"></i>Tandai Dibayar <span class="badge badge-dark" id="countApproved">0</span>
                </button>
                <button type="button" class="btn btn-whatsapp btn-sm" id="btnBulkWhatsapp" disabled>
                    <i class="fab fa-whatsapp mr-1"></i>Kirim PDF <span class="badge badge-light" id="countPaid">0</span>
                </button>
                <button type="button" class="btn btn-outline-light btn-sm" id="btnClearSelect">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        </div>
        
        <!-- Data Table Card -->
        <div class="card">
            <div class="card-header">
                <div class="d-flex justify-content-between align-items-center flex-wrap">
                    <div class="mb-2 mb-md-0">
                        <h3 class="card-title">
                            <i class="fas fa-table mr-2"></i>Data Penggajian
                        </h3>
                        <small class="text-muted ml-2">
                            Periode: <span class="period-badge">
                                <?= isset($filter['bulan']) && $filter['bulan'] ? $bulan_list[$filter['bulan']] : 'Semua'; ?> <?= $filter['tahun'] ?? date('Y'); ?>
                            </span>
                            <?php if (!empty($filter['lapak_id']) && isset($lapak_list)): ?>
                                <?php 
                                $filtered_lapak = null;
                                foreach ($lapak_list as $l) {
                                    if ($l->id == $filter['lapak_id']) {
                                        $filtered_lapak = $l;
                                        break;
                                    }
                                }
                                ?>
                                <?php if ($filtered_lapak): ?>
                                <span class="badge badge-info ml-1">
                                    <i class="fas fa-store mr-1"></i><?= htmlspecialchars($filtered_lapak->nama_lapak); ?>
                                </span>
                                <?php endif; ?>
                            <?php endif; ?>
                        </small>
                    </div>
                    <div>
                        <div class="btn-group">
                            <a href="<?= base_url('penggajian/export_excel?' . http_build_query($filter ?? [])); ?>" class="btn btn-success btn-sm">
                                <i class="fas fa-file-excel mr-1"></i>Export Excel
                            </a>
                            <button type="button" class="btn btn-success btn-sm dropdown-toggle dropdown-toggle-split" data-toggle="dropdown">
                                <span class="sr-only">Toggle Dropdown</span>
                            </button>
                            <div class="dropdown-menu dropdown-menu-right">
                                <a class="dropdown-item" href="<?= base_url('penggajian/export_excel?' . http_build_query($filter ?? [])); ?>">
                                    <i class="fas fa-file-excel mr-2 text-success"></i>Export Data Penggajian
                                </a>
                                <a class="dropdown-item" href="<?= base_url('penggajian/export_laporan_lapak?' . http_build_query(['bulan' => $filter['bulan'] ?? date('n'), 'tahun' => $filter['tahun'] ?? date('Y')])); ?>">
                                    <i class="fas fa-store mr-2 text-info"></i>Export Laporan per Lapak
                                </a>
                                <div class="dropdown-divider"></div>
                                <a class="dropdown-item" href="<?= base_url('penggajian/cetak?' . http_build_query($filter ?? [])); ?>">
                                    <i class="fas fa-print mr-2 text-secondary"></i>Cetak Slip Gaji
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <?php if (!empty($penggajian)): ?>
            <div class="card-body p-0">
                <div class="table-container">
                    <table class="table table-striped table-hover mb-0">
                        <thead>
                            <tr>
                                <th style="width:40px;">
                                    <input type="checkbox" id="checkAll" title="Pilih Semua">
                                </th>
                                <th>Kode</th>
                                <th>Karyawan</th>
                                <th>Lapak</th>
                                <th class="text-center">Periode</th>
                                <th class="text-right">Gaji Pokok</th>
                                <th class="text-right">Bonus</th>
                                <th class="text-right">Bensin</th>
                                <th class="text-right">Tunjangan</th>
                                <th class="text-right">Potongan</th>
                                <th class="text-right">Gaji Bersih</th>
                                <th class="text-center">Status</th>
                                <th class="text-center" style="width:160px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($penggajian as $gaji): ?>
                            <?php
                            // Fuel values
                            $bensin_slip = $gaji->total_uang_bensin ?? 0;
                            $bensin_asli = $gaji->uang_bensin_asli ?? $bensin_slip;
                            $bensin_selisih = $bensin_slip - $bensin_asli;
                            $metode_pembulatan = $gaji->metode_pembulatan ?? 'ceil_5000';
                            
                            // Metode labels
                            $metodeLabels = [
                                'none' => 'Tidak Dibulatkan',
                                'round_5000' => 'Ke Rp 5.000 Terdekat',
                                'round_10000' => 'Ke Rp 10.000 Terdekat',
                                'ceil_5000' => 'Keatas Rp 5.000',
                                'ceil_10000' => 'Keatas Rp 10.000',
                                'manual' => 'Manual'
                            ];
                            $metodeShort = [
                                'none' => 'Tanpa',
                                'round_5000' => '5rb',
                                'round_10000' => '10rb',
                                'ceil_5000' => '↑5rb',
                                'ceil_10000' => '↑10rb',
                                'manual' => 'Manual'
                            ];
                            $metodeLabel = $metodeLabels[$metode_pembulatan] ?? $metode_pembulatan;
                            $metodeShortLabel = $metodeShort[$metode_pembulatan] ?? $metode_pembulatan;
                            ?>
                            <tr>
                                <td>
                                    <input type="checkbox" class="row-check" 
                                           value="<?= $gaji->id; ?>" 
                                           data-status="<?= $gaji->status; ?>"
                                           data-nama="<?= htmlspecialchars($gaji->nama_karyawan ?? '-'); ?>"
                                           data-gaji="<?= $gaji->gaji_bersih ?? 0; ?>"
                                           data-hp="<?= $gaji->no_hp ?? ''; ?>"
                                           data-lapak="<?= htmlspecialchars($gaji->lapak_utama ?? ''); ?>">
                                </td>
                                <td>
                                    <a href="<?= base_url('penggajian/detail/' . $gaji->id); ?>" class="text-primary font-weight-bold">
                                        <?= $gaji->kode_gaji ?? '-'; ?>
                                    </a>
                                </td>
                                <td>
                                    <div class="employee-info">
                                        <div class="employee-avatar">
                                            <?= strtoupper(substr($gaji->nama_karyawan ?? 'K', 0, 2)); ?>
                                        </div>
                                        <div class="employee-details">
                                            <div class="name"><?= htmlspecialchars($gaji->nama_karyawan ?? '-'); ?></div>
                                            <div class="meta"><?= $gaji->nik ?? '-'; ?> &bull; <?= htmlspecialchars($gaji->nama_divisi ?? '-'); ?></div>
                                            <?php if (!empty($gaji->no_hp)): ?>
                                            <div class="phone"><i class="fab fa-whatsapp text-success"></i> <?= $gaji->no_hp; ?></div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <?php if (!empty($gaji->lapak_utama)): ?>
                                    <div class="lapak-info">
                                        <span class="lapak-name" title="<?= htmlspecialchars($gaji->lapak_utama); ?>">
                                            <i class="fas fa-store text-info mr-1"></i><?= htmlspecialchars($gaji->lapak_utama); ?>
                                        </span>
                                        <?php if (!empty($gaji->kode_lapak_utama)): ?>
                                        <br><small class="text-muted"><?= $gaji->kode_lapak_utama; ?></small>
                                        <?php endif; ?>
                                        <?php if (!empty($gaji->jenis_lokasi_lapak)): ?>
                                        <?php
                                        $jenisClass = 'badge-secondary';
                                        if ($gaji->jenis_lokasi_lapak == 'pasar') $jenisClass = 'badge-success';
                                        elseif ($gaji->jenis_lokasi_lapak == 'kampus') $jenisClass = 'badge-info';
                                        elseif ($gaji->jenis_lokasi_lapak == 'perumahan') $jenisClass = 'badge-warning';
                                        elseif ($gaji->jenis_lokasi_lapak == 'perkantoran') $jenisClass = 'badge-primary';
                                        ?>
                                        <br><span class="badge <?= $jenisClass; ?> badge-sm"><?= ucfirst($gaji->jenis_lokasi_lapak); ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <?php else: ?>
                                    <span class="text-muted"><i class="fas fa-minus"></i></span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <span class="badge badge-light">
                                        <?= isset($bulan_list[$gaji->bulan]) ? substr($bulan_list[$gaji->bulan], 0, 3) : $gaji->bulan; ?> <?= $gaji->tahun; ?>
                                    </span>
                                </td>
                                <td class="text-right money">
                                    <?= number_format($gaji->gaji_pokok_bersih ?? 0, 0, ',', '.'); ?>
                                </td>
                                <td class="text-right">
                                    <?php 
                                    $total_bonus = ($gaji->total_bonus_omset ?? 0) + ($gaji->bonus_tidak_libur ?? 0);
                                    ?>
                                    <span class="money money-positive" 
                                          title="Bonus Omset: <?= number_format($gaji->total_bonus_omset ?? 0, 0, ',', '.'); ?>&#10;Bonus Tdk Libur: <?= number_format($gaji->bonus_tidak_libur ?? 0, 0, ',', '.'); ?>">
                                        +<?= number_format($total_bonus, 0, ',', '.'); ?>
                                    </span>
                                </td>
                                <!-- Kolom Bensin (terpisah) -->
                                <td class="text-right">
                                    <div class="fuel-cell" title="Bensin Asli: <?= number_format($bensin_asli, 0, ',', '.'); ?>&#10;Bensin Slip: <?= number_format($bensin_slip, 0, ',', '.'); ?>&#10;Selisih: <?= $bensin_selisih >= 0 ? '+' : ''; ?><?= number_format($bensin_selisih, 0, ',', '.'); ?>&#10;Metode: <?= $metodeLabel; ?>">
                                        <span class="fuel-slip">+<?= number_format($bensin_slip, 0, ',', '.'); ?></span>
                                        <?php if ($bensin_asli > 0 && $bensin_asli != $bensin_slip): ?>
                                        <br><span class="fuel-asli"><?= number_format($bensin_asli, 0, ',', '.'); ?></span>
                                        <?php if ($bensin_selisih != 0): ?>
                                        <span class="fuel-badge <?= $bensin_selisih > 0 ? 'positive' : 'negative'; ?>">
                                            <?= $bensin_selisih > 0 ? '+' : ''; ?><?= number_format($bensin_selisih, 0, ',', '.'); ?>
                                        </span>
                                        <?php endif; ?>
                                        <?php endif; ?>
                                        <br><span class="fuel-metode"><?= $metodeShortLabel; ?></span>
                                    </div>
                                </td>
                                <!-- Kolom Tunjangan Lain (Bersih Alat) -->
                                <td class="text-right">
                                    <span class="money money-positive" 
                                          title="Bersih Alat: <?= number_format($gaji->total_uang_bersih_alat ?? 0, 0, ',', '.'); ?>">
                                        +<?= number_format($gaji->total_uang_bersih_alat ?? 0, 0, ',', '.'); ?>
                                    </span>
                                </td>
                                <td class="text-right">
                                    <?php 
                                    $total_pot = ($gaji->total_potongan ?? 0);
                                    $pot_libur = ($gaji->potongan_libur ?? 0);
                                    $pot_alpha = ($gaji->potongan_alpha ?? 0);
                                    $pot_pinjaman = ($gaji->potongan_pinjaman ?? 0);
                                    ?>
                                    <span class="money money-negative" 
                                          title="Libur: <?= number_format($pot_libur, 0, ',', '.'); ?>&#10;Alpha: <?= number_format($pot_alpha, 0, ',', '.'); ?>&#10;Pinjaman: <?= number_format($pot_pinjaman, 0, ',', '.'); ?>">
                                        -<?= number_format($total_pot, 0, ',', '.'); ?>
                                    </span>
                                </td>
                                <td class="text-right money money-total">
                                    <strong>Rp <?= number_format($gaji->gaji_bersih ?? 0, 0, ',', '.'); ?></strong>
                                </td>
                                <td class="text-center">
                                    <?php
                                    $badgeClass = 'badge-secondary';
                                    $statusText = 'Draft';
                                    $statusIcon = 'fas fa-edit';
                                    if ($gaji->status == 'approved') { 
                                        $badgeClass = 'badge-warning'; 
                                        $statusText = 'Approved'; 
                                        $statusIcon = 'fas fa-check';
                                    } elseif ($gaji->status == 'paid') { 
                                        $badgeClass = 'badge-success'; 
                                        $statusText = 'Paid'; 
                                        $statusIcon = 'fas fa-money-bill';
                                    } elseif ($gaji->status == 'sent') { 
                                        $badgeClass = 'badge-info'; 
                                        $statusText = 'Sent'; 
                                        $statusIcon = 'fab fa-whatsapp';
                                    }
                                    ?>
                                    <span class="badge <?= $badgeClass; ?>">
                                        <i class="<?= $statusIcon; ?> mr-1"></i><?= $statusText; ?>
                                    </span>
                                </td>
                                <td class="text-center">
                                    <div class="btn-group-action">
                                        <!-- View -->
                                        <a href="<?= base_url('penggajian/detail/' . $gaji->id); ?>" class="btn btn-outline-secondary btn-sm" title="Detail">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        
                                        <!-- Print/Download PDF -->
                                        <div class="btn-group">
                                            <a href="<?= base_url('penggajian/print_slip/' . $gaji->id); ?>" target="_blank" class="btn btn-outline-primary btn-sm" title="Print Slip">
                                                <i class="fas fa-print"></i>
                                            </a>
                                            <button type="button" class="btn btn-outline-primary btn-sm dropdown-toggle dropdown-toggle-split" data-toggle="dropdown" title="Opsi Cetak">
                                                <span class="sr-only">Toggle</span>
                                            </button>
                                            <div class="dropdown-menu dropdown-menu-right">
                                                <a class="dropdown-item" href="<?= base_url('penggajian/print_slip/' . $gaji->id); ?>" target="_blank">
                                                    <i class="fas fa-print mr-2"></i>Print (HTML)
                                                </a>
                                                <a class="dropdown-item" href="<?= base_url('penggajian/generate_pdf/' . $gaji->id); ?>" target="_blank">
                                                    <i class="fas fa-file-pdf mr-2 text-danger"></i>Lihat PDF
                                                </a>
                                                <a class="dropdown-item" href="<?= base_url('penggajian/download_pdf/' . $gaji->id); ?>">
                                                    <i class="fas fa-download mr-2 text-primary"></i>Download PDF
                                                </a>
                                            </div>
                                        </div>
                                        
                                        <?php if ($gaji->status == 'draft'): ?>
                                        <!-- Approve -->
                                        <button type="button" class="btn btn-outline-success btn-sm btn-approve" 
                                                data-id="<?= $gaji->id; ?>" 
                                                data-nama="<?= htmlspecialchars($gaji->nama_karyawan ?? '-'); ?>"
                                                data-lapak="<?= htmlspecialchars($gaji->lapak_utama ?? ''); ?>"
                                                title="Approve">
                                            <i class="fas fa-check"></i>
                                        </button>
                                        <!-- Delete -->
                                        <button type="button" class="btn btn-outline-danger btn-sm btn-delete" 
                                                data-id="<?= $gaji->id; ?>" 
                                                data-nama="<?= htmlspecialchars($gaji->nama_karyawan ?? '-'); ?>"
                                                title="Hapus">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                        <?php endif; ?>
                                        
                                        <?php if ($gaji->status == 'approved'): ?>
                                        <!-- Mark Paid -->
                                        <button type="button" class="btn btn-outline-success btn-sm btn-paid" 
                                                data-id="<?= $gaji->id; ?>" 
                                                data-nama="<?= htmlspecialchars($gaji->nama_karyawan ?? '-'); ?>"
                                                data-gaji="<?= $gaji->gaji_bersih ?? 0; ?>"
                                                data-lapak="<?= htmlspecialchars($gaji->lapak_utama ?? ''); ?>"
                                                title="Tandai Dibayar">
                                            <i class="fas fa-money-bill"></i>
                                        </button>
                                        <?php endif; ?>
                                        
                                        <?php if ($gaji->status == 'paid'): ?>
                                        <!-- Send WhatsApp PDF -->
                                        <button type="button" class="btn btn-whatsapp btn-sm btn-send-wa" 
                                                data-id="<?= $gaji->id; ?>" 
                                                data-nama="<?= htmlspecialchars($gaji->nama_karyawan ?? '-'); ?>"
                                                data-hp="<?= $gaji->no_hp ?? ''; ?>"
                                                data-gaji="<?= $gaji->gaji_bersih ?? 0; ?>"
                                                data-lapak="<?= htmlspecialchars($gaji->lapak_utama ?? ''); ?>"
                                                title="Kirim Slip PDF via WhatsApp"
                                                <?= empty($gaji->no_hp) ? 'disabled' : ''; ?>>
                                            <i class="fab fa-whatsapp"></i>
                                        </button>
                                        <?php endif; ?>
                                        
                                        <?php if ($gaji->status == 'sent'): ?>
                                        <!-- Resend WhatsApp -->
                                        <button type="button" class="btn btn-outline-info btn-sm btn-resend-wa" 
                                                data-id="<?= $gaji->id; ?>" 
                                                data-nama="<?= htmlspecialchars($gaji->nama_karyawan ?? '-'); ?>"
                                                data-hp="<?= $gaji->no_hp ?? ''; ?>"
                                                data-gaji="<?= $gaji->gaji_bersih ?? 0; ?>"
                                                data-lapak="<?= htmlspecialchars($gaji->lapak_utama ?? ''); ?>"
                                                title="Kirim Ulang PDF"
                                                <?= empty($gaji->no_hp) ? 'disabled' : ''; ?>>
                                            <i class="fas fa-redo"></i>
                                        </button>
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
                    <div class="col-md-6">
                        <small class="text-muted">
                            Menampilkan <strong><?= count($penggajian); ?></strong> data
                            <?php if (!empty($filter['lapak_id'])): ?>
                            <span class="badge badge-info ml-2">
                                <i class="fas fa-filter mr-1"></i>Filter Lapak Aktif
                            </span>
                            <?php endif; ?>
                        </small>
                    </div>
                    <div class="col-md-6 text-right">
                        <span class="text-muted">Total Gaji Bersih:</span>
                        <strong class="text-primary ml-2" style="font-size: 1.1rem;">
                            Rp <?= number_format(array_sum(array_column($penggajian, 'gaji_bersih')), 0, ',', '.'); ?>
                        </strong>
                    </div>
                </div>
            </div>
            
            <?php else: ?>
            <div class="card-body">
                <div class="empty-state">
                    <i class="fas fa-file-invoice-dollar"></i>
                    <h5>Tidak Ada Data</h5>
                    <p>Belum ada data penggajian untuk periode ini<?= !empty($filter['lapak_id']) ? ' dan lapak yang dipilih' : ''; ?>.</p>
                    <div class="mt-3">
                        <a href="<?= base_url('penggajian/proses'); ?>" class="btn btn-primary btn-sm">
                            <i class="fas fa-calculator mr-1"></i>Proses Gaji Sekarang
                        </a>
                        <?php if (!empty($filter['lapak_id']) || !empty($filter['status']) || !empty($filter['divisi_id'])): ?>
                        <a href="<?= base_url('penggajian'); ?>" class="btn btn-secondary btn-sm ml-2">
                            <i class="fas fa-times mr-1"></i>Reset Filter
                        </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
        
    </div>
</section>

<!-- Modal Approve -->
<div class="modal fade" id="modalApprove" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title"><i class="fas fa-check-circle mr-2"></i>Konfirmasi Approve</h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <p>Approve gaji untuk <strong id="approveNama">-</strong>?</p>
                <div id="approveLapakInfo" class="mb-3" style="display:none;">
                    <small class="text-muted"><i class="fas fa-store mr-1"></i>Lapak: <span id="approveLapak">-</span></small>
                </div>
                <div class="alert alert-warning py-2 mb-0">
                    <small><i class="fas fa-exclamation-triangle mr-1"></i>Data yang sudah di-approve tidak dapat diedit lagi.</small>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">
                    <i class="fas fa-times mr-1"></i>Batal
                </button>
                <button type="button" class="btn btn-success" id="btnConfirmApprove">
                    <i class="fas fa-check mr-1"></i>Ya, Approve
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Delete -->
<div class="modal fade" id="modalDelete" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title"><i class="fas fa-trash mr-2"></i>Konfirmasi Hapus</h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <p>Yakin ingin menghapus data gaji <strong id="deleteNama">-</strong>?</p>
                <div class="alert alert-danger py-2 mb-0">
                    <small><i class="fas fa-exclamation-triangle mr-1"></i>Tindakan ini tidak dapat dibatalkan!</small>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">
                    <i class="fas fa-times mr-1"></i>Batal
                </button>
                <button type="button" class="btn btn-danger" id="btnConfirmDelete">
                    <i class="fas fa-trash mr-1"></i>Ya, Hapus
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Paid -->
<div class="modal fade" id="modalPaid" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title"><i class="fas fa-money-bill-wave mr-2"></i>Tandai Dibayar</h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <p>Tandai gaji sudah dibayar:</p>
                <div class="info-box-modal">
                    <div class="row-item">
                        <span>Karyawan</span>
                        <strong id="paidNama">-</strong>
                    </div>
                    <div class="row-item" id="paidLapakRow" style="display:none;">
                        <span><i class="fas fa-store mr-1"></i>Lapak</span>
                        <span id="paidLapak">-</span>
                    </div>
                    <div class="row-item">
                        <span>Gaji Bersih</span>
                        <strong class="text-success" id="paidGaji">Rp 0</strong>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">
                    <i class="fas fa-times mr-1"></i>Batal
                </button>
                <button type="button" class="btn btn-success" id="btnConfirmPaid">
                    <i class="fas fa-check mr-1"></i>Ya, Sudah Dibayar
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal WhatsApp (Kirim PDF) -->
<div class="modal fade" id="modalWhatsapp" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header bg-whatsapp text-white">
                <h5 class="modal-title"><i class="fab fa-whatsapp mr-2"></i>Kirim Slip PDF via WhatsApp</h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="wa-info-box mb-3">
                    <div class="d-flex align-items-center mb-2">
                        <i class="fab fa-whatsapp fa-2x text-success mr-3"></i>
                        <div>
                            <strong id="waNama">-</strong>
                            <div class="small text-muted" id="waHp">-</div>
                        </div>
                    </div>
                    <div id="waLapakInfo" class="mb-2" style="display:none;">
                        <small><i class="fas fa-store mr-1"></i>Lapak: <span id="waLapak">-</span></small>
                    </div>
                    <hr class="my-2">
                    <div class="d-flex justify-content-between">
                        <span>Gaji Bersih:</span>
                        <strong class="text-success" id="waGaji">Rp 0</strong>
                    </div>
                </div>
                <div class="alert alert-info py-2 mb-0">
                    <small>
                        <i class="fas fa-file-pdf mr-1 text-danger"></i>
                        Slip gaji akan dikirim sebagai <strong>file PDF</strong> ke WhatsApp karyawan.
                        <br><i class="fas fa-gas-pump mr-1 text-info"></i>
                        Uang bensin pada slip sudah dibulatkan sesuai metode lapak.
                    </small>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">
                    <i class="fas fa-times mr-1"></i>Batal
                </button>
                <button type="button" class="btn btn-whatsapp" id="btnConfirmWhatsapp">
                    <i class="fab fa-whatsapp mr-1"></i>Kirim PDF Sekarang
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Batch WhatsApp -->
<div class="modal fade" id="modalBatchWhatsapp" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header bg-whatsapp text-white">
                <h5 class="modal-title"><i class="fab fa-whatsapp mr-2"></i>Kirim Slip PDF via WhatsApp (Batch)</h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <p>Kirim slip gaji PDF ke <strong id="batchWaCount">0</strong> karyawan:</p>
                <div class="table-responsive" style="max-height: 250px;">
                    <table class="table table-sm table-bordered mb-0">
                        <thead class="thead-light">
                            <tr>
                                <th width="40">No</th>
                                <th>Karyawan</th>
                                <th>Lapak</th>
                                <th>No. WhatsApp</th>
                                <th class="text-right">Gaji Bersih</th>
                            </tr>
                        </thead>
                        <tbody id="batchWaList"></tbody>
                    </table>
                </div>
                <div class="alert alert-warning py-2 mt-3 mb-0">
                    <small>
                        <i class="fas fa-exclamation-triangle mr-1"></i>
                        Pengiriman PDF akan dilakukan satu per satu dengan jeda waktu ±1 detik untuk menghindari rate limit.
                        <br><i class="fas fa-gas-pump mr-1 text-info"></i>
                        Uang bensin pada slip sudah dibulatkan sesuai metode masing-masing lapak.
                    </small>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">
                    <i class="fas fa-times mr-1"></i>Batal
                </button>
                <button type="button" class="btn btn-whatsapp" id="btnConfirmBatchWhatsapp">
                    <i class="fab fa-whatsapp mr-1"></i>Kirim Semua PDF
                </button>
            </div>
        </div>
    </div>
</div>

<!-- JavaScript Configuration (BEFORE external JS) -->
<script>
var penggajianConfig = {
    baseUrl: <?= json_encode(base_url()) ?>,
    csrfName: <?= json_encode($this->security->get_csrf_token_name()) ?>,
    csrfHash: <?= json_encode($this->security->get_csrf_hash()) ?>,
    metodePembulatanLabels: {
        'none': 'Tidak Dibulatkan',
        'round_5000': 'Ke Rp 5.000 Terdekat',
        'round_10000': 'Ke Rp 10.000 Terdekat',
        'ceil_5000': 'Keatas Rp 5.000',
        'ceil_10000': 'Keatas Rp 10.000',
        'manual': 'Manual'
    }
};
</script>

<!-- JavaScript External -->
<script src="<?= base_url('assets/js/custom/penggajian/index.js'); ?>"></script>

<!-- Additional Inline Script with Wait-for-jQuery Pattern -->
<script>
(function() {
    function initAdditionalHandlers() {
        var $ = jQuery;
        
        // Auto filter on select change
        $('#filterLapak, #filterDivisi').on('change', function() {
            $('#formFilter').submit();
        });
        
        // Tooltip for money values
        $('[title]').tooltip({
            placement: 'top',
            trigger: 'hover',
            html: true
        });
        
        // Update delete modal with name
        $(document).on('click', '.btn-delete', function() {
            var nama = $(this).data('nama');
            $('#deleteNama').text(nama);
        });
        
        console.log('✓ Additional handlers initialized');
    }
    
    // Wait for jQuery pattern
    function waitForJQuery() {
        if (typeof jQuery !== 'undefined') {
            jQuery(document).ready(initAdditionalHandlers);
        } else {
            setTimeout(waitForJQuery, 100);
        }
    }
    
    waitForJQuery();
})();
</script>