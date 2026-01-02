<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Dashboard Model
 * 
 * Sesuai dengan struktur database ERD:
 * - karyawan: karyawan_id, nik, nama_lengkap, divisi_id, status (aktif/non-aktif/resign), status_karyawan (tetap/kontrak/magang)
 * - kehadiran: kehadiran_id, karyawan_id, lapak_id, tanggal, status, omset_harian, target_penjualan, jam_masuk, jam_keluar
 * - penggajian: penggajian_id, karyawan_id, bulan, tahun, gaji_pokok_harian, total_hari_kerja, gaji_pokok_bersih, total_bonus_omset, total_potongan, total_pendapatan, status_pembayaran
 * - lapak: lapak_id, kode_lapak, nama_lapak, alamat, id_active
 * - pinjaman: pinjaman_id, karyawan_id, tanggal_pinjam, jumlah_pinjaman, cicilan_per_bulan, sisa_pinjaman, status
 * - divisi: divisi_id, kode_divisi, nama_divisi, gaji_pokok_bulanan, gaji_pokok_harian
 * - users: user_id, username, nama_lengkap, role, is_active
 */
class Dashboard_model extends CI_Model {
    
    /**
     * Helper: Nama Bulan Indonesia
     */
    private function _nama_bulan($bulan) {
        $nama = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 
            4 => 'April', 5 => 'Mei', 6 => 'Juni',
            7 => 'Juli', 8 => 'Agustus', 9 => 'September', 
            10 => 'Oktober', 11 => 'November', 12 => 'Desember'
        ];
        return isset($nama[$bulan]) ? $nama[$bulan] : '';
    }
    
    /**
     * ============================================
     * KARYAWAN STATISTICS
     * ============================================
     */
    
    /**
     * Get Karyawan Statistics
     */
    public function get_karyawan_statistics() {
        
        $stats = [
            'total' => 0,
            'aktif' => 0,
            'non_aktif' => 0,
            'resign' => 0,
            'by_divisi' => [],
            'by_status_karyawan' => []
        ];
        
        // Total karyawan
        $stats['total'] = $this->db->count_all('karyawan');
        
        // Karyawan aktif
        $this->db->where('status', 'aktif');
        $stats['aktif'] = $this->db->count_all_results('karyawan');
        
        // Karyawan non-aktif
        $this->db->where('status', 'non-aktif');
        $stats['non_aktif'] = $this->db->count_all_results('karyawan');
        
        // Karyawan resign
        $this->db->where('status', 'resign');
        $stats['resign'] = $this->db->count_all_results('karyawan');
        
        // By divisi - PK divisi = id, FK karyawan.divisi_id
        $this->db->select('d.nama_divisi, COUNT(k.id) as total');
        $this->db->from('karyawan k');
        $this->db->join('divisi d', 'd.id = k.divisi_id', 'left');
        $this->db->where('k.status', 'aktif');
        $this->db->group_by('k.divisi_id');
        $this->db->order_by('total', 'DESC');
        $stats['by_divisi'] = $this->db->get()->result();
        
        // By status karyawan (tetap, kontrak, magang)
        $this->db->select('status_karyawan, COUNT(*) as total');
        $this->db->where('status', 'aktif');
        $this->db->group_by('status_karyawan');
        $stats['by_status_karyawan'] = $this->db->get('karyawan')->result();
        
        return $stats;
    }
    
    /**
     * Count Karyawan Aktif
     */
    public function count_karyawan_aktif() {
        $this->db->where('status', 'aktif');
        return $this->db->count_all_results('karyawan');
    }
    
    /**
     * Get Karyawan Baru Bulan Ini
     */
    public function get_karyawan_baru_bulan_ini() {
        $start_date = date('Y-m-01');
        $end_date = date('Y-m-t');
        
        $this->db->select('k.*, d.nama_divisi');
        $this->db->from('karyawan k');
        $this->db->join('divisi d', 'd.id = k.divisi_id', 'left');
        $this->db->where('k.tanggal_masuk >=', $start_date);
        $this->db->where('k.tanggal_masuk <=', $end_date);
        $this->db->order_by('k.tanggal_masuk', 'DESC');
        
        return $this->db->get()->result();
    }
    
    /**
     * ============================================
     * KEHADIRAN STATISTICS
     * ============================================
     */
    
    /**
     * Get Kehadiran Today
     * Status kehadiran: kerja, libur_wajib, libur_tambahan, sakit, izin, alpha
     */
    public function get_kehadiran_today() {
        
        $today = date('Y-m-d');
        
        $stats = [
            'hadir' => 0,
            'libur' => 0,
            'sakit' => 0,
            'izin' => 0,
            'alpha' => 0,
            'belum_absen' => 0,
            'persentase' => 0
        ];
        
        // Total hadir (kerja)
        $this->db->where('tanggal', $today);
        $this->db->where('status', 'kerja');
        $stats['hadir'] = $this->db->count_all_results('kehadiran');
        
        // Total libur (gabungan libur_wajib & libur_tambahan)
        $this->db->where('tanggal', $today);
        $this->db->group_start();
            $this->db->where('status', 'libur_wajib');
            $this->db->or_where('status', 'libur_tambahan');
        $this->db->group_end();
        $stats['libur'] = $this->db->count_all_results('kehadiran');
        
        // Total sakit
        $this->db->where('tanggal', $today);
        $this->db->where('status', 'sakit');
        $stats['sakit'] = $this->db->count_all_results('kehadiran');
        
        // Total izin
        $this->db->where('tanggal', $today);
        $this->db->where('status', 'izin');
        $stats['izin'] = $this->db->count_all_results('kehadiran');
        
        // Total alpha
        $this->db->where('tanggal', $today);
        $this->db->where('status', 'alpha');
        $stats['alpha'] = $this->db->count_all_results('kehadiran');
        
        // Total karyawan aktif
        $this->db->where('status', 'aktif');
        $total_karyawan = $this->db->count_all_results('karyawan');
        
        // Belum absen
        $total_absen = $stats['hadir'] + $stats['libur'] + $stats['sakit'] + $stats['izin'] + $stats['alpha'];
        $stats['belum_absen'] = max(0, $total_karyawan - $total_absen);
        
        // Persentase kehadiran (dari yang seharusnya kerja)
        $seharusnya_kerja = $total_karyawan - $stats['libur'];
        $stats['persentase'] = $seharusnya_kerja > 0 ? round(($stats['hadir'] / $seharusnya_kerja) * 100, 1) : 0;
        
        return $stats;
    }
    
    /**
     * Count Hadir Today
     */
    public function count_hadir_today() {
        $this->db->where('tanggal', date('Y-m-d'));
        $this->db->where('status', 'kerja');
        return $this->db->count_all_results('kehadiran');
    }
    
    /**
     * Get Karyawan Belum Absen Hari Ini
     */
    public function get_karyawan_belum_absen() {
        
        $today = date('Y-m-d');
        
        // Get ID karyawan yang sudah absen
        $this->db->select('karyawan_id');
        $this->db->where('tanggal', $today);
        $query = $this->db->get('kehadiran');
        $absen_ids = array_column($query->result_array(), 'karyawan_id');
        
        // Get karyawan yang belum absen - PK karyawan = id
        $this->db->select('k.id, k.nik, k.nama_lengkap, k.no_hp, d.nama_divisi');
        $this->db->from('karyawan k');
        $this->db->join('divisi d', 'd.id = k.divisi_id', 'left');
        $this->db->where('k.status', 'aktif');
        
        if (!empty($absen_ids)) {
            $this->db->where_not_in('k.id', $absen_ids);
        }
        
        $this->db->order_by('k.nama_lengkap', 'ASC');
        
        return $this->db->get()->result();
    }
    
    /**
     * Get Rekap Kehadiran Bulan Ini
     */
    public function get_rekap_kehadiran_bulan_ini() {
        
        $start_date = date('Y-m-01');
        $end_date = date('Y-m-t');
        
        $stats = [
            'kerja' => 0,
            'sakit' => 0,
            'izin' => 0,
            'alpha' => 0,
            'libur' => 0
        ];
        
        $this->db->select('status, COUNT(*) as total');
        $this->db->where('tanggal >=', $start_date);
        $this->db->where('tanggal <=', $end_date);
        $this->db->group_by('status');
        $query = $this->db->get('kehadiran');
        
        foreach ($query->result() as $row) {
            if ($row->status == 'kerja') {
                $stats['kerja'] = $row->total;
            } elseif ($row->status == 'sakit') {
                $stats['sakit'] = $row->total;
            } elseif ($row->status == 'izin') {
                $stats['izin'] = $row->total;
            } elseif ($row->status == 'alpha') {
                $stats['alpha'] = $row->total;
            } elseif (in_array($row->status, ['libur_wajib', 'libur_tambahan'])) {
                $stats['libur'] += $row->total;
            }
        }
        
        return $stats;
    }
    
    /**
     * ============================================
     * OMSET & LAPAK STATISTICS
     * ============================================
     */
    
    /**
     * Sum Omset Today
     */
    public function sum_omset_today() {
        $this->db->select_sum('omset_harian');
        $this->db->where('tanggal', date('Y-m-d'));
        $result = $this->db->get('kehadiran')->row();
        return (int) ($result->omset_harian ?? 0);
    }
    
    /**
     * Get Summary Omset Bulan Ini
     */
    public function get_summary_bulan_ini() {
        
        $start_date = date('Y-m-01');
        $end_date = date('Y-m-t');
        
        $this->db->select('
            SUM(omset_harian) as total_omset, 
            AVG(omset_harian) as avg_omset,
            COUNT(DISTINCT tanggal) as total_hari_kerja
        ');
        $this->db->where('tanggal >=', $start_date);
        $this->db->where('tanggal <=', $end_date);
        $this->db->where('status', 'kerja');
        $result = $this->db->get('kehadiran')->row();
        
        return [
            'total_omset' => (int) ($result->total_omset ?? 0),
            'avg_omset' => (int) ($result->avg_omset ?? 0),
            'total_hari_kerja' => (int) ($result->total_hari_kerja ?? 0),
            'total_bonus' => $this->_get_total_bonus_bulan_ini()
        ];
    }
    
    /**
     * Get Total Bonus Bulan Ini dari tabel bonus_bulanan
     */
    private function _get_total_bonus_bulan_ini() {
        $bulan = date('n');
        $tahun = date('Y');
        
        $this->db->select_sum('bonus_amount');
        $this->db->where('bulan', $bulan);
        $this->db->where('tahun', $tahun);
        $result = $this->db->get('bonus_bulanan')->row();
        
        return (int) ($result->bonus_amount ?? 0);
    }
    
    /**
     * Get Top Lapak Bulan Ini
     * Berdasarkan omset_lapak atau kehadiran
     */
    public function get_top_lapak_bulan_ini($limit = 5) {
        
        $start_date = date('Y-m-01');
        $end_date = date('Y-m-t');
        
        // Coba dari tabel omset_lapak dulu
        if ($this->db->table_exists('omset_lapak')) {
            $this->db->select('l.id, l.nama_lapak, l.kode_lapak, SUM(ol.omset_harian) as total_omset');
            $this->db->from('omset_lapak ol');
            $this->db->join('lapak l', 'l.id = ol.lapak_id', 'inner');
            $this->db->where('ol.tanggal >=', $start_date);
            $this->db->where('ol.tanggal <=', $end_date);
            $this->db->group_by('ol.lapak_id');
            $this->db->order_by('total_omset', 'DESC');
            $this->db->limit($limit);
            
            $result = $this->db->get()->result();
            if (!empty($result)) {
                return $result;
            }
        }
        
        // Fallback ke kehadiran jika omset_lapak kosong
        $this->db->select('l.id, l.nama_lapak, COALESCE(l.kode_lapak, "") as kode_lapak, SUM(COALESCE(k.omset_harian, 0)) as total_omset');
        $this->db->from('kehadiran k');
        $this->db->join('lapak l', 'l.id = k.lapak_id', 'inner');
        $this->db->where('k.tanggal >=', $start_date);
        $this->db->where('k.tanggal <=', $end_date);
        $this->db->where('k.lapak_id IS NOT NULL');
        $this->db->where('k.lapak_id !=', 0);
        $this->db->group_by('k.lapak_id');
        $this->db->order_by('total_omset', 'DESC');
        $this->db->limit($limit);
        
        return $this->db->get()->result();
    }
    
    /**
     * Count Total Lapak Aktif
     * Menggunakan kolom id_active dari tabel lapak
     */
    public function count_lapak_aktif() {
        // Berdasarkan ERD, lapak punya kolom id_active
        if ($this->db->field_exists('id_active', 'lapak')) {
            $this->db->where('id_active', 1);
            return $this->db->count_all_results('lapak');
        }
        
        // Fallback: count semua lapak
        return $this->db->count_all('lapak');
    }
    
    /**
     * ============================================
     * PENGGAJIAN STATISTICS
     * ============================================
     */
    
    /**
     * Get Penggajian Statistics Bulan Ini
     * Kolom: gaji_bersih, total_pendapatan, status (draft/approved/paid/sent)
     */
    public function get_penggajian_statistics() {
        
        $bulan = date('n');
        $tahun = date('Y');
        
        $stats = [
            'total_gaji' => 0,
            'jumlah_karyawan' => 0,
            'draft' => 0,
            'approved' => 0,
            'paid' => 0,
            'sent' => 0
        ];
        
        $this->db->select("
            SUM(gaji_bersih) as total_gaji, 
            COUNT(*) as jumlah,
            SUM(CASE WHEN status = 'draft' THEN 1 ELSE 0 END) as draft,
            SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved,
            SUM(CASE WHEN status = 'paid' THEN 1 ELSE 0 END) as paid,
            SUM(CASE WHEN status = 'sent' THEN 1 ELSE 0 END) as sent
        ", FALSE);
        $this->db->where('bulan', $bulan);
        $this->db->where('tahun', $tahun);
        $result = $this->db->get('penggajian')->row();
        
        $stats['total_gaji'] = (int) ($result->total_gaji ?? 0);
        $stats['jumlah_karyawan'] = (int) ($result->jumlah ?? 0);
        $stats['draft'] = (int) ($result->draft ?? 0);
        $stats['approved'] = (int) ($result->approved ?? 0);
        $stats['paid'] = (int) ($result->paid ?? 0);
        $stats['sent'] = (int) ($result->sent ?? 0);
        
        // Alias for backward compatibility
        $stats['pending'] = $stats['draft'];
        $stats['lunas'] = $stats['paid'] + $stats['sent'];
        
        return $stats;
    }
    
    /**
     * Get Total Gaji Bulan Ini
     */
    public function get_total_gaji_bulan_ini() {
        $this->db->select_sum('gaji_bersih', 'total');
        $this->db->where('bulan', date('n'));
        $this->db->where('tahun', date('Y'));
        $result = $this->db->get('penggajian')->row();
        return (int) ($result->total ?? 0);
    }
    
    /**
     * Count Pending Approvals
     * Status: draft, approved, paid, sent
     */
    public function count_pending_approvals() {
        $this->db->where('status', 'draft');
        $this->db->where('bulan', date('n'));
        $this->db->where('tahun', date('Y'));
        return $this->db->count_all_results('penggajian');
    }
    
    /**
     * Get Pending Approvals List (status = draft)
     */
    public function get_pending_approvals($limit = 10) {
        
        $this->db->select('p.*, p.gaji_bersih, k.nama_lengkap, k.nik, d.nama_divisi');
        $this->db->from('penggajian p');
        $this->db->join('karyawan k', 'k.id = p.karyawan_id', 'left');
        $this->db->join('divisi d', 'd.id = k.divisi_id', 'left');
        $this->db->where('p.status', 'draft');
        $this->db->where('p.bulan', date('n'));
        $this->db->where('p.tahun', date('Y'));
        $this->db->order_by('p.created_at', 'DESC');
        $this->db->limit($limit);
        
        return $this->db->get()->result();
    }
    
    /**
     * ============================================
     * PINJAMAN STATISTICS
     * ============================================
     */
    
    /**
     * Get Pinjaman Statistics
     */
    public function get_pinjaman_statistics() {
        
        $stats = [
            'total_pinjaman_aktif' => 0,
            'jumlah_peminjam' => 0,
            'total_sisa_pinjaman' => 0,
            'jatuh_tempo_bulan_ini' => 0
        ];
        
        // Total pinjaman aktif & jumlah peminjam
        $this->db->select('COUNT(*) as jumlah, SUM(sisa_pinjaman) as total_sisa, SUM(jumlah_pinjaman) as total_pinjaman');
        $this->db->where('status', 'aktif');
        $this->db->where('sisa_pinjaman >', 0);
        $result = $this->db->get('pinjaman')->row();
        
        $stats['jumlah_peminjam'] = (int) ($result->jumlah ?? 0);
        $stats['total_sisa_pinjaman'] = (int) ($result->total_sisa ?? 0);
        $stats['total_pinjaman_aktif'] = (int) ($result->total_pinjaman ?? 0);
        
        // Pinjaman yang akan jatuh tempo bulan ini (berdasarkan cicilan_per_bulan)
        // Asumsi: pinjaman jatuh tempo jika sisa_pinjaman <= cicilan_per_bulan
        $this->db->where('status', 'aktif');
        $this->db->where('sisa_pinjaman >', 0);
        $this->db->where('sisa_pinjaman <= cicilan_per_bulan', NULL, FALSE);
        $stats['jatuh_tempo_bulan_ini'] = $this->db->count_all_results('pinjaman');
        
        return $stats;
    }
    
    /**
     * Get Pinjaman Jatuh Tempo
     */
    public function get_pinjaman_jatuh_tempo($limit = 5) {
        
        $this->db->select('p.*, k.nama_lengkap, k.nik');
        $this->db->from('pinjaman p');
        $this->db->join('karyawan k', 'k.id = p.karyawan_id', 'left');
        $this->db->where('p.status', 'aktif');
        $this->db->where('p.sisa_pinjaman >', 0);
        $this->db->order_by('p.sisa_pinjaman', 'ASC');
        $this->db->limit($limit);
        
        return $this->db->get()->result();
    }
    
    /**
     * ============================================
     * CHART DATA
     * ============================================
     */
    
    /**
     * Get Penggajian Chart Data (6 bulan terakhir)
     * Kolom: gaji_pokok_bersih, total_bonus_omset, gaji_bersih
     */
    public function get_penggajian_chart_data($months = 6) {
        
        $data = [
            'labels' => [],
            'datasets' => [
                'gaji_pokok' => [],
                'bonus' => [],
                'total' => []
            ]
        ];
        
        for ($i = $months - 1; $i >= 0; $i--) {
            $bulan = date('n', strtotime("-$i months"));
            $tahun = date('Y', strtotime("-$i months"));
            
            // Label
            $data['labels'][] = $this->_nama_bulan($bulan) . ' ' . $tahun;
            
            // Get data
            $this->db->select('
                SUM(gaji_pokok_bersih) as gaji_pokok, 
                SUM(total_bonus_omset) as bonus, 
                SUM(gaji_bersih) as total
            ');
            $this->db->where('bulan', $bulan);
            $this->db->where('tahun', $tahun);
            $result = $this->db->get('penggajian')->row();
            
            $data['datasets']['gaji_pokok'][] = (int) ($result->gaji_pokok ?? 0);
            $data['datasets']['bonus'][] = (int) ($result->bonus ?? 0);
            $data['datasets']['total'][] = (int) ($result->total ?? 0);
        }
        
        return $data;
    }
    
    /**
     * Get Kehadiran Chart Data (bulan ini)
     */
    public function get_kehadiran_chart_data() {
        
        $start_date = date('Y-m-01');
        $end_date = date('Y-m-t');
        
        $this->db->select('status, COUNT(*) as total');
        $this->db->where('tanggal >=', $start_date);
        $this->db->where('tanggal <=', $end_date);
        $this->db->group_by('status');
        $query = $this->db->get('kehadiran');
        
        $data = [
            'labels' => [],
            'values' => [],
            'colors' => []
        ];
        
        $status_config = [
            'kerja' => ['label' => 'Kerja', 'color' => '#28a745'],
            'libur_wajib' => ['label' => 'Libur Wajib', 'color' => '#17a2b8'],
            'libur_tambahan' => ['label' => 'Libur Tambahan', 'color' => '#ffc107'],
            'sakit' => ['label' => 'Sakit', 'color' => '#fd7e14'],
            'izin' => ['label' => 'Izin', 'color' => '#6f42c1'],
            'alpha' => ['label' => 'Alpha', 'color' => '#dc3545']
        ];
        
        foreach ($query->result() as $row) {
            $config = $status_config[$row->status] ?? ['label' => ucfirst($row->status), 'color' => '#6c757d'];
            $data['labels'][] = $config['label'];
            $data['values'][] = (int) $row->total;
            $data['colors'][] = $config['color'];
        }
        
        return $data;
    }
    
    /**
     * Get Omset Chart Data (7 hari terakhir)
     */
    public function get_omset_chart_data($days = 7) {
        
        $data = [
            'labels' => [],
            'omset' => [],
            'bonus' => []
        ];
        
        for ($i = $days - 1; $i >= 0; $i--) {
            $date = date('Y-m-d', strtotime("-$i days"));
            
            // Label
            $data['labels'][] = date('d M', strtotime($date));
            
            // Omset dari kehadiran
            $this->db->select_sum('omset_harian', 'omset');
            $this->db->where('tanggal', $date);
            $result = $this->db->get('kehadiran')->row();
            $data['omset'][] = (int) ($result->omset ?? 0);
            
            // Bonus dari omset_lapak jika ada
            if ($this->db->table_exists('omset_lapak')) {
                $this->db->select_sum('laba_kotor', 'bonus');
                $this->db->where('tanggal', $date);
                $result_bonus = $this->db->get('omset_lapak')->row();
                $data['bonus'][] = (int) ($result_bonus->bonus ?? 0);
            } else {
                $data['bonus'][] = 0;
            }
        }
        
        return $data;
    }
    
    /**
     * Get Omset per Lapak Chart Data (bulan ini)
     */
    public function get_omset_per_lapak_chart_data() {
        
        $data = [
            'labels' => [],
            'values' => []
        ];
        
        $start_date = date('Y-m-01');
        $end_date = date('Y-m-t');
        
        // Coba dari omset_lapak dulu
        if ($this->db->table_exists('omset_lapak')) {
            $this->db->select('l.nama_lapak, SUM(ol.omset_harian) as total_omset');
            $this->db->from('omset_lapak ol');
            $this->db->join('lapak l', 'l.id = ol.lapak_id', 'inner');
            $this->db->where('ol.tanggal >=', $start_date);
            $this->db->where('ol.tanggal <=', $end_date);
            $this->db->group_by('ol.lapak_id');
            $this->db->order_by('total_omset', 'DESC');
            $this->db->limit(10);
            $query = $this->db->get();
            
            foreach ($query->result() as $row) {
                $data['labels'][] = $row->nama_lapak ?? 'Unknown';
                $data['values'][] = (int) ($row->total_omset ?? 0);
            }
            
            if (!empty($data['labels'])) {
                return $data;
            }
        }
        
        // Fallback ke kehadiran
        $this->db->select('l.nama_lapak, SUM(COALESCE(k.omset_harian, 0)) as total_omset');
        $this->db->from('kehadiran k');
        $this->db->join('lapak l', 'l.id = k.lapak_id', 'inner');
        $this->db->where('k.tanggal >=', $start_date);
        $this->db->where('k.tanggal <=', $end_date);
        $this->db->where('k.lapak_id IS NOT NULL');
        $this->db->where('k.lapak_id !=', 0);
        $this->db->group_by('k.lapak_id');
        $this->db->order_by('total_omset', 'DESC');
        $this->db->limit(10);
        $query = $this->db->get();
        
        foreach ($query->result() as $row) {
            $data['labels'][] = $row->nama_lapak ?? 'Unknown';
            $data['values'][] = (int) ($row->total_omset ?? 0);
        }
        
        return $data;
    }
    
    /**
     * ============================================
     * QUICK STATS & DASHBOARD DATA
     * ============================================
     */
    
    /**
     * Get Quick Stats (untuk cards di dashboard)
     */
    public function get_quick_stats() {
        
        return [
            'karyawan_aktif' => $this->count_karyawan_aktif(),
            'hadir_hari_ini' => $this->count_hadir_today(),
            'omset_hari_ini' => $this->sum_omset_today(),
            'pending_approval' => $this->count_pending_approvals(),
            'total_gaji_bulan_ini' => $this->get_total_gaji_bulan_ini(),
            'lapak_aktif' => $this->count_lapak_aktif()
        ];
    }
    
    /**
     * Get All Dashboard Data (single call)
     */
    public function get_dashboard_data() {
        
        return [
            'quick_stats' => $this->get_quick_stats(),
            'karyawan' => $this->get_karyawan_statistics(),
            'kehadiran_today' => $this->get_kehadiran_today(),
            'kehadiran_bulan' => $this->get_rekap_kehadiran_bulan_ini(),
            'penggajian' => $this->get_penggajian_statistics(),
            'summary_bulan' => $this->get_summary_bulan_ini(),
            'pinjaman' => $this->get_pinjaman_statistics(),
            'top_lapak' => $this->get_top_lapak_bulan_ini(),
            'belum_absen' => $this->get_karyawan_belum_absen(),
            'pending_approvals' => $this->get_pending_approvals(5),
            'chart_penggajian' => $this->get_penggajian_chart_data(),
            'chart_kehadiran' => $this->get_kehadiran_chart_data(),
            'chart_omset' => $this->get_omset_chart_data()
        ];
    }
    
    /**
     * ============================================
     * ACTIVITY LOG
     * ============================================
     */
    
    /**
     * Get Recent Activities
     */
    public function get_recent_activities($limit = 10) {
        
        // Check if table exists
        if (!$this->db->table_exists('activity_log')) {
            return [];
        }
        
        $this->db->select('al.*, u.nama_lengkap as user_nama');
        $this->db->from('activity_log al');
        $this->db->join('users u', 'u.id = al.user_id', 'left');
        $this->db->order_by('al.created_at', 'DESC');
        $this->db->limit($limit);
        
        return $this->db->get()->result();
    }
    
    /**
     * ============================================
     * NOTIFICATIONS
     * ============================================
     */
    
    /**
     * Get Dashboard Notifications/Alerts
     */
    public function get_notifications() {
        
        $notifications = [];
        
        // 1. Karyawan belum absen hari ini
        $belum_absen = count($this->get_karyawan_belum_absen());
        if ($belum_absen > 0) {
            $notifications[] = [
                'type' => 'warning',
                'icon' => 'fas fa-user-clock',
                'message' => $belum_absen . ' karyawan belum absen hari ini',
                'url' => base_url('kehadiran/add')
            ];
        }
        
        // 2. Pending approval gaji
        $pending = $this->count_pending_approvals();
        if ($pending > 0) {
            $notifications[] = [
                'type' => 'info',
                'icon' => 'fas fa-file-invoice-dollar',
                'message' => $pending . ' slip gaji menunggu approval',
                'url' => base_url('penggajian/approval')
            ];
        }
        
        // 3. Pinjaman yang akan lunas
        $pinjaman_stats = $this->get_pinjaman_statistics();
        if ($pinjaman_stats['jatuh_tempo_bulan_ini'] > 0) {
            $notifications[] = [
                'type' => 'success',
                'icon' => 'fas fa-check-circle',
                'message' => $pinjaman_stats['jatuh_tempo_bulan_ini'] . ' pinjaman akan lunas bulan ini',
                'url' => base_url('pinjaman')
            ];
        }
        
        return $notifications;
    }
    
    /**
     * ============================================
     * REKAP LIBUR BULANAN
     * ============================================
     */
    
    /**
     * Get Rekap Libur Bulan Ini
     */
    public function get_rekap_libur_bulan_ini() {
        
        $bulan = date('n');
        $tahun = date('Y');
        
        $this->db->select('
            SUM(jatah_libur) as total_jatah,
            SUM(total_sakit) as total_sakit,
            SUM(total_izin) as total_izin,
            SUM(total_alpha) as total_alpha,
            SUM(sisa_jatah) as total_sisa
        ');
        $this->db->where('bulan', $bulan);
        $this->db->where('tahun', $tahun);
        $result = $this->db->get('rekap_libur_bulanan')->row();
        
        return [
            'total_jatah' => (int) ($result->total_jatah ?? 0),
            'total_sakit' => (int) ($result->total_sakit ?? 0),
            'total_izin' => (int) ($result->total_izin ?? 0),
            'total_alpha' => (int) ($result->total_alpha ?? 0),
            'total_sisa' => (int) ($result->total_sisa ?? 0)
        ];
    }
    
    /**
     * ============================================
     * TARGET BONUS
     * ============================================
     */
    
    /**
     * Get Active Target Bonus
     */
    public function get_active_target_bonus() {
        
        $this->db->where('is_active', 1);
        $this->db->order_by('omset_min', 'ASC');
        return $this->db->get('target_bonus')->result();
    }
}