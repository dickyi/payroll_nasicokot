<?php
// ============================================
// FILE: application/controllers/Karyawan.php
// CRUD Lengkap untuk Manajemen Karyawan
// ============================================
// 
// VERSION: 2.3 (Sesuai Model v2.3)
// 
// CHANGELOG v2.3:
// - UPDATED: Menyesuaikan dengan model v2.3
// - REMOVED: Referensi ke uang_bensin_per_km dari divisi
// - UPDATED: Uang bensin sekarang dari lapak.uang_bensin_bulanan
// - UPDATED: get_gaji_by_status() tidak lagi return uang_bensin_per_km
// - ADDED: get_uang_bensin_lapak() untuk AJAX
// 
// CHANGELOG v2.1:
// - REMOVED: email, npwp, nama_bank, no_rekening, jarak_tempuh_km
// - ADDED: gaji_pokok_override field
// - ADDED: Filter status_karyawan (tetap/kontrak/magang)
// - ADDED: Info gaji lengkap di detail (dengan prioritas)
// - ADDED: Info penugasan lapak di detail
// - ADDED: Rekap libur bulanan di detail
// - ADDED: Statistik per status_karyawan
// - ADDED: Method update_gaji()
// - UPDATED: Export excel dengan field yang diperlukan
// - UPDATED: Statistik dashboard dengan breakdown status
// 
// ============================================

defined('BASEPATH') OR exit('No direct script access allowed');

class Karyawan extends Auth_Controller {
    
    public function __construct() {
        parent::__construct();
        $this->check_role(['super_admin', 'admin']);
        $this->load->model('Karyawan_model');
        $this->load->model('Divisi_model');
    }
    
    /**
     * Index - Daftar Karyawan
     * UPDATED v2: Added status_karyawan filter
     */
    public function index() {
        
        // Filter
        $divisi_id = $this->input->get('divisi_id');
        $status = $this->input->get('status') ?? 'aktif';
        $status_karyawan = $this->input->get('status_karyawan');
        $search = $this->input->get('search');
        
        // Build filter array for model
        $filter = array(
            'divisi_id' => $divisi_id,
            'status' => $status,
            'status_karyawan' => $status_karyawan,
            'search' => $search
        );
        
        // Get data menggunakan get_all dengan filter
        $this->data['karyawan'] = $this->Karyawan_model->get_all($filter);
        $this->data['divisi_list'] = $this->Divisi_model->get_all_divisi();
        
        // Statistics - UPDATED v2: dengan breakdown status_karyawan
        $this->data['stats'] = array(
            'total' => $this->Karyawan_model->count_karyawan(),
            'aktif' => $this->Karyawan_model->count_karyawan('aktif'),
            'non_aktif' => $this->Karyawan_model->count_karyawan('non-aktif'),
            'resign' => $this->Karyawan_model->count_karyawan('resign'),
            // Breakdown per status_karyawan
            'tetap' => $this->Karyawan_model->count_by_status_karyawan('tetap'),
            'kontrak' => $this->Karyawan_model->count_by_status_karyawan('kontrak'),
            'magang' => $this->Karyawan_model->count_by_status_karyawan('magang'),
        );
        
        $this->data['title'] = 'Data Karyawan';
        $this->data['page_title'] = 'Data Karyawan';
        $this->data['breadcrumb'] = array('Manajemen', 'Karyawan');
        
        $this->data['filter'] = array(
            'divisi_id' => $divisi_id,
            'status' => $status,
            'status_karyawan' => $status_karyawan,
            'search' => $search
        );
        
        // Load view dengan template
        $this->load->view('templates/header', $this->data);
        $this->load->view('karyawan/index', $this->data);
        $this->load->view('templates/footer', $this->data);
    }
    
