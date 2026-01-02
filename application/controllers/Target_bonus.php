<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Target_bonus extends CI_Controller {

    public function __construct()
    {
        parent::__construct();
        $this->load->model('Target_bonus_model');
        $this->load->model('Auth_model');
        $this->load->library(['session', 'form_validation']);
        $this->load->helper(['url', 'form']);
        
        // Cek login
        if (!$this->session->userdata('logged_in')) {
            redirect('authentication');
        }
    }

    /**
     * Halaman utama - Daftar Target Bonus
     */
    public function index()
    {
        $data['title'] = 'Target Bonus';
        $data['user'] = $this->Auth_model->get_user_by_id($this->session->userdata('user_id'));
        $data['target_bonus'] = $this->Target_bonus_model->get_all();
        
        $this->load->view('templates/header', $data);
        $this->load->view('target_bonus/index', $data);
        $this->load->view('templates/footer');
    }

    /**
     * Halaman tambah target bonus
     */
    public function add()
    {
        $data['title'] = 'Tambah Target Bonus';
        $data['user'] = $this->Auth_model->get_user_by_id($this->session->userdata('user_id'));

        // Set rules validasi
        $this->form_validation->set_rules('nama_target', 'Nama Target', 'required|trim');
        $this->form_validation->set_rules('omset_min', 'Omset Minimum', 'required|numeric');
        $this->form_validation->set_rules('omset_max', 'Omset Maximum', 'numeric');
        $this->form_validation->set_rules('bonus', 'Bonus', 'required|numeric');
        $this->form_validation->set_rules('target_harian', 'Target Harian', 'required|integer');

        if ($this->form_validation->run() == FALSE) {
            $this->load->view('templates/header', $data);
            $this->load->view('target_bonus/add', $data);
            $this->load->view('templates/footer');
        } else {
            $omset_min = $this->input->post('omset_min', TRUE);
            $omset_max = $this->input->post('omset_max', TRUE) ?: NULL;
            
            // Cek overlap dengan target lain
            if ($this->Target_bonus_model->check_overlap($omset_min, $omset_max)) {
                $this->session->set_flashdata('error', 'Range omset bertumpukan dengan target yang sudah ada! Silakan gunakan range yang berbeda.');
                redirect('target_bonus/add');
                return;
            }
            
            // Proses simpan
            $insert_data = [
                'nama_target' => $this->input->post('nama_target', TRUE),
                'omset_min' => $omset_min,
                'omset_max' => $omset_max,
                'bonus' => $this->input->post('bonus', TRUE),
                'target_harian' => $this->input->post('target_harian', TRUE),
                'is_active' => $this->input->post('is_active') ? 1 : 0
            ];

            if ($this->Target_bonus_model->insert($insert_data)) {
                $this->session->set_flashdata('success', 'Target Bonus berhasil ditambahkan!');
                
                // Log aktivitas
                $this->_log_activity('CREATE', 'target_bonus', $this->db->insert_id(), 'Menambahkan target bonus: ' . $insert_data['nama_target']);
            } else {
                $this->session->set_flashdata('error', 'Gagal menambahkan Target Bonus!');
            }
            
            redirect('target_bonus');
        }
    }

    /**
     * Halaman edit target bonus
     */
    public function edit($id)
    {
        $data['title'] = 'Edit Target Bonus';
        $data['user'] = $this->Auth_model->get_user_by_id($this->session->userdata('user_id'));
        $data['target'] = $this->Target_bonus_model->get_by_id($id);

        if (!$data['target']) {
            $this->session->set_flashdata('error', 'Data tidak ditemukan!');
            redirect('target_bonus');
        }

        // Set rules validasi
        $this->form_validation->set_rules('nama_target', 'Nama Target', 'required|trim');
        $this->form_validation->set_rules('omset_min', 'Omset Minimum', 'required|numeric');
        $this->form_validation->set_rules('omset_max', 'Omset Maximum', 'numeric');
        $this->form_validation->set_rules('bonus', 'Bonus', 'required|numeric');
        $this->form_validation->set_rules('target_harian', 'Target Harian', 'required|integer');

        if ($this->form_validation->run() == FALSE) {
            $this->load->view('templates/header', $data);
            $this->load->view('target_bonus/edit', $data);
            $this->load->view('templates/footer');
        } else {
            $omset_min = $this->input->post('omset_min', TRUE);
            $omset_max = $this->input->post('omset_max', TRUE) ?: NULL;
            
            // Cek overlap dengan target lain (exclude ID yang sedang diedit)
            if ($this->Target_bonus_model->check_overlap($omset_min, $omset_max, $id)) {
                $this->session->set_flashdata('error', 'Range omset bertumpukan dengan target yang sudah ada! Silakan gunakan range yang berbeda.');
                redirect('target_bonus/edit/' . $id);
                return;
            }
            
            // Proses update
            $update_data = [
                'nama_target' => $this->input->post('nama_target', TRUE),
                'omset_min' => $omset_min,
                'omset_max' => $omset_max,
                'bonus' => $this->input->post('bonus', TRUE),
                'target_harian' => $this->input->post('target_harian', TRUE),
                'is_active' => $this->input->post('is_active') ? 1 : 0
            ];

            if ($this->Target_bonus_model->update($id, $update_data)) {
                $this->session->set_flashdata('success', 'Target Bonus berhasil diperbarui!');
                
                // Log aktivitas
                $this->_log_activity('UPDATE', 'target_bonus', $id, 'Mengubah target bonus: ' . $update_data['nama_target']);
            } else {
                $this->session->set_flashdata('error', 'Gagal memperbarui Target Bonus!');
            }
            
            redirect('target_bonus');
        }
    }

    /**
     * Hapus target bonus
     */
    public function delete($id)
    {
        $target = $this->Target_bonus_model->get_by_id($id);
        
        if (!$target) {
            $this->session->set_flashdata('error', 'Data tidak ditemukan!');
            redirect('target_bonus');
        }

        if ($this->Target_bonus_model->delete($id)) {
            $this->session->set_flashdata('success', 'Target Bonus berhasil dihapus!');
            
            // Log aktivitas
            $this->_log_activity('DELETE', 'target_bonus', $id, 'Menghapus target bonus: ' . $target->nama_target);
        } else {
            $this->session->set_flashdata('error', 'Gagal menghapus Target Bonus!');
        }
        
        redirect('target_bonus');
    }

    /**
     * Detail target bonus
     */
    public function detail($id)
    {
        $data['title'] = 'Detail Target Bonus';
        $data['user'] = $this->Auth_model->get_user_by_id($this->session->userdata('user_id'));
        $data['target'] = $this->Target_bonus_model->get_by_id($id);

        if (!$data['target']) {
            $this->session->set_flashdata('error', 'Data tidak ditemukan!');
            redirect('target_bonus');
        }

        $this->load->view('templates/header', $data);
        $this->load->view('target_bonus/detail', $data);
        $this->load->view('templates/footer');
    }

    /**
     * Toggle status aktif/nonaktif
     */
    public function toggle_status($id)
    {
        $target = $this->Target_bonus_model->get_by_id($id);
        
        if (!$target) {
            $this->session->set_flashdata('error', 'Data tidak ditemukan!');
            redirect('target_bonus');
        }

        $new_status = $target->is_active ? 0 : 1;
        
        if ($this->Target_bonus_model->update($id, ['is_active' => $new_status])) {
            $status_text = $new_status ? 'diaktifkan' : 'dinonaktifkan';
            $this->session->set_flashdata('success', 'Target Bonus berhasil ' . $status_text . '!');
            
            // Log aktivitas
            $this->_log_activity('UPDATE', 'target_bonus', $id, 'Mengubah status target bonus: ' . $target->nama_target . ' menjadi ' . $status_text);
        } else {
            $this->session->set_flashdata('error', 'Gagal mengubah status!');
        }
        
        redirect('target_bonus');
    }

    /**
     * API: Hitung bonus berdasarkan TOTAL OMSET BULANAN
     * Digunakan untuk AJAX dari kalkulator bonus
     * 
     * Fungsi ini menerima input total omset bulanan dan mengembalikan
     * informasi bonus yang akan diterima
     */
    public function calculate_bonus()
    {
        if (!$this->input->is_ajax_request()) {
            show_error('Direct access not allowed', 403);
        }

        $omset_bulanan = $this->input->post('omset');
        
        if (!is_numeric($omset_bulanan)) {
            echo json_encode([
                'success' => false,
                'message' => 'Omset tidak valid'
            ]);
            return;
        }

        $bonus_data = $this->Target_bonus_model->get_bonus_by_omset($omset_bulanan);
        
        echo json_encode([
            'success' => true,
            'data' => $bonus_data,
            'message' => $bonus_data['found'] 
                ? 'Target tercapai! Bonus akan diterima di akhir bulan.' 
                : 'Total omset belum mencapai target minimum bulanan.'
        ]);
    }

    /**
     * API: Hitung bonus bulanan karyawan
     * 
     * Endpoint untuk menghitung bonus yang akan diterima karyawan
     * berdasarkan total omset yang dihasilkan dalam 1 bulan
     */
    public function calculate_monthly_bonus()
    {
        if (!$this->input->is_ajax_request()) {
            show_error('Direct access not allowed', 403);
        }

        $karyawan_id = $this->input->post('karyawan_id');
        $bulan = $this->input->post('bulan');
        $tahun = $this->input->post('tahun');
        
        if (!$karyawan_id || !$bulan || !$tahun) {
            echo json_encode([
                'success' => false,
                'message' => 'Parameter tidak lengkap'
            ]);
            return;
        }

        $bonus_data = $this->Target_bonus_model->calculate_monthly_bonus($karyawan_id, $bulan, $tahun);
        
        echo json_encode([
            'success' => true,
            'data' => $bonus_data
        ]);
    }

    /**
     * API: Get all active targets (untuk dropdown/select)
     */
    public function get_active_targets()
    {
        if (!$this->input->is_ajax_request()) {
            show_error('Direct access not allowed', 403);
        }

        $targets = $this->Target_bonus_model->get_active();
        
        echo json_encode([
            'success' => true,
            'data' => $targets
        ]);
    }

    /**
     * Halaman laporan bonus bulanan
     * 
     * Menampilkan laporan bonus yang diterima karyawan per bulan
     */
    public function laporan_bulanan()
    {
        $data['title'] = 'Laporan Bonus Bulanan';
        $data['user'] = $this->Auth_model->get_user_by_id($this->session->userdata('user_id'));
        
        // Filter
        $bulan = $this->input->get('bulan') ?: date('n');
        $tahun = $this->input->get('tahun') ?: date('Y');
        
        $data['bulan'] = $bulan;
        $data['tahun'] = $tahun;
        
        // Load model karyawan
        $this->load->model('Karyawan_model');
        
        // Ambil semua karyawan penjual
        $karyawan_list = $this->Karyawan_model->get_by_jabatan('Penjual'); // Sesuaikan dengan jabatan
        
        $data['bonus_list'] = [];
        
        foreach ($karyawan_list as $karyawan) {
            $bonus_data = $this->Target_bonus_model->calculate_monthly_bonus($karyawan->id, $bulan, $tahun);
            $bonus_data['nama_karyawan'] = $karyawan->nama;
            $data['bonus_list'][] = $bonus_data;
        }
        
        $this->load->view('templates/header', $data);
        $this->load->view('target_bonus/laporan_bulanan', $data);
        $this->load->view('templates/footer');
    }

    /**
     * Helper: Log aktivitas
     */
    private function _log_activity($action, $table, $record_id, $description)
    {
        // Cek apakah tabel activity_logs ada
        if (!$this->db->table_exists('activity_logs')) {
            return false;
        }
        
        $log_data = [
            'user_id' => $this->session->userdata('user_id'),
            'action' => $action,
            'table_name' => $table,
            'record_id' => $record_id,
            'description' => $description,
            'ip_address' => $this->input->ip_address(),
            'user_agent' => $this->input->user_agent(),
            'created_at' => date('Y-m-d H:i:s')
        ];
        
        return $this->db->insert('activity_logs', $log_data);
    }
}