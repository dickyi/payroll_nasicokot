<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Lapak_model
 * 
 * Model untuk manajemen Lapak Penjualan (Sales Stall)
 * Mencakup:
 * - CRUD Lapak
 * - Penugasan Karyawan ke Lapak (max 2 per lapak)
 * - Omset/Penjualan per Lapak
 * - Uang Bersih Alat per Lapak
 * - Uang Bensin berdasarkan KM lapak + Pembulatan untuk Slip Gaji
 * - Riwayat Bensin per Lapak per Bulan
 * - Statistik & Laporan
 * 
 * @author      System
 * @version     3.1 (Added Fuel Rounding Feature - December 2025)
 * @since       2025
 * 
 * CHANGELOG v3.1:
 * - ADDED: Support for metode_pembulatan column (none, round_5000, round_10000, ceil_5000, ceil_10000, manual)
 * - ADDED: Support for uang_bensin_manual column for manual override
 * - ADDED: hitung_uang_bensin_final() - Calculate rounded fuel allowance for payslip
 * - ADDED: get_uang_bensin_slip() - Get final fuel amount for payslip
 * - ADDED: update_metode_pembulatan() - Update rounding method
 * - ADDED: get_metode_pembulatan_list() - Get available rounding methods
 * - ADDED: get_lapak_bensin_slip() - Get fuel data with rounding from v_lapak_bensin view
 * - UPDATED: get_info_bensin_lapak() - Now includes metode_pembulatan and uang_bensin_manual
 * - UPDATED: insert_lapak() - Added default metode_pembulatan
 * 
 * CHANGELOG v3.0:
 * - SYNCED: Fully synchronized with actual database structure (db_payroll_nasicokot)
 * - FIXED: Uang bensin calculation using km_awal, km_akhir, km_per_liter, harga_bensin_per_liter
 * - ADDED: Support for riwayat_bensin_lapak table
 * - ADDED: Support for generated columns (uang_bensin_bulanan, bbm_harian, total_km, bbm_keluar_harian)
 * - FIXED: Proper use of existing database views
 * - REMOVED: References to non-existent stored procedures
 * - ADDED: Better integration with libur_massal table
 * - FIXED: is_primary handling in penugasan_lapak
 */
class Lapak_model extends CI_Model {

    // ==========================================
    // TABLE NAMES
    // ==========================================
    protected $table = 'lapak';
    protected $table_penugasan = 'penugasan_lapak';
    protected $table_omset = 'omset_lapak';
    protected $table_karyawan = 'karyawan';
    protected $table_kehadiran = 'kehadiran';
    protected $table_uang_bersih_alat = 'uang_bersih_alat_lapak';
    protected $table_divisi = 'divisi';
    protected $table_settings = 'settings';
    protected $table_libur_massal = 'libur_massal';
    protected $table_riwayat_bensin = 'riwayat_bensin_lapak';
    
    // View untuk bensin dengan pembulatan
    protected $view_lapak_bensin = 'v_lapak_bensin';
    
    // Default maksimum karyawan per lapak (akan di-override dari settings)
    protected $max_karyawan_per_lapak = 2;

    public function __construct()
    {
        parent::__construct();
        
        // Load max karyawan per lapak from settings
        $this->_load_settings();
    }
    
    /**
     * Load settings from database
     * @private
     */
    private function _load_settings()
    {
        $this->db->select('setting_value');
        $this->db->where('setting_key', 'max_karyawan_per_lapak');
        $result = $this->db->get($this->table_settings)->row();
        
        if ($result) {
            $this->max_karyawan_per_lapak = (int) $result->setting_value;
        }
    }
    
    /**
     * Get max karyawan per lapak setting
     * 
     * @return int
     */
    public function get_max_karyawan_per_lapak()
    {
        return $this->max_karyawan_per_lapak;
    }

    // ==========================================
    // SECTION 1: CRUD LAPAK
    // ==========================================

