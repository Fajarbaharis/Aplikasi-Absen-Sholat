<?php

$nama_admin = $_SESSION['nama'] ?? 'Admin';
$initials = strtoupper(substr($nama_admin, 0, 1));
?>

<!-- ========== INCLUDE SIDEBAR ========== -->
<?php include '../layouts/sidebar.php'; ?>
<!-- ========== END SIDEBAR ========== -->

<!-- ========== MAIN CONTENT ========== -->
<main class="main-content">
    <!-- HEADER -->
    <div class="header">
        <div>
            <h1><i class="fas fa-chart-line"></i> Dashboard Admin</h1>
            <p class="subtitle">Kelola sistem absensi IRMA</p>
        </div>
        <div class="user-menu">
            <div class="user-info">
                <div class="name"><?php echo htmlspecialchars($nama_admin); ?></div>
                <div class="role">Administrator</div>
            </div>
            <div class="user-avatar">
                <?php echo $initials; ?>
            </div>
            <a href="../auth/../auth/logout.php" class="btn-logout">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </div>
    </div>

    <!-- ALERT MESSAGES -->
    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i>
            <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
        </div>
    <?php endif; ?>

    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-error">
            <i class="fas fa-exclamation-circle"></i>
            <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
        </div>
    <?php endif; ?>