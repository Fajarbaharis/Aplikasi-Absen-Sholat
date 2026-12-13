<?php
// File: auth/auto_login.php
// Auto-login checker untuk Remember Me

if (!isset($_SESSION['id_siswa'])) {
    if (isset($_COOKIE['remember_irma_token'])) {
        $cookie_token = $_COOKIE['remember_irma_token'];
        $token_hash = hash('sha256', $cookie_token);
        
        // Cari token di database
        $query = "SELECT user_id FROM tb_remember_tokens WHERE token_hash = '$token_hash' AND expires_at > NOW()";
        $result = mysqli_query($koneksi, $query);
        
        if ($result && mysqli_num_rows($result) === 1) {
            $row = mysqli_fetch_assoc($result);
            $user_id = $row['user_id'];
            
            // Ambil data siswa
            $q_user = mysqli_query($koneksi, "SELECT * FROM tb_siswa WHERE id='$user_id'");
            if ($q_user && mysqli_num_rows($q_user) === 1) {
                $user = mysqli_fetch_assoc($q_user);
                
                // Set Session
                $_SESSION['id_siswa'] = $user['id'];
                $_SESSION['nama'] = $user['nama'];
                $_SESSION['nis'] = $user['nis'];
                $_SESSION['role'] = 'siswa';
                $_SESSION['status'] = 'login';
                
                // Cek First Login
                if ($user['first_login'] == 1) {
                    $_SESSION['force_password_change'] = true;
                    header("location: siswa/ganti_password_pertama.php");
                    exit();
                }
                
                header("location: siswa/halaman_absen.php");
                exit();
            }
        } else {
            // Token invalid/expired, hapus cookie
            setcookie('remember_irma_token', '', time() - 3600, '/');
            $del_q = "DELETE FROM tb_remember_tokens WHERE token_hash = '$token_hash'";
            mysqli_query($koneksi, $del_q);
        }
    }
}
?>