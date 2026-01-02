<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Authentication extends CI_Controller {
    
    public function __construct() {
        parent::__construct();
        $this->load->model('Auth_model');
        $this->load->library('user_agent');
    }
    
    public function index() {
        redirect('authentication/login');
    }
    
    /**
     * Login Page
     */
    public function login() {
        
        // Redirect jika sudah login
        if ($this->session->userdata('logged_in')) {
            $this->_redirect_by_role();
        }
        
        if ($this->input->post()) {
            
            // Validasi form
            $this->form_validation->set_rules('username', 'Username', 'required|trim|min_length[3]|max_length[50]');
            $this->form_validation->set_rules('password', 'Password', 'required|min_length[6]');
            
            // Custom error messages
            $this->form_validation->set_message('required', '%s tidak boleh kosong');
            $this->form_validation->set_message('min_length', '%s minimal %s karakter');
            $this->form_validation->set_message('max_length', '%s maksimal %s karakter');
            
            if ($this->form_validation->run() == FALSE) {
                $this->session->set_flashdata('error', strip_tags(validation_errors()));
            } else {
                
                $username = $this->input->post('username', TRUE);
                $password = $this->input->post('password', TRUE);
                $remember = $this->input->post('remember_me');
                
                // Step 1: Cek apakah username exists
                $user = $this->Auth_model->get_user_by_username($username);
                
                if (!$user) {
                    // Username tidak ditemukan
                    $this->_log_activity(null, 'login_failed', 'users', null, 'Username tidak ditemukan: ' . $username);
                    $this->session->set_flashdata('error', 'Username tidak ditemukan');
                    redirect('authentication/login');
                    return;
                }
                
                // Step 2: Cek status aktif
                if ($user->is_active != 1) {
                    $this->_log_activity($user->id, 'login_failed', 'users', $user->id, 'Login gagal - akun nonaktif: ' . $username);
                    $this->session->set_flashdata('error', 'Akun Anda tidak aktif. Hubungi administrator.');
                    redirect('authentication/login');
                    return;
                }
                
                // Step 3: Cek password
                if (!password_verify($password, $user->password)) {
                    // Password salah
                    $this->_log_activity($user->id, 'login_failed', 'users', $user->id, 'Password salah untuk: ' . $username);
                    $this->session->set_flashdata('error', 'Password salah');
                    redirect('authentication/login');
                    return;
                }
                
                // Login berhasil - Set session data
                $session_data = array(
                    'user_id'       => $user->id,
                    'username'      => $user->username,
                    'nama_lengkap'  => $user->nama_lengkap,
                    'email'         => $user->email,
                    'role'          => $user->role,
                    'foto'          => $user->foto ?? 'default.png',
                    'logged_in'     => TRUE,
                    'login_time'    => date('Y-m-d H:i:s')
                );
                
                $this->session->set_userdata($session_data);
                
                // Remember me functionality
                if ($remember) {
                    $this->_set_remember_me($user->id, $username);
                }
                
                // Update last login
                $this->Auth_model->update_last_login($user->id);
                
                // Log activity
                $this->_log_activity($user->id, 'login', 'users', $user->id, 'User ' . $user->username . ' berhasil login');
                
                // Success message
                $this->session->set_flashdata('success', 'Selamat datang, ' . $user->nama_lengkap . '!');
                
                // Redirect berdasarkan role
                $this->_redirect_by_role();
            }
        }
        
        // Load login view
        $data['title'] = 'Login - SIGAJI';
        $this->load->view('auth/login', $data);
    }
    
    /**
     * Logout
     */
    public function logout() {
        
        $user_id = $this->session->userdata('user_id');
        $username = $this->session->userdata('username');
        
        // Log activity sebelum destroy session
        if ($user_id) {
            $this->_log_activity($user_id, 'logout', 'users', $user_id, 'User ' . $username . ' logout dari sistem');
        }
        
        // Hapus remember me cookie
        $this->_delete_remember_me();
        
        // Set flashdata SEBELUM destroy session (penting!)
        $this->session->set_flashdata('success', 'Anda berhasil logout.');
        
        // Destroy session
        $this->session->sess_destroy();
        
        redirect('authentication/login');
    }
    
    /**
     * Check jika ada remember me cookie
     */
    public function check_remember_me() {
        
        if (!$this->session->userdata('logged_in')) {
            
            $cookie_user = $this->input->cookie('remember_user');
            $cookie_token = $this->input->cookie('remember_token');
            
            if ($cookie_user && $cookie_token) {
                
                $user = $this->Auth_model->check_remember_token($cookie_user, $cookie_token);
                
                if ($user && $user->is_active == 1) {
                    
                    // Auto login
                    $session_data = array(
                        'user_id'       => $user->id,
                        'username'      => $user->username,
                        'nama_lengkap'  => $user->nama_lengkap,
                        'email'         => $user->email,
                        'role'          => $user->role,
                        'foto'          => $user->foto ?? 'default.png',
                        'logged_in'     => TRUE,
                        'login_time'    => date('Y-m-d H:i:s')
                    );
                    
                    $this->session->set_userdata($session_data);
                    
                    // Update last login
                    $this->Auth_model->update_last_login($user->id);
                    
                    // Log activity
                    $this->_log_activity($user->id, 'auto_login', 'users', $user->id, 'User ' . $user->username . ' auto login via remember me');
                    
                    $this->_redirect_by_role();
                }
            }
        }
    }
    
    /**
     * Redirect berdasarkan role
     */
    private function _redirect_by_role() {
        $role = $this->session->userdata('role');
        
        switch ($role) {
            case 'super_admin':
                redirect('dashboard');
                break;
            case 'admin':
                redirect('dashboard');
                break;
            default:
                redirect('authentication/login');
                break;
        }
    }
    
    /**
     * Set remember me cookie
     */
    private function _set_remember_me($user_id, $username) {
        
        $token = bin2hex(random_bytes(32));
        $expired = time() + (86400 * 30); // 30 hari
        
        // Save token to database (optional - untuk keamanan lebih)
        $this->Auth_model->save_remember_token($user_id, $token, $expired);
        
        // Set cookie
        $cookie_user = array(
            'name'   => 'remember_user',
            'value'  => $username,
            'expire' => 86400 * 30,
            'secure' => FALSE,
            'httponly' => TRUE
        );
        
        $cookie_token = array(
            'name'   => 'remember_token',
            'value'  => $token,
            'expire' => 86400 * 30,
            'secure' => FALSE,
            'httponly' => TRUE
        );
        
        $this->input->set_cookie($cookie_user);
        $this->input->set_cookie($cookie_token);
    }
    
    /**
     * Delete remember me cookie
     */
    private function _delete_remember_me() {
        delete_cookie('remember_user');
        delete_cookie('remember_token');
    }
    
    /**
     * Log activity
     */
    private function _log_activity($user_id, $action, $table_name = null, $record_id = null, $description = null) {
        
        // Check if activity_log table exists
        if (!$this->db->table_exists('activity_log')) {
            return;
        }
        
        $data = array(
            'user_id'     => $user_id,
            'action'      => $action,
            'table_name'  => $table_name,
            'record_id'   => $record_id,
            'description' => $description,
            'ip_address'  => $this->input->ip_address(),
            'user_agent'  => $this->agent->agent_string(),
            'created_at'  => date('Y-m-d H:i:s')
        );
        
        $this->Auth_model->log_activity($data);
    }
    
    /**
     * Cek akses berdasarkan role (Helper function untuk controller lain)
     */
    public function check_role_access($allowed_roles = array()) {
        
        if (!$this->session->userdata('logged_in')) {
            redirect('authentication/login');
        }
        
        $user_role = $this->session->userdata('role');
        
        if (!in_array($user_role, $allowed_roles)) {
            $this->session->set_flashdata('error', 'Anda tidak memiliki akses ke halaman ini!');
            redirect('dashboard');
        }
    }
    
    /**
     * Forbidden page (403)
     */
    public function forbidden() {
        $data['title'] = '403 - Access Forbidden';
        $this->load->view('errors/custom/error_403', $data);
    }
}