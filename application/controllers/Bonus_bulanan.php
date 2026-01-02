<?php
// ============================================
// FILE: application/controllers/Bonus_bulanan.php
// Controller untuk Manajemen Bonus Bulanan
// INTEGRASI DENGAN LAPAK
// ============================================
// 
// VERSION: 2.1 (Fixed - December 2025)
// 
// CHANGELOG v2.1 (PERBAIKAN):
// - FIXED: Filter jenis_penugasan yang mengecualikan karyawan magang
// - FIXED: preview_proses() dan eksekusi_proses() sekarang gunakan get_karyawan_penjual_all()
// - ADDED: Filter status_karyawan di semua method yang relevan
// - ADDED: Support untuk include karyawan tanpa penugasan
// - UPDATED: Kompatibel dengan Bonus_bulanan_model v3.1
// - ENHANCED: Handling edge case karyawan magang
// 
// CHANGELOG v2.0:
// - ADDED: Filter is_primary dan jenis_penugasan di semua method
// - ADDED: Support untuk lapak fuel columns (uang_bensin_bulanan, bbm_harian, dll)
// - ADDED: Method monitoring_bensin() untuk monitoring BBM lapak
// - ADDED: Method laporan_bensin() untuk laporan bensin per lapak
// - ADDED: Method export_bensin() untuk export data bensin
// - ADDED: Method get_statistik_jenis_penugasan() AJAX
// - UPDATED: Semua method untuk menggunakan model v3.0
// - UPDATED: Export methods dengan kolom fuel dan is_primary
// - ENHANCED: Statistik dengan breakdown per jenis_penugasan
// 
// PERBAIKAN SEBELUMNYA:
// 1. Integrasi filter lapak di semua method
// 2. Tambah method monitoring_lapak()
// 3. Tambah method untuk statistik per lapak
// 4. Perbaikan handling NULL values
// 5. Optimasi query dan response
// 
// ============================================

defined('BASEPATH') OR exit('No direct script access allowed');

class Bonus_bulanan extends Auth_Controller {
    
    public function __construct() {
        parent::__construct();
        $this->check_role(['super_admin', 'admin']);
        $this->load->model('Bonus_bulanan_model');
        $this->load->model('Karyawan_model');
        $this->load->model('Target_bonus_model');
    }
    
    // ============================================
    // SECTION 1: INDEX & DATA BONUS
    // ============================================
    
    /**
     * Index - Data Bonus Bulanan
     * Menampilkan daftar bonus bulanan semua karyawan
     * UPDATED v2.1: Tambah filter status_karyawan
     */
    public function index() {
        
        // Filter parameters
        $bulan = $this->input->get('bulan') ?: date('n');
        $tahun = $this->input->get('tahun') ?: date('Y');
        $karyawan_id = $this->input->get('karyawan_id');
        $status_pembayaran = $this->input->get('status_pembayaran');
        $target_tercapai = $this->input->get('target_tercapai');
        $lapak_id = $this->input->get('lapak_id');
        $is_primary = $this->input->get('is_primary');
        $jenis_penugasan = $this->input->get('jenis_penugasan');
        $status_karyawan = $this->input->get('status_karyawan'); // NEW v2.1
        
        // Filter array
        $filter = array(
            'bulan' => $bulan,
            'tahun' => $tahun,
            'karyawan_id' => $karyawan_id,
            'status_pembayaran' => $status_pembayaran,
            'target_tercapai' => $target_tercapai,
            'lapak_id' => $lapak_id,
            'is_primary' => $is_primary,
            'jenis_penugasan' => $jenis_penugasan,
            'status_karyawan' => $status_karyawan // NEW v2.1
        );
        
        // Get data bonus bulanan
        $this->data['bonus_list'] = $this->Bonus_bulanan_model->get_all_bonus($filter);
        
        // Get statistik
        $this->data['stats'] = $this->Bonus_bulanan_model->get_statistik_bonus($bulan, $tahun);
        
        // Get statistik per lapak
        $this->data['stats_per_lapak'] = $this->Bonus_bulanan_model->get_statistik_bonus_per_lapak($bulan, $tahun);
        
        // Get statistik per jenis penugasan
        $this->data['stats_per_jenis_penugasan'] = $this->Bonus_bulanan_model->get_statistik_bonus_per_jenis_penugasan($bulan, $tahun);
        
        // Get statistik per status karyawan (NEW v2.1)
        $this->data['stats_per_status_karyawan'] = $this->Bonus_bulanan_model->get_statistik_bonus_per_status_karyawan($bulan, $tahun);
        
        // Get list karyawan penjual untuk filter dropdown
        $this->data['karyawan_list'] = $this->Bonus_bulanan_model->get_karyawan_penjual();
        
        // Get target bonus untuk referensi
        $this->data['target_bonus_list'] = $this->Target_bonus_model->get_all_active();
        
        // Get list lapak untuk filter dropdown
        $this->data['lapak_list'] = $this->Target_bonus_model->get_lapak_dropdown();
        
        // Get list jenis penugasan untuk filter dropdown
        $this->data['jenis_penugasan_list'] = $this->Bonus_bulanan_model->get_jenis_penugasan_list();
        
        // Get is_primary labels
        $this->data['is_primary_labels'] = $this->Target_bonus_model->get_is_primary_labels();
        
        // Get status karyawan list (NEW v2.1)
        $this->data['status_karyawan_list'] = array('tetap', 'kontrak', 'magang');
        
        // Generate list bulan dan tahun untuk filter
        $this->data['bulan_list'] = $this->_get_bulan_list();
        $this->data['tahun_list'] = $this->_get_tahun_list();
        
        // Filter data untuk view
        $this->data['filter'] = $filter;
        
        // Page data
        $this->data['title'] = 'Data Bonus Bulanan';
        $this->data['page_title'] = 'Data Bonus Bulanan';
        $this->data['breadcrumb'] = array('Bonus & Insentif', 'Data Bonus');
        
        // Load views
        $this->load->view('templates/header', $this->data);
        $this->load->view('bonus_bulanan/index', $this->data);
        $this->load->view('templates/footer', $this->data);
    }
    
    // ============================================
    // SECTION 2: PROSES BONUS
    // ============================================
    
    /**
     * Halaman Proses Bonus
     * UPDATED v2.1: Tambah pilihan proses per status_karyawan
     */
    public function proses() {
        
        // Get list karyawan penjual (dengan info lapak) - termasuk magang
        $karyawan_list = $this->Bonus_bulanan_model->get_karyawan_penjual();
        $this->data['karyawan_list'] = $karyawan_list;
        
        // Get total karyawan per status (NEW v2.1)
        $this->data['total_karyawan_tetap'] = $this->Bonus_bulanan_model->get_total_karyawan_penjual('tetap');
        $this->data['total_karyawan_kontrak'] = $this->Bonus_bulanan_model->get_total_karyawan_penjual('kontrak');
        $this->data['total_karyawan_magang'] = $this->Bonus_bulanan_model->get_total_karyawan_penjual('magang');
        $this->data['total_karyawan_all'] = $this->Bonus_bulanan_model->get_total_karyawan_penjual();
        
        // Get target bonus untuk referensi
        $this->data['target_bonus_list'] = $this->Target_bonus_model->get_all_active();
        
        // Get list lapak untuk filter
        $this->data['lapak_list'] = $this->Target_bonus_model->get_lapak_dropdown();
        
        // Get list jenis penugasan
        $this->data['jenis_penugasan_list'] = $this->Bonus_bulanan_model->get_jenis_penugasan_list();
        
        // Get is_primary labels
        $this->data['is_primary_labels'] = $this->Target_bonus_model->get_is_primary_labels();
        
        // Get status karyawan list (NEW v2.1)
        $this->data['status_karyawan_list'] = array('tetap', 'kontrak', 'magang');
        
        // Generate list bulan dan tahun
        $this->data['bulan_list'] = $this->_get_bulan_list();
        $this->data['tahun_list'] = $this->_get_tahun_list();
        
        // Default periode
        $this->data['default_bulan'] = date('n');
        $this->data['default_tahun'] = date('Y');
        
        // Page data
        $this->data['title'] = 'Proses Bonus Bulanan';
        $this->data['page_title'] = 'Proses Bonus Bulanan';
        $this->data['breadcrumb'] = array('Bonus & Insentif', 'Proses Bonus');
        
        // Load views
        $this->load->view('templates/header', $this->data);
        $this->load->view('bonus_bulanan/proses', $this->data);
        $this->load->view('templates/footer', $this->data);
    }
    
