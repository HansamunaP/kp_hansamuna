<?php
session_start();
if (!isset($_SESSION['user']) || $_SESSION['role'] !== 'penjualan') {
    header("Location: index.php");
    exit;
}

include "db.php";

// Inisialisasi variabel
$success = '';
$error = '';

// Cek apakah kolom stock ada
$check_stock = $conn->query("SHOW COLUMNS FROM products LIKE 'stock'");
$has_stock_column = ($check_stock->num_rows > 0);

// Handle form tambah produk
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_product'])) {
    $name = trim($_POST['product_name']);
    $description = trim($_POST['product_desc']);
    $price = floatval($_POST['product_price']);
    $category = trim($_POST['product_category']);
    $stock = intval($_POST['product_stock']);
    
    // Validasi
    if (empty($name) || empty($description) || $price <= 0 || empty($category)) {
        $error = "Semua field harus diisi dengan benar!";
    } else {
        $imagePath = 'default.jpg';
        
        // Handle upload gambar
        if (isset($_FILES['product_image']) && $_FILES['product_image']['error'] === 0) {
            $uploadDir = 'uploads/';
            if (!file_exists($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }
            
            $fileName = time() . '_' . basename($_FILES['product_image']['name']);
            $targetPath = $uploadDir . $fileName;
            
            if (move_uploaded_file($_FILES['product_image']['tmp_name'], $targetPath)) {
                $imagePath = $targetPath;
            }
        }
        
        // INSERT produk - sesuaikan dengan kolom yang ada
        if ($has_stock_column) {
            $sql = "INSERT INTO products (name, description, price, category, image, stock) VALUES (?, ?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ssdssi", $name, $description, $price, $category, $imagePath, $stock);
        } else {
            $sql = "INSERT INTO products (name, description, price, category, image) VALUES (?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ssdss", $name, $description, $price, $category, $imagePath);
        }
        
        if ($stmt->execute()) {
            $success = "Produk berhasil ditambahkan!";
        } else {
            $error = "Error: " . $conn->error;
        }
        $stmt->close();
    }
}

// Handle hapus produk
if (isset($_GET['delete_product'])) {
    $productId = intval($_GET['delete_product']);
    
    $sql = "DELETE FROM products WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $productId);
    
    if ($stmt->execute()) {
        $success = "Produk berhasil dihapus!";
    } else {
        $error = "Error: " . $conn->error;
    }
    $stmt->close();
}

// Ambil data produk
$products = [];
$productQuery = $conn->query("SELECT * FROM products ORDER BY created_at DESC");
if ($productQuery) {
    $products = $productQuery->fetch_all(MYSQLI_ASSOC);
}

// Hitung statistik
$totalProducts = count($products);
$totalValue = 0;
$lowStockProducts = 0;

