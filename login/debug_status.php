<?php
// debug_status.php
include "db.php";

echo "<h3>Debug Status Values</h3>";

// Cek struktur kolom status
$result = $conn->query("SHOW COLUMNS FROM orders LIKE 'status'");
if ($result->num_rows > 0) {
    $row = $result->fetch_assoc();
    echo "<p><strong>Struktur kolom status:</strong> " . $row['Type'] . "</p>";
    
    // Extract ENUM values
    preg_match("/^enum\(\'(.*)\'\)$/", $row['Type'], $matches);
    $enum_values = explode("','", $matches[1]);
    echo "<p><strong>Nilai ENUM yang diizinkan:</strong> " . implode(", ", $enum_values) . "</p>";
}

// Cek data status yang ada
echo "<h3>Data Status yang Ada:</h3>";
$status_data = $conn->query("SELECT status, COUNT(*) as count FROM orders GROUP BY status");
echo "<table border='1' cellpadding='5'>";
echo "<tr><th>Status</th><th>Jumlah</th></tr>";
while ($row = $status_data->fetch_assoc()) {
    echo "<tr><td>" . $row['status'] . "</td><td>" . $row['count'] . "</td></tr>";
}
echo "</table>";

echo "<p><a href='admin_payment.php'>Kembali ke Admin Payment</a></p>";
?>