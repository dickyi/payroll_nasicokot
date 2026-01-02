<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<!-- ============================================
     FILE: application/views/lapak/penugasan_edit.php
     VERSION: 2.1 - External CSS & JS
     ============================================ -->

<!-- External CSS -->
<link rel="stylesheet" href="<?= base_url('assets/css/custom/lapak/penugasan_edit.css') ?>">

<?php
// Ensure penugasan data exists
if (!isset($penugasan) || !is_object($penugasan)) { redirect('lapak/penugasan'); }

// Get current values
$current_jenis = $penugasan->jenis_penugasan ?? 'tetap';
$current_status = $penugasan->status ?? 'aktif';
$current_catatan = $penugasan->catatan ?? '';

// Foto karyawan
$foto_file = $penugasan->foto ?? '';
$foto_karyawan = FCPATH . 'uploads/karyawan/' . $foto_file;
$foto_karyawan_url = (!empty($foto_file) && file_exists($foto_karyawan)) ? base_url('uploads/karyawan/' . $foto_file) : base_url('assets/img/default-avatar.svg');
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

        <div class="row">
            <div class="col-md-8 offset-md-2">
                
                <!-- Current Assignment Info Card -->
                <div class="card card-widget widget-user-2 mb-4">
                    <div class="widget-user-header bg-gradient-<?= ($current_status == 'aktif') ? 'info' : (($current_status == 'selesai') ? 'secondary' : 'danger') ?>">
                        <div class="d-flex align-items-center">
                            <img class="img-circle elevation-2 mr-3" src="<?= $foto_karyawan_url ?>" alt="<?= htmlspecialchars($penugasan->nama_lengkap ?? '') ?>" style="width: 80px; height: 80px; object-fit: cover;" onerror="this.src='<?= base_url('assets/img/default-avatar.svg') ?>'">
                            <div class="text-white">
                                <h4 class="mb-1"><?= htmlspecialchars($penugasan->nama_lengkap ?? '-') ?></h4>
                                <p class="mb-0"><span class="badge badge-light"><?= $penugasan->nik ?? '-' ?></span> <i class="fas fa-arrow-right mx-2"></i> <span class="badge badge-warning"><?= $penugasan->kode_lapak ?? '-' ?></span> <?= htmlspecialchars($penugasan->nama_lapak ?? '-') ?></p>
                            </div>
                            <div class="ml-auto">
                                <?php if ($current_status == 'aktif'): ?><span class="badge badge-success badge-lg p-2"><i class="fas fa-check-circle mr-1"></i>AKTIF</span>
                                <?php elseif ($current_status == 'selesai'): ?><span class="badge badge-secondary badge-lg p-2"><i class="fas fa-flag-checkered mr-1"></i>SELESAI</span>
                                <?php else: ?><span class="badge badge-danger badge-lg p-2"><i class="fas fa-ban mr-1"></i>DIBATALKAN</span><?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <div class="card-footer bg-light">
                        <div class="row text-center">
                            <div class="col-4 border-right">
                                <span class="text-muted d-block">Jenis Penugasan</span>
                                <?php if ($current_jenis == 'tetap'): ?><span class="badge badge-success"><i class="fas fa-user-tie mr-1"></i>Tetap</span>
                                <?php else: ?><span class="badge badge-info"><i class="fas fa-user-graduate mr-1"></i>Magang</span><?php endif; ?>
                            </div>
                            <div class="col-4 border-right"><span class="text-muted d-block">Tanggal Mulai</span><strong><?= !empty($penugasan->tanggal_mulai) ? date('d/m/Y', strtotime($penugasan->tanggal_mulai)) : '-' ?></strong></div>
                            <div class="col-4"><span class="text-muted d-block">Tanggal Selesai</span><strong><?= !empty($penugasan->tanggal_selesai) ? date('d/m/Y', strtotime($penugasan->tanggal_selesai)) : '<span class="text-success">Berlangsung</span>' ?></strong></div>
                        </div>
                    </div>
                </div>

                <!-- Info Card -->
                <div class="callout callout-info mb-4">
                    <h5><i class="fas fa-info-circle mr-2"></i>Edit Penugasan Karyawan</h5>
                    <p class="mb-0">
                        <span class="badge badge-success"><i class="fas fa-user-tie mr-1"></i>Karyawan Tetap</span> <strong class="text-danger ml-1">WAJIB</strong> ada di setiap lapak (1 orang pengelola utama)<br>
                        <span class="badge badge-info mt-1"><i class="fas fa-user-graduate mr-1"></i>Karyawan Magang</span> <span class="ml-1">Opsional, untuk karyawan baru yang sedang training ikut karyawan tetap</span>
                    </p>
                </div>

                <!-- Form Card -->
                <div class="card card-primary card-outline">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-edit mr-2"></i>Form Edit Penugasan</h3>
                        <div class="card-tools"><a href="<?= base_url('lapak/penugasan') ?>" class="btn btn-tool" data-toggle="tooltip" title="Kembali ke Daftar"><i class="fas fa-arrow-left"></i></a></div>
                    </div>

                    <form action="<?= base_url('lapak/penugasan_edit/' . $penugasan->id) ?>" method="post" id="formPenugasan">
                        <input type="hidden" name="<?= $this->security->get_csrf_token_name() ?>" value="<?= $this->security->get_csrf_hash() ?>">

                        <div class="card-body">
                            
                            <?php if (validation_errors()): ?>
                            <div class="alert alert-danger alert-dismissible fade show"><button type="button" class="close" data-dismiss="alert">&times;</button><h6><i class="fas fa-exclamation-triangle mr-1"></i>Terjadi Kesalahan:</h6><?= validation_errors('<small class="d-block">• ', '</small>') ?></div>
                            <?php endif; ?>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label><i class="fas fa-store mr-1 text-primary"></i>Lapak</label>
                                        <div class="form-control bg-light"><strong><?= $penugasan->kode_lapak ?? '-' ?></strong> - <?= htmlspecialchars($penugasan->nama_lapak ?? '-') ?></div>
                                        <small class="text-muted"><i class="fas fa-info-circle mr-1"></i>Lapak tidak dapat diubah. Buat penugasan baru jika diperlukan.</small>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label><i class="fas fa-user mr-1 text-primary"></i>Karyawan</label>
                                        <div class="form-control bg-light"><strong><?= $penugasan->nik ?? '-' ?></strong> - <?= htmlspecialchars($penugasan->nama_lengkap ?? '-') ?></div>
                                        <small class="text-muted"><i class="fas fa-info-circle mr-1"></i>Karyawan tidak dapat diubah. Buat penugasan baru jika diperlukan.</small>
                                    </div>
                                </div>
                            </div>

                            <hr>

                            <!-- Jenis Penugasan -->
                            <div class="form-group">
                                <label><i class="fas fa-tags mr-1 text-primary"></i>Jenis Penugasan <span class="text-danger">*</span></label>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="custom-control custom-radio custom-control-inline w-100">
                                            <input type="radio" id="jenis_tetap" name="jenis_penugasan" value="tetap" class="custom-control-input" <?= set_radio('jenis_penugasan', 'tetap', ($current_jenis == 'tetap')) ?>>
                                            <label class="custom-control-label d-block p-3 border rounded jenis-label" for="jenis_tetap">
                                                <div class="d-flex align-items-center"><span class="badge badge-success p-2 mr-3"><i class="fas fa-user-tie fa-2x"></i></span><div><strong class="d-block">Karyawan Tetap</strong><small class="text-muted">Pengelola utama lapak (WAJIB)</small></div></div>
                                            </label>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="custom-control custom-radio custom-control-inline w-100">
                                            <input type="radio" id="jenis_magang" name="jenis_penugasan" value="magang" class="custom-control-input" <?= set_radio('jenis_penugasan', 'magang', ($current_jenis == 'magang')) ?>>
                                            <label class="custom-control-label d-block p-3 border rounded jenis-label" for="jenis_magang">
                                                <div class="d-flex align-items-center"><span class="badge badge-info p-2 mr-3"><i class="fas fa-user-graduate fa-2x"></i></span><div><strong class="d-block">Karyawan Magang</strong><small class="text-muted">Training ikut karyawan tetap</small></div></div>
                                            </label>
                                        </div>
                                    </div>
                                </div>
                                <?php if (form_error('jenis_penugasan')): ?><div class="invalid-feedback d-block"><?= form_error('jenis_penugasan') ?></div><?php endif; ?>
                            </div>

                            <!-- Warning Messages -->
                            <div id="warningTetap" class="alert alert-warning" style="<?= ($current_jenis == 'tetap') ? '' : 'display: none;' ?>"><i class="fas fa-exclamation-triangle mr-2"></i><strong>Perhatian:</strong> Jika lapak sudah memiliki karyawan tetap lain, penugasan lama akan otomatis diakhiri dan diganti dengan yang baru.</div>
                            <div id="warningMagang" class="alert alert-info" style="<?= ($current_jenis == 'magang') ? '' : 'display: none;' ?>"><i class="fas fa-info-circle mr-2"></i><strong>Info:</strong> Karyawan magang akan ikut training bersama karyawan tetap di lapak yang dipilih.</div>

                            <hr>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="tanggal_mulai"><i class="fas fa-calendar-check mr-1 text-success"></i>Tanggal Mulai <span class="text-danger">*</span></label>
                                        <input type="date" name="tanggal_mulai" id="tanggal_mulai" class="form-control <?= form_error('tanggal_mulai') ? 'is-invalid' : '' ?>" value="<?= set_value('tanggal_mulai', $penugasan->tanggal_mulai ?? '') ?>" required>
                                        <?php if (form_error('tanggal_mulai')): ?><div class="invalid-feedback"><?= form_error('tanggal_mulai') ?></div><?php endif; ?>
                                        <small class="text-muted">Tanggal karyawan mulai bertugas di lapak</small>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="tanggal_selesai"><i class="fas fa-calendar-times mr-1 text-danger"></i>Tanggal Selesai <span id="labelMagangRequired" class="text-danger" style="<?= ($current_jenis == 'magang') ? '' : 'display: none;' ?>">*</span></label>
                                        <input type="date" name="tanggal_selesai" id="tanggal_selesai" class="form-control <?= form_error('tanggal_selesai') ? 'is-invalid' : '' ?>" value="<?= set_value('tanggal_selesai', $penugasan->tanggal_selesai ?? '') ?>">
                                        <?php if (form_error('tanggal_selesai')): ?><div class="invalid-feedback"><?= form_error('tanggal_selesai') ?></div><?php endif; ?>
                                        <small id="tanggalSelesaiHelp" class="text-muted"><?= ($current_jenis == 'magang') ? 'Tentukan batas waktu masa magang (disarankan)' : 'Kosongkan jika penugasan tidak ada batas waktu' ?></small>
                                    </div>
                                </div>
                            </div>

                            <hr>

                            <!-- Status Penugasan -->
                            <div class="form-group">
                                <label><i class="fas fa-toggle-on mr-1 text-primary"></i>Status Penugasan <span class="text-danger">*</span></label>
                                <div class="row">
                                    <div class="col-md-4">
                                        <div class="custom-control custom-radio">
                                            <input type="radio" id="status_aktif" name="status" value="aktif" class="custom-control-input" <?= set_radio('status', 'aktif', ($current_status == 'aktif')) ?>>
                                            <label class="custom-control-label d-block p-2 border rounded status-label" for="status_aktif"><span class="badge badge-success"><i class="fas fa-check-circle mr-1"></i>Aktif</span><small class="text-muted d-block mt-1">Penugasan masih berlangsung</small></label>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="custom-control custom-radio">
                                            <input type="radio" id="status_selesai" name="status" value="selesai" class="custom-control-input" <?= set_radio('status', 'selesai', ($current_status == 'selesai')) ?>>
                                            <label class="custom-control-label d-block p-2 border rounded status-label" for="status_selesai"><span class="badge badge-secondary"><i class="fas fa-flag-checkered mr-1"></i>Selesai</span><small class="text-muted d-block mt-1">Penugasan sudah berakhir</small></label>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="custom-control custom-radio">
                                            <input type="radio" id="status_dibatalkan" name="status" value="dibatalkan" class="custom-control-input" <?= set_radio('status', 'dibatalkan', ($current_status == 'dibatalkan')) ?>>
                                            <label class="custom-control-label d-block p-2 border rounded status-label" for="status_dibatalkan"><span class="badge badge-danger"><i class="fas fa-ban mr-1"></i>Dibatalkan</span><small class="text-muted d-block mt-1">Penugasan dibatalkan</small></label>
                                        </div>
                                    </div>
                                </div>
                                <?php if (form_error('status')): ?><div class="invalid-feedback d-block"><?= form_error('status') ?></div><?php endif; ?>
                            </div>

                            <!-- Warning Status -->
                            <div id="warningSelesai" class="alert alert-info" style="<?= ($current_status == 'selesai') ? '' : 'display: none;' ?>"><i class="fas fa-info-circle mr-2"></i>Mengubah status ke <strong>Selesai</strong> akan mengakhiri penugasan ini. Jika tanggal selesai kosong, akan otomatis diisi dengan hari ini.</div>
                            <div id="warningDibatalkan" class="alert alert-danger" style="<?= ($current_status == 'dibatalkan') ? '' : 'display: none;' ?>"><i class="fas fa-exclamation-triangle mr-2"></i>Mengubah status ke <strong>Dibatalkan</strong> akan membatalkan penugasan ini secara permanen.</div>

                            <hr>

                            <!-- Catatan -->
                            <div class="form-group">
                                <label for="catatan"><i class="fas fa-sticky-note mr-1 text-secondary"></i>Catatan</label>
                                <textarea name="catatan" id="catatan" class="form-control" rows="3" placeholder="Catatan tambahan tentang penugasan ini (opsional)..."><?= set_value('catatan', $current_catatan) ?></textarea>
                            </div>

                        </div>

                        <div class="card-footer">
                            <div class="row align-items-center">
                                <div class="col-md-6">
                                    <button type="submit" class="btn btn-success btn-lg" id="btnSubmit"><i class="fas fa-save mr-2"></i>Update Penugasan</button>
                                    <a href="<?= base_url('lapak/penugasan') ?>" class="btn btn-secondary btn-lg ml-2"><i class="fas fa-times mr-2"></i>Batal</a>
                                </div>
                                <div class="col-md-6 text-right">
                                    <small class="text-muted"><i class="fas fa-clock mr-1"></i>Diupdate: <?= isset($penugasan->updated_at) ? date('d/m/Y H:i', strtotime($penugasan->updated_at)) : '-' ?><br><span class="text-danger">*</span> Wajib diisi</small>
                                </div>
                            </div>
                        </div>

                    </form>
                </div>

                <!-- Quick Actions Card (Super Admin Only) -->
                <?php if ($this->session->userdata('role') == 'super_admin'): ?>
                <div class="card card-outline card-danger">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-bolt mr-2"></i>Aksi Cepat</h3>
                        <div class="card-tools"><button type="button" class="btn btn-tool" data-card-widget="collapse"><i class="fas fa-minus"></i></button></div>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <?php if ($current_status == 'aktif'): ?>
                            <div class="col-md-6">
                                <button type="button" class="btn btn-info btn-block" onclick="akhiriPenugasan(<?= $penugasan->id ?>, '<?= htmlspecialchars($penugasan->nama_lengkap ?? '', ENT_QUOTES) ?>')"><i class="fas fa-stop-circle mr-2"></i>Akhiri Penugasan Sekarang</button>
                                <small class="text-muted d-block text-center mt-1">Mengakhiri penugasan per hari ini</small>
                            </div>
                            <?php endif; ?>
                            <div class="col-md-<?= ($current_status == 'aktif') ? '6' : '12' ?>">
                                <button type="button" class="btn btn-danger btn-block" onclick="hapusPenugasan(<?= $penugasan->id ?>, '<?= htmlspecialchars($penugasan->nama_lengkap ?? '', ENT_QUOTES) ?>')"><i class="fas fa-trash mr-2"></i>Hapus Penugasan</button>
                                <small class="text-muted d-block text-center mt-1">Menghapus data penugasan permanen</small>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Quick Info Card -->
                <div class="card card-outline card-secondary collapsed-card">
                    <div class="card-header"><h3 class="card-title"><i class="fas fa-question-circle mr-2"></i>Panduan Jenis Penugasan</h3><div class="card-tools"><button type="button" class="btn btn-tool" data-card-widget="collapse"><i class="fas fa-plus"></i></button></div></div>
                    <div class="card-body">
                        <table class="table table-sm table-bordered mb-0">
                            <thead class="bg-light"><tr><th width="20%">Jenis</th><th>Penjelasan</th><th width="25%">Ketentuan</th></tr></thead>
                            <tbody>
                                <tr><td><span class="badge badge-success"><i class="fas fa-user-tie mr-1"></i>Tetap</span></td><td>Karyawan tetap yang menjadi pengelola utama lapak. Bertanggung jawab penuh atas operasional harian lapak.</td><td><span class="text-danger font-weight-bold">WAJIB</span> ada 1 orang di setiap lapak</td></tr>
                                <tr><td><span class="badge badge-info"><i class="fas fa-user-graduate mr-1"></i>Magang</span></td><td>Karyawan baru yang sedang dalam masa training/magang. Akan belajar dari karyawan tetap di lapak tersebut.</td><td><span class="text-muted">Opsional</span>, maks 1 orang per lapak</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- History / Audit Trail -->
                <div class="card card-outline card-light">
                    <div class="card-header"><h3 class="card-title"><i class="fas fa-history mr-2"></i>Riwayat Penugasan</h3><div class="card-tools"><button type="button" class="btn btn-tool" data-card-widget="collapse"><i class="fas fa-minus"></i></button></div></div>
                    <div class="card-body">
                        <ul class="timeline timeline-inverse">
                            <li class="time-label"><span class="bg-success">Penugasan Dibuat</span></li>
                            <li>
                                <i class="fas fa-plus bg-success"></i>
                                <div class="timeline-item">
                                    <span class="time"><i class="fas fa-clock mr-1"></i><?= isset($penugasan->created_at) ? date('d/m/Y H:i', strtotime($penugasan->created_at)) : '-' ?></span>
                                    <h3 class="timeline-header">Penugasan <strong><?= ucfirst($current_jenis) ?></strong> dibuat</h3>
                                    <div class="timeline-body"><?= htmlspecialchars($penugasan->nama_lengkap ?? '-') ?> ditugaskan ke <strong><?= htmlspecialchars($penugasan->nama_lapak ?? '-') ?></strong><?php if (!empty($penugasan->tanggal_mulai)): ?> mulai tanggal <?= date('d/m/Y', strtotime($penugasan->tanggal_mulai)) ?><?php endif; ?></div>
                                </div>
                            </li>
                            <?php if ($current_status == 'selesai' && !empty($penugasan->tanggal_selesai)): ?>
                            <li class="time-label"><span class="bg-secondary">Penugasan Selesai</span></li>
                            <li>
                                <i class="fas fa-flag-checkered bg-secondary"></i>
                                <div class="timeline-item">
                                    <span class="time"><i class="fas fa-clock mr-1"></i><?= date('d/m/Y', strtotime($penugasan->tanggal_selesai)) ?></span>
                                    <h3 class="timeline-header">Penugasan berakhir</h3>
                                    <div class="timeline-body">Durasi penugasan: <?php $mulai = new DateTime($penugasan->tanggal_mulai); $selesai = new DateTime($penugasan->tanggal_selesai); $diff = $mulai->diff($selesai); echo $diff->days . ' hari'; if ($diff->m > 0) echo ' (' . $diff->m . ' bulan ' . $diff->d . ' hari)'; ?></div>
                                </div>
                            </li>
                            <?php elseif ($current_status == 'dibatalkan'): ?>
                            <li class="time-label"><span class="bg-danger">Penugasan Dibatalkan</span></li>
                            <li>
                                <i class="fas fa-ban bg-danger"></i>
                                <div class="timeline-item">
                                    <span class="time"><i class="fas fa-clock mr-1"></i><?= isset($penugasan->updated_at) ? date('d/m/Y H:i', strtotime($penugasan->updated_at)) : '-' ?></span>
                                    <h3 class="timeline-header">Penugasan dibatalkan</h3>
                                    <div class="timeline-body"><?= !empty($current_catatan) ? 'Catatan: ' . htmlspecialchars($current_catatan) : 'Penugasan ini telah dibatalkan' ?></div>
                                </div>
                            </li>
                            <?php endif; ?>
                            <li><i class="fas fa-clock bg-gray"></i></li>
                        </ul>
                    </div>
                </div>

            </div>
        </div>

    </div>
</section>

<!-- External JavaScript -->
<script src="<?= base_url('assets/js/custom/lapak/penugasan_edit.js') ?>"></script>

<!-- Configuration Script -->
<script>
if (typeof setPenugasanEditConfig === 'function') {
    setPenugasanEditConfig({
        baseUrl: <?= json_encode(base_url()) ?>,
        csrfName: <?= json_encode($this->security->get_csrf_token_name()) ?>,
        csrfHash: <?= json_encode($this->security->get_csrf_hash()) ?>,
        penugasanId: <?= json_encode($penugasan->id) ?>,
        namaKaryawan: <?= json_encode($penugasan->nama_lengkap ?? '') ?>,
        currentJenis: <?= json_encode($current_jenis) ?>,
        currentStatus: <?= json_encode($current_status) ?>
    });
}
</script>