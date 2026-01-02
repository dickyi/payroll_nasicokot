<?php
// ============================================
// FILE: application/controllers/Settings.php
// Controller untuk Pengaturan Sistem Payroll
// ============================================

defined('BASEPATH') OR exit('No direct script access allowed');

class Settings extends Auth_Controller {
    
    public function __construct() {
        parent::__construct();
        // Hanya super_admin yang bisa akses
        $this->check_role(['super_admin']);
        $this->load->model('Settings_model');
    }
    
    /**
     * Index - Halaman Pengaturan Umum
     */
    public function index() {
        
        // Get all settings sebagai array key-value
        $settings_array = $this->Settings_model->get_as_array();
        
        // Assign ke view
        $this->data['settings'] = $settings_array;
        
        // Handle form submission
        if ($this->input->post()) {
            
            // Validation rules
            $this->form_validation->set_rules('company_name', 'Nama Perusahaan', 'required');
            $this->form_validation->set_rules('company_phone', 'Telepon', 'required');
            $this->form_validation->set_rules('company_email', 'Email', 'required|valid_email');
            $this->form_validation->set_rules('hari_kerja_per_bulan', 'Hari Kerja per Bulan', 'required|numeric|greater_than[0]');
            $this->form_validation->set_rules('libur_wajib_per_bulan', 'Libur Wajib per Bulan', 'required|numeric');
            $this->form_validation->set_rules('tanggal_gajian', 'Tanggal Gajian', 'required|numeric|greater_than[0]|less_than[32]');
            $this->form_validation->set_rules('jatah_libur_per_bulan', 'Jatah Libur per Bulan', 'required|numeric');
            $this->form_validation->set_rules('uang_bersih_alat_per_lapak', 'Uang Bersih Alat per Lapak', 'required|numeric');
            $this->form_validation->set_rules('bonus_tidak_libur_per_hari', 'Bonus Tidak Libur', 'required|numeric');
            $this->form_validation->set_rules('potongan_libur_per_hari', 'Potongan Libur', 'required|numeric');
            $this->form_validation->set_rules('max_karyawan_per_lapak', 'Max Karyawan per Lapak', 'required|numeric|greater_than[0]');
            
            if ($this->form_validation->run() == FALSE) {
                $this->session->set_flashdata('error', validation_errors('<div class="alert alert-danger">', '</div>'));
            } else {
                
                // Prepare data untuk update
                $settings_to_update = [
                    // Company Info
                    'company_name'              => $this->input->post('company_name', TRUE),
                    'company_address'           => $this->input->post('company_address', TRUE),
                    'company_phone'             => $this->input->post('company_phone', TRUE),
                    'company_email'             => $this->input->post('company_email', TRUE),
                    
                    // Payroll Settings
                    'hari_kerja_per_bulan'      => $this->input->post('hari_kerja_per_bulan', TRUE),
                    'libur_wajib_per_bulan'     => $this->input->post('libur_wajib_per_bulan', TRUE),
                    'tanggal_gajian'            => $this->input->post('tanggal_gajian', TRUE),
                    'jatah_libur_per_bulan'     => $this->input->post('jatah_libur_per_bulan', TRUE),
                    'uang_bersih_alat_per_lapak'=> $this->input->post('uang_bersih_alat_per_lapak', TRUE),
                    'bonus_tidak_libur_per_hari'=> $this->input->post('bonus_tidak_libur_per_hari', TRUE),
                    'potongan_libur_per_hari'   => $this->input->post('potongan_libur_per_hari', TRUE),
                    'max_karyawan_per_lapak'    => $this->input->post('max_karyawan_per_lapak', TRUE)
                ];
                
                // Upload logo jika ada
                if (!empty($_FILES['company_logo']['name'])) {
                    
                    $upload_path = FCPATH . 'uploads/company/';
                    
                    // Buat folder jika belum ada
                    if (!is_dir($upload_path)) {
                        mkdir($upload_path, 0777, true);
                    }
                    
                    @chmod($upload_path, 0777);
                    
                    $config = [
                        'upload_path'      => $upload_path,
                        'allowed_types'    => 'jpg|jpeg|png',
                        'max_size'         => 2048,
                        'file_name'        => 'logo_' . time(),
                        'encrypt_name'     => FALSE,
                        'file_ext_tolower' => TRUE,
                        'remove_spaces'    => TRUE
                    ];
                    
                    $this->load->library('upload', $config);
                    $this->upload->initialize($config);
                    
                    if ($this->upload->do_upload('company_logo')) {
                        
                        $upload_data = $this->upload->data();
                        
                        // Hapus logo lama
                        $old_logo = $this->Settings_model->get('company_logo');
                        if ($old_logo && $old_logo != 'logo.png') {
                            $old_file = $upload_path . $old_logo;
                            if (file_exists($old_file)) {
                                @unlink($old_file);
                            }
                        }
                        
                        $settings_to_update['company_logo'] = $upload_data['file_name'];
                        
                    } else {
                        $error = $this->upload->display_errors('', '');
                        $this->session->set_flashdata('error', '<div class="alert alert-danger">Upload logo gagal: ' . $error . '</div>');
                        redirect('settings');
                        return;
                    }
                }
                
                // Update semua settings menggunakan bulk update
                if ($this->Settings_model->set_multiple($settings_to_update)) {
                    log_activity('update', 'settings', null, 'Mengubah pengaturan sistem');
                    $this->session->set_flashdata('success', '<div class="alert alert-success">Pengaturan berhasil disimpan!</div>');
                } else {
                    $this->session->set_flashdata('error', '<div class="alert alert-danger">Gagal menyimpan pengaturan</div>');
                }
                
                redirect('settings');
            }
        }
        
        $this->data['title'] = 'Pengaturan Sistem';
        $this->data['page_title'] = 'Pengaturan Sistem';
        $this->data['breadcrumb'] = ['Sistem', 'Pengaturan'];
        
        $this->load->view('templates/header', $this->data);
        $this->load->view('settings/index', $this->data);
        $this->load->view('templates/footer', $this->data);
    }
    
