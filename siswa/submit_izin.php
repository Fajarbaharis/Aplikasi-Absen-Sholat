<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
if (!isset($_SESSION['status']) || $_SESSION['role'] !== 'siswa') {
    header("location:../index.php");
    exit();
}
include '../config/koneksi.php';

$id_siswa = $_SESSION['id_siswa'];
$nama = $_SESSION['nama'] ?? '';

// Proses submit
if (isset($_POST['submit'])) {
    $tanggal = $_POST['tanggal'];
    $jenis = $_POST['jenis'];
    $keterangan = trim($_POST['keterangan']);
    
    // Upload bukti (opsional)
    $bukti = null;
    if (isset($_FILES['bukti']) && $_FILES['bukti']['error'] == 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'pdf'];
        $ext = strtolower(pathinfo($_FILES['bukti']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, $allowed)) {
            $bukti_name = 'izin_' . $id_siswa . '_' . time() . '.' . $ext;
            $upload_path = '../uploads/izin/' . $bukti_name;
            if (!file_exists('../uploads/izin')) {
                mkdir('../uploads/izin', 0777, true);
            }
            if (move_uploaded_file($_FILES['bukti']['tmp_name'], $upload_path)) {
                $bukti = $bukti_name;
            }
        }
    }
    
    // Cek sudah submit untuk tanggal ini
    $cek = mysqli_query($koneksi, "SELECT * FROM tb_laporan_izin WHERE siswa_id='$id_siswa' AND tanggal='$tanggal'");
    if (mysqli_num_rows($cek) > 0) {
        $error = "Anda sudah submit laporan untuk tanggal ini.";
    } else {
        $q = mysqli_query($koneksi, "INSERT INTO tb_laporan_izin (siswa_id, tanggal, jenis, keterangan, bukti, status) VALUES ('$id_siswa', '$tanggal', '$jenis', '$keterangan', '$bukti', 'Pending')");
        if ($q) {
            $success = "Laporan berhasil dikirim. Menunggu validasi petugas.";
        } else {
            $error = "Gagal mengirim laporan: " . mysqli_error($koneksi);
        }
    }
}

