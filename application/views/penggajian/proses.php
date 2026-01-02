<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<?php
/**
 * Proses Gaji View v3.6
 * Updated: 22 Desember 2025
 * - Integrated fuel rounding feature (bensin_slip)
 * - Shows bensin_asli vs bensin_slip comparison
 * - Displays rounding method per lapak
 */
?>

<link rel="stylesheet" href="<?= base_url('assets/css/custom/penggajian/proses.css'); ?>">

<div class="container-fluid py-4">
    
    <!-- Flash Messages -->
    <?php if ($this->session->flashdata('success')): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <button type="button" class="close" data-dismiss="alert">&times;</button>
        <i class="fas fa-check-circle me-2"></i><?= $this->session->flashdata('success'); ?>
    </div>
    <?php endif; ?>
    <?php if ($this->session->flashdata('error')): ?>
    <div class="alert alert-danger alert-dismissible fade show">
        <button type="button" class="close" data-dismiss="alert">&times;</button>
        <i class="fas fa-exclamation-circle me-2"></i><?= $this->session->flashdata('error'); ?>
    </div>
    <?php endif; ?>
    
    <!-- Progress Proses -->
    <?php if (isset($progress) && $progress->total_karyawan > 0): ?>
    <div class="row mb-4">
        <div class="col-12">
            <div class="card card-progress">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-auto">
                            <div class="progress-icon">
                                <i class="fas fa-tasks"></i>
                            </div>
                        </div>
                        <div class="col">
                            <h6 class="progress-title mb-1">Progress Proses Gaji Bulan Ini</h6>
                            <p class="progress-subtitle mb-2">
                                <strong><?= $progress->sudah_proses; ?></strong> dari <strong><?= $progress->total_karyawan; ?></strong> karyawan sudah diproses
                            </p>
                            <div class="progress">
                                <div class="progress-bar" role="progressbar" style="width: <?= $progress->persentase; ?>%;">
                                    <?= $progress->persentase; ?>%
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
    
    <!-- Statistik per Lapak -->
    <?php if (isset($statistik_lapak) && !empty($statistik_lapak)): ?>
    <div class="row mb-4">
        <div class="col-12">
            <div class="card card-statistik">
                <div class="card-header" data-toggle="collapse" data-target="#statistikLapak" style="cursor: pointer;">
                    <div class="d-flex justify-content-between align-items-center">
                        <h6 class="mb-0">
                            <i class="fas fa-store mr-2 text-info"></i>Statistik Gaji per Lapak
                            <span class="badge badge-info ml-2"><?= count($statistik_lapak); ?> Lapak</span>
                        </h6>
                        <i class="fas fa-chevron-down toggle-icon"></i>
                    </div>
                </div>
                <div class="collapse" id="statistikLapak">
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-sm table-hover mb-0">
                                <thead>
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
                                    <?php foreach ($statistik_lapak as $stat): ?>
                                    <tr>
                                        <td>
                                            <a href="<?= base_url('penggajian/detail_lapak/' . $stat->lapak_id); ?>" class="text-primary">
                                                <strong><?= htmlspecialchars($stat->nama_lapak ?? ''); ?></strong>
                                            </a>
                                            <br><small class="text-muted"><?= $stat->kode_lapak ?? ''; ?></small>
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
                                        <td class="text-right">Rp <?= number_format($stat->total_gaji ?? 0, 0, ',', '.'); ?></td>
                                        <td class="text-right text-success">Rp <?= number_format($stat->total_bonus ?? 0, 0, ',', '.'); ?></td>
                                        <td class="text-right text-info">
                                            Rp <?= number_format($stat->total_bensin ?? 0, 0, ',', '.'); ?>
                                            <?php if (isset($stat->total_bensin_selisih) && $stat->total_bensin_selisih > 0): ?>
                                            <br><small class="text-success">+<?= number_format($stat->total_bensin_selisih, 0, ',', '.'); ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-center">
                                            <?php 
                                            $metode = $stat->metode_pembulatan ?? 'ceil_5000';
                                            $metodeLabels = [
                                                'none' => 'Tidak',
                                                'round_5000' => '5rb',
                                                'round_10000' => '10rb',
                                                'ceil_5000' => '↑5rb',
                                                'ceil_10000' => '↑10rb',
                                                'manual' => 'Manual'
                                            ];
                                            $metodeClass = ($metode == 'none') ? 'badge-secondary' : 'badge-info';
                                            ?>
                                            <span class="badge <?= $metodeClass; ?>"><?= $metodeLabels[$metode] ?? $metode; ?></span>
                                        </td>
                                        <td class="text-right text-success">Rp <?= number_format($stat->total_bonus_tidak_libur ?? 0, 0, ',', '.'); ?></td>
                                        <td class="text-right">Rp <?= number_format($stat->rata_gaji ?? 0, 0, ',', '.'); ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
    
    <div class="row">
        <!-- Form Proses Gaji -->
        <div class="col-lg-4 col-md-5">
            <div class="card card-form mb-4">
                <div class="card-header">
                    <h6 class="mb-0"><i class="fas fa-cog mr-2"></i>Pengaturan Proses</h6>
                </div>
                <div class="card-body">
                    <form id="formProses">
                        <!-- CSRF Token -->
                        <input type="hidden" name="<?= $this->security->get_csrf_token_name(); ?>" value="<?= $this->security->get_csrf_hash(); ?>" id="csrf_token">
                        
                        <!-- Periode Row -->
                        <div class="form-section">
                            <div class="form-section-title">Periode Gaji</div>
                            <div class="row">
                                <div class="col-7">
                                    <label class="form-label">Bulan <span class="text-danger">*</span></label>
                                    <select class="form-control form-control-sm" name="bulan" id="bulan" required>
                                        <?php foreach ($bulan_list as $key => $nama): ?>
                                        <option value="<?= $key; ?>" <?= $key == $default_bulan ? 'selected' : ''; ?>>
                                            <?= $nama; ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-5">
                                    <label class="form-label">Tahun <span class="text-danger">*</span></label>
                                    <select class="form-control form-control-sm" name="tahun" id="tahun" required>
                                        <?php foreach ($tahun_list as $thn): ?>
                                        <option value="<?= $thn; ?>" <?= $thn == $default_tahun ? 'selected' : ''; ?>>
                                            <?= $thn; ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Filter Section -->
                        <div class="form-section">
                            <div class="form-section-title">Filter Data</div>
                            
                            <div class="form-group mb-3">
                                <label class="form-label">
                                    <i class="fas fa-sitemap mr-1 text-muted"></i>Divisi
                                </label>
                                <select class="form-control form-control-sm" name="divisi_id" id="divisi_id">
                                    <option value="">Semua Divisi</option>
                                    <?php if (!empty($divisi_list)): ?>
                                    <?php foreach ($divisi_list as $d): ?>
                                    <option value="<?= $d->id; ?>"><?= htmlspecialchars($d->nama_divisi); ?></option>
                                    <?php endforeach; ?>
                                    <?php endif; ?>
                                </select>
                            </div>
                            
                            <div class="form-group mb-3">
                                <label class="form-label">
                                    <i class="fas fa-store mr-1 text-info"></i>Lapak
                                </label>
                                <select class="form-control form-control-sm" name="lapak_id" id="lapak_id">
                                    <option value="">Semua Lapak</option>
                                    <?php if (!empty($lapak_list)): ?>
                                    <?php foreach ($lapak_list as $lpk): ?>
                                    <option value="<?= $lpk->id; ?>" 
                                            data-jenis="<?= $lpk->jenis_lokasi ?? ''; ?>"
                                            data-kode="<?= $lpk->kode_lapak; ?>"
                                            data-metode="<?= $lpk->metode_pembulatan ?? 'ceil_5000'; ?>">
                                        <?= htmlspecialchars($lpk->nama_lapak); ?> (<?= $lpk->kode_lapak; ?>)
                                    </option>
                                    <?php endforeach; ?>
                                    <?php endif; ?>
                                </select>
                                <small class="form-text text-muted">Filter berdasarkan penugasan lapak</small>
                            </div>
                            
                            <div class="form-group mb-0">
                                <label class="form-label">
                                    <i class="fas fa-users mr-1 text-primary"></i>Karyawan
                                </label>
                                <select class="form-control form-control-sm" name="karyawan_mode" id="karyawan_mode">
                                    <option value="all">Semua Karyawan Aktif</option>
                                    <option value="select">Pilih Karyawan Tertentu</option>
                                </select>
                            </div>
                        </div>
                        
                        <!-- Pilih Karyawan Wrapper -->
                        <div class="form-section" id="selectKaryawanWrapper" style="display: none;">
                            <div class="form-section-title">
                                Pilih Karyawan 
                                <span class="badge badge-secondary ml-1"><?= isset($karyawan_list) ? count($karyawan_list) : 0; ?></span>
                            </div>
                            <?php if (!empty($karyawan_list)): ?>
                            <div class="check-all-wrapper">
                                <div class="custom-control custom-checkbox">
                                    <input class="custom-control-input" type="checkbox" id="checkAll">
                                    <label class="custom-control-label" for="checkAll">Pilih Semua</label>
                                </div>
                            </div>
                            <div class="karyawan-list">
                                <?php foreach ($karyawan_list as $k): ?>
                                <div class="karyawan-item" 
                                     data-divisi="<?= $k->divisi_id; ?>" 
                                     data-lapak="<?= $k->lapak_id ?? ''; ?>">
                                    <div class="custom-control custom-checkbox">
                                        <input class="custom-control-input karyawan-check" type="checkbox" 
                                               name="karyawan_ids[]" value="<?= $k->id; ?>" 
                                               id="karyawan_<?= $k->id; ?>"
                                               data-divisi="<?= $k->divisi_id; ?>"
                                               data-lapak="<?= $k->lapak_id ?? ''; ?>">
                                        <label class="custom-control-label" for="karyawan_<?= $k->id; ?>">
                                            <span class="karyawan-nik"><?= $k->nik; ?></span>
                                            <span class="karyawan-nama"><?= htmlspecialchars($k->nama_lengkap); ?></span>
                                            <span class="karyawan-divisi"><?= htmlspecialchars($k->nama_divisi ?? '-'); ?></span>
                                            <?php if (!empty($k->nama_lapak)): ?>
                                            <span class="karyawan-lapak">
                                                <i class="fas fa-store"></i><?= htmlspecialchars($k->nama_lapak); ?>
                                            </span>
                                            <?php endif; ?>
                                        </label>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                            <div class="selected-info">
                                Dipilih: <strong id="selectedCount">0</strong> karyawan
                                <span id="filteredInfo" style="display: none;">
                                    (terlihat: <span id="visibleCount">0</span>)
                                </span>
                            </div>
                            <?php else: ?>
                            <div class="alert alert-warning mb-0">
                                <i class="fas fa-exclamation-triangle mr-2"></i>
                                Tidak ada karyawan aktif
                            </div>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Opsi -->
                        <div class="form-section">
                            <div class="form-section-title">Opsi</div>
                            <div class="custom-control custom-checkbox">
                                <input class="custom-control-input" type="checkbox" name="overwrite" id="overwrite" value="1">
                                <label class="custom-control-label" for="overwrite">
                                    Timpa data yang sudah ada (draft)
                                </label>
                            </div>
                        </div>
                        
                        <!-- Tombol Aksi -->
                        <div class="action-buttons">
                            <button type="button" class="btn btn-info" id="btnPreview">
                                <i class="fas fa-eye mr-1"></i>Preview Data
                            </button>
                            <button type="button" class="btn btn-success" id="btnProses" disabled>
                                <i class="fas fa-play mr-1"></i>Proses Gaji
                            </button>
                        </div>
                        
                    </form>
                    
                    <!-- Reset Periode -->
                    <div class="reset-section">
                        <div class="reset-title">
                            <i class="fas fa-exclamation-triangle mr-1"></i>Reset Periode
                        </div>
                        <p class="reset-desc">Hapus semua data gaji DRAFT pada periode yang dipilih.</p>
                        <button type="button" class="btn btn-outline-danger btn-sm" id="btnReset">
                            <i class="fas fa-trash mr-1"></i>Reset Data Gaji
                        </button>
                    </div>
                </div>
            </div>
            
            <!-- Info Komponen Gaji v3.6 -->
            <div class="card card-info-komponen">
                <div class="card-header">
                    <h6 class="mb-0"><i class="fas fa-info-circle mr-2"></i>Komponen Gaji v3.6</h6>
                </div>
                <div class="card-body">
                    <div class="komponen-group">
                        <div class="komponen-header success">
                            <i class="fas fa-plus-circle"></i> Pendapatan
                        </div>
                        <ul class="komponen-list">
                            <li>Gaji Pokok (Harian × Hari Kerja Efektif)</li>
                            <li>Bonus Omset Bulanan (tabel bonus_bulanan)</li>
                            <li class="highlight-fuel">
                                <strong><i class="fas fa-gas-pump mr-1"></i>Uang Bensin (Dibulatkan)</strong>
                                <br><small class="text-muted">= bensin_slip dari lapak.metode_pembulatan</small>
                            </li>
                            <li>Uang Bersih Alat (Rp 40.000/lapak)</li>
                            <li class="highlight">
                                <strong>Bonus Tidak Libur (MAX Rp 50.000)</strong>
                                <br><small class="text-muted">= sisa_jatah × 25.000, max 50K</small>
                            </li>
                        </ul>
                    </div>
                    <div class="komponen-group">
                        <div class="komponen-header danger">
                            <i class="fas fa-minus-circle"></i> Potongan
                        </div>
                        <ul class="komponen-list">
                            <li>Potongan Libur (libur > jatah × 25.000)</li>
                            <li>Potongan Alpha (alpha × 25.000)</li>
                            <li>Potongan Pinjaman/Kasbon</li>
                            <li>Potongan Lainnya</li>
                        </ul>
                    </div>
                    <div class="komponen-group">
                        <div class="komponen-header info">
                            <i class="fas fa-gas-pump"></i> Pembulatan Bensin
                        </div>
                        <ul class="komponen-list komponen-list-fuel">
                            <li><span class="badge badge-secondary">none</span> Tidak dibulatkan</li>
                            <li><span class="badge badge-info">round_5000</span> Ke Rp 5.000 terdekat</li>
                            <li><span class="badge badge-info">round_10000</span> Ke Rp 10.000 terdekat</li>
                            <li><span class="badge badge-success">ceil_5000</span> Keatas Rp 5.000 <strong>(Default)</strong></li>
                            <li><span class="badge badge-success">ceil_10000</span> Keatas Rp 10.000</li>
                            <li><span class="badge badge-warning">manual</span> Input manual</li>
                        </ul>
                    </div>
                    <div class="komponen-group">
                        <div class="komponen-header primary">
                            <i class="fas fa-calculator"></i> Formula
                        </div>
                        <div class="formula-box">
                            <code>GAJI_BERSIH = TOTAL_PENDAPATAN - TOTAL_POTONGAN</code>
                            <br><small class="text-muted">* Uang Bensin = bensin_slip (sudah dibulatkan)</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Preview dan Hasil -->
        <div class="col-lg-8 col-md-7">
            
            <!-- Summary Cards -->
            <div class="row mb-3" id="summaryCards" style="display: none;">
                <div class="col-6 col-lg-3 mb-2">
                    <div class="card card-summary">
                        <div class="card-body">
                            <div class="summary-icon primary">
                                <i class="fas fa-users"></i>
                            </div>
                            <div class="summary-content">
                                <div class="summary-value" id="summaryTotal">0</div>
                                <div class="summary-label">Total Karyawan</div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-lg-3 mb-2">
                    <div class="card card-summary">
                        <div class="card-body">
                            <div class="summary-icon success">
                                <i class="fas fa-arrow-up"></i>
                            </div>
                            <div class="summary-content">
                                <div class="summary-value text-success" id="summaryPendapatan">Rp 0</div>
                                <div class="summary-label">Total Pendapatan</div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-lg-3 mb-2">
                    <div class="card card-summary">
                        <div class="card-body">
                            <div class="summary-icon warning">
                                <i class="fas fa-arrow-down"></i>
                            </div>
                            <div class="summary-content">
                                <div class="summary-value text-warning" id="summaryPotongan">Rp 0</div>
                                <div class="summary-label">Total Potongan</div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-lg-3 mb-2">
                    <div class="card card-summary">
                        <div class="card-body">
                            <div class="summary-icon info">
                                <i class="fas fa-wallet"></i>
                            </div>
                            <div class="summary-content">
                                <div class="summary-value text-info" id="summaryBersih">Rp 0</div>
                                <div class="summary-label">Total Gaji Bersih</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Summary Bonus & Fuel Cards v3.6 -->
            <div class="row mb-3" id="summaryBonusCards" style="display: none;">
                <div class="col-12">
                    <div class="card card-summary-bonus">
                        <div class="card-body py-2">
                            <div class="d-flex flex-wrap justify-content-between align-items-center">
                                <div class="bonus-item">
                                    <span class="bonus-label"><i class="fas fa-calendar-check text-success mr-1"></i>Bonus Tidak Libur:</span>
                                    <span class="bonus-value text-success" id="summaryBonusTidakLibur">Rp 0</span>
                                    <small class="text-muted ml-1">(max 50K/orang)</small>
                                </div>
                                <div class="bonus-item">
                                    <span class="bonus-label"><i class="fas fa-tools text-primary mr-1"></i>Bersih Alat:</span>
                                    <span class="bonus-value text-primary" id="summaryBersihAlat">Rp 0</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Summary Fuel Rounding v3.6 -->
            <div class="row mb-3" id="summaryFuelCards" style="display: none;">
                <div class="col-12">
                    <div class="card card-summary-fuel">
                        <div class="card-header py-2">
                            <h6 class="mb-0"><i class="fas fa-gas-pump mr-2 text-info"></i>Ringkasan Uang Bensin (Dibulatkan)</h6>
                        </div>
                        <div class="card-body py-2">
                            <div class="row">
                                <div class="col-md-4 mb-2 mb-md-0">
                                    <div class="fuel-stat">
                                        <div class="fuel-stat-label">Bensin Asli</div>
                                        <div class="fuel-stat-value text-muted" id="summaryBensinAsli">Rp 0</div>
                                        <small class="text-muted">Sebelum dibulatkan</small>
                                    </div>
                                </div>
                                <div class="col-md-4 mb-2 mb-md-0">
                                    <div class="fuel-stat">
                                        <div class="fuel-stat-label">Bensin Slip</div>
                                        <div class="fuel-stat-value text-info" id="summaryBensinSlip">Rp 0</div>
                                        <small class="text-info">Nilai di slip gaji</small>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="fuel-stat">
                                        <div class="fuel-stat-label">Selisih Pembulatan</div>
                                        <div class="fuel-stat-value text-success" id="summaryBensinSelisih">+Rp 0</div>
                                        <small class="text-success">Keuntungan karyawan</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Lapak Filter Info -->
            <div id="lapakFilterInfo" class="mb-3" style="display: none;">
                <div class="filter-active-alert">
                    <div class="filter-info">
                        <i class="fas fa-filter mr-2"></i>
                        Filter Lapak: <strong id="lapakFilterName">-</strong>
                        <span class="badge badge-dark ml-2" id="lapakFilterKode">-</span>
                        <span class="badge badge-info ml-1" id="lapakFilterMetode">-</span>
                    </div>
                    <button type="button" class="btn btn-sm btn-light" id="btnClearLapakFilter">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            </div>
            
            <!-- Preview Table -->
            <div class="card card-preview">
                <div class="card-header">
                    <div class="d-flex justify-content-between align-items-center">
                        <h6 class="mb-0"><i class="fas fa-table mr-2"></i>Preview Data Gaji</h6>
                        <span class="badge badge-secondary" id="periodeBadge">-</span>
                    </div>
                </div>
                <div class="card-body">
                    
                    <!-- Loading State -->
                    <div id="loadingState" class="state-container" style="display: none;">
                        <div class="spinner-border text-primary" role="status"></div>
                        <p>Menghitung komponen gaji...</p>
                    </div>
                    
                    <!-- Empty State -->
                    <div id="emptyState" class="state-container">
                        <div class="state-icon">
                            <i class="fas fa-calculator"></i>
                        </div>
                        <h5>Belum Ada Data</h5>
                        <p>Pilih periode dan klik tombol "Preview Data" untuk melihat perhitungan gaji.</p>
                        <p class="text-muted small"><i class="fas fa-gas-pump mr-1"></i>Uang bensin akan otomatis dibulatkan sesuai metode per lapak.</p>
                    </div>
                    
                    <!-- Error State -->
                    <div id="errorState" class="state-container error" style="display: none;">
                        <div class="state-icon error">
                            <i class="fas fa-exclamation-circle"></i>
                        </div>
                        <h5>Terjadi Kesalahan</h5>
                        <p id="errorMessage">-</p>
                        <button type="button" class="btn btn-sm btn-outline-primary" onclick="location.reload()">
                            <i class="fas fa-redo mr-1"></i>Refresh Halaman
                        </button>
                    </div>
                    
                    <!-- Data Table -->
                    <div class="table-responsive" id="previewTable" style="display: none;">
                        <table class="table table-preview">
                            <thead>
                                <tr>
                                    <th class="text-center" width="40">No</th>
                                    <th>Karyawan</th>
                                    <th>Lapak</th>
                                    <th class="text-center">Hari</th>
                                    <th class="text-right">Gaji Pokok</th>
                                    <th class="text-right">Bonus</th>
                                    <th class="text-right">Bensin</th>
                                    <th class="text-right">Tunjangan</th>
                                    <th class="text-right">Potongan</th>
                                    <th class="text-right">Gaji Bersih</th>
                                    <th class="text-center">Status</th>
                                </tr>
                            </thead>
                            <tbody id="previewBody">
                            </tbody>
                        </table>
                    </div>
                    
                    <!-- Hasil Proses -->
                    <div id="hasilProses" style="display: none;">
                        <div class="alert alert-success mb-4">
                            <div class="alert-icon">
                                <i class="fas fa-check-circle"></i>
                            </div>
                            <div class="alert-content">
                                <h5>Proses Selesai!</h5>
                                <p id="hasilPesan">-</p>
                            </div>
                        </div>
                        <div class="row mb-4">
                            <div class="col-6 col-md-3 mb-2">
                                <div class="result-card success">
                                    <div class="result-value" id="hasilSuccess">0</div>
                                    <div class="result-label">Berhasil Dibuat</div>
                                </div>
                            </div>
                            <div class="col-6 col-md-3 mb-2">
                                <div class="result-card info">
                                    <div class="result-value" id="hasilUpdated">0</div>
                                    <div class="result-label">Berhasil Diupdate</div>
                                </div>
                            </div>
                            <div class="col-6 col-md-3 mb-2">
                                <div class="result-card warning">
                                    <div class="result-value" id="hasilSkipped">0</div>
                                    <div class="result-label">Dilewati</div>
                                </div>
                            </div>
                            <div class="col-6 col-md-3 mb-2">
                                <div class="result-card danger">
                                    <div class="result-value" id="hasilFailed">0</div>
                                    <div class="result-label">Gagal</div>
                                </div>
                            </div>
                        </div>
                        <div class="result-actions">
                            <a href="<?= base_url('penggajian'); ?>" class="btn btn-primary btn-sm">
                                <i class="fas fa-list mr-1"></i>Lihat Data Gaji
                            </a>
                            <a href="<?= base_url('penggajian/approval'); ?>" class="btn btn-warning btn-sm">
                                <i class="fas fa-check-double mr-1"></i>Approval
                            </a>
                            <a href="<?= base_url('penggajian/laporan_lapak'); ?>" class="btn btn-info btn-sm">
                                <i class="fas fa-store mr-1"></i>Laporan Lapak
                            </a>
                            <button type="button" class="btn btn-outline-secondary btn-sm" id="btnReset2">
                                <i class="fas fa-redo mr-1"></i>Proses Ulang
                            </button>
                        </div>
                    </div>
                    
                </div>
            </div>
            
        </div>
    </div>
</div>

<!-- JavaScript Configuration -->
<script>
var prosesGajiConfig = {
    baseUrl: '<?= base_url(); ?>',
    csrfName: '<?= $this->security->get_csrf_token_name(); ?>',
    csrfHash: '<?= $this->security->get_csrf_hash(); ?>',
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
<script src="<?= base_url('assets/js/custom/penggajian/proses.js'); ?>"></script>