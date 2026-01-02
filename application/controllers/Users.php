<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Users Controller - Kelola Admin
 * Hanya Super Admin yang bisa akses
 */
class Users extends CI_Controller {
    
    public function __construct() {
        parent::__construct();
        
        // Load helper
        $this->load->helper('payroll');
        
        // Check login
        check_login();
        
        // HANYA SUPER ADMIN yang bisa akses
        check_role(['super_admin']);
        
        // Load model
        $this->load->model('Auth_model');
    }
    
    /**
     * Index - Daftar Users
     */
    public function index() {
        
        // Filter
        $role = $this->input->get('role') ?? 'all';
        $status = $this->input->get('status') ?? 'all';
        $search = $this->input->get('search');
        
        // Get all users
        $users = $this->Auth_model->get_all_users();
        
        // Apply filters
        if ($role !== 'all') {
            $users = array_filter($users, function($user) use ($role) {
                return $user->role == $role;
            });
        }
        
        if ($status !== 'all') {
            $users = array_filter($users, function($user) use ($status) {
                return $user->is_active == ($status == 'aktif' ? 1 : 0);
            });
        }
        
        if ($search) {
            $users = array_filter($users, function($user) use ($search) {
                return stripos($user->username, $search) !== false || 
                       stripos($user->nama_lengkap, $search) !== false ||
                       stripos($user->email, $search) !== false;
            });
        }
        
        // Statistics
        $data['stats'] = [
            'total' => $this->Auth_model->count_all_users(false),
            'aktif' => $this->Auth_model->count_all_users(true),
            'super_admin' => $this->Auth_model->count_users_by_role('super_admin'),
            'admin' => $this->Auth_model->count_users_by_role('admin')
        ];
        
        $data['users'] = array_values($users); // Reset array keys
        $data['title'] = 'Kelola Admin';
        $data['page_title'] = 'Manajemen User Admin';
        $data['breadcrumb'] = ['Dashboard', 'Kelola Admin'];
        
        $data['filter'] = [
            'role' => $role,
            'status' => $status,
            'search' => $search
        ];
        
        // Load view
        $this->load->view('templates/header', $data);
        $this->load->view('users/index', $data);
        $this->load->view('templates/footer');
    }
    
    /**
     * Detail User
     */
    public function detail($id) {
        
        // Validasi ID
        if (!$id || !is_numeric($id)) {
            $this->session->set_flashdata('error', 'ID User tidak valid');
            redirect('users');
        }
        
        // Get user
        $user = $this->Auth_model->get_user_by_id($id);
        
        if (!$user) {
            $this->session->set_flashdata('error', 'Data user tidak ditemukan');
            redirect('users');
        }
        
        // Get activity logs
        $activities = $this->Auth_model->get_activity_logs($id, 50);
        
        $data['user'] = $user;
        $data['activities'] = $activities;
        $data['title'] = 'Detail User - ' . $user->nama_lengkap;
        $data['page_title'] = 'Detail User Admin';
        $data['breadcrumb'] = ['Dashboard', 'Kelola Admin', 'Detail'];
        
        // Load view
        $this->load->view('templates/header', $data);
        $this->load->view('users/detail', $data);
        $this->load->view('templates/footer');
    }
    
