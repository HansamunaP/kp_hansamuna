<?php
session_start();
if (!isset($_SESSION['user'])) {
    header("Location: index.php");
    exit;
}

include "db.php";

// Ambil semua pesanan user untuk dropdown
$user_id = $_SESSION['user_id'];
$user_orders = [];
$orders_query = $conn->query("
    SELECT id, created_at, total_harga, status 
    FROM orders 
    WHERE user_id = $user_id 
    ORDER BY created_at DESC
");

if ($orders_query) {
    $user_orders = $orders_query->fetch_all(MYSQLI_ASSOC);
}

// Ambil data pesanan spesifik
$order_id = isset($_GET['order_id']) ? intval($_GET['order_id']) : 0;
$order = null;
$order_details = [];

if ($order_id > 0) {
    // Ambil data pesanan
    $orderQuery = $conn->query("
        SELECT o.*, u.name as customer_name, u.email 
        FROM orders o 
        JOIN users u ON o.user_id = u.id 
        WHERE o.id = $order_id AND o.user_id = $user_id
    ");
    
    if ($orderQuery && $orderQuery->num_rows > 0) {
        $order = $orderQuery->fetch_assoc();
        
        // Ambil detail pesanan
        $detailQuery = $conn->query("
            SELECT * FROM order_details 
            WHERE order_id = $order_id
        ");
        if ($detailQuery) {
            $order_details = $detailQuery->fetch_all(MYSQLI_ASSOC);
        }
    }
}

// Hitung estimasi waktu berdasarkan status
function calculateTimeEstimate($status, $created_at) {
    $created_time = strtotime($created_at);
    $current_time = time();
    $elapsed_minutes = round(($current_time - $created_time) / 60);
    
    $estimates = [
        'pending' => ['current_step' => 1, 'total_steps' => 4, 'current_minutes' => $elapsed_minutes],
        'processing' => ['current_step' => 2, 'total_steps' => 4, 'current_minutes' => $elapsed_minutes],
        'ready' => ['current_step' => 3, 'total_steps' => 4, 'current_minutes' => $elapsed_minutes],
        'completed' => ['current_step' => 4, 'total_steps' => 4, 'current_minutes' => $elapsed_minutes],
        'cancelled' => ['current_step' => 0, 'total_steps' => 4, 'current_minutes' => 0]
    ];
    
    return $estimates[$status] ?? ['current_step' => 0, 'total_steps' => 4, 'current_minutes' => 0];
}

$time_estimate = $order ? calculateTimeEstimate($order['status'], $order['created_at']) : null;

// Status texts
$statusTexts = [
    'pending' => 'Menunggu Konfirmasi',
    'processing' => 'Sedang Diproses', 
    'ready' => 'Siap Diantar',
    'completed' => 'Pesanan Selesai',
    'cancelled' => 'Dibatalkan'
];

$statusIcons = [
    'pending' => 'fa-clock',
    'processing' => 'fa-cog',
    'ready' => 'fa-check',
    'completed' => 'fa-flag-checkered',
    'cancelled' => 'fa-times'
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lacak Pesanan - Juice Shop</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .progress-bar {
            height: 8px;
            background: #e5e7eb;
            border-radius: 4px;
            overflow: hidden;
            margin: 20px 0;
        }
        .progress-fill {
            height: 100%;
            background: linear-gradient(90deg, #10b981, #059669);
            transition: width 0.5s ease;
            width: 0%;
        }
        .step {
            position: relative;
            padding: 20px 0 20px 50px;
            border-left: 3px solid #e5e7eb;
            margin-left: 15px;
        }
        .step:last-child {
            border-left: 3px solid transparent;
        }
        .step-icon {
            position: absolute;
            left: -15px;
            top: 20px;
            width: 30px;
            height: 30px;
            border-radius: 50%;
            background: #d1d5db;
            border: 3px solid white;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 12px;
        }
        .step.active {
            border-left-color: #10b981;
        }
        .step.active .step-icon {
            background: #10b981;
        }
        .step.completed {
            border-left-color: #10b981;
        }
        .step.completed .step-icon {
            background: #10b981;
        }
        .step.completed .step-icon::after {
            content: '✓';
        }
        .step.pending .step-icon {
            background: #d1d5db;
        }
        .order-card {
            transition: all 0.3s ease;
            cursor: pointer;
        }
        .order-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
        }
        .status-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
        }
        .status-pending { background: #fef3c7; color: #92400e; }
        .status-processing { background: #dbeafe; color: #1e40af; }
        .status-ready { background: #d1fae5; color: #065f46; }
        .status-completed { background: #dcfce7; color: #166534; }
        .status-cancelled { background: #fee2e2; color: #991b1b; }
    </style>
</head>
<body class="bg-gradient-to-b from-orange-50 to-yellow-100 min-h-screen">
    <!-- Navbar -->
    <nav class="bg-white shadow-lg">
        <div class="max-w-7xl mx-auto px-4">
            <div class="flex justify-between items-center py-4">
                <div class="flex items-center">
                    <a href="dashboard.php" class="text-2xl font-bold text-orange-500 flex items-center gap-2">
                        <i class="fas fa-arrow-left"></i>
                        🍹 Juice Shop
                    </a>
                </div>
                <div class="text-gray-700">
                    <span class="font-semibold">Halo, <?php echo $_SESSION['user']; ?></span>
                </div>
            </div>
        </div>
    </nav>

    <div class="max-w-6xl mx-auto px-4 py-8">
        <!-- Header Section -->
        <div class="text-center mb-8">
            <h1 class="text-4xl font-bold text-gray-800 mb-4">Lacak Pesanan Jus Anda</h1>
            <p class="text-lg text-gray-600">Pantau perjalanan jus segar Anda dari pembuatan sampai ke tangan Anda</p>
        </div>

        <?php if (count($user_orders) === 0): ?>
            <!-- Tidak ada pesanan -->
            <div class="text-center py-12 bg-white rounded-xl shadow-lg">
                <i class="fas fa-search text-gray-400 text-6xl mb-4"></i>
                <h2 class="text-2xl font-bold text-gray-700 mb-2">Belum Ada Pesanan</h2>
                <p class="text-gray-500 mb-6">Anda belum memiliki pesanan. Yuk pesan jus segar favorit Anda!</p>
                <a href="dashboard.php#menu" class="bg-orange-500 hover:bg-orange-600 text-white px-6 py-3 rounded-lg font-semibold transition inline-block">
                    <i class="fas fa-shopping-cart mr-2"></i>Pesan Sekarang
                </a>
            </div>
        <?php else: ?>
            <!-- Pilih Pesanan Section -->
            <div class="bg-white rounded-xl shadow-lg p-6 mb-6">
                <h2 class="text-xl font-bold text-gray-800 mb-4">Pilih Pesanan untuk Dilacak</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                    <?php foreach ($user_orders as $user_order): 
                        $status_class = 'status-' . $user_order['status'];
                        $status_text = $statusTexts[$user_order['status']] ?? $user_order['status'];
                    ?>
                    <a href="order_tracking.php?order_id=<?php echo $user_order['id']; ?>" 
                       class="order-card bg-gray-50 rounded-lg p-4 border-2 <?php echo $order_id == $user_order['id'] ? 'border-orange-500' : 'border-gray-200'; ?>">
                        <div class="flex justify-between items-start mb-2">
                            <div>
                                <h3 class="font-semibold text-gray-800">Pesanan #<?php echo $user_order['id']; ?></h3>
                                <p class="text-sm text-gray-600"><?php echo date('d M Y, H:i', strtotime($user_order['created_at'])); ?></p>
                            </div>
                            <span class="status-badge <?php echo $status_class; ?>">
                                <i class="fas <?php echo $statusIcons[$user_order['status']] ?? 'fa-clock'; ?> mr-1"></i>
                                <?php echo $status_text; ?>
                            </span>
                        </div>
                        <div class="text-right">
                            <p class="text-lg font-bold text-orange-600">Rp <?php echo number_format($user_order['total_harga'], 0, ',', '.'); ?></p>
                        </div>
                    </a>
                    <?php endforeach; ?>
                </div>
            </div>

            <?php if ($order): ?>
                <!-- Detail Tracking untuk Pesanan Terpilih -->
                <div class="bg-white rounded-xl shadow-lg p-6 mb-6">
                    <div class="flex justify-between items-start mb-6">
                        <div>
                            <h2 class="text-2xl font-bold text-gray-800 mb-2">Detail Pesanan #<?php echo $order['id']; ?></h2>
                            <p class="text-gray-600">Dipesan pada <?php echo date('d F Y, H:i', strtotime($order['created_at'])); ?></p>
                        </div>
                        <div class="text-right">
                            <div class="text-lg font-bold text-orange-600">Rp <?php echo number_format($order['total_harga'], 0, ',', '.'); ?></div>
                            <span class="status-badge status-<?php echo $order['status']; ?> mt-2 inline-block">
                                <i class="fas <?php echo $statusIcons[$order['status']]; ?> mr-1"></i>
                                <?php echo $statusTexts[$order['status']]; ?>
                            </span>
                        </div>
                    </div>

                    <!-- Progress Bar -->
                    <div class="mb-8">
                        <div class="flex justify-between text-sm text-gray-600 mb-2">
                            <span>Pesanan Diterima</span>
                            <span>Pesanan Selesai</span>
                        </div>
                        <div class="progress-bar">
                            <div class="progress-fill" style="width: <?php echo ($time_estimate['current_step'] / $time_estimate['total_steps']) * 100; ?>%"></div>
                        </div>
                    </div>

                    <!-- Tracking Steps -->
                    <div class="space-y-2">
                        <!-- Step 1: Order Received -->
                        <div class="step <?php echo in_array($order['status'], ['processing','ready','completed']) ? 'completed' : ($order['status'] == 'pending' ? 'active' : 'pending'); ?>">
                            <div class="step-icon"></div>
                            <div class="flex justify-between items-start">
                                <div>
                                    <h3 class="font-semibold text-gray-800 text-lg">Pesanan Diterima</h3>
                                    <p class="text-gray-600">Pesanan Anda telah kami terima dan sedang diverifikasi</p>
                                    <p class="text-green-600 text-sm font-medium mt-1">
                                        <i class="fas fa-check-circle mr-1"></i>
                                        <?php echo date('H:i', strtotime($order['created_at'])); ?> - Pesanan dikonfirmasi
                                    </p>
                                </div>
                                <div class="text-right">
                                    <div class="text-sm text-gray-500">Estimasi</div>
                                    <div class="text-sm font-semibold">5 menit</div>
                                </div>
                            </div>
                        </div>

                        <!-- Step 2: Processing -->
                        <div class="step <?php echo in_array($order['status'], ['ready','completed']) ? 'completed' : ($order['status'] == 'processing' ? 'active' : 'pending'); ?>">
                            <div class="step-icon"></div>
                            <div class="flex justify-between items-start">
                                <div>
                                    <h3 class="font-semibold text-gray-800 text-lg">Sedang Diproses</h3>
                                    <p class="text-gray-600">Jus segar Anda sedang dibuat dengan bahan-bahan pilihan</p>
                                    <?php if ($order['status'] == 'processing'): ?>
                                        <p class="text-orange-600 text-sm font-medium mt-1">
                                            <i class="fas fa-clock mr-1"></i>
                                            Sedang dalam proses pembuatan...
                                        </p>
                                    <?php elseif (in_array($order['status'], ['ready','completed'])): ?>
                                        <p class="text-green-600 text-sm font-medium mt-1">
                                            <i class="fas fa-check-circle mr-1"></i>
                                            Selesai diproses
                                        </p>
                                    <?php endif; ?>
                                </div>
                                <div class="text-right">
                                    <div class="text-sm text-gray-500">Estimasi</div>
                                    <div class="text-sm font-semibold">10-15 menit</div>
                                </div>
                            </div>
                        </div>

                        <!-- Step 3: Ready for Delivery -->
                        <div class="step <?php echo $order['status'] == 'completed' ? 'completed' : ($order['status'] == 'ready' ? 'active' : 'pending'); ?>">
                            <div class="step-icon"></div>
                            <div class="flex justify-between items-start">
                                <div>
                                    <h3 class="font-semibold text-gray-800 text-lg">Siap Diantar</h3>
                                    <p class="text-gray-600">Jus Anda telah siap dan menunggu kurir</p>
                                    <?php if ($order['status'] == 'ready'): ?>
                                        <p class="text-orange-600 text-sm font-medium mt-1">
                                            <i class="fas fa-clock mr-1"></i>
                                            Menunggu kurir menjemput
                                        </p>
                                    <?php elseif ($order['status'] == 'completed'): ?>
                                        <p class="text-green-600 text-sm font-medium mt-1">
                                            <i class="fas fa-check-circle mr-1"></i>
                                            Kurir sedang menuju lokasi Anda
                                        </p>
                                    <?php endif; ?>
                                </div>
                                <div class="text-right">
                                    <div class="text-sm text-gray-500">Estimasi</div>
                                    <div class="text-sm font-semibold">5-10 menit</div>
                                </div>
                            </div>
                        </div>

                        <!-- Step 4: Completed -->
                        <div class="step <?php echo $order['status'] == 'completed' ? 'active completed' : 'pending'; ?>">
                            <div class="step-icon"></div>
                            <div class="flex justify-between items-start">
                                <div>
                                    <h3 class="font-semibold text-gray-800 text-lg">Pesanan Selesai</h3>
                                    <p class="text-gray-600">Jus segar telah sampai di tangan Anda. Selamat menikmati!</p>
                                    <?php if ($order['status'] == 'completed'): ?>
                                        <p class="text-green-600 text-sm font-medium mt-1">
                                            <i class="fas fa-check-circle mr-1"></i>
                                            Pesanan telah sampai tujuan
                                        </p>
                                    <?php endif; ?>
                                </div>
                                <div class="text-right">
                                    <div class="text-sm text-gray-500">Total</div>
                                    <div class="text-sm font-semibold">20-30 menit</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Order Details & Location -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    <!-- Order Details -->
                    <div class="bg-white rounded-xl shadow-lg p-6">
                        <h2 class="text-xl font-bold text-gray-800 mb-4">Detail Pesanan</h2>
                        
                        <div class="space-y-3">
                            <?php foreach ($order_details as $detail): ?>
                            <div class="flex justify-between items-center py-2 border-b">
                                <div>
                                    <span class="font-medium"><?php echo $detail['product_name']; ?></span>
                                    <p class="text-sm text-gray-600"><?php echo $detail['quantity']; ?> x Rp <?php echo number_format($detail['price'], 0, ',', '.'); ?></p>
                                </div>
                                <span class="font-semibold">Rp <?php echo number_format($detail['subtotal'], 0, ',', '.'); ?></span>
                            </div>
                            <?php endforeach; ?>
                            
                            <div class="flex justify-between items-center pt-2 border-t font-bold text-lg">
                                <span>Total</span>
                                <span class="text-orange-600">Rp <?php echo number_format($order['total_harga'], 0, ',', '.'); ?></span>
                            </div>
                        </div>

                        <div class="mt-6 space-y-2 text-sm">
                            <div class="flex justify-between">
                                <span class="text-gray-600">Metode Pembayaran:</span>
                                <span class="font-medium"><?php echo $order['metode_pembayaran']; ?></span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-600">Alamat Pengiriman:</span>
                                <span class="font-medium text-right"><?php echo $order['alamat']; ?></span>
                            </div>
                        </div>
                    </div>

                    <!-- Location & Info -->
                    <div class="space-y-6">
                        <!-- Store Location -->
                        <div class="bg-white rounded-xl shadow-lg p-6">
                            <h2 class="text-xl font-bold text-gray-800 mb-4">
                                <i class="fas fa-store mr-2 text-orange-500"></i>Lokasi Kami
                            </h2>
                            
                            <div class="space-y-3 mb-4">
                                <div class="flex items-start gap-3">
                                    <i class="fas fa-map-marker-alt text-orange-500 mt-1"></i>
                                    <div>
                                        <p class="font-medium">Juice Shop Fresh</p>
                                        <p class="text-gray-600 text-sm">Jl. Alamanda Regency Blok K14 No 1e, Tambun Utara, Bekasi, Jawa Barat 17510</p>
                                    </div>
                                </div>
                                
                                <div class="flex items-center gap-3">
                                    <i class="fas fa-clock text-orange-500"></i>
                                    <div>
                                        <p class="text-sm font-medium">Buka Setiap Hari</p>
                                        <p class="text-gray-600 text-sm">08:00 - 22:00 WIB</p>
                                    </div>
                                </div>
                                
                                <div class="flex items-center gap-3">
                                    <i class="fas fa-phone text-orange-500"></i>
                                    <div>
                                        <p class="text-sm font-medium">Customer Service</p>
                                        <p class="text-gray-600 text-sm">+62 812-3456-7890</p>
                                    </div>
                                </div>
                            </div>

                            <div class="rounded-lg overflow-hidden border">
                                <iframe 
                                    src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3966.218281713049!2d107.04821797499657!3d-6.234393293760024!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x2e698c3e2d5d366f%3A0x4c2c2e1a3d0a0a0!2sJl.%20Alamanda%20Regency%20Blok%20K14%20No%201e%2C%20Tambun%20Utara%2C%20Bekasi%2C%20Jawa%20Barat%2017510!5e0!3m2!1sen!2sid!4v1640000000000!5m2!1sen!2sid" 
                                    width="100%" 
                                    height="200" 
                                    style="border:0;" 
                                    allowfullscreen="" 
                                    loading="lazy" 
                                    referrerpolicy="no-referrer-when-downgrade">
                                </iframe>
                            </div>
                            
                            <a href="https://maps.google.com/?q=Jl.+Alamanda+Regency+Blok+K14+No+1e,+Tambun+Utara,+Bekasi,+Jawa+Barat+17510" 
                               target="_blank"
                               class="inline-flex items-center gap-2 bg-orange-500 hover:bg-orange-600 text-white px-4 py-2 rounded-lg mt-4 transition w-full justify-center">
                                <i class="fas fa-external-link-alt"></i>
                                Buka di Google Maps
                            </a>
                        </div>

                        <!-- Delivery Info -->
                        <div class="bg-orange-50 rounded-xl p-4 border border-orange-200">
                            <h3 class="font-semibold text-orange-800 mb-2">
                                <i class="fas fa-info-circle mr-2"></i>Info Pengiriman
                            </h3>
                            <p class="text-orange-700 text-sm">
                                Pesanan Anda akan diantar dalam radius 5km dari lokasi kami. 
                                Untuk area lebih jauh, silakan hubungi customer service.
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="flex justify-center gap-4 mt-8">
                    <a href="dashboard.php#menu" class="bg-orange-500 hover:bg-orange-600 text-white px-6 py-3 rounded-lg font-semibold transition">
                        <i class="fas fa-shopping-cart mr-2"></i>Pesan Lagi
                    </a>
                    <button onclick="window.print()" class="bg-gray-500 hover:bg-gray-600 text-white px-6 py-3 rounded-lg font-semibold transition">
                        <i class="fas fa-print mr-2"></i>Cetak Invoice
                    </button>
                </div>
            <?php else: ?>
                <!-- Pilih pesanan terlebih dahulu -->
                <div class="text-center py-12 bg-white rounded-xl shadow-lg">
                    <i class="fas fa-hand-pointer text-orange-400 text-6xl mb-4"></i>
                    <h2 class="text-2xl font-bold text-gray-700 mb-2">Pilih Pesanan</h2>
                    <p class="text-gray-500">Klik pada salah satu pesanan di atas untuk melihat detail tracking</p>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <!-- Auto Refresh Script -->
    <?php if ($order && !in_array($order['status'], ['completed', 'cancelled'])): ?>
    <script>
        // Auto refresh setiap 30 detik untuk update status
        setTimeout(function(){
            window.location.reload();
        }, 30000);
        
        // Progress animation
        document.addEventListener('DOMContentLoaded', function() {
            const progressFill = document.querySelector('.progress-fill');
            progressFill.style.transition = 'width 1s ease-in-out';
        });
    </script>
    <?php endif; ?>
</body>
</html>