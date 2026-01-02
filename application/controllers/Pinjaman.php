<?php
// ============================================
// FILE: application/controllers/Pinjaman.php
// Controller untuk Manajemen Pinjaman Karyawan
// VERSI DIPERBAIKI
// ============================================

defined('BASEPATH') OR exit('No direct script access allowed');

class Pinjaman extends CI_Controller {
    
    public function __construct() {
        parent::__construct();
        
        // Cek login
        if (!$this->session->userdata('logged_in')) {
            redirect('auth');
        }
        
        // Load model
        $this->load->model('Pinjaman_model');
        $this->load->model('Karyawan_model');
        
        // Load library
        $this->load->library('form_validation');
    }
    
    // ============================================
    // HELPER: Cek akses role
    // Mendukung berbagai nama session dan case-insensitive
    // ============================================
    private function _cek_akses($allowed_roles = ['owner', 'admin']) {
        // Coba berbagai kemungkinan nama session untuk role
        $role = $this->session->userdata('role') 
             ?: $this->session->userdata('level')
             ?: $this->session->userdata('user_role')
             ?: $this->session->userdata('user_level')
             ?: $this->session->userdata('tipe_user')
             ?: '';
        
        // Convert ke lowercase untuk perbandingan case-insensitive
        $role = strtolower(trim($role));
        
        // Tambahkan variasi nama role yang umum
        $allowed_roles_lower = array_map('strtolower', $allowed_roles);
        
        // Tambahkan variasi umum
        if (in_array('owner', $allowed_roles_lower)) {
            $allowed_roles_lower = array_merge($allowed_roles_lower, ['superadmin', 'super_admin', 'super admin', 'pemilik']);
        }
        if (in_array('admin', $allowed_roles_lower)) {
            $allowed_roles_lower = array_merge($allowed_roles_lower, ['administrator']);
        }
        
        if (!in_array($role, $allowed_roles_lower)) {
            $this->session->set_flashdata('error', 'Anda tidak memiliki akses untuk fitur ini.');
            redirect('dashboard');
            return false;
        }
        return true;
    }
    
    // ============================================
    // HELPER: Get current user role (untuk debugging)
    // ============================================
    private function _get_user_role() {
        return $this->session->userdata('role') 
            ?: $this->session->userdata('level')
            ?: $this->session->userdata('user_role')
            ?: $this->session->userdata('user_level')
            ?: $this->session->userdata('tipe_user')
            ?: 'unknown';
    }
    
    // ============================================
    // HELPER: Bersihkan format angka dari input
    // Mengubah "1.000.000" menjadi "1000000"
    // ============================================
    private function _clean_number($value) {
        if (empty($value)) return 0;
        // Hapus titik sebagai pemisah ribuan
        $clean = str_replace('.', '', $value);
        // Hapus koma jika ada (untuk desimal)
        $clean = str_replace(',', '.', $clean);
        return (float) $clean;
    }
    
    // ============================================
    // HELPER: Get List Bulan
    // ============================================
    private function _get_bulan_list() {
        return [
            1 => 'Januari',
            2 => 'Februari',
            3 => 'Maret',
            4 => 'April',
            5 => 'Mei',
            6 => 'Juni',
            7 => 'Juli',
            8 => 'Agustus',
            9 => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Desember'
        ];
    }
    
