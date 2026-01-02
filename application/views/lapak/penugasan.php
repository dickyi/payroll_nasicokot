<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<!-- ============================================
     FILE: application/views/lapak/penugasan.php
     VERSION: 2.4 - External CSS & JS
     ============================================ -->

<!-- External CSS -->
<link rel="stylesheet" href="<?= base_url('assets/css/custom/lapak/penugasan.css') ?>">

<?php
// Initialize variables with default values
if (!isset($penugasan) || !is_array($penugasan)) $penugasan = [];
if (!isset($lapak_list) || !is_array($lapak_list)) $lapak_list = [];
if (!isset($karyawan_list) || !is_array($karyawan_list)) $karyawan_list = [];
if (!isset($filter) || !is_array($filter)) $filter = [];
$filter = array_merge(['lapak_id' => '', 'status' => '', 'jenis_penugasan' => '', 'karyawan_id' => ''], $filter);

// Jenis penugasan config
$jenis_config = [
    'tetap' => ['success', 'user-tie', 'Tetap', 'Karyawan tetap pengelola lapak'],
    'magang' => ['info', 'user-graduate', 'Magang', 'Karyawan baru sedang training']
];

// Calculate statistics
$total_penugasan = count($penugasan);
$total_aktif = 0; $total_tetap = 0; $total_magang = 0; $total_unknown = 0;
$penugasan_by_lapak = [];
$debug_jenis = [];

foreach ($penugasan as $p) {
    $p->status = $p->status ?? 'aktif';
    $raw_jenis = strtolower(trim($p->jenis_penugasan ?? ''));
    
    if (empty($raw_jenis) || !in_array($raw_jenis, ['tetap', 'magang'])) {
        $debug_jenis[] = ['id' => $p->id ?? 0, 'nama' => $p->nama_lengkap ?? '-', 'raw_value' => $p->jenis_penugasan ?? 'NULL', 'lapak' => $p->nama_lapak ?? '-'];
        $raw_jenis = (isset($p->status_karyawan) && $p->status_karyawan == 'magang') ? 'magang' : 'unknown';
        $total_unknown++;
    }
    $p->jenis_penugasan = $raw_jenis;
    
    if ($p->status == 'aktif') {
        $total_aktif++;
        if ($raw_jenis == 'tetap') $total_tetap++;
        if ($raw_jenis == 'magang') $total_magang++;
        
        $lid = $p->lapak_id ?? 0;
        if (!isset($penugasan_by_lapak[$lid])) {
            $penugasan_by_lapak[$lid] = ['nama_lapak' => $p->nama_lapak ?? '-', 'kode_lapak' => $p->kode_lapak ?? '-', 'tetap' => null, 'magang' => null, 'unknown' => []];
        }
        
        if ($raw_jenis == 'tetap') $penugasan_by_lapak[$lid]['tetap'] = $p;
        elseif ($raw_jenis == 'magang') $penugasan_by_lapak[$lid]['magang'] = $p;
        else $penugasan_by_lapak[$lid]['unknown'][] = $p;
    }
}

// Calculate lapak stats
$lapak_ada_tetap = 0; $lapak_kosong = 0; $lapak_ada_magang = 0;
foreach ($lapak_list as $l) {
    $lid = $l->id;
    $has_tetap = isset($penugasan_by_lapak[$lid]['tetap']) && $penugasan_by_lapak[$lid]['tetap'] !== null;
    $has_magang = isset($penugasan_by_lapak[$lid]['magang']) && $penugasan_by_lapak[$lid]['magang'] !== null;
    if ($has_tetap) $lapak_ada_tetap++; else $lapak_kosong++;
    if ($has_magang) $lapak_ada_magang++;
}
$total_lapak = count($lapak_list);
?>

