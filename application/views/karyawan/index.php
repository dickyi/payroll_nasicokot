<!-- ============================================
     FILE: application/views/karyawan/index.php
     VERSION: 2.4 - Fixed jQuery Reference
     
     CHANGELOG v2.4:
     - FIXED: Changed $(document).ready to use jQuery explicitly
     - FIXED: Wait for jQuery before initializing
     
     CHANGELOG v2.3:
     - ADDED: Kolom Uang Bensin dari lapak.uang_bensin_bulanan
     - UPDATED: Tooltip info uang bensin dengan detail perhitungan
     - UPDATED: Footer info dengan penjelasan uang bensin
     - EXTRACTED: CSS and JS to external files
     ============================================ -->

<!-- External CSS -->
<link rel="stylesheet" href="<?= base_url('assets/css/custom/karyawan/index.css'); ?>">

<!-- Main content -->
<section class="content">
    <div class="container-fluid">
        
        <!-- ============================================
             STATISTICS CARDS - ROW 1: Status Aktif
             ============================================ -->
        <div class="row mb-3">
            <div class="col-lg-3 col-6">
                <div class="small-box bg-info">
                    <div class="inner">
                        <h3><?= $stats['total'] ?></h3>
                        <p>Total Karyawan</p>
                    </div>
                    <div class="icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <a href="<?= base_url('karyawan') ?>" class="small-box-footer">
                        Semua Karyawan <i class="fas fa-arrow-circle-right"></i>
                    </a>
                </div>
            </div>
            
            <div class="col-lg-3 col-6">
                <div class="small-box bg-success">
                    <div class="inner">
                        <h3><?= $stats['aktif'] ?></h3>
                        <p>Karyawan Aktif</p>
                    </div>
                    <div class="icon">
                        <i class="fas fa-user-check"></i>
                    </div>
                    <a href="<?= base_url('karyawan?status=aktif') ?>" class="small-box-footer">
                        Lihat Detail <i class="fas fa-arrow-circle-right"></i>
                    </a>
                </div>
            </div>
            
            <div class="col-lg-3 col-6">
                <div class="small-box bg-warning">
                    <div class="inner">
                        <h3><?= $stats['non_aktif'] ?></h3>
                        <p>Non-Aktif</p>
                    </div>
                    <div class="icon">
                        <i class="fas fa-user-times"></i>
                    </div>
                    <a href="<?= base_url('karyawan?status=non-aktif') ?>" class="small-box-footer">
                        Lihat Detail <i class="fas fa-arrow-circle-right"></i>
                    </a>
                </div>
            </div>
            
            <div class="col-lg-3 col-6">
                <div class="small-box bg-danger">
                    <div class="inner">
                        <h3><?= $stats['resign'] ?></h3>
                        <p>Resign</p>
                    </div>
                    <div class="icon">
                        <i class="fas fa-user-slash"></i>
                    </div>
                    <a href="<?= base_url('karyawan?status=resign') ?>" class="small-box-footer">
                        Lihat Detail <i class="fas fa-arrow-circle-right"></i>
                    </a>
                </div>
            </div>
        </div>

        <!-- ============================================
             STATISTICS CARDS - ROW 2: Status Karyawan (Tetap/Kontrak/Magang)
             ============================================ -->
        <div class="row mb-3">
            <div class="col-lg-4 col-md-6">
                <div class="info-box bg-gradient-primary">
                    <span class="info-box-icon"><i class="fas fa-user-tie"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">Karyawan Tetap</span>
                        <span class="info-box-number"><?= $stats['tetap'] ?? 0 ?></span>
                        <div class="progress">
                            <div class="progress-bar" style="width: <?= $stats['aktif'] > 0 ? round(($stats['tetap'] ?? 0) / $stats['aktif'] * 100) : 0 ?>%"></div>
                        </div>
                        <span class="progress-description">
                            <?= $stats['aktif'] > 0 ? round(($stats['tetap'] ?? 0) / $stats['aktif'] * 100) : 0 ?>% dari karyawan aktif
                        </span>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-4 col-md-6">
                <div class="info-box bg-gradient-warning">
                    <span class="info-box-icon"><i class="fas fa-file-signature"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">Karyawan Kontrak</span>
                        <span class="info-box-number"><?= $stats['kontrak'] ?? 0 ?></span>
                        <div class="progress">
                            <div class="progress-bar" style="width: <?= $stats['aktif'] > 0 ? round(($stats['kontrak'] ?? 0) / $stats['aktif'] * 100) : 0 ?>%"></div>
                        </div>
                        <span class="progress-description">
                            <?= $stats['aktif'] > 0 ? round(($stats['kontrak'] ?? 0) / $stats['aktif'] * 100) : 0 ?>% dari karyawan aktif
                        </span>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-4 col-md-6">
                <div class="info-box bg-gradient-secondary">
                    <span class="info-box-icon"><i class="fas fa-user-graduate"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">Karyawan Magang</span>
                        <span class="info-box-number"><?= $stats['magang'] ?? 0 ?></span>
                        <div class="progress">
                            <div class="progress-bar" style="width: <?= $stats['aktif'] > 0 ? round(($stats['magang'] ?? 0) / $stats['aktif'] * 100) : 0 ?>%"></div>
                        </div>
                        <span class="progress-description">
                            <?= $stats['aktif'] > 0 ? round(($stats['magang'] ?? 0) / $stats['aktif'] * 100) : 0 ?>% dari karyawan aktif
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <!-- ============================================
             FILTER CARD
             ============================================ -->
        <div class="row mb-3">
            <div class="col-12">
                <div class="card card-outline card-primary">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-filter mr-2"></i>Filter Data Karyawan
                        </h3>
                        <div class="card-tools">
                            <button type="button" class="btn btn-tool" data-card-widget="collapse">
                                <i class="fas fa-minus"></i>
                            </button>
                        </div>
                    </div>
                    <div class="card-body">
                        <form method="get" action="<?= base_url('karyawan') ?>" id="filterForm">
                            <div class="row">
                                <!-- Filter Divisi -->
                                <div class="col-md-2">
                                    <div class="form-group">
                                        <label><i class="fas fa-building mr-1"></i>Divisi:</label>
                                        <select name="divisi_id" class="form-control select2" style="width: 100%;">
                                            <option value="">-- Semua Divisi --</option>
                                            <?php foreach ($divisi_list as $div): ?>
                                                <option value="<?= $div->id ?>" <?= ($filter['divisi_id'] == $div->id) ? 'selected' : '' ?>>
                                                    <?= $div->nama_divisi ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                
                                <!-- Filter Status -->
                                <div class="col-md-2">
                                    <div class="form-group">
                                        <label><i class="fas fa-toggle-on mr-1"></i>Status:</label>
                                        <select name="status" class="form-control">
                                            <option value="">-- Semua Status --</option>
                                            <option value="aktif" <?= ($filter['status'] == 'aktif') ? 'selected' : '' ?>>Aktif</option>
                                            <option value="non-aktif" <?= ($filter['status'] == 'non-aktif') ? 'selected' : '' ?>>Non-Aktif</option>
                                            <option value="resign" <?= ($filter['status'] == 'resign') ? 'selected' : '' ?>>Resign</option>
                                        </select>
                                    </div>
                                </div>
                                
                                <!-- Filter Status Karyawan -->
                                <div class="col-md-2">
                                    <div class="form-group">
                                        <label><i class="fas fa-id-badge mr-1"></i>Tipe Karyawan:</label>
                                        <select name="status_karyawan" class="form-control">
                                            <option value="">-- Semua Tipe --</option>
                                            <option value="tetap" <?= (isset($filter['status_karyawan']) && $filter['status_karyawan'] == 'tetap') ? 'selected' : '' ?>>Tetap</option>
                                            <option value="kontrak" <?= (isset($filter['status_karyawan']) && $filter['status_karyawan'] == 'kontrak') ? 'selected' : '' ?>>Kontrak</option>
                                            <option value="magang" <?= (isset($filter['status_karyawan']) && $filter['status_karyawan'] == 'magang') ? 'selected' : '' ?>>Magang</option>
                                        </select>
                                    </div>
                                </div>
                                
                                <!-- Search -->
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label><i class="fas fa-search mr-1"></i>Pencarian:</label>
                                        <input type="text" name="search" class="form-control" 
                                               placeholder="Cari nama, NIK, atau no HP..." 
                                               value="<?= htmlspecialchars($filter['search'] ?? '') ?>">
                                    </div>
                                </div>
                                
                                <!-- Buttons -->
                                <div class="col-md-2">
                                    <div class="form-group">
                                        <label>&nbsp;</label>
                                        <div class="d-flex">
                                            <button type="submit" class="btn btn-primary">
                                                <i class="fas fa-search mr-1"></i>Filter
                                            </button>
                                            <a href="<?= base_url('karyawan') ?>" class="btn btn-secondary ml-2">
                                                <i class="fas fa-redo mr-1"></i>Reset
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- ============================================
             MAIN DATA TABLE
             ============================================ -->
        <div class="row">
            <div class="col-12">
                <div class="card card-outline card-primary">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-users mr-2"></i>Daftar Karyawan
                            <span class="badge badge-info ml-2"><?= count($karyawan) ?> data</span>
                        </h3>
                        <div class="card-tools">
                            <a href="<?= base_url('karyawan/add') ?>" class="btn btn-primary btn-sm">
                                <i class="fas fa-plus mr-1"></i>Tambah Karyawan
                            </a>
                            <a href="<?= base_url('karyawan/export_excel?' . http_build_query($filter)) ?>" class="btn btn-success btn-sm ml-1">
                                <i class="fas fa-file-excel mr-1"></i>Export Excel
                            </a>
                            <button type="button" class="btn btn-tool" data-card-widget="collapse">
                                <i class="fas fa-minus"></i>
                            </button>
                        </div>
                    </div>
                    
                    <div class="card-body">
                        <div class="table-responsive">
                            <table id="karyawanTable" class="table table-bordered table-striped table-hover">
                                <thead class="bg-primary text-white">
                                    <tr>
                                        <th width="3%">No</th>
                                        <th width="4%">Foto</th>
                                        <th width="7%">NIK</th>
                                        <th width="13%">Nama Lengkap</th>
                                        <th width="8%">Divisi</th>
                                        <th width="12%">Lapak Utama</th>
                                        <th width="10%">Uang Bensin</th>
                                        <th width="10%">No HP/WA</th>
                                        <th width="7%">Tipe</th>
                                        <th width="6%">Status</th>
                                        <th width="10%">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($karyawan) && count($karyawan) > 0): ?>
                                        <?php $no = 1; foreach ($karyawan as $k): ?>
                                            <tr>
                                                <!-- No -->
                                                <td class="text-center"><?= $no++ ?></td>
                                                
                                                <!-- Foto -->
                                                <td class="text-center">
                                                    <?php 
                                                    $foto_path = FCPATH . 'uploads/karyawan/' . $k->foto;
                                                    $foto_url = (file_exists($foto_path) && $k->foto != 'default.png') 
                                                        ? base_url('uploads/karyawan/' . $k->foto) 
                                                        : base_url('assets/img/default-avatar.svg');
                                                    ?>
                                                    <img src="<?= $foto_url ?>" 
                                                         alt="<?= htmlspecialchars($k->nama_lengkap) ?>" 
                                                         class="img-circle elevation-2"
                                                         style="width: 40px; height: 40px; object-fit: cover;"
                                                         onerror="this.src='<?= base_url('assets/img/default-avatar.svg') ?>'">
                                                </td>
                                                
                                                <!-- NIK -->
                                                <td>
                                                    <span class="badge badge-secondary font-weight-normal"><?= $k->nik ?></span>
                                                </td>
                                                
                                                <!-- Nama Lengkap -->
                                                <td>
                                                    <strong><?= htmlspecialchars($k->nama_lengkap) ?></strong><br>
                                                    <small class="text-muted">
                                                        <i class="fas fa-<?= ($k->jenis_kelamin == 'L') ? 'mars text-primary' : 'venus text-danger' ?> mr-1"></i>
                                                        <?= ($k->jenis_kelamin == 'L') ? 'Laki-laki' : 'Perempuan' ?>
                                                    </small>
                                                </td>
                                                
                                                <!-- Divisi -->
                                                <td>
                                                    <span class="badge badge-info">
                                                        <i class="fas fa-building mr-1"></i><?= $k->nama_divisi ?>
                                                    </span>
                                                </td>
                                                
                                                <!-- Lapak Utama -->
                                                <td>
                                                    <?php if (!empty($k->nama_lapak)): ?>
                                                        <span class="badge badge-success">
                                                            <i class="fas fa-store mr-1"></i><?= htmlspecialchars($k->nama_lapak) ?>
                                                        </span>
                                                        <?php if (!empty($k->jarak_dari_gudang_km) && $k->jarak_dari_gudang_km > 0): ?>
                                                            <br>
                                                            <small class="text-muted">
                                                                <i class="fas fa-road mr-1"></i><?= number_format($k->jarak_dari_gudang_km, 1) ?> km
                                                            </small>
                                                        <?php endif; ?>
                                                    <?php else: ?>
                                                        <span class="badge badge-light text-muted">
                                                            <i class="fas fa-minus-circle mr-1"></i>Belum Ditugaskan
                                                        </span>
                                                    <?php endif; ?>
                                                </td>
                                                
                                                <!-- Uang Bensin -->
                                                <td class="text-right">
                                                    <?php 
                                                    $uang_bensin = (float) ($k->uang_bensin_bulanan ?? 0);
                                                    if ($uang_bensin > 0): 
                                                    ?>
                                                        <span class="text-success font-weight-bold" 
                                                              data-toggle="tooltip" 
                                                              data-html="true"
                                                              title="<strong>Uang Bensin Bulanan</strong><br>Dari lapak: <?= htmlspecialchars($k->nama_lapak ?? '-') ?><br>Dihitung otomatis dari data KM lapak">
                                                            <i class="fas fa-gas-pump mr-1"></i>
                                                            Rp <?= number_format($uang_bensin, 0, ',', '.') ?>
                                                        </span>
                                                    <?php else: ?>
                                                        <span class="text-muted" data-toggle="tooltip" title="Belum ada penugasan lapak atau data KM belum diisi">
                                                            <i class="fas fa-minus"></i> -
                                                        </span>
                                                    <?php endif; ?>
                                                </td>
                                                
                                                <!-- No HP/WA -->
                                                <td>
                                                    <a href="https://wa.me/<?= preg_replace('/^0/', '62', $k->no_hp) ?>" 
                                                       target="_blank" 
                                                       class="text-success"
                                                       data-toggle="tooltip"
                                                       title="Chat WhatsApp">
                                                        <i class="fab fa-whatsapp mr-1"></i><?= $k->no_hp ?>
                                                    </a>
                                                </td>
                                                
                                                <!-- Tipe Karyawan -->
                                                <td class="text-center">
                                                    <?php 
                                                    $status_karyawan = $k->status_karyawan ?? 'tetap';
                                                    $badge_class = 'badge-primary';
                                                    $icon_class = 'fa-user-tie';
                                                    
                                                    if ($status_karyawan == 'kontrak') {
                                                        $badge_class = 'badge-warning';
                                                        $icon_class = 'fa-file-signature';
                                                    } elseif ($status_karyawan == 'magang') {
                                                        $badge_class = 'badge-secondary';
                                                        $icon_class = 'fa-user-graduate';
                                                    }
                                                    ?>
                                                    <span class="badge <?= $badge_class ?>">
                                                        <i class="fas <?= $icon_class ?> mr-1"></i><?= ucfirst($status_karyawan) ?>
                                                    </span>
                                                </td>
                                                
                                                <!-- Status -->
                                                <td class="text-center">
                                                    <?php if ($k->status == 'aktif'): ?>
                                                        <span class="badge badge-success">
                                                            <i class="fas fa-check-circle mr-1"></i>Aktif
                                                        </span>
                                                    <?php elseif ($k->status == 'non-aktif'): ?>
                                                        <span class="badge badge-warning">
                                                            <i class="fas fa-pause-circle mr-1"></i>Non-Aktif
                                                        </span>
                                                    <?php else: ?>
                                                        <span class="badge badge-danger">
                                                            <i class="fas fa-times-circle mr-1"></i>Resign
                                                        </span>
                                                    <?php endif; ?>
                                                </td>
                                                
                                                <!-- Aksi -->
                                                <td class="text-center">
                                                    <div class="btn-group" role="group">
                                                        <a href="<?= base_url('karyawan/detail/' . $k->id) ?>" 
                                                           class="btn btn-info btn-sm" 
                                                           data-toggle="tooltip"
                                                           title="Lihat Detail">
                                                            <i class="fas fa-eye"></i>
                                                        </a>
                                                        <a href="<?= base_url('karyawan/edit/' . $k->id) ?>" 
                                                           class="btn btn-warning btn-sm" 
                                                           data-toggle="tooltip"
                                                           title="Edit Data">
                                                            <i class="fas fa-edit"></i>
                                                        </a>
                                                        <button type="button" 
                                                                class="btn btn-<?= ($k->status == 'aktif') ? 'secondary' : 'success' ?> btn-sm" 
                                                                onclick="toggleStatus(<?= $k->id ?>, '<?= htmlspecialchars($k->nama_lengkap, ENT_QUOTES) ?>', '<?= $k->status ?>')"
                                                                data-toggle="tooltip"
                                                                title="<?= ($k->status == 'aktif') ? 'Nonaktifkan' : 'Aktifkan' ?>">
                                                            <i class="fas fa-<?= ($k->status == 'aktif') ? 'user-slash' : 'user-check' ?>"></i>
                                                        </button>
                                                        <button type="button" 
                                                                class="btn btn-danger btn-sm" 
                                                                onclick="hapusKaryawan(<?= $k->id ?>, '<?= htmlspecialchars($k->nama_lengkap, ENT_QUOTES) ?>')"
                                                                data-toggle="tooltip"
                                                                title="Hapus Data">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="11" class="text-center py-4">
                                                <div class="text-muted">
                                                    <i class="fas fa-inbox fa-3x mb-3"></i>
                                                    <p class="mb-0">Tidak ada data karyawan</p>
                                                    <a href="<?= base_url('karyawan/add') ?>" class="btn btn-primary btn-sm mt-2">
                                                        <i class="fas fa-plus mr-1"></i>Tambah Karyawan Baru
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    
                    <!-- Card Footer dengan Info -->
                    <div class="card-footer bg-light">
                        <div class="row">
                            <div class="col-md-8">
                                <small class="text-muted">
                                    <i class="fas fa-info-circle mr-1"></i>
                                    <i class="fab fa-whatsapp text-success"></i> Chat WhatsApp |
                                    <i class="fas fa-store text-success"></i> Lapak penugasan |
                                    <i class="fas fa-gas-pump text-success"></i> Uang bensin dihitung otomatis dari data KM lapak
                                </small>
                            </div>
                            <div class="col-md-4 text-right">
                                <small class="text-muted">
                                    Total: <strong><?= count($karyawan) ?></strong> karyawan ditampilkan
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
<script src="<?= base_url('assets/js/custom/karyawan/index.js'); ?>"></script>

<!-- Initialize Script - Using function that waits for jQuery -->
<script>
// Set config immediately (before jQuery loads)
KaryawanIndexConfig.baseUrl = '<?= base_url() ?>';
KaryawanIndexConfig.defaultAvatar = 'assets/img/default-avatar.svg';

// Initialize when jQuery is ready (handled by index.js waitForJQueryIndex)
console.log('Karyawan Index Config set:', KaryawanIndexConfig);
</script>