<?php
// ============================================
// FILE: application/models/Divisi_model.php
// Model untuk Manajemen Data Divisi & Jabatan
// VERSION: 2.3 - Integrated with gaji_status_karyawan
// ============================================
// PENTING:
// - gaji_pokok_harian di tabel divisi adalah GENERATED ALWAYS AS (auto-calculated)
// - gaji_pokok_harian di tabel gaji_status_karyawan juga GENERATED ALWAYS AS
// - JANGAN pernah mencoba insert/update kolom GENERATED!
// ============================================
// CHANGELOG v2.3:
// - Added insert_divisi_with_gaji_status() untuk insert gabungan
// - Added update_divisi_with_gaji_status() untuk update gabungan
// - Added CRUD methods untuk gaji_status_karyawan
// - All operations use database transactions
// ============================================

defined('BASEPATH') OR exit('No direct script access allowed');

class Divisi_model extends CI_Model {
    
    private $table = 'divisi';
    private $table_gaji_status = 'gaji_status_karyawan';
    
    // Default percentage for gaji per status
    const GAJI_PERCENTAGE = [
        'tetap'   => 1.00,  // 100%
        'kontrak' => 0.80,  // 80%
        'magang'  => 0.60   // 60%
    ];
    
    public function __construct() {
        parent::__construct();
    }
    
    // ============================================
    // GET DATA - DIVISI
    // ============================================
    
    /**
     * Get All Divisi dengan Filter
     */
    public function get_all_divisi($status = 'all', $search = null) {
        
        $this->db->select('*');
        $this->db->from($this->table);
        
        // Filter by status
        if ($status !== 'all') {
            $this->db->where('is_active', $status == 'aktif' ? 1 : 0);
        }
        
        // Search
        if ($search) {
            $this->db->group_start();
            $this->db->like('kode_divisi', $search);
            $this->db->or_like('nama_divisi', $search);
            $this->db->group_end();
        }
        
        $this->db->order_by('nama_divisi', 'ASC');
        
        return $this->db->get()->result();
    }
    
    /**
     * Get Divisi by ID
     */
    public function get_divisi_by_id($id) {
        
        $this->db->select('*');
        $this->db->from($this->table);
        $this->db->where('id', $id);
        
        return $this->db->get()->row();
    }
    
    /**
     * Get Divisi by Kode
     */
    public function get_divisi_by_kode($kode_divisi) {
        
        $this->db->select('*');
        $this->db->from($this->table);
        $this->db->where('kode_divisi', $kode_divisi);
        
        return $this->db->get()->row();
    }
    
    /**
     * Get Divisi Aktif (untuk dropdown)
     */
    public function get_divisi_aktif() {
        
        $this->db->select('*');
        $this->db->from($this->table);
        $this->db->where('is_active', 1);
        $this->db->order_by('nama_divisi', 'ASC');
        
        return $this->db->get()->result();
    }
    
    /**
     * Get semua divisi aktif (alias)
     */
    public function get_all_active() {
        return $this->get_divisi_aktif();
    }
    
    /**
     * Get divisi by ID (alias)
     */
    public function get_by_id($id) {
        return $this->get_divisi_by_id($id);
    }
    
    // ============================================
    // COUNT DATA
    // ============================================
    
    /**
     * Count Divisi
     */
    public function count_divisi($is_active = null) {
        
        if ($is_active !== null) {
            $this->db->where('is_active', $is_active);
        }
        
        return $this->db->count_all_results($this->table);
    }
    
    /**
     * Count Karyawan dalam Divisi
     */
    public function count_karyawan_divisi($divisi_id, $status = null) {
        
        $this->db->where('divisi_id', $divisi_id);
        
        if ($status) {
            $this->db->where('status', $status);
        }
        
        return $this->db->count_all_results('karyawan');
    }
    
    // ============================================
    // INSERT - DIVISI ONLY (Simple)
    // ============================================
    
    /**
     * Insert Divisi (tanpa gaji status)
     * 
     * CATATAN: gaji_pokok_harian adalah GENERATED column, jangan di-insert!
     */
    public function insert_divisi($data) {
        
        // Remove gaji_pokok_harian if exists (it's a GENERATED column)
        unset($data['gaji_pokok_harian']);
        
        $data['created_at'] = date('Y-m-d H:i:s');
        
        return $this->db->insert($this->table, $data);
    }
    
