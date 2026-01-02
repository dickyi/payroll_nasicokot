<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Auth_model extends CI_Model {
    
    private $table = 'users';
    
    /**
     * Check login credentials
     */
    public function check_login($username, $password) {
        
        $this->db->where('username', $username);
        $this->db->where('is_active', 1);
        $query = $this->db->get($this->table);
        
        if ($query->num_rows() == 1) {
            $user = $query->row();
            
            // Verify password
            if (password_verify($password, $user->password)) {
                return $user;
            }
        }
        
        return false;
    }
    
    /**
     * Get user by ID
     */
    public function get_user_by_id($id) {
        
        $this->db->select('users.*, creator.nama_lengkap as created_by_name');
        $this->db->from($this->table);
        $this->db->join('users as creator', 'creator.id = users.created_by', 'left');
        $this->db->where('users.id', $id);
        $query = $this->db->get();
        
        return $query->row();
    }
    
    /**
     * Get user by username
     */
    public function get_user_by_username($username) {
        
        $this->db->where('username', $username);
        $query = $this->db->get($this->table);
        
        return $query->row();
    }
    
    /**
     * Get user data untuk session
     */
    public function get_user_data($id) {
        
        $this->db->select('id, username, nama_lengkap, email, no_hp, role, foto, is_active');
        $this->db->where('id', $id);
        $query = $this->db->get($this->table);
        
        return $query->row();
    }
    
    /**
     * Update last login timestamp
     */
    public function update_last_login($id) {
        
        $data = array(
            'last_login' => date('Y-m-d H:i:s')
        );
        
        $this->db->where('id', $id);
        return $this->db->update($this->table, $data);
    }
    
    /**
     * Get all users
     */
    public function get_all_users($role = null) {
        
        $this->db->select('users.*, creator.nama_lengkap as created_by_name');
        $this->db->from($this->table);
        $this->db->join('users as creator', 'creator.id = users.created_by', 'left');
        
        if ($role) {
            $this->db->where('users.role', $role);
        }
        
        $this->db->order_by('users.created_at', 'DESC');
        $query = $this->db->get();
        
        return $query->result();
    }
    
    /**
     * Get active users
     */
    public function get_active_users($role = null) {
        
        $this->db->select('users.*, creator.nama_lengkap as created_by_name');
        $this->db->from($this->table);
        $this->db->join('users as creator', 'creator.id = users.created_by', 'left');
        $this->db->where('users.is_active', 1);
        
        if ($role) {
            $this->db->where('users.role', $role);
        }
        
        $this->db->order_by('users.nama_lengkap', 'ASC');
        $query = $this->db->get();
        
        return $query->result();
    }
    
    /**
     * Create new user (hanya super_admin yang bisa create)
     */
    public function create_user($data) {
        
        // Hash password
        if (isset($data['password'])) {
            $data['password'] = password_hash($data['password'], PASSWORD_BCRYPT);
        }
        
        // Set created_by dari session
        if (!isset($data['created_by'])) {
            $data['created_by'] = $this->session->userdata('user_id');
        }
        
        return $this->db->insert($this->table, $data);
    }
    
    /**
     * Update user
     */
    public function update_user($id, $data) {
        
        // Hash password jika ada perubahan
        if (isset($data['password']) && !empty($data['password'])) {
            $data['password'] = password_hash($data['password'], PASSWORD_BCRYPT);
        } else {
            unset($data['password']);
        }
        
        $this->db->where('id', $id);
        return $this->db->update($this->table, $data);
    }
    
    /**
     * Update profile
     */
    public function update_profile($id, $data) {
        
        // Tidak boleh update password lewat fungsi ini
        unset($data['password']);
        unset($data['role']);
        unset($data['is_active']);
        
        $this->db->where('id', $id);
        return $this->db->update($this->table, $data);
    }
    
    /**
     * Change password
     */
    public function change_password($id, $old_password, $new_password) {
        
        // Cek password lama
        $this->db->where('id', $id);
        $query = $this->db->get($this->table);
        
        if ($query->num_rows() == 1) {
            $user = $query->row();
            
            if (password_verify($old_password, $user->password)) {
                
                // Update password baru
                $data = array(
                    'password' => password_hash($new_password, PASSWORD_BCRYPT)
                );
                
                $this->db->where('id', $id);
                return $this->db->update($this->table, $data);
            }
        }
        
        return false;
    }
    
    /**
     * Update password (untuk admin reset password user)
     */
    public function update_password($id, $new_password) {
        
        $data = array(
            'password' => password_hash($new_password, PASSWORD_BCRYPT)
        );
        
        $this->db->where('id', $id);
        return $this->db->update($this->table, $data);
    }
    
    /**
     * Delete user (soft delete - set is_active = 0)
     */
    public function delete_user($id) {
        
        // Tidak bisa delete diri sendiri
        if ($id == $this->session->userdata('user_id')) {
            return false;
        }
        
        // Cek apakah user adalah super_admin terakhir
        $current_user = $this->get_user_by_id($id);
        if ($current_user->role == 'super_admin') {
            $super_admin_count = $this->count_users_by_role('super_admin');
            if ($super_admin_count <= 1) {
                return false; // Tidak boleh delete super_admin terakhir
            }
        }
        
        // Soft delete
        $data = array(
            'is_active' => 0
        );
        
        $this->db->where('id', $id);
        return $this->db->update($this->table, $data);
    }
    
    /**
     * Permanent delete user (hanya untuk development)
     */
    public function permanent_delete_user($id) {
        
        // Tidak bisa delete diri sendiri
        if ($id == $this->session->userdata('user_id')) {
            return false;
        }
        
        $this->db->where('id', $id);
        return $this->db->delete($this->table);
    }
    
    /**
     * Toggle user status (activate/deactivate)
     */
    public function toggle_status($id) {
        
        // Tidak bisa toggle status diri sendiri
        if ($id == $this->session->userdata('user_id')) {
            return false;
        }
        
        $user = $this->get_user_by_id($id);
        
        // Tidak boleh deactivate super_admin terakhir
        if ($user->role == 'super_admin' && $user->is_active == 1) {
            $active_super_admin = $this->db->where('role', 'super_admin')
                                          ->where('is_active', 1)
                                          ->count_all_results($this->table);
            if ($active_super_admin <= 1) {
                return false;
            }
        }
        
        $new_status = ($user->is_active == 1) ? 0 : 1;
        
        $data = array('is_active' => $new_status);
        $this->db->where('id', $id);
        return $this->db->update($this->table, $data);
    }
    
    /**
     * Activate user
     */
    public function activate_user($id) {
        
        $data = array(
            'is_active' => 1
        );
        
        $this->db->where('id', $id);
        return $this->db->update($this->table, $data);
    }
    
    /**
     * Deactivate user
     */
    public function deactivate_user($id) {
        
        // Tidak bisa deactivate diri sendiri
        if ($id == $this->session->userdata('user_id')) {
            return false;
        }
        
        $data = array(
            'is_active' => 0
        );
        
        $this->db->where('id', $id);
        return $this->db->update($this->table, $data);
    }
    
    /**
     * Check if username exists
     */
    public function check_username($username, $except_id = null) {
        
        $this->db->where('username', $username);
        
        if ($except_id) {
            $this->db->where('id !=', $except_id);
        }
        
        $query = $this->db->get($this->table);
        
        return $query->num_rows() > 0;
    }
    
    /**
     * Alias untuk check_username
     */
    public function username_exists($username, $except_id = null) {
        return $this->check_username($username, $except_id);
    }
    
    /**
     * Check if email exists
     */
    public function check_email($email, $except_id = null) {
        
        $this->db->where('email', $email);
        
        if ($except_id) {
            $this->db->where('id !=', $except_id);
        }
        
        $query = $this->db->get($this->table);
        
        return $query->num_rows() > 0;
    }
    
    /**
     * Alias untuk check_email
     */
    public function email_exists($email, $except_id = null) {
        return $this->check_email($email, $except_id);
    }
    
    /**
     * Count users by role
     */
    public function count_users_by_role($role = null, $active_only = true) {
        
        if ($role) {
            $this->db->where('role', $role);
        }
        
        if ($active_only) {
            $this->db->where('is_active', 1);
        }
        
        return $this->db->count_all_results($this->table);
    }
    
    /**
     * Count all users
     */
    public function count_all_users($active_only = true) {
        
        if ($active_only) {
            $this->db->where('is_active', 1);
        }
        
        return $this->db->count_all_results($this->table);
    }
    
    /**
     * Save remember me token
     */
    public function save_remember_token($user_id, $token, $expired) {
        
        // Opsional: Simpan token di tabel users atau buat tabel terpisah
        // Untuk contoh ini, kita simpan di session atau cookie saja
        // Jika ingin lebih aman, buat tabel `user_tokens`
        
        return true;
    }
    
    /**
     * Check remember me token
     */
    public function check_remember_token($username, $token) {
        
        // Cek token di database (jika disimpan)
        // Untuk sementara, cek langsung dari username
        
        $this->db->where('username', $username);
        $this->db->where('is_active', 1);
        $query = $this->db->get($this->table);
        
        if ($query->num_rows() == 1) {
            return $query->row();
        }
        
        return false;
    }
    
    /**
     * Log activity
     */
    public function log_activity($data) {
        
        return $this->db->insert('activity_logs', $data);
    }
    
    /**
     * Get activity logs
     */
    public function get_activity_logs($user_id = null, $limit = 50, $offset = 0) {
        
        $this->db->select('activity_logs.*, users.nama_lengkap, users.username, users.foto');
        $this->db->from('activity_logs');
        $this->db->join('users', 'users.id = activity_logs.user_id', 'left');
        
        if ($user_id) {
            $this->db->where('activity_logs.user_id', $user_id);
        }
        
        $this->db->order_by('activity_logs.created_at', 'DESC');
        $this->db->limit($limit, $offset);
        
        $query = $this->db->get();
        
        return $query->result();
    }
    
    /**
     * Get recent activity (untuk dashboard)
     */
    public function get_recent_activity($limit = 10) {
        
        $this->db->select('activity_logs.*, users.nama_lengkap, users.username');
        $this->db->from('activity_logs');
        $this->db->join('users', 'users.id = activity_logs.user_id', 'left');
        $this->db->order_by('activity_logs.created_at', 'DESC');
        $this->db->limit($limit);
        
        $query = $this->db->get();
        
        return $query->result();
    }
    
    /**
     * Count activity logs
     */
    public function count_activity_logs($user_id = null) {
        
        if ($user_id) {
            $this->db->where('user_id', $user_id);
        }
        
        return $this->db->count_all_results('activity_logs');
    }
    
    /**
     * Upload foto profile
     */
    public function upload_foto($id, $filename) {
        
        // Get old foto untuk hapus
        $user = $this->get_user_by_id($id);
        if ($user->foto && $user->foto != 'default.png') {
            $old_file = './uploads/users/' . $user->foto;
            if (file_exists($old_file)) {
                unlink($old_file);
            }
        }
        
        // Update foto baru
        $data = array(
            'foto' => $filename
        );
        
        $this->db->where('id', $id);
        return $this->db->update($this->table, $data);
    }
    
    /**
     * Delete foto profile
     */
    public function delete_foto($id) {
        
        $user = $this->get_user_by_id($id);
        if ($user->foto && $user->foto != 'default.png') {
            $file = './uploads/users/' . $user->foto;
            if (file_exists($file)) {
                unlink($file);
            }
        }
        
        $data = array(
            'foto' => 'default.png'
        );
        
        $this->db->where('id', $id);
        return $this->db->update($this->table, $data);
    }
    
    /**
     * Get users statistics
     */
    public function get_statistics() {
        
        $stats = array();
        
        // Total users
        $stats['total_users'] = $this->count_all_users(false);
        $stats['active_users'] = $this->count_all_users(true);
        $stats['inactive_users'] = $stats['total_users'] - $stats['active_users'];
        
        // By role
        $stats['super_admin_count'] = $this->count_users_by_role('super_admin');
        $stats['admin_count'] = $this->count_users_by_role('admin');
        
        // Recent logins (24 jam terakhir)
        $this->db->where('last_login >=', date('Y-m-d H:i:s', strtotime('-24 hours')));
        $stats['recent_logins'] = $this->db->count_all_results($this->table);
        
        return $stats;
    }
    
    /**
     * Check if user can be deleted
     */
    public function can_delete_user($id) {
        
        // Tidak bisa delete diri sendiri
        if ($id == $this->session->userdata('user_id')) {
            return array(
                'can_delete' => false,
                'reason' => 'Tidak dapat menghapus akun sendiri'
            );
        }
        
        $user = $this->get_user_by_id($id);
        
        // Cek apakah super_admin terakhir
        if ($user->role == 'super_admin') {
            $count = $this->count_users_by_role('super_admin');
            if ($count <= 1) {
                return array(
                    'can_delete' => false,
                    'reason' => 'Tidak dapat menghapus Super Admin terakhir'
                );
            }
        }
        
        return array(
            'can_delete' => true,
            'reason' => null
        );
    }
}