    /**
     * Get semua data lapak
     * 
     * @param array $filter Filter options (is_active, jenis_lokasi, search, kota, kecamatan)
     * @param string $order_by Column to order by
     * @param string $order Direction (ASC/DESC)
     * @return array
     */
    public function get_all_lapak($filter = [], $order_by = 'nama_lapak', $order = 'ASC')
    {
        $this->db->select('
            lapak.*,
            (SELECT COUNT(*) FROM ' . $this->table_penugasan . ' pl 
             WHERE pl.lapak_id = lapak.id AND pl.status = "aktif") as jumlah_karyawan_aktif,
            (' . $this->max_karyawan_per_lapak . ' - 
             (SELECT COUNT(*) FROM ' . $this->table_penugasan . ' pl 
              WHERE pl.lapak_id = lapak.id AND pl.status = "aktif")) as slot_tersisa
        ');
        $this->db->from($this->table);

        // Filter is_active
        if (isset($filter['is_active'])) {
            $this->db->where('lapak.is_active', $filter['is_active']);
        }

        // Filter jenis lokasi
        if (!empty($filter['jenis_lokasi'])) {
            $this->db->where('lapak.jenis_lokasi', $filter['jenis_lokasi']);
        }
        
        // Filter status kepemilikan
        if (!empty($filter['status_kepemilikan'])) {
            $this->db->where('lapak.status_kepemilikan', $filter['status_kepemilikan']);
        }
        
        // Filter kota
        if (!empty($filter['kota'])) {
            $this->db->where('lapak.kota', $filter['kota']);
        }
        
        // Filter kecamatan
        if (!empty($filter['kecamatan'])) {
            $this->db->where('lapak.kecamatan', $filter['kecamatan']);
        }

        // Filter search
        if (!empty($filter['search'])) {
            $this->db->group_start();
            $this->db->like('lapak.kode_lapak', $filter['search']);
            $this->db->or_like('lapak.nama_lapak', $filter['search']);
            $this->db->or_like('lapak.alamat', $filter['search']);
            $this->db->or_like('lapak.kelurahan', $filter['search']);
            $this->db->or_like('lapak.kecamatan', $filter['search']);
            $this->db->group_end();
        }

        $this->db->order_by($order_by, $order);
        
        return $this->db->get()->result();
    }

    /**
     * Get lapak aktif saja
     * 
     * @return array
     */
    public function get_lapak_aktif()
    {
        return $this->get_all_lapak(['is_active' => 1]);
    }

    /**
     * Get lapak by ID
     * 
     * @param int $id
     * @return object|null
     */
    public function get_lapak_by_id($id)
    {
        $this->db->select('lapak.*, u.nama_lengkap as created_by_name');
        $this->db->from($this->table);
        $this->db->join('users u', 'u.id = lapak.created_by', 'left');
        $this->db->where('lapak.id', $id);
        
        return $this->db->get()->row();
    }

    /**
     * Get lapak by kode
     * 
     * @param string $kode
     * @return object|null
     */
    public function get_lapak_by_kode($kode)
    {
        return $this->db->get_where($this->table, ['kode_lapak' => $kode])->row();
    }

    /**
     * Get detail lapak dengan karyawan aktif dan info lengkap
     * 
     * @param int $id
     * @return object|null
     */
    public function get_lapak_detail($id)
    {
        $lapak = $this->get_lapak_by_id($id);
        
        if ($lapak) {
            // Get karyawan yang ditugaskan
            $lapak->karyawan_aktif = $this->get_karyawan_by_lapak($id);
            
            // Get jumlah karyawan untuk validasi
            $lapak->jumlah_karyawan = count($lapak->karyawan_aktif);
            $lapak->slot_tersisa = $this->max_karyawan_per_lapak - $lapak->jumlah_karyawan;
            $lapak->can_add_karyawan = $lapak->slot_tersisa > 0;
            
            // Get statistik omset bulan ini
            $lapak->statistik_bulan_ini = $this->get_statistik_omset_lapak($id, date('Y'), date('m'));
            
            // Get uang bersih alat bulan ini
            $lapak->uang_bersih_alat_bulan_ini = $this->get_uang_bersih_alat_lapak($id, date('m'), date('Y'));
            
            // Get riwayat penugasan
            $lapak->riwayat_penugasan = $this->get_all_penugasan(['lapak_id' => $id]);
            
            // Info uang bensin dari kolom generated + pembulatan untuk slip
            $lapak->info_bensin = [
                'km_awal' => (float) $lapak->km_awal,
                'km_akhir' => (float) $lapak->km_akhir,
                'total_km' => (float) $lapak->total_km,
                'km_per_liter' => (float) $lapak->km_per_liter,
                'bbm_keluar_harian' => (float) $lapak->bbm_keluar_harian,
                'harga_bensin_per_liter' => (float) $lapak->harga_bensin_per_liter,
                'bbm_harian' => (float) $lapak->bbm_harian,
                'uang_bensin_bulanan' => (float) $lapak->uang_bensin_bulanan,
                'metode_pembulatan' => $lapak->metode_pembulatan ?? 'ceil_5000',
                'uang_bensin_manual' => $lapak->uang_bensin_manual ? (float) $lapak->uang_bensin_manual : null,
                'uang_bensin_slip' => $this->hitung_uang_bensin_final(
                    (float) $lapak->uang_bensin_bulanan,
                    $lapak->metode_pembulatan ?? 'ceil_5000',
                    $lapak->uang_bensin_manual
                )
            ];
        }
        
        return $lapak;
    }

    /**
     * Generate kode lapak otomatis
     * Format: LPK + 3 digit angka (LPK001, LPK002, dst)
     * 
     * @return string
     */
    public function generate_kode_lapak()
    {
        $this->db->select('kode_lapak');
        $this->db->from($this->table);
        $this->db->like('kode_lapak', 'LPK', 'after');
        $this->db->order_by('kode_lapak', 'DESC');
        $this->db->limit(1);
        
        $result = $this->db->get()->row();
        
        if ($result) {
            $last_number = (int) substr($result->kode_lapak, 3);
            $new_number = $last_number + 1;
        } else {
            $new_number = 1;
        }
        
        return 'LPK' . str_pad($new_number, 3, '0', STR_PAD_LEFT);
    }

    /**
     * Insert lapak baru
     * 
     * @param array $data
     * @return int|bool Insert ID atau false
     */
    public function insert_lapak($data)
    {
        // Generate kode jika belum ada
        if (empty($data['kode_lapak'])) {
            $data['kode_lapak'] = $this->generate_kode_lapak();
        }

        // Set default values sesuai struktur database
        $defaults = [
            'kota' => 'Surabaya',
            'jenis_lokasi' => 'pasar',
            'status_kepemilikan' => 'sewa',
            'biaya_sewa_bulanan' => 0,
            'kapasitas_jualan' => 100,
            'jarak_dari_gudang_km' => 0,
            'jam_buka' => '06:00:00',
            'jam_tutup' => '14:00:00',
            'hari_operasional' => 'Senin-Sabtu',
            'is_active' => 1,
            'km_awal' => 0,
            'km_akhir' => 0,
            'km_per_liter' => 45.00,
            'harga_bensin_per_liter' => 10000,
            'metode_pembulatan' => 'ceil_5000', // Default: bulatkan keatas ke 5.000
            'uang_bensin_manual' => null,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s')
        ];
        
        // Merge dengan data yang diberikan, tapi jangan override generated columns
        $generated_columns = ['total_km', 'bbm_keluar_harian', 'bbm_harian', 'uang_bensin_bulanan'];
        foreach ($generated_columns as $col) {
            unset($data[$col]);
        }
        
        $data = array_merge($defaults, $data);

        if ($this->db->insert($this->table, $data)) {
            return $this->db->insert_id();
        }
        
        return false;
    }

    /**
     * Update lapak
     * 
     * @param int $id
     * @param array $data
     * @return bool
     */
    public function update_lapak($id, $data)
    {
        // Jangan update generated columns
        $generated_columns = ['total_km', 'bbm_keluar_harian', 'bbm_harian', 'uang_bensin_bulanan', 'gaji_pokok_harian'];
        foreach ($generated_columns as $col) {
            unset($data[$col]);
        }
        
        $data['updated_at'] = date('Y-m-d H:i:s');
        
        $this->db->where('id', $id);
        return $this->db->update($this->table, $data);
    }

    /**
     * Delete lapak (soft delete - ubah is_active jadi 0)
     * 
     * @param int $id
     * @return bool
     */
    public function delete_lapak($id)
    {
        // Soft delete - ubah is_active menjadi 0
        return $this->update_lapak($id, ['is_active' => 0]);
    }
    
    /**
     * Restore lapak (set is_active = 1)
     * 
     * @param int $id
     * @return bool
     */
    public function restore_lapak($id)
    {
        return $this->update_lapak($id, ['is_active' => 1]);
    }

    /**
     * Hard delete lapak (permanent)
     * Gunakan dengan hati-hati!
     * 
     * @param int $id
     * @return bool
     */
    public function hard_delete_lapak($id)
    {
        $this->db->trans_start();
        
        // Hapus penugasan terkait
        $this->db->where('lapak_id', $id);
        $this->db->delete($this->table_penugasan);

        // Hapus omset terkait
        $this->db->where('lapak_id', $id);
        $this->db->delete($this->table_omset);
        
        // Hapus uang bersih alat terkait
        $this->db->where('lapak_id', $id);
        $this->db->delete($this->table_uang_bersih_alat);
        
        // Hapus riwayat bensin terkait
        $this->db->where('lapak_id', $id);
        $this->db->delete($this->table_riwayat_bensin);

        // Update kehadiran - set lapak_id ke NULL
        $this->db->set('lapak_id', NULL);
        $this->db->where('lapak_id', $id);
        $this->db->update($this->table_kehadiran);

        // Hapus lapak
        $this->db->where('id', $id);
        $this->db->delete($this->table);
        
        $this->db->trans_complete();

        return $this->db->trans_status();
    }

    /**
     * Check apakah kode lapak sudah ada
     * 
     * @param string $kode
     * @param int $exclude_id ID yang dikecualikan (untuk edit)
     * @return bool
     */
    public function is_kode_exists($kode, $exclude_id = null)
    {
        $this->db->where('kode_lapak', $kode);
        
        if ($exclude_id) {
            $this->db->where('id !=', $exclude_id);
        }
        
        return $this->db->count_all_results($this->table) > 0;
    }

    /**
     * Get statistik lapak
     * 
     * @return object
     */
    public function get_statistik_lapak()
    {
        $stats = new stdClass();
        
        // Total lapak
        $stats->total = $this->db->count_all($this->table);
        
        // Lapak aktif
        $this->db->where('is_active', 1);
        $stats->aktif = $this->db->count_all_results($this->table);
        
        // Lapak non-aktif
        $stats->non_aktif = $stats->total - $stats->aktif;
        
        // Per jenis lokasi
        $this->db->select('jenis_lokasi, COUNT(*) as jumlah');
        $this->db->from($this->table);
        $this->db->where('is_active', 1);
        $this->db->group_by('jenis_lokasi');
        $stats->per_jenis = $this->db->get()->result();
        
        // Per status kepemilikan
        $this->db->select('status_kepemilikan, COUNT(*) as jumlah');
        $this->db->from($this->table);
        $this->db->where('is_active', 1);
        $this->db->group_by('status_kepemilikan');
        $stats->per_kepemilikan = $this->db->get()->result();
        
        // Lapak dengan slot penuh
        $sql_penuh = "SELECT COUNT(*) as jumlah FROM {$this->table} l
                      WHERE l.is_active = 1
                      AND (SELECT COUNT(*) FROM {$this->table_penugasan} pl 
                           WHERE pl.lapak_id = l.id AND pl.status = 'aktif') >= ?";
        $stats->lapak_penuh = $this->db->query($sql_penuh, [$this->max_karyawan_per_lapak])->row()->jumlah;
        
        // Lapak dengan slot tersedia
        $stats->lapak_tersedia = $stats->aktif - $stats->lapak_penuh;
        
        // Lapak tanpa karyawan
        $sql_tanpa = "SELECT COUNT(*) as jumlah FROM {$this->table} l
                      WHERE l.is_active = 1
                      AND (SELECT COUNT(*) FROM {$this->table_penugasan} pl 
                           WHERE pl.lapak_id = l.id AND pl.status = 'aktif') = 0";
        $stats->lapak_tanpa_karyawan = $this->db->query($sql_tanpa)->row()->jumlah;
        
        // Total biaya sewa
        $stats->total_biaya_sewa = $this->get_total_biaya_sewa();
        
        // Total uang bensin bulanan ASLI (dari generated column)
        $this->db->select('COALESCE(SUM(uang_bensin_bulanan), 0) as total');
        $this->db->from($this->table);
        $this->db->where('is_active', 1);
        $result = $this->db->get()->row();
        $stats->total_uang_bensin_bulanan_asli = $result ? (float) $result->total : 0;
        
        // Total uang bensin bulanan SLIP (sudah dibulatkan)
        $stats->total_uang_bensin_bulanan_slip = $this->get_total_uang_bensin_slip();
        
        return $stats;
    }

    // ==========================================
    // SECTION 2: PENUGASAN KARYAWAN KE LAPAK
    // ==========================================

    /**
     * Count jumlah karyawan aktif di lapak
     * 
     * @param int $lapak_id
     * @return int
     */
    public function count_karyawan_aktif($lapak_id)
    {
        $this->db->where('lapak_id', $lapak_id);
        $this->db->where('status', 'aktif');
        
        return $this->db->count_all_results($this->table_penugasan);
    }
    
    /**
     * Check apakah lapak bisa menerima karyawan baru
     * 
     * @param int $lapak_id
     * @return bool
     */
    public function can_assign_karyawan($lapak_id)
    {
        $count = $this->count_karyawan_aktif($lapak_id);
        return $count < $this->max_karyawan_per_lapak;
    }
    
    /**
     * Get slot tersisa di lapak
     * 
     * @param int $lapak_id
     * @return int
     */
    public function get_slot_tersisa($lapak_id)
    {
        $count = $this->count_karyawan_aktif($lapak_id);
        return max(0, $this->max_karyawan_per_lapak - $count);
    }
    
    /**
     * Validasi penugasan karyawan ke lapak
     * 
     * @param int $lapak_id
     * @param int $karyawan_id
     * @return array ['valid' => bool, 'message' => string]
     */
    public function validasi_penugasan($lapak_id, $karyawan_id)
    {
        // Check lapak exists and active
        $lapak = $this->get_lapak_by_id($lapak_id);
        if (!$lapak) {
            return ['valid' => false, 'message' => 'Lapak tidak ditemukan'];
        }
        if (!$lapak->is_active) {
            return ['valid' => false, 'message' => 'Lapak tidak aktif'];
        }
        
        // Get status karyawan
        $this->db->select('status, status_karyawan');
        $this->db->where('id', $karyawan_id);
        $karyawan = $this->db->get($this->table_karyawan)->row();
        
        if (!$karyawan) {
            return ['valid' => false, 'message' => 'Karyawan tidak ditemukan'];
        }
        
        if ($karyawan->status != 'aktif') {
            return ['valid' => false, 'message' => 'Karyawan tidak aktif'];
        }
        
        $status_karyawan = $karyawan->status_karyawan;
        
        // Check if already assigned to this lapak
        if ($this->is_already_assigned($karyawan_id, $lapak_id)) {
            return ['valid' => false, 'message' => 'Karyawan sudah ditugaskan di lapak ini'];
        }
        
        // Count existing assignments
        $this->db->select('
            COUNT(*) as total,
            SUM(CASE WHEN k.status_karyawan = "tetap" THEN 1 ELSE 0 END) as tetap,
            SUM(CASE WHEN k.status_karyawan IN ("kontrak", "magang") THEN 1 ELSE 0 END) as non_tetap
        ');
        $this->db->from($this->table_penugasan . ' pl');
        $this->db->join($this->table_karyawan . ' k', 'k.id = pl.karyawan_id');
        $this->db->where('pl.lapak_id', $lapak_id);
        $this->db->where('pl.status', 'aktif');
        
        $count = $this->db->get()->row();
        
        // Validation rules
        if ($count->total >= $this->max_karyawan_per_lapak) {
            return [
                'valid' => false, 
                'message' => "Lapak sudah memiliki {$this->max_karyawan_per_lapak} karyawan aktif (maksimal)"
            ];
        }
        
        // Aturan: 1 tetap + 1 non-tetap (kontrak/magang)
        if ($status_karyawan == 'tetap' && $count->tetap >= 1) {
            return ['valid' => false, 'message' => 'Lapak sudah memiliki 1 karyawan tetap'];
        }
        
        if (in_array($status_karyawan, ['kontrak', 'magang']) && $count->non_tetap >= 1) {
            return ['valid' => false, 'message' => 'Lapak sudah memiliki 1 karyawan kontrak/magang'];
        }
        
        // Magang harus ada tetap dulu
        if ($status_karyawan == 'magang' && $count->tetap == 0) {
            return ['valid' => false, 'message' => 'Lapak harus memiliki karyawan tetap sebelum menambah magang'];
        }
        
        return ['valid' => true, 'message' => 'Penugasan valid'];
    }

    /**
     * Get semua penugasan
     * 
     * @param array $filter
     * @return array
     */
    public function get_all_penugasan($filter = [])
    {
        $this->db->select('
            pl.*,
            k.nik, k.nama_lengkap, k.no_hp, k.foto, k.status_karyawan,
            l.kode_lapak, l.nama_lapak, l.alamat as alamat_lapak,
            l.kelurahan, l.kecamatan, l.jarak_dari_gudang_km
        ');
        $this->db->from($this->table_penugasan . ' pl');
        $this->db->join($this->table_karyawan . ' k', 'k.id = pl.karyawan_id', 'left');
        $this->db->join($this->table . ' l', 'l.id = pl.lapak_id', 'left');

        // Filter status
        if (!empty($filter['status'])) {
            $this->db->where('pl.status', $filter['status']);
        }

        // Filter lapak
        if (!empty($filter['lapak_id'])) {
            $this->db->where('pl.lapak_id', $filter['lapak_id']);
        }

        // Filter karyawan
        if (!empty($filter['karyawan_id'])) {
            $this->db->where('pl.karyawan_id', $filter['karyawan_id']);
        }

        // Filter jenis penugasan
        if (!empty($filter['jenis_penugasan'])) {
            $this->db->where('pl.jenis_penugasan', $filter['jenis_penugasan']);
        }
        
        // Filter is_primary
        if (isset($filter['is_primary'])) {
            $this->db->where('pl.is_primary', $filter['is_primary']);
        }

        $this->db->order_by('pl.tanggal_mulai', 'DESC');
        
        return $this->db->get()->result();
    }

    /**
     * Get penugasan aktif
     * 
     * @return array
     */
    public function get_penugasan_aktif()
    {
        return $this->get_all_penugasan(['status' => 'aktif']);
    }

    /**
     * Get karyawan yang ditugaskan di lapak tertentu
     * 
     * @param int $lapak_id
     * @param bool $aktif_only Hanya yang aktif
     * @return array
     */
    public function get_karyawan_by_lapak($lapak_id, $aktif_only = true)
    {
        $this->db->select('
            pl.*,
            k.id as karyawan_id, k.nik, k.nama_lengkap, k.no_hp, k.foto, 
            k.status as status_karyawan_aktif, k.status_karyawan as tipe_karyawan,
            k.jarak_tempuh_km,
            d.nama_divisi, d.uang_bensin_per_km
        ');
        $this->db->from($this->table_penugasan . ' pl');
        $this->db->join($this->table_karyawan . ' k', 'k.id = pl.karyawan_id', 'left');
        $this->db->join($this->table_divisi . ' d', 'd.id = k.divisi_id', 'left');
        $this->db->where('pl.lapak_id', $lapak_id);
        
        if ($aktif_only) {
            $this->db->where('pl.status', 'aktif');
        }
        
        // Primary first, then by name
        $this->db->order_by('pl.is_primary', 'DESC');
        $this->db->order_by('k.nama_lengkap', 'ASC');
        
        return $this->db->get()->result();
    }

    /**
     * Get lapak yang ditugaskan ke karyawan tertentu
     * 
     * @param int $karyawan_id
     * @param bool $aktif_only
     * @return array
     */
    public function get_lapak_by_karyawan($karyawan_id, $aktif_only = true)
    {
        $this->db->select('
            pl.*,
            l.kode_lapak, l.nama_lapak, l.alamat, l.jenis_lokasi,
            l.kelurahan, l.kecamatan, l.jarak_dari_gudang_km,
            l.uang_bensin_bulanan, l.bbm_harian,
            l.metode_pembulatan, l.uang_bensin_manual
        ');
        $this->db->from($this->table_penugasan . ' pl');
        $this->db->join($this->table . ' l', 'l.id = pl.lapak_id', 'left');
        $this->db->where('pl.karyawan_id', $karyawan_id);
        
        if ($aktif_only) {
            $this->db->where('pl.status', 'aktif');
        }
        
        $this->db->order_by('pl.is_primary', 'DESC');
        $this->db->order_by('pl.tanggal_mulai', 'DESC');
        
        return $this->db->get()->result();
    }
    
    /**
     * Get lapak utama (primary) untuk karyawan
     * 
     * @param int $karyawan_id
     * @return object|null
     */
    public function get_lapak_utama_karyawan($karyawan_id)
    {
        $this->db->select('
            pl.*,
            l.kode_lapak, l.nama_lapak, l.alamat, l.jenis_lokasi,
            l.kelurahan, l.kecamatan, l.jarak_dari_gudang_km,
            l.km_awal, l.km_akhir, l.total_km, l.km_per_liter,
            l.bbm_keluar_harian, l.harga_bensin_per_liter, l.bbm_harian, l.uang_bensin_bulanan,
            l.metode_pembulatan, l.uang_bensin_manual
        ');
        $this->db->from($this->table_penugasan . ' pl');
        $this->db->join($this->table . ' l', 'l.id = pl.lapak_id', 'left');
        $this->db->where('pl.karyawan_id', $karyawan_id);
        $this->db->where('pl.status', 'aktif');
        $this->db->where('pl.is_primary', 1);
        $this->db->limit(1);
        
        return $this->db->get()->row();
    }

    /**
     * Get penugasan by ID
     * 
     * @param int $id
     * @return object|null
     */
    public function get_penugasan_by_id($id)
    {
        $this->db->select('
            pl.*,
            k.nik, k.nama_lengkap, k.no_hp, k.status_karyawan,
            l.kode_lapak, l.nama_lapak, l.jarak_dari_gudang_km,
            l.uang_bensin_bulanan, l.bbm_harian,
            l.metode_pembulatan, l.uang_bensin_manual
        ');
        $this->db->from($this->table_penugasan . ' pl');
        $this->db->join($this->table_karyawan . ' k', 'k.id = pl.karyawan_id', 'left');
        $this->db->join($this->table . ' l', 'l.id = pl.lapak_id', 'left');
        $this->db->where('pl.id', $id);
        
        return $this->db->get()->row();
    }

    /**
     * Assign karyawan ke lapak
     * 
     * @param array $data (karyawan_id, lapak_id, jenis_penugasan, tanggal_mulai, created_by)
     * @return array ['success' => bool, 'message' => string, 'penugasan_id' => int|null]
     */
    public function assign_karyawan($data)
    {
        // Validasi dulu
        $validasi = $this->validasi_penugasan($data['lapak_id'], $data['karyawan_id']);
        
        if (!$validasi['valid']) {
            return [
                'success' => false,
                'message' => $validasi['message'],
                'penugasan_id' => null
            ];
        }
        
        $this->db->trans_start();
        
        // Jika penugasan tetap, nonaktifkan penugasan tetap sebelumnya di lapak lain
        if (($data['jenis_penugasan'] ?? 'tetap') == 'tetap') {
            $existing = $this->get_penugasan_aktif_tetap($data['karyawan_id']);
            if ($existing) {
                $tanggal_selesai = date('Y-m-d', strtotime(($data['tanggal_mulai'] ?? date('Y-m-d')) . ' -1 day'));
                $this->end_penugasan($existing->id, $tanggal_selesai);
            }
        }
        
        // Determine is_primary - jika belum ada karyawan, maka primary
        $count_aktif = $this->count_karyawan_aktif($data['lapak_id']);
        $is_primary = ($count_aktif == 0) ? 1 : 0;
        
        // Insert penugasan baru
        $insert_data = [
            'karyawan_id' => $data['karyawan_id'],
            'lapak_id' => $data['lapak_id'],
            'tanggal_mulai' => $data['tanggal_mulai'] ?? date('Y-m-d'),
            'tanggal_selesai' => null,
            'jenis_penugasan' => $data['jenis_penugasan'] ?? 'tetap',
            'status' => 'aktif',
            'is_primary' => $is_primary,
            'catatan' => $data['catatan'] ?? null,
            'created_by' => $data['created_by'] ?? null,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s')
        ];
        
        $this->db->insert($this->table_penugasan, $insert_data);
        $penugasan_id = $this->db->insert_id();
        
        $this->db->trans_complete();
        
        if ($this->db->trans_status()) {
            return [
                'success' => true,
                'message' => 'Penugasan berhasil',
                'penugasan_id' => $penugasan_id
            ];
        }
        
        return [
            'success' => false,
            'message' => 'Gagal menyimpan penugasan',
            'penugasan_id' => null
        ];
    }

    /**
     * Get penugasan tetap aktif untuk karyawan
     * 
     * @param int $karyawan_id
     * @return object|null
     */
    public function get_penugasan_aktif_tetap($karyawan_id)
    {
        $this->db->where('karyawan_id', $karyawan_id);
        $this->db->where('jenis_penugasan', 'tetap');
        $this->db->where('status', 'aktif');
        
        return $this->db->get($this->table_penugasan)->row();
    }

    /**
     * Update penugasan
     * 
     * @param int $id
     * @param array $data
     * @return bool
     */
    public function update_penugasan($id, $data)
    {
        $data['updated_at'] = date('Y-m-d H:i:s');
        
        $this->db->where('id', $id);
        return $this->db->update($this->table_penugasan, $data);
    }

    /**
     * Akhiri penugasan
     * 
     * @param int $id
     * @param string $tanggal_selesai
     * @return bool
     */
    public function end_penugasan($id, $tanggal_selesai = null)
    {
        $data = [
            'status' => 'selesai',
            'tanggal_selesai' => $tanggal_selesai ?? date('Y-m-d')
        ];
        
        return $this->update_penugasan($id, $data);
    }
    
    /**
     * Batalkan penugasan
     * 
     * @param int $id
     * @return bool
     */
    public function cancel_penugasan($id)
    {
        $data = [
            'status' => 'dibatalkan',
            'tanggal_selesai' => date('Y-m-d')
        ];
        
        return $this->update_penugasan($id, $data);
    }

    /**
     * Delete penugasan (hard delete)
     * 
     * @param int $id
     * @return bool
     */
    public function delete_penugasan($id)
    {
        $this->db->where('id', $id);
        return $this->db->delete($this->table_penugasan);
    }

    /**
     * Check apakah karyawan sudah ditugaskan di lapak
     * 
     * @param int $karyawan_id
     * @param int $lapak_id
     * @return bool
     */
    public function is_already_assigned($karyawan_id, $lapak_id)
    {
        $this->db->where('karyawan_id', $karyawan_id);
        $this->db->where('lapak_id', $lapak_id);
        $this->db->where('status', 'aktif');
        
        return $this->db->count_all_results($this->table_penugasan) > 0;
    }

    /**
     * Get karyawan yang belum ditugaskan (untuk dropdown)
     * 
     * @param int $lapak_id Lapak yang akan ditugaskan
     * @return array
     */
    public function get_karyawan_belum_ditugaskan($lapak_id = null)
    {
        $this->db->select('k.id, k.nik, k.nama_lengkap, k.status_karyawan, d.nama_divisi');
        $this->db->from($this->table_karyawan . ' k');
        $this->db->join($this->table_divisi . ' d', 'd.id = k.divisi_id', 'left');
        $this->db->where('k.status', 'aktif');
        
        // Jika lapak_id diberikan, exclude yang sudah ditugaskan di lapak tersebut
        if ($lapak_id) {
            $subquery = "SELECT karyawan_id FROM {$this->table_penugasan} WHERE lapak_id = {$lapak_id} AND status = 'aktif'";
            $this->db->where("k.id NOT IN ({$subquery})", null, false);
        }
        
        $this->db->order_by('k.nama_lengkap', 'ASC');
        
        return $this->db->get()->result();
    }
    
    /**
     * Get lapak yang masih tersedia slot (belum penuh)
     * 
     * @return array
     */
    public function get_lapak_tersedia()
    {
        $sql = "SELECT l.*, 
                (SELECT COUNT(*) FROM {$this->table_penugasan} pl 
                 WHERE pl.lapak_id = l.id AND pl.status = 'aktif') as jumlah_karyawan,
                (? - (SELECT COUNT(*) FROM {$this->table_penugasan} pl 
                      WHERE pl.lapak_id = l.id AND pl.status = 'aktif')) as slot_tersisa
                FROM {$this->table} l
                WHERE l.is_active = 1
                HAVING slot_tersisa > 0
                ORDER BY l.nama_lapak ASC";
        
        return $this->db->query($sql, [$this->max_karyawan_per_lapak])->result();
    }
    
    /**
     * Set karyawan sebagai primary di lapak
     * 
     * @param int $penugasan_id
     * @return bool
     */
    public function set_as_primary($penugasan_id)
    {
        $penugasan = $this->get_penugasan_by_id($penugasan_id);
        
        if (!$penugasan) {
            return false;
        }
        
        $this->db->trans_start();
        
        // Set semua penugasan di lapak yang sama menjadi non-primary
        $this->db->set('is_primary', 0);
        $this->db->set('updated_at', date('Y-m-d H:i:s'));
        $this->db->where('lapak_id', $penugasan->lapak_id);
        $this->db->where('status', 'aktif');
        $this->db->update($this->table_penugasan);
        
        // Set penugasan ini menjadi primary
        $this->db->set('is_primary', 1);
        $this->db->set('updated_at', date('Y-m-d H:i:s'));
        $this->db->where('id', $penugasan_id);
        $this->db->update($this->table_penugasan);
        
        $this->db->trans_complete();
        
        return $this->db->trans_status();
    }

    // ==========================================
    // SECTION 3: UANG BERSIH ALAT PER LAPAK
    // ==========================================
    
    /**
     * Get setting uang bersih alat per lapak dari settings
     * 
     * @return float
     */
    public function get_setting_uang_bersih_alat()
    {
        $this->db->select('setting_value');
        $this->db->where('setting_key', 'uang_bersih_alat_per_lapak');
        $result = $this->db->get($this->table_settings)->row();
        
        return $result ? (float) $result->setting_value : 40000;
    }
    
    /**
     * Get uang bersih alat untuk lapak dalam periode tertentu
     * 
     * @param int $lapak_id
     * @param int $bulan
     * @param int $tahun
     * @return array
     */
    public function get_uang_bersih_alat_lapak($lapak_id, $bulan, $tahun)
    {
        $this->db->select('
            uba.*,
            k.nik, k.nama_lengkap
        ');
        $this->db->from($this->table_uang_bersih_alat . ' uba');
        $this->db->join($this->table_karyawan . ' k', 'k.id = uba.karyawan_id', 'left');
        $this->db->where('uba.lapak_id', $lapak_id);
        $this->db->where('uba.bulan', $bulan);
        $this->db->where('uba.tahun', $tahun);
        $this->db->order_by('k.nama_lengkap', 'ASC');
        
        return $this->db->get()->result();
    }
    
    /**
     * Get total uang bersih alat untuk lapak dalam periode
     * 
     * @param int $lapak_id
     * @param int $bulan
     * @param int $tahun
     * @return float
     */
    public function get_total_uang_bersih_alat_lapak($lapak_id, $bulan, $tahun)
    {
        $this->db->select('COALESCE(SUM(jumlah), 0) as total');
        $this->db->from($this->table_uang_bersih_alat);
        $this->db->where('lapak_id', $lapak_id);
        $this->db->where('bulan', $bulan);
        $this->db->where('tahun', $tahun);
        
        $result = $this->db->get()->row();
        return $result ? (float) $result->total : 0;
    }
    
    /**
     * Generate uang bersih alat untuk semua karyawan aktif
     * 
     * @param int $bulan
     * @param int $tahun
     * @param int $created_by
     * @return int Jumlah record yang diproses
     */
    public function generate_uang_bersih_alat($bulan, $tahun, $created_by = null)
    {
        $jumlah = $this->get_setting_uang_bersih_alat();
        
        // Get semua penugasan aktif
        $penugasan = $this->get_penugasan_aktif();
        
        $count = 0;
        foreach ($penugasan as $p) {
            // Check if already exists
            $this->db->where('karyawan_id', $p->karyawan_id);
            $this->db->where('lapak_id', $p->lapak_id);
            $this->db->where('bulan', $bulan);
            $this->db->where('tahun', $tahun);
            $existing = $this->db->get($this->table_uang_bersih_alat)->row();
            
            if ($existing) {
                // Update
                $this->db->where('id', $existing->id);
                $this->db->update($this->table_uang_bersih_alat, [
                    'jumlah' => $jumlah,
                    'updated_at' => date('Y-m-d H:i:s')
                ]);
            } else {
                // Insert
                $this->db->insert($this->table_uang_bersih_alat, [
                    'karyawan_id' => $p->karyawan_id,
                    'lapak_id' => $p->lapak_id,
                    'bulan' => $bulan,
                    'tahun' => $tahun,
                    'jumlah' => $jumlah,
                    'created_by' => $created_by,
                    'created_at' => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s')
                ]);
            }
            $count++;
        }
        
        return $count;
    }
    
    /**
     * Insert uang bersih alat
     * 
     * @param array $data (lapak_id, karyawan_id, bulan, tahun, jumlah, keterangan)
     * @return int|bool
     */
    public function insert_uang_bersih_alat($data)
    {
        // Set default jumlah from settings if not provided
        if (!isset($data['jumlah'])) {
            $data['jumlah'] = $this->get_setting_uang_bersih_alat();
        }
        
        $data['created_at'] = date('Y-m-d H:i:s');
        $data['updated_at'] = date('Y-m-d H:i:s');
        
        if ($this->db->insert($this->table_uang_bersih_alat, $data)) {
            return $this->db->insert_id();
        }
        
        return false;
    }
    
    /**
     * Update uang bersih alat
     * 
     * @param int $id
     * @param array $data
     * @return bool
     */
    public function update_uang_bersih_alat($id, $data)
    {
        $data['updated_at'] = date('Y-m-d H:i:s');
        
        $this->db->where('id', $id);
        return $this->db->update($this->table_uang_bersih_alat, $data);
    }
    
    /**
     * Delete uang bersih alat
     * 
     * @param int $id
     * @return bool
     */
    public function delete_uang_bersih_alat($id)
    {
        $this->db->where('id', $id);
        return $this->db->delete($this->table_uang_bersih_alat);
    }
    
    /**
     * Get uang bersih alat by ID
     * 
     * @param int $id
     * @return object|null
     */
    public function get_uang_bersih_alat_by_id($id)
    {
        $this->db->select('
            uba.*,
            l.kode_lapak, l.nama_lapak,
            k.nik, k.nama_lengkap
        ');
        $this->db->from($this->table_uang_bersih_alat . ' uba');
        $this->db->join($this->table . ' l', 'l.id = uba.lapak_id', 'left');
        $this->db->join($this->table_karyawan . ' k', 'k.id = uba.karyawan_id', 'left');
        $this->db->where('uba.id', $id);
        
        return $this->db->get()->row();
    }
    
    /**
     * Get rekap uang bersih alat semua lapak
     * 
     * @param int $bulan
     * @param int $tahun
     * @return array
     */
    public function get_rekap_uang_bersih_alat($bulan, $tahun)
    {
        $sql = "SELECT 
                l.id as lapak_id,
                l.kode_lapak,
                l.nama_lapak,
                COUNT(DISTINCT uba.karyawan_id) as jumlah_karyawan,
                COALESCE(SUM(uba.jumlah), 0) as total_uang_bersih_alat
            FROM {$this->table} l
            LEFT JOIN {$this->table_uang_bersih_alat} uba ON uba.lapak_id = l.id 
                AND uba.bulan = ? AND uba.tahun = ?
            WHERE l.is_active = 1
            GROUP BY l.id
            ORDER BY l.nama_lapak ASC";
        
        return $this->db->query($sql, [$bulan, $tahun])->result();
    }

    // ==========================================
    // SECTION 4: OMSET PER LAPAK
    // ==========================================

    /**
     * Get omset lapak
     * 
     * @param array $filter
     * @return array
     */
    public function get_omset_lapak($filter = [])
    {
        $this->db->select('
            ol.*,
            ol.laba_kotor,
            l.kode_lapak, l.nama_lapak,
            k.nik, k.nama_lengkap
        ');
        $this->db->from($this->table_omset . ' ol');
        $this->db->join($this->table . ' l', 'l.id = ol.lapak_id', 'left');
        $this->db->join($this->table_karyawan . ' k', 'k.id = ol.karyawan_id', 'left');

        // Filter lapak
        if (!empty($filter['lapak_id'])) {
            $this->db->where('ol.lapak_id', $filter['lapak_id']);
        }

        // Filter karyawan
        if (!empty($filter['karyawan_id'])) {
            $this->db->where('ol.karyawan_id', $filter['karyawan_id']);
        }

        // Filter tanggal
        if (!empty($filter['tanggal_dari'])) {
            $this->db->where('ol.tanggal >=', $filter['tanggal_dari']);
        }
        if (!empty($filter['tanggal_sampai'])) {
            $this->db->where('ol.tanggal <=', $filter['tanggal_sampai']);
        }

        // Filter bulan & tahun
        if (!empty($filter['bulan']) && !empty($filter['tahun'])) {
            $this->db->where('MONTH(ol.tanggal)', $filter['bulan']);
            $this->db->where('YEAR(ol.tanggal)', $filter['tahun']);
        }
        
        // Filter cuaca
        if (!empty($filter['cuaca'])) {
            $this->db->where('ol.cuaca', $filter['cuaca']);
        }

        $this->db->order_by('ol.tanggal', 'DESC');
        
        return $this->db->get()->result();
    }

    /**
     * Get omset by ID
     * 
     * @param int $id
     * @return object|null
     */
    public function get_omset_by_id($id)
    {
        $this->db->select('
            ol.*,
            ol.laba_kotor,
            l.kode_lapak, l.nama_lapak,
            k.nik, k.nama_lengkap
        ');
        $this->db->from($this->table_omset . ' ol');
        $this->db->join($this->table . ' l', 'l.id = ol.lapak_id', 'left');
        $this->db->join($this->table_karyawan . ' k', 'k.id = ol.karyawan_id', 'left');
        $this->db->where('ol.id', $id);
        
        return $this->db->get()->row();
    }

    /**
     * Insert omset lapak
     * 
     * @param array $data
     * @return int|bool
     */
    public function insert_omset($data)
    {
        // Jangan masukkan generated column
        unset($data['laba_kotor']);
        
        $data['created_at'] = date('Y-m-d H:i:s');
        $data['updated_at'] = date('Y-m-d H:i:s');

        if ($this->db->insert($this->table_omset, $data)) {
            return $this->db->insert_id();
        }
        
        return false;
    }

    /**
     * Update omset
     * 
     * @param int $id
     * @param array $data
     * @return bool
     */
    public function update_omset($id, $data)
    {
        // Jangan update generated column
        unset($data['laba_kotor']);
        
        $data['updated_at'] = date('Y-m-d H:i:s');
        
        $this->db->where('id', $id);
        return $this->db->update($this->table_omset, $data);
    }

    /**
     * Delete omset
     * 
     * @param int $id
     * @return bool
     */
    public function delete_omset($id)
    {
        $this->db->where('id', $id);
        return $this->db->delete($this->table_omset);
    }

    /**
     * Get atau create omset berdasarkan tanggal dan lapak
     * 
     * @param int $lapak_id
     * @param int $karyawan_id
     * @param string $tanggal
     * @return object
     */
    public function get_or_create_omset($lapak_id, $karyawan_id, $tanggal)
    {
        $this->db->where('lapak_id', $lapak_id);
        $this->db->where('tanggal', $tanggal);
        
        $existing = $this->db->get($this->table_omset)->row();
        
        if ($existing) {
            return $existing;
        }
        
        // Create new
        $data = [
            'lapak_id' => $lapak_id,
            'karyawan_id' => $karyawan_id,
            'tanggal' => $tanggal,
            'omset_harian' => 0,
            'jumlah_porsi' => 0,
            'modal_harian' => 0
        ];
        
        $id = $this->insert_omset($data);
        
        return $this->get_omset_by_id($id);
    }

    /**
     * Sync omset dari kehadiran (trigger sudah ada di database)
     * Method ini untuk manual sync jika diperlukan
     * 
     * @param string $tanggal
     * @return int Jumlah record yang diupdate
     */
    public function sync_omset_from_kehadiran($tanggal = null)
    {
        $tanggal = $tanggal ?? date('Y-m-d');
        
        // Get kehadiran dengan status kerja pada tanggal tersebut
        $this->db->select('karyawan_id, lapak_id, omset_harian, target_penjualan');
        $this->db->from($this->table_kehadiran);
        $this->db->where('tanggal', $tanggal);
        $this->db->where('status', 'kerja');
        $this->db->where('lapak_id IS NOT NULL');
        
        $kehadiran_list = $this->db->get()->result();
        
        $count = 0;
        foreach ($kehadiran_list as $kh) {
            // Check existing
            $this->db->where('lapak_id', $kh->lapak_id);
            $this->db->where('tanggal', $tanggal);
            $existing = $this->db->get($this->table_omset)->row();
            
            if ($existing) {
                // Update
                $this->db->where('id', $existing->id);
                $this->db->update($this->table_omset, [
                    'karyawan_id' => $kh->karyawan_id,
                    'omset_harian' => $kh->omset_harian,
                    'jumlah_porsi' => $kh->target_penjualan,
                    'updated_at' => date('Y-m-d H:i:s')
                ]);
            } else {
                // Insert
                $this->db->insert($this->table_omset, [
                    'lapak_id' => $kh->lapak_id,
                    'tanggal' => $tanggal,
                    'karyawan_id' => $kh->karyawan_id,
                    'omset_harian' => $kh->omset_harian,
                    'jumlah_porsi' => $kh->target_penjualan,
                    'modal_harian' => 0,
                    'created_at' => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s')
                ]);
            }
            $count++;
        }
        
        return $count;
    }

    // ==========================================
    // SECTION 5: UANG BENSIN + PEMBULATAN SLIP
    // ==========================================

    /**
     * Hitung uang bensin final dengan pembulatan untuk slip gaji
     * 
     * @param float $nilai_asli - Nilai dari kolom uang_bensin_bulanan (generated)
     * @param string $metode - Metode pembulatan (none, round_5000, round_10000, ceil_5000, ceil_10000, manual)
     * @param float|null $nilai_manual - Nilai manual jika metode = 'manual'
     * @return int Nilai uang bensin untuk slip gaji
     */
    public function hitung_uang_bensin_final($nilai_asli, $metode = 'ceil_5000', $nilai_manual = null)
    {
        // Jika manual dan ada nilai manual, gunakan nilai manual
        if ($metode === 'manual' && $nilai_manual !== null) {
            return (int) $nilai_manual;
        }
        
        switch ($metode) {
            case 'round_5000':
                // Bulatkan ke 5.000 terdekat
                return (int) (round($nilai_asli / 5000) * 5000);
                
            case 'round_10000':
                // Bulatkan ke 10.000 terdekat
                return (int) (round($nilai_asli / 10000) * 10000);
                
            case 'ceil_5000':
                // Bulatkan KEATAS ke 5.000
                return (int) (ceil($nilai_asli / 5000) * 5000);
                
            case 'ceil_10000':
                // Bulatkan KEATAS ke 10.000
                return (int) (ceil($nilai_asli / 10000) * 10000);
                
            case 'none':
            default:
                // Tidak dibulatkan, pakai nilai asli
                return (int) $nilai_asli;
        }
    }

    /**
     * Get uang bensin final untuk slip gaji (by lapak_id)
     * 
     * @param int $lapak_id
     * @return int Nilai uang bensin yang sudah dibulatkan
     */
    public function get_uang_bensin_slip($lapak_id)
    {
        $lapak = $this->get_lapak_by_id($lapak_id);
        
        if (!$lapak) {
            return 0;
        }
        
        return $this->hitung_uang_bensin_final(
            (float) $lapak->uang_bensin_bulanan,
            $lapak->metode_pembulatan ?? 'ceil_5000',
            $lapak->uang_bensin_manual
        );
    }

    /**
     * Get data bensin dari view v_lapak_bensin (dengan nilai slip)
     * 
     * @param int $lapak_id (optional) - Jika null, ambil semua
     * @return array|object
     */
    public function get_lapak_bensin_slip($lapak_id = null)
    {
        $this->db->select('*');
        $this->db->from($this->view_lapak_bensin);
        
        if ($lapak_id) {
            $this->db->where('id', $lapak_id);
            return $this->db->get()->row();
        }
        
        $this->db->order_by('nama_lapak', 'ASC');
        return $this->db->get()->result();
    }

    /**
     * Get semua data bensin lapak dengan perbandingan asli vs slip
     * 
     * @return array
     */
    public function get_perbandingan_bensin_all()
    {
        $this->db->select('
            id, kode_lapak, nama_lapak,
            total_km, km_per_liter, harga_bensin_per_liter,
            uang_bensin_bulanan as bensin_asli,
            metode_pembulatan,
            uang_bensin_manual
        ');
        $this->db->from($this->table);
        $this->db->where('is_active', 1);
        $this->db->order_by('nama_lapak', 'ASC');
        
        $results = $this->db->get()->result();
        
        // Hitung bensin_slip untuk setiap lapak
        foreach ($results as $row) {
            $row->bensin_slip = $this->hitung_uang_bensin_final(
                (float) $row->bensin_asli,
                $row->metode_pembulatan ?? 'ceil_5000',
                $row->uang_bensin_manual
            );
            $row->selisih = $row->bensin_slip - (float) $row->bensin_asli;
        }
        
        return $results;
    }

    /**
     * Update metode pembulatan lapak
     * 
     * @param int $lapak_id
     * @param string $metode - Metode pembulatan
     * @param float|null $nilai_manual - Nilai manual (wajib jika metode = 'manual')
     * @return bool
     */
    public function update_metode_pembulatan($lapak_id, $metode, $nilai_manual = null)
    {
        $data = [
            'metode_pembulatan' => $metode
        ];
        
        // Jika metode manual, set nilai manual
        if ($metode === 'manual') {
            if ($nilai_manual === null) {
                return false; // Manual harus ada nilai
            }
            $data['uang_bensin_manual'] = $nilai_manual;
        } else {
            // Reset nilai manual jika bukan manual
            $data['uang_bensin_manual'] = null;
        }
        
        return $this->update_lapak($lapak_id, $data);
    }

    /**
     * Bulk update metode pembulatan untuk semua lapak
     * 
     * @param string $metode
     * @return int Jumlah record yang diupdate
     */
    public function bulk_update_metode_pembulatan($metode)
    {
        $valid_methods = array_keys($this->get_metode_pembulatan_list());
        
        if (!in_array($metode, $valid_methods) || $metode === 'manual') {
            return 0; // Manual tidak bisa bulk update
        }
        
        $this->db->set('metode_pembulatan', $metode);
        $this->db->set('uang_bensin_manual', null);
        $this->db->set('updated_at', date('Y-m-d H:i:s'));
        $this->db->where('is_active', 1);
        $this->db->update($this->table);
        
        return $this->db->affected_rows();
    }

    /**
     * Get info bensin untuk lapak tertentu (lengkap dengan pembulatan)
     * 
     * @param int $lapak_id
     * @return object
     */
    public function get_info_bensin_lapak($lapak_id)
    {
        $this->db->select('
            id, kode_lapak, nama_lapak,
            km_awal, km_akhir, total_km, km_per_liter,
            bbm_keluar_harian, harga_bensin_per_liter, bbm_harian, uang_bensin_bulanan,
            metode_pembulatan, uang_bensin_manual
        ');
        $this->db->where('id', $lapak_id);
        
        $lapak = $this->db->get($this->table)->row();
        
        if ($lapak) {
            // Tambahkan calculated field untuk slip
            $lapak->uang_bensin_slip = $this->hitung_uang_bensin_final(
                (float) $lapak->uang_bensin_bulanan,
                $lapak->metode_pembulatan ?? 'ceil_5000',
                $lapak->uang_bensin_manual
            );
            $lapak->selisih_pembulatan = $lapak->uang_bensin_slip - (float) $lapak->uang_bensin_bulanan;
        }
        
        return $lapak;
    }

    /**
     * Update data bensin lapak
     * Generated columns akan otomatis terupdate
     * 
     * @param int $lapak_id
     * @param float $km_awal
     * @param float $km_akhir
     * @param float $km_per_liter (optional)
     * @param float $harga_bensin_per_liter (optional)
     * @return bool
     */
    public function update_bensin_lapak($lapak_id, $km_awal, $km_akhir, $km_per_liter = null, $harga_bensin_per_liter = null)
    {
        $data = [
            'km_awal' => $km_awal,
            'km_akhir' => $km_akhir
        ];
        
        if ($km_per_liter !== null) {
            $data['km_per_liter'] = $km_per_liter;
        }
        
        if ($harga_bensin_per_liter !== null) {
            $data['harga_bensin_per_liter'] = $harga_bensin_per_liter;
        }
        
        return $this->update_lapak($lapak_id, $data);
    }

    /**
     * Get uang bensin untuk karyawan berdasarkan lapak yang ditugaskan
     * 
     * @param int $karyawan_id
     * @return array Info uang bensin dengan detail lapak + pembulatan
     */
    public function get_uang_bensin_karyawan($karyawan_id)
    {
        // Get lapak utama karyawan
        $lapak = $this->get_lapak_utama_karyawan($karyawan_id);
        
        if (!$lapak) {
            return [
                'lapak_id' => null,
                'kode_lapak' => null,
                'nama_lapak' => null,
                'total_km' => 0,
                'uang_bensin_asli' => 0,
                'metode_pembulatan' => 'ceil_5000',
                'uang_bensin_slip' => 0
            ];
        }
        
        $uang_bensin_slip = $this->hitung_uang_bensin_final(
            (float) $lapak->uang_bensin_bulanan,
            $lapak->metode_pembulatan ?? 'ceil_5000',
            $lapak->uang_bensin_manual
        );
        
        return [
            'lapak_id' => $lapak->lapak_id,
            'kode_lapak' => $lapak->kode_lapak,
            'nama_lapak' => $lapak->nama_lapak,
            'total_km' => (float) $lapak->total_km,
            'uang_bensin_asli' => (float) $lapak->uang_bensin_bulanan,
            'metode_pembulatan' => $lapak->metode_pembulatan ?? 'ceil_5000',
            'uang_bensin_manual' => $lapak->uang_bensin_manual,
            'uang_bensin_slip' => $uang_bensin_slip
        ];
    }

    /**
     * Get uang bensin bulanan untuk karyawan (nilai slip yang sudah dibulatkan)
     * 
     * @param int $karyawan_id
     * @return float
     */
    public function get_uang_bensin_bulanan_karyawan($karyawan_id)
    {
        $info = $this->get_uang_bensin_karyawan($karyawan_id);
        return $info['uang_bensin_slip'];
    }
    
    /**
     * Get laporan bensin semua lapak dengan perbandingan asli vs slip
     * 
     * @return array
     */
    public function get_laporan_bensin_lapak()
    {
        return $this->get_perbandingan_bensin_all();
    }

    /**
     * Get total uang bensin SLIP yang harus dibayar (semua lapak aktif, sudah dibulatkan)
     * 
     * @return float
     */
    public function get_total_uang_bensin_slip()
    {
        $lapak_list = $this->get_lapak_bensin_slip();
        
        $total = 0;
        foreach ($lapak_list as $lapak) {
            $total += (float) $lapak->bensin_slip;
        }
        
        return $total;
    }

    /**
     * Get total uang bensin bulanan ASLI (tanpa pembulatan)
     * 
     * @return float
     */
    public function get_total_uang_bensin_bulanan()
    {
        $this->db->select('COALESCE(SUM(uang_bensin_bulanan), 0) as total');
        $this->db->from($this->table);
        $this->db->where('is_active', 1);
        
        $result = $this->db->get()->row();
        
        return $result ? (float) $result->total : 0;
    }

    /**
     * Get daftar metode pembulatan yang tersedia
     * 
     * @return array
     */
    public function get_metode_pembulatan_list()
    {
        return [
            'none' => 'Tidak Dibulatkan (Nilai Asli)',
            'round_5000' => 'Bulatkan ke Rp 5.000 Terdekat',
            'round_10000' => 'Bulatkan ke Rp 10.000 Terdekat',
            'ceil_5000' => 'Bulatkan KEATAS ke Rp 5.000',
            'ceil_10000' => 'Bulatkan KEATAS ke Rp 10.000',
            'manual' => 'Input Manual'
        ];
    }

    // ==========================================
    // SECTION 6: RIWAYAT BENSIN PER LAPAK
    // ==========================================
    
    /**
     * Get riwayat bensin lapak per bulan
     * 
     * @param int $lapak_id
     * @param int $bulan
     * @param int $tahun
     * @return object|null
     */
    public function get_riwayat_bensin($lapak_id, $bulan, $tahun)
    {
        $this->db->where('lapak_id', $lapak_id);
        $this->db->where('bulan', $bulan);
        $this->db->where('tahun', $tahun);
        
        return $this->db->get($this->table_riwayat_bensin)->row();
    }
    
    /**
     * Get semua riwayat bensin untuk lapak
     * 
     * @param int $lapak_id
     * @return array
     */
    public function get_all_riwayat_bensin_lapak($lapak_id)
    {
        $this->db->select('*');
        $this->db->where('lapak_id', $lapak_id);
        $this->db->order_by('tahun', 'DESC');
        $this->db->order_by('bulan', 'DESC');
        
        return $this->db->get($this->table_riwayat_bensin)->result();
    }
    
    /**
     * Simpan riwayat bensin lapak untuk bulan tertentu
     * Termasuk metode pembulatan dan nilai slip
     * 
     * @param int $lapak_id
     * @param int $bulan
     * @param int $tahun
     * @param float $km_awal
     * @param float $km_akhir
     * @param float $km_per_liter (optional)
     * @param float $harga_bensin_per_liter (optional)
     * @param int $created_by (optional)
     * @return int|bool Insert ID atau false
     */
    public function simpan_riwayat_bensin($lapak_id, $bulan, $tahun, $km_awal, $km_akhir, $km_per_liter = 45, $harga_bensin_per_liter = 10000, $created_by = null)
    {
        // Check if exists
        $existing = $this->get_riwayat_bensin($lapak_id, $bulan, $tahun);
        
        // Get metode pembulatan dari lapak
        $lapak = $this->get_lapak_by_id($lapak_id);
        $metode = $lapak ? ($lapak->metode_pembulatan ?? 'ceil_5000') : 'ceil_5000';
        $nilai_manual = $lapak ? $lapak->uang_bensin_manual : null;
        
        $data = [
            'lapak_id' => $lapak_id,
            'bulan' => $bulan,
            'tahun' => $tahun,
            'km_awal' => $km_awal,
            'km_akhir' => $km_akhir,
            'km_per_liter' => $km_per_liter,
            'harga_bensin_per_liter' => $harga_bensin_per_liter,
            'updated_at' => date('Y-m-d H:i:s')
        ];
        
        if ($existing) {
            // Update
            $this->db->where('id', $existing->id);
            $this->db->update($this->table_riwayat_bensin, $data);
            return $existing->id;
        } else {
            // Insert
            $data['created_by'] = $created_by;
            $data['created_at'] = date('Y-m-d H:i:s');
            
            if ($this->db->insert($this->table_riwayat_bensin, $data)) {
                return $this->db->insert_id();
            }
        }
        
        return false;
    }
    
    /**
     * Arsipkan data bensin dari tabel lapak ke riwayat
     * Biasanya dilakukan di akhir bulan
     * 
     * @param int $bulan
     * @param int $tahun
     * @param int $created_by
     * @return int Jumlah record yang diarsipkan
     */
    public function arsipkan_bensin_bulan($bulan, $tahun, $created_by = null)
    {
        // Get semua lapak aktif
        $lapak_list = $this->get_lapak_aktif();
        
        $count = 0;
        foreach ($lapak_list as $lapak) {
            $result = $this->simpan_riwayat_bensin(
                $lapak->id,
                $bulan,
                $tahun,
                $lapak->km_awal,
                $lapak->km_akhir,
                $lapak->km_per_liter,
                $lapak->harga_bensin_per_liter,
                $created_by
            );
            
            if ($result) {
                $count++;
            }
        }
        
        return $count;
    }
    
    /**
     * Get rekap riwayat bensin semua lapak untuk periode tertentu
     * 
     * @param int $bulan
     * @param int $tahun
     * @return array
     */
    public function get_rekap_riwayat_bensin($bulan, $tahun)
    {
        $this->db->select('
            rb.*,
            l.kode_lapak, l.nama_lapak
        ');
        $this->db->from($this->table_riwayat_bensin . ' rb');
        $this->db->join($this->table . ' l', 'l.id = rb.lapak_id', 'left');
        $this->db->where('rb.bulan', $bulan);
        $this->db->where('rb.tahun', $tahun);
        $this->db->order_by('rb.uang_bensin_bulanan', 'DESC');
        
        return $this->db->get()->result();
    }

    // ==========================================
    // SECTION 7: STATISTIK & LAPORAN
    // ==========================================

    /**
     * Get statistik omset per lapak
     * 
     * @param int $lapak_id
     * @param int $tahun
     * @param int $bulan
     * @return object
     */
    public function get_statistik_omset_lapak($lapak_id, $tahun, $bulan)
    {
        $this->db->select('
            COUNT(*) as total_hari,
            COALESCE(SUM(omset_harian), 0) as total_omset,
            COALESCE(SUM(jumlah_porsi), 0) as total_porsi,
            COALESCE(SUM(modal_harian), 0) as total_modal,
            COALESCE(SUM(laba_kotor), 0) as total_laba,
            COALESCE(AVG(omset_harian), 0) as rata_omset,
            COALESCE(AVG(jumlah_porsi), 0) as rata_porsi,
            COALESCE(MAX(omset_harian), 0) as max_omset,
            COALESCE(MIN(CASE WHEN omset_harian > 0 THEN omset_harian END), 0) as min_omset
        ');
        $this->db->from($this->table_omset);
        $this->db->where('lapak_id', $lapak_id);
        $this->db->where('YEAR(tanggal)', $tahun);
        $this->db->where('MONTH(tanggal)', $bulan);
        
        $result = $this->db->get()->row();
        
        // Get kehadiran stats with is_libur_massal
        $kehadiran_sql = "SELECT 
            COUNT(CASE WHEN status = 'kerja' THEN 1 END) as hari_kerja,
            COUNT(CASE WHEN is_libur_massal = 1 THEN 1 END) as hari_libur_massal,
            COUNT(DISTINCT karyawan_id) as total_karyawan
        FROM {$this->table_kehadiran}
        WHERE lapak_id = ?
        AND YEAR(tanggal) = ?
        AND MONTH(tanggal) = ?";
        
        $kehadiran = $this->db->query($kehadiran_sql, [$lapak_id, $tahun, $bulan])->row();
        
        if ($kehadiran) {
            $result->hari_kerja = $kehadiran->hari_kerja;
            $result->hari_libur_massal = $kehadiran->hari_libur_massal;
            $result->total_karyawan = $kehadiran->total_karyawan;
        }
        
        // Get uang bersih alat
        $result->total_uang_bersih_alat = $this->get_total_uang_bersih_alat_lapak($lapak_id, $bulan, $tahun);
        
        // Get info bensin lapak (dengan pembulatan)
        $lapak = $this->get_info_bensin_lapak($lapak_id);
        if ($lapak) {
            $result->uang_bensin_asli = (float) $lapak->uang_bensin_bulanan;
            $result->uang_bensin_slip = $lapak->uang_bensin_slip;
            $result->bbm_harian = (float) $lapak->bbm_harian;
            $result->metode_pembulatan = $lapak->metode_pembulatan;
        }
        
        return $result;
    }

    /**
     * Get rekap omset bulanan semua lapak menggunakan view
     * 
     * @param int $tahun
     * @param int $bulan
     * @return array
     */
    public function get_rekap_omset_bulanan($tahun, $bulan)
    {
        $this->db->select('*');
        $this->db->from('v_rekap_omset_lapak_bulanan');
        $this->db->where('tahun', $tahun);
        $this->db->where('bulan', $bulan);
        $this->db->order_by('total_omset', 'DESC');
        
        return $this->db->get()->result();
    }

    /**
     * Get ranking lapak berdasarkan omset menggunakan view
     * 
     * @param int $tahun
     * @param int $bulan
     * @param int $limit
     * @return array
     */
    public function get_ranking_lapak($tahun = null, $bulan = null, $limit = 10)
    {
        if ($tahun && $bulan) {
            // Ranking per periode
            $rekap = $this->get_rekap_omset_bulanan($tahun, $bulan);
            $rekap = array_slice($rekap, 0, $limit);
        } else {
            // Ranking all time using view
            $this->db->select('*');
            $this->db->from('v_ranking_lapak');
            $this->db->order_by('total_omset_all_time', 'DESC');
            $this->db->limit($limit);
            $rekap = $this->db->get()->result();
        }
        
        // Add ranking
        $rank = 1;
        foreach ($rekap as $item) {
            $item->ranking = $rank++;
        }
        
        return $rekap;
    }

    /**
     * Get performa karyawan per lapak menggunakan view
     * 
     * @param int $lapak_id
     * @param int $tahun
     * @param int $bulan
     * @return array
     */
    public function get_performa_karyawan_lapak($lapak_id, $tahun, $bulan)
    {
        $this->db->select('*');
        $this->db->from('v_performa_karyawan_lapak');
        $this->db->where('lapak_id', $lapak_id);
        $this->db->where('tahun', $tahun);
        $this->db->where('bulan', $bulan);
        $this->db->order_by('total_omset', 'DESC');
        
        return $this->db->get()->result();
    }

    /**
     * Get trend omset lapak (12 bulan terakhir)
     * 
     * @param int $lapak_id
     * @return array
     */
    public function get_trend_omset_lapak($lapak_id)
    {
        $this->db->select('
            YEAR(tanggal) as tahun,
            MONTH(tanggal) as bulan,
            SUM(omset_harian) as total_omset,
            SUM(jumlah_porsi) as total_porsi,
            COUNT(*) as total_hari
        ');
        $this->db->from($this->table_omset);
        $this->db->where('lapak_id', $lapak_id);
        $this->db->where('tanggal >=', date('Y-m-d', strtotime('-12 months')));
        $this->db->group_by('YEAR(tanggal), MONTH(tanggal)');
        $this->db->order_by('tahun', 'ASC');
        $this->db->order_by('bulan', 'ASC');
        
        return $this->db->get()->result();
    }

    /**
     * Get laporan harian per lapak
     * 
     * @param string $tanggal
     * @return array
     */
    public function get_laporan_harian($tanggal)
    {
        // Check if tanggal is libur massal
        $libur_massal = $this->get_libur_massal($tanggal);
        
        $this->db->select('
            l.id, l.kode_lapak, l.nama_lapak, l.alamat, l.kelurahan, l.kecamatan,
            k.nama_lengkap as nama_karyawan,
            ol.omset_harian, ol.jumlah_porsi, ol.modal_harian, ol.laba_kotor, ol.cuaca, ol.catatan
        ');
        $this->db->from($this->table . ' l');
        $this->db->join($this->table_omset . ' ol', "ol.lapak_id = l.id AND ol.tanggal = '{$tanggal}'", 'left');
        $this->db->join($this->table_karyawan . ' k', 'k.id = ol.karyawan_id', 'left');
        $this->db->where('l.is_active', 1);
        $this->db->order_by('l.nama_lapak', 'ASC');
        
        $results = $this->db->get()->result();
        
        // Add libur massal info
        foreach ($results as $row) {
            $row->is_libur_massal = $libur_massal ? true : false;
            $row->nama_libur = $libur_massal ? $libur_massal->nama_libur : null;
        }
        
        return $results;
    }

    /**
     * Get dropdown list lapak untuk select option
     * 
     * @param bool $aktif_only
     * @return array
     */
    public function get_dropdown_lapak($aktif_only = true)
    {
        $this->db->select('id, kode_lapak, nama_lapak');
        $this->db->from($this->table);
        
        if ($aktif_only) {
            $this->db->where('is_active', 1);
        }
        
        $this->db->order_by('nama_lapak', 'ASC');
        
        return $this->db->get()->result();
    }

    /**
     * Get jenis lokasi yang tersedia (sesuai ENUM di database)
     * 
     * @return array
     */
    public function get_jenis_lokasi_list()
    {
        return [
            'pasar' => 'Pasar Tradisional',
            'perumahan' => 'Perumahan',
            'pinggir_jalan' => 'Pinggir Jalan',
            'mall' => 'Mall / Pusat Perbelanjaan',
            'kampus' => 'Area Kampus',
            'perkantoran' => 'Perkantoran',
            'lainnya' => 'Lainnya'
        ];
    }

    /**
     * Get status kepemilikan yang tersedia (sesuai ENUM di database)
     * 
     * @return array
     */
    public function get_status_kepemilikan_list()
    {
        return [
            'milik_sendiri' => 'Milik Sendiri',
            'sewa' => 'Sewa',
            'titipan' => 'Titipan'
        ];
    }
    
    /**
     * Get jenis penugasan yang tersedia (sesuai ENUM di database)
     * 
     * @return array
     */
    public function get_jenis_penugasan_list()
    {
        return [
            'tetap' => 'Tetap',
            'rotasi' => 'Rotasi',
            'backup' => 'Backup'
        ];
    }
    
    /**
     * Get cuaca options (sesuai ENUM di database)
     * 
     * @return array
     */
    public function get_cuaca_list()
    {
        return [
            'cerah' => 'Cerah',
            'mendung' => 'Mendung',
            'hujan' => 'Hujan'
        ];
    }

    /**
     * Get lapak dengan karyawan aktif (untuk view v_lapak_karyawan_aktif)
     * 
     * @return array
     */
    public function get_lapak_dengan_karyawan()
    {
        $this->db->select('*');
        $this->db->from('v_lapak_karyawan_aktif');
        $this->db->order_by('nama_lapak', 'ASC');
        
        return $this->db->get()->result();
    }

    /**
     * Get total biaya sewa bulanan
     * 
     * @return float
     */
    public function get_total_biaya_sewa()
    {
        $this->db->select('SUM(biaya_sewa_bulanan) as total');
        $this->db->from($this->table);
        $this->db->where('is_active', 1);
        $this->db->where('status_kepemilikan', 'sewa');
        
        $result = $this->db->get()->row();
        return $result ? (float) $result->total : 0;
    }

    /**
     * Check apakah lapak punya data omset
     * 
     * @param int $lapak_id
     * @return bool
     */
    public function has_omset_data($lapak_id)
    {
        $this->db->where('lapak_id', $lapak_id);
        return $this->db->count_all_results($this->table_omset) > 0;
    }

    /**
     * Check apakah lapak punya penugasan aktif
     * 
     * @param int $lapak_id
     * @return bool
     */
    public function has_active_assignment($lapak_id)
    {
        $this->db->where('lapak_id', $lapak_id);
        $this->db->where('status', 'aktif');
        return $this->db->count_all_results($this->table_penugasan) > 0;
    }

    /**
     * Get lapak tanpa karyawan (belum ada penugasan aktif)
     * 
     * @return array
     */
    public function get_lapak_tanpa_karyawan()
    {
        $sql = "SELECT l.* FROM {$this->table} l
                WHERE l.is_active = 1
                AND NOT EXISTS (
                    SELECT 1 FROM {$this->table_penugasan} pl 
                    WHERE pl.lapak_id = l.id AND pl.status = 'aktif'
                )
                ORDER BY l.nama_lapak ASC";
        
        return $this->db->query($sql)->result();
    }
    
    /**
     * Get lapak dengan slot penuh (sudah max karyawan)
     * 
     * @return array
     */
    public function get_lapak_penuh()
    {
        $sql = "SELECT l.* 
                FROM {$this->table} l
                WHERE l.is_active = 1
                AND (SELECT COUNT(*) FROM {$this->table_penugasan} pl 
                     WHERE pl.lapak_id = l.id AND pl.status = 'aktif') >= ?
                ORDER BY l.nama_lapak ASC";
        
        return $this->db->query($sql, [$this->max_karyawan_per_lapak])->result();
    }
    
    /**
     * Get libur massal untuk tanggal tertentu
     * 
     * @param string $tanggal
     * @return object|null
     */
    public function get_libur_massal($tanggal)
    {
        return $this->db->get_where($this->table_libur_massal, ['tanggal' => $tanggal])->row();
    }
    
    /**
     * Get all libur massal dalam periode
     * 
     * @param int $bulan
     * @param int $tahun
     * @return array
     */
    public function get_libur_massal_periode($bulan, $tahun)
    {
        $this->db->where('MONTH(tanggal)', $bulan);
        $this->db->where('YEAR(tanggal)', $tahun);
        $this->db->order_by('tanggal', 'ASC');
        
        return $this->db->get($this->table_libur_massal)->result();
    }
    
    /**
     * Get penugasan detail menggunakan view
     * 
     * @param int $lapak_id (optional)
     * @return array
     */
    public function get_penugasan_detail($lapak_id = null)
    {
        $this->db->select('*');
        $this->db->from('v_penugasan_lapak_detail');
        
        if ($lapak_id) {
            $this->db->where('lapak_id', $lapak_id);
        }
        
        $this->db->order_by('nama_lapak', 'ASC');
        $this->db->order_by('is_primary', 'DESC');
        
        return $this->db->get()->result();
    }
}

/* End of file Lapak_model.php */
/* Location: ./application/models/Lapak_model.php */