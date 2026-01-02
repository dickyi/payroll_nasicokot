<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<!-- ============================================
     FILE: application/views/bonus_bulanan/proses.php
     VERSION: 2.1 - External CSS & JS
     ============================================ -->

<!-- External CSS -->
<link rel="stylesheet" href="<?= base_url('assets/css/custom/bonus_bulanan/proses.css') ?>">

<div class="container-fluid py-4">
    
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card bg-gradient-primary shadow-primary border-radius-lg">
                <div class="card-body p-3">
                    <div class="row">
                        <div class="col-8">
                            <div class="numbers">
                                <p class="text-white text-sm mb-0 text-uppercase font-weight-bold opacity-7">Bonus &amp; Insentif</p>
                                <h5 class="text-white font-weight-bolder mb-0">Proses Bonus Bulanan</h5>
                            </div>
                        </div>
                        <div class="col-4 text-end">
                            <div class="icon icon-shape bg-white shadow text-center border-radius-md">
                                <i class="fas fa-calculator text-primary text-lg opacity-10" aria-hidden="true"></i>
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
    <?php if ($this->session->flashdata('warning')): ?><?= $this->session->flashdata('warning'); ?><?php endif; ?>
    
    <!-- Info Karyawan Magang -->
    <div class="row mb-3">
        <div class="col-12">
            <div class="magang-info">
                <div class="d-flex align-items-center">
                    <i class="fas fa-info-circle fa-2x me-3"></i>
                    <div>
                        <strong>Info Bonus untuk Semua Jenis Penugasan</strong>
                        <p class="mb-0 small opacity-9">Semua karyawan penjual (Tetap, Magang, Rotasi, Backup) berhak mendapat bonus berdasarkan pencapaian target omset. Karyawan dengan status <strong>Primary (PJ)</strong> akan mendapat alokasi uang bensin dari lapak.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Progress Proses -->
    <?php if (isset($progress) && isset($progress->total_karyawan) && $progress->total_karyawan > 0): ?>
    <div class="row mb-4">
        <div class="col-12">
            <div class="card progress-card">
                <div class="card-body p-3">
                    <div class="row align-items-center">
                        <div class="col-md-8">
                            <div class="d-flex align-items-center">
                                <div class="stats-icon bg-gradient-info text-white me-3"><i class="fas fa-tasks"></i></div>
                                <div>
                                    <h6 class="mb-1">Progress Proses Bonus Bulan Ini</h6>
                                    <p class="text-sm text-muted mb-0"><strong><?= $progress->sudah_proses; ?></strong> dari <strong><?= $progress->total_karyawan; ?></strong> karyawan sudah diproses</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="progress bg-light"><div class="progress-bar bg-gradient-success" role="progressbar" style="width: <?= $progress->persentase; ?>%;"></div></div>
                            <p class="text-end text-sm mb-0 mt-1"><strong><?= $progress->persentase; ?>%</strong> selesai</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
    
    <div class="row">
        <!-- Form Proses Bonus -->
        <div class="col-lg-4">
            <div class="card mb-4">
                <div class="card-header pb-0"><h6><i class="fas fa-cog me-2"></i>Pengaturan Proses</h6></div>
                <div class="card-body">
                    <form id="formProses">
                        <input type="hidden" name="<?= $this->security->get_csrf_token_name(); ?>" value="<?= $this->security->get_csrf_hash(); ?>" id="csrf_token">
                        
                        <!-- Periode -->
                        <div class="row">
                            <div class="col-6">
                                <div class="mb-3">
                                    <label class="form-label">Bulan <span class="text-danger">*</span></label>
                                    <select class="form-select" name="bulan" id="bulan" required>
                                        <?php if (isset($bulan_list) && is_array($bulan_list)): ?>
                                        <?php foreach ($bulan_list as $key => $nama): ?>
                                        <option value="<?= $key; ?>" <?= (isset($default_bulan) && $key == $default_bulan) ? 'selected' : ''; ?>><?= $nama; ?></option>
                                        <?php endforeach; ?>
                                        <?php endif; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="mb-3">
                                    <label class="form-label">Tahun <span class="text-danger">*</span></label>
                                    <select class="form-select" name="tahun" id="tahun" required>
                                        <?php if (isset($tahun_list) && is_array($tahun_list)): ?>
                                        <?php foreach ($tahun_list as $thn): ?>
                                        <option value="<?= $thn; ?>" <?= (isset($default_tahun) && $thn == $default_tahun) ? 'selected' : ''; ?>><?= $thn; ?></option>
                                        <?php endforeach; ?>
                                        <?php endif; ?>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Filter Lapak -->
                        <?php if (isset($lapak_list) && !empty($lapak_list)): ?>
                        <div class="mb-3">
                            <label class="form-label"><i class="fas fa-store me-1"></i>Filter Lapak <small class="text-muted">(opsional)</small></label>
                            <select class="form-select" name="lapak_id" id="lapak_id">
                                <option value="">-- Semua Lapak --</option>
                                <?php foreach ($lapak_list as $lapak): ?>
                                <option value="<?= $lapak->id; ?>" data-uang-bensin="<?= isset($lapak->uang_bensin_bulanan) ? $lapak->uang_bensin_bulanan : 0; ?>"><?= htmlspecialchars($lapak->kode_lapak); ?> - <?= htmlspecialchars($lapak->nama_lapak); ?><?php if (isset($lapak->kecamatan) && $lapak->kecamatan): ?> (<?= htmlspecialchars($lapak->kecamatan); ?>)<?php endif; ?></option>
                                <?php endforeach; ?>
                            </select>
                            <small class="text-muted">Pilih untuk memproses bonus per lapak</small>
                        </div>
                        <?php endif; ?>
                        
                        <!-- Filter Jenis Penugasan -->
                        <?php if (isset($jenis_penugasan_list) && !empty($jenis_penugasan_list)): ?>
                        <div class="mb-3">
                            <label class="form-label"><i class="fas fa-user-tag me-1"></i>Filter Jenis Penugasan <small class="text-muted">(opsional)</small></label>
                            <select class="form-select" name="jenis_penugasan" id="jenis_penugasan">
                                <option value="">-- Semua Jenis --</option>
                                <?php foreach ($jenis_penugasan_list as $key => $label): ?>
                                <option value="<?= $key; ?>"><?= $label; ?></option>
                                <?php endforeach; ?>
                            </select>
                            <small class="text-muted">Filter berdasarkan jenis penugasan karyawan</small>
                        </div>
                        <?php endif; ?>
                        
                        <!-- Filter is_primary -->
                        <div class="mb-3">
                            <label class="form-label"><i class="fas fa-star me-1"></i>Filter Status Primary <small class="text-muted">(opsional)</small></label>
                            <select class="form-select" name="is_primary" id="is_primary">
                                <option value="">-- Semua --</option>
                                <option value="1">Hanya PJ (Primary)</option>
                                <option value="0">Hanya Pendamping</option>
                            </select>
                            <small class="text-muted">PJ = Penanggung Jawab Lapak (dapat uang bensin lapak)</small>
                        </div>
                        
                        <hr class="my-3">
                        
                        <!-- Mode Pilih Karyawan -->
                        <div class="mb-3">
                            <label class="form-label">Mode Pemilihan Karyawan</label>
                            <select class="form-select" name="karyawan_mode" id="karyawan_mode">
                                <option value="all">Semua Karyawan Penjual (<?= isset($karyawan_list) ? count($karyawan_list) : 0; ?> orang)</option>
                                <option value="select">Pilih Karyawan Tertentu</option>
                            </select>
                        </div>
                        
                        <!-- Pilih Karyawan -->
                        <div class="mb-3" id="selectKaryawanWrapper" style="display: none;">
                            <label class="form-label">Pilih Karyawan</label>
                            <?php if (isset($karyawan_list) && !empty($karyawan_list)): ?>
                            <div class="search-karyawan-wrapper mb-2">
                                <i class="fas fa-search"></i>
                                <input type="text" class="form-control form-control-sm search-karyawan" id="searchKaryawan" placeholder="Cari karyawan...">
                            </div>
                            <div class="bg-light p-2 mb-2 rounded d-flex justify-content-between align-items-center">
                                <div class="form-check mb-0">
                                    <input class="form-check-input" type="checkbox" id="checkAll">
                                    <label class="form-check-label fw-bold" for="checkAll">Pilih Semua</label>
                                </div>
                                <small class="text-muted">Dipilih: <span id="selectedCount" class="fw-bold text-primary">0</span></small>
                            </div>
                            <div class="karyawan-checkbox-wrapper">
                                <?php foreach ($karyawan_list as $k): ?>
                                <div class="karyawan-item" data-nama="<?= strtolower($k->nama_lengkap); ?>" data-nik="<?= $k->nik; ?>" data-lapak="<?= isset($k->lapak_id) ? $k->lapak_id : ''; ?>" data-jenis-penugasan="<?= isset($k->jenis_penugasan) ? $k->jenis_penugasan : ''; ?>" data-is-primary="<?= isset($k->is_primary) ? $k->is_primary : ''; ?>">
                                    <div class="form-check">
                                        <input class="form-check-input karyawan-check" type="checkbox" name="karyawan_ids[]" value="<?= $k->id; ?>" id="karyawan_<?= $k->id; ?>" data-lapak-id="<?= isset($k->lapak_id) ? $k->lapak_id : ''; ?>" data-jenis-penugasan="<?= isset($k->jenis_penugasan) ? $k->jenis_penugasan : ''; ?>" data-is-primary="<?= isset($k->is_primary) ? $k->is_primary : ''; ?>">
                                        <label class="form-check-label w-100" for="karyawan_<?= $k->id; ?>">
                                            <div class="d-flex justify-content-between align-items-start">
                                                <div>
                                                    <strong><?= htmlspecialchars($k->nik); ?></strong> - <?= htmlspecialchars($k->nama_lengkap); ?>
                                                    <?php if (isset($k->is_primary) && $k->is_primary == 1): ?><span class="primary-badge ms-1">PJ</span><?php endif; ?>
                                                    <br>
                                                    <?php if (isset($k->nama_lapak) && $k->nama_lapak): ?><span class="lapak-badge mt-1"><i class="fas fa-store me-1"></i><?= htmlspecialchars($k->nama_lapak); ?></span><?php endif; ?>
                                                    <?php if (isset($k->jenis_penugasan) && $k->jenis_penugasan): ?><span class="penugasan-badge <?= $k->jenis_penugasan; ?>"><?= ucfirst($k->jenis_penugasan); ?></span><?php endif; ?>
                                                </div>
                                            </div>
                                        </label>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                            <?php else: ?>
                            <div class="alert alert-warning py-2 mb-0"><i class="fas fa-exclamation-triangle me-2"></i>Tidak ada karyawan penjual aktif</div>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Opsi -->
                        <div class="mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="overwrite" id="overwrite" value="1">
                                <label class="form-check-label" for="overwrite"><i class="fas fa-sync-alt me-1"></i>Timpa data yang sudah ada (pending)</label>
                            </div>
                            <small class="text-muted ms-4">Data dengan status PAID tidak akan ditimpa</small>
                        </div>
                        
                        <hr>
                        
                        <!-- Tombol Aksi -->
                        <div class="d-grid gap-2">
                            <button type="button" class="btn btn-info" id="btnPreview"><i class="fas fa-eye me-2"></i>Preview Data</button>
                            <button type="button" class="btn btn-success" id="btnProses" disabled><i class="fas fa-play me-2"></i>Proses Bonus</button>
                        </div>
                    </form>
                    
                    <hr>
                    
                    <!-- Aksi Cepat per Lapak -->
                    <?php if (isset($lapak_list) && !empty($lapak_list)): ?>
                    <div class="mt-3">
                        <h6 class="text-info"><i class="fas fa-bolt me-2"></i>Proses Cepat per Lapak</h6>
                        <p class="text-sm text-muted mb-2">Proses semua karyawan di satu lapak sekaligus</p>
                        <div class="d-flex flex-wrap gap-1">
                            <?php foreach (array_slice($lapak_list, 0, 5) as $lapak): ?>
                            <button type="button" class="btn btn-outline-primary btn-sm btn-proses-lapak" data-lapak-id="<?= $lapak->id; ?>" data-lapak-nama="<?= htmlspecialchars($lapak->nama_lapak); ?>" data-uang-bensin="<?= isset($lapak->uang_bensin_bulanan) ? $lapak->uang_bensin_bulanan : 0; ?>"><?= htmlspecialchars($lapak->kode_lapak); ?></button>
                            <?php endforeach; ?>
                            <?php if (count($lapak_list) > 5): ?><span class="text-muted small align-self-center">+<?= count($lapak_list) - 5; ?> lainnya</span><?php endif; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <hr>
                    
                    <!-- Reset Periode -->
                    <div class="mt-3">
                        <h6 class="text-danger"><i class="fas fa-exclamation-triangle me-2"></i>Reset Periode</h6>
                        <p class="text-sm text-muted">Hapus semua data bonus yang belum dibayar pada periode yang dipilih.</p>
                        <button type="button" class="btn btn-outline-danger btn-sm" id="btnReset"><i class="fas fa-trash me-2"></i>Reset Data Bonus</button>
                    </div>
                </div>
            </div>
            
            <!-- Info Target Bonus -->
            <div class="card">
                <div class="card-header pb-0 d-flex justify-content-between align-items-center">
                    <h6 class="mb-0"><i class="fas fa-bullseye me-2"></i>Referensi Target Bonus</h6>
                    <a href="<?= base_url('target_bonus'); ?>" class="btn btn-link btn-sm p-0"><i class="fas fa-cog"></i></a>
                </div>
                <div class="card-body">
                    <?php if (isset($target_bonus_list) && !empty($target_bonus_list)): ?>
                    <div class="table-responsive">
                        <table class="table table-sm mb-0">
                            <thead><tr><th>Target</th><th class="text-end">Omset Min</th><th class="text-end">Bonus</th></tr></thead>
                            <tbody>
                                <?php foreach ($target_bonus_list as $tb): ?>
                                <tr>
                                    <td><span class="badge bg-light text-dark"><?= htmlspecialchars($tb->nama_target); ?></span></td>
                                    <td class="text-end">Rp <?= number_format($tb->omset_min, 0, ',', '.'); ?></td>
                                    <td class="text-end text-success font-weight-bold">Rp <?= number_format($tb->bonus, 0, ',', '.'); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="alert alert-info py-2 mt-3 mb-0 small"><i class="fas fa-info-circle me-1"></i>Target bonus berlaku untuk <strong>semua jenis penugasan</strong> (Tetap, Magang, Rotasi, Backup)</div>
                    <?php else: ?>
                    <div class="alert alert-warning mb-0"><i class="fas fa-exclamation-circle me-2"></i>Belum ada target bonus yang dikonfigurasi. <a href="<?= base_url('target_bonus'); ?>">Konfigurasi sekarang</a></div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Info Uang Bensin -->
            <div class="card mt-3">
                <div class="card-header pb-0"><h6 class="mb-0"><i class="fas fa-gas-pump me-2"></i>Info Uang Bensin</h6></div>
                <div class="card-body">
                    <div class="alert alert-warning py-2 mb-0 small">
                        <strong>Aturan Uang Bensin:</strong>
                        <ul class="mb-0 mt-1 ps-3">
                            <li>Karyawan <strong>Primary (PJ)</strong> mendapat uang bensin dari <strong>lapak</strong></li>
                            <li>Karyawan <strong>Pendamping</strong> mendapat uang bensin dari <strong>divisi</strong> (jika ada)</li>
                            <li>Uang bensin lapak dihitung otomatis dari jarak tempuh (GENERATED column)</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Preview dan Hasil -->
        <div class="col-lg-8">
            
            <!-- Summary Cards -->
            <div class="row mb-4" id="summaryCards" style="display: none;">
                <div class="col-md-3 col-6 mb-3"><div class="card summary-card primary h-100"><div class="card-body p-3"><p class="text-sm mb-1 text-uppercase font-weight-bold">Total Karyawan</p><h4 class="font-weight-bolder mb-0" id="summaryTotal">0</h4></div></div></div>
                <div class="col-md-3 col-6 mb-3"><div class="card summary-card success h-100"><div class="card-body p-3"><p class="text-sm mb-1 text-uppercase font-weight-bold">Dapat Bonus</p><h4 class="font-weight-bolder mb-0 text-success" id="summaryDapat">0</h4></div></div></div>
                <div class="col-md-3 col-6 mb-3"><div class="card summary-card warning h-100"><div class="card-body p-3"><p class="text-sm mb-1 text-uppercase font-weight-bold">Tidak Dapat</p><h4 class="font-weight-bolder mb-0 text-warning" id="summaryTidak">0</h4></div></div></div>
                <div class="col-md-3 col-6 mb-3"><div class="card summary-card danger h-100"><div class="card-body p-3"><p class="text-sm mb-1 text-uppercase font-weight-bold">Total Bonus</p><h5 class="font-weight-bolder mb-0 text-primary" id="summaryBonus">Rp 0</h5></div></div></div>
            </div>
            
            <!-- Omset & Bensin Summary -->
            <div class="row mb-4" id="omsetSummary" style="display: none;">
                <div class="col-md-6 mb-3"><div class="card summary-card info h-100"><div class="card-body p-3"><div class="d-flex justify-content-between align-items-center"><div><p class="text-sm mb-1 text-uppercase font-weight-bold">Total Omset</p><h4 class="font-weight-bolder mb-0 text-info" id="summaryOmset">Rp 0</h4></div><i class="fas fa-chart-line fa-2x text-info opacity-5"></i></div></div></div></div>
                <div class="col-md-6 mb-3"><div class="card summary-card orange h-100"><div class="card-body p-3"><div class="d-flex justify-content-between align-items-center"><div><p class="text-sm mb-1 text-uppercase font-weight-bold">Total Uang Bensin</p><h4 class="font-weight-bolder mb-0 text-warning" id="summaryBensin">Rp 0</h4></div><i class="fas fa-gas-pump fa-2x text-warning opacity-5"></i></div></div></div></div>
            </div>
            
            <!-- Breakdown per Jenis Penugasan -->
            <div class="card mb-4" id="penugasanBreakdown" style="display: none;">
                <div class="card-header py-2"><h6 class="mb-0"><i class="fas fa-users me-2"></i>Breakdown per Jenis Penugasan</h6></div>
                <div class="card-body py-2"><div class="row" id="penugasanBreakdownContent"></div></div>
            </div>
            
            <!-- Preview Table -->
            <div class="card">
                <div class="card-header pb-0 d-flex justify-content-between align-items-center">
                    <h6><i class="fas fa-table me-2"></i>Preview Data Bonus</h6>
                    <div>
                        <span class="badge bg-secondary me-2" id="periodeBadge">-</span>
                        <span class="badge bg-info" id="lapakBadge" style="display: none;">-</span>
                        <span class="badge bg-purple" id="penugasanBadge" style="display: none;">-</span>
                    </div>
                </div>
                <div class="card-body position-relative" style="min-height: 300px;">
                    
                    <!-- Loading State -->
                    <div id="loadingState" class="loading-overlay" style="display: none;">
                        <div class="spinner-border text-primary mb-3" role="status"><span class="visually-hidden">Loading...</span></div>
                        <p class="text-muted mb-0">Menghitung bonus...</p>
                    </div>
                    
                    <!-- Empty State -->
                    <div id="emptyState" class="text-center py-5">
                        <i class="fas fa-calculator fa-4x text-muted mb-3"></i>
                        <h5 class="text-muted">Belum Ada Data</h5>
                        <p class="text-sm text-muted mb-0">Pilih periode dan klik tombol <strong>"Preview Data"</strong> untuk melihat perhitungan bonus.</p>
                    </div>
                    
                    <!-- Error State -->
                    <div id="errorState" class="text-center py-5" style="display: none;">
                        <i class="fas fa-exclamation-circle fa-4x text-danger mb-3"></i>
                        <h5 class="text-danger">Terjadi Kesalahan</h5>
                        <p class="text-sm text-muted mb-2" id="errorMessage">-</p>
                        <button type="button" class="btn btn-sm btn-outline-primary" onclick="location.reload()"><i class="fas fa-redo me-1"></i>Refresh Halaman</button>
                    </div>
                    
                    <!-- Data Table -->
                    <div class="table-responsive" id="previewTable" style="display: none;">
                        <table class="table preview-table align-items-center mb-0">
                            <thead>
                                <tr>
                                    <th class="text-center" style="width: 40px;">No</th>
                                    <th>Karyawan</th>
                                    <th>Lapak</th>
                                    <th class="text-center">Penugasan</th>
                                    <th class="text-center">Hari Kerja</th>
                                    <th class="text-end">Total Omset</th>
                                    <th>Target</th>
                                    <th class="text-end">Bonus</th>
                                    <th class="text-end">Bensin</th>
                                    <th class="text-center">Status</th>
                                </tr>
                            </thead>
                            <tbody id="previewBody"></tbody>
                            <tfoot id="previewFoot" class="bg-light"></tfoot>
                        </table>
                    </div>
                    
                    <!-- Hasil Proses -->
                    <div id="hasilProses" style="display: none;">
                        <div class="alert alert-success">
                            <h5 class="alert-heading"><i class="fas fa-check-circle me-2"></i>Proses Selesai!</h5>
                            <p class="mb-0" id="hasilPesan">-</p>
                        </div>
                        <div class="row">
                            <div class="col-md-3 col-6 mb-3"><div class="card bg-success text-white"><div class="card-body text-center py-3"><h3 id="hasilSuccess" class="mb-1">0</h3><small>Berhasil Ditambah</small></div></div></div>
                            <div class="col-md-3 col-6 mb-3"><div class="card bg-info text-white"><div class="card-body text-center py-3"><h3 id="hasilUpdated" class="mb-1">0</h3><small>Berhasil Diupdate</small></div></div></div>
                            <div class="col-md-3 col-6 mb-3"><div class="card bg-warning text-dark"><div class="card-body text-center py-3"><h3 id="hasilSkipped" class="mb-1">0</h3><small>Dilewati</small></div></div></div>
                            <div class="col-md-3 col-6 mb-3"><div class="card bg-danger text-white"><div class="card-body text-center py-3"><h3 id="hasilFailed" class="mb-1">0</h3><small>Gagal</small></div></div></div>
                        </div>
                        <div class="text-center mt-3">
                            <a href="<?= base_url('bonus_bulanan'); ?>" class="btn btn-primary"><i class="fas fa-list me-2"></i>Lihat Data Bonus</a>
                            <a href="<?= base_url('bonus_bulanan/monitoring_omset'); ?>" class="btn btn-info"><i class="fas fa-chart-line me-2"></i>Monitoring Omset</a>
                            <a href="<?= base_url('bonus_bulanan/monitoring_bensin'); ?>" class="btn btn-warning"><i class="fas fa-gas-pump me-2"></i>Monitoring BBM</a>
                            <button type="button" class="btn btn-outline-secondary" id="btnReset2"><i class="fas fa-redo me-2"></i>Proses Ulang</button>
                        </div>
                    </div>
                    
                </div>
            </div>
            
        </div>
    </div>
