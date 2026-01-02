<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>

<?php
// Pastikan variabel tersedia
$penggajian = isset($penggajian) ? $penggajian : (object)[];
$bulan_list = isset($bulan_list) ? $bulan_list : [
    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
];

// Ambil data lapak dengan berbagai kemungkinan field
$lapak_nama = '';
$lapak_kode = '';
$lapak_jenis = '';
$lapak_id = null;

if (!empty($penggajian->nama_lapak)) {
    $lapak_nama = $penggajian->nama_lapak;
} elseif (!empty($penggajian->lapak_utama)) {
    $lapak_nama = $penggajian->lapak_utama;
} elseif (!empty($penggajian->lapak_nama)) {
    $lapak_nama = $penggajian->lapak_nama;
}

if (!empty($penggajian->kode_lapak)) {
    $lapak_kode = $penggajian->kode_lapak;
} elseif (!empty($penggajian->kode_lapak_utama)) {
    $lapak_kode = $penggajian->kode_lapak_utama;
}

if (!empty($penggajian->jenis_lokasi_lapak)) {
    $lapak_jenis = $penggajian->jenis_lokasi_lapak;
} elseif (!empty($penggajian->jenis_lokasi)) {
    $lapak_jenis = $penggajian->jenis_lokasi;
}

if (!empty($penggajian->lapak_id)) {
    $lapak_id = $penggajian->lapak_id;
} elseif (!empty($penggajian->id_lapak)) {
    $lapak_id = $penggajian->id_lapak;
}

// Breakdown lapak jika ada (multi lapak)
$breakdown_lapak = isset($breakdown_lapak) ? $breakdown_lapak : [];

// Bonus Tidak Libur (MAX 50K) - MULTIPLE FIELD CHECK
$bonus_tidak_libur = 0;

// Cek berbagai kemungkinan nama field untuk bonus_tidak_libur
if (isset($penggajian->bonus_tidak_libur) && $penggajian->bonus_tidak_libur > 0) {
    $bonus_tidak_libur = (float) $penggajian->bonus_tidak_libur;
} elseif (isset($penggajian->bonus_tidak_libur_bulan) && $penggajian->bonus_tidak_libur_bulan > 0) {
    $bonus_tidak_libur = (float) $penggajian->bonus_tidak_libur_bulan;
} elseif (isset($penggajian->bonus_tdk_libur) && $penggajian->bonus_tdk_libur > 0) {
    $bonus_tidak_libur = (float) $penggajian->bonus_tdk_libur;
} elseif (isset($penggajian->tunjangan_tidak_libur) && $penggajian->tunjangan_tidak_libur > 0) {
    $bonus_tidak_libur = (float) $penggajian->tunjangan_tidak_libur;
}

// Jatah libur dan sisa jatah
$jatah_libur = 2;
if (isset($penggajian->jatah_libur) && $penggajian->jatah_libur > 0) {
    $jatah_libur = (int) $penggajian->jatah_libur;
}

$sisa_jatah_libur = 0;
if (isset($penggajian->sisa_jatah_libur)) {
    $sisa_jatah_libur = (int) $penggajian->sisa_jatah_libur;
} elseif (isset($penggajian->sisa_jatah)) {
    $sisa_jatah_libur = (int) $penggajian->sisa_jatah;
} else {
    $total_libur = (int) ($penggajian->total_libur ?? 0);
    $sisa_jatah_libur = max(0, $jatah_libur - $total_libur);
}

// Jika bonus_tidak_libur masih 0 tapi ada sisa jatah, hitung manual
if ($bonus_tidak_libur == 0 && $sisa_jatah_libur > 0) {
    $bonus_tidak_libur = min($sisa_jatah_libur * 25000, 50000);
}

