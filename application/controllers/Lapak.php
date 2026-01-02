<?php
defined('BASEPATH') OR exit('No direct script access allowed');
require FCPATH . 'vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

/**
 * Lapak Controller
 * 
 * Controller untuk manajemen Lapak Penjualan (Sales Stall)
 * Mencakup:
 * - CRUD Lapak
 * - Penugasan Karyawan ke Lapak (max 2 per lapak dari settings)
 * - Omset/Penjualan per Lapak
 * - Uang Bersih Alat per Lapak
 * - Uang Bensin dengan Pembulatan untuk Slip Gaji
 * - Statistik & Laporan
 * 
 * @author      System
 * @version     2.2 (Added Fuel Rounding Feature - December 2025)
 * @since       2025
 * 
 * CHANGELOG v2.2:
 * - ADDED: uang_bensin() now shows comparison between original and slip values
 * - ADDED: setting_pembulatan() - Page to manage rounding settings per lapak
 * - ADDED: update_pembulatan() - Update rounding method for single lapak
 * - ADDED: bulk_update_pembulatan() - Bulk update rounding method for all lapak
 * - ADDED: ajax_get_bensin_slip() - AJAX to get fuel data with rounding
 * - ADDED: ajax_update_pembulatan() - AJAX to update rounding method
 * - ADDED: ajax_preview_pembulatan() - AJAX to preview rounding result
 * - UPDATED: detail() - Now includes rounding info in fuel section
 * - UPDATED: uang_bensin() - Shows both original and slip values
 * - UPDATED: export includes slip values
 * 
 * CHANGELOG v2.1:
 * - FIXED: get_uang_bensin_lapak() -> get_info_bensin_lapak()
 * - FIXED: get_all_uang_bersih_alat() -> get_rekap_uang_bersih_alat()
 * - FIXED: get_all_lapak_dengan_uang_bensin() -> get_laporan_bensin_lapak()
 * - ADDED: Riwayat bensin management
 * - ADDED: Update bensin lapak functionality
 * - IMPROVED: Consistent method naming with model
 */
class Lapak extends CI_Controller {

    public function __construct()
    {
        parent::__construct();
        
        // Cek login
        if (!$this->session->userdata('logged_in')) {
            redirect('auth/login');
        }
        
        // Load model
        $this->load->model('Lapak_model');
        $this->load->model('Karyawan_model');
        
        // Load library & helper
        $this->load->library('form_validation');
        $this->load->helper(['url', 'form']);
    }

    // ==========================================
    // SECTION 1: CRUD LAPAK
    // ==========================================

    /**
     * Index - Daftar semua lapak
     */
    public function index()
    {
        // Get filter dari GET parameter
        $filter = [];
        
        // Filter is_active
        if ($this->input->get('status') !== null && $this->input->get('status') !== '') {
            $filter['is_active'] = $this->input->get('status');
        }
        
        if ($this->input->get('jenis_lokasi')) {
            $filter['jenis_lokasi'] = $this->input->get('jenis_lokasi');
        }
        
        if ($this->input->get('status_kepemilikan')) {
            $filter['status_kepemilikan'] = $this->input->get('status_kepemilikan');
        }
        
        if ($this->input->get('kecamatan')) {
            $filter['kecamatan'] = $this->input->get('kecamatan');
        }
        
        if ($this->input->get('search')) {
            $filter['search'] = $this->input->get('search');
        }

        // Get data
        $data['lapak'] = $this->Lapak_model->get_all_lapak($filter);
        $data['stats'] = $this->Lapak_model->get_statistik_lapak();
        $data['filter'] = $filter;
        
        // Dropdown untuk filter
        $data['jenis_lokasi_list'] = $this->Lapak_model->get_jenis_lokasi_list();
        $data['status_kepemilikan_list'] = $this->Lapak_model->get_status_kepemilikan_list();
        
        // Max karyawan per lapak dari settings
        $data['max_karyawan_per_lapak'] = $this->Lapak_model->get_max_karyawan_per_lapak();

        // View data
        $data['page_title'] = 'Data Lapak Penjualan';
        $data['breadcrumb'] = ['Lapak', 'Data Lapak'];

        // Load view
        $this->load->view('templates/header', $data);
        $this->load->view('lapak/index', $data);
        $this->load->view('templates/footer');
    }

    /**
     * Tambah lapak baru
     */
    public function add()
    {
        // Set validation rules
        $this->_set_validation_rules();

        if ($this->form_validation->run() == FALSE) {
            // Data untuk form
            $data['jenis_lokasi_list'] = $this->Lapak_model->get_jenis_lokasi_list();
            $data['status_kepemilikan_list'] = $this->Lapak_model->get_status_kepemilikan_list();
            $data['metode_pembulatan_list'] = $this->Lapak_model->get_metode_pembulatan_list();
            $data['kode_lapak_baru'] = $this->Lapak_model->generate_kode_lapak();

            // View data
            $data['page_title'] = 'Tambah Lapak Baru';
            $data['breadcrumb'] = ['Lapak', 'Tambah'];

            // Load view
            $this->load->view('templates/header', $data);
            $this->load->view('lapak/add', $data);
            $this->load->view('templates/footer');
        } else {
            // Prepare data sesuai dengan struktur database
            $insert_data = [
                'kode_lapak'          => strtoupper($this->input->post('kode_lapak')),
                'nama_lapak'          => $this->input->post('nama_lapak'),
                'alamat'              => $this->input->post('alamat'),
                'kelurahan'           => $this->input->post('kelurahan'),
                'kecamatan'           => $this->input->post('kecamatan'),
                'kota'                => $this->input->post('kota') ?: 'Surabaya',
                'koordinat_lat'       => $this->input->post('koordinat_lat') ?: null,
                'koordinat_lng'       => $this->input->post('koordinat_lng') ?: null,
                'jarak_dari_gudang_km' => $this->input->post('jarak_dari_gudang_km') ?: 0,
                'jenis_lokasi'        => $this->input->post('jenis_lokasi'),
                'status_kepemilikan'  => $this->input->post('status_kepemilikan'),
                'biaya_sewa_bulanan'  => $this->input->post('biaya_sewa_bulanan') ?: 0,
                'kapasitas_jualan'    => $this->input->post('kapasitas_jualan') ?: 100,
                'jam_buka'            => $this->input->post('jam_buka') ?: null,
                'jam_tutup'           => $this->input->post('jam_tutup') ?: null,
                'hari_operasional'    => $this->input->post('hari_operasional') ?: 'Senin-Sabtu',
                'catatan'             => $this->input->post('catatan'),
                'is_active'           => 1,
                // Data bensin
                'km_awal'             => $this->input->post('km_awal') ?: 0,
                'km_akhir'            => $this->input->post('km_akhir') ?: 0,
                'km_per_liter'        => $this->input->post('km_per_liter') ?: 45,
                'harga_bensin_per_liter' => $this->input->post('harga_bensin_per_liter') ?: 10000,
                // Pembulatan bensin
                'metode_pembulatan'   => $this->input->post('metode_pembulatan') ?: 'ceil_5000',
                'uang_bensin_manual'  => $this->input->post('metode_pembulatan') === 'manual' 
                                         ? $this->input->post('uang_bensin_manual') : null,
                'created_by'          => $this->session->userdata('user_id')
            ];

            // Upload foto jika ada
            if (!empty($_FILES['foto_lapak']['name'])) {
                $foto = $this->_upload_foto();
                if ($foto) {
                    $insert_data['foto_lapak'] = $foto;
                }
            }

            // Insert data
            $result = $this->Lapak_model->insert_lapak($insert_data);

            if ($result) {
                $this->session->set_flashdata('success', 'Data lapak berhasil ditambahkan!');
                redirect('lapak');
            } else {
                $this->session->set_flashdata('error', 'Gagal menambahkan data lapak!');
                redirect('lapak/add');
            }
        }
    }

