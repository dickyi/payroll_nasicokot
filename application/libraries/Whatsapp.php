<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Whatsapp {
    
    protected $CI;
    private $api_url;
    private $api_token;
    
    public function __construct() {
        $this->CI =& get_instance();
        $this->CI->load->database();
        
        // Load settings
        $this->api_url = get_setting('wa_api_url');
        $this->api_token = get_setting('wa_api_token');
    }
    
    /**
     * Send WhatsApp Message
     * @param string $phone - Format: 62812345678
     * @param string $message - Text message
     * @param string $file_url - Optional file URL
     * @return array
     */
    public function send($phone, $message, $file_url = null) {
        
        // Cek apakah WhatsApp enabled
        if (get_setting('wa_enabled') != '1') {
            return array(
                'success' => false,
                'message' => 'WhatsApp belum diaktifkan'
            );
        }
        
        // Validasi token
        if (empty($this->api_token)) {
            return array(
                'success' => false,
                'message' => 'WhatsApp API Token belum diset'
            );
        }
        
        // Format nomor telepon
        $phone = $this->format_phone($phone);
        
        // Prepare data
        $data = array(
            'target' => $phone,
            'message' => $message
        );
        
        // Jika ada file
        if (!empty($file_url)) {
            $data['url'] = $file_url;
            $data['filename'] = basename($file_url);
        }
        
        // Send request
        $curl = curl_init();
        curl_setopt_array($curl, array(
            CURLOPT_URL => $this->api_url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_POSTFIELDS => json_encode($data),
            CURLOPT_HTTPHEADER => array(
                'Authorization: ' . $this->api_token,
                'Content-Type: application/json'
            ),
        ));
        
        $response = curl_exec($curl);
        $err = curl_error($curl);
        curl_close($curl);
        
        if ($err) {
            return array(
                'success' => false,
                'message' => 'cURL Error: ' . $err
            );
        }
        
        $result = json_decode($response, true);
        
        if (isset($result['status']) && $result['status'] == true) {
            return array(
                'success' => true,
                'message' => 'Pesan berhasil dikirim',
                'response' => $result
            );
        } else {
            return array(
                'success' => false,
                'message' => isset($result['reason']) ? $result['reason'] : 'Gagal mengirim pesan',
                'response' => $result
            );
        }
    }
    
    /**
     * Format Phone Number to International Format
     */
    private function format_phone($phone) {
        // Remove all non-numeric characters
        $phone = preg_replace('/[^0-9]/', '', $phone);
        
        // Remove leading 0
        if (substr($phone, 0, 1) == '0') {
            $phone = substr($phone, 1);
        }
        
        // Add country code if not exists
        if (substr($phone, 0, 2) != '62') {
            $phone = '62' . $phone;
        }
        
        return $phone;
    }
}
?>