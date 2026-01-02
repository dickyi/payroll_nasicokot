<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>

<?php
// Default values
$bulan_list = isset($bulan_list) ? $bulan_list : [
    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
];
$current_bulan = isset($current_bulan) ? $current_bulan : date('n');
$current_tahun = isset($current_tahun) ? $current_tahun : date('Y');
$potongan_list = isset($potongan_list) ? $potongan_list : [];
$karyawan_list = isset($karyawan_list) ? $karyawan_list : [];
$lapak_list = isset($lapak_list) ? $lapak_list : [];
$filter = isset($filter) ? $filter : [];

$jenis_potongan_list = isset($jenis_potongan_list) ? $jenis_potongan_list : [
    'pinjaman' => 'Pinjaman',
    'kasbon' => 'Kasbon',
    'bpjs' => 'BPJS',
    'lainnya' => 'Lainnya'
];

$stats = isset($stats) ? $stats : (object)[
    'total_karyawan' => 0,
    'total_potongan' => count($potongan_list),
    'total_jumlah' => 0
];
?>

<style>
/* ========================================
   POTONGAN GAJI - SIMPLE & PRECISE
   ======================================== */

/* Page Header - Solid Color */
.page-header {
    background: #5a67d8;
    border-radius: 12px;
    padding: 24px 28px;
    margin-bottom: 24px;
    color: #fff;
}
.page-header h4 {
    margin-bottom: 4px;
    font-weight: 600;
    font-size: 1.25rem;
}
.page-header h4 i {
    margin-right: 10px;
}
.page-header p {
    margin-bottom: 0;
    opacity: 0.9;
    font-size: 0.85rem;
}
.btn-header {
    background: rgba(255,255,255,0.2);
    color: #fff;
    border: none;
    padding: 8px 16px;
    border-radius: 6px;
    font-size: 0.8rem;
    font-weight: 500;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    transition: all 0.15s ease;
}
.btn-header:hover {
    background: rgba(255,255,255,0.3);
    color: #fff;
}

/* Filter Card */
.filter-card {
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    padding: 18px 20px;
    margin-bottom: 20px;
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
.filter-group.karyawan { flex: 0 0 200px; }
.filter-group.lapak { flex: 0 0 180px; }
.filter-group.bulan { flex: 0 0 130px; }
.filter-group.tahun { flex: 0 0 100px; }
.filter-group.jenis { flex: 0 0 150px; }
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
}
.btn-reset:hover {
    background: #e2e8f0;
    color: #475569;
}

