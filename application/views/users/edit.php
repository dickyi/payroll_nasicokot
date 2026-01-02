<!-- Main content -->
<section class="content">
    <div class="container-fluid">
        
        <!-- Flash Messages -->
        <?php if ($this->session->flashdata('error')): ?>
        <div class="alert alert-danger alert-dismissible">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            <i class="icon fas fa-ban"></i> <?= $this->session->flashdata('error') ?>
        </div>
        <?php endif; ?>
        
        <?php if (validation_errors()): ?>
        <div class="alert alert-danger alert-dismissible">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            <i class="icon fas fa-exclamation-triangle"></i> 
            <?= validation_errors() ?>
        </div>
        <?php endif; ?>

        <!-- Form Card -->
        <div class="card card-warning">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-user-edit mr-2"></i>Form Edit User Admin</h3>
                <div class="card-tools">
                    <a href="<?= site_url('users') ?>" class="btn btn-sm btn-default">
                        <i class="fas fa-arrow-left"></i> Kembali
                    </a>
                    <button type="button" class="btn btn-tool" data-card-widget="collapse">
                        <i class="fas fa-minus"></i>
                    </button>
                </div>
            </div>
            
            <form action="<?= site_url('users/edit/' . $user->id) ?>" method="post" enctype="multipart/form-data" id="formEditUser">
                
                <input type="hidden" name="<?= $this->security->get_csrf_token_name() ?>" value="<?= $this->security->get_csrf_hash() ?>">
                
                <div class="card-body">
                    <div class="row">
                        
                        <!-- Left Column -->
                        <div class="col-md-6">
                            
                            <!-- User Info Header -->
                            <div class="user-info-header mb-4 p-3 bg-light rounded">
                                <div class="d-flex align-items-center">
                                    <img src="<?= $user->foto && $user->foto != 'default.png' ? base_url('uploads/users/'.$user->foto) : base_url('assets/images/default-avatar.png') ?>" 
                                         class="img-circle elevation-2 mr-3" 
                                         alt="<?= $user->nama_lengkap ?>"
                                         style="width: 60px; height: 60px; object-fit: cover;">
                                    <div>
                                        <h5 class="mb-0"><?= $user->nama_lengkap ?></h5>
                                        <span class="badge badge-secondary"><?= $user->username ?></span>
                                        <?= role_badge($user->role) ?>
                                        <?php if ($user->is_active == 1): ?>
                                            <span class="badge badge-success">Aktif</span>
                                        <?php else: ?>
                                            <span class="badge badge-danger">Non-Aktif</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label><i class="fas fa-user text-muted mr-1"></i> Username <span class="text-danger">*</span></label>
                                <input type="text" 
                                       name="username" 
                                       class="form-control" 
                                       placeholder="Masukkan username (minimal 4 karakter)" 
                                       required 
                                       minlength="4"
                                       maxlength="50"
                                       pattern="[a-zA-Z0-9_]+"
                                       value="<?= set_value('username', $user->username) ?>">
                                <small class="text-muted">Hanya huruf, angka, dan underscore. Tanpa spasi.</small>
                            </div>
                            
                            <div class="alert alert-info py-2">
                                <i class="fas fa-info-circle"></i> <strong>Info Password:</strong>
                                Kosongkan jika tidak ingin mengubah password.
                            </div>
                            
                            <div class="form-group">
                                <label><i class="fas fa-lock text-muted mr-1"></i> Password Baru (Opsional)</label>
                                <div class="input-group">
                                    <input type="password" 
                                           name="password" 
                                           id="password"
                                           class="form-control" 
                                           placeholder="Kosongkan jika tidak ingin mengubah" 
                                           minlength="6">
                                    <div class="input-group-append">
                                        <button class="btn btn-outline-secondary" type="button" onclick="togglePassword('password')">
                                            <i class="fas fa-eye" id="icon-password"></i>
                                        </button>
                                    </div>
                                </div>
                                <small class="text-muted">Minimal 6 karakter</small>
                            </div>
                            
                            <div class="form-group">
                                <label><i class="fas fa-lock text-muted mr-1"></i> Konfirmasi Password Baru</label>
                                <div class="input-group">
                                    <input type="password" 
                                           name="confirm_password" 
                                           id="confirm_password"
                                           class="form-control" 
                                           placeholder="Ulangi password baru">
                                    <div class="input-group-append">
                                        <button class="btn btn-outline-secondary" type="button" onclick="togglePassword('confirm_password')">
                                            <i class="fas fa-eye" id="icon-confirm_password"></i>
                                        </button>
                                    </div>
                                </div>
                                <div id="passwordMatch" class="mt-1" style="display:none;"></div>
                            </div>
                            
                            <div class="form-group">
                                <label><i class="fas fa-id-card text-muted mr-1"></i> Nama Lengkap <span class="text-danger">*</span></label>
                                <input type="text" 
                                       name="nama_lengkap" 
                                       class="form-control" 
                                       placeholder="Masukkan nama lengkap" 
                                       required 
                                       maxlength="100"
                                       value="<?= set_value('nama_lengkap', $user->nama_lengkap) ?>">
                            </div>
                            
                            <div class="form-group">
                                <label><i class="fas fa-toggle-on text-muted mr-1"></i> Status <span class="text-danger">*</span></label>
                                <select name="is_active" class="form-control" required>
                                    <option value="1" <?= set_value('is_active', $user->is_active) == 1 ? 'selected' : '' ?>>✓ Aktif</option>
                                    <option value="0" <?= set_value('is_active', $user->is_active) == 0 ? 'selected' : '' ?>>✗ Non-Aktif</option>
                                </select>
                                <small class="text-muted">
                                    <i class="fas fa-exclamation-triangle text-warning"></i> 
                                    User Non-Aktif tidak dapat login ke sistem
                                </small>
                            </div>
                            
                        </div>
                        
                        <!-- Right Column -->
                        <div class="col-md-6">
                            
                            <div class="form-group">
                                <label><i class="fas fa-envelope text-muted mr-1"></i> Email <span class="text-danger">*</span></label>
                                <input type="email" 
                                       name="email" 
                                       class="form-control" 
                                       placeholder="contoh@email.com" 
                                       required 
                                       maxlength="100"
                                       value="<?= set_value('email', $user->email) ?>">
                            </div>
                            
                            <div class="form-group">
                                <label><i class="fas fa-phone text-muted mr-1"></i> No HP / WhatsApp <span class="text-danger">*</span></label>
                                <input type="text" 
                                       name="no_hp" 
                                       class="form-control" 
                                       placeholder="08123456789" 
                                       required 
                                       pattern="[0-9]{10,15}"
                                       maxlength="15"
                                       value="<?= set_value('no_hp', $user->no_hp) ?>">
                                <small class="text-muted">Format: 08123456789 (10-15 digit)</small>
                            </div>
                            
                            <div class="form-group">
                                <label><i class="fas fa-user-shield text-muted mr-1"></i> Role / Hak Akses <span class="text-danger">*</span></label>
                                <select name="role" class="form-control" required>
                                    <option value="">-- Pilih Role --</option>
                                    <option value="super_admin" <?= set_value('role', $user->role) == 'super_admin' ? 'selected' : '' ?>>🔴 Super Admin (Full Access)</option>
                                    <option value="admin" <?= set_value('role', $user->role) == 'admin' ? 'selected' : '' ?>>🔵 Admin (Operasional)</option>
                                </select>
                                <div class="mt-2">
                                    <small class="d-block"><span class="badge badge-danger">Super Admin</span> Full access ke semua fitur</small>
                                    <small class="d-block"><span class="badge badge-primary">Admin</span> Kelola karyawan & penggajian</small>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label><i class="fas fa-camera text-muted mr-1"></i> Foto Profil (Opsional)</label>
                                
                                <!-- Current Photo -->
                                <?php if ($user->foto && $user->foto != 'default.png' && $user->foto != 'default-avatar.png'): ?>
                                <div id="currentPhoto" class="mb-3 p-3 bg-light rounded">
                                    <label class="d-block mb-2"><strong>Foto Saat Ini:</strong></label>
                                    <div class="d-flex align-items-center">
                                        <img src="<?= base_url('uploads/users/' . $user->foto) ?>" 
                                             alt="Foto Profil" 
                                             class="img-thumbnail mr-3" 
                                             style="max-width: 120px; max-height: 120px; object-fit: cover;">
                                        <div>
                                            <button type="button" class="btn btn-sm btn-warning" onclick="showUploadForm()">
                                                <i class="fas fa-exchange-alt"></i> Ganti Foto
                                            </button>
                                            <button type="button" class="btn btn-sm btn-danger" onclick="confirmDeletePhoto()">
                                                <i class="fas fa-trash"></i> Hapus Foto
                                            </button>
                                        </div>
                                    </div>
                                </div>
                                <?php endif; ?>
                                
                                <!-- Upload Form -->
                                <div id="uploadForm" class="<?= ($user->foto && $user->foto != 'default.png' && $user->foto != 'default-avatar.png') ? 'd-none' : '' ?>">
                                    <div class="custom-file">
                                        <input type="file" 
                                               name="foto" 
                                               class="custom-file-input" 
                                               id="foto"
                                               accept="image/jpeg,image/jpg,image/png"
                                               onchange="previewImage(this)">
                                        <label class="custom-file-label" for="foto">Pilih file...</label>
                                    </div>
                                    <small class="text-muted d-block mt-1">
                                        <i class="fas fa-info-circle"></i> Format: JPG, JPEG, PNG. Maksimal: 2MB
                                    </small>
                                    
                                    <?php if ($user->foto && $user->foto != 'default.png' && $user->foto != 'default-avatar.png'): ?>
                                    <button type="button" class="btn btn-sm btn-secondary mt-2" onclick="cancelUpload()">
                                        <i class="fas fa-times"></i> Batal Ganti Foto
                                    </button>
                                    <?php endif; ?>
                                </div>
                                
                                <!-- Hidden field for delete photo -->
                                <input type="hidden" name="delete_foto" id="delete_foto" value="0">
                                
                                <!-- Preview Image -->
                                <div id="imagePreview" class="mt-3 d-none">
                                    <label class="d-block mb-2"><strong>Preview Foto Baru:</strong></label>
                                    <div class="d-flex align-items-center">
                                        <img id="previewImg" src="" alt="Preview" class="img-thumbnail mr-3" style="max-width: 150px; max-height: 150px; object-fit: cover;">
                                        <button type="button" class="btn btn-sm btn-danger" onclick="removeImage()">
                                            <i class="fas fa-times"></i> Hapus
                                        </button>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Last Login Info -->
                            <div class="info-box bg-light mb-0">
                                <span class="info-box-icon bg-info"><i class="fas fa-clock"></i></span>
                                <div class="info-box-content">
                                    <span class="info-box-text">Login Terakhir</span>
                                    <span class="info-box-number">
                                        <?php if ($user->last_login): ?>
                                            <?= date('d/m/Y H:i', strtotime($user->last_login)) ?>
                                            <small class="d-block text-muted"><?= time_ago($user->last_login) ?></small>
                                        <?php else: ?>
                                            <span class="text-muted">Belum pernah login</span>
                                        <?php endif; ?>
                                    </span>
                                </div>
                            </div>
                            
                        </div>
                        
                    </div>
                    
                    <!-- Info Box -->
                    <div class="alert alert-warning mt-3 mb-0">
                        <h6><i class="fas fa-exclamation-triangle"></i> <strong>Catatan Penting:</strong></h6>
                        <ul class="mb-0 pl-3">
                            <li>Username yang diubah akan digunakan untuk login berikutnya</li>
                            <li>Jika mengubah password, user harus login dengan password baru</li>
                            <li>User yang di-Non-Aktifkan tidak dapat mengakses sistem</li>
                            <li>Perubahan role akan langsung berlaku setelah disimpan</li>
                        </ul>
                    </div>
                </div>
                
                <div class="card-footer">
                    <div class="row">
                        <div class="col-md-6">
                            <button type="submit" class="btn btn-success" onclick="return confirmSubmit()">
                                <i class="fas fa-save"></i> Update Data
                            </button>
                            <button type="reset" class="btn btn-secondary" onclick="return confirmReset()">
                                <i class="fas fa-undo"></i> Reset Form
                            </button>
                        </div>
                        <div class="col-md-6 text-right">
                            <a href="<?= site_url('users') ?>" class="btn btn-default">
                                <i class="fas fa-arrow-left"></i> Kembali ke Daftar
                            </a>
                        </div>
                    </div>
                </div>
                
            </form>
        </div>

    </div>
