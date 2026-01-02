<!-- Main content -->
<section class="content">
    <div class="container-fluid">
        
        <!-- Flash Messages -->
        <?php if ($this->session->flashdata('success')): ?>
        <div class="alert alert-success alert-dismissible">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            <i class="icon fas fa-check"></i> <?= $this->session->flashdata('success') ?>
        </div>
        <?php endif; ?>
        
        <?php if ($this->session->flashdata('error')): ?>
        <div class="alert alert-danger alert-dismissible">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            <i class="icon fas fa-ban"></i> <?= $this->session->flashdata('error') ?>
        </div>
        <?php endif; ?>

        <!-- Statistics Cards -->
        <div class="row mb-3">
            <div class="col-lg-3 col-6">
                <div class="small-box bg-info">
                    <div class="inner">
                        <h3><?= $stats['total'] ?></h3>
                        <p>Total User</p>
                    </div>
                    <div class="icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <a href="#" class="small-box-footer">
                        Semua User <i class="fas fa-arrow-circle-right"></i>
                    </a>
                </div>
            </div>
            
            <div class="col-lg-3 col-6">
                <div class="small-box bg-success">
                    <div class="inner">
                        <h3><?= $stats['aktif'] ?></h3>
                        <p>User Aktif</p>
                    </div>
                    <div class="icon">
                        <i class="fas fa-user-check"></i>
                    </div>
                    <a href="?status=aktif" class="small-box-footer">
                        Lihat Detail <i class="fas fa-arrow-circle-right"></i>
                    </a>
                </div>
            </div>
            
            <div class="col-lg-3 col-6">
                <div class="small-box bg-danger">
                    <div class="inner">
                        <h3><?= $stats['super_admin'] ?></h3>
                        <p>Super Admin</p>
                    </div>
                    <div class="icon">
                        <i class="fas fa-user-shield"></i>
                    </div>
                    <a href="?role=super_admin" class="small-box-footer">
                        Lihat Detail <i class="fas fa-arrow-circle-right"></i>
                    </a>
                </div>
            </div>
            
            <div class="col-lg-3 col-6">
                <div class="small-box bg-primary">
                    <div class="inner">
                        <h3><?= $stats['admin'] ?></h3>
                        <p>Admin</p>
                    </div>
                    <div class="icon">
                        <i class="fas fa-user-tie"></i>
                    </div>
                    <a href="?role=admin" class="small-box-footer">
                        Lihat Detail <i class="fas fa-arrow-circle-right"></i>
                    </a>
                </div>
            </div>
        </div>

        <!-- Filter Card -->
        <div class="row mb-3">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-filter mr-2"></i>Filter Data User
                        </h3>
                        <div class="card-tools">
                            <button type="button" class="btn btn-tool" data-card-widget="collapse">
                                <i class="fas fa-minus"></i>
                            </button>
                        </div>
                    </div>
                    <div class="card-body">
                        <form method="get" action="<?= site_url('users') ?>" id="filterForm">
                            <div class="row">
                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label>Role:</label>
                                        <select name="role" class="form-control">
                                            <option value="all" <?= $filter['role'] == 'all' ? 'selected' : '' ?>>Semua Role</option>
                                            <option value="super_admin" <?= $filter['role'] == 'super_admin' ? 'selected' : '' ?>>Super Admin</option>
                                            <option value="admin" <?= $filter['role'] == 'admin' ? 'selected' : '' ?>>Admin</option>
                                        </select>
                                    </div>
                                </div>
                                
                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label>Status:</label>
                                        <select name="status" class="form-control">
                                            <option value="all" <?= $filter['status'] == 'all' ? 'selected' : '' ?>>Semua Status</option>
                                            <option value="aktif" <?= $filter['status'] == 'aktif' ? 'selected' : '' ?>>Aktif</option>
                                            <option value="non-aktif" <?= $filter['status'] == 'non-aktif' ? 'selected' : '' ?>>Non-Aktif</option>
                                        </select>
                                    </div>
                                </div>
                                
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label>Pencarian:</label>
                                        <input type="text" name="search" class="form-control" 
                                               placeholder="Cari username, nama, atau email..." 
                                               value="<?= $filter['search'] ?>">
                                    </div>
                                </div>
                                
                                <div class="col-md-2">
                                    <div class="form-group">
                                        <label>&nbsp;</label>
                                        <div class="d-flex">
                                            <button type="submit" class="btn btn-primary">
                                                <i class="fas fa-search mr-1"></i>Filter
                                            </button>
                                            <a href="<?= site_url('users') ?>" class="btn btn-secondary ml-2">
                                                <i class="fas fa-redo mr-1"></i>Reset
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main Data Table -->
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-list mr-2"></i>Daftar User Admin
                        </h3>
                        <div class="card-tools">
                            <a href="<?= site_url('users/add') ?>" class="btn btn-primary btn-sm">
                                <i class="fas fa-user-plus mr-1"></i>Tambah Admin
                            </a>
                            <button type="button" class="btn btn-tool" data-card-widget="collapse">
                                <i class="fas fa-minus"></i>
                            </button>
                        </div>
                    </div>
                    
                    <div class="card-body">
                        <div class="table-responsive">
                            <table id="usersTable" class="table table-bordered table-striped table-hover">
                                <thead>
                                    <tr>
                                        <th>No</th>
                                        <th>User</th>
                                        <th>Username</th>
                                        <th>Kontak</th>
                                        <th>Role</th>
                                        <th>Status</th>
                                        <th>Last Login</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (count($users) > 0): ?>
                                        <?php 
                                        $no = 1;
                                        // Default foto fallback - gunakan file AdminLTE yang pasti ada
                                        $default_foto = base_url('assets/adminlte/dist/img/user2-160x160.jpg');
                                        
                                        foreach ($users as $u): 
                                            // =============================================
                                            // FIX: Logika foto user yang benar
                                            // =============================================
                                            $foto_url = $default_foto; // Default
                                            
                                            if (!empty($u->foto) && $u->foto != 'default.png' && $u->foto != 'null') {
                                                $foto_path = FCPATH . 'uploads/users/' . $u->foto;
                                                if (file_exists($foto_path) && is_file($foto_path)) {
                                                    $foto_url = base_url('uploads/users/' . $u->foto);
                                                }
                                            }
                                        ?>
                                            <tr>
                                                <td><?= $no++ ?></td>
                                                <td>
                                                    <div class="user-panel d-flex align-items-center">
                                                        <div class="image">
                                                            <!-- FIXED: Menggunakan $foto_url yang sudah divalidasi -->
                                                            <img src="<?= $foto_url ?>" 
                                                                 class="img-circle elevation-2" 
                                                                 alt="<?= htmlspecialchars($u->nama_lengkap) ?>"
                                                                 style="width: 35px; height: 35px; object-fit: cover;"
                                                                 onerror="this.src='<?= $default_foto ?>'">
                                                        </div>
                                                        <div class="info ml-2">
                                                            <strong><?= htmlspecialchars($u->nama_lengkap) ?></strong>
                                                            <?php if ($u->id == user_id()): ?>
                                                            <span class="badge badge-info badge-sm ml-1">You</span>
                                                            <?php endif; ?>
                                                            <?php if (!empty($u->created_by_name)): ?>
                                                            <br><small class="text-muted">Dibuat: <?= htmlspecialchars($u->created_by_name) ?></small>
                                                            <?php endif; ?>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td>
                                                    <span class="badge badge-secondary"><?= htmlspecialchars($u->username) ?></span>
                                                </td>
                                                <td>
                                                    <small>
                                                        <i class="fas fa-envelope text-muted"></i> <?= htmlspecialchars($u->email) ?><br>
                                                        <i class="fas fa-phone text-muted"></i> <?= htmlspecialchars($u->no_hp) ?>
                                                    </small>
                                                </td>
                                                <td class="text-center">
                                                    <?= role_badge($u->role) ?>
                                                </td>
                                                <td class="text-center">
                                                    <?php if ($u->is_active == 1): ?>
                                                        <span class="badge badge-success">Aktif</span>
                                                    <?php else: ?>
                                                        <span class="badge badge-danger">Non-Aktif</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="text-center">
                                                    <?php if ($u->last_login): ?>
                                                        <small><?= time_ago($u->last_login) ?></small><br>
                                                        <small class="text-muted"><?= date('d/m/Y H:i', strtotime($u->last_login)) ?></small>
                                                    <?php else: ?>
                                                        <small class="text-muted">Belum login</small>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="text-center">
                                                    <?php if ($u->id != user_id()): ?>
                                                        <div class="btn-group" role="group">
                                                            <!-- Detail Button -->
                                                            <button type="button" 
                                                                    class="btn btn-info btn-sm" 
                                                                    onclick="showDetail(<?= $u->id ?>)"
                                                                    title="Detail">
                                                                <i class="fas fa-eye"></i>
                                                            </button>
                                                            
                                                            <!-- Edit Button -->
                                                            <a href="<?= site_url('users/edit/'.$u->id) ?>" 
                                                               class="btn btn-warning btn-sm" 
                                                               title="Edit">
                                                                <i class="fas fa-edit"></i>
                                                            </a>
                                                            
                                                            <!-- Reset Password Button -->
                                                            <button type="button" 
                                                                    class="btn btn-secondary btn-sm" 
                                                                    onclick="showResetPassword(<?= $u->id ?>, '<?= htmlspecialchars($u->username, ENT_QUOTES) ?>')"
                                                                    title="Reset Password">
                                                                <i class="fas fa-key"></i>
                                                            </button>
                                                            
                                                            <!-- Toggle Status Button -->
                                                            <button type="button"
                                                                    class="btn btn-<?= $u->is_active == 1 ? 'dark' : 'success' ?> btn-sm" 
                                                                    onclick="toggleStatus(<?= $u->id ?>, '<?= htmlspecialchars($u->username, ENT_QUOTES) ?>', <?= $u->is_active ?>)"
                                                                    title="<?= $u->is_active == 1 ? 'Non-Aktifkan' : 'Aktifkan' ?>">
                                                                <i class="fas fa-<?= $u->is_active == 1 ? 'ban' : 'check' ?>"></i>
                                                            </button>
                                                            
                                                            <!-- Delete Button -->
                                                            <button type="button" 
                                                                    class="btn btn-danger btn-sm" 
                                                                    onclick="showDeleteUser(<?= $u->id ?>, '<?= htmlspecialchars($u->username, ENT_QUOTES) ?>', '<?= $u->role ?>')"
                                                                    title="Hapus">
                                                                <i class="fas fa-trash"></i>
                                                            </button>
                                                        </div>
                                                    <?php else: ?>
                                                        <a href="<?= site_url('dashboard/profile') ?>" 
                                                           class="btn btn-primary btn-sm">
                                                            <i class="fas fa-user-edit"></i> Edit Profil
                                                        </a>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </div>
