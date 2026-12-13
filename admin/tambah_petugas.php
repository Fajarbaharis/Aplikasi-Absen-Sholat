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

// Proses tambah petugas
if (isset($_POST['tambah_petugas'])) {
    $username = trim($_POST['username']);
    $nama = trim($_POST['nama']);
    $jurusan = trim($_POST['jurusan_tanggung_jawab']);
    $password = trim($_POST['password']);
    $level = 'petugas';
    
    if (empty($username) || empty($nama) || empty($jurusan) || empty($password)) {
        $error = "❌ Semua field wajib diisi!";
    } elseif (strlen($password) < 5) {
        $error = "❌ Password minimal 5 karakter!";
    } else {
        $cek = mysqli_query($koneksi, "SELECT * FROM tb_petugas WHERE username='$username'");
        if (mysqli_num_rows($cek) > 0) {
            $error = "❌ Username sudah digunakan petugas lain!";
        } else {
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            $nip_query = mysqli_query($koneksi, "SELECT MAX(id) as max_id FROM tb_petugas");
            $nip_data = mysqli_fetch_assoc($nip_query);
            $next_nip = 'P' . str_pad(($nip_data['max_id'] ?? 0) + 1, 3, '0', STR_PAD_LEFT);
            
            $insert = mysqli_query($koneksi, "
                INSERT INTO tb_petugas (nip, username, nama, jurusan_tanggung_jawab, level, password)
                VALUES ('$next_nip', '$username', '$nama', '$jurusan', '$level', '$password_hash')
            ");
            
            if ($insert) {
                $success = "✅ Petugas berhasil ditambahkan!<br><small>NIP: $next_nip</small>";
                $_POST = array();
            } else {
                $error = "❌ Gagal menambahkan petugas.";
            }
        }
    }
}

$jurusan_list = ['RPL', 'TKJ', 'AKL', 'MPLB', 'DKV', 'TPM', 'TL', 'KL', 'TO', 'PS'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Petugas - IRMA</title>
    
    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Sidebar CSS -->
    <link rel="stylesheet" href="../assets/css/sidebar.css">
    
    <style>
        /* ========== MAIN CONTENT - OVERLAY STYLE ========== */
        .main-content {
            margin-left: 70px !important;
            padding: 25px;
            background-color: #f5f5f5;
            transition: none !important;
        }

        /* ========== HEADER CARD ========== */
        .header-card {
            background: white;
            border-radius: 15px;
            padding: 25px 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            margin-bottom: 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
        }

        .header-card h1 {
            font-size: 24px;
            font-weight: 700;
            color: #1e293b;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .header-card .subtitle {
            color: #64748b;
            font-size: 14px;
            margin-top: 5px;
        }

        .user-menu {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .user-avatar {
            width: 45px;
            height: 45px;
            background: linear-gradient(135deg, #10b981, #059669);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            font-size: 18px;
        }

        .user-details {
            text-align: right;
        }

        .user-details .name {
            font-weight: 600;
            color: #1e293b;
            font-size: 14px;
        }

        .user-details .role {
            color: #64748b;
            font-size: 12px;
        }

        /* ========== FORM CARD ========== */
        .form-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 2px 15px rgba(0,0,0,0.1);
            border: none;
            overflow: hidden;
        }

        .form-card .card-header {
            background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
            color: #1e293b;
            border-bottom: 2px solid #e2e8f0;
            padding: 20px 30px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .form-card .card-body {
            padding: 30px;
        }

        /* ========== FORM ELEMENTS ========== */
        .form-label {
            font-weight: 600;
            color: #1e293b;
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .form-label .required {
            color: #ef4444;
        }

        .form-control, .form-select {
            border-radius: 10px;
            border: 1px solid #e2e8f0;
            padding: 12px 15px;
            font-size: 14px;
        }

        .form-control:focus, .form-select:focus {
            border-color: #10b981;
            box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.1);
        }

        .form-text {
            font-size: 12px;
            color: #64748b;
            margin-top: 6px;
        }

        /* ========== PASSWORD INPUT ========== */
        .password-input-group {
            position: relative;
        }

        .password-toggle {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: #64748b;
            cursor: pointer;
            padding: 5px;
        }

        .password-toggle:hover {
            color: #10b981;
        }

        /* ========== INFO BOX ========== */
        .info-box {
            background: linear-gradient(135deg, #eff6ff 0%, #dbeafe 100%);
            border-left: 4px solid #3b82f6;
            border-radius: 10px;
            padding: 15px 20px;
            margin-bottom: 25px;
        }

        .info-box i {
            color: #3b82f6;
        }

        .info-box strong {
            color: #1e40af;
        }

        /* ========== BUTTONS ========== */
        .btn-action {
            padding: 12px 24px;
            font-weight: 600;
            border-radius: 10px;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-save {
            background: linear-gradient(135deg, #10b981, #059669);
            color: white;
            border: none;
        }

        .btn-save:hover {
            background: linear-gradient(135deg, #059669, #047857);
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3);
        }

        .btn-back {
            background: white;
            color: #64748b;
            border: 1px solid #e2e8f0;
        }

        .btn-back:hover {
            background: #f8fafc;
            color: #1e293b;
            border-color: #cbd5e1;
        }

        /* ========== ALERTS ========== */
        .alert {
            border-radius: 10px;
            border: none;
            padding: 15px 20px;
        }

        /* ========== RESPONSIVE ========== */
        @media (max-width: 768px) {
            .main-content {
                padding: 1rem;
                margin-left: 70px !important;
            }

            .header-card {
                flex-direction: column;
                text-align: center;
            }

            .user-menu {
                flex-direction: column;
            }

            .user-details {
                text-align: center;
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
        <div class="header-card">
            <div>
                <h1><i class="fas fa-user-plus" style="color: #10b981;"></i> Tambah Petugas</h1>
                <p class="subtitle">Tambahkan petugas pembimbing baru</p>
            </div>
            <div class="user-menu">
                <div class="user-details">
                    <div class="name"><?php echo htmlspecialchars($_SESSION['nama'] ?? 'Admin'); ?></div>
                    <div class="role">Administrator</div>
                </div>
                <div class="user-avatar">
                    <?php echo strtoupper(substr($_SESSION['nama'] ?? 'A', 0, 1)); ?>
                </div>
            </div>
        </div>

        <div class="container-fluid p-0">
            <!-- Notifikasi -->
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

            <!-- Form Card -->
            <div class="form-card">
                <div class="card-header">
                    <i class="fas fa-user-tie" style="color: #10b981;"></i>
                    <span>Form Data Petugas</span>
                </div>
                <div class="card-body">
                    <!-- Info Box -->
                    <div class="info-box">
                        <i class="fas fa-info-circle me-2"></i>
                        <strong>Informasi:</strong> NIP akan dibuat otomatis (format: P001, P002, dst.) setelah data disimpan.
                        Username harus unik dan tidak boleh sama dengan petugas lain.
                    </div>

                    <form method="POST">
                        <div class="row">
                            <!-- Left Column -->
                            <div class="col-lg-6">
                                <!-- Username -->
                                <div class="mb-4">
                                    <label class="form-label">
                                        <i class="fas fa-user-tag" style="color: #10b981;"></i>
                                        Username <span class="required">*</span>
                                    </label>
                                    <input type="text" name="username" class="form-control" 
                                        placeholder="Contoh: petugas_rpl"
                                        value="<?php echo $_POST['username'] ?? ''; ?>" 
                                        required>
                                    <div class="form-text">
                                        <i class="fas fa-info-circle me-1"></i>Username untuk login (unik, tidak boleh sama)
                                    </div>
                                </div>

                                <!-- Nama -->
                                <div class="mb-4">
                                    <label class="form-label">
                                        <i class="fas fa-user" style="color: #10b981;"></i>
                                        Nama Lengkap <span class="required">*</span>
                                    </label>
                                    <input type="text" name="nama" class="form-control" 
                                        placeholder="Contoh: Ahmad Fauzi"
                                        value="<?php echo $_POST['nama'] ?? ''; ?>" 
                                        required>
                                    <div class="form-text">
                                        <i class="fas fa-info-circle me-1"></i>Gunakan nama lengkap sesuai KTP
                                    </div>
                                </div>
                            </div>

                            <!-- Right Column -->
                            <div class="col-lg-6">
                                <!-- Jurusan -->
                                <div class="mb-4">
                                    <label class="form-label">
                                        <i class="fas fa-graduation-cap" style="color: #10b981;"></i>
                                        Jurusan Tanggung Jawab <span class="required">*</span>
                                    </label>
                                    <select name="jurusan_tanggung_jawab" class="form-select" required>
                                        <option value="">-- Pilih Jurusan --</option>
                                        <?php foreach ($jurusan_list as $j): ?>
                                        <option value="<?php echo $j; ?>" 
                                            <?php echo (($_POST['jurusan_tanggung_jawab'] ?? '') == $j) ? 'selected' : ''; ?>>
                                            <?php echo $j; ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <div class="form-text">
                                        <i class="fas fa-info-circle me-1"></i>Jurusan yang akan dibimbing petugas ini
                                    </div>
                                </div>

                                <!-- Password -->
                                <div class="mb-4">
                                    <label class="form-label">
                                        <i class="fas fa-lock" style="color: #10b981;"></i>
                                        Password <span class="required">*</span>
                                    </label>
                                    <div class="password-input-group">
                                        <input type="password" name="password" id="passwordInput" 
                                            class="form-control" placeholder="Minimal 5 karakter" required>
                                        <button type="button" class="password-toggle" onclick="togglePassword()">
                                            <i class="fas fa-eye" id="toggleIcon"></i>
                                        </button>
                                    </div>
                                    <div class="form-text">
                                        <i class="fas fa-shield-alt me-1"></i>Minimal 5 karakter, akan di-hash untuk keamanan
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Buttons -->
                        <div class="d-flex gap-3 justify-content-end mt-4">
                            <a href="kelola_petugas.php" class="btn btn-action btn-back">
                                <i class="fas fa-arrow-left"></i> Batal
                            </a>
                            <button type="submit" name="tambah_petugas" class="btn btn-action btn-save">
                                <i class="fas fa-save"></i> Simpan Data
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </main>

    <script>
        // Toggle password visibility
        function togglePassword() {
            const passwordInput = document.getElementById('passwordInput');
            const toggleIcon = document.getElementById('toggleIcon');
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                toggleIcon.classList.remove('fa-eye');
                toggleIcon.classList.add('fa-eye-slash');
            } else {
                passwordInput.type = 'password';
                toggleIcon.classList.remove('fa-eye-slash');
                toggleIcon.classList.add('fa-eye');
            }
        }

        // Auto-hide alerts setelah 5 detik
        setTimeout(function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(function(alert) {
                alert.classList.remove('show');
                setTimeout(function() {
                    alert.style.display = 'none';
                }, 500);
            });
        }, 5000);
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>