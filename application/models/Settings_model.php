<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * ============================================
 * Settings_model - Model untuk manajemen settings
 * ============================================
 * 
 * Struktur tabel settings:
 * - id (int, PK, Auto Increment)
 * - setting_key (varchar 50, UNIQUE)
 * - setting_value (text)
 * - setting_type (enum: text, number, boolean, json)
 * - description (text)
 * - updated_by (int, FK -> users.id)
 * - updated_at (timestamp, auto update)
 * 
 * File: application/models/Settings_model.php
 */
class Settings_model extends CI_Model {
    
    protected $table = 'settings';
    
    // Cache untuk menyimpan settings yang sudah diambil
    protected $cache = [];
    
    public function __construct() {
        parent::__construct();
    }
    
    // =========================================
    // CRUD METHODS (NEW)
    // =========================================
    
    /**
     * Get single setting value by key (dengan type casting)
     * 
     * @param string $key Setting key
     * @param mixed $default Default value jika tidak ditemukan
     * @return mixed
     */
    public function get($key, $default = null) {
        // Cek cache dulu
        if (isset($this->cache[$key])) {
            return $this->cache[$key];
        }
        
        $result = $this->db->select('setting_value, setting_type')
                          ->where('setting_key', $key)
                          ->get($this->table)
                          ->row();
        
        if (!$result) {
            return $default;
        }
        
        // Type casting
        $value = $this->cast_value($result->setting_value, $result->setting_type);
        
        // Simpan ke cache
        $this->cache[$key] = $value;
        
        return $value;
    }
    
    /**
     * Get setting tanpa type casting (raw value)
     * 
     * @param string $key
     * @param mixed $default
     * @return string|null
     */
    public function get_raw($key, $default = null) {
        $result = $this->db->select('setting_value')
                          ->where('setting_key', $key)
                          ->get($this->table)
                          ->row();
        
        return $result ? $result->setting_value : $default;
    }
    
    /**
     * Get full setting record by key
     * 
     * @param string $key
     * @return object|null
     */
    public function get_by_key($key) {
        return $this->db->where('setting_key', $key)
                       ->get($this->table)
                       ->row();
    }
    
    /**
     * Get all settings
     * 
     * @return array
     */
    public function get_all() {
        return $this->db->order_by('setting_key', 'ASC')
                       ->get($this->table)
                       ->result();
    }
    
    /**
     * Get settings sebagai key-value array
     * 
     * @param string|null $prefix Filter berdasarkan prefix key (contoh: 'wa_', 'company_')
     * @param bool $typed Apakah nilai di-cast sesuai tipe
     * @return array
     */
    public function get_as_array($prefix = null, $typed = true) {
        if ($prefix) {
            $this->db->like('setting_key', $prefix, 'after');
        }
        
        $settings = $this->db->get($this->table)->result();
        $result = [];
        
        foreach ($settings as $s) {
            $result[$s->setting_key] = $typed 
                ? $this->cast_value($s->setting_value, $s->setting_type) 
                : $s->setting_value;
        }
        
        return $result;
    }
    
    /**
     * Get multiple settings by keys
     * 
     * @param array $keys Array of setting keys
     * @return array Key-value array
     */
    public function get_multiple($keys) {
        if (empty($keys)) {
            return [];
        }
        
        $settings = $this->db->where_in('setting_key', $keys)
                            ->get($this->table)
                            ->result();
        
        $result = [];
        foreach ($settings as $s) {
            $result[$s->setting_key] = $this->cast_value($s->setting_value, $s->setting_type);
        }
        
        return $result;
    }
    
    /**
     * Set/Update setting value
     * 
     * @param string $key
     * @param mixed $value
     * @param string|null $type Tipe data (text, number, boolean, json). Null = auto detect atau preserve existing
     * @param string|null $description
     * @return bool
     */
    public function set($key, $value, $type = null, $description = null) {
        // Cek apakah key sudah ada
        $existing = $this->db->select('setting_type')
                            ->where('setting_key', $key)
                            ->get($this->table)
                            ->row();
        
        // Tentukan type
        if ($type === null) {
            if ($existing) {
                // Preserve existing type
                $type = $existing->setting_type;
            } else {
                // Auto detect type
                $type = $this->detect_type($value);
            }
        }
        
        // Convert value untuk storage
        $store_value = $this->prepare_value($value, $type);
        
        $data = [
            'setting_value' => $store_value,
            'setting_type' => $type,
            'updated_at' => date('Y-m-d H:i:s'),
            'updated_by' => $this->session->userdata('user_id') ?: null
        ];
        
        if ($description !== null) {
            $data['description'] = $description;
        }
        
        // Clear cache
        unset($this->cache[$key]);
        
        if ($existing) {
            return $this->db->where('setting_key', $key)->update($this->table, $data);
        } else {
            $data['setting_key'] = $key;
            return $this->db->insert($this->table, $data);
        }
    }
    
