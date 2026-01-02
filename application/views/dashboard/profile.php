<!-- 
    View: views/dashboard/profile.php
    Profile Page - Terintegrasi dengan Header Template
    FIXED: Photo paths corrected
-->

<!-- Load Custom Profile CSS -->
<link rel="stylesheet" href="<?= base_url('assets/css/custom/dashboard/profile.css'); ?>">

<!-- Custom Modal Style -->
<style>
/* Modal dengan backdrop transparan */
#modalKonfirmasi,
#modalError {
    background-color: rgba(0, 0, 0, 0.3);
}

#modalKonfirmasi .modal-content,
#modalError .modal-content {
    box-shadow: 0 10px 50px rgba(0, 0, 0, 0.3);
    border: none;
    border-radius: 10px;
}
</style>

<?php
// ============================================
// FIX: Define default photo URL once at the top
// ============================================
$default_foto = base_url('assets/adminlte/dist/img/user2-160x160.jpg');

// Get user photo URL dengan validasi
$user_foto_url = $default_foto; // Default
if (!empty($user->foto) && $user->foto != 'default.png' && $user->foto != 'null') {
    $foto_path = FCPATH . 'uploads/users/' . $user->foto;
    if (file_exists($foto_path) && is_file($foto_path)) {
        $user_foto_url = base_url('uploads/users/' . $user->foto);
    }
}
?>

