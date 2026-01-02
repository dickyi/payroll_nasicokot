<?php
// ============================================
// FILE: application/controllers/Divisi.php
// CRUD Lengkap untuk Manajemen Divisi & Jabatan
// VERSION: 2.3 - Integrated with gaji_status_karyawan
// ============================================
// PERUBAHAN v2.3:
// - Integrated insert/update dengan gaji_status_karyawan
// - Form add/edit sekarang termasuk gaji per status (tetap/kontrak/magang)
// - Menggunakan database transaction
// - gaji_pokok_harian adalah GENERATED column (auto-calculated)
// ============================================

defined('BASEPATH') OR exit('No direct script access allowed');

class Divisi extends Auth_Controller {
    
    public function __construct() {
        parent::__construct();
        $this->check_role(['super_admin', 'admin']);
        $this->load->model('Divisi_model');
    }
    
    /**
     * Index - Daftar Divisi
     */
    public function index() {
        
        // Filter
        $status = $this->input->get('status') ?? 'all';
        $search = $this->input->get('search');
        
        // Get data
        $this->data['divisi'] = $this->Divisi_model->get_all_divisi($status, $search);
        
        // Statistics
        $this->data['stats'] = array(
            'total' => $this->Divisi_model->count_divisi(),
            'aktif' => $this->Divisi_model->count_divisi(1),
            'non_aktif' => $this->Divisi_model->count_divisi(0)
        );
        
        // Get jumlah karyawan per divisi
        foreach ($this->data['divisi'] as $div) {
            $div->jumlah_karyawan = $this->Divisi_model->count_karyawan_divisi($div->id);
        }
        
        $this->data['title'] = 'Data Divisi & Jabatan';
        $this->data['page_title'] = 'Data Divisi & Jabatan';
        $this->data['breadcrumb'] = array('Manajemen Karyawan', 'Divisi & Jabatan');
        
        $this->data['filter'] = array(
            'status' => $status,
            'search' => $search
        );
        
        // Load view
        $this->load->view('templates/header', $this->data);
        $this->load->view('divisi/index', $this->data);
        $this->load->view('templates/footer', $this->data);
    }
    
    /**
     * Detail Divisi
     */
    public function detail($id) {
        
        // Validasi ID
        if (!$id || !is_numeric($id)) {
            $this->session->set_flashdata('error', '<div class="alert alert-danger">ID Divisi tidak valid</div>');
            redirect('divisi');
        }
        
        // Get data divisi dengan info gaji per status karyawan
        $divisi = $this->Divisi_model->get_divisi_with_gaji_status($id);
        
        if (!$divisi) {
            $this->session->set_flashdata('error', '<div class="alert alert-danger">Data divisi tidak ditemukan</div>');
            redirect('divisi');
        }
        
        // Get data karyawan di divisi ini
        $this->load->model('Karyawan_model');
        $karyawan_list = $this->Karyawan_model->get_karyawan_by_divisi($id);
        
        // Statistik karyawan
        $statistik = array(
            'total_karyawan' => count($karyawan_list),
            'karyawan_aktif' => 0,
            'karyawan_non_aktif' => 0,
            'karyawan_resign' => 0,
            'karyawan_tetap' => 0,
            'karyawan_kontrak' => 0,
            'karyawan_magang' => 0
        );
        
        foreach ($karyawan_list as $k) {
            // Status
            if ($k->status == 'aktif') $statistik['karyawan_aktif']++;
            if ($k->status == 'non-aktif') $statistik['karyawan_non_aktif']++;
            if ($k->status == 'resign') $statistik['karyawan_resign']++;
            
            // Status Karyawan
            if ($k->status_karyawan == 'tetap') $statistik['karyawan_tetap']++;
            if ($k->status_karyawan == 'kontrak') $statistik['karyawan_kontrak']++;
            if ($k->status_karyawan == 'magang') $statistik['karyawan_magang']++;
        }
        
        // Get formatted gaji per status
        $this->data['gaji_per_status'] = $this->Divisi_model->get_all_gaji_status_formatted($id);
        
        $this->data['divisi'] = $divisi;
        $this->data['karyawan_list'] = $karyawan_list;
        $this->data['statistik'] = $statistik;
        $this->data['title'] = 'Detail Divisi - ' . $divisi->nama_divisi;
        $this->data['page_title'] = 'Detail Divisi & Jabatan';
        $this->data['breadcrumb'] = array('Manajemen Karyawan', 'Divisi & Jabatan', 'Detail');
        
        // Load view
        $this->load->view('templates/header', $this->data);
        $this->load->view('divisi/detail', $this->data);
        $this->load->view('templates/footer', $this->data);
    }
    