    /**
     * Edit lapak
     * 
     * @param int $id
     */
    public function edit($id)
    {
        // Get data lapak
        $data['lapak'] = $this->Lapak_model->get_lapak_by_id($id);

        if (!$data['lapak']) {
            $this->session->set_flashdata('error', 'Data lapak tidak ditemukan!');
            redirect('lapak');
        }

        // Set validation rules
        $this->_set_validation_rules($id);

        if ($this->form_validation->run() == FALSE) {
            // Data untuk form
            $data['jenis_lokasi_list'] = $this->Lapak_model->get_jenis_lokasi_list();
            $data['status_kepemilikan_list'] = $this->Lapak_model->get_status_kepemilikan_list();
            $data['metode_pembulatan_list'] = $this->Lapak_model->get_metode_pembulatan_list();

            // View data
            $data['page_title'] = 'Edit Lapak';
            $data['breadcrumb'] = ['Lapak', 'Edit'];

            // Load view
            $this->load->view('templates/header', $data);
            $this->load->view('lapak/edit', $data);
            $this->load->view('templates/footer');
        } else {
            // Prepare data sesuai dengan struktur database
            $update_data = [
                'kode_lapak'          => strtoupper($this->input->post('kode_lapak')),
                'nama_lapak'          => $this->input->post('nama_lapak'),
                'alamat'              => $this->input->post('alamat'),
                'kelurahan'           => $this->input->post('kelurahan'),
                'kecamatan'           => $this->input->post('kecamatan'),
                'kota'                => $this->input->post('kota') ?: 'Surabaya',
                'koordinat_lat'       => $this->input->post('koordinat_lat') ?: null,
                'koordinat_lng'       => $this->input->post('koordinat_lng') ?: null,
                'jarak_dari_gudang_km' => $this->input->post('jarak_dari_gudang_km') ?: 0,
                'jenis_lokasi'        => $this->input->post('jenis_lokasi'),
                'status_kepemilikan'  => $this->input->post('status_kepemilikan'),
                'biaya_sewa_bulanan'  => $this->input->post('biaya_sewa_bulanan') ?: 0,
                'kapasitas_jualan'    => $this->input->post('kapasitas_jualan') ?: 100,
                'jam_buka'            => $this->input->post('jam_buka') ?: null,
                'jam_tutup'           => $this->input->post('jam_tutup') ?: null,
                'hari_operasional'    => $this->input->post('hari_operasional'),
                'catatan'             => $this->input->post('catatan'),
                'is_active'           => $this->input->post('is_active') !== null ? $this->input->post('is_active') : 1,
                // Data bensin
                'km_awal'             => $this->input->post('km_awal') ?: 0,
                'km_akhir'            => $this->input->post('km_akhir') ?: 0,
                'km_per_liter'        => $this->input->post('km_per_liter') ?: 45,
                'harga_bensin_per_liter' => $this->input->post('harga_bensin_per_liter') ?: 10000,
                // Pembulatan bensin
                'metode_pembulatan'   => $this->input->post('metode_pembulatan') ?: 'ceil_5000',
                'uang_bensin_manual'  => $this->input->post('metode_pembulatan') === 'manual' 
                                         ? $this->input->post('uang_bensin_manual') : null
            ];

            // Upload foto baru jika ada
            if (!empty($_FILES['foto_lapak']['name'])) {
                $foto = $this->_upload_foto();
                if ($foto) {
                    // Hapus foto lama
                    $this->_delete_foto($data['lapak']->foto_lapak);
                    $update_data['foto_lapak'] = $foto;
                }
            }

            // Update data
            $result = $this->Lapak_model->update_lapak($id, $update_data);

            if ($result) {
                $this->session->set_flashdata('success', 'Data lapak berhasil diupdate!');
                redirect('lapak');
            } else {
                $this->session->set_flashdata('error', 'Gagal mengupdate data lapak!');
                redirect('lapak/edit/' . $id);
            }
        }
    }

    /**
     * Detail lapak
     * 
     * @param int $id
     */
    public function detail($id)
    {
        // Get data lapak dengan detail (termasuk statistik)
        $data['lapak'] = $this->Lapak_model->get_lapak_detail($id);

        if (!$data['lapak']) {
            $this->session->set_flashdata('error', 'Data lapak tidak ditemukan!');
            redirect('lapak');
        }

        // Get karyawan yang ditugaskan di lapak ini
        $data['karyawan_lapak'] = $this->Lapak_model->get_karyawan_by_lapak($id);
        
        // Get slot tersisa
        $data['slot_tersisa'] = $this->Lapak_model->get_slot_tersisa($id);
        $data['max_karyawan'] = $this->Lapak_model->get_max_karyawan_per_lapak();

        // Get trend omset 12 bulan terakhir
        $data['trend_omset'] = $this->Lapak_model->get_trend_omset_lapak($id);

        // Get performa karyawan bulan ini
        $data['performa_karyawan'] = $this->Lapak_model->get_performa_karyawan_lapak(
            $id, date('Y'), date('m')
        );

        // Get omset harian bulan ini
        $data['omset_harian'] = $this->Lapak_model->get_omset_lapak([
            'lapak_id' => $id,
            'bulan' => date('m'),
            'tahun' => date('Y')
        ]);
        
        // Get info bensin untuk lapak (dengan pembulatan)
        $data['info_bensin_lapak'] = $this->Lapak_model->get_info_bensin_lapak($id);
        
        // Get uang bersih alat bulan ini
        $data['uang_bersih_alat'] = $this->Lapak_model->get_uang_bersih_alat_lapak(
            $id, date('m'), date('Y')
        );
        
        // Get riwayat bensin lapak
        $data['riwayat_bensin'] = $this->Lapak_model->get_all_riwayat_bensin_lapak($id);
        
        // Metode pembulatan list untuk display
        $data['metode_pembulatan_list'] = $this->Lapak_model->get_metode_pembulatan_list();

        // Jenis lokasi list untuk display
        $data['jenis_lokasi_list'] = $this->Lapak_model->get_jenis_lokasi_list();

        // View data
        $data['page_title'] = 'Detail Lapak: ' . $data['lapak']->nama_lapak;
        $data['breadcrumb'] = ['Lapak', 'Detail'];

        // Load view
        $this->load->view('templates/header', $data);
        $this->load->view('lapak/detail', $data);
        $this->load->view('templates/footer');
    }

    /**
     * Delete lapak (soft delete - set is_active = 0)
     * 
     * @param int $id
     */
    public function delete($id)
    {
        // Cek role (hanya super_admin)
        if ($this->session->userdata('role') != 'super_admin') {
            $this->session->set_flashdata('error', 'Anda tidak memiliki akses untuk menghapus data!');
            redirect('lapak');
        }

        $lapak = $this->Lapak_model->get_lapak_by_id($id);

        if (!$lapak) {
            $this->session->set_flashdata('error', 'Data lapak tidak ditemukan!');
            redirect('lapak');
        }

        $result = $this->Lapak_model->delete_lapak($id);

        if ($result) {
            $this->session->set_flashdata('success', 'Lapak "' . $lapak->nama_lapak . '" berhasil dinonaktifkan!');
        } else {
            $this->session->set_flashdata('error', 'Gagal menonaktifkan lapak!');
        }

        redirect('lapak');
    }
    
    /**
     * Restore lapak (set is_active = 1)
     * 
     * @param int $id
     */
    public function restore($id)
    {
        // Cek role
        if (!in_array($this->session->userdata('role'), ['super_admin', 'admin'])) {
            $this->session->set_flashdata('error', 'Anda tidak memiliki akses!');
            redirect('lapak');
        }

        $lapak = $this->Lapak_model->get_lapak_by_id($id);

        if (!$lapak) {
            $this->session->set_flashdata('error', 'Data lapak tidak ditemukan!');
            redirect('lapak');
        }

        $result = $this->Lapak_model->restore_lapak($id);

        if ($result) {
            $this->session->set_flashdata('success', 'Lapak "' . $lapak->nama_lapak . '" berhasil diaktifkan kembali!');
        } else {
            $this->session->set_flashdata('error', 'Gagal mengaktifkan lapak!');
        }

        redirect('lapak');
    }

    /**
     * Set validation rules untuk form lapak
     * 
     * @param int $id ID untuk edit (exclude dari unique check)
     */
    private function _set_validation_rules($id = null)
    {
        // Validation untuk kode_lapak
        if ($id) {
            $this->form_validation->set_rules('kode_lapak', 'Kode Lapak', 
                'required|max_length[20]|callback__check_kode_unique[' . $id . ']',
                [
                    'required' => 'Kode lapak wajib diisi!',
                    'max_length' => 'Kode lapak maksimal 20 karakter!'
                ]
            );
        } else {
            $this->form_validation->set_rules('kode_lapak', 'Kode Lapak', 
                'required|max_length[20]|callback__check_kode_unique',
                [
                    'required' => 'Kode lapak wajib diisi!',
                    'max_length' => 'Kode lapak maksimal 20 karakter!'
                ]
            );
        }

        $this->form_validation->set_rules('nama_lapak', 'Nama Lapak', 
            'required|max_length[100]',
            [
                'required' => 'Nama lapak wajib diisi!',
                'max_length' => 'Nama lapak maksimal 100 karakter!'
            ]
        );

        $this->form_validation->set_rules('alamat', 'Alamat', 
            'required',
            ['required' => 'Alamat wajib diisi!']
        );

        $this->form_validation->set_rules('jenis_lokasi', 'Jenis Lokasi', 
            'required',
            ['required' => 'Jenis lokasi wajib dipilih!']
        );

        $this->form_validation->set_rules('status_kepemilikan', 'Status Kepemilikan', 
            'required',
            ['required' => 'Status kepemilikan wajib dipilih!']
        );
        
        $this->form_validation->set_rules('jarak_dari_gudang_km', 'Jarak dari Gudang', 
            'numeric',
            ['numeric' => 'Jarak harus berupa angka!']
        );
        
        $this->form_validation->set_rules('biaya_sewa_bulanan', 'Biaya Sewa', 
            'numeric',
            ['numeric' => 'Biaya sewa harus berupa angka!']
        );
        
        $this->form_validation->set_rules('kapasitas_jualan', 'Kapasitas Jualan', 
            'numeric',
            ['numeric' => 'Kapasitas harus berupa angka!']
        );
        
        // Validasi bensin
        $this->form_validation->set_rules('km_awal', 'KM Awal', 
            'numeric',
            ['numeric' => 'KM Awal harus berupa angka!']
        );
        
        $this->form_validation->set_rules('km_akhir', 'KM Akhir', 
            'numeric',
            ['numeric' => 'KM Akhir harus berupa angka!']
        );
        
        $this->form_validation->set_rules('km_per_liter', 'KM Per Liter', 
            'numeric',
            ['numeric' => 'KM Per Liter harus berupa angka!']
        );
        
        $this->form_validation->set_rules('harga_bensin_per_liter', 'Harga Bensin Per Liter', 
            'numeric',
            ['numeric' => 'Harga Bensin Per Liter harus berupa angka!']
        );
        
        // Validasi pembulatan
        $this->form_validation->set_rules('uang_bensin_manual', 'Uang Bensin Manual', 
            'numeric',
            ['numeric' => 'Uang Bensin Manual harus berupa angka!']
        );
    }

    /**
     * Callback validation untuk cek kode unique
     */
    public function _check_kode_unique($kode, $exclude_id = null)
    {
        if ($this->Lapak_model->is_kode_exists($kode, $exclude_id)) {
            $this->form_validation->set_message('_check_kode_unique', 'Kode lapak sudah digunakan!');
            return FALSE;
        }
        return TRUE;
    }

