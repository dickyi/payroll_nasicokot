<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Laporan Controller
 * 
 * Controller untuk semua jenis laporan sistem payroll
 * 
 * @author      System
 * @version     2.0 (Updated dengan PhpSpreadsheet)
 * 
 * CHANGELOG v2.0:
 * - Semua export Excel menggunakan PhpSpreadsheet
 * - Format file .xlsx (modern)
 * - Styling dan formatting yang lebih baik
 * 
 * REQUIREMENT:
 * composer require phpoffice/phpspreadsheet
 */
class Laporan extends CI_Controller {
    
    public function __construct() {
        parent::__construct();
        
        // Cek login
        if (!$this->session->userdata('logged_in')) {
            redirect('auth/login');
        }
        
        // Load model
        $this->load->model('Laporan_model');
        
        // Load library
        $this->load->library('pagination');
        $this->load->library('Excel_export');
    }
    
    /**
     * Dashboard Laporan - Menu utama
     */
    public function index() {
        $data['title'] = 'Menu Laporan';
        $data['active_menu'] = 'laporan';
        
        $bulan = date('m');
        $tahun = date('Y');
        
        $data['summary_gaji'] = $this->Laporan_model->get_summary_gaji($bulan, $tahun);
        $data['statistik_kehadiran'] = $this->Laporan_model->get_statistik_kehadiran($bulan, $tahun);
        $data['statistik_karyawan'] = $this->Laporan_model->get_statistik_karyawan();
        
        $this->load->view('templates/header', $data);
        $this->load->view('laporan/index', $data);
        $this->load->view('templates/footer');
    }
    
    // =========================================================================
    // LAPORAN GAJI
    // =========================================================================
    
    public function gaji() {
        $data['title'] = 'Laporan Gaji';
        $data['active_menu'] = 'laporan';
        $data['active_submenu'] = 'gaji';
        
        $bulan = $this->input->get('bulan') ?: date('m');
        $tahun = $this->input->get('tahun') ?: date('Y');
        
        $filters = array_filter([
            'karyawan_id' => $this->input->get('karyawan_id'),
            'divisi_id' => $this->input->get('divisi_id'),
            'status' => $this->input->get('status'),
            'status_karyawan' => $this->input->get('status_karyawan')
        ]);
        
        $data['laporan'] = $this->Laporan_model->get_laporan_gaji($bulan, $tahun, $filters);
        $data['summary'] = $this->Laporan_model->get_summary_gaji($bulan, $tahun);
        $data['gaji_per_divisi'] = $this->Laporan_model->get_gaji_per_divisi($bulan, $tahun);
        
        $data['divisi_list'] = $this->Laporan_model->get_divisi_dropdown();
        $data['karyawan_list'] = $this->Laporan_model->get_karyawan_dropdown();
        $data['tahun_list'] = $this->Laporan_model->get_tahun_dropdown();
        
        $data['filter_bulan'] = $bulan;
        $data['filter_tahun'] = $tahun;
        $data['filters'] = $filters;
        
        $this->load->view('templates/header', $data);
        $this->load->view('laporan/gaji', $data);
        $this->load->view('templates/footer');
    }
    
    public function slip_gaji($penggajian_id) {
        $data['title'] = 'Slip Gaji';
        $data['active_menu'] = 'laporan';
        $data['active_submenu'] = 'gaji';
        
        $data['slip'] = $this->Laporan_model->get_slip_gaji($penggajian_id);
        
        if (!$data['slip']) {
            $this->session->set_flashdata('error', 'Data slip gaji tidak ditemukan');
            redirect('laporan/gaji');
        }
        
        $this->load->view('templates/header', $data);
        $this->load->view('laporan/slip_gaji', $data);
        $this->load->view('templates/footer');
    }
    
    public function print_slip_gaji($penggajian_id) {
        $data['slip'] = $this->Laporan_model->get_slip_gaji($penggajian_id);
        
        if (!$data['slip']) {
            show_404();
        }
        
        $this->load->view('laporan/print_slip_gaji', $data);
    }
    
    /**
     * Export Laporan Gaji ke Excel (PhpSpreadsheet)
     */
    public function export_gaji() {
        $bulan = $this->input->get('bulan') ?: date('m');
        $tahun = $this->input->get('tahun') ?: date('Y');
        
        $data = $this->Laporan_model->get_laporan_gaji($bulan, $tahun);
        $summary = $this->Laporan_model->get_summary_gaji($bulan, $tahun);
        
        $periode = $this->_get_nama_bulan($bulan) . ' ' . $tahun;
        
        // Create Excel
        $this->excel_export->create('LAPORAN GAJI', 'Periode: ' . $periode);
        $this->excel_export->addEmptyRow();
        
        // Headers
        $this->excel_export->setHeaders([
            'No', 'NIK', 'Nama Karyawan', 'Divisi', 'Gaji Pokok', 
            'Bonus Omset', 'Uang Bensin', 'Uang Bersih Alat', 
            'Bonus Tidak Libur', 'Potongan', 'Gaji Bersih', 'Status'
        ]);
        
        // Data rows
        $no = 1;
        $total_gaji_pokok = 0;
        $total_bonus = 0;
        $total_bensin = 0;
        $total_bersih_alat = 0;
        $total_bonus_tidak_libur = 0;
        $total_potongan = 0;
        $total_gaji_bersih = 0;
        
        foreach ($data as $row) {
            $this->excel_export->addRow([
                $no++,
                $row->nik,
                $row->nama_lengkap,
                $row->nama_divisi,
                $row->gaji_pokok_bersih ?? 0,
                $row->bonus_omset ?? 0,
                $row->total_uang_bensin ?? 0,
                $row->uang_bersih_alat ?? 0,
                $row->bonus_tidak_libur ?? 0,
                $row->total_potongan ?? 0,
                $row->gaji_bersih ?? 0,
                ucfirst($row->status ?? 'pending')
            ]);
            
            $total_gaji_pokok += $row->gaji_pokok_bersih ?? 0;
            $total_bonus += $row->bonus_omset ?? 0;
            $total_bensin += $row->total_uang_bensin ?? 0;
            $total_bersih_alat += $row->uang_bersih_alat ?? 0;
            $total_bonus_tidak_libur += $row->bonus_tidak_libur ?? 0;
            $total_potongan += $row->total_potongan ?? 0;
            $total_gaji_bersih += $row->gaji_bersih ?? 0;
        }
        
        // Footer
        $this->excel_export->addFooter([
            '', '', '', 'TOTAL',
            $total_gaji_pokok,
            $total_bonus,
            $total_bensin,
            $total_bersih_alat,
            $total_bonus_tidak_libur,
            $total_potongan,
            $total_gaji_bersih,
            ''
        ]);
        
        // Formatting
        $this->excel_export->autoSizeColumns(12);
        $this->excel_export->formatCurrency([5, 6, 7, 8, 9, 10, 11]);
        $this->excel_export->centerColumns([1, 2, 12]);
        
        // Download
        $filename = 'Laporan_Gaji_' . $this->_get_nama_bulan($bulan) . '_' . $tahun . '.xlsx';
        $this->excel_export->download($filename);
    }
    
    // =========================================================================
    // LAPORAN KEHADIRAN
    // =========================================================================
    
    public function kehadiran() {
        $data['title'] = 'Laporan Kehadiran';
        $data['active_menu'] = 'laporan';
        $data['active_submenu'] = 'kehadiran';
        
        $bulan = $this->input->get('bulan') ?: date('m');
        $tahun = $this->input->get('tahun') ?: date('Y');
        
        $filters = array_filter([
            'karyawan_id' => $this->input->get('karyawan_id'),
            'divisi_id' => $this->input->get('divisi_id'),
            'status_karyawan' => $this->input->get('status_karyawan') ?: 'aktif'
        ]);
        
        $data['laporan'] = $this->Laporan_model->get_rekap_kehadiran($bulan, $tahun, $filters);
        $data['statistik'] = $this->Laporan_model->get_statistik_kehadiran($bulan, $tahun);
        
        $data['divisi_list'] = $this->Laporan_model->get_divisi_dropdown();
        $data['karyawan_list'] = $this->Laporan_model->get_karyawan_dropdown();
        $data['tahun_list'] = $this->Laporan_model->get_tahun_dropdown();
        
        $data['status_options'] = [
            'kerja' => 'Kerja', 'sakit' => 'Sakit', 'izin' => 'Izin',
            'alpha' => 'Alpha', 'libur_massal' => 'Libur Massal'
        ];
        
        $data['filter_bulan'] = $bulan;
        $data['filter_tahun'] = $tahun;
        $data['filters'] = $filters;
        
        $this->load->view('templates/header', $data);
        $this->load->view('laporan/kehadiran', $data);
        $this->load->view('templates/footer');
    }
    