    /**
     * Detail Karyawan
     * UPDATED v2.3: Info uang bensin dari lapak
     */
    public function detail($id) {
        
        // Validasi ID
        if (!$id || !is_numeric($id)) {
            $this->session->set_flashdata('error', '<div class="alert alert-danger">ID Karyawan tidak valid</div>');
            redirect('karyawan');
        }
        
        // Get data karyawan
        $karyawan = $this->Karyawan_model->get_karyawan_by_id($id);
        
        // Check jika karyawan tidak ditemukan
        if (!$karyawan) {
            $this->session->set_flashdata('error', '<div class="alert alert-danger">Data karyawan tidak ditemukan</div>');
            redirect('karyawan');
        }
        
        // Hitung Usia (jika tanggal_lahir ada)
        if ($karyawan->tanggal_lahir) {
            $tanggal_lahir = new DateTime($karyawan->tanggal_lahir);
            $today = new DateTime();
            $usia = $today->diff($tanggal_lahir);
            $karyawan->usia = $usia->y . ' tahun';
        } else {
            $karyawan->usia = '-';
        }
        
        // Hitung Masa Kerja (dalam bulan dan tahun)
        if ($karyawan->tanggal_masuk) {
            $tanggal_masuk = new DateTime($karyawan->tanggal_masuk);
            $today = new DateTime();
            $masa_kerja = $today->diff($tanggal_masuk);
            
            // Format: X tahun Y bulan
            $tahun_kerja = $masa_kerja->y;
            $bulan_kerja = $masa_kerja->m;
            
            if ($tahun_kerja > 0) {
                $karyawan->masa_kerja_text = $tahun_kerja . ' tahun ' . $bulan_kerja . ' bulan';
            } else {
                $karyawan->masa_kerja_text = $bulan_kerja . ' bulan';
            }
            
            // Total dalam bulan (untuk perhitungan lain)
            $karyawan->masa_kerja_bulan = ($tahun_kerja * 12) + $bulan_kerja;
        } else {
            $karyawan->masa_kerja_text = '-';
            $karyawan->masa_kerja_bulan = 0;
        }
        
        // Assign data
        $this->data['karyawan'] = $karyawan;
        
        // ============================================
        // Get Info Gaji Lengkap (dengan prioritas)
        // ============================================
        $this->data['gaji_info'] = $this->Karyawan_model->get_gaji_info($id);
        
        // ============================================
        // Get Penugasan Lapak
        // ============================================
        $this->data['penugasan_lapak'] = $this->Karyawan_model->get_lapak_penugasan($id);
        $this->data['lapak_aktif'] = $this->Karyawan_model->get_lapak_aktif($id);
        
        // ============================================
        // Get Info Uang Bensin dari Lapak (NEW v2.3)
        // ============================================
        $this->data['info_uang_bensin'] = $this->Karyawan_model->get_info_uang_bensin($id);
        
        // ============================================
        // Get Rekap Libur Bulan Ini
        // ============================================
        $bulan = date('n');
        $tahun = date('Y');
        $this->data['rekap_libur'] = $this->Karyawan_model->get_rekap_libur($id, $bulan, $tahun);
        
        // Get statistik kehadiran bulan ini
        $this->data['statistik_bulan_ini'] = $this->Karyawan_model->get_statistik_kehadiran(
            $id, 
            $bulan, 
            $tahun
        );
        
        // Get riwayat kehadiran terbaru (10 data terakhir)
        $this->data['riwayat_kehadiran'] = $this->Karyawan_model->get_riwayat_kehadiran($id, 10);
        
        // Get riwayat gaji (6 bulan terakhir)
        $this->data['riwayat_gaji'] = $this->Karyawan_model->get_riwayat_gaji($id, 6);
        
        // Get potongan aktif bulan ini
        $this->data['potongan_aktif'] = $this->Karyawan_model->get_potongan_aktif($id);
        
        // ============================================
        // Get Total Uang Bersih Alat Bulan Ini
        // ============================================
        $this->data['total_uang_bersih_alat'] = $this->Karyawan_model->get_total_uang_bersih_alat($id, $bulan, $tahun);
        
        // Set page data
        $this->data['title'] = 'Detail Karyawan - ' . $karyawan->nama_lengkap;
        $this->data['page_title'] = 'Detail Karyawan';
        $this->data['breadcrumb'] = array('Manajemen', 'Karyawan', 'Detail');
        
        // Load view
        $this->load->view('templates/header', $this->data);
        $this->load->view('karyawan/detail', $this->data);
        $this->load->view('templates/footer', $this->data);
    }
    