</section>

<!-- Detail Modal -->
<div class="modal fade" id="detailModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header bg-info">
                <h5 class="modal-title text-white">
                    <i class="fas fa-user-circle mr-2"></i>Detail User
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <div class="modal-body" id="detailContent">
                <div class="text-center">
                    <div class="spinner-border text-info" role="status">
                        <span class="sr-only">Loading...</span>
                    </div>
                    <p class="mt-2">Memuat detail user...</p>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">
                    <i class="fas fa-times mr-1"></i>Tutup
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Delete Modal -->
<div class="modal fade" id="deleteModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header bg-danger">
                <h4 class="modal-title text-white">
                    <i class="fas fa-exclamation-triangle"></i> Konfirmasi Hapus User
                </h4>
                <button type="button" class="close text-white" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="text-center mb-3">
                    <i class="fas fa-user-times fa-3x text-danger"></i>
                </div>
                
                <p class="text-center mb-3">Anda akan menghapus user:</p>
                
                <div class="alert alert-warning text-center">
                    <h5 class="mb-0">
                        <i class="fas fa-user"></i> <strong id="deleteUsername"></strong>
                    </h5>
                </div>
                
                <div class="alert alert-info">
                    <h6><i class="fas fa-info-circle"></i> Yang Akan Terjadi:</h6>
                    <ul class="mb-0 pl-3">
                        <li>User dinonaktifkan dari sistem</li>
                        <li>Tidak bisa login lagi</li>
                        <li>Data tetap tersimpan</li>
                    </ul>
                </div>
            </div>
            <div class="modal-footer justify-content-between">
                <button type="button" class="btn btn-default" data-dismiss="modal">
                    <i class="fas fa-times"></i> Batal
                </button>
                <a href="#" id="confirmDeleteBtn" class="btn btn-danger">
                    <i class="fas fa-trash"></i> Ya, Hapus User
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Reset Password Modal -->
<div class="modal fade" id="resetPasswordModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header bg-warning">
                <h4 class="modal-title text-dark">
                    <i class="fas fa-key"></i> Reset Password
                </h4>
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="text-center mb-3">
                    <i class="fas fa-lock-open fa-3x text-warning"></i>
                </div>
                
                <p class="text-center mb-3">Reset password untuk user:</p>
                
                <div class="alert alert-secondary text-center">
                    <h5 class="mb-0">
                        <i class="fas fa-user"></i> <strong id="resetUsername"></strong>
                    </h5>
                </div>
                
                <div class="alert alert-info">
                    <h6><i class="fas fa-info-circle"></i> Proses Reset:</h6>
                    <ul class="mb-0 pl-3">
                        <li>Password baru digenerate otomatis</li>
                        <li>Dikirim ke email user</li>
                        <li>User ganti password saat login</li>
                    </ul>
                </div>
            </div>
            <div class="modal-footer justify-content-between">
                <button type="button" class="btn btn-default" data-dismiss="modal">
                    <i class="fas fa-times"></i> Batal
                </button>
                <a href="#" id="confirmResetBtn" class="btn btn-warning">
                    <i class="fas fa-key"></i> Reset Password
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Custom CSS -->
<style>
/* Small Box Styling */
.small-box {
    border-radius: 0.25rem;
    box-shadow: 0 0 1px rgba(0,0,0,.125), 0 1px 3px rgba(0,0,0,.2);
    display: block;
    margin-bottom: 20px;
    position: relative;
}

