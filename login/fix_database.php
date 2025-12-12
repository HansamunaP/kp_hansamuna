<?php
// fix_database.php
include "db.php";

echo "<h3>Memperbaiki Struktur Database...</h3>";

// Cek apakah kolom stock sudah ada
$check = $conn->query("SHOW COLUMNS FROM products LIKE 'stock'");
if ($check->num_rows == 0) {
    // Tambahkan kolom stock
    $alter = $conn->query("ALTER TABLE products ADD COLUMN stock INT DEFAULT 0 AFTER category");
    if ($alter) {
        echo "<p style='color: green;'>✅ Kolom 'stock' berhasil ditambahkan ke tabel products</p>";
        
        // Update semua produk yang sudah ada dengan stock default
        $conn->query("UPDATE products SET stock = 10 WHERE stock IS NULL OR stock = 0");
        echo "<p style='color: green;'>✅ Stock default berhasil di-set untuk produk yang sudah ada</p>";
    } else {
        echo "<p style='color: red;'>❌ Gagal menambahkan kolom stock: " . $conn->error . "</p>";
    }
} else {
    echo "<p style='color: orange;'>⚠️ Kolom 'stock' sudah ada di tabel products</p>";
}

// Cek struktur tabel
echo "<h3>Struktur Tabel Products:</h3>";
$structure = $conn->query("DESCRIBE products");
echo "<table border='1' cellpadding='5'>";
echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
while ($row = $structure->fetch_assoc()) {
    echo "<tr>";
    echo "<td>" . $row['Field'] . "</td>";
    echo "<td>" . $row['Type'] . "</td>";
    echo "<td>" . $row['Null'] . "</td>";
    echo "<td>" . $row['Key'] . "</td>";
    echo "<td>" . $row['Default'] . "</td>";
    echo "<td>" . $row['Extra'] . "</td>";
    echo "</tr>";
}
echo "</table>";

echo "<p><a href='admin_penjualan.php'>Kembali ke Admin Penjualan</a></p>";
?>