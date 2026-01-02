<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= isset($title) ? $title : 'Login' ?> - SIGAJI</title>
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    
    <!-- External CSS -->
    <link rel="stylesheet" href="<?= base_url('assets/css/custom/auth/login.css') ?>">
</head>
<body>

<div class="login-wrapper">
    <div class="login-container">
        <!-- Logo -->
        <div class="logo-section">
            <div class="logo-icon">
                <i class="fas fa-wallet"></i>
            </div>
            <h1>SIGAJI</h1>
            <p class="subtitle">Sistem Informasi Penggajian</p>
        </div>

        <!-- Server-side Flash Messages -->
        <?php if ($this->session->flashdata('error')): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle"></i>
                <span><?= $this->session->flashdata('error') ?></span>
            </div>
        <?php endif; ?>

        <?php if ($this->session->flashdata('success')): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <span><?= $this->session->flashdata('success') ?></span>
            </div>
        <?php endif; ?>

        <!-- Login Form -->
        <form action="<?= base_url('authentication/login') ?>" method="post" id="loginForm" novalidate>
            
            <!-- CSRF Token -->
            <input type="hidden" name="<?= $this->security->get_csrf_token_name() ?>" value="<?= $this->security->get_csrf_hash() ?>">
            
            <!-- Username -->
            <div class="form-group">
                <label for="username">Username <span class="required">*</span></label>
                <input type="text" class="form-control" name="username" id="username" placeholder="Masukkan username" autocomplete="username" value="<?= set_value('username') ?>">
                <div class="error-message" id="usernameError"><i class="fas fa-exclamation-circle"></i><span></span></div>
            </div>
            
            <!-- Password -->
            <div class="form-group">
                <label for="password">Password <span class="required">*</span></label>
                <div class="input-wrapper">
                    <input type="password" class="form-control" name="password" id="password" placeholder="Masukkan password" autocomplete="current-password">
                    <span class="password-toggle" id="togglePassword"><i class="fas fa-eye" id="toggleIcon"></i></span>
                </div>
                <div class="error-message" id="passwordError"><i class="fas fa-exclamation-circle"></i><span></span></div>
            </div>
            
            <!-- Remember Me -->
            <div class="remember-section">
                <input type="checkbox" name="remember_me" id="remember_me" value="1">
                <label for="remember_me">Ingat saya</label>
            </div>
            
            <!-- Submit Button -->
            <button type="submit" class="btn-login" id="btnLogin"><i class="fas fa-sign-in-alt"></i> Masuk</button>
        </form>

        <!-- Demo Credentials -->
        <div class="demo-section">
            <div class="title">Akun Demo</div>
            <div class="demo-credentials">
                <div class="demo-item" data-username="superadmin" data-password="password">
                    <div class="role">Super Admin</div>
                    <div class="cred">superadmin / password</div>
                </div>
                <div class="demo-item" data-username="admin1" data-password="password">
                    <div class="role">Admin</div>
                    <div class="cred">admin1 / password</div>
                </div>
            </div>
        </div>

        <!-- Footer -->
        <div class="footer">
            <p>&copy; <?= date('Y') ?> <strong>SIGAJI</strong> - Capstone Project</p>
        </div>
    </div>
</div>

<!-- External JavaScript -->
<script src="<?= base_url('assets/js/custom/auth/login.js') ?>"></script>

</body>
</html>