</section>

<!-- Custom CSS -->
<style>
/* Card Styling */
.card-warning > .card-header {
    background-color: #ffc107;
    border-color: #ffc107;
    color: #1f2d3d;
}

/* User Info Header */
.user-info-header {
    border-left: 4px solid #ffc107;
}

/* Form Group */
.form-group label {
    font-weight: 600;
    margin-bottom: 0.3rem;
}

/* Input Focus */
.form-control:focus {
    border-color: #ffc107;
    box-shadow: 0 0 0 0.2rem rgba(255, 193, 7, 0.25);
}

/* Custom File Input */
.custom-file-label::after {
    content: "Browse";
}

/* Info Box */
.info-box {
    box-shadow: 0 0 1px rgba(0,0,0,.125), 0 1px 3px rgba(0,0,0,.2);
    border-radius: .25rem;
    display: flex;
    margin-bottom: 1rem;
    min-height: 80px;
    padding: .5rem;
    position: relative;
}

.info-box .info-box-icon {
    border-radius: .25rem;
    align-items: center;
    display: flex;
    font-size: 1.875rem;
    justify-content: center;
    text-align: center;
    width: 70px;
}

.info-box .info-box-content {
    display: flex;
    flex-direction: column;
    justify-content: center;
    line-height: 1.8;
    flex: 1;
    padding: 0 10px;
}

