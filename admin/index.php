<?php
session_start();
require_once '../config/database.php';
require_once '../config/functions.php';

// Cek apakah user adalah admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    redirect('../login.php');
}

// Ambil statistik
$query_stats = "SELECT 
    (SELECT COUNT(*) FROM produk) as total_produk,
    (SELECT COUNT(*) FROM users WHERE role = 'customer') as total_customer,
    (SELECT COUNT(*) FROM pesanan) as total_pesanan,
    (SELECT SUM(total_harga) FROM pesanan WHERE status = 'selesai') as total_penjualan,
    (SELECT COUNT(*) FROM pesanan WHERE status = 'menunggu_pembayaran') as pending_payment,
    (SELECT COUNT(*) FROM pesanan WHERE status = 'menunggu_konfirmasi') as pending_confirm";

$result_stats = mysqli_query($conn, $query_stats);
$stats = mysqli_fetch_assoc($result_stats);

// Ambil pesanan terbaru
$query_pesanan = "SELECT p.*, u.nama as customer_nama 
                  FROM pesanan p 
                  JOIN users u ON p.user_id = u.id 
                  ORDER BY p.created_at DESC 
                  LIMIT 5";
$result_pesanan = mysqli_query($conn, $query_pesanan);

// Ambil produk stok menipis
$query_low_stock = "SELECT * FROM produk WHERE stok < 10 ORDER BY stok ASC LIMIT 5";
$result_low_stock = mysqli_query($conn, $query_low_stock);

// Chart data (penjualan 7 hari terakhir)
$query_chart = "SELECT 
    DATE(created_at) as tanggal,
    COUNT(*) as jumlah_pesanan,
    SUM(total_harga) as total_penjualan
    FROM pesanan 
    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
    GROUP BY DATE(created_at)
    ORDER BY tanggal ASC";
$result_chart = mysqli_query($conn, $query_chart);

$chart_labels = [];
$chart_data = [];
$chart_revenue = [];