// Riwayat laporan siswa
$riwayat = mysqli_query($koneksi, "SELECT * FROM tb_laporan_izin WHERE siswa_id='$id_siswa' ORDER BY created_at DESC LIMIT 10");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Submit Izin - IRMA</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #10b981;
            --primary-dark: #059669;
            --danger: #ef4444;
            --warning: #f59e0b;
            --info: #3b82f6;
            --bg: #f0f4f8;
            --card-bg: #ffffff;
            --inner-bg: #f8fafc;
            --text: #1e293b;
            --text-muted: #64748b;
            --shadow: 0 6px 24px rgba(0,0,0,0.06);
            --radius: 20px;
        }

        * { box-sizing: border-box; -webkit-tap-highlight-color: transparent; }

        body {
            background: var(--bg);
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            color: var(--text);
            margin: 0;
            padding: 24px 16px;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: flex-start;
        }

        .main-wrapper {
            width: 100%;
            max-width: 480px;
        }

        /* ✅ OUTER CARD (Kartu Utama) */
        .outer-card {
            background: var(--card-bg);
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            padding: 28px 24px;
            position: relative;
            overflow: hidden;
        }

        .header-text {
            text-align: center;
            margin-bottom: 24px;
        }

        .header-text h2 {
            font-size: 22px;
            font-weight: 800;
            color: var(--text);
            margin: 0 0 6px;
        }

        .header-text p {
            margin: 0;
            color: var(--text-muted);
            font-size: 14px;
        }

        /* ✅ INNER CARDS (Kartu Dalam) */
        .inner-card {
            background: var(--inner-bg);
            border-radius: 16px;
            padding: 20px;
            margin-bottom: 16px;
            border: 1px solid #e2e8f0;
        }

        .inner-card:last-child { margin-bottom: 0; }

        .section-title {
            font-size: 15px;
            font-weight: 700;
            color: var(--text);
            margin: 0 0 18px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .section-title i { color: var(--primary); }

        /* ✅ FORM ELEMENTS - SEMUA KONSISTEN ROUNDED */
        .form-label {
            font-size: 13px;
            font-weight: 600;
            color: var(--text-muted);
            margin-bottom: 8px;
            display: block;
        }

        .form-control, .form-select, textarea.form-control {
            border-radius: 12px !important;
            border: 1.5px solid #e2e8f0 !important;
            padding: 12px 14px !important;
            font-size: 14px !important;
            background: white !important;
            transition: all 0.2s !important;
            width: 100% !important;
            box-sizing: border-box !important;
        }

        .form-control:focus, .form-select:focus, textarea.form-control:focus {
            border-color: var(--primary) !important;
            box-shadow: 0 0 0 3px rgba(16,185,129,0.15) !important;
            outline: none !important;
        }

        /* ✅ TEXTAREA KHUSUS - RAPI & PROPORSIONAL */
        textarea.form-control {
            min-height: 90px !important;
            max-height: 180px !important;
            resize: vertical !important;
            line-height: 1.5 !important;
        }

        /* ✅ CUSTOM FILE INPUT */
        .file-upload-wrapper {
            position: relative;
            border: 2px dashed #cbd5e1;
            border-radius: 12px;
            padding: 24px 20px;
            text-align: center;
            background: white;
            cursor: pointer;
            transition: 0.3s;
        }

        .file-upload-wrapper:hover {
            border-color: var(--primary);
            background: rgba(16,185,129,0.03);
        }

        .file-upload-wrapper input[type="file"] {
            position: absolute;
            top: 0; left: 0; width: 100%; height: 100%;
            opacity: 0; cursor: pointer;
        }

        .file-upload-icon {
            font-size: 28px;
            color: var(--text-muted);
            margin-bottom: 8px;
        }

        .file-upload-text {
            font-size: 13px;
            color: var(--text);
            font-weight: 500;
        }

        .file-upload-hint {
            font-size: 12px;
            color: var(--text-muted);
            margin-top: 4px;
        }

        /* ✅ BUTTONS */
        .btn-submit {
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            color: white;
            border: none;
            border-radius: 14px;
            padding: 14px;
            font-size: 15px;
            font-weight: 700;
            width: 100%;
            box-shadow: 0 6px 20px rgba(16,185,129,0.25);
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            cursor: pointer;
        }

        .btn-submit:active { transform: scale(0.98); }
        .btn-submit:hover { box-shadow: 0 8px 25px rgba(16,185,129,0.35); }

        .btn-back {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            background: white;
            color: var(--text-muted);
            border: 1.5px solid #e2e8f0;
            border-radius: 12px;
            padding: 12px;
            font-weight: 600;
            font-size: 14px;
            width: 100%;
            margin-top: 12px;
            text-decoration: none;
            transition: 0.3s;
        }

        .btn-back:hover { background: #f8fafc; border-color: #cbd5e1; color: var(--text); }

        /* ✅ ALERTS */
        .alert-custom {
            border-radius: 12px;
            border: none;
            padding: 12px 16px;
            font-size: 14px;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 16px;
        }

        .alert-success { background: rgba(16,185,129,0.1); color: var(--primary-dark); }
        .alert-danger { background: rgba(239,68,68,0.1); color: var(--danger); }

        /* ✅ HISTORY TABLE */
        .history-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
        }

        .history-table th {
            text-align: left;
            padding: 10px 12px;
            color: var(--text-muted);
            font-weight: 600;
            border-bottom: 1px solid #e2e8f0;
        }

        .history-table td {
            padding: 10px 12px;
            border-bottom: 1px solid #f1f5f9;
            color: var(--text);
        }

        .history-table tr:last-child td { border-bottom: none; }

        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 4px 10px;
            border-radius: 20px;
            font-weight: 600;
            font-size: 12px;
        }

        .status-pending { background: rgba(245,158,11,0.1); color: var(--warning); }
        .status-disetujui { background: rgba(16,185,129,0.1); color: var(--primary-dark); }
        .status-ditolak { background: rgba(239,68,68,0.1); color: var(--danger); }

        .empty-state {
            text-align: center;
            padding: 24px;
            color: var(--text-muted);
        }

        .empty-state i { font-size: 32px; margin-bottom: 10px; opacity: 0.4; }

        /* ✅ RESPONSIVE */
        @media (max-width: 480px) {
            body { padding: 16px 12px; }
            .outer-card { padding: 22px 18px; }
        }
    </style>
