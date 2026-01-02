<!-- File: views/penggajian/print_slip.php -->
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Slip Gaji - <?= $penggajian->nama_karyawan ?> - <?= $nama_bulan ?> <?= $penggajian->tahun ?></title>
    
    <style>
        /* ========================================
           PRINT SLIP - SLIP GAJI INDIVIDUAL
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
            padding: 20px;
        }
        
        /* Slip Container */
        .slip-container {
            max-width: 800px;
            margin: 0 auto;
            padding: 28px;
            background: #fff;
            border: 1px solid #e2e8f0;
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
            border-radius: 12px;
        }
        
        /* ==================== HEADER ==================== */
        .slip-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding-bottom: 20px;
            border-bottom: 3px solid #5a67d8;
            margin-bottom: 20px;
        }
        .company-logo {
            width: 64px;
            height: 64px;
            background: #5a67d8;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            font-weight: 700;
            font-size: 22px;
            flex-shrink: 0;
        }
        .company-info {
            flex: 1;
            padding-left: 18px;
        }
        .company-info h1 {
            font-size: 20px;
            font-weight: 700;
            color: #1e293b;
            margin-bottom: 4px;
        }
        .company-info p {
            font-size: 10px;
            color: #64748b;
            line-height: 1.5;
        }
        .slip-badge {
            background: #5a67d8;
            color: #fff;
            padding: 10px 20px;
            border-radius: 8px;
            font-weight: 600;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        /* ==================== TITLE ==================== */
        .slip-title {
            text-align: center;
            margin-bottom: 20px;
        }
        .slip-title h2 {
            font-size: 16px;
            font-weight: 700;
            color: #1e293b;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 6px;
        }
        .slip-title .periode {
            font-size: 14px;
            color: #5a67d8;
            font-weight: 600;
        }
        
        /* ==================== KARYAWAN CARD ==================== */
        .karyawan-card {
            display: flex;
            align-items: center;
            gap: 16px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 16px;
            margin-bottom: 20px;
        }
        .karyawan-avatar {
            width: 56px;
            height: 56px;
            border-radius: 10px;
            background: #5a67d8;
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 18px;
            flex-shrink: 0;
        }
        .karyawan-detail {
            flex: 1;
        }
        .karyawan-detail h3 {
            font-size: 15px;
            font-weight: 700;
            color: #1e293b;
            margin-bottom: 4px;
        }
        .karyawan-detail .meta {
            font-size: 11px;
            color: #64748b;
            margin-bottom: 6px;
        }
        .karyawan-badges {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }
        .badge-nik {
            background: #dbeafe;
            color: #1e40af;
            font-size: 10px;
            padding: 3px 10px;
            border-radius: 4px;
            font-weight: 600;
        }
        .badge-kode {
            background: #f1f5f9;
            color: #475569;
            font-size: 10px;
            padding: 3px 10px;
            border-radius: 4px;
            font-weight: 600;
            font-family: 'Consolas', monospace;
        }
        .badge-status {
            font-size: 10px;
            padding: 3px 10px;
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
            padding-left: 16px;
            border-left: 1px solid #e2e8f0;
        }
        .gaji-harian-box .label {
            font-size: 10px;
            color: #64748b;
            margin-bottom: 2px;
        }
        .gaji-harian-box .value {
            font-size: 16px;
            font-weight: 700;
            color: #16a34a;
            font-family: 'Consolas', monospace;
        }
        
        /* ==================== LAPAK CARD ==================== */
        .lapak-card {
            background: #f0f9ff;
            border: 1px solid #bae6fd;
            border-radius: 10px;
            padding: 14px;
            margin-bottom: 20px;
        }
        .lapak-header {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .lapak-icon {
            width: 36px;
            height: 36px;
            background: #0891b2;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            font-size: 16px;
            flex-shrink: 0;
        }
        .lapak-info {
            flex: 1;
        }
        .lapak-info h4 {
            font-size: 12px;
            font-weight: 600;
            color: #0e7490;
            margin-bottom: 2px;
        }
        .lapak-info .lapak-code {
            font-size: 10px;
            color: #64748b;
            font-family: 'Consolas', monospace;
        }
        .badge-jenis {
            display: inline-block;
            width: 80px;
            text-align: center;
            font-size: 9px;
            padding: 3px 0;
            border-radius: 4px;
            font-weight: 600;
        }
        .badge-pasar { background: #dcfce7; color: #166534; }
        .badge-kampus { background: #cffafe; color: #0e7490; }
        .badge-perumahan { background: #fef3c7; color: #92400e; }
        .badge-perkantoran { background: #dbeafe; color: #1e40af; }
        
        /* Breakdown Lapak */
        .breakdown-section {
            margin-top: 12px;
            padding-top: 12px;
            border-top: 1px dashed #bae6fd;
        }
        .breakdown-title {
            font-size: 10px;
            color: #0e7490;
            font-weight: 600;
            margin-bottom: 8px;
        }
        .breakdown-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 10px;
        }
        .breakdown-table th {
            background: #e0f2fe;
            color: #0369a1;
            padding: 8px 10px;
            text-align: left;
            font-weight: 600;
            border: 1px solid #bae6fd;
        }
        .breakdown-table td {
            padding: 6px 10px;
            border: 1px solid #e0f2fe;
        }
        .breakdown-table td.number {
            text-align: right;
            font-family: 'Consolas', monospace;
        }
        
        /* ==================== INFO GRID ==================== */
        .info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
            margin-bottom: 20px;
        }
        .info-card {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 12px 14px;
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
            font-size: 11px;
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
        
        /* ==================== KEHADIRAN ==================== */
        .kehadiran-section {
            margin-bottom: 20px;
        }
        .kehadiran-title {
            font-size: 10px;
            color: #64748b;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 10px;
            font-weight: 600;
        }
        .kehadiran-grid {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 10px;
        }
        .kehadiran-item {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 12px;
            text-align: center;
        }
        .kehadiran-item.highlight {
            background: #5a67d8;
            border-color: #5a67d8;
            color: #fff;
        }
        .kehadiran-item .value {
            font-size: 20px;
            font-weight: 700;
            line-height: 1;
            margin-bottom: 4px;
        }
        .kehadiran-item .label {
            font-size: 9px;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }
        .kehadiran-item.highlight .label {
            opacity: 0.9;
        }
        
        /* ==================== SECTION BOX ==================== */
        .section-box {
            margin-bottom: 16px;
        }
        .section-header {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 10px 14px;
            border-radius: 8px 8px 0 0;
            font-weight: 600;
            font-size: 11px;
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
        
        /* Component Table */
        .component-table {
            width: 100%;
            border-collapse: collapse;
        }
        .component-table td {
            padding: 10px 14px;
            font-size: 11px;
            border: 1px solid #e2e8f0;
        }
        .component-table .label-cell {
            width: 45%;
            color: #1e293b;
        }
        .component-table .desc-cell {
            width: 30%;
            color: #64748b;
            font-size: 10px;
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
            padding: 12px 14px;
        }
        .component-table tr.total-row .amount-cell.green {
            color: #16a34a;
            font-size: 13px;
        }
        .component-table tr.total-row .amount-cell.red {
            color: #dc2626;
            font-size: 13px;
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
            border-radius: 10px;
            padding: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin: 20px 0;
        }
        .grand-total .label {
            font-size: 14px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .grand-total .label i {
            font-size: 20px;
        }
        .grand-total .value {
            font-size: 24px;
            font-weight: 700;
            font-family: 'Consolas', monospace;
        }
        
        /* ==================== PAYMENT INFO ==================== */
        .payment-info {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 14px;
            margin-bottom: 20px;
        }
        .payment-info-title {
            font-size: 10px;
            color: #64748b;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 10px;
            font-weight: 600;
        }
        .payment-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 16px;
        }
        .payment-item .label {
            font-size: 10px;
            color: #64748b;
            margin-bottom: 2px;
        }
        .payment-item .value {
            font-size: 12px;
            font-weight: 600;
            color: #1e293b;
        }
        
        /* ==================== SIGNATURE ==================== */
        .signature-section {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 60px;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px dashed #e2e8f0;
        }
        .signature-box {
            text-align: center;
        }
        .signature-box .title {
            font-size: 11px;
            color: #64748b;
            margin-bottom: 60px;
        }
        .signature-line {
            border-top: 1px solid #1e293b;
            padding-top: 8px;
        }
        .signature-box .name {
            font-size: 11px;
            font-weight: 600;
            color: #1e293b;
        }
        
        /* ==================== FOOTER ==================== */
        .slip-footer {
            text-align: center;
            margin-top: 24px;
            padding-top: 16px;
            border-top: 1px solid #e2e8f0;
            font-size: 9px;
            color: #94a3b8;
        }
        .slip-footer strong {
            color: #64748b;
        }
        
        /* ==================== PRINT STYLES ==================== */
        @media print {
            body {
                padding: 0;
                background: #fff;
            }
            
            .slip-container {
                max-width: 100%;
                margin: 0;
                padding: 15mm;
                border: none;
                border-radius: 0;
                box-shadow: none;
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
            .badge-jenis,
            .company-logo,
            .slip-badge {
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
                color-adjust: exact !important;
            }
        }
        
        /* ==================== RESPONSIVE ==================== */
        @media (max-width: 768px) {
            body {
                padding: 10px;
            }
            .slip-container {
                padding: 16px;
            }
            .slip-header {
                flex-direction: column;
                text-align: center;
                gap: 12px;
            }
            .company-info {
                padding-left: 0;
            }
            .info-grid {
                grid-template-columns: 1fr;
            }
            .kehadiran-grid {
                grid-template-columns: repeat(3, 1fr);
            }
            .payment-grid {
                grid-template-columns: 1fr;
            }
            .signature-section {
                gap: 30px;
            }
            .karyawan-card {
                flex-direction: column;
                text-align: center;
            }
            .gaji-harian-box {
                border-left: none;
                border-top: 1px solid #e2e8f0;
                padding-left: 0;
                padding-top: 12px;
                margin-top: 12px;
            }
        }
    </style>
</head>
<body>
    <?php
    // Get lapak info
    $lapak_nama = '';
    $lapak_kode = '';
    $lapak_jenis = '';
    if (!empty($penggajian->nama_lapak)) {
        $lapak_nama = $penggajian->nama_lapak;
    } elseif (!empty($penggajian->lapak_utama)) {
        $lapak_nama = $penggajian->lapak_utama;
    }
    if (!empty($penggajian->kode_lapak)) {
        $lapak_kode = $penggajian->kode_lapak;
    }
    if (!empty($penggajian->jenis_lokasi_lapak)) {
        $lapak_jenis = $penggajian->jenis_lokasi_lapak;
    } elseif (!empty($penggajian->jenis_lokasi)) {
        $lapak_jenis = $penggajian->jenis_lokasi;
    }
    
    // Jenis class
    $jenisClass = 'badge-pasar';
    if ($lapak_jenis == 'kampus') $jenisClass = 'badge-kampus';
    elseif ($lapak_jenis == 'perumahan') $jenisClass = 'badge-perumahan';
    elseif ($lapak_jenis == 'perkantoran') $jenisClass = 'badge-perkantoran';
    
    // Status class
    $statusClass = 'badge-draft';
    switch($penggajian->status) {
        case 'approved': $statusClass = 'badge-approved'; break;
        case 'paid': $statusClass = 'badge-paid'; break;
        case 'sent': $statusClass = 'badge-sent'; break;
    }
    
    // Kehadiran
    $hari_kerja = $penggajian->total_hari_kerja_efektif ?? 0;
    $libur_wajib = $penggajian->total_libur_wajib ?? 0;
    $libur_tambahan = $penggajian->total_libur_tambahan ?? 0;
    $hari_sakit = $penggajian->total_sakit ?? 0;
    $hari_alpha = $penggajian->total_alpha ?? 0;
    ?>
    
    <div class="slip-container">
        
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
            <div class="periode">Periode: <?= $nama_bulan ?> <?= $penggajian->tahun ?></div>
        </div>
        
        <!-- Karyawan Card -->
        <div class="karyawan-card">
            <div class="karyawan-avatar">
                <?= strtoupper(substr($penggajian->nama_karyawan ?? 'K', 0, 2)); ?>
            </div>
            <div class="karyawan-detail">
                <h3><?= $penggajian->nama_karyawan ?></h3>
                <div class="meta">
                    <span><?= $penggajian->nama_divisi ?></span>
                </div>
                <div class="karyawan-badges">
                    <span class="badge-nik"><?= $penggajian->nik ?></span>
                    <span class="badge-kode"><?= $penggajian->kode_gaji ?></span>
                    <span class="badge-status <?= $statusClass ?>"><?= strtoupper($penggajian->status) ?></span>
                </div>
            </div>
            <div class="gaji-harian-box">
                <div class="label">Gaji/Hari</div>
                <div class="value">Rp <?= number_format($penggajian->gaji_pokok_harian ?? 0, 0, ',', '.') ?></div>
            </div>
        </div>
        
        <!-- Lapak Card (jika ada) -->
        <?php if (!empty($lapak_nama)): ?>
        <div class="lapak-card">
            <div class="lapak-header">
                <div class="lapak-icon">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                        <polyline points="9 22 9 12 15 12 15 22"></polyline>
                    </svg>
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
            
            <?php if (!empty($breakdown_lapak) && is_array($breakdown_lapak) && count($breakdown_lapak) > 1): ?>
            <div class="breakdown-section">
                <div class="breakdown-title">Breakdown per Lapak</div>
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
                        <?php foreach ($breakdown_lapak as $bl): ?>
                        <tr>
                            <td><?= $bl->nama_lapak ?? '-' ?></td>
                            <td class="number"><?= $bl->jumlah_hari ?? 0 ?></td>
                            <td class="number">Rp <?= number_format($bl->total_omset ?? 0, 0, ',', '.') ?></td>
                            <td class="number">Rp <?= number_format($bl->bonus ?? 0, 0, ',', '.') ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>
        
        <!-- Kehadiran Section -->
        <div class="kehadiran-section">
            <div class="kehadiran-title">Rekap Kehadiran</div>
            <div class="kehadiran-grid">
                <div class="kehadiran-item highlight">
                    <div class="value"><?= $hari_kerja ?></div>
                    <div class="label">Hari Kerja</div>
                </div>
                <div class="kehadiran-item">
                    <div class="value"><?= $libur_wajib ?></div>
                    <div class="label">Libur Wajib</div>
                </div>
                <div class="kehadiran-item">
                    <div class="value"><?= $libur_tambahan ?></div>
                    <div class="label">Libur Tambahan</div>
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
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="12" y1="8" x2="12" y2="16"></line>
                    <line x1="8" y1="12" x2="16" y2="12"></line>
                </svg>
                Pendapatan
            </div>
            <table class="component-table">
                <tbody>
                    <tr>
                        <td class="label-cell">Gaji Pokok Bersih</td>
                        <td class="desc-cell"><?= $hari_kerja ?> hari × Rp <?= number_format($penggajian->gaji_pokok_harian ?? 0, 0, ',', '.') ?></td>
                        <td class="amount-cell">Rp <?= number_format($penggajian->gaji_pokok_bersih ?? 0, 0, ',', '.') ?></td>
                    </tr>
                    <?php if (($penggajian->total_bonus_omset ?? 0) > 0): ?>
                    <tr>
                        <td class="label-cell">Bonus Omset Bulanan</td>
                        <td class="desc-cell">Berdasarkan target</td>
                        <td class="amount-cell">Rp <?= number_format($penggajian->total_bonus_omset, 0, ',', '.') ?></td>
                    </tr>
                    <?php endif; ?>
                    <?php if (($penggajian->total_uang_bensin ?? 0) > 0): ?>
                    <tr>
                        <td class="label-cell">Uang Bensin</td>
                        <td class="desc-cell">Tunjangan transportasi</td>
                        <td class="amount-cell">Rp <?= number_format($penggajian->total_uang_bensin, 0, ',', '.') ?></td>
                    </tr>
                    <?php endif; ?>
                    <?php if (($penggajian->total_uang_bersih_alat ?? 0) > 0): ?>
                    <tr>
                        <td class="label-cell">Uang Bersih Alat</td>
                        <td class="desc-cell">Perawatan peralatan</td>
                        <td class="amount-cell">Rp <?= number_format($penggajian->total_uang_bersih_alat, 0, ',', '.') ?></td>
                    </tr>
                    <?php endif; ?>
                    <?php if (($penggajian->tunjangan_lainnya ?? 0) > 0): ?>
                    <tr>
                        <td class="label-cell">Tunjangan Lainnya</td>
                        <td class="desc-cell">-</td>
                        <td class="amount-cell">Rp <?= number_format($penggajian->tunjangan_lainnya, 0, ',', '.') ?></td>
                    </tr>
                    <?php endif; ?>
                    <tr class="total-row">
                        <td class="label-cell" colspan="2"><strong>TOTAL PENDAPATAN</strong></td>
                        <td class="amount-cell green">Rp <?= number_format($penggajian->total_pendapatan ?? 0, 0, ',', '.') ?></td>
                    </tr>
                </tbody>
            </table>
        </div>
        
        <!-- Potongan Section -->
        <div class="section-box">
            <div class="section-header potongan">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="8" y1="12" x2="16" y2="12"></line>
                </svg>
                Potongan
            </div>
            <table class="component-table">
                <tbody>
                    <?php 
                    $has_potongan = false;
                    if (($penggajian->potongan_libur_lebih ?? 0) > 0): $has_potongan = true; 
                    ?>
                    <tr>
                        <td class="label-cell">Potongan Libur Lebih</td>
                        <td class="desc-cell"><?= $penggajian->jumlah_libur_lebih ?? 0 ?> hari</td>
                        <td class="amount-cell">Rp <?= number_format($penggajian->potongan_libur_lebih, 0, ',', '.') ?></td>
                    </tr>
                    <?php endif; ?>
                    <?php if (($penggajian->potongan_pinjaman ?? 0) > 0): $has_potongan = true; ?>
                    <tr>
                        <td class="label-cell">Potongan Pinjaman/Kasbon</td>
                        <td class="desc-cell">Cicilan bulanan</td>
                        <td class="amount-cell">Rp <?= number_format($penggajian->potongan_pinjaman, 0, ',', '.') ?></td>
                    </tr>
                    <?php endif; ?>
                    <?php if (($penggajian->potongan_bpjs ?? 0) > 0): $has_potongan = true; ?>
                    <tr>
                        <td class="label-cell">Potongan BPJS</td>
                        <td class="desc-cell">Iuran bulanan</td>
                        <td class="amount-cell">Rp <?= number_format($penggajian->potongan_bpjs, 0, ',', '.') ?></td>
                    </tr>
                    <?php endif; ?>
                    <?php if (($penggajian->potongan_lainnya ?? 0) > 0): $has_potongan = true; ?>
                    <tr>
                        <td class="label-cell">Potongan Lainnya</td>
                        <td class="desc-cell">-</td>
                        <td class="amount-cell">Rp <?= number_format($penggajian->potongan_lainnya, 0, ',', '.') ?></td>
                    </tr>
                    <?php endif; ?>
                    <?php if (!$has_potongan): ?>
                    <tr>
                        <td colspan="3" class="empty-row">Tidak ada potongan</td>
                    </tr>
                    <?php endif; ?>
                    <tr class="total-row">
                        <td class="label-cell" colspan="2"><strong>TOTAL POTONGAN</strong></td>
                        <td class="amount-cell red">Rp <?= number_format($penggajian->total_potongan ?? 0, 0, ',', '.') ?></td>
                    </tr>
                </tbody>
            </table>
        </div>
        
        <!-- Grand Total -->
        <div class="grand-total">
            <div class="label">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <rect x="2" y="4" width="20" height="16" rx="2"></rect>
                    <path d="M12 10v4M10 12h4"></path>
                </svg>
                Gaji Bersih Diterima
            </div>
            <div class="value">Rp <?= number_format($penggajian->gaji_bersih ?? 0, 0, ',', '.') ?></div>
        </div>
        
        <!-- Payment Info -->
        <?php if (!empty($penggajian->tanggal_bayar) || !empty($penggajian->metode_pembayaran) || !empty($penggajian->no_rekening)): ?>
        <div class="payment-info">
            <div class="payment-info-title">Informasi Pembayaran</div>
            <div class="payment-grid">
                <?php if (!empty($penggajian->tanggal_bayar)): ?>
                <div class="payment-item">
                    <div class="label">Tanggal Pembayaran</div>
                    <div class="value"><?= date('d F Y', strtotime($penggajian->tanggal_bayar)) ?></div>
                </div>
                <?php endif; ?>
                <?php if (!empty($penggajian->metode_pembayaran)): ?>
                <div class="payment-item">
                    <div class="label">Metode Pembayaran</div>
                    <div class="value"><?= ucfirst($penggajian->metode_pembayaran) ?></div>
                </div>
                <?php endif; ?>
                <?php if (!empty($penggajian->no_rekening)): ?>
                <div class="payment-item">
                    <div class="label">No. Rekening</div>
                    <div class="value"><?= $penggajian->no_rekening ?></div>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Signature Section -->
        <div class="signature-section">
            <div class="signature-box">
                <div class="title">Karyawan</div>
                <div class="signature-line">
                    <div class="name"><?= $penggajian->nama_karyawan ?></div>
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
        </div>
        
    </div>
    
    <!-- Auto Print Script -->
    <script>
        window.onload = function() {
            // Check if download parameter exists
            var urlParams = new URLSearchParams(window.location.search);
            var isDownload = urlParams.get('download') === '1';
            
            // Trigger print after short delay
            setTimeout(function() {
                window.print();
            }, 500);
        };
    </script>
</body>
</html>