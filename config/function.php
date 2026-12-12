<?php
/**
 * Fungsi Helper untuk GadgetStore
 */

/**
 * Format angka ke format Rupiah
 */
function formatRupiah($angka) {
    return 'Rp ' . number_format($angka, 0, ',', '.');
}

/**
 * Generate kode pesanan unik
 */
function generateKodePesanan() {
    return 'GST' . date('Ymd') . strtoupper(substr(uniqid(), -6));
}

/**
 * Redirect ke URL tertentu
 */
function redirect($url) {
    header("Location: $url");
    exit();
}

/**
 * Cek apakah user sudah login
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

/**
 * Cek apakah user adalah admin
 */
function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] == 'admin';
}

/**
 * Ambil data produk berdasarkan ID
 */
function getProdukById($id) {
    global $conn;
    $id = intval($id);
    $query = "SELECT * FROM produk WHERE id = $id";
    $result = mysqli_query($conn, $query);
    return mysqli_fetch_assoc($result);
}

/**
 * Hitung total item di keranjang user
 */
function getTotalKeranjang($user_id) {
    global $conn;
    $user_id = intval($user_id);
    $query = "SELECT SUM(jumlah) as total FROM keranjang WHERE user_id = $user_id";
    $result = mysqli_query($conn, $query);
    $row = mysqli_fetch_assoc($result);
    return $row['total'] ? $row['total'] : 0;
}

/**
 * Hitung total harga keranjang
 */
function getTotalHargaKeranjang($user_id) {
    global $conn;
    $user_id = intval($user_id);
    $query = "SELECT SUM(k.jumlah * p.harga) as total 
              FROM keranjang k 
              JOIN produk p ON k.produk_id = p.id 
              WHERE k.user_id = $user_id";
    $result = mysqli_query($conn, $query);
    $row = mysqli_fetch_assoc($result);
    return $row['total'] ? $row['total'] : 0;
}

/**
 * Ambil data user berdasarkan ID
 */
function getUserById($id) {
    global $conn;
    $id = intval($id);
    $query = "SELECT * FROM users WHERE id = $id";
    $result = mysqli_query($conn, $query);
    return mysqli_fetch_assoc($result);
}

/**
 * Generate breadcrumb untuk halaman
 */
function generateBreadcrumb($pages) {
    $breadcrumb = '<nav style="margin: 20px 0; color: var(--gray);">';
    $breadcrumb .= '<a href="index.php">Home</a>';
    
    foreach ($pages as $page) {
        if (is_array($page)) {
            $breadcrumb .= ' / <a href="' . $page['url'] . '">' . $page['name'] . '</a>';
        } else {
            $breadcrumb .= ' / <span>' . $page . '</span>';
        }
    }
    
    $breadcrumb .= '</nav>';
    return $breadcrumb;
}

/**
 * Validasi input untuk mencegah SQL injection
 */
function cleanInput($data) {
    global $conn;
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return mysqli_real_escape_string($conn, $data);
}

/**
 * Format tanggal Indonesia
 */
