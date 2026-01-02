<!-- ============================================ -->
<!-- FILE: application/views/divisi/index.php -->
<!-- VERSION: 2.3 - External CSS & JS -->
<!-- ============================================ -->

<!-- External CSS -->
<link rel="stylesheet" href="<?= base_url('assets/css/custom/divisi/index.css') ?>">

<!-- Main content -->
<section class="content">
    <div class="container-fluid">
        
        <!-- Statistics Cards -->
        <div class="row mb-3">
            <div class="col-lg-3 col-6">
                <div class="small-box bg-info">
                    <div class="inner">
                        <h3><?= isset($stats['total']) ? $stats['total'] : 0 ?></h3>
                        <p>Total Divisi</p>
                    </div>
                    <div class="icon"><i class="fas fa-building"></i></div>
                    <a href="<?= site_url('divisi') ?>" class="small-box-footer">Semua Divisi <i class="fas fa-arrow-circle-right"></i></a>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="small-box bg-success">
                    <div class="inner">
                        <h3><?= isset($stats['aktif']) ? $stats['aktif'] : 0 ?></h3>
                        <p>Divisi Aktif</p>
                    </div>
                    <div class="icon"><i class="fas fa-check-circle"></i></div>
                    <a href="<?= site_url('divisi?status=aktif') ?>" class="small-box-footer">Lihat Detail <i class="fas fa-arrow-circle-right"></i></a>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="small-box bg-warning">
                    <div class="inner">
                        <h3><?= isset($stats['non_aktif']) ? $stats['non_aktif'] : 0 ?></h3>
                        <p>Non-Aktif</p>
                    </div>
                    <div class="icon"><i class="fas fa-ban"></i></div>
                    <a href="<?= site_url('divisi?status=non-aktif') ?>" class="small-box-footer">Lihat Detail <i class="fas fa-arrow-circle-right"></i></a>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="small-box bg-primary">
                    <div class="inner">
                        <h3><?php 
                            $total_karyawan = 0;
                            if (!empty($divisi)) {
                                foreach ($divisi as $d) {
                                    $total_karyawan += isset($d->jumlah_karyawan) ? (int)$d->jumlah_karyawan : 0;
                                }
                            }
                            echo $total_karyawan;
                        ?></h3>
                        <p>Total Karyawan</p>
                    </div>
                    <div class="icon"><i class="fas fa-users"></i></div>
                    <a href="<?= site_url('karyawan') ?>" class="small-box-footer">Lihat Detail <i class="fas fa-arrow-circle-right"></i></a>
                </div>
            </div>
        </div>

        <!-- Filter Card -->
        <div class="row mb-3">
            <div class="col-12">
                <div class="card card-outline card-primary">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-filter mr-2"></i>Filter Data Divisi</h3>
                        <div class="card-tools">
                            <button type="button" class="btn btn-tool" data-card-widget="collapse"><i class="fas fa-minus"></i></button>
                        </div>
                    </div>
                    <div class="card-body">
                        <form method="get" action="<?= site_url('divisi') ?>" id="filterForm">
                            <div class="row">
                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label><i class="fas fa-toggle-on mr-1"></i>Status:</label>
                                        <select name="status" class="form-control select2" style="width: 100%;">
                                            <option value="all" <?= (isset($filter['status']) && $filter['status'] == 'all') ? 'selected' : '' ?>>Semua Status</option>
                                            <option value="aktif" <?= (isset($filter['status']) && $filter['status'] == 'aktif') ? 'selected' : '' ?>>Aktif</option>
                                            <option value="non-aktif" <?= (isset($filter['status']) && $filter['status'] == 'non-aktif') ? 'selected' : '' ?>>Non-Aktif</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-7">
                                    <div class="form-group">
                                        <label><i class="fas fa-search mr-1"></i>Pencarian:</label>
                                        <input type="text" name="search" class="form-control" placeholder="Cari kode atau nama divisi..." value="<?= htmlspecialchars(isset($filter['search']) ? $filter['search'] : '') ?>">
                                    </div>
                                </div>
                                <div class="col-md-2">
                                    <div class="form-group">
                                        <label>&nbsp;</label>
                                        <div class="d-flex">
                                            <button type="submit" class="btn btn-primary flex-fill mr-1"><i class="fas fa-search mr-1"></i>Filter</button>
                                            <a href="<?= site_url('divisi') ?>" class="btn btn-secondary" title="Reset Filter"><i class="fas fa-redo"></i></a>
                                        </div>
                                    </div>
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
                <div class="card card-outline card-info">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-list mr-2"></i>Daftar Divisi & Jabatan</h3>
                        <div class="card-tools">
                            <a href="<?= site_url('divisi/export_excel?status=' . urlencode(isset($filter['status']) ? $filter['status'] : 'all')) ?>" class="btn btn-success btn-sm mr-1"><i class="fas fa-file-excel mr-1"></i>Export Excel</a>
                            <a href="<?= site_url('divisi/add') ?>" class="btn btn-primary btn-sm"><i class="fas fa-plus mr-1"></i>Tambah Divisi</a>
                            <button type="button" class="btn btn-tool" data-card-widget="collapse"><i class="fas fa-minus"></i></button>
                        </div>
                    </div>
                    
                    <div class="card-body">
                        <div class="table-responsive">
                            <table id="divisiTable" class="table table-bordered table-striped table-hover">
                                <thead class="thead-light">
                                    <tr>
                                        <th width="5%" class="text-center">No</th>
                                        <th width="8%">Kode</th>
                                        <th width="22%">Nama Divisi</th>
                                        <th width="15%" class="text-right">Gaji Pokok/Bulan</th>
                                        <th width="13%" class="text-right">Gaji/Hari</th>
                                        <th width="12%" class="text-right">Tarif Bensin/KM</th>
                                        <th width="10%" class="text-center">Karyawan</th>
                                        <th width="7%" class="text-center">Status</th>
                                        <th width="8%" class="text-center">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($divisi) && count($divisi) > 0): ?>
                                        <?php $no = 1; foreach ($divisi as $d): 
                                            $divisi_id = isset($d->id) ? $d->id : 0;
                                            $kode = isset($d->kode_divisi) ? $d->kode_divisi : '-';
                                            $nama = isset($d->nama_divisi) ? $d->nama_divisi : '-';
                                            $deskripsi = isset($d->deskripsi) ? $d->deskripsi : '';
                                            $gaji_bulanan = isset($d->gaji_pokok_bulanan) ? (float)$d->gaji_pokok_bulanan : 0;
                                            $gaji_harian = isset($d->gaji_pokok_harian) ? (float)$d->gaji_pokok_harian : 0;
                                            $tarif_bensin = isset($d->uang_bensin_per_km) ? (float)$d->uang_bensin_per_km : 0;
                                            $jumlah_karyawan = isset($d->jumlah_karyawan) ? (int)$d->jumlah_karyawan : 0;
                                            $is_active = isset($d->is_active) ? (int)$d->is_active : 0;
                                        ?>
                                            <tr>
                                                <td class="text-center"><?= $no++ ?></td>
                                                <td><span class="badge badge-secondary font-weight-normal" style="font-size: 0.9rem;"><?= htmlspecialchars($kode) ?></span></td>
                                                <td>
                                                    <strong><?= htmlspecialchars($nama) ?></strong>
                                                    <?php if (!empty($deskripsi)): ?><br><small class="text-muted"><i class="fas fa-info-circle mr-1"></i><?= htmlspecialchars(substr($deskripsi, 0, 50)) ?><?= strlen($deskripsi) > 50 ? '...' : '' ?></small><?php endif; ?>
                                                </td>
                                                <td class="text-right"><strong class="text-primary">Rp <?= number_format($gaji_bulanan, 0, ',', '.') ?></strong></td>
                                                <td class="text-right"><span class="text-muted">Rp <?= number_format($gaji_harian, 0, ',', '.') ?></span><br><small class="text-info" data-toggle="tooltip" title="Dihitung otomatis"><i class="fas fa-calculator"></i> auto</small></td>
                                                <td class="text-right"><?php if ($tarif_bensin > 0): ?><span class="badge badge-info"><i class="fas fa-gas-pump mr-1"></i>Rp <?= number_format($tarif_bensin, 0, ',', '.') ?>/KM</span><?php else: ?><span class="text-muted"><i class="fas fa-minus"></i></span><?php endif; ?></td>
                                                <td class="text-center"><a href="<?= site_url('divisi/detail/' . $divisi_id) ?>" class="badge badge-<?= $jumlah_karyawan > 0 ? 'info' : 'secondary' ?>" style="font-size: 0.9rem;" data-toggle="tooltip" title="Lihat detail"><i class="fas fa-users mr-1"></i><?= $jumlah_karyawan ?> orang</a></td>
                                                <td class="text-center"><?php if ($is_active == 1): ?><span class="badge badge-success"><i class="fas fa-check-circle mr-1"></i>Aktif</span><?php else: ?><span class="badge badge-warning"><i class="fas fa-pause-circle mr-1"></i>Non-Aktif</span><?php endif; ?></td>
                                                <td class="text-center">
                                                    <div class="btn-group btn-group-sm" role="group">
                                                        <a href="<?= site_url('divisi/detail/' . $divisi_id) ?>" class="btn btn-info" data-toggle="tooltip" title="Detail"><i class="fas fa-eye"></i></a>
                                                        <a href="<?= site_url('divisi/edit/' . $divisi_id) ?>" class="btn btn-warning" data-toggle="tooltip" title="Edit"><i class="fas fa-edit"></i></a>
                                                        <a href="<?= site_url('divisi/toggle_status/' . $divisi_id) ?>" class="btn btn-<?= $is_active == 1 ? 'secondary' : 'success' ?>" data-toggle="tooltip" title="<?= $is_active == 1 ? 'Non-Aktifkan' : 'Aktifkan' ?>" onclick="return confirm('Yakin ingin mengubah status?')"><i class="fas fa-<?= $is_active == 1 ? 'ban' : 'check' ?>"></i></a>
                                                        <button type="button" class="btn btn-danger btn-delete" data-id="<?= $divisi_id ?>" data-nama="<?= htmlspecialchars($nama) ?>" data-jumlah="<?= $jumlah_karyawan ?>" data-toggle="tooltip" title="Hapus"><i class="fas fa-trash"></i></button>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="9" class="text-center py-4">
                                                <div class="text-muted">
                                                    <i class="fas fa-inbox fa-3x mb-3 d-block"></i>
                                                    <h5>Belum Ada Data Divisi</h5>
                                                    <p class="mb-3">Silakan tambahkan divisi baru untuk memulai.</p>
                                                    <a href="<?= site_url('divisi/add') ?>" class="btn btn-primary"><i class="fas fa-plus mr-1"></i>Tambah Divisi Baru</a>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                                <?php if (!empty($divisi) && count($divisi) > 0): ?>
                                <tfoot class="bg-light">
                                    <tr>
                                        <th colspan="3" class="text-right">Total:</th>
                                        <th class="text-right text-primary">Rp <?php $total_gaji = 0; foreach ($divisi as $d) { $total_gaji += isset($d->gaji_pokok_bulanan) ? (float)$d->gaji_pokok_bulanan : 0; } echo number_format($total_gaji, 0, ',', '.'); ?></th>
                                        <th class="text-right text-muted">Rp <?php $total_gaji_harian = 0; foreach ($divisi as $d) { $total_gaji_harian += isset($d->gaji_pokok_harian) ? (float)$d->gaji_pokok_harian : 0; } echo number_format($total_gaji_harian, 0, ',', '.'); ?></th>
                                        <th class="text-center">-</th>
                                        <th class="text-center"><span class="badge badge-primary" style="font-size: 0.9rem;"><?= $total_karyawan ?> orang</span></th>
                                        <th class="text-center"><span class="badge badge-success"><?= isset($stats['aktif']) ? $stats['aktif'] : 0 ?></span> <span class="badge badge-warning"><?= isset($stats['non_aktif']) ? $stats['non_aktif'] : 0 ?></span></th>
                                        <th></th>
                                    </tr>
                                </tfoot>
                                <?php endif; ?>
                            </table>
                        </div>
                    </div>
                    
                    <div class="card-footer bg-light">
                        <div class="row">
                            <div class="col-md-6"><small class="text-muted"><i class="fas fa-info-circle mr-1"></i><strong>Keterangan:</strong> Gaji Harian dihitung otomatis (Gaji Bulanan ÷ 30)</small></div>
                            <div class="col-md-6 text-right"><small class="text-muted"><i class="fas fa-clock mr-1"></i>Data terakhir diperbarui: <?= date('d/m/Y H:i:s') ?></small></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </div>
