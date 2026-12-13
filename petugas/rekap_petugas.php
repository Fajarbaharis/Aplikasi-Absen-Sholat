<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
// ✅ INCLUDE KONEKSI DI SINI (WAJIB!)
include '../config/koneksi.php';
include '../config/week_helper.php';

// Validasi session
if (!isset($_SESSION['status']) || $_SESSION['role'] !== 'petugas') {
    header("location:../index.php");
    exit();
}

// Get week
$week = getWeekRange($_GET['tanggal'] ?? null);
$start = $week['start'];
$end = $week['end'];
$week_label = date('d M', strtotime($start)) . '-' . date('d M Y', strtotime($end));

// Filter
$kelas_filter = $_GET['kelas'] ?? '';
$search = $_GET['search'] ?? '';
$tab = $_GET['tab'] ?? 'kelas';

// User info
$user_id = $_SESSION['id_petugas'] ?? null;
$user_jurusan = '';
if ($user_id) {
    $query = mysqli_query($koneksi, "SELECT jurusan_tanggung_jawab FROM tb_petugas WHERE id='$user_id'");
    $petugas = mysqli_fetch_assoc($query);
    $user_jurusan = $petugas['jurusan_tanggung_jawab'] ?? '';
}

// Get kelas
$all_kelas = [];
$result = mysqli_query($koneksi, "SELECT DISTINCT kelas FROM tb_siswa WHERE kelas LIKE '%".mysqli_real_escape_string($koneksi, $user_jurusan)."%' ORDER BY kelas ASC");
while ($row = mysqli_fetch_assoc($result)) {
    $all_kelas[] = $row['kelas'];
}

// Export PDF
if (isset($_GET['export']) && $_GET['export'] === 'pdf') {
    if (!file_exists('../vendor/autoload.php')) {
        echo "<script>alert('Library PDF tidak ditemukan.'); window.history.back();</script>";
        exit();
    }
    require_once '../vendor/autoload.php';
    $school_days = countSchoolDays($start, $end);
    $query = "SELECT s.id, s.nis, s.nama, s.kelas, 
                     COALESCE(COUNT(CASE WHEN a.status = 'Hadir' THEN 1 END), 0) as hadir, 
                     COALESCE(COUNT(CASE WHEN a.status = 'Terlambat' THEN 1 END), 0) as terlambat, 
                     COALESCE(COUNT(CASE WHEN a.status = 'Izin' THEN 1 END), 0) as izin, 
                     COALESCE(COUNT(CASE WHEN a.status = 'Sakit' THEN 1 END), 0) as sakit, 
                     COALESCE(COUNT(CASE WHEN a.status = 'Haid' THEN 1 END), 0) as haid, 
                     COALESCE(COUNT(DISTINCT CASE WHEN a.tanggal BETWEEN '$start' AND '$end' AND DAYOFWEEK(a.tanggal) BETWEEN 2 AND 6 AND a.id IS NULL THEN a.tanggal END), 0) as alpha, 
                     COALESCE(ROUND(COUNT(CASE WHEN a.status IN ('Hadir','Terlambat') THEN 1 END) * 100.0 / $school_days, 1), 0) as persentase 
              FROM tb_siswa s 
              LEFT JOIN tb_absensi a ON s.id = a.siswa_id AND a.tanggal BETWEEN '$start' AND '$end' 
              WHERE s.kelas LIKE '%".mysqli_real_escape_string($koneksi, $user_jurusan)."%'";
    
    if (!empty($kelas_filter)) $query .= " AND s.kelas='".mysqli_real_escape_string($koneksi, $kelas_filter)."'";
    if (!empty($search)) $query .= " AND (s.nama LIKE '%".mysqli_real_escape_string($koneksi, $search)."%' OR s.nis LIKE '%".mysqli_real_escape_string($koneksi, $search)."%')";
    
    $query .= " GROUP BY s.id ORDER BY s.kelas ASC, s.nama ASC";
    
    $result = mysqli_query($koneksi, $query);
    
    $html = "<html><head><style>body{font-family:Arial;font-size:11px;}table{width:100%;border-collapse:collapse;}th,td{border:1px solid #ddd;padding:6px;text-align:center;}th{background:#28a745;color:white;}</style></head><body><h2>Rekap Absensi</h2><p>Periode: $week_label</p><table><tr><th>No</th><th>NIS</th><th>Nama</th><th>Kelas</th><th>H</th><th>T</th><th>I</th><th>S</th><th>Haid</th><th>Alpha</th><th>%</th></tr>";
    $no = 1;
    while ($row = mysqli_fetch_assoc($result)) {
        $html .= "<tr><td>$no</td><td>{$row['nis']}</td><td>{$row['nama']}</td><td>{$row['kelas']}</td><td>{$row['hadir']}</td><td>{$row['terlambat']}</td><td>{$row['izin']}</td><td>{$row['sakit']}</td><td>{$row['haid']}</td><td>{$row['alpha']}</td><td>{$row['persentase']}%</td></tr>";
        $no++;
    }
    $html .= "</table></body></html>";
    
    $dompdf = new Dompdf\Dompdf();
    $dompdf->loadHtml($html);
    $dompdf->setPaper('A4', 'landscape');
    $dompdf->render();
    $dompdf->stream("Rekap_$user_jurusan.pdf", ['Attachment' => true]);
    exit();
}