    // ============================================
    // INSERT - DIVISI + GAJI STATUS (Integrated)
    // ============================================
    
    /**
     * Insert Divisi dengan Gaji per Status Karyawan
     * Menggunakan database transaction
     * 
     * @param array $divisi_data Data divisi
     * @param array $gaji_status_data Array gaji per status [
     *     'tetap' => ['gaji_pokok_bulanan' => 800000],
     *     'kontrak' => ['gaji_pokok_bulanan' => 640000],
     *     'magang' => ['gaji_pokok_bulanan' => 480000]
     * ]
     * @return int|false Insert ID atau false jika gagal
     */
    public function insert_divisi_with_gaji_status($divisi_data, $gaji_status_data = []) {
        
        // Start transaction
        $this->db->trans_start();
        
        // 1. Insert Divisi
        // Remove GENERATED column
        unset($divisi_data['gaji_pokok_harian']);
        $divisi_data['created_at'] = date('Y-m-d H:i:s');
        
        $this->db->insert($this->table, $divisi_data);
        $divisi_id = $this->db->insert_id();
        
        if (!$divisi_id) {
            $this->db->trans_rollback();
            return false;
        }
        
        // 2. Insert Gaji Status Karyawan
        $gaji_base = isset($divisi_data['gaji_pokok_bulanan']) ? (float)$divisi_data['gaji_pokok_bulanan'] : 0;
        
        foreach (['tetap', 'kontrak', 'magang'] as $status) {
            
            // Determine gaji untuk status ini
            if (isset($gaji_status_data[$status]['gaji_pokok_bulanan']) && 
                $gaji_status_data[$status]['gaji_pokok_bulanan'] > 0) {
                // Use custom value
                $gaji_bulanan = (float)$gaji_status_data[$status]['gaji_pokok_bulanan'];
            } else {
                // Use default percentage
                $gaji_bulanan = $gaji_base * self::GAJI_PERCENTAGE[$status];
            }
            
            // Prepare data for gaji_status_karyawan
            // JANGAN include gaji_pokok_harian - it's GENERATED!
            $gaji_data = [
                'divisi_id' => $divisi_id,
                'status_karyawan' => $status,
                'gaji_pokok_bulanan' => $gaji_bulanan,
                'keterangan' => isset($gaji_status_data[$status]['keterangan']) 
                    ? $gaji_status_data[$status]['keterangan'] 
                    : null,
                'is_active' => 1,
                'created_at' => date('Y-m-d H:i:s')
            ];
            
            $this->db->insert($this->table_gaji_status, $gaji_data);
        }
        
        // Complete transaction
        $this->db->trans_complete();
        
        if ($this->db->trans_status() === FALSE) {
            return false;
        }
        
        return $divisi_id;
    }
    
    // ============================================
    // UPDATE - DIVISI ONLY (Simple)
    // ============================================
    
    /**
     * Update Divisi (tanpa gaji status)
     * 
     * CATATAN: gaji_pokok_harian adalah GENERATED column, jangan di-update!
     */
    public function update_divisi($id, $data) {
        
        // Remove gaji_pokok_harian if exists (it's a GENERATED column)
        unset($data['gaji_pokok_harian']);
        
        $data['updated_at'] = date('Y-m-d H:i:s');
        
        $this->db->where('id', $id);
        return $this->db->update($this->table, $data);
    }
    
    // ============================================
    // UPDATE - DIVISI + GAJI STATUS (Integrated)
    // ============================================
    
