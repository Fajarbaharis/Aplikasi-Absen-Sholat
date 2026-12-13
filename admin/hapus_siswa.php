<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
if ($_SESSION['status'] != "login" || $_SESSION['level'] != "admin") {
    header("location:../index.php");
    exit();
}
include '../config/koneksi.php';

$id = $_GET['id'] ?? '';
if(empty($id)){
    header("location:kelola_siswa.php");
    exit();
}

// Hapus siswa (absensi ikut terhapus karena ON DELETE CASCADE)
$q = mysqli_query($koneksi, "DELETE FROM tb_siswa WHERE id='$id'");

if($q){
    header("location:kelola_siswa.php?pesan=Siswa berhasil dihapus");
} else {
    echo "<script>alert('❌ Gagal menghapus: " . mysqli_error($koneksi) . "');window.location='kelola_siswa.php';</script>";
}
?>