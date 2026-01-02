<?php
defined('BASEPATH') OR exit('No direct script access allowed');

$route['default_controller'] = 'authentication/login';
$route['404_override'] = '';
$route['translate_uri_dashes'] = FALSE;

// Auth Routes
$route['auth/login'] = 'authentication/login';
$route['auth/logout'] = 'authentication/logout';
$route['auth/register'] = 'authentication/register';

// Dashboard
$route['dashboard'] = 'dashboard/index';

// Karyawan
$route['karyawan'] = 'karyawan/index';
$route['karyawan/add'] = 'karyawan/add';
$route['karyawan/edit/(:num)'] = 'karyawan/edit/$1';
$route['karyawan/delete/(:num)'] = 'karyawan/delete/$1';
$route['karyawan/detail/(:num)'] = 'karyawan/detail/$1';

// Divisi
$route['divisi'] = 'divisi/index';

// Kehadiran
$route['kehadiran'] = 'kehadiran/index';
$route['kehadiran/input'] = 'kehadiran/input';

// Lembur
$route['lembur'] = 'lembur/index';
$route['lembur/approve/(:num)'] = 'lembur/approve/$1';

// Bonus & Potongan
$route['bonus'] = 'bonus/index';
$route['potongan'] = 'penggajian/potongan';
$route['potongan/(:any)'] = 'penggajian/potongan/$1';


// Penggajian
$route['penggajian'] = 'penggajian/index';
$route['penggajian/proses'] = 'penggajian/proses';
$route['penggajian/detail/(:num)'] = 'penggajian/detail/$1';
$route['penggajian/approve/(:num)'] = 'penggajian/approve/$1';
$route['penggajian/kirim/(:num)'] = 'penggajian/kirim/$1';
// Cetak & Print
$route['penggajian/cetak'] = 'penggajian/cetak';
$route['penggajian/print_slip/(:num)'] = 'penggajian/print_slip/$1';
$route['penggajian/print_batch'] = 'penggajian/print_batch';

// Laporan
$route['laporan/gaji'] = 'laporan/gaji';
$route['laporan/rekap'] = 'laporan/rekap';

// Settings
$route['settings'] = 'settings/index';