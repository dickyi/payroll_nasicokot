<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Rekap_libur_model
 * 
 * Model untuk manajemen tabel rekap_libur_bulanan
 * Mengelola rekap penggunaan jatah libur karyawan per bulan
 * 
 * @package     Payroll Nasi Cokot
 * @author      Administrator
 * @version     1.0 (Migration v2)
 * @since       2025
 * 
 * TABEL: rekap_libur_bulanan
 * - id (PK)
 * - karyawan_id (FK -> karyawan.id)
 * - bulan (TINYINT 1-12)
 * - tahun (YEAR)
 * - jatah_libur_wajib (INT) - jatah per bulan dari settings
 * - libur_wajib_terpakai (INT) - libur wajib yang diambil
 * - libur_tambahan_terpakai (INT) - libur tambahan yang diambil
 * - sakit_terpakai (INT) - hari sakit (exclude libur massal)
 * - izin_terpakai (INT) - hari izin (exclude libur massal)
 * - alpha_terpakai (INT) - hari alpha
 * - libur_massal (INT) - jumlah hari libur massal
 * - sisa_jatah (INT) - sisa jatah = jatah - (libur_wajib + libur_tambahan)
 * - kelebihan_libur (INT) - jika melebihi jatah
 * - potongan_libur (DECIMAL) - potongan gaji karena kelebihan
 * - created_at, updated_at
 * 
 * UNIQUE KEY: (karyawan_id, bulan, tahun)
 * 
 * CATATAN PENTING:
 * - Libur massal TIDAK mengurangi jatah libur
 * - Sakit/Izin pada hari libur massal TIDAK dihitung
 * - Potongan = kelebihan_libur × gaji_pokok_harian
 */
class Rekap_libur_model extends CI_Model {
    
    private $table = 'rekap_libur_bulanan';
    
    /**
     * Constructor
     */
    public function __construct() {
        parent::__construct();
    }
    
    // ==========================================
    // SECTION 1: BASIC CRUD
    // ==========================================
    