    // ============================================
    // HELPER: Regenerate Cicilan
    // Digunakan saat update pinjaman yang mengubah jumlah/cicilan
    // ============================================
    private function _regenerate_cicilan($pinjaman) {
        
        $jumlah_pinjaman = (float) $pinjaman->jumlah_pinjaman;
        $jumlah_cicilan = (int) $pinjaman->jumlah_cicilan;
        $bulan_mulai = (int) $pinjaman->bulan_mulai_potong;
        $tahun_mulai = (int) $pinjaman->tahun_mulai_potong;
        
        // Hitung cicilan per bulan (pembulatan ke bawah)
        $cicilan_per_bulan = floor($jumlah_pinjaman / $jumlah_cicilan);
        // Sisa pembulatan akan ditambahkan ke cicilan terakhir
        $sisa_pembulatan = $jumlah_pinjaman - ($cicilan_per_bulan * $jumlah_cicilan);
        
        $bulan_current = $bulan_mulai;
        $tahun_current = $tahun_mulai;
        
        for ($i = 1; $i <= $jumlah_cicilan; $i++) {
            
            $jumlah = $cicilan_per_bulan;
            // Tambahkan sisa pembulatan ke cicilan terakhir
            if ($i == $jumlah_cicilan && $sisa_pembulatan > 0) {
                $jumlah += $sisa_pembulatan;
            }
            
            $data_potongan = [
                'karyawan_id' => $pinjaman->karyawan_id,
                'pinjaman_id' => $pinjaman->id,
                'bulan' => $bulan_current,
                'tahun' => $tahun_current,
                'jenis_potongan' => 'pinjaman',
                'jumlah' => $jumlah,
                'keterangan' => "Cicilan {$i}/{$jumlah_cicilan} - {$pinjaman->kode_pinjaman}" . 
                               ($pinjaman->keperluan ? " ({$pinjaman->keperluan})" : ""),
                'cicilan_ke' => $i,
                'total_cicilan' => $jumlah_cicilan,
                'created_by' => $this->session->userdata('user_id'),
                'created_at' => date('Y-m-d H:i:s')
            ];
            
            $this->db->insert('potongan', $data_potongan);
            
            // Increment bulan
            $bulan_current++;
            if ($bulan_current > 12) {
                $bulan_current = 1;
                $tahun_current++;
            }
        }
    }
    
    /**
     * Halaman Utama - List Pinjaman
     */
    public function index() {
        
        // Get filter dari query string
        $filter = [
            'status' => $this->input->get('status'),
            'karyawan_id' => $this->input->get('karyawan_id'),
            'divisi_id' => $this->input->get('divisi_id'),
            'tahun' => $this->input->get('tahun') ?: date('Y'),
            'search' => $this->input->get('search'),
            'sort' => $this->input->get('sort') ?: 'terbaru'
        ];
        
        // Get data
        $data['pinjaman_list'] = $this->Pinjaman_model->get_all($filter);
        $data['statistik'] = $this->Pinjaman_model->get_statistik(['tahun' => $filter['tahun']]);
        
        // Get dropdown data untuk filter
        $data['karyawan_dropdown'] = $this->Pinjaman_model->get_karyawan_dropdown();
        $data['divisi_dropdown'] = $this->db->get('divisi')->result();
        
        // Current filter
        $data['filter'] = $filter;
        
        // Page info
        $data['page_title'] = 'Data Pinjaman Karyawan';
        $data['page_icon'] = 'fas fa-hand-holding-usd';
        $data['breadcrumb'] = ['Pinjaman & Potongan', 'Data Pinjaman'];
        
        // Load view
        $this->load->view('templates/header', $data);
        $this->load->view('pinjaman/index', $data);
        $this->load->view('templates/footer');
    }
    
    /**
     * Halaman Tambah Pinjaman
     */
    public function tambah() {
        
        // Get dropdown karyawan
        $data['karyawan_dropdown'] = $this->Pinjaman_model->get_karyawan_dropdown();
        
        // Default values
        $data['bulan_list'] = $this->_get_bulan_list();
        $data['tahun_list'] = range(date('Y'), date('Y') + 2);
        
        // Page info
        $data['page_title'] = 'Tambah Pinjaman Baru';
        $data['page_icon'] = 'fas fa-plus-circle';
        $data['breadcrumb'] = [
            ['title' => 'Data Pinjaman', 'url' => base_url('pinjaman')],
            'Tambah Pinjaman'
        ];
        
        // Load view
        $this->load->view('templates/header', $data);
        $this->load->view('pinjaman/tambah', $data);
        $this->load->view('templates/footer');
    }
    
