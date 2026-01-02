<?php
defined('BASEPATH') OR exit('No direct script access allowed');
require FCPATH . 'vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

/**
 * Uang_bersih_alat Controller
 * SYNCHRONIZED dengan Uang_bersih_alat_model
 * 
 * @version 1.1 - Fixed duplicate validation
 * @update  22 Desember 2025
 * 
 * PERUBAHAN v1.1:
 * - Validasi duplikat sekarang per KARYAWAN per BULAN (bukan per Lapak+Karyawan)
 * - 1 karyawan hanya boleh dapat uang bersih alat 1x per bulan
 * - Menggunakan is_exists_by_karyawan() dari model
 */
class Uang_bersih_alat extends CI_Controller {

    public $data = [];

    public function __construct()
    {
        parent::__construct();
        
        $this->data = [];
        
        if (!$this->session->userdata('logged_in')) {
            redirect('auth/login');
        }
        
        // Load model utama
        $this->load->model('Uang_bersih_alat_model');
        
        // Load library & helper
        $this->load->library('form_validation');
        $this->load->helper(['url', 'form']);
        
        // Array nama bulan
        $this->data['nama_bulan'] = [
            '', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
        ];
    }

    // ==========================================
    // SECTION 1: CRUD OPERATIONS
    // ==========================================

    /**
     * Index - Daftar uang bersih alat per periode
     */
    public function index()
    {
        $bulan = $this->input->get('bulan') ?: date('m');
        $tahun = $this->input->get('tahun') ?: date('Y');
        
        // Build filter
        $filter = [
            'bulan' => $bulan,
            'tahun' => $tahun,
            'lapak_id' => $this->input->get('lapak_id'),
            'karyawan_id' => $this->input->get('karyawan_id'),
            'divisi_id' => $this->input->get('divisi_id'),
            'search' => $this->input->get('search'),
            'aktif_only' => true
        ];
        // Remove empty values
        $filter = array_filter($filter, function($v) { return $v !== null && $v !== ''; });

        // Get data dari model
        $this->data['uang_bersih_alat'] = $this->Uang_bersih_alat_model->get_all($filter);
        $this->data['filter'] = $filter;
        $this->data['statistics'] = $this->Uang_bersih_alat_model->get_statistics($bulan, $tahun);
        
        // Get dropdown untuk filter
        $this->data['lapak_list'] = $this->_get_lapak_dropdown();
        $this->data['karyawan_list'] = $this->_get_karyawan_dropdown();
        $this->data['divisi_list'] = $this->_get_divisi_dropdown();
        $this->data['nominal_default'] = $this->_get_setting_uang_bersih_alat();
        
        // View data
        $this->data['page_title'] = 'Uang Bersih Alat Per Lapak';
        $this->data['breadcrumb'] = ['Lapak', 'Uang Bersih Alat'];

        $this->load->view('templates/header', $this->data);
        $this->load->view('uang_bersih_alat/index', $this->data);
        $this->load->view('templates/footer', $this->data);
    }

    /**
     * Tambah uang bersih alat - Mode Single
     * UPDATED v1.1: Validasi per karyawan per bulan
     */
    public function add()
    {
        $this->_set_validation_rules();

        if ($this->form_validation->run() == FALSE) {
            // Data untuk form
            $this->data['lapak_list'] = $this->_get_lapak_dropdown();
            $this->data['nominal_default'] = $this->_get_setting_uang_bersih_alat();
            
            // Pre-select dari parameter
            $selected_lapak = $this->input->get('lapak_id');
            $selected_bulan = $this->input->get('bulan') ?: date('m');
            $selected_tahun = $this->input->get('tahun') ?: date('Y');
            
            $this->data['selected_lapak'] = $selected_lapak;
            $this->data['selected_bulan'] = $selected_bulan;
            $this->data['selected_tahun'] = $selected_tahun;
            
            // Load karyawan berdasarkan lapak yang dipilih (dengan status already_exists)
            $this->data['karyawan_list'] = [];
            if ($selected_lapak) {
                $this->data['karyawan_list'] = $this->_get_karyawan_by_lapak_with_status(
                    $selected_lapak, $selected_bulan, $selected_tahun
                );
            }

            // View data
            $this->data['page_title'] = 'Tambah Uang Bersih Alat';
            $this->data['breadcrumb'] = ['Lapak', 'Uang Bersih Alat', 'Tambah'];

            $this->load->view('templates/header', $this->data);
            $this->load->view('uang_bersih_alat/add', $this->data);
            $this->load->view('templates/footer', $this->data);
        } else {
            $lapak_id = $this->input->post('lapak_id');
            $karyawan_id = $this->input->post('karyawan_id');
            $bulan = $this->input->post('bulan');
            $tahun = $this->input->post('tahun');
            
            // Validasi penugasan - karyawan harus ditugaskan di lapak tersebut
            if (!$this->_is_valid_penugasan($lapak_id, $karyawan_id)) {
                $this->session->set_flashdata('error', 'Karyawan tidak ditugaskan di lapak yang dipilih! Silakan pilih kombinasi yang sesuai dengan data penugasan.');
                redirect('uang_bersih_alat/add?bulan=' . $bulan . '&tahun=' . $tahun);
                return;
            }
            
            // =====================================================
            // UPDATED v1.1: Cek duplikat PER KARYAWAN PER BULAN
            // Bukan lagi per lapak+karyawan+bulan
            // =====================================================
            if ($this->Uang_bersih_alat_model->is_exists_by_karyawan($karyawan_id, $bulan, $tahun)) {
                // Get info data yang sudah ada
                $existing = $this->Uang_bersih_alat_model->get_existing_by_karyawan($karyawan_id, $bulan, $tahun);
                $existing_lapak = $existing ? $existing->nama_lapak : 'Unknown';
                
                $this->session->set_flashdata('error', 
                    'Karyawan ini sudah memiliki data uang bersih alat di bulan ' . 
                    $this->data['nama_bulan'][(int)$bulan] . ' ' . $tahun . 
                    ' (di Lapak: ' . $existing_lapak . '). ' .
                    'Setiap karyawan hanya boleh mendapat uang bersih alat 1x per bulan!'
                );
                redirect('uang_bersih_alat/add?lapak_id=' . $lapak_id . '&bulan=' . $bulan . '&tahun=' . $tahun);
                return;
            }

            // Prepare data
            $insert_data = [
                'lapak_id' => $lapak_id,
                'karyawan_id' => $karyawan_id,
                'bulan' => $bulan,
                'tahun' => $tahun,
                'jumlah' => $this->input->post('jumlah'),
                'keterangan' => $this->input->post('keterangan'),
                'created_by' => $this->session->userdata('user_id')
            ];

            // Insert data menggunakan model
            $result = $this->Uang_bersih_alat_model->insert($insert_data);

            if ($result) {
                $this->session->set_flashdata('success', 'Data uang bersih alat berhasil ditambahkan!');
                redirect('uang_bersih_alat?bulan=' . $bulan . '&tahun=' . $tahun);
            } else {
                $this->session->set_flashdata('error', 'Gagal menambahkan data uang bersih alat!');
                redirect('uang_bersih_alat/add');
            }
        }
    }

