<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Menu Helper
 * Helper untuk fungsi-fungsi navigasi menu
 * Lokasi: application/helpers/menu_helper.php
 */

if (!function_exists('is_menu_active')) {
    /**
     * Cek apakah menu sedang aktif
     * @param mixed $segments - string atau array segment yang dicek
     * @return string 'active' atau ''
     */
    function is_menu_active($segments) {
        $CI =& get_instance();
        $current = $CI->uri->segment(1);
        
        if (is_array($segments)) {
            return in_array($current, $segments) ? 'active' : '';
        }
        return ($current == $segments) ? 'active' : '';
    }
}

if (!function_exists('is_submenu_active')) {
    /**
     * Cek apakah submenu sedang aktif
     * @param string $segment1 - segment pertama
     * @param string $segment2 - segment kedua (opsional)
     * @return string 'active' atau ''
     */
    function is_submenu_active($segment1, $segment2 = null) {
        $CI =& get_instance();
        $current1 = $CI->uri->segment(1);
        $current2 = $CI->uri->segment(2);
        
        if ($segment2 === null) {
            return ($current1 == $segment1 && empty($current2)) ? 'active' : '';
        }
        return ($current1 == $segment1 && $current2 == $segment2) ? 'active' : '';
    }
}

if (!function_exists('is_menu_open')) {
    /**
     * Cek apakah menu parent harus terbuka
     * @param mixed $segments - string atau array segment
     * @return string 'menu-open' atau ''
     */
    function is_menu_open($segments) {
        $CI =& get_instance();
        $current = $CI->uri->segment(1);
        
        if (is_array($segments)) {
            return in_array($current, $segments) ? 'menu-open' : '';
        }
        return ($current == $segments) ? 'menu-open' : '';
    }
}

if (!function_exists('get_user_role')) {
    /**
     * Ambil role user yang sedang login
     * @return string
     */
    function get_user_role() {
        $CI =& get_instance();
        return $CI->session->userdata('role');
    }
}

if (!function_exists('is_super_admin')) {
    /**
     * Cek apakah user adalah super admin
     * @return bool
     */
    function is_super_admin() {
        return get_user_role() == 'super_admin';
    }
}

if (!function_exists('get_user_foto')) {
    /**
     * Ambil foto user dengan fallback default
     * @return string
     */
    function get_user_foto() {
        $CI =& get_instance();
        $foto = $CI->session->userdata('foto');
        return $foto ? $foto : 'default.png';
    }
}