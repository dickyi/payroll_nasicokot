<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<!-- ============================================
     FILE: application/views/lapak/add.php
     VERSION: 2.2 - External CSS & JS
     ============================================ -->

<!-- External CSS -->
<link rel="stylesheet" href="<?= base_url('assets/css/custom/lapak/add.css') ?>">

<?php
// Default values - FIXED: Match database enum values
if (!isset($kode_lapak_baru)) $kode_lapak_baru = 'LPK001';

// Jenis lokasi sesuai database enum
if (!isset($jenis_lokasi_list) || !is_array($jenis_lokasi_list)) {
    $jenis_lokasi_list = [
        'pasar' => 'Pasar', 'perumahan' => 'Perumahan', 'pinggir_jalan' => 'Pinggir Jalan',
        'mall' => 'Mall', 'kampus' => 'Kampus', 'perkantoran' => 'Perkantoran', 'lainnya' => 'Lainnya'
    ];
}

// Status kepemilikan sesuai database enum
if (!isset($status_kepemilikan_list) || !is_array($status_kepemilikan_list)) {
    $status_kepemilikan_list = ['milik_sendiri' => 'Milik Sendiri', 'sewa' => 'Sewa', 'titipan' => 'Titipan'];
}

// Metode pembulatan sesuai database enum
if (!isset($metode_pembulatan_list) || !is_array($metode_pembulatan_list)) {
    $metode_pembulatan_list = [
        'none' => 'Tidak Dibulatkan (Nilai Asli)', 'round_5000' => 'Bulatkan ke Rp 5.000 Terdekat',
        'round_10000' => 'Bulatkan ke Rp 10.000 Terdekat', 'ceil_5000' => 'Bulatkan KEATAS ke Rp 5.000',
        'ceil_10000' => 'Bulatkan KEATAS ke Rp 10.000', 'manual' => 'Input Manual'
    ];
}
?>

