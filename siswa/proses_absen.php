<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
include '../config/koneksi.php';

// ============================================
// VALIDASI WAKTU ABSEN (3-TIER LOGIC)
// ============================================
$jam_sekarang = date('H:i');
$jam_mulai = getSetting('absen_jam_mulai', '12:00');
$batas_terlambat = getSetting('batas_terlambat', '14:00');  // ← BARU!
$jam_selesai = getSetting('absen_jam_selesai', '20:00');

// Cek apakah waktu sekarang dalam range
if ($jam_sekarang < $jam_mulai) {
    die("<script>
        alert('❌ Absen belum dibuka!\\n\\nJam absen: $jam_mulai - $jam_selesai WIB\\nBatas tepat waktu: $batas_terlambat\\nSekarang: $jam_sekarang WIB\\n\\nSilakan datang tepat waktu.');
        window.history.back();
    </script>");
}

if ($jam_sekarang > $jam_selesai) {
    die("<script>
        alert('❌ Absen sudah ditutup!\\n\\nJam absen: $jam_mulai - $jam_selesai WIB\\nSekarang: $jam_sekarang WIB\\n\\nAnda terlambat.');
        window.history.back();
    </script>");
}

// Tentukan status: Hadir atau Terlambat
$sekarang_detail = date("H:i:s");
if ($sekarang_detail <= $batas_terlambat . ':00') {
    $status = "Hadir";  // Tepat waktu
} else {
    $status = "Terlambat";  // Masih boleh absen, tapi tercatat terlambat
}

// ============================================
// VALIDASI LOGIN SISWA
// ============================================
if ($_SESSION['status'] != "login" || !isset($_SESSION['id_siswa'])) {
    header("location:../index.php");
    exit();
}

$lat = $_GET['lat'] ?? '';
$lng = $_GET['lng'] ?? '';
$id_siswa = $_SESSION['id_siswa'];

if(empty($lat) || empty($lng)) {
    echo "<script>alert('Lokasi tidak ditemukan!');window.location='halaman_absen.php';</script>";
    exit();
}

// ============================================
// VALIDASI LOKASI (GPS)
// ============================================
$masjid_lat = floatval(getSetting('lokasi_lat', '-6.55600915056646'));
$masjid_lng = floatval(getSetting('lokasi_lng', '107.76022467297871'));
$radius = intval(getSetting('lokasi_radius', '30'));
$lokasi_nama = getSetting('lokasi_nama', 'Masjid Sekolah');

function hitungJarak($lat1, $lon1, $lat2, $lon2) {
    $R = 6371000;
    $lat1Rad = deg2rad($lat1); $lon1Rad = deg2rad($lon1);
    $lat2Rad = deg2rad($lat2); $lon2Rad = deg2rad($lon2);
    $dLat = $lat2Rad - $lat1Rad; $dLon = $lon2Rad - $lon1Rad;
    $a = sin($dLat/2)*sin($dLat/2) + cos($lat1Rad)*cos($lat2Rad)*sin($dLon/2)*sin($dLon/2);
    $c = 2 * atan2(sqrt($a), sqrt(1-$a));
    return $R * $c;
}

$jarak = round(hitungJarak($lat, $lng, $masjid_lat, $masjid_lng));
$lokasi_valid = ($jarak <= $radius) ? "Ya" : "Tidak";

// ============================================
// INSERT ABSENSI
// ============================================
$tgl = date('Y-m-d');
$cek = mysqli_query($koneksi, "SELECT * FROM tb_absensi WHERE siswa_id='$id_siswa' AND tanggal='$tgl'");

if(mysqli_num_rows($cek) > 0) {
    echo "<script>alert('⚠️ Anda sudah absen hari ini!');window.location='halaman_absen.php';</script>";
} else {
    if($lokasi_valid == "Ya") {
        $q = mysqli_query($koneksi, "INSERT INTO tb_absensi (siswa_id,tanggal,waktu,status,latitude,longitude,jarak_meter,lokasi_valid) VALUES ('$id_siswa','$tgl','$sekarang_detail','$status','$lat','$lng','$jarak','$lokasi_valid')");
        if($q) {
            $pesan_status = ($status == "Hadir") ? "✅ Tepat Waktu" : "⚠️ Terlambat";
            echo "<script>alert('✅ Absen Berhasil!\\nStatus: $pesan_status\\nJam: $sekarang_detail\\nJarak: $jarak meter');window.location='halaman_absen.php';</script>";
        } else {
            echo "<script>alert('❌ Error Database: " . mysqli_error($koneksi) . "');window.location='halaman_absen.php';</script>";
        }
    } else {
        echo "<script>alert('❌ Absen Ditolak!\\nJarak: $jarak meter (Maks: $radius m)\\nPastikan Anda di masjid.');window.location='halaman_absen.php';</script>";
    }
}
?>