/* Stats Row */
.stats-row {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 16px;
    margin-bottom: 20px;
}
.stat-card {
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    padding: 18px;
    text-align: center;
}
.stat-icon {
    width: 46px;
    height: 46px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 10px;
    font-size: 1.2rem;
}
.stat-value {
    font-size: 1.4rem;
    font-weight: 700;
    color: #1e293b;
    line-height: 1.2;
}
.stat-label {
    font-size: 0.7rem;
    color: #64748b;
    text-transform: uppercase;
    letter-spacing: 0.3px;
    margin-top: 4px;
}
.stat-card.danger .stat-icon { background: #fee2e2; color: #dc2626; }
.stat-card.warning .stat-icon { background: #fef3c7; color: #d97706; }
.stat-card.success .stat-icon { background: #dcfce7; color: #16a34a; }
.stat-card.info .stat-icon { background: #dbeafe; color: #2563eb; }

/* Data Card */
.data-card {
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    overflow: hidden;
}
.data-card-header {
    background: #f8fafc;
    padding: 14px 20px;
    border-bottom: 1px solid #e2e8f0;
    display: flex;
    justify-content: space-between;
    align-items: center;
}
.data-card-header h6 {
    margin: 0;
    font-weight: 600;
    font-size: 0.9rem;
    color: #1e293b;
}
.data-card-header h6 i {
    margin-right: 8px;
    color: #64748b;
}
.badge-count {
    background: #e2e8f0;
    color: #475569;
    font-size: 0.7rem;
    padding: 4px 10px;
    border-radius: 4px;
    font-weight: 600;
}

/* Table */
.table-potongan {
    margin-bottom: 0;
    width: 100%;
}
.table-potongan thead th {
    background: #f8fafc;
    border-bottom: 2px solid #e2e8f0;
    font-size: 0.7rem;
    text-transform: uppercase;
    letter-spacing: 0.3px;
    color: #64748b;
    padding: 12px 16px;
    font-weight: 600;
}
.table-potongan tbody td {
    padding: 14px 16px;
    vertical-align: middle;
    border-bottom: 1px solid #f1f5f9;
    font-size: 0.85rem;
}
.table-potongan tbody tr:hover {
    background: #f8fafc;
}
.table-potongan tbody tr:last-child td {
    border-bottom: none;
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
.karyawan-detail small {
    color: #64748b;
    font-size: 0.75rem;
}
.karyawan-detail .lapak-badge {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    color: #0891b2;
    font-size: 0.7rem;
    margin-top: 2px;
}

/* Badge Jenis */
.badge-jenis {
    font-size: 0.65rem;
    padding: 4px 10px;
    border-radius: 4px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.3px;
}
.badge-pinjaman { background: #dbeafe; color: #1e40af; }
.badge-kasbon { background: #fef3c7; color: #92400e; }
.badge-bpjs { background: #dcfce7; color: #166534; }
.badge-lainnya { background: #f3e8ff; color: #7c3aed; }

/* Badge Status Cicilan */
.badge-cicilan {
    font-size: 0.7rem;
    padding: 3px 8px;
    border-radius: 4px;
    background: #f1f5f9;
    color: #475569;
}
.badge-cicilan.lunas {
    background: #dcfce7;
    color: #166534;
}

/* Money Value */
.money-value {
    font-family: 'SF Mono', 'Consolas', monospace;
    font-weight: 600;
    color: #dc2626;
}

/* Action Buttons */
.action-buttons {
    display: flex;
    gap: 6px;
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
}
.btn-action.view {
    border-color: #0891b2;
    color: #0891b2;
    background: #fff;
}
.btn-action.view:hover {
    background: #0891b2;
    color: #fff;
}
.btn-action.edit {
    border-color: #f59e0b;
    color: #f59e0b;
    background: #fff;
}
.btn-action.edit:hover {
    background: #f59e0b;
    color: #fff;
}
.btn-action.delete {
    border-color: #dc2626;
    color: #dc2626;
    background: #fff;
}
.btn-action.delete:hover {
    background: #dc2626;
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
    cursor: pointer;
}
.btn-empty:hover {
    background: #4c51bf;
    color: #fff;
}

/* Alert */
.alert-custom {
    border-radius: 8px;
    border: none;
    font-size: 0.85rem;
    padding: 12px 16px;
}

/* Modal */
.modal-content {
    border-radius: 12px;
    border: none;
    box-shadow: 0 10px 40px rgba(0,0,0,0.15);
}
.modal-header {
    border-bottom: 1px solid #e2e8f0;
    padding: 16px 20px;
}
.modal-title {
    font-size: 1rem;
    font-weight: 600;
}
.modal-body {
    padding: 20px;
}
.modal-footer {
    border-top: 1px solid #e2e8f0;
    padding: 14px 20px;
}
.form-label {
    font-size: 0.8rem;
    font-weight: 500;
    color: #475569;
    margin-bottom: 6px;
}
.form-control, .form-select {
    font-size: 0.85rem;
    border: 1px solid #e2e8f0;
    border-radius: 6px;
    padding: 8px 12px;
}
.form-control:focus, .form-select:focus {
    border-color: #5a67d8;
    box-shadow: 0 0 0 3px rgba(90,103,216,0.1);
}
.input-group-text {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 6px 0 0 6px;
    font-size: 0.85rem;
    color: #64748b;
}

/* Detail Modal */
.detail-box {
    background: #f8fafc;
    border-radius: 8px;
    padding: 16px;
}
.detail-row {
    display: flex;
    justify-content: space-between;
    padding: 8px 0;
    border-bottom: 1px dashed #e2e8f0;
    font-size: 0.85rem;
}
.detail-row:last-child {
    border-bottom: none;
}
.detail-row .label {
    color: #64748b;
}
.detail-row .value {
    font-weight: 600;
    color: #1e293b;
}

/* Delete Modal */
.delete-icon {
    width: 60px;
    height: 60px;
    background: #fee2e2;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 16px;
    color: #dc2626;
    font-size: 1.5rem;
}

/* Responsive */
@media (max-width: 992px) {
    .stats-row {
        grid-template-columns: repeat(2, 1fr);
    }
    .filter-group.karyawan,
    .filter-group.lapak,
    .filter-group.jenis {
        flex: 1 1 calc(50% - 6px);
    }
    .filter-group.bulan,
    .filter-group.tahun {
        flex: 1 1 calc(33% - 8px);
    }
}
@media (max-width: 768px) {
    .page-header {
        text-align: center;
    }
    .page-header .text-md-end {
        margin-top: 16px;
    }
    .filter-group {
        flex: 1 1 100% !important;
    }
    .stats-row {
        grid-template-columns: repeat(2, 1fr);
    }
    .table-potongan {
        font-size: 0.8rem;
    }
    .karyawan-avatar {
        width: 36px;
        height: 36px;
        font-size: 0.75rem;
    }
}
</style>

<div class="container-fluid py-4">
    
    <!-- Page Header -->
    <div class="page-header">
        <div class="row align-items-center">
            <div class="col-md-8">
                <h4><i class="fas fa-cut"></i>Kelola Potongan Gaji</h4>
                <p>Kelola potongan gaji karyawan: pinjaman, kasbon, BPJS, dan lainnya</p>
            </div>
            <div class="col-md-4 text-md-end mt-3 mt-md-0">
                <button type="button" class="btn-header" id="btnTambahPotongan">
                    <i class="fas fa-plus"></i> Tambah Potongan
                </button>
            </div>
        </div>
    </div>
    
    <!-- Flash Messages -->
    <?php if ($this->session->flashdata('success')): ?>
    <div class="alert alert-success alert-custom alert-dismissible fade show" role="alert">
        <i class="fas fa-check-circle me-2"></i><?= $this->session->flashdata('success'); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>
    <?php if ($this->session->flashdata('error')): ?>
    <div class="alert alert-danger alert-custom alert-dismissible fade show" role="alert">
        <i class="fas fa-exclamation-circle me-2"></i><?= $this->session->flashdata('error'); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>
    
    <!-- Filter -->
    <div class="filter-card">
        <form method="GET" action="<?= base_url('penggajian/potongan'); ?>" id="formFilter">
            <div class="filter-row">
                <div class="filter-group karyawan">
                    <label class="filter-label">Karyawan</label>
                    <select name="karyawan_id" class="filter-select" style="width: 100%;">
                        <option value="">-- Semua Karyawan --</option>
                        <?php foreach ($karyawan_list as $k): ?>
                        <option value="<?= $k->id; ?>" <?= (isset($filter['karyawan_id']) && $filter['karyawan_id'] == $k->id) ? 'selected' : ''; ?>>
                            <?= $k->nama_lengkap ?? $k->nama; ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <?php if (!empty($lapak_list)): ?>
                <div class="filter-group lapak">
                    <label class="filter-label"><i class="fas fa-store me-1"></i>Lapak</label>
                    <select name="lapak_id" class="filter-select" style="width: 100%;">
                        <option value="">-- Semua Lapak --</option>
                        <?php foreach ($lapak_list as $l): ?>
                        <option value="<?= $l->id; ?>" <?= (isset($filter['lapak_id']) && $filter['lapak_id'] == $l->id) ? 'selected' : ''; ?>>
                            <?= $l->nama_lapak ?? $l->nama; ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php endif; ?>
                
                <div class="filter-group bulan">
                    <label class="filter-label">Bulan</label>
                    <select name="bulan" class="filter-select" style="width: 100%;">
                        <option value="">-- Semua --</option>
                        <?php foreach ($bulan_list as $num => $nama): ?>
                        <option value="<?= $num; ?>" <?= (isset($filter['bulan']) && $filter['bulan'] == $num) ? 'selected' : ''; ?>>
                            <?= $nama; ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="filter-group tahun">
                    <label class="filter-label">Tahun</label>
                    <select name="tahun" class="filter-select" style="width: 100%;">
                        <?php for ($y = date('Y'); $y >= date('Y') - 3; $y--): ?>
                        <option value="<?= $y; ?>" <?= (isset($filter['tahun']) && $filter['tahun'] == $y) ? 'selected' : ''; ?>>
                            <?= $y; ?>
                        </option>
                        <?php endfor; ?>
                    </select>
                </div>
                
                <div class="filter-group jenis">
                    <label class="filter-label">Jenis Potongan</label>
                    <select name="jenis_potongan" class="filter-select" style="width: 100%;">
                        <option value="">-- Semua Jenis --</option>
                        <?php foreach ($jenis_potongan_list as $key => $label): ?>
                        <option value="<?= $key; ?>" <?= (isset($filter['jenis_potongan']) && $filter['jenis_potongan'] == $key) ? 'selected' : ''; ?>>
                            <?= $label; ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="filter-group action">
                    <label class="filter-label">&nbsp;</label>
                    <div style="display: flex; gap: 8px;">
                        <button type="submit" class="btn-filter">
                            <i class="fas fa-search"></i> Filter
                        </button>
                        <a href="<?= base_url('penggajian/potongan'); ?>" class="btn-reset" title="Reset Filter">
                            <i class="fas fa-redo"></i>
                        </a>
                    </div>
                </div>
            </div>
        </form>
    </div>
    
    <!-- Stats -->
    <div class="stats-row">
        <div class="stat-card danger">
            <div class="stat-icon"><i class="fas fa-users"></i></div>
            <div class="stat-value"><?= $stats->total_karyawan; ?></div>
            <div class="stat-label">Karyawan</div>
        </div>
        <div class="stat-card warning">
            <div class="stat-icon"><i class="fas fa-cut"></i></div>
            <div class="stat-value"><?= $stats->total_potongan; ?></div>
            <div class="stat-label">Total Potongan</div>
        </div>
        <div class="stat-card info">
            <div class="stat-icon"><i class="fas fa-money-bill"></i></div>
            <div class="stat-value">Rp <?= number_format($stats->total_jumlah, 0, ',', '.'); ?></div>
            <div class="stat-label">Total Nominal</div>
        </div>
        <div class="stat-card success">
            <div class="stat-icon"><i class="fas fa-list"></i></div>
            <div class="stat-value"><?= count($potongan_list); ?></div>
            <div class="stat-label">Data Ditampilkan</div>
        </div>
    </div>
    
    <!-- Data Table -->
    <div class="data-card">
        <div class="data-card-header">
            <h6><i class="fas fa-list"></i>Daftar Potongan</h6>
            <span class="badge-count"><?= count($potongan_list); ?> data</span>
        </div>
        
        <?php if (empty($potongan_list)): ?>
        <div class="empty-state">
            <i class="fas fa-inbox"></i>
            <h5>Belum Ada Data Potongan</h5>
            <p>Klik tombol "Tambah Potongan" untuk menambahkan potongan gaji karyawan</p>
            <button type="button" class="btn-empty" id="btnTambahPotongan2">
                <i class="fas fa-plus"></i> Tambah Potongan
            </button>
        </div>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-potongan">
                <thead>
                    <tr>
                        <th width="4%" class="text-center">No</th>
                        <th width="24%">Karyawan</th>
                        <th width="12%">Periode</th>
                        <th width="12%">Jenis</th>
                        <th width="14%">Nominal</th>
                        <th width="10%">Cicilan</th>
                        <th width="12%">Status</th>
                        <th width="12%" class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $no = 1; foreach ($potongan_list as $p): 
                        // Get lapak info
                        $lapak_nama = '';
                        if (!empty($p->nama_lapak)) {
                            $lapak_nama = $p->nama_lapak;
                        } elseif (!empty($p->lapak_utama)) {
                            $lapak_nama = $p->lapak_utama;
                        }
                        
                        // Check cicilan status
                        $cicilan_ke = $p->cicilan_ke ?? 1;
                        $total_cicilan = $p->total_cicilan ?? 1;
                        $is_lunas = ($cicilan_ke >= $total_cicilan);
                    ?>
                    <tr>
                        <td class="text-center"><?= $no++; ?></td>
                        <td>
                            <div class="karyawan-info">
                                <div class="karyawan-avatar">
                                    <?= strtoupper(substr($p->nama_karyawan ?? 'K', 0, 2)); ?>
                                </div>
                                <div class="karyawan-detail">
                                    <h6><?= $p->nama_karyawan ?? '-'; ?></h6>
                                    <small><?= $p->nama_divisi ?? '-'; ?></small>
                                    <?php if (!empty($lapak_nama)): ?>
                                    <div class="lapak-badge">
                                        <i class="fas fa-store"></i> <?= $lapak_nama; ?>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </td>
                        <td>
                            <span style="color: #64748b; font-size: 0.8rem;">
                                <?= $bulan_list[$p->bulan] ?? $p->bulan; ?> <?= $p->tahun; ?>
                            </span>
                        </td>
                        <td>
                            <span class="badge-jenis badge-<?= $p->jenis_potongan ?? 'lainnya'; ?>">
                                <?= $jenis_potongan_list[$p->jenis_potongan] ?? ucfirst($p->jenis_potongan ?? 'Lainnya'); ?>
                            </span>
                        </td>
                        <td>
                            <span class="money-value">Rp <?= number_format($p->jumlah ?? 0, 0, ',', '.'); ?></span>
                        </td>
                        <td>
                            <span style="color: #64748b; font-size: 0.8rem;">
                                <?= $cicilan_ke; ?> / <?= $total_cicilan; ?>
                            </span>
                        </td>
                        <td>
                            <?php if ($is_lunas && $total_cicilan > 1): ?>
                            <span class="badge-cicilan lunas">
                                <i class="fas fa-check-circle me-1"></i>Lunas
                            </span>
                            <?php elseif ($total_cicilan > 1): ?>
                            <span class="badge-cicilan">
                                Cicilan <?= $cicilan_ke; ?>
                            </span>
                            <?php else: ?>
                            <span class="badge-cicilan">
                                Tunai
                            </span>
                            <?php endif; ?>
                        </td>
                        <td class="text-center">
                            <div class="action-buttons" style="justify-content: center;">
                                <button type="button" class="btn-action view btn-detail" 
                                        data-id="<?= $p->id; ?>"
                                        data-karyawan="<?= $p->nama_karyawan; ?>"
                                        data-lapak="<?= $lapak_nama; ?>"
                                        data-periode="<?= ($bulan_list[$p->bulan] ?? $p->bulan) . ' ' . $p->tahun; ?>"
                                        data-jenis="<?= $p->jenis_potongan; ?>"
                                        data-jumlah="<?= $p->jumlah; ?>"
                                        data-cicilan-ke="<?= $cicilan_ke; ?>"
                                        data-total-cicilan="<?= $total_cicilan; ?>"
                                        data-keterangan="<?= htmlspecialchars($p->keterangan ?? ''); ?>"
                                        title="Detail">
                                    <i class="fas fa-eye"></i>
                                </button>
                                <button type="button" class="btn-action edit btn-edit" 
                                        data-id="<?= $p->id; ?>"
                                        data-karyawan-id="<?= $p->karyawan_id; ?>"
                                        data-bulan="<?= $p->bulan; ?>"
                                        data-tahun="<?= $p->tahun; ?>"
                                        data-jenis="<?= $p->jenis_potongan; ?>"
                                        data-jumlah="<?= $p->jumlah; ?>"
                                        data-cicilan-ke="<?= $cicilan_ke; ?>"
                                        data-total-cicilan="<?= $total_cicilan; ?>"
                                        data-keterangan="<?= htmlspecialchars($p->keterangan ?? ''); ?>"
                                        title="Edit">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button type="button" class="btn-action delete btn-hapus" 
                                        data-id="<?= $p->id; ?>"
                                        data-nama="<?= $p->nama_karyawan; ?>"
                                        data-jumlah="<?= number_format($p->jumlah ?? 0, 0, ',', '.'); ?>"
                                        title="Hapus">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
    
</div>

<!-- Modal Tambah/Edit Potongan -->
<div class="modal fade" id="modalPotongan" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalPotonganTitle">
                    <i class="fas fa-plus-circle text-primary me-2"></i>Tambah Potongan
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="formPotongan" method="POST" action="<?= base_url('penggajian/simpan_potongan'); ?>">
                <input type="hidden" name="id" id="potongan_id" value="">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Karyawan <span class="text-danger">*</span></label>
                        <select name="karyawan_id" id="karyawan_id" class="form-select" required>
                            <option value="">-- Pilih Karyawan --</option>
                            <?php foreach ($karyawan_list as $k): ?>
                            <option value="<?= $k->id; ?>"><?= $k->nama_lengkap ?? $k->nama; ?> - <?= $k->nama_divisi ?? '-'; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="row mb-3">
                        <div class="col-6">
                            <label class="form-label">Bulan <span class="text-danger">*</span></label>
                            <select name="bulan" id="potongan_bulan" class="form-select" required>
                                <?php foreach ($bulan_list as $num => $nama): ?>
                                <option value="<?= $num; ?>" <?= ($num == $current_bulan) ? 'selected' : ''; ?>>
                                    <?= $nama; ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label">Tahun <span class="text-danger">*</span></label>
                            <select name="tahun" id="potongan_tahun" class="form-select" required>
                                <?php for ($y = date('Y'); $y >= date('Y') - 2; $y--): ?>
                                <option value="<?= $y; ?>" <?= ($y == $current_tahun) ? 'selected' : ''; ?>>
                                    <?= $y; ?>
                                </option>
                                <?php endfor; ?>
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Jenis Potongan <span class="text-danger">*</span></label>
                        <select name="jenis_potongan" id="potongan_jenis" class="form-select" required>
                            <option value="">-- Pilih Jenis --</option>
                            <?php foreach ($jenis_potongan_list as $key => $label): ?>
                            <option value="<?= $key; ?>"><?= $label; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Jumlah Potongan <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text">Rp</span>
                            <input type="text" name="jumlah" id="potongan_jumlah" class="form-control" 
                                   placeholder="0" required onkeyup="formatRupiahInput(this)">
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-6">
                            <label class="form-label">Cicilan Ke</label>
                            <input type="number" name="cicilan_ke" id="potongan_cicilan_ke" class="form-control" 
                                   value="1" min="1">
                        </div>
                        <div class="col-6">
                            <label class="form-label">Total Cicilan</label>
                            <input type="number" name="total_cicilan" id="potongan_total_cicilan" class="form-control" 
                                   value="1" min="1">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Keterangan</label>
                        <textarea name="keterangan" id="potongan_keterangan" class="form-control" rows="3" 
                                  placeholder="Keterangan potongan (opsional)"></textarea>
                    </div>
                    <div class="alert alert-info py-2 mb-0" style="font-size: 0.8rem;">
                        <i class="fas fa-info-circle me-1"></i>Potongan akan diterapkan saat proses penggajian periode yang dipilih.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary btn-sm" id="btnSimpanPotongan">
                        <i class="fas fa-save me-1"></i>Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Detail Potongan -->
<div class="modal fade" id="modalDetail" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-info-circle text-info me-2"></i>Detail Potongan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="detail-box">
                    <div class="detail-row">
                        <span class="label">Karyawan:</span>
                        <span class="value" id="detail_karyawan">-</span>
                    </div>
                    <div class="detail-row" id="detail_lapak_row" style="display: none;">
                        <span class="label"><i class="fas fa-store me-1"></i>Lapak:</span>
                        <span class="value" id="detail_lapak" style="color: #0891b2;">-</span>
                    </div>
                    <div class="detail-row">
                        <span class="label">Periode:</span>
                        <span class="value" id="detail_periode">-</span>
                    </div>
                    <div class="detail-row">
                        <span class="label">Jenis Potongan:</span>
                        <span id="detail_jenis">-</span>
                    </div>
                    <div class="detail-row">
                        <span class="label">Jumlah:</span>
                        <span class="value" id="detail_jumlah" style="color: #dc2626;">Rp 0</span>
                    </div>
                    <div class="detail-row">
                        <span class="label">Cicilan:</span>
                        <span class="value" id="detail_cicilan">-</span>
                    </div>
                </div>
                <div class="mt-3">
                    <label class="form-label" style="font-size: 0.8rem; color: #64748b;">Keterangan:</label>
                    <p id="detail_keterangan" style="font-size: 0.85rem; color: #1e293b; margin: 0;">-</p>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Hapus -->
<div class="modal fade" id="modalHapus" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-trash text-danger me-2"></i>Hapus Potongan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body text-center">
                <div class="delete-icon">
                    <i class="fas fa-exclamation-triangle"></i>
                </div>
                <p style="font-size: 0.9rem; color: #64748b;">Hapus potongan untuk:</p>
                <h6 id="hapus_nama" style="font-weight: 600; color: #1e293b;">-</h6>
                <p class="mb-0" style="color: #dc2626; font-size: 1.1rem; font-weight: 600;">
                    Rp <span id="hapus_jumlah">0</span>
                </p>
            </div>
            <div class="modal-footer justify-content-center">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                <a href="#" id="btnConfirmHapus" class="btn btn-danger btn-sm">
                    <i class="fas fa-trash me-1"></i>Ya, Hapus
                </a>
            </div>
        </div>
    </div>
</div>

<script>
jQuery(document).ready(function($) {
    
    var baseUrl = '<?= base_url(); ?>';
    var jenis_potongan_list = <?= json_encode($jenis_potongan_list); ?>;
    
    // Format Rupiah Input
    window.formatRupiahInput = function(input) {
        var value = input.value.replace(/\D/g, '');
        input.value = new Intl.NumberFormat('id-ID').format(value);
    };
    
    // Tambah Potongan
    $('#btnTambahPotongan, #btnTambahPotongan2').on('click', function() {
        $('#modalPotonganTitle').html('<i class="fas fa-plus-circle text-primary me-2"></i>Tambah Potongan');
        $('#formPotongan')[0].reset();
        $('#potongan_id').val('');
        $('#potongan_cicilan_ke').val(1);
        $('#potongan_total_cicilan').val(1);
        $('#formPotongan').attr('action', baseUrl + 'penggajian/simpan_potongan');
        $('#modalPotongan').modal('show');
    });
    
    // Edit Potongan
    $('.btn-edit').on('click', function() {
        var id = $(this).data('id');
        var karyawan_id = $(this).data('karyawan-id');
        var bulan = $(this).data('bulan');
        var tahun = $(this).data('tahun');
        var jenis = $(this).data('jenis');
        var jumlah = $(this).data('jumlah');
        var cicilan_ke = $(this).data('cicilan-ke');
        var total_cicilan = $(this).data('total-cicilan');
        var keterangan = $(this).data('keterangan');
        
        $('#modalPotonganTitle').html('<i class="fas fa-edit text-warning me-2"></i>Edit Potongan');
        $('#potongan_id').val(id);
        $('#karyawan_id').val(karyawan_id);
        $('#potongan_bulan').val(bulan);
        $('#potongan_tahun').val(tahun);
        $('#potongan_jenis').val(jenis);
        $('#potongan_jumlah').val(new Intl.NumberFormat('id-ID').format(jumlah));
        $('#potongan_cicilan_ke').val(cicilan_ke);
        $('#potongan_total_cicilan').val(total_cicilan);
        $('#potongan_keterangan').val(keterangan);
        $('#formPotongan').attr('action', baseUrl + 'penggajian/update_potongan/' + id);
        
        $('#modalPotongan').modal('show');
    });
    
    // Detail Potongan
    $('.btn-detail').on('click', function() {
        var karyawan = $(this).data('karyawan');
        var lapak = $(this).data('lapak');
        var periode = $(this).data('periode');
        var jenis = $(this).data('jenis');
        var jumlah = $(this).data('jumlah');
        var cicilan_ke = $(this).data('cicilan-ke');
        var total_cicilan = $(this).data('total-cicilan');
        var keterangan = $(this).data('keterangan');
        
        $('#detail_karyawan').text(karyawan);
        $('#detail_periode').text(periode);
        $('#detail_jenis').html('<span class="badge-jenis badge-' + jenis + '">' + (jenis_potongan_list[jenis] || jenis) + '</span>');
        $('#detail_jumlah').text('Rp ' + new Intl.NumberFormat('id-ID').format(jumlah));
        $('#detail_cicilan').text(cicilan_ke + ' / ' + total_cicilan);
        $('#detail_keterangan').text(keterangan || '-');
        
        // Show/hide lapak row
        if (lapak && lapak !== '') {
            $('#detail_lapak').text(lapak);
            $('#detail_lapak_row').show();
        } else {
            $('#detail_lapak_row').hide();
        }
        
        $('#modalDetail').modal('show');
    });
    
    // Hapus Potongan
    $('.btn-hapus').on('click', function() {
        var id = $(this).data('id');
        var nama = $(this).data('nama');
        var jumlah = $(this).data('jumlah');
        
        $('#hapus_nama').text(nama);
        $('#hapus_jumlah').text(jumlah);
        $('#btnConfirmHapus').attr('href', baseUrl + 'penggajian/delete_potongan/' + id);
        
        $('#modalHapus').modal('show');
    });
    
    // Submit form - clean jumlah
    $('#formPotongan').on('submit', function() {
        var jumlah = $('#potongan_jumlah').val().replace(/\D/g, '');
        $('#potongan_jumlah').val(jumlah);
    });
    
    // Auto-submit filter on change (optional - uncomment if needed)
    // $('.filter-select').on('change', function() {
    //     $('#formFilter').submit();
    // });
    
});
</script>