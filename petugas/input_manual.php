<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
// ✅ INCLUDE KONEKSI DI SINI (WAJIB!)
include '../config/koneksi.php';
// Validasi session
if (!isset($_SESSION['status']) || $_SESSION['role'] !== 'petugas') {
    header("location:../index.php");
    exit();
}
$id_petugas = $_SESSION['id_petugas'] ?? '';
$jurusan_tj = $_SESSION['jurusan_tanggung_jawab'] ?? '';
$success = '';
$error = '';

// Proses input
if (isset($_POST['submit_input'])) {
    $siswa_id = mysqli_real_escape_string($koneksi, $_POST['siswa_id'] ?? '');
    $status = mysqli_real_escape_string($koneksi, $_POST['status'] ?? '');
    $keterangan = mysqli_real_escape_string($koneksi, trim($_POST['keterangan'] ?? ''));
    $tanggal = date('Y-m-d');
    $waktu = date('H:i:s');
    
    if (empty($siswa_id) || empty($status)) {
        $error = "❌ Siswa dan status wajib dipilih!";
    } else {
        $cek = mysqli_query($koneksi, "SELECT * FROM tb_absensi WHERE siswa_id='$siswa_id' AND tanggal='$tanggal'");
        if (mysqli_num_rows($cek) > 0) {
            mysqli_query($koneksi, "UPDATE tb_absensi SET status='$status', waktu='$waktu', keterangan='$keterangan', sumber_input='Input_Manual', diinput_oleh='$id_petugas', diinput_pada=NOW(), lokasi_valid='Ya', perlu_validasi='Tidak' WHERE siswa_id='$siswa_id' AND tanggal='$tanggal'");
            $success = "✅ Data absensi berhasil diperbarui!";
        } else {
            mysqli_query($koneksi, "INSERT INTO tb_absensi (siswa_id, tanggal, waktu, status, keterangan, sumber_input, diinput_oleh, diinput_pada, lokasi_valid, perlu_validasi) VALUES ('$siswa_id', '$tanggal', '$waktu', '$status', '$keterangan', 'Input_Manual', '$id_petugas', NOW(), 'Ya', 'Tidak')");
            $success = "✅ Absensi manual berhasil ditambahkan!";
        }
    }
}

// Get siswa
$siswa_query = mysqli_query($koneksi, "SELECT id, nis, nama, kelas FROM tb_siswa WHERE kelas LIKE '%$jurusan_tj%' ORDER BY kelas, nama ASC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Input Manual - IRMA</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- ✅ SIDEBAR CSS PETUGAS -->
    <link rel="stylesheet" href="../assets/css/sidebar_petugas.css">
    <style>
        :root {
            --primary: #17a2b8;
            --primary-dark: #138496;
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
            margin: 0 0 16px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .section-title i { color: var(--primary); }

        /* ✅ FORM ELEMENTS */
        .form-label {
            font-size: 13px;
            font-weight: 600;
            color: var(--text-muted);
            margin-bottom: 6px;
            display: block;
        }

        .form-control, .form-select {
            border-radius: 12px;
            border: 1.5px solid #e2e8f0;
            padding: 12px 14px;
            font-size: 14px;
            background: white;
            transition: all 0.2s;
            width: 100%;
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(23,162,184,0.15);
            outline: none;
        }

        textarea.form-control {
            min-height: 90px;
            resize: vertical;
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
            box-shadow: 0 6px 20px rgba(23,162,184,0.25);
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            cursor: pointer;
        }

        .btn-submit:active { transform: scale(0.98); }
        .btn-submit:hover { box-shadow: 0 8px 25px rgba(23,162,184,0.35); }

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

        /* ✅ INFO ROW */
        .info-row {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            border-bottom: 1px solid #e2e8f0;
        }
        .info-row:last-child { border-bottom: none; }
        .info-label { color: var(--text-muted); font-size: 13px; font-weight: 500; }
        .info-value { font-weight: 600; font-size: 14px; color: var(--text); }

        /* ✅ RESPONSIVE */
        @media (max-width: 480px) {
            body { padding: 16px 12px; }
            .outer-card { padding: 22px 18px; }
        }
    </style>
</head>
<body>

    <!-- ✅ INCLUDE SIDEBAR PETUGAS -->
    <?php include '../layouts/sidebar_petugas.php'; ?>

    <div class="main-wrapper">
        <div class="outer-card">
            <div class="header-text">
                <h2>Input Absensi Manual</h2>
                <p>Catat kehadiran siswa secara manual</p>
            </div>

            <!-- ✅ ALERTS -->
            <?php if (!empty($success)): ?>
            <div class="alert-custom alert-success">
                <i class="fas fa-check-circle"></i> <?php echo $success; ?>
            </div>
            <?php endif; ?>
            <?php if (!empty($error)): ?>
            <div class="alert-custom alert-danger">
                <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
            </div>
            <?php endif; ?>

            <!-- ✅ INNER CARD 1: INFO PETUGAS -->
            <div class="inner-card">
                <div class="info-row">
                    <span class="info-label">Petugas</span>
                    <span class="info-value"><?php echo htmlspecialchars($_SESSION['nama']); ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Jurusan</span>
                    <span class="info-value"><?php echo htmlspecialchars($jurusan_tj); ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Tanggal & Waktu</span>
                    <span class="info-value"><?php echo date('d M Y, H:i'); ?> WIB</span>
                </div>
            </div>

            <!-- ✅ INNER CARD 2: FORM INPUT -->
            <div class="inner-card">
                <h6 class="section-title"><i class="fas fa-pen-to-square"></i> Form Input</h6>
                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label">Pilih Siswa <span style="color: var(--danger);">*</span></label>
                        <select name="siswa_id" class="form-select" required>
                            <option value="">-- Pilih Siswa --</option>
                            <?php while ($s = mysqli_fetch_assoc($siswa_query)): ?>
                            <option value="<?php echo $s['id']; ?>">
                                <?php echo htmlspecialchars($s['nis']); ?> - <?php echo htmlspecialchars($s['nama']); ?> (<?php echo htmlspecialchars($s['kelas']); ?>)
                            </option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Status Absensi <span style="color: var(--danger);">*</span></label>
                        <select name="status" class="form-select" required>
                            <option value="">-- Pilih Status --</option>
                            <option value="Hadir">Hadir</option>
                            <option value="Terlambat">Terlambat</option>
                            <option value="Izin">Izin</option>
                            <option value="Sakit">Sakit</option>
                            <option value="Haid">Haid</option>
                        </select>
                    </div>

                    <div class="mb-4">
                        <label class="form-label">Keterangan</label>
                        <textarea name="keterangan" class="form-control" rows="3" placeholder="Contoh: Tidak bawa HP, izin acara keluarga..."></textarea>
                    </div>

                    <button type="submit" name="submit_input" class="btn-submit">
                        <i class="fas fa-save"></i> Simpan Absensi
                    </button>
                    
                    <a href="dashboard_petugas.php" class="btn-back">
                        <i class="fas fa-arrow-left"></i> Kembali ke Dashboard
                    </a>
                </form>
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