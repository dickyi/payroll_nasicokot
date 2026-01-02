<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>

<?php
/**
 * View: cetak.php
 * Cetak slip gaji - batch print
 * - Warna solid (tanpa gradient)
 * - Layout presisi
 * - Integrasi lapak
 * - Fixed: duplikat judul, checkbox, badge width
 */

// Default values
$bulan_list = isset($bulan_list) ? $bulan_list : [
    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
];
$tahun_list = isset($tahun_list) ? $tahun_list : [date('Y'), date('Y')-1, date('Y')-2];
$penggajian_list = isset($penggajian_list) ? $penggajian_list : [];
$lapak_list = isset($lapak_list) ? $lapak_list : [];
$filter = isset($filter) ? $filter : ['bulan' => date('n'), 'tahun' => date('Y'), 'status' => '', 'lapak_id' => ''];
?>

<style>
/* ========================================
   CETAK SLIP GAJI - SIMPLE & PRECISE
   ======================================== */

/* Info Card - Menggantikan Page Header untuk menghindari duplikasi */
.info-card {
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    padding: 20px;
    margin-bottom: 20px;
}
.info-card-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding-bottom: 14px;
    border-bottom: 1px solid #e2e8f0;
    margin-bottom: 16px;
}
.info-card-header h6 {
    margin: 0;
    font-weight: 600;
    font-size: 0.9rem;
    color: #0891b2;
}
.info-card-header h6 i {
    margin-right: 8px;
}
.info-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 20px;
}
.info-item {
    display: flex;
    align-items: flex-start;
    gap: 12px;
}
.info-icon {
    width: 36px;
    height: 36px;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 0.9rem;
    flex-shrink: 0;
}
.info-icon.success { background: #dcfce7; color: #16a34a; }
.info-icon.primary { background: #dbeafe; color: #2563eb; }
.info-icon.warning { background: #fef3c7; color: #d97706; }
.info-content h6 {
    margin: 0 0 4px 0;
    font-size: 0.85rem;
    font-weight: 600;
    color: #1e293b;
}
.info-content p {
    margin: 0;
    font-size: 0.75rem;
    color: #64748b;
}

/* Filter Card */
.filter-card {
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    margin-bottom: 20px;
    overflow: hidden;
}
.filter-header {
    background: #f8fafc;
    padding: 14px 20px;
    border-bottom: 1px solid #e2e8f0;
    display: flex;
    justify-content: space-between;
    align-items: center;
    cursor: pointer;
}
.filter-header h6 {
    margin: 0;
    font-weight: 600;
    font-size: 0.9rem;
    color: #1e293b;
}
.filter-header h6 i {
    margin-right: 8px;
    color: #64748b;
}
.filter-toggle {
    background: none;
    border: none;
    color: #64748b;
    cursor: pointer;
    padding: 4px 8px;
}
.filter-body {
    padding: 20px;
}
.filter-body.collapsed {
    display: none;
}
.filter-row {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
    align-items: flex-end;
}
.filter-group {
    display: flex;
    flex-direction: column;
    gap: 4px;
}
.filter-group.bulan { flex: 0 0 150px; }
.filter-group.tahun { flex: 0 0 100px; }
.filter-group.status { flex: 0 0 140px; }
.filter-group.lapak { flex: 0 0 180px; }
.filter-group.action { flex: 0 0 auto; }
.filter-label {
    font-size: 0.7rem;
    color: #64748b;
    text-transform: uppercase;
    letter-spacing: 0.3px;
    font-weight: 600;
}
.filter-select {
    height: 36px;
    font-size: 0.8rem;
    border: 1px solid #e2e8f0;
    border-radius: 6px;
    padding: 0 10px;
    background: #fff;
}
.filter-select:focus {
    border-color: #5a67d8;
    box-shadow: 0 0 0 3px rgba(90,103,216,0.1);
    outline: none;
}
.btn-filter {
    height: 36px;
    padding: 0 16px;
    background: #3b82f6;
    color: #fff;
    border: none;
    border-radius: 6px;
    font-size: 0.8rem;
    font-weight: 500;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    cursor: pointer;
}
.btn-filter:hover {
    background: #2563eb;
}
.btn-reset {
    height: 36px;
    padding: 0 12px;
    background: #f1f5f9;
    color: #64748b;
    border: 1px solid #e2e8f0;
    border-radius: 6px;
    font-size: 0.8rem;
    cursor: pointer;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
}
.btn-reset:hover {
    background: #e2e8f0;
    color: #475569;
    text-decoration: none;
}

/* Data Card */
.data-card {
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    overflow: hidden;
}
.data-card-header {
    background: #5a67d8;
    padding: 16px 20px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 10px;
}
.data-card-header h6 {
    margin: 0;
    font-weight: 600;
    font-size: 0.95rem;
    color: #fff;
}
.data-card-header h6 i {
    margin-right: 8px;
}
.header-actions {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
}
.btn-cetak {
    padding: 8px 14px;
    border-radius: 6px;
    font-size: 0.8rem;
    font-weight: 500;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    border: none;
    cursor: pointer;
    transition: all 0.15s ease;
}
.btn-cetak.primary {
    background: #16a34a;
    color: #fff;
}
.btn-cetak.primary:hover {
    background: #15803d;
}
.btn-cetak.secondary {
    background: rgba(255,255,255,0.2);
    color: #fff;
    border: 1px solid rgba(255,255,255,0.3);
}
.btn-cetak.secondary:hover {
    background: rgba(255,255,255,0.3);
}
.btn-cetak .count {
    background: rgba(255,255,255,0.25);
    padding: 2px 8px;
    border-radius: 4px;
    font-size: 0.75rem;
    min-width: 24px;
    text-align: center;
}

/* Table */
.table-cetak {
    margin-bottom: 0;
    width: 100%;
}
.table-cetak thead th {
    background: #f8fafc;
    border-bottom: 2px solid #e2e8f0;
    font-size: 0.7rem;
    text-transform: uppercase;
    letter-spacing: 0.3px;
    color: #64748b;
    padding: 12px 14px;
    font-weight: 600;
}
.table-cetak tbody td {
    padding: 14px;
    vertical-align: middle;
    border-bottom: 1px solid #f1f5f9;
    font-size: 0.85rem;
}
.table-cetak tbody tr:hover {
    background: #f8fafc;
}
.table-cetak tbody tr.selected {
    background: #eff6ff;
}
.table-cetak tbody tr:last-child td {
    border-bottom: none;
}
.table-cetak tfoot td {
    background: #f8fafc;
    padding: 14px;
    font-weight: 600;
    border-top: 2px solid #e2e8f0;
}

/* Checkbox Custom - FIXED */
.check-cell {
    width: 50px;
    text-align: center;
}
.custom-check {
    width: 20px;
    height: 20px;
    border: 2px solid #cbd5e1;
    border-radius: 4px;
    cursor: pointer;
    appearance: none;
    -webkit-appearance: none;
    -moz-appearance: none;
    transition: all 0.15s ease;
    display: inline-block;
    vertical-align: middle;
    position: relative;
    background: #fff;
}
.custom-check:checked {
    background: #5a67d8;
    border-color: #5a67d8;
}
.custom-check:checked::after {
    content: '';
    position: absolute;
    left: 5px;
    top: 2px;
    width: 6px;
    height: 10px;
    border: solid white;
    border-width: 0 2px 2px 0;
    transform: rotate(45deg);
}
.custom-check:hover {
    border-color: #5a67d8;
}
.custom-check:focus {
    outline: none;
    box-shadow: 0 0 0 3px rgba(90,103,216,0.2);
}

/* Karyawan Info */
.karyawan-info {
    display: flex;
    align-items: center;
    gap: 12px;
}
.karyawan-avatar {
    width: 40px;
    height: 40px;
    border-radius: 8px;
    background: #5a67d8;
    color: #fff;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 600;
    font-size: 0.8rem;
    flex-shrink: 0;
}
.karyawan-detail h6 {
    margin: 0 0 2px 0;
    font-size: 0.85rem;
    font-weight: 600;
    color: #1e293b;
}
.karyawan-detail .lapak-info {
    display: flex;
    align-items: center;
    gap: 6px;
    margin-top: 4px;
}
.karyawan-detail .lapak-name {
    color: #0891b2;
    font-size: 0.75rem;
    display: inline-flex;
    align-items: center;
    gap: 4px;
}

/* Badge Kode & NIK */
.badge-kode {
    background: #f1f5f9;
    color: #475569;
    font-size: 0.75rem;
    padding: 4px 10px;
    border-radius: 4px;
    font-weight: 600;
    font-family: 'SF Mono', 'Consolas', monospace;
}
.badge-nik {
    background: #dbeafe;
    color: #1e40af;
    font-size: 0.75rem;
    padding: 4px 10px;
    border-radius: 4px;
    font-weight: 600;
}

/* Badge Status - FIXED WIDTH */
.badge-status {
    display: inline-block;
    width: 90px;
    text-align: center;
    font-size: 0.7rem;
    padding: 5px 0;
    border-radius: 4px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.3px;
}
.badge-draft { 
    background: #f1f5f9; 
    color: #64748b;
    border: 1px solid #e2e8f0;
}
.badge-approved { 
    background: #fef3c7; 
    color: #92400e;
    border: 1px solid #fcd34d;
}
.badge-paid { 
    background: #dcfce7; 
    color: #166534;
    border: 1px solid #86efac;
}
.badge-sent { 
    background: #dbeafe; 
    color: #1e40af;
    border: 1px solid #93c5fd;
}

/* Badge Jenis Lokasi - FIXED WIDTH */
.badge-jenis {
    display: inline-block;
    width: 80px;
    text-align: center;
    font-size: 0.65rem;
    padding: 3px 0;
    border-radius: 4px;
    font-weight: 600;
}
.badge-pasar { 
    background: #dcfce7; 
    color: #166534;
    border: 1px solid #86efac;
}
.badge-kampus { 
    background: #cffafe; 
    color: #0e7490;
    border: 1px solid #67e8f9;
}
.badge-perumahan { 
    background: #fef3c7; 
    color: #92400e;
    border: 1px solid #fcd34d;
}
.badge-perkantoran { 
    background: #dbeafe; 
    color: #1e40af;
    border: 1px solid #93c5fd;
}

/* Money Value */
.money-value {
    font-family: 'SF Mono', 'Consolas', monospace;
    font-weight: 600;
    color: #16a34a;
}

/* Action Buttons */
.action-buttons {
    display: flex;
    gap: 6px;
    justify-content: center;
}
.btn-action {
    width: 32px;
    height: 32px;
    border-radius: 6px;
    border: 1px solid;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 0.75rem;
    cursor: pointer;
    transition: all 0.15s ease;
    text-decoration: none;
    background: #fff;
}
.btn-action.view {
    border-color: #0891b2;
    color: #0891b2;
}
.btn-action.view:hover {
    background: #0891b2;
    color: #fff;
}
.btn-action.print {
    border-color: #2563eb;
    color: #2563eb;
}
.btn-action.print:hover {
    background: #2563eb;
    color: #fff;
}
.btn-action.download {
    border-color: #16a34a;
    color: #16a34a;
}
.btn-action.download:hover {
    background: #16a34a;
    color: #fff;
}

/* Empty State */
.empty-state {
    text-align: center;
    padding: 60px 20px;
    color: #64748b;
}
.empty-state i {
    font-size: 4rem;
    margin-bottom: 16px;
    opacity: 0.3;
    color: #94a3b8;
}
.empty-state h5 {
    margin-bottom: 8px;
    color: #475569;
    font-weight: 600;
}
.empty-state p {
    margin-bottom: 16px;
    font-size: 0.85rem;
}
.btn-empty {
    background: #5a67d8;
    color: #fff;
    border: none;
    padding: 10px 20px;
    border-radius: 6px;
    font-size: 0.85rem;
    font-weight: 500;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    text-decoration: none;
}
.btn-empty:hover {
    background: #4c51bf;
    color: #fff;
    text-decoration: none;
}

/* Footer */
.data-card-footer {
    background: #f8fafc;
    padding: 14px 20px;
    border-top: 1px solid #e2e8f0;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 10px;
}
.footer-info {
    font-size: 0.8rem;
    color: #64748b;
}
.footer-actions {
    display: flex;
    gap: 8px;
}
.footer-actions .btn-cetak.primary {
    background: #16a34a;
}
.footer-actions .btn-cetak.secondary {
    background: #0891b2;
    color: #fff;
    border: none;
}

/* Alert */
.alert-custom {
    border-radius: 8px;
    border: none;
    font-size: 0.85rem;
    padding: 12px 16px;
    margin-bottom: 20px;
}

/* Loading Modal */
.loading-modal .modal-content {
    background: transparent;
    border: none;
    box-shadow: none;
}
.loading-box {
    background: #fff;
    border-radius: 12px;
    padding: 30px;
    text-align: center;
}
.loading-spinner {
    width: 50px;
    height: 50px;
    border: 4px solid #e2e8f0;
    border-top-color: #5a67d8;
    border-radius: 50%;
    animation: spin 1s linear infinite;
    margin: 0 auto 16px;
}
@keyframes spin {
    to { transform: rotate(360deg); }
}
.loading-box h5 {
    margin: 0 0 4px 0;
    font-weight: 600;
    color: #1e293b;
}
.loading-box p {
    margin: 0;
    color: #64748b;
    font-size: 0.85rem;
}

/* Responsive */
@media (max-width: 992px) {
    .info-grid {
        grid-template-columns: repeat(2, 1fr);
    }
    .filter-group {
        flex: 1 1 calc(50% - 6px);
    }
}
@media (max-width: 768px) {
    .info-grid {
        grid-template-columns: 1fr;
    }
    .filter-group {
        flex: 1 1 100%;
    }
    .data-card-header {
        flex-direction: column;
        align-items: flex-start;
    }
    .header-actions {
        width: 100%;
        justify-content: flex-end;
    }
    .karyawan-avatar {
        width: 36px;
        height: 36px;
        font-size: 0.75rem;
    }
    .badge-status {
        width: 75px;
        font-size: 0.6rem;
    }
    .badge-jenis {
        width: 70px;
        font-size: 0.6rem;
    }
}
</style>

<!-- Main content -->
<section class="content">
    <div class="container-fluid py-4">
        
        <!-- Alert Messages -->
        <?php if ($this->session->flashdata('success')): ?>
        <div class="alert alert-success alert-custom alert-dismissible fade show">
            <i class="fas fa-check-circle me-2"></i><?= $this->session->flashdata('success'); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>
        
        <?php if ($this->session->flashdata('error')): ?>
        <div class="alert alert-danger alert-custom alert-dismissible fade show">
            <i class="fas fa-exclamation-circle me-2"></i><?= $this->session->flashdata('error'); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>

        <!-- Info Card -->
        <div class="info-card">
            <div class="info-card-header">
                <h6><i class="fas fa-info-circle"></i>Informasi Cetak Slip Gaji</h6>
            </div>
            <div class="info-grid">
                <div class="info-item">
                    <div class="info-icon success">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="info-content">
                        <h6>Pilih Slip yang Ingin Dicetak</h6>
                        <p>Centang slip gaji yang ingin dicetak, bisa satu atau banyak sekaligus</p>
                    </div>
                </div>
                <div class="info-item">
                    <div class="info-icon primary">
                        <i class="fas fa-print"></i>
                    </div>
                    <div class="info-content">
                        <h6>Print atau Download PDF</h6>
                        <p>Setelah dipilih, klik tombol "Cetak Terpilih" untuk print atau download</p>
                    </div>
                </div>
                <div class="info-item">
                    <div class="info-icon warning">
                        <i class="fas fa-filter"></i>
                    </div>
                    <div class="info-content">
                        <h6>Filter Berdasarkan Periode</h6>
                        <p>Gunakan filter untuk memilih periode bulan, status, dan lapak</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filter Card -->
        <div class="filter-card">
            <div class="filter-header" onclick="toggleFilter()">
                <h6><i class="fas fa-filter"></i>Filter Periode</h6>
                <button type="button" class="filter-toggle" id="filterToggleBtn">
                    <i class="fas fa-chevron-down" id="filterToggleIcon"></i>
                </button>
            </div>
            <div class="filter-body" id="filterBody">
                <form method="get" action="<?= base_url('penggajian/cetak'); ?>" id="filterForm">
                    <div class="filter-row">
                        <div class="filter-group bulan">
                            <label class="filter-label">Bulan</label>
                            <select name="bulan" class="filter-select" style="width: 100%;">
                                <?php foreach($bulan_list as $key => $nama): ?>
                                <option value="<?= $key; ?>" <?= ($filter['bulan'] == $key) ? 'selected' : ''; ?>>
                                    <?= $nama; ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="filter-group tahun">
                            <label class="filter-label">Tahun</label>
                            <select name="tahun" class="filter-select" style="width: 100%;">
                                <?php foreach($tahun_list as $thn): ?>
                                <option value="<?= $thn; ?>" <?= ($filter['tahun'] == $thn) ? 'selected' : ''; ?>>
                                    <?= $thn; ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="filter-group status">
                            <label class="filter-label">Status</label>
                            <select name="status" class="filter-select" style="width: 100%;">
                                <option value="">Semua Status</option>
                                <option value="draft" <?= ($filter['status'] == 'draft') ? 'selected' : ''; ?>>Draft</option>
                                <option value="approved" <?= ($filter['status'] == 'approved') ? 'selected' : ''; ?>>Approved</option>
                                <option value="paid" <?= ($filter['status'] == 'paid') ? 'selected' : ''; ?>>Paid</option>
                                <option value="sent" <?= ($filter['status'] == 'sent') ? 'selected' : ''; ?>>Sent</option>
                            </select>
                        </div>
                        
                        <?php if (!empty($lapak_list)): ?>
                        <div class="filter-group lapak">
                            <label class="filter-label"><i class="fas fa-store me-1"></i>Lapak</label>
                            <select name="lapak_id" class="filter-select" style="width: 100%;">
                                <option value="">Semua Lapak</option>
                                <?php foreach($lapak_list as $l): ?>
                                <option value="<?= $l->id; ?>" <?= (isset($filter['lapak_id']) && $filter['lapak_id'] == $l->id) ? 'selected' : ''; ?>>
                                    <?= $l->nama_lapak ?? $l->nama; ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <?php endif; ?>
                        
                        <div class="filter-group action">
                            <label class="filter-label">&nbsp;</label>
                            <div style="display: flex; gap: 8px;">
                                <button type="submit" class="btn-filter">
                                    <i class="fas fa-search"></i> Filter
                                </button>
                                <a href="<?= base_url('penggajian/cetak'); ?>" class="btn-reset">
                                    <i class="fas fa-redo"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Main Card -->
        <div class="data-card">
            <div class="data-card-header">
                <h6>
                    <i class="fas fa-file-invoice"></i>
                    Daftar Slip Gaji - <?= $bulan_list[$filter['bulan']]; ?> <?= $filter['tahun']; ?>
                </h6>
                <div class="header-actions">
                    <button type="button" class="btn-cetak primary" id="btnCetakTerpilih">
                        <i class="fas fa-print"></i> Cetak Terpilih <span class="count" id="selectedCount">0</span>
                    </button>
                    <button type="button" class="btn-cetak secondary" id="btnCetakSemua">
                        <i class="fas fa-file-pdf"></i> Cetak Semua
                    </button>
                </div>
            </div>
            
            <?php if (!empty($penggajian_list)): ?>
            <div class="table-responsive">
                <table class="table table-cetak" id="slipTable">
                    <thead>
                        <tr>
                            <th class="check-cell">
                                <input type="checkbox" class="custom-check" id="checkAll">
                            </th>
                            <th width="4%">No</th>
                            <th width="11%">Kode Gaji</th>
                            <th width="8%">NIK</th>
                            <th width="24%">Karyawan</th>
                            <th width="10%">Divisi</th>
                            <th width="10%" class="text-center">Status</th>
                            <th width="13%" class="text-end">Gaji Bersih</th>
                            <th width="10%" class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $no = 1; foreach($penggajian_list as $p): 
                            // Get lapak info
                            $lapak_nama = '';
                            $lapak_jenis = '';
                            if (!empty($p->nama_lapak)) {
                                $lapak_nama = $p->nama_lapak;
                            } elseif (!empty($p->lapak_utama)) {
                                $lapak_nama = $p->lapak_utama;
                            }
                            if (!empty($p->jenis_lokasi_lapak)) {
                                $lapak_jenis = $p->jenis_lokasi_lapak;
                            } elseif (!empty($p->jenis_lokasi)) {
                                $lapak_jenis = $p->jenis_lokasi;
                            }
                            
                            // Jenis class
                            $jenisClass = 'badge-pasar';
                            if ($lapak_jenis == 'kampus') $jenisClass = 'badge-kampus';
                            elseif ($lapak_jenis == 'perumahan') $jenisClass = 'badge-perumahan';
                            elseif ($lapak_jenis == 'perkantoran') $jenisClass = 'badge-perkantoran';
                            
                            // Status class
                            $statusClass = 'badge-draft';
                            switch($p->status) {
                                case 'approved': $statusClass = 'badge-approved'; break;
                                case 'paid': $statusClass = 'badge-paid'; break;
                                case 'sent': $statusClass = 'badge-sent'; break;
                            }
                        ?>
                        <tr data-id="<?= $p->id; ?>">
                            <td class="check-cell">
                                <input type="checkbox" 
                                       class="custom-check slip-checkbox" 
                                       value="<?= $p->id; ?>"
                                       data-nama="<?= htmlspecialchars($p->nama_karyawan); ?>"
                                       data-lapak="<?= htmlspecialchars($lapak_nama); ?>">
                            </td>
                            <td><?= $no++; ?></td>
                            <td>
                                <span class="badge-kode"><?= $p->kode_gaji; ?></span>
                            </td>
                            <td>
                                <span class="badge-nik"><?= $p->nik; ?></span>
                            </td>
                            <td>
                                <div class="karyawan-info">
                                    <div class="karyawan-avatar">
                                        <?= strtoupper(substr($p->nama_karyawan ?? 'K', 0, 2)); ?>
                                    </div>
                                    <div class="karyawan-detail">
                                        <h6><?= $p->nama_karyawan; ?></h6>
                                        <?php if (!empty($lapak_nama)): ?>
                                        <div class="lapak-info">
                                            <span class="lapak-name">
                                                <i class="fas fa-store"></i> <?= $lapak_nama; ?>
                                            </span>
                                            <?php if (!empty($lapak_jenis)): ?>
                                            <span class="badge-jenis <?= $jenisClass; ?>"><?= ucfirst($lapak_jenis); ?></span>
                                            <?php endif; ?>
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <small style="color: #64748b;"><?= $p->nama_divisi; ?></small>
                            </td>
                            <td class="text-center">
                                <span class="badge-status <?= $statusClass; ?>">
                                    <?= strtoupper($p->status); ?>
                                </span>
                            </td>
                            <td class="text-end">
                                <span class="money-value">
                                    Rp <?= number_format($p->gaji_bersih, 0, ',', '.'); ?>
                                </span>
                            </td>
                            <td>
                                <div class="action-buttons">
                                    <a href="<?= base_url('penggajian/detail/' . $p->id); ?>" 
                                       class="btn-action view" title="Detail">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <button type="button" 
                                            class="btn-action print btn-print-single"
                                            data-id="<?= $p->id; ?>"
                                            data-nama="<?= htmlspecialchars($p->nama_karyawan); ?>"
                                            title="Print Slip">
                                        <i class="fas fa-print"></i>
                                    </button>
                                    <button type="button" 
                                            class="btn-action download btn-download-single"
                                            data-id="<?= $p->id; ?>"
                                            data-nama="<?= htmlspecialchars($p->nama_karyawan); ?>"
                                            title="Download PDF">
                                        <i class="fas fa-file-pdf"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="7" class="text-end"><strong>Total Gaji Bersih:</strong></td>
                            <td class="text-end">
                                <span class="money-value" style="font-size: 1rem;">
                                    Rp <?= number_format(array_sum(array_column($penggajian_list, 'gaji_bersih')), 0, ',', '.'); ?>
                                </span>
                            </td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
            
            <div class="data-card-footer">
                <div class="footer-info">
                    Menampilkan <strong><?= count($penggajian_list); ?></strong> slip gaji
                </div>
                <div class="footer-actions">
                    <button type="button" class="btn-cetak primary" id="btnCetakTerpilih2">
                        <i class="fas fa-print"></i> Cetak Terpilih <span class="count" id="selectedCount2">0</span>
                    </button>
                    <button type="button" class="btn-cetak secondary" id="btnCetakSemua2">
                        <i class="fas fa-file-pdf"></i> Cetak Semua
                    </button>
                </div>
            </div>
            
            <?php else: ?>
            
            <!-- Empty State -->
            <div class="empty-state">
                <i class="fas fa-file-invoice"></i>
                <h5>Tidak Ada Data Slip Gaji</h5>
                <p>Belum ada data gaji untuk periode <strong><?= $bulan_list[$filter['bulan']]; ?> <?= $filter['tahun']; ?></strong></p>
                <a href="<?= base_url('penggajian/proses'); ?>" class="btn-empty">
                    <i class="fas fa-calculator"></i> Proses Gaji
                </a>
            </div>
            
            <?php endif; ?>
        </div>

    </div>
</section>

<!-- Loading Modal -->
<div class="modal fade loading-modal" id="loadingModal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="loading-box">
                <div class="loading-spinner"></div>
                <h5>Memproses slip gaji...</h5>
                <p>Mohon tunggu sebentar</p>
            </div>
        </div>
    </div>
</div>

<!-- JavaScript - FIXED CHECKBOX -->
<script type="text/javascript">
(function() {
    var baseUrl = '<?= base_url(); ?>';
    
    function init() {
        console.log('=== Cetak Slip Gaji Page Ready ===');
        
        var $ = jQuery;
        
        // ============================================
        // UPDATE SELECTED COUNT
        // ============================================
        function updateSelectedCount() {
            var count = $('.slip-checkbox:checked').length;
            $('#selectedCount, #selectedCount2').text(count);
            
            // Highlight selected rows
            $('.slip-checkbox').each(function() {
                var row = $(this).closest('tr');
                if ($(this).is(':checked')) {
                    row.addClass('selected');
                } else {
                    row.removeClass('selected');
                }
            });
            
            console.log('Selected count:', count);
        }
        
        // ============================================
        // CHECK ALL FUNCTIONALITY - FIXED
        // ============================================
        $('#checkAll').on('click', function(e) {
            e.stopPropagation();
            var isChecked = $(this).is(':checked');
            console.log('Check All clicked, isChecked:', isChecked);
            
            $('.slip-checkbox').each(function() {
                $(this).prop('checked', isChecked);
            });
            
            updateSelectedCount();
        });
        
        // Individual checkbox click - FIXED
        $(document).on('click', '.slip-checkbox', function(e) {
            e.stopPropagation();
            console.log('Checkbox clicked, value:', $(this).val(), 'checked:', $(this).is(':checked'));
            
            // Update check all state
            var totalCheckbox = $('.slip-checkbox').length;
            var checkedCheckbox = $('.slip-checkbox:checked').length;
            $('#checkAll').prop('checked', totalCheckbox === checkedCheckbox && totalCheckbox > 0);
            
            updateSelectedCount();
        });
        
        // Prevent row click from toggling checkbox
        $(document).on('click', '.check-cell', function(e) {
            e.stopPropagation();
        });
        
        // ============================================
        // CETAK TERPILIH - FIXED
        // ============================================
        function cetakTerpilih() {
            var selectedIds = [];
            var selectedNames = [];
            
            $('.slip-checkbox:checked').each(function() {
                selectedIds.push($(this).val());
                selectedNames.push($(this).data('nama'));
            });
            
            console.log('Cetak Terpilih, selected:', selectedIds);
            
            if (selectedIds.length === 0) {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({ 
                        icon: 'warning', 
                        title: 'Tidak Ada Slip Dipilih', 
                        text: 'Pilih minimal satu slip gaji untuk dicetak', 
                        confirmButtonColor: '#d97706' 
                    });
                } else {
                    alert('Pilih minimal satu slip gaji untuk dicetak');
                }
                return;
            }
            
            var namesHtml = '<ul style="text-align:left;margin:0;padding-left:20px;max-height:150px;overflow-y:auto;">';
            selectedNames.slice(0, 5).forEach(function(name) { 
                namesHtml += '<li>' + name + '</li>'; 
            });
            if (selectedNames.length > 5) {
                namesHtml += '<li><em>... dan ' + (selectedNames.length - 5) + ' lainnya</em></li>';
            }
            namesHtml += '</ul>';
            
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    title: 'Cetak Slip Gaji Terpilih',
                    html: '<p>Cetak <strong>' + selectedIds.length + ' slip gaji</strong>:</p><div style="background:#f8fafc;padding:12px;border-radius:8px;">' + namesHtml + '</div>',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonColor: '#16a34a',
                    cancelButtonColor: '#64748b',
                    confirmButtonText: '<i class="fas fa-print"></i> Cetak ' + selectedIds.length + ' Slip',
                    cancelButtonText: 'Batal'
                }).then(function(result) { 
                    if (result.isConfirmed) { 
                        showLoading(); 
                        submitBatchPrint(selectedIds); 
                    } 
                });
            } else {
                if (confirm('Cetak ' + selectedIds.length + ' slip gaji?')) { 
                    showLoading(); 
                    submitBatchPrint(selectedIds); 
                }
            }
        }
        
        // Bind cetak terpilih buttons
        $('#btnCetakTerpilih, #btnCetakTerpilih2').on('click', function() {
            cetakTerpilih();
        });
        
        // ============================================
        // CETAK SEMUA
        // ============================================
        function cetakSemua() {
            var totalSlip = $('.slip-checkbox').length;
            
            if (totalSlip === 0) {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({ 
                        icon: 'warning', 
                        title: 'Tidak Ada Data', 
                        text: 'Tidak ada slip gaji untuk dicetak', 
                        confirmButtonColor: '#d97706' 
                    });
                } else { 
                    alert('Tidak ada slip gaji'); 
                }
                return;
            }
            
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    title: 'Cetak Semua Slip Gaji',
                    html: '<p>Cetak <strong>SEMUA ' + totalSlip + ' slip gaji</strong>?</p><div style="background:#fef3c7;padding:12px;border-radius:8px;color:#92400e;font-size:0.85rem;"><i class="fas fa-exclamation-triangle"></i> Pastikan printer sudah siap</div>',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonColor: '#0891b2',
                    cancelButtonColor: '#64748b',
                    confirmButtonText: '<i class="fas fa-print"></i> Cetak Semua (' + totalSlip + ')',
                    cancelButtonText: 'Batal'
                }).then(function(result) {
                    if (result.isConfirmed) {
                        showLoading();
                        var url = '<?= base_url("penggajian/print_batch?bulan=" . $filter['bulan'] . "&tahun=" . $filter['tahun']); ?>';
                        <?php if (!empty($filter['status'])): ?>
                        url += '&status=<?= $filter['status']; ?>';
                        <?php endif; ?>
                        <?php if (!empty($filter['lapak_id'])): ?>
                        url += '&lapak_id=<?= $filter['lapak_id']; ?>';
                        <?php endif; ?>
                        window.open(url, '_blank');
                        setTimeout(hideLoading, 2000);
                    }
                });
            } else {
                if (confirm('Cetak SEMUA ' + totalSlip + ' slip gaji?')) {
                    showLoading();
                    var url = '<?= base_url("penggajian/print_batch?bulan=" . $filter['bulan'] . "&tahun=" . $filter['tahun']); ?>';
                    window.open(url, '_blank');
                    setTimeout(hideLoading, 2000);
                }
            }
        }
        
        // Bind cetak semua buttons
        $('#btnCetakSemua, #btnCetakSemua2').on('click', function() {
            cetakSemua();
        });
        
        // ============================================
        // PRINT SINGLE
        // ============================================
        $(document).on('click', '.btn-print-single', function() {
            var id = $(this).data('id');
            var nama = $(this).data('nama');
            
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    title: 'Cetak Slip Gaji',
                    html: '<p>Cetak slip gaji untuk:</p><div style="background:#f8fafc;padding:12px;border-radius:8px;"><strong>' + nama + '</strong></div>',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonColor: '#2563eb',
                    cancelButtonColor: '#64748b',
                    confirmButtonText: '<i class="fas fa-print"></i> Cetak',
                    cancelButtonText: 'Batal'
                }).then(function(result) {
                    if (result.isConfirmed) {
                        window.open(baseUrl + 'penggajian/print_slip/' + id, '_blank');
                    }
                });
            } else {
                if (confirm('Cetak slip gaji untuk ' + nama + '?')) {
                    window.open(baseUrl + 'penggajian/print_slip/' + id, '_blank');
                }
            }
        });
        
        // ============================================
        // DOWNLOAD SINGLE
        // ============================================
        $(document).on('click', '.btn-download-single', function() {
            var id = $(this).data('id');
            var nama = $(this).data('nama');
            
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    title: 'Download Slip Gaji',
                    html: '<p>Download slip gaji untuk:</p><div style="background:#dcfce7;padding:12px;border-radius:8px;color:#166534;"><strong>' + nama + '</strong></div>',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonColor: '#16a34a',
                    cancelButtonColor: '#64748b',
                    confirmButtonText: '<i class="fas fa-download"></i> Download',
                    cancelButtonText: 'Batal'
                }).then(function(result) {
                    if (result.isConfirmed) {
                        window.open(baseUrl + 'penggajian/print_slip/' + id + '?download=1', '_blank');
                    }
                });
            } else {
                if (confirm('Download slip gaji untuk ' + nama + '?')) {
                    window.open(baseUrl + 'penggajian/print_slip/' + id + '?download=1', '_blank');
                }
            }
        });
        
        // ============================================
        // HELPER FUNCTIONS
        // ============================================
        function submitBatchPrint(ids) {
            var form = $('<form>', { 
                'method': 'POST', 
                'action': baseUrl + 'penggajian/print_batch', 
                'target': '_blank' 
            });
            
            ids.forEach(function(id) { 
                form.append($('<input>', { 
                    'type': 'hidden', 
                    'name': 'ids[]', 
                    'value': id 
                })); 
            });
            
            $('body').append(form);
            form.submit();
            form.remove();
            
            setTimeout(hideLoading, 2000);
        }
        
        // Auto-dismiss alerts
        setTimeout(function() {
            $('.alert').fadeOut('slow');
        }, 5000);
        
        console.log('✓ All handlers ready');
    }
    
    // ============================================
    // GLOBAL FUNCTIONS
    // ============================================
    window.toggleFilter = function() {
        var body = document.getElementById('filterBody');
        var icon = document.getElementById('filterToggleIcon');
        
        if (body.classList.contains('collapsed')) {
            body.classList.remove('collapsed');
            icon.classList.remove('fa-chevron-down');
            icon.classList.add('fa-chevron-up');
        } else {
            body.classList.add('collapsed');
            icon.classList.remove('fa-chevron-up');
            icon.classList.add('fa-chevron-down');
        }
    };
    
    window.showLoading = function() {
        if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
            new bootstrap.Modal(document.getElementById('loadingModal')).show();
        } else if (typeof jQuery !== 'undefined') {
            jQuery('#loadingModal').modal('show');
        }
    };
    
    window.hideLoading = function() {
        if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
            var modalEl = document.getElementById('loadingModal');
            var modal = bootstrap.Modal.getInstance(modalEl);
            if (modal) modal.hide();
        } else if (typeof jQuery !== 'undefined') {
            jQuery('#loadingModal').modal('hide');
        }
    };
    
    // Wait for jQuery
    function waitForJQuery() {
        if (typeof jQuery !== 'undefined') {
            jQuery(document).ready(init);
        } else {
            setTimeout(waitForJQuery, 100);
        }
    }
    waitForJQuery();
})();
</script>