<?php
session_start();
include '../config/koneksi.php';

// Hapus Cookie Remember Me jika ada
if (isset($_COOKIE['remember_irma_token'])) {
    $token = $_COOKIE['remember_irma_token'];
    $token_hash = hash('sha256', $token);
    
    // Hapus dari Database
    mysqli_query($koneksi, "DELETE FROM tb_remember_tokens WHERE token_hash = '$token_hash'");
    
    // Hapus Cookie dari Browser
    setcookie('remember_irma_token', '', [
        'expires' => time() - 3600,
        'path' => '/',
        'domain' => '',
        'secure' => false,
        'httponly' => true,
        'samesite' => 'Strict'
    ]);
}

// Set pesan logout
$_SESSION['logout_message'] = "Anda berhasil logout dari sistem.";

session_destroy();
header("location: ../index.php");
exit();
?>