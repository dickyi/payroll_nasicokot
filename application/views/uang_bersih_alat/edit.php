<?php 
/**
 * View: Edit Uang Bersih Alat
 * 
 * @version 2.2 - Fixed dropdown selected state
 * @update  26 Desember 2025
 * 
 * Form untuk mengedit data uang bersih alat yang sudah ada
 * FIX: Dropdown Lapak dan Karyawan sekarang ter-select otomatis
 */
defined('BASEPATH') OR exit('No direct script access allowed'); 

// Initialize variables with safe defaults
$uba = isset($uba) ? $uba : null;
$lapak_list = isset($lapak_list) ? $lapak_list : [];
$karyawan_list = isset($karyawan_list) ? $karyawan_list : [];
$nominal_default = isset($nominal_default) ? $nominal_default : 40000;

$nama_bulan_arr = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

// Safe data access - CAST TO INT untuk perbandingan yang konsisten
$current_lapak = ($uba && isset($uba->lapak_id)) ? (int)$uba->lapak_id : 0;
$current_karyawan = ($uba && isset($uba->karyawan_id)) ? (int)$uba->karyawan_id : 0;
$current_bulan = ($uba && isset($uba->bulan)) ? (int)$uba->bulan : (int)date('m');
$current_tahun = ($uba && isset($uba->tahun)) ? (int)$uba->tahun : (int)date('Y');
$current_jumlah = ($uba && isset($uba->jumlah)) ? $uba->jumlah : $nominal_default;
$current_keterangan = ($uba && isset($uba->keterangan)) ? $uba->keterangan : '';
$uba_id = ($uba && isset($uba->id)) ? (int)$uba->id : 0;

// Jika $uba tidak ada, tampilkan error
if (!$uba || !$uba_id) {
    echo '<div class="alert alert-danger m-3">Data tidak ditemukan!</div>';
    echo '<a href="' . base_url('uang_bersih_alat') . '" class="btn btn-secondary m-3">Kembali</a>';
    return;
}

// Debug info (hapus setelah fix)
// echo "<!-- DEBUG: current_lapak={$current_lapak}, current_karyawan={$current_karyawan} -->";
?>

<!-- External CSS -->
<link rel="stylesheet" href="<?= base_url('assets/css/custom/uang_bersih_alat/edit.css') ?>">

