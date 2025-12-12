<?php
include "db.php";

echo "<h3>Memperbarui Database untuk Sistem Rating...</h3>";

// Pastikan tabel product_ratings ada dengan struktur yang benar
$sql = "
CREATE TABLE IF NOT EXISTS product_ratings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT,
    user_id INT,
    rating INT CHECK (rating >= 1 AND rating <= 5),
    review TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id),
    FOREIGN KEY (user_id) REFERENCES users(id),
    UNIQUE KEY unique_rating (user_id, product_id)
)";

if ($conn->query($sql)) {
    echo "<p style='color: green;'>✅ Tabel product_ratings siap</p>";
} else {
    echo "<p style='color: red;'>❌ Gagal membuat tabel: " . $conn->error . "</p>";
}

echo "<p style='color: green;'>✅ Sistem rating siap digunakan!</p>";
echo "<p><a href='product_reviews.php'>Pergi ke Halaman Rating</a></p>";
?>