.small-box > .inner {
    padding: 15px;
}

.small-box > .small-box-footer {
    background-color: rgba(0,0,0,.1);
    color: rgba(255,255,255,.8);
    display: block;
    padding: 3px 0;
    position: relative;
    text-align: center;
    text-decoration: none;
    z-index: 10;
}

.small-box .icon {
    color: rgba(0,0,0,.15);
    z-index: 0;
}

.small-box .icon > i {
    font-size: 70px;
    position: absolute;
    right: 15px;
    top: 15px;
    transition: transform .3s linear;
}

.small-box:hover .icon > i {
    transform: scale(1.1);
}

.small-box h3 {
    font-size: 2.2rem;
    font-weight: 700;
    margin: 0 0 10px;
}

.small-box p {
    font-size: 1rem;
}

/* User Panel in Table */
.user-panel {
    display: flex;
    align-items: center;
}

.user-panel .image img {
    width: 35px;
    height: 35px;
}

/* Button Group */
.btn-group .btn {
    margin: 0 1px;
}

.btn-sm {
    padding: 0.25rem 0.5rem;
    font-size: 0.875rem;
}

/* Table Styling */
.table td {
    vertical-align: middle;
}

/* Badge Styling */
.badge-sm {
    font-size: 0.7em;
    padding: 0.25em 0.4em;
}
</style>

