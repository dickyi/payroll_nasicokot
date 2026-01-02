<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Dashboard extends Auth_Controller {
    
    public function __construct() {
        parent::__construct();
        
        // Load models
        $this->load->model('Auth_model');
        $this->load->model('Dashboard_model');
    }
    
    /**
     * Dashboard Index - Route berdasarkan role
     */
    public function index() {
        
        $role = $this->session->userdata('role');
        
        // Route berdasarkan role
        if ($role == 'super_admin') {
            $this->super_admin_dashboard();
        } else if ($role == 'admin') {
            $this->admin_dashboard();
        } else {
            // Jika role tidak dikenali, logout
            $this->session->set_flashdata('error', 'Role tidak valid!');
            redirect('authentication/logout');
        }
    }
    
    /**
     * Dashboard Super Admin
     * Full access - bisa lihat semua data
     */
    private function super_admin_dashboard() {
        
        // Page info untuk header template
        $data['title'] = 'Dashboard';
        $data['page_title'] = 'Dashboard Super Admin';
        $data['page_icon'] = 'fas fa-tachometer-alt';
        $data['breadcrumb'] = ['Dashboard'];
        
        // ========================================
        // QUICK STATS (untuk info-box cards)
        // ========================================
        $data['quick_stats'] = $this->Dashboard_model->get_quick_stats();
        
        // ========================================
        // KARYAWAN STATISTICS
        // ========================================
        $data['karyawan_stats'] = $this->Dashboard_model->get_karyawan_statistics();
        
        // ========================================
        // KEHADIRAN
        // ========================================
        $data['kehadiran_today'] = $this->Dashboard_model->get_kehadiran_today();
        $data['kehadiran_bulan'] = $this->Dashboard_model->get_rekap_kehadiran_bulan_ini();
        $data['belum_absen'] = $this->Dashboard_model->get_karyawan_belum_absen();
        
        // ========================================
        // PENGGAJIAN
        // ========================================
        $data['penggajian_stats'] = $this->Dashboard_model->get_penggajian_statistics();
        $data['pending_approvals'] = $this->Dashboard_model->get_pending_approvals(5);
        
        // ========================================
        // OMSET & LAPAK
        // ========================================
        $data['summary_bulan'] = $this->Dashboard_model->get_summary_bulan_ini();
        $data['top_lapak'] = $this->Dashboard_model->get_top_lapak_bulan_ini(5);
        
        // ========================================
        // PINJAMAN
        // ========================================
        $data['pinjaman_stats'] = $this->Dashboard_model->get_pinjaman_statistics();
        $data['pinjaman_jatuh_tempo'] = $this->Dashboard_model->get_pinjaman_jatuh_tempo(5);
        
        // ========================================
        // CHART DATA
        // ========================================
        $data['chart_penggajian'] = $this->Dashboard_model->get_penggajian_chart_data(6);
        $data['chart_kehadiran'] = $this->Dashboard_model->get_kehadiran_chart_data();
        $data['chart_omset'] = $this->Dashboard_model->get_omset_chart_data(7);
        $data['chart_omset_lapak'] = $this->Dashboard_model->get_omset_per_lapak_chart_data();
        
        // ========================================
        // NOTIFICATIONS & ACTIVITIES
        // ========================================
        $data['notifications'] = $this->Dashboard_model->get_notifications();
        $data['recent_activities'] = $this->Dashboard_model->get_recent_activities(10);
        
        // ========================================
        // USER STATISTICS (Admin Users)
        // ========================================
        if (method_exists($this->Auth_model, 'get_statistics')) {
            $data['user_stats'] = $this->Auth_model->get_statistics();
        } else {
            $data['user_stats'] = [
                'total' => 0,
                'active' => 0,
                'inactive' => 0
            ];
        }
        
        // Load views dengan template
        $this->load->view('templates/header', $data);
        $this->load->view('dashboard/super_admin', $data);
        $this->load->view('templates/footer', $data);
    }
    
    /**
     * Dashboard Admin
     * Limited access - fokus ke operasional harian
     */
    private function admin_dashboard() {
        
        // Page info untuk header template
        $data['title'] = 'Dashboard';
        $data['page_title'] = 'Dashboard Admin';
        $data['page_icon'] = 'fas fa-tachometer-alt';
        $data['breadcrumb'] = ['Dashboard'];
        
        // ========================================
        // QUICK STATS
        // ========================================
        $data['quick_stats'] = $this->Dashboard_model->get_quick_stats();
        
        // ========================================
        // KARYAWAN STATISTICS
        // ========================================
        $data['karyawan_stats'] = $this->Dashboard_model->get_karyawan_statistics();
        
        // ========================================
        // KEHADIRAN
        // ========================================
        $data['kehadiran_today'] = $this->Dashboard_model->get_kehadiran_today();
        $data['kehadiran_bulan'] = $this->Dashboard_model->get_rekap_kehadiran_bulan_ini();
        $data['belum_absen'] = $this->Dashboard_model->get_karyawan_belum_absen();
        
        // ========================================
        // OMSET & SUMMARY
        // ========================================
        $data['summary_bulan'] = $this->Dashboard_model->get_summary_bulan_ini();
        $data['top_lapak'] = $this->Dashboard_model->get_top_lapak_bulan_ini(5);
        
        // ========================================
        // CHART DATA
        // ========================================
        $data['chart_kehadiran'] = $this->Dashboard_model->get_kehadiran_chart_data();
        $data['chart_omset'] = $this->Dashboard_model->get_omset_chart_data(7);
        
        // ========================================
        // NOTIFICATIONS
        // ========================================
        $data['notifications'] = $this->Dashboard_model->get_notifications();
        
        // ========================================
        // RECENT ACTIVITIES (user ini saja)
        // ========================================
        $user_id = $this->session->userdata('user_id');
        if (method_exists($this->Auth_model, 'get_activity_logs')) {
            $data['recent_activities'] = $this->Auth_model->get_activity_logs($user_id, 10);
        } else {
            $data['recent_activities'] = [];
        }
        
        // Load views dengan template
        $this->load->view('templates/header', $data);
        $this->load->view('dashboard/admin', $data);
        $this->load->view('templates/footer', $data);
    }
    
    /**
     * ============================================
     * AJAX ENDPOINTS
     * ============================================
     */
    
    /**
     * Get Quick Stats via AJAX (untuk refresh realtime)
     */
    public function get_quick_stats() {
        
        // Check AJAX request
        if (!$this->input->is_ajax_request()) {
            show_404();
        }
        
        $stats = $this->Dashboard_model->get_quick_stats();
        
        // Format angka untuk display
        $stats['omset_hari_ini_formatted'] = 'Rp ' . number_format($stats['omset_hari_ini'], 0, ',', '.');
        $stats['total_gaji_bulan_ini_formatted'] = 'Rp ' . number_format($stats['total_gaji_bulan_ini'], 0, ',', '.');
        
        // Return JSON
        $this->output
            ->set_content_type('application/json')
            ->set_output(json_encode([
                'success' => true,
                'data' => $stats
            ]));
    }
    
    /**
     * Get Kehadiran Today via AJAX
     */
    public function get_kehadiran_today() {
        
        if (!$this->input->is_ajax_request()) {
            show_404();
        }
        
        $kehadiran = $this->Dashboard_model->get_kehadiran_today();
        
        $this->output
            ->set_content_type('application/json')
            ->set_output(json_encode([
                'success' => true,
                'data' => $kehadiran
            ]));
    }
    
    /**
     * Get Chart Data via AJAX
     */
    public function get_chart_data($type = 'penggajian') {
        
        if (!$this->input->is_ajax_request()) {
            show_404();
        }
        
        $data = [];
        
        switch ($type) {
            case 'penggajian':
                $data = $this->Dashboard_model->get_penggajian_chart_data(6);
                break;
            case 'kehadiran':
                $data = $this->Dashboard_model->get_kehadiran_chart_data();
                break;
            case 'omset':
                $data = $this->Dashboard_model->get_omset_chart_data(7);
                break;
            case 'omset_lapak':
                $data = $this->Dashboard_model->get_omset_per_lapak_chart_data();
                break;
            default:
                $this->output
                    ->set_content_type('application/json')
                    ->set_output(json_encode([
                        'success' => false,
                        'message' => 'Invalid chart type'
                    ]));
                return;
        }
        
        $this->output
            ->set_content_type('application/json')
            ->set_output(json_encode([
                'success' => true,
                'data' => $data
            ]));
    }
    
    /**
     * Get Notifications via AJAX
     */
    public function get_notifications() {
        
        if (!$this->input->is_ajax_request()) {
            show_404();
        }
        
        $notifications = $this->Dashboard_model->get_notifications();
        
        $this->output
            ->set_content_type('application/json')
            ->set_output(json_encode([
                'success' => true,
                'data' => $notifications,
                'count' => count($notifications)
            ]));
    }
    
    /**
     * Get Belum Absen via AJAX
     */
    public function get_belum_absen() {
        
        if (!$this->input->is_ajax_request()) {
            show_404();
        }
        
        $belum_absen = $this->Dashboard_model->get_karyawan_belum_absen();
        
        $this->output
            ->set_content_type('application/json')
            ->set_output(json_encode([
                'success' => true,
                'data' => $belum_absen,
                'count' => count($belum_absen)
            ]));
    }
    
    /**
     * ============================================
     * PROFILE MANAGEMENT
     * ============================================
     */
    
    /**
     * Profile Page - Menampilkan dan Memproses Update Profile
     */
    public function profile() {
        
        $user_id = $this->session->userdata('user_id');
        
        // ========================================
        // PROSES FORM JIKA POST
        // ========================================
        if ($this->input->post()) {
            
            // Validasi Form
            $this->form_validation->set_rules('username', 'Username', 'required|trim|min_length[4]|max_length[50]|alpha_numeric');
            $this->form_validation->set_rules('nama_lengkap', 'Nama Lengkap', 'required|trim|min_length[3]|max_length[100]');
            $this->form_validation->set_rules('email', 'Email', 'required|valid_email|trim');
            $this->form_validation->set_rules('no_hp', 'No HP', 'required|trim|numeric|min_length[10]|max_length[15]');
            
            // Validasi password (opsional - hanya jika diisi)
            if ($this->input->post('password')) {
                $this->form_validation->set_rules('current_password', 'Password Lama', 'required');
                $this->form_validation->set_rules('password', 'Password Baru', 'required|min_length[6]');
                $this->form_validation->set_rules('confirm_password', 'Konfirmasi Password', 'required|matches[password]');
            }
            
            // Custom error messages
            $this->form_validation->set_message('required', '%s tidak boleh kosong');
            $this->form_validation->set_message('min_length', '%s minimal %s karakter');
            $this->form_validation->set_message('max_length', '%s maksimal %s karakter');
            $this->form_validation->set_message('alpha_numeric', '%s hanya boleh huruf dan angka');
            $this->form_validation->set_message('valid_email', 'Format email tidak valid');
            $this->form_validation->set_message('matches', 'Konfirmasi password tidak cocok');
            $this->form_validation->set_message('numeric', '%s harus berupa angka');
            
            if ($this->form_validation->run() == FALSE) {
                $this->session->set_flashdata('error', strip_tags(validation_errors()));
            } else {
                
                $username = $this->input->post('username', TRUE);
                $email = $this->input->post('email', TRUE);
                
                // Check username exists (exclude current user)
                if ($this->Auth_model->username_exists($username, $user_id)) {
                    $this->session->set_flashdata('error', 'Username sudah digunakan user lain!');
                    redirect('dashboard/profile');
                    return;
                }
                
                // Check email exists (exclude current user)
                if ($this->Auth_model->email_exists($email, $user_id)) {
                    $this->session->set_flashdata('error', 'Email sudah digunakan user lain!');
                    redirect('dashboard/profile');
                    return;
                }
                
                // Prepare data
                $update_data = [
                    'username'     => $username,
                    'nama_lengkap' => $this->input->post('nama_lengkap', TRUE),
                    'email'        => $email,
                    'no_hp'        => $this->input->post('no_hp', TRUE),
                    'updated_at'   => date('Y-m-d H:i:s')
                ];
                
                // Proses password jika diisi
                if ($this->input->post('password')) {
                    $current_password = $this->input->post('current_password');
                    $new_password = $this->input->post('password');
                    
                    // Verifikasi password lama
                    if (!$this->Auth_model->verify_password($user_id, $current_password)) {
                        $this->session->set_flashdata('error', 'Password lama salah!');
                        redirect('dashboard/profile');
                        return;
                    }
                    
                    $update_data['password'] = password_hash($new_password, PASSWORD_DEFAULT);
                }
                
                // Upload foto jika ada
                $foto = $this->_upload_foto();
                if ($foto) {
                    // Delete old foto
                    $user = $this->Auth_model->get_user_by_id($user_id);
                    $this->_delete_foto($user->foto);
                    $update_data['foto'] = $foto;
                }
                
                // Update profile
                if ($this->Auth_model->update_profile($user_id, $update_data)) {
                    
                    // Update session
                    $this->session->set_userdata([
                        'username'     => $update_data['username'],
                        'nama_lengkap' => $update_data['nama_lengkap'],
                        'email'        => $update_data['email']
                    ]);
                    
                    if (isset($update_data['foto'])) {
                        $this->session->set_userdata('foto', $update_data['foto']);
                    }
                    
                    // Log activity
                    if (function_exists('log_activity')) {
                        log_activity('update', 'users', $user_id, 'Update profil');
                    }
                    
                    $this->session->set_flashdata('success', 'Profil berhasil diupdate!');
                } else {
                    $this->session->set_flashdata('error', 'Gagal update profil!');
                }
                
                redirect('dashboard/profile');
                return;
            }
        }
        
        // ========================================
        // TAMPILKAN HALAMAN PROFILE
        // ========================================
        $data['title'] = 'Profil Saya';
        $data['page_title'] = 'Profil Pengguna';
        $data['page_icon'] = 'fas fa-user-circle';
        $data['breadcrumb'] = [
            ['title' => 'Dashboard', 'url' => base_url('dashboard')],
            'Profil'
        ];
        
        // Get user data
        $data['user'] = $this->Auth_model->get_user_by_id($user_id);
        
        // Get activity logs user ini
        if (method_exists($this->Auth_model, 'get_activity_logs')) {
            $data['activities'] = $this->Auth_model->get_activity_logs($user_id, 20);
        } else {
            $data['activities'] = [];
        }
        
        // Load views dengan template
        $this->load->view('templates/header', $data);
        $this->load->view('dashboard/profile', $data);
        $this->load->view('templates/footer', $data);
    }
    
    /**
     * Delete Profile Photo
     */
    public function delete_photo() {
        
        $user_id = $this->session->userdata('user_id');
        $user = $this->Auth_model->get_user_by_id($user_id);
        
        if ($user && $this->_delete_foto($user->foto)) {
            // Update database
            $this->Auth_model->update_profile($user_id, [
                'foto' => 'default.png',
                'updated_at' => date('Y-m-d H:i:s')
            ]);
            
            // Update session
            $this->session->set_userdata('foto', 'default.png');
            
            // Log activity
            if (function_exists('log_activity')) {
                log_activity('delete', 'users', $user_id, 'Menghapus foto profil');
            }
            
            $this->session->set_flashdata('success', 'Foto profil berhasil dihapus!');
        } else {
            $this->session->set_flashdata('info', 'Tidak ada foto untuk dihapus.');
        }
        
        redirect('dashboard/profile');
    }
    
    /**
     * ============================================
     * PRIVATE METHODS
     * ============================================
     */
    
    /**
     * Upload Foto Profil
     * 
     * @return string|false Filename jika berhasil, false jika gagal/tidak ada file
     */
    private function _upload_foto() {
        // Cek apakah ada file yang diupload
        if (empty($_FILES['foto']['name'])) {
            return false;
        }
        
        $upload_path = FCPATH . 'uploads/users/';
        
        // Buat folder jika belum ada
        if (!is_dir($upload_path)) {
            mkdir($upload_path, 0777, TRUE);
        }
        
        // Pastikan folder writable
        @chmod($upload_path, 0777);
        
        // Konfigurasi upload
        $config = array(
            'upload_path'      => $upload_path,
            'allowed_types'    => 'jpg|jpeg|png|gif',
            'max_size'         => 30720, // 30MB
            'file_name'        => 'user_' . $this->session->userdata('user_id') . '_' . time(),
            'encrypt_name'     => FALSE,
            'file_ext_tolower' => TRUE,
            'remove_spaces'    => TRUE
        );
        
        // Load library upload
        $this->load->library('upload', $config);
        $this->upload->initialize($config);
        
        // Do upload
        if ($this->upload->do_upload('foto')) {
            return $this->upload->data('file_name');
        } else {
            $error = $this->upload->display_errors('', '');
            log_message('error', 'Upload foto profil gagal: ' . $error);
            $this->session->set_flashdata('warning', 'Upload foto gagal: ' . $error);
            return false;
        }
    }
    
    /**
     * Delete Foto User
     * 
     * @param string $filename Nama file foto
     * @return bool
     */
    private function _delete_foto($filename) {
        // Jangan hapus default.png
        if (empty($filename) || $filename == 'default.png' || $filename == 'default-avatar.png') {
            return false;
        }
        
        $file_path = FCPATH . 'uploads/users/' . $filename;
        
        if (file_exists($file_path)) {
            return @unlink($file_path);
        }
        
        return false;
    }
}