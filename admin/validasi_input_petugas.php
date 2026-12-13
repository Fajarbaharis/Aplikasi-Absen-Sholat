<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();

if (!isset($_SESSION['status']) || $_SESSION['role'] !== 'admin') {
    header("location:../index.php");
    exit();
}

include '../config/koneksi.php';

// Proses validasi
if (isset($_POST['action'])) {
    $id_absen = mysqli_real_escape_string($koneksi, $_POST['id_absen']);
    $action = $_POST['action'];
    $id_admin = $_SESSION['id_petugas'] ?? 1;
    
    if ($action === 'setuju') {
        mysqli_query($koneksi, "
            UPDATE tb_absensi 
            SET perlu_validasi = 'Tidak', 
                divalidasi_admin_oleh = '$id_admin', 
                divalidasi_admin_pada = NOW() 
            WHERE id = '$id_absen'
        ");
        $success = "✅ Input manual disetujui!";
    } else {
        mysqli_query($koneksi, "DELETE FROM tb_absensi WHERE id = '$id_absen'");
        $success = "❌ Input manual ditolak (dihapus)!";
    }
    // Redirect untuk mencegah form resubmission
    header("Location: validasi_input_petugas.php");
    exit();
}

// Ambil input manual dari petugas yang pending validasi
$query_pending = mysqli_query($koneksi, "
    SELECT a.*, s.nama, s.kelas, p.nama as nama_petugas 
    FROM tb_absensi a 
    JOIN tb_siswa s ON a.siswa_id = s.id 
    JOIN tb_petugas p ON a.diinput_oleh = p.id 
    WHERE a.sumber_input = 'Input_Manual' 
    AND a.perlu_validasi = 'Ya' 
    AND a.divalidasi_admin_oleh IS NULL
    ORDER BY a.created_at ASC
");

$badge_count = mysqli_num_rows($query_pending);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Validasi Input Petugas - IRMA</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { 
            background: #f5f5f5; 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .navbar { 
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%); 
        }
        .card { 
            border-radius: 15px; 
            box-shadow: 0 2px 15px rgba(0,0,0,0.1); 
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
        }
        .badge-pending {
            background: linear-gradient(135deg, #ffc107, #ff9800);
            color: #000;
            padding: 8px 15px;
            border-radius: 20px;
            font-weight: 600;
        }
        .btn-setuju {
            background: #28a745;
            border: none;
            color: white;
            padding: 5px 15px;
            border-radius: 8px;
            font-weight: 500;
        }
        .btn-setuju:hover {
            background: #218838;
            color: white;
        }
        .btn-tolak {
            background: #dc3545;
            border: none;
            color: white;
            padding: 5px 15px;
            border-radius: 8px;
            font-weight: 500;
        }
        .btn-tolak:hover {
            background: #c82333;
            color: white;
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
        .modal-content {
            border-radius: 15px;
            border: none;
        }
        .modal-header {
            border-radius: 15px 15px 0 0 !important;
            border: none;
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-dark mb-4">
        <div class="container">
            <span class="navbar-brand mb-0 h1">
                <i class="fas fa-check-double me-2"></i>Validasi Input Petugas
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
                    <i class="fas fa-clipboard-list me-2"></i>Input Manual Pending
                </h5>
                <span class="badge-pending">
                    <i class="fas fa-clock me-1"></i><?php echo $badge_count; ?> Perlu Validasi
                </span>
            </div>
            <div class="card-body p-4">
                <?php if (isset($success)): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead>
                            <tr>
                                <th width="5%">No</th>
                                <th width="15%">Siswa</th>
                                <th width="10%">Kelas</th>
                                <th width="12%">Tanggal</th>
                                <th width="10%">Status</th>
                                <th width="15%">Diinput Oleh</th>
                                <th width="13%">Alasan</th>
                                <th width="13%">Waktu Input</th>
                                <th width="12%">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $no = 1;
                            if (mysqli_num_rows($query_pending) > 0) {
                                while ($a = mysqli_fetch_assoc($query_pending)) {
                                    if ($a['status'] == 'Hadir') {
                                        $badge_class = 'bg-success';
                                    } elseif ($a['status'] == 'Terlambat') {
                                        $badge_class = 'bg-warning text-dark';
                                    } else {
                                        $badge_class = 'bg-info text-white';
                                    }
                            ?>
                                <tr>
                                    <td><?php echo $no++; ?></td>
                                    <td><strong><?php echo htmlspecialchars($a['nama']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($a['kelas']); ?></td>
                                    <td><?php echo date('d/m/Y', strtotime($a['tanggal'])); ?></td>
                                    <td><span class="badge <?php echo $badge_class; ?> rounded-pill"><?php echo $a['status']; ?></span></td>
                                    <td><?php echo htmlspecialchars($a['nama_petugas']); ?></td>
                                    <td><?php echo htmlspecialchars($a['keterangan'] ?? '-'); ?></td>
                                    <td><?php echo date('d/m H:i', strtotime($a['created_at'])); ?></td>
                                    <td>
                                        <button type="button" class="btn btn-setuju btn-sm me-1" 
                                                onclick="confirmSetuju(<?php echo $a['id']; ?>, '<?php echo htmlspecialchars($a['nama']); ?>')">
                                            <i class="fas fa-check me-1"></i>Setuju
                                        </button>
                                        <button type="button" class="btn btn-tolak btn-sm" 
                                                onclick="confirmTolak(<?php echo $a['id']; ?>, '<?php echo htmlspecialchars($a['nama']); ?>')">
                                            <i class="fas fa-times me-1"></i>Tolak
                                        </button>
                                    </td>
                                </tr>
                            <?php 
                                } // end while
                            } else {
                            ?>
                                <tr>
                                    <td colspan="9">
                                        <div class="empty-state">
                                            <i class="fas fa-inbox d-block"></i>
                                            <h5 class="mb-2">Tidak ada input manual pending</h5>
                                            <p class="text-muted mb-0">Semua input sudah divalidasi</p>
                                        </div>
                                    </td>
                                </tr>
                            <?php 
                            } // end if
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Konfirmasi Setuju -->
    <div class="modal fade" id="modalSetuju" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title"><i class="fas fa-check-circle me-2"></i>Konfirmasi Setuju</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body text-center py-4">
                    <i class="fas fa-check-circle text-success" style="font-size: 64px;"></i>
                    <h6 class="mt-3 mb-2">Setujui input manual ini?</h6>
                    <p class="text-muted mb-0" id="setujuMessage"></p>
                    <p class="text-success small mt-2"><strong>Data akan masuk ke sistem absensi.</strong></p>
                </div>
                <div class="modal-footer justify-content-center">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <form method="POST" id="formSetuju">
                        <input type="hidden" name="id_absen" id="setujuId">
                        <input type="hidden" name="action" value="setuju">
                        <button type="submit" class="btn btn-success">
                            <i class="fas fa-check me-1"></i>Ya, Setuju
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Konfirmasi Tolak -->
    <div class="modal fade" id="modalTolak" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title"><i class="fas fa-exclamation-triangle me-2"></i>Konfirmasi Tolak</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body text-center py-4">
                    <i class="fas fa-times-circle text-danger" style="font-size: 64px;"></i>
                    <h6 class="mt-3 mb-2">Tolak input manual ini?</h6>
                    <p class="text-muted mb-0" id="tolakMessage"></p>
                    <p class="text-danger small mt-2"><strong>Data akan dihapus permanen!</strong></p>
                </div>
                <div class="modal-footer justify-content-center">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <form method="POST" id="formTolak">
                        <input type="hidden" name="id_absen" id="tolakId">
                        <input type="hidden" name="action" value="tolak">
                        <button type="submit" class="btn btn-danger">
                            <i class="fas fa-times me-1"></i>Ya, Tolak
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
    function confirmSetuju(id, nama) {
        const modal = new bootstrap.Modal(document.getElementById('modalSetuju'));
        document.getElementById('setujuMessage').textContent = 'Siswa: ' + nama;
        document.getElementById('setujuId').value = id;
        modal.show();
    }
    
    function confirmTolak(id, nama) {
        const modal = new bootstrap.Modal(document.getElementById('modalTolak'));
        document.getElementById('tolakMessage').textContent = 'Siswa: ' + nama;
        document.getElementById('tolakId').value = id;
        modal.show();
    }
    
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