<!-- ============================================
     FILE: application/views/karyawan/detail.php
     VERSION: 2.5 - External CSS/JS
     
     CHANGELOG v2.5:
     - Extracted CSS to external file
     - Extracted JS to external file with wait for jQuery pattern
     - Removed inline CSS and JS
     ============================================ -->

<?php
// ============================================
// DATA PREPARATION - Consolidate data sources
// ============================================

// Debug mode - set ke FALSE untuk production
$debug_mode = FALSE;

// Consolidate uang bensin dari berbagai sumber
$uang_bensin_display = 0;
$uang_bensin_source = 'Tidak ada data';

// Prioritas 1: Dari gaji_info
if (isset($gaji_info) && !empty($gaji_info->uang_bensin_bulanan) && $gaji_info->uang_bensin_bulanan > 0) {
    $uang_bensin_display = (float) $gaji_info->uang_bensin_bulanan;
    $uang_bensin_source = 'gaji_info';
}
// Prioritas 2: Dari info_uang_bensin
elseif (isset($info_uang_bensin) && !empty($info_uang_bensin->uang_bensin_bulanan) && $info_uang_bensin->uang_bensin_bulanan > 0) {
    $uang_bensin_display = (float) $info_uang_bensin->uang_bensin_bulanan;
    $uang_bensin_source = 'info_uang_bensin';
}
// Prioritas 3: Dari lapak_aktif
elseif (isset($lapak_aktif) && !empty($lapak_aktif->uang_bensin_bulanan) && $lapak_aktif->uang_bensin_bulanan > 0) {
    $uang_bensin_display = (float) $lapak_aktif->uang_bensin_bulanan;
    $uang_bensin_source = 'lapak_aktif';
}
// Prioritas 4: Dari karyawan langsung (jika ada)
elseif (isset($karyawan) && !empty($karyawan->uang_bensin_bulanan) && $karyawan->uang_bensin_bulanan > 0) {
    $uang_bensin_display = (float) $karyawan->uang_bensin_bulanan;
    $uang_bensin_source = 'karyawan';
}

// Consolidate uang bersih alat
$uang_bersih_alat_display = 0;
if (isset($total_uang_bersih_alat) && $total_uang_bersih_alat > 0) {
    $uang_bersih_alat_display = (float) $total_uang_bersih_alat;
}

// Consolidate lapak info
$lapak_nama = '-';
$lapak_jarak = 0;
$lapak_kode = '';
$has_lapak = false;

if (isset($lapak_aktif) && !empty($lapak_aktif)) {
    $has_lapak = true;
    $lapak_nama = $lapak_aktif->nama_lapak ?? '-';
    $lapak_jarak = (float) ($lapak_aktif->jarak_dari_gudang_km ?? 0);
    $lapak_kode = $lapak_aktif->kode_lapak ?? '';
} elseif (isset($gaji_info) && !empty($gaji_info->nama_lapak)) {
    $has_lapak = true;
    $lapak_nama = $gaji_info->nama_lapak;
    $lapak_jarak = (float) ($gaji_info->jarak_km ?? 0);
    $lapak_kode = $gaji_info->kode_lapak ?? '';
} elseif (isset($info_uang_bensin) && !empty($info_uang_bensin->nama_lapak)) {
    $has_lapak = true;
    $lapak_nama = $info_uang_bensin->nama_lapak;
    $lapak_jarak = (float) ($info_uang_bensin->jarak_km ?? 0);
    $lapak_kode = $info_uang_bensin->kode_lapak ?? '';
} elseif (isset($karyawan) && !empty($karyawan->nama_lapak)) {
    $has_lapak = true;
    $lapak_nama = $karyawan->nama_lapak;
    $lapak_jarak = (float) ($karyawan->jarak_dari_gudang_km ?? 0);
    $lapak_kode = $karyawan->kode_lapak ?? '';
}

// Gaji info consolidation
$gaji_pokok_bulanan = 0;
$gaji_pokok_harian = 0;

if (isset($gaji_info)) {
    $gaji_pokok_bulanan = (float) ($gaji_info->gaji_pokok_bulanan ?? 0);
    $gaji_pokok_harian = (float) ($gaji_info->gaji_pokok_harian ?? 0);
} elseif (isset($karyawan)) {
    $gaji_pokok_bulanan = (float) ($karyawan->gaji_pokok_bulanan ?? $karyawan->gaji_pokok_divisi ?? 0);
    $gaji_pokok_harian = (float) ($karyawan->gaji_pokok_harian ?? $karyawan->gaji_harian_divisi ?? 0);
}
?>

<!-- External CSS -->
<link rel="stylesheet" href="<?= base_url('assets/css/custom/karyawan/detail.css'); ?>">

