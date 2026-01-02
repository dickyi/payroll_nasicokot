<?php
defined('BASEPATH') OR exit('No direct script access allowed');

// Load PhpSpreadsheet dari Composer
require FCPATH . 'vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Color;

/**
 * Controller Kehadiran
 * Mengelola data kehadiran karyawan harian
 * 
 * @package     Payroll Nasi Cokot
 * @author      Administrator
 * @version     3.0 (Aligned with Kehadiran_model v4.0 & new leave calculation system)
 * 
 * CHANGELOG v3.0:
 * - Updated status enum: 'kerja','sakit','izin','alpha','libur_massal' (removed libur_wajib, libur_tambahan)
 * - Integrated with new leave calculation system (rekap_libur_bulanan)
 * - Added bonus_tidak_libur and potongan calculations in rekap/export
 * - Updated validation rules to match new status enum
 * - Fixed export Excel to use new column structure
 * - Added methods for managing rekap_libur_bulanan
 * - Added legacy status migration support
 * 
 * LEAVE CALCULATION RULES:
 * - jatah_libur: 2 days per month
 * - libur_digunakan = sakit + izin (tidak termasuk libur_massal)
 * - bonus_tidak_libur = sisa_jatah × Rp25.000 (max Rp50.000)
 * - potongan_libur = kelebihan_jatah × Rp25.000
 * - potongan_alpha = total_alpha × Rp25.000
 */
class Kehadiran extends CI_Controller {
    
    /**
     * Valid status values (sesuai dengan database enum baru)
     * @var array
     */
    protected $valid_status = ['kerja', 'sakit', 'izin', 'alpha', 'libur_massal'];
    
    /**
     * Constructor
     */
    public function __construct() {
        parent::__construct();
        
        // Cek login
        if (!$this->session->userdata('logged_in')) {
            redirect('auth/login');
        }
        
        // Load model dan helper
        $this->load->model('Kehadiran_model');
        $this->load->model('Karyawan_model');
        $this->load->model('Divisi_model');
        $this->load->helper(['url', 'form', 'date']);
        $this->load->library(['form_validation', 'pagination']);
    }
    
    /**
     * Halaman utama data kehadiran
     */
    public function index() {
        $data['title'] = 'Data Kehadiran';
        $data['page'] = 'kehadiran';
        
        // Filter parameters
        $bulan = $this->input->get('bulan') ?: date('m');
        $tahun = $this->input->get('tahun') ?: date('Y');
        $karyawan_id = $this->input->get('karyawan_id');
        $status = $this->input->get('status');
        $tanggal = $this->input->get('tanggal');
        $lapak_id = $this->input->get('lapak_id');
        $divisi_id = $this->input->get('divisi_id');
        
        // Build filters array for model
        $filters = [
            'bulan' => $bulan,
            'tahun' => $tahun,
            'karyawan_aktif' => true
        ];
        
        if ($karyawan_id) $filters['karyawan_id'] = $karyawan_id;
        if ($status) $filters['status'] = $status;
        if ($tanggal) $filters['tanggal'] = $tanggal;
        if ($lapak_id) $filters['lapak_id'] = $lapak_id;
        if ($divisi_id) $filters['divisi_id'] = $divisi_id;
        
        // Get data using model method
        $data['kehadiran'] = $this->Kehadiran_model->get_all($filters);
        $data['karyawan_list'] = $this->Karyawan_model->get_all_active();
        $data['divisi_list'] = $this->Divisi_model->get_all_active();
        $data['lapak_list'] = $this->Kehadiran_model->get_lapak_dropdown();
        $data['status_options'] = $this->Kehadiran_model->get_status_options();
        
        // Filter values for view
        $data['filter_bulan'] = $bulan;
        $data['filter_tahun'] = $tahun;
        $data['filter_karyawan_id'] = $karyawan_id;
        $data['filter_status'] = $status;
        $data['filter_tanggal'] = $tanggal;
        $data['filter_lapak_id'] = $lapak_id;
        $data['filter_divisi_id'] = $divisi_id;
        
        // Statistics
        $data['stats'] = $this->Kehadiran_model->get_statistics($bulan, $tahun, $lapak_id);
        
        // Omset per lapak summary (rekap per lapak)
        $data['omset_lapak_summary'] = $this->Kehadiran_model->get_rekap_per_lapak($bulan, $tahun);
        
        // Status absensi hari ini
        $data['status_absensi'] = $this->Kehadiran_model->get_status_absensi_hari_ini();
        
        // Load view
        $this->load->view('templates/header', $data);
        $this->load->view('kehadiran/index', $data);
        $this->load->view('templates/footer', $data);
    }
    
    /**
     * Halaman tambah kehadiran
     */
    public function add() {
        $data['title'] = 'Tambah Data Kehadiran';
        $data['page'] = 'kehadiran';
        
        // Get data untuk dropdown
        $data['karyawan_list'] = $this->Karyawan_model->get_all_active();
        $data['target_bonus'] = $this->Kehadiran_model->get_target_bonus();
        $data['lapak_list'] = $this->Kehadiran_model->get_lapak_dropdown();
        $data['status_options'] = $this->Kehadiran_model->get_status_options();
        
        // Load view
        $this->load->view('templates/header', $data);
        $this->load->view('kehadiran/add', $data);
        $this->load->view('templates/footer', $data);
    }
    
    /**
     * Proses tambah kehadiran
     * UPDATED: Uses new status enum values
     */
    public function store() {
        // Validasi form dengan status enum BARU
        $this->form_validation->set_rules('karyawan_id', 'Karyawan', 'required|integer');
        $this->form_validation->set_rules('tanggal', 'Tanggal', 'required');
        $this->form_validation->set_rules('status', 'Status', 'required|in_list[' . implode(',', $this->valid_status) . ']');
        
        if ($this->form_validation->run() == FALSE) {
            $this->session->set_flashdata('error', validation_errors());
            redirect('kehadiran/add');
        }
        
        $karyawan_id = $this->input->post('karyawan_id');
        $tanggal = $this->input->post('tanggal');
        $status = $this->input->post('status');
        
        // Get lapak_id - from form or auto-assign from penugasan
        $lapak_id = $this->input->post('lapak_id');
        if (empty($lapak_id) && $status === 'kerja') {
            $lapak_aktif = $this->Kehadiran_model->get_lapak_aktif_karyawan($karyawan_id);
            $lapak_id = $lapak_aktif ? $lapak_aktif->lapak_id : null;
        }
        
        // Prepare data
        // NOTE: 
        // - uang_bensin/uang_bersih_alat tidak lagi disimpan di kehadiran (calculated at payroll)
        // - target_penjualan = porsi/pcs (not financial target)
        // - is_libur_massal akan di-set otomatis oleh trigger jika tanggal ada di tabel libur_massal
        $data = [
            'karyawan_id' => $karyawan_id,
            'tanggal' => $tanggal,
            'status' => $status,
            'lapak_id' => $status === 'kerja' ? $lapak_id : null,
            'omset_harian' => $status === 'kerja' ? (float) $this->input->post('omset_harian') : 0,
            'target_penjualan' => $status === 'kerja' ? (int) $this->input->post('target_penjualan') : 0,
            'jam_masuk' => $status === 'kerja' ? $this->input->post('jam_masuk') : null,
            'jam_keluar' => $status === 'kerja' ? $this->input->post('jam_keluar') : null,
            'keterangan' => $this->input->post('keterangan'),
            'created_by' => $this->session->userdata('user_id')
        ];
        
        // Validate using model (handles status normalization internally)
        $errors = $this->Kehadiran_model->validate($data);
        if (!empty($errors)) {
            $this->session->set_flashdata('error', implode('<br>', $errors));
            redirect('kehadiran/add');
        }
        
        // Insert data - model akan handle auto-assign lapak dan is_libur_massal via trigger
        $insert_id = $this->Kehadiran_model->insert($data);
        if ($insert_id) {
            $this->log_activity('insert', 'kehadiran', $insert_id, 'Menambah data kehadiran karyawan');
            $this->session->set_flashdata('success', 'Data kehadiran berhasil ditambahkan!');
        } else {
            $this->session->set_flashdata('error', 'Gagal menambahkan data kehadiran!');
        }
        
        redirect('kehadiran');
    }
    