    /**
     * Edit uang bersih alat
     * UPDATED v1.1: Validasi per karyawan per bulan
     */
   public function edit($id)
{
    // Get data menggunakan model
    $this->data['uba'] = $this->Uang_bersih_alat_model->get_by_id($id);

    if (!$this->data['uba']) {
        $this->session->set_flashdata('error', 'Data uang bersih alat tidak ditemukan!');
        redirect('uang_bersih_alat');
    }

    $this->_set_validation_rules($id);

    if ($this->form_validation->run() == FALSE) {
        // =====================================================
        // FIXED: Gunakan _get_lapak_list() dan _get_karyawan_list()
        // yang mengembalikan array of objects
        // =====================================================
        $this->data['lapak_list'] = $this->_get_lapak_list();          // FIXED!
        $this->data['karyawan_list'] = $this->_get_karyawan_list();    // FIXED!
        $this->data['nominal_default'] = $this->_get_setting_uang_bersih_alat();

        // View data
        $this->data['page_title'] = 'Edit Uang Bersih Alat';
        $this->data['breadcrumb'] = ['Lapak', 'Uang Bersih Alat', 'Edit'];

        $this->load->view('templates/header', $this->data);
        $this->load->view('uang_bersih_alat/edit', $this->data);
        $this->load->view('templates/footer', $this->data);
    } else {
        $lapak_id = $this->input->post('lapak_id');
        $karyawan_id = $this->input->post('karyawan_id');
        $bulan = $this->input->post('bulan');
        $tahun = $this->input->post('tahun');
        
        // Cek duplikat PER KARYAWAN PER BULAN (exclude current ID)
        if ($this->Uang_bersih_alat_model->is_exists_by_karyawan($karyawan_id, $bulan, $tahun, $id)) {
            $existing = $this->Uang_bersih_alat_model->get_existing_by_karyawan($karyawan_id, $bulan, $tahun);
            $existing_lapak = $existing ? $existing->nama_lapak : 'Unknown';
            
            $this->session->set_flashdata('error', 
                'Karyawan ini sudah memiliki data uang bersih alat di bulan ' . 
                $this->data['nama_bulan'][(int)$bulan] . ' ' . $tahun . 
                ' (di Lapak: ' . $existing_lapak . ')!'
            );
            redirect('uang_bersih_alat/edit/' . $id);
            return;
        }

        // Prepare data
        $update_data = [
            'lapak_id' => $lapak_id,
            'karyawan_id' => $karyawan_id,
            'bulan' => $bulan,
            'tahun' => $tahun,
            'jumlah' => $this->input->post('jumlah'),
            'keterangan' => $this->input->post('keterangan')
        ];

        // Update menggunakan model
        $result = $this->Uang_bersih_alat_model->update($id, $update_data);

        if ($result) {
            $this->session->set_flashdata('success', 'Data uang bersih alat berhasil diupdate!');
            redirect('uang_bersih_alat?bulan=' . $bulan . '&tahun=' . $tahun);
        } else {
            $this->session->set_flashdata('error', 'Gagal mengupdate data uang bersih alat!');
            redirect('uang_bersih_alat/edit/' . $id);
        }
    }
}

    /**
     * Detail uang bersih alat
     */
    public function detail($id)
    {
        // Get data menggunakan model
        $this->data['uba'] = $this->Uang_bersih_alat_model->get_by_id($id);

        if (!$this->data['uba']) {
            $this->session->set_flashdata('error', 'Data uang bersih alat tidak ditemukan!');
            redirect('uang_bersih_alat');
        }

        // Get riwayat karyawan menggunakan model
        $this->data['riwayat'] = $this->Uang_bersih_alat_model->get_riwayat_karyawan($this->data['uba']->karyawan_id, 12);
        
        // Get total karyawan periode ini menggunakan model
        $this->data['total_karyawan'] = $this->Uang_bersih_alat_model->get_total_karyawan(
            $this->data['uba']->karyawan_id, 
            $this->data['uba']->bulan, 
            $this->data['uba']->tahun
        );

        // View data
        $this->data['page_title'] = 'Detail Uang Bersih Alat';
        $this->data['breadcrumb'] = ['Lapak', 'Uang Bersih Alat', 'Detail'];

        $this->load->view('templates/header', $this->data);
        $this->load->view('uang_bersih_alat/detail', $this->data);
        $this->load->view('templates/footer', $this->data);
    }

    /**
     * Delete uang bersih alat
     */
    public function delete($id)
    {
        // Cek role
        if (!in_array($this->session->userdata('role'), ['super_admin', 'admin'])) {
            $this->session->set_flashdata('error', 'Anda tidak memiliki akses untuk menghapus data!');
            redirect('uang_bersih_alat');
        }

        $uba = $this->Uang_bersih_alat_model->get_by_id($id);

        if (!$uba) {
            $this->session->set_flashdata('error', 'Data uang bersih alat tidak ditemukan!');
            redirect('uang_bersih_alat');
        }

        // Delete menggunakan model
        $result = $this->Uang_bersih_alat_model->delete($id);

        if ($result) {
            $this->session->set_flashdata('success', 'Data uang bersih alat berhasil dihapus!');
        } else {
            $this->session->set_flashdata('error', 'Gagal menghapus data uang bersih alat!');
        }

        redirect('uang_bersih_alat?bulan=' . $uba->bulan . '&tahun=' . $uba->tahun);
    }

    /**
     * Delete batch by periode
     */
    public function delete_periode()
    {
        // Cek role
        if ($this->session->userdata('role') != 'super_admin') {
            $this->session->set_flashdata('error', 'Anda tidak memiliki akses!');
            redirect('uang_bersih_alat');
        }

        $bulan = $this->input->post('bulan');
        $tahun = $this->input->post('tahun');
        
        if (!$bulan || !$tahun) {
            $this->session->set_flashdata('error', 'Bulan dan tahun harus dipilih!');
            redirect('uang_bersih_alat');
        }

        // Delete by periode menggunakan model
        $deleted = $this->Uang_bersih_alat_model->delete_by_periode($bulan, $tahun);

        if ($deleted > 0) {
            $this->session->set_flashdata('success', "Berhasil menghapus {$deleted} data uang bersih alat periode {$bulan}/{$tahun}!");
        } else {
            $this->session->set_flashdata('warning', 'Tidak ada data yang dihapus.');
        }

        redirect('uang_bersih_alat');
    }

    // ==========================================
    // SECTION 2: GENERATE & BATCH OPERATIONS
    // ==========================================

    /**
     * Halaman generate uang bersih alat
     */
    public function generate()
    {
        $bulan = $this->input->get('bulan') ?: date('m');
        $tahun = $this->input->get('tahun') ?: date('Y');
        
        // Data untuk form
        $this->data['lapak_list'] = $this->_get_lapak_list();
        $this->data['nominal_default'] = $this->_get_setting_uang_bersih_alat();
        $this->data['bulan'] = $bulan;
        $this->data['tahun'] = $tahun;
        
        // Get preview - karyawan yang akan di-generate
        $this->data['preview'] = $this->_get_generate_preview($bulan, $tahun);
        
        // Get statistik existing menggunakan model
        $stats = $this->Uang_bersih_alat_model->get_statistics($bulan, $tahun);
        $this->data['existing_count'] = $stats ? $stats->total_records : 0;

        // View data
        $this->data['page_title'] = 'Generate Uang Bersih Alat';
        $this->data['breadcrumb'] = ['Lapak', 'Uang Bersih Alat', 'Generate'];

        $this->load->view('templates/header', $this->data);
        $this->load->view('uang_bersih_alat/generate', $this->data);
        $this->load->view('templates/footer', $this->data);
    }