    public function kehadiran_harian() {
        $data['title'] = 'Kehadiran Harian';
        $data['active_menu'] = 'laporan';
        $data['active_submenu'] = 'kehadiran';
        
        $tanggal = $this->input->get('tanggal') ?: date('Y-m-d');
        
        $filters = array_filter([
            'divisi_id' => $this->input->get('divisi_id'),
            'lapak_id' => $this->input->get('lapak_id')
        ]);
        
        $data['laporan'] = $this->Laporan_model->get_kehadiran_harian($tanggal, $filters);
        $data['divisi_list'] = $this->Laporan_model->get_divisi_dropdown();
        $data['lapak_list'] = $this->Laporan_model->get_lapak_dropdown();
        
        $data['status_options'] = [
            'kerja' => 'Kerja', 'sakit' => 'Sakit', 'izin' => 'Izin',
            'alpha' => 'Alpha', 'libur_massal' => 'Libur Massal', 'belum_absen' => 'Belum Absen'
        ];
        
        $data['status_badges'] = [
            'kerja' => 'success', 'sakit' => 'warning', 'izin' => 'primary',
            'alpha' => 'danger', 'libur_massal' => 'info', 'belum_absen' => 'secondary'
        ];
        
        $data['filter_tanggal'] = $tanggal;
        $data['filters'] = $filters;
        
        $this->load->view('templates/header', $data);
        $this->load->view('laporan/kehadiran_harian', $data);
        $this->load->view('templates/footer');
    }
    
    public function kalender_kehadiran($karyawan_id) {
        $data['title'] = 'Kalender Kehadiran';
        $data['active_menu'] = 'laporan';
        $data['active_submenu'] = 'kehadiran';
        
        $bulan = $this->input->get('bulan') ?: date('m');
        $tahun = $this->input->get('tahun') ?: date('Y');
        
        $this->load->model('Karyawan_model');
        $data['karyawan'] = $this->Karyawan_model->get_by_id($karyawan_id);
        
        if (!$data['karyawan']) {
            $this->session->set_flashdata('error', 'Karyawan tidak ditemukan');
            redirect('laporan/kehadiran');
        }
        
        $data['kalender'] = $this->Laporan_model->get_kalender_kehadiran($karyawan_id, $bulan, $tahun);
        
        $data['status_badges'] = [
            'kerja' => 'success', 'sakit' => 'warning', 'izin' => 'primary',
            'alpha' => 'danger', 'libur_massal' => 'info'
        ];
        
        $data['filter_bulan'] = $bulan;
        $data['filter_tahun'] = $tahun;
        
        $this->load->view('templates/header', $data);
        $this->load->view('laporan/kalender_kehadiran', $data);
        $this->load->view('templates/footer');
    }
    
    /**
     * Export Laporan Kehadiran ke Excel (PhpSpreadsheet)
     */
    public function export_kehadiran() {
        $bulan = $this->input->get('bulan') ?: date('m');
        $tahun = $this->input->get('tahun') ?: date('Y');
        
        $data = $this->Laporan_model->get_rekap_kehadiran($bulan, $tahun);
        $statistik = $this->Laporan_model->get_statistik_kehadiran($bulan, $tahun);
        
        $periode = $this->_get_nama_bulan($bulan) . ' ' . $tahun;
        
        // Create Excel
        $this->excel_export->create('LAPORAN KEHADIRAN', 'Periode: ' . $periode);
        $this->excel_export->addEmptyRow();
        
        // Summary
        $this->excel_export->addRow(['Total Kerja', $statistik->total_kerja ?? 0]);
        $this->excel_export->addRow(['Total Sakit', $statistik->total_sakit ?? 0]);
        $this->excel_export->addRow(['Total Izin', $statistik->total_izin ?? 0]);
        $this->excel_export->addRow(['Total Alpha', $statistik->total_alpha ?? 0]);
        $this->excel_export->addRow(['Total Libur Massal', $statistik->total_libur_massal ?? 0]);
        $this->excel_export->addEmptyRow();
        
        // Headers
        $this->excel_export->setHeaders([
            'No', 'NIK', 'Nama Karyawan', 'Divisi', 
            'Kerja', 'Sakit', 'Izin', 'Alpha', 'Libur',
            '%', 'Total Omset', 'Bonus', 'Pot. Libur', 'Pot. Alpha'
        ]);
        
        // Data
        $no = 1;
        foreach ($data as $row) {
            $this->excel_export->addRow([
                $no++,
                $row->nik,
                $row->nama_lengkap,
                $row->nama_divisi,
                $row->total_kerja ?? 0,
                $row->total_sakit ?? 0,
                $row->total_izin ?? 0,
                $row->total_alpha ?? 0,
                $row->total_libur_massal ?? 0,
                ($row->persentase_kehadiran ?? 0) . '%',
                $row->total_omset ?? 0,
                $row->bonus_tidak_libur ?? 0,
                $row->potongan_libur ?? 0,
                $row->potongan_alpha ?? 0
            ]);
        }
        
        // Formatting
        $this->excel_export->autoSizeColumns(14);
        $this->excel_export->formatCurrency([11, 12, 13, 14]);
        $this->excel_export->centerColumns([1, 2, 5, 6, 7, 8, 9, 10]);
        
        // Download
        $filename = 'Laporan_Kehadiran_' . $this->_get_nama_bulan($bulan) . '_' . $tahun . '.xlsx';
        $this->excel_export->download($filename);
    }
    
    // =========================================================================
    // LAPORAN BONUS
    // =========================================================================
    
    public function bonus() {
        $data['title'] = 'Laporan Bonus';
        $data['active_menu'] = 'laporan';
        $data['active_submenu'] = 'bonus';
        
        $bulan = $this->input->get('bulan') ?: date('m');
        $tahun = $this->input->get('tahun') ?: date('Y');
        
        $filters = array_filter([
            'karyawan_id' => $this->input->get('karyawan_id'),
            'divisi_id' => $this->input->get('divisi_id'),
            'status_pembayaran' => $this->input->get('status_pembayaran')
        ]);
        
        $data['laporan'] = $this->Laporan_model->get_laporan_bonus($bulan, $tahun, $filters);
        $data['ranking'] = $this->Laporan_model->get_ranking_bonus($bulan, $tahun, 10);
        $data['pencapaian_target'] = $this->Laporan_model->get_pencapaian_target($bulan, $tahun);
        
        $data['divisi_list'] = $this->Laporan_model->get_divisi_dropdown();
        $data['karyawan_list'] = $this->Laporan_model->get_karyawan_dropdown();
        $data['tahun_list'] = $this->Laporan_model->get_tahun_dropdown();
        
        $data['filter_bulan'] = $bulan;
        $data['filter_tahun'] = $tahun;
        $data['filters'] = $filters;
        
        $this->load->view('templates/header', $data);
        $this->load->view('laporan/bonus', $data);
        $this->load->view('templates/footer');
    }
    
