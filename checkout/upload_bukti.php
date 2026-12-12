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

// Cek apakah pesanan milik user
$query = "SELECT * FROM pesanan WHERE id = $pesanan_id AND user_id = $user_id AND status = 'menunggu_pembayaran'";
$result = mysqli_query($conn, $query);

if (mysqli_num_rows($result) == 0) {
    redirect('../customer/dashboard.php?error=Pesanan tidak ditemukan atau sudah diproses');
}

$pesanan = mysqli_fetch_assoc($result);
$success = '';
$error = '';

// Proses upload bukti pembayaran
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_FILES['bukti_pembayaran']) && $_FILES['bukti_pembayaran']['error'] == 0) {
        $file = $_FILES['bukti_pembayaran'];
        
        // Validasi file
        $allowed_types = ['image/jpeg', 'image/png', 'image/jpg', 'application/pdf'];
        $max_size = 2 * 1024 * 1024; // 2MB
        
        if (!in_array($file['type'], $allowed_types)) {
            $error = "Hanya file JPG, PNG, atau PDF yang diperbolehkan";
        } elseif ($file['size'] > $max_size) {
            $error = "Ukuran file maksimal 2MB";
        } else {
            // Generate nama file unik
            $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
            $filename = 'bukti_' . $pesanan['kode_pesanan'] . '_' . time() . '.' . $ext;
            $upload_path = '../images/payments/' . $filename;
            
            if (move_uploaded_file($file['tmp_name'], $upload_path)) {
                // Update database
                $query_update = "UPDATE pesanan 
                                SET bukti_pembayaran = '$filename', 
                                    status = 'menunggu_konfirmasi',
                                    updated_at = NOW() 
                                WHERE id = $pesanan_id";
                
                if (mysqli_query($conn, $query_update)) {
                    // Insert ke tabel pembayaran
                    $query_payment = "INSERT INTO pembayaran (pesanan_id, metode, jumlah, status, bukti_bayar) 
                                     VALUES ($pesanan_id, '{$pesanan['metode_pembayaran']}', {$pesanan['total_harga']}, 'pending', '$filename')";
                    mysqli_query($conn, $query_payment);
                    
                    $success = "Bukti pembayaran berhasil diupload. Admin akan memverifikasi dalam 1x24 jam.";
                } else {
                    $error = "Gagal menyimpan data: " . mysqli_error($conn);
                }
            } else {
                $error = "Gagal mengupload file";
            }
        }
    } else {
        $error = "Pilih file bukti pembayaran";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Upload Bukti Pembayaran - GadgetStore</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .upload-container {
            max-width: 600px;
            margin: 40px auto;
        }
        
        .upload-area {
            border: 2px dashed var(--primary);
            border-radius: 12px;
            padding: 40px;
            text-align: center;
            margin: 20px 0;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .upload-area:hover {
            background: #f0f9ff;
        }
        
        .upload-area.dragover {
            background: #e0f2fe;
            border-color: var(--secondary);
        }
        
        .upload-icon {
            font-size: 3rem;
            color: var(--primary);
            margin-bottom: 15px;
        }
        
        .preview-image {
            max-width: 300px;
            max-height: 300px;
            margin: 20px auto;
            display: none;
        }
        
        .file-info {
            background: #f8fafc;
            padding: 15px;
            border-radius: 8px;
            margin: 15px 0;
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
        <div class="upload-container">
            <h1 style="color: var(--dark); margin-bottom: 10px;">
                <i class="fas fa-upload"></i> Upload Bukti Pembayaran
            </h1>
            <p style="color: var(--gray); margin-bottom: 30px;">
                Kode Pesanan: <strong><?php echo $pesanan['kode_pesanan']; ?></strong> | 
                Total: <strong><?php echo formatRupiah($pesanan['total_harga']); ?></strong>
            </p>
            
            <?php if ($success): ?>
                <div style="background: #d1fae5; color: #065f46; padding: 20px; border-radius: 10px; margin-bottom: 30px;">
                    <i class="fas fa-check-circle"></i> <?php echo $success; ?>
                    <div style="margin-top: 15px;">
                        <a href="../customer/dashboard.php" class="btn btn-primary">
                            <i class="fas fa-tachometer-alt"></i> Ke Dashboard
                        </a>
                        <a href="../customer/pesanan_detail.php?id=<?php echo $pesanan_id; ?>" class="btn btn-outline">
                            <i class="fas fa-eye"></i> Lihat Pesanan
                        </a>
                    </div>
                </div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div style="background: #fee2e2; color: #991b1b; padding: 15px; border-radius: 8px; margin-bottom: 20px;">
                    <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <?php if (!$success): ?>
            <form method="POST" action="" enctype="multipart/form-data" id="uploadForm">
                <div class="upload-area" id="dropArea">
                    <div class="upload-icon">
                        <i class="fas fa-cloud-upload-alt"></i>
                    </div>
                    <h3>Drop file disini atau klik untuk upload</h3>
                    <p style="color: var(--gray); margin: 10px 0;">
                        Format: JPG, PNG, PDF (Maks. 2MB)
                    </p>
                    <input type="file" name="bukti_pembayaran" id="fileInput" accept="image/*,.pdf" style="display: none;">
                    <button type="button" class="btn btn-outline" onclick="document.getElementById('fileInput').click()">
                        <i class="fas fa-folder-open"></i> Pilih File
                    </button>
                </div>
                
                <div id="previewContainer" style="display: none;">
                    <h3>Preview:</h3>
                    <img id="previewImage" class="preview-image" src="" alt="Preview">
                    <div class="file-info" id="fileInfo"></div>
                </div>
                
                <div style="margin-top: 30px;">
                    <h3 style="margin-bottom: 15px; color: var(--dark);">
                        <i class="fas fa-info-circle"></i> Petunjuk Upload
                    </h3>
                    <ul style="margin: 0; padding-left: 20px; color: var(--gray);">
                        <li>Pastikan bukti pembayaran jelas terbaca</li>
                        <li>File maksimal 2MB</li>
                        <li>Format yang diterima: JPG, PNG, PDF</li>
                        <li>Pastikan nominal transfer sesuai dengan total pesanan</li>
                        <li>Admin akan memverifikasi dalam 1x24 jam</li>
                    </ul>
                </div>
                
                <div style="display: flex; gap: 15px; margin-top: 30px;">
                    <a href="konfirmasi.php?id=<?php echo $pesanan_id; ?>" class="btn btn-outline" style="flex: 1;">
                        <i class="fas fa-arrow-left"></i> Kembali
                    </a>
                    <button type="submit" class="btn btn-primary" style="flex: 2;" id="submitBtn" disabled>
                        <i class="fas fa-paper-plane"></i> Kirim Bukti Pembayaran
                    </button>
                </div>
            </form>
            <?php endif; ?>
            
            <div style="margin-top: 40px; padding: 20px; background: #f8fafc; border-radius: 10px;">
                <h3 style="color: var(--dark); margin-bottom: 10px;">
                    <i class="fas fa-question-circle"></i> Masalah dengan Upload?
                </h3>
                <p style="margin: 0; color: var(--gray);">
                    Kirim bukti pembayaran langsung ke WhatsApp: <strong>0812-3456-7890</strong> dengan menyertakan kode pesanan: <strong><?php echo $pesanan['kode_pesanan']; ?></strong>
                </p>
            </div>
        </div>
    </div>
    
    <footer class="footer">
        <div class="container">
            <p style="text-align: center;">&copy; <?php echo date('Y'); ?> GadgetStore - Upload Bukti Pembayaran</p>
        </div>
    </footer>
    
    <script>
        const dropArea = document.getElementById('dropArea');
        const fileInput = document.getElementById('fileInput');
        const previewImage = document.getElementById('previewImage');
        const previewContainer = document.getElementById('previewContainer');
        const fileInfo = document.getElementById('fileInfo');
        const submitBtn = document.getElementById('submitBtn');
        
        // Drag & drop functionality
        ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
            dropArea.addEventListener(eventName, preventDefaults, false);
        });
        
        function preventDefaults(e) {
            e.preventDefault();
            e.stopPropagation();
        }
        
        ['dragenter', 'dragover'].forEach(eventName => {
            dropArea.addEventListener(eventName, highlight, false);
        });
        
        ['dragleave', 'drop'].forEach(eventName => {
            dropArea.addEventListener(eventName, unhighlight, false);
        });
        
        function highlight() {
            dropArea.classList.add('dragover');
        }
        
        function unhighlight() {
            dropArea.classList.remove('dragover');
        }
        
        dropArea.addEventListener('drop', handleDrop, false);
        
        function handleDrop(e) {
            const dt = e.dataTransfer;
            const files = dt.files;
            fileInput.files = files;
            handleFiles(files);
        }
        
        fileInput.addEventListener('change', function() {
            handleFiles(this.files);
        });
        
        function handleFiles(files) {
            if (files.length > 0) {
                const file = files[0];
                
                // Validasi
                const validTypes = ['image/jpeg', 'image/png', 'image/jpg', 'application/pdf'];
                const maxSize = 2 * 1024 * 1024; // 2MB
                
                if (!validTypes.includes(file.type)) {
                    alert('Hanya file JPG, PNG, atau PDF yang diperbolehkan');
                    return;
                }
                
                if (file.size > maxSize) {
                    alert('Ukuran file maksimal 2MB');
                    return;
                }
                
                // Show file info
                fileInfo.innerHTML = `
                    <strong>Nama File:</strong> ${file.name}<br>
                    <strong>Ukuran:</strong> ${(file.size / 1024).toFixed(2)} KB<br>
                    <strong>Tipe:</strong> ${file.type}
                `;
                
                // Preview image (jika gambar)
                if (file.type.startsWith('image/')) {
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        previewImage.src = e.target.result;
                        previewImage.style.display = 'block';
                    }
                    reader.readAsDataURL(file);
                } else {
                    previewImage.style.display = 'none';
                }
                
                previewContainer.style.display = 'block';
                submitBtn.disabled = false;
            }
        }
        
        // Form validation
        document.getElementById('uploadForm').addEventListener('submit', function(e) {
            if (!fileInput.files.length) {
                e.preventDefault();
                alert('Pilih file bukti pembayaran terlebih dahulu');
                return false;
            }
            
            return confirm('Kirim bukti pembayaran? Pastikan data sudah benar.');
        });
    </script>
</body>
</html>