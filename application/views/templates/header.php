<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Sistem Penggajian Nasi Cokot - Aplikasi Manajemen Payroll">
    <meta name="author" content="Nasi Cokot">
    <title><?= isset($page_title) ? $page_title . ' - ' : '' ?>Sistem Penggajian Nasi Cokot</title>

    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="<?= base_url('assets/adminlte/dist/img/AdminLTELogo.png') ?>">
    
    <!-- Google Font: Source Sans Pro -->
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:300,400,400i,700&display=fallback">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="<?= base_url('assets/adminlte/plugins/fontawesome-free/css/all.min.css') ?>">
    
    <!-- Ionicons -->
    <link rel="stylesheet" href="https://code.ionicframework.com/ionicons/2.0.1/css/ionicons.min.css">
    
    <!-- overlayScrollbars -->
    <link rel="stylesheet" href="<?= base_url('assets/adminlte/plugins/overlayScrollbars/css/OverlayScrollbars.min.css') ?>">
    
    <!-- DataTables CSS -->
    <link rel="stylesheet" href="<?= base_url('assets/adminlte/plugins/datatables-bs4/css/dataTables.bootstrap4.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/adminlte/plugins/datatables-responsive/css/responsive.bootstrap4.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/adminlte/plugins/datatables-buttons/css/buttons.bootstrap4.min.css') ?>">
    
    <!-- Select2 -->
    <link rel="stylesheet" href="<?= base_url('assets/adminlte/plugins/select2/css/select2.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/adminlte/plugins/select2-bootstrap4-theme/select2-bootstrap4.min.css') ?>">
    
    <!-- Daterange picker -->
    <link rel="stylesheet" href="<?= base_url('assets/adminlte/plugins/daterangepicker/daterangepicker.css') ?>">
    
    <!-- Tempusdominus Bootstrap 4 -->
    <link rel="stylesheet" href="<?= base_url('assets/adminlte/plugins/tempusdominus-bootstrap-4/css/tempusdominus-bootstrap-4.min.css') ?>">
    
    <!-- SweetAlert2 -->
    <link rel="stylesheet" href="<?= base_url('assets/adminlte/plugins/sweetalert2-theme-bootstrap-4/bootstrap-4.min.css') ?>">
    
    <!-- Toastr -->
    <link rel="stylesheet" href="<?= base_url('assets/adminlte/plugins/toastr/toastr.min.css') ?>">
    
    <!-- Theme style -->
    <link rel="stylesheet" href="<?= base_url('assets/adminlte/dist/css/adminlte.min.css') ?>">
    
    <!-- Custom CSS -->
    <style>
        .nav-sidebar .nav-header {
            padding: 0.75rem 1rem 0.5rem;
            font-size: 0.75rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #a0aec0;
        }
        
        .nav-sidebar .nav-link {
            border-radius: 0.375rem;
            margin: 0.125rem 0.5rem;
            padding: 0.625rem 1rem;
            transition: all 0.2s ease;
        }
        
        .nav-sidebar .nav-link:hover {
            background-color: rgba(255, 255, 255, 0.1);
        }
        
        .nav-sidebar .nav-link.active {
            background-color: #3498db;
            box-shadow: 0 4px 6px rgba(52, 152, 219, 0.4);
        }
        
        .nav-sidebar .nav-treeview > .nav-item > .nav-link {
            padding-left: 2rem;
        }
        
        .sidebar .nav-link .badge {
            font-size: 0.65rem;
            padding: 0.25rem 0.5rem;
        }
        
        .user-panel {
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .user-panel .info a {
            font-weight: 600;
        }
        
        .brand-link {
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            background-color: #2c3e50;
        }
        
        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.1); }
            100% { transform: scale(1); }
        }
        
        .pulse-animation {
            animation: pulse 2s infinite;
        }
        
        .sidebar::-webkit-scrollbar {
            width: 6px;
        }
        
        .sidebar::-webkit-scrollbar-thumb {
            background-color: rgba(255, 255, 255, 0.2);
            border-radius: 3px;
        }
        
        .navbar-nav .dropdown-menu {
            min-width: 300px;
        }
        
        .dropdown-item-title {
            font-size: 0.875rem;
            font-weight: 600;
        }
        
        .dropdown-item-desc {
            font-size: 0.75rem;
            color: #6c757d;
        }
    </style>
</head>
<?php
// ============================================
// INLINE HELPER FUNCTION - Tidak perlu load helper terpisah
// ============================================
if (!function_exists('_get_user_photo')) {
    function _get_user_photo($foto = null) {
        $CI =& get_instance();
        $default = 'default-avatar.png';
        
        if (empty($foto) || trim($foto) === '') {
            return base_url('uploads/users/' . $default);
        }
        
        $foto = basename($foto);
        $file_path = FCPATH . 'uploads/users/' . $foto;
        
        if (!file_exists($file_path)) {
            return base_url('uploads/users/' . $default);
        }
        
        return base_url('uploads/users/' . $foto);
    }
}

