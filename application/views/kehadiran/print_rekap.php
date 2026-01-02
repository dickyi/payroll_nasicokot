<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($title) ? $title : 'Rekap Kehadiran' ?></title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: Arial, sans-serif;
            font-size: 11px;
            line-height: 1.4;
            padding: 20px;
            background-color: #fff;
        }
        
        .header {
            text-align: center;
            margin-bottom: 20px;
            border-bottom: 3px double #333;
            padding-bottom: 15px;
        }
        
        .header h1 {
            font-size: 20px;
            margin-bottom: 5px;
            text-transform: uppercase;
            color: #007bff;
        }
        
        .header h2 {
            font-size: 14px;
            font-weight: normal;
            color: #666;
        }
        
        .header p {
            font-size: 11px;
            color: #888;
        }
        
        .info-periode {
            text-align: center;
            margin-bottom: 15px;
            font-size: 14px;
            font-weight: bold;
        }
        
        .info-periode small {
            font-weight: normal;
            color: #666;
        }
        
        /* Filter Info Box */
        .filter-info {
            background-color: #e7f3ff;
            border: 1px solid #b3d7ff;
            border-radius: 4px;
            padding: 10px 15px;
            margin-bottom: 15px;
            font-size: 11px;
        }
        
        .filter-info strong {
            color: #004085;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
            font-size: 10px;
        }
        
        table th, table td {
            border: 1px solid #333;
            padding: 5px 6px;
            text-align: center;
        }
        
        table th {
            background-color: #343a40;
            color: #fff;
            font-weight: bold;
            font-size: 10px;
        }
        
        table tbody tr:nth-child(even) {
            background-color: #f8f9fa;
        }
        
        table tbody tr:hover {
            background-color: #e9ecef;
        }
        
        table tfoot {
            font-weight: bold;
            background-color: #e9ecef;
        }
        
        table tfoot td {
            font-size: 11px;
        }
        
        .text-left { text-align: left !important; }
        .text-right { text-align: right !important; }
        .text-center { text-align: center !important; }
        
        /* Status Colors */
        .status-kerja { background-color: #d4edda !important; }
        .status-libur { background-color: #cce5ff !important; }
        .status-libur-tambahan { background-color: #e2e3e5 !important; }
        .status-sakit { background-color: #fff3cd !important; }
        .status-izin { background-color: #d1ecf1 !important; }
        .status-alpha { background-color: #f8d7da !important; }
        
        /* Header Colors for Sub-columns */
        .bg-success { background-color: #28a745 !important; }
        .bg-primary { background-color: #007bff !important; }
        .bg-secondary { background-color: #6c757d !important; }
        .bg-warning { background-color: #ffc107 !important; color: #333 !important; }
        .bg-info { background-color: #17a2b8 !important; }
        .bg-danger { background-color: #dc3545 !important; }
        
        /* Section Title */
        .section-title {
            background-color: #343a40;
            color: #fff;
            padding: 8px 15px;
            margin: 20px 0 10px 0;
            font-size: 12px;
            font-weight: bold;
        }
        
        /* Rekap Lapak Table */
        .table-lapak th {
            background-color: #17a2b8;
        }
        
        .table-lapak .highlight-row {
            background-color: #d4edda !important;
            font-weight: bold;
        }
        
        /* Statistics Box */
        .stats-box {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 20px;
        }
        
        .stat-item {
            flex: 1;
            min-width: 120px;
            background-color: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 4px;
            padding: 10px;
            text-align: center;
        }
        
        .stat-item .value {
            font-size: 16px;
            font-weight: bold;
            color: #007bff;
        }
        
        .stat-item .label {
            font-size: 9px;
            color: #666;
            margin-top: 3px;
        }
        
        .stat-item.success .value { color: #28a745; }
        .stat-item.danger .value { color: #dc3545; }
        .stat-item.warning .value { color: #ffc107; }
        .stat-item.info .value { color: #17a2b8; }
        
        /* Signature */
        .signature {
            margin-top: 30px;
            display: flex;
            justify-content: flex-end;
        }
        
        .signature-box {
            text-align: center;
            width: 200px;
        }
        
        .signature-box .line {
            border-bottom: 1px solid #333;
            margin-top: 60px;
            margin-bottom: 5px;
        }
        
        .print-info {
            margin-top: 20px;
            font-size: 9px;
            color: #999;
            text-align: right;
            border-top: 1px solid #ddd;
            padding-top: 10px;
        }
        
        /* Keterangan */
        .keterangan {
            font-size: 10px;
            margin-bottom: 20px;
            padding: 10px;
            background-color: #f8f9fa;
            border-radius: 4px;
        }
        
        .keterangan strong {
            display: block;
            margin-bottom: 5px;
        }
        
        .keterangan span {
            display: inline-block;
            margin-right: 15px;
            padding: 2px 6px;
            border-radius: 3px;
        }
        
        /* Notes Box */
        .notes-box {
            background-color: #fff3cd;
            border: 1px solid #ffc107;
            border-radius: 4px;
            padding: 10px 15px;
            margin-bottom: 15px;
            font-size: 10px;
        }
        
        .notes-box strong {
            color: #856404;
        }
        
        /* Print Styles */
        @media print {
            body {
                padding: 0;
                font-size: 9px;
            }
            
            .no-print {
                display: none !important;
            }
            
            table {
                font-size: 8px;
            }
            
            table th, table td {
                padding: 3px 4px;
            }
            
            .header h1 {
                font-size: 16px;
            }
            
            .stat-item .value {
                font-size: 12px;
            }
            
            .stat-item {
                min-width: 80px;
                padding: 5px;
            }
            
            @page {
                margin: 0.5cm;
                size: landscape;
            }
        }
        
        /* Button Styles */
        .btn {
            padding: 8px 16px;
            cursor: pointer;
            border: none;
            border-radius: 4px;
            font-size: 12px;
            margin-right: 8px;
            text-decoration: none;
            display: inline-block;
        }
        
        .btn-primary { background: #007bff; color: #fff; }
        .btn-secondary { background: #6c757d; color: #fff; }
        .btn-success { background: #28a745; color: #fff; }
        .btn:hover { opacity: 0.9; }
    </style>
</head>
<body>
    <?php
    /**
     * View: Print Rekap Kehadiran
     * @version 2.0 (Aligned with Kehadiran_model v3.0 & Controller v2.0)
     * 
     * CHANGELOG v2.0:
     * - Removed total_uang_bensin column (now calculated at payroll)
     * - Removed total_uang_bersih_alat column (removed from system)
     * - Removed total_lapak column (not in model output)
     * - Added nama_lapak column (from penugasan_lapak join)
     * - Fixed rekap_lapak fields: total_kerja → total_hari_kerja, rata_omset_harian → rata_omset
     * - Added proper null checks for all fields
     * 
     * Variables:
     * - $rekap: Array dari get_rekap_bulanan()
     * - $bulan, $tahun: Period filter
     * - $stats (optional): Object dari get_statistics()
     * - $rekap_lapak (optional): Array dari get_rekap_per_lapak()
     * - $lapak (optional): Object lapak jika filter by lapak
     */
    
    $nama_bulan = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 
                   'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    
    // Initialize variables with defaults
    $rekap = isset($rekap) ? $rekap : [];
    $rekap_lapak = isset($rekap_lapak) ? $rekap_lapak : [];
    $stats = isset($stats) ? $stats : null;
    $lapak = isset($lapak) ? $lapak : null;
    $bulan = isset($bulan) ? $bulan : date('m');
    $tahun = isset($tahun) ? $tahun : date('Y');
    ?>
    
    <!-- TOMBOL AKSI (Tidak tampil saat print) -->
    <div class="no-print" style="margin-bottom: 15px;">
        <button class="btn btn-primary" onclick="window.print()">
            🖨️ Print
        </button>
        <a class="btn btn-success" href="<?= site_url('kehadiran/export_excel?bulan='.$bulan.'&tahun='.$tahun.($lapak ? '&lapak_id='.$lapak->id : '')) ?>">
            📊 Export Excel
        </a>
        <button class="btn btn-secondary" onclick="window.close()">
            ✕ Tutup
        </button>
        <a class="btn btn-secondary" href="<?= site_url('kehadiran/rekap?bulan='.$bulan.'&tahun='.$tahun) ?>">
            ← Kembali
        </a>
    </div>
    
    <!-- HEADER PERUSAHAAN -->
    <div class="header">
        <h1>🍚 NASI COKOT</h1>
        <p>Jl. Kuliner Raya No. 123, Surabaya</p>
        <p>Telp: 031-1234567 | Email: info@nasicokot.com</p>
    </div>
    
    <!-- JUDUL LAPORAN -->
    <div class="info-periode">
        REKAP KEHADIRAN KARYAWAN<br>
        <small>Periode: <?= $nama_bulan[(int)$bulan] ?> <?= $tahun ?></small>
    </div>
    
    <!-- INFO FILTER LAPAK (jika ada) -->
    <?php if ($lapak): ?>
    <div class="filter-info">
        <strong>📍 Filter Lapak:</strong> 
        <?= htmlspecialchars($lapak->kode_lapak ?? '') ?> - <?= htmlspecialchars($lapak->nama_lapak ?? '') ?>
        <?php if (!empty($lapak->alamat)): ?>
            <br><small>Alamat: <?= htmlspecialchars($lapak->alamat) ?></small>
        <?php endif; ?>
        <?php if (!empty($lapak->kecamatan)): ?>
            | <small>Kecamatan: <?= htmlspecialchars($lapak->kecamatan) ?></small>
        <?php endif; ?>
    </div>
    <?php endif; ?>
    
    <!-- TABEL REKAP UTAMA -->
    <table>
        <thead>
            <tr>
                <th rowspan="2" style="width: 25px;">No</th>
                <th rowspan="2" style="width: 65px;">NIK</th>
                <th rowspan="2" style="min-width: 130px;">Nama Karyawan</th>
                <th rowspan="2" style="width: 70px;">Divisi</th>
                <th rowspan="2" style="width: 90px;">Lapak</th>
                <th colspan="6">Kehadiran (Hari)</th>
                <th rowspan="2" style="width: 90px;">Total Omset</th>
                <th rowspan="2" style="width: 55px;">Porsi</th>
                <th rowspan="2" style="width: 80px;">Bonus</th>
            </tr>
            <tr>
                <th class="bg-success" style="width: 30px;" title="Kerja">K</th>
                <th class="bg-primary" style="width: 30px;" title="Libur Wajib">LW</th>
                <th class="bg-secondary" style="width: 30px;" title="Libur Tambahan">LT</th>
                <th class="bg-warning" style="width: 30px;" title="Sakit">S</th>
                <th class="bg-info" style="width: 30px;" title="Izin">I</th>
                <th class="bg-danger" style="width: 30px;" title="Alpha">A</th>
            </tr>
        </thead>
        <tbody>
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
            
            if (!empty($rekap)):
                foreach($rekap as $row): 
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
                    
                    // Accumulate totals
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
                <td><?= $no++ ?></td>
                <td><?= htmlspecialchars($row->nik ?? '-') ?></td>
                <td class="text-left">
                    <?= htmlspecialchars($row->nama_lengkap ?? '-') ?>
                    <?php if (!empty($row->status_karyawan) && $row->status_karyawan != 'tetap'): ?>
                    <br><small style="color:#666;">(<?= ucfirst($row->status_karyawan) ?>)</small>
                    <?php endif; ?>
                </td>
                <td><?= htmlspecialchars($row->nama_divisi ?? '-') ?></td>
                <td class="text-left" style="font-size:9px;">
                    <?= htmlspecialchars($row->nama_lapak ?? '-') ?>
                </td>
                <td class="status-kerja"><?= $row_kerja ?></td>
                <td class="status-libur"><?= $row_libur_wajib ?></td>
                <td class="status-libur-tambahan"><?= $row_libur_tambahan ?></td>
                <td class="status-sakit"><?= $row_sakit ?></td>
                <td class="status-izin"><?= $row_izin ?></td>
                <td class="status-alpha"><?= $row_alpha ?></td>
                <td class="text-right"><?= number_format($row_omset, 0, ',', '.') ?></td>
                <td class="text-center"><?= number_format($row_porsi, 0, ',', '.') ?></td>
                <td class="text-right"><?= number_format($row_bonus, 0, ',', '.') ?></td>
            </tr>
            <?php 
                endforeach;
            else:
            ?>
            <tr>
                <td colspan="14" class="text-center" style="padding: 20px; color: #666;">
                    Tidak ada data kehadiran untuk periode ini
                </td>
            </tr>
            <?php endif; ?>
        </tbody>
        <?php if (!empty($rekap)): ?>
        <tfoot>
            <tr>
                <td colspan="5"><strong>TOTAL</strong></td>
                <td class="status-kerja"><?= $total_kerja ?></td>
                <td class="status-libur"><?= $total_libur_wajib ?></td>
                <td class="status-libur-tambahan"><?= $total_libur_tambahan ?></td>
                <td class="status-sakit"><?= $total_sakit ?></td>
                <td class="status-izin"><?= $total_izin ?></td>
                <td class="status-alpha"><?= $total_alpha ?></td>
                <td class="text-right"><?= number_format($total_omset, 0, ',', '.') ?></td>
                <td class="text-center"><?= number_format($total_porsi, 0, ',', '.') ?></td>
                <td class="text-right"><?= number_format($total_bonus, 0, ',', '.') ?></td>
            </tr>
        </tfoot>
        <?php endif; ?>
    </table>
    
    <!-- KETERANGAN -->
    <div class="keterangan">
        <strong>Keterangan Status:</strong>
        <span class="status-kerja">K = Kerja</span>
        <span class="status-libur">LW = Libur Wajib</span>
        <span class="status-libur-tambahan">LT = Libur Tambahan</span>
        <span class="status-sakit">S = Sakit</span>
        <span class="status-izin">I = Izin</span>
        <span class="status-alpha">A = Alpha</span>
    </div>
    
    <!-- CATATAN -->
    <div class="notes-box">
        <strong>📝 Catatan:</strong>
        <ul style="margin: 5px 0 0 15px; padding: 0;">
            <li>Bonus dihitung berdasarkan total omset bulanan</li>
            <li>Uang bensin dihitung: Jarak Tempuh (km) × Tarif per km × Hari Kerja (lihat slip gaji)</li>
            <li>Porsi = jumlah pcs/porsi terjual</li>
        </ul>
    </div>
    
    <!-- REKAP PER LAPAK (jika tersedia) -->
    <?php if (!empty($rekap_lapak)): ?>
    <div class="section-title">📍 REKAP KEHADIRAN PER LAPAK</div>
    
    <table class="table-lapak">
        <thead>
            <tr>
                <th style="width: 30px;">No</th>
                <th style="width: 70px;">Kode</th>
                <th style="min-width: 120px;">Nama Lapak</th>
                <th style="width: 70px;">Jenis</th>
                <th style="width: 80px;">Kecamatan</th>
                <th style="width: 55px;">Karyawan</th>
                <th style="width: 60px;">Hari Kerja</th>
                <th style="width: 100px;">Total Omset</th>
                <th style="width: 70px;">Total Porsi</th>
                <th style="width: 90px;">Rata-rata/Hari</th>
            </tr>
        </thead>
        <tbody>
            <?php 
            $no_lapak = 1;
            $grand_omset = 0;
            $grand_porsi = 0;
            $grand_hari_kerja = 0;
            $grand_karyawan = 0;
            $max_omset = 0;
            
            // Find max omset for highlighting
            foreach($rekap_lapak as $rl) {
                $omset = isset($rl->total_omset) ? (float)$rl->total_omset : 0;
                if ($omset > $max_omset) {
                    $max_omset = $omset;
                }
            }
            
            foreach($rekap_lapak as $rl): 
                // Get values with correct field names from model
                $hari_kerja = isset($rl->total_hari_kerja) ? (int)$rl->total_hari_kerja : 0;
                $omset_lapak = isset($rl->total_omset) ? (float)$rl->total_omset : 0;
                $porsi_lapak = isset($rl->total_porsi) ? (int)$rl->total_porsi : 0;
                $rata_omset = isset($rl->rata_omset) ? (float)$rl->rata_omset : 0;
                $jml_karyawan = isset($rl->total_karyawan) ? (int)$rl->total_karyawan : 0;
                
                $grand_omset += $omset_lapak;
                $grand_porsi += $porsi_lapak;
                $grand_hari_kerja += $hari_kerja;
                $grand_karyawan += $jml_karyawan;
                
                $is_top = ($omset_lapak == $max_omset && $max_omset > 0);
            ?>
            <tr class="<?= $is_top ? 'highlight-row' : '' ?>">
                <td><?= $no_lapak++ ?></td>
                <td><?= htmlspecialchars($rl->kode_lapak ?? '-') ?></td>
                <td class="text-left">
                    <?= htmlspecialchars($rl->nama_lapak ?? '-') ?>
                    <?= $is_top ? ' 🏆' : '' ?>
                </td>
                <td><?= htmlspecialchars(ucfirst($rl->jenis_lokasi ?? '-')) ?></td>
                <td class="text-left" style="font-size:9px;"><?= htmlspecialchars($rl->kecamatan ?? '-') ?></td>
                <td><?= $jml_karyawan ?></td>
                <td><?= $hari_kerja ?></td>
                <td class="text-right"><?= number_format($omset_lapak, 0, ',', '.') ?></td>
                <td class="text-center"><?= number_format($porsi_lapak, 0, ',', '.') ?></td>
                <td class="text-right"><?= number_format($rata_omset, 0, ',', '.') ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
        <tfoot>
            <tr>
                <td colspan="5"><strong>GRAND TOTAL</strong></td>
                <td><strong><?= $grand_karyawan ?></strong></td>
                <td><strong><?= $grand_hari_kerja ?></strong></td>
                <td class="text-right"><strong><?= number_format($grand_omset, 0, ',', '.') ?></strong></td>
                <td class="text-center"><strong><?= number_format($grand_porsi, 0, ',', '.') ?></strong></td>
                <td class="text-right">
                    <?php if ($grand_hari_kerja > 0): ?>
                    <strong><?= number_format($grand_omset / $grand_hari_kerja, 0, ',', '.') ?></strong>
                    <?php else: ?>
                    -
                    <?php endif; ?>
                </td>
            </tr>
        </tfoot>
    </table>
    <?php endif; ?>
    
    <!-- STATISTIK RINGKASAN -->
    <div class="section-title">📊 STATISTIK RINGKASAN</div>
    <div class="stats-box">
        <div class="stat-item">
            <div class="value"><?= !empty($rekap) ? count($rekap) : 0 ?></div>
            <div class="label">Total Karyawan</div>
        </div>
        <?php if ($stats && isset($stats->total_lapak_aktif)): ?>
        <div class="stat-item">
            <div class="value"><?= $stats->total_lapak_aktif ?></div>
            <div class="label">Lapak Aktif</div>
        </div>
        <?php endif; ?>
        <div class="stat-item success">
            <div class="value"><?= number_format($total_kerja) ?></div>
            <div class="label">Total Hari Kerja</div>
        </div>
        <div class="stat-item danger">
            <div class="value"><?= number_format($total_alpha) ?></div>
            <div class="label">Total Alpha</div>
        </div>
        <div class="stat-item info">
            <div class="value">Rp <?= number_format($total_omset / 1000000, 1) ?>Jt</div>
            <div class="label">Total Omset</div>
        </div>
        <div class="stat-item">
            <div class="value"><?= number_format($total_porsi) ?></div>
            <div class="label">Total Porsi</div>
        </div>
        <div class="stat-item success">
            <div class="value">Rp <?= number_format($total_bonus / 1000000, 1) ?>Jt</div>
            <div class="label">Total Bonus</div>
        </div>
        <?php if (!empty($rekap) && count($rekap) > 0): ?>
        <div class="stat-item warning">
            <div class="value"><?= round(($total_kerja / max(1, $total_kerja + $total_sakit + $total_izin + $total_alpha)) * 100, 1) ?>%</div>
            <div class="label">Tingkat Kehadiran</div>
        </div>
        <?php endif; ?>
    </div>
    
    <!-- DETAIL STATISTIK (dari get_statistics jika ada) -->
    <?php if ($stats): ?>
    <table style="width: 50%; margin-bottom: 20px;">
        <thead>
            <tr>
                <th colspan="2" style="background-color: #6c757d;">Detail Statistik Kehadiran</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td class="text-left" style="width: 60%;">Total Record Kehadiran</td>
                <td class="text-right"><?= isset($stats->total_records) ? number_format($stats->total_records) : '-' ?></td>
            </tr>
            <tr>
                <td class="text-left">Total Hari Data</td>
                <td class="text-right"><?= isset($stats->total_hari) ? number_format($stats->total_hari) : '-' ?></td>
            </tr>
            <tr>
                <td class="text-left">Total Libur Wajib</td>
                <td class="text-right"><?= isset($stats->total_libur_wajib) ? number_format($stats->total_libur_wajib) : $total_libur_wajib ?></td>
            </tr>
            <tr>
                <td class="text-left">Total Libur Tambahan</td>
                <td class="text-right"><?= isset($stats->total_libur_tambahan) ? number_format($stats->total_libur_tambahan) : $total_libur_tambahan ?></td>
            </tr>
            <tr>
                <td class="text-left">Total Sakit</td>
                <td class="text-right"><?= isset($stats->total_sakit) ? number_format($stats->total_sakit) : $total_sakit ?></td>
            </tr>
            <tr>
                <td class="text-left">Total Izin</td>
                <td class="text-right"><?= isset($stats->total_izin) ? number_format($stats->total_izin) : $total_izin ?></td>
            </tr>
            <tr>
                <td class="text-left">Total Libur Massal</td>
                <td class="text-right"><?= isset($stats->total_libur_massal) ? number_format($stats->total_libur_massal) : '-' ?></td>
            </tr>
        </tbody>
    </table>
    <?php endif; ?>
    
    <!-- TANDA TANGAN -->
    <div class="signature">
        <div class="signature-box">
            <p>Surabaya, <?= date('d') ?> <?= $nama_bulan[(int)date('m')] ?> <?= date('Y') ?></p>
            <p>Mengetahui,</p>
            <div class="line"></div>
            <p><strong>HRD Manager</strong></p>
        </div>
    </div>
    
    <!-- INFO CETAK -->
    <div class="print-info">
        <strong>Payroll System - Nasi Cokot v2.0</strong><br>
        Dicetak pada: <?= date('d/m/Y H:i:s') ?>
        | Total: <?= !empty($rekap) ? count($rekap) : 0 ?> karyawan
        <?php if ($lapak): ?>
            | Filter: <?= htmlspecialchars($lapak->nama_lapak ?? '') ?>
        <?php endif; ?>
    </div>
    
    <script>
        // Keyboard shortcut: Ctrl+P for print
        document.addEventListener('keydown', function(e) {
            if (e.ctrlKey && e.key === 'p') {
                e.preventDefault();
                window.print();
            }
            // Escape to close
            if (e.key === 'Escape') {
                window.close();
            }
        });
    </script>
</body>
</html>