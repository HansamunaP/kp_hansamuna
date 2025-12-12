<?php
include "db.php";

$admin_accounts = [
    [
        'name' => 'Super Admin',
        'email' => 'superadmin@jus.com',
        'password' => 'password',
        'role' => 'admin'
    ],
    [
        'name' => 'Admin Penjualan', 
        'email' => 'penjualan@jus.com',
        'password' => 'password',
        'role' => 'penjualan'
    ],
    [
        'name' => 'Admin Stok',
        'email' => 'stok@jus.com', 
        'password' => 'password',
        'role' => 'stok'
    ],
    [
        'name' => 'Admin Payment',
        'email' => 'payment@jus.com',
        'password' => 'password', 
        'role' => 'payment'
    ]
];

foreach ($admin_accounts as $account) {
    // Cek apakah email sudah ada
    $check = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $check->bind_param("s", $account['email']);
    $check->execute();
    $result = $check->get_result();
    
    if ($result->num_rows == 0) {
        // Hash password
        $hashed_password = password_hash($account['password'], PASSWORD_DEFAULT);
        
        // Insert akun admin
        $stmt = $conn->prepare("INSERT INTO users (name, email, password, role, created_at) VALUES (?, ?, ?, ?, NOW())");
        $stmt->bind_param("ssss", $account['name'], $account['email'], $hashed_password, $account['role']);
        
        if ($stmt->execute()) {
            echo "✅ Akun {$account['name']} berhasil dibuat!<br>";
            echo "&nbsp;&nbsp;&nbsp;&nbsp;Email: {$account['email']}<br>";
            echo "&nbsp;&nbsp;&nbsp;&nbsp;Password: {$account['password']}<br>";
            echo "&nbsp;&nbsp;&nbsp;&nbsp;Role: {$account['role']}<br><br>";
        } else {
            echo "❌ Gagal membuat akun {$account['name']}: " . $conn->error . "<br>";
        }
        
        $stmt->close();
    } else {
        echo "⚠️ Akun {$account['name']} sudah ada!<br><br>";
    }
    
    $check->close();
}

echo "<hr><h3>Login Info:</h3>";
echo "<p><strong>Super Admin:</strong> superadmin@jus.com / password</p>";
echo "<p><strong>Admin Penjualan:</strong> penjualan@jus.com / password</p>"; 
echo "<p><strong>Admin Stok:</strong> stok@jus.com / password</p>";
echo "<p><strong>Admin Payment:</strong> payment@jus.com / password</p>";

echo "<p><a href='index.php'>Kembali ke Login</a></p>";
?>