</section>

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title"><i class="fas fa-exclamation-triangle mr-2"></i>Konfirmasi Hapus Divisi</h5>
                <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="text-center mb-3"><i class="fas fa-building fa-4x text-danger"></i></div>
                <p class="text-center mb-3">Anda akan menghapus divisi:</p>
                <div class="alert alert-warning text-center"><h5 class="mb-0"><i class="fas fa-building mr-2"></i><strong id="deleteNama"></strong></h5></div>
                <div class="alert alert-info">
                    <h6 class="font-weight-bold"><i class="fas fa-info-circle mr-1"></i> Yang Akan Terjadi:</h6>
                    <ul class="mb-0 pl-3">
                        <li>Data divisi akan dihapus <strong>permanen</strong></li>
                        <li>Data karyawan tetap tersimpan (perlu dipindahkan)</li>
                        <li>Riwayat penggajian tetap tersimpan</li>
                        <li>Data gaji per status karyawan akan terhapus</li>
                    </ul>
                </div>
                <div class="alert alert-secondary"><small><i class="fas fa-lightbulb mr-1"></i><strong>Tips:</strong> Jika hanya ingin menonaktifkan, gunakan tombol toggle status.</small></div>
            </div>
            <div class="modal-footer justify-content-between">
                <button type="button" class="btn btn-secondary" data-dismiss="modal"><i class="fas fa-times mr-1"></i>Batal</button>
                <a href="#" id="confirmDeleteBtn" class="btn btn-danger"><i class="fas fa-trash mr-1"></i>Ya, Hapus Divisi</a>
            </div>
        </div>
    </div>
</div>

<!-- External JavaScript -->
<script src="<?= base_url('assets/js/custom/divisi/index.js') ?>"></script>

<!-- Configuration Script (must be after external JS) -->
<script>
// Set configuration from PHP
if (typeof setDivisiConfig === 'function') {
    setDivisiConfig({
        baseUrl: '<?= base_url() ?>',
        deleteUrl: '<?= site_url("divisi/delete/") ?>',
        flashSuccess: '<?= addslashes(strip_tags($this->session->flashdata('success') ?: '')) ?>',
        flashError: '<?= addslashes(strip_tags($this->session->flashdata('error') ?: '')) ?>'
    });
}
</script>