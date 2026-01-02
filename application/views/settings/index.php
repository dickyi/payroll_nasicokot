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
                                <a href="<?= base_url('settings') ?>" class="nav-link active">
                                    <i class="fas fa-cog"></i> Pengaturan Umum
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="<?= base_url('settings/payroll') ?>" class="nav-link">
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
            </div>
            
            <!-- Form Settings -->
            <div class="col-md-9">
                <div class="card card-primary card-outline">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-building mr-1"></i> Pengaturan Perusahaan
                        </h3>
                    </div>
                    
                    <?= form_open_multipart('settings', ['id' => 'form-settings']) ?>
                        
                        <div class="card-body">
                            
                            <!-- Logo Perusahaan -->
                            <div class="form-group row">
                                <label class="col-sm-3 col-form-label">Logo Perusahaan</label>
                                <div class="col-sm-9">
                                    <div class="mb-2">
                                        <?php 
                                        $logo_file = isset($settings['company_logo']) ? $settings['company_logo'] : 'logo.png';
                                        $logo_path = base_url('uploads/company/' . $logo_file);
                                        if (!file_exists(FCPATH . 'uploads/company/' . $logo_file)) {
                                            $logo_path = base_url('assets/images/logo-default.png');
                                        }
                                        ?>
                                        <img src="<?= $logo_path ?>" alt="Logo" class="img-thumbnail" style="max-height: 150px;" id="preview-logo">
                                    </div>
                                    <div class="custom-file">
                                        <input type="file" class="custom-file-input" id="company_logo" name="company_logo" accept="image/jpeg,image/png">
                                        <label class="custom-file-label" for="company_logo">Pilih file logo...</label>
                                    </div>
                                    <small class="form-text text-muted">Format: JPG, PNG. Max: 2MB</small>
                                </div>
                            </div>
                            
                            <hr>
                            
                            <!-- Nama Perusahaan -->
                            <div class="form-group row">
                                <label class="col-sm-3 col-form-label">Nama Perusahaan <span class="text-danger">*</span></label>
                                <div class="col-sm-9">
                                    <input type="text" class="form-control" name="company_name" value="<?= isset($settings['company_name']) ? $settings['company_name'] : '' ?>" required>
                                </div>
                            </div>
                            
                            <!-- Alamat -->
                            <div class="form-group row">
                                <label class="col-sm-3 col-form-label">Alamat</label>
                                <div class="col-sm-9">
                                    <textarea class="form-control" name="company_address" rows="3"><?= isset($settings['company_address']) ? $settings['company_address'] : '' ?></textarea>
                                </div>
                            </div>
                            
                            <!-- Telepon -->
                            <div class="form-group row">
                                <label class="col-sm-3 col-form-label">Telepon <span class="text-danger">*</span></label>
                                <div class="col-sm-9">
                                    <input type="text" class="form-control" name="company_phone" value="<?= isset($settings['company_phone']) ? $settings['company_phone'] : '' ?>" required>
                                </div>
                            </div>
                            
                            <!-- Email -->
                            <div class="form-group row">
                                <label class="col-sm-3 col-form-label">Email <span class="text-danger">*</span></label>
                                <div class="col-sm-9">
                                    <input type="email" class="form-control" name="company_email" value="<?= isset($settings['company_email']) ? $settings['company_email'] : '' ?>" required>
                                </div>
                            </div>
                            
                            <hr>
                            <h5 class="mb-3"><i class="fas fa-calculator mr-1"></i> Pengaturan Penggajian</h5>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <!-- Hari Kerja per Bulan -->
                                    <div class="form-group">
                                        <label>Hari Kerja per Bulan <span class="text-danger">*</span></label>
                                        <input type="number" class="form-control" name="hari_kerja_per_bulan" value="<?= isset($settings['hari_kerja_per_bulan']) ? $settings['hari_kerja_per_bulan'] : 30 ?>" min="1" max="31" required>
                                        <small class="form-text text-muted">Jumlah hari kerja standar dalam 1 bulan</small>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <!-- Tanggal Gajian -->
                                    <div class="form-group">
                                        <label>Tanggal Gajian <span class="text-danger">*</span></label>
                                        <input type="number" class="form-control" name="tanggal_gajian" value="<?= isset($settings['tanggal_gajian']) ? $settings['tanggal_gajian'] : 25 ?>" min="1" max="31" required>
                                        <small class="form-text text-muted">Tanggal pembayaran gaji setiap bulan</small>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <!-- Libur Wajib per Bulan -->
                                    <div class="form-group">
                                        <label>Libur Wajib per Bulan <span class="text-danger">*</span></label>
                                        <input type="number" class="form-control" name="libur_wajib_per_bulan" value="<?= isset($settings['libur_wajib_per_bulan']) ? $settings['libur_wajib_per_bulan'] : 2 ?>" min="0" max="10" required>
                                        <small class="form-text text-muted">Jumlah hari libur wajib yang tetap digaji</small>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <!-- Jatah Libur per Bulan -->
                                    <div class="form-group">
                                        <label>Jatah Libur per Bulan <span class="text-danger">*</span></label>
                                        <input type="number" class="form-control" name="jatah_libur_per_bulan" value="<?= isset($settings['jatah_libur_per_bulan']) ? $settings['jatah_libur_per_bulan'] : 2 ?>" min="0" max="10" required>
                                        <small class="form-text text-muted">Jatah libur karyawan per bulan</small>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <!-- Bonus Tidak Libur per Hari -->
                                    <div class="form-group">
                                        <label>Bonus Tidak Libur per Hari <span class="text-danger">*</span></label>
                                        <div class="input-group">
                                            <div class="input-group-prepend">
                                                <span class="input-group-text">Rp</span>
                                            </div>
                                            <input type="number" class="form-control" name="bonus_tidak_libur_per_hari" value="<?= isset($settings['bonus_tidak_libur_per_hari']) ? $settings['bonus_tidak_libur_per_hari'] : 25000 ?>" min="0" required>
                                        </div>
                                        <small class="form-text text-muted">Bonus jika tidak menggunakan jatah libur</small>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <!-- Potongan Libur per Hari -->
                                    <div class="form-group">
                                        <label>Potongan Libur per Hari <span class="text-danger">*</span></label>
                                        <div class="input-group">
                                            <div class="input-group-prepend">
                                                <span class="input-group-text">Rp</span>
                                            </div>
                                            <input type="number" class="form-control" name="potongan_libur_per_hari" value="<?= isset($settings['potongan_libur_per_hari']) ? $settings['potongan_libur_per_hari'] : 25000 ?>" min="0" required>
                                        </div>
                                        <small class="form-text text-muted">Potongan jika melebihi jatah libur</small>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <!-- Uang Bersih Alat per Lapak -->
                                    <div class="form-group">
                                        <label>Uang Bersih Alat per Lapak <span class="text-danger">*</span></label>
                                        <div class="input-group">
                                            <div class="input-group-prepend">
                                                <span class="input-group-text">Rp</span>
                                            </div>
                                            <input type="number" class="form-control" name="uang_bersih_alat_per_lapak" value="<?= isset($settings['uang_bersih_alat_per_lapak']) ? $settings['uang_bersih_alat_per_lapak'] : 40000 ?>" min="0" required>
                                        </div>
                                        <small class="form-text text-muted">Uang kebersihan alat per lapak</small>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <!-- Max Karyawan per Lapak -->
                                    <div class="form-group">
                                        <label>Max Karyawan per Lapak <span class="text-danger">*</span></label>
                                        <input type="number" class="form-control" name="max_karyawan_per_lapak" value="<?= isset($settings['max_karyawan_per_lapak']) ? $settings['max_karyawan_per_lapak'] : 2 ?>" min="1" max="10" required>
                                        <small class="form-text text-muted">Jumlah maksimal karyawan per lapak</small>
                                    </div>
                                </div>
                            </div>
                            
                        </div>
                        
                        <div class="card-footer">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save mr-1"></i> Simpan Pengaturan
                            </button>
                            <a href="<?= base_url('dashboard') ?>" class="btn btn-default">
                                <i class="fas fa-times mr-1"></i> Batal
                            </a>
                        </div>
                        
                    <?= form_close() ?>
                    
                </div>
            </div>
            
        </div>
        
    </div>
</section>

<!-- Script -->
<script>
$(document).ready(function() {
    
    // Custom file input label + preview
    $('#company_logo').on('change', function() {
        let fileName = $(this).val().split('\\').pop();
        $(this).next('.custom-file-label').html(fileName);
        
        // Preview image
        if (this.files && this.files[0]) {
            let reader = new FileReader();
            reader.onload = function(e) {
                $('#preview-logo').attr('src', e.target.result);
            }
            reader.readAsDataURL(this.files[0]);
        }
    });
    
    // Format currency input
    $('input[name="bonus_tidak_libur_per_hari"], input[name="potongan_libur_per_hari"], input[name="uang_bersih_alat_per_lapak"]').on('input', function() {
        // Remove non-numeric characters except for the value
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