.info-box .info-box-text {
    display: block;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.info-box .info-box-number {
    display: block;
    margin-top: .25rem;
    font-weight: 700;
}

/* Badge Styling */
.badge {
    font-weight: 500;
}

/* Button Group */
.btn {
    margin-right: 5px;
}

.btn:last-child {
    margin-right: 0;
}

/* Alert Styling */
.alert ul {
    margin-bottom: 0;
}

/* Image Thumbnail */
.img-thumbnail {
    border: 2px solid #dee2e6;
}

/* Password Match Indicator */
#passwordMatch.match {
    color: #28a745;
}

#passwordMatch.no-match {
    color: #dc3545;
}
</style>

<!-- JavaScript -->
<script>
// =============================================
// GLOBAL FUNCTIONS
// =============================================

// Toggle Password Visibility
function togglePassword(fieldId) {
    var field = document.getElementById(fieldId);
    var icon = document.getElementById('icon-' + fieldId);
    
    if (!field || !icon) return;
    
    if (field.type === 'password') {
        field.type = 'text';
        icon.classList.remove('fa-eye');
        icon.classList.add('fa-eye-slash');
    } else {
        field.type = 'password';
        icon.classList.remove('fa-eye-slash');
        icon.classList.add('fa-eye');
    }
}

// Show Upload Form
function showUploadForm() {
    var currentPhoto = document.getElementById('currentPhoto');
    var uploadForm = document.getElementById('uploadForm');
    
    if (currentPhoto) currentPhoto.classList.add('d-none');
    if (uploadForm) uploadForm.classList.remove('d-none');
}