<!-- Main content -->
<section class="content">
    <div class="container-fluid">
        
        <?php if ($debug_mode): ?>
        <!-- DEBUG INFO - Remove in production -->
        <div class="alert alert-warning alert-dismissible fade show" role="alert">
            <strong><i class="fas fa-bug mr-1"></i>Debug Info:</strong>
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
            <ul class="mb-0 mt-2">
                <li><strong>Uang Bensin:</strong> Rp <?= number_format($uang_bensin_display, 0, ',', '.') ?> (source: <?= $uang_bensin_source ?>)</li>
                <li><strong>Uang Bersih Alat:</strong> Rp <?= number_format($uang_bersih_alat_display, 0, ',', '.') ?></li>
                <li><strong>Lapak:</strong> <?= $lapak_nama ?> (<?= $lapak_jarak ?> km)</li>
                <li><strong>Has Lapak:</strong> <?= $has_lapak ? 'Yes' : 'No' ?></li>
            </ul>
        </div>
        <?php endif; ?>
        
        <!-- Tombol Aksi -->
        <div class="row mb-3">
            <div class="col-12">
                <a href="<?= base_url('karyawan') ?>" class="btn btn-secondary">
                    <i class="fas fa-arrow-left mr-1"></i>Kembali
                </a>
                <a href="<?= base_url('karyawan/edit/' . $karyawan->id) ?>" class="btn btn-warning">
                    <i class="fas fa-edit mr-1"></i>Edit Data
                </a>
                <button type="button" class="btn btn-<?= ($karyawan->status == 'aktif') ? 'secondary' : 'success' ?>" 
                        onclick="toggleStatus(<?= $karyawan->id ?>, '<?= htmlspecialchars($karyawan->nama_lengkap, ENT_QUOTES) ?>', '<?= $karyawan->status ?>')">
                    <i class="fas fa-<?= ($karyawan->status == 'aktif') ? 'user-slash' : 'user-check' ?> mr-1"></i>
                    <?= ($karyawan->status == 'aktif') ? 'Nonaktifkan' : 'Aktifkan' ?>
                </button>
                <button type="button" class="btn btn-danger" onclick="confirmDelete(<?= $karyawan->id ?>, '<?= htmlspecialchars($karyawan->nama_lengkap, ENT_QUOTES) ?>')">
                    <i class="fas fa-trash mr-1"></i>Hapus
                </button>
                <a href="<?= base_url('karyawan/print_card/' . $karyawan->id) ?>" class="btn btn-info" target="_blank">
                    <i class="fas fa-id-card mr-1"></i>Cetak Kartu
                </a>
                
                <!-- WhatsApp Button -->
                <?php if (!empty($karyawan->no_hp)): ?>
                <a href="https://wa.me/<?= preg_replace('/^0/', '62', $karyawan->no_hp) ?>" 
                   class="btn btn-success float-right" target="_blank">
                    <i class="fab fa-whatsapp mr-1"></i>Hubungi via WA
                </a>
                <?php endif; ?>
            </div>
        </div>

        <div class="row">
            <!-- ============================================
                 KOLOM KIRI: Data Pribadi
                 ============================================ -->
            <div class="col-md-4">
                
                <!-- Card Foto & Info Dasar -->
                <div class="card card-primary card-outline">
                    <div class="card-body box-profile">
                        <div class="text-center">
                            <?php 
                            $foto_path = FCPATH . 'uploads/karyawan/' . ($karyawan->foto ?? 'default.png');
                            $foto_url = file_exists($foto_path) 
                                ? base_url('uploads/karyawan/' . $karyawan->foto) 
                                : base_url('assets/img/default-avatar.svg');
                            ?>
                            <img class="profile-user-img img-fluid img-circle elevation-2" 
                                 src="<?= $foto_url ?>" 
                                 alt="Foto <?= htmlspecialchars($karyawan->nama_lengkap) ?>"
                                 style="width: 150px; height: 150px; object-fit: cover;"
                                 onerror="this.src='<?= base_url('assets/img/default-avatar.svg') ?>'">
                        </div>

                        <h3 class="profile-username text-center mt-3">
                            <?= htmlspecialchars($karyawan->nama_lengkap) ?>
                        </h3>
                        <p class="text-muted text-center">
                            <i class="fas fa-building mr-1"></i><?= $karyawan->nama_divisi ?? '-' ?>
                        </p>

                        <ul class="list-group list-group-unbordered mb-3">
                            <li class="list-group-item">
                                <b><i class="fas fa-id-badge mr-1 text-secondary"></i>NIK</b> 
                                <span class="float-right">
                                    <span class="badge badge-secondary"><?= $karyawan->nik ?></span>
                                </span>
                            </li>
                            <li class="list-group-item">
                                <b><i class="fas fa-toggle-on mr-1 text-secondary"></i>Status</b> 
                                <span class="float-right">
                                    <?php
                                    $status_config = [
                                        'aktif' => ['badge' => 'success', 'icon' => 'check-circle'],
                                        'non-aktif' => ['badge' => 'warning', 'icon' => 'pause-circle'],
                                        'resign' => ['badge' => 'danger', 'icon' => 'times-circle']
                                    ];
                                    $cfg = $status_config[$karyawan->status] ?? $status_config['aktif'];
                                    ?>
                                    <span class="badge badge-<?= $cfg['badge'] ?>">
                                        <i class="fas fa-<?= $cfg['icon'] ?> mr-1"></i><?= ucfirst($karyawan->status) ?>
                                    </span>
                                </span>
                            </li>
                            <li class="list-group-item">
                                <b><i class="fas fa-user-tag mr-1 text-secondary"></i>Tipe Karyawan</b> 
                                <span class="float-right">
                                    <?php 
                                    $status_karyawan = $karyawan->status_karyawan ?? 'tetap';
                                    $badge_sk = 'badge-primary';
                                    $icon_sk = 'fa-user-tie';
                                    if ($status_karyawan == 'kontrak') {
                                        $badge_sk = 'badge-warning';
                                        $icon_sk = 'fa-file-signature';
                                    } elseif ($status_karyawan == 'magang') {
                                        $badge_sk = 'badge-secondary';
                                        $icon_sk = 'fa-user-graduate';
                                    }
                                    ?>
                                    <span class="badge <?= $badge_sk ?>">
                                        <i class="fas <?= $icon_sk ?> mr-1"></i><?= ucfirst($status_karyawan) ?>
                                    </span>
                                </span>
                            </li>
                            <li class="list-group-item">
                                <b><i class="fas fa-clock mr-1 text-secondary"></i>Masa Kerja</b> 
                                <span class="float-right">
                                    <span class="badge badge-info"><?= $karyawan->masa_kerja_text ?? '-' ?></span>
                                </span>
                            </li>
                        </ul>
                    </div>
                </div>

                <!-- Card Data Pribadi -->
                <div class="card card-secondary">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-user mr-1"></i>Data Pribadi
                        </h3>
                    </div>
                    <div class="card-body">
                        
                        <strong><i class="fas fa-map-marker-alt mr-1 text-primary"></i>Tempat, Tanggal Lahir</strong>
                        <p class="text-muted">
                            <?= $karyawan->tempat_lahir ?: '-' ?>, 
                            <?= $karyawan->tanggal_lahir ? date('d F Y', strtotime($karyawan->tanggal_lahir)) : '-' ?>
                            <?php if (!empty($karyawan->usia)): ?>
                                <span class="badge badge-light"><?= $karyawan->usia ?></span>
                            <?php endif; ?>
                        </p>
                        <hr>

                        <strong><i class="fas fa-venus-mars mr-1 text-primary"></i>Jenis Kelamin</strong>
                        <p class="text-muted">
                            <?php if ($karyawan->jenis_kelamin == 'L'): ?>
                                <i class="fas fa-mars text-primary mr-1"></i>Laki-laki
                            <?php else: ?>
                                <i class="fas fa-venus text-danger mr-1"></i>Perempuan
                            <?php endif; ?>
                        </p>
                        <hr>

                        <strong><i class="fas fa-home mr-1 text-primary"></i>Alamat</strong>
                        <p class="text-muted"><?= $karyawan->alamat ?: '-' ?></p>
                        <hr>

                        <strong><i class="fab fa-whatsapp mr-1 text-success"></i>No. HP/WhatsApp</strong>
                        <p class="text-muted">
                            <?php if (!empty($karyawan->no_hp)): ?>
                            <a href="https://wa.me/<?= preg_replace('/^0/', '62', $karyawan->no_hp) ?>" 
                               target="_blank" class="text-success">
                                <?= $karyawan->no_hp ?>
                                <i class="fas fa-external-link-alt ml-1" style="font-size: 10px;"></i>
                            </a>
                            <?php else: ?>
                            -
                            <?php endif; ?>
                        </p>
                        
                    </div>
                </div>

                <!-- CARD LAPAK & UANG BENSIN -->
                <div class="card card-success">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-store mr-1"></i>Lapak & Uang Bensin
                        </h3>
                    </div>
                    <div class="card-body">
                        <?php if ($has_lapak): ?>
                            <div class="text-center mb-3">
                                <span class="badge badge-success badge-lg p-2" style="font-size: 1rem;">
                                    <i class="fas fa-store mr-1"></i><?= htmlspecialchars($lapak_nama) ?>
                                </span>
                            </div>
                            
                            <ul class="list-group list-group-flush">
                                <?php if (!empty($lapak_kode)): ?>
                                <li class="list-group-item d-flex justify-content-between px-0">
                                    <span><i class="fas fa-barcode mr-1 text-muted"></i>Kode Lapak</span>
                                    <strong><?= $lapak_kode ?></strong>
                                </li>
                                <?php endif; ?>
                                <li class="list-group-item d-flex justify-content-between px-0">
                                    <span><i class="fas fa-road mr-1 text-muted"></i>Jarak dari Gudang</span>
                                    <strong class="text-primary"><?= number_format($lapak_jarak, 1) ?> km</strong>
                                </li>
                                <?php if (isset($lapak_aktif) && !empty($lapak_aktif->jenis_penugasan)): ?>
                                <li class="list-group-item d-flex justify-content-between px-0">
                                    <span><i class="fas fa-tag mr-1 text-muted"></i>Jenis Penugasan</span>
                                    <?php
                                    $jenis_badge = [
                                        'tetap' => 'success',
                                        'rotasi' => 'info',
                                        'backup' => 'warning'
                                    ];
                                    $jenis = $lapak_aktif->jenis_penugasan ?? 'tetap';
                                    ?>
                                    <span class="badge badge-<?= $jenis_badge[$jenis] ?? 'secondary' ?>">
                                        <?= ucfirst($jenis) ?>
                                    </span>
                                </li>
                                <?php endif; ?>
                                <?php if (isset($lapak_aktif) && !empty($lapak_aktif->tanggal_mulai)): ?>
                                <li class="list-group-item d-flex justify-content-between px-0">
                                    <span><i class="fas fa-calendar mr-1 text-muted"></i>Mulai Penugasan</span>
                                    <span><?= date('d M Y', strtotime($lapak_aktif->tanggal_mulai)) ?></span>
                                </li>
                                <?php endif; ?>
                            </ul>
                            
                            <!-- INFO UANG BENSIN -->
                            <hr>
                            <div class="bg-warning-light p-3 rounded">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="font-weight-bold">
                                        <i class="fas fa-gas-pump text-warning mr-1"></i>Uang Bensin Bulanan
                                    </span>
                                    <span class="h5 mb-0 text-success font-weight-bold">
                                        Rp <?= number_format($uang_bensin_display, 0, ',', '.') ?>
                                    </span>
                                </div>
                                <small class="text-muted d-block">
                                    <i class="fas fa-info-circle mr-1"></i>
                                    Dihitung otomatis dari data lapak (<?= number_format($lapak_jarak, 1) ?> km)
                                </small>
                            </div>
                            
                            <?php if (isset($lapak_aktif) && !empty($lapak_aktif->alamat)): ?>
                                <hr>
                                <small class="text-muted">
                                    <i class="fas fa-map-marker-alt mr-1"></i><?= htmlspecialchars($lapak_aktif->alamat) ?>
                                </small>
                            <?php endif; ?>
                        <?php else: ?>
                            <div class="text-center py-3">
                                <i class="fas fa-store-slash fa-3x text-muted mb-2"></i>
                                <p class="text-muted mb-2">Belum ditugaskan ke lapak</p>
                                <a href="<?= base_url('penugasan_lapak/add?karyawan_id=' . $karyawan->id) ?>" class="btn btn-sm btn-primary">
                                    <i class="fas fa-plus mr-1"></i>Tugaskan ke Lapak
                                </a>
                            </div>
                            
                            <?php if ($uang_bensin_display > 0): ?>
                            <hr>
                            <div class="bg-warning-light p-3 rounded">
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="font-weight-bold">
                                        <i class="fas fa-gas-pump text-warning mr-1"></i>Uang Bensin
                                    </span>
                                    <span class="h5 mb-0 text-success font-weight-bold">
                                        Rp <?= number_format($uang_bensin_display, 0, ',', '.') ?>
                                    </span>
                                </div>
                            </div>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>

            </div>

            <!-- ============================================
                 KOLOM KANAN: Info Gaji & Statistik
                 ============================================ -->
            <div class="col-md-8">
                
                <!-- CARD INFO GAJI -->
                <div class="card card-info">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-money-bill-wave mr-1"></i>Informasi Gaji
                        </h3>
                        <?php 
                        $status_karyawan = $karyawan->status_karyawan ?? 'tetap';
                        $tipe_label = ucfirst($status_karyawan);
                        $tipe_badge = 'badge-primary';
                        if ($status_karyawan == 'kontrak') $tipe_badge = 'badge-warning';
                        elseif ($status_karyawan == 'magang') $tipe_badge = 'badge-info';
                        ?>
                        <div class="card-tools">
                            <span class="badge <?= $tipe_badge ?>">
                                <i class="fas fa-user-tag mr-1"></i><?= $tipe_label ?>
                            </span>
                        </div>
                    </div>
                    <div class="card-body">
                        
                        <!-- Alert Info Gaji -->
                        <?php
                        $alert_class = 'alert-primary';
                        $icon_class = 'fa-user-tie';
                        if ($status_karyawan == 'kontrak') {
                            $alert_class = 'alert-warning';
                            $icon_class = 'fa-file-signature';
                        } elseif ($status_karyawan == 'magang') {
                            $alert_class = 'alert-info';
                            $icon_class = 'fa-user-graduate';
                        }
                        ?>
                        <div class="alert <?= $alert_class ?> mb-3">
                            <div class="d-flex align-items-center">
                                <i class="fas <?= $icon_class ?> fa-2x mr-3"></i>
                                <div>
                                    <strong>Karyawan <?= $tipe_label ?></strong> divisi <strong><?= $karyawan->nama_divisi ?? '-' ?></strong>
                                    <br>
                                    <span class="h5 mb-0">Menerima gaji <strong>Rp <?= number_format($gaji_pokok_bulanan, 0, ',', '.') ?></strong> / bulan</span>
                                    <?php if (!empty($karyawan->gaji_pokok_override) && $karyawan->gaji_pokok_override > 0): ?>
                                        <br><small><i class="fas fa-star mr-1"></i>Menggunakan Gaji Override</small>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <!-- Kolom Kiri: Gaji Pokok -->
                            <div class="col-md-6">
                                <div class="info-box bg-gradient-success mb-3">
                                    <span class="info-box-icon"><i class="fas fa-wallet"></i></span>
                                    <div class="info-box-content">
                                        <span class="info-box-text">Gaji Pokok / Bulan</span>
                                        <span class="info-box-number">
                                            Rp <?= number_format($gaji_pokok_bulanan, 0, ',', '.') ?>
                                        </span>
                                        <?php if (!empty($karyawan->gaji_pokok_override) && $karyawan->gaji_pokok_override > 0): ?>
                                            <small class="text-white-50">
                                                <i class="fas fa-star mr-1"></i>Override
                                            </small>
                                        <?php else: ?>
                                            <small class="text-white-50">
                                                <i class="fas fa-check mr-1"></i><?= $tipe_label ?>
                                            </small>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                
                                <div class="info-box bg-gradient-primary mb-3">
                                    <span class="info-box-icon"><i class="fas fa-calendar-day"></i></span>
                                    <div class="info-box-content">
                                        <span class="info-box-text">Gaji Pokok / Hari</span>
                                        <span class="info-box-number">
                                            Rp <?= number_format($gaji_pokok_harian, 0, ',', '.') ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Kolom Kanan: Uang Bensin & Uang Bersih Alat -->
                            <div class="col-md-6">
                                <div class="info-box bg-gradient-warning mb-3">
                                    <span class="info-box-icon"><i class="fas fa-gas-pump"></i></span>
                                    <div class="info-box-content">
                                        <span class="info-box-text">Uang Bensin / Bulan</span>
                                        <span class="info-box-number">
                                            Rp <?= number_format($uang_bensin_display, 0, ',', '.') ?>
                                        </span>
                                        <?php if ($has_lapak): ?>
                                            <small class="text-dark">
                                                <i class="fas fa-store mr-1"></i><?= htmlspecialchars($lapak_nama) ?>
                                            </small>
                                        <?php else: ?>
                                            <small class="text-dark">Belum ada lapak</small>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                
                                <div class="info-box bg-gradient-info mb-3">
                                    <span class="info-box-icon"><i class="fas fa-hand-sparkles"></i></span>
                                    <div class="info-box-content">
                                        <span class="info-box-text">Uang Bersih Alat / Bulan</span>
                                        <span class="info-box-number">
                                            Rp <?= number_format($uang_bersih_alat_display, 0, ',', '.') ?>
                                        </span>
                                        <small class="text-white-50">Bulan <?= date('F Y') ?></small>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Perbandingan Gaji per Tipe -->
                        <div id="gajiComparisonSection">
                            <hr class="my-3">
                            <div class="alert alert-light border-0 bg-gradient-light p-2 mb-2">
                                <i class="fas fa-balance-scale mr-1 text-primary"></i>
                                <strong>Perbandingan Gaji Divisi <?= $karyawan->nama_divisi ?? '' ?>:</strong>
                            </div>
                            <div class="row">
                                <!-- Card Tetap -->
                                <div class="col-4">
                                    <div class="card <?= ($status_karyawan == 'tetap') ? 'bg-primary text-white' : 'card-outline card-primary' ?> mb-2" id="cardGajiTetap">
                                        <div class="card-body p-2 text-center">
                                            <i class="fas fa-user-tie <?= ($status_karyawan == 'tetap') ? 'text-white' : 'text-primary' ?>"></i>
                                            <div class="font-weight-bold <?= ($status_karyawan == 'tetap') ? 'text-white' : 'text-primary' ?>">TETAP</div>
                                            <h5 class="mb-0 <?= ($status_karyawan == 'tetap') ? 'text-white' : 'text-success' ?>" id="compGajiTetapBulanan">
                                                <i class="fas fa-spinner fa-spin"></i>
                                            </h5>
                                            <small class="<?= ($status_karyawan == 'tetap') ? 'text-white-50' : 'text-muted' ?>" id="compGajiTetapHarian">-/hari</small>
                                        </div>
                                    </div>
                                </div>
                                <!-- Card Kontrak -->
                                <div class="col-4">
                                    <div class="card <?= ($status_karyawan == 'kontrak') ? 'bg-warning' : 'card-outline card-warning' ?> mb-2" id="cardGajiKontrak">
                                        <div class="card-body p-2 text-center">
                                            <i class="fas fa-file-signature <?= ($status_karyawan == 'kontrak') ? 'text-dark' : 'text-warning' ?>"></i>
                                            <div class="font-weight-bold <?= ($status_karyawan == 'kontrak') ? 'text-dark' : 'text-warning' ?>">KONTRAK</div>
                                            <h5 class="mb-0 <?= ($status_karyawan == 'kontrak') ? 'text-dark' : 'text-success' ?>" id="compGajiKontrakBulanan">
                                                <i class="fas fa-spinner fa-spin"></i>
                                            </h5>
                                            <small class="<?= ($status_karyawan == 'kontrak') ? 'text-dark' : 'text-muted' ?>" id="compGajiKontrakHarian">-/hari</small>
                                        </div>
                                    </div>
                                </div>
                                <!-- Card Magang -->
                                <div class="col-4">
                                    <div class="card <?= ($status_karyawan == 'magang') ? 'bg-info text-white' : 'card-outline card-info' ?> mb-2" id="cardGajiMagang">
                                        <div class="card-body p-2 text-center">
                                            <i class="fas fa-user-graduate <?= ($status_karyawan == 'magang') ? 'text-white' : 'text-info' ?>"></i>
                                            <div class="font-weight-bold <?= ($status_karyawan == 'magang') ? 'text-white' : 'text-info' ?>">MAGANG</div>
                                            <h5 class="mb-0 <?= ($status_karyawan == 'magang') ? 'text-white' : 'text-success' ?>" id="compGajiMagangBulanan">
                                                <i class="fas fa-spinner fa-spin"></i>
                                            </h5>
                                            <small class="<?= ($status_karyawan == 'magang') ? 'text-white-50' : 'text-muted' ?>" id="compGajiMagangHarian">-/hari</small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <small class="text-muted">
                                <i class="fas fa-info-circle mr-1"></i>Karyawan ini terdaftar sebagai <strong><?= $tipe_label ?></strong>
                            </small>
                        </div>
                        
                        <!-- Detail Info -->
                        <div class="row mt-3">
                            <div class="col-12">
                                <div class="callout callout-info mb-0">
                                    <div class="row">
                                        <div class="col-md-4">
                                            <small class="text-muted d-block">Divisi</small>
                                            <strong><?= $karyawan->nama_divisi ?? '-' ?></strong>
                                        </div>
                                        <div class="col-md-4">
                                            <small class="text-muted d-block">Tipe Karyawan</small>
                                            <strong><?= $tipe_label ?></strong>
                                        </div>
                                        <div class="col-md-4">
                                            <small class="text-muted d-block">Lapak Aktif</small>
                                            <strong><?= htmlspecialchars($lapak_nama) ?></strong>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Card Statistik Kehadiran Bulan Ini -->
                <div class="card card-success">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-calendar-check mr-1"></i>
                            Statistik Kehadiran - <?= date('F Y') ?>
                        </h3>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-3 col-sm-6 col-6">
                                <div class="info-box bg-success mb-3">
                                    <span class="info-box-icon"><i class="fas fa-check-circle"></i></span>
                                    <div class="info-box-content">
                                        <span class="info-box-text">Hari Kerja</span>
                                        <span class="info-box-number"><?= isset($statistik_bulan_ini) ? ($statistik_bulan_ini->total_kerja ?? 0) : 0 ?></span>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="col-md-3 col-sm-6 col-6">
                                <div class="info-box bg-info mb-3">
                                    <span class="info-box-icon"><i class="fas fa-calendar-day"></i></span>
                                    <div class="info-box-content">
                                        <span class="info-box-text">Libur Massal</span>
                                        <span class="info-box-number"><?= isset($statistik_bulan_ini) ? ($statistik_bulan_ini->total_libur_massal ?? $statistik_bulan_ini->total_hari_libur_massal ?? 0) : 0 ?></span>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="col-md-3 col-sm-6 col-6">
                                <div class="info-box bg-warning mb-3">
                                    <span class="info-box-icon"><i class="fas fa-medkit"></i></span>
                                    <div class="info-box-content">
                                        <span class="info-box-text">Sakit/Izin</span>
                                        <span class="info-box-number">
                                            <?php 
                                            $sakit = isset($statistik_bulan_ini) ? ($statistik_bulan_ini->total_sakit ?? 0) : 0;
                                            $izin = isset($statistik_bulan_ini) ? ($statistik_bulan_ini->total_izin ?? 0) : 0;
                                            echo $sakit + $izin;
                                            ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="col-md-3 col-sm-6 col-6">
                                <div class="info-box bg-danger mb-3">
                                    <span class="info-box-icon"><i class="fas fa-times-circle"></i></span>
                                    <div class="info-box-content">
                                        <span class="info-box-text">Alpha</span>
                                        <span class="info-box-number"><?= isset($statistik_bulan_ini) ? ($statistik_bulan_ini->total_alpha ?? 0) : 0 ?></span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- SUMMARY ROW -->
                        <div class="row mt-2">
                            <div class="col-md-4">
                                <div class="card bg-light mb-0">
                                    <div class="card-body py-3">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <div>
                                                <small class="text-muted">Total Omset</small>
                                                <h4 class="mb-0 text-success">
                                                    Rp <?= number_format(isset($statistik_bulan_ini) ? ($statistik_bulan_ini->total_omset ?? 0) : 0, 0, ',', '.') ?>
                                                </h4>
                                            </div>
                                            <i class="fas fa-chart-line fa-2x text-success opacity-50"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="card bg-light mb-0">
                                    <div class="card-body py-3">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <div>
                                                <small class="text-muted">Bonus Bulanan</small>
                                                <h4 class="mb-0 text-warning">
                                                    Rp <?= number_format(isset($statistik_bulan_ini) ? ($statistik_bulan_ini->bonus_bulanan ?? 0) : 0, 0, ',', '.') ?>
                                                </h4>
                                            </div>
                                            <i class="fas fa-trophy fa-2x text-warning opacity-50"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="card bg-light mb-0">
                                    <div class="card-body py-3">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <div>
                                                <small class="text-muted">Uang Bensin</small>
                                                <h4 class="mb-0 text-info">
                                                    Rp <?= number_format($uang_bensin_display, 0, ',', '.') ?>
                                                </h4>
                                            </div>
                                            <i class="fas fa-gas-pump fa-2x text-info opacity-50"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- UANG BERSIH ALAT ROW -->
                        <?php if ($uang_bersih_alat_display > 0): ?>
                        <div class="row mt-3">
                            <div class="col-12">
                                <div class="card bg-gradient-teal mb-0">
                                    <div class="card-body py-3">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <div>
                                                <small class="text-white-50">Uang Bersih Alat Bulan Ini</small>
                                                <h4 class="mb-0 text-white">
                                                    Rp <?= number_format($uang_bersih_alat_display, 0, ',', '.') ?>
                                                </h4>
                                            </div>
                                            <i class="fas fa-hand-sparkles fa-2x text-white opacity-50"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- TABS: Riwayat Kehadiran, Gaji, Potongan, Lapak -->
                <div class="card card-primary card-outline card-outline-tabs">
                    <div class="card-header p-0 border-bottom-0">
                        <ul class="nav nav-tabs" id="custom-tabs" role="tablist">
                            <li class="nav-item">
                                <a class="nav-link active" id="kehadiran-tab" data-toggle="pill" 
                                   href="#kehadiran" role="tab">
                                    <i class="fas fa-calendar-check mr-1"></i>Riwayat Kehadiran
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" id="gaji-tab" data-toggle="pill" 
                                   href="#gaji" role="tab">
                                    <i class="fas fa-money-bill-wave mr-1"></i>Riwayat Gaji
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" id="potongan-tab" data-toggle="pill" 
                                   href="#potongan" role="tab">
                                    <i class="fas fa-cut mr-1"></i>Potongan Aktif
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" id="lapak-tab" data-toggle="pill" 
                                   href="#lapak" role="tab">
                                    <i class="fas fa-store mr-1"></i>Riwayat Penugasan
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" id="libur-tab" data-toggle="pill" 
                                   href="#libur" role="tab">
                                    <i class="fas fa-calendar-minus mr-1"></i>Rekap Libur
                                </a>
                            </li>
                        </ul>
                    </div>
                    <div class="card-body">
                        <div class="tab-content" id="custom-tabs-content">
                            
                            <!-- Tab Riwayat Kehadiran -->
                            <div class="tab-pane fade show active" id="kehadiran" role="tabpanel">
                                <div class="table-responsive">
                                    <table class="table table-bordered table-striped table-hover table-sm">
                                        <thead class="bg-primary text-white">
                                            <tr>
                                                <th>Tanggal</th>
                                                <th>Status</th>
                                                <th>Lapak</th>
                                                <th>Jam Masuk</th>
                                                <th>Jam Keluar</th>
                                                <th>Omset</th>
                                                <th>Keterangan</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if (!empty($riwayat_kehadiran) && count($riwayat_kehadiran) > 0): ?>
                                                <?php foreach ($riwayat_kehadiran as $rk): ?>
                                                    <tr>
                                                        <td>
                                                            <?= date('d/m/Y', strtotime($rk->tanggal)) ?>
                                                            <br>
                                                            <small class="text-muted">
                                                                <?php
                                                                $hari = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
                                                                echo $hari[date('w', strtotime($rk->tanggal))];
                                                                ?>
                                                            </small>
                                                        </td>
                                                        <td>
                                                            <?php
                                                            $badge_status = [
                                                                'kerja' => ['success', 'check-circle'],
                                                                'libur_massal' => ['info', 'calendar-day'],
                                                                'sakit' => ['danger', 'thermometer-half'],
                                                                'izin' => ['warning', 'hand-paper'],
                                                                'alpha' => ['dark', 'times-circle']
                                                            ];
                                                            $bs = $badge_status[$rk->status] ?? ['secondary', 'question'];
                                                            ?>
                                                            <span class="badge badge-<?= $bs[0] ?>">
                                                                <i class="fas fa-<?= $bs[1] ?> mr-1"></i>
                                                                <?= ucfirst(str_replace('_', ' ', $rk->status)) ?>
                                                            </span>
                                                        </td>
                                                        <td>
                                                            <?php if (!empty($rk->nama_lapak)): ?>
                                                                <small><?= htmlspecialchars($rk->nama_lapak) ?></small>
                                                            <?php else: ?>
                                                                <small class="text-muted">-</small>
                                                            <?php endif; ?>
                                                        </td>
                                                        <td><?= $rk->jam_masuk ?? '-' ?></td>
                                                        <td><?= $rk->jam_keluar ?? '-' ?></td>
                                                        <td class="text-right">
                                                            <?= ($rk->omset_harian ?? 0) > 0 ? 'Rp ' . number_format($rk->omset_harian, 0, ',', '.') : '-' ?>
                                                        </td>
                                                        <td><small><?= $rk->keterangan ?? '-' ?></small></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            <?php else: ?>
                                                <tr>
                                                    <td colspan="7" class="text-center py-4">
                                                        <i class="fas fa-calendar-times fa-2x text-muted mb-2"></i>
                                                        <p class="text-muted mb-0">Belum ada data kehadiran</p>
                                                    </td>
                                                </tr>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                            <!-- Tab Riwayat Gaji -->
                            <div class="tab-pane fade" id="gaji" role="tabpanel">
                                <div class="table-responsive">
                                    <table class="table table-bordered table-striped table-hover table-sm">
                                        <thead class="bg-success text-white">
                                            <tr>
                                                <th>Periode</th>
                                                <th>Kode Gaji</th>
                                                <th>Gaji Pokok</th>
                                                <th>Uang Bensin</th>
                                                <th>Bonus</th>
                                                <th>Potongan</th>
                                                <th>Gaji Bersih</th>
                                                <th>Status</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if (!empty($riwayat_gaji) && count($riwayat_gaji) > 0): ?>
                                                <?php 
                                                $bulan_nama = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 
                                                              'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 
                                                              'November', 'Desember'];
                                                foreach ($riwayat_gaji as $rg): 
                                                ?>
                                                    <tr>
                                                        <td>
                                                            <?= $bulan_nama[$rg->bulan] . ' ' . $rg->tahun ?>
                                                        </td>
                                                        <td><code><?= $rg->kode_gaji ?></code></td>
                                                        <td class="text-right">
                                                            Rp <?= number_format($rg->gaji_pokok_bersih ?? 0, 0, ',', '.') ?>
                                                        </td>
                                                        <td class="text-right text-warning">
                                                            Rp <?= number_format($rg->total_uang_bensin ?? 0, 0, ',', '.') ?>
                                                        </td>
                                                        <td class="text-right text-success">
                                                            Rp <?= number_format($rg->total_bonus_omset ?? 0, 0, ',', '.') ?>
                                                        </td>
                                                        <td class="text-right text-danger">
                                                            Rp <?= number_format($rg->total_potongan ?? 0, 0, ',', '.') ?>
                                                        </td>
                                                        <td class="text-right">
                                                            <strong>Rp <?= number_format($rg->gaji_bersih ?? 0, 0, ',', '.') ?></strong>
                                                        </td>
                                                        <td>
                                                            <?php
                                                            $badge_gaji = [
                                                                'draft' => ['secondary', 'file-alt'],
                                                                'approved' => ['warning', 'check'],
                                                                'paid' => ['success', 'money-bill-wave'],
                                                                'sent' => ['info', 'paper-plane']
                                                            ];
                                                            $bg = $badge_gaji[$rg->status] ?? ['secondary', 'question'];
                                                            ?>
                                                            <span class="badge badge-<?= $bg[0] ?>">
                                                                <i class="fas fa-<?= $bg[1] ?> mr-1"></i>
                                                                <?= ucfirst($rg->status) ?>
                                                            </span>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            <?php else: ?>
                                                <tr>
                                                    <td colspan="8" class="text-center py-4">
                                                        <i class="fas fa-money-bill-wave fa-2x text-muted mb-2"></i>
                                                        <p class="text-muted mb-0">Belum ada riwayat gaji</p>
                                                    </td>
                                                </tr>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                            <!-- Tab Potongan Aktif -->
                            <div class="tab-pane fade" id="potongan" role="tabpanel">
                                <?php if (!empty($potongan_aktif) && count($potongan_aktif) > 0): ?>
                                    <div class="table-responsive">
                                        <table class="table table-bordered table-striped table-sm">
                                            <thead class="bg-warning">
                                                <tr>
                                                    <th width="5%">No</th>
                                                    <th>Jenis Potongan</th>
                                                    <th>Jumlah</th>
                                                    <th>Cicilan</th>
                                                    <th>Keterangan</th>
                                                    <th>Tanggal</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php 
                                                $no = 1;
                                                $total_potongan = 0;
                                                foreach ($potongan_aktif as $pa): 
                                                    $total_potongan += $pa->jumlah;
                                                ?>
                                                    <tr>
                                                        <td class="text-center"><?= $no++ ?></td>
                                                        <td>
                                                            <span class="badge badge-warning">
                                                                <?= ucfirst($pa->jenis_potongan) ?>
                                                            </span>
                                                        </td>
                                                        <td class="text-right">
                                                            <strong>Rp <?= number_format($pa->jumlah, 0, ',', '.') ?></strong>
                                                        </td>
                                                        <td class="text-center">
                                                            <?php if (($pa->total_cicilan ?? 1) > 1): ?>
                                                                <span class="badge badge-info">
                                                                    <?= $pa->cicilan_ke ?? 1 ?> / <?= $pa->total_cicilan ?>
                                                                </span>
                                                            <?php else: ?>
                                                                <span class="badge badge-secondary">Lunas</span>
                                                            <?php endif; ?>
                                                        </td>
                                                        <td><small><?= $pa->keterangan ?: '-' ?></small></td>
                                                        <td><?= date('d/m/Y', strtotime($pa->created_at)) ?></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                                <tr class="bg-light font-weight-bold">
                                                    <td colspan="2" class="text-right">TOTAL:</td>
                                                    <td class="text-right text-danger">
                                                        Rp <?= number_format($total_potongan, 0, ',', '.') ?>
                                                    </td>
                                                    <td colspan="3"></td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php else: ?>
                                    <div class="alert alert-success mb-0">
                                        <i class="fas fa-check-circle mr-2"></i>
                                        Tidak ada potongan aktif bulan ini
                                    </div>
                                <?php endif; ?>
                            </div>

                            <!-- Tab Riwayat Penugasan Lapak -->
                            <div class="tab-pane fade" id="lapak" role="tabpanel">
                                <?php if (!empty($penugasan_lapak) && count($penugasan_lapak) > 0): ?>
                                    <div class="table-responsive">
                                        <table class="table table-bordered table-striped table-sm">
                                            <thead class="bg-primary text-white">
                                                <tr>
                                                    <th width="5%">No</th>
                                                    <th>Kode Lapak</th>
                                                    <th>Nama Lapak</th>
                                                    <th>Jarak</th>
                                                    <th>Uang Bensin</th>
                                                    <th>Jenis</th>
                                                    <th>Tanggal Mulai</th>
                                                    <th>Tanggal Selesai</th>
                                                    <th>Status</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php $no = 1; foreach ($penugasan_lapak as $pl): ?>
                                                    <tr class="<?= ($pl->status == 'aktif') ? 'table-success' : '' ?>">
                                                        <td class="text-center"><?= $no++ ?></td>
                                                        <td><code><?= $pl->kode_lapak ?? '-' ?></code></td>
                                                        <td>
                                                            <strong><?= htmlspecialchars($pl->nama_lapak ?? '-') ?></strong>
                                                            <?php if (!empty($pl->alamat)): ?>
                                                                <br>
                                                                <small class="text-muted"><?= htmlspecialchars($pl->alamat) ?></small>
                                                            <?php endif; ?>
                                                        </td>
                                                        <td class="text-center">
                                                            <span class="badge badge-info">
                                                                <?= number_format($pl->jarak_dari_gudang_km ?? 0, 1) ?> km
                                                            </span>
                                                        </td>
                                                        <td class="text-right">
                                                            <?php if (!empty($pl->uang_bensin_bulanan) && $pl->uang_bensin_bulanan > 0): ?>
                                                                <span class="text-success font-weight-bold">
                                                                    Rp <?= number_format($pl->uang_bensin_bulanan, 0, ',', '.') ?>
                                                                </span>
                                                            <?php else: ?>
                                                                <span class="text-muted">-</span>
                                                            <?php endif; ?>
                                                        </td>
                                                        <td>
                                                            <?php
                                                            $jenis_badge = [
                                                                'tetap' => 'success',
                                                                'rotasi' => 'info',
                                                                'backup' => 'warning'
                                                            ];
                                                            $jenis = $pl->jenis_penugasan ?? 'tetap';
                                                            ?>
                                                            <span class="badge badge-<?= $jenis_badge[$jenis] ?? 'secondary' ?>">
                                                                <?= ucfirst($jenis) ?>
                                                            </span>
                                                            <?php if (!empty($pl->is_primary) && $pl->is_primary == 1): ?>
                                                                <span class="badge badge-dark ml-1" title="Lapak Utama">
                                                                    <i class="fas fa-star"></i>
                                                                </span>
                                                            <?php endif; ?>
                                                        </td>
                                                        <td><?= !empty($pl->tanggal_mulai) ? date('d/m/Y', strtotime($pl->tanggal_mulai)) : '-' ?></td>
                                                        <td>
                                                            <?= !empty($pl->tanggal_selesai) && $pl->tanggal_selesai != '0000-00-00'
                                                                ? date('d/m/Y', strtotime($pl->tanggal_selesai)) 
                                                                : '<span class="badge badge-success">-</span>' ?>
                                                        </td>
                                                        <td>
                                                            <?php if ($pl->status == 'aktif'): ?>
                                                                <span class="badge badge-success">
                                                                    <i class="fas fa-check mr-1"></i>Aktif
                                                                </span>
                                                            <?php else: ?>
                                                                <span class="badge badge-secondary">
                                                                    <i class="fas fa-times mr-1"></i>Selesai
                                                                </span>
                                                            <?php endif; ?>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                    <div class="alert alert-info mt-3 mb-0">
                                        <i class="fas fa-info-circle mr-1"></i>
                                        <strong>Info:</strong> Uang bensin dihitung otomatis dari data KM masing-masing lapak.
                                    </div>
                                <?php else: ?>
                                    <div class="alert alert-info mb-0">
                                        <i class="fas fa-info-circle mr-2"></i>
                                        Belum ada riwayat penugasan lapak
                                        <a href="<?= base_url('penugasan_lapak/add?karyawan_id=' . $karyawan->id) ?>" class="btn btn-sm btn-primary float-right">
                                            <i class="fas fa-plus mr-1"></i>Tambah Penugasan
                                        </a>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <!-- Tab Rekap Libur -->
                            <div class="tab-pane fade" id="libur" role="tabpanel">
                                <?php if (!empty($rekap_libur)): ?>
                                    <div class="row mb-3">
                                        <div class="col-md-6">
                                            <div class="info-box bg-info mb-0">
                                                <span class="info-box-icon"><i class="fas fa-calendar-day"></i></span>
                                                <div class="info-box-content">
                                                    <span class="info-box-text">Total Libur</span>
                                                    <span class="info-box-number"><?= $rekap_libur->total_libur ?? 0 ?> hari</span>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="info-box bg-danger mb-0">
                                                <span class="info-box-icon"><i class="fas fa-money-bill"></i></span>
                                                <div class="info-box-content">
                                                    <span class="info-box-text">Potongan Libur</span>
                                                    <span class="info-box-number">Rp <?= number_format($rekap_libur->total_potongan_libur ?? 0, 0, ',', '.') ?></span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="alert alert-info">
                                        <i class="fas fa-info-circle mr-1"></i>
                                        <strong>Keterangan:</strong> Libur wajib (4x/bulan) tidak dipotong gaji. Libur tambahan akan dipotong gaji pokok harian.
                                    </div>
                                <?php else: ?>
                                    <div class="alert alert-success mb-0">
                                        <i class="fas fa-check-circle mr-2"></i>
                                        Tidak ada data libur bulan ini
                                    </div>
                                <?php endif; ?>
                            </div>

                        </div>
                    </div>
                </div>

            </div>
        </div>

        <!-- Info Timestamps -->
        <div class="row">
            <div class="col-12">
                <div class="card bg-light">
                    <div class="card-body py-2">
                        <div class="row">
                            <div class="col-md-6">
                                <small class="text-muted">
                                    <i class="fas fa-plus-circle mr-1"></i>
                                    Dibuat: <?= isset($karyawan->created_at) ? date('d M Y, H:i', strtotime($karyawan->created_at)) : '-' ?>
                                </small>
                            </div>
                            <div class="col-md-6 text-md-right">
                                <small class="text-muted">
                                    <i class="fas fa-edit mr-1"></i>
                                    Diupdate: <?= isset($karyawan->updated_at) ? date('d M Y, H:i', strtotime($karyawan->updated_at)) : '-' ?>
                                </small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </div>
</section>

<!-- External JS -->
<script src="<?= base_url('assets/js/custom/karyawan/detail.js'); ?>"></script>

<!-- Initialize Script - Config only, no $(document).ready -->
<script>
KaryawanDetail.init({
    baseUrl: '<?= base_url() ?>',
    csrfName: '<?= $this->security->get_csrf_token_name() ?>',
    csrfHash: '<?= $this->security->get_csrf_hash() ?>',
    karyawanId: <?= $karyawan->id ?>,
    divisiId: <?= $karyawan->divisi_id ?? 0 ?>,
    uangBensinDisplay: <?= $uang_bensin_display ?>,
    uangBensinSource: '<?= $uang_bensin_source ?>',
    uangBersihAlatDisplay: <?= $uang_bersih_alat_display ?>
});
console.log('Karyawan Detail config initialized');
</script>