<?php
// ============================================
// SIDEBAR PETUGAS/PEMBIMBING - IRMA ABSEN SHOLAT
// ============================================
// PENTING: Include koneksi DULUAN sebelum pakai $koneksi
if (!isset($koneksi)) {
    include '../config/koneksi.php';
}

// Cek session
if (!isset($_SESSION['status']) || $_SESSION['role'] !== 'petugas') {
    header("location:../index.php");
    exit();
}

// Get data petugas
$nama_petugas = $_SESSION['nama'] ?? 'Petugas';
$jurusan_tj = $_SESSION['jurusan_tj'] ?? '';
$initials = strtoupper(substr($nama_petugas, 0, 1));

// Hitung badge untuk validasi izin pending
$izin_pending = 0;
if (isset($koneksi)) {
    $badge_query = mysqli_query($koneksi, "
        SELECT COUNT(*) as count 
        FROM tb_laporan_izin l
        JOIN tb_siswa s ON l.siswa_id = s.id
        WHERE l.status = 'Pending'
        AND s.kelas LIKE '%$jurusan_tj%'
    ");
    if ($badge_query) {
        $badge_data = mysqli_fetch_assoc($badge_query);
        $izin_pending = $badge_data['count'] ?? 0;
    }
}

// Get current page for active highlight
$current_page = basename($_SERVER['PHP_SELF']);
?>

<!-- ========== SIDEBAR ========== -->
<nav class="sidebar">
    <div class="sidebar-brand">
        <i class="fas fa-mosque"></i>
        <span>IRMA Petugas</span>
    </div>
    
    <ul class="sidebar-menu">
        <li>
            <a href="dashboard_petugas.php" class="<?php echo $current_page == 'dashboard_petugas.php' ? 'active' : ''; ?>">
                <i class="fas fa-home"></i>
                <span>Dashboard</span>
            </a>
        </li>
        <li>
            <a href="input_manual.php" class="<?php echo $current_page == 'input_manual.php' ? 'active' : ''; ?>">
                <i class="fas fa-edit"></i>
                <span>Input Manual</span>
            </a>
        </li>
        <li>
            <a href="validasi_izin.php" class="<?php echo $current_page == 'validasi_izin.php' ? 'active' : ''; ?>">
                <i class="fas fa-clipboard-check"></i>
                <span>Validasi Izin</span>
                <?php if ($izin_pending > 0): ?>
                    <span class="badge"><?php echo $izin_pending; ?></span>
                <?php endif; ?>
            </a>
        </li>
        <li>
            <a href="rekap_petugas.php" class="<?php echo $current_page == 'rekap_petugas.php' ? 'active' : ''; ?>">
                <i class="fas fa-chart-bar"></i>
                <span>Rekap Absen</span>
            </a>
        </li>
    </ul>
    
    <div class="sidebar-footer">
        <div class="user-info">
            <div class="user-avatar"><?php echo $initials; ?></div>
            <div class="user-details">
                <div class="user-name"><?php echo htmlspecialchars($nama_petugas); ?></div>
                <div class="user-role"><?php echo htmlspecialchars($jurusan_tj); ?></div>
            </div>
        </div>
    </div>
</nav>
<!-- ========== END SIDEBAR ========== -->