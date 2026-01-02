<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Gaji_status_model
 * 
 * Model untuk manajemen tabel gaji_status_karyawan
 * Mengelola gaji pokok berdasarkan kombinasi divisi + status karyawan
 * 
 * @package     Payroll Nasi Cokot
 * @author      Administrator
 * @version     1.0 (Migration v2)
 * @since       2025
 * 
 * TABEL: gaji_status_karyawan
 * - id (PK)
 * - divisi_id (FK -> divisi.id)
 * - status_karyawan (ENUM: 'tetap', 'kontrak', 'magang')
 * - gaji_pokok_bulanan (DECIMAL)
 * - gaji_pokok_harian (DECIMAL, auto-calculated)
 * - keterangan (TEXT, nullable)
 * - created_at, updated_at
 * 
 * UNIQUE KEY: (divisi_id, status_karyawan)
 * 
 * USAGE:
 * Gaji karyawan dihitung dengan prioritas:
 * 1. karyawan.gaji_pokok_override (jika diset)
 * 2. gaji_status_karyawan (berdasarkan divisi + status)
 * 3. divisi.gaji_pokok_bulanan (fallback)
 */
class Gaji_status_model extends CI_Model {
    
    private $table = 'gaji_status_karyawan';
    
    // Status karyawan yang valid
    const STATUS_TETAP = 'tetap';
    const STATUS_KONTRAK = 'kontrak';
    const STATUS_MAGANG = 'magang';
    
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
     * Get all gaji status dengan info divisi
     * 
     * @param array $filter Filter options
     * @return array
     */
    public function get_all($filter = []) {
        
        $this->db->select('
            gs.*,
            d.kode_divisi,
            d.nama_divisi,
            d.gaji_pokok_bulanan as divisi_gaji_default,
            d.gaji_pokok_harian as divisi_gaji_harian_default
        ');
        $this->db->from($this->table . ' gs');
        $this->db->join('divisi d', 'd.id = gs.divisi_id', 'left');
        
        // Filter by divisi
        if (!empty($filter['divisi_id'])) {
            $this->db->where('gs.divisi_id', $filter['divisi_id']);
        }
        
        // Filter by status_karyawan
        if (!empty($filter['status_karyawan'])) {
            $this->db->where('gs.status_karyawan', $filter['status_karyawan']);
        }
        
        // Filter search
        if (!empty($filter['search'])) {
            $this->db->group_start();
            $this->db->like('d.nama_divisi', $filter['search']);
            $this->db->or_like('d.kode_divisi', $filter['search']);
            $this->db->group_end();
        }
        
        // Sorting
        $this->db->order_by('d.nama_divisi', 'ASC');
        $this->db->order_by("FIELD(gs.status_karyawan, 'tetap', 'kontrak', 'magang')");
        
        return $this->db->get()->result();
    }
    
    /**
     * Get gaji status by ID
     * 
     * @param int $id
     * @return object|null
     */
    public function get_by_id($id) {
        
        $this->db->select('
            gs.*,
            d.kode_divisi,
            d.nama_divisi,
            d.gaji_pokok_bulanan as divisi_gaji_default
        ');
        $this->db->from($this->table . ' gs');
        $this->db->join('divisi d', 'd.id = gs.divisi_id', 'left');
        $this->db->where('gs.id', $id);
        
        return $this->db->get()->row();
    }
    
    /**
     * Get gaji status by divisi_id dan status_karyawan
     * 
     * @param int $divisi_id
     * @param string $status_karyawan (tetap/kontrak/magang)
     * @return object|null
     */
    public function get_by_divisi_status($divisi_id, $status_karyawan) {
        
        $this->db->where('divisi_id', $divisi_id);
        $this->db->where('status_karyawan', $status_karyawan);
        
        return $this->db->get($this->table)->row();
    }
    
    /**
     * Get gaji pokok bulanan untuk divisi + status
     * Returns 0 if not found
     * 
     * @param int $divisi_id
     * @param string $status_karyawan
     * @return float
     */
    public function get_gaji_pokok($divisi_id, $status_karyawan) {
        
        $record = $this->get_by_divisi_status($divisi_id, $status_karyawan);
        
        return $record ? (float) $record->gaji_pokok_bulanan : 0;
    }
    
    /**
     * Get gaji pokok harian untuk divisi + status
     * 
     * @param int $divisi_id
     * @param string $status_karyawan
     * @return float
     */
    public function get_gaji_harian($divisi_id, $status_karyawan) {
        
        $record = $this->get_by_divisi_status($divisi_id, $status_karyawan);
        
        return $record ? (float) $record->gaji_pokok_harian : 0;
    }
    
    /**
     * Get semua gaji status untuk satu divisi
     * 
     * @param int $divisi_id
     * @return array
     */
    public function get_by_divisi($divisi_id) {
        
        $this->db->where('divisi_id', $divisi_id);
        $this->db->order_by("FIELD(status_karyawan, 'tetap', 'kontrak', 'magang')");
        
        return $this->db->get($this->table)->result();
    }
    
    /**
     * Insert gaji status baru
     * 
     * @param array $data
     * @return int|bool Insert ID atau false
     */
    public function insert($data) {
        
        // Hitung gaji harian jika tidak ada
        if (empty($data['gaji_pokok_harian']) && !empty($data['gaji_pokok_bulanan'])) {
            $data['gaji_pokok_harian'] = round($data['gaji_pokok_bulanan'] / 30, 0);
        }
        
        $data['created_at'] = date('Y-m-d H:i:s');
        $data['updated_at'] = date('Y-m-d H:i:s');
        
        if ($this->db->insert($this->table, $data)) {
            return $this->db->insert_id();
        }
        
        return false;
    }
    
    /**
     * Update gaji status
     * 
     * @param int $id
     * @param array $data
     * @return bool
     */
    public function update($id, $data) {
        
        // Hitung ulang gaji harian jika gaji bulanan berubah
        if (!empty($data['gaji_pokok_bulanan']) && empty($data['gaji_pokok_harian'])) {
            $data['gaji_pokok_harian'] = round($data['gaji_pokok_bulanan'] / 30, 0);
        }
        
        $data['updated_at'] = date('Y-m-d H:i:s');
        
        $this->db->where('id', $id);
        return $this->db->update($this->table, $data);
    }
    
    /**
     * Delete gaji status
     * 
     * @param int $id
     * @return bool
     */
    public function delete($id) {
        
        $this->db->where('id', $id);
        return $this->db->delete($this->table);
    }
    
    /**
     * Delete gaji status by divisi
     * Digunakan saat menghapus divisi
     * 
     * @param int $divisi_id
     * @return bool
     */
    public function delete_by_divisi($divisi_id) {
        
        $this->db->where('divisi_id', $divisi_id);
        return $this->db->delete($this->table);
    }
    
    // ==========================================
    // SECTION 2: BULK OPERATIONS
    // ==========================================
    
    /**
     * Setup gaji untuk semua status di satu divisi
     * Insert atau update untuk tetap, kontrak, magang sekaligus
     * 
     * @param int $divisi_id
     * @param array $gaji_data Array dengan key status => gaji
     *   [
     *     'tetap' => 3000000,
     *     'kontrak' => 2500000,
     *     'magang' => 1500000
     *   ]
     * @return array Results
     */
    public function setup_gaji_divisi($divisi_id, $gaji_data) {
        
        $results = [
            'inserted' => 0,
            'updated' => 0,
            'errors' => []
        ];
        
        $valid_statuses = $this->get_status_list();
        
        foreach ($gaji_data as $status => $gaji_bulanan) {
            // Validasi status
            if (!array_key_exists($status, $valid_statuses)) {
                $results['errors'][] = "Status tidak valid: {$status}";
                continue;
            }
            
            // Skip jika gaji kosong atau 0
            if (empty($gaji_bulanan) || $gaji_bulanan <= 0) {
                continue;
            }
            
            $existing = $this->get_by_divisi_status($divisi_id, $status);
            
            $data = [
                'divisi_id' => $divisi_id,
                'status_karyawan' => $status,
                'gaji_pokok_bulanan' => $gaji_bulanan,
                'gaji_pokok_harian' => round($gaji_bulanan / 30, 0)
            ];
            
            if ($existing) {
                // Update
                if ($this->update($existing->id, $data)) {
                    $results['updated']++;
                } else {
                    $results['errors'][] = "Gagal update gaji {$status}";
                }
            } else {
                // Insert
                if ($this->insert($data)) {
                    $results['inserted']++;
                } else {
                    $results['errors'][] = "Gagal insert gaji {$status}";
                }
            }
        }
        
        return $results;
    }
    
    /**
     * Copy gaji setting dari satu divisi ke divisi lain
     * 
     * @param int $from_divisi_id
     * @param int $to_divisi_id
     * @param bool $overwrite Overwrite jika sudah ada
     * @return array Results
     */
    public function copy_from_divisi($from_divisi_id, $to_divisi_id, $overwrite = false) {
        
        $results = [
            'copied' => 0,
            'skipped' => 0,
            'errors' => []
        ];
        
        // Get source data
        $source_data = $this->get_by_divisi($from_divisi_id);
        
        if (empty($source_data)) {
            $results['errors'][] = 'Tidak ada data gaji di divisi sumber';
            return $results;
        }
        
        foreach ($source_data as $source) {
            $existing = $this->get_by_divisi_status($to_divisi_id, $source->status_karyawan);
            
            if ($existing && !$overwrite) {
                $results['skipped']++;
                continue;
            }
            
            $data = [
                'divisi_id' => $to_divisi_id,
                'status_karyawan' => $source->status_karyawan,
                'gaji_pokok_bulanan' => $source->gaji_pokok_bulanan,
                'gaji_pokok_harian' => $source->gaji_pokok_harian,
                'keterangan' => 'Copied from divisi ID ' . $from_divisi_id
            ];
            
            if ($existing) {
                $this->update($existing->id, $data);
            } else {
                $this->insert($data);
            }
            
            $results['copied']++;
        }
        
        return $results;
    }
    
    /**
     * Batch update gaji dengan persentase
     * Useful untuk kenaikan gaji massal
     * 
     * @param int $divisi_id Null untuk semua divisi
     * @param float $percentage Persentase kenaikan (misal: 10 untuk 10%)
     * @param string $status_karyawan Null untuk semua status
     * @return int Affected rows
     */
    public function batch_update_percentage($divisi_id = null, $percentage = 0, $status_karyawan = null) {
        
        if ($percentage == 0) {
            return 0;
        }
        
        $multiplier = 1 + ($percentage / 100);
        
        $this->db->set('gaji_pokok_bulanan', "ROUND(gaji_pokok_bulanan * {$multiplier}, 0)", false);
        $this->db->set('gaji_pokok_harian', "ROUND(gaji_pokok_bulanan * {$multiplier} / 30, 0)", false);
        $this->db->set('updated_at', date('Y-m-d H:i:s'));
        
        if ($divisi_id) {
            $this->db->where('divisi_id', $divisi_id);
        }
        
        if ($status_karyawan) {
            $this->db->where('status_karyawan', $status_karyawan);
        }
        
        $this->db->update($this->table);
        
        return $this->db->affected_rows();
    }
    
    // ==========================================
    // SECTION 3: VALIDATION & CHECKS
    // ==========================================
    
    /**
     * Check apakah kombinasi divisi + status sudah ada
     * 
     * @param int $divisi_id
     * @param string $status_karyawan
     * @param int $exclude_id ID yang dikecualikan (untuk edit)
     * @return bool
     */
    public function is_exists($divisi_id, $status_karyawan, $exclude_id = null) {
        
        $this->db->where('divisi_id', $divisi_id);
        $this->db->where('status_karyawan', $status_karyawan);
        
        if ($exclude_id) {
            $this->db->where('id !=', $exclude_id);
        }
        
        return $this->db->count_all_results($this->table) > 0;
    }
    
    /**
     * Validasi status karyawan
     * 
     * @param string $status
     * @return bool
     */
    public function is_valid_status($status) {
        
        return in_array($status, [self::STATUS_TETAP, self::STATUS_KONTRAK, self::STATUS_MAGANG]);
    }
    
    /**
     * Check apakah divisi sudah memiliki semua setting gaji
     * 
     * @param int $divisi_id
     * @return bool
     */
    public function has_complete_setup($divisi_id) {
        
        $this->db->where('divisi_id', $divisi_id);
        $count = $this->db->count_all_results($this->table);
        
        return $count >= 3; // tetap, kontrak, magang
    }
    
    /**
     * Get status yang belum disetup untuk divisi
     * 
     * @param int $divisi_id
     * @return array
     */
    public function get_missing_status($divisi_id) {
        
        $all_status = [self::STATUS_TETAP, self::STATUS_KONTRAK, self::STATUS_MAGANG];
        
        $this->db->select('status_karyawan');
        $this->db->where('divisi_id', $divisi_id);
        $existing = $this->db->get($this->table)->result();
        
        $existing_status = array_column($existing, 'status_karyawan');
        
        return array_diff($all_status, $existing_status);
    }
    
    // ==========================================
    // SECTION 4: HELPER & DROPDOWN METHODS
    // ==========================================
    
    /**
     * Get list status karyawan
     * 
     * @return array
     */
    public function get_status_list() {
        
        return [
            self::STATUS_TETAP => 'Karyawan Tetap',
            self::STATUS_KONTRAK => 'Karyawan Kontrak',
            self::STATUS_MAGANG => 'Karyawan Magang'
        ];
    }
    
    /**
     * Get dropdown untuk select option
     * Format: divisi_id|status => Label
     * 
     * @return array
     */
    public function get_dropdown() {
        
        $data = $this->get_all();
        $dropdown = [];
        
        foreach ($data as $row) {
            $key = $row->divisi_id . '|' . $row->status_karyawan;
            $label = $row->nama_divisi . ' - ' . ucfirst($row->status_karyawan) . 
                     ' (Rp ' . number_format($row->gaji_pokok_bulanan, 0, ',', '.') . ')';
            $dropdown[$key] = $label;
        }
        
        return $dropdown;
    }
    
    /**
     * Get summary gaji per divisi
     * Menampilkan semua gaji status dalam satu row per divisi
     * 
     * @return array
     */
    public function get_summary_per_divisi() {
        
        $sql = "SELECT 
            d.id as divisi_id,
            d.kode_divisi,
            d.nama_divisi,
            d.gaji_pokok_bulanan as gaji_default,
            MAX(CASE WHEN gs.status_karyawan = 'tetap' THEN gs.gaji_pokok_bulanan END) as gaji_tetap,
            MAX(CASE WHEN gs.status_karyawan = 'kontrak' THEN gs.gaji_pokok_bulanan END) as gaji_kontrak,
            MAX(CASE WHEN gs.status_karyawan = 'magang' THEN gs.gaji_pokok_bulanan END) as gaji_magang,
            COUNT(gs.id) as jumlah_setting
        FROM divisi d
        LEFT JOIN {$this->table} gs ON gs.divisi_id = d.id
        GROUP BY d.id
        ORDER BY d.nama_divisi ASC";
        
        return $this->db->query($sql)->result();
    }
    
    /**
     * Get perbandingan gaji antar status
     * 
     * @param int $divisi_id
     * @return object
     */
    public function get_comparison($divisi_id) {
        
        $result = new stdClass();
        $result->divisi_id = $divisi_id;
        
        // Get divisi info
        $this->db->where('id', $divisi_id);
        $divisi = $this->db->get('divisi')->row();
        
        $result->nama_divisi = $divisi ? $divisi->nama_divisi : null;
        $result->gaji_default = $divisi ? (float) $divisi->gaji_pokok_bulanan : 0;
        
        // Get per status
        $gaji_status = $this->get_by_divisi($divisi_id);
        
        $result->gaji_tetap = 0;
        $result->gaji_kontrak = 0;
        $result->gaji_magang = 0;
        
        foreach ($gaji_status as $gs) {
            $key = 'gaji_' . $gs->status_karyawan;
            $result->$key = (float) $gs->gaji_pokok_bulanan;
        }
        
        // Hitung selisih
        $result->selisih_kontrak_tetap = $result->gaji_tetap - $result->gaji_kontrak;
        $result->selisih_magang_tetap = $result->gaji_tetap - $result->gaji_magang;
        
        // Hitung persentase
        $result->persen_kontrak = $result->gaji_tetap > 0 
            ? round(($result->gaji_kontrak / $result->gaji_tetap) * 100, 1) 
            : 0;
        $result->persen_magang = $result->gaji_tetap > 0 
            ? round(($result->gaji_magang / $result->gaji_tetap) * 100, 1) 
            : 0;
        
        return $result;
    }
    
    // ==========================================
    // SECTION 5: STATISTICS
    // ==========================================
    
    /**
     * Get statistik gaji status
     * 
     * @return object
     */
    public function get_statistics() {
        
        $stats = new stdClass();
        
        // Total records
        $stats->total_records = $this->db->count_all($this->table);
        
        // Per status
        $this->db->select('status_karyawan, COUNT(*) as jumlah, AVG(gaji_pokok_bulanan) as rata_gaji');
        $this->db->group_by('status_karyawan');
        $stats->per_status = $this->db->get($this->table)->result();
        
        // Divisi dengan setup lengkap
        $sql_complete = "SELECT COUNT(*) as jumlah FROM (
            SELECT divisi_id, COUNT(*) as cnt 
            FROM {$this->table} 
            GROUP BY divisi_id 
            HAVING cnt >= 3
        ) as complete_setup";
        $stats->divisi_complete = $this->db->query($sql_complete)->row()->jumlah;
        
        // Divisi tanpa setup
        $sql_no_setup = "SELECT COUNT(*) as jumlah FROM divisi d 
            WHERE NOT EXISTS (
                SELECT 1 FROM {$this->table} gs WHERE gs.divisi_id = d.id
            )";
        $stats->divisi_no_setup = $this->db->query($sql_no_setup)->row()->jumlah;
        
        // Range gaji
        $this->db->select('MIN(gaji_pokok_bulanan) as min_gaji, MAX(gaji_pokok_bulanan) as max_gaji, AVG(gaji_pokok_bulanan) as avg_gaji');
        $range = $this->db->get($this->table)->row();
        $stats->min_gaji = $range->min_gaji ?? 0;
        $stats->max_gaji = $range->max_gaji ?? 0;
        $stats->avg_gaji = round($range->avg_gaji ?? 0, 0);
        
        return $stats;
    }
    
    /**
     * Get jumlah karyawan per gaji status
     * 
     * @return array
     */
    public function get_karyawan_count_per_status() {
        
        $sql = "SELECT 
            gs.id,
            gs.divisi_id,
            gs.status_karyawan,
            gs.gaji_pokok_bulanan,
            d.nama_divisi,
            COUNT(k.id) as jumlah_karyawan
        FROM {$this->table} gs
        JOIN divisi d ON d.id = gs.divisi_id
        LEFT JOIN karyawan k ON k.divisi_id = gs.divisi_id 
            AND k.status_karyawan = gs.status_karyawan 
            AND k.status = 'aktif'
            AND (k.gaji_pokok_override IS NULL OR k.gaji_pokok_override = 0)
        GROUP BY gs.id
        ORDER BY d.nama_divisi, gs.status_karyawan";
        
        return $this->db->query($sql)->result();
    }
    
    /**
     * Get total biaya gaji berdasarkan gaji_status_karyawan
     * Untuk estimasi biaya gaji bulanan
     * 
     * @return object
     */
    public function get_total_biaya_estimasi() {
        
        $sql = "SELECT 
            gs.status_karyawan,
            COUNT(k.id) as jumlah_karyawan,
            SUM(gs.gaji_pokok_bulanan) as total_gaji
        FROM karyawan k
        JOIN {$this->table} gs ON gs.divisi_id = k.divisi_id 
            AND gs.status_karyawan = k.status_karyawan
        WHERE k.status = 'aktif'
        AND (k.gaji_pokok_override IS NULL OR k.gaji_pokok_override = 0)
        GROUP BY gs.status_karyawan";
        
        return $this->db->query($sql)->result();
    }
    
    // ==========================================
    // SECTION 6: IMPORT/EXPORT
    // ==========================================
    
    /**
     * Get data untuk export
     * 
     * @return array
     */
    public function get_for_export() {
        
        $this->db->select('
            d.kode_divisi,
            d.nama_divisi,
            gs.status_karyawan,
            gs.gaji_pokok_bulanan,
            gs.gaji_pokok_harian,
            gs.keterangan
        ');
        $this->db->from($this->table . ' gs');
        $this->db->join('divisi d', 'd.id = gs.divisi_id');
        $this->db->order_by('d.nama_divisi', 'ASC');
        $this->db->order_by("FIELD(gs.status_karyawan, 'tetap', 'kontrak', 'magang')");
        
        return $this->db->get()->result();
    }
    
    /**
     * Import data dari array
     * 
     * @param array $data Array of records
     * @param bool $update_existing Update jika sudah ada
     * @return array Results
     */
    public function import_data($data, $update_existing = true) {
        
        $results = [
            'success' => 0,
            'updated' => 0,
            'failed' => 0,
            'errors' => []
        ];
        
        foreach ($data as $index => $row) {
            // Validasi required fields
            if (empty($row['divisi_id']) || empty($row['status_karyawan']) || empty($row['gaji_pokok_bulanan'])) {
                $results['errors'][] = "Row {$index}: Data tidak lengkap";
                $results['failed']++;
                continue;
            }
            
            // Validasi status
            if (!$this->is_valid_status($row['status_karyawan'])) {
                $results['errors'][] = "Row {$index}: Status tidak valid";
                $results['failed']++;
                continue;
            }
            
            $existing = $this->get_by_divisi_status($row['divisi_id'], $row['status_karyawan']);
            
            $insert_data = [
                'divisi_id' => $row['divisi_id'],
                'status_karyawan' => $row['status_karyawan'],
                'gaji_pokok_bulanan' => $row['gaji_pokok_bulanan'],
                'gaji_pokok_harian' => $row['gaji_pokok_harian'] ?? round($row['gaji_pokok_bulanan'] / 30, 0),
                'keterangan' => $row['keterangan'] ?? null
            ];
            
            if ($existing) {
                if ($update_existing) {
                    if ($this->update($existing->id, $insert_data)) {
                        $results['updated']++;
                    } else {
                        $results['failed']++;
                    }
                } else {
                    $results['errors'][] = "Row {$index}: Data sudah ada";
                    $results['failed']++;
                }
            } else {
                if ($this->insert($insert_data)) {
                    $results['success']++;
                } else {
                    $results['failed']++;
                }
            }
        }
        
        return $results;
    }
    
    // ==========================================
    // SECTION 7: SYNC & MAINTENANCE
    // ==========================================
    
    /**
     * Sync gaji harian dengan bulanan
     * Recalculate semua gaji_pokok_harian = gaji_pokok_bulanan / 30
     * 
     * @return int Affected rows
     */
    public function sync_gaji_harian() {
        
        $this->db->set('gaji_pokok_harian', 'ROUND(gaji_pokok_bulanan / 30, 0)', false);
        $this->db->set('updated_at', date('Y-m-d H:i:s'));
        $this->db->update($this->table);
        
        return $this->db->affected_rows();
    }
    
    /**
     * Generate default gaji status untuk divisi baru
     * Berdasarkan gaji_pokok_bulanan divisi dengan persentase
     * 
     * @param int $divisi_id
     * @param float $persen_kontrak Default 85%
     * @param float $persen_magang Default 50%
     * @return array Results
     */
    public function generate_default_for_divisi($divisi_id, $persen_kontrak = 85, $persen_magang = 50) {
        
        // Get divisi gaji default
        $this->db->where('id', $divisi_id);
        $divisi = $this->db->get('divisi')->row();
        
        if (!$divisi || $divisi->gaji_pokok_bulanan <= 0) {
            return ['error' => 'Divisi tidak ditemukan atau gaji default belum diset'];
        }
        
        $gaji_tetap = $divisi->gaji_pokok_bulanan;
        $gaji_kontrak = round($gaji_tetap * ($persen_kontrak / 100), 0);
        $gaji_magang = round($gaji_tetap * ($persen_magang / 100), 0);
        
        return $this->setup_gaji_divisi($divisi_id, [
            self::STATUS_TETAP => $gaji_tetap,
            self::STATUS_KONTRAK => $gaji_kontrak,
            self::STATUS_MAGANG => $gaji_magang
        ]);
    }
    
    /**
     * Clean up orphaned records
     * Hapus gaji status untuk divisi yang sudah tidak ada
     * 
     * @return int Deleted rows
     */
    public function cleanup_orphaned() {
        
        $sql = "DELETE gs FROM {$this->table} gs
                LEFT JOIN divisi d ON d.id = gs.divisi_id
                WHERE d.id IS NULL";
        
        $this->db->query($sql);
        
        return $this->db->affected_rows();
    }
}

/* End of file Gaji_status_model.php */
/* Location: ./application/models/Gaji_status_model.php */