function formatTanggalIndo($date) {
    $hari = array('Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu');
    $bulan = array(
        'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    );
    
    $timestamp = strtotime($date);
    $hari_ini = $hari[date('w', $timestamp)];
    $tanggal = date('j', $timestamp);
    $bulan_ini = $bulan[date('n', $timestamp) - 1];
    $tahun = date('Y', $timestamp);
    
    return "$hari_ini, $tanggal $bulan_ini $tahun";
}

/**
 * Cek apakah produk ada di keranjang user
 */
function isProdukInKeranjang($user_id, $produk_id) {
    global $conn;
    $user_id = intval($user_id);
    $produk_id = intval($produk_id);
    
    $query = "SELECT COUNT(*) as total FROM keranjang 
              WHERE user_id = $user_id AND produk_id = $produk_id";
    $result = mysqli_query($conn, $query);
    $row = mysqli_fetch_assoc($result);
    
    return $row['total'] > 0;
}

/**
 * Ambil jumlah produk di keranjang untuk produk tertentu
 */
function getJumlahProdukKeranjang($user_id, $produk_id) {
    global $conn;
    $user_id = intval($user_id);
    $produk_id = intval($produk_id);
    
    $query = "SELECT jumlah FROM keranjang 
              WHERE user_id = $user_id AND produk_id = $produk_id";
    $result = mysqli_query($conn, $query);
    
    if (mysqli_num_rows($result) > 0) {
        $row = mysqli_fetch_assoc($result);
        return $row['jumlah'];
    }
    
    return 0;
}

/**
 * Tampilkan alert message
 */
function showAlert($type, $message) {
    $classes = [
        'success' => 'alert-success',
        'error' => 'alert-danger',
        'warning' => 'alert-warning',
        'info' => 'alert-info'
    ];
    
    $class = isset($classes[$type]) ? $classes[$type] : 'alert-info';
    
    return '<div class="alert ' . $class . '">' . htmlspecialchars($message) . '</div>';
}

/**
 * Hitung diskon (jika ada fitur diskon)
 */
function hitungDiskon($harga, $diskon) {
    if ($diskon > 0) {
        return $harga - ($harga * $diskon / 100);
    }
    return $harga;
}

/**
 * Generate nomor resi random
 */
function generateNoResi() {
    return 'RES' . date('Ymd') . str_pad(mt_rand(1, 9999), 4, '0', STR_PAD_LEFT);
}

/**
 * Cek stok produk cukup
 */
function cekStokCukup($produk_id, $jumlah) {
    global $conn;
    $produk_id = intval($produk_id);
    $jumlah = intval($jumlah);
    
    $query = "SELECT stok FROM produk WHERE id = $produk_id";
    $result = mysqli_query($conn, $query);
    
    if (mysqli_num_rows($result) > 0) {
        $row = mysqli_fetch_assoc($result);
        return $row['stok'] >= $jumlah;
    }
    
    return false;
}

/**
 * Update stok produk
 */
function updateStokProduk($produk_id, $jumlah) {
    global $conn;
    $produk_id = intval($produk_id);
    $jumlah = intval($jumlah);
    
    $query = "UPDATE produk SET stok = stok - $jumlah WHERE id = $produk_id";
    return mysqli_query($conn, $query);
}

/**
 * Log aktivitas (untuk fitur log)
 */
function logActivity($user_id, $activity, $details = '') {
    global $conn;
    $user_id = intval($user_id);
    $activity = mysqli_real_escape_string($conn, $activity);
    $details = mysqli_real_escape_string($conn, $details);
    
    $query = "INSERT INTO activity_logs (user_id, activity, details, ip_address, user_agent) 
              VALUES ($user_id, '$activity', '$details', '{$_SERVER['REMOTE_ADDR']}', '{$_SERVER['HTTP_USER_AGENT']}')";
    
    return mysqli_query($conn, $query);
}

/**
 * Kirim email notifikasi (placeholder)
 */
function sendEmailNotification($to, $subject, $message) {
    // Ini adalah placeholder, implementasi sesungguhnya membutuhkan konfigurasi SMTP
    $headers = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
    $headers .= "From: GadgetStore <noreply@gadgetstore.com>" . "\r\n";
    
    return mail($to, $subject, $message, $headers);
}

/**
 * Generate pagination
 */
function generatePagination($current_page, $total_pages, $url) {
    if ($total_pages <= 1) return '';
    
    $pagination = '<div class="pagination">';
    
    // Previous button
    if ($current_page > 1) {
        $pagination .= '<a href="' . $url . '?page=' . ($current_page - 1) . '" class="page-link">&laquo; Sebelumnya</a>';
    }
    
    // Page numbers
    for ($i = 1; $i <= $total_pages; $i++) {
        if ($i == $current_page) {
            $pagination .= '<span class="page-link active">' . $i . '</span>';
        } else {
            $pagination .= '<a href="' . $url . '?page=' . $i . '" class="page-link">' . $i . '</a>';
        }
    }
    
    // Next button
    if ($current_page < $total_pages) {
        $pagination .= '<a href="' . $url . '?page=' . ($current_page + 1) . '" class="page-link">Selanjutnya &raquo;</a>';
    }
    
    $pagination .= '</div>';
    
    return $pagination;
}

/**
 * Hitung rating rata-rata produk
 */
function getAverageRating($produk_id) {
    global $conn;
    $produk_id = intval($produk_id);
    
    $query = "SELECT AVG(rating) as avg_rating, COUNT(*) as total_review 
              FROM reviews WHERE produk_id = $produk_id AND status = 'approved'";
    $result = mysqli_query($conn, $query);
    
    return mysqli_fetch_assoc($result);
}

/**
 * Cek apakah user sudah memberikan review untuk produk
 */
function hasUserReviewed($user_id, $produk_id) {
    global $conn;
    $user_id = intval($user_id);
    $produk_id = intval($produk_id);
    
    $query = "SELECT COUNT(*) as total FROM reviews 
              WHERE user_id = $user_id AND produk_id = $produk_id";
    $result = mysqli_query($conn, $query);
    $row = mysqli_fetch_assoc($result);
    
    return $row['total'] > 0;
}

/**
 * Format waktu relatif (contoh: "2 jam yang lalu")
 */
function timeAgo($datetime) {
    $time = strtotime($datetime);
    $now = time();
    $diff = $now - $time;
    
    if ($diff < 60) {
        return 'Baru saja';
    } elseif ($diff < 3600) {
        $mins = floor($diff / 60);
        return $mins . ' menit yang lalu';
    } elseif ($diff < 86400) {
        $hours = floor($diff / 3600);
        return $hours . ' jam yang lalu';
    } elseif ($diff < 604800) {
        $days = floor($diff / 86400);
        return $days . ' hari yang lalu';
    } else {
        return date('d/m/Y', $time);
    }
}

/**
 * Generate token CSRF
 */
function generateCsrfToken() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Validasi token CSRF
 */
function validateCsrfToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Get client IP address
 */
function getClientIp() {
    if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
        return $_SERVER['HTTP_CLIENT_IP'];
    } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        return $_SERVER['HTTP_X_FORWARDED_FOR'];
    } else {
        return $_SERVER['REMOTE_ADDR'];
    }
}

