<?php
/**
 * FILE TEST DEBUG
 * Simpan sebagai: application/controllers/Test_debug.php
 * Akses: http://localhost/payroll_nasicokot/test_debug
 */

defined('BASEPATH') OR exit('No direct script access allowed');

class Test_debug extends CI_Controller {
    
    public function __construct() {
        parent::__construct();
        $this->load->database();
    }
    
    public function index() {
        echo "<h2>Debug Karyawan Penjual</h2>";
        echo "<style>
            body { font-family: Arial; padding: 20px; }
            table { border-collapse: collapse; margin: 10px 0; width: 100%; }
            th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
            th { background: #4CAF50; color: white; }
            .success { color: green; font-weight: bold; }
            .error { color: red; font-weight: bold; }
            pre { background: #f4f4f4; padding: 10px; overflow-x: auto; }
        </style>";
        
        // ============================================
        // TEST 1: Query langsung ke database
        // ============================================
        echo "<h3>1. Query Langsung (Raw SQL)</h3>";
        
        $sql = "SELECT k.id, k.nik, k.nama_lengkap, k.status, k.divisi_id, d.kode_divisi, d.nama_divisi 
                FROM karyawan k 
                INNER JOIN divisi d ON k.divisi_id = d.id 
                WHERE d.kode_divisi = 'PNJ' 
                AND k.status = 'aktif'
                ORDER BY k.nama_lengkap ASC";
        
        echo "<pre>" . $sql . "</pre>";
        
        $result = $this->db->query($sql)->result();
        
        if (!empty($result)) {
            echo "<p class='success'>✓ Ditemukan " . count($result) . " karyawan penjual</p>";
            echo "<table>";
            echo "<tr><th>ID</th><th>NIK</th><th>Nama</th><th>Status</th><th>Divisi ID</th><th>Kode Divisi</th></tr>";
            foreach ($result as $r) {
                echo "<tr>";
                echo "<td>{$r->id}</td>";
                echo "<td>{$r->nik}</td>";
                echo "<td>{$r->nama_lengkap}</td>";
                echo "<td>{$r->status}</td>";
                echo "<td>{$r->divisi_id}</td>";
                echo "<td>{$r->kode_divisi}</td>";
                echo "</tr>";
            }
            echo "</table>";
        } else {
            echo "<p class='error'>✗ Tidak ada data</p>";
        }
        
        // ============================================
        // TEST 2: Query Builder
        // ============================================
        echo "<h3>2. Query Builder (Active Record)</h3>";
        
        $this->db->select('k.id, k.nik, k.nama_lengkap, k.foto, d.kode_divisi, d.nama_divisi');
        $this->db->from('karyawan k');
        $this->db->join('divisi d', 'k.divisi_id = d.id', 'inner');
        $this->db->where('d.kode_divisi', 'PNJ');
        $this->db->where('k.status', 'aktif');
        $this->db->order_by('k.nama_lengkap', 'ASC');
        
        $result2 = $this->db->get()->result();
        $last_query = $this->db->last_query();
        
        echo "<pre>" . $last_query . "</pre>";
        
        if (!empty($result2)) {
            echo "<p class='success'>✓ Ditemukan " . count($result2) . " karyawan penjual</p>";
            echo "<table>";
            echo "<tr><th>ID</th><th>NIK</th><th>Nama</th><th>Kode Divisi</th><th>Nama Divisi</th></tr>";
            foreach ($result2 as $r) {
                echo "<tr>";
                echo "<td>{$r->id}</td>";
                echo "<td>{$r->nik}</td>";
                echo "<td>{$r->nama_lengkap}</td>";
                echo "<td>{$r->kode_divisi}</td>";
                echo "<td>{$r->nama_divisi}</td>";
                echo "</tr>";
            }
            echo "</table>";
        } else {
            echo "<p class='error'>✗ Tidak ada data</p>";
        }
        
        // ============================================
        // TEST 3: Load Model dan test method
        // ============================================
        echo "<h3>3. Test via Model (Bonus_bulanan_model)</h3>";
        
        // Cek apakah model ada
        $model_path = APPPATH . 'models/Bonus_bulanan_model.php';
        if (file_exists($model_path)) {
            echo "<p class='success'>✓ File model ada: " . $model_path . "</p>";
            
            $this->load->model('Bonus_bulanan_model');
            
            // Cek apakah method ada
            if (method_exists($this->Bonus_bulanan_model, 'get_karyawan_penjual')) {
                echo "<p class='success'>✓ Method get_karyawan_penjual() ada</p>";
                
                $result3 = $this->Bonus_bulanan_model->get_karyawan_penjual();
                
                if (!empty($result3)) {
                    echo "<p class='success'>✓ Hasil: " . count($result3) . " karyawan</p>";
                    echo "<table>";
                    echo "<tr><th>ID</th><th>NIK</th><th>Nama</th></tr>";
                    foreach ($result3 as $r) {
                        echo "<tr>";
                        echo "<td>{$r->id}</td>";
                        echo "<td>{$r->nik}</td>";
                        echo "<td>{$r->nama_lengkap}</td>";
                        echo "</tr>";
                    }
                    echo "</table>";
                } else {
                    echo "<p class='error'>✗ Method mengembalikan array kosong!</p>";
                    echo "<p>Last Query: <pre>" . $this->db->last_query() . "</pre></p>";
                }
            } else {
                echo "<p class='error'>✗ Method get_karyawan_penjual() TIDAK ADA di model!</p>";
            }
        } else {
            echo "<p class='error'>✗ File model tidak ditemukan!</p>";
        }
        
        // ============================================
        // KESIMPULAN
        // ============================================
        echo "<h3>4. Kesimpulan & Solusi</h3>";
        echo "<div style='background: #fffde7; padding: 15px; border-radius: 5px;'>";
        
        if (!empty($result) && !empty($result2)) {
            echo "<p class='success'>✓ Database OK - Query berjalan dengan baik</p>";
            
            if (empty($result3)) {
                echo "<p class='error'>✗ Masalah ada di METHOD get_karyawan_penjual() di model</p>";
                echo "<p><strong>Solusi:</strong> Ganti method get_karyawan_penjual() di Bonus_bulanan_model.php dengan kode berikut:</p>";
                echo "<pre>
public function get_karyawan_penjual() {
    
    \$this->db->select('k.id, k.nik, k.nama_lengkap, k.foto, d.kode_divisi, d.nama_divisi');
    \$this->db->from('karyawan k');
    \$this->db->join('divisi d', 'k.divisi_id = d.id', 'inner');
    \$this->db->where('d.kode_divisi', 'PNJ');
    \$this->db->where('k.status', 'aktif');
    \$this->db->order_by('k.nama_lengkap', 'ASC');
    
    return \$this->db->get()->result();
}
</pre>";
            } else {
                echo "<p class='success'>✓ Semua berjalan dengan baik!</p>";
                echo "<p>Jika dropdown masih kosong, kemungkinan masalah ada di:</p>";
                echo "<ul>";
                echo "<li>Controller tidak mengirim data ke view</li>";
                echo "<li>View tidak menampilkan data dengan benar</li>";
                echo "</ul>";
            }
        } else {
            echo "<p class='error'>✗ Ada masalah dengan database atau query</p>";
        }
        
        echo "</div>";
    }
}