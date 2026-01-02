<?php
// ============================================
// FILE: application/helpers/payroll_helper.php
// Custom Helper Functions for Payroll System
// ============================================

if (!defined('BASEPATH')) exit('No direct script access allowed');

/**
 * ============================================
 * AUTHENTICATION & USER HELPERS
 * ============================================
 */

/**
 * Check if user is logged in
 */
if (!function_exists('is_logged_in')) {
    function is_logged_in() {
        $CI =& get_instance();
        return $CI->session->userdata('logged_in') ? true : false;
    }
}

/**
 * Check User Login (Redirect jika belum login)
 */
if (!function_exists('check_login')) {
    function check_login() {
        $CI =& get_instance();
        if (!$CI->session->userdata('logged_in')) {
            $CI->session->set_flashdata('error', 'Silakan login terlebih dahulu!');
            redirect('authentication/login');
        }
    }
}

/**
 * Get current user data
 */
if (!function_exists('current_user')) {
    function current_user($key = null) {
        $CI =& get_instance();
        
        if ($key) {
            return $CI->session->userdata($key);
        }
        
        return array(
            'user_id'      => $CI->session->userdata('user_id'),
            'username'     => $CI->session->userdata('username'),
            'nama_lengkap' => $CI->session->userdata('nama_lengkap'),
            'email'        => $CI->session->userdata('email'),
            'role'         => $CI->session->userdata('role'),
            'foto'         => $CI->session->userdata('foto')
        );
    }
}

/**
 * Get user ID
 */
if (!function_exists('user_id')) {
    function user_id() {
        $CI =& get_instance();
        return $CI->session->userdata('user_id');
    }
}

/**
 * Get user role
 */
if (!function_exists('user_role')) {
    function user_role() {
        $CI =& get_instance();
        return $CI->session->userdata('role');
    }
}

/**
 * Get user display name
 */
if (!function_exists('user_display_name')) {
    function user_display_name() {
        $CI =& get_instance();
        $nama = $CI->session->userdata('nama_lengkap');
        return $nama ? $nama : $CI->session->userdata('username');
    }
}

/**
 * Check if user is super admin
 */
if (!function_exists('is_super_admin')) {
    function is_super_admin() {
        $CI =& get_instance();
        return $CI->session->userdata('role') == 'super_admin';
    }
}

/**
 * Check if user is admin (super_admin atau admin)
 */
if (!function_exists('is_admin')) {
    function is_admin() {
        $CI =& get_instance();
        $role = $CI->session->userdata('role');
        return in_array($role, ['super_admin', 'admin']);
    }
}

/**
 * Check if user has specific role
 */
if (!function_exists('has_role')) {
    function has_role($roles) {
        $CI =& get_instance();
        $user_role = $CI->session->userdata('role');
        
        if (is_array($roles)) {
            return in_array($user_role, $roles);
        }
        
        return $user_role == $roles;
    }
}

/**
 * Check Role Access (Redirect jika tidak punya akses)
 */
if (!function_exists('check_role')) {
    function check_role($allowed_roles = array()) {
        check_login();
        
        $CI =& get_instance();
        $user_role = $CI->session->userdata('role');
        
        if (!in_array($user_role, $allowed_roles)) {
            $CI->session->set_flashdata('error', 'Anda tidak memiliki akses ke halaman ini!');
            redirect('dashboard');
        }
    }
}

/**
 * Check if user can access (return boolean tanpa redirect)
 */
if (!function_exists('can_access')) {
    function can_access($allowed_roles) {
        if (!is_logged_in()) {
            return false;
        }
        
        $CI =& get_instance();
        $user_role = $CI->session->userdata('role');
        
        if (is_array($allowed_roles)) {
            return in_array($user_role, $allowed_roles);
        }
        
        return $user_role == $allowed_roles;
    }
}

/**
 * Get user avatar/foto
 */
if (!function_exists('user_avatar')) {
    function user_avatar() {
        $CI =& get_instance();
        $foto = $CI->session->userdata('foto');
        
        if ($foto && $foto != 'default.png' && file_exists('./uploads/users/' . $foto)) {
            return base_url('uploads/users/' . $foto);
        }
        
        // Default avatar
        return base_url('assets/images/default-avatar.png');
    }
}

/**
 * Format role name untuk ditampilkan
 */