    /**
     * Tambah Karyawan
     * UPDATED v2.1: Simplified fields
     */
    public function add() {
        
        if ($this->input->post()) {
            
            // Validasi Form
            $this->form_validation->set_rules('nik', 'NIK', 'required|is_unique[karyawan.nik]');
            $this->form_validation->set_rules('nama_lengkap', 'Nama Lengkap', 'required|min_length[3]');
            $this->form_validation->set_rules('divisi_id', 'Divisi', 'required');
            $this->form_validation->set_rules('no_hp', 'No HP/WhatsApp', 'required|numeric|min_length[10]|max_length[15]');
            $this->form_validation->set_rules('tanggal_masuk', 'Tanggal Masuk', 'required');
            $this->form_validation->set_rules('jenis_kelamin', 'Jenis Kelamin', 'required|in_list[L,P]');
            $this->form_validation->set_rules('status_karyawan', 'Status Karyawan', 'required|in_list[tetap,kontrak,magang]');
            
            // Optional validation for gaji_pokok_override
            $this->form_validation->set_rules('gaji_pokok_override', 'Gaji Pokok Override', 'numeric');
            
            if ($this->form_validation->run() == FALSE) {
                $this->session->set_flashdata('error', validation_errors('<div class="alert alert-danger">', '</div>'));
            } else {
                
                // Prepare data - simplified fields
                $data = array(
                    'nik'                 => strtoupper($this->input->post('nik', TRUE)),
                    'nama_lengkap'        => $this->input->post('nama_lengkap', TRUE),
                    'divisi_id'           => $this->input->post('divisi_id', TRUE),
                    'no_hp'               => $this->input->post('no_hp', TRUE),
                    'alamat'              => $this->input->post('alamat', TRUE),
                    'tempat_lahir'        => $this->input->post('tempat_lahir', TRUE),
                    'tanggal_lahir'       => $this->input->post('tanggal_lahir', TRUE) ?: NULL,
                    'jenis_kelamin'       => $this->input->post('jenis_kelamin', TRUE),
                    'tanggal_masuk'       => $this->input->post('tanggal_masuk', TRUE),
                    'status_karyawan'     => $this->input->post('status_karyawan', TRUE) ?: 'tetap',
                    'status'              => 'aktif',
                    'gaji_pokok_override' => $this->input->post('gaji_pokok_override', TRUE) ?: NULL,
                    'foto'                => 'default.png'
                );
                
                // Clean gaji_pokok_override - remove if empty or 0
                if (empty($data['gaji_pokok_override']) || $data['gaji_pokok_override'] == 0) {
                    $data['gaji_pokok_override'] = NULL;
                }
                
                // ============================================
                // UPLOAD FOTO
                // ============================================
                if (!empty($_FILES['foto']['name'])) {
                    
                    $upload_path = FCPATH . 'uploads/karyawan/';
                    
                    // Pastikan folder ada dan writable
                    if (!is_dir($upload_path)) {
                        if (!mkdir($upload_path, 0777, true)) {
                            $this->session->set_flashdata('error', '<div class="alert alert-danger">Gagal membuat folder upload.</div>');
                            redirect('karyawan/add');
                            return;
                        }
                    }
                    
                    @chmod($upload_path, 0777);
                    
                    if (!is_writable($upload_path)) {
                        $this->session->set_flashdata('error', '<div class="alert alert-danger">Folder upload tidak writable.</div>');
                        redirect('karyawan/add');
                        return;
                    }
                    
                    // Config upload
                    $config = array(
                        'upload_path'      => $upload_path,
                        'allowed_types'    => 'jpg|jpeg|png',
                        'max_size'         => 2048,
                        'file_name'        => md5(time() . rand(1000, 9999)),
                        'encrypt_name'     => FALSE,
                        'file_ext_tolower' => TRUE,
                        'remove_spaces'    => TRUE
                    );
                    
                    $this->load->library('upload', $config);
                    $this->upload->initialize($config);
                    
                    if ($this->upload->do_upload('foto')) {
                        
                        $upload_data = $this->upload->data();
                        $data['foto'] = $upload_data['file_name'];
                        
                        // Resize
                        $config_resize = array(
                            'image_library'  => 'gd2',
                            'source_image'   => $upload_path . $upload_data['file_name'],
                            'maintain_ratio' => TRUE,
                            'width'          => 800,
                            'height'         => 800
                        );
                        
                        $this->load->library('image_lib', $config_resize);
                        $this->image_lib->resize();
                        
                    } else {
                        $error = $this->upload->display_errors('', '');
                        $this->session->set_flashdata('error', '<div class="alert alert-danger">Upload foto gagal: ' . $error . '</div>');
                        redirect('karyawan/add');
                        return;
                    }
                }
                
                // Insert data ke database
                if ($this->Karyawan_model->insert_karyawan($data)) {
                    log_activity('insert', 'karyawan', $this->db->insert_id(), 'Menambah karyawan baru: ' . $data['nama_lengkap']);
                    $this->session->set_flashdata('success', '<div class="alert alert-success">Data karyawan berhasil ditambahkan!</div>');
                    redirect('karyawan');
                } else {
                    $this->session->set_flashdata('error', '<div class="alert alert-danger">Gagal menyimpan data karyawan</div>');
                }
            }
        }
        
        $this->data['divisi_list'] = $this->Divisi_model->get_all_divisi();
        $this->data['title'] = 'Tambah Karyawan';
        $this->data['page_title'] = 'Tambah Karyawan';
        $this->data['breadcrumb'] = array('Manajemen', 'Karyawan', 'Tambah');
        
        // Status karyawan options
        $this->data['status_karyawan_list'] = array(
            'tetap' => 'Karyawan Tetap',
            'kontrak' => 'Karyawan Kontrak',
            'magang' => 'Karyawan Magang'
        );
        
        $this->load->view('templates/header', $this->data);
        $this->load->view('karyawan/add', $this->data);
        $this->load->view('templates/footer', $this->data);
    }
    
