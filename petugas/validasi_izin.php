<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

// ✅ INCLUDE KONEKSI DI SINI (WAJIB!)
include '../config/koneksi.php';

// Validasi session
if (!isset($_SESSION['status']) || $_SESSION['role'] !== 'petugas') {
    header("location:../index.php");
    exit();
}

$id_petugas = $_SESSION['id_petugas'] ?? '';
$jurusan_tj = $_SESSION['jurusan_tanggung_jawab'] ?? '';
$success = '';
$error = '';

// Proses validasi
if (isset($_POST['action'])) {
    $id_laporan = mysqli_real_escape_string($koneksi, $_POST['id_laporan']);
    $action = mysqli_real_escape_string($koneksi, $_POST['action']);
    $siswa_id = mysqli_real_escape_string($koneksi, $_POST['siswa_id']);
    $tanggal = mysqli_real_escape_string($koneksi, $_POST['tanggal']);
    $jenis = mysqli_real_escape_string($koneksi, $_POST['jenis']);
    
    if ($action == 'setuju') {
        mysqli_query($koneksi, "UPDATE tb_laporan_izin SET status='Disetujui', diproses_oleh='$id_petugas', diproses_pada=NOW() WHERE id='$id_laporan'");
        mysqli_query($koneksi, "INSERT INTO tb_absensi (siswa_id, tanggal, waktu, status, keterangan, lokasi_valid, divalidasi_oleh, divalidasi_pada) VALUES ('$siswa_id', '$tanggal', NOW(), '$jenis', NULL, 'Tidak', '$id_petugas', NOW())");
        $success = "✅ Laporan disetujui. Status absensi updated.";
    } else {
        mysqli_query($koneksi, "UPDATE tb_laporan_izin SET status='Ditolak', diproses_oleh='$id_petugas', diproses_pada=NOW() WHERE id='$id_laporan'");
        $success = "✅ Laporan ditolak.";
    }
}

// Ambil laporan pending
$query_pending = mysqli_query($koneksi, "
    SELECT l.*, s.nama, s.kelas
    FROM tb_laporan_izin l
    JOIN tb_siswa s ON l.siswa_id = s.id
    WHERE l.status = 'Pending'
    AND s.kelas LIKE '%$jurusan_tj%'
    ORDER BY l.created_at ASC
");

$badge_count = mysqli_num_rows($query_pending);

// Ambil riwayat
$query_riwayat = mysqli_query($koneksi, "
    SELECT l.*, s.nama, s.kelas
    FROM tb_laporan_izin l
    JOIN tb_siswa s ON l.siswa_id = s.id
    WHERE l.status != 'Pending'
    AND s.kelas LIKE '%$jurusan_tj%'
    ORDER BY l.diproses_pada DESC
    LIMIT 10
");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Validasi Izin - Petugas</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/sidebar_petugas.css">
    <style>
        .main-content { margin-left: 70px; padding: 20px; transition: none; min-height: 100vh; background: #f5f5f5; }
        .card { border-radius: 15px; box-shadow: 0 2px 15px rgba(0,0,0,0.1); border: none; margin-bottom: 20px; }
        .card-header { background: linear-gradient(135deg, #17a2b8, #138496); color: white; border-radius: 15px 15px 0 0 !important; padding: 20px; }
        .table thead { background-color: #17a2b8; color: white; }
        .badge-pending { background-color: #ffc107; color: #000; }
        .badge-disetujui { background-color: #28a745; }
        .badge-ditolak { background-color: #dc3545; }
        .alert { border-radius: 10px; border: none; }
        @media (max-width: 768px) { .main-content { margin-left: 70px; } }
    </style>
</head>
<body>
    <?php include '../layouts/sidebar_petugas.php'; ?>
    
    <main class="main-content">
        <div class="container">
            <?php if ($success): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>
            
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Validasi Izin - Jurusan <?php echo htmlspecialchars($jurusan_tj); ?></h5>
                    <span class="badge bg-warning text-dark"><?php echo $badge_count; ?> Pending</span>
                </div>
                <div class="card-body p-4">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Siswa</th>
                                    <th>Kelas</th>
                                    <th>Tanggal</th>
                                    <th>Jenis</th>
                                    <th>Keterangan</th>
                                    <th>Bukti</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $no = 1;
                                while ($l = mysqli_fetch_assoc($query_pending)):
                                    $bukti_link = $l['bukti'] ? "<a href='../uploads/{$l['bukti']}' target='_blank' class='btn btn-sm btn-info'><i class='fas fa-eye'></i> Lihat</a>" : "-";
                                ?>
                                <tr>
                                    <td><?php echo $no++; ?></td>
                                    <td><?php echo htmlspecialchars($l['nama']); ?></td>
                                    <td><?php echo htmlspecialchars($l['kelas']); ?></td>
                                    <td><?php echo date('d/m/Y', strtotime($l['tanggal'])); ?></td>
                                    <td><span class="badge bg-info"><?php echo $l['jenis']; ?></span></td>
                                    <td><?php echo htmlspecialchars($l['keterangan']); ?></td>
                                    <td><?php echo $bukti_link; ?></td>
                                    <td>
                                        <form method="POST" class="d-inline">
                                            <input type="hidden" name="id_laporan" value="<?php echo $l['id']; ?>">
                                            <input type="hidden" name="siswa_id" value="<?php echo $l['siswa_id']; ?>">
                                            <input type="hidden" name="tanggal" value="<?php echo $l['tanggal']; ?>">
                                            <input type="hidden" name="jenis" value="<?php echo $l['jenis']; ?>">
                                            <button type="submit" name="action" value="setuju" class="btn btn-success btn-sm" onclick="return confirm('Yakin setujui?')">✓ Setujui</button>
                                            <button type="submit" name="action" value="tolak" class="btn btn-danger btn-sm" onclick="return confirm('Yakin tolak?')">✗ Tolak</button>
                                        </form>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                                <?php if (mysqli_num_rows($query_pending) == 0): ?>
                                <tr>
                                    <td colspan="8" class="text-center text-muted py-4">
                                        <i class="fas fa-inbox" style="font-size: 40px; display: block; margin-bottom: 10px;"></i>
                                        Tidak ada laporan pending
                                    </td>
                                </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </main>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>