<?php
session_start();
include '../config/koneksi.php';

$username = mysqli_real_escape_string($koneksi, $_POST['username']);
$password = $_POST['password'];
$remember_me = isset($_POST['remember_me']);

function redirectWithError($pesan) {
    $_SESSION['login_error'] = $pesan;
    header("location: ../index.php");
    exit();
}

// 1. CEK TABEL SISWA (Login dengan NIS atau Username)
$query_siswa = mysqli_query($koneksi, "SELECT * FROM tb_siswa WHERE nis='$username' OR username='$username'");
if (mysqli_num_rows($query_siswa) > 0) {
    $data = mysqli_fetch_assoc($query_siswa);
    if (password_verify($password, $data['password']) || $password === $data['password']) {
        // Auto-hash jika password masih plain
        if ($password === $data['password']) {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            mysqli_query($koneksi, "UPDATE tb_siswa SET password='$hashed' WHERE nis='$data[nis]'");
        }
        
        $_SESSION['id_siswa'] = $data['id'];
        $_SESSION['nama'] = $data['nama'];
        $_SESSION['nis'] = $data['nis'];
        $_SESSION['role'] = "siswa";
        $_SESSION['status'] = "login";
        
        // CEK FIRST LOGIN
        if ($data['first_login'] == 1) {
            $_SESSION['force_password_change'] = true;
            header("location: ../siswa/ganti_password_pertama.php");
            exit();
        }
        
        // FITUR REMEMBER ME
        if ($remember_me) {
            $token = bin2hex(random_bytes(32));
            $token_hash = hash('sha256', $token);
            $expires_at = date('Y-m-d H:i:s', strtotime('+30 days'));
            
            // Simpan ke DB
            mysqli_query($koneksi, "INSERT INTO tb_remember_tokens (user_id, token_hash, expires_at) VALUES ('{$data['id']}', '$token_hash', '$expires_at')");
            
            // Set Cookie
            setcookie('remember_irma_token', $token, [
                'expires' => time() + (30 * 24 * 60 * 60),
                'path' => '/',
                'domain' => '',
                'secure' => false,
                'httponly' => true,
                'samesite' => 'Strict'
            ]);
        }
        
        header("location: ../siswa/halaman_absen.php");
        exit();
    }
}

// 2. CEK ADMIN
$query_admin = mysqli_query($koneksi, "SELECT * FROM tb_user WHERE username='$username'");
if (mysqli_num_rows($query_admin) > 0) {
    $data = mysqli_fetch_assoc($query_admin);
    if (password_verify($password, $data['password']) || $password === $data['password']) {
        if ($password === $data['password']) {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            mysqli_query($koneksi, "UPDATE tb_user SET password='$hashed' WHERE username='$username'");
        }
        $_SESSION['role'] = "admin";
        $_SESSION['username'] = $username;
        $_SESSION['status'] = "login";
        header("location: ../admin/dashboard_admin.php");
        exit();
    }
}

// 3. CEK PETUGAS
$query_petugas = mysqli_query($koneksi, "SELECT * FROM tb_petugas WHERE username='$username'");
if (mysqli_num_rows($query_petugas) > 0) {
    $data = mysqli_fetch_assoc($query_petugas);
    if (password_verify($password, $data['password']) || $password === $data['password']) {
        if ($password === $data['password']) {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            mysqli_query($koneksi, "UPDATE tb_petugas SET password='$hashed' WHERE username='$username'");
        }
        $_SESSION['role'] = "petugas";
        $_SESSION['nama'] = $data['nama'];
        $_SESSION['id_petugas'] = $data['id'];
        $_SESSION['jurusan_tj'] = $data['jurusan_tanggung_jawab'];
        $_SESSION['status'] = "login";
        header("location: ../petugas/dashboard_petugas.php");
        exit();
    }
}

redirectWithError("Username atau password salah!");
?>