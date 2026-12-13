<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
if (!isset($_SESSION['status']) || $_SESSION['role'] !== 'admin') {
    header("location:../index.php");
    exit();
}
include '../config/koneksi.php';

$id = $_GET['id'] ?? '';
if (!empty($id)) {
    mysqli_query($koneksi, "DELETE FROM tb_petugas WHERE id='$id'");
    header("location:kelola_petugas.php?pesan=Petugas berhasil dihapus");
} else {
    header("location:kelola_petugas.php");
}
?>