  /**
 * Upload foto lapak
 * 
 * @return string|bool Nama file atau false
 */
private function _upload_foto()
{
    // Cek apakah ada file yang diupload
    if (empty($_FILES['foto_lapak']['name'])) {
        return false; // Tidak ada file
    }
    
    $upload_path = FCPATH . 'uploads/lapak/'; // Gunakan FCPATH seperti di add()
    
    // Buat folder jika belum ada
    if (!is_dir($upload_path)) {
        mkdir($upload_path, 0777, TRUE);
    }
    
    @chmod($upload_path, 0777); // Pastikan writable
    
    $config = array(
        'upload_path'      => $upload_path,
        'allowed_types'    => 'jpg|jpeg|png',
        'max_size'         => 30720, // 30MB
        'file_name'        => 'lapak_' . md5(time() . rand(1000, 9999)),
        'encrypt_name'     => FALSE, // Sudah custom file_name
        'file_ext_tolower' => TRUE,
        'remove_spaces'    => TRUE
    );
    
    $this->load->library('upload', $config);
    $this->upload->initialize($config); // PENTING: Initialize ulang config
    
    if ($this->upload->do_upload('foto_lapak')) { // Pastikan nama field sesuai dengan form
        return $this->upload->data('file_name');
    } else {
        $error = $this->upload->display_errors('', '');
        $this->session->set_flashdata('warning', 'Upload foto gagal: ' . $error);
        return false;
    }
}

    /**
     * Delete foto lapak
     * 
     * @param string $filename
     * @return bool
     */
    private function _delete_foto($filename)
    {
        if ($filename && file_exists('./uploads/lapak/' . $filename)) {
            return unlink('./uploads/lapak/' . $filename);
        }
        return false;
    }

    // ==========================================
    // SECTION 2: PENUGASAN KARYAWAN
    // ==========================================

    /**
     * Halaman penugasan karyawan ke lapak
     */
    public function penugasan()
    {
        // Get filter
        $filter = [
            'status' => $this->input->get('status') ?: 'aktif',
            'lapak_id' => $this->input->get('lapak_id'),
            'jenis_penugasan' => $this->input->get('jenis_penugasan'),
            'is_primary' => $this->input->get('is_primary')
        ];
        
        // Remove empty filters
        $filter = array_filter($filter, function($v) { return $v !== null && $v !== ''; });

        // Get data
        $data['penugasan'] = $this->Lapak_model->get_all_penugasan($filter);
        $data['filter'] = $filter;

        // Dropdown
        $data['lapak_list'] = $this->Lapak_model->get_dropdown_lapak();
        $data['karyawan_list'] = $this->Karyawan_model->get_karyawan_aktif();
        $data['jenis_penugasan_list'] = $this->Lapak_model->get_jenis_penugasan_list();
        
        // Max karyawan per lapak
        $data['max_karyawan_per_lapak'] = $this->Lapak_model->get_max_karyawan_per_lapak();
        
        // Get lapak tersedia (masih ada slot)
        $data['lapak_tersedia'] = $this->Lapak_model->get_lapak_tersedia();

        // View data
        $data['page_title'] = 'Penugasan Karyawan ke Lapak';
        $data['breadcrumb'] = ['Lapak', 'Penugasan'];

        // Load view
        $this->load->view('templates/header', $data);
        $this->load->view('lapak/penugasan', $data);
        $this->load->view('templates/footer');
    }

    /**
     * Form tambah penugasan
     */
    public function penugasan_add()
    {
        // Validation rules
        $this->form_validation->set_rules('karyawan_id', 'Karyawan', 'required');
        $this->form_validation->set_rules('lapak_id', 'Lapak', 'required');
        $this->form_validation->set_rules('jenis_penugasan', 'Jenis Penugasan', 'required');
        $this->form_validation->set_rules('tanggal_mulai', 'Tanggal Mulai', 'required');

        if ($this->form_validation->run() == FALSE) {
            // Get semua penugasan aktif untuk cek slot
            $data['penugasan_aktif'] = $this->Lapak_model->get_penugasan_aktif();
            
            // Get semua lapak (aktif) dengan info lengkap
            $data['lapak_list'] = $this->Lapak_model->get_all_lapak(['is_active' => 1]);
            
            // Get lapak yang masih tersedia slot
            $data['lapak_tersedia'] = $this->Lapak_model->get_lapak_tersedia();
            
            // Get karyawan aktif
            $data['karyawan_list'] = $this->Karyawan_model->get_karyawan_aktif();
            
            // Get jenis penugasan list
            $data['jenis_penugasan_list'] = $this->Lapak_model->get_jenis_penugasan_list();
            
            // Pre-select lapak jika dari parameter GET
            $data['selected_lapak'] = $this->input->get('lapak_id');
            $data['preselect_lapak'] = $this->input->get('lapak_id');
            
            // Get karyawan yang belum ditugaskan di lapak tertentu
            if ($data['selected_lapak']) {
                $data['karyawan_available'] = $this->Lapak_model->get_karyawan_belum_ditugaskan($data['selected_lapak']);
            }
            
            // Max karyawan per lapak untuk info
            $data['max_karyawan_per_lapak'] = $this->Lapak_model->get_max_karyawan_per_lapak();

            // View data
            $data['page_title'] = 'Tambah Penugasan Karyawan';
            $data['breadcrumb'] = ['Lapak', 'Penugasan', 'Tambah'];

            // Load view
            $this->load->view('templates/header', $data);
            $this->load->view('lapak/penugasan_add', $data);
            $this->load->view('templates/footer');
        } else {
            $karyawan_id = $this->input->post('karyawan_id');
            $lapak_id = $this->input->post('lapak_id');

            // Prepare data untuk assign
            $assign_data = [
                'karyawan_id' => $karyawan_id,
                'lapak_id' => $lapak_id,
                'jenis_penugasan' => $this->input->post('jenis_penugasan'),
                'tanggal_mulai' => $this->input->post('tanggal_mulai'),
                'catatan' => $this->input->post('catatan') ?: $this->input->post('keterangan'),
                'created_by' => $this->session->userdata('user_id')
            ];

            $result = $this->Lapak_model->assign_karyawan($assign_data);

            if ($result['success']) {
                $this->session->set_flashdata('success', 'Penugasan karyawan berhasil ditambahkan! (ID: ' . $result['penugasan_id'] . ')');
                redirect('lapak/penugasan');
            } else {
                $this->session->set_flashdata('error', $result['message']);
                redirect('lapak/penugasan_add');
            }
        }
    }

    /**
     * Edit penugasan
     * 
     * @param int $id
     */
    public function penugasan_edit($id)
    {
        $data['penugasan'] = $this->Lapak_model->get_penugasan_by_id($id);

        if (!$data['penugasan']) {
            $this->session->set_flashdata('error', 'Data penugasan tidak ditemukan!');
            redirect('lapak/penugasan');
        }

        // Validation rules
        $this->form_validation->set_rules('jenis_penugasan', 'Jenis Penugasan', 'required');
        $this->form_validation->set_rules('tanggal_mulai', 'Tanggal Mulai', 'required');

        if ($this->form_validation->run() == FALSE) {
            // Data untuk form
            $data['lapak_list'] = $this->Lapak_model->get_dropdown_lapak();
            $data['karyawan_list'] = $this->Karyawan_model->get_karyawan_aktif();
            $data['jenis_penugasan_list'] = $this->Lapak_model->get_jenis_penugasan_list();

            // View data
            $data['page_title'] = 'Edit Penugasan Karyawan';
            $data['breadcrumb'] = ['Lapak', 'Penugasan', 'Edit'];

            // Load view
            $this->load->view('templates/header', $data);
            $this->load->view('lapak/penugasan_edit', $data);
            $this->load->view('templates/footer');
        } else {
            // Prepare data
            $update_data = [
                'jenis_penugasan' => $this->input->post('jenis_penugasan'),
                'tanggal_mulai' => $this->input->post('tanggal_mulai'),
                'tanggal_selesai' => $this->input->post('tanggal_selesai') ?: null,
                'status' => $this->input->post('status'),
                'catatan' => $this->input->post('catatan')
            ];

            // Update
            $result = $this->Lapak_model->update_penugasan($id, $update_data);

            if ($result) {
                $this->session->set_flashdata('success', 'Penugasan berhasil diupdate!');
                redirect('lapak/penugasan');
            } else {
                $this->session->set_flashdata('error', 'Gagal mengupdate penugasan!');
                redirect('lapak/penugasan_edit/' . $id);
            }
        }
    }

    /**
     * Set penugasan sebagai primary
     * 
     * @param int $id Penugasan ID
     */
    public function penugasan_set_primary($id)
    {
        $penugasan = $this->Lapak_model->get_penugasan_by_id($id);

        if (!$penugasan) {
            $this->session->set_flashdata('error', 'Data penugasan tidak ditemukan!');
            redirect('lapak/penugasan');
        }

        $result = $this->Lapak_model->set_as_primary($id);

        if ($result) {
            $this->session->set_flashdata('success', 'Karyawan berhasil dijadikan primary di lapak!');
        } else {
            $this->session->set_flashdata('error', 'Gagal mengubah status primary!');
        }

        redirect('lapak/penugasan');
    }

    /**
     * Akhiri penugasan
     * 
     * @param int $id
     */
    public function penugasan_end($id)
    {
        $penugasan = $this->Lapak_model->get_penugasan_by_id($id);

        if (!$penugasan) {
            $this->session->set_flashdata('error', 'Data penugasan tidak ditemukan!');
            redirect('lapak/penugasan');
        }

        $tanggal_selesai = $this->input->post('tanggal_selesai') ?: date('Y-m-d');
        $result = $this->Lapak_model->end_penugasan($id, $tanggal_selesai);

        if ($result) {
            $this->session->set_flashdata('success', 'Penugasan berhasil diakhiri!');
        } else {
            $this->session->set_flashdata('error', 'Gagal mengakhiri penugasan!');
        }

        redirect('lapak/penugasan');
    }
    
