<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Email_sender {
    
    protected $CI;
    
    public function __construct() {
        $this->CI =& get_instance();
        $this->CI->load->library('email');
    }
    
    /**
     * Send Email with Attachment
     * @param string $to - Email penerima
     * @param string $subject - Subjek email
     * @param string $message - Isi email (HTML)
     * @param string $attachment - Path file attachment
     * @return array
     */
    public function send($to, $subject, $message, $attachment = null) {
        
        // Email config
        $config = array(
            'protocol' => 'smtp',
            'smtp_host' => get_setting('smtp_host'),
            'smtp_port' => get_setting('smtp_port'),
            'smtp_user' => get_setting('smtp_user'),
            'smtp_pass' => get_setting('smtp_password'),
            'smtp_crypto' => 'tls',
            'mailtype' => 'html',
            'charset' => 'utf-8',
            'newline' => "\r\n",
            'wordwrap' => TRUE
        );
        
        $this->CI->email->initialize($config);
        
        $this->CI->email->from(
            get_setting('smtp_user'), 
            get_setting('smtp_from_name')
        );
        $this->CI->email->to($to);
        $this->CI->email->subject($subject);
        $this->CI->email->message($message);
        
        // Attach file if exists
        if (!empty($attachment) && file_exists($attachment)) {
            $this->CI->email->attach($attachment);
        }
        
        // Send email
        if ($this->CI->email->send()) {
            return array(
                'success' => true,
                'message' => 'Email berhasil dikirim'
            );
        } else {
            return array(
                'success' => false,
                'message' => $this->CI->email->print_debugger()
            );
        }
    }
}
?>