/**
 * Compress image (jika upload gambar)
 */
function compressImage($source, $destination, $quality = 75) {
    $info = getimagesize($source);
    
    if ($info['mime'] == 'image/jpeg') {
        $image = imagecreatefromjpeg($source);
        imagejpeg($image, $destination, $quality);
    } elseif ($info['mime'] == 'image/png') {
        $image = imagecreatefrompng($source);
        imagepng($image, $destination, 9);
    } elseif ($info['mime'] == 'image/webp') {
        $image = imagecreatefromwebp($source);
        imagewebp($image, $destination, $quality);
    }
    
    return $destination;
}

/**
 * Get website settings from database
 */
function getSettings() {
    global $conn;
    $settings = [];
    
    $query = "SELECT setting_key, setting_value FROM settings";
    $result = mysqli_query($conn, $query);
    
    while ($row = mysqli_fetch_assoc($result)) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }
    
    return $settings;
}

/**
 * Truncate text with ellipsis
 */
function truncateText($text, $length = 100) {
    if (strlen($text) > $length) {
        $text = substr($text, 0, $length) . '...';
    }
    return $text;
}

/**
 * Generate sitemap XML (basic)
 */
function generateSitemap() {
    global $conn;
    
    $sitemap = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    $sitemap .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
    
    // Static pages
    $static_pages = ['index.php', 'produk/index.php', 'login.php', 'register.php'];
    
    foreach ($static_pages as $page) {
        $sitemap .= '<url>' . "\n";
        $sitemap .= '<loc>' . BASE_URL . $page . '</loc>' . "\n";
        $sitemap .= '<changefreq>daily</changefreq>' . "\n";
        $sitemap .= '<priority>0.8</priority>' . "\n";
        $sitemap .= '</url>' . "\n";
    }
    
    // Product pages
    $query = "SELECT id FROM produk WHERE status = 'active'";
    $result = mysqli_query($conn, $query);
    
    while ($row = mysqli_fetch_assoc($result)) {
        $sitemap .= '<url>' . "\n";
        $sitemap .= '<loc>' . BASE_URL . 'produk/detail.php?id=' . $row['id'] . '</loc>' . "\n";
        $sitemap .= '<changefreq>weekly</changefreq>' . "\n";
        $sitemap .= '<priority>0.6</priority>' . "\n";
        $sitemap .= '</url>' . "\n";
    }
    
    $sitemap .= '</urlset>';
    
    file_put_contents('sitemap.xml', $sitemap);
}

/**
 * Get current URL
 */
function currentUrl() {
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https" : "http";
    return $protocol . "://" . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'];
}

/**
 * Clean string for URL (slug)
 */
function createSlug($string) {
    $slug = preg_replace('/[^a-z0-9-]+/', '-', strtolower($string));
    $slug = trim($slug, '-');
    return $slug;
}
?>