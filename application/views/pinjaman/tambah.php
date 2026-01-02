<!-- 
/**
 * View: Tambah Pinjaman Karyawan
 * File: application/views/pinjaman/tambah.php
 * 
 * @version 2.0 - External CSS & JS
 * @update  26 Desember 2025
 * 
 * Data dari Controller:
 * - $karyawan_dropdown : array - List karyawan untuk dropdown
 * - $bulan_list        : array - List bulan
 * - $tahun_list        : array - List tahun
 * - $page_title        : string - Judul halaman
 * - $page_icon         : string - Icon halaman
 * - $breadcrumb        : array - Breadcrumb
 */
-->

<!-- External CSS -->
<link rel="stylesheet" href="<?= base_url('assets/css/custom/pinjaman/tambah.css') ?>">

<!-- Content Header -->
<section class="content-header">
    <div class="container-fluid">
        <div class="row mb-2">
            <div class="col-sm-6">
                <h1><i class="<?= $page_icon ?? 'fas fa-plus-circle' ?> mr-2"></i><?= $page_title ?? 'Tambah Pinjaman' ?></h1>
            </div>
            <div class="col-sm-6">
                <ol class="breadcrumb float-sm-right">
                    <li class="breadcrumb-item"><a href="<?= base_url() ?>">Home</a></li>
                    <?php if(isset($breadcrumb) && is_array($breadcrumb)): ?>
                        <?php foreach($breadcrumb as $bc): ?>
                            <?php if(is_array($bc)): ?>
                                <li class="breadcrumb-item"><a href="<?= $bc['url'] ?>"><?= htmlspecialchars($bc['title']) ?></a></li>
                            <?php else: ?>
                                <li class="breadcrumb-item active"><?= htmlspecialchars($bc) ?></li>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </ol>
            </div>
        </div>
    </div>
</section>

