<?php
// ============================================
// FILE: application/controllers/Penggajian.php
// Controller untuk Manajemen Penggajian - FINAL v3.6
// UPDATED: 22 Desember 2025
// - Integrated rounded fuel allowance (bensin_slip)
// - WhatsApp: PDF untuk server publik, TEXT untuk localhost
// - Fallback TEXT jika PDF gagal
// - Gabungan fitur lengkap + clean code
// ============================================

defined('BASEPATH') OR exit('No direct script access allowed');

require FCPATH . 'vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use Dompdf\Dompdf;
use Dompdf\Options;

class Penggajian extends Auth_Controller {
    
    private $pdf_folder = 'uploads/slip_gaji/';
    
    public function __construct() {
        parent::__construct();
        
        // Bypass CSRF untuk endpoint WhatsApp (AJAX)
        $excluded_methods = ['kirim_whatsapp', 'kirim_whatsapp_batch'];
        if (in_array($this->router->fetch_method(), $excluded_methods)) {
            $this->config->set_item('csrf_protection', FALSE);
        }
        
        $this->load->model('Penggajian_model');
        $this->load->model('Karyawan_model');
        $this->load->model('Divisi_model');
        $this->load->model('Kehadiran_model');
        $this->load->model('Bonus_bulanan_model');
        $this->load->model('Settings_model');
        
        // Buat folder PDF jika belum ada
        if (!is_dir(FCPATH . $this->pdf_folder)) {
            mkdir(FCPATH . $this->pdf_folder, 0755, true);
        }
    }
    
    // ============================================
    // INDEX - Data Penggajian dengan Filter Lapak
    // ============================================
    
    public function index() {
        $bulan = $this->input->get('bulan') ?: date('n');
        $tahun = $this->input->get('tahun') ?: date('Y');
        $status = $this->input->get('status');
        $divisi_id = $this->input->get('divisi_id');
        $karyawan_id = $this->input->get('karyawan_id');
        $lapak_id = $this->input->get('lapak_id');
        $search = $this->input->get('search');
        $sort = $this->input->get('sort');
        
        $filter = array(
            'bulan' => $bulan,
            'tahun' => $tahun,
            'status' => $status,
            'divisi_id' => $divisi_id,
            'karyawan_id' => $karyawan_id,
            'lapak_id' => $lapak_id,
            'search' => $search,
            'sort' => $sort
        );
        
        $this->data['penggajian'] = $this->Penggajian_model->get_all_penggajian($filter);
        $this->data['statistik'] = $this->Penggajian_model->get_statistik_penggajian($bulan, $tahun);
        $this->data['karyawan_list'] = $this->Karyawan_model->get_all_active();
        $this->data['divisi_list'] = $this->Divisi_model->get_all_active();
        $this->data['lapak_list'] = $this->Penggajian_model->get_lapak_list();
        $this->data['bulan_list'] = $this->_get_bulan_list();
        $this->data['tahun_list'] = $this->_get_tahun_list();
        $this->data['filter'] = $filter;
        $this->data['title'] = 'Data Penggajian';
        $this->data['page_title'] = 'Data Penggajian';
        $this->data['breadcrumb'] = array('Penggajian', 'Data Penggajian');
        
        $this->load->view('templates/header', $this->data);
        $this->load->view('penggajian/index', $this->data);
        $this->load->view('templates/footer', $this->data);
    }
    
    // ============================================
    // PROSES GAJI dengan Filter Lapak
    // ============================================
    
    public function proses() {
        $this->check_role(['super_admin', 'admin']);
        
        $bulan = $this->input->get('bulan') ?: date('n');
        $tahun = $this->input->get('tahun') ?: date('Y');
        
        $this->data['karyawan_list'] = $this->Karyawan_model->get_all_active();
        $this->data['divisi_list'] = $this->Divisi_model->get_all_active();
        $this->data['lapak_list'] = $this->Penggajian_model->get_lapak_list();
        $this->data['bulan_list'] = $this->_get_bulan_list();
        $this->data['tahun_list'] = $this->_get_tahun_list();
        $this->data['default_bulan'] = $bulan;
        $this->data['default_tahun'] = $tahun;
        $this->data['progress'] = $this->Penggajian_model->get_progress_proses($bulan, $tahun);
        $this->data['statistik_lapak'] = $this->Penggajian_model->get_statistik_per_lapak($bulan, $tahun);
        
        $this->data['title'] = 'Proses Gaji';
        $this->data['page_title'] = 'Proses Penggajian';
        $this->data['breadcrumb'] = array('Penggajian', 'Proses Gaji');
        
        $this->load->view('templates/header', $this->data);
        $this->load->view('penggajian/proses', $this->data);
        $this->load->view('templates/footer', $this->data);
    }
    
    /**
     * Preview Proses Gaji
     * UPDATED v3.6: Includes fuel rounding info in response
     */
    public function preview_proses() {
        $bulan = $this->input->post('bulan', TRUE);
        $tahun = $this->input->post('tahun', TRUE);
        $karyawan_ids = $this->input->post('karyawan_ids');
        $divisi_id = $this->input->post('divisi_id');
        $lapak_id = $this->input->post('lapak_id');
        
        if (empty($bulan) || empty($tahun)) {
            echo json_encode(['success' => false, 'message' => 'Periode bulan dan tahun harus diisi', 'csrf_hash' => $this->security->get_csrf_hash()]);
            return;
        }
        
        $result = $this->Penggajian_model->preview_proses($bulan, $tahun, $karyawan_ids, $divisi_id, $lapak_id);
        
        if (empty($result['data'])) {
            echo json_encode(['success' => false, 'message' => 'Tidak ada karyawan yang ditemukan', 'csrf_hash' => $this->security->get_csrf_hash()]);
            return;
        }
        
        echo json_encode([
            'success' => true,
            'data' => $result['data'],
            'summary' => array(
                'total_karyawan' => $result['summary']['total_karyawan'],
                'total_pendapatan' => $result['summary']['total_pendapatan'],
                'total_potongan' => $result['summary']['total_potongan'],
                'total_gaji_bersih' => $result['summary']['total_gaji_bersih'],
                'total_bonus_tidak_libur' => $result['summary']['total_bonus_tidak_libur'] ?? 0,
                // v3.6: Include fuel rounding summary
                'total_bensin_asli' => $result['summary']['total_bensin_asli'] ?? 0,
                'total_bensin_slip' => $result['summary']['total_bensin_slip'] ?? 0,
                'total_bensin_selisih' => $result['summary']['total_bensin_selisih'] ?? 0,
                'periode' => $this->_get_nama_bulan($bulan) . ' ' . $tahun
            ),
            'csrf_hash' => $this->security->get_csrf_hash()
        ]);
    }
    
    /**
     * Eksekusi Proses Gaji
     * UPDATED v3.6: Logs fuel rounding info
     */
    public function eksekusi_proses() {
        $this->check_role(['super_admin', 'admin']);
        
        $bulan = $this->input->post('bulan', TRUE);
        $tahun = $this->input->post('tahun', TRUE);
        $karyawan_ids = $this->input->post('karyawan_ids');
        $divisi_id = $this->input->post('divisi_id');
        $overwrite = $this->input->post('overwrite', TRUE);
        $lapak_id = $this->input->post('lapak_id');
        
        if (empty($bulan) || empty($tahun)) {
            echo json_encode(['success' => false, 'message' => 'Periode bulan dan tahun harus diisi', 'csrf_hash' => $this->security->get_csrf_hash()]);
            return;
        }
        
        $result = $this->Penggajian_model->eksekusi_proses($bulan, $tahun, $karyawan_ids, $divisi_id, $overwrite, $lapak_id);
        
        if ($result['total'] == 0) {
            echo json_encode(['success' => false, 'message' => 'Tidak ada karyawan yang dipilih', 'csrf_hash' => $this->security->get_csrf_hash()]);
            return;
        }
        
        log_activity('PROSES_GAJI', 'penggajian', null, 
            'Memproses gaji periode ' . $this->_get_nama_bulan($bulan) . ' ' . $tahun . 
            '. Berhasil: ' . $result['success'] . ', Update: ' . $result['updated'] . 
            ', Skip: ' . $result['skipped'] . ', Gagal: ' . $result['failed'] .
            ($lapak_id ? ' (Lapak ID: ' . $lapak_id . ')' : '') .
            ' [Bensin dibulatkan sesuai metode masing-masing lapak]'
        );
        
        echo json_encode([
            'success' => true,
            'message' => 'Proses gaji selesai. Uang bensin sudah dibulatkan sesuai metode per lapak.',
            'summary' => array(
                'success' => $result['success'],
                'updated' => $result['updated'],
                'skipped' => $result['skipped'],
                'failed' => $result['failed'],
                'total' => $result['total']
            ),
            'csrf_hash' => $this->security->get_csrf_hash()
        ]);
    }
    
    // ============================================
    // DETAIL dengan Breakdown Lapak + Bensin Info
    // ============================================
    
    /**
     * Detail Penggajian
     * UPDATED v3.6: Includes fuel rounding details
     */
    public function detail($id) {
        if (!$id || !is_numeric($id)) {
            $this->session->set_flashdata('error', '<div class="alert alert-danger">ID Penggajian tidak valid</div>');
            redirect('penggajian');
        }
        
        $penggajian = $this->Penggajian_model->get_by_id($id);
        
        if (!$penggajian) {
            $this->session->set_flashdata('error', '<div class="alert alert-danger">Data penggajian tidak ditemukan</div>');
            redirect('penggajian');
        }
        
        $this->data['detail_kehadiran'] = $this->Kehadiran_model->get_kehadiran_bulanan($penggajian->karyawan_id, $penggajian->bulan, $penggajian->tahun);
        $this->data['potongan_list'] = $this->Penggajian_model->get_potongan_karyawan($penggajian->karyawan_id, $penggajian->bulan, $penggajian->tahun);
        $this->data['riwayat_gaji'] = $this->Penggajian_model->get_riwayat_gaji_karyawan($penggajian->karyawan_id, 6);
        $this->data['bonus_bulanan'] = $this->Bonus_bulanan_model->get_bonus_by_karyawan_periode($penggajian->karyawan_id, $penggajian->bulan, $penggajian->tahun);
        $this->data['breakdown_lapak'] = $this->Penggajian_model->get_breakdown_per_lapak($penggajian->karyawan_id, $penggajian->bulan, $penggajian->tahun);
        $this->data['riwayat_lapak'] = $this->Penggajian_model->get_riwayat_lapak_periode($penggajian->karyawan_id, $penggajian->bulan, $penggajian->tahun);
        $this->data['lapak_utama'] = $this->Penggajian_model->get_lapak_utama($penggajian->karyawan_id);
        $this->data['detail_kehadiran_lapak'] = $this->Penggajian_model->get_detail_kehadiran_lapak($penggajian->karyawan_id, $penggajian->bulan, $penggajian->tahun);
        $this->data['omset_per_lapak'] = $this->Penggajian_model->get_omset_lapak_summary($penggajian->karyawan_id, $penggajian->bulan, $penggajian->tahun);
        
        // v3.6: Get detailed fuel rounding info
        $this->data['info_bensin'] = $this->Penggajian_model->get_info_bensin_karyawan($penggajian->karyawan_id);
        $this->data['metode_pembulatan_list'] = $this->_get_metode_pembulatan_list();
        
        $this->data['penggajian'] = $penggajian;
        $this->data['bulan_list'] = $this->_get_bulan_list();
        $this->data['title'] = 'Detail Gaji - ' . $penggajian->nama_karyawan;
        $this->data['page_title'] = 'Detail Penggajian';
        $this->data['breadcrumb'] = array('Penggajian', 'Data Penggajian', 'Detail');
        
        $this->load->view('templates/header', $this->data);
        $this->load->view('penggajian/detail', $this->data);
        $this->load->view('templates/footer', $this->data);
    }
    
