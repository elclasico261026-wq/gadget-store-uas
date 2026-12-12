<?php
session_start();
require_once '../../config/database.php';
require_once '../../config/functions.php';

// Cek apakah user adalah admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    redirect('../../login.php');
}

if (!isset($_GET['id'])) {
    redirect('index.php');
}

$id = intval($_GET['id']);
$error = '';
$success = '';

// Ambil data produk
$query = "SELECT * FROM produk WHERE id = $id";
$result = mysqli_query($conn, $query);

if (mysqli_num_rows($result) == 0) {
    redirect('index.php?error=Produk tidak ditemukan');
}

$produk = mysqli_fetch_assoc($result);

// Proses update produk
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama = mysqli_real_escape_string($conn, $_POST['nama']);
    $deskripsi = mysqli_real_escape_string($conn, $_POST['deskripsi']);
    $harga = mysqli_real_escape_string($conn, $_POST['harga']);
    $stok = mysqli_real_escape_string($conn, $_POST['stok']);
    $kategori = mysqli_real_escape_string($conn, $_POST['kategori']);
    
    // Validasi
    if (empty($nama) || empty($harga) || empty($stok)) {
        $error = "Nama, harga, dan stok wajib diisi!";
    } elseif (!is_numeric($harga) || $harga < 0) {
        $error = "Harga harus angka positif!";
    } elseif (!is_numeric($stok) || $stok < 0) {
        $error = "Stok harus angka positif!";
    } else {
        $gambar = $produk['gambar'];
        
        // Handle upload gambar baru
        if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] == 0) {
            $file = $_FILES['gambar'];
            $allowed_types = ['image/jpeg', 'image/png', 'image/jpg', 'image/webp'];
            $max_size = 2 * 1024 * 1024; // 2MB
            
            if (!in_array($file['type'], $allowed_types)) {
                $error = "Hanya file JPG, PNG, atau WebP yang diperbolehkan";
            } elseif ($file['size'] > $max_size) {
                $error = "Ukuran file maksimal 2MB";
            } else {
                // Hapus gambar lama jika bukan default
                if ($gambar != 'default.jpg') {
                    $old_path = '../../images/products/' . $gambar;
                    if (file_exists($old_path)) {
                        unlink($old_path);
                    }
                }
                
                // Generate nama file baru
                $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
                $filename = 'produk_' . time() . '_' . uniqid() . '.' . $ext;
                $upload_path = '../../images/products/' . $filename;
                
                if (move_uploaded_file($file['tmp_name'], $upload_path)) {
                    $gambar = $filename;
                } else {
                    $error = "Gagal mengupload gambar";
                }
            }
        }
        
        if (empty($error)) {
            // Update database
            $query_update = "UPDATE produk 
                            SET nama = '$nama', 
                                deskripsi = '$deskripsi', 
                                harga = $harga, 
                                stok = $stok, 
                                kategori = '$kategori', 
                                gambar = '$gambar',
                                updated_at = NOW()
                            WHERE id = $id";
            
            if (mysqli_query($conn, $query_update)) {
                $success = "Produk berhasil diperbarui!";
                // Refresh data produk
                $result = mysqli_query($conn, $query);
                $produk = mysqli_fetch_assoc($result);
            } else {
                $error = "Gagal memperbarui produk: " . mysqli_error($conn);
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Produk - Admin GadgetStore</title>
    <link rel="stylesheet" href="../../css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .form-container {
            max-width: 800px;
            margin: 40px auto;
        }
        
        .form-two-column {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        
        .image-preview {
            width: 200px;
            height: 200px;
            border: 2px dashed var(--border);
            border-radius: 10px;
            margin: 20px 0;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
        }
        
        .image-preview img {
            max-width: 100%;
            max-height: 100%;
            object-fit: contain;
        }
        
        .product-info {
            background: #f8fafc;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 30px;
        }
        
        @media (max-width: 768px) {
            .form-two-column {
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
                <a href="../../index.php" class="logo">
                    <i class="fas fa-mobile-alt"></i>
                    <span>GadgetStore</span>
                </a>
                
                <ul class="nav-links">
                    <li><a href="../../index.php"><i class="fas fa-home"></i> Home</a></li>
                    <li><a href="../index.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                    <li><a href="index.php" style="color: var(--primary);"><i class="fas fa-box"></i> Produk</a></li>
                    <li><a href="../pesanan/index.php"><i class="fas fa-receipt"></i> Pesanan</a></li>
                    <li><a href="../../logout.php" class="btn btn-sm btn-danger"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <div class="container">
        <div class="form-container">
            <div style="margin-bottom: 30px;">
                <h1 style="font-size: 2rem; color: var(--dark);">
                    <i class="fas fa-edit"></i> Edit Produk
                </h1>
                <p>Edit data produk: <strong><?php echo $produk['nama']; ?></strong></p>
                
                <div class="product-info">
                    <div style="display: flex; align-items: center; gap: 15px;">
                        <img src="../../images/products/<?php echo $produk['gambar']; ?>" 
                             style="width: 80px; height: 80px; object-fit: cover; border-radius: 8px;"
                             onerror="this.src='../../images/default.jpg'">
                        <div>
                            <p style="margin: 0; font-weight: bold;">ID: <?php echo $produk['id']; ?></p>
                            <p style="margin: 5px 0 0 0; color: var(--gray);">
                                Ditambahkan: <?php echo date('d/m/Y H:i', strtotime($produk['created_at'])); ?>
                            </p>
                        </div>
                    </div>
                </div>
            </div>
            
            <?php if ($error): ?>
                <div style="background: #fee2e2; color: #991b1b; padding: 15px; border-radius: 8px; margin-bottom: 20px;">
                    <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div style="background: #d1fae5; color: #065f46; padding: 15px; border-radius: 8px; margin-bottom: 20px;">
                    <i class="fas fa-check-circle"></i> <?php echo $success; ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="" enctype="multipart/form-data">
                <div class="form-two-column">
                    <div class="form-group">
                        <label class="form-label">Nama Produk <span style="color: var(--danger);">*</span></label>
                        <input type="text" name="nama" class="form-control" value="<?php echo htmlspecialchars($produk['nama']); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Kategori <span style="color: var(--danger);">*</span></label>
                        <select name="kategori" class="form-control" required>
                            <option value="Smartphone" <?php echo $produk['kategori'] == 'Smartphone' ? 'selected' : ''; ?>>Smartphone</option>
                            <option value="Laptop" <?php echo $produk['kategori'] == 'Laptop' ? 'selected' : ''; ?>>Laptop</option>
                            <option value="Tablet" <?php echo $produk['kategori'] == 'Tablet' ? 'selected' : ''; ?>>Tablet</option>
                            <option value="Gaming" <?php echo $produk['kategori'] == 'Gaming' ? 'selected' : ''; ?>>Gaming</option>
                            <option value="Wearable" <?php echo $produk['kategori'] == 'Wearable' ? 'selected' : ''; ?>>Wearable</option>
                            <option value="Audio" <?php echo $produk['kategori'] == 'Audio' ? 'selected' : ''; ?>>Audio</option>
                            <option value="Aksesoris" <?php echo $produk['kategori'] == 'Aksesoris' ? 'selected' : ''; ?>>Aksesoris</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-two-column">
                    <div class="form-group">
                        <label class="form-label">Harga (Rp) <span style="color: var(--danger);">*</span></label>
                        <input type="number" name="harga" class="form-control" value="<?php echo $produk['harga']; ?>" required min="0" step="1000">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Stok <span style="color: var(--danger);">*</span></label>
                        <input type="number" name="stok" class="form-control" value="<?php echo $produk['stok']; ?>" required min="0">
                    </div>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Deskripsi Produk</label>
                    <textarea name="deskripsi" class="form-control" rows="6"><?php echo htmlspecialchars($produk['deskripsi']); ?></textarea>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Gambar Produk (Saat ini)</label>
                    <div style="display: flex; align-items: center; gap: 30px; margin-bottom: 20px;">
                        <div class="image-preview">
                            <img src="../../images/products/<?php echo $produk['gambar']; ?>" 
                                 alt="Current Image"
                                 onerror="this.src='../../images/default.jpg'">
                        </div>
                        <div>
                            <p style="margin: 0 0 10px 0; font-weight: bold;"><?php echo $produk['gambar']; ?></p>
                            <p style="margin: 0; color: var(--gray); font-size: 0.9rem;">
                                Upload gambar baru untuk mengganti
                            </p>
                        </div>
                    </div>
                    
                    <div style="border: 2px dashed var(--border); border-radius: 10px; padding: 20px; text-align: center;">
                        <input type="file" name="gambar" id="imageInput" accept="image/*" style="display: none;">
                        <button type="button" class="btn btn-outline" onclick="document.getElementById('imageInput').click()">
                            <i class="fas fa-upload"></i> Upload Gambar Baru
                        </button>
                        <p style="margin-top: 10px; color: var(--gray); font-size: 0.9rem;">
                            Kosongkan jika tidak ingin mengganti gambar
                        </p>
                    </div>
                </div>
                
                <div style="display: flex; gap: 15px; margin-top: 30px;">
                    <a href="index.php" class="btn btn-outline" style="flex: 1;">
                        <i class="fas fa-arrow-left"></i> Kembali
                    </a>
                    <button type="submit" class="btn btn-primary" style="flex: 1;">
                        <i class="fas fa-save"></i> Simpan Perubahan
                    </button>
                    <a href="../../produk/detail.php?id=<?php echo $id; ?>" target="_blank" class="btn btn-outline" style="flex: 1;">
                        <i class="fas fa-eye"></i> Lihat Produk
                    </a>
                </div>
            </form>
        </div>
    </div>
    
    <footer class="footer">
        <div class="container">
            <p style="text-align: center;">&copy; <?php echo date('Y'); ?> GadgetStore - Edit Produk</p>
        </div>
    </footer>
    
    <script>
        // Image preview for new upload
        const imageInput = document.getElementById('imageInput');
        
        imageInput.addEventListener('change', function() {
            const file = this.files[0];
            
            if (file) {
                // Validasi ukuran file
                if (file.size > 2 * 1024 * 1024) {
                    alert('Ukuran file maksimal 2MB');
                    this.value = '';
                    return;
                }
                
                // Validasi tipe file
                const allowedTypes = ['image/jpeg', 'image/png', 'image/jpg', 'image/webp'];
                if (!allowedTypes.includes(file.type)) {
                    alert('Hanya file JPG, PNG, atau WebP yang diperbolehkan');
                    this.value = '';
                    return;
                }
            }
        });
    </script>
</body>
</html>