    public function trend_bonus($karyawan_id) {
        $tahun = $this->input->get('tahun') ?: date('Y');
        $data = $this->Laporan_model->get_trend_bonus_karyawan($karyawan_id, $tahun);
        
        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'data' => $data]);
    }
    
    /**
     * Export Laporan Bonus ke Excel (PhpSpreadsheet)
     */
    public function export_bonus() {
        $bulan = $this->input->get('bulan') ?: date('m');
        $tahun = $this->input->get('tahun') ?: date('Y');
        
        $data = $this->Laporan_model->get_laporan_bonus($bulan, $tahun);
        $pencapaian = $this->Laporan_model->get_pencapaian_target($bulan, $tahun);
        
        $periode = $this->_get_nama_bulan($bulan) . ' ' . $tahun;
        
        // Create Excel
        $this->excel_export->create('LAPORAN BONUS', 'Periode: ' . $periode);
        $this->excel_export->addEmptyRow();
        
        // Headers
        $this->excel_export->setHeaders([
            'No', 'NIK', 'Nama Karyawan', 'Divisi', 'Lapak',
            'Total Omset', 'Target', 'Pencapaian', 'Level Bonus',
            'Bonus', 'Status'
        ], 'header_warning');
        
        // Data
        $no = 1;
        $total_omset = 0;
        $total_bonus = 0;
        
        foreach ($data as $row) {
            $pencapaian_persen = ($row->target_penjualan ?? 0) > 0 
                ? (($row->total_omset ?? 0) / $row->target_penjualan) * 100 
                : 0;
            
            $this->excel_export->addRow([
                $no++,
                $row->nik,
                $row->nama_lengkap,
                $row->nama_divisi,
                $row->nama_lapak ?? '-',
                $row->total_omset ?? 0,
                $row->target_penjualan ?? 0,
                number_format($pencapaian_persen, 1) . '%',
                $row->level_bonus ?? '-',
                $row->bonus_omset ?? 0,
                ucfirst($row->status_pembayaran ?? 'pending')
            ]);
            
            $total_omset += $row->total_omset ?? 0;
            $total_bonus += $row->bonus_omset ?? 0;
        }
        
        // Footer
        $this->excel_export->addFooter([
            '', '', '', '', 'TOTAL',
            $total_omset, '', '', '',
            $total_bonus, ''
        ]);
        
        // Formatting
        $this->excel_export->autoSizeColumns(11);
        $this->excel_export->formatCurrency([6, 7, 10]);
        $this->excel_export->centerColumns([1, 2, 8, 9, 11]);
        
        // Download
        $filename = 'Laporan_Bonus_' . $this->_get_nama_bulan($bulan) . '_' . $tahun . '.xlsx';
        $this->excel_export->download($filename);
    }
    
    // =========================================================================
    // LAPORAN PINJAMAN
    // =========================================================================
    
    public function pinjaman() {
        $data['title'] = 'Laporan Pinjaman';
        $data['active_menu'] = 'laporan';
        $data['active_submenu'] = 'pinjaman';
        
        $filters = array_filter([
            'karyawan_id' => $this->input->get('karyawan_id'),
            'status' => $this->input->get('status') ?: 'aktif',
            'periode_awal' => $this->input->get('periode_awal'),
            'periode_akhir' => $this->input->get('periode_akhir')
        ]);
        
        $data['laporan'] = $this->Laporan_model->get_daftar_pinjaman($filters);
        $data['pinjaman_aktif'] = $this->Laporan_model->get_pinjaman_aktif();
        $data['piutang_karyawan'] = $this->Laporan_model->get_total_piutang_karyawan();
        
        $data['karyawan_list'] = $this->Laporan_model->get_karyawan_dropdown();
        $data['filters'] = $filters;
        
        $this->load->view('templates/header', $data);
        $this->load->view('laporan/pinjaman', $data);
        $this->load->view('templates/footer');
    }
    
    public function history_cicilan($pinjaman_id) {
        $data['title'] = 'History Cicilan';
        $data['active_menu'] = 'laporan';
        $data['active_submenu'] = 'pinjaman';
        
        $data['pinjaman'] = $this->Laporan_model->get_history_cicilan($pinjaman_id);
        
        if (!$data['pinjaman']) {
            $this->session->set_flashdata('error', 'Data pinjaman tidak ditemukan');
            redirect('laporan/pinjaman');
        }
        
        $this->load->view('templates/header', $data);
        $this->load->view('laporan/history_cicilan', $data);
        $this->load->view('templates/footer');
    }
    
    public function jadwal_cicilan() {
        $data['title'] = 'Jadwal Cicilan';
        $data['active_menu'] = 'laporan';
        $data['active_submenu'] = 'pinjaman';
        
        $bulan = $this->input->get('bulan') ?: date('m');
        $tahun = $this->input->get('tahun') ?: date('Y');
        
        $data['jadwal'] = $this->Laporan_model->get_jadwal_cicilan($bulan, $tahun);
        $data['filter_bulan'] = $bulan;
        $data['filter_tahun'] = $tahun;
        
        $this->load->view('templates/header', $data);
        $this->load->view('laporan/jadwal_cicilan', $data);
        $this->load->view('templates/footer');
    }
    
    /**
     * Export Laporan Pinjaman ke Excel (PhpSpreadsheet)
     */
    public function export_pinjaman() {
        $filters = ['status' => $this->input->get('status') ?: 'aktif'];
        
        $data = $this->Laporan_model->get_daftar_pinjaman($filters);
        $piutang = $this->Laporan_model->get_total_piutang_karyawan();
        
        // Create Excel
        $this->excel_export->create('LAPORAN PINJAMAN', 'Status: ' . ucfirst($filters['status']));
        $this->excel_export->addEmptyRow();
        
        // Headers
        $this->excel_export->setHeaders([
            'No', 'No. Pinjaman', 'NIK', 'Nama Karyawan', 'Tgl Pengajuan',
            'Jumlah Pinjaman', 'Cicilan/Bulan', 'Tenor', 'Terbayar',
            'Sisa Pinjaman', 'Progress', 'Status'
        ], 'header_danger');
        
        // Data
        $no = 1;
        $total_pinjaman = 0;
        $total_sisa = 0;
        
        foreach ($data as $row) {
            $progress = ($row->jumlah_pinjaman ?? 0) > 0 
                ? (($row->jumlah_pinjaman - ($row->sisa_pinjaman ?? 0)) / $row->jumlah_pinjaman) * 100 
                : 0;
            
            $this->excel_export->addRow([
                $no++,
                $row->no_pinjaman ?? '-',
                $row->nik,
                $row->nama_lengkap,
                date('d/m/Y', strtotime($row->tanggal_pengajuan ?? $row->created_at ?? 'now')),
                $row->jumlah_pinjaman ?? 0,
                $row->cicilan_per_bulan ?? 0,
                $row->tenor ?? 0,
                $row->cicilan_terbayar ?? 0,
                $row->sisa_pinjaman ?? 0,
                number_format($progress, 1) . '%',
                ucfirst($row->status ?? 'pending')
            ]);
            
            $total_pinjaman += $row->jumlah_pinjaman ?? 0;
            $total_sisa += $row->sisa_pinjaman ?? 0;
        }
        
        // Footer
        $this->excel_export->addFooter([
            '', '', '', '', 'TOTAL',
            $total_pinjaman, '', '', '',
            $total_sisa, '', ''
        ]);
        
        // Formatting
        $this->excel_export->autoSizeColumns(12);
        $this->excel_export->formatCurrency([6, 7, 10]);
        $this->excel_export->centerColumns([1, 2, 3, 5, 8, 9, 11, 12]);
        
        // Download
        $filename = 'Laporan_Pinjaman_' . ucfirst($filters['status']) . '_' . date('Ymd') . '.xlsx';
        $this->excel_export->download($filename);
    }
    
    // =========================================================================
    // LAPORAN LAPAK
    // =========================================================================
    
    public function lapak() {
        $data['title'] = 'Laporan Lapak';
        $data['active_menu'] = 'laporan';
        $data['active_submenu'] = 'lapak';
        
        $bulan = $this->input->get('bulan') ?: date('m');
        $tahun = $this->input->get('tahun') ?: date('Y');
        
        $data['ranking'] = $this->Laporan_model->get_ranking_lapak($bulan, $tahun);
        $data['biaya_operasional'] = $this->Laporan_model->get_biaya_operasional_lapak($bulan, $tahun);
        $data['profit'] = $this->Laporan_model->get_profit_lapak($bulan, $tahun);
        
        $data['lapak_list'] = $this->Laporan_model->get_lapak_dropdown();
        $data['tahun_list'] = $this->Laporan_model->get_tahun_dropdown();
        
        $data['filter_bulan'] = $bulan;
        $data['filter_tahun'] = $tahun;
        
        $this->load->view('templates/header', $data);
        $this->load->view('laporan/lapak', $data);
        $this->load->view('templates/footer');
    }
    
    public function performa_lapak($lapak_id) {
        $data['title'] = 'Performa Lapak';
        $data['active_menu'] = 'laporan';
        $data['active_submenu'] = 'lapak';
        
        $bulan = $this->input->get('bulan') ?: date('m');
        $tahun = $this->input->get('tahun') ?: date('Y');
        
        $data['lapak'] = $this->Laporan_model->get_performa_lapak($lapak_id, $bulan, $tahun);
        
        if (!$data['lapak']) {
            $this->session->set_flashdata('error', 'Lapak tidak ditemukan');
            redirect('laporan/lapak');
        }
        
        $data['omset_harian'] = $this->Laporan_model->get_omset_lapak_harian($lapak_id, $bulan, $tahun);
        $data['filter_bulan'] = $bulan;
        $data['filter_tahun'] = $tahun;
        
        $this->load->view('templates/header', $data);
        $this->load->view('laporan/performa_lapak', $data);
        $this->load->view('templates/footer');
    }
    
    public function omset_lapak_chart($lapak_id) {
        $bulan = $this->input->get('bulan') ?: date('m');
        $tahun = $this->input->get('tahun') ?: date('Y');
        
        $data = $this->Laporan_model->get_omset_lapak_harian($lapak_id, $bulan, $tahun);
        
        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'data' => $data]);
    }
    
    /**
     * Export Laporan Lapak ke Excel (PhpSpreadsheet)
     */
    public function export_lapak() {
        $bulan = $this->input->get('bulan') ?: date('m');
        $tahun = $this->input->get('tahun') ?: date('Y');
        
        $ranking = $this->Laporan_model->get_ranking_lapak($bulan, $tahun);
        $biaya = $this->Laporan_model->get_biaya_operasional_lapak($bulan, $tahun);
        $profit = $this->Laporan_model->get_profit_lapak($bulan, $tahun);
        
        $periode = $this->_get_nama_bulan($bulan) . ' ' . $tahun;
        
        // Create Excel - Sheet 1: Ranking
        $this->excel_export->create('LAPORAN LAPAK', 'Periode: ' . $periode);
        $this->excel_export->addEmptyRow();
        
        $this->excel_export->addSubtitle('RANKING OMSET LAPAK', 6);
        $this->excel_export->setHeaders([
            'Rank', 'Kode Lapak', 'Nama Lapak', 'Total Omset', 'Kontribusi'
        ], 'header_success');
        
        $total_omset = 0;
        foreach ($ranking as $row) {
            $total_omset += $row->total_omset ?? 0;
        }
        
        $rank = 1;
        foreach ($ranking as $row) {
            $kontribusi = $total_omset > 0 ? (($row->total_omset ?? 0) / $total_omset) * 100 : 0;
            $this->excel_export->addRow([
                $rank++,
                $row->kode_lapak,
                $row->nama_lapak,
                $row->total_omset ?? 0,
                number_format($kontribusi, 1) . '%'
            ]);
        }
        
        $this->excel_export->addFooter(['', '', 'TOTAL', $total_omset, '100%']);
        $this->excel_export->addEmptyRow(2);
        
        // Sheet 1 continued: Biaya Operasional
        $this->excel_export->addSubtitle('BIAYA OPERASIONAL', 6);
        $this->excel_export->setHeaders([
            'No', 'Kode', 'Nama Lapak', 'Uang Bensin', 'Uang Bersih Alat', 'Total Biaya'
        ], 'header_danger');
        
        $no = 1;
        $total_bensin = 0;
        $total_bersih = 0;
        $total_biaya = 0;
        
        foreach ($biaya as $row) {
            $this->excel_export->addRow([
                $no++,
                $row->kode_lapak,
                $row->nama_lapak,
                $row->biaya_bensin ?? 0,
                $row->biaya_uang_bersih_alat ?? 0,
                $row->total_biaya ?? 0
            ]);
            
            $total_bensin += $row->biaya_bensin ?? 0;
            $total_bersih += $row->biaya_uang_bersih_alat ?? 0;
            $total_biaya += $row->total_biaya ?? 0;
        }
        
        $this->excel_export->addFooter(['', '', 'TOTAL', $total_bensin, $total_bersih, $total_biaya]);
        $this->excel_export->addEmptyRow(2);
        
        // Sheet 1 continued: Profit
        $this->excel_export->addSubtitle('PROFIT PER LAPAK', 6);
        $this->excel_export->setHeaders([
            'No', 'Nama Lapak', 'Omset', 'Biaya', 'Profit', 'Margin'
        ], 'header_info');
        
        $no = 1;
        foreach ($profit as $row) {
            $margin = ($row->total_omset ?? 0) > 0 
                ? (($row->profit ?? 0) / $row->total_omset) * 100 
                : 0;
            
            $this->excel_export->addRow([
                $no++,
                $row->nama_lapak,
                $row->total_omset ?? 0,
                $row->total_biaya ?? 0,
                $row->profit ?? 0,
                number_format($margin, 1) . '%'
            ]);
        }
        
        // Formatting
        $this->excel_export->autoSizeColumns(6);
        
        // Download
        $filename = 'Laporan_Lapak_' . $this->_get_nama_bulan($bulan) . '_' . $tahun . '.xlsx';
        $this->excel_export->download($filename);
    }
    
    // =========================================================================
    // LAPORAN KARYAWAN
    // =========================================================================
    
    public function karyawan() {
        $data['title'] = 'Laporan Karyawan';
        $data['active_menu'] = 'laporan';
        $data['active_submenu'] = 'karyawan';
        
        $filters = array_filter([
            'status_karyawan' => $this->input->get('status_karyawan') ?: 'aktif',
            'divisi_id' => $this->input->get('divisi_id'),
            'tanggal_masuk_dari' => $this->input->get('tanggal_masuk_dari'),
            'tanggal_masuk_sampai' => $this->input->get('tanggal_masuk_sampai')
        ]);
        
        $data['laporan'] = $this->Laporan_model->get_daftar_karyawan($filters);
        $data['statistik'] = $this->Laporan_model->get_statistik_karyawan();
        $data['divisi_list'] = $this->Laporan_model->get_divisi_dropdown();
        $data['filters'] = $filters;
        
        $this->load->view('templates/header', $data);
        $this->load->view('laporan/karyawan', $data);
        $this->load->view('templates/footer');
    }
    
    public function profil_karyawan($karyawan_id) {
        $data['title'] = 'Profil Karyawan';
        $data['active_menu'] = 'laporan';
        $data['active_submenu'] = 'karyawan';
        
        $data['karyawan'] = $this->Laporan_model->get_profil_lengkap($karyawan_id);
        
        if (!$data['karyawan']) {
            $this->session->set_flashdata('error', 'Karyawan tidak ditemukan');
            redirect('laporan/karyawan');
        }
        
        $tahun = $this->input->get('tahun') ?: date('Y');
        $data['history_gaji'] = $this->Laporan_model->get_history_gaji($karyawan_id, $tahun);
        $data['trend_bonus'] = $this->Laporan_model->get_trend_bonus_karyawan($karyawan_id, $tahun);
        $data['filter_tahun'] = $tahun;
        
        $this->load->view('templates/header', $data);
        $this->load->view('laporan/profil_karyawan', $data);
        $this->load->view('templates/footer');
    }
    
    public function karyawan_masa_kerja() {
        $data['title'] = 'Karyawan per Masa Kerja';
        $data['active_menu'] = 'laporan';
        $data['active_submenu'] = 'karyawan';
        
        $kategori = $this->input->get('kategori');
        $data['laporan'] = $this->Laporan_model->get_karyawan_by_masa_kerja($kategori);
        
        $data['summary'] = [
            'baru' => count($this->Laporan_model->get_karyawan_by_masa_kerja('baru')),
            '1-3tahun' => count($this->Laporan_model->get_karyawan_by_masa_kerja('1-3tahun')),
            '3-5tahun' => count($this->Laporan_model->get_karyawan_by_masa_kerja('3-5tahun')),
            'senior' => count($this->Laporan_model->get_karyawan_by_masa_kerja('senior'))
        ];
        
        $data['filter_kategori'] = $kategori;
        
        $this->load->view('templates/header', $data);
        $this->load->view('laporan/karyawan_masa_kerja', $data);
        $this->load->view('templates/footer');
    }
    
    /**
     * Export Laporan Karyawan ke Excel (PhpSpreadsheet)
     */
    public function export_karyawan() {
        $filters = ['status_karyawan' => $this->input->get('status_karyawan') ?: 'aktif'];
        
        $data = $this->Laporan_model->get_daftar_karyawan($filters);
        $statistik = $this->Laporan_model->get_statistik_karyawan();
        
        // Create Excel
        $this->excel_export->create('LAPORAN KARYAWAN', 'Status: ' . ucfirst($filters['status_karyawan']));
        $this->excel_export->addEmptyRow();
        
        // Summary
        $this->excel_export->addRow(['Total Aktif', $statistik->total_aktif ?? 0]);
        $this->excel_export->addRow(['Total Non-Aktif', $statistik->total_nonaktif ?? 0]);
        $this->excel_export->addRow(['Total Resign', $statistik->total_resign ?? 0]);
        $this->excel_export->addEmptyRow();
        
        // Headers
        $this->excel_export->setHeaders([
            'No', 'NIK', 'Nama Lengkap', 'Divisi', 'Status', 'Tipe',
            'Tanggal Masuk', 'Masa Kerja', 'Gaji Pokok', 'No. HP'
        ], 'header_info');
        
        // Data
        $no = 1;
        foreach ($data as $row) {
            $masa_kerja = '';
            if (isset($row->masa_kerja_tahun) && $row->masa_kerja_tahun > 0) {
                $masa_kerja .= $row->masa_kerja_tahun . ' thn ';
            }
            if (isset($row->masa_kerja_bulan) && $row->masa_kerja_bulan > 0) {
                $masa_kerja .= $row->masa_kerja_bulan . ' bln';
            }
            if (empty($masa_kerja)) {
                $masa_kerja = 'Baru';
            }
            
            $this->excel_export->addRow([
                $no++,
                $row->nik,
                $row->nama_lengkap,
                $row->nama_divisi,
                ucfirst($row->status ?? 'aktif'),
                ucfirst($row->status_karyawan ?? 'tetap'),
                date('d/m/Y', strtotime($row->tanggal_masuk)),
                trim($masa_kerja),
                $row->gaji_pokok_bulanan ?? 0,
                $row->no_hp ?? '-'
            ]);
        }
        
        // Formatting
        $this->excel_export->autoSizeColumns(10);
        $this->excel_export->formatCurrency([9]);
        $this->excel_export->centerColumns([1, 2, 5, 6, 7, 8]);
        
        // Download
        $filename = 'Laporan_Karyawan_' . ucfirst($filters['status_karyawan']) . '_' . date('Ymd') . '.xlsx';
        $this->excel_export->download($filename);
    }
    
    // =========================================================================
    // REKAP TAHUNAN
    // =========================================================================
    
    public function rekap_tahunan() {
        $data['title'] = 'Rekap Tahunan';
        $data['active_menu'] = 'laporan';
        $data['active_submenu'] = 'rekap_tahunan';
        
        $tahun = $this->input->get('tahun') ?: date('Y');
        
        $data['rekap'] = $this->Laporan_model->get_rekap_tahunan($tahun);
        $data['trend'] = $this->Laporan_model->get_trend_bulanan($tahun);
        $data['top_performer'] = $this->Laporan_model->get_top_performer($tahun, 10);
        
        $data['tahun_list'] = $this->Laporan_model->get_tahun_dropdown();
        $data['filter_tahun'] = $tahun;
        
        $this->load->view('templates/header', $data);
        $this->load->view('laporan/rekap_tahunan', $data);
        $this->load->view('templates/footer');
    }
    
    public function perbandingan_tahun() {
        $data['title'] = 'Perbandingan Tahun';
        $data['active_menu'] = 'laporan';
        $data['active_submenu'] = 'rekap_tahunan';
        
        $tahun1 = $this->input->get('tahun1') ?: (date('Y') - 1);
        $tahun2 = $this->input->get('tahun2') ?: date('Y');
        
        $data['perbandingan'] = $this->Laporan_model->get_perbandingan_tahun($tahun1, $tahun2);
        $data['tahun_list'] = $this->Laporan_model->get_tahun_dropdown();
        $data['filter_tahun1'] = $tahun1;
        $data['filter_tahun2'] = $tahun2;
        
        $this->load->view('templates/header', $data);
        $this->load->view('laporan/perbandingan_tahun', $data);
        $this->load->view('templates/footer');
    }
    
    public function trend_bulanan_chart() {
        $tahun = $this->input->get('tahun') ?: date('Y');
        $data = $this->Laporan_model->get_trend_bulanan($tahun);
        
        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'data' => $data]);
    }
    
    /**
     * Export Rekap Tahunan ke Excel (PhpSpreadsheet)
     */
    public function export_rekap_tahunan() {
        $tahun = $this->input->get('tahun') ?: date('Y');
        
        $rekap = $this->Laporan_model->get_rekap_tahunan($tahun);
        $trend = $this->Laporan_model->get_trend_bulanan($tahun);
        $top_performer = $this->Laporan_model->get_top_performer($tahun, 10);
        
        // Create Excel
        $this->excel_export->create('REKAP TAHUNAN ' . $tahun);
        $this->excel_export->addEmptyRow();
        
        // Summary Section
        $this->excel_export->addSubtitle('RINGKASAN KEUANGAN', 6);
        $this->excel_export->addRow(['Total Omset', $rekap->total_omset ?? 0]);
        $this->excel_export->addRow(['Total Gaji Dibayarkan', $rekap->gaji->total_gaji_bersih ?? 0]);
        $this->excel_export->addRow(['Total Bonus', $rekap->total_bonus ?? 0]);
        $this->excel_export->addRow(['Total Pinjaman', $rekap->pinjaman->total_pinjaman ?? 0]);
        $this->excel_export->addEmptyRow();
        
        // Kehadiran Summary
        $this->excel_export->addSubtitle('RINGKASAN KEHADIRAN', 6);
        $this->excel_export->addRow(['Total Hari Kerja', $rekap->kehadiran->total_kerja ?? 0]);
        $this->excel_export->addRow(['Total Sakit', $rekap->kehadiran->total_sakit ?? 0]);
        $this->excel_export->addRow(['Total Izin', $rekap->kehadiran->total_izin ?? 0]);
        $this->excel_export->addRow(['Total Alpha', $rekap->kehadiran->total_alpha ?? 0]);
        $this->excel_export->addRow(['Total Libur Massal', $rekap->kehadiran->total_libur_massal ?? 0]);
        $this->excel_export->addEmptyRow(2);
        
        // Trend Bulanan
        $this->excel_export->addSubtitle('TREND BULANAN', 7);
        $this->excel_export->setHeaders([
            'Bulan', 'Total Omset', 'Total Gaji', 'Total Bonus', 'Hari Kerja', 'Margin'
        ], 'header_secondary');
        
        $total_omset = 0;
        $total_gaji = 0;
        $total_bonus = 0;
        $total_hadir = 0;
        
        foreach ($trend as $t) {
            $margin = ($t['total_omset'] ?? 0) - ($t['total_gaji'] ?? 0);
            
            $this->excel_export->addRow([
                $t['nama_bulan'],
                $t['total_omset'] ?? 0,
                $t['total_gaji'] ?? 0,
                $t['total_bonus'] ?? 0,
                $t['total_hadir'] ?? 0,
                $margin
            ]);
            
            $total_omset += $t['total_omset'] ?? 0;
            $total_gaji += $t['total_gaji'] ?? 0;
            $total_bonus += $t['total_bonus'] ?? 0;
            $total_hadir += $t['total_hadir'] ?? 0;
        }
        
        $this->excel_export->addFooter([
            'TOTAL', $total_omset, $total_gaji, $total_bonus, 
            $total_hadir, $total_omset - $total_gaji
        ]);
        $this->excel_export->addEmptyRow(2);
        
        // Top Performer
        $this->excel_export->addSubtitle('TOP 10 PERFORMER', 8);
        $this->excel_export->setHeaders([
            'Rank', 'NIK', 'Nama', 'Divisi', 'Total Omset', 'Total Bonus', 'Hari Kerja', 'Alpha'
        ], 'header_success');
        
        $rank = 1;
        foreach ($top_performer as $row) {
            $this->excel_export->addRow([
                $rank++,
                $row->nik,
                $row->nama_lengkap,
                $row->nama_divisi,
                $row->total_omset ?? 0,
                $row->total_bonus ?? 0,
                $row->total_kerja ?? 0,
                $row->total_alpha ?? 0
            ]);
        }
        
        // Formatting
        $this->excel_export->autoSizeColumns(8);
        
        // Download
        $filename = 'Rekap_Tahunan_' . $tahun . '.xlsx';
        $this->excel_export->download($filename);
    }
    
    // =========================================================================
    // AJAX ENDPOINTS
    // =========================================================================
    
    public function ajax_gaji() {
        $bulan = $this->input->post('bulan') ?: date('m');
        $tahun = $this->input->post('tahun') ?: date('Y');
        
        $filters = array_filter([
            'divisi_id' => $this->input->post('divisi_id'),
            'karyawan_id' => $this->input->post('karyawan_id')
        ]);
        
        $data = $this->Laporan_model->get_laporan_gaji($bulan, $tahun, $filters);
        
        $result = [];
        $no = 1;
        foreach ($data as $row) {
            $result[] = [
                'no' => $no++,
                'nik' => $row->nik,
                'nama_lengkap' => $row->nama_lengkap,
                'divisi' => $row->nama_divisi,
                'gaji_pokok' => number_format($row->gaji_pokok_bersih, 0, ',', '.'),
                'bonus' => number_format($row->bonus_omset, 0, ',', '.'),
                'uang_bensin' => number_format($row->total_uang_bensin, 0, ',', '.'),
                'potongan' => number_format($row->total_potongan, 0, ',', '.'),
                'gaji_bersih' => number_format($row->gaji_bersih, 0, ',', '.'),
                'status' => $row->status,
                'action' => '<a href="' . base_url('laporan/slip_gaji/' . $row->id) . '" class="btn btn-sm btn-info"><i class="fa fa-eye"></i></a>'
            ];
        }
        
        header('Content-Type: application/json');
        echo json_encode(['data' => $result]);
    }
    
    public function ajax_kehadiran() {
        $bulan = $this->input->post('bulan') ?: date('m');
        $tahun = $this->input->post('tahun') ?: date('Y');
        
        $filters = array_filter([
            'divisi_id' => $this->input->post('divisi_id'),
            'karyawan_id' => $this->input->post('karyawan_id'),
            'status_karyawan' => $this->input->post('status_karyawan') ?: 'aktif'
        ]);
        
        $data = $this->Laporan_model->get_rekap_kehadiran($bulan, $tahun, $filters);
        
        $result = [];
        $no = 1;
        foreach ($data as $row) {
            $result[] = [
                'no' => $no++,
                'nik' => $row->nik,
                'nama_lengkap' => $row->nama_lengkap,
                'divisi' => $row->nama_divisi,
                'total_kerja' => $row->total_kerja,
                'total_sakit' => $row->total_sakit,
                'total_izin' => $row->total_izin,
                'total_alpha' => $row->total_alpha,
                'total_libur_massal' => $row->total_libur_massal,
                'total_omset' => number_format($row->total_omset, 0, ',', '.'),
                'persentase' => $row->persentase_kehadiran . '%',
                'bonus_tidak_libur' => number_format($row->bonus_tidak_libur, 0, ',', '.'),
                'potongan_libur' => number_format($row->potongan_libur, 0, ',', '.'),
                'potongan_alpha' => number_format($row->potongan_alpha, 0, ',', '.'),
                'action' => '<a href="' . base_url('laporan/kalender_kehadiran/' . $row->karyawan_id) . '?bulan=' . $bulan . '&tahun=' . $tahun . '" class="btn btn-sm btn-info"><i class="fa fa-calendar"></i></a>'
            ];
        }
        
        header('Content-Type: application/json');
        echo json_encode(['data' => $result]);
    }
    
    public function ajax_summary() {
        $bulan = $this->input->post('bulan') ?: date('m');
        $tahun = $this->input->post('tahun') ?: date('Y');
        
        $summary = $this->Laporan_model->get_summary_gaji($bulan, $tahun);
        
        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'data' => $summary]);
    }
    
    public function ajax_statistik_kehadiran() {
        $bulan = $this->input->post('bulan') ?: date('m');
        $tahun = $this->input->post('tahun') ?: date('Y');
        
        $statistik = $this->Laporan_model->get_statistik_kehadiran($bulan, $tahun);
        
        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'data' => $statistik]);
    }
    
    // =========================================================================
    // HELPER METHODS
    // =========================================================================
    
    private function _get_nama_bulan($bulan) {
        $nama_bulan = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret',
            4 => 'April', 5 => 'Mei', 6 => 'Juni',
            7 => 'Juli', 8 => 'Agustus', 9 => 'September',
            10 => 'Oktober', 11 => 'November', 12 => 'Desember'
        ];
        return $nama_bulan[(int)$bulan] ?? '';
    }
    
    private function _format_rupiah($angka) {
        return 'Rp ' . number_format($angka, 0, ',', '.');
    }
    
    private function _get_status_label($status) {
        $labels = [
            'kerja' => 'Kerja', 'sakit' => 'Sakit', 'izin' => 'Izin',
            'alpha' => 'Alpha', 'libur_massal' => 'Libur Massal', 'belum_absen' => 'Belum Absen'
        ];
        return $labels[$status] ?? ucfirst($status);
    }
    
    private function _get_status_badge($status) {
        $badges = [
            'kerja' => 'success', 'sakit' => 'warning', 'izin' => 'primary',
            'alpha' => 'danger', 'libur_massal' => 'info', 'belum_absen' => 'secondary'
        ];
        return $badges[$status] ?? 'secondary';
    }