<!-- Main Content -->
<section class="content">
    <div class="container-fluid">
        
        <!-- Page Header -->
        <div class="d-sm-flex align-items-center justify-content-between mb-4">
            <h1 class="h3 mb-0 text-gray-800">
                <i class="fas fa-user-edit"></i> <?= isset($page_title) ? $page_title : 'Profil Pengguna' ?>
            </h1>
            <a href="<?= site_url('dashboard') ?>" class="btn btn-secondary btn-sm">
                <i class="fas fa-arrow-left"></i> Kembali
            </a>
        </div>

        <!-- Flash Messages -->
        <?php if($this->session->flashdata('success')): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle"></i> <?= $this->session->flashdata('success') ?>
                <button type="button" class="close" data-dismiss="alert">
                    <span>&times;</span>
                </button>
            </div>
        <?php endif; ?>

        <?php if($this->session->flashdata('error')): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-triangle"></i> <?= $this->session->flashdata('error') ?>
                <button type="button" class="close" data-dismiss="alert">
                    <span>&times;</span>
                </button>
            </div>
        <?php endif; ?>
        
        <?php if($this->session->flashdata('warning')): ?>
            <div class="alert alert-warning alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-circle"></i> <?= $this->session->flashdata('warning') ?>
                <button type="button" class="close" data-dismiss="alert">
                    <span>&times;</span>
                </button>
            </div>
        <?php endif; ?>

        <!-- Form Edit Profil -->
        <div class="row">
            
            <!-- Sidebar Info -->
            <div class="col-lg-4 mb-4">
                <div class="card shadow">
                    <div class="card-header py-3 bg-info text-white">
                        <h6 class="m-0 font-weight-bold">
                            <i class="fas fa-info-circle"></i> Informasi Akun
                        </h6>
                    </div>
                    <div class="card-body text-center">
                        <!-- FIXED: Menggunakan $user_foto_url yang sudah divalidasi -->
                        <img src="<?= $user_foto_url ?>" 
                             alt="Foto Profil" 
                             class="img-fluid rounded-circle mb-3 profile-photo"
                             style="width: 150px; height: 150px; object-fit: cover;"
                             onerror="this.src='<?= $default_foto ?>'">
                        
                        <h5 class="font-weight-bold mb-1"><?= htmlspecialchars($user->nama_lengkap) ?></h5>
                        <p class="text-muted mb-2">@<?= htmlspecialchars($user->username) ?></p>
                        
                        <?php if($user->role == 'super_admin'): ?>
                            <span class="badge badge-danger badge-pill px-3 py-2 mb-3">
                                <i class="fas fa-user-shield"></i> Super Admin
                            </span>
                        <?php else: ?>
                            <span class="badge badge-primary badge-pill px-3 py-2 mb-3">
                                <i class="fas fa-user-tie"></i> Admin
                            </span>
                        <?php endif; ?>

                        <hr>

                        <div class="text-left">
                            <div class="info-item mb-2">
                                <i class="fas fa-envelope text-primary"></i> 
                                <strong>Email:</strong><br>
                                <span class="text-muted"><?= htmlspecialchars($user->email) ?></span>
                            </div>
                            <div class="info-item mb-2">
                                <i class="fas fa-phone text-success"></i> 
                                <strong>No HP:</strong><br>
                                <span class="text-muted"><?= htmlspecialchars($user->no_hp) ?></span>
                            </div>
                            <div class="info-item mb-2">
                                <i class="fas fa-calendar text-info"></i> 
                                <strong>Terdaftar:</strong><br>
                                <span class="text-muted"><?= date('d/m/Y H:i', strtotime($user->created_at)) ?></span>
                            </div>
                            <?php if($user->last_login): ?>
                            <div class="info-item mb-2">
                                <i class="fas fa-sign-in-alt text-warning"></i> 
                                <strong>Login Terakhir:</strong><br>
                                <span class="text-muted"><?= date('d/m/Y H:i', strtotime($user->last_login)) ?></span>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Form Column -->
            <div class="col-lg-8">
                <div class="card shadow mb-4">
                    <div class="card-header py-3 bg-primary text-white">
                        <h6 class="m-0 font-weight-bold">
                            <i class="fas fa-id-card"></i> Edit Informasi Profil
                        </h6>
                    </div>
                    <div class="card-body">
                        
                        <form action="<?= base_url('dashboard/profile') ?>" method="post" enctype="multipart/form-data" id="formProfile">
                            
                            <!-- CSRF Token -->
                            <input type="hidden" name="<?= $this->security->get_csrf_token_name() ?>" value="<?= $this->security->get_csrf_hash() ?>">
                        
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="username">
                                            <i class="fas fa-user text-muted"></i> Username 
                                            <span class="text-danger">*</span>
                                        </label>
                                        <input type="text" class="form-control" id="username" name="username" 
                                               value="<?= set_value('username', $user->username) ?>" 
                                               placeholder="Masukkan username"
                                               minlength="4" maxlength="50">
                                        <small class="form-text text-muted">Min. 4 karakter, hanya huruf dan angka</small>
                                    </div>
                                </div>
                                
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="nama_lengkap">
                                            <i class="fas fa-id-card text-muted"></i> Nama Lengkap 
                                            <span class="text-danger">*</span>
                                        </label>
                                        <input type="text" class="form-control" id="nama_lengkap" name="nama_lengkap" 
                                               value="<?= set_value('nama_lengkap', $user->nama_lengkap) ?>" 
                                               placeholder="Masukkan nama lengkap">
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="email">
                                            <i class="fas fa-envelope text-muted"></i> Email 
                                            <span class="text-danger">*</span>
                                        </label>
                                        <input type="email" class="form-control" id="email" name="email" 
                                               value="<?= set_value('email', $user->email) ?>" 
                                               placeholder="Masukkan email">
                                    </div>
                                </div>
                                
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="no_hp">
                                            <i class="fas fa-phone text-muted"></i> No HP 
                                            <span class="text-danger">*</span>
                                        </label>
                                        <input type="text" class="form-control" id="no_hp" name="no_hp" 
                                               value="<?= set_value('no_hp', $user->no_hp) ?>" 
                                               placeholder="Contoh: 081234567890">
                                    </div>
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="foto">
                                    <i class="fas fa-camera text-muted"></i> Foto Profil
                                </label>
                                <div class="custom-file">
                                    <input type="file" class="custom-file-input" id="foto" name="foto" 
                                           accept=".jpg,.jpeg,.png,.gif">
                                    <label class="custom-file-label" for="foto" id="fotoLabel">Pilih foto...</label>
                                </div>
                                <small class="form-text text-muted">Format: JPG, JPEG, PNG, GIF. Maksimal 30MB</small>
                                
                                <!-- Current Photo Preview -->
                                <?php if (!empty($user->foto) && $user->foto != 'default.png'): ?>
                                <div class="mt-2">
                                    <small class="text-muted">Foto saat ini:</small><br>
                                    <img src="<?= $user_foto_url ?>" 
                                         alt="Current Photo" 
                                         style="max-width: 80px; border-radius: 8px; border: 2px solid #ddd;"
                                         onerror="this.style.display='none'">
                                </div>
                                <?php endif; ?>
                                
                                <!-- New Photo Preview -->
                                <div id="previewContainer" style="display:none; margin-top:10px;">
                                    <small class="text-success">Foto baru:</small><br>
                                    <img id="previewImage" src="" alt="Preview" style="max-width:150px; border-radius:8px; border:2px solid #28a745;">
                                    <button type="button" class="btn btn-danger btn-sm ml-2" id="btnHapusPreview">
                                        <i class="fas fa-times"></i> Hapus
                                    </button>
                                </div>
                            </div>

                            <!-- Password Section -->
                            <div class="password-section" style="background:#f8f9fa; padding:20px; border-radius:8px; margin-top:20px;">
                                <h6 class="font-weight-bold text-primary mb-3">
                                    <i class="fas fa-key"></i> Ubah Password (Opsional)
                                </h6>
                                <p class="text-muted small mb-3">
                                    Kosongkan semua field password jika tidak ingin mengubah password
                                </p>

                                <div class="form-group">
                                    <label for="current_password">
                                        <i class="fas fa-lock text-muted"></i> Password Lama
                                    </label>
                                    <div class="input-group">
                                        <input type="password" class="form-control" id="current_password" 
                                               name="current_password" placeholder="Masukkan password lama">
                                        <div class="input-group-append">
                                            <button class="btn btn-outline-secondary btn-toggle-password" type="button" data-target="current_password">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                        </div>
                                    </div>
                                    <small class="form-text text-muted">Wajib diisi jika ingin mengubah password</small>
                                </div>

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="password">
                                                <i class="fas fa-lock text-muted"></i> Password Baru
                                            </label>
                                            <div class="input-group">
                                                <input type="password" class="form-control" id="password" 
                                                       name="password" placeholder="Masukkan password baru"
                                                       minlength="6">
                                                <div class="input-group-append">
                                                    <button class="btn btn-outline-secondary btn-toggle-password" type="button" data-target="password">
                                                        <i class="fas fa-eye"></i>
                                                    </button>
                                                </div>
                                            </div>
                                            <small class="form-text text-muted">Min. 6 karakter</small>
                                        </div>
                                    </div>
                                    
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="confirm_password">
                                                <i class="fas fa-lock text-muted"></i> Konfirmasi Password
                                            </label>
                                            <div class="input-group">
                                                <input type="password" class="form-control" id="confirm_password" 
                                                       name="confirm_password" placeholder="Ulangi password baru">
                                                <div class="input-group-append">
                                                    <button class="btn btn-outline-secondary btn-toggle-password" type="button" data-target="confirm_password">
                                                        <i class="fas fa-eye"></i>
                                                    </button>
                                                </div>
                                            </div>
                                            <div id="passwordMatch"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <hr class="my-4">

                            <div class="form-group mb-0">
                                <button type="button" class="btn btn-primary" id="btnSimpan">
                                    <i class="fas fa-save"></i> Simpan Perubahan
                                </button>
                                <a href="<?= site_url('dashboard') ?>" class="btn btn-secondary">
                                    <i class="fas fa-times"></i> Batal
                                </a>
                            </div>

                        </form>

                    </div>
                </div>
            </div>

        </div>

    </div>
