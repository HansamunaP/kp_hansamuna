<?php
include "db.php";

echo "<h3>Memperbaiki Sistem Tracking...</h3>";

// Pastikan kolom status memiliki nilai yang benar
$sql = "ALTER TABLE orders MODIFY status ENUM('pending', 'processing', 'ready', 'completed', 'cancelled') DEFAULT 'pending'";

if ($conn->query($sql)) {
    echo "<p style='color: green;'>✅ Status values berhasil diperbarui</p>";
} else {
    echo "<p style='color: orange;'>⚠️ Gagal update status: " . $conn->error . "</p>";
}

// Update beberapa pesanan contoh untuk testing
$conn->query("UPDATE orders SET status = 'processing' WHERE status = 'paid'");
$conn->query("UPDATE orders SET status = 'pending' WHERE status IS NULL");

echo "<p style='color: green;'>✅ Sistem tracking siap digunakan!</p>";
echo "<p><a href='order_tracking.php'>Coba Lacak Pesanan</a></p>";
?>