    /**
     * Preview Proses Bonus
     * FIXED v2.1: Menggunakan get_karyawan_penjual_all() untuk batch processing
     * FIXED v2.1: Filter jenis_penugasan yang tidak mengecualikan karyawan magang
     */
    public function preview_proses() {
        
        // Validasi input
        $bulan = $this->input->post('bulan', TRUE);
        $tahun = $this->input->post('tahun', TRUE);
        $karyawan_ids = $this->input->post('karyawan_ids'); // Array atau 'all'
        $lapak_id = $this->input->post('lapak_id');
        $jenis_penugasan = $this->input->post('jenis_penugasan');
        $status_karyawan = $this->input->post('status_karyawan'); // NEW v2.1
        $include_tanpa_penugasan = $this->input->post('include_tanpa_penugasan'); // NEW v2.1
        
        if (empty($bulan) || empty($tahun)) {
            echo json_encode([
                'success' => false,
                'message' => 'Periode bulan dan tahun harus diisi'
            ]);
            return;
        }
        
        // Get list karyawan yang akan diproses
        if (!empty($lapak_id)) {
            // Proses per lapak - include magang
            $karyawan_list = $this->Bonus_bulanan_model->get_karyawan_by_lapak($lapak_id);
        } else if ($karyawan_ids == 'all' || empty($karyawan_ids)) {
            // FIXED v2.1: Gunakan get_karyawan_penjual_all() untuk memastikan semua termasuk magang
            $karyawan_list = $this->Bonus_bulanan_model->get_karyawan_penjual_all($status_karyawan);
        } else {
            $karyawan_list = $this->Karyawan_model->get_by_ids($karyawan_ids);
        }
        
        // FIXED v2.1: Filter by jenis_penugasan dengan handling NULL yang benar
        // Karyawan tanpa penugasan (jenis_penugasan = NULL) tidak akan difilter keluar
        if (!empty($jenis_penugasan) && is_array($karyawan_list)) {
            $karyawan_list = array_filter($karyawan_list, function($k) use ($jenis_penugasan, $include_tanpa_penugasan) {
                // Jika include_tanpa_penugasan = true, karyawan tanpa jenis_penugasan tetap masuk
                if (!isset($k->jenis_penugasan) || $k->jenis_penugasan === null) {
                    return $include_tanpa_penugasan == '1' || $include_tanpa_penugasan === true;
                }
                return $k->jenis_penugasan == $jenis_penugasan;
            });
            $karyawan_list = array_values($karyawan_list);
        }
        
        // FIXED v2.1: Filter by status_karyawan jika belum difilter di query
        if (!empty($status_karyawan) && empty($lapak_id) && is_array($karyawan_list)) {
            // Filter hanya jika list belum difilter dari model
            if ($karyawan_ids != 'all' && !empty($karyawan_ids)) {
                $karyawan_list = array_filter($karyawan_list, function($k) use ($status_karyawan) {
                    return isset($k->status_karyawan) && $k->status_karyawan == $status_karyawan;
                });
                $karyawan_list = array_values($karyawan_list);
            }
        }
        
        if (empty($karyawan_list)) {
            echo json_encode([
                'success' => false,
                'message' => 'Tidak ada karyawan penjual yang ditemukan dengan filter yang dipilih'
            ]);
            return;
        }
        
        // Hitung preview bonus untuk setiap karyawan
        $preview_data = array();
        $total_bonus = 0;
        $total_omset = 0;
        $total_uang_bensin = 0;
        $karyawan_dapat_bonus = 0;
        
        // Statistik per status karyawan (NEW v2.1)
        $stats_per_status = array(
            'tetap' => array('count' => 0, 'bonus' => 0),
            'kontrak' => array('count' => 0, 'bonus' => 0),
            'magang' => array('count' => 0, 'bonus' => 0)
        );
        
        foreach ($karyawan_list as $karyawan) {
            
            // Hitung total omset bulanan (dari omset_lapak)
            $omset = $this->Bonus_bulanan_model->get_total_omset_bulanan(
                $karyawan->id, 
                $bulan, 
                $tahun
            );
            
            // Hitung total hari kerja
            $hari_kerja = $this->Bonus_bulanan_model->get_total_hari_kerja(
                $karyawan->id, 
                $bulan, 
                $tahun
            );
            
            // Dapatkan target bonus berdasarkan omset
            $target_bonus = $this->Bonus_bulanan_model->get_bonus_by_omset($omset);
            
            // Cek apakah sudah ada data bonus untuk periode ini
            $existing = $this->Bonus_bulanan_model->get_bonus_by_karyawan_periode(
                $karyawan->id, 
                $bulan, 
                $tahun
            );
            
            // Get info lapak karyawan
            $lapak_info = isset($karyawan->nama_lapak) ? $karyawan->nama_lapak : null;
            $is_primary = isset($karyawan->is_primary) ? $karyawan->is_primary : null;
            $karyawan_jenis_penugasan = isset($karyawan->jenis_penugasan) ? $karyawan->jenis_penugasan : null;
            
            if (!$lapak_info) {
                $lapak_karyawan = $this->Target_bonus_model->get_lapak_karyawan($karyawan->id);
                $lapak_info = $lapak_karyawan ? $lapak_karyawan->nama_lapak : '-';
                $is_primary = $lapak_karyawan ? $lapak_karyawan->is_primary : null;
                $karyawan_jenis_penugasan = $lapak_karyawan ? $lapak_karyawan->jenis_penugasan : null;
            }
            
            // Get uang bensin
            $uang_bensin_info = $this->Bonus_bulanan_model->get_uang_bensin_karyawan($karyawan->id);
            $uang_bensin = $uang_bensin_info ? $uang_bensin_info->uang_bensin : 0;
            $sumber_bensin = $uang_bensin_info ? $uang_bensin_info->sumber : 'tidak_ada';
            
            // Get status karyawan (NEW v2.1)
            $karyawan_status = isset($karyawan->status_karyawan) ? $karyawan->status_karyawan : 'tetap';
            
            $preview_item = array(
                'karyawan_id' => $karyawan->id,
                'nik' => $karyawan->nik,
                'nama_karyawan' => $karyawan->nama_lengkap,
                'status_karyawan' => $karyawan_status, // NEW v2.1
                'nama_lapak' => $lapak_info,
                'is_primary' => $is_primary,
                'jenis_penugasan' => $karyawan_jenis_penugasan,
                'total_omset' => $omset,
                'total_hari_kerja' => $hari_kerja,
                'target_tercapai' => $target_bonus->found ? true : false,
                'nama_target' => $target_bonus->nama_target,
                'bonus_amount' => $target_bonus->found ? $target_bonus->bonus : 0,
                'uang_bensin' => $uang_bensin,
                'sumber_bensin' => $sumber_bensin,
                'status_existing' => $existing ? 'update' : 'new',
                'existing_id' => $existing ? $existing->id : null
            );
            
            $preview_data[] = $preview_item;
            
            $total_omset += $omset;
            $total_uang_bensin += $uang_bensin;
            
            // Update stats per status (NEW v2.1)
            if (isset($stats_per_status[$karyawan_status])) {
                $stats_per_status[$karyawan_status]['count']++;
            }
            
            if ($target_bonus->found) {
                $total_bonus += $target_bonus->bonus;
                $karyawan_dapat_bonus++;
                
                if (isset($stats_per_status[$karyawan_status])) {
                    $stats_per_status[$karyawan_status]['bonus'] += $target_bonus->bonus;
                }
            }
        }
        
        $response = array(
            'success' => true,
            'data' => $preview_data,
            'summary' => array(
                'total_karyawan' => count($karyawan_list),
                'karyawan_dapat_bonus' => $karyawan_dapat_bonus,
                'karyawan_tidak_dapat_bonus' => count($karyawan_list) - $karyawan_dapat_bonus,
                'total_omset' => $total_omset,
                'total_bonus' => $total_bonus,
                'total_uang_bensin' => $total_uang_bensin,
                'periode' => $this->_get_nama_bulan($bulan) . ' ' . $tahun,
                'lapak_id' => $lapak_id,
                'jenis_penugasan' => $jenis_penugasan,
                'status_karyawan' => $status_karyawan, // NEW v2.1
                'stats_per_status' => $stats_per_status // NEW v2.1
            )
        );
        
        echo json_encode($response);
    }
    
    /**
     * Eksekusi Proses Bonus
     * FIXED v2.1: Menggunakan get_karyawan_penjual_all() untuk batch processing
     * FIXED v2.1: Include semua karyawan termasuk magang
     */
    public function eksekusi_proses() {
        
        // Validasi input
        $bulan = $this->input->post('bulan', TRUE);
        $tahun = $this->input->post('tahun', TRUE);
        $karyawan_ids = $this->input->post('karyawan_ids');
        $overwrite = $this->input->post('overwrite', TRUE);
        $lapak_id = $this->input->post('lapak_id');
        $jenis_penugasan = $this->input->post('jenis_penugasan');
        $status_karyawan = $this->input->post('status_karyawan'); // NEW v2.1
        $include_tanpa_penugasan = $this->input->post('include_tanpa_penugasan'); // NEW v2.1
        
        if (empty($bulan) || empty($tahun)) {
            echo json_encode([
                'success' => false,
                'message' => 'Periode bulan dan tahun harus diisi'
            ]);
            return;
        }
        
        // Get list karyawan yang akan diproses
        if (!empty($lapak_id)) {
            // Proses per lapak - include magang
            $karyawan_list = $this->Bonus_bulanan_model->get_karyawan_by_lapak($lapak_id);
        } else if (empty($karyawan_ids) || $karyawan_ids == 'all') {
            // FIXED v2.1: Gunakan get_karyawan_penjual_all() untuk batch processing
            $karyawan_list = $this->Bonus_bulanan_model->get_karyawan_penjual_all($status_karyawan);
        } else {
            if (!is_array($karyawan_ids)) {
                $karyawan_ids = array($karyawan_ids);
            }
            $karyawan_list = $this->Karyawan_model->get_by_ids($karyawan_ids);
        }
        
        // FIXED v2.1: Filter by jenis_penugasan dengan handling NULL yang benar
        if (!empty($jenis_penugasan) && is_array($karyawan_list)) {
            $karyawan_list = array_filter($karyawan_list, function($k) use ($jenis_penugasan, $include_tanpa_penugasan) {
                // Jika include_tanpa_penugasan = true, karyawan tanpa jenis_penugasan tetap masuk
                if (!isset($k->jenis_penugasan) || $k->jenis_penugasan === null) {
                    return $include_tanpa_penugasan == '1' || $include_tanpa_penugasan === true;
                }
                return $k->jenis_penugasan == $jenis_penugasan;
            });
            $karyawan_list = array_values($karyawan_list);
        }
        
        if (empty($karyawan_list)) {
            echo json_encode([
                'success' => false,
                'message' => 'Tidak ada karyawan yang dipilih untuk diproses'
            ]);
            return;
        }
        
        // Mulai transaksi database
        $this->db->trans_start();
        
        $success_count = 0;
        $update_count = 0;
        $skip_count = 0;
        $fail_count = 0;
        $results = array();
        
        // Statistik per status (NEW v2.1)
        $stats_per_status = array(
            'tetap' => 0,
            'kontrak' => 0,
            'magang' => 0
        );
        
        foreach ($karyawan_list as $karyawan) {
            
            // Cek existing
            $existing = $this->Bonus_bulanan_model->get_bonus_by_karyawan_periode(
                $karyawan->id, 
                $bulan, 
                $tahun
            );
            
            // Jika sudah ada dan tidak overwrite, skip
            if ($existing && !$overwrite) {
                $skip_count++;
                $results[] = array(
                    'karyawan' => $karyawan->nama_lengkap,
                    'status_karyawan' => $karyawan->status_karyawan ?? 'tetap',
                    'status' => 'skipped',
                    'message' => 'Data sudah ada, dilewati'
                );
                continue;
            }
            
            // Proses bonus
            try {
                $result = $this->Bonus_bulanan_model->proses_bonus_karyawan(
                    $karyawan->id, 
                    $bulan, 
                    $tahun
                );
                
                $karyawan_status = $karyawan->status_karyawan ?? 'tetap';
                
                if ($result['action'] == 'inserted') {
                    $success_count++;
                    
                    // Update stats per status (NEW v2.1)
                    if (isset($stats_per_status[$karyawan_status])) {
                        $stats_per_status[$karyawan_status]++;
                    }
                    
                    $results[] = array(
                        'karyawan' => $karyawan->nama_lengkap,
                        'status_karyawan' => $karyawan_status, // NEW v2.1
                        'status' => 'success',
                        'message' => 'Data bonus berhasil dibuat',
                        'bonus' => $result['bonus_amount'],
                        'lapak' => $result['nama_lapak'] ?? '-',
                        'is_primary' => $result['is_primary'] ?? null,
                        'jenis_penugasan' => $result['jenis_penugasan'] ?? null
                    );
                } else if ($result['action'] == 'updated') {
                    $update_count++;
                    
                    // Update stats per status (NEW v2.1)
                    if (isset($stats_per_status[$karyawan_status])) {
                        $stats_per_status[$karyawan_status]++;
                    }
                    
                    $results[] = array(
                        'karyawan' => $karyawan->nama_lengkap,
                        'status_karyawan' => $karyawan_status, // NEW v2.1
                        'status' => 'updated',
                        'message' => 'Data bonus berhasil diupdate',
                        'bonus' => $result['bonus_amount'],
                        'lapak' => $result['nama_lapak'] ?? '-',
                        'is_primary' => $result['is_primary'] ?? null,
                        'jenis_penugasan' => $result['jenis_penugasan'] ?? null
                    );
                }
            } catch (Exception $e) {
                $fail_count++;
                $results[] = array(
                    'karyawan' => $karyawan->nama_lengkap,
                    'status_karyawan' => $karyawan->status_karyawan ?? 'tetap',
                    'status' => 'failed',
                    'message' => $e->getMessage()
                );
            }
        }
        
        $this->db->trans_complete();
        
        // Cek status transaksi
        if ($this->db->trans_status() === FALSE) {
            $response = array(
                'success' => false,
                'message' => 'Terjadi kesalahan database saat memproses bonus'
            );
        } else {
            // Log activity - UPDATED v2.1: Include status_karyawan info
            $log_message = 'Memproses bonus periode ' . $this->_get_nama_bulan($bulan) . ' ' . $tahun;
            if ($lapak_id) {
                $log_message .= ' (Lapak ID: ' . $lapak_id . ')';
            }
            if ($jenis_penugasan) {
                $log_message .= ' (Jenis: ' . $jenis_penugasan . ')';
            }
            if ($status_karyawan) {
                $log_message .= ' (Status: ' . $status_karyawan . ')';
            }
            $log_message .= '. Berhasil: ' . $success_count . ', Update: ' . $update_count . 
                ', Skip: ' . $skip_count . ', Gagal: ' . $fail_count;
            
            // Include stats per status in log
            $log_message .= ' [Tetap: ' . $stats_per_status['tetap'] . 
                ', Kontrak: ' . $stats_per_status['kontrak'] . 
                ', Magang: ' . $stats_per_status['magang'] . ']';
            
            log_activity('PROSES_BONUS', 'bonus_bulanan', null, $log_message);
            
            $response = array(
                'success' => true,
                'message' => 'Proses bonus selesai',
                'summary' => array(
                    'success' => $success_count,
                    'updated' => $update_count,
                    'skipped' => $skip_count,
                    'failed' => $fail_count,
                    'total' => count($karyawan_list),
                    'stats_per_status' => $stats_per_status // NEW v2.1
                ),
                'results' => $results
            );
        }
        
        echo json_encode($response);
    }
    
