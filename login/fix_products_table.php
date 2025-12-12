<?php
// fix_products_table.php
include "db.php";

echo "<h3>Memperbaiki Tabel Products...</h3>";

// 1. Cek apakah kolom stock ada
$check = $conn->query("SHOW COLUMNS FROM products LIKE 'stock'");
if ($check->num_rows == 0) {
    echo "<p>Kolom 'stock' tidak ditemukan. Menambahkan...</p>";
    
    // Tambahkan kolom stock
    $sql = "ALTER TABLE products ADD COLUMN stock INT DEFAULT 0 AFTER category";
    if ($conn->query($sql)) {
        echo "<p style='color: green;'>✅ Kolom 'stock' berhasil ditambahkan</p>";
    } else {
        echo "<p style='color: red;'>❌ Gagal menambahkan kolom: " . $conn->error . "</p>";
    }
} else {
    echo "<p style='color: green;'>✅ Kolom 'stock' sudah ada</p>";
}

// 2. Update data yang sudah ada
echo "<p>Memperbarui data yang sudah ada...</p>";
$update = $conn->query("UPDATE products SET stock = 10 WHERE stock IS NULL OR stock = 0");
if ($update) {
    echo "<p style='color: green;'>✅ Data stock berhasil diupdate</p>";
} else {
    echo "<p style='color: red;'>❌ Gagal update data: " . $conn->error . "</p>";
}

echo "<p><a href='check_table.php'>Lihat Struktur Tabel</a> | <a href='admin_penjualan.php'>Kembali ke Admin</a></p>";
?>