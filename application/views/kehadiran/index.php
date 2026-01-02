<!-- Main content -->
<section class="content">
    <div class="container-fluid">
        
        <?php 
        // =============================================
        // SET TIMEZONE INDONESIA - PENTING!
        // =============================================
        date_default_timezone_set('Asia/Jakarta');
        $today = date('Y-m-d');
        ?>
        
        <!-- Alert Messages -->
        <?php if ($this->session->flashdata('success')): ?>
        <div class="alert alert-success alert-dismissible">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            <i class="icon fas fa-check"></i> <?= $this->session->flashdata('success') ?>
        </div>
        <?php endif; ?>
        
        <?php if ($this->session->flashdata('error')): ?>
        <div class="alert alert-danger alert-dismissible">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            <i class="icon fas fa-ban"></i> <?= $this->session->flashdata('error') ?>
        </div>
        <?php endif; ?>
        
        <?php if ($this->session->flashdata('warning')): ?>
        <div class="alert alert-warning alert-dismissible">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            <i class="icon fas fa-exclamation-triangle"></i> <?= $this->session->flashdata('warning') ?>
        </div>
        <?php endif; ?>

        <!-- Status Absensi Hari Ini -->
        <?php if (isset($status_absensi) && date('Y-m-d') >= date('Y-m-01') && $filter_bulan == date('m') && $filter_tahun == date('Y')): ?>
        <div class="callout callout-info">
            <h5><i class="fas fa-clipboard-check"></i> Status Absensi Hari Ini (<?= date('d/m/Y') ?>)</h5>
            <div class="row">
                <div class="col-md-3">
                    <strong>Total Karyawan:</strong> <?= $status_absensi->total_karyawan ?>
                </div>
                <div class="col-md-3">
                    <strong class="text-success">Sudah Absen:</strong> <?= $status_absensi->sudah_absen ?>
                </div>
                <div class="col-md-3">
                    <strong class="text-danger">Belum Absen:</strong> <?= $status_absensi->belum_absen ?>
                </div>
                <div class="col-md-3">
                    <div class="progress" style="height: 20px;">
                        <div class="progress-bar bg-success" role="progressbar" 
                             style="width: <?= $status_absensi->persentase ?>%;" 
                             aria-valuenow="<?= $status_absensi->persentase ?>" 
                             aria-valuemin="0" 
                             aria-valuemax="100">
                            <?= $status_absensi->persentase ?>%
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Quick Stats Row -->
        <div class="row">
            <div class="col-lg-3 col-6">
                <div class="small-box bg-success">
                    <div class="inner">
                        <h3><?= isset($stats->total_kerja) ? number_format($stats->total_kerja) : 0 ?></h3>
                        <p>Total Hari Kerja</p>
                    </div>
                    <div class="icon"><i class="fas fa-briefcase"></i></div>
                    <a href="<?= base_url('kehadiran?bulan='.$filter_bulan.'&tahun='.$filter_tahun.'&status=kerja') ?>" class="small-box-footer">
                        Lihat Detail <i class="fas fa-arrow-circle-right"></i>
                    </a>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="small-box bg-info">
                    <div class="inner">
                        <h3><?= isset($stats->total_libur_massal) ? number_format($stats->total_libur_massal) : 0 ?></h3>
                        <p>Libur Massal</p>
                    </div>
                    <div class="icon"><i class="fas fa-calendar-times"></i></div>
                    <a href="<?= base_url('kehadiran?bulan='.$filter_bulan.'&tahun='.$filter_tahun.'&status=libur_massal') ?>" class="small-box-footer">
                        Hari Libur Bersama <i class="fas fa-arrow-circle-right"></i>
                    </a>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="small-box bg-warning">
                    <div class="inner">
                        <h3><?= isset($stats->total_sakit) ? number_format($stats->total_sakit + (isset($stats->total_izin) ? $stats->total_izin : 0)) : 0 ?></h3>
                        <p>Sakit/Izin</p>
                    </div>
                    <div class="icon"><i class="fas fa-user-injured"></i></div>
                    <a href="<?= base_url('kehadiran?bulan='.$filter_bulan.'&tahun='.$filter_tahun.'&status=sakit') ?>" class="small-box-footer">
                        Mengurangi Jatah Libur <i class="fas fa-arrow-circle-right"></i>
                    </a>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="small-box bg-danger">
                    <div class="inner">
                        <h3><?= isset($stats->total_alpha) ? number_format($stats->total_alpha) : 0 ?></h3>
                        <p>Alpha</p>
                    </div>
                    <div class="icon"><i class="fas fa-user-times"></i></div>
                    <a href="<?= base_url('kehadiran?bulan='.$filter_bulan.'&tahun='.$filter_tahun.'&status=alpha') ?>" class="small-box-footer">
                        Kena Potongan <i class="fas fa-arrow-circle-right"></i>
                    </a>
                </div>
            </div>
        </div>

        <!-- Omset Summary Row -->
        <div class="row">
            <div class="col-lg-4 col-12">
                <div class="info-box bg-gradient-primary">
                    <span class="info-box-icon"><i class="fas fa-money-bill-wave"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">Total Omset Bulan Ini</span>
                        <span class="info-box-number">Rp <?= isset($stats->total_omset) ? number_format($stats->total_omset, 0, ',', '.') : 0 ?></span>
                    </div>
                </div>
            </div>
            <div class="col-lg-4 col-12">
                <div class="info-box bg-gradient-success">
                    <span class="info-box-icon"><i class="fas fa-utensils"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">Total Porsi Terjual</span>
                        <span class="info-box-number"><?= isset($stats->total_porsi) ? number_format($stats->total_porsi) : 0 ?> pcs</span>
                    </div>
                </div>
            </div>
            <div class="col-lg-4 col-12">
                <div class="info-box bg-gradient-warning">
                    <span class="info-box-icon"><i class="fas fa-store"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">Lapak Aktif</span>
                        <span class="info-box-number"><?= isset($stats->total_lapak_aktif) ? number_format($stats->total_lapak_aktif) : 0 ?> lapak</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filter Card - Compact -->
        <div class="card card-outline card-primary">
            <div class="card-header py-2">
                <h3 class="card-title"><i class="fas fa-filter"></i> Filter</h3>
                <div class="card-tools">
                    <button type="button" class="btn btn-tool" data-card-widget="collapse">
                        <i class="fas fa-minus"></i>
                    </button>
                </div>
            </div>
            <div class="card-body py-2">
                <form method="get" action="<?= base_url('kehadiran') ?>" id="filterForm">
                    <div class="row align-items-end">
                        <div class="col-md-2 col-6">
                            <div class="form-group mb-0">
                                <label class="mb-1 small">Tanggal</label>
                                <input type="date" name="tanggal" class="form-control form-control-sm" value="<?= isset($filter_tanggal) ? $filter_tanggal : '' ?>">
                            </div>
                        </div>
                        <div class="col-md-2 col-3">
                            <div class="form-group mb-0">
                                <label class="mb-1 small">Bulan</label>
                                <select name="bulan" class="form-control form-control-sm">
                                    <?php for($i = 1; $i <= 12; $i++): ?>
                                    <option value="<?= str_pad($i, 2, '0', STR_PAD_LEFT) ?>" <?= $filter_bulan == str_pad($i, 2, '0', STR_PAD_LEFT) ? 'selected' : '' ?>>
                                        <?= date('M', mktime(0, 0, 0, $i, 1)) ?>
                                    </option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-1 col-3">
                            <div class="form-group mb-0">
                                <label class="mb-1 small">Tahun</label>
                                <select name="tahun" class="form-control form-control-sm">
                                    <?php for($i = date('Y'); $i >= date('Y')-5; $i--): ?>
                                    <option value="<?= $i ?>" <?= $filter_tahun == $i ? 'selected' : '' ?>><?= $i ?></option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group mb-0">
                                <label class="mb-1 small">Karyawan</label>
                                <select name="karyawan_id" class="form-control form-control-sm select2">
                                    <option value="">-- Semua --</option>
                                    <?php if(isset($karyawan_list)): foreach($karyawan_list as $k): ?>
                                    <option value="<?= $k->id ?>" <?= (isset($filter_karyawan_id) && $filter_karyawan_id == $k->id) ? 'selected' : '' ?>>
                                        <?= $k->nama_lengkap ?>
                                    </option>
                                    <?php endforeach; endif; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group mb-0">
                                <label class="mb-1 small">Lapak</label>
                                <select name="lapak_id" class="form-control form-control-sm select2">
                                    <option value="">-- Semua --</option>
                                    <?php if(isset($lapak_list) && !empty($lapak_list)): ?>
                                        <?php foreach($lapak_list as $lapak): ?>
                                        <option value="<?= $lapak->id ?>" <?= (isset($filter_lapak_id) && $filter_lapak_id == $lapak->id) ? 'selected' : '' ?>>
                                            <?= $lapak->kode_lapak ?> - <?= $lapak->nama_lapak ?>
                                        </option>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-1">
                            <div class="form-group mb-0">
                                <label class="mb-1 small">Status</label>
                                <select name="status" class="form-control form-control-sm">
                                    <option value="">Semua</option>
                                    <option value="kerja" <?= (isset($filter_status) && $filter_status == 'kerja') ? 'selected' : '' ?>>Kerja</option>
                                    <option value="sakit" <?= (isset($filter_status) && $filter_status == 'sakit') ? 'selected' : '' ?>>Sakit</option>
                                    <option value="izin" <?= (isset($filter_status) && $filter_status == 'izin') ? 'selected' : '' ?>>Izin</option>
                                    <option value="alpha" <?= (isset($filter_status) && $filter_status == 'alpha') ? 'selected' : '' ?>>Alpha</option>
                                    <option value="libur_massal" <?= (isset($filter_status) && $filter_status == 'libur_massal') ? 'selected' : '' ?>>Libur</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-2 text-right">
                            <a href="<?= base_url('kehadiran') ?>" class="btn btn-sm btn-secondary"><i class="fas fa-sync"></i></a>
                            <button type="submit" class="btn btn-sm btn-primary"><i class="fas fa-search"></i> Filter</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Quick Date Navigation -->
        <?php if (!empty($kehadiran)): ?>
        <?php
        // Group kehadiran by tanggal
        $grouped_data = [];
        foreach($kehadiran as $row) {
            $tanggal = $row->tanggal;
            if (!isset($grouped_data[$tanggal])) {
                $grouped_data[$tanggal] = [];
            }
            $grouped_data[$tanggal][] = $row;
        }
        krsort($grouped_data);
        
        $hari = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
        ?>
        
        <div class="card card-outline card-secondary mb-3">
            <div class="card-header py-2">
                <h3 class="card-title"><i class="fas fa-calendar-alt"></i> Quick Navigation</h3>
                <div class="card-tools">
                    <button type="button" class="btn btn-tool" onclick="expandAllCards()" title="Expand Semua">
                        <i class="fas fa-expand-arrows-alt"></i>
                    </button>
                    <button type="button" class="btn btn-tool" onclick="collapseAllCards()" title="Collapse Semua">
                        <i class="fas fa-compress-arrows-alt"></i>
                    </button>
                    <a href="<?= base_url('kehadiran/add') ?>" class="btn btn-primary btn-sm ml-2">
                        <i class="fas fa-plus"></i> Tambah
                    </a>
                    <a href="<?= base_url('kehadiran/add_bulk') ?>" class="btn btn-success btn-sm">
                        <i class="fas fa-users"></i> Input Massal
                    </a>
                    <a href="<?= base_url('kehadiran/rekap?bulan='.$filter_bulan.'&tahun='.$filter_tahun) ?>" class="btn btn-info btn-sm">
                        <i class="fas fa-chart-bar"></i> Rekap
                    </a>
                </div>
            </div>
            <div class="card-body py-2">
                <div class="d-flex flex-wrap gap-1" id="dateNavigation">
                    <?php foreach($grouped_data as $tanggal => $data): 
                        $timestamp = strtotime($tanggal);
                        $isToday = ($tanggal == $today);
                        $dayName = $hari[date('w', $timestamp)];
                        $dateNum = date('d', $timestamp);
                        
                        // Count status
                        $kerja = 0; $sakit = 0; $izin = 0; $alpha = 0; $libur = 0;
                        foreach($data as $d) {
                            if ($d->status == 'kerja') $kerja++;
                            elseif ($d->status == 'sakit') $sakit++;
                            elseif ($d->status == 'izin') $izin++;
                            elseif ($d->status == 'alpha') $alpha++;
                            elseif ($d->status == 'libur_massal') $libur++;
                        }
                        
                        $btnClass = $isToday ? 'btn-primary' : 'btn-outline-secondary';
                        if ($alpha > 0) $btnClass = $isToday ? 'btn-danger' : 'btn-outline-danger';
                        elseif ($libur == count($data)) $btnClass = $isToday ? 'btn-info' : 'btn-outline-info';
                    ?>
                    <button type="button" 
                            class="btn <?= $btnClass ?> btn-sm date-nav-btn m-1" 
                            onclick="navigateToDate('date-<?= $tanggal ?>')"
                            data-toggle="tooltip"
                            title="<?= $dayName ?>, <?= date('d M Y', $timestamp) ?> | <?= count($data) ?> karyawan">
                        <small><?= $dayName ?></small><br>
                        <strong><?= $dateNum ?></strong>
                        <?php if ($isToday): ?><br><span class="badge badge-light" style="font-size:8px">TODAY</span><?php endif; ?>
                    </button>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Data Kehadiran - Collapsible per Tanggal -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-table"></i> Data Kehadiran - <?= date('F Y', mktime(0,0,0,$filter_bulan,1,$filter_tahun)) ?></h3>
            </div>
            <div class="card-body p-0">
                <?php if (!empty($kehadiran)): ?>
                
                <?php
                // Status config
                $status_class = [
                    'kerja' => 'success', 'sakit' => 'warning', 'izin' => 'primary',
                    'alpha' => 'danger', 'libur_massal' => 'info'
                ];
                $status_text = [
                    'kerja' => 'Kerja', 'sakit' => 'Sakit', 'izin' => 'Izin',
                    'alpha' => 'Alpha', 'libur_massal' => 'Libur'
                ];
                $bulan_indo = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 
                               'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
                $hari_full = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
                ?>

                <div class="accordion" id="accordionKehadiran">
                    <?php $idx = 0; foreach($grouped_data as $tanggal => $data_per_tanggal): 
                        $timestamp = strtotime($tanggal);
                        $isToday = ($tanggal == $today);
                        $hari_nama = $hari_full[date('w', $timestamp)];
                        $tanggal_formatted = date('d', $timestamp) . ' ' . $bulan_indo[date('n', $timestamp)] . ' ' . date('Y', $timestamp);
                        
                        // Check libur massal
                        $is_libur_massal = false;
                        foreach($data_per_tanggal as $d) {
                            if ($d->status == 'libur_massal') { $is_libur_massal = true; break; }
                        }
                        
                        // Count status & omset
                        $status_count = ['kerja'=>0, 'sakit'=>0, 'izin'=>0, 'alpha'=>0, 'libur_massal'=>0];
                        $total_omset = 0;
                        $total_porsi = 0;
                        foreach($data_per_tanggal as $d) {
                            if (isset($status_count[$d->status])) $status_count[$d->status]++;
                            if ($d->status == 'kerja') {
                                $total_omset += isset($d->omset_harian) ? $d->omset_harian : 0;
                                $total_porsi += isset($d->target_penjualan) ? $d->target_penjualan : 0;
                            }
                        }
                        
                        // Header styling
                        $headerClass = 'bg-light';
                        if ($isToday) $headerClass = 'bg-primary text-white';
                        elseif ($is_libur_massal) $headerClass = 'bg-info text-white';
                        elseif ($status_count['alpha'] > 0) $headerClass = 'bg-light border-left border-danger';
                    ?>
                    
                    <div class="card mb-0 date-card" id="date-<?= $tanggal ?>">
                        <!-- Card Header - Clickable -->
                        <div class="card-header <?= $headerClass ?> py-2 collapsed-header" 
                             id="heading-<?= $idx ?>"
                             data-toggle="collapse" 
                             data-target="#collapse-<?= $idx ?>" 
                             aria-expanded="<?= $isToday ? 'true' : 'false' ?>"
                             style="cursor: pointer;">
                            
                            <div class="d-flex justify-content-between align-items-center">
                                <div class="d-flex align-items-center">
                                    <i class="fas fa-chevron-right collapse-icon mr-2 <?= $isToday ? 'rotated' : '' ?>"></i>
                                    <div>
                                        <strong><?= $hari_nama ?></strong>, <?= $tanggal_formatted ?>
                                        <?php if ($isToday): ?>
                                        <span class="badge badge-warning ml-2"><i class="fas fa-star"></i> HARI INI</span>
                                        <?php endif; ?>
                                        <?php if ($is_libur_massal): ?>
                                        <span class="badge badge-light ml-1"><i class="fas fa-calendar-times"></i> Libur Massal</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="d-flex align-items-center">
                                    <!-- Status Badges -->
                                    <span class="badge badge-secondary mr-1"><?= count($data_per_tanggal) ?> org</span>
                                    <?php if ($status_count['kerja'] > 0): ?>
                                    <span class="badge badge-success mr-1"><?= $status_count['kerja'] ?> kerja</span>
                                    <?php endif; ?>
                                    <?php if ($status_count['sakit'] + $status_count['izin'] > 0): ?>
                                    <span class="badge badge-warning mr-1"><?= $status_count['sakit'] + $status_count['izin'] ?> S/I</span>
                                    <?php endif; ?>
                                    <?php if ($status_count['alpha'] > 0): ?>
                                    <span class="badge badge-danger mr-1"><?= $status_count['alpha'] ?> alpha</span>
                                    <?php endif; ?>
                                    <?php if ($total_omset > 0): ?>
                                    <span class="badge badge-success ml-1">Rp <?= number_format($total_omset/1000000, 1) ?>jt</span>
                                    <?php endif; ?>
                                    
                                    <!-- Delete All Button -->
                                    <button type="button" 
                                            class="btn btn-danger btn-xs ml-2" 
                                            onclick="event.stopPropagation(); hapusSemuaKehadiran('<?= $tanggal ?>', '<?= $hari_nama ?>, <?= $tanggal_formatted ?>', <?= count($data_per_tanggal) ?>)"
                                            title="Hapus Semua">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Card Body - Collapsible -->
                        <div id="collapse-<?= $idx ?>" 
                             class="collapse <?= $isToday ? 'show' : '' ?>" 
                             aria-labelledby="heading-<?= $idx ?>">
                            <div class="card-body p-0">
                                <div class="table-responsive">
                                    <table class="table table-sm table-striped table-hover mb-0">
                                        <thead class="thead-light">
                                            <tr>
                                                <th width="3%">#</th>
                                                <th width="8%">NIK</th>
                                                <th width="18%">Nama</th>
                                                <th width="12%">Lapak</th>
                                                <th width="8%" class="text-center">Status</th>
                                                <th width="12%" class="text-right">Omset</th>
                                                <th width="8%" class="text-center">Porsi</th>
                                                <th width="10%" class="text-center">Jam</th>
                                                <th width="12%">Ket</th>
                                                <th width="11%" class="text-center">Aksi</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php $no = 1; foreach($data_per_tanggal as $row): ?>
                                            <tr class="<?= $row->status == 'libur_massal' ? 'table-info' : ($row->status == 'alpha' ? 'table-danger' : '') ?>">
                                                <td><?= $no++ ?></td>
                                                <td><small class="badge badge-secondary"><?= $row->nik ?? '-' ?></small></td>
                                                <td>
                                                    <a href="<?= base_url('kehadiran/detail/'.$row->karyawan_id.'?bulan='.$filter_bulan.'&tahun='.$filter_tahun) ?>" class="text-dark" title="Lihat Detail Kehadiran">
                                                        <strong><?= $row->nama_lengkap ?? '-' ?></strong>
                                                    </a>
                                                    <?php if (isset($row->nama_divisi) && $row->nama_divisi): ?>
                                                    <br><small class="text-muted"><?= $row->nama_divisi ?></small>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?php if (!empty($row->nama_lapak)): ?>
                                                    <span class="badge badge-primary"><?= $row->kode_lapak ?? '' ?></span>
                                                    <br><small><?= $row->nama_lapak ?></small>
                                                    <?php else: ?>
                                                    <span class="text-muted">-</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="text-center">
                                                    <span class="badge badge-<?= $status_class[$row->status] ?? 'secondary' ?>">
                                                        <?= $status_text[$row->status] ?? $row->status ?>
                                                    </span>
                                                </td>
                                                <td class="text-right">
                                                    <?php if ($row->status == 'kerja'): ?>
                                                    <strong>Rp <?= number_format($row->omset_harian ?? 0, 0, ',', '.') ?></strong>
                                                    <?php else: ?>
                                                    <span class="text-muted">-</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="text-center">
                                                    <?php if ($row->status == 'kerja' && isset($row->target_penjualan) && $row->target_penjualan > 0): ?>
                                                    <span class="badge badge-outline-success"><?= number_format($row->target_penjualan) ?></span>
                                                    <?php else: ?>
                                                    <span class="text-muted">-</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="text-center">
                                                    <?php if ($row->status == 'kerja' && isset($row->jam_masuk) && $row->jam_masuk): ?>
                                                    <small><?= date('H:i', strtotime($row->jam_masuk)) ?><?= isset($row->jam_keluar) && $row->jam_keluar ? '-'.date('H:i', strtotime($row->jam_keluar)) : '' ?></small>
                                                    <?php else: ?>
                                                    <span class="text-muted">-</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?php if (isset($row->keterangan) && $row->keterangan): ?>
                                                    <small class="text-muted" title="<?= htmlspecialchars($row->keterangan) ?>">
                                                        <?= strlen($row->keterangan) > 15 ? substr($row->keterangan, 0, 15).'...' : $row->keterangan ?>
                                                    </small>
                                                    <?php else: ?>
                                                    <span class="text-muted">-</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="text-center">
                                                    <div class="btn-group btn-group-sm">
                                                        <a href="<?= base_url('kehadiran/detail/'.$row->karyawan_id.'?bulan='.$filter_bulan.'&tahun='.$filter_tahun) ?>" class="btn btn-info btn-xs" title="Lihat Detail">
                                                            <i class="fas fa-eye"></i>
                                                        </a>
                                                        <a href="<?= base_url('kehadiran/edit/'.$row->id) ?>" class="btn btn-warning btn-xs" title="Edit">
                                                            <i class="fas fa-edit"></i>
                                                        </a>
                                                        <button type="button" class="btn btn-danger btn-xs" 
                                                                onclick="hapusKehadiran(<?= $row->id ?>, '<?= htmlspecialchars($row->nama_lengkap ?? '', ENT_QUOTES) ?>', '<?= date('d/m/Y', strtotime($row->tanggal)) ?>')"
                                                                title="Hapus">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </div>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                        <tfoot class="bg-light">
                                            <tr>
                                                <td colspan="5" class="text-right"><strong>Total:</strong></td>
                                                <td class="text-right"><strong class="text-success">Rp <?= number_format($total_omset, 0, ',', '.') ?></strong></td>
                                                <td class="text-center"><strong><?= number_format($total_porsi) ?></strong></td>
                                                <td colspan="3"></td>
                                            </tr>
                                        </tfoot>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <?php $idx++; endforeach; ?>
                </div>
                
                <?php else: ?>
                <!-- Empty State -->
                <div class="text-center py-5">
                    <i class="fas fa-inbox fa-4x text-muted mb-3"></i>
                    <h5 class="text-muted">Tidak Ada Data Kehadiran</h5>
                    <p class="text-muted">Belum ada data kehadiran untuk periode yang dipilih</p>
                    <a href="<?= base_url('kehadiran/add') ?>" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Tambah Kehadiran
                    </a>
                    <a href="<?= base_url('kehadiran/add_bulk') ?>" class="btn btn-success">
                        <i class="fas fa-users"></i> Input Massal
                    </a>
                </div>
                <?php endif; ?>
            </div>
            
            <?php if (!empty($kehadiran)): ?>
            <div class="card-footer py-2">
                <div class="row">
                    <div class="col-md-6">
                        <small class="text-muted">
                            Total: <strong><?= count($kehadiran) ?></strong> data | 
                            <strong><?= count($grouped_data) ?></strong> hari
                        </small>
                    </div>
                    <div class="col-md-6 text-right">
                        <?php 
                        $export_params = 'bulan='.$filter_bulan.'&tahun='.$filter_tahun;
                        if(isset($filter_lapak_id) && $filter_lapak_id) $export_params .= '&lapak_id='.$filter_lapak_id;
                        ?>
                        <a href="<?= base_url('kehadiran/export_excel?'.$export_params) ?>" class="btn btn-success btn-sm">
                            <i class="fas fa-file-excel"></i> Excel
                        </a>
                        <a href="<?= base_url('kehadiran/print_rekap?'.$export_params) ?>" class="btn btn-primary btn-sm" target="_blank">
                            <i class="fas fa-print"></i> Print
                        </a>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>

    </div>
</section>

<!-- Floating Action Button - Jump to Today -->
<?php if (!empty($kehadiran) && isset($grouped_data) && array_key_exists($today, $grouped_data)): ?>
<button type="button" class="btn btn-primary btn-lg rounded-circle shadow btn-floating-today" 
        onclick="navigateToDate('date-<?= $today ?>')"
        title="Ke Hari Ini">
    <i class="fas fa-calendar-day"></i>
</button>
<?php endif; ?>

<!-- External CSS -->
<link rel="stylesheet" href="<?= base_url('assets/css/custom/kehadiran/index.css'); ?>">

<!-- External JS -->
<script src="<?= base_url('assets/js/custom/kehadiran/index.js'); ?>"></script>

<!-- Initialize Script -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Initialize Kehadiran Index
    initKehadiranIndex({
        baseUrl: '<?= base_url() ?>',
        todayDate: '<?= $today ?>',
        serverDate: '<?= date('Y-m-d H:i:s') ?>',
        autoScrollToToday: <?= ($filter_bulan == date('m') && $filter_tahun == date('Y') && !empty($kehadiran) && isset($grouped_data) && array_key_exists($today, $grouped_data)) ? 'true' : 'false' ?>
    });
});
</script>