// Main query - ✅ FIX: HAPUS $where_group YANG TIDAK TERDEFINISI
$school_days = countSchoolDays($start, $end);

// Build WHERE clause step by step
$where_conditions = [];
$where_conditions[] = "s.kelas LIKE '%".mysqli_real_escape_string($koneksi, $user_jurusan)."%'";

if (!empty($kelas_filter)) {
    $where_conditions[] = "s.kelas='".mysqli_real_escape_string($koneksi, $kelas_filter)."'";
}
if (!empty($search)) {
    $search_safe = mysqli_real_escape_string($koneksi, $search);
    $where_conditions[] = "(s.nama LIKE '%$search_safe%' OR s.nis LIKE '%$search_safe%')";
}

$where_clause = implode(' AND ', $where_conditions);

$query = "SELECT s.id, s.nis, s.nama, s.kelas,
                COALESCE(COUNT(CASE WHEN a.status = 'Hadir' THEN 1 END), 0) as hadir,
                COALESCE(COUNT(CASE WHEN a.status = 'Terlambat' THEN 1 END), 0) as terlambat,
                COALESCE(COUNT(CASE WHEN a.status = 'Izin' THEN 1 END), 0) as izin,
                COALESCE(COUNT(CASE WHEN a.status = 'Sakit' THEN 1 END), 0) as sakit,
                COALESCE(COUNT(CASE WHEN a.status = 'Haid' THEN 1 END), 0) as haid,
                COALESCE(COUNT(DISTINCT CASE WHEN a.tanggal BETWEEN '$start' AND '$end' AND DAYOFWEEK(a.tanggal) BETWEEN 2 AND 6 AND a.id IS NULL THEN a.tanggal END), 0) as alpha,
                COALESCE(ROUND(COUNT(CASE WHEN a.status IN ('Hadir','Terlambat') THEN 1 END) * 100.0 / $school_days, 1), 0) as persentase
            FROM tb_siswa s
            LEFT JOIN tb_absensi a ON s.id = a.siswa_id AND a.tanggal BETWEEN '$start' AND '$end'
            WHERE $where_clause
            GROUP BY s.id 
            ORDER BY s.kelas ASC, s.nama ASC";