    /**
     * Batalkan penugasan
     * 
     * @param int $id
     */
    public function penugasan_cancel($id)
    {
        $penugasan = $this->Lapak_model->get_penugasan_by_id($id);

        if (!$penugasan) {
            $this->session->set_flashdata('error', 'Data penugasan tidak ditemukan!');
            redirect('lapak/penugasan');
        }

        $result = $this->Lapak_model->cancel_penugasan($id);

        if ($result) {
            $this->session->set_flashdata('success', 'Penugasan berhasil dibatalkan!');
        } else {
            $this->session->set_flashdata('error', 'Gagal membatalkan penugasan!');
        }

        redirect('lapak/penugasan');
    }

    /**
     * Delete penugasan (hard delete)
     * 
     * @param int $id
     */
    public function penugasan_delete($id)
    {
        // Cek role
        if ($this->session->userdata('role') != 'super_admin') {
            $this->session->set_flashdata('error', 'Anda tidak memiliki akses!');
            redirect('lapak/penugasan');
        }

        $result = $this->Lapak_model->delete_penugasan($id);

        if ($result) {
            $this->session->set_flashdata('success', 'Penugasan berhasil dihapus!');
        } else {
            $this->session->set_flashdata('error', 'Gagal menghapus penugasan!');
        }

        redirect('lapak/penugasan');
    }
    
    /**
     * Halaman detail penugasan menggunakan view
     */
    public function penugasan_detail($lapak_id = null)
    {
        $data['penugasan_detail'] = $this->Lapak_model->get_penugasan_detail($lapak_id);
        
        if ($lapak_id) {
            $data['lapak'] = $this->Lapak_model->get_lapak_by_id($lapak_id);
        }
        
        $data['lapak_list'] = $this->Lapak_model->get_dropdown_lapak();
        
        // View data
        $data['page_title'] = 'Detail Penugasan Lapak';
        $data['breadcrumb'] = ['Lapak', 'Penugasan', 'Detail'];

        // Load view
        $this->load->view('templates/header', $data);
        $this->load->view('lapak/penugasan_detail', $data);
        $this->load->view('templates/footer');
    }

    // ==========================================
    // SECTION 3: OMSET PER LAPAK
    // ==========================================

    /**
     * Halaman omset per lapak
     */
    public function omset()
    {
        // Get filter
        $filter = [
            'lapak_id' => $this->input->get('lapak_id'),
            'bulan' => $this->input->get('bulan') ?: date('m'),
            'tahun' => $this->input->get('tahun') ?: date('Y')
        ];

        // Get data omset
        $data['omset'] = $this->Lapak_model->get_omset_lapak($filter);
        $data['filter'] = $filter;

        // Dropdown
        $data['lapak_list'] = $this->Lapak_model->get_dropdown_lapak();
        $data['cuaca_list'] = $this->Lapak_model->get_cuaca_list();

        // Rekap bulanan
        $data['rekap_bulanan'] = $this->Lapak_model->get_rekap_omset_bulanan(
            $filter['tahun'], $filter['bulan']
        );
        
        // Cek libur massal periode ini
        $data['libur_massal'] = $this->Lapak_model->get_libur_massal_periode(
            $filter['bulan'], $filter['tahun']
        );

        // View data
        $data['page_title'] = 'Omset Per Lapak';
        $data['breadcrumb'] = ['Lapak', 'Omset'];

        // Load view
        $this->load->view('templates/header', $data);
        $this->load->view('lapak/omset', $data);
        $this->load->view('templates/footer');
    }

    /**
     * Input omset harian
     */
    public function omset_input()
    {
        // Validation
        $this->form_validation->set_rules('lapak_id', 'Lapak', 'required');
        $this->form_validation->set_rules('karyawan_id', 'Karyawan', 'required');
        $this->form_validation->set_rules('tanggal', 'Tanggal', 'required');
        $this->form_validation->set_rules('omset_harian', 'Omset Harian', 'required|numeric');

        if ($this->form_validation->run() == FALSE) {
            // Data untuk form
            $data['lapak_list'] = $this->Lapak_model->get_dropdown_lapak();
            $data['karyawan_list'] = $this->Karyawan_model->get_karyawan_aktif();
            $data['cuaca_list'] = $this->Lapak_model->get_cuaca_list();
            $data['tanggal'] = $this->input->get('tanggal') ?: date('Y-m-d');
            
            // Pre-select lapak jika dari parameter
            $data['selected_lapak'] = $this->input->get('lapak_id');
            
            // Cek apakah tanggal ini libur massal
            $data['is_libur_massal'] = $this->Lapak_model->get_libur_massal($data['tanggal']);

            // View data
            $data['page_title'] = 'Input Omset Harian';
            $data['breadcrumb'] = ['Lapak', 'Omset', 'Input'];

            // Load view
            $this->load->view('templates/header', $data);
            $this->load->view('lapak/omset_input', $data);
            $this->load->view('templates/footer');
        } else {
            // Prepare data
            $omset_data = [
                'lapak_id' => $this->input->post('lapak_id'),
                'karyawan_id' => $this->input->post('karyawan_id'),
                'tanggal' => $this->input->post('tanggal'),
                'omset_harian' => $this->input->post('omset_harian'),
                'jumlah_porsi' => $this->input->post('jumlah_porsi') ?: 0,
                'modal_harian' => $this->input->post('modal_harian') ?: 0,
                'cuaca' => $this->input->post('cuaca'),
                'catatan' => $this->input->post('catatan')
            ];

            // Insert atau update
            $existing = $this->Lapak_model->get_or_create_omset(
                $omset_data['lapak_id'], 
                $omset_data['karyawan_id'], 
                $omset_data['tanggal']
            );

            if ($existing && $existing->id) {
                $result = $this->Lapak_model->update_omset($existing->id, $omset_data);
                $message = 'Data omset berhasil diupdate!';
            } else {
                $result = $this->Lapak_model->insert_omset($omset_data);
                $message = 'Data omset berhasil ditambahkan!';
            }

            if ($result) {
                $this->session->set_flashdata('success', $message);
                redirect('lapak/omset');
            } else {
                $this->session->set_flashdata('error', 'Gagal menyimpan data omset!');
                redirect('lapak/omset_input');
            }
        }
    }

    /**
     * Edit omset
     * 
     * @param int $id
     */
    public function omset_edit($id)
    {
        $data['omset'] = $this->Lapak_model->get_omset_by_id($id);

        if (!$data['omset']) {
            $this->session->set_flashdata('error', 'Data omset tidak ditemukan!');
            redirect('lapak/omset');
        }

        // Validation
        $this->form_validation->set_rules('omset_harian', 'Omset Harian', 'required|numeric');

        if ($this->form_validation->run() == FALSE) {
            // Data untuk form
            $data['lapak_list'] = $this->Lapak_model->get_dropdown_lapak();
            $data['karyawan_list'] = $this->Karyawan_model->get_karyawan_aktif();
            $data['cuaca_list'] = $this->Lapak_model->get_cuaca_list();

            // View data
            $data['page_title'] = 'Edit Omset';
            $data['breadcrumb'] = ['Lapak', 'Omset', 'Edit'];

            // Load view
            $this->load->view('templates/header', $data);
            $this->load->view('lapak/omset_edit', $data);
            $this->load->view('templates/footer');
        } else {
            // Prepare data
            $update_data = [
                'omset_harian' => $this->input->post('omset_harian'),
                'jumlah_porsi' => $this->input->post('jumlah_porsi') ?: 0,
                'modal_harian' => $this->input->post('modal_harian') ?: 0,
                'cuaca' => $this->input->post('cuaca'),
                'catatan' => $this->input->post('catatan')
            ];

            $result = $this->Lapak_model->update_omset($id, $update_data);

            if ($result) {
                $this->session->set_flashdata('success', 'Data omset berhasil diupdate!');
                redirect('lapak/omset');
            } else {
                $this->session->set_flashdata('error', 'Gagal mengupdate data omset!');
                redirect('lapak/omset_edit/' . $id);
            }
        }
    }

    /**
     * Delete omset
     * 
     * @param int $id
     */
    public function omset_delete($id)
    {
        // Cek role
        if ($this->session->userdata('role') != 'super_admin') {
            $this->session->set_flashdata('error', 'Anda tidak memiliki akses!');
            redirect('lapak/omset');
        }

        $result = $this->Lapak_model->delete_omset($id);

        if ($result) {
            $this->session->set_flashdata('success', 'Data omset berhasil dihapus!');
        } else {
            $this->session->set_flashdata('error', 'Gagal menghapus data omset!');
        }

        redirect('lapak/omset');
    }

    /**
     * Sync omset dari kehadiran
     */
    public function omset_sync()
    {
        $tanggal = $this->input->get('tanggal') ?: date('Y-m-d');
        
        $count = $this->Lapak_model->sync_omset_from_kehadiran($tanggal);

        $this->session->set_flashdata('success', "Berhasil sinkronisasi {$count} data omset dari kehadiran!");
        redirect('lapak/omset');
    }

    // ==========================================
    // SECTION 4: UANG BERSIH ALAT
    // ==========================================
    