    /**
     * Get all rekap libur dengan filter
     * 
     * @param array $filter Filter options
     * @return array
     */
    public function get_all($filter = []) {
        
        $this->db->select('
            rl.*,
            k.nik,
            k.nama_lengkap,
            k.status_karyawan,
            d.nama_divisi,
            d.kode_divisi
        ');
        $this->db->from($this->table . ' rl');
        $this->db->join('karyawan k', 'k.id = rl.karyawan_id', 'left');
        $this->db->join('divisi d', 'd.id = k.divisi_id', 'left');
        
        // Filter by karyawan
        if (!empty($filter['karyawan_id'])) {
            $this->db->where('rl.karyawan_id', $filter['karyawan_id']);
        }
        
        // Filter by bulan
        if (!empty($filter['bulan'])) {
            $this->db->where('rl.bulan', $filter['bulan']);
        }
        
        // Filter by tahun
        if (!empty($filter['tahun'])) {
            $this->db->where('rl.tahun', $filter['tahun']);
        }
        
        // Filter by divisi
        if (!empty($filter['divisi_id'])) {
            $this->db->where('k.divisi_id', $filter['divisi_id']);
        }
        
        // Filter karyawan yang kelebihan libur
        if (!empty($filter['kelebihan_only'])) {
            $this->db->where('rl.kelebihan_libur >', 0);
        }
        
        // Filter karyawan aktif saja
        if (!empty($filter['aktif_only'])) {
            $this->db->where('k.status', 'aktif');
        }
        
        // Search
        if (!empty($filter['search'])) {
            $this->db->group_start();
            $this->db->like('k.nama_lengkap', $filter['search']);
            $this->db->or_like('k.nik', $filter['search']);
            $this->db->group_end();
        }
        
        // Sorting
        $this->db->order_by('k.nama_lengkap', 'ASC');
        
        return $this->db->get()->result();
    }
    
    /**
     * Get rekap libur by ID
     * 
     * @param int $id
     * @return object|null
     */
    public function get_by_id($id) {
        
        $this->db->select('
            rl.*,
            k.nik,
            k.nama_lengkap,
            k.status_karyawan,
            k.gaji_pokok_override,
            d.nama_divisi,
            d.kode_divisi,
            d.gaji_pokok_harian
        ');
        $this->db->from($this->table . ' rl');
        $this->db->join('karyawan k', 'k.id = rl.karyawan_id', 'left');
        $this->db->join('divisi d', 'd.id = k.divisi_id', 'left');
        $this->db->where('rl.id', $id);
        
        return $this->db->get()->row();
    }
    
    /**
     * Get rekap libur by karyawan dan periode
     * 
     * @param int $karyawan_id
     * @param int $bulan
     * @param int $tahun
     * @return object|null
     */
    public function get_by_karyawan_periode($karyawan_id, $bulan, $tahun) {
        
        $this->db->where('karyawan_id', $karyawan_id);
        $this->db->where('bulan', $bulan);
        $this->db->where('tahun', $tahun);
        
        return $this->db->get($this->table)->row();
    }
    
    /**
     * Get atau create rekap libur
     * Jika belum ada, hitung dan buat baru
     * 
     * @param int $karyawan_id
     * @param int $bulan
     * @param int $tahun
     * @return object
     */
    public function get_or_create($karyawan_id, $bulan, $tahun) {
        
        $existing = $this->get_by_karyawan_periode($karyawan_id, $bulan, $tahun);
        
        if ($existing) {
            return $existing;
        }
        
        // Hitung dan create
        $this->hitung_rekap($karyawan_id, $bulan, $tahun);
        
        return $this->get_by_karyawan_periode($karyawan_id, $bulan, $tahun);
    }
    
    /**
     * Insert rekap libur
     * 
     * @param array $data
     * @return int|bool
     */
    public function insert($data) {
        
        $data['created_at'] = date('Y-m-d H:i:s');
        $data['updated_at'] = date('Y-m-d H:i:s');
        
        if ($this->db->insert($this->table, $data)) {
            return $this->db->insert_id();
        }
        
        return false;
    }
    
    /**
     * Update rekap libur
     * 
     * @param int $id
     * @param array $data
     * @return bool
     */
    public function update($id, $data) {
        
        $data['updated_at'] = date('Y-m-d H:i:s');
        
        $this->db->where('id', $id);
        return $this->db->update($this->table, $data);
    }
    
    /**
     * Delete rekap libur
     * 
     * @param int $id
     * @return bool
     */
    public function delete($id) {
        
        $this->db->where('id', $id);
        return $this->db->delete($this->table);
    }
    
    /**
     * Delete by karyawan dan periode
     * 
     * @param int $karyawan_id
     * @param int $bulan
     * @param int $tahun
     * @return bool
     */
    public function delete_by_karyawan_periode($karyawan_id, $bulan, $tahun) {
        
        $this->db->where('karyawan_id', $karyawan_id);
        $this->db->where('bulan', $bulan);
        $this->db->where('tahun', $tahun);
        
        return $this->db->delete($this->table);
    }
    
    // ==========================================
    // SECTION 2: PERHITUNGAN REKAP
    // ==========================================
    
    /**
     * Hitung dan simpan rekap libur untuk karyawan
     * 
     * @param int $karyawan_id
     * @param int $bulan
     * @param int $tahun
     * @param bool $force_update Update meskipun sudah ada
     * @return object|bool
     */
    public function hitung_rekap($karyawan_id, $bulan, $tahun, $force_update = false) {
        
        // Check existing
        $existing = $this->get_by_karyawan_periode($karyawan_id, $bulan, $tahun);
        
        if ($existing && !$force_update) {
            return $existing;
        }
        
        // Get jatah libur dari settings
        $jatah_libur = $this->get_jatah_libur_setting();
        
        // Hitung dari kehadiran
        // PENTING: Sakit/Izin dengan is_libur_massal = 1 TIDAK dihitung
        $this->db->select("
            COUNT(CASE WHEN status = 'libur_wajib' THEN 1 END) as libur_wajib,
            COUNT(CASE WHEN status = 'libur_tambahan' THEN 1 END) as libur_tambahan,
            COUNT(CASE WHEN status = 'sakit' AND is_libur_massal = 0 THEN 1 END) as sakit,
            COUNT(CASE WHEN status = 'izin' AND is_libur_massal = 0 THEN 1 END) as izin,
            COUNT(CASE WHEN status = 'alpha' THEN 1 END) as alpha,
            COUNT(CASE WHEN is_libur_massal = 1 THEN 1 END) as libur_massal
        ");
        $this->db->from('kehadiran');
        $this->db->where('karyawan_id', $karyawan_id);
        $this->db->where('MONTH(tanggal)', $bulan);
        $this->db->where('YEAR(tanggal)', $tahun);
        
        $kehadiran = $this->db->get()->row();
        
        // Hitung sisa dan kelebihan
        $total_libur_terpakai = (int) $kehadiran->libur_wajib + (int) $kehadiran->libur_tambahan;
        $sisa_jatah = $jatah_libur - $total_libur_terpakai;
        $kelebihan_libur = $sisa_jatah < 0 ? abs($sisa_jatah) : 0;
        $sisa_jatah = max(0, $sisa_jatah);
        
        // Hitung potongan
        $potongan_libur = $this->hitung_potongan_libur($karyawan_id, $kelebihan_libur);
        
        // Prepare data
        $data = [
            'karyawan_id' => $karyawan_id,
            'bulan' => $bulan,
            'tahun' => $tahun,
            'jatah_libur_wajib' => $jatah_libur,
            'libur_wajib_terpakai' => (int) $kehadiran->libur_wajib,
            'libur_tambahan_terpakai' => (int) $kehadiran->libur_tambahan,
            'sakit_terpakai' => (int) $kehadiran->sakit,
            'izin_terpakai' => (int) $kehadiran->izin,
            'alpha_terpakai' => (int) $kehadiran->alpha,
            'libur_massal' => (int) $kehadiran->libur_massal,
            'sisa_jatah' => $sisa_jatah,
            'kelebihan_libur' => $kelebihan_libur,
            'potongan_libur' => $potongan_libur
        ];
        
        // Insert atau update
        if ($existing) {
            $this->update($existing->id, $data);
            return $this->get_by_id($existing->id);
        } else {
            $id = $this->insert($data);
            return $this->get_by_id($id);
        }
    }
    
    /**
     * Hitung potongan libur berdasarkan kelebihan
     * 
     * @param int $karyawan_id
     * @param int $kelebihan_hari
     * @return float
     */
    public function hitung_potongan_libur($karyawan_id, $kelebihan_hari) {
        
        if ($kelebihan_hari <= 0) {
            return 0;
        }
        
        // Get gaji harian karyawan (dengan priority logic)
        $gaji_harian = $this->get_gaji_harian_karyawan($karyawan_id);
        
        return $kelebihan_hari * $gaji_harian;
    }
    
    /**
     * Get gaji harian karyawan dengan priority logic
     * 
     * @param int $karyawan_id
     * @return float
     */
    private function get_gaji_harian_karyawan($karyawan_id) {
        
        // Get karyawan data
        $this->db->select('
            k.gaji_pokok_override,
            k.status_karyawan,
            k.divisi_id,
            d.gaji_pokok_harian as divisi_gaji_harian
        ');
        $this->db->from('karyawan k');
        $this->db->join('divisi d', 'd.id = k.divisi_id', 'left');
        $this->db->where('k.id', $karyawan_id);
        $karyawan = $this->db->get()->row();
        
        if (!$karyawan) {
            return 0;
        }
        
        // Priority 1: gaji_pokok_override
        if (!empty($karyawan->gaji_pokok_override) && $karyawan->gaji_pokok_override > 0) {
            return round($karyawan->gaji_pokok_override / 30, 0);
        }
        
        // Priority 2: gaji_status_karyawan
        if (!empty($karyawan->divisi_id) && !empty($karyawan->status_karyawan)) {
            $this->db->where('divisi_id', $karyawan->divisi_id);
            $this->db->where('status_karyawan', $karyawan->status_karyawan);
            $gaji_status = $this->db->get('gaji_status_karyawan')->row();
            
            if ($gaji_status && $gaji_status->gaji_pokok_harian > 0) {
                return (float) $gaji_status->gaji_pokok_harian;
            }
        }
        
        // Priority 3: divisi.gaji_pokok_harian
        return (float) ($karyawan->divisi_gaji_harian ?? 0);
    }
    
    /**
     * Get jatah libur dari settings
     * 
     * @return int
     */
    public function get_jatah_libur_setting() {
        
        $this->db->where('setting_key', 'libur_wajib_per_bulan');
        $setting = $this->db->get('settings')->row();
        
        return $setting ? (int) $setting->setting_value : 2; // Default 2 hari
    }
    
    /**
     * Hitung rekap untuk semua karyawan aktif
     * 
     * @param int $bulan
     * @param int $tahun
     * @param bool $force_update
     * @return array Results
     */
    public function hitung_rekap_all($bulan, $tahun, $force_update = false) {
        
        $results = [
            'success' => 0,
            'skipped' => 0,
            'failed' => 0
        ];
        
        // Get all karyawan aktif
        $this->db->select('id');
        $this->db->where('status', 'aktif');
        $karyawan_list = $this->db->get('karyawan')->result();
        
        foreach ($karyawan_list as $karyawan) {
            $existing = $this->get_by_karyawan_periode($karyawan->id, $bulan, $tahun);
            
            if ($existing && !$force_update) {
                $results['skipped']++;
                continue;
            }
            
            if ($this->hitung_rekap($karyawan->id, $bulan, $tahun, $force_update)) {
                $results['success']++;
            } else {
                $results['failed']++;
            }
        }
        
        return $results;
    }
    
    /**
     * Recalculate rekap untuk periode tertentu
     * Biasanya dipanggil setelah ada perubahan kehadiran
     * 
     * @param int $bulan
     * @param int $tahun
     * @return array Results
     */
    public function recalculate_periode($bulan, $tahun) {
        
        return $this->hitung_rekap_all($bulan, $tahun, true);
    }
    
    // ==========================================
    // SECTION 3: QUERY BY PERIODE
    // ==========================================
    
    /**
     * Get rekap untuk periode bulan/tahun
     * 
     * @param int $bulan
     * @param int $tahun
     * @return array
     */
    public function get_by_periode($bulan, $tahun) {
        
        return $this->get_all([
            'bulan' => $bulan,
            'tahun' => $tahun,
            'aktif_only' => true
        ]);
    }
    
    /**
     * Get rekap tahunan untuk karyawan
     * 
     * @param int $karyawan_id
     * @param int $tahun
     * @return array
     */
    public function get_rekap_tahunan($karyawan_id, $tahun) {
        
        $this->db->where('karyawan_id', $karyawan_id);
        $this->db->where('tahun', $tahun);
        $this->db->order_by('bulan', 'ASC');
        
        return $this->db->get($this->table)->result();
    }
    
    /**
     * Get total rekap tahunan untuk karyawan
     * 
     * @param int $karyawan_id
     * @param int $tahun
     * @return object
     */
    public function get_total_tahunan($karyawan_id, $tahun) {
        
        $this->db->select('
            SUM(jatah_libur_wajib) as total_jatah,
            SUM(libur_wajib_terpakai) as total_libur_wajib,
            SUM(libur_tambahan_terpakai) as total_libur_tambahan,
            SUM(sakit_terpakai) as total_sakit,
            SUM(izin_terpakai) as total_izin,
            SUM(alpha_terpakai) as total_alpha,
            SUM(libur_massal) as total_libur_massal,
            SUM(kelebihan_libur) as total_kelebihan,
            SUM(potongan_libur) as total_potongan
        ');
        $this->db->where('karyawan_id', $karyawan_id);
        $this->db->where('tahun', $tahun);
        
        return $this->db->get($this->table)->row();
    }
    
    /**
     * Get karyawan dengan kelebihan libur dalam periode
     * 
     * @param int $bulan
     * @param int $tahun
     * @return array
     */
    public function get_kelebihan_libur($bulan, $tahun) {
        
        return $this->get_all([
            'bulan' => $bulan,
            'tahun' => $tahun,
            'kelebihan_only' => true,
            'aktif_only' => true
        ]);
    }
    
    /**
     * Get riwayat rekap libur karyawan
     * 
     * @param int $karyawan_id
     * @param int $limit
     * @return array
     */
    public function get_riwayat($karyawan_id, $limit = 12) {
        
        $this->db->where('karyawan_id', $karyawan_id);
        $this->db->order_by('tahun', 'DESC');
        $this->db->order_by('bulan', 'DESC');
        $this->db->limit($limit);
        
        return $this->db->get($this->table)->result();
    }
    
    // ==========================================
    // SECTION 4: STATISTICS
    // ==========================================
    
    /**
     * Get statistik rekap libur untuk periode
     * 
     * @param int $bulan
     * @param int $tahun
     * @return object
     */
    public function get_statistics($bulan, $tahun) {
        
        $stats = new stdClass();
        
        // Total karyawan dengan rekap
        $this->db->where('bulan', $bulan);
        $this->db->where('tahun', $tahun);
        $stats->total_karyawan = $this->db->count_all_results($this->table);
        
        // Aggregate stats
        $this->db->select('
            SUM(libur_wajib_terpakai) as total_libur_wajib,
            SUM(libur_tambahan_terpakai) as total_libur_tambahan,
            SUM(sakit_terpakai) as total_sakit,
            SUM(izin_terpakai) as total_izin,
            SUM(alpha_terpakai) as total_alpha,
            SUM(libur_massal) as total_libur_massal,
            SUM(kelebihan_libur) as total_kelebihan,
            SUM(potongan_libur) as total_potongan,
            AVG(sisa_jatah) as avg_sisa_jatah
        ');
        $this->db->where('bulan', $bulan);
        $this->db->where('tahun', $tahun);
        $aggregate = $this->db->get($this->table)->row();
        
        $stats->total_libur_wajib = (int) ($aggregate->total_libur_wajib ?? 0);
        $stats->total_libur_tambahan = (int) ($aggregate->total_libur_tambahan ?? 0);
        $stats->total_sakit = (int) ($aggregate->total_sakit ?? 0);
        $stats->total_izin = (int) ($aggregate->total_izin ?? 0);
        $stats->total_alpha = (int) ($aggregate->total_alpha ?? 0);
        $stats->total_libur_massal = (int) ($aggregate->total_libur_massal ?? 0);
        $stats->total_kelebihan = (int) ($aggregate->total_kelebihan ?? 0);
        $stats->total_potongan = (float) ($aggregate->total_potongan ?? 0);
        $stats->avg_sisa_jatah = round($aggregate->avg_sisa_jatah ?? 0, 1);
        
        // Karyawan dengan kelebihan libur
        $this->db->where('bulan', $bulan);
        $this->db->where('tahun', $tahun);
        $this->db->where('kelebihan_libur >', 0);
        $stats->karyawan_kelebihan = $this->db->count_all_results($this->table);
        
        // Karyawan dengan sisa jatah penuh
        $jatah = $this->get_jatah_libur_setting();
        $this->db->where('bulan', $bulan);
        $this->db->where('tahun', $tahun);
        $this->db->where('sisa_jatah', $jatah);
        $stats->karyawan_tidak_libur = $this->db->count_all_results($this->table);
        
        return $stats;
    }
    
    /**
     * Get summary per divisi
     * 
     * @param int $bulan
     * @param int $tahun
     * @return array
     */
    public function get_summary_per_divisi($bulan, $tahun) {
        
        $this->db->select('
            d.id as divisi_id,
            d.kode_divisi,
            d.nama_divisi,
            COUNT(rl.id) as jumlah_karyawan,
            SUM(rl.libur_wajib_terpakai + rl.libur_tambahan_terpakai) as total_libur,
            SUM(rl.sakit_terpakai) as total_sakit,
            SUM(rl.izin_terpakai) as total_izin,
            SUM(rl.alpha_terpakai) as total_alpha,
            SUM(rl.kelebihan_libur) as total_kelebihan,
            SUM(rl.potongan_libur) as total_potongan
        ');
        $this->db->from($this->table . ' rl');
        $this->db->join('karyawan k', 'k.id = rl.karyawan_id');
        $this->db->join('divisi d', 'd.id = k.divisi_id');
        $this->db->where('rl.bulan', $bulan);
        $this->db->where('rl.tahun', $tahun);
        $this->db->group_by('d.id');
        $this->db->order_by('d.nama_divisi', 'ASC');
        
        return $this->db->get()->result();
    }
    
    /**
     * Get trend bulanan untuk tahun
     * 
     * @param int $tahun
     * @return array
     */
    public function get_trend_bulanan($tahun) {
        
        $this->db->select('
            bulan,
            COUNT(id) as jumlah_karyawan,
            SUM(libur_wajib_terpakai + libur_tambahan_terpakai) as total_libur,
            SUM(sakit_terpakai) as total_sakit,
            SUM(izin_terpakai) as total_izin,
            SUM(alpha_terpakai) as total_alpha,
            SUM(kelebihan_libur) as total_kelebihan,
            SUM(potongan_libur) as total_potongan
        ');
        $this->db->where('tahun', $tahun);
        $this->db->group_by('bulan');
        $this->db->order_by('bulan', 'ASC');
        
        return $this->db->get($this->table)->result();
    }
    
    /**
     * Get top karyawan dengan kelebihan libur terbanyak
     * 
     * @param int $bulan
     * @param int $tahun
     * @param int $limit
     * @return array
     */
    public function get_top_kelebihan($bulan, $tahun, $limit = 10) {
        
        $this->db->select('
            rl.*,
            k.nik,
            k.nama_lengkap,
            d.nama_divisi
        ');
        $this->db->from($this->table . ' rl');
        $this->db->join('karyawan k', 'k.id = rl.karyawan_id');
        $this->db->join('divisi d', 'd.id = k.divisi_id', 'left');
        $this->db->where('rl.bulan', $bulan);
        $this->db->where('rl.tahun', $tahun);
        $this->db->where('rl.kelebihan_libur >', 0);
        $this->db->order_by('rl.kelebihan_libur', 'DESC');
        $this->db->limit($limit);
        
        return $this->db->get()->result();
    }
    
    // ==========================================
    // SECTION 5: VALIDATION & CHECKS
    // ==========================================
    
    /**
     * Check apakah rekap sudah ada
     * 
     * @param int $karyawan_id
     * @param int $bulan
     * @param int $tahun
     * @return bool
     */
    public function is_exists($karyawan_id, $bulan, $tahun) {
        
        $this->db->where('karyawan_id', $karyawan_id);
        $this->db->where('bulan', $bulan);
        $this->db->where('tahun', $tahun);
        
        return $this->db->count_all_results($this->table) > 0;
    }
    
    /**
     * Check apakah karyawan melebihi jatah libur
     * 
     * @param int $karyawan_id
     * @param int $bulan
     * @param int $tahun
     * @return bool
     */
    public function has_kelebihan($karyawan_id, $bulan, $tahun) {
        
        $rekap = $this->get_by_karyawan_periode($karyawan_id, $bulan, $tahun);
        
        return $rekap ? ($rekap->kelebihan_libur > 0) : false;
    }
    
    /**
     * Get sisa jatah libur karyawan
     * 
     * @param int $karyawan_id
     * @param int $bulan
     * @param int $tahun
     * @return int
     */
    public function get_sisa_jatah($karyawan_id, $bulan, $tahun) {
        
        $rekap = $this->get_or_create($karyawan_id, $bulan, $tahun);
        
        return $rekap ? (int) $rekap->sisa_jatah : 0;
    }
    
    /**
     * Check apakah karyawan masih bisa mengambil libur
     * 
     * @param int $karyawan_id
     * @param int $bulan
     * @param int $tahun
     * @return bool
     */
    public function can_take_libur($karyawan_id, $bulan, $tahun) {
        
        return $this->get_sisa_jatah($karyawan_id, $bulan, $tahun) > 0;
    }
    
    // ==========================================
    // SECTION 6: HELPER & DROPDOWN
    // ==========================================
    
    /**
     * Get dropdown karyawan dengan rekap
     * 
     * @param int $bulan
     * @param int $tahun
     * @return array
     */
    public function get_dropdown_karyawan($bulan, $tahun) {
        
        $data = $this->get_by_periode($bulan, $tahun);
        
        $dropdown = [];
        foreach ($data as $row) {
            $dropdown[$row->karyawan_id] = $row->nama_lengkap . ' (' . $row->nik . ')';
        }
        
        return $dropdown;
    }
    
    /**
     * Get data untuk kalender karyawan
     * 
     * @param int $karyawan_id
     * @param int $bulan
     * @param int $tahun
     * @return object
     */
    public function get_for_calendar($karyawan_id, $bulan, $tahun) {
        
        $rekap = $this->get_or_create($karyawan_id, $bulan, $tahun);
        
        // Get detail kehadiran
        $this->db->select('tanggal, status, is_libur_massal');
        $this->db->where('karyawan_id', $karyawan_id);
        $this->db->where('MONTH(tanggal)', $bulan);
        $this->db->where('YEAR(tanggal)', $tahun);
        $this->db->order_by('tanggal', 'ASC');
        $kehadiran = $this->db->get('kehadiran')->result();
        
        $result = new stdClass();
        $result->rekap = $rekap;
        $result->kehadiran = [];
        
        foreach ($kehadiran as $row) {
            $result->kehadiran[$row->tanggal] = $row;
        }
        
        return $result;
    }
    
    // ==========================================
    // SECTION 7: BULK OPERATIONS
    // ==========================================
    
    /**
     * Delete rekap untuk periode
     * 
     * @param int $bulan
     * @param int $tahun
     * @return int Deleted rows
     */
    public function delete_by_periode($bulan, $tahun) {
        
        $this->db->where('bulan', $bulan);
        $this->db->where('tahun', $tahun);
        $this->db->delete($this->table);
        
        return $this->db->affected_rows();
    }
    
    /**
     * Delete rekap untuk karyawan (semua periode)
     * 
     * @param int $karyawan_id
     * @return int Deleted rows
     */
    public function delete_by_karyawan($karyawan_id) {
        
        $this->db->where('karyawan_id', $karyawan_id);
        $this->db->delete($this->table);
        
        return $this->db->affected_rows();
    }
    
    /**
     * Reset dan recalculate semua rekap untuk periode
     * 
     * @param int $bulan
     * @param int $tahun
     * @return array Results
     */
    public function reset_periode($bulan, $tahun) {
        
        // Delete existing
        $deleted = $this->delete_by_periode($bulan, $tahun);
        
        // Recalculate
        $calc_results = $this->hitung_rekap_all($bulan, $tahun, true);
        
        return [
            'deleted' => $deleted,
            'calculated' => $calc_results
        ];
    }
    
    // ==========================================
    // SECTION 8: EXPORT
    // ==========================================
    
    /**
     * Get data untuk export
     * 
     * @param int $bulan
     * @param int $tahun
     * @return array
     */
    public function get_for_export($bulan, $tahun) {
        
        $this->db->select('
            k.nik,
            k.nama_lengkap,
            d.nama_divisi,
            rl.jatah_libur_wajib,
            rl.libur_wajib_terpakai,
            rl.libur_tambahan_terpakai,
            rl.sakit_terpakai,
            rl.izin_terpakai,
            rl.alpha_terpakai,
            rl.libur_massal,
            rl.sisa_jatah,
            rl.kelebihan_libur,
            rl.potongan_libur
        ');
        $this->db->from($this->table . ' rl');
        $this->db->join('karyawan k', 'k.id = rl.karyawan_id');
        $this->db->join('divisi d', 'd.id = k.divisi_id', 'left');
        $this->db->where('rl.bulan', $bulan);
        $this->db->where('rl.tahun', $tahun);
        $this->db->order_by('k.nama_lengkap', 'ASC');
        
        return $this->db->get()->result();
    }
    
    /**
     * Get laporan tahunan untuk export
     * 
     * @param int $tahun
     * @return array
     */
    public function get_laporan_tahunan($tahun) {
        
        $this->db->select('
            k.nik,
            k.nama_lengkap,
            d.nama_divisi,
            SUM(rl.jatah_libur_wajib) as total_jatah,
            SUM(rl.libur_wajib_terpakai) as total_libur_wajib,
            SUM(rl.libur_tambahan_terpakai) as total_libur_tambahan,
            SUM(rl.sakit_terpakai) as total_sakit,
            SUM(rl.izin_terpakai) as total_izin,
            SUM(rl.alpha_terpakai) as total_alpha,
            SUM(rl.libur_massal) as total_libur_massal,
            SUM(rl.kelebihan_libur) as total_kelebihan,
            SUM(rl.potongan_libur) as total_potongan
        ');
        $this->db->from($this->table . ' rl');
        $this->db->join('karyawan k', 'k.id = rl.karyawan_id');
        $this->db->join('divisi d', 'd.id = k.divisi_id', 'left');
        $this->db->where('rl.tahun', $tahun);
        $this->db->group_by('rl.karyawan_id');
        $this->db->order_by('k.nama_lengkap', 'ASC');
        
        return $this->db->get()->result();
    }
    
    // ==========================================
    // SECTION 9: STORED PROCEDURE INTEGRATION
    // ==========================================
    
    /**
     * Call stored procedure untuk hitung rekap
     * Alternatif dari method PHP
     * 
     * @param int $karyawan_id
     * @param int $bulan
     * @param int $tahun
     * @return bool
     */
    public function call_sp_hitung_rekap($karyawan_id, $bulan, $tahun) {
        
        try {
            $this->db->query("CALL sp_hitung_rekap_libur(?, ?, ?)", [
                $karyawan_id, 
                $bulan, 
                $tahun
            ]);
            
            return true;
        } catch (Exception $e) {
            log_message('error', 'SP hitung_rekap_libur error: ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Call stored procedure untuk hitung semua karyawan
     * 
     * @param int $bulan
     * @param int $tahun
     * @return bool
     */
    public function call_sp_hitung_rekap_all($bulan, $tahun) {
        
        try {
            $this->db->query("CALL sp_hitung_rekap_libur_all(?, ?)", [
                $bulan, 
                $tahun
            ]);
            
            return true;
        } catch (Exception $e) {
            log_message('error', 'SP hitung_rekap_libur_all error: ' . $e->getMessage());
            
            // Fallback ke PHP method
            $this->hitung_rekap_all($bulan, $tahun, true);
            return false;
        }
    }
}

/* End of file Rekap_libur_model.php */
/* Location: ./application/models/Rekap_libur_model.php */