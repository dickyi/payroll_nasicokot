<?php
// ============================================
// FILE: application/models/Karyawan_model.php
// Model untuk Manajemen Data Karyawan
// VERSION: 2.3 - UANG BENSIN FROM LAPAK
// ============================================
// CHANGELOG v2.3:
// - FIXED: Uang bensin sekarang diambil LANGSUNG dari lapak.uang_bensin
// - REMOVED: Tidak lagi menggunakan divisi.uang_bensin_per_km × jarak
// - UPDATED: Semua method terkait uang bensin mengambil dari field lapak
// 
// CHANGELOG v2.2:
// - FIXED: Status kehadiran sesuai database enum (kerja,sakit,izin,alpha,libur_massal)
// - FIXED: Removed referensi ke libur_wajib dan libur_tambahan (obsolete)
// - FIXED: Query SELECT hanya field yang ada di database
// - OPTIMIZED: Beberapa query untuk performa lebih baik
// - ADDED: Validasi dan error handling yang lebih baik
// 
// DATABASE REFERENCE:
// - Status karyawan: enum('aktif','non-aktif','resign')
// - Status kehadiran: enum('kerja','sakit','izin','alpha','libur_massal')
// - Status karyawan (tipe): enum('tetap','kontrak','magang')
// - Uang bensin: lapak.uang_bensin_bulanan (GENERATED COLUMN)
// ============================================

defined('BASEPATH') OR exit('No direct script access allowed');

class Karyawan_model extends CI_Model {
    
    private $table = 'karyawan';
    
    // Konstanta untuk status
    const STATUS_AKTIF = 'aktif';
    const STATUS_NON_AKTIF = 'non-aktif';
    const STATUS_RESIGN = 'resign';
    
    const STATUS_KARYAWAN_TETAP = 'tetap';
    const STATUS_KARYAWAN_KONTRAK = 'kontrak';
    const STATUS_KARYAWAN_MAGANG = 'magang';
    
    // Status kehadiran sesuai database
    const KEHADIRAN_KERJA = 'kerja';
    const KEHADIRAN_SAKIT = 'sakit';
    const KEHADIRAN_IZIN = 'izin';
    const KEHADIRAN_ALPHA = 'alpha';
    const KEHADIRAN_LIBUR_MASSAL = 'libur_massal';
    
    public function __construct() {
        parent::__construct();
    }
    
    // ============================================
    // GET DATA
    // ============================================
    
