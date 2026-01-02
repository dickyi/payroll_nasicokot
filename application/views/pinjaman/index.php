<!-- 
/**
 * View: Daftar Pinjaman Karyawan
 * File: application/views/pinjaman/index.php
 * 
 * @version 2.0 - External CSS & JS
 * @update  26 Desember 2025
 * 
 * Data dari Controller:
 * - $statistik        : object - Statistik pinjaman
 * - $pinjaman_list    : array - Daftar pinjaman
 * - $karyawan_dropdown: array - Dropdown karyawan
 * - $filter           : array - Filter aktif
 */
-->

<!-- External CSS -->
<link rel="stylesheet" href="<?= base_url('assets/css/custom/pinjaman/index.css') ?>">

<!-- Main content -->
<section class="content">
    <div class="container-fluid">
        
        <!-- Statistik Cards -->
        <div class="row">
            <div class="col-lg-3 col-6">
                <div class="small-box bg-info">
                    <div class="inner">
                        <h3><?= $statistik->total_pinjaman ?? 0 ?></h3>
                        <p>Total Pinjaman</p>
                    </div>
                    <div class="icon"><i class="fas fa-hand-holding-usd"></i></div>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="small-box bg-warning">
                    <div class="inner">
                        <h3><?= $statistik->aktif ?? 0 ?></h3>
                        <p>Pinjaman Aktif</p>
                    </div>
                    <div class="icon"><i class="fas fa-clock"></i></div>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="small-box bg-success">
                    <div class="inner">
                        <h3><?= $statistik->lunas ?? 0 ?></h3>
                        <p>Sudah Lunas</p>
                    </div>
                    <div class="icon"><i class="fas fa-check-circle"></i></div>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="small-box bg-danger">
                    <div class="inner">
                        <h3>Rp <?= number_format($statistik->total_sisa ?? 0, 0, ',', '.') ?></h3>
                        <p>Total Sisa Hutang</p>
                    </div>
                    <div class="icon"><i class="fas fa-exclamation-triangle"></i></div>
                </div>
            </div>
        </div>
        
        <!-- Filter & Actions -->
        <div class="card card-outline card-primary">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-filter mr-1"></i> Filter Data</h3>
                <div class="card-tools">
                    <a href="<?= base_url('pinjaman/tambah') ?>" class="btn btn-success btn-sm"><i class="fas fa-plus mr-1"></i> Tambah Pinjaman</a>
                    <a href="<?= base_url('pinjaman/export_excel?' . http_build_query($filter)) ?>" class="btn btn-info btn-sm"><i class="fas fa-file-excel mr-1"></i> Export Excel</a>
                </div>
            </div>
            <div class="card-body">
                <form method="get" action="<?= base_url('pinjaman') ?>">
                    <div class="row">
                        <div class="col-md-2">
                            <div class="form-group">
                                <label>Status</label>
                                <select name="status" class="form-control form-control-sm">
                                    <option value="">-- Semua --</option>
                                    <option value="aktif" <?= ($filter['status'] ?? '') == 'aktif' ? 'selected' : '' ?>>Aktif</option>
                                    <option value="lunas" <?= ($filter['status'] ?? '') == 'lunas' ? 'selected' : '' ?>>Lunas</option>
                                    <option value="cancelled" <?= ($filter['status'] ?? '') == 'cancelled' ? 'selected' : '' ?>>Dibatalkan</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                <label>Tahun</label>
                                <select name="tahun" class="form-control form-control-sm">
                                    <?php for($y = date('Y'); $y >= date('Y') - 2; $y--): ?>
                                    <option value="<?= $y ?>" <?= ($filter['tahun'] ?? date('Y')) == $y ? 'selected' : '' ?>><?= $y ?></option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Karyawan</label>
                                <select name="karyawan_id" class="form-control form-control-sm select2">
                                    <option value="">-- Semua Karyawan --</option>
                                    <?php foreach($karyawan_dropdown as $k): ?>
                                    <option value="<?= $k->id ?>" <?= ($filter['karyawan_id'] ?? '') == $k->id ? 'selected' : '' ?>><?= htmlspecialchars($k->nik) ?> - <?= htmlspecialchars($k->nama_lengkap) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Cari</label>
                                <input type="text" name="search" class="form-control form-control-sm" placeholder="Kode, nama, keperluan..." value="<?= htmlspecialchars($filter['search'] ?? '') ?>">
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                <label>&nbsp;</label>
                                <div>
                                    <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-search"></i> Filter</button>
                                    <a href="<?= base_url('pinjaman') ?>" class="btn btn-secondary btn-sm"><i class="fas fa-redo"></i> Reset</a>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Data Table -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="fas fa-list mr-1"></i> 
                    Daftar Pinjaman Karyawan
                    <span class="badge badge-primary ml-2"><?= count($pinjaman_list) ?> data</span>
                </h3>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table id="tabel-pinjaman" class="table table-bordered table-striped table-hover">
                        <thead class="bg-primary">
                            <tr>
                                <th width="5%">No</th>
                                <th>Kode</th>
                                <th>Karyawan</th>
                                <th>Divisi / Lapak</th>
                                <th class="text-right">Jumlah Pinjaman</th>
                                <th>Keperluan</th>
                                <th class="text-center">Cicilan</th>
                                <th class="text-right">Sisa Hutang</th>
                                <th class="text-center">Status</th>
                                <th class="text-center" width="12%">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if(!empty($pinjaman_list)): $no = 1; foreach($pinjaman_list as $p): 
                                $status_class = ['aktif' => 'warning', 'lunas' => 'success', 'cancelled' => 'secondary'];
                                $status_icon = ['aktif' => 'clock', 'lunas' => 'check-circle', 'cancelled' => 'times-circle'];
                            ?>
                            <tr>
                                <td class="text-center"><?= $no++ ?></td>
                                <td>
                                    <a href="<?= base_url('pinjaman/detail/' . $p->id) ?>" class="font-weight-bold"><?= htmlspecialchars($p->kode_pinjaman) ?></a>
                                    <br><small class="text-muted"><?= date('d/m/Y', strtotime($p->tanggal_pinjam)) ?></small>
                                </td>
                                <td>
                                    <strong><?= htmlspecialchars($p->nama_karyawan) ?></strong>
                                    <br><small class="text-muted"><?= htmlspecialchars($p->nik) ?></small>
                                </td>
                                <td>
                                    <?= htmlspecialchars($p->nama_divisi ?: '-') ?>
                                    <?php if($p->nama_lapak): ?><br><small class="text-info"><i class="fas fa-store"></i> <?= htmlspecialchars($p->nama_lapak) ?></small><?php endif; ?>
                                </td>
                                <td class="text-right font-weight-bold">Rp <?= number_format($p->jumlah_pinjaman, 0, ',', '.') ?></td>
                                <td><?= htmlspecialchars($p->keperluan ?: '-') ?></td>
                                <td class="text-center">
                                    <span class="badge badge-info"><?= $p->cicilan_terbayar ?>/<?= $p->jumlah_cicilan ?></span>
                                    <br><small class="text-muted">Rp <?= number_format($p->cicilan_per_bulan, 0, ',', '.') ?>/bln</small>
                                </td>
                                <td class="text-right">
                                    <?php if($p->sisa_pinjaman > 0): ?>
                                    <span class="text-danger font-weight-bold">Rp <?= number_format($p->sisa_pinjaman, 0, ',', '.') ?></span>
                                    <?php else: ?>
                                    <span class="text-success">Rp 0</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <span class="badge badge-<?= $status_class[$p->status] ?? 'secondary' ?>">
                                        <i class="fas fa-<?= $status_icon[$p->status] ?? 'question' ?> mr-1"></i>
                                        <?= strtoupper($p->status) ?>
                                    </span>
                                </td>
                                <td class="text-center">
                                    <div class="btn-group">
                                        <a href="<?= base_url('pinjaman/detail/' . $p->id) ?>" class="btn btn-info btn-xs" title="Detail"><i class="fas fa-eye"></i></a>
                                        
                                        <?php if($p->status == 'aktif'): ?>
                                            <?php if($p->cicilan_terbayar == 0): ?>
                                            <a href="<?= base_url('pinjaman/edit/' . $p->id) ?>" class="btn btn-warning btn-xs" title="Edit"><i class="fas fa-edit"></i></a>
                                            <a href="<?= base_url('pinjaman/batalkan/' . $p->id) ?>" class="btn btn-danger btn-xs btn-batalkan" title="Batalkan" data-kode="<?= htmlspecialchars($p->kode_pinjaman) ?>"><i class="fas fa-ban"></i></a>
                                            <?php endif; ?>
                                            
                                            <?php if($p->sisa_pinjaman > 0): ?>
                                            <a href="<?= base_url('pinjaman/lunasi/' . $p->id) ?>" class="btn btn-success btn-xs btn-lunasi" title="Lunasi Sekarang" data-kode="<?= htmlspecialchars($p->kode_pinjaman) ?>" data-sisa="<?= number_format($p->sisa_pinjaman, 0, ',', '.') ?>"><i class="fas fa-check-double"></i></a>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                        
                                        <?php if($p->status == 'cancelled'): ?>
                                        <a href="<?= base_url('pinjaman/hapus/' . $p->id) ?>" class="btn btn-danger btn-xs btn-hapus" title="Hapus Permanen" data-kode="<?= htmlspecialchars($p->kode_pinjaman) ?>"><i class="fas fa-trash"></i></a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
                
                <?php if(empty($pinjaman_list)): ?>
                <!-- Empty State -->
                <div class="text-center text-muted py-4">
                    <i class="fas fa-inbox fa-3x mb-3 d-block"></i>
                    <p>Tidak ada data pinjaman</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
        
    </div>
</section>

<!-- External JavaScript -->
<script src="<?= base_url('assets/js/custom/pinjaman/index.js') ?>"></script>