    /**
     * Proses Simpan Pinjaman Baru
     */
    public function simpan() {
        
        // =============================================
        // PERBAIKAN: Bersihkan input angka SEBELUM validasi
        // =============================================
        $jumlah_pinjaman_raw = $this->input->post('jumlah_pinjaman');
        $jumlah_pinjaman_clean = $this->_clean_number($jumlah_pinjaman_raw);
        
        // Set ulang ke $_POST agar validasi bisa berjalan
        $_POST['jumlah_pinjaman'] = $jumlah_pinjaman_clean;
        
        // Validasi
        $this->form_validation->set_rules('karyawan_id', 'Karyawan', 'required|numeric');
        $this->form_validation->set_rules('tanggal_pinjam', 'Tanggal Pinjam', 'required');
        $this->form_validation->set_rules('jumlah_pinjaman', 'Jumlah Pinjaman', 'required|numeric|greater_than[0]');
        $this->form_validation->set_rules('jumlah_cicilan', 'Jumlah Cicilan', 'required|numeric|greater_than[0]|less_than_equal_to[24]');
        $this->form_validation->set_rules('bulan_mulai_potong', 'Bulan Mulai Potong', 'required|numeric|greater_than[0]|less_than_equal_to[12]');
        $this->form_validation->set_rules('tahun_mulai_potong', 'Tahun Mulai Potong', 'required|numeric|greater_than_equal_to[' . date('Y') . ']');
        
        // Custom error messages
        $this->form_validation->set_message('required', '{field} wajib diisi');
        $this->form_validation->set_message('numeric', '{field} harus berupa angka');
        $this->form_validation->set_message('greater_than', '{field} harus lebih dari {param}');
        
        if ($this->form_validation->run() === FALSE) {
            $this->session->set_flashdata('error', validation_errors());
            redirect('pinjaman/tambah');
            return;
        }
        
        // Validasi tanggal format
        $tanggal_pinjam = $this->input->post('tanggal_pinjam');
        if (!$this->_validasi_tanggal($tanggal_pinjam)) {
            $this->session->set_flashdata('error', 'Format tanggal pinjam tidak valid.');
            redirect('pinjaman/tambah');
            return;
        }
        
        // Prepare data
        $data = [
            'karyawan_id' => $this->input->post('karyawan_id'),
            'tanggal_pinjam' => $tanggal_pinjam,
            'jumlah_pinjaman' => $jumlah_pinjaman_clean,
            'keperluan' => $this->input->post('keperluan'),
            'jumlah_cicilan' => $this->input->post('jumlah_cicilan'),
            'bulan_mulai_potong' => $this->input->post('bulan_mulai_potong'),
            'tahun_mulai_potong' => $this->input->post('tahun_mulai_potong'),
            'created_by' => $this->session->userdata('user_id')
        ];
        
        try {
            $pinjaman_id = $this->Pinjaman_model->tambah_pinjaman($data);
            
            if ($pinjaman_id) {
                $pinjaman = $this->Pinjaman_model->get_by_id($pinjaman_id);
                $this->session->set_flashdata('success', 
                    "Pinjaman {$pinjaman->kode_pinjaman} berhasil ditambahkan. " .
                    "Cicilan otomatis di-generate ke tabel potongan."
                );
                redirect('pinjaman/detail/' . $pinjaman_id);
            } else {
                $this->session->set_flashdata('error', 'Gagal menyimpan pinjaman. Silakan coba lagi.');
                redirect('pinjaman/tambah');
            }
        } catch (Exception $e) {
            log_message('error', 'Pinjaman simpan error: ' . $e->getMessage());
            $this->session->set_flashdata('error', 'Terjadi kesalahan: ' . $e->getMessage());
            redirect('pinjaman/tambah');
        }
    }
    
    /**
     * Helper: Validasi format tanggal
     */
    private function _validasi_tanggal($tanggal) {
        if (empty($tanggal)) return false;
        $d = DateTime::createFromFormat('Y-m-d', $tanggal);
        return $d && $d->format('Y-m-d') === $tanggal;
    }
    
    /**
     * Halaman Detail Pinjaman
     */
    public function detail($id) {
        
        // Validasi ID
        if (!is_numeric($id) || $id <= 0) {
            $this->session->set_flashdata('error', 'ID pinjaman tidak valid.');
            redirect('pinjaman');
            return;
        }
        
        $data['pinjaman'] = $this->Pinjaman_model->get_by_id($id);
        
        if (!$data['pinjaman']) {
            $this->session->set_flashdata('error', 'Pinjaman tidak ditemukan.');
            redirect('pinjaman');
            return;
        }
        
        // Ambil riwayat cicilan dari tabel potongan
        $data['pinjaman']->riwayat_cicilan = $this->_get_riwayat_cicilan($id);
        
        // Page info
        $data['page_title'] = 'Detail Pinjaman ' . $data['pinjaman']->kode_pinjaman;
        $data['page_icon'] = 'fas fa-file-invoice-dollar';
        $data['breadcrumb'] = [
            ['title' => 'Data Pinjaman', 'url' => base_url('pinjaman')],
            'Detail Pinjaman'
        ];
        
        // Load view
        $this->load->view('templates/header', $data);
        $this->load->view('pinjaman/detail', $data);
        $this->load->view('templates/footer');
    }
    
