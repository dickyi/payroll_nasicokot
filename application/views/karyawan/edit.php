<!-- ============================================
     FILE: application/views/karyawan/edit.php
     VERSION: 2.2 - External CSS/JS
     
     CHANGELOG v2.2:
     - Extracted CSS to external file
     - Extracted JS to external file with wait for jQuery pattern
     - Removed $(document).ready from inline script
     ============================================ -->

<!-- External CSS -->
<link rel="stylesheet" href="<?= base_url('assets/css/custom/karyawan/edit.css'); ?>">

<div class="card card-success card-outline">
    <div class="card-header">
        <h3 class="card-title">
            <i class="fas fa-user-edit mr-2"></i>Form Edit Data Karyawan
        </h3>
        <div class="card-tools">
            <a href="<?= base_url('karyawan/detail/' . $karyawan->id) ?>" class="btn btn-info btn-sm">
                <i class="fas fa-eye mr-1"></i>Detail
            </a>
            <a href="<?= base_url('karyawan') ?>" class="btn btn-secondary btn-sm">
                <i class="fas fa-arrow-left mr-1"></i>Kembali
            </a>
        </div>
    </div>
    
    <form action="<?= base_url('karyawan/edit/' . $karyawan->id) ?>" method="post" enctype="multipart/form-data" id="formKaryawan">
        
        <!-- CSRF Token -->
        <input type="hidden" name="<?= $this->security->get_csrf_token_name() ?>" value="<?= $this->security->get_csrf_hash() ?>">
        
        <div class="card-body">
            
            <!-- Alert untuk Error Validasi -->
            <?php if (validation_errors()): ?>
                <div class="alert alert-danger alert-dismissible fade show">
                    <button type="button" class="close" data-dismiss="alert">&times;</button>
                    <h6><i class="fas fa-exclamation-triangle mr-1"></i>Terjadi Kesalahan:</h6>
                    <?= validation_errors('<small class="d-block">• ', '</small>') ?>
                </div>
            <?php endif; ?>
            
            <!-- ============================================
                 INFO KARYAWAN HEADER
                 ============================================ -->
            <?php 
            $foto_path = FCPATH . 'uploads/karyawan/' . $karyawan->foto;
            $foto_url = (file_exists($foto_path) && $karyawan->foto != 'default.png') 
                ? base_url('uploads/karyawan/' . $karyawan->foto) 
                : base_url('assets/img/default-avatar.svg');
            ?>
            <div class="callout callout-info mb-4">
                <div class="row align-items-center">
                    <div class="col-md-6">
                        <div class="d-flex align-items-center">
                            <img src="<?= $foto_url ?>" alt="<?= htmlspecialchars($karyawan->nama_lengkap) ?>" 
                                 class="img-circle elevation-2 mr-3"
                                 style="width: 60px; height: 60px; object-fit: cover;"
                                 onerror="this.src='<?= base_url('assets/img/default-avatar.svg') ?>'">
                            <div>
                                <h5 class="mb-1"><?= htmlspecialchars($karyawan->nama_lengkap) ?></h5>
                                <p class="mb-0">
                                    <span class="badge badge-secondary"><?= $karyawan->nik ?></span>
                                    <span class="badge badge-info"><?= $karyawan->nama_divisi ?? 'Divisi' ?></span>
                                    <?php 
                                    $status_karyawan = $karyawan->status_karyawan ?? 'tetap';
                                    $badge_sk = 'badge-primary';
                                    if ($status_karyawan == 'kontrak') $badge_sk = 'badge-warning';
                                    elseif ($status_karyawan == 'magang') $badge_sk = 'badge-secondary';
                                    ?>
                                    <span class="badge <?= $badge_sk ?>"><?= ucfirst($status_karyawan) ?></span>
                                    <?php if ($karyawan->status == 'aktif'): ?>
                                        <span class="badge badge-success">Aktif</span>
                                    <?php elseif ($karyawan->status == 'non-aktif'): ?>
                                        <span class="badge badge-warning">Non-Aktif</span>
                                    <?php else: ?>
                                        <span class="badge badge-danger">Resign</span>
                                    <?php endif; ?>
                                </p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <!-- Info Lapak Saat Ini -->
                        <?php if (isset($karyawan->lapak_id) && $karyawan->lapak_id): ?>
                            <div class="text-md-right mt-2 mt-md-0">
                                <small class="text-muted d-block">Lapak Penugasan:</small>
                                <span class="badge badge-success badge-lg">
                                    <i class="fas fa-store mr-1"></i><?= htmlspecialchars($karyawan->nama_lapak ?? '-') ?>
                                </span>
                                <?php if (isset($karyawan->jarak_dari_gudang_km) && $karyawan->jarak_dari_gudang_km > 0): ?>
                                    <br>
                                    <small class="text-muted">
                                        <i class="fas fa-road mr-1"></i>Jarak: <?= number_format($karyawan->jarak_dari_gudang_km, 1) ?> km dari gudang
                                    </small>
                                <?php endif; ?>
                            </div>
                        <?php else: ?>
                            <div class="text-md-right mt-2 mt-md-0">
                                <small class="text-muted d-block">Lapak Penugasan:</small>
                                <span class="badge badge-light text-muted">
                                    <i class="fas fa-minus-circle mr-1"></i>Belum Ditugaskan
                                </span>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <div class="row">
                <!-- ============================================
                     KOLOM KIRI: Data Pribadi
                     ============================================ -->
                <div class="col-md-6">
                    <div class="card card-outline card-info mb-3">
                        <div class="card-header py-2">
                            <h6 class="card-title mb-0">
                                <i class="fas fa-user mr-1"></i>Data Pribadi
                            </h6>
                        </div>
                        <div class="card-body">
                            
                            <!-- NIK -->
                            <div class="form-group">
                                <label for="nik">NIK <span class="text-danger">*</span></label>
                                <input type="text" name="nik" id="nik" 
                                       class="form-control <?= form_error('nik') ? 'is-invalid' : '' ?>" 
                                       placeholder="Contoh: PNJ001, MSK001, CCI001" 
                                       value="<?= set_value('nik', $karyawan->nik) ?>" 
                                       required 
                                       maxlength="20"
                                       style="text-transform: uppercase;">
                                <small class="text-muted">
                                    <i class="fas fa-info-circle mr-1"></i>
                                    Format: PNJ (Penjual), MSK (Masak), CCI (Cuci) + nomor urut
                                </small>
                                <?php if (form_error('nik')): ?>
                                    <div class="invalid-feedback"><?= form_error('nik') ?></div>
                                <?php endif; ?>
                            </div>
                            
                            <!-- Nama Lengkap -->
                            <div class="form-group">
                                <label for="nama_lengkap">Nama Lengkap <span class="text-danger">*</span></label>
                                <input type="text" name="nama_lengkap" id="nama_lengkap"
                                       class="form-control <?= form_error('nama_lengkap') ? 'is-invalid' : '' ?>" 
                                       placeholder="Nama lengkap karyawan" 
                                       value="<?= set_value('nama_lengkap', $karyawan->nama_lengkap) ?>" 
                                       required>
                                <?php if (form_error('nama_lengkap')): ?>
                                    <div class="invalid-feedback"><?= form_error('nama_lengkap') ?></div>
                                <?php endif; ?>
                            </div>
                            
                            <!-- Tempat & Tanggal Lahir -->
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="tempat_lahir">Tempat Lahir</label>
                                        <input type="text" name="tempat_lahir" id="tempat_lahir"
                                               class="form-control" 
                                               placeholder="Contoh: Surabaya" 
                                               value="<?= set_value('tempat_lahir', $karyawan->tempat_lahir) ?>">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="tanggal_lahir">Tanggal Lahir</label>
                                        <input type="date" name="tanggal_lahir" id="tanggal_lahir"
                                               class="form-control" 
                                               value="<?= set_value('tanggal_lahir', $karyawan->tanggal_lahir) ?>"
                                               max="<?= date('Y-m-d', strtotime('-17 years')) ?>">
                                        <small class="text-muted">Min. 17 tahun</small>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Jenis Kelamin -->
                            <div class="form-group">
                                <label>Jenis Kelamin <span class="text-danger">*</span></label>
                                <div class="d-flex mt-2">
                                    <div class="custom-control custom-radio mr-4">
                                        <input type="radio" id="laki" name="jenis_kelamin" value="L" 
                                               class="custom-control-input"
                                               <?= set_radio('jenis_kelamin', 'L', ($karyawan->jenis_kelamin == 'L')) ?> required>
                                        <label class="custom-control-label" for="laki">
                                            <i class="fas fa-mars text-primary mr-1"></i>Laki-laki
                                        </label>
                                    </div>
                                    <div class="custom-control custom-radio">
                                        <input type="radio" id="perempuan" name="jenis_kelamin" value="P" 
                                               class="custom-control-input"
                                               <?= set_radio('jenis_kelamin', 'P', ($karyawan->jenis_kelamin == 'P')) ?>>
                                        <label class="custom-control-label" for="perempuan">
                                            <i class="fas fa-venus text-danger mr-1"></i>Perempuan
                                        </label>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Alamat -->
                            <div class="form-group">
                                <label for="alamat">Alamat Lengkap</label>
                                <textarea name="alamat" id="alamat" class="form-control" rows="3" 
                                          placeholder="Alamat lengkap karyawan"><?= set_value('alamat', $karyawan->alamat) ?></textarea>
                            </div>
                            
                        </div>
                    </div>
                    
                    <!-- Upload Foto -->
                    <div class="card card-outline card-secondary">
                        <div class="card-header py-2">
                            <h6 class="card-title mb-0">
                                <i class="fas fa-camera mr-1"></i>Foto Karyawan
                            </h6>
                        </div>
                        <div class="card-body">
                            
                            <!-- Foto Saat Ini -->
                            <div id="currentPhoto" class="text-center mb-3">
                                <p class="text-muted mb-2"><small>Foto Saat Ini:</small></p>
                                <img src="<?= $foto_url ?>" alt="Foto Karyawan" 
                                     class="img-thumbnail"
                                     style="max-width: 120px; max-height: 120px; object-fit: cover;"
                                     onerror="this.src='<?= base_url('assets/img/default-avatar.svg') ?>'">
                                
                                <?php if($karyawan->foto && $karyawan->foto != 'default.png'): ?>
                                    <br>
                                    <button type="button" onclick="showUploadForm()" class="btn btn-sm btn-outline-warning mt-2">
                                        <i class="fas fa-exchange-alt mr-1"></i>Ganti Foto
                                    </button>
                                <?php endif; ?>
                            </div>
                            
                            <!-- Form Upload Foto Baru -->
                            <div id="uploadForm" style="<?= ($karyawan->foto && $karyawan->foto != 'default.png') ? 'display:none;' : '' ?>">
                                <div class="custom-file">
                                    <input type="file" name="foto" id="foto" 
                                           class="custom-file-input" 
                                           accept="image/jpeg,image/jpg,image/png"
                                           onchange="previewImage(this)">
                                    <label class="custom-file-label" for="foto" data-browse="Pilih">
                                        Pilih foto baru...
                                    </label>
                                </div>
                                <small class="text-muted d-block mt-2">
                                    <i class="fas fa-info-circle mr-1"></i>
                                    Format: JPG, JPEG, PNG. Maks 2MB
                                </small>
                                
                                <?php if($karyawan->foto && $karyawan->foto != 'default.png'): ?>
                                    <button type="button" onclick="cancelUpload()" class="btn btn-sm btn-outline-secondary mt-2">
                                        <i class="fas fa-times mr-1"></i>Batal Ganti
                                    </button>
                                <?php endif; ?>
                            </div>
                            
                            <!-- Preview Foto Baru -->
                            <div id="imagePreview" class="mt-3 text-center" style="display: none;">
                                <p class="text-success mb-2"><small><i class="fas fa-check mr-1"></i>Foto Baru:</small></p>
                                <img id="previewImg" src="" alt="Preview" 
                                     class="img-thumbnail border-success"
                                     style="max-width: 120px; max-height: 120px; object-fit: cover;">
                                <br>
                                <button type="button" onclick="removeImage()" class="btn btn-sm btn-outline-danger mt-2">
                                    <i class="fas fa-times mr-1"></i>Hapus
                                </button>
                            </div>
                            
                        </div>
                    </div>
                </div>
                
                <!-- ============================================
                     KOLOM KANAN: Data Kepegawaian & Gaji
                     ============================================ -->
                <div class="col-md-6">
                    
                    <!-- Data Kepegawaian -->
                    <div class="card card-outline card-success mb-3">
                        <div class="card-header py-2">
                            <h6 class="card-title mb-0">
                                <i class="fas fa-briefcase mr-1"></i>Data Kepegawaian
                            </h6>
                        </div>
                        <div class="card-body">
                            
                            <!-- Divisi -->
                            <div class="form-group">
                                <label for="divisi_id">Divisi/Jabatan <span class="text-danger">*</span></label>
                                <select name="divisi_id" id="divisi_id" 
                                        class="form-control select2 <?= form_error('divisi_id') ? 'is-invalid' : '' ?>" 
                                        required style="width: 100%;">
                                    <option value="">-- Pilih Divisi --</option>
                                    <?php foreach ($divisi_list as $div): ?>
                                        <option value="<?= $div->id ?>" 
                                                data-kode="<?= $div->kode_divisi ?>"
                                                data-gaji="<?= $div->gaji_pokok_bulanan ?>"
                                                data-bensin="<?= $div->uang_bensin_per_km ?? 0 ?>"
                                                <?= set_select('divisi_id', $div->id, ($karyawan->divisi_id == $div->id)) ?>>
                                            <?= $div->nama_divisi ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <?php if (form_error('divisi_id')): ?>
                                    <div class="invalid-feedback"><?= form_error('divisi_id') ?></div>
                                <?php endif; ?>
                            </div>
                            
                            <!-- Status Karyawan (Tipe) -->
                            <div class="form-group">
                                <label for="status_karyawan">Tipe Karyawan <span class="text-danger">*</span></label>
                                <select name="status_karyawan" id="status_karyawan" class="form-control" required>
                                    <option value="tetap" <?= set_select('status_karyawan', 'tetap', ($karyawan->status_karyawan == 'tetap' || empty($karyawan->status_karyawan))) ?>>
                                        Karyawan Tetap
                                    </option>
                                    <option value="kontrak" <?= set_select('status_karyawan', 'kontrak', ($karyawan->status_karyawan == 'kontrak')) ?>>
                                        Karyawan Kontrak
                                    </option>
                                    <option value="magang" <?= set_select('status_karyawan', 'magang', ($karyawan->status_karyawan == 'magang')) ?>>
                                        Karyawan Magang
                                    </option>
                                </select>
                                <small class="text-muted">
                                    <i class="fas fa-info-circle mr-1"></i>
                                    Gaji pokok dapat berbeda per tipe karyawan
                                </small>
                            </div>
                            
                            <!-- Tanggal Masuk -->
                            <div class="form-group">
                                <label for="tanggal_masuk">Tanggal Masuk <span class="text-danger">*</span></label>
                                <input type="date" name="tanggal_masuk" id="tanggal_masuk"
                                       class="form-control <?= form_error('tanggal_masuk') ? 'is-invalid' : '' ?>" 
                                       value="<?= set_value('tanggal_masuk', $karyawan->tanggal_masuk) ?>" 
                                       max="<?= date('Y-m-d') ?>"
                                       required>
                                <small class="text-muted">Tanggal mulai bekerja</small>
                                <?php if (form_error('tanggal_masuk')): ?>
                                    <div class="invalid-feedback"><?= form_error('tanggal_masuk') ?></div>
                                <?php endif; ?>
                            </div>
                            
                            <!-- Status Aktif -->
                            <div class="form-group">
                                <label for="status">Status Aktif <span class="text-danger">*</span></label>
                                <select name="status" id="status" class="form-control" required>
                                    <option value="aktif" <?= set_select('status', 'aktif', ($karyawan->status == 'aktif')) ?>>
                                        ✅ Aktif
                                    </option>
                                    <option value="non-aktif" <?= set_select('status', 'non-aktif', ($karyawan->status == 'non-aktif')) ?>>
                                        ⏸️ Non-Aktif
                                    </option>
                                    <option value="resign" <?= set_select('status', 'resign', ($karyawan->status == 'resign')) ?>>
                                        ❌ Resign
                                    </option>
                                </select>
                                <small class="text-muted">
                                    <i class="fas fa-exclamation-triangle text-warning mr-1"></i>
                                    Status "Non-Aktif" atau "Resign" menghentikan perhitungan gaji
                                </small>
                            </div>
                            
                        </div>
                    </div>
                    
                    <!-- Data Kontak -->
                    <div class="card card-outline card-warning mb-3">
                        <div class="card-header py-2">
                            <h6 class="card-title mb-0">
                                <i class="fas fa-address-card mr-1"></i>Kontak
                            </h6>
                        </div>
                        <div class="card-body">
                            
                            <!-- No HP/WhatsApp -->
                            <div class="form-group mb-0">
                                <label for="no_hp">No HP/WhatsApp <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <div class="input-group-prepend">
                                        <span class="input-group-text">
                                            <i class="fab fa-whatsapp text-success"></i>
                                        </span>
                                    </div>
                                    <input type="text" name="no_hp" id="no_hp" 
                                           class="form-control <?= form_error('no_hp') ? 'is-invalid' : '' ?>" 
                                           placeholder="08xxxxxxxxxx" 
                                           value="<?= set_value('no_hp', $karyawan->no_hp) ?>" 
                                           required
                                           pattern="[0-9]{10,15}"
                                           maxlength="15">
                                    <?php if (form_error('no_hp')): ?>
                                        <div class="invalid-feedback"><?= form_error('no_hp') ?></div>
                                    <?php endif; ?>
                                </div>
                                <small class="text-muted">
                                    <i class="fas fa-info-circle mr-1"></i>
                                    Untuk komunikasi & pengiriman slip gaji
                                </small>
                            </div>
                            
                        </div>
                    </div>
                    
                    <!-- ============================================
                         PENGATURAN GAJI
                         ============================================ -->
                    <div class="card card-outline card-primary mb-3">
                        <div class="card-header py-2">
                            <h6 class="card-title mb-0">
                                <i class="fas fa-money-bill-wave mr-1"></i>Pengaturan Gaji
                            </h6>
                        </div>
                        <div class="card-body">
                            
                            <!-- Gaji Pokok Override (Opsional) -->
                            <div class="form-group">
                                <label for="gaji_pokok_override">
                                    Gaji Pokok Override 
                                    <span class="badge badge-secondary">Opsional</span>
                                </label>
                                <div class="input-group">
                                    <div class="input-group-prepend">
                                        <span class="input-group-text">Rp</span>
                                    </div>
                                    <input type="number" name="gaji_pokok_override" id="gaji_pokok_override" 
                                           class="form-control" 
                                           placeholder="Kosongkan jika ikut gaji divisi"
                                           value="<?= set_value('gaji_pokok_override', $karyawan->gaji_pokok_override) ?>"
                                           min="0"
                                           step="1000">
                                </div>
                                <small class="text-muted">
                                    <i class="fas fa-info-circle mr-1"></i>
                                    Isi jika gaji berbeda dari standar. Kosongkan = ikut gaji divisi/tipe.
                                </small>
                            </div>
                            
                            <!-- Info Gaji Saat Ini - dari gaji_info -->
                            <?php if (isset($gaji_info)): ?>
                            <div class="alert alert-success mb-3">
                                <h6 class="alert-heading mb-2">
                                    <i class="fas fa-check-circle mr-1"></i>Gaji Saat Ini (Tersimpan)
                                </h6>
                                <div class="row">
                                    <div class="col-6">
                                        <small class="d-block text-muted">Gaji Pokok/Bulan:</small>
                                        <strong>Rp <?= number_format($gaji_info->gaji_pokok_bulanan ?? 0, 0, ',', '.') ?></strong>
                                    </div>
                                    <div class="col-6">
                                        <small class="d-block text-muted">Gaji Pokok/Hari:</small>
                                        <strong>Rp <?= number_format($gaji_info->gaji_pokok_harian ?? 0, 0, ',', '.') ?></strong>
                                    </div>
                                </div>
                                <hr class="my-2">
                                <div class="row">
                                    <div class="col-6">
                                        <small class="d-block text-muted">Uang Bensin/Bulan:</small>
                                        <strong>Rp <?= number_format($gaji_info->uang_bensin_bulanan ?? 0, 0, ',', '.') ?></strong>
                                    </div>
                                    <div class="col-6">
                                        <small class="d-block text-muted">Jarak Lapak:</small>
                                        <strong><?= isset($gaji_info->jarak_km) ? number_format($gaji_info->jarak_km, 1) . ' km' : '-' ?></strong>
                                    </div>
                                </div>
                            </div>
                            <?php endif; ?>
                            
                            <hr>
                            
                            <!-- Alert Info Gaji - Dynamic -->
                            <div class="alert alert-light border mb-3" id="alertInfoGaji">
                                <div class="d-flex align-items-center">
                                    <i class="fas fa-info-circle text-info fa-lg mr-2"></i>
                                    <span id="infoGajiText">Pilih <strong>Divisi</strong> dan <strong>Tipe Karyawan</strong> untuk melihat preview gaji</span>
                                </div>
                            </div>
                            
                            <!-- Main Gaji Display - Big Card -->
                            <div class="card bg-gradient-success text-white mb-3" id="cardGajiUtama">
                                <div class="card-body py-3">
                                    <div class="row align-items-center">
                                        <div class="col-auto">
                                            <i class="fas fa-wallet fa-3x opacity-50"></i>
                                        </div>
                                        <div class="col">
                                            <small class="text-white-50">GAJI POKOK / BULAN (PREVIEW)</small>
                                            <h2 class="mb-0" id="previewGajiPokok" style="font-weight: 700;">Rp 0</h2>
                                            <small>
                                                <span class="badge badge-light" id="previewSumberGaji">Pilih Divisi</span>
                                            </small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Detail Gaji Row -->
                            <div class="row">
                                <div class="col-6">
                                    <div class="card bg-info text-white mb-2">
                                        <div class="card-body py-2 text-center">
                                            <i class="fas fa-calendar-day mb-1"></i>
                                            <h5 class="mb-0" id="previewGajiHarian">Rp 0</h5>
                                            <small>Gaji/Hari</small>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="card bg-warning text-dark mb-2">
                                        <div class="card-body py-2 text-center">
                                            <i class="fas fa-gas-pump mb-1"></i>
                                            <h5 class="mb-0" id="previewTarifBensin">Rp 0</h5>
                                            <small>Tarif Bensin/km</small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Perbandingan Gaji per Tipe - Cards -->
                            <div id="gajiComparisonSection" style="display: none;">
                                <hr class="my-3">
                                <div class="alert alert-light border-0 bg-gradient-light p-2 mb-2">
                                    <i class="fas fa-balance-scale mr-1 text-primary"></i>
                                    <strong>Perbandingan Gaji Divisi Ini:</strong>
                                </div>
                                <div class="row">
                                    <!-- Card Tetap -->
                                    <div class="col-4">
                                        <div class="card card-outline card-primary mb-2" id="cardGajiTetap">
                                            <div class="card-body p-2 text-center">
                                                <i class="fas fa-user-tie text-primary"></i>
                                                <div class="font-weight-bold text-primary">TETAP</div>
                                                <h5 class="mb-0 text-success" id="compGajiTetapBulanan">-</h5>
                                                <small class="text-muted" id="compGajiTetapHarian">-/hari</small>
                                            </div>
                                        </div>
                                    </div>
                                    <!-- Card Kontrak -->
                                    <div class="col-4">
                                        <div class="card card-outline card-warning mb-2" id="cardGajiKontrak">
                                            <div class="card-body p-2 text-center">
                                                <i class="fas fa-file-signature text-warning"></i>
                                                <div class="font-weight-bold text-warning">KONTRAK</div>
                                                <h5 class="mb-0 text-success" id="compGajiKontrakBulanan">-</h5>
                                                <small class="text-muted" id="compGajiKontrakHarian">-/hari</small>
                                            </div>
                                        </div>
                                    </div>
                                    <!-- Card Magang -->
                                    <div class="col-4">
                                        <div class="card card-outline card-info mb-2" id="cardGajiMagang">
                                            <div class="card-body p-2 text-center">
                                                <i class="fas fa-user-graduate text-info"></i>
                                                <div class="font-weight-bold text-info">MAGANG</div>
                                                <h5 class="mb-0 text-success" id="compGajiMagangBulanan">-</h5>
                                                <small class="text-muted" id="compGajiMagangHarian">-/hari</small>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <small class="text-muted">
                                    <i class="fas fa-hand-point-up mr-1"></i>Pilih tipe karyawan di atas untuk melihat gaji yang sesuai
                                </small>
                            </div>
                            
                        </div>
                    </div>
                    
                    <!-- Info Card - Uang Bensin -->
                    <div class="callout callout-warning">
                        <h6><i class="fas fa-gas-pump mr-1"></i>Tentang Uang Bensin</h6>
                        <p class="mb-0 small">
                            Uang bensin dihitung dari <strong>jarak lapak</strong> × <strong>tarif per km</strong>.
                            <?php if (isset($karyawan->lapak_id) && $karyawan->lapak_id): ?>
                                <br>Saat ini karyawan ditugaskan di <strong><?= htmlspecialchars($karyawan->nama_lapak ?? '-') ?></strong>
                                <?php if (isset($karyawan->jarak_dari_gudang_km)): ?>
                                    (<?= number_format($karyawan->jarak_dari_gudang_km, 1) ?> km).
                                <?php endif; ?>
                            <?php else: ?>
                                <br><span class="text-warning">Karyawan belum ditugaskan ke lapak.</span>
                            <?php endif; ?>
                        </p>
                    </div>
                    
                </div>
            </div>
            
            <!-- Warning Info -->
            <div class="alert alert-warning mt-3 mb-0">
                <div class="d-flex align-items-center">
                    <i class="fas fa-exclamation-triangle fa-2x mr-3"></i>
                    <div>
                        <strong>Perhatian!</strong><br>
                        <small>Perubahan data akan mempengaruhi perhitungan gaji bulan berikutnya. Pastikan data yang diinput sudah benar.</small>
                    </div>
                </div>
            </div>
            
        </div>
        
        <!-- Card Footer -->
        <div class="card-footer bg-light">
            <div class="d-flex justify-content-between align-items-center">
                <small class="text-muted">
                    <i class="fas fa-clock mr-1"></i>
                    Terakhir diupdate: 
                    <strong><?= isset($karyawan->updated_at) ? date('d M Y, H:i', strtotime($karyawan->updated_at)) : '-' ?></strong>
                </small>
                <div>
                    <a href="<?= base_url('karyawan') ?>" class="btn btn-secondary">
                        <i class="fas fa-times mr-1"></i>Batal
                    </a>
                    <button type="submit" class="btn btn-success" id="btnSubmit">
                        <i class="fas fa-save mr-1"></i>Update Karyawan
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>

