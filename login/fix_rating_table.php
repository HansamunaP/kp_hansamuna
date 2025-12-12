<?php
include "db.php";

echo "<h3>Memperbaiki Tabel Product Ratings...</h3>";

// Periksa struktur tabel product_ratings
$check_table = $conn->query("SHOW TABLES LIKE 'product_ratings'");
if ($check_table->num_rows == 0) {
    // Buat tabel product_ratings jika belum ada
    $create_table = "
    CREATE TABLE product_ratings (
        id INT AUTO_INCREMENT PRIMARY KEY,
        product_id INT,
        user_id INT,
        rating INT,
        review TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (product_id) REFERENCES products(id),
        FOREIGN KEY (user_id) REFERENCES users(id),
        UNIQUE KEY unique_rating (user_id, product_id)
    )";
    
    if ($conn->query($create_table)) {
        echo "<p style='color: green;'>✅ Tabel product_ratings berhasil dibuat</p>";
    } else {
        echo "<p style='color: red;'>❌ Gagal membuat tabel: " . $conn->error . "</p>";
    }
} else {
    echo "<p style='color: green;'>✅ Tabel product_ratings sudah ada</p>";
    
    // Periksa kolom review
    $check_review = $conn->query("SHOW COLUMNS FROM product_ratings LIKE 'review'");
    if ($check_review->num_rows == 0) {
        // Tambahkan kolom review
        $add_review = "ALTER TABLE product_ratings ADD COLUMN review TEXT AFTER rating";
        if ($conn->query($add_review)) {
            echo "<p style='color: green;'>✅ Kolom review berhasil ditambahkan</p>";
        } else {
            echo "<p style='color: red;'>❌ Gagal menambahkan kolom review: " . $conn->error . "</p>";
        }
    } else {
        echo "<p style='color: green;'>✅ Kolom review sudah ada</p>";
    }
}

echo "<p><a href='product_reviews.php'>Coba Halaman Rating</a></p>";
?>