    /**
     * Update multiple settings sekaligus
     * 
     * @param array $settings Array ['key' => 'value', ...]
     * @return bool
     */
    public function set_multiple($settings) {
        if (empty($settings)) {
            return false;
        }
        
        $this->db->trans_start();
        
        foreach ($settings as $key => $value) {
            $this->set($key, $value);
        }
        
        $this->db->trans_complete();
        
        return $this->db->trans_status();
    }
    
    /**
     * Delete setting by key
     * 
     * @param string $key
     * @return bool
     */
    public function delete($key) {
        unset($this->cache[$key]);
        return $this->db->where('setting_key', $key)->delete($this->table);
    }
    
    /**
     * Check apakah setting key exists
     * 
     * @param string $key
     * @return bool
     */
    public function exists($key) {
        return $this->db->where('setting_key', $key)
                       ->count_all_results($this->table) > 0;
    }
    
    // =========================================
    // BACKWARD COMPATIBLE METHODS (ALIAS)
    // =========================================
    
    /**
     * Alias untuk get() - backward compatible
     * @deprecated Use get() instead
     */
    public function get_setting($key, $default = null) {
        return $this->get_raw($key, $default);
    }
    
    /**
     * Alias untuk get() dengan type casting - backward compatible
     * @deprecated Use get() instead
     */
    public function get_setting_typed($key, $default = null) {
        return $this->get($key, $default);
    }
    
    /**
     * Alias untuk set() - backward compatible
     * @deprecated Use set() instead
     */
    public function set_setting($key, $value, $type = 'text', $description = null) {
        return $this->set($key, $value, $type, $description);
    }
    
    /**
     * Alias untuk set() dengan user_id - backward compatible
     * @deprecated Use set() instead
     */
    public function update_setting($key, $value, $user_id = null) {
        if ($user_id) {
            // Temporarily set user_id in session if provided
            $current_user = $this->session->userdata('user_id');
            $this->session->set_userdata('user_id', $user_id);
            $result = $this->set($key, $value);
            $this->session->set_userdata('user_id', $current_user);
            return $result;
        }
        return $this->set($key, $value);
    }
    
    /**
     * Alias untuk get_all() - backward compatible
     * @deprecated Use get_all() instead
     */
    public function get_all_settings() {
        return $this->get_all();
    }
    
    /**
     * Alias untuk get_as_array() - backward compatible
     * @deprecated Use get_as_array() instead
     */
    public function get_settings_array($prefix = null) {
        return $this->get_as_array($prefix, false);
    }
    
    /**
     * Alias untuk get_multiple() - backward compatible
     * @deprecated Use get_multiple() instead
     */
    public function get_settings_by_keys($keys) {
        return $this->get_multiple($keys);
    }
    
    /**
     * Alias untuk delete() - backward compatible
     * @deprecated Use delete() instead
     */
    public function delete_setting($key) {
        return $this->delete($key);
    }
    
    /**
     * Alias untuk exists() - backward compatible
     * @deprecated Use exists() instead
     */
    public function setting_exists($key) {
        return $this->exists($key);
    }
    
    // =========================================
    // HELPER FUNCTIONS
    // =========================================
    
    /**
     * Cast value sesuai setting_type
     * 
     * @param mixed $value
     * @param string $type
     * @return mixed
     */
    protected function cast_value($value, $type) {
        switch ($type) {
            case 'number':
                // Cek apakah integer atau float
                if (strpos($value, '.') !== false) {
                    return (float) $value;
                }
                return (int) $value;
                
            case 'boolean':
                return ($value === '1' || $value === 'true' || $value === true || $value === 1);
                
            case 'json':
                $decoded = json_decode($value, true);
                return ($decoded !== null) ? $decoded : [];
                
            case 'text':
            default:
                return $value;
        }
    }
    
    /**
     * Prepare value untuk disimpan ke database
     * 
     * @param mixed $value
     * @param string $type
     * @return string
     */
    protected function prepare_value($value, $type) {
        switch ($type) {
            case 'boolean':
                return ($value === true || $value === '1' || $value === 1 || $value === 'true') ? '1' : '0';
                
            case 'json':
                return is_array($value) || is_object($value) ? json_encode($value) : $value;
                
            case 'number':
            case 'text':
            default:
                return (string) $value;
        }
    }
    