    /**
     * Edit Karyawan
     * UPDATED v2.1: Simplified fields
     */
    public function edit($id) {
        
        // Validasi ID
        if (!$id || !is_numeric($id)) {
            $this->session->set_flashdata('error', '<div class="alert alert-danger">ID Karyawan tidak valid</div>');
            redirect('karyawan');
        }
        
        $karyawan = $this->Karyawan_model->get_karyawan_by_id($id);
        
        if (!$karyawan) {
            $this->session->set_flashdata('error', '<div class="alert alert-danger">Data karyawan tidak ditemukan</div>');
            redirect('karyawan');
        }
        
        if ($this->input->post()) {
            
            // Validasi Form
            $this->form_validation->set_rules('nik', 'NIK', 'required|callback_check_nik_exists[' . $id . ']');
            $this->form_validation->set_rules('nama_lengkap', 'Nama Lengkap', 'required|min_length[3]');
            $this->form_validation->set_rules('divisi_id', 'Divisi', 'required');
            $this->form_validation->set_rules('no_hp', 'No HP/WhatsApp', 'required|numeric|min_length[10]|max_length[15]');
            $this->form_validation->set_rules('tanggal_masuk', 'Tanggal Masuk', 'required');
            $this->form_validation->set_rules('jenis_kelamin', 'Jenis Kelamin', 'required|in_list[L,P]');
            $this->form_validation->set_rules('status_karyawan', 'Status Karyawan', 'required|in_list[tetap,kontrak,magang]');
            
            // Optional validation for gaji_pokok_override
            $this->form_validation->set_rules('gaji_pokok_override', 'Gaji Pokok Override', 'numeric');
            
            if ($this->form_validation->run() == FALSE) {
                $this->session->set_flashdata('error', validation_errors('<div class="alert alert-danger">', '</div>'));
            } else {
                
                // Prepare data untuk update - simplified fields
                $data = array(
                    'nik'                 => strtoupper($this->input->post('nik', TRUE)),
                    'nama_lengkap'        => $this->input->post('nama_lengkap', TRUE),
                    'divisi_id'           => $this->input->post('divisi_id', TRUE),
                    'no_hp'               => $this->input->post('no_hp', TRUE),
                    'alamat'              => $this->input->post('alamat', TRUE),
                    'tempat_lahir'        => $this->input->post('tempat_lahir', TRUE),
                    'tanggal_lahir'       => $this->input->post('tanggal_lahir', TRUE) ?: NULL,
                    'jenis_kelamin'       => $this->input->post('jenis_kelamin', TRUE),
                    'tanggal_masuk'       => $this->input->post('tanggal_masuk', TRUE),
                    'status_karyawan'     => $this->input->post('status_karyawan', TRUE) ?: 'tetap',
                    'status'              => $this->input->post('status', TRUE),
                    'gaji_pokok_override' => $this->input->post('gaji_pokok_override', TRUE) ?: NULL
                );
                
                // Clean gaji_pokok_override - remove if empty or 0
                if (empty($data['gaji_pokok_override']) || $data['gaji_pokok_override'] == 0) {
                    $data['gaji_pokok_override'] = NULL;
                }
                
                // ============================================
                // UPLOAD FOTO BARU
                // ============================================
                if (!empty($_FILES['foto']['name'])) {
                    
                    $upload_path = FCPATH . 'uploads/karyawan/';
                    
                    if (!is_dir($upload_path)) {
                        mkdir($upload_path, 0777, true);
                    }
                    
                    @chmod($upload_path, 0777);
                    
                    if (!is_writable($upload_path)) {
                        $this->session->set_flashdata('error', '<div class="alert alert-danger">Folder upload tidak writable</div>');
                        redirect('karyawan/edit/' . $id);
                        return;
                    }
                    
                    $config = array(
                        'upload_path'      => $upload_path,
                        'allowed_types'    => 'jpg|jpeg|png',
                        'max_size'         => 2048,
                        'file_name'        => md5(time() . rand(1000, 9999)),
                        'encrypt_name'     => FALSE,
                        'file_ext_tolower' => TRUE,
                        'remove_spaces'    => TRUE
                    );
                    
                    $this->load->library('upload', $config);
                    $this->upload->initialize($config);
                    
                    if ($this->upload->do_upload('foto')) {
                        
                        $upload_data = $this->upload->data();
                        
                        // Hapus foto lama (jika bukan default)
                        if ($karyawan->foto != 'default.png') {
                            $old_file = $upload_path . $karyawan->foto;
                            if (file_exists($old_file)) {
                                @unlink($old_file);
                            }
                        }
                        
                        $data['foto'] = $upload_data['file_name'];
                        
                        // Resize
                        $config_resize = array(
                            'image_library'  => 'gd2',
                            'source_image'   => $upload_path . $upload_data['file_name'],
                            'maintain_ratio' => TRUE,
                            'width'          => 800,
                            'height'         => 800
                        );
                        
                        $this->load->library('image_lib', $config_resize);
                        $this->image_lib->resize();
                        
                    } else {
                        $error = $this->upload->display_errors('', '');
                        $this->session->set_flashdata('error', '<div class="alert alert-danger">Upload foto gagal: ' . $error . '</div>');
                        redirect('karyawan/edit/' . $id);
                        return;
                    }
                }
                
                // Update database
                if ($this->Karyawan_model->update_karyawan($id, $data)) {
                    log_activity('Update', 'karyawan', $id, 'Mengubah data karyawan: ' . $data['nama_lengkap']);
                    $this->session->set_flashdata('success', '<div class="alert alert-success">Data karyawan berhasil diupdate</div>');
                    redirect('karyawan');
                } else {
                    $this->session->set_flashdata('error', '<div class="alert alert-danger">Gagal mengupdate data karyawan</div>');
                }
            }
        }
        
        // Data untuk view
        $this->data['karyawan'] = $karyawan;
        $this->data['divisi_list'] = $this->Divisi_model->get_all_divisi();
        $this->data['title'] = 'Edit Karyawan';
        $this->data['page_title'] = 'Edit Data Karyawan - ' . $karyawan->nama_lengkap;
        $this->data['breadcrumb'] = array('Manajemen', 'Karyawan', 'Edit');
        
        // Status karyawan options
        $this->data['status_karyawan_list'] = array(
            'tetap' => 'Karyawan Tetap',
            'kontrak' => 'Karyawan Kontrak',
            'magang' => 'Karyawan Magang'
        );
        
        // Get info gaji untuk referensi
        $this->data['gaji_info'] = $this->Karyawan_model->get_gaji_info($id);
        
        // Get info uang bensin dari lapak (NEW v2.3)
        $this->data['info_uang_bensin'] = $this->Karyawan_model->get_info_uang_bensin($id);
        
        $this->load->view('templates/header', $this->data);
        $this->load->view('karyawan/edit', $this->data);
        $this->load->view('templates/footer', $this->data);
    }
    