</div>

<!-- Modal Proses per Lapak -->
<div class="modal fade" id="modalProsesLapak" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-store me-2"></i>Proses Bonus per Lapak</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Anda akan memproses bonus untuk semua karyawan di lapak:</p>
                <h5 class="text-primary" id="modalLapakNama">-</h5>
                <p class="text-muted mb-2">Periode: <strong id="modalPeriode">-</strong></p>
                <div class="alert alert-info py-2 small mb-0" id="modalBensinInfo">
                    <i class="fas fa-gas-pump me-1"></i>Uang Bensin Lapak: <strong id="modalUangBensin">Rp 0</strong>
                    <br><small class="text-muted">Akan dialokasikan ke karyawan Primary (PJ)</small>
                </div>
                <input type="hidden" id="modalLapakId" value="">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-success" id="btnConfirmProsesLapak"><i class="fas fa-play me-2"></i>Proses Sekarang</button>
            </div>
        </div>
    </div>
</div>

<!-- External JavaScript -->
<script src="<?= base_url('assets/js/custom/bonus_bulanan/proses.js') ?>"></script>

<!-- Configuration Script -->
<script>
if (typeof setProsesConfig === 'function') {
    setProsesConfig({
        baseUrl: <?= json_encode(base_url()) ?>,
        csrfName: <?= json_encode($this->security->get_csrf_token_name()) ?>,
        csrfHash: <?= json_encode($this->security->get_csrf_hash()) ?>
    });
}
</script>