foreach ($products as $product) {
    if (isset($product['price'])) {
        $stockQty = $has_stock_column ? ($product['stock'] ?? 0) : 0;
        $totalValue += $product['price'] * $stockQty;
        if ($stockQty <= 5) {
            $lowStockProducts++;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Penjualan - Dashboard</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="penjualan.css">
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <div>
                <h1><i class="fas fa-store"></i> Admin Penjualan</h1>
                <p>Halo, <?php echo htmlspecialchars($_SESSION['user']); ?> - Selamat datang di dashboard Anda</p>
            </div>
            <a href="logout.php" class="btn btn-danger">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </div>

        <?php if (!$has_stock_column): ?>
            <div class="warning-box">
                <i class="fas fa-exclamation-triangle"></i>
                <div>
                    <strong>Perhatian:</strong> Kolom 'stock' tidak ditemukan di database. 
                    <a href="fix_products_table.php" style="color: #856404; text-decoration: underline;">
                        Klik di sini untuk memperbaiki
                    </a>
                </div>
            </div>
        <?php endif; ?>

        <!-- Notifikasi -->
        <?php if (!empty($success)): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> <?php echo $success; ?>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($error)): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <!-- Statistik -->
        <div class="card">
            <h2><i class="fas fa-chart-bar"></i> Statistik Inventori</h2>
            <div class="stats-grid">
                <div class="stat-card">
                    <h3><?php echo $totalProducts; ?></h3>
                    <p>Total Produk</p>
                </div>
                <div class="stat-card">
                    <h3>Rp <?php echo number_format($totalValue, 0, ',', '.'); ?></h3>
                    <p>Nilai Inventori</p>
                </div>
                <div class="stat-card">
                    <h3><?php echo $lowStockProducts; ?></h3>
                    <p>Stok Rendah</p>
                </div>
            </div>
            <?php if (!$has_stock_column): ?>
                <p style="color: var(--danger); margin-top: 15px;">
                    <i class="fas fa-exclamation-circle"></i> 
                    Statistik stok tidak akurat karena kolom stock tidak tersedia
                </p>
            <?php endif; ?>
        </div>

        <!-- Form Tambah Produk -->
        <div class="card">
            <h2><i class="fas fa-plus-circle"></i> Tambah Produk Baru</h2>
            <form method="POST" enctype="multipart/form-data">
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px;">
                    <div class="form-group">
                        <label>Nama Produk *</label>
                        <input type="text" class="form-control" name="product_name" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Kategori *</label>
                        <select class="form-control" name="product_category" required>
                            <option value="">Pilih Kategori</option>
                            <option value="Jus Buah">Jus Buah</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Harga (Rp) *</label>
                        <input type="number" class="form-control" name="product_price" min="1000" required>
                    </div>
                    
                    <?php if ($has_stock_column): ?>
                    <div class="form-group">
                        <label>Stok *</label>
                        <input type="number" class="form-control" name="product_stock" min="0" value="10" required>
                    </div>
                    <?php else: ?>
                    <div class="form-group">
                        <label>Stok</label>
                        <input type="number" class="form-control" name="product_stock" min="0" value="10" disabled>
                        <small style="color: var(--danger);">Kolom stock tidak tersedia di database</small>
                    </div>
                    <?php endif; ?>
                </div>
                
                <div class="form-group">
                    <label>Deskripsi *</label>
                    <textarea class="form-control" name="product_desc" rows="3" required></textarea>
                </div>
                
                <div class="form-group">
                    <label>Gambar Produk</label>
                    <input type="file" class="form-control" name="product_image" accept="image/*">
                </div>
                
                <button type="submit" name="add_product" class="btn btn-success">
                    <i class="fas fa-plus"></i> Tambah Produk
                </button>
            </form>
        </div>

        <!-- Daftar Produk -->
        <div class="card">
            <h2><i class="fas fa-list"></i> Daftar Produk</h2>
            
            <?php if (count($products) > 0): ?>
            <table class="table">
                <thead>
                    <tr>
                        <th>Nama</th>
                        <th>Kategori</th>
                        <th>Harga</th>
                        <?php if ($has_stock_column): ?>
                        <th>Stok</th>
                        <?php endif; ?>
                        <th>Deskripsi</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($products as $product): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($product['name']); ?></td>
                        <td><span style="background: rgba(67, 97, 238, 0.1); color: var(--primary); padding: 5px 10px; border-radius: 20px; font-size: 0.85rem;"><?php echo htmlspecialchars($product['category']); ?></span></td>
                        <td><strong>Rp <?php echo number_format($product['price'], 0, ',', '.'); ?></strong></td>
                        <?php if ($has_stock_column): ?>
                        <td>
                            <span style="background: <?php echo $product['stock'] <= 5 ? 'rgba(247, 37, 133, 0.1)' : 'rgba(76, 201, 240, 0.1)'; ?>; 
                                  color: <?php echo $product['stock'] <= 5 ? 'var(--danger)' : 'var(--success)'; ?>; 
                                  padding: 5px 10px; border-radius: 20px; font-size: 0.85rem;">
                                <?php echo $product['stock']; ?>
                            </span>
                        </td>
                        <?php endif; ?>
                        <td><?php echo htmlspecialchars(substr($product['description'], 0, 50)) . '...'; ?></td>
                        <td>
                            <a href="admin_penjualan.php?delete_product=<?php echo $product['id']; ?>" 
                               class="btn btn-danger"
                               onclick="return confirm('Yakin ingin menghapus produk <?php echo addslashes($product['name']); ?>?')">
                                <i class="fas fa-trash"></i> Hapus
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php else: ?>
                <div style="text-align: center; padding: 40px; color: var(--gray);">
                    <i class="fas fa-box-open" style="font-size: 3rem; margin-bottom: 15px; opacity: 0.5;"></i>
                    <p>Belum ada produk. Mulai dengan menambahkan produk pertama Anda!</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>