    /**
     * Payroll Settings - Halaman khusus pengaturan penggajian
     */
    public function payroll() {
        
        // Get payroll settings
        $this->data['payroll'] = $this->Settings_model->get_payroll_settings();
        
        // Handle form submission
        if ($this->input->post()) {
            
            $this->form_validation->set_rules('hari_kerja_per_bulan', 'Hari Kerja per Bulan', 'required|numeric|greater_than[0]');
            $this->form_validation->set_rules('libur_wajib_per_bulan', 'Libur Wajib per Bulan', 'required|numeric');
            $this->form_validation->set_rules('tanggal_gajian', 'Tanggal Gajian', 'required|numeric|greater_than[0]|less_than[32]');
            $this->form_validation->set_rules('jatah_libur_per_bulan', 'Jatah Libur per Bulan', 'required|numeric');
            $this->form_validation->set_rules('uang_bersih_alat_per_lapak', 'Uang Bersih Alat per Lapak', 'required|numeric');
            $this->form_validation->set_rules('bonus_tidak_libur_per_hari', 'Bonus Tidak Libur', 'required|numeric');
            $this->form_validation->set_rules('potongan_libur_per_hari', 'Potongan Libur', 'required|numeric');
            $this->form_validation->set_rules('max_karyawan_per_lapak', 'Max Karyawan per Lapak', 'required|numeric|greater_than[0]');
            
            if ($this->form_validation->run() == FALSE) {
                $this->session->set_flashdata('error', validation_errors('<div class="alert alert-danger">', '</div>'));
            } else {
                
                $settings_to_update = [
                    'hari_kerja_per_bulan'      => $this->input->post('hari_kerja_per_bulan', TRUE),
                    'libur_wajib_per_bulan'     => $this->input->post('libur_wajib_per_bulan', TRUE),
                    'tanggal_gajian'            => $this->input->post('tanggal_gajian', TRUE),
                    'jatah_libur_per_bulan'     => $this->input->post('jatah_libur_per_bulan', TRUE),
                    'uang_bersih_alat_per_lapak'=> $this->input->post('uang_bersih_alat_per_lapak', TRUE),
                    'bonus_tidak_libur_per_hari'=> $this->input->post('bonus_tidak_libur_per_hari', TRUE),
                    'potongan_libur_per_hari'   => $this->input->post('potongan_libur_per_hari', TRUE),
                    'max_karyawan_per_lapak'    => $this->input->post('max_karyawan_per_lapak', TRUE)
                ];
                
                if ($this->Settings_model->set_multiple($settings_to_update)) {
                    log_activity('update', 'settings', null, 'Mengubah pengaturan payroll');
                    $this->session->set_flashdata('success', '<div class="alert alert-success">Pengaturan payroll berhasil disimpan!</div>');
                } else {
                    $this->session->set_flashdata('error', '<div class="alert alert-danger">Gagal menyimpan pengaturan</div>');
                }
                
                redirect('settings/payroll');
            }
        }
        
        $this->data['title'] = 'Pengaturan Payroll';
        $this->data['page_title'] = 'Pengaturan Payroll';
        $this->data['breadcrumb'] = ['Sistem', 'Pengaturan', 'Payroll'];
        
        $this->load->view('templates/header', $this->data);
        $this->load->view('settings/payroll', $this->data);
        $this->load->view('templates/footer', $this->data);
    }
    