// Potongan terpisah
$potongan_libur = 0;
if (isset($penggajian->potongan_libur) && $penggajian->potongan_libur > 0) {
    $potongan_libur = (float) $penggajian->potongan_libur;
} elseif (isset($penggajian->potongan_libur_lebih) && $penggajian->potongan_libur_lebih > 0) {
    $potongan_libur = (float) $penggajian->potongan_libur_lebih;
}

$potongan_alpha = 0;
if (isset($penggajian->potongan_alpha) && $penggajian->potongan_alpha > 0) {
    $potongan_alpha = (float) $penggajian->potongan_alpha;
}

$potongan_pinjaman = (float) ($penggajian->potongan_pinjaman ?? 0);
$potongan_lainnya = (float) ($penggajian->potongan_lainnya ?? 0);
?>

<!-- External CSS -->
<link rel="stylesheet" href="<?= base_url('assets/css/custom/penggajian/detail.css'); ?>">

<div class="container-fluid py-4">
    
    <!-- Action Bar -->
    <div class="action-bar no-print">
        <a href="<?= base_url('penggajian'); ?>" class="btn-action btn-back">
            <i class="fas fa-arrow-left"></i> Kembali
        </a>
        <div class="action-buttons">
            <a href="<?= base_url('penggajian/print_slip/' . $penggajian->id); ?>" target="_blank" class="btn-action btn-print">
                <i class="fas fa-print"></i> Print
            </a>
            <a href="<?= base_url('penggajian/generate_pdf/' . $penggajian->id); ?>" target="_blank" class="btn-action btn-pdf">
                <i class="fas fa-file-pdf"></i> Lihat PDF
            </a>
            <a href="<?= base_url('penggajian/download_pdf/' . $penggajian->id); ?>" class="btn-action btn-pdf" style="background: #7c3aed;">
                <i class="fas fa-download"></i> Download PDF
            </a>
            
            <?php if ($penggajian->status == 'draft'): ?>
            <a href="<?= base_url('penggajian/edit/' . $penggajian->id); ?>" class="btn-action btn-edit">
                <i class="fas fa-edit"></i> Edit
            </a>
            <button type="button" class="btn-action btn-approve" id="btnApprove">
                <i class="fas fa-check"></i> Approve
            </button>
            <button type="button" class="btn-action btn-delete" id="btnDelete">
                <i class="fas fa-trash"></i> Hapus
            </button>
            <?php endif; ?>
            
            <?php if ($penggajian->status == 'approved'): ?>
            <button type="button" class="btn-action btn-bayar" id="btnBayar">
                <i class="fas fa-money-bill"></i> Tandai Dibayar
            </button>
            <?php endif; ?>
            
            <?php if ($penggajian->status == 'paid'): ?>
            <button type="button" class="btn-action btn-whatsapp" id="btnWhatsapp" <?= empty($penggajian->no_hp) ? 'disabled style="opacity:0.5"' : ''; ?>>
                <i class="fab fa-whatsapp"></i> Kirim PDF
            </button>
            <?php endif; ?>
            
            <?php if ($penggajian->status == 'sent'): ?>
            <button type="button" class="btn-action btn-whatsapp" id="btnWhatsapp" style="background: #0891b2;" <?= empty($penggajian->no_hp) ? 'disabled style="opacity:0.5"' : ''; ?>>
                <i class="fas fa-redo"></i> Kirim Ulang PDF
            </button>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Flash Messages -->
    <?php if ($this->session->flashdata('success')): ?>
    <div class="alert alert-success alert-custom alert-dismissible fade show no-print" role="alert">
        <i class="fas fa-check-circle mr-2"></i><?= $this->session->flashdata('success'); ?>
        <button type="button" class="close" data-dismiss="alert">&times;</button>
    </div>
    <?php endif; ?>
    <?php if ($this->session->flashdata('error')): ?>
    <div class="alert alert-danger alert-custom alert-dismissible fade show no-print" role="alert">
        <i class="fas fa-exclamation-circle mr-2"></i><?= $this->session->flashdata('error'); ?>
        <button type="button" class="close" data-dismiss="alert">&times;</button>
    </div>
    <?php endif; ?>
    
    <div class="slip-container">
        <div class="slip-card">
            
            <!-- Header -->
            <div class="slip-header">
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <div class="d-flex align-items-center">
                            <div class="company-logo">
                                <?php if (isset($company) && !empty($company->logo)): ?>
                                <img src="<?= base_url('uploads/logo/' . $company->logo); ?>" alt="Logo">
                                <?php else: ?>
                                <i class="fas fa-building"></i>
                                <?php endif; ?>
                            </div>
                            <div>
                                <h4 class="slip-title"><?= isset($company) ? ($company->name ?? 'NASI COKOT') : 'NASI COKOT'; ?></h4>
                                <p class="slip-subtitle mb-0"><?= isset($company) ? ($company->address ?? 'Alamat Perusahaan') : 'Alamat Perusahaan'; ?></p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4 text-md-right mt-3 mt-md-0">
                        <div class="kode-slip"><?= $penggajian->kode_gaji ?? '-'; ?></div>
                        <?php
                        $statusClass = 'badge-draft'; $statusText = 'DRAFT'; $statusIcon = 'fas fa-edit';
                        switch ($penggajian->status ?? 'draft') {
                            case 'approved': $statusClass = 'badge-approved'; $statusText = 'APPROVED'; $statusIcon = 'fas fa-check'; break;
                            case 'paid': $statusClass = 'badge-paid'; $statusText = 'PAID'; $statusIcon = 'fas fa-money-bill'; break;
                            case 'sent': $statusClass = 'badge-sent'; $statusText = 'SENT'; $statusIcon = 'fab fa-whatsapp'; break;
                        }
                        ?>
                        <div><span class="badge-status <?= $statusClass; ?>"><i class="<?= $statusIcon; ?> mr-1"></i><?= $statusText; ?></span></div>
                    </div>
                </div>
            </div>
            
            <!-- Body -->
            <div class="slip-body">
                
                <div class="slip-body-title">
                    <h4>SLIP GAJI KARYAWAN</h4>
                    <p>Periode: <strong><?= $bulan_list[$penggajian->bulan] ?? $penggajian->bulan; ?> <?= $penggajian->tahun ?? date('Y'); ?></strong></p>
                </div>
                
                <!-- Karyawan Info -->
                <div class="karyawan-card">
                    <div class="karyawan-avatar"><?= strtoupper(substr($penggajian->nama_karyawan ?? 'K', 0, 2)); ?></div>
                    <div class="karyawan-info">
                        <h5><?= htmlspecialchars($penggajian->nama_karyawan ?? '-'); ?></h5>
                        <p><i class="fas fa-id-card"></i>NIK: <?= $penggajian->nik ?? '-'; ?></p>
                        <p><i class="fas fa-building"></i>Divisi: <?= htmlspecialchars($penggajian->nama_divisi ?? '-'); ?></p>
                        <p><i class="fas fa-briefcase"></i>Jabatan: <?= htmlspecialchars($penggajian->jabatan ?? '-'); ?></p>
                        <?php if (!empty($penggajian->no_hp)): ?>
                        <p><i class="fab fa-whatsapp text-success"></i>HP: <?= $penggajian->no_hp; ?></p>
                        <?php endif; ?>
                    </div>
                    <div class="gaji-harian-box d-none d-md-block">
                        <small>Gaji Harian</small>
                        <div class="value">Rp <?= number_format($penggajian->gaji_pokok_harian ?? 0, 0, ',', '.'); ?></div>
                    </div>
                </div>
                
                <!-- Lapak Info -->
                <?php if (!empty($lapak_nama)): ?>
                <div class="lapak-card">
                    <div class="lapak-card-header"><i class="fas fa-store"></i>Informasi Lapak</div>
                    <div class="lapak-main">
                        <div class="lapak-icon"><i class="fas fa-store"></i></div>
                        <div class="lapak-detail">
                            <div class="name">
                                <?= htmlspecialchars($lapak_nama); ?>
                                <?php if (!empty($lapak_jenis)):
                                    $jenisClass = 'badge-pasar';
                                    if ($lapak_jenis == 'kampus') $jenisClass = 'badge-kampus';
                                    elseif ($lapak_jenis == 'perumahan') $jenisClass = 'badge-perumahan';
                                    elseif ($lapak_jenis == 'perkantoran') $jenisClass = 'badge-perkantoran';
                                ?>
                                <span class="badge-jenis <?= $jenisClass; ?>"><?= ucfirst($lapak_jenis); ?></span>
                                <?php endif; ?>
                            </div>
                            <?php if (!empty($lapak_kode)): ?><div class="code"><?= $lapak_kode; ?></div><?php endif; ?>
                        </div>
                    </div>
                    <?php if (!empty($breakdown_lapak) && count($breakdown_lapak) > 1): ?>
                    <div class="breakdown-lapak">
                        <div class="title"><i class="fas fa-chart-pie mr-1"></i>Breakdown per Lapak</div>
                        <table class="breakdown-table">
                            <thead><tr><th>Lapak</th><th>Hari</th><th>Omset</th><th>Bonus</th></tr></thead>
                            <tbody>
                                <?php foreach ($breakdown_lapak as $bl): ?>
                                <tr><td><?= htmlspecialchars($bl->nama_lapak ?? '-'); ?></td><td><?= $bl->jumlah_hari ?? 0; ?></td><td>Rp <?= number_format($bl->total_omset ?? 0, 0, ',', '.'); ?></td><td>Rp <?= number_format($bl->bonus ?? 0, 0, ',', '.'); ?></td></tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
                
                <!-- Kehadiran v3.1 -->
                <div class="kehadiran-section">
                    <h6><i class="fas fa-calendar-check"></i>Rekap Kehadiran</h6>
                    <div class="kehadiran-grid">
                        <div class="kehadiran-item highlight"><div class="value"><?= $penggajian->total_hari_kerja ?? 0; ?></div><div class="label">Hari Kerja</div></div>
                        <div class="kehadiran-item success"><div class="value"><?= $penggajian->total_hadir ?? $penggajian->total_hari_kerja ?? 0; ?></div><div class="label">Hadir</div></div>
                        <div class="kehadiran-item"><div class="value"><?= $jatah_libur; ?></div><div class="label">Jatah Libur</div></div>
                        <div class="kehadiran-item <?= ($penggajian->total_libur ?? 0) > $jatah_libur ? 'warning' : ''; ?>"><div class="value"><?= $penggajian->total_libur ?? 0; ?></div><div class="label">Libur Diambil</div></div>
                        <div class="kehadiran-item <?= ($penggajian->total_alpha ?? 0) > 0 ? 'danger' : ''; ?>"><div class="value"><?= $penggajian->total_alpha ?? 0; ?></div><div class="label">Alpha</div></div>
                    </div>
                    <?php if ($sisa_jatah_libur > 0 && $bonus_tidak_libur > 0): ?>
                    <div class="mt-3 text-center">
                        <span class="badge" style="background: #dcfce7; color: #166534; font-size: 0.75rem; padding: 6px 12px;">
                            <i class="fas fa-calendar-check mr-1"></i>Sisa Jatah Libur: <strong><?= $sisa_jatah_libur; ?></strong> hari → Bonus Tidak Libur: <strong>Rp <?= number_format($bonus_tidak_libur, 0, ',', '.'); ?></strong>
                            <?php if ($bonus_tidak_libur >= 50000): ?><span class="bonus-badge">MAX</span><?php endif; ?>
                        </span>
                    </div>
                    <?php endif; ?>
                </div>
                
                <!-- Pendapatan v3.1 -->
                <div class="section-box pendapatan">
                    <div class="section-header"><i class="fas fa-plus-circle"></i> KOMPONEN PENDAPATAN</div>
                    <table class="component-table">
                        <tbody>
                            <tr>
                                <td class="label-cell">Gaji Pokok</td>
                                <td class="desc-cell"><?= $penggajian->total_hari_kerja ?? 0; ?> hari × Rp <?= number_format($penggajian->gaji_pokok_harian ?? 0, 0, ',', '.'); ?></td>
                                <td class="amount-cell">Rp <?= number_format($penggajian->gaji_pokok_bersih ?? 0, 0, ',', '.'); ?></td>
                            </tr>
                            <tr>
                                <td class="label-cell">Bonus Omset</td>
                                <td class="desc-cell">Bonus bulanan dari omset</td>
                                <td class="amount-cell money-positive">Rp <?= number_format($penggajian->total_bonus_omset ?? 0, 0, ',', '.'); ?></td>
                            </tr>
                            <tr>
                                <td class="label-cell">Uang Bensin</td>
                                <td class="desc-cell">Tunjangan transportasi</td>
                                <td class="amount-cell money-positive">Rp <?= number_format($penggajian->total_uang_bensin ?? 0, 0, ',', '.'); ?></td>
                            </tr>
                            <tr>
                                <td class="label-cell">Uang Bersih Alat</td>
                                <td class="desc-cell">Tunjangan kebersihan alat</td>
                                <td class="amount-cell money-positive">Rp <?= number_format($penggajian->total_uang_bersih_alat ?? 0, 0, ',', '.'); ?></td>
                            </tr>
                            
                            <?php if ($bonus_tidak_libur > 0): ?>
                            <tr class="highlight-row">
                                <td class="label-cell">
                                    Bonus Tidak Libur
                                    <?php if ($bonus_tidak_libur >= 50000): ?>
                                    <span class="bonus-badge">MAX 50K</span>
                                    <?php endif; ?>
                                </td>
                                <td class="desc-cell">
                                    <?php if ($sisa_jatah_libur > 0): ?>
                                    Sisa jatah <?= $sisa_jatah_libur; ?> hari × Rp 25.000
                                    <?php else: ?>
                                    Tidak mengambil libur
                                    <?php endif; ?>
                                </td>
                                <td class="amount-cell money-positive">Rp <?= number_format($bonus_tidak_libur, 0, ',', '.'); ?></td>
                            </tr>
                            <?php endif; ?>
                            
                        </tbody>
                        <tfoot>
                            <tr>
                                <td class="label-cell" colspan="2"><strong>Total Pendapatan</strong></td>
                                <td class="amount-cell"><strong>Rp <?= number_format($penggajian->total_pendapatan ?? 0, 0, ',', '.'); ?></strong></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
                
                <!-- Potongan v3.1 -->
                <div class="section-box potongan">
                    <div class="section-header"><i class="fas fa-minus-circle"></i> KOMPONEN POTONGAN</div>
                    <table class="component-table">
                        <tbody>
                            <?php 
                            $ada_potongan = false; 
                            $libur_lebih = max(0, ($penggajian->total_libur ?? 0) - $jatah_libur); 
                            ?>
                            
                            <?php if ($potongan_libur > 0): $ada_potongan = true; ?>
                            <tr>
                                <td class="label-cell">Potongan Libur</td>
                                <td class="desc-cell">Libur lebih <?= $libur_lebih; ?> hari × Rp 25.000</td>
                                <td class="amount-cell money-negative">- Rp <?= number_format($potongan_libur, 0, ',', '.'); ?></td>
                            </tr>
                            <?php endif; ?>
                            
                            <?php if ($potongan_alpha > 0): $ada_potongan = true; ?>
                            <tr>
                                <td class="label-cell">Potongan Alpha</td>
                                <td class="desc-cell"><?= $penggajian->total_alpha ?? 0; ?> hari × Rp 25.000</td>
                                <td class="amount-cell money-negative">- Rp <?= number_format($potongan_alpha, 0, ',', '.'); ?></td>
                            </tr>
                            <?php endif; ?>
                            
                            <?php if ($potongan_pinjaman > 0): $ada_potongan = true; ?>
                            <tr>
                                <td class="label-cell">Potongan Pinjaman/Kasbon</td>
                                <td class="desc-cell">Cicilan pinjaman</td>
                                <td class="amount-cell money-negative">- Rp <?= number_format($potongan_pinjaman, 0, ',', '.'); ?></td>
                            </tr>
                            <?php endif; ?>
                            
                            <?php if ($potongan_lainnya > 0): $ada_potongan = true; ?>
                            <tr>
                                <td class="label-cell">Potongan Lainnya</td>
                                <td class="desc-cell"><?= htmlspecialchars($penggajian->keterangan_potongan ?? 'Potongan lain-lain'); ?></td>
                                <td class="amount-cell money-negative">- Rp <?= number_format($potongan_lainnya, 0, ',', '.'); ?></td>
                            </tr>
                            <?php endif; ?>
                            
                            <?php if (!$ada_potongan): ?>
                            <tr>
                                <td colspan="3" style="text-align: center; color: #64748b; padding: 20px;">
                                    <i class="fas fa-check-circle text-success mr-2"></i>Tidak ada potongan
                                </td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                        <tfoot>
                            <tr>
                                <td class="label-cell" colspan="2"><strong>Total Potongan</strong></td>
                                <td class="amount-cell money-negative"><strong>- Rp <?= number_format($penggajian->total_potongan ?? 0, 0, ',', '.'); ?></strong></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
                
                <!-- Total -->
                <div class="total-section">
                    <div class="total-row"><span class="label">Total Pendapatan</span><span class="value">Rp <?= number_format($penggajian->total_pendapatan ?? 0, 0, ',', '.'); ?></span></div>
                    <div class="total-row"><span class="label">Total Potongan</span><span class="value">- Rp <?= number_format($penggajian->total_potongan ?? 0, 0, ',', '.'); ?></span></div>
                    <div class="total-row grand"><span class="label"><i class="fas fa-wallet"></i>GAJI BERSIH DITERIMA</span><span class="value">Rp <?= number_format($penggajian->gaji_bersih ?? 0, 0, ',', '.'); ?></span></div>
                </div>
                
                <!-- Payment Info -->
                <?php if (in_array($penggajian->status ?? '', ['paid', 'sent'])): ?>
                <div class="payment-card">
                    <h6><i class="fas fa-check-circle"></i>Informasi Pembayaran</h6>
                    <div class="payment-row"><span class="label">Status</span><span class="value"><span class="badge badge-success" style="font-size: 0.7rem;">SUDAH DIBAYAR</span></span></div>
                    <div class="payment-row"><span class="label">Tanggal</span><span class="value"><?= !empty($penggajian->tanggal_bayar) ? date('d F Y', strtotime($penggajian->tanggal_bayar)) : date('d F Y'); ?></span></div>
                    <div class="payment-row"><span class="label">Metode</span><span class="value"><i class="fas fa-money-bill-wave mr-1"></i><?= ucfirst($penggajian->metode_bayar ?? 'Cash'); ?></span></div>
                </div>
                <?php endif; ?>
                
                <?php if ($penggajian->status == 'sent'): ?>
                <div class="wa-info-card">
                    <h6><i class="fab fa-whatsapp mr-2"></i>Slip PDF Sudah Dikirim</h6>
                    <p><i class="fas fa-file-pdf mr-1"></i>Slip gaji PDF telah dikirim ke WhatsApp <strong><?= $penggajian->no_hp ?? '-'; ?></strong><?php if (!empty($penggajian->sent_at)): ?> pada <?= date('d/m/Y H:i', strtotime($penggajian->sent_at)); ?><?php endif; ?></p>
                </div>
                <?php endif; ?>
                
                <?php if (!empty($penggajian->catatan)): ?>
                <div class="note-box"><h6><i class="fas fa-sticky-note"></i>Catatan</h6><p><?= nl2br(htmlspecialchars($penggajian->catatan)); ?></p></div>
                <?php endif; ?>
                
                <!-- Signature -->
                <div class="signature-section">
                    <div class="row">
                        <div class="col-6"><div class="signature-box"><p>Diterima oleh,</p><div class="line"></div><div class="name"><?= htmlspecialchars($penggajian->nama_karyawan ?? '_______________'); ?></div><div class="title">Karyawan</div></div></div>
                        <div class="col-6"><div class="signature-box"><p>Disetujui oleh,</p><div class="line"></div><div class="name"><?= htmlspecialchars($penggajian->approved_by_name ?? '_______________'); ?></div><div class="title">HRD / Owner</div></div></div>
                    </div>
                </div>
                
                <div class="slip-footer"><p>Slip ini dicetak secara otomatis oleh sistem pada <?= date('d F Y H:i'); ?></p></div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Approve -->
