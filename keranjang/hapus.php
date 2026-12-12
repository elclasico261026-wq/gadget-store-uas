<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['user_id'])) {
    redirect('../login.php');
}

if (!isset($_GET['id'])) {
    redirect('index.php');
}

$user_id = $_SESSION['user_id'];
$item_id = intval($_GET['id']);

$query = "DELETE FROM keranjang WHERE id = $item_id AND user_id = $user_id";

if (mysqli_query($conn, $query)) {
    redirect('index.php?success=Item berhasil dihapus dari keranjang');
} else {
    redirect('index.php?error=Gagal menghapus item');
}
?>