<!-- 
/**
 * View: Detail Pinjaman Karyawan
 * File: application/views/pinjaman/detail.php
 * 
 * @version 2.0 - External CSS & JS
 * @update  26 Desember 2025
 * 
 * Data dari Controller:
 * - $pinjaman : object - Data pinjaman lengkap dengan riwayat cicilan
 */
-->

<?php
// Helper arrays
$bulan_nama = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 
               'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
$bulan_singkat = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 
                  'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

// Status mappings
$status_class = ['aktif' => 'warning', 'lunas' => 'success', 'cancelled' => 'secondary'];
$status_text = ['aktif' => 'AKTIF', 'lunas' => 'LUNAS', 'cancelled' => 'DIBATALKAN'];

// Calculate progress
$cicilan_terbayar = (int)($pinjaman->cicilan_terbayar ?? 0);
$jumlah_cicilan = (int)$pinjaman->jumlah_cicilan;
$progress = $jumlah_cicilan > 0 ? ($cicilan_terbayar / $jumlah_cicilan) * 100 : 0;
$bln = (int)$pinjaman->bulan_mulai_potong;
?>

<!-- External CSS -->
<link rel="stylesheet" href="<?= base_url('assets/css/custom/pinjaman/detail.css') ?>">

<!-- Main content -->
<section class="content">
    <div class="container-fluid">
        
        <div class="row">
            <!-- Info Pinjaman -->
            <div class="col-md-5">
                <div class="card card-primary card-outline">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-file-invoice-dollar mr-1"></i> Detail Pinjaman</h3>
                        <div class="card-tools">
                            <a href="<?= base_url('pinjaman/print_slip/' . $pinjaman->id) ?>" class="btn btn-sm btn-default" target="_blank" title="Cetak">
                                <i class="fas fa-print"></i>
                            </a>
                        </div>
                    </div>
                    <div class="card-body">
                        <!-- Status Badge -->
                        <div class="text-center mb-3">
                            <span class="badge badge-<?= $status_class[$pinjaman->status] ?? 'secondary' ?> px-4 py-2">
                                <?= $status_text[$pinjaman->status] ?? strtoupper($pinjaman->status) ?>
                            </span>
                        </div>
                        
                        <!-- Kode Pinjaman -->
                        <div class="text-center mb-4">
                            <h4 class="mb-0"><?= htmlspecialchars($pinjaman->kode_pinjaman) ?></h4>
                            <small class="text-muted">Tanggal: <?= date('d F Y', strtotime($pinjaman->tanggal_pinjam)) ?></small>
                        </div>
                        
                        <hr>
                        
                        <!-- Info Karyawan -->
                        <div class="row mb-3">
                            <div class="col-5 text-muted">Karyawan</div>
                            <div class="col-7">
                                <strong><?= htmlspecialchars($pinjaman->nama_karyawan ?? '-') ?></strong><br>
                                <small class="text-muted"><?= htmlspecialchars($pinjaman->nik ?? '-') ?></small>
                            </div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-5 text-muted">Divisi</div>
                            <div class="col-7"><?= htmlspecialchars($pinjaman->nama_divisi ?: '-') ?></div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-5 text-muted">Lapak</div>
                            <div class="col-7"><?= htmlspecialchars($pinjaman->nama_lapak ?: '-') ?></div>
                        </div>
                        
                        <hr>
                        
                        <!-- Info Pinjaman -->
                        <div class="row mb-3">
                            <div class="col-5 text-muted">Jumlah Pinjaman</div>
                            <div class="col-7">
                                <span class="h5 text-primary">Rp <?= number_format($pinjaman->jumlah_pinjaman, 0, ',', '.') ?></span>
                            </div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-5 text-muted">Keperluan</div>
                            <div class="col-7"><?= htmlspecialchars($pinjaman->keperluan ?: '-') ?></div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-5 text-muted">Jumlah Cicilan</div>
                            <div class="col-7"><?= $jumlah_cicilan ?> bulan</div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-5 text-muted">Cicilan per Bulan</div>
                            <div class="col-7"><strong>Rp <?= number_format($pinjaman->cicilan_per_bulan, 0, ',', '.') ?></strong></div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-5 text-muted">Mulai Potong</div>
                            <div class="col-7"><?= $bulan_nama[$bln] ?? '-' ?> <?= (int)$pinjaman->tahun_mulai_potong ?></div>
                        </div>
                        
                        <hr>
                        
                        <!-- Progress -->
                        <div class="row mb-3">
                            <div class="col-5 text-muted">Total Terbayar</div>
                            <div class="col-7"><span class="text-success">Rp <?= number_format($pinjaman->total_terbayar ?? 0, 0, ',', '.') ?></span></div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-5 text-muted">Sisa Hutang</div>
                            <div class="col-7"><span class="text-danger font-weight-bold">Rp <?= number_format($pinjaman->sisa_pinjaman ?? 0, 0, ',', '.') ?></span></div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-5 text-muted">Progress Cicilan</div>
                            <div class="col-7"><span class="badge badge-info"><?= $cicilan_terbayar ?> / <?= $jumlah_cicilan ?></span></div>
                        </div>
                        
                        <!-- Progress Bar -->
                        <div class="progress mb-3" style="height: 25px;">
                            <div class="progress-bar bg-success" role="progressbar" style="width: <?= $progress ?>%;" aria-valuenow="<?= $progress ?>" aria-valuemin="0" aria-valuemax="100">
                                <?= round($progress) ?>%
                            </div>
                        </div>
                        
                        <hr>
                        
                        <!-- Info Created -->
                        <div class="text-muted small">
                            <i class="fas fa-user mr-1"></i> Dibuat oleh: <?= htmlspecialchars($pinjaman->created_by_name ?? 'System') ?><br>
                            <i class="fas fa-clock mr-1"></i> <?= date('d/m/Y H:i', strtotime($pinjaman->created_at)) ?>
                        </div>
                    </div>
                    
                    <!-- Actions -->
                    <div class="card-footer">
                        <?php if($pinjaman->status == 'aktif'): ?>
                            <?php if($cicilan_terbayar == 0): ?>
                            <a href="<?= base_url('pinjaman/edit/' . $pinjaman->id) ?>" class="btn btn-warning btn-sm">
                                <i class="fas fa-edit mr-1"></i> Edit
                            </a>
                            <button type="button" class="btn btn-danger btn-sm btn-batalkan" data-id="<?= $pinjaman->id ?>" data-kode="<?= htmlspecialchars($pinjaman->kode_pinjaman) ?>">
                                <i class="fas fa-ban mr-1"></i> Batalkan
                            </button>
                            <?php endif; ?>
                            
                            <?php if(($pinjaman->sisa_pinjaman ?? 0) > 0): ?>
                            <button type="button" class="btn btn-success btn-sm btn-lunasi float-right" data-id="<?= $pinjaman->id ?>" data-kode="<?= htmlspecialchars($pinjaman->kode_pinjaman) ?>" data-sisa="<?= number_format($pinjaman->sisa_pinjaman ?? 0, 0, ',', '.') ?>">
                                <i class="fas fa-check-double mr-1"></i> Lunasi Sekarang
                            </button>
                            <?php endif; ?>
                        <?php endif; ?>
                        
                        <?php if($pinjaman->status == 'cancelled'): ?>
                            <button type="button" class="btn btn-outline-danger btn-sm btn-hapus" data-id="<?= $pinjaman->id ?>" data-kode="<?= htmlspecialchars($pinjaman->kode_pinjaman) ?>">
                                <i class="fas fa-trash mr-1"></i> Hapus Permanen
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <!-- Riwayat Cicilan -->
            <div class="col-md-7">
                <div class="card card-info card-outline">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-history mr-1"></i> Riwayat Cicilan</h3>
                    </div>
                    <div class="card-body p-0">
                        <table class="table table-striped mb-0">
                            <thead class="bg-info">
                                <tr>
                                    <th class="text-center" width="8%">No</th>
                                    <th>Periode</th>
                                    <th class="text-right">Jumlah</th>
                                    <th class="text-center">Status</th>
                                    <th>Tanggal Bayar</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $riwayat = $pinjaman->riwayat_cicilan ?? [];
                                if(empty($riwayat)): 
                                ?>
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-4">
                                        <i class="fas fa-info-circle mr-1"></i> Belum ada riwayat cicilan
                                    </td>
                                </tr>
                                <?php else: ?>
                                <?php foreach($riwayat as $cicilan): 
                                    $bln_cicilan = (int)($cicilan->bulan ?? 0);
                                    $status_gaji = $cicilan->status_gaji ?? null;
                                ?>
                                <tr>
                                    <td class="text-center">
                                        <span class="badge badge-secondary"><?= (int)($cicilan->cicilan_ke ?? 0) ?>/<?= (int)($cicilan->total_cicilan ?? 0) ?></span>
                                    </td>
                                    <td><strong><?= $bulan_singkat[$bln_cicilan] ?? '-' ?> <?= (int)($cicilan->tahun ?? 0) ?></strong></td>
                                    <td class="text-right">Rp <?= number_format($cicilan->jumlah ?? 0, 0, ',', '.') ?></td>
                                    <td class="text-center">
                                        <?php if($status_gaji == 'paid'): ?>
                                        <span class="badge badge-success"><i class="fas fa-check"></i> Dibayar</span>
                                        <?php elseif($status_gaji == 'approved'): ?>
                                        <span class="badge badge-info"><i class="fas fa-clock"></i> Approved</span>
                                        <?php elseif($status_gaji == 'draft'): ?>
                                        <span class="badge badge-secondary"><i class="fas fa-file"></i> Draft</span>
                                        <?php else: ?>
                                        <span class="badge badge-warning"><i class="fas fa-hourglass-half"></i> Menunggu</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if(!empty($cicilan->tanggal_bayar)): ?>
                                        <?= date('d/m/Y', strtotime($cicilan->tanggal_bayar)) ?>
                                        <?php else: ?>
                                        <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                            <?php if(!empty($riwayat)): ?>
                            <tfoot class="bg-light">
                                <tr>
                                    <td colspan="2" class="text-right"><strong>Total</strong></td>
                                    <td class="text-right"><strong>Rp <?= number_format($pinjaman->jumlah_pinjaman, 0, ',', '.') ?></strong></td>
                                    <td colspan="2"></td>
                                </tr>
                            </tfoot>
                            <?php endif; ?>
                        </table>
                    </div>
                </div>
                
                <!-- Timeline -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-stream mr-1"></i> Timeline</h3>
                    </div>
                    <div class="card-body">
                        <div class="timeline timeline-inverse">
                            <!-- Dibuat -->
                            <div class="time-label">
                                <span class="bg-primary"><?= date('d M Y', strtotime($pinjaman->created_at)) ?></span>
                            </div>
                            <div>
                                <i class="fas fa-plus bg-success"></i>
                                <div class="timeline-item">
                                    <span class="time"><i class="far fa-clock"></i> <?= date('H:i', strtotime($pinjaman->created_at)) ?></span>
                                    <h3 class="timeline-header">Pinjaman Dibuat</h3>
                                    <div class="timeline-body">
                                        Pinjaman <?= htmlspecialchars($pinjaman->kode_pinjaman) ?> dibuat oleh <?= htmlspecialchars($pinjaman->created_by_name ?? 'System') ?>
                                        dengan jumlah Rp <?= number_format($pinjaman->jumlah_pinjaman, 0, ',', '.') ?>
                                    </div>
                                </div>
                            </div>
                            
                            <?php if($cicilan_terbayar > 0): ?>
                            <!-- Pembayaran -->
                            <div>
                                <i class="fas fa-money-bill bg-info"></i>
                                <div class="timeline-item">
                                    <h3 class="timeline-header">Pembayaran Berlangsung</h3>
                                    <div class="timeline-body">
                                        <?= $cicilan_terbayar ?> dari <?= $jumlah_cicilan ?> cicilan sudah dibayar.
                                        Total terbayar: Rp <?= number_format($pinjaman->total_terbayar ?? 0, 0, ',', '.') ?>
                                    </div>
                                </div>
                            </div>
                            <?php endif; ?>
                            
                            <?php if($pinjaman->status == 'lunas'): ?>
                            <!-- Lunas -->
                            <div class="time-label">
                                <span class="bg-success">LUNAS</span>
                            </div>
                            <div>
                                <i class="fas fa-check-circle bg-success"></i>
                                <div class="timeline-item">
                                    <h3 class="timeline-header text-success">Pinjaman Lunas</h3>
                                    <div class="timeline-body">Pinjaman telah lunas seluruhnya.</div>
                                </div>
                            </div>
                            <?php endif; ?>
                            
                            <?php if($pinjaman->status == 'cancelled'): ?>
                            <!-- Dibatalkan -->
                            <div class="time-label">
                                <span class="bg-danger">DIBATALKAN</span>
                            </div>
                            <div>
                                <i class="fas fa-times-circle bg-danger"></i>
                                <div class="timeline-item">
                                    <h3 class="timeline-header text-danger">Pinjaman Dibatalkan</h3>
                                    <div class="timeline-body">Pinjaman dibatalkan dan semua cicilan dihapus.</div>
                                </div>
                            </div>
                            <?php endif; ?>
                            
                            <div>
                                <i class="far fa-clock bg-gray"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Back Button -->
        <div class="row">
            <div class="col-12">
                <a href="<?= base_url('pinjaman') ?>" class="btn btn-secondary">
                    <i class="fas fa-arrow-left mr-1"></i> Kembali ke Daftar Pinjaman
                </a>
            </div>
        </div>
        
    </div>
