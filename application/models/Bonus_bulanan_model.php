<?php
// ============================================
// FILE: application/models/Bonus_bulanan_model.php
// Model untuk Manajemen Bonus Bulanan
// ============================================
// 
// VERSION: 3.1 (FIXED - December 2025)
// 
// CHANGELOG v3.1 (PERBAIKAN):
// - FIXED: get_karyawan_penjual() sekarang include semua status_karyawan (tetap, kontrak, magang)
// - FIXED: get_statistik_bonus_per_lapak() tidak lagi bergantung penuh pada penugasan_lapak
// - FIXED: get_monitoring_omset() sekarang include karyawan tanpa penugasan lapak
// - FIXED: Menambahkan method get_total_karyawan_penjual() untuk penghitungan akurat
// - FIXED: proses_bonus_batch() sekarang memproses semua status karyawan
// - ADDED: Filter include_tanpa_penugasan pada beberapa method
// - ADDED: get_karyawan_penjual_all() untuk mendapatkan semua karyawan tanpa filter penugasan
// 
// CHANGELOG v3.0:
// - UPDATED: Lapak now has km_awal, km_akhir, total_km, km_per_liter columns
// - UPDATED: Lapak has GENERATED columns: bbm_harian, uang_bensin_bulanan
// - ADDED: Support for riwayat_bensin_lapak table
// - ADDED: Methods for lapak-based fuel calculation
// - UPDATED: penugasan_lapak.is_primary handling (1=tetap, 0=magang/pendamping)
// - FIXED: All queries to match new database schema
// - ADDED: get_uang_bensin_from_lapak() method
// - ADDED: get_riwayat_bensin_lapak() method
// - UPDATED: Monitoring methods to include lapak fuel data
// ============================================

defined('BASEPATH') OR exit('No direct script access allowed');

class Bonus_bulanan_model extends CI_Model {
    
    private $table = 'bonus_bulanan';
    
    public function __construct() {
        parent::__construct();
    }
    
    // ============================================
    // SECTION 1: CRUD BONUS BULANAN
    // ============================================
    
