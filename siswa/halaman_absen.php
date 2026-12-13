<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
// ✅ VALIDASI LOGIN SISWA
if ($_SESSION['status'] != "login" || !isset($_SESSION['id_siswa'])) {
    header("location:../index.php");
    exit();
}
include '../config/koneksi.php';

// ✅ AMBIL DATA SISWA
$id_siswa = $_SESSION['id_siswa'];
$nama = $_SESSION['nama'] ?? '';
$nis = $_SESSION['nis'] ?? '';
$kelas = $_SESSION['kelas'] ?? '';

// ✅ AMBIL FOTO PROFIL
$foto_query = mysqli_query($koneksi, "SELECT foto_profil FROM tb_siswa WHERE id='$id_siswa'");
$foto_data = mysqli_fetch_assoc($foto_query);
$foto_profil = $foto_data['foto_profil'] ?? null;

// ✅ CEK ABSEN HARI INI
$tgl_hari_ini = date('Y-m-d');
$cek_absen = mysqli_query($koneksi, "SELECT * FROM tb_absensi WHERE siswa_id='$id_siswa' AND tanggal='$tgl_hari_ini'");
$sudah_absen = mysqli_num_rows($cek_absen) > 0;
$data_absen = mysqli_fetch_assoc($cek_absen);

// ✅ AMBIL SETTINGS LOKASI
$lokasi_lat = floatval(getSetting('lokasi_lat', '-6.55600915056646'));
$lokasi_lng = floatval(getSetting('lokasi_lng', '107.76022467297871'));
$lokasi_radius = intval(getSetting('lokasi_radius', '30'));
$lokasi_nama = getSetting('lokasi_nama', 'Masjid Sekolah');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Absen Sholat - IRMA</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <style>
        :root {
            --primary: #10b981;
            --primary-dark: #059669;
            --danger: #ef4444;
            --bg: #f0f4f8;
            --card-bg: #ffffff;
            --inner-bg: #f8fafc;
            --text: #1e293b;
            --text-muted: #64748b;
            --shadow: 0 6px 24px rgba(0,0,0,0.06);
            --radius: 20px;
        }

        * { box-sizing: border-box; -webkit-tap-highlight-color: transparent; }

        body {
            background: var(--bg);
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            color: var(--text);
            margin: 0;
            padding: 24px 16px;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: flex-start;
        }

        .main-wrapper {
            width: 100%;
            max-width: 480px;
        }

        /* ✅ OUTER CARD (Kartu Utama) */
        .outer-card {
            background: var(--card-bg);
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            padding: 28px 24px;
            position: relative;
            overflow: hidden;
        }

        .header-text {
            text-align: center;
            margin-bottom: 28px;
        }

        .header-text h2 {
            font-size: 24px;
            font-weight: 800;
            color: var(--text);
            margin: 0 0 6px;
        }

        .header-text p {
            margin: 0;
            color: var(--text-muted);
            font-size: 14px;
        }

        /* ✅ PROFILE SECTION (Updated) */
        .profile-section {
            display: flex;
            align-items: center;
            gap: 16px;
            margin-bottom: 24px;
            padding: 12px;
            background: var(--inner-bg);
            border-radius: 16px;
            border: 1px solid #e2e8f0;
        }

        .avatar-link {
            display: block;
            flex-shrink: 0;
            cursor: pointer;
            transition: transform 0.2s;
        }
        
        .avatar-link:active {
            transform: scale(0.95);
        }

        .avatar {
            width: 56px;
            height: 56px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 700;
            font-size: 22px;
            overflow: hidden;
            border: 2px solid white;
            box-shadow: 0 4px 10px rgba(16,185,129,0.2);
        }

        .avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .user-info {
            display: flex;
            flex-direction: column;
            gap: 2px;
        }

        .user-name {
            font-size: 16px;
            font-weight: 700;
            color: var(--text);
            margin: 0;
            line-height: 1.2;
        }

        .user-nis {
            font-size: 13px;
            color: var(--text-muted);
            font-weight: 500;
            margin: 0;
            /* Remove bullets/dots */
            list-style: none; 
        }
        
        .user-class {
            font-size: 12px;
            color: var(--primary-dark);
            font-weight: 600;
            margin-top: 2px;
        }

        /* ✅ INNER CARDS (Kartu Dalam) */
        .inner-card {
            background: var(--inner-bg);
            border-radius: 16px;
            padding: 18px;
            margin-bottom: 16px;
            border: 1px solid #e2e8f0;
        }

        .inner-card:last-child { margin-bottom: 0; }

        /* ✅ MAP */
        #map {
            height: 280px;
            width: 100%;
            border-radius: 14px;
            margin-bottom: 10px;
            z-index: 1;
        }

        .map-legend {
            display: flex;
            justify-content: center;
            gap: 16px;
            font-size: 12px;
            color: var(--text-muted);
        }

        /* ✅ STATUS & DISTANCE */
        .status-display { text-align: center; }

        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 9px 18px;
            border-radius: 50px;
            font-weight: 700;
            font-size: 14px;
            margin-bottom: 14px;
            transition: all 0.4s ease;
        }

        .status-valid { background: rgba(16,185,129,0.1); color: var(--primary-dark); border: 2px solid var(--primary); }
        .status-invalid { background: rgba(239,68,68,0.08); color: var(--danger); border: 2px solid var(--danger); }
        .status-searching { background: rgba(59,130,246,0.08); color: #2563eb; border: 2px solid #3b82f6; }

        .distance-value {
            font-size: 34px;
            font-weight: 800;
            color: var(--text);
            line-height: 1;
        }

        .distance-unit { font-size: 14px; color: var(--text-muted); }
        .distance-label { font-size: 13px; color: var(--text-muted); margin-top: 4px; }

        /* ✅ PROGRESS BAR */
        .progress-track {
            background: #e8f5e9;
            border-radius: 10px;
            height: 8px;
            overflow: hidden;
            margin: 14px 0;
        }

        .progress-fill {
            height: 100%;
            border-radius: 10px;
            transition: width 0.6s ease, background 0.6s ease;
            width: 0%;
        }

        .progress-fill.near { background: var(--primary); }
        .progress-fill.mid { background: var(--warning); }
        .progress-fill.far { background: var(--danger); }

        /* ✅ BUTTONS */
        .btn-absen {
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            color: white;
            border: none;
            border-radius: 14px;
            padding: 16px;
            font-size: 16px;
            font-weight: 700;
            width: 100%;
            box-shadow: 0 6px 20px rgba(16,185,129,0.25);
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            cursor: pointer;
        }

        .btn-absen:disabled {
            background: #cbd5e1;
            box-shadow: none;
            cursor: not-allowed;
        }

        .btn-absen:not(:disabled):active { transform: scale(0.98); }

        .btn-izin {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            background: white;
            color: var(--text-muted);
            border: 1.5px solid #e2e8f0;
            border-radius: 12px;
            padding: 14px;
            font-weight: 600;
            font-size: 14px;
            width: 100%;
            margin-top: 12px;
            text-decoration: none;
            transition: 0.3s;
        }

        .btn-izin:hover { background: #f8fafc; border-color: #cbd5e1; color: var(--text); }

        /* ✅ ALREADY ABSENT */
        .absent-card {
            text-align: center;
            background: linear-gradient(135deg, #f0fdf4, #dcfce7);
            border: 1px solid #bbf7d0;
            border-radius: 16px;
            padding: 24px;
        }

        .absent-card h3 { color: #166534; margin: 0 0 8px; font-weight: 700; }
        .absent-card .time { font-size: 22px; font-weight: 800; color: var(--text); margin-bottom: 4px; }
        .absent-card .status { color: var(--text-muted); font-size: 14px; }

        /* ✅ RESPONSIVE */
        @media (max-width: 480px) {
            body { padding: 16px 12px; }
            .outer-card { padding: 22px 18px; }
            #map { height: 240px; }
            .distance-value { font-size: 28px; }
        }

        /* Leaflet overrides */
        .leaflet-control-zoom { border: none !important; box-shadow: var(--shadow) !important; }
        .leaflet-control-zoom a { border-radius: 10px !important; width: 32px !important; height: 32px !important; line-height: 32px !important; font-size: 14px !important; }
        .leaflet-popup-content-wrapper { border-radius: 12px !important; box-shadow: var(--shadow) !important; }
    </style>
</head>
<body>

    <div class="main-wrapper">
        <div class="outer-card">
            <div class="header-text">
                <h2>Absensi Sholat</h2>
                <p>Silakan lakukan absensi di lokasi masjid</p>
            </div>

            <!-- ✅ UPDATED PROFILE SECTION -->
            <div class="profile-section">
                <!-- Avatar (Clickable to Profile) -->
                <a href="halaman_profil.php" class="avatar-link">
                    <div class="avatar">
                        <?php if ($foto_profil && file_exists("../uploads/foto_siswa/$foto_profil")): ?>
                            <img src="../uploads/foto_siswa/<?php echo $foto_profil; ?>" alt="Foto">
                        <?php else: ?>
                            <?php echo strtoupper(substr($nama, 0, 1)); ?>
                        <?php endif; ?>
                    </div>
                </a>
                
                <!-- Name & NIS -->
                <div class="user-info">
                    <h3 class="user-name"><?php echo htmlspecialchars($nama); ?></h3>
                    <span class="user-nis"><?php echo htmlspecialchars($nis); ?></span>
                    <span class="user-class"><?php echo htmlspecialchars($kelas); ?></span>
                </div>
            </div>

            <?php if ($sudah_absen): ?>
                <div class="absent-card">
                    <i class="fas fa-check-circle" style="font-size: 42px; color: var(--primary); margin-bottom: 14px;"></i>
                    <h3>Sudah Absen Hari Ini</h3>
                    <div class="time"><?php echo date('H:i:s', strtotime($data_absen['waktu'])); ?> WIB</div>
                    <div class="status">Status: <strong><?php echo $data_absen['status']; ?></strong></div>
                    <a href="submit_izin.php" class="btn-izin" style="margin-top: 18px;">
                        <i class="fas fa-file-signature"></i> Laporkan Izin / Sakit / Haid
                    </a>
                </div>
            <?php else: ?>

                <!-- Inner Card: Map -->
                <div class="inner-card" style="padding: 12px;">
                    <div id="map"></div>
                    <div class="map-legend">
                        <span><i class="fas fa-circle" style="color: #3b82f6; font-size: 10px;"></i> Lokasi Anda</span>
                        <span><i class="fas fa-circle" style="color: var(--primary); font-size: 10px;"></i> <?php echo htmlspecialchars($lokasi_nama); ?></span>
                    </div>
                </div>

                <!-- Inner Card: Status, Jarak & Aksi -->
                <div class="inner-card status-display">
                    <div id="statusBadge" class="status-badge status-searching">
                        <i class="fas fa-spinner fa-spin"></i> <span id="statusText">Mencari lokasi...</span>
                    </div>

                    <div style="margin: 12px 0;">
                        <div class="distance-value" id="distanceValue">--</div>
                        <div class="distance-unit">meter</div>
                        <div class="distance-label" id="distanceLabel">dari <?php echo htmlspecialchars($lokasi_nama); ?></div>
                    </div>

                    <div class="progress-track">
                        <div class="progress-fill" id="progressBar"></div>
                    </div>

                    <button id="btnAbsen" onclick="submitAbsen()" class="btn-absen" disabled>
                        <i class="fas fa-fingerprint"></i> <span>Absen Sekarang</span>
                    </button>

                    <a href="submit_izin.php" class="btn-izin">
                        <i class="fas fa-file-signature"></i> Laporkan Izin / Sakit / Haid
                    </a>
                </div>

            <?php endif; ?>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const MASJID_LAT = <?php echo $lokasi_lat; ?>;
        const MASJID_LNG = <?php echo $lokasi_lng; ?>;
        const RADIUS = <?php echo $lokasi_radius; ?>;
        let map, userMarker, masjidMarker, radiusCircle;
        let userLat, userLng;

        // Init Map
        function initMap() {
            map = L.map('map', { zoomControl: false, attributionControl: false }).setView([MASJID_LAT, MASJID_LNG], 18);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { attribution: '© OpenStreetMap' }).addTo(map);
            L.control.zoom({ position: 'bottomright' }).addTo(map);

            // Masjid Icon
            const masjidIcon = L.divIcon({
                html: '<div style="background:#10b981;width:30px;height:30px;border-radius:50%;display:flex;align-items:center;justify-content:center;color:white;font-size:14px;box-shadow:0 3px 10px rgba(0,0,0,0.2);border:3px solid white;"></div>',
                iconSize: [30, 30], iconAnchor: [15, 15], className: ''
            });
            masjidMarker = L.marker([MASJID_LAT, MASJID_LNG], { icon: masjidIcon })
                .addTo(map).bindPopup('<b><?php echo addslashes($lokasi_nama); ?></b>').openPopup();

            // Radius Circle
            radiusCircle = L.circle([MASJID_LAT, MASJID_LNG], {
                color: '#10b981', fillColor: '#10b981', fillOpacity: 0.08, weight: 2, dashArray: '6,5', radius: RADIUS
            }).addTo(map);
        }

        // Get Location
        function getUserLocation() {
            if (!navigator.geolocation) {
                updateStatus('invalid', 'GPS tidak didukung');
                return;
            }
            navigator.geolocation.getCurrentPosition(
                function(position) {
                    userLat = position.coords.latitude;
                    userLng = position.coords.longitude;

                    if (userMarker) map.removeLayer(userMarker);
                    const userIcon = L.divIcon({
                        html: '<div style="background:#3b82f6;width:18px;height:18px;border-radius:50%;border:3px solid white;box-shadow:0 2px 8px rgba(0,0,0,0.3);"></div>',
                        iconSize: [18, 18], iconAnchor: [9, 9], className: ''
                    });
                    userMarker = L.marker([userLat, userLng], { icon: userIcon })
                        .addTo(map).bindPopup('<b>Lokasi Anda</b>').openPopup();

                    const group = L.featureGroup([masjidMarker, userMarker]);
                    map.fitBounds(group.getBounds(), { padding: [40, 40], maxZoom: 19 });

                    const distance = calculateDistance(userLat, userLng, MASJID_LAT, MASJID_LNG);
                    const isValid = distance <= RADIUS;
                    updateDistance(distance, isValid);
                    updateProgressBar(distance);
                },
                function(error) {
                    let msg = 'Gagal mendapatkan lokasi';
                    switch(error.code) {
                        case error.PERMISSION_DENIED: msg = 'Izin lokasi ditolak'; break;
                        case error.POSITION_UNAVAILABLE: msg = 'Lokasi tidak tersedia'; break;
                        case error.TIMEOUT: msg = 'Waktu pencarian habis'; break;
                    }
                    updateStatus('invalid', msg);
                },
                { enableHighAccuracy: true, timeout: 100000, maximumAge: 0 }
            );
        }

        function updateStatus(type, text) {
            const badge = document.getElementById('statusBadge');
            const statusText = document.getElementById('statusText');
            badge.className = 'status-badge status-' + type;
            statusText.textContent = text;
        }

        function updateDistance(distance, isValid) {
            document.getElementById('distanceValue').textContent = distance;
            if (isValid) {
                updateStatus('valid', 'Dalam Radius');
                document.getElementById('distanceLabel').textContent = '✅ Anda bisa absen sekarang';
                document.getElementById('btnAbsen').disabled = false;
            } else {
                updateStatus('invalid', 'Luar Radius');
                const need = distance - RADIUS;
                document.getElementById('distanceLabel').textContent = '❌ Perlu mendekat ' + need + 'm lagi';
                document.getElementById('btnAbsen').disabled = true;
            }
        }

        function updateProgressBar(distance) {
            const bar = document.getElementById('progressBar');
            let percentage;
            if (distance <= RADIUS) {
                percentage = 100;
                bar.className = 'progress-fill near';
            } else {
                const maxDist = RADIUS * 5;
                percentage = Math.max(5, ((RADIUS / distance) * 100));
                bar.className = distance <= RADIUS * 2 ? 'progress-fill mid' : 'progress-fill far';
            }
            bar.style.width = percentage + '%';
        }

        function calculateDistance(lat1, lon1, lat2, lon2) {
            const R = 6371000;
            const dLat = deg2rad(lat2 - lat1);
            const dLon = deg2rad(lon2 - lon1);
            const a = Math.sin(dLat/2) * Math.sin(dLat/2) + Math.cos(deg2rad(lat1)) * Math.cos(deg2rad(lat2)) * Math.sin(dLon/2) * Math.sin(dLon/2);
            return Math.round(R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1-a)));
        }
        function deg2rad(deg) { return deg * (Math.PI/180); }

        function submitAbsen() {
            if (!userLat || !userLng) { alert('❌ Lokasi belum didapatkan!'); return; }
            const btn = document.getElementById('btnAbsen');
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> <span>Memproses...</span>';
            window.location.href = 'proses_absen.php?lat=' + userLat + '&lng=' + userLng;
        }

        document.addEventListener('DOMContentLoaded', function() {
            initMap();
            getUserLocation();
        });
    </script>
</body>
</html>