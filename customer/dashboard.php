<?php
session_start();
require_once '../config/database.php';
require_once '../config/functions.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'customer') {
    redirect('../login.php');
}

$user_id = $_SESSION['user_id'];

// Ambil data user
$query_user = "SELECT * FROM users WHERE id = $user_id";
$result_user = mysqli_query($conn, $query_user);
$user = mysqli_fetch_assoc($result_user);

// Ambil pesanan terbaru
$query_pesanan = "SELECT * FROM pesanan WHERE user_id = $user_id ORDER BY created_at DESC LIMIT 5";
$result_pesanan = mysqli_query($conn, $query_pesanan);

// Hitung total pesanan
$query_total = "SELECT COUNT(*) as total FROM pesanan WHERE user_id = $user_id";
$result_total = mysqli_query($conn, $query_total);
$row_total = mysqli_fetch_assoc($result_total);
$total_pesanan = $row_total['total'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Customer - GadgetStore</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <!-- HEADER -->
    <header class="header">
        <div class="container">
            <nav class="navbar">
                <a href="../index.php" class="logo">
                    <i class="fas fa-mobile-alt"></i>
                    <span>GadgetStore</span>
                </a>
                
                <ul class="nav-links">
                    <li><a href="../index.php"><i class="fas fa-home"></i> Home</a></li>
                    <li><a href="../produk/index.php"><i class="fas fa-box"></i> Produk</a></li>
                    <li><a href="../keranjang/index.php"><i class="fas fa-shopping-cart"></i> Keranjang</a></li>
                    <li><a href="dashboard.php" style="color: var(--primary);"><i class="fas fa-user"></i> <?php echo $_SESSION['nama']; ?></a></li>
                    <li><a href="../logout.php" class="btn btn-sm btn-danger"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <div class="container">
        <div style="margin: 30px 0;">
            <h1 style="font-size: 2rem; color: var(--dark);">
                <i class="fas fa-tachometer-alt"></i> Dashboard Customer
            </h1>
            <p>Selamat datang, <?php echo $user['nama']; ?>!</p>
        </div>
        
        <!-- STATS -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 40px;">
            <div style="background: white; padding: 20px; border-radius: 10px; box-shadow: 0 3px 10px rgba(0,0,0,0.1); text-align: center;">
                <div style="font-size: 2.5rem; color: var(--primary);">
                    <i class="fas fa-shopping-bag"></i>
                </div>
                <h3>Total Pesanan</h3>
                <p style="font-size: 2rem; font-weight: bold;"><?php echo $total_pesanan; ?></p>
            </div>
            
            <div style="background: white; padding: 20px; border-radius: 10px; box-shadow: 0 3px 10px rgba(0,0,0,0.1); text-align: center;">
                <div style="font-size: 2.5rem; color: var(--secondary);">
                    <i class="fas fa-history"></i>
                </div>
                <h3>Pesanan Aktif</h3>
                <p style="font-size: 2rem; font-weight: bold;">
                    <?php 
                    $query_active = "SELECT COUNT(*) as total FROM pesanan WHERE user_id = $user_id AND status != 'selesai' AND status != 'dibatalkan'";
                    $result_active = mysqli_query($conn, $query_active);
                    $row_active = mysqli_fetch_assoc($result_active);
                    echo $row_active['total'];
                    ?>
                </p>
            </div>
            
            <div style="background: white; padding: 20px; border-radius: 10px; box-shadow: 0 3px 10px rgba(0,0,0,0.1); text-align: center;">
                <div style="font-size: 2.5rem; color: var(--warning);">
                    <i class="fas fa-star"></i>
                </div>
                <h3>Member Since</h3>
                <p style="font-size: 1.2rem; font-weight: bold;">
                    <?php echo date('M Y', strtotime($user['created_at'])); ?>
                </p>
            </div>
        </div>
        
        <!-- MENU -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 15px; margin-bottom: 40px;">
            <a href="profile.php" class="btn" style="background: white; color: var(--dark); justify-content: center;">
                <i class="fas fa-user-edit" style="margin-right: 10px;"></i> Edit Profil
            </a>
            <a href="pesanan.php" class="btn" style="background: white; color: var(--dark); justify-content: center;">
                <i class="fas fa-receipt" style="margin-right: 10px;"></i> Pesanan Saya
            </a>
            <a href="../produk/index.php" class="btn" style="background: white; color: var(--dark); justify-content: center;">
                <i class="fas fa-shopping-bag" style="margin-right: 10px;"></i> Belanja Lagi
            </a>
            <a href="../logout.php" class="btn btn-danger" style="justify-content: center;">
                <i class="fas fa-sign-out-alt" style="margin-right: 10px;"></i> Logout
            </a>
        </div>
        
        <!-- PESANAN TERBARU -->
        <div class="table-container">
            <h2 style="padding: 20px; margin: 0; border-bottom: 1px solid var(--border);">
                <i class="fas fa-history"></i> Pesanan Terbaru
            </h2>
            
            <?php if (mysqli_num_rows($result_pesanan) > 0): ?>
            <table class="table">
                <thead>
                    <tr>
                        <th>Kode Pesanan</th>
                        <th>Tanggal</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($pesanan = mysqli_fetch_assoc($result_pesanan)): ?>
                    <tr>
                        <td><?php echo $pesanan['kode_pesanan']; ?></td>
                        <td><?php echo date('d/m/Y', strtotime($pesanan['created_at'])); ?></td>
                        <td><?php echo formatRupiah($pesanan['total_harga']); ?></td>
                        <td>
                            <?php
                            $status_badge = '';
                            switch($pesanan['status']) {
                                case 'menunggu_pembayaran': 
                                    $status_badge = '<span class="badge badge-pending">Menunggu Pembayaran</span>'; break;
                                case 'diproses': 
                                    $status_badge = '<span class="badge badge-warning">Diproses</span>'; break;
                                case 'dikirim': 
                                    $status_badge = '<span class="badge badge-info">Dikirim</span>'; break;
                                case 'selesai': 
                                    $status_badge = '<span class="badge badge-success">Selesai</span>'; break;
                                case 'dibatalkan': 
                                    $status_badge = '<span class="badge badge-danger">Dibatalkan</span>'; break;
                            }
                            echo $status_badge;
                            ?>
                        </td>
                        <td>
                            <a href="pesanan_detail.php?id=<?php echo $pesanan['id']; ?>" class="btn btn-sm btn-outline">
                                <i class="fas fa-eye"></i> Detail
                            </a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
            <?php else: ?>
            <div style="padding: 40px; text-align: center;">
                <i class="fas fa-shopping-cart" style="font-size: 3rem; color: var(--gray); margin-bottom: 20px;"></i>
                <h3>Belum ada pesanan</h3>
                <p>Mulai belanja sekarang!</p>
                <a href="../produk/index.php" class="btn btn-primary">
                    <i class="fas fa-shopping-bag"></i> Belanja Sekarang
                </a>
            </div>
            <?php endif; ?>
        </div>
    </div>
    
    <footer class="footer">
        <div class="container">
            <p style="text-align: center;">&copy; <?php echo date('Y'); ?> GadgetStore - Customer Dashboard</p>
        </div>
    </footer>
</body>
</html>