<?php 
/**
 * View: Generate Uang Bersih Alat
 * 
 * @version 2.0 - External CSS & JS
 * @update  26 Desember 2025
 * 
 * Halaman untuk generate otomatis uang bersih alat
 * berdasarkan penugasan karyawan di lapak
 */
defined('BASEPATH') OR exit('No direct script access allowed'); 

// Initialize variables
$lapak_list = isset($lapak_list) ? $lapak_list : [];
$preview = isset($preview) ? $preview : [];
$nominal_default = isset($nominal_default) ? $nominal_default : 40000;
$bulan = isset($bulan) ? $bulan : date('m');
$tahun = isset($tahun) ? $tahun : date('Y');

$nama_bulan_arr = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

// Hitung statistik preview
$total_preview = count($preview);
$total_exists = 0;
$total_new = 0;
foreach ($preview as $p) {
    if ($p['already_exists']) {
        $total_exists++;
    } else {
        $total_new++;
    }
}

// Group preview by lapak
$preview_by_lapak = [];
foreach ($preview as $p) {
    $lapak_id = $p['lapak_id'];
    if (!isset($preview_by_lapak[$lapak_id])) {
        $preview_by_lapak[$lapak_id] = [
            'kode_lapak' => $p['kode_lapak'],
            'nama_lapak' => $p['nama_lapak'],
            'karyawan' => []
        ];
    }
    $preview_by_lapak[$lapak_id]['karyawan'][] = $p;
}

$tahun_sekarang = date('Y');
$bulan_sebelum = ($bulan == 1) ? 12 : $bulan - 1;
$tahun_sebelum = ($bulan == 1) ? $tahun - 1 : $tahun;
?>

<!-- External CSS -->
<link rel="stylesheet" href="<?= base_url('assets/css/custom/uang_bersih_alat/generate.css') ?>">