    /**
     * Update Divisi dengan Gaji per Status Karyawan
     * Menggunakan database transaction
     * 
     * @param int $divisi_id ID Divisi
     * @param array $divisi_data Data divisi
     * @param array $gaji_status_data Array gaji per status
     * @return bool Success or failure
     */
    public function update_divisi_with_gaji_status($divisi_id, $divisi_data, $gaji_status_data = []) {
        
        // Start transaction
        $this->db->trans_start();
        
        // 1. Update Divisi
        // Remove GENERATED column
        unset($divisi_data['gaji_pokok_harian']);
        $divisi_data['updated_at'] = date('Y-m-d H:i:s');
        
        $this->db->where('id', $divisi_id);
        $this->db->update($this->table, $divisi_data);
        
        // 2. Update/Insert Gaji Status Karyawan
        $gaji_base = isset($divisi_data['gaji_pokok_bulanan']) ? (float)$divisi_data['gaji_pokok_bulanan'] : 0;
        
        // Get existing gaji status
        $existing = $this->get_gaji_status_by_divisi($divisi_id);
        $existing_map = [];
        foreach ($existing as $row) {
            $existing_map[$row->status_karyawan] = $row;
        }
        
        foreach (['tetap', 'kontrak', 'magang'] as $status) {
            
            // Determine gaji untuk status ini
            if (isset($gaji_status_data[$status]['gaji_pokok_bulanan']) && 
                $gaji_status_data[$status]['gaji_pokok_bulanan'] > 0) {
                // Use custom value
                $gaji_bulanan = (float)$gaji_status_data[$status]['gaji_pokok_bulanan'];
            } else {
                // Use default percentage
                $gaji_bulanan = $gaji_base * self::GAJI_PERCENTAGE[$status];
            }
            
            // Prepare data - JANGAN include gaji_pokok_harian (GENERATED)!
            $gaji_data = [
                'gaji_pokok_bulanan' => $gaji_bulanan,
                'keterangan' => isset($gaji_status_data[$status]['keterangan']) 
                    ? $gaji_status_data[$status]['keterangan'] 
                    : null,
                'updated_at' => date('Y-m-d H:i:s')
            ];
            
            if (isset($existing_map[$status])) {
                // Update existing
                $this->db->where('id', $existing_map[$status]->id);
                $this->db->update($this->table_gaji_status, $gaji_data);
            } else {
                // Insert new
                $gaji_data['divisi_id'] = $divisi_id;
                $gaji_data['status_karyawan'] = $status;
                $gaji_data['is_active'] = 1;
                $gaji_data['created_at'] = date('Y-m-d H:i:s');
                unset($gaji_data['updated_at']);
                
                $this->db->insert($this->table_gaji_status, $gaji_data);
            }
        }
        
        // Complete transaction
        $this->db->trans_complete();
        
        return $this->db->trans_status();
    }
    
    // ============================================
    // DELETE
    // ============================================
    
    /**
     * Delete Divisi (akan delete juga gaji_status_karyawan terkait)
     */
    public function delete_divisi($id) {
        
        // Start transaction
        $this->db->trans_start();
        
        // Delete gaji_status_karyawan first (karena ada FK)
        $this->db->where('divisi_id', $id);
        $this->db->delete($this->table_gaji_status);
        
        // Delete divisi
        $this->db->where('id', $id);
        $this->db->delete($this->table);
        
        // Complete transaction
        $this->db->trans_complete();
        
        return $this->db->trans_status();
    }
    
    /**
     * Update Status Divisi
     */
    public function update_status($id, $is_active) {
        
        $data = array(
            'is_active' => $is_active,
            'updated_at' => date('Y-m-d H:i:s')
        );
        
        $this->db->where('id', $id);
        return $this->db->update($this->table, $data);
    }
    
    // ============================================
    // GAJI STATUS KARYAWAN - CRUD
    // ============================================
    
    /**
     * Get All Gaji Status by Divisi ID
     * 
     * @param int $divisi_id
     * @param bool $active_only Only get active records
     * @return array
     */
    public function get_gaji_status_by_divisi($divisi_id, $active_only = false) {
        
        $this->db->select('*');
        $this->db->from($this->table_gaji_status);
        $this->db->where('divisi_id', $divisi_id);
        
        if ($active_only) {
            $this->db->where('is_active', 1);
        }
        
        $this->db->order_by("FIELD(status_karyawan, 'tetap', 'kontrak', 'magang')");
        
        return $this->db->get()->result();
    }
    
    /**
     * Get Gaji Status by ID
     * 
     * @param int $id
     * @return object|null
     */
    public function get_gaji_status_by_id($id) {
        
        $this->db->where('id', $id);
        return $this->db->get($this->table_gaji_status)->row();
    }
    
    /**
     * Get Single Gaji Status by Divisi & Status Karyawan
     * 
     * @param int $divisi_id
     * @param string $status_karyawan (tetap/kontrak/magang)
     * @return object|null
     */
    public function get_single_gaji_status($divisi_id, $status_karyawan) {
        
        $this->db->where('divisi_id', $divisi_id);
        $this->db->where('status_karyawan', $status_karyawan);
        $this->db->where('is_active', 1);
        
        return $this->db->get($this->table_gaji_status)->row();
    }
    
