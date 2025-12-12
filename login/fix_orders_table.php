<?php
// fix_orders_table.php
include "db.php";

echo "<h3>Memperbaiki Tabel Orders...</h3>";

// 1. Cek struktur kolom status
$check_status = $conn->query("SHOW COLUMNS FROM orders LIKE 'status'");
if ($check_status->num_rows > 0) {
    $status_info = $check_status->fetch_assoc();
    echo "<p>Struktur kolom status: " . $status_info['Type'] . "</p>";
    
    // Perbaiki jika perlu
    $fix_sql = "ALTER TABLE orders MODIFY status ENUM('pending', 'processing', 'completed', 'cancelled') DEFAULT 'pending'";
    if ($conn->query($fix_sql)) {
        echo "<p style='color: green;'>✅ Kolom status berhasil diperbaiki</p>";
    } else {
        echo "<p style='color: red;'>❌ Gagal memperbaiki kolom status: " . $conn->error . "</p>";
    }
}

echo "<p><a href='check_orders_table.php'>Lihat Struktur Tabel</a> | <a href='admin_payment.php'>Kembali ke Admin Payment</a></p>";
?>