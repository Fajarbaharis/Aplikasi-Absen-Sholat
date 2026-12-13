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
$preview_data = [];
$import_ready = false;

// Ambil semua kelas untuk validasi
$valid_kelas = [];
if (isset($daftar_kelas) && is_array($daftar_kelas)) {
    foreach ($daftar_kelas as $tingkat => $jurusan_array) {
        if (is_array($jurusan_array)) {
            foreach ($jurusan_array as $jurusan => $kelas_array) {
                if (is_array($kelas_array)) {
                    foreach ($kelas_array as $kelas) {
                        $valid_kelas[] = $tingkat . ' ' . $kelas;
                    }
                }
            }
        }
    }
}

// Mapping variasi nama kolom (header fleksibel)
$header_map = [
    'nis' => ['nis', 'noinduk', 'nomorinduk', 'noinduksiswa', 'nomorinduksiswa', 'no'],
    'nama' => ['nama', 'namalengkap', 'namasiswa', 'nama_siswa'],
    'kelas' => ['kelas', 'rombel', 'kelasrombel'],
    'jenis_kelamin' => ['jeniskelamin', 'jk', 'kelamin', 'lp', 'gender'],
    'password' => ['password', 'pass', 'katasandi', 'sandip', 'pwd']
];

// Handle file upload & preview
if (isset($_POST['upload_preview'])) {
    if (!isset($_FILES['file_import']) || $_FILES['file_import']['error'] !== UPLOAD_ERR_OK) {
        $error = "❌ File tidak berhasil diupload!";
    } else {
        $file = $_FILES['file_import'];
        $file_ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        
        if (!in_array($file_ext, ['csv', 'xlsx', 'xls'])) {
            $error = "❌ Format file harus CSV atau Excel (.csv, .xlsx, .xls)!";
        } else {
            $temp_file = $file['tmp_name'];
            $_SESSION['import_file'] = $temp_file;
            $_SESSION['import_ext'] = $file_ext;
            $_SESSION['import_file_name'] = $file['name'];
            
            $data = [];
            $errors = [];
            
            if ($file_ext === 'csv') {
                $data = parseCSV($temp_file, $errors);
            } else {
                $data = parseExcel($temp_file, $errors);
            }
            
            if (empty($data)) {
                $error = "❌ File kosong atau format tidak valid!";
                if (!empty($errors)) {
                    $error .= "<br><small>" . implode(', ', $errors) . "</small>";
                }
            } else {
                $preview_data = $data;
                $_SESSION['preview_data'] = $data;
                $_SESSION['import_errors'] = $errors;
                $import_ready = true;
                $success = "✅ File berhasil dibaca! <strong>" . count($data) . "</strong> baris data ditemukan.";
            }
        }
    }
}

