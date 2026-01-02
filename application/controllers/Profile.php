<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Profile Controller - Kelola Profil User yang Sedang Login
 */
class Profile extends CI_Controller {
    
    public function __construct() {
        parent::__construct();
        
        // Load helper
        $this->load->helper('payroll');
        
        // Check login
        check_login();
        
        // Load model
        $this->load->model('Auth_model');
    }
    
    /**
     * Index - Tampilkan & Edit Profil
     */
    public function index() {
        
        // Get current user
        $user = $this->Auth_model->get_user_by_id(user_id());
        
        if (!$user) {
            $this->session->set_flashdata('error', 'Data user tidak ditemukan');
            redirect('dashboard');
        }
        
        if ($this->input->post()) {
            
            // Validasi Form
            $this->form_validation->set_rules('username', 'Username', 'required|min_length[4]|max_length[50]|alpha_numeric|callback_check_username_exists[' . user_id() . ']');
            $this->form_validation->set_rules('nama_lengkap', 'Nama Lengkap', 'required|max_length[100]');
            $this->form_validation->set_rules('email', 'Email', 'required|valid_email|callback_check_email_exists[' . user_id() . ']');
            $this->form_validation->set_rules('no_hp', 'No HP', 'required|numeric|min_length[10]|max_length[15]');
            
            // Password optional (hanya jika diisi)
            if ($this->input->post('password')) {
                $this->form_validation->set_rules('password', 'Password Baru', 'min_length[6]');
                $this->form_validation->set_rules('confirm_password', 'Konfirmasi Password', 'matches[password]');
                $this->form_validation->set_rules('current_password', 'Password Lama', 'required|callback_check_current_password');
            }
            
            if ($this->form_validation->run() == FALSE) {
                $this->session->set_flashdata('error', validation_errors());
            } else {
                
                // Prepare data
                $data = [
                    'username' => $this->input->post('username', TRUE),
                    'nama_lengkap' => $this->input->post('nama_lengkap', TRUE),
                    'email' => $this->input->post('email', TRUE),
                    'no_hp' => $this->input->post('no_hp', TRUE)
                ];
                
                // Update password jika diisi
                if ($this->input->post('password')) {
                    $data['password'] = $this->input->post('password', TRUE);
                }
                
                // Upload foto (optional)
                if (!empty($_FILES['foto']['name'])) {
                    $upload = do_upload('foto', './uploads/users/', 'jpg|jpeg|png', 2048);
                    if ($upload) {
                        // Delete old foto
                        if ($user->foto && $user->foto != 'default.png') {
                            delete_file('./uploads/users/' . $user->foto);
                        }
                        $data['foto'] = $upload;
                    } else {
                        $this->session->set_flashdata('error', 'Gagal upload foto. ' . $this->upload->display_errors('', ''));
                    }
                }
                
                // Update data
                if ($this->Auth_model->update_user(user_id(), $data)) {
                    
                    // Update session data
                    $this->session->set_userdata([
                        'username' => $data['username'],
                        'nama_lengkap' => $data['nama_lengkap'],
                        'email' => $data['email']
                    ]);
                    
                    if (isset($data['foto'])) {
                        $this->session->set_userdata('foto', $data['foto']);
                    }
                    
                    // Log activity
                    log_activity('update', 'profile', user_id(), 'Mengubah profil sendiri');
                    
                    $this->session->set_flashdata('success', 'Profil berhasil diupdate!');
                    redirect('profile');
                } else {
                    $this->session->set_flashdata('error', 'Gagal mengupdate profil');
                }
            }
        }
        
        $data['user'] = $user;
        $data['title'] = 'Edit Profil';
        $data['page_title'] = 'Edit Profil Saya';
        $data['breadcrumb'] = ['Dashboard', 'Edit Profil'];
        
        // PENTING: Load view dengan template lengkap
        $this->load->view('templates/header', $data);
        $this->load->view('templates/sidebar', $data);
        $this->load->view('templates/topbar', $data);
        $this->load->view('dashboard/profile', $data);
        $this->load->view('templates/footer');
    }
    
    /**
     * Custom Validation - Check Username Exists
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
     */
    public function check_email_exists($email, $id) {
        if ($this->Auth_model->email_exists($email, $id)) {
            $this->form_validation->set_message('check_email_exists', 'Email sudah terdaftar');
            return FALSE;
        }
        return TRUE;
    }
    
    /**
     * Custom Validation - Check Current Password
     */
    public function check_current_password($password) {
        $user = $this->Auth_model->get_user_by_id(user_id());
        
        if (!password_verify($password, $user->password)) {
            $this->form_validation->set_message('check_current_password', 'Password lama tidak sesuai');
            return FALSE;
        }
        return TRUE;
    }
}