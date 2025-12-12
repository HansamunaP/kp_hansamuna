<?php
session_start();
if (!isset($_SESSION['user']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit;
}

include "db.php";

// Handle pembuatan akun admin
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_admin'])) {
    $name = $conn->real_escape_string(trim($_POST['name']));
    $email = $conn->real_escape_string(trim($_POST['email']));
    $password = $_POST['password'];
    $role = $conn->real_escape_string($_POST['role']);
    
    // Validasi role
    $allowed_roles = ['admin', 'penjualan', 'stok', 'payment'];
    if (!in_array($role, $allowed_roles)) {
        $error = "Role tidak valid!";
    } elseif (!empty($name) && !empty($email) && !empty($password)) {
        // Cek email sudah ada
        $check = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $check->bind_param("s", $email);
        $check->execute();
        $result = $check->get_result();
        
        if ($result->num_rows > 0) {
            $error = "Email sudah terdaftar!";
        } else {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            // Gunakan prepared statement untuk menghindari SQL injection
            $stmt = $conn->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("ssss", $name, $email, $hashed_password, $role);
            
            if ($stmt->execute()) {
                $success = "Akun admin berhasil dibuat!";
            } else {
                $error = "Gagal membuat akun: " . $conn->error;
            }
            $stmt->close();
        }
        $check->close();
    } else {
        $error = "Semua field harus diisi!";
    }
}

// Ambil data untuk statistik
$totalUsers = $conn->query("SELECT COUNT(*) as total FROM users WHERE role = 'user'")->fetch_assoc()['total'];
$totalAdmins = $conn->query("SELECT COUNT(*) as total FROM users WHERE role != 'user'")->fetch_assoc()['total'];
$totalProducts = $conn->query("SELECT COUNT(*) as total FROM products")->fetch_assoc()['total'];
$totalOrders = $conn->query("SELECT COUNT(*) as total FROM orders")->fetch_assoc()['total'];
$totalRevenue = $conn->query("SELECT SUM(total_harga) as total FROM orders WHERE status = 'completed'")->fetch_assoc()['total'] ?? 0;

