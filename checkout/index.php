<?php
session_start();
require_once '../config/database.php';
require_once '../config/functions.php';

if (!isset($_SESSION['user_id'])) {
    redirect('../login.php');
}

$user_id = $_SESSION['user_id'];
$error = '';

// Ambil data user untuk alamat default
$query_user = "SELECT * FROM users WHERE id = $user_id";
$result_user = mysqli_query($conn, $query_user);
$user = mysqli_fetch_assoc($result_user);

// Cek apakah checkout dari keranjang atau langsung beli
if (isset($_GET['produk_id'])) {
    // Direct checkout (beli langsung)
    $produk_id = intval($_GET['produk_id']);
    $jumlah = isset($_GET['jumlah']) ? intval($_GET['jumlah']) : 1;
    
    $query_produk = "SELECT * FROM produk WHERE id = $produk_id";
    $result_produk = mysqli_query($conn, $query_produk);
    $produk = mysqli_fetch_assoc($result_produk);
    
    if (!$produk || $produk['stok'] < $jumlah) {
        redirect('../produk/detail.php?id=' . $produk_id . '&error=Stok tidak cukup');
    }
    
    $items = [[
        'produk_id' => $produk['id'],
        'nama' => $produk['nama'],
        'harga' => $produk['harga'],
        'jumlah' => $jumlah,
        'subtotal' => $produk['harga'] * $jumlah,
        'gambar' => $produk['gambar'],
        'stok' => $produk['stok']
    ]];
    $total_harga = $produk['harga'] * $jumlah;
    $direct_checkout = true;
} else {
    // Checkout dari keranjang
    $query_keranjang = "SELECT k.*, p.nama, p.harga, p.gambar, p.stok as stok_produk 
                       FROM keranjang k 
                       JOIN produk p ON k.produk_id = p.id 
                       WHERE k.user_id = $user_id";
    $result_keranjang = mysqli_query($conn, $query_keranjang);
    
    if (mysqli_num_rows($result_keranjang) == 0) {
        redirect('../keranjang/index.php?error=Keranjang kosong');
    }
    
    $items = [];
    $total_harga = 0;
    while ($item = mysqli_fetch_assoc($result_keranjang)) {
        $subtotal = $item['harga'] * $item['jumlah'];
        $total_harga += $subtotal;
        
        $items[] = [
            'keranjang_id' => $item['id'],
            'produk_id' => $item['produk_id'],
            'nama' => $item['nama'],
            'harga' => $item['harga'],
            'jumlah' => $item['jumlah'],
            'subtotal' => $subtotal,
            'gambar' => $item['gambar'],
            'stok' => $item['stok_produk']
        ];
    }
    $direct_checkout = false;
}

