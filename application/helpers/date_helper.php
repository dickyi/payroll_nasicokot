<?php
// ============================================
// FILE: application/helpers/date_helper.php
// Helper untuk Perhitungan Tanggal, Usia, Masa Kerja
// ============================================

defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Hitung Usia dari Tanggal Lahir
 * 
 * @param string $tanggal_lahir Format: Y-m-d
 * @param string $format Format output: 'tahun', 'detail', 'full'
 * @return string|int
 */
if (!function_exists('hitung_usia')) {
    function hitung_usia($tanggal_lahir, $format = 'tahun') {
        
        if (!$tanggal_lahir || $tanggal_lahir == '0000-00-00') {
            return '-';
        }
        
        try {
            $tgl_lahir = new DateTime($tanggal_lahir);
            $today = new DateTime();
            $usia = $today->diff($tgl_lahir);
            
            switch ($format) {
                case 'tahun':
                    return $usia->y . ' tahun';
                    
                case 'detail':
                    return $usia->y . ' tahun ' . $usia->m . ' bulan';
                    
                case 'full':
                    return $usia->y . ' tahun ' . $usia->m . ' bulan ' . $usia->d . ' hari';
                    
                case 'number':
                    return $usia->y;
                    
                default:
                    return $usia->y . ' tahun';
            }
            
        } catch (Exception $e) {
            return '-';
        }
    }
}

/**
 * Hitung Masa Kerja dari Tanggal Masuk
 * 
 * @param string $tanggal_masuk Format: Y-m-d
 * @param string $return_type 'text', 'bulan', 'hari', 'detail'
 * @return string|int
 */
if (!function_exists('hitung_masa_kerja')) {
    function hitung_masa_kerja($tanggal_masuk, $return_type = 'text') {
        
        if (!$tanggal_masuk || $tanggal_masuk == '0000-00-00') {
            return ($return_type == 'bulan' || $return_type == 'hari') ? 0 : '-';
        }
        
        try {
            $tgl_masuk = new DateTime($tanggal_masuk);
            $today = new DateTime();
            $masa_kerja = $today->diff($tgl_masuk);
            
            $tahun = $masa_kerja->y;
            $bulan = $masa_kerja->m;
            $hari = $masa_kerja->days;
            $total_bulan = ($tahun * 12) + $bulan;
            
            switch ($return_type) {
                case 'bulan':
                    return $total_bulan;
                    
                case 'hari':
                    return $hari;
                    
                case 'detail':
                    if ($tahun > 0) {
                        return $tahun . ' tahun ' . $bulan . ' bulan ' . $masa_kerja->d . ' hari';
                    } elseif ($bulan > 0) {
                        return $bulan . ' bulan ' . $masa_kerja->d . ' hari';
                    } else {
                        return $masa_kerja->d . ' hari';
                    }
                    
                case 'text':
                default:
                    if ($tahun > 0) {
                        return $tahun . ' tahun ' . $bulan . ' bulan';
                    } elseif ($bulan > 0) {
                        return $bulan . ' bulan';
                    } else {
                        return $masa_kerja->d . ' hari';
                    }
            }
            
        } catch (Exception $e) {
            return ($return_type == 'bulan' || $return_type == 'hari') ? 0 : '-';
        }
    }
}

/**
 * Format Tanggal Indonesia
 * 
 * @param string $date Format: Y-m-d atau Y-m-d H:i:s
 * @param string $format 'short', 'medium', 'long', 'full'
 * @return string
 */
