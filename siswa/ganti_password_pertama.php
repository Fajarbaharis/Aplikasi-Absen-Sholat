<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
include '../config/koneksi.php';

// Proteksi: Harus login siswa DAN flag force_change = true
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'siswa' || !isset($_SESSION['force_password_change'])) {
    header("location: ../index.php");
    exit();
}

$id_siswa = $_SESSION['id_siswa'];
$error = '';
$success = '';

if (isset($_POST['update_password'])) {
    $username_baru = trim($_POST['username']);
    $password_baru = trim($_POST['password']);
    $konfir_baru = trim($_POST['konfir_password']);
    
    if (empty($username_baru) || empty($password_baru) || empty($konfir_baru)) {
        $error = "Semua field wajib diisi!";
    } elseif ($password_baru !== $konfir_baru) {
        $error = "Password dan Konfirmasi Password tidak sama!";
    } elseif (strlen($password_baru) < 5) {
        $error = "Password minimal 5 karakter!";
    } else {
        // Cek username duplikat
        $cek_username = mysqli_query($koneksi, "SELECT id FROM tb_siswa WHERE username='$username_baru' AND id!='$id_siswa'");
        if (mysqli_num_rows($cek_username) > 0) {
            $error = "Username sudah digunakan siswa lain!";
        } else {
            $hash = password_hash($password_baru, PASSWORD_DEFAULT);
            $update = mysqli_query($koneksi, "
                UPDATE tb_siswa 
                SET password='$hash', username='$username_baru', first_login=0 
                WHERE id='$id_siswa'
            ");
            
            if ($update) {
                $_SESSION['force_password_change'] = false;
                $_SESSION['login_message'] = "Password berhasil diubah! Silakan gunakan password baru.";
                
                // Hapus cookie remember me lama (keamanan)
                if (isset($_COOKIE['remember_irma_token'])) {
                    setcookie('remember_irma_token', '', time() - 3600, '/');
                    $token_hash = hash('sha256', $_COOKIE['remember_irma_token']);
                    mysqli_query($koneksi, "DELETE FROM tb_remember_tokens WHERE token_hash = '$token_hash'");
                }
                
                header("location: halaman_absen.php");
                exit();
            } else {
                $error = "Gagal mengubah password.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ganti Password Pertama - IRMA</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .auth-wrapper {
            width: 100%;
            max-width: 450px;
            padding: 20px;
        }
        .glass-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
        }
        .auth-header {
            text-align: center;
            margin-bottom: 30px;
        }
        .auth-logo {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, #10b981, #059669);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            color: white;
            font-size: 32px;
        }
        .auth-header h3 {
            color: #1e293b;
            font-weight: 700;
            margin-bottom: 5px;
        }
        .auth-header p {
            color: #64748b;
            font-size: 14px;
            margin: 0;
        }
        .form-floating label {
            color: #64748b;
        }
        .btn-primary-custom {
            background: linear-gradient(135deg, #10b981, #059669);
            border: none;
            border-radius: 10px;
            padding: 12px;
            font-weight: 600;
            color: white;
        }
        .btn-primary-custom:hover {
            background: linear-gradient(135deg, #059669, #047857);
            transform: translateY(-2px);
            transition: 0.3s;
        }
        .alert {
            border-radius: 10px;
            border: none;
        }
    </style>
</head>
<body>
    <div class="auth-wrapper">
        <div class="glass-card">
            <div class="auth-header">
                <div class="auth-logo"><i class="fas fa-key"></i></div>
                <h3>Wajib Ganti Password</h3>
                <p>Selamat datang! Demi keamanan, silakan ubah password default Anda.</p>
            </div>
            
            <?php if ($error): ?>
            <div class="alert alert-danger py-2"><?php echo $error; ?></div>
            <?php endif; ?>

            <form method="POST">
                <div class="form-floating mb-3">
                    <input type="text" name="username" class="form-control" id="username" placeholder="Username Baru" required value="<?php echo $_SESSION['nama']; ?>">
                    <label for="username"><i class="fas fa-user me-2"></i>Username Baru</label>
                    <small class="text-muted">Username ini akan digunakan untuk login selanjutnya</small>
                </div>
                <div class="form-floating mb-3">
                    <input type="password" name="password" class="form-control" id="password" placeholder="Password Baru" required>
                    <label for="password"><i class="fas fa-lock me-2"></i>Password Baru</label>
                </div>
                <div class="form-floating mb-4">
                    <input type="password" name="konfir_password" class="form-control" id="konfir_password" placeholder="Konfirmasi Password" required>
                    <label for="konfir_password"><i class="fas fa-check-double me-2"></i>Konfirmasi Password</label>
                </div>
                <button type="submit" name="update_password" class="btn btn-primary-custom w-100">
                    Simpan & Masuk <i class="fas fa-arrow-right ms-2"></i>
                </button>
            </form>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>