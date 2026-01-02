<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<?php
// Default values jika variabel tidak didefinisikan
$filter = isset($filter) ? $filter : [
    'bulan' => date('n'),
    'tahun' => date('Y'),
    'divisi_id' => '',
    'lapak_id' => '',
    'search' => '',
    'sort' => 'terbaru'
];
$bulan_list = isset($bulan_list) ? $bulan_list : [
    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
];
$tahun_list = isset($tahun_list) ? $tahun_list : range(date('Y') - 2, date('Y') + 1);
$divisi_list = isset($divisi_list) ? $divisi_list : [];
$lapak_list = isset($lapak_list) ? $lapak_list : [];
$penggajian = isset($penggajian) ? $penggajian : [];
$stats = isset($stats) ? $stats : (object)['pending' => 0, 'total_pending' => 0, 'approved_today' => 0];
$statistik_lapak = isset($statistik_lapak) ? $statistik_lapak : [];
?>

<!-- Load CSS -->
<link rel="stylesheet" href="<?= base_url('assets/css/custom/penggajian/approval.css'); ?>">

<div class="container-fluid py-4">
    
    <!-- CSRF Token Hidden -->
    <input type="hidden" id="csrf_token_name" value="<?= $this->security->get_csrf_token_name(); ?>">
    <input type="hidden" id="csrf_token_hash" value="<?= $this->security->get_csrf_hash(); ?>">
    
    <!-- Approval Header -->
    <div class="approval-header">
        <div class="row align-items-center">
            <div class="col-md-6">
                <h4><i class="fas fa-check-double me-2"></i>Approval Penggajian</h4>
                <p>Review dan setujui data gaji karyawan sebelum dibayarkan</p>
            </div>
            <div class="col-md-6">
                <div class="stats-row">
                    <div class="stat-box">
                        <div class="value"><?= $stats->pending ?? 0; ?></div>
                        <div class="label">Menunggu Approval</div>
                    </div>
                    <div class="stat-box">
                        <div class="value">Rp <?= number_format(($stats->total_pending ?? 0) / 1000000, 1); ?>jt</div>
                        <div class="label">Total Nilai</div>
                    </div>
                    <div class="stat-box">
                        <div class="value"><?= $stats->approved_today ?? 0; ?></div>
                        <div class="label">Disetujui Hari Ini</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Flash Messages -->
    <?php if ($this->session->flashdata('success')): ?>
    <div class="alert alert-success alert-approval alert-dismissible fade show" role="alert">
        <i class="fas fa-check-circle me-2"></i><?= $this->session->flashdata('success'); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>
    <?php if ($this->session->flashdata('error')): ?>
    <div class="alert alert-danger alert-approval alert-dismissible fade show" role="alert">
        <i class="fas fa-exclamation-circle me-2"></i><?= $this->session->flashdata('error'); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>
    
    <!-- Statistik per Lapak -->
    <?php if (!empty($statistik_lapak)): ?>
    <div class="statistik-card collapsed-card">
        <div class="card-header">
            <h6>
                <i class="fas fa-store text-info"></i>
                Statistik Draft per Lapak
                <span class="badge"><?= count($statistik_lapak); ?> Lapak</span>
            </h6>
            <button type="button" class="btn-collapse" data-card-widget="collapse">
                <i class="fas fa-plus"></i>
            </button>
        </div>
        <div class="card-body" style="display: none;">
            <div class="table-responsive">
                <table class="statistik-table">
                    <thead>
                        <tr>
                            <th>Lapak</th>
                            <th class="text-center">Jenis</th>
                            <th class="text-center">Jumlah Draft</th>
                            <th class="text-end">Total Gaji</th>
                            <th class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($statistik_lapak as $stat): ?>
                        <tr>
                            <td>
                                <strong><?= $stat->nama_lapak ?? '-'; ?></strong>
                                <br><small class="text-muted"><?= $stat->kode_lapak ?? ''; ?></small>
                            </td>
                            <td class="text-center">
                                <?php
                                $jenis = $stat->jenis_lokasi ?? '-';
                                $jenisClass = 'badge-pasar';
                                if ($jenis == 'kampus') $jenisClass = 'badge-kampus';
                                elseif ($jenis == 'perumahan') $jenisClass = 'badge-perumahan';
                                elseif ($jenis == 'perkantoran') $jenisClass = 'badge-perkantoran';
                                ?>
                                <span class="badge-jenis <?= $jenisClass; ?>"><?= ucfirst($jenis); ?></span>
                            </td>
                            <td class="text-center">
                                <span class="badge-count"><?= $stat->jumlah_draft ?? 0; ?></span>
                            </td>
                            <td class="text-end">Rp <?= number_format($stat->total_gaji ?? 0, 0, ',', '.'); ?></td>
                            <td class="text-center">
                                <button type="button" class="btn btn-sm btn-outline-info quick-select-lapak" 
                                        data-lapak-id="<?= $stat->lapak_id ?? ''; ?>">
                                    <i class="fas fa-check-square"></i>
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr>
                            <th colspan="2">Total</th>
                            <th class="text-center"><?= array_sum(array_column($statistik_lapak, 'jumlah_draft')); ?></th>
                            <th class="text-end">Rp <?= number_format(array_sum(array_column($statistik_lapak, 'total_gaji')), 0, ',', '.'); ?></th>
                            <th></th>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
    <?php endif; ?>
    
    <!-- Filter Section -->
    <div class="filter-card">
        <form method="GET" action="<?= base_url('penggajian/approval'); ?>" id="formFilter">
            <div class="filter-row">
                <div class="filter-group periode">
                    <label>Periode</label>
                    <div class="periode-inputs">
                        <select class="form-select" name="bulan" id="filterBulan">
                            <?php foreach ($bulan_list as $key => $nama): ?>
                            <option value="<?= $key; ?>" <?= (isset($filter['bulan']) && $filter['bulan'] == $key) ? 'selected' : ''; ?>>
                                <?= $nama; ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                        <select class="form-select" name="tahun" id="filterTahun">
                            <?php foreach ($tahun_list as $thn): ?>
                            <option value="<?= $thn; ?>" <?= (isset($filter['tahun']) && $filter['tahun'] == $thn) ? 'selected' : ''; ?>>
                                <?= $thn; ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="filter-group divisi">
                    <label>Divisi</label>
                    <select class="form-select" name="divisi_id" id="filterDivisi">
                        <option value="">Semua Divisi</option>
                        <?php foreach ($divisi_list as $d): ?>
                        <option value="<?= $d->id; ?>" <?= (isset($filter['divisi_id']) && $filter['divisi_id'] == $d->id) ? 'selected' : ''; ?>>
                            <?= $d->nama_divisi; ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="filter-group lapak">
                    <label><i class="fas fa-store me-1 text-info"></i>Lapak</label>
                    <select class="form-select" name="lapak_id" id="filterLapak">
                        <option value="">Semua Lapak</option>
                        <?php foreach ($lapak_list as $lpk): ?>
                        <option value="<?= $lpk->id; ?>" <?= (isset($filter['lapak_id']) && $filter['lapak_id'] == $lpk->id) ? 'selected' : ''; ?>>
                            <?= $lpk->nama_lapak; ?> (<?= $lpk->kode_lapak; ?>)
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="filter-group search">
                    <label>Cari Karyawan</label>
                    <input type="text" class="form-control" name="search" placeholder="NIK / Nama karyawan..."
                           value="<?= isset($filter['search']) ? $filter['search'] : ''; ?>">
                </div>
                <div class="filter-group sort">
                    <label>Urutkan</label>
                    <select class="form-select" name="sort" id="filterSort">
                        <option value="terbaru" <?= (isset($filter['sort']) && $filter['sort'] == 'terbaru') ? 'selected' : ''; ?>>Terbaru</option>
                        <option value="nama_asc" <?= (isset($filter['sort']) && $filter['sort'] == 'nama_asc') ? 'selected' : ''; ?>>Nama A-Z</option>
                        <option value="nama_desc" <?= (isset($filter['sort']) && $filter['sort'] == 'nama_desc') ? 'selected' : ''; ?>>Nama Z-A</option>
                        <option value="gaji_desc" <?= (isset($filter['sort']) && $filter['sort'] == 'gaji_desc') ? 'selected' : ''; ?>>Gaji Tertinggi</option>
                        <option value="gaji_asc" <?= (isset($filter['sort']) && $filter['sort'] == 'gaji_asc') ? 'selected' : ''; ?>>Gaji Terendah</option>
                    </select>
                </div>
                <div class="filter-group action">
                    <label>&nbsp;</label>
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn-filter">
                            <i class="fas fa-filter"></i> Filter
                        </button>
                        <a href="<?= base_url('penggajian/approval'); ?>" class="btn-reset">
                            <i class="fas fa-redo"></i>
                        </a>
                    </div>
                </div>
            </div>
        </form>
        
        <!-- Quick Filter -->
        <div class="quick-section">
            <div class="quick-filter">
                <span class="label">Quick:</span>
                <button type="button" class="btn quick-select" data-action="all">Pilih Semua</button>
                <button type="button" class="btn quick-select" data-action="above" data-amount="1000000">Gaji > 1jt</button>
                <button type="button" class="btn quick-select" data-action="below" data-amount="1000000">Gaji < 1jt</button>
            </div>
            <div class="quick-links">
                <a href="<?= base_url('penggajian/laporan_lapak'); ?>" class="btn btn-outline-info">
                    <i class="fas fa-store me-1"></i>Laporan Lapak
                </a>
                <a href="<?= base_url('penggajian'); ?>" class="btn btn-outline-primary">
                    <i class="fas fa-list me-1"></i>Lihat Semua Data
                </a>
            </div>
        </div>
    </div>
    
    <!-- Bulk Action Bar -->
    <div class="bulk-bar" id="bulkBar">
        <div class="selected-info">
            <span class="selected-count"><span id="selectedCount">0</span> data dipilih</span>
            <span class="selected-amount">Total: Rp <span id="selectedTotal">0</span></span>
        </div>
        <div class="bulk-actions">
            <button type="button" class="btn-clear-selection" id="btnClearSelection">
                <i class="fas fa-times me-1"></i>Batal
            </button>
            <button type="button" class="btn-approve-all" id="btnApproveSelected">
                <i class="fas fa-check-double me-1"></i>Approve Terpilih
            </button>
        </div>
    </div>
    
    <!-- Data Table -->
    <div class="table-card">
        <div class="card-header">
            <div>
                <h6><i class="fas fa-clock me-2 text-warning"></i>Menunggu Approval</h6>
                <p>Periode: <?= $bulan_list[$filter['bulan']] ?? 'Semua'; ?> <?= $filter['tahun'] ?? date('Y'); ?>
                <?php if (!empty($filter['lapak_id'])): ?>
                    <span class="badge bg-info text-white ms-1" style="font-size:0.65rem;">Filter Lapak Aktif</span>
                <?php endif; ?>
                </p>
            </div>
            <span class="badge-count"><?= count($penggajian ?? []); ?> Draft</span>
        </div>
        
        <?php if (!empty($penggajian)): ?>
        <div class="table-responsive">
            <table class="table-approval">
                <thead>
                    <tr>
                        <th class="text-center" style="width: 50px;">
                            <input type="checkbox" class="checkbox-approval" id="checkAll">
                        </th>
                        <th>Kode Gaji</th>
                        <th>Karyawan</th>
                        <th>Lapak</th>
                        <th class="text-center">Hari Kerja</th>
                        <th class="text-end">Gaji Pokok</th>
                        <th class="text-end">Bonus</th>
                        <th class="text-end">Potongan</th>
                        <th class="text-end">Gaji Bersih</th>
                        <th class="text-center">Status</th>
                        <th class="text-center" style="width: 140px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($penggajian as $gaji): ?>
                    <?php 
                    // Ambil data lapak dengan berbagai kemungkinan field name
                    $lapak_nama = '';
                    $lapak_kode = '';
                    $lapak_jenis = '';
                    $lapak_id_val = '';
                    
                    // Cek berbagai kemungkinan field name untuk lapak
                    if (!empty($gaji->nama_lapak)) {
                        $lapak_nama = $gaji->nama_lapak;
                    } elseif (!empty($gaji->lapak_utama)) {
                        $lapak_nama = $gaji->lapak_utama;
                    } elseif (!empty($gaji->lapak_nama)) {
                        $lapak_nama = $gaji->lapak_nama;
                    }
                    
                    if (!empty($gaji->kode_lapak)) {
                        $lapak_kode = $gaji->kode_lapak;
                    } elseif (!empty($gaji->kode_lapak_utama)) {
                        $lapak_kode = $gaji->kode_lapak_utama;
                    }
                    
                    if (!empty($gaji->jenis_lokasi_lapak)) {
                        $lapak_jenis = $gaji->jenis_lokasi_lapak;
                    } elseif (!empty($gaji->jenis_lokasi)) {
                        $lapak_jenis = $gaji->jenis_lokasi;
                    }
                    
                    if (!empty($gaji->lapak_id)) {
                        $lapak_id_val = $gaji->lapak_id;
                    } elseif (!empty($gaji->id_lapak)) {
                        $lapak_id_val = $gaji->id_lapak;
                    } elseif (!empty($gaji->lapak_utama_id)) {
                        $lapak_id_val = $gaji->lapak_utama_id;
                    }
                    ?>
                    <tr data-id="<?= $gaji->id; ?>" 
                        data-gaji="<?= $gaji->gaji_bersih; ?>" 
                        data-divisi="<?= isset($gaji->divisi_id) ? $gaji->divisi_id : ''; ?>"
                        data-lapak="<?= $lapak_id_val; ?>">
                        <td class="text-center">
                            <input type="checkbox" class="checkbox-approval row-check" 
                                   value="<?= $gaji->id; ?>"
                                   data-nama="<?= isset($gaji->nama_karyawan) ? $gaji->nama_karyawan : '-'; ?>"
                                   data-gaji="<?= $gaji->gaji_bersih; ?>"
                                   data-lapak="<?= $lapak_nama; ?>"
                                   data-lapak-id="<?= $lapak_id_val; ?>">
                        </td>
                        <td>
                            <span class="text-primary fw-bold" style="font-size:0.8rem;"><?= isset($gaji->kode_gaji) ? $gaji->kode_gaji : '-'; ?></span>
                            <br>
                            <small class="text-muted"><?= isset($gaji->created_at) ? date('d/m/Y', strtotime($gaji->created_at)) : '-'; ?></small>
                        </td>
                        <td>
                            <div class="karyawan-cell">
                                <div class="karyawan-avatar">
                                    <?= strtoupper(substr(isset($gaji->nama_karyawan) ? $gaji->nama_karyawan : 'K', 0, 2)); ?>
                                </div>
                                <div class="karyawan-detail">
                                    <h6><?= isset($gaji->nama_karyawan) ? $gaji->nama_karyawan : '-'; ?></h6>
                                    <small><?= isset($gaji->nik) ? $gaji->nik : '-'; ?> • <?= isset($gaji->nama_divisi) ? $gaji->nama_divisi : '-'; ?></small>
                                </div>
                            </div>
                        </td>
                        <!-- Kolom Lapak -->
                        <td class="lapak-cell">
                            <?php if (!empty($lapak_nama)): ?>
                            <div>
                                <span class="lapak-name">
                                    <i class="fas fa-store"></i> <?= $lapak_nama; ?>
                                </span>
                                <?php if (!empty($lapak_kode)): ?>
                                <div class="lapak-code"><?= $lapak_kode; ?></div>
                                <?php endif; ?>
                                <?php if (!empty($lapak_jenis)): 
                                    $jenisClass = 'badge-pasar';
                                    if ($lapak_jenis == 'kampus') $jenisClass = 'badge-kampus';
                                    elseif ($lapak_jenis == 'perumahan') $jenisClass = 'badge-perumahan';
                                    elseif ($lapak_jenis == 'perkantoran') $jenisClass = 'badge-perkantoran';
                                ?>
                                <span class="badge-jenis <?= $jenisClass; ?>"><?= ucfirst($lapak_jenis); ?></span>
                                <?php endif; ?>
                            </div>
                            <?php else: ?>
                            <span class="text-muted">-</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-center">
                            <span class="badge bg-light text-dark" style="font-size:0.75rem;"><?= isset($gaji->total_hari_kerja) ? $gaji->total_hari_kerja : 0; ?> hari</span>
                        </td>
                        <td class="text-end">
                            <span class="money-cell">Rp <?= number_format(isset($gaji->gaji_pokok_bersih) ? $gaji->gaji_pokok_bersih : 0, 0, ',', '.'); ?></span>
                        </td>
                        <td class="text-end">
                            <span class="money-cell money-positive">+<?= number_format(isset($gaji->total_bonus_omset) ? $gaji->total_bonus_omset : 0, 0, ',', '.'); ?></span>
                        </td>
                        <td class="text-end">
                            <span class="money-cell money-negative">-<?= number_format(isset($gaji->total_potongan) ? $gaji->total_potongan : 0, 0, ',', '.'); ?></span>
                        </td>
                        <td class="text-end">
                            <span class="money-cell money-total">Rp <?= number_format(isset($gaji->gaji_bersih) ? $gaji->gaji_bersih : 0, 0, ',', '.'); ?></span>
                        </td>
                        <td class="text-center">
                            <span class="badge-draft">
                                <i class="fas fa-clock"></i> Draft
                            </span>
                        </td>
                        <td class="text-center">
                            <div class="d-flex gap-1 justify-content-center">
                                <a href="<?= base_url('penggajian/detail/' . $gaji->id); ?>" class="btn-detail" title="Detail">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <button type="button" class="btn-approve-single btn-approve" 
                                        data-id="<?= $gaji->id; ?>"
                                        data-nama="<?= isset($gaji->nama_karyawan) ? $gaji->nama_karyawan : '-'; ?>"
                                        data-gaji="<?= $gaji->gaji_bersih; ?>"
                                        data-lapak="<?= $lapak_nama; ?>">
                                    <i class="fas fa-check"></i> Approve
                                </button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Table Footer -->
        <div class="table-footer">
            <span class="info">Menampilkan <?= count($penggajian); ?> data draft</span>
            <span class="total">
                Total Gaji Bersih: <strong>Rp <?= number_format(array_sum(array_column($penggajian, 'gaji_bersih')), 0, ',', '.'); ?></strong>
            </span>
        </div>
        
        <?php else: ?>
        <!-- Empty State -->
        <div class="empty-state">
            <i class="fas fa-check-circle text-success"></i>
            <h5>Tidak Ada Data Pending</h5>
            <p>
                Semua data gaji pada periode ini sudah di-approve.
                <?php if (!empty($filter['lapak_id'])): ?>
                <br><span class="text-info">Atau tidak ada data untuk lapak yang dipilih.</span>
                <?php endif; ?>
            </p>
            <div class="mt-3">
                <a href="<?= base_url('penggajian/proses'); ?>" class="btn btn-primary btn-sm me-2">
                    <i class="fas fa-plus me-1"></i>Proses Gaji Baru
                </a>
                <a href="<?= base_url('penggajian'); ?>" class="btn btn-outline-secondary btn-sm">
                    <i class="fas fa-list me-1"></i>Lihat Semua Data
                </a>
            </div>
        </div>
        <?php endif; ?>
    </div>
    
    <!-- Info Box -->
    <div class="row mt-4">
        <div class="col-md-6 mb-3">
            <div class="info-box">
                <h6><i class="fas fa-info-circle me-2"></i>Informasi Approval</h6>
                <ul>
                    <li><i class="fas fa-check"></i>Hanya data dengan status <strong>Draft</strong> yang dapat di-approve</li>
                    <li><i class="fas fa-check"></i>Data yang sudah di-approve tidak dapat diedit</li>
                    <li><i class="fas fa-check"></i>Approval dilakukan oleh <strong>Super Admin</strong></li>
                    <li><i class="fas fa-check"></i>Filter lapak untuk approve per lokasi</li>
                    <li><i class="fas fa-check"></i>Setelah approve, lanjutkan ke proses pembayaran</li>
                </ul>
            </div>
        </div>
        <div class="col-md-6 mb-3">
            <div class="info-box alur-box">
                <h6><i class="fas fa-route me-2"></i>Alur Penggajian</h6>
                <div class="alur-flow">
                    <div class="step">
                        <span class="num step-1">1</span>
                        <span>Proses Gaji</span>
                    </div>
                    <i class="fas fa-arrow-right arrow"></i>
                    <div class="step">
                        <span class="num step-2">2</span>
                        <strong>Approval</strong>
                    </div>
                    <i class="fas fa-arrow-right arrow"></i>
                    <div class="step">
                        <span class="num step-3">3</span>
                        <span>Pembayaran</span>
                    </div>
                    <i class="fas fa-arrow-right arrow"></i>
                    <div class="step">
                        <span class="num step-4">4</span>
                        <span>Kirim Slip</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