while ($row = mysqli_fetch_assoc($result_chart)) {
    $chart_labels[] = date('d/m', strtotime($row['tanggal']));
    $chart_data[] = $row['jumlah_pesanan'];
    $chart_revenue[] = $row['total_penjualan'];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - GadgetStore</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .dashboard-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 40px;
        }
        
        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            text-align: center;
            transition: transform 0.3s;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
        }
        
        .stat-icon {
            font-size: 2.5rem;
            margin-bottom: 15px;
        }
        
        .stat-number {
            font-size: 2.2rem;
            font-weight: bold;
            color: var(--dark);
            margin: 10px 0;
        }
        
        .stat-title {
            color: var(--gray);
            font-size: 0.9rem;
        }
        
        .dashboard-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 30px;
            margin-bottom: 40px;
        }
        
        .chart-container {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
        }
        
        .quick-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
            gap: 15px;
            margin-top: 30px;
        }
        
        @media (max-width: 1024px) {
            .dashboard-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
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
                    <li><a href="index.php" style="color: var(--primary);"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                    <li><a href="produk/index.php"><i class="fas fa-box"></i> Produk</a></li>
                    <li><a href="pesanan/index.php"><i class="fas fa-receipt"></i> Pesanan</a></li>
                    <li><a href="users/index.php"><i class="fas fa-users"></i> Users</a></li>
                    <li><a href="../logout.php" class="btn btn-sm btn-danger"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <div class="container">
        <div style="margin: 30px 0;">
            <h1 style="font-size: 2rem; color: var(--dark);">
                <i class="fas fa-tachometer-alt"></i> Dashboard Admin
            </h1>
            <p>Selamat datang, <?php echo $_SESSION['nama']; ?>! Berikut ringkasan toko Anda.</p>
        </div>
        
        <!-- STATISTICS CARDS -->
        <div class="dashboard-stats">
            <div class="stat-card">
                <div class="stat-icon" style="color: var(--primary);">
                    <i class="fas fa-boxes"></i>
                </div>
                <div class="stat-number"><?php echo $stats['total_produk']; ?></div>
                <div class="stat-title">Total Produk</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="color: var(--secondary);">
                    <i class="fas fa-users"></i>
                </div>
                <div class="stat-number"><?php echo $stats['total_customer']; ?></div>
                <div class="stat-title">Total Customer</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="color: var(--warning);">
                    <i class="fas fa-shopping-cart"></i>
                </div>
                <div class="stat-number"><?php echo $stats['total_pesanan']; ?></div>
                <div class="stat-title">Total Pesanan</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="color: #8b5cf6;">
                    <i class="fas fa-money-bill-wave"></i>
                </div>
                <div class="stat-number"><?php echo formatRupiah($stats['total_penjualan'] ?: 0); ?></div>
                <div class="stat-title">Total Penjualan</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="color: var(--danger);">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="stat-number"><?php echo $stats['pending_payment']; ?></div>
                <div class="stat-title">Menunggu Pembayaran</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="color: #f59e0b;">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="stat-number"><?php echo $stats['pending_confirm']; ?></div>
                <div class="stat-title">Menunggu Konfirmasi</div>
            </div>
        </div>
        
        <!-- DASHBOARD GRID -->
        <div class="dashboard-grid">
            <!-- CHART & RECENT ORDERS -->
            <div>
                <div class="chart-container">
                    <h2 style="margin-bottom: 25px; color: var(--dark);">
                        <i class="fas fa-chart-line"></i> Statistik 7 Hari Terakhir
                    </h2>
                    <canvas id="salesChart" height="250"></canvas>
                </div>
                
                <div class="table-container" style="margin-top: 30px;">
                    <h2 style="padding: 20px; margin: 0; border-bottom: 1px solid var(--border);">
                        <i class="fas fa-history"></i> Pesanan Terbaru
                    </h2>
                    
                    <?php if (mysqli_num_rows($result_pesanan) > 0): ?>
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Kode</th>
                                <th>Customer</th>
                                <th>Total</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($pesanan = mysqli_fetch_assoc($result_pesanan)): 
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
                                <td><?php echo $pesanan['kode_pesanan']; ?></td>
                                <td><?php echo $pesanan['customer_nama']; ?></td>
                                <td><?php echo formatRupiah($pesanan['total_harga']); ?></td>
                                <td><?php echo $status_badge; ?></td>
                                <td>
                                    <a href="pesanan/detail.php?id=<?php echo $pesanan['id']; ?>" class="btn btn-sm btn-outline">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                    <?php else: ?>
                    <div style="padding: 40px; text-align: center;">
                        <p style="color: var(--gray);">Belum ada pesanan</p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- RIGHT SIDEBAR -->
            <div>
                <!-- LOW STOCK ALERT -->
                <div class="table-container">
                    <h2 style="padding: 20px; margin: 0; border-bottom: 1px solid var(--border);">
                        <i class="fas fa-exclamation-triangle"></i> Stok Menipis
                    </h2>
                    
                    <?php if (mysqli_num_rows($result_low_stock) > 0): ?>
                    <div style="padding: 20px;">
                        <?php while ($produk = mysqli_fetch_assoc($result_low_stock)): ?>
                        <div style="display: flex; align-items: center; padding: 10px 0; border-bottom: 1px solid var(--border);">
                            <img src="../images/products/<?php echo $produk['gambar']; ?>" 
                                 style="width: 50px; height: 50px; object-fit: cover; border-radius: 8px; margin-right: 15px;"
                                 onerror="this.src='../images/default.jpg'">
                            <div style="flex: 1;">
                                <p style="margin: 0; font-weight: 500; font-size: 0.9rem;"><?php echo $produk['nama']; ?></p>
                                <p style="margin: 5px 0 0 0; color: var(--danger); font-size: 0.85rem;">
                                    Stok: <?php echo $produk['stok']; ?> unit
                                </p>
                            </div>
                            <a href="produk/edit.php?id=<?php echo $produk['id']; ?>" class="btn btn-sm btn-outline">
                                <i class="fas fa-edit"></i>
                            </a>
                        </div>
                        <?php endwhile; ?>
                    </div>
                    <?php else: ?>
                    <div style="padding: 40px; text-align: center;">
                        <p style="color: var(--gray);">Semua stok aman</p>
                    </div>
                    <?php endif; ?>
                </div>
                
                <!-- QUICK ACTIONS -->
                <div class="table-container" style="margin-top: 30px;">
                    <h2 style="padding: 20px; margin: 0; border-bottom: 1px solid var(--border);">
                        <i class="fas fa-bolt"></i> Aksi Cepat
                    </h2>
                    <div style="padding: 20px;">
                        <div class="quick-actions">
                            <a href="produk/tambah.php" class="btn btn-primary">
                                <i class="fas fa-plus"></i> Tambah Produk
                            </a>
                            <a href="pesanan/index.php" class="btn btn-success">
                                <i class="fas fa-receipt"></i> Lihat Pesanan
                            </a>
                            <a href="users/index.php" class="btn btn-warning">
                                <i class="fas fa-users"></i> Kelola User
                            </a>
                            <a href="laporan/index.php" class="btn btn-info">
                                <i class="fas fa-chart-bar"></i> Laporan
                            </a>
                        </div>
                    </div>
                </div>
                
                <!-- SYSTEM INFO -->
                <div class="table-container" style="margin-top: 30px;">
                    <h2 style="padding: 20px; margin: 0; border-bottom: 1px solid var(--border);">
                        <i class="fas fa-info-circle"></i> Informasi Sistem
                    </h2>
                    <div style="padding: 20px;">
                        <div style="margin-bottom: 15px;">
                            <p style="margin: 0 0 5px 0; color: var(--gray); font-size: 0.9rem;">Server Time</p>
                            <p style="margin: 0; font-weight: 500;"><?php echo date('d/m/Y H:i:s'); ?></p>
                        </div>
                        <div style="margin-bottom: 15px;">
                            <p style="margin: 0 0 5px 0; color: var(--gray); font-size: 0.9rem;">PHP Version</p>
                            <p style="margin: 0; font-weight: 500;"><?php echo phpversion(); ?></p>
                        </div>
                        <div>
                            <p style="margin: 0 0 5px 0; color: var(--gray); font-size: 0.9rem;">Database</p>
                            <p style="margin: 0; font-weight: 500;">MySQL</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <footer class="footer">
        <div class="container">
            <p style="text-align: center;">&copy; <?php echo date('Y'); ?> GadgetStore - Admin Dashboard</p>
        </div>
    </footer>
    
    <script>
        // Sales Chart
        const ctx = document.getElementById('salesChart').getContext('2d');
        const salesChart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: <?php echo json_encode($chart_labels); ?>,
                datasets: [{
                    label: 'Jumlah Pesanan',
                    data: <?php echo json_encode($chart_data); ?>,
                    borderColor: 'rgb(37, 99, 235)',
                    backgroundColor: 'rgba(37, 99, 235, 0.1)',
                    borderWidth: 2,
                    fill: true,
                    tension: 0.4
                }, {
                    label: 'Pendapatan (Ribuan)',
                    data: <?php 
                        $revenue_k = array_map(function($val) {
                            return $val / 1000;
                        }, $chart_revenue);
                        echo json_encode($revenue_k);
                    ?>,
                    borderColor: 'rgb(16, 185, 129)',
                    backgroundColor: 'rgba(16, 185, 129, 0.1)',
                    borderWidth: 2,
                    fill: true,
                    tension: 0.4,
                    yAxisID: 'y1'
                }]
            },
            options: {
                responsive: true,
                interaction: {
                    mode: 'index',
                    intersect: false,
                },
                scales: {
                    y: {
                        type: 'linear',
                        display: true,
                        position: 'left',
                        title: {
                            display: true,
                            text: 'Jumlah Pesanan'
                        }
                    },
                    y1: {
                        type: 'linear',
                        display: true,
                        position: 'right',
                        title: {
                            display: true,
                            text: 'Pendapatan (Rp Ribu)'
                        },
                        grid: {
                            drawOnChartArea: false,
                        },
                    }
                }
            }
        });
        
        // Auto refresh setiap 30 detik untuk update real-time
        setTimeout(function() {
            window.location.reload();
        }, 30000);
    </script>
</body>
</html>