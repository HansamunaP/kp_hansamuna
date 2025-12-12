<?php
// update_rating_system.php
include "db.php";

echo "<h3>Memperbarui Sistem Rating & Komentar...</h3>";

// Periksa struktur tabel product_ratings
$checkTable = $conn->query("DESCRIBE product_ratings");
$columns = [];
while ($row = $checkTable->fetch_assoc()) {
    $columns[$row['Field']] = true;
}

// Tambahkan kolom status jika belum ada
if (!isset($columns['status'])) {
    $sql = "ALTER TABLE product_ratings ADD COLUMN status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending'";
    if ($conn->query($sql)) {
        echo "<p style='color: green;'>✅ Kolom status berhasil ditambahkan</p>";
    } else {
        echo "<p style='color: red;'>❌ Gagal menambah kolom status: " . $conn->error . "</p>";
    }
}

// Tambahkan kolom review_images jika belum ada
if (!isset($columns['review_images'])) {
    $sql = "ALTER TABLE product_ratings ADD COLUMN review_images TEXT";
    if ($conn->query($sql)) {
        echo "<p style='color: green;'>✅ Kolom review_images berhasil ditambahkan</p>";
    } else {
        echo "<p style='color: red;'>❌ Gagal menambah kolom review_images: " . $conn->error . "</p>";
    }
}

// Update semua review yang sudah ada menjadi approved
$conn->query("UPDATE product_ratings SET status = 'approved' WHERE status IS NULL OR status = ''");

echo "<p style='color: green;'>✅ Sistem rating & komentar siap digunakan!</p>";
echo "<p><a href='product_reviews.php?product_id=1'>Test Halaman Review</a></p>";
?>