    /**
     * Get All Karyawan dengan Filter
     * UPDATED v2.2: Field sesuai dengan database
     */
    public function get_all_karyawan($divisi_id = null, $status = null, $search = null) {
        
        $this->db->select('
            k.id,
            k.nik,
            k.nama_lengkap,
            k.divisi_id,
            k.email,
            k.no_hp,
            k.no_rekening,
            k.nama_bank,
            k.alamat,
            k.tempat_lahir,
            k.tanggal_lahir,
            k.jenis_kelamin,
            k.tanggal_masuk,
            k.status_karyawan,
            k.status,
            k.gaji_pokok_override,
            k.foto,
            k.npwp,
            k.jarak_tempuh_km,
            k.created_at,
            k.updated_at,
            d.nama_divisi,
            d.kode_divisi,
            d.gaji_pokok_bulanan as gaji_pokok_divisi,
            d.gaji_pokok_harian as gaji_harian_divisi,
            l.nama_lapak as lapak_utama,
            l.jarak_dari_gudang_km,
            l.uang_bensin_bulanan
        ');
        $this->db->from('karyawan k');
        $this->db->join('divisi d', 'd.id = k.divisi_id', 'left');
        $this->db->join('penugasan_lapak pl', 'pl.karyawan_id = k.id AND pl.status = "aktif" AND pl.is_primary = 1', 'left');
        $this->db->join('lapak l', 'l.id = pl.lapak_id', 'left');
        
        // Filter by divisi
        if ($divisi_id) {
            $this->db->where('k.divisi_id', $divisi_id);
        }
        
        // Filter by status
        if ($status && $status != 'semua') {
            $this->db->where('k.status', $status);
        }
        
        // Search
        if ($search) {
            $this->db->group_start();
            $this->db->like('k.nik', $search);
            $this->db->or_like('k.nama_lengkap', $search);
            $this->db->or_like('k.no_hp', $search);
            $this->db->or_like('k.email', $search);
            $this->db->group_end();
        }
        
        $this->db->group_by('k.id');
        $this->db->order_by('k.nama_lengkap', 'ASC');
        
        return $this->db->get()->result();
    }
    
    /**
     * Get Karyawan by ID dengan info gaji lengkap
     */
    public function get_karyawan_by_id($id) {
        
        $this->db->select('
            k.id,
            k.nik,
            k.nama_lengkap,
            k.divisi_id,
            k.email,
            k.no_hp,
            k.no_rekening,
            k.nama_bank,
            k.alamat,
            k.tempat_lahir,
            k.tanggal_lahir,
            k.jenis_kelamin,
            k.tanggal_masuk,
            k.status_karyawan,
            k.status,
            k.gaji_pokok_override,
            k.foto,
            k.npwp,
            k.jarak_tempuh_km,
            k.created_at,
            k.updated_at,
            d.nama_divisi,
            d.kode_divisi,
            d.gaji_pokok_bulanan as gaji_pokok_divisi,
            d.gaji_pokok_harian as gaji_harian_divisi,
            l.id as lapak_id,
            l.kode_lapak,
            l.nama_lapak,
            l.jarak_dari_gudang_km,
            l.uang_bensin_bulanan
        ');
        $this->db->from('karyawan k');
        $this->db->join('divisi d', 'd.id = k.divisi_id', 'left');
        $this->db->join('penugasan_lapak pl', 'pl.karyawan_id = k.id AND pl.status = "aktif" AND pl.is_primary = 1', 'left');
        $this->db->join('lapak l', 'l.id = pl.lapak_id', 'left');
        $this->db->where('k.id', $id);
        
        $karyawan = $this->db->get()->row();
        
        // Tambahkan info gaji yang sebenarnya (dengan prioritas)
        if ($karyawan) {
            $gaji_info = $this->get_gaji_info($karyawan->id);
            $karyawan->gaji_pokok_bulanan = $gaji_info->gaji_pokok_bulanan;
            $karyawan->gaji_pokok_harian = $gaji_info->gaji_pokok_harian;
            $karyawan->uang_bensin_bulanan = $gaji_info->uang_bensin_bulanan;
        }
        
        return $karyawan;
    }
    
    /**
     * Get Karyawan by NIK
     */
    public function get_karyawan_by_nik($nik) {
        
        $this->db->select('
            k.*,
            d.nama_divisi,
            d.kode_divisi,
            l.nama_lapak,
            l.jarak_dari_gudang_km,
            l.uang_bensin_bulanan
        ');
        $this->db->from('karyawan k');
        $this->db->join('divisi d', 'd.id = k.divisi_id', 'left');
        $this->db->join('penugasan_lapak pl', 'pl.karyawan_id = k.id AND pl.status = "aktif" AND pl.is_primary = 1', 'left');
        $this->db->join('lapak l', 'l.id = pl.lapak_id', 'left');
        $this->db->where('k.nik', $nik);
        
        return $this->db->get()->row();
    }
    
    /**
     * Get Karyawan Aktif
     */
    public function get_karyawan_aktif() {
        
        $this->db->select('
            k.id,
            k.nik,
            k.nama_lengkap,
            k.divisi_id,
            k.email,
            k.no_hp,
            k.alamat,
            k.jenis_kelamin,
            k.tanggal_masuk,
            k.status_karyawan,
            k.status,
            k.gaji_pokok_override,
            k.foto,
            d.nama_divisi,
            d.kode_divisi,
            l.nama_lapak,
            l.jarak_dari_gudang_km,
            l.uang_bensin_bulanan
        ');
        $this->db->from('karyawan k');
        $this->db->join('divisi d', 'd.id = k.divisi_id', 'left');
        $this->db->join('penugasan_lapak pl', 'pl.karyawan_id = k.id AND pl.status = "aktif" AND pl.is_primary = 1', 'left');
        $this->db->join('lapak l', 'l.id = pl.lapak_id', 'left');
        $this->db->where('k.status', self::STATUS_AKTIF);
        $this->db->group_by('k.id');
        $this->db->order_by('k.nama_lengkap', 'ASC');
        
        return $this->db->get()->result();
    }
    
    /**
     * Get Karyawan by Divisi
     */
    public function get_karyawan_by_divisi($divisi_id, $status = 'aktif') {
        
        $this->db->select('
            k.*,
            d.nama_divisi,
            d.kode_divisi,
            l.nama_lapak,
            l.jarak_dari_gudang_km,
            l.uang_bensin_bulanan
        ');
        $this->db->from('karyawan k');
        $this->db->join('divisi d', 'd.id = k.divisi_id', 'left');
        $this->db->join('penugasan_lapak pl', 'pl.karyawan_id = k.id AND pl.status = "aktif" AND pl.is_primary = 1', 'left');
        $this->db->join('lapak l', 'l.id = pl.lapak_id', 'left');
        $this->db->where('k.divisi_id', $divisi_id);
        
        if ($status) {
            $this->db->where('k.status', $status);
        }
        
        $this->db->group_by('k.id');
        $this->db->order_by('k.nama_lengkap', 'ASC');
        
        return $this->db->get()->result();
    }
    
    /**
     * Get All Active - untuk dropdown
     */
    public function get_all_active() {
        return $this->get_karyawan_aktif();
    }
    
    /**
     * Get by ID - alias untuk compatibility
     */
    public function get_by_id($id) {
        return $this->get_karyawan_by_id($id);
    }
    
    /**
     * Get by divisi - alias untuk compatibility
     */
    public function get_by_divisi($divisi_id) {
        return $this->get_karyawan_by_divisi($divisi_id);
    }
    
    /**
     * Get Karyawan by Multiple IDs
     */
    public function get_by_ids($ids) {
        
        if (empty($ids) || !is_array($ids)) {
            return array();
        }
        
        $this->db->select('
            k.id,
            k.nik,
            k.nama_lengkap,
            k.divisi_id,
            k.email,
            k.no_hp,
            k.alamat,
            k.jenis_kelamin,
            k.tanggal_masuk,
            k.status_karyawan,
            k.status,
            k.gaji_pokok_override,
            k.foto,
            d.nama_divisi,
            d.kode_divisi,
            d.gaji_pokok_bulanan as gaji_pokok_divisi,
            l.nama_lapak,
            l.jarak_dari_gudang_km,
            l.uang_bensin_bulanan
        ');
        $this->db->from('karyawan k');
        $this->db->join('divisi d', 'd.id = k.divisi_id', 'left');
        $this->db->join('penugasan_lapak pl', 'pl.karyawan_id = k.id AND pl.status = "aktif" AND pl.is_primary = 1', 'left');
        $this->db->join('lapak l', 'l.id = pl.lapak_id', 'left');
        $this->db->where_in('k.id', $ids);
        $this->db->where('k.status', self::STATUS_AKTIF);
        $this->db->group_by('k.id');
        $this->db->order_by('k.nama_lengkap', 'ASC');
        
        return $this->db->get()->result();
    }
    
    // ============================================
    // GAJI & STATUS KARYAWAN
    // ============================================
    
    /**
     * Get Info Gaji Karyawan dengan Prioritas:
     * 1. gaji_pokok_override (jika ada)
     * 2. gaji_status_karyawan (berdasarkan divisi + status)
     * 3. gaji_pokok_bulanan dari divisi (fallback)
     */
    public function get_gaji_info($karyawan_id) {
        
        // Coba gunakan view v_gaji_karyawan jika tersedia
        if ($this->db->table_exists('v_gaji_karyawan')) {
            $this->db->select('*');
            $this->db->from('v_gaji_karyawan');
            $this->db->where('karyawan_id', $karyawan_id);
            
            $result = $this->db->get()->row();
            
            if ($result) {
                return $result;
            }
        }
        
        // Fallback jika view tidak tersedia - hitung manual
        return $this->_calculate_gaji_manual($karyawan_id);
    }
    
    /**
     * Hitung gaji manual (fallback jika view tidak tersedia)
     * UPDATED v2.3: Uang bensin diambil langsung dari lapak.uang_bensin
     * @private
     */
    private function _calculate_gaji_manual($karyawan_id) {
        
        // Get data karyawan
        $this->db->select('
            k.id as karyawan_id,
            k.nik,
            k.nama_lengkap,
            k.status_karyawan,
            k.divisi_id,
            k.gaji_pokok_override,
            d.nama_divisi,
            d.gaji_pokok_bulanan as gaji_divisi
        ');
        $this->db->from('karyawan k');
        $this->db->join('divisi d', 'd.id = k.divisi_id', 'left');
        $this->db->where('k.id', $karyawan_id);
        
        $karyawan = $this->db->get()->row();
        
        if (!$karyawan) {
            return (object) array(
                'karyawan_id' => $karyawan_id,
                'gaji_pokok_bulanan' => 0,
                'gaji_pokok_harian' => 0,
                'uang_bensin_bulanan' => 0
            );
        }
        
        // Prioritas 1: gaji_pokok_override
        if ($karyawan->gaji_pokok_override && $karyawan->gaji_pokok_override > 0) {
            $gaji_bulanan = (float) $karyawan->gaji_pokok_override;
        } else {
            // Prioritas 2: cek gaji_status_karyawan
            $this->db->select('gaji_pokok_bulanan');
            $this->db->from('gaji_status_karyawan');
            $this->db->where('divisi_id', $karyawan->divisi_id);
            $this->db->where('status_karyawan', $karyawan->status_karyawan);
            $this->db->where('is_active', 1);
            
            $gaji_status = $this->db->get()->row();
            
            if ($gaji_status) {
                $gaji_bulanan = (float) $gaji_status->gaji_pokok_bulanan;
            } else {
                // Prioritas 3: fallback ke gaji divisi
                $gaji_bulanan = (float) $karyawan->gaji_divisi;
            }
        }
        
        // Hitung gaji harian
        $gaji_harian = $gaji_bulanan / 30;
        
        // Uang bensin LANGSUNG dari field lapak.uang_bensin_bulanan (GENERATED COLUMN)
        $lapak_info = null;
        $uang_bensin = 0;
        
        // Get lapak yang ditugaskan (primary) dengan uang_bensin
        $this->db->select('l.id as lapak_id, l.kode_lapak, l.nama_lapak, l.jarak_dari_gudang_km, l.uang_bensin_bulanan');
        $this->db->from('penugasan_lapak pl');
        $this->db->join('lapak l', 'l.id = pl.lapak_id', 'left');
        $this->db->where('pl.karyawan_id', $karyawan_id);
        $this->db->where('pl.status', 'aktif');
        $this->db->where('pl.is_primary', 1);
        $this->db->limit(1);
        
        $lapak = $this->db->get()->row();
        
        if ($lapak) {
            $lapak_info = $lapak;
            // Uang bensin langsung dari field lapak.uang_bensin
            $uang_bensin = (float) ($lapak->uang_bensin_bulanan ?? 0);
        }
        
        return (object) array(
            'karyawan_id' => $karyawan->karyawan_id,
            'nik' => $karyawan->nik,
            'nama_lengkap' => $karyawan->nama_lengkap,
            'status_karyawan' => $karyawan->status_karyawan,
            'divisi_id' => $karyawan->divisi_id,
            'nama_divisi' => $karyawan->nama_divisi,
            'lapak_id' => $lapak_info ? $lapak_info->lapak_id : null,
            'kode_lapak' => $lapak_info ? $lapak_info->kode_lapak : null,
            'nama_lapak' => $lapak_info ? $lapak_info->nama_lapak : null,
            'jarak_km' => $lapak_info ? (float) ($lapak_info->jarak_dari_gudang_km ?? 0) : 0,
            'gaji_pokok_bulanan' => $gaji_bulanan,
            'gaji_pokok_harian' => $gaji_harian,
            'uang_bensin_bulanan' => $uang_bensin
        );
    }
    
    /**
     * Get Gaji Berdasarkan Status Karyawan
     */
    public function get_gaji_by_status($divisi_id, $status_karyawan) {
        
        // Cek di tabel gaji_status_karyawan
        $this->db->select('gaji_pokok_bulanan');
        $this->db->from('gaji_status_karyawan');
        $this->db->where('divisi_id', $divisi_id);
        $this->db->where('status_karyawan', $status_karyawan);
        $this->db->where('is_active', 1);
        
        $result = $this->db->get()->row();
        
        if ($result) {
            return (float) $result->gaji_pokok_bulanan;
        }
        
        // Fallback ke gaji divisi
        $this->db->select('gaji_pokok_bulanan');
        $this->db->from('divisi');
        $this->db->where('id', $divisi_id);
        
        $divisi = $this->db->get()->row();
        return $divisi ? (float) $divisi->gaji_pokok_bulanan : 0;
    }
    
    /**
     * Get Gaji Harian Berdasarkan Status
     */
    public function get_gaji_harian_by_status($divisi_id, $status_karyawan) {
        return $this->get_gaji_by_status($divisi_id, $status_karyawan) / 30;
    }
    
    /**
     * Hitung Uang Bensin Bulanan untuk Karyawan
     * UPDATED v2.3: Langsung dari field lapak.uang_bensin_bulanan (GENERATED)
     */
    public function get_uang_bensin_bulanan($karyawan_id) {
        
        // Get uang_bensin langsung dari lapak yang ditugaskan (primary)
        $this->db->select('l.uang_bensin_bulanan');
        $this->db->from('penugasan_lapak pl');
        $this->db->join('lapak l', 'l.id = pl.lapak_id', 'left');
        $this->db->where('pl.karyawan_id', $karyawan_id);
        $this->db->where('pl.status', 'aktif');
        $this->db->where('pl.is_primary', 1);
        $this->db->limit(1);
        
        $lapak = $this->db->get()->row();
        
        if ($lapak && isset($lapak->uang_bensin_bulanan)) {
            return (float) $lapak->uang_bensin_bulanan;
        }
        
        return 0;
    }
    
    /**
     * Get Info Uang Bensin Lengkap untuk Karyawan
     * UPDATED v2.3: Langsung dari field lapak.uang_bensin_bulanan (GENERATED)
     */
    public function get_info_uang_bensin($karyawan_id) {
        
        // Get data karyawan
        $this->db->select('k.nama_lengkap, d.nama_divisi');
        $this->db->from('karyawan k');
        $this->db->join('divisi d', 'd.id = k.divisi_id', 'left');
        $this->db->where('k.id', $karyawan_id);
        
        $karyawan = $this->db->get()->row();
        
        $result = new stdClass();
        $result->karyawan_id = $karyawan_id;
        $result->nama_lengkap = $karyawan ? $karyawan->nama_lengkap : '';
        $result->nama_divisi = $karyawan ? $karyawan->nama_divisi : '';
        $result->lapak_id = null;
        $result->kode_lapak = null;
        $result->nama_lapak = null;
        $result->jarak_km = 0;
        $result->uang_bensin_bulanan = 0;
        
        if (!$karyawan) {
            return $result;
        }
        
        // Get lapak yang ditugaskan (primary) dengan uang_bensin
        $this->db->select('l.id, l.kode_lapak, l.nama_lapak, l.jarak_dari_gudang_km, l.uang_bensin_bulanan');
        $this->db->from('penugasan_lapak pl');
        $this->db->join('lapak l', 'l.id = pl.lapak_id', 'left');
        $this->db->where('pl.karyawan_id', $karyawan_id);
        $this->db->where('pl.status', 'aktif');
        $this->db->where('pl.is_primary', 1);
        $this->db->limit(1);
        
        $lapak = $this->db->get()->row();
        
        if ($lapak) {
            $result->lapak_id = $lapak->id;
            $result->kode_lapak = $lapak->kode_lapak;
            $result->nama_lapak = $lapak->nama_lapak;
            $result->jarak_km = (float) ($lapak->jarak_dari_gudang_km ?? 0);
            // Uang bensin langsung dari lapak.uang_bensin
            $result->uang_bensin_bulanan = (float) ($lapak->uang_bensin_bulanan ?? 0);
        }
        
        return $result;
    }
    
    /**
     * Get semua karyawan dengan info gaji lengkap (dari view)
     */
    public function get_all_with_gaji() {
        
        if ($this->db->table_exists('v_gaji_karyawan')) {
            $this->db->select('*');
            $this->db->from('v_gaji_karyawan');
            $this->db->order_by('nama_lengkap', 'ASC');
            
            return $this->db->get()->result();
        }
        
        // Fallback jika view tidak ada
        return $this->get_karyawan_aktif();
    }
    
    // ============================================
    // COUNT DATA
    // ============================================
    
    /**
     * Count Karyawan
     */
    public function count_karyawan($status = null) {
        
        if ($status) {
            $this->db->where('status', $status);
        }
        
        return $this->db->count_all_results($this->table);
    }
    
    /**
     * Count Karyawan by Divisi
     */
    public function count_karyawan_by_divisi($divisi_id, $status = 'aktif') {
        
        $this->db->where('divisi_id', $divisi_id);
        
        if ($status) {
            $this->db->where('status', $status);
        }
        
        return $this->db->count_all_results($this->table);
    }
    
    /**
     * Count All Active Karyawan
     */
    public function count_active() {
        $this->db->where('status', self::STATUS_AKTIF);
        return $this->db->count_all_results($this->table);
    }
    
    /**
     * Count Karyawan by Status
     */
    public function count_by_status($status) {
        $this->db->where('status', $status);
        return $this->db->count_all_results($this->table);
    }
    
    /**
     * Count Karyawan by Divisi
     */
    public function count_by_divisi($divisi_id) {
        $this->db->where('divisi_id', $divisi_id);
        $this->db->where('status', self::STATUS_AKTIF);
        return $this->db->count_all_results($this->table);
    }
    
    /**
     * Count Karyawan by Status Karyawan (tetap/kontrak/magang)
     */
    public function count_by_status_karyawan($status_karyawan) {
        $this->db->where('status_karyawan', $status_karyawan);
        $this->db->where('status', self::STATUS_AKTIF);
        return $this->db->count_all_results($this->table);
    }
    
    // ============================================
    // INSERT, UPDATE, DELETE
    // ============================================
    
    /**
     * Insert Karyawan
     */
    public function insert_karyawan($data) {
        
        $data['created_at'] = date('Y-m-d H:i:s');
        $data['updated_at'] = date('Y-m-d H:i:s');
        
        return $this->db->insert($this->table, $data);
    }
    
    /**
     * Insert Karyawan (alias) - return insert_id
     */
    public function insert($data) {
        
        $data['created_at'] = date('Y-m-d H:i:s');
        
        if ($this->db->insert($this->table, $data)) {
            return $this->db->insert_id();
        }
        
        return false;
    }
    
    /**
     * Update Karyawan
     */
    public function update_karyawan($id, $data) {
        
        $data['updated_at'] = date('Y-m-d H:i:s');
        
        $this->db->where('id', $id);
        return $this->db->update($this->table, $data);
    }
    
    /**
     * Update Karyawan (alias)
     */
    public function update($id, $data) {
        
        $data['updated_at'] = date('Y-m-d H:i:s');
        
        $this->db->where('id', $id);
        return $this->db->update($this->table, $data);
    }
    
    /**
     * Update Gaji Pokok Override
     */
    public function update_gaji_override($karyawan_id, $gaji_override = null) {
        
        $data = array(
            'gaji_pokok_override' => $gaji_override,
            'updated_at' => date('Y-m-d H:i:s')
        );
        
        $this->db->where('id', $karyawan_id);
        return $this->db->update($this->table, $data);
    }
    
    /**
     * Delete Karyawan (Soft Delete - set status non-aktif)
     */
    public function delete_karyawan($id) {
        
        $data = array(
            'status' => self::STATUS_NON_AKTIF,
            'updated_at' => date('Y-m-d H:i:s')
        );
        
        $this->db->where('id', $id);
        return $this->db->update($this->table, $data);
    }
    
    /**
     * Delete Karyawan (Soft Delete - alias)
     */
    public function delete($id) {
        return $this->delete_karyawan($id);
    }
    
    /**
     * Hard Delete Karyawan
     */
    public function hard_delete($id) {
        $this->db->where('id', $id);
        return $this->db->delete($this->table);
    }
    
    /**
     * Update Status Karyawan (aktif/non-aktif/resign)
     */
    public function update_status($id, $status) {
        
        $data = array(
            'status' => $status,
            'updated_at' => date('Y-m-d H:i:s')
        );
        
        $this->db->where('id', $id);
        return $this->db->update($this->table, $data);
    }
    
    /**
     * Update Status Karyawan (tetap/kontrak/magang)
     */
    public function update_status_karyawan($id, $status_karyawan) {
        
        $data = array(
            'status_karyawan' => $status_karyawan,
            'updated_at' => date('Y-m-d H:i:s')
        );
        
        $this->db->where('id', $id);
        return $this->db->update($this->table, $data);
    }
    
    // ============================================
    // VALIDATION HELPERS
    // ============================================
    
    /**
     * Check NIK Exists (untuk edit - exclude ID tertentu)
     */
    public function check_nik_exists($nik, $exclude_id = null) {
        
        $this->db->where('nik', $nik);
        
        if ($exclude_id) {
            $this->db->where('id !=', $exclude_id);
        }
        
        return $this->db->count_all_results($this->table) > 0;
    }
    
    /**
     * Check if NIK already exists (alias)
     */
    public function is_nik_exists($nik, $exclude_id = null) {
        return $this->check_nik_exists($nik, $exclude_id);
    }
    
    /**
     * Check apakah karyawan memiliki data penggajian
     */
    public function has_penggajian($karyawan_id) {
        
        $this->db->where('karyawan_id', $karyawan_id);
        return $this->db->count_all_results('penggajian') > 0;
    }
    
    /**
     * Check apakah email sudah digunakan
     */
    public function check_email_exists($email, $exclude_id = null) {
        
        if (empty($email)) {
            return false;
        }
        
        $this->db->where('email', $email);
        
        if ($exclude_id) {
            $this->db->where('id !=', $exclude_id);
        }
        
        return $this->db->count_all_results($this->table) > 0;
    }
    
    // ============================================
    // KEHADIRAN & GAJI HELPERS
    // FIXED v2.2: Status kehadiran sesuai database
    // ============================================
    
    /**
     * Get Riwayat Gaji Karyawan
     */
    public function get_riwayat_gaji($karyawan_id, $limit = 6) {
        
        $this->db->select('
            bulan,
            tahun,
            kode_gaji,
            gaji_pokok_harian,
            total_hari_kerja_efektif,
            gaji_pokok_bersih,
            total_bonus_omset,
            bonus_tidak_libur,
            total_uang_bensin,
            total_uang_bersih_alat,
            total_pendapatan,
            potongan_libur,
            potongan_alpha,
            total_potongan,
            gaji_bersih,
            status,
            tanggal_bayar,
            metode_bayar
        ');
        $this->db->from('penggajian');
        $this->db->where('karyawan_id', $karyawan_id);
        $this->db->order_by('tahun', 'DESC');
        $this->db->order_by('bulan', 'DESC');
        $this->db->limit($limit);
        
        return $this->db->get()->result();
    }
    
    /**
     * Get Statistik Kehadiran
     * FIXED v2.2: Status sesuai database (kerja,sakit,izin,alpha,libur_massal)
     */
    public function get_statistik_kehadiran($karyawan_id, $bulan = null, $tahun = null) {
        
        $bulan = $bulan ?: date('n');
        $tahun = $tahun ?: date('Y');
        
        $this->db->select("
            COUNT(CASE WHEN status = 'kerja' THEN 1 END) as total_kerja,
            COUNT(CASE WHEN status = 'sakit' THEN 1 END) as total_sakit,
            COUNT(CASE WHEN status = 'izin' THEN 1 END) as total_izin,
            COUNT(CASE WHEN status = 'alpha' THEN 1 END) as total_alpha,
            COUNT(CASE WHEN status = 'libur_massal' THEN 1 END) as total_libur_massal,
            COUNT(CASE WHEN is_libur_massal = 1 THEN 1 END) as total_hari_libur_massal,
            COALESCE(SUM(CASE WHEN status = 'kerja' THEN omset_harian ELSE 0 END), 0) as total_omset
        ", FALSE);
        $this->db->from('kehadiran');
        $this->db->where('karyawan_id', $karyawan_id);
        $this->db->where('MONTH(tanggal)', $bulan);
        $this->db->where('YEAR(tanggal)', $tahun);
        
        $result = $this->db->get()->row();
        
        // Tambahkan bonus bulanan jika ada
        if ($result) {
            $bonus_bulanan = $this->get_bonus_bulanan($karyawan_id, $bulan, $tahun);
            $result->bonus_bulanan = $bonus_bulanan ? $bonus_bulanan->bonus_amount : 0;
            $result->target_tercapai = $bonus_bulanan ? $bonus_bulanan->target_tercapai : 0;
            $result->nama_target = $bonus_bulanan ? $bonus_bulanan->nama_target : '-';
            
            // Tambahkan uang bensin bulanan (dari lapak)
            $result->uang_bensin_bulanan = $this->get_uang_bensin_bulanan($karyawan_id);
        }
        
        return $result;
    }
    
    /**
     * Get Bonus Bulanan
     */
    public function get_bonus_bulanan($karyawan_id, $bulan = null, $tahun = null) {
        
        $bulan = $bulan ?: date('n');
        $tahun = $tahun ?: date('Y');
        
        $this->db->select('
            bb.*,
            tb.nama_target as target_name,
            tb.target_harian
        ');
        $this->db->from('bonus_bulanan bb');
        $this->db->join('target_bonus tb', 'tb.id = bb.target_bonus_id', 'left');
        $this->db->where('bb.karyawan_id', $karyawan_id);
        $this->db->where('bb.bulan', $bulan);
        $this->db->where('bb.tahun', $tahun);
        
        return $this->db->get()->row();
    }
    
    /**
     * Get Riwayat Kehadiran Karyawan
     */
    public function get_riwayat_kehadiran($karyawan_id, $limit = 30) {
        
        $this->db->select('
            kh.tanggal,
            kh.status,
            kh.omset_harian,
            kh.target_penjualan,
            kh.jam_masuk,
            kh.jam_keluar,
            kh.keterangan,
            kh.is_libur_massal,
            kh.lapak_id,
            l.nama_lapak
        ');
        $this->db->from('kehadiran kh');
        $this->db->join('lapak l', 'l.id = kh.lapak_id', 'left');
        $this->db->where('kh.karyawan_id', $karyawan_id);
        $this->db->order_by('kh.tanggal', 'DESC');
        $this->db->limit($limit);
        
        return $this->db->get()->result();
    }
    
    /**
     * Get Kehadiran Bulan Ini
     * FIXED v2.2: Status sesuai database
     */
    public function get_kehadiran_bulan_ini($karyawan_id) {
        
        $bulan = date('m');
        $tahun = date('Y');
        
        $this->db->select("
            COUNT(CASE WHEN status = 'kerja' THEN 1 END) as total_kerja,
            COUNT(CASE WHEN status = 'sakit' THEN 1 END) as total_sakit,
            COUNT(CASE WHEN status = 'izin' THEN 1 END) as total_izin,
            COUNT(CASE WHEN status = 'alpha' THEN 1 END) as total_alpha,
            COUNT(CASE WHEN status = 'libur_massal' THEN 1 END) as total_libur_massal,
            COALESCE(SUM(omset_harian), 0) as total_omset
        ", FALSE);
        $this->db->from('kehadiran');
        $this->db->where('karyawan_id', $karyawan_id);
        $this->db->where('MONTH(tanggal)', $bulan);
        $this->db->where('YEAR(tanggal)', $tahun);
        
        $result = $this->db->get()->row();
        
        // Tambahkan bonus bulanan
        if ($result) {
            $bonus_bulanan = $this->get_bonus_bulanan($karyawan_id, $bulan, $tahun);
            $result->bonus_bulanan = $bonus_bulanan ? $bonus_bulanan->bonus_amount : 0;
        }
        
        return $result;
    }
    
    /**
     * Get Kehadiran Detail per Tanggal
     */
    public function get_kehadiran_by_periode($karyawan_id, $bulan, $tahun) {
        
        $this->db->select('kh.*, l.nama_lapak');
        $this->db->from('kehadiran kh');
        $this->db->join('lapak l', 'l.id = kh.lapak_id', 'left');
        $this->db->where('kh.karyawan_id', $karyawan_id);
        $this->db->where('MONTH(kh.tanggal)', $bulan);
        $this->db->where('YEAR(kh.tanggal)', $tahun);
        $this->db->order_by('kh.tanggal', 'ASC');
        
        return $this->db->get()->result();
    }
    
    /**
     * Get Rekap Kehadiran untuk Penggajian
     * FIXED v2.2: Status sesuai database
     */
    public function get_rekap_kehadiran_gaji($karyawan_id, $bulan, $tahun) {
        
        $this->db->select("
            COUNT(*) as total_hari,
            COUNT(CASE WHEN status = 'kerja' THEN 1 END) as hari_kerja,
            COUNT(CASE WHEN status = 'sakit' THEN 1 END) as sakit,
            COUNT(CASE WHEN status = 'izin' THEN 1 END) as izin,
            COUNT(CASE WHEN status = 'alpha' THEN 1 END) as alpha,
            COUNT(CASE WHEN status = 'libur_massal' THEN 1 END) as libur_massal,
            COUNT(CASE WHEN is_libur_massal = 1 THEN 1 END) as hari_libur_massal,
            COALESCE(SUM(omset_harian), 0) as total_omset
        ", FALSE);
        $this->db->from('kehadiran');
        $this->db->where('karyawan_id', $karyawan_id);
        $this->db->where('MONTH(tanggal)', $bulan);
        $this->db->where('YEAR(tanggal)', $tahun);
        
        $result = $this->db->get()->row();
        
        if ($result) {
            // Tambahkan bonus bulanan
            $bonus_bulanan = $this->get_bonus_bulanan($karyawan_id, $bulan, $tahun);
            $result->bonus_bulanan = $bonus_bulanan ? $bonus_bulanan->bonus_amount : 0;
            $result->bonus_bulanan_id = $bonus_bulanan ? $bonus_bulanan->id : null;
            
            // Tambahkan uang bensin bulanan (dari lapak)
            $result->total_uang_bensin = $this->get_uang_bensin_bulanan($karyawan_id);
            
            // Tambahkan uang bersih alat (dari tabel uang_bersih_alat_lapak)
            $result->total_uang_bersih_alat = $this->get_total_uang_bersih_alat($karyawan_id, $bulan, $tahun);
        }
        
        return $result;
    }
    
    /**
     * Get Total Uang Bersih Alat untuk Karyawan
     * Dari tabel uang_bersih_alat_lapak
     */
    public function get_total_uang_bersih_alat($karyawan_id, $bulan, $tahun) {
        
        $this->db->select('COALESCE(SUM(jumlah), 0) as total');
        $this->db->from('uang_bersih_alat_lapak');
        $this->db->where('karyawan_id', $karyawan_id);
        $this->db->where('bulan', $bulan);
        $this->db->where('tahun', $tahun);
        
        $result = $this->db->get()->row();
        return $result ? (float) $result->total : 0;
    }
    
    /**
     * Get Potongan Aktif Karyawan
     */
    public function get_potongan_aktif($karyawan_id) {
        
        $bulan = date('n');
        $tahun = date('Y');
        
        if ($this->db->table_exists('potongan')) {
            
            $this->db->select('
                id,
                jenis_potongan,
                jumlah,
                keterangan,
                cicilan_ke,
                total_cicilan,
                created_at
            ');
            $this->db->from('potongan');
            $this->db->where('karyawan_id', $karyawan_id);
            $this->db->where('bulan', $bulan);
            $this->db->where('tahun', $tahun);
            $this->db->order_by('created_at', 'DESC');
            
            return $this->db->get()->result();
            
        } else {
            return array();
        }
    }
    
    /**
     * Get Total Potongan Bulan Ini
     */
    public function get_total_potongan_bulan_ini($karyawan_id) {
        
        $bulan = date('n');
        $tahun = date('Y');
        
        if ($this->db->table_exists('potongan')) {
            
            $this->db->select('
                COALESCE(SUM(jumlah), 0) as total_potongan,
                COUNT(*) as jumlah_potongan
            ');
            $this->db->from('potongan');
            $this->db->where('karyawan_id', $karyawan_id);
            $this->db->where('bulan', $bulan);
            $this->db->where('tahun', $tahun);
            
            return $this->db->get()->row();
            
        } else {
            return (object) array(
                'total_potongan' => 0,
                'jumlah_potongan' => 0
            );
        }
    }
    
    /**
     * Get Rekap Libur Bulanan
     */
    public function get_rekap_libur($karyawan_id, $bulan, $tahun) {
        
        $this->db->select('*');
        $this->db->from('rekap_libur_bulanan');
        $this->db->where('karyawan_id', $karyawan_id);
        $this->db->where('bulan', $bulan);
        $this->db->where('tahun', $tahun);
        
        return $this->db->get()->row();
    }
    
    // ============================================
    // DROPDOWN OPTIONS
    // ============================================
    
    /**
     * Get Dropdown Karyawan Aktif
     */
    public function get_dropdown_karyawan($status = 'aktif') {
        
        $this->db->select('id, nik, nama_lengkap');
        $this->db->from($this->table);
        
        if ($status) {
            $this->db->where('status', $status);
        }
        
        $this->db->order_by('nama_lengkap', 'ASC');
        
        $result = $this->db->get()->result();
        
        $dropdown = array('' => '-- Pilih Karyawan --');
        foreach ($result as $row) {
            $dropdown[$row->id] = $row->nik . ' - ' . $row->nama_lengkap;
        }
        
        return $dropdown;
    }
    
    /**
     * Get Dropdown Karyawan (untuk select option)
     */
    public function get_dropdown($active_only = true) {
        
        $this->db->select('id, nik, nama_lengkap');
        
        if ($active_only) {
            $this->db->where('status', self::STATUS_AKTIF);
        }
        
        $this->db->order_by('nama_lengkap', 'ASC');
        $result = $this->db->get($this->table)->result();
        
        $dropdown = array();
        foreach ($result as $row) {
            $dropdown[$row->id] = $row->nik . ' - ' . $row->nama_lengkap;
        }
        
        return $dropdown;
    }
    
    // ============================================
    // STATISTIK
    // ============================================
    
    /**
     * Get Statistik Karyawan per Divisi
     */
    public function get_statistik_per_divisi() {
        
        $this->db->select('d.nama_divisi, COUNT(k.id) as total');
        $this->db->from('divisi d');
        $this->db->join('karyawan k', 'k.divisi_id = d.id AND k.status = "aktif"', 'left');
        $this->db->where('d.is_active', 1);
        $this->db->group_by('d.id');
        
        return $this->db->get()->result();
    }
    
    /**
     * Get Karyawan Baru Bulan Ini
     */
    public function get_karyawan_baru_bulan_ini() {
        
        $this->db->select('k.*, d.nama_divisi');
        $this->db->from('karyawan k');
        $this->db->join('divisi d', 'd.id = k.divisi_id', 'left');
        $this->db->where('MONTH(k.tanggal_masuk)', date('m'));
        $this->db->where('YEAR(k.tanggal_masuk)', date('Y'));
        $this->db->order_by('k.tanggal_masuk', 'DESC');
        
        return $this->db->get()->result();
    }
    
    /**
     * Get Karyawan yang akan berulang tahun bulan ini
     */
    public function get_karyawan_ultah_bulan_ini() {
        
        $this->db->select('k.*, d.nama_divisi, DAY(k.tanggal_lahir) as tanggal_ultah');
        $this->db->from('karyawan k');
        $this->db->join('divisi d', 'd.id = k.divisi_id', 'left');
        $this->db->where('MONTH(k.tanggal_lahir)', date('m'));
        $this->db->where('k.status', self::STATUS_AKTIF);
        $this->db->order_by('DAY(k.tanggal_lahir)', 'ASC');
        
        return $this->db->get()->result();
    }
    
    /**
     * Get Total Masa Kerja (dalam bulan)
     */
    public function get_masa_kerja_bulan($karyawan_id) {
        
        $karyawan = $this->get_karyawan_by_id($karyawan_id);
        
        if ($karyawan && $karyawan->tanggal_masuk) {
            $tanggal_masuk = new DateTime($karyawan->tanggal_masuk);
            $tanggal_sekarang = new DateTime();
            $interval = $tanggal_masuk->diff($tanggal_sekarang);
            
            $total_bulan = ($interval->y * 12) + $interval->m;
            
            return $total_bulan;
        }
        
        return 0;
    }
    
    /**
     * Get Penggajian Terakhir Karyawan
     */
    public function get_penggajian_terakhir($karyawan_id) {
        
        $this->db->select('*');
        $this->db->from('penggajian');
        $this->db->where('karyawan_id', $karyawan_id);
        $this->db->order_by('tahun', 'DESC');
        $this->db->order_by('bulan', 'DESC');
        $this->db->limit(1);
        
        return $this->db->get()->row();
    }
    
    /**
     * Get All dengan Filter
     */
    public function get_all($filter = array()) {
        
        $this->db->select('
            k.id,
            k.nik,
            k.nama_lengkap,
            k.divisi_id,
            k.email,
            k.no_hp,
            k.no_rekening,
            k.nama_bank,
            k.alamat,
            k.tempat_lahir,
            k.tanggal_lahir,
            k.jenis_kelamin,
            k.tanggal_masuk,
            k.status_karyawan,
            k.status,
            k.gaji_pokok_override,
            k.foto,
            k.npwp,
            k.created_at,
            k.updated_at,
            d.nama_divisi,
            d.kode_divisi,
            d.gaji_pokok_bulanan as gaji_pokok_divisi,
            l.nama_lapak,
            l.jarak_dari_gudang_km,
            l.uang_bensin_bulanan
        ');
        $this->db->from($this->table . ' k');
        $this->db->join('divisi d', 'k.divisi_id = d.id', 'left');
        $this->db->join('penugasan_lapak pl', 'pl.karyawan_id = k.id AND pl.status = "aktif" AND pl.is_primary = 1', 'left');
        $this->db->join('lapak l', 'l.id = pl.lapak_id', 'left');
        
        // Apply filters
        if (!empty($filter['status'])) {
            $this->db->where('k.status', $filter['status']);
        }
        
        if (!empty($filter['divisi_id'])) {
            $this->db->where('k.divisi_id', $filter['divisi_id']);
        }
        
        if (!empty($filter['status_karyawan'])) {
            $this->db->where('k.status_karyawan', $filter['status_karyawan']);
        }
        
        if (!empty($filter['lapak_id'])) {
            $this->db->where('pl.lapak_id', $filter['lapak_id']);
        }
        
        if (!empty($filter['search'])) {
            $this->db->group_start();
            $this->db->like('k.nama_lengkap', $filter['search']);
            $this->db->or_like('k.nik', $filter['search']);
            $this->db->or_like('k.no_hp', $filter['search']);
            $this->db->or_like('k.email', $filter['search']);
            $this->db->group_end();
        }
        
        $this->db->group_by('k.id');
        $this->db->order_by('k.nama_lengkap', 'ASC');
        
        return $this->db->get()->result();
    }
    
    /**
     * Get Karyawan by NIK (alias)
     */
    public function get_by_nik($nik) {
        return $this->get_karyawan_by_nik($nik);
    }
    
    /**
     * Get Statistik Karyawan
     */
    public function get_statistik() {
        
        $stats = new stdClass();
        
        // Total karyawan aktif
        $this->db->where('status', self::STATUS_AKTIF);
        $stats->total_aktif = $this->db->count_all_results($this->table);
        
        // Total karyawan non-aktif
        $this->db->where('status', self::STATUS_NON_AKTIF);
        $stats->total_nonaktif = $this->db->count_all_results($this->table);
        
        // Total karyawan resign
        $this->db->where('status', self::STATUS_RESIGN);
        $stats->total_resign = $this->db->count_all_results($this->table);
        
        // Total semua
        $stats->total_semua = $this->db->count_all_results($this->table);
        
        // Per jenis kelamin
        $this->db->where('status', self::STATUS_AKTIF);
        $this->db->where('jenis_kelamin', 'L');
        $stats->total_laki = $this->db->count_all_results($this->table);
        
        $this->db->where('status', self::STATUS_AKTIF);
        $this->db->where('jenis_kelamin', 'P');
        $stats->total_perempuan = $this->db->count_all_results($this->table);
        
        // Per status karyawan
        $this->db->where('status', self::STATUS_AKTIF);
        $this->db->where('status_karyawan', self::STATUS_KARYAWAN_TETAP);
        $stats->total_tetap = $this->db->count_all_results($this->table);
        
        $this->db->where('status', self::STATUS_AKTIF);
        $this->db->where('status_karyawan', self::STATUS_KARYAWAN_KONTRAK);
        $stats->total_kontrak = $this->db->count_all_results($this->table);
        
        $this->db->where('status', self::STATUS_AKTIF);
        $this->db->where('status_karyawan', self::STATUS_KARYAWAN_MAGANG);
        $stats->total_magang = $this->db->count_all_results($this->table);
        
        return $stats;
    }
    
    /**
     * Get Karyawan per Divisi (untuk chart)
     */
    public function get_per_divisi() {
        
        $this->db->select('d.nama_divisi, d.kode_divisi, COUNT(k.id) as jumlah');
        $this->db->from($this->table . ' k');
        $this->db->join('divisi d', 'k.divisi_id = d.id');
        $this->db->where('k.status', self::STATUS_AKTIF);
        $this->db->group_by('k.divisi_id');
        $this->db->order_by('jumlah', 'DESC');
        
        return $this->db->get()->result();
    }
    
    /**
     * Generate NIK otomatis berdasarkan divisi
     */
    public function generate_nik($kode_divisi) {
        
        $prefix = $kode_divisi;
        
        $this->db->select('nik');
        $this->db->like('nik', $prefix, 'after');
        $this->db->order_by('nik', 'DESC');
        $this->db->limit(1);
        $last = $this->db->get($this->table)->row();
        
        if ($last) {
            $last_number = (int) substr($last->nik, strlen($prefix));
            $new_number = $last_number + 1;
        } else {
            $new_number = 1;
        }
        
        return $prefix . str_pad($new_number, 3, '0', STR_PAD_LEFT);
    }
    
    // ============================================
    // PENUGASAN LAPAK
    // ============================================
    
    /**
     * Get Lapak yang ditugaskan ke Karyawan
     */
    public function get_lapak_penugasan($karyawan_id) {
        
        $this->db->select('
            pl.id as penugasan_id,
            pl.lapak_id,
            pl.tanggal_mulai,
            pl.tanggal_selesai,
            pl.jenis_penugasan,
            pl.is_primary,
            pl.status,
            l.kode_lapak,
            l.nama_lapak,
            l.alamat,
            l.jarak_dari_gudang_km,
            l.uang_bensin_bulanan
        ');
        $this->db->from('penugasan_lapak pl');
        $this->db->join('lapak l', 'l.id = pl.lapak_id', 'left');
        $this->db->where('pl.karyawan_id', $karyawan_id);
        $this->db->where('pl.status', 'aktif');
        $this->db->order_by('pl.is_primary', 'DESC');
        
        return $this->db->get()->result();
    }
    
    /**
     * Get Lapak Aktif (Primary) untuk Karyawan
     */
    public function get_lapak_aktif($karyawan_id) {
        
        $this->db->select('l.*');
        $this->db->from('penugasan_lapak pl');
        $this->db->join('lapak l', 'l.id = pl.lapak_id', 'left');
        $this->db->where('pl.karyawan_id', $karyawan_id);
        $this->db->where('pl.status', 'aktif');
        $this->db->where('pl.is_primary', 1);
        $this->db->limit(1);
        
        return $this->db->get()->row();
    }
    
    /**
     * Count Lapak yang ditugaskan ke Karyawan
     */
    public function count_lapak_penugasan($karyawan_id) {
        
        $this->db->where('karyawan_id', $karyawan_id);
        $this->db->where('status', 'aktif');
        
        return $this->db->count_all_results('penugasan_lapak');
    }

    /**
     * Get Gaji berdasarkan Divisi dan Status Karyawan
     * UPDATED v2.3: Uang bensin tidak lagi dari divisi
     */
    public function get_gaji_status_karyawan($divisi_id, $status_karyawan = 'tetap') {
        
        $this->db->select('
            gsk.id,
            gsk.divisi_id,
            gsk.status_karyawan,
            gsk.gaji_pokok_bulanan,
            gsk.gaji_pokok_harian,
            d.nama_divisi,
            d.kode_divisi,
            "gaji_status_karyawan" as sumber
        ');
        $this->db->from('gaji_status_karyawan gsk');
        $this->db->join('divisi d', 'd.id = gsk.divisi_id', 'left');
        $this->db->where('gsk.divisi_id', $divisi_id);
        $this->db->where('gsk.status_karyawan', $status_karyawan);
        $this->db->where('gsk.is_active', 1);
        
        $query = $this->db->get();
        
        if ($query->num_rows() > 0) {
            return $query->row();
        }
        
        // Fallback: jika tidak ada di gaji_status_karyawan, ambil dari divisi
        return $this->get_gaji_divisi_default($divisi_id);
    }
    
    /**
     * Get Gaji Default dari Divisi
     * UPDATED v2.3: Uang bensin tidak lagi dari divisi
     */
    public function get_gaji_divisi_default($divisi_id) {
        
        $this->db->select('
            id as divisi_id,
            nama_divisi,
            kode_divisi,
            gaji_pokok_bulanan,
            gaji_pokok_harian,
            "divisi_default" as sumber
        ');
        $this->db->from('divisi');
        $this->db->where('id', $divisi_id);
        
        $query = $this->db->get();
        
        if ($query->num_rows() > 0) {
            $row = $query->row();
            
            // Hitung gaji harian jika tidak ada
            if (empty($row->gaji_pokok_harian) && !empty($row->gaji_pokok_bulanan)) {
                $row->gaji_pokok_harian = round($row->gaji_pokok_bulanan / 30);
            }
            
            return $row;
        }
        
        return null;
    }
    
    /**
     * Get All Gaji Status by Divisi
     * UPDATED v2.3: Uang bensin tidak lagi dari divisi
     */
    public function get_all_gaji_status_by_divisi($divisi_id) {
        
        $result = [];
        $status_list = [self::STATUS_KARYAWAN_TETAP, self::STATUS_KARYAWAN_KONTRAK, self::STATUS_KARYAWAN_MAGANG];
        
        foreach ($status_list as $status) {
            $gaji = $this->get_gaji_status_karyawan($divisi_id, $status);
            if ($gaji) {
                $result[$status] = [
                    'gaji_pokok_bulanan' => (float) $gaji->gaji_pokok_bulanan,
                    'gaji_pokok_harian' => (float) $gaji->gaji_pokok_harian,
                    'sumber' => $gaji->sumber ?? 'unknown'
                ];
            }
        }
        
        return $result;
    }
    
    /**
     * Check apakah ada data gaji_status_karyawan untuk divisi tertentu
     */
    public function has_gaji_status_karyawan($divisi_id) {
        $this->db->where('divisi_id', $divisi_id);
        $this->db->where('is_active', 1);
        return $this->db->count_all_results('gaji_status_karyawan') > 0;
    }
}