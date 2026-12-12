<?php
session_start();
require_once '../../config/database.php';
require_once '../../config/functions.php';

// Cek apakah user adalah admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    redirect('../../login.php');
}

// Hapus produk
if (isset($_GET['hapus'])) {
    $id = intval($_GET['hapus']);
    
    // Cek apakah produk digunakan di pesanan
    $query_cek = "SELECT COUNT(*) as total FROM detail_pesanan WHERE produk_id = $id";
    $result_cek = mysqli_query($conn, $query_cek);
    $row = mysqli_fetch_assoc($result_cek);
    
    if ($row['total'] > 0) {
        $error = "Produk tidak dapat dihapus karena sudah digunakan dalam pesanan!";
    } else {
        // Hapus gambar jika ada
        $query_gambar = "SELECT gambar FROM produk WHERE id = $id";
        $result_gambar = mysqli_query($conn, $query_gambar);
        $produk = mysqli_fetch_assoc($result_gambar);
        
        if ($produk['gambar'] != 'default.jpg') {
            $file_path = '../../images/products/' . $produk['gambar'];
            if (file_exists($file_path)) {
                unlink($file_path);
            }
        }
        
        // Hapus dari database
        $query_hapus = "DELETE FROM produk WHERE id = $id";
        if (mysqli_query($conn, $query_hapus)) {
            $success = "Produk berhasil dihapus!";
        } else {
            $error = "Gagal menghapus produk: " . mysqli_error($conn);
        }
    }
}

// Ambil semua produk
$query = "SELECT * FROM produk ORDER BY created_at DESC";
$result = mysqli_query($conn, $query);