    /**
     * Delete Karyawan (Soft Delete)
     */
    public function delete($id) {
        
        if (!$id || !is_numeric($id)) {
            $this->session->set_flashdata('error', '<div class="alert alert-danger">ID Karyawan tidak valid</div>');
            redirect('karyawan');
        }
        
        $karyawan = $this->Karyawan_model->get_karyawan_by_id($id);
        
        if (!$karyawan) {
            $this->session->set_flashdata('error', '<div class="alert alert-danger">Data karyawan tidak ditemukan</div>');
            redirect('karyawan');
        }
        
        if ($this->Karyawan_model->has_penggajian($id)) {
            $this->session->set_flashdata('error', '<div class="alert alert-warning">Tidak dapat menghapus karyawan yang sudah memiliki data penggajian. Gunakan fitur non-aktifkan.</div>');
            redirect('karyawan');
        }
        
        // Soft delete (set status non-aktif)
        if ($this->Karyawan_model->delete_karyawan($id)) {
            log_activity('Delete', 'karyawan', $id, 'Menonaktifkan karyawan: ' . $karyawan->nama_lengkap);
            $this->session->set_flashdata('success', '<div class="alert alert-success">Karyawan berhasil dinonaktifkan</div>');
        } else {
            $this->session->set_flashdata('error', '<div class="alert alert-danger">Gagal menonaktifkan karyawan</div>');
        }
        
        redirect('karyawan');
    }
    
    /**
     * Hard Delete Karyawan (Permanent)
     * Hanya untuk karyawan tanpa data penggajian
     */
    public function hard_delete($id) {
        
        if (!$id || !is_numeric($id)) {
            $this->session->set_flashdata('error', '<div class="alert alert-danger">ID Karyawan tidak valid</div>');
            redirect('karyawan');
        }
        
        $karyawan = $this->Karyawan_model->get_karyawan_by_id($id);
        
        if (!$karyawan) {
            $this->session->set_flashdata('error', '<div class="alert alert-danger">Data karyawan tidak ditemukan</div>');
            redirect('karyawan');
        }
        
        if ($this->Karyawan_model->has_penggajian($id)) {
            $this->session->set_flashdata('error', '<div class="alert alert-warning">Tidak dapat menghapus permanen karyawan yang sudah memiliki data penggajian.</div>');
            redirect('karyawan');
        }
        
        // Hapus foto
        $upload_path = FCPATH . 'uploads/karyawan/';
        if ($karyawan->foto && $karyawan->foto != 'default.png') {
            $file_path = $upload_path . $karyawan->foto;
            if (file_exists($file_path)) {
                @unlink($file_path);
            }
        }
        
        if ($this->Karyawan_model->hard_delete($id)) {
            log_activity('Hard Delete', 'karyawan', $id, 'Menghapus permanen karyawan: ' . $karyawan->nama_lengkap);
            $this->session->set_flashdata('success', '<div class="alert alert-success">Data karyawan berhasil dihapus permanen</div>');
        } else {
            $this->session->set_flashdata('error', '<div class="alert alert-danger">Gagal menghapus data karyawan</div>');
        }
        
        redirect('karyawan');
    }
    