</section>

<!-- Modal Konfirmasi Simpan -->
<div class="modal fade" id="modalKonfirmasi" tabindex="-1" role="dialog" aria-labelledby="modalKonfirmasiLabel" aria-hidden="true" data-backdrop="false">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="modalKonfirmasiLabel">
                    <i class="fas fa-question-circle"></i> Konfirmasi
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body text-center py-4">
                <i class="fas fa-save fa-3x text-primary mb-3"></i>
                <h5>Simpan Perubahan Profil?</h5>
                <p class="text-muted mb-0">Pastikan semua data yang Anda masukkan sudah benar.</p>
            </div>
            <div class="modal-footer justify-content-center">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">
                    <i class="fas fa-times"></i> Batal
                </button>
                <button type="button" class="btn btn-primary" id="btnKonfirmasiSimpan">
                    <i class="fas fa-check"></i> Ya, Simpan
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Error -->
<div class="modal fade" id="modalError" tabindex="-1" role="dialog" aria-labelledby="modalErrorLabel" aria-hidden="true" data-backdrop="false">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title" id="modalErrorLabel">
                    <i class="fas fa-exclamation-triangle"></i> Perhatian
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body text-center py-4">
                <i class="fas fa-times-circle fa-3x text-danger mb-3"></i>
                <h5>Validasi Gagal</h5>
                <p class="text-muted mb-0" id="errorMessage">Mohon periksa kembali data yang Anda masukkan.</p>
            </div>
            <div class="modal-footer justify-content-center">
                <button type="button" class="btn btn-danger" data-dismiss="modal">
                    <i class="fas fa-check"></i> OK
                </button>
            </div>
        </div>
    </div>
</div>

