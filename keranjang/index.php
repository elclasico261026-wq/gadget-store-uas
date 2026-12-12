<?php
session_start();
require_once '../config/database.php';
require_once '../config/functions.php';

if (!isset($_SESSION['user_id'])) {
    redirect('../login.php');
}

$user_id = $_SESSION['user_id'];
$success = isset($_GET['success']) ? $_GET['success'] : '';
$error = isset($_GET['error']) ? $_GET['error'] : '';

// Hapus item dari keranjang
if (isset($_GET['hapus'])) {
    $item_id = $_GET['hapus'];
    $query_hapus = "DELETE FROM keranjang WHERE id = $item_id AND user_id = $user_id";
    
    if (mysqli_query($conn, $query_hapus)) {
        redirect('index.php?success=Item berhasil dihapus dari keranjang');
    } else {
        redirect('index.php?error=Gagal menghapus item');
    }
}

// Update jumlah item
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update'])) {
    foreach ($_POST['jumlah'] as $item_id => $jumlah) {
        if ($jumlah > 0) {
            $query_update = "UPDATE keranjang SET jumlah = $jumlah 
                            WHERE id = $item_id AND user_id = $user_id";
            mysqli_query($conn, $query_update);
        } else {
            // Hapus jika jumlah 0
            $query_delete = "DELETE FROM keranjang WHERE id = $item_id AND user_id = $user_id";
            mysqli_query($conn, $query_delete);
        }
    }
    redirect('index.php?success=Keranjang berhasil diperbarui');
}

// Ambil data keranjang
$query = "SELECT k.*, p.nama, p.harga, p.gambar, p.stok as stok_produk 
          FROM keranjang k 
          JOIN produk p ON k.produk_id = p.id 
          WHERE k.user_id = $user_id 
          ORDER BY k.created_at DESC";
$result = mysqli_query($conn, $query);

