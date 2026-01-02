<!-- Content Wrapper -->
<div class="content-wrapper">
    
    <!-- Content Header -->
    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1><i class="fas fa-user-circle"></i> <?= $page_title ?></h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="<?= base_url('dashboard') ?>">Dashboard</a></li>
                        <?php foreach ($breadcrumb as $label): ?>
                            <li class="breadcrumb-item<?= $label == end($breadcrumb) ? ' active' : '' ?>"><?= $label ?></li>
                        <?php endforeach; ?>
                    </ol>
                </div>
            </div>
        </div>
    </section>

    <!-- Main content -->
    <section class="content">
        <div class="container-fluid">
            
            <!-- User Info Card -->
            <div class="row">
                
                <!-- Left Column - Profile -->
                <div class="col-md-4">
                    <div class="card card-primary card-outline">
                        <div class="card-body box-profile">
                            
                            <div class="text-center">
                                <?php if ($user->foto && $user->foto != 'default.png'): ?>
                                    <img class="profile-user-img img-fluid img-circle" 
                                         src="<?= base_url('uploads/users/' . $user->foto) ?>" 
                                         alt="<?= $user->nama_lengkap ?>">
                                <?php else: ?>
                                    <div class="profile-user-img img-fluid img-circle" 
                                         style="width: 128px; height: 128px; margin: 0 auto; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); display: flex; align-items: center; justify-content: center; border: 3px solid #adb5bd;">
                                        <span style="font-size: 48px; color: white; font-weight: bold;">
                                            <?= strtoupper(substr($user->nama_lengkap, 0, 1)) ?>
                                        </span>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <h3 class="profile-username text-center mt-3"><?= $user->nama_lengkap ?></h3>

                            <p class="text-muted text-center">
                                <?php if ($user->role == 'super_admin'): ?>
                                    <span class="badge badge-danger">Super Admin</span>
                                <?php else: ?>
                                    <span class="badge badge-info">Admin</span>
                                <?php endif; ?>
                                
                                <?php if ($user->is_active == 1): ?>
                                    <span class="badge badge-success">Aktif</span>
                                <?php else: ?>
                                    <span class="badge badge-secondary">Non-Aktif</span>
                                <?php endif; ?>
                            </p>

                            <ul class="list-group list-group-unbordered mb-3">
                                <li class="list-group-item">
                                    <b><i class="fas fa-user mr-1"></i> Username</b>
                                    <a class="float-right"><?= $user->username ?></a>
                                </li>
                                <li class="list-group-item">
                                    <b><i class="fas fa-envelope mr-1"></i> Email</b>
                                    <a class="float-right"><?= $user->email ?></a>
                                </li>
                                <li class="list-group-item">
                                    <b><i class="fas fa-phone mr-1"></i> No HP</b>
                                    <a class="float-right"><?= $user->no_hp ?></a>
                                </li>
                                <li class="list-group-item">
                                    <b><i class="fas fa-calendar mr-1"></i> Terdaftar</b>
                                    <a class="float-right">
                                        <?= date('d/m/Y H:i', strtotime($user->created_at)) ?> WIB
                                    </a>
                                </li>
                                <?php if ($user->last_login): ?>
                                <li class="list-group-item">
                                    <b><i class="fas fa-sign-in-alt mr-1"></i> Login Terakhir</b>
                                    <a class="float-right">
                                        <?= date('d/m/Y H:i', strtotime($user->last_login)) ?> WIB
                                    </a>
                                </li>
                                <?php endif; ?>
                            </ul>

                            <a href="<?= site_url('users/edit/' . $user->id) ?>" class="btn btn-warning btn-block">
                                <i class="fas fa-edit"></i> <b>Edit User</b>
                            </a>
                            
                            <a href="<?= site_url('users/reset_password/' . $user->id) ?>" 
                               class="btn btn-info btn-block" 
                               onclick="return confirm('Apakah Anda yakin ingin mereset password user ini? Password baru akan ditampilkan setelah direset.')">
                                <i class="fas fa-key"></i> <b>Reset Password</b>
                            </a>
                            
                            <?php if ($user->is_active == 1): ?>
                                <a href="<?= site_url('users/toggle_status/' . $user->id) ?>" 
                                   class="btn btn-secondary btn-block" 
                                   onclick="return confirm('Apakah Anda yakin ingin menonaktifkan user ini?')">
                                    <i class="fas fa-ban"></i> <b>Nonaktifkan User</b>
                                </a>
                            <?php else: ?>
                                <a href="<?= site_url('users/toggle_status/' . $user->id) ?>" 
                                   class="btn btn-success btn-block" 
                                   onclick="return confirm('Apakah Anda yakin ingin mengaktifkan user ini?')">
                                    <i class="fas fa-check-circle"></i> <b>Aktifkan User</b>
                                </a>
                            <?php endif; ?>
                            
                            <a href="<?= site_url('users') ?>" class="btn btn-default btn-block">
                                <i class="fas fa-arrow-left"></i> <b>Kembali</b>
                            </a>
                        </div>
                    </div>
                </div>
                
                <!-- Right Column - Activity Log -->
                <div class="col-md-8">
                    <div class="card">
                        <div class="card-header bg-info">
                            <h3 class="card-title">
                                <i class="fas fa-history"></i> Aktivitas Terakhir
                            </h3>
                        </div>
                        <div class="card-body p-0">
                            
                            <?php if (!empty($activities)): ?>
                            <div class="table-responsive">
                                <table class="table table-striped table-hover mb-0">
                                    <thead>
                                        <tr>
                                            <th style="width: 150px;">Waktu</th>
                                            <th style="width: 100px;">Tipe</th>
                                            <th>Deskripsi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($activities as $activity): ?>
                                        <tr>
                                            <td>
                                                <small>
                                                    <i class="fas fa-clock text-muted"></i>
                                                    <?= date('d/m/Y H:i', strtotime($activity->created_at)) ?>
                                                </small>
                                            </td>
                                            <td>
                                                <?php
                                                $badge_color = 'secondary';
                                                $icon = 'circle';
                                                
                                                switch($activity->action) {
                                                    case 'login':
                                                        $badge_color = 'success';
                                                        $icon = 'sign-in-alt';
                                                        break;
                                                    case 'logout':
                                                        $badge_color = 'warning';
                                                        $icon = 'sign-out-alt';
                                                        break;
                                                    case 'create':
                                                    case 'insert':
                                                        $badge_color = 'primary';
                                                        $icon = 'plus-circle';
                                                        break;
                                                    case 'update':
                                                        $badge_color = 'info';
                                                        $icon = 'edit';
                                                        break;
                                                    case 'delete':
                                                        $badge_color = 'danger';
                                                        $icon = 'trash';
                                                        break;
                                                }
                                                ?>
                                                <span class="badge badge-<?= $badge_color ?>">
                                                    <i class="fas fa-<?= $icon ?>"></i>
                                                    <?= ucfirst($activity->action) ?>
                                                </span>
                                            </td>
                                            <td>
                                                <small><?= $activity->description ?></small>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            <?php else: ?>
                            <div class="p-4 text-center text-muted">
                                <i class="fas fa-info-circle fa-3x mb-3"></i>
                                <p>Belum ada aktivitas tercatat</p>
                            </div>
                            <?php endif; ?>
                            
                        </div>
                        <div class="card-footer text-muted">
                            <small>
                                <i class="fas fa-info-circle"></i>
                                Menampilkan 50 aktivitas terakhir
                            </small>
                        </div>
                    </div>
                    
                    <!-- Stats Card -->
                    <div class="row">
                        <div class="col-md-6">
                            <div class="info-box bg-gradient-success">
                                <span class="info-box-icon"><i class="fas fa-check-circle"></i></span>
                                <div class="info-box-content">
                                    <span class="info-box-text">Status Akun</span>
                                    <span class="info-box-number">
                                        <?= $user->is_active == 1 ? 'Aktif' : 'Non-Aktif' ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="info-box bg-gradient-info">
                                <span class="info-box-icon"><i class="fas fa-user-shield"></i></span>
                                <div class="info-box-content">
                                    <span class="info-box-text">Role / Hak Akses</span>
                                    <span class="info-box-number">
                                        <?= $user->role == 'super_admin' ? 'Super Admin' : 'Admin' ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Info Box -->
                    <div class="alert alert-info">
                        <h5><i class="icon fas fa-info-circle"></i> Informasi User</h5>
                        <ul class="mb-0">
                            <li><strong>Super Admin:</strong> Memiliki akses penuh ke semua fitur termasuk kelola user admin</li>
                            <li><strong>Admin:</strong> Dapat mengelola karyawan, absensi, dan penggajian</li>
                            <li><strong>Status Non-Aktif:</strong> User tidak dapat login ke sistem</li>
                            <li><strong>Reset Password:</strong> Akan membuat password baru secara random</li>
                        </ul>
                    </div>
                </div>
                
            </div>

        </div>
    </section>
</div>

<style>
.profile-user-img {
    border: 3px solid #adb5bd;
    margin: 0 auto;
    padding: 3px;
    width: 100px;
}

.info-box {
    min-height: 80px;
}

.info-box-icon {
    display: flex;
    align-items: center;
    justify-content: center;
}
</style>