if (!function_exists('tanggal_indo')) {
    function tanggal_indo($date, $format = 'medium') {
        
        if (!$date || $date == '0000-00-00' || $date == '0000-00-00 00:00:00') {
            return '-';
        }
        
        $bulan = array(
            1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
        );
        
        $bulan_short = array(
            1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
            'Jul', 'Agt', 'Sep', 'Okt', 'Nov', 'Des'
        );
        
        $hari = array(
            'Sunday' => 'Minggu', 'Monday' => 'Senin', 'Tuesday' => 'Selasa',
            'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat',
            'Saturday' => 'Sabtu'
        );
        
        try {
            $timestamp = strtotime($date);
            $tgl = date('j', $timestamp);
            $bln = date('n', $timestamp);
            $thn = date('Y', $timestamp);
            $waktu = date('H:i', $timestamp);
            $nama_hari = $hari[date('l', $timestamp)];
            
            switch ($format) {
                case 'short':
                    // 12 Jan 2024
                    return $tgl . ' ' . $bulan_short[$bln] . ' ' . $thn;
                    
                case 'medium':
                    // 12 Januari 2024
                    return $tgl . ' ' . $bulan[$bln] . ' ' . $thn;
                    
                case 'long':
                    // Senin, 12 Januari 2024
                    return $nama_hari . ', ' . $tgl . ' ' . $bulan[$bln] . ' ' . $thn;
                    
                case 'full':
                    // Senin, 12 Januari 2024 14:30
                    return $nama_hari . ', ' . $tgl . ' ' . $bulan[$bln] . ' ' . $thn . ' ' . $waktu;
                    
                case 'datetime':
                    // 12 Januari 2024 14:30
                    return $tgl . ' ' . $bulan[$bln] . ' ' . $thn . ' ' . $waktu;
                    
                default:
                    return $tgl . ' ' . $bulan[$bln] . ' ' . $thn;
            }
            
        } catch (Exception $e) {
            return $date;
        }
    }
}

/**
 * Get Nama Bulan Indonesia
 * 
 * @param int $bulan_number 1-12
 * @param bool $short true untuk singkatan
 * @return string
 */
if (!function_exists('nama_bulan')) {
    function nama_bulan($bulan_number, $short = false) {
        
        $bulan_long = array(
            1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
        );
        
        $bulan_short = array(
            1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
            'Jul', 'Agt', 'Sep', 'Okt', 'Nov', 'Des'
        );
        
        if ($short) {
            return isset($bulan_short[$bulan_number]) ? $bulan_short[$bulan_number] : '-';
        }
        
        return isset($bulan_long[$bulan_number]) ? $bulan_long[$bulan_number] : '-';
    }
}

/**
 * Hitung Selisih Hari
 * 
 * @param string $tanggal_awal Format: Y-m-d
 * @param string $tanggal_akhir Format: Y-m-d (default: hari ini)
 * @return int
 */
if (!function_exists('selisih_hari')) {
    function selisih_hari($tanggal_awal, $tanggal_akhir = null) {
        
        if (!$tanggal_awal || $tanggal_awal == '0000-00-00') {
            return 0;
        }
        
        try {
            $tgl1 = new DateTime($tanggal_awal);
            $tgl2 = $tanggal_akhir ? new DateTime($tanggal_akhir) : new DateTime();
            
            $diff = $tgl1->diff($tgl2);
            return $diff->days;
            
        } catch (Exception $e) {
            return 0;
        }
    }
}

/**
 * Check apakah tanggal sudah lewat
 * 
 * @param string $tanggal Format: Y-m-d
 * @return bool
 */
if (!function_exists('is_tanggal_lewat')) {
    function is_tanggal_lewat($tanggal) {
        
        if (!$tanggal || $tanggal == '0000-00-00') {
            return false;
        }
        
        try {
            $tgl = new DateTime($tanggal);
            $today = new DateTime();
            
            return $tgl < $today;
            
        } catch (Exception $e) {
            return false;
        }
    }
}

/**
 * Format Rupiah
 * (Bonus helper untuk currency)
 * 
 * @param float|int $angka
 * @param bool $prefix true untuk menambahkan "Rp"
 * @return string
 */
if (!function_exists('rupiah')) {
    function rupiah($angka, $prefix = true) {
        
        $hasil = number_format($angka, 0, ',', '.');
        
        return $prefix ? 'Rp ' . $hasil : $hasil;
    }
}

/**
 * Get Periode Text (untuk penggajian)
 * 
 * @param int $bulan 1-12
 * @param int $tahun
 * @return string Contoh: "Januari 2024"
 */
if (!function_exists('periode_text')) {
    function periode_text($bulan, $tahun) {
        return nama_bulan($bulan) . ' ' . $tahun;
    }
}