    public function edit($id) {
        $this->check_role(['super_admin', 'admin']);
        
        if (!$id || !is_numeric($id)) {
            $this->session->set_flashdata('error', '<div class="alert alert-danger">ID Penggajian tidak valid</div>');
            redirect('penggajian');
        }
        
        $penggajian = $this->Penggajian_model->get_by_id($id);
        
        if (!$penggajian) {
            $this->session->set_flashdata('error', '<div class="alert alert-danger">Data penggajian tidak ditemukan</div>');
            redirect('penggajian');
        }
        
        if ($penggajian->status != 'draft') {
            $this->session->set_flashdata('error', '<div class="alert alert-warning">Data gaji dengan status ' . strtoupper($penggajian->status) . ' tidak dapat diedit</div>');
            redirect('penggajian/detail/' . $id);
        }
        
        if ($this->input->post()) {
            $this->form_validation->set_rules('potongan_pinjaman', 'Potongan Pinjaman', 'numeric');
            $this->form_validation->set_rules('potongan_lainnya', 'Potongan Lainnya', 'numeric');
            
            if ($this->form_validation->run() == TRUE) {
                $potongan_libur = $penggajian->potongan_libur ?? 0;
                $potongan_alpha = $penggajian->potongan_alpha ?? 0;
                
                $data = array(
                    'potongan_pinjaman' => $this->input->post('potongan_pinjaman') ?: 0,
                    'potongan_lainnya' => $this->input->post('potongan_lainnya') ?: 0
                );
                
                $data['total_potongan'] = $potongan_libur + $potongan_alpha + $data['potongan_pinjaman'] + $data['potongan_lainnya'];
                $data['gaji_bersih'] = $penggajian->total_pendapatan - $data['total_potongan'];
                
                if ($this->Penggajian_model->update($id, $data)) {
                    log_activity('UPDATE', 'penggajian', $id, 'Mengubah data gaji karyawan: ' . $penggajian->nama_karyawan);
                    $this->session->set_flashdata('success', '<div class="alert alert-success">Data penggajian berhasil diupdate</div>');
                    redirect('penggajian/detail/' . $id);
                } else {
                    $this->session->set_flashdata('error', '<div class="alert alert-danger">Gagal mengupdate data penggajian</div>');
                }
            }
        }
        
        $this->data['lapak_utama'] = $this->Penggajian_model->get_lapak_utama($penggajian->karyawan_id);
        $this->data['breakdown_lapak'] = $this->Penggajian_model->get_breakdown_per_lapak($penggajian->karyawan_id, $penggajian->bulan, $penggajian->tahun);
        $this->data['info_bensin'] = $this->Penggajian_model->get_info_bensin_karyawan($penggajian->karyawan_id);
        $this->data['penggajian'] = $penggajian;
        $this->data['title'] = 'Edit Gaji - ' . $penggajian->nama_karyawan;
        $this->data['page_title'] = 'Edit Penggajian';
        $this->data['breadcrumb'] = array('Penggajian', 'Data Penggajian', 'Edit');
        
        $this->load->view('templates/header', $this->data);
        $this->load->view('penggajian/edit', $this->data);
        $this->load->view('templates/footer', $this->data);
    }
    
    public function delete($id = null) {
        $this->check_role(['super_admin']);
        
        if ($id === null) $id = $this->input->post('id');
        $is_ajax = $this->input->is_ajax_request();
        
        if (!$id || !is_numeric($id)) {
            if ($is_ajax) {
                echo json_encode(['success' => false, 'message' => 'ID Penggajian tidak valid', 'csrf_hash' => $this->security->get_csrf_hash()]);
                return;
            }
            $this->session->set_flashdata('error', '<div class="alert alert-danger">ID Penggajian tidak valid</div>');
            redirect('penggajian');
            return;
        }
        
        $penggajian = $this->Penggajian_model->get_by_id($id);
        
        if (!$penggajian) {
            if ($is_ajax) {
                echo json_encode(['success' => false, 'message' => 'Data penggajian tidak ditemukan', 'csrf_hash' => $this->security->get_csrf_hash()]);
                return;
            }
            $this->session->set_flashdata('error', '<div class="alert alert-danger">Data penggajian tidak ditemukan</div>');
            redirect('penggajian');
            return;
        }
        
        if ($penggajian->status != 'draft') {
            if ($is_ajax) {
                echo json_encode(['success' => false, 'message' => 'Data gaji dengan status ' . strtoupper($penggajian->status) . ' tidak dapat dihapus', 'csrf_hash' => $this->security->get_csrf_hash()]);
                return;
            }
            $this->session->set_flashdata('error', '<div class="alert alert-warning">Data gaji dengan status ' . strtoupper($penggajian->status) . ' tidak dapat dihapus</div>');
            redirect('penggajian');
            return;
        }
        
        if ($this->Penggajian_model->delete($id)) {
            log_activity('DELETE', 'penggajian', $id, 'Menghapus data gaji karyawan: ' . $penggajian->nama_karyawan . ' periode ' . $this->_get_nama_bulan($penggajian->bulan) . ' ' . $penggajian->tahun);
            
            if ($is_ajax) {
                echo json_encode(['success' => true, 'message' => 'Data penggajian berhasil dihapus', 'csrf_hash' => $this->security->get_csrf_hash()]);
                return;
            }
            $this->session->set_flashdata('success', '<div class="alert alert-success">Data penggajian berhasil dihapus</div>');
        } else {
            if ($is_ajax) {
                echo json_encode(['success' => false, 'message' => 'Gagal menghapus data penggajian', 'csrf_hash' => $this->security->get_csrf_hash()]);
                return;
            }
            $this->session->set_flashdata('error', '<div class="alert alert-danger">Gagal menghapus data penggajian</div>');
        }
        
        redirect('penggajian');
    }
    
    // ============================================
    // APPROVAL GAJI
    // ============================================
    
    public function approval() {
        $this->check_role(['super_admin']);
        
        $bulan = $this->input->get('bulan') ?: date('n');
        $tahun = $this->input->get('tahun') ?: date('Y');
        $divisi_id = $this->input->get('divisi_id');
        $lapak_id = $this->input->get('lapak_id');
        $search = $this->input->get('search');
        $sort = $this->input->get('sort') ?: 'terbaru';
        
        $filter = array(
            'bulan' => $bulan,
            'tahun' => $tahun,
            'status' => 'draft',
            'divisi_id' => $divisi_id,
            'lapak_id' => $lapak_id,
            'search' => $search,
            'sort' => $sort
        );
        
        $this->data['penggajian'] = $this->Penggajian_model->get_all_penggajian($filter);
        $this->data['stats'] = $this->Penggajian_model->get_statistik_approval($bulan, $tahun);
        $this->data['divisi_list'] = $this->Divisi_model->get_all_active();
        $this->data['lapak_list'] = $this->Penggajian_model->get_lapak_list();
        $this->data['bulan_list'] = $this->_get_bulan_list();
        $this->data['tahun_list'] = $this->_get_tahun_list();
        $this->data['filter'] = $filter;
        $this->data['statistik_lapak'] = $this->Penggajian_model->get_statistik_per_lapak($bulan, $tahun);
        
        $this->data['title'] = 'Approval Gaji';
        $this->data['page_title'] = 'Approval Penggajian';
        $this->data['breadcrumb'] = array('Penggajian', 'Approval Gaji');
        
        $this->load->view('templates/header', $this->data);
        $this->load->view('penggajian/approval', $this->data);
        $this->load->view('templates/footer', $this->data);
    }
    
    public function approve($id = null) {
        if ($id === null) $id = $this->input->post('id');
        $is_ajax = $this->input->is_ajax_request();
        
        if (empty($id)) {
            if ($is_ajax) {
                echo json_encode(['success' => false, 'message' => 'ID tidak valid', 'csrf_hash' => $this->security->get_csrf_hash()]);
                return;
            }
            $this->session->set_flashdata('error', 'ID tidak valid');
            redirect('penggajian/approval');
            return;
        }
        
        $penggajian = $this->Penggajian_model->get_by_id($id);
        
        if (!$penggajian || $penggajian->status !== 'draft') {
            if ($is_ajax) {
                echo json_encode(['success' => false, 'message' => 'Data tidak valid atau bukan status DRAFT', 'csrf_hash' => $this->security->get_csrf_hash()]);
                return;
            }
            $this->session->set_flashdata('error', 'Data tidak valid');
            redirect('penggajian/approval');
            return;
        }
        
        $update = $this->Penggajian_model->update($id, [
            'status' => 'approved',
            'approved_at' => date('Y-m-d H:i:s'),
            'approved_by' => $this->session->userdata('user_id') ?: 1
        ]);
        
        if ($update) {
            log_activity('APPROVE', 'penggajian', $id, 'Meng-approve gaji: ' . $penggajian->nama_karyawan);
            
            if ($is_ajax) {
                echo json_encode(['success' => true, 'message' => 'Data berhasil di-approve', 'csrf_hash' => $this->security->get_csrf_hash()]);
            } else {
                $this->session->set_flashdata('success', 'Data berhasil di-approve');
                redirect('penggajian/approval');
            }
        } else {
            if ($is_ajax) {
                echo json_encode(['success' => false, 'message' => 'Gagal meng-approve data', 'csrf_hash' => $this->security->get_csrf_hash()]);
            } else {
                $this->session->set_flashdata('error', 'Gagal meng-approve data');
                redirect('penggajian/approval');
            }
        }
    }

    public function approve_batch() {
        $ids = $this->input->post('ids');
        
        if (empty($ids) || !is_array($ids)) {
            echo json_encode(['success' => false, 'message' => 'Tidak ada data yang dipilih', 'csrf_hash' => $this->security->get_csrf_hash()]);
            return;
        }
        
        $this->db->trans_start();
        $success_count = 0;
        $failed_count = 0;
        
        foreach ($ids as $id) {
            $penggajian = $this->Penggajian_model->get_by_id($id);
            if (!$penggajian || $penggajian->status !== 'draft') {
                $failed_count++;
                continue;
            }
            
            $update = $this->Penggajian_model->update($id, [
                'status' => 'approved',
                'approved_at' => date('Y-m-d H:i:s'),
                'approved_by' => $this->session->userdata('user_id') ?: 1
            ]);
            
            if ($update) $success_count++;
            else $failed_count++;
        }
        
        $this->db->trans_complete();
        log_activity('APPROVE_BATCH', 'penggajian', null, 'Approve batch ' . $success_count . ' data gaji');
        
        echo json_encode([
            'success' => true,
            'message' => "Berhasil approve {$success_count} data" . ($failed_count > 0 ? ", {$failed_count} gagal/skip" : ""),
            'summary' => ['success' => $success_count, 'failed' => $failed_count],
            'csrf_hash' => $this->security->get_csrf_hash()
        ]);
    }
    
