<?php
session_start();
require_once 'config/database.php';
require_once 'config/functions.php';

// Ambil produk terbaru
$query_produk = "SELECT * FROM produk ORDER BY created_at DESC LIMIT 8";
$result_produk = mysqli_query($conn, $query_produk);

// Hitung total keranjang jika user login
$total_keranjang = 0;
if (isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];
    $query_keranjang = "SELECT SUM(jumlah) as total FROM keranjang WHERE user_id = $user_id";
    $result_keranjang = mysqli_query($conn, $query_keranjang);
    $row = mysqli_fetch_assoc($result_keranjang);
    $total_keranjang = $row['total'] ? $row['total'] : 0;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GadgetStore - Toko Gadget Terlengkap</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <!-- HEADER -->
    <header class="header">
        <div class="container">
            <nav class="navbar">
                <a href="index.php" class="logo">
                    <i class="fas fa-mobile-alt"></i>
                    <span>GadgetStore</span>
                </a>
                
                <ul class="nav-links">
                    <li><a href="index.php"><i class="fas fa-home"></i> Home</a></li>
                    <li><a href="produk/index.php"><i class="fas fa-box"></i> Produk</a></li>
                    <li><a href="keranjang/index.php">
                        <i class="fas fa-shopping-cart"></i> Keranjang
                        <?php if ($total_keranjang > 0): ?>
                            <span class="cart-count"><?php echo $total_keranjang; ?></span>
                        <?php endif; ?>
                    </a></li>
                    
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <li><a href="customer/dashboard.php"><i class="fas fa-user"></i> <?php echo $_SESSION['nama']; ?></a></li>
                        <?php if ($_SESSION['role'] == 'admin'): ?>
                            <li><a href="admin/dashboard.php" class="btn btn-sm btn-outline"><i class="fas fa-cog"></i> Admin</a></li>
                        <?php endif; ?>
                        <li><a href="logout.php" class="btn btn-sm btn-danger"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
                    <?php else: ?>
                        <li><a href="login.php" class="btn btn-sm btn-outline"><i class="fas fa-sign-in-alt"></i> Login</a></li>
                        <li><a href="register.php" class="btn btn-sm btn-primary"><i class="fas fa-user-plus"></i> Daftar</a></li>
                    <?php endif; ?>
                </ul>
            </nav>
        </div>
    </header>

    <!-- HERO SECTION -->
    <section class="hero">
        <div class="container">
            <h1>Temukan Gadget Impian Anda</h1>
            <p>Smartphone, Laptop, Tablet, dan Gadget terbaru dengan harga terbaik. Garansi resmi dan pengiriman cepat.</p>
            <a href="produk/index.php" class="btn btn-primary btn-lg">
                <i class="fas fa-shopping-bag"></i> Belanja Sekarang
            </a>
        </div>
    </section>

    <!-- PRODUK TERBARU -->
    <section class="product-section">
        <div class="container">
            <h2 class="section-title">Produk Terbaru</h2>
            
            <div class="product-grid">
                <?php while ($produk = mysqli_fetch_assoc($result_produk)): ?>
                <div class="product-card">
                    <img src="images/products/<?php echo $produk['gambar']; ?>" 
                         alt="<?php echo $produk['nama']; ?>" 
                         class="product-img"
                         onerror="this.src='images/default.jpg'">
                    
                    <div class="product-info">
                        <h3 class="product-title"><?php echo $produk['nama']; ?></h3>
                        <p class="product-price"><?php echo formatRupiah($produk['harga']); ?></p>
                        <p class="product-stock">Stok: <?php echo $produk['stok']; ?> unit</p>
                        
                        <div style="display: flex; gap: 10px; margin-top: 15px;">
                            <a href="produk/detail.php?id=<?php echo $produk['id']; ?>" 
                               class="btn btn-outline" style="flex: 1;">
                               <i class="fas fa-eye"></i> Detail
                            </a>
                            
                            <?php if (isset($_SESSION['user_id'])): ?>
                            <a href="keranjang/tambah.php?produk_id=<?php echo $produk['id']; ?>" 
                               class="btn btn-primary" style="flex: 1;">
                               <i class="fas fa-cart-plus"></i> Beli
                            </a>
                            <?php else: ?>
                            <a href="login.php" class="btn btn-primary" style="flex: 1;">
                                <i class="fas fa-cart-plus"></i> Beli
                            </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
            
            <div style="text-align: center;">
                <a href="produk/index.php" class="btn btn-primary btn-lg">
                    <i class="fas fa-store"></i> Lihat Semua Produk
                </a>
            </div>
        </div>
    </section>

    <!-- FEATURES -->
    <section style="background: white; padding: 60px 0;">
        <div class="container">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 30px;">
                <div style="text-align: center;">
                    <div style="font-size: 3rem; color: var(--primary); margin-bottom: 15px;">
                        <i class="fas fa-shipping-fast"></i>
                    </div>
                    <h3>Gratis Ongkir</h3>
                    <p>Untuk pembelian di atas Rp 1.000.000</p>
                </div>
                
                <div style="text-align: center;">
                    <div style="font-size: 3rem; color: var(--primary); margin-bottom: 15px;">
                        <i class="fas fa-shield-alt"></i>
                    </div>
                    <h3>Garansi Resmi</h3>
                    <p>Garansi 1-2 tahun untuk semua produk</p>
                </div>
                
                <div style="text-align: center;">
                    <div style="font-size: 3rem; color: var(--primary); margin-bottom: 15px;">
                        <i class="fas fa-credit-card"></i>
                    </div>
                    <h3>Pembayaran Aman</h3>
                    <p>Berbagai metode pembayaran tersedia</p>
                </div>
                
                <div style="text-align: center;">
                    <div style="font-size: 3rem; color: var(--primary); margin-bottom: 15px;">
                        <i class="fas fa-headset"></i>
                    </div>
                    <h3>Customer Service</h3>
                    <p>Bantuan 24/7 melalui WhatsApp</p>
                </div>
            </div>
        </div>
    </section>

    <!-- FOOTER -->
    <footer class="footer">
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <h3>GadgetStore</h3>
                    <p>Toko gadget terpercaya dengan produk original dan harga kompetitif. Melayani pengiriman ke seluruh Indonesia.</p>
                </div>
                
                <div class="footer-section">
                    <h3>Kontak Kami</h3>
                    <p><i class="fas fa-phone"></i> 0812-3456-7890</p>
                    <p><i class="fas fa-envelope"></i> info@gadgetstore.com</p>
                    <p><i class="fas fa-map-marker-alt"></i> Jakarta, Indonesia</p>
                </div>
                
                <div class="footer-section">
                    <h3>Menu Cepat</h3>
                    <ul style="list-style: none;">
                        <li><a href="index.php" style="color: white; text-decoration: none;">Home</a></li>
                        <li><a href="produk/index.php" style="color: white; text-decoration: none;">Produk</a></li>
                        <li><a href="keranjang/index.php" style="color: white; text-decoration: none;">Keranjang</a></li>
                        <li><a href="login.php" style="color: white; text-decoration: none;">Login</a></li>
                    </ul>
                </div>
            </div>
            
            <div style="text-align: center; margin-top: 40px; padding-top: 20px; border-top: 1px solid rgba(255,255,255,0.1);">
                <p>&copy; <?php echo date('Y'); ?> GadgetStore - Tugas UAS Pemrograman Web</p>
                <p>Dibuat dengan <i class="fas fa-heart" style="color: #ff4757;"></i> untuk UAS Semester</p>
            </div>
        </div>
    </footer>

    <script src="js/script.js"></script>
</body>
</html>