</section>

<!-- Hidden Forms for POST actions with CSRF -->
<form id="form-batalkan" method="post" style="display:none;">
    <input type="hidden" name="<?= $this->security->get_csrf_token_name() ?>" value="<?= $this->security->get_csrf_hash() ?>">
</form>
<form id="form-lunasi" method="post" style="display:none;">
    <input type="hidden" name="<?= $this->security->get_csrf_token_name() ?>" value="<?= $this->security->get_csrf_hash() ?>">
</form>
<form id="form-hapus" method="post" style="display:none;">
    <input type="hidden" name="<?= $this->security->get_csrf_token_name() ?>" value="<?= $this->security->get_csrf_hash() ?>">
</form>

<!-- JavaScript Configuration -->
<script>
var PINJAMAN_DETAIL_CONFIG = {
    baseUrl: <?= json_encode(base_url()) ?>,
    batalkanUrl: <?= json_encode(base_url('pinjaman/batalkan/')) ?>,
    lunasiUrl: <?= json_encode(base_url('pinjaman/lunasi/')) ?>,
    hapusUrl: <?= json_encode(base_url('pinjaman/hapus/')) ?>
};

if (typeof setPinjamanDetailConfig === 'function') {
    setPinjamanDetailConfig(PINJAMAN_DETAIL_CONFIG);
}
</script>

<!-- External JavaScript -->
<script src="<?= base_url('assets/js/custom/pinjaman/detail.js') ?>"></script>