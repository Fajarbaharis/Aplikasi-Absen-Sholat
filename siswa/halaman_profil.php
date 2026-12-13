<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
if (!isset($_SESSION['status']) || $_SESSION['role'] !== 'siswa') {
    header("location:../index.php");
    exit();
}
include '../config/koneksi.php';

$id_siswa = $_SESSION['id_siswa'];
$nama = $_SESSION['nama'] ?? '';
$nis = $_SESSION['nis'] ?? '';
$kelas = $_SESSION['kelas'] ?? '';

// Ambil data lengkap siswa
$query = mysqli_query($koneksi, "SELECT * FROM tb_siswa WHERE id='$id_siswa'");
$siswa = mysqli_fetch_assoc($query);

$success = '';
$error = '';
$active_tab = $_GET['tab'] ?? 'profil';

// ==========================================
// PROSES UPLOAD FOTO
// ==========================================
if (isset($_POST['upload_foto'])) {
    // 1. Cek CSRF Token
    if (!isset($_POST['csrf_token']) || !validateCSRF($_POST['csrf_token'])) {
        $error = "❌ Token keamanan tidak valid!";
    } 
    // 2. Cek file
    elseif (!isset($_FILES['foto_profil']) || $_FILES['foto_profil']['error'] != 0) {
        $error = "❌ Gagal mengupload file.";
    } else {
        // 3. Validasi Tipe File (Mime Type Check agar aman dari PHP shell)
        $allowed_mime = ['image/jpeg', 'image/png', 'image/gif'];
        $file_mime = mime_content_type($_FILES['foto_profil']['tmp_name']);
        
        if (!in_array($file_mime, $allowed_mime)) {
            $error = "❌ File bukan gambar yang valid!";
        } 
        // 4. Validasi Ukuran (Max 2MB)
        elseif ($_FILES['foto_profil']['size'] > 2 * 1024 * 1024) {
            $error = "❌ Ukuran file terlalu besar! Maksimal 2MB.";
        } else {
            $ext = pathinfo($_FILES['foto_profil']['name'], PATHINFO_EXTENSION);
            $foto_name = 'profil_' . bin2hex(random_bytes(16)) . '.' . $ext;
            $upload_path = '../uploads/foto_profil/' . $foto_name;
            
            if (!is_dir('../uploads/foto_profil')) mkdir('../uploads/foto_profil', 0755, true);
            
            // Hapus foto lama
            if ($siswa['foto_profil'] && file_exists('../uploads/foto_profil/' . $siswa['foto_profil'])) {
                unlink('../uploads/foto_profil/' . $siswa['foto_profil']);
            }
            
            // Compress & Resize
            if (compressAndResizeImage($_FILES['foto_profil']['tmp_name'], $upload_path, 500, 80)) {
                $update = mysqli_query($koneksi, "UPDATE tb_siswa SET foto_profil='$foto_name' WHERE id='$id_siswa'");
                if ($update) {
                    $success = "✅ Foto profil berhasil diubah!";
                    $siswa['foto_profil'] = $foto_name;
                } else {
                    $error = " Gagal update database.";
                    unlink($upload_path);
                }
            } else {
                $error = "❌ Gagal memproses gambar.";
            }
        }
    }
}

// ==========================================
// PROSES GANTI PASSWORD
// ==========================================
if (isset($_POST['ganti_password'])) {
    if (!isset($_POST['csrf_token']) || !validateCSRF($_POST['csrf_token'])) {
        $error = "❌ Token keamanan tidak valid!";
    } else {
        $pass_lama = $_POST['password_lama'];
        $pass_baru = $_POST['password_baru'];
        $konfirmasi = $_POST['konfirmasi_password'];
        
        // Validasi password lama
        $valid = false;
        if (password_verify($pass_lama, $siswa['password'])) $valid = true;
        elseif ($pass_lama === $siswa['password']) $valid = true; // Fallback plain text
        
        if (!$valid) {
            $error = "❌ Password lama salah!";
        } elseif (strlen($pass_baru) < 8) {
            $error = "❌ Password baru minimal 8 karakter!";
        } elseif ($pass_baru !== $konfirmasi) {
            $error = "❌ Konfirmasi password tidak cocok!";
        } else {
            $hash = password_hash($pass_baru, PASSWORD_DEFAULT);
            $update = mysqli_query($koneksi, "UPDATE tb_siswa SET password='$hash' WHERE id='$id_siswa'");
            if ($update) {
                $success = "✅ Password berhasil diubah!";
            } else {
                $error = "❌ Gagal mengubah password.";
            }
        }
    }
}

