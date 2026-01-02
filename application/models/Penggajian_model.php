<?php
// ============================================
// FILE: application/models/Penggajian_model.php
// Model untuk Manajemen Penggajian - MIGRATION v3.2
// UPDATED: Use rounded fuel allowance (bensin_slip) for payroll
// ============================================

defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Penggajian_model
 * 
 * @version     3.2 (Migration v3.2 - Rounded Fuel Allowance)
 * 
 * CHANGELOG v3.2:
 * - UPDATED: get_uang_bensin_bulanan() now returns bensin_slip (rounded value)
 * - ADDED: get_uang_bensin_asli() to get original unrounded value
 * - ADDED: get_info_bensin_karyawan() for detailed fuel info
 * - ADDED: hitung_bensin_slip() for manual rounding calculation
 * - UPDATED: hitung_komponen_gaji() includes bensin breakdown (asli, slip, metode)
 * 
 * CHANGELOG v3.1:
 * - FIXED: bonus_tidak_libur now enforces MAX 50000 limit
 * - FIXED: is_primary fallback to jenis_penugasan = 'tetap'
 * - FIXED: Consistent handling of gaji_pokok_bersih
 * - ADDED: Validation for edge cases
 * 
 * FORMULA GAJI:
 * gaji_bersih = gaji_pokok_bersih 
 *             + total_uang_bensin (ROUNDED/bensin_slip)
 *             + total_bonus_omset (dari bonus_bulanan)
 *             + total_uang_bersih_alat (dari uang_bersih_alat_lapak)
 *             + bonus_tidak_libur (dari rekap_libur_bulanan: MIN(sisa_jatah × 25000, 50000))
 *             - potongan_libur (dari rekap_libur_bulanan: libur_melebihi_jatah × 25000)
 *             - potongan_alpha (dari rekap_libur_bulanan: total_alpha × 25000)
 *             - potongan_pinjaman (dari tabel potongan)
 *             - potongan_lainnya (dari tabel potongan)
 * 
 * FUEL ROUNDING METHODS:
 * - none: No rounding (original value)
 * - round_5000: Round to nearest Rp 5,000
 * - round_10000: Round to nearest Rp 10,000
 * - ceil_5000: Round UP to nearest Rp 5,000 (DEFAULT)
 * - ceil_10000: Round UP to nearest Rp 10,000
 * - manual: Use uang_bensin_manual value
 */
class Penggajian_model extends CI_Model {
    
    private $table = 'penggajian';
    private $table_potongan = 'potongan';
    private $table_riwayat = 'riwayat_pengiriman';
    
    // CONSTANTS untuk Business Rules
    const JATAH_LIBUR_DEFAULT = 2;
    const BONUS_PER_HARI = 25000;
    const POTONGAN_PER_HARI = 25000;
    const MAX_BONUS_TIDAK_LIBUR = 50000;
    const UANG_BERSIH_ALAT_PER_LAPAK = 40000;
    
    // Fuel Rounding Constants
    const DEFAULT_METODE_PEMBULATAN = 'ceil_5000';
    
    public function __construct() {
        parent::__construct();
    }
    
    // ============================================
    // CRUD PENGGAJIAN
    // ============================================
    
