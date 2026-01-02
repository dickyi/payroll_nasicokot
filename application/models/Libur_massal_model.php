<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Libur_massal_model
 * 
 * Model untuk manajemen tabel libur_massal
 * Libur massal adalah hari libur yang berlaku untuk semua karyawan
 * dan TIDAK mengurangi jatah cuti/izin karyawan
 * 
 * @package     Payroll Nasi Cokot
 * @author      Administrator
 * @version     1.0 (Migration v2)
 * @since       2025
 * 
 * TABEL: libur_massal
 * - id (PK)
 * - tanggal (DATE, UNIQUE)
 * - nama_libur (VARCHAR)
 * - jenis_libur (ENUM: 'nasional', 'keagamaan', 'perusahaan', 'lainnya')
 * - keterangan (TEXT, nullable)
 * - is_recurring (TINYINT) - 1 = berulang setiap tahun
 * - created_by (FK -> users.id)
 * - created_at, updated_at
 * 
 * USAGE:
 * - Saat kehadiran diinput pada tanggal libur massal, is_libur_massal = 1
 * - Sakit/Izin pada hari libur massal TIDAK mengurangi jatah
 * - Digunakan untuk: Hari Raya, Tahun Baru, libur perusahaan, dll
 */
class Libur_massal_model extends CI_Model {
    
    private $table = 'libur_massal';
    
