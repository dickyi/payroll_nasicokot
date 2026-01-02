<!-- Main content -->
<section class="content">
    <div class="container-fluid">
        
        <!-- Flash Message -->
        <?php if($this->session->flashdata('success')): ?>
        <div class="alert alert-success alert-dismissible">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            <i class="fas fa-check-circle mr-1"></i> <?= $this->session->flashdata('success') ?>
        </div>
        <?php endif; ?>
        
        <?php if($this->session->flashdata('error')): ?>
        <div class="alert alert-danger alert-dismissible">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            <i class="fas fa-exclamation-circle mr-1"></i> <?= $this->session->flashdata('error') ?>
        </div>
        <?php endif; ?>
        
        <div class="row">
            
            <!-- Menu Sidebar -->
            <div class="col-md-3">
                <div class="card card-primary card-outline">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-list mr-1"></i> Menu Pengaturan
                        </h3>
                    </div>
                    <div class="card-body p-0">
                        <ul class="nav nav-pills flex-column">
                            <li class="nav-item">
                                <a href="<?= base_url('settings') ?>" class="nav-link">
                                    <i class="fas fa-cog"></i> Pengaturan Umum
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="<?= base_url('settings/payroll') ?>" class="nav-link active">
                                    <i class="fas fa-calculator"></i> Pengaturan Payroll
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="<?= base_url('settings/whatsapp') ?>" class="nav-link">
                                    <i class="fab fa-whatsapp"></i> Pengaturan WhatsApp
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="javascript:void(0)" onclick="clearCache()" class="nav-link">
                                    <i class="fas fa-broom"></i> Bersihkan Cache
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="<?= base_url('settings/backup') ?>" class="nav-link">
                                    <i class="fas fa-database"></i> Backup Database
                                </a>
                            </li>
                        </ul>
                    </div>
                </div>
                
                <!-- Info Card -->
                <div class="card card-info card-outline">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-info-circle mr-1"></i> Informasi
                        </h3>
                    </div>
                    <div class="card-body">
                        <p class="mb-2"><strong>Rumus Perhitungan:</strong></p>
                        <small class="text-muted">
                            <i class="fas fa-plus text-success"></i> <strong>Bonus:</strong><br>
                            Jika sisa libur > 0, bonus = sisa libur × bonus per hari
                        </small>
                        <hr class="my-2">
                        <small class="text-muted">
                            <i class="fas fa-minus text-danger"></i> <strong>Potongan:</strong><br>
                            Jika libur > jatah, potongan = kelebihan × potongan per hari
                        </small>
                    </div>
                </div>
            </div>
            
            <!-- Form Payroll Settings -->
            <div class="col-md-9">
                <div class="card card-primary card-outline">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-calculator mr-1"></i> Pengaturan Penggajian
                        </h3>
                    </div>
                    
                    <?= form_open('settings/payroll', ['id' => 'form-payroll']) ?>
                        
                        <div class="card-body">
                            
                            <!-- Pengaturan Waktu Kerja -->
                            <h5 class="mb-3">
                                <i class="fas fa-clock text-primary mr-1"></i> Pengaturan Waktu Kerja
                            </h5>
                            
                            <div class="row">
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label>Hari Kerja per Bulan <span class="text-danger">*</span></label>
                                        <div class="input-group">
                                            <input type="number" class="form-control" name="hari_kerja_per_bulan" value="<?= $payroll->hari_kerja_per_bulan ?>" min="1" max="31" required>
                                            <div class="input-group-append">
                                                <span class="input-group-text">hari</span>
                                            </div>
                                        </div>
                                        <small class="form-text text-muted">Jumlah hari kerja standar</small>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label>Libur Wajib per Bulan <span class="text-danger">*</span></label>
                                        <div class="input-group">
                                            <input type="number" class="form-control" name="libur_wajib_per_bulan" value="<?= $payroll->libur_wajib_per_bulan ?>" min="0" max="10" required>
                                            <div class="input-group-append">
                                                <span class="input-group-text">hari</span>
                                            </div>
                                        </div>
                                        <small class="form-text text-muted">Libur wajib yang tetap digaji</small>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label>Tanggal Gajian <span class="text-danger">*</span></label>
                                        <div class="input-group">
                                            <div class="input-group-prepend">
                                                <span class="input-group-text">Tgl</span>
                                            </div>
                                            <input type="number" class="form-control" name="tanggal_gajian" value="<?= $payroll->tanggal_gajian ?>" min="1" max="31" required>
                                        </div>
                                        <small class="form-text text-muted">Tanggal pembayaran gaji</small>
                                    </div>
                                </div>
                            </div>
                            
                            <hr>
                            
                            <!-- Pengaturan Libur & Bonus -->
                            <h5 class="mb-3">
                                <i class="fas fa-calendar-alt text-success mr-1"></i> Pengaturan Libur & Bonus
                            </h5>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Jatah Libur per Bulan <span class="text-danger">*</span></label>
                                        <div class="input-group">
                                            <input type="number" class="form-control" name="jatah_libur_per_bulan" value="<?= $payroll->jatah_libur_per_bulan ?>" min="0" max="10" required>
                                            <div class="input-group-append">
                                                <span class="input-group-text">hari</span>
                                            </div>
                                        </div>
                                        <small class="form-text text-muted">Jatah libur karyawan per bulan</small>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Bonus Tidak Libur per Hari <span class="text-danger">*</span></label>
                                        <div class="input-group">
                                            <div class="input-group-prepend">
                                                <span class="input-group-text">Rp</span>
                                            </div>
                                            <input type="number" class="form-control currency-input" name="bonus_tidak_libur_per_hari" value="<?= $payroll->bonus_tidak_libur_per_hari ?>" min="0" required>
                                        </div>
                                        <small class="form-text text-muted">Bonus jika tidak menggunakan jatah libur</small>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Potongan Libur per Hari <span class="text-danger">*</span></label>
                                        <div class="input-group">
                                            <div class="input-group-prepend">
                                                <span class="input-group-text">Rp</span>
                                            </div>
                                            <input type="number" class="form-control currency-input" name="potongan_libur_per_hari" value="<?= $payroll->potongan_libur_per_hari ?>" min="0" required>
                                        </div>
                                        <small class="form-text text-muted">Potongan jika melebihi jatah libur</small>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <!-- Simulasi -->
                                    <div class="callout callout-success py-2 mb-0">
                                        <small>
                                            <strong>Contoh:</strong> Jatah <?= $payroll->jatah_libur_per_bulan ?> hari, karyawan libur 1 hari<br>
                                            Sisa: <?= $payroll->jatah_libur_per_bulan - 1 ?> hari × Rp <?= number_format($payroll->bonus_tidak_libur_per_hari, 0, ',', '.') ?> = 
                                            <strong>Rp <?= number_format(($payroll->jatah_libur_per_bulan - 1) * $payroll->bonus_tidak_libur_per_hari, 0, ',', '.') ?></strong> bonus
                                        </small>
                                    </div>
                                </div>
                            </div>
                            
                            <hr>
                            
                            <!-- Pengaturan Lapak -->
                            <h5 class="mb-3">
                                <i class="fas fa-store text-warning mr-1"></i> Pengaturan Lapak
                            </h5>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Uang Bersih Alat per Lapak <span class="text-danger">*</span></label>
                                        <div class="input-group">
                                            <div class="input-group-prepend">
                                                <span class="input-group-text">Rp</span>
                                            </div>
                                            <input type="number" class="form-control currency-input" name="uang_bersih_alat_per_lapak" value="<?= $payroll->uang_bersih_alat_per_lapak ?>" min="0" required>
                                        </div>
                                        <small class="form-text text-muted">Uang kebersihan alat per lapak</small>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Max Karyawan per Lapak <span class="text-danger">*</span></label>
                                        <div class="input-group">
                                            <input type="number" class="form-control" name="max_karyawan_per_lapak" value="<?= $payroll->max_karyawan_per_lapak ?>" min="1" max="10" required>
                                            <div class="input-group-append">
                                                <span class="input-group-text">orang</span>
                                            </div>
                                        </div>
                                        <small class="form-text text-muted">Jumlah maksimal karyawan per lapak</small>
                                    </div>
                                </div>
                            </div>
                            
                        </div>
                        
                        <div class="card-footer">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save mr-1"></i> Simpan Pengaturan
                            </button>
                            <a href="<?= base_url('settings') ?>" class="btn btn-default">
                                <i class="fas fa-arrow-left mr-1"></i> Kembali
                            </a>
                        </div>
                        
                    <?= form_close() ?>
                    
                </div>
                
                <!-- Preview Card -->
                <div class="card card-secondary card-outline">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-eye mr-1"></i> Preview Pengaturan Saat Ini
                        </h3>
                    </div>
                    <div class="card-body p-0">
                        <table class="table table-striped mb-0">
                            <tbody>
                                <tr>
                                    <td width="40%"><i class="fas fa-calendar-check text-primary mr-1"></i> Hari Kerja per Bulan</td>
                                    <td><strong><?= $payroll->hari_kerja_per_bulan ?> hari</strong></td>
                                </tr>
                                <tr>
                                    <td><i class="fas fa-calendar-times text-secondary mr-1"></i> Libur Wajib per Bulan</td>
                                    <td><strong><?= $payroll->libur_wajib_per_bulan ?> hari</strong></td>
                                </tr>
                                <tr>
                                    <td><i class="fas fa-calendar-day text-info mr-1"></i> Tanggal Gajian</td>
                                    <td><strong>Tanggal <?= $payroll->tanggal_gajian ?></strong></td>
                                </tr>
                                <tr>
                                    <td><i class="fas fa-umbrella-beach text-success mr-1"></i> Jatah Libur per Bulan</td>
                                    <td><strong><?= $payroll->jatah_libur_per_bulan ?> hari</strong></td>
                                </tr>
                                <tr>
                                    <td><i class="fas fa-gift text-success mr-1"></i> Bonus Tidak Libur</td>
                                    <td><strong class="text-success">Rp <?= number_format($payroll->bonus_tidak_libur_per_hari, 0, ',', '.') ?>/hari</strong></td>
                                </tr>
                                <tr>
                                    <td><i class="fas fa-minus-circle text-danger mr-1"></i> Potongan Libur</td>
                                    <td><strong class="text-danger">Rp <?= number_format($payroll->potongan_libur_per_hari, 0, ',', '.') ?>/hari</strong></td>
                                </tr>
                                <tr>
                                    <td><i class="fas fa-broom text-warning mr-1"></i> Uang Bersih Alat</td>
                                    <td><strong>Rp <?= number_format($payroll->uang_bersih_alat_per_lapak, 0, ',', '.') ?>/lapak</strong></td>
                                </tr>
                                <tr>
                                    <td><i class="fas fa-users text-primary mr-1"></i> Max Karyawan per Lapak</td>
                                    <td><strong><?= $payroll->max_karyawan_per_lapak ?> orang</strong></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
                
            </div>
            
        </div>
        
    </div>
</section>

<!-- Script -->
<script>
$(document).ready(function() {
    
    // Format currency input (hanya angka)
    $('.currency-input').on('input', function() {
        let value = $(this).val().replace(/[^0-9]/g, '');
        $(this).val(value);
    });
    
});

// Clear Cache
function clearCache() {
    Swal.fire({
        title: 'Bersihkan Cache?',
        text: 'Apakah Anda yakin ingin membersihkan cache sistem?',
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#3085d6',
        cancelButtonColor: '#d33',
        confirmButtonText: 'Ya, Bersihkan!',
        cancelButtonText: 'Batal'
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href = '<?= base_url('settings/clear_cache') ?>';
        }
    });
}
</script>