    /**
     * Tambah kehadiran massal (bulk)
     */
    public function add_bulk() {
        $data['title'] = 'Input Kehadiran Massal';
        $data['page'] = 'kehadiran';
        
        // Get karyawan dengan lapak assignment mereka
        $data['karyawan_list'] = $this->Kehadiran_model->get_karyawan_dengan_lapak();
        $data['divisi_list'] = $this->Divisi_model->get_all_active();
        $data['lapak_list'] = $this->Kehadiran_model->get_lapak_dropdown();
        $data['status_options'] = $this->Kehadiran_model->get_status_options();
        
        // Check if selected date is libur_massal
        $tanggal = $this->input->get('tanggal') ?: date('Y-m-d');
        $data['is_libur_massal'] = $this->Kehadiran_model->is_libur_massal($tanggal);
        $data['libur_massal_info'] = $this->Kehadiran_model->get_libur_massal_info($tanggal);
        $data['default_tanggal'] = $tanggal;
        
        $this->load->view('templates/header', $data);
        $this->load->view('kehadiran/add_bulk', $data);
        $this->load->view('templates/footer', $data);
    }
    
    /**
     * Proses tambah kehadiran massal
     * UPDATED: Uses new model methods and status validation
     */
    public function store_bulk() {
        $tanggal = $this->input->post('tanggal');
        $selected_ids = $this->input->post('selected_ids');
        
        // Validasi tanggal
        if (empty($tanggal)) {
            $this->session->set_flashdata('error', 'Tanggal harus diisi!');
            redirect('kehadiran/add_bulk');
        }
        
        // Validasi selected_ids
        if (empty($selected_ids)) {
            $this->session->set_flashdata('error', 'Pilih minimal satu karyawan!');
            redirect('kehadiran/add_bulk');
        }
        
        // Pastikan selected_ids adalah array
        if (!is_array($selected_ids)) {
            $selected_ids = [$selected_ids];
        }
        
        // Filter hanya ID yang valid
        $selected_ids = array_filter($selected_ids, function($id) {
            return !empty($id) && is_numeric($id);
        });
        
        if (empty($selected_ids)) {
            $this->session->set_flashdata('error', 'Tidak ada karyawan yang valid dipilih!');
            redirect('kehadiran/add_bulk');
        }
        
        // Prepare data kehadiran untuk input_kehadiran_massal()
        $data_kehadiran = [];
        $skip_count = 0;
        $invalid_status = [];
        
        foreach ($selected_ids as $karyawan_id) {
            $status = $this->input->post('status_' . $karyawan_id);
            
            // Skip jika tidak ada status
            if (empty($status)) {
                $skip_count++;
                continue;
            }
            
            // Validate status against new enum
            if (!in_array($status, $this->valid_status)) {
                $invalid_status[] = $karyawan_id;
                continue;
            }
            
            // Get lapak_id
            $lapak_id = $this->input->post('lapak_id_' . $karyawan_id);
            
            // Prepare omset dan porsi
            $omset_harian = 0;
            $target_penjualan = 0;
            
            if ($status === 'kerja') {
                $omset = $this->input->post('omset_' . $karyawan_id);
                if (!empty($omset)) {
                    // Handle various number formats
                    $omset_harian = (float) str_replace([',', '.', ' '], '', $omset);
                    if ($omset_harian < 0) $omset_harian = 0;
                }
                
                $porsi = $this->input->post('porsi_' . $karyawan_id);
                if (!empty($porsi)) {
                    $target_penjualan = (int) $porsi;
                    if ($target_penjualan < 0) $target_penjualan = 0;
                }
            }
            
            // Jam masuk/keluar
            $jam_masuk = null;
            $jam_keluar = null;
            if ($status === 'kerja') {
                $jam_masuk = $this->input->post('jam_masuk_' . $karyawan_id) ?: null;
                $jam_keluar = $this->input->post('jam_keluar_' . $karyawan_id) ?: null;
            }
            
            // Keterangan
            $keterangan = $this->input->post('keterangan_' . $karyawan_id);
            
            $data_kehadiran[$karyawan_id] = [
                'status' => $status,
                'lapak_id' => $lapak_id ?: null,
                'omset_harian' => $omset_harian,
                'target_penjualan' => $target_penjualan,
                'jam_masuk' => $jam_masuk,
                'jam_keluar' => $jam_keluar,
                'keterangan' => $keterangan
            ];
        }
        
        // Report invalid status
        if (!empty($invalid_status)) {
            $this->session->set_flashdata('warning', 'Beberapa karyawan memiliki status tidak valid dan dilewati.');
        }
        
        if (empty($data_kehadiran)) {
            $this->session->set_flashdata('error', 'Tidak ada data yang valid untuk disimpan. Pastikan status kehadiran sudah dipilih dengan benar.');
            redirect('kehadiran/add_bulk');
        }
        
        // Use model's input_kehadiran_massal method
        $result = $this->Kehadiran_model->input_kehadiran_massal(
            $tanggal,
            $data_kehadiran,
            $this->session->userdata('user_id')
        );
        
        // Set flash messages based on result
        if ($result['success']) {
            $msg_parts = [];
            if ($result['inserted'] > 0) {
                $msg_parts[] = $result['inserted'] . ' data baru ditambahkan';
            }
            if ($result['updated'] > 0) {
                $msg_parts[] = $result['updated'] . ' data diupdate';
            }
            
            if (!empty($msg_parts)) {
                $this->log_activity('insert_bulk', 'kehadiran', 0, 'Input kehadiran massal tanggal ' . $tanggal);
                $this->session->set_flashdata('success', 'Berhasil: ' . implode(', ', $msg_parts));
            }
        } else {
            $error_msg = 'Terjadi kesalahan saat menyimpan data.';
            if (!empty($result['errors'])) {
                $error_msg .= '<br>' . implode('<br>', $result['errors']);
            }
            $this->session->set_flashdata('error', $error_msg);
        }
        
        redirect('kehadiran');
    }
    
