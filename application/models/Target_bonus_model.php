<?php
// ============================================
// FILE: application/models/Target_bonus_model.php
// Model untuk Manajemen Target Bonus - INTEGRASI LAPAK
// ============================================
// 
// VERSION: 3.1 (Fixed - December 2025)
// 
// CHANGELOG v3.1 (PERBAIKAN):
// - FIXED: get_statistik_pencapaian_per_jenis_penugasan() untuk handle karyawan tanpa penugasan
// - ADDED: get_karyawan_magang_lapak() untuk konsistensi dengan Bonus_bulanan_model
// - ADDED: get_karyawan_non_primary_lapak() untuk pendamping/magang
// - IMPROVED: NULL handling di semua statistical methods
// - UPDATED: get_karyawan_lapak_dengan_omset() dengan better status_karyawan handling
// - ADDED: get_total_karyawan_per_status_lapak() untuk breakdown
// 
// CHANGELOG v3.0:
// - ADDED: penugasan_lapak.is_primary support throughout
// - ADDED: penugasan_lapak.jenis_penugasan ENUM handling
// - ADDED: Lapak fuel columns (km_awal, km_akhir, total_km, etc.)
// - ADDED: lapak.uang_bensin_bulanan (GENERATED) support
// - ADDED: get_lapak_fuel_info() method
// - ADDED: get_primary_karyawan_lapak() method
// - ADDED: get_statistik_bensin_lapak() method
// - UPDATED: get_lapak_karyawan() with fuel columns and is_primary
// - UPDATED: get_statistik_omset_per_lapak() with fuel data
// - UPDATED: get_karyawan_lapak_dengan_omset() with is_primary
// - UPDATED: get_ranking_lapak() with fuel info
// - ADDED: get_jenis_penugasan_list() for ENUM dropdown
// 
// CHANGELOG v2.0:
// - ADDED: status_karyawan (tetap/kontrak/magang) support
// - ADDED: is_libur_massal handling in work day calculations
// - ADDED: Integration with uang_bersih_alat_lapak table
// - ADDED: jarak_tempuh_km and uang_bensin_per_km support
// - ADDED: Statistics per status_karyawan
// - UPDATED: All kehadiran queries to handle is_libur_massal
// - ENHANCED: Lapak integration methods
// 
// INTEGRASI:
// 1. Integrasi dengan tabel omset_lapak
// 2. Integrasi dengan tabel penugasan_lapak (is_primary, jenis_penugasan)
// 3. Target bonus dengan statistik per status karyawan
// 4. Perhitungan omset dari lapak
// 5. Handling NULL values yang lebih baik
// 6. Lapak fuel columns (GENERATED) integration
// 
// ============================================

defined('BASEPATH') OR exit('No direct script access allowed');

class Target_bonus_model extends CI_Model {

    private $table = 'target_bonus';

    public function __construct()
    {
        parent::__construct();
    }

    // ============================================
    // SECTION 1: BASIC CRUD OPERATIONS
    // ============================================

    /**
     * Ambil semua data target bonus
     * 
     * @param bool $active_only Hanya yang aktif
     * @return array
     */
    public function get_all($active_only = false)
    {
        if ($active_only) {
            $this->db->where('is_active', 1);
        }
        
        $this->db->order_by('omset_min', 'ASC');
        return $this->db->get($this->table)->result();
    }

    /**
     * Ambil data target bonus yang aktif saja
     * Alias untuk get_all(true)
     * 
     * @return array
     */
    public function get_active()
    {
        return $this->get_all(true);
    }
    
    /**
     * Alias untuk get_active() - compatibility dengan Bonus_bulanan
     * 
     * @return array
     */
    public function get_all_active()
    {
        return $this->get_all(true);
    }

    /**
     * Ambil data berdasarkan ID
     * 
     * @param int $id
     * @return object|null
     */
    public function get_by_id($id)
    {
        return $this->db->get_where($this->table, ['id' => $id])->row();
    }

    /**
     * Insert data baru
     * 
     * @param array $data
     * @return int|bool Insert ID atau false
     */
    public function insert($data)
    {
        $data['created_at'] = date('Y-m-d H:i:s');
        
        if ($this->db->insert($this->table, $data)) {
            return $this->db->insert_id();
        }
        return false;
    }

    /**
     * Update data
     * 
     * @param int $id
     * @param array $data
     * @return bool
     */
    public function update($id, $data)
    {
        $data['updated_at'] = date('Y-m-d H:i:s');
        
        $this->db->where('id', $id);
        return $this->db->update($this->table, $data);
    }

    /**
     * Hapus data
     * 
     * @param int $id
     * @return bool
     */
    public function delete($id)
    {
        return $this->db->delete($this->table, ['id' => $id]);
    }

    /**
     * Toggle Status Target Bonus (aktif/nonaktif)
     * 
     * @param int $id
     * @return bool
     */
    public function toggle_status($id)
    {
        $target = $this->get_by_id($id);
        
        if (!$target) {
            return false;
        }
        
        $new_status = $target->is_active ? 0 : 1;
        
        return $this->update($id, ['is_active' => $new_status]);
    }

    // ============================================
    // SECTION 2: BONUS CALCULATION METHODS
    // ============================================

    /**
     * Get Target Bonus berdasarkan Omset
     * Mencari target bonus yang sesuai dengan omset tertentu
     * 
     * @param float $omset Total omset bulanan
     * @return object Object dengan property 'found' untuk cek keberhasilan
     */
    public function get_by_omset($omset)
    {
        $omset = floatval($omset);
        
        $this->db->where('is_active', 1);
        $this->db->where('omset_min <=', $omset);
        $this->db->group_start();
            $this->db->where('omset_max >=', $omset);
            $this->db->or_where('omset_max IS NULL', null, false);
        $this->db->group_end();
        $this->db->order_by('omset_min', 'DESC');
        $this->db->limit(1);
        
        $result = $this->db->get($this->table)->row();
        
        if ($result) {
            $result->found = true;
            return $result;
        }
        
        // Return default object jika tidak ditemukan
        $default = new stdClass();
        $default->id = null;
        $default->nama_target = 'Tidak ada target';
        $default->bonus = 0;
        $default->target_harian = 0;
        $default->omset_min = 0;
        $default->omset_max = null;
        $default->found = false;
        
        return $default;
    }

    /**
     * Hitung bonus berdasarkan TOTAL OMSET BULANAN
     * Return sebagai array (untuk compatibility)
     * 
     * @param float $omset_bulanan Total omset yang dihasilkan dalam 1 bulan
     * @return array Data bonus yang sesuai dengan omset bulanan
     */
    public function get_bonus_by_omset($omset_bulanan)
    {
        $result = $this->get_by_omset($omset_bulanan);
        
        return [
            'id' => $result->id,
            'nama_target' => $result->nama_target,
            'bonus' => floatval($result->bonus),
            'target_harian' => isset($result->target_harian) ? intval($result->target_harian) : 0,
            'omset_min' => isset($result->omset_min) ? floatval($result->omset_min) : 0,
            'omset_max' => isset($result->omset_max) ? floatval($result->omset_max) : null,
            'found' => $result->found
        ];
    }

