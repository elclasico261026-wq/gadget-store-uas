<?php
session_start();
require_once '../../config/database.php';
require_once '../../config/functions.php';

// Cek apakah user adalah admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    redirect('../../login.php');
}

$error = '';
$success = '';

// Proses tambah produk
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
        // Handle upload gambar
        $gambar = 'default.jpg';
        
        if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] == 0) {
            $file = $_FILES['gambar'];
            $allowed_types = ['image/jpeg', 'image/png', 'image/jpg', 'image/webp'];
            $max_size = 2 * 1024 * 1024; // 2MB
            
            if (!in_array($file['type'], $allowed_types)) {
                $error = "Hanya file JPG, PNG, atau WebP yang diperbolehkan";
            } elseif ($file['size'] > $max_size) {
                $error = "Ukuran file maksimal 2MB";
            } else {
                // Generate nama file unik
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
            // Insert ke database
            $query = "INSERT INTO produk (nama, deskripsi, harga, stok, kategori, gambar) 
                     VALUES ('$nama', '$deskripsi', $harga, $stok, '$kategori', '$gambar')";
            
            if (mysqli_query($conn, $query)) {
                $success = "Produk berhasil ditambahkan!";
                // Reset form
                $_POST = array();
            } else {
                $error = "Gagal menambahkan produk: " . mysqli_error($conn);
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
    <title>Tambah Produk - Admin GadgetStore</title>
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
                    <i class="fas fa-plus-circle"></i> Tambah Produk Baru
                </h1>
                <p>Isi form berikut untuk menambahkan produk baru</p>
            </div>
            
            <?php if ($error): ?>
                <div style="background: #fee2e2; color: #991b1b; padding: 15px; border-radius: 8px; margin-bottom: 20px;">
                    <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div style="background: #d1fae5; color: #065f46; padding: 15px; border-radius: 8px; margin-bottom: 20px;">
                    <i class="fas fa-check-circle"></i> <?php echo $success; ?>
                    <div style="margin-top: 10px;">
                        <a href="index.php" class="btn btn-outline">
                            <i class="fas fa-list"></i> Lihat Semua Produk
                        </a>
                        <a href="tambah.php" class="btn btn-primary">
                            <i class="fas fa-plus"></i> Tambah Lagi
                        </a>
                    </div>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="" enctype="multipart/form-data">
                <div class="form-two-column">
                    <div class="form-group">
                        <label class="form-label">Nama Produk <span style="color: var(--danger);">*</span></label>
                        <input type="text" name="nama" class="form-control" value="<?php echo isset($_POST['nama']) ? $_POST['nama'] : ''; ?>" required placeholder="Contoh: iPhone 15 Pro Max">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Kategori <span style="color: var(--danger);">*</span></label>
                        <select name="kategori" class="form-control" required>
                            <option value="">Pilih Kategori</option>
                            <option value="Smartphone" <?php echo (isset($_POST['kategori']) && $_POST['kategori'] == 'Smartphone') ? 'selected' : ''; ?>>Smartphone</option>
                            <option value="Laptop" <?php echo (isset($_POST['kategori']) && $_POST['kategori'] == 'Laptop') ? 'selected' : ''; ?>>Laptop</option>
                            <option value="Tablet" <?php echo (isset($_POST['kategori']) && $_POST['kategori'] == 'Tablet') ? 'selected' : ''; ?>>Tablet</option>
                            <option value="Gaming" <?php echo (isset($_POST['kategori']) && $_POST['kategori'] == 'Gaming') ? 'selected' : ''; ?>>Gaming</option>
                            <option value="Wearable" <?php echo (isset($_POST['kategori']) && $_POST['kategori'] == 'Wearable') ? 'selected' : ''; ?>>Wearable</option>
                            <option value="Audio" <?php echo (isset($_POST['kategori']) && $_POST['kategori'] == 'Audio') ? 'selected' : ''; ?>>Audio</option>
                            <option value="Aksesoris" <?php echo (isset($_POST['kategori']) && $_POST['kategori'] == 'Aksesoris') ? 'selected' : ''; ?>>Aksesoris</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-two-column">
                    <div class="form-group">
                        <label class="form-label">Harga (Rp) <span style="color: var(--danger);">*</span></label>
                        <input type="number" name="harga" class="form-control" value="<?php echo isset($_POST['harga']) ? $_POST['harga'] : ''; ?>" required min="0" step="1000" placeholder="Contoh: 19999000">
                        <p style="font-size: 0.9rem; color: var(--gray); margin-top: 5px;">
                            Harga dalam Rupiah
                        </p>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Stok <span style="color: var(--danger);">*</span></label>
                        <input type="number" name="stok" class="form-control" value="<?php echo isset($_POST['stok']) ? $_POST['stok'] : ''; ?>" required min="0" placeholder="Jumlah unit">
                    </div>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Deskripsi Produk</label>
                    <textarea name="deskripsi" class="form-control" rows="6" placeholder="Deskripsi lengkap produk..."><?php echo isset($_POST['deskripsi']) ? $_POST['deskripsi'] : ''; ?></textarea>
                    <p style="font-size: 0.9rem; color: var(--gray); margin-top: 5px;">
                        Gunakan format HTML sederhana jika diperlukan
                    </p>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Gambar Produk</label>
                    <div style="border: 2px dashed var(--border); border-radius: 10px; padding: 20px; text-align: center;">
                        <div class="image-preview" id="imagePreview">
                            <span style="color: var(--gray);">Preview gambar akan muncul di sini</span>
                        </div>
                        
                        <div style="margin-top: 20px;">
                            <input type="file" name="gambar" id="imageInput" accept="image/*" style="display: none;">
                            <button type="button" class="btn btn-outline" onclick="document.getElementById('imageInput').click()">
                                <i class="fas fa-folder-open"></i> Pilih Gambar
                            </button>
                            <p style="margin-top: 10px; color: var(--gray); font-size: 0.9rem;">
                                Format: JPG, PNG, WebP (Maks. 2MB)<br>
                                Rekomendasi: 600x600px
                            </p>
                        </div>
                    </div>
                </div>
                
                <div style="display: flex; gap: 15px; margin-top: 30px;">
                    <a href="index.php" class="btn btn-outline" style="flex: 1;">
                        <i class="fas fa-arrow-left"></i> Kembali
                    </a>
                    <button type="submit" class="btn btn-primary" style="flex: 2;">
                        <i class="fas fa-save"></i> Simpan Produk
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <footer class="footer">
        <div class="container">
            <p style="text-align: center;">&copy; <?php echo date('Y'); ?> GadgetStore - Tambah Produk</p>
        </div>
    </footer>
    
    <script>
        // Image preview
        const imageInput = document.getElementById('imageInput');
        const imagePreview = document.getElementById('imagePreview');
        
        imageInput.addEventListener('change', function() {
            const file = this.files[0];
            
            if (file) {
                const reader = new FileReader();
                
                reader.addEventListener('load', function() {
                    imagePreview.innerHTML = `<img src="${this.result}" alt="Preview">`;
                });
                
                reader.readAsDataURL(file);
            }
        });
        
        // Form validation
        document.querySelector('form').addEventListener('submit', function(e) {
            const harga = document.querySelector('input[name="harga"]').value;
            const stok = document.querySelector('input[name="stok"]').value;
            
            if (parseFloat(harga) <= 0) {
                e.preventDefault();
                alert('Harga harus lebih dari 0');
                return false;
            }
            
            if (parseInt(stok) < 0) {
                e.preventDefault();
                alert('Stok tidak boleh negatif');
                return false;
            }
            
            return confirm('Simpan produk baru?');
        });
    </script>
</body>
</html>