    /**
     * Auto detect tipe data
     * 
     * @param mixed $value
     * @return string
     */
    protected function detect_type($value) {
        if (is_bool($value)) {
            return 'boolean';
        }
        if (is_array($value) || is_object($value)) {
            return 'json';
        }
        if (is_numeric($value)) {
            return 'number';
        }
        return 'text';
    }
    
    /**
     * Clear cache
     * 
     * @param string|null $key Specific key, null untuk clear semua
     * @return void
     */
    public function clear_cache($key = null) {
        if ($key === null) {
            $this->cache = [];
        } else {
            unset($this->cache[$key]);
        }
    }
    
    // =========================================
    // GROUPED SETTINGS
    // =========================================
    
    /**
     * Get Company Info
     * 
     * @return object
     */
    public function get_company_info() {
        $settings = $this->get_as_array('company_');
        
        return (object) [
            'name'         => $settings['company_name'] ?? 'Nasi Cokot',
            'company_name' => $settings['company_name'] ?? 'Nasi Cokot',
            'address'      => $settings['company_address'] ?? '',
            'phone'        => $settings['company_phone'] ?? '',
            'email'        => $settings['company_email'] ?? '',
            'logo'         => $settings['company_logo'] ?? 'logo.png'
        ];
    }
    
    /**
     * Get Payroll Settings (lengkap 8 setting)
     * 
     * @return object
     */
    public function get_payroll_settings() {
        $keys = [
            'hari_kerja_per_bulan',
            'libur_wajib_per_bulan',
            'tanggal_gajian',
            'jatah_libur_per_bulan',
            'uang_bersih_alat_per_lapak',
            'bonus_tidak_libur_per_hari',
            'potongan_libur_per_hari',
            'max_karyawan_per_lapak'
        ];
        
        $settings = $this->get_multiple($keys);
        
        return (object) [
            'hari_kerja_per_bulan'       => (int) ($settings['hari_kerja_per_bulan'] ?? 30),
            'libur_wajib_per_bulan'      => (int) ($settings['libur_wajib_per_bulan'] ?? 2),
            'tanggal_gajian'             => (int) ($settings['tanggal_gajian'] ?? 25),
            'jatah_libur_per_bulan'      => (int) ($settings['jatah_libur_per_bulan'] ?? 2),
            'uang_bersih_alat_per_lapak' => (float) ($settings['uang_bersih_alat_per_lapak'] ?? 40000),
            'bonus_tidak_libur_per_hari' => (float) ($settings['bonus_tidak_libur_per_hari'] ?? 25000),
            'potongan_libur_per_hari'    => (float) ($settings['potongan_libur_per_hari'] ?? 25000),
            'max_karyawan_per_lapak'     => (int) ($settings['max_karyawan_per_lapak'] ?? 2)
        ];
    }
    
    /**
     * Get WhatsApp Settings
     * 
     * @return object
     */
    public function get_whatsapp_settings() {
        $settings = $this->get_as_array('wa_', false);
        
        return (object) [
            'enabled'       => ($settings['wa_enabled'] ?? '0') == '1',
            'api_url'       => $settings['wa_api_url'] ?? '',
            'api_token'     => $settings['wa_api_token'] ?? '',
            'sender_number' => $settings['wa_sender_number'] ?? ''
        ];
    }
    
    // =========================================
    // SHORTCUT METHODS
    // =========================================
    
    /**
     * Get nama perusahaan
     * @return string
     */
    public function get_company_name() {
        return $this->get('company_name', 'Nasi Cokot');
    }
    
    /**
     * Get tanggal gajian
     * @return int
     */
    public function get_tanggal_gajian() {
        return (int) $this->get('tanggal_gajian', 25);
    }
    
    /**
     * Get jatah libur per bulan
     * @return int
     */
    public function get_jatah_libur() {
        return (int) $this->get('jatah_libur_per_bulan', 2);
    }
    
    /**
     * Get bonus tidak libur per hari
     * @return float
     */
    public function get_bonus_tidak_libur() {
        return (float) $this->get('bonus_tidak_libur_per_hari', 25000);
    }
    
    /**
     * Get potongan libur per hari
     * @return float
     */
    public function get_potongan_libur() {
        return (float) $this->get('potongan_libur_per_hari', 25000);
    }
    
    /**
     * Get uang bersih alat per lapak
     * @return float
     */
    public function get_uang_bersih_alat() {
        return (float) $this->get('uang_bersih_alat_per_lapak', 40000);
    }
    
    /**
     * Get max karyawan per lapak
     * @return int
     */
    public function get_max_karyawan_per_lapak() {
        return (int) $this->get('max_karyawan_per_lapak', 2);
    }
    
    /**
     * Check apakah WhatsApp enabled
     * @return bool
     */
    public function is_whatsapp_enabled() {
        return (bool) $this->get('wa_enabled', false);
    }
}