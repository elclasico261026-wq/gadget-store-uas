<?php
session_start();
require_once '../../config/database.php';
require_once '../../config/functions.php';

// Cek apakah user adalah admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    redirect('../../login.php');
}

// Filter status
$status = isset($_GET['status']) ? $_GET['status'] : '';
$search = isset($_GET['search']) ? $_GET['search'] : '';

// Query dasar
$query = "SELECT p.*, u.nama as customer_nama, u.email 
          FROM pesanan p 
          JOIN users u ON p.user_id = u.id 
          WHERE 1=1";

if (!empty($status)) {
    $query .= " AND p.status = '$status'";
}

if (!empty($search)) {
    $query .= " AND (p.kode_pesanan LIKE '%$search%' OR u.nama LIKE '%$search%' OR u.email LIKE '%$search%')";
}

$query .= " ORDER BY p.created_at DESC";

$result = mysqli_query($conn, $query);

// Hitung total per status
$status_counts = [
    'all' => 0,
    'menunggu_pembayaran' => 0,
    'menunggu_konfirmasi' => 0,
    'diproses' => 0,
    'dikirim' => 0,
    'selesai' => 0,
    'dibatalkan' => 0
];

$count_query = "SELECT status, COUNT(*) as total FROM pesanan GROUP BY status";
$count_result = mysqli_query($conn, $count_query);
while ($row = mysqli_fetch_assoc($count_result)) {
    $status_counts[$row['status']] = $row['total'];
    $status_counts['all'] += $row['total'];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Pesanan - Admin GadgetStore</title>
    <link rel="stylesheet" href="../../css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .status-filter {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }
        
        .status-filter a {
            padding: 10px 20px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s;
        }
        
        .status-filter a.active {
            background: var(--primary);
            color: white;
        }
        
        .status-filter a:not(.active) {
            background: #f3f4f6;
            color: var(--dark);
        }
        
        .status-filter a:not(.active):hover {
            background: #e5e7eb;
        }
        
        .status-count {
            margin-left: 8px;
            background: rgba(255,255,255,0.2);
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 0.8rem;
        }
        
        .search-container {
            display: flex;
            gap: 15px;
            margin-bottom: 30px;
        }
        
        .order-actions {
            display: flex;
            gap: 5px;
        }
    </style>
</head>
<body>
    <!-- HEADER -->
    <header class="header">
        <div class="container">
            <nav class="navbar">
                <a href="../../index.php" class="logo">
                    <i class="fas fa-mobile-alt"></i>
                    <span>GadgetStore</span>
                </a>
                
                <ul class="nav-links">
                    <li><a href="../../index.php"><i class="fas fa-home"></i> Home</a></li>
                    <li><a href="../index.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                    <li><a href="../produk/index.php"><i class="fas fa-box"></i> Produk</a></li>
                    <li><a href="index.php" style="color: var(--primary);"><i class="fas fa-receipt"></i> Pesanan</a></li>
                    <li><a href="../users/index.php"><i class="fas fa-users"></i> Users</a></li>
                    <li><a href="../../logout.php" class="btn btn-sm btn-danger"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <div class="container">
        <div style="margin: 30px 0;">
            <h1 style="font-size: 2rem; color: var(--dark);">
                <i class="fas fa-shopping-cart"></i> Kelola Pesanan
            </h1>
            <p>Total <?php echo $status_counts['all']; ?> pesanan terdaftar</p>
        </div>
        
        <!-- STATUS FILTER -->
        <div class="status-filter">
            <a href="index.php" class="<?php echo empty($status) ? 'active' : ''; ?>">
                Semua <span class="status-count"><?php echo $status_counts['all']; ?></span>
            </a>
            <a href="index.php?status=menunggu_pembayaran" class="<?php echo $status == 'menunggu_pembayaran' ? 'active' : ''; ?>">
                Menunggu Bayar <span class="status-count"><?php echo $status_counts['menunggu_pembayaran']; ?></span>
            </a>
            <a href="index.php?status=menunggu_konfirmasi" class="<?php echo $status == 'menunggu_konfirmasi' ? 'active' : ''; ?>">
                Menunggu Konfirmasi <span class="status-count"><?php echo $status_counts['menunggu_konfirmasi']; ?></span>
            </a>
            <a href="index.php?status=diproses" class="<?php echo $status == 'diproses' ? 'active' : ''; ?>">
                Diproses <span class="status-count"><?php echo $status_counts['diproses']; ?></span>
            </a>
            <a href="index.php?status=dikirim" class="<?php echo $status == 'dikirim' ? 'active' : ''; ?>">
                Dikirim <span class="status-count"><?php echo $status_counts['dikirim']; ?></span>
            </a>
            <a href="index.php?status=selesai" class="<?php echo $status == 'selesai' ? 'active' : ''; ?>">
                Selesai <span class="status-count"><?php echo $status_counts['selesai']; ?></span>
            </a>
            <a href="index.php?status=dibatalkan" class="<?php echo $status == 'dibatalkan' ? 'active' : ''; ?>">
                Dibatalkan <span class="status-count"><?php echo $status_counts['dibatalkan']; ?></span>
            </a>
        </div>
        
        <!-- SEARCH -->
        <div class="search-container">
            <form method="GET" action="" style="display: flex; flex: 1; gap: 15px;">
                <input type="text" 
                       name="search" 
                       class="form-control" 
                       placeholder="Cari kode pesanan atau nama customer..."
                       value="<?php echo htmlspecialchars($search); ?>">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-search"></i> Cari
                </button>
                <?php if (!empty($search) || !empty($status)): ?>
                    <a href="index.php" class="btn btn-outline">
                        <i class="fas fa-redo"></i> Reset
                    </a>
                <?php endif; ?>
            </form>
        </div>
        
        <!-- ORDERS TABLE -->
        <div class="table-container">
            <table class="table">
                <thead>
                    <tr>
                        <th>Kode Pesanan</th>
                        <th>Customer</th>
                        <th>Tanggal</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Metode Bayar</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($pesanan = mysqli_fetch_assoc($result)): 
                        $status_badge = '';
                        switch($pesanan['status']) {
                            case 'menunggu_pembayaran': 
                                $status_badge = '<span class="badge badge-pending">Menunggu Bayar</span>'; break;
                            case 'menunggu_konfirmasi': 
                                $status_badge = '<span class="badge badge-warning">Menunggu Konfirmasi</span>'; break;
                            case 'diproses': 
                                $status_badge = '<span class="badge badge-info">Diproses</span>'; break;
                            case 'dikirim': 
                                $status_badge = '<span class="badge badge-primary">Dikirim</span>'; break;
                            case 'selesai': 
                                $status_badge = '<span class="badge badge-success">Selesai</span>'; break;
                            case 'dibatalkan': 
                                $status_badge = '<span class="badge badge-danger">Dibatalkan</span>'; break;
                        }
                    ?>
                    <tr>
                        <td>
                            <strong><?php echo $pesanan['kode_pesanan']; ?></strong>
                            <p style="margin: 5px 0 0 0; color: var(--gray); font-size: 0.85rem;">
                                ID: <?php echo $pesanan['id']; ?>
                            </p>
                        </td>
                        <td>
                            <strong><?php echo $pesanan['customer_nama']; ?></strong>
                            <p style="margin: 5px 0 0 0; color: var(--gray); font-size: 0.85rem;">
                                <?php echo $pesanan['email']; ?>
                            </p>
                        </td>
                        <td><?php echo date('d/m/Y', strtotime($pesanan['created_at'])); ?></td>
                        <td style="font-weight: bold; color: var(--primary);">
                            <?php echo formatRupiah($pesanan['total_harga']); ?>
                        </td>
                        <td><?php echo $status_badge; ?></td>
                        <td>
                            <?php 
                            $metode = str_replace('_', ' ', $pesanan['metode_pembayaran']);
                            echo ucwords($metode); 
                            ?>
                        </td>
                        <td>
                            <div class="order-actions">
                                <a href="detail.php?id=<?php echo $pesanan['id']; ?>" class="btn btn-sm btn-outline" title="Detail">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <a href="edit.php?id=<?php echo $pesanan['id']; ?>" class="btn btn-sm btn-outline" title="Edit">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <a href="cetak.php?id=<?php echo $pesanan['id']; ?>" target="_blank" class="btn btn-sm btn-outline" title="Cetak">
                                    <i class="fas fa-print"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
            
            <?php if (mysqli_num_rows($result) == 0): ?>
            <div style="padding: 40px; text-align: center;">
                <i class="fas fa-shopping-cart" style="font-size: 3rem; color: var(--gray); margin-bottom: 20px;"></i>
                <h3>Tidak ada pesanan</h3>
                <p>Tidak ditemukan pesanan dengan filter yang dipilih</p>
                <a href="index.php" class="btn btn-primary">
                    <i class="fas fa-redo"></i> Tampilkan Semua
                </a>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- QUICK STATS -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-top: 40px;">
            <div style="background: white; padding: 20px; border-radius: 10px; box-shadow: 0 3px 10px rgba(0,0,0,0.08); text-align: center;">
                <div style="font-size: 2rem; color: var(--primary);">
                    <i class="fas fa-money-bill-wave"></i>
                </div>
                <h3>Total Pendapatan</h3>
                <p style="font-size: 1.5rem; font-weight: bold; color: var(--primary);">
                    <?php 
                    $query_revenue = "SELECT SUM(total_harga) as total FROM pesanan WHERE status = 'selesai'";
                    $result_revenue = mysqli_query($conn, $query_revenue);
                    $revenue = mysqli_fetch_assoc($result_revenue);
                    echo formatRupiah($revenue['total'] ?: 0);
                    ?>
                </p>
            </div>
            
            <div style="background: white; padding: 20px; border-radius: 10px; box-shadow: 0 3px 10px rgba(0,0,0,0.08); text-align: center;">
                <div style="font-size: 2rem; color: var(--warning);">
                    <i class="fas fa-clock"></i>
                </div>
                <h3>Pesanan Hari Ini</h3>
                <p style="font-size: 1.5rem; font-weight: bold; color: var(--warning);">
                    <?php 
                    $query_today = "SELECT COUNT(*) as total FROM pesanan WHERE DATE(created_at) = CURDATE()";
                    $result_today = mysqli_query($conn, $query_today);
                    $today = mysqli_fetch_assoc($result_today);
                    echo $today['total'];
                    ?>
                </p>
            </div>
            
            <div style="background: white; padding: 20px; border-radius: 10px; box-shadow: 0 3px 10px rgba(0,0,0,0.08); text-align: center;">
                <div style="font-size: 2rem; color: var(--secondary);">
                    <i class="fas fa-check-circle"></i>
                </div>
                <h3>Pesanan Selesai</h3>
                <p style="font-size: 1.5rem; font-weight: bold; color: var(--secondary);">
                    <?php echo $status_counts['selesai']; ?>
                </p>
            </div>
            
            <div style="background: white; padding: 20px; border-radius: 10px; box-shadow: 0 3px 10px rgba(0,0,0,0.08); text-align: center;">
                <div style="font-size: 2rem; color: var(--danger);">
                    <i class="fas fa-times-circle"></i>
                </div>
                <h3>Pesanan Dibatalkan</h3>
                <p style="font-size: 1.5rem; font-weight: bold; color: var(--danger);">
                    <?php echo $status_counts['dibatalkan']; ?>
                </p>
            </div>
        </div>
    </div>
    
    <footer class="footer">
        <div class="container">
            <p style="text-align: center;">&copy; <?php echo date('Y'); ?> GadgetStore - Kelola Pesanan</p>
        </div>
    </footer>
</body>
</html>