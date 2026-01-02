<!-- 
/**
 * View: Edit Pinjaman Karyawan
 * File: application/views/pinjaman/edit.php
 * 
 * @version 2.0 - External CSS & JS
 * @update  26 Desember 2025
 * 
 * Data dari Controller:
 * - $pinjaman    : object - Data pinjaman yang akan diedit
 * - $bulan_list  : array - List bulan
 * - $tahun_list  : array - List tahun
 */
-->

<!-- External CSS -->
<link rel="stylesheet" href="<?= base_url('assets/css/custom/pinjaman/edit.css') ?>">

<!-- Main content -->
<section class="content">
    <div class="container-fluid">
        
        <div class="row">
            <!-- Form Edit -->
            <div class="col-md-8">
                <div class="card card-warning">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-edit mr-1"></i> Edit Pinjaman: <?= htmlspecialchars($pinjaman->kode_pinjaman) ?>
                        </h3>
                    </div>
                    <form action="<?= base_url('pinjaman/update/' . $pinjaman->id) ?>" method="post" id="form-edit">
                        <!-- CSRF Token -->
                        <input type="hidden" name="<?= $this->security->get_csrf_token_name() ?>" value="<?= $this->security->get_csrf_hash() ?>">
                        
                        <div class="card-body">
                            
                            <!-- Info Karyawan (Read Only) -->
                            <div class="alert alert-info">
                                <div class="row">
                                    <div class="col-md-6">
                                        <strong>Karyawan:</strong> <?= htmlspecialchars($pinjaman->nama_karyawan) ?><br>
                                        <strong>NIK:</strong> <?= htmlspecialchars($pinjaman->nik) ?>
                                    </div>
                                    <div class="col-md-6">
                                        <strong>Divisi:</strong> <?= htmlspecialchars($pinjaman->nama_divisi ?: '-') ?><br>
                                        <strong>Lapak:</strong> <?= htmlspecialchars($pinjaman->nama_lapak ?: '-') ?>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Tanggal Pinjam -->
                            <div class="form-group">
                                <label for="tanggal_pinjam">Tanggal Pinjam <span class="text-danger">*</span></label>
                                <input type="date" name="tanggal_pinjam" id="tanggal_pinjam" class="form-control" 
                                       value="<?= htmlspecialchars($pinjaman->tanggal_pinjam) ?>" required>
                                <small class="text-muted">Tanggal pencairan pinjaman</small>
                            </div>
                            
                            <!-- Jumlah Pinjaman -->
                            <div class="form-group">
                                <label for="jumlah_pinjaman">Jumlah Pinjaman <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <div class="input-group-prepend">
                                        <span class="input-group-text">Rp</span>
                                    </div>
                                    <input type="text" name="jumlah_pinjaman" id="jumlah_pinjaman" class="form-control" 
                                           inputmode="numeric" value="<?= number_format($pinjaman->jumlah_pinjaman, 0, ',', '.') ?>" required>
                                </div>
                                <small class="text-muted">Masukkan nominal tanpa titik/koma (akan diformat otomatis)</small>
                            </div>
                            
                            <!-- Keperluan -->
                            <div class="form-group">
                                <label for="keperluan">Keperluan</label>
                                <input type="text" name="keperluan" id="keperluan" class="form-control" 
                                       value="<?= htmlspecialchars($pinjaman->keperluan ?? '') ?>"
                                       placeholder="Contoh: Biaya pendidikan, renovasi rumah, dll">
                            </div>
                            
                            <hr>
                            
                            <!-- Jumlah Cicilan -->
                            <div class="row">
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="jumlah_cicilan">Cicil Berapa Bulan <span class="text-danger">*</span></label>
                                        <select name="jumlah_cicilan" id="jumlah_cicilan" class="form-control" required>
                                            <?php for($i = 1; $i <= 24; $i++): ?>
                                            <option value="<?= $i ?>" <?= $pinjaman->jumlah_cicilan == $i ? 'selected' : '' ?>><?= $i ?> bulan</option>
                                            <?php endfor; ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="bulan_mulai_potong">Mulai Potong Bulan <span class="text-danger">*</span></label>
                                        <select name="bulan_mulai_potong" id="bulan_mulai_potong" class="form-control" required>
                                            <?php foreach($bulan_list as $key => $nama): ?>
                                            <option value="<?= $key ?>" <?= $pinjaman->bulan_mulai_potong == $key ? 'selected' : '' ?>><?= htmlspecialchars($nama) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="tahun_mulai_potong">Tahun <span class="text-danger">*</span></label>
                                        <select name="tahun_mulai_potong" id="tahun_mulai_potong" class="form-control" required>
                                            <?php foreach($tahun_list as $t): ?>
                                            <option value="<?= $t ?>" <?= $pinjaman->tahun_mulai_potong == $t ? 'selected' : '' ?>><?= $t ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Info Cicilan -->
                            <div class="alert alert-success" id="info-cicilan">
                                <div class="row align-items-center">
                                    <div class="col-md-6">
                                        <i class="fas fa-calculator mr-1"></i>
                                        <strong>Cicilan per Bulan:</strong>
                                        <span id="cicilan-per-bulan" class="h5 ml-2">Rp <?= number_format($pinjaman->cicilan_per_bulan, 0, ',', '.') ?></span>
                                    </div>
                                    <div class="col-md-6 text-right">
                                        <button type="button" class="btn btn-sm btn-outline-success" id="btn-preview">
                                            <i class="fas fa-eye mr-1"></i> Lihat Preview Cicilan
                                        </button>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Preview Cicilan (hidden by default) -->
                            <div id="preview-cicilan" class="card card-outline card-success" style="display: none;">
                                <div class="card-header py-2">
                                    <h6 class="mb-0"><i class="fas fa-list-ol mr-1"></i> Preview Jadwal Cicilan</h6>
                                </div>
                                <div class="card-body p-0">
                                    <div class="table-responsive" style="max-height: 300px; overflow-y: auto;">
                                        <table class="table table-sm table-striped mb-0">
                                            <thead class="thead-light">
                                                <tr>
                                                    <th class="text-center" style="width: 60px;">Ke-</th>
                                                    <th>Bulan</th>
                                                    <th class="text-right">Jumlah</th>
                                                </tr>
                                            </thead>
                                            <tbody id="preview-tbody">
                                                <!-- Diisi via JavaScript -->
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Warning -->
                            <div class="alert alert-warning">
                                <i class="fas fa-exclamation-triangle mr-1"></i>
                                <strong>Perhatian!</strong> Jika jumlah pinjaman, cicilan, atau periode potong diubah, 
                                sistem akan menghapus cicilan lama dan generate ulang cicilan baru.
                            </div>
                            
                        </div>
                        <div class="card-footer">
                            <button type="submit" class="btn btn-warning" id="btn-submit">
                                <i class="fas fa-save mr-1"></i> Update Pinjaman
                            </button>
                            <a href="<?= base_url('pinjaman/detail/' . $pinjaman->id) ?>" class="btn btn-secondary">
                                <i class="fas fa-arrow-left mr-1"></i> Kembali
                            </a>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- Sidebar Info -->
            <div class="col-md-4">
                <!-- Data Sebelumnya -->
                <div class="card card-outline card-secondary">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-info-circle mr-1"></i> Data Sebelumnya</h3>
                    </div>
                    <div class="card-body">
                        <?php 
                        $bulan_nama = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
                        ?>
                        <table class="table table-sm table-borderless">
                            <tr>
                                <td class="text-muted">Kode</td>
                                <td><strong><?= htmlspecialchars($pinjaman->kode_pinjaman) ?></strong></td>
                            </tr>
                            <tr>
                                <td class="text-muted">Tanggal</td>
                                <td><?= date('d/m/Y', strtotime($pinjaman->tanggal_pinjam)) ?></td>
                            </tr>
                            <tr>
                                <td class="text-muted">Jumlah</td>
                                <td><strong>Rp <?= number_format($pinjaman->jumlah_pinjaman, 0, ',', '.') ?></strong></td>
                            </tr>
                            <tr>
                                <td class="text-muted">Cicilan</td>
                                <td><?= $pinjaman->jumlah_cicilan ?> bulan</td>
                            </tr>
                            <tr>
                                <td class="text-muted">Per Bulan</td>
                                <td>Rp <?= number_format($pinjaman->cicilan_per_bulan, 0, ',', '.') ?></td>
                            </tr>
                            <tr>
                                <td class="text-muted">Mulai</td>
                                <td><?= $bulan_nama[$pinjaman->bulan_mulai_potong] ?> <?= $pinjaman->tahun_mulai_potong ?></td>
                            </tr>
                            <?php if (!empty($pinjaman->keperluan)): ?>
                            <tr>
                                <td class="text-muted">Keperluan</td>
                                <td><?= htmlspecialchars($pinjaman->keperluan) ?></td>
                            </tr>
                            <?php endif; ?>
                        </table>
                    </div>
                </div>
                
                <!-- Status Pinjaman -->
                <div class="card card-outline card-info">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-chart-pie mr-1"></i> Status Pembayaran</h3>
                    </div>
                    <div class="card-body">
                        <?php 
                        $progress = ($pinjaman->jumlah_cicilan > 0) 
                            ? round(($pinjaman->cicilan_terbayar / $pinjaman->jumlah_cicilan) * 100) 
                            : 0;
                        ?>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Progress</span>
                            <strong><?= $pinjaman->cicilan_terbayar ?>/<?= $pinjaman->jumlah_cicilan ?> cicilan</strong>
                        </div>
                        <div class="progress mb-3" style="height: 20px;">
                            <div class="progress-bar bg-success" role="progressbar" 
                                 style="width: <?= $progress ?>%;" 
                                 aria-valuenow="<?= $progress ?>" aria-valuemin="0" aria-valuemax="100">
                                <?= $progress ?>%
                            </div>
                        </div>
                        
                        <table class="table table-sm table-borderless mb-0">
                            <tr>
                                <td class="text-muted">Terbayar</td>
                                <td class="text-right text-success">
                                    <strong>Rp <?= number_format($pinjaman->total_terbayar ?? 0, 0, ',', '.') ?></strong>
                                </td>
                            </tr>
                            <tr>
                                <td class="text-muted">Sisa</td>
                                <td class="text-right text-danger">
                                    <strong>Rp <?= number_format($pinjaman->sisa_pinjaman ?? 0, 0, ',', '.') ?></strong>
                                </td>
                            </tr>
                        </table>
                    </div>
                </div>
                
                <!-- Tips -->
                <div class="alert alert-info">
                    <h6><i class="fas fa-lightbulb mr-1"></i> Tips</h6>
                    <ul class="mb-0 pl-3">
                        <li>Pinjaman hanya bisa diedit jika <strong>belum ada pembayaran</strong></li>
                        <li>Perubahan akan otomatis menghitung ulang cicilan</li>
                        <li>Karyawan tidak bisa diubah</li>
                    </ul>
                </div>
            </div>
        </div>
        
    </div>
</section>

<!-- External JavaScript -->
<script src="<?= base_url('assets/js/custom/pinjaman/edit.js') ?>"></script>