    /**
     * Hitung total omset karyawan dalam periode bulan tertentu
     * INTEGRASI LAPAK: Prioritas dari omset_lapak, fallback ke kehadiran
     * 
     * @param int $karyawan_id ID karyawan
     * @param int $bulan Bulan (1-12)
     * @param int $tahun Tahun (misal: 2024)
     * @return float Total omset bulanan
     */
    public function get_total_omset_bulanan($karyawan_id, $bulan, $tahun)
    {
        // Prioritas 1: Ambil dari tabel omset_lapak
        $this->db->select_sum('omset_harian', 'total_omset');
        $this->db->where('karyawan_id', $karyawan_id);
        $this->db->where('MONTH(tanggal)', $bulan);
        $this->db->where('YEAR(tanggal)', $tahun);
        
        $result = $this->db->get('omset_lapak')->row();
        
        if ($result && $result->total_omset > 0) {
            return floatval($result->total_omset);
        }
        
        // Fallback: Ambil dari tabel kehadiran
        $this->db->select_sum('omset_harian', 'total_omset');
        $this->db->where('karyawan_id', $karyawan_id);
        $this->db->where('MONTH(tanggal)', $bulan);
        $this->db->where('YEAR(tanggal)', $tahun);
        $this->db->where('status', 'kerja');
        
        $result = $this->db->get('kehadiran')->row();
        
        return $result && $result->total_omset ? floatval($result->total_omset) : 0;
    }

    /**
     * Hitung bonus bulanan karyawan berdasarkan total omset
     * UPDATED v3.1: Added status_karyawan handling
     * 
     * @param int $karyawan_id ID karyawan
     * @param int $bulan Bulan (1-12)
     * @param int $tahun Tahun
     * @return array Data bonus bulanan
     */
    public function calculate_monthly_bonus($karyawan_id, $bulan, $tahun)
    {
        // Hitung total omset bulanan karyawan
        $total_omset_bulanan = $this->get_total_omset_bulanan($karyawan_id, $bulan, $tahun);
        
        // Cari target bonus yang sesuai
        $bonus_data = $this->get_bonus_by_omset($total_omset_bulanan);
        
        // Get info lapak karyawan (includes is_primary and fuel)
        $lapak_info = $this->get_lapak_karyawan($karyawan_id);
        
        // Get info karyawan
        $karyawan_info = $this->get_karyawan_info($karyawan_id);
        
        return [
            'karyawan_id' => $karyawan_id,
            'bulan' => $bulan,
            'tahun' => $tahun,
            'total_omset_bulanan' => $total_omset_bulanan,
            'target_tercapai' => $bonus_data['found'],
            'nama_target' => $bonus_data['nama_target'],
            'bonus_bulanan' => $bonus_data['bonus'],
            'target_harian_pcs' => $bonus_data['target_harian'],
            'target_bonus_id' => $bonus_data['id'],
            'lapak_id' => $lapak_info ? $lapak_info->lapak_id : null,
            'nama_lapak' => $lapak_info ? $lapak_info->nama_lapak : null,
            'status_karyawan' => $karyawan_info ? $karyawan_info->status_karyawan : null,
            // v3: is_primary and fuel info
            'is_primary' => $lapak_info ? $lapak_info->is_primary : null,
            'jenis_penugasan' => $lapak_info ? $lapak_info->jenis_penugasan : null,
            'lapak_uang_bensin' => $lapak_info ? $lapak_info->lapak_uang_bensin : 0
        ];
    }
    