<!-- External JS -->
<script src="<?= base_url('assets/js/custom/karyawan/edit.js'); ?>"></script>

<!-- Initialize Script - Config only, no $(document).ready -->
<script>
// Build gaji divisi data from PHP
var gajiDivisiData = {};
<?php foreach ($divisi_list as $div): 
    $gaji_bulanan = $div->gaji_pokok_bulanan ?? $div->gaji_pokok ?? 0;
    $gaji_harian = $div->gaji_pokok_harian ?? round($gaji_bulanan / 30);
    $bensin_km = $div->uang_bensin_per_km ?? $div->tarif_bensin ?? 0;
?>
gajiDivisiData[<?= $div->id ?>] = {
    kode: '<?= $div->kode_divisi ?? '' ?>',
    nama: '<?= $div->nama_divisi ?? '' ?>',
    gaji_bulanan: <?= $gaji_bulanan ?>,
    gaji_harian: <?= $gaji_harian ?>,
    bensin_per_km: <?= $bensin_km ?>
};
<?php endforeach; ?>

// Initialize
KaryawanEdit.init({
    baseUrl: '<?= base_url() ?>',
    csrfName: '<?= $this->security->get_csrf_token_name() ?>',
    csrfHash: '<?= $this->security->get_csrf_hash() ?>',
    karyawanId: <?= $karyawan->id ?>,
    currentTanggalLahir: '<?= $karyawan->tanggal_lahir ?>',
    currentFoto: '<?= $karyawan->foto ?? 'default.png' ?>',
    currentGajiOverride: <?= $karyawan->gaji_pokok_override ?? 0 ?>,
    gajiDivisiData: gajiDivisiData
});
console.log('Karyawan Edit config initialized');
</script>