    /**
     * Halaman edit kehadiran
     */
    public function edit($id) {
        $data['title'] = 'Edit Data Kehadiran';
        $data['page'] = 'kehadiran';
        
        $data['kehadiran'] = $this->Kehadiran_model->get_by_id($id);
        
        if (!$data['kehadiran']) {
            $this->session->set_flashdata('error', 'Data kehadiran tidak ditemukan!');
            redirect('kehadiran');
        }
        
        $data['karyawan_list'] = $this->Karyawan_model->get_all_active();
        $data['target_bonus'] = $this->Kehadiran_model->get_target_bonus();
        $data['lapak_list'] = $this->Kehadiran_model->get_lapak_dropdown();
        $data['status_options'] = $this->Kehadiran_model->get_status_options();
        
        // Get all lapak penugasan untuk karyawan ini
        $data['karyawan_lapak_list'] = $this->Kehadiran_model->get_all_penugasan_karyawan($data['kehadiran']->karyawan_id);
        
        // Check if date is libur_massal
        $data['is_libur_massal'] = $this->Kehadiran_model->is_libur_massal($data['kehadiran']->tanggal);
        
        $this->load->view('templates/header', $data);
        $this->load->view('kehadiran/edit', $data);
        $this->load->view('templates/footer', $data);
    }
    
    /**
     * Proses update kehadiran
     * UPDATED: Uses new status enum values
     */
    public function update($id) {
        // Validasi form dengan status enum BARU
        $this->form_validation->set_rules('status', 'Status', 'required|in_list[' . implode(',', $this->valid_status) . ']');
        
        if ($this->form_validation->run() == FALSE) {
            $this->session->set_flashdata('error', validation_errors());
            redirect('kehadiran/edit/' . $id);
        }
        
        $kehadiran = $this->Kehadiran_model->get_by_id($id);
        if (!$kehadiran) {
            $this->session->set_flashdata('error', 'Data kehadiran tidak ditemukan!');
            redirect('kehadiran');
        }
        
        $status = $this->input->post('status');
        
        // Handle lapak_id
        $lapak_id = $this->input->post('lapak_id');
        if (empty($lapak_id) && $status === 'kerja') {
            $lapak_aktif = $this->Kehadiran_model->get_lapak_aktif_karyawan($kehadiran->karyawan_id);
            $lapak_id = $lapak_aktif ? $lapak_aktif->lapak_id : null;
        }
        
        // Prepare data - NOTE: is_libur_massal akan di-update oleh trigger
        $data = [
            'status' => $status,
            'lapak_id' => $status === 'kerja' ? $lapak_id : null,
            'omset_harian' => $status === 'kerja' ? (float) $this->input->post('omset_harian') : 0,
            'target_penjualan' => $status === 'kerja' ? (int) $this->input->post('target_penjualan') : 0,
            'jam_masuk' => $status === 'kerja' ? $this->input->post('jam_masuk') : null,
            'jam_keluar' => $status === 'kerja' ? $this->input->post('jam_keluar') : null,
            'keterangan' => $this->input->post('keterangan')
        ];
        
        if ($this->Kehadiran_model->update($id, $data)) {
            $this->log_activity('update', 'kehadiran', $id, 'Mengupdate data kehadiran karyawan');
            $this->session->set_flashdata('success', 'Data kehadiran berhasil diupdate!');
        } else {
            $this->session->set_flashdata('error', 'Gagal mengupdate data kehadiran!');
        }
        
        redirect('kehadiran');
    }
    
    /**
     * Hapus kehadiran
     */
    public function delete($id = null) {
        if (!$id || !is_numeric($id)) {
            $this->session->set_flashdata('error', 'ID tidak valid!');
            redirect('kehadiran');
            return;
        }
        
        $kehadiran = $this->Kehadiran_model->get_by_id($id);
        
        if (!$kehadiran) {
            $this->session->set_flashdata('error', 'Data kehadiran tidak ditemukan!');
            redirect('kehadiran');
            return;
        }
        
        if ($this->Kehadiran_model->delete($id)) {
            $this->log_activity('delete', 'kehadiran', $id, 'Menghapus data kehadiran: ' . $kehadiran->nama_lengkap . ' - ' . $kehadiran->tanggal);
            $this->session->set_flashdata('success', 'Data kehadiran berhasil dihapus!');
        } else {
            $this->session->set_flashdata('error', 'Gagal menghapus data kehadiran!');
        }
        
        redirect('kehadiran');
    }

    /**
     * Hapus semua kehadiran per tanggal - BULK DELETE
     */
    public function delete_by_date($tanggal = null) {
        if (!$tanggal) {
            $this->session->set_flashdata('error', 'Tanggal tidak valid!');
            redirect('kehadiran');
            return;
        }
        
        // Use model's delete_by_tanggal method
        $affected_rows = $this->Kehadiran_model->delete_by_tanggal($tanggal);
        
        if ($affected_rows > 0) {
            $this->log_activity('delete_bulk', 'kehadiran', 0, 'Menghapus semua kehadiran tanggal ' . $tanggal . ' (' . $affected_rows . ' data)');
            $this->session->set_flashdata('success', 'Berhasil menghapus ' . $affected_rows . ' data kehadiran tanggal ' . date('d/m/Y', strtotime($tanggal)) . '!');
        } else {
            $this->session->set_flashdata('error', 'Tidak ada data kehadiran untuk tanggal tersebut!');
        }
        
        redirect('kehadiran');
    }