<!-- Content Header -->
<section class="content-header">
    <div class="container-fluid">
        <div class="row mb-2">
            <div class="col-sm-6">
                <h1><i class="fas fa-cogs"></i> Generate Uang Bersih Alat</h1>
            </div>
            <div class="col-sm-6">
                <ol class="breadcrumb float-sm-right">
                    <li class="breadcrumb-item"><a href="<?= base_url('dashboard') ?>">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="<?= base_url('uang_bersih_alat') ?>">Uang Bersih Alat</a></li>
                    <li class="breadcrumb-item active">Generate</li>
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
        <div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert">&times;</button><i class="icon fas fa-check"></i> <?= $this->session->flashdata('success') ?></div>
        <?php endif; ?>
        
        <?php if ($this->session->flashdata('error')): ?>
        <div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert">&times;</button><i class="icon fas fa-ban"></i> <?= $this->session->flashdata('error') ?></div>
        <?php endif; ?>
        
        <?php if ($this->session->flashdata('warning')): ?>
        <div class="alert alert-warning alert-dismissible"><button type="button" class="close" data-dismiss="alert">&times;</button><i class="icon fas fa-exclamation-triangle"></i> <?= $this->session->flashdata('warning') ?></div>
        <?php endif; ?>
        
        <div class="row">
            
            <!-- Form Generate -->
            <div class="col-lg-4">
                
                <!-- Periode Selection -->
                <div class="card card-primary card-outline">
                    <div class="card-header"><h3 class="card-title"><i class="fas fa-calendar-alt mr-2"></i> Pilih Periode</h3></div>
                    <form action="<?= base_url('uang_bersih_alat/generate') ?>" method="get" id="formPeriode">
                        <div class="card-body">
                            <div class="row">
                                <div class="col-6">
                                    <div class="form-group mb-0">
                                        <label for="bulan">Bulan</label>
                                        <select name="bulan" id="bulan" class="form-control">
                                            <?php for ($i = 1; $i <= 12; $i++): ?>
                                            <option value="<?= $i ?>" <?= ($bulan == $i) ? 'selected' : '' ?>><?= $nama_bulan_arr[$i] ?></option>
                                            <?php endfor; ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="form-group mb-0">
                                        <label for="tahun">Tahun</label>
                                        <select name="tahun" id="tahun" class="form-control">
                                            <?php for ($i = $tahun_sekarang - 2; $i <= $tahun_sekarang + 1; $i++): ?>
                                            <option value="<?= $i ?>" <?= ($tahun == $i) ? 'selected' : '' ?>><?= $i ?></option>
                                            <?php endfor; ?>
                                        </select>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="card-footer"><button type="submit" class="btn btn-primary btn-block"><i class="fas fa-sync-alt mr-2"></i> Refresh Preview</button></div>
                    </form>
                </div>
                
                <!-- Statistik Preview -->
                <div class="card card-info card-outline">
                    <div class="card-header"><h3 class="card-title"><i class="fas fa-chart-pie mr-2"></i> Statistik Preview</h3></div>
                    <div class="card-body p-0">
                        <table class="table table-sm mb-0">
                            <tr><td><i class="fas fa-store text-info mr-2"></i> Total Lapak</td><td class="text-right"><strong><?= count($preview_by_lapak) ?></strong></td></tr>
                            <tr><td><i class="fas fa-users text-primary mr-2"></i> Total Penugasan</td><td class="text-right"><strong><?= $total_preview ?></strong></td></tr>
                            <tr class="bg-success text-white"><td><i class="fas fa-plus-circle mr-2"></i> Akan Di-generate (Baru)</td><td class="text-right"><strong><?= $total_new ?></strong></td></tr>
                            <tr class="bg-warning"><td><i class="fas fa-check-circle mr-2"></i> Sudah Ada (Skip)</td><td class="text-right"><strong><?= $total_exists ?></strong></td></tr>
                        </table>
                    </div>
                </div>
                
                <!-- Form Generate -->
                <div class="card card-success">
                    <div class="card-header"><h3 class="card-title"><i class="fas fa-magic mr-2"></i> Generate Otomatis</h3></div>
                    <form action="<?= base_url('uang_bersih_alat/do_generate') ?>" method="post" id="formGenerate">
                        <?= form_hidden($this->security->get_csrf_token_name(), $this->security->get_csrf_hash()) ?>
                        <input type="hidden" name="bulan" value="<?= $bulan ?>">
                        <input type="hidden" name="tahun" value="<?= $tahun ?>">
                        
                        <div class="card-body">
                            <!-- Nominal -->
                            <div class="form-group">
                                <label for="jumlah"><i class="fas fa-money-bill-wave mr-1"></i> Nominal per Karyawan</label>
                                <div class="input-group">
                                    <div class="input-group-prepend"><span class="input-group-text">Rp</span></div>
                                    <input type="number" name="jumlah" id="jumlah" class="form-control" value="<?= $nominal_default ?>" min="0" step="1000" required>
                                </div>
                                <small class="text-muted">Default dari setting: Rp <?= number_format($nominal_default, 0, ',', '.') ?></small>
                            </div>
                            
                            <!-- Quick Nominal -->
                            <div class="form-group">
                                <div class="btn-group btn-group-sm d-flex flex-wrap" role="group">
                                    <button type="button" class="btn btn-outline-secondary btn-nominal" data-nominal="20000">20rb</button>
                                    <button type="button" class="btn btn-outline-secondary btn-nominal" data-nominal="30000">30rb</button>
                                    <button type="button" class="btn btn-outline-primary btn-nominal" data-nominal="40000">40rb</button>
                                    <button type="button" class="btn btn-outline-secondary btn-nominal" data-nominal="50000">50rb</button>
                                    <button type="button" class="btn btn-outline-secondary btn-nominal" data-nominal="100000">100rb</button>
                                </div>
                            </div>
                            
                            <!-- Pilih Lapak -->
                            <div class="form-group">
                                <label><i class="fas fa-store mr-1"></i> Pilih Lapak</label>
                                <div class="custom-control custom-checkbox mb-2">
                                    <input type="checkbox" class="custom-control-input" id="checkAllLapak" checked>
                                    <label class="custom-control-label font-weight-bold" for="checkAllLapak">Pilih Semua Lapak</label>
                                </div>
                                <div class="lapak-list border rounded p-2" style="max-height: 200px; overflow-y: auto;">
                                    <?php foreach ($lapak_list as $lapak): ?>
                                    <div class="custom-control custom-checkbox">
                                        <input type="checkbox" class="custom-control-input lapak-checkbox" name="lapak_ids[]" value="<?= $lapak->id ?>" id="lapak_<?= $lapak->id ?>" checked>
                                        <label class="custom-control-label" for="lapak_<?= $lapak->id ?>"><span class="badge badge-info"><?= htmlspecialchars($lapak->kode_lapak) ?></span> <?= htmlspecialchars($lapak->nama_lapak) ?></label>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            
                            <!-- Info -->
                            <div class="callout callout-info py-2">
                                <small><i class="fas fa-info-circle mr-1"></i>Generate hanya akan menambah data <strong>baru</strong>. Data yang sudah ada akan di-<strong>skip</strong>.</small>
                            </div>
                        </div>
                        
                        <div class="card-footer">
                            <button type="submit" class="btn btn-success btn-block" <?= ($total_new == 0) ? 'disabled' : '' ?>><i class="fas fa-magic mr-2"></i> Generate <?= $total_new ?> Data Baru</button>
                        </div>
                    </form>
                </div>
                
                <!-- Copy dari Periode Lain -->
                <div class="card card-warning card-outline collapsed-card">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-copy mr-2"></i> Copy dari Periode Lain</h3>
                        <div class="card-tools"><button type="button" class="btn btn-tool" data-card-widget="collapse"><i class="fas fa-plus"></i></button></div>
                    </div>
                    <form action="<?= base_url('uang_bersih_alat/copy_periode') ?>" method="post" id="formCopy">
                        <?= form_hidden($this->security->get_csrf_token_name(), $this->security->get_csrf_hash()) ?>
                        
                        <div class="card-body">
                            <div class="form-group">
                                <label>Dari Periode:</label>
                                <div class="row">
                                    <div class="col-6">
                                        <select name="bulan_dari" class="form-control form-control-sm">
                                            <?php for ($i = 1; $i <= 12; $i++): ?>
                                            <option value="<?= $i ?>" <?= ($bulan_sebelum == $i) ? 'selected' : '' ?>><?= $nama_bulan_arr[$i] ?></option>
                                            <?php endfor; ?>
                                        </select>
                                    </div>
                                    <div class="col-6">
                                        <select name="tahun_dari" class="form-control form-control-sm">
                                            <?php for ($i = $tahun_sekarang - 2; $i <= $tahun_sekarang + 1; $i++): ?>
                                            <option value="<?= $i ?>" <?= ($tahun_sebelum == $i) ? 'selected' : '' ?>><?= $i ?></option>
                                            <?php endfor; ?>
                                        </select>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="form-group mb-0">
                                <label>Ke Periode:</label>
                                <div class="row">
                                    <div class="col-6">
                                        <select name="bulan_ke" class="form-control form-control-sm">
                                            <?php for ($i = 1; $i <= 12; $i++): ?>
                                            <option value="<?= $i ?>" <?= ($bulan == $i) ? 'selected' : '' ?>><?= $nama_bulan_arr[$i] ?></option>
                                            <?php endfor; ?>
                                        </select>
                                    </div>
                                    <div class="col-6">
                                        <select name="tahun_ke" class="form-control form-control-sm">
                                            <?php for ($i = $tahun_sekarang - 2; $i <= $tahun_sekarang + 1; $i++): ?>
                                            <option value="<?= $i ?>" <?= ($tahun == $i) ? 'selected' : '' ?>><?= $i ?></option>
                                            <?php endfor; ?>
                                        </select>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="card-footer"><button type="submit" class="btn btn-warning btn-block btn-sm"><i class="fas fa-copy mr-2"></i> Copy Data</button></div>
                    </form>
                </div>
                
                <!-- Back Button -->
                <a href="<?= base_url('uang_bersih_alat?bulan=' . $bulan . '&tahun=' . $tahun) ?>" class="btn btn-default btn-block"><i class="fas fa-arrow-left mr-2"></i> Kembali ke Daftar</a>
                
            </div>
            
            <!-- Preview Data -->
            <div class="col-lg-8">
                
                <div class="card card-primary card-outline">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-eye mr-2"></i> Preview Data - <?= $nama_bulan_arr[$bulan] ?> <?= $tahun ?></h3>
                        <div class="card-tools">
                            <span class="badge badge-success mr-2"><?= $total_new ?> Baru</span>
                            <span class="badge badge-warning"><?= $total_exists ?> Sudah Ada</span>
                        </div>
                    </div>
                    <div class="card-body p-0">
                        
                        <?php if (count($preview_by_lapak) > 0): ?>
                        
                        <div class="accordion" id="accordionLapak">
                            <?php $idx = 0; foreach ($preview_by_lapak as $lapak_id => $lapak_data): $idx++; 
                                $lapak_new = 0;
                                $lapak_exists = 0;
                                foreach ($lapak_data['karyawan'] as $k) {
                                    if ($k['already_exists']) $lapak_exists++;
                                    else $lapak_new++;
                                }
                            ?>
                            <div class="card card-outline card-secondary mb-0">
                                <div class="card-header py-2" id="heading<?= $idx ?>">
                                    <h6 class="mb-0">
                                        <button class="btn btn-link btn-block text-left p-0 collapsed" type="button" data-toggle="collapse" data-target="#collapse<?= $idx ?>" aria-expanded="false" aria-controls="collapse<?= $idx ?>">
                                            <div class="d-flex justify-content-between align-items-center">
                                                <span><i class="fas fa-store text-info mr-2"></i><span class="badge badge-info"><?= htmlspecialchars($lapak_data['kode_lapak']) ?></span> <?= htmlspecialchars($lapak_data['nama_lapak']) ?></span>
                                                <span>
                                                    <?php if ($lapak_new > 0): ?><span class="badge badge-success"><?= $lapak_new ?> baru</span><?php endif; ?>
                                                    <?php if ($lapak_exists > 0): ?><span class="badge badge-warning"><?= $lapak_exists ?> ada</span><?php endif; ?>
                                                    <i class="fas fa-chevron-down ml-2"></i>
                                                </span>
                                            </div>
                                        </button>
                                    </h6>
                                </div>
                                
                                <div id="collapse<?= $idx ?>" class="collapse" aria-labelledby="heading<?= $idx ?>" data-parent="#accordionLapak">
                                    <div class="card-body p-0">
                                        <table class="table table-sm table-striped mb-0">
                                            <thead class="thead-light">
                                                <tr><th width="100">NIK</th><th>Nama Karyawan</th><th width="120" class="text-center">Status</th></tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($lapak_data['karyawan'] as $karyawan): ?>
                                                <tr class="<?= $karyawan['already_exists'] ? 'table-warning' : 'table-success' ?>">
                                                    <td><span class="badge badge-secondary"><?= htmlspecialchars($karyawan['nik']) ?></span></td>
                                                    <td><?= htmlspecialchars($karyawan['nama_lengkap']) ?></td>
                                                    <td class="text-center">
                                                        <?php if ($karyawan['already_exists']): ?>
                                                        <span class="badge badge-warning"><i class="fas fa-check mr-1"></i> Sudah Ada</span>
                                                        <?php else: ?>
                                                        <span class="badge badge-success"><i class="fas fa-plus mr-1"></i> Akan Dibuat</span>
                                                        <?php endif; ?>
                                                    </td>
                                                </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        
                        <?php else: ?>
                        
                        <div class="text-center py-5">
                            <i class="fas fa-inbox fa-4x text-muted mb-3"></i>
                            <h5 class="text-muted">Tidak Ada Data Penugasan</h5>
                            <p class="text-muted mb-0">Belum ada karyawan yang ditugaskan ke lapak aktif.<br>Silakan tambah penugasan terlebih dahulu.</p>
                            <a href="<?= base_url('penugasan_lapak/add') ?>" class="btn btn-primary mt-3"><i class="fas fa-plus mr-2"></i> Tambah Penugasan</a>
                        </div>
                        
                        <?php endif; ?>
                        
                    </div>
                    
                    <?php if (count($preview_by_lapak) > 0): ?>
                    <div class="card-footer">
                        <div class="row">
                            <div class="col-md-6">
                                <button type="button" class="btn btn-outline-secondary btn-sm" id="btnExpandAll"><i class="fas fa-expand-arrows-alt mr-1"></i> Expand Semua</button>
                                <button type="button" class="btn btn-outline-secondary btn-sm" id="btnCollapseAll"><i class="fas fa-compress-arrows-alt mr-1"></i> Collapse Semua</button>
                            </div>
                            <div class="col-md-6 text-right"><small class="text-muted">Total: <?= $total_preview ?> penugasan di <?= count($preview_by_lapak) ?> lapak</small></div>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
                
                <!-- Legend -->
                <div class="card card-outline card-secondary">
                    <div class="card-header py-2"><h3 class="card-title"><i class="fas fa-info-circle mr-2"></i> Keterangan</h3></div>
                    <div class="card-body py-2">
                        <div class="row">
                            <div class="col-md-6"><span class="badge badge-success mr-2"><i class="fas fa-plus mr-1"></i> Akan Dibuat</span><small>Data baru yang akan di-generate</small></div>
                            <div class="col-md-6"><span class="badge badge-warning mr-2"><i class="fas fa-check mr-1"></i> Sudah Ada</span><small>Data sudah ada, akan di-skip</small></div>
                        </div>
                    </div>
                </div>
                
            </div>
            
        </div>
        
    </div>
</section>

<!-- JavaScript Configuration -->
<script>
var UBA_GENERATE_CONFIG = {
    baseUrl: <?= json_encode(base_url()) ?>,
    bulan: <?= json_encode($bulan) ?>,
    tahun: <?= json_encode($tahun) ?>,
    totalNew: <?= json_encode($total_new) ?>,
    nominalDefault: <?= json_encode($nominal_default) ?>
};

if (typeof setUBAGenerateConfig === 'function') {
    setUBAGenerateConfig(UBA_GENERATE_CONFIG);
}
</script>

<!-- External JavaScript -->
<script src="<?= base_url('assets/js/custom/uang_bersih_alat/generate.js') ?>"></script>