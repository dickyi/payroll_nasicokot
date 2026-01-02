<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Uang_bersih_alat_model
 * 
 * Model untuk manajemen tabel uang_bersih_alat_lapak
 * Mengelola uang bersih alat per karyawan per lapak per bulan
 * 
 * @package     Payroll Nasi Cokot
 * @author      Administrator
 * @version     1.1 (Fixed duplicate validation)
 * @since       2025
 * 
 * TABEL: uang_bersih_alat_lapak
 * - id (PK)
 * - lapak_id (FK -> lapak.id)
 * - karyawan_id (FK -> karyawan.id)
 * - bulan (TINYINT 1-12)
 * - tahun (YEAR)
 * - jumlah (DECIMAL) - nominal uang bersih alat
 * - keterangan (TEXT, nullable)
 * - created_by (FK -> users.id)
 * - created_at, updated_at
 * 
 * UNIQUE KEY: (lapak_id, karyawan_id, bulan, tahun)
 * 
 * CATATAN v1.1:
 * - Ditambahkan validasi: 1 karyawan hanya boleh dapat uang bersih alat 1x per bulan
 * - Method baru: is_exists_by_karyawan() untuk cek duplikat per karyawan per bulan
 */
class Uang_bersih_alat_model extends CI_Model {
    
    private $table = 'uang_bersih_alat_lapak';
    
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
     * Get all uang bersih alat dengan filter
     * 
     * @param array $filter Filter options
     * @return array
     */
    public function get_all($filter = []) {
        
        $this->db->select('
            uba.*,
            l.kode_lapak,
            l.nama_lapak,
            l.jenis_lokasi,
            k.nik,
            k.nama_lengkap,
            k.status_karyawan,
            d.nama_divisi,
            u.nama_lengkap as created_by_name
        ');
        $this->db->from($this->table . ' uba');
        $this->db->join('lapak l', 'l.id = uba.lapak_id', 'left');
        $this->db->join('karyawan k', 'k.id = uba.karyawan_id', 'left');
        $this->db->join('divisi d', 'd.id = k.divisi_id', 'left');
        $this->db->join('users u', 'u.id = uba.created_by', 'left');
        
        // Filter by lapak
        if (!empty($filter['lapak_id'])) {
            $this->db->where('uba.lapak_id', $filter['lapak_id']);
        }
        
        // Filter by karyawan
        if (!empty($filter['karyawan_id'])) {
            $this->db->where('uba.karyawan_id', $filter['karyawan_id']);
        }
        
        // Filter by bulan
        if (!empty($filter['bulan'])) {
            $this->db->where('uba.bulan', $filter['bulan']);
        }
        
        // Filter by tahun
        if (!empty($filter['tahun'])) {
            $this->db->where('uba.tahun', $filter['tahun']);
        }
        
        // Filter by divisi
        if (!empty($filter['divisi_id'])) {
            $this->db->where('k.divisi_id', $filter['divisi_id']);
        }
        
        // Filter karyawan aktif saja
        if (!empty($filter['aktif_only'])) {
            $this->db->where('k.status', 'aktif');
        }
        
        // Filter lapak aktif saja
        if (!empty($filter['lapak_aktif_only'])) {
            $this->db->where('l.is_active', 1);
        }
        
        // Search
        if (!empty($filter['search'])) {
            $this->db->group_start();
            $this->db->like('k.nama_lengkap', $filter['search']);
            $this->db->or_like('k.nik', $filter['search']);
            $this->db->or_like('l.nama_lapak', $filter['search']);
            $this->db->or_like('l.kode_lapak', $filter['search']);
            $this->db->group_end();
        }
        
        // Sorting
        $order_by = $filter['order_by'] ?? 'l.nama_lapak';
        $order = $filter['order'] ?? 'ASC';
        $this->db->order_by($order_by, $order);
        $this->db->order_by('k.nama_lengkap', 'ASC');
        
        return $this->db->get()->result();
    }
    
    /**
     * Get uang bersih alat by ID
     * 
     * @param int $id
     * @return object|null
     */
    public function get_by_id($id) {
        
        $this->db->select('
            uba.*,
            l.kode_lapak,
            l.nama_lapak,
            l.jenis_lokasi,
            l.alamat as alamat_lapak,
            k.nik,
            k.nama_lengkap,
            k.status_karyawan,
            k.no_hp,
            d.nama_divisi,
            d.kode_divisi,
            u.nama_lengkap as created_by_name
        ');
        $this->db->from($this->table . ' uba');
        $this->db->join('lapak l', 'l.id = uba.lapak_id', 'left');
        $this->db->join('karyawan k', 'k.id = uba.karyawan_id', 'left');
        $this->db->join('divisi d', 'd.id = k.divisi_id', 'left');
        $this->db->join('users u', 'u.id = uba.created_by', 'left');
        $this->db->where('uba.id', $id);
        
        return $this->db->get()->row();
    }
    
    /**
     * Get by lapak, karyawan, dan periode
     * 
     * @param int $lapak_id
     * @param int $karyawan_id
     * @param int $bulan
     * @param int $tahun
     * @return object|null
     */
    public function get_by_key($lapak_id, $karyawan_id, $bulan, $tahun) {
        
        $this->db->where('lapak_id', $lapak_id);
        $this->db->where('karyawan_id', $karyawan_id);
        $this->db->where('bulan', $bulan);
        $this->db->where('tahun', $tahun);
        
        return $this->db->get($this->table)->row();
    }
    
    /**
     * Insert uang bersih alat
     * 
     * @param array $data
     * @return int|bool Insert ID atau false
     */
    public function insert($data) {
        
        // Set default
        if (empty($data['created_by'])) {
            $data['created_by'] = $this->session->userdata('user_id');
        }
        
        $data['created_at'] = date('Y-m-d H:i:s');
        $data['updated_at'] = date('Y-m-d H:i:s');
        
        if ($this->db->insert($this->table, $data)) {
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
    public function update($id, $data) {
        
        $data['updated_at'] = date('Y-m-d H:i:s');
        
        $this->db->where('id', $id);
        return $this->db->update($this->table, $data);
    }
    
    /**
     * Delete uang bersih alat
     * 
     * @param int $id
     * @return bool
     */
    public function delete($id) {
        
        $this->db->where('id', $id);
        return $this->db->delete($this->table);
    }
    
    /**
     * Get or create - upsert pattern
     * 
     * @param int $lapak_id
     * @param int $karyawan_id
     * @param int $bulan
     * @param int $tahun
     * @param float $jumlah
     * @return object
     */
    public function get_or_create($lapak_id, $karyawan_id, $bulan, $tahun, $jumlah = 0) {
        
        $existing = $this->get_by_key($lapak_id, $karyawan_id, $bulan, $tahun);
        
        if ($existing) {
            return $existing;
        }
        
        $data = [
            'lapak_id' => $lapak_id,
            'karyawan_id' => $karyawan_id,
            'bulan' => $bulan,
            'tahun' => $tahun,
            'jumlah' => $jumlah
        ];
        
        $id = $this->insert($data);
        
        return $this->get_by_id($id);
    }
    
    /**
     * Set jumlah (insert or update)
     * 
     * @param int $lapak_id
     * @param int $karyawan_id
     * @param int $bulan
     * @param int $tahun
     * @param float $jumlah
     * @param string $keterangan
     * @return bool
     */
    public function set_jumlah($lapak_id, $karyawan_id, $bulan, $tahun, $jumlah, $keterangan = null) {
        
        $existing = $this->get_by_key($lapak_id, $karyawan_id, $bulan, $tahun);
        
        $data = [
            'lapak_id' => $lapak_id,
            'karyawan_id' => $karyawan_id,
            'bulan' => $bulan,
            'tahun' => $tahun,
            'jumlah' => $jumlah,
            'keterangan' => $keterangan
        ];
        
        if ($existing) {
            return $this->update($existing->id, $data);
        } else {
            return $this->insert($data) ? true : false;
        }
    }
    
    // ==========================================
    // SECTION 2: QUERY BY KARYAWAN
    // ==========================================
    
    /**
     * Get semua uang bersih alat untuk karyawan dalam periode
     * 
     * @param int $karyawan_id
     * @param int $bulan
     * @param int $tahun
     * @return array
     */
    public function get_by_karyawan($karyawan_id, $bulan, $tahun) {
        
        return $this->get_all([
            'karyawan_id' => $karyawan_id,
            'bulan' => $bulan,
            'tahun' => $tahun
        ]);
    }
    
    /**
     * Get total uang bersih alat karyawan dalam periode
     * 
     * @param int $karyawan_id
     * @param int $bulan
     * @param int $tahun
     * @return float
     */
    public function get_total_karyawan($karyawan_id, $bulan, $tahun) {
        
        $this->db->select('COALESCE(SUM(jumlah), 0) as total');
        $this->db->where('karyawan_id', $karyawan_id);
        $this->db->where('bulan', $bulan);
        $this->db->where('tahun', $tahun);
        
        $result = $this->db->get($this->table)->row();
        
        return $result ? (float) $result->total : 0;
    }
    
    /**
     * Get rekap tahunan karyawan
     * 
     * @param int $karyawan_id
     * @param int $tahun
     * @return array
     */
    public function get_rekap_tahunan_karyawan($karyawan_id, $tahun) {
        
        $this->db->select('
            bulan,
            SUM(jumlah) as total_bulan,
            COUNT(DISTINCT lapak_id) as jumlah_lapak
        ');
        $this->db->where('karyawan_id', $karyawan_id);
        $this->db->where('tahun', $tahun);
        $this->db->group_by('bulan');
        $this->db->order_by('bulan', 'ASC');
        
        return $this->db->get($this->table)->result();
    }
    
    /**
     * Get total tahunan karyawan
     * 
     * @param int $karyawan_id
     * @param int $tahun
     * @return float
     */
    public function get_total_tahunan_karyawan($karyawan_id, $tahun) {
        
        $this->db->select('COALESCE(SUM(jumlah), 0) as total');
        $this->db->where('karyawan_id', $karyawan_id);
        $this->db->where('tahun', $tahun);
        
        $result = $this->db->get($this->table)->row();
        
        return $result ? (float) $result->total : 0;
    }
    
    /**
     * Get riwayat uang bersih alat karyawan
     * 
     * @param int $karyawan_id
     * @param int $limit
     * @return array
     */
    public function get_riwayat_karyawan($karyawan_id, $limit = 12) {
        
        $this->db->select('
            uba.*,
            l.kode_lapak,
            l.nama_lapak
        ');
        $this->db->from($this->table . ' uba');
        $this->db->join('lapak l', 'l.id = uba.lapak_id', 'left');
        $this->db->where('uba.karyawan_id', $karyawan_id);
        $this->db->order_by('uba.tahun', 'DESC');
        $this->db->order_by('uba.bulan', 'DESC');
        $this->db->order_by('l.nama_lapak', 'ASC');
        $this->db->limit($limit);
        
        return $this->db->get()->result();
    }
    
    // ==========================================
    // SECTION 3: QUERY BY LAPAK
    // ==========================================
    
    /**
     * Get semua uang bersih alat untuk lapak dalam periode
     * 
     * @param int $lapak_id
     * @param int $bulan
     * @param int $tahun
     * @return array
     */
    public function get_by_lapak($lapak_id, $bulan, $tahun) {
        
        return $this->get_all([
            'lapak_id' => $lapak_id,
            'bulan' => $bulan,
            'tahun' => $tahun
        ]);
    }
    
    /**
     * Get total uang bersih alat lapak dalam periode
     * 
     * @param int $lapak_id
     * @param int $bulan
     * @param int $tahun
     * @return float
     */
    public function get_total_lapak($lapak_id, $bulan, $tahun) {
        
        $this->db->select('COALESCE(SUM(jumlah), 0) as total');
        $this->db->where('lapak_id', $lapak_id);
        $this->db->where('bulan', $bulan);
        $this->db->where('tahun', $tahun);
        
        $result = $this->db->get($this->table)->row();
        
        return $result ? (float) $result->total : 0;
    }
    
    /**
     * Get rekap tahunan lapak
     * 
     * @param int $lapak_id
     * @param int $tahun
     * @return array
     */
    public function get_rekap_tahunan_lapak($lapak_id, $tahun) {
        
        $this->db->select('
            bulan,
            SUM(jumlah) as total_bulan,
            COUNT(DISTINCT karyawan_id) as jumlah_karyawan
        ');
        $this->db->where('lapak_id', $lapak_id);
        $this->db->where('tahun', $tahun);
        $this->db->group_by('bulan');
        $this->db->order_by('bulan', 'ASC');
        
        return $this->db->get($this->table)->result();
    }
    
    /**
     * Get karyawan yang mendapat uang bersih alat di lapak
     * 
     * @param int $lapak_id
     * @param int $bulan
     * @param int $tahun
     * @return array
     */
    public function get_karyawan_by_lapak($lapak_id, $bulan, $tahun) {
        
        $this->db->select('
            uba.*,
            k.nik,
            k.nama_lengkap,
            k.status_karyawan,
            d.nama_divisi
        ');
        $this->db->from($this->table . ' uba');
        $this->db->join('karyawan k', 'k.id = uba.karyawan_id');
        $this->db->join('divisi d', 'd.id = k.divisi_id', 'left');
        $this->db->where('uba.lapak_id', $lapak_id);
        $this->db->where('uba.bulan', $bulan);
        $this->db->where('uba.tahun', $tahun);
        $this->db->where('k.status', 'aktif');
        $this->db->order_by('k.nama_lengkap', 'ASC');
        
        return $this->db->get()->result();
    }
    
    // ==========================================
    // SECTION 4: QUERY BY PERIODE
    // ==========================================
    
    /**
     * Get semua uang bersih alat untuk periode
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
     * Get rekap per lapak untuk periode
     * 
     * @param int $bulan
     * @param int $tahun
     * @return array
     */
    public function get_rekap_per_lapak($bulan, $tahun) {
        
        $this->db->select('
            l.id as lapak_id,
            l.kode_lapak,
            l.nama_lapak,
            l.jenis_lokasi,
            COUNT(DISTINCT uba.karyawan_id) as jumlah_karyawan,
            SUM(uba.jumlah) as total_jumlah,
            AVG(uba.jumlah) as rata_rata
        ');
        $this->db->from($this->table . ' uba');
        $this->db->join('lapak l', 'l.id = uba.lapak_id');
        $this->db->where('uba.bulan', $bulan);
        $this->db->where('uba.tahun', $tahun);
        $this->db->group_by('uba.lapak_id');
        $this->db->order_by('l.nama_lapak', 'ASC');
        
        return $this->db->get()->result();
    }
    
    /**
     * Get rekap per karyawan untuk periode
     * 
     * @param int $bulan
     * @param int $tahun
     * @return array
     */
    public function get_rekap_per_karyawan($bulan, $tahun) {
        
        $this->db->select('
            k.id as karyawan_id,
            k.nik,
            k.nama_lengkap,
            d.nama_divisi,
            COUNT(DISTINCT uba.lapak_id) as jumlah_lapak,
            SUM(uba.jumlah) as total_jumlah
        ');
        $this->db->from($this->table . ' uba');
        $this->db->join('karyawan k', 'k.id = uba.karyawan_id');
        $this->db->join('divisi d', 'd.id = k.divisi_id', 'left');
        $this->db->where('uba.bulan', $bulan);
        $this->db->where('uba.tahun', $tahun);
        $this->db->where('k.status', 'aktif');
        $this->db->group_by('uba.karyawan_id');
        $this->db->order_by('k.nama_lengkap', 'ASC');
        
        return $this->db->get()->result();
    }
    
    /**
     * Get total untuk periode
     * 
     * @param int $bulan
     * @param int $tahun
     * @return float
     */
    public function get_total_periode($bulan, $tahun) {
        
        $this->db->select('COALESCE(SUM(jumlah), 0) as total');
        $this->db->where('bulan', $bulan);
        $this->db->where('tahun', $tahun);
        
        $result = $this->db->get($this->table)->row();
        
        return $result ? (float) $result->total : 0;
    }
    
    // ==========================================
    // SECTION 5: STATISTICS
    // ==========================================
    
    /**
     * Get statistik uang bersih alat untuk periode
     * 
     * @param int $bulan
     * @param int $tahun
     * @return object
     */
    public function get_statistics($bulan, $tahun) {
        
        $stats = new stdClass();
        
        // Total records
        $this->db->where('bulan', $bulan);
        $this->db->where('tahun', $tahun);
        $stats->total_records = $this->db->count_all_results($this->table);
        
        // Aggregate
        $this->db->select('
            COUNT(DISTINCT karyawan_id) as jumlah_karyawan,
            COUNT(DISTINCT lapak_id) as jumlah_lapak,
            COALESCE(SUM(jumlah), 0) as total_jumlah,
            COALESCE(AVG(jumlah), 0) as rata_rata,
            COALESCE(MIN(jumlah), 0) as min_jumlah,
            COALESCE(MAX(jumlah), 0) as max_jumlah
        ');
        $this->db->where('bulan', $bulan);
        $this->db->where('tahun', $tahun);
        $aggregate = $this->db->get($this->table)->row();
        
        $stats->jumlah_karyawan = (int) ($aggregate->jumlah_karyawan ?? 0);
        $stats->jumlah_lapak = (int) ($aggregate->jumlah_lapak ?? 0);
        $stats->total_jumlah = (float) ($aggregate->total_jumlah ?? 0);
        $stats->rata_rata = round($aggregate->rata_rata ?? 0, 0);
        $stats->min_jumlah = (float) ($aggregate->min_jumlah ?? 0);
        $stats->max_jumlah = (float) ($aggregate->max_jumlah ?? 0);
        
        // Per jenis lokasi
        $this->db->select('
            l.jenis_lokasi,
            COUNT(DISTINCT uba.karyawan_id) as jumlah_karyawan,
            SUM(uba.jumlah) as total_jumlah
        ');
        $this->db->from($this->table . ' uba');
        $this->db->join('lapak l', 'l.id = uba.lapak_id');
        $this->db->where('uba.bulan', $bulan);
        $this->db->where('uba.tahun', $tahun);
        $this->db->group_by('l.jenis_lokasi');
        $stats->per_jenis_lokasi = $this->db->get()->result();
        
        return $stats;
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
            COUNT(DISTINCT karyawan_id) as jumlah_karyawan,
            COUNT(DISTINCT lapak_id) as jumlah_lapak,
            SUM(jumlah) as total_jumlah
        ');
        $this->db->where('tahun', $tahun);
        $this->db->group_by('bulan');
        $this->db->order_by('bulan', 'ASC');
        
        return $this->db->get($this->table)->result();
    }
    
    /**
     * Get top karyawan dengan uang bersih alat terbanyak
     * 
     * @param int $bulan
     * @param int $tahun
     * @param int $limit
     * @return array
     */
    public function get_top_karyawan($bulan, $tahun, $limit = 10) {
        
        $this->db->select('
            k.id as karyawan_id,
            k.nik,
            k.nama_lengkap,
            d.nama_divisi,
            COUNT(DISTINCT uba.lapak_id) as jumlah_lapak,
            SUM(uba.jumlah) as total_jumlah
        ');
        $this->db->from($this->table . ' uba');
        $this->db->join('karyawan k', 'k.id = uba.karyawan_id');
        $this->db->join('divisi d', 'd.id = k.divisi_id', 'left');
        $this->db->where('uba.bulan', $bulan);
        $this->db->where('uba.tahun', $tahun);
        $this->db->group_by('uba.karyawan_id');
        $this->db->order_by('total_jumlah', 'DESC');
        $this->db->limit($limit);
        
        return $this->db->get()->result();
    }
    
    /**
     * Get top lapak dengan uang bersih alat terbanyak
     * 
     * @param int $bulan
     * @param int $tahun
     * @param int $limit
     * @return array
     */
    public function get_top_lapak($bulan, $tahun, $limit = 10) {
        
        $this->db->select('
            l.id as lapak_id,
            l.kode_lapak,
            l.nama_lapak,
            l.jenis_lokasi,
            COUNT(DISTINCT uba.karyawan_id) as jumlah_karyawan,
            SUM(uba.jumlah) as total_jumlah
        ');
        $this->db->from($this->table . ' uba');
        $this->db->join('lapak l', 'l.id = uba.lapak_id');
        $this->db->where('uba.bulan', $bulan);
        $this->db->where('uba.tahun', $tahun);
        $this->db->group_by('uba.lapak_id');
        $this->db->order_by('total_jumlah', 'DESC');
        $this->db->limit($limit);
        
        return $this->db->get()->result();
    }
    
    // ==========================================
    // SECTION 6: VALIDATION (UPDATED v1.1)
    // ==========================================
    
    /**
     * Check apakah record sudah ada (per lapak + karyawan + bulan + tahun)
     * 
     * @param int $lapak_id
     * @param int $karyawan_id
     * @param int $bulan
     * @param int $tahun
     * @param int $exclude_id ID yang dikecualikan
     * @return bool
     */
    public function is_exists($lapak_id, $karyawan_id, $bulan, $tahun, $exclude_id = null) {
        
        $this->db->where('lapak_id', $lapak_id);
        $this->db->where('karyawan_id', $karyawan_id);
        $this->db->where('bulan', $bulan);
        $this->db->where('tahun', $tahun);
        
        if ($exclude_id) {
            $this->db->where('id !=', $exclude_id);
        }
        
        return $this->db->count_all_results($this->table) > 0;
    }
    
    /**
     * NEW v1.1: Check apakah karyawan sudah punya uang bersih alat di bulan ini (ANY lapak)
     * Untuk mencegah 1 karyawan dapat uang bersih alat lebih dari 1x per bulan
     * 
     * @param int $karyawan_id
     * @param int $bulan
     * @param int $tahun
     * @param int $exclude_id ID yang dikecualikan (untuk edit)
     * @return bool TRUE jika sudah ada, FALSE jika belum
     */
    public function is_exists_by_karyawan($karyawan_id, $bulan, $tahun, $exclude_id = null) {
        
        $this->db->where('karyawan_id', $karyawan_id);
        $this->db->where('bulan', $bulan);
        $this->db->where('tahun', $tahun);
        
        if ($exclude_id) {
            $this->db->where('id !=', $exclude_id);
        }
        
        return $this->db->count_all_results($this->table) > 0;
    }
    
    /**
     * NEW v1.1: Get existing uang bersih alat karyawan di bulan tertentu
     * Berguna untuk menampilkan info data yang sudah ada
     * 
     * @param int $karyawan_id
     * @param int $bulan
     * @param int $tahun
     * @return object|null
     */
    public function get_existing_by_karyawan($karyawan_id, $bulan, $tahun) {
        
        $this->db->select('uba.*, l.kode_lapak, l.nama_lapak');
        $this->db->from($this->table . ' uba');
        $this->db->join('lapak l', 'l.id = uba.lapak_id', 'left');
        $this->db->where('uba.karyawan_id', $karyawan_id);
        $this->db->where('uba.bulan', $bulan);
        $this->db->where('uba.tahun', $tahun);
        
        return $this->db->get()->row();
    }
    
    /**
     * Validate karyawan ditugaskan di lapak
     * 
     * @param int $lapak_id
     * @param int $karyawan_id
     * @return bool
     */
    public function is_karyawan_in_lapak($lapak_id, $karyawan_id) {
        
        // Check dari penugasan_lapak
        $this->db->where('lapak_id', $lapak_id);
        $this->db->where('karyawan_id', $karyawan_id);
        $this->db->where('status', 'aktif');
        
        return $this->db->count_all_results('penugasan_lapak') > 0;
    }
    
    /**
     * Validate karyawan pernah kerja di lapak pada periode
     * 
     * @param int $lapak_id
     * @param int $karyawan_id
     * @param int $bulan
     * @param int $tahun
     * @return bool
     */
    public function has_kehadiran_at_lapak($lapak_id, $karyawan_id, $bulan, $tahun) {
        
        $this->db->where('lapak_id', $lapak_id);
        $this->db->where('karyawan_id', $karyawan_id);
        $this->db->where('MONTH(tanggal)', $bulan);
        $this->db->where('YEAR(tanggal)', $tahun);
        
        return $this->db->count_all_results('kehadiran') > 0;
    }
    
    // ==========================================
    // SECTION 7: BULK OPERATIONS
    // ==========================================
    
    /**
     * Insert batch
     * 
     * @param array $data Array of records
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
            // Validasi required fields
            if (empty($row['lapak_id']) || empty($row['karyawan_id']) || 
                empty($row['bulan']) || empty($row['tahun'])) {
                $results['errors'][] = "Row {$index}: Data tidak lengkap";
                $results['failed']++;
                continue;
            }
            
            // Check duplicate - UPDATED: cek per karyawan per bulan
            if ($this->is_exists_by_karyawan($row['karyawan_id'], $row['bulan'], $row['tahun'])) {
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
     * Update batch jumlah untuk periode
     * 
     * @param int $bulan
     * @param int $tahun
     * @param float $jumlah Jumlah baru untuk semua
     * @return int Affected rows
     */
    public function update_batch_jumlah($bulan, $tahun, $jumlah) {
        
        $this->db->set('jumlah', $jumlah);
        $this->db->set('updated_at', date('Y-m-d H:i:s'));
        $this->db->where('bulan', $bulan);
        $this->db->where('tahun', $tahun);
        $this->db->update($this->table);
        
        return $this->db->affected_rows();
    }
    
    /**
     * Delete by periode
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
     * Delete by lapak
     * 
     * @param int $lapak_id
     * @return int Deleted rows
     */
    public function delete_by_lapak($lapak_id) {
        
        $this->db->where('lapak_id', $lapak_id);
        $this->db->delete($this->table);
        
        return $this->db->affected_rows();
    }
    
    /**
     * Delete by karyawan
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
     * Copy dari periode sebelumnya - UPDATED v1.1
     * Sekarang mengecek per karyawan, bukan per lapak+karyawan
     * 
     * @param int $bulan_dari
     * @param int $tahun_dari
     * @param int $bulan_ke
     * @param int $tahun_ke
     * @param bool $overwrite
     * @return array Results
     */
    public function copy_from_periode($bulan_dari, $tahun_dari, $bulan_ke, $tahun_ke, $overwrite = false) {
        
        $results = [
            'copied' => 0,
            'skipped' => 0,
            'errors' => []
        ];
        
        // Get source data
        $source = $this->get_by_periode($bulan_dari, $tahun_dari);
        
        // Track karyawan yang sudah di-copy untuk menghindari duplikat
        $copied_karyawan = [];
        
        foreach ($source as $row) {
            // Skip jika karyawan sudah pernah di-copy dalam batch ini
            if (in_array($row->karyawan_id, $copied_karyawan)) {
                $results['skipped']++;
                continue;
            }
            
            // Check existing per karyawan
            $existing = $this->get_existing_by_karyawan($row->karyawan_id, $bulan_ke, $tahun_ke);
            
            if ($existing && !$overwrite) {
                $results['skipped']++;
                continue;
            }
            
            $data = [
                'lapak_id' => $row->lapak_id,
                'karyawan_id' => $row->karyawan_id,
                'bulan' => $bulan_ke,
                'tahun' => $tahun_ke,
                'jumlah' => $row->jumlah,
                'keterangan' => 'Copied from ' . $bulan_dari . '/' . $tahun_dari
            ];
            
            if ($existing) {
                $this->update($existing->id, $data);
            } else {
                $this->insert($data);
            }
            
            $copied_karyawan[] = $row->karyawan_id;
            $results['copied']++;
        }
        
        return $results;
    }
    
    /**
     * Generate untuk semua karyawan di lapak dengan jumlah default - UPDATED v1.1
     * Sekarang skip karyawan yang sudah punya uang bersih alat di bulan tersebut
     * 
     * @param int $lapak_id
     * @param int $bulan
     * @param int $tahun
     * @param float $jumlah_default
     * @return array Results
     */
    public function generate_for_lapak($lapak_id, $bulan, $tahun, $jumlah_default = 0) {
        
        $results = [
            'generated' => 0,
            'skipped' => 0
        ];
        
        // Get karyawan yang ditugaskan di lapak
        $this->db->select('karyawan_id');
        $this->db->where('lapak_id', $lapak_id);
        $this->db->where('status', 'aktif');
        $karyawan_list = $this->db->get('penugasan_lapak')->result();
        
        foreach ($karyawan_list as $row) {
            // UPDATED: Cek per karyawan, bukan per lapak+karyawan
            if ($this->is_exists_by_karyawan($row->karyawan_id, $bulan, $tahun)) {
                $results['skipped']++;
                continue;
            }
            
            $this->insert([
                'lapak_id' => $lapak_id,
                'karyawan_id' => $row->karyawan_id,
                'bulan' => $bulan,
                'tahun' => $tahun,
                'jumlah' => $jumlah_default
            ]);
            
            $results['generated']++;
        }
        
        return $results;
    }
    
    // ==========================================
    // SECTION 8: HELPER & DROPDOWN
    // ==========================================
    
    /**
     * Get dropdown lapak untuk periode
     * 
     * @param int $bulan
     * @param int $tahun
     * @return array
     */
    public function get_dropdown_lapak($bulan = null, $tahun = null) {
        
        $this->db->select('DISTINCT(uba.lapak_id), l.kode_lapak, l.nama_lapak');
        $this->db->from($this->table . ' uba');
        $this->db->join('lapak l', 'l.id = uba.lapak_id');
        
        if ($bulan) {
            $this->db->where('uba.bulan', $bulan);
        }
        if ($tahun) {
            $this->db->where('uba.tahun', $tahun);
        }
        
        $this->db->order_by('l.nama_lapak', 'ASC');
        $result = $this->db->get()->result();
        
        $dropdown = [];
        foreach ($result as $row) {
            $dropdown[$row->lapak_id] = $row->kode_lapak . ' - ' . $row->nama_lapak;
        }
        
        return $dropdown;
    }
    
    /**
     * Get dropdown karyawan untuk periode
     * 
     * @param int $bulan
     * @param int $tahun
     * @return array
     */
    public function get_dropdown_karyawan($bulan = null, $tahun = null) {
        
        $this->db->select('DISTINCT(uba.karyawan_id), k.nik, k.nama_lengkap');
        $this->db->from($this->table . ' uba');
        $this->db->join('karyawan k', 'k.id = uba.karyawan_id');
        
        if ($bulan) {
            $this->db->where('uba.bulan', $bulan);
        }
        if ($tahun) {
            $this->db->where('uba.tahun', $tahun);
        }
        
        $this->db->order_by('k.nama_lengkap', 'ASC');
        $result = $this->db->get()->result();
        
        $dropdown = [];
        foreach ($result as $row) {
            $dropdown[$row->karyawan_id] = $row->nik . ' - ' . $row->nama_lengkap;
        }
        
        return $dropdown;
    }
    
    // ==========================================
    // SECTION 9: EXPORT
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
            l.kode_lapak,
            l.nama_lapak,
            l.jenis_lokasi,
            k.nik,
            k.nama_lengkap,
            d.nama_divisi,
            uba.jumlah,
            uba.keterangan
        ');
        $this->db->from($this->table . ' uba');
        $this->db->join('lapak l', 'l.id = uba.lapak_id');
        $this->db->join('karyawan k', 'k.id = uba.karyawan_id');
        $this->db->join('divisi d', 'd.id = k.divisi_id', 'left');
        $this->db->where('uba.bulan', $bulan);
        $this->db->where('uba.tahun', $tahun);
        $this->db->order_by('l.nama_lapak', 'ASC');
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
            SUM(CASE WHEN uba.bulan = 1 THEN uba.jumlah ELSE 0 END) as jan,
            SUM(CASE WHEN uba.bulan = 2 THEN uba.jumlah ELSE 0 END) as feb,
            SUM(CASE WHEN uba.bulan = 3 THEN uba.jumlah ELSE 0 END) as mar,
            SUM(CASE WHEN uba.bulan = 4 THEN uba.jumlah ELSE 0 END) as apr,
            SUM(CASE WHEN uba.bulan = 5 THEN uba.jumlah ELSE 0 END) as mei,
            SUM(CASE WHEN uba.bulan = 6 THEN uba.jumlah ELSE 0 END) as jun,
            SUM(CASE WHEN uba.bulan = 7 THEN uba.jumlah ELSE 0 END) as jul,
            SUM(CASE WHEN uba.bulan = 8 THEN uba.jumlah ELSE 0 END) as agu,
            SUM(CASE WHEN uba.bulan = 9 THEN uba.jumlah ELSE 0 END) as sep,
            SUM(CASE WHEN uba.bulan = 10 THEN uba.jumlah ELSE 0 END) as okt,
            SUM(CASE WHEN uba.bulan = 11 THEN uba.jumlah ELSE 0 END) as nov,
            SUM(CASE WHEN uba.bulan = 12 THEN uba.jumlah ELSE 0 END) as des,
            SUM(uba.jumlah) as total
        ');
        $this->db->from($this->table . ' uba');
        $this->db->join('karyawan k', 'k.id = uba.karyawan_id');
        $this->db->join('divisi d', 'd.id = k.divisi_id', 'left');
        $this->db->where('uba.tahun', $tahun);
        $this->db->group_by('uba.karyawan_id');
        $this->db->order_by('k.nama_lengkap', 'ASC');
        
        return $this->db->get()->result();
    }
}

/* End of file Uang_bersih_alat_model.php */
/* Location: ./application/models/Uang_bersih_alat_model.php */