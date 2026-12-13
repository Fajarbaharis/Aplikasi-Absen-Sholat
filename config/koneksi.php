<?php
// File: config/koneksi.php

// Set timezone Indonesia
date_default_timezone_set('Asia/Jakarta');

// Aktifkan error reporting (untuk development)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Database configuration
$host = "localhost";
$user = "root";
$pass = "";
$db   = "db_absen_sholat";

// Membuat koneksi
$koneksi = mysqli_connect($host, $user, $pass, $db);

// Cek koneksi
if (!$koneksi) {
    die("❌ Koneksi Gagal: " . mysqli_connect_error());
}

// Set charset UTF-8
mysqli_set_charset($koneksi, "utf8");

// Start session jika belum
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Generate CSRF token jika belum ada
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Fungsi validasi CSRF token
function validateCSRF($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// ============================================
// HELPER: Get Setting Value
// ============================================
function getSetting($key, $default = '') {
    global $koneksi;
    $key = mysqli_real_escape_string($koneksi, $key);
    $result = mysqli_query($koneksi, "SELECT setting_value FROM tb_settings WHERE setting_key='$key'");
    if ($result && mysqli_num_rows($result) > 0) {
        $row = mysqli_fetch_assoc($result);
        return $row['setting_value'];
    }
    return $default;
}

// ============================================
// HELPER: Update Setting Value
// ============================================
function updateSetting($key, $value, $updated_by = '') {
    global $koneksi;
    $key = mysqli_real_escape_string($koneksi, $key);
    $updated_by = mysqli_real_escape_string($koneksi, $updated_by);
    $value = mysqli_real_escape_string($koneksi, $value);
    
    $result = mysqli_query($koneksi, "
        INSERT INTO tb_settings (setting_key, setting_value, updated_by) 
        VALUES ('$key', '$value', '$updated_by')
        ON DUPLICATE KEY UPDATE setting_value='$value', updated_by='$updated_by'
    ");
    return $result;
}

// Fungsi compress & resize image (SUDAH DIPERBAIKI - PHP 8.1+ Compatible)
function compressAndResizeImage($source, $destination, $max_width = 500, $quality = 80) {
    $image_info = @getimagesize($source);
    if (!$image_info) return false;
    
    $image_type = $image_info[2];
    
    // Load image berdasarkan type
    if ($image_type == IMAGETYPE_JPEG) {
        $image = imagecreatefromjpeg($source);
    } elseif ($image_type == IMAGETYPE_PNG) {
        $image = imagecreatefrompng($source);
        imagealphablending($image, false);
        imagesavealpha($image, true);
    } elseif ($image_type == IMAGETYPE_GIF) {
        $image = imagecreatefromgif($source);
    } else {
        return false;
    }
    
    // Get dimensions (dengan casting int untuk PHP 8.1+)
    $width = (int)imagesx($image);
    $height = (int)imagesy($image);
    
    // Resize jika terlalu besar
    if ($width > $max_width) {
        $new_height = (int)(($height * $max_width) / $width);
        $new_image = imagecreatetruecolor((int)$max_width, (int)$new_height);
        
        // Preserve transparency untuk PNG/GIF
        if ($image_type == IMAGETYPE_PNG || $image_type == IMAGETYPE_GIF) {
            imagealphablending($new_image, false);
            imagesavealpha($new_image, true);
        }
        
        imagecopyresampled($new_image, $image, 0, 0, 0, 0, (int)$max_width, (int)$new_height, $width, $height);
        $image = $new_image;
    }
    
    // Save sebagai JPEG (lebih kecil)
    $result = imagejpeg($image, $destination, $quality);
    imagedestroy($image);
    
    return $result;
}

// Fungsi untuk mendapatkan inisial nama
function getInitials($name) {
    $words = explode(' ', trim($name));
    $initials = '';
    foreach ($words as $word) {
        if (!empty($word)) {
            $initials .= strtoupper($word[0]);
            if (strlen($initials) >= 2) break;
        }
    }
    return $initials;
}
?>