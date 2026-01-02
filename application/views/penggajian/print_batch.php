<!-- File: views/penggajian/print_batch.php -->
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Slip Gaji Batch - <?= count($penggajian_list) ?> Slip</title>
    
    <style>
        /* ========================================
           PRINT BATCH - SLIP GAJI
           Warna solid, layout presisi, lapak
           ======================================== */
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            font-size: 11px;
            line-height: 1.5;
            color: #1e293b;
            background: #f8fafc;
        }
        
        /* Page break for printing */
        .page-break {
            page-break-after: always;
        }
        
        /* Slip Container */
        .slip-container {
            max-width: 210mm;
            margin: 10px auto;
            padding: 24px;
            background: #fff;
            border: 1px solid #e2e8f0;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
        }
        
        /* ==================== HEADER ==================== */
        .slip-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding-bottom: 16px;
            border-bottom: 3px solid #5a67d8;
            margin-bottom: 16px;
        }
        .company-logo {
            width: 60px;
            height: 60px;
            background: #5a67d8;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            font-weight: 700;
            font-size: 20px;
        }
        .company-info {
            flex: 1;
            padding-left: 16px;
        }
        .company-info h1 {
            font-size: 18px;
            font-weight: 700;
            color: #1e293b;
            margin-bottom: 2px;
        }
        .company-info p {
            font-size: 9px;
            color: #64748b;
            line-height: 1.4;
        }
        .slip-badge {
            background: #5a67d8;
            color: #fff;
            padding: 8px 16px;
            border-radius: 6px;
            font-weight: 600;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        /* ==================== TITLE ==================== */
        .slip-title {
            text-align: center;
            margin-bottom: 16px;
        }
        .slip-title h2 {
            font-size: 14px;
            font-weight: 700;
            color: #1e293b;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 4px;
        }
        .slip-title .periode {
            font-size: 12px;
            color: #5a67d8;
            font-weight: 600;
        }
        
        /* ==================== INFO SECTION ==================== */
        .info-section {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
            margin-bottom: 16px;
        }
        .info-card {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 12px;
        }
        .info-card-title {
            font-size: 9px;
            color: #64748b;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 8px;
            font-weight: 600;
        }
        .info-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 4px;
            font-size: 10px;
        }
        .info-row:last-child {
            margin-bottom: 0;
        }
        .info-row .label {
            color: #64748b;
        }
        .info-row .value {
            font-weight: 600;
            color: #1e293b;
        }
        .info-row .value.highlight {
            color: #5a67d8;
        }
        
        /* Karyawan Card */
        .karyawan-card {
            grid-column: 1 / -1;
            display: flex;
            align-items: center;
            gap: 12px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 12px;
        }
        .karyawan-avatar {
            width: 48px;
            height: 48px;
            border-radius: 8px;
            background: #5a67d8;
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 16px;
            flex-shrink: 0;
        }
        .karyawan-detail {
            flex: 1;
        }
        .karyawan-detail h3 {
            font-size: 13px;
            font-weight: 700;
            color: #1e293b;
            margin-bottom: 2px;
        }
        .karyawan-detail .meta {
            font-size: 10px;
            color: #64748b;
        }
        .karyawan-detail .meta span {
            margin-right: 12px;
        }
        .karyawan-badges {
            display: flex;
            gap: 6px;
            flex-wrap: wrap;
            margin-top: 6px;
        }
        .badge-nik {
            background: #dbeafe;
            color: #1e40af;
            font-size: 9px;
            padding: 2px 8px;
            border-radius: 4px;
            font-weight: 600;
        }
        .badge-kode {
            background: #f1f5f9;
            color: #475569;
            font-size: 9px;
            padding: 2px 8px;
            border-radius: 4px;
            font-weight: 600;
            font-family: 'Consolas', monospace;
        }
        .badge-status {
            font-size: 9px;
            padding: 2px 8px;
            border-radius: 4px;
            font-weight: 600;
            text-transform: uppercase;
        }
        .badge-draft { background: #f1f5f9; color: #64748b; }
        .badge-approved { background: #fef3c7; color: #92400e; }
        .badge-paid { background: #dcfce7; color: #166534; }
        .badge-sent { background: #dbeafe; color: #1e40af; }
        
        .gaji-harian-box {
            text-align: right;
            padding-left: 12px;
            border-left: 1px solid #e2e8f0;
        }
        .gaji-harian-box .label {
            font-size: 9px;
            color: #64748b;
        }
        .gaji-harian-box .value {
            font-size: 14px;
            font-weight: 700;
            color: #16a34a;
            font-family: 'Consolas', monospace;
        }
        
        /* ==================== LAPAK CARD ==================== */
        .lapak-card {
            background: #f0f9ff;
            border: 1px solid #bae6fd;
            border-radius: 8px;
            padding: 12px;
            margin-bottom: 16px;
        }
        .lapak-header {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 8px;
        }
        .lapak-icon {
            width: 32px;
            height: 32px;
            background: #0891b2;
            border-radius: 6px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            font-size: 14px;
        }
        .lapak-info h4 {
            font-size: 11px;
            font-weight: 600;
            color: #0e7490;
            margin-bottom: 2px;
        }
        .lapak-info .lapak-code {
            font-size: 9px;
            color: #64748b;
            font-family: 'Consolas', monospace;
        }
        .badge-jenis {
            display: inline-block;
            width: 75px;
            text-align: center;
            font-size: 8px;
            padding: 2px 0;
            border-radius: 3px;
            font-weight: 600;
            margin-left: auto;
        }
        .badge-pasar { background: #dcfce7; color: #166534; }
        .badge-kampus { background: #cffafe; color: #0e7490; }
        .badge-perumahan { background: #fef3c7; color: #92400e; }
        .badge-perkantoran { background: #dbeafe; color: #1e40af; }
        
        /* Breakdown Lapak */
        .breakdown-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 9px;
        }
        .breakdown-table th {
            background: #e0f2fe;
            color: #0369a1;
            padding: 6px 8px;
            text-align: left;
            font-weight: 600;
            border: 1px solid #bae6fd;
        }
        .breakdown-table td {
            padding: 5px 8px;
            border: 1px solid #e0f2fe;
        }
        .breakdown-table td.number {
            text-align: right;
            font-family: 'Consolas', monospace;
        }
        
        /* ==================== KEHADIRAN ==================== */
        .kehadiran-section {
            margin-bottom: 16px;
        }
        .kehadiran-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 8px;
        }
        .kehadiran-item {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            padding: 10px;
            text-align: center;
        }
        .kehadiran-item.highlight {
            background: #5a67d8;
            border-color: #5a67d8;
            color: #fff;
        }
        .kehadiran-item .value {
            font-size: 16px;
            font-weight: 700;
            line-height: 1;
            margin-bottom: 2px;
        }
        .kehadiran-item .label {
            font-size: 8px;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }
        .kehadiran-item.highlight .label {
            opacity: 0.9;
        }
        
        /* ==================== COMPONENT TABLE ==================== */
        .section-box {
            margin-bottom: 12px;
        }
        .section-header {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 8px 12px;
            border-radius: 6px 6px 0 0;
            font-weight: 600;
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .section-header.pendapatan {
            background: #dcfce7;
            color: #166534;
            border: 1px solid #86efac;
            border-bottom: none;
        }
        .section-header.potongan {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fca5a5;
            border-bottom: none;
        }
        .component-table {
            width: 100%;
            border-collapse: collapse;
        }
        .component-table td {
            padding: 8px 12px;
            font-size: 10px;
            border: 1px solid #e2e8f0;
        }
        .component-table tr:last-child td {
            border-bottom: 1px solid #e2e8f0;
        }
        .component-table .label-cell {
            width: 45%;
            color: #1e293b;
        }
        .component-table .desc-cell {
            width: 30%;
            color: #64748b;
            font-size: 9px;
        }
        .component-table .amount-cell {
            width: 25%;
            text-align: right;
            font-family: 'Consolas', monospace;
            font-weight: 600;
            color: #1e293b;
        }
        .component-table tr.total-row {
            background: #f8fafc;
        }
        .component-table tr.total-row td {
            font-weight: 700;
        }
        .component-table tr.total-row .amount-cell.green {
            color: #16a34a;
        }
        .component-table tr.total-row .amount-cell.red {
            color: #dc2626;
        }
        .component-table .empty-row {
            text-align: center;
            color: #16a34a;
            font-style: italic;
        }
        
        /* ==================== GRAND TOTAL ==================== */
        .grand-total {
            background: #5a67d8;
            color: #fff;
            border-radius: 8px;
            padding: 16px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin: 16px 0;
        }
        .grand-total .label {
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .grand-total .value {
            font-size: 20px;
            font-weight: 700;
            font-family: 'Consolas', monospace;
        }
        
        /* ==================== PAYMENT INFO ==================== */
        .payment-info {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 12px;
            margin-bottom: 16px;
        }
        .payment-info-title {
            font-size: 9px;
            color: #64748b;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 8px;
            font-weight: 600;
        }
        .payment-row {
            display: flex;
            justify-content: space-between;
            font-size: 10px;
            margin-bottom: 4px;
        }
        .payment-row:last-child {
            margin-bottom: 0;
        }
        .payment-row .label {
            color: #64748b;
        }
        .payment-row .value {
            font-weight: 600;
            color: #1e293b;
        }
        
        /* ==================== SIGNATURE ==================== */
        .signature-section {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 40px;
            margin-top: 24px;
            padding-top: 16px;
            border-top: 1px dashed #e2e8f0;
        }
        .signature-box {
            text-align: center;
        }
        .signature-box .title {
            font-size: 10px;
            color: #64748b;
            margin-bottom: 50px;
        }
        .signature-line {
            border-top: 1px solid #1e293b;
            padding-top: 6px;
        }
        .signature-box .name {
            font-size: 10px;
            font-weight: 600;
            color: #1e293b;
        }
        
        /* ==================== FOOTER ==================== */
        .slip-footer {
            text-align: center;
            margin-top: 16px;
            padding-top: 12px;
            border-top: 1px solid #e2e8f0;
            font-size: 8px;
            color: #94a3b8;
        }
        .slip-footer .page-info {
            margin-top: 4px;
            font-weight: 600;
            color: #64748b;
        }
        
        /* ==================== PRINT INDICATOR ==================== */
        .print-indicator {
            position: fixed;
            top: 20px;
            right: 20px;
            background: #5a67d8;
            color: white;
            padding: 16px 24px;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            z-index: 9999;
            box-shadow: 0 4px 20px rgba(90,103,216,0.3);
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .print-indicator i {
            font-size: 18px;
        }
        
        /* ==================== PRINT STYLES ==================== */
        @media print {
            body {
                padding: 0;
                margin: 0;
                background: #fff;
            }
            
            .slip-container {
                margin: 0;
                padding: 15mm;
                border: none;
                box-shadow: none;
                page-break-inside: avoid;
            }
            
            .page-break {
                page-break-after: always;
            }
            
            .print-indicator {
                display: none !important;
            }
            
            @page {
                size: A4 portrait;
                margin: 10mm;
            }
            
            /* Preserve colors */
            .slip-header,
            .grand-total,
            .kehadiran-item.highlight,
            .section-header,
            .karyawan-avatar,
            .lapak-icon,
            .badge-status,
            .badge-jenis {
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
                color-adjust: exact !important;
            }
        }
        
        /* ==================== RESPONSIVE ==================== */
        @media (max-width: 768px) {
            .slip-container {
                margin: 5px;
                padding: 16px;
            }
            .info-section {
                grid-template-columns: 1fr;
            }
            .kehadiran-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            .signature-section {
                gap: 20px;
            }
        }
    </style>
</head>
<body>
    <!-- Print Indicator -->
    <div class="print-indicator" id="printIndicator">
        <i class="fas fa-print"></i>
        <span>Siap Dicetak: <?= count($penggajian_list) ?> Slip Gaji</span>
    </div>
    
    <?php foreach($penggajian_list as $index => $p): ?>
        
        <?php
        // Nama bulan
        $nama_bulan = isset($bulan_list[$p->bulan]) ? $bulan_list[$p->bulan] : '';
        $is_last = ($index === count($penggajian_list) - 1);
        
        // Get lapak info
        $lapak_nama = '';
        $lapak_kode = '';
        $lapak_jenis = '';
        if (!empty($p->nama_lapak)) {
            $lapak_nama = $p->nama_lapak;
        } elseif (!empty($p->lapak_utama)) {
            $lapak_nama = $p->lapak_utama;
        }
        if (!empty($p->kode_lapak)) {
            $lapak_kode = $p->kode_lapak;
        }
        if (!empty($p->jenis_lokasi_lapak)) {
            $lapak_jenis = $p->jenis_lokasi_lapak;
        } elseif (!empty($p->jenis_lokasi)) {
            $lapak_jenis = $p->jenis_lokasi;
        }
        
        // Jenis class
        $jenisClass = 'badge-pasar';
        if ($lapak_jenis == 'kampus') $jenisClass = 'badge-kampus';
        elseif ($lapak_jenis == 'perumahan') $jenisClass = 'badge-perumahan';
        elseif ($lapak_jenis == 'perkantoran') $jenisClass = 'badge-perkantoran';
        
        // Status class
        $statusClass = 'badge-draft';
        switch($p->status) {
            case 'approved': $statusClass = 'badge-approved'; break;
            case 'paid': $statusClass = 'badge-paid'; break;
            case 'sent': $statusClass = 'badge-sent'; break;
        }
        
        // Kehadiran
        $hari_kerja = $p->total_hari_kerja_efektif ?? 0;
        $hari_libur = $p->total_hari_libur ?? 0;
        $hari_alpha = $p->total_alpha ?? 0;
        $hari_sakit = $p->total_sakit ?? 0;
        ?>
        
        <div class="slip-container <?= !$is_last ? 'page-break' : '' ?>">
            
            <!-- Header -->
            <div class="slip-header">
                <div class="company-logo">
                    <?= strtoupper(substr($company->company_name ?? 'NC', 0, 2)); ?>
                </div>
                <div class="company-info">
                    <h1><?= $company->company_name ?? 'NASI COKOT' ?></h1>
                    <p>
                        <?= $company->company_address ?? 'Jl. Kuliner Raya No. 123, Surabaya' ?><br>
                        Telp: <?= $company->company_phone ?? '031-1234567' ?> | Email: <?= $company->company_email ?? 'info@nasicokot.com' ?>
                    </p>
                </div>
                <div class="slip-badge">Slip Gaji</div>
            </div>
            
            <!-- Title -->
            <div class="slip-title">
                <h2>Slip Gaji Karyawan</h2>
                <div class="periode">Periode: <?= $nama_bulan ?> <?= $p->tahun ?></div>
            </div>
            
            <!-- Karyawan Card -->
            <div class="karyawan-card">
                <div class="karyawan-avatar">
                    <?= strtoupper(substr($p->nama_karyawan ?? 'K', 0, 2)); ?>
                </div>
                <div class="karyawan-detail">
                    <h3><?= $p->nama_karyawan ?></h3>
                    <div class="meta">
                        <span><i class="fas fa-building"></i> <?= $p->nama_divisi ?></span>
                    </div>
                    <div class="karyawan-badges">
                        <span class="badge-nik"><?= $p->nik ?></span>
                        <span class="badge-kode"><?= $p->kode_gaji ?></span>
                        <span class="badge-status <?= $statusClass ?>"><?= strtoupper($p->status) ?></span>
                    </div>
                </div>
                <div class="gaji-harian-box">
                    <div class="label">Gaji/Hari</div>
                    <div class="value">Rp <?= number_format($p->gaji_pokok_harian ?? 0, 0, ',', '.') ?></div>
                </div>
            </div>
            
            <!-- Lapak Card (jika ada) -->
            <?php if (!empty($lapak_nama)): ?>
            <div class="lapak-card">
                <div class="lapak-header">
                    <div class="lapak-icon">
                        <i class="fas fa-store"></i>
                    </div>
                    <div class="lapak-info">
                        <h4><?= $lapak_nama ?></h4>
                        <?php if (!empty($lapak_kode)): ?>
                        <div class="lapak-code"><?= $lapak_kode ?></div>
                        <?php endif; ?>
                    </div>
                    <?php if (!empty($lapak_jenis)): ?>
                    <span class="badge-jenis <?= $jenisClass ?>"><?= ucfirst($lapak_jenis) ?></span>
                    <?php endif; ?>
                </div>
                
                <?php if (!empty($p->breakdown_lapak) && is_array($p->breakdown_lapak) && count($p->breakdown_lapak) > 1): ?>
                <table class="breakdown-table">
                    <thead>
                        <tr>
                            <th>Lapak</th>
                            <th>Hari</th>
                            <th>Omset</th>
                            <th>Bonus</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($p->breakdown_lapak as $bl): ?>
                        <tr>
                            <td><?= $bl->nama_lapak ?? '-' ?></td>
                            <td class="number"><?= $bl->jumlah_hari ?? 0 ?></td>
                            <td class="number">Rp <?= number_format($bl->total_omset ?? 0, 0, ',', '.') ?></td>
                            <td class="number">Rp <?= number_format($bl->bonus ?? 0, 0, ',', '.') ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>
            </div>
            <?php endif; ?>
            
            <!-- Kehadiran Section -->
            <div class="kehadiran-section">
                <div class="kehadiran-grid">
                    <div class="kehadiran-item highlight">
                        <div class="value"><?= $hari_kerja ?></div>
                        <div class="label">Hari Kerja</div>
                    </div>
                    <div class="kehadiran-item">
                        <div class="value"><?= $hari_libur ?></div>
                        <div class="label">Hari Libur</div>
                    </div>
                    <div class="kehadiran-item">
                        <div class="value"><?= $hari_sakit ?></div>
                        <div class="label">Sakit</div>
                    </div>
                    <div class="kehadiran-item">
                        <div class="value"><?= $hari_alpha ?></div>
                        <div class="label">Alpha</div>
                    </div>
                </div>
            </div>
            
            <!-- Pendapatan Section -->
            <div class="section-box">
                <div class="section-header pendapatan">
                    <i class="fas fa-plus-circle"></i> Pendapatan
                </div>
                <table class="component-table">
                    <tbody>
                        <tr>
                            <td class="label-cell">Gaji Pokok Bersih</td>
                            <td class="desc-cell"><?= $hari_kerja ?> hari × Rp <?= number_format($p->gaji_pokok_harian ?? 0, 0, ',', '.') ?></td>
                            <td class="amount-cell">Rp <?= number_format($p->gaji_pokok_bersih ?? 0, 0, ',', '.') ?></td>
                        </tr>
                        <?php if (($p->total_bonus_omset ?? 0) > 0): ?>
                        <tr>
                            <td class="label-cell">Bonus Omset Bulanan</td>
                            <td class="desc-cell">Berdasarkan target</td>
                            <td class="amount-cell">Rp <?= number_format($p->total_bonus_omset, 0, ',', '.') ?></td>
                        </tr>
                        <?php endif; ?>
                        <?php if (($p->total_uang_bensin ?? 0) > 0): ?>
                        <tr>
                            <td class="label-cell">Uang Bensin</td>
                            <td class="desc-cell">Tunjangan transportasi</td>
                            <td class="amount-cell">Rp <?= number_format($p->total_uang_bensin, 0, ',', '.') ?></td>
                        </tr>
                        <?php endif; ?>
                        <?php if (($p->total_uang_bersih_alat ?? 0) > 0): ?>
                        <tr>
                            <td class="label-cell">Uang Bersih Alat</td>
                            <td class="desc-cell">Perawatan peralatan</td>
                            <td class="amount-cell">Rp <?= number_format($p->total_uang_bersih_alat, 0, ',', '.') ?></td>
                        </tr>
                        <?php endif; ?>
                        <?php if (($p->tunjangan_lainnya ?? 0) > 0): ?>
                        <tr>
                            <td class="label-cell">Tunjangan Lainnya</td>
                            <td class="desc-cell">-</td>
                            <td class="amount-cell">Rp <?= number_format($p->tunjangan_lainnya, 0, ',', '.') ?></td>
                        </tr>
                        <?php endif; ?>
                        <tr class="total-row">
                            <td class="label-cell" colspan="2"><strong>TOTAL PENDAPATAN</strong></td>
                            <td class="amount-cell green">Rp <?= number_format($p->total_pendapatan ?? 0, 0, ',', '.') ?></td>
                        </tr>
                    </tbody>
                </table>
            </div>
            
            <!-- Potongan Section -->
            <div class="section-box">
                <div class="section-header potongan">
                    <i class="fas fa-minus-circle"></i> Potongan
                </div>
                <table class="component-table">
                    <tbody>
                        <?php 
                        $has_potongan = false;
                        if (($p->potongan_libur_lebih ?? 0) > 0): $has_potongan = true; 
                        ?>
                        <tr>
                            <td class="label-cell">Potongan Libur Lebih</td>
                            <td class="desc-cell">Melebihi jatah libur</td>
                            <td class="amount-cell">Rp <?= number_format($p->potongan_libur_lebih, 0, ',', '.') ?></td>
                        </tr>
                        <?php endif; ?>
                        <?php if (($p->potongan_pinjaman ?? 0) > 0): $has_potongan = true; ?>
                        <tr>
                            <td class="label-cell">Potongan Pinjaman/Kasbon</td>
                            <td class="desc-cell">Cicilan bulanan</td>
                            <td class="amount-cell">Rp <?= number_format($p->potongan_pinjaman, 0, ',', '.') ?></td>
                        </tr>
                        <?php endif; ?>
                        <?php if (($p->potongan_bpjs ?? 0) > 0): $has_potongan = true; ?>
                        <tr>
                            <td class="label-cell">Potongan BPJS</td>
                            <td class="desc-cell">Iuran bulanan</td>
                            <td class="amount-cell">Rp <?= number_format($p->potongan_bpjs, 0, ',', '.') ?></td>
                        </tr>
                        <?php endif; ?>
                        <?php if (($p->potongan_lainnya ?? 0) > 0): $has_potongan = true; ?>
                        <tr>
                            <td class="label-cell">Potongan Lainnya</td>
                            <td class="desc-cell">-</td>
                            <td class="amount-cell">Rp <?= number_format($p->potongan_lainnya, 0, ',', '.') ?></td>
                        </tr>
                        <?php endif; ?>
                        <?php if (!$has_potongan): ?>
                        <tr>
                            <td colspan="3" class="empty-row">Tidak ada potongan</td>
                        </tr>
                        <?php endif; ?>
                        <tr class="total-row">
                            <td class="label-cell" colspan="2"><strong>TOTAL POTONGAN</strong></td>
                            <td class="amount-cell red">Rp <?= number_format($p->total_potongan ?? 0, 0, ',', '.') ?></td>
                        </tr>
                    </tbody>
                </table>
            </div>
            
            <!-- Grand Total -->
            <div class="grand-total">
                <div class="label">
                    <i class="fas fa-wallet"></i> Gaji Bersih Diterima
                </div>
                <div class="value">Rp <?= number_format($p->gaji_bersih ?? 0, 0, ',', '.') ?></div>
            </div>
            
            <!-- Payment Info -->
            <?php if (!empty($p->tanggal_bayar) || !empty($p->metode_pembayaran)): ?>
            <div class="payment-info">
                <div class="payment-info-title">Informasi Pembayaran</div>
                <?php if (!empty($p->tanggal_bayar)): ?>
                <div class="payment-row">
                    <span class="label">Tanggal Pembayaran:</span>
                    <span class="value"><?= date('d F Y', strtotime($p->tanggal_bayar)) ?></span>
                </div>
                <?php endif; ?>
                <?php if (!empty($p->metode_pembayaran)): ?>
                <div class="payment-row">
                    <span class="label">Metode Pembayaran:</span>
                    <span class="value"><?= ucfirst($p->metode_pembayaran) ?></span>
                </div>
                <?php endif; ?>
                <?php if (!empty($p->no_rekening)): ?>
                <div class="payment-row">
                    <span class="label">No. Rekening:</span>
                    <span class="value"><?= $p->no_rekening ?></span>
                </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>
            
            <!-- Signature Section -->
            <div class="signature-section">
                <div class="signature-box">
                    <div class="title">Karyawan</div>
                    <div class="signature-line">
                        <div class="name"><?= $p->nama_karyawan ?></div>
                    </div>
                </div>
                <div class="signature-box">
                    <div class="title">HRD Manager</div>
                    <div class="signature-line">
                        <div class="name">(..............................)</div>
                    </div>
                </div>
            </div>
            
            <!-- Footer -->
            <div class="slip-footer">
                Slip gaji ini dibuat secara otomatis oleh sistem pada <?= date('d/m/Y H:i:s') ?><br>
                Dokumen ini sah tanpa tanda tangan basah | <strong><?= $company->company_name ?? 'Nasi Cokot' ?> HR System</strong>
                <div class="page-info">Slip <?= ($index + 1) ?> dari <?= count($penggajian_list) ?></div>
            </div>
            
        </div>
        
    <?php endforeach; ?>
    
    <!-- Font Awesome (for icons) -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    
    <!-- Auto Print Script -->
    <script>
        window.onload = function() {
            // Hide indicator and trigger print after delay
            setTimeout(function() {
                var indicator = document.getElementById('printIndicator');
                if (indicator) {
                    indicator.style.opacity = '0';
                    indicator.style.transform = 'translateX(20px)';
                    indicator.style.transition = 'all 0.3s ease';
                }
                
                // Trigger print
                setTimeout(function() {
                    window.print();
                }, 300);
            }, 1000);
        };
        
        // Show success message after print
        window.onafterprint = function() {
            var indicator = document.getElementById('printIndicator');
            if (indicator) {
                indicator.innerHTML = '<i class="fas fa-check-circle"></i><span>Selesai Dicetak!</span>';
                indicator.style.background = '#16a34a';
                indicator.style.opacity = '1';
                indicator.style.transform = 'translateX(0)';
                
                setTimeout(function() {
                    indicator.style.opacity = '0';
                }, 2000);
            }
        };
    </script>
</body>
</html>