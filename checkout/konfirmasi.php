<?php
session_start();
require_once '../config/database.php';
require_once '../config/functions.php';

if (!isset($_SESSION['user_id'])) {
    redirect('../login.php');
}

if (!isset($_GET['id'])) {
    redirect('../customer/dashboard.php');
}

$pesanan_id = intval($_GET['id']);
$user_id = $_SESSION['user_id'];

// Ambil data pesanan
$query = "SELECT p.*, u.nama as customer_nama, u.email, u.telepon 
          FROM pesanan p 
          JOIN users u ON p.user_id = u.id 
          WHERE p.id = $pesanan_id AND p.user_id = $user_id";
$result = mysqli_query($conn, $query);

if (mysqli_num_rows($result) == 0) {
    redirect('../customer/dashboard.php?error=Pesanan tidak ditemukan');
}

$pesanan = mysqli_fetch_assoc($result);

// Ambil detail pesanan
$query_detail = "SELECT dp.*, pr.nama as produk_nama, pr.gambar 
                 FROM detail_pesanan dp 
                 JOIN produk pr ON dp.produk_id = pr.id 
                 WHERE dp.pesanan_id = $pesanan_id";
$result_detail = mysqli_query($conn, $query_detail);

// Info rekening berdasarkan metode pembayaran
$bank_info = [
    'transfer_bca' => [
        'bank' => 'Bank BCA',
        'nama' => 'PT GadgetStore Indonesia',
        'norek' => '1234567890',
        'logo' => 'bca.png',
        'color' => '#0066b3'
    ],
    'transfer_mandiri' => [
        'bank' => 'Bank Mandiri',
        'nama' => 'PT GadgetStore Indonesia',
        'norek' => '0987654321',
        'logo' => 'mandiri.png',
        'color' => '#00a2e8'
    ],
    'transfer_bri' => [
        'bank' => 'Bank BRI',
        'nama' => 'PT GadgetStore Indonesia',
        'norek' => '1122334455',
        'logo' => 'bri.png',
        'color' => '#0033a0'
    ],
    'dana' => [
        'bank' => 'DANA',
        'nama' => 'GadgetStore Official',
        'norek' => '081234567890',
        'logo' => 'dana.png',
        'color' => '#00a9e0'
    ],
    'ovo' => [
        'bank' => 'OVO',
        'nama' => 'GadgetStore Official',
        'norek' => '081234567890',
        'logo' => 'ovo.png',
        'color' => '#4c2e8a'
    ],
    'gopay' => [
        'bank' => 'GOPAY',
        'nama' => 'GadgetStore Official',
        'norek' => '081234567890',
        'logo' => 'gopay.png',
        'color' => '#00aa13'
    ]
];

