<body class="bg-primary">
    <div id="layoutAuthentication">
        <div id="layoutAuthentication_content">
            <main>
                <div class="container">
                    <div class="row justify-content-center">
                        <div class="col-lg-7">
                            <div class="card shadow-lg border-0 rounded-lg mt-5">
                                <div class="card-header">
                                    <h3 class="text-center font-weight-light my-4">Create Account</h3>
                                </div>
                                <div class="card-body">
                                    <!-- Flash Message Error -->
                                    <?php if (!empty($error)): ?>
                                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                            <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                        </div>
                                    <?php endif; ?>

                                    <!-- Flash Message Success -->
                                    <?php if (!empty($success)): ?>
                                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                                            <i class="fas fa-check-circle"></i> <?php echo $success; ?>
                                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                        </div>
                                    <?php endif; ?>

                                    <!-- Form Register -->
                                    <?php echo form_open('auth/do_register', ['method' => 'POST']); ?>
                                        
                                        <!-- Username Field -->
                                        <div class="form-floating mb-3">
                                            <input 
                                                class="form-control" 
                                                id="inputUsername" 
                                                type="text" 
                                                name="username" 
                                                placeholder="Username" 
                                                value="<?php echo set_value('username'); ?>" 
                                                required 
                                            />
                                            <label for="inputUsername">Username</label>
                                        </div>

                                        <!-- Email Field -->
                                        <div class="form-floating mb-3">
                                            <input 
                                                class="form-control" 
                                                id="inputEmail" 
                                                type="email" 
                                                name="email" 
                                                placeholder="name@example.com" 
                                                value="<?php echo set_value('email'); ?>" 
                                                required 
                                            />
                                            <label for="inputEmail">Email Address</label>
                                        </div>

                                        <!-- Password Field -->
                                        <div class="form-floating mb-3">
                                            <input 
                                                class="form-control" 
                                                id="inputPassword" 
                                                type="password" 
                                                name="password" 
                                                placeholder="Create a password" 
                                                required 
                                            />
                                            <label for="inputPassword">Password</label>
                                            <small class="text-muted">Minimal 6 karakter</small>
                                        </div>

                                        <!-- Confirm Password Field -->
                                        <div class="form-floating mb-3">
                                            <input 
                                                class="form-control" 
                                                id="inputPasswordConfirm" 
                                                type="password" 
                                                name="confirm_password" 
                                                placeholder="Confirm your password" 
                                                required 
                                            />
                                            <label for="inputPasswordConfirm">Confirm Password</label>
                                        </div>

                                        <!-- Submit Button -->
                                        <div class="mt-4 mb-0">
                                            <div class="d-grid">
                                                <button type="submit" class="btn btn-primary btn-block">
                                                    <i class="fas fa-user-plus"></i> Create Account
                                                </button>
                                            </div>
                                        </div>

                                    <?php echo form_close(); ?>
                                </div>

                                <!-- Link ke Login -->
                                <div class="card-footer text-center py-3">
                                    <div class="small">
                                        <a href="<?php echo base_url('auth/login'); ?>">
                                            Have an account? Go to login
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>
</body>