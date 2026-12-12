<?php
session_start();
require_once '../config/database.php';
require_once '../config/functions.php';

if (!isset($_SESSION['user_id'])) {
    redirect('../login.php');
}

$user_id = $_SESSION['user_id'];
$pesanan_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Ambil data pesanan user
$query = "SELECT p.*, 
                 py.status as status_pembayaran,
                 py.bukti_bayar,
                 py.tanggal_bayar
          FROM pesanan p 
          LEFT JOIN pembayaran py ON p.id = py.pesanan_id
          WHERE p.user_id = $user_id 
          ORDER BY p.created_at DESC 
          LIMIT 10";
$result = mysqli_query($conn, $query);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Status Pembayaran - GadgetStore</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .status-timeline {
            position: relative;
            margin: 40px 0;
            padding-left: 30px;
        }
        
        .status-timeline::before {
            content: '';
            position: absolute;
            left: 15px;
            top: 0;
            bottom: 0;
            width: 3px;
            background: var(--border);
        }
        
        .status-step {
            position: relative;
            margin-bottom: 30px;
        }
        
        .status-step::before {
            content: '';
            position: absolute;
            left: -36px;
            top: 5px;
            width: 15px;
            height: 15px;
            border-radius: 50%;
            background: var(--gray);
            border: 3px solid white;
            z-index: 2;
        }
        
        .status-step.active::before {
            background: var(--primary);
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.2);
        }
        
        .status-step.completed::before {
            background: var(--secondary);
        }
        
        .status-card {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.08);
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
                    <li><a href="../customer/dashboard.php"><i class="fas fa-user"></i> <?php echo $_SESSION['nama']; ?></a></li>
                </ul>
            </nav>
        </div>
    </header>

    <div class="container">
        <div style="margin: 30px 0;">
            <h1 style="font-size: 2rem; color: var(--dark);">
                <i class="fas fa-history"></i> Status Pembayaran & Pesanan
            </h1>
            <p>Pantau status pembayaran dan pengiriman pesanan Anda</p>
        </div>
        
        <div class="table-container">
            <h2 style="padding: 20px; margin: 0; border-bottom: 1px solid var(--border);">
                <i class="fas fa-receipt"></i> Riwayat Pesanan
            </h2>
            
            <?php if (mysqli_num_rows($result) > 0): ?>
            <table class="table">
                <thead>
                    <tr>
                        <th>Kode Pesanan</th>
                        <th>Tanggal</th>
                        <th>Total</th>
                        <th>Status Pesanan</th>
                        <th>Status Pembayaran</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($pesanan = mysqli_fetch_assoc($result)): 
                        // Tentukan badge status
                        $status_badge = '';
                        $payment_badge = '';
                        
                        switch($pesanan['status']) {
                            case 'menunggu_pembayaran': 
                                $status_badge = '<span class="badge badge-pending">Menunggu Pembayaran</span>'; break;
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
                        
                        switch($pesanan['status_pembayaran']) {
                            case 'pending': 
                                $payment_badge = '<span class="badge badge-pending">Menunggu</span>'; break;
                            case 'sukses': 
                                $payment_badge = '<span class="badge badge-success">Sukses</span>'; break;
                            case 'gagal': 
                                $payment_badge = '<span class="badge badge-danger">Gagal</span>'; break;
                            default: 
                                $payment_badge = '<span class="badge badge-pending">Belum Bayar</span>';
                        }
                    ?>
                    <tr>
                        <td><?php echo $pesanan['kode_pesanan']; ?></td>
                        <td><?php echo date('d/m/Y', strtotime($pesanan['created_at'])); ?></td>
                        <td><?php echo formatRupiah($pesanan['total_harga']); ?></td>
                        <td><?php echo $status_badge; ?></td>
                        <td><?php echo $payment_badge; ?></td>
                        <td>
                            <a href="../customer/pesanan_detail.php?id=<?php echo $pesanan['id']; ?>" class="btn btn-sm btn-outline">
                                <i class="fas fa-eye"></i> Detail
                            </a>
                            <?php if ($pesanan['status'] == 'menunggu_pembayaran'): ?>
                                <a href="../checkout/upload_bukti.php?id=<?php echo $pesanan['id']; ?>" class="btn btn-sm btn-primary">
                                    <i class="fas fa-upload"></i> Bayar
                                </a>
                            <?php endif; ?>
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
        
        <!-- STATUS FLOW CHART -->
        <div style="margin: 60px 0;">
            <h2 style="margin-bottom: 30px; color: var(--dark);">
                <i class="fas fa-project-diagram"></i> Alur Status Pesanan
            </h2>
            
            <div class="status-timeline">
                <div class="status-step completed">
                    <div class="status-card">
                        <h3 style="margin: 0 0 10px 0; color: var(--dark);">
                            <i class="fas fa-shopping-cart"></i> Pesanan Dibuat
                        </h3>
                        <p style="margin: 0; color: var(--gray);">
                            Pesanan telah berhasil dibuat dan menunggu pembayaran.
                        </p>
                    </div>
                </div>
                
                <div class="status-step active">
                    <div class="status-card">
                        <h3 style="margin: 0 0 10px 0; color: var(--dark);">
                            <i class="fas fa-credit-card"></i> Menunggu Pembayaran
                        </h3>
                        <p style="margin: 0; color: var(--gray);">
                            Lakukan pembayaran sesuai metode yang dipilih.
                        </p>
                    </div>
                </div>
                
                <div class="status-step">
                    <div class="status-card">
                        <h3 style="margin: 0 0 10px 0; color: var(--dark);">
                            <i class="fas fa-clock"></i> Menunggu Konfirmasi
                        </h3>
                        <p style="margin: 0; color: var(--gray);">
                            Admin akan memverifikasi pembayaran Anda.
                        </p>
                    </div>
                </div>
                
                <div class="status-step">
                    <div class="status-card">
                        <h3 style="margin: 0 0 10px 0; color: var(--dark);">
                            <i class="fas fa-cog"></i> Pesanan Diproses
                        </h3>
                        <p style="margin: 0; color: var(--gray);">
                            Pesanan sedang dipersiapkan untuk dikirim.
                        </p>
                    </div>
                </div>
                
                <div class="status-step">
                    <div class="status-card">
                        <h3 style="margin: 0 0 10px 0; color: var(--dark);">
                            <i class="fas fa-truck"></i> Pesanan Dikirim
                        </h3>
                        <p style="margin: 0; color: var(--gray);">
                            Pesanan telah dikirim dengan kurir.
                        </p>
                    </div>
                </div>
                
                <div class="status-step">
                    <div class="status-card">
                        <h3 style="margin: 0 0 10px 0; color: var(--dark);">
                            <i class="fas fa-check-circle"></i> Pesanan Selesai
                        </h3>
                        <p style="margin: 0; color: var(--gray);">
                            Pesanan telah sampai dan transaksi selesai.
                        </p>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- FAQ -->
        <div style="background: white; padding: 30px; border-radius: 12px; box-shadow: 0 5px 15px rgba(0,0,0,0.08); margin-top: 40px;">
            <h2 style="margin-bottom: 25px; color: var(--dark);">
                <i class="fas fa-question-circle"></i> Pertanyaan Umum
            </h2>
            
            <div style="margin-bottom: 20px;">
                <h3 style="color: var(--dark); margin-bottom: 10px;">
                    Q: Berapa lama waktu konfirmasi pembayaran?
                </h3>
                <p style="color: var(--gray); margin: 0;">
                    A: Admin akan memverifikasi pembayaran dalam 1x24 jam (kecuali hari libur).
                </p>
            </div>
            
            <div style="margin-bottom: 20px;">
                <h3 style="color: var(--dark); margin-bottom: 10px;">
                    Q: Bagaimana jika bukti pembayaran ditolak?
                </h3>
                <p style="color: var(--gray); margin: 0;">
                    A: Anda akan menerima notifikasi dan dapat mengupload ulang bukti yang valid.
                </p>
            </div>
            
            <div style="margin-bottom: 20px;">
                <h3 style="color: var(--dark); margin-bottom: 10px;">
                    Q: Dapatkah saya membatalkan pesanan yang sudah dibayar?
                </h3>
                <p style="color: var(--gray); margin: 0;">
                    A: Ya, selama pesanan belum diproses. Hubungi customer service untuk proses refund.
                </p>
            </div>
            
            <div style="text-align: center; margin-top: 30px;">
                <a href="https://wa.me/6281234567890" target="_blank" class="btn btn-success">
                    <i class="fab fa-whatsapp"></i> Tanya Customer Service
                </a>
            </div>
        </div>
    </div>
    
    <footer class="footer">
        <div class="container">
            <p style="text-align: center;">&copy; <?php echo date('Y'); ?> GadgetStore - Status Pembayaran</p>
        </div>
    </footer>
</body>
</html>