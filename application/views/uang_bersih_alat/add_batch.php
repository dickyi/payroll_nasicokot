<?php 
/**
 * View: Tambah Uang Bersih Alat - Mode Batch (Semua Karyawan)
 * 
 * @version 2.0 - External CSS & JS
 * @update  26 Desember 2025
 * 
 * FEATURES:
 * - 1 karyawan = 1x per bulan validation
 * - Visual indicator for duplicate karyawan across lapak
 * - Batch checkbox with indeterminate state
 */
defined('BASEPATH') OR exit('No direct script access allowed'); 

// Initialize variables
$penugasan_list = isset($penugasan_list) ? $penugasan_list : [];
$nominal_default = isset($nominal_default) ? $nominal_default : 40000;
$selected_bulan = isset($selected_bulan) ? $selected_bulan : date('m');
$selected_tahun = isset($selected_tahun) ? $selected_tahun : date('Y');

$nama_bulan_arr = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

// Group penugasan by lapak
$lapak_grouped = [];
$karyawan_seen = [];
$karyawan_first_lapak = [];

foreach ($penugasan_list as $p) {
    $lapak_id = $p->lapak_id;
    $kar_id = $p->karyawan_id;
    
    if (!isset($lapak_grouped[$lapak_id])) {
        $lapak_grouped[$lapak_id] = [
            'id' => $lapak_id,
            'kode_lapak' => $p->kode_lapak,
            'nama_lapak' => $p->nama_lapak,
            'karyawan' => []
        ];
    }
    
    $p->is_duplicate_in_batch = isset($karyawan_seen[$kar_id]);
    if (!isset($karyawan_seen[$kar_id])) {
        $karyawan_seen[$kar_id] = true;
        $karyawan_first_lapak[$kar_id] = $lapak_id;
        $p->first_appearance = true;
    } else {
        $p->first_appearance = false;
        $p->first_lapak_id = $karyawan_first_lapak[$kar_id];
    }
    
    $lapak_grouped[$lapak_id]['karyawan'][] = $p;
}

// Count totals
$total_lapak = count($lapak_grouped);
$total_unique_karyawan = count($karyawan_seen);
$total_baru = 0;
$total_existing = 0;
$counted_karyawan = [];

foreach ($penugasan_list as $p) {
    $kar_id = $p->karyawan_id;
    if (!isset($counted_karyawan[$kar_id])) {
        $counted_karyawan[$kar_id] = true;
        if (isset($p->already_exists) && $p->already_exists) {
            $total_existing++;
        } else {
            $total_baru++;
        }
    }
}
?>

<!-- External CSS -->
<link rel="stylesheet" href="<?= base_url('assets/css/custom/uang_bersih_alat/add_batch.css') ?>">

<!-- Content Header -->
<section class="content-header">
    <div class="container-fluid">
        <div class="row mb-2">
            <div class="col-sm-6">
                <h1><i class="fas fa-hand-holding-usd"></i> Tambah Uang Bersih Alat - Batch</h1>
            </div>
            <div class="col-sm-6">
                <ol class="breadcrumb float-sm-right">
                    <li class="breadcrumb-item"><a href="<?= base_url('dashboard') ?>">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="<?= base_url('uang_bersih_alat') ?>">Uang Bersih Alat</a></li>
                    <li class="breadcrumb-item active">Tambah Batch</li>
                </ol>
            </div>
        </div>
    </div>
</section>