    /**
     * Halaman uang bersih alat lapak
     */
    public function uang_bersih_alat()
    {
        $bulan = $this->input->get('bulan') ?: date('m');
        $tahun = $this->input->get('tahun') ?: date('Y');
        
        $data['rekap_uang_bersih_alat'] = $this->Lapak_model->get_rekap_uang_bersih_alat($bulan, $tahun);
        $data['bulan'] = $bulan;
        $data['tahun'] = $tahun;
        
        // Get setting nominal uang bersih alat
        $data['nominal_uang_bersih'] = $this->Lapak_model->get_setting_uang_bersih_alat();
        
        // Get total lapak aktif
        $data['total_lapak_aktif'] = count($this->Lapak_model->get_lapak_aktif());
        
        // Dropdown lapak
        $data['lapak_list'] = $this->Lapak_model->get_dropdown_lapak();
        
        // View data
        $data['page_title'] = 'Uang Bersih Alat Per Lapak';
        $data['breadcrumb'] = ['Lapak', 'Uang Bersih Alat'];

        // Load view
        $this->load->view('templates/header', $data);
        $this->load->view('lapak/uang_bersih_alat', $data);
        $this->load->view('templates/footer');
    }
    
    /**
     * Detail uang bersih alat per lapak
     * 
     * @param int $lapak_id
     */
    public function uang_bersih_alat_detail($lapak_id)
    {
        $bulan = $this->input->get('bulan') ?: date('m');
        $tahun = $this->input->get('tahun') ?: date('Y');
        
        $data['lapak'] = $this->Lapak_model->get_lapak_by_id($lapak_id);
        
        if (!$data['lapak']) {
            $this->session->set_flashdata('error', 'Data lapak tidak ditemukan!');
            redirect('lapak/uang_bersih_alat');
        }
        
        $data['uang_bersih_alat'] = $this->Lapak_model->get_uang_bersih_alat_lapak($lapak_id, $bulan, $tahun);
        $data['total'] = $this->Lapak_model->get_total_uang_bersih_alat_lapak($lapak_id, $bulan, $tahun);
        $data['bulan'] = $bulan;
        $data['tahun'] = $tahun;
        
        // View data
        $data['page_title'] = 'Detail Uang Bersih Alat: ' . $data['lapak']->nama_lapak;
        $data['breadcrumb'] = ['Lapak', 'Uang Bersih Alat', 'Detail'];

        // Load view
        $this->load->view('templates/header', $data);
        $this->load->view('lapak/uang_bersih_alat_detail', $data);
        $this->load->view('templates/footer');
    }
    
    /**
     * Generate uang bersih alat untuk periode tertentu
     */
    public function generate_uang_bersih_alat()
    {
        $bulan = $this->input->post('bulan') ?: date('m');
        $tahun = $this->input->post('tahun') ?: date('Y');
        $created_by = $this->session->userdata('user_id');
        
        $count = $this->Lapak_model->generate_uang_bersih_alat($bulan, $tahun, $created_by);
        
        if ($count > 0) {
            $this->session->set_flashdata('success', "Berhasil generate uang bersih alat untuk {$count} karyawan!");
        } else {
            $this->session->set_flashdata('warning', 'Tidak ada data yang di-generate. Mungkin sudah ada atau tidak ada lapak aktif dengan karyawan.');
        }
        
        redirect('lapak/uang_bersih_alat?bulan=' . $bulan . '&tahun=' . $tahun);
    }
    
    /**
     * Input uang bersih alat manual
     */
    public function uang_bersih_alat_add()
    {
        // Validation
        $this->form_validation->set_rules('lapak_id', 'Lapak', 'required');
        $this->form_validation->set_rules('karyawan_id', 'Karyawan', 'required');
        $this->form_validation->set_rules('bulan', 'Bulan', 'required');
        $this->form_validation->set_rules('tahun', 'Tahun', 'required');
        $this->form_validation->set_rules('jumlah', 'Jumlah', 'required|numeric');

        if ($this->form_validation->run() == FALSE) {
            // Data untuk form
            $data['lapak_list'] = $this->Lapak_model->get_dropdown_lapak();
            $data['karyawan_list'] = $this->Karyawan_model->get_karyawan_aktif();
            $data['nominal_default'] = $this->Lapak_model->get_setting_uang_bersih_alat();

            // View data
            $data['page_title'] = 'Input Uang Bersih Alat';
            $data['breadcrumb'] = ['Lapak', 'Uang Bersih Alat', 'Input'];

            // Load view
            $this->load->view('templates/header', $data);
            $this->load->view('lapak/uang_bersih_alat_add', $data);
            $this->load->view('templates/footer');
        } else {
            $insert_data = [
                'lapak_id' => $this->input->post('lapak_id'),
                'karyawan_id' => $this->input->post('karyawan_id'),
                'bulan' => $this->input->post('bulan'),
                'tahun' => $this->input->post('tahun'),
                'jumlah' => $this->input->post('jumlah'),
                'keterangan' => $this->input->post('keterangan'),
                'created_by' => $this->session->userdata('user_id')
            ];
            
            $result = $this->Lapak_model->insert_uang_bersih_alat($insert_data);
            
            if ($result) {
                $this->session->set_flashdata('success', 'Data uang bersih alat berhasil ditambahkan!');
                redirect('lapak/uang_bersih_alat');
            } else {
                $this->session->set_flashdata('error', 'Gagal menambahkan data uang bersih alat!');
                redirect('lapak/uang_bersih_alat_add');
            }
        }
    }
    
    /**
     * Delete uang bersih alat
     * 
     * @param int $id
     */
    public function uang_bersih_alat_delete($id)
    {
        // Cek role
        if ($this->session->userdata('role') != 'super_admin') {
            $this->session->set_flashdata('error', 'Anda tidak memiliki akses!');
            redirect('lapak/uang_bersih_alat');
        }

        $result = $this->Lapak_model->delete_uang_bersih_alat($id);

        if ($result) {
            $this->session->set_flashdata('success', 'Data uang bersih alat berhasil dihapus!');
        } else {
            $this->session->set_flashdata('error', 'Gagal menghapus data uang bersih alat!');
        }

        redirect('lapak/uang_bersih_alat');
    }

    // ==========================================
    // SECTION 5: UANG BENSIN + PEMBULATAN
    // ==========================================
    
    /**
     * Halaman uang bensin karyawan berdasarkan lapak
     * UPDATED: Menampilkan perbandingan nilai asli vs slip
     */
    public function uang_bensin()
    {
        // Get perbandingan bensin (asli vs slip)
        $data['laporan_bensin'] = $this->Lapak_model->get_perbandingan_bensin_all();
        
        // Total uang bensin
        $data['total_uang_bensin_asli'] = $this->Lapak_model->get_total_uang_bensin_bulanan();
        $data['total_uang_bensin_slip'] = $this->Lapak_model->get_total_uang_bensin_slip();
        $data['total_selisih'] = $data['total_uang_bensin_slip'] - $data['total_uang_bensin_asli'];
        
        // Dropdown lapak
        $data['lapak_list'] = $this->Lapak_model->get_dropdown_lapak();
        
        // Metode pembulatan list
        $data['metode_pembulatan_list'] = $this->Lapak_model->get_metode_pembulatan_list();
        
        // View data
        $data['page_title'] = 'Uang Bensin Per Lapak';
        $data['breadcrumb'] = ['Lapak', 'Uang Bensin'];

        // Load view
        $this->load->view('templates/header', $data);
        $this->load->view('lapak/uang_bensin', $data);
        $this->load->view('templates/footer');
    }
    
    /**
     * Halaman setting pembulatan uang bensin
     */
    public function setting_pembulatan()
    {
        // Get semua lapak dengan info pembulatan
        $data['lapak_list'] = $this->Lapak_model->get_perbandingan_bensin_all();
        
        // Metode pembulatan list
        $data['metode_pembulatan_list'] = $this->Lapak_model->get_metode_pembulatan_list();
        
        // Total
        $data['total_asli'] = $this->Lapak_model->get_total_uang_bensin_bulanan();
        $data['total_slip'] = $this->Lapak_model->get_total_uang_bensin_slip();
        
        // View data
        $data['page_title'] = 'Setting Pembulatan Uang Bensin';
        $data['breadcrumb'] = ['Lapak', 'Uang Bensin', 'Setting Pembulatan'];

        // Load view
        $this->load->view('templates/header', $data);
        $this->load->view('lapak/setting_pembulatan', $data);
        $this->load->view('templates/footer');
    }
    
    /**
     * Update metode pembulatan untuk lapak tertentu
     * 
     * @param int $lapak_id
     */
    public function update_pembulatan($lapak_id = null)
    {
        // Jika POST request
        if ($this->input->post()) {
            $lapak_id = $this->input->post('lapak_id');
            $metode = $this->input->post('metode_pembulatan');
            $nilai_manual = $this->input->post('uang_bensin_manual');
            
            // Validasi
            if (!$lapak_id || !$metode) {
                $this->session->set_flashdata('error', 'Data tidak lengkap!');
                redirect('lapak/setting_pembulatan');
            }
            
            // Jika manual, harus ada nilai
            if ($metode === 'manual' && empty($nilai_manual)) {
                $this->session->set_flashdata('error', 'Nilai manual harus diisi untuk metode Manual!');
                redirect('lapak/setting_pembulatan');
            }
            
            $result = $this->Lapak_model->update_metode_pembulatan($lapak_id, $metode, $nilai_manual);
            
            if ($result) {
                $this->session->set_flashdata('success', 'Metode pembulatan berhasil diupdate!');
            } else {
                $this->session->set_flashdata('error', 'Gagal mengupdate metode pembulatan!');
            }
            
            redirect('lapak/setting_pembulatan');
        }
        
        // Jika GET request dengan lapak_id, tampilkan form edit
        if ($lapak_id) {
            $data['lapak'] = $this->Lapak_model->get_lapak_by_id($lapak_id);
            
            if (!$data['lapak']) {
                $this->session->set_flashdata('error', 'Lapak tidak ditemukan!');
                redirect('lapak/setting_pembulatan');
            }
            
            $data['info_bensin'] = $this->Lapak_model->get_info_bensin_lapak($lapak_id);
            $data['metode_pembulatan_list'] = $this->Lapak_model->get_metode_pembulatan_list();
            
            // View data
            $data['page_title'] = 'Edit Pembulatan: ' . $data['lapak']->nama_lapak;
            $data['breadcrumb'] = ['Lapak', 'Uang Bensin', 'Edit Pembulatan'];

            // Load view
            $this->load->view('templates/header', $data);
            $this->load->view('lapak/edit_pembulatan', $data);
            $this->load->view('templates/footer');
        } else {
            redirect('lapak/setting_pembulatan');
        }
    }
    