    /**
     * Tambah User Admin
     */
    public function add() {
        
        if ($this->input->post()) {
            
            // Validasi Form
            $this->form_validation->set_rules('username', 'Username', 'required|min_length[4]|max_length[50]|alpha_numeric|is_unique[users.username]');
            $this->form_validation->set_rules('password', 'Password', 'required|min_length[6]');
            $this->form_validation->set_rules('confirm_password', 'Konfirmasi Password', 'required|matches[password]');
            $this->form_validation->set_rules('nama_lengkap', 'Nama Lengkap', 'required|max_length[100]');
            $this->form_validation->set_rules('email', 'Email', 'required|valid_email|is_unique[users.email]');
            $this->form_validation->set_rules('no_hp', 'No HP', 'required|numeric|min_length[10]|max_length[15]');
            $this->form_validation->set_rules('role', 'Role', 'required|in_list[super_admin,admin]');
            
            // Custom error messages
            $this->form_validation->set_message('required', '%s tidak boleh kosong');
            $this->form_validation->set_message('min_length', '%s minimal %s karakter');
            $this->form_validation->set_message('max_length', '%s maksimal %s karakter');
            $this->form_validation->set_message('alpha_numeric', '%s hanya boleh huruf dan angka');
            $this->form_validation->set_message('is_unique', '%s sudah terdaftar');
            $this->form_validation->set_message('valid_email', 'Format email tidak valid');
            $this->form_validation->set_message('matches', 'Konfirmasi password tidak cocok');
            $this->form_validation->set_message('numeric', '%s harus berupa angka');
            $this->form_validation->set_message('in_list', 'Role tidak valid');
            
            if ($this->form_validation->run() == FALSE) {
                $this->session->set_flashdata('error', strip_tags(validation_errors()));
            } else {
                
                // Prepare data
                $data = [
                    'username'     => $this->input->post('username', TRUE),
                    'password'     => $this->input->post('password', TRUE),
                    'nama_lengkap' => $this->input->post('nama_lengkap', TRUE),
                    'email'        => $this->input->post('email', TRUE),
                    'no_hp'        => $this->input->post('no_hp', TRUE),
                    'role'         => $this->input->post('role', TRUE),
                    'is_active'    => 1,
                    'created_by'   => user_id()
                ];
                
                // Upload foto (optional)
                $foto = $this->_upload_foto();
                if ($foto) {
                    $data['foto'] = $foto;
                } else {
                    $data['foto'] = 'default.png';
                }
                
                // Insert data
                if ($this->Auth_model->create_user($data)) {
                    
                    // Log activity
                    log_activity('create', 'users', $this->db->insert_id(), 'Menambah user baru: ' . $data['username']);
                    
                    $this->session->set_flashdata('success', 'User admin berhasil ditambahkan!');
                    redirect('users');
                } else {
                    $this->session->set_flashdata('error', 'Gagal menyimpan data user');
                }
            }
        }
        
        $data['title'] = 'Tambah Admin';
        $data['page_title'] = 'Tambah User Admin';
        $data['breadcrumb'] = ['Dashboard', 'Kelola Admin', 'Tambah'];
        
        // Load view
        $this->load->view('templates/header', $data);
        $this->load->view('users/add', $data);
        $this->load->view('templates/footer');
    }
    