    /**
     * Detail kehadiran karyawan per bulan
     * UPDATED: Includes new leave calculation data
     */
    public function detail($karyawan_id, $bulan = null, $tahun = null) {
        $bulan = $bulan ?? date('m');
        $tahun = $tahun ?? date('Y');
        
        $data['title'] = 'Detail Kehadiran Karyawan';
        $data['page'] = 'kehadiran';
        
        $data['karyawan'] = $this->Karyawan_model->get_by_id($karyawan_id);
        
        if (!$data['karyawan']) {
            $this->session->set_flashdata('error', 'Data karyawan tidak ditemukan!');
            redirect('kehadiran');
        }
        
        // Get kehadiran bulanan
        $data['kehadiran'] = $this->Kehadiran_model->get_kehadiran_bulanan($karyawan_id, $bulan, $tahun);
        
        // Get rekap kehadiran dengan bonus dan potongan (NEW SYSTEM)
        $data['rekap'] = $this->Kehadiran_model->get_rekap_karyawan($karyawan_id, $bulan, $tahun);
        
        // Get rekap libur bulanan
        $data['rekap_libur'] = $this->Kehadiran_model->get_rekap_libur_bulanan($karyawan_id, $bulan, $tahun);
        
        $data['bulan'] = $bulan;
        $data['tahun'] = $tahun;
        
        // Get lapak yang dikunjungi karyawan (dari kehadiran)
        $data['lapak_dikunjungi'] = $this->_get_lapak_dikunjungi($karyawan_id, $bulan, $tahun);
        
        // Get lapak aktif karyawan (penugasan tetap)
        $data['lapak_aktif'] = $this->Kehadiran_model->get_lapak_aktif_karyawan($karyawan_id);
        
        // Get semua penugasan karyawan
        $data['all_penugasan'] = $this->Kehadiran_model->get_all_penugasan_karyawan($karyawan_id);
        
        // Get for calendar view
        $data['calendar_data'] = $this->Kehadiran_model->get_for_calendar($karyawan_id, $bulan, $tahun);
        
        // Get libur massal dalam periode ini
        $data['libur_massal_list'] = $this->Kehadiran_model->get_libur_massal($bulan, $tahun);
        
        $this->load->view('templates/header', $data);
        $this->load->view('kehadiran/detail', $data);
        $this->load->view('templates/footer', $data);
    }
    
    /**
     * Helper: Get lapak yang dikunjungi karyawan dalam periode tertentu
     */
    private function _get_lapak_dikunjungi($karyawan_id, $bulan, $tahun) {
        $this->db->select('l.id, l.kode_lapak, l.nama_lapak, COUNT(k.id) as total_kunjungan');
        $this->db->from('kehadiran k');
        $this->db->join('lapak l', 'l.id = k.lapak_id');
        $this->db->where('k.karyawan_id', $karyawan_id);
        $this->db->where('MONTH(k.tanggal)', $bulan);
        $this->db->where('YEAR(k.tanggal)', $tahun);
        $this->db->where('k.status', 'kerja');
        $this->db->where('k.lapak_id IS NOT NULL');
        $this->db->group_by('k.lapak_id');
        $this->db->order_by('total_kunjungan', 'DESC');
        
        return $this->db->get()->result();
    }
    
    /**
     * Rekap kehadiran bulanan
     * UPDATED: Uses new leave calculation system
     */
    public function rekap() {
        $data['title'] = 'Rekap Kehadiran';
        $data['page'] = 'kehadiran';
        
        $bulan = $this->input->get('bulan') ?: date('m');
        $tahun = $this->input->get('tahun') ?: date('Y');
        $divisi_id = $this->input->get('divisi_id');
        $lapak_id = $this->input->get('lapak_id');
        
        // Get rekap bulanan dengan perhitungan bonus/potongan baru
        $data['rekap'] = $this->Kehadiran_model->get_rekap_bulanan($bulan, $tahun, $divisi_id);
        
        // If lapak_id filter is set, filter results
        if ($lapak_id) {
            $data['rekap'] = array_filter($data['rekap'], function($row) use ($lapak_id) {
                // Check if karyawan has this lapak assignment
                $lapak = $this->Kehadiran_model->get_lapak_aktif_karyawan($row->karyawan_id);
                return $lapak && $lapak->lapak_id == $lapak_id;
            });
            // Re-index array
            $data['rekap'] = array_values($data['rekap']);
        }
        
        $data['divisi_list'] = $this->Divisi_model->get_all_active();
        $data['lapak_list'] = $this->Kehadiran_model->get_lapak_dropdown();
        
        $data['filter_bulan'] = $bulan;
        $data['filter_tahun'] = $tahun;
        $data['filter_divisi_id'] = $divisi_id;
        $data['filter_lapak_id'] = $lapak_id;
        
        // Rekap per lapak
        $data['rekap_lapak'] = $this->Kehadiran_model->get_rekap_per_lapak($bulan, $tahun);
        
        // Statistics
        $data['stats'] = $this->Kehadiran_model->get_statistics($bulan, $tahun, $lapak_id);
        
        // Libur massal dalam periode
        $data['libur_massal_count'] = $this->Kehadiran_model->count_libur_massal($bulan, $tahun);
        $data['libur_massal_list'] = $this->Kehadiran_model->get_libur_massal($bulan, $tahun);
        
        $this->load->view('templates/header', $data);
        $this->load->view('kehadiran/rekap', $data);
        $this->load->view('templates/footer', $data);
    }
    
    /**
     * Refresh rekap libur bulanan untuk semua karyawan
     * NEW METHOD: Regenerate monthly leave recap
     */
    public function refresh_rekap_libur() {
        $bulan = $this->input->get('bulan') ?: date('m');
        $tahun = $this->input->get('tahun') ?: date('Y');
        
        $result = $this->Kehadiran_model->refresh_rekap_libur_bulanan($bulan, $tahun);
        
        if ($result['success'] > 0) {
            $msg = 'Berhasil refresh rekap libur: ' . $result['success'] . ' karyawan.';
            if ($result['failed'] > 0) {
                $msg .= ' Gagal: ' . $result['failed'] . ' karyawan.';
            }
            $this->log_activity('refresh', 'rekap_libur_bulanan', 0, 'Refresh rekap libur bulanan periode ' . $bulan . '/' . $tahun);
            $this->session->set_flashdata('success', $msg);
        } else {
            $this->session->set_flashdata('error', 'Gagal refresh rekap libur bulanan!');
        }
        
        redirect('kehadiran/rekap?bulan=' . $bulan . '&tahun=' . $tahun);
    }
    
    /**
     * Migrate legacy status values
     * NEW METHOD: One-time migration for old data
     */
    public function migrate_status() {
        // Only allow admin or superadmin
        $allowed_roles = ['admin', 'superadmin', 'superadministrator', 'super_admin'];
        $user_role = strtolower($this->session->userdata('role'));
        
        if (!in_array($user_role, $allowed_roles)) {
            $this->session->set_flashdata('error', 'Akses ditolak! Hanya admin yang dapat melakukan migrasi data.');
            redirect('kehadiran');
            return;
        }
        
        $result = $this->Kehadiran_model->migrate_legacy_status();
        
        if (empty($result['errors'])) {
            $this->log_activity('migrate', 'kehadiran', 0, 'Migrasi status legacy: ' . $result['updated'] . ' records');
            $this->session->set_flashdata('success', 'Berhasil migrasi ' . $result['updated'] . ' data status legacy!');
        } else {
            $this->session->set_flashdata('error', 'Gagal migrasi: ' . implode(', ', $result['errors']));
        }
        
        redirect('kehadiran');
    }
    
