<?php
session_start();
require_once '../config/database.php';
require_once '../config/functions.php';

if (!isset($_SESSION['user_id'])) {
    $_SESSION['redirect_url'] = $_SERVER['REQUEST_URI'];
    redirect('../login.php');
}

if (!isset($_GET['produk_id'])) {
    redirect('../produk/index.php');
}

$user_id = $_SESSION['user_id'];
$produk_id = intval($_GET['produk_id']);
$jumlah = isset($_GET['jumlah']) ? intval($_GET['jumlah']) : 1;

// Cek stok produk
$query_produk = "SELECT stok FROM produk WHERE id = $produk_id";
$result_produk = mysqli_query($conn, $query_produk);
$produk = mysqli_fetch_assoc($result_produk);

if (!$produk) {
    redirect('../produk/index.php?error=Produk tidak ditemukan');
}

if ($jumlah > $produk['stok']) {
    redirect('../produk/detail.php?id=' . $produk_id . '&error=Stok tidak cukup&stok=' . $produk['stok']);
}

// Cek apakah produk sudah ada di keranjang
$query_cek = "SELECT * FROM keranjang WHERE user_id = $user_id AND produk_id = $produk_id";
$result_cek = mysqli_query($conn, $query_cek);

if (mysqli_num_rows($result_cek) > 0) {
    // Update jumlah
    $item = mysqli_fetch_assoc($result_cek);
    $new_jumlah = $item['jumlah'] + $jumlah;
    
    if ($new_jumlah > $produk['stok']) {
        redirect('../produk/detail.php?id=' . $produk_id . '&error=Stok tidak cukup untuk menambah jumlah&stok=' . $produk['stok']);
    }
    
    $query_update = "UPDATE keranjang SET jumlah = $new_jumlah WHERE id = " . $item['id'];
    
    if (mysqli_query($conn, $query_update)) {
        redirect('../keranjang/index.php?success=Jumlah produk berhasil ditambah');
    } else {
        redirect('../produk/detail.php?id=' . $produk_id . '&error=Gagal menambah ke keranjang');
    }
} else {
    // Tambah baru
    $query_tambah = "INSERT INTO keranjang (user_id, produk_id, jumlah) VALUES ($user_id, $produk_id, $jumlah)";
    
    if (mysqli_query($conn, $query_tambah)) {
        redirect('../keranjang/index.php?success=Produk berhasil ditambahkan ke keranjang');
    } else {
        redirect('../produk/detail.php?id=' . $produk_id . '&error=Gagal menambah ke keranjang');
    }
}
?>