<!-- Main content -->
<section class="content">
    <div class="container-fluid">

        <!-- Alert Messages -->
        <?php if ($this->session->flashdata('success')): ?>
        <div class="alert alert-success alert-dismissible fade show"><button type="button" class="close" data-dismiss="alert">&times;</button><i class="fas fa-check-circle mr-2"></i><?= $this->session->flashdata('success') ?></div>
        <?php endif; ?>
        <?php if ($this->session->flashdata('error')): ?>
        <div class="alert alert-danger alert-dismissible fade show"><button type="button" class="close" data-dismiss="alert">&times;</button><i class="fas fa-exclamation-circle mr-2"></i><?= $this->session->flashdata('error') ?></div>
        <?php endif; ?>
        <?php if ($this->session->flashdata('warning')): ?>
        <div class="alert alert-warning alert-dismissible fade show"><button type="button" class="close" data-dismiss="alert">&times;</button><i class="fas fa-exclamation-triangle mr-2"></i><?= $this->session->flashdata('warning') ?></div>
        <?php endif; ?>

        <!-- Debug: Data tidak valid -->
        <?php if (!empty($debug_jenis)): ?>
        <div class="alert alert-warning alert-dismissible fade show">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            <h5><i class="fas fa-bug mr-2"></i>Perhatian: Data Tidak Valid!</h5>
            <p class="mb-2">Ada <strong><?= count($debug_jenis) ?></strong> penugasan dengan <code>jenis_penugasan</code> kosong atau tidak valid:</p>
            <table class="table table-sm table-bordered bg-white mb-2">
                <thead><tr><th>ID</th><th>Karyawan</th><th>Lapak</th><th>Nilai jenis_penugasan</th></tr></thead>
                <tbody><?php foreach ($debug_jenis as $dj): ?><tr><td><?= $dj['id'] ?></td><td><?= htmlspecialchars($dj['nama']) ?></td><td><?= htmlspecialchars($dj['lapak']) ?></td><td><code><?= htmlspecialchars(var_export($dj['raw_value'], true)) ?></code></td></tr><?php endforeach; ?></tbody>
            </table>
            <p class="mb-0"><strong>Solusi:</strong> Perbaiki data di database, pastikan kolom <code>jenis_penugasan</code> berisi nilai <code>'tetap'</code> atau <code>'magang'</code>.</p>
        </div>
        <?php endif; ?>

        <!-- Warning lapak kosong -->
        <?php if ($lapak_kosong > 0): ?>
        <div class="alert alert-danger alert-dismissible fade show"><button type="button" class="close" data-dismiss="alert">&times;</button><h5><i class="fas fa-exclamation-triangle mr-2"></i>Perhatian!</h5><p class="mb-0">Ada <strong><?= $lapak_kosong ?></strong> lapak yang belum memiliki karyawan tetap. Segera tugaskan karyawan tetap untuk lapak tersebut.</p></div>
        <?php endif; ?>

        <!-- Info Banner -->
        <div class="callout callout-info mb-4">
            <div class="d-flex justify-content-between align-items-center flex-wrap">
                <div>
                    <h5 class="mb-1"><i class="fas fa-info-circle mr-2"></i>Ketentuan Penugasan Lapak</h5>
                    <p class="mb-0">
                        <span class="badge badge-success"><i class="fas fa-user-tie mr-1"></i>Karyawan Tetap</span> <strong class="text-danger ml-1">WAJIB</strong> ada di setiap lapak (1 orang)
                        <br class="d-md-none">
                        <span class="badge badge-info ml-md-3 mt-1 mt-md-0"><i class="fas fa-user-graduate mr-1"></i>Karyawan Magang</span> <span class="ml-1">Opsional, jika ada karyawan baru yang sedang training</span>
                    </p>
                </div>
                <div class="mt-2 mt-md-0">
                    <?php if ($this->session->userdata('role') == 'super_admin' || $this->session->userdata('role') == 'admin'): ?>
                    <a href="<?= base_url('lapak/penugasan_add') ?>" class="btn btn-primary"><i class="fas fa-plus mr-1"></i>Tambah Penugasan</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Statistics Cards -->
        <div class="row">
            <div class="col-lg-3 col-6">
                <div class="small-box bg-<?= $lapak_ada_tetap == $total_lapak ? 'success' : 'danger' ?>">
                    <div class="inner"><h3><?= $lapak_ada_tetap ?>/<?= $total_lapak ?></h3><p>Lapak Terisi</p></div>
                    <div class="icon"><i class="fas fa-store"></i></div>
                    <span class="small-box-footer"><?php if ($lapak_kosong > 0): ?><i class="fas fa-exclamation-triangle mr-1"></i><?= $lapak_kosong ?> lapak kosong!<?php else: ?><i class="fas fa-check-circle mr-1"></i>Semua lapak terisi<?php endif; ?></span>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="small-box bg-success">
                    <div class="inner"><h3><?= $total_tetap ?></h3><p>Karyawan Tetap</p></div>
                    <div class="icon"><i class="fas fa-user-tie"></i></div>
                    <a href="<?= base_url('lapak/penugasan?jenis_penugasan=tetap') ?>" class="small-box-footer">Lihat Detail <i class="fas fa-arrow-circle-right"></i></a>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="small-box bg-info">
                    <div class="inner"><h3><?= $total_magang ?></h3><p>Karyawan Magang</p></div>
                    <div class="icon"><i class="fas fa-user-graduate"></i></div>
                    <a href="<?= base_url('lapak/penugasan?jenis_penugasan=magang') ?>" class="small-box-footer"><?= $total_magang > 0 ? 'Sedang Training' : 'Tidak ada magang' ?> <i class="fas fa-arrow-circle-right"></i></a>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="small-box bg-<?= $total_unknown > 0 ? 'warning' : 'primary' ?>">
                    <div class="inner"><h3><?= $total_aktif ?></h3><p>Total Penugasan</p></div>
                    <div class="icon"><i class="fas fa-user-tag"></i></div>
                    <span class="small-box-footer"><?php if ($total_unknown > 0): ?><i class="fas fa-exclamation-triangle mr-1"></i><?= $total_unknown ?> data tidak valid!<?php else: ?>Lihat Semua <i class="fas fa-arrow-circle-right"></i><?php endif; ?></span>
                </div>
            </div>
        </div>

        <!-- Status Karyawan per Lapak (Visual Grid) -->
        <div class="row">
            <div class="col-12">
                <div class="card card-outline card-success">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-th-large mr-2"></i>Status Karyawan per Lapak</h3>
                        <div class="card-tools">
                            <span class="badge badge-success mr-2"><?= $lapak_ada_tetap ?> terisi</span>
                            <?php if ($lapak_kosong > 0): ?><span class="badge badge-danger mr-2"><?= $lapak_kosong ?> kosong</span><?php endif; ?>
                            <?php if ($total_magang > 0): ?><span class="badge badge-info mr-2"><?= $total_magang ?> magang</span><?php endif; ?>
                            <button type="button" class="btn btn-tool" data-card-widget="collapse"><i class="fas fa-minus"></i></button>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <?php foreach ($lapak_list as $l): ?>
                            <?php
                            $lid = $l->id;
                            $slot_tetap = isset($penugasan_by_lapak[$lid]['tetap']) ? $penugasan_by_lapak[$lid]['tetap'] : null;
                            $slot_magang = isset($penugasan_by_lapak[$lid]['magang']) ? $penugasan_by_lapak[$lid]['magang'] : null;
                            $slot_unknown = isset($penugasan_by_lapak[$lid]['unknown']) ? $penugasan_by_lapak[$lid]['unknown'] : [];
                            $has_tetap = ($slot_tetap !== null); $has_magang = ($slot_magang !== null); $has_unknown = !empty($slot_unknown);
                            $card_status = $has_tetap ? 'success' : 'danger'; if ($has_unknown) $card_status = 'warning';
                            $total_karyawan_lapak = ($has_tetap ? 1 : 0) + ($has_magang ? 1 : 0) + count($slot_unknown);
                            ?>
                            <div class="col-xl-3 col-lg-4 col-md-6 mb-3">
                                <div class="card card-outline card-<?= $card_status ?> h-100 mb-0">
                                    <div class="card-header py-2">
                                        <h3 class="card-title"><i class="fas fa-store mr-1"></i><strong><?= htmlspecialchars($l->kode_lapak ?? '') ?></strong></h3>
                                        <div class="card-tools">
                                            <?php if ($has_tetap): ?><span class="badge badge-success" data-toggle="tooltip" title="<?= $total_karyawan_lapak ?> Karyawan"><i class="fas fa-check"></i></span>
                                            <?php elseif ($has_unknown): ?><span class="badge badge-warning" data-toggle="tooltip" title="Data perlu diperbaiki"><i class="fas fa-question"></i></span>
                                            <?php else: ?><span class="badge badge-danger"><i class="fas fa-exclamation"></i> Kosong</span><?php endif; ?>
                                        </div>
                                    </div>
                                    <div class="card-body py-2">
                                        <small class="text-muted d-block mb-2"><?= htmlspecialchars($l->nama_lapak ?? '') ?></small>
                                        
                                        <?php if ($has_tetap): ?>
                                        <div class="employee-slot mb-2">
                                            <div class="d-flex align-items-center p-2 rounded bg-light-success">
                                                <span class="badge badge-success mr-2" data-toggle="tooltip" title="Karyawan Tetap"><i class="fas fa-user-tie"></i></span>
                                                <div class="flex-grow-1">
                                                    <strong class="d-block small"><?= htmlspecialchars($slot_tetap->nama_lengkap ?? '-') ?></strong>
                                                    <small class="text-success"><i class="fas fa-id-badge mr-1"></i><?= htmlspecialchars($slot_tetap->nik ?? '') ?> <span class="badge badge-success badge-sm ml-1">Tetap</span></small>
                                                </div>
                                                <?php if (!empty($slot_tetap->no_hp)): ?><a href="https://wa.me/<?= preg_replace('/^0/', '62', $slot_tetap->no_hp) ?>" class="btn btn-success btn-xs" target="_blank" data-toggle="tooltip" title="WhatsApp"><i class="fab fa-whatsapp"></i></a><?php endif; ?>
                                            </div>
                                        </div>
                                        <?php endif; ?>
                                        
                                        <?php if ($has_magang): ?>
                                        <div class="employee-slot mb-2">
                                            <div class="d-flex align-items-center p-2 rounded bg-light-info">
                                                <span class="badge badge-info mr-2" data-toggle="tooltip" title="Karyawan Magang"><i class="fas fa-user-graduate"></i></span>
                                                <div class="flex-grow-1">
                                                    <strong class="d-block small"><?= htmlspecialchars($slot_magang->nama_lengkap ?? '-') ?></strong>
                                                    <small class="text-info"><i class="fas fa-id-badge mr-1"></i><?= htmlspecialchars($slot_magang->nik ?? '') ?> <span class="badge badge-info badge-sm ml-1">Magang</span></small>
                                                </div>
                                                <?php if (!empty($slot_magang->no_hp)): ?><a href="https://wa.me/<?= preg_replace('/^0/', '62', $slot_magang->no_hp) ?>" class="btn btn-info btn-xs" target="_blank" data-toggle="tooltip" title="WhatsApp"><i class="fab fa-whatsapp"></i></a><?php endif; ?>
                                            </div>
                                        </div>
                                        <?php endif; ?>
                                        
                                        <?php if ($has_unknown): foreach ($slot_unknown as $su): ?>
                                        <div class="employee-slot mb-2">
                                            <div class="d-flex align-items-center p-2 rounded bg-light-warning">
                                                <span class="badge badge-warning mr-2" data-toggle="tooltip" title="Jenis tidak valid"><i class="fas fa-question"></i></span>
                                                <div class="flex-grow-1">
                                                    <strong class="d-block small"><?= htmlspecialchars($su->nama_lengkap ?? '-') ?></strong>
                                                    <small class="text-warning"><i class="fas fa-id-badge mr-1"></i><?= htmlspecialchars($su->nik ?? '') ?> <span class="badge badge-warning badge-sm ml-1"><i class="fas fa-exclamation-triangle mr-1"></i>Perlu Diperbaiki</span></small>
                                                </div>
                                                <?php if ($this->session->userdata('role') == 'super_admin' || $this->session->userdata('role') == 'admin'): ?><a href="<?= base_url('lapak/penugasan_edit/' . $su->id) ?>" class="btn btn-warning btn-xs" data-toggle="tooltip" title="Edit"><i class="fas fa-edit"></i></a><?php endif; ?>
                                            </div>
                                        </div>
                                        <?php endforeach; endif; ?>
                                        
                                        <?php if (!$has_tetap && !$has_unknown): ?>
                                        <div class="d-flex align-items-center p-2 rounded bg-light-danger">
                                            <span class="badge badge-danger mr-2"><i class="fas fa-user-tie"></i></span>
                                            <div class="flex-grow-1"><span class="text-danger small"><i class="fas fa-exclamation-circle mr-1"></i>Belum Ada Karyawan Tetap!</span></div>
                                            <?php if ($this->session->userdata('role') == 'super_admin' || $this->session->userdata('role') == 'admin'): ?><a href="<?= base_url('lapak/penugasan_add?lapak_id=' . $lid . '&jenis=tetap') ?>" class="btn btn-danger btn-xs" data-toggle="tooltip" title="Tambah Karyawan Tetap"><i class="fas fa-plus"></i></a><?php endif; ?>
                                        </div>
                                        <?php endif; ?>
                                        
                                        <?php if ($has_tetap && !$has_magang && !$has_unknown && ($this->session->userdata('role') == 'super_admin' || $this->session->userdata('role') == 'admin')): ?>
                                        <div class="text-center mt-2"><a href="<?= base_url('lapak/penugasan_add?lapak_id=' . $lid . '&jenis=magang') ?>" class="btn btn-outline-info btn-xs" data-toggle="tooltip" title="Tambah Karyawan Magang"><i class="fas fa-user-graduate mr-1"></i>+ Magang</a></div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="card-footer py-1">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <small class="text-muted"><i class="fas fa-users mr-1"></i><?= $total_karyawan_lapak ?> Karyawan</small>
                                            <a href="<?= base_url('lapak/detail/' . $lid) ?>" class="small"><i class="fas fa-eye mr-1"></i>Detail</a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                            
                            <?php if (empty($lapak_list)): ?>
                            <div class="col-12"><div class="alert alert-info mb-0"><i class="fas fa-info-circle mr-2"></i>Belum ada data lapak. <a href="<?= base_url('lapak/add') ?>" class="alert-link ml-2">Tambah Lapak</a></div></div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filter Card -->
        <div class="row">
            <div class="col-12">
                <div class="card card-outline card-primary collapsed-card">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-filter mr-2"></i>Filter Penugasan</h3>
                        <div class="card-tools"><button type="button" class="btn btn-tool" data-card-widget="collapse"><i class="fas fa-plus"></i></button></div>
                    </div>
                    <div class="card-body">
                        <form method="get" action="<?= base_url('lapak/penugasan') ?>" id="filterForm">
                            <div class="row">
                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label><i class="fas fa-store mr-1"></i>Lapak:</label>
                                        <select name="lapak_id" class="form-control select2" style="width: 100%;">
                                            <option value="">-- Semua Lapak --</option>
                                            <?php foreach ($lapak_list as $l): ?><option value="<?= $l->id ?>" <?= ($filter['lapak_id'] == $l->id) ? 'selected' : '' ?>><?= htmlspecialchars($l->kode_lapak ?? '') ?> - <?= htmlspecialchars($l->nama_lapak ?? '') ?></option><?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label><i class="fas fa-toggle-on mr-1"></i>Status:</label>
                                        <select name="status" class="form-control">
                                            <option value="">-- Semua Status --</option>
                                            <option value="aktif" <?= ($filter['status'] == 'aktif') ? 'selected' : '' ?>>Aktif</option>
                                            <option value="selesai" <?= ($filter['status'] == 'selesai') ? 'selected' : '' ?>>Selesai</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label><i class="fas fa-tags mr-1"></i>Jenis:</label>
                                        <select name="jenis_penugasan" class="form-control">
                                            <option value="">-- Semua Jenis --</option>
                                            <option value="tetap" <?= ($filter['jenis_penugasan'] == 'tetap') ? 'selected' : '' ?>>Tetap</option>
                                            <option value="magang" <?= ($filter['jenis_penugasan'] == 'magang') ? 'selected' : '' ?>>Magang</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group"><label>&nbsp;</label><div class="d-flex"><button type="submit" class="btn btn-primary flex-fill"><i class="fas fa-search mr-1"></i>Filter</button><a href="<?= base_url('lapak/penugasan') ?>" class="btn btn-secondary ml-2" data-toggle="tooltip" title="Reset"><i class="fas fa-redo"></i></a></div></div>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main Data Table -->
        <div class="row">
            <div class="col-12">
                <div class="card card-outline card-primary">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-user-tag mr-2"></i>Daftar Penugasan Karyawan
                            <span class="badge badge-info ml-2"><?= count($penugasan) ?> data</span>
                            <?php if ($total_unknown > 0): ?><span class="badge badge-warning ml-1"><?= $total_unknown ?> perlu diperbaiki</span><?php endif; ?>
                        </h3>
                        <div class="card-tools">
                            <?php if ($this->session->userdata('role') == 'super_admin' || $this->session->userdata('role') == 'admin'): ?><a href="<?= base_url('lapak/penugasan_add') ?>" class="btn btn-primary btn-sm"><i class="fas fa-plus mr-1"></i>Tambah</a><?php endif; ?>
                            <a href="<?= base_url('lapak') ?>" class="btn btn-info btn-sm ml-1"><i class="fas fa-store mr-1"></i>Data Lapak</a>
                            <button type="button" class="btn btn-tool" data-card-widget="collapse"><i class="fas fa-minus"></i></button>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table id="penugasanTable" class="table table-bordered table-striped table-hover">
                                <thead class="bg-primary text-white">
                                    <tr><th width="5%">No</th><th width="22%">Karyawan</th><th width="18%">Lapak</th><th width="10%">Jenis</th><th width="12%">Tgl Mulai</th><th width="12%">Tgl Selesai</th><th width="8%">Status</th><th width="13%">Aksi</th></tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($penugasan) && count($penugasan) > 0): ?>
                                    <?php $no = 1; foreach ($penugasan as $p): ?>
                                    <?php
                                    $p->nama_lengkap = $p->nama_lengkap ?? '-'; $p->nik = $p->nik ?? ''; $p->foto = $p->foto ?? ''; $p->no_hp = $p->no_hp ?? '';
                                    $p->nama_lapak = $p->nama_lapak ?? '-'; $p->kode_lapak = $p->kode_lapak ?? ''; $p->status = $p->status ?? 'aktif';
                                    $p->tanggal_mulai = $p->tanggal_mulai ?? null; $p->tanggal_selesai = $p->tanggal_selesai ?? null;
                                    $jenis = $p->jenis_penugasan ?? 'unknown';
                                    $jenis_cfg = isset($jenis_config[$jenis]) ? $jenis_config[$jenis] : ['warning', 'question', 'Tidak Valid', 'Jenis penugasan tidak valid'];
                                    $foto_path = FCPATH . 'uploads/karyawan/' . $p->foto;
                                    $foto_url = (!empty($p->foto) && file_exists($foto_path)) ? base_url('uploads/karyawan/' . $p->foto) : base_url('assets/img/default-avatar.svg');
                                    ?>
                                    <tr class="<?= !isset($jenis_config[$jenis]) ? 'table-warning' : '' ?>">
                                        <td class="text-center"><?= $no++ ?></td>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <img src="<?= $foto_url ?>" alt="<?= htmlspecialchars($p->nama_lengkap) ?>" class="img-circle mr-2" style="width: 40px; height: 40px; object-fit: cover;" onerror="this.src='<?= base_url('assets/img/default-avatar.png') ?>'">
                                                <div><strong><?= htmlspecialchars($p->nama_lengkap) ?></strong><?php if (!empty($p->nik)): ?><br><small class="badge badge-secondary"><?= htmlspecialchars($p->nik) ?></small><?php endif; ?></div>
                                            </div>
                                        </td>
                                        <td><strong><?= htmlspecialchars($p->nama_lapak) ?></strong><?php if (!empty($p->kode_lapak)): ?><br><small class="badge badge-light"><?= htmlspecialchars($p->kode_lapak) ?></small><?php endif; ?></td>
                                        <td class="text-center">
                                            <span class="badge badge-<?= $jenis_cfg[0] ?>" data-toggle="tooltip" title="<?= $jenis_cfg[3] ?>"><i class="fas fa-<?= $jenis_cfg[1] ?> mr-1"></i><?= $jenis_cfg[2] ?></span>
                                            <?php if ($jenis == 'magang'): ?><br><small class="text-info"><i class="fas fa-chalkboard-teacher"></i> Training</small>
                                            <?php elseif (!isset($jenis_config[$jenis])): ?><br><small class="text-warning"><i class="fas fa-exclamation-triangle"></i> Perbaiki!</small><?php endif; ?>
                                        </td>
                                        <td><?php if ($p->tanggal_mulai): ?><i class="fas fa-calendar-check text-success mr-1"></i><?= date('d/m/Y', strtotime($p->tanggal_mulai)) ?><?php else: ?><span class="text-muted">-</span><?php endif; ?></td>
                                        <td><?php if (!empty($p->tanggal_selesai)): ?><i class="fas fa-calendar-times text-danger mr-1"></i><?= date('d/m/Y', strtotime($p->tanggal_selesai)) ?><?php else: ?><span class="badge badge-success"><i class="fas fa-infinity mr-1"></i>Berlangsung</span><?php endif; ?></td>
                                        <td class="text-center"><?php if ($p->status == 'aktif'): ?><span class="badge badge-success"><i class="fas fa-check-circle mr-1"></i>Aktif</span><?php else: ?><span class="badge badge-secondary"><i class="fas fa-times-circle mr-1"></i>Selesai</span><?php endif; ?></td>
                                        <td class="text-center">
                                            <div class="btn-group" role="group">
                                                <?php if (!empty($p->no_hp)): ?><a href="https://wa.me/<?= preg_replace('/^0/', '62', $p->no_hp) ?>" class="btn btn-success btn-sm" target="_blank" data-toggle="tooltip" title="WA"><i class="fab fa-whatsapp"></i></a><?php endif; ?>
                                                <?php if ($this->session->userdata('role') == 'super_admin' || $this->session->userdata('role') == 'admin'): ?>
                                                <a href="<?= base_url('lapak/penugasan_edit/' . $p->id) ?>" class="btn btn-warning btn-sm" data-toggle="tooltip" title="Edit"><i class="fas fa-edit"></i></a>
                                                <?php if ($p->status == 'aktif'): ?><button type="button" class="btn btn-info btn-sm" onclick="akhiriPenugasan(<?= $p->id ?>, '<?= htmlspecialchars($p->nama_lengkap, ENT_QUOTES) ?>', '<?= htmlspecialchars($p->nama_lapak, ENT_QUOTES) ?>', '<?= $jenis ?>')" data-toggle="tooltip" title="Akhiri"><i class="fas fa-stop-circle"></i></button><?php endif; ?>
                                                <?php if ($this->session->userdata('role') == 'super_admin'): ?><button type="button" class="btn btn-danger btn-sm" onclick="hapusPenugasan(<?= $p->id ?>, '<?= htmlspecialchars($p->nama_lengkap, ENT_QUOTES) ?>', '<?= $jenis ?>')" data-toggle="tooltip" title="Hapus"><i class="fas fa-trash"></i></button><?php endif; ?>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                    <?php else: ?>
                                    <tr><td colspan="8" class="text-center py-4"><div class="text-muted"><i class="fas fa-user-slash fa-3x mb-3"></i><p class="mb-0">Tidak ada data penugasan</p><?php if ($this->session->userdata('role') == 'super_admin' || $this->session->userdata('role') == 'admin'): ?><a href="<?= base_url('lapak/penugasan_add') ?>" class="btn btn-primary btn-sm mt-2"><i class="fas fa-plus mr-1"></i>Tambah Penugasan Baru</a><?php endif; ?></div></td></tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="card-footer bg-light">
                        <div class="row align-items-center">
                            <div class="col-md-8">
                                <small class="text-muted">
                                    <i class="fas fa-info-circle mr-1"></i>
                                    <span class="badge badge-success"><i class="fas fa-user-tie mr-1"></i>Tetap</span> = Karyawan tetap pengelola lapak (WAJIB)
                                    <span class="badge badge-info ml-2"><i class="fas fa-user-graduate mr-1"></i>Magang</span> = Karyawan baru ikut training (Opsional)
                                    <?php if ($total_unknown > 0): ?><span class="badge badge-warning ml-2"><i class="fas fa-question mr-1"></i>?</span> = Data tidak valid<?php endif; ?>
                                </small>
                            </div>
                            <div class="col-md-4 text-right"><small class="text-muted">Total: <strong><?= count($penugasan) ?></strong> penugasan</small></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </div>
</section>

<!-- External JavaScript -->
<script src="<?= base_url('assets/js/custom/lapak/penugasan.js') ?>"></script>

<!-- Configuration Script -->
<script>
if (typeof setPenugasanConfig === 'function') {
    setPenugasanConfig({
        baseUrl: <?= json_encode(base_url()) ?>,
        csrfName: <?= json_encode($this->security->get_csrf_token_name()) ?>,
        csrfHash: <?= json_encode($this->security->get_csrf_hash()) ?>,
        totalUnknown: <?= json_encode($total_unknown) ?>
    });
}
</script>