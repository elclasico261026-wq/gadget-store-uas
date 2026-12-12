<?php
session_start();
require_once '../config/database.php';
require_once '../config/functions.php';

if (!isset($_GET['id'])) {
    redirect('index.php');
}

$produk_id = intval($_GET['id']);
$error = isset($_GET['error']) ? $_GET['error'] : '';
$stok_info = isset($_GET['stok']) ? $_GET['stok'] : '';

// Ambil detail produk
$query = "SELECT * FROM produk WHERE id = $produk_id";
$result = mysqli_query($conn, $query);

if (mysqli_num_rows($result) == 0) {
    redirect('index.php?error=Produk tidak ditemukan');
}

$produk = mysqli_fetch_assoc($result);

// Ambil produk terkait (dari kategori yang sama)
$query_related = "SELECT * FROM produk 
                  WHERE kategori = '" . $produk['kategori'] . "' 
                  AND id != $produk_id 
                  LIMIT 4";
$result_related = mysqli_query($conn, $query_related);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $produk['nama']; ?> - GadgetStore</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .product-detail-container {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 40px;
            margin: 40px 0;
        }
        
        .product-gallery img {
            width: 100%;
            border-radius: 12px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .product-info h1 {
            font-size: 2.2rem;
            margin-bottom: 10px;
            color: var(--dark);
        }
        
        .product-price {
            font-size: 2.5rem;
            color: var(--primary);
            font-weight: bold;
            margin: 20px 0;
        }
        
        .product-meta {
            background: #f8fafc;
            padding: 20px;
            border-radius: 10px;
            margin: 20px 0;
        }
        
        .meta-item {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid #e5e7eb;
        }
        
        .meta-item:last-child {
            border-bottom: none;
        }
        
        .quantity-selector {
            display: flex;
            align-items: center;
            gap: 15px;
            margin: 20px 0;
        }
        
        .quantity-btn {
            width: 40px;
            height: 40px;
            border: 2px solid var(--primary);
            background: white;
            border-radius: 8px;
            font-size: 1.2rem;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .quantity-input {
            width: 70px;
            height: 40px;
            text-align: center;
            border: 2px solid var(--border);
            border-radius: 8px;
            font-size: 1.2rem;
            font-weight: bold;
        }
        
        .action-buttons {
            display: flex;
            gap: 15px;
            margin-top: 30px;
        }
        
        .action-buttons .btn {
            flex: 1;
            padding: 15px;
            font-size: 1.1rem;
        }
        
        @media (max-width: 768px) {
            .product-detail-container {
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
                    <li><a href="index.php"><i class="fas fa-box"></i> Produk</a></li>
                    <li><a href="../keranjang/index.php"><i class="fas fa-shopping-cart"></i> Keranjang</a></li>
                    
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <li><a href="../customer/dashboard.php"><i class="fas fa-user"></i> <?php echo $_SESSION['nama']; ?></a></li>
                        <li><a href="../logout.php" class="btn btn-sm btn-danger"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
                    <?php else: ?>
                        <li><a href="../login.php" class="btn btn-sm btn-outline"><i class="fas fa-sign-in-alt"></i> Login</a></li>
                    <?php endif; ?>
                </ul>
            </nav>
        </div>
    </header>

    <div class="container">
        <?php if ($error): ?>
            <div style="background: #fee2e2; color: #991b1b; padding: 15px; border-radius: 8px; margin: 20px 0;">
                <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                <?php if ($stok_info): ?>
                    <br>Stok tersedia: <?php echo $stok_info; ?> unit
                <?php endif; ?>
            </div>
        <?php endif; ?>
        
        <!-- BREADCRUMB -->
        <div style="margin: 20px 0; color: var(--gray);">
            <a href="../index.php">Home</a> / 
            <a href="index.php">Produk</a> / 
            <span><?php echo $produk['nama']; ?></span>
        </div>
        
        <!-- PRODUCT DETAIL -->
        <div class="product-detail-container">
            <div class="product-gallery">
                <img src="../images/products/<?php echo $produk['gambar']; ?>" 
                     alt="<?php echo $produk['nama']; ?>"
                     onerror="this.src='../images/default.jpg'">
            </div>
            
            <div class="product-info">
                <h1><?php echo $produk['nama']; ?></h1>
                
                <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 15px;">
                    <span style="background: var(--primary); color: white; padding: 5px 15px; border-radius: 20px; font-size: 0.9rem;">
                        <?php echo $produk['kategori']; ?>
                    </span>
                    <span style="color: var(--gray);">
                        <i class="fas fa-star" style="color: #f59e0b;"></i> 4.8 (120 review)
                    </span>
                </div>
                
                <div class="product-price">
                    <?php echo formatRupiah($produk['harga']); ?>
                </div>
                
                <div class="product-meta">
                    <div class="meta-item">
                        <span>Stok:</span>
                        <span style="font-weight: bold; color: <?php echo $produk['stok'] > 0 ? 'var(--secondary)' : 'var(--danger)'; ?>">
                            <?php echo $produk['stok'] > 0 ? $produk['stok'] . ' unit tersedia' : 'Stok habis'; ?>
                        </span>
                    </div>
                    <div class="meta-item">
                        <span>Garansi:</span>
                        <span>Resmi 1 tahun</span>
                    </div>
                    <div class="meta-item">
                        <span>Pengiriman:</span>
                        <span>Gratis ongkir > Rp 1jt</span>
                    </div>
                </div>
                
                <p style="line-height: 1.8; color: var(--dark);">
                    <?php echo nl2br($produk['deskripsi']); ?>
                </p>
                
                <?php if ($produk['stok'] > 0): ?>
                <form action="../keranjang/tambah.php" method="GET" id="addToCartForm">
                    <input type="hidden" name="produk_id" value="<?php echo $produk['id']; ?>">
                    
                    <div class="quantity-selector">
                        <label style="font-weight: bold;">Jumlah:</label>
                        <div style="display: flex; align-items: center; gap: 10px;">
                            <button type="button" class="quantity-btn" onclick="decreaseQuantity()">-</button>
                            <input type="number" name="jumlah" id="quantity" value="1" min="1" max="<?php echo $produk['stok']; ?>" class="quantity-input">
                            <button type="button" class="quantity-btn" onclick="increaseQuantity()">+</button>
                        </div>
                        <span style="color: var(--gray); font-size: 0.9rem;">
                            Max: <?php echo $produk['stok']; ?> unit
                        </span>
                    </div>
                    
                    <div class="action-buttons">
                        <?php if (isset($_SESSION['user_id'])): ?>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-cart-plus"></i> Tambah ke Keranjang
                            </button>
                            <a href="../checkout/index.php?produk_id=<?php echo $produk['id']; ?>" class="btn btn-success">
                                <i class="fas fa-bolt"></i> Beli Langsung
                            </a>
                        <?php else: ?>
                            <a href="../login.php" class="btn btn-primary">
                                <i class="fas fa-sign-in-alt"></i> Login untuk Membeli
                            </a>
                        <?php endif; ?>
                    </div>
                </form>
                <?php else: ?>
                <div style="background: #fee2e2; padding: 20px; border-radius: 10px; margin-top: 30px;">
                    <h3 style="color: var(--danger); margin-bottom: 10px;">
                        <i class="fas fa-exclamation-triangle"></i> Stok Habis
                    </h3>
                    <p>Maaf, produk ini sedang tidak tersedia. Silakan hubungi admin atau cek produk lainnya.</p>
                    <a href="index.php" class="btn btn-outline" style="margin-top: 15px;">
                        <i class="fas fa-arrow-left"></i> Lihat Produk Lain
                    </a>
                </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- RELATED PRODUCTS -->
        <?php if (mysqli_num_rows($result_related) > 0): ?>
        <div style="margin: 60px 0;">
            <h2 style="margin-bottom: 30px; color: var(--dark);">
                <i class="fas fa-thumbs-up"></i> Produk Serupa
            </h2>
            
            <div class="product-grid">
                <?php while ($related = mysqli_fetch_assoc($result_related)): ?>
                <div class="product-card">
                    <img src="../images/products/<?php echo $related['gambar']; ?>" 
                         alt="<?php echo $related['nama']; ?>" 
                         class="product-img"
                         onerror="this.src='../images/default.jpg'">
                    
                    <div class="product-info">
                        <h3 class="product-title"><?php echo $related['nama']; ?></h3>
                        <p class="product-price"><?php echo formatRupiah($related['harga']); ?></p>
                        <p class="product-stock">Stok: <?php echo $related['stok']; ?> unit</p>
                        
                        <div style="display: flex; gap: 10px; margin-top: 15px;">
                            <a href="detail.php?id=<?php echo $related['id']; ?>" 
                               class="btn btn-outline" style="flex: 1;">
                               <i class="fas fa-eye"></i> Detail
                            </a>
                            
                            <?php if (isset($_SESSION['user_id'])): ?>
                            <a href="../keranjang/tambah.php?produk_id=<?php echo $related['id']; ?>" 
                               class="btn btn-primary" style="flex: 1;">
                               <i class="fas fa-cart-plus"></i> Beli
                            </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
    
    <footer class="footer">
        <div class="container">
            <p style="text-align: center;">&copy; <?php echo date('Y'); ?> GadgetStore - Detail Produk</p>
        </div>
    </footer>
    
    <script>
        function increaseQuantity() {
            const input = document.getElementById('quantity');
            const max = parseInt(input.max);
            if (parseInt(input.value) < max) {
                input.value = parseInt(input.value) + 1;
            }
        }
        
        function decreaseQuantity() {
            const input = document.getElementById('quantity');
            if (parseInt(input.value) > 1) {
                input.value = parseInt(input.value) - 1;
            }
        }
        
        // Validasi form
        document.getElementById('addToCartForm').addEventListener('submit', function(e) {
            const quantity = parseInt(document.getElementById('quantity').value);
            const max = parseInt(document.getElementById('quantity').max);
            
            if (quantity < 1) {
                e.preventDefault();
                alert('Jumlah minimal 1');
                return false;
            }
            
            if (quantity > max) {
                e.preventDefault();
                alert('Jumlah melebihi stok yang tersedia');
                return false;
            }
        });
    </script>
</body>
</html>