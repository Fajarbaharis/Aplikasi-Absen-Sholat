<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
if (!isset($_SESSION['status']) || $_SESSION['role'] !== 'admin') {
    header("location:../index.php");
    exit();
}
include '../config/koneksi.php';

if (isset($_POST['nip'])) {
    $nip = $_POST['nip'];
    $nama = $_POST['nama'];
    $username = $_POST['username'];
    $password = $_POST['password'];
    $jurusan = $_POST['jurusan'];

    // Cek NIP duplikat
    $cek_nip = mysqli_query($koneksi, "SELECT * FROM tb_petugas WHERE nip='$nip'");
    if (mysqli_num_rows($cek_nip) > 0) {
        echo "<script>alert('NIP sudah terdaftar!');window.location='kelola_petugas.php';</script>";
        exit();
    }

    // Cek username duplikat
    $cek_user = mysqli_query($koneksi, "SELECT * FROM tb_petugas WHERE username='$username'");
    if (mysqli_num_rows($cek_user) > 0) {
        echo "<script>alert('Username sudah terdaftar!');window.location='kelola_petugas.php';</script>";
        exit();
    }

    // Insert
    $q = mysqli_query($koneksi, "INSERT INTO tb_petugas (nip, nama, username, password, jurusan_tanggung_jawab, level) VALUES ('$nip', '$nama', '$username', '$password', '$jurusan', 'petugas')");
    
    if ($q) {
        header("location:kelola_petugas.php?pesan=Petugas berhasil ditambahkan");
    } else {
        echo "<script>alert('Gagal: " . mysqli_error($koneksi) . "');window.location='kelola_petugas.php';</script>";
    }
} else {
    header("location:kelola_petugas.php");
}
?>