<!-- JavaScript -->
<script>
(function initProfilePage() {
    if (typeof jQuery === 'undefined') {
        console.log('Waiting for jQuery...');
        setTimeout(initProfilePage, 100);
        return;
    }
    
    jQuery(document).ready(function($) {
        console.log('Profile Page - Initializing...');
        
        // Toggle Password
        $(document).on('click', '.btn-toggle-password', function(e) {
            e.preventDefault();
            var targetId = $(this).data('target');
            var field = $('#' + targetId);
            var icon = $(this).find('i');
            
            if (field.attr('type') === 'password') {
                field.attr('type', 'text');
                icon.removeClass('fa-eye').addClass('fa-eye-slash');
            } else {
                field.attr('type', 'password');
                icon.removeClass('fa-eye-slash').addClass('fa-eye');
            }
        });
        
        // File Upload Preview
        $(document).on('change', '#foto', function() {
            var file = this.files[0];
            
            if (file) {
                console.log('File selected:', file.name);
                $('#fotoLabel').text(file.name);
                
                var allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
                if (allowedTypes.indexOf(file.type) === -1) {
                    showErrorModal('Format file tidak didukung! Gunakan JPG, JPEG, PNG, atau GIF.');
                    resetFileInput();
                    return;
                }
                
                if (file.size > 31457280) {
                    showErrorModal('Ukuran file terlalu besar! Maksimal 30MB.');
                    resetFileInput();
                    return;
                }
                
                var reader = new FileReader();
                reader.onload = function(e) {
                    $('#previewContainer').show();
                    $('#previewImage').attr('src', e.target.result);
                };
                reader.readAsDataURL(file);
            }
        });
        
        $(document).on('click', '#btnHapusPreview', function(e) {
            e.preventDefault();
            resetFileInput();
        });
        
        function resetFileInput() {
            $('#foto').val('');
            $('#fotoLabel').text('Pilih foto...');
            $('#previewContainer').hide();
        }
        
        // Password Match Check
        $(document).on('input', '#password, #confirm_password', function() {
            var pass = $('#password').val();
            var confirm = $('#confirm_password').val();
            
            if (!confirm) {
                $('#passwordMatch').html('');
                return;
            }
            
            if (pass === confirm) {
                $('#passwordMatch').html('<small class="text-success"><i class="fas fa-check-circle"></i> Password cocok</small>');
            } else {
                $('#passwordMatch').html('<small class="text-danger"><i class="fas fa-times-circle"></i> Password tidak cocok</small>');
            }
        });
        
        // Form Validation
        function validateForm() {
            var username = $('#username').val().trim();
            var namaLengkap = $('#nama_lengkap').val().trim();
            var email = $('#email').val().trim();
            var noHp = $('#no_hp').val().trim();
            var password = $('#password').val();
            var currentPassword = $('#current_password').val();
            var confirmPassword = $('#confirm_password').val();
            
            if (!username) {
                showErrorModal('Username tidak boleh kosong!');
                $('#username').focus();
                return false;
            }
            
            if (username.length < 4) {
                showErrorModal('Username minimal 4 karakter!');
                $('#username').focus();
                return false;
            }
            
            if (!/^[a-zA-Z0-9_]+$/.test(username)) {
                showErrorModal('Username hanya boleh huruf, angka, dan underscore!');
                $('#username').focus();
                return false;
            }
            
            if (!namaLengkap) {
                showErrorModal('Nama lengkap tidak boleh kosong!');
                $('#nama_lengkap').focus();
                return false;
            }
            
            if (!email) {
                showErrorModal('Email tidak boleh kosong!');
                $('#email').focus();
                return false;
            }
            
            if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
                showErrorModal('Format email tidak valid!');
                $('#email').focus();
                return false;
            }
            
            if (!noHp) {
                showErrorModal('No HP tidak boleh kosong!');
                $('#no_hp').focus();
                return false;
            }
            
            if (!/^[0-9]{10,15}$/.test(noHp)) {
                showErrorModal('No HP harus 10-15 digit angka!');
                $('#no_hp').focus();
                return false;
            }
            
            if (password) {
                if (!currentPassword) {
                    showErrorModal('Password lama wajib diisi jika ingin mengubah password!');
                    $('#current_password').focus();
                    return false;
                }
                
                if (password.length < 6) {
                    showErrorModal('Password baru minimal 6 karakter!');
                    $('#password').focus();
                    return false;
                }
                
                if (password !== confirmPassword) {
                    showErrorModal('Konfirmasi password tidak cocok!');
                    $('#confirm_password').focus();
                    return false;
                }
            }
            
            return true;
        }
        
        function showErrorModal(message) {
            $('#errorMessage').text(message);
            $('#modalError').modal('show');
        }
        
        // Tombol Simpan
        $(document).on('click', '#btnSimpan', function(e) {
            e.preventDefault();
            e.stopPropagation();
            
            if (validateForm()) {
                $('#modalKonfirmasi').modal('show');
            }
        });
        
        // Tombol Konfirmasi
        $(document).on('click', '#btnKonfirmasiSimpan', function(e) {
            e.preventDefault();
            
            var btn = $(this);
            $('#modalKonfirmasi').modal('hide');
            
            btn.html('<i class="fas fa-spinner fa-spin"></i> Menyimpan...');
            btn.prop('disabled', true);
            
            setTimeout(function() {
                $('#formProfile').submit();
            }, 300);
        });
        
        // Auto dismiss alerts
        setTimeout(function() {
            $('.alert-dismissible').fadeOut(500, function() {
                $(this).remove();
            });
        }, 5000);
        
        console.log('Profile Page - Initialization complete');
    });
})();
</script>