    /**
     * Insert Single Gaji Status
     * 
     * @param array $data
     * @return int|false Insert ID atau false
     */
    public function insert_gaji_status($data) {
        
        // Remove GENERATED column
        unset($data['gaji_pokok_harian']);
        
        $data['created_at'] = date('Y-m-d H:i:s');
        
        if ($this->db->insert($this->table_gaji_status, $data)) {
            return $this->db->insert_id();
        }
        return false;
    }
    
    /**
     * Update Single Gaji Status
     * 
     * @param int $id
     * @param array $data
     * @return bool
     */
    public function update_gaji_status($id, $data) {
        
        // Remove GENERATED column
        unset($data['gaji_pokok_harian']);
        
        $data['updated_at'] = date('Y-m-d H:i:s');
        
        $this->db->where('id', $id);
        return $this->db->update($this->table_gaji_status, $data);
    }
    
    /**
     * Delete Gaji Status by Divisi
     * 
     * @param int $divisi_id
     * @return bool
     */
    public function delete_gaji_status_by_divisi($divisi_id) {
        
        $this->db->where('divisi_id', $divisi_id);
        return $this->db->delete($this->table_gaji_status);
    }
    
    /**
     * Toggle Gaji Status Active/Inactive
     * 
     * @param int $id
     * @param int $is_active
     * @return bool
     */
    public function toggle_gaji_status($id, $is_active) {
        
        $this->db->where('id', $id);
        return $this->db->update($this->table_gaji_status, [
            'is_active' => $is_active,
            'updated_at' => date('Y-m-d H:i:s')
        ]);
    }
    
    // ============================================
    // VALIDATION HELPERS
    // ============================================
    
    /**
     * Check Kode Divisi Exists (untuk edit - exclude ID tertentu)
     */
    public function check_kode_exists($kode_divisi, $exclude_id = null) {
        
        $this->db->where('kode_divisi', $kode_divisi);
        
        if ($exclude_id) {
            $this->db->where('id !=', $exclude_id);
        }
        
        return $this->db->count_all_results($this->table) > 0;
    }
    
    // ============================================
    // DROPDOWN OPTIONS
    // ============================================
    
    /**
     * Get Dropdown Divisi Aktif
     */
    public function get_dropdown_divisi() {
        
        $this->db->select('id, kode_divisi, nama_divisi');
        $this->db->from($this->table);
        $this->db->where('is_active', 1);
        $this->db->order_by('nama_divisi', 'ASC');
        
        $result = $this->db->get()->result();
        
        $dropdown = array('' => '-- Pilih Divisi --');
        foreach ($result as $row) {
            $dropdown[$row->id] = $row->kode_divisi . ' - ' . $row->nama_divisi;
        }
        
        return $dropdown;
    }
    
    // ============================================
    // STATISTIK
    // ============================================
    
