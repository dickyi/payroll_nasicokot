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
                                <a href="<?= base_url('settings/payroll') ?>" class="nav-link">
                                    <i class="fas fa-calculator"></i> Pengaturan Payroll
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="<?= base_url('settings/whatsapp') ?>" class="nav-link active">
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
                
                <!-- Status Card -->
                <div class="card <?= $wa_settings->enabled ? 'card-success' : 'card-danger' ?> card-outline">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fab fa-whatsapp mr-1"></i> Status WhatsApp
                        </h3>
                    </div>
                    <div class="card-body text-center">
                        <?php if($wa_settings->enabled): ?>
                            <i class="fas fa-check-circle fa-3x text-success mb-2"></i>
                            <h5 class="text-success">AKTIF</h5>
                            <small class="text-muted">WhatsApp Gateway aktif</small>
                        <?php else: ?>
                            <i class="fas fa-times-circle fa-3x text-danger mb-2"></i>
                            <h5 class="text-danger">NONAKTIF</h5>
                            <small class="text-muted">WhatsApp Gateway tidak aktif</small>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <!-- Form WhatsApp Settings -->
            <div class="col-md-9">
                <div class="card card-success card-outline">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fab fa-whatsapp mr-1"></i> Pengaturan WhatsApp Gateway
                        </h3>
                    </div>
                    
                    <?= form_open('settings/whatsapp', ['id' => 'form-whatsapp']) ?>
                        
                        <div class="card-body">
                            
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle mr-1"></i>
                                <strong>Petunjuk:</strong> Sistem ini menggunakan WhatsApp Gateway untuk mengirim slip gaji.
                                Anda bisa menggunakan layanan seperti <a href="https://fonnte.com" target="_blank" class="alert-link">Fonnte.com</a>, 
                                <a href="https://wablas.com" target="_blank" class="alert-link">Wablas.com</a>, atau provider lainnya.
                            </div>
                            
                            <!-- Enable/Disable WhatsApp -->
                            <div class="form-group row">
                                <label class="col-sm-3 col-form-label">Status WhatsApp</label>
                                <div class="col-sm-9">
                                    <div class="custom-control custom-switch custom-switch-off-danger custom-switch-on-success">
                                        <input type="checkbox" class="custom-control-input" id="wa_enabled" name="wa_enabled" value="1" <?= $wa_settings->enabled ? 'checked' : '' ?>>
                                        <label class="custom-control-label" for="wa_enabled">
                                            Aktifkan WhatsApp Gateway
                                        </label>
                                    </div>
                                    <small class="form-text text-muted">Aktifkan untuk mengirim slip gaji via WhatsApp</small>
                                </div>
                            </div>
                            
                            <hr>
                            
                            <!-- API URL -->
                            <div class="form-group row">
                                <label class="col-sm-3 col-form-label">API URL <span class="text-danger">*</span></label>
                                <div class="col-sm-9">
                                    <input type="url" class="form-control" name="wa_api_url" value="<?= isset($settings['wa_api_url']) ? $settings['wa_api_url'] : '' ?>" placeholder="https://api.fonnte.com/send" required>
                                    <small class="form-text text-muted">URL endpoint API WhatsApp Gateway</small>
                                </div>
                            </div>
                            
                            <!-- API Token -->
                            <div class="form-group row">
                                <label class="col-sm-3 col-form-label">API Token <span class="text-danger">*</span></label>
                                <div class="col-sm-9">
                                    <div class="input-group">
                                        <input type="password" class="form-control" name="wa_api_token" id="wa_api_token" value="<?= isset($settings['wa_api_token']) ? $settings['wa_api_token'] : '' ?>" placeholder="Paste API Token" required>
                                        <div class="input-group-append">
                                            <button type="button" class="btn btn-outline-secondary" onclick="togglePassword('wa_api_token')">
                                                <i class="fas fa-eye" id="wa_api_token_icon"></i>
                                            </button>
                                        </div>
                                    </div>
                                    <small class="form-text text-muted">Token autentikasi dari provider WhatsApp Gateway</small>
                                </div>
                            </div>
                            
                            <!-- Sender Number -->
                            <div class="form-group row">
                                <label class="col-sm-3 col-form-label">Nomor Pengirim <span class="text-danger">*</span></label>
                                <div class="col-sm-9">
                                    <div class="input-group">
                                        <div class="input-group-prepend">
                                            <span class="input-group-text"><i class="fab fa-whatsapp"></i></span>
                                        </div>
                                        <input type="text" class="form-control" name="wa_sender_number" value="<?= isset($settings['wa_sender_number']) ? $settings['wa_sender_number'] : '' ?>" placeholder="6281234567890" required>
                                    </div>
                                    <small class="form-text text-muted">Nomor WhatsApp pengirim (format: 628xxx)</small>
                                </div>
                            </div>
                            
                            <hr>
                            
                            <!-- Test WhatsApp -->
                            <div class="form-group row">
                                <label class="col-sm-3 col-form-label">Test Koneksi</label>
                                <div class="col-sm-9">
                                    <div class="input-group">
                                        <div class="input-group-prepend">
                                            <span class="input-group-text"><i class="fas fa-mobile-alt"></i></span>
                                        </div>
                                        <input type="text" class="form-control" id="test_wa_phone" placeholder="628123456789">
                                        <div class="input-group-append">
                                            <button type="button" class="btn btn-success" onclick="testWhatsApp()" id="btn-test-wa">
                                                <i class="fab fa-whatsapp mr-1"></i> Kirim Test
                                            </button>
                                        </div>
                                    </div>
                                    <small class="form-text text-muted">Format: 628xxx (tanpa + dan tanpa 0 di awal)</small>
                                    <div id="test_wa_result" class="mt-2"></div>
                                </div>
                            </div>
                            
                            <hr>
                            
                            <!-- Info -->
                            <div class="callout callout-info">
                                <h5><i class="fas fa-question-circle mr-1"></i> Cara Setup WhatsApp Gateway:</h5>
                                <ol class="mb-0 pl-3">
                                    <li>Daftar akun di provider WhatsApp Gateway (Fonnte, Wablas, dll)</li>
                                    <li>Login dan hubungkan nomor WhatsApp Anda</li>
                                    <li>Copy API URL dan API Token dari dashboard provider</li>
                                    <li>Paste di form di atas dan simpan</li>
                                    <li>Test koneksi dengan tombol "Kirim Test"</li>
                                </ol>
                            </div>
                            
                            <!-- Provider Info -->
                            <div class="row mt-3">
                                <div class="col-md-6">
                                    <div class="callout callout-success py-2">
                                        <h6><i class="fas fa-external-link-alt mr-1"></i> Fonnte.com</h6>
                                        <small>
                                            API URL: <code>https://api.fonnte.com/send</code><br>
                                            Header: <code>Authorization: TOKEN_ANDA</code>
                                        </small>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="callout callout-warning py-2">
                                        <h6><i class="fas fa-external-link-alt mr-1"></i> Wablas.com</h6>
                                        <small>
                                            API URL: <code>https://pati.wablas.com/api/send-message</code><br>
                                            Header: <code>Authorization: TOKEN_ANDA</code>
                                        </small>
                                    </div>
                                </div>
                            </div>
                            
                        </div>
                        
                        <div class="card-footer">
                            <button type="submit" class="btn btn-success">
                                <i class="fas fa-save mr-1"></i> Simpan Pengaturan
                            </button>
                            <a href="<?= base_url('settings') ?>" class="btn btn-default">
                                <i class="fas fa-arrow-left mr-1"></i> Kembali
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
    
    // Format phone number input
    $('#test_wa_phone').on('input', function() {
        let value = $(this).val().replace(/[^0-9]/g, '');
        $(this).val(value);
    });
    
});