// Hitung total
$total_harga = 0;
$total_items = 0;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Keranjang Belanja - GadgetStore</title>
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
                    <li><a href="index.php" style="color: var(--primary);"><i class="fas fa-shopping-cart"></i> Keranjang</a></li>
                    <li><a href="../customer/dashboard.php"><i class="fas fa-user"></i> <?php echo $_SESSION['nama']; ?></a></li>
                    <li><a href="../logout.php" class="btn btn-sm btn-danger"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <div class="container">
        <div style="margin: 30px 0;">
            <h1 style="font-size: 2rem; color: var(--dark);">
                <i class="fas fa-shopping-cart"></i> Keranjang Belanja
            </h1>
            <p>Kelola item belanjaan Anda</p>
        </div>
        
        <?php if ($success): ?>
            <div style="background: #d1fae5; color: #065f46; padding: 15px; border-radius: 8px; margin-bottom: 20px;">
                <i class="fas fa-check-circle"></i> <?php echo $success; ?>
            </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div style="background: #fee2e2; color: #991b1b; padding: 15px; border-radius: 8px; margin-bottom: 20px;">
                <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
            </div>
        <?php endif; ?>
        
        <?php if (mysqli_num_rows($result) > 0): ?>
        <form method="POST" action="">
            <div class="table-container">
                <table class="table">
                    <thead>
                        <tr>
                            <th width="50px">#</th>
                            <th>Produk</th>
                            <th>Harga</th>
                            <th width="150px">Jumlah</th>
                            <th>Subtotal</th>
                            <th width="100px">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $no = 1;
                        while ($item = mysqli_fetch_assoc($result)): 
                            $subtotal = $item['harga'] * $item['jumlah'];
                            $total_harga += $subtotal;
                            $total_items += $item['jumlah'];
                        ?>
                        <tr>
                            <td><?php echo $no++; ?></td>
                            <td>
                                <div style="display: flex; align-items: center; gap: 15px;">
                                    <img src="../images/products/<?php echo $item['gambar']; ?>" 
                                         alt="<?php echo $item['nama']; ?>" 
                                         style="width: 60px; height: 60px; object-fit: cover; border-radius: 8px;"
                                         onerror="this.src='../images/default.jpg'">
                                    <div>
                                        <h4 style="margin: 0; font-size: 1rem;"><?php echo $item['nama']; ?></h4>
                                        <p style="margin: 5px 0 0 0; font-size: 0.9rem; color: var(--gray);">
                                            Stok tersedia: <?php echo $item['stok_produk']; ?>
                                        </p>
                                    </div>
                                </div>
                            </td>
                            <td><?php echo formatRupiah($item['harga']); ?></td>
                            <td>
                                <div style="display: flex; align-items: center; gap: 10px;">
                                    <input type="number" 
                                           name="jumlah[<?php echo $item['id']; ?>]" 
                                           value="<?php echo $item['jumlah']; ?>" 
                                           min="1" 
                                           max="<?php echo $item['stok_produk']; ?>"
                                           style="width: 70px; padding: 8px; border: 1px solid var(--border); border-radius: 6px;">
                                    <span style="font-size: 0.9rem; color: var(--gray);">max: <?php echo $item['stok_produk']; ?></span>
                                </div>
                            </td>
                            <td style="font-weight: bold; color: var(--primary);">
                                <?php echo formatRupiah($subtotal); ?>
                            </td>
                            <td>
                                <a href="index.php?hapus=<?php echo $item['id']; ?>" 
                                   class="btn btn-sm btn-danger"
                                   onclick="return confirm('Hapus item dari keranjang?')">
                                   <i class="fas fa-trash"></i>
                                </a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
                
                <div style="display: flex; justify-content: space-between; align-items: center; padding: 20px; border-top: 1px solid var(--border);">
                    <div>
                        <button type="submit" name="update" class="btn btn-outline">
                            <i class="fas fa-sync-alt"></i> Update Keranjang
                        </button>
                        <a href="../produk/index.php" class="btn">
                            <i class="fas fa-plus"></i> Lanjut Belanja
                        </a>
                    </div>
                    
                    <div style="text-align: right;">
                        <h3 style="margin: 0 0 10px 0;">Ringkasan Belanja</h3>
                        <p style="margin: 5px 0; font-size: 1.1rem;">
                            <strong>Total Item:</strong> <?php echo $total_items; ?> item
                        </p>
                        <p style="margin: 5px 0; font-size: 1.1rem;">
                            <strong>Total Harga:</strong> <span style="color: var(--primary); font-size: 1.5rem; font-weight: bold;"><?php echo formatRupiah($total_harga); ?></span>
                        </p>
                    </div>
                </div>
            </div>
            
            <div style="text-align: right; margin-top: 30px;">
                <a href="../checkout/index.php" class="btn btn-primary btn-lg">
                    <i class="fas fa-credit-card"></i> Lanjut ke Checkout
                </a>
                <p style="margin-top: 10px; color: var(--gray); font-size: 0.9rem;">
                    <i class="fas fa-info-circle"></i> Pastikan jumlah dan produk sudah benar sebelum checkout
                </p>
            </div>
        </form>
        <?php else: ?>
        <div style="text-align: center; padding: 60px 20px;">
            <div style="font-size: 5rem; color: var(--gray); margin-bottom: 20px;">
                <i class="fas fa-shopping-cart"></i>
            </div>
            <h2>Keranjang Belanja Kosong</h2>
            <p style="margin-bottom: 30px; color: var(--gray);">Belum ada produk di keranjang belanja Anda.</p>
            <a href="../produk/index.php" class="btn btn-primary btn-lg">
                <i class="fas fa-shopping-bag"></i> Mulai Belanja
            </a>
        </div>
        <?php endif; ?>
    </div>
    
    <footer class="footer">
        <div class="container">
            <p style="text-align: center;">&copy; <?php echo date('Y'); ?> GadgetStore - Keranjang Belanja</p>
        </div>
    </footer>
</body>
</html>