<!-- JavaScript -->
<script>
// =============================================
// GLOBAL FUNCTIONS
// =============================================

// Show Detail Modal
function showDetail(userId) {
    console.log('Show detail for user:', userId);
    
    var detailContent = document.getElementById('detailContent');
    detailContent.innerHTML = '<div class="text-center"><div class="spinner-border text-info" role="status"><span class="sr-only">Loading...</span></div><p class="mt-2">Memuat detail user...</p></div>';
    
    if (typeof jQuery !== 'undefined' && jQuery.fn.modal) {
        jQuery('#detailModal').modal('show');
    } else {
        var modal = document.getElementById('detailModal');
        modal.classList.add('show');
        modal.style.display = 'block';
        document.body.classList.add('modal-open');
    }
    
    var xhr = new XMLHttpRequest();
    xhr.open('GET', '<?= site_url("users/detail_ajax/") ?>' + userId, true);
    xhr.onreadystatechange = function() {
        if (xhr.readyState === 4) {
            if (xhr.status === 200) {
                detailContent.innerHTML = xhr.responseText;
            } else {
                detailContent.innerHTML = '<div class="alert alert-danger"><h5><i class="fas fa-ban"></i> Error!</h5>Gagal memuat detail user.</div>';
            }
        }
    };
    xhr.send();
}

// Show Reset Password Modal
function showResetPassword(userId, username) {
    console.log('Reset password for:', userId, username);
    
    document.getElementById('resetUsername').textContent = username;
    document.getElementById('confirmResetBtn').href = '<?= site_url("users/reset_password/") ?>' + userId;
    
    if (typeof jQuery !== 'undefined' && jQuery.fn.modal) {
        jQuery('#resetPasswordModal').modal('show');
    } else {
        var modal = document.getElementById('resetPasswordModal');
        modal.classList.add('show');
        modal.style.display = 'block';
        document.body.classList.add('modal-open');
    }
}