// Get user photo URL
$user_foto = $this->session->userdata('foto');
$user_photo_url = _get_user_photo($user_foto);
?>
<body class="hold-transition sidebar-mini layout-fixed layout-navbar-fixed">
<div class="wrapper">

    <!-- Preloader -->
    <div class="preloader flex-column justify-content-center align-items-center" style="height: 100vh;">
        <i class="fas fa-utensils fa-3x text-primary animation__shake"></i>
        <p class="mt-2 text-muted">Memuat...</p>
    </div>

    <!-- Navbar -->
    <nav class="main-header navbar navbar-expand navbar-white navbar-light">
        <!-- Left navbar links -->
        <ul class="navbar-nav">
            <li class="nav-item">
                <a class="nav-link" data-widget="pushmenu" href="#" role="button">
                    <i class="fas fa-bars"></i>
                </a>
            </li>
            <li class="nav-item d-none d-sm-inline-block">
                <a href="<?= base_url('dashboard') ?>" class="nav-link">
                    <i class="fas fa-home mr-1"></i> Home
                </a>
            </li>
            <li class="nav-item d-none d-md-inline-block">
                <a href="<?= base_url('kehadiran/add') ?>" class="nav-link">
                    <i class="fas fa-calendar-plus mr-1"></i> Input Kehadiran
                </a>
            </li>
        </ul>

        <!-- Right navbar links -->
        <ul class="navbar-nav ml-auto">
            <!-- Search -->
            <li class="nav-item">
                <a class="nav-link" data-widget="navbar-search" href="#" role="button">
                    <i class="fas fa-search"></i>
                </a>
                <div class="navbar-search-block">
                    <form class="form-inline" action="<?= base_url('search') ?>" method="get">
                        <div class="input-group input-group-sm">
                            <input class="form-control form-control-navbar" type="search" name="q" placeholder="Cari karyawan, gaji..." aria-label="Search">
                            <div class="input-group-append">
                                <button class="btn btn-navbar" type="submit">
                                    <i class="fas fa-search"></i>
                                </button>
                                <button class="btn btn-navbar" type="button" data-widget="navbar-search">
                                    <i class="fas fa-times"></i>
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </li>

            <!-- Notifications Dropdown Menu -->
            <li class="nav-item dropdown">
                <a class="nav-link" data-toggle="dropdown" href="#">
                    <i class="far fa-bell"></i>
                    <?php 
                    $pending_count = 0;
                    if($pending_count > 0): 
                    ?>
                    <span class="badge badge-danger navbar-badge pulse-animation"><?= $pending_count ?></span>
                    <?php endif; ?>
                </a>
                <div class="dropdown-menu dropdown-menu-lg dropdown-menu-right">
                    <span class="dropdown-item dropdown-header">Notifikasi</span>
                    <div class="dropdown-divider"></div>
                    <a href="<?= base_url('penggajian?status=draft') ?>" class="dropdown-item">
                        <i class="fas fa-file-invoice-dollar mr-2 text-warning"></i>
                        <span class="dropdown-item-title">Gaji Pending</span>
                        <span class="float-right text-muted text-sm">
                            <span class="badge badge-warning">0</span>
                        </span>
                    </a>
                    <div class="dropdown-divider"></div>
                    <a href="<?= base_url('pinjaman?status=aktif') ?>" class="dropdown-item">
                        <i class="fas fa-hand-holding-usd mr-2 text-info"></i>
                        <span class="dropdown-item-title">Pinjaman Aktif</span>
                        <span class="float-right text-muted text-sm">
                            <span class="badge badge-info">0</span>
                        </span>
                    </a>
                    <div class="dropdown-divider"></div>
                    <a href="<?= base_url('notifications') ?>" class="dropdown-item dropdown-footer">
                        <i class="fas fa-eye mr-1"></i> Lihat Semua Notifikasi
                    </a>
                </div>
            </li>

            <!-- Quick Actions -->
            <li class="nav-item dropdown">
                <a class="nav-link" data-toggle="dropdown" href="#" title="Aksi Cepat">
                    <i class="fas fa-bolt"></i>
                </a>
                <div class="dropdown-menu dropdown-menu-right">
                    <span class="dropdown-item dropdown-header">Aksi Cepat</span>
                    <div class="dropdown-divider"></div>
                    <a href="<?= base_url('kehadiran/add') ?>" class="dropdown-item">
                        <i class="fas fa-calendar-plus mr-2 text-success"></i> Input Kehadiran
                    </a>
                    <a href="<?= base_url('karyawan/tambah') ?>" class="dropdown-item">
                        <i class="fas fa-user-plus mr-2 text-primary"></i> Tambah Karyawan
                    </a>
                    <a href="<?= base_url('pinjaman/tambah') ?>" class="dropdown-item">
                        <i class="fas fa-hand-holding-usd mr-2 text-info"></i> Tambah Pinjaman
                    </a>
                    <a href="<?= base_url('penggajian/proses') ?>" class="dropdown-item">
                        <i class="fas fa-calculator mr-2 text-warning"></i> Proses Gaji
                    </a>
                </div>
            </li>

            <!-- Fullscreen -->
            <li class="nav-item d-none d-md-inline-block">
                <a class="nav-link" data-widget="fullscreen" href="#" role="button" title="Fullscreen">
                    <i class="fas fa-expand-arrows-alt"></i>
                </a>
            </li>

            <!-- Date & Time -->
            <li class="nav-item d-none d-lg-inline-block">
                <span class="nav-link text-muted" id="current-datetime">
                    <i class="far fa-clock mr-1"></i>
                    <span id="live-time"><?= date('d M Y, H:i') ?></span> WIB
                </span>
            </li>

            <!-- User Dropdown -->
            <li class="nav-item dropdown">
                <a class="nav-link" data-toggle="dropdown" href="#">
                    <img src="<?= $user_photo_url ?>" 
                         class="img-circle elevation-1" 
                         alt="User" 
                         style="width: 28px; height: 28px; object-fit: cover;"
                         onerror="this.src='<?= base_url('assets/adminlte/dist/img/user2-160x160.jpg') ?>'">
                    <span class="d-none d-md-inline-block ml-1">
                        <?= $this->session->userdata('nama_lengkap') ?>
                    </span>
                </a>
                <div class="dropdown-menu dropdown-menu-right">
                    <div class="dropdown-item-text text-center py-2">
                        <img src="<?= $user_photo_url ?>" 
                             class="img-circle mb-2" 
                             alt="User" 
                             style="width: 60px; height: 60px; object-fit: cover;"
                             onerror="this.src='<?= base_url('assets/adminlte/dist/img/user2-160x160.jpg') ?>'">
                        <p class="mb-0 font-weight-bold"><?= $this->session->userdata('nama_lengkap') ?></p>
                        <small class="text-muted">
                            <?= $this->session->userdata('role') == 'super_admin' ? 'Super Administrator' : 'Administrator' ?>
                        </small>
                    </div>
                    <div class="dropdown-divider"></div>
                    <a href="<?= base_url('profile') ?>" class="dropdown-item">
                        <i class="fas fa-user mr-2"></i> Profil Saya
                    </a>
                    <a href="<?= base_url('profile/password') ?>" class="dropdown-item">
                        <i class="fas fa-key mr-2"></i> Ubah Password
                    </a>
                    <?php if($this->session->userdata('role') == 'super_admin'): ?>
                    <a href="<?= base_url('settings') ?>" class="dropdown-item">
                        <i class="fas fa-cog mr-2"></i> Pengaturan
                    </a>
                    <?php endif; ?>
                    <div class="dropdown-divider"></div>
                    <a href="<?= base_url('auth/logout') ?>" class="dropdown-item text-danger" onclick="return confirm('Yakin ingin keluar dari sistem?')">
                        <i class="fas fa-sign-out-alt mr-2"></i> Logout
                    </a>
                </div>
            </li>
        </ul>
    </nav>
    <!-- /.navbar -->

    <!-- Main Sidebar Container -->
    <aside class="main-sidebar sidebar-dark-primary elevation-4">
        <!-- Brand Logo -->
        <a href="<?= base_url('dashboard') ?>" class="brand-link text-center">
            <i class="fas fa-utensils brand-image" style="font-size: 1.5rem;"></i>
            <span class="brand-text font-weight-bold">NASI COKOT</span>
        </a>

        <!-- Sidebar -->
        <div class="sidebar">
            <!-- Sidebar user panel -->
            <div class="user-panel mt-3 pb-3 mb-3 d-flex align-items-center">
                <div class="image">
                    <img src="<?= $user_photo_url ?>" 
                         class="img-circle elevation-2" 
                         alt="User Image"
                         style="width: 2.5rem; height: 2.5rem; object-fit: cover;"
                         onerror="this.src='<?= base_url('assets/adminlte/dist/img/user2-160x160.jpg') ?>'">
                </div>
                <div class="info">
                    <a href="<?= base_url('profile') ?>" class="d-block text-white">
                        <?= $this->session->userdata('nama_lengkap') ?>
                    </a>
                    <span class="badge badge-<?= $this->session->userdata('role') == 'super_admin' ? 'warning' : 'info' ?> mt-1">
                        <i class="fas fa-<?= $this->session->userdata('role') == 'super_admin' ? 'crown' : 'user-tie' ?> mr-1"></i>
                        <?= $this->session->userdata('role') == 'super_admin' ? 'Super Admin' : 'Admin' ?>
                    </span>
                </div>
            </div>

            <!-- Sidebar Menu -->
            <nav class="mt-2">
                <ul class="nav nav-pills nav-sidebar flex-column nav-child-indent nav-compact" data-widget="treeview" role="menu" data-accordion="true">
                    
                    <?php 
                    $segment1 = $this->uri->segment(1);
                    $segment2 = $this->uri->segment(2);
                    
                    if (!function_exists('is_active')) {
                        function is_active($segments, $current_segment1, $current_segment2 = null) {
                            if(is_array($segments)) {
                                foreach($segments as $seg) {
                                    if($current_segment1 == $seg) return 'active';
                                }
                            } else {
                                if($current_segment1 == $segments) return 'active';
                            }
                            return '';
                        }
                    }
                    
                    if (!function_exists('menu_open')) {
                        function menu_open($segments, $current_segment1) {
                            if(is_array($segments)) {
                                foreach($segments as $seg) {
                                    if($current_segment1 == $seg) return 'menu-open';
                                }
                            } else {
                                if($current_segment1 == $segments) return 'menu-open';
                            }
                            return '';
                        }
                    }
                    ?>
                    
                    <!-- ===================== DASHBOARD ===================== -->
                    <li class="nav-header">
                        <i class="fas fa-ellipsis-h mr-1"></i> DASHBOARD
                    </li>
                    <li class="nav-item">
                        <a href="<?= base_url('dashboard') ?>" class="nav-link <?= is_active('dashboard', $segment1) ?>">
                            <i class="nav-icon fas fa-tachometer-alt"></i>
                            <p>Dashboard</p>
                        </a>
                    </li>

                    <?php if($this->session->userdata('role') == 'super_admin'): ?>
                    <!-- ===================== SUPER ADMIN MENU ===================== -->
                    
                    <!-- MANAJEMEN USER -->
                    <li class="nav-header">
                        <i class="fas fa-ellipsis-h mr-1"></i> MANAJEMEN USER
                    </li>
                    <li class="nav-item">
                        <a href="<?= base_url('users') ?>" class="nav-link <?= is_active('users', $segment1) ?>">
                            <i class="nav-icon fas fa-user-shield"></i>
                            <p>Kelola Admin</p>
                        </a>
                    </li>

                    <!-- MASTER DATA -->
                    <li class="nav-header">
                        <i class="fas fa-ellipsis-h mr-1"></i> MASTER DATA
                    </li>
                    <li class="nav-item <?= menu_open(['karyawan', 'divisi'], $segment1) ?>">
                        <a href="#" class="nav-link <?= is_active(['karyawan', 'divisi'], $segment1) ?>">
                            <i class="nav-icon fas fa-database"></i>
                            <p>
                                Data Master
                                <i class="fas fa-angle-left right"></i>
                            </p>
                        </a>
                        <ul class="nav nav-treeview">
                            <li class="nav-item">
                                <a href="<?= base_url('karyawan') ?>" class="nav-link <?= is_active('karyawan', $segment1) ?>">
                                    <i class="far fa-circle nav-icon text-info"></i>
                                    <p>Data Karyawan</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="<?= base_url('divisi') ?>" class="nav-link <?= is_active('divisi', $segment1) ?>">
                                    <i class="far fa-circle nav-icon text-success"></i>
                                    <p>Divisi & Jabatan</p>
                                </a>
                            </li>
                        </ul>
                    </li>
                    <li class="nav-item">
                        <a href="<?= base_url('target_bonus') ?>" class="nav-link <?= is_active('target_bonus', $segment1) ?>">
                            <i class="nav-icon fas fa-bullseye"></i>
                            <p>Target Bonus</p>
                        </a>
                    </li>

                    <!-- ===================== LAPAK PENJUALAN ===================== -->
                    <li class="nav-header">
                        <i class="fas fa-ellipsis-h mr-1"></i> LAPAK PENJUALAN
                    </li>
                    <li class="nav-item <?= menu_open(['lapak', 'penugasan_lapak', 'uang_bersih_alat'], $segment1) ?>">
                        <a href="#" class="nav-link <?= is_active(['lapak', 'penugasan_lapak', 'uang_bersih_alat'], $segment1) ?>">
                            <i class="nav-icon fas fa-store"></i>
                            <p>
                                Kelola Lapak
                                <i class="fas fa-angle-left right"></i>
                            </p>
                        </a>
                        <ul class="nav nav-treeview">
                            <li class="nav-item">
                                <a href="<?= base_url('lapak') ?>" class="nav-link <?= ($segment1 == 'lapak' && empty($segment2)) ? 'active' : '' ?>">
                                    <i class="far fa-circle nav-icon text-warning"></i>
                                    <p>Data Lapak</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="<?= base_url('lapak/add') ?>" class="nav-link <?= ($segment1 == 'lapak' && $segment2 == 'add') ? 'active' : '' ?>">
                                    <i class="far fa-circle nav-icon text-success"></i>
                                    <p>Tambah Lapak</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="<?= base_url('lapak/penugasan') ?>" class="nav-link <?= ($segment1 == 'lapak' && $segment2 == 'penugasan') ? 'active' : is_active('penugasan_lapak', $segment1) ?>">
                                    <i class="far fa-circle nav-icon text-info"></i>
                                    <p>Penugasan Karyawan</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="<?= base_url('uang_bersih_alat') ?>" class="nav-link <?= is_active('uang_bersih_alat', $segment1) ?>">
                                    <i class="far fa-circle nav-icon text-teal"></i>
                                    <p>Uang Bersih Alat</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="<?= base_url('lapak/omset') ?>" class="nav-link <?= ($segment1 == 'lapak' && $segment2 == 'omset') ? 'active' : '' ?>">
                                    <i class="far fa-circle nav-icon text-primary"></i>
                                    <p>Omset Per Lapak</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="<?= base_url('lapak/ranking') ?>" class="nav-link <?= ($segment1 == 'lapak' && $segment2 == 'ranking') ? 'active' : '' ?>">
                                    <i class="far fa-circle nav-icon text-danger"></i>
                                    <p>Ranking Lapak</p>
                                </a>
                            </li>
                        </ul>
                    </li>

                    <!-- KEHADIRAN -->
                    <li class="nav-header">
                        <i class="fas fa-ellipsis-h mr-1"></i> KEHADIRAN
                    </li>
                    <li class="nav-item <?= menu_open('kehadiran', $segment1) ?>">
                        <a href="#" class="nav-link <?= is_active('kehadiran', $segment1) ?>">
                            <i class="nav-icon fas fa-calendar-check"></i>
                            <p>
                                Kehadiran
                                <i class="fas fa-angle-left right"></i>
                            </p>
                        </a>
                        <ul class="nav nav-treeview">
                            <li class="nav-item">
                                <a href="<?= base_url('kehadiran/add') ?>" class="nav-link <?= ($segment1 == 'kehadiran' && $segment2 == 'add') ? 'active' : '' ?>">
                                    <i class="far fa-circle nav-icon text-success"></i>
                                    <p>Input Kehadiran</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="<?= base_url('kehadiran') ?>" class="nav-link <?= ($segment1 == 'kehadiran' && empty($segment2)) ? 'active' : '' ?>">
                                    <i class="far fa-circle nav-icon text-info"></i>
                                    <p>Data Kehadiran</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="<?= base_url('kehadiran/rekap') ?>" class="nav-link <?= ($segment1 == 'kehadiran' && $segment2 == 'rekap') ? 'active' : '' ?>">
                                    <i class="far fa-circle nav-icon text-warning"></i>
                                    <p>Rekap Kehadiran</p>
                                </a>
                            </li>
                        </ul>
                    </li>

                    <!-- BONUS -->
                    <li class="nav-header">
                        <i class="fas fa-ellipsis-h mr-1"></i> BONUS & INSENTIF
                    </li>
                    <li class="nav-item <?= menu_open('bonus_bulanan', $segment1) ?>">
                        <a href="#" class="nav-link <?= is_active('bonus_bulanan', $segment1) ?>">
                            <i class="nav-icon fas fa-gift"></i>
                            <p>
                                Bonus Bulanan
                                <i class="fas fa-angle-left right"></i>
                            </p>
                        </a>
                        <ul class="nav nav-treeview">
                            <li class="nav-item">
                                <a href="<?= base_url('bonus_bulanan') ?>" class="nav-link <?= ($segment1 == 'bonus_bulanan' && empty($segment2)) ? 'active' : '' ?>">
                                    <i class="far fa-circle nav-icon text-info"></i>
                                    <p>Data Bonus</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="<?= base_url('bonus_bulanan/proses') ?>" class="nav-link <?= ($segment1 == 'bonus_bulanan' && $segment2 == 'proses') ? 'active' : '' ?>">
                                    <i class="far fa-circle nav-icon text-success"></i>
                                    <p>Proses Bonus</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="<?= base_url('bonus_bulanan/monitoring_omset') ?>" class="nav-link <?= ($segment1 == 'bonus_bulanan' && $segment2 == 'monitoring_omset') ? 'active' : '' ?>">
                                    <i class="far fa-circle nav-icon text-warning"></i>
                                    <p>Monitoring Omset</p>
                                </a>
                            </li>
                        </ul>
                    </li>

                    <!-- ===================== PINJAMAN & POTONGAN ===================== -->
                    <li class="nav-header">
                        <i class="fas fa-ellipsis-h mr-1"></i> PINJAMAN & POTONGAN
                    </li>
                    <li class="nav-item <?= menu_open('pinjaman', $segment1) ?>">
                        <a href="#" class="nav-link <?= is_active('pinjaman', $segment1) ?>">
                            <i class="nav-icon fas fa-hand-holding-usd"></i>
                            <p>
                                Pinjaman Karyawan
                                <i class="fas fa-angle-left right"></i>
                            </p>
                        </a>
                        <ul class="nav nav-treeview">
                            <li class="nav-item">
                                <a href="<?= base_url('pinjaman') ?>" class="nav-link <?= ($segment1 == 'pinjaman' && empty($segment2)) ? 'active' : '' ?>">
                                    <i class="far fa-circle nav-icon text-info"></i>
                                    <p>Data Pinjaman</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="<?= base_url('pinjaman/tambah') ?>" class="nav-link <?= ($segment1 == 'pinjaman' && $segment2 == 'tambah') ? 'active' : '' ?>">
                                    <i class="far fa-circle nav-icon text-success"></i>
                                    <p>Tambah Pinjaman</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="<?= base_url('pinjaman/cicilan') ?>" class="nav-link <?= ($segment1 == 'pinjaman' && $segment2 == 'cicilan') ? 'active' : '' ?>">
                                    <i class="far fa-circle nav-icon text-warning"></i>
                                    <p>Cicilan Bulan Ini</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="<?= base_url('pinjaman/laporan') ?>" class="nav-link <?= ($segment1 == 'pinjaman' && $segment2 == 'laporan') ? 'active' : '' ?>">
                                    <i class="far fa-circle nav-icon text-primary"></i>
                                    <p>Laporan Pinjaman</p>
                                </a>
                            </li>
                        </ul>
                    </li>
                    <li class="nav-item <?= menu_open('potongan', $segment1) ?>">
                        <a href="#" class="nav-link <?= is_active('potongan', $segment1) ?>">
                            <i class="nav-icon fas fa-minus-circle"></i>
                            <p>
                                Potongan Lainnya
                                <i class="fas fa-angle-left right"></i>
                            </p>
                        </a>
                        <ul class="nav nav-treeview">
                            <li class="nav-item">
                                <a href="<?= base_url('potongan') ?>" class="nav-link <?= ($segment1 == 'potongan' && empty($segment2)) ? 'active' : '' ?>">
                                    <i class="far fa-circle nav-icon text-info"></i>
                                    <p>Data Potongan</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="<?= base_url('potongan/tambah') ?>" class="nav-link <?= ($segment1 == 'potongan' && $segment2 == 'tambah') ? 'active' : '' ?>">
                                    <i class="far fa-circle nav-icon text-success"></i>
                                    <p>Tambah Potongan</p>
                                </a>
                            </li>
                        </ul>
                    </li>

                    <!-- PENGGAJIAN -->
                    <li class="nav-header">
                        <i class="fas fa-ellipsis-h mr-1"></i> PENGGAJIAN
                    </li>
                    <li class="nav-item <?= menu_open('penggajian', $segment1) ?>">
                        <a href="#" class="nav-link <?= is_active('penggajian', $segment1) ?>">
                            <i class="nav-icon fas fa-money-bill-wave"></i>
                            <p>
                                Penggajian
                                <i class="fas fa-angle-left right"></i>
                            </p>
                        </a>
                        <ul class="nav nav-treeview">
                            <li class="nav-item">
                                <a href="<?= base_url('penggajian/proses') ?>" class="nav-link <?= ($segment1 == 'penggajian' && $segment2 == 'proses') ? 'active' : '' ?>">
                                    <i class="far fa-circle nav-icon text-success"></i>
                                    <p>Proses Gaji</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="<?= base_url('penggajian') ?>" class="nav-link <?= ($segment1 == 'penggajian' && empty($segment2)) ? 'active' : '' ?>">
                                    <i class="far fa-circle nav-icon text-info"></i>
                                    <p>Data Penggajian</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="<?= base_url('penggajian/approval') ?>" class="nav-link <?= ($segment1 == 'penggajian' && $segment2 == 'approval') ? 'active' : '' ?>">
                                    <i class="far fa-circle nav-icon text-warning"></i>
                                    <p>Approval Gaji</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="<?= base_url('penggajian/cetak') ?>" class="nav-link <?= ($segment1 == 'penggajian' && $segment2 == 'cetak') ? 'active' : '' ?>">
                                    <i class="far fa-circle nav-icon text-primary"></i>
                                    <p>Cetak Slip Gaji</p>
                                </a>
                            </li>
                        </ul>
                    </li>
                    <li class="nav-item">
                        <a href="<?= base_url('penggajian/riwayat_pengiriman') ?>" class="nav-link <?= ($segment1 == 'penggajian' && $segment2 == 'riwayat_pengiriman') ? 'active' : is_active('riwayat_pengiriman', $segment1) ?>">
                            <i class="nav-icon fas fa-paper-plane"></i>
                            <p>Riwayat Pengiriman</p>
                        </a>
                    </li>

                    <!-- LAPORAN -->
                    <li class="nav-header">
                        <i class="fas fa-ellipsis-h mr-1"></i> LAPORAN
                    </li>
                    <li class="nav-item <?= menu_open('laporan', $segment1) ?>">
                        <a href="#" class="nav-link <?= is_active('laporan', $segment1) ?>">
                            <i class="nav-icon fas fa-chart-pie"></i>
                            <p>
                                Laporan
                                <i class="fas fa-angle-left right"></i>
                            </p>
                        </a>
                        <ul class="nav nav-treeview">
                            <li class="nav-item">
                                <a href="<?= base_url('laporan/gaji') ?>" class="nav-link <?= ($segment1 == 'laporan' && $segment2 == 'gaji') ? 'active' : '' ?>">
                                    <i class="far fa-circle nav-icon text-info"></i>
                                    <p>Laporan Gaji</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="<?= base_url('laporan/kehadiran') ?>" class="nav-link <?= ($segment1 == 'laporan' && $segment2 == 'kehadiran') ? 'active' : '' ?>">
                                    <i class="far fa-circle nav-icon text-success"></i>
                                    <p>Laporan Kehadiran</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="<?= base_url('laporan/bonus') ?>" class="nav-link <?= ($segment1 == 'laporan' && $segment2 == 'bonus') ? 'active' : '' ?>">
                                    <i class="far fa-circle nav-icon text-warning"></i>
                                    <p>Laporan Bonus</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="<?= base_url('laporan/pinjaman') ?>" class="nav-link <?= ($segment1 == 'laporan' && $segment2 == 'pinjaman') ? 'active' : '' ?>">
                                    <i class="far fa-circle nav-icon text-teal"></i>
                                    <p>Laporan Pinjaman</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="<?= base_url('laporan/lapak') ?>" class="nav-link <?= ($segment1 == 'laporan' && $segment2 == 'lapak') ? 'active' : '' ?>">
                                    <i class="far fa-circle nav-icon text-danger"></i>
                                    <p>Laporan Lapak</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="<?= base_url('laporan/karyawan') ?>" class="nav-link <?= ($segment1 == 'laporan' && $segment2 == 'karyawan') ? 'active' : '' ?>">
                                    <i class="far fa-circle nav-icon text-primary"></i>
                                    <p>Laporan Karyawan</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="<?= base_url('laporan/rekap_tahunan') ?>" class="nav-link <?= ($segment1 == 'laporan' && $segment2 == 'rekap_tahunan') ? 'active' : '' ?>">
                                    <i class="far fa-circle nav-icon text-secondary"></i>
                                    <p>Rekap Tahunan</p>
                                </a>
                            </li>
                        </ul>
                    </li>

                    <!-- SISTEM -->
                    <li class="nav-header">
                        <i class="fas fa-ellipsis-h mr-1"></i> SISTEM
                    </li>
                    <li class="nav-item">
                        <a href="<?= base_url('settings') ?>" class="nav-link <?= is_active('settings', $segment1) ?>">
                            <i class="nav-icon fas fa-cog"></i>
                            <p>Pengaturan</p>
                        </a>
                    </li>
             
                   
                    <?php else: ?>
                    <!-- ===================== ADMIN MENU ===================== -->
                    
                    <!-- DATA KARYAWAN -->
                    <li class="nav-header">
                        <i class="fas fa-ellipsis-h mr-1"></i> DATA KARYAWAN
                    </li>
                    <li class="nav-item">
                        <a href="<?= base_url('karyawan') ?>" class="nav-link <?= is_active('karyawan', $segment1) ?>">
                            <i class="nav-icon fas fa-users"></i>
                            <p>Data Karyawan</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="<?= base_url('divisi') ?>" class="nav-link <?= is_active('divisi', $segment1) ?>">
                            <i class="nav-icon fas fa-building"></i>
                            <p>Data Divisi</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="<?= base_url('target_bonus') ?>" class="nav-link <?= is_active('target_bonus', $segment1) ?>">
                            <i class="nav-icon fas fa-bullseye"></i>
                            <p>
                                Lihat Target Bonus
                                <span class="badge badge-secondary right">View</span>
                            </p>
                        </a>
                    </li>

                    <!-- LAPAK PENJUALAN - ADMIN -->
                    <li class="nav-header">
                        <i class="fas fa-ellipsis-h mr-1"></i> LAPAK PENJUALAN
                    </li>
                    <li class="nav-item <?= menu_open(['lapak', 'penugasan_lapak', 'uang_bersih_alat'], $segment1) ?>">
                        <a href="#" class="nav-link <?= is_active(['lapak', 'penugasan_lapak', 'uang_bersih_alat'], $segment1) ?>">
                            <i class="nav-icon fas fa-store"></i>
                            <p>
                                Lapak
                                <i class="fas fa-angle-left right"></i>
                            </p>
                        </a>
                        <ul class="nav nav-treeview">
                            <li class="nav-item">
                                <a href="<?= base_url('lapak') ?>" class="nav-link <?= ($segment1 == 'lapak' && empty($segment2)) ? 'active' : '' ?>">
                                    <i class="far fa-circle nav-icon text-warning"></i>
                                    <p>Data Lapak</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="<?= base_url('lapak/penugasan') ?>" class="nav-link <?= ($segment1 == 'lapak' && $segment2 == 'penugasan') ? 'active' : is_active('penugasan_lapak', $segment1) ?>">
                                    <i class="far fa-circle nav-icon text-info"></i>
                                    <p>Penugasan Karyawan</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="<?= base_url('uang_bersih_alat') ?>" class="nav-link <?= is_active('uang_bersih_alat', $segment1) ?>">
                                    <i class="far fa-circle nav-icon text-teal"></i>
                                    <p>Uang Bersih Alat</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="<?= base_url('lapak/omset') ?>" class="nav-link <?= ($segment1 == 'lapak' && $segment2 == 'omset') ? 'active' : '' ?>">
                                    <i class="far fa-circle nav-icon text-primary"></i>
                                    <p>Omset Per Lapak</p>
                                </a>
                            </li>
                        </ul>
                    </li>

                    <!-- KEHADIRAN -->
                    <li class="nav-header">
                        <i class="fas fa-ellipsis-h mr-1"></i> KEHADIRAN
                    </li>
                    <li class="nav-item">
                        <a href="<?= base_url('kehadiran/add') ?>" class="nav-link <?= ($segment1 == 'kehadiran' && $segment2 == 'add') ? 'active' : '' ?>">
                            <i class="nav-icon fas fa-calendar-plus"></i>
                            <p>Input Kehadiran</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="<?= base_url('kehadiran') ?>" class="nav-link <?= ($segment1 == 'kehadiran' && empty($segment2)) ? 'active' : '' ?>">
                            <i class="nav-icon fas fa-calendar-check"></i>
                            <p>Data Kehadiran</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="<?= base_url('kehadiran/rekap') ?>" class="nav-link <?= ($segment1 == 'kehadiran' && $segment2 == 'rekap') ? 'active' : '' ?>">
                            <i class="nav-icon fas fa-chart-bar"></i>
                            <p>Rekap Kehadiran</p>
                        </a>
                    </li>

                    <!-- BONUS -->
                    <li class="nav-header">
                        <i class="fas fa-ellipsis-h mr-1"></i> BONUS
                    </li>
                    <li class="nav-item">
                        <a href="<?= base_url('bonus_bulanan') ?>" class="nav-link <?= is_active('bonus_bulanan', $segment1) ?>">
                            <i class="nav-icon fas fa-gift"></i>
                            <p>Data Bonus Bulanan</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="<?= base_url('bonus_bulanan/monitoring_omset') ?>" class="nav-link <?= ($segment1 == 'bonus_bulanan' && $segment2 == 'monitoring_omset') ? 'active' : '' ?>">
                            <i class="nav-icon fas fa-chart-line"></i>
                            <p>Monitoring Omset</p>
                        </a>
                    </li>

                    <!-- PINJAMAN & POTONGAN - ADMIN -->
                    <li class="nav-header">
                        <i class="fas fa-ellipsis-h mr-1"></i> PINJAMAN & POTONGAN
                    </li>
                    <li class="nav-item">
                        <a href="<?= base_url('pinjaman') ?>" class="nav-link <?= is_active('pinjaman', $segment1) ?>">
                            <i class="nav-icon fas fa-hand-holding-usd"></i>
                            <p>Data Pinjaman</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="<?= base_url('pinjaman/tambah') ?>" class="nav-link <?= ($segment1 == 'pinjaman' && $segment2 == 'tambah') ? 'active' : '' ?>">
                            <i class="nav-icon fas fa-plus-circle"></i>
                            <p>Tambah Pinjaman</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="<?= base_url('potongan') ?>" class="nav-link <?= is_active('potongan', $segment1) ?>">
                            <i class="nav-icon fas fa-minus-circle"></i>
                            <p>Data Potongan</p>
                        </a>
                    </li>

                    <!-- PENGGAJIAN -->
                    <li class="nav-header">
                        <i class="fas fa-ellipsis-h mr-1"></i> PENGGAJIAN
                    </li>
                    <li class="nav-item">
                        <a href="<?= base_url('penggajian/proses') ?>" class="nav-link <?= ($segment1 == 'penggajian' && $segment2 == 'proses') ? 'active' : '' ?>">
                            <i class="nav-icon fas fa-calculator"></i>
                            <p>Proses Gaji</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="<?= base_url('penggajian') ?>" class="nav-link <?= ($segment1 == 'penggajian' && empty($segment2)) ? 'active' : '' ?>">
                            <i class="nav-icon fas fa-money-bill-wave"></i>
                            <p>Data Gaji</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="<?= base_url('penggajian/cetak') ?>" class="nav-link <?= ($segment1 == 'penggajian' && $segment2 == 'cetak') ? 'active' : '' ?>">
                            <i class="nav-icon fas fa-file-invoice-dollar"></i>
                            <p>Cetak Slip Gaji</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="<?= base_url('penggajian/riwayat_pengiriman') ?>" class="nav-link <?= ($segment1 == 'penggajian' && $segment2 == 'riwayat_pengiriman') ? 'active' : is_active('riwayat_pengiriman', $segment1) ?>">
                            <i class="nav-icon fas fa-paper-plane"></i>
                            <p>Riwayat Pengiriman</p>
                        </a>
                    </li>

                    <!-- LAPORAN -->
                    <li class="nav-header">
                        <i class="fas fa-ellipsis-h mr-1"></i> LAPORAN
                    </li>
                    <li class="nav-item">
                        <a href="<?= base_url('laporan/gaji') ?>" class="nav-link <?= ($segment1 == 'laporan' && $segment2 == 'gaji') ? 'active' : '' ?>">
                            <i class="nav-icon fas fa-chart-line"></i>
                            <p>Laporan Gaji</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="<?= base_url('laporan/kehadiran') ?>" class="nav-link <?= ($segment1 == 'laporan' && $segment2 == 'kehadiran') ? 'active' : '' ?>">
                            <i class="nav-icon fas fa-file-alt"></i>
                            <p>Laporan Kehadiran</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="<?= base_url('laporan/bonus') ?>" class="nav-link <?= ($segment1 == 'laporan' && $segment2 == 'bonus') ? 'active' : '' ?>">
                            <i class="nav-icon fas fa-trophy"></i>
                            <p>Laporan Bonus</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="<?= base_url('laporan/pinjaman') ?>" class="nav-link <?= ($segment1 == 'laporan' && $segment2 == 'pinjaman') ? 'active' : '' ?>">
                            <i class="nav-icon fas fa-hand-holding-usd"></i>
                            <p>Laporan Pinjaman</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="<?= base_url('laporan/lapak') ?>" class="nav-link <?= ($segment1 == 'laporan' && $segment2 == 'lapak') ? 'active' : '' ?>">
                            <i class="nav-icon fas fa-store"></i>
                            <p>Laporan Lapak</p>
                        </a>
                    </li>

                    <?php endif; ?>

                    <!-- PROFIL (Both Roles) -->
                    <li class="nav-header">
                        <i class="fas fa-ellipsis-h mr-1"></i> AKUN
                    </li>
                    <li class="nav-item">
                        <a href="<?= base_url('profile') ?>" class="nav-link <?= is_active('profile', $segment1) ?>">
                            <i class="nav-icon fas fa-user-circle"></i>
                            <p>Profil Saya</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="<?= base_url('auth/logout') ?>" class="nav-link text-danger" onclick="return confirm('Yakin ingin keluar dari sistem?')">
                            <i class="nav-icon fas fa-sign-out-alt"></i>
                            <p>Logout</p>
                        </a>
                    </li>

                </ul>
            </nav>
            <!-- /.sidebar-menu -->
        </div>
        <!-- /.sidebar -->
    </aside>

    <!-- Content Wrapper. Contains page content -->
    <div class="content-wrapper">
        <!-- Content Header (Page header) -->
        <div class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1 class="m-0">
                            <?php if(isset($page_icon)): ?>
                            <i class="<?= $page_icon ?> mr-2"></i>
                            <?php endif; ?>
                            <?= isset($page_title) ? $page_title : (isset($title) ? $title : 'Dashboard') ?>
                        </h1>
                    </div>
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item">
                                <a href="<?= base_url('dashboard') ?>">
                                    <i class="fas fa-home"></i> Home
                                </a>
                            </li>
                            <?php if(isset($breadcrumb) && is_array($breadcrumb)): ?>
                                <?php foreach($breadcrumb as $key => $item): ?>
                                    <?php if(is_array($item)): ?>
                                        <li class="breadcrumb-item">
                                            <a href="<?= $item['url'] ?>"><?= $item['title'] ?></a>
                                        </li>
                                    <?php else: ?>
                                        <li class="breadcrumb-item active"><?= $item ?></li>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <li class="breadcrumb-item active">
                                    <?= isset($page_title) ? $page_title : (isset($title) ? $title : 'Dashboard') ?>
                                </li>
                            <?php endif; ?>
                        </ol>
                    </div>
                </div>
            </div>
        </div>
        <!-- /.content-header -->

        <!-- Flash Messages -->
        <?php if($this->session->flashdata('success')): ?>
        <div class="container-fluid">
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle mr-2"></i>
                <?= $this->session->flashdata('success') ?>
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
        </div>
        <?php endif; ?>

        <?php if($this->session->flashdata('error')): ?>
        <div class="container-fluid">
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-circle mr-2"></i>
                <?= $this->session->flashdata('error') ?>
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
        </div>
        <?php endif; ?>

        <?php if($this->session->flashdata('warning')): ?>
        <div class="container-fluid">
            <div class="alert alert-warning alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-triangle mr-2"></i>
                <?= $this->session->flashdata('warning') ?>
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
        </div>
        <?php endif; ?>

        <?php if($this->session->flashdata('info')): ?>
        <div class="container-fluid">
            <div class="alert alert-info alert-dismissible fade show" role="alert">
                <i class="fas fa-info-circle mr-2"></i>
                <?= $this->session->flashdata('info') ?>
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
        </div>
        <?php endif; ?>

        <!-- Main content will be loaded here -->