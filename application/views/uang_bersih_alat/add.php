<?php 
/**
 * View: Tambah Uang Bersih Alat - Mode Single
 * 
 * @version 2.0 - External CSS & JS
 * @update  26 Desember 2025
 * 
 * Data karyawan per lapak di-load dari controller
 * Tidak menggunakan AJAX untuk menghindari masalah CSRF
 */
defined('BASEPATH') OR exit('No direct script access allowed'); 

// Initialize variables
$lapak_list = isset($lapak_list) ? $lapak_list : [];
$nominal_default = isset($nominal_default) ? $nominal_default : 40000;
$selected_bulan = isset($selected_bulan) ? $selected_bulan : date('m');
$selected_tahun = isset($selected_tahun) ? $selected_tahun : date('Y');
$selected_lapak = isset($selected_lapak) ? $selected_lapak : '';
$karyawan_list = isset($karyawan_list) ? $karyawan_list : [];

$nama_bulan_arr = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
?>

<!-- External CSS -->
<link rel="stylesheet" href="<?= base_url('assets/css/custom/uang_bersih_alat/add.css') ?>">

<!-- Content Header -->
<section class="content-header">
    <div class="container-fluid">
        <div class="row mb-2">
            <div class="col-sm-6">
                <h1><i class="fas fa-hand-holding-usd"></i> Tambah Uang Bersih Alat</h1>
            </div>
            <div class="col-sm-6">
                <ol class="breadcrumb float-sm-right">
                    <li class="breadcrumb-item"><a href="<?= base_url('dashboard') ?>">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="<?= base_url('uang_bersih_alat') ?>">Uang Bersih Alat</a></li>
                    <li class="breadcrumb-item active">Tambah</li>
                </ol>
            </div>
        </div>
    </div>
</section>