// Hitung total produk
$total_query = "SELECT COUNT(*) as total FROM produk";
$total_result = mysqli_query($conn, $total_query);
$total_row = mysqli_fetch_assoc($total_result);
$total_produk = $total_row['total'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Produk - Admin GadgetStore</title>
    <link rel="stylesheet" href="../../css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .search-bar {
            display: flex;
            gap: 15px;
            margin-bottom: 20px;
        }
        
        .search-bar input {
            flex: 1;
            padding: 12px 15px;
            border: 1px solid var(--border);
            border-radius: 8px;
            font-size: 1rem;
        }
        
        .action-buttons {
            display: flex;
            gap: 10px;
        }
        
        .status-badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 500;
        }
        
        .status-available {
            background: #d1fae5;
            color: #065f46;
        }
        
        .status-low {
            background: #fef3c7;
            color: #92400e;
        }
        
        .status-out {
            background: #fee2e2;
            color: #991b1b;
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
                    <li><a href="index.php" style="color: var(--primary);"><i class="fas fa-box"></i> Produk</a></li>
                    <li><a href="../pesanan/index.php"><i class="fas fa-receipt"></i> Pesanan</a></li>
                    <li><a href="../users/index.php"><i class="fas fa-users"></i> Users</a></li>
                    <li><a href="../../logout.php" class="btn btn-sm btn-danger"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <div class="container">
        <div style="margin: 30px 0;">
            <h1 style="font-size: 2rem; color: var(--dark);">
                <i class="fas fa-boxes"></i> Kelola Produk
            </h1>
            <p>Total <?php echo $total_produk; ?> produk terdaftar</p>
        </div>
        
        <?php if (isset($success)): ?>
            <div style="background: #d1fae5; color: #065f46; padding: 15px; border-radius: 8px; margin-bottom: 20px;">
                <i class="fas fa-check-circle"></i> <?php echo $success; ?>
            </div>
        <?php endif; ?>
        
        <?php if (isset($error)): ?>
            <div style="background: #fee2e2; color: #991b1b; padding: 15px; border-radius: 8px; margin-bottom: 20px;">
                <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
            </div>
        <?php endif; ?>
        
        <!-- SEARCH & ACTIONS -->
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;">
            <div class="search-bar">
                <input type="text" placeholder="Cari produk..." id="searchInput">
                <button class="btn btn-primary" onclick="searchProducts()">
                    <i class="fas fa-search"></i> Cari
                </button>
            </div>
            
            <div>
                <a href="tambah.php" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Tambah Produk
                </a>
                <a href="../index.php" class="btn btn-outline">
                    <i class="fas fa-arrow-left"></i> Kembali
                </a>
            </div>
        </div>
        
        <!-- PRODUCTS TABLE -->
        <div class="table-container">
            <table class="table" id="productsTable">
                <thead>
                    <tr>
                        <th width="50px">ID</th>
                        <th>Gambar</th>
                        <th>Nama Produk</th>
                        <th>Kategori</th>
                        <th>Harga</th>
                        <th>Stok</th>
                        <th>Status</th>
                        <th>Tanggal</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($produk = mysqli_fetch_assoc($result)): 
                        // Tentukan status stok
                        $status_class = '';
                        $status_text = '';
                        if ($produk['stok'] == 0) {
                            $status_class = 'status-out';
                            $status_text = 'Habis';
                        } elseif ($produk['stok'] < 10) {
                            $status_class = 'status-low';
                            $status_text = 'Menipis';
                        } else {
                            $status_class = 'status-available';
                            $status_text = 'Tersedia';
                        }
                    ?>
                    <tr>
                        <td><?php echo $produk['id']; ?></td>
                        <td>
                            <img src="../../images/products/<?php echo $produk['gambar']; ?>" 
                                 style="width: 50px; height: 50px; object-fit: cover; border-radius: 6px;"
                                 onerror="this.src='../../images/default.jpg'">
                        </td>
                        <td>
                            <strong><?php echo $produk['nama']; ?></strong>
                            <p style="margin: 5px 0 0 0; color: var(--gray); font-size: 0.85rem; max-width: 300px;">
                                <?php echo substr($produk['deskripsi'], 0, 80); ?>...
                            </p>
                        </td>
                        <td><?php echo $produk['kategori']; ?></td>
                        <td style="font-weight: bold; color: var(--primary);">
                            <?php echo formatRupiah($produk['harga']); ?>
                        </td>
                        <td style="font-weight: bold;">
                            <?php echo $produk['stok']; ?>
                        </td>
                        <td>
                            <span class="status-badge <?php echo $status_class; ?>">
                                <?php echo $status_text; ?>
                            </span>
                        </td>
                        <td><?php echo date('d/m/Y', strtotime($produk['created_at'])); ?></td>
                        <td>
                            <div class="action-buttons">
                                <a href="edit.php?id=<?php echo $produk['id']; ?>" class="btn btn-sm btn-outline" title="Edit">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <a href="index.php?hapus=<?php echo $produk['id']; ?>" 
                                   class="btn btn-sm btn-danger" 
                                   title="Hapus"
                                   onclick="return confirm('Hapus produk <?php echo addslashes($produk['nama']); ?>?')">
                                    <i class="fas fa-trash"></i>
                                </a>
                                <a href="../../produk/detail.php?id=<?php echo $produk['id']; ?>" 
                                   target="_blank" 
                                   class="btn btn-sm btn-outline" 
                                   title="Lihat">
                                    <i class="fas fa-eye"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
            
            <?php if (mysqli_num_rows($result) == 0): ?>
            <div style="padding: 40px; text-align: center;">
                <i class="fas fa-box-open" style="font-size: 3rem; color: var(--gray); margin-bottom: 20px;"></i>
                <h3>Belum ada produk</h3>
                <p>Tambahkan produk pertama Anda!</p>
                <a href="tambah.php" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Tambah Produk
                </a>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- EXPORT OPTIONS -->
        <div style="margin-top: 30px; padding: 20px; background: #f8fafc; border-radius: 10px;">
            <h3 style="margin-bottom: 15px; color: var(--dark);">
                <i class="fas fa-download"></i> Ekspor Data
            </h3>
            <div style="display: flex; gap: 15px;">
                <button class="btn btn-outline" onclick="exportToCSV()">
                    <i class="fas fa-file-csv"></i> Export CSV
                </button>
                <button class="btn btn-outline" onclick="window.print()">
                    <i class="fas fa-print"></i> Print
                </button>
                <button class="btn btn-outline" onclick="exportToPDF()">
                    <i class="fas fa-file-pdf"></i> Export PDF
                </button>
            </div>
        </div>
    </div>
    
    <footer class="footer">
        <div class="container">
            <p style="text-align: center;">&copy; <?php echo date('Y'); ?> GadgetStore - Kelola Produk</p>
        </div>
    </footer>
    
    <script>
        // Search functionality
        function searchProducts() {
            const input = document.getElementById('searchInput').value.toLowerCase();
            const rows = document.querySelectorAll('#productsTable tbody tr');
            
            rows.forEach(row => {
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(input) ? '' : 'none';
            });
        }
        
        // Export to CSV
        function exportToCSV() {
            let csv = [];
            const rows = document.querySelectorAll('#productsTable tr');
            
            rows.forEach(row => {
                const rowData = [];
                const cols = row.querySelectorAll('td, th');
                
                cols.forEach(col => {
                    // Remove action buttons
                    if (!col.querySelector('.action-buttons')) {
                        rowData.push(col.innerText);
                    }
                });
                
                csv.push(rowData.join(','));
            });
            
            const csvContent = csv.join('\n');
            const blob = new Blob([csvContent], { type: 'text/csv' });
            const url = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = 'produk_gadgetstore.csv';
            a.click();
        }
        
        // Export to PDF (placeholder)
        function exportToPDF() {
            alert('Fitur export PDF akan segera tersedia!');
        }
        
        // Enter key untuk search
        document.getElementById('searchInput').addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                searchProducts();
            }
        });
    </script>
</body>
</html>