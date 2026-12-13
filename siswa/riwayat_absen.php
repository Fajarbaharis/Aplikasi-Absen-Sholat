<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
if (!isset($_SESSION['status']) || $_SESSION['status'] !== 'login' || $_SESSION['level'] !== 'admin') {
    header('location:../index.php');
    exit();
}
include '../config/koneksi.php';
include '../config/kelas_list.php';

$tanggal_filter = $_GET['tanggal'] ?? date('Y-m-d');
$kelas_filter = $_GET['kelas'] ?? '';
$search = $_GET['search'] ?? '';

$query = "
SELECT a.*, s.nama, s.kelas
FROM tb_absensi a
JOIN tb_siswa s ON a.siswa_id = s.id
WHERE 1=1
";

if (!empty($tanggal_filter)) {
    $tanggal_safe = mysqli_real_escape_string($koneksi, $tanggal_filter);
    $query .= " AND a.tanggal='$tanggal_safe'";
}
if (!empty($kelas_filter)) {
    $kelas_safe = mysqli_real_escape_string($koneksi, $kelas_filter);
    $query .= " AND s.kelas='$kelas_safe'";
}
if (!empty($search)) {
    $search_safe = mysqli_real_escape_string($koneksi, $search);
    $query .= " AND (s.nama LIKE '%$search_safe%' OR s.nis LIKE '%$search_safe%')";
}

$query .= " ORDER BY a.waktu DESC";
$result = mysqli_query($koneksi, $query);
$total_data = mysqli_num_rows($result);