    /**
     * Edit User Admin
     */
    public function edit($id) {
        
        // Validasi ID
        if (!$id || !is_numeric($id)) {
            $this->session->set_flashdata('error', 'ID User tidak valid');
            redirect('users');
        }
        
        // Get user
        $user = $this->Auth_model->get_user_by_id($id);
        
        if (!$user) {
            $this->session->set_flashdata('error', 'Data user tidak ditemukan');
            redirect('users');
        }
        
        // Tidak bisa edit diri sendiri
        if ($user->id == user_id()) {
            $this->session->set_flashdata('error', 'Tidak dapat mengedit akun sendiri. Gunakan menu Profile.');
            redirect('users');
        }
        
        if ($this->input->post()) {
            
            // Validasi Form
            $this->form_validation->set_rules('username', 'Username', 'required|min_length[4]|max_length[50]|alpha_numeric|callback_check_username_exists[' . $id . ']');
            $this->form_validation->set_rules('nama_lengkap', 'Nama Lengkap', 'required|max_length[100]');
            $this->form_validation->set_rules('email', 'Email', 'required|valid_email|callback_check_email_exists[' . $id . ']');
            $this->form_validation->set_rules('no_hp', 'No HP', 'required|numeric|min_length[10]|max_length[15]');
            $this->form_validation->set_rules('role', 'Role', 'required|in_list[super_admin,admin]');
            
            // Password optional (hanya jika diisi)
            if ($this->input->post('password')) {
                $this->form_validation->set_rules('password', 'Password', 'min_length[6]');
                $this->form_validation->set_rules('confirm_password', 'Konfirmasi Password', 'matches[password]');
            }
            
            // Custom error messages
            $this->form_validation->set_message('required', '%s tidak boleh kosong');
            $this->form_validation->set_message('min_length', '%s minimal %s karakter');
            $this->form_validation->set_message('max_length', '%s maksimal %s karakter');
            $this->form_validation->set_message('alpha_numeric', '%s hanya boleh huruf dan angka');
            $this->form_validation->set_message('valid_email', 'Format email tidak valid');
            $this->form_validation->set_message('matches', 'Konfirmasi password tidak cocok');
            $this->form_validation->set_message('numeric', '%s harus berupa angka');
            $this->form_validation->set_message('in_list', 'Role tidak valid');
            
            if ($this->form_validation->run() == FALSE) {
                $this->session->set_flashdata('error', strip_tags(validation_errors()));
            } else {
                
                // Prepare data
                $data = [
                    'username'     => $this->input->post('username', TRUE),
                    'nama_lengkap' => $this->input->post('nama_lengkap', TRUE),
                    'email'        => $this->input->post('email', TRUE),
                    'no_hp'        => $this->input->post('no_hp', TRUE),
                    'role'         => $this->input->post('role', TRUE),
                    'is_active'    => $this->input->post('is_active', TRUE) ? 1 : 0
                ];
                
                // Update password jika diisi
                if ($this->input->post('password')) {
                    $data['password'] = $this->input->post('password', TRUE);
                }
                
                // Upload foto (optional)
                $foto = $this->_upload_foto();
                if ($foto) {
                    // Delete old foto
                    $this->_delete_foto($user->foto);
                    $data['foto'] = $foto;
                }
                
                // Update data
                if ($this->Auth_model->update_user($id, $data)) {
                    
                    // Log activity
                    log_activity('update', 'users', $id, 'Mengubah data user: ' . $data['username']);
                    
                    $this->session->set_flashdata('success', 'Data user berhasil diupdate');
                    redirect('users');
                } else {
                    $this->session->set_flashdata('error', 'Gagal mengupdate data user');
                }
            }
        }
        
        $data['user'] = $user;
        $data['title'] = 'Edit Admin';
        $data['page_title'] = 'Edit User Admin - ' . $user->nama_lengkap;
        $data['breadcrumb'] = ['Dashboard', 'Kelola Admin', 'Edit'];
        
        // Load view
        $this->load->view('templates/header', $data);
        $this->load->view('users/edit', $data);
        $this->load->view('templates/footer');
    }
    
    /**
     * Delete User
     */
    public function delete($id) {
        
        // Validasi ID
        if (!$id || !is_numeric($id)) {
            $this->session->set_flashdata('error', 'ID User tidak valid');
            redirect('users');
        }
        
        // Get user
        $user = $this->Auth_model->get_user_by_id($id);
        
        if (!$user) {
            $this->session->set_flashdata('error', 'Data user tidak ditemukan');
            redirect('users');
        }
        
        // Check if can delete
        $can_delete = $this->Auth_model->can_delete_user($id);
        
        if (!$can_delete['can_delete']) {
            $this->session->set_flashdata('error', $can_delete['reason']);
            redirect('users');
        }
        
        // Delete foto jika bukan default
        $this->_delete_foto($user->foto);
        
        // Delete user (soft delete)
        if ($this->Auth_model->delete_user($id)) {
            
            // Log activity
            log_activity('delete', 'users', $id, 'Menghapus user: ' . $user->username);
            
            $this->session->set_flashdata('success', 'User berhasil dihapus');
        } else {
            $this->session->set_flashdata('error', 'Gagal menghapus user');
        }
        
        redirect('users');
    }
    
    /**
     * Toggle Status User (Aktif/Non-Aktif)
     */
    public function toggle_status($id) {
        
        // Validasi ID
        if (!$id || !is_numeric($id)) {
            $this->session->set_flashdata('error', 'ID User tidak valid');
            redirect('users');
        }
        
        // Get user
        $user = $this->Auth_model->get_user_by_id($id);
        
        if (!$user) {
            $this->session->set_flashdata('error', 'Data user tidak ditemukan');
            redirect('users');
        }
        
        // Tidak bisa toggle status diri sendiri
        if ($user->id == user_id()) {
            $this->session->set_flashdata('error', 'Tidak dapat mengubah status akun sendiri');
            redirect('users');
        }
        
        // Toggle status
        if ($this->Auth_model->toggle_status($id)) {
            
            $new_status = ($user->is_active == 1) ? 'Non-Aktif' : 'Aktif';
            
            // Log activity
            log_activity('toggle_status', 'users', $id, 'Mengubah status user: ' . $user->username . ' menjadi ' . $new_status);
            
            $this->session->set_flashdata('success', 'Status user berhasil diubah menjadi ' . $new_status);
        } else {
            $this->session->set_flashdata('error', 'Gagal mengubah status user');
        }
        
        redirect('users');
    }
    