if (!function_exists('format_role')) {
    function format_role($role) {
        $roles = array(
            'super_admin' => 'Super Admin',
            'admin'       => 'Admin'
        );
        
        return isset($roles[$role]) ? $roles[$role] : ucfirst($role);
    }
}

/**
 * Get role badge HTML
 */
if (!function_exists('role_badge')) {
    function role_badge($role) {
        $badges = array(
            'super_admin' => '<span class="badge badge-danger">Super Admin</span>',
            'admin'       => '<span class="badge badge-primary">Admin</span>'
        );
        
        return isset($badges[$role]) ? $badges[$role] : '<span class="badge badge-secondary">' . ucfirst($role) . '</span>';
    }
}

/**
 * ============================================
 * FORMAT & DISPLAY HELPERS
 * ============================================
 */

/**
 * Format Rupiah
 */
if (!function_exists('rupiah')) {
    function rupiah($angka) {
        if (empty($angka) || $angka == 0) {
            return 'Rp 0';
        }
        return 'Rp ' . number_format($angka, 0, ',', '.');
    }
}

/**
 * Format Rupiah Tanpa Prefix
 */
if (!function_exists('rupiah_plain')) {
    function rupiah_plain($angka) {
        return number_format($angka, 0, ',', '.');
    }
}

/**
 * Format Tanggal Indonesia
 */
if (!function_exists('tanggal_indo')) {
    function tanggal_indo($tanggal, $with_time = false) {
        if (empty($tanggal) || $tanggal == '0000-00-00' || $tanggal == '0000-00-00 00:00:00') {
            return '-';
        }
        
        $bulan = array(
            1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
        );
        
        $timestamp = strtotime($tanggal);
        $hari = date('d', $timestamp);
        $bln = date('n', $timestamp);
        $tahun = date('Y', $timestamp);
        
        if ($with_time) {
            $waktu = date('H:i', $timestamp);
            return $hari . ' ' . $bulan[$bln] . ' ' . $tahun . ' ' . $waktu;
        }
        
        return $hari . ' ' . $bulan[$bln] . ' ' . $tahun;
    }
}

/**
 * Format Tanggal Indonesia Singkat (01 Jan 2024)
 */
if (!function_exists('tanggal_indo_short')) {
    function tanggal_indo_short($tanggal) {
        if (empty($tanggal) || $tanggal == '0000-00-00') {
            return '-';
        }
        
        $bulan = array(
            1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
            'Jul', 'Agt', 'Sep', 'Okt', 'Nov', 'Des'
        );
        
        $timestamp = strtotime($tanggal);
        $hari = date('d', $timestamp);
        $bln = date('n', $timestamp);
        $tahun = date('Y', $timestamp);
        
        return $hari . ' ' . $bulan[$bln] . ' ' . $tahun;
    }
}

/**
 * Nama Bulan Indonesia
 */
if (!function_exists('nama_bulan')) {
    function nama_bulan($bulan) {
        $nama_bulan = array(
            1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
        );
        return isset($nama_bulan[$bulan]) ? $nama_bulan[$bulan] : '-';
    }
}

/**
 * Nama Hari Indonesia
 */
if (!function_exists('nama_hari')) {
    function nama_hari($tanggal) {
        $hari = array(
            'Sunday' => 'Minggu',
            'Monday' => 'Senin',
            'Tuesday' => 'Selasa',
            'Wednesday' => 'Rabu',
            'Thursday' => 'Kamis',
            'Friday' => 'Jumat',
            'Saturday' => 'Sabtu'
        );
        
        $day = date('l', strtotime($tanggal));
        return $hari[$day];
    }
}

/**
 * Time Ago (2 jam yang lalu, 3 hari yang lalu)
 */
if (!function_exists('time_ago')) {
    function time_ago($datetime) {
        $timestamp = strtotime($datetime);
        $difference = time() - $timestamp;
        
        if ($difference < 60) {
            return 'Baru saja';
        } elseif ($difference < 3600) {
            $minutes = floor($difference / 60);
            return $minutes . ' menit yang lalu';
        } elseif ($difference < 86400) {
            $hours = floor($difference / 3600);
            return $hours . ' jam yang lalu';
        } elseif ($difference < 604800) {
            $days = floor($difference / 86400);
            return $days . ' hari yang lalu';
        } else {
            return tanggal_indo($datetime);
        }
    }
}