    public function mark_paid($id = null) {
        $this->check_role(['super_admin', 'admin']);
        
        if ($id === null) $id = $this->input->post('id');
        $is_ajax = $this->input->is_ajax_request();
        
        if (!$id || !is_numeric($id)) {
            if ($is_ajax) {
                echo json_encode(['success' => false, 'message' => 'ID Penggajian tidak valid', 'csrf_hash' => $this->security->get_csrf_hash()]);
                return;
            }
            $this->session->set_flashdata('error', 'ID Penggajian tidak valid');
            redirect('penggajian');
            return;
        }
        
        $penggajian = $this->Penggajian_model->get_by_id($id);
        
        if (!$penggajian || $penggajian->status != 'approved') {
            if ($is_ajax) {
                echo json_encode(['success' => false, 'message' => 'Hanya data dengan status APPROVED yang dapat ditandai dibayar', 'csrf_hash' => $this->security->get_csrf_hash()]);
                return;
            }
            $this->session->set_flashdata('error', 'Status tidak valid');
            redirect('penggajian');
            return;
        }
        
        $result = $this->Penggajian_model->mark_paid_batch([$id]);
        
        if ($result > 0) {
            log_activity('BAYAR', 'penggajian', $id, 'Menandai gaji dibayar: ' . $penggajian->nama_karyawan . ' Rp ' . number_format($penggajian->gaji_bersih, 0, ',', '.'));
            
            if ($is_ajax) {
                echo json_encode(['success' => true, 'message' => 'Gaji ' . $penggajian->nama_karyawan . ' berhasil ditandai dibayar', 'csrf_hash' => $this->security->get_csrf_hash()]);
                return;
            }
            $this->session->set_flashdata('success', 'Gaji berhasil ditandai dibayar');
        } else {
            if ($is_ajax) {
                echo json_encode(['success' => false, 'message' => 'Gagal menandai pembayaran', 'csrf_hash' => $this->security->get_csrf_hash()]);
                return;
            }
            $this->session->set_flashdata('error', 'Gagal menandai pembayaran');
        }
        
        redirect('penggajian');
    }

    public function mark_paid_batch() {
        $this->check_role(['super_admin', 'admin']);
        $ids = $this->input->post('ids');
        
        if (empty($ids) || !is_array($ids)) {
            echo json_encode(['success' => false, 'message' => 'Pilih minimal satu data gaji', 'csrf_hash' => $this->security->get_csrf_hash()]);
            return;
        }
        
        $valid_ids = [];
        $total_dibayar = 0;
        
        foreach ($ids as $id) {
            $penggajian = $this->Penggajian_model->get_by_id($id);
            if ($penggajian && $penggajian->status == 'approved') {
                $valid_ids[] = $id;
                $total_dibayar += $penggajian->gaji_bersih;
            }
        }
        
        if (empty($valid_ids)) {
            echo json_encode(['success' => false, 'message' => 'Tidak ada data APPROVED yang valid', 'csrf_hash' => $this->security->get_csrf_hash()]);
            return;
        }
        
        $success_count = $this->Penggajian_model->mark_paid_batch($valid_ids);
        $fail_count = count($ids) - $success_count;
        
        log_activity('BAYAR_BATCH', 'penggajian', null, 'Pembayaran batch ' . $success_count . ' gaji. Total: Rp ' . number_format($total_dibayar, 0, ',', '.'));
        
        echo json_encode([
            'success' => true,
            'message' => $success_count . ' gaji dibayar (Rp ' . number_format($total_dibayar, 0, ',', '.') . ')' . ($fail_count > 0 ? ', ' . $fail_count . ' skip' : ''),
            'summary' => ['success' => $success_count, 'failed' => $fail_count, 'total_dibayar' => $total_dibayar],
            'csrf_hash' => $this->security->get_csrf_hash()
        ]);
    }
    
    // ============================================
    // CETAK SLIP GAJI
    // ============================================
    
    public function cetak() {
        $bulan = $this->input->get('bulan') ?: date('n');
        $tahun = $this->input->get('tahun') ?: date('Y');
        $status = $this->input->get('status');
        $lapak_id = $this->input->get('lapak_id');
        
        $filter = ['bulan' => $bulan, 'tahun' => $tahun, 'status' => $status, 'lapak_id' => $lapak_id];
        
        $this->data['penggajian_list'] = $this->Penggajian_model->get_all_penggajian($filter);
        $this->data['lapak_list'] = $this->Penggajian_model->get_lapak_list();
        $this->data['bulan_list'] = $this->_get_bulan_list();
        $this->data['tahun_list'] = $this->_get_tahun_list();
        $this->data['filter'] = $filter;
        $this->data['title'] = 'Cetak Slip Gaji';
        $this->data['page_title'] = 'Cetak Slip Gaji';
        $this->data['breadcrumb'] = array('Penggajian', 'Cetak Slip Gaji');
        
        $this->load->view('templates/header', $this->data);
        $this->load->view('penggajian/cetak', $this->data);
        $this->load->view('templates/footer', $this->data);
    }
    
    public function print_slip($id) {
        if (!$id || !is_numeric($id)) show_error('ID Penggajian tidak valid', 400);
        
        $slip_data = $this->Penggajian_model->get_slip_gaji_data($id);
        if (!$slip_data) show_error('Data penggajian tidak ditemukan', 404);
        
        $this->data['company'] = $this->Settings_model->get_company_info();
        $this->data['penggajian'] = $slip_data;
        $this->data['nama_bulan'] = $this->_get_nama_bulan($slip_data->bulan);
        $this->data['info_bensin'] = $this->Penggajian_model->get_info_bensin_karyawan($slip_data->karyawan_id);
        
        $this->load->view('penggajian/print_slip', $this->data);
    }
    
    public function print_batch() {
        $ids = $this->input->post('ids');
        
        if (empty($ids)) {
            $bulan = $this->input->get('bulan') ?: date('n');
            $tahun = $this->input->get('tahun') ?: date('Y');
            $lapak_id = $this->input->get('lapak_id');
            $filter = ['bulan' => $bulan, 'tahun' => $tahun, 'lapak_id' => $lapak_id];
            $penggajian_list = $this->Penggajian_model->get_all_penggajian($filter);
        } else {
            $penggajian_list = array();
            foreach ($ids as $id) {
                $slip = $this->Penggajian_model->get_slip_gaji_data($id);
                if ($slip) $penggajian_list[] = $slip;
            }
        }
        
        $this->data['company'] = $this->Settings_model->get_company_info();
        $this->data['penggajian_list'] = $penggajian_list;
        $this->data['bulan_list'] = $this->_get_bulan_list();
        
        $this->load->view('penggajian/print_batch', $this->data);
    }
    
    // ============================================
    // PDF GENERATION - v3.6 with Rounded Fuel
    // ============================================
    
    public function generate_pdf($id, $save_only = false) {
        if (!$id || !is_numeric($id)) {
            if (!$save_only) show_error('ID Penggajian tidak valid', 400);
            return null;
        }
        
        $slip_data = $this->Penggajian_model->get_slip_gaji_data($id);
        if (!$slip_data) {
            if (!$save_only) show_error('Data penggajian tidak ditemukan', 404);
            return null;
        }
        
        // v3.6: Get fuel rounding info
        $info_bensin = $this->Penggajian_model->get_info_bensin_karyawan($slip_data->karyawan_id);
        
        $company = $this->Settings_model->get_company_info();
        $nama_bulan = $this->_get_nama_bulan($slip_data->bulan);
        $html = $this->_generate_slip_html($slip_data, $company, $nama_bulan, $info_bensin);
        
        $options = new Options();
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isRemoteEnabled', true);
        $options->set('defaultFont', 'Arial');
        
        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();
        
        $filename = 'slip_gaji_' . $slip_data->kode_gaji . '_' . date('YmdHis') . '.pdf';
        $filepath = FCPATH . $this->pdf_folder . $filename;
        file_put_contents($filepath, $dompdf->output());
        
        if ($save_only) return $this->pdf_folder . $filename;
        $dompdf->stream($filename, ['Attachment' => false]);
    }
    
    public function download_pdf($id) {
        if (!$id || !is_numeric($id)) show_error('ID Penggajian tidak valid', 400);
        
        $slip_data = $this->Penggajian_model->get_slip_gaji_data($id);
        if (!$slip_data) show_error('Data penggajian tidak ditemukan', 404);
        
        $info_bensin = $this->Penggajian_model->get_info_bensin_karyawan($slip_data->karyawan_id);
        
        $company = $this->Settings_model->get_company_info();
        $nama_bulan = $this->_get_nama_bulan($slip_data->bulan);
        $html = $this->_generate_slip_html($slip_data, $company, $nama_bulan, $info_bensin);
        
        $options = new Options();
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isRemoteEnabled', true);
        $options->set('defaultFont', 'Arial');
        
        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();
        
        $filename = 'slip_gaji_' . $slip_data->kode_gaji . '.pdf';
        $dompdf->stream($filename, ['Attachment' => true]);
    }
    
