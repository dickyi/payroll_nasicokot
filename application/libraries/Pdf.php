<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once APPPATH . 'third_party/tcpdf/tcpdf.php';

class Pdf extends TCPDF {
    
    function __construct() {
        parent::__construct();
    }
    
    // Header
    public function Header() {
        // Logo
        if (file_exists(FCPATH . 'assets/img/logo.png')) {
            $this->Image(FCPATH . 'assets/img/logo.png', 15, 10, 25, '', 'PNG');
        }
        
        // Company Info
        $this->SetFont('helvetica', 'B', 16);
        $this->SetY(12);
        $this->Cell(0, 0, get_setting('company_name'), 0, 1, 'C');
        
        $this->SetFont('helvetica', '', 9);
        $this->SetY(19);
        $this->Cell(0, 0, get_setting('company_address'), 0, 1, 'C');
        
        $this->SetY(24);
        $this->Cell(0, 0, 'Telp: ' . get_setting('company_phone') . ' | Email: ' . get_setting('company_email'), 0, 1, 'C');
        
        // Line
        $this->SetY(30);
        $this->SetLineWidth(0.5);
        $this->Line(15, 30, 195, 30);
    }
    
    // Footer
    public function Footer() {
        $this->SetY(-15);
        $this->SetFont('helvetica', 'I', 8);
        $this->Cell(0, 10, 'Halaman ' . $this->getAliasNumPage() . ' dari ' . $this->getAliasNbPages(), 0, 0, 'C');
    }
}
?>