<?php
session_start();
if (!isset($_SESSION['user']) || $_SESSION['role'] !== 'payment') {
    header("Location: index.php");
    exit;
}

include "db.php";

// Handle messages
$success = '';
$error = '';

// UPDATE STATUS
if (isset($_POST['update_status'])) {
    $orderId = intval($_POST['order_id']);
    $status = $_POST['update_status'];
    
    $valid_statuses = ['pending', 'processing', 'ready', 'completed', 'cancelled'];
    
    if (!in_array($status, $valid_statuses)) {
        $error = "Status tidak valid!";
    } else {
        try {
            $sql = "UPDATE orders SET status = ? WHERE id = ?";
            $stmt = $conn->prepare($sql);
            
            if ($stmt) {
                $stmt->bind_param("si", $status, $orderId);
                if ($stmt->execute()) {
                    $success = "Status pesanan #$orderId berhasil diupdate ke '$status'!";
                    
                    // Jika status completed, update waktu selesai
                    if ($status == 'completed') {
                        $conn->query("UPDATE orders SET completed_at = NOW() WHERE id = $orderId");
                    }
                } else {
                    $error = "Gagal update: " . $stmt->error;
                }
                $stmt->close();
            } else {
                $error = "Error prepare: " . $conn->error;
            }
        } catch (Exception $e) {
            $error = "Error database: " . $e->getMessage();
        }
    }
}