/**
 * ============================================
 * PAYROLL CALCULATION HELPERS
 * ============================================
 */

/**
 * Hitung Gaji Harian dari Gaji Bulanan
 */
if (!function_exists('hitung_gaji_harian')) {
    function hitung_gaji_harian($gaji_bulanan, $hari_kerja = 30) {
        return $gaji_bulanan / $hari_kerja;
    }
}

/**
 * Hitung Gaji Pokok Bersih (dengan potongan libur lebih)
 */
if (!function_exists('hitung_gaji_pokok_bersih')) {
    function hitung_gaji_pokok_bersih($gaji_harian, $total_hari_kerja, $libur_wajib = 2, $libur_tambahan = 0) {
        $hari_kerja_efektif = $total_hari_kerja - $libur_wajib - $libur_tambahan;
        return $gaji_harian * $hari_kerja_efektif;
    }
}

/**
 * Hitung Potongan Libur Lebih dari 2 Hari
 */
if (!function_exists('hitung_potongan_libur')) {
    function hitung_potongan_libur($gaji_harian, $total_libur, $libur_wajib = 2) {
        if ($total_libur > $libur_wajib) {
            $libur_lebih = $total_libur - $libur_wajib;
            return $gaji_harian * $libur_lebih;
        }
        return 0;
    }
}

/**
 * Get Bonus by Omset (dari tabel target_bonus)
 */
if (!function_exists('get_bonus_by_omset')) {
    function get_bonus_by_omset($omset) {
        $CI =& get_instance();
        $CI->load->database();
        
        $CI->db->where('omset_min <=', $omset);
        $CI->db->where('is_active', 1);
        $CI->db->group_start();
            $CI->db->where('omset_max >=', $omset);
            $CI->db->or_where('omset_max IS NULL');
        $CI->db->group_end();
        $CI->db->order_by('omset_min', 'DESC');
        $CI->db->limit(1);
        
        $query = $CI->db->get('target_bonus');
        
        if ($query->num_rows() > 0) {
            return $query->row()->bonus;
        }
        
        return 0;
    }
}

/**
 * Hitung Uang Bensin
 */
if (!function_exists('hitung_uang_bensin')) {
    function hitung_uang_bensin($jarak_km, $tarif_per_km) {
        return $jarak_km * $tarif_per_km;
    }
}

/**
 * Hitung Total Gaji Bersih
 */
if (!function_exists('hitung_gaji_bersih')) {
    function hitung_gaji_bersih($gaji_pokok, $bonus, $bensin, $bersih_alat, $potongan) {
        $total_pendapatan = $gaji_pokok + $bonus + $bensin + $bersih_alat;
        return $total_pendapatan - $potongan;
    }
}

/**
 * ============================================
 * UTILITY HELPERS
 * ============================================
 */

/**
 * Log Activity
 */
if (!function_exists('log_activity')) {
    function log_activity($action, $table_name = null, $record_id = null, $description = null) {
        $CI =& get_instance();
        $CI->load->database();
        
        $data = array(
            'user_id'     => user_id(),
            'action'      => $action,
            'table_name'  => $table_name,
            'record_id'   => $record_id,
            'description' => $description,
            'ip_address'  => $CI->input->ip_address(),
            'user_agent'  => $CI->input->user_agent()
        );
        
        $CI->db->insert('activity_logs', $data);
    }
}

/**
 * Generate Kode Gaji
 */
if (!function_exists('generate_kode_gaji')) {
    function generate_kode_gaji($bulan, $tahun) {
        $CI =& get_instance();
        $CI->load->database();
        
        $CI->db->where('bulan', $bulan);
        $CI->db->where('tahun', $tahun);
        $count = $CI->db->count_all_results('penggajian') + 1;
        
        $number = str_pad($count, 4, '0', STR_PAD_LEFT);
        return 'GJ' . $tahun . str_pad($bulan, 2, '0', STR_PAD_LEFT) . $number;
    }
}

/**
 * Hitung Selisih Jam
 */
if (!function_exists('hitung_jam')) {
    function hitung_jam($jam_mulai, $jam_selesai) {
        if (empty($jam_mulai) || empty($jam_selesai)) {
            return 0;
        }
        
        $mulai = strtotime($jam_mulai);
        $selesai = strtotime($jam_selesai);
        $diff = $selesai - $mulai;
        
        return round($diff / 3600, 2);
    }
}