    /**
     * Tambah Divisi - Integrated dengan Gaji per Status Karyawan
     */
    public function add() {
        
        if ($this->input->post()) {
            
            // Validasi Form - Data Divisi
            $this->form_validation->set_rules('kode_divisi', 'Kode Divisi', 'required|is_unique[divisi.kode_divisi]|max_length[10]');
            $this->form_validation->set_rules('nama_divisi', 'Nama Divisi', 'required|max_length[100]');
            $this->form_validation->set_rules('gaji_pokok_bulanan', 'Gaji Pokok Bulanan (Base)', 'required|numeric|greater_than[0]');
            $this->form_validation->set_rules('uang_bensin_per_km', 'Tarif Uang Bensin per KM', 'numeric');
            
            // Validasi Form - Gaji per Status (opsional, bisa kosong untuk default)
            $this->form_validation->set_rules('gaji_tetap', 'Gaji Karyawan Tetap', 'numeric');
            $this->form_validation->set_rules('gaji_kontrak', 'Gaji Karyawan Kontrak', 'numeric');
            $this->form_validation->set_rules('gaji_magang', 'Gaji Karyawan Magang', 'numeric');
            
            if ($this->form_validation->run() == FALSE) {
                $this->session->set_flashdata('error', validation_errors('<div class="alert alert-danger">', '</div>'));
            } else {
                
                // Prepare data divisi
                // CATATAN: gaji_pokok_harian adalah GENERATED column, jangan di-insert!
                $divisi_data = array(
                    'kode_divisi' => strtoupper($this->input->post('kode_divisi', TRUE)),
                    'nama_divisi' => $this->input->post('nama_divisi', TRUE),
                    'gaji_pokok_bulanan' => $this->input->post('gaji_pokok_bulanan', TRUE),
                    'uang_bensin_per_km' => $this->input->post('uang_bensin_per_km', TRUE) ?: 0,
                    'deskripsi' => $this->input->post('deskripsi', TRUE),
                    'is_active' => 1
                );
                
                // Prepare data gaji per status karyawan
                // Jika kosong atau 0, model akan menggunakan persentase default
                $gaji_status_data = array(
                    'tetap' => array(
                        'gaji_pokok_bulanan' => $this->input->post('gaji_tetap', TRUE) ?: 0,
                        'keterangan' => $this->input->post('keterangan_tetap', TRUE)
                    ),
                    'kontrak' => array(
                        'gaji_pokok_bulanan' => $this->input->post('gaji_kontrak', TRUE) ?: 0,
                        'keterangan' => $this->input->post('keterangan_kontrak', TRUE)
                    ),
                    'magang' => array(
                        'gaji_pokok_bulanan' => $this->input->post('gaji_magang', TRUE) ?: 0,
                        'keterangan' => $this->input->post('keterangan_magang', TRUE)
                    )
                );
                
                // Insert data menggunakan integrated method (dengan transaction)
                $divisi_id = $this->Divisi_model->insert_divisi_with_gaji_status($divisi_data, $gaji_status_data);
                
                if ($divisi_id) {
                    log_activity('insert', 'divisi', $divisi_id, 'Menambah divisi baru: ' . $divisi_data['nama_divisi'] . ' dengan gaji per status karyawan');
                    $this->session->set_flashdata('success', '<div class="alert alert-success">Data divisi dan pengaturan gaji per status berhasil ditambahkan!</div>');
                    redirect('divisi');
                } else {
                    $this->session->set_flashdata('error', '<div class="alert alert-danger">Gagal menyimpan data divisi. Silakan coba lagi.</div>');
                }
            }
        }
        
        $this->data['title'] = 'Tambah Divisi & Jabatan';
        $this->data['page_title'] = 'Tambah Divisi & Jabatan';
        $this->data['breadcrumb'] = array('Manajemen Karyawan', 'Divisi & Jabatan', 'Tambah');
        
        $this->load->view('templates/header', $this->data);
        $this->load->view('divisi/add', $this->data);
        $this->load->view('templates/footer', $this->data);
    }
    