$initials = getInitials($nama);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Saya - IRMA</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #10b981;
            --primary-dark: #059669;
            --danger: #ef4444;
            --bg: #f0f4f8;
            --card-bg: #ffffff;
            --text: #1e293b;
            --text-muted: #64748b;
            --shadow: 0 6px 24px rgba(0,0,0,0.06);
            --radius: 20px;
        }

        body {
            background: var(--bg);
            font-family: 'Segoe UI', system-ui, sans-serif;
            color: var(--text);
            margin: 0;
            padding: 20px 16px;
            min-height: 100vh;
        }

        .main-wrapper {
            max-width: 500px;
            margin: 0 auto;
        }

        /* ✅ OUTER CARD */
        .outer-card {
            background: var(--card-bg);
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            overflow: hidden;
        }

        /* ✅ PROFILE HEADER - CLEAN & APP LIKE */
        .profile-header {
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            padding: 35px 20px 25px;
            text-align: center;
            color: white;
        }

        .avatar-container {
            position: relative;
            width: 90px;
            height: 90px;
            margin: 0 auto 15px;
        }

        .avatar {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            background: white;
            color: var(--primary);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 32px;
            font-weight: 700;
            border: 4px solid white;
            box-shadow: 0 4px 15px rgba(0,0,0,0.2);
            overflow: hidden;
        }

        .avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .edit-avatar-btn {
            position: absolute;
            bottom: 0;
            right: 0;
            width: 30px;
            height: 30px;
            background: var(--primary-dark);
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 2px solid white;
            cursor: pointer;
            font-size: 13px;
            z-index: 10;
        }

        .profile-name {
            font-size: 20px;
            font-weight: 700;
            margin: 0;
        }

        /* ✅ TABS */
        .nav-tabs {
            border: none;
            background: #f8fafc;
            padding: 10px;
            display: flex;
            gap: 8px;
        }

        .nav-tabs .nav-link {
            flex: 1;
            border: none;
            border-radius: 10px;
            padding: 10px;
            font-weight: 600;
            color: var(--text-muted);
            background: transparent;
            transition: 0.3s;
        }

        .nav-tabs .nav-link.active {
            background: white;
            color: var(--primary);
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
        }

        /* ✅ TAB CONTENT */
        .tab-content {
            padding: 20px;
        }

        .form-label {
            font-size: 13px;
            font-weight: 600;
            color: var(--text-muted);
            margin-bottom: 6px;
        }

        .form-control {
            border-radius: 12px;
            border: 1.5px solid #e2e8f0;
            padding: 12px 14px;
            font-size: 14px;
        }

        .form-control:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(16,185,129,0.15);
            outline: none;
        }

        /* ✅ PASSWORD TOGGLE */
        .password-input-wrapper {
            position: relative;
        }

        .password-toggle {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: var(--text-muted);
            cursor: pointer;
            padding: 5px;
        }
        
        .password-toggle:hover { color: var(--primary); }

        /* ✅ BUTTONS */
        .btn-submit {
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            color: white;
            border: none;
            border-radius: 12px;
            padding: 12px;
            font-weight: 700;
            width: 100%;
            margin-top: 15px;
            transition: 0.3s;
        }

        .btn-submit:hover { transform: translateY(-2px); box-shadow: 0 6px 20px rgba(16,185,129,0.3); }

        .btn-back {
            background: white;
            color: var(--text-muted);
            border: 1.5px solid #e2e8f0;
            border-radius: 12px;
            padding: 10px;
            font-weight: 600;
            width: 100%;
            margin-top: 12px;
            text-decoration: none;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: 0.3s;
        }

        .btn-back:hover { background: #f8fafc; border-color: #cbd5e1; color: var(--text); }

        /* ✅ LOGOUT BUTTON (DANGER) */
        .logout-section {
            margin-top: 15px;
            padding-top: 15px;
            border-top: 1px dashed #e2e8f0;
        }

        .btn-logout {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            background: rgba(239, 68, 68, 0.1);
            color: var(--danger);
            border: 1.5px solid rgba(239, 68, 68, 0.2);
            border-radius: 12px;
            padding: 12px;
            font-weight: 700;
            width: 100%;
            text-decoration: none;
            transition: 0.3s;
        }

        .btn-logout:hover {
            background: var(--danger);
            color: white;
            border-color: var(--danger);
        }

        /* ✅ ALERTS */
        .alert-custom {
            border-radius: 10px;
            border: none;
            padding: 12px;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 16px;
        }

        .alert-success { background: rgba(16,185,129,0.1); color: var(--primary-dark); }
        .alert-danger { background: rgba(239,68,68,0.1); color: var(--danger); }

        /* Info Row Style */
        .info-row {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid #f1f5f9;
        }
        .info-row:last-child { border-bottom: none; }
        .info-label { color: var(--text-muted); font-size: 13px; font-weight: 500; }
        .info-value { font-weight: 600; font-size: 14px; color: var(--text); }

        /* Upload Box */
        .upload-area {
            border: 2px dashed #cbd5e1;
            border-radius: 12px;
            padding: 20px;
            text-align: center;
            background: #f8fafc;
            cursor: pointer;
            transition: 0.3s;
        }
        .upload-area:hover { border-color: var(--primary); background: rgba(16,185,129,0.05); }
    </style>
</head>
<body>

    <div class="main-wrapper">
        <div class="outer-card">
            
            <!-- ✅ HEADER PROFILE -->
            <div class="profile-header">
                <div class="avatar-container">
                    <div class="avatar">
                        <?php if (!empty($siswa['foto_profil']) && file_exists("../uploads/foto_profil/$siswa[foto_profil]")): ?>
                            <img src="../uploads/foto_profil/<?php echo $siswa['foto_profil']; ?>" alt="Foto">
                        <?php else: ?>
                            <?php echo $initials; ?>
                        <?php endif; ?>
                    </div>
                    <label for="fotoInput" class="edit-avatar-btn" title="Ubah Foto">
                        <i class="fas fa-camera"></i>
                    </label>
                </div>
                <!-- Nama saja, tanpa NIS di header biar clean -->
                <h2 class="profile-name"><?php echo htmlspecialchars($nama); ?></h2>
            </div>

            <!-- ✅ TABS NAVIGATION -->
            <ul class="nav nav-tabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <a class="nav-link <?php echo $active_tab === 'profil' ? 'active' : ''; ?>" 
                       href="?tab=profil" role="tab">
                       <i class="fas fa-user me-2"></i>Data
                    </a>
                </li>
                <li class="nav-item" role="presentation">
                    <a class="nav-link <?php echo $active_tab === 'keamanan' ? 'active' : ''; ?>" 
                       href="?tab=keamanan" role="tab">
                       <i class="fas fa-shield-alt me-2"></i>Keamanan
                    </a>
                </li>
            </ul>

            <!-- ✅ NOTIFICATIONS -->
            <?php if (!empty($success)): ?>
            <div class="alert-custom alert-success">
                <i class="fas fa-check-circle"></i> <?php echo $success; ?>
            </div>
            <?php endif; ?>
            
            <?php if (!empty($error)): ?>
            <div class="alert-custom alert-danger">
                <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
            </div>
            <?php endif; ?>

            <!-- ✅ TAB CONTENT -->
            <div class="tab-content">
                
                <!-- TAB 1: DATA & FOTO -->
                <?php if ($active_tab === 'profil'): ?>
                    <!-- Info Data Siswa -->
                    <div class="mb-4">
                        <div class="info-row">
                            <span class="info-label">NIS</span>
                            <span class="info-value"><?php echo htmlspecialchars($nis); ?></span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Nama Lengkap</span>
                            <span class="info-value"><?php echo htmlspecialchars($nama); ?></span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Kelas</span>
                            <span class="info-value"><?php echo htmlspecialchars($kelas); ?></span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Jenis Kelamin</span>
                            <span class="info-value"><?php echo ($siswa['jenis_kelamin'] == 'L') ? 'Laki-laki' : 'Perempuan'; ?></span>
                        </div>
                    </div>

                    <!-- Form Upload Foto -->
                    <form method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                        <input type="file" name="foto_profil" id="fotoInput" accept="image/*" style="display: none;">
                        
                        <label class="form-label">Ganti Foto Profil</label>
                        <div class="upload-area" onclick="document.getElementById('fotoInput').click()">
                            <i class="fas fa-image" style="font-size: 24px; color: var(--text-muted); margin-bottom: 8px;"></i>
                            <div style="font-size: 14px; font-weight: 600;">Pilih Gambar</div>
                            <small style="color: var(--text-muted);">JPG, PNG (Max 2MB)</small>
                        </div>

                        <button type="submit" name="upload_foto" class="btn-submit">
                            <i class="fas fa-save me-2"></i>Simpan Foto
                        </button>
                    </form>

                    <a href="halaman_absen.php" class="btn-back">
                        <i class="fas fa-arrow-left"></i> Kembali ke Absensi
                    </a>

                    <!-- ✅ LOGOUT BUTTON -->
                    <div class="logout-section">
                        <a href="../auth/logout.php" class="btn-logout">
                            <i class="fas fa-sign-out-alt"></i> Keluar / Logout
                        </a>
                    </div>
                <?php endif; ?>

                <!-- TAB 2: KEAMANAN (PASSWORD) -->
                <?php if ($active_tab === 'keamanan'): ?>
                    <form method="POST">
                        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                        
                        <div class="mb-3">
                            <label class="form-label">Password Lama</label>
                            <input type="password" name="password_lama" class="form-control" 
                                   placeholder="Masukkan password saat ini" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Password Baru</label>
                            <div class="password-input-wrapper">
                                <input type="password" name="password_baru" id="passwordBaru" 
                                       class="form-control" placeholder="Minimal 8 karakter" required>
                                <button type="button" class="password-toggle" onclick="togglePassword('passwordBaru', this)">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                        </div>
                        
                        <div class="mb-4">
                            <label class="form-label">Konfirmasi Password</label>
                            <div class="password-input-wrapper">
                                <input type="password" name="konfirmasi_password" id="konfirmasiPassword" 
                                       class="form-control" placeholder="Ketik ulang password baru" required>
                                <button type="button" class="password-toggle" onclick="togglePassword('konfirmasiPassword', this)">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                        </div>

                        <button type="submit" name="ganti_password" class="btn-submit">
                            <i class="fas fa-save me-2"></i>Ubah Password
                        </button>
                    </form>

                    <a href="halaman_absen.php" class="btn-back">
                        <i class="fas fa-arrow-left"></i> Kembali ke Absensi
                    </a>

                    <!-- ✅ LOGOUT BUTTON -->
                    <div class="logout-section">
                        <a href="../auth/logout.php" class="btn-logout">
                            <i class="fas fa-sign-out-alt"></i> Keluar / Logout
                        </a>
                    </div>
                <?php endif; ?>

            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Toggle password visibility
        function togglePassword(inputId, btn) {
            const input = document.getElementById(inputId);
            const icon = btn.querySelector('i');
            
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        }

        // Auto-hide alert setelah 4 detik
        setTimeout(function() {
            const alerts = document.querySelectorAll('.alert-custom');
            alerts.forEach(function(alert) {
                alert.style.opacity = '0';
                alert.style.transform = 'translateY(-10px)';
                setTimeout(() => alert.remove(), 300);
            });
        }, 4000);
    </script>
</body>
</html>