// Cancel Upload
function cancelUpload() {
    var currentPhoto = document.getElementById('currentPhoto');
    var uploadForm = document.getElementById('uploadForm');
    var imagePreview = document.getElementById('imagePreview');
    var fotoInput = document.getElementById('foto');
    var fileLabel = document.querySelector('.custom-file-label');
    
    if (uploadForm) uploadForm.classList.add('d-none');
    if (currentPhoto) currentPhoto.classList.remove('d-none');
    if (imagePreview) imagePreview.classList.add('d-none');
    if (fotoInput) fotoInput.value = '';
    if (fileLabel) fileLabel.textContent = 'Pilih file...';
    
    document.getElementById('delete_foto').value = '0';
}

// Confirm Delete Photo
function confirmDeletePhoto() {
    if (typeof Swal !== 'undefined') {
        Swal.fire({
            title: 'Hapus Foto Profil?',
            text: 'Foto profil akan dihapus dan diganti dengan avatar default.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc3545',
            confirmButtonText: '<i class="fas fa-trash"></i> Ya, Hapus',
            cancelButtonText: 'Batal'
        }).then(function(result) {
            if (result.isConfirmed) {
                document.getElementById('delete_foto').value = '1';
                var currentPhoto = document.getElementById('currentPhoto');
                if (currentPhoto) {
                    currentPhoto.innerHTML = '<div class="alert alert-warning"><i class="fas fa-info-circle"></i> Foto akan dihapus setelah form disimpan.</div>';
                }
                showUploadForm();
            }
        });
    } else {
        if (confirm('Hapus foto profil? Foto akan diganti dengan avatar default.')) {
            document.getElementById('delete_foto').value = '1';
            var currentPhoto = document.getElementById('currentPhoto');
            if (currentPhoto) {
                currentPhoto.innerHTML = '<div class="alert alert-warning"><i class="fas fa-info-circle"></i> Foto akan dihapus setelah form disimpan.</div>';
            }
            showUploadForm();
        }
    }
}

