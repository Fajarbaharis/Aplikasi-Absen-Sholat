<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
if (!isset($_SESSION['status']) || $_SESSION['role'] !== 'admin') {
    header("location:../index.php");
    exit();
}
include '../config/koneksi.php';

$success = '';
$error = '';

// Hapus petugas
if (isset($_GET['hapus'])) {
    $id = mysqli_real_escape_string($koneksi, $_GET['hapus']);
    // Cek apakah petugas punya data input
    $cek_input = mysqli_query($koneksi, "SELECT COUNT(*) as count FROM tb_absensi WHERE diinput_oleh='$id'");
    $row = mysqli_fetch_assoc($cek_input);
    if ($row['count'] > 0) {
        $error = "❌ Petugas tidak bisa dihapus karena sudah memiliki data input!";
    } else {
        $delete = mysqli_query($koneksi, "DELETE FROM tb_petugas WHERE id='$id'");
        if ($delete) {
            $success = "✅ Petugas berhasil dihapus!";
        } else {
            $error = "❌ Gagal menghapus petugas.";
        }
    }
}

// Filter parameters
$filter_jurusan = $_GET['jurusan'] ?? '';
$search = $_GET['search'] ?? '';

// Build query
$query = "SELECT * FROM tb_petugas WHERE 1=1";
if (!empty($filter_jurusan)) {
    $filter_jurusan_safe = mysqli_real_escape_string($koneksi, $filter_jurusan);
    $query .= " AND jurusan_tanggung_jawab='$filter_jurusan_safe'";
}
if (!empty($search)) {
    $search_safe = mysqli_real_escape_string($koneksi, $search);
    $query .= " AND (nama LIKE '%$search_safe%' OR username LIKE '%$search_safe%')";
}

// Urutkan berdasarkan Nama (A-Z)
$query .= " ORDER BY nama ASC";
$result = mysqli_query($koneksi, $query);
$total_data = mysqli_num_rows($result);