    /**
     * Edit Divisi - Integrated dengan Gaji per Status Karyawan
     */
    public function edit($id) {
        
        // Validasi ID
        if (!$id || !is_numeric($id)) {
            $this->session->set_flashdata('error', '<div class="alert alert-danger">ID Divisi tidak valid</div>');
            redirect('divisi');
        }
        
        // Get data divisi dengan gaji status
        $divisi = $this->Divisi_model->get_divisi_with_gaji_status($id);
        
        if (!$divisi) {
            $this->session->set_flashdata('error', '<div class="alert alert-danger">Data divisi tidak ditemukan</div>');
            redirect('divisi');
        }
        
        // Get formatted gaji per status untuk form
        $gaji_per_status = $this->Divisi_model->get_all_gaji_status_formatted($id);
        
        if ($this->input->post()) {
            
            // Validasi Form - Data Divisi
            $this->form_validation->set_rules('kode_divisi', 'Kode Divisi', 'required|callback_check_kode_exists[' . $id . ']|max_length[10]');
            $this->form_validation->set_rules('nama_divisi', 'Nama Divisi', 'required|max_length[100]');
            $this->form_validation->set_rules('gaji_pokok_bulanan', 'Gaji Pokok Bulanan (Base)', 'required|numeric|greater_than[0]');
            $this->form_validation->set_rules('uang_bensin_per_km', 'Tarif Uang Bensin per KM', 'numeric');
            
            // Validasi Form - Gaji per Status (opsional)
            $this->form_validation->set_rules('gaji_tetap', 'Gaji Karyawan Tetap', 'numeric');
            $this->form_validation->set_rules('gaji_kontrak', 'Gaji Karyawan Kontrak', 'numeric');
            $this->form_validation->set_rules('gaji_magang', 'Gaji Karyawan Magang', 'numeric');
            
            if ($this->form_validation->run() == FALSE) {
                $this->session->set_flashdata('error', validation_errors('<div class="alert alert-danger">', '</div>'));
            } else {
                
                // Prepare data divisi
                // CATATAN: gaji_pokok_harian adalah GENERATED column, jangan di-update!
                $divisi_data = array(
                    'kode_divisi' => strtoupper($this->input->post('kode_divisi', TRUE)),
                    'nama_divisi' => $this->input->post('nama_divisi', TRUE),
                    'gaji_pokok_bulanan' => $this->input->post('gaji_pokok_bulanan', TRUE),
                    'uang_bensin_per_km' => $this->input->post('uang_bensin_per_km', TRUE) ?: 0,
                    'deskripsi' => $this->input->post('deskripsi', TRUE),
                    'is_active' => $this->input->post('is_active', TRUE) ?: 1
                );
                
                // Prepare data gaji per status karyawan
                $gaji_status_data = array(
                    'tetap' => array(
                        'gaji_pokok_bulanan' => $this->input->post('gaji_tetap', TRUE) ?: 0,
                        'keterangan' => $this->input->post('keterangan_tetap', TRUE)
                    ),
                    'kontrak' => array(
                        'gaji_pokok_bulanan' => $this->input->post('gaji_kontrak', TRUE) ?: 0,
                        'keterangan' => $this->input->post('keterangan_kontrak', TRUE)
                    ),
                    'magang' => array(
                        'gaji_pokok_bulanan' => $this->input->post('gaji_magang', TRUE) ?: 0,
                        'keterangan' => $this->input->post('keterangan_magang', TRUE)
                    )
                );
                
                // Update data menggunakan integrated method (dengan transaction)
                if ($this->Divisi_model->update_divisi_with_gaji_status($id, $divisi_data, $gaji_status_data)) {
                    log_activity('update', 'divisi', $id, 'Mengubah data divisi: ' . $divisi_data['nama_divisi'] . ' termasuk gaji per status');
                    $this->session->set_flashdata('success', '<div class="alert alert-success">Data divisi dan pengaturan gaji berhasil diupdate!</div>');
                    redirect('divisi');
                } else {
                    $this->session->set_flashdata('error', '<div class="alert alert-danger">Gagal mengupdate data divisi. Silakan coba lagi.</div>');
                }
            }
            
            // Refresh data setelah POST (jika ada error validasi)
            $divisi = $this->Divisi_model->get_divisi_with_gaji_status($id);
            $gaji_per_status = $this->Divisi_model->get_all_gaji_status_formatted($id);
        }
        
        $this->data['divisi'] = $divisi;
        $this->data['gaji_per_status'] = $gaji_per_status;
        $this->data['title'] = 'Edit Divisi & Jabatan';
        $this->data['page_title'] = 'Edit Divisi & Jabatan - ' . $divisi->nama_divisi;
        $this->data['breadcrumb'] = array('Manajemen Karyawan', 'Divisi & Jabatan', 'Edit');
        
        $this->load->view('templates/header', $this->data);
        $this->load->view('divisi/edit', $this->data);
        $this->load->view('templates/footer', $this->data);
    }
    