    // Jenis libur yang valid
    const JENIS_NASIONAL = 'nasional';
    const JENIS_KEAGAMAAN = 'keagamaan';
    const JENIS_PERUSAHAAN = 'perusahaan';
    const JENIS_LAINNYA = 'lainnya';
    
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
     * Get all libur massal dengan filter
     * 
     * @param array $filter Filter options
     * @return array
     */
    public function get_all($filter = []) {
        
        $this->db->select('
            lm.*,
            u.nama_lengkap as created_by_name
        ');
        $this->db->from($this->table . ' lm');
        $this->db->join('users u', 'u.id = lm.created_by', 'left');
        
        // Filter by tahun
        if (!empty($filter['tahun'])) {
            $this->db->where('YEAR(lm.tanggal)', $filter['tahun']);
        }
        
        // Filter by bulan
        if (!empty($filter['bulan'])) {
            $this->db->where('MONTH(lm.tanggal)', $filter['bulan']);
        }
        
        // Filter by jenis_libur
        if (!empty($filter['jenis_libur'])) {
            $this->db->where('lm.jenis_libur', $filter['jenis_libur']);
        }
        
        // Filter by is_recurring
        if (isset($filter['is_recurring'])) {
            $this->db->where('lm.is_recurring', $filter['is_recurring']);
        }
        
        // Filter date range
        if (!empty($filter['tanggal_dari'])) {
            $this->db->where('lm.tanggal >=', $filter['tanggal_dari']);
        }
        if (!empty($filter['tanggal_sampai'])) {
            $this->db->where('lm.tanggal <=', $filter['tanggal_sampai']);
        }
        
        // Filter search
        if (!empty($filter['search'])) {
            $this->db->group_start();
            $this->db->like('lm.nama_libur', $filter['search']);
            $this->db->or_like('lm.keterangan', $filter['search']);
            $this->db->group_end();
        }
        
        // Sorting
        $order_by = $filter['order_by'] ?? 'tanggal';
        $order = $filter['order'] ?? 'ASC';
        $this->db->order_by('lm.' . $order_by, $order);
        
        return $this->db->get()->result();
    }
    
    /**
     * Get libur massal by ID
     * 
     * @param int $id
     * @return object|null
     */
    public function get_by_id($id) {
        
        $this->db->select('
            lm.*,
            u.nama_lengkap as created_by_name
        ');
        $this->db->from($this->table . ' lm');
        $this->db->join('users u', 'u.id = lm.created_by', 'left');
        $this->db->where('lm.id', $id);
        
        return $this->db->get()->row();
    }
    
    /**
     * Get libur massal by tanggal
     * 
     * @param string $tanggal Format Y-m-d
     * @return object|null
     */
    public function get_by_tanggal($tanggal) {
        
        $this->db->where('tanggal', $tanggal);
        return $this->db->get($this->table)->row();
    }
    
    /**
     * Check apakah tanggal adalah libur massal
     * 
     * @param string $tanggal Format Y-m-d
     * @return bool
     */
    public function is_libur_massal($tanggal) {
        
        $this->db->where('tanggal', $tanggal);
        return $this->db->count_all_results($this->table) > 0;
    }
    
    /**
     * Get info libur massal untuk tanggal tertentu
     * Returns null if not libur massal
     * 
     * @param string $tanggal
     * @return object|null
     */
    public function get_libur_info($tanggal) {
        
        return $this->get_by_tanggal($tanggal);
    }
    
    /**
     * Insert libur massal baru
     * 
     * @param array $data
     * @return int|bool Insert ID atau false
     */
    public function insert($data) {
        
        // Set default values
        if (empty($data['jenis_libur'])) {
            $data['jenis_libur'] = self::JENIS_LAINNYA;
        }
        
        if (!isset($data['is_recurring'])) {
            $data['is_recurring'] = 0;
        }
        
        if (empty($data['created_by'])) {
            $data['created_by'] = $this->session->userdata('user_id');
        }
        
        $data['created_at'] = date('Y-m-d H:i:s');
        $data['updated_at'] = date('Y-m-d H:i:s');
        
        if ($this->db->insert($this->table, $data)) {
            $id = $this->db->insert_id();
            
            // Update kehadiran yang sudah ada pada tanggal ini
            $this->sync_kehadiran($data['tanggal']);
            
            return $id;
        }
        
        return false;
    }
    
    /**
     * Update libur massal
     * 
     * @param int $id
     * @param array $data
     * @return bool
     */
    public function update($id, $data) {
        
        $data['updated_at'] = date('Y-m-d H:i:s');
        
        // Get old data untuk sync
        $old = $this->get_by_id($id);
        
        $this->db->where('id', $id);
        $result = $this->db->update($this->table, $data);
        
        if ($result) {
            // Sync kehadiran jika tanggal berubah
            if ($old && isset($data['tanggal']) && $old->tanggal != $data['tanggal']) {
                // Reset kehadiran tanggal lama
                $this->unsync_kehadiran($old->tanggal);
                // Sync kehadiran tanggal baru
                $this->sync_kehadiran($data['tanggal']);
            }
        }
        
        return $result;
    }
    
    /**
     * Delete libur massal
     * 
     * @param int $id
     * @return bool
     */
    public function delete($id) {
        
        // Get data untuk unsync
        $libur = $this->get_by_id($id);
        
        $this->db->where('id', $id);
        $result = $this->db->delete($this->table);
        
        if ($result && $libur) {
            // Reset is_libur_massal pada kehadiran
            $this->unsync_kehadiran($libur->tanggal);
        }
        
        return $result;
    }
    
    // ==========================================
    // SECTION 2: PERIODE METHODS
    // ==========================================
    
    /**
     * Get libur massal untuk periode bulan/tahun
     * 
     * @param int $bulan
     * @param int $tahun
     * @return array
     */
    public function get_by_periode($bulan, $tahun) {
        
        return $this->get_all([
            'bulan' => $bulan,
            'tahun' => $tahun
        ]);
    }
    
    /**
     * Get libur massal untuk tahun tertentu
     * 
     * @param int $tahun
     * @return array
     */
    public function get_by_tahun($tahun) {
        
        return $this->get_all(['tahun' => $tahun]);
    }
    
    /**
     * Count libur massal dalam periode
     * 
     * @param int $bulan
     * @param int $tahun
     * @return int
     */
    public function count_by_periode($bulan, $tahun) {
        
        $this->db->where('MONTH(tanggal)', $bulan);
        $this->db->where('YEAR(tanggal)', $tahun);
        
        return $this->db->count_all_results($this->table);
    }
    
    /**
     * Get daftar tanggal libur massal dalam periode
     * 
     * @param int $bulan
     * @param int $tahun
     * @return array Array of date strings
     */
    public function get_tanggal_list($bulan, $tahun) {
        
        $this->db->select('tanggal');
        $this->db->where('MONTH(tanggal)', $bulan);
        $this->db->where('YEAR(tanggal)', $tahun);
        $this->db->order_by('tanggal', 'ASC');
        
        $result = $this->db->get($this->table)->result();
        
        return array_column($result, 'tanggal');
    }
    
    /**
     * Get libur massal dalam range tanggal
     * 
     * @param string $tanggal_dari
     * @param string $tanggal_sampai
     * @return array
     */
    public function get_by_range($tanggal_dari, $tanggal_sampai) {
        
        return $this->get_all([
            'tanggal_dari' => $tanggal_dari,
            'tanggal_sampai' => $tanggal_sampai
        ]);
    }
    
    /**
     * Get libur massal mendatang (dari hari ini)
     * 
     * @param int $limit
     * @return array
     */
    public function get_upcoming($limit = 10) {
        
        $this->db->select('*');
        $this->db->where('tanggal >=', date('Y-m-d'));
        $this->db->order_by('tanggal', 'ASC');
        $this->db->limit($limit);
        
        return $this->db->get($this->table)->result();
    }
    
    /**
     * Get libur massal yang sudah lewat (tahun ini)
     * 
     * @return array
     */
    public function get_past_this_year() {
        
        $this->db->select('*');
        $this->db->where('tanggal <', date('Y-m-d'));
        $this->db->where('YEAR(tanggal)', date('Y'));
        $this->db->order_by('tanggal', 'DESC');
        
        return $this->db->get($this->table)->result();
    }
    
    // ==========================================
    // SECTION 3: RECURRING HOLIDAYS
    // ==========================================
    
    /**
     * Get semua libur recurring
     * 
     * @return array
     */
    public function get_recurring() {
        
        return $this->get_all(['is_recurring' => 1]);
    }
    
    /**
     * Generate libur recurring untuk tahun tertentu
     * Copy dari tahun sebelumnya atau dari template
     * 
     * @param int $tahun Tahun target
     * @param int $tahun_sumber Tahun sumber (default: tahun sebelumnya)
     * @return array Results
     */
    public function generate_recurring($tahun, $tahun_sumber = null) {
        
        $tahun_sumber = $tahun_sumber ?? ($tahun - 1);
        
        $results = [
            'generated' => 0,
            'skipped' => 0,
            'errors' => []
        ];
        
        // Get recurring holidays dari tahun sumber
        $this->db->where('YEAR(tanggal)', $tahun_sumber);
        $this->db->where('is_recurring', 1);
        $source_holidays = $this->db->get($this->table)->result();
        
        foreach ($source_holidays as $holiday) {
            // Buat tanggal untuk tahun target (same month/day)
            $tanggal_baru = $tahun . substr($holiday->tanggal, 4); // Replace year
            
            // Check if already exists
            if ($this->is_libur_massal($tanggal_baru)) {
                $results['skipped']++;
                continue;
            }
            
            $data = [
                'tanggal' => $tanggal_baru,
                'nama_libur' => $holiday->nama_libur,
                'jenis_libur' => $holiday->jenis_libur,
                'keterangan' => $holiday->keterangan,
                'is_recurring' => 1,
                'created_by' => $this->session->userdata('user_id')
            ];
            
            if ($this->insert($data)) {
                $results['generated']++;
            } else {
                $results['errors'][] = "Gagal generate: {$holiday->nama_libur}";
            }
        }
        
        return $results;
    }
    
    /**
     * Set libur sebagai recurring
     * 
     * @param int $id
     * @param bool $is_recurring
     * @return bool
     */
    public function set_recurring($id, $is_recurring = true) {
        
        return $this->update($id, ['is_recurring' => $is_recurring ? 1 : 0]);
    }
    
    // ==========================================
    // SECTION 4: KEHADIRAN SYNC
    // ==========================================
    
    /**
     * Sync kehadiran - set is_libur_massal = 1 untuk tanggal ini
     * 
     * @param string $tanggal
     * @return int Affected rows
     */
    public function sync_kehadiran($tanggal) {
        
        $this->db->set('is_libur_massal', 1);
        $this->db->where('tanggal', $tanggal);
        $this->db->update('kehadiran');
        
        return $this->db->affected_rows();
    }
    
    /**
     * Unsync kehadiran - set is_libur_massal = 0 untuk tanggal ini
     * 
     * @param string $tanggal
     * @return int Affected rows
     */
    public function unsync_kehadiran($tanggal) {
        
        $this->db->set('is_libur_massal', 0);
        $this->db->where('tanggal', $tanggal);
        $this->db->update('kehadiran');
        
        return $this->db->affected_rows();
    }
    
    /**
     * Sync semua kehadiran dengan libur massal
     * Update is_libur_massal berdasarkan tabel libur_massal
     * 
     * @return array Results
     */
    public function sync_all_kehadiran() {
        
        $results = [
            'synced' => 0,
            'unsynced' => 0
        ];
        
        // Reset semua dulu
        $this->db->set('is_libur_massal', 0);
        $this->db->update('kehadiran');
        $results['unsynced'] = $this->db->affected_rows();
        
        // Set is_libur_massal untuk tanggal yang ada di libur_massal
        $sql = "UPDATE kehadiran k
                SET k.is_libur_massal = 1
                WHERE EXISTS (
                    SELECT 1 FROM {$this->table} lm 
                    WHERE lm.tanggal = k.tanggal
                )";
        
        $this->db->query($sql);
        $results['synced'] = $this->db->affected_rows();
        
        return $results;
    }
    
    /**
     * Get kehadiran yang terdampak libur massal
     * 
     * @param string $tanggal
     * @return array
     */
    public function get_kehadiran_terdampak($tanggal) {
        
        $this->db->select('
            k.*,
            kar.nik,
            kar.nama_lengkap
        ');
        $this->db->from('kehadiran k');
        $this->db->join('karyawan kar', 'kar.id = k.karyawan_id');
        $this->db->where('k.tanggal', $tanggal);
        $this->db->order_by('kar.nama_lengkap', 'ASC');
        
        return $this->db->get()->result();
    }
    
    // ==========================================
    // SECTION 5: VALIDATION
    // ==========================================
    
    /**
     * Check apakah tanggal sudah ada
     * 
     * @param string $tanggal
     * @param int $exclude_id ID yang dikecualikan (untuk edit)
     * @return bool
     */
    public function is_tanggal_exists($tanggal, $exclude_id = null) {
        
        $this->db->where('tanggal', $tanggal);
        
        if ($exclude_id) {
            $this->db->where('id !=', $exclude_id);
        }
        
        return $this->db->count_all_results($this->table) > 0;
    }
    
    /**
     * Validate jenis libur
     * 
     * @param string $jenis
     * @return bool
     */
    public function is_valid_jenis($jenis) {
        
        return in_array($jenis, [
            self::JENIS_NASIONAL,
            self::JENIS_KEAGAMAAN,
            self::JENIS_PERUSAHAAN,
            self::JENIS_LAINNYA
        ]);
    }
    
    /**
     * Check apakah tanggal adalah hari kerja
     * (bukan Minggu dan bukan libur massal)
     * 
     * @param string $tanggal
     * @return bool
     */
    public function is_hari_kerja($tanggal) {
        
        // Check Minggu
        $day_of_week = date('w', strtotime($tanggal));
        if ($day_of_week == 0) {
            return false;
        }
        
        // Check libur massal
        if ($this->is_libur_massal($tanggal)) {
            return false;
        }
        
        return true;
    }
    
    /**
     * Hitung jumlah hari kerja dalam periode
     * (exclude Minggu dan libur massal)
     * 
     * @param string $tanggal_dari
     * @param string $tanggal_sampai
     * @return int
     */
    public function count_hari_kerja($tanggal_dari, $tanggal_sampai) {
        
        $start = new DateTime($tanggal_dari);
        $end = new DateTime($tanggal_sampai);
        $end->modify('+1 day'); // Include end date
        
        $interval = new DateInterval('P1D');
        $period = new DatePeriod($start, $interval, $end);
        
        // Get libur massal dalam range
        $libur_list = $this->get_tanggal_list_by_range($tanggal_dari, $tanggal_sampai);
        
        $hari_kerja = 0;
        foreach ($period as $date) {
            $tanggal = $date->format('Y-m-d');
            $day_of_week = $date->format('w');
            
            // Skip Minggu
            if ($day_of_week == 0) continue;
            
            // Skip libur massal
            if (in_array($tanggal, $libur_list)) continue;
            
            $hari_kerja++;
        }
        
        return $hari_kerja;
    }
    
    /**
     * Get tanggal list by range (helper)
     */
    private function get_tanggal_list_by_range($dari, $sampai) {
        
        $this->db->select('tanggal');
        $this->db->where('tanggal >=', $dari);
        $this->db->where('tanggal <=', $sampai);
        
        $result = $this->db->get($this->table)->result();
        
        return array_column($result, 'tanggal');
    }
    
    // ==========================================
    // SECTION 6: HELPER & DROPDOWN
    // ==========================================
    
    /**
     * Get list jenis libur
     * 
     * @return array
     */
    public function get_jenis_list() {
        
        return [
            self::JENIS_NASIONAL => 'Hari Libur Nasional',
            self::JENIS_KEAGAMAAN => 'Hari Raya Keagamaan',
            self::JENIS_PERUSAHAAN => 'Libur Perusahaan',
            self::JENIS_LAINNYA => 'Lainnya'
        ];
    }
    
    /**
     * Get dropdown untuk select
     * 
     * @param int $tahun
     * @return array
     */
    public function get_dropdown($tahun = null) {
        
        $tahun = $tahun ?? date('Y');
        
        $this->db->select('id, tanggal, nama_libur');
        $this->db->where('YEAR(tanggal)', $tahun);
        $this->db->order_by('tanggal', 'ASC');
        
        $result = $this->db->get($this->table)->result();
        
        $dropdown = [];
        foreach ($result as $row) {
            $dropdown[$row->id] = date('d M Y', strtotime($row->tanggal)) . ' - ' . $row->nama_libur;
        }
        
        return $dropdown;
    }
    
    /**
     * Get data untuk kalender
     * 
     * @param int $bulan
     * @param int $tahun
     * @return array Keyed by tanggal
     */
    public function get_for_calendar($bulan, $tahun) {
        
        $data = $this->get_by_periode($bulan, $tahun);
        
        $calendar = [];
        foreach ($data as $row) {
            $calendar[$row->tanggal] = $row;
        }
        
        return $calendar;
    }
    
    /**
     * Get tahun yang tersedia
     * 
     * @return array
     */
    public function get_available_years() {
        
        $this->db->select('DISTINCT(YEAR(tanggal)) as tahun');
        $this->db->order_by('tahun', 'DESC');
        
        $result = $this->db->get($this->table)->result();
        
        return array_column($result, 'tahun');
    }
    
    // ==========================================
    // SECTION 7: STATISTICS
    // ==========================================
    
    /**
     * Get statistik libur massal
     * 
     * @param int $tahun
     * @return object
     */
    public function get_statistics($tahun = null) {
        
        $tahun = $tahun ?? date('Y');
        
        $stats = new stdClass();
        
        // Total libur tahun ini
        $this->db->where('YEAR(tanggal)', $tahun);
        $stats->total_tahun_ini = $this->db->count_all_results($this->table);
        
        // Per jenis
        $this->db->select('jenis_libur, COUNT(*) as jumlah');
        $this->db->where('YEAR(tanggal)', $tahun);
        $this->db->group_by('jenis_libur');
        $stats->per_jenis = $this->db->get($this->table)->result();
        
        // Per bulan
        $this->db->select('MONTH(tanggal) as bulan, COUNT(*) as jumlah');
        $this->db->where('YEAR(tanggal)', $tahun);
        $this->db->group_by('MONTH(tanggal)');
        $this->db->order_by('bulan', 'ASC');
        $stats->per_bulan = $this->db->get($this->table)->result();
        
        // Recurring
        $this->db->where('YEAR(tanggal)', $tahun);
        $this->db->where('is_recurring', 1);
        $stats->recurring = $this->db->count_all_results($this->table);
        
        // Non-recurring
        $stats->non_recurring = $stats->total_tahun_ini - $stats->recurring;
        
        // Yang sudah lewat
        $this->db->where('YEAR(tanggal)', $tahun);
        $this->db->where('tanggal <', date('Y-m-d'));
        $stats->sudah_lewat = $this->db->count_all_results($this->table);
        
        // Yang akan datang
        $stats->akan_datang = $stats->total_tahun_ini - $stats->sudah_lewat;
        
        // Libur berikutnya
        $stats->libur_berikutnya = $this->get_next_libur();
        
        return $stats;
    }
    
    /**
     * Get libur berikutnya dari hari ini
     * 
     * @return object|null
     */
    public function get_next_libur() {
        
        $this->db->where('tanggal >=', date('Y-m-d'));
        $this->db->order_by('tanggal', 'ASC');
        $this->db->limit(1);
        
        return $this->db->get($this->table)->row();
    }
    
    /**
     * Get summary per tahun (multi-year comparison)
     * 
     * @param int $limit Jumlah tahun
     * @return array
     */
    public function get_summary_per_tahun($limit = 5) {
        
        $this->db->select('
            YEAR(tanggal) as tahun,
            COUNT(*) as total_libur,
            SUM(CASE WHEN is_recurring = 1 THEN 1 ELSE 0 END) as recurring,
            SUM(CASE WHEN jenis_libur = "nasional" THEN 1 ELSE 0 END) as nasional,
            SUM(CASE WHEN jenis_libur = "keagamaan" THEN 1 ELSE 0 END) as keagamaan,
            SUM(CASE WHEN jenis_libur = "perusahaan" THEN 1 ELSE 0 END) as perusahaan
        ');
        $this->db->group_by('YEAR(tanggal)');
        $this->db->order_by('tahun', 'DESC');
        $this->db->limit($limit);
        
        return $this->db->get($this->table)->result();
    }
    
    // ==========================================
    // SECTION 8: BULK OPERATIONS
    // ==========================================
    
    /**
     * Insert batch libur massal
     * 
     * @param array $data Array of libur data
     * @return array Results
     */
    public function insert_batch($data) {
        
        $results = [
            'success' => 0,
            'failed' => 0,
            'skipped' => 0,
            'errors' => []
        ];
        
        foreach ($data as $index => $row) {
            // Validasi tanggal
            if (empty($row['tanggal']) || empty($row['nama_libur'])) {
                $results['errors'][] = "Row {$index}: Data tidak lengkap";
                $results['failed']++;
                continue;
            }
            
            // Check duplicate
            if ($this->is_tanggal_exists($row['tanggal'])) {
                $results['skipped']++;
                continue;
            }
            
            if ($this->insert($row)) {
                $results['success']++;
            } else {
                $results['failed']++;
            }
        }
        
        return $results;
    }
    
    /**
     * Delete libur massal by tahun
     * 
     * @param int $tahun
     * @param bool $recurring_only Hanya recurring
     * @return int Deleted rows
     */
    public function delete_by_tahun($tahun, $recurring_only = false) {
        
        // Get tanggal list dulu untuk unsync
        $this->db->select('tanggal');
        $this->db->where('YEAR(tanggal)', $tahun);
        if ($recurring_only) {
            $this->db->where('is_recurring', 1);
        }
        $tanggal_list = $this->db->get($this->table)->result();
        
        // Delete
        $this->db->where('YEAR(tanggal)', $tahun);
        if ($recurring_only) {
            $this->db->where('is_recurring', 1);
        }
        $this->db->delete($this->table);
        
        $deleted = $this->db->affected_rows();
        
        // Unsync kehadiran
        foreach ($tanggal_list as $row) {
            $this->unsync_kehadiran($row->tanggal);
        }
        
        return $deleted;
    }
    
    // ==========================================
    // SECTION 9: IMPORT/EXPORT
    // ==========================================
    
    /**
     * Get data untuk export
     * 
     * @param int $tahun
     * @return array
     */
    public function get_for_export($tahun = null) {
        
        $this->db->select('
            tanggal,
            nama_libur,
            jenis_libur,
            keterangan,
            is_recurring
        ');
        
        if ($tahun) {
            $this->db->where('YEAR(tanggal)', $tahun);
        }
        
        $this->db->order_by('tanggal', 'ASC');
        
        return $this->db->get($this->table)->result();
    }
    
    /**
     * Import dari template libur nasional Indonesia
     * 
     * @param int $tahun
     * @return array Results
     */
    public function import_libur_nasional_indonesia($tahun) {
        
        // Template libur nasional Indonesia (tanggal tetap)
        $libur_nasional = [
            ['bulan' => 1, 'tanggal' => 1, 'nama' => 'Tahun Baru Masehi', 'jenis' => 'nasional'],
            ['bulan' => 5, 'tanggal' => 1, 'nama' => 'Hari Buruh Internasional', 'jenis' => 'nasional'],
            ['bulan' => 6, 'tanggal' => 1, 'nama' => 'Hari Lahir Pancasila', 'jenis' => 'nasional'],
            ['bulan' => 8, 'tanggal' => 17, 'nama' => 'Hari Kemerdekaan RI', 'jenis' => 'nasional'],
            ['bulan' => 12, 'tanggal' => 25, 'nama' => 'Hari Natal', 'jenis' => 'keagamaan'],
        ];
        
        $data = [];
        foreach ($libur_nasional as $libur) {
            $tanggal = sprintf('%04d-%02d-%02d', $tahun, $libur['bulan'], $libur['tanggal']);
            $data[] = [
                'tanggal' => $tanggal,
                'nama_libur' => $libur['nama'],
                'jenis_libur' => $libur['jenis'],
                'is_recurring' => 1,
                'keterangan' => 'Auto-generated'
            ];
        }
        
        return $this->insert_batch($data);
    }
}

/* End of file Libur_massal_model.php */
/* Location: ./application/models/Libur_massal_model.php */