// Daftar jurusan untuk filter
$jurusan_list = ['RPL', 'TKJ', 'AKL', 'MPLB', 'DKV', 'TPM', 'TL', 'KL', 'TO', 'PS'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Petugas - IRMA</title>
    
    <!-- ✅ BOOTSTRAP CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- ✅ FONT AWESOME -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- ✅ SIDEBAR CSS -->
    <link rel="stylesheet" href="../assets/css/sidebar.css">
    
    <style>
        body {
            background-color: #f5f5f5;
        }
        
        /* ========== MAIN CONTENT - SIDEBAR TIDAK MENG GESER ========== */
        .main-content {
            margin-left: 70px !important;
            padding: 25px;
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
        .card {
            border-radius: 15px;
            box-shadow: 0 2px 15px rgba(0, 0, 0, 0.1);
            border: none;
        }
        
        /* ✅ HEADER NETRAL (Tidak terlalu mencolok) */
        .card-header {
            background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
            color: #1e293b;
            border-radius: 15px 15px 0 0 !important;
            font-weight: 600;
            padding: 20px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
            border-bottom: 2px solid #e2e8f0;
        }
        
        .card-header h5 {
            margin: 0;
            font-size: 16px;
            display: flex;
            align-items: center;
            gap: 10px;
            color: #1e293b;
        }
        
        .btn-add {
            background: linear-gradient(135deg, #10b981, #059669);
            border: none;
            border-radius: 10px;
            font-weight: 600;
            color: white;
            padding: 10px 20px;
        }
        
        .btn-add:hover {
            background: linear-gradient(135deg, #059669, #047857);
            transform: translateY(-2px);
            transition: 0.3s;
            color: white;
        }
        
        /* ✅ TOMBOL AKSI - INLINE & RAPI */
        .btn-edit {
            background: linear-gradient(135deg, #f59e0b, #d97706);
            border: none;
            border-radius: 8px;
            color: white;
            font-weight: 500;
            padding: 6px 14px;
            font-size: 13px;
            white-space: nowrap;
        }
        
        .btn-edit:hover {
            background: linear-gradient(135deg, #d97706, #b45309);
            color: white;
            transform: translateY(-1px);
        }
        
        .btn-delete {
            background: linear-gradient(135deg, #ef4444, #dc2626);
            border: none;
            border-radius: 8px;
            color: white;
            font-weight: 500;
            padding: 6px 14px;
            font-size: 13px;
            white-space: nowrap;
        }
        
        .btn-delete:hover {
            background: linear-gradient(135deg, #dc2626, #b91c1c);
            color: white;
            transform: translateY(-1px);
        }
        
        .action-buttons {
            display: flex;
            gap: 5px;
            flex-wrap: nowrap;
        }
        
        /* ========== TABLE ========== */
        .table {
            background: white;
            border-radius: 10px;
            overflow: hidden;
        }
        
        .table thead {
            background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
            font-weight: 600;
        }
        
        .table thead th {
            color: #475569;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 15px;
            border: none;
            text-align: left;
        }
        
        /* ✅ ALIGNMENT TABLE CONTENT */
        .table tbody td {
            padding: 15px;
            vertical-align: middle;
            border-bottom: 1px solid #f1f5f9;
            color: #1e293b;
        }
        
        .table tbody td:nth-child(1),
        .table tbody td:nth-child(2) {
            text-align: left;
        }
        
        .table tbody td:nth-child(3),
        .table tbody td:nth-child(4) {
            text-align: center;
        }
        
        .table tbody td:nth-child(5) {
            text-align: center;
        }
        
        .table tbody td:nth-child(6) {
            text-align: center;
        }
        
        .table tbody tr:hover {
            background: #f8fafc;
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
        
        .alert {
            border-radius: 10px;
            border: none;
        }
        
        .badge-level {
            padding: 6px 12px;
            border-radius: 20px;
            font-weight: 500;
            font-size: 0.85rem;
        }
        
        .badge-admin {
            background: rgba(59, 130, 246, 0.1);
            color: #3b82f6;
        }
        
        .badge-petugas {
            background: rgba(16, 185, 129, 0.1);
            color: #10b981;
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
            
            .card-header {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .action-buttons {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <!-- ✅ INCLUDE SIDEBAR -->
    <?php include '../layouts/sidebar.php'; ?>
    
    <!-- ✅ MAIN CONTENT -->
    <main class="main-content">
        <!-- HEADER -->
        <div class="header-card">
            <div>
                <h1><i class="fas fa-user-tie" style="color: #10b981;"></i> Kelola Petugas</h1>
                <p class="subtitle">Kelola data petugas pembimbing</p>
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
            <div class="card">
                <div class="card-header">
                    <h5>
                        <i class="fas fa-list me-2"></i>Daftar Petugas Aktif
                    </h5>
                    <a href="tambah_petugas.php" class="btn btn-add">
                        <i class="fas fa-plus me-1"></i>Tambah Petugas Baru
                    </a>
                </div>
                
                <div class="card-body p-4">
                    <!-- Notifikasi -->
                    <?php if ($success): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php endif; ?>
                    
                    <?php if ($error): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Filter Box -->
                    <div class="filter-box">
                        <h6><i class="fas fa-filter me-2"></i>Filter Data</h6>
                        <form method="GET" action="">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Cari Nama/Username</label>
                                    <input type="text" name="search" class="form-control"
                                        placeholder="Ketik nama atau username..."
                                        value="<?php echo htmlspecialchars($search); ?>">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Jurusan</label>
                                    <select name="jurusan" class="form-select">
                                        <option value="">Semua Jurusan</option>
                                        <?php foreach ($jurusan_list as $j): ?>
                                        <option value="<?php echo $j; ?>"
                                            <?php echo ($filter_jurusan == $j) ? 'selected' : ''; ?>>
                                            <?php echo $j; ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="row mt-3">
                                <div class="col-12">
                                    <button type="submit" class="btn btn-primary me-2">
                                        <i class="fas fa-search me-1"></i>Filter
                                    </button>
                                    <a href="kelola_petugas.php" class="btn btn-secondary">
                                        <i class="fas fa-redo me-1"></i>Reset
                                    </a>
                                    <span class="ms-3 text-muted">
                                        <i class="fas fa-database me-1"></i>
                                        Total: <strong><?php echo $total_data; ?></strong> petugas
                                    </span>
                                </div>
                            </div>
                        </form>
                    </div>
                    
                    <!-- Tabel Petugas -->
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead>
                                <tr>
                                    <th width="5%" class="text-start">No</th>
                                    <th width="20%" class="text-start">Username</th>
                                    <th width="30%" class="text-start">Nama</th>
                                    <th width="20%" class="text-center">Jurusan</th>
                                    <th width="15%" class="text-center">Level</th>
                                    <th width="10%" class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $no = 1;
                                if (mysqli_num_rows($result) > 0):
                                    while ($row = mysqli_fetch_assoc($result)):
                                        $level_badge = ($row['level'] == 'admin') ? 'badge-admin' : 'badge-petugas';
                                ?>
                                <tr>
                                    <td class="text-start"><strong><?php echo $no++; ?></strong></td>
                                    <td class="text-start"><strong><?php echo htmlspecialchars($row['username']); ?></strong></td>
                                    <td class="text-start"><?php echo htmlspecialchars($row['nama']); ?></td>
                                    <td class="text-center"><?php echo htmlspecialchars($row['jurusan_tanggung_jawab']); ?></td>
                                    <td class="text-center">
                                        <span class="badge <?php echo $level_badge; ?> badge-level">
                                            <?php echo ucfirst($row['level']); ?>
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <div class="action-buttons justify-content-center">
                                            <a href="edit_petugas.php?id=<?php echo $row['id']; ?>"
                                                class="btn btn-edit btn-sm" title="Edit">
                                                <i class="fas fa-edit me-1"></i>Edit
                                            </a>
                                            <button type="button" class="btn btn-delete btn-sm"
                                                onclick="confirmDelete(<?php echo $row['id']; ?>, '<?php echo htmlspecialchars($row['nama']); ?>')"
                                                title="Hapus">
                                                <i class="fas fa-trash me-1"></i>Hapus
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                <?php
                                    endwhile;
                                else:
                                ?>
                                <tr>
                                    <td colspan="6" class="text-center py-5 text-muted">
                                        <i class="fas fa-inbox" style="font-size: 48px; margin-bottom: 15px; display: block; color: #cbd5e1;"></i>
                                        Tidak ada data petugas yang ditemukan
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
    
    <!-- Modal Konfirmasi Hapus -->
    <div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-exclamation-triangle me-2"></i>Konfirmasi Hapus
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <i class="fas fa-trash-alt"></i>
                    <h6 class="mb-2 mt-3">Apakah Anda yakin ingin menghapus petugas ini?</h6>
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
    
    <!-- ✅ BOOTSTRAP JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        function confirmDelete(id, nama) {
            const modal = new bootstrap.Modal(document.getElementById('deleteModal'));
            document.getElementById('deleteMessage').textContent = 'Petugas: ' + nama;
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
</body>
</html>