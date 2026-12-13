<?php
// Pastikan koneksi tersedia
if (!isset($koneksi)) {
    include '../config/koneksi.php';
}

// Ambil statistik untuk badge (jika belum ada)
if (!isset($total_siswa_sidebar)) {
    $total_siswa_sidebar = 0;
    $total_petugas_sidebar = 0;

    if (isset($koneksi)) {
        $result_siswa = mysqli_query($koneksi, "SELECT COUNT(*) as count FROM tb_siswa");
        if ($result_siswa) {
            $total_siswa_sidebar = mysqli_fetch_assoc($result_siswa)['count'] ?? 0;
        }

        $result_petugas = mysqli_query($koneksi, "SELECT COUNT(*) as count FROM tb_petugas");
        if ($result_petugas) {
            $total_petugas_sidebar = mysqli_fetch_assoc($result_petugas)['count'] ?? 0;
        }
    }
}
?>
<!-- ========== SIDEBAR ========== -->
<nav class="sidebar">
    <div class="sidebar-brand">
        <i class="fas fa-mosque"></i>
        <span>IRMA Admin</span>
    </div>
    <ul class="sidebar-menu">
        <li>
            <a href="dashboard_admin.php" class="<?php echo $current_page == 'dashboard_admin.php' ? 'active' : ''; ?>">
                <i class="fas fa-home"></i>
                <span>Dashboard</span>
            </a>
        </li>
        <li>
            <a href="kelola_siswa.php" class="sidebar-link <?php echo basename($_SERVER['PHP_SELF']) == 'kelola_siswa.php' ? 'active' : ''; ?>">
                <i class="fas fa-users"></i>
                <span>Kelola Siswa</span>
                <span class="badge bg-danger rounded-pill ms-auto">
                    <?php echo $total_siswa_sidebar ?? 0; ?>
                </span>
            </a>
        </li>
        <li>
            <a href="kelola_petugas.php" class="sidebar-link <?php echo basename($_SERVER['PHP_SELF']) == 'kelola_petugas.php' ? 'active' : ''; ?>">
                <i class="fas fa-user-tie"></i>
                <span>Kelola Petugas</span>
                <span class="badge bg-danger rounded-pill ms-auto">
                    <?php echo $total_petugas_sidebar ?? 0; ?>
                </span>
            </a>
        </li>
        <li>
            <a href="rekap_mingguan.php" class="<?php echo $current_page == 'rekap_mingguan.php' ? 'active' : ''; ?>">
                <i class="fas fa-chart-bar"></i>
                <span>Rekap Mingguan</span>
            </a>
        </li>
        <li>
            <a href="pengaturan_lokasi.php" class="<?php echo $current_page == 'pengaturan_lokasi.php' ? 'active' : ''; ?>">
                <i class="fas fa-map-marker-alt"></i>
                <span>Pengaturan Lokasi</span>
            </a>
        </li>
        <li>
            <a href="../auth/logout.php">
                <i class="fas fa-sign-out-alt"></i>
                <span>Logout</span>
            </a>
        </li>
    </ul>
</nav>
<!-- ========== END SIDEBAR ========== -->