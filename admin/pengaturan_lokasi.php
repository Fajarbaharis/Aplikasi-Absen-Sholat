<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
if (!isset($_SESSION['status']) || $_SESSION['role'] !== 'admin') {
    header("location:../index.php");
    exit();
}
include '../config/koneksi.php';

$success = '';
$error = '';

// Get current settings
$lokasi_nama = getSetting('lokasi_nama', 'Masjid Sekolah');
$lokasi_lat = getSetting('lokasi_lat', '-6.55600915056646');
$lokasi_lng = getSetting('lokasi_lng', '107.76022467297871');
$lokasi_radius = getSetting('lokasi_radius', '30');
$lokasi_keterangan = getSetting('lokasi_keterangan', 'Lokasi default absensi sholat');
$absen_jam_mulai = getSetting('absen_jam_mulai', '12:00');
$batas_terlambat = getSetting('batas_terlambat', '14:00');
$absen_jam_selesai = getSetting('absen_jam_selesai', '20:00');

// Proses update settings
if (isset($_POST['update_settings'])) {
    $lokasi_nama_baru = trim($_POST['lokasi_nama']);
    $lokasi_lat_baru = trim($_POST['lokasi_lat']);
    $lokasi_lng_baru = trim($_POST['lokasi_lng']);
    $lokasi_radius_baru = trim($_POST['lokasi_radius']);
    $lokasi_keterangan_baru = trim($_POST['lokasi_keterangan']);
    $jam_mulai = $_POST['absen_jam_mulai'] ?? '12:00';
    $batas_terlambat_baru = $_POST['batas_terlambat'] ?? '14:00';
    $jam_selesai = $_POST['absen_jam_selesai'] ?? '20:00';
    
    if (empty($lokasi_nama_baru) || empty($lokasi_lat_baru) || empty($lokasi_lng_baru) || empty($lokasi_radius_baru)) {
        $error = "❌ Semua field wajib diisi!";
    } elseif (!is_numeric($lokasi_lat_baru) || $lokasi_lat_baru < -90 || $lokasi_lat_baru > 90) {
        $error = "❌ Latitude harus angka antara -90 sampai 90!";
    } elseif (!is_numeric($lokasi_lng_baru) || $lokasi_lng_baru < -180 || $lokasi_lng_baru > 180) {
        $error = "❌ Longitude harus angka antara -180 sampai 180!";
    } elseif (!is_numeric($lokasi_radius_baru) || $lokasi_radius_baru < 10 || $lokasi_radius_baru > 500) {
        $error = "❌ Radius harus angka antara 10 sampai 500 meter!";
    } elseif ($jam_mulai >= $batas_terlambat_baru || $batas_terlambat_baru >= $jam_selesai) {
        $error = "❌ Urutan waktu harus: Jam Mulai < Batas Tepat Waktu < Jam Selesai!";
    } else {
        $updated_by = $_SESSION['username'] ?? $_SESSION['nama'] ?? 'admin';
        $success_count = 0;
        
        if (updateSetting('lokasi_nama', $lokasi_nama_baru, $updated_by)) $success_count++;
        if (updateSetting('lokasi_lat', $lokasi_lat_baru, $updated_by)) $success_count++;
        if (updateSetting('lokasi_lng', $lokasi_lng_baru, $updated_by)) $success_count++;
        if (updateSetting('lokasi_radius', $lokasi_radius_baru, $updated_by)) $success_count++;
        if (updateSetting('lokasi_keterangan', $lokasi_keterangan_baru, $updated_by)) $success_count++;
        if (updateSetting('absen_jam_mulai', $jam_mulai, $updated_by)) $success_count++;
        if (updateSetting('batas_terlambat', $batas_terlambat_baru, $updated_by)) $success_count++;
        if (updateSetting('absen_jam_selesai', $jam_selesai, $updated_by)) $success_count++;
        
        if ($success_count == 8) {
            header("Location: pengaturan_lokasi.php?status=success");
            exit();
        } else {
            $error = "❌ Gagal update settings. Berhasil update: $success_count/8";
        }
    }
}

if (isset($_GET['status']) && $_GET['status'] == 'success') {
    $success = "✅ Lokasi dan waktu absensi BERHASIL diubah!";
}

