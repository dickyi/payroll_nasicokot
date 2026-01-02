<?php
/**
 * View: Uang Bersih Alat - Index
 * 
 * @version 2.0 - External CSS & JS
 * @update  26 Desember 2025
 * 
 * CHANGES v2.0:
 * - Extracted CSS to external file
 * - Extracted JS to external file
 * - Fixed jQuery not defined error with wait pattern
 * - Clean view file
 */
defined('BASEPATH') OR exit('No direct script access allowed');
?>

<!-- External CSS -->
<link rel="stylesheet" href="<?= base_url('assets/css/custom/uang_bersih_alat/index.css') ?>">

<!-- Main content -->
<section class="content">
    <div class="container-fluid">
        
        <!-- Flash Messages -->
        <?php if($this->session->flashdata('success')): ?>
        <div class="alert alert-success alert-dismissible fade show" id="flashSuccess">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            <i class="fas fa-check-circle mr-2"></i><?= $this->session->flashdata('success') ?>
        </div>
        <?php endif; ?>
        
        <?php if($this->session->flashdata('error')): ?>
        <div class="alert alert-danger alert-dismissible fade show" id="flashError">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            <i class="fas fa-exclamation-circle mr-2"></i><?= $this->session->flashdata('error') ?>
        </div>
        <?php endif; ?>
        
        <?php if($this->session->flashdata('warning')): ?>
        <div class="alert alert-warning alert-dismissible fade show" id="flashWarning">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            <i class="fas fa-exclamation-triangle mr-2"></i><?= $this->session->flashdata('warning') ?>
        </div>
        <?php endif; ?>

        <!-- Info Banner -->
        <div class="alert alert-info alert-dismissible fade show mb-3">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            <i class="fas fa-info-circle mr-2"></i>
            <strong>Info:</strong> Setiap karyawan hanya dapat menerima uang bersih alat <strong>1x per bulan</strong>, tidak peduli ditugaskan di berapa lapak. Sistem akan otomatis mencegah data duplikat.
        </div>

        <!-- Statistik Cards -->
        <div class="row">
            <div class="col-lg-3 col-6">
                <div class="small-box bg-info">
                    <div class="inner">
                        <h3><?= number_format($statistics->total_records ?? 0) ?></h3>
                        <p>Total Data</p>
                    </div>
                    <div class="icon"><i class="fas fa-list"></i></div>
                    <a href="#dataCard" class="small-box-footer scroll-to-data">Lihat Data <i class="fas fa-arrow-circle-down"></i></a>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="small-box bg-success">
                    <div class="inner">
                        <h3><?= number_format($statistics->jumlah_karyawan ?? 0) ?></h3>
                        <p>Jumlah Karyawan</p>
                    </div>
                    <div class="icon"><i class="fas fa-users"></i></div>
                    <a href="<?= base_url('uang_bersih_alat/laporan_karyawan?bulan=' . ($filter['bulan'] ?? date('m')) . '&tahun=' . ($filter['tahun'] ?? date('Y'))) ?>" class="small-box-footer">Lihat Laporan <i class="fas fa-arrow-circle-right"></i></a>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="small-box bg-warning">
                    <div class="inner">
                        <h3><?= number_format($statistics->jumlah_lapak ?? 0) ?></h3>
                        <p>Jumlah Lapak</p>
                    </div>
                    <div class="icon"><i class="fas fa-store"></i></div>
                    <a href="<?= base_url('uang_bersih_alat/laporan_lapak?bulan=' . ($filter['bulan'] ?? date('m')) . '&tahun=' . ($filter['tahun'] ?? date('Y'))) ?>" class="small-box-footer">Lihat Laporan <i class="fas fa-arrow-circle-right"></i></a>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="small-box bg-danger">
                    <div class="inner">
                        <h3>Rp <?= number_format(($statistics->total_jumlah ?? 0) / 1000000, 1) ?>Jt</h3>
                        <p>Total Uang Bersih Alat</p>
                    </div>
                    <div class="icon"><i class="fas fa-money-bill-wave"></i></div>
                    <a href="<?= base_url('uang_bersih_alat/statistik?bulan=' . ($filter['bulan'] ?? date('m')) . '&tahun=' . ($filter['tahun'] ?? date('Y'))) ?>" class="small-box-footer">Lihat Statistik <i class="fas fa-arrow-circle-right"></i></a>
                </div>
            </div>
        </div>

        <!-- Filter & Actions Card -->
        <div class="card card-outline card-primary">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-filter mr-2"></i>Filter & Aksi</h3>
                <div class="card-tools"><button type="button" class="btn btn-tool" data-card-widget="collapse"><i class="fas fa-minus"></i></button></div>
            </div>
            <div class="card-body">
                <!-- Filter Form -->
                <form method="get" action="<?= base_url('uang_bersih_alat') ?>" id="filterForm">
                    <div class="row">
                        <div class="col-md-2">
                            <div class="form-group">
                                <label><i class="fas fa-calendar-alt mr-1"></i>Bulan</label>
                                <select name="bulan" class="form-control form-control-sm" id="filterBulan">
                                    <?php for($i = 1; $i <= 12; $i++): ?>
                                    <option value="<?= $i ?>" <?= ($filter['bulan'] ?? date('m')) == $i ? 'selected' : '' ?>><?= $nama_bulan[$i] ?></option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                <label><i class="fas fa-calendar mr-1"></i>Tahun</label>
                                <select name="tahun" class="form-control form-control-sm" id="filterTahun">
                                    <?php for($y = date('Y'); $y >= date('Y') - 3; $y--): ?>
                                    <option value="<?= $y ?>" <?= ($filter['tahun'] ?? date('Y')) == $y ? 'selected' : '' ?>><?= $y ?></option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label><i class="fas fa-store mr-1"></i>Lapak</label>
                                <select name="lapak_id" class="form-control form-control-sm select2bs4" id="filterLapak">
                                    <option value="">-- Semua Lapak --</option>
                                    <?php if(!empty($lapak_list)): foreach($lapak_list as $id => $nama): ?>
                                    <option value="<?= $id ?>" <?= ($filter['lapak_id'] ?? '') == $id ? 'selected' : '' ?>><?= $nama ?></option>
                                    <?php endforeach; endif; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label><i class="fas fa-user mr-1"></i>Karyawan</label>
                                <select name="karyawan_id" class="form-control form-control-sm select2bs4" id="filterKaryawan">
                                    <option value="">-- Semua Karyawan --</option>
                                    <?php if(!empty($karyawan_list)): foreach($karyawan_list as $id => $nama): ?>
                                    <option value="<?= $id ?>" <?= ($filter['karyawan_id'] ?? '') == $id ? 'selected' : '' ?>><?= $nama ?></option>
                                    <?php endforeach; endif; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                <label>&nbsp;</label>
                                <div>
                                    <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-search mr-1"></i>Filter</button>
                                    <a href="<?= base_url('uang_bersih_alat') ?>" class="btn btn-secondary btn-sm" title="Reset Filter"><i class="fas fa-sync-alt"></i></a>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>
                
                <hr class="my-3">
                
                <!-- Action Buttons -->
                <div class="row">
                    <div class="col-12">
                        <div class="btn-group mr-2">
                            <a href="<?= base_url('uang_bersih_alat/add?bulan=' . ($filter['bulan'] ?? date('m')) . '&tahun=' . ($filter['tahun'] ?? date('Y'))) ?>" class="btn btn-success"><i class="fas fa-plus mr-1"></i>Tambah Data</a>
                            <a href="<?= base_url('uang_bersih_alat/add_batch?bulan=' . ($filter['bulan'] ?? date('m')) . '&tahun=' . ($filter['tahun'] ?? date('Y'))) ?>" class="btn btn-outline-success"><i class="fas fa-layer-group mr-1"></i>Batch</a>
                        </div>
                        
                        <div class="btn-group mr-2">
                            <a href="<?= base_url('uang_bersih_alat/generate?bulan=' . ($filter['bulan'] ?? date('m')) . '&tahun=' . ($filter['tahun'] ?? date('Y'))) ?>" class="btn btn-info"><i class="fas fa-magic mr-1"></i>Generate Otomatis</a>
                        </div>
                        
                        <div class="btn-group mr-2">
                            <button type="button" class="btn btn-warning dropdown-toggle" data-toggle="dropdown"><i class="fas fa-chart-bar mr-1"></i>Laporan</button>
                            <div class="dropdown-menu">
                                <a class="dropdown-item" href="<?= base_url('uang_bersih_alat/laporan_karyawan?bulan=' . ($filter['bulan'] ?? date('m')) . '&tahun=' . ($filter['tahun'] ?? date('Y'))) ?>"><i class="fas fa-users text-primary mr-2"></i>Per Karyawan</a>
                                <a class="dropdown-item" href="<?= base_url('uang_bersih_alat/laporan_lapak?bulan=' . ($filter['bulan'] ?? date('m')) . '&tahun=' . ($filter['tahun'] ?? date('Y'))) ?>"><i class="fas fa-store text-warning mr-2"></i>Per Lapak</a>
                                <div class="dropdown-divider"></div>
                                <a class="dropdown-item" href="<?= base_url('uang_bersih_alat/laporan_tahunan?tahun=' . ($filter['tahun'] ?? date('Y'))) ?>"><i class="fas fa-calendar-alt text-info mr-2"></i>Rekap Tahunan <?= $filter['tahun'] ?? date('Y') ?></a>
                                <a class="dropdown-item" href="<?= base_url('uang_bersih_alat/statistik?bulan=' . ($filter['bulan'] ?? date('m')) . '&tahun=' . ($filter['tahun'] ?? date('Y'))) ?>"><i class="fas fa-chart-pie text-success mr-2"></i>Statistik & Grafik</a>
                            </div>
                        </div>
                        
                        <div class="btn-group">
                            <button type="button" class="btn btn-outline-dark dropdown-toggle" data-toggle="dropdown"><i class="fas fa-download mr-1"></i>Export</button>
                            <div class="dropdown-menu">
                                <a class="dropdown-item" href="<?= base_url('uang_bersih_alat/export_excel?bulan=' . ($filter['bulan'] ?? date('m')) . '&tahun=' . ($filter['tahun'] ?? date('Y'))) ?>"><i class="fas fa-file-excel text-success mr-2"></i>Export Excel (.xlsx)</a>
                                <a class="dropdown-item" href="<?= base_url('uang_bersih_alat/print_laporan?bulan=' . ($filter['bulan'] ?? date('m')) . '&tahun=' . ($filter['tahun'] ?? date('Y'))) ?>" target="_blank"><i class="fas fa-print text-primary mr-2"></i>Print / PDF</a>
                            </div>
                        </div>
                        
                        <span class="float-right">
                            <span class="badge badge-light p-2"><i class="fas fa-info-circle text-info mr-1"></i>Nominal Default: <strong class="text-success">Rp <?= number_format($nominal_default ?? 40000, 0, ',', '.') ?></strong></span>
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Data Table Card -->
        <div class="card" id="dataCard">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-broom mr-2"></i>Data Uang Bersih Alat <span class="badge badge-primary ml-2"><?= $nama_bulan[$filter['bulan'] ?? date('m')] ?> <?= $filter['tahun'] ?? date('Y') ?></span></h3>
                <div class="card-tools">
                    <span class="badge badge-info mr-2">Total: <?= count($uang_bersih_alat ?? []) ?> data</span>
                    <button type="button" class="btn btn-tool" data-card-widget="collapse"><i class="fas fa-minus"></i></button>
                    <button type="button" class="btn btn-tool" data-card-widget="maximize"><i class="fas fa-expand"></i></button>
                </div>
            </div>
            <div class="card-body">
                <?php if(empty($uang_bersih_alat)): ?>
                <!-- Empty State -->
                <div class="text-center py-5">
                    <img src="<?= base_url('assets/images/empty-data.svg') ?>" alt="No Data" style="max-width: 200px; opacity: 0.5;" onerror="this.style.display='none'">
                    <div class="mt-3">
                        <i class="fas fa-inbox fa-4x text-muted mb-3"></i>
                        <h5 class="text-muted">Belum Ada Data</h5>
                        <p class="text-muted">Belum ada data uang bersih alat untuk periode <strong><?= $nama_bulan[$filter['bulan'] ?? date('m')] ?> <?= $filter['tahun'] ?? date('Y') ?></strong></p>
                        <div class="mt-3">
                            <a href="<?= base_url('uang_bersih_alat/generate?bulan=' . ($filter['bulan'] ?? date('m')) . '&tahun=' . ($filter['tahun'] ?? date('Y'))) ?>" class="btn btn-info btn-lg"><i class="fas fa-magic mr-2"></i>Generate Otomatis dari Penugasan Lapak</a>
                            <span class="mx-2 text-muted">atau</span>
                            <a href="<?= base_url('uang_bersih_alat/add?bulan=' . ($filter['bulan'] ?? date('m')) . '&tahun=' . ($filter['tahun'] ?? date('Y'))) ?>" class="btn btn-success btn-lg"><i class="fas fa-plus mr-2"></i>Tambah Manual</a>
                        </div>
                    </div>
                </div>
                <?php else: ?>
                <!-- Data Table -->
                <div class="table-responsive">
                    <table class="table table-bordered table-striped table-hover" id="dataTable">
                        <thead>
                            <tr class="bg-gradient-primary text-white">
                                <th width="4%" class="text-center">No</th>
                                <th width="12%">Lapak</th>
                                <th width="10%">NIK</th>
                                <th width="18%">Nama Karyawan</th>
                                <th width="10%">Divisi</th>
                                <th width="8%" class="text-center">Status</th>
                                <th width="12%" class="text-right">Jumlah</th>
                                <th width="14%">Keterangan</th>
                                <th width="12%" class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $no = 1; 
                            $total_jumlah = 0;
                            foreach($uang_bersih_alat as $row): 
                                $total_jumlah += $row->jumlah;
                                $status_config = ['tetap' => ['class' => 'success', 'icon' => 'check-circle'], 'kontrak' => ['class' => 'primary', 'icon' => 'file-contract'], 'magang' => ['class' => 'warning', 'icon' => 'user-graduate']];
                                $status = strtolower($row->status_karyawan ?? '');
                                $config = $status_config[$status] ?? ['class' => 'secondary', 'icon' => 'question'];
                            ?>
                            <tr>
                                <td class="text-center"><?= $no++ ?></td>
                                <td><a href="<?= base_url('uang_bersih_alat/detail_lapak/' . $row->lapak_id . '?bulan=' . ($filter['bulan'] ?? date('m')) . '&tahun=' . ($filter['tahun'] ?? date('Y'))) ?>" class="text-primary" title="Lihat detail lapak"><strong><?= htmlspecialchars($row->kode_lapak ?? '') ?></strong></a><br><small class="text-muted"><?= htmlspecialchars($row->nama_lapak ?? '') ?></small></td>
                                <td><code><?= htmlspecialchars($row->nik ?? '') ?></code></td>
                                <td><a href="<?= base_url('uang_bersih_alat/detail_karyawan/' . $row->karyawan_id . '?tahun=' . ($filter['tahun'] ?? date('Y'))) ?>" class="text-dark" title="Lihat riwayat karyawan"><strong><?= htmlspecialchars($row->nama_lengkap ?? '') ?></strong></a></td>
                                <td><small><?= !empty($row->nama_divisi) ? htmlspecialchars($row->nama_divisi) : '<span class="text-muted">-</span>' ?></small></td>
                                <td class="text-center"><span class="badge badge-<?= $config['class'] ?>" title="<?= ucfirst($row->status_karyawan ?? '-') ?>"><i class="fas fa-<?= $config['icon'] ?> mr-1"></i><?= ucfirst($row->status_karyawan ?? '-') ?></span></td>
                                <td class="text-right"><strong class="text-success" style="font-size: 1.1em;">Rp <?= number_format($row->jumlah ?? 0, 0, ',', '.') ?></strong><?php if(($row->jumlah ?? 0) != ($nominal_default ?? 40000)): ?><br><small class="text-muted"><i class="fas fa-info-circle"></i> <?= ($row->jumlah ?? 0) > ($nominal_default ?? 40000) ? 'Lebih dari' : 'Kurang dari' ?> default</small><?php endif; ?></td>
                                <td><?php if(!empty($row->keterangan)): ?><small class="text-muted" title="<?= htmlspecialchars($row->keterangan) ?>"><?= strlen($row->keterangan) > 30 ? htmlspecialchars(substr($row->keterangan, 0, 30)) . '...' : htmlspecialchars($row->keterangan) ?></small><?php else: ?><small class="text-muted">-</small><?php endif; ?></td>
                                <td class="text-center">
                                    <div class="btn-group btn-group-sm">
                                        <a href="<?= base_url('uang_bersih_alat/detail/' . $row->id) ?>" class="btn btn-info" title="Lihat Detail"><i class="fas fa-eye"></i></a>
                                        <a href="<?= base_url('uang_bersih_alat/edit/' . $row->id) ?>" class="btn btn-warning" title="Edit Data"><i class="fas fa-edit"></i></a>
                                        <a href="javascript:void(0);" class="btn btn-danger btn-delete-item" data-id="<?= $row->id ?>" data-nama="<?= htmlspecialchars($row->nama_lengkap ?? '', ENT_QUOTES) ?>" data-nik="<?= htmlspecialchars($row->nik ?? '', ENT_QUOTES) ?>" data-lapak="<?= htmlspecialchars($row->nama_lapak ?? '', ENT_QUOTES) ?>" data-kode="<?= htmlspecialchars($row->kode_lapak ?? '', ENT_QUOTES) ?>" data-jumlah="<?= number_format($row->jumlah ?? 0, 0, ',', '.') ?>" title="Hapus Data"><i class="fas fa-trash"></i></a>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr class="bg-light font-weight-bold">
                                <td colspan="6" class="text-right"><strong>TOTAL (<?= count($uang_bersih_alat) ?> data):</strong></td>
                                <td class="text-right"><strong class="text-success" style="font-size: 1.2em;">Rp <?= number_format($total_jumlah, 0, ',', '.') ?></strong></td>
                                <td colspan="2"></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
                <?php endif; ?>
            </div>
            
            <?php if(!empty($uang_bersih_alat)): ?>
            <div class="card-footer">
                <div class="row">
                    <div class="col-md-6"><small class="text-muted"><i class="fas fa-info-circle mr-1"></i>Data ditampilkan untuk periode <strong><?= $nama_bulan[$filter['bulan'] ?? date('m')] ?> <?= $filter['tahun'] ?? date('Y') ?></strong> | 1 karyawan = 1x per bulan</small></div>
                    <div class="col-md-6 text-right"><small class="text-muted">Terakhir diupdate: <?= date('d/m/Y H:i') ?></small></div>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <!-- Quick Stats Row -->
        <?php if(!empty($uang_bersih_alat)): ?>
        <div class="row">
            <div class="col-md-4">
                <div class="info-box bg-gradient-success">
                    <span class="info-box-icon"><i class="fas fa-chart-line"></i></span>
                    <div class="info-box-content"><span class="info-box-text">Rata-rata per Data</span><span class="info-box-number">Rp <?= number_format(($statistics->rata_rata ?? 0), 0, ',', '.') ?></span></div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="info-box bg-gradient-info">
                    <span class="info-box-icon"><i class="fas fa-arrow-up"></i></span>
                    <div class="info-box-content"><span class="info-box-text">Nilai Tertinggi</span><span class="info-box-number">Rp <?= number_format(($statistics->max_jumlah ?? 0), 0, ',', '.') ?></span></div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="info-box bg-gradient-warning">
                    <span class="info-box-icon"><i class="fas fa-arrow-down"></i></span>
                    <div class="info-box-content"><span class="info-box-text">Nilai Terendah</span><span class="info-box-number">Rp <?= number_format(($statistics->min_jumlah ?? 0), 0, ',', '.') ?></span></div>
                </div>
            </div>
        </div>
        <?php endif; ?>

    </div>
