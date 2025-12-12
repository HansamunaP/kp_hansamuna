<?php
// fix_orders_complete.php
include "db.php";

echo "<h3>Memperbaiki Tabel Orders Secara Lengkap...</h3>";

// 1. Backup data orders yang ada
echo "<p>1. Membackup data orders...</p>";
$backup = $conn->query("CREATE TABLE orders_backup AS SELECT * FROM orders");
if ($backup) {
    echo "<p style='color: green;'>✅ Backup berhasil dibuat (orders_backup)</p>";
} else {
    echo "<p style='color: red;'>❌ Gagal backup: " . $conn->error . "</p>";
}

// 2. Hapus dan buat ulang tabel orders dengan struktur yang benar
echo "<p>2. Memperbaiki struktur tabel orders...</p>";

// Drop foreign key constraints terlebih dahulu
$conn->query("ALTER TABLE order_details DROP FOREIGN KEY order_details_ibfk_1");

// Hapus tabel orders lama
$conn->query("DROP TABLE IF EXISTS orders");

// Buat tabel orders baru dengan struktur yang benar
$create_table = "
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

if ($conn->query($create_table)) {
    echo "<p style='color: green;'>✅ Tabel orders berhasil dibuat ulang</p>";
    
    // 3. Restore data dari backup
    echo "<p>3. Merestore data...</p>";
    $restore = $conn->query("
        INSERT INTO orders (id, user_id, nama_pemesan, alamat, metode_pembayaran, total_harga, status, created_at)
        SELECT id, user_id, nama_pemesan, alamat, metode_pembayaran, total_harga, 
               CASE 
                   WHEN status IN ('pending', 'processing', 'completed', 'cancelled') THEN status
                   ELSE 'pending'
               END as status,
               created_at
        FROM orders_backup
    ");
    
    if ($restore) {
        echo "<p style='color: green;'>✅ Data berhasil direstore</p>";
    } else {
        echo "<p style='color: red;'>❌ Gagal restore data: " . $conn->error . "</p>";
    }
    
    // 4. Restore foreign key
    echo "<p>4. Memperbaiki foreign key...</p>";
    $fk_restore = $conn->query("
        ALTER TABLE order_details 
        ADD FOREIGN KEY (order_id) REFERENCES orders(id)
    ");
    if ($fk_restore) {
        echo "<p style='color: green;'>✅ Foreign key berhasil diperbaiki</p>";
    } else {
        echo "<p style='color: red;'>❌ Gagal memperbaiki foreign key: " . $conn->error . "</p>";
    }
    
} else {
    echo "<p style='color: red;'>❌ Gagal membuat tabel: " . $conn->error . "</p>";
}

echo "<p><a href='debug_status.php'>Cek Status</a> | <a href='admin_payment.php'>Kembali ke Admin Payment</a></p>";
?>