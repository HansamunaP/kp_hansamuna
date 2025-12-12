<?php
session_start();
if (!isset($_SESSION['user']) || $_SESSION['role'] !== 'stok') {
    header("Location: index.php");
    exit;
}

include "db.php";

// Ambil data produk dengan informasi stok dan penjualan lengkap
$productQuery = $conn->query("
    SELECT p.*, 
           COALESCE(SUM(od.quantity), 0) as total_terjual,
           AVG(pr.rating) as avg_rating,
           COUNT(pr.id) as jumlah_rating
    FROM products p 
    LEFT JOIN order_details od ON p.name = od.product_name
    LEFT JOIN orders o ON od.order_id = o.id AND o.status = 'completed'
    LEFT JOIN product_ratings pr ON p.id = pr.product_id
    GROUP BY p.id
    ORDER BY p.stock ASC, total_terjual DESC
");
$products = $productQuery->fetch_all(MYSQLI_ASSOC);

// Hitung statistik
$totalProducts = count($products);
$lowStockProducts = array_filter($products, function($product) {
    return $product['stock'] <= 5;
});
$outOfStockProducts = array_filter($products, function($product) {
    return $product['stock'] == 0;
});
$totalSold = array_sum(array_column($products, 'total_terjual'));

// Data untuk grafik penjualan produk
$topProducts = array_slice($products, 0, 5);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Stok - Manajemen Stok & Inventori</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root {
            --primary: #4361ee;
            --success: #4cc9f0;
            --danger: #f72585;
            --warning: #f8961e;
            --info: #4895ef;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            background-color: #f5f7fb;
            color: #333;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 20px;
        }

        .header {
            background: linear-gradient(135deg, var(--success), var(--info));
            color: white;
            padding: 25px;
            border-radius: 15px;
            margin-bottom: 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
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
        }

        .stat-card h3 {
            font-size: 2.2rem;
            margin-bottom: 8px;
            font-weight: 700;
        }

        .card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
        }

        .table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        .table th, .table td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid #e9ecef;
        }

        .table th {
            background-color: #f8f9fa;
            font-weight: 600;
            color: #495057;
        }

        .stock-critical { 
            background-color: #ffebee; 
            color: #c62828;
            font-weight: bold;
        }
        .stock-low { 
            background-color: #fff3e0; 
            color: #ef6c00;
        }
        .stock-medium { 
            background-color: #fffde7; 
            color: #f9a825;
        }
        .stock-high { 
            background-color: #e8f5e8; 
            color: #2e7d32;
        }

        .rating-stars {
            color: #FFD700;
            font-size: 1.1rem;
        }

        .btn {
            padding: 8px 16px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .btn-primary {
            background: var(--primary);
            color: white;
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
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

        .alert-badge {
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 0.75rem;
            font-weight: 600;
            margin-left: 8px;
        }
        .alert-danger { background: #ffebee; color: #c62828; }
        .alert-warning { background: #fff3e0; color: #ef6c00; }

        @media (max-width: 768px) {
            .charts-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1><i class="fas fa-boxes"></i> Dashboard Manajemen Stok & Inventori</h1>
            <div>
                <span style="font-weight: 600;">Halo, <?php echo $_SESSION['user']; ?></span>
                <a href="logout.php" class="btn btn-primary" style="margin-left: 15px;">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </div>

        <!-- Statistik -->
        <div class="stats-grid">
            <div class="stat-card">
                <i class="fas fa-box" style="color: var(--primary);"></i>
                <h3><?php echo $totalProducts; ?></h3>
                <p>Total Produk</p>
            </div>
            <div class="stat-card">
                <i class="fas fa-exclamation-triangle" style="color: var(--danger);"></i>
                <h3><?php echo count($lowStockProducts); ?></h3>
                <p>Stok Rendah</p>
            </div>
            <div class="stat-card">
                <i class="fas fa-times-circle" style="color: var(--warning);"></i>
                <h3><?php echo count($outOfStockProducts); ?></h3>
                <p>Stok Habis</p>
            </div>
            <div class="stat-card">
                <i class="fas fa-shopping-cart" style="color: var(--success);"></i>
                <h3><?php echo $totalSold; ?></h3>
                <p>Total Terjual</p>
            </div>
        </div>

        <!-- Charts -->
        <div class="charts-grid">
            <div class="chart-container">
                <h3><i class="fas fa-chart-bar"></i> 5 Produk Terlaris</h3>
                <canvas id="topProductsChart" height="250"></canvas>
            </div>
            <div class="chart-container">
                <h3><i class="fas fa-chart-pie"></i> Status Stok Produk</h3>
                <canvas id="stockStatusChart" height="250"></canvas>
            </div>
        </div>

        <!-- Tabel Monitoring Stok -->
        <div class="card">
            <h2><i class="fas fa-list"></i> Monitoring Stok & Inventori</h2>
            <table class="table">
                <thead>
                    <tr>
                        <th>Produk</th>
                        <th>Kategori</th>
                        <th>Stok</th>
                        <th>Status Stok</th>
                        <th>Terjual</th>
                        <th>Rating Rata-rata</th>
                        <th>Jumlah Rating</th>
                        <th>Harga</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($products as $product): 
                        $stockClass = '';
                        $statusText = '';
                        if ($product['stock'] == 0) {
                            $stockClass = 'stock-critical';
                            $statusText = 'HABIS';
                        } elseif ($product['stock'] <= 5) {
                            $stockClass = 'stock-low';
                            $statusText = 'RENDAH';
                        } elseif ($product['stock'] <= 15) {
                            $stockClass = 'stock-medium';
                            $statusText = 'SEDANG';
                        } else {
                            $stockClass = 'stock-high';
                            $statusText = 'TINGGI';
                        }
                        
                        $avgRating = round($product['avg_rating'] ?? 0, 1);
                        $ratingCount = $product['jumlah_rating'] ?? 0;
                    ?>
                    <tr>
                        <td>
                            <strong><?php echo htmlspecialchars($product['name']); ?></strong>
                            <?php if ($product['stock'] <= 5): ?>
                                <span class="alert-badge <?php echo $product['stock'] == 0 ? 'alert-danger' : 'alert-warning'; ?>">
                                    <i class="fas fa-exclamation-circle"></i>
                                    <?php echo $product['stock'] == 0 ? 'STOK HABIS' : 'STOK RENDAH'; ?>
                                </span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo htmlspecialchars($product['category']); ?></td>
                        <td><?php echo $product['stock']; ?></td>
                        <td class="<?php echo $stockClass; ?>">
                            <?php echo $statusText; ?>
                        </td>
                        <td><?php echo $product['total_terjual']; ?></td>
                        <td>
                            <div class="rating-stars">
                                <?php 
                                $fullStars = floor($avgRating);
                                $hasHalfStar = ($avgRating - $fullStars) >= 0.5;
                                
                                for ($i = 1; $i <= 5; $i++): 
                                    if ($i <= $fullStars): 
                                        echo '★';
                                    elseif ($i == $fullStars + 1 && $hasHalfStar): 
                                        echo '⯨';
                                    else: 
                                        echo '☆';
                                    endif;
                                endfor; 
                                ?>
                                (<?php echo $avgRating; ?>)
                            </div>
                        </td>
                        <td><?php echo $ratingCount; ?></td>
                        <td>Rp <?php echo number_format($product['price'], 0, ',', '.'); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Laporan Stok -->
        <div class="card">
            <h2><i class="fas fa-chart-line"></i> Laporan Stok & Penjualan</h2>
            <div class="charts-grid">
                <div class="chart-container">
                    <h3><i class="fas fa-warehouse"></i> Distribusi Stok</h3>
                    <canvas id="stockDistributionChart" height="250"></canvas>
                </div>
                <div class="chart-container">
                    <h3><i class="fas fa-trend-up"></i> Trend Penjualan</h3>
                    <canvas id="salesTrendChart" height="250"></canvas>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Data untuk charts
        const topProducts = <?php echo json_encode($topProducts); ?>;
        const stockStatus = {
            habis: <?php echo count($outOfStockProducts); ?>,
            rendah: <?php echo count($lowStockProducts) - count($outOfStockProducts); ?>,
            sedang: <?php echo count(array_filter($products, function($p) { return $p['stock'] > 5 && $p['stock'] <= 15; })); ?>,
            tinggi: <?php echo count(array_filter($products, function($p) { return $p['stock'] > 15; })); ?>
        };

        // Initialize Charts
        document.addEventListener('DOMContentLoaded', function() {
            // Top Products Chart
            new Chart(document.getElementById('topProductsChart'), {
                type: 'bar',
                data: {
                    labels: topProducts.map(p => p.name),
                    datasets: [{
                        label: 'Jumlah Terjual',
                        data: topProducts.map(p => p.total_terjual),
                        backgroundColor: '#4361ee'
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: {
                            display: false
                        }
                    }
                }
            });

            // Stock Status Chart
            new Chart(document.getElementById('stockStatusChart'), {
                type: 'pie',
                data: {
                    labels: ['Stok Habis', 'Stok Rendah', 'Stok Sedang', 'Stok Tinggi'],
                    datasets: [{
                        data: [stockStatus.habis, stockStatus.rendah, stockStatus.sedang, stockStatus.tinggi],
                        backgroundColor: ['#f72585', '#f8961e', '#ffd60a', '#4cc9f0']
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: {
                            position: 'bottom',
                        }
                    }
                }
            });

            // Stock Distribution Chart
            new Chart(document.getElementById('stockDistributionChart'), {
                type: 'doughnut',
                data: {
                    labels: ['Stok ≤ 5', 'Stok 6-15', 'Stok > 15'],
                    datasets: [{
                        data: [stockStatus.habis + stockStatus.rendah, stockStatus.sedang, stockStatus.tinggi],
                        backgroundColor: ['#f72585', '#f8961e', '#4cc9f0']
                    }]
                }
            });
        });
    </script>
</body>
</html>