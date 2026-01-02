<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Currency Helper
 * Helper untuk format mata uang dan angka
 */

if (!function_exists('format_rupiah')) {
    /**
     * Format angka ke format Rupiah
     * @param int|float $angka
     * @param bool $with_prefix Tampilkan prefix "Rp"
     * @return string
     */
    function format_rupiah($angka, $with_prefix = true) {
        $formatted = number_format($angka, 0, ',', '.');
        return $with_prefix ? 'Rp ' . $formatted : $formatted;
    }
}

if (!function_exists('format_ribuan')) {
    /**
     * Format angka dengan separator ribuan
     * @param int|float $angka
     * @return string
     */
    function format_ribuan($angka) {
        return number_format($angka, 0, ',', '.');
    }
}

if (!function_exists('unformat_rupiah')) {
    /**
     * Hapus format rupiah, kembalikan ke angka
     * @param string $rupiah
     * @return int
     */
    function unformat_rupiah($rupiah) {
        // Hapus "Rp", spasi, dan titik
        $angka = str_replace(['Rp', ' ', '.'], '', $rupiah);
        // Ganti koma dengan titik untuk desimal
        $angka = str_replace(',', '.', $angka);
        return (int) $angka;
    }
}

if (!function_exists('format_singkat')) {
    /**
     * Format angka ke format singkat (rb, jt, M)
     * @param int|float $angka
     * @return string
     */
    function format_singkat($angka) {
        if ($angka >= 1000000000) {
            return number_format($angka / 1000000000, 1, ',', '.') . ' M';
        } elseif ($angka >= 1000000) {
            return number_format($angka / 1000000, 1, ',', '.') . ' jt';
        } elseif ($angka >= 1000) {
            return number_format($angka / 1000, 1, ',', '.') . ' rb';
        }
        return number_format($angka, 0, ',', '.');
    }
}

if (!function_exists('terbilang')) {
    /**
     * Konversi angka ke terbilang dalam Bahasa Indonesia
     * @param int $angka
     * @return string
     */
    function terbilang($angka) {
        $angka = abs($angka);
        $bilangan = array(
            '',
            'satu',
            'dua',
            'tiga',
            'empat',
            'lima',
            'enam',
            'tujuh',
            'delapan',
            'sembilan',
            'sepuluh',
            'sebelas'
        );

        if ($angka < 12) {
            return $bilangan[$angka];
        } elseif ($angka < 20) {
            return $bilangan[$angka - 10] . ' belas';
        } elseif ($angka < 100) {
            return $bilangan[floor($angka / 10)] . ' puluh ' . $bilangan[$angka % 10];
        } elseif ($angka < 200) {
            return 'seratus ' . terbilang($angka - 100);
        } elseif ($angka < 1000) {
            return $bilangan[floor($angka / 100)] . ' ratus ' . terbilang($angka % 100);
        } elseif ($angka < 2000) {
            return 'seribu ' . terbilang($angka - 1000);
        } elseif ($angka < 1000000) {
            return terbilang(floor($angka / 1000)) . ' ribu ' . terbilang($angka % 1000);
        } elseif ($angka < 1000000000) {
            return terbilang(floor($angka / 1000000)) . ' juta ' . terbilang($angka % 1000000);
        } elseif ($angka < 1000000000000) {
            return terbilang(floor($angka / 1000000000)) . ' miliar ' . terbilang($angka % 1000000000);
        } elseif ($angka < 1000000000000000) {
            return terbilang(floor($angka / 1000000000000)) . ' triliun ' . terbilang($angka % 1000000000000);
        }
        
        return trim($angka);
    }
}

if (!function_exists('rupiah_terbilang')) {
    /**
     * Konversi angka rupiah ke terbilang
     * @param int $angka
     * @return string
     */
    function rupiah_terbilang($angka) {
        return ucwords(trim(terbilang($angka))) . ' Rupiah';
    }
}