    // ==========================================
    // LAPAK-SPECIFIC METHODS
    // ==========================================
    
    /**
     * Kehadiran per lapak
     */
    public function by_lapak($lapak_id = null) {
        $data['title'] = 'Kehadiran Per Lapak';
        $data['page'] = 'kehadiran';
        
        $bulan = $this->input->get('bulan') ?: date('m');
        $tahun = $this->input->get('tahun') ?: date('Y');
        $tanggal = $this->input->get('tanggal');
        
        $data['lapak_list'] = $this->Kehadiran_model->get_lapak_dropdown();
        $data['selected_lapak_id'] = $lapak_id;
        $data['filter_bulan'] = $bulan;
        $data['filter_tahun'] = $tahun;
        $data['filter_tanggal'] = $tanggal;
        
        if ($lapak_id) {
            // Get lapak info
            $this->db->where('id', $lapak_id);
            $data['lapak'] = $this->db->get('lapak')->row();
            
            // Build filters
            $filters = [
                'lapak_id' => $lapak_id,
                'bulan' => $bulan,
                'tahun' => $tahun
            ];
            if ($tanggal) {
                $filters['tanggal'] = $tanggal;
            }
            
            // Get kehadiran di lapak ini
            $data['kehadiran'] = $this->Kehadiran_model->get_by_lapak($lapak_id, $filters);
            
            // Get rekap lapak dari get_rekap_per_lapak
            $rekap_all = $this->Kehadiran_model->get_rekap_per_lapak($bulan, $tahun);
            $data['rekap_lapak'] = null;
            foreach ($rekap_all as $r) {
                if ($r->lapak_id == $lapak_id) {
                    $data['rekap_lapak'] = $r;
                    break;
                }
            }
            
            // Get performa karyawan di lapak
            $data['performa_karyawan'] = $this->Kehadiran_model->get_performa_karyawan_lapak([
                'lapak_id' => $lapak_id,
                'bulan' => $bulan,
                'tahun' => $tahun
            ]);
        }
        
        $this->load->view('templates/header', $data);
        $this->load->view('kehadiran/by_lapak', $data);
        $this->load->view('templates/footer', $data);
    }
    
    /**
     * Statistik lapak
     */
    public function statistik_lapak() {
        $data['title'] = 'Statistik Kehadiran Per Lapak';
        $data['page'] = 'kehadiran';
        
        $bulan = $this->input->get('bulan') ?: date('m');
        $tahun = $this->input->get('tahun') ?: date('Y');
        
        $data['filter_bulan'] = $bulan;
        $data['filter_tahun'] = $tahun;
        
        // Get rekap semua lapak
        $data['rekap_all_lapak'] = $this->Kehadiran_model->get_rekap_per_lapak($bulan, $tahun);
        
        // Get top performers
        $data['top_performers'] = $this->Kehadiran_model->get_top_performers($bulan, $tahun, 10);
        
        // Get trend kehadiran
        $data['trend_kehadiran'] = $this->Kehadiran_model->get_trend_kehadiran(7);
        
        $this->load->view('templates/header', $data);
        $this->load->view('kehadiran/statistik_lapak', $data);
        $this->load->view('templates/footer', $data);
    }
    
    /**
     * Sync kehadiran ke omset_lapak (manual trigger)
     */
    public function sync_omset_lapak() {
        $tanggal = $this->input->get('tanggal');
        
        $result = $this->Kehadiran_model->sync_to_omset_lapak($tanggal);
        
        if ($result) {
            $this->log_activity('sync', 'omset_lapak', 0, 'Sync kehadiran ke omset_lapak' . ($tanggal ? ' tanggal ' . $tanggal : ''));
            $this->session->set_flashdata('success', 'Berhasil sinkronisasi data omset lapak!');
        } else {
            $this->session->set_flashdata('error', 'Gagal sinkronisasi data omset lapak!');
        }
        
        redirect('kehadiran');
    }
    
    // ==========================================
    // AJAX METHODS
    // ==========================================
    
    /**
     * Get bonus by omset (AJAX)
     */
    public function get_bonus() {
        $omset = $this->input->post('omset');
        $bonus_info = $this->Kehadiran_model->get_bonus_info($omset);
        
        echo json_encode([
            'status' => 'success',
            'bonus' => $bonus_info->bonus,
            'nama_target' => $bonus_info->nama_target,
            'target_harian' => $bonus_info->target_harian
        ]);
    }
    
    /**
     * Get karyawan by divisi (AJAX)
     */
    public function get_karyawan_by_divisi() {
        $divisi_id = $this->input->post('divisi_id');
        $karyawan = $this->Karyawan_model->get_by_divisi($divisi_id);
        
        echo json_encode([
            'status' => 'success',
            'data' => $karyawan
        ]);
    }
    
    /**
     * Get data karyawan dengan lapak info (AJAX)
     */
    public function get_karyawan_info() {
        $karyawan_id = $this->input->post('karyawan_id');
        $karyawan = $this->Karyawan_model->get_by_id($karyawan_id);
        
        if ($karyawan) {
            $divisi = $this->Divisi_model->get_by_id($karyawan->divisi_id);
            $lapak_aktif = $this->Kehadiran_model->get_lapak_aktif_karyawan($karyawan_id);
            $all_penugasan = $this->Kehadiran_model->get_all_penugasan_karyawan($karyawan_id);
            $requires_lapak = $this->Kehadiran_model->karyawan_requires_lapak($karyawan_id);
            
            echo json_encode([
                'status' => 'success',
                'data' => [
                    'karyawan' => $karyawan,
                    'divisi' => $divisi,
                    'lapak_aktif' => $lapak_aktif,
                    'all_penugasan' => $all_penugasan,
                    'requires_lapak' => $requires_lapak
                ]
            ]);
        } else {
            echo json_encode([
                'status' => 'error',
                'message' => 'Karyawan tidak ditemukan'
            ]);
        }
    }
    
    /**
     * Get lapak info for karyawan (AJAX)
     */
    public function ajax_get_lapak_karyawan() {
        $karyawan_id = $this->input->post('karyawan_id');
        
        if (!$karyawan_id) {
            echo json_encode([
                'status' => 'error',
                'message' => 'Karyawan ID tidak valid'
            ]);
            return;
        }
        
        $lapak_aktif = $this->Kehadiran_model->get_lapak_aktif_karyawan($karyawan_id);
        $all_penugasan = $this->Kehadiran_model->get_all_penugasan_karyawan($karyawan_id);
        $requires_lapak = $this->Kehadiran_model->karyawan_requires_lapak($karyawan_id);
        
        echo json_encode([
            'status' => 'success',
            'lapak_aktif' => $lapak_aktif,
            'all_penugasan' => $all_penugasan,
            'requires_lapak' => $requires_lapak
        ]);
    }
    