    /**
     * Proses Bonus per Lapak
     * UPDATED v2.1: Include karyawan magang di lapak
     */
    public function proses_by_lapak() {
        
        $lapak_id = $this->input->post('lapak_id', TRUE);
        $bulan = $this->input->post('bulan', TRUE) ?: date('n');
        $tahun = $this->input->post('tahun', TRUE) ?: date('Y');
        
        if (empty($lapak_id)) {
            echo json_encode([
                'success' => false,
                'message' => 'Lapak harus dipilih'
            ]);
            return;
        }
        
        // Gunakan method dari model - sudah include magang di v3.1
        $result = $this->Bonus_bulanan_model->proses_bonus_by_lapak($lapak_id, $bulan, $tahun);
        
        if ($result) {
            // Save riwayat bensin lapak
            $this->Bonus_bulanan_model->save_riwayat_bensin_lapak($lapak_id, $bulan, $tahun);
            
            log_activity('PROSES_BONUS_LAPAK', 'bonus_bulanan', null, 
                'Memproses bonus lapak ID ' . $lapak_id . ' periode ' . 
                $this->_get_nama_bulan($bulan) . ' ' . $tahun .
                ' (Total: ' . count($result) . ' karyawan termasuk magang)'
            );
            
            echo json_encode([
                'success' => true,
                'message' => 'Proses bonus per lapak berhasil',
                'data' => $result
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'message' => 'Tidak ada karyawan di lapak ini atau gagal memproses'
            ]);
        }
    }
    
    /**
     * Proses Bonus Individual
     */
    public function proses_individual($karyawan_id) {
        
        if (!$karyawan_id || !is_numeric($karyawan_id)) {
            $this->session->set_flashdata('error', '<div class="alert alert-danger">ID Karyawan tidak valid</div>');
            redirect('bonus_bulanan/proses');
        }
        
        $bulan = $this->input->post('bulan', TRUE) ?: date('n');
        $tahun = $this->input->post('tahun', TRUE) ?: date('Y');
        
        // Proses bonus
        $result = $this->Bonus_bulanan_model->proses_bonus_karyawan($karyawan_id, $bulan, $tahun);
        
        if ($result) {
            // Get nama karyawan untuk log
            $karyawan = $this->Karyawan_model->get_by_id($karyawan_id);
            $nama = $karyawan ? $karyawan->nama_lengkap : 'ID: ' . $karyawan_id;
            $status_karyawan = $karyawan ? $karyawan->status_karyawan : 'tetap';
            
            // Log dengan info tambahan - UPDATED v2.1
            $log_msg = 'Memproses bonus karyawan ' . $nama . 
                ' (Status: ' . $status_karyawan . ')' .
                ' periode ' . $this->_get_nama_bulan($bulan) . ' ' . $tahun .
                ' (Lapak: ' . ($result['nama_lapak'] ?? '-') . ')';
            
            if (isset($result['is_primary'])) {
                $log_msg .= ' (Primary: ' . ($result['is_primary'] ? 'Ya' : 'Tidak') . ')';
            }
            
            log_activity('PROSES_BONUS', 'bonus_bulanan', $result['id'], $log_msg);
            
            if ($result['action'] == 'inserted') {
                $this->session->set_flashdata('success', '<div class="alert alert-success">Data bonus berhasil dibuat. Bonus: Rp ' . number_format($result['bonus_amount'], 0, ',', '.') . '</div>');
            } else {
                $this->session->set_flashdata('success', '<div class="alert alert-success">Data bonus berhasil diupdate. Bonus: Rp ' . number_format($result['bonus_amount'], 0, ',', '.') . '</div>');
            }
            
            redirect('bonus_bulanan/detail/' . $result['id']);
        } else {
            $this->session->set_flashdata('error', '<div class="alert alert-danger">Gagal memproses bonus</div>');
            redirect('bonus_bulanan/proses');
        }
    }
    
    /**
     * Reset Bonus Periode
     */
    public function reset_periode() {
        
        $bulan = $this->input->post('bulan', TRUE);
        $tahun = $this->input->post('tahun', TRUE);
        $lapak_id = $this->input->post('lapak_id');
        $status_karyawan = $this->input->post('status_karyawan'); // NEW v2.1
        
        if (empty($bulan) || empty($tahun)) {
            echo json_encode([
                'success' => false,
                'message' => 'Periode bulan dan tahun harus diisi'
            ]);
            return;
        }
        
        // Cek apakah ada bonus yang sudah dibayar
        $has_paid = $this->Bonus_bulanan_model->has_paid_bonus_periode($bulan, $tahun);
        
        if ($has_paid) {
            echo json_encode([
                'success' => false,
                'message' => 'Tidak dapat reset periode yang sudah memiliki bonus dengan status PAID'
            ]);
            return;
        }
        
        // Hapus semua bonus periode ini
        $deleted = $this->Bonus_bulanan_model->delete_bonus_periode($bulan, $tahun, $lapak_id, $status_karyawan);
        
        if ($deleted) {
            $log_msg = 'Reset bonus periode ' . $this->_get_nama_bulan($bulan) . ' ' . $tahun;
            if ($lapak_id) {
                $log_msg .= ' (Lapak ID: ' . $lapak_id . ')';
            }
            if ($status_karyawan) {
                $log_msg .= ' (Status: ' . $status_karyawan . ')';
            }
            log_activity('RESET_BONUS', 'bonus_bulanan', null, $log_msg);
            
            echo json_encode([
                'success' => true,
                'message' => 'Data bonus berhasil direset'
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'message' => 'Gagal mereset data bonus atau tidak ada data untuk direset'
            ]);
        }
    }
    
    /**
     * Get Data Karyawan untuk Proses (AJAX)
     * UPDATED v2.1: Include status_karyawan info
     */
    public function get_karyawan_data() {
        
        $bulan = $this->input->get('bulan', TRUE);
        $tahun = $this->input->get('tahun', TRUE);
        $karyawan_id = $this->input->get('karyawan_id', TRUE);
        
        if (empty($karyawan_id)) {
            echo json_encode(['success' => false, 'message' => 'ID Karyawan tidak valid']);
            return;
        }
        
        // Get data karyawan (NEW v2.1)
        $karyawan = $this->Karyawan_model->get_by_id($karyawan_id);
        
        // Get data kehadiran dan omset
        $total_omset = $this->Bonus_bulanan_model->get_total_omset_bulanan($karyawan_id, $bulan, $tahun);
        $total_hari = $this->Bonus_bulanan_model->get_total_hari_kerja($karyawan_id, $bulan, $tahun);
        $target_bonus = $this->Bonus_bulanan_model->get_bonus_by_omset($total_omset);
        
        // Get info lapak (includes fuel columns)
        $lapak_info = $this->Target_bonus_model->get_lapak_karyawan($karyawan_id);
        
        // Get uang bensin karyawan
        $uang_bensin_info = $this->Bonus_bulanan_model->get_uang_bensin_karyawan($karyawan_id);
        
        $response = array(
            'success' => true,
            'data' => array(
                'karyawan_id' => $karyawan_id,
                'nama_karyawan' => $karyawan ? $karyawan->nama_lengkap : '-',
                'status_karyawan' => $karyawan ? $karyawan->status_karyawan : 'tetap', // NEW v2.1
                'total_omset' => $total_omset,
                'total_hari_kerja' => $total_hari,
                'rata_rata_harian' => $total_hari > 0 ? round($total_omset / $total_hari, 0) : 0,
                'target_tercapai' => $target_bonus->found,
                'nama_target' => $target_bonus->nama_target,
                'bonus_amount' => $target_bonus->found ? $target_bonus->bonus : 0,
                'lapak_id' => $lapak_info ? $lapak_info->lapak_id : null,
                'nama_lapak' => $lapak_info ? $lapak_info->nama_lapak : '-',
                'jenis_lokasi' => $lapak_info ? $lapak_info->jenis_lokasi : null,
                'is_primary' => $lapak_info ? $lapak_info->is_primary : null,
                'jenis_penugasan' => $lapak_info ? $lapak_info->jenis_penugasan : null,
                'uang_bensin' => $uang_bensin_info ? $uang_bensin_info->uang_bensin : 0,
                'sumber_uang_bensin' => $uang_bensin_info ? $uang_bensin_info->sumber : 'tidak_ada',
                'lapak_uang_bensin' => $lapak_info ? $lapak_info->lapak_uang_bensin : 0,
                'lapak_bbm_harian' => $lapak_info ? $lapak_info->lapak_bbm_harian : 0,
                'lapak_total_km' => $lapak_info ? $lapak_info->lapak_total_km : 0
            )
        );
        
        echo json_encode($response);
    }
    