<div class="modal fade" id="modalApprove" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header"><h5 class="modal-title"><i class="fas fa-check-circle text-success mr-2"></i>Konfirmasi Approve</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
            <div class="modal-body">
                <p>Apakah Anda yakin ingin meng-approve slip gaji ini?</p>
                <div class="modal-info-box mb-3">
                    <div class="modal-info-row"><span class="label">Karyawan:</span><span class="value"><?= htmlspecialchars($penggajian->nama_karyawan ?? '-'); ?></span></div>
                    <?php if (!empty($lapak_nama)): ?><div class="modal-info-row"><span class="label"><i class="fas fa-store mr-1"></i>Lapak:</span><span class="value" style="color: #0891b2;"><?= htmlspecialchars($lapak_nama); ?></span></div><?php endif; ?>
                    <div class="modal-info-row"><span class="label">Gaji Bersih:</span><span class="value" style="color: #2563eb;">Rp <?= number_format($penggajian->gaji_bersih ?? 0, 0, ',', '.'); ?></span></div>
                </div>
                <div class="alert alert-warning py-2 mb-0" style="font-size: 0.8rem;"><i class="fas fa-exclamation-triangle mr-1"></i>Data yang sudah di-approve tidak dapat diedit lagi.</div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Batal</button><a href="<?= base_url('penggajian/approve/' . $penggajian->id); ?>" class="btn btn-success btn-sm"><i class="fas fa-check mr-1"></i>Ya, Approve</a></div>
        </div>
    </div>