    /**
     * Reset Password User
     */
    public function reset_password($id) {
        
        // Validasi ID
        if (!$id || !is_numeric($id)) {
            $this->session->set_flashdata('error', 'ID User tidak valid');
            redirect('users');
        }
        
        // Get user
        $user = $this->Auth_model->get_user_by_id($id);
        
        if (!$user) {
            $this->session->set_flashdata('error', 'Data user tidak ditemukan');
            redirect('users');
        }
        
        // Generate new password
        $new_password = $this->_generate_password(8);
        
        // Update password
        if ($this->Auth_model->update_password($id, $new_password)) {
            
            // Log activity
            log_activity('reset_password', 'users', $id, 'Reset password user: ' . $user->username);
            
            // Show new password
            $this->session->set_flashdata('success', 
                'Password berhasil direset!<br><br>' .
                '<strong>Username:</strong> ' . $user->username . '<br>' .
                '<strong>Password Baru:</strong> <code style="background:#e9ecef;padding:3px 8px;border-radius:4px;font-size:14px;">' . $new_password . '</code><br><br>' .
                '<em class="text-muted">Salin password dan berikan ke user yang bersangkutan.</em>'
            );
        } else {
            $this->session->set_flashdata('error', 'Gagal mereset password');
        }
        
        redirect('users');
    }
    
    // =========================================================================
    // PRIVATE METHODS
    // =========================================================================
    
    /**
     * Upload Foto User
     * 
     * @return string|false Filename jika berhasil, false jika gagal/tidak ada file
     */
    private function _upload_foto() {
        // Cek apakah ada file yang diupload
        if (empty($_FILES['foto']['name'])) {
            return false; // Tidak ada file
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
            'file_name'        => 'user_' . md5(time() . rand(1000, 9999)),
            'encrypt_name'     => FALSE,
            'file_ext_tolower' => TRUE,
            'remove_spaces'    => TRUE
        );
        
        // Load library upload
        $this->load->library('upload', $config);
        $this->upload->initialize($config); // Initialize ulang config
        
        // Do upload
        if ($this->upload->do_upload('foto')) {
            return $this->upload->data('file_name');
        } else {
            // Log error upload
            $error = $this->upload->display_errors('', '');
            log_message('error', 'Upload foto user gagal: ' . $error);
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
        if (empty($filename) || $filename == 'default.png') {
            return false;
        }
        
        $file_path = FCPATH . 'uploads/users/' . $filename;
        
        if (file_exists($file_path)) {
            return @unlink($file_path);
        }
        
        return false;
    }
    
    /**
     * Generate Random Password
     * 
     * @param int $length Panjang password
     * @return string
     */
    private function _generate_password($length = 8) {
        // Karakter yang digunakan (tanpa karakter ambigu seperti 0, O, l, 1)
        $chars = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKMNPQRSTUVWXYZ23456789';
        $password = '';
        
        for ($i = 0; $i < $length; $i++) {
            $password .= $chars[rand(0, strlen($chars) - 1)];
        }
        
        return $password;
    }
    
    // =========================================================================
    // CALLBACK VALIDATIONS
    // =========================================================================
    
    /**
     * Custom Validation - Check Username Exists
     * 
     * @param string $username
     * @param int $id Exclude ID
     * @return bool
     */
    public function check_username_exists($username, $id) {
        if ($this->Auth_model->username_exists($username, $id)) {
            $this->form_validation->set_message('check_username_exists', 'Username sudah terdaftar');
            return FALSE;
        }
        return TRUE;
    }
    
    /**
     * Custom Validation - Check Email Exists
     * 
     * @param string $email
     * @param int $id Exclude ID
     * @return bool
     */
    public function check_email_exists($email, $id) {
        if ($this->Auth_model->email_exists($email, $id)) {
            $this->form_validation->set_message('check_email_exists', 'Email sudah terdaftar');
            return FALSE;
        }
        return TRUE;
    }
}