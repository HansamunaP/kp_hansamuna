<?php
// instant_fix.php
include "db.php";

echo "<h3>🛠️ Memperbaiki Masalah Status Orders...</h3>";

// 1. Cek struktur tabel orders
echo "<p>1. Mengecek struktur tabel orders...</p>";
$check = $conn->query("SHOW COLUMNS FROM orders LIKE 'status'");
if ($check->num_rows > 0) {
    $row = $check->fetch_assoc();
    echo "<p>Struktur status: <strong>" . $row['Type'] . "</strong></p>";
}

// 2. Perbaiki kolom status dengan cara yang lebih aman
echo "<p>2. Memperbaiki kolom status...</p>";

// Buat tabel temporary untuk backup
$conn->query("CREATE TABLE IF NOT EXISTS orders_temp LIKE orders");

// Copy data dengan konversi status
$conn->query("INSERT INTO orders_temp SELECT * FROM orders");

// Hapus tabel orders lama
$conn->query("DROP TABLE orders");

// Buat tabel orders baru dengan struktur yang benar
$create_sql = "
CREATE TABLE orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    nama_pemesan VARCHAR(100),
    alamat TEXT,
    metode_pembayaran VARCHAR(50),
    total_harga DECIMAL(10,2) NOT NULL,
    status ENUM('pending', 'processing', 'completed', 'cancelled') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
)";

if ($conn->query($create_sql)) {
    echo "<p style='color: green;'>✅ Tabel orders berhasil dibuat ulang</p>";
    
    // Restore data dengan status yang dikonversi
    $restore_sql = "
    INSERT INTO orders (id, user_id, nama_pemesan, alamat, metode_pembayaran, total_harga, status, created_at)
    SELECT id, user_id, nama_pemesan, alamat, metode_pembayaran, total_harga,
           CASE 
               WHEN status IN ('pending', 'processing', 'completed', 'cancelled') THEN status
               ELSE 'pending'
           END as status,
           created_at
    FROM orders_temp";
    
    if ($conn->query($restore_sql)) {
        echo "<p style='color: green;'>✅ Data berhasil direstore</p>";
        
        // Hapus tabel temporary
        $conn->query("DROP TABLE orders_temp");
        
        echo "<p style='color: green;'>✅ Perbaikan selesai!</p>";
    } else {
        echo "<p style='color: red;'>❌ Gagal restore data: " . $conn->error . "</p>";
    }
} else {
    echo "<p style='color: red;'>❌ Gagal membuat tabel: " . $conn->error . "</p>";
}

echo "<p><a href='admin_payment.php' style='background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>🔧 Test Admin Payment</a></p>";
?>