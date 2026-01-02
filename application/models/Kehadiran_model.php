<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Kehadiran_model - Model untuk mengelola data kehadiran karyawan
 * 
 * @package     Payroll Nasi Cokot
 * @subpackage  Models
 * @category    Kehadiran
 * @author      System
 * @version     4.0
 * @since       2025-12-21
 * 
 * CHANGELOG v4.0:
 * - Updated status enum: 'kerja','sakit','izin','alpha','libur_massal' (removed libur_wajib, libur_tambahan)
 * - Added backward compatibility for legacy status values
 * - Integrated with rekap_libur_bulanan system
 * - Added leave quota calculation (jatah_libur: 2 days/month)
 * - Added bonus_tidak_libur and potongan calculations
 * - Improved validation for employees without lapak assignment
 * - Added methods for monthly leave recap management
 * 
 * DATABASE SCHEMA (kehadiran):
 * - id (int, PK, auto-increment)
 * - karyawan_id (int, FK -> karyawan.id, ON DELETE CASCADE)
 * - lapak_id (int, FK -> lapak.id, ON DELETE SET NULL, nullable)
 * - tanggal (date)
 * - status (enum: 'kerja','sakit','izin','alpha','libur_massal')
 * - omset_harian (decimal 15,2)
 * - target_penjualan (int)
 * - jam_masuk (time)
 * - jam_keluar (time)
 * - keterangan (text)
 * - is_libur_massal (tinyint) - auto-set by trigger
 * - created_by (int, FK -> users.id)
 * - created_at (timestamp)
 * - updated_at (timestamp)
 * - UNIQUE KEY (karyawan_id, tanggal)
 * 
 * TRIGGERS:
 * - trg_kehadiran_after_insert_update_omset: Sync ke omset_lapak saat INSERT (status='kerja' & lapak_id IS NOT NULL)
 * - trg_kehadiran_after_update_omset: Sync ke omset_lapak saat UPDATE
 * - trg_kehadiran_set_libur_massal: Auto-set is_libur_massal=1 & status='libur_massal' saat INSERT jika tanggal ada di libur_massal
 * - trg_kehadiran_update_libur_massal: Auto-set is_libur_massal saat UPDATE
 * 
 * RELATED TABLES:
 * - rekap_libur_bulanan: Monthly leave summary with bonus/deduction calculations
 * - omset_lapak: Daily sales per location (auto-synced via trigger)
 * - libur_massal: Master holidays (auto-detected via trigger)
 * - bonus_bulanan: Monthly bonus based on total omset
 * - penggajian: Payroll processing
 * 
 * LEAVE CALCULATION RULES:
 * - jatah_libur: 2 days per month
 * - libur_digunakan = sakit + izin (tidak termasuk libur_massal)
 * - bonus_tidak_libur = sisa_jatah × Rp25.000 (max Rp50.000)
 * - potongan_libur = kelebihan_jatah × Rp25.000
 * - potongan_alpha = total_alpha × Rp25.000
 */
class Kehadiran_model extends CI_Model {
    
    /**
     * Table name
     * @var string
     */
    protected $table = 'kehadiran';
    
    /**
     * Primary key
     * @var string
     */
    protected $primary_key = 'id';
    
    /**
     * Fillable columns (yang boleh di-insert/update)
     * @var array
     */
    protected $fillable = [
        'karyawan_id',
        'lapak_id',
        'tanggal',
        'status',
        'omset_harian',
        'target_penjualan',
        'jam_masuk',
        'jam_keluar',
        'keterangan',
        'is_libur_massal',
        'created_by'
    ];
    
    /**
     * Valid status values (NEW - setelah migrasi)
     * @var array
     */
    protected $valid_status = [
        'kerja',
        'sakit',
        'izin',
        'alpha',
        'libur_massal'
    ];
    
    /**
     * Legacy status values (untuk backward compatibility)
     * @var array
     */
    protected $legacy_status = [
        'libur_wajib',
        'libur_tambahan'
    ];
    
    /**
     * Status mapping dari legacy ke new
     * @var array
     */
    protected $status_migration_map = [
        'libur_wajib'     => 'libur_massal',  // Sunday libur dianggap libur_massal
        'libur_tambahan'  => 'izin'            // Libur tambahan dianggap izin
    ];
    
    /**
     * Status labels untuk display
     * @var array
     */
    protected $status_labels = [
        'kerja'         => 'Kerja',
        'sakit'         => 'Sakit',
        'izin'          => 'Izin',
        'alpha'         => 'Alpha',
        'libur_massal'  => 'Libur Massal',
        // Legacy (untuk display data lama)
        'libur_wajib'    => 'Libur Wajib (Legacy)',
        'libur_tambahan' => 'Libur Tambahan (Legacy)'
    ];
    
    /**
     * Status badge classes (Bootstrap)
     * @var array
     */
    protected $status_badges = [
        'kerja'         => 'success',
        'sakit'         => 'warning',
        'izin'          => 'primary',
        'alpha'         => 'danger',
        'libur_massal'  => 'info',
        // Legacy
        'libur_wajib'    => 'secondary',
        'libur_tambahan' => 'secondary'
    ];
    
    /**
     * Settings default (dari tabel settings)
     * @var array
     */
    protected $default_settings = [
        'jatah_libur_per_bulan' => 2,
        'bonus_tidak_libur_per_hari' => 25000,
        'potongan_libur_per_hari' => 25000,
        'potongan_alpha_per_hari' => 25000,
        'max_bonus_tidak_libur' => 50000
    ];
    
    /**
     * Cached settings
     * @var array|null
     */
    protected $_settings = null;
    
    // ==========================================
    // SECTION 1: CONSTRUCTOR & SETTINGS
    // ==========================================
    
    /**
     * Constructor
     */
    public function __construct()
    {
        parent::__construct();
        $this->load_settings();
    }
    
    /**
     * Load settings dari tabel settings
     */
    protected function load_settings()
    {
        if ($this->_settings === null) {
            $this->_settings = $this->default_settings;
            
            // Load dari database jika ada
            if ($this->db->table_exists('settings')) {
                $settings_keys = array_keys($this->default_settings);
                $this->db->where_in('setting_key', $settings_keys);
                $result = $this->db->get('settings')->result();
                
                foreach ($result as $row) {
                    $this->_settings[$row->setting_key] = (float) $row->setting_value;
                }
            }
        }
    }
    
    /**
     * Get setting value
     * 
     * @param string $key
     * @return mixed
     */
    public function get_setting($key)
    {
        return $this->_settings[$key] ?? $this->default_settings[$key] ?? null;
    }
    
    // ==========================================
    // SECTION 2: BASIC CRUD OPERATIONS
    // ==========================================
    