</section>

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteModal" tabindex="-1" role="dialog" aria-labelledby="deleteModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title" id="deleteModalLabel"><i class="fas fa-exclamation-triangle mr-2"></i>Konfirmasi Hapus</h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="text-center mb-3"><i class="fas fa-trash-alt fa-4x text-danger mb-3"></i></div>
                <p class="text-center">Apakah Anda yakin ingin menghapus data uang bersih alat ini?</p>
                <table class="table table-sm table-borderless">
                    <tr><td width="35%"><strong>Karyawan</strong></td><td>: <span id="deleteNama" class="font-weight-bold"></span></td></tr>
                    <tr><td><strong>NIK</strong></td><td>: <span id="deleteNik"></span></td></tr>
                    <tr><td><strong>Lapak</strong></td><td>: <span id="deleteLapak"></span> (<span id="deleteKodeLapak" class="text-primary"></span>)</td></tr>
                    <tr><td><strong>Jumlah</strong></td><td>: <span id="deleteJumlah" class="text-success font-weight-bold"></span></td></tr>
                </table>
                <div class="alert alert-warning mt-3 mb-0"><i class="fas fa-info-circle mr-2"></i><small>Data yang dihapus tidak dapat dikembalikan!</small></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal"><i class="fas fa-times mr-1"></i>Batal</button>
                <a href="#" id="deleteConfirmBtn" class="btn btn-danger"><i class="fas fa-trash mr-1"></i>Ya, Hapus Data</a>
            </div>
        </div>
    </div>
</div>

<!-- JavaScript Configuration -->
<script>
var UBA_CONFIG = {
    baseUrl: <?= json_encode(base_url()) ?>
};

// Set config for external JS
if (typeof setUBAConfig === 'function') {
    setUBAConfig(UBA_CONFIG);
}
</script>

<!-- External JavaScript -->
<script src="<?= base_url('assets/js/custom/uang_bersih_alat/index.js') ?>"></script>