public function export_all() {
    $bulan = $this->input->get('bulan') ?: date('m');
    $tahun = $this->input->get('tahun') ?: date('Y');
    
    $periode = $this->_get_nama_bulan($bulan) . ' ' . $tahun;
    
    // =============================================
    // SHEET 1: REKAP TAHUNAN
    // =============================================
    $this->excel_export->create('REKAP TAHUNAN ' . $tahun);
    $this->excel_export->getSheet()->setTitle('Rekap Tahunan');
    $this->excel_export->addEmptyRow();
    
    $rekap = $this->Laporan_model->get_rekap_tahunan($tahun);
    
    // Summary Keuangan
    $this->excel_export->addSubtitle('RINGKASAN KEUANGAN TAHUN ' . $tahun, 4);
    $this->excel_export->addEmptyRow();
    $this->excel_export->addRow(['Total Omset', $rekap->total_omset ?? 0]);
    $this->excel_export->addRow(['Total Gaji Dibayarkan', $rekap->gaji->total_gaji_bersih ?? 0]);
    $this->excel_export->addRow(['Total Bonus', $rekap->total_bonus ?? 0]);
    $this->excel_export->addRow(['Total Pinjaman', $rekap->pinjaman->total_pinjaman ?? 0]);
    $this->excel_export->addEmptyRow();
    
    // Summary Kehadiran
    $this->excel_export->addSubtitle('RINGKASAN KEHADIRAN', 4);
    $this->excel_export->addEmptyRow();
    $this->excel_export->addRow(['Total Hari Kerja', $rekap->kehadiran->total_kerja ?? 0]);
    $this->excel_export->addRow(['Total Sakit', $rekap->kehadiran->total_sakit ?? 0]);
    $this->excel_export->addRow(['Total Izin', $rekap->kehadiran->total_izin ?? 0]);
    $this->excel_export->addRow(['Total Alpha', $rekap->kehadiran->total_alpha ?? 0]);
    $this->excel_export->addRow(['Total Libur Massal', $rekap->kehadiran->total_libur_massal ?? 0]);
    
    $this->excel_export->autoSizeColumns(4);
    
    // =============================================
    // SHEET 2: TREND BULANAN
    // =============================================
    $this->excel_export->addSheet('Trend Bulanan');
    $this->excel_export->addTitle('TREND BULANAN TAHUN ' . $tahun, 6);
    $this->excel_export->addEmptyRow();
    
    $trend = $this->Laporan_model->get_trend_bulanan($tahun);
    
    $this->excel_export->setHeaders([
        'Bulan', 'Total Omset', 'Total Gaji', 'Total Bonus', 'Hari Kerja', 'Margin'
    ], 'header_secondary');
    
    $total_omset = 0;
    $total_gaji = 0;
    $total_bonus = 0;
    $total_hadir = 0;
    
    foreach ($trend as $t) {
        $margin = ($t['total_omset'] ?? 0) - ($t['total_gaji'] ?? 0);
        $this->excel_export->addRow([
            $t['nama_bulan'],
            $t['total_omset'] ?? 0,
            $t['total_gaji'] ?? 0,
            $t['total_bonus'] ?? 0,
            $t['total_hadir'] ?? 0,
            $margin
        ]);
        
        $total_omset += $t['total_omset'] ?? 0;
        $total_gaji += $t['total_gaji'] ?? 0;
        $total_bonus += $t['total_bonus'] ?? 0;
        $total_hadir += $t['total_hadir'] ?? 0;
    }
    
    $this->excel_export->addFooter([
        'TOTAL', $total_omset, $total_gaji, $total_bonus, 
        $total_hadir, $total_omset - $total_gaji
    ]);
    
    $this->excel_export->autoSizeColumns(6);
    $this->excel_export->formatCurrency([2, 3, 4, 6]);
    
    // =============================================
    // SHEET 3: TOP PERFORMER
    // =============================================
    $this->excel_export->addSheet('Top Performer');
    $this->excel_export->addTitle('TOP PERFORMER TAHUN ' . $tahun, 8);
    $this->excel_export->addEmptyRow();
    
    $top_performer = $this->Laporan_model->get_top_performer($tahun, 20);
    
    $this->excel_export->setHeaders([
        'Rank', 'NIK', 'Nama', 'Divisi', 'Total Omset', 'Total Bonus', 'Hari Kerja', 'Alpha'
    ], 'header_success');
    
    $rank = 1;
    foreach ($top_performer as $row) {
        $this->excel_export->addRow([
            $rank++,
            $row->nik,
            $row->nama_lengkap,
            $row->nama_divisi,
            $row->total_omset ?? 0,
            $row->total_bonus ?? 0,
            $row->total_kerja ?? 0,
            $row->total_alpha ?? 0
        ]);
    }
    
    $this->excel_export->autoSizeColumns(8);
    $this->excel_export->formatCurrency([5, 6]);
    $this->excel_export->centerColumns([1, 7, 8]);
    
    // =============================================
    // SHEET 4: LAPORAN GAJI
    // =============================================
    $this->excel_export->addSheet('Laporan Gaji');
    $this->excel_export->addTitle('LAPORAN GAJI', 12);
    $this->excel_export->addSubtitle('Periode: ' . $periode, 12);
    $this->excel_export->addEmptyRow();
    
    $data_gaji = $this->Laporan_model->get_laporan_gaji($bulan, $tahun);
    
    $this->excel_export->setHeaders([
        'No', 'NIK', 'Nama Karyawan', 'Divisi', 'Gaji Pokok', 
        'Bonus Omset', 'Uang Bensin', 'Uang Bersih Alat', 
        'Bonus Tidak Libur', 'Potongan', 'Gaji Bersih', 'Status'
    ]);
    
    $no = 1;
    $total_gaji_pokok = 0;
    $total_bonus_gaji = 0;
    $total_bensin = 0;
    $total_bersih_alat = 0;
    $total_bonus_tidak_libur = 0;
    $total_potongan = 0;
    $total_gaji_bersih = 0;
    
    foreach ($data_gaji as $row) {
        $this->excel_export->addRow([
            $no++,
            $row->nik,
            $row->nama_lengkap,
            $row->nama_divisi,
            $row->gaji_pokok_bersih ?? 0,
            $row->bonus_omset ?? 0,
            $row->total_uang_bensin ?? 0,
            $row->uang_bersih_alat ?? 0,
            $row->bonus_tidak_libur ?? 0,
            $row->total_potongan ?? 0,
            $row->gaji_bersih ?? 0,
            ucfirst($row->status ?? 'pending')
        ]);
        
        $total_gaji_pokok += $row->gaji_pokok_bersih ?? 0;
        $total_bonus_gaji += $row->bonus_omset ?? 0;
        $total_bensin += $row->total_uang_bensin ?? 0;
        $total_bersih_alat += $row->uang_bersih_alat ?? 0;
        $total_bonus_tidak_libur += $row->bonus_tidak_libur ?? 0;
        $total_potongan += $row->total_potongan ?? 0;
        $total_gaji_bersih += $row->gaji_bersih ?? 0;
    }
    
    $this->excel_export->addFooter([
        '', '', '', 'TOTAL',
        $total_gaji_pokok, $total_bonus_gaji, $total_bensin, $total_bersih_alat,
        $total_bonus_tidak_libur, $total_potongan, $total_gaji_bersih, ''
    ]);
    
    $this->excel_export->autoSizeColumns(12);
    $this->excel_export->formatCurrency([5, 6, 7, 8, 9, 10, 11]);
    $this->excel_export->centerColumns([1, 2, 12]);
    
    // =============================================
    // SHEET 5: LAPORAN KEHADIRAN
    // =============================================
    $this->excel_export->addSheet('Laporan Kehadiran');
    $this->excel_export->addTitle('LAPORAN KEHADIRAN', 14);
    $this->excel_export->addSubtitle('Periode: ' . $periode, 14);
    $this->excel_export->addEmptyRow();
    
    $data_kehadiran = $this->Laporan_model->get_rekap_kehadiran($bulan, $tahun);
    
    $this->excel_export->setHeaders([
        'No', 'NIK', 'Nama Karyawan', 'Divisi', 
        'Kerja', 'Sakit', 'Izin', 'Alpha', 'Libur',
        '%', 'Total Omset', 'Bonus', 'Pot. Libur', 'Pot. Alpha'
    ], 'header_info');
    
    $no = 1;
    foreach ($data_kehadiran as $row) {
        $this->excel_export->addRow([
            $no++,
            $row->nik,
            $row->nama_lengkap,
            $row->nama_divisi,
            $row->total_kerja ?? 0,
            $row->total_sakit ?? 0,
            $row->total_izin ?? 0,
            $row->total_alpha ?? 0,
            $row->total_libur_massal ?? 0,
            ($row->persentase_kehadiran ?? 0) . '%',
            $row->total_omset ?? 0,
            $row->bonus_tidak_libur ?? 0,
            $row->potongan_libur ?? 0,
            $row->potongan_alpha ?? 0
        ]);
    }
    
    $this->excel_export->autoSizeColumns(14);
    $this->excel_export->formatCurrency([11, 12, 13, 14]);
    $this->excel_export->centerColumns([1, 2, 5, 6, 7, 8, 9, 10]);
    
    // =============================================
    // SHEET 6: LAPORAN BONUS
    // =============================================
    $this->excel_export->addSheet('Laporan Bonus');
    $this->excel_export->addTitle('LAPORAN BONUS', 11);
    $this->excel_export->addSubtitle('Periode: ' . $periode, 11);
    $this->excel_export->addEmptyRow();
    
    $data_bonus = $this->Laporan_model->get_laporan_bonus($bulan, $tahun);
    
    $this->excel_export->setHeaders([
        'No', 'NIK', 'Nama Karyawan', 'Divisi', 'Lapak',
        'Total Omset', 'Target', 'Pencapaian', 'Level Bonus',
        'Bonus', 'Status'
    ], 'header_warning');
    
    $no = 1;
    $total_omset_bonus = 0;
    $total_bonus_dibayar = 0;
    
    foreach ($data_bonus as $row) {
        $pencapaian_persen = ($row->target_penjualan ?? 0) > 0 
            ? (($row->total_omset ?? 0) / $row->target_penjualan) * 100 
            : 0;
        
        $this->excel_export->addRow([
            $no++,
            $row->nik,
            $row->nama_lengkap,
            $row->nama_divisi,
            $row->nama_lapak ?? '-',
            $row->total_omset ?? 0,
            $row->target_penjualan ?? 0,
            number_format($pencapaian_persen, 1) . '%',
            $row->level_bonus ?? '-',
            $row->bonus_omset ?? 0,
            ucfirst($row->status_pembayaran ?? 'pending')
        ]);
        
        $total_omset_bonus += $row->total_omset ?? 0;
        $total_bonus_dibayar += $row->bonus_omset ?? 0;
    }
    
    $this->excel_export->addFooter([
        '', '', '', '', 'TOTAL',
        $total_omset_bonus, '', '', '',
        $total_bonus_dibayar, ''
    ]);
    
    $this->excel_export->autoSizeColumns(11);
    $this->excel_export->formatCurrency([6, 7, 10]);
    $this->excel_export->centerColumns([1, 2, 8, 9, 11]);
    
    // =============================================
    // SHEET 7: LAPORAN PINJAMAN
    // =============================================
    $this->excel_export->addSheet('Laporan Pinjaman');
    $this->excel_export->addTitle('LAPORAN PINJAMAN', 12);
    $this->excel_export->addSubtitle('Data Pinjaman Aktif', 12);
    $this->excel_export->addEmptyRow();
    
    $data_pinjaman = $this->Laporan_model->get_daftar_pinjaman(['status' => 'aktif']);
    
    $this->excel_export->setHeaders([
        'No', 'No. Pinjaman', 'NIK', 'Nama Karyawan', 'Tgl Pengajuan',
        'Jumlah Pinjaman', 'Cicilan/Bulan', 'Tenor', 'Terbayar',
        'Sisa Pinjaman', 'Progress', 'Status'
    ], 'header_danger');
    
    $no = 1;
    $total_pinjaman = 0;
    $total_sisa = 0;
    
    foreach ($data_pinjaman as $row) {
        $progress = ($row->jumlah_pinjaman ?? 0) > 0 
            ? (($row->jumlah_pinjaman - ($row->sisa_pinjaman ?? 0)) / $row->jumlah_pinjaman) * 100 
            : 0;
        
        $this->excel_export->addRow([
            $no++,
            $row->no_pinjaman ?? '-',
            $row->nik,
            $row->nama_lengkap,
            date('d/m/Y', strtotime($row->tanggal_pengajuan ?? $row->created_at ?? 'now')),
            $row->jumlah_pinjaman ?? 0,
            $row->cicilan_per_bulan ?? 0,
            $row->tenor ?? 0,
            $row->cicilan_terbayar ?? 0,
            $row->sisa_pinjaman ?? 0,
            number_format($progress, 1) . '%',
            ucfirst($row->status ?? 'pending')
        ]);
        
        $total_pinjaman += $row->jumlah_pinjaman ?? 0;
        $total_sisa += $row->sisa_pinjaman ?? 0;
    }
    
    $this->excel_export->addFooter([
        '', '', '', '', 'TOTAL',
        $total_pinjaman, '', '', '',
        $total_sisa, '', ''
    ]);
    
    $this->excel_export->autoSizeColumns(12);
    $this->excel_export->formatCurrency([6, 7, 10]);
    $this->excel_export->centerColumns([1, 2, 3, 5, 8, 9, 11, 12]);
    
    // =============================================
    // SHEET 8: LAPORAN LAPAK
    // =============================================
    $this->excel_export->addSheet('Laporan Lapak');
    $this->excel_export->addTitle('LAPORAN LAPAK', 6);
    $this->excel_export->addSubtitle('Periode: ' . $periode, 6);
    $this->excel_export->addEmptyRow();
    
    $ranking_lapak = $this->Laporan_model->get_ranking_lapak($bulan, $tahun);
    $profit_lapak = $this->Laporan_model->get_profit_lapak($bulan, $tahun);
    
    // Ranking Omset
    $this->excel_export->addSubtitle('RANKING OMSET LAPAK', 5);
    $this->excel_export->setHeaders([
        'Rank', 'Kode Lapak', 'Nama Lapak', 'Total Omset', 'Kontribusi'
    ], 'header_success');
    
    $total_omset_lapak = 0;
    foreach ($ranking_lapak as $row) {
        $total_omset_lapak += $row->total_omset ?? 0;
    }
    
    $rank = 1;
    foreach ($ranking_lapak as $row) {
        $kontribusi = $total_omset_lapak > 0 ? (($row->total_omset ?? 0) / $total_omset_lapak) * 100 : 0;
        $this->excel_export->addRow([
            $rank++,
            $row->kode_lapak,
            $row->nama_lapak,
            $row->total_omset ?? 0,
            number_format($kontribusi, 1) . '%'
        ]);
    }
    
    $this->excel_export->addFooter(['', '', 'TOTAL', $total_omset_lapak, '100%']);
    $this->excel_export->addEmptyRow(2);
    
    // Profit per Lapak
    $this->excel_export->addSubtitle('PROFIT PER LAPAK', 6);
    $this->excel_export->setHeaders([
        'No', 'Nama Lapak', 'Omset', 'Biaya', 'Profit', 'Margin'
    ], 'header_info');
    
    $no = 1;
    foreach ($profit_lapak as $row) {
        $margin = ($row->total_omset ?? 0) > 0 
            ? (($row->profit ?? 0) / $row->total_omset) * 100 
            : 0;
        
        $this->excel_export->addRow([
            $no++,
            $row->nama_lapak,
            $row->total_omset ?? 0,
            $row->total_biaya ?? 0,
            $row->profit ?? 0,
            number_format($margin, 1) . '%'
        ]);
    }
    
    $this->excel_export->autoSizeColumns(6);
    
    // =============================================
    // SHEET 9: LAPORAN KARYAWAN
    // =============================================
    $this->excel_export->addSheet('Laporan Karyawan');
    $this->excel_export->addTitle('LAPORAN KARYAWAN', 10);
    $this->excel_export->addSubtitle('Status: Aktif', 10);
    $this->excel_export->addEmptyRow();
    
    $data_karyawan = $this->Laporan_model->get_daftar_karyawan(['status_karyawan' => 'aktif']);
    
    $this->excel_export->setHeaders([
        'No', 'NIK', 'Nama Lengkap', 'Divisi', 'Status', 'Tipe',
        'Tanggal Masuk', 'Masa Kerja', 'Gaji Pokok', 'No. HP'
    ], 'header_info');
    
    $no = 1;
    foreach ($data_karyawan as $row) {
        $masa_kerja = '';
        if (isset($row->masa_kerja_tahun) && $row->masa_kerja_tahun > 0) {
            $masa_kerja .= $row->masa_kerja_tahun . ' thn ';
        }
        if (isset($row->masa_kerja_bulan) && $row->masa_kerja_bulan > 0) {
            $masa_kerja .= $row->masa_kerja_bulan . ' bln';
        }
        if (empty($masa_kerja)) {
            $masa_kerja = 'Baru';
        }
        
        $this->excel_export->addRow([
            $no++,
            $row->nik,
            $row->nama_lengkap,
            $row->nama_divisi,
            ucfirst($row->status ?? 'aktif'),
            ucfirst($row->status_karyawan ?? 'tetap'),
            date('d/m/Y', strtotime($row->tanggal_masuk)),
            trim($masa_kerja),
            $row->gaji_pokok_bulanan ?? 0,
            $row->no_hp ?? '-'
        ]);
    }
    
    $this->excel_export->autoSizeColumns(10);
    $this->excel_export->formatCurrency([9]);
    $this->excel_export->centerColumns([1, 2, 5, 6, 7, 8]);
    
    // =============================================
    // SET ACTIVE SHEET KE PERTAMA & DOWNLOAD
    // =============================================
    $this->excel_export->setActiveSheet(0);
    
    $filename = 'Laporan_Lengkap_' . $this->_get_nama_bulan($bulan) . '_' . $tahun . '.xlsx';
    $this->excel_export->download($filename);
}