// Proses checkout
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $alamat = mysqli_real_escape_string($conn, $_POST['alamat']);
    $telepon = mysqli_real_escape_string($conn, $_POST['telepon']);
    $catatan = mysqli_real_escape_string($conn, $_POST['catatan']);
    $metode_pembayaran = $_POST['metode_pembayaran'];
    
    // Validasi
    if (empty($alamat) || empty($telepon) || empty($metode_pembayaran)) {
        $error = "Harap lengkapi semua field wajib!";
    } else {
        // Generate kode pesanan
        $kode_pesanan = generateKodePesanan();
        
        // Mulai transaksi
        mysqli_begin_transaction($conn);
        
        try {
            // 1. Insert pesanan
            $query_pesanan = "INSERT INTO pesanan (kode_pesanan, user_id, total_harga, metode_pembayaran, alamat_pengiriman, catatan, telepon_pengirim) 
                             VALUES ('$kode_pesanan', $user_id, $total_harga, '$metode_pembayaran', '$alamat', '$catatan', '$telepon')";
            
            if (!mysqli_query($conn, $query_pesanan)) {
                throw new Exception("Gagal membuat pesanan: " . mysqli_error($conn));
            }
            
            $pesanan_id = mysqli_insert_id($conn);
            
            // 2. Insert detail pesanan dan update stok
            foreach ($items as $item) {
                // Insert detail
                $query_detail = "INSERT INTO detail_pesanan (pesanan_id, produk_id, jumlah, harga_satuan, subtotal) 
                                VALUES ($pesanan_id, {$item['produk_id']}, {$item['jumlah']}, {$item['harga']}, {$item['subtotal']})";
                
                if (!mysqli_query($conn, $query_detail)) {
                    throw new Exception("Gagal membuat detail pesanan");
                }
                
                // Update stok produk
                $query_update_stok = "UPDATE produk SET stok = stok - {$item['jumlah']} WHERE id = {$item['produk_id']}";
                
                if (!mysqli_query($conn, $query_update_stok)) {
                    throw new Exception("Gagal update stok produk");
                }
            }
            
            // 3. Hapus keranjang jika bukan direct checkout
            if (!$direct_checkout) {
                $query_hapus_keranjang = "DELETE FROM keranjang WHERE user_id = $user_id";
                
                if (!mysqli_query($conn, $query_hapus_keranjang)) {
                    throw new Exception("Gagal menghapus keranjang");
                }
            }
            
            // Commit transaksi
            mysqli_commit($conn);
            
            // Redirect ke halaman konfirmasi
            redirect('konfirmasi.php?id=' . $pesanan_id);
            
        } catch (Exception $e) {
            // Rollback jika ada error
            mysqli_rollback($conn);
            $error = $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - GadgetStore</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .checkout-container {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 40px;
            margin: 40px 0;
        }
        
        .checkout-summary {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
        }
        
        .checkout-form {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
        }
        
        .summary-item {
            display: flex;
            justify-content: space-between;
            padding: 15px 0;
            border-bottom: 1px solid #e5e7eb;
        }
        
        .summary-item:last-child {
            border-bottom: none;
        }
        
        .item-product {
            display: flex;
            gap: 15px;
            margin-bottom: 15px;
        }
        
        .item-img {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 8px;
        }
        
        .payment-methods {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
            gap: 15px;
            margin: 20px 0;
        }
        
        .payment-method {
            border: 2px solid #e5e7eb;
            border-radius: 10px;
            padding: 15px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .payment-method:hover {
            border-color: var(--primary);
            background: #f0f9ff;
        }
        
        .payment-method.selected {
            border-color: var(--primary);
            background: #f0f9ff;
        }
        
        .payment-method input {
            display: none;
        }
        
        .payment-icon {
            font-size: 2rem;
            margin-bottom: 10px;
        }
        
        @media (max-width: 768px) {
            .checkout-container {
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
                    <li><a href="../produk/index.php"><i class="fas fa-box"></i> Produk</a></li>
                    <li><a href="../keranjang/index.php"><i class="fas fa-shopping-cart"></i> Keranjang</a></li>
                    <li><a href="../customer/dashboard.php"><i class="fas fa-user"></i> <?php echo $_SESSION['nama']; ?></a></li>
                </ul>
            </nav>
        </div>
    </header>

    <div class="container">
        <div style="margin: 30px 0;">
            <h1 style="font-size: 2rem; color: var(--dark);">
                <i class="fas fa-credit-card"></i> Checkout
            </h1>
            <p>Lengkapi data pengiriman dan pembayaran</p>
        </div>
        
        <?php if ($error): ?>
            <div style="background: #fee2e2; color: #991b1b; padding: 15px; border-radius: 8px; margin-bottom: 20px;">
                <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
            </div>
        <?php endif; ?>
        
        <form method="POST" action="">
            <div class="checkout-container">
                <!-- FORM DATA PENGIRIMAN -->
                <div class="checkout-form">
                    <h2 style="margin-bottom: 25px; color: var(--dark);">
                        <i class="fas fa-truck"></i> Data Pengiriman
                    </h2>
                    
                    <div class="form-group">
                        <label class="form-label">Nama Penerima</label>
                        <input type="text" name="nama" class="form-control" value="<?php echo $user['nama']; ?>" required readonly>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Telepon <span style="color: var(--danger);">*</span></label>
                        <input type="text" name="telepon" class="form-control" value="<?php echo $user['telepon']; ?>" required placeholder="0812xxxxxx">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Alamat Lengkap <span style="color: var(--danger);">*</span></label>
                        <textarea name="alamat" class="form-control" rows="4" required placeholder="Alamat lengkap pengiriman"><?php echo $user['alamat']; ?></textarea>
                        <p style="font-size: 0.9rem; color: var(--gray); margin-top: 5px;">
                            <i class="fas fa-info-circle"></i> Pastikan alamat lengkap dan dapat dihubungi
                        </p>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Catatan (Opsional)</label>
                        <textarea name="catatan" class="form-control" rows="3" placeholder="Catatan untuk penjual, contoh: warna produk, waktu pengiriman, dll."></textarea>
                    </div>
                    
                    <h2 style="margin: 30px 0 20px 0; color: var(--dark);">
                        <i class="fas fa-money-bill-wave"></i> Metode Pembayaran
                    </h2>
                    
                    <div class="payment-methods">
                        <label class="payment-method">
                            <input type="radio" name="metode_pembayaran" value="transfer_bca" required>
                            <div class="payment-icon" style="color: #0066b3;">
                                <i class="fas fa-university"></i>
                            </div>
                            <div style="font-weight: bold;">BCA</div>
                            <div style="font-size: 0.9rem; color: var(--gray);">Transfer Bank</div>
                        </label>
                        
                        <label class="payment-method">
                            <input type="radio" name="metode_pembayaran" value="transfer_mandiri">
                            <div class="payment-icon" style="color: #00a2e8;">
                                <i class="fas fa-university"></i>
                            </div>
                            <div style="font-weight: bold;">Mandiri</div>
                            <div style="font-size: 0.9rem; color: var(--gray);">Transfer Bank</div>
                        </label>
                        
                        <label class="payment-method">
                            <input type="radio" name="metode_pembayaran" value="transfer_bri">
                            <div class="payment-icon" style="color: #0033a0;">
                                <i class="fas fa-university"></i>
                            </div>
                            <div style="font-weight: bold;">BRI</div>
                            <div style="font-size: 0.9rem; color: var(--gray);">Transfer Bank</div>
                        </label>
                        
                        <label class="payment-method">
                            <input type="radio" name="metode_pembayaran" value="dana">
                            <div class="payment-icon" style="color: #00a9e0;">
                                <i class="fas fa-wallet"></i>
                            </div>
                            <div style="font-weight: bold;">DANA</div>
                            <div style="font-size: 0.9rem; color: var(--gray);">E-Wallet</div>
                        </label>
                        
                        <label class="payment-method">
                            <input type="radio" name="metode_pembayaran" value="ovo">
                            <div class="payment-icon" style="color: #4c2e8a;">
                                <i class="fas fa-mobile-alt"></i>
                            </div>
                            <div style="font-weight: bold;">OVO</div>
                            <div style="font-size: 0.9rem; color: var(--gray);">E-Wallet</div>
                        </label>
                        
                        <label class="payment-method">
                            <input type="radio" name="metode_pembayaran" value="gopay">
                            <div class="payment-icon" style="color: #00aa13;">
                                <i class="fab fa-google"></i>
                            </div>
                            <div style="font-weight: bold;">GOPAY</div>
                            <div style="font-size: 0.9rem; color: var(--gray);">E-Wallet</div>
                        </label>
                    </div>
                    
                    <div style="margin-top: 30px;">
                        <p style="font-size: 0.9rem; color: var(--gray);">
                            <i class="fas fa-shield-alt"></i> Pembayaran Anda aman dengan sistem kami. Data tidak akan dibagikan ke pihak lain.
                        </p>
                    </div>
                </div>
                
                <!-- RINGKASAN PESANAN -->
                <div class="checkout-summary">
                    <h2 style="margin-bottom: 25px; color: var(--dark);">
                        <i class="fas fa-receipt"></i> Ringkasan Pesanan
                    </h2>
                    
                    <div style="max-height: 300px; overflow-y: auto; margin-bottom: 20px;">
                        <?php foreach ($items as $item): ?>
                        <div class="item-product">
                            <img src="../images/products/<?php echo $item['gambar']; ?>" 
                                 alt="<?php echo $item['nama']; ?>" 
                                 class="item-img"
                                 onerror="this.src='../images/default.jpg'">
                            <div style="flex: 1;">
                                <h4 style="margin: 0 0 5px 0; font-size: 1rem;"><?php echo $item['nama']; ?></h4>
                                <p style="margin: 0; color: var(--gray); font-size: 0.9rem;">
                                    <?php echo formatRupiah($item['harga']); ?> × <?php echo $item['jumlah']; ?> pcs
                                </p>
                                <p style="margin: 5px 0 0 0; font-weight: bold; color: var(--primary);">
                                    <?php echo formatRupiah($item['subtotal']); ?>
                                </p>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <div style="border-top: 2px dashed #e5e7eb; margin: 20px 0; padding-top: 20px;">
                        <div class="summary-item">
                            <span>Subtotal</span>
                            <span><?php echo formatRupiah($total_harga); ?></span>
                        </div>
                        
                        <div class="summary-item">
                            <span>Ongkos Kirim</span>
                            <span>
                                <?php if ($total_harga >= 1000000): ?>
                                    <span style="color: var(--secondary);">GRATIS</span>
                                <?php else: ?>
                                    <?php echo formatRupiah(15000); ?>
                                <?php endif; ?>
                            </span>
                        </div>
                        
                        <?php
                        $ongkir = ($total_harga >= 1000000) ? 0 : 15000;
                        $total_akhir = $total_harga + $ongkir;
                        ?>
                        
                        <div class="summary-item">
                            <span>Biaya Layanan</span>
                            <span><?php echo formatRupiah(2000); ?></span>
                        </div>
                        
                        <div class="summary-item" style="font-size: 1.2rem; font-weight: bold; color: var(--primary); padding-top: 20px; border-top: 2px solid var(--border);">
                            <span>Total Pembayaran</span>
                            <span><?php echo formatRupiah($total_akhir + 2000); ?></span>
                        </div>
                    </div>
                    
                    <input type="hidden" name="total_akhir" value="<?php echo $total_akhir + 2000; ?>">
                    
                    <div style="margin-top: 30px;">
                        <div style="background: #f0f9ff; padding: 15px; border-radius: 8px; margin-bottom: 20px;">
                            <h4 style="margin: 0 0 10px 0; color: var(--primary);">
                                <i class="fas fa-info-circle"></i> Informasi Penting
                            </h4>
                            <ul style="margin: 0; padding-left: 20px; font-size: 0.9rem; color: var(--gray);">
                                <li>Pesanan akan diproses setelah pembayaran dikonfirmasi</li>
                                <li>Estimasi pengiriman 2-4 hari kerja</li>
                                <li>Gratis ongkir untuk pembelian di atas Rp 1.000.000</li>
                            </ul>
                        </div>
                        
                        <div style="display: flex; gap: 15px;">
                            <a href="<?php echo $direct_checkout ? '../produk/detail.php?id=' . $produk_id : '../keranjang/index.php'; ?>" 
                               class="btn btn-outline" style="flex: 1;">
                               <i class="fas fa-arrow-left"></i> Kembali
                            </a>
                            
                            <button type="submit" class="btn btn-primary" style="flex: 2;">
                                <i class="fas fa-lock"></i> Buat Pesanan & Bayar
                            </button>
                        </div>
                        
                        <p style="text-align: center; margin-top: 15px; font-size: 0.9rem; color: var(--gray);">
                            Dengan melanjutkan, Anda menyetujui <a href="#" style="color: var(--primary);">Syarat & Ketentuan</a> kami.
                        </p>
                    </div>
                </div>
            </div>
        </form>
    </div>
    
    <footer class="footer">
        <div class="container">
            <p style="text-align: center;">&copy; <?php echo date('Y'); ?> GadgetStore - Checkout</p>
        </div>
    </footer>
    
    <script>
        // Pilih metode pembayaran
        document.querySelectorAll('.payment-method').forEach(method => {
            method.addEventListener('click', function() {
                // Hapus selected dari semua
                document.querySelectorAll('.payment-method').forEach(m => {
                    m.classList.remove('selected');
                });
                // Tambah selected ke yang diklik
                this.classList.add('selected');
                // Check radio button
                this.querySelector('input').checked = true;
            });
        });
        
        // Validasi sebelum submit
        document.querySelector('form').addEventListener('submit', function(e) {
            const metodePembayaran = document.querySelector('input[name="metode_pembayaran"]:checked');
            const alamat = document.querySelector('textarea[name="alamat"]').value.trim();
            const telepon = document.querySelector('input[name="telepon"]').value.trim();
            
            if (!metodePembayaran) {
                e.preventDefault();
                alert('Pilih metode pembayaran terlebih dahulu');
                return false;
            }
            
            if (!alamat) {
                e.preventDefault();
                alert('Alamat pengiriman wajib diisi');
                return false;
            }
            
            if (!telepon) {
                e.preventDefault();
                alert('Nomor telepon wajib diisi');
                return false;
            }
            
            return confirm('Apakah data yang Anda isi sudah benar?');
        });
    </script>
</body>
</html>