    /**
     * WhatsApp Settings
     */
    public function whatsapp() {
        
        // Get WhatsApp settings
        $this->data['wa_settings'] = $this->Settings_model->get_whatsapp_settings();
        
        // Get raw values untuk form
        $this->data['settings'] = $this->Settings_model->get_multiple([
            'wa_api_url',
            'wa_api_token',
            'wa_enabled',
            'wa_sender_number'
        ]);
        
        if ($this->input->post()) {
            
            $this->form_validation->set_rules('wa_api_url', 'API URL', 'required');
            $this->form_validation->set_rules('wa_api_token', 'API Token', 'required');
            $this->form_validation->set_rules('wa_sender_number', 'Nomor Pengirim', 'required');
            
            if ($this->form_validation->run() == FALSE) {
                $this->session->set_flashdata('error', validation_errors('<div class="alert alert-danger">', '</div>'));
            } else {
                
                $settings_to_update = [
                    'wa_api_url'       => $this->input->post('wa_api_url', TRUE),
                    'wa_api_token'     => $this->input->post('wa_api_token', TRUE),
                    'wa_sender_number' => $this->input->post('wa_sender_number', TRUE),
                    'wa_enabled'       => $this->input->post('wa_enabled') ? '1' : '0'
                ];
                
                if ($this->Settings_model->set_multiple($settings_to_update)) {
                    log_activity('update', 'settings', null, 'Mengubah pengaturan WhatsApp');
                    $this->session->set_flashdata('success', '<div class="alert alert-success">Pengaturan WhatsApp berhasil disimpan!</div>');
                } else {
                    $this->session->set_flashdata('error', '<div class="alert alert-danger">Gagal menyimpan pengaturan</div>');
                }
                
                redirect('settings/whatsapp');
            }
        }
        
        $this->data['title'] = 'Pengaturan WhatsApp';
        $this->data['page_title'] = 'Pengaturan WhatsApp';
        $this->data['breadcrumb'] = ['Sistem', 'Pengaturan', 'WhatsApp'];
        
        $this->load->view('templates/header', $this->data);
        $this->load->view('settings/whatsapp', $this->data);
        $this->load->view('templates/footer', $this->data);
    }
    
    /**
     * Test WhatsApp Connection
     */
    public function test_whatsapp() {
        
        if (!$this->input->is_ajax_request()) {
            show_404();
        }
        
        $phone = $this->input->post('phone');
        
        if (!$phone) {
            echo json_encode([
                'success' => false,
                'message' => 'Nomor telepon tidak valid'
            ]);
            return;
        }
        
        // Get WhatsApp settings
        $wa = $this->Settings_model->get_whatsapp_settings();
        
        // Cek apakah WA enabled
        if (!$wa->enabled) {
            echo json_encode([
                'success' => false,
                'message' => 'WhatsApp API belum diaktifkan'
            ]);
            return;
        }
        
        // Format nomor (remove +, space, -, dll)
        $phone = preg_replace('/[^0-9]/', '', $phone);
        
        // Jika dimulai dengan 0, ganti dengan 62
        if (substr($phone, 0, 1) == '0') {
            $phone = '62' . substr($phone, 1);
        }
        
        // Prepare message
        $company = $this->Settings_model->get_company_name();
        $message = "✅ *Test WhatsApp API*\n\n";
        $message .= "Sistem Payroll {$company}\n\n";
        $message .= "Jika Anda menerima pesan ini, berarti konfigurasi WhatsApp API sudah benar.\n\n";
        $message .= "Terima kasih.";
        
        // Send via API
        $result = $this->_send_whatsapp($phone, $message, $wa);
        
        echo json_encode($result);
    }
    
