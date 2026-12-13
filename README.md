# Absen Sholat IRMA
Sistem Manajemen Absensi Sholat Berbasis Lokasi (Geofencing) untuk lingkungan sekolah. Aplikasi ini dirancang untuk mendigitalisasi proses absensi sholat, meningkatkan akurasi data, dan memudahkan petugas/admin dalam memantau kehadiran siswa secara real-time.

![PHP](https://img.shields.io/badge/PHP-8.1%2B-blue?logo=php)
![MySQL](https://img.shields.io/badge/MySQL-8.4-orange?logo=mysql)
![Bootstrap](https://img.shields.io/badge/Bootstrap-5-purple?logo=bootstrap)
![License](https://img.shields.io/badge/License-MIT-green)

---

## Fitur Utama
| Kategori | Fitur |
| **Absensi GPS** | Validasi radius lokasi masjid/sekolah menggunakan Leaflet.js & Haversine Formula |
| **Multi-Role** | Dashboard terpisah untuk Admin, Petugas (per jurusan), dan Siswa |
| **Izin Digital** | Siswa submit izin/sakit/haid + upload bukti → Petugas validasi real-time |
| **Rekap Otomatis** | Laporan mingguan dengan filter kelas, pencarian, dan export PDF profesional |
| **Keamanan** | CSRF Token, password hashing (bcrypt), validasi MIME type, session secure |
| **First Login Flow** | Wajib ganti password & set username saat pertama kali masuk |
| **Remember Me** | Auto-login 30 hari dengan token terenkripsi & cleanup otomatis |
| **Responsive** | UI modern mobile-first menggunakan Bootstrap 5 & Vanilla JS |

---

## ️ Teknologi yang Digunakan
- **Backend:** PHP 8.1+ (Native), MySQL 8.4
- **Frontend:** HTML5, CSS3, Bootstrap 5, Font Awesome 6
- **Maps & Geolocation:** Leaflet.js + OpenStreetMap
- **PDF Generation:** DomPDF
- **Image Processing:** PHP GD Library
- **Server:** Apache/Nginx (Laragon / XAMPP recommended)

---

## Instalasi & Setup

### 1. Prasyarat
- PHP `>= 8.1` (extension `pdo_mysql`, `gd`, `fileinfo` aktif)
- MySQL `>= 8.0`
- Composer (untuk DomPDF)
- Web Server (Apache/Nginx)

### 2. Langkah Instalasi
```bash
# 1. Clone atau download projek
git clone https://github.com/Fajarbaharis/Aplikasi-Absen-Sholat.git
cd Aplikasi-Absen-Sholat

# 2. Buat database & import struktur
mysql -u root -p -e "CREATE DATABASE db_absen_sholat;"
mysql -u root -p db_absen_sholat < database/db_absen_sholat.sql

# 3. Konfigurasi koneksi database
# Edit file: config/koneksi.php
# Sesuaikan $host, $user, $pass, dan $db

# 4. Install dependency PDF (opsional, untuk fitur export)
composer require dompdf/dompdf

# 5. Set permission folder uploads
chmod -R 777 uploads/