    /**
     * Get rekap lapak (AJAX)
     */
    public function ajax_get_rekap_lapak() {
        $lapak_id = $this->input->post('lapak_id');
        $bulan = $this->input->post('bulan') ?: date('m');
        $tahun = $this->input->post('tahun') ?: date('Y');
        
        if (!$lapak_id) {
            echo json_encode([
                'status' => 'error',
                'message' => 'Lapak ID tidak valid'
            ]);
            return;
        }
        
        // Get dari rekap_per_lapak
        $rekap_all = $this->Kehadiran_model->get_rekap_per_lapak($bulan, $tahun);
        $rekap = null;
        foreach ($rekap_all as $r) {
            if ($r->lapak_id == $lapak_id) {
                $rekap = $r;
                break;
            }
        }
        
        echo json_encode([
            'status' => 'success',
            'data' => $rekap
        ]);
    }
    
    /**
     * Get statistik harian untuk chart (AJAX)
     */
    public function ajax_get_trend_harian() {
        $days = $this->input->post('days') ?: 7;
        $lapak_id = $this->input->post('lapak_id');
        
        $trend = $this->Kehadiran_model->get_trend_kehadiran($days);
        
        // Format untuk chart
        $labels = [];
        $data_kerja = [];
        $data_libur = [];
        $data_tidak_masuk = [];
        $data_omset = [];
        
        foreach ($trend as $item) {
            $labels[] = date('d/m', strtotime($item->tanggal));
            $data_kerja[] = $item->kerja;
            $data_libur[] = $item->libur;
            $data_tidak_masuk[] = $item->tidak_masuk;
            $data_omset[] = $item->total_omset;
        }
        
        echo json_encode([
            'status' => 'success',
            'labels' => $labels,
            'datasets' => [
                ['label' => 'Kerja', 'data' => $data_kerja, 'borderColor' => '#28a745'],
                ['label' => 'Libur Massal', 'data' => $data_libur, 'borderColor' => '#17a2b8'],
                ['label' => 'Tidak Masuk', 'data' => $data_tidak_masuk, 'borderColor' => '#dc3545'],
                ['label' => 'Total Omset', 'data' => $data_omset, 'borderColor' => '#007bff', 'yAxisID' => 'y1']
            ]
        ]);
    }
    
    /**
     * Get karyawan belum absen hari ini (AJAX)
     */
    public function ajax_get_belum_absen() {
        $tanggal = $this->input->post('tanggal') ?: date('Y-m-d');
        $divisi_id = $this->input->post('divisi_id');
        
        $belum_absen = $this->Kehadiran_model->get_karyawan_belum_absen($tanggal, $divisi_id);
        
        echo json_encode([
            'status' => 'success',
            'count' => count($belum_absen),
            'data' => $belum_absen
        ]);
    }
    
    /**
     * Check duplicate kehadiran (AJAX)
     */
    public function ajax_check_duplicate() {
        $karyawan_id = $this->input->post('karyawan_id');
        $tanggal = $this->input->post('tanggal');
        $exclude_id = $this->input->post('exclude_id');
        
        $exists = $this->Kehadiran_model->exists($karyawan_id, $tanggal, $exclude_id);
        
        echo json_encode([
            'status' => 'success',
            'exists' => $exists
        ]);
    }
    
    /**
     * Check if date is libur massal (AJAX)
     */
    public function ajax_check_libur_massal() {
        $tanggal = $this->input->post('tanggal');
        
        if (!$tanggal) {
            echo json_encode([
                'status' => 'error',
                'message' => 'Tanggal tidak valid'
            ]);
            return;
        }
        
        $is_libur = $this->Kehadiran_model->is_libur_massal($tanggal);
        $info = null;
        
        if ($is_libur) {
            $info = $this->Kehadiran_model->get_libur_massal_info($tanggal);
        }
        
        echo json_encode([
            'status' => 'success',
            'is_libur_massal' => $is_libur,
            'info' => $info
        ]);
    }
    
    /**
     * Get rekap karyawan untuk bulan tertentu (AJAX)
     * NEW: Returns new leave calculation data
     */
    public function ajax_get_rekap_karyawan() {
        $karyawan_id = $this->input->post('karyawan_id');
        $bulan = $this->input->post('bulan') ?: date('m');
        $tahun = $this->input->post('tahun') ?: date('Y');
        
        if (!$karyawan_id) {
            echo json_encode([
                'status' => 'error',
                'message' => 'Karyawan ID tidak valid'
            ]);
            return;
        }
        
        $rekap = $this->Kehadiran_model->get_rekap_karyawan($karyawan_id, $bulan, $tahun);
        
        echo json_encode([
            'status' => 'success',
            'data' => $rekap
        ]);
    }
    
    // ==========================================
    // EXPORT METHODS - UPDATED FOR NEW SYSTEM
    // ==========================================
    