    /**
     * Toggle Status Karyawan (Aktif/Non-Aktif)
     */
    public function toggle_status($id) {
        
        // Validasi ID
        if (!$id || !is_numeric($id)) {
            $this->session->set_flashdata('error', '<div class="alert alert-danger">ID Karyawan tidak valid</div>');
            redirect('karyawan');
        }
        
        $karyawan = $this->Karyawan_model->get_karyawan_by_id($id);
        
        if (!$karyawan) {
            $this->session->set_flashdata('error', '<div class="alert alert-danger">Data karyawan tidak ditemukan</div>');
            redirect('karyawan');
        }
        
        $new_status = ($karyawan->status == 'aktif') ? 'non-aktif' : 'aktif';
        
        if ($this->Karyawan_model->update_status($id, $new_status)) {
            log_activity('update_status', 'karyawan', $id, 'Mengubah status karyawan: ' . $karyawan->nama_lengkap . ' menjadi ' . $new_status);
            $this->session->set_flashdata('success', '<div class="alert alert-success">Status karyawan berhasil diubah menjadi ' . strtoupper($new_status) . '</div>');
        } else {
            $this->session->set_flashdata('error', '<div class="alert alert-danger">Gagal mengubah status karyawan</div>');
        }
        
        redirect('karyawan');
    }
    
    /**
     * Update Status Karyawan (tetap/kontrak/magang)
     */
    public function update_status_karyawan($id) {
        
        if (!$id || !is_numeric($id)) {
            $this->session->set_flashdata('error', '<div class="alert alert-danger">ID Karyawan tidak valid</div>');
            redirect('karyawan');
        }
        
        $karyawan = $this->Karyawan_model->get_karyawan_by_id($id);
        
        if (!$karyawan) {
            $this->session->set_flashdata('error', '<div class="alert alert-danger">Data karyawan tidak ditemukan</div>');
            redirect('karyawan');
        }
        
        $status_karyawan = $this->input->post('status_karyawan', TRUE);
        
        if (!in_array($status_karyawan, ['tetap', 'kontrak', 'magang'])) {
            $this->session->set_flashdata('error', '<div class="alert alert-danger">Status karyawan tidak valid</div>');
            redirect('karyawan/detail/' . $id);
        }
        
        if ($this->Karyawan_model->update_status_karyawan($id, $status_karyawan)) {
            log_activity('update_status_karyawan', 'karyawan', $id, 'Mengubah status karyawan: ' . $karyawan->nama_lengkap . ' menjadi ' . $status_karyawan);
            $this->session->set_flashdata('success', '<div class="alert alert-success">Status karyawan berhasil diubah menjadi ' . ucfirst($status_karyawan) . '</div>');
        } else {
            $this->session->set_flashdata('error', '<div class="alert alert-danger">Gagal mengubah status karyawan</div>');
        }
        
        redirect('karyawan/detail/' . $id);
    }
    
    /**
     * Update Gaji Override
     */
    public function update_gaji($id) {
        
        if (!$id || !is_numeric($id)) {
            $this->session->set_flashdata('error', '<div class="alert alert-danger">ID Karyawan tidak valid</div>');
            redirect('karyawan');
        }
        
        $karyawan = $this->Karyawan_model->get_karyawan_by_id($id);
        
        if (!$karyawan) {
            $this->session->set_flashdata('error', '<div class="alert alert-danger">Data karyawan tidak ditemukan</div>');
            redirect('karyawan');
        }
        
        $gaji_override = $this->input->post('gaji_pokok_override', TRUE);
        
        // NULL atau 0 berarti ikut gaji divisi/status
        if (empty($gaji_override) || $gaji_override == 0) {
            $gaji_override = NULL;
        }
        
        if ($this->Karyawan_model->update_gaji_override($id, $gaji_override)) {
            
            $message = $gaji_override 
                ? 'Gaji override diset ke Rp ' . number_format($gaji_override, 0, ',', '.')
                : 'Gaji override dihapus, karyawan akan mengikuti gaji divisi/status';
            
            log_activity('update_gaji', 'karyawan', $id, 'Mengubah gaji override karyawan: ' . $karyawan->nama_lengkap);
            $this->session->set_flashdata('success', '<div class="alert alert-success">' . $message . '</div>');
        } else {
            $this->session->set_flashdata('error', '<div class="alert alert-danger">Gagal mengubah gaji karyawan</div>');
        }
        
        redirect('karyawan/detail/' . $id);
    }
    
    /**
     * Generate NIK otomatis (AJAX)
     */
    public function generate_nik() {
        
        $divisi_id = $this->input->get('divisi_id');
        
        if (!$divisi_id) {
            echo json_encode(['success' => false, 'message' => 'Divisi ID diperlukan']);
            return;
        }
        
        // Get kode divisi
        $divisi = $this->Divisi_model->get_divisi_by_id($divisi_id);
        
        if (!$divisi) {
            echo json_encode(['success' => false, 'message' => 'Divisi tidak ditemukan']);
            return;
        }
        
        $nik = $this->Karyawan_model->generate_nik($divisi->kode_divisi);
        
        echo json_encode(['success' => true, 'nik' => $nik]);
    }
    