/**
 * Get Setting Value
 */
if (!function_exists('get_setting')) {
    function get_setting($key, $default = null) {
        $CI =& get_instance();
        $CI->load->database();
        
        $query = $CI->db->get_where('settings', array('setting_key' => $key));
        if ($query->num_rows() > 0) {
            return $query->row()->setting_value;
        }
        return $default;
    }
}

/**
 * Upload File Helper
 */
if (!function_exists('do_upload')) {
    function do_upload($field_name, $upload_path, $allowed_types = 'jpg|jpeg|png|pdf', $max_size = 2048) {
        $CI =& get_instance();
        $CI->load->library('upload');
        
        // Buat folder jika belum ada
        if (!is_dir($upload_path)) {
            mkdir($upload_path, 0777, true);
        }
        
        $config['upload_path']   = $upload_path;
        $config['allowed_types'] = $allowed_types;
        $config['max_size']      = $max_size;
        $config['encrypt_name']  = TRUE;
        
        $CI->upload->initialize($config);
        
        if ($CI->upload->do_upload($field_name)) {
            return $CI->upload->data('file_name');
        } else {
            return false;
        }
    }
}

/**
 * Delete File Helper
 */
if (!function_exists('delete_file')) {
    function delete_file($file_path) {
        if (file_exists($file_path)) {
            return unlink($file_path);
        }
        return false;
    }
}

/**
 * ============================================
 * STATUS & BADGE HELPERS
 * ============================================
 */

/**
 * Status Badge untuk Kehadiran
 */
if (!function_exists('status_kehadiran_badge')) {
    function status_kehadiran_badge($status) {
        $badges = array(
            'kerja'           => '<span class="badge badge-success">Kerja</span>',
            'libur_wajib'     => '<span class="badge badge-info">Libur Wajib</span>',
            'libur_tambahan'  => '<span class="badge badge-warning">Libur Tambahan</span>',
            'sakit'           => '<span class="badge badge-danger">Sakit</span>',
            'izin'            => '<span class="badge badge-secondary">Izin</span>',
            'alpha'           => '<span class="badge badge-dark">Alpha</span>'
        );
        
        return isset($badges[$status]) ? $badges[$status] : '<span class="badge badge-light">' . ucfirst($status) . '</span>';
    }
}

/**
 * Status Badge untuk Penggajian
 */
if (!function_exists('status_gaji_badge')) {
    function status_gaji_badge($status) {
        $badges = array(
            'draft'    => '<span class="badge badge-secondary">Draft</span>',
            'approved' => '<span class="badge badge-primary">Approved</span>',
            'paid'     => '<span class="badge badge-success">Paid</span>',
            'sent'     => '<span class="badge badge-info">Sent</span>'
        );
        
        return isset($badges[$status]) ? $badges[$status] : '<span class="badge badge-light">' . ucfirst($status) . '</span>';
    }
}

/**
 * Status Badge untuk Karyawan
 */
if (!function_exists('status_karyawan_badge')) {
    function status_karyawan_badge($status) {
        $badges = array(
            'aktif'     => '<span class="badge badge-success">Aktif</span>',
            'non-aktif' => '<span class="badge badge-warning">Non-Aktif</span>',
            'resign'    => '<span class="badge badge-danger">Resign</span>'
        );
        
        return isset($badges[$status]) ? $badges[$status] : '<span class="badge badge-light">' . ucfirst($status) . '</span>';
    }
}

/**
 * ============================================
 * VALIDATION HELPERS
 * ============================================
 */

/**
 * Check if date is valid
 */
if (!function_exists('is_valid_date')) {
    function is_valid_date($date, $format = 'Y-m-d') {
        $d = DateTime::createFromFormat($format, $date);
        return $d && $d->format($format) === $date;
    }
}

/**
 * Generate random password
 */
if (!function_exists('generate_password')) {
    function generate_password($length = 8) {
        $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $password = '';
        
        for ($i = 0; $i < $length; $i++) {
            $password .= $characters[rand(0, strlen($characters) - 1)];
        }
        
        return $password;
    }
}

/**
 * Sanitize filename
 */
if (!function_exists('sanitize_filename')) {
    function sanitize_filename($filename) {
        $filename = preg_replace('/[^A-Za-z0-9_\-\.]/', '_', $filename);
        return $filename;
    }
}