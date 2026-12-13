<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
if (!isset($_SESSION['status']) || $_SESSION['role'] !== 'admin') {
    header("location:../index.php");
    exit();
}
include '../config/koneksi.php';
include '../config/kelas_list.php';

$success = '';
$error = '';

// Proses tambah siswa
if (isset($_POST['tambah_siswa'])) {
    $nis = mysqli_real_escape_string($koneksi, $_POST['nis']);
    $nama = mysqli_real_escape_string($koneksi, $_POST['nama']);
    $kelas = mysqli_real_escape_string($koneksi, $_POST['kelas']);
    $jenis_kelamin = $_POST['jenis_kelamin'];
    $password = $_POST['password'];
    
    if (empty($nis) || empty($nama) || empty($kelas) || empty($jenis_kelamin)) {
        $error = "❌ Semua field wajib diisi!";
    } else {
        $cek = mysqli_query($koneksi, "SELECT * FROM tb_siswa WHERE nis='$nis'");
        if (mysqli_num_rows($cek) > 0) {
            $error = "❌ NIS sudah terdaftar!";
        } else {
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            $insert = mysqli_query($koneksi, "
                INSERT INTO tb_siswa (nis, nama, kelas, jenis_kelamin, password)
                VALUES ('$nis', '$nama', '$kelas', '$jenis_kelamin', '$password_hash')
            ");
            if ($insert) {
                $success = "✅ Siswa berhasil ditambahkan!";
                $_POST = array();
            } else {
                $error = "❌ Gagal menambahkan siswa.";
            }
        }
    }
}

// Process kelas data
$jurusan_list = [];
$kelas_by_jurusan = [];
if (isset($daftar_kelas) && is_array($daftar_kelas)) {
    foreach ($daftar_kelas as $tingkat => $jurusan_array) {
        if (is_array($jurusan_array)) {
            foreach ($jurusan_array as $jurusan => $kelas_array) {
                if (is_array($kelas_array)) {
                    if (!in_array($jurusan, $jurusan_list)) {
                        $jurusan_list[] = $jurusan;
                    }
                    if (!isset($kelas_by_jurusan[$jurusan])) {
                        $kelas_by_jurusan[$jurusan] = [];
                    }
                    foreach ($kelas_array as $kelas) {
                        $full_kelas = $tingkat . ' ' . $kelas;
                        if (!in_array($full_kelas, $kelas_by_jurusan[$jurusan])) {
                            $kelas_by_jurusan[$jurusan][] = $full_kelas;
                        }
                    }
                }
            }
        }
    }
    sort($jurusan_list);
    foreach ($kelas_by_jurusan as $j => $k) {
        sort($kelas_by_jurusan[$j]);
    }
}

if (empty($jurusan_list)) {
    $jurusan_list = ['RPL', 'TKJ', 'AKL'];
    $kelas_by_jurusan = [
        'RPL' => ['X RPL 1', 'X RPL 2', 'XI RPL 1', 'XI RPL 2', 'XII RPL 1', 'XII RPL 2'],
        'TKJ' => ['X TKJ 1', 'X TKJ 2', 'XI TKJ 1', 'XI TKJ 2', 'XII TKJ 1', 'XII TKJ 2'],
        'AKL' => ['X AKL 1', 'X AKL 2', 'XI AKL 1', 'XI AKL 2', 'XII AKL 1', 'XII AKL 2']
    ];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Siswa - IRMA</title>
    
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

        /* ========== RADIO GROUP ========== */
        .radio-group {
            display: flex;
            gap: 20px;
            padding: 10px 0;
        }

        .radio-option {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 12px 20px;
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            cursor: pointer;
            transition: all 0.3s;
            flex: 1;
        }

        .radio-option:hover {
            border-color: #10b981;
            background: rgba(16, 185, 129, 0.05);
        }

        .radio-option input[type="radio"] {
            width: 18px;
            height: 18px;
            cursor: pointer;
        }

        .radio-option input[type="radio"]:checked + span {
            color: #10b981;
            font-weight: 600;
        }

        .radio-option:has(input:checked) {
            border-color: #10b981;
            background: rgba(16, 185, 129, 0.1);
        }

        .radio-option i {
            font-size: 20px;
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

        /* ========== STEP INDICATOR ========== */
        .step-indicator {
            display: flex;
            justify-content: space-between;
            margin-bottom: 30px;
            position: relative;
        }

        .step-indicator::before {
            content: '';
            position: absolute;
            top: 20px;
            left: 0;
            right: 0;
            height: 2px;
            background: #e2e8f0;
            z-index: 0;
        }

        .step {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 8px;
            position: relative;
            z-index: 1;
            flex: 1;
        }

        .step-number {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: #e2e8f0;
            color: #64748b;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            transition: all 0.3s;
        }

        .step.active .step-number {
            background: linear-gradient(135deg, #10b981, #059669);
            color: white;
        }

        .step-label {
            font-size: 12px;
            color: #64748b;
            font-weight: 500;
        }

        .step.active .step-label {
            color: #10b981;
            font-weight: 600;
        }

        /* ========== HIDDEN SECTION ========== */
        #kelas_container {
            display: none;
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

            .radio-group {
                flex-direction: column;
            }

            .step-indicator {
                display: none;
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
                <h1><i class="fas fa-user-plus" style="color: #10b981;"></i> Tambah Siswa</h1>
                <p class="subtitle">Tambahkan siswa baru ke sistem</p>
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
                    <i class="fas fa-user-graduate" style="color: #10b981;"></i>
                    <span>Form Data Siswa</span>
                </div>
                <div class="card-body">
                    <!-- Step Indicator -->
                    <div class="step-indicator">
                        <div class="step active">
                            <div class="step-number">1</div>
                            <div class="step-label">Data Pribadi</div>
                        </div>
                        <div class="step active">
                            <div class="step-number">2</div>
                            <div class="step-label">Jurusan & Kelas</div>
                        </div>
                        <div class="step active">
                            <div class="step-number">3</div>
                            <div class="step-label">Akun</div>
                        </div>
                    </div>

                    <form method="POST">
                        <div class="row">
                            <!-- Left Column -->
                            <div class="col-lg-6">
                                <!-- NIS -->
                                <div class="mb-4">
                                    <label class="form-label">
                                        <i class="fas fa-id-card" style="color: #10b981;"></i>
                                        NIS <span class="required">*</span>
                                    </label>
                                    <input type="text" name="nis" class="form-control" 
                                        placeholder="Contoh: 1001"
                                        value="<?php echo $_POST['nis'] ?? ''; ?>" 
                                        required>
                                    <div class="form-text">
                                        <i class="fas fa-info-circle me-1"></i>Nomor Induk Siswa (unik, tidak boleh sama)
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
                                        <i class="fas fa-info-circle me-1"></i>Gunakan nama lengkap sesuai ijazah
                                    </div>
                                </div>

                                <!-- Jenis Kelamin -->
                                <div class="mb-4">
                                    <label class="form-label">
                                        <i class="fas fa-venus-mars" style="color: #10b981;"></i>
                                        Jenis Kelamin <span class="required">*</span>
                                    </label>
                                    <div class="radio-group">
                                        <label class="radio-option">
                                            <input type="radio" name="jenis_kelamin" value="L" 
                                                <?php echo (($_POST['jenis_kelamin'] ?? '') == 'L') ? 'checked' : ''; ?> 
                                                required>
                                            <i class="fas fa-male" style="color: #3b82f6;"></i>
                                            <span>Laki-laki</span>
                                        </label>
                                        <label class="radio-option">
                                            <input type="radio" name="jenis_kelamin" value="P" 
                                                <?php echo (($_POST['jenis_kelamin'] ?? '') == 'P') ? 'checked' : ''; ?> 
                                                required>
                                            <i class="fas fa-female" style="color: #ec4899;"></i>
                                            <span>Perempuan</span>
                                        </label>
                                    </div>
                                </div>
                            </div>

                            <!-- Right Column -->
                            <div class="col-lg-6">
                                <!-- Jurusan -->
                                <div class="mb-4">
                                    <label class="form-label">
                                        <i class="fas fa-graduation-cap" style="color: #10b981;"></i>
                                        Jurusan <span class="required">*</span>
                                    </label>
                                    <select name="jurusan" id="jurusan" class="form-select" 
                                        onchange="showKelas()" required>
                                        <option value="">-- Pilih Jurusan --</option>
                                        <?php foreach ($jurusan_list as $j): ?>
                                        <option value="<?php echo $j; ?>" 
                                            <?php echo (($_POST['jurusan'] ?? '') == $j) ? 'selected' : ''; ?>>
                                            <?php echo $j; ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <div class="form-text">
                                        <i class="fas fa-info-circle me-1"></i>Pilih jurusan terlebih dahulu
                                    </div>
                                </div>

                                <!-- Kelas -->
                                <div class="mb-4" id="kelas_container">
                                    <label class="form-label">
                                        <i class="fas fa-chalkboard-teacher" style="color: #10b981;"></i>
                                        Kelas <span class="required">*</span>
                                    </label>
                                    <select name="kelas" id="kelas" class="form-select" required>
                                        <option value="">-- Pilih Kelas --</option>
                                    </select>
                                    <div class="form-text">
                                        <i class="fas fa-info-circle me-1"></i>Pilih kelas sesuai jurusan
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
                                            class="form-control" value="12345" required>
                                        <button type="button" class="password-toggle" onclick="togglePassword()">
                                            <i class="fas fa-eye" id="toggleIcon"></i>
                                        </button>
                                    </div>
                                    <div class="form-text">
                                        <i class="fas fa-info-circle me-1"></i>Default: 12345 (siswa bisa ganti nanti)
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Info Box -->
                        <div class="alert alert-info mb-4" style="background: linear-gradient(135deg, #eff6ff 0%, #dbeafe 100%); border-left: 4px solid #3b82f6;">
                            <i class="fas fa-info-circle me-2" style="color: #3b82f6;"></i>
                            <strong>Informasi:</strong> Siswa akan login menggunakan NIS dan password yang Anda tentukan. 
                            Pastikan NIS unik dan tidak digunakan siswa lain.
                        </div>

                        <!-- Buttons -->
                        <div class="d-flex gap-3 justify-content-end">
                            <a href="kelola_siswa.php" class="btn btn-action btn-back">
                                <i class="fas fa-arrow-left"></i> Batal
                            </a>
                            <button type="submit" name="tambah_siswa" class="btn btn-action btn-save">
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

        // Kelas data from PHP
        const kelasData = <?php echo json_encode($kelas_by_jurusan); ?>;

        // Show kelas based on jurusan
        function showKelas() {
            const jurusan = document.getElementById('jurusan').value;
            const kelasSelect = document.getElementById('kelas');
            const kelasContainer = document.getElementById('kelas_container');
            
            kelasSelect.innerHTML = '<option value="">-- Pilih Kelas --</option>';
            
            if (jurusan && kelasData[jurusan]) {
                kelasContainer.style.display = 'block';
                kelasData[jurusan].forEach(function(kelas) {
                    const option = document.createElement('option');
                    option.value = kelas;
                    option.textContent = kelas;
                    <?php if (isset($_POST['kelas'])): ?>
                    if (kelas === '<?php echo addslashes($_POST['kelas']); ?>') {
                        option.selected = true;
                    }
                    <?php endif; ?>
                    kelasSelect.appendChild(option);
                });
            } else {
                kelasContainer.style.display = 'none';
                kelasSelect.value = '';
            }
        }

        // Initialize on page load
        document.addEventListener('DOMContentLoaded', function() {
            const jurusan = document.getElementById('jurusan').value;
            if (jurusan) {
                showKelas();
            }

            // Auto-hide alerts
            setTimeout(function() {
                const alerts = document.querySelectorAll('.alert');
                alerts.forEach(function(alert) {
                    alert.classList.remove('show');
                    setTimeout(function() {
                        alert.style.display = 'none';
                    }, 500);
                });
            }, 5000);
        });
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>