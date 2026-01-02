<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>

<?php
/**
 * View: riwayat_pengiriman.php
 * Riwayat pengiriman slip gaji via WhatsApp
 */

// Default values
$bulan_list = [
    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
];
$riwayat_list = isset($riwayat_list) ? $riwayat_list : [];
$karyawan_list = isset($karyawan_list) ? $karyawan_list : [];
$lapak_list = isset($lapak_list) ? $lapak_list : [];
$stats = isset($stats) ? $stats : (object)['total' => 0, 'success' => 0, 'failed' => 0];
$filter = isset($filter) ? $filter : [];
$filter_bulan = isset($filter_bulan) ? $filter_bulan : '';
$filter_tahun = isset($filter_tahun) ? $filter_tahun : date('Y');
?>

<!-- External CSS -->
<link rel="stylesheet" href="<?= base_url('assets/css/custom/penggajian/riwayat_pengiriman.css'); ?>">

<div class="container-fluid py-4">
    
    <!-- Page Header -->
    <div class="page-header">
        <div class="row align-items-center">
            <div class="col-md-8">
                <h4><i class="fab fa-whatsapp"></i>Riwayat Pengiriman Slip Gaji</h4>
                <p>Pantau status pengiriman slip gaji karyawan via WhatsApp</p>
            </div>
            <div class="col-md-4 text-md-end mt-3 mt-md-0">
                <a href="<?= base_url('penggajian'); ?>" class="btn-header">
                    <i class="fas fa-arrow-left"></i> Kembali
                </a>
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
        <form method="GET" action="<?= base_url('penggajian/riwayat_pengiriman'); ?>" id="formFilter">
            <div class="filter-row">
                <div class="filter-group karyawan">
                    <label class="filter-label">Karyawan</label>
                    <select name="karyawan_id" class="filter-select" style="width: 100%;">
                        <option value="">-- Semua Karyawan --</option>
                        <?php foreach ($karyawan_list as $k): ?>
                        <option value="<?= $k->id; ?>" <?= (isset($_GET['karyawan_id']) && $_GET['karyawan_id'] == $k->id) ? 'selected' : ''; ?>>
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
                        <option value="<?= $l->id; ?>" <?= (isset($_GET['lapak_id']) && $_GET['lapak_id'] == $l->id) ? 'selected' : ''; ?>>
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
                        <option value="<?= $num; ?>" <?= ($filter_bulan == $num) ? 'selected' : ''; ?>><?= $nama; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="filter-group tahun">
                    <label class="filter-label">Tahun</label>
                    <select name="tahun" class="filter-select" style="width: 100%;">
                        <?php for ($y = date('Y'); $y >= date('Y') - 3; $y--): ?>
                        <option value="<?= $y; ?>" <?= ($filter_tahun == $y) ? 'selected' : ''; ?>><?= $y; ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
                
                <div class="filter-group status">
                    <label class="filter-label">Status</label>
                    <select name="status" class="filter-select" style="width: 100%;">
                        <option value="">-- Semua --</option>
                        <option value="success" <?= (isset($_GET['status']) && $_GET['status'] == 'success') ? 'selected' : ''; ?>>Terkirim</option>
                        <option value="failed" <?= (isset($_GET['status']) && $_GET['status'] == 'failed') ? 'selected' : ''; ?>>Gagal</option>
                    </select>
                </div>
                
                <div class="filter-group tanggal">
                    <label class="filter-label">Tanggal Kirim</label>
                    <input type="date" name="tanggal" class="filter-input" style="width: 100%;" value="<?= isset($_GET['tanggal']) ? $_GET['tanggal'] : ''; ?>">
                </div>
                
                <div class="filter-group action">
                    <label class="filter-label">&nbsp;</label>
                    <div style="display: flex; gap: 8px;">
                        <button type="submit" class="btn-filter">
                            <i class="fas fa-search"></i> Filter
                        </button>
                        <a href="<?= base_url('penggajian/riwayat_pengiriman'); ?>" class="btn-reset" title="Reset Filter">
                            <i class="fas fa-redo"></i>
                        </a>
                    </div>
                </div>
            </div>
        </form>
    </div>
    
    <!-- Stats -->
    <?php 
    $total_count = is_object($stats) ? ($stats->total ?? 0) : ($stats['total'] ?? 0);
    $success_count = is_object($stats) ? ($stats->success ?? 0) : ($stats['success'] ?? 0);
    $failed_count = is_object($stats) ? ($stats->failed ?? 0) : ($stats['failed'] ?? 0);
    $pending_count = is_object($stats) ? ($stats->pending ?? 0) : ($stats['pending'] ?? 0);
    $success_rate = $total_count > 0 ? round(($success_count / $total_count) * 100) : 0;
    ?>
    <div class="stats-row">
        <div class="stat-card total">
            <div class="stat-icon"><i class="fab fa-whatsapp"></i></div>
            <div class="stat-value"><?= $total_count; ?></div>
            <div class="stat-label">Total Pengiriman</div>
        </div>
        <div class="stat-card success">
            <div class="stat-icon"><i class="fas fa-check-double"></i></div>
            <div class="stat-value"><?= $success_count; ?></div>
            <div class="stat-label">Terkirim</div>
        </div>
        <div class="stat-card failed">
            <div class="stat-icon"><i class="fas fa-times"></i></div>
            <div class="stat-value"><?= $failed_count; ?></div>
            <div class="stat-label">Gagal</div>
        </div>
        <div class="stat-card pending">
            <div class="stat-icon"><i class="fas fa-percentage"></i></div>
            <div class="stat-value"><?= $success_rate; ?>%</div>
            <div class="stat-label">Success Rate</div>
        </div>
    </div>
    
    <!-- Data Table -->
    <div class="data-card">
        <div class="data-card-header">
            <h6><i class="fas fa-history"></i>Riwayat Pengiriman</h6>
            <div style="display: flex; align-items: center;">
                <span class="badge-count"><?= count($riwayat_list); ?> data</span>
                <?php if ($failed_count > 0): ?>
                <button type="button" class="btn-retry-all" id="btnRetryAll">
                    <i class="fas fa-redo"></i> Kirim Ulang Gagal (<?= $failed_count; ?>)
                </button>
                <?php endif; ?>
            </div>
        </div>
        
        <?php if (empty($riwayat_list)): ?>
        <div class="empty-state">
            <i class="fab fa-whatsapp"></i>
            <h5>Belum Ada Riwayat Pengiriman</h5>
            <p>Riwayat akan muncul setelah Anda mengirim slip via WhatsApp</p>
            <a href="<?= base_url('penggajian'); ?>" class="btn-empty">
                <i class="fas fa-paper-plane"></i> Kirim Slip Sekarang
            </a>
        </div>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-riwayat">
                <thead>
                    <tr>
                        <th width="4%" class="text-center">No</th>
                        <th width="22%">Karyawan</th>
                        <th width="14%">Periode</th>
                        <th width="14%">No. WhatsApp</th>
                        <th width="14%">Waktu Kirim</th>
                        <th width="12%" class="text-center">Status</th>
                        <th width="10%" class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $no = 1; foreach ($riwayat_list as $r): 
                        // Get lapak info
                        $lapak_nama = '';
                        if (!empty($r->nama_lapak)) {
                            $lapak_nama = $r->nama_lapak;
                        } elseif (!empty($r->lapak_utama)) {
                            $lapak_nama = $r->lapak_utama;
                        }
                        
                        // Status
                        $status = $r->status ?? 'failed';
                        $waktu_kirim = $r->created_at ?? null;
                    ?>
                    <tr>
                        <td class="text-center"><?= $no++; ?></td>
                        <td>
                            <div class="karyawan-info">
                                <div class="karyawan-avatar">
                                    <?= strtoupper(substr($r->nama_karyawan ?? 'K', 0, 2)); ?>
                                </div>
                                <div class="karyawan-detail">
                                    <h6><?= $r->nama_karyawan ?? '-'; ?></h6>
                                    <small><?= $r->nama_divisi ?? '-'; ?></small>
                                    <?php if (!empty($lapak_nama)): ?>
                                    <div class="lapak-badge">
                                        <i class="fas fa-store"></i> <?= $lapak_nama; ?>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </td>
                        <td>
                            <div class="periode-info">
                                <?= isset($bulan_list[$r->bulan]) ? $bulan_list[$r->bulan] : $r->bulan; ?> <?= $r->tahun; ?>
                                <div class="kode"><?= $r->kode_gaji ?? '-'; ?></div>
                            </div>
                        </td>
                        <td>
                            <span class="phone-number">
                                <i class="fab fa-whatsapp"></i><?= $r->tujuan ?? '-'; ?>
                            </span>
                        </td>
                        <td>
                            <span class="waktu-info">
                                <?= !empty($waktu_kirim) ? date('d M Y', strtotime($waktu_kirim)) : '-'; ?>
                                <?php if (!empty($waktu_kirim)): ?>
                                <br><small style="color: #94a3b8;"><?= date('H:i', strtotime($waktu_kirim)); ?> WIB</small>
                                <?php endif; ?>
                            </span>
                        </td>
                        <td class="text-center">
                            <?php 
                            $badgeClass = ($status == 'success') ? 'badge-success' : 'badge-failed';
                            $statusText = ($status == 'success') ? 'Terkirim' : 'Gagal';
                            ?>
                            <span class="badge-status <?= $badgeClass; ?>">
                                <i class="fas fa-<?= ($status == 'success') ? 'check' : 'times'; ?> me-1"></i><?= $statusText; ?>
                            </span>
                            <?php if ($status == 'failed' && !empty($r->response_message)): ?>
                            <div class="error-msg" title="<?= htmlspecialchars($r->response_message); ?>">
                                <?= substr($r->response_message, 0, 25); ?>...
                            </div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="action-buttons">
                                <?php if ($status == 'failed'): ?>
                                <button type="button" class="btn-action retry btn-retry" 
                                        data-id="<?= $r->penggajian_id; ?>" 
                                        data-nama="<?= $r->nama_karyawan; ?>"
                                        title="Kirim Ulang">
                                    <i class="fas fa-redo"></i>
                                </button>
                                <?php endif; ?>
                                <a href="<?= base_url('penggajian/detail/' . $r->penggajian_id); ?>" 
                                   class="btn-action view" title="Detail">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <a href="<?= base_url('penggajian/print_slip/' . $r->penggajian_id); ?>" 
                                   class="btn-action print" target="_blank" title="Print">
                                    <i class="fas fa-print"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
    
    <!-- Info Cards -->
    <div class="row mt-4">
        <div class="col-md-6 mb-3 mb-md-0">
            <div class="info-card">
                <h6><i class="fas fa-info-circle"></i>Status Pengiriman</h6>
                <div class="status-item">
                    <span class="badge-status badge-success">
                        <i class="fas fa-check me-1"></i>Terkirim
                    </span>
                    <small>Pesan berhasil dikirim ke WhatsApp</small>
                </div>
                <div class="status-item">
                    <span class="badge-status badge-failed">
                        <i class="fas fa-times me-1"></i>Gagal
                    </span>
                    <small>Pengiriman gagal, perlu kirim ulang</small>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="info-card">
                <h6><i class="fas fa-lightbulb"></i>Tips Pengiriman</h6>
                <ul class="tips-list">
                    <li>Pastikan nomor WhatsApp karyawan aktif dan terdaftar</li>
                    <li>Slip yang gagal dapat dikirim ulang dengan tombol <i class="fas fa-redo text-success"></i></li>
                    <li>Kirim slip dari halaman <a href="<?= base_url('penggajian'); ?>">Data Penggajian</a> dengan status <strong>PAID</strong></li>
                    <li>Pastikan token Fonnte API sudah dikonfigurasi</li>
                </ul>
            </div>
        </div>
    </div>
    
</div>

<!-- Modal Retry -->
<div class="modal fade" id="modalRetry" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content">
            <div class="modal-header wa-header">
                <h5 class="modal-title"><i class="fas fa-redo me-2"></i>Kirim Ulang</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <i class="fab fa-whatsapp wa-icon"></i>
                <p style="color: #64748b; margin-bottom: 8px;">Kirim ulang slip gaji ke:</p>
                <h6 id="retryNama" style="font-weight: 600; color: #1e293b;">-</h6>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-success btn-sm" id="btnConfirmRetry">
                    <i class="fab fa-whatsapp me-1"></i>Kirim Sekarang
                </button>
            </div>
        </div>
    </div>
</div>

<!-- External JavaScript -->
<script src="<?= base_url('assets/js/custom/penggajian/riwayat_pengiriman.js'); ?>"></script>
<script type="text/javascript">
// Initialize configuration for JavaScript module
if (typeof RiwayatPengiriman !== 'undefined') {
    RiwayatPengiriman.setConfig(
        '<?= base_url(); ?>',
        '<?= $this->security->get_csrf_token_name(); ?>',
        '<?= $this->security->get_csrf_hash(); ?>'
    );
}
</script>