$all_kelas = [];
if (isset($daftar_kelas) && is_array($daftar_kelas)) {
    foreach ($daftar_kelas as $tingkat => $jurusan_array) {
        if (is_array($jurusan_array)) {
            foreach ($jurusan_array as $jurusan => $kelas_array) {
                if (is_array($kelas_array)) {
                    foreach ($kelas_array as $kelas) {
                        $all_kelas[] = $tingkat . ' ' . $kelas;
                    }
                }
            }
        }
    }
    sort($all_kelas);
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Absensi - IRMA</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/sidebar.css">
    <style>
        /* ✅ SIDEBAR TIDAK MENG GESER KONTEN */
        .main-content {
            margin-left: 70px;
            /* Fixed margin */
            padding: 20px;
            transition: none;
            /* No transition */
        }

        /* Remove navbar */
        .navbar {
            display: none;
        }

        /* Other styles */
        body {
            background-color: #f5f5f5;
        }

        .card {
            border-radius: 15px;
            box-shadow: 0 2px 15px rgba(0, 0, 0, 0.1);
            border: none;
        }

        .card-header {
            background: linear-gradient(135deg, #28a745, #20c997);
            color: white;
            border-radius: 15px 15px 0 0 !important;
            font-weight: 600;
            padding: 20px;
        }

        .table {
            background: white;
            border-radius: 10px;
            overflow: hidden;
        }

        .table thead {
            background: #f8f9fa;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 0.85rem;
            color: #495057;
            border-bottom: 2px solid #28a745;
        }

        .table tbody tr {
            border-bottom: 1px solid #f0f0f0;
        }

        .table tbody tr:hover {
            background: #f8f9fa;
        }

        .table tbody td {
            vertical-align: middle;
            padding: 12px 8px;
        }

        .badge {
            padding: 6px 12px;
            font-weight: 500;
            font-size: 0.85rem;
            border-radius: 20px;
        }

        .badge-hadir {
            background: linear-gradient(135deg, #28a745, #20c997);
            color: white;
        }

        .badge-terlambat {
            background: linear-gradient(135deg, #ffc107, #ff9800);
            color: #000;
        }

        .badge-izin {
            background: linear-gradient(135deg, #17a2b8, #138496);
            color: white;
        }

        .badge-sakit {
            background: linear-gradient(135deg, #dc3545, #c82333);
            color: white;
        }

        .badge-haid {
            background: linear-gradient(135deg, #6f42c1, #5a32a3);
            color: white;
        }

        .filter-box {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
        }

        .alert {
            border-radius: 10px;
            border: none;
        }

        .empty-state {
            text-align: center;
            padding: 40px;
            color: #6c757d;
        }

        .empty-state i {
            font-size: 64px;
            margin-bottom: 15px;
            color: #dee2e6;
        }

        .lokasi-valid {
            color: #28a745;
            font-weight: 500;
        }

        .lokasi-invalid {
            color: #dc3545;
            font-weight: 500;
        }

        @media (max-width: 768px) {
            .main-content {
                margin-left: 70px;
            }
        }
    </style>
</head>

<body>
    <!-- ✅ INCLUDE SIDEBAR -->
    <?php include '../layouts/sidebar.php'; ?>

    <!-- ✅ MAIN CONTENT (Tidak bergeser) -->
    <main class="main-content">
        <nav class="navbar navbar-dark mb-4">
            <div class="container">
                <span class="navbar-brand mb-0 h1">
                    <i class="fas fa-history me-2"></i>Riwayat Absensi
                </span>
                <div>
                    <a href="dashboard_admin.php" class="btn btn-outline-light btn-sm me-2">
                        <i class="fas fa-home me-1"></i>Dashboard
                    </a>
                </div>
            </div>
        </nav>

        <div class="container">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">
                        <i class="fas fa-history"></i>  Daftar Absensi
                    </h5>
                    <span class="badge bg-success">
                        <i class="fas fa-database me-1"></i><?php echo $total_data; ?> Data
                    </span>
                </div>

                <div class="card-body p-4">
                    <!-- Filter Box -->
                    <div class="filter-box">
                        <h6 class="mb-3"><i class="fas fa-filter me-2"></i>Filter Data</h6>
                        <form method="GET" action="">
                            <div class="row g-3">
                                <div class="col-md-4">
                                    <label class="form-label">Cari Nama/NIS</label>
                                    <input type="text" name="search" class="form-control"
                                        placeholder="Ketik nama atau NIS..."
                                        value="<?php echo htmlspecialchars($search); ?>">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Kelas</label>
                                    <select name="kelas" class="form-select">
                                        <option value="">Semua Kelas</option>
                                        <?php foreach ($all_kelas as $k): ?>
                                            <option value="<?php echo $k; ?>"
                                                <?php echo ($kelas_filter == $k) ? 'selected' : ''; ?>>
                                                <?php echo $k; ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Tanggal</label>
                                    <input type="date" name="tanggal" class="form-control"
                                        value="<?php echo $tanggal_filter; ?>">
                                </div>
                            </div>
                            <div class="row mt-3">
                                <div class="col-12">
                                    <button type="submit" class="btn btn-primary me-2">
                                        <i class="fas fa-search me-1"></i>Filter
                                    </button>
                                    <a href="riwayat_absen.php" class="btn btn-secondary">
                                        <i class="fas fa-redo me-1"></i>Reset
                                    </a>
                                    <span class="ms-3 text-muted">
                                        <i class="fas fa-calendar me-1"></i>
                                        Tanggal: <strong><?php echo date('d/m/Y', strtotime($tanggal_filter)); ?></strong>
                                    </span>
                                </div>
                            </div>
                        </form>
                    </div>

                    <!-- Tabel Absensi -->
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead>
                                <tr>
                                    <th width="5%">No</th>
                                    <th width="20%">Nama Siswa</th>
                                    <th width="12%">Kelas</th>
                                    <th width="12%">Tanggal</th>
                                    <th width="10%">Waktu</th>
                                    <th width="12%">Status</th>
                                    <th width="19%">Keterangan</th>
                                    <th width="10%">Lokasi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $no = 1;
                                if (mysqli_num_rows($result) > 0):
                                    while ($row = mysqli_fetch_assoc($result)) {
                                        switch ($row['status']) {
                                            case 'Hadir':
                                                $badge_class = 'badge-hadir';
                                                break;
                                            case 'Terlambat':
                                                $badge_class = 'badge-terlambat';
                                                break;
                                            case 'Izin':
                                                $badge_class = 'badge-izin';
                                                break;
                                            case 'Sakit':
                                                $badge_class = 'badge-sakit';
                                                break;
                                            case 'Haid':
                                                $badge_class = 'badge-haid';
                                                break;
                                            default:
                                                $badge_class = 'bg-secondary';
                                        }
                                        $lokasi_class = ($row['lokasi_valid'] === 'Ya') ? 'lokasi-valid' : 'lokasi-invalid';
                                        $lokasi_icon = ($row['lokasi_valid'] === 'Ya') ? '✓' : '✗';
                                        $waktu = $row['waktu'] ? date('H:i', strtotime($row['waktu'])) : '-';
                                ?>
                                        <tr>
                                            <td><?php echo $no++; ?></td>
                                            <td><strong><?php echo htmlspecialchars($row['nama']); ?></strong></td>
                                            <td><?php echo htmlspecialchars($row['kelas']); ?></td>
                                            <td><?php echo date('d/m/Y', strtotime($row['tanggal'])); ?></td>
                                            <td><i class="far fa-clock me-1"></i><?php echo $waktu; ?></td>
                                            <td><span class="badge <?php echo $badge_class; ?>"><?php echo $row['status']; ?></span></td>
                                            <td><?php echo htmlspecialchars($row['keterangan'] ?? '-'); ?></td>
                                            <td class="<?php echo $lokasi_class; ?>">
                                                <i class="fas fa-map-marker-alt me-1"></i><?php echo $lokasi_icon; ?> <?php echo ($row['lokasi_valid'] === 'Ya') ? 'Valid' : 'Tidak'; ?>
                                            </td>
                                        </tr>
                                    <?php
                                    }
                                else:
                                    ?>
                                    <tr>
                                        <td colspan="8">
                                            <div class="empty-state">
                                                <i class="fas fa-inbox d-block"></i>
                                                <h5 class="mb-2">Tidak ada data absensi</h5>
                                                <p class="text-muted mb-0">Coba ubah filter atau pilih tanggal lain</p>
                                            </div>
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

    <script>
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