</head>
<body>

    <div class="main-wrapper">
        <div class="outer-card">
            <div class="header-text">
                <h2>Laporan Izin</h2>
                <p>Submit laporan izin, sakit, atau haid</p>
            </div>

            <!-- ✅ ALERTS -->
            <?php if (isset($success)): ?>
            <div class="alert-custom alert-success">
                <i class="fas fa-check-circle"></i> <?php echo $success; ?>
            </div>
            <?php endif; ?>
            <?php if (isset($error)): ?>
            <div class="alert-custom alert-danger">
                <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
            </div>
            <?php endif; ?>

            <!-- ✅ FORM SECTION -->
            <div class="inner-card">
                <h6 class="section-title"><i class="fas fa-file-signature"></i> Form Laporan</h6>
                <form method="POST" enctype="multipart/form-data">
                    
                    <div class="mb-3">
                        <label class="form-label">Tanggal</label>
                        <input type="date" name="tanggal" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Jenis Laporan</label>
                        <select name="jenis" class="form-select" required>
                            <option value="">-- Pilih Jenis --</option>
                            <option value="Izin">Izin</option>
                            <option value="Sakit">Sakit</option>
                            <option value="Haid">Haid</option>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Keterangan</label>
                        <textarea name="keterangan" class="form-control" rows="3" placeholder="Contoh: Sakit demam, izin acara keluarga..." required></textarea>
                    </div>
                    
                    <div class="mb-4">
                        <label class="form-label">Upload Bukti (Opsional)</label>
                        <div class="file-upload-wrapper">
                            <input type="file" name="bukti" accept="image/*,application/pdf">
                            <div class="file-upload-icon"><i class="fas fa-cloud-upload-alt"></i></div>
                            <div class="file-upload-text">Klik atau drop file di sini</div>
                            <div class="file-upload-hint">Format: JPG, PNG, PDF (Max 5MB)</div>
                        </div>
                    </div>
                    
                    <button type="submit" name="submit" class="btn-submit">
                        <i class="fas fa-paper-plane"></i> Kirim Laporan
                    </button>
                    
                    <a href="halaman_absen.php" class="btn-back">
                        <i class="fas fa-arrow-left"></i> Kembali ke Absensi
                    </a>
                </form>
            </div>

            <!-- ✅ HISTORY SECTION -->
            <div class="inner-card">
                <h6 class="section-title"><i class="fas fa-history"></i> Riwayat Laporan</h6>
                <?php if (mysqli_num_rows($riwayat) > 0): ?>
                <div class="table-responsive">
                    <table class="history-table">
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>Jenis</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($r = mysqli_fetch_assoc($riwayat)): 
                                $statusClass = 'status-' . strtolower($r['status']);
                                $icon = $r['status'] == 'Disetujui' ? 'check-circle' : ($r['status'] == 'Ditolak' ? 'times-circle' : 'clock');
                            ?>
                            <tr>
                                <td><?php echo date('d/m', strtotime($r['tanggal'])); ?></td>
                                <td><?php echo htmlspecialchars($r['jenis']); ?></td>
                                <td>
                                    <span class="status-badge <?php echo $statusClass; ?>">
                                        <i class="fas fa-<?php echo $icon; ?>"></i> <?php echo $r['status']; ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-inbox d-block"></i>
                    Belum ada laporan yang dikirim
                </div>
                <?php endif; ?>
            </div>

        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Auto-hide alert setelah 4 detik
        setTimeout(function() {
            const alerts = document.querySelectorAll('.alert-custom');
            alerts.forEach(function(alert) {
                alert.style.opacity = '0';
                alert.style.transform = 'translateY(-10px)';
                setTimeout(() => alert.remove(), 300);
            });
        }, 4000);
    </script>
</body>
</html>