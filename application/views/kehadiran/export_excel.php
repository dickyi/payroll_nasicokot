<?php
/**
 * View: Export Excel untuk Rekap Kehadiran
 * File ini digunakan untuk export HTML-based Excel (alternatif dari PhpSpreadsheet)
 * 
 * @package     Payroll Nasi Cokot
 * @version     2.0 (Aligned with Kehadiran_model v3.0 & Controller v2.0)
 * 
 * CHANGELOG v2.0:
 * - Removed total_uang_bensin column (now calculated at payroll)
 * - Removed total_uang_bersih_alat column (removed from system)
 * - Removed total_lapak column (not in model output)
 * - Added nama_lapak column (from penugasan_lapak join)
 * - Added uang_bensin_bulanan calculation (jarak × rate × hari kerja)
 * - Fixed rekap_lapak fields: total_kerja → total_hari_kerja, rata_omset_harian → rata_omset
 * - Added kecamatan and total_karyawan to rekap lapak
 * 
 * Variables yang dibutuhkan:
 * - $data: Array hasil dari get_rekap_bulanan()
 * - $bulan: Bulan yang dipilih
 * - $tahun: Tahun yang dipilih
 * - $lapak (optional): Object lapak jika filter by lapak
 * - $rekap_lapak (optional): Array rekap per lapak dari get_rekap_per_lapak()
 * - $stats (optional): Object statistik dari get_statistics()
 */

defined('BASEPATH') OR exit('No direct script access allowed');

// Nama bulan dalam bahasa Indonesia
$nama_bulan = [
    '', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
    'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
];

// Initialize optional variables
$data = isset($data) ? $data : [];
$rekap_lapak = isset($rekap_lapak) ? $rekap_lapak : [];
$stats = isset($stats) ? $stats : null;
$lapak = isset($lapak) ? $lapak : null;
$bulan = isset($bulan) ? $bulan : date('m');
$tahun = isset($tahun) ? $tahun : date('Y');

