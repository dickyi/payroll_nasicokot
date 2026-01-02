<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Laporan_model
 * 
 * Model untuk semua jenis laporan sistem payroll
 * - Laporan Gaji
 * - Laporan Kehadiran
 * - Laporan Bonus
 * - Laporan Pinjaman
 * - Laporan Lapak
 * - Laporan Karyawan
 * - Rekap Tahunan
 * 
 * @author      System
 * @version     1.2 (Comprehensive Fix)
 * 
 * Changelog v1.2:
 * - Fixed: l.status -> l.is_active (tabel lapak tidak punya kolom status)
 * - Fixed: karyawan status values (nonaktif -> non-aktif, cuti -> resign)
 * - Added: is_active filter pada semua query lapak
 * - Fixed: get_lapak_dropdown() menggunakan is_active bukan status
 */
class Laporan_model extends CI_Model {
    
    public function __construct() {
        parent::__construct();
    }
    
    // =========================================================================
    // HELPER METHODS
    // =========================================================================
    
    /**
     * Format angka ke Rupiah
     */
    private function format_rupiah($angka) {
        return 'Rp ' . number_format($angka, 0, ',', '.');
    }
    
    /**
     * Get nama bulan Indonesia
     */
    private function get_nama_bulan($bulan) {
        $nama_bulan = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret',
            4 => 'April', 5 => 'Mei', 6 => 'Juni',
            7 => 'Juli', 8 => 'Agustus', 9 => 'September',
            10 => 'Oktober', 11 => 'November', 12 => 'Desember'
        ];
        return $nama_bulan[(int)$bulan] ?? '';
    }
    
    /**
     * Get jumlah hari kerja dalam bulan (exclude hari libur massal)
     */
    private function get_hari_kerja($bulan, $tahun) {
        $total_hari = cal_days_in_month(CAL_GREGORIAN, $bulan, $tahun);
        
        // Kurangi libur massal
        $libur_massal = $this->db->where('bulan', $bulan)
                                  ->where('tahun', $tahun)
                                  ->count_all_results('libur_massal');
        
        return $total_hari - $libur_massal;
    }
    
    // =========================================================================
    // LAPORAN GAJI (4 methods)
    // =========================================================================
    
    /**
     * Get laporan gaji dengan filter
     * 
     * @param int $bulan
     * @param int $tahun
     * @param array $filters [karyawan_id, divisi_id, status, lapak_id]
     * @return array
     */
    public function get_laporan_gaji($bulan, $tahun, $filters = []) {
        $this->db->select('
            p.*,
            k.nik,
            k.nama_lengkap,
            k.status_karyawan,
            d.nama_divisi,
            d.gaji_pokok_bulanan as gaji_pokok_divisi,
            COALESCE(bb.bonus_amount, 0) as bonus_omset,
            COALESCE(rlb.bonus_tidak_libur, 0) as bonus_tidak_libur,
            COALESCE(rlb.potongan_libur, 0) as potongan_libur,
            COALESCE(rlb.potongan_alpha, 0) as potongan_alpha,
            COALESCE(uba.total_uang_bersih_alat, 0) as uang_bersih_alat,
            COALESCE(pot.total_potongan, 0) as potongan_cicilan
        ');
        $this->db->from('penggajian p');
        $this->db->join('karyawan k', 'k.id = p.karyawan_id');
        $this->db->join('divisi d', 'd.id = k.divisi_id');
        $this->db->join('bonus_bulanan bb', 'bb.karyawan_id = p.karyawan_id AND bb.bulan = p.bulan AND bb.tahun = p.tahun', 'left');
        $this->db->join('rekap_libur_bulanan rlb', 'rlb.karyawan_id = p.karyawan_id AND rlb.bulan = p.bulan AND rlb.tahun = p.tahun', 'left');
        $this->db->join('(SELECT karyawan_id, bulan, tahun, SUM(jumlah) as total_uang_bersih_alat 
                          FROM uang_bersih_alat_lapak GROUP BY karyawan_id, bulan, tahun) uba', 
                        'uba.karyawan_id = p.karyawan_id AND uba.bulan = p.bulan AND uba.tahun = p.tahun', 'left');
        // FIXED: jumlah_potongan -> jumlah, cicilan_pinjaman -> pinjaman
        $this->db->join('(SELECT karyawan_id, bulan, tahun, SUM(jumlah) as total_potongan 
                          FROM potongan WHERE jenis_potongan = "pinjaman" GROUP BY karyawan_id, bulan, tahun) pot',
                        'pot.karyawan_id = p.karyawan_id AND pot.bulan = p.bulan AND pot.tahun = p.tahun', 'left');
        
        $this->db->where('p.bulan', $bulan);
        $this->db->where('p.tahun', $tahun);
        
        // Apply filters
        if (!empty($filters['karyawan_id'])) {
            $this->db->where('p.karyawan_id', $filters['karyawan_id']);
        }
        if (!empty($filters['divisi_id'])) {
            $this->db->where('k.divisi_id', $filters['divisi_id']);
        }
        if (!empty($filters['status'])) {
            $this->db->where('p.status', $filters['status']);
        }
        // Filter status karyawan aktif/nonaktif - kolom 'status'
        if (!empty($filters['status_karyawan'])) {
            $this->db->where('k.status', $filters['status_karyawan']);
        }
        
        $this->db->order_by('k.nama_lengkap', 'ASC');
        
        return $this->db->get()->result();
    }
    
    /**
     * Get slip gaji detail untuk satu karyawan
     * 
     * @param int $penggajian_id
     * @return object|null
     */
    public function get_slip_gaji($penggajian_id) {
        $this->db->select('
            p.*,
            k.nik,
            k.nama_lengkap,
            k.no_hp,
            k.alamat,
            k.tanggal_masuk,
            k.jarak_tempuh_km,
            k.status_karyawan,
            d.nama_divisi,
            d.gaji_pokok_bulanan,
            d.uang_bensin_per_km,
            COALESCE(bb.total_omset_bulanan, 0) as total_omset,
            COALESCE(bb.bonus_amount, 0) as bonus_omset,
            tb.nama_target as level_bonus,
            COALESCE(rlb.jatah_libur, 0) as jatah_libur,
            COALESCE(rlb.total_sakit, 0) as total_sakit,
            COALESCE(rlb.total_izin, 0) as total_izin,
            COALESCE(rlb.total_alpha, 0) as total_alpha,
            COALESCE(rlb.total_libur_massal, 0) as total_libur_massal,
            COALESCE(rlb.sisa_jatah, 0) as sisa_jatah_libur,
            COALESCE(rlb.bonus_tidak_libur, 0) as bonus_tidak_libur,
            COALESCE(rlb.potongan_libur, 0) as potongan_libur,
            COALESCE(rlb.potongan_alpha, 0) as potongan_alpha
        ');
        $this->db->from('penggajian p');
        $this->db->join('karyawan k', 'k.id = p.karyawan_id');
        $this->db->join('divisi d', 'd.id = k.divisi_id');
        $this->db->join('bonus_bulanan bb', 'bb.karyawan_id = p.karyawan_id AND bb.bulan = p.bulan AND bb.tahun = p.tahun', 'left');
        $this->db->join('target_bonus tb', 'tb.id = bb.target_bonus_id', 'left');
        $this->db->join('rekap_libur_bulanan rlb', 'rlb.karyawan_id = p.karyawan_id AND rlb.bulan = p.bulan AND rlb.tahun = p.tahun', 'left');
        $this->db->where('p.id', $penggajian_id);
        
        $slip = $this->db->get()->row();
        
        if ($slip) {
            // Get detail uang bersih alat per lapak
            $slip->uang_bersih_alat_detail = $this->db->select('uba.*, l.nama_lapak, l.kode_lapak')
                ->from('uang_bersih_alat_lapak uba')
                ->join('lapak l', 'l.id = uba.lapak_id')
                ->where('uba.karyawan_id', $slip->karyawan_id)
                ->where('uba.bulan', $slip->bulan)
                ->where('uba.tahun', $slip->tahun)
                ->where('l.is_active', 1)
                ->get()->result();
            
            // Get detail potongan
            $slip->potongan_detail = $this->db->select('pot.*, pnj.keterangan as keterangan_pinjaman')
                ->from('potongan pot')
                ->join('pinjaman pnj', 'pnj.id = pot.pinjaman_id', 'left')
                ->where('pot.karyawan_id', $slip->karyawan_id)
                ->where('pot.bulan', $slip->bulan)
                ->where('pot.tahun', $slip->tahun)
                ->get()->result();
            
            // Get lapak yang ditugaskan
            $slip->lapak_aktif = $this->db->select('l.nama_lapak, l.kode_lapak, pl.jenis_penugasan, pl.is_primary')
                ->from('penugasan_lapak pl')
                ->join('lapak l', 'l.id = pl.lapak_id')
                ->where('pl.karyawan_id', $slip->karyawan_id)
                ->where('pl.status', 'aktif')
                ->where('l.is_active', 1)
                ->get()->result();
        }
        
        return $slip;
    }
    
    /**
     * Get summary gaji per periode
     * 
     * @param int $bulan
     * @param int $tahun
     * @return object
     */
    public function get_summary_gaji($bulan, $tahun) {
        $summary = new stdClass();
        
        // Total dari view v_summary_gaji jika ada, atau hitung manual
        $result = $this->db->select('
            COUNT(*) as total_karyawan,
            SUM(gaji_pokok_bersih) as total_gaji_pokok,
            SUM(total_bonus_omset) as total_bonus_omset,
            SUM(total_uang_bensin) as total_uang_bensin,
            SUM(total_uang_bersih_alat) as total_uang_bersih_alat,
            SUM(bonus_tidak_libur) as total_bonus_tidak_libur,
            SUM(potongan_libur) as total_potongan_libur,
            SUM(potongan_alpha) as total_potongan_alpha,
            SUM(total_potongan) as total_potongan,
            SUM(gaji_bersih) as grand_total_gaji
        ')
        ->from('penggajian')
        ->where('bulan', $bulan)
        ->where('tahun', $tahun)
        ->get()->row();
        
        $summary->periode = $this->get_nama_bulan($bulan) . ' ' . $tahun;
        $summary->bulan = $bulan;
        $summary->tahun = $tahun;
        $summary->total_karyawan = $result->total_karyawan ?? 0;
        $summary->total_gaji_pokok = $result->total_gaji_pokok ?? 0;
        $summary->total_bonus_omset = $result->total_bonus_omset ?? 0;
        $summary->total_uang_bensin = $result->total_uang_bensin ?? 0;
        $summary->total_uang_bersih_alat = $result->total_uang_bersih_alat ?? 0;
        $summary->total_bonus_tidak_libur = $result->total_bonus_tidak_libur ?? 0;
        $summary->total_potongan_libur = $result->total_potongan_libur ?? 0;
        $summary->total_potongan_alpha = $result->total_potongan_alpha ?? 0;
        $summary->total_potongan = $result->total_potongan ?? 0;
        $summary->grand_total = $result->grand_total_gaji ?? 0;
        
        // Status pembayaran
        $summary->sudah_dibayar = $this->db->where('bulan', $bulan)
                                           ->where('tahun', $tahun)
                                           ->where('status', 'dibayar')
                                           ->count_all_results('penggajian');
        $summary->belum_dibayar = $summary->total_karyawan - $summary->sudah_dibayar;
        
        return $summary;
    }
    
    /**
     * Get rekap gaji per divisi
     * 
     * @param int $bulan
     * @param int $tahun
     * @return array
     */
    public function get_gaji_per_divisi($bulan, $tahun) {
        return $this->db->select('
            d.id as divisi_id,
            d.nama_divisi,
            COUNT(p.id) as jumlah_karyawan,
            SUM(p.gaji_pokok_bersih) as total_gaji_pokok,
            SUM(p.total_bonus_omset) as total_bonus,
            SUM(p.total_uang_bensin) as total_uang_bensin,
            SUM(p.total_uang_bersih_alat) as total_uang_bersih_alat,
            SUM(p.total_potongan) as total_potongan,
            SUM(p.gaji_bersih) as total_gaji_bersih,
            AVG(p.gaji_bersih) as rata_rata_gaji
        ')
        ->from('penggajian p')
        ->join('karyawan k', 'k.id = p.karyawan_id')
        ->join('divisi d', 'd.id = k.divisi_id')
        ->where('p.bulan', $bulan)
        ->where('p.tahun', $tahun)
        ->group_by('d.id')
        ->order_by('d.nama_divisi', 'ASC')
        ->get()->result();
    }
    
    // =========================================================================
    // LAPORAN KEHADIRAN (4 methods)
    // =========================================================================
    
    /**
     * Get rekap kehadiran per periode
     * Sesuai dengan Kehadiran_model - status enum: kerja, sakit, izin, alpha, libur_massal
     * 
     * @param int $bulan
     * @param int $tahun
     * @param array $filters [karyawan_id, divisi_id, lapak_id, status]
     * @return array
     */
    public function get_rekap_kehadiran($bulan, $tahun, $filters = []) {
        $tanggal_awal = "$tahun-" . str_pad($bulan, 2, '0', STR_PAD_LEFT) . "-01";
        $tanggal_akhir = date('Y-m-t', strtotime($tanggal_awal));
        $total_hari = (int)date('t', strtotime($tanggal_awal));
        
        // Settings untuk perhitungan bonus/potongan
        $jatah_libur = 2; // 2 hari per bulan
        $bonus_per_hari = 25000;
        $potongan_per_hari = 25000;
        $max_bonus = 50000;
        
        $this->db->select("
            k.id as karyawan_id,
            k.nik,
            k.nama_lengkap,
            d.nama_divisi,
            SUM(CASE WHEN kh.status = 'kerja' THEN 1 ELSE 0 END) as total_kerja,
            SUM(CASE WHEN kh.status = 'sakit' AND kh.is_libur_massal = 0 THEN 1 ELSE 0 END) as total_sakit,
            SUM(CASE WHEN kh.status = 'izin' AND kh.is_libur_massal = 0 THEN 1 ELSE 0 END) as total_izin,
            SUM(CASE WHEN kh.status = 'alpha' THEN 1 ELSE 0 END) as total_alpha,
            SUM(CASE WHEN kh.status = 'libur_massal' OR kh.is_libur_massal = 1 THEN 1 ELSE 0 END) as total_libur_massal,
            SUM(CASE WHEN kh.status = 'kerja' THEN COALESCE(kh.omset_harian, 0) ELSE 0 END) as total_omset,
            SUM(CASE WHEN kh.status = 'kerja' THEN COALESCE(kh.target_penjualan, 0) ELSE 0 END) as total_porsi,
            COUNT(kh.id) as total_record,
            $total_hari as total_hari_bulan
        ");
        $this->db->from('karyawan k');
        $this->db->join('divisi d', 'd.id = k.divisi_id');
        $this->db->join('kehadiran kh', "kh.karyawan_id = k.id AND kh.tanggal BETWEEN '$tanggal_awal' AND '$tanggal_akhir'", 'left');
        
        // Apply filters
        if (!empty($filters['karyawan_id'])) {
            $this->db->where('k.id', $filters['karyawan_id']);
        }
        if (!empty($filters['divisi_id'])) {
            $this->db->where('k.divisi_id', $filters['divisi_id']);
        }
        // Filter status karyawan (aktif/nonaktif) - kolom 'status' bukan 'status_karyawan'
        if (!empty($filters['status_karyawan'])) {
            $this->db->where('k.status', $filters['status_karyawan']);
        } else {
            $this->db->where('k.status', 'aktif');
        }
        
        $this->db->group_by('k.id');
        $this->db->order_by('k.nama_lengkap', 'ASC');
        
        $result = $this->db->get()->result();
        
        // Hitung persentase kehadiran dan bonus/potongan libur
        foreach ($result as &$row) {
            // Backward compatibility alias
            $row->total_hadir = $row->total_kerja;
            $row->total_libur = $row->total_libur_massal;
            
            // Hari kerja efektif (total hari - libur massal)
            $hari_kerja_efektif = $row->total_hari_bulan - $row->total_libur_massal;
            $row->persentase_kehadiran = $hari_kerja_efektif > 0 
                ? round(($row->total_kerja / $hari_kerja_efektif) * 100, 2) 
                : 0;
            
            // Perhitungan jatah libur (sesuai Kehadiran_model)
            $row->jatah_libur = $jatah_libur;
            $row->total_libur_digunakan = $row->total_sakit + $row->total_izin;
            $row->sisa_jatah_libur = max(0, $jatah_libur - $row->total_libur_digunakan);
            $row->libur_melebihi_jatah = max(0, $row->total_libur_digunakan - $jatah_libur);
            
            // Bonus tidak libur (jika tidak menggunakan semua jatah)
            $bonus_tidak_libur = $row->sisa_jatah_libur * $bonus_per_hari;
            $row->bonus_tidak_libur = min($bonus_tidak_libur, $max_bonus);
            
            // Potongan libur (jika melebihi jatah)
            $row->potongan_libur = $row->libur_melebihi_jatah * $potongan_per_hari;
            
            // Potongan alpha
            $row->potongan_alpha = $row->total_alpha * $potongan_per_hari;
            
            // Total potongan
            $row->total_potongan = $row->potongan_libur + $row->potongan_alpha;
            
            // Total tidak masuk
            $row->total_tidak_masuk = $row->total_sakit + $row->total_izin + $row->total_alpha;
        }
        
        return $result;
    }
    
    /**
     * Get kehadiran harian (semua karyawan pada tanggal tertentu)
     * Sesuai dengan Kehadiran_model - status enum: kerja, sakit, izin, alpha, libur_massal
     * 
     * @param string $tanggal Format: Y-m-d
     * @param array $filters [divisi_id, lapak_id]
     * @return array
     */
    public function get_kehadiran_harian($tanggal, $filters = []) {
        $this->db->select('
            k.id as karyawan_id,
            k.nik,
            k.nama_lengkap,
            k.status_karyawan,
            d.nama_divisi,
            COALESCE(kh.status, "belum_absen") as status,
            kh.jam_masuk,
            kh.jam_keluar,
            kh.omset_harian,
            kh.target_penjualan,
            kh.is_libur_massal,
            l.nama_lapak,
            l.kode_lapak,
            l.jenis_lokasi,
            kh.keterangan
        ');
        $this->db->from('karyawan k');
        $this->db->join('divisi d', 'd.id = k.divisi_id');
        $this->db->join('kehadiran kh', "kh.karyawan_id = k.id AND kh.tanggal = '$tanggal'", 'left');
        $this->db->join('lapak l', 'l.id = kh.lapak_id', 'left');
        
        $this->db->where('k.status', 'aktif');
        
        if (!empty($filters['divisi_id'])) {
            $this->db->where('k.divisi_id', $filters['divisi_id']);
        }
        if (!empty($filters['lapak_id'])) {
            $this->db->where('kh.lapak_id', $filters['lapak_id']);
        }
        
        $this->db->order_by('k.nama_lengkap', 'ASC');
        
        return $this->db->get()->result();
    }
    
    /**
     * Get statistik kehadiran bulan tertentu
     * Sesuai dengan Kehadiran_model - status enum: kerja, sakit, izin, alpha, libur_massal
     * 
     * @param int $bulan
     * @param int $tahun
     * @return object
     */
    public function get_statistik_kehadiran($bulan, $tahun) {
        $tanggal_awal = "$tahun-" . str_pad($bulan, 2, '0', STR_PAD_LEFT) . "-01";
        $tanggal_akhir = date('Y-m-t', strtotime($tanggal_awal));
        
        $stats = new stdClass();
        $stats->periode = $this->get_nama_bulan($bulan) . ' ' . $tahun;
        
        // Total per status (sesuai enum baru)
        $result = $this->db->select("
            SUM(CASE WHEN status = 'kerja' THEN 1 ELSE 0 END) as total_kerja,
            SUM(CASE WHEN status = 'sakit' AND is_libur_massal = 0 THEN 1 ELSE 0 END) as total_sakit,
            SUM(CASE WHEN status = 'izin' AND is_libur_massal = 0 THEN 1 ELSE 0 END) as total_izin,
            SUM(CASE WHEN status = 'alpha' THEN 1 ELSE 0 END) as total_alpha,
            SUM(CASE WHEN status = 'libur_massal' OR is_libur_massal = 1 THEN 1 ELSE 0 END) as total_libur_massal,
            COUNT(*) as total_record,
            SUM(CASE WHEN status = 'kerja' THEN omset_harian ELSE 0 END) as total_omset,
            SUM(CASE WHEN status = 'kerja' THEN target_penjualan ELSE 0 END) as total_porsi,
            COUNT(DISTINCT karyawan_id) as total_karyawan,
            COUNT(DISTINCT lapak_id) as total_lapak_aktif
        ")
        ->from('kehadiran')
        ->where('tanggal >=', $tanggal_awal)
        ->where('tanggal <=', $tanggal_akhir)
        ->get()->row();
        
        $stats->total_kerja = $result->total_kerja ?? 0;
        $stats->total_hadir = $stats->total_kerja; // Backward compatibility
        $stats->total_sakit = $result->total_sakit ?? 0;
        $stats->total_izin = $result->total_izin ?? 0;
        $stats->total_alpha = $result->total_alpha ?? 0;
        $stats->total_libur_massal = $result->total_libur_massal ?? 0;
        $stats->total_libur = $stats->total_libur_massal; // Backward compatibility
        $stats->total_record = $result->total_record ?? 0;
        $stats->total_omset = $result->total_omset ?? 0;
        $stats->total_porsi = $result->total_porsi ?? 0;
        $stats->total_karyawan = $result->total_karyawan ?? 0;
        $stats->total_lapak_aktif = $result->total_lapak_aktif ?? 0;
        
        // Karyawan dengan kehadiran terbaik (berdasarkan total kerja)
        // Alias jumlah_hadir untuk backward compatibility dengan view lama
        $stats->top_hadir = $this->db->select("
            k.nama_lengkap,
            COUNT(*) as jumlah_kerja,
            COUNT(*) as jumlah_hadir
        ")
        ->from('kehadiran kh')
        ->join('karyawan k', 'k.id = kh.karyawan_id')
        ->where('kh.tanggal >=', $tanggal_awal)
        ->where('kh.tanggal <=', $tanggal_akhir)
        ->where('kh.status', 'kerja')
        ->group_by('kh.karyawan_id')
        ->order_by('jumlah_kerja', 'DESC')
        ->limit(5)
        ->get()->result();
        
        // Karyawan dengan alpha terbanyak
        $stats->top_alpha = $this->db->select("
            k.nama_lengkap,
            COUNT(*) as jumlah_alpha
        ")
        ->from('kehadiran kh')
        ->join('karyawan k', 'k.id = kh.karyawan_id')
        ->where('kh.tanggal >=', $tanggal_awal)
        ->where('kh.tanggal <=', $tanggal_akhir)
        ->where('kh.status', 'alpha')
        ->group_by('kh.karyawan_id')
        ->order_by('jumlah_alpha', 'DESC')
        ->limit(5)
        ->get()->result();
        
        // Top performers by omset
        $stats->top_omset = $this->db->select("
            k.nama_lengkap,
            SUM(kh.omset_harian) as total_omset
        ")
        ->from('kehadiran kh')
        ->join('karyawan k', 'k.id = kh.karyawan_id')
        ->where('kh.tanggal >=', $tanggal_awal)
        ->where('kh.tanggal <=', $tanggal_akhir)
        ->where('kh.status', 'kerja')
        ->group_by('kh.karyawan_id')
        ->order_by('total_omset', 'DESC')
        ->limit(5)
        ->get()->result();
        
        return $stats;
    }
    
    /**
     * Get kalender kehadiran karyawan (untuk tampilan kalender)
     * Sesuai dengan Kehadiran_model
     * 
     * @param int $karyawan_id
     * @param int $bulan
     * @param int $tahun
     * @return array [tanggal => data]
     */
    public function get_kalender_kehadiran($karyawan_id, $bulan, $tahun) {
        $tanggal_awal = "$tahun-" . str_pad($bulan, 2, '0', STR_PAD_LEFT) . "-01";
        $tanggal_akhir = date('Y-m-t', strtotime($tanggal_awal));
        
        $result = $this->db->select('
            kh.tanggal, 
            kh.status, 
            kh.omset_harian, 
            kh.target_penjualan,
            kh.jam_masuk,
            kh.jam_keluar,
            kh.is_libur_massal,
            kh.keterangan,
            l.nama_lapak,
            l.kode_lapak
        ')
            ->from('kehadiran kh')
            ->join('lapak l', 'l.id = kh.lapak_id', 'left')
            ->where('kh.karyawan_id', $karyawan_id)
            ->where('kh.tanggal >=', $tanggal_awal)
            ->where('kh.tanggal <=', $tanggal_akhir)
            ->get()->result();
        
        $kalender = [];
        foreach ($result as $row) {
            $kalender[$row->tanggal] = [
                'status' => $row->status,
                'omset' => $row->omset_harian,
                'target_penjualan' => $row->target_penjualan,
                'jam_masuk' => $row->jam_masuk,
                'jam_keluar' => $row->jam_keluar,
                'is_libur_massal' => $row->is_libur_massal,
                'keterangan' => $row->keterangan,
                'nama_lapak' => $row->nama_lapak,
                'kode_lapak' => $row->kode_lapak
            ];
        }
        
        // Tambahkan libur massal yang belum ada di kehadiran
        $libur_massal = $this->db->select('tanggal, keterangan')
            ->from('libur_massal')
            ->where('bulan', $bulan)
            ->where('tahun', $tahun)
            ->get()->result();
        
        foreach ($libur_massal as $libur) {
            if (!isset($kalender[$libur->tanggal])) {
                $kalender[$libur->tanggal] = [
                    'status' => 'libur_massal',
                    'omset' => 0,
                    'target_penjualan' => 0,
                    'jam_masuk' => null,
                    'jam_keluar' => null,
                    'is_libur_massal' => 1,
                    'keterangan' => $libur->keterangan,
                    'nama_lapak' => null,
                    'kode_lapak' => null
                ];
            }
        }
        
        return $kalender;
    }
    
    // =========================================================================
    // LAPORAN BONUS (4 methods)
    // =========================================================================
    
    /**
     * Get laporan bonus bulanan
     * 
     * @param int $bulan
     * @param int $tahun
     * @param array $filters [karyawan_id, divisi_id, status_pembayaran, target_tercapai]
     * @return array
     */
    public function get_laporan_bonus($bulan, $tahun, $filters = []) {
        $this->db->select('
            bb.*,
            k.nik,
            k.nama_lengkap,
            d.nama_divisi,
            tb.nama_target,
            tb.omset_min,
            tb.omset_max,
            tb.bonus as bonus_target,
            tb.target_harian
        ');
        $this->db->from('bonus_bulanan bb');
        $this->db->join('karyawan k', 'k.id = bb.karyawan_id');
        $this->db->join('divisi d', 'd.id = k.divisi_id');
        $this->db->join('target_bonus tb', 'tb.id = bb.target_bonus_id', 'left');
        
        $this->db->where('bb.bulan', $bulan);
        $this->db->where('bb.tahun', $tahun);
        
        // Apply filters
        if (!empty($filters['karyawan_id'])) {
            $this->db->where('bb.karyawan_id', $filters['karyawan_id']);
        }
        if (!empty($filters['divisi_id'])) {
            $this->db->where('k.divisi_id', $filters['divisi_id']);
        }
        if (!empty($filters['status_pembayaran'])) {
            $this->db->where('bb.status_pembayaran', $filters['status_pembayaran']);
        }
        if (isset($filters['target_tercapai'])) {
            if ($filters['target_tercapai']) {
                $this->db->where('bb.target_bonus_id IS NOT NULL');
            } else {
                $this->db->where('bb.target_bonus_id IS NULL');
            }
        }
        
        $this->db->order_by('bb.total_omset_bulanan', 'DESC');
        
        return $this->db->get()->result();
    }
    
    /**
     * Get ranking bonus (top performer)
     * 
     * @param int $bulan
     * @param int $tahun
     * @param int $limit
     * @return array
     */
    public function get_ranking_bonus($bulan, $tahun, $limit = 10) {
        return $this->db->select('
            bb.karyawan_id,
            k.nik,
            k.nama_lengkap,
            d.nama_divisi,
            bb.total_omset_bulanan,
            bb.bonus_amount,
            tb.nama_target,
            RANK() OVER (ORDER BY bb.total_omset_bulanan DESC) as ranking
        ')
        ->from('bonus_bulanan bb')
        ->join('karyawan k', 'k.id = bb.karyawan_id')
        ->join('divisi d', 'd.id = k.divisi_id')
        ->join('target_bonus tb', 'tb.id = bb.target_bonus_id', 'left')
        ->where('bb.bulan', $bulan)
        ->where('bb.tahun', $tahun)
        ->order_by('bb.total_omset_bulanan', 'DESC')
        ->limit($limit)
        ->get()->result();
    }
    
    /**
     * Get pencapaian target per level
     * 
     * @param int $bulan
     * @param int $tahun
     * @return array
     */
    public function get_pencapaian_target($bulan, $tahun) {
        return $this->db->select('
            tb.id as target_id,
            tb.nama_target,
            tb.omset_min,
            tb.omset_max,
            tb.bonus,
            COUNT(bb.id) as jumlah_karyawan,
            SUM(bb.bonus_amount) as total_bonus_dibayar
        ')
        ->from('target_bonus tb')
        ->join('bonus_bulanan bb', "bb.target_bonus_id = tb.id AND bb.bulan = $bulan AND bb.tahun = $tahun", 'left')
        ->group_by('tb.id')
        ->order_by('tb.omset_min', 'ASC')
        ->get()->result();
    }
    
    /**
     * Get trend bonus karyawan sepanjang tahun
     * 
     * @param int $karyawan_id
     * @param int $tahun
     * @return array
     */
    public function get_trend_bonus_karyawan($karyawan_id, $tahun) {
        $trend = [];
        
        for ($bulan = 1; $bulan <= 12; $bulan++) {
            $data = $this->db->select('total_omset_bulanan, bonus_amount')
                ->from('bonus_bulanan')
                ->where('karyawan_id', $karyawan_id)
                ->where('bulan', $bulan)
                ->where('tahun', $tahun)
                ->get()->row();
            
            $trend[] = [
                'bulan' => $bulan,
                'nama_bulan' => $this->get_nama_bulan($bulan),
                'omset' => $data->total_omset_bulanan ?? 0,
                'bonus' => $data->bonus_amount ?? 0
            ];
        }
        
        return $trend;
    }
    
    // =========================================================================
    // LAPORAN PINJAMAN (5 methods)
    // =========================================================================
    
    /**
     * Get daftar pinjaman dengan filter
     * 
     * @param array $filters [karyawan_id, status, periode_awal, periode_akhir]
     * @return array
     */
    public function get_daftar_pinjaman($filters = []) {
        $this->db->select('
            p.*,
            k.nik,
            k.nama_lengkap,
            d.nama_divisi,
            (SELECT COUNT(*) FROM potongan pot WHERE pot.pinjaman_id = p.id) as cicilan_terbayar
        ');
        $this->db->from('pinjaman p');
        $this->db->join('karyawan k', 'k.id = p.karyawan_id');
        $this->db->join('divisi d', 'd.id = k.divisi_id');
        
        // Apply filters
        if (!empty($filters['karyawan_id'])) {
            $this->db->where('p.karyawan_id', $filters['karyawan_id']);
        }
        if (!empty($filters['status'])) {
            $this->db->where('p.status', $filters['status']);
        }
        if (!empty($filters['periode_awal'])) {
            $this->db->where('p.created_at >=', $filters['periode_awal']);
        }
        if (!empty($filters['periode_akhir'])) {
            $this->db->where('p.created_at <=', $filters['periode_akhir']);
        }
        
        $this->db->order_by('p.created_at', 'DESC');
        
        return $this->db->get()->result();
    }
    
    /**
     * Get daftar pinjaman aktif (belum lunas)
     * 
     * @return array
     */
    public function get_pinjaman_aktif() {
        return $this->db->select('
            p.*,
            k.nik,
            k.nama_lengkap,
            d.nama_divisi,
            (SELECT COUNT(*) FROM potongan pot WHERE pot.pinjaman_id = p.id) as cicilan_terbayar
        ')
        ->from('pinjaman p')
        ->join('karyawan k', 'k.id = p.karyawan_id')
        ->join('divisi d', 'd.id = k.divisi_id')
        ->where('p.status', 'aktif')
        ->where('p.sisa_pinjaman >', 0)
        ->order_by('k.nama_lengkap', 'ASC')
        ->get()->result();
    }
    
    /**
     * Get history cicilan pinjaman tertentu
     * 
     * @param int $pinjaman_id
     * @return object
     */
    public function get_history_cicilan($pinjaman_id) {
        // Get info pinjaman
        $pinjaman = $this->db->select('
            p.*,
            k.nik,
            k.nama_lengkap,
            d.nama_divisi
        ')
        ->from('pinjaman p')
        ->join('karyawan k', 'k.id = p.karyawan_id')
        ->join('divisi d', 'd.id = k.divisi_id')
        ->where('p.id', $pinjaman_id)
        ->get()->row();
        
        if ($pinjaman) {
            // Get history cicilan
            // FIXED: cicilan_pinjaman -> pinjaman (valid enum value)
            $pinjaman->cicilan_history = $this->db->select('
                pot.*,
                CONCAT(pot.bulan, "/", pot.tahun) as periode
            ')
            ->from('potongan pot')
            ->where('pot.pinjaman_id', $pinjaman_id)
            ->where('pot.jenis_potongan', 'pinjaman')
            ->order_by('pot.tahun', 'ASC')
            ->order_by('pot.bulan', 'ASC')
            ->get()->result();
            
            // Hitung progress
            $total_cicilan = count($pinjaman->cicilan_history);
            $pinjaman->progress_persen = $pinjaman->jumlah_cicilan > 0 
                ? round(($total_cicilan / $pinjaman->jumlah_cicilan) * 100, 2)
                : 0;
        }
        
        return $pinjaman;
    }
    
    /**
     * Get jadwal cicilan yang harus dipotong bulan tertentu
     * 
     * @param int $bulan
     * @param int $tahun
     * @return array
     */
    public function get_jadwal_cicilan($bulan, $tahun) {
        // Pinjaman aktif yang belum dibayar cicilan bulan ini
        return $this->db->select('
            p.id as pinjaman_id,
            p.karyawan_id,
            k.nik,
            k.nama_lengkap,
            d.nama_divisi,
            p.jumlah_pinjaman,
            p.cicilan_per_bulan,
            p.sisa_pinjaman,
            p.jumlah_cicilan,
            (SELECT COUNT(*) FROM potongan pot WHERE pot.pinjaman_id = p.id) as cicilan_terbayar,
            (SELECT COUNT(*) FROM potongan pot WHERE pot.pinjaman_id = p.id AND pot.bulan = ' . $bulan . ' AND pot.tahun = ' . $tahun . ') as sudah_potong_bulan_ini
        ')
        ->from('pinjaman p')
        ->join('karyawan k', 'k.id = p.karyawan_id')
        ->join('divisi d', 'd.id = k.divisi_id')
        ->where('p.status', 'aktif')
        ->where('p.sisa_pinjaman >', 0)
        ->having('sudah_potong_bulan_ini', 0)
        ->order_by('k.nama_lengkap', 'ASC')
        ->get()->result();
    }
    
    /**
     * Get total piutang per karyawan (summary)
     * 
     * @return array
     */
    public function get_total_piutang_karyawan() {
        return $this->db->select('
            k.id as karyawan_id,
            k.nik,
            k.nama_lengkap,
            d.nama_divisi,
            COUNT(p.id) as jumlah_pinjaman_aktif,
            SUM(p.jumlah_pinjaman) as total_pinjaman,
            SUM(p.sisa_pinjaman) as total_sisa_hutang,
            SUM(p.cicilan_per_bulan) as total_cicilan_per_bulan
        ')
        ->from('pinjaman p')
        ->join('karyawan k', 'k.id = p.karyawan_id')
        ->join('divisi d', 'd.id = k.divisi_id')
        ->where('p.status', 'aktif')
        ->where('p.sisa_pinjaman >', 0)
        ->group_by('k.id')
        ->order_by('total_sisa_hutang', 'DESC')
        ->get()->result();
    }
    
    // =========================================================================
    // LAPORAN LAPAK (5 methods)
    // =========================================================================
    
    /**
     * Get ranking lapak berdasarkan omset
     * 
     * @param int $bulan
     * @param int $tahun
     * @return array
     */
    public function get_ranking_lapak($bulan, $tahun) {
        $tanggal_awal = "$tahun-" . str_pad($bulan, 2, '0', STR_PAD_LEFT) . "-01";
        $tanggal_akhir = date('Y-m-t', strtotime($tanggal_awal));
        
        return $this->db->select('
            l.id as lapak_id,
            l.kode_lapak,
            l.nama_lapak,
            l.jenis_lokasi,
            l.uang_bensin_bulanan,
            SUM(COALESCE(ol.omset_harian, 0)) as total_omset,
            SUM(COALESCE(ol.jumlah_porsi, 0)) as total_porsi,
            COUNT(DISTINCT ol.tanggal) as hari_operasional,
            AVG(COALESCE(ol.omset_harian, 0)) as rata_rata_omset_harian,
            RANK() OVER (ORDER BY SUM(COALESCE(ol.omset_harian, 0)) DESC) as ranking
        ')
        ->from('lapak l')
        ->join('omset_lapak ol', "ol.lapak_id = l.id AND ol.tanggal BETWEEN '$tanggal_awal' AND '$tanggal_akhir'", 'left')
        ->where('l.is_active', 1)
        ->group_by('l.id')
        ->order_by('total_omset', 'DESC')
        ->get()->result();
    }
    
    /**
     * Get performa lapak detail
     * 
     * @param int $lapak_id
     * @param int $bulan
     * @param int $tahun
     * @return object
     */
    public function get_performa_lapak($lapak_id, $bulan, $tahun) {
        $tanggal_awal = "$tahun-" . str_pad($bulan, 2, '0', STR_PAD_LEFT) . "-01";
        $tanggal_akhir = date('Y-m-t', strtotime($tanggal_awal));
        
        // Info lapak
        $lapak = $this->db->select('*')->from('lapak')->where('id', $lapak_id)->get()->row();
        
        if (!$lapak) return null;
        
        // Omset summary
        $omset = $this->db->select('
            SUM(omset_harian) as total_omset,
            SUM(jumlah_porsi) as total_porsi,
            COUNT(DISTINCT tanggal) as hari_operasional,
            AVG(omset_harian) as rata_rata_harian,
            MAX(omset_harian) as omset_tertinggi,
            MIN(omset_harian) as omset_terendah
        ')
        ->from('omset_lapak')
        ->where('lapak_id', $lapak_id)
        ->where('tanggal >=', $tanggal_awal)
        ->where('tanggal <=', $tanggal_akhir)
        ->get()->row();
        
        $lapak->omset = $omset;
        $lapak->periode = $this->get_nama_bulan($bulan) . ' ' . $tahun;
        
        // Karyawan yang bertugas
        $lapak->karyawan = $this->db->select('
            k.id,
            k.nik,
            k.nama_lengkap,
            pl.jenis_penugasan,
            pl.is_primary
        ')
        ->from('penugasan_lapak pl')
        ->join('karyawan k', 'k.id = pl.karyawan_id')
        ->where('pl.lapak_id', $lapak_id)
        ->where('pl.status', 'aktif')
        ->get()->result();
        
        // Biaya operasional
        $lapak->biaya_bensin = $lapak->uang_bensin_bulanan;
        $lapak->biaya_uang_bersih_alat = $this->db->select('SUM(jumlah) as total')
            ->from('uang_bersih_alat_lapak')
            ->where('lapak_id', $lapak_id)
            ->where('bulan', $bulan)
            ->where('tahun', $tahun)
            ->get()->row()->total ?? 0;
        
        return $lapak;
    }
    
    /**
     * Get omset lapak harian (untuk grafik)
     * 
     * @param int $lapak_id
     * @param int $bulan
     * @param int $tahun
     * @return array
     */
    public function get_omset_lapak_harian($lapak_id, $bulan, $tahun) {
        $tanggal_awal = "$tahun-" . str_pad($bulan, 2, '0', STR_PAD_LEFT) . "-01";
        $tanggal_akhir = date('Y-m-t', strtotime($tanggal_awal));
        
        return $this->db->select('
            ol.tanggal,
            ol.omset_harian,
            ol.jumlah_porsi,
            k.nama_lengkap as karyawan
        ')
        ->from('omset_lapak ol')
        ->join('karyawan k', 'k.id = ol.karyawan_id', 'left')
        ->where('ol.lapak_id', $lapak_id)
        ->where('ol.tanggal >=', $tanggal_awal)
        ->where('ol.tanggal <=', $tanggal_akhir)
        ->order_by('ol.tanggal', 'ASC')
        ->get()->result();
    }
    
    /**
     * Get biaya operasional per lapak
     * 
     * @param int $bulan
     * @param int $tahun
     * @return array
     */
    public function get_biaya_operasional_lapak($bulan, $tahun) {
        return $this->db->select('
            l.id as lapak_id,
            l.kode_lapak,
            l.nama_lapak,
            l.uang_bensin_bulanan as biaya_bensin,
            COALESCE(uba.total_uang_bersih_alat, 0) as biaya_uang_bersih_alat,
            (l.uang_bensin_bulanan + COALESCE(uba.total_uang_bersih_alat, 0)) as total_biaya
        ')
        ->from('lapak l')
        ->join('(SELECT lapak_id, SUM(jumlah) as total_uang_bersih_alat 
                 FROM uang_bersih_alat_lapak 
                 WHERE bulan = ' . $bulan . ' AND tahun = ' . $tahun . ' 
                 GROUP BY lapak_id) uba', 'uba.lapak_id = l.id', 'left')
        ->where('l.is_active', 1)
        ->order_by('total_biaya', 'DESC')
        ->get()->result();
    }
    
    /**
     * Get profit per lapak (omset - biaya operasional)
     * 
     * @param int $bulan
     * @param int $tahun
     * @return array
     */
    public function get_profit_lapak($bulan, $tahun) {
        $tanggal_awal = "$tahun-" . str_pad($bulan, 2, '0', STR_PAD_LEFT) . "-01";
        $tanggal_akhir = date('Y-m-t', strtotime($tanggal_awal));
        
        return $this->db->select("
            l.id as lapak_id,
            l.kode_lapak,
            l.nama_lapak,
            COALESCE(omset.total_omset, 0) as total_omset,
            l.uang_bensin_bulanan as biaya_bensin,
            COALESCE(uba.total_uang_bersih_alat, 0) as biaya_uang_bersih_alat,
            (l.uang_bensin_bulanan + COALESCE(uba.total_uang_bersih_alat, 0)) as total_biaya,
            (COALESCE(omset.total_omset, 0) - l.uang_bensin_bulanan - COALESCE(uba.total_uang_bersih_alat, 0)) as profit
        ")
        ->from('lapak l')
        ->join("(SELECT lapak_id, SUM(omset_harian) as total_omset 
                 FROM omset_lapak 
                 WHERE tanggal BETWEEN '$tanggal_awal' AND '$tanggal_akhir' 
                 GROUP BY lapak_id) omset", 'omset.lapak_id = l.id', 'left')
        ->join('(SELECT lapak_id, SUM(jumlah) as total_uang_bersih_alat 
                 FROM uang_bersih_alat_lapak 
                 WHERE bulan = ' . $bulan . ' AND tahun = ' . $tahun . ' 
                 GROUP BY lapak_id) uba', 'uba.lapak_id = l.id', 'left')
        ->where('l.is_active', 1)
        ->order_by('profit', 'DESC')
        ->get()->result();
    }
    
    // =========================================================================
    // LAPORAN KARYAWAN (5 methods)
    // =========================================================================
    
    /**
     * Get daftar karyawan dengan filter
     * 
     * @param array $filters [status, divisi_id, tanggal_masuk_dari, tanggal_masuk_sampai]
     * @return array
     */
    public function get_daftar_karyawan($filters = []) {
        $this->db->select("
            k.*,
            COALESCE(d.nama_divisi, 'Tidak Ada Divisi') as nama_divisi,
            COALESCE(d.gaji_pokok_bulanan, 0) as gaji_pokok_bulanan,
            TIMESTAMPDIFF(YEAR, k.tanggal_masuk, CURDATE()) as masa_kerja_tahun,
            TIMESTAMPDIFF(MONTH, k.tanggal_masuk, CURDATE()) % 12 as masa_kerja_bulan,
            COALESCE((SELECT COUNT(*) FROM penugasan_lapak pl WHERE pl.karyawan_id = k.id AND pl.status = 'aktif'), 0) as jumlah_lapak,
            COALESCE((SELECT SUM(sisa_pinjaman) FROM pinjaman p WHERE p.karyawan_id = k.id AND p.status = 'aktif'), 0) as total_hutang
        ", FALSE);
        $this->db->from('karyawan k');
        $this->db->join('divisi d', 'd.id = k.divisi_id', 'left');
        
        // Apply filters
        // Filter status karyawan (aktif/non-aktif/resign) - kolom 'status'
        if (!empty($filters['status'])) {
            $this->db->where('k.status', $filters['status']);
        }
        if (!empty($filters['divisi_id'])) {
            $this->db->where('k.divisi_id', $filters['divisi_id']);
        }
        if (!empty($filters['tanggal_masuk_dari'])) {
            $this->db->where('k.tanggal_masuk >=', $filters['tanggal_masuk_dari']);
        }
        if (!empty($filters['tanggal_masuk_sampai'])) {
            $this->db->where('k.tanggal_masuk <=', $filters['tanggal_masuk_sampai']);
        }
        
        $this->db->order_by('k.nama_lengkap', 'ASC');
        
        return $this->db->get()->result();
    }
    
    /**
     * Get profil lengkap karyawan
     * 
     * @param int $karyawan_id
     * @return object|null
     */
    public function get_profil_lengkap($karyawan_id) {
        $karyawan = $this->db->select('
            k.*,
            d.nama_divisi,
            d.gaji_pokok_bulanan,
            d.uang_bensin_per_km,
            TIMESTAMPDIFF(YEAR, k.tanggal_masuk, CURDATE()) as masa_kerja_tahun,
            TIMESTAMPDIFF(MONTH, k.tanggal_masuk, CURDATE()) % 12 as masa_kerja_bulan
        ')
        ->from('karyawan k')
        ->join('divisi d', 'd.id = k.divisi_id')
        ->where('k.id', $karyawan_id)
        ->get()->row();
        
        if (!$karyawan) return null;
        
        // Lapak yang ditugaskan
        $karyawan->lapak = $this->db->select('
            l.id,
            l.kode_lapak,
            l.nama_lapak,
            pl.jenis_penugasan,
            pl.is_primary,
            pl.tanggal_mulai
        ')
        ->from('penugasan_lapak pl')
        ->join('lapak l', 'l.id = pl.lapak_id')
        ->where('pl.karyawan_id', $karyawan_id)
        ->where('pl.status', 'aktif')
        ->where('l.is_active', 1)
        ->get()->result();
        
        // Pinjaman aktif
        $karyawan->pinjaman = $this->db->select('*')
            ->from('pinjaman')
            ->where('karyawan_id', $karyawan_id)
            ->where('status', 'aktif')
            ->get()->result();
        
        // Summary gaji 3 bulan terakhir
        $karyawan->gaji_terakhir = $this->db->select('bulan, tahun, gaji_bersih')
            ->from('penggajian')
            ->where('karyawan_id', $karyawan_id)
            ->order_by('tahun', 'DESC')
            ->order_by('bulan', 'DESC')
            ->limit(3)
            ->get()->result();
        
        // Summary bonus 3 bulan terakhir
        $karyawan->bonus_terakhir = $this->db->select('bulan, tahun, total_omset_bulanan, bonus_amount')
            ->from('bonus_bulanan')
            ->where('karyawan_id', $karyawan_id)
            ->order_by('tahun', 'DESC')
            ->order_by('bulan', 'DESC')
            ->limit(3)
            ->get()->result();
        
        return $karyawan;
    }
    
    /**
     * Get history gaji karyawan sepanjang tahun
     * 
     * @param int $karyawan_id
     * @param int $tahun
     * @return array
     */
    public function get_history_gaji($karyawan_id, $tahun) {
        $history = [];
        
        for ($bulan = 1; $bulan <= 12; $bulan++) {
            $gaji = $this->db->select('
                gaji_pokok_bersih,
                total_bonus_omset,
                total_uang_bensin,
                total_uang_bersih_alat,
                bonus_tidak_libur,
                potongan_libur,
                potongan_alpha,
                total_potongan,
                gaji_bersih,
                status
            ')
            ->from('penggajian')
            ->where('karyawan_id', $karyawan_id)
            ->where('bulan', $bulan)
            ->where('tahun', $tahun)
            ->get()->row();
            
            $history[] = [
                'bulan' => $bulan,
                'nama_bulan' => $this->get_nama_bulan($bulan),
                'data' => $gaji
            ];
        }
        
        return $history;
    }
    
    /**
     * Get statistik karyawan (summary)
     * 
     * @return object
     */
    public function get_statistik_karyawan() {
        $stats = new stdClass();
        
        // Total per status (kolom 'status' untuk aktif/non-aktif/resign)
        $stats->total_aktif = $this->db->where('status', 'aktif')
                                        ->count_all_results('karyawan');
        $stats->total_nonaktif = $this->db->where('status', 'non-aktif')
                                          ->count_all_results('karyawan');
        $stats->total_resign = $this->db->where('status', 'resign')
                                       ->count_all_results('karyawan');
        
        // Per divisi
        $stats->per_divisi = $this->db->select('
            d.nama_divisi,
            COUNT(k.id) as jumlah
        ')
        ->from('karyawan k')
        ->join('divisi d', 'd.id = k.divisi_id')
        ->where('k.status', 'aktif')
        ->group_by('d.id')
        ->get()->result();
        
        // Rata-rata masa kerja
        $stats->rata_rata_masa_kerja = $this->db->select('
            AVG(TIMESTAMPDIFF(MONTH, tanggal_masuk, CURDATE())) as rata_rata_bulan
        ')
        ->from('karyawan')
        ->where('status', 'aktif')
        ->get()->row()->rata_rata_bulan ?? 0;
        
        // Karyawan baru bulan ini
        $bulan_ini = date('Y-m-01');
        $stats->karyawan_baru = $this->db->where('tanggal_masuk >=', $bulan_ini)
                                          ->count_all_results('karyawan');
        
        return $stats;
    }
    
    /**
     * Get karyawan berdasarkan masa kerja
     * 
     * @param string $kategori [baru, 1-3tahun, 3-5tahun, senior]
     * @return array
     */
    public function get_karyawan_by_masa_kerja($kategori = null) {
        $this->db->select('
            k.*,
            d.nama_divisi,
            TIMESTAMPDIFF(MONTH, k.tanggal_masuk, CURDATE()) as masa_kerja_bulan,
            TIMESTAMPDIFF(YEAR, k.tanggal_masuk, CURDATE()) as masa_kerja_tahun
        ');
        $this->db->from('karyawan k');
        $this->db->join('divisi d', 'd.id = k.divisi_id');
        $this->db->where('k.status', 'aktif');
        
        if ($kategori) {
            switch ($kategori) {
                case 'baru': // < 1 tahun
                    $this->db->where('TIMESTAMPDIFF(YEAR, k.tanggal_masuk, CURDATE()) <', 1);
                    break;
                case '1-3tahun':
                    $this->db->where('TIMESTAMPDIFF(YEAR, k.tanggal_masuk, CURDATE()) >=', 1);
                    $this->db->where('TIMESTAMPDIFF(YEAR, k.tanggal_masuk, CURDATE()) <', 3);
                    break;
                case '3-5tahun':
                    $this->db->where('TIMESTAMPDIFF(YEAR, k.tanggal_masuk, CURDATE()) >=', 3);
                    $this->db->where('TIMESTAMPDIFF(YEAR, k.tanggal_masuk, CURDATE()) <', 5);
                    break;
                case 'senior': // >= 5 tahun
                    $this->db->where('TIMESTAMPDIFF(YEAR, k.tanggal_masuk, CURDATE()) >=', 5);
                    break;
            }
        }
        
        $this->db->order_by('masa_kerja_bulan', 'DESC');
        
        return $this->db->get()->result();
    }
    
    // =========================================================================
    // REKAP TAHUNAN (4 methods)
    // =========================================================================
    
    /**
     * Get rekap tahunan (summary seluruh komponen)
     * 
     * @param int $tahun
     * @return object
     */
    public function get_rekap_tahunan($tahun) {
        $rekap = new stdClass();
        $rekap->tahun = $tahun;
        
        // Total pengeluaran gaji
        $gaji = $this->db->select('
            SUM(gaji_pokok_bersih) as total_gaji_pokok,
            SUM(total_bonus_omset) as total_bonus_omset,
            SUM(total_uang_bensin) as total_uang_bensin,
            SUM(total_uang_bersih_alat) as total_uang_bersih_alat,
            SUM(bonus_tidak_libur) as total_bonus_tidak_libur,
            SUM(potongan_libur + potongan_alpha) as total_potongan_absensi,
            SUM(total_potongan) as total_potongan,
            SUM(gaji_bersih) as total_gaji_bersih,
            COUNT(DISTINCT karyawan_id) as jumlah_karyawan
        ')
        ->from('penggajian')
        ->where('tahun', $tahun)
        ->get()->row();
        
        $rekap->gaji = $gaji;
        
        // Total omset
        $rekap->total_omset = $this->db->select('SUM(omset_harian) as total')
            ->from('omset_lapak')
            ->where('YEAR(tanggal)', $tahun)
            ->get()->row()->total ?? 0;
        
        // Total bonus
        $rekap->total_bonus = $this->db->select('SUM(bonus_amount) as total')
            ->from('bonus_bulanan')
            ->where('tahun', $tahun)
            ->get()->row()->total ?? 0;
        
        // Total pinjaman
        $pinjaman = $this->db->select('
            SUM(jumlah_pinjaman) as total_pinjaman,
            COUNT(*) as jumlah_pinjaman
        ')
        ->from('pinjaman')
        ->where('YEAR(created_at)', $tahun)
        ->get()->row();
        
        $rekap->pinjaman = $pinjaman;
        
        // Statistik kehadiran (sesuai enum baru: kerja, sakit, izin, alpha, libur_massal)
        $kehadiran = $this->db->select("
            SUM(CASE WHEN status = 'kerja' THEN 1 ELSE 0 END) as total_kerja,
            SUM(CASE WHEN status = 'sakit' AND is_libur_massal = 0 THEN 1 ELSE 0 END) as total_sakit,
            SUM(CASE WHEN status = 'izin' AND is_libur_massal = 0 THEN 1 ELSE 0 END) as total_izin,
            SUM(CASE WHEN status = 'alpha' THEN 1 ELSE 0 END) as total_alpha,
            SUM(CASE WHEN status = 'libur_massal' OR is_libur_massal = 1 THEN 1 ELSE 0 END) as total_libur_massal
        ")
        ->from('kehadiran')
        ->where('YEAR(tanggal)', $tahun)
        ->get()->row();
        
        // Backward compatibility
        $kehadiran->total_hadir = $kehadiran->total_kerja ?? 0;
        
        $rekap->kehadiran = $kehadiran;
        
        // Top lapak
        $rekap->top_lapak = $this->db->select('
            l.nama_lapak,
            SUM(ol.omset_harian) as total_omset
        ')
        ->from('omset_lapak ol')
        ->join('lapak l', 'l.id = ol.lapak_id')
        ->where('YEAR(ol.tanggal)', $tahun)
        ->where('l.is_active', 1)
        ->group_by('ol.lapak_id')
        ->order_by('total_omset', 'DESC')
        ->limit(5)
        ->get()->result();
        
        return $rekap;
    }
    
    /**
     * Get trend bulanan sepanjang tahun (untuk grafik)
     * 
     * @param int $tahun
     * @return array
     */
    public function get_trend_bulanan($tahun) {
        $trend = [];
        
        for ($bulan = 1; $bulan <= 12; $bulan++) {
            $tanggal_awal = "$tahun-" . str_pad($bulan, 2, '0', STR_PAD_LEFT) . "-01";
            $tanggal_akhir = date('Y-m-t', strtotime($tanggal_awal));
            
            // Gaji
            $gaji = $this->db->select('SUM(gaji_bersih) as total')
                ->from('penggajian')
                ->where('bulan', $bulan)
                ->where('tahun', $tahun)
                ->get()->row()->total ?? 0;
            
            // Omset
            $omset = $this->db->select('SUM(omset_harian) as total')
                ->from('omset_lapak')
                ->where('tanggal >=', $tanggal_awal)
                ->where('tanggal <=', $tanggal_akhir)
                ->get()->row()->total ?? 0;
            
            // Bonus
            $bonus = $this->db->select('SUM(bonus_amount) as total')
                ->from('bonus_bulanan')
                ->where('bulan', $bulan)
                ->where('tahun', $tahun)
                ->get()->row()->total ?? 0;
            
            // Kehadiran (status 'kerja' sesuai enum baru)
            $hadir = $this->db->where('tanggal >=', $tanggal_awal)
                              ->where('tanggal <=', $tanggal_akhir)
                              ->where('status', 'kerja')
                              ->count_all_results('kehadiran');
            
            $trend[] = [
                'bulan' => $bulan,
                'nama_bulan' => $this->get_nama_bulan($bulan),
                'total_gaji' => $gaji,
                'total_omset' => $omset,
                'total_bonus' => $bonus,
                'total_hadir' => $hadir
            ];
        }
        
        return $trend;
    }
    
    /**
     * Get perbandingan 2 tahun
     * 
     * @param int $tahun1
     * @param int $tahun2
     * @return object
     */
    public function get_perbandingan_tahun($tahun1, $tahun2) {
        $perbandingan = new stdClass();
        
        $perbandingan->tahun1 = $this->get_rekap_tahunan($tahun1);
        $perbandingan->tahun2 = $this->get_rekap_tahunan($tahun2);
        
        // Hitung persentase perubahan
        $gaji1 = $perbandingan->tahun1->gaji->total_gaji_bersih ?? 0;
        $gaji2 = $perbandingan->tahun2->gaji->total_gaji_bersih ?? 0;
        $perbandingan->perubahan_gaji = $gaji1 > 0 ? round((($gaji2 - $gaji1) / $gaji1) * 100, 2) : 0;
        
        $omset1 = $perbandingan->tahun1->total_omset ?? 0;
        $omset2 = $perbandingan->tahun2->total_omset ?? 0;
        $perbandingan->perubahan_omset = $omset1 > 0 ? round((($omset2 - $omset1) / $omset1) * 100, 2) : 0;
        
        $bonus1 = $perbandingan->tahun1->total_bonus ?? 0;
        $bonus2 = $perbandingan->tahun2->total_bonus ?? 0;
        $perbandingan->perubahan_bonus = $bonus1 > 0 ? round((($bonus2 - $bonus1) / $bonus1) * 100, 2) : 0;
        
        return $perbandingan;
    }
    
    /**
     * Get top performer tahun
     * 
     * @param int $tahun
     * @param int $limit
     * @return array
     */
    public function get_top_performer($tahun, $limit = 10) {
        return $this->db->select('
            k.id as karyawan_id,
            k.nik,
            k.nama_lengkap,
            d.nama_divisi,
            SUM(bb.total_omset_bulanan) as total_omset,
            SUM(bb.bonus_amount) as total_bonus,
            (SELECT COUNT(*) FROM kehadiran kh 
             WHERE kh.karyawan_id = k.id 
             AND YEAR(kh.tanggal) = ' . $tahun . ' 
             AND kh.status = "kerja") as total_kerja,
            (SELECT COUNT(*) FROM kehadiran kh2 
             WHERE kh2.karyawan_id = k.id 
             AND YEAR(kh2.tanggal) = ' . $tahun . ' 
             AND kh2.status = "alpha") as total_alpha
        ')
        ->from('karyawan k')
        ->join('divisi d', 'd.id = k.divisi_id')
        ->join('bonus_bulanan bb', 'bb.karyawan_id = k.id AND bb.tahun = ' . $tahun, 'left')
        ->where('k.status', 'aktif')
        ->group_by('k.id')
        ->order_by('total_omset', 'DESC')
        ->limit($limit)
        ->get()->result();
    }
    
    // =========================================================================
    // EXPORT HELPER METHODS
    // =========================================================================
    
    /**
     * Get data untuk export Excel laporan gaji
     * 
     * @param int $bulan
     * @param int $tahun
     * @return array
     */
    public function get_export_gaji($bulan, $tahun) {
        return $this->get_laporan_gaji($bulan, $tahun);
    }
    
    /**
     * Get data untuk export Excel laporan kehadiran
     * 
     * @param int $bulan
     * @param int $tahun
     * @return array
     */
    public function get_export_kehadiran($bulan, $tahun) {
        return $this->get_rekap_kehadiran($bulan, $tahun);
    }
    
    /**
     * Get list divisi untuk dropdown filter
     * 
     * @return array
     */
    public function get_divisi_dropdown() {
        return $this->db->select('id, nama_divisi')
            ->from('divisi')
            ->order_by('nama_divisi', 'ASC')
            ->get()->result();
    }
    
    /**
     * Get list karyawan aktif untuk dropdown filter
     * 
     * @return array
     */
    public function get_karyawan_dropdown() {
        return $this->db->select('id, nik, nama_lengkap')
            ->from('karyawan')
            ->where('status', 'aktif')
            ->order_by('nama_lengkap', 'ASC')
            ->get()->result();
    }
    
    /**
     * Get list lapak aktif untuk dropdown filter
     * 
     * @return array
     */
    public function get_lapak_dropdown() {
        return $this->db->select('id, kode_lapak, nama_lapak')
            ->from('lapak')
            ->where('is_active', 1)
            ->order_by('nama_lapak', 'ASC')
            ->get()->result();
    }
    
    /**
     * Get list tahun yang ada data penggajian
     * 
     * @return array
     */
    public function get_tahun_dropdown() {
        // FIXED: Correct DISTINCT syntax for CodeIgniter
        return $this->db->distinct()
            ->select('tahun')
            ->from('penggajian')
            ->order_by('tahun', 'DESC')
            ->get()->result();
    }
}