<!-- Content Header -->
<section class="content-header">
    <div class="container-fluid">
        <div class="row mb-2">
            <div class="col-sm-6">
                <h1><i class="fas fa-edit"></i> Edit Uang Bersih Alat</h1>
            </div>
            <div class="col-sm-6">
                <ol class="breadcrumb float-sm-right">
                    <li class="breadcrumb-item"><a href="<?= base_url('dashboard') ?>">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="<?= base_url('uang_bersih_alat') ?>">Uang Bersih Alat</a></li>
                    <li class="breadcrumb-item active">Edit</li>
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
                <div class="card card-warning card-outline">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-edit mr-2"></i> Form Edit Uang Bersih Alat</h3>
                    </div>
                    
                    <form action="<?= base_url('uang_bersih_alat/edit/' . $uba_id) ?>" method="post" id="formEdit">
                        <?= form_hidden($this->security->get_csrf_token_name(), $this->security->get_csrf_hash()) ?>
                        
                        <div class="card-body">
                            
                            <!-- Periode -->
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="bulan"><i class="fas fa-calendar-alt mr-1"></i> Bulan <span class="text-danger">*</span></label>
                                        <select name="bulan" id="bulan" class="form-control" required>
                                            <?php for ($i = 1; $i <= 12; $i++): ?>
                                            <option value="<?= $i ?>" <?= ($current_bulan === $i) ? 'selected' : '' ?>><?= $nama_bulan_arr[$i] ?></option>
                                            <?php endfor; ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="tahun"><i class="fas fa-calendar mr-1"></i> Tahun <span class="text-danger">*</span></label>
                                        <select name="tahun" id="tahun" class="form-control" required>
                                            <?php for ($i = date('Y') - 2; $i <= date('Y') + 1; $i++): ?>
                                            <option value="<?= $i ?>" <?= ($current_tahun === $i) ? 'selected' : '' ?>><?= $i ?></option>
                                            <?php endfor; ?>
                                        </select>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Lapak -->
                            <div class="form-group">
                                <label for="lapak_id"><i class="fas fa-store mr-1"></i> Lapak <span class="text-danger">*</span></label>
                                <select name="lapak_id" id="lapak_id" class="form-control select2" required>
                                    <option value="">-- Pilih Lapak --</option>
                                    <?php if (!empty($lapak_list) && is_array($lapak_list)): ?>
                                        <?php foreach ($lapak_list as $lapak): ?>
                                            <?php 
                                            // Handle both object and array format
                                            if (is_object($lapak)) {
                                                $lapak_id = isset($lapak->id) ? (int)$lapak->id : 0;
                                                $lapak_kode = isset($lapak->kode_lapak) ? $lapak->kode_lapak : '';
                                                $lapak_nama = isset($lapak->nama_lapak) ? $lapak->nama_lapak : '';
                                            } elseif (is_array($lapak)) {
                                                $lapak_id = isset($lapak['id']) ? (int)$lapak['id'] : 0;
                                                $lapak_kode = isset($lapak['kode_lapak']) ? $lapak['kode_lapak'] : '';
                                                $lapak_nama = isset($lapak['nama_lapak']) ? $lapak['nama_lapak'] : '';
                                            } else {
                                                continue;
                                            }
                                            
                                            if (empty($lapak_id)) continue;
                                            
                                            // Cek apakah ini lapak yang harus di-select
                                            $is_selected = ($current_lapak === $lapak_id);
                                            ?>
                                            <option value="<?= $lapak_id ?>" <?= $is_selected ? 'selected' : '' ?>>
                                                <?php if (!empty($lapak_kode)): ?>[<?= htmlspecialchars($lapak_kode) ?>] <?php endif; ?>
                                                <?= htmlspecialchars($lapak_nama) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </select>
                                <?php if (empty($lapak_list)): ?>
                                <small class="text-danger">Tidak ada data lapak tersedia</small>
                                <?php endif; ?>
                            </div>
                            
                            <!-- Karyawan -->
                            <div class="form-group">
                                <label for="karyawan_id"><i class="fas fa-user mr-1"></i> Karyawan <span class="text-danger">*</span></label>
                                <select name="karyawan_id" id="karyawan_id" class="form-control select2" required>
                                    <option value="">-- Pilih Karyawan --</option>
                                    <?php if (!empty($karyawan_list) && is_array($karyawan_list)): ?>
                                        <?php foreach ($karyawan_list as $karyawan): ?>
                                            <?php 
                                            // Handle both object and array format
                                            if (is_object($karyawan)) {
                                                $karyawan_id = isset($karyawan->id) ? (int)$karyawan->id : 0;
                                                $karyawan_nik = isset($karyawan->nik) ? $karyawan->nik : '';
                                                $karyawan_nama = isset($karyawan->nama_lengkap) ? $karyawan->nama_lengkap : '';
                                            } elseif (is_array($karyawan)) {
                                                $karyawan_id = isset($karyawan['id']) ? (int)$karyawan['id'] : 0;
                                                $karyawan_nik = isset($karyawan['nik']) ? $karyawan['nik'] : '';
                                                $karyawan_nama = isset($karyawan['nama_lengkap']) ? $karyawan['nama_lengkap'] : '';
                                            } else {
                                                continue;
                                            }
                                            
                                            if (empty($karyawan_id)) continue;
                                            
                                            // Cek apakah ini karyawan yang harus di-select
                                            $is_selected = ($current_karyawan === $karyawan_id);
                                            ?>
                                            <option value="<?= $karyawan_id ?>" <?= $is_selected ? 'selected' : '' ?>>
                                                <?php if (!empty($karyawan_nik)): ?>[<?= htmlspecialchars($karyawan_nik) ?>] <?php endif; ?>
                                                <?= htmlspecialchars($karyawan_nama) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </select>
                                <?php if (empty($karyawan_list)): ?>
                                <small class="text-danger">Tidak ada data karyawan tersedia</small>
                                <?php endif; ?>
                            </div>
                            
                            <!-- Jumlah/Nominal -->
                            <div class="form-group">
                                <label for="jumlah"><i class="fas fa-money-bill-wave mr-1"></i> Jumlah (Rp) <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <div class="input-group-prepend"><span class="input-group-text">Rp</span></div>
                                    <input type="number" name="jumlah" id="jumlah" class="form-control" value="<?= set_value('jumlah', $current_jumlah) ?>" min="0" step="1000" required>
                                </div>
                                <small class="text-muted">Nominal default: Rp <?= number_format($nominal_default, 0, ',', '.') ?></small>
                            </div>
                            
                            <!-- Quick Nominal Buttons -->
                            <div class="form-group">
                                <label>Pilih Cepat Nominal:</label>
                                <div class="btn-group d-flex flex-wrap" role="group">
                                    <button type="button" class="btn btn-outline-secondary btn-sm btn-nominal m-1" data-nominal="20000">20rb</button>
                                    <button type="button" class="btn btn-outline-secondary btn-sm btn-nominal m-1" data-nominal="30000">30rb</button>
                                    <button type="button" class="btn btn-outline-primary btn-sm btn-nominal m-1" data-nominal="40000">40rb</button>
                                    <button type="button" class="btn btn-outline-secondary btn-sm btn-nominal m-1" data-nominal="50000">50rb</button>
                                    <button type="button" class="btn btn-outline-secondary btn-sm btn-nominal m-1" data-nominal="100000">100rb</button>
                                </div>
                            </div>
                            
                            <!-- Keterangan -->
                            <div class="form-group">
                                <label for="keterangan"><i class="fas fa-sticky-note mr-1"></i> Keterangan</label>
                                <textarea name="keterangan" id="keterangan" class="form-control" rows="3" placeholder="Keterangan tambahan (opsional)"><?= set_value('keterangan', $current_keterangan) ?></textarea>
                            </div>
                            
                        </div>
                        
                        <div class="card-footer">
                            <div class="row">
                                <div class="col-6"><a href="<?= base_url('uang_bersih_alat?bulan=' . $current_bulan . '&tahun=' . $current_tahun) ?>" class="btn btn-default btn-block"><i class="fas fa-arrow-left mr-1"></i> Kembali</a></div>
                                <div class="col-6"><button type="submit" class="btn btn-warning btn-block"><i class="fas fa-save mr-1"></i> Simpan Perubahan</button></div>
                            </div>
                        </div>
                    </form>
                </div>
                
            </div>
            
            <!-- Sidebar Info -->
            <div class="col-lg-4">
                
                <!-- Info Data Saat Ini -->
                <div class="card card-info card-outline">
                    <div class="card-header"><h3 class="card-title"><i class="fas fa-info-circle mr-2"></i> Data Saat Ini</h3></div>
                    <div class="card-body p-0">
                        <table class="table table-sm table-striped mb-0">
                            <tr>
                                <td><i class="fas fa-hashtag mr-1"></i> ID</td>
                                <td><strong>#<?= $uba_id ?></strong></td>
                            </tr>
                            <tr>
                                <td><i class="fas fa-store mr-1"></i> Lapak</td>
                                <td>
                                    <?php if (isset($uba->kode_lapak) && !empty($uba->kode_lapak)): ?>
                                    <span class="badge badge-info"><?= htmlspecialchars($uba->kode_lapak) ?></span>
                                    <?php endif; ?>
                                    <?= isset($uba->nama_lapak) ? htmlspecialchars($uba->nama_lapak) : '-' ?>
                                </td>
                            </tr>
                            <tr>
                                <td><i class="fas fa-user mr-1"></i> Karyawan</td>
                                <td>
                                    <?php if (isset($uba->nik) && !empty($uba->nik)): ?>
                                    <span class="badge badge-secondary"><?= htmlspecialchars($uba->nik) ?></span>
                                    <?php endif; ?>
                                    <?= isset($uba->nama_karyawan) ? htmlspecialchars($uba->nama_karyawan) : (isset($uba->nama_lengkap) ? htmlspecialchars($uba->nama_lengkap) : '-') ?>
                                </td>
                            </tr>
                            <tr>
                                <td><i class="fas fa-calendar mr-1"></i> Periode</td>
                                <td><strong><?= $nama_bulan_arr[$current_bulan] ?> <?= $current_tahun ?></strong></td>
                            </tr>
                            <tr>
                                <td><i class="fas fa-money-bill mr-1"></i> Jumlah</td>
                                <td class="text-success"><strong>Rp <?= number_format($current_jumlah, 0, ',', '.') ?></strong></td>
                            </tr>
                            <?php if (!empty($current_keterangan)): ?>
                            <tr>
                                <td><i class="fas fa-sticky-note mr-1"></i> Keterangan</td>
                                <td><em><?= htmlspecialchars($current_keterangan) ?></em></td>
                            </tr>
                            <?php endif; ?>
                            <tr>
                                <td><i class="fas fa-clock mr-1"></i> Dibuat</td>
                                <td><small><?= isset($uba->created_at) ? date('d/m/Y H:i', strtotime($uba->created_at)) : '-' ?></small></td>
                            </tr>
                            <?php if (isset($uba->updated_at) && !empty($uba->updated_at)): ?>
                            <tr>
                                <td><i class="fas fa-edit mr-1"></i> Terakhir Diubah</td>
                                <td><small><?= date('d/m/Y H:i', strtotime($uba->updated_at)) ?></small></td>
                            </tr>
                            <?php endif; ?>
                        </table>
                    </div>
                </div>
                
                <!-- Tips -->
                <div class="card card-secondary card-outline">
                    <div class="card-header"><h3 class="card-title"><i class="fas fa-lightbulb mr-2"></i> Tips</h3></div>
                    <div class="card-body">
                        <ul class="pl-3 mb-0">
                            <li class="mb-2"><small>Perubahan lapak/karyawan/periode akan dicek apakah sudah ada data duplikat.</small></li>
                            <li class="mb-2"><small>Gunakan tombol "Pilih Cepat Nominal" untuk mempercepat input.</small></li>
                            <li class="mb-2"><small>Pastikan kombinasi <strong>Lapak + Karyawan + Periode</strong> tidak sama dengan data lain.</small></li>
                        </ul>
                    </div>
                </div>
                
                <!-- Actions -->
                <div class="card card-danger card-outline">
                    <div class="card-header"><h3 class="card-title"><i class="fas fa-cog mr-2"></i> Aksi Lainnya</h3></div>
                    <div class="card-body">
                        <a href="<?= base_url('uang_bersih_alat/detail/' . $uba_id) ?>" class="btn btn-info btn-block btn-sm mb-2"><i class="fas fa-eye mr-1"></i> Lihat Detail</a>
                        <button type="button" class="btn btn-danger btn-block btn-sm" onclick="confirmDelete(<?= $uba_id ?>)"><i class="fas fa-trash mr-1"></i> Hapus Data Ini</button>
                    </div>
                </div>
                
            </div>
        </div>
        
    </div>