    /**
     * Generate Slip HTML
     * UPDATED v3.6: Shows rounded fuel value with note about rounding method
     */
    private function _generate_slip_html($p, $company, $nama_bulan, $info_bensin = null) {
        // Determine fuel display text
        $bensin_note = '';
        if ($info_bensin && isset($info_bensin->metode_pembulatan) && $info_bensin->metode_pembulatan != 'none') {
            $metode_labels = $this->_get_metode_pembulatan_list();
            $metode_label = $metode_labels[$info_bensin->metode_pembulatan] ?? '';
            if ($info_bensin->selisih != 0) {
                $bensin_note = ' <small style="color:#666;font-size:9px;">(' . $metode_label . ')</small>';
            }
        }
        
        $html = '<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Slip Gaji - ' . htmlspecialchars($p->nama_karyawan) . '</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; font-size: 11px; color: #333; padding: 20px; }
        .container { max-width: 700px; margin: 0 auto; border: 2px solid #333; padding: 20px; }
        .header { text-align: center; border-bottom: 2px solid #333; padding-bottom: 15px; margin-bottom: 15px; }
        .header h1 { font-size: 18px; margin-bottom: 5px; }
        .header h2 { font-size: 14px; font-weight: normal; color: #666; }
        .info-row { display: table; width: 100%; margin-bottom: 15px; }
        .info-col { display: table-cell; width: 50%; vertical-align: top; }
        .info-item { margin-bottom: 5px; }
        .info-label { display: inline-block; width: 120px; font-weight: bold; }
        .section { margin-bottom: 15px; }
        .section-title { background: #f0f0f0; padding: 8px; font-weight: bold; margin-bottom: 10px; border-left: 4px solid #333; }
        table { width: 100%; border-collapse: collapse; }
        table td { padding: 6px 8px; border-bottom: 1px solid #ddd; }
        table td:last-child { text-align: right; }
        .total-row { font-weight: bold; background: #f9f9f9; }
        .grand-total { font-size: 14px; background: #333; color: #fff; }
        .grand-total td { padding: 10px 8px; border: none; }
        .footer { margin-top: 20px; text-align: center; font-size: 10px; color: #666; border-top: 1px solid #ddd; padding-top: 10px; }
        .signature { margin-top: 30px; display: table; width: 100%; }
        .signature-col { display: table-cell; width: 50%; text-align: center; }
        .signature-line { border-top: 1px solid #333; width: 150px; margin: 50px auto 5px; }
        .bensin-note { font-size: 9px; color: #666; font-style: italic; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>' . htmlspecialchars($company->company_name ?? 'NASI COKOT') . '</h1>
            <h2>SLIP GAJI KARYAWAN</h2>
            <p>Periode: ' . $nama_bulan . ' ' . $p->tahun . '</p>
        </div>
        
        <div class="info-row">
            <div class="info-col">
                <div class="info-item"><span class="info-label">Kode Gaji</span>: ' . htmlspecialchars($p->kode_gaji) . '</div>
                <div class="info-item"><span class="info-label">NIK</span>: ' . htmlspecialchars($p->nik ?? '-') . '</div>
                <div class="info-item"><span class="info-label">Nama</span>: ' . htmlspecialchars($p->nama_karyawan) . '</div>
            </div>
            <div class="info-col">
                <div class="info-item"><span class="info-label">Divisi</span>: ' . htmlspecialchars($p->nama_divisi ?? '-') . '</div>
                <div class="info-item"><span class="info-label">Lapak</span>: ' . htmlspecialchars($p->nama_lapak ?? '-') . '</div>
                <div class="info-item"><span class="info-label">Hari Kerja</span>: ' . ($p->total_hari_kerja ?? 0) . ' hari</div>
            </div>
        </div>
        
        <div class="section">
            <div class="section-title">PENDAPATAN</div>
            <table>
                <tr><td>Gaji Pokok Bersih</td><td>Rp ' . number_format($p->gaji_pokok_bersih ?? 0, 0, ',', '.') . '</td></tr>';
        
        if (($p->total_bonus_omset ?? 0) > 0) {
            $html .= '<tr><td>Bonus Omset</td><td>Rp ' . number_format($p->total_bonus_omset, 0, ',', '.') . '</td></tr>';
        }
        
        // Uang Bensin with rounding note
        if (($p->total_uang_bensin ?? 0) > 0) {
            $html .= '<tr><td>Uang Bensin' . $bensin_note . '</td><td>Rp ' . number_format($p->total_uang_bensin, 0, ',', '.') . '</td></tr>';
        }
        
        if (($p->total_uang_bersih_alat ?? 0) > 0) {
            $html .= '<tr><td>Uang Bersih Alat</td><td>Rp ' . number_format($p->total_uang_bersih_alat, 0, ',', '.') . '</td></tr>';
        }
        
        if (($p->bonus_tidak_libur ?? 0) > 0) {
            $html .= '<tr><td>Bonus Tidak Libur</td><td>Rp ' . number_format($p->bonus_tidak_libur, 0, ',', '.') . '</td></tr>';
        }
        
        $html .= '<tr class="total-row"><td>TOTAL PENDAPATAN</td><td>Rp ' . number_format($p->total_pendapatan ?? 0, 0, ',', '.') . '</td></tr></table></div>';
        
        if (($p->total_potongan ?? 0) > 0) {
            $html .= '<div class="section"><div class="section-title">POTONGAN</div><table>';
            if (($p->potongan_libur ?? 0) > 0) $html .= '<tr><td>Potongan Libur Lebih</td><td>Rp ' . number_format($p->potongan_libur, 0, ',', '.') . '</td></tr>';
            if (($p->potongan_alpha ?? 0) > 0) $html .= '<tr><td>Potongan Alpha</td><td>Rp ' . number_format($p->potongan_alpha, 0, ',', '.') . '</td></tr>';
            if (($p->potongan_pinjaman ?? 0) > 0) $html .= '<tr><td>Potongan Pinjaman/Kasbon</td><td>Rp ' . number_format($p->potongan_pinjaman, 0, ',', '.') . '</td></tr>';
            if (($p->potongan_lainnya ?? 0) > 0) $html .= '<tr><td>Potongan Lainnya</td><td>Rp ' . number_format($p->potongan_lainnya, 0, ',', '.') . '</td></tr>';
            $html .= '<tr class="total-row"><td>TOTAL POTONGAN</td><td>Rp ' . number_format($p->total_potongan ?? 0, 0, ',', '.') . '</td></tr></table></div>';
        }
        
        $html .= '<div class="section"><table><tr class="grand-total"><td>GAJI BERSIH (TAKE HOME PAY)</td><td>Rp ' . number_format($p->gaji_bersih ?? 0, 0, ',', '.') . '</td></tr></table></div>';
        
        $html .= '<div class="signature"><div class="signature-col"><p>Diterima oleh,</p><div class="signature-line"></div><p>' . htmlspecialchars($p->nama_karyawan) . '</p></div><div class="signature-col"><p>Disetujui oleh,</p><div class="signature-line"></div><p>HRD</p></div></div>';
        $html .= '<div class="footer"><p>Slip gaji ini dicetak secara otomatis oleh sistem.</p><p>Tanggal cetak: ' . date('d/m/Y H:i:s') . '</p></div></div></body></html>';
        
        return $html;
    }
    
    // ============================================
    // WHATSAPP API - PDF + TEXT FALLBACK
    // ============================================
    
    private function _is_localhost() {
        $whitelist = array('127.0.0.1', '::1', 'localhost');
        
        if (in_array($_SERVER['REMOTE_ADDR'], $whitelist)) {
            return true;
        }
        
        $base_url = base_url();
        return (strpos($base_url, 'localhost') !== false || strpos($base_url, '127.0.0.1') !== false);
    }
    
    private function _format_phone_number($phone) {
        $phone = preg_replace('/[^0-9]/', '', $phone);
        if (substr($phone, 0, 1) == '0') $phone = '62' . substr($phone, 1);
        if (substr($phone, 0, 2) != '62') $phone = '62' . $phone;
        return $phone;
    }
    
    private function _send_whatsapp_text($no_hp, $message) {
        $wa_api_url = 'https://wa.daringkreatif.net/send-message';
        $wa_api_key = $this->Settings_model->get_setting('wa_api_token');
        $wa_sender = $this->Settings_model->get_setting('wa_sender_number') ?: '6282176265354';
        $wa_enabled = $this->Settings_model->get_setting('wa_enabled');
        
        if ($wa_enabled != '1' || empty($wa_api_key)) {
            return ['success' => false, 'message' => 'WhatsApp belum dikonfigurasi'];
        }
        
        $no_hp_formatted = $this->_format_phone_number($no_hp);
        $wa_sender_formatted = $this->_format_phone_number($wa_sender);
        
        $data = [
            'api_key' => $wa_api_key,
            'sender' => $wa_sender_formatted,
            'number' => $no_hp_formatted,
            'message' => $message
        ];
        
        $ch = curl_init($wa_api_url);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        
        $response = curl_exec($ch);
        $curl_error = curl_error($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($curl_error) {
            return ['success' => false, 'message' => 'cURL Error: ' . $curl_error];
        }
        
        $result = json_decode($response, true);
        
        if ($http_code == 200 && (
            (isset($result['status']) && $result['status'] === true) ||
            (isset($result['success']) && $result['success'] === true)
        )) {
            return ['success' => true, 'message' => 'Pesan TEXT berhasil dikirim ke ' . $no_hp_formatted, 'method' => 'text'];
        }
        
        $error_msg = $result['msg'] ?? $result['message'] ?? 'Gagal mengirim pesan';
        return ['success' => false, 'message' => $error_msg . ' (HTTP: ' . $http_code . ')'];
    }
    
    private function _send_whatsapp_media($no_hp, $media_url, $caption = '', $media_type = 'document') {
        $wa_api_url = 'https://wa.daringkreatif.net/send-media';
        $wa_api_key = $this->Settings_model->get_setting('wa_api_token');
        $wa_sender = $this->Settings_model->get_setting('wa_sender_number') ?: '6282176265354';
        $wa_enabled = $this->Settings_model->get_setting('wa_enabled');
        
        if ($wa_enabled != '1' || empty($wa_api_key)) {
            return ['success' => false, 'message' => 'WhatsApp belum dikonfigurasi'];
        }
        
        $no_hp_formatted = $this->_format_phone_number($no_hp);
        $wa_sender_formatted = $this->_format_phone_number($wa_sender);
        
        $data = [
            'api_key' => $wa_api_key,
            'sender' => $wa_sender_formatted,
            'number' => $no_hp_formatted,
            'media_type' => $media_type,
            'url' => $media_url,
            'caption' => $caption
        ];
        
        $ch = curl_init($wa_api_url);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_TIMEOUT, 60);
        
        $response = curl_exec($ch);
        $curl_error = curl_error($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        log_message('debug', 'WA Media Response: ' . $response);
        log_message('debug', 'WA Media URL: ' . $media_url);
        
        if ($curl_error) {
            return ['success' => false, 'message' => 'cURL Error: ' . $curl_error];
        }
        
        $result = json_decode($response, true);
        
        if ($http_code == 200 && (
            (isset($result['status']) && $result['status'] === true) ||
            (isset($result['success']) && $result['success'] === true)
        )) {
            return ['success' => true, 'message' => 'PDF berhasil dikirim ke ' . $no_hp_formatted, 'method' => 'pdf'];
        }
        
        $error_msg = $result['msg'] ?? $result['message'] ?? 'Gagal mengirim PDF';
        return ['success' => false, 'message' => $error_msg . ' (HTTP: ' . $http_code . ')'];
    }
    
    /**
     * Generate Slip Text for WhatsApp
     * UPDATED v3.6: Shows rounded fuel value with note
     */
    private function _generate_slip_text($p) {
        $nama_bulan = $this->_get_nama_bulan($p->bulan);
        
        // Get fuel info for note
        $info_bensin = $this->Penggajian_model->get_info_bensin_karyawan($p->karyawan_id);
        $bensin_note = '';
        if ($info_bensin && isset($info_bensin->metode_pembulatan) && $info_bensin->metode_pembulatan != 'none') {
            $metode_labels = $this->_get_metode_pembulatan_list();
            $bensin_note = ' (' . ($metode_labels[$info_bensin->metode_pembulatan] ?? 'Dibulatkan') . ')';
        }
        
        $msg = "━━━━━━━━━━━━━━━━━━━━━\n";
        $msg .= "🧾 *SLIP GAJI*\n";
        $msg .= "*" . strtoupper($p->nama_karyawan) . "*\n";
        $msg .= "━━━━━━━━━━━━━━━━━━━━━\n\n";
        
        $msg .= "📅 *Periode:* " . $nama_bulan . " " . $p->tahun . "\n";
        $msg .= "🏷️ *Kode:* " . $p->kode_gaji . "\n";
        
        if (!empty($p->nama_lapak)) $msg .= "🏪 *Lapak:* " . $p->nama_lapak . "\n";
        
        $msg .= "\n━━━ *PENDAPATAN* ━━━\n";
        $msg .= "💰 Gaji Pokok: Rp " . number_format($p->gaji_pokok_bersih ?? 0, 0, ',', '.') . "\n";
        
        if (($p->total_bonus_omset ?? 0) > 0) {
            $msg .= "📈 Bonus Omset: Rp " . number_format($p->total_bonus_omset, 0, ',', '.') . "\n";
        }
        
        if (($p->total_uang_bensin ?? 0) > 0) {
            $msg .= "⛽ Uang Bensin: Rp " . number_format($p->total_uang_bensin, 0, ',', '.') . $bensin_note . "\n";
        }
        
        if (($p->total_uang_bersih_alat ?? 0) > 0) {
            $msg .= "🧹 Bersih Alat: Rp " . number_format($p->total_uang_bersih_alat, 0, ',', '.') . "\n";
        }
        
        if (($p->bonus_tidak_libur ?? 0) > 0) {
            $msg .= "🎁 Bonus Tdk Libur: Rp " . number_format($p->bonus_tidak_libur, 0, ',', '.') . "\n";
        }
        
        $msg .= "*Total Pendapatan: Rp " . number_format($p->total_pendapatan ?? 0, 0, ',', '.') . "*\n";
        
        if (($p->total_potongan ?? 0) > 0) {
            $msg .= "\n━━━ *POTONGAN* ━━━\n";
            if (($p->potongan_libur ?? 0) > 0) $msg .= "📅 Libur Lebih: Rp " . number_format($p->potongan_libur, 0, ',', '.') . "\n";
            if (($p->potongan_alpha ?? 0) > 0) $msg .= "❌ Alpha: Rp " . number_format($p->potongan_alpha, 0, ',', '.') . "\n";
            if (($p->potongan_pinjaman ?? 0) > 0) $msg .= "💳 Pinjaman: Rp " . number_format($p->potongan_pinjaman, 0, ',', '.') . "\n";
            if (($p->potongan_lainnya ?? 0) > 0) $msg .= "📋 Lainnya: Rp " . number_format($p->potongan_lainnya, 0, ',', '.') . "\n";
            $msg .= "*Total Potongan: Rp " . number_format($p->total_potongan, 0, ',', '.') . "*\n";
        }
        
        $msg .= "\n━━━━━━━━━━━━━━━━━━━━━\n";
        $msg .= "💵 *GAJI BERSIH*\n";
        $msg .= "*Rp " . number_format($p->gaji_bersih ?? 0, 0, ',', '.') . "*\n";
        $msg .= "━━━━━━━━━━━━━━━━━━━━━\n\n";
        $msg .= "Terima kasih atas kerja keras Anda! 🙏\n";
        $msg .= "_Nasi Cokot HR System_";
        
        return $msg;
    }
    
    private function _generate_slip_caption($p) {
        $nama_bulan = $this->_get_nama_bulan($p->bulan);
        
        $caption = "*SLIP GAJI - " . strtoupper($p->nama_karyawan) . "*\n\n";
        $caption .= "Periode: " . $nama_bulan . " " . $p->tahun . "\n";
        $caption .= "Kode: " . $p->kode_gaji . "\n";
        if (!empty($p->nama_lapak)) $caption .= "Lapak: " . $p->nama_lapak . "\n";
        $caption .= "\n*GAJI BERSIH: Rp " . number_format($p->gaji_bersih ?? 0, 0, ',', '.') . "*\n\n";
        $caption .= "Terima kasih atas kerja keras Anda!\n";
        $caption .= "_Nasi Cokot HR System_";
        
        return $caption;
    }
    
    private function _generate_and_save_pdf_safe($id, $penggajian) {
        try {
            $company = $this->Settings_model->get_company_info();
            $nama_bulan = $this->_get_nama_bulan($penggajian->bulan);
            $info_bensin = $this->Penggajian_model->get_info_bensin_karyawan($penggajian->karyawan_id);
            $html = $this->_generate_slip_html($penggajian, $company, $nama_bulan, $info_bensin);
            
            $options = new Options();
            $options->set('isHtml5ParserEnabled', true);
            $options->set('isRemoteEnabled', true);
            $options->set('defaultFont', 'Arial');
            
            $dompdf = new Dompdf($options);
            $dompdf->loadHtml($html);
            $dompdf->setPaper('A4', 'portrait');
            $dompdf->render();
            
            $filename = 'slip_' . ($penggajian->kode_gaji ?? $id) . '_' . time() . '.pdf';
            $filepath = FCPATH . $this->pdf_folder . $filename;
            
            if (!is_dir(FCPATH . $this->pdf_folder)) mkdir(FCPATH . $this->pdf_folder, 0755, true);
            file_put_contents($filepath, $dompdf->output());
            
            return $this->pdf_folder . $filename;
        } catch (Exception $e) {
            log_message('error', 'PDF Generation Error: ' . $e->getMessage());
            return null;
        }
    }
    
    public function kirim_whatsapp($id) {
        while (ob_get_level()) ob_end_clean();
        header('Content-Type: application/json');
        
        try {
            $penggajian = $this->Penggajian_model->get_slip_gaji_data($id);
            
            if (!$penggajian) {
                echo json_encode(['success' => false, 'message' => 'Data penggajian tidak ditemukan', 'csrf_hash' => $this->security->get_csrf_hash()]);
                exit;
            }
            
            if (empty($penggajian->no_hp)) {
                echo json_encode(['success' => false, 'message' => 'Nomor HP karyawan tidak tersedia untuk ' . $penggajian->nama_karyawan, 'csrf_hash' => $this->security->get_csrf_hash()]);
                exit;
            }
            
            $wa_enabled = $this->Settings_model->get_setting('wa_enabled');
            $wa_api_key = $this->Settings_model->get_setting('wa_api_token');
            
            if ($wa_enabled != '1') {
                echo json_encode(['success' => false, 'message' => 'WhatsApp belum diaktifkan di Settings', 'csrf_hash' => $this->security->get_csrf_hash()]);
                exit;
            }
            
            if (empty($wa_api_key)) {
                echo json_encode(['success' => false, 'message' => 'API Key WhatsApp belum dikonfigurasi', 'csrf_hash' => $this->security->get_csrf_hash()]);
                exit;
            }
            
            $result = null;
            $send_method = 'text';
            $pdf_url = null;
            
            // 1. Generate PDF
            $pdf_path = $this->_generate_and_save_pdf_safe($id, $penggajian);
            
            if ($pdf_path) {
                // 2. Get public URL (uses Ngrok if active)
                $pdf_url = $this->_get_public_pdf_url($pdf_path);
                
                log_message('debug', '=== PDF URL Info ===');
                log_message('debug', 'Local Path: ' . $pdf_path);
                log_message('debug', 'Public URL: ' . $pdf_url);
                log_message('debug', 'Ngrok Active: ' . ($this->_is_ngrok_active() ? 'YES' : 'NO'));
                
                // 3. Send PDF
                $caption = $this->_generate_slip_caption($penggajian);
                $result = $this->_send_whatsapp_media($penggajian->no_hp, $pdf_url, $caption, 'document');
                
                if ($result['success']) {
                    $send_method = 'pdf';
                } else {
                    log_message('error', 'PDF Send Failed: ' . ($result['message'] ?? 'Unknown error'));
                }
            } else {
                log_message('error', 'Failed to generate PDF for ID: ' . $id);
            }
            
            // 4. Fallback to TEXT if PDF fails
            if (!$result || !$result['success']) {
                $slip_text = $this->_generate_slip_text($penggajian);
                $result = $this->_send_whatsapp_text($penggajian->no_hp, $slip_text);
                $send_method = 'text';
            }
            
            // 5. Save history
            $this->_save_riwayat_pengiriman($id, $penggajian->no_hp, $result, $send_method);
            
            // 6. Update status
            if ($result['success']) {
                $this->Penggajian_model->update($id, [
                    'sent_whatsapp' => 1,
                    'sent_at' => date('Y-m-d H:i:s'),
                    'status' => 'sent'
                ]);
                
                log_activity('KIRIM_WA', 'penggajian', $id, 'Kirim slip via WhatsApp (' . strtoupper($send_method) . ') ke ' . $penggajian->no_hp);
            }
            
            $result['send_method'] = $send_method;
            $result['pdf_url'] = $pdf_url;
            $result['ngrok_active'] = $this->_is_ngrok_active();
            $result['csrf_hash'] = $this->security->get_csrf_hash();
            
            echo json_encode($result);
            
        } catch (Exception $e) {
            log_message('error', 'WhatsApp Send Error: ' . $e->getMessage());
            echo json_encode([
                'success' => false, 
                'message' => 'Error: ' . $e->getMessage(), 
                'csrf_hash' => $this->security->get_csrf_hash()
            ]);
        }
        exit;
    }
    
    public function kirim_whatsapp_batch() {
        $this->check_role(['super_admin', 'admin']);
        $ids = $this->input->post('ids');
        
        if (empty($ids) || !is_array($ids)) {
            echo json_encode(['success' => false, 'message' => 'Tidak ada data yang dipilih', 'csrf_hash' => $this->security->get_csrf_hash()]);
            return;
        }
        
        $success_count = 0;
        $failed_count = 0;
        $pdf_count = 0;
        $text_count = 0;
        $errors = [];
        
        foreach ($ids as $id) {
            $p = $this->Penggajian_model->get_slip_gaji_data($id);
            
            if (!$p || empty($p->no_hp)) {
                $failed_count++;
                continue;
            }
            
            $result = null;
            $send_method = 'text';
            
            // Generate PDF
            $pdf_path = $this->_generate_and_save_pdf_safe($id, $p);
            
            if ($pdf_path) {
                $pdf_url = $this->_get_public_pdf_url($pdf_path);
                $caption = $this->_generate_slip_caption($p);
                $result = $this->_send_whatsapp_media($p->no_hp, $pdf_url, $caption, 'document');
                
                if ($result['success']) {
                    $send_method = 'pdf';
                    $pdf_count++;
                }
            }
            
            // Fallback TEXT
            if (!$result || !$result['success']) {
                $slip_text = $this->_generate_slip_text($p);
                $result = $this->_send_whatsapp_text($p->no_hp, $slip_text);
                $send_method = 'text';
                if ($result['success']) $text_count++;
            }
            
            $this->_save_riwayat_pengiriman($id, $p->no_hp, $result, $send_method);
            
            if ($result['success']) {
                $success_count++;
                $this->Penggajian_model->update($id, [
                    'sent_whatsapp' => 1,
                    'sent_at' => date('Y-m-d H:i:s'),
                    'status' => 'sent'
                ]);
            } else {
                $failed_count++;
                $errors[] = $p->nama_karyawan . ': ' . $result['message'];
            }
            
            usleep(1500000); // 1.5 second delay
        }
        
        log_activity('KIRIM_WA_BATCH', 'penggajian', null, "Batch WA: {$success_count} berhasil (PDF: {$pdf_count}, TEXT: {$text_count}), {$failed_count} gagal");
        
        echo json_encode([
            'success' => true,
            'message' => "{$success_count} slip terkirim (PDF: {$pdf_count}, TEXT: {$text_count})" . ($failed_count > 0 ? ", {$failed_count} gagal" : ""),
            'summary' => [
                'success' => $success_count,
                'failed' => $failed_count,
                'pdf_count' => $pdf_count,
                'text_count' => $text_count
            ],
            'errors' => $errors,
            'csrf_hash' => $this->security->get_csrf_hash()
        ]);
    }
    
    private function _save_riwayat_pengiriman($penggajian_id, $no_hp, $result, $method = 'text') {
        try {
            if (!$this->db->table_exists('riwayat_pengiriman')) return false;
            
            $this->db->insert('riwayat_pengiriman', [
                'penggajian_id' => $penggajian_id,
                'metode' => 'whatsapp_' . $method,
                'tujuan' => $this->_format_phone_number($no_hp),
                'status' => $result['success'] ? 'success' : 'failed',
                'response_message' => $result['message'] ?? '',
                'created_at' => date('Y-m-d H:i:s')
            ]);
            
            return true;
        } catch (Exception $e) {
            return false;
        }
    }
    
    // ============================================
    // RIWAYAT, LAPORAN, POTONGAN, EXPORT
    // ============================================
    
    public function riwayat_pengiriman() {
        $divisi_id = $this->session->userdata('divisi_id');
        
        $filter = ['divisi_id' => $divisi_id];
        if ($this->input->get('karyawan_id')) $filter['karyawan_id'] = $this->input->get('karyawan_id');
        if ($this->input->get('bulan')) $filter['bulan'] = $this->input->get('bulan');
        $filter['tahun'] = $this->input->get('tahun') ?: date('Y');
        if ($this->input->get('status')) $filter['status'] = $this->input->get('status');
        if ($this->input->get('tanggal')) $filter['tanggal'] = $this->input->get('tanggal');
        if ($this->input->get('lapak_id')) $filter['lapak_id'] = $this->input->get('lapak_id');
        
        $data['riwayat_list'] = $this->Penggajian_model->get_riwayat_pengiriman($filter);
        $data['stats'] = $this->Penggajian_model->get_riwayat_stats($filter);
        $data['karyawan_list'] = $this->Penggajian_model->get_karyawan_by_divisi($divisi_id);
        $data['lapak_list'] = $this->Penggajian_model->get_lapak_list();
        $data['filter_bulan'] = $this->input->get('bulan') ?? '';
        $data['filter_tahun'] = $this->input->get('tahun') ?? date('Y');
        $data['filter_lapak_id'] = $this->input->get('lapak_id') ?? '';
        $data['title'] = 'Riwayat Pengiriman Slip Gaji';
        
        $this->load->view('templates/header', $data);
        $this->load->view('penggajian/riwayat_pengiriman', $data);
        $this->load->view('templates/footer');
    }
    
    public function laporan_lapak() {
        $bulan = $this->input->get('bulan') ?: date('n');
        $tahun = $this->input->get('tahun') ?: date('Y');
        $lapak_id = $this->input->get('lapak_id');
        
        $this->data['statistik_lapak'] = $this->Penggajian_model->get_statistik_per_lapak($bulan, $tahun);
        $this->data['ranking_lapak'] = $this->Penggajian_model->get_ranking_lapak_gaji($bulan, $tahun, 10);
        $this->data['laporan_per_lapak'] = $this->Penggajian_model->get_laporan_per_lapak($bulan, $tahun);
        $this->data['lapak_list'] = $this->Penggajian_model->get_lapak_list();
        
        if (!empty($lapak_id)) {
            $this->data['summary_lapak'] = $this->Penggajian_model->get_summary_gaji_lapak($lapak_id, $bulan, $tahun);
            $this->data['karyawan_lapak'] = $this->Penggajian_model->get_karyawan_by_lapak($lapak_id);
        }
        
        $this->data['bulan_list'] = $this->_get_bulan_list();
        $this->data['tahun_list'] = $this->_get_tahun_list();
        $this->data['filter'] = ['bulan' => $bulan, 'tahun' => $tahun, 'lapak_id' => $lapak_id];
        $this->data['title'] = 'Laporan Gaji per Lapak';
        $this->data['page_title'] = 'Laporan Penggajian per Lapak';
        $this->data['breadcrumb'] = array('Penggajian', 'Laporan per Lapak');
        
        $this->load->view('templates/header', $this->data);
        $this->load->view('penggajian/laporan_lapak', $this->data);
        $this->load->view('templates/footer', $this->data);
    }
    
    public function detail_lapak($lapak_id) {
        if (!$lapak_id || !is_numeric($lapak_id)) {
            $this->session->set_flashdata('error', 'ID Lapak tidak valid');
            redirect('penggajian/laporan_lapak');
        }
        
        $bulan = $this->input->get('bulan') ?: date('n');
        $tahun = $this->input->get('tahun') ?: date('Y');
        
        $this->db->where('id', $lapak_id);
        $lapak = $this->db->get('lapak')->row();
        
        if (!$lapak) {
            $this->session->set_flashdata('error', 'Data lapak tidak ditemukan');
            redirect('penggajian/laporan_lapak');
        }
        
        $this->data['lapak'] = $lapak;
        $this->data['summary'] = $this->Penggajian_model->get_summary_gaji_lapak($lapak_id, $bulan, $tahun);
        $this->data['karyawan_list'] = $this->Penggajian_model->get_karyawan_by_lapak($lapak_id);
        
        $filter = ['bulan' => $bulan, 'tahun' => $tahun, 'lapak_id' => $lapak_id];
        $this->data['penggajian_list'] = $this->Penggajian_model->get_all_penggajian($filter);
        $this->data['bulan_list'] = $this->_get_bulan_list();
        $this->data['tahun_list'] = $this->_get_tahun_list();
        $this->data['filter'] = ['bulan' => $bulan, 'tahun' => $tahun];
        $this->data['title'] = 'Detail Lapak - ' . $lapak->nama_lapak;
        $this->data['page_title'] = 'Detail Penggajian Lapak';
        $this->data['breadcrumb'] = array('Penggajian', 'Laporan per Lapak', 'Detail');
        
        $this->load->view('templates/header', $this->data);
        $this->load->view('penggajian/detail_lapak', $this->data);
        $this->load->view('templates/footer', $this->data);
    }
    
    public function potongan() {
        $this->check_role(['super_admin', 'admin']);
        
        $filter = [
            'bulan' => $this->input->get('bulan'),
            'tahun' => $this->input->get('tahun') ?: date('Y'),
            'karyawan_id' => $this->input->get('karyawan_id'),
            'jenis_potongan' => $this->input->get('jenis_potongan')
        ];
        
        $this->data['potongan_list'] = $this->Penggajian_model->get_all_potongan($filter);
        $this->data['stats'] = $this->Penggajian_model->get_statistik_potongan($filter);
        $this->data['karyawan_list'] = $this->Karyawan_model->get_all_active();
        $this->data['bulan_list'] = $this->_get_bulan_list();
        $this->data['tahun_list'] = $this->_get_tahun_list();
        $this->data['current_bulan'] = date('n');
        $this->data['current_tahun'] = date('Y');
        $this->data['jenis_potongan_list'] = ['pinjaman' => 'Pinjaman', 'kasbon' => 'Kasbon', 'bpjs' => 'BPJS', 'lainnya' => 'Lainnya'];
        $this->data['filter'] = $filter;
        $this->data['title'] = 'Kelola Potongan';
        $this->data['page_title'] = 'Kelola Potongan Gaji';
        $this->data['breadcrumb'] = array('Penggajian', 'Kelola Potongan');
        
        $this->load->view('templates/header', $this->data);
        $this->load->view('penggajian/potongan', $this->data);
        $this->load->view('templates/footer', $this->data);
    }

    public function simpan_potongan() {
        $this->check_role(['super_admin', 'admin']);
        
        $this->form_validation->set_rules('karyawan_id', 'Karyawan', 'required');
        $this->form_validation->set_rules('bulan', 'Bulan', 'required');
        $this->form_validation->set_rules('tahun', 'Tahun', 'required');
        $this->form_validation->set_rules('jenis_potongan', 'Jenis Potongan', 'required');
        $this->form_validation->set_rules('jumlah', 'Jumlah', 'required');
        
        if ($this->form_validation->run() == FALSE) {
            $this->session->set_flashdata('error', 'Validasi gagal: ' . validation_errors());
            redirect('penggajian/potongan');
            return;
        }
        
        $jumlah = preg_replace('/[^0-9]/', '', $this->input->post('jumlah'));
        
        $data = [
            'karyawan_id' => $this->input->post('karyawan_id'),
            'bulan' => $this->input->post('bulan'),
            'tahun' => $this->input->post('tahun'),
            'jenis_potongan' => $this->input->post('jenis_potongan'),
            'jumlah' => $jumlah,
            'keterangan' => $this->input->post('keterangan'),
            'cicilan_ke' => $this->input->post('cicilan_ke') ?: 1,
            'total_cicilan' => $this->input->post('total_cicilan') ?: 1,
            'created_by' => $this->session->userdata('user_id'),
            'created_at' => date('Y-m-d H:i:s')
        ];
        
        if ($this->Penggajian_model->insert_potongan($data)) {
            log_activity('INSERT', 'potongan', $this->db->insert_id(), 'Menambah potongan karyawan ID: ' . $data['karyawan_id'] . ' Rp ' . number_format($jumlah, 0, ',', '.'));
            $this->session->set_flashdata('success', 'Potongan berhasil ditambahkan');
        } else {
            $this->session->set_flashdata('error', 'Gagal menambahkan potongan');
        }
        
        redirect('penggajian/potongan');
    }

    public function hapus_potongan($id) {
        $this->check_role(['super_admin', 'admin']);
        
        if (!$id || !is_numeric($id)) {
            $this->session->set_flashdata('error', 'ID Potongan tidak valid');
            redirect('penggajian/potongan');
            return;
        }
        
        if ($this->Penggajian_model->delete_potongan($id)) {
            log_activity('DELETE', 'potongan', $id, 'Menghapus potongan');
            $this->session->set_flashdata('success', 'Potongan berhasil dihapus');
        } else {
            $this->session->set_flashdata('error', 'Gagal menghapus potongan');
        }
        
        redirect('penggajian/potongan');
    }
    
    /**
     * Export Excel
     * UPDATED v3.6: Includes fuel rounding info columns
     */
    public function export_excel() {
        $bulan = $this->input->get('bulan') ?: date('n');
        $tahun = $this->input->get('tahun') ?: date('Y');
        $status = $this->input->get('status');
        $lapak_id = $this->input->get('lapak_id');
        
        $filter = ['bulan' => $bulan, 'tahun' => $tahun, 'status' => $status, 'lapak_id' => $lapak_id];
        $penggajian_list = $this->Penggajian_model->get_all_penggajian($filter);
        $nama_bulan = $this->_get_nama_bulan($bulan);
        
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Data Penggajian');
        
        $sheet->setCellValue('A1', 'DATA PENGGAJIAN');
        $sheet->setCellValue('A2', 'Periode: ' . $nama_bulan . ' ' . $tahun);
        $sheet->mergeCells('A1:T1');
        $sheet->mergeCells('A2:T2');
        
        // v3.6: Added Bensin Asli, Bensin Slip, Metode columns
        $headers = ['No', 'Kode Gaji', 'NIK', 'Nama', 'Divisi', 'Lapak', 'Hari Kerja', 'Gaji Pokok', 'Bonus Omset', 'Bensin Asli', 'Bensin Slip', 'Metode', 'Bersih Alat', 'Bonus Tdk Libur', 'Total Pendapatan', 'Pot. Libur', 'Pot. Alpha', 'Total Potongan', 'Gaji Bersih', 'Status'];
        
        $col = 'A';
        foreach ($headers as $header) {
            $sheet->setCellValue($col . '4', $header);
            $col++;
        }
        
        $headerStyle = [
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '4472C4']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]]
        ];
        $sheet->getStyle('A4:T4')->applyFromArray($headerStyle);
        
        $row = 5;
        $no = 1;
        $total_gaji = 0;
        $total_bensin_asli = 0;
        $total_bensin_slip = 0;
        
        foreach ($penggajian_list as $p) {
            // Get fuel info for each employee
            $info_bensin = $this->Penggajian_model->get_info_bensin_karyawan($p->karyawan_id);
            $bensin_asli = $info_bensin ? $info_bensin->bensin_asli : 0;
            $bensin_slip = $info_bensin ? $info_bensin->bensin_slip : ($p->total_uang_bensin ?? 0);
            $metode = $info_bensin ? $info_bensin->metode_label : '-';
            
            $sheet->setCellValue('A' . $row, $no++);
            $sheet->setCellValue('B' . $row, $p->kode_gaji);
            $sheet->setCellValue('C' . $row, $p->nik);
            $sheet->setCellValue('D' . $row, $p->nama_karyawan);
            $sheet->setCellValue('E' . $row, $p->nama_divisi);
            $sheet->setCellValue('F' . $row, $p->lapak_utama ?? '-');
            $sheet->setCellValue('G' . $row, ($p->total_hari_kerja ?? 0) . ' hari');
            $sheet->setCellValue('H' . $row, $p->gaji_pokok_bersih ?? 0);
            $sheet->setCellValue('I' . $row, $p->total_bonus_omset ?? 0);
            $sheet->setCellValue('J' . $row, $bensin_asli);
            $sheet->setCellValue('K' . $row, $bensin_slip);
            $sheet->setCellValue('L' . $row, $metode);
            $sheet->setCellValue('M' . $row, $p->total_uang_bersih_alat ?? 0);
            $sheet->setCellValue('N' . $row, $p->bonus_tidak_libur ?? 0);
            $sheet->setCellValue('O' . $row, $p->total_pendapatan ?? 0);
            $sheet->setCellValue('P' . $row, $p->potongan_libur ?? 0);
            $sheet->setCellValue('Q' . $row, $p->potongan_alpha ?? 0);
            $sheet->setCellValue('R' . $row, $p->total_potongan ?? 0);
            $sheet->setCellValue('S' . $row, $p->gaji_bersih ?? 0);
            $sheet->setCellValue('T' . $row, strtoupper($p->status));
            
            $total_gaji += ($p->gaji_bersih ?? 0);
            $total_bensin_asli += $bensin_asli;
            $total_bensin_slip += $bensin_slip;
            $row++;
        }
        
        // Totals row
        $sheet->setCellValue('I' . $row, 'TOTAL:');
        $sheet->setCellValue('J' . $row, $total_bensin_asli);
        $sheet->setCellValue('K' . $row, $total_bensin_slip);
        $sheet->setCellValue('R' . $row, 'TOTAL:');
        $sheet->setCellValue('S' . $row, $total_gaji);
        $sheet->getStyle('I' . $row . ':K' . $row)->getFont()->setBold(true);
        $sheet->getStyle('R' . $row . ':S' . $row)->getFont()->setBold(true);
        
        // Format numbers
        for ($i = 5; $i < $row; $i++) {
            $sheet->getStyle('H' . $i . ':K' . $i)->getNumberFormat()->setFormatCode('#,##0');
            $sheet->getStyle('M' . $i . ':S' . $i)->getNumberFormat()->setFormatCode('#,##0');
        }
        
        foreach (range('A', 'T') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
        
        $filename = 'Penggajian_' . $nama_bulan . '_' . $tahun . '_' . date('YmdHis') . '.xlsx';
        
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="' . $filename . '"');
        header('Cache-Control: max-age=0');
        
        $writer = new Xlsx($spreadsheet);
        $writer->save('php://output');
        exit;
    }
    
    public function reset_periode() {
        $this->check_role(['super_admin']);
        
        $bulan = $this->input->post('bulan', TRUE);
        $tahun = $this->input->post('tahun', TRUE);
        
        if (empty($bulan) || empty($tahun)) {
            echo json_encode(['success' => false, 'message' => 'Periode tidak valid', 'csrf_hash' => $this->security->get_csrf_hash()]);
            return;
        }
        
        if ($this->Penggajian_model->has_paid_gaji_periode($bulan, $tahun)) {
            echo json_encode(['success' => false, 'message' => 'Tidak dapat reset periode yang sudah ada data PAID', 'csrf_hash' => $this->security->get_csrf_hash()]);
            return;
        }
        
        if ($this->Penggajian_model->delete_gaji_periode($bulan, $tahun)) {
            log_activity('RESET_GAJI', 'penggajian', null, 'Reset data gaji periode ' . $this->_get_nama_bulan($bulan) . ' ' . $tahun);
            echo json_encode(['success' => true, 'message' => 'Data gaji berhasil direset', 'csrf_hash' => $this->security->get_csrf_hash()]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Gagal mereset data', 'csrf_hash' => $this->security->get_csrf_hash()]);
        }
    }
    
    // ============================================
    // AJAX METHODS
    // ============================================
    
    /**
     * Get Karyawan Data with Fuel Rounding Info
     * UPDATED v3.6: Includes complete fuel rounding breakdown
     */
    public function get_karyawan_data() {
        $karyawan_id = $this->input->get('karyawan_id');
        $bulan = $this->input->get('bulan') ?: date('n');
        $tahun = $this->input->get('tahun') ?: date('Y');
        
        if (empty($karyawan_id)) {
            echo json_encode(['success' => false, 'message' => 'ID Karyawan tidak valid']);
            return;
        }
        
        $komponen = $this->Penggajian_model->hitung_komponen_gaji($karyawan_id, $bulan, $tahun);
        
        // v3.6: Add detailed fuel info
        if ($komponen) {
            $info_bensin = $this->Penggajian_model->get_info_bensin_karyawan($karyawan_id);
            $komponen->info_bensin_detail = $info_bensin;
        }
        
        echo json_encode(['success' => true, 'data' => $komponen]);
    }
    
    public function get_karyawan_by_divisi() {
        $divisi_id = $this->input->post('divisi_id');
        $karyawan = $this->Karyawan_model->get_by_divisi($divisi_id);
        echo json_encode(['success' => true, 'data' => $karyawan]);
    }
    
    public function get_karyawan_by_lapak() {
        $lapak_id = $this->input->post('lapak_id');
        
        if (empty($lapak_id)) {
            echo json_encode(['success' => false, 'message' => 'ID Lapak tidak valid']);
            return;
        }
        
        $karyawan = $this->Penggajian_model->get_karyawan_by_lapak($lapak_id);
        echo json_encode(['success' => true, 'data' => $karyawan]);
    }
    
    public function get_statistik_lapak() {
        $bulan = $this->input->get('bulan') ?: date('n');
        $tahun = $this->input->get('tahun') ?: date('Y');
        
        $statistik = $this->Penggajian_model->get_statistik_per_lapak($bulan, $tahun);
        $ranking = $this->Penggajian_model->get_ranking_lapak_gaji($bulan, $tahun, 10);
        
        echo json_encode(['success' => true, 'data' => ['statistik' => $statistik, 'ranking' => $ranking]]);
    }
    
    public function get_breakdown_lapak() {
        $karyawan_id = $this->input->get('karyawan_id');
        $bulan = $this->input->get('bulan') ?: date('n');
        $tahun = $this->input->get('tahun') ?: date('Y');
        
        if (empty($karyawan_id)) {
            echo json_encode(['success' => false, 'message' => 'ID Karyawan tidak valid']);
            return;
        }
        
        $breakdown = $this->Penggajian_model->get_breakdown_per_lapak($karyawan_id, $bulan, $tahun);
        $riwayat = $this->Penggajian_model->get_riwayat_lapak_periode($karyawan_id, $bulan, $tahun);
        
        echo json_encode(['success' => true, 'data' => ['breakdown' => $breakdown, 'riwayat' => $riwayat]]);
    }
    
    /**
     * Get Info Bensin Karyawan (AJAX)
     * NEW v3.6: Get complete fuel info for a specific employee
     */
    public function get_info_bensin() {
        $karyawan_id = $this->input->get('karyawan_id');
        
        if (empty($karyawan_id)) {
            echo json_encode(['success' => false, 'message' => 'ID Karyawan tidak valid']);
            return;
        }
        
        $info_bensin = $this->Penggajian_model->get_info_bensin_karyawan($karyawan_id);
        
        if ($info_bensin) {
            echo json_encode([
                'success' => true, 
                'data' => $info_bensin,
                'formatted' => [
                    'bensin_asli' => 'Rp ' . number_format($info_bensin->bensin_asli, 0, ',', '.'),
                    'bensin_slip' => 'Rp ' . number_format($info_bensin->bensin_slip, 0, ',', '.'),
                    'selisih' => 'Rp ' . number_format($info_bensin->selisih, 0, ',', '.'),
                    'metode' => $info_bensin->metode_label
                ]
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Data bensin tidak ditemukan']);
        }
    }
    
    public function get_potongan_detail() {
        $id = $this->input->get('id');
        
        if (empty($id)) {
            echo json_encode(['success' => false, 'message' => 'ID tidak valid']);
            return;
        }
        
        $potongan = $this->Penggajian_model->get_potongan_by_id($id);
        
        if ($potongan) {
            echo json_encode(['success' => true, 'data' => $potongan]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Data tidak ditemukan']);
        }
    }
    
    // ============================================
    // NGROK URL HELPER
    // ============================================
    
    private function _is_ngrok_active() {
        $ngrok_api = 'http://127.0.0.1:4040/api/tunnels';
        
        $ch = curl_init($ngrok_api);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 2);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 2);
        
        $response = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        return ($http_code == 200 && $response);
    }
    
    private function _get_ngrok_url() {
        $ngrok_api = 'http://127.0.0.1:4040/api/tunnels';
        
        $ch = curl_init($ngrok_api);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 2);
        
        $response = curl_exec($ch);
        curl_close($ch);
        
        if ($response) {
            $data = json_decode($response, true);
            
            if (isset($data['tunnels']) && count($data['tunnels']) > 0) {
                foreach ($data['tunnels'] as $tunnel) {
                    if (isset($tunnel['public_url']) && strpos($tunnel['public_url'], 'https://') === 0) {
                        return rtrim($tunnel['public_url'], '/');
                    }
                }
            }
        }
        
        return null;
    }
    
    private function _get_public_pdf_url($pdf_path) {
        if ($this->_is_ngrok_active()) {
            $ngrok_url = $this->_get_ngrok_url();
            
            if ($ngrok_url) {
                $project_folder = basename(FCPATH);
                $pdf_path = ltrim($pdf_path, '/');
                $public_url = $ngrok_url . '/' . $project_folder . '/' . $pdf_path;
                
                log_message('debug', '=== PDF URL Generation ===');
                log_message('debug', 'FCPATH: ' . FCPATH);
                log_message('debug', 'Project Folder: ' . $project_folder);
                log_message('debug', 'PDF Path: ' . $pdf_path);
                log_message('debug', 'Ngrok URL: ' . $ngrok_url);
                log_message('debug', 'Final Public URL: ' . $public_url);
                
                return $public_url;
            }
        }
        
        return base_url($pdf_path);
    }
    
    // ============================================
    // DEBUG & TEST METHODS
    // ============================================
    
    public function test_pdf($id) {
        $penggajian = $this->Penggajian_model->get_slip_gaji_data($id);
        
        if (!$penggajian) {
            echo "Data tidak ditemukan";
            return;
        }
        
        $pdf_path = $this->_generate_and_save_pdf_safe($id, $penggajian);
        
        if ($pdf_path) {
            $pdf_url = base_url($pdf_path);
            echo "✅ PDF berhasil dibuat!<br>";
            echo "Path: " . $pdf_path . "<br>";
            echo "URL: <a href='{$pdf_url}' target='_blank'>{$pdf_url}</a><br>";
            echo "<br>Coba buka URL di atas, apakah bisa diakses?";
        } else {
            echo "❌ Gagal generate PDF";
        }
    }
    
    public function test_send_media() {
        $pdf_url = "https://yourdomain.com/uploads/slip_gaji/slip_GJ2025120001_xxx.pdf";
        $no_hp = "6287884252369";
        $caption = "Test kirim PDF";
        
        $result = $this->_send_whatsapp_media($no_hp, $pdf_url, $caption, 'document');
        
        echo "<pre>";
        print_r($result);
        echo "</pre>";
        
        echo "<br><br>PDF URL: <a href='{$pdf_url}' target='_blank'>{$pdf_url}</a>";
    }
    
    public function test_ngrok() {
        echo "<h2>Ngrok Status Test</h2>";
        
        echo "<p><strong>Ngrok Active:</strong> " . ($this->_is_ngrok_active() ? '✅ YES' : '❌ NO') . "</p>";
        
        if ($this->_is_ngrok_active()) {
            $ngrok_url = $this->_get_ngrok_url();
            echo "<p><strong>Ngrok URL:</strong> <a href='{$ngrok_url}' target='_blank'>{$ngrok_url}</a></p>";
            
            $test_pdf_path = 'uploads/slip_gaji/test.pdf';
            $public_url = $this->_get_public_pdf_url($test_pdf_path);
            echo "<p><strong>Test PDF URL:</strong> <a href='{$public_url}' target='_blank'>{$public_url}</a></p>";
        }
        
        echo "<hr>";
        echo "<p><strong>Base URL (tetap localhost):</strong> " . base_url() . "</p>";
    }
    
    public function debug_pdf($id) {
        $penggajian = $this->Penggajian_model->get_slip_gaji_data($id);
        
        if (!$penggajian) {
            echo "Data tidak ditemukan";
            return;
        }
        
        $pdf_path = $this->_generate_and_save_pdf_safe($id, $penggajian);
        
        echo "<h2>PDF Debug Info</h2>";
        
        if ($pdf_path) {
            $full_path = FCPATH . $pdf_path;
            
            echo "<p><strong>✅ PDF Generated!</strong></p>";
            echo "<p><strong>Relative Path:</strong> {$pdf_path}</p>";
            echo "<p><strong>Full Path:</strong> {$full_path}</p>";
            echo "<p><strong>File Exists:</strong> " . (file_exists($full_path) ? '✅ YES' : '❌ NO') . "</p>";
            
            if (file_exists($full_path)) {
                echo "<p><strong>File Size:</strong> " . filesize($full_path) . " bytes</p>";
                echo "<p><strong>Readable:</strong> " . (is_readable($full_path) ? '✅ YES' : '❌ NO') . "</p>";
            }
            
            echo "<hr>";
            
            $localhost_url = base_url($pdf_path);
            echo "<p><strong>Localhost URL:</strong><br><a href='{$localhost_url}' target='_blank'>{$localhost_url}</a></p>";
            
            if ($this->_is_ngrok_active()) {
                $ngrok_url = $this->_get_public_pdf_url($pdf_path);
                echo "<p><strong>Ngrok URL:</strong><br><a href='{$ngrok_url}' target='_blank'>{$ngrok_url}</a></p>";
                
                echo "<hr>";
                echo "<p>Coba buka kedua URL di atas:</p>";
                echo "<ul>";
                echo "<li>Localhost harus bisa dibuka</li>";
                echo "<li>Ngrok juga harus bisa dibuka (tanpa login Ngrok)</li>";
                echo "</ul>";
            }
        } else {
            echo "<p><strong>❌ PDF Generation Failed!</strong></p>";
        }
    }
    
    /**
     * Debug Fuel Rounding Info
     * NEW v3.6: Test method to see fuel rounding calculations
     */
    public function debug_bensin($karyawan_id) {
        $info_bensin = $this->Penggajian_model->get_info_bensin_karyawan($karyawan_id);
        
        echo "<h2>Fuel Rounding Debug - Karyawan ID: {$karyawan_id}</h2>";
        
        if ($info_bensin) {
            echo "<table border='1' cellpadding='10'>";
            echo "<tr><th>Property</th><th>Value</th></tr>";
            echo "<tr><td>Lapak</td><td>{$info_bensin->nama_lapak} ({$info_bensin->kode_lapak})</td></tr>";
            echo "<tr><td>KM Awal</td><td>" . number_format($info_bensin->km_awal, 0, ',', '.') . "</td></tr>";
            echo "<tr><td>KM Akhir</td><td>" . number_format($info_bensin->km_akhir, 0, ',', '.') . "</td></tr>";
            echo "<tr><td>Total KM</td><td>" . number_format($info_bensin->total_km, 0, ',', '.') . "</td></tr>";
            echo "<tr><td>KM per Liter</td><td>" . number_format($info_bensin->km_per_liter, 1) . "</td></tr>";
            echo "<tr><td>Harga Bensin/Liter</td><td>Rp " . number_format($info_bensin->harga_bensin, 0, ',', '.') . "</td></tr>";
            echo "<tr><td colspan='2' style='background:#f0f0f0;'><strong>HASIL PERHITUNGAN</strong></td></tr>";
            echo "<tr><td>Bensin Asli (Sebelum Dibulatkan)</td><td style='background:#fff3cd;'>Rp " . number_format($info_bensin->bensin_asli, 0, ',', '.') . "</td></tr>";
            echo "<tr><td>Metode Pembulatan</td><td><strong>{$info_bensin->metode_label}</strong> ({$info_bensin->metode_pembulatan})</td></tr>";
            echo "<tr><td>Bensin Slip (Setelah Dibulatkan)</td><td style='background:#d4edda;'><strong>Rp " . number_format($info_bensin->bensin_slip, 0, ',', '.') . "</strong></td></tr>";
            echo "<tr><td>Selisih</td><td style='background:" . ($info_bensin->selisih >= 0 ? '#d4edda' : '#f8d7da') . ";'>Rp " . number_format($info_bensin->selisih, 0, ',', '.') . "</td></tr>";
            echo "</table>";
            
            echo "<br><p><em>Nilai 'Bensin Slip' adalah yang digunakan di slip gaji karyawan.</em></p>";
        } else {
            echo "<p style='color:red;'>❌ Data bensin tidak ditemukan untuk karyawan ini.</p>";
            echo "<p>Pastikan karyawan memiliki penugasan aktif ke lapak dengan data BBM yang lengkap.</p>";
        }
    }
    
    // ============================================
    // HELPER METHODS
    // ============================================
    
    private function _get_bulan_list() {
        return [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret',
            4 => 'April', 5 => 'Mei', 6 => 'Juni',
            7 => 'Juli', 8 => 'Agustus', 9 => 'September',
            10 => 'Oktober', 11 => 'November', 12 => 'Desember'
        ];
    }
    
    private function _get_nama_bulan($bulan) {
        $list = $this->_get_bulan_list();
        return $list[$bulan] ?? '';
    }
    
    private function _get_tahun_list() {
        $tahun_sekarang = date('Y');
        $list = [];
        for ($i = 0; $i < 5; $i++) {
            $list[] = $tahun_sekarang - $i;
        }
        return $list;
    }
    
    /**
     * Get list of fuel rounding methods with labels
     * NEW v3.6
     */
    private function _get_metode_pembulatan_list() {
        return [
            'none' => 'Tidak Dibulatkan',
            'round_5000' => 'Ke Rp 5.000 Terdekat',
            'round_10000' => 'Ke Rp 10.000 Terdekat',
            'ceil_5000' => 'Keatas Rp 5.000',
            'ceil_10000' => 'Keatas Rp 10.000',
            'manual' => 'Manual'
        ];
    }
    public function ajax_cleanup_potongan_karyawan() {
    $karyawan_id = $this->input->post('karyawan_id');
    $bulan = $this->input->post('bulan');
    $tahun = $this->input->post('tahun');
    
    if (empty($karyawan_id) || empty($bulan) || empty($tahun)) {
        echo json_encode(['success' => false, 'message' => 'Parameter tidak lengkap']);
        return;
    }
    
    $result = $this->Penggajian_model->sync_potongan_pinjaman_karyawan($karyawan_id, $bulan, $tahun);
    
    echo json_encode([
        'success' => true,
        'message' => $result['deleted'] . ' potongan dihapus, ' . $result['kept'] . ' tetap',
        'data' => $result,
        'csrf_hash' => $this->security->get_csrf_hash()
    ]);
}
}