    /**
     * Get Karyawan by Lapak (AJAX)
     * UPDATED v2.1: Include magang info
     */
    public function get_karyawan_by_lapak() {
        
        $lapak_id = $this->input->get('lapak_id', TRUE);
        
        if (empty($lapak_id)) {
            echo json_encode(['success' => false, 'message' => 'Lapak ID tidak valid']);
            return;
        }
        
        // Get all karyawan di lapak (termasuk magang)
        $karyawan_list = $this->Bonus_bulanan_model->get_karyawan_by_lapak($lapak_id);
        
        // Get primary karyawan
        $primary_karyawan = $this->Bonus_bulanan_model->get_karyawan_primary_lapak($lapak_id);
        
        // Get magang karyawan (NEW v2.1)
        $magang_karyawan = $this->Bonus_bulanan_model->get_karyawan_magang_lapak($lapak_id);
        
        // Count by status (NEW v2.1)
        $count_by_status = array(
            'tetap' => 0,
            'kontrak' => 0,
            'magang' => 0
        );
        
        foreach ($karyawan_list as $k) {
            $status = $k->status_karyawan ?? 'tetap';
            if (isset($count_by_status[$status])) {
                $count_by_status[$status]++;
            }
        }
        
        echo json_encode([
            'success' => true,
            'data' => $karyawan_list,
            'total' => count($karyawan_list),
            'primary_karyawan' => $primary_karyawan,
            'magang_karyawan' => $magang_karyawan, // NEW v2.1
            'count_by_status' => $count_by_status // NEW v2.1
        ]);
    }
    
    /**
     * Get Karyawan Magang by Lapak (AJAX) - NEW v2.1
     */
    public function get_karyawan_magang_by_lapak() {
        
        $lapak_id = $this->input->get('lapak_id', TRUE);
        
        if (empty($lapak_id)) {
            echo json_encode(['success' => false, 'message' => 'Lapak ID tidak valid']);
            return;
        }
        
        $magang_list = $this->Bonus_bulanan_model->get_karyawan_magang_lapak($lapak_id);
        
        echo json_encode([
            'success' => true,
            'data' => $magang_list,
            'total' => count($magang_list)
        ]);
    }
    
    // ============================================
    // SECTION 3: DETAIL & UPDATE
    // ============================================
    
    /**
     * Detail Bonus Karyawan
     * UPDATED v2.1: Tambah info status_karyawan
     */
    public function detail($id) {
        
        if (!$id || !is_numeric($id)) {
            $this->session->set_flashdata('error', '<div class="alert alert-danger">ID Bonus tidak valid</div>');
            redirect('bonus_bulanan');
        }
        
        $bonus = $this->Bonus_bulanan_model->get_bonus_by_id($id);
        
        if (!$bonus) {
            $this->session->set_flashdata('error', '<div class="alert alert-danger">Data bonus tidak ditemukan</div>');
            redirect('bonus_bulanan');
        }
        
        // Get detail kehadiran/omset
        $this->data['detail_kehadiran'] = $this->Bonus_bulanan_model->get_detail_kehadiran_omset(
            $bonus->karyawan_id, 
            $bonus->bulan, 
            $bonus->tahun
        );
        
        // Get info lapak karyawan (includes fuel columns)
        $this->data['lapak_info'] = $this->Target_bonus_model->get_lapak_karyawan($bonus->karyawan_id);
        
        // Get detail omset per lapak jika ada
        if ($this->data['lapak_info']) {
            $this->data['omset_lapak_detail'] = $this->Target_bonus_model->get_omset_harian_karyawan_lapak(
                $bonus->karyawan_id,
                $this->data['lapak_info']->lapak_id,
                $bonus->bulan,
                $bonus->tahun
            );
            
            // Get fuel info dari lapak
            $this->data['lapak_fuel_info'] = $this->Target_bonus_model->get_lapak_fuel_info(
                $this->data['lapak_info']->lapak_id
            );
        }
        
        // Get uang bensin karyawan
        $this->data['uang_bensin_info'] = $this->Bonus_bulanan_model->get_uang_bensin_karyawan($bonus->karyawan_id);
        
        // Get all penugasan history
        $this->data['penugasan_history'] = $this->Bonus_bulanan_model->get_all_penugasan_karyawan($bonus->karyawan_id);
        
        $this->data['target_info'] = $this->Target_bonus_model->get_all_active();
        
        $this->data['riwayat_bonus'] = $this->Bonus_bulanan_model->get_riwayat_bonus_karyawan(
            $bonus->karyawan_id, 
            6
        );
        
        // Get next target yang bisa dicapai
        $this->data['next_target'] = $this->Target_bonus_model->get_next_target($bonus->total_omset_bulanan);
        
        $this->data['statistik_detail'] = $this->_hitung_statistik_detail($bonus);
        $this->data['bonus'] = $bonus;
        
        // Get jenis penugasan list untuk referensi
        $this->data['jenis_penugasan_list'] = $this->Bonus_bulanan_model->get_jenis_penugasan_list();
        $this->data['is_primary_labels'] = $this->Target_bonus_model->get_is_primary_labels();
        
        // Get status karyawan list (NEW v2.1)
        $this->data['status_karyawan_list'] = array('tetap', 'kontrak', 'magang');
        
        $this->data['title'] = 'Detail Bonus - ' . $bonus->nama_karyawan;
        $this->data['page_title'] = 'Detail Bonus Bulanan';
        $this->data['breadcrumb'] = array('Bonus & Insentif', 'Data Bonus', 'Detail');
        
        $this->load->view('templates/header', $this->data);
        $this->load->view('bonus_bulanan/detail', $this->data);
        $this->load->view('templates/footer', $this->data);
    }
    
    /**
     * Update Status Pembayaran Bonus
     */
    public function update_status($id) {
        
        if (!$id || !is_numeric($id)) {
            $this->session->set_flashdata('error', '<div class="alert alert-danger">ID Bonus tidak valid</div>');
            redirect('bonus_bulanan');
        }
        
        $bonus = $this->Bonus_bulanan_model->get_bonus_by_id($id);
        
        if (!$bonus) {
            $this->session->set_flashdata('error', '<div class="alert alert-danger">Data bonus tidak ditemukan</div>');
            redirect('bonus_bulanan');
        }
        
        if ($this->input->post()) {
            
            $status_baru = $this->input->post('status_pembayaran', TRUE);
            $tanggal_dibayar = null;
            
            if ($status_baru == 'paid') {
                $tanggal_dibayar = $this->input->post('tanggal_dibayar', TRUE) ?: date('Y-m-d');
            }
            
            $data = array(
                'status_pembayaran' => $status_baru,
                'tanggal_dibayar' => $tanggal_dibayar,
                'keterangan' => $this->input->post('keterangan', TRUE)
            );
            
            if ($this->Bonus_bulanan_model->update_bonus($id, $data)) {
                log_activity('UPDATE', 'bonus_bulanan', $id, 
                    'Mengubah status bonus karyawan: ' . $bonus->nama_karyawan . 
                    ' (Status: ' . ($bonus->status_karyawan ?? 'tetap') . ')' . // NEW v2.1
                    ' periode ' . $this->_get_nama_bulan($bonus->bulan) . ' ' . $bonus->tahun . 
                    ' menjadi ' . strtoupper($status_baru)
                );
                $this->session->set_flashdata('success', '<div class="alert alert-success">Status pembayaran bonus berhasil diupdate</div>');
            } else {
                $this->session->set_flashdata('error', '<div class="alert alert-danger">Gagal mengupdate status pembayaran</div>');
            }
        }
        
        redirect('bonus_bulanan/detail/' . $id);
    }
    
    /**
     * Update Status Batch
     */
    public function update_status_batch() {
        
        if ($this->input->post()) {
            
            $bonus_ids = $this->input->post('bonus_ids');
            $status_baru = $this->input->post('status_pembayaran', TRUE);
            
            if (empty($bonus_ids)) {
                $this->session->set_flashdata('error', '<div class="alert alert-danger">Pilih minimal satu data bonus</div>');
                redirect('bonus_bulanan');
            }
            
            $tanggal_dibayar = null;
            if ($status_baru == 'paid') {
                $tanggal_dibayar = $this->input->post('tanggal_dibayar', TRUE) ?: date('Y-m-d');
            }
            
            // Gunakan method batch dari model
            $result = $this->Bonus_bulanan_model->update_status_batch($bonus_ids, $status_baru, $tanggal_dibayar);
            
            log_activity('UPDATE_BATCH', 'bonus_bulanan', null, 
                'Update status batch ' . $result['success'] . ' data bonus menjadi ' . strtoupper($status_baru)
            );
            
            if ($result['success'] > 0) {
                $this->session->set_flashdata('success', '<div class="alert alert-success">' . $result['success'] . ' data bonus berhasil diupdate</div>');
            }
            
            if ($result['failed'] > 0) {
                $this->session->set_flashdata('warning', '<div class="alert alert-warning">' . $result['failed'] . ' data bonus gagal diupdate</div>');
            }
        }
        
        redirect('bonus_bulanan');
    }
    
    /**
     * Delete Bonus
     */
    public function delete($id) {
        
        if (!$id || !is_numeric($id)) {
            $this->session->set_flashdata('error', '<div class="alert alert-danger">ID Bonus tidak valid</div>');
            redirect('bonus_bulanan');
        }
        
        $bonus = $this->Bonus_bulanan_model->get_bonus_by_id($id);
        
        if (!$bonus) {
            $this->session->set_flashdata('error', '<div class="alert alert-danger">Data bonus tidak ditemukan</div>');
            redirect('bonus_bulanan');
        }
        
        if ($this->Bonus_bulanan_model->has_penggajian($id)) {
            $this->session->set_flashdata('error', '<div class="alert alert-warning">Tidak dapat menghapus bonus yang sudah terkait dengan penggajian</div>');
            redirect('bonus_bulanan');
        }
        
        if ($this->Bonus_bulanan_model->delete_bonus($id)) {
            log_activity('DELETE', 'bonus_bulanan', $id, 
                'Menghapus data bonus karyawan: ' . $bonus->nama_karyawan . 
                ' (Status: ' . ($bonus->status_karyawan ?? 'tetap') . ')' . // NEW v2.1
                ' periode ' . $this->_get_nama_bulan($bonus->bulan) . ' ' . $bonus->tahun
            );
            $this->session->set_flashdata('success', '<div class="alert alert-success">Data bonus berhasil dihapus</div>');
        } else {
            $this->session->set_flashdata('error', '<div class="alert alert-danger">Gagal menghapus data bonus</div>');
        }
        
        redirect('bonus_bulanan');
    }
    
    // ============================================
    // SECTION 4: MONITORING OMSET
    // ============================================
    