    /**
     * Get Statistik Divisi dengan Jumlah Karyawan
     */
    public function get_statistik_divisi() {
        
        $this->db->select('
            d.*,
            COUNT(k.id) as total_karyawan,
            COUNT(CASE WHEN k.status = "aktif" THEN 1 END) as karyawan_aktif,
            COUNT(CASE WHEN k.status = "non-aktif" THEN 1 END) as karyawan_non_aktif,
            COUNT(CASE WHEN k.status = "resign" THEN 1 END) as karyawan_resign
        ');
        $this->db->from('divisi d');
        $this->db->join('karyawan k', 'k.divisi_id = d.id', 'left');
        $this->db->where('d.is_active', 1);
        $this->db->group_by('d.id');
        $this->db->order_by('d.nama_divisi', 'ASC');
        
        return $this->db->get()->result();
    }
    
    /**
     * Get Statistik Divisi dengan Breakdown per Status Karyawan
     * Menampilkan jumlah karyawan per status (tetap/kontrak/magang)
     */
    public function get_statistik_divisi_detail() {
        
        $this->db->select('
            d.*,
            COUNT(k.id) as total_karyawan,
            COUNT(CASE WHEN k.status = "aktif" AND k.status_karyawan = "tetap" THEN 1 END) as karyawan_tetap,
            COUNT(CASE WHEN k.status = "aktif" AND k.status_karyawan = "kontrak" THEN 1 END) as karyawan_kontrak,
            COUNT(CASE WHEN k.status = "aktif" AND k.status_karyawan = "magang" THEN 1 END) as karyawan_magang,
            COUNT(CASE WHEN k.status = "aktif" THEN 1 END) as karyawan_aktif,
            COUNT(CASE WHEN k.status = "non-aktif" THEN 1 END) as karyawan_non_aktif,
            COUNT(CASE WHEN k.status = "resign" THEN 1 END) as karyawan_resign
        ');
        $this->db->from('divisi d');
        $this->db->join('karyawan k', 'k.divisi_id = d.id', 'left');
        $this->db->where('d.is_active', 1);
        $this->db->group_by('d.id');
        $this->db->order_by('d.nama_divisi', 'ASC');
        
        return $this->db->get()->result();
    }
    
    /**
     * Get Divisi dengan Gaji Tertinggi
     */
    public function get_divisi_gaji_tertinggi($limit = 5) {
        
        $this->db->select('*');
        $this->db->from($this->table);
        $this->db->where('is_active', 1);
        $this->db->order_by('gaji_pokok_bulanan', 'DESC');
        $this->db->limit($limit);
        
        return $this->db->get()->result();
    }
    
    /**
     * Get Divisi dengan Jumlah Karyawan Terbanyak
     */
    public function get_divisi_karyawan_terbanyak($limit = 5) {
        
        $this->db->select('d.*, COUNT(k.id) as total_karyawan');
        $this->db->from('divisi d');
        $this->db->join('karyawan k', 'k.divisi_id = d.id AND k.status = "aktif"', 'left');
        $this->db->where('d.is_active', 1);
        $this->db->group_by('d.id');
        $this->db->order_by('total_karyawan', 'DESC');
        $this->db->limit($limit);
        
        return $this->db->get()->result();
    }
    
    /**
     * Get Total Gaji Pokok Seluruh Divisi
     */
    public function get_total_gaji_pokok() {
        
        $this->db->select('SUM(gaji_pokok_bulanan) as total_gaji');
        $this->db->from($this->table);
        $this->db->where('is_active', 1);
        
        $result = $this->db->get()->row();
        return $result ? $result->total_gaji : 0;
    }
    
    /**
     * Get Estimasi Total Gaji Bulanan (Gaji Pokok × Jumlah Karyawan)
     * NOTE: Ini hanya estimasi kasar, gaji sebenarnya dihitung berdasarkan status karyawan
     */
    public function get_estimasi_total_gaji_bulanan() {
        
        // More accurate: join dengan gaji_status_karyawan
        $query = "
            SELECT SUM(
                CASE 
                    WHEN gsk.gaji_pokok_bulanan IS NOT NULL THEN gsk.gaji_pokok_bulanan
                    ELSE d.gaji_pokok_bulanan
                END
            ) as estimasi_total
            FROM karyawan k
            JOIN divisi d ON d.id = k.divisi_id
            LEFT JOIN gaji_status_karyawan gsk ON gsk.divisi_id = k.divisi_id 
                AND gsk.status_karyawan = k.status_karyawan
                AND gsk.is_active = 1
            WHERE k.status = 'aktif'
            AND d.is_active = 1
        ";
        
        $result = $this->db->query($query)->row();
        return $result ? $result->estimasi_total : 0;
    }
    
    // ============================================
    // METHOD - TERKAIT UANG BENSIN
    // ============================================
    
    /**
     * Get Tarif Uang Bensin per KM untuk Divisi
     * 
     * @param int $divisi_id
     * @return float Tarif per KM
     */
    public function get_tarif_bensin_per_km($divisi_id) {
        
        $this->db->select('uang_bensin_per_km');
        $this->db->from($this->table);
        $this->db->where('id', $divisi_id);
        
        $result = $this->db->get()->row();
        return $result ? (float)$result->uang_bensin_per_km : 0;
    }
    
    /**
     * Hitung Uang Bensin Bulanan untuk Karyawan
     * Formula: tarif_per_km × jarak_tempuh_km
     * 
     * @param int $divisi_id
     * @param float $jarak_tempuh_km Jarak tempuh karyawan dalam KM
     * @return float Uang bensin bulanan
     */
    public function hitung_uang_bensin_bulanan($divisi_id, $jarak_tempuh_km) {
        
        $tarif_per_km = $this->get_tarif_bensin_per_km($divisi_id);
        return $tarif_per_km * $jarak_tempuh_km;
    }
    
    /**
     * Update Tarif Uang Bensin per KM
     * 
     * @param int $divisi_id
     * @param float $tarif_per_km
     * @return bool
     */
    public function update_tarif_bensin($divisi_id, $tarif_per_km) {
        
        $data = array(
            'uang_bensin_per_km' => $tarif_per_km,
            'updated_at' => date('Y-m-d H:i:s')
        );
        
        $this->db->where('id', $divisi_id);
        return $this->db->update($this->table, $data);
    }
    
    // ============================================
    // METHOD - RELASI KE GAJI STATUS KARYAWAN
    // ============================================
    
    /**
     * Get Divisi dengan Daftar Gaji per Status Karyawan
     * Join ke tabel gaji_status_karyawan
     * 
     * @param int $divisi_id
     * @return object Divisi dengan array gaji_per_status
     */
    public function get_divisi_with_gaji_status($divisi_id) {
        
        // Get data divisi
        $divisi = $this->get_divisi_by_id($divisi_id);
        
        if (!$divisi) {
            return null;
        }
        
        // Get gaji per status karyawan
        $divisi->gaji_per_status = $this->get_gaji_status_by_divisi($divisi_id, true);
        
        // Also create associative array for easier access
        $divisi->gaji_status = [];
        foreach ($divisi->gaji_per_status as $gaji) {
            $divisi->gaji_status[$gaji->status_karyawan] = $gaji;
        }
        
        return $divisi;
    }
    
    /**
     * Get All Divisi dengan Info Gaji per Status
     * 
     * @return array
     */
    public function get_all_divisi_with_gaji_status() {
        
        $divisi_list = $this->get_divisi_aktif();
        
        foreach ($divisi_list as &$divisi) {
            $divisi->gaji_per_status = $this->get_gaji_status_by_divisi($divisi->id, true);
            
            // Also create associative array
            $divisi->gaji_status = [];
            foreach ($divisi->gaji_per_status as $gaji) {
                $divisi->gaji_status[$gaji->status_karyawan] = $gaji;
            }
        }
        
        return $divisi_list;
    }
    
    /**
     * Get Gaji Pokok Berdasarkan Divisi dan Status Karyawan
     * 
     * @param int $divisi_id
     * @param string $status_karyawan (tetap/kontrak/magang)
     * @return float Gaji pokok bulanan
     */
    public function get_gaji_by_status($divisi_id, $status_karyawan) {
        
        // Cek di tabel gaji_status_karyawan dulu
        $gaji_status = $this->get_single_gaji_status($divisi_id, $status_karyawan);
        
        if ($gaji_status) {
            return (float)$gaji_status->gaji_pokok_bulanan;
        }
        
        // Fallback ke gaji_pokok_bulanan di tabel divisi dengan percentage
        $divisi = $this->get_divisi_by_id($divisi_id);
        if ($divisi) {
            $percentage = isset(self::GAJI_PERCENTAGE[$status_karyawan]) 
                ? self::GAJI_PERCENTAGE[$status_karyawan] 
                : 1.0;
            return (float)$divisi->gaji_pokok_bulanan * $percentage;
        }
        
        return 0;
    }
    
    /**
     * Get Gaji Harian Berdasarkan Divisi dan Status Karyawan
     * 
     * @param int $divisi_id
     * @param string $status_karyawan (tetap/kontrak/magang)
     * @return float Gaji harian
     */
    public function get_gaji_harian_by_status($divisi_id, $status_karyawan) {
        
        // Cek di tabel gaji_status_karyawan dulu
        // gaji_pokok_harian adalah GENERATED column, jadi otomatis ada
        $gaji_status = $this->get_single_gaji_status($divisi_id, $status_karyawan);
        
        if ($gaji_status) {
            return (float)$gaji_status->gaji_pokok_harian;
        }
        
        // Fallback: calculate from bulanan
        $gaji_bulanan = $this->get_gaji_by_status($divisi_id, $status_karyawan);
        return $gaji_bulanan / 30;
    }
    
    /**
     * Get All Gaji Status by Divisi (Formatted)
     * Returns gaji for tetap, kontrak, magang
     * 
     * @param int $divisi_id
     * @return array
     */
    public function get_all_gaji_status_formatted($divisi_id) {
        
        $result = [];
        $status_list = ['tetap', 'kontrak', 'magang'];
        
        foreach ($status_list as $status) {
            $gaji_status = $this->get_single_gaji_status($divisi_id, $status);
            
            if ($gaji_status) {
                $result[$status] = [
                    'id' => $gaji_status->id,
                    'gaji_pokok_bulanan' => (float)$gaji_status->gaji_pokok_bulanan,
                    'gaji_pokok_harian' => (float)$gaji_status->gaji_pokok_harian,
                    'keterangan' => $gaji_status->keterangan,
                    'is_custom' => true
                ];
            } else {
                // Fallback to default
                $divisi = $this->get_divisi_by_id($divisi_id);
                $gaji_bulanan = $divisi ? (float)$divisi->gaji_pokok_bulanan * self::GAJI_PERCENTAGE[$status] : 0;
                
                $result[$status] = [
                    'id' => null,
                    'gaji_pokok_bulanan' => $gaji_bulanan,
                    'gaji_pokok_harian' => $gaji_bulanan / 30,
                    'keterangan' => null,
                    'is_custom' => false
                ];
            }
            
            // Add tarif bensin
            $result[$status]['uang_bensin_per_km'] = $this->get_tarif_bensin_per_km($divisi_id);
        }
        
        return $result;
    }
    
    // ============================================
    // LAPORAN
    // ============================================
    
    /**
     * Get Laporan Ringkasan Divisi
     * Termasuk info tarif bensin dan jumlah karyawan per status
     */
    public function get_laporan_ringkasan() {
        
        $this->db->select('
            d.id,
            d.kode_divisi,
            d.nama_divisi,
            d.gaji_pokok_bulanan as gaji_pokok_default,
            d.gaji_pokok_harian as gaji_harian_default,
            d.uang_bensin_per_km,
            COUNT(k.id) as total_karyawan,
            COUNT(CASE WHEN k.status_karyawan = "tetap" THEN 1 END) as jml_tetap,
            COUNT(CASE WHEN k.status_karyawan = "kontrak" THEN 1 END) as jml_kontrak,
            COUNT(CASE WHEN k.status_karyawan = "magang" THEN 1 END) as jml_magang
        ');
        $this->db->from('divisi d');
        $this->db->join('karyawan k', 'k.divisi_id = d.id AND k.status = "aktif"', 'left');
        $this->db->where('d.is_active', 1);
        $this->db->group_by('d.id');
        $this->db->order_by('d.nama_divisi', 'ASC');
        
        $result = $this->db->get()->result();
        
        // Add gaji per status info
        foreach ($result as &$row) {
            $row->gaji_per_status = $this->get_all_gaji_status_formatted($row->id);
        }
        
        return $result;
    }
    
    /**
     * Get Laporan Gaji per Divisi dan Status
     * Untuk keperluan rekap penggajian
     */
    public function get_laporan_gaji_per_divisi() {
        
        $query = "
            SELECT 
                d.id as divisi_id,
                d.kode_divisi,
                d.nama_divisi,
                k.status_karyawan,
                COUNT(k.id) as jumlah_karyawan,
                COALESCE(gsk.gaji_pokok_bulanan, d.gaji_pokok_bulanan) as gaji_pokok_bulanan,
                COALESCE(gsk.gaji_pokok_harian, d.gaji_pokok_harian) as gaji_pokok_harian,
                d.uang_bensin_per_km
            FROM karyawan k
            JOIN divisi d ON d.id = k.divisi_id
            LEFT JOIN gaji_status_karyawan gsk ON gsk.divisi_id = k.divisi_id 
                AND gsk.status_karyawan = k.status_karyawan
                AND gsk.is_active = 1
            WHERE k.status = 'aktif'
            AND d.is_active = 1
            GROUP BY d.id, k.status_karyawan
            ORDER BY d.nama_divisi, FIELD(k.status_karyawan, 'tetap', 'kontrak', 'magang')
        ";
        
        return $this->db->query($query)->result();
    }
}