<!-- Content -->
<section class="content">
    <div class="container-fluid">
        
        <!-- Alert Messages -->
        <?php if ($this->session->flashdata('success')): ?>
        <div class="alert alert-success alert-dismissible fade show"><button type="button" class="close" data-dismiss="alert">&times;</button><i class="icon fas fa-check"></i> <?= $this->session->flashdata('success') ?></div>
        <?php endif; ?>
        
        <?php if ($this->session->flashdata('error')): ?>
        <div class="alert alert-danger alert-dismissible fade show"><button type="button" class="close" data-dismiss="alert">&times;</button><i class="icon fas fa-ban"></i> <?= $this->session->flashdata('error') ?></div>
        <?php endif; ?>
        
        <?php if ($this->session->flashdata('warning')): ?>
        <div class="alert alert-warning alert-dismissible fade show"><button type="button" class="close" data-dismiss="alert">&times;</button><i class="icon fas fa-exclamation-triangle"></i> <?= $this->session->flashdata('warning') ?></div>
        <?php endif; ?>
        
        <!-- Info Card -->
        <div class="alert alert-info">
            <h5><i class="fas fa-info-circle"></i> Mode Batch - Tambah Semua</h5>
            <ul class="mb-0">
                <li>Tambahkan uang bersih alat untuk <strong>semua karyawan</strong> berdasarkan penugasan lapak</li>
                <li><strong class="text-danger">PENTING:</strong> Setiap karyawan hanya mendapat <strong>1x per bulan</strong>, tidak peduli di berapa lapak ditugaskan</li>
                <li>Karyawan dengan status <span class="badge badge-warning">Sudah ada</span> sudah memiliki data di bulan ini</li>
                <li>Karyawan dengan status <span class="badge badge-secondary">Duplikat</span> muncul di lapak lain (hanya bisa dipilih sekali)</li>
                <li>Klik <strong>Simpan</strong> untuk menyimpan semua data sekaligus</li>
            </ul>
        </div>

        <form action="<?= base_url('uang_bersih_alat/add_batch') ?>" method="post" id="formBatch">
            <?= form_hidden($this->security->get_csrf_token_name(), $this->security->get_csrf_hash()) ?>
            
            <!-- Filter & Settings -->
            <div class="card card-primary card-outline">
                <div class="card-header">
                    <h3 class="card-title"><i class="fas fa-cog"></i> Pengaturan</h3>
                    <div class="card-tools">
                        <a href="<?= base_url('uang_bersih_alat/add?bulan=' . $selected_bulan . '&tahun=' . $selected_tahun) ?>" class="btn btn-sm btn-outline-primary"><i class="fas fa-user"></i> Mode Satu Data</a>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-3">
                            <div class="form-group">
                                <label><i class="fas fa-calendar"></i> Bulan <span class="text-danger">*</span></label>
                                <select name="bulan" id="inputBulan" class="form-control" required>
                                    <?php for($i = 1; $i <= 12; $i++): ?>
                                    <option value="<?= $i ?>" <?= $selected_bulan == $i ? 'selected' : '' ?>><?= $nama_bulan_arr[$i] ?></option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label><i class="fas fa-calendar"></i> Tahun <span class="text-danger">*</span></label>
                                <select name="tahun" id="inputTahun" class="form-control" required>
                                    <?php for($y = date('Y'); $y >= date('Y') - 3; $y--): ?>
                                    <option value="<?= $y ?>" <?= $selected_tahun == $y ? 'selected' : '' ?>><?= $y ?></option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label><i class="fas fa-money-bill-wave text-success"></i> Nominal <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <div class="input-group-prepend"><span class="input-group-text bg-success text-white">Rp</span></div>
                                    <input type="text" name="jumlah_display" id="inputJumlahDisplay" class="form-control text-right font-weight-bold" value="<?= number_format($nominal_default, 0, ',', '.') ?>">
                                    <input type="hidden" name="jumlah" id="inputJumlah" value="<?= $nominal_default ?>">
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>&nbsp;</label>
                                <button type="button" class="btn btn-info btn-block" id="btnRefresh"><i class="fas fa-sync-alt"></i> Refresh Data</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="card card-secondary card-outline">
                <div class="card-header py-2">
                    <h3 class="card-title"><i class="fas fa-bolt"></i> Aksi Cepat</h3>
                </div>
                <div class="card-body py-2">
                    <div class="row align-items-center">
                        <div class="col-md-6">
                            <div class="btn-group mr-2">
                                <button type="button" class="btn btn-outline-primary btn-sm" id="btnCheckAllNew"><i class="fas fa-check-double"></i> Pilih Semua Baru</button>
                                <button type="button" class="btn btn-outline-secondary btn-sm" id="btnUncheckAll"><i class="fas fa-times"></i> Batal Semua</button>
                            </div>
                        </div>
                        <div class="col-md-6 text-right">
                            <span class="mr-3"><i class="fas fa-store text-warning"></i> <strong><?= $total_lapak ?></strong> Lapak</span>
                            <span class="mr-3"><i class="fas fa-users text-primary"></i> <strong><?= $total_unique_karyawan ?></strong> Karyawan Unik</span>
                            <span class="badge badge-success"><?= $total_baru ?> baru</span>
                            <span class="badge badge-warning"><?= $total_existing ?> sudah ada</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Data Karyawan per Lapak -->
            <?php if (!empty($lapak_grouped)): ?>
            <div class="card card-success card-outline">
                <div class="card-header">
                    <h3 class="card-title"><i class="fas fa-users"></i> Daftar Karyawan per Lapak</h3>
                    <div class="card-tools"><span class="badge badge-primary" id="countSelected">0 dipilih</span></div>
                </div>
                <div class="card-body p-0" style="max-height: 600px; overflow-y: auto;">
                    
                    <?php foreach ($lapak_grouped as $lapak_id => $lapak): ?>
                    <?php 
                        $count_baru = 0;
                        $count_existing = 0;
                        $count_duplicate = 0;
                        foreach ($lapak['karyawan'] as $k) {
                            if (isset($k->already_exists) && $k->already_exists) {
                                $count_existing++;
                            } elseif (!$k->first_appearance) {
                                $count_duplicate++;
                            } else {
                                $count_baru++;
                            }
                        }
                    ?>
                    <div class="card card-outline card-primary m-2 lapak-card" data-lapak-id="<?= $lapak_id ?>">
                        <div class="card-header py-2">
                            <div class="custom-control custom-checkbox float-left">
                                <input type="checkbox" class="custom-control-input chk-lapak" id="chkLapak<?= $lapak_id ?>" data-lapak="<?= $lapak_id ?>" <?= $count_baru > 0 ? 'checked' : '' ?>>
                                <label class="custom-control-label" for="chkLapak<?= $lapak_id ?>"></label>
                            </div>
                            <h6 class="card-title mb-0 ml-4"><i class="fas fa-store text-warning mr-2"></i><strong><?= htmlspecialchars($lapak['kode_lapak']) ?></strong> - <?= htmlspecialchars($lapak['nama_lapak']) ?></h6>
                            <div class="card-tools">
                                <span class="badge badge-success mr-1"><?= $count_baru ?> baru</span>
                                <?php if ($count_existing > 0): ?><span class="badge badge-warning mr-1"><?= $count_existing ?> ada</span><?php endif; ?>
                                <?php if ($count_duplicate > 0): ?><span class="badge badge-secondary"><?= $count_duplicate ?> duplikat</span><?php endif; ?>
                                <button type="button" class="btn btn-tool" data-card-widget="collapse"><i class="fas fa-minus"></i></button>
                            </div>
                        </div>
                        <div class="card-body p-0">
                            <table class="table table-sm table-hover mb-0">
                                <tbody>
                                    <?php foreach ($lapak['karyawan'] as $kar): ?>
                                    <?php 
                                        $kar_id = $kar->karyawan_id;
                                        $is_existing = isset($kar->already_exists) && $kar->already_exists;
                                        $is_duplicate = !$kar->first_appearance;
                                        $is_selectable = !$is_existing && !$is_duplicate;
                                        $row_class = '';
                                        if ($is_existing) $row_class = 'table-warning';
                                        elseif ($is_duplicate) $row_class = 'table-secondary';
                                    ?>
                                    <tr class="<?= $row_class ?>">
                                        <td width="40">
                                            <div class="custom-control custom-checkbox">
                                                <input type="checkbox" class="custom-control-input chk-karyawan" id="chkK<?= $lapak_id ?>_<?= $kar_id ?>" name="karyawan[<?= $lapak_id ?>][]" value="<?= $kar_id ?>" data-lapak="<?= $lapak_id ?>" data-karyawan="<?= $kar_id ?>" data-existing="<?= $is_existing ? 'true' : 'false' ?>" data-duplicate="<?= $is_duplicate ? 'true' : 'false' ?>" data-selectable="<?= $is_selectable ? 'true' : 'false' ?>" <?= $is_selectable ? 'checked' : 'disabled' ?>>
                                                <label class="custom-control-label" for="chkK<?= $lapak_id ?>_<?= $kar_id ?>"></label>
                                            </div>
                                        </td>
                                        <td width="100"><small class="text-muted"><?= htmlspecialchars($kar->nik) ?></small></td>
                                        <td><strong><?= htmlspecialchars($kar->nama_lengkap) ?></strong></td>
                                        <td class="text-right" width="150">
                                            <?php if ($is_existing): ?>
                                            <span class="badge badge-warning" title="Sudah memiliki data di bulan ini"><i class="fas fa-exclamation-circle"></i> Sudah ada</span>
                                            <?php elseif ($is_duplicate): ?>
                                            <span class="badge badge-secondary" title="Karyawan ini sudah dipilih di lapak lain"><i class="fas fa-copy"></i> Duplikat</span>
                                            <?php else: ?>
                                            <span class="badge badge-success"><i class="fas fa-check"></i> Baru</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    
                </div>
                
                <!-- Summary Footer -->
                <div class="card-footer bg-light">
                    <div class="row align-items-center">
                        <div class="col">
                            <i class="fas fa-chart-bar mr-2 text-primary"></i>
                            <strong>Akan ditambahkan:</strong>
                            <span class="badge badge-success badge-lg ml-2" id="countWillAdd">0</span> karyawan
                            <span class="text-muted mx-2">|</span>
                            <strong class="text-success">Total: Rp <span id="totalAmount">0</span></strong>
                        </div>
                        <div class="col-auto">
                            <button type="submit" class="btn btn-warning btn-lg" id="btnSubmit" disabled><i class="fas fa-save mr-2"></i> Simpan (<span id="btnCount">0</span> data)</button>
                        </div>
                    </div>
                </div>
            </div>
            
            <?php else: ?>
            <!-- No Data -->
            <div class="card">
                <div class="card-body text-center py-5">
                    <i class="fas fa-inbox fa-4x text-muted mb-3"></i>
                    <h4>Tidak Ada Data Penugasan</h4>
                    <p class="text-muted">Silakan tambahkan penugasan karyawan ke lapak terlebih dahulu.</p>
                    <a href="<?= base_url('lapak/penugasan') ?>" class="btn btn-primary"><i class="fas fa-user-tag"></i> Kelola Penugasan</a>
                </div>
            </div>
            <?php endif; ?>

            <!-- Footer Actions -->
            <div class="card">
                <div class="card-body">
                    <a href="<?= base_url('uang_bersih_alat?bulan=' . $selected_bulan . '&tahun=' . $selected_tahun) ?>" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Kembali</a>
                    <a href="<?= base_url('uang_bersih_alat/add?bulan=' . $selected_bulan . '&tahun=' . $selected_tahun) ?>" class="btn btn-outline-primary"><i class="fas fa-user"></i> Mode Satu Data</a>
                    <a href="<?= base_url('uang_bersih_alat/generate?bulan=' . $selected_bulan . '&tahun=' . $selected_tahun) ?>" class="btn btn-outline-info"><i class="fas fa-magic"></i> Generate Otomatis</a>
                </div>
            </div>
            
        </form>

    </div>
</section>

<!-- JavaScript Configuration -->
<script>
var UBA_BATCH_CONFIG = {
    baseUrl: <?= json_encode(base_url()) ?>,
    selectedBulan: <?= json_encode($selected_bulan) ?>,
    selectedTahun: <?= json_encode($selected_tahun) ?>,
    nominalDefault: <?= json_encode($nominal_default) ?>
};

if (typeof setUBABatchConfig === 'function') {
    setUBABatchConfig(UBA_BATCH_CONFIG);
}
</script>

<!-- External JavaScript -->
<script src="<?= base_url('assets/js/custom/uang_bersih_alat/add_batch.js') ?>"></script>