    /**
     * Delete Divisi (termasuk gaji_status_karyawan)
     */
    public function delete($id) {
        
        // Validasi ID
        if (!$id || !is_numeric($id)) {
            $this->session->set_flashdata('error', '<div class="alert alert-danger">ID Divisi tidak valid</div>');
            redirect('divisi');
        }
        
        $divisi = $this->Divisi_model->get_divisi_by_id($id);
        
        if (!$divisi) {
            $this->session->set_flashdata('error', '<div class="alert alert-danger">Data divisi tidak ditemukan</div>');
            redirect('divisi');
        }
        
        // Cek apakah divisi memiliki karyawan
        $jumlah_karyawan = $this->Divisi_model->count_karyawan_divisi($id);
        
        if ($jumlah_karyawan > 0) {
            $this->session->set_flashdata('error', '<div class="alert alert-warning">Tidak dapat menghapus divisi yang masih memiliki ' . $jumlah_karyawan . ' karyawan. Silakan pindahkan karyawan terlebih dahulu atau ubah status divisi menjadi Non-Aktif.</div>');
            redirect('divisi');
        }
        
        // Delete divisi (method ini juga akan delete gaji_status_karyawan terkait)
        if ($this->Divisi_model->delete_divisi($id)) {
            log_activity('delete', 'divisi', $id, 'Menghapus divisi: ' . $divisi->nama_divisi . ' beserta pengaturan gaji per status');
            $this->session->set_flashdata('success', '<div class="alert alert-success">Data divisi dan pengaturan gaji berhasil dihapus</div>');
        } else {
            $this->session->set_flashdata('error', '<div class="alert alert-danger">Gagal menghapus data divisi</div>');
        }
        
        redirect('divisi');
    }
    
    /**
     * Toggle Status Divisi (Aktif/Non-Aktif)
     */
    public function toggle_status($id) {
        
        // Validasi ID
        if (!$id || !is_numeric($id)) {
            $this->session->set_flashdata('error', '<div class="alert alert-danger">ID Divisi tidak valid</div>');
            redirect('divisi');
        }
        
        $divisi = $this->Divisi_model->get_divisi_by_id($id);
        
        if (!$divisi) {
            $this->session->set_flashdata('error', '<div class="alert alert-danger">Data divisi tidak ditemukan</div>');
            redirect('divisi');
        }
        
        $new_status = ($divisi->is_active == 1) ? 0 : 1;
        $status_text = ($new_status == 1) ? 'Aktif' : 'Non-Aktif';
        
        if ($this->Divisi_model->update_status($id, $new_status)) {
            log_activity('update_status', 'divisi', $id, 'Mengubah status divisi: ' . $divisi->nama_divisi . ' menjadi ' . $status_text);
            $this->session->set_flashdata('success', '<div class="alert alert-success">Status divisi berhasil diubah menjadi ' . $status_text . '</div>');
        } else {
            $this->session->set_flashdata('error', '<div class="alert alert-danger">Gagal mengubah status divisi</div>');
        }
        
        redirect('divisi');
    }
    