    /**
     * Export rekap kehadiran ke Excel
     * UPDATED: Uses new leave calculation columns
     */
    public function export_excel() {
        $bulan = $this->input->get('bulan') ?: date('m');
        $tahun = $this->input->get('tahun') ?: date('Y');
        $divisi_id = $this->input->get('divisi_id');
        
        $data = $this->Kehadiran_model->get_rekap_bulanan($bulan, $tahun, $divisi_id);
        
        $nama_bulan = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 
                       'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
        
        // Create new Spreadsheet
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Rekap Kehadiran');
        
        // ==================== HEADER PERUSAHAAN ====================
        $sheet->mergeCells('A1:P1');
        $sheet->setCellValue('A1', 'NASI COKOT');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        
        $sheet->mergeCells('A2:P2');
        $sheet->setCellValue('A2', 'Jl. Kuliner Raya No. 123, Surabaya | Telp: 031-1234567');
        $sheet->getStyle('A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        
        $sheet->mergeCells('A3:P3');
        $sheet->setCellValue('A3', '');
        
        $sheet->mergeCells('A4:P4');
        $sheet->setCellValue('A4', 'REKAP KEHADIRAN KARYAWAN');
        $sheet->getStyle('A4')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A4')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        
        $sheet->mergeCells('A5:P5');
        $sheet->setCellValue('A5', 'Periode: ' . $nama_bulan[(int)$bulan] . ' ' . $tahun);
        $sheet->getStyle('A5')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        
        // Libur massal info
        $libur_massal_count = $this->Kehadiran_model->count_libur_massal($bulan, $tahun);
        $sheet->mergeCells('A6:P6');
        $sheet->setCellValue('A6', 'Jatah Libur: 2 hari/bulan | Libur Massal: ' . $libur_massal_count . ' hari');
        $sheet->getStyle('A6')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('A6')->getFont()->setItalic(true);
        
        $sheet->mergeCells('A7:P7');
        $sheet->setCellValue('A7', '');
        
        // ==================== HEADER TABEL (NEW STRUCTURE) ====================
        $headerRow = 8;
        
        // Header Row 1 - Main categories
        $sheet->setCellValue('A'.$headerRow, 'No');
        $sheet->setCellValue('B'.$headerRow, 'NIK');
        $sheet->setCellValue('C'.$headerRow, 'Nama Karyawan');
        $sheet->setCellValue('D'.$headerRow, 'Divisi');
        $sheet->setCellValue('E'.$headerRow, 'Lapak');
        $sheet->mergeCells('F'.$headerRow.':J'.$headerRow);
        $sheet->setCellValue('F'.$headerRow, 'Kehadiran (Hari)');
        $sheet->setCellValue('K'.$headerRow, 'Total Omset');
        $sheet->setCellValue('L'.$headerRow, 'Bonus Omset');
        $sheet->mergeCells('M'.$headerRow.':N'.$headerRow);
        $sheet->setCellValue('M'.$headerRow, 'Libur');
        $sheet->setCellValue('O'.$headerRow, 'Bonus Tdk Libur');
        $sheet->setCellValue('P'.$headerRow, 'Total Potongan');
        
        // Header Row 2 - Sub categories
        $headerRow2 = 9;
        $sheet->setCellValue('F'.$headerRow2, 'Kerja');
        $sheet->setCellValue('G'.$headerRow2, 'Sakit');
        $sheet->setCellValue('H'.$headerRow2, 'Izin');
        $sheet->setCellValue('I'.$headerRow2, 'Alpha');
        $sheet->setCellValue('J'.$headerRow2, 'L.Massal');
        $sheet->setCellValue('M'.$headerRow2, 'Digunakan');
        $sheet->setCellValue('N'.$headerRow2, 'Sisa');
        
        // Merge cells untuk header yang span 2 rows
        $sheet->mergeCells('A'.$headerRow.':A'.$headerRow2);
        $sheet->mergeCells('B'.$headerRow.':B'.$headerRow2);
        $sheet->mergeCells('C'.$headerRow.':C'.$headerRow2);
        $sheet->mergeCells('D'.$headerRow.':D'.$headerRow2);
        $sheet->mergeCells('E'.$headerRow.':E'.$headerRow2);
        $sheet->mergeCells('K'.$headerRow.':K'.$headerRow2);
        $sheet->mergeCells('L'.$headerRow.':L'.$headerRow2);
        $sheet->mergeCells('O'.$headerRow.':O'.$headerRow2);
        $sheet->mergeCells('P'.$headerRow.':P'.$headerRow2);
        
        // Style Header
        $headerStyle = [
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '343A40']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]]
        ];
        $sheet->getStyle('A'.$headerRow.':P'.$headerRow2)->applyFromArray($headerStyle);
        
        // Warna untuk sub-header kehadiran
        $sheet->getStyle('F'.$headerRow2)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('28A745'); // Kerja - hijau
        $sheet->getStyle('G'.$headerRow2)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('FFC107'); // Sakit - kuning
        $sheet->getStyle('G'.$headerRow2)->getFont()->setColor(new Color('000000'));
        $sheet->getStyle('H'.$headerRow2)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('17A2B8'); // Izin - biru muda
        $sheet->getStyle('I'.$headerRow2)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('DC3545'); // Alpha - merah
        $sheet->getStyle('J'.$headerRow2)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('6C757D'); // L.Massal - abu
        
        // ==================== DATA ====================
        $row = 10;
        $no = 1;
        $total_kerja = 0;
        $total_sakit = 0;
        $total_izin = 0;
        $total_alpha = 0;
        $total_libur_massal = 0;
        $total_omset = 0;
        $total_bonus_omset = 0;
        $total_libur_digunakan = 0;
        $total_sisa_jatah = 0;
        $total_bonus_tidak_libur = 0;
        $total_potongan = 0;
        
        if (!empty($data)) {
            foreach ($data as $d) {
                $sheet->setCellValue('A'.$row, $no);
                $sheet->setCellValue('B'.$row, $d->nik);
                $sheet->setCellValue('C'.$row, $d->nama_lengkap);
                $sheet->setCellValue('D'.$row, $d->nama_divisi ?? '-');
                $sheet->setCellValue('E'.$row, $d->nama_lapak ?? '-');
                $sheet->setCellValue('F'.$row, $d->total_kerja);
                $sheet->setCellValue('G'.$row, $d->total_sakit);
                $sheet->setCellValue('H'.$row, $d->total_izin);
                $sheet->setCellValue('I'.$row, $d->total_alpha);
                $sheet->setCellValue('J'.$row, $d->total_libur_massal);
                $sheet->setCellValue('K'.$row, $d->total_omset);
                $sheet->setCellValue('L'.$row, $d->total_bonus_omset);
                $sheet->setCellValue('M'.$row, $d->total_libur_digunakan);
                $sheet->setCellValue('N'.$row, $d->sisa_jatah_libur);
                $sheet->setCellValue('O'.$row, $d->bonus_tidak_libur);
                $sheet->setCellValue('P'.$row, $d->total_potongan);
                
                // Format angka
                $sheet->getStyle('K'.$row.':L'.$row)->getNumberFormat()->setFormatCode('#,##0');
                $sheet->getStyle('O'.$row.':P'.$row)->getNumberFormat()->setFormatCode('#,##0');
                
                // Highlight jika ada potongan
                if ($d->total_potongan > 0) {
                    $sheet->getStyle('P'.$row)->getFont()->setColor(new Color('DC3545'));
                }
                
                // Highlight jika dapat bonus tidak libur
                if ($d->bonus_tidak_libur > 0) {
                    $sheet->getStyle('O'.$row)->getFont()->setColor(new Color('28A745'));
                }
                
                // Totals
                $total_kerja += $d->total_kerja;
                $total_sakit += $d->total_sakit;
                $total_izin += $d->total_izin;
                $total_alpha += $d->total_alpha;
                $total_libur_massal += $d->total_libur_massal;
                $total_omset += $d->total_omset;
                $total_bonus_omset += $d->total_bonus_omset;
                $total_libur_digunakan += $d->total_libur_digunakan;
                $total_sisa_jatah += $d->sisa_jatah_libur;
                $total_bonus_tidak_libur += $d->bonus_tidak_libur;
                $total_potongan += $d->total_potongan;
                
                $no++;
                $row++;
            }
        }
        
        // ==================== FOOTER TOTAL ====================
        $sheet->mergeCells('A'.$row.':E'.$row);
        $sheet->setCellValue('A'.$row, 'TOTAL');
        $sheet->setCellValue('F'.$row, $total_kerja);
        $sheet->setCellValue('G'.$row, $total_sakit);
        $sheet->setCellValue('H'.$row, $total_izin);
        $sheet->setCellValue('I'.$row, $total_alpha);
        $sheet->setCellValue('J'.$row, $total_libur_massal);
        $sheet->setCellValue('K'.$row, $total_omset);
        $sheet->setCellValue('L'.$row, $total_bonus_omset);
        $sheet->setCellValue('M'.$row, $total_libur_digunakan);
        $sheet->setCellValue('N'.$row, $total_sisa_jatah);
        $sheet->setCellValue('O'.$row, $total_bonus_tidak_libur);
        $sheet->setCellValue('P'.$row, $total_potongan);
        
        // Style Footer
        $footerStyle = [
            'font' => ['bold' => true],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E9ECEF']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]]
        ];
        $sheet->getStyle('A'.$row.':P'.$row)->applyFromArray($footerStyle);
        $sheet->getStyle('K'.$row.':L'.$row)->getNumberFormat()->setFormatCode('#,##0');
        $sheet->getStyle('O'.$row.':P'.$row)->getNumberFormat()->setFormatCode('#,##0');
        
        // ==================== LEGEND ====================
        $legendRow = $row + 2;
        $sheet->setCellValue('A'.$legendRow, 'Keterangan:');
        $sheet->getStyle('A'.$legendRow)->getFont()->setBold(true);
        
        $legendRow++;
        $sheet->setCellValue('A'.$legendRow, '• Jatah Libur: 2 hari/bulan (Sakit + Izin)');
        $legendRow++;
        $sheet->setCellValue('A'.$legendRow, '• Libur Massal: Tidak mengurangi jatah libur');
        $legendRow++;
        $sheet->setCellValue('A'.$legendRow, '• Bonus Tidak Libur: Rp 25.000/hari sisa jatah (max Rp 50.000)');
        $legendRow++;
        $sheet->setCellValue('A'.$legendRow, '• Potongan: Rp 25.000/hari melebihi jatah + Rp 25.000/hari alpha');
        
        // ==================== BORDER DATA ====================
        $dataStyle = [
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER]
        ];
        $sheet->getStyle('A10:P'.$row)->applyFromArray($dataStyle);
        
        // Center align untuk kolom tertentu
        $sheet->getStyle('A10:A'.$row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('B10:B'.$row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('F10:J'.$row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('M10:N'.$row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('K10:L'.$row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle('O10:P'.$row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        
        // ==================== TANDA TANGAN ====================
        $signRow = $legendRow + 3;
        $sheet->setCellValue('L'.$signRow, 'Surabaya, ' . date('d') . ' ' . $nama_bulan[(int)date('m')] . ' ' . date('Y'));
        $sheet->mergeCells('L'.$signRow.':P'.$signRow);
        $sheet->getStyle('L'.$signRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        
        $signRow++;
        $sheet->setCellValue('L'.$signRow, 'Mengetahui,');
        $sheet->mergeCells('L'.$signRow.':P'.$signRow);
        $sheet->getStyle('L'.$signRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        
        $signRow += 4;
        $sheet->setCellValue('L'.$signRow, '(...................................)');
        $sheet->mergeCells('L'.$signRow.':P'.$signRow);
        $sheet->getStyle('L'.$signRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        
        $signRow++;
        $sheet->setCellValue('L'.$signRow, 'HRD Manager');
        $sheet->mergeCells('L'.$signRow.':P'.$signRow);
        $sheet->getStyle('L'.$signRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        
        // ==================== COLUMN WIDTH ====================
        $sheet->getColumnDimension('A')->setWidth(5);
        $sheet->getColumnDimension('B')->setWidth(12);
        $sheet->getColumnDimension('C')->setWidth(22);
        $sheet->getColumnDimension('D')->setWidth(12);
        $sheet->getColumnDimension('E')->setWidth(14);
        $sheet->getColumnDimension('F')->setWidth(7);
        $sheet->getColumnDimension('G')->setWidth(7);
        $sheet->getColumnDimension('H')->setWidth(7);
        $sheet->getColumnDimension('I')->setWidth(7);
        $sheet->getColumnDimension('J')->setWidth(9);
        $sheet->getColumnDimension('K')->setWidth(14);
        $sheet->getColumnDimension('L')->setWidth(12);
        $sheet->getColumnDimension('M')->setWidth(10);
        $sheet->getColumnDimension('N')->setWidth(7);
        $sheet->getColumnDimension('O')->setWidth(14);
        $sheet->getColumnDimension('P')->setWidth(14);
        
        // ==================== OUTPUT ====================
        $filename = 'Rekap_Kehadiran_' . $nama_bulan[(int)$bulan] . '_' . $tahun . '.xlsx';
        
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="' . $filename . '"');
        header('Cache-Control: max-age=0');
        
        $writer = new Xlsx($spreadsheet);
        $writer->save('php://output');
        exit;
    }
    
    /**
     * Print rekap kehadiran
     * UPDATED: Includes new leave calculation data
     */
    public function print_rekap() {
        $bulan = $this->input->get('bulan') ?: date('m');
        $tahun = $this->input->get('tahun') ?: date('Y');
        $divisi_id = $this->input->get('divisi_id');
        
        $data['rekap'] = $this->Kehadiran_model->get_rekap_bulanan($bulan, $tahun, $divisi_id);
        $data['bulan'] = $bulan;
        $data['tahun'] = $tahun;
        $data['title'] = 'Rekap Kehadiran ' . $this->get_nama_bulan($bulan) . ' ' . $tahun;
        
        // Statistics
        $data['stats'] = $this->Kehadiran_model->get_statistics($bulan, $tahun);
        
        // Libur massal info
        $data['libur_massal_count'] = $this->Kehadiran_model->count_libur_massal($bulan, $tahun);
        $data['libur_massal_list'] = $this->Kehadiran_model->get_libur_massal($bulan, $tahun);
        
        $this->load->view('kehadiran/print_rekap', $data);
    }
    
    /**
     * Helper: Get nama bulan
     */
    private function get_nama_bulan($bulan) {
        $nama_bulan = [
            '01' => 'Januari', '02' => 'Februari', '03' => 'Maret',
            '04' => 'April', '05' => 'Mei', '06' => 'Juni',
            '07' => 'Juli', '08' => 'Agustus', '09' => 'September',
            '10' => 'Oktober', '11' => 'November', '12' => 'Desember'
        ];
        return $nama_bulan[str_pad($bulan, 2, '0', STR_PAD_LEFT)] ?? '';
    }
    
    /**
     * Log aktivitas
     */
    private function log_activity($action, $table, $record_id, $description) {
        $data = [
            'user_id' => $this->session->userdata('user_id'),
            'action' => $action,
            'table_name' => $table,
            'record_id' => $record_id,
            'description' => $description,
            'ip_address' => $this->input->ip_address(),
            'user_agent' => $this->input->user_agent()
        ];
        
        $this->db->insert('activity_logs', $data);
    }
}