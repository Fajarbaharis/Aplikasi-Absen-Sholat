<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
if (!isset($_SESSION['status']) || $_SESSION['role'] !== 'petugas') {
    header("location:../index.php");
    exit();
}
include '../config/koneksi.php';
include '../config/week_helper.php';

// Get current week
$week = getWeekRange($_GET['tanggal'] ?? null);
$start = $week['start'];
$end = $week['end'];
$week_label = date('d M', strtotime($start)) . '-' . date('d M Y', strtotime($end));

// Filter
$kelas_filter = $_GET['kelas'] ?? '';
$search = $_GET['search'] ?? '';
$tab = $_GET['tab'] ?? 'kelas';

// Get user access
$user_id = $_SESSION['id_petugas'] ?? null;
$user_jurusan = '';

if ($user_id) {
    $query = mysqli_query($koneksi, "SELECT jurusan_tanggung_jawab FROM tb_petugas WHERE id='$user_id'");
    $petugas = mysqli_fetch_assoc($query);
    $user_jurusan = $petugas['jurusan_tanggung_jawab'] ?? '';
}

// Get all kelas (only for this jurusan)
$all_kelas = [];
$result = mysqli_query($koneksi, "SELECT DISTINCT kelas FROM tb_siswa WHERE kelas LIKE '%".mysqli_real_escape_string($koneksi, $user_jurusan)."%' ORDER BY kelas ASC");
while ($row = mysqli_fetch_assoc($result)) {
    $all_kelas[] = $row['kelas'];
}

// ============================================
// EXPORT PDF HANDLER
// ============================================
if (isset($_GET['export']) && $_GET['export'] === 'pdf') {
    if (!file_exists('../vendor/autoload.php')) {
        echo "<script>alert('Library PDF tidak ditemukan. Hubungi admin.'); window.history.back();</script>";
        exit();
    }
    
    require_once '../vendor/autoload.php';
    
    $school_days = countSchoolDays($start, $end);
    $query = buildRekapQuery($start, $end, $kelas_filter, $search, $user_jurusan, $tab, $koneksi);
    $result = mysqli_query($koneksi, $query);
    
    $filename = generatePDFFilename($tab, $kelas_filter, $search, $week_label, $result, $koneksi, $user_jurusan);
    $html = generatePDFHTML($tab, $week_label, $kelas_filter, $result, $school_days, $koneksi);
    
    $dompdf = new Dompdf\Dompdf();
    $dompdf->loadHtml($html);
    $dompdf->setPaper('A4', 'landscape');
    $dompdf->render();
    $dompdf->stream($filename, ['Attachment' => true]);
    exit();
}

// Build query function
function buildRekapQuery($start, $end, $kelas, $search, $jurusan, $tab, $koneksi) {
    $school_days = countSchoolDays($start, $end);
    
    $query = "
        SELECT 
            s.id, s.nis, s.nama, s.kelas,
            COALESCE(COUNT(CASE WHEN a.status = 'Hadir' THEN 1 END), 0) as hadir,
            COALESCE(COUNT(CASE WHEN a.status = 'Terlambat' THEN 1 END), 0) as terlambat,
            COALESCE(COUNT(CASE WHEN a.status = 'Izin' THEN 1 END), 0) as izin,
            COALESCE(COUNT(CASE WHEN a.status = 'Sakit' THEN 1 END), 0) as sakit,
            COALESCE(COUNT(CASE WHEN a.status = 'Haid' THEN 1 END), 0) as haid,
            COALESCE(COUNT(DISTINCT CASE 
                WHEN a.tanggal BETWEEN '$start' AND '$end' 
                AND DAYOFWEEK(a.tanggal) BETWEEN 2 AND 6 
                AND a.id IS NULL THEN a.tanggal 
            END), 0) as alpha,
            COALESCE(ROUND(COUNT(CASE WHEN a.status IN ('Hadir','Terlambat') THEN 1 END) * 100.0 / $school_days, 1), 0) as persentase
        FROM tb_siswa s
        LEFT JOIN tb_absensi a ON s.id = a.siswa_id 
            AND a.tanggal BETWEEN '$start' AND '$end'
        WHERE s.kelas LIKE '%".mysqli_real_escape_string($koneksi, $jurusan)."%'
    ";
    
    if (!empty($kelas)) {
        $kelas_safe = mysqli_real_escape_string($koneksi, $kelas);
        $query .= " AND s.kelas='$kelas_safe'";
    }
    
    if (!empty($search)) {
        $search_safe = mysqli_real_escape_string($koneksi, $search);
        $query .= " AND (s.nama LIKE '%$search_safe%' OR s.nis LIKE '%$search_safe%')";
    }
    
    $query .= " GROUP BY s.id ORDER BY s.kelas ASC, s.nama ASC";
    
    return $query;
}

