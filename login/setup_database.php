<?php
// File ini untuk setup database pertama kali
include "db.php";

echo "<h2>✅ Database Setup Complete!</h2>";
echo "<h3>Akun Admin yang Telah Dibuat:</h3>";

$admins = $conn->query("SELECT * FROM users WHERE role != 'user'");
while ($admin = $admins->fetch_assoc()) {
    echo "<div style='background: #f8f9fa; padding: 15px; margin: 10px 0; border-radius: 8px;'>";
    echo "<strong>Name:</strong> " . $admin['name'] . "<br>";
    echo "<strong>Email:</strong> " . $admin['email'] . "<br>";
    echo "<strong>Password:</strong> password<br>";
    echo "<strong>Role:</strong> " . $admin['role'] . "<br>";
    echo "</div>";
}

echo "<p><a href='index.php' style='display: inline-block; padding: 10px 20px; background: #4361ee; color: white; text-decoration: none; border-radius: 5px;'>Go to Login</a></p>";
?>