// Image Preview
function previewImage(input) {
    if (input.files && input.files[0]) {
        var file = input.files[0];
        var label = input.nextElementSibling;
        
        // Update label
        if (label) label.textContent = file.name;
        
        // Validate file type
        var allowedTypes = ['image/jpeg', 'image/jpg', 'image/png'];
        if (allowedTypes.indexOf(file.type) === -1) {
            showAlert('error', 'Format file tidak didukung! Gunakan JPG, JPEG, atau PNG.');
            input.value = '';
            if (label) label.textContent = 'Pilih file...';
            return;
        }
        
        // Validate size (2MB)
        if (file.size > 2097152) {
            showAlert('error', 'Ukuran file terlalu besar! Maksimal 2MB.');
            input.value = '';
            if (label) label.textContent = 'Pilih file...';
            return;
        }
        
        // Show preview
        var reader = new FileReader();
        reader.onload = function(e) {
            var imagePreview = document.getElementById('imagePreview');
            var previewImg = document.getElementById('previewImg');
            
            if (imagePreview && previewImg) {
                imagePreview.classList.remove('d-none');
                previewImg.src = e.target.result;
            }
        }
        reader.readAsDataURL(file);
        
        // Reset delete flag
        document.getElementById('delete_foto').value = '0';
    }
}

// Remove Image Preview
function removeImage() {
    var fotoInput = document.getElementById('foto');
    var imagePreview = document.getElementById('imagePreview');
    var fileLabel = document.querySelector('.custom-file-label');
    
    if (fotoInput) fotoInput.value = '';
    if (imagePreview) imagePreview.classList.add('d-none');
    if (fileLabel) fileLabel.textContent = 'Pilih file...';
}

