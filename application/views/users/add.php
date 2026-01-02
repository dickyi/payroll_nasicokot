<!-- Main content -->
<section class="content">
    <div class="container-fluid">
        
        <!-- Form Card -->
        <div class="card">
            <div class="card-header bg-primary">
                <h3 class="card-title"><i class="fas fa-user-plus"></i> Form Tambah User Admin</h3>
                <div class="card-tools">
                    <a href="<?= site_url('users') ?>" class="btn btn-tool">
                        <i class="fas fa-arrow-left"></i> Kembali
                    </a>
                </div>
            </div>
            
            <form action="<?= site_url('users/add') ?>" method="post" enctype="multipart/form-data" id="formAddUser">
                
                <input type="hidden" name="<?= $this->security->get_csrf_token_name() ?>" value="<?= $this->security->get_csrf_hash() ?>">
                
                <div class="card-body">
                    <div class="row">
                        
                        <!-- Left Column -->
                        <div class="col-md-6">
                            
                            <div class="form-group">
                                <label>Username <span class="text-danger">*</span></label>
                                <input type="text" 
                                       name="username" 
                                       class="form-control" 
                                       placeholder="Masukkan username (minimal 4 karakter)" 
                                       required 
                                       minlength="4"
                                       maxlength="50"
                                       pattern="[a-zA-Z0-9]+"
                                       value="<?= set_value('username') ?>">
                                <small class="text-muted">Hanya huruf dan angka, tanpa spasi</small>
                            </div>
                            
                            <div class="form-group">
                                <label>Password <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <input type="password" 
                                           name="password" 
                                           id="password"
                                           class="form-control" 
                                           placeholder="Masukkan password (minimal 6 karakter)" 
                                           required 
                                           minlength="6">
                                    <div class="input-group-append">
                                        <button class="btn btn-outline-secondary" type="button" onclick="togglePassword('password')">
                                            <i class="fas fa-eye" id="togglePasswordIcon"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label>Konfirmasi Password <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <input type="password" 
                                           name="confirm_password" 
                                           id="confirm_password"
                                           class="form-control" 
                                           placeholder="Ulangi password" 
                                           required>
                                    <div class="input-group-append">
                                        <button class="btn btn-outline-secondary" type="button" onclick="togglePassword('confirm_password')">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label>Nama Lengkap <span class="text-danger">*</span></label>
                                <input type="text" 
                                       name="nama_lengkap" 
                                       class="form-control" 
                                       placeholder="Masukkan nama lengkap" 
                                       required 
                                       maxlength="100"
                                       value="<?= set_value('nama_lengkap') ?>">
                            </div>
                            
                        </div>
                        
                        <!-- Right Column -->
                        <div class="col-md-6">
                            
                            <div class="form-group">
                                <label>Email <span class="text-danger">*</span></label>
                                <input type="email" 
                                       name="email" 
                                       class="form-control" 
                                       placeholder="contoh@email.com" 
                                       required 
                                       maxlength="100"
                                       value="<?= set_value('email') ?>">
                            </div>
                            
                            <div class="form-group">
                                <label>No HP / WhatsApp <span class="text-danger">*</span></label>
                                <input type="text" 
                                       name="no_hp" 
                                       class="form-control" 
                                       placeholder="08123456789" 
                                       required 
                                       pattern="[0-9]{10,15}"
                                       maxlength="15"
                                       value="<?= set_value('no_hp') ?>">
                                <small class="text-muted">Contoh: 08123456789</small>
                            </div>
                            
                            <div class="form-group">
                                <label>Role / Hak Akses <span class="text-danger">*</span></label>
                                <select name="role" class="form-control" required>
                                    <option value="">-- Pilih Role --</option>
                                    <option value="super_admin" <?= set_value('role') == 'super_admin' ? 'selected' : '' ?>>Super Admin (Full Access)</option>
                                    <option value="admin" <?= set_value('role') == 'admin' ? 'selected' : '' ?>>Admin (Operasional)</option>
                                </select>
                                <small class="text-muted">
                                    <strong>Super Admin:</strong> Full access<br>
                                    <strong>Admin:</strong> Kelola karyawan & penggajian
                                </small>
                            </div>
                            
                            <div class="form-group">
                                <label>Foto Profil (Opsional)</label>
                                <div class="custom-file">
                                    <input type="file" 
                                           name="foto" 
                                           class="custom-file-input" 
                                           id="foto"
                                           accept="image/jpeg,image/jpg,image/png">
                                    <label class="custom-file-label" for="foto">Pilih file...</label>
                                </div>
                                <small class="text-muted">Format: JPG, JPEG, PNG. Max: 2MB</small>
                                
                                <!-- Preview Image -->
                                <div id="imagePreview" class="mt-2" style="display:none;">
                                    <img id="previewImg" src="" alt="Preview" class="img-thumbnail" style="max-width: 200px;">
                                </div>
                            </div>
                            
                        </div>
                        
                    </div>
                </div>
                
                <div class="card-footer">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Simpan
                    </button>
                    <button type="reset" class="btn btn-secondary">
                        <i class="fas fa-undo"></i> Reset
                    </button>
                    <a href="<?= site_url('users') ?>" class="btn btn-default">
                        <i class="fas fa-arrow-left"></i> Kembali
                    </a>
                </div>
                
            </form>
        </div>

    </div>
</section>

<!-- JavaScript -->
<script>
// Toggle Password Visibility
function togglePassword(fieldId) {
    const field = document.getElementById(fieldId);
    const icon = field.nextElementSibling.querySelector('i');
    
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

// Image Preview
document.getElementById('foto').addEventListener('change', function(e) {
    const file = e.target.files[0];
    if (file) {
        // Update label
        const label = this.nextElementSibling;
        label.textContent = file.name;
        
        // Show preview
        const reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('imagePreview').style.display = 'block';
            document.getElementById('previewImg').src = e.target.result;
        }
        reader.readAsDataURL(file);
    }
});

// Form Validation
document.getElementById('formAddUser').addEventListener('submit', function(e) {
    const password = document.getElementById('password').value;
    const confirmPassword = document.getElementById('confirm_password').value;
    
    if (password !== confirmPassword) {
        e.preventDefault();
        alert('Password dan Konfirmasi Password tidak cocok!');
        document.getElementById('confirm_password').focus();
        return false;
    }
});
</script>