$result = mysqli_query($koneksi, $query);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rekap Mingguan - <?php echo htmlspecialchars($user_jurusan); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/sidebar_petugas.css">
    <style>
        /* ========== MAIN CONTENT ========== */
        .main-content {
            margin-left: 70px;
            padding: 20px;
            transition: none;
            min-height: 100vh;
            background: #f5f5f5;
        }

        /* ========== CARD STYLES ========== */
        .card {
            border-radius: 15px;
            box-shadow: 0 2px 15px rgba(0,0,0,0.1);
            border: none;
        }

        .card-header {
            background: linear-gradient(135deg, #17a2b8, #138496);
            color: white;
            border-radius: 15px 15px 0 0 !important;
            padding: 20px;
            font-weight: 600;
        }

        /* ========== NAV TABS ========== */
        .nav-tabs {
            border-bottom: 2px solid #e2e8f0;
            margin-bottom: 25px;
        }

        .nav-tabs .nav-link {
            color: #64748b;
            border: none;
            border-bottom: 3px solid transparent;
            padding: 12px 24px;
            font-weight: 600;
            transition: all 0.3s;
        }

        .nav-tabs .nav-link:hover {
            color: #17a2b8;
            border-bottom-color: #17a2b8;
        }

        .nav-tabs .nav-link.active {
            color: #17a2b8;
            background: transparent;
            border-bottom-color: #17a2b8;
        }

        /* ========== TABLE STYLES ========== */
        .table {
            background: white;
            border-radius: 10px;
            overflow: hidden;
        }

        .table thead {
            background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
        }

        .table thead th {
            font-weight: 600;
            color: #475569;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 15px;
            border: none;
        }

        .table tbody td {
            padding: 15px;
            vertical-align: middle;
            border-bottom: 1px solid #f1f5f9;
            color: #1e293b;
        }

        .table tbody tr:hover {
            background: #f8fafc;
        }

        /* ========== BADGES ========== */
        .badge-status {
            padding: 6px 12px;
            border-radius: 20px;
            font-weight: 500;
            font-size: 0.85rem;
        }

        .badge-hadir {
            background: rgba(16, 185, 129, 0.1);
            color: #10b981;
        }

        .badge-terlambat {
            background: rgba(245, 158, 11, 0.1);
            color: #f59e0b;
        }

        .badge-izin {
            background: rgba(59, 130, 246, 0.1);
            color: #3b82f6;
        }

        .badge-sakit {
            background: rgba(239, 68, 68, 0.1);
            color: #ef4444;
        }

        .badge-haid {
            background: rgba(139, 92, 246, 0.1);
            color: #8b5cf6;
        }

        .badge-alpha {
            background: rgba(239, 68, 68, 0.1);
            color: #ef4444;
        }

        .alpha-warning {
            background: rgba(239, 68, 68, 0.05);
        }

        /* ========== FILTER BOX ========== */
        .filter-box {
            background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 25px;
            border: 1px solid #e2e8f0;
        }

        .filter-box h6 {
            color: #1e293b;
            font-weight: 700;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        /* ========== BUTTONS ========== */
        .btn-export {
            padding: 8px 16px;
            font-weight: 600;
            border-radius: 8px;
            transition: all 0.3s;
        }

        .btn-export:hover {
            transform: translateY(-1px);
        }

        /* ========== INFO ALERT ========== */
        .info-alert {
            background: linear-gradient(135deg, #eff6ff 0%, #dbeafe 100%);
            border-left: 4px solid #3b82f6;
            border-radius: 8px;
            padding: 15px 20px;
            margin-top: 20px;
        }

        .info-alert i {
            color: #3b82f6;
        }

        /* ========== RESPONSIVE ========== */
        @media (max-width: 768px) {
            .main-content {
                padding: 1rem;
                margin-left: 70px;
            }
        }

        @media print {
            .no-print {
                display: none !important;
            }
            .card {
                box-shadow: none;
                border: 1px solid #ddd;
            }
        }
    </style>
</head>
<body>
    <!-- ✅ INCLUDE SIDEBAR PETUGAS -->
    <?php include '../layouts/sidebar_petugas.php'; ?>
    
    <!-- ✅ MAIN CONTENT -->
    <main class="main-content">
        <div class="container-fluid p-0">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <h5 class="mb-0">
                        <i class="fas fa-chart-bar me-2"></i>
                        Rekap Periode: <?php echo $week_label; ?>
                    </h5>
                    <div class="no-print d-flex gap-2">
                        <a href="?export=pdf&tanggal=<?php echo $start; ?>&kelas=<?php echo urlencode($kelas_filter); ?>&tab=<?php echo $tab; ?>" 
                            class="btn btn-danger btn-sm btn-export">
                            <i class="fas fa-file-pdf me-1"></i>Export PDF
                        </a>
                        <button onclick="window.print()" class="btn btn-info btn-sm btn-export">
                            <i class="fas fa-print me-1"></i>Print
                        </button>
                    </div>
                </div>
                <div class="card-body p-4">
                    <!-- Filter Box -->
                    <div class="filter-box no-print">
                        <h6><i class="fas fa-filter me-2"></i>Filter Data</h6>
                        <form method="GET" class="row g-3">
                            <input type="hidden" name="tab" value="<?php echo $tab; ?>">
                            <div class="col-md-3">
                                <label class="form-label">Periode</label>
                                <div class="btn-group w-100">
                                    <a href="?tab=<?php echo $tab; ?>&tanggal=<?php echo getPreviousWeek($start)['start']; ?>" 
                                        class="btn btn-outline-secondary">
                                        <i class="fas fa-chevron-left"></i>
                                    </a>
                                    <input type="date" name="tanggal" class="form-control text-center"
                                        value="<?php echo $start; ?>">
                                    <a href="?tab=<?php echo $tab; ?>&tanggal=<?php echo getNextWeek($start)['start']; ?>" 
                                        class="btn btn-outline-secondary">
                                        <i class="fas fa-chevron-right"></i>
                                    </a>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Kelas</label>
                                <select name="kelas" class="form-select">
                                    <option value="">Semua Kelas - <?php echo htmlspecialchars($user_jurusan); ?></option>
                                    <?php foreach ($all_kelas as $k): ?>
                                    <option value="<?php echo $k; ?>" <?php echo ($kelas_filter == $k) ? 'selected' : ''; ?>>
                                        <?php echo $k; ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Cari</label>
                                <input type="text" name="search" class="form-control"
                                    placeholder="Nama atau NIS..." value="<?php echo htmlspecialchars($search); ?>">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">&nbsp;</label>
                                <button type="submit" class="btn btn-primary w-100">
                                    <i class="fas fa-filter me-1"></i>Filter
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- Tabs -->
                    <ul class="nav nav-tabs no-print">
                        <li class="nav-item">
                            <a class="nav-link <?php echo ($tab == 'kelas') ? 'active' : ''; ?>" 
                                href="?tab=kelas&tanggal=<?php echo $start; ?>&kelas=<?php echo urlencode($kelas_filter); ?>">
                                <i class="fas fa-users me-2"></i>Per Kelas
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo ($tab == 'siswa') ? 'active' : ''; ?>" 
                                href="?tab=siswa&tanggal=<?php echo $start; ?>&kelas=<?php echo urlencode($kelas_filter); ?>">
                                <i class="fas fa-user me-2"></i>Per Siswa
                            </a>
                        </li>
                    </ul>

                    <!-- Tabel Rekap -->
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead>
                                <tr>
                                    <th width="5%">No</th>
                                    <th width="15%">NIS</th>
                                    <th width="20%">Nama</th>
                                    <th width="12%">Kelas</th>
                                    <th width="8%">Hadir</th>
                                    <th width="8%">Terlambat</th>
                                    <th width="6%">Izin</th>
                                    <th width="6%">Sakit</th>
                                    <th width="6%">Haid</th>
                                    <th width="6%">Alpha</th>
                                    <th width="8%">Persentase</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $no = 1;
                                if (mysqli_num_rows($result) > 0):
                                    while ($row = mysqli_fetch_assoc($result)):
                                        $alpha_class = ($row['alpha'] >= 2) ? 'alpha-warning' : '';
                                        $persen_class = ($row['persentase'] >= 80) ? 'text-success' : 
                                            (($row['persentase'] >= 60) ? 'text-warning' : 'text-danger');
                                ?>
                                <tr class="<?php echo $alpha_class; ?>">
                                    <td><?php echo $no++; ?></td>
                                    <td><strong><?php echo htmlspecialchars($row['nis']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($row['nama']); ?></td>
                                    <td><?php echo htmlspecialchars($row['kelas']); ?></td>
                                    <td><span class="badge badge-status badge-hadir"><?php echo $row['hadir']; ?></span></td>
                                    <td><span class="badge badge-status badge-terlambat"><?php echo $row['terlambat']; ?></span></td>
                                    <td><span class="badge badge-status badge-izin"><?php echo $row['izin']; ?></span></td>
                                    <td><span class="badge badge-status badge-sakit"><?php echo $row['sakit']; ?></span></td>
                                    <td><span class="badge badge-status badge-haid"><?php echo $row['haid']; ?></span></td>
                                    <td><span class="badge badge-status badge-alpha"><?php echo $row['alpha']; ?></span></td>
                                    <td class="<?php echo $persen_class; ?>">
                                        <strong><?php echo $row['persentase']; ?>%</strong>
                                    </td>
                                </tr>
                                <?php
                                    endwhile;
                                else:
                                ?>
                                <tr>
                                    <td colspan="11" class="text-center py-5 text-muted">
                                        <i class="fas fa-inbox" style="font-size: 48px; margin-bottom: 15px; display: block; color: #cbd5e1;"></i>
                                        Tidak ada data rekap untuk periode ini
                                    </td>
                                </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Info Footer -->
                    <div class="info-alert">
                        <i class="fas fa-info-circle me-2"></i>
                        <strong>Info:</strong> Periode <?php echo $week_label; ?> 
                        (<?php echo $school_days; ?> hari sekolah) | 
                        Total Siswa: <?php echo mysqli_num_rows($result); ?>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>