<!-- Main content -->
<section class="content">
    <div class="container-fluid">

        <!-- Alert Messages -->
        <?php if ($this->session->flashdata('error')): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            <i class="fas fa-exclamation-circle mr-2"></i><?= $this->session->flashdata('error') ?>
        </div>
        <?php endif; ?>

        <?php if ($this->session->flashdata('warning')): ?>
        <div class="alert alert-warning alert-dismissible fade show">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            <i class="fas fa-exclamation-triangle mr-2"></i><?= $this->session->flashdata('warning') ?>
        </div>
        <?php endif; ?>

        <form action="<?= base_url('lapak/add') ?>" method="post" enctype="multipart/form-data" id="formLapak">
            <input type="hidden" name="<?= $this->security->get_csrf_token_name() ?>" value="<?= $this->security->get_csrf_hash() ?>">

            <div class="row">
                <!-- Kolom Kiri -->
                <div class="col-md-8">
                    
                    <!-- Card Data Lapak -->
                    <div class="card card-primary card-outline">
                        <div class="card-header"><h3 class="card-title"><i class="fas fa-store mr-2"></i>Data Lapak</h3></div>
                        <div class="card-body">
                            
                            <?php if (validation_errors()): ?>
                            <div class="alert alert-danger alert-dismissible fade show">
                                <button type="button" class="close" data-dismiss="alert">&times;</button>
                                <h6><i class="fas fa-exclamation-triangle mr-1"></i>Terjadi Kesalahan:</h6>
                                <?= validation_errors('<small class="d-block">• ', '</small>') ?>
                            </div>
                            <?php endif; ?>

                            <div class="row">
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="kode_lapak">Kode Lapak <span class="text-danger">*</span></label>
                                        <input type="text" name="kode_lapak" id="kode_lapak" class="form-control <?= form_error('kode_lapak') ? 'is-invalid' : '' ?>" value="<?= set_value('kode_lapak', $kode_lapak_baru) ?>" required maxlength="20" style="text-transform: uppercase;" placeholder="Contoh: LPK001">
                                        <small class="text-muted"><i class="fas fa-info-circle mr-1"></i>Kode otomatis: <?= $kode_lapak_baru ?></small>
                                        <?php if (form_error('kode_lapak')): ?><div class="invalid-feedback"><?= form_error('kode_lapak') ?></div><?php endif; ?>
                                    </div>
                                </div>
                                <div class="col-md-8">
                                    <div class="form-group">
                                        <label for="nama_lapak">Nama Lapak <span class="text-danger">*</span></label>
                                        <input type="text" name="nama_lapak" id="nama_lapak" class="form-control <?= form_error('nama_lapak') ? 'is-invalid' : '' ?>" value="<?= set_value('nama_lapak') ?>" required maxlength="100" placeholder="Contoh: Lapak Pasar Wonokromo">
                                        <?php if (form_error('nama_lapak')): ?><div class="invalid-feedback"><?= form_error('nama_lapak') ?></div><?php endif; ?>
                                    </div>
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="alamat">Alamat Lengkap <span class="text-danger">*</span></label>
                                <textarea name="alamat" id="alamat" class="form-control <?= form_error('alamat') ? 'is-invalid' : '' ?>" rows="3" required placeholder="Alamat lengkap lokasi lapak..."><?= set_value('alamat') ?></textarea>
                                <?php if (form_error('alamat')): ?><div class="invalid-feedback"><?= form_error('alamat') ?></div><?php endif; ?>
                            </div>

                            <div class="row">
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="kelurahan">Kelurahan</label>
                                        <input type="text" name="kelurahan" id="kelurahan" class="form-control" value="<?= set_value('kelurahan') ?>" maxlength="100" placeholder="Nama kelurahan">
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="kecamatan">Kecamatan</label>
                                        <input type="text" name="kecamatan" id="kecamatan" class="form-control" value="<?= set_value('kecamatan') ?>" maxlength="100" placeholder="Nama kecamatan">
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="kota">Kota</label>
                                        <input type="text" name="kota" id="kota" class="form-control" value="<?= set_value('kota', 'Surabaya') ?>" maxlength="100" placeholder="Nama kota">
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="jenis_lokasi">Jenis Lokasi <span class="text-danger">*</span></label>
                                        <select name="jenis_lokasi" id="jenis_lokasi" class="form-control select2 <?= form_error('jenis_lokasi') ? 'is-invalid' : '' ?>" required style="width: 100%;">
                                            <option value="">-- Pilih Jenis Lokasi --</option>
                                            <?php foreach ($jenis_lokasi_list as $key => $value): ?>
                                            <option value="<?= $key ?>" <?= set_select('jenis_lokasi', $key) ?>><?= $value ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <?php if (form_error('jenis_lokasi')): ?><div class="invalid-feedback d-block"><?= form_error('jenis_lokasi') ?></div><?php endif; ?>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="status_kepemilikan">Status Kepemilikan <span class="text-danger">*</span></label>
                                        <select name="status_kepemilikan" id="status_kepemilikan" class="form-control <?= form_error('status_kepemilikan') ? 'is-invalid' : '' ?>" required>
                                            <option value="">-- Pilih Status --</option>
                                            <?php foreach ($status_kepemilikan_list as $key => $value): ?>
                                            <option value="<?= $key ?>" <?= set_select('status_kepemilikan', $key, $key == 'sewa') ?>><?= $value ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <?php if (form_error('status_kepemilikan')): ?><div class="invalid-feedback"><?= form_error('status_kepemilikan') ?></div><?php endif; ?>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="biaya_sewa_bulanan">Biaya Sewa Bulanan</label>
                                        <div class="input-group">
                                            <div class="input-group-prepend"><span class="input-group-text">Rp</span></div>
                                            <input type="text" name="biaya_sewa_bulanan" id="biaya_sewa_bulanan" class="form-control currency-input" value="<?= set_value('biaya_sewa_bulanan', '0') ?>" placeholder="0">
                                        </div>
                                        <small class="text-muted">Kosongkan jika milik sendiri/titipan</small>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="kapasitas_jualan">Kapasitas Jualan</label>
                                        <div class="input-group">
                                            <input type="number" name="kapasitas_jualan" id="kapasitas_jualan" class="form-control" value="<?= set_value('kapasitas_jualan', '100') ?>" min="0" placeholder="100">
                                            <div class="input-group-append"><span class="input-group-text">porsi/hari</span></div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="jarak_dari_gudang_km">Jarak dari Gudang</label>
                                        <div class="input-group">
                                            <input type="number" name="jarak_dari_gudang_km" id="jarak_dari_gudang_km" class="form-control" value="<?= set_value('jarak_dari_gudang_km', '0') ?>" min="0" step="0.01" placeholder="0">
                                            <div class="input-group-append"><span class="input-group-text">km</span></div>
                                        </div>
                                        <small class="text-muted">Jarak dari rumah produksi</small>
                                    </div>
                                </div>
                            </div>

                        </div>
                    </div>

                    <!-- Card BBM / Bensin -->
                    <div class="card card-success card-outline">
                        <div class="card-header">
                            <h3 class="card-title"><i class="fas fa-gas-pump mr-2"></i>Data BBM / Bensin</h3>
                            <div class="card-tools"><span class="badge badge-info"><i class="fas fa-calculator mr-1"></i>Otomatis dihitung</span></div>
                        </div>
                        <div class="card-body">
                            
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle mr-2"></i><strong>Rumus Perhitungan BBM:</strong><br>
                                <small>1. Total KM = KM Akhir - KM Awal<br>2. BBM/Hari (Liter) = Total KM ÷ KM per Liter<br>3. BBM/Hari (Rp) = BBM/Hari × Harga Bensin<br>4. BBM/Bulan (Rp) = BBM/Hari × 30 hari</small>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label for="km_awal">KM Awal</label>
                                        <div class="input-group">
                                            <input type="number" name="km_awal" id="km_awal" class="form-control bbm-input" value="<?= set_value('km_awal', '0') ?>" min="0" step="0.1" placeholder="0">
                                            <div class="input-group-append"><span class="input-group-text">km</span></div>
                                        </div>
                                        <small class="text-muted">Odometer awal bulan</small>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label for="km_akhir">KM Akhir</label>
                                        <div class="input-group">
                                            <input type="number" name="km_akhir" id="km_akhir" class="form-control bbm-input" value="<?= set_value('km_akhir', '0') ?>" min="0" step="0.1" placeholder="0">
                                            <div class="input-group-append"><span class="input-group-text">km</span></div>
                                        </div>
                                        <small class="text-muted">Odometer akhir bulan</small>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label for="km_per_liter">Efisiensi (KM/Liter)</label>
                                        <div class="input-group">
                                            <input type="number" name="km_per_liter" id="km_per_liter" class="form-control bbm-input" value="<?= set_value('km_per_liter', '45') ?>" min="1" max="100" step="0.01" placeholder="45">
                                            <div class="input-group-append"><span class="input-group-text">km/L</span></div>
                                        </div>
                                        <small class="text-muted">Default: 45 km/L</small>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label for="harga_bensin_per_liter">Harga Bensin/Liter</label>
                                        <div class="input-group">
                                            <div class="input-group-prepend"><span class="input-group-text">Rp</span></div>
                                            <input type="number" name="harga_bensin_per_liter" id="harga_bensin_per_liter" class="form-control bbm-input" value="<?= set_value('harga_bensin_per_liter', '10000') ?>" min="0" step="100" placeholder="10000">
                                        </div>
                                        <small class="text-muted">Default: Rp 10.000</small>
                                    </div>
                                </div>
                            </div>

                            <!-- Preview Perhitungan BBM -->
                            <div class="row mt-3">
                                <div class="col-12">
                                    <div class="card bg-light">
                                        <div class="card-body py-3">
                                            <div class="row text-center">
                                                <div class="col-md-3"><small class="text-muted d-block">Total KM</small><h5 class="mb-0" id="preview_total_km">0 <small>km</small></h5></div>
                                                <div class="col-md-3"><small class="text-muted d-block">BBM Keluar/Hari</small><h5 class="mb-0" id="preview_bbm_keluar">0.000 <small>liter</small></h5></div>
                                                <div class="col-md-3"><small class="text-muted d-block">BBM/Hari</small><h5 class="mb-0 text-info" id="preview_bbm_harian">Rp 0</h5></div>
                                                <div class="col-md-3"><small class="text-muted d-block">BBM/Bulan (Asli)</small><h4 class="mb-0 text-primary font-weight-bold" id="preview_bbm_bulanan">Rp 0</h4></div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                        </div>
                    </div>

                    <!-- Card Pembulatan Uang Bensin -->
                    <div class="card card-warning card-outline">
                        <div class="card-header">
                            <h3 class="card-title"><i class="fas fa-file-invoice-dollar mr-2"></i>Pembulatan untuk Slip Gaji</h3>
                            <div class="card-tools"><span class="badge badge-warning"><i class="fas fa-magic mr-1"></i>Nilai Cantik</span></div>
                        </div>
                        <div class="card-body">
                            
                            <div class="alert alert-warning">
                                <i class="fas fa-lightbulb mr-2"></i><strong>Tujuan:</strong> Membulatkan nilai uang bensin agar tampil "cantik" di slip gaji.
                                <br><small>Contoh: Rp 76.000 → Rp 80.000 atau Rp 10.200 → Rp 15.000</small>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="metode_pembulatan">Metode Pembulatan</label>
                                        <select name="metode_pembulatan" id="metode_pembulatan" class="form-control">
                                            <?php foreach ($metode_pembulatan_list as $key => $value): ?>
                                            <option value="<?= $key ?>" <?= set_select('metode_pembulatan', $key, $key == 'ceil_5000') ?> data-description="<?= $value ?>"><?= $value ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <small class="text-muted" id="metode_description"><i class="fas fa-arrow-up mr-1"></i>Nilai akan dibulatkan keatas ke kelipatan Rp 5.000</small>
                                    </div>
                                </div>
                                <div class="col-md-6" id="manual_input_group" style="display: none;">
                                    <div class="form-group">
                                        <label for="uang_bensin_manual">Nilai Manual untuk Slip</label>
                                        <div class="input-group">
                                            <div class="input-group-prepend"><span class="input-group-text">Rp</span></div>
                                            <input type="number" name="uang_bensin_manual" id="uang_bensin_manual" class="form-control" value="<?= set_value('uang_bensin_manual', '') ?>" min="0" step="1000" placeholder="Masukkan nilai manual">
                                        </div>
                                        <small class="text-muted">Owner bisa set nilai sesuai keinginan</small>
                                    </div>
                                </div>
                            </div>

                            <!-- Preview Hasil Pembulatan -->
                            <div class="row mt-3">
                                <div class="col-12">
                                    <div class="card border-success">
                                        <div class="card-header bg-success text-white py-2"><i class="fas fa-receipt mr-2"></i>Preview Nilai Slip Gaji</div>
                                        <div class="card-body py-3">
                                            <div class="row text-center align-items-center">
                                                <div class="col-md-4"><small class="text-muted d-block">Nilai Asli (Real)</small><h5 class="mb-0 text-primary" id="preview_bensin_asli">Rp 0</h5></div>
                                                <div class="col-md-1"><i class="fas fa-arrow-right fa-2x text-muted"></i></div>
                                                <div class="col-md-4"><small class="text-muted d-block">Nilai Slip (Dibulatkan)</small><h4 class="mb-0 text-success font-weight-bold" id="preview_bensin_slip">Rp 0</h4></div>
                                                <div class="col-md-3"><small class="text-muted d-block">Selisih</small><h5 class="mb-0" id="preview_selisih"><span class="badge badge-secondary">Rp 0</span></h5></div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Tabel Contoh Pembulatan -->
                            <div class="row mt-3">
                                <div class="col-12">
                                    <button type="button" class="btn btn-sm btn-outline-secondary" data-toggle="collapse" data-target="#contohPembulatan"><i class="fas fa-table mr-1"></i>Lihat Contoh Pembulatan</button>
                                    <div class="collapse mt-2" id="contohPembulatan">
                                        <div class="table-responsive">
                                            <table class="table table-sm table-bordered">
                                                <thead class="thead-light">
                                                    <tr><th>Nilai Asli</th><th>Ke 5rb Terdekat</th><th>Ke 10rb Terdekat</th><th class="bg-warning">Keatas 5rb</th><th>Keatas 10rb</th></tr>
                                                </thead>
                                                <tbody>
                                                    <tr><td>Rp 76.000</td><td>Rp 75.000</td><td>Rp 80.000</td><td class="bg-light text-success font-weight-bold">Rp 80.000</td><td>Rp 80.000</td></tr>
                                                    <tr><td>Rp 10.200</td><td>Rp 10.000</td><td>Rp 10.000</td><td class="bg-light text-success font-weight-bold">Rp 15.000</td><td>Rp 20.000</td></tr>
                                                    <tr><td>Rp 126.667</td><td>Rp 125.000</td><td>Rp 130.000</td><td class="bg-light text-success font-weight-bold">Rp 130.000</td><td>Rp 130.000</td></tr>
                                                    <tr><td>Rp 53.333</td><td>Rp 55.000</td><td>Rp 50.000</td><td class="bg-light text-success font-weight-bold">Rp 55.000</td><td>Rp 60.000</td></tr>
                                                </tbody>
                                            </table>
                                            <small class="text-muted"><i class="fas fa-star text-warning mr-1"></i><strong>Rekomendasi:</strong> "Bulatkan KEATAS ke Rp 5.000" paling sering digunakan karena menguntungkan karyawan tanpa selisih terlalu besar.</small>
                                        </div>
                                    </div>
                                </div>
                            </div>

                        </div>
                    </div>

                    <!-- Card Jam Operasional & Lokasi GPS -->
                    <div class="card card-info card-outline">
                        <div class="card-header"><h3 class="card-title"><i class="fas fa-clock mr-2"></i>Jam Operasional & Lokasi</h3></div>
                        <div class="card-body">
                            
                            <div class="row">
                                <div class="col-md-12">
                                    <div class="form-group">
                                        <label for="hari_operasional">Hari Operasional</label>
                                        <input type="text" name="hari_operasional" id="hari_operasional" class="form-control" value="<?= set_value('hari_operasional', 'Senin-Sabtu') ?>" maxlength="100" placeholder="Contoh: Senin-Sabtu">
                                        <small class="text-muted">Contoh: Senin-Jumat, Senin-Minggu, Setiap Hari</small>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="jam_buka">Jam Buka</label>
                                        <div class="input-group">
                                            <div class="input-group-prepend"><span class="input-group-text"><i class="fas fa-door-open"></i></span></div>
                                            <input type="time" name="jam_buka" id="jam_buka" class="form-control" value="<?= set_value('jam_buka', '06:00') ?>">
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="jam_tutup">Jam Tutup</label>
                                        <div class="input-group">
                                            <div class="input-group-prepend"><span class="input-group-text"><i class="fas fa-door-closed"></i></span></div>
                                            <input type="time" name="jam_tutup" id="jam_tutup" class="form-control" value="<?= set_value('jam_tutup', '14:00') ?>">
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <hr>
                            
                            <div class="row">
                                <div class="col-md-5">
                                    <div class="form-group">
                                        <label for="koordinat_lat">Latitude</label>
                                        <input type="text" name="koordinat_lat" id="koordinat_lat" class="form-control" value="<?= set_value('koordinat_lat') ?>" placeholder="Contoh: -7.2756195">
                                    </div>
                                </div>
                                <div class="col-md-5">
                                    <div class="form-group">
                                        <label for="koordinat_lng">Longitude</label>
                                        <input type="text" name="koordinat_lng" id="koordinat_lng" class="form-control" value="<?= set_value('koordinat_lng') ?>" placeholder="Contoh: 112.7378266">
                                    </div>
                                </div>
                                <div class="col-md-2">
                                    <div class="form-group">
                                        <label>&nbsp;</label>
                                        <button type="button" class="btn btn-outline-info btn-block" onclick="getLocation()"><i class="fas fa-map-marker-alt"></i><span class="d-none d-lg-inline ml-1">GPS</span></button>
                                    </div>
                                </div>
                            </div>

                            <div id="mapPreview" class="mb-3" style="display: none;">
                                <div class="alert alert-info"><i class="fas fa-map mr-2"></i><a href="#" id="mapLink" target="_blank">Lihat lokasi di Google Maps <i class="fas fa-external-link-alt ml-1"></i></a></div>
                            </div>

                            <small class="text-muted"><i class="fas fa-info-circle mr-1"></i>Koordinat GPS digunakan untuk tracking lokasi lapak di peta. Klik tombol GPS untuk mengambil lokasi saat ini.</small>

                        </div>
                    </div>

                </div>

                <!-- Kolom Kanan -->
                <div class="col-md-4">
                    
                    <!-- Card Status -->
                    <div class="card card-success card-outline">
                        <div class="card-header"><h3 class="card-title"><i class="fas fa-toggle-on mr-2"></i>Status</h3></div>
                        <div class="card-body">
                            <div class="form-group mb-0">
                                <label>Status Lapak</label>
                                <div class="custom-control custom-radio">
                                    <input type="radio" id="is_active_1" name="is_active" value="1" class="custom-control-input" <?= set_radio('is_active', '1', true) ?>>
                                    <label class="custom-control-label" for="is_active_1"><span class="badge badge-success"><i class="fas fa-check-circle mr-1"></i>Aktif</span><small class="text-muted d-block">Lapak beroperasi normal</small></label>
                                </div>
                                <div class="custom-control custom-radio mt-2">
                                    <input type="radio" id="is_active_0" name="is_active" value="0" class="custom-control-input" <?= set_radio('is_active', '0') ?>>
                                    <label class="custom-control-label" for="is_active_0"><span class="badge badge-danger"><i class="fas fa-times-circle mr-1"></i>Non-Aktif</span><small class="text-muted d-block">Lapak tidak beroperasi</small></label>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Card Foto -->
                    <div class="card card-secondary card-outline">
                        <div class="card-header"><h3 class="card-title"><i class="fas fa-camera mr-2"></i>Foto Lapak</h3></div>
                        <div class="card-body">
                            <div class="form-group mb-0">
                                <div id="imagePreviewArea" class="text-center mb-3">
                                    <img id="previewImg" src="<?= base_url('assets/img/default-avatar.svg') ?>" alt="Preview" class="img-thumbnail" style="max-width: 100%; max-height: 200px; object-fit: cover;">
                                </div>
                                <div class="custom-file">
                                    <input type="file" name="foto_lapak" id="foto_lapak" class="custom-file-input" accept="image/jpeg,image/jpg,image/png" onchange="previewImage(this)">
                                    <label class="custom-file-label" for="foto_lapak" data-browse="Pilih">Pilih foto...</label>
                                </div>
                                <small class="text-muted d-block mt-2"><i class="fas fa-info-circle mr-1"></i>Format: JPG, JPEG, PNG. Maks 2MB</small>
                                <button type="button" id="btnRemoveFoto" class="btn btn-sm btn-outline-danger mt-2" style="display: none;" onclick="removeImage()"><i class="fas fa-times mr-1"></i>Hapus Foto</button>
                            </div>
                        </div>
                    </div>

                    <!-- Card Catatan -->
                    <div class="card card-secondary card-outline">
                        <div class="card-header"><h3 class="card-title"><i class="fas fa-sticky-note mr-2"></i>Catatan</h3></div>
                        <div class="card-body">
                            <div class="form-group mb-0">
                                <textarea name="catatan" id="catatan" class="form-control" rows="4" placeholder="Catatan tambahan tentang lapak ini..."><?= set_value('catatan') ?></textarea>
                                <small class="text-muted">Opsional</small>
                            </div>
                        </div>
                    </div>

                    <!-- Card Ringkasan Uang Bensin -->
                    <div class="card card-primary">
                        <div class="card-header"><h3 class="card-title"><i class="fas fa-receipt mr-2"></i>Ringkasan Uang Bensin</h3></div>
                        <div class="card-body p-0">
                            <table class="table table-sm mb-0">
                                <tr><td><i class="fas fa-road mr-1 text-info"></i> Total KM</td><td class="text-right font-weight-bold" id="summary_total_km">0 km</td></tr>
                                <tr><td><i class="fas fa-calculator mr-1 text-primary"></i> Nilai Asli</td><td class="text-right text-primary" id="summary_nilai_asli">Rp 0</td></tr>
                                <tr><td><i class="fas fa-magic mr-1 text-warning"></i> Metode</td><td class="text-right" id="summary_metode"><span class="badge badge-warning">Keatas 5rb</span></td></tr>
                                <tr class="bg-success text-white"><td><i class="fas fa-file-invoice-dollar mr-1"></i> <strong>Nilai Slip</strong></td><td class="text-right"><strong id="summary_nilai_slip">Rp 0</strong></td></tr>
                            </table>
                        </div>
                        <div class="card-footer text-center py-2"><small class="text-muted"><i class="fas fa-info-circle mr-1"></i>Nilai slip = yang muncul di slip gaji</small></div>
                    </div>

                    <!-- Card Actions -->
                    <div class="card">
                        <div class="card-body">
                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-primary btn-lg btn-block" id="btnSubmit"><i class="fas fa-save mr-2"></i>Simpan Lapak</button>
                                <a href="<?= base_url('lapak') ?>" class="btn btn-secondary btn-block"><i class="fas fa-times mr-2"></i>Batal</a>
                            </div>
                            <hr>
                            <small class="text-muted"><span class="text-danger">*</span> Wajib diisi</small>
                        </div>
                    </div>

                </div>
            </div>

        </form>

    </div>
</section>

<!-- External JavaScript -->
<script src="<?= base_url('assets/js/custom/lapak/add.js') ?>"></script>

<!-- Configuration Script -->
<script>
if (typeof setLapakAddConfig === 'function') {
    setLapakAddConfig({
        baseUrl: <?= json_encode(base_url()) ?>,
        defaultImage: <?= json_encode(base_url('assets/img/default-avatar.svg')) ?>,
        csrfName: <?= json_encode($this->security->get_csrf_token_name()) ?>,
        csrfHash: <?= json_encode($this->security->get_csrf_hash()) ?>
    });
}
</script>