    /**
     * Get All Penggajian dengan Filter + Info Lapak
     */
    public function get_all_penggajian($filter = array()) {
        
        $this->db->select('
            p.*,
            k.nik,
            k.nama_lengkap as nama_karyawan,
            k.divisi_id,
            k.foto as foto_karyawan,
            k.email,
            k.no_hp,
            k.no_rekening,
            k.nama_bank,
            k.npwp,
            k.status_karyawan,
            k.gaji_pokok_override,
            k.jarak_tempuh_km,
            d.nama_divisi,
            d.kode_divisi,
            d.uang_bensin_per_km,
            cb.nama_lengkap as created_by_name,
            ab.nama_lengkap as approved_by_name,
            bb.total_omset_bulanan,
            bb.nama_target as bonus_target_nama,
            bb.target_tercapai as bonus_target_tercapai,
            l.nama_lapak as lapak_utama,
            l.kode_lapak as kode_lapak_utama,
            l.jenis_lokasi as jenis_lokasi_lapak,
            l.metode_pembulatan,
            rlb.bonus_tidak_libur as rekap_bonus_tidak_libur,
            rlb.potongan_libur as rekap_potongan_libur,
            rlb.potongan_alpha as rekap_potongan_alpha
        ');
        $this->db->from($this->table . ' p');
        $this->db->join('karyawan k', 'p.karyawan_id = k.id', 'left');
        $this->db->join('divisi d', 'k.divisi_id = d.id', 'left');
        $this->db->join('users cb', 'p.created_by = cb.id', 'left');
        $this->db->join('users ab', 'p.approved_by = ab.id', 'left');
        $this->db->join('bonus_bulanan bb', 'p.bonus_bulanan_id = bb.id', 'left');
        $this->db->join('penugasan_lapak pl', 'pl.karyawan_id = k.id AND pl.status = "aktif" AND pl.jenis_penugasan = "tetap"', 'left');
        $this->db->join('lapak l', 'pl.lapak_id = l.id', 'left');
        $this->db->join('rekap_libur_bulanan rlb', 'p.rekap_libur_id = rlb.id', 'left');
        
        // Apply filters
        if (!empty($filter['bulan'])) {
            $this->db->where('p.bulan', $filter['bulan']);
        }
        
        if (!empty($filter['tahun'])) {
            $this->db->where('p.tahun', $filter['tahun']);
        }
        
        if (!empty($filter['status'])) {
            $this->db->where('p.status', $filter['status']);
        }
        
        if (!empty($filter['divisi_id'])) {
            $this->db->where('k.divisi_id', $filter['divisi_id']);
        }
        
        if (!empty($filter['karyawan_id'])) {
            $this->db->where('p.karyawan_id', $filter['karyawan_id']);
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
            $this->db->or_like('l.nama_lapak', $filter['search']);
            $this->db->group_end();
        }
        
        // Sorting
        if (!empty($filter['sort'])) {
            switch ($filter['sort']) {
                case 'terbaru':
                    $this->db->order_by('p.created_at', 'DESC');
                    break;
                case 'terlama':
                    $this->db->order_by('p.created_at', 'ASC');
                    break;
                case 'gaji_tertinggi':
                    $this->db->order_by('p.gaji_bersih', 'DESC');
                    break;
                case 'gaji_terendah':
                    $this->db->order_by('p.gaji_bersih', 'ASC');
                    break;
                case 'lapak':
                    $this->db->order_by('l.nama_lapak', 'ASC');
                    break;
                default:
                    $this->db->order_by('k.nama_lengkap', 'ASC');
            }
        } else {
            $this->db->order_by('k.nama_lengkap', 'ASC');
        }
        
        $this->db->group_by('p.id');
        
        return $this->db->get()->result();
    }
    
    /**
     * Get Penggajian by ID dengan Info Lapak Lengkap
     */
    public function get_by_id($id) {
        
        $this->db->select('
            p.*,
            k.nik,
            k.nama_lengkap as nama_karyawan,
            k.divisi_id,
            k.foto as foto_karyawan,
            k.email,
            k.no_hp,
            k.no_rekening,
            k.nama_bank,
            k.npwp,
            k.alamat,
            k.tanggal_masuk,
            k.status_karyawan,
            k.gaji_pokok_override,
            k.jarak_tempuh_km,
            d.nama_divisi,
            d.kode_divisi,
            d.gaji_pokok_bulanan as divisi_gaji_pokok,
            d.uang_bensin_per_km,
            cb.nama_lengkap as created_by_name,
            ab.nama_lengkap as approved_by_name,
            bb.total_omset_bulanan,
            bb.nama_target as bonus_target_nama,
            bb.target_tercapai as bonus_target_tercapai,
            bb.target_harian_pcs,
            bb.total_hari_kerja as bonus_hari_kerja,
            l.id as lapak_id,
            l.nama_lapak,
            l.kode_lapak,
            l.alamat as alamat_lapak,
            l.jenis_lokasi,
            l.kecamatan as kecamatan_lapak,
            l.metode_pembulatan,
            l.uang_bensin_manual,
            l.uang_bensin_bulanan as bensin_asli,
            pl.jenis_penugasan,
            pl.tanggal_mulai as penugasan_mulai,
            rlb.id as rekap_libur_id,
            rlb.jatah_libur,
            rlb.total_sakit,
            rlb.total_izin,
            rlb.total_alpha,
            rlb.total_libur_massal,
            rlb.total_libur_digunakan,
            rlb.sisa_jatah,
            rlb.libur_melebihi_jatah,
            rlb.bonus_tidak_libur as rekap_bonus_tidak_libur,
            rlb.potongan_libur as rekap_potongan_libur,
            rlb.potongan_alpha as rekap_potongan_alpha,
            rlb.total_potongan as rekap_total_potongan
        ');
        $this->db->from($this->table . ' p');
        $this->db->join('karyawan k', 'p.karyawan_id = k.id', 'left');
        $this->db->join('divisi d', 'k.divisi_id = d.id', 'left');
        $this->db->join('users cb', 'p.created_by = cb.id', 'left');
        $this->db->join('users ab', 'p.approved_by = ab.id', 'left');
        $this->db->join('bonus_bulanan bb', 'p.bonus_bulanan_id = bb.id', 'left');
        $this->db->join('penugasan_lapak pl', 'pl.karyawan_id = k.id AND pl.status = "aktif"', 'left');
        $this->db->join('lapak l', 'pl.lapak_id = l.id', 'left');
        $this->db->join('rekap_libur_bulanan rlb', 'p.rekap_libur_id = rlb.id', 'left');
        $this->db->where('p.id', $id);
        
        $result = $this->db->get()->row();
        
        if ($result) {
            // Tambahkan breakdown per lapak
            $result->breakdown_lapak = $this->get_breakdown_per_lapak(
                $result->karyawan_id, 
                $result->bulan, 
                $result->tahun
            );
            
            // Tambahkan daftar lapak yang pernah ditugaskan
            $result->riwayat_lapak = $this->get_riwayat_lapak_periode(
                $result->karyawan_id,
                $result->bulan,
                $result->tahun
            );
            
            // Tambahkan rekap libur (jika belum ada dari JOIN)
            if (empty($result->rekap_libur_id)) {
                $result->rekap_libur = $this->get_rekap_libur(
                    $result->karyawan_id,
                    $result->bulan,
                    $result->tahun
                );
            }
            
            // Tambahkan uang bersih alat detail
            $result->uang_bersih_alat_detail = $this->get_uang_bersih_alat_detail(
                $result->karyawan_id,
                $result->bulan,
                $result->tahun
            );
            
            // Tambahkan info bensin detail (asli vs slip)
            $result->info_bensin = $this->get_info_bensin_karyawan($result->karyawan_id);
        }
        
        return $result;
    }
    
    /**
     * Get Penggajian for Approval Page dengan Info Lapak
     */
    public function get_for_approval($filter = array()) {
        
        $this->db->select('
            p.*,
            k.nik,
            k.nama_lengkap as nama_karyawan,
            k.divisi_id,
            k.foto as foto_karyawan,
            k.email,
            k.no_hp,
            k.status_karyawan,
            d.nama_divisi,
            d.kode_divisi,
            l.nama_lapak,
            l.kode_lapak,
            l.jenis_lokasi,
            l.metode_pembulatan
        ');
        $this->db->from($this->table . ' p');
        $this->db->join('karyawan k', 'p.karyawan_id = k.id', 'left');
        $this->db->join('divisi d', 'k.divisi_id = d.id', 'left');
        $this->db->join('penugasan_lapak pl', 'pl.karyawan_id = k.id AND pl.status = "aktif" AND pl.jenis_penugasan = "tetap"', 'left');
        $this->db->join('lapak l', 'pl.lapak_id = l.id', 'left');
        
        if (!empty($filter['bulan'])) {
            $this->db->where('p.bulan', $filter['bulan']);
        }
        if (!empty($filter['tahun'])) {
            $this->db->where('p.tahun', $filter['tahun']);
        }
        
        if (!empty($filter['status'])) {
            if (is_array($filter['status'])) {
                $this->db->where_in('p.status', $filter['status']);
            } else {
                $this->db->where('p.status', $filter['status']);
            }
        }
        
        if (!empty($filter['divisi_id'])) {
            $this->db->where('k.divisi_id', $filter['divisi_id']);
        }
        
        if (!empty($filter['lapak_id'])) {
            $this->db->where('pl.lapak_id', $filter['lapak_id']);
        }
        
        $this->db->group_by('p.id');
        $this->db->order_by('k.nama_lengkap', 'ASC');
        
        return $this->db->get()->result();
    }
    
    /**
     * Get Penggajian by Karyawan dan Periode
     */
    public function get_by_karyawan_periode($karyawan_id, $bulan, $tahun) {
        
        $this->db->where('karyawan_id', $karyawan_id);
        $this->db->where('bulan', $bulan);
        $this->db->where('tahun', $tahun);
        
        return $this->db->get($this->table)->row();
    }
    
    /**
     * Insert Penggajian
     */
    public function insert($data) {
        
        $data['created_at'] = date('Y-m-d H:i:s');
        
        if ($this->db->insert($this->table, $data)) {
            return $this->db->insert_id();
        }
        
        return false;
    }
    
    /**
     * Update Penggajian
     */
    public function update($id, $data) {
        
        $this->db->where('id', $id);
        return $this->db->update($this->table, $data);
    }
    
    /**
     * Delete Penggajian
     */
    public function delete($id) {
        
        $this->db->where('id', $id);
        return $this->db->delete($this->table);
    }
    
    // ============================================
    // SALARY CALCULATION - v3.2 WITH ROUNDED FUEL
    // ============================================
    
    /**
     * Get Gaji Pokok dengan Priority Logic
     * 
     * Priority:
     * 1. gaji_pokok_override (if set on karyawan)
     * 2. gaji_status_karyawan (based on divisi + status_karyawan)
     * 3. divisi.gaji_pokok_bulanan (fallback)
     */
    public function get_gaji_pokok_calculated($karyawan_id) {
        
        // Get karyawan data
        $this->db->select('
            k.gaji_pokok_override,
            k.status_karyawan,
            k.divisi_id,
            d.gaji_pokok_bulanan as divisi_gaji_pokok,
            d.gaji_pokok_harian as divisi_gaji_harian
        ');
        $this->db->from('karyawan k');
        $this->db->join('divisi d', 'd.id = k.divisi_id', 'left');
        $this->db->where('k.id', $karyawan_id);
        $karyawan = $this->db->get()->row();
        
        if (!$karyawan) {
            return null;
        }
        
        $result = new stdClass();
        
        // Priority 1: gaji_pokok_override
        if (!empty($karyawan->gaji_pokok_override) && $karyawan->gaji_pokok_override > 0) {
            $result->gaji_pokok_bulanan = (float) $karyawan->gaji_pokok_override;
            $result->gaji_pokok_harian = round($result->gaji_pokok_bulanan / 30, 0);
            $result->source = 'override';
            return $result;
        }
        
        // Priority 2: gaji_status_karyawan
        if (!empty($karyawan->divisi_id) && !empty($karyawan->status_karyawan)) {
            $this->db->where('divisi_id', $karyawan->divisi_id);
            $this->db->where('status_karyawan', $karyawan->status_karyawan);
            $this->db->where('is_active', 1);
            $gaji_status = $this->db->get('gaji_status_karyawan')->row();
            
            if ($gaji_status && $gaji_status->gaji_pokok_bulanan > 0) {
                $result->gaji_pokok_bulanan = (float) $gaji_status->gaji_pokok_bulanan;
                $result->gaji_pokok_harian = (float) $gaji_status->gaji_pokok_harian;
                $result->source = 'status_' . $karyawan->status_karyawan;
                return $result;
            }
        }
        
        // Priority 3: divisi.gaji_pokok_bulanan (fallback)
        $result->gaji_pokok_bulanan = (float) ($karyawan->divisi_gaji_pokok ?? 0);
        $result->gaji_pokok_harian = (float) ($karyawan->divisi_gaji_harian ?? round($result->gaji_pokok_bulanan / 30, 0));
        $result->source = 'divisi';
        
        return $result;
    }
    
    // ============================================
    // FUEL ALLOWANCE - v3.2 WITH ROUNDING
    // ============================================
    
    /**
     * Hitung nilai bensin yang dibulatkan
     * 
     * @param float $nilai_asli Nilai bensin asli (uang_bensin_bulanan)
     * @param string $metode Metode pembulatan
     * @param float|null $nilai_manual Nilai manual (jika metode = 'manual')
     * @return float
     */
    public function hitung_bensin_slip($nilai_asli, $metode = 'ceil_5000', $nilai_manual = null) {
        
        // Jika metode manual dan ada nilai manual
        if ($metode === 'manual' && $nilai_manual !== null && $nilai_manual > 0) {
            return (float) $nilai_manual;
        }
        
        $nilai_asli = (float) $nilai_asli;
        
        switch ($metode) {
            case 'round_5000':
                // Bulatkan ke 5000 terdekat
                return round($nilai_asli / 5000) * 5000;
                
            case 'round_10000':
                // Bulatkan ke 10000 terdekat
                return round($nilai_asli / 10000) * 10000;
                
            case 'ceil_5000':
                // Bulatkan KEATAS ke 5000
                return ceil($nilai_asli / 5000) * 5000;
                
            case 'ceil_10000':
                // Bulatkan KEATAS ke 10000
                return ceil($nilai_asli / 10000) * 10000;
                
            case 'none':
            default:
                // Tidak dibulatkan (nilai asli)
                return $nilai_asli;
        }
    }
    
    /**
     * Get Uang Bensin Bulanan (ROUNDED/SLIP VALUE)
     * UPDATED v3.2: Returns bensin_slip (rounded value for payslip)
     * 
     * This method now returns the ROUNDED value based on lapak.metode_pembulatan
     * Use get_uang_bensin_asli() if you need the original unrounded value
     * 
     * @param int $karyawan_id
     * @return float Rounded fuel allowance for payslip
     */
    public function get_uang_bensin_bulanan($karyawan_id) {
        
        // Get lapak data with rounding info
        $this->db->select('
            l.uang_bensin_bulanan,
            l.metode_pembulatan,
            l.uang_bensin_manual,
            l.nama_lapak
        ');
        $this->db->from('penugasan_lapak pl');
        $this->db->join('lapak l', 'l.id = pl.lapak_id', 'left');
        $this->db->where('pl.karyawan_id', $karyawan_id);
        $this->db->where('pl.status', 'aktif');
        $this->db->where('pl.jenis_penugasan', 'tetap');
        $this->db->limit(1);
        
        $lapak = $this->db->get()->row();
        
        if ($lapak && $lapak->uang_bensin_bulanan) {
            $nilai_asli = (float) $lapak->uang_bensin_bulanan;
            $metode = $lapak->metode_pembulatan ?? self::DEFAULT_METODE_PEMBULATAN;
            $nilai_manual = $lapak->uang_bensin_manual;
            
            // Return rounded value
            return $this->hitung_bensin_slip($nilai_asli, $metode, $nilai_manual);
        }
        
        // Fallback: Jika tidak ada penugasan tetap, coba penugasan aktif lainnya
        $this->db->select('
            l.uang_bensin_bulanan,
            l.metode_pembulatan,
            l.uang_bensin_manual
        ');
        $this->db->from('penugasan_lapak pl');
        $this->db->join('lapak l', 'l.id = pl.lapak_id', 'left');
        $this->db->where('pl.karyawan_id', $karyawan_id);
        $this->db->where('pl.status', 'aktif');
        $this->db->order_by('pl.created_at', 'DESC');
        $this->db->limit(1);
        
        $lapak = $this->db->get()->row();
        
        if ($lapak && $lapak->uang_bensin_bulanan) {
            $nilai_asli = (float) $lapak->uang_bensin_bulanan;
            $metode = $lapak->metode_pembulatan ?? self::DEFAULT_METODE_PEMBULATAN;
            $nilai_manual = $lapak->uang_bensin_manual;
            
            return $this->hitung_bensin_slip($nilai_asli, $metode, $nilai_manual);
        }
        
        return 0;
    }
    
    /**
     * Get Uang Bensin Asli (ORIGINAL/UNROUNDED VALUE)
     * NEW v3.2: Returns the original calculated value before rounding
     * 
     * @param int $karyawan_id
     * @return float Original unrounded fuel allowance
     */
    public function get_uang_bensin_asli($karyawan_id) {
        
        // Get from penugasan tetap first
        $this->db->select('l.uang_bensin_bulanan');
        $this->db->from('penugasan_lapak pl');
        $this->db->join('lapak l', 'l.id = pl.lapak_id', 'left');
        $this->db->where('pl.karyawan_id', $karyawan_id);
        $this->db->where('pl.status', 'aktif');
        $this->db->where('pl.jenis_penugasan', 'tetap');
        $this->db->limit(1);
        
        $lapak = $this->db->get()->row();
        
        if ($lapak && $lapak->uang_bensin_bulanan) {
            return (float) $lapak->uang_bensin_bulanan;
        }
        
        // Fallback
        $this->db->select('l.uang_bensin_bulanan');
        $this->db->from('penugasan_lapak pl');
        $this->db->join('lapak l', 'l.id = pl.lapak_id', 'left');
        $this->db->where('pl.karyawan_id', $karyawan_id);
        $this->db->where('pl.status', 'aktif');
        $this->db->order_by('pl.created_at', 'DESC');
        $this->db->limit(1);
        
        $lapak = $this->db->get()->row();
        
        return $lapak ? (float) ($lapak->uang_bensin_bulanan ?? 0) : 0;
    }
    
    /**
     * Get Info Bensin Lengkap untuk Karyawan
     * NEW v3.2: Returns complete fuel info including original, rounded, method, and difference
     * 
     * @param int $karyawan_id
     * @return object|null
     */
    public function get_info_bensin_karyawan($karyawan_id) {
        
        // Get lapak with full bensin info
        $this->db->select('
            l.id as lapak_id,
            l.nama_lapak,
            l.kode_lapak,
            l.km_awal,
            l.km_akhir,
            l.total_km,
            l.km_per_liter,
            l.harga_bensin_per_liter,
            l.bbm_keluar_harian,
            l.bbm_harian,
            l.uang_bensin_bulanan,
            l.metode_pembulatan,
            l.uang_bensin_manual
        ');
        $this->db->from('penugasan_lapak pl');
        $this->db->join('lapak l', 'l.id = pl.lapak_id', 'left');
        $this->db->where('pl.karyawan_id', $karyawan_id);
        $this->db->where('pl.status', 'aktif');
        $this->db->where('pl.jenis_penugasan', 'tetap');
        $this->db->limit(1);
        
        $lapak = $this->db->get()->row();
        
        if (!$lapak) {
            // Fallback to any active assignment
            $this->db->select('
                l.id as lapak_id,
                l.nama_lapak,
                l.kode_lapak,
                l.km_awal,
                l.km_akhir,
                l.total_km,
                l.km_per_liter,
                l.harga_bensin_per_liter,
                l.bbm_keluar_harian,
                l.bbm_harian,
                l.uang_bensin_bulanan,
                l.metode_pembulatan,
                l.uang_bensin_manual
            ');
            $this->db->from('penugasan_lapak pl');
            $this->db->join('lapak l', 'l.id = pl.lapak_id', 'left');
            $this->db->where('pl.karyawan_id', $karyawan_id);
            $this->db->where('pl.status', 'aktif');
            $this->db->order_by('pl.created_at', 'DESC');
            $this->db->limit(1);
            
            $lapak = $this->db->get()->row();
        }
        
        if (!$lapak) {
            return null;
        }
        
        $info = new stdClass();
        $info->lapak_id = $lapak->lapak_id;
        $info->nama_lapak = $lapak->nama_lapak;
        $info->kode_lapak = $lapak->kode_lapak;
        
        // KM Info
        $info->km_awal = (float) ($lapak->km_awal ?? 0);
        $info->km_akhir = (float) ($lapak->km_akhir ?? 0);
        $info->total_km = (float) ($lapak->total_km ?? 0);
        $info->km_per_liter = (float) ($lapak->km_per_liter ?? 45);
        $info->harga_bensin = (float) ($lapak->harga_bensin_per_liter ?? 10000);
        
        // BBM Calculation
        $info->bbm_keluar_harian = (float) ($lapak->bbm_keluar_harian ?? 0);
        $info->bbm_harian = (float) ($lapak->bbm_harian ?? 0);
        
        // Fuel Values
        $info->bensin_asli = (float) ($lapak->uang_bensin_bulanan ?? 0);
        $info->metode_pembulatan = $lapak->metode_pembulatan ?? self::DEFAULT_METODE_PEMBULATAN;
        $info->uang_bensin_manual = $lapak->uang_bensin_manual;
        
        // Calculate rounded value
        $info->bensin_slip = $this->hitung_bensin_slip(
            $info->bensin_asli,
            $info->metode_pembulatan,
            $info->uang_bensin_manual
        );
        
        // Difference
        $info->selisih = $info->bensin_slip - $info->bensin_asli;
        
        // Metode label for display
        $metode_labels = [
            'none' => 'Tidak Dibulatkan',
            'round_5000' => 'Ke Rp 5.000 Terdekat',
            'round_10000' => 'Ke Rp 10.000 Terdekat',
            'ceil_5000' => 'Keatas Rp 5.000',
            'ceil_10000' => 'Keatas Rp 10.000',
            'manual' => 'Manual'
        ];
        $info->metode_label = $metode_labels[$info->metode_pembulatan] ?? 'Default';
        
        return $info;
    }
    
    /**
     * Get Total Uang Bersih Alat dari tabel uang_bersih_alat_lapak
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
     * Get Uang Bersih Alat Detail per Lapak
     */
    public function get_uang_bersih_alat_detail($karyawan_id, $bulan, $tahun) {
        
        $this->db->select('
            uba.*,
            l.kode_lapak,
            l.nama_lapak
        ');
        $this->db->from('uang_bersih_alat_lapak uba');
        $this->db->join('lapak l', 'l.id = uba.lapak_id', 'left');
        $this->db->where('uba.karyawan_id', $karyawan_id);
        $this->db->where('uba.bulan', $bulan);
        $this->db->where('uba.tahun', $tahun);
        $this->db->order_by('l.nama_lapak', 'ASC');
        
        return $this->db->get()->result();
    }
    
    /**
     * Get Rekap Libur dari tabel rekap_libur_bulanan
     */
    public function get_rekap_libur($karyawan_id, $bulan, $tahun) {
        
        $this->db->where('karyawan_id', $karyawan_id);
        $this->db->where('bulan', $bulan);
        $this->db->where('tahun', $tahun);
        
        return $this->db->get('rekap_libur_bulanan')->row();
    }
    
    /**
     * Get or Create Rekap Libur Bulanan
     * UPDATED v3.1: Enforce MAX_BONUS_TIDAK_LIBUR = 50000
     */
    public function get_or_create_rekap_libur($karyawan_id, $bulan, $tahun) {
    
    // Get settings dengan fallback ke constants
    $jatah_libur = $this->get_setting('jatah_libur_per_bulan', self::JATAH_LIBUR_DEFAULT);
    $bonus_per_hari = $this->get_setting('bonus_tidak_libur_per_hari', self::BONUS_PER_HARI);
    $potongan_per_hari = $this->get_setting('potongan_libur_per_hari', self::POTONGAN_PER_HARI);
    
    // SELALU hitung ulang dari kehadiran (bukan pakai data lama)
    $this->db->select("
        COUNT(CASE WHEN status = 'sakit' AND (is_libur_massal = 0 OR is_libur_massal IS NULL) THEN 1 END) as total_sakit,
        COUNT(CASE WHEN status = 'izin' AND (is_libur_massal = 0 OR is_libur_massal IS NULL) THEN 1 END) as total_izin,
        COUNT(CASE WHEN status = 'alpha' THEN 1 END) as total_alpha,
        COUNT(CASE WHEN status = 'libur_massal' OR is_libur_massal = 1 THEN 1 END) as total_libur_massal
    ");
    $this->db->from('kehadiran');
    $this->db->where('karyawan_id', $karyawan_id);
    $this->db->where('MONTH(tanggal)', $bulan);
    $this->db->where('YEAR(tanggal)', $tahun);
    $kehadiran = $this->db->get()->row();
    
    $total_sakit = (int) ($kehadiran->total_sakit ?? 0);
    $total_izin = (int) ($kehadiran->total_izin ?? 0);
    $total_alpha = (int) ($kehadiran->total_alpha ?? 0);
    $total_libur_massal = (int) ($kehadiran->total_libur_massal ?? 0);
    
    // Calculate semua field
    $total_libur_digunakan = $total_sakit + $total_izin;
    $sisa_jatah = max(0, $jatah_libur - $total_libur_digunakan);
    $libur_melebihi_jatah = max(0, $total_libur_digunakan - $jatah_libur);
    
    // Bonus dan Potongan
    $bonus_tidak_libur = min($sisa_jatah * $bonus_per_hari, self::MAX_BONUS_TIDAK_LIBUR);
    $potongan_libur = $libur_melebihi_jatah * $potongan_per_hari;
    $potongan_alpha = $total_alpha * $potongan_per_hari;
    $total_potongan = $potongan_libur + $potongan_alpha;
    
    // Prepare data lengkap
    $data = array(
        'karyawan_id' => $karyawan_id,
        'bulan' => $bulan,
        'tahun' => $tahun,
        'jatah_libur' => $jatah_libur,
        'total_sakit' => $total_sakit,
        'total_izin' => $total_izin,
        'total_alpha' => $total_alpha,
        'total_libur_massal' => $total_libur_massal,
        'total_libur_digunakan' => $total_libur_digunakan,
        'sisa_jatah' => $sisa_jatah,
        'libur_melebihi_jatah' => $libur_melebihi_jatah,
        'bonus_tidak_libur' => $bonus_tidak_libur,
        'potongan_libur' => $potongan_libur,
        'potongan_alpha' => $potongan_alpha,
        'total_potongan' => $total_potongan,
        'updated_at' => date('Y-m-d H:i:s')
    );
    
    // Check existing
    $existing = $this->get_rekap_libur($karyawan_id, $bulan, $tahun);
    
    if ($existing) {
        // UPDATE existing record dengan data terbaru
        $this->db->where('id', $existing->id);
        $this->db->update('rekap_libur_bulanan', $data);
        
        // Return updated data
        return $this->get_rekap_libur($karyawan_id, $bulan, $tahun);
    } else {
        // INSERT new record
        $data['created_at'] = date('Y-m-d H:i:s');
        $this->db->insert('rekap_libur_bulanan', $data);
        
        return $this->get_rekap_libur($karyawan_id, $bulan, $tahun);
    }
}
    
    /**
     * Get Bonus Tidak Libur dari Rekap Libur atau View
     * UPDATED v3.1: Enforce MAX 50000 limit
     */
    public function get_bonus_tidak_libur($karyawan_id, $bulan, $tahun) {
        
        // Try from rekap_libur_bulanan first
        $rekap = $this->get_rekap_libur($karyawan_id, $bulan, $tahun);
        
        if ($rekap && isset($rekap->bonus_tidak_libur)) {
            // FIXED v3.1: Enforce max even if database has wrong value
            return min((float) $rekap->bonus_tidak_libur, self::MAX_BONUS_TIDAK_LIBUR);
        }
        
        // Fallback: Calculate from kehadiran
        $jatah_libur = $this->get_setting('jatah_libur_per_bulan', self::JATAH_LIBUR_DEFAULT);
        $bonus_per_hari = $this->get_setting('bonus_tidak_libur_per_hari', self::BONUS_PER_HARI);
        
        // Count sakit + izin (excluding libur_massal)
        $this->db->select("
            COUNT(CASE WHEN status IN ('sakit', 'izin') AND (is_libur_massal = 0 OR is_libur_massal IS NULL) THEN 1 END) as total_libur_digunakan
        ");
        $this->db->from('kehadiran');
        $this->db->where('karyawan_id', $karyawan_id);
        $this->db->where('MONTH(tanggal)', $bulan);
        $this->db->where('YEAR(tanggal)', $tahun);
        $result = $this->db->get()->row();
        
        $total_libur_digunakan = (int) ($result->total_libur_digunakan ?? 0);
        $sisa_jatah = max(0, $jatah_libur - $total_libur_digunakan);
        
        // FIXED v3.1: Enforce MAX 50000
        return min($sisa_jatah * $bonus_per_hari, self::MAX_BONUS_TIDAK_LIBUR);
    }
    
    /**
     * Get Potongan Libur dan Alpha dari Rekap Libur
     */
    public function get_potongan_libur_alpha($karyawan_id, $bulan, $tahun) {
        
        $result = new stdClass();
        $result->potongan_libur = 0;
        $result->potongan_alpha = 0;
        $result->total_potongan = 0;
        
        // Try from rekap_libur_bulanan first
        $rekap = $this->get_rekap_libur($karyawan_id, $bulan, $tahun);
        
        if ($rekap) {
            $result->potongan_libur = (float) ($rekap->potongan_libur ?? 0);
            $result->potongan_alpha = (float) ($rekap->potongan_alpha ?? 0);
            $result->total_potongan = $result->potongan_libur + $result->potongan_alpha;
            return $result;
        }
        
        // Fallback: Calculate from kehadiran
        $jatah_libur = $this->get_setting('jatah_libur_per_bulan', self::JATAH_LIBUR_DEFAULT);
        $potongan_per_hari = $this->get_setting('potongan_libur_per_hari', self::POTONGAN_PER_HARI);
        
        $this->db->select("
            COUNT(CASE WHEN status IN ('sakit', 'izin') AND (is_libur_massal = 0 OR is_libur_massal IS NULL) THEN 1 END) as total_libur_digunakan,
            COUNT(CASE WHEN status = 'alpha' THEN 1 END) as total_alpha
        ");
        $this->db->from('kehadiran');
        $this->db->where('karyawan_id', $karyawan_id);
        $this->db->where('MONTH(tanggal)', $bulan);
        $this->db->where('YEAR(tanggal)', $tahun);
        $kehadiran = $this->db->get()->row();
        
        $total_libur_digunakan = (int) ($kehadiran->total_libur_digunakan ?? 0);
        $total_alpha = (int) ($kehadiran->total_alpha ?? 0);
        
        $libur_melebihi_jatah = max(0, $total_libur_digunakan - $jatah_libur);
        
        $result->potongan_libur = $libur_melebihi_jatah * $potongan_per_hari;
        $result->potongan_alpha = $total_alpha * $potongan_per_hari;
        $result->total_potongan = $result->potongan_libur + $result->potongan_alpha;
        
        return $result;
    }
    
    /**
     * Get Setting Value
     */
    private function get_setting($key, $default = null) {
        
        $this->db->where('setting_key', $key);
        $setting = $this->db->get('settings')->row();
        
        return $setting ? $setting->setting_value : $default;
    }
    
    // ============================================
    // INTEGRASI LAPAK - BREAKDOWN & RINCIAN
    // ============================================
    
    /**
     * Get Breakdown Gaji per Lapak
     */
    public function get_breakdown_per_lapak($karyawan_id, $bulan, $tahun) {
        
        $this->db->select('
            l.id as lapak_id,
            l.kode_lapak,
            l.nama_lapak,
            l.jenis_lokasi,
            l.alamat as alamat_lapak,
            l.kecamatan,
            l.metode_pembulatan,
            l.uang_bensin_bulanan as bensin_asli,
            l.uang_bensin_manual,
            COUNT(CASE WHEN kh.status = "kerja" THEN 1 END) as hari_kerja,
            COUNT(CASE WHEN kh.status = "sakit" AND (kh.is_libur_massal = 0 OR kh.is_libur_massal IS NULL) THEN 1 END) as hari_sakit,
            COUNT(CASE WHEN kh.status = "izin" AND (kh.is_libur_massal = 0 OR kh.is_libur_massal IS NULL) THEN 1 END) as hari_izin,
            COUNT(CASE WHEN kh.status = "alpha" THEN 1 END) as hari_alpha,
            COUNT(CASE WHEN kh.status = "libur_massal" OR kh.is_libur_massal = 1 THEN 1 END) as hari_libur_massal,
            COALESCE(SUM(kh.omset_harian), 0) as total_omset,
            COALESCE(SUM(kh.target_penjualan), 0) as total_penjualan_pcs,
            COALESCE(AVG(CASE WHEN kh.status = "kerja" THEN kh.omset_harian END), 0) as rata_omset_harian,
            MIN(kh.tanggal) as tanggal_pertama,
            MAX(kh.tanggal) as tanggal_terakhir
        ');
        $this->db->from('kehadiran kh');
        $this->db->join('lapak l', 'kh.lapak_id = l.id', 'left');
        $this->db->where('kh.karyawan_id', $karyawan_id);
        $this->db->where('MONTH(kh.tanggal)', $bulan);
        $this->db->where('YEAR(kh.tanggal)', $tahun);
        $this->db->group_by('kh.lapak_id');
        $this->db->order_by('hari_kerja', 'DESC');
        
        $result = $this->db->get()->result();
        
        // Hitung persentase kontribusi dan bensin slip
        $total_omset_all = 0;
        $total_hari_all = 0;
        foreach ($result as $row) {
            $total_omset_all += $row->total_omset;
            $total_hari_all += $row->hari_kerja;
        }
        
        foreach ($result as &$row) {
            $row->persentase_omset = $total_omset_all > 0 
                ? round(($row->total_omset / $total_omset_all) * 100, 1) 
                : 0;
            $row->persentase_hari = $total_hari_all > 0 
                ? round(($row->hari_kerja / $total_hari_all) * 100, 1) 
                : 0;
            
            // Calculate bensin_slip for this lapak
            $row->bensin_slip = $this->hitung_bensin_slip(
                (float) $row->bensin_asli,
                $row->metode_pembulatan ?? self::DEFAULT_METODE_PEMBULATAN,
                $row->uang_bensin_manual
            );
            $row->bensin_selisih = $row->bensin_slip - (float) $row->bensin_asli;
            
            // Get uang bersih alat untuk lapak ini
            $row->uang_bersih_alat = $this->get_uang_bersih_alat_lapak_karyawan(
                $row->lapak_id, 
                $karyawan_id, 
                $bulan, 
                $tahun
            );
        }
        
        return $result;
    }
    
    /**
     * Get uang bersih alat untuk karyawan di lapak tertentu
     */
    private function get_uang_bersih_alat_lapak_karyawan($lapak_id, $karyawan_id, $bulan, $tahun) {
        
        $this->db->select('COALESCE(SUM(jumlah), 0) as total');
        $this->db->from('uang_bersih_alat_lapak');
        $this->db->where('lapak_id', $lapak_id);
        $this->db->where('karyawan_id', $karyawan_id);
        $this->db->where('bulan', $bulan);
        $this->db->where('tahun', $tahun);
        
        $result = $this->db->get()->row();
        return $result ? (float) $result->total : 0;
    }
    
    /**
     * Get Riwayat Lapak yang Ditugaskan dalam Periode
     */
    public function get_riwayat_lapak_periode($karyawan_id, $bulan, $tahun) {
        
        $this->db->select('DISTINCT(kh.lapak_id), l.kode_lapak, l.nama_lapak, l.jenis_lokasi, l.alamat, l.metode_pembulatan');
        $this->db->from('kehadiran kh');
        $this->db->join('lapak l', 'kh.lapak_id = l.id', 'left');
        $this->db->where('kh.karyawan_id', $karyawan_id);
        $this->db->where('MONTH(kh.tanggal)', $bulan);
        $this->db->where('YEAR(kh.tanggal)', $tahun);
        $this->db->where('kh.lapak_id IS NOT NULL');
        $this->db->order_by('l.nama_lapak', 'ASC');
        
        return $this->db->get()->result();
    }
    
    /**
     * Get Lapak Utama Karyawan (penugasan tetap aktif)
     */
    public function get_lapak_utama($karyawan_id) {
        
        $this->db->select('
            l.*,
            pl.tanggal_mulai,
            pl.jenis_penugasan,
            pl.status as status_penugasan
        ');
        $this->db->from('penugasan_lapak pl');
        $this->db->join('lapak l', 'pl.lapak_id = l.id');
        $this->db->where('pl.karyawan_id', $karyawan_id);
        $this->db->where('pl.status', 'aktif');
        $this->db->where('pl.jenis_penugasan', 'tetap');
        $this->db->order_by('pl.tanggal_mulai', 'DESC');
        $this->db->limit(1);
        
        return $this->db->get()->row();
    }
    
    /**
     * Get Detail Kehadiran per Hari dengan Info Lapak
     */
    public function get_detail_kehadiran_lapak($karyawan_id, $bulan, $tahun) {
        
        $this->db->select('
            kh.id,
            kh.tanggal,
            kh.status,
            kh.omset_harian,
            kh.target_penjualan,
            kh.jam_masuk,
            kh.jam_keluar,
            kh.keterangan,
            kh.is_libur_massal,
            kh.lapak_id,
            l.kode_lapak,
            l.nama_lapak,
            l.jenis_lokasi,
            l.alamat as alamat_lapak
        ');
        $this->db->from('kehadiran kh');
        $this->db->join('lapak l', 'kh.lapak_id = l.id', 'left');
        $this->db->where('kh.karyawan_id', $karyawan_id);
        $this->db->where('MONTH(kh.tanggal)', $bulan);
        $this->db->where('YEAR(kh.tanggal)', $tahun);
        $this->db->order_by('kh.tanggal', 'ASC');
        
        return $this->db->get()->result();
    }
    
    /**
     * Get Summary Omset dari Tabel omset_lapak
     */
    public function get_omset_lapak_summary($karyawan_id, $bulan, $tahun) {
        
        $this->db->select('
            ol.lapak_id,
            l.kode_lapak,
            l.nama_lapak,
            l.jenis_lokasi,
            COUNT(*) as total_hari,
            SUM(ol.omset_harian) as total_omset,
            SUM(ol.jumlah_porsi) as total_porsi,
            AVG(ol.omset_harian) as rata_omset,
            AVG(ol.jumlah_porsi) as rata_porsi
        ');
        $this->db->from('omset_lapak ol');
        $this->db->join('lapak l', 'ol.lapak_id = l.id');
        $this->db->where('ol.karyawan_id', $karyawan_id);
        $this->db->where('MONTH(ol.tanggal)', $bulan);
        $this->db->where('YEAR(ol.tanggal)', $tahun);
        $this->db->group_by('ol.lapak_id');
        $this->db->order_by('total_omset', 'DESC');
        
        return $this->db->get()->result();
    }
    
    // ============================================
    // PROSES GAJI - v3.2 WITH ROUNDED FUEL
    // ============================================
    
    /**
     * Generate Kode Gaji
     */
    public function generate_kode_gaji($bulan, $tahun) {
        
        $this->db->select('COUNT(*) + 1 as urut');
        $this->db->where('bulan', $bulan);
        $this->db->where('tahun', $tahun);
        $result = $this->db->get($this->table)->row();
        
        $urut = str_pad($result->urut, 4, '0', STR_PAD_LEFT);
        $bulan_str = str_pad($bulan, 2, '0', STR_PAD_LEFT);
        
        return 'GJ' . $tahun . $bulan_str . $urut;
    }
    
    /**
     * Hitung Komponen Gaji untuk Satu Karyawan
     * UPDATED v3.2: Uses rounded fuel allowance (bensin_slip)
     * 
     * FORMULA:
     * gaji_bersih = gaji_pokok_bersih 
     *             + total_uang_bensin (ROUNDED)
     *             + total_bonus_omset
     *             + total_uang_bersih_alat
     *             + bonus_tidak_libur (MAX 50000)
     *             - potongan_libur
     *             - potongan_alpha
     *             - potongan_pinjaman
     *             - potongan_lainnya
     */
    public function hitung_komponen_gaji($karyawan_id, $bulan, $tahun) {
        
        // Get data karyawan dan divisi
        $this->db->select('
            k.*,
            d.nama_divisi,
            d.kode_divisi,
            d.gaji_pokok_bulanan as divisi_gaji_pokok,
            d.gaji_pokok_harian as divisi_gaji_harian,
            d.uang_bensin_per_km
        ');
        $this->db->from('karyawan k');
        $this->db->join('divisi d', 'k.divisi_id = d.id');
        $this->db->where('k.id', $karyawan_id);
        $karyawan = $this->db->get()->row();
        
        if (!$karyawan) {
            return null;
        }
        
        // Get lapak utama
        $lapak_utama = $this->get_lapak_utama($karyawan_id);
        
        // Get gaji pokok dengan priority logic
        $gaji_info = $this->get_gaji_pokok_calculated($karyawan_id);
        
        // Get or create rekap libur
        $rekap_libur = $this->get_or_create_rekap_libur($karyawan_id, $bulan, $tahun);
        
        // Get rekap kehadiran for hari kerja count
        $this->db->select("
            COUNT(CASE WHEN status = 'kerja' THEN 1 END) as total_kerja,
            COUNT(CASE WHEN status = 'libur_massal' OR is_libur_massal = 1 THEN 1 END) as total_libur_massal,
            COALESCE(SUM(omset_harian), 0) as total_omset,
            COALESCE(SUM(target_penjualan), 0) as total_penjualan_pcs,
            COUNT(DISTINCT lapak_id) as jumlah_lapak_berbeda
        ");
        $this->db->from('kehadiran');
        $this->db->where('karyawan_id', $karyawan_id);
        $this->db->where('MONTH(tanggal)', $bulan);
        $this->db->where('YEAR(tanggal)', $tahun);
        $kehadiran = $this->db->get()->row();
        
        // Kalkulasi
        $komponen = new stdClass();
        
        // Data dasar
        $komponen->karyawan_id = $karyawan_id;
        $komponen->nama_karyawan = $karyawan->nama_lengkap;
        $komponen->nik = $karyawan->nik;
        $komponen->nama_divisi = $karyawan->nama_divisi;
        $komponen->divisi_id = $karyawan->divisi_id;
        $komponen->status_karyawan = $karyawan->status_karyawan;
        $komponen->jarak_km = $lapak_utama ? (float) ($lapak_utama->jarak_dari_gudang_km ?? 0) : 0;
        
        // Gaji pokok dengan priority
        $komponen->gaji_pokok_bulanan = $gaji_info->gaji_pokok_bulanan;
        $komponen->gaji_pokok_harian = $gaji_info->gaji_pokok_harian;
        $komponen->gaji_source = $gaji_info->source;
        
        // Info Lapak
        $komponen->lapak_id = $lapak_utama ? $lapak_utama->id : null;
        $komponen->nama_lapak = $lapak_utama ? $lapak_utama->nama_lapak : null;
        $komponen->kode_lapak = $lapak_utama ? $lapak_utama->kode_lapak : null;
        $komponen->jenis_lokasi_lapak = $lapak_utama ? $lapak_utama->jenis_lokasi : null;
        $komponen->jumlah_lapak_berbeda = $kehadiran->jumlah_lapak_berbeda ?? 0;
        
        // Kehadiran dari rekap_libur
        $komponen->total_hari_kerja = (int) ($kehadiran->total_kerja ?? 0);
        $komponen->total_sakit = (int) ($rekap_libur->total_sakit ?? 0);
        $komponen->total_izin = (int) ($rekap_libur->total_izin ?? 0);
        $komponen->total_alpha = (int) ($rekap_libur->total_alpha ?? 0);
        $komponen->total_libur_massal = (int) ($rekap_libur->total_libur_massal ?? $kehadiran->total_libur_massal ?? 0);
        
        // Jatah libur info
        $komponen->jatah_libur = (int) ($rekap_libur->jatah_libur ?? self::JATAH_LIBUR_DEFAULT);
        $komponen->total_libur_digunakan = (int) ($rekap_libur->total_libur_digunakan ?? ($komponen->total_sakit + $komponen->total_izin));
        $komponen->sisa_jatah = (int) ($rekap_libur->sisa_jatah ?? max(0, $komponen->jatah_libur - $komponen->total_libur_digunakan));
        $komponen->libur_melebihi_jatah = (int) ($rekap_libur->libur_melebihi_jatah ?? max(0, $komponen->total_libur_digunakan - $komponen->jatah_libur));
        
        // Hitung hari kerja efektif (kerja + libur_massal)
        $komponen->total_hari_kerja_efektif = $komponen->total_hari_kerja + $komponen->total_libur_massal;
        
        // Gaji pokok bersih = gaji pokok bulanan (fixed)
        $komponen->gaji_pokok_bersih = $komponen->gaji_pokok_bulanan;
        
        // Bonus omset bulanan (dari tabel bonus_bulanan)
        $this->db->select('id, bonus_amount, total_omset_bulanan, nama_target, target_tercapai');
        $this->db->where('karyawan_id', $karyawan_id);
        $this->db->where('bulan', $bulan);
        $this->db->where('tahun', $tahun);
        $bonus = $this->db->get('bonus_bulanan')->row();
        $komponen->total_bonus_omset = $bonus ? (float) $bonus->bonus_amount : 0;
        $komponen->bonus_bulanan_id = $bonus ? $bonus->id : null;
        $komponen->bonus_nama_target = $bonus ? $bonus->nama_target : null;
        $komponen->bonus_target_tercapai = $bonus ? $bonus->target_tercapai : 0;
        
        // ============================================
        // UANG BENSIN - v3.2 WITH ROUNDING
        // ============================================
        
        // Get full bensin info
        $info_bensin = $this->get_info_bensin_karyawan($karyawan_id);
        
        if ($info_bensin) {
            // Use rounded value (bensin_slip) for payroll
            $komponen->total_uang_bensin = $info_bensin->bensin_slip;
            
            // Store additional bensin info for reference/display
            $komponen->uang_bensin_asli = $info_bensin->bensin_asli;
            $komponen->uang_bensin_slip = $info_bensin->bensin_slip;
            $komponen->metode_pembulatan = $info_bensin->metode_pembulatan;
            $komponen->metode_pembulatan_label = $info_bensin->metode_label;
            $komponen->bensin_selisih = $info_bensin->selisih;
            
            // Additional BBM details
            $komponen->bensin_km_awal = $info_bensin->km_awal;
            $komponen->bensin_km_akhir = $info_bensin->km_akhir;
            $komponen->bensin_total_km = $info_bensin->total_km;
        } else {
            // Fallback if no bensin info
            $komponen->total_uang_bensin = 0;
            $komponen->uang_bensin_asli = 0;
            $komponen->uang_bensin_slip = 0;
            $komponen->metode_pembulatan = self::DEFAULT_METODE_PEMBULATAN;
            $komponen->metode_pembulatan_label = 'Default';
            $komponen->bensin_selisih = 0;
            $komponen->bensin_km_awal = 0;
            $komponen->bensin_km_akhir = 0;
            $komponen->bensin_total_km = 0;
        }
        
        // Uang bersih alat
        $komponen->total_uang_bersih_alat = $this->get_total_uang_bersih_alat($karyawan_id, $bulan, $tahun);
        
        // ============================================
        // BONUS & POTONGAN LIBUR - FIXED v3.1
        // ============================================
        
        // Bonus tidak libur (dari rekap_libur_bulanan) - ENFORCE MAX 50000
        $raw_bonus = (float) ($rekap_libur->bonus_tidak_libur ?? 0);
        $komponen->bonus_tidak_libur = min($raw_bonus, self::MAX_BONUS_TIDAK_LIBUR);
        
        // Potongan libur (melebihi jatah)
        $komponen->potongan_libur = (float) ($rekap_libur->potongan_libur ?? 0);
        
        // Potongan alpha (selalu potongan)
        $komponen->potongan_alpha = (float) ($rekap_libur->potongan_alpha ?? 0);
        
        // Total potongan kehadiran
        $komponen->potongan_kehadiran = $komponen->potongan_libur + $komponen->potongan_alpha;
        
        // Rekap libur ID for FK
        $komponen->rekap_libur_id = $rekap_libur ? $rekap_libur->id : null;
        
        // ============================================
        // POTONGAN LAIN (pinjaman, dll)
        // ============================================
        
        $this->db->select('COALESCE(SUM(pot.jumlah), 0) as potongan_pinjaman');
$this->db->from('potongan pot');
$this->db->join('pinjaman p', 'pot.pinjaman_id = p.id', 'left');
$this->db->where('pot.karyawan_id', $karyawan_id);
$this->db->where('pot.bulan', $bulan);
$this->db->where('pot.tahun', $tahun);
$this->db->where('pot.jenis_potongan', 'pinjaman');
$this->db->group_start();
$this->db->where('p.status', 'aktif');
$this->db->or_where('p.id IS NULL');
$this->db->group_end();
$potongan_pinjaman_result = $this->db->get()->row();

// Potongan lainnya (non-pinjaman)
$this->db->select('COALESCE(SUM(jumlah), 0) as potongan_lainnya');
$this->db->from('potongan');
$this->db->where('karyawan_id', $karyawan_id);
$this->db->where('bulan', $bulan);
$this->db->where('tahun', $tahun);
$this->db->where_not_in('jenis_potongan', ['pinjaman', 'kasbon']);
$potongan_lainnya_result = $this->db->get()->row();

$komponen->potongan_pinjaman = (float) ($potongan_pinjaman_result->potongan_pinjaman ?? 0);
$komponen->potongan_lainnya = (float) ($potongan_lainnya_result->potongan_lainnya ?? 0);
        
        // ============================================
        // TOTAL PENDAPATAN & GAJI BERSIH
        // ============================================
        
        // Total pendapatan = semua komponen positif
        // NOTE: Uses total_uang_bensin which is now the ROUNDED value (bensin_slip)
        $komponen->total_pendapatan = $komponen->gaji_pokok_bersih 
                                     + $komponen->total_uang_bensin 
                                     + $komponen->total_bonus_omset
                                     + $komponen->total_uang_bersih_alat
                                     + $komponen->bonus_tidak_libur;
        
        // Total semua potongan
        $komponen->total_potongan = $komponen->potongan_libur 
                                   + $komponen->potongan_alpha
                                   + $komponen->potongan_pinjaman 
                                   + $komponen->potongan_lainnya;
        
        // Gaji bersih = total pendapatan - total potongan
        $komponen->gaji_bersih = $komponen->total_pendapatan - $komponen->total_potongan;
        
        // Total omset dan penjualan (untuk referensi)
        $komponen->total_omset = (float) ($kehadiran->total_omset ?? 0);
        $komponen->total_penjualan_pcs = (int) ($kehadiran->total_penjualan_pcs ?? 0);
        
        // Breakdown per lapak
        $komponen->breakdown_lapak = $this->get_breakdown_per_lapak($karyawan_id, $bulan, $tahun);
        
        // Rekap libur object
        $komponen->rekap_libur = $rekap_libur;
        
        // Info bensin object
        $komponen->info_bensin = $info_bensin;
        
        // Load pinjaman info
        $this->load->model('Pinjaman_model');
        $komponen->total_sisa_hutang = $this->Pinjaman_model->get_total_sisa_hutang($karyawan_id);
        $komponen->pinjaman_aktif = $this->Pinjaman_model->get_pinjaman_aktif_karyawan($karyawan_id);
        
        return $komponen;
    }
    
    /**
     * Proses Gaji untuk Satu Karyawan
     * UPDATED v3.2: Uses rounded fuel allowance
     */
    public function proses_gaji_karyawan($karyawan_id, $bulan, $tahun, $overwrite = false) {
        
        // Hitung komponen gaji
        $komponen = $this->hitung_komponen_gaji($karyawan_id, $bulan, $tahun);
        
        if (!$komponen) {
            throw new Exception('Data karyawan tidak ditemukan');
        }
        
        // Cek existing
        $existing = $this->get_by_karyawan_periode($karyawan_id, $bulan, $tahun);
        
        // Prepare data
        $data = array(
            'karyawan_id' => $karyawan_id,
            'bulan' => $bulan,
            'tahun' => $tahun,
            'gaji_pokok_harian' => $komponen->gaji_pokok_harian,
            'total_hari_kerja' => $komponen->total_hari_kerja,
            'total_hari_libur_massal' => $komponen->total_libur_massal,
            'gaji_pokok_bersih' => $komponen->gaji_pokok_bersih,
            
            // Bonus
            'total_bonus_omset' => $komponen->total_bonus_omset,
            'bonus_bulanan_id' => $komponen->bonus_bulanan_id,
            'total_uang_bensin' => $komponen->total_uang_bensin,  // This is now ROUNDED value
            'total_uang_bersih_alat' => $komponen->total_uang_bersih_alat,
            'bonus_tidak_libur' => $komponen->bonus_tidak_libur,
            
            // Potongan
            'potongan_libur' => $komponen->potongan_libur,
            'potongan_alpha' => $komponen->potongan_alpha,
            'potongan_pinjaman' => $komponen->potongan_pinjaman,
            'potongan_lainnya' => $komponen->potongan_lainnya,
            
            // Totals
            'total_pendapatan' => $komponen->total_pendapatan,
            'total_potongan' => $komponen->total_potongan,
            'gaji_bersih' => $komponen->gaji_bersih,
            
            // References
            'rekap_libur_id' => $komponen->rekap_libur_id,
            
            'status' => 'draft',
            'created_by' => $this->session->userdata('user_id')
        );
        
        $result = array(
            'gaji_bersih' => $komponen->gaji_bersih,
            'lapak_utama' => $komponen->nama_lapak,
            'jumlah_lapak' => $komponen->jumlah_lapak_berbeda,
            'gaji_source' => $komponen->gaji_source,
            'bonus_tidak_libur' => $komponen->bonus_tidak_libur,
            'potongan_libur' => $komponen->potongan_libur,
            'potongan_alpha' => $komponen->potongan_alpha,
            // v3.2: Include fuel rounding info
            'uang_bensin_asli' => $komponen->uang_bensin_asli,
            'uang_bensin_slip' => $komponen->uang_bensin_slip,
            'metode_pembulatan' => $komponen->metode_pembulatan,
            'bensin_selisih' => $komponen->bensin_selisih
        );
        
        if ($existing) {
            if ($overwrite || $existing->status == 'draft') {
                $this->update($existing->id, $data);
                $result['id'] = $existing->id;
                $result['action'] = 'updated';
            } else {
                throw new Exception('Data sudah ada dengan status ' . $existing->status);
            }
        } else {
            $data['kode_gaji'] = $this->generate_kode_gaji($bulan, $tahun);
            $result['id'] = $this->insert($data);
            $result['action'] = 'inserted';
        }
        
        return $result;
    }
    
    /**
     * Preview Proses Gaji dengan Info Lapak
     * UPDATED v3.2: Includes fuel rounding info in preview
     */
    public function preview_proses($bulan, $tahun, $karyawan_ids = 'all', $divisi_id = null, $lapak_id = null) {
        
        // Get karyawan list
        $this->db->select('
            k.*,
            d.nama_divisi,
            d.gaji_pokok_harian as divisi_gaji_harian,
            d.uang_bensin_per_km,
            l.nama_lapak,
            l.kode_lapak,
            l.metode_pembulatan
        ');
        $this->db->from('karyawan k');
        $this->db->join('divisi d', 'd.id = k.divisi_id', 'left');
        $this->db->join('penugasan_lapak pl', 'pl.karyawan_id = k.id AND pl.status = "aktif" AND pl.jenis_penugasan = "tetap"', 'left');
        $this->db->join('lapak l', 'pl.lapak_id = l.id', 'left');
        $this->db->where('k.status', 'aktif');
        
        if ($karyawan_ids !== 'all' && is_array($karyawan_ids) && !empty($karyawan_ids)) {
            $this->db->where_in('k.id', $karyawan_ids);
        }
        
        if (!empty($divisi_id)) {
            $this->db->where('k.divisi_id', $divisi_id);
        }
        
        if (!empty($lapak_id)) {
            $this->db->where('pl.lapak_id', $lapak_id);
        }
        
        $this->db->group_by('k.id');
        $this->db->order_by('k.nama_lengkap', 'ASC');
        $karyawan_list = $this->db->get()->result();
        
        $result = array();
        $total_pendapatan = 0;
        $total_potongan = 0;
        $total_gaji_bersih = 0;
        $total_bonus_tidak_libur = 0;
        $total_bensin_asli = 0;
        $total_bensin_slip = 0;
       foreach ($karyawan_list as $karyawan) {
    $komponen = $this->hitung_komponen_gaji($karyawan->id, $bulan, $tahun);
    
    if (!$komponen) {
        continue;
    }

    // Validasi ulang potongan pinjaman (safety check)
    $potongan_pinjaman_valid = $this->get_potongan_pinjaman_aktif($karyawan->id, $bulan, $tahun);
    if ($komponen->potongan_pinjaman != $potongan_pinjaman_valid) {
        // Log discrepancy
        log_message('warning', "Potongan pinjaman mismatch untuk karyawan {$karyawan->id}: DB={$komponen->potongan_pinjaman}, Valid={$potongan_pinjaman_valid}");
        
        // Use the valid value
        $komponen->potongan_pinjaman = $potongan_pinjaman_valid;
        
        // Recalculate totals
        $komponen->total_potongan = $komponen->potongan_libur 
                                   + $komponen->potongan_alpha
                                   + $komponen->potongan_pinjaman 
                                   + $komponen->potongan_lainnya;
        
        $komponen->gaji_bersih = $komponen->total_pendapatan - $komponen->total_potongan;
    }
    
    $existing = $this->get_by_karyawan_periode($karyawan->id, $bulan, $tahun);
            
            $item = array(
                'karyawan_id' => $karyawan->id,
                'nik' => $karyawan->nik,
                'nama_karyawan' => $karyawan->nama_lengkap,
                'divisi_id' => $karyawan->divisi_id,
                'nama_divisi' => $komponen->nama_divisi,
                'status_karyawan' => $komponen->status_karyawan,
                
                // Info Lapak
                'lapak_id' => $komponen->lapak_id,
                'nama_lapak' => $komponen->nama_lapak,
                'kode_lapak' => $komponen->kode_lapak,
                'jenis_lokasi_lapak' => $komponen->jenis_lokasi_lapak,
                'jumlah_lapak_berbeda' => $komponen->jumlah_lapak_berbeda,
                
                // Kehadiran
                'total_hari_kerja' => $komponen->total_hari_kerja,
                'total_sakit' => $komponen->total_sakit,
                'total_izin' => $komponen->total_izin,
                'total_alpha' => $komponen->total_alpha,
                'total_libur_massal' => $komponen->total_libur_massal,
                
                // Jatah Libur
                'jatah_libur' => $komponen->jatah_libur,
                'total_libur_digunakan' => $komponen->total_libur_digunakan,
                'sisa_jatah' => $komponen->sisa_jatah,
                'libur_melebihi_jatah' => $komponen->libur_melebihi_jatah,
                
                // Gaji
                'gaji_pokok_bulanan' => $komponen->gaji_pokok_bulanan,
                'gaji_pokok_harian' => $komponen->gaji_pokok_harian,
                'gaji_source' => $komponen->gaji_source,
                'gaji_pokok_bersih' => $komponen->gaji_pokok_bersih,
                
                // Bonus
                'total_bonus_omset' => $komponen->total_bonus_omset,
                'bonus_nama_target' => $komponen->bonus_nama_target,
                'total_uang_bensin' => $komponen->total_uang_bensin,
                'total_uang_bersih_alat' => $komponen->total_uang_bersih_alat,
                'bonus_tidak_libur' => $komponen->bonus_tidak_libur,
                
                // v3.2: Fuel rounding info
                'uang_bensin_asli' => $komponen->uang_bensin_asli,
                'uang_bensin_slip' => $komponen->uang_bensin_slip,
                'metode_pembulatan' => $komponen->metode_pembulatan,
                'metode_pembulatan_label' => $komponen->metode_pembulatan_label,
                'bensin_selisih' => $komponen->bensin_selisih,
                
                // Potongan
                'potongan_libur' => $komponen->potongan_libur,
                'potongan_alpha' => $komponen->potongan_alpha,
                'potongan_pinjaman' => $komponen->potongan_pinjaman,
                'potongan_lainnya' => $komponen->potongan_lainnya,
                'total_potongan' => $komponen->total_potongan,
                
                // Total
                'total_pendapatan' => $komponen->total_pendapatan,
                'gaji_bersih' => $komponen->gaji_bersih,
                
                // Omset
                'total_omset' => $komponen->total_omset,
                'total_penjualan_pcs' => $komponen->total_penjualan_pcs,
                
                // Status
                'status_existing' => $existing ? 'update' : 'new',
                'existing_status' => $existing ? $existing->status : null,
                'existing_id' => $existing ? $existing->id : null
            );
            
            $result[] = $item;
            
            $total_pendapatan += $komponen->total_pendapatan;
            $total_potongan += $komponen->total_potongan;
            $total_gaji_bersih += $komponen->gaji_bersih;
            $total_bonus_tidak_libur += $komponen->bonus_tidak_libur;
            $total_bensin_asli += $komponen->uang_bensin_asli;
            $total_bensin_slip += $komponen->uang_bensin_slip;
        }
        
        return array(
            'success' => true,
            'data' => $result,
            'summary' => array(
                'total_karyawan' => count($result),
                'total_pendapatan' => $total_pendapatan,
                'total_potongan' => $total_potongan,
                'total_gaji_bersih' => $total_gaji_bersih,
                'total_bonus_tidak_libur' => $total_bonus_tidak_libur,
                // v3.2: Fuel rounding summary
                'total_bensin_asli' => $total_bensin_asli,
                'total_bensin_slip' => $total_bensin_slip,
                'total_bensin_selisih' => $total_bensin_slip - $total_bensin_asli
            )
        );
    }
    
    /**
     * Eksekusi Proses Gaji
     */
    public function eksekusi_proses($bulan, $tahun, $karyawan_ids = 'all', $divisi_id = null, $overwrite = false, $lapak_id = null) {
        
        $preview = $this->preview_proses($bulan, $tahun, $karyawan_ids, $divisi_id, $lapak_id);
        
        $result = array(
            'success' => 0,
            'updated' => 0,
            'skipped' => 0,
            'failed' => 0,
            'total' => count($preview['data'])
        );
        
        $this->db->trans_start();
        
        foreach ($preview['data'] as $item) {
            try {
                $proses = $this->proses_gaji_karyawan($item['karyawan_id'], $bulan, $tahun, $overwrite);
                
                if ($proses['action'] === 'inserted') {
                    $result['success']++;
                } else if ($proses['action'] === 'updated') {
                    $result['updated']++;
                }
            } catch (Exception $e) {
                if (strpos($e->getMessage(), 'Data sudah ada') !== false) {
                    $result['skipped']++;
                } else {
                    $result['failed']++;
                }
            }
        }
        
        $this->db->trans_complete();
        
        return $result;
    }
    
    // ============================================
    // STATISTIK DENGAN LAPAK
    // ============================================
    
    /**
     * Get Statistik Penggajian dengan Info Lapak
     */
    public function get_statistik_penggajian($bulan, $tahun) {
        
        $this->db->select('
            COUNT(*) as total_karyawan,
            SUM(gaji_pokok_bersih) as total_gaji_pokok,
            SUM(total_bonus_omset) as total_bonus,
            SUM(total_uang_bensin) as total_bensin,
            SUM(total_uang_bersih_alat) as total_bersih_alat,
            SUM(bonus_tidak_libur) as total_bonus_tidak_libur,
            SUM(total_pendapatan) as total_pendapatan,
            SUM(potongan_libur) as total_potongan_libur,
            SUM(potongan_alpha) as total_potongan_alpha,
            SUM(total_potongan) as total_potongan,
            SUM(gaji_bersih) as total_gaji_bersih,
            SUM(CASE WHEN status = "draft" THEN 1 ELSE 0 END) as draft_count,
            SUM(CASE WHEN status = "approved" THEN 1 ELSE 0 END) as approved_count,
            SUM(CASE WHEN status = "paid" THEN 1 ELSE 0 END) as paid_count,
            SUM(CASE WHEN status = "sent" THEN 1 ELSE 0 END) as sent_count
        ');
        $this->db->where('bulan', $bulan);
        $this->db->where('tahun', $tahun);
        
        $result = $this->db->get($this->table)->row();
        
        if (!$result) {
            $result = new stdClass();
        }
        
        $result->total_karyawan = (int) ($result->total_karyawan ?? 0);
        $result->total_gaji_pokok = (float) ($result->total_gaji_pokok ?? 0);
        $result->total_bonus = (float) ($result->total_bonus ?? 0);
        $result->total_bensin = (float) ($result->total_bensin ?? 0);
        $result->total_bersih_alat = (float) ($result->total_bersih_alat ?? 0);
        $result->total_bonus_tidak_libur = (float) ($result->total_bonus_tidak_libur ?? 0);
        $result->total_pendapatan = (float) ($result->total_pendapatan ?? 0);
        $result->total_potongan_libur = (float) ($result->total_potongan_libur ?? 0);
        $result->total_potongan_alpha = (float) ($result->total_potongan_alpha ?? 0);
        $result->total_potongan = (float) ($result->total_potongan ?? 0);
        $result->total_gaji_bersih = (float) ($result->total_gaji_bersih ?? 0);
        $result->draft_count = (int) ($result->draft_count ?? 0);
        $result->approved_count = (int) ($result->approved_count ?? 0);
        $result->paid_count = (int) ($result->paid_count ?? 0);
        $result->sent_count = (int) ($result->sent_count ?? 0);
        
        // Statistik per lapak
        $result->stats_per_lapak = $this->get_statistik_per_lapak($bulan, $tahun);
        
        // Statistik per status karyawan
        $result->stats_per_status = $this->get_statistik_per_status_karyawan($bulan, $tahun);
        
        return $result;
    }
    
    /**
     * Get Statistik Penggajian per Status Karyawan
     */
    public function get_statistik_per_status_karyawan($bulan, $tahun) {
        
        $this->db->select('
            k.status_karyawan,
            COUNT(DISTINCT p.karyawan_id) as jumlah_karyawan,
            SUM(p.gaji_bersih) as total_gaji,
            SUM(p.bonus_tidak_libur) as total_bonus_tidak_libur,
            SUM(p.total_uang_bensin) as total_bensin,
            AVG(p.gaji_bersih) as rata_gaji
        ');
        $this->db->from($this->table . ' p');
        $this->db->join('karyawan k', 'p.karyawan_id = k.id');
        $this->db->where('p.bulan', $bulan);
        $this->db->where('p.tahun', $tahun);
        $this->db->group_by('k.status_karyawan');
        $this->db->order_by('total_gaji', 'DESC');
        
        return $this->db->get()->result();
    }
    
    /**
     * Get Statistik Penggajian per Lapak
     */
    public function get_statistik_per_lapak($bulan, $tahun) {
        
        $this->db->select('
            l.id as lapak_id,
            l.kode_lapak,
            l.nama_lapak,
            l.jenis_lokasi,
            l.metode_pembulatan,
            COUNT(DISTINCT p.karyawan_id) as jumlah_karyawan,
            SUM(p.gaji_bersih) as total_gaji,
            SUM(p.total_bonus_omset) as total_bonus,
            SUM(p.bonus_tidak_libur) as total_bonus_tidak_libur,
            SUM(p.total_uang_bensin) as total_bensin,
            AVG(p.gaji_bersih) as rata_gaji
        ');
        $this->db->from($this->table . ' p');
        $this->db->join('karyawan k', 'p.karyawan_id = k.id');
        $this->db->join('penugasan_lapak pl', 'pl.karyawan_id = k.id AND pl.status = "aktif"', 'left');
        $this->db->join('lapak l', 'pl.lapak_id = l.id', 'left');
        $this->db->where('p.bulan', $bulan);
        $this->db->where('p.tahun', $tahun);
        $this->db->group_by('l.id');
        $this->db->order_by('total_gaji', 'DESC');
        
        return $this->db->get()->result();
    }
    
    /**
     * Get Summary Gaji per Lapak (detail)
     */
    public function get_summary_gaji_lapak($lapak_id, $bulan, $tahun) {
        
        $this->db->select('
            l.id as lapak_id,
            l.kode_lapak,
            l.nama_lapak,
            l.jenis_lokasi,
            l.alamat,
            l.metode_pembulatan,
            COUNT(p.id) as jumlah_karyawan,
            SUM(p.gaji_pokok_bersih) as total_gaji_pokok,
            SUM(p.total_bonus_omset) as total_bonus,
            SUM(p.total_uang_bensin) as total_bensin,
            SUM(p.total_uang_bersih_alat) as total_bersih_alat,
            SUM(p.bonus_tidak_libur) as total_bonus_tidak_libur,
            SUM(p.total_potongan) as total_potongan,
            SUM(p.gaji_bersih) as total_gaji_bersih,
            AVG(p.gaji_bersih) as rata_gaji
        ');
        $this->db->from($this->table . ' p');
        $this->db->join('karyawan k', 'p.karyawan_id = k.id');
        $this->db->join('penugasan_lapak pl', 'pl.karyawan_id = k.id AND pl.status = "aktif"');
        $this->db->join('lapak l', 'pl.lapak_id = l.id');
        $this->db->where('pl.lapak_id', $lapak_id);
        $this->db->where('p.bulan', $bulan);
        $this->db->where('p.tahun', $tahun);
        $this->db->group_by('l.id');
        
        return $this->db->get()->row();
    }
    
    /**
     * Get Progress Proses Gaji
     */
    public function get_progress_proses($bulan, $tahun) {
        
        $this->db->where('status', 'aktif');
        $total_karyawan = $this->db->count_all_results('karyawan');
        
        $this->db->where('bulan', $bulan);
        $this->db->where('tahun', $tahun);
        $sudah_proses = $this->db->count_all_results($this->table);
        
        $result = new stdClass();
        $result->total_karyawan = $total_karyawan;
        $result->sudah_proses = $sudah_proses;
        $result->belum_proses = $total_karyawan - $sudah_proses;
        $result->persentase = $total_karyawan > 0 ? round(($sudah_proses / $total_karyawan) * 100, 1) : 0;
        
        return $result;
    }
    
    /**
     * Get Riwayat Gaji Karyawan dengan Info Lapak
     */
    public function get_riwayat_gaji_karyawan($karyawan_id, $limit = 6) {
        
        $this->db->select('p.*, bb.nama_target, bb.total_omset_bulanan');
        $this->db->from($this->table . ' p');
        $this->db->join('bonus_bulanan bb', 'p.bonus_bulanan_id = bb.id', 'left');
        $this->db->where('p.karyawan_id', $karyawan_id);
        $this->db->order_by('p.tahun', 'DESC');
        $this->db->order_by('p.bulan', 'DESC');
        $this->db->limit($limit);
        
        $result = $this->db->get()->result();
        
        foreach ($result as &$row) {
            $row->breakdown_lapak = $this->get_breakdown_per_lapak($karyawan_id, $row->bulan, $row->tahun);
        }
        
        return $result;
    }
    
    /**
     * Get Summary Gaji per Bulan (untuk grafik)
     */
    public function get_summary_gaji_per_bulan($tahun) {
        
        $this->db->select('
            bulan,
            COUNT(*) as total_karyawan,
            SUM(gaji_bersih) as total_gaji,
            SUM(total_bonus_omset) as total_bonus,
            SUM(bonus_tidak_libur) as total_bonus_tidak_libur,
            SUM(total_uang_bensin) as total_bensin,
            AVG(gaji_bersih) as rata_rata_gaji
        ');
        $this->db->where('tahun', $tahun);
        $this->db->group_by('bulan');
        $this->db->order_by('bulan', 'ASC');
        
        return $this->db->get($this->table)->result();
    }
    
    // ============================================
    // LAPAK HELPER METHODS
    // ============================================
    
    /**
     * Get Daftar Lapak untuk Filter
     */
    public function get_lapak_list() {
        
        $this->db->select('id, kode_lapak, nama_lapak, jenis_lokasi, metode_pembulatan');
        $this->db->where('is_active', 1);
        $this->db->order_by('nama_lapak', 'ASC');
        
        return $this->db->get('lapak')->result();
    }
    
    /**
     * Get Karyawan by Lapak
     */
    public function get_karyawan_by_lapak($lapak_id) {
        
        $this->db->select('
            k.id, k.nik, k.nama_lengkap, k.no_hp, k.status_karyawan,
            d.nama_divisi, pl.jenis_penugasan
        ');
        $this->db->from('karyawan k');
        $this->db->join('divisi d', 'k.divisi_id = d.id', 'left');
        $this->db->join('penugasan_lapak pl', 'pl.karyawan_id = k.id AND pl.status = "aktif"');
        $this->db->where('pl.lapak_id', $lapak_id);
        $this->db->where('k.status', 'aktif');
        $this->db->order_by('k.nama_lengkap', 'ASC');
        
        return $this->db->get()->result();
    }
    
    /**
     * Get Ranking Lapak berdasarkan Total Gaji
     */
    public function get_ranking_lapak_gaji($bulan, $tahun, $limit = 10) {
        
        $this->db->select('
            l.id as lapak_id,
            l.kode_lapak,
            l.nama_lapak,
            l.jenis_lokasi,
            l.metode_pembulatan,
            COUNT(DISTINCT p.karyawan_id) as jumlah_karyawan,
            SUM(p.gaji_bersih) as total_gaji,
            SUM(p.total_bonus_omset) as total_bonus,
            SUM(p.bonus_tidak_libur) as total_bonus_tidak_libur,
            SUM(p.total_uang_bensin) as total_bensin,
            AVG(p.gaji_bersih) as rata_gaji
        ');
        $this->db->from($this->table . ' p');
        $this->db->join('karyawan k', 'p.karyawan_id = k.id');
        $this->db->join('penugasan_lapak pl', 'pl.karyawan_id = k.id AND pl.status = "aktif"');
        $this->db->join('lapak l', 'pl.lapak_id = l.id');
        $this->db->where('p.bulan', $bulan);
        $this->db->where('p.tahun', $tahun);
        $this->db->where('l.is_active', 1);
        $this->db->group_by('l.id');
        $this->db->order_by('total_gaji', 'DESC');
        $this->db->limit($limit);
        
        return $this->db->get()->result();
    }
    
    // ============================================
    // SLIP GAJI DENGAN INFO LAPAK
    // ============================================
    
    /**
     * Get Data untuk Slip Gaji dengan Detail Lapak
     */
    public function get_slip_gaji_data($penggajian_id) {
        
        $slip = $this->get_by_id($penggajian_id);
        
        if (!$slip) {
            return null;
        }
        
        // Detail kehadiran per hari dengan lapak
        $slip->detail_kehadiran = $this->get_detail_kehadiran_lapak(
            $slip->karyawan_id,
            $slip->bulan,
            $slip->tahun
        );
        
        // Summary omset dari tabel omset_lapak
        $slip->omset_per_lapak = $this->get_omset_lapak_summary(
            $slip->karyawan_id,
            $slip->bulan,
            $slip->tahun
        );
        
        // Potongan detail
        $slip->detail_potongan = $this->get_potongan_karyawan(
            $slip->karyawan_id,
            $slip->bulan,
            $slip->tahun
        );

        $slip->detail_pinjaman = $this->get_detail_potongan_pinjaman(
            $slip->karyawan_id,
            $slip->bulan,
            $slip->tahun
        );
        
        // Total sisa hutang
        $this->load->model('Pinjaman_model');
        $slip->total_sisa_hutang = $this->Pinjaman_model->get_total_sisa_hutang($slip->karyawan_id);
        
        // Info company
        $this->db->where_in('setting_key', ['company_name', 'company_address', 'company_phone', 'company_email']);
        $settings = $this->db->get('settings')->result();
        $slip->company = new stdClass();
        foreach ($settings as $s) {
            $key = $s->setting_key;
            $slip->company->$key = $s->setting_value;
        }
        
        return $slip;
    }
    
    // ============================================
    // POTONGAN
    // ============================================
    
    /**
     * Get All Potongan dengan Filter
     */
    public function get_all_potongan($filter = array()) {
        
        $this->db->select('
            p.*,
            k.nik,
            k.nama_lengkap as nama_karyawan,
            k.divisi_id,
            d.nama_divisi,
            u.nama_lengkap as created_by_name
        ');
        $this->db->from($this->table_potongan . ' p');
        $this->db->join('karyawan k', 'p.karyawan_id = k.id', 'left');
        $this->db->join('divisi d', 'k.divisi_id = d.id', 'left');
        $this->db->join('users u', 'p.created_by = u.id', 'left');
        
        if (!empty($filter['bulan'])) {
            $this->db->where('p.bulan', $filter['bulan']);
        }
        
        if (!empty($filter['tahun'])) {
            $this->db->where('p.tahun', $filter['tahun']);
        }
        
        if (!empty($filter['karyawan_id'])) {
            $this->db->where('p.karyawan_id', $filter['karyawan_id']);
        }
        
        if (!empty($filter['jenis_potongan'])) {
            $this->db->where('p.jenis_potongan', $filter['jenis_potongan']);
        }
        
        $this->db->order_by('p.created_at', 'DESC');
        
        return $this->db->get()->result();
    }
    
    /**
     * Get Potongan Karyawan per Periode
     */
    public function get_potongan_karyawan($karyawan_id, $bulan, $tahun) {
        
        $this->db->where('karyawan_id', $karyawan_id);
        $this->db->where('bulan', $bulan);
        $this->db->where('tahun', $tahun);
        $this->db->order_by('created_at', 'ASC');
        
        return $this->db->get($this->table_potongan)->result();
    }
    
    /**
     * Get Potongan by ID
     */
    public function get_potongan_by_id($id) {
        
        $this->db->select('
            p.*,
            k.nik,
            k.nama_lengkap as nama_karyawan,
            k.divisi_id,
            d.nama_divisi,
            u.nama_lengkap as created_by_name
        ');
        $this->db->from($this->table_potongan . ' p');
        $this->db->join('karyawan k', 'p.karyawan_id = k.id', 'left');
        $this->db->join('divisi d', 'k.divisi_id = d.id', 'left');
        $this->db->join('users u', 'p.created_by = u.id', 'left');
        $this->db->where('p.id', $id);
        
        return $this->db->get()->row();
    }
    
    /**
     * Insert Potongan
     */
    public function insert_potongan($data) {
        
        $data['created_at'] = date('Y-m-d H:i:s');
        
        if ($this->db->insert($this->table_potongan, $data)) {
            return $this->db->insert_id();
        }
        
        return false;
    }
    
    /**
     * Update Potongan
     */
    public function update_potongan($id, $data) {
        
        $data['updated_at'] = date('Y-m-d H:i:s');
        
        $this->db->where('id', $id);
        return $this->db->update($this->table_potongan, $data);
    }
    
    /**
     * Delete Potongan
     */
    public function delete_potongan($id) {
        
        $this->db->where('id', $id);
        return $this->db->delete($this->table_potongan);
    }
    
    /**
     * Get Statistik Potongan
     */
    public function get_statistik_potongan($filter = array()) {
        
        $this->db->select('
            COUNT(DISTINCT karyawan_id) as total_karyawan,
            COUNT(*) as total_potongan,
            COALESCE(SUM(jumlah), 0) as total_jumlah
        ');
        
        if (!empty($filter['bulan'])) {
            $this->db->where('bulan', $filter['bulan']);
        }
        
        if (!empty($filter['tahun'])) {
            $this->db->where('tahun', $filter['tahun']);
        }
        
        if (!empty($filter['karyawan_id'])) {
            $this->db->where('karyawan_id', $filter['karyawan_id']);
        }
        
        if (!empty($filter['jenis_potongan'])) {
            $this->db->where('jenis_potongan', $filter['jenis_potongan']);
        }
        
        $result = $this->db->get($this->table_potongan)->row();
        
        if (!$result) {
            $result = new stdClass();
            $result->total_karyawan = 0;
            $result->total_potongan = 0;
            $result->total_jumlah = 0;
        }
        
        return $result;
    }
    
    // ============================================
    // RIWAYAT PENGIRIMAN
    // ============================================
    
    /**
     * Get riwayat pengiriman dengan JOIN
     */
    public function get_riwayat_pengiriman($filter = []) {
        
        $this->db->select('
            rp.id,
            rp.penggajian_id,
            rp.metode,
            rp.tujuan,
            rp.status,
            rp.response_message,
            rp.created_at,
            rp.created_at as sent_at,
            p.kode_gaji,
            p.bulan,
            p.tahun,
            p.gaji_bersih,
            p.status as status_penggajian,
            k.nama_lengkap as nama_karyawan,
            k.no_hp,
            k.status_karyawan,
            d.nama_divisi,
            l.nama_lapak,
            l.kode_lapak
        ');
        $this->db->from('riwayat_pengiriman rp');
        $this->db->join('penggajian p', 'p.id = rp.penggajian_id', 'left');
        $this->db->join('karyawan k', 'k.id = p.karyawan_id', 'left');
        $this->db->join('divisi d', 'd.id = k.divisi_id', 'left');
        $this->db->join('penugasan_lapak pl', 'pl.karyawan_id = k.id AND pl.status = "aktif" AND pl.jenis_penugasan = "tetap"', 'left');
        $this->db->join('lapak l', 'l.id = pl.lapak_id', 'left');
        
        if (!empty($filter['divisi_id'])) {
            $this->db->where('k.divisi_id', $filter['divisi_id']);
        }
        
        if (!empty($filter['lapak_id'])) {
            $this->db->where('pl.lapak_id', $filter['lapak_id']);
        }
        
        if (!empty($filter['karyawan_id'])) {
            $this->db->where('p.karyawan_id', $filter['karyawan_id']);
        }
        
        if (!empty($filter['bulan'])) {
            $this->db->where('p.bulan', $filter['bulan']);
        }
        
        if (!empty($filter['tahun'])) {
            $this->db->where('p.tahun', $filter['tahun']);
        }
        
        if (!empty($filter['status'])) {
            $this->db->where('rp.status', $filter['status']);
        }
        
        if (!empty($filter['tanggal'])) {
            $this->db->where('DATE(rp.created_at)', $filter['tanggal']);
        }
        
        $this->db->order_by('rp.created_at', 'DESC');
        $this->db->order_by('rp.id', 'DESC');
        
        return $this->db->get()->result();
    }
    
    /**
     * Get statistik riwayat pengiriman
     */
    public function get_riwayat_stats($filter = []) {
        
        $this->db->select('
            COUNT(*) as total,
            SUM(CASE WHEN rp.status = "success" THEN 1 ELSE 0 END) as success,
            SUM(CASE WHEN rp.status = "failed" THEN 1 ELSE 0 END) as failed
        ');
        $this->db->from('riwayat_pengiriman rp');
        $this->db->join('penggajian p', 'p.id = rp.penggajian_id', 'left');
        $this->db->join('karyawan k', 'k.id = p.karyawan_id', 'left');
        $this->db->join('penugasan_lapak pl', 'pl.karyawan_id = k.id AND pl.status = "aktif"', 'left');
        
        if (!empty($filter['divisi_id'])) {
            $this->db->where('k.divisi_id', $filter['divisi_id']);
        }
        
        if (!empty($filter['lapak_id'])) {
            $this->db->where('pl.lapak_id', $filter['lapak_id']);
        }
        
        if (!empty($filter['karyawan_id'])) {
            $this->db->where('p.karyawan_id', $filter['karyawan_id']);
        }
        
        if (!empty($filter['bulan'])) {
            $this->db->where('p.bulan', $filter['bulan']);
        }
        
        if (!empty($filter['tahun'])) {
            $this->db->where('p.tahun', $filter['tahun']);
        }
        
        if (!empty($filter['tanggal'])) {
            $this->db->where('DATE(rp.created_at)', $filter['tanggal']);
        }
        
        $result = $this->db->get()->row();
        
        return (object)[
            'total' => (int)($result->total ?? 0),
            'success' => (int)($result->success ?? 0),
            'sent' => (int)($result->success ?? 0),
            'failed' => (int)($result->failed ?? 0),
            'read' => 0,
            'pending' => 0
        ];
    }
    
    /**
     * Insert riwayat pengiriman
     */
    public function insert_riwayat_pengiriman($data) {
        
        $insert_data = [
            'penggajian_id' => $data['penggajian_id'],
            'metode' => $data['metode'] ?? 'whatsapp',
            'tujuan' => $data['tujuan'],
            'status' => $data['status'] ?? 'failed',
            'response_message' => $data['response_message'] ?? null
        ];
        
        $this->db->insert('riwayat_pengiriman', $insert_data);
        
        if ($this->db->affected_rows() > 0) {
            return $this->db->insert_id();
        }
        
        return false;
    }
    
    /**
     * Get karyawan by divisi
     */
    public function get_karyawan_by_divisi($divisi_id) {
        
        $this->db->select('id, nama_lengkap, no_hp, status_karyawan');
        $this->db->from('karyawan');
        $this->db->where('divisi_id', $divisi_id);
        $this->db->where('status', 'aktif');
        $this->db->order_by('nama_lengkap', 'ASC');
        
        return $this->db->get()->result();
    }
    
    /**
     * Get all karyawan aktif
     */
    public function get_all_karyawan_aktif() {
        
        $this->db->select('
            k.id, k.nama_lengkap, k.no_hp, k.status_karyawan,
            d.nama_divisi, l.nama_lapak
        ');
        $this->db->from('karyawan k');
        $this->db->join('divisi d', 'd.id = k.divisi_id', 'left');
        $this->db->join('penugasan_lapak pl', 'pl.karyawan_id = k.id AND pl.status = "aktif" AND pl.jenis_penugasan = "tetap"', 'left');
        $this->db->join('lapak l', 'l.id = pl.lapak_id', 'left');
        $this->db->where('k.status', 'aktif');
        $this->db->order_by('k.nama_lengkap', 'ASC');
        
        return $this->db->get()->result();
    }
    
    // ============================================
    // RESET & DELETE PERIODE
    // ============================================
    
    /**
     * Cek apakah ada gaji PAID pada periode tertentu
     */
    public function has_paid_gaji_periode($bulan, $tahun) {
        
        $this->db->where('bulan', $bulan);
        $this->db->where('tahun', $tahun);
        $this->db->where('status', 'paid');
        
        return $this->db->count_all_results($this->table) > 0;
    }
    
    /**
     * Delete semua gaji pada periode tertentu (kecuali PAID)
     */
    public function delete_gaji_periode($bulan, $tahun) {
        
        $this->db->where('bulan', $bulan);
        $this->db->where('tahun', $tahun);
        $this->db->where('status !=', 'paid');
        
        return $this->db->delete($this->table);
    }
    
    /**
     * Reset Periode (delete draft only)
     */
    public function reset_periode($bulan, $tahun) {
        
        $this->db->where('bulan', $bulan);
        $this->db->where('tahun', $tahun);
        $this->db->where('status', 'draft');
        $this->db->delete($this->table);
        
        return $this->db->affected_rows();
    }
    
    // ============================================
    // KARYAWAN HELPER
    // ============================================
    
    /**
     * Get Karyawan yang Belum Diproses Gaji-nya
     */
    public function get_karyawan_belum_proses($bulan, $tahun) {
        
        $sql = "SELECT 
                    k.id, k.nik, k.nama_lengkap, k.divisi_id, k.status_karyawan,
                    d.nama_divisi, l.nama_lapak, l.kode_lapak
                FROM karyawan k 
                JOIN divisi d ON k.divisi_id = d.id 
                LEFT JOIN penugasan_lapak pl ON pl.karyawan_id = k.id AND pl.status = 'aktif' AND pl.jenis_penugasan = 'tetap'
                LEFT JOIN lapak l ON pl.lapak_id = l.id
                WHERE k.status = 'aktif'
                AND k.id NOT IN (
                    SELECT karyawan_id FROM {$this->table} 
                    WHERE bulan = ? AND tahun = ?
                )
                ORDER BY k.nama_lengkap ASC";
        
        return $this->db->query($sql, array($bulan, $tahun))->result();
    }
    
    /**
     * Get Top Gaji (Karyawan dengan gaji tertinggi)
     */
    public function get_top_gaji($bulan, $tahun, $limit = 5) {
        
        $this->db->select('
            p.*,
            k.nik,
            k.nama_lengkap as nama_karyawan,
            k.divisi_id,
            k.status_karyawan,
            d.nama_divisi,
            l.nama_lapak,
            l.kode_lapak
        ');
        $this->db->from($this->table . ' p');
        $this->db->join('karyawan k', 'p.karyawan_id = k.id', 'left');
        $this->db->join('divisi d', 'k.divisi_id = d.id', 'left');
        $this->db->join('penugasan_lapak pl', 'pl.karyawan_id = k.id AND pl.status = "aktif" AND pl.jenis_penugasan = "tetap"', 'left');
        $this->db->join('lapak l', 'pl.lapak_id = l.id', 'left');
        $this->db->where('p.bulan', $bulan);
        $this->db->where('p.tahun', $tahun);
        $this->db->order_by('p.gaji_bersih', 'DESC');
        $this->db->limit($limit);
        
        return $this->db->get()->result();
    }
    
    /**
     * Get Summary by Divisi
     */
    public function get_summary_by_divisi($bulan, $tahun) {
        
        $this->db->select('
            d.id as divisi_id,
            d.nama_divisi,
            d.kode_divisi,
            COUNT(p.id) as jumlah_karyawan,
            SUM(p.gaji_bersih) as total_gaji,
            SUM(p.bonus_tidak_libur) as total_bonus_tidak_libur,
            SUM(p.total_uang_bensin) as total_bensin,
            AVG(p.gaji_bersih) as rata_rata_gaji
        ');
        $this->db->from($this->table . ' p');
        $this->db->join('karyawan k', 'p.karyawan_id = k.id');
        $this->db->join('divisi d', 'k.divisi_id = d.id');
        $this->db->where('p.bulan', $bulan);
        $this->db->where('p.tahun', $tahun);
        $this->db->group_by('d.id');
        $this->db->order_by('total_gaji', 'DESC');
        
        return $this->db->get()->result();
    }
    
    /**
     * Get Rekap Tahunan
     */
    public function get_rekap_tahunan($karyawan_id, $tahun) {
        
        $this->db->select('
            bulan,
            gaji_pokok_bersih,
            total_bonus_omset,
            total_uang_bensin,
            total_uang_bersih_alat,
            bonus_tidak_libur,
            total_pendapatan,
            potongan_libur,
            potongan_alpha,
            total_potongan,
            gaji_bersih,
            status
        ');
        $this->db->where('karyawan_id', $karyawan_id);
        $this->db->where('tahun', $tahun);
        $this->db->order_by('bulan', 'ASC');
        
        return $this->db->get($this->table)->result();
    }
    
    /**
     * Get Total Gaji Tahunan Karyawan
     */
    public function get_total_gaji_tahunan($karyawan_id, $tahun) {
        
        $this->db->select('
            COUNT(*) as total_bulan,
            SUM(gaji_pokok_bersih) as total_gaji_pokok,
            SUM(total_bonus_omset) as total_bonus,
            SUM(total_uang_bensin) as total_bensin,
            SUM(total_uang_bersih_alat) as total_bersih_alat,
            SUM(bonus_tidak_libur) as total_bonus_tidak_libur,
            SUM(total_pendapatan) as total_pendapatan,
            SUM(total_potongan) as total_potongan,
            SUM(gaji_bersih) as total_gaji_bersih
        ');
        $this->db->where('karyawan_id', $karyawan_id);
        $this->db->where('tahun', $tahun);
        
        return $this->db->get($this->table)->row();
    }
    
    /**
     * Get statistik untuk halaman approval
     */
    public function get_statistik_approval($bulan, $tahun) {
        
        $this->db->where('bulan', $bulan);
        $this->db->where('tahun', $tahun);
        $this->db->where('status', 'draft');
        $pending = $this->db->count_all_results('penggajian');
        
        $this->db->select_sum('gaji_bersih', 'total');
        $this->db->where('bulan', $bulan);
        $this->db->where('tahun', $tahun);
        $this->db->where('status', 'draft');
        $query = $this->db->get('penggajian');
        $total_pending = $query->row()->total ?? 0;
        
        $this->db->where('bulan', $bulan);
        $this->db->where('tahun', $tahun);
        $this->db->where('status', 'approved');
        $this->db->where('DATE(approved_at)', date('Y-m-d'));
        $approved_today = $this->db->count_all_results('penggajian');
        
        return (object) array(
            'pending' => $pending,
            'total_pending' => $total_pending,
            'approved_today' => $approved_today
        );
    }
    
    /**
     * Approve batch penggajian
     */
    public function approve_batch($ids) {
        
        if (empty($ids)) {
            return 0;
        }
        
        $this->db->where_in('id', $ids);
        $this->db->where('status', 'draft');
        $this->db->update($this->table, array(
            'status' => 'approved',
            'approved_at' => date('Y-m-d H:i:s'),
            'approved_by' => $this->session->userdata('user_id')
        ));
        
        return $this->db->affected_rows();
    }
    
    /**
     * Reject (kembalikan ke draft)
     */
    public function reject($id, $reason = '') {
        
        $this->db->where('id', $id);
        return $this->db->update($this->table, array(
            'status' => 'draft',
            'approved_at' => null,
            'approved_by' => null
        ));
    }
    
    /**
     * Mark as paid batch
     */
    public function mark_paid_batch($ids) {
        
        if (empty($ids)) {
            return 0;
        }
        
        $this->db->trans_start();
        
        // Update status ke paid
        $this->db->where_in('id', $ids);
        $this->db->where('status', 'approved');
        $this->db->update($this->table, array(
            'status' => 'paid',
            'paid_at' => date('Y-m-d H:i:s'),
            'tanggal_bayar' => date('Y-m-d')
        ));
        
        $affected = $this->db->affected_rows();
        
        // Update tracking pinjaman untuk setiap gaji yang dibayar
        if ($affected > 0) {
            $this->load->model('Pinjaman_model');
            
            // Get data penggajian yang baru dibayar
            $this->db->where_in('id', $ids);
            $penggajian_list = $this->db->get($this->table)->result();
            
            foreach ($penggajian_list as $pg) {
                // Update tracking pembayaran pinjaman
                $this->Pinjaman_model->update_tracking_pembayaran(
                    $pg->karyawan_id, 
                    $pg->bulan, 
                    $pg->tahun
                );
            }
        }
        
        $this->db->trans_complete();
        
        return $affected;
    }
    
    // ============================================
    // EXPORT DATA
    // ============================================
    
    /**
     * Get Data untuk Export Excel/PDF
     */
    public function get_data_export($bulan, $tahun, $lapak_id = null) {
        
        $filter = array(
            'bulan' => $bulan,
            'tahun' => $tahun
        );
        
        if ($lapak_id) {
            $filter['lapak_id'] = $lapak_id;
        }
        
        return $this->get_all_penggajian($filter);
    }
    
    /**
     * Get Data untuk Laporan per Lapak
     */
    public function get_laporan_per_lapak($bulan, $tahun) {
        
        $lapak_stats = $this->get_statistik_per_lapak($bulan, $tahun);
        
        foreach ($lapak_stats as &$lapak) {
            if ($lapak->lapak_id) {
                $this->db->select('
                    p.*,
                    k.nik,
                    k.nama_lengkap as nama_karyawan,
                    k.status_karyawan
                ');
                $this->db->from($this->table . ' p');
                $this->db->join('karyawan k', 'p.karyawan_id = k.id');
                $this->db->join('penugasan_lapak pl', 'pl.karyawan_id = k.id AND pl.status = "aktif"');
                $this->db->where('pl.lapak_id', $lapak->lapak_id);
                $this->db->where('p.bulan', $bulan);
                $this->db->where('p.tahun', $tahun);
                $this->db->order_by('k.nama_lengkap', 'ASC');
                
                $lapak->karyawan_list = $this->db->get()->result();
            } else {
                $lapak->karyawan_list = array();
            }
        }
        
        return $lapak_stats;
    }

    /**
     * Get detail potongan pinjaman
     */
   public function get_detail_potongan_pinjaman($karyawan_id, $bulan, $tahun) {
    
    $this->db->select('
        pot.*,
        p.kode_pinjaman,
        p.keperluan,
        p.jumlah_pinjaman,
        p.sisa_pinjaman,
        p.status as status_pinjaman
    ');
    $this->db->from('potongan pot');
    $this->db->join('pinjaman p', 'pot.pinjaman_id = p.id', 'left');
    $this->db->where('pot.karyawan_id', $karyawan_id);
    $this->db->where('pot.bulan', $bulan);
    $this->db->where('pot.tahun', $tahun);
    $this->db->where('pot.jenis_potongan', 'pinjaman');
    
    // ====== FIX: Tambahkan filter status pinjaman AKTIF ======
    $this->db->group_start();
    $this->db->where('p.status', 'aktif');
    $this->db->or_where('p.id IS NULL'); // Untuk backward compatibility jika pinjaman_id tidak di-set
    $this->db->group_end();
    // ========================================================
    
    $this->db->order_by('pot.created_at', 'ASC');
    
    return $this->db->get()->result();
}

public function get_potongan_pinjaman_aktif($karyawan_id, $bulan, $tahun) {
    
    // Method 1: Dari tabel potongan dengan join ke pinjaman
    $this->db->select('COALESCE(SUM(pot.jumlah), 0) as total');
    $this->db->from('potongan pot');
    $this->db->join('pinjaman p', 'pot.pinjaman_id = p.id', 'inner');
    $this->db->where('pot.karyawan_id', $karyawan_id);
    $this->db->where('pot.bulan', $bulan);
    $this->db->where('pot.tahun', $tahun);
    $this->db->where('pot.jenis_potongan', 'pinjaman');
    $this->db->where('p.status', 'aktif'); // KUNCI: Hanya pinjaman AKTIF
    
    $result = $this->db->get()->row();
    
    return $result ? (float) $result->total : 0;
}

public function get_cicilan_pinjaman_aktif($karyawan_id, $bulan, $tahun) {
    
    $this->db->select('COALESCE(SUM(pc.jumlah), 0) as total');
    $this->db->from('pinjaman_cicilan pc');
    $this->db->join('pinjaman p', 'p.id = pc.pinjaman_id', 'inner');
    $this->db->where('pc.karyawan_id', $karyawan_id);
    $this->db->where('pc.bulan', $bulan);
    $this->db->where('pc.tahun', $tahun);
    $this->db->where('p.status', 'aktif'); // KUNCI: Hanya pinjaman AKTIF
    
    $result = $this->db->get()->row();
    
    return $result ? (float) $result->total : 0;
}

public function cleanup_potongan_pinjaman_lunas($bulan = null, $tahun = null) {
    
    // Get IDs potongan yang harus dihapus
    $this->db->select('pot.id');
    $this->db->from('potongan pot');
    $this->db->join('pinjaman p', 'pot.pinjaman_id = p.id', 'inner');
    $this->db->where('pot.jenis_potongan', 'pinjaman');
    $this->db->where_in('p.status', ['lunas', 'cancelled']);
    
    if ($bulan) {
        $this->db->where('pot.bulan', $bulan);
    }
    if ($tahun) {
        $this->db->where('pot.tahun', $tahun);
    }
    
    $to_delete = $this->db->get()->result();
    
    if (empty($to_delete)) {
        return 0;
    }
    
    $ids = array_column($to_delete, 'id');
    
    // Hapus potongan tersebut
    $this->db->where_in('id', $ids);
    $this->db->delete('potongan');
    
    return $this->db->affected_rows();
}

/**
 * Validasi dan sync potongan pinjaman dengan status terkini
 * Menghapus potongan dari pinjaman yang sudah tidak aktif
 * 
 * @param int $karyawan_id
 * @param int $bulan
 * @param int $tahun
 * @return array
 */
public function sync_potongan_pinjaman($karyawan_id, $bulan, $tahun) {
    
    $result = [
        'deleted' => 0,
        'kept' => 0,
        'details' => []
    ];
    
    // Get semua potongan pinjaman untuk periode ini
    $this->db->select('pot.*, p.status as status_pinjaman, p.kode_pinjaman');
    $this->db->from('potongan pot');
    $this->db->join('pinjaman p', 'pot.pinjaman_id = p.id', 'left');
    $this->db->where('pot.karyawan_id', $karyawan_id);
    $this->db->where('pot.bulan', $bulan);
    $this->db->where('pot.tahun', $tahun);
    $this->db->where('pot.jenis_potongan', 'pinjaman');
    
    $potongan_list = $this->db->get()->result();
    
    foreach ($potongan_list as $pot) {
        // Jika pinjaman tidak aktif, hapus potongannya
        if ($pot->status_pinjaman !== 'aktif') {
            $this->db->where('id', $pot->id);
            $this->db->delete('potongan');
            
            $result['deleted']++;
            $result['details'][] = [
                'potongan_id' => $pot->id,
                'kode_pinjaman' => $pot->kode_pinjaman,
                'status' => $pot->status_pinjaman,
                'jumlah' => $pot->jumlah,
                'action' => 'deleted'
            ];
        } else {
            $result['kept']++;
        }
    }
    
    return $result;
}


}