    /**
     * Proses generate uang bersih alat
     */
    public function do_generate()
    {
        $bulan = $this->input->post('bulan');
        $tahun = $this->input->post('tahun');
        $jumlah = $this->input->post('jumlah') ?: $this->_get_setting_uang_bersih_alat();
        $lapak_ids = $this->input->post('lapak_ids');
        $overwrite = $this->input->post('overwrite') ? true : false;

        if (!$bulan || !$tahun) {
            $this->session->set_flashdata('error', 'Bulan dan tahun harus dipilih!');
            redirect('uang_bersih_alat/generate');
        }

        $results = ['generated' => 0, 'skipped' => 0];

        // Jika lapak_ids kosong, generate untuk semua lapak aktif
        if (empty($lapak_ids)) {
            $lapak_list = $this->_get_lapak_list();
            $lapak_ids = array_column($lapak_list, 'id');
        }

        // Generate untuk setiap lapak menggunakan model
        // Model sudah menggunakan is_exists_by_karyawan untuk validasi
        foreach ($lapak_ids as $lapak_id) {
            $result = $this->Uang_bersih_alat_model->generate_for_lapak($lapak_id, $bulan, $tahun, $jumlah);
            $results['generated'] += $result['generated'];
            $results['skipped'] += $result['skipped'];
        }

        if ($results['generated'] > 0) {
            $this->session->set_flashdata('success', 
                "Berhasil generate uang bersih alat untuk {$results['generated']} karyawan! " .
                ($results['skipped'] > 0 ? "(Skipped: {$results['skipped']} karyawan sudah ada data di bulan ini)" : "")
            );
        } else {
            $this->session->set_flashdata('warning', 
                'Tidak ada data yang di-generate. ' . 
                ($results['skipped'] > 0 ? "{$results['skipped']} karyawan sudah memiliki data uang bersih alat di bulan ini." : "Tidak ada penugasan aktif.")
            );
        }

        redirect('uang_bersih_alat?bulan=' . $bulan . '&tahun=' . $tahun);
    }

    /**
     * Copy dari periode sebelumnya
     */
    public function copy_periode()
    {
        // Cek role
        if (!in_array($this->session->userdata('role'), ['super_admin', 'admin'])) {
            $this->session->set_flashdata('error', 'Anda tidak memiliki akses!');
            redirect('uang_bersih_alat');
        }

        $bulan_dari = $this->input->post('bulan_dari');
        $tahun_dari = $this->input->post('tahun_dari');
        $bulan_ke = $this->input->post('bulan_ke');
        $tahun_ke = $this->input->post('tahun_ke');
        $overwrite = $this->input->post('overwrite') ? true : false;

        if (!$bulan_dari || !$tahun_dari || !$bulan_ke || !$tahun_ke) {
            $this->session->set_flashdata('error', 'Semua field periode harus diisi!');
            redirect('uang_bersih_alat/generate');
        }

        // Copy menggunakan model (sudah menggunakan validasi per karyawan)
        $result = $this->Uang_bersih_alat_model->copy_from_periode(
            $bulan_dari, $tahun_dari, $bulan_ke, $tahun_ke, $overwrite
        );

        if ($result['copied'] > 0) {
            $this->session->set_flashdata('success', 
                "Berhasil copy {$result['copied']} data dari periode {$bulan_dari}/{$tahun_dari}! " .
                ($result['skipped'] > 0 ? "(Skipped: {$result['skipped']} karyawan sudah ada data)" : "")
            );
        } else {
            $this->session->set_flashdata('warning', 'Tidak ada data yang di-copy.');
        }

        redirect('uang_bersih_alat?bulan=' . $bulan_ke . '&tahun=' . $tahun_ke);
    }

    /**
     * Update batch jumlah untuk periode
     */
    public function update_batch_jumlah()
    {
        // Cek role
        if ($this->session->userdata('role') != 'super_admin') {
            $this->session->set_flashdata('error', 'Anda tidak memiliki akses!');
            redirect('uang_bersih_alat');
        }

        $bulan = $this->input->post('bulan');
        $tahun = $this->input->post('tahun');
        $jumlah = $this->input->post('jumlah');

        if (!$bulan || !$tahun || !$jumlah) {
            $this->session->set_flashdata('error', 'Semua field harus diisi!');
            redirect('uang_bersih_alat');
        }

        // Update batch menggunakan model
        $updated = $this->Uang_bersih_alat_model->update_batch_jumlah($bulan, $tahun, $jumlah);

        if ($updated > 0) {
            $this->session->set_flashdata('success', 
                "Berhasil update jumlah untuk {$updated} data menjadi Rp " . number_format($jumlah, 0, ',', '.')
            );
        } else {
            $this->session->set_flashdata('warning', 'Tidak ada data yang diupdate.');
        }

        redirect('uang_bersih_alat?bulan=' . $bulan . '&tahun=' . $tahun);
    }

    // ==========================================
    // SECTION 3: LAPORAN
    // ==========================================

    /**
     * Laporan per karyawan
     */
    public function laporan_karyawan()
    {
        $bulan = $this->input->get('bulan') ?: date('m');
        $tahun = $this->input->get('tahun') ?: date('Y');

        // Get rekap per karyawan menggunakan model
        $this->data['rekap'] = $this->Uang_bersih_alat_model->get_rekap_per_karyawan($bulan, $tahun);
        $this->data['bulan'] = $bulan;
        $this->data['tahun'] = $tahun;
        
        // Get total menggunakan model
        $this->data['total_jumlah'] = $this->Uang_bersih_alat_model->get_total_periode($bulan, $tahun);
        $this->data['total_karyawan'] = count($this->data['rekap']);

        // View data
        $this->data['page_title'] = 'Laporan Uang Bersih Alat Per Karyawan';
        $this->data['breadcrumb'] = ['Lapak', 'Uang Bersih Alat', 'Laporan Karyawan'];

        $this->load->view('templates/header', $this->data);
        $this->load->view('uang_bersih_alat/laporan_karyawan', $this->data);
        $this->load->view('templates/footer', $this->data);
    }

    /**
     * Laporan per lapak
     */
    public function laporan_lapak()
    {
        $bulan = $this->input->get('bulan') ?: date('m');
        $tahun = $this->input->get('tahun') ?: date('Y');

        // Get rekap per lapak menggunakan model
        $this->data['rekap'] = $this->Uang_bersih_alat_model->get_rekap_per_lapak($bulan, $tahun);
        $this->data['bulan'] = $bulan;
        $this->data['tahun'] = $tahun;
        
        // Get total menggunakan model
        $this->data['total_jumlah'] = $this->Uang_bersih_alat_model->get_total_periode($bulan, $tahun);
        $this->data['total_lapak'] = count($this->data['rekap']);

        // View data
        $this->data['page_title'] = 'Laporan Uang Bersih Alat Per Lapak';
        $this->data['breadcrumb'] = ['Lapak', 'Uang Bersih Alat', 'Laporan Lapak'];

        $this->load->view('templates/header', $this->data);
        $this->load->view('uang_bersih_alat/laporan_lapak', $this->data);
        $this->load->view('templates/footer', $this->data);
    }

    /**
     * Laporan tahunan
     */
    public function laporan_tahunan()
    {
        $tahun = $this->input->get('tahun') ?: date('Y');

        // Get laporan tahunan menggunakan model
        $this->data['laporan'] = $this->Uang_bersih_alat_model->get_laporan_tahunan($tahun);
        $this->data['tahun'] = $tahun;
        
        // Get trend bulanan menggunakan model
        $this->data['trend'] = $this->Uang_bersih_alat_model->get_trend_bulanan($tahun);
        
        // Hitung grand total
        $this->data['grand_total'] = array_sum(array_column($this->data['laporan'], 'total'));

        // View data
        $this->data['page_title'] = 'Laporan Uang Bersih Alat Tahunan ' . $tahun;
        $this->data['breadcrumb'] = ['Lapak', 'Uang Bersih Alat', 'Laporan Tahunan'];

        $this->load->view('templates/header', $this->data);
        $this->load->view('uang_bersih_alat/laporan_tahunan', $this->data);
        $this->load->view('templates/footer', $this->data);
    }