    /**
     * Helper function untuk kirim WhatsApp
     * 
     * @param string $phone
     * @param string $message
     * @param object $wa_settings
     * @return array
     */
    private function _send_whatsapp($phone, $message, $wa_settings = null) {
        
        if ($wa_settings === null) {
            $wa_settings = $this->Settings_model->get_whatsapp_settings();
        }
        
        if (empty($wa_settings->api_url) || empty($wa_settings->api_token)) {
            return [
                'success' => false,
                'message' => 'Konfigurasi WhatsApp API belum lengkap'
            ];
        }
        
        $curl = curl_init();
        
        curl_setopt_array($curl, [
            CURLOPT_URL            => $wa_settings->api_url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING       => '',
            CURLOPT_MAXREDIRS      => 10,
            CURLOPT_TIMEOUT        => 30,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION   => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST  => 'POST',
            CURLOPT_POSTFIELDS     => [
                'target'  => $phone,
                'message' => $message
            ],
            CURLOPT_HTTPHEADER     => [
                'Authorization: ' . $wa_settings->api_token
            ],
        ]);
        
        $response = curl_exec($curl);
        $http_code = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        $curl_error = curl_error($curl);
        
        curl_close($curl);
        
        // Log untuk debugging
        log_message('debug', 'WhatsApp API Response: ' . $response);
        
        if ($curl_error) {
            return [
                'success' => false,
                'message' => 'CURL Error: ' . $curl_error
            ];
        }
        
        if ($http_code == 200) {
            $result = json_decode($response, true);
            
            if (isset($result['status']) && $result['status']) {
                return [
                    'success' => true,
                    'message' => 'WhatsApp berhasil dikirim ke ' . $phone
                ];
            } else {
                return [
                    'success' => false,
                    'message' => 'Gagal mengirim WhatsApp: ' . ($result['reason'] ?? $result['message'] ?? 'Unknown error')
                ];
            }
        } else {
            return [
                'success' => false,
                'message' => 'Gagal terhubung ke WhatsApp API (HTTP ' . $http_code . ')'
            ];
        }
    }
    
    /**
     * Backup Database
     */
    public function backup() {
        
        $this->load->dbutil();
        $this->load->helper('file');
        
        // Backup database
        $prefs = [
            'format'   => 'zip',
            'filename' => 'db_payroll_backup.sql'
        ];
        
        $backup = $this->dbutil->backup($prefs);
        
        // Simpan ke file
        $db_name = 'backup_' . date('Y-m-d_His') . '.zip';
        $save_path = FCPATH . 'backups/';
        
        if (!is_dir($save_path)) {
            mkdir($save_path, 0777, true);
        }
        
        write_file($save_path . $db_name, $backup);
        
        // Download
        $this->load->helper('download');
        force_download($db_name, $backup);
        
        log_activity('backup', 'database', null, 'Backup database: ' . $db_name);
    }
    
    /**
     * Clear Cache
     */
    public function clear_cache() {
        
        $this->load->helper('file');
        
        // Clear CI cache
        $cache_path = APPPATH . 'cache/';
        
        if (is_dir($cache_path)) {
            $files = get_filenames($cache_path);
            foreach ($files as $file) {
                if ($file != 'index.html' && $file != '.htaccess') {
                    @unlink($cache_path . $file);
                }
            }
        }
        
        // Clear model cache
        $this->Settings_model->clear_cache();
        
        log_activity('clear_cache', 'system', null, 'Membersihkan cache sistem');
        
        $this->session->set_flashdata('success', '<div class="alert alert-success">Cache berhasil dibersihkan!</div>');
        redirect('settings');
    }
    
    /**
     * API endpoint untuk get setting value (AJAX)
     */
    public function get_value() {
        
        if (!$this->input->is_ajax_request()) {
            show_404();
        }
        
        $key = $this->input->get('key');
        
        if (!$key) {
            echo json_encode([
                'success' => false,
                'message' => 'Key tidak diberikan'
            ]);
            return;
        }
        
        $value = $this->Settings_model->get($key);
        
        echo json_encode([
            'success' => true,
            'key'     => $key,
            'value'   => $value
        ]);
    }
    
    /**
     * API endpoint untuk update single setting (AJAX)
     */
    public function update_value() {
        
        if (!$this->input->is_ajax_request()) {
            show_404();
        }
        
        $key = $this->input->post('key');
        $value = $this->input->post('value');
        
        if (!$key) {
            echo json_encode([
                'success' => false,
                'message' => 'Key tidak diberikan'
            ]);
            return;
        }
        
        if ($this->Settings_model->set($key, $value)) {
            log_activity('update', 'settings', null, "Mengubah setting: {$key}");
            echo json_encode([
                'success' => true,
                'message' => 'Setting berhasil diupdate'
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'message' => 'Gagal mengupdate setting'
            ]);
        }
    }
}