/**
 * Export Rekap Bulanan dalam Satu File Excel (Multiple Sheets)
 * Versi ringkas untuk satu bulan
 */
public function export_bulanan() {
    $bulan = $this->input->get('bulan') ?: date('m');
    $tahun = $this->input->get('tahun') ?: date('Y');
    
    $periode = $this->_get_nama_bulan($bulan) . ' ' . $tahun;
    
    // =============================================
    // SHEET 1: SUMMARY
    // =============================================
    $this->excel_export->create('LAPORAN BULANAN');
    $this->excel_export->getSheet()->setTitle('Summary');
    
    $this->excel_export->addTitle('LAPORAN BULANAN', 4);
    $this->excel_export->addSubtitle('Periode: ' . $periode, 4);
    $this->excel_export->addEmptyRow();
    
    $summary = $this->Laporan_model->get_summary_gaji($bulan, $tahun);
    $statistik = $this->Laporan_model->get_statistik_kehadiran($bulan, $tahun);
    
    $this->excel_export->addSubtitle('RINGKASAN GAJI', 4);
    $this->excel_export->addRow(['Total Gaji Dibayarkan', $summary->total_gaji_bersih ?? 0]);
    $this->excel_export->addRow(['Jumlah Karyawan', $summary->jumlah_karyawan ?? 0]);
    $this->excel_export->addRow(['Rata-rata Gaji', $summary->rata_rata_gaji ?? 0]);
    $this->excel_export->addEmptyRow();
    
    $this->excel_export->addSubtitle('RINGKASAN KEHADIRAN', 4);
    $this->excel_export->addRow(['Total Kerja', $statistik->total_kerja ?? 0]);
    $this->excel_export->addRow(['Total Sakit', $statistik->total_sakit ?? 0]);
    $this->excel_export->addRow(['Total Izin', $statistik->total_izin ?? 0]);
    $this->excel_export->addRow(['Total Alpha', $statistik->total_alpha ?? 0]);
    
    $this->excel_export->autoSizeColumns(4);
    
    // =============================================
    // SHEET 2: GAJI
    // =============================================
    $this->excel_export->addSheet('Gaji');
    $data_gaji = $this->Laporan_model->get_laporan_gaji($bulan, $tahun);
    
    $this->excel_export->addTitle('LAPORAN GAJI - ' . $periode, 11);
    $this->excel_export->addEmptyRow();
    
    $this->excel_export->setHeaders([
        'No', 'NIK', 'Nama', 'Divisi', 'Gaji Pokok', 
        'Bonus', 'Uang Bensin', 'Uang Bersih Alat', 
        'Potongan', 'Gaji Bersih', 'Status'
    ]);
    
    $no = 1;
    foreach ($data_gaji as $row) {
        $this->excel_export->addRow([
            $no++,
            $row->nik,
            $row->nama_lengkap,
            $row->nama_divisi,
            $row->gaji_pokok_bersih ?? 0,
            $row->bonus_omset ?? 0,
            $row->total_uang_bensin ?? 0,
            $row->uang_bersih_alat ?? 0,
            $row->total_potongan ?? 0,
            $row->gaji_bersih ?? 0,
            ucfirst($row->status ?? 'pending')
        ]);
    }
    
    $this->excel_export->autoSizeColumns(11);
    $this->excel_export->formatCurrency([5, 6, 7, 8, 9, 10]);
    
    // =============================================
    // SHEET 3: KEHADIRAN
    // =============================================
    $this->excel_export->addSheet('Kehadiran');
    $data_kehadiran = $this->Laporan_model->get_rekap_kehadiran($bulan, $tahun);
    
    $this->excel_export->addTitle('LAPORAN KEHADIRAN - ' . $periode, 10);
    $this->excel_export->addEmptyRow();
    
    $this->excel_export->setHeaders([
        'No', 'NIK', 'Nama', 'Divisi', 
        'Kerja', 'Sakit', 'Izin', 'Alpha', 'Libur', '%'
    ], 'header_info');
    
    $no = 1;
    foreach ($data_kehadiran as $row) {
        $this->excel_export->addRow([
            $no++,
            $row->nik,
            $row->nama_lengkap,
            $row->nama_divisi,
            $row->total_kerja ?? 0,
            $row->total_sakit ?? 0,
            $row->total_izin ?? 0,
            $row->total_alpha ?? 0,
            $row->total_libur_massal ?? 0,
            ($row->persentase_kehadiran ?? 0) . '%'
        ]);
    }
    
    $this->excel_export->autoSizeColumns(10);
    $this->excel_export->centerColumns([1, 5, 6, 7, 8, 9, 10]);
    
    // =============================================
    // SHEET 4: BONUS
    // =============================================
    $this->excel_export->addSheet('Bonus');
    $data_bonus = $this->Laporan_model->get_laporan_bonus($bulan, $tahun);
    
    $this->excel_export->addTitle('LAPORAN BONUS - ' . $periode, 8);
    $this->excel_export->addEmptyRow();
    
    $this->excel_export->setHeaders([
        'No', 'NIK', 'Nama', 'Lapak', 'Omset', 'Target', 'Pencapaian', 'Bonus'
    ], 'header_warning');
    
    $no = 1;
    foreach ($data_bonus as $row) {
        $pencapaian = ($row->target_penjualan ?? 0) > 0 
            ? (($row->total_omset ?? 0) / $row->target_penjualan) * 100 
            : 0;
        
        $this->excel_export->addRow([
            $no++,
            $row->nik,
            $row->nama_lengkap,
            $row->nama_lapak ?? '-',
            $row->total_omset ?? 0,
            $row->target_penjualan ?? 0,
            number_format($pencapaian, 1) . '%',
            $row->bonus_omset ?? 0
        ]);
    }
    
    $this->excel_export->autoSizeColumns(8);
    $this->excel_export->formatCurrency([5, 6, 8]);
    
    // =============================================
    // SET ACTIVE SHEET & DOWNLOAD
    // =============================================
    $this->excel_export->setActiveSheet(0);
    
    $filename = 'Laporan_Bulanan_' . $this->_get_nama_bulan($bulan) . '_' . $tahun . '.xlsx';
    $this->excel_export->download($filename);
}
}