    /**
     * Monitoring Omset - Halaman Utama
     * UPDATED v2.1: Tambah filter status_karyawan
     */
    public function monitoring_omset() {
        
        // Filter parameters
        $bulan = $this->input->get('bulan') ?: date('n');
        $tahun = $this->input->get('tahun') ?: date('Y');
        $karyawan_id = $this->input->get('karyawan_id');
        $lapak_id = $this->input->get('lapak_id');
        $jenis_penugasan = $this->input->get('jenis_penugasan');
        $is_primary = $this->input->get('is_primary');
        $status_karyawan = $this->input->get('status_karyawan'); // NEW v2.1
        $view_mode = $this->input->get('view') ?: 'summary';
        
        // Get list karyawan penjual
        $this->data['karyawan_list'] = $this->Bonus_bulanan_model->get_karyawan_penjual();
        
        // Get target bonus untuk referensi
        $this->data['target_bonus_list'] = $this->Target_bonus_model->get_all_active();
        
        // Get list lapak
        $this->data['lapak_list'] = $this->Target_bonus_model->get_lapak_dropdown();
        
        // Get list jenis penugasan
        $this->data['jenis_penugasan_list'] = $this->Bonus_bulanan_model->get_jenis_penugasan_list();
        
        // Get is_primary labels
        $this->data['is_primary_labels'] = $this->Target_bonus_model->get_is_primary_labels();
        
        // Get status karyawan list (NEW v2.1)
        $this->data['status_karyawan_list'] = array('tetap', 'kontrak', 'magang');
        
        // Get data monitoring omset (dengan filter)
        // UPDATED v2.1: Pass include_tanpa_penugasan = true by default
        $this->data['monitoring_data'] = $this->Bonus_bulanan_model->get_monitoring_omset(
            $bulan, 
            $tahun, 
            $karyawan_id, 
            $lapak_id,
            true // include_tanpa_penugasan
        );
        
        // Get statistik keseluruhan
        $this->data['stats'] = $this->Bonus_bulanan_model->get_statistik_monitoring($bulan, $tahun);
        
        // Get top performer
        $this->data['top_performers'] = $this->Bonus_bulanan_model->get_top_performer($bulan, $tahun, 5);
        
        // Get top lapak
        $this->data['top_lapak'] = $this->Bonus_bulanan_model->get_top_lapak($bulan, $tahun, 5);
        
        // Get data untuk chart
        $this->data['chart_data'] = $this->Bonus_bulanan_model->get_omset_chart_data($bulan, $tahun, null, $lapak_id);
        
        // Get chart per lapak
        $this->data['chart_per_lapak'] = $this->Bonus_bulanan_model->get_omset_chart_per_lapak($bulan, $tahun);
        
        // Get progress harian (hari ini)
        $this->data['progress_hari_ini'] = $this->Bonus_bulanan_model->get_omset_hari_ini();
        
        // Get statistik per jenis penugasan
        $this->data['stats_per_jenis_penugasan'] = $this->Bonus_bulanan_model->get_statistik_bonus_per_jenis_penugasan($bulan, $tahun);
        
        // Get statistik per status karyawan (NEW v2.1)
        $this->data['stats_per_status_karyawan'] = $this->Bonus_bulanan_model->get_statistik_bonus_per_status_karyawan($bulan, $tahun);
        
        // Generate list bulan dan tahun
        $this->data['bulan_list'] = $this->_get_bulan_list();
        $this->data['tahun_list'] = $this->_get_tahun_list();
        
        // Filter data
        $this->data['filter'] = array(
            'bulan' => $bulan,
            'tahun' => $tahun,
            'karyawan_id' => $karyawan_id,
            'lapak_id' => $lapak_id,
            'jenis_penugasan' => $jenis_penugasan,
            'is_primary' => $is_primary,
            'status_karyawan' => $status_karyawan, // NEW v2.1
            'view_mode' => $view_mode
        );
        
        $this->data['nama_bulan'] = $this->_get_nama_bulan($bulan);
        
        // Page data
        $this->data['title'] = 'Monitoring Omset';
        $this->data['page_title'] = 'Monitoring Omset Karyawan';
        $this->data['breadcrumb'] = array('Bonus & Insentif', 'Monitoring Omset');
        
        // Load views
        $this->load->view('templates/header', $this->data);
        $this->load->view('bonus_bulanan/monitoring_omset', $this->data);
        $this->load->view('templates/footer', $this->data);
    }
    
    /**
     * Monitoring per Lapak
     * UPDATED v2.1: Include fuel info dan primary karyawan
     */
    public function monitoring_lapak() {
        
        $bulan = $this->input->get('bulan') ?: date('n');
        $tahun = $this->input->get('tahun') ?: date('Y');
        
        // Get monitoring lapak dari model
        $this->data['monitoring_lapak'] = $this->Bonus_bulanan_model->get_monitoring_lapak($bulan, $tahun);
        
        // Get statistik per lapak (includes fuel info)
        $this->data['stats_lapak'] = $this->Target_bonus_model->get_statistik_omset_per_lapak($bulan, $tahun);
        
        // Get ranking lapak
        $this->data['ranking_lapak'] = $this->Target_bonus_model->get_ranking_lapak($bulan, $tahun, 10);
        
        // Get lapak dengan performa rendah
        $this->data['lapak_performa_rendah'] = $this->Bonus_bulanan_model->get_lapak_performa_rendah($bulan, $tahun);
        
        // Get perbandingan dengan bulan lalu
        $bulan_lalu = $bulan - 1 ?: 12;
        $tahun_lalu = $bulan == 1 ? $tahun - 1 : $tahun;
        $this->data['perbandingan_bulan'] = $this->Bonus_bulanan_model->get_perbandingan_lapak_bulanan($bulan, $tahun, $bulan_lalu, $tahun_lalu);
        
        // Get statistik bensin per lapak
        $this->data['stats_bensin_lapak'] = $this->Target_bonus_model->get_statistik_bensin_lapak();
        
        // Get total uang bensin all lapak
        $this->data['total_uang_bensin_all'] = $this->Target_bonus_model->get_total_uang_bensin_all_lapak();
        
        // Generate list bulan dan tahun
        $this->data['bulan_list'] = $this->_get_bulan_list();
        $this->data['tahun_list'] = $this->_get_tahun_list();
        
        // Filter
        $this->data['filter'] = array(
            'bulan' => $bulan,
            'tahun' => $tahun
        );
        
        $this->data['nama_bulan'] = $this->_get_nama_bulan($bulan);
        
        // Page data
        $this->data['title'] = 'Monitoring Lapak';
        $this->data['page_title'] = 'Monitoring Performa Lapak';
        $this->data['breadcrumb'] = array('Bonus & Insentif', 'Monitoring Lapak');
        
        // Load views
        $this->load->view('templates/header', $this->data);
        $this->load->view('bonus_bulanan/monitoring_lapak', $this->data);
        $this->load->view('templates/footer', $this->data);
    }
    
    /**
     * Monitoring Bensin/BBM Lapak
     * Menampilkan monitoring uang bensin per lapak
     */
    public function monitoring_bensin() {
        
        $bulan = $this->input->get('bulan') ?: date('n');
        $tahun = $this->input->get('tahun') ?: date('Y');
        
        // Get laporan bensin semua lapak
        $this->data['laporan_bensin'] = $this->Bonus_bulanan_model->get_laporan_bensin_all_lapak();
        
        // Get statistik bensin
        $this->data['stats_bensin'] = $this->Target_bonus_model->get_statistik_bensin_lapak();
        
        // Get total uang bensin
        $this->data['total_uang_bensin'] = $this->Target_bonus_model->get_total_uang_bensin_all_lapak();
        
        // Get list lapak untuk filter
        $this->data['lapak_list'] = $this->Target_bonus_model->get_lapak_dropdown();
        
        // Generate list bulan dan tahun
        $this->data['bulan_list'] = $this->_get_bulan_list();
        $this->data['tahun_list'] = $this->_get_tahun_list();
        
        // Filter
        $this->data['filter'] = array(
            'bulan' => $bulan,
            'tahun' => $tahun
        );
        
        $this->data['nama_bulan'] = $this->_get_nama_bulan($bulan);
        
        // Page data
        $this->data['title'] = 'Monitoring Bensin';
        $this->data['page_title'] = 'Monitoring Uang Bensin Lapak';
        $this->data['breadcrumb'] = array('Bonus & Insentif', 'Monitoring Bensin');
        
        // Load views
        $this->load->view('templates/header', $this->data);
        $this->load->view('bonus_bulanan/monitoring_bensin', $this->data);
        $this->load->view('templates/footer', $this->data);
    }
    
    /**
     * Detail Lapak
     * UPDATED v2.1: Include magang karyawan
     */
    public function detail_lapak($lapak_id) {
        
        if (!$lapak_id || !is_numeric($lapak_id)) {
            $this->session->set_flashdata('error', '<div class="alert alert-danger">ID Lapak tidak valid</div>');
            redirect('bonus_bulanan/monitoring_lapak');
        }
        
        $bulan = $this->input->get('bulan') ?: date('n');
        $tahun = $this->input->get('tahun') ?: date('Y');
        
        // Get data lapak
        $this->db->where('id', $lapak_id);
        $lapak = $this->db->get('lapak')->row();
        
        if (!$lapak) {
            $this->session->set_flashdata('error', '<div class="alert alert-danger">Data lapak tidak ditemukan</div>');
            redirect('bonus_bulanan/monitoring_lapak');
        }
        
        // Get karyawan di lapak dengan omset (includes is_primary)
        $this->data['karyawan_lapak'] = $this->Target_bonus_model->get_karyawan_lapak_dengan_omset($lapak_id, $bulan, $tahun);
        
        // Get primary karyawan
        $this->data['primary_karyawan'] = $this->Target_bonus_model->get_primary_karyawan_lapak($lapak_id);
        
        // Get magang karyawan (NEW v2.1)
        $this->data['magang_karyawan'] = $this->Bonus_bulanan_model->get_karyawan_magang_lapak($lapak_id);
        
        // Get total omset lapak
        $this->data['total_omset_lapak'] = $this->Target_bonus_model->get_total_omset_lapak($lapak_id, $bulan, $tahun);
        
        // Get ranking karyawan di lapak
        $this->data['ranking_karyawan'] = $this->Bonus_bulanan_model->get_ranking_karyawan_lapak($lapak_id, $bulan, $tahun);
        
        // Perbandingan dengan bulan lalu
        $bulan_lalu = $bulan - 1 ?: 12;
        $tahun_lalu = $bulan == 1 ? $tahun - 1 : $tahun;
        $this->data['perbandingan'] = $this->Target_bonus_model->get_perbandingan_omset_lapak(
            $lapak_id, $bulan, $tahun, $bulan_lalu, $tahun_lalu
        );
        
        // Get omset harian lapak
        $this->data['omset_harian'] = $this->Bonus_bulanan_model->get_omset_harian_lapak($lapak_id, $bulan, $tahun);
        
        // Get fuel info lapak
        $this->data['lapak_fuel_info'] = $this->Target_bonus_model->get_lapak_fuel_info($lapak_id);
        
        // Get riwayat bensin lapak
        $this->data['riwayat_bensin'] = $this->Bonus_bulanan_model->get_riwayat_bensin_lapak($lapak_id, 12);
        
        // Generate list bulan dan tahun
        $this->data['bulan_list'] = $this->_get_bulan_list();
        $this->data['tahun_list'] = $this->_get_tahun_list();
        
        $this->data['lapak'] = $lapak;
        $this->data['bulan'] = $bulan;
        $this->data['tahun'] = $tahun;
        $this->data['nama_bulan'] = $this->_get_nama_bulan($bulan);
        
        // Page data
        $this->data['title'] = 'Detail Lapak - ' . $lapak->nama_lapak;
        $this->data['page_title'] = 'Detail Lapak: ' . $lapak->nama_lapak;
        $this->data['breadcrumb'] = array('Bonus & Insentif', 'Monitoring Lapak', 'Detail');
        
        // Load views
        $this->load->view('templates/header', $this->data);
        $this->load->view('bonus_bulanan/detail_lapak', $this->data);
        $this->load->view('templates/footer', $this->data);
    }
    