    /**
     * Get kehadiran by ID dengan relasi lengkap
     * 
     * @param int $id
     * @return object|null
     */
    public function get_by_id($id)
    {
        $this->db->select('
            k.id,
            k.karyawan_id,
            k.lapak_id,
            k.tanggal,
            k.status,
            k.omset_harian,
            k.target_penjualan,
            k.jam_masuk,
            k.jam_keluar,
            k.keterangan,
            k.is_libur_massal,
            k.created_by,
            k.created_at,
            k.updated_at,
            kar.nik,
            kar.nama_lengkap,
            kar.status_karyawan,
            kar.jarak_tempuh_km,
            kar.foto as foto_karyawan,
            d.id as divisi_id,
            d.kode_divisi,
            d.nama_divisi,
            d.gaji_pokok_bulanan,
            d.gaji_pokok_harian,
            d.uang_bensin_per_km,
            l.kode_lapak,
            l.nama_lapak,
            l.alamat as alamat_lapak,
            l.jenis_lokasi,
            l.kecamatan,
            u.nama_lengkap as created_by_name
        ');
        $this->db->from($this->table . ' k');
        $this->db->join('karyawan kar', 'kar.id = k.karyawan_id', 'left');
        $this->db->join('divisi d', 'd.id = kar.divisi_id', 'left');
        $this->db->join('lapak l', 'l.id = k.lapak_id', 'left');
        $this->db->join('users u', 'u.id = k.created_by', 'left');
        $this->db->where('k.id', $id);
        
        return $this->db->get()->row();
    }
    
    /**
     * Get all kehadiran dengan filter dan pagination
     * 
     * @param array $filters
     * @param int $limit
     * @param int $offset
     * @param string $order_by
     * @param string $order_dir
     * @return array
     */
    public function get_all($filters = [], $limit = null, $offset = 0, $order_by = 'k.tanggal', $order_dir = 'DESC')
    {
        $this->db->select('
            k.id,
            k.karyawan_id,
            k.lapak_id,
            k.tanggal,
            k.status,
            k.omset_harian,
            k.target_penjualan,
            k.jam_masuk,
            k.jam_keluar,
            k.keterangan,
            k.is_libur_massal,
            k.created_by,
            k.created_at,
            kar.nik,
            kar.nama_lengkap,
            kar.status_karyawan,
            kar.foto as foto_karyawan,
            d.kode_divisi,
            d.nama_divisi,
            l.kode_lapak,
            l.nama_lapak,
            l.jenis_lokasi
        ');
        $this->db->from($this->table . ' k');
        $this->db->join('karyawan kar', 'kar.id = k.karyawan_id', 'left');
        $this->db->join('divisi d', 'd.id = kar.divisi_id', 'left');
        $this->db->join('lapak l', 'l.id = k.lapak_id', 'left');
        
        // Apply filters
        $this->_apply_filters($filters);
        
        $this->db->order_by($order_by, $order_dir);
        $this->db->order_by('kar.nama_lengkap', 'ASC');
        
        if ($limit) {
            $this->db->limit($limit, $offset);
        }
        
        return $this->db->get()->result();
    }
    
    /**
     * Count all kehadiran dengan filter (untuk pagination)
     * 
     * @param array $filters
     * @return int
     */
    public function count_all($filters = [])
    {
        $this->db->from($this->table . ' k');
        $this->db->join('karyawan kar', 'kar.id = k.karyawan_id', 'left');
        $this->db->join('divisi d', 'd.id = kar.divisi_id', 'left');
        $this->db->join('lapak l', 'l.id = k.lapak_id', 'left');
        
        $this->_apply_filters($filters);
        
        return $this->db->count_all_results();
    }
    
    /**
     * Apply filters to query
     * 
     * @param array $filters
     */
    protected function _apply_filters($filters)
    {
        // Filter tanggal spesifik
        if (!empty($filters['tanggal'])) {
            $this->db->where('k.tanggal', $filters['tanggal']);
        }
        
        // Filter range tanggal
        if (!empty($filters['tanggal_mulai'])) {
            $this->db->where('k.tanggal >=', $filters['tanggal_mulai']);
        }
        if (!empty($filters['tanggal_selesai'])) {
            $this->db->where('k.tanggal <=', $filters['tanggal_selesai']);
        }
        
        // Filter bulan dan tahun
        if (!empty($filters['bulan'])) {
            $this->db->where('MONTH(k.tanggal)', $filters['bulan']);
        }
        if (!empty($filters['tahun'])) {
            $this->db->where('YEAR(k.tanggal)', $filters['tahun']);
        }
        
        // Filter karyawan
        if (!empty($filters['karyawan_id'])) {
            $this->db->where('k.karyawan_id', $filters['karyawan_id']);
        }
        
        // Filter lapak
        if (!empty($filters['lapak_id'])) {
            $this->db->where('k.lapak_id', $filters['lapak_id']);
        }
        
        // Filter karyawan tanpa lapak
        if (isset($filters['tanpa_lapak']) && $filters['tanpa_lapak']) {
            $this->db->where('k.lapak_id IS NULL');
        }
        
        // Filter divisi
        if (!empty($filters['divisi_id'])) {
            $this->db->where('kar.divisi_id', $filters['divisi_id']);
        }
        
        // Filter status (bisa array atau string)
        if (!empty($filters['status'])) {
            if (is_array($filters['status'])) {
                $this->db->where_in('k.status', $filters['status']);
            } else {
                $this->db->where('k.status', $filters['status']);
            }
        }
        
        // Filter is_libur_massal
        if (isset($filters['is_libur_massal'])) {
            $this->db->where('k.is_libur_massal', $filters['is_libur_massal'] ? 1 : 0);
        }
        
        // Filter karyawan aktif only
        if (!empty($filters['karyawan_aktif'])) {
            $this->db->where('kar.status', 'aktif');
        }
        
        // Filter status karyawan (tetap/kontrak/magang)
        if (!empty($filters['status_karyawan'])) {
            $this->db->where('kar.status_karyawan', $filters['status_karyawan']);
        }
        
        // Search (nama, nik, nama_lapak)
        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $this->db->group_start();
            $this->db->like('kar.nama_lengkap', $search);
            $this->db->or_like('kar.nik', $search);
            $this->db->or_like('l.nama_lapak', $search);
            $this->db->group_end();
        }
    }
    
    /**
     * Insert data kehadiran
     * 
     * @param array $data
     * @return int|bool Insert ID atau false jika gagal
     */
    public function insert($data)
    {
        // Filter hanya kolom yang diizinkan
        $insert_data = $this->_filter_fillable($data);
        
        // Normalize status (handle legacy values)
        if (!empty($insert_data['status'])) {
            $insert_data['status'] = $this->_normalize_status($insert_data['status']);
            
            // Validasi status
            if (!in_array($insert_data['status'], $this->valid_status)) {
                log_message('error', 'Kehadiran_model::insert - Invalid status: ' . $insert_data['status']);
                return false;
            }
        }
        
        // Auto-reset omset jika bukan kerja
        if (!empty($insert_data['status']) && $insert_data['status'] !== 'kerja') {
            $insert_data['omset_harian'] = 0;
            $insert_data['target_penjualan'] = 0;
            // Untuk status selain kerja, lapak_id boleh null
        }
        
        // Auto-assign lapak jika kosong dan status kerja
        if (empty($insert_data['lapak_id']) && !empty($insert_data['karyawan_id'])) {
            if (empty($insert_data['status']) || $insert_data['status'] === 'kerja') {
                $lapak = $this->get_lapak_aktif_karyawan($insert_data['karyawan_id']);
                if ($lapak) {
                    $insert_data['lapak_id'] = $lapak->lapak_id;
                }
                // Note: Karyawan magang mungkin tidak punya lapak, tapi tetap bisa insert
            }
        }
        
        // Note: is_libur_massal dan status 'libur_massal' akan di-set otomatis oleh trigger
        // jika tanggal ada di tabel libur_massal
        
        if ($this->db->insert($this->table, $insert_data)) {
            return $this->db->insert_id();
        }
        
        log_message('error', 'Kehadiran_model::insert - DB Error: ' . $this->db->last_query());
        return false;
    }
    
    /**
     * Update data kehadiran
     * 
     * @param int $id
     * @param array $data
     * @return bool
     */
    public function update($id, $data)
    {
        // Filter hanya kolom yang diizinkan
        $update_data = $this->_filter_fillable($data);
        
        // Normalize status (handle legacy values)
        if (!empty($update_data['status'])) {
            $update_data['status'] = $this->_normalize_status($update_data['status']);
            
            // Validasi status
            if (!in_array($update_data['status'], $this->valid_status)) {
                log_message('error', 'Kehadiran_model::update - Invalid status: ' . $update_data['status']);
                return false;
            }
        }
        
        // Auto-reset omset jika bukan kerja
        if (!empty($update_data['status']) && $update_data['status'] !== 'kerja') {
            $update_data['omset_harian'] = 0;
            $update_data['target_penjualan'] = 0;
        }
        
        // Note: is_libur_massal akan di-update otomatis oleh trigger
        
        $this->db->where('id', $id);
        return $this->db->update($this->table, $update_data);
    }
    
    /**
     * Delete kehadiran by ID
     * 
     * @param int $id
     * @return bool
     */
    public function delete($id)
    {
        $this->db->where('id', $id);
        return $this->db->delete($this->table);
    }
    
    /**
     * Delete kehadiran by tanggal (bulk delete untuk satu hari)
     * 
     * @param string $tanggal
     * @return int Jumlah rows yang dihapus
     */
    public function delete_by_tanggal($tanggal)
    {
        $this->db->where('tanggal', $tanggal);
        $this->db->delete($this->table);
        return $this->db->affected_rows();
    }
    
    /**
     * Filter data berdasarkan fillable columns
     * 
     * @param array $data
     * @return array
     */
    protected function _filter_fillable($data)
    {
        return array_intersect_key($data, array_flip($this->fillable));
    }
    
    /**
     * Normalize status (convert legacy to new)
     * 
     * @param string $status
     * @return string
     */
    protected function _normalize_status($status)
    {
        // Jika status adalah legacy, konversi ke status baru
        if (isset($this->status_migration_map[$status])) {
            return $this->status_migration_map[$status];
        }
        
        return $status;
    }
    
    /**
     * Check if status is valid (including legacy for read operations)
     * 
     * @param string $status
     * @param bool $allow_legacy
     * @return bool
     */
    public function is_valid_status($status, $allow_legacy = false)
    {
        if (in_array($status, $this->valid_status)) {
            return true;
        }
        
        if ($allow_legacy && in_array($status, $this->legacy_status)) {
            return true;
        }
        
        return false;
    }
    
    // ==========================================
    // SECTION 3: SPECIFIC QUERIES
    // ==========================================
    
    /**
     * Get kehadiran by karyawan dan tanggal
     * 
     * @param int $karyawan_id
     * @param string $tanggal
     * @return object|null
     */
    public function get_by_karyawan_tanggal($karyawan_id, $tanggal)
    {
        $this->db->where('karyawan_id', $karyawan_id);
        $this->db->where('tanggal', $tanggal);
        
        return $this->db->get($this->table)->row();
    }
    
    /**
     * Check apakah kehadiran sudah ada
     * 
     * @param int $karyawan_id
     * @param string $tanggal
     * @param int $exclude_id ID yang dikecualikan (untuk update)
     * @return bool
     */
    public function exists($karyawan_id, $tanggal, $exclude_id = null)
    {
        $this->db->where('karyawan_id', $karyawan_id);
        $this->db->where('tanggal', $tanggal);
        
        if ($exclude_id) {
            $this->db->where('id !=', $exclude_id);
        }
        
        return $this->db->count_all_results($this->table) > 0;
    }
    
    /**
     * Get kehadiran harian (semua karyawan untuk tanggal tertentu)
     * 
     * @param string $tanggal
     * @param int $divisi_id Optional
     * @param int $lapak_id Optional
     * @return array
     */
    public function get_kehadiran_harian($tanggal, $divisi_id = null, $lapak_id = null)
    {
        return $this->get_all([
            'tanggal' => $tanggal,
            'divisi_id' => $divisi_id,
            'lapak_id' => $lapak_id,
            'karyawan_aktif' => true
        ], null, 0, 'kar.nama_lengkap', 'ASC');
    }
    
    /**
     * Get kehadiran bulanan untuk satu karyawan
     * 
     * @param int $karyawan_id
     * @param int $bulan
     * @param int $tahun
     * @return array
     */
    public function get_kehadiran_bulanan($karyawan_id, $bulan, $tahun)
    {
        $this->db->select('
            k.id,
            k.tanggal,
            k.status,
            k.omset_harian,
            k.target_penjualan,
            k.jam_masuk,
            k.jam_keluar,
            k.keterangan,
            k.is_libur_massal,
            k.lapak_id,
            l.kode_lapak,
            l.nama_lapak
        ');
        $this->db->from($this->table . ' k');
        $this->db->join('lapak l', 'l.id = k.lapak_id', 'left');
        $this->db->where('k.karyawan_id', $karyawan_id);
        $this->db->where('MONTH(k.tanggal)', $bulan);
        $this->db->where('YEAR(k.tanggal)', $tahun);
        $this->db->order_by('k.tanggal', 'ASC');
        
        return $this->db->get()->result();
    }
    
    /**
     * Get karyawan yang belum absen untuk tanggal tertentu
     * 
     * @param string $tanggal
     * @param int $divisi_id Optional
     * @return array
     */
    public function get_karyawan_belum_absen($tanggal, $divisi_id = null)
    {
        $this->db->select('
            kar.id,
            kar.nik,
            kar.nama_lengkap,
            kar.status_karyawan,
            kar.foto,
            d.kode_divisi,
            d.nama_divisi,
            pl.lapak_id as default_lapak_id,
            l.kode_lapak as default_kode_lapak,
            l.nama_lapak as default_nama_lapak
        ');
        $this->db->from('karyawan kar');
        $this->db->join('divisi d', 'd.id = kar.divisi_id', 'left');
        $this->db->join('penugasan_lapak pl', 'pl.karyawan_id = kar.id AND pl.status = "aktif" AND pl.is_primary = 1', 'left');
        $this->db->join('lapak l', 'l.id = pl.lapak_id AND l.is_active = 1', 'left');
        $this->db->where('kar.status', 'aktif');
        $this->db->where("kar.id NOT IN (SELECT karyawan_id FROM {$this->table} WHERE tanggal = " . $this->db->escape($tanggal) . ")");
        
        if ($divisi_id) {
            $this->db->where('kar.divisi_id', $divisi_id);
        }
        
        $this->db->order_by('kar.nama_lengkap', 'ASC');
        
        return $this->db->get()->result();
    }
    
    /**
     * Get kehadiran untuk kalender view
     * 
     * @param int $karyawan_id
     * @param int $bulan
     * @param int $tahun
     * @return array Indexed by tanggal
     */
    public function get_for_calendar($karyawan_id, $bulan, $tahun)
    {
        $data = $this->get_kehadiran_bulanan($karyawan_id, $bulan, $tahun);
        
        $calendar = [];
        foreach ($data as $row) {
            $calendar[$row->tanggal] = $row;
        }
        
        return $calendar;
    }
    
    // ==========================================
    // SECTION 4: REKAP & STATISTICS (NEW SYSTEM)
    // ==========================================
    
    /**
     * Get rekap kehadiran menggunakan view v_rekap_kehadiran
     * 
     * @param array $filters
     * @return array
     */
    public function get_rekap_kehadiran($filters = [])
    {
        $this->db->from('v_rekap_kehadiran');
        
        if (!empty($filters['karyawan_id'])) {
            $this->db->where('karyawan_id', $filters['karyawan_id']);
        }
        if (!empty($filters['bulan'])) {
            $this->db->where('bulan', $filters['bulan']);
        }
        if (!empty($filters['tahun'])) {
            $this->db->where('tahun', $filters['tahun']);
        }
        if (!empty($filters['status_karyawan'])) {
            $this->db->where('status_karyawan', $filters['status_karyawan']);
        }
        
        $this->db->order_by('nama_lengkap', 'ASC');
        
        return $this->db->get()->result();
    }
    
    /**
     * Get rekap kehadiran dengan omset menggunakan view v_rekap_kehadiran_omset
     * 
     * @param array $filters
     * @return array
     */
    public function get_rekap_kehadiran_omset($filters = [])
    {
        $this->db->from('v_rekap_kehadiran_omset');
        
        if (!empty($filters['karyawan_id'])) {
            $this->db->where('karyawan_id', $filters['karyawan_id']);
        }
        if (!empty($filters['bulan'])) {
            $this->db->where('bulan', $filters['bulan']);
        }
        if (!empty($filters['tahun'])) {
            $this->db->where('tahun', $filters['tahun']);
        }
        
        $this->db->order_by('total_omset_bulanan', 'DESC');
        
        return $this->db->get()->result();
    }
    
    /**
     * Get rekap kehadiran untuk satu karyawan (dengan bonus calculation)
     * 
     * @param int $karyawan_id
     * @param int $bulan
     * @param int $tahun
     * @return object
     */
    public function get_rekap_karyawan($karyawan_id, $bulan, $tahun)
    {
        // Gunakan manual calculation untuk lebih akurat
        return $this->hitung_rekap_kehadiran($karyawan_id, $bulan, $tahun);
    }
    
    /**
     * Hitung rekap kehadiran (NEW SYSTEM - sesuai enum baru)
     * 
     * @param int $karyawan_id
     * @param int $bulan
     * @param int $tahun
     * @return object
     */
    public function hitung_rekap_kehadiran($karyawan_id, $bulan, $tahun)
    {
        // Query sesuai dengan status enum baru
        $sql = "SELECT 
            COUNT(CASE WHEN status = 'kerja' THEN 1 END) as total_kerja,
            COUNT(CASE WHEN status = 'sakit' AND is_libur_massal = 0 THEN 1 END) as total_sakit,
            COUNT(CASE WHEN status = 'izin' AND is_libur_massal = 0 THEN 1 END) as total_izin,
            COUNT(CASE WHEN status = 'alpha' THEN 1 END) as total_alpha,
            COUNT(CASE WHEN status = 'libur_massal' OR is_libur_massal = 1 THEN 1 END) as total_libur_massal,
            COALESCE(SUM(CASE WHEN status = 'kerja' THEN omset_harian ELSE 0 END), 0) as total_omset,
            COALESCE(SUM(CASE WHEN status = 'kerja' THEN target_penjualan ELSE 0 END), 0) as total_porsi,
            COUNT(DISTINCT CASE WHEN status = 'kerja' AND lapak_id IS NOT NULL THEN lapak_id END) as total_lapak_dikunjungi,
            COUNT(*) as total_records
        FROM {$this->table}
        WHERE karyawan_id = ?
        AND MONTH(tanggal) = ?
        AND YEAR(tanggal) = ?";
        
        $result = $this->db->query($sql, [$karyawan_id, $bulan, $tahun])->row();
        
        if (!$result) {
            $result = (object) [
                'total_kerja' => 0,
                'total_sakit' => 0,
                'total_izin' => 0,
                'total_alpha' => 0,
                'total_libur_massal' => 0,
                'total_omset' => 0,
                'total_porsi' => 0,
                'total_lapak_dikunjungi' => 0,
                'total_records' => 0
            ];
        }
        
        // Hitung bonus berdasarkan total omset bulanan
        if ($result && $result->total_omset > 0) {
            $bonus_info = $this->get_bonus_info($result->total_omset);
            $result->total_bonus_omset = $bonus_info->bonus;
            $result->target_bonus_id = $bonus_info->id ?? null;
            $result->nama_target = $bonus_info->nama_target;
            $result->target_harian_pcs = $bonus_info->target_harian;
            $result->target_tercapai = 1;
        } else {
            $result->total_bonus_omset = 0;
            $result->target_bonus_id = null;
            $result->nama_target = 'Tidak ada target';
            $result->target_harian_pcs = 0;
            $result->target_tercapai = 0;
        }
        
        // === HITUNG BONUS/POTONGAN LIBUR (NEW SYSTEM) ===
        $jatah_libur = $this->get_setting('jatah_libur_per_bulan');
        $bonus_per_hari = $this->get_setting('bonus_tidak_libur_per_hari');
        $potongan_per_hari = $this->get_setting('potongan_libur_per_hari');
        $potongan_alpha = $this->get_setting('potongan_alpha_per_hari');
        $max_bonus = $this->get_setting('max_bonus_tidak_libur');
        
        // Libur yang digunakan = sakit + izin (tidak termasuk libur_massal)
        $result->total_libur_digunakan = $result->total_sakit + $result->total_izin;
        
        // Sisa jatah libur
        $result->sisa_jatah_libur = max(0, $jatah_libur - $result->total_libur_digunakan);
        
        // Libur melebihi jatah
        $result->libur_melebihi_jatah = max(0, $result->total_libur_digunakan - $jatah_libur);
        
        // Bonus tidak libur (jika tidak menggunakan semua jatah libur)
        $bonus_tidak_libur = $result->sisa_jatah_libur * $bonus_per_hari;
        $result->bonus_tidak_libur = min($bonus_tidak_libur, $max_bonus);
        
        // Potongan libur (jika melebihi jatah)
        $result->potongan_libur = $result->libur_melebihi_jatah * $potongan_per_hari;
        
        // Potongan alpha
        $result->potongan_alpha = $result->total_alpha * $potongan_alpha;
        
        // Total potongan
        $result->total_potongan = $result->potongan_libur + $result->potongan_alpha;
        
        // Hitung hari kerja efektif
        $result->total_hari_kerja = $result->total_kerja;
        $result->total_tidak_masuk = $result->total_sakit + $result->total_izin + $result->total_alpha;
        
        // Jatah libur info
        $result->jatah_libur = $jatah_libur;
        
        // === BACKWARD COMPATIBILITY (legacy fields) ===
        $result->total_libur_wajib = 0;      // No longer used
        $result->total_libur_tambahan = 0;   // No longer used
        
        return $result;
    }
    
    /**
     * Get atau generate rekap libur bulanan untuk karyawan
     * 
     * @param int $karyawan_id
     * @param int $bulan
     * @param int $tahun
     * @param bool $auto_generate Generate jika belum ada
     * @return object|null
     */
    public function get_rekap_libur_bulanan($karyawan_id, $bulan, $tahun, $auto_generate = true)
    {
        // Cek apakah sudah ada di tabel rekap_libur_bulanan
        $this->db->where('karyawan_id', $karyawan_id);
        $this->db->where('bulan', $bulan);
        $this->db->where('tahun', $tahun);
        $rekap = $this->db->get('rekap_libur_bulanan')->row();
        
        if ($rekap) {
            return $rekap;
        }
        
        if (!$auto_generate) {
            return null;
        }
        
        // Generate dari data kehadiran
        return $this->generate_rekap_libur_bulanan($karyawan_id, $bulan, $tahun);
    }
    
    /**
     * Generate rekap libur bulanan untuk karyawan
     * 
     * @param int $karyawan_id
     * @param int $bulan
     * @param int $tahun
     * @return object
     */
    public function generate_rekap_libur_bulanan($karyawan_id, $bulan, $tahun)
    {
        // Hitung dari kehadiran
        $rekap = $this->hitung_rekap_kehadiran($karyawan_id, $bulan, $tahun);
        
        $data = [
            'karyawan_id'           => $karyawan_id,
            'bulan'                 => $bulan,
            'tahun'                 => $tahun,
            'jatah_libur'           => $this->get_setting('jatah_libur_per_bulan'),
            'total_sakit'           => $rekap->total_sakit,
            'total_izin'            => $rekap->total_izin,
            'total_alpha'           => $rekap->total_alpha,
            'total_libur_massal'    => $rekap->total_libur_massal
            // Kolom generated akan dihitung otomatis oleh database
        ];
        
        // Insert or update
        $this->db->where('karyawan_id', $karyawan_id);
        $this->db->where('bulan', $bulan);
        $this->db->where('tahun', $tahun);
        $existing = $this->db->get('rekap_libur_bulanan')->row();
        
        if ($existing) {
            $this->db->where('id', $existing->id);
            $this->db->update('rekap_libur_bulanan', $data);
            $data['id'] = $existing->id;
        } else {
            $this->db->insert('rekap_libur_bulanan', $data);
            $data['id'] = $this->db->insert_id();
        }
        
        // Return fresh data
        return $this->get_rekap_libur_bulanan($karyawan_id, $bulan, $tahun, false);
    }
    
    /**
     * Refresh rekap libur bulanan untuk semua karyawan
     * 
     * @param int $bulan
     * @param int $tahun
     * @return array ['success' => int, 'failed' => int]
     */
    public function refresh_rekap_libur_bulanan($bulan, $tahun)
    {
        $result = ['success' => 0, 'failed' => 0];
        
        // Get semua karyawan aktif
        $this->db->select('id');
        $this->db->where('status', 'aktif');
        $karyawan_list = $this->db->get('karyawan')->result();
        
        foreach ($karyawan_list as $karyawan) {
            try {
                $this->generate_rekap_libur_bulanan($karyawan->id, $bulan, $tahun);
                $result['success']++;
            } catch (Exception $e) {
                log_message('error', 'refresh_rekap_libur_bulanan failed for karyawan ' . $karyawan->id . ': ' . $e->getMessage());
                $result['failed']++;
            }
        }
        
        return $result;
    }
    
    /**
     * Get total omset bulanan untuk karyawan
     * 
     * @param int $karyawan_id
     * @param int $bulan
     * @param int $tahun
     * @return float
     */
    public function get_total_omset_bulanan($karyawan_id, $bulan, $tahun)
    {
        $this->db->select('COALESCE(SUM(omset_harian), 0) as total_omset');
        $this->db->from($this->table);
        $this->db->where('karyawan_id', $karyawan_id);
        $this->db->where('MONTH(tanggal)', $bulan);
        $this->db->where('YEAR(tanggal)', $tahun);
        $this->db->where('status', 'kerja');
        
        $result = $this->db->get()->row();
        return $result ? (float) $result->total_omset : 0;
    }
    
    /**
     * Get total hari kerja untuk karyawan
     * 
     * @param int $karyawan_id
     * @param int $bulan
     * @param int $tahun
     * @return int
     */
    public function get_total_hari_kerja($karyawan_id, $bulan, $tahun)
    {
        $this->db->where('karyawan_id', $karyawan_id);
        $this->db->where('MONTH(tanggal)', $bulan);
        $this->db->where('YEAR(tanggal)', $tahun);
        $this->db->where('status', 'kerja');
        
        return $this->db->count_all_results($this->table);
    }
    
    /**
     * Get statistik kehadiran global (NEW SYSTEM)
     * 
     * @param int $bulan
     * @param int $tahun
     * @param int $lapak_id Optional
     * @return object
     */
    public function get_statistics($bulan, $tahun, $lapak_id = null)
    {
        $sql = "SELECT 
            COUNT(*) as total_records,
            COUNT(DISTINCT karyawan_id) as total_karyawan,
            COUNT(DISTINCT tanggal) as total_hari,
            COUNT(DISTINCT lapak_id) as total_lapak_aktif,
            COUNT(CASE WHEN status = 'kerja' THEN 1 END) as total_kerja,
            COUNT(CASE WHEN status = 'sakit' AND is_libur_massal = 0 THEN 1 END) as total_sakit,
            COUNT(CASE WHEN status = 'izin' AND is_libur_massal = 0 THEN 1 END) as total_izin,
            COUNT(CASE WHEN status = 'alpha' THEN 1 END) as total_alpha,
            COUNT(CASE WHEN status = 'libur_massal' OR is_libur_massal = 1 THEN 1 END) as total_libur_massal,
            COALESCE(SUM(CASE WHEN status = 'kerja' THEN omset_harian ELSE 0 END), 0) as total_omset,
            COALESCE(SUM(CASE WHEN status = 'kerja' THEN target_penjualan ELSE 0 END), 0) as total_porsi
        FROM {$this->table}
        WHERE MONTH(tanggal) = ?
        AND YEAR(tanggal) = ?";
        
        $params = [$bulan, $tahun];
        
        if ($lapak_id) {
            $sql .= " AND lapak_id = ?";
            $params[] = $lapak_id;
        }
        
        $result = $this->db->query($sql, $params)->row();
        
        // Backward compatibility
        $result->total_libur_wajib = 0;
        $result->total_libur_tambahan = 0;
        
        return $result;
    }
    
    // ==========================================
    // SECTION 5: BULK OPERATIONS
    // ==========================================
    
    /**
     * Batch insert kehadiran
     * 
     * @param array $data_array Array of kehadiran data
     * @return bool
     */
    public function insert_batch($data_array)
    {
        $insert_data = [];
        
        foreach ($data_array as $data) {
            $filtered = $this->_filter_fillable($data);
            
            // Normalize status
            if (!empty($filtered['status'])) {
                $filtered['status'] = $this->_normalize_status($filtered['status']);
            }
            
            // Auto-reset omset jika bukan kerja
            if (!empty($filtered['status']) && $filtered['status'] !== 'kerja') {
                $filtered['omset_harian'] = 0;
                $filtered['target_penjualan'] = 0;
            }
            
            // Auto-assign lapak
            if (empty($filtered['lapak_id']) && !empty($filtered['karyawan_id'])) {
                if (empty($filtered['status']) || $filtered['status'] === 'kerja') {
                    $lapak = $this->get_lapak_aktif_karyawan($filtered['karyawan_id']);
                    if ($lapak) {
                        $filtered['lapak_id'] = $lapak->lapak_id;
                    }
                }
            }
            
            $insert_data[] = $filtered;
        }
        
        if (!empty($insert_data)) {
            return $this->db->insert_batch($this->table, $insert_data);
        }
        
        return false;
    }
    
    /**
     * Batch update kehadiran
     * 
     * @param array $data_array Array of kehadiran data with 'id' key
     * @param string $index_key Key to use as index (default: 'id')
     * @return bool
     */
    public function update_batch($data_array, $index_key = 'id')
    {
        $update_data = [];
        
        foreach ($data_array as $data) {
            $filtered = $this->_filter_fillable($data);
            $filtered[$index_key] = $data[$index_key];
            
            // Normalize status
            if (!empty($filtered['status'])) {
                $filtered['status'] = $this->_normalize_status($filtered['status']);
            }
            
            // Auto-reset omset jika bukan kerja
            if (!empty($filtered['status']) && $filtered['status'] !== 'kerja') {
                $filtered['omset_harian'] = 0;
                $filtered['target_penjualan'] = 0;
            }
            
            $update_data[] = $filtered;
        }
        
        if (!empty($update_data)) {
            return $this->db->update_batch($this->table, $update_data, $index_key);
        }
        
        return false;
    }
    
    /**
     * Input kehadiran massal untuk satu tanggal
     * 
     * @param string $tanggal
     * @param array $data_kehadiran Array dengan key = karyawan_id
     * @param int $created_by
     * @return array ['success' => bool, 'inserted' => int, 'updated' => int, 'errors' => array]
     */
    public function input_kehadiran_massal($tanggal, $data_kehadiran, $created_by = null)
    {
        $result = [
            'success' => true,
            'inserted' => 0,
            'updated' => 0,
            'errors' => []
        ];
        
        $this->db->trans_begin();
        
        foreach ($data_kehadiran as $karyawan_id => $data) {
            // Cek apakah sudah ada
            $existing = $this->get_by_karyawan_tanggal($karyawan_id, $tanggal);
            
            $kehadiran_data = [
                'karyawan_id' => $karyawan_id,
                'tanggal' => $tanggal,
                'status' => $data['status'] ?? 'kerja',
                'lapak_id' => $data['lapak_id'] ?? null,
                'omset_harian' => $data['omset_harian'] ?? 0,
                'target_penjualan' => $data['target_penjualan'] ?? 0,
                'jam_masuk' => $data['jam_masuk'] ?? null,
                'jam_keluar' => $data['jam_keluar'] ?? null,
                'keterangan' => $data['keterangan'] ?? null,
                'created_by' => $created_by
            ];
            
            if ($existing) {
                // Update
                if ($this->update($existing->id, $kehadiran_data)) {
                    $result['updated']++;
                } else {
                    $result['errors'][] = "Gagal update karyawan ID: {$karyawan_id}";
                }
            } else {
                // Insert
                if ($this->insert($kehadiran_data)) {
                    $result['inserted']++;
                } else {
                    $result['errors'][] = "Gagal insert karyawan ID: {$karyawan_id}";
                }
            }
        }
        
        if ($this->db->trans_status() === FALSE || !empty($result['errors'])) {
            $this->db->trans_rollback();
            $result['success'] = false;
        } else {
            $this->db->trans_commit();
        }
        
        return $result;
    }
    
    /**
     * Set libur massal untuk tanggal tertentu
     * Note: is_libur_massal seharusnya di-set otomatis oleh trigger
     * Method ini untuk manual override jika diperlukan
     * 
     * @param string $tanggal
     * @param bool $is_libur
     * @return int Affected rows
     */
    public function set_libur_massal($tanggal, $is_libur = true)
    {
        $update_data = ['is_libur_massal' => $is_libur ? 1 : 0];
        
        // Jika diset sebagai libur massal, update status juga
        if ($is_libur) {
            $update_data['status'] = 'libur_massal';
            $update_data['omset_harian'] = 0;
            $update_data['target_penjualan'] = 0;
        }
        
        $this->db->where('tanggal', $tanggal);
        $this->db->update($this->table, $update_data);
        
        return $this->db->affected_rows();
    }
    
    // ==========================================
    // SECTION 6: LAPAK RELATED METHODS
    // ==========================================
    
    /**
     * Get lapak aktif untuk karyawan (dari penugasan_lapak)
     * 
     * @param int $karyawan_id
     * @return object|null
     */
    public function get_lapak_aktif_karyawan($karyawan_id)
    {
        $this->db->select('pl.lapak_id, l.kode_lapak, l.nama_lapak, pl.jenis_penugasan');
        $this->db->from('penugasan_lapak pl');
        $this->db->join('lapak l', 'l.id = pl.lapak_id');
        $this->db->where('pl.karyawan_id', $karyawan_id);
        $this->db->where('pl.status', 'aktif');
        $this->db->where('pl.is_primary', 1);
        $this->db->where('l.is_active', 1);
        $this->db->order_by('pl.tanggal_mulai', 'DESC');
        $this->db->limit(1);
        
        return $this->db->get()->row();
    }
    
    /**
     * Get semua penugasan karyawan (termasuk magang/backup)
     * 
     * @param int $karyawan_id
     * @return array
     */
    public function get_all_penugasan_karyawan($karyawan_id)
    {
        $this->db->select('pl.*, l.kode_lapak, l.nama_lapak, l.alamat');
        $this->db->from('penugasan_lapak pl');
        $this->db->join('lapak l', 'l.id = pl.lapak_id');
        $this->db->where('pl.karyawan_id', $karyawan_id);
        $this->db->where('pl.status', 'aktif');
        $this->db->where('l.is_active', 1);
        $this->db->order_by('pl.is_primary', 'DESC');
        $this->db->order_by('pl.jenis_penugasan', 'ASC');
        
        return $this->db->get()->result();
    }
    
    /**
     * Check if karyawan requires lapak assignment
     * Karyawan magang tidak wajib punya lapak
     * 
     * @param int $karyawan_id
     * @return bool
     */
    public function karyawan_requires_lapak($karyawan_id)
    {
        $this->db->select('status_karyawan');
        $this->db->where('id', $karyawan_id);
        $karyawan = $this->db->get('karyawan')->row();
        
        if (!$karyawan) {
            return false;
        }
        
        // Magang tidak wajib punya lapak
        return $karyawan->status_karyawan !== 'magang';
    }
    
    /**
     * Get kehadiran berdasarkan lapak
     * 
     * @param int $lapak_id
     * @param array $filters
     * @return array
     */
    public function get_by_lapak($lapak_id, $filters = [])
    {
        $filters['lapak_id'] = $lapak_id;
        return $this->get_all($filters);
    }
    
    /**
     * Get rekap per lapak untuk periode tertentu
     * 
     * @param int $bulan
     * @param int $tahun
     * @return array
     */
    public function get_rekap_per_lapak($bulan, $tahun)
    {
        $sql = "SELECT 
            l.id as lapak_id,
            l.kode_lapak,
            l.nama_lapak,
            l.jenis_lokasi,
            l.kecamatan,
            COUNT(CASE WHEN k.status = 'kerja' THEN 1 END) as total_hari_kerja,
            COALESCE(SUM(CASE WHEN k.status = 'kerja' THEN k.omset_harian ELSE 0 END), 0) as total_omset,
            COALESCE(SUM(CASE WHEN k.status = 'kerja' THEN k.target_penjualan ELSE 0 END), 0) as total_porsi,
            COALESCE(AVG(CASE WHEN k.status = 'kerja' THEN k.omset_harian END), 0) as rata_omset,
            COUNT(DISTINCT k.karyawan_id) as total_karyawan,
            COUNT(DISTINCT k.tanggal) as total_hari_operasi
        FROM lapak l
        LEFT JOIN {$this->table} k ON k.lapak_id = l.id 
            AND MONTH(k.tanggal) = ?
            AND YEAR(k.tanggal) = ?
        WHERE l.is_active = 1
        GROUP BY l.id
        ORDER BY total_omset DESC";
        
        return $this->db->query($sql, [$bulan, $tahun])->result();
    }
    
    /**
     * Get karyawan dengan lapak aktif mereka
     * 
     * @param int $divisi_id Optional
     * @return array
     */
    public function get_karyawan_dengan_lapak($divisi_id = null)
    {
        $this->db->select('
            kar.id as karyawan_id,
            kar.nik,
            kar.nama_lengkap,
            kar.status_karyawan,
            kar.foto,
            d.kode_divisi,
            d.nama_divisi,
            pl.lapak_id,
            pl.jenis_penugasan,
            l.kode_lapak,
            l.nama_lapak
        ');
        $this->db->from('karyawan kar');
        $this->db->join('divisi d', 'd.id = kar.divisi_id', 'left');
        $this->db->join('penugasan_lapak pl', 'pl.karyawan_id = kar.id AND pl.status = "aktif" AND pl.is_primary = 1', 'left');
        $this->db->join('lapak l', 'l.id = pl.lapak_id AND l.is_active = 1', 'left');
        $this->db->where('kar.status', 'aktif');
        
        if ($divisi_id) {
            $this->db->where('kar.divisi_id', $divisi_id);
        }
        
        $this->db->order_by('kar.nama_lengkap', 'ASC');
        
        return $this->db->get()->result();
    }
    
    // ==========================================
    // SECTION 7: REPORTING METHODS
    // ==========================================
    
    /**
     * Get summary hari ini untuk dashboard
     * 
     * @return object
     */
    public function get_summary_hari_ini()
    {
        $tanggal = date('Y-m-d');
        
        $sql = "SELECT 
            COUNT(CASE WHEN status = 'kerja' THEN 1 END) as total_kerja,
            COUNT(CASE WHEN status = 'sakit' THEN 1 END) as total_sakit,
            COUNT(CASE WHEN status = 'izin' THEN 1 END) as total_izin,
            COUNT(CASE WHEN status = 'alpha' THEN 1 END) as total_alpha,
            COUNT(CASE WHEN status = 'libur_massal' THEN 1 END) as total_libur_massal,
            COALESCE(SUM(CASE WHEN status = 'kerja' THEN omset_harian ELSE 0 END), 0) as total_omset_hari_ini,
            COUNT(DISTINCT lapak_id) as total_lapak_aktif
        FROM {$this->table}
        WHERE tanggal = ?";
        
        $result = $this->db->query($sql, [$tanggal])->row();
        
        // Backward compatibility
        $result->total_libur_wajib = 0;
        $result->total_libur_tambahan = 0;
        
        return $result;
    }
    
    /**
     * Get status absensi hari ini (untuk progress indicator)
     * 
     * @return object
     */
    public function get_status_absensi_hari_ini()
    {
        $tanggal = date('Y-m-d');
        
        // Total karyawan aktif
        $this->db->where('status', 'aktif');
        $total_karyawan = $this->db->count_all_results('karyawan');
        
        // Yang sudah absen
        $this->db->where('tanggal', $tanggal);
        $sudah_absen = $this->db->count_all_results($this->table);
        
        return (object) [
            'total_karyawan' => $total_karyawan,
            'sudah_absen' => $sudah_absen,
            'belum_absen' => max(0, $total_karyawan - $sudah_absen),
            'persentase' => $total_karyawan > 0 ? round(($sudah_absen / $total_karyawan) * 100, 1) : 0
        ];
    }
    
    /**
     * Get trend kehadiran (7 hari terakhir)
     * 
     * @param int $days
     * @return array
     */
    public function get_trend_kehadiran($days = 7)
    {
        $sql = "SELECT 
            tanggal,
            COUNT(CASE WHEN status = 'kerja' THEN 1 END) as kerja,
            COUNT(CASE WHEN status = 'libur_massal' THEN 1 END) as libur,
            COUNT(CASE WHEN status IN ('sakit', 'izin', 'alpha') THEN 1 END) as tidak_masuk,
            COALESCE(SUM(CASE WHEN status = 'kerja' THEN omset_harian ELSE 0 END), 0) as total_omset
        FROM {$this->table}
        WHERE tanggal >= DATE_SUB(CURDATE(), INTERVAL ? DAY)
        AND tanggal <= CURDATE()
        GROUP BY tanggal
        ORDER BY tanggal ASC";
        
        return $this->db->query($sql, [$days])->result();
    }
    
    /**
     * Get top performers (by omset)
     * 
     * @param int $bulan
     * @param int $tahun
     * @param int $limit
     * @return array
     */
    public function get_top_performers($bulan, $tahun, $limit = 10)
    {
        $sql = "SELECT 
            k.karyawan_id,
            kar.nik,
            kar.nama_lengkap,
            kar.foto,
            d.nama_divisi,
            l.nama_lapak,
            COUNT(CASE WHEN k.status = 'kerja' THEN 1 END) as total_hari_kerja,
            COALESCE(SUM(CASE WHEN k.status = 'kerja' THEN k.omset_harian ELSE 0 END), 0) as total_omset,
            COALESCE(AVG(CASE WHEN k.status = 'kerja' THEN k.omset_harian END), 0) as rata_omset
        FROM {$this->table} k
        JOIN karyawan kar ON kar.id = k.karyawan_id
        LEFT JOIN divisi d ON d.id = kar.divisi_id
        LEFT JOIN lapak l ON l.id = k.lapak_id
        WHERE MONTH(k.tanggal) = ?
        AND YEAR(k.tanggal) = ?
        AND kar.status = 'aktif'
        GROUP BY k.karyawan_id
        HAVING total_omset > 0
        ORDER BY total_omset DESC
        LIMIT ?";
        
        return $this->db->query($sql, [$bulan, $tahun, $limit])->result();
    }
    
    /**
     * Get data untuk penggajian (NEW SYSTEM)
     * 
     * @param int $karyawan_id
     * @param int $bulan
     * @param int $tahun
     * @return object
     */
    public function get_for_payroll($karyawan_id, $bulan, $tahun)
    {
        $rekap = $this->hitung_rekap_kehadiran($karyawan_id, $bulan, $tahun);
        
        // Get lapak utama
        $lapak = $this->get_lapak_aktif_karyawan($karyawan_id);
        $rekap->lapak_id = $lapak ? $lapak->lapak_id : null;
        $rekap->nama_lapak = $lapak ? $lapak->nama_lapak : null;
        
        // Alias untuk kompatibilitas dengan penggajian
        $rekap->hari_kerja = $rekap->total_kerja;
        $rekap->sakit = $rekap->total_sakit;
        $rekap->izin = $rekap->total_izin;
        $rekap->alpha = $rekap->total_alpha;
        $rekap->libur_massal = $rekap->total_libur_massal;
        $rekap->hari_tidak_masuk = $rekap->total_tidak_masuk;
        
        // Legacy compatibility
        $rekap->libur_wajib = 0;
        $rekap->libur_tambahan = 0;
        
        return $rekap;
    }
    
    /**
     * Get rekap bulanan semua karyawan (untuk laporan)
     * 
     * @param int $bulan
     * @param int $tahun
     * @param int $divisi_id Optional
     * @return array
     */
    public function get_rekap_bulanan($bulan, $tahun, $divisi_id = null)
    {
        $sql = "SELECT 
            kar.id as karyawan_id,
            kar.nik,
            kar.nama_lengkap,
            kar.status_karyawan,
            kar.jarak_tempuh_km,
            kar.foto,
            d.kode_divisi,
            d.nama_divisi,
            d.gaji_pokok_harian,
            d.uang_bensin_per_km,
            l.nama_lapak,
            COUNT(CASE WHEN k.status = 'kerja' THEN 1 END) as total_kerja,
            COUNT(CASE WHEN k.status = 'sakit' AND k.is_libur_massal = 0 THEN 1 END) as total_sakit,
            COUNT(CASE WHEN k.status = 'izin' AND k.is_libur_massal = 0 THEN 1 END) as total_izin,
            COUNT(CASE WHEN k.status = 'alpha' THEN 1 END) as total_alpha,
            COUNT(CASE WHEN k.status = 'libur_massal' OR k.is_libur_massal = 1 THEN 1 END) as total_libur_massal,
            COALESCE(SUM(CASE WHEN k.status = 'kerja' THEN k.omset_harian ELSE 0 END), 0) as total_omset,
            COALESCE(SUM(CASE WHEN k.status = 'kerja' THEN k.target_penjualan ELSE 0 END), 0) as total_porsi
        FROM karyawan kar
        LEFT JOIN divisi d ON d.id = kar.divisi_id
        LEFT JOIN penugasan_lapak pl ON pl.karyawan_id = kar.id AND pl.status = 'aktif' AND pl.is_primary = 1
        LEFT JOIN lapak l ON l.id = pl.lapak_id
        LEFT JOIN {$this->table} k ON k.karyawan_id = kar.id 
            AND MONTH(k.tanggal) = ?
            AND YEAR(k.tanggal) = ?
        WHERE kar.status = 'aktif'";
        
        $params = [$bulan, $tahun];
        
        if ($divisi_id) {
            $sql .= " AND kar.divisi_id = ?";
            $params[] = $divisi_id;
        }
        
        $sql .= " GROUP BY kar.id ORDER BY kar.nama_lengkap ASC";
        
        $results = $this->db->query($sql, $params)->result();
        
        // Hitung bonus dan potongan untuk setiap karyawan
        $jatah_libur = $this->get_setting('jatah_libur_per_bulan');
        $bonus_per_hari = $this->get_setting('bonus_tidak_libur_per_hari');
        $potongan_per_hari = $this->get_setting('potongan_libur_per_hari');
        $potongan_alpha = $this->get_setting('potongan_alpha_per_hari');
        $max_bonus = $this->get_setting('max_bonus_tidak_libur');
        
        foreach ($results as &$row) {
            // Bonus omset
            $row->total_bonus_omset = $this->calculate_bonus_bulanan($row->total_omset);
            
            // Uang bensin
            $row->uang_bensin_bulanan = (float) $row->uang_bensin_per_km * (float) $row->jarak_tempuh_km;
            
            // Perhitungan libur
            $row->total_libur_digunakan = $row->total_sakit + $row->total_izin;
            $row->sisa_jatah_libur = max(0, $jatah_libur - $row->total_libur_digunakan);
            $row->libur_melebihi_jatah = max(0, $row->total_libur_digunakan - $jatah_libur);
            
            // Bonus tidak libur
            $bonus_tidak_libur = $row->sisa_jatah_libur * $bonus_per_hari;
            $row->bonus_tidak_libur = min($bonus_tidak_libur, $max_bonus);
            
            // Potongan
            $row->potongan_libur = $row->libur_melebihi_jatah * $potongan_per_hari;
            $row->potongan_alpha = $row->total_alpha * $potongan_alpha;
            $row->total_potongan = $row->potongan_libur + $row->potongan_alpha;
            
            // Legacy compatibility
            $row->total_libur_wajib = 0;
            $row->total_libur_tambahan = 0;
        }
        
        return $results;
    }
    
    // ==========================================
    // SECTION 8: BONUS METHODS
    // ==========================================
    
    /**
     * Get all target bonus (aktif)
     * 
     * @return array
     */
    public function get_target_bonus()
    {
        $this->db->where('is_active', 1);
        $this->db->where('periode_bonus', 'bulanan');
        $this->db->order_by('omset_min', 'ASC');
        
        return $this->db->get('target_bonus')->result();
    }
    
    /**
     * Calculate bonus berdasarkan total omset bulanan
     * 
     * @param float $total_omset_bulanan
     * @return float
     */
    public function calculate_bonus_bulanan($total_omset_bulanan)
    {
        if ($total_omset_bulanan <= 0) {
            return 0;
        }
        
        $this->db->select('bonus');
        $this->db->from('target_bonus');
        $this->db->where('omset_min <=', $total_omset_bulanan);
        $this->db->group_start();
            $this->db->where('omset_max >=', $total_omset_bulanan);
            $this->db->or_where('omset_max IS NULL');
        $this->db->group_end();
        $this->db->where('is_active', 1);
        $this->db->where('periode_bonus', 'bulanan');
        $this->db->order_by('omset_min', 'DESC');
        $this->db->limit(1);
        
        $result = $this->db->get()->row();
        
        return $result ? (float) $result->bonus : 0;
    }
    
    /**
     * Get bonus info lengkap
     * 
     * @param float $total_omset_bulanan
     * @return object
     */
    public function get_bonus_info($total_omset_bulanan)
    {
        if ($total_omset_bulanan <= 0) {
            return (object) [
                'id' => null,
                'bonus' => 0,
                'nama_target' => 'Tidak ada target',
                'target_harian' => 0,
                'omset_min' => 0,
                'omset_max' => null
            ];
        }
        
        $this->db->select('id, nama_target, bonus, target_harian, omset_min, omset_max');
        $this->db->from('target_bonus');
        $this->db->where('omset_min <=', $total_omset_bulanan);
        $this->db->group_start();
            $this->db->where('omset_max >=', $total_omset_bulanan);
            $this->db->or_where('omset_max IS NULL');
        $this->db->group_end();
        $this->db->where('is_active', 1);
        $this->db->where('periode_bonus', 'bulanan');
        $this->db->order_by('omset_min', 'DESC');
        $this->db->limit(1);
        
        $result = $this->db->get()->row();
        
        if ($result) {
            return $result;
        }
        
        return (object) [
            'id' => null,
            'bonus' => 0,
            'nama_target' => 'Tidak ada target',
            'target_harian' => 0,
            'omset_min' => 0,
            'omset_max' => null
        ];
    }
    
    // ==========================================
    // SECTION 9: LIBUR MASSAL METHODS
    // ==========================================
    
    /**
     * Check apakah tanggal adalah libur massal
     * 
     * @param string $tanggal
     * @return bool
     */
    public function is_libur_massal($tanggal)
    {
        $this->db->where('tanggal', $tanggal);
        return $this->db->count_all_results('libur_massal') > 0;
    }
    
    /**
     * Get info libur massal
     * 
     * @param string $tanggal
     * @return object|null
     */
    public function get_libur_massal_info($tanggal)
    {
        $this->db->where('tanggal', $tanggal);
        return $this->db->get('libur_massal')->row();
    }
    
    /**
     * Get semua libur massal untuk periode
     * 
     * @param int $bulan
     * @param int $tahun
     * @return array
     */
    public function get_libur_massal($bulan, $tahun)
    {
        $this->db->where('MONTH(tanggal)', $bulan);
        $this->db->where('YEAR(tanggal)', $tahun);
        $this->db->order_by('tanggal', 'ASC');
        
        return $this->db->get('libur_massal')->result();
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
        $this->db->where('MONTH(tanggal)', $bulan);
        $this->db->where('YEAR(tanggal)', $tahun);
        
        return $this->db->count_all_results('libur_massal');
    }
    
    // ==========================================
    // SECTION 10: UTILITY METHODS
    // ==========================================
    
    /**
     * Get daftar tanggal yang sudah ada kehadiran
     * 
     * @param int $bulan
     * @param int $tahun
     * @return array
     */
    public function get_tanggal_list($bulan, $tahun)
    {
        $this->db->select('DISTINCT(tanggal) as tanggal');
        $this->db->from($this->table);
        $this->db->where('MONTH(tanggal)', $bulan);
        $this->db->where('YEAR(tanggal)', $tahun);
        $this->db->order_by('tanggal', 'DESC');
        
        $result = $this->db->get()->result();
        
        return array_column($result, 'tanggal');
    }
    
    /**
     * Get status options (new values only)
     * 
     * @param bool $include_legacy
     * @return array
     */
    public function get_status_options($include_legacy = false)
    {
        $options = [
            'kerja'         => 'Kerja',
            'sakit'         => 'Sakit',
            'izin'          => 'Izin',
            'alpha'         => 'Alpha',
            'libur_massal'  => 'Libur Massal'
        ];
        
        if ($include_legacy) {
            $options['libur_wajib'] = 'Libur Wajib (Legacy)';
            $options['libur_tambahan'] = 'Libur Tambahan (Legacy)';
        }
        
        return $options;
    }
    
    /**
     * Get status badge class
     * 
     * @param string $status
     * @return string
     */
    public function get_status_badge($status)
    {
        return $this->status_badges[$status] ?? 'secondary';
    }
    
    /**
     * Get status label
     * 
     * @param string $status
     * @return string
     */
    public function get_status_label($status)
    {
        return $this->status_labels[$status] ?? ucfirst($status);
    }
    
    /**
     * Generate kode kehadiran
     * 
     * @param string $tanggal
     * @return string
     */
    public function generate_kode($tanggal)
    {
        $date = date('Ymd', strtotime($tanggal));
        
        // Count existing for that date
        $this->db->where('tanggal', $tanggal);
        $count = $this->db->count_all_results($this->table);
        
        return 'KH' . $date . str_pad($count + 1, 4, '0', STR_PAD_LEFT);
    }
    
    /**
     * Get dropdown lapak aktif
     * 
     * @return array
     */
    public function get_lapak_dropdown()
    {
        $this->db->select('id, kode_lapak, nama_lapak');
        $this->db->from('lapak');
        $this->db->where('is_active', 1);
        $this->db->order_by('nama_lapak', 'ASC');
        
        return $this->db->get()->result();
    }
    
    /**
     * Get dropdown karyawan aktif
     * 
     * @param int $divisi_id Optional
     * @return array
     */
    public function get_karyawan_dropdown($divisi_id = null)
    {
        $this->db->select('id, nik, nama_lengkap, status_karyawan');
        $this->db->from('karyawan');
        $this->db->where('status', 'aktif');
        
        if ($divisi_id) {
            $this->db->where('divisi_id', $divisi_id);
        }
        
        $this->db->order_by('nama_lengkap', 'ASC');
        
        return $this->db->get()->result();
    }
    
    /**
     * Get dropdown divisi aktif
     * 
     * @return array
     */
    public function get_divisi_dropdown()
    {
        $this->db->select('id, kode_divisi, nama_divisi');
        $this->db->from('divisi');
        $this->db->where('is_active', 1);
        $this->db->order_by('nama_divisi', 'ASC');
        
        return $this->db->get()->result();
    }
    
    // ==========================================
    // SECTION 11: VALIDATION
    // ==========================================
    
    /**
     * Validate kehadiran data (NEW SYSTEM)
     * 
     * @param array $data
     * @param int $id ID untuk update (optional)
     * @return array Array of errors, empty jika valid
     */
    public function validate($data, $id = null)
    {
        $errors = [];
        
        // Required fields
        if (empty($data['karyawan_id'])) {
            $errors['karyawan_id'] = 'Karyawan harus dipilih';
        }
        
        if (empty($data['tanggal'])) {
            $errors['tanggal'] = 'Tanggal harus diisi';
        } else {
            // Validate date format
            $date = date_create_from_format('Y-m-d', $data['tanggal']);
            if (!$date) {
                $errors['tanggal'] = 'Format tanggal tidak valid (YYYY-MM-DD)';
            } else {
                // No future dates
                if (strtotime($data['tanggal']) > strtotime('today')) {
                    $errors['tanggal'] = 'Tanggal tidak boleh di masa depan';
                }
            }
        }
        
        if (empty($data['status'])) {
            $errors['status'] = 'Status harus dipilih';
        } else {
            // Normalize dulu sebelum validasi
            $normalized_status = $this->_normalize_status($data['status']);
            if (!in_array($normalized_status, $this->valid_status)) {
                $errors['status'] = 'Status tidak valid. Status yang diizinkan: ' . implode(', ', $this->valid_status);
            }
        }
        
        // Lapak validation for 'kerja' status
        if (!empty($data['status']) && $data['status'] === 'kerja') {
            if (empty($data['lapak_id'])) {
                // Cek apakah karyawan ini wajib punya lapak
                if (!empty($data['karyawan_id'])) {
                    $requires_lapak = $this->karyawan_requires_lapak($data['karyawan_id']);
                    
                    if ($requires_lapak) {
                        // Try to get default lapak
                        $lapak = $this->get_lapak_aktif_karyawan($data['karyawan_id']);
                        if (!$lapak) {
                            $errors['lapak_id'] = 'Karyawan belum memiliki penugasan lapak aktif';
                        }
                    }
                    // Karyawan magang boleh tidak punya lapak
                }
            }
        }
        
        // Check duplicate
        if (!empty($data['karyawan_id']) && !empty($data['tanggal'])) {
            if ($this->exists($data['karyawan_id'], $data['tanggal'], $id)) {
                $errors['tanggal'] = 'Kehadiran untuk tanggal ini sudah ada';
            }
        }
        
        // Validate omset (harus >= 0)
        if (isset($data['omset_harian']) && $data['omset_harian'] < 0) {
            $errors['omset_harian'] = 'Omset tidak boleh negatif';
        }
        
        // Validate target_penjualan (harus >= 0)
        if (isset($data['target_penjualan']) && $data['target_penjualan'] < 0) {
            $errors['target_penjualan'] = 'Target penjualan tidak boleh negatif';
        }
        
        // Warn if omset > 0 but status != kerja
        if (!empty($data['status']) && $data['status'] !== 'kerja') {
            if (!empty($data['omset_harian']) && $data['omset_harian'] > 0) {
                // Tidak error, tapi akan di-reset otomatis
                log_message('info', 'Kehadiran: omset akan di-reset karena status bukan kerja');
            }
        }
        
        return $errors;
    }
    
    // ==========================================
    // SECTION 12: SYNC WITH OMSET_LAPAK
    // ==========================================
    
    /**
     * Manual sync ke omset_lapak (jika trigger tidak jalan)
     * 
     * @param string $tanggal Optional, null = sync semua
     * @return bool
     */
    public function sync_to_omset_lapak($tanggal = null)
    {
        $sql = "INSERT INTO omset_lapak (lapak_id, tanggal, karyawan_id, omset_harian, jumlah_porsi, created_at)
                SELECT 
                    lapak_id,
                    tanggal,
                    karyawan_id,
                    omset_harian,
                    target_penjualan,
                    NOW()
                FROM {$this->table}
                WHERE lapak_id IS NOT NULL
                AND status = 'kerja'";
        
        $params = [];
        
        if ($tanggal) {
            $sql .= " AND tanggal = ?";
            $params[] = $tanggal;
        }
        
        $sql .= " ON DUPLICATE KEY UPDATE
                    karyawan_id = VALUES(karyawan_id),
                    omset_harian = VALUES(omset_harian),
                    jumlah_porsi = VALUES(jumlah_porsi),
                    updated_at = NOW()";
        
        return $this->db->query($sql, $params);
    }
    
    // ==========================================
    // SECTION 13: PERFORMA KARYAWAN LAPAK
    // ==========================================
    
    /**
     * Get performa karyawan per lapak (menggunakan view)
     * 
     * @param array $filters
     * @return array
     */
    public function get_performa_karyawan_lapak($filters = [])
    {
        $this->db->from('v_performa_karyawan_lapak');
        
        if (!empty($filters['karyawan_id'])) {
            $this->db->where('karyawan_id', $filters['karyawan_id']);
        }
        if (!empty($filters['lapak_id'])) {
            $this->db->where('lapak_id', $filters['lapak_id']);
        }
        if (!empty($filters['bulan'])) {
            $this->db->where('bulan', $filters['bulan']);
        }
        if (!empty($filters['tahun'])) {
            $this->db->where('tahun', $filters['tahun']);
        }
        
        $this->db->order_by('total_omset', 'DESC');
        
        return $this->db->get()->result();
    }
    
    /**
     * Get ranking karyawan by omset
     * 
     * @param int $bulan
     * @param int $tahun
     * @param int $limit
     * @return array
     */
    public function get_ranking_karyawan($bulan, $tahun, $limit = 10)
    {
        return $this->get_top_performers($bulan, $tahun, $limit);
    }
    
    // ==========================================
    // SECTION 14: LEGACY COMPATIBILITY
    // ==========================================
    
    /**
     * Get all kehadiran (legacy method)
     * Alias for get_all with specific filters
     */
    public function get_all_kehadiran($bulan = null, $tahun = null, $karyawan_id = null, $status = null, $tanggal = null, $lapak_id = null)
    {
        $filters = [
            'bulan' => $bulan,
            'tahun' => $tahun,
            'karyawan_id' => $karyawan_id,
            'status' => $status,
            'tanggal' => $tanggal,
            'lapak_id' => $lapak_id,
            'karyawan_aktif' => true
        ];
        
        // Remove null values
        $filters = array_filter($filters, function($v) {
            return $v !== null;
        });
        
        return $this->get_all($filters);
    }
    
    /**
     * Check exists (legacy method)
     * Alias for exists()
     */
    public function check_exists($karyawan_id, $tanggal)
    {
        return $this->exists($karyawan_id, $tanggal);
    }
    
    /**
     * Get existing (legacy method)
     * Alias for get_by_karyawan_tanggal()
     */
    public function get_existing($karyawan_id, $tanggal)
    {
        return $this->get_by_karyawan_tanggal($karyawan_id, $tanggal);
    }

    /**
     * Get kehadiran by karyawan untuk periode tertentu
     * Alias untuk get_kehadiran_bulanan
     * 
     * @param int $karyawan_id
     * @param int $bulan
     * @param int $tahun
     * @return array
     */
    public function get_by_karyawan($karyawan_id, $bulan = null, $tahun = null)
    {
        // Jika bulan/tahun tidak diisi, gunakan bulan/tahun sekarang
        if ($bulan === null) {
            $bulan = date('n');
        }
        if ($tahun === null) {
            $tahun = date('Y');
        }
        
        return $this->get_kehadiran_bulanan($karyawan_id, $bulan, $tahun);
    }
    
    /**
     * Migrate legacy status values in database
     * Run this once to clean up old data
     * 
     * @return array ['updated' => int, 'errors' => array]
     */
    public function migrate_legacy_status()
    {
        $result = ['updated' => 0, 'errors' => []];
        
        $this->db->trans_begin();
        
        try {
            // Update libur_wajib to libur_massal
            $this->db->where('status', 'libur_wajib');
            $this->db->update($this->table, [
                'status' => 'libur_massal',
                'is_libur_massal' => 1
            ]);
            $result['updated'] += $this->db->affected_rows();
            
            // Update libur_tambahan to izin
            $this->db->where('status', 'libur_tambahan');
            $this->db->update($this->table, [
                'status' => 'izin'
            ]);
            $result['updated'] += $this->db->affected_rows();
            
            $this->db->trans_commit();
        } catch (Exception $e) {
            $this->db->trans_rollback();
            $result['errors'][] = $e->getMessage();
        }
        
        return $result;
    }
}