// AMBIL DATA PESANAN
$orders = [];
$result = $conn->query("
    SELECT o.*, u.name as customer_name, u.email,
           TIMESTAMPDIFF(MINUTE, o.created_at, NOW()) as minutes_ago
    FROM orders o 
    JOIN users u ON o.user_id = u.id 
    ORDER BY 
        CASE 
            WHEN o.status = 'pending' THEN 1
            WHEN o.status = 'processing' THEN 2
            WHEN o.status = 'ready' THEN 3
            ELSE 4
        END,
        o.created_at DESC
");

if ($result) {
    $orders = $result->fetch_all(MYSQLI_ASSOC);
}

// HITUNG STATISTIK & PENDAPATAN
$totalOrders = count($orders);
$pendingOrders = count(array_filter($orders, function($o) { return $o['status'] == 'pending'; }));
$processingOrders = count(array_filter($orders, function($o) { return $o['status'] == 'processing'; }));
$readyOrders = count(array_filter($orders, function($o) { return $o['status'] == 'ready'; }));
$completedOrders = count(array_filter($orders, function($o) { return $o['status'] == 'completed'; }));
$totalRevenue = array_sum(array_column(array_filter($orders, function($o) { 
    return $o['status'] == 'completed'; 
}), 'total_harga'));

function formatRupiah($amount) {
    return 'Rp ' . number_format($amount, 0, ',', '.');
}

function getStatusBadge($status) {
    $statusConfig = [
        'pending' => ['class' => 'status-pending', 'icon' => 'fa-clock', 'text' => 'Menunggu Pembayaran'],
        'processing' => ['class' => 'status-processing', 'icon' => 'fa-cog', 'text' => 'Sedang Diproses'],
        'ready' => ['class' => 'status-ready', 'icon' => 'fa-check', 'text' => 'Siap Diantar'],
        'completed' => ['class' => 'status-completed', 'icon' => 'fa-flag-checkered', 'text' => 'Selesai'],
        'cancelled' => ['class' => 'status-cancelled', 'icon' => 'fa-times', 'text' => 'Dibatalkan']
    ];
    
    return $statusConfig[$status] ?? $statusConfig['pending'];
}

function getTimeAgoText($minutes) {
    if ($minutes < 1) return 'Baru saja';
    if ($minutes < 60) return "$minutes menit yang lalu";
    $hours = floor($minutes / 60);
    if ($hours < 24) return "$hours jam yang lalu";
    $days = floor($hours / 24);
    return "$days hari yang lalu";
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Dashboard • Modern Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #6366f1;
            --primary-dark: #4f46e5;
            --secondary: #10b981;
            --danger: #ef4444;
            --warning: #f59e0b;
            --info: #3b82f6;
            --success: #10b981;
            --dark: #1f2937;
            --light: #f8fafc;
            --gray: #6b7280;
            --gray-light: #e5e7eb;
            --shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
            --shadow-lg: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
            --gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            --gradient-primary: linear-gradient(135deg, #6366f1 0%, #8b5cf6 100%);
            --gradient-success: linear-gradient(135deg, #10b981 0%, #059669 100%);
            --gradient-warning: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
            --gradient-info: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
            --gradient-dark: linear-gradient(135deg, #1f2937 0%, #374151 100%);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Inter', sans-serif;
        }

        body {
            background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
            min-height: 100vh;
            padding: 20px;
            color: var(--dark);
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
        }

        /* Header Styles */
        .header {
            background: var(--gradient-dark);
            color: white;
            padding: 35px 40px;
            border-radius: 20px;
            margin-bottom: 30px;
            box-shadow: var(--shadow-lg);
            position: relative;
            overflow: hidden;
        }

        .header::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 100%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 1%, transparent 1%);
            background-size: 25px 25px;
            transform: rotate(25deg);
            opacity: 0.3;
        }

        .header-content {
            position: relative;
            z-index: 2;
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
        }

        .header-text h1 {
            font-size: 2.8rem;
            font-weight: 800;
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            gap: 18px;
            background: linear-gradient(135deg, #fff 0%, #e5e7eb 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .header-text p {
            font-size: 1.2rem;
            opacity: 0.8;
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 5px;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 20px;
            margin-top: 10px;
        }

        .user-greeting {
            font-size: 1.1rem;
            opacity: 0.9;
        }

        /* Button Logout */
        .logout-btn {
            background: linear-gradient(135deg, #ef4444, #dc2626);
            color: white;
            padding: 12px 24px;
            border-radius: 12px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 0.95rem;
            box-shadow: 0 4px 15px rgba(239, 68, 68, 0.3);
        }

        .logout-btn:hover {
            background: linear-gradient(135deg, #dc2626, #b91c1c);
            transform: translateY(-3px);
            box-shadow: 0 6px 20px rgba(239, 68, 68, 0.4);
        }

        /* Card Styles */
        .card {
            background: white;
            padding: 30px;
            border-radius: 20px;
            margin-bottom: 30px;
            box-shadow: var(--shadow);
            border: 1px solid rgba(255,255,255,0.2);
            transition: all 0.3s ease;
        }

        .card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg);
        }

        /* Stats Grid */
        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 25px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 30px 25px;
            border-radius: 18px;
            text-align: center;
            box-shadow: var(--shadow);
            position: relative;
            overflow: hidden;
            transition: all 0.3s ease;
            border: 1px solid var(--gray-light);
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 5px;
        }

        .stat-card:hover {
            transform: translateY(-8px);
            box-shadow: var(--shadow-lg);
        }

        .stat-card.total::before { 
            background: var(--gradient-primary); 
        }
        .stat-card.pending::before { 
            background: var(--gradient-warning); 
        }
        .stat-card.processing::before { 
            background: var(--gradient-info); 
        }
        .stat-card.ready::before { 
            background: var(--gradient-success); 
        }
        .stat-card.revenue::before { 
            background: var(--gradient-primary); 
        }

        .stat-card h3 {
            font-size: 2.8rem;
            font-weight: 800;
            margin-bottom: 12px;
            color: var(--dark);
        }

        .stat-card.total h3 { color: #6366f1; }
        .stat-card.pending h3 { color: #f59e0b; }
        .stat-card.processing h3 { color: #3b82f6; }
        .stat-card.ready h3 { color: #10b981; }
        .stat-card.revenue h3 { color: #8b5cf6; }

        .stat-card p {
            color: var(--gray);
            font-weight: 600;
            font-size: 1rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .stat-icon {
            font-size: 2.5rem;
            margin-bottom: 20px;
            opacity: 0.9;
        }

        .stat-card.total .stat-icon { color: #6366f1; }
        .stat-card.pending .stat-icon { color: #f59e0b; }
        .stat-card.processing .stat-icon { color: #3b82f6; }
        .stat-card.ready .stat-icon { color: #10b981; }
        .stat-card.revenue .stat-icon { color: #8b5cf6; }

        /* Table Styles */
        .table-container {
            background: white;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: var(--shadow);
            margin-top: 20px;
        }

        .table {
            width: 100%;
            border-collapse: collapse;
            background: white;
        }

        .table th {
            background: linear-gradient(135deg, #374151, #4b5563);
            color: white;
            padding: 20px 25px;
            text-align: left;
            font-weight: 700;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.8px;
        }

        .table td {
            padding: 20px 25px;
            border-bottom: 1px solid var(--gray-light);
            transition: all 0.3s ease;
            font-weight: 500;
        }

        .table tr:last-child td {
            border-bottom: none;
        }

        .table tr:hover td {
            background: #f8fafc;
        }

        /* Button Styles */
        .btn {
            padding: 10px 18px;
            border: none;
            border-radius: 12px;
            cursor: pointer;
            font-size: 0.85rem;
            font-weight: 600;
            margin: 4px;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }

        .btn-process { 
            background: var(--gradient-info); 
            color: white; 
        }
        .btn-ready { 
            background: var(--gradient-success); 
            color: white; 
        }
        .btn-complete { 
            background: var(--gradient-primary); 
            color: white; 
        }
        .btn-cancel { 
            background: linear-gradient(135deg, #ef4444, #dc2626); 
            color: white; 
        }

        /* Status Badges */
        .status-badge {
            padding: 10px 18px;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-transform: uppercase;
            letter-spacing: 0.8px;
        }

        .status-pending { 
            background: linear-gradient(135deg, #fef3c7, #f59e0b); 
            color: #92400e; 
        }
        .status-processing { 
            background: linear-gradient(135deg, #dbeafe, #3b82f6); 
            color: #1e40af; 
        }
        .status-ready { 
            background: linear-gradient(135deg, #d1fae5, #10b981); 
            color: #065f46; 
        }
        .status-completed { 
            background: linear-gradient(135deg, #dcfce7, #16a34a); 
            color: #166534; 
        }
        .status-cancelled { 
            background: linear-gradient(135deg, #fee2e2, #ef4444); 
            color: #991b1b; 
        }

        /* Payment Method Badges */
        .payment-badge {
            padding: 10px 16px;
            border-radius: 12px;
            font-size: 0.8rem;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: white;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .payment-cash { 
            background: var(--gradient-success); 
        }
        .payment-ovo { 
            background: linear-gradient(135deg, #9333ea, #7c3aed); 
        }
        .payment-dana { 
            background: linear-gradient(135deg, #0ea5e9, #0284c7); 
        }
        .payment-gopay { 
            background: linear-gradient(135deg, #00aa13, #059669); 
        }
        .payment-qris { 
            background: linear-gradient(135deg, #f59e0b, #d97706); 
        }
        .payment-transfer { 
            background: linear-gradient(135deg, #6366f1, #4f46e5); 
        }

        /* Alert Styles */
        .alert {
            padding: 20px 25px;
            border-radius: 15px;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 15px;
            font-weight: 600;
            box-shadow: var(--shadow);
            border-left: 5px solid;
        }

        .alert-success { 
            background: linear-gradient(135deg, #d1fae5, #a7f3d0); 
            color: #065f46; 
            border-left-color: #10b981;
        }
        .alert-error { 
            background: linear-gradient(135deg, #fee2e2, #fecaca); 
            color: #991b1b; 
            border-left-color: #ef4444;
        }

        /* Section Title */
        .section-title {
            color: var(--dark);
            margin-bottom: 25px;
            font-size: 1.8rem;
            font-weight: 800;
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .section-title i {
            background: linear-gradient(135deg, #6366f1, #8b5cf6);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            font-size: 2rem;
        }

        /* Order Time */
        .order-time {
            font-size: 0.85rem;
            color: var(--gray);
            margin-top: 5px;
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 80px 20px;
            color: var(--gray);
        }

        .empty-state i {
            font-size: 5rem;
            margin-bottom: 25px;
            opacity: 0.3;
        }

        .empty-state h3 {
            font-size: 1.5rem;
            margin-bottom: 10px;
            color: var(--dark);
        }

        /* Animation */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .card, .stat-card, .alert {
            animation: fadeIn 0.6s ease-out;
        }

        /* Custom Scrollbar */
        ::-webkit-scrollbar {
            width: 8px;
        }

        ::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 10px;
        }

        ::-webkit-scrollbar-thumb {
            background: var(--primary);
            border-radius: 10px;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .header-content {
                flex-direction: column;
                gap: 20px;
            }
            
            .header-text h1 {
                font-size: 2rem;
            }
            
            .stats {
                grid-template-columns: 1fr;
            }
            
            .user-info {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
            }
            
            .table-container {
                overflow-x: auto;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <div class="header-content">
                <div class="header-text">
                    <h1>
                        <i class="fas fa-credit-card"></i>
                        Payment Dashboard
                    </h1>
                    <p>Management System Pembayaran & Pesanan</p>
                    <div class="user-info">
                        <span class="user-greeting">
                            <i class="fas fa-user-circle"></i>
                            Halo, <strong><?php echo $_SESSION['user']; ?></strong>
                        </span>
                        <a href="logout.php" class="logout-btn">
                            <i class="fas fa-sign-out-alt"></i> 
                            Logout
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Notifikasi -->
        <?php if (!empty($success)): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <?php echo $success; ?>
            </div>
        <?php endif; ?>
        <?php if (!empty($error)): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i>
                <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <!-- Statistik -->
        <div class="stats">
            <div class="stat-card total">
                <div class="stat-icon">
                    <i class="fas fa-shopping-cart"></i>
                </div>
                <h3><?php echo $totalOrders; ?></h3>
                <p>Total Pesanan</p>
            </div>
            <div class="stat-card pending">
                <div class="stat-icon">
                    <i class="fas fa-clock"></i>
                </div>
                <h3><?php echo $pendingOrders; ?></h3>
                <p>Menunggu Bayar</p>
            </div>
            <div class="stat-card processing">
                <div class="stat-icon">
                    <i class="fas fa-cog"></i>
                </div>
                <h3><?php echo $processingOrders; ?></h3>
                <p>Sedang Diproses</p>
            </div>
            <div class="stat-card ready">
                <div class="stat-icon">
                    <i class="fas fa-check-circle"></i>
                </div>
                <h3><?php echo $readyOrders; ?></h3>
                <p>Siap Diantar</p>
            </div>
            <div class="stat-card revenue">
                <div class="stat-icon">
                    <i class="fas fa-chart-line"></i>
                </div>
                <h3><?php echo formatRupiah($totalRevenue); ?></h3>
                <p>Total Pendapatan</p>
            </div>
        </div>

        <!-- Tabel Pesanan -->
        <div class="card">
            <h2 class="section-title">
                <i class="fas fa-list-alt"></i> Daftar Semua Pesanan
            </h2>
            
            <?php if (count($orders) > 0): ?>
            <div class="table-container">
                <table class="table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Customer</th>
                            <th>Total</th>
                            <th>Metode Bayar</th>
                            <th>Status</th>
                            <th>Waktu</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($orders as $order): 
                            $statusConfig = getStatusBadge($order['status']);
                            $timeAgo = getTimeAgoText($order['minutes_ago']);
                        ?>
                        <tr>
                            <td>
                                <strong>#<?php echo $order['id']; ?></strong>
                                <div class="order-time"><?php echo $timeAgo; ?></div>
                            </td>
                            <td>
                                <div>
                                    <strong><?php echo htmlspecialchars($order['customer_name']); ?></strong>
                                    <div class="order-time"><?php echo htmlspecialchars($order['email']); ?></div>
                                </div>
                            </td>
                            <td><strong><?php echo formatRupiah($order['total_harga']); ?></strong></td>
                            <td>
                                <?php 
                                $paymentMethod = strtolower($order['metode_pembayaran'] ?? 'cash');
                                $methodClass = 'payment-' . $paymentMethod;
                                ?>
                                <span class="payment-badge <?php echo $methodClass; ?>">
                                    <i class="fas 
                                        <?php 
                                        switch($paymentMethod) {
                                            case 'cash': echo 'fa-money-bill-wave'; break;
                                            case 'ovo': echo 'fa-mobile-alt'; break;
                                            case 'dana': echo 'fa-wallet'; break;
                                            case 'gopay': echo 'fa-qrcode'; break;
                                            case 'qris': echo 'fa-qrcode'; break;
                                            case 'transfer': echo 'fa-university'; break;
                                            default: echo 'fa-credit-card';
                                        }
                                        ?>
                                    "></i>
                                    <?php echo ucfirst($paymentMethod); ?>
                                </span>
                            </td>
                            <td>
                                <span class="status-badge <?php echo $statusConfig['class']; ?>">
                                    <i class="fas <?php echo $statusConfig['icon']; ?>"></i>
                                    <?php echo $statusConfig['text']; ?>
                                </span>
                            </td>
                            <td>
                                <div><?php echo date('d/m/Y', strtotime($order['created_at'])); ?></div>
                                <div class="order-time"><?php echo date('H:i', strtotime($order['created_at'])); ?></div>
                            </td>
                            <td>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                    
                                    <?php if ($order['status'] == 'pending'): ?>
                                        <button type="submit" name="update_status" value="processing" class="btn btn-process"
                                                onclick="return confirm('Konfirmasi pembayaran pesanan #<?php echo $order['id']; ?> dan mulai proses?')">
                                            <i class="fas fa-check"></i> Konfirmasi
                                        </button>
                                        
                                        <button type="submit" name="update_status" value="cancelled" class="btn btn-cancel" 
                                                onclick="return confirm('Batalkan pesanan #<?php echo $order['id']; ?>?')">
                                            <i class="fas fa-times"></i> Tolak
                                        </button>
                                    <?php endif; ?>
                                    
                                    <?php if ($order['status'] == 'processing'): ?>
                                        <button type="submit" name="update_status" value="ready" class="btn btn-ready">
                                            <i class="fas fa-check"></i> Siap Diantar
                                        </button>
                                        
                                        <button type="submit" name="update_status" value="cancelled" class="btn btn-cancel" 
                                                onclick="return confirm('Batalkan pesanan #<?php echo $order['id']; ?>?')">
                                            <i class="fas fa-times"></i> Batal
                                        </button>
                                    <?php endif; ?>
                                    
                                    <?php if ($order['status'] == 'ready'): ?>
                                        <button type="submit" name="update_status" value="completed" class="btn btn-complete">
                                            <i class="fas fa-flag-checkered"></i> Selesai
                                        </button>
                                    <?php endif; ?>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-inbox"></i>
                    <h3>Tidak ada pesanan</h3>
                    <p>Belum ada pesanan yang masuk</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // Auto refresh setiap 30 detik untuk update real-time
        setTimeout(function(){
            window.location.reload();
        }, 30000);

        // Confirmation for critical actions
        document.addEventListener('DOMContentLoaded', function() {
            const cancelButtons = document.querySelectorAll('.btn-cancel');
            cancelButtons.forEach(btn => {
                btn.addEventListener('click', function(e) {
                    if (!confirm('Yakin ingin membatalkan pesanan ini?')) {
                        e.preventDefault();
                    }
                });
            });
        });
    </script>
</body>
</html>