if (isset($_GET['status']) && $_GET['status'] == 'reset') {
    $success = "✅ Lokasi dan waktu berhasil direset ke default!";
}

$last_update = mysqli_query($koneksi, "SELECT updated_at, updated_by FROM tb_settings WHERE setting_key='lokasi_lat' ORDER BY updated_at DESC LIMIT 1");
$last_update_info = mysqli_fetch_assoc($last_update);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengaturan Lokasi - IRMA</title>
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Sidebar CSS -->
    <link rel="stylesheet" href="../assets/css/sidebar.css">
    <!-- Leaflet CSS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* ========== MAIN CONTENT - OVERLAY STYLE ========== */
        .main-content {
            margin-left: 70px !important;
            padding: 25px;
            background-color: #f5f5f5;
            transition: none !important;
        }

        /* ========== SETTINGS CARD ========== */
        .settings-card {
            background: white;
            border-radius: 15px;
            border: none;
            box-shadow: 0 2px 15px rgba(0,0,0,0.1);
            overflow: hidden;
            margin-bottom: 2rem;
        }

        .settings-header {
            padding: 20px 25px;
            background: white;
            border-bottom: 1px solid #f0f0f0;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .settings-header i {
            font-size: 1.25rem;
            color: #3b82f6;
        }

        .settings-header h5 {
            margin: 0;
            font-weight: 700;
            color: #1e293b;
            font-size: 1.1rem;
        }

        .settings-body {
            padding: 25px;
        }

        /* ========== INFO PANEL ========== */
        .info-panel {
            background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 25px;
            border-left: 4px solid #3b82f6;
        }

        .info-panel h6 {
            color: #1e293b;
            font-weight: 700;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
        }

        .info-item {
            font-size: 0.875rem;
        }

        .info-item .label {
            color: #64748b;
            display: block;
            margin-bottom: 0.25rem;
            font-weight: 500;
        }

        .info-item .value {
            font-weight: 600;
            color: #1e293b;
        }

        /* ========== MAP CONTAINER - FIXED ========== */
        .map-wrapper {
            background: white;
            border-radius: 12px;
            border: 2px solid #e2e8f0;
            overflow: hidden;
            margin-bottom: 1.5rem;
        }

        #map {
            height: 450px;
            width: 100%;
            z-index: 1;
        }

        .map-actions {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
            padding: 15px;
            background: #f8fafc;
            border-top: 1px solid #e2e8f0;
        }

        /* ========== RADIUS CONTROL ========== */
        .radius-control {
            background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            border: 1px solid #e2e8f0;
        }

        .radius-display {
            font-size: 2rem;
            font-weight: 800;
            color: #3b82f6;
            text-align: center;
            margin-bottom: 1rem;
        }

        .radius-slider {
            width: 100%;
            margin-bottom: 1.5rem;
            accent-color: #3b82f6;
        }

        /* ========== TIME SECTION ========== */
        .time-section {
            background: linear-gradient(135deg, #eff6ff 0%, #dbeafe 100%);
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            border: 1px solid #bfdbfe;
        }

        /* ========== FORM ELEMENTS ========== */
        .form-label {
            font-weight: 600;
            color: #1e293b;
            margin-bottom: 0.5rem;
        }

        .form-control, .form-select {
            border-radius: 10px;
            padding: 0.75rem 1rem;
            border: 1px solid #e2e8f0;
        }

        .form-control:focus {
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }

        /* ========== BUTTONS ========== */
        .btn-action {
            padding: 0.75rem 1.5rem;
            font-weight: 600;
            border-radius: 10px;
            transition: all 0.2s;
        }

        .btn-save {
            background: linear-gradient(135deg, #3b82f6, #2563eb);
            color: white;
            border: none;
        }

        .btn-save:hover {
            background: linear-gradient(135deg, #2563eb, #1d4ed8);
            color: white;
            transform: translateY(-1px);
        }

        .btn-reset {
            background: white;
            color: #64748b;
            border: 1px solid #e2e8f0;
        }

        .btn-reset:hover {
            background: #fee2e2;
            color: #ef4444;
            border-color: #fca5a5;
        }

        /* ========== ALERT FLOATING ========== */
        .alert-floating {
            position: fixed;
            top: 2rem;
            right: 2rem;
            z-index: 9999;
            min-width: 300px;
            animation: slideIn 0.3s ease-out;
        }

        @keyframes slideIn {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }

        /* ========== RESPONSIVE ========== */
        @media (max-width: 992px) {
            .map-wrapper {
                margin-bottom: 1.5rem;
            }
            
            #map {
                height: 350px;
            }
            
            .map-actions {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 768px) {
            .main-content {
                padding: 1rem;
                margin-left: 70px !important;
            }
            
            #map {
                height: 300px;
            }
            
            .info-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <!-- ========== INCLUDE SIDEBAR ========== -->
    <?php include '../layouts/sidebar.php'; ?>
    <!-- ========== END SIDEBAR ========== -->

    <!-- ========== MAIN CONTENT ========== -->
    <main class="main-content">
        <!-- HEADER -->
        <div class="header" style="margin-bottom: 20px;">
            <div>
                <h1><i class="fas fa-map-marked-alt me-2" style="color: #3b82f6;"></i> Pengaturan Lokasi</h1>
                <p style="color: #64748b; font-size: 14px; margin-top: 5px;">Konfigurasi koordinat dan waktu operasional absensi</p>
            </div>
            <div class="user-menu">
                <div class="user-info">
                    <div class="name"><?php echo htmlspecialchars($_SESSION['nama'] ?? 'Admin'); ?></div>
                    <div class="role">Administrator</div>
                </div>
                <div class="user-avatar">
                    <?php echo strtoupper(substr($_SESSION['nama'] ?? 'A', 0, 1)); ?>
                </div>
                <a href="../auth/logout.php" class="btn-logout">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </div>

        <div class="container-fluid p-0">
            <?php if ($success): ?>
            <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm mb-4" role="alert">
                <i class="fas fa-check-circle me-2"></i> <?php echo $success; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>
            
            <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm mb-4" role="alert">
                <i class="fas fa-exclamation-circle me-2"></i> <?php echo $error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>

            <div class="settings-card">
                <div class="settings-header">
                    <i class="fas fa-sliders-h"></i>
                    <h5>Konfigurasi Lokasi & Geofencing</h5>
                </div>
                
                <div class="settings-body">
                    <!-- Status Panel -->
                    <div class="info-panel">
                        <h6><i class="fas fa-info-circle"></i> Status Saat Ini</h6>
                        <div class="info-grid">
                            <div class="info-item">
                                <span class="label">Nama Lokasi</span>
                                <span class="value"><?php echo htmlspecialchars($lokasi_nama); ?></span>
                            </div>
                            <div class="info-item">
                                <span class="label">Koordinat</span>
                                <span class="value"><?php echo $lokasi_lat; ?>, <?php echo $lokasi_lng; ?></span>
                            </div>
                            <div class="info-item">
                                <span class="label">Radius Aktif</span>
                                <span class="value"><?php echo $lokasi_radius; ?> meter</span>
                            </div>
                            <div class="info-item">
                                <span class="label">Waktu Operasional</span>
                                <span class="value"><?php echo $absen_jam_mulai; ?> - <?php echo $absen_jam_selesai; ?> WIB</span>
                            </div>
                        </div>
                    </div>

                    <form method="POST">
                        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                        
                        <div class="row">
                            <!-- LEFT: MAP -->
                            <div class="col-lg-8">
                                <div class="map-wrapper">
                                    <div id="map"></div>
                                    <div class="map-actions">
                                        <button type="button" class="btn btn-outline-success" onclick="getGPSLocation()">
                                            <i class="fas fa-location-arrow me-1"></i> Gunakan Lokasi GPS Saya
                                        </button>
                                        <button type="button" class="btn btn-outline-secondary" onclick="resetMapView()">
                                            <i class="fas fa-sync-alt me-1"></i> Reset Tampilan Peta
                                        </button>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- RIGHT: FORM -->
                            <div class="col-lg-4">
                                <div class="mb-4">
                                    <label class="form-label">Nama Lokasi <span class="text-danger">*</span></label>
                                    <input type="text" name="lokasi_nama" id="lokasi_nama" class="form-control"
                                        value="<?php echo htmlspecialchars($lokasi_nama); ?>" required>
                                </div>

                                <div class="row">
                                    <div class="col-6 mb-3">
                                        <label class="form-label">Latitude</label>
                                        <input type="text" name="lokasi_lat" id="lokasi_lat" class="form-control bg-light"
                                            value="<?php echo $lokasi_lat; ?>" readonly required>
                                    </div>
                                    <div class="col-6 mb-3">
                                        <label class="form-label">Longitude</label>
                                        <input type="text" name="lokasi_lng" id="lokasi_lng" class="form-control bg-light"
                                            value="<?php echo $lokasi_lng; ?>" readonly required>
                                    </div>
                                </div>

                                <div class="radius-control">
                                    <label class="form-label">Radius Jangkauan</label>
                                    <div class="radius-display">
                                        <span id="radiusValue"><?php echo $lokasi_radius; ?></span><small style="font-size: 1rem; font-weight: 500;">m</small>
                                    </div>
                                    <input type="range" name="lokasi_radius_slider" id="lokasi_radius_slider" 
                                        class="radius-slider" min="10" max="500" value="<?php echo $lokasi_radius; ?>"
                                        oninput="updateRadius(this.value)">
                                    
                                    <input type="hidden" name="lokasi_radius" id="lokasi_radius" value="<?php echo $lokasi_radius; ?>">
                                    
                                    <div class="d-flex justify-content-between gap-2">
                                        <button type="button" class="btn btn-light btn-sm border flex-fill" onclick="setRadius(30)">30m</button>
                                        <button type="button" class="btn btn-light btn-sm border flex-fill" onclick="setRadius(100)">100m</button>
                                        <button type="button" class="btn btn-light btn-sm border flex-fill" onclick="setRadius(250)">250m</button>
                                    </div>
                                </div>

                                <div class="mb-4">
                                    <label class="form-label">Keterangan Tambahan</label>
                                    <textarea name="lokasi_keterangan" id="lokasi_keterangan" class="form-control" rows="3"
                                        placeholder="Misal: Pintu masuk utama masjid"><?php echo htmlspecialchars($lokasi_keterangan); ?></textarea>
                                </div>
                            </div>
                        </div>

                        <hr class="my-4">

                        <div class="time-section">
                            <h6 class="mb-4"><i class="fas fa-clock me-2 text-primary"></i> Atur Batas Waktu Absensi</h6>
                            <div class="row">
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Absen Dibuka</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-white"><i class="fas fa-sign-in-alt text-success"></i></span>
                                        <input type="time" name="absen_jam_mulai" class="form-control"
                                            value="<?php echo $absen_jam_mulai; ?>" required>
                                    </div>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Batas Tepat Waktu</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-white"><i class="fas fa-user-clock text-warning"></i></span>
                                        <input type="time" name="batas_terlambat" class="form-control"
                                            value="<?php echo $batas_terlambat; ?>" required>
                                    </div>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Absen Ditutup</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-white"><i class="fas fa-door-closed text-danger"></i></span>
                                        <input type="time" name="absen_jam_selesai" class="form-control"
                                            value="<?php echo $absen_jam_selesai; ?>" required>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex justify-content-end gap-3">
                            <button type="submit" name="reset_default" class="btn btn-action btn-reset"
                                onclick="return confirm('Apakah Anda yakin ingin mengembalikan semua pengaturan ke default sekolah?')">
                                <i class="fas fa-undo-alt me-2"></i> Reset ke Default
                            </button>
                            <button type="submit" name="update_settings" class="btn btn-action btn-save shadow-sm">
                                <i class="fas fa-save me-2"></i> Simpan Konfigurasi
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </main>

    <!-- Leaflet JS -->
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        let map, marker, circle;
        const initialLat = <?php echo $lokasi_lat; ?>;
        const initialLng = <?php echo $lokasi_lng; ?>;
        const initialRadius = <?php echo $lokasi_radius; ?>;
        
        // Initialize map AFTER DOM is ready
        function initMap() {
            // Create map
            map = L.map('map').setView([initialLat, initialLng], 17);
            
            // Add OpenStreetMap tiles
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '© OpenStreetMap',
                maxZoom: 19
            }).addTo(map);
            
            // Add marker (draggable)
            marker = L.marker([initialLat, initialLng], { 
                draggable: true 
            }).addTo(map);
            
            // Add circle (radius)
            circle = L.circle([initialLat, initialLng], {
                color: '#3b82f6',
                fillColor: '#3b82f6',
                fillOpacity: 0.15,
                weight: 2,
                radius: initialRadius
            }).addTo(map);
            
            // Add popup
            marker.bindPopup('<b>Lokasi Absensi</b>').openPopup();
            
            // Event: Click on map
            map.on('click', function(e) {
                setMapLocation(e.latlng.lat, e.latlng.lng);
            });
            
            // Event: Drag marker
            marker.on('dragend', function() {
                const pos = marker.getLatLng();
                setMapLocation(pos.lat, pos.lng);
            });
            
            // Fix: Invalidate map size after initialization
            setTimeout(function() {
                map.invalidateSize();
            }, 100);
        }
        
        // Set location on map
        function setMapLocation(lat, lng) {
            document.getElementById('lokasi_lat').value = lat.toFixed(7);
            document.getElementById('lokasi_lng').value = lng.toFixed(7);
            
            marker.setLatLng([lat, lng]);
            circle.setLatLng([lat, lng]);
            
            map.panTo([lat, lng]);
            showToast('📍 Lokasi diperbarui', 'success');
        }
        
        // Update radius
        function updateRadius(value) {
            const r = parseInt(value);
            document.getElementById('radiusValue').textContent = r;
            document.getElementById('lokasi_radius').value = r;
            document.getElementById('lokasi_radius_slider').value = r;
            
            circle.setRadius(r);
            
            // Color feedback
            if (r <= 50) {
                circle.setStyle({ color: '#10b981', fillColor: '#10b981' });
            } else if (r <= 150) {
                circle.setStyle({ color: '#f59e0b', fillColor: '#f59e0b' });
            } else {
                circle.setStyle({ color: '#ef4444', fillColor: '#ef4444' });
            }
        }
        
        // Set preset radius
        function setRadius(v) {
            updateRadius(v);
            showToast('📏 Radius: ' + v + 'm', 'info');
        }
        
        // Get GPS location
        function getGPSLocation() {
            if (!navigator.geolocation) {
                return showToast('❌ Geolocation tidak didukung', 'danger');
            }
            
            showToast('🛰️ Mencari sinyal GPS...', 'info');
            
            navigator.geolocation.getCurrentPosition(
                function(pos) {
                    setMapLocation(pos.coords.latitude, pos.coords.longitude);
                    showToast('✅ Lokasi GPS didapatkan', 'success');
                },
                function(err) {
                    showToast('❌ Gagal mengambil lokasi GPS', 'danger');
                },
                { enableHighAccuracy: true }
            );
        }
        
        // Reset map view
        function resetMapView() {
            const lat = parseFloat(document.getElementById('lokasi_lat').value);
            const lng = parseFloat(document.getElementById('lokasi_lng').value);
            map.setView([lat, lng], 17);
        }
        
        // Show toast notification
        function showToast(msg, type) {
            const existing = document.querySelector('.alert-floating');
            if (existing) existing.remove();
            
            const icon = type === 'success' ? 'check-circle' : (type === 'danger' ? 'exclamation-circle' : 'info-circle');
            const color = type === 'success' ? 'success' : (type === 'danger' ? 'danger' : 'primary');
            
            const html = `<div class="alert alert-${color} alert-floating shadow-lg border-0 d-flex align-items-center gap-2">
                <i class="fas fa-${icon}"></i><span>${msg}</span>
            </div>`;
            
            document.body.insertAdjacentHTML('beforeend', html);
            
            setTimeout(() => {
                const el = document.querySelector('.alert-floating');
                if (el) {
                    el.style.opacity = '0';
                    setTimeout(() => el.remove(), 300);
                }
            }, 3000);
        }
        
        // Initialize when DOM is ready
        document.addEventListener('DOMContentLoaded', function() {
            initMap();
            
            // Auto-hide alerts
            setTimeout(() => {
                const alerts = document.querySelectorAll('.main-content > .alert');
                alerts.forEach(a => {
                    a.classList.remove('show');
                    setTimeout(() => a.remove(), 500);
                });
            }, 5000);
        });
    </script>
</body>
</html>