<!-- Main content -->
<section class="content">
    <div class="container-fluid">
        
        <!-- Flash Messages -->
        <?php if($this->session->flashdata('error')): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            <i class="fas fa-exclamation-circle mr-1"></i>
            <?= $this->session->flashdata('error') ?>
        </div>
        <?php endif; ?>
        
        <?php if($this->session->flashdata('success')): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            <i class="fas fa-check-circle mr-1"></i>
            <?= $this->session->flashdata('success') ?>
        </div>
        <?php endif; ?>
        
        <div class="row">
            <!-- Form Tambah -->
            <div class="col-md-7">
                <div class="card card-primary">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-plus-circle mr-1"></i> Form Tambah Pinjaman</h3>
                    </div>
                    
                    <?= form_open('pinjaman/simpan', ['id' => 'form-pinjaman', 'class' => 'form-horizontal']) ?>
                        <div class="card-body">
                            
                            <!-- Pilih Karyawan -->
                            <div class="form-group">
                                <label for="karyawan_id">Karyawan <span class="text-danger">*</span></label>
                                <select name="karyawan_id" id="karyawan_id" class="form-control select2" required style="width: 100%;">
                                    <option value="">-- Pilih Karyawan --</option>
                                    <?php if(isset($karyawan_dropdown) && !empty($karyawan_dropdown)): ?>
                                        <?php foreach($karyawan_dropdown as $k): ?>
                                        <option value="<?= $k->id ?>" <?= set_select('karyawan_id', $k->id) ?>><?= htmlspecialchars($k->nik) ?> - <?= htmlspecialchars($k->nama_lengkap) ?> (<?= htmlspecialchars($k->nama_divisi ?? '-') ?>)</option>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </select>
                                <?= form_error('karyawan_id', '<small class="text-danger">', '</small>') ?>
                            </div>
                            
                            <!-- Info Karyawan -->
                            <div id="info-karyawan" class="alert alert-info" style="display: none;">
                                <div class="row">
                                    <div class="col-md-6">
                                        <strong>Nama:</strong> <span id="info-nama">-</span><br>
                                        <strong>Divisi:</strong> <span id="info-divisi">-</span><br>
                                        <strong>Lapak:</strong> <span id="info-lapak">-</span>
                                    </div>
                                    <div class="col-md-6">
                                        <strong>Pinjaman Aktif:</strong> <span id="info-pinjaman-aktif" class="badge badge-warning">0</span><br>
                                        <strong>Total Hutang:</strong> <span id="info-total-hutang" class="text-danger">Rp 0</span>
                                    </div>
                                </div>
                            </div>
                            
                            <hr>
                            
                            <!-- Tanggal Pinjam -->
                            <div class="form-group">
                                <label for="tanggal_pinjam">Tanggal Pinjam</label>
                                <input type="date" name="tanggal_pinjam" id="tanggal_pinjam" class="form-control" value="<?= set_value('tanggal_pinjam', date('Y-m-d')) ?>">
                            </div>
                            
                            <!-- Jumlah Pinjaman -->
                            <div class="form-group">
                                <label for="jumlah_pinjaman">Jumlah Pinjaman <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <div class="input-group-prepend">
                                        <span class="input-group-text">Rp</span>
                                    </div>
                                    <input type="text" name="jumlah_pinjaman" id="jumlah_pinjaman" class="form-control" 
                                           placeholder="Contoh: 500000" value="<?= set_value('jumlah_pinjaman', '') ?>"
                                           autocomplete="off" required inputmode="numeric" pattern="[0-9]*">
                                </div>
                                <small class="form-text text-muted">Masukkan angka saja tanpa titik atau koma</small>
                                <?= form_error('jumlah_pinjaman', '<small class="text-danger d-block">', '</small>') ?>
                            </div>
                            
                            <!-- Keperluan -->
                            <div class="form-group">
                                <label for="keperluan">Keperluan</label>
                                <input type="text" name="keperluan" id="keperluan" class="form-control" 
                                       placeholder="Contoh: Beli HP, Biaya sekolah, dll" value="<?= set_value('keperluan', '') ?>">
                            </div>
                            
                            <hr>
                            
                            <!-- Jumlah Cicilan -->
                            <div class="row">
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="jumlah_cicilan">Cicil Berapa Bulan <span class="text-danger">*</span></label>
                                        <select name="jumlah_cicilan" id="jumlah_cicilan" class="form-control" required>
                                            <option value="">-- Pilih --</option>
                                            <?php for($i = 1; $i <= 12; $i++): ?>
                                            <option value="<?= $i ?>" <?= set_select('jumlah_cicilan', $i) ?>><?= $i ?> bulan</option>
                                            <?php endfor; ?>
                                        </select>
                                        <?= form_error('jumlah_cicilan', '<small class="text-danger">', '</small>') ?>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="bulan_mulai_potong">Mulai Potong Bulan <span class="text-danger">*</span></label>
                                        <select name="bulan_mulai_potong" id="bulan_mulai_potong" class="form-control" required>
                                            <?php if(isset($bulan_list) && !empty($bulan_list)): ?>
                                                <?php foreach($bulan_list as $key => $nama): ?>
                                                <option value="<?= $key ?>" <?= set_select('bulan_mulai_potong', $key, ($key == date('n'))) ?>><?= htmlspecialchars($nama) ?></option>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
                                        </select>
                                        <?= form_error('bulan_mulai_potong', '<small class="text-danger">', '</small>') ?>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="tahun_mulai_potong">Tahun <span class="text-danger">*</span></label>
                                        <select name="tahun_mulai_potong" id="tahun_mulai_potong" class="form-control" required>
                                            <?php if(isset($tahun_list) && !empty($tahun_list)): ?>
                                                <?php foreach($tahun_list as $tahun): ?>
                                                <option value="<?= $tahun ?>" <?= set_select('tahun_mulai_potong', $tahun, ($tahun == date('Y'))) ?>><?= $tahun ?></option>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
                                        </select>
                                        <?= form_error('tahun_mulai_potong', '<small class="text-danger">', '</small>') ?>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Info Cicilan per Bulan -->
                            <div class="alert alert-success" id="info-cicilan" style="display: none;">
                                <div class="row">
                                    <div class="col-md-6">
                                        <i class="fas fa-calculator mr-1"></i>
                                        <strong>Cicilan per Bulan:</strong>
                                        <span id="cicilan-per-bulan" class="h5 ml-2">Rp 0</span>
                                    </div>
                                    <div class="col-md-6 text-right">
                                        <button type="button" class="btn btn-sm btn-outline-primary" id="btn-preview">
                                            <i class="fas fa-eye mr-1"></i> Lihat Preview Cicilan
                                        </button>
                                    </div>
                                </div>
                            </div>
                            
                        </div>
                        <div class="card-footer">
                            <button type="submit" class="btn btn-primary" id="btn-submit">
                                <i class="fas fa-save mr-1"></i> Simpan Pinjaman
                            </button>
                            <a href="<?= base_url('pinjaman') ?>" class="btn btn-secondary">
                                <i class="fas fa-arrow-left mr-1"></i> Kembali
                            </a>
                        </div>
                    <?= form_close() ?>
                </div>
            </div>
            
            <!-- Preview Cicilan -->
            <div class="col-md-5">
                <div class="card card-outline card-info">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-list-ol mr-1"></i> Preview Jadwal Cicilan</h3>
                    </div>
                    <div class="card-body" id="preview-container">
                        <div class="text-center text-muted py-4">
                            <i class="fas fa-info-circle fa-3x mb-3"></i>
                            <p>Isi form di samping untuk melihat preview cicilan</p>
                        </div>
                    </div>
                </div>
                
                <!-- Info Penting -->
                <div class="card card-outline card-warning">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-exclamation-triangle mr-1"></i> Informasi Penting</h3>
                    </div>
                    <div class="card-body">
                        <ul class="mb-0">
                            <li>Setelah disimpan, cicilan akan <strong>otomatis di-generate</strong> ke tabel potongan</li>
                            <li>Potongan akan muncul saat <strong>proses gaji</strong> bulan terkait</li>
                            <li>Pinjaman hanya bisa di-edit jika <strong>belum ada pembayaran</strong></li>
                            <li>Status akan otomatis <strong>LUNAS</strong> setelah semua cicilan terbayar</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
        
    </div>
</section>

<!-- Modal Preview -->
<div class="modal fade" id="modal-preview" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header bg-info">
                <h5 class="modal-title text-white"><i class="fas fa-calendar-alt mr-1"></i> Preview Jadwal Cicilan</h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body" id="modal-preview-body">
                <!-- Content loaded via AJAX -->
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- JavaScript Configuration - MUST BE BEFORE external JS -->
<script>
// Global config untuk diakses oleh tambah.js
var PINJAMAN_TAMBAH_CONFIG = {
    baseUrl: <?= json_encode(base_url()) ?>,
    csrfName: <?= json_encode($this->security->get_csrf_token_name()) ?>,
    csrfHash: <?= json_encode($this->security->get_csrf_hash()) ?>,
    ajaxGetKaryawanUrl: <?= json_encode(base_url('pinjaman/ajax_get_karyawan_info')) ?>,
    ajaxPreviewUrl: <?= json_encode(base_url('pinjaman/ajax_preview_cicilan')) ?>
};
console.log('PINJAMAN_TAMBAH_CONFIG loaded:', PINJAMAN_TAMBAH_CONFIG.csrfName);
</script>

<!-- External JavaScript - AFTER config -->
<script src="<?= base_url('assets/js/custom/pinjaman/tambah.js') ?>"></script>