    /**
     * Detail Monitoring per Karyawan
     * UPDATED v2.1: Include status_karyawan info
     */
    public function monitoring_detail($karyawan_id) {
        
        if (!$karyawan_id || !is_numeric($karyawan_id)) {
            $this->session->set_flashdata('error', '<div class="alert alert-danger">ID Karyawan tidak valid</div>');
            redirect('bonus_bulanan/monitoring_omset');
        }
        
        // Get data karyawan
        $karyawan = $this->Karyawan_model->get_by_id($karyawan_id);
        
        if (!$karyawan) {
            $this->session->set_flashdata('error', '<div class="alert alert-danger">Data karyawan tidak ditemukan</div>');
            redirect('bonus_bulanan/monitoring_omset');
        }
        
        $bulan = $this->input->get('bulan') ?: date('n');
        $tahun = $this->input->get('tahun') ?: date('Y');
        
        // Get detail omset harian
        $this->data['detail_omset'] = $this->Bonus_bulanan_model->get_detail_kehadiran_omset($karyawan_id, $bulan, $tahun);
        
        // Get ringkasan omset (includes fuel info)
        $this->data['ringkasan'] = $this->Bonus_bulanan_model->get_ringkasan_omset_karyawan($karyawan_id, $bulan, $tahun);
        
        // Get info lapak karyawan (includes fuel columns)
        $this->data['lapak_info'] = $this->Target_bonus_model->get_lapak_karyawan($karyawan_id);
        
        // Get uang bensin karyawan
        $this->data['uang_bensin_info'] = $this->Bonus_bulanan_model->get_uang_bensin_karyawan($karyawan_id);
        
        // Get all penugasan history
        $this->data['penugasan_history'] = $this->Bonus_bulanan_model->get_all_penugasan_karyawan($karyawan_id);
        
        // Get target bonus yang mungkin dicapai
        $total_omset = isset($this->data['ringkasan']->total_omset) ? $this->data['ringkasan']->total_omset : 0;
        $this->data['target_tercapai'] = $this->Target_bonus_model->get_by_omset($total_omset);
        
        // Get next target
        $this->data['next_target'] = $this->Target_bonus_model->get_next_target($total_omset);
        
        // Get semua target untuk perbandingan
        $this->data['all_targets'] = $this->Target_bonus_model->get_all_active();
        
        // Get riwayat 6 bulan terakhir
        $this->data['riwayat_omset'] = $this->Bonus_bulanan_model->get_riwayat_omset_karyawan($karyawan_id, 6);
        
        // Get jenis penugasan list
        $this->data['jenis_penugasan_list'] = $this->Bonus_bulanan_model->get_jenis_penugasan_list();
        $this->data['is_primary_labels'] = $this->Target_bonus_model->get_is_primary_labels();
        
        // Generate list bulan dan tahun
        $this->data['bulan_list'] = $this->_get_bulan_list();
        $this->data['tahun_list'] = $this->_get_tahun_list();
        
        $this->data['karyawan'] = $karyawan;
        $this->data['bulan'] = $bulan;
        $this->data['tahun'] = $tahun;
        $this->data['nama_bulan'] = $this->_get_nama_bulan($bulan);
        
        // Page data
        $this->data['title'] = 'Detail Omset - ' . $karyawan->nama_lengkap;
        $this->data['page_title'] = 'Detail Monitoring Omset';
        $this->data['breadcrumb'] = array('Bonus & Insentif', 'Monitoring Omset', 'Detail');
        
        // Load views
        $this->load->view('templates/header', $this->data);
        $this->load->view('bonus_bulanan/monitoring_detail', $this->data);
        $this->load->view('templates/footer', $this->data);
    }
    
    // ============================================
    // SECTION 5: AJAX METHODS
    // ============================================
    
    /**
     * Get Data Monitoring via AJAX
     * UPDATED v2.1: Tambah data status karyawan
     */
    public function get_monitoring_data() {
        
        $bulan = $this->input->get('bulan') ?: date('n');
        $tahun = $this->input->get('tahun') ?: date('Y');
        $lapak_id = $this->input->get('lapak_id');
        
        // UPDATED v2.1: Include tanpa penugasan
        $monitoring_data = $this->Bonus_bulanan_model->get_monitoring_omset($bulan, $tahun, null, $lapak_id, true);
        $stats = $this->Bonus_bulanan_model->get_statistik_monitoring($bulan, $tahun);
        $top_performers = $this->Bonus_bulanan_model->get_top_performer($bulan, $tahun, 5);
        $top_lapak = $this->Bonus_bulanan_model->get_top_lapak($bulan, $tahun, 5);
        
        // Add fuel stats
        $total_uang_bensin = $this->Target_bonus_model->get_total_uang_bensin_all_lapak();
        
        // Add stats per status karyawan (NEW v2.1)
        $stats_per_status = $this->Bonus_bulanan_model->get_statistik_bonus_per_status_karyawan($bulan, $tahun);
        
        $response = array(
            'success' => true,
            'data' => $monitoring_data,
            'stats' => $stats,
            'top_performers' => $top_performers,
            'top_lapak' => $top_lapak,
            'total_uang_bensin' => $total_uang_bensin,
            'stats_per_status' => $stats_per_status, // NEW v2.1
            'last_update' => date('H:i:s')
        );
        
        echo json_encode($response);
    }
    
    /**
     * Get Monitoring Lapak Data (AJAX)
     * UPDATED v2.1: Include fuel info
     */
    public function get_monitoring_lapak_data() {
        
        $bulan = $this->input->get('bulan') ?: date('n');
        $tahun = $this->input->get('tahun') ?: date('Y');
        
        $monitoring_lapak = $this->Bonus_bulanan_model->get_monitoring_lapak($bulan, $tahun);
        $ranking_lapak = $this->Target_bonus_model->get_ranking_lapak($bulan, $tahun, 10);
        
        // Add fuel stats
        $stats_bensin = $this->Target_bonus_model->get_statistik_bensin_lapak();
        
        echo json_encode([
            'success' => true,
            'data' => $monitoring_lapak,
            'ranking' => $ranking_lapak,
            'stats_bensin' => $stats_bensin,
            'last_update' => date('H:i:s')
        ]);
    }
    
    /**
     * Get Chart Data via AJAX
     */
    public function get_chart_data() {
        
        $bulan = $this->input->get('bulan') ?: date('n');
        $tahun = $this->input->get('tahun') ?: date('Y');
        $karyawan_id = $this->input->get('karyawan_id');
        $lapak_id = $this->input->get('lapak_id');
        
        $chart_data = $this->Bonus_bulanan_model->get_omset_chart_data($bulan, $tahun, $karyawan_id, $lapak_id);
        
        $response = array(
            'success' => true,
            'labels' => array_column($chart_data, 'tanggal'),
            'omset' => array_column($chart_data, 'total_omset'),
            'jumlah_karyawan' => array_column($chart_data, 'jumlah_karyawan')
        );
        
        echo json_encode($response);
    }
    
    /**
     * Get Chart Data per Lapak (AJAX)
     */
    public function get_chart_per_lapak() {
        
        $bulan = $this->input->get('bulan') ?: date('n');
        $tahun = $this->input->get('tahun') ?: date('Y');
        
        $chart_data = $this->Bonus_bulanan_model->get_omset_chart_per_lapak($bulan, $tahun);
        
        echo json_encode([
            'success' => true,
            'data' => $chart_data
        ]);
    }
    
    /**
     * Get Statistik Pencapaian Target (AJAX)
     * UPDATED v2.1: Include per status_karyawan
     */
    public function get_statistik_pencapaian() {
        
        $bulan = $this->input->get('bulan') ?: date('n');
        $tahun = $this->input->get('tahun') ?: date('Y');
        
        $statistik = $this->Target_bonus_model->get_statistik_pencapaian($bulan, $tahun);
        $distribusi = $this->Target_bonus_model->get_distribusi_target($bulan, $tahun);
        
        // Per jenis penugasan
        $distribusi_per_jenis = $this->Target_bonus_model->get_distribusi_target_per_jenis_penugasan($bulan, $tahun);
        
        // Per status karyawan (NEW v2.1)
        $stats_per_status = $this->Bonus_bulanan_model->get_statistik_bonus_per_status_karyawan($bulan, $tahun);
        
        echo json_encode([
            'success' => true,
            'statistik' => $statistik,
            'distribusi' => $distribusi,
            'distribusi_per_jenis' => $distribusi_per_jenis,
            'stats_per_status' => $stats_per_status // NEW v2.1
        ]);
    }
    
    /**
     * Get Statistik per Jenis Penugasan (AJAX)
     */
    public function get_statistik_jenis_penugasan() {
        
        $bulan = $this->input->get('bulan') ?: date('n');
        $tahun = $this->input->get('tahun') ?: date('Y');
        
        $stats = $this->Bonus_bulanan_model->get_statistik_bonus_per_jenis_penugasan($bulan, $tahun);
        
        echo json_encode([
            'success' => true,
            'data' => $stats
        ]);
    }
    
    /**
     * Get Statistik per Status Karyawan (AJAX) - NEW v2.1
     */
    public function get_statistik_status_karyawan() {
        
        $bulan = $this->input->get('bulan') ?: date('n');
        $tahun = $this->input->get('tahun') ?: date('Y');
        
        $stats = $this->Bonus_bulanan_model->get_statistik_bonus_per_status_karyawan($bulan, $tahun);
        
        // Get total per status
        $totals = array(
            'tetap' => $this->Bonus_bulanan_model->get_total_karyawan_penjual('tetap'),
            'kontrak' => $this->Bonus_bulanan_model->get_total_karyawan_penjual('kontrak'),
            'magang' => $this->Bonus_bulanan_model->get_total_karyawan_penjual('magang')
        );
        
        echo json_encode([
            'success' => true,
            'data' => $stats,
            'totals' => $totals
        ]);
    }
    
    /**
     * Get Fuel Info Lapak (AJAX)
     */
    public function get_fuel_info_lapak() {
        
        $lapak_id = $this->input->get('lapak_id', TRUE);
        
        if (empty($lapak_id)) {
            echo json_encode(['success' => false, 'message' => 'Lapak ID tidak valid']);
            return;
        }
        
        $fuel_info = $this->Target_bonus_model->get_lapak_fuel_info($lapak_id);
        $primary = $this->Target_bonus_model->get_primary_karyawan_lapak($lapak_id);
        
        echo json_encode([
            'success' => true,
            'fuel_info' => $fuel_info,
            'primary_karyawan' => $primary
        ]);
    }
    
    /**
     * Get Riwayat Bensin Lapak (AJAX)
     */
    public function get_riwayat_bensin_lapak() {
        
        $lapak_id = $this->input->get('lapak_id', TRUE);
        $limit = $this->input->get('limit') ?: 12;
        
        if (empty($lapak_id)) {
            echo json_encode(['success' => false, 'message' => 'Lapak ID tidak valid']);
            return;
        }
        
        $riwayat = $this->Bonus_bulanan_model->get_riwayat_bensin_lapak($lapak_id, $limit);
        
        echo json_encode([
            'success' => true,
            'data' => $riwayat
        ]);
    }
    
    // ============================================
    // SECTION 6: EXPORT & PRINT
    // ============================================
    