    /**
     * Get All Bonus dengan Filter
     * Sudah include info lapak dan status_karyawan
     * UPDATED v3.1: Tidak mengecualikan karyawan tanpa penugasan
     * 
     * @param array $filter Filter parameters
     * @return array
     */
    public function get_all_bonus($filter = array()) {
        
        $this->db->select('
            bb.*,
            k.nik,
            k.nama_lengkap as nama_karyawan,
            k.foto as foto_karyawan,
            k.status_karyawan,
            d.nama_divisi,
            d.kode_divisi,
            tb.nama_target as target_nama,
            tb.omset_min,
            tb.omset_max,
            l.kode_lapak,
            l.nama_lapak,
            pl.is_primary,
            pl.jenis_penugasan
        ');
        $this->db->from($this->table . ' bb');
        $this->db->join('karyawan k', 'bb.karyawan_id = k.id', 'left');
        $this->db->join('divisi d', 'k.divisi_id = d.id', 'left');
        $this->db->join('target_bonus tb', 'bb.target_bonus_id = tb.id', 'left');
        // LEFT JOIN agar karyawan tanpa penugasan tetap muncul
        $this->db->join('penugasan_lapak pl', 'pl.karyawan_id = k.id AND pl.status = "aktif"', 'left');
        $this->db->join('lapak l', 'l.id = pl.lapak_id', 'left');
        
        // Apply filters
        if (!empty($filter['bulan'])) {
            $this->db->where('bb.bulan', $filter['bulan']);
        }
        
        if (!empty($filter['tahun'])) {
            $this->db->where('bb.tahun', $filter['tahun']);
        }
        
        if (!empty($filter['karyawan_id'])) {
            $this->db->where('bb.karyawan_id', $filter['karyawan_id']);
        }
        
        if (!empty($filter['status_pembayaran'])) {
            $this->db->where('bb.status_pembayaran', $filter['status_pembayaran']);
        }
        
        if (isset($filter['target_tercapai']) && $filter['target_tercapai'] !== '') {
            $this->db->where('bb.target_tercapai', $filter['target_tercapai']);
        }
        
        // Filter by lapak
        if (!empty($filter['lapak_id'])) {
            $this->db->where('pl.lapak_id', $filter['lapak_id']);
        }
        
        // Filter by status_karyawan - FIXED: Support array untuk multiple status
        if (!empty($filter['status_karyawan'])) {
            if (is_array($filter['status_karyawan'])) {
                $this->db->where_in('k.status_karyawan', $filter['status_karyawan']);
            } else {
                $this->db->where('k.status_karyawan', $filter['status_karyawan']);
            }
        }
        
        // Filter by is_primary
        if (isset($filter['is_primary']) && $filter['is_primary'] !== '') {
            $this->db->where('pl.is_primary', $filter['is_primary']);
        }
        
        // Filter by jenis_penugasan
        if (!empty($filter['jenis_penugasan'])) {
            $this->db->where('pl.jenis_penugasan', $filter['jenis_penugasan']);
        }
        
        // FIXED v3.1: Filter untuk include karyawan tanpa penugasan
        if (isset($filter['include_tanpa_penugasan']) && $filter['include_tanpa_penugasan'] === false) {
            $this->db->where('pl.id IS NOT NULL');
        }
        
        $this->db->group_by('bb.id');
        $this->db->order_by('k.nama_lengkap', 'ASC');
        
        return $this->db->get()->result();
    }
    
    /**
     * Get Bonus by ID
     * Include info lapak dan status_karyawan
     * UPDATED v3: Added lapak fuel info (km_awal, km_akhir, uang_bensin_bulanan)
     * 
     * @param int $id
     * @return object|null
     */
    public function get_bonus_by_id($id) {
        
        $this->db->select('
            bb.*,
            k.nik,
            k.nama_lengkap as nama_karyawan,
            k.foto as foto_karyawan,
            k.email,
            k.no_hp,
            k.tanggal_masuk,
            k.status as status_karyawan_aktif,
            k.status_karyawan,
            k.jarak_tempuh_km,
            k.gaji_pokok_override,
            d.nama_divisi,
            d.kode_divisi,
            d.gaji_pokok_bulanan,
            d.uang_bensin_per_km,
            tb.nama_target as target_nama,
            tb.omset_min,
            tb.omset_max,
            tb.target_harian as target_harian_pcs_ref,
            l.id as lapak_id,
            l.kode_lapak,
            l.nama_lapak,
            l.alamat as alamat_lapak,
            l.jenis_lokasi,
            l.km_awal as lapak_km_awal,
            l.km_akhir as lapak_km_akhir,
            l.total_km as lapak_total_km,
            l.km_per_liter as lapak_km_per_liter,
            l.harga_bensin_per_liter as lapak_harga_bensin,
            l.bbm_harian as lapak_bbm_harian,
            l.uang_bensin_bulanan as lapak_uang_bensin_bulanan,
            pl.is_primary,
            pl.jenis_penugasan
        ');
        $this->db->from($this->table . ' bb');
        $this->db->join('karyawan k', 'bb.karyawan_id = k.id', 'left');
        $this->db->join('divisi d', 'k.divisi_id = d.id', 'left');
        $this->db->join('target_bonus tb', 'bb.target_bonus_id = tb.id', 'left');
        $this->db->join('penugasan_lapak pl', 'pl.karyawan_id = k.id AND pl.status = "aktif"', 'left');
        $this->db->join('lapak l', 'l.id = pl.lapak_id', 'left');
        $this->db->where('bb.id', $id);
        
        $result = $this->db->get()->row();
        
        if ($result) {
            // Hitung uang bensin - prioritas dari lapak jika is_primary = 1
            $result->uang_bensin_bulanan = 0;
            
            if ($result->is_primary == 1 && $result->lapak_uang_bensin_bulanan > 0) {
                // Karyawan utama (tetap) mendapat uang bensin dari lapak
                $result->uang_bensin_bulanan = (float) $result->lapak_uang_bensin_bulanan;
                $result->sumber_uang_bensin = 'lapak';
            } elseif ($result->jarak_tempuh_km && $result->uang_bensin_per_km) {
                // Fallback ke perhitungan per karyawan
                $result->uang_bensin_bulanan = $result->jarak_tempuh_km * $result->uang_bensin_per_km;
                $result->sumber_uang_bensin = 'karyawan';
            } else {
                $result->sumber_uang_bensin = 'tidak_ada';
            }
        }
        
        return $result;
    }
    
    /**
     * Get Bonus by Karyawan dan Periode
     * 
     * @param int $karyawan_id
     * @param int $bulan
     * @param int $tahun
     * @return object|null
     */
    public function get_bonus_by_karyawan_periode($karyawan_id, $bulan, $tahun) {
        
        $this->db->where('karyawan_id', $karyawan_id);
        $this->db->where('bulan', $bulan);
        $this->db->where('tahun', $tahun);
        
        return $this->db->get($this->table)->row();
    }
    
    /**
     * Insert Bonus Baru
     * 
     * @param array $data
     * @return int|bool
     */
    public function insert_bonus($data) {
        
        $data['created_at'] = date('Y-m-d H:i:s');
        
        if ($this->db->insert($this->table, $data)) {
            return $this->db->insert_id();
        }
        
        return false;
    }
    
    /**
     * Update Bonus
     * 
     * @param int $id
     * @param array $data
     * @return bool
     */
    public function update_bonus($id, $data) {
        
        $data['updated_at'] = date('Y-m-d H:i:s');
        
        $this->db->where('id', $id);
        return $this->db->update($this->table, $data);
    }
    
    /**
     * Delete Bonus
     * 
     * @param int $id
     * @return bool
     */
    public function delete_bonus($id) {
        
        $this->db->where('id', $id);
        return $this->db->delete($this->table);
    }
    
    /**
     * Cek apakah bonus sudah terkait dengan penggajian
     * 
     * @param int $id
     * @return bool
     */
    public function has_penggajian($id) {
        
        $this->db->where('bonus_bulanan_id', $id);
        return $this->db->count_all_results('penggajian') > 0;
    }
    
    // ============================================
    // SECTION 2: STATISTIK BONUS
    // ============================================
    
    /**
     * Get Statistik Bonus untuk periode tertentu
     * Sudah include statistik per lapak dan per status_karyawan
     * 
     * @param int $bulan
     * @param int $tahun
     * @return object
     */
    public function get_statistik_bonus($bulan, $tahun) {
        
        $this->db->select('
            COUNT(*) as total_karyawan,
            SUM(CASE WHEN target_tercapai = 1 THEN 1 ELSE 0 END) as karyawan_dapat_bonus,
            SUM(CASE WHEN target_tercapai = 0 THEN 1 ELSE 0 END) as karyawan_tidak_dapat_bonus,
            SUM(bonus_amount) as total_bonus,
            SUM(total_omset_bulanan) as total_omset,
            AVG(total_omset_bulanan) as rata_rata_omset,
            SUM(total_hari_kerja) as total_hari_kerja_semua,
            SUM(CASE WHEN status_pembayaran = "pending" THEN 1 ELSE 0 END) as pending_count,
            SUM(CASE WHEN status_pembayaran = "paid" THEN 1 ELSE 0 END) as paid_count,
            SUM(CASE WHEN status_pembayaran = "cancelled" THEN 1 ELSE 0 END) as cancelled_count
        ');
        $this->db->where('bulan', $bulan);
        $this->db->where('tahun', $tahun);
        
        $result = $this->db->get($this->table)->row();
        
        // Handle NULL values
        if (!$result) {
            $result = new stdClass();
        }
        
        $result->total_karyawan = $result->total_karyawan ?? 0;
        $result->karyawan_dapat_bonus = $result->karyawan_dapat_bonus ?? 0;
        $result->karyawan_tidak_dapat_bonus = $result->karyawan_tidak_dapat_bonus ?? 0;
        $result->total_bonus = $result->total_bonus ?? 0;
        $result->total_omset = $result->total_omset ?? 0;
        $result->rata_rata_omset = $result->rata_rata_omset ?? 0;
        $result->total_hari_kerja_semua = $result->total_hari_kerja_semua ?? 0;
        $result->pending_count = $result->pending_count ?? 0;
        $result->paid_count = $result->paid_count ?? 0;
        $result->cancelled_count = $result->cancelled_count ?? 0;
        
        // Hitung persentase pencapaian
        if ($result->total_karyawan > 0) {
            $result->persentase_dapat_bonus = round(($result->karyawan_dapat_bonus / $result->total_karyawan) * 100, 1);
        } else {
            $result->persentase_dapat_bonus = 0;
        }
        
        // FIXED v3.1: Tambahkan total karyawan penjual aktif (untuk referensi)
        $result->total_karyawan_penjual = $this->get_total_karyawan_penjual();
        
        // Tambahkan statistik per lapak
        $result->statistik_lapak = $this->get_statistik_bonus_per_lapak($bulan, $tahun);
        
        // Tambahkan statistik per status_karyawan
        $result->statistik_status_karyawan = $this->get_statistik_bonus_per_status_karyawan($bulan, $tahun);
        
        // Tambahkan statistik per jenis_penugasan
        $result->statistik_jenis_penugasan = $this->get_statistik_bonus_per_jenis_penugasan($bulan, $tahun);
        
        return $result;
    }
    
    /**
     * Get Total Karyawan Penjual Aktif
     * FIXED v3.1: Method baru untuk menghitung total karyawan penjual dengan benar
     * Include semua status_karyawan (tetap, kontrak, magang)
     * 
     * @param string|array $status_karyawan Filter status (optional)
     * @return int
     */
    public function get_total_karyawan_penjual($status_karyawan = null) {
        
        $this->db->from('karyawan k');
        $this->db->join('divisi d', 'd.id = k.divisi_id', 'inner');
        $this->db->where('d.kode_divisi', 'PNJ');
        $this->db->where('k.status', 'aktif');
        
        // Filter by status_karyawan jika diberikan
        if ($status_karyawan !== null) {
            if (is_array($status_karyawan)) {
                $this->db->where_in('k.status_karyawan', $status_karyawan);
            } else {
                $this->db->where('k.status_karyawan', $status_karyawan);
            }
        }
        
        return $this->db->count_all_results();
    }
    
    /**
     * Get Statistik Bonus per Lapak
     * FIXED v3.1: Perbaikan query agar include karyawan magang
     * 
     * @param int $bulan
     * @param int $tahun
     * @return array
     */
    public function get_statistik_bonus_per_lapak($bulan, $tahun) {
        
        $this->db->select('
            l.id as lapak_id,
            l.kode_lapak,
            l.nama_lapak,
            l.jenis_lokasi,
            l.kecamatan,
            l.uang_bensin_bulanan as lapak_uang_bensin,
            COUNT(DISTINCT bb.karyawan_id) as total_karyawan,
            COALESCE(SUM(bb.total_omset_bulanan), 0) as total_omset,
            COALESCE(SUM(bb.bonus_amount), 0) as total_bonus,
            COALESCE(AVG(bb.total_omset_bulanan), 0) as rata_rata_omset,
            SUM(CASE WHEN bb.target_tercapai = 1 THEN 1 ELSE 0 END) as karyawan_dapat_bonus
        ');
        $this->db->from('lapak l');
        // FIXED: LEFT JOIN ke penugasan_lapak TANPA filter is_primary agar magang juga masuk
        $this->db->join('penugasan_lapak pl', 'pl.lapak_id = l.id AND pl.status = "aktif"', 'left');
        $this->db->join('bonus_bulanan bb', 'bb.karyawan_id = pl.karyawan_id AND bb.bulan = ' . $bulan . ' AND bb.tahun = ' . $tahun, 'left');
        $this->db->where('l.is_active', 1);
        $this->db->group_by('l.id');
        $this->db->order_by('total_omset', 'DESC');
        
        return $this->db->get()->result();
    }
    
    /**
     * Get Statistik Bonus per Status Karyawan
     * FIXED v3.1: Pastikan semua status termasuk magang terhitung
     * 
     * @param int $bulan
     * @param int $tahun
     * @return array
     */
    public function get_statistik_bonus_per_status_karyawan($bulan, $tahun) {
        
        $this->db->select('
            COALESCE(k.status_karyawan, "tidak_diset") as status_karyawan,
            COUNT(DISTINCT bb.karyawan_id) as total_karyawan,
            COALESCE(SUM(bb.total_omset_bulanan), 0) as total_omset,
            COALESCE(SUM(bb.bonus_amount), 0) as total_bonus,
            COALESCE(AVG(bb.total_omset_bulanan), 0) as rata_rata_omset,
            SUM(CASE WHEN bb.target_tercapai = 1 THEN 1 ELSE 0 END) as karyawan_dapat_bonus
        ');
        $this->db->from('bonus_bulanan bb');
        $this->db->join('karyawan k', 'k.id = bb.karyawan_id', 'left');
        $this->db->where('bb.bulan', $bulan);
        $this->db->where('bb.tahun', $tahun);
        $this->db->group_by('k.status_karyawan');
        $this->db->order_by('total_omset', 'DESC');
        
        return $this->db->get()->result();
    }
    
    /**
     * Get Statistik Bonus per Jenis Penugasan
     * NEW METHOD v3
     * 
     * @param int $bulan
     * @param int $tahun
     * @return array
     */
    public function get_statistik_bonus_per_jenis_penugasan($bulan, $tahun) {
        
        $this->db->select('
            COALESCE(pl.jenis_penugasan, "tidak_ada_penugasan") as jenis_penugasan,
            COALESCE(pl.is_primary, 0) as is_primary,
            COUNT(DISTINCT bb.karyawan_id) as total_karyawan,
            COALESCE(SUM(bb.total_omset_bulanan), 0) as total_omset,
            COALESCE(SUM(bb.bonus_amount), 0) as total_bonus,
            COALESCE(AVG(bb.total_omset_bulanan), 0) as rata_rata_omset,
            SUM(CASE WHEN bb.target_tercapai = 1 THEN 1 ELSE 0 END) as karyawan_dapat_bonus
        ');
        $this->db->from('bonus_bulanan bb');
        $this->db->join('penugasan_lapak pl', 'pl.karyawan_id = bb.karyawan_id AND pl.status = "aktif"', 'left');
        $this->db->where('bb.bulan', $bulan);
        $this->db->where('bb.tahun', $tahun);
        $this->db->group_by('pl.jenis_penugasan, pl.is_primary');
        $this->db->order_by('total_omset', 'DESC');
        
        return $this->db->get()->result();
    }
    
    // ============================================
    // SECTION 3: KARYAWAN & LAPAK
    // ============================================
    
    /**
     * Get Karyawan Penjual (dengan info lapak dan status_karyawan)
     * FIXED v3.1: Include semua status_karyawan termasuk magang
     * FIXED v3.1: Karyawan tanpa penugasan lapak tetap muncul
     * 
     * @param array $filter Filter optional
     * @return array
     */
    public function get_karyawan_penjual($filter = array()) {
        
        $this->db->select('
            k.id, k.nik, k.nama_lengkap, k.foto, k.status_karyawan, k.jarak_tempuh_km,
            d.kode_divisi, d.nama_divisi, d.uang_bensin_per_km,
            l.id as lapak_id,
            l.kode_lapak,
            l.nama_lapak,
            l.uang_bensin_bulanan as lapak_uang_bensin,
            pl.jenis_penugasan,
            pl.is_primary
        ');
        $this->db->from('karyawan k');
        $this->db->join('divisi d', 'k.divisi_id = d.id', 'inner');
        // FIXED: LEFT JOIN agar karyawan tanpa penugasan tetap muncul
        $this->db->join('penugasan_lapak pl', 'pl.karyawan_id = k.id AND pl.status = "aktif"', 'left');
        $this->db->join('lapak l', 'l.id = pl.lapak_id', 'left');
        $this->db->where('d.kode_divisi', 'PNJ');
        $this->db->where('k.status', 'aktif');
        
        // FIXED v3.1: Filter by status_karyawan (support array)
        if (!empty($filter['status_karyawan'])) {
            if (is_array($filter['status_karyawan'])) {
                $this->db->where_in('k.status_karyawan', $filter['status_karyawan']);
            } else {
                $this->db->where('k.status_karyawan', $filter['status_karyawan']);
            }
        }
        
        // Filter by lapak_id
        if (!empty($filter['lapak_id'])) {
            $this->db->where('pl.lapak_id', $filter['lapak_id']);
        }
        
        // Filter by is_primary
        if (isset($filter['is_primary']) && $filter['is_primary'] !== '') {
            $this->db->where('pl.is_primary', $filter['is_primary']);
        }
        
        // FIXED v3.1: Option to exclude those without penugasan
        if (isset($filter['hanya_dengan_penugasan']) && $filter['hanya_dengan_penugasan'] === true) {
            $this->db->where('pl.id IS NOT NULL');
        }
        
        $this->db->order_by('k.nama_lengkap', 'ASC');
        
        return $this->db->get()->result();
    }
    
    /**
     * Get Semua Karyawan Penjual Tanpa Filter Penugasan
     * NEW METHOD v3.1: Untuk memastikan semua karyawan termasuk magang terhitung
     * 
     * @param string|array $status_karyawan Filter status (optional, default: semua)
     * @return array
     */
    public function get_karyawan_penjual_all($status_karyawan = null) {
        
        $this->db->select('
            k.id, k.nik, k.nama_lengkap, k.foto, k.status_karyawan, k.jarak_tempuh_km,
            k.tanggal_masuk, k.email, k.no_hp,
            d.kode_divisi, d.nama_divisi, d.uang_bensin_per_km
        ');
        $this->db->from('karyawan k');
        $this->db->join('divisi d', 'k.divisi_id = d.id', 'inner');
        $this->db->where('d.kode_divisi', 'PNJ');
        $this->db->where('k.status', 'aktif');
        
        // Filter by status_karyawan jika diberikan
        if ($status_karyawan !== null) {
            if (is_array($status_karyawan)) {
                $this->db->where_in('k.status_karyawan', $status_karyawan);
            } else {
                $this->db->where('k.status_karyawan', $status_karyawan);
            }
        }
        
        $this->db->order_by('k.nama_lengkap', 'ASC');
        
        return $this->db->get()->result();
    }
    
    /**
     * Get Karyawan by Lapak
     * FIXED v3.1: Include semua jenis penugasan (tetap, magang, rotasi, backup)
     * 
     * @param int $lapak_id
     * @param bool $include_all_jenis Include semua jenis penugasan (default: true)
     * @return array
     */
    public function get_karyawan_by_lapak($lapak_id, $include_all_jenis = true) {
        
        $this->db->select('
            k.id, k.nik, k.nama_lengkap, k.foto, k.no_hp, k.email, k.status_karyawan,
            k.jarak_tempuh_km,
            d.nama_divisi, d.uang_bensin_per_km,
            pl.jenis_penugasan,
            pl.is_primary,
            pl.tanggal_mulai,
            pl.status as status_penugasan
        ');
        $this->db->from('karyawan k');
        $this->db->join('divisi d', 'k.divisi_id = d.id', 'left');
        $this->db->join('penugasan_lapak pl', 'pl.karyawan_id = k.id', 'inner');
        $this->db->where('pl.lapak_id', $lapak_id);
        $this->db->where('pl.status', 'aktif');
        $this->db->where('k.status', 'aktif');
        
        // FIXED v3.1: Tidak ada filter is_primary by default agar magang juga masuk
        
        $this->db->order_by('pl.is_primary', 'DESC'); // Primary first
        $this->db->order_by('k.nama_lengkap', 'ASC');
        
        return $this->db->get()->result();
    }
    
    /**
     * Get Karyawan Primary (Tetap) di Lapak
     * 
     * @param int $lapak_id
     * @return object|null
     */
    public function get_karyawan_primary_lapak($lapak_id) {
        
        $this->db->select('
            k.id, k.nik, k.nama_lengkap, k.foto, k.no_hp, k.status_karyawan,
            k.jarak_tempuh_km,
            d.uang_bensin_per_km,
            pl.jenis_penugasan,
            pl.tanggal_mulai
        ');
        $this->db->from('karyawan k');
        $this->db->join('divisi d', 'k.divisi_id = d.id', 'left');
        $this->db->join('penugasan_lapak pl', 'pl.karyawan_id = k.id', 'inner');
        $this->db->where('pl.lapak_id', $lapak_id);
        $this->db->where('pl.status', 'aktif');
        $this->db->where('pl.is_primary', 1);
        $this->db->where('k.status', 'aktif');
        
        return $this->db->get()->row();
    }
    
    /**
     * Get Karyawan Magang di Lapak
     * NEW METHOD v3.1: Khusus untuk mendapatkan karyawan magang
     * 
     * @param int $lapak_id
     * @return array
     */
    public function get_karyawan_magang_lapak($lapak_id) {
        
        $this->db->select('
            k.id, k.nik, k.nama_lengkap, k.foto, k.no_hp, k.status_karyawan,
            pl.jenis_penugasan,
            pl.tanggal_mulai
        ');
        $this->db->from('karyawan k');
        $this->db->join('penugasan_lapak pl', 'pl.karyawan_id = k.id', 'inner');
        $this->db->where('pl.lapak_id', $lapak_id);
        $this->db->where('pl.status', 'aktif');
        $this->db->where('pl.is_primary', 0); // Non-primary (magang/pendamping)
        $this->db->where('k.status', 'aktif');
        $this->db->order_by('k.nama_lengkap', 'ASC');
        
        return $this->db->get()->result();
    }
    
    /**
     * Get Lapak Aktif untuk dropdown
     * UPDATED v3: Added fuel info
     * 
     * @return array
     */
    public function get_lapak_dropdown() {
        
        $this->db->select('
            id, kode_lapak, nama_lapak, jenis_lokasi, kecamatan,
            uang_bensin_bulanan, bbm_harian, total_km
        ');
        $this->db->from('lapak');
        $this->db->where('is_active', 1);
        $this->db->order_by('nama_lapak', 'ASC');
        
        return $this->db->get()->result();
    }
    
    /**
     * Get Penugasan Lapak Karyawan
     * UPDATED v3: Added is_primary, lapak fuel info
     * 
     * @param int $karyawan_id
     * @return object|null
     */
    public function get_penugasan_karyawan($karyawan_id) {
        
        $this->db->select('
            pl.*,
            l.kode_lapak,
            l.nama_lapak,
            l.alamat,
            l.kecamatan,
            l.jenis_lokasi,
            l.km_awal,
            l.km_akhir,
            l.total_km,
            l.km_per_liter,
            l.harga_bensin_per_liter,
            l.bbm_harian,
            l.uang_bensin_bulanan as lapak_uang_bensin
        ');
        $this->db->from('penugasan_lapak pl');
        $this->db->join('lapak l', 'l.id = pl.lapak_id', 'left');
        $this->db->where('pl.karyawan_id', $karyawan_id);
        $this->db->where('pl.status', 'aktif');
        
        return $this->db->get()->row();
    }
    
    /**
     * Get Semua Penugasan Karyawan (termasuk yang sudah selesai)
     * 
     * @param int $karyawan_id
     * @return array
     */
    public function get_all_penugasan_karyawan($karyawan_id) {
        
        $this->db->select('
            pl.*,
            l.kode_lapak,
            l.nama_lapak,
            l.jenis_lokasi
        ');
        $this->db->from('penugasan_lapak pl');
        $this->db->join('lapak l', 'l.id = pl.lapak_id', 'left');
        $this->db->where('pl.karyawan_id', $karyawan_id);
        $this->db->order_by('pl.tanggal_mulai', 'DESC');
        
        return $this->db->get()->result();
    }
    
    // ============================================
    // SECTION 4: PERHITUNGAN OMSET DARI LAPAK
    // ============================================
    
    /**
     * Get Total Omset Bulanan Karyawan
     * INTEGRASI: Menggunakan tabel omset_lapak sebagai sumber utama
     * dengan fallback ke kehadiran jika tidak ada data di omset_lapak
     * 
     * @param int $karyawan_id
     * @param int $bulan
     * @param int $tahun
     * @return float
     */
    public function get_total_omset_bulanan($karyawan_id, $bulan, $tahun) {
        
        // Coba ambil dari omset_lapak terlebih dahulu
        $this->db->select_sum('omset_harian', 'total_omset');
        $this->db->where('karyawan_id', $karyawan_id);
        $this->db->where('MONTH(tanggal)', $bulan);
        $this->db->where('YEAR(tanggal)', $tahun);
        
        $result = $this->db->get('omset_lapak')->row();
        
        if ($result && $result->total_omset > 0) {
            return (float) $result->total_omset;
        }
        
        // Fallback ke tabel kehadiran jika omset_lapak kosong
        $this->db->select_sum('omset_harian', 'total_omset');
        $this->db->where('karyawan_id', $karyawan_id);
        $this->db->where('MONTH(tanggal)', $bulan);
        $this->db->where('YEAR(tanggal)', $tahun);
        $this->db->where('status', 'kerja');
        
        $result = $this->db->get('kehadiran')->row();
        
        return $result && $result->total_omset ? (float) $result->total_omset : 0;
    }
    
    /**
     * Get Total Omset Bulanan per Lapak
     * 
     * @param int $lapak_id
     * @param int $bulan
     * @param int $tahun
     * @return float
     */
    public function get_total_omset_lapak($lapak_id, $bulan, $tahun) {
        
        $this->db->select_sum('omset_harian', 'total_omset');
        $this->db->where('lapak_id', $lapak_id);
        $this->db->where('MONTH(tanggal)', $bulan);
        $this->db->where('YEAR(tanggal)', $tahun);
        
        $result = $this->db->get('omset_lapak')->row();
        
        return $result && $result->total_omset ? (float) $result->total_omset : 0;
    }
    
    /**
     * Get Detail Omset per Hari per Lapak
     * 
     * @param int $lapak_id
     * @param int $bulan
     * @param int $tahun
     * @return array
     */
    public function get_omset_harian_lapak($lapak_id, $bulan, $tahun) {
        
        $this->db->select('
            ol.*,
            k.nik,
            k.nama_lengkap as nama_karyawan,
            k.status_karyawan
        ');
        $this->db->from('omset_lapak ol');
        $this->db->join('karyawan k', 'k.id = ol.karyawan_id', 'left');
        $this->db->where('ol.lapak_id', $lapak_id);
        $this->db->where('MONTH(ol.tanggal)', $bulan);
        $this->db->where('YEAR(ol.tanggal)', $tahun);
        $this->db->order_by('ol.tanggal', 'ASC');
        
        return $this->db->get()->result();
    }
    
    /**
     * Get Total Hari Kerja Karyawan
     * Libur massal dihitung sebagai hari kerja efektif
     * 
     * @param int $karyawan_id
     * @param int $bulan
     * @param int $tahun
     * @return int
     */
    public function get_total_hari_kerja($karyawan_id, $bulan, $tahun) {
        
        // Hari kerja = status 'kerja' + hari libur massal (karena libur massal tidak mengurangi performa)
        $this->db->where('karyawan_id', $karyawan_id);
        $this->db->where('MONTH(tanggal)', $bulan);
        $this->db->where('YEAR(tanggal)', $tahun);
        $this->db->group_start();
            $this->db->where('status', 'kerja');
            $this->db->or_where('is_libur_massal', 1);
        $this->db->group_end();
        
        return $this->db->count_all_results('kehadiran');
    }
    
    /**
     * Get Total Hari Kerja Efektif (hanya yang benar-benar kerja)
     * 
     * @param int $karyawan_id
     * @param int $bulan
     * @param int $tahun
     * @return int
     */
    public function get_total_hari_kerja_efektif($karyawan_id, $bulan, $tahun) {
        
        $this->db->where('karyawan_id', $karyawan_id);
        $this->db->where('MONTH(tanggal)', $bulan);
        $this->db->where('YEAR(tanggal)', $tahun);
        $this->db->where('status', 'kerja');
        
        return $this->db->count_all_results('kehadiran');
    }
    
    /**
     * Get Detail Kehadiran dan Omset Harian
     * 
     * @param int $karyawan_id
     * @param int $bulan
     * @param int $tahun
     * @return array
     */
    public function get_detail_kehadiran_omset($karyawan_id, $bulan, $tahun) {
        
        $this->db->select('
            kh.tanggal,
            kh.status,
            kh.omset_harian,
            kh.target_penjualan,
            kh.jam_masuk,
            kh.jam_keluar,
            kh.keterangan,
            kh.is_libur_massal,
            l.kode_lapak,
            l.nama_lapak
        ');
        $this->db->from('kehadiran kh');
        $this->db->join('lapak l', 'l.id = kh.lapak_id', 'left');
        $this->db->where('kh.karyawan_id', $karyawan_id);
        $this->db->where('MONTH(kh.tanggal)', $bulan);
        $this->db->where('YEAR(kh.tanggal)', $tahun);
        $this->db->order_by('kh.tanggal', 'ASC');
        
        return $this->db->get()->result();
    }
    
    // ============================================
    // SECTION 5: PERHITUNGAN UANG BENSIN (v3)
    // ============================================
    
    /**
     * Get Uang Bensin dari Lapak (menggunakan GENERATED columns)
     * 
     * @param int $lapak_id
     * @return object
     */
    public function get_uang_bensin_from_lapak($lapak_id) {
        
        $this->db->select('
            id, kode_lapak, nama_lapak,
            km_awal, km_akhir, total_km,
            km_per_liter, harga_bensin_per_liter,
            bbm_keluar_harian, bbm_harian, uang_bensin_bulanan
        ');
        $this->db->where('id', $lapak_id);
        
        $result = $this->db->get('lapak')->row();
        
        if (!$result) {
            $result = new stdClass();
            $result->uang_bensin_bulanan = 0;
            $result->bbm_harian = 0;
            $result->total_km = 0;
        }
        
        return $result;
    }
    
    /**
     * Get Riwayat Bensin Lapak
     * 
     * @param int $lapak_id
     * @param int $limit
     * @return array
     */
    public function get_riwayat_bensin_lapak($lapak_id, $limit = 12) {
        
        $this->db->select('*');
        $this->db->where('lapak_id', $lapak_id);
        $this->db->order_by('tahun', 'DESC');
        $this->db->order_by('bulan', 'DESC');
        $this->db->limit($limit);
        
        return $this->db->get('riwayat_bensin_lapak')->result();
    }
    
    /**
     * Get Riwayat Bensin Lapak by Periode
     * 
     * @param int $lapak_id
     * @param int $bulan
     * @param int $tahun
     * @return object|null
     */
    public function get_riwayat_bensin_lapak_periode($lapak_id, $bulan, $tahun) {
        
        $this->db->where('lapak_id', $lapak_id);
        $this->db->where('bulan', $bulan);
        $this->db->where('tahun', $tahun);
        
        return $this->db->get('riwayat_bensin_lapak')->row();
    }
    
    /**
     * Save Riwayat Bensin Lapak
     * Menyimpan snapshot KM lapak per bulan
     * 
     * @param int $lapak_id
     * @param int $bulan
     * @param int $tahun
     * @return bool
     */
    public function save_riwayat_bensin_lapak($lapak_id, $bulan, $tahun) {
        
        // Get current lapak data
        $lapak = $this->get_uang_bensin_from_lapak($lapak_id);
        
        if (!$lapak || !$lapak->km_awal) {
            return false;
        }
        
        $data = array(
            'lapak_id' => $lapak_id,
            'bulan' => $bulan,
            'tahun' => $tahun,
            'km_awal' => $lapak->km_awal,
            'km_akhir' => $lapak->km_akhir,
            'km_per_liter' => $lapak->km_per_liter,
            'harga_bensin_per_liter' => $lapak->harga_bensin_per_liter,
            'created_by' => $this->session->userdata('user_id') ?? null
        );
        
        // Check if already exists
        $existing = $this->get_riwayat_bensin_lapak_periode($lapak_id, $bulan, $tahun);
        
        if ($existing) {
            $this->db->where('id', $existing->id);
            return $this->db->update('riwayat_bensin_lapak', $data);
        } else {
            return $this->db->insert('riwayat_bensin_lapak', $data);
        }
    }
    
    /**
     * Get Uang Bensin Karyawan (gabungan dari lapak dan karyawan)
     * Prioritas: Karyawan is_primary=1 dapat uang bensin dari lapak
     * 
     * @param int $karyawan_id
     * @return object
     */
    public function get_uang_bensin_karyawan($karyawan_id) {
        
        $result = new stdClass();
        $result->uang_bensin = 0;
        $result->sumber = 'tidak_ada';
        $result->detail = null;
        
        // Get penugasan karyawan
        $penugasan = $this->get_penugasan_karyawan($karyawan_id);
        
        if ($penugasan && $penugasan->is_primary == 1 && $penugasan->lapak_uang_bensin > 0) {
            // Karyawan utama (tetap) mendapat uang bensin dari lapak
            $result->uang_bensin = (float) $penugasan->lapak_uang_bensin;
            $result->sumber = 'lapak';
            $result->detail = array(
                'lapak_id' => $penugasan->lapak_id,
                'kode_lapak' => $penugasan->kode_lapak,
                'nama_lapak' => $penugasan->nama_lapak,
                'km_awal' => $penugasan->km_awal,
                'km_akhir' => $penugasan->km_akhir,
                'total_km' => $penugasan->total_km,
                'bbm_harian' => $penugasan->bbm_harian
            );
        } else {
            // Fallback ke perhitungan per karyawan
            $this->db->select('k.jarak_tempuh_km, d.uang_bensin_per_km');
            $this->db->from('karyawan k');
            $this->db->join('divisi d', 'd.id = k.divisi_id', 'left');
            $this->db->where('k.id', $karyawan_id);
            
            $karyawan = $this->db->get()->row();
            
            if ($karyawan && $karyawan->jarak_tempuh_km && $karyawan->uang_bensin_per_km) {
                $result->uang_bensin = $karyawan->jarak_tempuh_km * $karyawan->uang_bensin_per_km;
                $result->sumber = 'karyawan';
                $result->detail = array(
                    'jarak_tempuh_km' => $karyawan->jarak_tempuh_km,
                    'uang_bensin_per_km' => $karyawan->uang_bensin_per_km
                );
            }
        }
        
        return $result;
    }
    
    /**
     * Get Laporan Bensin Semua Lapak
     * 
     * @return array
     */
    public function get_laporan_bensin_all_lapak() {
        
        $this->db->select('
            l.id as lapak_id,
            l.kode_lapak,
            l.nama_lapak,
            l.kecamatan,
            l.km_awal,
            l.km_akhir,
            l.total_km,
            l.km_per_liter,
            l.harga_bensin_per_liter,
            l.bbm_keluar_harian,
            l.bbm_harian,
            l.uang_bensin_bulanan,
            k.nik as nik_pj,
            k.nama_lengkap as nama_pj
        ');
        $this->db->from('lapak l');
        $this->db->join('penugasan_lapak pl', 'pl.lapak_id = l.id AND pl.status = "aktif" AND pl.is_primary = 1', 'left');
        $this->db->join('karyawan k', 'k.id = pl.karyawan_id', 'left');
        $this->db->where('l.is_active', 1);
        $this->db->order_by('l.uang_bensin_bulanan', 'DESC');
        
        return $this->db->get()->result();
    }
    
    // ============================================
    // SECTION 6: TARGET BONUS
    // ============================================
    
    /**
     * Get Bonus Amount berdasarkan Total Omset
     * 
     * @param float $total_omset
     * @return object
     */
    public function get_bonus_by_omset($total_omset) {
        
        $this->db->select('*');
        $this->db->from('target_bonus');
        $this->db->where('is_active', 1);
        $this->db->where('omset_min <=', $total_omset);
        $this->db->group_start();
            $this->db->where('omset_max >=', $total_omset);
            $this->db->or_where('omset_max IS NULL');
        $this->db->group_end();
        $this->db->order_by('omset_min', 'DESC');
        $this->db->limit(1);
        
        $result = $this->db->get()->row();
        
        if (!$result) {
            $result = new stdClass();
            $result->id = null;
            $result->nama_target = 'Tidak ada target';
            $result->bonus = 0;
            $result->target_harian = 0;
            $result->found = false;
        } else {
            $result->found = true;
        }
        
        return $result;
    }
    
    /**
     * Get All Target Bonus
     * 
     * @param bool $active_only
     * @return array
     */
    public function get_all_target_bonus($active_only = true) {
        
        $this->db->select('*');
        $this->db->from('target_bonus');
        
        if ($active_only) {
            $this->db->where('is_active', 1);
        }
        
        $this->db->order_by('omset_min', 'ASC');
        
        return $this->db->get()->result();
    }
    
    /**
     * Get Target Minimum (Level terendah yang aktif)
     * 
     * @return float
     */
    public function get_target_minimum() {
        
        $this->db->select_min('omset_min', 'target_min');
        $this->db->where('is_active', 1);
        $result = $this->db->get('target_bonus')->row();
        
        return $result ? (float) $result->target_min : 0;
    }
    
    // ============================================
    // SECTION 7: PROSES BONUS
    // ============================================
    
    /**
     * Proses Bonus untuk Satu Karyawan
     * INTEGRASI: Menggunakan omset dari lapak
     * 
     * @param int $karyawan_id
     * @param int $bulan
     * @param int $tahun
     * @return array
     */
    public function proses_bonus_karyawan($karyawan_id, $bulan, $tahun) {
        
        // Hitung total omset bulanan (prioritas dari omset_lapak)
        $total_omset = $this->get_total_omset_bulanan($karyawan_id, $bulan, $tahun);
        
        // Hitung total hari kerja
        $total_hari_kerja = $this->get_total_hari_kerja($karyawan_id, $bulan, $tahun);
        
        // Dapatkan bonus berdasarkan omset
        $target_bonus = $this->get_bonus_by_omset($total_omset);
        
        // Prepare data
        $data = array(
            'karyawan_id' => $karyawan_id,
            'bulan' => $bulan,
            'tahun' => $tahun,
            'target_bonus_id' => $target_bonus->found ? $target_bonus->id : null,
            'total_omset_bulanan' => $total_omset,
            'bonus_amount' => $target_bonus->found ? $target_bonus->bonus : 0,
            'target_tercapai' => $target_bonus->found ? 1 : 0,
            'nama_target' => $target_bonus->nama_target,
            'target_harian_pcs' => $target_bonus->target_harian,
            'total_hari_kerja' => $total_hari_kerja,
            'status_pembayaran' => 'pending'
        );
        
        // Cek apakah sudah ada data untuk periode ini
        $existing = $this->get_bonus_by_karyawan_periode($karyawan_id, $bulan, $tahun);
        
        if ($existing) {
            // Jika sudah PAID, jangan update
            if ($existing->status_pembayaran == 'paid') {
                $data['id'] = $existing->id;
                $data['action'] = 'skipped';
                $data['reason'] = 'Bonus sudah dibayar';
                return $data;
            }
            
            // Update existing
            $this->update_bonus($existing->id, $data);
            $data['id'] = $existing->id;
            $data['action'] = 'updated';
        } else {
            // Insert new
            $data['id'] = $this->insert_bonus($data);
            $data['action'] = 'inserted';
        }
        
        return $data;
    }
    
    /**
     * Proses Bonus Batch untuk Semua Karyawan Penjual
     * FIXED v3.1: Menggunakan get_karyawan_penjual_all() untuk include semua status_karyawan
     * 
     * @param int $bulan
     * @param int $tahun
     * @param bool $overwrite Apakah menimpa data yang sudah ada
     * @param array $filter Filter optional (status_karyawan, dll)
     * @return array
     */
    public function proses_bonus_batch($bulan, $tahun, $overwrite = false, $filter = array()) {
        
        // FIXED v3.1: Get semua karyawan penjual (include magang)
        // Gunakan get_karyawan_penjual_all() untuk memastikan tidak ada yang terlewat
        $status_filter = isset($filter['status_karyawan']) ? $filter['status_karyawan'] : null;
        $karyawan_list = $this->get_karyawan_penjual_all($status_filter);
        
        $results = array(
            'success' => 0,
            'updated' => 0,
            'skipped' => 0,
            'failed' => 0,
            'details' => array()
        );
        
        foreach ($karyawan_list as $karyawan) {
            
            // Cek existing
            $existing = $this->get_bonus_by_karyawan_periode($karyawan->id, $bulan, $tahun);
            
            // Skip jika sudah ada dan tidak overwrite
            if ($existing && !$overwrite) {
                // Kecuali yang pending boleh di-update
                if ($existing->status_pembayaran != 'pending') {
                    $results['skipped']++;
                    $results['details'][] = array(
                        'karyawan' => $karyawan->nama_lengkap,
                        'status_karyawan' => $karyawan->status_karyawan ?? '-',
                        'status' => 'skipped',
                        'reason' => 'Data sudah ada'
                    );
                    continue;
                }
            }
            
            try {
                $result = $this->proses_bonus_karyawan($karyawan->id, $bulan, $tahun);
                
                // Get penugasan info for detail
                $penugasan = $this->get_penugasan_karyawan($karyawan->id);
                
                if ($result['action'] == 'inserted') {
                    $results['success']++;
                } elseif ($result['action'] == 'updated') {
                    $results['updated']++;
                } else {
                    $results['skipped']++;
                }
                
                $results['details'][] = array(
                    'karyawan' => $karyawan->nama_lengkap,
                    'lapak' => $penugasan ? $penugasan->nama_lapak : '-',
                    'status_karyawan' => $karyawan->status_karyawan ?? '-',
                    'is_primary' => $penugasan ? $penugasan->is_primary : '-',
                    'jenis_penugasan' => $penugasan ? $penugasan->jenis_penugasan : '-',
                    'status' => $result['action'],
                    'bonus' => $result['bonus_amount'],
                    'omset' => $result['total_omset_bulanan']
                );
                
            } catch (Exception $e) {
                $results['failed']++;
                $results['details'][] = array(
                    'karyawan' => $karyawan->nama_lengkap,
                    'status_karyawan' => $karyawan->status_karyawan ?? '-',
                    'status' => 'failed',
                    'error' => $e->getMessage()
                );
            }
        }
        
        return $results;
    }
    
    /**
     * Proses Bonus per Lapak
     * Hanya proses karyawan yang ditugaskan di lapak tertentu
     * FIXED v3.1: Include semua jenis penugasan (tetap, magang, rotasi, backup)
     * 
     * @param int $lapak_id
     * @param int $bulan
     * @param int $tahun
     * @param bool $overwrite
     * @return array
     */
    public function proses_bonus_by_lapak($lapak_id, $bulan, $tahun, $overwrite = false) {
        
        // FIXED v3.1: Get semua karyawan di lapak ini (termasuk magang)
        $karyawan_list = $this->get_karyawan_by_lapak($lapak_id, true);
        
        $results = array(
            'success' => 0,
            'updated' => 0,
            'skipped' => 0,
            'failed' => 0,
            'details' => array()
        );
        
        foreach ($karyawan_list as $karyawan) {
            
            $existing = $this->get_bonus_by_karyawan_periode($karyawan->id, $bulan, $tahun);
            
            if ($existing && !$overwrite && $existing->status_pembayaran != 'pending') {
                $results['skipped']++;
                continue;
            }
            
            try {
                $result = $this->proses_bonus_karyawan($karyawan->id, $bulan, $tahun);
                
                if ($result['action'] == 'inserted') {
                    $results['success']++;
                } elseif ($result['action'] == 'updated') {
                    $results['updated']++;
                } else {
                    $results['skipped']++;
                }
                
                $results['details'][] = array(
                    'karyawan' => $karyawan->nama_lengkap,
                    'status_karyawan' => $karyawan->status_karyawan ?? '-',
                    'is_primary' => $karyawan->is_primary ?? '-',
                    'jenis_penugasan' => $karyawan->jenis_penugasan ?? '-',
                    'status' => $result['action'],
                    'bonus' => $result['bonus_amount']
                );
                
            } catch (Exception $e) {
                $results['failed']++;
            }
        }
        
        return $results;
    }
    
    // ============================================
    // SECTION 8: MONITORING OMSET (INTEGRASI LAPAK)
    // ============================================
    
    /**
     * Get Monitoring Omset - Data utama monitoring
     * FIXED v3.1: Include karyawan tanpa penugasan lapak (magang baru, dll)
     * 
     * @param int $bulan
     * @param int $tahun
     * @param int $karyawan_id (optional)
     * @param int $lapak_id (optional) Filter by lapak
     * @param bool $include_tanpa_penugasan (optional) Include karyawan tanpa penugasan (default: true)
     * @return array
     */
    public function get_monitoring_omset($bulan, $tahun, $karyawan_id = null, $lapak_id = null, $include_tanpa_penugasan = true) {
        
        $this->db->select('
            k.id as karyawan_id,
            k.nik,
            k.nama_lengkap as nama_karyawan,
            k.foto as foto_karyawan,
            k.status_karyawan,
            k.jarak_tempuh_km,
            d.nama_divisi,
            d.uang_bensin_per_km,
            l.id as lapak_id,
            l.kode_lapak,
            l.nama_lapak,
            l.jenis_lokasi,
            l.kecamatan,
            l.uang_bensin_bulanan as lapak_uang_bensin,
            l.bbm_harian as lapak_bbm_harian,
            l.total_km as lapak_total_km,
            pl.jenis_penugasan,
            pl.is_primary,
            COUNT(CASE WHEN kh.status = "kerja" THEN 1 END) as total_hari_kerja,
            COUNT(CASE WHEN kh.is_libur_massal = 1 THEN 1 END) as total_libur_massal,
            COALESCE(SUM(CASE WHEN kh.status = "kerja" THEN kh.omset_harian ELSE 0 END), 0) as total_omset,
            COALESCE(AVG(CASE WHEN kh.status = "kerja" AND kh.omset_harian > 0 THEN kh.omset_harian END), 0) as rata_rata_omset,
            MAX(kh.tanggal) as tanggal_terakhir_kerja,
            MAX(kh.omset_harian) as omset_tertinggi,
            MIN(CASE WHEN kh.status = "kerja" AND kh.omset_harian > 0 THEN kh.omset_harian END) as omset_terendah
        ');
        $this->db->from('karyawan k');
        $this->db->join('divisi d', 'd.id = k.divisi_id', 'left');
        // FIXED v3.1: LEFT JOIN agar karyawan tanpa penugasan tetap muncul
        $this->db->join('penugasan_lapak pl', 'pl.karyawan_id = k.id AND pl.status = "aktif"', 'left');
        $this->db->join('lapak l', 'l.id = pl.lapak_id', 'left');
        $this->db->join('kehadiran kh', 'kh.karyawan_id = k.id AND MONTH(kh.tanggal) = ' . $bulan . ' AND YEAR(kh.tanggal) = ' . $tahun, 'left');
        $this->db->where('d.kode_divisi', 'PNJ');
        $this->db->where('k.status', 'aktif');
        
        if ($karyawan_id) {
            $this->db->where('k.id', $karyawan_id);
        }
        
        if ($lapak_id) {
            $this->db->where('pl.lapak_id', $lapak_id);
        }
        
        // FIXED v3.1: Option to exclude karyawan tanpa penugasan
        if (!$include_tanpa_penugasan) {
            $this->db->where('pl.id IS NOT NULL');
        }
        
        $this->db->group_by('k.id');
        $this->db->order_by('total_omset', 'DESC');
        
        $result = $this->db->get()->result();
        
        // Tambahkan info target dan estimasi bonus untuk setiap karyawan
        $target_minimum = $this->get_target_minimum();
        
        foreach ($result as &$row) {
            $target_info = $this->get_bonus_by_omset($row->total_omset);
            $row->target_tercapai = $target_info->found;
            $row->nama_target = $target_info->nama_target;
            $row->estimasi_bonus = $target_info->found ? $target_info->bonus : 0;
            $row->target_bonus_id = $target_info->id;
            
            // Hitung persentase pencapaian target minimum
            if ($target_minimum > 0) {
                $row->persentase_target = round(($row->total_omset / $target_minimum) * 100, 1);
            } else {
                $row->persentase_target = 0;
            }
            
            // Hitung uang bensin bulanan
            // Prioritas: is_primary=1 dapat uang bensin dari lapak
            $row->uang_bensin_bulanan = 0;
            $row->sumber_uang_bensin = 'tidak_ada';
            
            if ($row->is_primary == 1 && $row->lapak_uang_bensin > 0) {
                $row->uang_bensin_bulanan = (float) $row->lapak_uang_bensin;
                $row->sumber_uang_bensin = 'lapak';
            } elseif ($row->jarak_tempuh_km && $row->uang_bensin_per_km) {
                $row->uang_bensin_bulanan = $row->jarak_tempuh_km * $row->uang_bensin_per_km;
                $row->sumber_uang_bensin = 'karyawan';
            }
            
            // Hitung total uang bersih alat dari tabel baru
            $row->total_uang_bersih_alat = $this->get_total_uang_bersih_alat_karyawan($row->karyawan_id, $bulan, $tahun);
            
            // Cek apakah sudah diproses bonus
            $bonus_existing = $this->get_bonus_by_karyawan_periode($row->karyawan_id, $bulan, $tahun);
            $row->bonus_status = $bonus_existing ? $bonus_existing->status_pembayaran : 'belum_proses';
            
            // FIXED v3.1: Flag untuk karyawan tanpa penugasan
            $row->has_penugasan = !empty($row->lapak_id);
        }
        
        return $result;
    }
    
    /**
     * Get Total Uang Bersih Alat Karyawan dari tabel uang_bersih_alat_lapak
     * 
     * @param int $karyawan_id
     * @param int $bulan
     * @param int $tahun
     * @return float
     */
    public function get_total_uang_bersih_alat_karyawan($karyawan_id, $bulan, $tahun) {
        
        $this->db->select('COALESCE(SUM(jumlah), 0) as total');
        $this->db->where('karyawan_id', $karyawan_id);
        $this->db->where('bulan', $bulan);
        $this->db->where('tahun', $tahun);
        
        $result = $this->db->get('uang_bersih_alat_lapak')->row();
        
        return $result ? (float) $result->total : 0;
    }
    
    /**
     * Get Monitoring Omset per Lapak
     * UPDATED v3: Added lapak fuel info
     * 
     * @param int $bulan
     * @param int $tahun
     * @return array
     */
    public function get_monitoring_lapak($bulan, $tahun) {
        
        $this->db->select('
            l.id as lapak_id,
            l.kode_lapak,
            l.nama_lapak,
            l.alamat,
            l.kecamatan,
            l.jenis_lokasi,
            l.kapasitas_jualan,
            l.km_awal,
            l.km_akhir,
            l.total_km,
            l.km_per_liter,
            l.harga_bensin_per_liter,
            l.bbm_harian,
            l.uang_bensin_bulanan,
            COUNT(DISTINCT ol.karyawan_id) as jumlah_karyawan,
            COUNT(DISTINCT ol.tanggal) as total_hari_buka,
            COALESCE(SUM(ol.omset_harian), 0) as total_omset,
            COALESCE(SUM(ol.jumlah_porsi), 0) as total_porsi,
            COALESCE(AVG(ol.omset_harian), 0) as rata_rata_omset_harian,
            MAX(ol.omset_harian) as omset_tertinggi,
            MIN(CASE WHEN ol.omset_harian > 0 THEN ol.omset_harian END) as omset_terendah
        ');
        $this->db->from('lapak l');
        $this->db->join('omset_lapak ol', 'ol.lapak_id = l.id AND MONTH(ol.tanggal) = ' . $bulan . ' AND YEAR(ol.tanggal) = ' . $tahun, 'left');
        $this->db->where('l.is_active', 1);
        $this->db->group_by('l.id');
        $this->db->order_by('total_omset', 'DESC');
        
        $result = $this->db->get()->result();
        
        // Tambahkan kalkulasi target dan pencapaian
        $target_minimum = $this->get_target_minimum();
        
        foreach ($result as &$row) {
            // Persentase kapasitas tercapai (estimasi)
            if ($row->kapasitas_jualan > 0 && $row->total_hari_buka > 0) {
                $avg_porsi_harian = $row->total_porsi / $row->total_hari_buka;
                $row->persentase_kapasitas = round(($avg_porsi_harian / $row->kapasitas_jualan) * 100, 1);
            } else {
                $row->persentase_kapasitas = 0;
            }
            
            // Status performa lapak
            if ($row->persentase_kapasitas >= 80) {
                $row->status_performa = 'excellent';
            } elseif ($row->persentase_kapasitas >= 60) {
                $row->status_performa = 'good';
            } elseif ($row->persentase_kapasitas >= 40) {
                $row->status_performa = 'average';
            } else {
                $row->status_performa = 'low';
            }
            
            // FIXED v3.1: Get semua karyawan yang bertugas di lapak ini (termasuk magang)
            $row->karyawan_list = $this->get_karyawan_by_lapak($row->lapak_id, true);
            
            // Get karyawan primary (untuk info PJ)
            $row->karyawan_primary = $this->get_karyawan_primary_lapak($row->lapak_id);
            
            // Get total uang bersih alat untuk lapak ini
            $row->total_uang_bersih_alat = $this->get_total_uang_bersih_alat_lapak($row->lapak_id, $bulan, $tahun);
            
            // Get jumlah hari libur massal
            $row->total_libur_massal = $this->count_libur_massal_periode($bulan, $tahun);
        }
        
        return $result;
    }
    
    /**
     * Get Total Uang Bersih Alat untuk Lapak
     * 
     * @param int $lapak_id
     * @param int $bulan
     * @param int $tahun
     * @return float
     */
    public function get_total_uang_bersih_alat_lapak($lapak_id, $bulan, $tahun) {
        
        $this->db->select('COALESCE(SUM(jumlah), 0) as total');
        $this->db->where('lapak_id', $lapak_id);
        $this->db->where('bulan', $bulan);
        $this->db->where('tahun', $tahun);
        
        $result = $this->db->get('uang_bersih_alat_lapak')->row();
        
        return $result ? (float) $result->total : 0;
    }
    
    /**
     * Count libur massal dalam periode
     * 
     * @param int $bulan
     * @param int $tahun
     * @return int
     */
    public function count_libur_massal_periode($bulan, $tahun) {
        
        $this->db->where('MONTH(tanggal)', $bulan);
        $this->db->where('YEAR(tanggal)', $tahun);
        
        return $this->db->count_all_results('libur_massal');
    }
    
    /**
     * Get Statistik Monitoring Keseluruhan
     * FIXED v3.1: Menghitung total karyawan dengan benar (termasuk magang)
     * 
     * @param int $bulan
     * @param int $tahun
     * @return object
     */
    public function get_statistik_monitoring($bulan, $tahun) {
        
        // FIXED v3.1: Total karyawan penjual aktif (semua status termasuk magang)
        $total_karyawan = $this->get_total_karyawan_penjual();
        
        // Total lapak aktif
        $this->db->where('is_active', 1);
        $total_lapak = $this->db->count_all_results('lapak');
        
        // Statistik omset dari omset_lapak
        $this->db->select('
            COALESCE(SUM(ol.omset_harian), 0) as total_omset,
            COALESCE(AVG(ol.omset_harian), 0) as rata_rata_omset,
            COUNT(DISTINCT ol.karyawan_id) as karyawan_dengan_omset,
            COUNT(DISTINCT ol.lapak_id) as lapak_dengan_omset,
            COUNT(DISTINCT ol.tanggal) as total_hari_kerja,
            MAX(ol.omset_harian) as omset_tertinggi_harian,
            COALESCE(SUM(ol.jumlah_porsi), 0) as total_porsi
        ');
        $this->db->from('omset_lapak ol');
        $this->db->where('MONTH(ol.tanggal)', $bulan);
        $this->db->where('YEAR(ol.tanggal)', $tahun);
        
        $stats = $this->db->get()->row();
        
        if (!$stats) {
            $stats = new stdClass();
        }
        
        $stats->total_karyawan = $total_karyawan;
        $stats->total_lapak = $total_lapak;
        $stats->total_omset = $stats->total_omset ?? 0;
        $stats->rata_rata_omset = $stats->rata_rata_omset ?? 0;
        $stats->karyawan_dengan_omset = $stats->karyawan_dengan_omset ?? 0;
        $stats->lapak_dengan_omset = $stats->lapak_dengan_omset ?? 0;
        $stats->total_hari_kerja = $stats->total_hari_kerja ?? 0;
        $stats->omset_tertinggi_harian = $stats->omset_tertinggi_harian ?? 0;
        $stats->total_porsi = $stats->total_porsi ?? 0;
        
        // Total libur massal dalam periode
        $stats->total_libur_massal = $this->count_libur_massal_periode($bulan, $tahun);
        
        // Total uang bersih alat periode ini
        $this->db->select('COALESCE(SUM(jumlah), 0) as total');
        $this->db->where('bulan', $bulan);
        $this->db->where('tahun', $tahun);
        $uba_result = $this->db->get('uang_bersih_alat_lapak')->row();
        $stats->total_uang_bersih_alat = $uba_result ? (float) $uba_result->total : 0;
        
        // Total uang bensin dari semua lapak
        $this->db->select('COALESCE(SUM(uang_bensin_bulanan), 0) as total');
        $this->db->where('is_active', 1);
        $fuel_result = $this->db->get('lapak')->row();
        $stats->total_uang_bensin_lapak = $fuel_result ? (float) $fuel_result->total : 0;
        
        // Hitung yang sudah mencapai target (FIXED: include semua status karyawan)
        $monitoring = $this->get_monitoring_omset($bulan, $tahun, null, null, true);
        $mencapai_target = 0;
        foreach ($monitoring as $m) {
            if ($m->target_tercapai) {
                $mencapai_target++;
            }
        }
        $stats->mencapai_target = $mencapai_target;
        $stats->belum_mencapai_target = $total_karyawan - $mencapai_target;
        
        // Persentase
        if ($total_karyawan > 0) {
            $stats->persentase_mencapai = round(($mencapai_target / $total_karyawan) * 100, 1);
        } else {
            $stats->persentase_mencapai = 0;
        }
        
        // FIXED v3.1: Breakdown per status_karyawan
        $stats->breakdown_status = array(
            'tetap' => $this->get_total_karyawan_penjual('tetap'),
            'kontrak' => $this->get_total_karyawan_penjual('kontrak'),
            'magang' => $this->get_total_karyawan_penjual('magang')
        );
        
        return $stats;
    }
    
    /**
     * Get Omset Hari Ini
     * Include breakdown per lapak
     * 
     * @return object
     */
    public function get_omset_hari_ini() {
        
        $tanggal_hari_ini = date('Y-m-d');
        
        // Total omset hari ini
        $this->db->select('
            COUNT(DISTINCT ol.karyawan_id) as jumlah_karyawan,
            COUNT(DISTINCT ol.lapak_id) as jumlah_lapak,
            COALESCE(SUM(ol.omset_harian), 0) as total_omset,
            COALESCE(SUM(ol.jumlah_porsi), 0) as total_porsi,
            COALESCE(AVG(ol.omset_harian), 0) as rata_rata
        ');
        $this->db->from('omset_lapak ol');
        $this->db->where('ol.tanggal', $tanggal_hari_ini);
        
        $result = $this->db->get()->row();
        
        if (!$result) {
            $result = new stdClass();
            $result->jumlah_karyawan = 0;
            $result->jumlah_lapak = 0;
            $result->total_omset = 0;
            $result->total_porsi = 0;
            $result->rata_rata = 0;
        }
        
        $result->tanggal = $tanggal_hari_ini;
        
        // Check if today is libur massal
        $this->db->where('tanggal', $tanggal_hari_ini);
        $libur = $this->db->get('libur_massal')->row();
        $result->is_libur_massal = $libur ? true : false;
        $result->nama_libur = $libur ? $libur->nama_libur : null;
        
        // Get breakdown per lapak hari ini
        $this->db->select('
            l.kode_lapak,
            l.nama_lapak,
            COALESCE(SUM(ol.omset_harian), 0) as omset,
            COALESCE(SUM(ol.jumlah_porsi), 0) as porsi,
            k.nama_lengkap as nama_karyawan,
            k.status_karyawan
        ');
        $this->db->from('omset_lapak ol');
        $this->db->join('lapak l', 'l.id = ol.lapak_id', 'left');
        $this->db->join('karyawan k', 'k.id = ol.karyawan_id', 'left');
        $this->db->where('ol.tanggal', $tanggal_hari_ini);
        $this->db->group_by('ol.lapak_id');
        $this->db->order_by('omset', 'DESC');
        
        $result->breakdown_lapak = $this->db->get()->result();
        
        return $result;
    }
    
    /**
     * Get Data untuk Chart Omset
     * 
     * @param int $bulan
     * @param int $tahun
     * @param int $karyawan_id (optional)
     * @param int $lapak_id (optional)
     * @return array
     */
    public function get_omset_chart_data($bulan, $tahun, $karyawan_id = null, $lapak_id = null) {
        
        $this->db->select('
            DATE(ol.tanggal) as tanggal,
            COALESCE(SUM(ol.omset_harian), 0) as total_omset,
            COALESCE(SUM(ol.jumlah_porsi), 0) as total_porsi,
            COUNT(DISTINCT ol.karyawan_id) as jumlah_karyawan,
            COALESCE(AVG(ol.omset_harian), 0) as rata_rata
        ');
        $this->db->from('omset_lapak ol');
        $this->db->where('MONTH(ol.tanggal)', $bulan);
        $this->db->where('YEAR(ol.tanggal)', $tahun);
        
        if ($karyawan_id) {
            $this->db->where('ol.karyawan_id', $karyawan_id);
        }
        
        if ($lapak_id) {
            $this->db->where('ol.lapak_id', $lapak_id);
        }
        
        $this->db->group_by('DATE(ol.tanggal)');
        $this->db->order_by('tanggal', 'ASC');
        
        return $this->db->get()->result_array();
    }
    
    /**
     * Get Chart Data per Lapak
     * 
     * @param int $bulan
     * @param int $tahun
     * @return array
     */
    public function get_omset_chart_per_lapak($bulan, $tahun) {
        
        $this->db->select('
            l.kode_lapak,
            l.nama_lapak,
            COALESCE(SUM(ol.omset_harian), 0) as total_omset,
            COALESCE(SUM(ol.jumlah_porsi), 0) as total_porsi
        ');
        $this->db->from('lapak l');
        $this->db->join('omset_lapak ol', 'ol.lapak_id = l.id AND MONTH(ol.tanggal) = ' . $bulan . ' AND YEAR(ol.tanggal) = ' . $tahun, 'left');
        $this->db->where('l.is_active', 1);
        $this->db->group_by('l.id');
        $this->db->order_by('total_omset', 'DESC');
        
        return $this->db->get()->result_array();
    }
    
    // ============================================
    // SECTION 9: RINGKASAN & RIWAYAT
    // ============================================
    
    /**
     * Get Ringkasan Omset per Karyawan
     * 
     * @param int $karyawan_id
     * @param int $bulan
     * @param int $tahun
     * @return object
     */
    public function get_ringkasan_omset_karyawan($karyawan_id, $bulan, $tahun) {
        
        // Get info karyawan dan lapak
        $this->db->select('
            k.id, k.nik, k.nama_lengkap, k.foto, k.status_karyawan, k.jarak_tempuh_km,
            d.uang_bensin_per_km,
            l.id as lapak_id, l.kode_lapak, l.nama_lapak, l.jenis_lokasi, l.kecamatan,
            l.uang_bensin_bulanan as lapak_uang_bensin,
            l.bbm_harian as lapak_bbm_harian,
            l.total_km as lapak_total_km,
            pl.is_primary,
            pl.jenis_penugasan
        ');
        $this->db->from('karyawan k');
        $this->db->join('divisi d', 'd.id = k.divisi_id', 'left');
        $this->db->join('penugasan_lapak pl', 'pl.karyawan_id = k.id AND pl.status = "aktif"', 'left');
        $this->db->join('lapak l', 'l.id = pl.lapak_id', 'left');
        $this->db->where('k.id', $karyawan_id);
        
        $info_karyawan = $this->db->get()->row();
        
        // Get statistik kehadiran
        $this->db->select('
            COUNT(CASE WHEN status = "kerja" THEN 1 END) as total_hari_kerja,
            COUNT(CASE WHEN status = "libur_wajib" THEN 1 END) as total_libur,
            COUNT(CASE WHEN status = "libur_tambahan" THEN 1 END) as total_libur_tambahan,
            COUNT(CASE WHEN status = "izin" AND is_libur_massal = 0 THEN 1 END) as total_izin,
            COUNT(CASE WHEN status = "sakit" AND is_libur_massal = 0 THEN 1 END) as total_sakit,
            COUNT(CASE WHEN status = "alpha" THEN 1 END) as total_alpha,
            COUNT(CASE WHEN is_libur_massal = 1 THEN 1 END) as total_libur_massal,
            COALESCE(SUM(CASE WHEN status = "kerja" THEN omset_harian ELSE 0 END), 0) as total_omset,
            COALESCE(AVG(CASE WHEN status = "kerja" AND omset_harian > 0 THEN omset_harian END), 0) as rata_rata_omset,
            MAX(omset_harian) as omset_tertinggi,
            MIN(CASE WHEN status = "kerja" AND omset_harian > 0 THEN omset_harian END) as omset_terendah,
            COALESCE(SUM(target_penjualan), 0) as total_penjualan_pcs
        ');
        $this->db->from('kehadiran');
        $this->db->where('karyawan_id', $karyawan_id);
        $this->db->where('MONTH(tanggal)', $bulan);
        $this->db->where('YEAR(tanggal)', $tahun);
        
        $result = $this->db->get()->row();
        
        if (!$result) {
            $result = new stdClass();
            $result->total_hari_kerja = 0;
            $result->total_omset = 0;
            $result->rata_rata_omset = 0;
            $result->total_libur_massal = 0;
        }
        
        // Merge info karyawan
        if ($info_karyawan) {
            $result->nik = $info_karyawan->nik;
            $result->nama_lengkap = $info_karyawan->nama_lengkap;
            $result->foto = $info_karyawan->foto;
            $result->status_karyawan = $info_karyawan->status_karyawan;
            $result->lapak_id = $info_karyawan->lapak_id;
            $result->kode_lapak = $info_karyawan->kode_lapak;
            $result->nama_lapak = $info_karyawan->nama_lapak;
            $result->jenis_lokasi = $info_karyawan->jenis_lokasi;
            $result->kecamatan = $info_karyawan->kecamatan;
            $result->is_primary = $info_karyawan->is_primary;
            $result->jenis_penugasan = $info_karyawan->jenis_penugasan;
            
            // Hitung uang bensin bulanan
            // Prioritas: is_primary=1 dapat uang bensin dari lapak
            $result->uang_bensin_bulanan = 0;
            $result->sumber_uang_bensin = 'tidak_ada';
            
            if ($info_karyawan->is_primary == 1 && $info_karyawan->lapak_uang_bensin > 0) {
                $result->uang_bensin_bulanan = (float) $info_karyawan->lapak_uang_bensin;
                $result->sumber_uang_bensin = 'lapak';
                $result->lapak_bbm_harian = $info_karyawan->lapak_bbm_harian;
                $result->lapak_total_km = $info_karyawan->lapak_total_km;
            } elseif ($info_karyawan->jarak_tempuh_km && $info_karyawan->uang_bensin_per_km) {
                $result->uang_bensin_bulanan = $info_karyawan->jarak_tempuh_km * $info_karyawan->uang_bensin_per_km;
                $result->sumber_uang_bensin = 'karyawan';
            }
            
            // FIXED v3.1: Flag untuk karyawan tanpa penugasan
            $result->has_penugasan = !empty($info_karyawan->lapak_id);
        } else {
            $result->uang_bensin_bulanan = 0;
            $result->sumber_uang_bensin = 'tidak_ada';
            $result->has_penugasan = false;
        }
        
        // Get total uang bersih alat dari tabel uang_bersih_alat_lapak
        $result->total_uang_bersih_alat = $this->get_total_uang_bersih_alat_karyawan($karyawan_id, $bulan, $tahun);
        
        // Tambahkan info target
        $target_info = $this->get_bonus_by_omset($result->total_omset);
        $result->target_tercapai = $target_info->found;
        $result->nama_target = $target_info->nama_target;
        $result->estimasi_bonus = $target_info->found ? $target_info->bonus : 0;
        
        // Hitung sisa hari dalam bulan
        $total_hari_bulan = cal_days_in_month(CAL_GREGORIAN, $bulan, $tahun);
        $hari_sudah_lewat = ($bulan == date('n') && $tahun == date('Y')) ? date('j') : $total_hari_bulan;
        $result->sisa_hari = $total_hari_bulan - $hari_sudah_lewat;
        
        // Proyeksi omset akhir bulan
        if ($result->total_hari_kerja > 0) {
            $rata_rata_harian = $result->total_omset / $result->total_hari_kerja;
            $estimasi_hari_kerja_sisa = $result->sisa_hari * 0.8; // Asumsi 80% adalah hari kerja
            $result->proyeksi_omset = $result->total_omset + ($estimasi_hari_kerja_sisa * $rata_rata_harian);
            
            // Proyeksi bonus
            $proyeksi_target = $this->get_bonus_by_omset($result->proyeksi_omset);
            $result->proyeksi_bonus = $proyeksi_target->found ? $proyeksi_target->bonus : 0;
            $result->proyeksi_nama_target = $proyeksi_target->nama_target;
        } else {
            $result->proyeksi_omset = 0;
            $result->proyeksi_bonus = 0;
            $result->proyeksi_nama_target = 'Tidak ada target';
        }
        
        return $result;
    }
    
    /**
     * Get Riwayat Bonus Karyawan
     * 
     * @param int $karyawan_id
     * @param int $limit
     * @return array
     */
    public function get_riwayat_bonus_karyawan($karyawan_id, $limit = 6) {
        
        $this->db->select('
            bb.*,
            tb.nama_target as target_nama
        ');
        $this->db->from($this->table . ' bb');
        $this->db->join('target_bonus tb', 'bb.target_bonus_id = tb.id', 'left');
        $this->db->where('bb.karyawan_id', $karyawan_id);
        $this->db->order_by('bb.tahun', 'DESC');
        $this->db->order_by('bb.bulan', 'DESC');
        $this->db->limit($limit);
        
        return $this->db->get()->result();
    }
    
    /**
     * Get Riwayat Omset per Karyawan (beberapa bulan terakhir)
     * 
     * @param int $karyawan_id
     * @param int $limit
     * @return array
     */
    public function get_riwayat_omset_karyawan($karyawan_id, $limit = 6) {
        
        $this->db->select('
            MONTH(tanggal) as bulan,
            YEAR(tanggal) as tahun,
            COUNT(CASE WHEN status = "kerja" THEN 1 END) as total_hari_kerja,
            COUNT(CASE WHEN is_libur_massal = 1 THEN 1 END) as total_libur_massal,
            COALESCE(SUM(CASE WHEN status = "kerja" THEN omset_harian ELSE 0 END), 0) as total_omset,
            COALESCE(AVG(CASE WHEN status = "kerja" AND omset_harian > 0 THEN omset_harian END), 0) as rata_rata_omset
        ');
        $this->db->from('kehadiran');
        $this->db->where('karyawan_id', $karyawan_id);
        $this->db->group_by('YEAR(tanggal), MONTH(tanggal)');
        $this->db->order_by('tahun', 'DESC');
        $this->db->order_by('bulan', 'DESC');
        $this->db->limit($limit);
        
        $result = $this->db->get()->result();
        
        // Tambahkan info bonus untuk setiap bulan
        foreach ($result as &$row) {
            $target_info = $this->get_bonus_by_omset($row->total_omset);
            $row->target_tercapai = $target_info->found;
            $row->nama_target = $target_info->nama_target;
            $row->bonus = $target_info->found ? $target_info->bonus : 0;
        }
        
        return $result;
    }
    
    /**
     * Get Summary Bonus per Bulan (untuk grafik)
     * 
     * @param int $tahun
     * @return array
     */
    public function get_summary_bonus_per_bulan($tahun) {
        
        $this->db->select('
            bulan,
            COUNT(*) as total_karyawan,
            SUM(bonus_amount) as total_bonus,
            SUM(total_omset_bulanan) as total_omset,
            SUM(CASE WHEN target_tercapai = 1 THEN 1 ELSE 0 END) as dapat_bonus
        ');
        $this->db->where('tahun', $tahun);
        $this->db->group_by('bulan');
        $this->db->order_by('bulan', 'ASC');
        
        return $this->db->get($this->table)->result();
    }
    
    // ============================================
    // SECTION 10: RANKING & TOP PERFORMER
    // ============================================
    
    /**
     * Get Top Performer (Karyawan dengan omset tertinggi)
     * 
     * @param int $bulan
     * @param int $tahun
     * @param int $limit
     * @return array
     */
    public function get_top_performer($bulan, $tahun, $limit = 5) {
        
        $this->db->select('
            bb.*,
            k.nik,
            k.nama_lengkap as nama_karyawan,
            k.foto as foto_karyawan,
            k.status_karyawan,
            l.kode_lapak,
            l.nama_lapak,
            pl.is_primary,
            pl.jenis_penugasan
        ');
        $this->db->from($this->table . ' bb');
        $this->db->join('karyawan k', 'bb.karyawan_id = k.id', 'left');
        $this->db->join('penugasan_lapak pl', 'pl.karyawan_id = k.id AND pl.status = "aktif"', 'left');
        $this->db->join('lapak l', 'l.id = pl.lapak_id', 'left');
        $this->db->where('bb.bulan', $bulan);
        $this->db->where('bb.tahun', $tahun);
        $this->db->order_by('bb.total_omset_bulanan', 'DESC');
        $this->db->limit($limit);
        
        return $this->db->get()->result();
    }
    
    /**
     * Get Top Lapak (Lapak dengan omset tertinggi)
     * 
     * @param int $bulan
     * @param int $tahun
     * @param int $limit
     * @return array
     */
    public function get_top_lapak($bulan, $tahun, $limit = 5) {
        
        $this->db->select('
            l.id as lapak_id,
            l.kode_lapak,
            l.nama_lapak,
            l.jenis_lokasi,
            l.kecamatan,
            l.uang_bensin_bulanan,
            COALESCE(SUM(ol.omset_harian), 0) as total_omset,
            COALESCE(SUM(ol.jumlah_porsi), 0) as total_porsi,
            COUNT(DISTINCT ol.karyawan_id) as jumlah_karyawan
        ');
        $this->db->from('lapak l');
        $this->db->join('omset_lapak ol', 'ol.lapak_id = l.id AND MONTH(ol.tanggal) = ' . $bulan . ' AND YEAR(ol.tanggal) = ' . $tahun, 'left');
        $this->db->where('l.is_active', 1);
        $this->db->group_by('l.id');
        $this->db->order_by('total_omset', 'DESC');
        $this->db->limit($limit);
        
        return $this->db->get()->result();
    }
    
    /**
     * Get Ranking Karyawan per Lapak
     * 
     * @param int $lapak_id
     * @param int $bulan
     * @param int $tahun
     * @return array
     */
    public function get_ranking_karyawan_lapak($lapak_id, $bulan, $tahun) {
        
        $this->db->select('
            k.id as karyawan_id,
            k.nik,
            k.nama_lengkap,
            k.foto,
            k.status_karyawan,
            pl.is_primary,
            pl.jenis_penugasan,
            COALESCE(SUM(ol.omset_harian), 0) as total_omset,
            COALESCE(SUM(ol.jumlah_porsi), 0) as total_porsi,
            COUNT(ol.id) as total_hari_kerja
        ');
        $this->db->from('omset_lapak ol');
        $this->db->join('karyawan k', 'k.id = ol.karyawan_id', 'left');
        $this->db->join('penugasan_lapak pl', 'pl.karyawan_id = k.id AND pl.lapak_id = ol.lapak_id AND pl.status = "aktif"', 'left');
        $this->db->where('ol.lapak_id', $lapak_id);
        $this->db->where('MONTH(ol.tanggal)', $bulan);
        $this->db->where('YEAR(ol.tanggal)', $tahun);
        $this->db->group_by('ol.karyawan_id');
        $this->db->order_by('total_omset', 'DESC');
        
        $result = $this->db->get()->result();
        
        // Add ranking number
        $rank = 1;
        foreach ($result as &$row) {
            $row->ranking = $rank++;
        }
        
        return $result;
    }
    
    // ============================================
    // SECTION 11: ALERT & WARNING
    // ============================================
    
    /**
     * Get Karyawan dengan Omset Dibawah Target
     * 
     * @param int $bulan
     * @param int $tahun
     * @return array
     */
    public function get_karyawan_dibawah_target($bulan, $tahun) {
        
        $monitoring = $this->get_monitoring_omset($bulan, $tahun, null, null, true);
        $result = array();
        
        foreach ($monitoring as $m) {
            if (!$m->target_tercapai && $m->total_hari_kerja > 0) {
                $result[] = $m;
            }
        }
        
        return $result;
    }
    
    /**
     * Get Lapak dengan Performa Rendah
     * 
     * @param int $bulan
     * @param int $tahun
     * @param int $threshold_persen
     * @return array
     */
    public function get_lapak_performa_rendah($bulan, $tahun, $threshold_persen = 40) {
        
        $monitoring_lapak = $this->get_monitoring_lapak($bulan, $tahun);
        $result = array();
        
        foreach ($monitoring_lapak as $lapak) {
            if ($lapak->persentase_kapasitas < $threshold_persen && $lapak->total_hari_buka > 0) {
                $result[] = $lapak;
            }
        }
        
        return $result;
    }
    
    /**
     * Get Karyawan yang Belum Diproses Bonus-nya
     * FIXED v3.1: Include semua status_karyawan (tetap, kontrak, magang)
     * 
     * @param int $bulan
     * @param int $tahun
     * @return array
     */
    public function get_karyawan_belum_proses($bulan, $tahun) {
        
        $sql = "SELECT k.id, k.nik, k.nama_lengkap, k.status_karyawan, 
                       l.nama_lapak, pl.is_primary, pl.jenis_penugasan
                FROM karyawan k 
                JOIN divisi d ON k.divisi_id = d.id 
                LEFT JOIN penugasan_lapak pl ON pl.karyawan_id = k.id AND pl.status = 'aktif'
                LEFT JOIN lapak l ON l.id = pl.lapak_id
                WHERE d.kode_divisi = 'PNJ' 
                AND k.status = 'aktif'
                AND k.id NOT IN (
                    SELECT karyawan_id FROM bonus_bulanan 
                    WHERE bulan = ? AND tahun = ?
                )
                ORDER BY k.nama_lengkap ASC";
        
        return $this->db->query($sql, array($bulan, $tahun))->result();
    }
    
    /**
     * Get Progress Proses Bonus
     * FIXED v3.1: Menggunakan get_total_karyawan_penjual() untuk akurasi
     * 
     * @param int $bulan
     * @param int $tahun
     * @return object
     */
    public function get_progress_proses($bulan, $tahun) {
        
        // FIXED v3.1: Total karyawan penjual (semua status)
        $total_karyawan = $this->get_total_karyawan_penjual();
        
        // Yang sudah diproses
        $this->db->where('bulan', $bulan);
        $this->db->where('tahun', $tahun);
        $sudah_proses = $this->db->count_all_results($this->table);
        
        $result = new stdClass();
        $result->total_karyawan = $total_karyawan;
        $result->sudah_proses = $sudah_proses;
        $result->belum_proses = $total_karyawan - $sudah_proses;
        $result->persentase = $total_karyawan > 0 ? round(($sudah_proses / $total_karyawan) * 100, 1) : 0;
        
        // FIXED v3.1: Breakdown per status
        $result->breakdown = array(
            'tetap' => array(
                'total' => $this->get_total_karyawan_penjual('tetap'),
                'diproses' => $this->count_bonus_by_status_karyawan($bulan, $tahun, 'tetap')
            ),
            'kontrak' => array(
                'total' => $this->get_total_karyawan_penjual('kontrak'),
                'diproses' => $this->count_bonus_by_status_karyawan($bulan, $tahun, 'kontrak')
            ),
            'magang' => array(
                'total' => $this->get_total_karyawan_penjual('magang'),
                'diproses' => $this->count_bonus_by_status_karyawan($bulan, $tahun, 'magang')
            )
        );
        
        return $result;
    }
    
    /**
     * Count Bonus yang sudah diproses by Status Karyawan
     * NEW METHOD v3.1
     * 
     * @param int $bulan
     * @param int $tahun
     * @param string $status_karyawan
     * @return int
     */
    public function count_bonus_by_status_karyawan($bulan, $tahun, $status_karyawan) {
        
        $this->db->from($this->table . ' bb');
        $this->db->join('karyawan k', 'k.id = bb.karyawan_id', 'inner');
        $this->db->where('bb.bulan', $bulan);
        $this->db->where('bb.tahun', $tahun);
        $this->db->where('k.status_karyawan', $status_karyawan);
        
        return $this->db->count_all_results();
    }
    
    // ============================================
    // SECTION 12: PERBANDINGAN & ANALISIS
    // ============================================
    
    /**
     * Get Perbandingan Omset Bulan Ini vs Bulan Lalu
     * 
     * @return object
     */
    public function get_perbandingan_bulan() {
        
        $bulan_ini = date('n');
        $tahun_ini = date('Y');
        
        // Bulan lalu
        $bulan_lalu = $bulan_ini - 1;
        $tahun_lalu = $tahun_ini;
        if ($bulan_lalu < 1) {
            $bulan_lalu = 12;
            $tahun_lalu = $tahun_ini - 1;
        }
        
        // Stats bulan ini
        $stats_ini = $this->get_statistik_monitoring($bulan_ini, $tahun_ini);
        
        // Stats bulan lalu
        $stats_lalu = $this->get_statistik_monitoring($bulan_lalu, $tahun_lalu);
        
        $result = new stdClass();
        $result->bulan_ini = $stats_ini;
        $result->bulan_lalu = $stats_lalu;
        
        // Hitung perubahan omset
        if ($stats_lalu->total_omset > 0) {
            $result->perubahan_omset = round((($stats_ini->total_omset - $stats_lalu->total_omset) / $stats_lalu->total_omset) * 100, 1);
        } else {
            $result->perubahan_omset = $stats_ini->total_omset > 0 ? 100 : 0;
        }
        
        $result->selisih_omset = $stats_ini->total_omset - $stats_lalu->total_omset;
        
        // Perbandingan per lapak
        $result->perbandingan_lapak = $this->get_perbandingan_lapak_bulanan($bulan_ini, $tahun_ini, $bulan_lalu, $tahun_lalu);
        
        return $result;
    }
    
    /**
     * Get Perbandingan Omset per Lapak antar Bulan
     * 
     * @param int $bulan1
     * @param int $tahun1
     * @param int $bulan2
     * @param int $tahun2
     * @return array
     */
    public function get_perbandingan_lapak_bulanan($bulan1, $tahun1, $bulan2, $tahun2) {
        
        $sql = "SELECT 
                    l.id as lapak_id,
                    l.kode_lapak,
                    l.nama_lapak,
                    l.kecamatan,
                    COALESCE(SUM(CASE WHEN MONTH(ol.tanggal) = ? AND YEAR(ol.tanggal) = ? THEN ol.omset_harian ELSE 0 END), 0) as omset_bulan1,
                    COALESCE(SUM(CASE WHEN MONTH(ol.tanggal) = ? AND YEAR(ol.tanggal) = ? THEN ol.omset_harian ELSE 0 END), 0) as omset_bulan2
                FROM lapak l
                LEFT JOIN omset_lapak ol ON ol.lapak_id = l.id
                WHERE l.is_active = 1
                GROUP BY l.id
                ORDER BY omset_bulan1 DESC";
        
        $result = $this->db->query($sql, array($bulan1, $tahun1, $bulan2, $tahun2))->result();
        
        foreach ($result as &$row) {
            if ($row->omset_bulan2 > 0) {
                $row->perubahan = round((($row->omset_bulan1 - $row->omset_bulan2) / $row->omset_bulan2) * 100, 1);
            } else {
                $row->perubahan = $row->omset_bulan1 > 0 ? 100 : 0;
            }
            $row->selisih = $row->omset_bulan1 - $row->omset_bulan2;
        }
        
        return $result;
    }
    
    // ============================================
    // SECTION 13: UTILITY FUNCTIONS
    // ============================================
    
    /**
     * Cek apakah ada bonus PAID pada periode tertentu
     * 
     * @param int $bulan
     * @param int $tahun
     * @return bool
     */
    public function has_paid_bonus_periode($bulan, $tahun) {
        
        $this->db->where('bulan', $bulan);
        $this->db->where('tahun', $tahun);
        $this->db->where('status_pembayaran', 'paid');
        
        return $this->db->count_all_results($this->table) > 0;
    }
    
    /**
     * Delete semua bonus pada periode tertentu (kecuali yang paid)
     * 
     * @param int $bulan
     * @param int $tahun
     * @return bool
     */
    public function delete_bonus_periode($bulan, $tahun) {
        
        $this->db->where('bulan', $bulan);
        $this->db->where('tahun', $tahun);
        $this->db->where('status_pembayaran !=', 'paid');
        
        return $this->db->delete($this->table);
    }
    
    /**
     * Update Status Bonus Batch
     * 
     * @param array $ids
     * @param string $status
     * @return bool
     */
    public function update_status_batch($ids, $status) {
        
        $data = array(
            'status_pembayaran' => $status,
            'updated_at' => date('Y-m-d H:i:s')
        );
        
        if ($status == 'paid') {
            $data['tanggal_dibayar'] = date('Y-m-d');
        }
        
        $this->db->where_in('id', $ids);
        return $this->db->update($this->table, $data);
    }
    
    /**
     * Get Nama Bulan Indonesia
     * 
     * @param int $bulan
     * @return string
     */
    public function get_nama_bulan($bulan) {
        
        $nama_bulan = array(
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
        
        return isset($nama_bulan[$bulan]) ? $nama_bulan[$bulan] : '';
    }
    
    /**
     * Get Status Karyawan List
     * 
     * @return array
     */
    public function get_status_karyawan_list() {
        
        return array(
            'tetap' => 'Karyawan Tetap',
            'kontrak' => 'Karyawan Kontrak',
            'magang' => 'Karyawan Magang'
        );
    }
    
    /**
     * Get Jenis Penugasan List
     * 
     * @return array
     */
    public function get_jenis_penugasan_list() {
        
        return array(
            'tetap' => 'Tetap (Karyawan Utama)',
            'magang' => 'Magang (Training)',
            'rotasi' => 'Rotasi (Pindahan)',
            'backup' => 'Backup (Pengganti)'
        );
    }
}

/* End of file Bonus_bulanan_model.php */
/* Location: ./application/models/Bonus_bulanan_model.php */