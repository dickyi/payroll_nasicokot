<!-- ============================================
     FILE: application/views/divisi/detail.php
     VERSION: 2.4 - External CSS & JS
     ============================================ -->

<!-- External CSS -->
<link rel="stylesheet" href="<?= base_url('assets/css/custom/divisi/detail.css') ?>">

<!-- Main content -->
<section class="content">
    <div class="container-fluid">
        
        <!-- Tombol Aksi -->
        <div class="row mb-3">
            <div class="col-12">
                <a href="<?= site_url('divisi') ?>" class="btn btn-default"><i class="fas fa-arrow-left mr-1"></i>Kembali</a>
                <a href="<?= site_url('divisi/edit/'.$divisi->id) ?>" class="btn btn-warning"><i class="fas fa-edit mr-1"></i>Edit Divisi</a>
                <a href="<?= site_url('divisi/toggle_status/'.$divisi->id) ?>" class="btn btn-<?= $divisi->is_active == 1 ? 'secondary' : 'success' ?>">
                    <i class="fas fa-<?= $divisi->is_active == 1 ? 'ban' : 'check' ?> mr-1"></i><?= $divisi->is_active == 1 ? 'Non-Aktifkan' : 'Aktifkan' ?>
                </a>
                <?php if ($statistik['total_karyawan'] == 0): ?>
                <a href="<?= site_url('divisi/delete/'.$divisi->id) ?>" class="btn btn-danger"><i class="fas fa-trash mr-1"></i>Hapus Divisi</a>
                <?php endif; ?>
            </div>
        </div>

        <div class="row">
            <!-- KOLOM KIRI -->
            <div class="col-md-4">
                
                <!-- Card Info Dasar -->
                <div class="card card-primary card-outline">
                    <div class="card-body box-profile">
                        <div class="text-center">
                            <div class="profile-user-img img-fluid img-circle" style="width: 120px; height: 120px; margin: 0 auto; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); display: flex; align-items: center; justify-content: center; border-radius: 50%;">
                                <h1 class="text-white mb-0"><i class="fas fa-building"></i></h1>
                            </div>
                        </div>
                        <h3 class="profile-username text-center mt-3"><?= htmlspecialchars($divisi->nama_divisi) ?></h3>
                        <p class="text-muted text-center"><span class="badge badge-lg badge-secondary"><?= htmlspecialchars($divisi->kode_divisi) ?></span></p>
                        <ul class="list-group list-group-unbordered mb-3">
                            <li class="list-group-item">
                                <b><i class="fas fa-toggle-on mr-2"></i>Status</b> 
                                <span class="float-right">
                                    <?php if ($divisi->is_active == 1): ?>
                                        <span class="badge badge-success"><i class="fas fa-check-circle"></i> Aktif</span>
                                    <?php else: ?>
                                        <span class="badge badge-warning"><i class="fas fa-ban"></i> Non-Aktif</span>
                                    <?php endif; ?>
                                </span>
                            </li>
                            <li class="list-group-item">
                                <b><i class="fas fa-users mr-2"></i>Total Karyawan</b> 
                                <span class="float-right"><span class="badge badge-primary badge-lg"><?= $statistik['total_karyawan'] ?> orang</span></span>
                            </li>
                            <li class="list-group-item">
                                <b><i class="fas fa-clock mr-2"></i>Dibuat</b>
                                <span class="float-right"><small class="text-muted"><?= date('d/m/Y H:i', strtotime($divisi->created_at)) ?></small></span>
                            </li>
                            <?php if (isset($divisi->updated_at) && $divisi->updated_at): ?>
                            <li class="list-group-item">
                                <b><i class="fas fa-edit mr-2"></i>Terakhir Update</b>
                                <span class="float-right"><small class="text-muted"><?= date('d/m/Y H:i', strtotime($divisi->updated_at)) ?></small></span>
                            </li>
                            <?php endif; ?>
                        </ul>
                    </div>
                </div>

                <!-- Card Gaji Base -->
                <div class="card card-success card-outline">
                    <div class="card-header"><h3 class="card-title"><i class="fas fa-money-bill-wave mr-1"></i>Gaji Pokok Base</h3></div>
                    <div class="card-body">
                        <div class="text-center mb-3">
                            <small class="text-muted d-block">Gaji Pokok Bulanan (Base)</small>
                            <h3 class="text-success mb-0">Rp <?= number_format($divisi->gaji_pokok_bulanan, 0, ',', '.') ?></h3>
                        </div>
                        <hr>
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <div><i class="fas fa-calendar-day text-info mr-1"></i><strong>Gaji Harian</strong> <span class="badge badge-info ml-1"><i class="fas fa-database"></i> GENERATED</span></div>
                            <div><span class="text-muted">Rp <?= number_format($divisi->gaji_pokok_harian, 0, ',', '.') ?></span></div>
                        </div>
                        <small class="text-muted d-block mb-3"><i class="fas fa-info-circle mr-1"></i>Dihitung otomatis: Bulanan ÷ 30 hari</small>
                        <hr>
                        <div class="d-flex justify-content-between align-items-center">
                            <div><i class="fas fa-gas-pump text-warning mr-1"></i><strong>Tarif Bensin/KM</strong></div>
                            <div>
                                <?php if ($divisi->uang_bensin_per_km > 0): ?>
                                    <span class="badge badge-warning">Rp <?= number_format($divisi->uang_bensin_per_km, 0, ',', '.') ?>/km</span>
                                <?php else: ?>
                                    <span class="badge badge-secondary">Tidak Ada</span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <small class="text-muted d-block mt-1"><i class="fas fa-info-circle mr-1"></i>Tarif × jarak lapak = uang bensin/bulan</small>
                    </div>
                </div>

                <!-- Card Gaji Per Status -->
                <div class="card card-warning card-outline">
                    <div class="card-header"><h3 class="card-title"><i class="fas fa-users-cog mr-1"></i>Gaji Per Status Karyawan</h3></div>
                    <div class="card-body p-0">
                        <table class="table table-sm mb-0">
                            <tbody>
                                <!-- Tetap -->
                                <tr class="bg-light">
                                    <td colspan="2" class="font-weight-bold">
                                        <i class="fas fa-user-tie text-success mr-2"></i>Karyawan Tetap
                                        <?php if ($gaji_per_status['tetap']['is_custom']): ?><span class="badge badge-warning badge-sm"><i class="fas fa-edit"></i> Custom</span><?php endif; ?>
                                    </td>
                                </tr>
                                <tr><td width="50%"><small class="text-muted">Gaji/Bulan</small></td><td class="text-right"><strong class="text-success">Rp <?= number_format($gaji_per_status['tetap']['gaji_pokok_bulanan'], 0, ',', '.') ?></strong></td></tr>
                                <tr><td><small class="text-muted">Gaji/Hari</small></td><td class="text-right"><span class="text-muted">Rp <?= number_format($gaji_per_status['tetap']['gaji_pokok_harian'], 0, ',', '.') ?></span></td></tr>
                                <!-- Kontrak -->
                                <tr class="bg-light">
                                    <td colspan="2" class="font-weight-bold">
                                        <i class="fas fa-user-clock text-warning mr-2"></i>Karyawan Kontrak
                                        <?php if ($gaji_per_status['kontrak']['is_custom']): ?><span class="badge badge-warning badge-sm"><i class="fas fa-edit"></i> Custom</span><?php endif; ?>
                                    </td>
                                </tr>
                                <tr><td><small class="text-muted">Gaji/Bulan</small></td><td class="text-right"><strong class="text-warning">Rp <?= number_format($gaji_per_status['kontrak']['gaji_pokok_bulanan'], 0, ',', '.') ?></strong></td></tr>
                                <tr><td><small class="text-muted">Gaji/Hari</small></td><td class="text-right"><span class="text-muted">Rp <?= number_format($gaji_per_status['kontrak']['gaji_pokok_harian'], 0, ',', '.') ?></span></td></tr>
                                <!-- Magang -->
                                <tr class="bg-light">
                                    <td colspan="2" class="font-weight-bold">
                                        <i class="fas fa-user-graduate text-info mr-2"></i>Karyawan Magang
                                        <?php if ($gaji_per_status['magang']['is_custom']): ?><span class="badge badge-warning badge-sm"><i class="fas fa-edit"></i> Custom</span><?php endif; ?>
                                    </td>
                                </tr>
                                <tr><td><small class="text-muted">Gaji/Bulan</small></td><td class="text-right"><strong class="text-info">Rp <?= number_format($gaji_per_status['magang']['gaji_pokok_bulanan'], 0, ',', '.') ?></strong></td></tr>
                                <tr><td><small class="text-muted">Gaji/Hari</small></td><td class="text-right"><span class="text-muted">Rp <?= number_format($gaji_per_status['magang']['gaji_pokok_harian'], 0, ',', '.') ?></span></td></tr>
                            </tbody>
                        </table>
                    </div>
                    <div class="card-footer py-2"><small class="text-muted"><i class="fas fa-info-circle mr-1"></i><span class="badge badge-info">GENERATED</span> = Dihitung otomatis oleh database</small></div>
                </div>

                <!-- Card Deskripsi -->
                <?php if ($divisi->deskripsi): ?>
                <div class="card card-info card-outline">
                    <div class="card-header"><h3 class="card-title"><i class="fas fa-info-circle mr-1"></i>Deskripsi</h3></div>
                    <div class="card-body"><p class="mb-0"><?= nl2br(htmlspecialchars($divisi->deskripsi)) ?></p></div>
                </div>
                <?php endif; ?>

            </div>

            <!-- KOLOM KANAN -->
            <div class="col-md-8">
                
                <!-- Card Statistik -->
                <div class="card card-warning card-outline">
                    <div class="card-header"><h3 class="card-title"><i class="fas fa-chart-bar mr-1"></i>Statistik Karyawan</h3></div>
                    <div class="card-body">
                        <!-- Info Boxes -->
                        <div class="row">
                            <div class="col-lg-3 col-md-6 col-6">
                                <div class="info-box bg-success"><span class="info-box-icon"><i class="fas fa-user-check"></i></span><div class="info-box-content"><span class="info-box-text">Aktif</span><span class="info-box-number"><?= $statistik['karyawan_aktif'] ?></span></div></div>
                            </div>
                            <div class="col-lg-3 col-md-6 col-6">
                                <div class="info-box bg-warning"><span class="info-box-icon"><i class="fas fa-user-minus"></i></span><div class="info-box-content"><span class="info-box-text">Non-Aktif</span><span class="info-box-number"><?= $statistik['karyawan_non_aktif'] ?></span></div></div>
                            </div>
                            <div class="col-lg-3 col-md-6 col-6">
                                <div class="info-box bg-danger"><span class="info-box-icon"><i class="fas fa-user-times"></i></span><div class="info-box-content"><span class="info-box-text">Resign</span><span class="info-box-number"><?= $statistik['karyawan_resign'] ?></span></div></div>
                            </div>
                            <div class="col-lg-3 col-md-6 col-6">
                                <div class="info-box bg-info"><span class="info-box-icon"><i class="fas fa-users"></i></span><div class="info-box-content"><span class="info-box-text">Total</span><span class="info-box-number"><?= $statistik['total_karyawan'] ?></span></div></div>
                            </div>
                        </div>

                        <!-- Callouts -->
                        <div class="row mt-2">
                            <div class="col-md-4">
                                <div class="callout callout-success">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div><i class="fas fa-user-tie mr-1"></i><small class="text-muted">Karyawan Tetap</small></div>
                                        <strong class="h5 mb-0 text-success"><?= $statistik['karyawan_tetap'] ?></strong>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="callout callout-warning">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div><i class="fas fa-user-clock mr-1"></i><small class="text-muted">Karyawan Kontrak</small></div>
                                        <strong class="h5 mb-0 text-warning"><?= $statistik['karyawan_kontrak'] ?></strong>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="callout callout-info">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div><i class="fas fa-user-graduate mr-1"></i><small class="text-muted">Karyawan Magang</small></div>
                                        <strong class="h5 mb-0 text-info"><?= $statistik['karyawan_magang'] ?></strong>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Estimasi Gaji -->
                        <?php if ($statistik['karyawan_aktif'] > 0): ?>
                        <div class="alert alert-light border mt-3 mb-0">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <i class="fas fa-calculator text-primary mr-2"></i><strong>Estimasi Total Gaji Bulanan</strong><br>
                                    <small class="text-muted">Berdasarkan <?= $statistik['karyawan_aktif'] ?> karyawan aktif</small>
                                </div>
                                <div class="text-right">
                                    <?php
                                    $estimasi_total = 
                                        ($statistik['karyawan_tetap'] * $gaji_per_status['tetap']['gaji_pokok_bulanan']) +
                                        ($statistik['karyawan_kontrak'] * $gaji_per_status['kontrak']['gaji_pokok_bulanan']) +
                                        ($statistik['karyawan_magang'] * $gaji_per_status['magang']['gaji_pokok_bulanan']);
                                    ?>
                                    <h4 class="mb-0 text-primary">Rp <?= number_format($estimasi_total, 0, ',', '.') ?></h4>
                                    <small class="text-muted">per bulan (gaji pokok saja)</small>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Card List Karyawan -->
                <div class="card card-primary card-outline">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-users mr-1"></i>Daftar Karyawan di Divisi Ini</h3>
                        <div class="card-tools"><span class="badge badge-primary badge-lg"><?= count($karyawan_list) ?> Karyawan</span></div>
                    </div>
                    <div class="card-body">
                        <?php if (count($karyawan_list) > 0): ?>
                            <div class="table-responsive">
                                <table class="table table-bordered table-striped table-hover" id="tableKaryawan">
                                    <thead class="thead-light">
                                        <tr>
                                            <th width="5%" class="text-center">No</th>
                                            <th width="10%">NIK</th>
                                            <th>Nama Lengkap</th>
                                            <th width="12%" class="text-center">Status Karyawan</th>
                                            <th width="10%" class="text-center">Status</th>
                                            <th width="12%" class="text-center">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php $no = 1; foreach ($karyawan_list as $k): 
                                            $status_karyawan_badge = ['tetap' => ['color' => 'success', 'icon' => 'user-tie'], 'kontrak' => ['color' => 'warning', 'icon' => 'user-clock'], 'magang' => ['color' => 'info', 'icon' => 'user-graduate']];
                                            $sk_badge = $status_karyawan_badge[$k->status_karyawan] ?? ['color' => 'secondary', 'icon' => 'user'];
                                            $status_badge = ['aktif' => ['color' => 'success', 'icon' => 'check-circle'], 'non-aktif' => ['color' => 'warning', 'icon' => 'minus-circle'], 'resign' => ['color' => 'danger', 'icon' => 'times-circle']];
                                            $s_badge = $status_badge[$k->status] ?? ['color' => 'secondary', 'icon' => 'circle'];
                                        ?>
                                            <tr>
                                                <td class="text-center"><?= $no++ ?></td>
                                                <td><span class="badge badge-secondary"><?= htmlspecialchars($k->nik) ?></span></td>
                                                <td>
                                                    <strong><?= htmlspecialchars($k->nama_lengkap) ?></strong>
                                                    <?php if ($k->email): ?><br><small class="text-muted"><i class="fas fa-envelope mr-1"></i><?= htmlspecialchars($k->email) ?></small><?php endif; ?>
                                                    <?php if (isset($k->no_hp) && $k->no_hp): ?><br><small class="text-muted"><i class="fas fa-phone mr-1"></i><?= htmlspecialchars($k->no_hp) ?></small><?php endif; ?>
                                                </td>
                                                <td class="text-center"><span class="badge badge-<?= $sk_badge['color'] ?>"><i class="fas fa-<?= $sk_badge['icon'] ?> mr-1"></i><?= ucfirst($k->status_karyawan) ?></span></td>
                                                <td class="text-center"><span class="badge badge-<?= $s_badge['color'] ?>"><i class="fas fa-<?= $s_badge['icon'] ?> mr-1"></i><?= ucfirst($k->status) ?></span></td>
                                                <td class="text-center">
                                                    <div class="btn-group btn-group-sm">
                                                        <a href="<?= site_url('karyawan/detail/'.$k->id) ?>" class="btn btn-info" title="Detail"><i class="fas fa-eye"></i></a>
                                                        <a href="<?= site_url('karyawan/edit/'.$k->id) ?>" class="btn btn-warning" title="Edit"><i class="fas fa-edit"></i></a>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-info mb-0">
                                <i class="fas fa-info-circle mr-2"></i><strong>Belum ada karyawan</strong> di divisi ini. 
                                <a href="<?= site_url('karyawan/add') ?>" class="alert-link">Tambahkan karyawan baru</a>
                            </div>
                        <?php endif; ?>
                    </div>
                    <?php if (count($karyawan_list) > 0): ?>
                    <div class="card-footer bg-light">
                        <small class="text-muted"><i class="fas fa-info-circle mr-1"></i>Menampilkan <strong><?= count($karyawan_list) ?></strong> karyawan dalam divisi <strong><?= htmlspecialchars($divisi->nama_divisi) ?></strong></small>
                    </div>
                    <?php endif; ?>
                </div>

            </div>
        </div>

    </div>
</section>

<!-- External JavaScript -->
<script src="<?= base_url('assets/js/custom/divisi/detail.js') ?>"></script>

<!-- Configuration Script -->
<script>
if (typeof setDetailConfig === 'function') {
    setDetailConfig({
        isActive: <?= (int)$divisi->is_active ?>,
        hasKaryawan: <?= count($karyawan_list) > 0 ? 'true' : 'false' ?>
    });
}
</script>