    /**
     * Export Excel
     * UPDATED v2.1: Tambah kolom status_karyawan
     */
    public function export_excel() {
        
        require_once FCPATH . 'vendor/autoload.php';
        
        $bulan = $this->input->get('bulan') ?: date('n');
        $tahun = $this->input->get('tahun') ?: date('Y');
        $status_pembayaran = $this->input->get('status_pembayaran');
        $lapak_id = $this->input->get('lapak_id');
        $jenis_penugasan = $this->input->get('jenis_penugasan');
        $status_karyawan = $this->input->get('status_karyawan'); // NEW v2.1
        
        $filter = array(
            'bulan' => $bulan,
            'tahun' => $tahun,
            'status_pembayaran' => $status_pembayaran,
            'lapak_id' => $lapak_id,
            'jenis_penugasan' => $jenis_penugasan,
            'status_karyawan' => $status_karyawan // NEW v2.1
        );
        
        $bonus_list = $this->Bonus_bulanan_model->get_all_bonus($filter);
        
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        
        $nama_bulan = $this->_get_nama_bulan($bulan);
        $sheet->setCellValue('A1', 'LAPORAN BONUS BULANAN');
        $sheet->setCellValue('A2', 'Periode: ' . $nama_bulan . ' ' . $tahun);
        $sheet->mergeCells('A1:M1');
        $sheet->mergeCells('A2:M2');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A1:A2')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
        
        // Headers - UPDATED v2.1: Tambah kolom status_karyawan
        $headers = array('No', 'NIK', 'Nama Karyawan', 'Status Karyawan', 'Divisi', 'Lapak', 'Jenis Penugasan', 'Primary', 'Total Hari Kerja', 'Total Omset', 'Target Tercapai', 'Bonus', 'Status');
        $col = 'A';
        foreach ($headers as $header) {
            $sheet->setCellValue($col . '4', $header);
            $col++;
        }
        
        $sheet->getStyle('A4:M4')->getFont()->setBold(true);
        $sheet->getStyle('A4:M4')->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)->getStartColor()->setRGB('28A745');
        $sheet->getStyle('A4:M4')->getFont()->getColor()->setRGB('FFFFFF');
        
        $row = 5;
        $no = 1;
        $total_bonus = 0;
        
        // Stats per status (NEW v2.1)
        $stats_per_status = array(
            'tetap' => array('count' => 0, 'bonus' => 0),
            'kontrak' => array('count' => 0, 'bonus' => 0),
            'magang' => array('count' => 0, 'bonus' => 0)
        );
        
        foreach ($bonus_list as $b) {
            $karyawan_status = $b->status_karyawan ?? 'tetap';
            
            $sheet->setCellValue('A' . $row, $no++);
            $sheet->setCellValue('B' . $row, $b->nik);
            $sheet->setCellValue('C' . $row, $b->nama_karyawan);
            $sheet->setCellValue('D' . $row, ucfirst($karyawan_status)); // NEW v2.1
            $sheet->setCellValue('E' . $row, $b->nama_divisi);
            $sheet->setCellValue('F' . $row, $b->nama_lapak ?? '-');
            $sheet->setCellValue('G' . $row, ucfirst($b->jenis_penugasan ?? '-'));
            $sheet->setCellValue('H' . $row, isset($b->is_primary) && $b->is_primary == 1 ? 'Ya' : 'Tidak');
            $sheet->setCellValue('I' . $row, $b->total_hari_kerja . ' hari');
            $sheet->setCellValue('J' . $row, $b->total_omset_bulanan);
            $sheet->setCellValue('K' . $row, $b->nama_target ?: 'Tidak Tercapai');
            $sheet->setCellValue('L' . $row, $b->bonus_amount);
            $sheet->setCellValue('M' . $row, strtoupper($b->status_pembayaran));
            
            $sheet->getStyle('J' . $row)->getNumberFormat()->setFormatCode('#,##0');
            $sheet->getStyle('L' . $row)->getNumberFormat()->setFormatCode('#,##0');
            
            $total_bonus += $b->bonus_amount;
            
            // Update stats per status (NEW v2.1)
            if (isset($stats_per_status[$karyawan_status])) {
                $stats_per_status[$karyawan_status]['count']++;
                $stats_per_status[$karyawan_status]['bonus'] += $b->bonus_amount;
            }
            
            $row++;
        }
        
        $sheet->setCellValue('K' . $row, 'TOTAL BONUS:');
        $sheet->setCellValue('L' . $row, $total_bonus);
        $sheet->getStyle('K' . $row . ':L' . $row)->getFont()->setBold(true);
        $sheet->getStyle('L' . $row)->getNumberFormat()->setFormatCode('#,##0');
        
        // Summary per status (NEW v2.1)
        $row += 2;
        $sheet->setCellValue('A' . $row, 'RINGKASAN PER STATUS KARYAWAN:');
        $sheet->getStyle('A' . $row)->getFont()->setBold(true);
        $row++;
        
        foreach ($stats_per_status as $status => $stat) {
            $sheet->setCellValue('A' . $row, ucfirst($status) . ':');
            $sheet->setCellValue('B' . $row, $stat['count'] . ' karyawan');
            $sheet->setCellValue('C' . $row, 'Total Bonus: Rp ' . number_format($stat['bonus'], 0, ',', '.'));
            $row++;
        }
        
        foreach (range('A', 'M') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
        
        $filename = 'Bonus_Bulanan_' . $nama_bulan . '_' . $tahun . '_' . date('YmdHis') . '.xlsx';
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="' . $filename . '"');
        header('Cache-Control: max-age=0');
        
        $writer = \PhpOffice\PhpSpreadsheet\IOFactory::createWriter($spreadsheet, 'Xlsx');
        $writer->save('php://output');
        exit;
    }
    
    /**
     * Export Monitoring ke Excel
     * UPDATED v2.1: Tambah kolom status_karyawan
     */
    public function export_monitoring() {
        
        require_once FCPATH . 'vendor/autoload.php';
        
        $bulan = $this->input->get('bulan') ?: date('n');
        $tahun = $this->input->get('tahun') ?: date('Y');
        $lapak_id = $this->input->get('lapak_id');
        
        $monitoring_data = $this->Bonus_bulanan_model->get_monitoring_omset($bulan, $tahun, null, $lapak_id, true);
        $stats = $this->Bonus_bulanan_model->get_statistik_monitoring($bulan, $tahun);
        
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        
        $nama_bulan = $this->_get_nama_bulan($bulan);
        
        // Title
        $sheet->setCellValue('A1', 'MONITORING OMSET KARYAWAN');
        $sheet->setCellValue('A2', 'Periode: ' . $nama_bulan . ' ' . $tahun);
        $sheet->mergeCells('A1:L1');
        $sheet->mergeCells('A2:L2');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A1:A2')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
        
        // Summary
        $sheet->setCellValue('A4', 'Total Karyawan:');
        $sheet->setCellValue('B4', $stats->total_karyawan ?? 0);
        $sheet->setCellValue('C4', 'Total Omset:');
        $sheet->setCellValue('D4', $stats->total_omset ?? 0);
        $sheet->getStyle('D4')->getNumberFormat()->setFormatCode('#,##0');
        
        // Headers - UPDATED v2.1: Tambah kolom status_karyawan
        $headers = array('No', 'NIK', 'Nama Karyawan', 'Status Karyawan', 'Lapak', 'Jenis Penugasan', 'Primary', 'Total Hari Kerja', 'Total Omset', 'Rata-rata/Hari', 'Target Tercapai', 'Estimasi Bonus');
        $col = 'A';
        foreach ($headers as $header) {
            $sheet->setCellValue($col . '6', $header);
            $col++;
        }
        
        $sheet->getStyle('A6:L6')->getFont()->setBold(true);
        $sheet->getStyle('A6:L6')->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)->getStartColor()->setRGB('4CAF50');
        $sheet->getStyle('A6:L6')->getFont()->getColor()->setRGB('FFFFFF');
        
        // Data
        $row = 7;
        $no = 1;
        
        foreach ($monitoring_data as $data) {
            $rata_rata = $data->total_hari_kerja > 0 ? $data->total_omset / $data->total_hari_kerja : 0;
            
            $sheet->setCellValue('A' . $row, $no++);
            $sheet->setCellValue('B' . $row, $data->nik);
            $sheet->setCellValue('C' . $row, $data->nama_karyawan);
            $sheet->setCellValue('D' . $row, ucfirst($data->status_karyawan ?? 'tetap')); // NEW v2.1
            $sheet->setCellValue('E' . $row, $data->nama_lapak ?? '-');
            $sheet->setCellValue('F' . $row, ucfirst($data->jenis_penugasan ?? '-'));
            $sheet->setCellValue('G' . $row, isset($data->is_primary) && $data->is_primary == 1 ? 'Ya' : 'Tidak');
            $sheet->setCellValue('H' . $row, $data->total_hari_kerja . ' hari');
            $sheet->setCellValue('I' . $row, $data->total_omset);
            $sheet->setCellValue('J' . $row, $rata_rata);
            $sheet->setCellValue('K' . $row, $data->target_tercapai ? $data->nama_target : 'Belum Tercapai');
            $sheet->setCellValue('L' . $row, $data->estimasi_bonus);
            
            $sheet->getStyle('I' . $row . ':J' . $row)->getNumberFormat()->setFormatCode('#,##0');
            $sheet->getStyle('L' . $row)->getNumberFormat()->setFormatCode('#,##0');
            
            $row++;
        }
        
        // Auto width
        foreach (range('A', 'L') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
        
        // Download
        $filename = 'Monitoring_Omset_' . $nama_bulan . '_' . $tahun . '_' . date('YmdHis') . '.xlsx';
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="' . $filename . '"');
        header('Cache-Control: max-age=0');
        
        $writer = \PhpOffice\PhpSpreadsheet\IOFactory::createWriter($spreadsheet, 'Xlsx');
        $writer->save('php://output');
        exit;
    }
    
    /**
     * Export Laporan per Lapak
     * UPDATED v2.1: Include fuel info dan primary karyawan
     */
    public function export_lapak() {
        
        require_once FCPATH . 'vendor/autoload.php';
        
        $bulan = $this->input->get('bulan') ?: date('n');
        $tahun = $this->input->get('tahun') ?: date('Y');
        
        $stats_lapak = $this->Target_bonus_model->get_statistik_omset_per_lapak($bulan, $tahun);
        
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        
        $nama_bulan = $this->_get_nama_bulan($bulan);
        
        // Title
        $sheet->setCellValue('A1', 'LAPORAN PERFORMA LAPAK');
        $sheet->setCellValue('A2', 'Periode: ' . $nama_bulan . ' ' . $tahun);
        $sheet->mergeCells('A1:N1');
        $sheet->mergeCells('A2:N2');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A1:A2')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
        
        // Headers - UPDATED v2.1: Tambah kolom fuel
        $headers = array('No', 'Kode', 'Nama Lapak', 'Kecamatan', 'Jenis Lokasi', 'PJ Lapak', 'Jumlah Karyawan', 'Hari Buka', 'Total Omset', 'Total Porsi', 'Rata-rata/Hari', 'Uang Bensin', 'BBM Harian', 'Status Target');
        $col = 'A';
        foreach ($headers as $header) {
            $sheet->setCellValue($col . '4', $header);
            $col++;
        }
        
        $sheet->getStyle('A4:N4')->getFont()->setBold(true);
        $sheet->getStyle('A4:N4')->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)->getStartColor()->setRGB('2196F3');
        $sheet->getStyle('A4:N4')->getFont()->getColor()->setRGB('FFFFFF');
        