    /**
     * Bulk update metode pembulatan untuk semua lapak
     */
    public function bulk_update_pembulatan()
    {
        $metode = $this->input->post('metode_pembulatan');
        
        if (!$metode || $metode === 'manual') {
            $this->session->set_flashdata('error', 'Metode tidak valid! Bulk update tidak bisa untuk metode Manual.');
            redirect('lapak/setting_pembulatan');
        }
        
        $count = $this->Lapak_model->bulk_update_metode_pembulatan($metode);
        
        if ($count > 0) {
            $this->session->set_flashdata('success', "Berhasil update metode pembulatan untuk {$count} lapak!");
        } else {
            $this->session->set_flashdata('warning', 'Tidak ada data yang diupdate.');
        }
        
        redirect('lapak/setting_pembulatan');
    }
    
    /**
     * Update data bensin lapak
     * 
     * @param int $lapak_id
     */
    public function update_bensin($lapak_id)
    {
        $data['lapak'] = $this->Lapak_model->get_lapak_by_id($lapak_id);
        
        if (!$data['lapak']) {
            $this->session->set_flashdata('error', 'Data lapak tidak ditemukan!');
            redirect('lapak/uang_bensin');
        }
        
        // Validation
        $this->form_validation->set_rules('km_awal', 'KM Awal', 'required|numeric');
        $this->form_validation->set_rules('km_akhir', 'KM Akhir', 'required|numeric');
        
        if ($this->form_validation->run() == FALSE) {
            // Get info bensin saat ini
            $data['info_bensin'] = $this->Lapak_model->get_info_bensin_lapak($lapak_id);
            $data['metode_pembulatan_list'] = $this->Lapak_model->get_metode_pembulatan_list();
            
            // View data
            $data['page_title'] = 'Update Bensin Lapak: ' . $data['lapak']->nama_lapak;
            $data['breadcrumb'] = ['Lapak', 'Uang Bensin', 'Update'];

            // Load view
            $this->load->view('templates/header', $data);
            $this->load->view('lapak/update_bensin', $data);
            $this->load->view('templates/footer');
        } else {
            $km_awal = $this->input->post('km_awal');
            $km_akhir = $this->input->post('km_akhir');
            $km_per_liter = $this->input->post('km_per_liter') ?: null;
            $harga_bensin = $this->input->post('harga_bensin_per_liter') ?: null;
            
            $result = $this->Lapak_model->update_bensin_lapak($lapak_id, $km_awal, $km_akhir, $km_per_liter, $harga_bensin);
            
            // Update juga metode pembulatan jika ada
            if ($this->input->post('metode_pembulatan')) {
                $metode = $this->input->post('metode_pembulatan');
                $nilai_manual = $metode === 'manual' ? $this->input->post('uang_bensin_manual') : null;
                $this->Lapak_model->update_metode_pembulatan($lapak_id, $metode, $nilai_manual);
            }
            
            if ($result) {
                $this->session->set_flashdata('success', 'Data bensin berhasil diupdate!');
            } else {
                $this->session->set_flashdata('error', 'Gagal mengupdate data bensin!');
            }
            
            redirect('lapak/uang_bensin');
        }
    }
    
    /**
     * Halaman riwayat bensin
     */
    public function riwayat_bensin()
    {
        $bulan = $this->input->get('bulan') ?: date('m');
        $tahun = $this->input->get('tahun') ?: date('Y');
        
        // Get rekap riwayat bensin
        $data['rekap_riwayat'] = $this->Lapak_model->get_rekap_riwayat_bensin($bulan, $tahun);
        $data['bulan'] = $bulan;
        $data['tahun'] = $tahun;
        
        // Dropdown lapak
        $data['lapak_list'] = $this->Lapak_model->get_dropdown_lapak();
        
        // View data
        $data['page_title'] = 'Riwayat Bensin Per Lapak';
        $data['breadcrumb'] = ['Lapak', 'Riwayat Bensin'];

        // Load view
        $this->load->view('templates/header', $data);
        $this->load->view('lapak/riwayat_bensin', $data);
        $this->load->view('templates/footer');
    }
    
    /**
     * Arsipkan data bensin bulan ini ke riwayat
     */
    public function arsipkan_bensin()
    {
        $bulan = $this->input->post('bulan') ?: date('m');
        $tahun = $this->input->post('tahun') ?: date('Y');
        $created_by = $this->session->userdata('user_id');
        
        $count = $this->Lapak_model->arsipkan_bensin_bulan($bulan, $tahun, $created_by);
        
        if ($count > 0) {
            $this->session->set_flashdata('success', "Berhasil mengarsipkan data bensin untuk {$count} lapak!");
        } else {
            $this->session->set_flashdata('warning', 'Tidak ada data yang diarsipkan.');
        }
        
        redirect('lapak/riwayat_bensin?bulan=' . $bulan . '&tahun=' . $tahun);
    }

    // ==========================================
    // SECTION 6: RANKING & LAPORAN
    // ==========================================

    /**
     * Halaman ranking lapak
     */
    public function ranking()
    {
        // Get filter
        $bulan = $this->input->get('bulan') ?: date('m');
        $tahun = $this->input->get('tahun') ?: date('Y');
        $limit = $this->input->get('limit') ?: 20;

        // Get ranking
        $data['ranking'] = $this->Lapak_model->get_ranking_lapak($tahun, $bulan, $limit);
        $data['bulan'] = $bulan;
        $data['tahun'] = $tahun;
        $data['limit'] = $limit;

        // View data
        $data['page_title'] = 'Ranking Lapak';
        $data['breadcrumb'] = ['Lapak', 'Ranking'];

        // Load view
        $this->load->view('templates/header', $data);
        $this->load->view('lapak/ranking', $data);
        $this->load->view('templates/footer');
    }

    /**
     * Laporan lapak
     */
    public function laporan()
    {
        // Get filter
        $filter = [
            'lapak_id' => $this->input->get('lapak_id'),
            'bulan' => $this->input->get('bulan') ?: date('m'),
            'tahun' => $this->input->get('tahun') ?: date('Y'),
            'jenis_laporan' => $this->input->get('jenis_laporan') ?: 'bulanan'
        ];

        // Get data berdasarkan jenis laporan
        if ($filter['jenis_laporan'] == 'harian') {
            $tanggal = $this->input->get('tanggal') ?: date('Y-m-d');
            $data['laporan'] = $this->Lapak_model->get_laporan_harian($tanggal);
            $data['tanggal'] = $tanggal;
            
            // Cek libur massal
            $data['is_libur_massal'] = $this->Lapak_model->get_libur_massal($tanggal);
        } else {
            $data['laporan'] = $this->Lapak_model->get_rekap_omset_bulanan(
                $filter['tahun'], $filter['bulan']
            );
            
            // Get libur massal periode
            $data['libur_massal_periode'] = $this->Lapak_model->get_libur_massal_periode(
                $filter['bulan'], $filter['tahun']
            );
        }

        $data['filter'] = $filter;

        // Dropdown
        $data['lapak_list'] = $this->Lapak_model->get_dropdown_lapak();

        // View data
        $data['page_title'] = 'Laporan Lapak';
        $data['breadcrumb'] = ['Lapak', 'Laporan'];

        // Load view
        $this->load->view('templates/header', $data);
        $this->load->view('lapak/laporan', $data);
        $this->load->view('templates/footer');
    }