    /**
     * Get Gaji Info (AJAX)
     */
    public function get_gaji_info() {
        
        $karyawan_id = $this->input->get('karyawan_id');
        
        if (!$karyawan_id) {
            echo json_encode(['success' => false, 'message' => 'Karyawan ID diperlukan']);
            return;
        }
        
        $gaji_info = $this->Karyawan_model->get_gaji_info($karyawan_id);
        
        if ($gaji_info) {
            echo json_encode([
                'success' => true,
                'data' => $gaji_info
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Data tidak ditemukan']);
        }
    }
    
    /**
     * Get Uang Bensin dari Lapak (AJAX)
     * NEW v2.3 - Uang bensin sekarang dari lapak
     */
    public function get_uang_bensin_lapak() {
        
        if (!$this->input->is_ajax_request()) {
            echo json_encode(['success' => false, 'message' => 'Invalid request']);
            return;
        }
        
        $karyawan_id = $this->input->get('karyawan_id');
        
        if (!$karyawan_id) {
            echo json_encode(['success' => false, 'message' => 'Karyawan ID diperlukan']);
            return;
        }
        
        $info = $this->Karyawan_model->get_info_uang_bensin($karyawan_id);
        
        if ($info) {
            echo json_encode([
                'success' => true,
                'data' => [
                    'karyawan_id' => $info->karyawan_id,
                    'nama_lengkap' => $info->nama_lengkap,
                    'nama_divisi' => $info->nama_divisi,
                    'lapak_id' => $info->lapak_id,
                    'kode_lapak' => $info->kode_lapak,
                    'nama_lapak' => $info->nama_lapak,
                    'jarak_km' => $info->jarak_km,
                    'uang_bensin_bulanan' => $info->uang_bensin_bulanan
                ]
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Data tidak ditemukan']);
        }
    }
    
    /**
     * Export Excel
     * UPDATED v2.3: Added uang bensin dari lapak
     */
    public function export_excel() {
        
        // Load library PhpSpreadsheet
        require_once FCPATH . 'vendor/autoload.php';
        
        $divisi_id = $this->input->get('divisi_id');
        $status = $this->input->get('status');
        $status_karyawan = $this->input->get('status_karyawan');
        
        // Build filter
        $filter = array(
            'divisi_id' => $divisi_id,
            'status' => $status,
            'status_karyawan' => $status_karyawan
        );
        
        $karyawan_list = $this->Karyawan_model->get_all($filter);
        
        // Create Excel
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        
        // Header
        $sheet->setCellValue('A1', 'DATA KARYAWAN NASI COKOT');
        $sheet->mergeCells('A1:L1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
        
        // Export date
        $sheet->setCellValue('A2', 'Tanggal Export: ' . date('d-m-Y H:i:s'));
        $sheet->mergeCells('A2:L2');
        
        // Column Headers - dengan uang bensin dari lapak
        $headers = array(
            'No', 'NIK', 'Nama Lengkap', 'Divisi', 'Status Karyawan', 'No HP/WA',
            'Alamat', 'Jenis Kelamin', 'Tanggal Masuk', 'Lapak', 'Uang Bensin', 'Status'
        );
        $col = 'A';
        foreach ($headers as $header) {
            $sheet->setCellValue($col . '4', $header);
            $col++;
        }
        
        // Style header
        $sheet->getStyle('A4:L4')->getFont()->setBold(true);
        $sheet->getStyle('A4:L4')->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)->getStartColor()->setRGB('4472C4');
        $sheet->getStyle('A4:L4')->getFont()->getColor()->setRGB('FFFFFF');
        
        // Data
        $row = 5;
        $no = 1;
        foreach ($karyawan_list as $k) {
            $sheet->setCellValue('A' . $row, $no++);
            $sheet->setCellValue('B' . $row, $k->nik);
            $sheet->setCellValue('C' . $row, $k->nama_lengkap);
            $sheet->setCellValue('D' . $row, $k->nama_divisi);
            $sheet->setCellValue('E' . $row, ucfirst($k->status_karyawan ?? 'tetap'));
            $sheet->setCellValue('F' . $row, $k->no_hp);
            $sheet->setCellValue('G' . $row, $k->alamat ?? '-');
            $sheet->setCellValue('H' . $row, $k->jenis_kelamin == 'L' ? 'Laki-laki' : 'Perempuan');
            $sheet->setCellValue('I' . $row, date('d-m-Y', strtotime($k->tanggal_masuk)));
            $sheet->setCellValue('J' . $row, $k->nama_lapak ?? '-');
            $sheet->setCellValue('K' . $row, (float) ($k->uang_bensin_bulanan ?? 0));
            $sheet->setCellValue('L' . $row, strtoupper($k->status));
            $row++;
        }
        
        // Format uang bensin as number
        $lastRow = $row - 1;
        $sheet->getStyle('K5:K' . $lastRow)->getNumberFormat()->setFormatCode('#,##0');
        
        // Auto size columns
        foreach (range('A', 'L') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
        
        // Border
        $sheet->getStyle('A4:L' . $lastRow)->getBorders()->getAllBorders()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
        
        // Download
        $filename = 'Data_Karyawan_' . date('YmdHis') . '.xlsx';
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="' . $filename . '"');
        header('Cache-Control: max-age=0');
        
        $writer = \PhpOffice\PhpSpreadsheet\IOFactory::createWriter($spreadsheet, 'Xlsx');
        $writer->save('php://output');
        exit;
    }
    
    /**
     * Print Kartu Karyawan
     */
    public function print_card($id) {
        
        if (!$id || !is_numeric($id)) {
            $this->session->set_flashdata('error', '<div class="alert alert-danger">ID Karyawan tidak valid</div>');
            redirect('karyawan');
        }
        
        $karyawan = $this->Karyawan_model->get_karyawan_by_id($id);
        
        if (!$karyawan) {
            $this->session->set_flashdata('error', '<div class="alert alert-danger">Data karyawan tidak ditemukan</div>');
            redirect('karyawan');
        }
        
        $this->data['karyawan'] = $karyawan;
        $this->data['title'] = 'Kartu Karyawan - ' . $karyawan->nama_lengkap;
        
        $this->load->view('karyawan/print_card', $this->data);
    }
    
    /**
     * Custom Validation - Check NIK Exists
     */
    public function check_nik_exists($nik, $id) {
        if ($this->Karyawan_model->check_nik_exists($nik, $id)) {
            $this->form_validation->set_message('check_nik_exists', 'NIK sudah terdaftar');
            return FALSE;
        }
        return TRUE;
    }
    
    /**
     * Get Gaji by Divisi dan Status Karyawan (AJAX)
     * UPDATED v2.3 - Tidak lagi return uang_bensin_per_km
     * 
     * @return JSON
     */
    public function get_gaji_by_status() {
        
        // Pastikan request AJAX
        if (!$this->input->is_ajax_request()) {
            echo json_encode(['success' => false, 'message' => 'Invalid request']);
            return;
        }
        
        $divisi_id = $this->input->get('divisi_id');
        $status_karyawan = $this->input->get('status_karyawan') ?: 'tetap';
        
        if (!$divisi_id) {
            echo json_encode(['success' => false, 'message' => 'Divisi ID diperlukan']);
            return;
        }
        
        // Get gaji dari model
        $gaji = $this->Karyawan_model->get_gaji_status_karyawan($divisi_id, $status_karyawan);
        
        if ($gaji) {
            echo json_encode([
                'success' => true,
                'data' => [
                    'divisi_id' => $divisi_id,
                    'status_karyawan' => $status_karyawan,
                    'gaji_pokok_bulanan' => (float) $gaji->gaji_pokok_bulanan,
                    'gaji_pokok_harian' => (float) $gaji->gaji_pokok_harian,
                    'nama_divisi' => $gaji->nama_divisi ?? '',
                    'sumber' => $gaji->sumber ?? 'gaji_status_karyawan',
                    // NOTE v2.3: uang_bensin_per_km tidak lagi tersedia
                    // Uang bensin sekarang dari lapak.uang_bensin_bulanan
                    'info' => 'Uang bensin diambil dari lapak yang ditugaskan'
                ]
            ]);
        } else {
            // Fallback ke gaji divisi default jika tidak ada di gaji_status_karyawan
            $divisi = $this->Divisi_model->get_divisi_by_id($divisi_id);
            
            if ($divisi) {
                $gaji_bulanan = $divisi->gaji_pokok_bulanan ?? $divisi->gaji_pokok ?? 0;
                echo json_encode([
                    'success' => true,
                    'data' => [
                        'divisi_id' => $divisi_id,
                        'status_karyawan' => $status_karyawan,
                        'gaji_pokok_bulanan' => (float) $gaji_bulanan,
                        'gaji_pokok_harian' => (float) round($gaji_bulanan / 30),
                        'nama_divisi' => $divisi->nama_divisi ?? '',
                        'sumber' => 'divisi_default',
                        'info' => 'Uang bensin diambil dari lapak yang ditugaskan'
                    ]
                ]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Data tidak ditemukan']);
            }
        }
    }
    
    /**
     * Get All Gaji Status Karyawan by Divisi (AJAX)
     * UPDATED v2.3 - Tidak lagi return uang_bensin_per_km
     * 
     * @return JSON
     */
    public function get_all_gaji_status() {
        
        if (!$this->input->is_ajax_request()) {
            echo json_encode(['success' => false, 'message' => 'Invalid request']);
            return;
        }
        
        $divisi_id = $this->input->get('divisi_id');
        
        if (!$divisi_id) {
            echo json_encode(['success' => false, 'message' => 'Divisi ID diperlukan']);
            return;
        }
        
        $gaji_list = $this->Karyawan_model->get_all_gaji_status_by_divisi($divisi_id);
        
        echo json_encode([
            'success' => true,
            'data' => $gaji_list,
            // NOTE v2.3: uang_bensin_per_km tidak lagi tersedia di response
            'info' => 'Uang bensin diambil dari lapak yang ditugaskan ke karyawan'
        ]);
    }
}

/* End of file Karyawan.php */
/* Location: ./application/controllers/Karyawan.php */