<?php
include "db.php";

echo "<h3>Memperbaiki Kolom Database...</h3>";

// Periksa dan perbaiki kolom metode_pembayaran
$check = $conn->query("SHOW COLUMNS FROM orders LIKE 'metode_pembayaran'");
if ($check->num_rows == 0) {
    // Tambahkan kolom metode_pembayaran jika tidak ada
    $sql = "ALTER TABLE orders ADD COLUMN metode_pembayaran VARCHAR(50) DEFAULT 'Cash' AFTER alamat";
    if ($conn->query($sql)) {
        echo "<p style='color: green;'>✅ Kolom 'metode_pembayaran' berhasil ditambahkan</p>";
    } else {
        echo "<p style='color: red;'>❌ Gagal menambahkan kolom metode_pembayaran: " . $conn->error . "</p>";
    }
} else {
    echo "<p style='color: green;'>✅ Kolom 'metode_pembayaran' sudah ada</p>";
}

// Update status values jika perlu
$sql = "ALTER TABLE orders MODIFY status ENUM('pending', 'processing', 'ready', 'completed', 'cancelled') DEFAULT 'pending'";
if ($conn->query($sql)) {
    echo "<p style='color: green;'>✅ Status values berhasil diperbarui</p>";
} else {
    echo "<p style='color: orange;'>⚠️ Gagal update status values: " . $conn->error . "</p>";
}

echo "<p><a href='dashboard.php'>Kembali ke Dashboard</a></p>";
?>