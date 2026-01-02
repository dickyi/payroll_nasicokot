<?php
// ============================================
// FILE: application/models/Pinjaman_model.php
// Model untuk Manajemen Pinjaman Karyawan
// SIMPLIFIED VERSION - Owner/Admin Input Langsung
// ============================================

defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Pinjaman_model
 * 
 * Model untuk mengelola pinjaman karyawan
 * Flow SEDERHANA (Owner/Admin input langsung):
 * 
 * 1. Owner input pinjaman → status langsung 'aktif' → auto-generate cicilan
 * 2. Saat proses gaji → potongan diambil dari tabel potongan
 * 3. Saat gaji dibayar → update tracking di tabel pinjaman
 * 4. Jika lunas → status otomatis 'lunas'
 * 
 * STATUS:
 * - aktif     : Pinjaman berjalan, cicilan aktif
 * - lunas     : Sudah lunas semua
 * - cancelled : Dibatalkan (sebelum ada pembayaran)
 */
class Pinjaman_model extends CI_Model {
    
    private $table = 'pinjaman';
    private $table_potongan = 'potongan';
    
    public function __construct() {
        parent::__construct();
    }
    
    // ============================================
    // CRUD PINJAMAN
    // ============================================
    
    /**
     * Get All Pinjaman dengan Filter
     */
    public function get_all($filter = array()) {
        
        $this->db->select('
            p.*,
            k.nik,
            k.nama_lengkap as nama_karyawan,
            k.no_hp,
            k.status_karyawan,
            d.nama_divisi,
            l.nama_lapak,
            u1.nama_lengkap as created_by_name
        ');
        $this->db->from($this->table . ' p');
        $this->db->join('karyawan k', 'p.karyawan_id = k.id', 'left');
        $this->db->join('divisi d', 'k.divisi_id = d.id', 'left');
        $this->db->join('penugasan_lapak pl', 'pl.karyawan_id = k.id AND pl.status = "aktif" AND pl.jenis_penugasan = "tetap"', 'left');
        $this->db->join('lapak l', 'pl.lapak_id = l.id', 'left');
        $this->db->join('users u1', 'p.created_by = u1.id', 'left');
        
        // Filters
        if (!empty($filter['karyawan_id'])) {
            $this->db->where('p.karyawan_id', $filter['karyawan_id']);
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
        
        if (!empty($filter['tahun'])) {
            $this->db->where('p.tahun_mulai_potong', $filter['tahun']);
        }
        
        if (!empty($filter['search'])) {
            $this->db->group_start();
            $this->db->like('k.nama_lengkap', $filter['search']);
            $this->db->or_like('k.nik', $filter['search']);
            $this->db->or_like('p.kode_pinjaman', $filter['search']);
            $this->db->or_like('p.keperluan', $filter['search']);
            $this->db->group_end();
        }
        
        // Sorting
        $sort = $filter['sort'] ?? 'terbaru';
        switch ($sort) {
            case 'terlama':
                $this->db->order_by('p.created_at', 'ASC');
                break;
            case 'jumlah_tertinggi':
                $this->db->order_by('p.jumlah_pinjaman', 'DESC');
                break;
            case 'jumlah_terendah':
                $this->db->order_by('p.jumlah_pinjaman', 'ASC');
                break;
            case 'nama':
                $this->db->order_by('k.nama_lengkap', 'ASC');
                break;
            default:
                $this->db->order_by('p.created_at', 'DESC');
        }
        
        return $this->db->get()->result();
    }
    
    /**
     * Get Pinjaman by ID
     */
    public function get_by_id($id) {
        
        $this->db->select('
            p.*,
            k.nik,
            k.nama_lengkap as nama_karyawan,
            k.no_hp,
            k.email,
            k.status_karyawan,
            k.foto as foto_karyawan,
            d.nama_divisi,
            l.nama_lapak,
            l.kode_lapak,
            u1.nama_lengkap as created_by_name
        ');
        $this->db->from($this->table . ' p');
        $this->db->join('karyawan k', 'p.karyawan_id = k.id', 'left');
        $this->db->join('divisi d', 'k.divisi_id = d.id', 'left');
        $this->db->join('penugasan_lapak pl', 'pl.karyawan_id = k.id AND pl.status = "aktif" AND pl.jenis_penugasan = "tetap"', 'left');
        $this->db->join('lapak l', 'pl.lapak_id = l.id', 'left');
        $this->db->join('users u1', 'p.created_by = u1.id', 'left');
        $this->db->where('p.id', $id);
        
        $pinjaman = $this->db->get()->row();
        
        if ($pinjaman) {
            // Get riwayat cicilan
            $pinjaman->riwayat_cicilan = $this->get_riwayat_cicilan($id);
        }
        
        return $pinjaman;
    }
    
    /**
     * Get Pinjaman by Kode
     */
    public function get_by_kode($kode_pinjaman) {
        
        $this->db->where('kode_pinjaman', $kode_pinjaman);
        return $this->db->get($this->table)->row();
    }
    
    /**
     * Get Pinjaman Aktif Karyawan
     */
    public function get_pinjaman_aktif_karyawan($karyawan_id) {
        
        $this->db->where('karyawan_id', $karyawan_id);
        $this->db->where('status', 'aktif');
        $this->db->order_by('created_at', 'DESC');
        
        return $this->db->get($this->table)->result();
    }
    
    /**
     * Get Total Sisa Hutang Karyawan
     */
    public function get_total_sisa_hutang($karyawan_id) {
        
        $this->db->select('COALESCE(SUM(sisa_pinjaman), 0) as total_hutang');
        $this->db->where('karyawan_id', $karyawan_id);
        $this->db->where('status', 'aktif');
        
        $result = $this->db->get($this->table)->row();
        return $result ? (float) $result->total_hutang : 0;
    }
    
    /**
     * Generate Kode Pinjaman
     * Format: PJM-YYYYMM-XXXX
     */
    public function generate_kode() {
        
        $prefix = 'PJM-' . date('Ym') . '-';
        
        $this->db->select('kode_pinjaman');
        $this->db->like('kode_pinjaman', $prefix, 'after');
        $this->db->order_by('kode_pinjaman', 'DESC');
        $this->db->limit(1);
        $last = $this->db->get($this->table)->row();
        
        if ($last) {
            $last_number = (int) substr($last->kode_pinjaman, -4);
            $new_number = $last_number + 1;
        } else {
            $new_number = 1;
        }
        
        return $prefix . str_pad($new_number, 4, '0', STR_PAD_LEFT);
    }
    
    // ============================================
    // INPUT PINJAMAN BARU (Owner/Admin)
    // ============================================
    
    /**
     * Tambah Pinjaman Baru
     * 
     * FLOW SEDERHANA:
     * 1. Owner input data pinjaman
     * 2. Status langsung 'aktif'
     * 3. Auto-generate cicilan ke tabel potongan
     * 
     * @param array $data Data pinjaman
     * @return int|false ID pinjaman atau false jika gagal
     */
    public function tambah_pinjaman($data) {
        
        $this->db->trans_start();
        
        // Generate kode
        $data['kode_pinjaman'] = $this->generate_kode();
        
        // Set status langsung aktif
        $data['status'] = 'aktif';
        
        // Set timestamps
        $data['created_at'] = date('Y-m-d H:i:s');
        
        // Insert pinjaman
        $this->db->insert($this->table, $data);
        $pinjaman_id = $this->db->insert_id();
        
        if (!$pinjaman_id) {
            $this->db->trans_rollback();
            return false;
        }
        
        // Get data pinjaman yang baru diinsert
        $pinjaman = $this->db->get_where($this->table, ['id' => $pinjaman_id])->row();
        
        // Generate cicilan ke tabel potongan
        $this->generate_cicilan($pinjaman);
        
        $this->db->trans_complete();
        
        if ($this->db->trans_status() === FALSE) {
            return false;
        }
        
        return $pinjaman_id;
    }
    
    /**
     * Generate Cicilan ke Tabel Potongan
     * 
     * Contoh:
     * - Pinjaman Rp 200.000, cicilan 4 bulan, mulai Januari 2025
     * - Generate 4 record:
     *   - Januari 2025: Rp 50.000 (cicilan 1/4)
     *   - Februari 2025: Rp 50.000 (cicilan 2/4)
     *   - Maret 2025: Rp 50.000 (cicilan 3/4)
     *   - April 2025: Rp 50.000 (cicilan 4/4)
     */
    private function generate_cicilan($pinjaman) {
        
        $jumlah_pinjaman = (float) $pinjaman->jumlah_pinjaman;
        $jumlah_cicilan = (int) $pinjaman->jumlah_cicilan;
        $bulan_mulai = (int) $pinjaman->bulan_mulai_potong;
        $tahun_mulai = (int) $pinjaman->tahun_mulai_potong;
        
        // Hitung cicilan per bulan (pembulatan ke bawah)
        $cicilan_per_bulan = floor($jumlah_pinjaman / $jumlah_cicilan);
        
        // Sisa pembulatan akan ditambahkan ke cicilan terakhir
        $sisa_pembulatan = $jumlah_pinjaman - ($cicilan_per_bulan * $jumlah_cicilan);
        
        $bulan_current = $bulan_mulai;
        $tahun_current = $tahun_mulai;
        
        for ($i = 1; $i <= $jumlah_cicilan; $i++) {
            
            // Cicilan terakhir + sisa pembulatan
            $jumlah = $cicilan_per_bulan;
            if ($i == $jumlah_cicilan && $sisa_pembulatan > 0) {
                $jumlah += $sisa_pembulatan;
            }
            
            // Insert ke tabel potongan
            $data_potongan = [
                'karyawan_id' => $pinjaman->karyawan_id,
                'pinjaman_id' => $pinjaman->id,
                'bulan' => $bulan_current,
                'tahun' => $tahun_current,
                'jenis_potongan' => 'pinjaman',
                'jumlah' => $jumlah,
                'keterangan' => "Cicilan {$i}/{$jumlah_cicilan} - {$pinjaman->kode_pinjaman}" . 
                               ($pinjaman->keperluan ? " ({$pinjaman->keperluan})" : ""),
                'cicilan_ke' => $i,
                'total_cicilan' => $jumlah_cicilan,
                'created_by' => $pinjaman->created_by,
                'created_at' => date('Y-m-d H:i:s')
            ];
            
            $this->db->insert($this->table_potongan, $data_potongan);
            
            // Next month
            $bulan_current++;
            if ($bulan_current > 12) {
                $bulan_current = 1;
                $tahun_current++;
            }
        }
        
        return true;
    }
    
    /**
     * Update Pinjaman
     * Hanya bisa update jika belum ada pembayaran
     */
    public function update($id, $data) {
        
        $pinjaman = $this->get_by_id($id);
        
        if (!$pinjaman) {
            throw new Exception('Pinjaman tidak ditemukan');
        }
        
        // Cek apakah sudah ada pembayaran
        if ($pinjaman->cicilan_terbayar > 0) {
            throw new Exception('Tidak bisa mengubah pinjaman yang sudah ada pembayaran');
        }
        
        $data['updated_at'] = date('Y-m-d H:i:s');
        
        $this->db->where('id', $id);
        return $this->db->update($this->table, $data);
    }
    
    /**
     * Batalkan Pinjaman
     * Hanya bisa batalkan jika belum ada pembayaran
     */
    public function batalkan($id) {
        
        $pinjaman = $this->get_by_id($id);
        
        if (!$pinjaman) {
            throw new Exception('Pinjaman tidak ditemukan');
        }
        
        if ($pinjaman->status !== 'aktif') {
            throw new Exception('Hanya pinjaman aktif yang bisa dibatalkan');
        }
        
        if ($pinjaman->cicilan_terbayar > 0) {
            throw new Exception('Tidak bisa membatalkan pinjaman yang sudah ada pembayaran');
        }
        
        $this->db->trans_start();
        
        // Update status
        $this->db->where('id', $id);
        $this->db->update($this->table, [
            'status' => 'cancelled',
            'updated_at' => date('Y-m-d H:i:s')
        ]);
        
        // Hapus cicilan dari tabel potongan
        $this->db->where('pinjaman_id', $id);
        $this->db->delete($this->table_potongan);
        
        $this->db->trans_complete();
        
        return $this->db->trans_status();
    }
    
    /**
     * Hapus Pinjaman
     * Hanya bisa hapus jika status cancelled
     */
    public function delete($id) {
        
        $pinjaman = $this->get_by_id($id);
        
        if (!$pinjaman) {
            throw new Exception('Pinjaman tidak ditemukan');
        }
        
        if ($pinjaman->status !== 'cancelled') {
            throw new Exception('Hanya pinjaman yang sudah dibatalkan yang bisa dihapus');
        }
        
        $this->db->where('id', $id);
        return $this->db->delete($this->table);
    }
    
    // ============================================
    // TRACKING PEMBAYARAN
    // ============================================
    
    /**
     * Update Tracking Pinjaman Setelah Gaji Dibayar
     * 
     * Dipanggil dari Penggajian_model setelah status gaji = 'paid'
     */
    public function update_tracking_pembayaran($karyawan_id, $bulan, $tahun) {
        
        // Get semua potongan pinjaman untuk periode ini
        $this->db->select('pinjaman_id, SUM(jumlah) as total_bayar, COUNT(*) as jumlah_cicilan');
        $this->db->from($this->table_potongan);
        $this->db->where('karyawan_id', $karyawan_id);
        $this->db->where('bulan', $bulan);
        $this->db->where('tahun', $tahun);
        $this->db->where('jenis_potongan', 'pinjaman');
        $this->db->where('pinjaman_id IS NOT NULL');
        $this->db->group_by('pinjaman_id');
        
        $potongan_list = $this->db->get()->result();
        
        foreach ($potongan_list as $pot) {
            if (empty($pot->pinjaman_id)) continue;
            
            // Get pinjaman
            $pinjaman = $this->db->get_where($this->table, ['id' => $pot->pinjaman_id])->row();
            
            if (!$pinjaman || $pinjaman->status !== 'aktif') continue;
            
            // Update tracking
            $new_total_terbayar = (float) $pinjaman->total_terbayar + (float) $pot->total_bayar;
            $new_cicilan_terbayar = (int) $pinjaman->cicilan_terbayar + (int) $pot->jumlah_cicilan;
            
            $update_data = [
                'total_terbayar' => $new_total_terbayar,
                'cicilan_terbayar' => $new_cicilan_terbayar,
                'updated_at' => date('Y-m-d H:i:s')
            ];
            
            // Cek apakah sudah lunas
            if ($new_total_terbayar >= $pinjaman->jumlah_pinjaman) {
                $update_data['status'] = 'lunas';
            }
            
            $this->db->where('id', $pot->pinjaman_id);
            $this->db->update($this->table, $update_data);
        }
        
        return true;
    }
    
    /**
     * Get Riwayat Cicilan Pinjaman
     */
    public function get_riwayat_cicilan($pinjaman_id) {
        
        $this->db->select('
            pot.*,
            pg.kode_gaji,
            pg.status as status_gaji,
            pg.tanggal_bayar
        ');
        $this->db->from($this->table_potongan . ' pot');
        $this->db->join('penggajian pg', 'pg.karyawan_id = pot.karyawan_id AND pg.bulan = pot.bulan AND pg.tahun = pot.tahun', 'left');
        $this->db->where('pot.pinjaman_id', $pinjaman_id);
        $this->db->order_by('pot.tahun', 'ASC');
        $this->db->order_by('pot.bulan', 'ASC');
        
        return $this->db->get()->result();
    }
    
    /**
     * Pelunasan Langsung (Bayar Sekaligus Sisa)
     * Owner input pelunasan manual di luar gaji
     */
    public function pelunasan_langsung($id) {
        
        $pinjaman = $this->get_by_id($id);
        
        if (!$pinjaman) {
            throw new Exception('Pinjaman tidak ditemukan');
        }
        
        if ($pinjaman->status !== 'aktif') {
            throw new Exception('Hanya pinjaman aktif yang bisa dilunasi');
        }
        
        if ($pinjaman->sisa_pinjaman <= 0) {
            throw new Exception('Pinjaman sudah lunas');
        }
        
        $this->db->trans_start();
        
        // Hapus cicilan yang belum terbayar
        $this->db->where('pinjaman_id', $id);
        $this->db->group_start();
        $this->db->where('tahun >', date('Y'));
        $this->db->or_group_start();
        $this->db->where('tahun', date('Y'));
        $this->db->where('bulan >', date('n'));
        $this->db->group_end();
        $this->db->group_end();
        $this->db->delete($this->table_potongan);
        
        // Update pinjaman jadi lunas
        $this->db->where('id', $id);
        $this->db->update($this->table, [
            'status' => 'lunas',
            'total_terbayar' => $pinjaman->jumlah_pinjaman,
            'cicilan_terbayar' => $pinjaman->jumlah_cicilan,
            'updated_at' => date('Y-m-d H:i:s')
        ]);
        
        $this->db->trans_complete();
        
        return $this->db->trans_status();
    }
    
    // ============================================
    // STATISTIK & LAPORAN
    // ============================================
    
    /**
     * Get Statistik Pinjaman
     */
    public function get_statistik($filter = []) {
        
        $this->db->select('
            COUNT(*) as total_pinjaman,
            COUNT(CASE WHEN status = "aktif" THEN 1 END) as aktif,
            COUNT(CASE WHEN status = "lunas" THEN 1 END) as lunas,
            COUNT(CASE WHEN status = "cancelled" THEN 1 END) as cancelled,
            COALESCE(SUM(jumlah_pinjaman), 0) as total_nominal,
            COALESCE(SUM(total_terbayar), 0) as total_terbayar,
            COALESCE(SUM(CASE WHEN status = "aktif" THEN sisa_pinjaman ELSE 0 END), 0) as total_sisa
        ');
        $this->db->from($this->table);
        
        if (!empty($filter['tahun'])) {
            $this->db->where('tahun_mulai_potong', $filter['tahun']);
        }
        
        if (!empty($filter['karyawan_id'])) {
            $this->db->where('karyawan_id', $filter['karyawan_id']);
        }
        
        $result = $this->db->get()->row();
        
        // Format numbers
        $result->total_pinjaman = (int) ($result->total_pinjaman ?? 0);
        $result->aktif = (int) ($result->aktif ?? 0);
        $result->lunas = (int) ($result->lunas ?? 0);
        $result->cancelled = (int) ($result->cancelled ?? 0);
        $result->total_nominal = (float) ($result->total_nominal ?? 0);
        $result->total_terbayar = (float) ($result->total_terbayar ?? 0);
        $result->total_sisa = (float) ($result->total_sisa ?? 0);
        
        return $result;
    }
    
    /**
     * Get Pinjaman Aktif (untuk dashboard)
     */
    public function get_pinjaman_aktif() {
        
        return $this->get_all(['status' => 'aktif']);
    }
    
    /**
     * Get Cicilan Bulan Ini
     */
    public function get_cicilan_bulan_ini($bulan = null, $tahun = null) {
        
        $bulan = $bulan ?? date('n');
        $tahun = $tahun ?? date('Y');
        
        $this->db->select('
            pot.*,
            p.kode_pinjaman,
            p.keperluan,
            p.jumlah_pinjaman,
            p.sisa_pinjaman,
            p.status as status_pinjaman,
            k.nik,
            k.nama_lengkap as nama_karyawan,
            d.nama_divisi,
            l.nama_lapak
        ');
        $this->db->from($this->table_potongan . ' pot');
        $this->db->join($this->table . ' p', 'pot.pinjaman_id = p.id', 'left');
        $this->db->join('karyawan k', 'pot.karyawan_id = k.id', 'left');
        $this->db->join('divisi d', 'k.divisi_id = d.id', 'left');
        $this->db->join('penugasan_lapak pl', 'pl.karyawan_id = k.id AND pl.status = "aktif" AND pl.jenis_penugasan = "tetap"', 'left');
        $this->db->join('lapak l', 'pl.lapak_id = l.id', 'left');
        $this->db->where('pot.bulan', $bulan);
        $this->db->where('pot.tahun', $tahun);
        $this->db->where('pot.jenis_potongan', 'pinjaman');
        $this->db->order_by('k.nama_lengkap', 'ASC');
        
        return $this->db->get()->result();
    }
    
    /**
     * Get Summary Pinjaman per Karyawan
     */
    public function get_summary_per_karyawan() {
        
        $this->db->select('
            p.karyawan_id,
            k.nik,
            k.nama_lengkap as nama_karyawan,
            d.nama_divisi,
            l.nama_lapak,
            COUNT(p.id) as total_pinjaman,
            SUM(p.jumlah_pinjaman) as total_nominal,
            SUM(CASE WHEN p.status = "aktif" THEN p.sisa_pinjaman ELSE 0 END) as total_sisa_hutang,
            COUNT(CASE WHEN p.status = "aktif" THEN 1 END) as pinjaman_aktif
        ');
        $this->db->from($this->table . ' p');
        $this->db->join('karyawan k', 'p.karyawan_id = k.id');
        $this->db->join('divisi d', 'k.divisi_id = d.id', 'left');
        $this->db->join('penugasan_lapak pl', 'pl.karyawan_id = k.id AND pl.status = "aktif" AND pl.jenis_penugasan = "tetap"', 'left');
        $this->db->join('lapak l', 'pl.lapak_id = l.id', 'left');
        $this->db->where_in('p.status', ['aktif', 'lunas']);
        $this->db->group_by('p.karyawan_id');
        $this->db->order_by('total_sisa_hutang', 'DESC');
        
        return $this->db->get()->result();
    }
    
    /**
     * Cek apakah karyawan punya hutang
     * Berguna untuk validasi sebelum resign/keluar
     */
    public function cek_hutang_karyawan($karyawan_id) {
        
        $result = new stdClass();
        $result->punya_hutang = false;
        $result->total_hutang = 0;
        $result->pinjaman_aktif = [];
        
        $pinjaman_aktif = $this->get_pinjaman_aktif_karyawan($karyawan_id);
        
        if (!empty($pinjaman_aktif)) {
            $result->punya_hutang = true;
            $result->pinjaman_aktif = $pinjaman_aktif;
            
            foreach ($pinjaman_aktif as $p) {
                $result->total_hutang += (float) $p->sisa_pinjaman;
            }
        }
        
        return $result;
    }
    
    /**
     * Get Dropdown Karyawan (untuk form input)
     */
    public function get_karyawan_dropdown() {
        
        $this->db->select('k.id, k.nik, k.nama_lengkap, d.nama_divisi');
        $this->db->from('karyawan k');
        $this->db->join('divisi d', 'k.divisi_id = d.id', 'left');
        $this->db->where('k.status', 'aktif');
        $this->db->order_by('k.nama_lengkap', 'ASC');
        
        return $this->db->get()->result();
    }
}