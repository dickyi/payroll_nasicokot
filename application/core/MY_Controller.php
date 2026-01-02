<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * MY_Controller - Base Controller
 * Controller dasar tanpa pengecekan login
 */
class MY_Controller extends CI_Controller {
    
    public $data = array();
    
    public function __construct() {
        parent::__construct();
        
        // Load helpers & libraries yang sering dipakai
        $this->load->helper('payroll');
        $this->load->library('form_validation');
    }
    
    /**
     * JSON Response
     */
    protected function json_output($data) {
        $this->output
            ->set_content_type('application/json')
            ->set_output(json_encode($data));
    }
    
    /**
     * Upload Image Helper
     */
    protected function upload_image($field_name, $path = 'uploads/', $allowed_types = 'jpg|jpeg|png') {
        
        $config['upload_path']   = './' . $path;
        $config['allowed_types'] = $allowed_types;
        $config['max_size']      = 2048;
        $config['encrypt_name']  = TRUE;
        
        $this->load->library('upload', $config);
        
        if ($this->upload->do_upload($field_name)) {
            return $this->upload->data('file_name');
        }
        
        return false;
    }
    
    /**
     * Delete File Helper
     */
    protected function delete_file($filepath) {
        if (file_exists($filepath)) {
            return unlink($filepath);
        }
        return false;
    }
}


/**
 * Auth_Controller - Controller dengan Authentication
 * Semua controller yang butuh login harus extend dari sini
 */
class Auth_Controller extends MY_Controller {
    
    public function __construct() {
        parent::__construct();
        
        // Check login
        $this->check_user_login();
        
        // Load user data
        if ($this->session->userdata('logged_in')) {
            $this->load->model('Auth_model');
            $user_id = $this->session->userdata('user_id');
            $this->data['current_user'] = $this->Auth_model->get_user_data($user_id);
        }
    }
    
    /**
     * Check if user is logged in
     */
    private function check_user_login() {
        if (!$this->session->userdata('logged_in')) {
            $this->session->set_flashdata('error', 'Silakan login terlebih dahulu');
            redirect('authentication/login');
        }
    }
    
    /**
     * Check User Role
     * Usage: $this->check_role(['super_admin', 'admin']);
     */
    protected function check_role($allowed_roles = array()) {
        $user_role = $this->session->userdata('role');
        
        if (!in_array($user_role, $allowed_roles)) {
            $this->session->set_flashdata('error', 'Anda tidak memiliki akses ke halaman ini');
            redirect('dashboard');
        }
    }
}