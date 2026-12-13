<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
if (!isset($_SESSION['status']) || $_SESSION['role'] !== 'admin') {
    header("location:../index.php");
    exit();
}
include '../config/koneksi.php';
include '../config/kelas_list.php';

$success = '';
$error = '';

// Hapus siswa
if (isset($_GET['hapus'])) {
    $id = mysqli_real_escape_string($koneksi, $_GET['hapus']);
    // Cek apakah siswa punya data absensi
    $cek_absen = mysqli_query($koneksi, "SELECT COUNT(*) as count FROM tb_absensi WHERE siswa_id='$id'");
    $row = mysqli_fetch_assoc($cek_absen);
    if ($row['count'] > 0) {
        $error = "❌ Siswa tidak bisa dihapus karena sudah memiliki data absensi!";
    } else {
        $delete = mysqli_query($koneksi, "DELETE FROM tb_siswa WHERE id='$id'");
        if ($delete) {
            $success = "✅ Siswa berhasil dihapus!";
        } else {
            $error = "❌ Gagal menghapus siswa.";
        }
    }
}

// Filter parameters
$filter_kelas = $_GET['kelas'] ?? '';
$filter_jk = $_GET['jk'] ?? '';
$filter_jurusan = $_GET['jurusan'] ?? '';
$search = $_GET['search'] ?? '';

// Build query
$query = "SELECT * FROM tb_siswa WHERE 1=1";
if (!empty($filter_kelas)) {
    $filter_kelas_safe = mysqli_real_escape_string($koneksi, $filter_kelas);
    $query .= " AND kelas='$filter_kelas_safe'";
}
if (!empty($filter_jk)) {
    $filter_jk_safe = mysqli_real_escape_string($koneksi, $filter_jk);
    $query .= " AND jenis_kelamin='$filter_jk_safe'";
}
if (!empty($filter_jurusan)) {
    $filter_jurusan_safe = mysqli_real_escape_string($koneksi, $filter_jurusan);
    $query .= " AND kelas LIKE '%$filter_jurusan_safe%'";
}
if (!empty($search)) {
    $search_safe = mysqli_real_escape_string($koneksi, $search);
    $query .= " AND (nama LIKE '%$search_safe%' OR nis LIKE '%$search_safe%')";
}

// Urutkan berdasarkan Nama (A-Z)
$query .= " ORDER BY nama ASC";
$result = mysqli_query($koneksi, $query);
$total_data = mysqli_num_rows($result);

// Pagination (hanya jika hasil filter > 25)
$per_page = 25;
$show_pagination = ($total_data > $per_page) ? true : false;
if ($show_pagination) {
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    $offset = ($page - 1) * $per_page;
    $total_pages = ceil($total_data / $per_page);
    $query .= " LIMIT $offset, $per_page";
    $result = mysqli_query($koneksi, $query);
}

// Ambil jurusan unik dari kelas_list.php
$jurusan_unik = [];
if (isset($daftar_kelas) && is_array($daftar_kelas)) {
    foreach ($daftar_kelas as $tingkat => $jurusan_array) {
        if (is_array($jurusan_array)) {
            foreach ($jurusan_array as $jurusan => $kelas_array) {
                if (!in_array($jurusan, $jurusan_unik)) {
                    $jurusan_unik[] = $jurusan;
                }
            }
        }
    }
    sort($jurusan_unik);
}

