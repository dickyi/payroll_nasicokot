<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * My Helper - Custom Helper Functions
 * 
 * Letakkan file ini di: application/helpers/my_helper.php
 * Load di autoload.php: $autoload['helper'] = array('url', 'form', 'my');
 */

if (!function_exists('get_user_photo')) {
    /**
     * Get user photo URL with fallback to default avatar
     * FIXED: Handle null, empty, and invalid values to prevent 400 Bad Request
     * 
     * @param string|null $foto Nama file foto
     * @return string URL foto
     */
    function get_user_photo($foto = null) {
        $CI =& get_instance();
        
        // Default avatar
        $default = 'default-avatar.png';
        
        // Jika foto kosong, null, atau hanya whitespace
        if (empty($foto) || trim($foto) === '' || $foto === null) {
            return base_url('uploads/users/' . $default);
        }
        
        // Sanitize filename - hapus karakter berbahaya
        $foto = basename($foto); // Ambil hanya nama file, bukan path
        $foto = preg_replace('/[^a-zA-Z0-9._-]/', '', $foto); // Hanya karakter valid
        
        // Jika setelah sanitize jadi kosong
        if (empty($foto)) {
            return base_url('uploads/users/' . $default);
        }
        
        // Cek apakah file ada
        $file_path = FCPATH . 'uploads/users/' . $foto;
        
        if (!file_exists($file_path) || !is_file($file_path)) {
            return base_url('uploads/users/' . $default);
        }
        
        return base_url('uploads/users/' . $foto);
    }
}

if (!function_exists('get_karyawan_photo')) {
    /**
     * Get karyawan photo URL with fallback to default avatar
     * 
     * @param string|null $foto Nama file foto
     * @return string URL foto
     */
    function get_karyawan_photo($foto = null) {
        $CI =& get_instance();
        
        // Default avatar
        $default = 'default.png';
        
        // Jika foto kosong, null, atau hanya whitespace
        if (empty($foto) || trim($foto) === '' || $foto === null) {
            return base_url('uploads/karyawan/' . $default);
        }
        
        // Sanitize filename
        $foto = basename($foto);
        $foto = preg_replace('/[^a-zA-Z0-9._-]/', '', $foto);
        
        if (empty($foto)) {
            return base_url('uploads/karyawan/' . $default);
        }
        
        // Cek apakah file ada
        $file_path = FCPATH . 'uploads/karyawan/' . $foto;
        
        if (!file_exists($file_path) || !is_file($file_path)) {
            return base_url('uploads/karyawan/' . $default);
        }
        
        return base_url('uploads/karyawan/' . $foto);
    }
}

if (!function_exists('get_lapak_photo')) {
    /**
     * Get lapak photo URL with fallback to default
     * 
     * @param string|null $foto Nama file foto
     * @return string URL foto
     */
    function get_lapak_photo($foto = null) {
        $CI =& get_instance();
        
        // Default image
        $default = 'default-lapak.png';
        
        if (empty($foto) || trim($foto) === '' || $foto === null) {
            return base_url('uploads/lapak/' . $default);
        }
        
        $foto = basename($foto);
        $foto = preg_replace('/[^a-zA-Z0-9._-]/', '', $foto);
        
        if (empty($foto)) {
            return base_url('uploads/lapak/' . $default);
        }
        
        $file_path = FCPATH . 'uploads/lapak/' . $foto;
        
        if (!file_exists($file_path) || !is_file($file_path)) {
            return base_url('uploads/lapak/' . $default);
        }
        
        return base_url('uploads/lapak/' . $foto);
    }
}

if (!function_exists('format_rupiah')) {
    /**
     * Format angka ke format Rupiah
     * 
     * @param int|float $angka
     * @param bool $with_prefix Tampilkan "Rp" atau tidak
     * @return string
     */
    function format_rupiah($angka, $with_prefix = true) {
        $formatted = number_format((float)$angka, 0, ',', '.');
        return $with_prefix ? 'Rp ' . $formatted : $formatted;
    }
}

if (!function_exists('format_tanggal')) {
    /**
     * Format tanggal ke bahasa Indonesia
     * 
     * @param string $tanggal Format Y-m-d
     * @param string $format full, long, short
     * @return string
     */
    function format_tanggal($tanggal, $format = 'long') {
        if (empty($tanggal) || $tanggal == '0000-00-00') {
            return '-';
        }
        
        $bulan = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
        ];
        
        $hari = [
            'Sunday' => 'Minggu', 'Monday' => 'Senin', 'Tuesday' => 'Selasa',
            'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat',
            'Saturday' => 'Sabtu'
        ];
        
        $timestamp = strtotime($tanggal);
        $d = date('j', $timestamp);
        $m = (int)date('n', $timestamp);
        $y = date('Y', $timestamp);
        $day_name = $hari[date('l', $timestamp)];
        
        switch ($format) {
            case 'full':
                return $day_name . ', ' . $d . ' ' . $bulan[$m] . ' ' . $y;
            case 'short':
                return $d . '/' . $m . '/' . $y;
            case 'long':
            default:
                return $d . ' ' . $bulan[$m] . ' ' . $y;
        }
    }
}

if (!function_exists('get_nama_bulan')) {
    /**
     * Get nama bulan dalam bahasa Indonesia
     * 
     * @param int $bulan 1-12
     * @return string
     */
    function get_nama_bulan($bulan) {
        $nama_bulan = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
        ];
        
        return isset($nama_bulan[(int)$bulan]) ? $nama_bulan[(int)$bulan] : '-';
    }
}