    /**
     * Export laporan ke Excel
     */
    public function export_excel()
    {
        // Get filter
        $bulan = $this->input->get('bulan') ?: date('m');
        $tahun = $this->input->get('tahun') ?: date('Y');
        $jenis_laporan = $this->input->get('jenis_laporan') ?: 'bulanan';

        // Get data
        if ($jenis_laporan == 'harian') {
            $tanggal = $this->input->get('tanggal') ?: date('Y-m-d');
            $data = $this->Lapak_model->get_laporan_harian($tanggal);
            $judul_periode = date('d F Y', strtotime($tanggal));
        } else {
            $data = $this->Lapak_model->get_rekap_omset_bulanan($tahun, $bulan);
            $judul_periode = $this->_get_nama_bulan($bulan) . ' ' . $tahun;
        }
        
        // Create spreadsheet
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        
        // Set properties
        $spreadsheet->getProperties()
            ->setCreator("System Penggajian Nasi Cokot")
            ->setTitle("Laporan Omset Lapak")
            ->setSubject("Laporan Omset Lapak")
            ->setDescription("Laporan Omset Lapak periode " . $judul_periode);
        
        // Header - Merge cells untuk judul
        $sheet->mergeCells('A1:J1');
        $sheet->setCellValue('A1', 'LAPORAN OMSET LAPAK NASI COKOT');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        
        $sheet->mergeCells('A2:J2');
        $sheet->setCellValue('A2', 'Periode: ' . $judul_periode);
        $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(12);
        $sheet->getStyle('A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        
        // Column headers
        $headers = ['No', 'Kode Lapak', 'Nama Lapak', 'Jenis Lokasi', 'Jarak (km)', 'Total Hari', 'Total Omset', 'Total Porsi', 'Laba Kotor', 'Rata-rata Omset'];
        $column = 'A';
        foreach ($headers as $header) {
            $sheet->setCellValue($column . '4', $header);
            $column++;
        }
        
        // Style header
        $headerStyle = [
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '4472C4']
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => '000000']
                ]
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER
            ]
        ];
        $sheet->getStyle('A4:J4')->applyFromArray($headerStyle);
        
        // Data
        $row = 5;
        $no = 1;
        $total_omset = 0;
        $total_porsi = 0;
        $total_laba = 0;
        
        foreach ($data as $item) {
            $sheet->setCellValue('A' . $row, $no++);
            $sheet->setCellValue('B' . $row, $item->kode_lapak);
            $sheet->setCellValue('C' . $row, $item->nama_lapak);
            $sheet->setCellValue('D' . $row, $item->jenis_lokasi ?? '-');
            $sheet->setCellValue('E' . $row, $item->jarak_dari_gudang_km ?? 0);
            $sheet->setCellValue('F' . $row, $item->total_hari ?? 0);
            $sheet->setCellValue('G' . $row, $item->total_omset ?? 0);
            $sheet->setCellValue('H' . $row, $item->total_porsi ?? 0);
            
            $laba = isset($item->total_laba_kotor) ? $item->total_laba_kotor : (($item->total_omset ?? 0) - ($item->total_modal ?? 0));
            $sheet->setCellValue('I' . $row, $laba);
            
            $sheet->setCellValue('J' . $row, $item->rata_omset ?? 0);
            
            $total_omset += ($item->total_omset ?? 0);
            $total_porsi += ($item->total_porsi ?? 0);
            $total_laba += $laba;
            
            $sheet->getStyle('A' . $row . ':J' . $row)->applyFromArray([
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        'color' => ['rgb' => '000000']
                    ]
                ]
            ]);
            
            $sheet->getStyle('G' . $row)->getNumberFormat()->setFormatCode('#,##0');
            $sheet->getStyle('I' . $row)->getNumberFormat()->setFormatCode('#,##0');
            $sheet->getStyle('J' . $row)->getNumberFormat()->setFormatCode('#,##0');
            
            $row++;
        }
        
        // Total row
        $sheet->mergeCells('A' . $row . ':F' . $row);
        $sheet->setCellValue('A' . $row, 'TOTAL');
        $sheet->setCellValue('G' . $row, $total_omset);
        $sheet->setCellValue('H' . $row, $total_porsi);
        $sheet->setCellValue('I' . $row, $total_laba);
        
        $totalStyle = [
            'font' => ['bold' => true],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'E7E6E6']
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => '000000']
                ]
            ]
        ];
        $sheet->getStyle('A' . $row . ':J' . $row)->applyFromArray($totalStyle);
        $sheet->getStyle('A' . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        
        $sheet->getStyle('G' . $row)->getNumberFormat()->setFormatCode('#,##0');
        $sheet->getStyle('I' . $row)->getNumberFormat()->setFormatCode('#,##0');
        
        foreach (range('A', 'J') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
        
        $sheet->getRowDimension('1')->setRowHeight(25);
        $sheet->getRowDimension('2')->setRowHeight(20);
        $sheet->getRowDimension('4')->setRowHeight(20);

        $filename = 'Laporan_Omset_Lapak_' . str_replace(' ', '_', $judul_periode) . '.xlsx';
        
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="' . $filename . '"');
        header('Cache-Control: max-age=0');
        header('Cache-Control: max-age=1');
        header('Expires: Mon, 26 Jul 1997 05:00:00 GMT');
        header('Last-Modified: ' . gmdate('D, d M Y H:i:s') . ' GMT');
        header('Cache-Control: cache, must-revalidate');
        header('Pragma: public');

        $writer = new Xlsx($spreadsheet);
        $writer->save('php://output');
        exit;
    }

    /**
     * Print laporan
     */
    public function print_laporan()
    {
        // Get filter
        $bulan = $this->input->get('bulan') ?: date('m');
        $tahun = $this->input->get('tahun') ?: date('Y');
        $jenis_laporan = $this->input->get('jenis_laporan') ?: 'bulanan';

        // Get data
        if ($jenis_laporan == 'harian') {
            $tanggal = $this->input->get('tanggal') ?: date('Y-m-d');
            $data['laporan'] = $this->Lapak_model->get_laporan_harian($tanggal);
            $data['tanggal'] = $tanggal;
            $data['judul_periode'] = date('d F Y', strtotime($tanggal));
            $data['is_libur_massal'] = $this->Lapak_model->get_libur_massal($tanggal);
        } else {
            $data['laporan'] = $this->Lapak_model->get_rekap_omset_bulanan($tahun, $bulan);
            $data['bulan'] = $bulan;
            $data['tahun'] = $tahun;
            $data['nama_bulan'] = $this->_get_nama_bulan($bulan);
            $data['judul_periode'] = $this->_get_nama_bulan($bulan) . ' ' . $tahun;
            $data['libur_massal_periode'] = $this->Lapak_model->get_libur_massal_periode($bulan, $tahun);
        }
        
        $data['jenis_laporan'] = $jenis_laporan;

        // Load view untuk print
        $this->load->view('lapak/print_laporan', $data);
    }

    // ==========================================
    // SECTION 7: AJAX ENDPOINTS
    // ==========================================

    /**
     * Get karyawan by lapak (AJAX)
     */
    public function ajax_get_karyawan_by_lapak()
    {
        $lapak_id = $this->input->post('lapak_id');
        
        if (!$lapak_id) {
            echo json_encode([
                'status' => false,
                'message' => 'Lapak ID tidak valid'
            ]);
            return;
        }
        
        $karyawan = $this->Lapak_model->get_karyawan_by_lapak($lapak_id);
        $max = $this->Lapak_model->get_max_karyawan_per_lapak();
        $slot_tersisa = $this->Lapak_model->get_slot_tersisa($lapak_id);
        
        echo json_encode([
            'status' => true,
            'data' => $karyawan,
            'count' => count($karyawan),
            'max_karyawan' => $max,
            'slot_tersisa' => $slot_tersisa,
            'can_add_more' => $slot_tersisa > 0
        ]);
    }

    /**
     * Get karyawan yang belum ditugaskan (AJAX)
     */
    public function ajax_get_karyawan_available()
    {
        $lapak_id = $this->input->post('lapak_id');
        
        $karyawan = $this->Lapak_model->get_karyawan_belum_ditugaskan($lapak_id);
        
        echo json_encode([
            'status' => true,
            'data' => $karyawan,
            'count' => count($karyawan)
        ]);
    }
    
    /**
     * Validasi penugasan (AJAX)
     */
    public function ajax_validasi_penugasan()
    {
        $lapak_id = $this->input->post('lapak_id');
        $karyawan_id = $this->input->post('karyawan_id');
        
        if (!$lapak_id || !$karyawan_id) {
            echo json_encode([
                'status' => false,
                'valid' => false,
                'message' => 'Lapak ID dan Karyawan ID wajib diisi'
            ]);
            return;
        }
        
        $result = $this->Lapak_model->validasi_penugasan($lapak_id, $karyawan_id);
        
        echo json_encode([
            'status' => true,
            'valid' => $result['valid'],
            'message' => $result['message']
        ]);
    }

    /**
     * Get statistik lapak (AJAX)
     */
    public function ajax_get_statistik()
    {
        $lapak_id = $this->input->post('lapak_id');
        $bulan = $this->input->post('bulan') ?: date('m');
        $tahun = $this->input->post('tahun') ?: date('Y');
        
        if (!$lapak_id) {
            echo json_encode([
                'status' => false,
                'message' => 'Lapak ID tidak valid'
            ]);
            return;
        }
        
        $statistik = $this->Lapak_model->get_statistik_omset_lapak($lapak_id, $tahun, $bulan);
        
        echo json_encode([
            'status' => true,
            'data' => $statistik
        ]);
    }

    /**
     * Get trend omset (AJAX) - untuk chart
     */
    public function ajax_get_trend()
    {
        $lapak_id = $this->input->post('lapak_id');
        
        if (!$lapak_id) {
            echo json_encode([
                'status' => false,
                'message' => 'Lapak ID tidak valid'
            ]);
            return;
        }
        
        $trend = $this->Lapak_model->get_trend_omset_lapak($lapak_id);
        
        $labels = [];
        $data_omset = [];
        $data_porsi = [];
        $data_laba = [];
        
        foreach ($trend as $item) {
            $labels[] = $this->_get_nama_bulan($item->bulan) . ' ' . $item->tahun;
            $data_omset[] = $item->total_omset;
            $data_porsi[] = $item->total_porsi;
            $data_laba[] = isset($item->total_laba_kotor) ? $item->total_laba_kotor : 0;
        }
        
        echo json_encode([
            'status' => true,
            'labels' => $labels,
            'datasets' => [
                [
                    'label' => 'Total Omset',
                    'data' => $data_omset
                ],
                [
                    'label' => 'Total Porsi',
                    'data' => $data_porsi
                ],
                [
                    'label' => 'Laba Kotor',
                    'data' => $data_laba
                ]
            ]
        ]);
    }

    /**
     * Quick input omset (AJAX)
     */
    public function ajax_quick_omset()
    {
        if (!$this->input->post('lapak_id') || !$this->input->post('karyawan_id') || 
            !$this->input->post('tanggal') || !$this->input->post('omset_harian')) {
            echo json_encode([
                'status' => false,
                'message' => 'Data tidak lengkap!'
            ]);
            return;
        }

        $omset_data = [
            'lapak_id' => $this->input->post('lapak_id'),
            'karyawan_id' => $this->input->post('karyawan_id'),
            'tanggal' => $this->input->post('tanggal'),
            'omset_harian' => $this->input->post('omset_harian'),
            'jumlah_porsi' => $this->input->post('jumlah_porsi') ?: 0,
            'modal_harian' => $this->input->post('modal_harian') ?: 0,
            'cuaca' => $this->input->post('cuaca'),
            'catatan' => $this->input->post('catatan')
        ];

        $existing = $this->Lapak_model->get_or_create_omset(
            $omset_data['lapak_id'], 
            $omset_data['karyawan_id'], 
            $omset_data['tanggal']
        );

        if ($existing && $existing->id) {
            $result = $this->Lapak_model->update_omset($existing->id, $omset_data);
            $message = 'Omset berhasil diupdate!';
        } else {
            $result = $this->Lapak_model->insert_omset($omset_data);
            $message = 'Omset berhasil ditambahkan!';
        }

        echo json_encode([
            'status' => $result ? true : false,
            'message' => $result ? $message : 'Gagal menyimpan omset!',
            'data' => $result ? $omset_data : null
        ]);
    }

    /**
     * Check status lapak (AJAX)
     */
    public function ajax_check_lapak()
    {
        $lapak_id = $this->input->post('lapak_id');
        
        if (!$lapak_id) {
            echo json_encode([
                'status' => false,
                'message' => 'Lapak ID tidak valid'
            ]);
            return;
        }
        
        $lapak = $this->Lapak_model->get_lapak_by_id($lapak_id);
        
        if (!$lapak) {
            echo json_encode([
                'status' => false,
                'message' => 'Lapak tidak ditemukan'
            ]);
            return;
        }
        
        echo json_encode([
            'status' => true,
            'data' => [
                'lapak' => $lapak,
                'has_omset' => $this->Lapak_model->has_omset_data($lapak_id),
                'has_assignment' => $this->Lapak_model->has_active_assignment($lapak_id),
                'is_active' => $lapak->is_active,
                'can_assign' => $this->Lapak_model->can_assign_karyawan($lapak_id),
                'slot_tersisa' => $this->Lapak_model->get_slot_tersisa($lapak_id)
            ]
        ]);
    }

    /**
     * Get lapak dropdown by jenis lokasi (AJAX)
     */
    public function ajax_get_lapak_by_jenis()
    {
        $jenis_lokasi = $this->input->post('jenis_lokasi');
        
        $filter = $jenis_lokasi ? ['jenis_lokasi' => $jenis_lokasi, 'is_active' => 1] : ['is_active' => 1];
        $lapak = $this->Lapak_model->get_all_lapak($filter);
        
        $result = [];
        foreach ($lapak as $item) {
            $result[] = [
                'id' => $item->id,
                'kode_lapak' => $item->kode_lapak,
                'nama_lapak' => $item->nama_lapak,
                'alamat' => $item->alamat,
                'jarak_dari_gudang_km' => $item->jarak_dari_gudang_km,
                'slot_tersisa' => $item->slot_tersisa ?? 0
            ];
        }
        
        echo json_encode([
            'status' => true,
            'data' => $result,
            'count' => count($result)
        ]);
    }

    /**
     * Validasi kode lapak (AJAX)
     */
    public function ajax_validate_kode()
    {
        $kode = $this->input->post('kode_lapak');
        $exclude_id = $this->input->post('exclude_id');
        
        if (!$kode) {
            echo json_encode([
                'valid' => false,
                'message' => 'Kode tidak boleh kosong'
            ]);
            return;
        }
        
        $exists = $this->Lapak_model->is_kode_exists($kode, $exclude_id);
        
        echo json_encode([
            'valid' => !$exists,
            'message' => $exists ? 'Kode sudah digunakan' : 'Kode tersedia'
        ]);
    }
    
    /**
     * Cek libur massal (AJAX)
     */
    public function ajax_check_libur_massal()
    {
        $tanggal = $this->input->post('tanggal');
        
        if (!$tanggal) {
            echo json_encode([
                'status' => false,
                'message' => 'Tanggal tidak valid'
            ]);
            return;
        }
        
        $libur = $this->Lapak_model->get_libur_massal($tanggal);
        
        echo json_encode([
            'status' => true,
            'is_libur' => $libur ? true : false,
            'data' => $libur
        ]);
    }
    
    /**
     * Get uang bensin karyawan (AJAX)
     */
    public function ajax_get_uang_bensin_karyawan()
    {
        $karyawan_id = $this->input->post('karyawan_id');
        
        if (!$karyawan_id) {
            echo json_encode([
                'status' => false,
                'message' => 'Karyawan ID tidak valid'
            ]);
            return;
        }
        
        $result = $this->Lapak_model->get_uang_bensin_karyawan($karyawan_id);
        
        echo json_encode([
            'status' => true,
            'data' => $result
        ]);
    }
    
    /**
     * Get info bensin lapak (AJAX)
     */
    public function ajax_get_info_bensin_lapak()
    {
        $lapak_id = $this->input->post('lapak_id');
        
        if (!$lapak_id) {
            echo json_encode([
                'status' => false,
                'message' => 'Lapak ID tidak valid'
            ]);
            return;
        }
        
        $result = $this->Lapak_model->get_info_bensin_lapak($lapak_id);
        
        echo json_encode([
            'status' => true,
            'data' => $result
        ]);
    }
    
    /**
     * Get bensin dengan nilai slip (AJAX) - NEW
     */
    public function ajax_get_bensin_slip()
    {
        $lapak_id = $this->input->post('lapak_id');
        
        if ($lapak_id) {
            $result = $this->Lapak_model->get_lapak_bensin_slip($lapak_id);
        } else {
            $result = $this->Lapak_model->get_lapak_bensin_slip();
        }
        
        echo json_encode([
            'status' => true,
            'data' => $result
        ]);
    }
    
    /**
     * Update metode pembulatan (AJAX) - NEW
     */
    public function ajax_update_pembulatan()
    {
        $lapak_id = $this->input->post('lapak_id');
        $metode = $this->input->post('metode_pembulatan');
        $nilai_manual = $this->input->post('uang_bensin_manual');
        
        if (!$lapak_id || !$metode) {
            echo json_encode([
                'status' => false,
                'message' => 'Data tidak lengkap!'
            ]);
            return;
        }
        
        // Validasi jika manual
        if ($metode === 'manual' && empty($nilai_manual)) {
            echo json_encode([
                'status' => false,
                'message' => 'Nilai manual harus diisi untuk metode Manual!'
            ]);
            return;
        }
        
        $result = $this->Lapak_model->update_metode_pembulatan($lapak_id, $metode, $nilai_manual);
        
        if ($result) {
            // Get info bensin terbaru
            $info_bensin = $this->Lapak_model->get_info_bensin_lapak($lapak_id);
            
            echo json_encode([
                'status' => true,
                'message' => 'Metode pembulatan berhasil diupdate!',
                'data' => $info_bensin
            ]);
        } else {
            echo json_encode([
                'status' => false,
                'message' => 'Gagal mengupdate metode pembulatan!'
            ]);
        }
    }
    
    /**
     * Preview hasil pembulatan (AJAX) - NEW
     */
    public function ajax_preview_pembulatan()
    {
        $nilai_asli = $this->input->post('nilai_asli');
        $metode = $this->input->post('metode_pembulatan');
        $nilai_manual = $this->input->post('uang_bensin_manual');
        
        if ($nilai_asli === null || !$metode) {
            echo json_encode([
                'status' => false,
                'message' => 'Data tidak lengkap!'
            ]);
            return;
        }
        
        $nilai_slip = $this->Lapak_model->hitung_uang_bensin_final(
            (float) $nilai_asli,
            $metode,
            $nilai_manual
        );
        
        echo json_encode([
            'status' => true,
            'data' => [
                'nilai_asli' => (float) $nilai_asli,
                'metode' => $metode,
                'nilai_slip' => $nilai_slip,
                'selisih' => $nilai_slip - (float) $nilai_asli
            ]
        ]);
    }
    
    /**
     * Get lapak tanpa karyawan (AJAX)
     */
    public function ajax_get_lapak_tanpa_karyawan()
    {
        $lapak = $this->Lapak_model->get_lapak_tanpa_karyawan();
        
        echo json_encode([
            'status' => true,
            'data' => $lapak,
            'count' => count($lapak)
        ]);
    }
    
    /**
     * Get lapak penuh (AJAX)
     */
    public function ajax_get_lapak_penuh()
    {
        $lapak = $this->Lapak_model->get_lapak_penuh();
        
        echo json_encode([
            'status' => true,
            'data' => $lapak,
            'count' => count($lapak)
        ]);
    }
    
    /**
     * Get lapak tersedia (AJAX)
     */
    public function ajax_get_lapak_tersedia()
    {
        $lapak = $this->Lapak_model->get_lapak_tersedia();
        
        echo json_encode([
            'status' => true,
            'data' => $lapak,
            'count' => count($lapak)
        ]);
    }

    // ==========================================
    // HELPER METHODS
    // ==========================================

    /**
     * Get nama bulan Indonesia
     * 
     * @param int $bulan
     * @return string
     */
    private function _get_nama_bulan($bulan)
    {
        $nama_bulan = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret',
            4 => 'April', 5 => 'Mei', 6 => 'Juni',
            7 => 'Juli', 8 => 'Agustus', 9 => 'September',
            10 => 'Oktober', 11 => 'November', 12 => 'Desember'
        ];

        return $nama_bulan[(int)$bulan] ?? '';
    }

    /**
     * Format rupiah
     * 
     * @param int $angka
     * @return string
     */
    private function _format_rupiah($angka)
    {
        return 'Rp ' . number_format($angka, 0, ',', '.');
    }
}

/* End of file Lapak.php */
/* Location: ./application/controllers/Lapak.php */