    /**
     * Get info karyawan
     * UPDATED v3.1: Added more fields for magang handling
     * 
     * @param int $karyawan_id
     * @return object|null
     */
    public function get_karyawan_info($karyawan_id)
    {
        $this->db->select('
            k.id, 
            k.nik, 
            k.nama_lengkap, 
            k.status_karyawan, 
            k.status,
            k.jarak_tempuh_km, 
            k.gaji_pokok_override,
            k.tanggal_masuk,
            d.kode_divisi,
            d.nama_divisi,
            d.uang_bensin_per_km
        ');
        $this->db->from('karyawan k');
        $this->db->join('divisi d', 'd.id = k.divisi_id', 'left');
        $this->db->where('k.id', $karyawan_id);
        
        return $this->db->get()->row();
    }

    // ============================================
    // SECTION 3: INTEGRASI LAPAK
    // ============================================

    /**
     * Get Lapak Karyawan (penugasan aktif)
     * UPDATED v3.1: Added better NULL handling
     * 
     * @param int $karyawan_id
     * @return object|null
     */
    public function get_lapak_karyawan($karyawan_id)
    {
        $this->db->select('
            pl.lapak_id,
            pl.jenis_penugasan,
            pl.is_primary,
            pl.tanggal_mulai,
            pl.status as status_penugasan,
            l.kode_lapak,
            l.nama_lapak,
            l.alamat,
            l.kecamatan,
            l.jenis_lokasi,
            l.kapasitas_jualan,
            COALESCE(l.km_awal, 0) as lapak_km_awal,
            COALESCE(l.km_akhir, 0) as lapak_km_akhir,
            COALESCE(l.total_km, 0) as lapak_total_km,
            COALESCE(l.km_per_liter, 45) as lapak_km_per_liter,
            COALESCE(l.harga_bensin_per_liter, 10000) as lapak_harga_bensin,
            COALESCE(l.bbm_keluar_harian, 0) as lapak_bbm_keluar_harian,
            COALESCE(l.bbm_harian, 0) as lapak_bbm_harian,
            COALESCE(l.uang_bensin_bulanan, 0) as lapak_uang_bensin
        ');
        $this->db->from('penugasan_lapak pl');
        $this->db->join('lapak l', 'l.id = pl.lapak_id', 'left');
        $this->db->where('pl.karyawan_id', $karyawan_id);
        $this->db->where('pl.status', 'aktif');
        
        return $this->db->get()->row();
    }
    
    /**
     * Get Lapak Fuel Info
     * NEW METHOD v3: Get fuel information from lapak (GENERATED columns)
     * 
     * @param int $lapak_id
     * @return object|null
     */
    public function get_lapak_fuel_info($lapak_id)
    {
        $this->db->select('
            id,
            kode_lapak,
            nama_lapak,
            COALESCE(km_awal, 0) as km_awal,
            COALESCE(km_akhir, 0) as km_akhir,
            COALESCE(total_km, 0) as total_km,
            COALESCE(km_per_liter, 45) as km_per_liter,
            COALESCE(harga_bensin_per_liter, 10000) as harga_bensin_per_liter,
            COALESCE(bbm_keluar_harian, 0) as bbm_keluar_harian,
            COALESCE(bbm_harian, 0) as bbm_harian,
            COALESCE(uang_bensin_bulanan, 0) as uang_bensin_bulanan
        ');
        $this->db->where('id', $lapak_id);
        
        return $this->db->get('lapak')->row();
    }
    
    /**
     * Get Primary Karyawan at Lapak
     * NEW METHOD v3: Get the primary (is_primary=1) employee at a lapak
     * 
     * @param int $lapak_id
     * @return object|null
     */
    public function get_primary_karyawan_lapak($lapak_id)
    {
        $this->db->select('
            k.id as karyawan_id,
            k.nik,
            k.nama_lengkap,
            k.status_karyawan,
            pl.jenis_penugasan,
            pl.tanggal_mulai
        ');
        $this->db->from('penugasan_lapak pl');
        $this->db->join('karyawan k', 'k.id = pl.karyawan_id', 'left');
        $this->db->where('pl.lapak_id', $lapak_id);
        $this->db->where('pl.status', 'aktif');
        $this->db->where('pl.is_primary', 1);
        $this->db->where('k.status', 'aktif');
        
        return $this->db->get()->row();
    }
    
    /**
     * Get Karyawan Magang di Lapak
     * NEW METHOD v3.1: Get non-primary (magang/pendamping) employees at a lapak
     * Konsistensi dengan Bonus_bulanan_model
     * 
     * @param int $lapak_id
     * @return array
     */
    public function get_karyawan_magang_lapak($lapak_id)
    {
        $this->db->select('
            k.id as karyawan_id,
            k.nik,
            k.nama_lengkap,
            k.foto,
            k.no_hp,
            k.status_karyawan,
            pl.jenis_penugasan,
            pl.tanggal_mulai,
            pl.is_primary
        ');
        $this->db->from('penugasan_lapak pl');
        $this->db->join('karyawan k', 'k.id = pl.karyawan_id', 'left');
        $this->db->where('pl.lapak_id', $lapak_id);
        $this->db->where('pl.status', 'aktif');
        $this->db->where('pl.is_primary', 0); // Non-primary (magang/pendamping)
        $this->db->where('k.status', 'aktif');
        $this->db->order_by('k.nama_lengkap', 'ASC');
        
        return $this->db->get()->result();
    }
    
    /**
     * Get Karyawan Non-Primary di Lapak (alias untuk get_karyawan_magang_lapak)
     * NEW METHOD v3.1
     * 
     * @param int $lapak_id
     * @return array
     */
    public function get_karyawan_non_primary_lapak($lapak_id)
    {
        return $this->get_karyawan_magang_lapak($lapak_id);
    }
    
    /**
     * Get Total Karyawan per Status di Lapak
     * NEW METHOD v3.1
     * 
     * @param int $lapak_id
     * @return object
     */
    public function get_total_karyawan_per_status_lapak($lapak_id)
    {
        $result = new stdClass();
        $result->total = 0;
        $result->primary = 0;
        $result->non_primary = 0;
        $result->tetap = 0;
        $result->kontrak = 0;
        $result->magang = 0;
        
        $this->db->select('
            COUNT(*) as total,
            SUM(CASE WHEN pl.is_primary = 1 THEN 1 ELSE 0 END) as primary_count,
            SUM(CASE WHEN pl.is_primary = 0 THEN 1 ELSE 0 END) as non_primary_count,
            SUM(CASE WHEN k.status_karyawan = "tetap" THEN 1 ELSE 0 END) as tetap_count,
            SUM(CASE WHEN k.status_karyawan = "kontrak" THEN 1 ELSE 0 END) as kontrak_count,
            SUM(CASE WHEN k.status_karyawan = "magang" THEN 1 ELSE 0 END) as magang_count
        ');
        $this->db->from('penugasan_lapak pl');
        $this->db->join('karyawan k', 'k.id = pl.karyawan_id', 'left');
        $this->db->where('pl.lapak_id', $lapak_id);
        $this->db->where('pl.status', 'aktif');
        $this->db->where('k.status', 'aktif');
        
        $row = $this->db->get()->row();
        
        if ($row) {
            $result->total = (int) ($row->total ?? 0);
            $result->primary = (int) ($row->primary_count ?? 0);
            $result->non_primary = (int) ($row->non_primary_count ?? 0);
            $result->tetap = (int) ($row->tetap_count ?? 0);
            $result->kontrak = (int) ($row->kontrak_count ?? 0);
            $result->magang = (int) ($row->magang_count ?? 0);
        }
        
        return $result;
    }

    /**
     * Get Total Omset per Lapak
     * 
     * @param int $lapak_id
     * @param int $bulan
     * @param int $tahun
     * @return float
     */
    public function get_total_omset_lapak($lapak_id, $bulan, $tahun)
    {
        $this->db->select_sum('omset_harian', 'total_omset');
        $this->db->where('lapak_id', $lapak_id);
        $this->db->where('MONTH(tanggal)', $bulan);
        $this->db->where('YEAR(tanggal)', $tahun);
        
        $result = $this->db->get('omset_lapak')->row();
        
        return $result && $result->total_omset ? floatval($result->total_omset) : 0;
    }

    /**
     * Get Omset Harian Karyawan di Lapak
     * UPDATED v3.1: Added is_libur_massal info
     * 
     * @param int $karyawan_id
     * @param int $lapak_id
     * @param int $bulan
     * @param int $tahun
     * @return array
     */
    public function get_omset_harian_karyawan_lapak($karyawan_id, $lapak_id, $bulan, $tahun)
    {
        $this->db->select('
            ol.tanggal,
            ol.omset_harian,
            ol.jumlah_porsi,
            l.nama_lapak,
            (SELECT lm.nama_libur FROM libur_massal lm WHERE lm.tanggal = ol.tanggal LIMIT 1) as nama_libur_massal
        ');
        $this->db->from('omset_lapak ol');
        $this->db->join('lapak l', 'l.id = ol.lapak_id', 'left');
        $this->db->where('ol.karyawan_id', $karyawan_id);
        $this->db->where('ol.lapak_id', $lapak_id);
        $this->db->where('MONTH(ol.tanggal)', $bulan);
        $this->db->where('YEAR(ol.tanggal)', $tahun);
        $this->db->order_by('ol.tanggal', 'ASC');
        
        return $this->db->get()->result();
    }

    /**
     * Get Statistik Omset per Lapak
     * UPDATED v3.1: Added better NULL handling and karyawan count per status
     * 
     * @param int $bulan
     * @param int $tahun
     * @return array
     */
    public function get_statistik_omset_per_lapak($bulan, $tahun)
    {
        $this->db->select('
            l.id as lapak_id,
            l.kode_lapak,
            l.nama_lapak,
            l.kecamatan,
            l.jenis_lokasi,
            l.kapasitas_jualan,
            COALESCE(l.km_awal, 0) as km_awal,
            COALESCE(l.km_akhir, 0) as km_akhir,
            COALESCE(l.total_km, 0) as total_km,
            COALESCE(l.km_per_liter, 45) as km_per_liter,
            COALESCE(l.harga_bensin_per_liter, 10000) as harga_bensin_per_liter,
            COALESCE(l.bbm_harian, 0) as bbm_harian,
            COALESCE(l.uang_bensin_bulanan, 0) as uang_bensin_bulanan,
            COUNT(DISTINCT ol.karyawan_id) as jumlah_karyawan,
            COUNT(DISTINCT ol.tanggal) as total_hari_buka,
            COALESCE(SUM(ol.omset_harian), 0) as total_omset,
            COALESCE(SUM(ol.jumlah_porsi), 0) as total_porsi,
            COALESCE(AVG(ol.omset_harian), 0) as rata_rata_omset
        ');
        $this->db->from('lapak l');
        $this->db->join('omset_lapak ol', 'ol.lapak_id = l.id AND MONTH(ol.tanggal) = ' . $bulan . ' AND YEAR(ol.tanggal) = ' . $tahun, 'left');
        $this->db->where('l.is_active', 1);
        $this->db->group_by('l.id');
        $this->db->order_by('total_omset', 'DESC');
        
        $result = $this->db->get()->result();
        
        // Tambahkan info target tercapai per lapak dan uang bersih alat
        foreach ($result as &$row) {
            $target = $this->get_by_omset($row->total_omset);
            $row->target_tercapai = $target->found;
            $row->nama_target = $target->nama_target;
            $row->bonus_estimasi = $target->found ? $target->bonus : 0;
            
            // Persentase kapasitas
            if ($row->kapasitas_jualan > 0 && $row->total_hari_buka > 0) {
                $avg_porsi = $row->total_porsi / $row->total_hari_buka;
                $row->persentase_kapasitas = round(($avg_porsi / $row->kapasitas_jualan) * 100, 1);
            } else {
                $row->persentase_kapasitas = 0;
            }
            
            // Get uang bersih alat
            $row->total_uang_bersih_alat = $this->get_total_uang_bersih_alat_lapak($row->lapak_id, $bulan, $tahun);
            
            // Get breakdown per status_karyawan
            $row->breakdown_status = $this->get_breakdown_status_karyawan_lapak($row->lapak_id, $bulan, $tahun);
            
            // Get primary karyawan info
            $primary = $this->get_primary_karyawan_lapak($row->lapak_id);
            $row->karyawan_primary = $primary;
            $row->nik_pj = $primary ? $primary->nik : null;
            $row->nama_pj = $primary ? $primary->nama_lengkap : null;
            
            // NEW v3.1: Get karyawan count per status
            $row->karyawan_per_status = $this->get_total_karyawan_per_status_lapak($row->lapak_id);
        }
        
        return $result;
    }
    
    /**
     * Get Statistik Bensin per Lapak
     * UPDATED v3.1: Added better NULL handling
     * 
     * @return array
     */
    public function get_statistik_bensin_lapak()
    {
        $this->db->select('
            l.id as lapak_id,
            l.kode_lapak,
            l.nama_lapak,
            l.kecamatan,
            COALESCE(l.km_awal, 0) as km_awal,
            COALESCE(l.km_akhir, 0) as km_akhir,
            COALESCE(l.total_km, 0) as total_km,
            COALESCE(l.km_per_liter, 45) as km_per_liter,
            COALESCE(l.harga_bensin_per_liter, 10000) as harga_bensin_per_liter,
            COALESCE(l.bbm_keluar_harian, 0) as bbm_keluar_harian,
            COALESCE(l.bbm_harian, 0) as bbm_harian,
            COALESCE(l.uang_bensin_bulanan, 0) as uang_bensin_bulanan
        ');
        $this->db->from('lapak l');
        $this->db->where('l.is_active', 1);
        $this->db->order_by('l.nama_lapak', 'ASC');
        
        $result = $this->db->get()->result();
        
        // Add primary karyawan info for each lapak
        foreach ($result as &$row) {
            $primary = $this->get_primary_karyawan_lapak($row->lapak_id);
            $row->nik_pj = $primary ? $primary->nik : null;
            $row->nama_pj = $primary ? $primary->nama_lengkap : null;
        }
        
        return $result;
    }
    
    /**
     * Get Total Uang Bersih Alat per Lapak
     * 
     * @param int $lapak_id
     * @param int $bulan
     * @param int $tahun
     * @return float
     */
    public function get_total_uang_bersih_alat_lapak($lapak_id, $bulan, $tahun)
    {
        // Check if table exists
        if (!$this->db->table_exists('uang_bersih_alat_lapak')) {
            return 0;
        }
        
        $this->db->select('COALESCE(SUM(jumlah), 0) as total');
        $this->db->where('lapak_id', $lapak_id);
        $this->db->where('bulan', $bulan);
        $this->db->where('tahun', $tahun);
        
        $result = $this->db->get('uang_bersih_alat_lapak')->row();
        
        return $result ? floatval($result->total) : 0;
    }
    
    /**
     * Get Breakdown Status Karyawan per Lapak
     * UPDATED v3.1: Better handling for karyawan tanpa penugasan aktif
     * 
     * @param int $lapak_id
     * @param int $bulan
     * @param int $tahun
     * @return array
     */
    public function get_breakdown_status_karyawan_lapak($lapak_id, $bulan, $tahun)
    {
        $this->db->select('
            COALESCE(k.status_karyawan, "tidak_diset") as status_karyawan,
            COALESCE(pl.is_primary, 0) as is_primary,
            COALESCE(pl.jenis_penugasan, "tidak_ada") as jenis_penugasan,
            COUNT(DISTINCT ol.karyawan_id) as jumlah_karyawan,
            COALESCE(SUM(ol.omset_harian), 0) as total_omset
        ');
        $this->db->from('omset_lapak ol');
        $this->db->join('karyawan k', 'k.id = ol.karyawan_id', 'left');
        $this->db->join('penugasan_lapak pl', 'pl.karyawan_id = k.id AND pl.lapak_id = ol.lapak_id AND pl.status = "aktif"', 'left');
        $this->db->where('ol.lapak_id', $lapak_id);
        $this->db->where('MONTH(ol.tanggal)', $bulan);
        $this->db->where('YEAR(ol.tanggal)', $tahun);
        $this->db->group_by('k.status_karyawan, pl.is_primary, pl.jenis_penugasan');
        
        return $this->db->get()->result();
    }

    /**
     * Get Ranking Lapak berdasarkan Omset
     * UPDATED v3.1: Added fuel info and primary karyawan
     * 
     * @param int $bulan
     * @param int $tahun
     * @param int $limit
     * @return array
     */
    public function get_ranking_lapak($bulan, $tahun, $limit = 10)
    {
        $this->db->select('
            l.id as lapak_id,
            l.kode_lapak,
            l.nama_lapak,
            l.kecamatan,
            l.jenis_lokasi,
            COALESCE(l.uang_bensin_bulanan, 0) as uang_bensin_bulanan,
            COALESCE(l.bbm_harian, 0) as bbm_harian,
            COALESCE(l.total_km, 0) as total_km,
            COALESCE(SUM(ol.omset_harian), 0) as total_omset,
            COALESCE(SUM(ol.jumlah_porsi), 0) as total_porsi,
            COUNT(DISTINCT ol.karyawan_id) as jumlah_karyawan,
            COUNT(DISTINCT ol.tanggal) as total_hari
        ');
        $this->db->from('lapak l');
        $this->db->join('omset_lapak ol', 'ol.lapak_id = l.id AND MONTH(ol.tanggal) = ' . $bulan . ' AND YEAR(ol.tanggal) = ' . $tahun, 'left');
        $this->db->where('l.is_active', 1);
        $this->db->group_by('l.id');
        $this->db->order_by('total_omset', 'DESC');
        $this->db->limit($limit);
        
        $result = $this->db->get()->result();
        
        // Add ranking number and primary karyawan
        $rank = 1;
        foreach ($result as &$row) {
            $row->ranking = $rank++;
            
            // Get primary karyawan
            $primary = $this->get_primary_karyawan_lapak($row->lapak_id);
            $row->nik_pj = $primary ? $primary->nik : null;
            $row->nama_pj = $primary ? $primary->nama_lengkap : null;
        }
        
        return $result;
    }

    /**
     * Get Karyawan per Lapak dengan Omset
     * UPDATED v3.1: Added status_karyawan handling and better sorting
     * 
     * @param int $lapak_id
     * @param int $bulan
     * @param int $tahun
     * @return array
     */
    public function get_karyawan_lapak_dengan_omset($lapak_id, $bulan, $tahun)
    {
        $this->db->select('
            k.id as karyawan_id,
            k.nik,
            k.nama_lengkap,
            k.foto,
            k.status_karyawan,
            k.jarak_tempuh_km,
            COALESCE(pl.jenis_penugasan, "tidak_ada") as jenis_penugasan,
            COALESCE(pl.is_primary, 0) as is_primary,
            COALESCE(SUM(ol.omset_harian), 0) as total_omset,
            COALESCE(SUM(ol.jumlah_porsi), 0) as total_porsi,
            COUNT(ol.id) as total_hari_kerja,
            COALESCE(AVG(ol.omset_harian), 0) as rata_rata_omset
        ');
        $this->db->from('penugasan_lapak pl');
        $this->db->join('karyawan k', 'k.id = pl.karyawan_id', 'left');
        $this->db->join('omset_lapak ol', 'ol.karyawan_id = k.id AND ol.lapak_id = pl.lapak_id AND MONTH(ol.tanggal) = ' . $bulan . ' AND YEAR(ol.tanggal) = ' . $tahun, 'left');
        $this->db->where('pl.lapak_id', $lapak_id);
        $this->db->where('pl.status', 'aktif');
        $this->db->where('k.status', 'aktif');
        $this->db->group_by('k.id');
        // Order by is_primary first, then omset
        $this->db->order_by('pl.is_primary', 'DESC');
        $this->db->order_by('total_omset', 'DESC');
        
        $result = $this->db->get()->result();
        
        // Get lapak fuel info for primary calculation
        $lapak_fuel = $this->get_lapak_fuel_info($lapak_id);
        
        // Tambahkan info target dan uang bersih alat
        foreach ($result as &$row) {
            $target = $this->get_by_omset($row->total_omset);
            $row->target_tercapai = $target->found;
            $row->nama_target = $target->nama_target;
            $row->estimasi_bonus = $target->found ? $target->bonus : 0;
            
            // Get uang bersih alat karyawan di lapak ini
            $row->uang_bersih_alat = $this->get_uang_bersih_alat_karyawan_lapak($row->karyawan_id, $lapak_id, $bulan, $tahun);
            
            // Calculate uang bensin based on is_primary
            if ($row->is_primary == 1 && $lapak_fuel && $lapak_fuel->uang_bensin_bulanan > 0) {
                // Primary karyawan gets fuel from lapak
                $row->uang_bensin = floatval($lapak_fuel->uang_bensin_bulanan);
                $row->sumber_uang_bensin = 'lapak';
            } else {
                // Non-primary: no lapak fuel allocation (calculated elsewhere if needed)
                $row->uang_bensin = 0;
                $row->sumber_uang_bensin = 'tidak_ada';
            }
            
            // Add is_primary label
            $row->is_primary_label = $row->is_primary == 1 ? 'Karyawan Utama' : 'Karyawan Pendamping';
        }
        
        return $result;
    }
    
    /**
     * Get Uang Bersih Alat Karyawan di Lapak tertentu
     * 
     * @param int $karyawan_id
     * @param int $lapak_id
     * @param int $bulan
     * @param int $tahun
     * @return float
     */
    public function get_uang_bersih_alat_karyawan_lapak($karyawan_id, $lapak_id, $bulan, $tahun)
    {
        // Check if table exists
        if (!$this->db->table_exists('uang_bersih_alat_lapak')) {
            return 0;
        }
        
        $this->db->select('COALESCE(jumlah, 0) as jumlah');
        $this->db->where('karyawan_id', $karyawan_id);
        $this->db->where('lapak_id', $lapak_id);
        $this->db->where('bulan', $bulan);
        $this->db->where('tahun', $tahun);
        
        $result = $this->db->get('uang_bersih_alat_lapak')->row();
        
        return $result ? floatval($result->jumlah) : 0;
    }

    /**
     * Get Semua Lapak untuk Dropdown
     * UPDATED v3.1: Added kecamatan and fuel info
     * 
     * @return array
     */
    public function get_lapak_dropdown()
    {
        $this->db->select('
            id, 
            kode_lapak, 
            nama_lapak, 
            kecamatan, 
            jenis_lokasi, 
            COALESCE(uang_bensin_bulanan, 0) as uang_bensin_bulanan
        ');
        $this->db->from('lapak');
        $this->db->where('is_active', 1);
        $this->db->order_by('nama_lapak', 'ASC');
        
        return $this->db->get()->result();
    }

    /**
     * Get Perbandingan Omset Lapak antar Periode
     * 
     * @param int $lapak_id
     * @param int $bulan1
     * @param int $tahun1
     * @param int $bulan2
     * @param int $tahun2
     * @return object
     */
    public function get_perbandingan_omset_lapak($lapak_id, $bulan1, $tahun1, $bulan2, $tahun2)
    {
        $omset1 = $this->get_total_omset_lapak($lapak_id, $bulan1, $tahun1);
        $omset2 = $this->get_total_omset_lapak($lapak_id, $bulan2, $tahun2);
        
        $result = new stdClass();
        $result->omset_periode1 = $omset1;
        $result->omset_periode2 = $omset2;
        $result->selisih = $omset1 - $omset2;
        
        if ($omset2 > 0) {
            $result->persentase_perubahan = round((($omset1 - $omset2) / $omset2) * 100, 1);
        } else {
            $result->persentase_perubahan = $omset1 > 0 ? 100 : 0;
        }
        
        $result->trend = $result->selisih > 0 ? 'naik' : ($result->selisih < 0 ? 'turun' : 'tetap');
        
        return $result;
    }

    // ============================================
    // SECTION 4: VALIDATION & CHECK METHODS
    // ============================================

    /**
     * Check apakah target bonus sedang digunakan di bonus_bulanan
     * 
     * @param int $id
     * @return bool
     */
    public function is_in_use($id)
    {
        if (!$this->db->table_exists('bonus_bulanan')) {
            return false;
        }
        
        $this->db->where('target_bonus_id', $id);
        return $this->db->count_all_results('bonus_bulanan') > 0;
    }

    /**
     * Cek apakah ada overlap range omset dengan target lain
     * 
     * @param float $omset_min
     * @param float $omset_max
     * @param int $exclude_id ID yang dikecualikan (untuk edit)
     * @return bool
     */
    public function check_overlap($omset_min, $omset_max, $exclude_id = null)
    {
        $this->db->where('is_active', 1);
        
        if ($exclude_id) {
            $this->db->where('id !=', $exclude_id);
        }
        
        // Cek overlap
        $this->db->group_start();
            // Case 1: omset_min baru berada di range target lain
            $this->db->group_start();
                $this->db->where('omset_min <=', $omset_min);
                $this->db->group_start();
                    $this->db->where('omset_max >=', $omset_min);
                    $this->db->or_where('omset_max IS NULL', null, false);
                $this->db->group_end();
            $this->db->group_end();
            
            // Case 2: omset_max baru berada di range target lain (jika ada omset_max)
            if ($omset_max) {
                $this->db->or_group_start();
                    $this->db->where('omset_min <=', $omset_max);
                    $this->db->group_start();
                        $this->db->where('omset_max >=', $omset_max);
                        $this->db->or_where('omset_max IS NULL', null, false);
                    $this->db->group_end();
                $this->db->group_end();
                
                // Case 3: range baru menutupi range yang sudah ada
                $this->db->or_group_start();
                    $this->db->where('omset_min >=', $omset_min);
                    $this->db->where('omset_max <=', $omset_max);
                $this->db->group_end();
            }
        $this->db->group_end();
        
        return $this->db->count_all_results($this->table) > 0;
    }

    /**
     * Validasi data sebelum insert/update
     * 
     * @param array $data
     * @param int $exclude_id ID yang dikecualikan untuk validasi overlap
     * @return array Array dengan 'valid' (bool) dan 'errors' (array)
     */
    public function validate($data, $exclude_id = null)
    {
        $errors = [];
        
        // Validasi nama_target
        if (empty($data['nama_target'])) {
            $errors[] = 'Nama target harus diisi';
        }
        
        // Validasi omset_min
        if (!isset($data['omset_min']) || $data['omset_min'] < 0) {
            $errors[] = 'Omset minimum tidak valid';
        }
        
        // Validasi bonus
        if (!isset($data['bonus']) || $data['bonus'] < 0) {
            $errors[] = 'Jumlah bonus tidak valid';
        }
        
        // Validasi target_harian
        if (!isset($data['target_harian']) || $data['target_harian'] < 0) {
            $errors[] = 'Target harian tidak valid';
        }
        
        // Validasi omset_max > omset_min
        if (!empty($data['omset_max']) && $data['omset_max'] <= $data['omset_min']) {
            $errors[] = 'Omset maksimum harus lebih besar dari omset minimum';
        }
        
        // Cek overlap
        $omset_max = !empty($data['omset_max']) ? $data['omset_max'] : null;
        if ($this->check_overlap($data['omset_min'], $omset_max, $exclude_id)) {
            $errors[] = 'Range omset overlap dengan target bonus lain yang aktif';
        }
        
        return [
            'valid' => empty($errors),
            'errors' => $errors
        ];
    }

    // ============================================
    // SECTION 5: STATISTICS & ANALYTICS
    // ============================================

    /**
     * Get statistik target bonus
     * 
     * @return array
     */
    public function get_statistics()
    {
        $stats = [
            'total' => $this->db->count_all($this->table),
            'active' => 0,
            'inactive' => 0,
            'max_bonus' => 0,
            'min_bonus' => 0
        ];
        
        // Count active
        $this->db->where('is_active', 1);
        $stats['active'] = $this->db->count_all_results($this->table);
        
        // Count inactive
        $this->db->where('is_active', 0);
        $stats['inactive'] = $this->db->count_all_results($this->table);
        
        // Ambil bonus tertinggi dan terendah
        $this->db->select_max('bonus', 'max_bonus');
        $this->db->select_min('bonus', 'min_bonus');
        $this->db->where('is_active', 1);
        $bonus_range = $this->db->get($this->table)->row();
        
        $stats['max_bonus'] = $bonus_range && $bonus_range->max_bonus ? floatval($bonus_range->max_bonus) : 0;
        $stats['min_bonus'] = $bonus_range && $bonus_range->min_bonus ? floatval($bonus_range->min_bonus) : 0;
        
        return $stats;
    }

    /**
     * Get Statistik Pencapaian Target
     * UPDATED v3.1: Added fuel statistics and better NULL handling
     * 
     * @param int $bulan
     * @param int $tahun
     * @return object
     */
    public function get_statistik_pencapaian($bulan, $tahun)
    {
        $result = new stdClass();
        $result->total_karyawan = 0;
        $result->mencapai_target = 0;
        $result->tidak_mencapai_target = 0;
        $result->persentase_pencapaian = 0;
        $result->total_bonus = 0;
        $result->total_omset = 0;
        $result->per_status_karyawan = [];
        $result->total_uang_bensin_lapak = 0;
        $result->per_jenis_penugasan = [];
        $result->total_libur_massal = 0;
        
        // Cek apakah tabel bonus_bulanan ada
        if (!$this->db->table_exists('bonus_bulanan')) {
            return $result;
        }
        
        $this->db->select('
            COUNT(*) as total_karyawan,
            SUM(CASE WHEN target_tercapai = 1 THEN 1 ELSE 0 END) as mencapai_target,
            SUM(CASE WHEN target_tercapai = 0 THEN 1 ELSE 0 END) as tidak_mencapai_target,
            COALESCE(SUM(bonus_amount), 0) as total_bonus,
            COALESCE(SUM(total_omset_bulanan), 0) as total_omset
        ');
        $this->db->where('bulan', $bulan);
        $this->db->where('tahun', $tahun);
        
        $row = $this->db->get('bonus_bulanan')->row();
        
        if ($row) {
            $result->total_karyawan = (int) ($row->total_karyawan ?? 0);
            $result->mencapai_target = (int) ($row->mencapai_target ?? 0);
            $result->tidak_mencapai_target = (int) ($row->tidak_mencapai_target ?? 0);
            $result->total_bonus = floatval($row->total_bonus ?? 0);
            $result->total_omset = floatval($row->total_omset ?? 0);
        }
        
        // Hitung persentase
        if ($result->total_karyawan > 0) {
            $result->persentase_pencapaian = round(($result->mencapai_target / $result->total_karyawan) * 100, 1);
        }
        
        // Get breakdown per status_karyawan
        $result->per_status_karyawan = $this->get_statistik_pencapaian_per_status($bulan, $tahun);
        
        // Get total libur massal
        $result->total_libur_massal = $this->count_libur_massal($bulan, $tahun);
        
        // Get total uang bensin from all active lapak
        $result->total_uang_bensin_lapak = $this->get_total_uang_bensin_all_lapak();
        
        // Get breakdown per jenis_penugasan
        $result->per_jenis_penugasan = $this->get_statistik_pencapaian_per_jenis_penugasan($bulan, $tahun);
        
        return $result;
    }
    
    /**
     * Get Total Uang Bensin All Active Lapak
     * 
     * @return float
     */
    public function get_total_uang_bensin_all_lapak()
    {
        $this->db->select('COALESCE(SUM(uang_bensin_bulanan), 0) as total');
        $this->db->where('is_active', 1);
        
        $result = $this->db->get('lapak')->row();
        
        return $result ? floatval($result->total) : 0;
    }
    
    /**
     * Get Statistik Pencapaian per Status Karyawan
     * UPDATED v3.1: Better NULL handling
     * 
     * @param int $bulan
     * @param int $tahun
     * @return array
     */
    public function get_statistik_pencapaian_per_status($bulan, $tahun)
    {
        if (!$this->db->table_exists('bonus_bulanan')) {
            return [];
        }
        
        $this->db->select('
            COALESCE(k.status_karyawan, "tidak_diset") as status_karyawan,
            COUNT(*) as total_karyawan,
            SUM(CASE WHEN bb.target_tercapai = 1 THEN 1 ELSE 0 END) as mencapai_target,
            COALESCE(SUM(bb.bonus_amount), 0) as total_bonus,
            COALESCE(SUM(bb.total_omset_bulanan), 0) as total_omset,
            COALESCE(AVG(bb.total_omset_bulanan), 0) as rata_rata_omset
        ');
        $this->db->from('bonus_bulanan bb');
        $this->db->join('karyawan k', 'k.id = bb.karyawan_id', 'left');
        $this->db->where('bb.bulan', $bulan);
        $this->db->where('bb.tahun', $tahun);
        $this->db->group_by('k.status_karyawan');
        $this->db->order_by('total_omset', 'DESC');
        
        $result = $this->db->get()->result();
        
        // Add persentase pencapaian
        foreach ($result as &$row) {
            $row->total_karyawan = (int) ($row->total_karyawan ?? 0);
            $row->mencapai_target = (int) ($row->mencapai_target ?? 0);
            $row->total_bonus = floatval($row->total_bonus ?? 0);
            $row->total_omset = floatval($row->total_omset ?? 0);
            $row->rata_rata_omset = floatval($row->rata_rata_omset ?? 0);
            
            if ($row->total_karyawan > 0) {
                $row->persentase_pencapaian = round(($row->mencapai_target / $row->total_karyawan) * 100, 1);
            } else {
                $row->persentase_pencapaian = 0;
            }
            
            // Add label
            $row->status_label = ucfirst($row->status_karyawan);
        }
        
        return $result;
    }
    
    /**
     * Get Statistik Pencapaian per Jenis Penugasan
     * UPDATED v3.1: Better NULL handling for karyawan tanpa penugasan
     * 
     * @param int $bulan
     * @param int $tahun
     * @return array
     */
    public function get_statistik_pencapaian_per_jenis_penugasan($bulan, $tahun)
    {
        if (!$this->db->table_exists('bonus_bulanan')) {
            return [];
        }
        
        $this->db->select('
            COALESCE(pl.jenis_penugasan, "tanpa_penugasan") as jenis_penugasan,
            COALESCE(pl.is_primary, -1) as is_primary,
            COUNT(*) as total_karyawan,
            SUM(CASE WHEN bb.target_tercapai = 1 THEN 1 ELSE 0 END) as mencapai_target,
            COALESCE(SUM(bb.bonus_amount), 0) as total_bonus,
            COALESCE(SUM(bb.total_omset_bulanan), 0) as total_omset,
            COALESCE(AVG(bb.total_omset_bulanan), 0) as rata_rata_omset
        ');
        $this->db->from('bonus_bulanan bb');
        $this->db->join('karyawan k', 'k.id = bb.karyawan_id', 'left');
        $this->db->join('penugasan_lapak pl', 'pl.karyawan_id = k.id AND pl.status = "aktif"', 'left');
        $this->db->where('bb.bulan', $bulan);
        $this->db->where('bb.tahun', $tahun);
        $this->db->group_by('pl.jenis_penugasan, pl.is_primary');
        $this->db->order_by('total_omset', 'DESC');
        
        $result = $this->db->get()->result();
        
        // Add persentase pencapaian
        foreach ($result as &$row) {
            $row->total_karyawan = (int) ($row->total_karyawan ?? 0);
            $row->mencapai_target = (int) ($row->mencapai_target ?? 0);
            $row->total_bonus = floatval($row->total_bonus ?? 0);
            $row->total_omset = floatval($row->total_omset ?? 0);
            $row->rata_rata_omset = floatval($row->rata_rata_omset ?? 0);
            
            if ($row->total_karyawan > 0) {
                $row->persentase_pencapaian = round(($row->mencapai_target / $row->total_karyawan) * 100, 1);
            } else {
                $row->persentase_pencapaian = 0;
            }
            
            // Add label for is_primary (handle -1 for NULL/tanpa penugasan)
            if ($row->is_primary == -1 || $row->jenis_penugasan == 'tanpa_penugasan') {
                $row->is_primary_label = 'Tanpa Penugasan';
            } else if ($row->is_primary == 1) {
                $row->is_primary_label = 'Karyawan Utama';
            } else {
                $row->is_primary_label = 'Karyawan Pendamping';
            }
            
            // Add jenis penugasan label
            $jenis_labels = $this->get_jenis_penugasan_list();
            $row->jenis_penugasan_label = $jenis_labels[$row->jenis_penugasan] ?? ucfirst($row->jenis_penugasan);
        }
        
        return $result;
    }
    
    /**
     * Count libur massal dalam periode
     * 
     * @param int $bulan
     * @param int $tahun
     * @return int
     */
    public function count_libur_massal($bulan, $tahun)
    {
        if (!$this->db->table_exists('libur_massal')) {
            return 0;
        }
        
        $this->db->where('MONTH(tanggal)', $bulan);
        $this->db->where('YEAR(tanggal)', $tahun);
        
        return $this->db->count_all_results('libur_massal');
    }

    /**
     * Get Distribusi Target Tercapai
     * Berapa karyawan mencapai level berapa
     * 
     * @param int $bulan
     * @param int $tahun
     * @return array
     */
    public function get_distribusi_target($bulan, $tahun)
    {
        if (!$this->db->table_exists('bonus_bulanan')) {
            return [];
        }
        
        $this->db->select('
            tb.id,
            tb.nama_target,
            tb.bonus,
            tb.omset_min,
            tb.omset_max,
            COUNT(bb.id) as jumlah_karyawan,
            COALESCE(SUM(bb.bonus_amount), 0) as total_bonus_dibayar
        ');
        $this->db->from('target_bonus tb');
        $this->db->join('bonus_bulanan bb', 'bb.target_bonus_id = tb.id AND bb.bulan = ' . $bulan . ' AND bb.tahun = ' . $tahun, 'left');
        $this->db->where('tb.is_active', 1);
        $this->db->group_by('tb.id');
        $this->db->order_by('tb.omset_min', 'ASC');
        
        return $this->db->get()->result();
    }
    
    /**
     * Get Distribusi Target per Status Karyawan
     * 
     * @param int $bulan
     * @param int $tahun
     * @return array
     */
    public function get_distribusi_target_per_status($bulan, $tahun)
    {
        if (!$this->db->table_exists('bonus_bulanan')) {
            return [];
        }
        
        $this->db->select('
            tb.nama_target,
            COALESCE(k.status_karyawan, "tidak_diset") as status_karyawan,
            COUNT(bb.id) as jumlah_karyawan,
            COALESCE(SUM(bb.bonus_amount), 0) as total_bonus
        ');
        $this->db->from('bonus_bulanan bb');
        $this->db->join('target_bonus tb', 'tb.id = bb.target_bonus_id', 'left');
        $this->db->join('karyawan k', 'k.id = bb.karyawan_id', 'left');
        $this->db->where('bb.bulan', $bulan);
        $this->db->where('bb.tahun', $tahun);
        $this->db->where('bb.target_tercapai', 1);
        $this->db->group_by('tb.id, k.status_karyawan');
        $this->db->order_by('tb.omset_min', 'ASC');
        
        return $this->db->get()->result();
    }
    
    /**
     * Get Distribusi Target per Jenis Penugasan
     * UPDATED v3.1: Better NULL handling
     * 
     * @param int $bulan
     * @param int $tahun
     * @return array
     */
    public function get_distribusi_target_per_jenis_penugasan($bulan, $tahun)
    {
        if (!$this->db->table_exists('bonus_bulanan')) {
            return [];
        }
        
        $this->db->select('
            tb.nama_target,
            COALESCE(pl.jenis_penugasan, "tanpa_penugasan") as jenis_penugasan,
            COALESCE(pl.is_primary, -1) as is_primary,
            COUNT(bb.id) as jumlah_karyawan,
            COALESCE(SUM(bb.bonus_amount), 0) as total_bonus
        ');
        $this->db->from('bonus_bulanan bb');
        $this->db->join('target_bonus tb', 'tb.id = bb.target_bonus_id', 'left');
        $this->db->join('karyawan k', 'k.id = bb.karyawan_id', 'left');
        $this->db->join('penugasan_lapak pl', 'pl.karyawan_id = k.id AND pl.status = "aktif"', 'left');
        $this->db->where('bb.bulan', $bulan);
        $this->db->where('bb.tahun', $tahun);
        $this->db->where('bb.target_tercapai', 1);
        $this->db->group_by('tb.id, pl.jenis_penugasan, pl.is_primary');
        $this->db->order_by('tb.omset_min', 'ASC');
        
        $result = $this->db->get()->result();
        
        // Add labels
        foreach ($result as &$row) {
            // Add label for is_primary (handle -1 for NULL/tanpa penugasan)
            if ($row->is_primary == -1 || $row->jenis_penugasan == 'tanpa_penugasan') {
                $row->is_primary_label = 'Tanpa Penugasan';
            } else if ($row->is_primary == 1) {
                $row->is_primary_label = 'Karyawan Utama';
            } else {
                $row->is_primary_label = 'Karyawan Pendamping';
            }
        }
        
        return $result;
    }

    /**
     * Get Trend Pencapaian Target per Bulan
     * 
     * @param int $tahun
     * @return array
     */
    public function get_trend_pencapaian($tahun)
    {
        if (!$this->db->table_exists('bonus_bulanan')) {
            return [];
        }
        
        $this->db->select('
            bulan,
            COUNT(*) as total_karyawan,
            SUM(CASE WHEN target_tercapai = 1 THEN 1 ELSE 0 END) as mencapai_target,
            COALESCE(SUM(bonus_amount), 0) as total_bonus,
            COALESCE(SUM(total_omset_bulanan), 0) as total_omset
        ');
        $this->db->where('tahun', $tahun);
        $this->db->group_by('bulan');
        $this->db->order_by('bulan', 'ASC');
        
        $result = $this->db->get('bonus_bulanan')->result();
        
        // Hitung persentase untuk setiap bulan
        foreach ($result as &$row) {
            $row->total_karyawan = (int) ($row->total_karyawan ?? 0);
            $row->mencapai_target = (int) ($row->mencapai_target ?? 0);
            $row->total_bonus = floatval($row->total_bonus ?? 0);
            $row->total_omset = floatval($row->total_omset ?? 0);
            
            if ($row->total_karyawan > 0) {
                $row->persentase = round(($row->mencapai_target / $row->total_karyawan) * 100, 1);
            } else {
                $row->persentase = 0;
            }
            
            // Get jumlah libur massal per bulan
            $row->libur_massal = $this->count_libur_massal($row->bulan, $tahun);
        }
        
        return $result;
    }

    // ============================================
    // SECTION 6: DROPDOWN & HELPER METHODS
    // ============================================

    /**
     * Ambil semua target untuk dropdown dengan format tertentu
     * 
     * @return array
     */
    public function get_for_dropdown()
    {
        $this->db->select('id, nama_target, bonus, omset_min, omset_max');
        $this->db->where('is_active', 1);
        $this->db->order_by('omset_min', 'ASC');
        
        $result = $this->db->get($this->table)->result();
        
        $dropdown = ['' => '-- Pilih Target --'];
        
        foreach ($result as $row) {
            $range = 'Rp ' . number_format($row->omset_min, 0, ',', '.');
            if ($row->omset_max) {
                $range .= ' - Rp ' . number_format($row->omset_max, 0, ',', '.');
            } else {
                $range .= ' ke atas';
            }
            $dropdown[$row->id] = $row->nama_target . ' (' . $range . ') - Bonus: Rp ' . number_format($row->bonus, 0, ',', '.');
        }
        
        return $dropdown;
    }

    /**
     * Ambil history bonus bulanan karyawan
     * 
     * @param int $karyawan_id ID karyawan
     * @param int $limit Jumlah data yang diambil
     * @return array History bonus
     */
    public function get_bonus_history($karyawan_id, $limit = 12)
    {
        // Cek apakah tabel bonus_bulanan ada
        if (!$this->db->table_exists('bonus_bulanan')) {
            return [];
        }
        
        $this->db->select('bb.*, tb.nama_target as target_nama');
        $this->db->from('bonus_bulanan bb');
        $this->db->join('target_bonus tb', 'tb.id = bb.target_bonus_id', 'left');
        $this->db->where('bb.karyawan_id', $karyawan_id);
        $this->db->order_by('bb.tahun', 'DESC');
        $this->db->order_by('bb.bulan', 'DESC');
        $this->db->limit($limit);
        
        return $this->db->get()->result();
    }

    /**
     * Get Target Minimum (level terendah)
     * 
     * @return float
     */
    public function get_target_minimum()
    {
        $this->db->select_min('omset_min', 'target_min');
        $this->db->where('is_active', 1);
        $result = $this->db->get($this->table)->row();
        
        return $result && $result->target_min ? floatval($result->target_min) : 0;
    }

    /**
     * Get Target Maksimum (level tertinggi)
     * 
     * @return object
     */
    public function get_target_maksimum()
    {
        $this->db->where('is_active', 1);
        $this->db->order_by('omset_min', 'DESC');
        $this->db->limit(1);
        
        return $this->db->get($this->table)->row();
    }

    /**
     * Get Next Level Target
     * Menampilkan target berikutnya yang bisa dicapai
     * 
     * @param float $current_omset
     * @return object|null
     */
    public function get_next_target($current_omset)
    {
        $this->db->where('is_active', 1);
        $this->db->where('omset_min >', $current_omset);
        $this->db->order_by('omset_min', 'ASC');
        $this->db->limit(1);
        
        $result = $this->db->get($this->table)->row();
        
        if ($result) {
            $result->selisih_omset = $result->omset_min - $current_omset;
        }
        
        return $result;
    }
    
    /**
     * Get Status Karyawan List
     * 
     * @return array
     */
    public function get_status_karyawan_list()
    {
        return [
            'tetap' => 'Karyawan Tetap',
            'kontrak' => 'Karyawan Kontrak',
            'magang' => 'Karyawan Magang'
        ];
    }
    
    /**
     * Get Jenis Penugasan List
     * Returns ENUM values for penugasan_lapak.jenis_penugasan
     * 
     * @return array
     */
    public function get_jenis_penugasan_list()
    {
        return [
            'tetap' => 'Penugasan Tetap',
            'magang' => 'Penugasan Magang',
            'rotasi' => 'Penugasan Rotasi',
            'backup' => 'Penugasan Backup'
        ];
    }
    
    /**
     * Get Is Primary Labels
     * 
     * @return array
     */
    public function get_is_primary_labels()
    {
        return [
            1 => 'Karyawan Utama (PJ)',
            0 => 'Karyawan Pendamping'
        ];
    }

    /**
     * Get Nama Bulan Indonesia
     * 
     * @param int $bulan
     * @return string
     */
    public function get_nama_bulan($bulan)
    {
        $nama_bulan = [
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
        ];
        
        return isset($nama_bulan[$bulan]) ? $nama_bulan[$bulan] : '';
    }

    /**
     * Format Rupiah
     * 
     * @param float $amount
     * @return string
     */
    public function format_rupiah($amount)
    {
        return 'Rp ' . number_format($amount, 0, ',', '.');
    }
}

/* End of file Target_bonus_model.php */
/* Location: ./application/models/Target_bonus_model.php */