// Set header untuk download Excel
header("Content-Type: application/vnd.ms-excel");
header("Content-Disposition: attachment; filename=Rekap_Kehadiran_" . $nama_bulan[(int)$bulan] . "_" . $tahun . ".xls");
header("Pragma: no-cache");
header("Expires: 0");
?>
<html xmlns:o="urn:schemas-microsoft-com:office:office" 
      xmlns:x="urn:schemas-microsoft-com:office:excel" 
      xmlns="http://www.w3.org/TR/REC-html40">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <!--[if gte mso 9]>
    <xml>
        <x:ExcelWorkbook>
            <x:ExcelWorksheets>
                <x:ExcelWorksheet>
                    <x:Name>Rekap Kehadiran</x:Name>
                    <x:WorksheetOptions>
                        <x:DisplayGridlines/>
                    </x:WorksheetOptions>
                </x:ExcelWorksheet>
            </x:ExcelWorksheets>
        </x:ExcelWorkbook>
    </xml>
    <![endif]-->
    <style>
        body { font-family: Arial, sans-serif; font-size: 11px; }
        table { border-collapse: collapse; width: 100%; }
        th, td { border: 1px solid #000; padding: 5px; }
        .header-company { font-size: 18px; font-weight: bold; text-align: center; background-color: #007bff; color: #fff; }
        .header-title { font-size: 14px; font-weight: bold; text-align: center; background-color: #343a40; color: #fff; }
        .header-sub { font-size: 12px; text-align: center; background-color: #495057; color: #fff; }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .text-left { text-align: left; }
        .bg-success { background-color: #28a745; color: #fff; }
        .bg-primary { background-color: #007bff; color: #fff; }
        .bg-secondary { background-color: #6c757d; color: #fff; }
        .bg-warning { background-color: #ffc107; color: #000; }
        .bg-info { background-color: #17a2b8; color: #fff; }
        .bg-danger { background-color: #dc3545; color: #fff; }
        .bg-dark { background-color: #343a40; color: #fff; }
        .bg-light { background-color: #f8f9fa; }
        .font-bold { font-weight: bold; }
        .v-middle { vertical-align: middle; }
        .small { font-size: 9px; }
    </style>
</head>
<body>
    <!-- ==================== HEADER PERUSAHAAN ==================== -->
    <table border="1">
        <tr>
            <td colspan="14" class="header-company">
                <strong>NASI COKOT</strong>
            </td>
        </tr>
        <tr>
            <td colspan="14" style="text-align:center; font-size:10px;">
                Jl. Kuliner Raya No. 123, Surabaya | Telp: 031-1234567
            </td>
        </tr>
        <tr>
            <td colspan="14" style="height:10px; border:none;"></td>
        </tr>
        <tr>
            <td colspan="14" class="header-title">
                REKAP KEHADIRAN KARYAWAN
            </td>
        </tr>
        <tr>
            <td colspan="14" style="text-align:center; font-size:12px; background-color:#e9ecef;">
                Periode: <?= $nama_bulan[(int)$bulan] ?> <?= $tahun ?>
                <?php if ($lapak): ?>
                    <br>Lapak: <?= htmlspecialchars($lapak->kode_lapak ?? '') ?> - <?= htmlspecialchars($lapak->nama_lapak ?? '') ?>
                <?php endif; ?>
            </td>
        </tr>
        <tr>
            <td colspan="14" style="height:10px; border:none;"></td>
        </tr>
        
        <!-- ==================== HEADER TABEL UTAMA ==================== -->
        <tr class="header-sub">
            <th rowspan="2" class="text-center v-middle" style="width:30px;">No</th>
            <th rowspan="2" class="text-center v-middle" style="width:80px;">NIK</th>
            <th rowspan="2" class="text-center v-middle" style="width:150px;">Nama Karyawan</th>
            <th rowspan="2" class="text-center v-middle" style="width:80px;">Divisi</th>
            <th rowspan="2" class="text-center v-middle" style="width:100px;">Lapak</th>
            <th colspan="6" class="text-center">Kehadiran (Hari)</th>
            <th rowspan="2" class="text-center v-middle" style="width:100px;">Total Omset</th>
            <th rowspan="2" class="text-center v-middle" style="width:80px;">Total Porsi</th>
            <th rowspan="2" class="text-center v-middle" style="width:90px;">Total Bonus</th>
        </tr>
        <tr>
            <th class="text-center bg-success" style="width:45px;">Kerja</th>
            <th class="text-center bg-primary" style="width:50px;">L.Wajib</th>
            <th class="text-center bg-secondary" style="width:55px;">L.Tambah</th>
            <th class="text-center bg-warning" style="width:45px;">Sakit</th>
            <th class="text-center bg-info" style="width:45px;">Izin</th>
            <th class="text-center bg-danger" style="width:45px;">Alpha</th>
        </tr>
        
        <!-- ==================== DATA KARYAWAN ==================== -->
        <?php 
        $no = 1;
        $total_kerja = 0;
        $total_libur_wajib = 0;
        $total_libur_tambahan = 0;
        $total_sakit = 0;
        $total_izin = 0;
        $total_alpha = 0;
        $total_omset = 0;
        $total_porsi = 0;
        $total_bonus = 0;
        
        if (!empty($data)):
            foreach($data as $row): 
                // Get values with defaults
                $row_kerja = isset($row->total_kerja) ? (int)$row->total_kerja : 0;
                $row_libur_wajib = isset($row->total_libur_wajib) ? (int)$row->total_libur_wajib : 0;
                $row_libur_tambahan = isset($row->total_libur_tambahan) ? (int)$row->total_libur_tambahan : 0;
                $row_sakit = isset($row->total_sakit) ? (int)$row->total_sakit : 0;
                $row_izin = isset($row->total_izin) ? (int)$row->total_izin : 0;
                $row_alpha = isset($row->total_alpha) ? (int)$row->total_alpha : 0;
                $row_omset = isset($row->total_omset) ? (float)$row->total_omset : 0;
                $row_porsi = isset($row->total_porsi) ? (int)$row->total_porsi : 0;
                $row_bonus = isset($row->total_bonus) ? (float)$row->total_bonus : 0;
                
                // Akumulasi total
                $total_kerja += $row_kerja;
                $total_libur_wajib += $row_libur_wajib;
                $total_libur_tambahan += $row_libur_tambahan;
                $total_sakit += $row_sakit;
                $total_izin += $row_izin;
                $total_alpha += $row_alpha;
                $total_omset += $row_omset;
                $total_porsi += $row_porsi;
                $total_bonus += $row_bonus;
        ?>
        <tr>
            <td class="text-center"><?= $no++ ?></td>
            <td class="text-center"><?= htmlspecialchars($row->nik ?? '-') ?></td>
            <td class="text-left">
                <?= htmlspecialchars($row->nama_lengkap ?? '-') ?>
                <?php if (!empty($row->status_karyawan) && $row->status_karyawan != 'tetap'): ?>
                <br><span class="small">(<?= ucfirst($row->status_karyawan) ?>)</span>
                <?php endif; ?>
            </td>
            <td class="text-center"><?= htmlspecialchars($row->nama_divisi ?? '-') ?></td>
            <td class="text-center"><?= htmlspecialchars($row->nama_lapak ?? '-') ?></td>
            <td class="text-center"><?= $row_kerja ?></td>
            <td class="text-center"><?= $row_libur_wajib ?></td>
            <td class="text-center"><?= $row_libur_tambahan ?></td>
            <td class="text-center"><?= $row_sakit ?></td>
            <td class="text-center"><?= $row_izin ?></td>
            <td class="text-center"><?= $row_alpha ?></td>
            <td class="text-right"><?= number_format($row_omset, 0, ',', '.') ?></td>
            <td class="text-center"><?= number_format($row_porsi, 0, ',', '.') ?></td>
            <td class="text-right"><?= number_format($row_bonus, 0, ',', '.') ?></td>
        </tr>
        <?php 
            endforeach;
        else:
        ?>
        <tr>
            <td colspan="14" class="text-center" style="padding: 20px;">Tidak ada data kehadiran untuk periode ini</td>
        </tr>
        <?php endif; ?>
        
        <!-- ==================== FOOTER TOTAL ==================== -->
        <?php if (!empty($data)): ?>
        <tr class="bg-light font-bold">
            <td colspan="5" class="text-center"><strong>TOTAL</strong></td>
            <td class="text-center"><?= $total_kerja ?></td>
            <td class="text-center"><?= $total_libur_wajib ?></td>
            <td class="text-center"><?= $total_libur_tambahan ?></td>
            <td class="text-center"><?= $total_sakit ?></td>
            <td class="text-center"><?= $total_izin ?></td>
            <td class="text-center"><?= $total_alpha ?></td>
            <td class="text-right"><strong><?= number_format($total_omset, 0, ',', '.') ?></strong></td>
            <td class="text-center"><strong><?= number_format($total_porsi, 0, ',', '.') ?></strong></td>
            <td class="text-right"><strong><?= number_format($total_bonus, 0, ',', '.') ?></strong></td>
        </tr>
        <?php endif; ?>
    </table>
    
    <?php if (!empty($rekap_lapak)): ?>
    <!-- ==================== REKAP PER LAPAK ==================== -->
    <br><br>
    <table border="1">
        <tr>
            <td colspan="9" class="header-title">
                REKAP KEHADIRAN PER LAPAK
            </td>
        </tr>
        <tr>
            <td colspan="9" style="height:5px; border:none;"></td>
        </tr>
        <tr class="header-sub">
            <th class="text-center" style="width:30px;">No</th>
            <th class="text-center" style="width:80px;">Kode Lapak</th>
            <th class="text-center" style="width:150px;">Nama Lapak</th>
            <th class="text-center" style="width:80px;">Jenis Lokasi</th>
            <th class="text-center" style="width:100px;">Kecamatan</th>
            <th class="text-center" style="width:70px;">Hari Kerja</th>
            <th class="text-center" style="width:60px;">Karyawan</th>
            <th class="text-center" style="width:110px;">Total Omset</th>
            <th class="text-center" style="width:100px;">Rata-rata/Hari</th>
        </tr>
        <?php 
        $no_lapak = 1;
        $grand_total_hari_kerja = 0;
        $grand_total_omset_lapak = 0;
        $grand_total_karyawan = 0;
        
        foreach($rekap_lapak as $lapak_row): 
            // Get values with correct field names from model
            $hari_kerja = isset($lapak_row->total_hari_kerja) ? (int)$lapak_row->total_hari_kerja : 0;
            $omset_lapak = isset($lapak_row->total_omset) ? (float)$lapak_row->total_omset : 0;
            $rata_omset = isset($lapak_row->rata_omset) ? (float)$lapak_row->rata_omset : 0;
            $jml_karyawan = isset($lapak_row->total_karyawan) ? (int)$lapak_row->total_karyawan : 0;
            
            $grand_total_hari_kerja += $hari_kerja;
            $grand_total_omset_lapak += $omset_lapak;
            $grand_total_karyawan += $jml_karyawan;
        ?>
        <tr>
            <td class="text-center"><?= $no_lapak++ ?></td>
            <td class="text-center"><?= htmlspecialchars($lapak_row->kode_lapak ?? '-') ?></td>
            <td class="text-left"><?= htmlspecialchars($lapak_row->nama_lapak ?? '-') ?></td>
            <td class="text-center"><?= htmlspecialchars(ucfirst($lapak_row->jenis_lokasi ?? '-')) ?></td>
            <td class="text-center"><?= htmlspecialchars($lapak_row->kecamatan ?? '-') ?></td>
            <td class="text-center"><?= $hari_kerja ?></td>
            <td class="text-center"><?= $jml_karyawan ?></td>
            <td class="text-right"><?= number_format($omset_lapak, 0, ',', '.') ?></td>
            <td class="text-right"><?= number_format($rata_omset, 0, ',', '.') ?></td>
        </tr>
        <?php endforeach; ?>
        <tr class="bg-light font-bold">
            <td colspan="5" class="text-center"><strong>GRAND TOTAL</strong></td>
            <td class="text-center"><strong><?= $grand_total_hari_kerja ?></strong></td>
            <td class="text-center"><strong><?= $grand_total_karyawan ?></strong></td>
            <td class="text-right"><strong><?= number_format($grand_total_omset_lapak, 0, ',', '.') ?></strong></td>
            <td class="text-right">
                <?php if ($grand_total_hari_kerja > 0): ?>
                <strong><?= number_format($grand_total_omset_lapak / $grand_total_hari_kerja, 0, ',', '.') ?></strong>
                <?php else: ?>
                -
                <?php endif; ?>
            </td>
        </tr>
    </table>
    <?php endif; ?>
    
    <!-- ==================== RINGKASAN STATISTIK ==================== -->
    <?php if ($stats): ?>
    <br><br>
    <table border="1" style="width:50%;">
        <tr>
            <td colspan="2" class="header-title">
                RINGKASAN STATISTIK
            </td>
        </tr>
        <tr>
            <td class="text-left" style="width:200px;">Total Karyawan Tercatat</td>
            <td class="text-right"><?= isset($stats->total_karyawan) ? number_format($stats->total_karyawan) : '-' ?></td>
        </tr>
        <tr>
            <td class="text-left">Total Lapak Aktif</td>
            <td class="text-right"><?= isset($stats->total_lapak_aktif) ? number_format($stats->total_lapak_aktif) : '-' ?></td>
        </tr>
        <tr>
            <td class="text-left">Total Hari Data</td>
            <td class="text-right"><?= isset($stats->total_hari) ? number_format($stats->total_hari) : '-' ?></td>
        </tr>
        <tr>
            <td class="text-left">Total Record Kehadiran</td>
            <td class="text-right"><?= isset($stats->total_records) ? number_format($stats->total_records) : '-' ?></td>
        </tr>
        <tr>
            <td class="text-left bg-success" style="color:#fff;">Total Hari Kerja</td>
            <td class="text-right bg-success" style="color:#fff;"><?= isset($stats->total_kerja) ? number_format($stats->total_kerja) : '-' ?></td>
        </tr>
        <tr>
            <td class="text-left">Total Libur Wajib</td>
            <td class="text-right"><?= isset($stats->total_libur_wajib) ? number_format($stats->total_libur_wajib) : '-' ?></td>
        </tr>
        <tr>
            <td class="text-left">Total Libur Tambahan</td>
            <td class="text-right"><?= isset($stats->total_libur_tambahan) ? number_format($stats->total_libur_tambahan) : '-' ?></td>
        </tr>
        <tr>
            <td class="text-left">Total Sakit</td>
            <td class="text-right"><?= isset($stats->total_sakit) ? number_format($stats->total_sakit) : '-' ?></td>
        </tr>
        <tr>
            <td class="text-left">Total Izin</td>
            <td class="text-right"><?= isset($stats->total_izin) ? number_format($stats->total_izin) : '-' ?></td>
        </tr>
        <tr>
            <td class="text-left bg-danger" style="color:#fff;">Total Alpha</td>
            <td class="text-right bg-danger" style="color:#fff;"><?= isset($stats->total_alpha) ? number_format($stats->total_alpha) : '-' ?></td>
        </tr>
        <tr>
            <td class="text-left">Total Libur Massal</td>
            <td class="text-right"><?= isset($stats->total_libur_massal) ? number_format($stats->total_libur_massal) : '-' ?></td>
        </tr>
        <tr class="bg-light font-bold">
            <td class="text-left"><strong>Total Omset Bulan Ini</strong></td>
            <td class="text-right"><strong>Rp <?= isset($stats->total_omset) ? number_format($stats->total_omset, 0, ',', '.') : '-' ?></strong></td>
        </tr>
        <tr class="bg-light font-bold">
            <td class="text-left"><strong>Total Porsi Terjual</strong></td>
            <td class="text-right"><strong><?= isset($stats->total_porsi) ? number_format($stats->total_porsi, 0, ',', '.') : '-' ?></strong></td>
        </tr>
    </table>
    <?php endif; ?>
    
    <!-- ==================== KETERANGAN STATUS ==================== -->
    <br><br>
    <table border="1" style="width:60%;">
        <tr>
            <td colspan="2" class="header-title">
                KETERANGAN STATUS KEHADIRAN
            </td>
        </tr>
        <tr>
            <td class="bg-success text-center" style="width:100px;">Kerja</td>
            <td class="text-left">Karyawan masuk kerja normal</td>
        </tr>
        <tr>
            <td class="bg-primary text-center">L.Wajib</td>
            <td class="text-left">Libur wajib mingguan (tidak potong gaji)</td>
        </tr>
        <tr>
            <td class="bg-secondary text-center">L.Tambah</td>
            <td class="text-left">Libur tambahan di luar jatah wajib</td>
        </tr>
        <tr>
            <td class="bg-warning text-center">Sakit</td>
            <td class="text-left">Tidak masuk karena sakit</td>
        </tr>
        <tr>
            <td class="bg-info text-center">Izin</td>
            <td class="text-left">Tidak masuk dengan izin</td>
        </tr>
        <tr>
            <td class="bg-danger text-center">Alpha</td>
            <td class="text-left">Tidak masuk tanpa keterangan</td>
        </tr>
    </table>
    
    <!-- ==================== CATATAN ==================== -->
    <br>
    <table style="width:60%; font-size:10px;">
        <tr>
            <td style="border:1px solid #999; padding:10px; background-color:#fff3cd;">
                <strong>Catatan:</strong><br>
                - Bonus dihitung berdasarkan total omset bulanan<br>
                - Uang bensin dihitung: Jarak Tempuh (km) × Tarif per km × Hari Kerja<br>
                - Data ini merupakan rekap kehadiran, untuk slip gaji lihat menu Penggajian
            </td>
        </tr>
    </table>
    
    <!-- ==================== TANDA TANGAN ==================== -->
    <br><br><br>
    <table style="width:100%;">
        <tr>
            <td style="width:60%;"></td>
            <td style="width:40%; text-align:center;">
                Surabaya, <?= date('d') ?> <?= $nama_bulan[(int)date('m')] ?> <?= date('Y') ?>
            </td>
        </tr>
        <tr>
            <td></td>
            <td style="text-align:center;">Mengetahui,</td>
        </tr>
        <tr><td colspan="2" style="height:60px;"></td></tr>
        <tr>
            <td></td>
            <td style="text-align:center; font-weight:bold; text-decoration:underline;">
                (...................................)
            </td>
        </tr>
        <tr>
            <td></td>
            <td style="text-align:center;">HRD Manager</td>
        </tr>
    </table>
    
    <!-- ==================== FOOTER DOKUMEN ==================== -->
    <br>
    <table style="width:100%; font-size:9px; color:#666;">
        <tr>
            <td class="text-left">
                Dicetak pada: <?= date('d-m-Y H:i:s') ?>
            </td>
            <td class="text-center">
                Total Data: <?= !empty($data) ? count($data) : 0 ?> karyawan
            </td>
            <td class="text-right">
                Payroll System - Nasi Cokot v2.0
            </td>
        </tr>
    </table>
</body>
</html>