</div>

<!-- Modal Delete -->
<div class="modal fade" id="modalDelete" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white"><h5 class="modal-title"><i class="fas fa-trash mr-2"></i>Konfirmasi Hapus</h5><button type="button" class="close text-white" data-dismiss="modal">&times;</button></div>
            <div class="modal-body">
                <p>Yakin ingin menghapus data gaji <strong><?= htmlspecialchars($penggajian->nama_karyawan ?? '-'); ?></strong>?</p>
                <div class="alert alert-danger py-2 mb-0" style="font-size: 0.8rem;"><i class="fas fa-exclamation-triangle mr-1"></i>Tindakan ini tidak dapat dibatalkan!</div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Batal</button><a href="<?= base_url('penggajian/delete/' . $penggajian->id); ?>" class="btn btn-danger btn-sm"><i class="fas fa-trash mr-1"></i>Ya, Hapus</a></div>
        </div>
    </div>
</div>

<!-- Modal Bayar -->
<div class="modal fade" id="modalBayar" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header"><h5 class="modal-title"><i class="fas fa-money-bill-wave text-success mr-2"></i>Konfirmasi Pembayaran</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
            <div class="modal-body">
                <p>Tandai gaji sudah dibayar untuk:</p>
                <div class="modal-info-box mb-3">
                    <div class="modal-info-row"><span class="label">Karyawan:</span><span class="value"><?= htmlspecialchars($penggajian->nama_karyawan ?? '-'); ?></span></div>
                    <?php if (!empty($lapak_nama)): ?><div class="modal-info-row"><span class="label"><i class="fas fa-store mr-1"></i>Lapak:</span><span class="value" style="color: #0891b2;"><?= htmlspecialchars($lapak_nama); ?></span></div><?php endif; ?>
                    <div class="modal-info-row"><span class="label">Gaji Bersih:</span><span class="value" style="color: #16a34a; font-size: 1.1rem;">Rp <?= number_format($penggajian->gaji_bersih ?? 0, 0, ',', '.'); ?></span></div>
                </div>
                <div class="alert alert-info py-2 mb-0" style="font-size: 0.8rem;"><i class="fas fa-info-circle mr-1"></i>Status akan berubah dari <strong>Approved</strong> → <strong>Paid</strong></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Batal</button><button type="button" class="btn btn-success btn-sm" id="btnConfirmBayar"><i class="fas fa-check mr-1"></i>Ya, Sudah Dibayar</button></div>
        </div>
    </div>