        // Data
        $row = 5;
        $no = 1;
        $total_omset = 0;
        $total_uang_bensin = 0;
        
        foreach ($stats_lapak as $data) {
            $sheet->setCellValue('A' . $row, $no++);
            $sheet->setCellValue('B' . $row, $data->kode_lapak);
            $sheet->setCellValue('C' . $row, $data->nama_lapak);
            $sheet->setCellValue('D' . $row, $data->kecamatan ?? '-');
            $sheet->setCellValue('E' . $row, ucfirst($data->jenis_lokasi));
            $sheet->setCellValue('F' . $row, $data->nama_pj ?? '-');
            $sheet->setCellValue('G' . $row, $data->jumlah_karyawan);
            $sheet->setCellValue('H' . $row, $data->total_hari_buka . ' hari');
            $sheet->setCellValue('I' . $row, $data->total_omset);
            $sheet->setCellValue('J' . $row, $data->total_porsi);
            $sheet->setCellValue('K' . $row, $data->rata_rata_omset);
            $sheet->setCellValue('L' . $row, $data->uang_bensin_bulanan ?? 0);
            $sheet->setCellValue('M' . $row, $data->bbm_harian ?? 0);
            $sheet->setCellValue('N' . $row, $data->target_tercapai ? $data->nama_target : 'Belum Tercapai');
            
            $sheet->getStyle('I' . $row . ':M' . $row)->getNumberFormat()->setFormatCode('#,##0');
            
            $total_omset += $data->total_omset;
            $total_uang_bensin += ($data->uang_bensin_bulanan ?? 0);
            $row++;
        }
        
        // Total
        $sheet->setCellValue('H' . $row, 'TOTAL:');
        $sheet->setCellValue('I' . $row, $total_omset);
        $sheet->setCellValue('L' . $row, $total_uang_bensin);
        $sheet->getStyle('H' . $row . ':M' . $row)->getFont()->setBold(true);
        $sheet->getStyle('I' . $row)->getNumberFormat()->setFormatCode('#,##0');
        $sheet->getStyle('L' . $row)->getNumberFormat()->setFormatCode('#,##0');
        
        // Auto width
        foreach (range('A', 'N') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
        
        // Download
        $filename = 'Laporan_Lapak_' . $nama_bulan . '_' . $tahun . '_' . date('YmdHis') . '.xlsx';
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="' . $filename . '"');
        header('Cache-Control: max-age=0');
        
        $writer = \PhpOffice\PhpSpreadsheet\IOFactory::createWriter($spreadsheet, 'Xlsx');
        $writer->save('php://output');
        exit;
    }
    
    /**
     * Export Laporan Bensin
     */
    public function export_bensin() {
        
        require_once FCPATH . 'vendor/autoload.php';
        
        $laporan_bensin = $this->Bonus_bulanan_model->get_laporan_bensin_all_lapak();
        
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        
        // Title
        $sheet->setCellValue('A1', 'LAPORAN UANG BENSIN PER LAPAK');
        $sheet->setCellValue('A2', 'Tanggal Export: ' . date('d/m/Y H:i'));
        $sheet->mergeCells('A1:K1');
        $sheet->mergeCells('A2:K2');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A1:A2')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
        
        // Headers
        $headers = array('No', 'Kode', 'Nama Lapak', 'Kecamatan', 'PJ Lapak', 'KM Awal', 'KM Akhir', 'Total KM', 'KM/Liter', 'BBM Harian', 'Uang Bensin/Bulan');
        $col = 'A';
        foreach ($headers as $header) {
            $sheet->setCellValue($col . '4', $header);
            $col++;
        }
        
        $sheet->getStyle('A4:K4')->getFont()->setBold(true);
        $sheet->getStyle('A4:K4')->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)->getStartColor()->setRGB('FF9800');
        $sheet->getStyle('A4:K4')->getFont()->getColor()->setRGB('FFFFFF');
        
        // Data
        $row = 5;
        $no = 1;
        $total_uang_bensin = 0;
        
        foreach ($laporan_bensin as $data) {
            $sheet->setCellValue('A' . $row, $no++);
            $sheet->setCellValue('B' . $row, $data->kode_lapak);
            $sheet->setCellValue('C' . $row, $data->nama_lapak);
            $sheet->setCellValue('D' . $row, $data->kecamatan ?? '-');
            $sheet->setCellValue('E' . $row, $data->nama_pj ?? '-');
            $sheet->setCellValue('F' . $row, $data->km_awal ?? 0);
            $sheet->setCellValue('G' . $row, $data->km_akhir ?? 0);
            $sheet->setCellValue('H' . $row, $data->total_km ?? 0);
            $sheet->setCellValue('I' . $row, $data->km_per_liter ?? 45);
            $sheet->setCellValue('J' . $row, $data->bbm_harian ?? 0);
            $sheet->setCellValue('K' . $row, $data->uang_bensin_bulanan ?? 0);
            
            $sheet->getStyle('F' . $row . ':K' . $row)->getNumberFormat()->setFormatCode('#,##0');
            
            $total_uang_bensin += ($data->uang_bensin_bulanan ?? 0);
            $row++;
        }
        
        // Total
        $sheet->setCellValue('J' . $row, 'TOTAL:');
        $sheet->setCellValue('K' . $row, $total_uang_bensin);
        $sheet->getStyle('J' . $row . ':K' . $row)->getFont()->setBold(true);
        $sheet->getStyle('K' . $row)->getNumberFormat()->setFormatCode('#,##0');
        
        // Auto width
        foreach (range('A', 'K') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
        
        // Download
        $filename = 'Laporan_Bensin_Lapak_' . date('YmdHis') . '.xlsx';
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="' . $filename . '"');
        header('Cache-Control: max-age=0');
        
        $writer = \PhpOffice\PhpSpreadsheet\IOFactory::createWriter($spreadsheet, 'Xlsx');
        $writer->save('php://output');
        exit;
    }
    
    /**
     * Print Laporan
     * UPDATED v2.1: Include stats per status karyawan
     */
    public function print_laporan() {
        
        $bulan = $this->input->get('bulan') ?: date('n');
        $tahun = $this->input->get('tahun') ?: date('Y');
        $lapak_id = $this->input->get('lapak_id');
        
        $filter = array(
            'bulan' => $bulan,
            'tahun' => $tahun,
            'lapak_id' => $lapak_id
        );
        
        $this->data['bonus_list'] = $this->Bonus_bulanan_model->get_all_bonus($filter);
        $this->data['stats'] = $this->Bonus_bulanan_model->get_statistik_bonus($bulan, $tahun);
        $this->data['stats_per_lapak'] = $this->Bonus_bulanan_model->get_statistik_bonus_per_lapak($bulan, $tahun);
        
        // Stats per jenis penugasan
        $this->data['stats_per_jenis_penugasan'] = $this->Bonus_bulanan_model->get_statistik_bonus_per_jenis_penugasan($bulan, $tahun);
        
        // Stats per status karyawan (NEW v2.1)
        $this->data['stats_per_status_karyawan'] = $this->Bonus_bulanan_model->get_statistik_bonus_per_status_karyawan($bulan, $tahun);
        
        // Total uang bensin
        $this->data['total_uang_bensin'] = $this->Target_bonus_model->get_total_uang_bensin_all_lapak();
        
        $this->data['bulan'] = $bulan;
        $this->data['tahun'] = $tahun;
        $this->data['nama_bulan'] = $this->_get_nama_bulan($bulan);
        
        $this->load->model('Settings_model');
        $this->data['company'] = $this->Settings_model->get_company_info();
        
        $this->load->view('bonus_bulanan/print_laporan', $this->data);
    }
    
    // ============================================
    // SECTION 7: HELPER METHODS
    // ============================================
    
    private function _get_bulan_list() {
        return array(
            1 => 'Januari',
            2 => 'Februari',
            3 => 'Maret',
            4 => 'April',
            5 => 'Mei',
            6 => 'Juni',
            7 => 'Juli',
            8 => 'Agustus',
            9 => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Desember'
        );
    }
    
    private function _get_nama_bulan($bulan) {
        $list = $this->_get_bulan_list();
        return isset($list[$bulan]) ? $list[$bulan] : '';
    }
    
    private function _get_tahun_list() {
        $tahun_sekarang = date('Y');
        $list = array();
        for ($i = 0; $i < 5; $i++) {
            $list[] = $tahun_sekarang - $i;
        }
        return $list;
    }
    
    private function _hitung_statistik_detail($bonus) {
        $stats = new stdClass();
        
        // Rata-rata omset harian
        if ($bonus->total_hari_kerja > 0) {
            $stats->rata_rata_omset_harian = $bonus->total_omset_bulanan / $bonus->total_hari_kerja;
        } else {
            $stats->rata_rata_omset_harian = 0;
        }
        
        // Get target minimum dari database
        $target_minimum = $this->Target_bonus_model->get_target_minimum();
        if (!$target_minimum || $target_minimum == 0) {
            $target_minimum = 4500000; // Default fallback
        }
        
        // Persentase pencapaian
        if ($target_minimum > 0) {
            $stats->persentase_pencapaian = ($bonus->total_omset_bulanan / $target_minimum) * 100;
        } else {
            $stats->persentase_pencapaian = 0;
        }
        
        // Status pencapaian
        if ($bonus->target_tercapai) {
            $stats->status_pencapaian = 'Tercapai';
            $stats->status_class = 'success';
        } else {
            $stats->status_pencapaian = 'Tidak Tercapai';
            $stats->status_class = 'danger';
        }
        
        // Selisih dari target minimum
        $stats->selisih_target = $bonus->total_omset_bulanan - $target_minimum;
        
        // Proyeksi akhir bulan
        $hari_dalam_bulan = cal_days_in_month(CAL_GREGORIAN, $bonus->bulan, $bonus->tahun);
        if ($bonus->total_hari_kerja > 0) {
            $sisa_hari = $hari_dalam_bulan - $bonus->total_hari_kerja;
            $proyeksi = $bonus->total_omset_bulanan + ($stats->rata_rata_omset_harian * $sisa_hari);
            $stats->proyeksi_akhir_bulan = $proyeksi;
        } else {
            $stats->proyeksi_akhir_bulan = 0;
        }
        
        // Info uang bensin
        if (isset($bonus->lapak_uang_bensin_bulanan)) {
            $stats->uang_bensin = $bonus->lapak_uang_bensin_bulanan;
        } else {
            $uang_bensin_info = $this->Bonus_bulanan_model->get_uang_bensin_karyawan($bonus->karyawan_id);
            $stats->uang_bensin = $uang_bensin_info ? $uang_bensin_info->uang_bensin : 0;
            $stats->sumber_uang_bensin = $uang_bensin_info ? $uang_bensin_info->sumber : 'tidak_ada';
        }
        
        // Status karyawan (NEW v2.1)
        $stats->status_karyawan = $bonus->status_karyawan ?? 'tetap';
        
        return $stats;
    }
}

/* End of file Bonus_bulanan.php */
/* Location: ./application/controllers/Bonus_bulanan.php */