$payment_info = $bank_info[$pesanan['metode_pembayaran']] ?? $bank_info['transfer_bca'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Konfirmasi Pembayaran - GadgetStore</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .success-container {
            max-width: 800px;
            margin: 40px auto;
            text-align: center;
        }
        
        .success-icon {
            font-size: 5rem;
            color: var(--secondary);
            margin-bottom: 20px;
        }
        
        .order-card {
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            margin: 30px 0;
            text-align: left;
        }
        
        .payment-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 25px;
            border-radius: 12px;
            margin: 20px 0;
        }
        
        .steps {
            display: flex;
            justify-content: space-between;
            margin: 40px 0;
            position: relative;
        }
        
        .steps::before {
            content: '';
            position: absolute;
            top: 25px;
            left: 10%;
            right: 10%;
            height: 3px;
            background: var(--border);
            z-index: 1;
        }
        
        .step {
            text-align: center;
            position: relative;
            z-index: 2;
            background: white;
            padding: 10px;
        }
        
        .step-number {
            width: 50px;
            height: 50px;
            background: var(--primary);
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            font-weight: bold;
            margin: 0 auto 10px;
        }
        
        .step.active .step-number {
            background: var(--secondary);
        }
        
        .step.completed .step-number {
            background: var(--secondary);
        }
        
        .instructions {
            background: #f8fafc;
            padding: 20px;
            border-radius: 10px;
            margin: 20px 0;
        }
        
        .timer {
            font-size: 2rem;
            font-weight: bold;
            color: var(--danger);
            margin: 20px 0;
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
                    <li><a href="../logout.php" class="btn btn-sm btn-danger"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <div class="container">
        <div class="success-container">
            <div class="success-icon">
                <i class="fas fa-check-circle"></i>
            </div>
            
            <h1 style="color: var(--dark); margin-bottom: 10px;">
                Pesanan Berhasil Dibuat!
            </h1>
            <p style="font-size: 1.2rem; color: var(--gray); margin-bottom: 30px;">
                Terima kasih atas pesanan Anda. Silakan lakukan pembayaran untuk melanjutkan proses.
            </p>
            
            <!-- ORDER SUMMARY -->
            <div class="order-card">
                <h2 style="color: var(--dark); margin-bottom: 20px;">
                    <i class="fas fa-receipt"></i> Detail Pesanan
                </h2>
                
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px;">
                    <div>
                        <h3 style="color: var(--gray); font-size: 0.9rem; margin-bottom: 5px;">Kode Pesanan</h3>
                        <p style="font-size: 1.5rem; font-weight: bold; color: var(--primary);"><?php echo $pesanan['kode_pesanan']; ?></p>
                    </div>
                    
                    <div>
                        <h3 style="color: var(--gray); font-size: 0.9rem; margin-bottom: 5px;">Tanggal</h3>
                        <p style="font-size: 1.2rem; font-weight: bold;"><?php echo date('d/m/Y H:i', strtotime($pesanan['created_at'])); ?></p>
                    </div>
                    
                    <div>
                        <h3 style="color: var(--gray); font-size: 0.9rem; margin-bottom: 5px;">Total Pembayaran</h3>
                        <p style="font-size: 1.5rem; font-weight: bold; color: var(--primary);"><?php echo formatRupiah($pesanan['total_harga']); ?></p>
                    </div>
                </div>
                
                <h3 style="color: var(--dark); margin-bottom: 15px;">Produk yang dipesan:</h3>
                <div style="max-height: 200px; overflow-y: auto; margin-bottom: 20px;">
                    <?php while ($detail = mysqli_fetch_assoc($result_detail)): ?>
                    <div style="display: flex; align-items: center; padding: 10px 0; border-bottom: 1px solid var(--border);">
                        <img src="../images/products/<?php echo $detail['gambar']; ?>" 
                             style="width: 50px; height: 50px; object-fit: cover; border-radius: 8px; margin-right: 15px;"
                             onerror="this.src='../images/default.jpg'">
                        <div style="flex: 1;">
                            <p style="margin: 0; font-weight: 500;"><?php echo $detail['produk_nama']; ?></p>
                            <p style="margin: 5px 0 0 0; color: var(--gray); font-size: 0.9rem;">
                                <?php echo $detail['jumlah']; ?> × <?php echo formatRupiah($detail['harga_satuan']); ?>
                            </p>
                        </div>
                        <div style="font-weight: bold; color: var(--primary);">
                            <?php echo formatRupiah($detail['subtotal']); ?>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </div>
            </div>
            
            <!-- PAYMENT INFORMATION -->
            <div class="payment-card">
                <h2 style="margin-bottom: 20px; color: white;">
                    <i class="fas fa-credit-card"></i> Informasi Pembayaran
                </h2>
                
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px;">
                    <div style="text-align: center;">
                        <div style="font-size: 2.5rem; margin-bottom: 10px;">
                            <i class="fas fa-university"></i>
                        </div>
                        <h3 style="margin: 0 0 10px 0; font-size: 1.2rem;"><?php echo $payment_info['bank']; ?></h3>
                        <p style="margin: 0; font-size: 0.9rem; opacity: 0.9;">No. Rekening</p>
                        <p style="margin: 5px 0 0 0; font-size: 1.5rem; font-weight: bold;"><?php echo $payment_info['norek']; ?></p>
                    </div>
                    
                    <div style="text-align: center;">
                        <div style="font-size: 2.5rem; margin-bottom: 10px;">
                            <i class="fas fa-user-tie"></i>
                        </div>
                        <h3 style="margin: 0 0 10px 0; font-size: 1.2rem;">Atas Nama</h3>
                        <p style="margin: 0; font-size: 0.9rem; opacity: 0.9;">Nama Penerima</p>
                        <p style="margin: 5px 0 0 0; font-size: 1.5rem; font-weight: bold;"><?php echo $payment_info['nama']; ?></p>
                    </div>
                    
                    <div style="text-align: center;">
                        <div style="font-size: 2.5rem; margin-bottom: 10px;">
                            <i class="fas fa-money-bill-wave"></i>
                        </div>
                        <h3 style="margin: 0 0 10px 0; font-size: 1.2rem;">Total Bayar</h3>
                        <p style="margin: 0; font-size: 0.9rem; opacity: 0.9;">Jumlah Transfer</p>
                        <p style="margin: 5px 0 0 0; font-size: 1.5rem; font-weight: bold;"><?php echo formatRupiah($pesanan['total_harga']); ?></p>
                    </div>
                </div>
            </div>
            
            <!-- PAYMENT STEPS -->
            <div class="steps">
                <div class="step active">
                    <div class="step-number">1</div>
                    <p>Transfer</p>
                </div>
                <div class="step">
                    <div class="step-number">2</div>
                    <p>Upload Bukti</p>
                </div>
                <div class="step">
                    <div class="step-number">3</div>
                    <p>Konfirmasi</p>
                </div>
                <div class="step">
                    <div class="step-number">4</div>
                    <p>Pesanan Diproses</p>
                </div>
            </div>
            
            <!-- INSTRUCTIONS -->
            <div class="instructions">
                <h3 style="color: var(--dark); margin-bottom: 15px;">
                    <i class="fas fa-list-ol"></i> Cara Pembayaran
                </h3>
                
                <ol style="margin: 0; padding-left: 20px; text-align: left;">
                    <li style="margin-bottom: 10px;">Transfer tepat sejumlah <strong><?php echo formatRupiah($pesanan['total_harga']); ?></strong> ke rekening di atas</li>
                    <li style="margin-bottom: 10px;">Simpan bukti transfer/bayar (screenshot)</li>
                    <li style="margin-bottom: 10px;">Klik tombol "Upload Bukti Pembayaran" di bawah</li>
                    <li style="margin-bottom: 10px;">Admin akan memverifikasi pembayaran dalam 1x24 jam</li>
                    <li>Status pesanan akan berubah menjadi "Diproses" setelah pembayaran dikonfirmasi</li>
                </ol>
                
                <div class="timer" id="countdown">
                    Batas waktu: <span id="time">23:59:59</span>
                </div>
                
                <p style="color: var(--danger); font-weight: bold;">
                    <i class="fas fa-exclamation-triangle"></i> Pesanan akan dibatalkan otomatis jika tidak dibayar dalam 24 jam
                </p>
            </div>
            
            <!-- BUTTONS -->
            <div style="display: flex; gap: 15px; justify-content: center; margin-top: 30px;">
                <a href="upload_bukti.php?id=<?php echo $pesanan['id']; ?>" class="btn btn-primary btn-lg">
                    <i class="fas fa-upload"></i> Upload Bukti Pembayaran
                </a>
                <a href="../customer/dashboard.php" class="btn btn-outline btn-lg">
                    <i class="fas fa-user"></i> Lihat Dashboard
                </a>
            </div>
            
            <div style="margin-top: 30px; padding: 20px; background: #f0f9ff; border-radius: 10px;">
                <h3 style="color: var(--primary); margin-bottom: 10px;">
                    <i class="fas fa-question-circle"></i> Butuh Bantuan?
                </h3>
                <p style="margin: 0; color: var(--gray);">
                    Hubungi Customer Service kami di <strong>0812-3456-7890</strong> (WhatsApp) atau email: <strong>cs@gadgetstore.com</strong>
                </p>
            </div>
        </div>
    </div>
    
    <footer class="footer">
        <div class="container">
            <p style="text-align: center;">&copy; <?php echo date('Y'); ?> GadgetStore - Konfirmasi Pembayaran</p>
        </div>
    </footer>
    
    <script>
        // Countdown timer (24 jam)
        const deadline = new Date();
        deadline.setHours(deadline.getHours() + 24);
        
        function updateCountdown() {
            const now = new Date();
            const diff = deadline - now;
            
            if (diff <= 0) {
                document.getElementById('time').textContent = "00:00:00";
                return;
            }
            
            const hours = Math.floor(diff / (1000 * 60 * 60));
            const minutes = Math.floor((diff % (1000 * 60 * 60)) / (1000 * 60));
            const seconds = Math.floor((diff % (1000 * 60)) / 1000);
            
            document.getElementById('time').textContent = 
                `${hours.toString().padStart(2, '0')}:${minutes.toString().padStart(2, '0')}:${seconds.toString().padStart(2, '0')}`;
        }
        
        // Update setiap detik
        setInterval(updateCountdown, 1000);
        updateCountdown();
        
        // Simpan ke localStorage untuk mencegah refresh
        if (!localStorage.getItem('order_<?php echo $pesanan_id; ?>')) {
            localStorage.setItem('order_<?php echo $pesanan_id; ?>', 'created');
        }
    </script>
</body>
</html>