    /**
     * Helper: Get Riwayat Cicilan
     */
    private function _get_riwayat_cicilan($pinjaman_id) {
        $this->db->select('p.*, 
                          pg.status as status_gaji,
                          pg.tanggal_bayar');
        $this->db->from('potongan p');
        $this->db->join('penggajian pg', 'pg.karyawan_id = p.karyawan_id AND pg.bulan = p.bulan AND pg.tahun = p.tahun', 'left');
        $this->db->where('p.pinjaman_id', $pinjaman_id);
        $this->db->where('p.jenis_potongan', 'pinjaman');
        $this->db->order_by('p.tahun', 'ASC');
        $this->db->order_by('p.bulan', 'ASC');
        
        return $this->db->get()->result();
    }
    
    /**
     * Halaman Edit Pinjaman
     */
    public function edit($id) {
        
        // Validasi ID
        if (!is_numeric($id) || $id <= 0) {
            $this->session->set_flashdata('error', 'ID pinjaman tidak valid.');
            redirect('pinjaman');
            return;
        }
        
        $data['pinjaman'] = $this->Pinjaman_model->get_by_id($id);
        
        if (!$data['pinjaman']) {
            $this->session->set_flashdata('error', 'Pinjaman tidak ditemukan.');
            redirect('pinjaman');
            return;
        }
        
        // Cek apakah bisa diedit
        if ($data['pinjaman']->cicilan_terbayar > 0) {
            $this->session->set_flashdata('error', 'Pinjaman yang sudah ada pembayaran tidak bisa diedit.');
            redirect('pinjaman/detail/' . $id);
            return;
        }
        
        // Get dropdown
        $data['karyawan_dropdown'] = $this->Pinjaman_model->get_karyawan_dropdown();
        $data['bulan_list'] = $this->_get_bulan_list();
        $data['tahun_list'] = range(date('Y'), date('Y') + 2);
        
        // Page info
        $data['page_title'] = 'Edit Pinjaman ' . $data['pinjaman']->kode_pinjaman;
        $data['page_icon'] = 'fas fa-edit';
        $data['breadcrumb'] = [
            ['title' => 'Data Pinjaman', 'url' => base_url('pinjaman')],
            'Edit Pinjaman'
        ];
        
        // Load view
        $this->load->view('templates/header', $data);
        $this->load->view('pinjaman/edit', $data);
        $this->load->view('templates/footer');
    }
    
    /**
     * Proses Update Pinjaman
     */
    public function update($id) {
        
        // Validasi ID
        if (!is_numeric($id) || $id <= 0) {
            $this->session->set_flashdata('error', 'ID pinjaman tidak valid.');
            redirect('pinjaman');
            return;
        }
        
        // Bersihkan input angka
        $jumlah_pinjaman_clean = $this->_clean_number($this->input->post('jumlah_pinjaman'));
        $_POST['jumlah_pinjaman'] = $jumlah_pinjaman_clean;
        
        // Validasi
        $this->form_validation->set_rules('tanggal_pinjam', 'Tanggal Pinjam', 'required');
        $this->form_validation->set_rules('jumlah_pinjaman', 'Jumlah Pinjaman', 'required|numeric|greater_than[0]');
        $this->form_validation->set_rules('jumlah_cicilan', 'Jumlah Cicilan', 'required|numeric|greater_than[0]|less_than_equal_to[24]');
        $this->form_validation->set_rules('bulan_mulai_potong', 'Bulan Mulai Potong', 'required|numeric|greater_than[0]|less_than_equal_to[12]');
        $this->form_validation->set_rules('tahun_mulai_potong', 'Tahun Mulai Potong', 'required|numeric');
        
        if ($this->form_validation->run() === FALSE) {
            $this->session->set_flashdata('error', validation_errors());
            redirect('pinjaman/edit/' . $id);
            return;
        }
        
        try {
            // Get pinjaman lama
            $pinjaman_lama = $this->Pinjaman_model->get_by_id($id);
            
            if (!$pinjaman_lama) {
                $this->session->set_flashdata('error', 'Pinjaman tidak ditemukan.');
                redirect('pinjaman');
                return;
            }
            
            // Double check - tidak bisa edit jika sudah ada pembayaran
            if ($pinjaman_lama->cicilan_terbayar > 0) {
                $this->session->set_flashdata('error', 'Pinjaman yang sudah ada pembayaran tidak bisa diedit.');
                redirect('pinjaman/detail/' . $id);
                return;
            }
            
            // Prepare data
            $data = [
                'tanggal_pinjam' => $this->input->post('tanggal_pinjam'),
                'jumlah_pinjaman' => $jumlah_pinjaman_clean,
                'keperluan' => $this->input->post('keperluan'),
                'jumlah_cicilan' => $this->input->post('jumlah_cicilan'),
                'bulan_mulai_potong' => $this->input->post('bulan_mulai_potong'),
                'tahun_mulai_potong' => $this->input->post('tahun_mulai_potong')
            ];
            
            // Cek apakah jumlah atau cicilan berubah
            $perlu_regenerate = ($data['jumlah_pinjaman'] != $pinjaman_lama->jumlah_pinjaman) ||
                               ($data['jumlah_cicilan'] != $pinjaman_lama->jumlah_cicilan) ||
                               ($data['bulan_mulai_potong'] != $pinjaman_lama->bulan_mulai_potong) ||
                               ($data['tahun_mulai_potong'] != $pinjaman_lama->tahun_mulai_potong);
            
            if ($perlu_regenerate) {
                // Start transaction
                $this->db->trans_start();
                
                // Hapus cicilan lama dulu
                $this->db->where('pinjaman_id', $id);
                $this->db->delete('potongan');
                
                // Update data pinjaman
                $this->Pinjaman_model->update($id, $data);
                
                // Regenerate cicilan - gunakan method local
                $pinjaman_baru = $this->db->get_where('pinjaman', ['id' => $id])->row();
                $this->_regenerate_cicilan($pinjaman_baru);
                
                $this->db->trans_complete();
                
                if ($this->db->trans_status() === FALSE) {
                    throw new Exception('Gagal mengupdate pinjaman dan regenerate cicilan.');
                }
                
                $this->session->set_flashdata('success', 'Pinjaman berhasil diupdate dan cicilan di-generate ulang.');
            } else {
                // Update data saja
                $this->Pinjaman_model->update($id, $data);
                $this->session->set_flashdata('success', 'Pinjaman berhasil diupdate.');
            }
            
            redirect('pinjaman/detail/' . $id);
            
        } catch (Exception $e) {
            log_message('error', 'Pinjaman update error: ' . $e->getMessage());
            $this->session->set_flashdata('error', $e->getMessage());
            redirect('pinjaman/edit/' . $id);
        }
    }
    
    /**
     * Batalkan Pinjaman (POST only untuk keamanan)
     */
    public function batalkan($id) {
        
        // Validasi ID
        if (!is_numeric($id) || $id <= 0) {
            $this->session->set_flashdata('error', 'ID pinjaman tidak valid.');
            redirect('pinjaman');
            return;
        }
        
        try {
            $pinjaman = $this->Pinjaman_model->get_by_id($id);
            
            if (!$pinjaman) {
                $this->session->set_flashdata('error', 'Pinjaman tidak ditemukan.');
                redirect('pinjaman');
                return;
            }
            
            $this->Pinjaman_model->batalkan($id);
            $this->session->set_flashdata('success', "Pinjaman {$pinjaman->kode_pinjaman} berhasil dibatalkan.");
            
        } catch (Exception $e) {
            log_message('error', 'Pinjaman batalkan error: ' . $e->getMessage());
            $this->session->set_flashdata('error', $e->getMessage());
        }
        
        redirect('pinjaman');
    }
    
    /**
     * Hapus Pinjaman (yang sudah cancelled)
     */
    public function hapus($id) {
        
        // Validasi ID
        if (!is_numeric($id) || $id <= 0) {
            $this->session->set_flashdata('error', 'ID pinjaman tidak valid.');
            redirect('pinjaman');
            return;
        }
        
        try {
            $pinjaman = $this->Pinjaman_model->get_by_id($id);
            
            if (!$pinjaman) {
                $this->session->set_flashdata('error', 'Pinjaman tidak ditemukan.');
                redirect('pinjaman');
                return;
            }
            
            $this->Pinjaman_model->delete($id);
            $this->session->set_flashdata('success', "Pinjaman {$pinjaman->kode_pinjaman} berhasil dihapus permanen.");
            
        } catch (Exception $e) {
            log_message('error', 'Pinjaman hapus error: ' . $e->getMessage());
            $this->session->set_flashdata('error', $e->getMessage());
        }
        
        redirect('pinjaman');
    }
    
    /**
     * Pelunasan Langsung
     */
    public function lunasi($id) {
        
        // Validasi ID
        if (!is_numeric($id) || $id <= 0) {
            $this->session->set_flashdata('error', 'ID pinjaman tidak valid.');
            redirect('pinjaman');
            return;
        }
        
        try {
            $pinjaman = $this->Pinjaman_model->get_by_id($id);
            
            if (!$pinjaman) {
                $this->session->set_flashdata('error', 'Pinjaman tidak ditemukan.');
                redirect('pinjaman');
                return;
            }
            
            $this->Pinjaman_model->pelunasan_langsung($id);
            $this->session->set_flashdata('success', "Pinjaman {$pinjaman->kode_pinjaman} berhasil dilunasi. Sisa cicilan telah dihapus.");
            
        } catch (Exception $e) {
            log_message('error', 'Pinjaman lunasi error: ' . $e->getMessage());
            $this->session->set_flashdata('error', $e->getMessage());
        }
        
        redirect('pinjaman/detail/' . $id);
    }
    
    /**
     * Halaman Cicilan Bulan Ini
     */
    public function cicilan() {
        
        $bulan = $this->input->get('bulan') ?: date('n');
        $tahun = $this->input->get('tahun') ?: date('Y');
        
        // Validasi input
        $bulan = max(1, min(12, (int) $bulan));
        $tahun = max(2020, min(2030, (int) $tahun));
        
        $data['cicilan_list'] = $this->Pinjaman_model->get_cicilan_bulan_ini($bulan, $tahun);
        
        // Hitung total cicilan
        $data['total_cicilan'] = 0;
        foreach ($data['cicilan_list'] as $c) {
            $data['total_cicilan'] += $c->jumlah;
        }
        
        // Filter
        $data['bulan'] = $bulan;
        $data['tahun'] = $tahun;
        $data['bulan_list'] = $this->_get_bulan_list();
        $data['tahun_list'] = range(date('Y') - 1, date('Y') + 1);
        
        // Page info
        $data['page_title'] = 'Cicilan Pinjaman Bulan Ini';
        $data['page_icon'] = 'fas fa-calendar-alt';
        $data['breadcrumb'] = [
            ['title' => 'Data Pinjaman', 'url' => base_url('pinjaman')],
            'Cicilan Bulan Ini'
        ];
        
        // Load view
        $this->load->view('templates/header', $data);
        $this->load->view('pinjaman/cicilan', $data);
        $this->load->view('templates/footer');
    }
    
    /**
     * Halaman Laporan Pinjaman
     */
    public function laporan() {
        
        $tahun = $this->input->get('tahun') ?: date('Y');
        $tahun = max(2020, min(2030, (int) $tahun));
        
        // Get data
        $data['statistik'] = $this->Pinjaman_model->get_statistik(['tahun' => $tahun]);
        $data['summary_karyawan'] = $this->Pinjaman_model->get_summary_per_karyawan();
        $data['pinjaman_aktif'] = $this->Pinjaman_model->get_pinjaman_aktif();
        
        // Filter
        $data['tahun'] = $tahun;
        $data['tahun_list'] = range(date('Y') - 2, date('Y') + 1);
        
        // Page info
        $data['page_title'] = 'Laporan Pinjaman Karyawan';
        $data['page_icon'] = 'fas fa-chart-bar';
        $data['breadcrumb'] = [
            ['title' => 'Data Pinjaman', 'url' => base_url('pinjaman')],
            'Laporan Pinjaman'
        ];
        
        // Load view
        $this->load->view('templates/header', $data);
        $this->load->view('pinjaman/laporan', $data);
        $this->load->view('templates/footer');
    }
    
    /**
     * AJAX: Get Info Karyawan
     */
    public function ajax_get_karyawan_info() {
        
        // Set header JSON
        $this->output->set_content_type('application/json');
        
        $karyawan_id = $this->input->post('karyawan_id');
        
        if (empty($karyawan_id) || !is_numeric($karyawan_id)) {
            echo json_encode(['success' => false, 'message' => 'ID karyawan tidak valid']);
            return;
        }
        
        // Get info karyawan
        $this->db->select('k.*, d.nama_divisi, l.nama_lapak');
        $this->db->from('karyawan k');
        $this->db->join('divisi d', 'k.divisi_id = d.id', 'left');
        $this->db->join('penugasan_lapak pl', 'pl.karyawan_id = k.id AND pl.status = "aktif" AND pl.jenis_penugasan = "tetap"', 'left');
        $this->db->join('lapak l', 'pl.lapak_id = l.id', 'left');
        $this->db->where('k.id', $karyawan_id);
        $karyawan = $this->db->get()->row();
        
        if (!$karyawan) {
            echo json_encode(['success' => false, 'message' => 'Karyawan tidak ditemukan']);
            return;
        }
        
        // Get pinjaman aktif
        $pinjaman_aktif = $this->Pinjaman_model->get_pinjaman_aktif_karyawan($karyawan_id);
        $total_hutang = $this->Pinjaman_model->get_total_sisa_hutang($karyawan_id);
        
        echo json_encode([
            'success' => true,
            'karyawan' => $karyawan,
            'pinjaman_aktif' => $pinjaman_aktif,
            'total_hutang' => $total_hutang,
            'jumlah_pinjaman_aktif' => count($pinjaman_aktif)
        ]);
    }
    
    /**
     * AJAX: Hitung Preview Cicilan
     */
    public function ajax_preview_cicilan() {
        
        // Set header JSON
        $this->output->set_content_type('application/json');
        
        // Bersihkan input
        $jumlah_pinjaman = $this->_clean_number($this->input->post('jumlah_pinjaman'));
        $jumlah_cicilan = (int) $this->input->post('jumlah_cicilan');
        $bulan_mulai = (int) $this->input->post('bulan_mulai');
        $tahun_mulai = (int) $this->input->post('tahun_mulai');
        
        if ($jumlah_pinjaman <= 0 || $jumlah_cicilan <= 0) {
            echo json_encode(['success' => false, 'message' => 'Data tidak valid']);
            return;
        }
        
        // Validasi range
        if ($jumlah_cicilan > 24) {
            echo json_encode(['success' => false, 'message' => 'Maksimal 24 cicilan']);
            return;
        }
        
        if ($bulan_mulai < 1 || $bulan_mulai > 12) {
            echo json_encode(['success' => false, 'message' => 'Bulan tidak valid']);
            return;
        }
        
        $cicilan_per_bulan = floor($jumlah_pinjaman / $jumlah_cicilan);
        $sisa_pembulatan = $jumlah_pinjaman - ($cicilan_per_bulan * $jumlah_cicilan);
        
        $preview = [];
        $bulan_current = $bulan_mulai;
        $tahun_current = $tahun_mulai;
        $nama_bulan = $this->_get_bulan_list();
        
        for ($i = 1; $i <= $jumlah_cicilan; $i++) {
            $jumlah = $cicilan_per_bulan;
            if ($i == $jumlah_cicilan && $sisa_pembulatan > 0) {
                $jumlah += $sisa_pembulatan;
            }
            
            $preview[] = [
                'cicilan_ke' => $i,
                'bulan' => $nama_bulan[$bulan_current],
                'tahun' => $tahun_current,
                'jumlah' => $jumlah,
                'jumlah_formatted' => 'Rp ' . number_format($jumlah, 0, ',', '.')
            ];
            
            $bulan_current++;
            if ($bulan_current > 12) {
                $bulan_current = 1;
                $tahun_current++;
            }
        }
        
        echo json_encode([
            'success' => true,
            'cicilan_per_bulan' => $cicilan_per_bulan,
            'cicilan_per_bulan_formatted' => 'Rp ' . number_format($cicilan_per_bulan, 0, ',', '.'),
            'preview' => $preview
        ]);
    }
    
    /**
     * Export Excel
     */
    public function export_excel() {
        
        $filter = [
            'status' => $this->input->get('status'),
            'tahun' => $this->input->get('tahun') ?: date('Y')
        ];
        
        $pinjaman_list = $this->Pinjaman_model->get_all($filter);
        
        // Generate CSV (simple export)
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=pinjaman_' . date('Ymd_His') . '.csv');
        
        $output = fopen('php://output', 'w');
        
        // BOM for Excel UTF-8
        fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
        
        // Header
        fputcsv($output, [
            'No', 'Kode Pinjaman', 'NIK', 'Nama Karyawan', 'Divisi', 'Lapak',
            'Tanggal Pinjam', 'Jumlah Pinjaman', 'Keperluan', 'Jumlah Cicilan',
            'Cicilan/Bulan', 'Total Terbayar', 'Sisa Pinjaman', 'Cicilan Terbayar', 'Status'
        ], ';');
        
        // Data
        $no = 1;
        foreach ($pinjaman_list as $p) {
            fputcsv($output, [
                $no++,
                $p->kode_pinjaman,
                $p->nik,
                $p->nama_karyawan,
                $p->nama_divisi ?? '-',
                $p->nama_lapak ?? '-',
                $p->tanggal_pinjam,
                $p->jumlah_pinjaman,
                $p->keperluan ?? '-',
                $p->jumlah_cicilan,
                $p->cicilan_per_bulan,
                $p->total_terbayar,
                $p->sisa_pinjaman,
                $p->cicilan_terbayar . '/' . $p->jumlah_cicilan,
                strtoupper($p->status)
            ], ';');
        }
        
        fclose($output);
        exit;
    }
    
    /**
     * Export Cicilan Bulanan ke Excel
     */
    public function export_cicilan() {
        
        $bulan = $this->input->get('bulan') ?: date('n');
        $tahun = $this->input->get('tahun') ?: date('Y');
        
        // Validasi input
        $bulan = max(1, min(12, (int) $bulan));
        $tahun = max(2020, min(2030, (int) $tahun));
        
        $cicilan_list = $this->Pinjaman_model->get_cicilan_bulan_ini($bulan, $tahun);
        
        $bulan_nama = $this->_get_bulan_list();
        
        // Generate CSV
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=cicilan_' . $bulan_nama[$bulan] . '_' . $tahun . '.csv');
        
        $output = fopen('php://output', 'w');
        
        // BOM for Excel UTF-8
        fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
        
        // Header
        fputcsv($output, [
            'No', 'NIK', 'Nama Karyawan', 'Divisi', 'Lapak',
            'Kode Pinjaman', 'Keperluan', 'Cicilan Ke', 'Total Cicilan',
            'Jumlah Cicilan', 'Sisa Hutang'
        ], ';');
        
        // Data
        $no = 1;
        $total = 0;
        foreach ($cicilan_list as $c) {
            fputcsv($output, [
                $no++,
                $c->nik ?? '-',
                $c->nama_karyawan ?? '-',
                $c->nama_divisi ?? '-',
                $c->nama_lapak ?? '-',
                $c->kode_pinjaman ?? '-',
                $c->keperluan ?? '-',
                $c->cicilan_ke ?? 0,
                $c->total_cicilan ?? 0,
                $c->jumlah ?? 0,
                $c->sisa_pinjaman ?? 0
            ], ';');
            $total += ($c->jumlah ?? 0);
        }
        
        // Total row
        fputcsv($output, [
            '', '', '', '', '', '', '', '', 'TOTAL:', $total, ''
        ], ';');
        
        fclose($output);
        exit;
    }
    
    /**
     * Print Slip Pinjaman
     */
    public function print_slip($id) {
        
        // Validasi ID
        if (!is_numeric($id) || $id <= 0) {
            $this->session->set_flashdata('error', 'ID pinjaman tidak valid.');
            redirect('pinjaman');
            return;
        }
        
        $data['pinjaman'] = $this->Pinjaman_model->get_by_id($id);
        
        if (!$data['pinjaman']) {
            $this->session->set_flashdata('error', 'Pinjaman tidak ditemukan.');
            redirect('pinjaman');
            return;
        }
        
        $data['page_title'] = 'Slip Pinjaman ' . $data['pinjaman']->kode_pinjaman;
        
        $this->load->view('pinjaman/print_slip', $data);
    }
}