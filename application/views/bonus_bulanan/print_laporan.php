<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Bonus Bulanan - <?= $nama_bulan ?> <?= $tahun ?></title>
    <!-- ============================================
         FILE: application/views/bonus_bulanan/print_laporan.php
         VERSION: 2.1 (Fixed - December 2025)
         ============================================
         
         CHANGELOG v2.1 (PERBAIKAN):
         - ADDED: Badge status_karyawan (tetap/kontrak/magang) di tabel
         - ADDED: Badge is_primary (PJ/Pendamping) di tabel
         - ADDED: Badge jenis_penugasan di tabel
         - ADDED: Statistik per Status Karyawan section
         - ADDED: Statistik per Jenis Penugasan section
         - ADDED: Total Uang Bensin info
         - ENHANCED: Lapak card dengan info lebih lengkap
         ============================================ -->
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            font-size: 11px;
            line-height: 1.4;
            color: #333;
            background: #fff;
        }
        
        .container {
            max-width: 210mm;
            margin: 0 auto;
            padding: 10mm;
        }
        
        /* Header */
        .header {
            text-align: center;
            border-bottom: 3px double #333;
            padding-bottom: 15px;
            margin-bottom: 15px;
        }
        
        .header h1 {
            font-size: 16px;
            font-weight: bold;
            margin-bottom: 5px;
            text-transform: uppercase;
        }
        
        .header h2 {
            font-size: 13px;
            font-weight: normal;
            color: #666;
        }
        
        .header .company-name {
            font-size: 20px;
            font-weight: bold;
            color: #28a745;
            margin-bottom: 8px;
        }
        
        .header .company-address {
            font-size: 10px;
            color: #666;
        }
        
        /* Info Box */
        .info-box {
            display: flex;
            justify-content: space-between;
            margin-bottom: 15px;
            padding: 10px;
            background: #f8f9fa;
            border-radius: 5px;
            border: 1px solid #e9ecef;
        }
        
        .info-box .info-item {
            text-align: center;
            flex: 1;
            border-right: 1px solid #dee2e6;
        }
        
        .info-box .info-item:last-child {
            border-right: none;
        }
        
        .info-box .info-label {
            font-size: 9px;
            color: #666;
            text-transform: uppercase;
            margin-bottom: 3px;
        }
        
        .info-box .info-value {
            font-size: 14px;
            font-weight: bold;
            color: #28a745;
        }
        
        .info-box .info-value.text-primary {
            color: #007bff;
        }
        
        .info-box .info-value.text-info {
            color: #17a2b8;
        }
        
        .info-box .info-value.text-purple {
            color: #6f42c1;
        }
        
        .info-box .info-value.text-warning {
            color: #fd7e14;
        }
        
        /* Section Title */
        .section-title {
            font-size: 12px;
            font-weight: bold;
            color: #333;
            margin: 15px 0 10px 0;
            padding-bottom: 5px;
            border-bottom: 2px solid #28a745;
        }
        
        /* Table */
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
            font-size: 10px;
        }
        
        table th, table td {
            border: 1px solid #ddd;
            padding: 6px 8px;
            text-align: left;
        }
        
        table th {
            background: #28a745;
            color: white;
            font-weight: bold;
            font-size: 9px;
            text-transform: uppercase;
        }
        
        table tbody tr:nth-child(even) {
            background: #f9f9f9;
        }
        
        table tbody tr:hover {
            background: #f0f0f0;
        }
        
        table td.text-right {
            text-align: right;
        }
        
        table td.text-center {
            text-align: center;
        }
        
        table tfoot td {
            background: #e9ecef;
            font-weight: bold;
        }
        
        /* Table Lapak */
        table.table-lapak th {
            background: #17a2b8;
        }
        
        /* Table Status */
        table.table-status th {
            background: #6f42c1;
        }
        
        /* Badge */
        .badge {
            display: inline-block;
            padding: 2px 6px;
            font-size: 9px;
            border-radius: 3px;
            font-weight: bold;
        }
        
        .badge-success {
            background: #28a745;
            color: white;
        }
        
        .badge-danger {
            background: #dc3545;
            color: white;
        }
        
        .badge-warning {
            background: #ffc107;
            color: #333;
        }
        
        .badge-info {
            background: #17a2b8;
            color: white;
        }
        
        .badge-primary {
            background: #007bff;
            color: white;
        }
        
        .badge-secondary {
            background: #6c757d;
            color: white;
        }
        
        .badge-purple {
            background: #6f42c1;
            color: white;
        }
        
        /* NEW v2.1: Status Karyawan Badge */
        .badge-status-tetap {
            background: #28a745;
            color: white;
        }
        
        .badge-status-kontrak {
            background: #6f42c1;
            color: white;
        }
        
        .badge-status-magang {
            background: #17a2b8;
            color: white;
        }
        
        /* NEW v2.1: Primary Badge */
        .badge-pj {
            background: #007bff;
            color: white;
            font-size: 8px;
            padding: 1px 4px;
        }
        
        .badge-pendamping {
            background: #6c757d;
            color: white;
            font-size: 8px;
            padding: 1px 4px;
        }
        
        /* NEW v2.1: Penugasan Badge */
        .badge-penugasan-tetap {
            background: #28a745;
            color: white;
            font-size: 8px;
        }
        
        .badge-penugasan-magang {
            background: #17a2b8;
            color: white;
            font-size: 8px;
        }
        
        .badge-penugasan-rotasi {
            background: #ffc107;
            color: #333;
            font-size: 8px;
        }
        
        .badge-penugasan-backup {
            background: #6c757d;
            color: white;
            font-size: 8px;
        }
        
        /* Summary */
        .summary {
            display: flex;
            justify-content: space-between;
            margin-top: 15px;
            padding-top: 10px;
            border-top: 2px solid #ddd;
        }
        
        .summary-box {
            flex: 1;
            text-align: center;
            padding: 8px;
            margin: 0 5px;
            border-radius: 5px;
        }
        
        .summary-box.success {
            background: #d4edda;
            border: 1px solid #28a745;
        }
        
        .summary-box.info {
            background: #d1ecf1;
            border: 1px solid #17a2b8;
        }
        
        .summary-box.warning {
            background: #fff3cd;
            border: 1px solid #ffc107;
        }
        
        .summary-box.primary {
            background: #cce5ff;
            border: 1px solid #007bff;
        }
        
        .summary-box.purple {
            background: #e2d9f3;
            border: 1px solid #6f42c1;
        }
        
        .summary-box .label {
            font-size: 9px;
            color: #666;
            text-transform: uppercase;
        }
        
        .summary-box .value {
            font-size: 14px;
            font-weight: bold;
        }
        
        /* Lapak Stats Grid */
        .lapak-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 10px;
            margin-bottom: 15px;
        }
        
        .lapak-card {
            padding: 8px;
            border: 1px solid #dee2e6;
            border-radius: 5px;
            background: #f8f9fa;
        }
        
        .lapak-card .lapak-name {
            font-weight: bold;
            font-size: 10px;
            color: #333;
            margin-bottom: 5px;
        }
        
        .lapak-card .lapak-code {
            font-size: 9px;
            color: #666;
        }
        
        .lapak-card .lapak-stats {
            display: flex;
            justify-content: space-between;
            margin-top: 5px;
            font-size: 9px;
        }
        
        .lapak-card .lapak-omset {
            font-weight: bold;
            color: #28a745;
        }
        
        /* NEW v2.1: Status Stats Grid */
        .status-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 10px;
            margin-bottom: 15px;
        }
        
        .status-card {
            padding: 10px;
            border-radius: 5px;
            text-align: center;
        }
        
        .status-card.tetap {
            background: #d4edda;
            border-left: 4px solid #28a745;
        }
        
        .status-card.kontrak {
            background: #e2d9f3;
            border-left: 4px solid #6f42c1;
        }
        
        .status-card.magang {
            background: #d1ecf1;
            border-left: 4px solid #17a2b8;
        }
        
        .status-card .status-label {
            font-size: 10px;
            font-weight: bold;
            text-transform: uppercase;
            margin-bottom: 5px;
        }
        
        .status-card .status-value {
            font-size: 16px;
            font-weight: bold;
        }
        
        .status-card .status-sub {
            font-size: 9px;
            color: #666;
        }
        
        /* Footer */
        .footer {
            margin-top: 20px;
            padding-top: 10px;
            border-top: 1px solid #ddd;
        }
        
        .signature-section {
            display: flex;
            justify-content: space-between;
            margin-top: 30px;
        }
        
        .signature-box {
            text-align: center;
            width: 180px;
        }
        
        .signature-box .date {
            font-size: 10px;
            margin-bottom: 50px;
        }
        
        .signature-box .line {
            border-bottom: 1px solid #333;
            margin-bottom: 5px;
        }
        
        .signature-box .name {
            font-weight: bold;
            font-size: 10px;
        }
        
        .signature-box .position {
            font-size: 9px;
            color: #666;
        }
        
        .print-info {
            text-align: center;
            font-size: 9px;
            color: #999;
            margin-top: 15px;
        }
        
        /* Page break for print */
        .page-break {
            page-break-after: always;
        }
        
        /* Print styles */
        @media print {
            body {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            
            .container {
                padding: 5mm;
            }
            
            .no-print {
                display: none !important;
            }
            
            table th {
                background: #28a745 !important;
                color: white !important;
            }
            
            table.table-lapak th {
                background: #17a2b8 !important;
            }
            
            table.table-status th {
                background: #6f42c1 !important;
            }
            
            .badge-success, .badge-status-tetap {
                background: #28a745 !important;
            }
            
            .badge-danger {
                background: #dc3545 !important;
            }
            
            .badge-info, .badge-status-magang {
                background: #17a2b8 !important;
            }
            
            .badge-purple, .badge-status-kontrak {
                background: #6f42c1 !important;
            }
            
            .summary-box.success {
                background: #d4edda !important;
            }
            
            .summary-box.info {
                background: #d1ecf1 !important;
            }
            
            .summary-box.warning {
                background: #fff3cd !important;
            }
            
            .summary-box.purple {
                background: #e2d9f3 !important;
            }
            
            .status-card.tetap {
                background: #d4edda !important;
            }
            
            .status-card.kontrak {
                background: #e2d9f3 !important;
            }
            
            .status-card.magang {
                background: #d1ecf1 !important;
            }
        }
        
        /* Print button */
        .print-btn {
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 10px 20px;
            background: #28a745;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.2);
            z-index: 1000;
        }
        
        .print-btn:hover {
            background: #218838;
        }
        
        .back-btn {
            position: fixed;
            top: 20px;
            right: 150px;
            padding: 10px 20px;
            background: #6c757d;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.2);
            text-decoration: none;
            z-index: 1000;
        }
        
        .back-btn:hover {
            background: #5a6268;
            color: white;
        }
    </style>
</head>
<body>
    
    <!-- Action Buttons -->
    <a href="<?= base_url('bonus_bulanan?bulan=' . $bulan . '&tahun=' . $tahun); ?>" class="back-btn no-print">
        ← Kembali
    </a>
    <button class="print-btn no-print" onclick="window.print()">
        🖨️ Cetak Laporan
    </button>
    
    <div class="container">
        <!-- Header -->
        <div class="header">
            <div class="company-name"><?= isset($company->company_name) ? $company->company_name : 'NASI COKOT' ?></div>
            <div class="company-address">
                <?= isset($company->company_address) ? $company->company_address : 'Jl. Kuliner Raya No. 123, Surabaya' ?>
                <br>
                Telp: <?= isset($company->company_phone) ? $company->company_phone : '031-1234567' ?> | 
                Email: <?= isset($company->company_email) ? $company->company_email : 'info@nasicokot.com' ?>
            </div>
            <h1>LAPORAN BONUS BULANAN</h1>
            <h2>Periode: <?= $nama_bulan ?> <?= $tahun ?></h2>
        </div>
        
        <!-- Info Box Summary -->
        <div class="info-box">
            <div class="info-item">
                <div class="info-label">Total Karyawan</div>
                <div class="info-value text-primary"><?= number_format($stats->total_karyawan ?? 0) ?></div>
            </div>
            <div class="info-item">
                <div class="info-label">Dapat Bonus</div>
                <div class="info-value"><?= number_format($stats->karyawan_dapat_bonus ?? 0) ?></div>
            </div>
            <div class="info-item">
                <div class="info-label">Total Omset</div>
                <div class="info-value">Rp <?= number_format($stats->total_omset ?? 0, 0, ',', '.') ?></div>
            </div>
            <div class="info-item">
                <div class="info-label">Total Bonus</div>
                <div class="info-value">Rp <?= number_format($stats->total_bonus ?? 0, 0, ',', '.') ?></div>
            </div>
            <div class="info-item">
                <div class="info-label">Pencapaian</div>
                <div class="info-value text-info"><?= $stats->persentase_dapat_bonus ?? 0 ?>%</div>
            </div>
            <!-- NEW v2.1: Total Uang Bensin -->
            <?php if (isset($total_uang_bensin) && $total_uang_bensin > 0): ?>
            <div class="info-item">
                <div class="info-label">Uang Bensin</div>
                <div class="info-value text-warning">Rp <?= number_format($total_uang_bensin, 0, ',', '.') ?></div>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- NEW v2.1: Statistik Per Status Karyawan -->
        <?php if (!empty($stats_per_status_karyawan)): ?>
        <div class="section-title">👥 Ringkasan Per Status Karyawan</div>
        <div class="status-grid">
            <?php foreach ($stats_per_status_karyawan as $sk_stat): ?>
            <?php $sk = $sk_stat->status_karyawan ?? 'tetap'; ?>
            <div class="status-card <?= $sk ?>">
                <div class="status-label">
                    <span class="badge badge-status-<?= $sk ?>"><?= ucfirst($sk) ?></span>
                </div>
                <div class="status-value"><?= $sk_stat->total_karyawan ?? 0 ?></div>
                <div class="status-sub">karyawan</div>
                <div class="status-sub" style="margin-top: 5px;">
                    <strong><?= $sk_stat->karyawan_dapat_bonus ?? 0 ?></strong> dapat bonus
                    <br>
                    Total: <strong style="color: #28a745;">Rp <?= number_format($sk_stat->total_bonus ?? 0, 0, ',', '.') ?></strong>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
        
        <!-- Statistik Per Lapak -->
        <?php if (!empty($stats_per_lapak)): ?>
        <div class="section-title">📍 Ringkasan Per Lapak</div>
        <div class="lapak-grid">
            <?php foreach ($stats_per_lapak as $lapak): ?>
            <div class="lapak-card">
                <div class="lapak-name">
                    <?= $lapak->nama_lapak ?? '-' ?>
                    <span class="badge badge-<?= ($lapak->jenis_lokasi ?? '') == 'tetap' ? 'primary' : 'info' ?>" style="font-size: 8px;">
                        <?= ucfirst(str_replace('_', ' ', $lapak->jenis_lokasi ?? '-')) ?>
                    </span>
                </div>
                <div class="lapak-code"><?= $lapak->kode_lapak ?? '-' ?></div>
                <div class="lapak-stats">
                    <span><?= $lapak->total_karyawan ?? 0 ?> karyawan</span>
                    <span><?= $lapak->karyawan_dapat_bonus ?? 0 ?> dapat bonus</span>
                </div>
                <div class="lapak-stats">
                    <span class="lapak-omset">Rp <?= number_format($lapak->total_omset ?? 0, 0, ',', '.') ?></span>
                    <span>Bonus: Rp <?= number_format($lapak->total_bonus ?? 0, 0, ',', '.') ?></span>
                </div>
                <!-- NEW v2.1: Info uang bensin lapak -->
                <?php if (isset($lapak->lapak_uang_bensin) && $lapak->lapak_uang_bensin > 0): ?>
                <div class="lapak-stats" style="color: #fd7e14;">
                    <span>⛽ BBM: Rp <?= number_format($lapak->lapak_uang_bensin, 0, ',', '.') ?></span>
                </div>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
        
        <!-- NEW v2.1: Statistik Per Jenis Penugasan -->
        <?php if (!empty($stats_per_jenis_penugasan)): ?>
        <div class="section-title">📋 Ringkasan Per Jenis Penugasan</div>
        <div class="info-box">
            <?php foreach ($stats_per_jenis_penugasan as $jp_stat): ?>
            <?php 
            $jp = $jp_stat->jenis_penugasan ?? 'tetap';
            $is_pj = isset($jp_stat->is_primary) && $jp_stat->is_primary == 1;
            ?>
            <div class="info-item">
                <div class="info-label">
                    <span class="badge badge-penugasan-<?= $jp ?>"><?= ucfirst($jp) ?></span>
                    <?php if ($is_pj): ?>
                    <span class="badge badge-pj">PJ</span>
                    <?php else: ?>
                    <span class="badge badge-pendamping">Pdp</span>
                    <?php endif; ?>
                </div>
                <div class="info-value text-primary"><?= $jp_stat->total_karyawan ?? 0 ?></div>
                <div style="font-size: 8px; color: #666;">
                    <?= $jp_stat->karyawan_dapat_bonus ?? 0 ?> bonus
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
        
        <!-- Data Table - UPDATED v2.1 -->
        <div class="section-title">📋 Detail Bonus Karyawan</div>
        <table>
            <thead>
                <tr>
                    <th width="20">No</th>
                    <th width="55">NIK</th>
                    <th>Nama Karyawan</th>
                    <th width="85">Lapak</th>
                    <th width="40" class="text-center">Hari</th>
                    <th width="85" class="text-right">Total Omset</th>
                    <th width="60">Target</th>
                    <th width="75" class="text-right">Bonus</th>
                    <th width="45" class="text-center">Status</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $no = 1; 
                $total_omset = 0;
                $total_bonus = 0;
                $total_hari = 0;
                
                if (!empty($bonus_list)):
                foreach ($bonus_list as $b): 
                    $total_omset += $b->total_omset_bulanan ?? 0;
                    $total_bonus += $b->bonus_amount ?? 0;
                    $total_hari += $b->total_hari_kerja ?? 0;
                ?>
                <tr>
                    <td class="text-center"><?= $no++ ?></td>
                    <td><?= $b->nik ?? '-' ?></td>
                    <td>
                        <strong><?= $b->nama_karyawan ?? '-' ?></strong>
                        <!-- NEW v2.1: Badge is_primary -->
                        <?php if (isset($b->is_primary) && $b->is_primary == 1): ?>
                        <span class="badge badge-pj">PJ</span>
                        <?php endif; ?>
                        <br>
                        <small style="color: #666;"><?= $b->nama_divisi ?? '-' ?></small>
                        <!-- NEW v2.1: Badge status_karyawan -->
                        <?php if (isset($b->status_karyawan) && $b->status_karyawan != 'tetap'): ?>
                        <span class="badge badge-status-<?= $b->status_karyawan ?>" style="font-size: 8px;">
                            <?= ucfirst($b->status_karyawan) ?>
                        </span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if (!empty($b->nama_lapak)): ?>
                        <span style="font-size: 9px;"><?= $b->nama_lapak ?></span>
                        <br>
                        <span class="badge badge-<?= ($b->jenis_lokasi ?? '') == 'tetap' ? 'primary' : 'info' ?>" style="font-size: 8px;">
                            <?= $b->kode_lapak ?? '-' ?>
                        </span>
                        <!-- NEW v2.1: Badge jenis_penugasan -->
                        <?php if (isset($b->jenis_penugasan) && $b->jenis_penugasan): ?>
                        <span class="badge badge-penugasan-<?= $b->jenis_penugasan ?>"><?= ucfirst($b->jenis_penugasan) ?></span>
                        <?php endif; ?>
                        <?php else: ?>
                        <span style="color: #999; font-size: 9px;">-</span>
                        <?php endif; ?>
                    </td>
                    <td class="text-center"><?= $b->total_hari_kerja ?? 0 ?></td>
                    <td class="text-right">Rp <?= number_format($b->total_omset_bulanan ?? 0, 0, ',', '.') ?></td>
                    <td>
                        <?php if ($b->target_tercapai ?? false): ?>
                        <span class="badge badge-success">✓ <?= $b->nama_target ?? $b->target_nama ?? 'OK' ?></span>
                        <?php else: ?>
                        <span class="badge badge-danger">✗</span>
                        <?php endif; ?>
                    </td>
                    <td class="text-right">
                        <?php if (($b->bonus_amount ?? 0) > 0): ?>
                        <strong style="color: #28a745;">Rp <?= number_format($b->bonus_amount, 0, ',', '.') ?></strong>
                        <?php else: ?>
                        <span style="color: #999;">Rp 0</span>
                        <?php endif; ?>
                    </td>
                    <td class="text-center">
                        <?php 
                        $status_badge = array(
                            'pending' => 'warning',
                            'paid' => 'success',
                            'cancelled' => 'danger'
                        );
                        $status_text = array(
                            'pending' => 'Pending',
                            'paid' => 'Paid',
                            'cancelled' => 'Batal'
                        );
                        $current_status = $b->status_pembayaran ?? 'pending';
                        ?>
                        <span class="badge badge-<?= $status_badge[$current_status] ?? 'secondary' ?>">
                            <?= $status_text[$current_status] ?? ucfirst($current_status) ?>
                        </span>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php else: ?>
                <tr>
                    <td colspan="9" class="text-center" style="padding: 20px; color: #666;">
                        Tidak ada data bonus untuk periode ini
                    </td>
                </tr>
                <?php endif; ?>
            </tbody>
            <?php if (!empty($bonus_list)): ?>
            <tfoot>
                <tr>
                    <td colspan="4" class="text-right"><strong>TOTAL:</strong></td>
                    <td class="text-center"><strong><?= $total_hari ?></strong></td>
                    <td class="text-right"><strong>Rp <?= number_format($total_omset, 0, ',', '.') ?></strong></td>
                    <td></td>
                    <td class="text-right"><strong style="color: #28a745;">Rp <?= number_format($total_bonus, 0, ',', '.') ?></strong></td>
                    <td></td>
                </tr>
            </tfoot>
            <?php endif; ?>
        </table>
        
        <!-- Status Pembayaran Summary -->
        <?php if (!empty($bonus_list)): ?>
        <div class="info-box" style="margin-top: 10px;">
            <div class="info-item">
                <div class="info-label">Pending</div>
                <div class="info-value" style="color: #ffc107;"><?= $stats->pending_count ?? 0 ?></div>
            </div>
            <div class="info-item">
                <div class="info-label">Sudah Dibayar</div>
                <div class="info-value" style="color: #28a745;"><?= $stats->paid_count ?? 0 ?></div>
            </div>
            <div class="info-item">
                <div class="info-label">Dibatalkan</div>
                <div class="info-value" style="color: #dc3545;"><?= $stats->cancelled_count ?? 0 ?></div>
            </div>
            <div class="info-item">
                <div class="info-label">Total Hari Kerja</div>
                <div class="info-value text-info"><?= $stats->total_hari_kerja_semua ?? $total_hari ?></div>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Summary Boxes -->
        <div class="summary">
            <div class="summary-box success">
                <div class="label">Karyawan Dapat Bonus</div>
                <div class="value" style="color: #28a745;"><?= $stats->karyawan_dapat_bonus ?? 0 ?> orang</div>
                <div class="label">(<?= $stats->persentase_dapat_bonus ?? 0 ?>%)</div>
            </div>
            <div class="summary-box info">
                <div class="label">Rata-rata Omset</div>
                <div class="value" style="color: #17a2b8;">Rp <?= number_format($stats->rata_rata_omset ?? 0, 0, ',', '.') ?></div>
            </div>
            <div class="summary-box warning">
                <div class="label">Total Bonus</div>
                <div class="value" style="color: #856404;">Rp <?= number_format($total_bonus, 0, ',', '.') ?></div>
            </div>
            <div class="summary-box primary">
                <div class="label">Total Lapak Aktif</div>
                <div class="value" style="color: #004085;"><?= count($stats_per_lapak ?? []) ?></div>
            </div>
            <!-- NEW v2.1: Uang Bensin Summary -->
            <?php if (isset($total_uang_bensin) && $total_uang_bensin > 0): ?>
            <div class="summary-box purple">
                <div class="label">Total Uang Bensin</div>
                <div class="value" style="color: #6f42c1;">Rp <?= number_format($total_uang_bensin, 0, ',', '.') ?></div>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- Ringkasan Per Lapak Table -->
        <?php if (!empty($stats_per_lapak)): ?>
        <div class="section-title" style="margin-top: 20px;">📊 Detail Omset Per Lapak</div>
        <table class="table-lapak">
            <thead>
                <tr>
                    <th width="20">No</th>
                    <th width="60">Kode</th>
                    <th>Nama Lapak</th>
                    <th width="55" class="text-center">Jenis</th>
                    <th width="45" class="text-center">Kary</th>
                    <th width="95" class="text-right">Total Omset</th>
                    <th width="75" class="text-right">Rata-rata</th>
                    <th width="75" class="text-right">Total Bonus</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $no_lapak = 1;
                $grand_total_omset = 0;
                $grand_total_bonus = 0;
                foreach ($stats_per_lapak as $lapak): 
                    $grand_total_omset += $lapak->total_omset ?? 0;
                    $grand_total_bonus += $lapak->total_bonus ?? 0;
                ?>
                <tr>
                    <td class="text-center"><?= $no_lapak++ ?></td>
                    <td>
                        <span class="badge badge-<?= ($lapak->jenis_lokasi ?? '') == 'tetap' ? 'primary' : 'info' ?>">
                            <?= $lapak->kode_lapak ?? '-' ?>
                        </span>
                    </td>
                    <td><strong><?= $lapak->nama_lapak ?? '-' ?></strong></td>
                    <td class="text-center">
                        <span style="font-size: 9px;"><?= ucfirst(str_replace('_', ' ', $lapak->jenis_lokasi ?? '-')) ?></span>
                    </td>
                    <td class="text-center"><?= $lapak->total_karyawan ?? 0 ?></td>
                    <td class="text-right">
                        <strong style="color: #28a745;">Rp <?= number_format($lapak->total_omset ?? 0, 0, ',', '.') ?></strong>
                    </td>
                    <td class="text-right">
                        Rp <?= number_format($lapak->rata_rata_omset ?? 0, 0, ',', '.') ?>
                    </td>
                    <td class="text-right">
                        Rp <?= number_format($lapak->total_bonus ?? 0, 0, ',', '.') ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="5" class="text-right"><strong>GRAND TOTAL:</strong></td>
                    <td class="text-right"><strong style="color: #28a745;">Rp <?= number_format($grand_total_omset, 0, ',', '.') ?></strong></td>
                    <td></td>
                    <td class="text-right"><strong>Rp <?= number_format($grand_total_bonus, 0, ',', '.') ?></strong></td>
                </tr>
            </tfoot>
        </table>
        <?php endif; ?>
        
        <!-- NEW v2.1: Tabel Per Status Karyawan -->
        <?php if (!empty($stats_per_status_karyawan)): ?>
        <div class="section-title" style="margin-top: 20px;">👤 Detail Per Status Karyawan</div>
        <table class="table-status">
            <thead>
                <tr>
                    <th width="30">No</th>
                    <th width="100">Status</th>
                    <th width="80" class="text-center">Jumlah</th>
                    <th width="80" class="text-center">Dapat Bonus</th>
                    <th class="text-right">Total Omset</th>
                    <th class="text-right">Total Bonus</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $no_status = 1;
                $grand_total_omset_status = 0;
                $grand_total_bonus_status = 0;
                foreach ($stats_per_status_karyawan as $sk_stat): 
                    $grand_total_omset_status += $sk_stat->total_omset ?? 0;
                    $grand_total_bonus_status += $sk_stat->total_bonus ?? 0;
                ?>
                <tr>
                    <td class="text-center"><?= $no_status++ ?></td>
                    <td>
                        <span class="badge badge-status-<?= $sk_stat->status_karyawan ?? 'tetap' ?>">
                            <?= ucfirst($sk_stat->status_karyawan ?? 'Tetap') ?>
                        </span>
                    </td>
                    <td class="text-center"><strong><?= $sk_stat->total_karyawan ?? 0 ?></strong></td>
                    <td class="text-center"><?= $sk_stat->karyawan_dapat_bonus ?? 0 ?></td>
                    <td class="text-right">Rp <?= number_format($sk_stat->total_omset ?? 0, 0, ',', '.') ?></td>
                    <td class="text-right">
                        <strong style="color: #28a745;">Rp <?= number_format($sk_stat->total_bonus ?? 0, 0, ',', '.') ?></strong>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="4" class="text-right"><strong>TOTAL:</strong></td>
                    <td class="text-right"><strong>Rp <?= number_format($grand_total_omset_status, 0, ',', '.') ?></strong></td>
                    <td class="text-right"><strong style="color: #28a745;">Rp <?= number_format($grand_total_bonus_status, 0, ',', '.') ?></strong></td>
                </tr>
            </tfoot>
        </table>
        <?php endif; ?>
        
        <!-- Footer -->
        <div class="footer">
            <div class="signature-section">
                <div class="signature-box">
                    <div class="date">Dibuat oleh,</div>
                    <div class="line"></div>
                    <div class="name">(__________________)</div>
                    <div class="position">Admin Payroll</div>
                </div>
                <div class="signature-box">
                    <div class="date">Mengetahui,</div>
                    <div class="line"></div>
                    <div class="name">(__________________)</div>
                    <div class="position">Supervisor</div>
                </div>
                <div class="signature-box">
                    <?php
                    // Format tanggal Indonesia
                    $bulan_indo = array(
                        1 => 'Januari', 2 => 'Februari', 3 => 'Maret',
                        4 => 'April', 5 => 'Mei', 6 => 'Juni',
                        7 => 'Juli', 8 => 'Agustus', 9 => 'September',
                        10 => 'Oktober', 11 => 'November', 12 => 'Desember'
                    );
                    $tgl_cetak = date('d') . ' ' . $bulan_indo[date('n')] . ' ' . date('Y');
                    ?>
                    <div class="date">Surabaya, <?= $tgl_cetak ?></div>
                    <div class="line"></div>
                    <div class="name">(__________________)</div>
                    <div class="position">Manager HRD</div>
                </div>
            </div>
            
            <div class="print-info">
                Dicetak pada: <?= date('d-m-Y H:i:s') ?> | 
                Laporan ini dibuat secara otomatis oleh sistem | 
                v2.1
            </div>
        </div>
    </div>
    
    <script>
        // Auto focus untuk print
        window.onload = function() {
            // Optional: Auto print when page loads
            // window.print();
        }
    </script>
    
</body>
</html>