<!-- Content -->
<section class="content">
    <div class="container-fluid">
        
        <div class="row">
            <!-- Form Utama -->
            <div class="col-lg-8">
                
                <!-- Mode Selection -->
                <div class="card card-primary card-outline mb-3">
                    <div class="card-body py-2">
                        <div class="btn-group" role="group">
                            <a href="<?= base_url('uang_bersih_alat/add') ?>" class="btn btn-primary"><i class="fas fa-user mr-1"></i> Tambah Satu Data</a>
                            <a href="<?= base_url('uang_bersih_alat/add_batch') ?>" class="btn btn-outline-warning"><i class="fas fa-users mr-1"></i> Tambah Semua (Batch)</a>
                        </div>
                    </div>
                </div>
                
                <!-- Alert Messages -->
                <?php if ($this->session->flashdata('success')): ?>
                <div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert">&times;</button><i class="icon fas fa-check"></i> <?= $this->session->flashdata('success') ?></div>
                <?php endif; ?>
                
                <?php if ($this->session->flashdata('error')): ?>
                <div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert">&times;</button><i class="icon fas fa-ban"></i> <?= $this->session->flashdata('error') ?></div>
                <?php endif; ?>
                
                <?php if (validation_errors()): ?>
                <div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert">&times;</button><h6><i class="fas fa-exclamation-triangle mr-2"></i> Terjadi Kesalahan:</h6><?= validation_errors('<li>', '</li>') ?></div>
                <?php endif; ?>

                <!-- Form Card -->
                <div class="card card-success card-outline">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-plus-circle mr-2"></i> Form Tambah Uang Bersih Alat</h3>
                    </div>
                    
                    <!-- Step 1: Pilih Periode & Lapak -->
                    <form action="<?= base_url('uang_bersih_alat/add') ?>" method="get" id="formSelectLapak">
                        <div class="card-body border-bottom">
                            <h6 class="text-primary mb-3"><i class="fas fa-1 mr-2"></i> Pilih Periode & Lapak</h6>
                            
                            <div class="row">
                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label><i class="fas fa-calendar"></i> Bulan</label>
                                        <select name="bulan" id="inputBulan" class="form-control">
                                            <?php for($i = 1; $i <= 12; $i++): ?>
                                            <option value="<?= $i ?>" <?= $selected_bulan == $i ? 'selected' : '' ?>><?= $nama_bulan_arr[$i] ?></option>
                                            <?php endfor; ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label><i class="fas fa-calendar"></i> Tahun</label>
                                        <select name="tahun" id="inputTahun" class="form-control">
                                            <?php for($y = date('Y'); $y >= date('Y') - 3; $y--): ?>
                                            <option value="<?= $y ?>" <?= $selected_tahun == $y ? 'selected' : '' ?>><?= $y ?></option>
                                            <?php endfor; ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label><i class="fas fa-store text-warning"></i> Pilih Lapak</label>
                                        <select name="lapak_id" id="inputLapak" class="form-control" onchange="this.form.submit()">
                                            <option value="">-- Pilih Lapak --</option>
                                            <?php foreach($lapak_list as $id => $nama): ?>
                                            <option value="<?= $id ?>" <?= $selected_lapak == $id ? 'selected' : '' ?>><?= htmlspecialchars($nama) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-2">
                                    <div class="form-group">
                                        <label>&nbsp;</label>
                                        <button type="submit" class="btn btn-info btn-block"><i class="fas fa-search"></i> Cari</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </form>
                    
                    <!-- Step 2: Pilih Karyawan & Simpan -->
                    <?php if ($selected_lapak && !empty($karyawan_list)): ?>
                    <form action="<?= base_url('uang_bersih_alat/add') ?>" method="post" id="formAddSingle">
                        <?= form_hidden($this->security->get_csrf_token_name(), $this->security->get_csrf_hash()) ?>
                        <input type="hidden" name="bulan" value="<?= $selected_bulan ?>">
                        <input type="hidden" name="tahun" value="<?= $selected_tahun ?>">
                        <input type="hidden" name="lapak_id" value="<?= $selected_lapak ?>">
                        
                        <div class="card-body">
                            <h6 class="text-success mb-3"><i class="fas fa-2 mr-2"></i> Pilih Karyawan & Nominal</h6>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label><i class="fas fa-user text-primary"></i> Karyawan <span class="text-danger">*</span></label>
                                        <select name="karyawan_id" id="inputKaryawan" class="form-control select2" required>
                                            <option value="">-- Pilih Karyawan --</option>
                                            <?php foreach($karyawan_list as $k): ?>
                                            <?php $is_existing = isset($k->already_exists) && $k->already_exists; ?>
                                            <option value="<?= $k->karyawan_id ?>" data-existing="<?= $is_existing ? 'true' : 'false' ?>" <?= $is_existing ? 'disabled' : '' ?>><?= htmlspecialchars($k->nik . ' - ' . $k->nama_lengkap) ?><?= $is_existing ? ' (Sudah ada)' : '' ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <small class="text-muted"><i class="fas fa-info-circle"></i> <?= count($karyawan_list) ?> karyawan di lapak ini</small>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label><i class="fas fa-money-bill-wave text-success"></i> Jumlah (Rp) <span class="text-danger">*</span></label>
                                        <div class="input-group">
                                            <div class="input-group-prepend"><span class="input-group-text bg-success text-white">Rp</span></div>
                                            <input type="text" name="jumlah_display" id="inputJumlahDisplay" class="form-control form-control-lg text-right font-weight-bold" value="<?= number_format($nominal_default, 0, ',', '.') ?>">
                                            <input type="hidden" name="jumlah" id="inputJumlah" value="<?= $nominal_default ?>">
                                            <div class="input-group-append">
                                                <button type="button" class="btn btn-outline-secondary dropdown-toggle" data-toggle="dropdown"><i class="fas fa-list"></i></button>
                                                <div class="dropdown-menu dropdown-menu-right">
                                                    <a class="dropdown-item quick-nominal" href="#" data-value="20000">Rp 20.000</a>
                                                    <a class="dropdown-item quick-nominal" href="#" data-value="30000">Rp 30.000</a>
                                                    <a class="dropdown-item quick-nominal" href="#" data-value="40000">Rp 40.000 (Default)</a>
                                                    <a class="dropdown-item quick-nominal" href="#" data-value="50000">Rp 50.000</a>
                                                    <a class="dropdown-item quick-nominal" href="#" data-value="100000">Rp 100.000</a>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label><i class="fas fa-comment"></i> Keterangan (Opsional)</label>
                                <textarea name="keterangan" class="form-control" rows="2" placeholder="Tambahkan keterangan jika diperlukan..."></textarea>
                            </div>
                            
                            <!-- Alert duplicate -->
                            <div class="alert alert-danger d-none" id="alertDuplicate"><i class="fas fa-ban mr-2"></i><strong>Data Duplikat!</strong> Karyawan ini sudah memiliki data untuk periode ini.</div>
                            
                            <!-- Alert preview -->
                            <div class="alert alert-info d-none" id="alertPreview"><i class="fas fa-check-circle mr-2"></i><span id="previewMessage"></span></div>
                        </div>
                        
                        <div class="card-footer bg-light">
                            <button type="submit" class="btn btn-success btn-lg" id="btnSubmit" disabled><i class="fas fa-save mr-2"></i> Simpan Data</button>
                            <a href="<?= base_url('uang_bersih_alat') ?>" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Kembali</a>
                        </div>
                    </form>
                    
                    <?php elseif ($selected_lapak && empty($karyawan_list)): ?>
                    <!-- No Karyawan -->
                    <div class="card-body">
                        <div class="alert alert-warning"><i class="fas fa-exclamation-triangle mr-2"></i><strong>Tidak ada karyawan</strong> yang ditugaskan di lapak ini. <a href="<?= base_url('lapak/penugasan') ?>" class="alert-link">Tambah penugasan?</a></div>
                    </div>
                    <div class="card-footer bg-light"><a href="<?= base_url('uang_bersih_alat') ?>" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Kembali</a></div>
                    
                    <?php else: ?>
                    <!-- Belum pilih lapak -->
                    <div class="card-body">
                        <div class="alert alert-info"><i class="fas fa-info-circle mr-2"></i>Pilih <strong>Lapak</strong> terlebih dahulu untuk melihat daftar karyawan.</div>
                    </div>
                    <div class="card-footer bg-light"><a href="<?= base_url('uang_bersih_alat') ?>" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Kembali</a></div>
                    <?php endif; ?>
                    
                </div>
                
            </div>
            
            <!-- Sidebar -->
            <div class="col-lg-4">
                
                <!-- Info Card -->
                <div class="card card-info">
                    <div class="card-header"><h3 class="card-title"><i class="fas fa-info-circle mr-2"></i> Informasi</h3></div>
                    <div class="card-body">
                        <p class="mb-3"><strong>Uang Bersih Alat</strong> adalah tunjangan untuk karyawan yang bertugas di lapak.</p>
                        <hr>
                        <h6><i class="fas fa-cog mr-2 text-primary"></i> Pengaturan</h6>
                        <table class="table table-sm table-borderless mb-0">
                            <tr><td>Nominal Default</td><td><strong class="text-success">Rp <?= number_format($nominal_default, 0, ',', '.') ?></strong></td></tr>
                            <tr><td>Periode</td><td><strong>Per Bulan</strong></td></tr>
                        </table>
                        <hr>
                        <div class="callout callout-warning mb-0">
                            <h6><i class="fas fa-exclamation-triangle mr-1"></i> Penting</h6>
                            <small>Karyawan hanya bisa ditambahkan jika sudah ada <strong>penugasan aktif</strong> di lapak tersebut.</small>
                        </div>
                    </div>
                </div>
                
                <!-- Karyawan di Lapak -->
                <?php if ($selected_lapak && !empty($karyawan_list)): ?>
                <div class="card card-warning">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-users mr-2"></i> Karyawan di Lapak</h3>
                        <div class="card-tools"><span class="badge badge-light"><?= count($karyawan_list) ?></span></div>
                    </div>
                    <div class="card-body p-0" style="max-height: 350px; overflow-y: auto;">
                        <ul class="list-group list-group-flush">
                            <?php foreach($karyawan_list as $k): ?>
                            <?php $is_existing = isset($k->already_exists) && $k->already_exists; ?>
                            <li class="list-group-item d-flex justify-content-between align-items-center py-2">
                                <div>
                                    <strong><?= htmlspecialchars($k->nama_lengkap) ?></strong>
                                    <?php if ($is_existing): ?><span class="badge badge-warning badge-sm">Sudah ada</span><?php endif; ?>
                                    <br><small class="text-muted"><?= htmlspecialchars($k->nik) ?></small>
                                </div>
                                <?php if (!$is_existing): ?>
                                <button type="button" class="btn btn-sm btn-outline-primary btn-pilih-karyawan" data-id="<?= $k->karyawan_id ?>"><i class="fas fa-check"></i></button>
                                <?php else: ?>
                                <span class="badge badge-secondary">✓</span>
                                <?php endif; ?>
                            </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
                <?php endif; ?>
                
                <!-- Quick Actions -->
                <div class="card">
                    <div class="card-header bg-gradient-secondary"><h3 class="card-title"><i class="fas fa-bolt mr-2"></i> Aksi Cepat</h3></div>
                    <div class="card-body p-0">
                        <a href="<?= base_url('uang_bersih_alat') ?>" class="btn btn-block btn-outline-primary text-left rounded-0 border-0 border-bottom"><i class="fas fa-list mr-2"></i> Lihat Semua Data</a>
                        <a href="<?= base_url('uang_bersih_alat/add_batch') ?>" class="btn btn-block btn-outline-warning text-left rounded-0 border-0 border-bottom"><i class="fas fa-users mr-2"></i> Tambah Batch</a>
                        <a href="<?= base_url('lapak/penugasan') ?>" class="btn btn-block btn-outline-info text-left rounded-0 border-0"><i class="fas fa-user-tag mr-2"></i> Kelola Penugasan</a>
                    </div>
                </div>
                
            </div>
        </div>
        
    </div>
</section>

<!-- JavaScript Configuration -->
<script>
var UBA_ADD_CONFIG = {
    baseUrl: <?= json_encode(base_url()) ?>,
    nominalDefault: <?= json_encode($nominal_default) ?>
};

if (typeof setUBAAddConfig === 'function') {
    setUBAAddConfig(UBA_ADD_CONFIG);
}
</script>

<!-- External JavaScript -->
<script src="<?= base_url('assets/js/custom/uang_bersih_alat/add.js') ?>"></script>