    /**
     * Detail karyawan - riwayat uang bersih alat
     */
    public function detail_karyawan($karyawan_id)
    {
        // Get info karyawan
        $this->data['karyawan'] = $this->_get_karyawan_by_id($karyawan_id);
        
        if (!$this->data['karyawan']) {
            $this->session->set_flashdata('error', 'Data karyawan tidak ditemukan!');
            redirect('uang_bersih_alat');
        }

        $tahun = $this->input->get('tahun') ?: date('Y');
        
        // Get rekap tahunan karyawan menggunakan model
        $this->data['rekap'] = $this->Uang_bersih_alat_model->get_rekap_tahunan_karyawan($karyawan_id, $tahun);
        $this->data['total_tahunan'] = $this->Uang_bersih_alat_model->get_total_tahunan_karyawan($karyawan_id, $tahun);
        $this->data['tahun'] = $tahun;
        
        // Get riwayat detail menggunakan model
        $this->data['riwayat'] = $this->Uang_bersih_alat_model->get_riwayat_karyawan($karyawan_id, 24);

        // View data
        $this->data['page_title'] = 'Detail Uang Bersih Alat: ' . $this->data['karyawan']->nama_lengkap;
        $this->data['breadcrumb'] = ['Lapak', 'Uang Bersih Alat', 'Detail Karyawan'];

        $this->load->view('templates/header', $this->data);
        $this->load->view('uang_bersih_alat/detail_karyawan', $this->data);
        $this->load->view('templates/footer', $this->data);
    }

    /**
     * Detail lapak - riwayat uang bersih alat
     */
    public function detail_lapak($lapak_id)
    {
        // Get info lapak
        $this->data['lapak'] = $this->_get_lapak_by_id($lapak_id);
        
        if (!$this->data['lapak']) {
            $this->session->set_flashdata('error', 'Data lapak tidak ditemukan!');
            redirect('uang_bersih_alat');
        }

        $bulan = $this->input->get('bulan') ?: date('m');
        $tahun = $this->input->get('tahun') ?: date('Y');
        
        // Get karyawan menggunakan model
        $this->data['karyawan_list'] = $this->Uang_bersih_alat_model->get_karyawan_by_lapak($lapak_id, $bulan, $tahun);
        $this->data['total_lapak'] = $this->Uang_bersih_alat_model->get_total_lapak($lapak_id, $bulan, $tahun);
        $this->data['bulan'] = $bulan;
        $this->data['tahun'] = $tahun;
        
        // Get rekap tahunan lapak menggunakan model
        $this->data['rekap_tahunan'] = $this->Uang_bersih_alat_model->get_rekap_tahunan_lapak($lapak_id, $tahun);

        // View data
        $this->data['page_title'] = 'Detail Uang Bersih Alat Lapak: ' . $this->data['lapak']->nama_lapak;
        $this->data['breadcrumb'] = ['Lapak', 'Uang Bersih Alat', 'Detail Lapak'];

        $this->load->view('templates/header', $this->data);
        $this->load->view('uang_bersih_alat/detail_lapak', $this->data);
        $this->load->view('templates/footer', $this->data);
    }

    // ==========================================
    // SECTION 4: STATISTIK & RANKING
    // ==========================================

    /**
     * Dashboard statistik
     */
    public function statistik()
    {
        $bulan = $this->input->get('bulan') ?: date('m');
        $tahun = $this->input->get('tahun') ?: date('Y');

        // Get statistik menggunakan model
        $this->data['statistics'] = $this->Uang_bersih_alat_model->get_statistics($bulan, $tahun);
        $this->data['bulan'] = $bulan;
        $this->data['tahun'] = $tahun;
        
        // Get top karyawan menggunakan model
        $this->data['top_karyawan'] = $this->Uang_bersih_alat_model->get_top_karyawan($bulan, $tahun, 10);
        
        // Get top lapak menggunakan model
        $this->data['top_lapak'] = $this->Uang_bersih_alat_model->get_top_lapak($bulan, $tahun, 10);
        
        // Get trend bulanan menggunakan model
        $this->data['trend'] = $this->Uang_bersih_alat_model->get_trend_bulanan($tahun);

        // View data
        $this->data['page_title'] = 'Statistik Uang Bersih Alat';
        $this->data['breadcrumb'] = ['Lapak', 'Uang Bersih Alat', 'Statistik'];

        $this->load->view('templates/header', $this->data);
        $this->load->view('uang_bersih_alat/statistik', $this->data);
        $this->load->view('templates/footer', $this->data);
    }

    /**
     * Ranking karyawan
     */
    public function ranking()
    {
        $bulan = $this->input->get('bulan') ?: date('m');
        $tahun = $this->input->get('tahun') ?: date('Y');
        $limit = $this->input->get('limit') ?: 20;

        // Get ranking menggunakan model
        $this->data['ranking_karyawan'] = $this->Uang_bersih_alat_model->get_top_karyawan($bulan, $tahun, $limit);
        $this->data['ranking_lapak'] = $this->Uang_bersih_alat_model->get_top_lapak($bulan, $tahun, $limit);
        
        $this->data['bulan'] = $bulan;
        $this->data['tahun'] = $tahun;
        $this->data['limit'] = $limit;

        // View data
        $this->data['page_title'] = 'Ranking Uang Bersih Alat';
        $this->data['breadcrumb'] = ['Lapak', 'Uang Bersih Alat', 'Ranking'];

        $this->load->view('templates/header', $this->data);
        $this->load->view('uang_bersih_alat/ranking', $this->data);
        $this->load->view('templates/footer', $this->data);
    }

    // ==========================================
    // SECTION 5: EXPORT
    // ==========================================

    /**
     * Export ke Excel
     */
    public function export_excel()
    {
        $bulan = $this->input->get('bulan') ?: date('m');
        $tahun = $this->input->get('tahun') ?: date('Y');
        $jenis = $this->input->get('jenis') ?: 'bulanan';

        if ($jenis == 'tahunan') {
            $this->_export_excel_tahunan($tahun);
        } else {
            $this->_export_excel_bulanan($bulan, $tahun);
        }
    }

