<?php
require_once 'config.php';

// Cek struktur tabel product_ratings
$result = $conn->query("DESCRIBE product_ratings");
if ($result) {
    echo "<h3>Struktur Tabel product_ratings:</h3>";
    while ($row = $result->fetch_assoc()) {
        echo "Field: " . $row['Field'] . " | Type: " . $row['Type'] . "<br>";
    }
} else {
    echo "Error: Tabel product_ratings mungkin tidak ada<br>";
}

// Cek tabel apa saja yang ada
$result = $conn->query("SHOW TABLES");
echo "<h3>Tabel yang ada di database:</h3>";
while ($row = $result->fetch_array()) {
    echo $row[0] . "<br>";
}
?>