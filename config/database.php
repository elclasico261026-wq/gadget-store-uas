<?php
$host = 'localhost';
$user = 'root';
$pass = '';
$dbname = 'gadget_store_uas';

$conn = mysqli_connect($host, $user, $pass, $dbname);

if (!$conn) {
    die("Koneksi gagal: " . mysqli_connect_error());
}

date_default_timezone_set('Asia/Jakarta');
?>