// Toggle Status
function toggleStatus(userId, username, currentStatus) {
    console.log('Toggle status for:', userId, username, 'Current:', currentStatus);
    
    var action = currentStatus == 1 ? 'non-aktifkan' : 'aktifkan';
    
    if (typeof Swal !== 'undefined') {
        Swal.fire({
            title: 'Ubah Status User?',
            html: '<p>Anda akan <strong>' + action + '</strong> user:<br><strong>' + username + '</strong></p>',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: currentStatus == 1 ? '#6c757d' : '#28a745',
            confirmButtonText: '<i class="fas fa-' + (currentStatus == 1 ? 'ban' : 'check') + '"></i> Ya, ' + action,
            cancelButtonText: 'Batal'
        }).then(function(result) {
            if (result.isConfirmed) {
                window.location.href = '<?= site_url("users/toggle_status/") ?>' + userId;
            }
        });
    } else {
        if (confirm('Yakin ingin ' + action + ' user ' + username + '?')) {
            window.location.href = '<?= site_url("users/toggle_status/") ?>' + userId;
        }
    }
}

// Show Delete User Modal
function showDeleteUser(userId, username, role) {
    console.log('Delete user:', userId, username, role);
    
    if (role === 'super_admin') {
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                title: 'PERHATIAN!',
                html: '<div class="alert alert-danger"><i class="fas fa-exclamation-triangle"></i> Anda akan menghapus <strong>Super Admin</strong>!</div><p>User: <strong>' + username + '</strong></p><p class="text-danger">Pastikan masih ada Super Admin lain yang aktif.</p>',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
                confirmButtonText: '<i class="fas fa-trash"></i> Ya, Hapus Super Admin',
                cancelButtonText: 'Batal'
            }).then(function(result) {
                if (result.isConfirmed) {
                    showDeleteModal(userId, username, true);
                }
            });
        } else {
            if (confirm('PERHATIAN: Anda akan menghapus Super Admin!\n\nUser: ' + username + '\n\nLanjutkan?')) {
                window.location.href = '<?= site_url("users/delete/") ?>' + userId;
            }
        }
        return;
    }
    
    showDeleteModal(userId, username, false);
}

// Show Delete Modal
function showDeleteModal(userId, username, isSuperAdmin) {
    var usernameDisplay = username;
    if (isSuperAdmin) {
        usernameDisplay = username + ' <span class="badge badge-danger ml-2">Super Admin</span>';
    }
    
    document.getElementById('deleteUsername').innerHTML = usernameDisplay;
    document.getElementById('confirmDeleteBtn').href = '<?= site_url("users/delete/") ?>' + userId;
    
    if (typeof jQuery !== 'undefined' && jQuery.fn.modal) {
        jQuery('#deleteModal').modal('show');
    } else {
        var modal = document.getElementById('deleteModal');
        modal.classList.add('show');
        modal.style.display = 'block';
        document.body.classList.add('modal-open');
    }
}

// =============================================
// DOCUMENT READY
// =============================================
document.addEventListener('DOMContentLoaded', function() {
    console.log('=== Users Index v2.1 Ready ===');
    
    // Auto-dismiss alerts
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

// jQuery features
if (typeof jQuery !== 'undefined') {
    jQuery(document).ready(function($) {
        // Initialize tooltips
        if (typeof $.fn.tooltip !== 'undefined') {
            $('[title]').tooltip();
        }
        
        // Initialize DataTable
        if ($.fn.DataTable) {
            if ($.fn.DataTable.isDataTable('#usersTable')) {
                $('#usersTable').DataTable().destroy();
            }
            
            $('#usersTable').DataTable({
                "responsive": true,
                "lengthChange": true,
                "autoWidth": false,
                "processing": true,
                "stateSave": true,
                "order": [],
                "pageLength": 25,
                "lengthMenu": [[10, 25, 50, 100, -1], [10, 25, 50, 100, "Semua"]],
                "language": {
                    "processing": "Sedang memproses...",
                    "lengthMenu": "Tampilkan _MENU_ data per halaman",
                    "zeroRecords": "Data tidak ditemukan",
                    "info": "Menampilkan _START_ sampai _END_ dari _TOTAL_ data",
                    "infoEmpty": "Menampilkan 0 sampai 0 dari 0 data",
                    "infoFiltered": "(disaring dari _MAX_ total data)",
                    "search": "Cari:",
                    "paginate": {
                        "first": "Pertama",
                        "last": "Terakhir",
                        "next": "Selanjutnya",
                        "previous": "Sebelumnya"
                    }
                },
                "columnDefs": [
                    { "targets": [0], "orderable": false },
                    { "targets": [7], "orderable": false }
                ]
            });
        }
    });
}

console.log('✅ User management functions loaded!');
</script>