    /**
     * Export Excel Bulanan
     */
    private function _export_excel_bulanan($bulan, $tahun)
    {
        // Get data menggunakan model
        $data = $this->Uang_bersih_alat_model->get_for_export($bulan, $tahun);
        $nama_bulan = $this->data['nama_bulan'][(int)$bulan];
        $judul_periode = $nama_bulan . ' ' . $tahun;
        
        // Create spreadsheet
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        
        $spreadsheet->getProperties()
            ->setCreator("System Penggajian Nasi Cokot")
            ->setTitle("Laporan Uang Bersih Alat");
        
        // Header
        $sheet->mergeCells('A1:H1');
        $sheet->setCellValue('A1', 'LAPORAN UANG BERSIH ALAT PER LAPAK');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        
        $sheet->mergeCells('A2:H2');
        $sheet->setCellValue('A2', 'Periode: ' . $judul_periode);
        $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(12);
        $sheet->getStyle('A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        
        // Column headers
        $headers = ['No', 'Kode Lapak', 'Nama Lapak', 'Jenis Lokasi', 'NIK', 'Nama Karyawan', 'Divisi', 'Jumlah'];
        $column = 'A';
        foreach ($headers as $header) {
            $sheet->setCellValue($column . '4', $header);
            $column++;
        }
        
        $headerStyle = [
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '2E7D32']],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER]
        ];
        $sheet->getStyle('A4:H4')->applyFromArray($headerStyle);
        
        // Data
        $row = 5;
        $no = 1;
        $total = 0;
        
        foreach ($data as $item) {
            $sheet->setCellValue('A' . $row, $no++);
            $sheet->setCellValue('B' . $row, $item->kode_lapak);
            $sheet->setCellValue('C' . $row, $item->nama_lapak);
            $sheet->setCellValue('D' . $row, $item->jenis_lokasi ?? '-');
            $sheet->setCellValue('E' . $row, $item->nik);
            $sheet->setCellValue('F' . $row, $item->nama_lengkap);
            $sheet->setCellValue('G' . $row, $item->nama_divisi ?? '-');
            $sheet->setCellValue('H' . $row, $item->jumlah);
            
            $total += $item->jumlah;
            $sheet->getStyle('H' . $row)->getNumberFormat()->setFormatCode('#,##0');
            $row++;
        }
        
        // Total row
        $sheet->mergeCells('A' . $row . ':G' . $row);
        $sheet->setCellValue('A' . $row, 'TOTAL');
        $sheet->setCellValue('H' . $row, $total);
        $sheet->getStyle('A' . $row . ':H' . $row)->getFont()->setBold(true);
        $sheet->getStyle('H' . $row)->getNumberFormat()->setFormatCode('#,##0');
        
        foreach (range('A', 'H') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $filename = 'Uang_Bersih_Alat_' . str_replace(' ', '_', $judul_periode) . '.xlsx';
        
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        $writer = new Xlsx($spreadsheet);
        $writer->save('php://output');
        exit;
    }

    /**
     * Export Excel Tahunan
     */
    private function _export_excel_tahunan($tahun)
    {
        // Get data menggunakan model
        $data = $this->Uang_bersih_alat_model->get_laporan_tahunan($tahun);
        
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        
        $sheet->mergeCells('A1:Q1');
        $sheet->setCellValue('A1', 'LAPORAN UANG BERSIH ALAT TAHUNAN ' . $tahun);
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        
        $headers = ['No', 'NIK', 'Nama Karyawan', 'Divisi', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des', 'Total'];
        $column = 'A';
        foreach ($headers as $header) {
            $sheet->setCellValue($column . '3', $header);
            $column++;
        }
        
        $headerStyle = [
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '2E7D32']],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER]
        ];
        $sheet->getStyle('A3:Q3')->applyFromArray($headerStyle);
        
        $row = 4;
        $no = 1;
        $grand_total = 0;
        
        foreach ($data as $item) {
            $sheet->setCellValue('A' . $row, $no++);
            $sheet->setCellValue('B' . $row, $item->nik);
            $sheet->setCellValue('C' . $row, $item->nama_lengkap);
            $sheet->setCellValue('D' . $row, $item->nama_divisi ?? '-');
            $sheet->setCellValue('E' . $row, $item->jan);
            $sheet->setCellValue('F' . $row, $item->feb);
            $sheet->setCellValue('G' . $row, $item->mar);
            $sheet->setCellValue('H' . $row, $item->apr);
            $sheet->setCellValue('I' . $row, $item->mei);
            $sheet->setCellValue('J' . $row, $item->jun);
            $sheet->setCellValue('K' . $row, $item->jul);
            $sheet->setCellValue('L' . $row, $item->agu);
            $sheet->setCellValue('M' . $row, $item->sep);
            $sheet->setCellValue('N' . $row, $item->okt);
            $sheet->setCellValue('O' . $row, $item->nov);
            $sheet->setCellValue('P' . $row, $item->des);
            $sheet->setCellValue('Q' . $row, $item->total);
            
            $grand_total += $item->total;
            $sheet->getStyle('E' . $row . ':Q' . $row)->getNumberFormat()->setFormatCode('#,##0');
            $row++;
        }
        
        $sheet->mergeCells('A' . $row . ':D' . $row);
        $sheet->setCellValue('A' . $row, 'GRAND TOTAL');
        $sheet->setCellValue('Q' . $row, $grand_total);
        $sheet->getStyle('A' . $row . ':Q' . $row)->getFont()->setBold(true);
        $sheet->getStyle('Q' . $row)->getNumberFormat()->setFormatCode('#,##0');
        
        foreach (range('A', 'Q') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $filename = 'Uang_Bersih_Alat_Tahunan_' . $tahun . '.xlsx';
        
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        $writer = new Xlsx($spreadsheet);
        $writer->save('php://output');
        exit;
    }

    /**
     * Print laporan
     */
    public function print_laporan()
    {
        $bulan = $this->input->get('bulan') ?: date('m');
        $tahun = $this->input->get('tahun') ?: date('Y');
        $jenis = $this->input->get('jenis') ?: 'bulanan';

        if ($jenis == 'karyawan') {
            $this->data['rekap'] = $this->Uang_bersih_alat_model->get_rekap_per_karyawan($bulan, $tahun);
            $this->data['judul'] = 'Rekap Per Karyawan';
        } elseif ($jenis == 'lapak') {
            $this->data['rekap'] = $this->Uang_bersih_alat_model->get_rekap_per_lapak($bulan, $tahun);
            $this->data['judul'] = 'Rekap Per Lapak';
        } elseif ($jenis == 'tahunan') {
            $this->data['rekap'] = $this->Uang_bersih_alat_model->get_laporan_tahunan($tahun);
            $this->data['judul'] = 'Laporan Tahunan ' . $tahun;
        } else {
            $this->data['rekap'] = $this->Uang_bersih_alat_model->get_for_export($bulan, $tahun);
            $this->data['judul'] = 'Data Bulanan';
        }

        $this->data['bulan'] = $bulan;
        $this->data['tahun'] = $tahun;
        $this->data['jenis'] = $jenis;
        $this->data['total'] = $this->Uang_bersih_alat_model->get_total_periode($bulan, $tahun);

        $this->load->view('uang_bersih_alat/print_laporan', $this->data);
    }

    // ==========================================
    // SECTION 6: AJAX ENDPOINTS
    // ==========================================

    public function ajax_get_by_karyawan()
    {
        header('Content-Type: application/json; charset=utf-8');
        if (ob_get_level()) ob_end_clean();
        
        $karyawan_id = $this->input->post('karyawan_id');
        $bulan = $this->input->post('bulan') ?: date('m');
        $tahun = $this->input->post('tahun') ?: date('Y');
        
        if (!$karyawan_id) {
            echo json_encode(['status' => false, 'message' => 'Karyawan ID tidak valid']);
            return;
        }
        
        $data = $this->Uang_bersih_alat_model->get_by_karyawan($karyawan_id, $bulan, $tahun);
        $total = $this->Uang_bersih_alat_model->get_total_karyawan($karyawan_id, $bulan, $tahun);
        
        echo json_encode(['status' => true, 'data' => $data, 'total' => $total, 'count' => count($data)]);
    }

    public function ajax_get_by_lapak()
    {
        header('Content-Type: application/json; charset=utf-8');
        if (ob_get_level()) ob_end_clean();
        
        $lapak_id = $this->input->post('lapak_id');
        $bulan = $this->input->post('bulan') ?: date('m');
        $tahun = $this->input->post('tahun') ?: date('Y');
        
        if (!$lapak_id) {
            echo json_encode(['status' => false, 'message' => 'Lapak ID tidak valid']);
            return;
        }
        
        $data = $this->Uang_bersih_alat_model->get_by_lapak($lapak_id, $bulan, $tahun);
        $total = $this->Uang_bersih_alat_model->get_total_lapak($lapak_id, $bulan, $tahun);
        
        echo json_encode(['status' => true, 'data' => $data, 'total' => $total, 'count' => count($data)]);
    }

    public function ajax_get_statistics()
    {
        header('Content-Type: application/json; charset=utf-8');
        if (ob_get_level()) ob_end_clean();
        
        $bulan = $this->input->post('bulan') ?: date('m');
        $tahun = $this->input->post('tahun') ?: date('Y');
        
        $statistics = $this->Uang_bersih_alat_model->get_statistics($bulan, $tahun);
        
        echo json_encode(['status' => true, 'data' => $statistics]);
    }

    public function ajax_get_trend()
    {
        header('Content-Type: application/json; charset=utf-8');
        if (ob_get_level()) ob_end_clean();
        
        $tahun = $this->input->post('tahun') ?: date('Y');
        
        $trend = $this->Uang_bersih_alat_model->get_trend_bulanan($tahun);
        
        $labels = [];
        $data_jumlah = [];
        $data_karyawan = [];
        $data_lapak = [];
        
        foreach ($trend as $item) {
            $labels[] = $this->data['nama_bulan'][(int)$item->bulan];
            $data_jumlah[] = (float)$item->total_jumlah;
            $data_karyawan[] = (int)$item->jumlah_karyawan;
            $data_lapak[] = (int)$item->jumlah_lapak;
        }
        
        echo json_encode([
            'status' => true,
            'labels' => $labels,
            'datasets' => [
                ['label' => 'Total Jumlah', 'data' => $data_jumlah],
                ['label' => 'Jumlah Karyawan', 'data' => $data_karyawan],
                ['label' => 'Jumlah Lapak', 'data' => $data_lapak]
            ]
        ]);
    }

    /**
     * AJAX - Get semua penugasan lapak dengan karyawan (untuk mode batch)
     * UPDATED v1.1: Sekarang menggunakan is_exists_by_karyawan
     */
    public function ajax_get_all_penugasan()
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-cache, no-store, must-revalidate');
        header('Pragma: no-cache');
        header('Expires: 0');
        
        if (ob_get_level()) ob_end_clean();
        
        try {
            $bulan = $this->input->post('bulan') ?: $this->input->get('bulan') ?: date('m');
            $tahun = $this->input->post('tahun') ?: $this->input->get('tahun') ?: date('Y');
            
            // Get semua penugasan aktif langsung dengan JOIN
            $query = $this->db->select('
                    pl.lapak_id,
                    pl.karyawan_id,
                    l.kode_lapak,
                    l.nama_lapak,
                    k.nik,
                    k.nama_lengkap
                ')
                ->from('penugasan_lapak pl')
                ->join('lapak l', 'l.id = pl.lapak_id')
                ->join('karyawan k', 'k.id = pl.karyawan_id')
                ->where('pl.status', 'aktif')
                ->where('l.is_active', 1)
                ->where('k.status', 'aktif')
                ->order_by('l.nama_lapak', 'ASC')
                ->order_by('k.nama_lengkap', 'ASC')
                ->get();
            
            if (!$query) {
                echo json_encode(['status' => false, 'message' => 'Database query failed', 'data' => [], 'count' => 0]);
                return;
            }
            
            $penugasan_raw = $query->result();
            
            if (empty($penugasan_raw)) {
                echo json_encode([
                    'status' => true, 
                    'message' => 'Tidak ada data penugasan aktif', 
                    'data' => [], 
                    'count' => 0,
                    'bulan' => $bulan,
                    'tahun' => $tahun
                ]);
                return;
            }
            
            // Group by lapak
            $lapak_grouped = [];
            foreach ($penugasan_raw as $row) {
                $lapak_id = $row->lapak_id;
                
                if (!isset($lapak_grouped[$lapak_id])) {
                    $lapak_grouped[$lapak_id] = [
                        'id' => (int)$lapak_id,
                        'kode_lapak' => $row->kode_lapak,
                        'nama_lapak' => $row->nama_lapak,
                        'karyawan' => []
                    ];
                }
                
                // UPDATED v1.1: Check per karyawan, bukan per lapak+karyawan
                $already_exists = false;
                try {
                    $already_exists = $this->Uang_bersih_alat_model->is_exists_by_karyawan($row->karyawan_id, $bulan, $tahun);
                } catch (Exception $e) {
                    $already_exists = false;
                }
                
                $lapak_grouped[$lapak_id]['karyawan'][] = [
                    'karyawan_id' => (int)$row->karyawan_id,
                    'nik' => $row->nik,
                    'nama_lengkap' => $row->nama_lengkap,
                    'already_exists' => (bool)$already_exists
                ];
            }
            
            $result = array_values($lapak_grouped);
            
            echo json_encode([
                'status' => true, 
                'message' => 'Data berhasil dimuat',
                'data' => $result, 
                'count' => count($result),
                'bulan' => $bulan,
                'tahun' => $tahun,
                'total_karyawan' => count($penugasan_raw)
            ]);
            
        } catch (Exception $e) {
            echo json_encode([
                'status' => false, 
                'message' => 'Error: ' . $e->getMessage(), 
                'data' => [], 
                'count' => 0
            ]);
        }
    }
    
    public function ajax_test()
    {
        header('Content-Type: application/json; charset=utf-8');
        if (ob_get_level()) ob_end_clean();
        
        echo json_encode([
            'status' => true,
            'message' => 'AJAX endpoint berfungsi!',
            'timestamp' => date('Y-m-d H:i:s')
        ]);
    }

    /**
     * AJAX - Get karyawan by lapak
     * UPDATED v1.1: Sekarang menggunakan is_exists_by_karyawan
     */
    public function ajax_get_karyawan_by_lapak()
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-cache, no-store, must-revalidate');
        
        if (ob_get_level()) ob_end_clean();
        
        $lapak_id = $this->input->post('lapak_id') ?: $this->input->get('lapak_id');
        $bulan = $this->input->post('bulan') ?: $this->input->get('bulan') ?: date('m');
        $tahun = $this->input->post('tahun') ?: $this->input->get('tahun') ?: date('Y');
        
        if (!$lapak_id) {
            echo json_encode(['status' => false, 'message' => 'Lapak ID tidak valid', 'data' => []]);
            return;
        }
        
        try {
            $query = $this->db->select('pl.karyawan_id, k.nik, k.nama_lengkap')
                             ->from('penugasan_lapak pl')
                             ->join('karyawan k', 'k.id = pl.karyawan_id')
                             ->where('pl.lapak_id', $lapak_id)
                             ->where('pl.status', 'aktif')
                             ->where('k.status', 'aktif')
                             ->order_by('k.nama_lengkap', 'ASC')
                             ->get();
            
            $karyawan = [];
            if ($query && $query->num_rows() > 0) {
                foreach ($query->result() as $k) {
                    // UPDATED v1.1: Check per karyawan, bukan per lapak+karyawan
                    $already_exists = false;
                    try {
                        $already_exists = $this->Uang_bersih_alat_model->is_exists_by_karyawan($k->karyawan_id, $bulan, $tahun);
                    } catch (Exception $e) {
                        $already_exists = false;
                    }
                    
                    $karyawan[] = [
                        'karyawan_id' => (int)$k->karyawan_id,
                        'nik' => $k->nik,
                        'nama_lengkap' => $k->nama_lengkap,
                        'already_exists' => (bool)$already_exists
                    ];
                }
            }
            
            echo json_encode(['status' => true, 'data' => $karyawan, 'count' => count($karyawan)]);
            
        } catch (Exception $e) {
            echo json_encode(['status' => false, 'message' => 'Error: ' . $e->getMessage(), 'data' => []]);
        }
    }

    /**
     * Add Batch - Tampilkan form atau proses simpan batch
     * UPDATED v1.1: Validasi per karyawan per bulan
     */
    public function add_batch()
    {
        if ($this->input->method() === 'post') {
            $this->_process_add_batch();
            return;
        }
        
        $bulan = $this->input->get('bulan') ?: date('m');
        $tahun = $this->input->get('tahun') ?: date('Y');
        
        $this->data['penugasan_list'] = $this->_get_all_penugasan_with_status($bulan, $tahun);
        $this->data['nominal_default'] = $this->_get_setting_uang_bersih_alat();
        $this->data['selected_bulan'] = $bulan;
        $this->data['selected_tahun'] = $tahun;
        
        $this->data['page_title'] = 'Tambah Uang Bersih Alat - Batch';
        $this->data['breadcrumb'] = ['Lapak', 'Uang Bersih Alat', 'Tambah Batch'];
        
        $this->load->view('templates/header', $this->data);
        $this->load->view('uang_bersih_alat/add_batch', $this->data);
        $this->load->view('templates/footer', $this->data);
    }
    
    /**
     * Process add batch (POST handler)
     * UPDATED v1.1: Validasi per karyawan per bulan
     */
    private function _process_add_batch()
    {
        $bulan = $this->input->post('bulan');
        $tahun = $this->input->post('tahun');
        $jumlah = $this->input->post('jumlah') ?: $this->_get_setting_uang_bersih_alat();
        $karyawan_data = $this->input->post('karyawan');

        if (!$bulan || !$tahun) {
            $this->session->set_flashdata('error', 'Bulan dan tahun harus dipilih!');
            redirect('uang_bersih_alat/add_batch');
            return;
        }

        if (empty($karyawan_data)) {
            $this->session->set_flashdata('error', 'Pilih minimal 1 karyawan!');
            redirect('uang_bersih_alat/add_batch?bulan=' . $bulan . '&tahun=' . $tahun);
            return;
        }

        $results = ['added' => 0, 'skipped' => 0, 'errors' => 0];
        $processed_karyawan = []; // Track karyawan yang sudah diproses dalam batch ini

        foreach ($karyawan_data as $lapak_id => $karyawan_ids) {
            if (!is_array($karyawan_ids)) continue;
            
            foreach ($karyawan_ids as $karyawan_id) {
                // Skip jika karyawan sudah diproses dalam batch ini
                if (in_array($karyawan_id, $processed_karyawan)) {
                    $results['skipped']++;
                    continue;
                }
                
                // Validasi penugasan
                if (!$this->_is_valid_penugasan($lapak_id, $karyawan_id)) {
                    $results['errors']++;
                    continue;
                }

                // UPDATED v1.1: Cek existing per karyawan, bukan per lapak+karyawan
                if ($this->Uang_bersih_alat_model->is_exists_by_karyawan($karyawan_id, $bulan, $tahun)) {
                    $results['skipped']++;
                    $processed_karyawan[] = $karyawan_id;
                    continue;
                }

                // Insert data
                $insert_result = $this->Uang_bersih_alat_model->insert([
                    'lapak_id' => $lapak_id,
                    'karyawan_id' => $karyawan_id,
                    'bulan' => $bulan,
                    'tahun' => $tahun,
                    'jumlah' => $jumlah,
                    'keterangan' => 'Batch input',
                    'created_by' => $this->session->userdata('user_id')
                ]);

                if ($insert_result) {
                    $results['added']++;
                    $processed_karyawan[] = $karyawan_id;
                } else {
                    $results['errors']++;
                }
            }
        }

        if ($results['added'] > 0) {
            $message = "Berhasil menambahkan {$results['added']} data uang bersih alat!";
            if ($results['skipped'] > 0) {
                $message .= " ({$results['skipped']} karyawan dilewati karena sudah ada data di bulan ini)";
            }
            $this->session->set_flashdata('success', $message);
        } else {
            $message = 'Tidak ada data yang ditambahkan.';
            if ($results['skipped'] > 0) {
                $message .= " {$results['skipped']} karyawan sudah memiliki data uang bersih alat di bulan ini.";
            }
            $this->session->set_flashdata('warning', $message);
        }

        redirect('uang_bersih_alat?bulan=' . $bulan . '&tahun=' . $tahun);
    }
    
    /**
     * Get all penugasan with already_exists status
     * UPDATED v1.1: Sekarang cek per karyawan per bulan
     */
    private function _get_all_penugasan_with_status($bulan, $tahun)
    {
        // Subquery: cek apakah karyawan sudah punya data di bulan ini (ANY lapak)
        $sql = "SELECT 
                    pl.lapak_id,
                    pl.karyawan_id,
                    l.kode_lapak,
                    l.nama_lapak,
                    k.nik,
                    k.nama_lengkap,
                    CASE WHEN EXISTS (
                        SELECT 1 FROM uang_bersih_alat_lapak uba 
                        WHERE uba.karyawan_id = pl.karyawan_id 
                        AND uba.bulan = ? 
                        AND uba.tahun = ?
                    ) THEN 1 ELSE 0 END as already_exists
                FROM penugasan_lapak pl
                INNER JOIN lapak l ON l.id = pl.lapak_id
                INNER JOIN karyawan k ON k.id = pl.karyawan_id
                WHERE pl.status = 'aktif' 
                    AND l.is_active = 1 
                    AND k.status = 'aktif'
                ORDER BY l.nama_lapak ASC, k.nama_lengkap ASC";
        
        $query = $this->db->query($sql, [$bulan, $tahun]);
        return $query->result();
    }
    
    /**
     * Get karyawan by lapak with already_exists status
     * UPDATED v1.1: Sekarang cek per karyawan per bulan (ANY lapak)
     */
    private function _get_karyawan_by_lapak_with_status($lapak_id, $bulan, $tahun)
    {
        $sql = "SELECT 
                    pl.karyawan_id,
                    k.nik,
                    k.nama_lengkap,
                    CASE WHEN EXISTS (
                        SELECT 1 FROM uang_bersih_alat_lapak uba 
                        WHERE uba.karyawan_id = pl.karyawan_id 
                        AND uba.bulan = ? 
                        AND uba.tahun = ?
                    ) THEN 1 ELSE 0 END as already_exists
                FROM penugasan_lapak pl
                INNER JOIN karyawan k ON k.id = pl.karyawan_id
                WHERE pl.lapak_id = ?
                    AND pl.status = 'aktif' 
                    AND k.status = 'aktif'
                ORDER BY k.nama_lengkap ASC";
        
        $query = $this->db->query($sql, [$bulan, $tahun, $lapak_id]);
        return $query->result();
    }

    /**
     * Check valid penugasan
     */
    private function _is_valid_penugasan($lapak_id, $karyawan_id)
    {
        $query = $this->db->where('lapak_id', $lapak_id)
                         ->where('karyawan_id', $karyawan_id)
                         ->where('status', 'aktif')
                         ->get('penugasan_lapak');
        
        return ($query && $query->num_rows() > 0);
    }

    /**
     * AJAX - Check exists (UPDATED v1.1)
     */
    public function ajax_check_exists()
    {
        header('Content-Type: application/json; charset=utf-8');
        if (ob_get_level()) ob_end_clean();
        
        $karyawan_id = $this->input->post('karyawan_id');
        $bulan = $this->input->post('bulan');
        $tahun = $this->input->post('tahun');
        $exclude_id = $this->input->post('exclude_id');
        
        // UPDATED v1.1: Cek per karyawan, bukan per lapak+karyawan
        $exists = $this->Uang_bersih_alat_model->is_exists_by_karyawan($karyawan_id, $bulan, $tahun, $exclude_id);
        
        $message = 'OK';
        if ($exists) {
            $existing = $this->Uang_bersih_alat_model->get_existing_by_karyawan($karyawan_id, $bulan, $tahun);
            $message = 'Karyawan sudah memiliki data di bulan ini (Lapak: ' . ($existing ? $existing->nama_lapak : 'Unknown') . ')';
        }
        
        echo json_encode(['status' => true, 'exists' => $exists, 'message' => $message]);
    }

    /**
     * AJAX - Quick add (UPDATED v1.1)
     */
    public function ajax_quick_add()
    {
        header('Content-Type: application/json; charset=utf-8');
        if (ob_get_level()) ob_end_clean();
        
        $lapak_id = $this->input->post('lapak_id');
        $karyawan_id = $this->input->post('karyawan_id');
        $bulan = $this->input->post('bulan');
        $tahun = $this->input->post('tahun');
        $jumlah = $this->input->post('jumlah') ?: $this->_get_setting_uang_bersih_alat();
        $keterangan = $this->input->post('keterangan');
        
        if (!$lapak_id || !$karyawan_id || !$bulan || !$tahun) {
            echo json_encode(['status' => false, 'message' => 'Data tidak lengkap']);
            return;
        }
        
        // UPDATED v1.1: Cek per karyawan, bukan per lapak+karyawan
        if ($this->Uang_bersih_alat_model->is_exists_by_karyawan($karyawan_id, $bulan, $tahun)) {
            $existing = $this->Uang_bersih_alat_model->get_existing_by_karyawan($karyawan_id, $bulan, $tahun);
            echo json_encode([
                'status' => false, 
                'message' => 'Karyawan sudah memiliki data uang bersih alat di bulan ini (Lapak: ' . ($existing ? $existing->nama_lapak : 'Unknown') . ')'
            ]);
            return;
        }
        
        $result = $this->Uang_bersih_alat_model->insert([
            'lapak_id' => $lapak_id,
            'karyawan_id' => $karyawan_id,
            'bulan' => $bulan,
            'tahun' => $tahun,
            'jumlah' => $jumlah,
            'keterangan' => $keterangan,
            'created_by' => $this->session->userdata('user_id')
        ]);
        
        echo json_encode(['status' => $result ? true : false, 'message' => $result ? 'Berhasil' : 'Gagal', 'id' => $result]);
    }

    public function ajax_quick_update()
    {
        header('Content-Type: application/json; charset=utf-8');
        if (ob_get_level()) ob_end_clean();
        
        $id = $this->input->post('id');
        $jumlah = $this->input->post('jumlah');
        
        if (!$id || !$jumlah) {
            echo json_encode(['status' => false, 'message' => 'Data tidak lengkap']);
            return;
        }
        
        $result = $this->Uang_bersih_alat_model->update($id, ['jumlah' => $jumlah]);
        
        echo json_encode(['status' => $result ? true : false, 'message' => $result ? 'Berhasil' : 'Gagal']);
    }

    // ==========================================
    // SECTION 7: HELPER METHODS
    // ==========================================

    private function _set_validation_rules($id = null)
    {
        $this->form_validation->set_rules('lapak_id', 'Lapak', 'required', ['required' => 'Lapak wajib dipilih!']);
        $this->form_validation->set_rules('karyawan_id', 'Karyawan', 'required', ['required' => 'Karyawan wajib dipilih!']);
        $this->form_validation->set_rules('bulan', 'Bulan', 'required|numeric|greater_than[0]|less_than[13]');
        $this->form_validation->set_rules('tahun', 'Tahun', 'required|numeric|exact_length[4]');
        $this->form_validation->set_rules('jumlah', 'Jumlah', 'required|numeric|greater_than_equal_to[0]');
    }

    private function _get_setting_uang_bersih_alat()
    {
        $query = $this->db->select('setting_value')
                         ->where('setting_key', 'uang_bersih_alat_per_lapak')
                         ->get('settings');
        
        if ($query && $query->num_rows() > 0) {
            return (float) $query->row()->setting_value;
        }
        
        return 40000;
    }

    private function _get_lapak_dropdown()
    {
        $query = $this->db->select('id, kode_lapak, nama_lapak')
                         ->where('is_active', 1)
                         ->order_by('nama_lapak', 'ASC')
                         ->get('lapak');
        
        $dropdown = [];
        if ($query && $query->num_rows() > 0) {
            foreach ($query->result() as $row) {
                $dropdown[$row->id] = $row->kode_lapak . ' - ' . $row->nama_lapak;
            }
        }
        
        return $dropdown;
    }

    private function _get_lapak_list()
    {
        $query = $this->db->select('*')
                         ->where('is_active', 1)
                         ->order_by('nama_lapak', 'ASC')
                         ->get('lapak');
        
        if ($query && $query->num_rows() > 0) {
            return $query->result();
        }
        
        return [];
    }

    private function _get_lapak_by_id($id)
    {
        return $this->db->where('id', $id)->get('lapak')->row();
    }

    private function _get_karyawan_dropdown()
    {
        $query = $this->db->select('id, nik, nama_lengkap')
                         ->where('status', 'aktif')
                         ->order_by('nama_lengkap', 'ASC')
                         ->get('karyawan');
        
        $dropdown = [];
        if ($query && $query->num_rows() > 0) {
            foreach ($query->result() as $row) {
                $dropdown[$row->id] = $row->nik . ' - ' . $row->nama_lengkap;
            }
        }
        
        return $dropdown;
    }

    private function _get_karyawan_by_id($id)
    {
        return $this->db->where('id', $id)->get('karyawan')->row();
    }

    private function _get_karyawan_by_lapak($lapak_id)
    {
        $query = $this->db->select('pl.karyawan_id, k.nik, k.nama_lengkap')
                         ->from('penugasan_lapak pl')
                         ->join('karyawan k', 'k.id = pl.karyawan_id')
                         ->where('pl.lapak_id', $lapak_id)
                         ->where('pl.status', 'aktif')
                         ->where('k.status', 'aktif')
                         ->order_by('k.nama_lengkap', 'ASC')
                         ->get();
        
        if ($query && $query->num_rows() > 0) {
            return $query->result();
        }
        
        return [];
    }

    private function _get_divisi_dropdown()
    {
        $query = $this->db->select('id, kode_divisi, nama_divisi')
                         ->where('is_active', 1)
                         ->order_by('nama_divisi', 'ASC')
                         ->get('divisi');
        
        $dropdown = [];
        if ($query && $query->num_rows() > 0) {
            foreach ($query->result() as $row) {
                $dropdown[$row->id] = $row->kode_divisi . ' - ' . $row->nama_divisi;
            }
        }
        
        return $dropdown;
    }

    /**
     * Get preview untuk generate - UPDATED v1.1
     */
    private function _get_generate_preview($bulan, $tahun)
    {
        $query = $this->db->select('pl.lapak_id, pl.karyawan_id, l.kode_lapak, l.nama_lapak, k.nik, k.nama_lengkap')
                         ->from('penugasan_lapak pl')
                         ->join('lapak l', 'l.id = pl.lapak_id')
                         ->join('karyawan k', 'k.id = pl.karyawan_id')
                         ->where('pl.status', 'aktif')
                         ->where('l.is_active', 1)
                         ->where('k.status', 'aktif')
                         ->order_by('l.nama_lapak', 'ASC')
                         ->order_by('k.nama_lengkap', 'ASC')
                         ->get();
        
        $preview = [];
        $checked_karyawan = []; // Track karyawan yang sudah dicek
        
        if ($query && $query->num_rows() > 0) {
            foreach ($query->result() as $row) {
                // UPDATED v1.1: Cek per karyawan, bukan per lapak+karyawan
                if (!isset($checked_karyawan[$row->karyawan_id])) {
                    $checked_karyawan[$row->karyawan_id] = $this->Uang_bersih_alat_model->is_exists_by_karyawan($row->karyawan_id, $bulan, $tahun);
                }
                
                $preview[] = [
                    'lapak_id' => $row->lapak_id,
                    'karyawan_id' => $row->karyawan_id,
                    'kode_lapak' => $row->kode_lapak,
                    'nama_lapak' => $row->nama_lapak,
                    'nik' => $row->nik,
                    'nama_lengkap' => $row->nama_lengkap,
                    'already_exists' => $checked_karyawan[$row->karyawan_id]
                ];
            }
        }
        
        return $preview;
    }
    /**
 * Get karyawan list as array of objects
 */
private function _get_karyawan_list()
{
    $query = $this->db->select('id, nik, nama_lengkap')
                     ->where('status', 'aktif')
                     ->order_by('nama_lengkap', 'ASC')
                     ->get('karyawan');
    
    if ($query && $query->num_rows() > 0) {
        return $query->result();
    }
    
    return [];
}
}

/* End of file Uang_bersih_alat.php */
/* Location: ./application/controllers/Uang_bersih_alat.php */