// Show Alert
function showAlert(type, message) {
    if (typeof Swal !== 'undefined') {
        Swal.fire({
            icon: type,
            title: type === 'error' ? 'Error!' : 'Info',
            text: message
        });
    } else {
        alert(message);
    }
}

// Confirm Submit
function confirmSubmit() {
    var password = document.getElementById('password').value;
    var confirmPassword = document.getElementById('confirm_password').value;
    
    // Validate password match if password is filled
    if (password && password !== confirmPassword) {
        showAlert('error', 'Password dan Konfirmasi Password tidak cocok!');
        document.getElementById('confirm_password').focus();
        return false;
    }
    
    if (typeof Swal !== 'undefined') {
        Swal.fire({
            title: 'Simpan Perubahan?',
            text: 'Pastikan semua data sudah benar.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#28a745',
            confirmButtonText: '<i class="fas fa-save"></i> Ya, Simpan',
            cancelButtonText: 'Batal'
        }).then(function(result) {
            if (result.isConfirmed) {
                document.getElementById('formEditUser').submit();
            }
        });
        return false;
    }
    
    return confirm('Apakah Anda yakin ingin menyimpan perubahan?');
}

// Confirm Reset
function confirmReset() {
    if (typeof Swal !== 'undefined') {
        Swal.fire({
            title: 'Reset Form?',
            text: 'Semua perubahan akan dikembalikan ke nilai awal.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#6c757d',
            confirmButtonText: '<i class="fas fa-undo"></i> Ya, Reset',
            cancelButtonText: 'Batal'
        }).then(function(result) {
            if (result.isConfirmed) {
                document.getElementById('formEditUser').reset();
                cancelUpload();
            }
        });
        return false;
    }
    return confirm('Reset form? Semua perubahan akan dikembalikan.');
}

// =============================================
// DOCUMENT READY
// =============================================
document.addEventListener('DOMContentLoaded', function() {
    console.log('=== Edit User Form Ready ===');
    
    // Password match checker
    var confirmPasswordField = document.getElementById('confirm_password');
    var passwordField = document.getElementById('password');
    
    if (confirmPasswordField && passwordField) {
        confirmPasswordField.addEventListener('input', checkPasswordMatch);
        passwordField.addEventListener('input', checkPasswordMatch);
    }
    
    // Auto dismiss alerts
    setTimeout(function() {
        var alerts = document.querySelectorAll('.alert-dismissible');
        for (var i = 0; i < alerts.length; i++) {
            alerts[i].style.transition = 'opacity 0.5s';
            alerts[i].style.opacity = '0';
            setTimeout(function(alert) {
                alert.style.display = 'none';
            }, 500, alerts[i]);
        }
    }, 5000);
});

// Check Password Match
function checkPasswordMatch() {
    var password = document.getElementById('password').value;
    var confirmPassword = document.getElementById('confirm_password').value;
    var matchIndicator = document.getElementById('passwordMatch');
    
    if (!matchIndicator) return;
    
    if (confirmPassword === '') {
        matchIndicator.style.display = 'none';
        return;
    }
    
    matchIndicator.style.display = 'block';
    
    if (password === confirmPassword) {
        matchIndicator.innerHTML = '<small class="text-success"><i class="fas fa-check-circle"></i> Password cocok</small>';
        matchIndicator.className = 'mt-1 match';
    } else {
        matchIndicator.innerHTML = '<small class="text-danger"><i class="fas fa-times-circle"></i> Password tidak cocok</small>';
        matchIndicator.className = 'mt-1 no-match';
    }
}

// jQuery stuff (if available)
if (typeof jQuery !== 'undefined') {
    jQuery(function($) {
        // Initialize tooltips
        if ($.fn.tooltip) {
            $('[title]').tooltip();
        }
        
        // Custom file input label update
        $('.custom-file-input').on('change', function() {
            var fileName = $(this).val().split('\\').pop();
            $(this).next('.custom-file-label').html(fileName || 'Pilih file...');
        });
    });
}

console.log('✅ Edit User form loaded!');
</script>