</div>

<!-- Modal WhatsApp PDF -->
<div class="modal fade" id="modalWhatsapp" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header" style="background: #22c55e; color: #fff;"><h5 class="modal-title"><i class="fab fa-whatsapp mr-2"></i>Kirim Slip PDF via WhatsApp</h5><button type="button" class="close text-white" data-dismiss="modal">&times;</button></div>
            <div class="modal-body">
                <p>Slip gaji PDF akan dikirim ke:</p>
                <div class="d-flex align-items-center p-3 bg-light rounded mb-3">
                    <div class="karyawan-avatar mr-3" style="width: 45px; height: 45px; font-size: 1rem;"><?= strtoupper(substr($penggajian->nama_karyawan ?? 'K', 0, 2)); ?></div>
                    <div>
                        <h6 class="mb-1" style="font-size: 0.9rem; font-weight: 600;"><?= htmlspecialchars($penggajian->nama_karyawan ?? '-'); ?></h6>
                        <small class="text-muted"><i class="fab fa-whatsapp mr-1"></i><?= $penggajian->no_hp ?? 'Nomor tidak tersedia'; ?></small>
                        <?php if (!empty($lapak_nama)): ?><br><small style="color: #0891b2;"><i class="fas fa-store mr-1"></i><?= htmlspecialchars($lapak_nama); ?></small><?php endif; ?>
                    </div>
                </div>
                <div class="modal-info-box mb-3">
                    <div class="modal-info-row"><span class="label">Gaji Bersih:</span><span class="value" style="color: #16a34a;">Rp <?= number_format($penggajian->gaji_bersih ?? 0, 0, ',', '.'); ?></span></div>
                    <div class="modal-info-row"><span class="label">Periode:</span><span class="value"><?= $bulan_list[$penggajian->bulan] ?? $penggajian->bulan; ?> <?= $penggajian->tahun ?? date('Y'); ?></span></div>
                </div>
                <div class="pdf-info-box"><i class="fas fa-file-pdf mr-2"></i><span>Slip gaji akan dikirim sebagai <strong>file PDF</strong> ke WhatsApp karyawan.</span></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Batal</button><button type="button" class="btn btn-success btn-sm" id="btnConfirmWhatsapp"><i class="fab fa-whatsapp mr-1"></i>Kirim PDF Sekarang</button></div>
        </div>
    </div>
</div>

<!-- External JavaScript -->
<script src="<?= base_url('assets/js/custom/penggajian/detail.js'); ?>"></script>
<script type="text/javascript">
// Initialize configuration for JavaScript module
if (typeof DetailSlipGaji !== 'undefined') {
    DetailSlipGaji.setConfig(
        '<?= base_url(); ?>',
        '<?= $penggajian->id ?? 0; ?>',
        '<?= $this->security->get_csrf_token_name(); ?>',
        '<?= $this->security->get_csrf_hash(); ?>'
    );
}
</script>