</div>

<!-- Modal Approve Single -->
<div class="modal fade" id="modalApprove" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-check-circle text-success me-2"></i>Konfirmasi Approval</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Anda akan meng-approve slip gaji:</p>
                <div class="approve-info-box mb-3">
                    <div class="row-item">
                        <span>Karyawan:</span>
                        <strong id="approveNama">-</strong>
                    </div>
                    <div class="row-item" id="approveLapakRow" style="display: none;">
                        <span><i class="fas fa-store me-1"></i>Lapak:</span>
                        <strong id="approveLapak" class="text-info">-</strong>
                    </div>
                    <div class="row-item">
                        <span>Gaji Bersih:</span>
                        <strong id="approveGaji" class="text-primary">Rp 0</strong>
                    </div>
                </div>
                <div class="alert alert-warning py-2 mb-0" style="font-size:0.8rem;">
                    <i class="fas fa-exclamation-triangle me-1"></i>Data yang sudah di-approve tidak dapat diedit lagi.
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-success btn-sm" id="btnConfirmApprove">
                    <i class="fas fa-check me-1"></i>Ya, Approve
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Approve Batch -->
<div class="modal fade" id="modalApproveBatch" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-check-double text-success me-2"></i>Approval Batch</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Anda akan meng-approve <strong id="batchCount">0</strong> slip gaji berikut:</p>
                
                <div class="preview-modal-body" id="previewList">
                    <!-- List akan diisi via JavaScript -->
                </div>
                
                <div class="summary-box">
                    <div class="row-item">
                        <span>Jumlah Karyawan</span>
                        <strong id="summaryCount">0</strong>
                    </div>
                    <div class="row-item total-row">
                        <span>Total Gaji Bersih</span>
                        <strong id="summaryTotal">Rp 0</strong>
                    </div>
                </div>
                
                <div class="alert alert-warning py-2 mt-3 mb-0" style="font-size:0.8rem;">
                    <i class="fas fa-exclamation-triangle me-1"></i>Tindakan ini akan meng-approve semua data yang dipilih dan tidak dapat dibatalkan.
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-success btn-sm" id="btnConfirmBatchApprove">
                    <i class="fas fa-check-double me-1"></i>Approve Semua
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Load JavaScript -->
<script src="<?= base_url('assets/js/custom/penggajian/approval.js'); ?>"></script>
<script type="text/javascript">
// Set configuration from PHP
window.setApprovalConfig({
    baseUrl: '<?= base_url(); ?>',
    csrfName: '<?= $this->security->get_csrf_token_name(); ?>',
    csrfHash: '<?= $this->security->get_csrf_hash(); ?>'
});
</script>