// Data untuk grafik pertumbuhan user (7 hari terakhir)
$userGrowth = $conn->query("
    SELECT DATE(created_at) as date, COUNT(*) as count 
    FROM users 
    WHERE role = 'user' 
    AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
    GROUP BY DATE(created_at) 
    ORDER BY date
")->fetch_all(MYSQLI_ASSOC);

// Data untuk grafik rating (7 hari terakhir)
$ratingTrend = $conn->query("
    SELECT DATE(created_at) as date, AVG(rating) as avg_rating 
    FROM product_ratings 
    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
    GROUP BY DATE(created_at) 
    ORDER BY date
")->fetch_all(MYSQLI_ASSOC);

// Data untuk grafik penjualan (7 hari terakhir)
$salesTrend = $conn->query("
    SELECT DATE(created_at) as date, COUNT(*) as order_count, SUM(total_harga) as revenue
    FROM orders 
    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
    GROUP BY DATE(created_at) 
    ORDER BY date
")->fetch_all(MYSQLI_ASSOC);

// Ambil semua user
$users = $conn->query("SELECT * FROM users ORDER BY created_at DESC")->fetch_all(MYSQLI_ASSOC);

// Ambil semua admin (non-user)
$admins = $conn->query("SELECT * FROM users WHERE role != 'user' ORDER BY created_at DESC")->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Super Admin Dashboard</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root {
            --primary: #4361ee;
            --secondary: #3f37c9;
            --success: #4cc9f0;
            --danger: #f72585;
            --warning: #f8961e;
            --info: #4895ef;
            --dark: #2d3748;
            --light: #f8f9fa;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
        }

        .header {
            background: white;
            padding: 25px;
            border-radius: 15px;
            margin-bottom: 25px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .header h1 {
            color: var(--dark);
            font-size: 2.2rem;
        }

        .header h1 i {
            color: var(--primary);
            margin-right: 10px;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .avatar {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            font-size: 18px;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
            text-align: center;
            transition: transform 0.3s ease;
            border-left: 5px solid var(--primary);
        }

        .stat-card:hover {
            transform: translateY(-5px);
        }

        .stat-card i {
            font-size: 2.5rem;
            margin-bottom: 15px;
            color: var(--primary);
        }

        .stat-card h3 {
            font-size: 2.2rem;
            margin-bottom: 8px;
            color: var(--dark);
            font-weight: 700;
        }

        .stat-card p {
            color: #666;
            font-size: 1rem;
        }

        .charts-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 25px;
            margin-bottom: 30px;
        }

        .chart-container {
            background: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
        }

        .chart-container h3 {
            margin-bottom: 20px;
            color: var(--dark);
            font-size: 1.3rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .tabs {
            display: flex;
            background: white;
            border-radius: 15px 15px 0 0;
            overflow: hidden;
            margin-bottom: 0;
        }

        .tab {
            padding: 18px 30px;
            cursor: pointer;
            background: #f8f9fa;
            border: none;
            font-size: 1rem;
            font-weight: 600;
            color: #666;
            transition: all 0.3s ease;
            flex: 1;
            text-align: center;
        }

        .tab:hover {
            background: #e9ecef;
        }

        .tab.active {
            background: white;
            color: var(--primary);
            border-bottom: 3px solid var(--primary);
        }

        .tab-content {
            display: none;
            background: white;
            padding: 30px;
            border-radius: 0 0 15px 15px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
        }

        .tab-content.active {
            display: block;
        }

        .table-container {
            overflow-x: auto;
        }

        .table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        .table th {
            background: #f8f9fa;
            padding: 15px;
            text-align: left;
            font-weight: 600;
            color: var(--dark);
            border-bottom: 2px solid #e9ecef;
        }

        .table td {
            padding: 15px;
            border-bottom: 1px solid #e9ecef;
        }

        .table tr:hover {
            background: #f8f9fa;
        }

        .role-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
        }

        .role-admin { background: #e3f2fd; color: #1976d2; }
        .role-penjualan { background: #f3e5f5; color: #7b1fa2; }
        .role-stok { background: #e8f5e8; color: #388e3c; }
        .role-payment { background: #fff3e0; color: #f57c00; }
        .role-user { background: #f5f5f5; color: #666; }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--dark);
        }

        .form-control {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e9ecef;
            border-radius: 8px;
            font-size: 1rem;
            transition: border-color 0.3s ease;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--primary);
        }

        .btn {
            padding: 12px 25px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 1rem;
            font-weight: 600;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-primary {
            background: var(--primary);
            color: white;
        }

        .btn-success {
            background: var(--success);
            color: white;
        }

        .btn-danger {
            background: var(--danger);
            color: white;
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }

        .alert {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .admin-actions {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
            margin-top: 30px;
        }

        .action-card {
            background: #f8f9fa;
            padding: 25px;
            border-radius: 12px;
            border-left: 4px solid var(--primary);
        }

        @media (max-width: 768px) {
            .charts-grid {
                grid-template-columns: 1fr;
            }
            
            .admin-actions {
                grid-template-columns: 1fr;
            }
            
            .tabs {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <h1><i class="fas fa-crown"></i> Super Admin Dashboard</h1>
            <div class="user-info">
                <span style="font-weight: 600; color: var(--dark);"><?php echo $_SESSION['user']; ?></span>
                <div class="avatar"><?php echo strtoupper(substr($_SESSION['user'], 0, 1)); ?></div>
                <a href="logout.php" class="btn btn-danger">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </div>

        <!-- Statistik -->
        <div class="stats-grid">
            <div class="stat-card">
                <i class="fas fa-users"></i>
                <h3><?php echo $totalUsers; ?></h3>
                <p>Total Pengguna</p>
            </div>
            <div class="stat-card">
                <i class="fas fa-user-cog"></i>
                <h3><?php echo $totalAdmins; ?></h3>
                <p>Total Admin</p>
            </div>
            <div class="stat-card">
                <i class="fas fa-box"></i>
                <h3><?php echo $totalProducts; ?></h3>
                <p>Total Produk</p>
            </div>
            <div class="stat-card">
                <i class="fas fa-shopping-cart"></i>
                <h3><?php echo $totalOrders; ?></h3>
                <p>Total Pesanan</p>
            </div>
            <div class="stat-card">
                <i class="fas fa-money-bill-wave"></i>
                <h3>Rp <?php echo number_format($totalRevenue, 0, ',', '.'); ?></h3>
                <p>Total Pendapatan</p>
            </div>
        </div>

        <!-- Charts -->
        <div class="charts-grid">
            <div class="chart-container">
                <h3><i class="fas fa-chart-line"></i> Pertumbuhan Pengguna (7 Hari)</h3>
                <canvas id="userGrowthChart" height="250"></canvas>
            </div>
            <div class="chart-container">
                <h3><i class="fas fa-star"></i> Trend Rating Produk (7 Hari)</h3>
                <canvas id="ratingTrendChart" height="250"></canvas>
            </div>
            <div class="chart-container">
                <h3><i class="fas fa-shopping-bag"></i> Trend Penjualan (7 Hari)</h3>
                <canvas id="salesTrendChart" height="250"></canvas>
            </div>
            <div class="chart-container">
                <h3><i class="fas fa-money-bill"></i> Pendapatan Harian (7 Hari)</h3>
                <canvas id="revenueChart" height="250"></canvas>
            </div>
        </div>

        <!-- Tabs -->
        <div class="tabs">
            <button class="tab active" onclick="openTab('users-tab')">
                <i class="fas fa-users"></i> Kelola Pengguna
            </button>
            <button class="tab" onclick="openTab('admins-tab')">
                <i class="fas fa-user-cog"></i> Kelola Admin
            </button>
            <button class="tab" onclick="openTab('create-admin-tab')">
                <i class="fas fa-user-plus"></i> Buat Akun Admin
            </button>
        </div>

        <!-- Tab: Kelola Pengguna -->
        <div id="users-tab" class="tab-content active">
            <h2><i class="fas fa-users"></i> Daftar Semua Pengguna</h2>
            <div class="table-container">
                <table class="table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nama</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Tanggal Daftar</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $user): ?>
                        <tr>
                            <td><?php echo $user['id']; ?></td>
                            <td><?php echo htmlspecialchars($user['name']); ?></td>
                            <td><?php echo htmlspecialchars($user['email']); ?></td>
                            <td>
                                <span class="role-badge role-<?php echo $user['role']; ?>">
                                    <?php 
                                    $roleNames = [
                                        'admin' => 'Super Admin',
                                        'penjualan' => 'Admin Penjualan',
                                        'stok' => 'Admin Stok', 
                                        'payment' => 'Admin Payment',
                                        'user' => 'User Biasa'
                                    ];
                                    echo $roleNames[$user['role']];
                                    ?>
                                </span>
                            </td>
                            <td><?php echo date('d/m/Y H:i', strtotime($user['created_at'])); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Tab: Kelola Admin -->
        <div id="admins-tab" class="tab-content">
            <h2><i class="fas fa-user-cog"></i> Daftar Akun Admin</h2>
            <div class="table-container">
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
                                <span class="role-badge role-<?php echo $admin['role']; ?>">
                                    <?php echo $roleNames[$admin['role']]; ?>
                                </span>
                            </td>
                            <td><?php echo date('d/m/Y H:i', strtotime($admin['created_at'])); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Tab: Buat Akun Admin -->
        <div id="create-admin-tab" class="tab-content">
            <h2><i class="fas fa-user-plus"></i> Buat Akun Admin Baru</h2>
            
            <?php if (isset($success)): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i> <?php echo $success; ?>
                </div>
            <?php endif; ?>
            
            <?php if (isset($error)): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <form method="POST">
                <div class="admin-actions">
                    <div class="action-card">
                        <div class="form-group">
                            <label for="name"><i class="fas fa-user"></i> Nama Lengkap</label>
                            <input type="text" id="name" name="name" class="form-control" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="email"><i class="fas fa-envelope"></i> Email</label>
                            <input type="email" id="email" name="email" class="form-control" required>
                        </div>
                    </div>
                    
                    <div class="action-card">
                        <div class="form-group">
                            <label for="password"><i class="fas fa-lock"></i> Password</label>
                            <input type="password" id="password" name="password" class="form-control" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="role"><i class="fas fa-user-tag"></i> Role</label>
                            <select id="role" name="role" class="form-control" required>
                                <option value="admin">Super Admin</option>
                                <option value="penjualan">Admin Penjualan</option>
                                <option value="stok">Admin Stok</option>
                                <option value="payment">Admin Payment</option>
                            </select>
                        </div>
                    </div>
                </div>
                
                <button type="submit" name="create_admin" class="btn btn-success">
                    <i class="fas fa-plus"></i> Buat Akun Admin
                </button>
            </form>
        </div>
    </div>

    <script>
        // Tab functionality
        function openTab(tabName) {
            // Hide all tab contents
            document.querySelectorAll('.tab-content').forEach(tab => {
                tab.classList.remove('active');
            });
            
            // Remove active class from all tabs
            document.querySelectorAll('.tab').forEach(tab => {
                tab.classList.remove('active');
            });
            
            // Show selected tab content
            document.getElementById(tabName).classList.add('active');
            
            // Add active class to clicked tab
            event.currentTarget.classList.add('active');
        }

        // Chart data from PHP
        const userGrowthData = {
            labels: <?php echo json_encode(array_column($userGrowth, 'date')); ?>,
            data: <?php echo json_encode(array_column($userGrowth, 'count')); ?>
        };

        const ratingTrendData = {
            labels: <?php echo json_encode(array_column($ratingTrend, 'date')); ?>,
            data: <?php echo json_encode(array_column($ratingTrend, 'avg_rating')); ?>
        };

        const salesTrendData = {
            labels: <?php echo json_encode(array_column($salesTrend, 'date')); ?>,
            orderCount: <?php echo json_encode(array_column($salesTrend, 'order_count')); ?>,
            revenue: <?php echo json_encode(array_column($salesTrend, 'revenue')); ?>
        };

        // Initialize Charts
        document.addEventListener('DOMContentLoaded', function() {
            // User Growth Chart
            if (document.getElementById('userGrowthChart')) {
                new Chart(document.getElementById('userGrowthChart'), {
                    type: 'line',
                    data: {
                        labels: userGrowthData.labels,
                        datasets: [{
                            label: 'Jumlah User Baru',
                            data: userGrowthData.data,
                            borderColor: '#4361ee',
                            backgroundColor: 'rgba(67, 97, 238, 0.1)',
                            borderWidth: 3,
                            fill: true,
                            tension: 0.4
                        }]
                    },
                    options: {
                        responsive: true,
                        plugins: {
                            legend: {
                                position: 'top',
                            }
                        }
                    }
                });
            }

            // Rating Trend Chart
            if (document.getElementById('ratingTrendChart')) {
                new Chart(document.getElementById('ratingTrendChart'), {
                    type: 'line',
                    data: {
                        labels: ratingTrendData.labels,
                        datasets: [{
                            label: 'Rating Rata-rata',
                            data: ratingTrendData.data,
                            borderColor: '#f8961e',
                            backgroundColor: 'rgba(248, 150, 30, 0.1)',
                            borderWidth: 3,
                            fill: true,
                            tension: 0.4
                        }]
                    },
                    options: {
                        responsive: true,
                        scales: {
                            y: {
                                min: 0,
                                max: 5
                            }
                        },
                        plugins: {
                            legend: {
                                position: 'top',
                            }
                        }
                    }
                });
            }

            // Sales Trend Chart
            if (document.getElementById('salesTrendChart')) {
                new Chart(document.getElementById('salesTrendChart'), {
                    type: 'bar',
                    data: {
                        labels: salesTrendData.labels,
                        datasets: [{
                            label: 'Jumlah Pesanan',
                            data: salesTrendData.orderCount,
                            backgroundColor: '#4cc9f0',
                            borderColor: '#4cc9f0',
                            borderWidth: 1
                        }]
                    },
                    options: {
                        responsive: true,
                        plugins: {
                            legend: {
                                position: 'top',
                            }
                        }
                    }
                });
            }

            // Revenue Chart
            if (document.getElementById('revenueChart')) {
                new Chart(document.getElementById('revenueChart'), {
                    type: 'bar',
                    data: {
                        labels: salesTrendData.labels,
                        datasets: [{
                            label: 'Pendapatan (Rp)',
                            data: salesTrendData.revenue,
                            backgroundColor: '#38b000',
                            borderColor: '#38b000',
                            borderWidth: 1
                        }]
                    },
                    options: {
                        responsive: true,
                        plugins: {
                            legend: {
                                position: 'top',
                            }
                        }
                    }
                });
            }
        });
    </script>
</body>
</html>