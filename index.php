<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

// ✅ FIX: Include koneksi (karena index.php di root)
include 'config/koneksi.php';

// ✅ TAMBAH: Auto Login Checker
include 'auth/auto_login.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Absen Sholat IRMA</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <!-- FLOATING NOTIFICATIONS -->
    <?php if (isset($_SESSION['logout_message'])): ?>
    <div class="floating-alert alert-success" id="logoutAlert">
        <div class="alert-content">
            <div class="alert-icon"><i class="fas fa-check"></i></div>
            <div class="alert-message"><?php echo $_SESSION['logout_message']; ?></div>
        </div>
        <button type="button" class="btn-close" onclick="hideNotification('logoutAlert')"></button>
    </div>
    <?php unset($_SESSION['logout_message']); ?>
    <?php endif; ?>
    
    <?php if (isset($_SESSION['login_message'])): ?>
    <div class="floating-alert alert-success" id="loginAlert">
        <div class="alert-content">
            <div class="alert-icon"><i class="fas fa-check"></i></div>
            <div class="alert-message"><?php echo $_SESSION['login_message']; ?></div>
        </div>
        <button type="button" class="btn-close" onclick="hideNotification('loginAlert')"></button>
    </div>
    <?php unset($_SESSION['login_message']); ?>
    <?php endif; ?>
    
    <?php if (isset($_SESSION['login_error'])): ?>
    <div class="floating-alert alert-danger" id="errorAlert">
        <div class="alert-content">
            <div class="alert-icon"><i class="fas fa-exclamation-triangle"></i></div>
            <div class="alert-message"><?php echo $_SESSION['login_error']; ?></div>
        </div>
        <button type="button" class="btn-close" onclick="hideNotification('errorAlert')"></button>
    </div>
    <?php unset($_SESSION['login_error']); ?>
    <?php endif; ?>
    
    <div class="auth-wrapper">
        <div class="glass-card">
            <div class="auth-header">
                <div class="auth-logo"><i class="fas fa-mosque"></i></div>
                <h3>Absen Sholat IRMA</h3>
                <p>Sistem Informasi Manajemen Absensi</p>
            </div>
            <form action="auth/proses_login.php" method="POST" autocomplete="off">
                <div class="form-floating mb-3">
                    <input type="text" name="username" class="form-control" id="username" placeholder="NIS / Username" required>
                    <label for="username"><i class="fas fa-user me-2"></i>NIS / Username</label>
                </div>
                <div class="form-floating mb-3">
                    <input type="password" name="password" class="form-control" id="password" placeholder="Password" required>
                    <label for="password"><i class="fas fa-lock me-2"></i>Password</label>
                </div>
                
                <!-- ✅ TAMBAH: Remember Me Checkbox -->
                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" name="remember_me" id="remember_me">
                    <label class="form-check-label" for="remember_me" style="color: #64748b;">
                        Ingat Saya (30 Hari)
                    </label>
                </div>

                <button type="submit" class="btn btn-primary-custom w-100 d-flex justify-content-center align-items-center gap-2">
                    Masuk ke Sistem <i class="fas fa-arrow-right"></i>
                </button>
            </form>
            <div class="text-center mt-4">
                <small class="text-muted" style="opacity: 0.6;">&copy; <?php echo date('Y'); ?> SMK IRMA. All rights reserved.</small>
            </div>
        </div>
    </div>
    
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        function showNotification(alertId) {
            const alert = document.getElementById(alertId);
            if (alert) {
                setTimeout(() => alert.classList.add('show'), 100);
            }
        }
        function hideNotification(alertId) {
            const alert = document.getElementById(alertId);
            if (alert) {
                alert.classList.remove('show');
                alert.classList.add('hide');
                setTimeout(() => alert.style.display = 'none', 500);
            }
        }
        setTimeout(() => {
            ['logoutAlert', 'errorAlert', 'loginAlert'].forEach(hideNotification);
        }, 4000);
        ['logoutAlert', 'errorAlert', 'loginAlert'].forEach(showNotification);
        window.hideNotification = hideNotification;
    });
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>