// Generate dynamic PDF filename
function generatePDFFilename($tab, $kelas_filter, $search, $week_label, $result, $koneksi, $jurusan) {
    $base = "Rekap_Absen";
    
    if ($tab === 'kelas') {
        if (!empty($kelas_filter)) {
            $nama = $kelas_filter;
        } else {
            $nama = $jurusan;
        }
    } else {
        if (!empty($search)) {
            $search_safe = mysqli_real_escape_string($koneksi, $search);
            $q = mysqli_query($koneksi, "SELECT nama FROM tb_siswa WHERE (nama LIKE '%$search_safe%' OR nis LIKE '%$search_safe%') AND kelas LIKE '%".mysqli_real_escape_string($koneksi, $jurusan)."%' LIMIT 1");
            if (mysqli_num_rows($q) > 0) {
                $row = mysqli_fetch_assoc($q);
                $nama = $row['nama'];
            } else {
                $nama = "Semua_Siswa";
            }
        } else {
            $nama = $jurusan;
        }
    }
    
    $jurusan_code = extractJurusanCode($nama);
    $nama_clean = sanitizeFilename($nama);
    $jurusan_clean = sanitizeFilename($jurusan_code);
    $week_clean = sanitizeFilename($week_label);
    
    return "{$base}_{$nama_clean}_{$jurusan_clean}_{$week_clean}.pdf";
}

function extractJurusanCode($text) {
    $jurusan_list = ['RPL', 'TKJ', 'AKL', 'MPLB', 'DKV', 'TPM', 'TL', 'KL', 'TO', 'PS'];
    foreach ($jurusan_list as $j) {
        if (stripos($text, $j) !== false) {
            return $j;
        }
    }
    return 'UMUM';
}

function sanitizeFilename($str) {
    $str = trim($str);
    $str = preg_replace('/[^a-zA-Z0-9_\s\-]/', '', $str);
    $str = str_replace(' ', '_', $str);
    $str = preg_replace('/_+/', '_', $str);
    return trim($str, '_');
}

// Generate HTML content for PDF (SIMPLIFIED - NO BADGES)
function generatePDFHTML($tab, $week_label, $kelas_filter, $result, $school_days, $koneksi) {
    $headers = ['No', 'NIS', 'Nama', 'Kelas', 'Hadir', 'Terlambat', 'Izin', 'Sakit', 'Haid', 'Alpha', 'Persentase'];
    
    $rows = [];
    $no = 1;
    while ($row = mysqli_fetch_assoc($result)) {
        $rows[] = '
        <tr>
            <td>' . $no++ . '</td>
            <td>' . htmlspecialchars($row['nis']) . '</td>
            <td>' . htmlspecialchars($row['nama']) . '</td>
            <td>' . htmlspecialchars($row['kelas']) . '</td>
            <td>' . $row['hadir'] . '</td>
            <td>' . $row['terlambat'] . '</td>
            <td>' . $row['izin'] . '</td>
            <td>' . $row['sakit'] . '</td>
            <td>' . $row['haid'] . '</td>
            <td>' . $row['alpha'] . '</td>
            <td>' . $row['persentase'] . '%</td>
        </tr>';
    }
    
    if (empty($rows)) {
        $rows[] = '<tr><td colspan="11" style="text-align:center;padding:20px;color:#666">Tidak ada data rekap untuk periode ini</td></tr>';
    }
    
    $html = '
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset="utf-8">
        <title>Rekap Absensi Mingguan</title>
        <style>
            body { font-family: Arial, sans-serif; font-size: 11px; }
            h2 { text-align: center; margin: 0 0 5px 0; }
            .info { text-align: center; margin: 0 0 15px 0; color: #666; font-size: 10px; }
            table { width: 100%; border-collapse: collapse; }
            th, td { border: 1px solid #ddd; padding: 6px 4px; text-align: center; }
            th { background-color: #28a745; color: white; font-weight: bold; }
            td { background-color: white; }
        </style>
    </head>
    <body>
        <h2>Rekap Absensi Mingguan</h2>
        <p class="info">Periode: ' . $week_label . ' | Kelas: ' . ($kelas_filter ?: 'Semua') . ' | Total Hari Sekolah: ' . $school_days . '</p>
        <table>
            <thead>
                <tr>' . implode('', array_map(function($h) {
                    return '<th>' . $h . '</th>';
                }, $headers)) . '</tr>
            </thead>
            <tbody>' . implode('', $rows) . '</tbody>
        </table>
    </body>
    </html>';
    
    return $html;
}

