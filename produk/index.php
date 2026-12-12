<?php
session_start();
require_once '../config/database.php';
require_once '../config/functions.php';

// Filter
$kategori = isset($_GET['kategori']) ? $_GET['kategori'] : '';
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'terbaru';
$search = isset($_GET['search']) ? $_GET['search'] : '';

// Query dasar
$query = "SELECT * FROM produk WHERE 1=1";

// Filter kategori
if (!empty($kategori)) {
    $query .= " AND kategori = '$kategori'";
}

// Filter pencarian
if (!empty($search)) {
    $query .= " AND (nama LIKE '%$search%' OR deskripsi LIKE '%$search%')";
}

// Sorting
switch ($sort) {
    case 'termurah':
        $query .= " ORDER BY harga ASC";
        break;
    case 'termahal':
        $query .= " ORDER BY harga DESC";
        break;
    case 'terlaris':
        $query .= " ORDER BY stok ASC"; // contoh sederhana
        break;
    default:
        $query .= " ORDER BY created_at DESC";
}

$result = mysqli_query($conn, $query);

// Ambil semua kategori unik
$query_kategori = "SELECT DISTINCT kategori FROM produk WHERE kategori IS NOT NULL";
$result_kategori = mysqli_query($conn, $query_kategori);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Produk - GadgetStore</title>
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
                    <li><a href="index.php" style="color: var(--primary);"><i class="fas fa-box"></i> Produk</a></li>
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
        <div style="margin: 30px 0;">
            <h1 style="font-size: 2rem; color: var(--dark);">
                <i class="fas fa-boxes"></i> Katalog Produk
            </h1>
            <p>Temukan gadget terbaik dengan harga terbaik</p>
        </div>
        
        <!-- FILTER & SEARCH -->
        <div style="background: white; padding: 20px; border-radius: 12px; box-shadow: 0 5px 15px rgba(0,0,0,0.05); margin-bottom: 30px;">
            <form method="GET" action="" style="display: flex; gap: 15px; flex-wrap: wrap; align-items: center;">
                <!-- Search -->
                <div style="flex: 1; min-width: 250px;">
                    <div style="position: relative;">
                        <input type="text" 
                               name="search" 
                               placeholder="Cari produk..." 
                               value="<?php echo htmlspecialchars($search); ?>"
                               style="width: 100%; padding: 12px 15px 12px 45px; border: 1px solid var(--border); border-radius: 8px; font-size: 1rem;">
                        <i class="fas fa-search" style="position: absolute; left: 15px; top: 50%; transform: translateY(-50%); color: var(--gray);"></i>
                    </div>
                </div>
                
                <!-- Kategori -->
                <div>
                    <select name="kategori" style="padding: 12px 15px; border: 1px solid var(--border); border-radius: 8px; font-size: 1rem;">
                        <option value="">Semua Kategori</option>
                        <?php while ($kat = mysqli_fetch_assoc($result_kategori)): ?>
                            <option value="<?php echo $kat['kategori']; ?>" <?php echo $kategori == $kat['kategori'] ? 'selected' : ''; ?>>
                                <?php echo $kat['kategori']; ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                
                <!-- Sort -->
                <div>
                    <select name="sort" style="padding: 12px 15px; border: 1px solid var(--border); border-radius: 8px; font-size: 1rem;">
                        <option value="terbaru" <?php echo $sort == 'terbaru' ? 'selected' : ''; ?>>Terbaru</option>
                        <option value="termurah" <?php echo $sort == 'termurah' ? 'selected' : ''; ?>>Termurah</option>
                        <option value="termahal" <?php echo $sort == 'termahal' ? 'selected' : ''; ?>>Termahal</option>
                        <option value="terlaris" <?php echo $sort == 'terlaris' ? 'selected' : ''; ?>>Terlaris</option>
                    </select>
                </div>
                
                <!-- Buttons -->
                <div style="display: flex; gap: 10px;">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-filter"></i> Filter
                    </button>
                    <a href="index.php" class="btn btn-outline">
                        <i class="fas fa-redo"></i> Reset
                    </a>
                </div>
            </form>
            
            <?php if (!empty($search) || !empty($kategori)): ?>
            <div style="margin-top: 15px; padding: 10px 15px; background: #f3f4f6; border-radius: 6px;">
                <span style="font-size: 0.9rem; color: var(--gray);">
                    <i class="fas fa-info-circle"></i>
                    Menampilkan 
                    <?php 
                    $total_rows = mysqli_num_rows($result);
                    echo $total_rows . ' produk';
                    if (!empty($kategori)) echo ' dalam kategori "' . $kategori . '"';
                    if (!empty($search)) echo ' dengan kata kunci "' . htmlspecialchars($search) . '"';
                    ?>
                </span>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- PRODUCT LIST -->
        <?php if (mysqli_num_rows($result) > 0): ?>
            <div class="product-grid">
                <?php while ($produk = mysqli_fetch_assoc($result)): ?>
                <div class="product-card">
                    <img src="../images/products/<?php echo $produk['gambar']; ?>" 
                         alt="<?php echo $produk['nama']; ?>" 
                         class="product-img"
                         onerror="this.src='../images/default.jpg'">
                    
                    <div class="product-info">
                        <h3 class="product-title"><?php echo $produk['nama']; ?></h3>
                        
                        <div style="margin: 10px 0;">
                            <span style="background: #f3f4f6; color: var(--gray); padding: 3px 10px; border-radius: 12px; font-size: 0.85rem;">
                                <?php echo $produk['kategori']; ?>
                            </span>
                        </div>
                        
                        <p class="product-price"><?php echo formatRupiah($produk['harga']); ?></p>
                        <p class="product-stock">Stok: <?php echo $produk['stok']; ?> unit</p>
                        
                        <div style="display: flex; gap: 10px; margin-top: 15px;">
                            <a href="detail.php?id=<?php echo $produk['id']; ?>" 
                               class="btn btn-outline" style="flex: 1;">
                               <i class="fas fa-eye"></i> Detail
                            </a>
                            
                            <?php if (isset($_SESSION['user_id'])): ?>
                                <?php if ($produk['stok'] > 0): ?>
                                <a href="../keranjang/tambah.php?produk_id=<?php echo $produk['id']; ?>" 
                                   class="btn btn-primary" style="flex: 1;">
                                   <i class="fas fa-cart-plus"></i> Beli
                                </a>
                                <?php else: ?>
                                <button class="btn" style="flex: 1; background: #f3f4f6; color: var(--gray); cursor: not-allowed;" disabled>
                                    <i class="fas fa-times"></i> Habis
                                </button>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
            
            <!-- Pagination (sederhana) -->
            <div style="text-align: center; margin: 40px 0;">
                <div style="display: inline-flex; gap: 10px;">
                    <button class="btn btn-outline" disabled>
                        <i class="fas fa-chevron-left"></i> Sebelumnya
                    </button>
                    <button class="btn btn-primary">1</button>
                    <button class="btn btn-outline">2</button>
                    <button class="btn btn-outline">3</button>
                    <button class="btn btn-outline">
                        Selanjutnya <i class="fas fa-chevron-right"></i>
                    </button>
                </div>
            </div>
        <?php else: ?>
        <div style="text-align: center; padding: 60px 20px;">
            <div style="font-size: 5rem; color: var(--gray); margin-bottom: 20px;">
                <i class="fas fa-search"></i>
            </div>
            <h2>Produk Tidak Ditemukan</h2>
            <p style="margin-bottom: 30px; color: var(--gray);">
                Tidak ada produk yang sesuai dengan filter Anda.
            </p>
            <a href="index.php" class="btn btn-primary btn-lg">
                <i class="fas fa-redo"></i> Reset Filter
            </a>
        </div>
        <?php endif; ?>
    </div>
    
    <footer class="footer">
        <div class="container">
            <p style="text-align: center;">&copy; <?php echo date('Y'); ?> GadgetStore - Katalog Produk</p>
        </div>
    </footer>
</body>
</html>