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

// ============================================
// ✅ EXPORT PDF FUNCTIONALITY
// ============================================
if (isset($_GET['export']) && $_GET['export'] === 'pdf') {
    // Check if DomPDF library exists
    if (!file_exists('../vendor/autoload.php')) {
        echo "<script>
            alert('Library PDF (DomPDF) tidak ditemukan.\\n\\nSilakan install dengan perintah:\\ncomposer require dompdf/dompdf');
            window.history.back();
        </script>";
        exit();
    }
    
    require_once '../vendor/autoload.php';
    
    // Get parameters
    $export_start = $_GET['tanggal'] ?? date('Y-m-d');
    $export_kelas = $_GET['kelas'] ?? '';
    $export_week = getWeekRange($export_start);
    $export_end = $export_week['end'];
    $export_label = date('d M', strtotime($export_start)) . '-' . date('d M Y', strtotime($export_end));
    
    // Get user jurusan filter
    $export_user_jurusan = '';
    if ($_SESSION['role'] === 'petugas') {
        $user_id = $_SESSION['id_petugas'] ?? null;
        if ($user_id) {
            $q = mysqli_query($koneksi, "SELECT jurusan_tanggung_jawab FROM tb_petugas WHERE id='$user_id'");
            $p = mysqli_fetch_assoc($q);
            $export_user_jurusan = $p['jurusan_tanggung_jawab'] ?? '';
        }
    }
    
    // Build query
    $school_days = countSchoolDays($export_start, $export_end);
    $export_query = "
    SELECT
    s.id, s.nis, s.nama, s.kelas,
    COUNT(CASE WHEN a.status = 'Hadir' THEN 1 END) as hadir,
    COUNT(CASE WHEN a.status = 'Terlambat' THEN 1 END) as terlambat,
    COUNT(CASE WHEN a.status = 'Izin' THEN 1 END) as izin,
    COUNT(CASE WHEN a.status = 'Sakit' THEN 1 END) as sakit,
    COUNT(CASE WHEN a.status = 'Haid' THEN 1 END) as haid,
    COUNT(DISTINCT CASE
        WHEN a.tanggal BETWEEN '$export_start' AND '$export_end'
        AND DAYOFWEEK(a.tanggal) BETWEEN 2 AND 6
        AND a.id IS NULL THEN a.tanggal
    END) as Alpa,
    ROUND(COUNT(CASE WHEN a.status IN ('Hadir','Terlambat') THEN 1 END) * 100.0 / $school_days, 1) as persentase
    FROM tb_siswa s
    LEFT JOIN tb_absensi a ON s.id = a.siswa_id
    AND a.tanggal BETWEEN '$export_start' AND '$export_end'
    WHERE 1=1
    ";
    
    if ($_SESSION['role'] === 'petugas' && !empty($export_user_jurusan)) {
        $export_query .= " AND s.kelas LIKE '%" . mysqli_real_escape_string($koneksi, $export_user_jurusan) . "%'";
    }
    if (!empty($export_kelas)) {
        $export_query .= " AND s.kelas='" . mysqli_real_escape_string($koneksi, $export_kelas) . "'";
    }
    
    $export_query .= " GROUP BY s.id ORDER BY s.kelas ASC, s.nama ASC";
    $export_result = mysqli_query($koneksi, $export_query);
    
    // Generate HTML for PDF
    $html = '
    <html>
    <head>
        <meta charset="utf-8">
        <style>
            @page { margin: 20px; }
            body { font-family: Arial, sans-serif; font-size: 11px; }
            h2 { text-align: center; margin: 0 0 10px 0; color: #1e293b; }
            .info { margin-bottom: 15px; font-size: 10px; }
            table { width: 100%; border-collapse: collapse; margin-top: 10px; }
            th { 
                background: #10b981; 
                color: white; 
                padding: 8px; 
                font-size: 10px;
                border: 1px solid #059669;
            }
            td { 
                padding: 6px 8px; 
                border: 1px solid #e2e8f0;
                font-size: 10px;
            }
            tr:nth-child(even) { background: #f8fafc; }
            .text-center { text-align: center; }
            .text-right { text-align: right; }
            .badge { 
                padding: 3px 8px; 
                border-radius: 10px; 
                font-size: 9px;
                font-weight: bold;
            }
            .badge-hadir { background: #d1fae5; color: #059669; }
            .badge-terlambat { background: #fef3c7; color: #d97706; }
            .badge-izin { background: #dbeafe; color: #2563eb; }
            .badge-sakit { background: #fee2e2; color: #dc2626; }
            .badge-haid { background: #e9d5ff; color: #7c3aed; }
            .badge-alpha { background: #fee2e2; color: #dc2626; }
            .footer { 
                margin-top: 20px; 
                text-align: center; 
                font-size: 9px; 
                color: #64748b;
                border-top: 1px solid #e2e8f0;
                padding-top: 10px;
            }
        </style>
    </head>
    <body>
        <h2>LAPORAN REKAP ABSENSI MINGGUAN</h2>
        <div class="info">
            <strong>Periode:</strong> ' . $export_label . '<br>
            <strong>Hari Sekolah:</strong> ' . $school_days . ' hari<br>
            <strong>Total Siswa:</strong> ' . mysqli_num_rows($export_result) . ' siswa<br>
            <strong>Dicetak:</strong> ' . date('d M Y H:i:s') . ' WIB
        </div>
        <table>
            <thead>
                <tr>
                    <th width="5%">No</th>
                    <th width="12%">NIS</th>
                    <th width="25%">Nama</th>
                    <th width="12%">Kelas</th>
                    <th width="6%">Hadir</th>
                    <th width="6%">Terlambat</th>
                    <th width="6%">Izin</th>
                    <th width="6%">Sakit</th>
                    <th width="6%">Haid</th>
                    <th width="6%">Alpha</th>
                    <th width="8%">%</th>
                </tr>
            </thead>
            <tbody>';
    
    $no = 1;
    $total_hadir = 0;
    $total_terlambat = 0;
    $total_izin = 0;
    $total_sakit = 0;
    $total_haid = 0;
    $total_alpha = 0;
    
    while ($row = mysqli_fetch_assoc($export_result)) {
        $html .= '
                <tr>
                    <td class="text-center">' . $no++ . '</td>
                    <td>' . htmlspecialchars($row['nis']) . '</td>
                    <td>' . htmlspecialchars($row['nama']) . '</td>
                    <td class="text-center">' . htmlspecialchars($row['kelas']) . '</td>
                    <td class="text-center"><span class="badge badge-hadir">' . $row['hadir'] . '</span></td>
                    <td class="text-center"><span class="badge badge-terlambat">' . $row['terlambat'] . '</span></td>
                    <td class="text-center"><span class="badge badge-izin">' . $row['izin'] . '</span></td>
                    <td class="text-center"><span class="badge badge-sakit">' . $row['sakit'] . '</span></td>
                    <td class="text-center"><span class="badge badge-haid">' . $row['haid'] . '</span></td>
                    <td class="text-center"><span class="badge badge-alpha">' . $row['Alpa'] . '</span></td>
                    <td class="text-center" style="font-weight: bold; color: ' . ($row['persentase'] >= 80 ? '#059669' : ($row['persentase'] >= 60 ? '#d97706' : '#dc2626')) . '">' . $row['persentase'] . '%</td>
                </tr>';
        
        $total_hadir += $row['hadir'];
        $total_terlambat += $row['terlambat'];
        $total_izin += $row['izin'];
        $total_sakit += $row['sakit'];
        $total_haid += $row['haid'];
        $total_alpha += $row['Alpa'];
    }
    
    $html .= '
            </tbody>
            <tfoot>
                <tr style="background: #f1f5f9; font-weight: bold;">
                    <td colspan="4" class="text-center">TOTAL</td>
                    <td class="text-center">' . $total_hadir . '</td>
                    <td class="text-center">' . $total_terlambat . '</td>
                    <td class="text-center">' . $total_izin . '</td>
                    <td class="text-center">' . $total_sakit . '</td>
                    <td class="text-center">' . $total_haid . '</td>
                    <td class="text-center">' . $total_alpha . '</td>
                    <td class="text-center">-</td>
                </tr>
            </tfoot>
        </table>
        <div class="footer">
            Sistem Absensi Sholat IRMA - SMK IRMA<br>
            Laporan ini digenerate otomatis oleh sistem
        </div>
    </body>
    </html>';
    
    // Generate PDF
    $dompdf = new Dompdf\Dompdf();
    $dompdf->loadHtml($html);
    $dompdf->setPaper('A4', 'landscape');
    $dompdf->render();
    
    // Download
    $filename = "Rekap_Absensi_" . date('Y-m-d') . ".pdf";
    $dompdf->stream($filename, ['Attachment' => true]);
    exit();
}

// ============================================
// NORMAL PAGE LOAD (bukan export)
// ============================================
$week = getWeekRange($_GET['tanggal'] ?? null);
$start = $week['start'];
$end = $week['end'];
$week_label = date('d M', strtotime($start)) . '-' . date('d M Y', strtotime($end));
$kelas_filter = $_GET['kelas'] ?? '';
$search = $_GET['search'] ?? '';
$tab = $_GET['tab'] ?? 'kelas';
$user_role = $_SESSION['role'];
$user_id = $_SESSION['id_petugas'] ?? null;
$user_jurusan = '';

if ($user_role === 'petugas') {
    $query = mysqli_query($koneksi, "SELECT jurusan_tanggung_jawab FROM tb_petugas WHERE id='$user_id'");
    $petugas = mysqli_fetch_assoc($query);
    $user_jurusan = $petugas['jurusan_tanggung_jawab'] ?? '';
}

$all_kelas = [];
$result = mysqli_query($koneksi, "SELECT DISTINCT kelas FROM tb_siswa ORDER BY kelas ASC");
while ($row = mysqli_fetch_assoc($result)) {
    $all_kelas[] = $row['kelas'];
}

$school_days = countSchoolDays($start, $end);
$query = "
SELECT
s.id, s.nis, s.nama, s.kelas,
COUNT(CASE WHEN a.status = 'Hadir' THEN 1 END) as hadir,
COUNT(CASE WHEN a.status = 'Terlambat' THEN 1 END) as terlambat,
COUNT(CASE WHEN a.status = 'Izin' THEN 1 END) as izin,
COUNT(CASE WHEN a.status = 'Sakit' THEN 1 END) as sakit,
COUNT(CASE WHEN a.status = 'Haid' THEN 1 END) as haid,
COUNT(DISTINCT CASE
WHEN a.tanggal BETWEEN '$start' AND '$end'
AND DAYOFWEEK(a.tanggal) BETWEEN 2 AND 6
AND a.id IS NULL THEN a.tanggal
END) as Alpa,
ROUND(COUNT(CASE WHEN a.status IN ('Hadir','Terlambat') THEN 1 END) * 100.0 / $school_days, 1) as persentase
FROM tb_siswa s
LEFT JOIN tb_absensi a ON s.id = a.siswa_id
AND a.tanggal BETWEEN '$start' AND '$end'
WHERE 1=1
";

if ($user_role === 'petugas' && !empty($user_jurusan)) {
    $query .= " AND s.kelas LIKE '%$user_jurusan%'";
}
if (!empty($kelas_filter)) {
    $kelas_safe = mysqli_real_escape_string($koneksi, $kelas_filter);
    $query .= " AND s.kelas='$kelas_safe'";
}
if (!empty($search)) {
    $search_safe = mysqli_real_escape_string($koneksi, $search);
    $query .= " AND (s.nama LIKE '%$search_safe%' OR s.nis LIKE '%$search_safe%')";
}
$query .= " GROUP BY s.id ORDER BY s.kelas ASC, s.nama ASC";
$result = mysqli_query($koneksi, $query);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Rekap Mingguan - IRMA</title>
<!-- Bootstrap -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<!-- Font Awesome -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<!-- Sidebar CSS -->
<link rel="stylesheet" href="../assets/css/sidebar.css">
<style>
/* ========== MAIN CONTENT - OVERLAY STYLE ========== */
.main-content {
margin-left: 70px !important;
padding: 25px;
background-color: #f5f5f5;
transition: none !important;
}
/* ========== HEADER CARD ========== */
.header-card {
background: white;
border-radius: 15px;
padding: 25px 30px;
box-shadow: 0 2px 10px rgba(0,0,0,0.05);
margin-bottom: 25px;
display: flex;
justify-content: space-between;
align-items: center;
flex-wrap: wrap;
gap: 15px;
}
.header-card h1 {
font-size: 24px;
font-weight: 700;
color: #1e293b;
margin: 0;
display: flex;
align-items: center;
gap: 10px;
}
.header-card .subtitle {
color: #64748b;
font-size: 14px;
margin-top: 5px;
}
.user-menu {
display: flex;
align-items: center;
gap: 15px;
}
.user-avatar {
width: 45px;
height: 45px;
background: linear-gradient(135deg, #10b981, #059669);
border-radius: 50%;
display: flex;
align-items: center;
justify-content: center;
color: white;
font-weight: 600;
font-size: 18px;
}
.user-details {
text-align: right;
}
.user-details .name {
font-weight: 600;
color: #1e293b;
font-size: 14px;
}
.user-details .role {
color: #64748b;
font-size: 12px;
}
/* ========== CONTENT CARD ========== */
.content-card {
background: white;
border-radius: 15px;
box-shadow: 0 2px 15px rgba(0,0,0,0.1);
margin-bottom: 20px;
}
.content-card .card-header {
background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
color: #1e293b;
border-bottom: 2px solid #e2e8f0;
padding: 20px 30px;
border-radius: 15px 15px 0 0;
display: flex;
justify-content: space-between;
align-items: center;
flex-wrap: wrap;
gap: 15px;
}
.content-card .card-header h5 {
margin: 0;
font-size: 16px;
font-weight: 600;
display: flex;
align-items: center;
gap: 10px;
}
.content-card .card-body {
padding: 25px 30px;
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
/* ========== TABS ========== */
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
color: #3b82f6;
border-bottom-color: #3b82f6;
}
.nav-tabs .nav-link.active {
color: #3b82f6;
background: transparent;
border-bottom-color: #3b82f6;
}
/* ========== TABLE ========== */
.table-responsive {
border-radius: 10px;
overflow: hidden;
border: 1px solid #e2e8f0;
}
.table {
margin: 0;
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
display: inline-block;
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
margin-left: 70px !important;
}
.header-card {
flex-direction: column;
text-align: center;
}
.user-menu {
flex-direction: column;
}
.user-details {
text-align: center;
}
.content-card .card-header {
flex-direction: column;
align-items: flex-start;
}
}
@media print {
.no-print {
display: none !important;
}
.content-card {
box-shadow: none;
border: 1px solid #ddd;
}
}
</style>
</head>
<body>
<!-- ========== INCLUDE SIDEBAR ========== -->
<?php include '../layouts/sidebar.php'; ?>
<!-- ========== END SIDEBAR ========== -->
<!-- ========== MAIN CONTENT ========== -->
<main class="main-content">
<!-- HEADER -->
<div class="header-card">
<div>
<h1><i class="fas fa-chart-bar" style="color: #3b82f6;"></i> Rekap Absensi Mingguan</h1>
<p class="subtitle">Laporan kehadiran siswa per minggu</p>
</div>
<div class="user-menu">
<div class="user-details">
<div class="name"><?php echo htmlspecialchars($_SESSION['nama'] ?? 'Admin'); ?></div>
<div class="role"><?php echo ucfirst($_SESSION['role']); ?></div>
</div>
<div class="user-avatar">
<?php echo strtoupper(substr($_SESSION['nama'] ?? 'A', 0, 1)); ?>
</div>
</div>
</div>
<div class="container-fluid p-0">
<div class="content-card">
<div class="card-header">
<h5>
<i class="fas fa-calendar-week"></i> Rekap Periode: <?php echo $week['label']; ?>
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
<h6><i class="fas fa-filter"></i> Filter Data</h6>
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
<option value="">Semua Kelas</option>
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
<i class="fas fa-search me-1"></i>Filter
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
$alpha_class = ($row['Alpa'] >= 2) ? 'alpha-warning' : '';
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
<td><span class="badge badge-status badge-alpha"><?php echo $row['Alpa']; ?></span></td>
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
<strong>Info:</strong> Periode <?php echo $week['label']; ?>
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