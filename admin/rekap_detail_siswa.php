<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
if (!isset($_SESSION['status']) || !in_array($_SESSION['role'], ['admin', 'petugas'])) {
    header("location:../index.php");
    exit();
}
include '../config/koneksi.php';
include '../config/week_helper.php';

$id_siswa = $_GET['id'] ?? 0;
$start = $_GET['start'] ?? date('Y-m-d');
$end = $_GET['end'] ?? date('Y-m-d');

// Get siswa info
$query = mysqli_query($koneksi, "SELECT * FROM tb_siswa WHERE id='$id_siswa'");
$siswa = mysqli_fetch_assoc($query);

if (!$siswa) {
    header("location:rekap_mingguan.php");
    exit();
}

// Get week info
$week = getWeekRange($start);

// Get detail absensi
$detail_query = mysqli_query($koneksi, "
    SELECT a.*, 
           CASE WHEN a.status = 'Hadir' THEN '✅'
                WHEN a.status = 'Terlambat' THEN '⚠️'
                WHEN a.status IN ('Izin','Sakit','Haid') THEN '📋'
                ELSE '❌' END as icon
    FROM tb_absensi a
    WHERE a.siswa_id='$id_siswa'
    AND a.tanggal BETWEEN '$start' AND '$end'
    AND DAYOFWEEK(a.tanggal) BETWEEN 2 AND 6
    ORDER BY a.tanggal ASC
");

// Hitung summary
$school_days = countSchoolDays($start, $end);
$summary = mysqli_fetch_assoc(mysqli_query($koneksi, "
    SELECT 
        COUNT(CASE WHEN status = 'Hadir' THEN 1 END) as hadir,
        COUNT(CASE WHEN status = 'Terlambat' THEN 1 END) as terlambat,
        COUNT(CASE WHEN status = 'Izin' THEN 1 END) as izin,
        COUNT(CASE WHEN status = 'Sakit' THEN 1 END) as sakit,
        COUNT(CASE WHEN status = 'Haid' THEN 1 END) as haid
    FROM tb_absensi
    WHERE siswa_id='$id_siswa'
    AND tanggal BETWEEN '$start' AND '$end'
"));

$hadir = $summary['hadir'] ?? 0;
$terlambat = $summary['terlambat'] ?? 0;
$izin = $summary['izin'] ?? 0;
$sakit = $summary['sakit'] ?? 0;
$haid = $summary['haid'] ?? 0;
$total_hadir = $hadir + $terlambat;
$alpha = $school_days - $total_hadir - $izin - $sakit - $haid;
$persentase = round($total_hadir * 100 / $school_days, 1);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Rekap - <?php echo $siswa['nama']; ?> - IRMA</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background-color: #f5f5f5; }
        .navbar { background: linear-gradient(135deg, #28a745 0%, #20c997 100%); }
        .card { border-radius: 15px; box-shadow: 0 2px 15px rgba(0,0,0,0.1); border: none; }
        .card-header {
            background: linear-gradient(135deg, #28a745, #20c997);
            color: white;
            border-radius: 15px 15px 0 0 !important;
            font-weight: 600;
            padding: 20px;
        }
        .summary-card {
            border-radius: 10px;
            padding: 20px;
            color: white;
            text-align: center;
        }
        .bg-hadir { background: linear-gradient(135deg, #28a745, #20c997); }
        .bg-terlambat { background: linear-gradient(135deg, #ffc107, #ff9800); color: #000; }
        .bg-izin { background: linear-gradient(135deg, #17a2b8, #138496); }
        .bg-alpha { background: linear-gradient(135deg, #dc3545, #c82333); }
        .table { background: white; }
        .table thead { background: #f8f9fa; font-weight: 600; }
        .badge-status { padding: 5px 12px; border-radius: 20px; }
        @media print {
            .no-print { display: none !important; }
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-dark mb-4">
        <div class="container">
            <span class="navbar-brand mb-0 h1">
                <i class="fas fa-user me-2"></i>Detail: <?php echo htmlspecialchars($siswa['nama']); ?>
            </span>
            <a href="rekap_mingguan.php?tanggal=<?php echo $start; ?>" class="btn btn-outline-light btn-sm">
                <i class="fas fa-arrow-left me-1"></i>Kembali
            </a>
        </div>
    </nav>

    <div class="container">
        <div class="row">
            <div class="col-md-4">
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0">📊 Ringkasan</h5>
                    </div>
                    <div class="card-body">
                        <p class="mb-2"><strong>Nama:</strong> <?php echo htmlspecialchars($siswa['nama']); ?></p>
                        <p class="mb-2"><strong>NIS:</strong> <?php echo htmlspecialchars($siswa['nis']); ?></p>
                        <p class="mb-2"><strong>Kelas:</strong> <?php echo htmlspecialchars($siswa['kelas']); ?></p>
                        <p class="mb-3"><strong>Periode:</strong> <?php echo $week['label']; ?></p>
                        
                        <div class="row g-2">
                            <div class="col-6">
                                <div class="summary-card bg-hadir">
                                    <h3><?php echo $hadir; ?></h3>
                                    <small>Hadir</small>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="summary-card bg-terlambat">
                                    <h3><?php echo $terlambat; ?></h3>
                                    <small>Terlambat</small>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="summary-card bg-izin">
                                    <h3><?php echo $izin + $sakit + $haid; ?></h3>
                                    <small>Izin/Sakit</small>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="summary-card bg-alpha">
                                    <h3><?php echo $alpha; ?></h3>
                                    <small>Alpha</small>
                                </div>
                            </div>
                        </div>
                        
                        <div class="alert alert-info mt-3 mb-0 text-center">
                            <strong>Persentase: <?php echo $persentase; ?>%</strong>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">📋 Detail Harian</h5>
                        <button onclick="window.print()" class="btn btn-outline-light btn-sm no-print">
                            <i class="fas fa-print me-1"></i>Print
                        </button>
                    </div>
                    <div class="card-body p-4">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th width="15%">Hari/Tanggal</th>
                                        <th width="20%">Waktu</th>
                                        <th width="20%">Status</th>
                                        <th width="30%">Keterangan</th>
                                        <th width="15%">Lokasi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    // Generate semua hari dalam range
                                    $current = strtotime($start);
                                    $endTimestamp = strtotime($end);
                                    
                                    while ($current <= $endTimestamp) {
                                        $dayOfWeek = date('N', $current);
                                        if ($dayOfWeek >= 1 && $dayOfWeek <= 5) { // Senin-Jumat
                                            $tgl = date('Y-m-d', $current);
                                            $hari = date('l', $current);
                                            
                                            // Cari data absensi untuk hari ini
                                            $absen = null;
                                            $result = mysqli_query($koneksi, "SELECT * FROM tb_absensi WHERE siswa_id='$id_siswa' AND tanggal='$tgl'");
                                            if ($result) {
                                                $absen = mysqli_fetch_assoc($result);
                                            }
                                            
                                            if ($absen) {
                                                $badge_class = '';
                                                switch ($absen['status']) {
                                                    case 'Hadir': $badge_class = 'bg-success'; break;
                                                    case 'Terlambat': $badge_class = 'bg-warning'; break;
                                                    case 'Izin': $badge_class = 'bg-info'; break;
                                                    case 'Sakit': $badge_class = 'bg-danger'; break;
                                                    case 'Haid': $badge_class = 'bg-purple'; break;
                                                }
                                                $lokasi = ($absen['lokasi_valid'] == 'Ya') ? 
                                                          '<span class="text-success">✓ Valid</span>' : 
                                                          '<span class="text-danger">✗ Tidak</span>';
                                            } else {
                                                $badge_class = 'bg-secondary';
                                                $absen['status'] = 'Alpha';
                                                $absen['waktu'] = '-';
                                                $absen['keterangan'] = '-';
                                                $lokasi = '-';
                                            }
                                    ?>
                                        <tr>
                                            <td><?php echo $hari; ?><br><small><?php echo date('d/m/Y', $current); ?></small></td>
                                            <td><?php echo $absen['waktu'] ?? '-'; ?></td>
                                            <td><span class="badge <?php echo $badge_class; ?> badge-status"><?php echo $absen['status']; ?></span></td>
                                            <td><?php echo $absen['keterangan'] ?? '-'; ?></td>
                                            <td><?php echo $lokasi; ?></td>
                                        </tr>
                                    <?php 
                                        }
                                        $current = strtotime('+1 day', $current);
                                    }
                                    ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>