// Main query for web view
$school_days = countSchoolDays($start, $end);
$query = buildRekapQuery($start, $end, $kelas_filter, $search, $user_jurusan, $tab, $koneksi);
$result = mysqli_query($koneksi, $query);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rekap Mingguan - <?php echo $user_jurusan; ?></title>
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
        .nav-tabs .nav-link { color: #495057; border: none; border-radius: 10px 10px 0 0; }
        .nav-tabs .nav-link.active {
            background: #28a745;
            color: white;
            border: none;
        }
        .table { background: white; border-radius: 10px; overflow: hidden; }
        .table thead { background: #f8f9fa; font-weight: 600; }
        .table tbody tr:hover { background: #f8f9fa; }
        .badge-status { padding: 5px 12px; border-radius: 20px; font-weight: 500; }
        .badge-hadir { background: #28a745; color: white; }
        .badge-terlambat { background: #ffc107; color: #000; }
        .badge-izin { background: #17a2b8; color: white; }
        .badge-sakit { background: #dc3545; color: white; }
        .badge-haid { background: #6f42c1; color: white; }
        .badge-alpha { background: #dc3545; color: white; }
        .alpha-warning { background: #ffe6e6; }
        .filter-box { background: #f8f9fa; border-radius: 10px; padding: 20px; margin-bottom: 20px; }
        .btn-export { margin: 3px; }
        .petugas-badge { background: #17a2b8; color: white; padding: 3px 10px; border-radius: 15px; font-size: 12px; }
        @media print {
            .no-print { display: none !important; }
            .card { box-shadow: none; border: 1px solid #ddd; }
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-dark mb-4">
        <div class="container">
            <span class="navbar-brand mb-0 h1">
                <i class="fas fa-chart-bar me-2"></i>Rekap Absensi Mingguan
            </span>
            <div>
                <span class="petugas-badge me-2">
                    <i class="fas fa-user-tag me-1"></i><?php echo htmlspecialchars($user_jurusan); ?>
                </span>
                <a href="dashboard_petugas.php" class="btn btn-outline-light btn-sm me-2">
                    <i class="fas fa-home me-1"></i>Dashboard
                </a>
                <a href="../auth/../auth/logout.php" class="btn btn-danger btn-sm">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0">📊 Rekap Periode: <?php echo $week['label']; ?></h5>
                <div class="no-print">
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
                    <form method="GET" class="row g-3">
                        <input type="hidden" name="tab" value="<?php echo $tab; ?>">
                        <div class="col-md-3">
                            <label class="form-label">🗓️ Periode</label>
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
                            <label class="form-label">👥 Kelas</label>
                            <select name="kelas" class="form-select">
                                <option value="">Semua Kelas - <?php echo $user_jurusan; ?></option>
                                <?php foreach ($all_kelas as $k): ?>
                                    <option value="<?php echo $k; ?>" <?php echo ($kelas_filter == $k) ? 'selected' : ''; ?>>
                                        <?php echo $k; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">🔍 Cari</label>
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
                <ul class="nav nav-tabs mb-4 no-print">
                    <li class="nav-item">
                        <a class="nav-link <?php echo ($tab == 'kelas') ? 'active' : ''; ?>" 
                           href="?tab=kelas&tanggal=<?php echo $start; ?>&kelas=<?php echo urlencode($kelas_filter); ?>">
                            📋 Per Kelas
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo ($tab == 'siswa') ? 'active' : ''; ?>" 
                           href="?tab=siswa&tanggal=<?php echo $start; ?>&kelas=<?php echo urlencode($kelas_filter); ?>">
                            👤 Per Siswa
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
                                    <td>
                                        <?php if (file_exists('rekap_detail_siswa.php')): ?>
                                        <a href="rekap_detail_siswa.php?id=<?php echo $row['id']; ?>&start=<?php echo $start; ?>&end=<?php echo $end; ?>" 
                                           class="text-decoration-none">
                                            <?php echo htmlspecialchars($row['nama']); ?>
                                        </a>
                                        <?php else: ?>
                                        <?php echo htmlspecialchars($row['nama']); ?>
                                        <?php endif; ?>
                                        <?php if ($row['alpha'] >= 2): ?>
                                            <span class="badge badge-alpha ms-1">⚠️ Alpha</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($row['kelas']); ?></td>
                                    <td><span class="badge badge-hadir"><?php echo $row['hadir']; ?></span></td>
                                    <td><span class="badge badge-terlambat"><?php echo $row['terlambat']; ?></span></td>
                                    <td><span class="badge badge-izin"><?php echo $row['izin']; ?></span></td>
                                    <td><span class="badge badge-sakit"><?php echo $row['sakit']; ?></span></td>
                                    <td><span class="badge badge-haid"><?php echo $row['haid']; ?></span></td>
                                    <td><span class="badge badge-alpha"><?php echo $row['alpha']; ?></span></td>
                                    <td class="<?php echo $persen_class; ?>">
                                        <strong><?php echo $row['persentase']; ?>%</strong>
                                    </td>
                                </tr>
                            <?php 
                                endwhile;
                            else:
                            ?>
                                <tr>
                                    <td colspan="11" class="text-center py-4 text-muted">
                                        <i class="fas fa-inbox fa-3x mb-3 d-block"></i>
                                        Tidak ada data rekap untuk periode ini
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Info Footer -->
                <div class="alert alert-info mt-3 mb-0">
                    <i class="fas fa-info-circle me-2"></i>
                    <strong>Info:</strong> Periode <?php echo $week['label']; ?> (<?php echo $school_days; ?> hari sekolah)
                    | Total Siswa: <?php echo mysqli_num_rows($result); ?>
                    | Jurusan: <?php echo htmlspecialchars($user_jurusan); ?>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>