// Ambil semua kelas untuk filter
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
    <title>Kelola Siswa - IRMA</title>
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Sidebar CSS -->
    <link rel="stylesheet" href="../assets/css/sidebar.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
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
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            margin-bottom: 20px;
        }

        .content-card .card-header {
            background: white;
            padding: 20px 30px;
            border-bottom: 1px solid #e2e8f0;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
            border-radius: 15px 15px 0 0;
        }

        .content-card .card-header h5 {
            margin: 0;
            font-size: 16px;
            font-weight: 600;
            color: #1e293b;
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

        /* ========== BUTTONS ========== */
        .btn-action {
            padding: 8px 16px;
            font-weight: 600;
            border-radius: 8px;
            transition: all 0.2s;
            border: none;
        }

        .btn-add {
            background: linear-gradient(135deg, #10b981, #059669);
            color: white;
        }

        .btn-add:hover {
            background: linear-gradient(135deg, #059669, #047857);
            color: white;
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3);
        }

        .btn-import {
            background: linear-gradient(135deg, #f59e0b, #d97706);
            color: white;
        }

        .btn-import:hover {
            background: linear-gradient(135deg, #d97706, #b45309);
            color: white;
            transform: translateY(-1px);
        }

        .btn-edit {
            background: linear-gradient(135deg, #3b82f6, #2563eb);
            color: white;
        }

        .btn-edit:hover {
            background: linear-gradient(135deg, #2563eb, #1d4ed8);
            color: white;
            transform: translateY(-1px);
        }

        .btn-delete {
            background: linear-gradient(135deg, #ef4444, #dc2626);
            color: white;
        }

        .btn-delete:hover {
            background: linear-gradient(135deg, #dc2626, #b91c1c);
            color: white;
            transform: translateY(-1px);
        }

        /* ========== ALERTS ========== */
        .alert {
            border-radius: 10px;
            border: none;
            padding: 15px 20px;
        }

        /* ========== PAGINATION ========== */
        .pagination {
            justify-content: center;
            margin-top: 20px;
        }

        .pagination .page-link {
            border-radius: 8px;
            margin: 0 3px;
            border: 1px solid #e2e8f0;
            color: #3b82f6;
            padding: 8px 12px;
        }

        .pagination .page-item.active .page-link {
            background: linear-gradient(135deg, #3b82f6, #2563eb);
            border-color: #3b82f6;
            color: white;
        }

        /* ========== BADGES ========== */
        .badge-gender {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
        }

        .badge-l {
            background: rgba(59, 130, 246, 0.1);
            color: #3b82f6;
        }

        .badge-p {
            background: rgba(236, 72, 153, 0.1);
            color: #ec4899;
        }

        /* ========== MODAL ========== */
        .modal-content {
            border-radius: 15px;
            border: none;
        }

        .modal-header {
            background: linear-gradient(135deg, #ef4444, #dc2626);
            color: white;
            border-radius: 15px 15px 0 0;
        }

        .modal-body {
            padding: 30px;
            text-align: center;
        }

        .modal-body i {
            font-size: 64px;
            color: #ef4444;
            margin-bottom: 20px;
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
                <h1><i class="fas fa-users" style="color: #10b981;"></i> Kelola Siswa</h1>
                <p class="subtitle">Kelola data siswa sekolah</p>
            </div>
            <div class="user-menu">
                <div class="user-details">
                    <div class="name"><?php echo htmlspecialchars($_SESSION['nama'] ?? 'Admin'); ?></div>
                    <div class="role">Administrator</div>
                </div>
                <div class="user-avatar">
                    <?php echo strtoupper(substr($_SESSION['nama'] ?? 'A', 0, 1)); ?>
                </div>
            </div>
        </div>

        <div class="container-fluid p-0">
            <!-- Notifikasi -->
            <?php if ($success): ?>
            <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm mb-4" role="alert">
                <i class="fas fa-check-circle me-2"></i> <?php echo $success; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>
            
            <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm mb-4" role="alert">
                <i class="fas fa-exclamation-circle me-2"></i> <?php echo $error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>

            <div class="content-card">
                <div class="card-header">
                    <h5><i class="fas fa-list" style="color: #3b82f6;"></i> Daftar Siswa</h5>
                    <div class="d-flex gap-2 flex-wrap">
                        <a href="import_siswa.php" class="btn btn-import btn-action btn-sm">
                            <i class="fas fa-file-import me-1"></i>Import Siswa
                        </a>
                        <a href="tambah_siswa.php" class="btn btn-add btn-action btn-sm">
                            <i class="fas fa-plus me-1"></i>Tambah Siswa Baru
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    <!-- Filter Box -->
                    <div class="filter-box">
                        <h6><i class="fas fa-filter"></i> Filter Data</h6>
                        <form method="GET" action="">
                            <div class="row g-3">
                                <div class="col-md-3">
                                    <label class="form-label">Cari Nama/NIS</label>
                                    <input type="text" name="search" class="form-control"
                                        placeholder="Ketik nama atau NIS..."
                                        value="<?php echo htmlspecialchars($search); ?>">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Jurusan</label>
                                    <select name="jurusan" class="form-select">
                                        <option value="">Semua Jurusan</option>
                                        <?php foreach ($jurusan_unik as $j): ?>
                                        <option value="<?php echo $j; ?>"
                                            <?php echo ($filter_jurusan == $j) ? 'selected' : ''; ?>>
                                            <?php echo $j; ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Kelas</label>
                                    <select name="kelas" class="form-select">
                                        <option value="">Semua Kelas</option>
                                        <?php foreach ($all_kelas as $k): ?>
                                        <option value="<?php echo $k; ?>"
                                            <?php echo ($filter_kelas == $k) ? 'selected' : ''; ?>>
                                            <?php echo $k; ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Jenis Kelamin</label>
                                    <select name="jk" class="form-select">
                                        <option value="">Semua</option>
                                        <option value="L" <?php echo ($filter_jk == 'L') ? 'selected' : ''; ?>>
                                            Laki-laki
                                        </option>
                                        <option value="P" <?php echo ($filter_jk == 'P') ? 'selected' : ''; ?>>
                                            Perempuan
                                        </option>
                                    </select>
                                </div>
                            </div>
                            <div class="row mt-3">
                                <div class="col-12">
                                    <button type="submit" class="btn btn-primary me-2">
                                        <i class="fas fa-search me-1"></i>Filter
                                    </button>
                                    <a href="kelola_siswa.php" class="btn btn-secondary">
                                        <i class="fas fa-redo me-1"></i>Reset
                                    </a>
                                    <span class="ms-3 text-muted">
                                        <i class="fas fa-database me-1"></i>
                                        Total: <strong><?php echo $total_data; ?></strong> siswa
                                    </span>
                                </div>
                            </div>
                        </form>
                    </div>

                    <!-- Tabel Siswa -->
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead>
                                <tr>
                                    <th width="5%">No</th>
                                    <th width="15%">NIS</th>
                                    <th width="30%">Nama</th>
                                    <th width="20%">Kelas</th>
                                    <th width="10%">L/P</th>
                                    <th width="20%">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $no = 1;
                                if (mysqli_num_rows($result) > 0):
                                    while ($row = mysqli_fetch_assoc($result)):
                                        $jk = ($row['jenis_kelamin'] == 'L') ? 'Laki-laki' : 'Perempuan';
                                        $jk_badge = ($row['jenis_kelamin'] == 'L') ? 'badge-l' : 'badge-p';
                                ?>
                                <tr>
                                    <td><?php echo $no++; ?></td>
                                    <td><strong><?php echo htmlspecialchars($row['nis']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($row['nama']); ?></td>
                                    <td><?php echo htmlspecialchars($row['kelas']); ?></td>
                                    <td><span class="badge-gender <?php echo $jk_badge; ?>"><?php echo $jk; ?></span></td>
                                    <td>
                                        <a href="edit_siswa.php?id=<?php echo $row['id']; ?>"
                                            class="btn btn-edit btn-action btn-sm me-1">
                                            <i class="fas fa-edit me-1"></i>Edit
                                        </a>
                                        <button type="button" class="btn btn-delete btn-action btn-sm"
                                            onclick="confirmDelete(<?php echo $row['id']; ?>, '<?php echo htmlspecialchars($row['nama']); ?>')">
                                            <i class="fas fa-trash me-1"></i>Hapus
                                        </button>
                                    </td>
                                </tr>
                                <?php
                                    endwhile;
                                else:
                                ?>
                                <tr>
                                    <td colspan="6" class="text-center py-5 text-muted">
                                        <i class="fas fa-inbox" style="font-size: 48px; margin-bottom: 15px; display: block; color: #cbd5e1;"></i>
                                        Tidak ada data siswa yang ditemukan
                                    </td>
                                </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination -->
                    <?php if ($show_pagination): ?>
                    <nav>
                        <ul class="pagination">
                            <li class="page-item <?php echo ($page <= 1) ? 'disabled' : ''; ?>">
                                <a class="page-link" href="?page=<?php echo $page - 1; ?>&kelas=<?php echo urlencode($filter_kelas); ?>&jk=<?php echo urlencode($filter_jk); ?>&jurusan=<?php echo urlencode($filter_jurusan); ?>&search=<?php echo urlencode($search); ?>">
                                    <i class="fas fa-chevron-left"></i> Prev
                                </a>
                            </li>
                            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                            <li class="page-item <?php echo ($i == $page) ? 'active' : ''; ?>">
                                <a class="page-link" href="?page=<?php echo $i; ?>&kelas=<?php echo urlencode($filter_kelas); ?>&jk=<?php echo urlencode($filter_jk); ?>&jurusan=<?php echo urlencode($filter_jurusan); ?>&search=<?php echo urlencode($search); ?>">
                                    <?php echo $i; ?>
                                </a>
                            </li>
                            <?php endfor; ?>
                            <li class="page-item <?php echo ($page >= $total_pages) ? 'disabled' : ''; ?>">
                                <a class="page-link" href="?page=<?php echo $page + 1; ?>&kelas=<?php echo urlencode($filter_kelas); ?>&jk=<?php echo urlencode($filter_jk); ?>&jurusan=<?php echo urlencode($filter_jurusan); ?>&search=<?php echo urlencode($search); ?>">
                                    Next <i class="fas fa-chevron-right"></i>
                                </a>
                            </li>
                        </ul>
                    </nav>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>

    <!-- Modal Konfirmasi Hapus -->
    <div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="deleteModalLabel">
                        <i class="fas fa-exclamation-triangle me-2"></i>Konfirmasi Hapus
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <i class="fas fa-trash-alt"></i>
                    <h6 class="mb-2">Apakah Anda yakin ingin menghapus siswa ini?</h6>
                    <p class="text-muted mb-0" id="deleteMessage"></p>
                    <p class="text-danger small mt-2"><strong>Peringatan:</strong> Tindakan ini tidak dapat dibatalkan!</p>
                </div>
                <div class="modal-footer border-0 justify-content-center">
                    <button type="button" class="btn btn-secondary px-4" data-bs-dismiss="modal">
                        <i class="fas fa-times me-1"></i>Batal
                    </button>
                    <a href="#" id="confirmDeleteBtn" class="btn btn-danger px-4">
                        <i class="fas fa-trash me-1"></i>Ya, Hapus
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script>
        function confirmDelete(id, nama) {
            const modal = new bootstrap.Modal(document.getElementById('deleteModal'));
            document.getElementById('deleteMessage').textContent = 'Siswa: ' + nama;
            document.getElementById('confirmDeleteBtn').href = '?hapus=' + id;
            modal.show();
        }

        // Auto-hide alert setelah 5 detik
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