    /**
     * Export Excel
     */
    public function export_excel() {
        
        // Load library PhpSpreadsheet
        require_once FCPATH . 'vendor/autoload.php';
        
        $status = $this->input->get('status') ?? 'all';
        
        $divisi = $this->Divisi_model->get_all_divisi($status);
        
        // Create Excel
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        
        // Header
        $sheet->setCellValue('A1', 'DATA DIVISI & JABATAN - NASI COKOT');
        $sheet->mergeCells('A1:J1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
        
        // Column Headers - Termasuk gaji per status
        $headers = array(
            'No', 
            'Kode', 
            'Nama Divisi', 
            'Gaji Base/Bulan', 
            'Gaji Tetap/Bulan',
            'Gaji Kontrak/Bulan',
            'Gaji Magang/Bulan',
            'Tarif Bensin/KM',
            'Jumlah Karyawan', 
            'Status'
        );
        
        $col = 'A';
        foreach ($headers as $header) {
            $sheet->setCellValue($col . '3', $header);
            $col++;
        }
        
        // Style header
        $sheet->getStyle('A3:J3')->getFont()->setBold(true);
        $sheet->getStyle('A3:J3')->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)->getStartColor()->setRGB('4472C4');
        $sheet->getStyle('A3:J3')->getFont()->getColor()->setRGB('FFFFFF');
        
        // Data
        $row = 4;
        $no = 1;
        foreach ($divisi as $d) {
            $jumlah_karyawan = $this->Divisi_model->count_karyawan_divisi($d->id);
            $gaji_status = $this->Divisi_model->get_all_gaji_status_formatted($d->id);
            
            $sheet->setCellValue('A' . $row, $no++);
            $sheet->setCellValue('B' . $row, $d->kode_divisi);
            $sheet->setCellValue('C' . $row, $d->nama_divisi);
            $sheet->setCellValue('D' . $row, 'Rp ' . number_format($d->gaji_pokok_bulanan, 0, ',', '.'));
            $sheet->setCellValue('E' . $row, 'Rp ' . number_format($gaji_status['tetap']['gaji_pokok_bulanan'] ?? 0, 0, ',', '.'));
            $sheet->setCellValue('F' . $row, 'Rp ' . number_format($gaji_status['kontrak']['gaji_pokok_bulanan'] ?? 0, 0, ',', '.'));
            $sheet->setCellValue('G' . $row, 'Rp ' . number_format($gaji_status['magang']['gaji_pokok_bulanan'] ?? 0, 0, ',', '.'));
            $sheet->setCellValue('H' . $row, 'Rp ' . number_format($d->uang_bensin_per_km ?? 0, 0, ',', '.') . '/KM');
            $sheet->setCellValue('I' . $row, $jumlah_karyawan . ' orang');
            $sheet->setCellValue('J' . $row, $d->is_active == 1 ? 'Aktif' : 'Non-Aktif');
            $row++;
        }
        
        // Auto size columns
        foreach (range('A', 'J') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
        
        // Download
        $filename = 'Data_Divisi_' . date('YmdHis') . '.xlsx';
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="' . $filename . '"');
        header('Cache-Control: max-age=0');
        
        $writer = \PhpOffice\PhpSpreadsheet\IOFactory::createWriter($spreadsheet, 'Xlsx');
        $writer->save('php://output');
        exit;
    }
    
    /**
     * Custom Validation - Check Kode Divisi Exists
     */
    public function check_kode_exists($kode_divisi, $id) {
        if ($this->Divisi_model->check_kode_exists($kode_divisi, $id)) {
            $this->form_validation->set_message('check_kode_exists', 'Kode Divisi sudah terdaftar');
            return FALSE;
        }
        return TRUE;
    }
    
    // ============================================
    // AJAX ENDPOINTS
    // ============================================
    
    /**
     * AJAX: Get Gaji per Status Karyawan untuk Divisi tertentu
     * Endpoint: divisi/get_gaji_status?divisi_id=1
     */
    public function get_gaji_status() {
        
        // Set header JSON
        header('Content-Type: application/json');
        
        $divisi_id = $this->input->get('divisi_id');
        
        if (!$divisi_id || !is_numeric($divisi_id)) {
            echo json_encode([
                'success' => false,
                'message' => 'ID Divisi tidak valid'
            ]);
            return;
        }
        
        // Get gaji untuk semua status karyawan (formatted)
        $gaji_data = $this->Divisi_model->get_all_gaji_status_formatted($divisi_id);
        
        if (empty($gaji_data)) {
            echo json_encode([
                'success' => false,
                'message' => 'Data gaji tidak ditemukan'
            ]);
            return;
        }
        
        echo json_encode([
            'success' => true,
            'data' => $gaji_data
        ]);
    }
    
    /**
     * AJAX: Get Detail Divisi dengan Gaji Status
     * Endpoint: divisi/get_detail?id=1
     */
    public function get_detail() {
        
        // Set header JSON
        header('Content-Type: application/json');
        
        $id = $this->input->get('id');
        
        if (!$id || !is_numeric($id)) {
            echo json_encode([
                'success' => false,
                'message' => 'ID Divisi tidak valid'
            ]);
            return;
        }
        
        $divisi = $this->Divisi_model->get_divisi_with_gaji_status($id);
        
        if (!$divisi) {
            echo json_encode([
                'success' => false,
                'message' => 'Data divisi tidak ditemukan'
            ]);
            return;
        }
        
        // Add formatted gaji status
        $divisi->gaji_status_formatted = $this->Divisi_model->get_all_gaji_status_formatted($id);
        
        echo json_encode([
            'success' => true,
            'data' => $divisi
        ]);
    }
    
    /**
     * AJAX: Get Dropdown Divisi Aktif
     * Endpoint: divisi/get_dropdown
     */
    public function get_dropdown() {
        
        // Set header JSON
        header('Content-Type: application/json');
        
        $divisi_list = $this->Divisi_model->get_divisi_aktif();
        
        $result = [];
        foreach ($divisi_list as $d) {
            $result[] = [
                'id' => $d->id,
                'kode_divisi' => $d->kode_divisi,
                'nama_divisi' => $d->nama_divisi,
                'gaji_pokok_bulanan' => (float)$d->gaji_pokok_bulanan,
                'uang_bensin_per_km' => (float)$d->uang_bensin_per_km,
                'text' => $d->kode_divisi . ' - ' . $d->nama_divisi
            ];
        }
        
        echo json_encode([
            'success' => true,
            'data' => $result
        ]);
    }
    
    /**
     * AJAX: Get Gaji untuk Status Karyawan Tertentu
     * Endpoint: divisi/get_gaji_for_status?divisi_id=1&status_karyawan=tetap
     */
    public function get_gaji_for_status() {
        
        // Set header JSON
        header('Content-Type: application/json');
        
        $divisi_id = $this->input->get('divisi_id');
        $status_karyawan = $this->input->get('status_karyawan');
        
        if (!$divisi_id || !is_numeric($divisi_id)) {
            echo json_encode([
                'success' => false,
                'message' => 'ID Divisi tidak valid'
            ]);
            return;
        }
        
        if (!$status_karyawan || !in_array($status_karyawan, ['tetap', 'kontrak', 'magang'])) {
            echo json_encode([
                'success' => false,
                'message' => 'Status karyawan tidak valid'
            ]);
            return;
        }
        
        $gaji_bulanan = $this->Divisi_model->get_gaji_by_status($divisi_id, $status_karyawan);
        $gaji_harian = $this->Divisi_model->get_gaji_harian_by_status($divisi_id, $status_karyawan);
        $tarif_bensin = $this->Divisi_model->get_tarif_bensin_per_km($divisi_id);
        
        echo json_encode([
            'success' => true,
            'data' => [
                'gaji_pokok_bulanan' => $gaji_bulanan,
                'gaji_pokok_harian' => $gaji_harian,
                'uang_bensin_per_km' => $tarif_bensin
            ]
        ]);
    }
    
    /**
     * AJAX: Hitung Default Gaji per Status
     * Untuk preview di form
     * Endpoint: divisi/calculate_default_gaji?gaji_base=800000
     */
    public function calculate_default_gaji() {
        
        // Set header JSON
        header('Content-Type: application/json');
        
        $gaji_base = $this->input->get('gaji_base');
        
        if (!$gaji_base || !is_numeric($gaji_base) || $gaji_base <= 0) {
            echo json_encode([
                'success' => false,
                'message' => 'Gaji base tidak valid'
            ]);
            return;
        }
        
        $gaji_base = (float)$gaji_base;
        
        // Default percentages
        $percentages = [
            'tetap' => 1.00,
            'kontrak' => 0.80,
            'magang' => 0.60
        ];
        
        $result = [];
        foreach ($percentages as $status => $percentage) {
            $gaji_bulanan = $gaji_base * $percentage;
            $result[$status] = [
                'gaji_pokok_bulanan' => $gaji_bulanan,
                'gaji_pokok_harian' => $gaji_bulanan / 30,
                'percentage' => $percentage * 100
            ];
        }
        
        echo json_encode([
            'success' => true,
            'data' => $result
        ]);
    }
}