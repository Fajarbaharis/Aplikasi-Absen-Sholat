<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
if (!isset($_SESSION['status']) || $_SESSION['role'] !== 'admin') {
    header("location:../index.php");
    exit();
}

include '../config/koneksi.php';

// Statistik
$total_siswa_query = mysqli_query($koneksi, "SELECT COUNT(*) as count FROM tb_siswa");
$total_siswa = mysqli_fetch_assoc($total_siswa_query)['count'] ?? 0;

$total_petugas_query = mysqli_query($koneksi, "SELECT COUNT(*) as count FROM tb_petugas");
$total_petugas = mysqli_fetch_assoc($total_petugas_query)['count'] ?? 0;

$tgl_hari_ini = date('Y-m-d');
$absen_hari_ini_query = mysqli_query($koneksi, "
    SELECT COUNT(*) as count FROM tb_absensi 
    WHERE tanggal = '$tgl_hari_ini'
");
$absen_hari_ini = mysqli_fetch_assoc($absen_hari_ini_query)['count'] ?? 0;

$input_pending_query = mysqli_query($koneksi, "
    SELECT COUNT(*) as count FROM tb_absensi 
    WHERE sumber_input = 'Input_Manual' 
    AND perlu_validasi = 'Ya' 
    AND divalidasi_admin_oleh IS NULL
");
$input_pending = mysqli_fetch_assoc($input_pending_query)['count'] ?? 0;

$izin_pending_query = mysqli_query($koneksi, "
    SELECT COUNT(*) as count FROM tb_laporan_izin 
    WHERE status = 'Pending'
");
$izin_pending = mysqli_fetch_assoc($izin_pending_query)['count'] ?? 0;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - IRMA</title>
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Sidebar CSS -->
    <link rel="stylesheet" href="../assets/css/sidebar.css">
</head>
<body>
    <!-- ========== INCLUDE SIDEBAR ========== -->
    <?php include '../layouts/sidebar.php'; ?>
    <!-- ========== END SIDEBAR ========== -->

    <!-- ========== MAIN CONTENT ========== -->
    <main class="main-content">
        <!-- HEADER -->
        <div class="header">
            <div>
                <h1><i class="fas fa-home me-2"></i>   Dashboard Admin</h1>
                <p style="color: #666; font-size: 14px; margin-top: 5px;">Kelola sistem absensi IRMA</p>
            </div>
            <div class="user-menu">
                <div class="user-info">
                    <div class="name"><?php echo htmlspecialchars($_SESSION['nama'] ?? 'Admin'); ?></div>
                    <div class="role">Administrator</div>
                </div>
                <div class="user-avatar">
                    <?php echo strtoupper(substr($_SESSION['nama'] ?? 'A', 0, 1)); ?>
                </div>
                <a href="../auth/../auth/logout.php" class="btn-logout">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </div>

        <!-- STATS GRID -->
        <div class="stats-grid">
            <div class="stat-card blue">
                <div class="icon">
                    <i class="fas fa-users"></i>
                </div>
                <div class="info">
                    <h3><?php echo $total_siswa; ?></h3>
                    <p>Total Siswa</p>
                </div>
            </div>

            <div class="stat-card green">
                <div class="icon">
                    <i class="fas fa-user-tie"></i>
                </div>
                <div class="info">
                    <h3><?php echo $total_petugas; ?></h3>
                    <p>Total Petugas</p>
                </div>
            </div>

            <div class="stat-card orange">
                <div class="icon">
                    <i class="fas fa-calendar-check"></i>
                </div>
                <div class="info">
                    <h3><?php echo $absen_hari_ini; ?></h3>
                    <p>Absen Hari Ini</p>
                </div>
            </div>

            <div class="stat-card purple">
                <div class="icon">
                    <i class="fas fa-file-alt"></i>
                </div>
                <div class="info">
                    <h3><?php echo $izin_pending; ?></h3>
                    <p>Izin Pending</p>
                </div>
            </div>
        </div>

        <!-- MENU CARDS -->
        <div class="menu-section">
            <h3>🚀 Menu Cepat</h3>
            <div class="menu-grid">
                <a href="tambah_siswa.php" class="menu-card">
                    <i class="fas fa-user-plus"></i>
                    <span>Tambah Siswa</span>
                </a>

                <a href="kelola_petugas.php" class="menu-card cyan">
                    <i class="fas fa-user-plus"></i>
                    <span>Tambah Petugas</span>
                </a>

                <a href="validasi_input_petugas.php" class="menu-card yellow">
                    <i class="fas fa-clipboard-check"></i>
                    <span>Validasi Input</span>
                    <?php if ($input_pending > 0): ?>
                        <span class="count"><?php echo $input_pending; ?> Pending</span>
                    <?php endif; ?>
                </a>

                <a href="rekap_mingguan.php" class="menu-card green">
                    <i class="fas fa-file-export"></i>
                    <span>Export Rekap</span>
                </a>
            </div>
        </div>
    </main>
    <!-- ========== END MAIN CONTENT ========== -->

    <script>
        // Auto hide alert jika ada
        document.querySelectorAll('.alert').forEach(alert => {
            setTimeout(() => {
                alert.style.opacity = '0';
                alert.style.transition = 'opacity 0.5s';
                setTimeout(() => alert.remove(), 500);
            }, 5000);
        });
    </script>
</body>
</html>