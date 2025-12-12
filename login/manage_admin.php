<?php
session_start();
if (!isset($_SESSION['user']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../index.php");
    exit;
}

include "db.php";

// Handle tambah admin
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_admin'])) {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $role = $_POST['role'];
    
    if (!empty($name) && !empty($email) && !empty($password)) {
        $hashed = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("INSERT INTO users (name, email, password, role, created_at) VALUES (?, ?, ?, ?, NOW())");
        $stmt->bind_param("ssss", $name, $email, $hashed, $role);
        
        if ($stmt->execute()) {
            $success = "Akun admin berhasil dibuat!";
        } else {
            $error = "Gagal membuat akun: " . $conn->error;
        }
    }
}

// Ambil semua admin
$adminsQuery = $conn->query("SELECT * FROM users WHERE role != 'user' ORDER BY created_at DESC");
$admins = $adminsQuery->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .container { max-width: 1200px; margin: 0 auto; padding: 20px; }
        .card { background: white; padding: 25px; border-radius: 10px; margin-bottom: 25px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); }
        .form-group { margin-bottom: 15px; }
        .form-control { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px; }
        .btn { padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer; }
        .btn-primary { background: #4361ee; color: white; }
        .table { width: 100%; border-collapse: collapse; }
        .table th, .table td { padding: 12px; text-align: left; border-bottom: 1px solid #ddd; }
    </style>
</head>
<body>
    <div class="container">
        <div class="card">
            <h2><i class="fas fa-user-plus"></i> Tambah Akun Admin</h2>
            <?php if (isset($success)) echo "<div style='color: green; margin: 10px 0;'>$success</div>"; ?>
            <?php if (isset($error)) echo "<div style='color: red; margin: 10px 0;'>$error</div>"; ?>
            
            <form method="POST">
                <div class="form-group">
                    <label>Nama</label>
                    <input type="text" name="name" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Role</label>
                    <select name="role" class="form-control" required>
                        <option value="admin">Super Admin</option>
                        <option value="penjualan">Admin Penjualan</option>
                        <option value="stok">Admin Stok</option>
                        <option value="payment">Admin Payment</option>
                    </select>
                </div>
                <button type="submit" name="add_admin" class="btn btn-primary">Buat Akun Admin</button>
            </form>
        </div>

        <div class="card">
            <h2><i class="fas fa-users-cog"></i> Daftar Akun Admin</h2>
            <table class="table">
                <thead>
                    <tr>
                        <th>Nama</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Tanggal Dibuat</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($admins as $admin): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($admin['name']); ?></td>
                        <td><?php echo htmlspecialchars($admin['email']); ?></td>
                        <td>
                            <?php 
                            $roleNames = [
                                'admin' => 'Super Admin',
                                'penjualan' => 'Admin Penjualan', 
                                'stok' => 'Admin Stok',
                                'payment' => 'Admin Payment'
                            ];
                            echo $roleNames[$admin['role']] ?? $admin['role'];
                            ?>
                        </td>
                        <td><?php echo date('d/m/Y H:i', strtotime($admin['created_at'])); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <a href="admin.php" class="btn btn-primary">Kembali ke Dashboard</a>
    </div>
</body>
</html>