</section>

<!-- Delete Form (Hidden) -->
<form id="deleteForm" action="<?= base_url('uang_bersih_alat/delete/' . $uba_id) ?>" method="post" style="display:none;">
    <?= form_hidden($this->security->get_csrf_token_name(), $this->security->get_csrf_hash()) ?>
</form>

<!-- JavaScript Configuration -->
<script>
var UBA_EDIT_CONFIG = {
    baseUrl: <?= json_encode(base_url()) ?>,
    ubaId: <?= json_encode($uba_id) ?>,
    deleteUrl: <?= json_encode(base_url('uang_bersih_alat/delete/' . $uba_id)) ?>,
    currentLapak: <?= json_encode($current_lapak) ?>,
    currentKaryawan: <?= json_encode($current_karyawan) ?>
};
</script>

<!-- External JavaScript -->
<script src="<?= base_url('assets/js/custom/uang_bersih_alat/edit.js') ?>"></script>

<!-- Inline Script untuk Set Select2 Value -->
<script>
(function() {
    function initEditPage() {
        if (typeof jQuery === 'undefined') {
            setTimeout(initEditPage, 100);
            return;
        }
        
        jQuery(document).ready(function($) {
            // Initialize Select2
            if ($.fn.select2) {
                $('.select2').select2({
                    theme: 'bootstrap4',
                    width: '100%'
                });
                
                // Set nilai awal untuk Select2
                var currentLapak = <?= json_encode($current_lapak) ?>;
                var currentKaryawan = <?= json_encode($current_karyawan) ?>;
                
                console.log('Setting Select2 values - Lapak:', currentLapak, 'Karyawan:', currentKaryawan);
                
                // Trigger Select2 untuk update display
                if (currentLapak) {
                    $('#lapak_id').val(currentLapak).trigger('change');
                }
                
                if (currentKaryawan) {
                    $('#karyawan_id').val(currentKaryawan).trigger('change');
                }
            }
            
            // Quick nominal buttons
            $('.btn-nominal').on('click', function() {
                var nominal = $(this).data('nominal');
                $('#jumlah').val(nominal);
                
                $('.btn-nominal').removeClass('active btn-primary').addClass('btn-outline-secondary');
                $(this).removeClass('btn-outline-secondary').addClass('active btn-primary');
            });
            
            // Highlight current nominal
            var currentNominal = parseInt($('#jumlah').val()) || 0;
            $('.btn-nominal').each(function() {
                if ($(this).data('nominal') === currentNominal) {
                    $(this).removeClass('btn-outline-secondary').addClass('active btn-primary');
                }
            });
            
            console.log('✓ Edit page initialized');
        });
    }
    
    initEditPage();
})();

// Confirm Delete
function confirmDelete(id) {
    if (typeof Swal !== 'undefined') {
        Swal.fire({
            title: 'Hapus Data?',
            text: 'Data yang dihapus tidak dapat dikembalikan!',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Ya, Hapus!',
            cancelButtonText: 'Batal'
        }).then(function(result) {
            if (result.isConfirmed) {
                document.getElementById('deleteForm').submit();
            }
        });
    } else {
        if (confirm('Hapus Data?\n\nData yang dihapus tidak dapat dikembalikan!')) {
            document.getElementById('deleteForm').submit();
        }
    }
}
</script>