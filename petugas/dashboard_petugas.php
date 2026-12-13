<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
if (!isset($_SESSION['status']) || $_SESSION['role'] !== 'petugas') {
    header("location:../index.php");
    exit();
}
include '../config/koneksi.php';

// Data Petugas
$jurusan_tj = $_SESSION['jurusan_tj'] ?? '';
$id_petugas = $_SESSION['id_petugas'];
$nama_petugas = $_SESSION['nama'] ?? 'Petugas';
$tgl_hari_ini = date('Y-m-d');

// Filter dari URL
$filter_status = $_GET['status'] ?? 'all';
$filter_kelas = mysqli_real_escape_string($koneksi, $_GET['kelas'] ?? 'all');

// Build query
$where = "WHERE s.kelas LIKE '%" . mysqli_real_escape_string($koneksi, $jurusan_tj) . "%'";
if ($filter_kelas !== 'all') {
    $where .= " AND s.kelas = '$filter_kelas'";
}

// Query siswa dengan absensi hari ini
$query = mysqli_query($koneksi, "
SELECT s.*, a.status, a.waktu, a.sumber_input
FROM tb_siswa s
LEFT JOIN tb_absensi a ON s.id = a.siswa_id AND a.tanggal = '$tgl_hari_ini'
$where
ORDER BY s.kelas, s.nama ASC
");

// Filter status di PHP
$siswa_list = [];
while ($row = mysqli_fetch_assoc($query)) {
    $siswa_list[] = $row;
}

// Hitung statistik
$total = count($siswa_list);
$hadir = 0;
$terlambat = 0;
$izin_sakit = 0;
$belum = 0;

foreach ($siswa_list as $s) {
    if ($s['status'] === 'Hadir') $hadir++;
    elseif ($s['status'] === 'Terlambat') $terlambat++;
    elseif (in_array($s['status'], ['Izin', 'Sakit', 'Haid'])) $izin_sakit++;
    else $belum++;
}

// Hitung badge pending izin
$badge_query = mysqli_query($koneksi, "
    SELECT COUNT(*) as count FROM tb_laporan_izin l
    JOIN tb_siswa s ON l.siswa_id = s.id
    WHERE l.status = 'Pending' AND s.kelas LIKE '%" . mysqli_real_escape_string($koneksi, $jurusan_tj) . "%'
");
$badge_data = mysqli_fetch_assoc($badge_query);
$badge = $badge_data['count'] ?? 0;

// Ambil daftar kelas untuk filter
$kelas_query = mysqli_query($koneksi, "SELECT DISTINCT kelas FROM tb_siswa WHERE kelas LIKE '%" . mysqli_real_escape_string($koneksi, $jurusan_tj) . "%' ORDER BY kelas");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Petugas - IRMA</title>
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Sidebar Petugas CSS -->
    <link rel="stylesheet" href="../assets/css/sidebar_petugas.css">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <style>
        :root {
            --primary: #17a2b8;
            --primary-dark: #138496;
            --secondary: #6c757d;
            --success: #10b981;
            --warning: #f59e0b;
            --danger: #ef4444;
            --info: #3b82f6;
            --bg: #f3f4f6;
            --card-bg: #ffffff;
            --text-main: #111827;
            --text-muted: #6b7280;
            --border: #e5e7eb;
            --shadow-sm: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
            --shadow-md: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            --radius: 12px;
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--bg);
            color: var(--text-main);
            margin: 0;
        }

        /* ========== MAIN CONTENT ========== */
        .main-content {
            margin-left: 70px;
            padding: 24px;
            transition: margin-left 0.3s ease;
            min-height: 100vh;
        }

        /* ========== HEADER CARD ========== */
        .header-card {
            background: var(--card-bg);
            border-radius: var(--radius);
            padding: 24px;
            box-shadow: var(--shadow-sm);
            margin-bottom: 24px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 20px;
            border: 1px solid var(--border);
        }

        .header-title h1 {
            font-size: 24px;
            font-weight: 700;
            margin: 0 0 4px 0;
            color: var(--text-main);
        }

        .header-title p {
            margin: 0;
            color: var(--text-muted);
            font-size: 14px;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 16px;
        }

        .user-avatar {
            width: 48px;
            height: 48px;
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 700;
            font-size: 18px;
            box-shadow: var(--shadow-sm);
        }

        .user-details {
            text-align: right;
        }

        .user-details .name {
            font-weight: 600;
            font-size: 15px;
            color: var(--text-main);
            line-height: 1.2;
        }

        .user-details .role {
            color: var(--text-muted);
            font-size: 12px;
        }

        /* ========== STATS GRID ========== */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 20px;
            margin-bottom: 24px;
        }

        .stat-card {
            background: var(--card-bg);
            border-radius: var(--radius);
            padding: 20px;
            box-shadow: var(--shadow-sm);
            display: flex;
            align-items: center;
            gap: 16px;
            border: 1px solid var(--border);
            transition: all 0.2s ease;
        }

        .stat-card:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }

        .stat-icon {
            width: 52px;
            height: 52px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
            flex-shrink: 0;
        }

        .stat-card.hadir .stat-icon { background: rgba(16, 185, 129, 0.1); color: var(--success); }
        .stat-card.terlambat .stat-icon { background: rgba(245, 158, 11, 0.1); color: var(--warning); }
        .stat-card.izin .stat-icon { background: rgba(59, 130, 246, 0.1); color: var(--info); }
        .stat-card.belum .stat-icon { background: rgba(107, 114, 128, 0.1); color: var(--text-muted); }

        .stat-info h3 {
            font-size: 28px;
            font-weight: 700;
            margin: 0 0 2px 0;
            line-height: 1;
        }

        .stat-info p {
            font-size: 13px;
            color: var(--text-muted);
            margin: 0;
            font-weight: 500;
        }

        /* ========== QUICK MENU ========== */
        .quick-menu-section {
            background: var(--card-bg);
            border-radius: var(--radius);
            padding: 24px;
            box-shadow: var(--shadow-sm);
            margin-bottom: 24px;
            border: 1px solid var(--border);
        }

        .section-title {
            font-size: 16px;
            font-weight: 700;
            color: var(--text-main);
            margin: 0 0 20px 0;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .section-title i { color: var(--primary); }

        .quick-menu-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 16px;
        }

        .quick-menu-card {
            background: linear-gradient(135deg, #f8fafc, #f1f5f9);
            border: 1px solid var(--border);
            padding: 20px;
            border-radius: 12px;
            text-decoration: none;
            color: var(--text-main);
            text-align: center;
            transition: all 0.2s ease;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 10px;
        }

        .quick-menu-card:hover {
            background: white;
            border-color: var(--primary);
            box-shadow: 0 4px 12px rgba(23, 162, 184, 0.15);
            transform: translateY(-2px);
        }

        .quick-menu-card i {
            font-size: 24px;
            color: var(--primary);
        }

        .quick-menu-card span {
            font-size: 14px;
            font-weight: 600;
        }

        .quick-menu-card .count-badge {
            background: var(--danger);
            color: white;
            padding: 2px 8px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
        }

        /* ========== CONTENT CARD & TABLE ========== */
        .content-card {
            background: var(--card-bg);
            border-radius: var(--radius);
            box-shadow: var(--shadow-sm);
            border: 1px solid var(--border);
            overflow: hidden;
        }

        .card-header-custom {
            padding: 20px 24px;
            border-bottom: 1px solid var(--border);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 16px;
        }

        .card-header-custom h5 {
            margin: 0;
            font-size: 16px;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .date-badge {
            background: #f3f4f6;
            color: var(--text-muted);
            padding: 6px 12px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
        }

        /* TAB FILTERS */
        .tab-filters {
            padding: 16px 24px;
            background: #f8fafc;
            border-bottom: 1px solid var(--border);
            display: flex;
            gap: 8px;
            overflow-x: auto;
            white-space: nowrap;
        }

        .tab-filter-btn {
            padding: 8px 16px;
            border-radius: 8px;
            border: none;
            background: white;
            color: var(--text-muted);
            font-size: 13px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.2s;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .tab-filter-btn:hover {
            background: #e2e8f0;
            color: var(--text-main);
        }

        .tab-filter-btn.active {
            background: var(--primary);
            color: white;
            box-shadow: 0 2px 4px rgba(23, 162, 184, 0.2);
        }

        /* TABLE STYLING */
        .table-responsive {
            padding: 0;
        }

        .modern-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 14px;
        }

        .modern-table thead th {
            background: #f8fafc;
            color: var(--text-muted);
            font-weight: 600;
            text-transform: uppercase;
            font-size: 11px;
            letter-spacing: 0.5px;
            padding: 14px 24px;
            border-bottom: 1px solid var(--border);
            text-align: left;
        }

        .modern-table tbody td {
            padding: 16px 24px;
            border-bottom: 1px solid var(--border);
            color: var(--text-main);
            vertical-align: middle;
        }

        .modern-table tbody tr:last-child td {
            border-bottom: none;
        }

        .modern-table tbody tr:hover {
            background: #f8fafc;
        }

        .student-name {
            font-weight: 600;
            color: var(--text-main);
        }

        .student-class {
            color: var(--text-muted);
            font-size: 12px;
        }

        /* STATUS BADGES */
        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 10px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 600;
        }

        .badge-hadir { background: rgba(16, 185, 129, 0.1); color: var(--success); }
        .badge-terlambat { background: rgba(245, 158, 11, 0.1); color: var(--warning); }
        .badge-izin { background: rgba(59, 130, 246, 0.1); color: var(--info); }
        .badge-belum { background: rgba(107, 114, 128, 0.1); color: var(--text-muted); }

        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: var(--text-muted);
        }

        .empty-state i {
            font-size: 48px;
            margin-bottom: 16px;
            color: #d1d5db;
        }

        /* FILTER KELAS */
        .kelas-filter-wrapper {
            padding: 16px 24px;
            background: white;
            border-bottom: 1px solid var(--border);
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .btn-reset {
            background: #f3f4f6;
            color: var(--text-muted);
            border: none;
            border-radius: 8px;
            padding: 8px 16px;
            font-size: 13px;
            font-weight: 500;
            cursor: pointer;
            text-decoration: none;
            transition: 0.2s;
        }

        .btn-reset:hover { background: #e5e7eb; color: var(--text-main); }

        /* RESPONSIVE */
        @media (max-width: 768px) {
            .main-content { margin-left: 70px; padding: 16px; }
            .stats-grid { grid-template-columns: 1fr 1fr; }
            .quick-menu-grid { grid-template-columns: 1fr 1fr; }
            .header-card { flex-direction: column; align-items: flex-start; }
            .user-info { width: 100%; justify-content: space-between; }
            .user-details { text-align: left; }
            .modern-table { font-size: 12px; }
            .modern-table thead th, .modern-table tbody td { padding: 12px; }
        }

        @media (max-width: 480px) {
            .stats-grid { grid-template-columns: 1fr; }
            .quick-menu-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <!-- ========== INCLUDE SIDEBAR ========== -->
    <?php include '../layouts/sidebar_petugas.php'; ?>
    
    <!-- ========== MAIN CONTENT ========== -->
    <main class="main-content">
        
        <!-- HEADER CARD -->
        <div class="header-card">
            <div class="header-title">
                <h1>Dashboard Petugas</h1>
                <p>Kelola absensi siswa jurusan <?php echo htmlspecialchars($jurusan_tj); ?></p>
            </div>
            <div class="user-info">
                <div class="user-details">
                    <div class="name"><?php echo htmlspecialchars($nama_petugas); ?></div>
                    <div class="role">Petugas <?php echo htmlspecialchars($jurusan_tj); ?></div>
                </div>
                <div class="user-avatar">
                    <?php echo strtoupper(substr($nama_petugas, 0, 1)); ?>
                </div>
            </div>
        </div>

        <!-- STATS GRID -->
        <div class="stats-grid">
            <div class="stat-card hadir">
                <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
                <div class="stat-info">
                    <h3><?php echo $hadir; ?></h3>
                    <p>Hadir</p>
                </div>
            </div>
            <div class="stat-card terlambat">
                <div class="stat-icon"><i class="fas fa-clock"></i></div>
                <div class="stat-info">
                    <h3><?php echo $terlambat; ?></h3>
                    <p>Terlambat</p>
                </div>
            </div>
            <div class="stat-card izin">
                <div class="stat-icon"><i class="fas fa-file-alt"></i></div>
                <div class="stat-info">
                    <h3><?php echo $izin_sakit; ?></h3>
                    <p>Izin / Sakit</p>
                </div>
            </div>
            <div class="stat-card belum">
                <div class="stat-icon"><i class="fas fa-hourglass-half"></i></div>
                <div class="stat-info">
                    <h3><?php echo $belum; ?></h3>
                    <p>Belum Absen</p>
                </div>
            </div>
        </div>

        <!-- QUICK MENU -->
        <div class="quick-menu-section">
            <h3 class="section-title"><i class="fas fa-rocket"></i> Menu Cepat</h3>
            <div class="quick-menu-grid">
                <a href="input_manual.php" class="quick-menu-card">
                    <i class="fas fa-edit"></i>
                    <span>Input Manual</span>
                </a>
                <a href="validasi_izin.php" class="quick-menu-card">
                    <i class="fas fa-clipboard-check"></i>
                    <span>Validasi Izin</span>
                    <?php if ($badge > 0): ?>
                        <span class="count-badge"><?php echo $badge; ?></span>
                    <?php endif; ?>
                </a>
                <a href="rekap_petugas.php" class="quick-menu-card">
                    <i class="fas fa-chart-bar"></i>
                    <span>Rekap Absen</span>
                </a>
                <a href="../auth/logout.php" class="quick-menu-card" style="color: var(--danger);">
                    <i class="fas fa-sign-out-alt" style="color: var(--danger);"></i>
                    <span>Logout</span>
                </a>
            </div>
        </div>

        <!-- CONTENT CARD (TABLE) -->
        <div class="content-card">
            <div class="card-header-custom">
                <h5><i class="fas fa-users" style="color: var(--primary);"></i> Absensi Hari Ini</h5>
                <span class="date-badge">
                    <i class="fas fa-calendar-alt me-1"></i> <?php echo date('d/m/Y'); ?>
                </span>
            </div>

            <!-- Tab Filter Status -->
            <div class="tab-filters">
                <a href="?status=all&kelas=<?php echo urlencode($filter_kelas); ?>" class="tab-filter-btn <?php echo $filter_status === 'all' ? 'active' : ''; ?>">
                    <i class="fas fa-layer-group"></i> Semua (<?php echo $total; ?>)
                </a>
                <a href="?status=hadir&kelas=<?php echo urlencode($filter_kelas); ?>" class="tab-filter-btn <?php echo $filter_status === 'hadir' ? 'active' : ''; ?>">
                    <i class="fas fa-check"></i> Hadir
                </a>
                <a href="?status=belum&kelas=<?php echo urlencode($filter_kelas); ?>" class="tab-filter-btn <?php echo $filter_status === 'belum' ? 'active' : ''; ?>">
                    <i class="fas fa-clock"></i> Belum
                </a>
                <a href="?status=izin&kelas=<?php echo urlencode($filter_kelas); ?>" class="tab-filter-btn <?php echo $filter_status === 'izin' ? 'active' : ''; ?>">
                    <i class="fas fa-file-alt"></i> Izin/Sakit
                </a>
            </div>

            <!-- Filter Kelas -->
            <form method="GET" class="kelas-filter-wrapper">
                <input type="hidden" name="status" value="<?php echo htmlspecialchars($filter_status); ?>">
                <select name="kelas" class="form-select form-select-sm" onchange="this.form.submit()" style="width: auto; border-radius: 8px; border: 1px solid var(--border);">
                    <option value="all">Semua Kelas</option>
                    <?php while ($k = mysqli_fetch_assoc($kelas_query)): ?>
                        <option value="<?php echo htmlspecialchars($k['kelas']); ?>" <?php if ($filter_kelas == $k['kelas']) echo 'selected'; ?>>
                            <?php echo htmlspecialchars($k['kelas']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
                <a href="?status=<?php echo htmlspecialchars($filter_status); ?>&kelas=all" class="btn-reset">
                    <i class="fas fa-redo me-1"></i> Reset
                </a>
            </form>

            <!-- Tabel Siswa -->
            <div class="table-responsive">
                <table class="modern-table">
                    <thead>
                        <tr>
                            <th width="5%">No</th>
                            <th width="35%">Nama Siswa</th>
                            <th width="20%">Kelas</th>
                            <th width="20%">Status</th>
                            <th width="20%">Waktu</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $no = 1;
                        $displayed = 0;
                        foreach ($siswa_list as $s):
                            // Filter logic
                            if ($filter_status === 'hadir' && !in_array($s['status'], ['Hadir', 'Terlambat'])) continue;
                            if ($filter_status === 'belum' && $s['status'] !== null) continue;
                            if ($filter_status === 'izin' && !in_array($s['status'], ['Izin', 'Sakit', 'Haid'])) continue;

                            // Badge Logic
                            $badge_html = '';
                            if ($s['status'] === 'Hadir') {
                                $badge_html = '<span class="status-badge badge-hadir"><i class="fas fa-check-circle"></i> Hadir</span>';
                            } elseif ($s['status'] === 'Terlambat') {
                                $badge_html = '<span class="status-badge badge-terlambat"><i class="fas fa-clock"></i> Terlambat</span>';
                            } elseif (in_array($s['status'], ['Izin', 'Sakit', 'Haid'])) {
                                $badge_html = '<span class="status-badge badge-izin"><i class="fas fa-file-alt"></i> ' . $s['status'] . '</span>';
                            } else {
                                $badge_html = '<span class="status-badge badge-belum"><i class="fas fa-hourglass-half"></i> Belum</span>';
                            }

                            $displayed++;
                        ?>
                        <tr>
                            <td><strong><?php echo $displayed; ?></strong></td>
                            <td>
                                <div class="student-name"><?php echo htmlspecialchars($s['nama']); ?></div>
                            </td>
                            <td>
                                <span class="student-class"><?php echo htmlspecialchars($s['kelas']); ?></span>
                            </td>
                            <td><?php echo $badge_html; ?></td>
                            <td>
                                <span style="color: var(--text-muted); font-size: 13px;">
                                    <?php echo $s['waktu'] ? date('H:i', strtotime($s['waktu'])) : '-'; ?>
                                </span>
                            </td>
                        </tr>
                        <?php endforeach; ?>

                        <?php if ($displayed === 0): ?>
                        <tr>
                            <td colspan="5">
                                <div class="empty-state">
                                    <i class="fas fa-inbox"></i>
                                    <p>Tidak ada data siswa sesuai filter</p>
                                </div>
                            </td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>