// Handle confirm import
if (isset($_POST['confirm_import'])) {
    if (!isset($_SESSION['preview_data'])) {
        $error = "❌ Tidak ada data untuk diimport!";
    } else {
        $data = $_SESSION['preview_data'];
        $success_count = 0;
        $failed_count = 0;
        $failed_rows = [];
        
        foreach ($data as $index => $row) {
            $nis = trim($row['nis'] ?? '');
            $nama = trim($row['nama'] ?? '');
            $kelas = trim($row['kelas'] ?? '');
            $jk = trim($row['jenis_kelamin'] ?? '');
            $password = trim($row['password'] ?? '12345');
            
            $row_errors = [];
            
            if (empty($nis)) $row_errors[] = "NIS kosong";
            if (empty($nama)) $row_errors[] = "Nama kosong";
            if (empty($kelas)) $row_errors[] = "Kelas kosong";
            if (!in_array($kelas, $valid_kelas)) $row_errors[] = "Kelas tidak valid";
            if (empty($jk) || !in_array(strtoupper($jk), ['L', 'P'])) $row_errors[] = "JK harus L atau P";
            
            if (!empty($nis)) {
                $cek = mysqli_query($koneksi, "SELECT id FROM tb_siswa WHERE nis='$nis'");
                if (mysqli_num_rows($cek) > 0) {
                    $row_errors[] = "NIS sudah terdaftar";
                }
            }
            
            if (!empty($row_errors)) {
                $failed_count++;
                $failed_rows[] = [
                    'row' => $index + 2,
                    'nis' => $nis,
                    'nama' => $nama,
                    'errors' => $row_errors
                ];
                continue;
            }
            
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            $insert = mysqli_query($koneksi, "
                INSERT INTO tb_siswa (nis, nama, kelas, jenis_kelamin, password)
                VALUES ('$nis', '$nama', '$kelas', '$jk', '$password_hash')
            ");
            
            if ($insert) {
                $success_count++;
            } else {
                $failed_count++;
                $failed_rows[] = [
                    'row' => $index + 2,
                    'nis' => $nis,
                    'nama' => $nama,
                    'errors' => ["Gagal insert ke database"]
                ];
            }
        }
        
        $imported_by = $_SESSION['username'] ?? $_SESSION['nama'] ?? 'admin';
        $file_name = $_SESSION['import_file_name'] ?? 'import.csv';
        
        mysqli_query($koneksi, "
            INSERT INTO tb_import_log (imported_by, total_rows, success_count, failed_count, file_name)
            VALUES ('$imported_by', " . count($data) . ", $success_count, $failed_count, '$file_name')
        ");
        
        $success = "✅ Import selesai! <strong>$success_count</strong> berhasil, <strong>$failed_count</strong> gagal.";
        
        if (!empty($failed_rows)) {
            $_SESSION['failed_rows'] = $failed_rows;
        }
        
        unset($_SESSION['preview_data']);
        unset($_SESSION['import_file']);
        unset($_SESSION['import_ext']);
        unset($_SESSION['import_errors']);
    }
}

// Download template
if (isset($_GET['download_template'])) {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="template_import_siswa.csv"');
    $output = fopen('php://output', 'w');
    fputcsv($output, ['nis', 'nama', 'kelas', 'jenis_kelamin', 'password']);
    fputcsv($output, ['1001', 'Ahmad Fauzi', 'X RPL 1', 'L', '12345']);
    fputcsv($output, ['1002', 'Siti Nurhaliza', 'X RPL 1', 'P', '']);
    fputcsv($output, ['1003', 'Budi Santoso', 'X RPL 2', 'L', '12345']);
    fclose($output);
    exit();
}

function normalizeHeader($header) {
    if ($header === null) {
        return '';
    }
    return strtolower(trim(str_replace(['_', ' ', '-', '.'], '', (string)$header)));
}

function findColumnIndex($header_row, $variations) {
    foreach ($header_row as $index => $header) {
        $normalized = normalizeHeader($header);
        foreach ($variations as $variation) {
            if ($normalized === normalizeHeader($variation)) {
                return $index;
            }
        }
    }
    return -1;
}

function parseCSV($file, &$errors) {
    $data = [];
    $handle = fopen($file, 'r');
    
    if ($handle === false) {
        $errors[] = "Gagal membuka file CSV";
        return [];
    }
    
    $header_map = [
        'nis' => ['nis', 'noinduk', 'nomorinduk', 'noinduksiswa', 'nomorinduksiswa', 'no'],
        'nama' => ['nama', 'namalengkap', 'namasiswa', 'nama_siswa'],
        'kelas' => ['kelas', 'rombel', 'kelasrombel'],
        'jenis_kelamin' => ['jeniskelamin', 'jk', 'kelamin', 'lp', 'gender'],
        'password' => ['password', 'pass', 'katasandi', 'sandip', 'pwd']
    ];
    
    $header_row = null;
    $row_num = 0;
    
    while (($row = fgetcsv($handle)) !== false && $row_num < 20) {
        $row_num++;
        if (empty($row) || (count($row) == 1 && empty($row[0]))) {
            continue;
        }
        
        $has_nis_header = false;
        foreach ($row as $cell) {
            $normalized = normalizeHeader($cell);
            if (in_array($normalized, $header_map['nis'])) {
                $has_nis_header = true;
                break;
            }
        }
        
        if ($has_nis_header) {
            $header_row = $row;
            break;
        }
    }
    
    if ($header_row === null) {
        $errors[] = "Header tidak ditemukan! Pastikan ada kolom 'NIS' atau 'No Induk' di file.";
        fclose($handle);
        return [];
    }
    
    $col_nis = findColumnIndex($header_row, $header_map['nis']);
    $col_nama = findColumnIndex($header_row, $header_map['nama']);
    $col_kelas = findColumnIndex($header_row, $header_map['kelas']);
    $col_jk = findColumnIndex($header_row, $header_map['jenis_kelamin']);
    $col_password = findColumnIndex($header_row, $header_map['password']);
    
    if ($col_nis < 0 || $col_nama < 0 || $col_kelas < 0 || $col_jk < 0) {
        $missing = [];
        if ($col_nis < 0) $missing[] = "NIS";
        if ($col_nama < 0) $missing[] = "Nama";
        if ($col_kelas < 0) $missing[] = "Kelas";
        if ($col_jk < 0) $missing[] = "JK";
        $errors[] = "Kolom wajib tidak ditemukan: " . implode(', ', $missing);
        fclose($handle);
        return [];
    }
    
    while (($row = fgetcsv($handle)) !== false) {
        if (empty($row) || (count($row) == 1 && empty($row[0]))) {
            continue;
        }
        $data[] = [
            'nis' => isset($row[$col_nis]) ? trim($row[$col_nis]) : '',
            'nama' => isset($row[$col_nama]) ? trim($row[$col_nama]) : '',
            'kelas' => isset($row[$col_kelas]) ? trim($row[$col_kelas]) : '',
            'jenis_kelamin' => isset($row[$col_jk]) ? trim($row[$col_jk]) : '',
            'password' => isset($row[$col_password]) && !empty($row[$col_password]) ? trim($row[$col_password]) : '12345'
        ];
    }
    
    fclose($handle);
    return $data;
}

function parseExcel($file, &$errors) {
    if (!file_exists('../vendor/autoload.php')) {
        $errors[] = "Library PhpSpreadsheet tidak ditemukan. Silakan gunakan format CSV.";
        return [];
    }
    
    require_once '../vendor/autoload.php';
    
    try {
        $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($file);
        $worksheet = $spreadsheet->getActiveSheet();
        $rows = $worksheet->toArray();
        
        if (empty($rows)) {
            $errors[] = "File Excel kosong";
            return [];
        }
        
        $header_map = [
            'nis' => ['nis', 'noinduk', 'nomorinduk', 'noinduksiswa', 'nomorinduksiswa', 'no'],
            'nama' => ['nama', 'namalengkap', 'namasiswa', 'nama_siswa'],
            'kelas' => ['kelas', 'rombel', 'kelasrombel'],
            'jenis_kelamin' => ['jeniskelamin', 'jk', 'kelamin', 'lp', 'gender'],
            'password' => ['password', 'pass', 'katasandi', 'sandip', 'pwd']
        ];
        
        $header_row = null;
        foreach ($rows as $index => $row) {
            if ($index >= 20) break;
            if (empty($row) || (count($row) == 1 && empty(trim($row[0] ?? '')))) {
                continue;
            }
            
            $has_nis_header = false;
            foreach ($row as $cell) {
                $normalized = normalizeHeader($cell);
                if (in_array($normalized, $header_map['nis'])) {
                    $has_nis_header = true;
                    break;
                }
            }
            
            if ($has_nis_header) {
                $header_row = $row;
                break;
            }
        }
        
        if ($header_row === null) {
            $errors[] = "Header tidak ditemukan! Pastikan ada kolom 'NIS' atau 'No Induk' di file.";
            return [];
        }
        
        $col_nis = findColumnIndex($header_row, $header_map['nis']);
        $col_nama = findColumnIndex($header_row, $header_map['nama']);
        $col_kelas = findColumnIndex($header_row, $header_map['kelas']);
        $col_jk = findColumnIndex($header_row, $header_map['jenis_kelamin']);
        $col_password = findColumnIndex($header_row, $header_map['password']);
        
        if ($col_nis < 0 || $col_nama < 0 || $col_kelas < 0 || $col_jk < 0) {
            $missing = [];
            if ($col_nis < 0) $missing[] = "NIS";
            if ($col_nama < 0) $missing[] = "Nama";
            if ($col_kelas < 0) $missing[] = "Kelas";
            if ($col_jk < 0) $missing[] = "JK";
            $errors[] = "Kolom wajib tidak ditemukan: " . implode(', ', $missing);
            return [];
        }
        
        $data = [];
        for ($i = array_search($header_row, $rows) + 1; $i < count($rows); $i++) {
            $row = $rows[$i];
            if (empty($row) || (count($row) == 1 && empty(trim($row[0] ?? '')))) {
                continue;
            }
            $data[] = [
                'nis' => isset($row[$col_nis]) ? trim($row[$col_nis]) : '',
                'nama' => isset($row[$col_nama]) ? trim($row[$col_nama]) : '',
                'kelas' => isset($row[$col_kelas]) ? trim($row[$col_kelas]) : '',
                'jenis_kelamin' => isset($row[$col_jk]) ? trim($row[$col_jk]) : '',
                'password' => isset($row[$col_password]) && !empty($row[$col_password]) ? trim($row[$col_password]) : '12345'
            ];
        }
        
        return $data;
    } catch (Exception $e) {
        $errors[] = "Error membaca Excel: " . $e->getMessage();
        return [];
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Import Siswa - IRMA</title>
    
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
            border: none;
            overflow: hidden;
        }

        .content-card .card-header {
            background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
            color: #1e293b;
            border-bottom: 2px solid #e2e8f0;
            padding: 20px 30px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .content-card .card-body {
            padding: 30px;
        }

        /* ========== UPLOAD BOX ========== */
        .upload-box {
            border: 2px dashed #10b981;
            border-radius: 15px;
            padding: 40px;
            text-align: center;
            background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
            margin-bottom: 20px;
            transition: all 0.3s;
        }

        .upload-box:hover {
            background: linear-gradient(135deg, #eff6ff 0%, #dbeafe 100%);
            border-color: #3b82f6;
            cursor: pointer;
        }

        .upload-icon {
            font-size: 64px;
            color: #10b981;
            margin-bottom: 15px;
        }

        /* ========== STEP BOX ========== */
        .step-box {
            background: white;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
            border-left: 4px solid #10b981;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }

        .step-box.error {
            border-left-color: #ef4444;
        }

        .step-box.warning {
            border-left-color: #f59e0b;
        }

        .step-number {
            background: linear-gradient(135deg, #10b981, #059669);
            color: white;
            width: 35px;
            height: 35px;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            margin-right: 10px;
        }

        /* ========== INFO BOX ========== */
        .info-box {
            background: linear-gradient(135deg, #eff6ff 0%, #dbeafe 100%);
            border-left: 4px solid #3b82f6;
            border-radius: 10px;
            padding: 15px 20px;
            margin-bottom: 25px;
        }

        .info-box h6 {
            color: #1e40af;
            font-weight: 600;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .feature-badge {
            background: rgba(16, 185, 129, 0.1);
            color: #10b981;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 500;
            display: inline-block;
            margin: 3px;
        }

        /* ========== TABLE PREVIEW ========== */
        .table-preview {
            background: white;
            border-radius: 10px;
            overflow: hidden;
            font-size: 0.9rem;
        }

        .table-preview thead {
            background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
            font-weight: 600;
        }

        .table-preview thead th {
            color: #475569;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 15px;
            border: none;
        }

        .table-preview tbody td {
            padding: 12px 15px;
            vertical-align: middle;
            border-bottom: 1px solid #f1f5f9;
        }

        .table-preview tbody tr:hover {
            background: #f8fafc;
        }

        .badge-error {
            background: rgba(239, 68, 68, 0.1);
            color: #ef4444;
            padding: 4px 10px;
            border-radius: 15px;
            font-size: 0.75rem;
            font-weight: 500;
        }

        /* ========== BUTTONS ========== */
        .btn-action {
            padding: 12px 24px;
            font-weight: 600;
            border-radius: 10px;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-upload {
            background: linear-gradient(135deg, #10b981, #059669);
            color: white;
            border: none;
        }

        .btn-upload:hover {
            background: linear-gradient(135deg, #059669, #047857);
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3);
        }

        .btn-import {
            background: linear-gradient(135deg, #3b82f6, #2563eb);
            color: white;
            border: none;
        }

        .btn-import:hover {
            background: linear-gradient(135deg, #2563eb, #1d4ed8);
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(59, 130, 246, 0.3);
        }

        .btn-back {
            background: white;
            color: #64748b;
            border: 1px solid #e2e8f0;
        }

        .btn-back:hover {
            background: #f8fafc;
            color: #1e293b;
            border-color: #cbd5e1;
        }

        .btn-download {
            background: linear-gradient(135deg, #f59e0b, #d97706);
            color: white;
            border: none;
        }

        .btn-download:hover {
            background: linear-gradient(135deg, #d97706, #b45309);
            color: white;
            transform: translateY(-2px);
        }

        /* ========== ALERTS ========== */
        .alert {
            border-radius: 10px;
            border: none;
            padding: 15px 20px;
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

            .upload-box {
                padding: 20px;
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
                <h1><i class="fas fa-file-import" style="color: #3b82f6;"></i> Import Data Siswa</h1>
                <p class="subtitle">Upload dan import data siswa dari file CSV/Excel</p>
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
            <div class="content-card">
                <div class="card-header">
                    <i class="fas fa-cloud-upload-alt" style="color: #10b981;"></i>
                    <span>Upload & Import Siswa</span>
                </div>
                <div class="card-body">
                    <!-- Info Box -->
                    <div class="info-box">
                        <h6><i class="fas fa-info-circle"></i> Panduan Import</h6>
                        <ol class="mb-0 ps-3">
                            <li>Download template CSV/Excel</li>
                            <li>Isi data siswa (bisa pakai header bebas: NIS, No Induk, Nama, JK, dll)</li>
                            <li>Boleh ada judul sekolah di atas header (akan auto-skip)</li>
                            <li>Upload file dan preview data</li>
                            <li>Konfirmasi import jika data sudah benar</li>
                        </ol>
                        <div class="mt-3">
                            <strong>📌 Format Header yang Diterima:</strong>
                            <div class="mt-2">
                                <span class="feature-badge">NIS / No Induk</span>
                                <span class="feature-badge">Nama / Nama Lengkap</span>
                                <span class="feature-badge">Kelas / Rombel</span>
                                <span class="feature-badge">JK / Jenis Kelamin</span>
                                <span class="feature-badge">Password (opsional)</span>
                            </div>
                        </div>
                    </div>

                    <!-- Notifikasi -->
                    <?php if ($success): ?>
                    <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm" role="alert">
                        <i class="fas fa-check-circle me-2"></i> <?php echo $success; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php endif; ?>
                    
                    <?php if ($error): ?>
                    <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm" role="alert">
                        <i class="fas fa-exclamation-circle me-2"></i> <?php echo $error; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php endif; ?>

                    <!-- Step 1: Upload File -->
                    <div class="step-box">
                        <h6 class="mb-3">
                            <span class="step-number">1</span>Upload File
                        </h6>
                        <form method="POST" enctype="multipart/form-data">
                            <div class="upload-box">
                                <i class="fas fa-cloud-upload-alt upload-icon"></i>
                                <h5 class="mb-3">Drag & Drop atau Klik untuk Upload</h5>
                                <p class="text-muted mb-3">Format: CSV atau Excel (.csv, .xlsx, .xls)<br>Max size: 5MB</p>
                                <input type="file" name="file_import" id="file_import" class="form-control w-50 mx-auto" accept=".csv,.xlsx,.xls" required>
                                <small class="text-muted mt-2 d-block">
                                    <i class="fas fa-download me-1"></i>
                                    <a href="?download_template=1" class="text-success fw-bold">Download Template CSV</a>
                                </small>
                            </div>
                            <div class="text-center mt-3">
                                <button type="submit" name="upload_preview" class="btn btn-action btn-upload">
                                    <i class="fas fa-upload"></i> Upload & Preview
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- Step 2: Preview Data -->
                    <?php if ($import_ready && !empty($preview_data)): ?>
                    <div class="step-box">
                        <h6 class="mb-3">
                            <span class="step-number">2</span>Preview Data (<?php echo count($preview_data); ?> baris)
                        </h6>
                        
                        <?php if (!empty($_SESSION['import_errors'])): ?>
                        <div class="alert alert-warning border-0">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            <strong>Peringatan:</strong> <?php echo implode(', ', $_SESSION['import_errors']); ?>
                        </div>
                        <?php endif; ?>
                        
                        <div class="table-responsive">
                            <table class="table table-preview table-hover">
                                <thead>
                                    <tr>
                                        <th width="5%">No</th>
                                        <th width="15%">NIS</th>
                                        <th width="25%">Nama</th>
                                        <th width="20%">Kelas</th>
                                        <th width="10%">JK</th>
                                        <th width="15%">Password</th>
                                        <th width="10%">Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $no = 1;
                                    foreach ($preview_data as $index => $row):
                                        $status = '<span class="badge bg-success">OK</span>';
                                        $row_errors = [];
                                        
                                        if (empty($row['nis'])) $row_errors[] = "NIS kosong";
                                        if (empty($row['nama'])) $row_errors[] = "Nama kosong";
                                        if (!in_array($row['kelas'], $valid_kelas)) $row_errors[] = "Kelas tidak valid";
                                        if (!in_array(strtoupper($row['jenis_kelamin'] ?? ''), ['L', 'P'])) $row_errors[] = "JK tidak valid";
                                        
                                        if (!empty($row_errors)) {
                                            $status = '<span class="badge-error">' . implode(', ', $row_errors) . '</span>';
                                        }
                                    ?>
                                    <tr>
                                        <td><?php echo $no++; ?></td>
                                        <td><strong><?php echo htmlspecialchars($row['nis']); ?></strong></td>
                                        <td><?php echo htmlspecialchars($row['nama']); ?></td>
                                        <td><?php echo htmlspecialchars($row['kelas']); ?></td>
                                        <td><?php echo strtoupper($row['jenis_kelamin'] ?? '-'); ?></td>
                                        <td><?php echo $row['password'] ? '****' : 'default'; ?></td>
                                        <td><?php echo $status; ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <form method="POST" class="mt-4">
                            <div class="d-flex gap-2">
                                <button type="submit" name="confirm_import" class="btn btn-action btn-import flex-fill">
                                    <i class="fas fa-check-circle"></i> Konfirmasi Import
                                </button>
                                <a href="import_siswa.php" class="btn btn-action btn-back flex-fill">
                                    <i class="fas fa-times"></i> Batal
                                </a>
                            </div>
                            <small class="text-muted mt-2 d-block">
                                <i class="fas fa-info-circle me-1"></i>
                                Data dengan error akan di-skip otomatis. Hanya data valid yang akan diimport.
                            </small>
                        </form>
                    </div>
                    <?php endif; ?>

                    <!-- Failed Rows Report -->
                    <?php if (isset($_SESSION['failed_rows']) && !empty($_SESSION['failed_rows'])): ?>
                    <div class="step-box error">
                        <h6 class="mb-3 text-danger">
                            <i class="fas fa-exclamation-circle me-2"></i>Data yang Gagal Diimport (<?php echo count($_SESSION['failed_rows']); ?>)
                        </h6>
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>Baris</th>
                                        <th>NIS</th>
                                        <th>Nama</th>
                                        <th>Error</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($_SESSION['failed_rows'] as $failed): ?>
                                    <tr>
                                        <td><?php echo $failed['row']; ?></td>
                                        <td><?php echo htmlspecialchars($failed['nis']); ?></td>
                                        <td><?php echo htmlspecialchars($failed['nama']); ?></td>
                                        <td class="text-danger"><?php echo implode(', ', $failed['errors']); ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <small class="text-muted">
                            <i class="fas fa-download me-1"></i>
                            <a href="#" class="text-danger" onclick="alert('Fitur download laporan error akan tersedia soon!')">Download Laporan Error</a>
                        </small>
                    </div>
                    <?php
                    unset($_SESSION['failed_rows']);
                    endif;
                    ?>
                </div>
            </div>
        </div>
    </main>

    <script>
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

        // Drag & drop upload
        const uploadBox = document.querySelector('.upload-box');
        const fileInput = document.getElementById('file_import');
        
        if (uploadBox && fileInput) {
            uploadBox.addEventListener('dragover', (e) => {
                e.preventDefault();
                uploadBox.style.background = 'linear-gradient(135deg, #eff6ff 0%, #dbeafe 100%)';
                uploadBox.style.borderColor = '#3b82f6';
            });
            
            uploadBox.addEventListener('dragleave', () => {
                uploadBox.style.background = 'linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%)';
                uploadBox.style.borderColor = '#10b981';
            });
            
            uploadBox.addEventListener('drop', (e) => {
                e.preventDefault();
                uploadBox.style.background = 'linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%)';
                uploadBox.style.borderColor = '#10b981';
                const files = e.dataTransfer.files;
                if (files.length > 0) {
                    fileInput.files = files;
                }
            });
        }
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>