// Toggle password visibility
function togglePassword(inputId) {
    const input = document.getElementById(inputId);
    const icon = document.getElementById(inputId + '_icon');
    
    if (input.type === 'password') {
        input.type = 'text';
        icon.classList.remove('fa-eye');
        icon.classList.add('fa-eye-slash');
    } else {
        input.type = 'password';
        icon.classList.remove('fa-eye-slash');
        icon.classList.add('fa-eye');
    }
}

// Test WhatsApp Function
function testWhatsApp() {
    
    const phone = $('#test_wa_phone').val();
    const btn = $('#btn-test-wa');
    
    if (!phone) {
        $('#test_wa_result').html('<div class="alert alert-warning py-2"><i class="fas fa-exclamation-triangle mr-1"></i> Masukkan nomor WhatsApp tujuan</div>');
        return;
    }
    
    // Validasi format nomor
    if (!/^628\d{8,12}$/.test(phone)) {
        $('#test_wa_result').html('<div class="alert alert-warning py-2"><i class="fas fa-exclamation-triangle mr-1"></i> Format nomor tidak valid. Gunakan format: 628xxx (9-13 digit setelah 628)</div>');
        return;
    }
    
    // Disable button & show loading
    btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Mengirim...');
    $('#test_wa_result').html('<div class="alert alert-info py-2"><i class="fas fa-spinner fa-spin mr-1"></i> Mengirim pesan WhatsApp test...</div>');
    
    $.ajax({
        url: '<?= base_url('settings/test_whatsapp') ?>',
        type: 'POST',
        dataType: 'json',
        data: {
            phone: phone,
            '<?= $this->security->get_csrf_token_name() ?>': '<?= $this->security->get_csrf_hash() ?>'
        },
        success: function(response) {
            if (response.success) {
                $('#test_wa_result').html('<div class="alert alert-success py-2"><i class="fas fa-check-circle mr-1"></i> ' + response.message + '</div>');
            } else {
                $('#test_wa_result').html('<div class="alert alert-danger py-2"><i class="fas fa-exclamation-triangle mr-1"></i> ' + response.message + '</div>');
            }
        },
        error: function(xhr, status, error) {
            $('#test_wa_result').html('<div class="alert alert-danger py-2"><i class="fas fa-times-circle mr-1"></i> Error: ' + error + '</div>');
        },
        complete: function() {
            // Re-enable button
            btn.prop('disabled', false).html('<i class="fab fa-whatsapp mr-1"></i> Kirim Test');
        }
    });
}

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