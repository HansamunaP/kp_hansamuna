<?php
session_start();
include "db.php";

// Ambil data produk dengan rating
$productQuery = $conn->query("
    SELECT p.*, 
           COALESCE(AVG(pr.rating), 0) as avg_rating,
           COUNT(pr.id) as total_reviews
    FROM products p 
    LEFT JOIN product_ratings pr ON p.id = pr.product_id
    GROUP BY p.id
    ORDER BY p.created_at DESC
");
$products = $productQuery->fetch_all(MYSQLI_ASSOC);

// Cek login
$isLogin = isset($_SESSION['user']);
$user_id = $_SESSION['user_id'] ?? null;

// Ambil featured reviews
$featuredReviewsQuery = $conn->query("
    SELECT pr.*, p.name as product_name, u.name as user_name, p.image as product_image
    FROM product_ratings pr
    JOIN products p ON pr.product_id = p.id
    JOIN users u ON pr.user_id = u.id
    WHERE pr.review IS NOT NULL AND pr.review != ''
    ORDER BY pr.rating DESC, pr.created_at DESC
    LIMIT 6
");
$featuredReviews = $featuredReviewsQuery ? $featuredReviewsQuery->fetch_all(MYSQLI_ASSOC) : [];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Jus Buah Segar - Beranda</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #ff6b35;
            --secondary: #ff8e53;
            --accent: #ffd166;
            --dark: #2d3748;
            --light: #f8f9fa;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', system-ui, sans-serif;
            background: linear-gradient(135deg, #fff5f5 0%, #fff0f0 100%);
            color: #333;
            overflow-x: hidden;
        }

        /* Navigation */
        .navbar {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-bottom: 1px solid rgba(255, 107, 53, 0.1);
            box-shadow: 0 4px 30px rgba(0, 0, 0, 0.1);
        }

        .nav-link {
            position: relative;
            color: var(--dark);
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .nav-link:hover {
            color: var(--primary);
        }

        .nav-link::after {
            content: '';
            position: absolute;
            bottom: -5px;
            left: 0;
            width: 0;
            height: 2px;
            background: var(--primary);
            transition: width 0.3s ease;
        }

        .nav-link:hover::after {
            width: 100%;
        }

        /* Hero Section */
        .hero {
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            position: relative;
            overflow: hidden;
        }

        .hero::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 1%, transparent 1%);
            background-size: 50px 50px;
            animation: float 20s linear infinite;
        }

        @keyframes float {
            0% { transform: translate(0, 0) rotate(0deg); }
            100% { transform: translate(-50px, -50px) rotate(360deg); }
        }

        /* Product Cards */
        .product-card {
            background: white;
            border-radius: 20px;
            overflow: hidden;
            transition: all 0.3s ease;
            border: 1px solid rgba(255, 107, 53, 0.1);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
        }

        .product-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 50px rgba(255, 107, 53, 0.2);
        }

        .product-image {
            position: relative;
            overflow: hidden;
        }

        .product-image img {
            transition: transform 0.3s ease;
        }

        .product-card:hover .product-image img {
            transform: scale(1.1);
        }

        .rating-stars {
            direction: rtl;
            display: inline-block;
        }

        .rating-stars input[type="radio"] {
            display: none;
        }

        .rating-stars label {
            color: #ddd;
            cursor: pointer;
            font-size: 1.2rem;
            padding: 0 2px;
            transition: color 0.2s;
        }

        .rating-stars input[type="radio"]:checked ~ label,
        .rating-stars label:hover,
        .rating-stars label:hover ~ label {
            color: #ffc107;
        }

        /* Review Cards */
        .review-card {
            background: white;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
            border: 1px solid rgba(255, 107, 53, 0.1);
        }

        .review-images {
            display: flex;
            gap: 10px;
            margin-top: 15px;
            flex-wrap: wrap;
        }

        .review-image {
            width: 80px;
            height: 80px;
            border-radius: 10px;
            object-fit: cover;
            cursor: pointer;
            transition: transform 0.2s;
        }

        .review-image:hover {
            transform: scale(1.05);
        }

        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100vw;
            height: 100vh;
            background: rgba(0, 0, 0, 0.5);
            backdrop-filter: blur(10px);
            z-index: 1000;
            align-items: center;
            justify-content: center;
            animation: fadeIn 0.3s ease;
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        .modal-content {
            background: white;
            border-radius: 20px;
            width: 90%;
            max-width: 500px;
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.25);
            animation: slideUp 0.3s ease;
        }

        @keyframes slideUp {
            from { transform: translateY(50px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }

        /* Loading Animation */
        .loading {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 3px solid #f3f3f3;
            border-top: 3px solid var(--primary);
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        /* Floating Action Button */
        .fab {
            position: fixed;
            bottom: 30px;
            right: 30px;
            width: 60px;
            height: 60px;
            background: var(--primary);
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            box-shadow: 0 10px 30px rgba(255, 107, 53, 0.4);
            cursor: pointer;
            transition: all 0.3s ease;
            z-index: 100;
        }

        .fab:hover {
            transform: scale(1.1);
            box-shadow: 0 15px 40px rgba(255, 107, 53, 0.6);
        }

        /* Section Animations */
        .fade-in {
            opacity: 0;
            transform: translateY(30px);
            transition: all 0.6s ease;
        }

        .fade-in.visible {
            opacity: 1;
            transform: translateY(0);
        }

        /* Toast notification */
        .toast {
            position: fixed;
            bottom: 30px;
            left: 50%;
            transform: translateX(-50%);
            background: #10b981;
            color: white;
            padding: 12px 24px;
            border-radius: 50px;
            box-shadow: 0 10px 30px rgba(16, 185, 129, 0.3);
            z-index: 1000;
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .toast-visible {
            opacity: 1;
        }

        /* Line clamp utility */
        .line-clamp-2 {
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .line-clamp-3 {
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        /* Login Required Notification */
        .login-notification {
            position: fixed;
            top: 20px;
            right: 20px;
            background: #ff6b35;
            color: white;
            padding: 15px 20px;
            border-radius: 10px;
            box-shadow: 0 10px 30px rgba(255, 107, 53, 0.4);
            z-index: 1000;
            display: flex;
            align-items: center;
            gap: 10px;
            transform: translateX(150%);
            transition: transform 0.3s ease;
        }

        .login-notification.show {
            transform: translateX(0);
        }
    </style>
</head>
<body class="bg-gray-50">
    <!-- Login Required Notification -->
    <div id="loginNotification" class="login-notification">
        <i class="fas fa-exclamation-circle"></i>
        <span>Silakan login terlebih dahulu!</span>
        <button onclick="hideLoginNotification()" class="ml-4 text-white hover:text-gray-200">
            <i class="fas fa-times"></i>
        </button>
    </div>

    <!-- Navigation -->
    <nav class="navbar fixed top-0 left-0 w-full z-50 py-4">
        <div class="container mx-auto px-6">
            <div class="flex justify-between items-center">
                <div class="flex items-center space-x-2">
                    <div class="w-10 h-10 bg-orange-500 rounded-full flex items-center justify-center">
                        <i class="fas fa-glass-whiskey text-white text-lg"></i>
                    </div>
                    <span class="text-2xl font-bold text-gray-800">Jus<span class="text-orange-500">Segar</span></span>
                </div>
                
                <div class="hidden md:flex space-x-8">
                    <a href="#beranda" class="nav-link">Beranda</a>
                    <a href="#menu" class="nav-link">Menu</a>
                    <a href="#ulasan" class="nav-link">Ulasan</a>
                    <a href="#tentang" class="nav-link">Tentang</a>
                    <a href="#lokasi" class="nav-link">Lokasi</a>
                </div>

                <div class="flex items-center space-x-4">
                    <?php if($isLogin): ?>
                        <a href="dashboard.php" class="bg-orange-500 text-white px-6 py-2 rounded-full font-semibold hover:bg-orange-600 transition duration-300">
                            Dashboard
                        </a>
                        <a href="logout.php" class="text-gray-600 hover:text-orange-500 transition duration-300">
                            <i class="fas fa-sign-out-alt"></i>
                        </a>
                    <?php else: ?>
                        <a href="index.php" class="bg-orange-500 text-white px-6 py-2 rounded-full font-semibold hover:bg-orange-600 transition duration-300">
                            Login
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section id="beranda" class="hero min-h-screen flex items-center pt-20">
        <div class="container mx-auto px-6">
            <div class="flex flex-col md:flex-row items-center justify-between">
                <div class="md:w-1/2 text-center md:text-left mb-10 md:mb-0">
                    <h1 class="text-5xl md:text-6xl font-bold text-white mb-6 leading-tight">
                        Segarnya 
                        <span class="text-yellow-300">Buah Asli</span> 
                        Dalam Setiap Tegukan
                    </h1>
                    <p class="text-xl text-white/90 mb-8 leading-relaxed">
                        Nikmati kesegaran alami dari buah-buahan pilihan tanpa bahan pengawet. 
                        Rasakan manfaat sehat dalam setiap gelas jus kami.
                    </p>
                    <div class="flex flex-col sm:flex-row gap-4 justify-center md:justify-start">
                        <a href="#menu" class="bg-white text-orange-500 px-8 py-4 rounded-full font-bold text-lg hover:bg-gray-100 transition duration-300 shadow-lg">
                            <i class="fas fa-shopping-cart mr-2"></i>
                            Pesan Sekarang
                        </a>
                        <a href="#ulasan" class="border-2 border-white text-white px-8 py-4 rounded-full font-bold text-lg hover:bg-white hover:text-orange-500 transition duration-300">
                            <i class="fas fa-star mr-2"></i>
                            Lihat Ulasan
                        </a>
                    </div>
                </div>
                <div class="md:w-1/2 relative">
                    <img src="beranda utama 2.png" alt="Jus Buah Segar" class="w-full max-w-md mx-auto transform hover:scale-105 transition duration-500">
                    <div class="absolute -top-4 -right-4 bg-yellow-400 text-gray-800 px-4 py-2 rounded-full font-bold animate-bounce">
                        🎉 Fresh Daily!
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Menu Section -->
    <section id="menu" class="py-20 bg-white">
        <div class="container mx-auto px-6">
            <div class="text-center mb-16 fade-in">
                <h2 class="text-4xl md:text-5xl font-bold text-gray-800 mb-4">
                    Menu <span class="text-orange-500">Andalan</span> Kami
                </h2>
                <p class="text-xl text-gray-600 max-w-2xl mx-auto">
                    Pilihan jus buah segar dengan kualitas terbaik untuk kesehatan dan kesegaran Anda
                </p>
            </div>

            <!-- Search Bar -->
            <div class="max-w-md mx-auto mb-12 fade-in">
                <div class="relative">
                    <input type="text" id="searchInput" 
                           placeholder="Cari jus favorit Anda..." 
                           class="w-full px-6 py-4 rounded-full border border-gray-200 focus:border-orange-500 focus:ring-2 focus:ring-orange-200 transition duration-300 shadow-lg">
                    <i class="fas fa-search absolute right-6 top-1/2 transform -translate-y-1/2 text-gray-400"></i>
                </div>
            </div>

            <!-- Products Grid -->
            <div id="product-list" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-8">
                <?php foreach ($products as $product): 
                    $avg_rating = floatval($product['avg_rating']);
                    $total_reviews = intval($product['total_reviews']);
                ?>
                <div class="product-card fade-in" data-name="<?php echo htmlspecialchars($product['name']); ?>">
                    <div class="product-image">
                        <img src="<?php echo $product['image']; ?>" 
                             alt="<?php echo htmlspecialchars($product['name']); ?>" 
                             class="w-full h-48 object-cover">
                        <div class="absolute top-4 right-4">
                            <span class="bg-orange-500 text-white px-3 py-1 rounded-full text-sm font-bold">
                                Fresh
                            </span>
                        </div>
                    </div>
                    
                    <div class="p-6">
                        <h3 class="text-xl font-bold text-gray-800 mb-2">
                            <?php echo htmlspecialchars($product['name']); ?>
                        </h3>
                        <p class="text-gray-600 text-sm mb-4 line-clamp-2">
                            <?php echo htmlspecialchars($product['description']); ?>
                        </p>
                        
                        <!-- Rating Section -->
                        <div class="flex items-center justify-between mb-4">
                            <div class="flex items-center space-x-2">
                                <div class="flex text-yellow-400">
                                    <?php
                                    for ($i = 1; $i <= 5; $i++) {
                                        if ($i <= floor($avg_rating)) {
                                            echo '<i class="fas fa-star"></i>';
                                        } elseif ($i == ceil($avg_rating) && ($avg_rating - floor($avg_rating)) >= 0.5) {
                                            echo '<i class="fas fa-star-half-alt"></i>';
                                        } else {
                                            echo '<i class="far fa-star"></i>';
                                        }
                                    }
                                    ?>
                                </div>
                                <span class="text-sm text-gray-500">
                                    (<?php echo $total_reviews; ?> ulasan)
                                </span>
                            </div>
                            <span class="text-2xl font-bold text-orange-500">
                                Rp <?php echo number_format($product['price'], 0, ',', '.'); ?>
                            </span>
                        </div>

                        <!-- Action Buttons -->
                        <div class="flex space-x-2">
                            <button 
                                onclick="handleReviewAction(<?php echo $product['id']; ?>)"
                                class="flex-1 bg-orange-500 text-white py-3 rounded-lg font-semibold hover:bg-orange-600 transition duration-300 flex items-center justify-center space-x-2">
                                <i class="fas fa-star"></i>
                                <span>Beri Ulasan</span>
                            </button>
                            
                            <button 
                                onclick="handleCartAction('<?php echo htmlspecialchars($product['name']); ?>', <?php echo $product['price']; ?>)"
                                class="flex-1 border border-orange-500 text-orange-500 py-3 rounded-lg font-semibold hover:bg-orange-500 hover:text-white transition duration-300 flex items-center justify-center space-x-2">
                                <i class="fas fa-cart-plus"></i>
                                <span>Keranjang</span>
                            </button>
                        </div>

                        <!-- Quick Review Link -->
                        <a href="product_reviews.php?product_id=<?php echo $product['id']; ?>" 
                           class="block text-center text-orange-500 hover:text-orange-600 text-sm mt-3 font-semibold">
                            Lihat semua ulasan →
                        </a>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Featured Reviews Section -->
    <section id="ulasan" class="py-20 bg-gradient-to-br from-orange-50 to-yellow-50">
        <div class="container mx-auto px-6">
            <div class="text-center mb-16 fade-in">
                <h2 class="text-4xl md:text-5xl font-bold text-gray-800 mb-4">
                    Ulasan <span class="text-orange-500">Pelanggan</span>
                </h2>
                <p class="text-xl text-gray-600 max-w-2xl mx-auto">
                    Lihat apa kata mereka tentang pengalaman menikmati jus segar kami
                </p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                <?php if (count($featuredReviews) > 0): ?>
                    <?php foreach ($featuredReviews as $review): 
                        $review_images = $review['review_images'] ? json_decode($review['review_images'], true) : [];
                    ?>
                    <div class="review-card fade-in">
                        <div class="flex items-center space-x-4 mb-4">
                            <div class="w-12 h-12 bg-orange-500 rounded-full flex items-center justify-center text-white font-bold">
                                <?php echo strtoupper(substr($review['user_name'], 0, 1)); ?>
                            </div>
                            <div>
                                <h4 class="font-bold text-gray-800"><?php echo htmlspecialchars($review['user_name']); ?></h4>
                                <div class="flex text-yellow-400 text-sm">
                                    <?php
                                    for ($i = 1; $i <= 5; $i++) {
                                        echo $i <= $review['rating'] ? '<i class="fas fa-star"></i>' : '<i class="far fa-star"></i>';
                                    }
                                    ?>
                                </div>
                            </div>
                        </div>
                        
                        <p class="text-gray-600 mb-4 line-clamp-3">
                            "<?php echo htmlspecialchars($review['review']); ?>"
                        </p>
                        
                        <?php if (!empty($review_images)): ?>
                        <div class="review-images">
                            <?php foreach (array_slice($review_images, 0, 3) as $image): ?>
                            <img src="<?php echo $image; ?>" 
                                 alt="Review photo" 
                                 class="review-image"
                                 onclick="openImageModal('<?php echo $image; ?>')">
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>
                        
                        <div class="flex items-center justify-between mt-4 pt-4 border-t border-gray-100">
                            <span class="text-sm text-gray-500">
                                <?php echo htmlspecialchars($review['product_name']); ?>
                            </span>
                            <span class="text-sm text-gray-400">
                                <?php echo date('d M Y', strtotime($review['created_at'])); ?>
                            </span>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="col-span-3 text-center py-12">
                        <i class="fas fa-comment-slash text-5xl text-gray-300 mb-4"></i>
                        <h3 class="text-xl font-semibold text-gray-500 mb-2">Belum ada ulasan</h3>
                        <p class="text-gray-400">Jadilah yang pertama memberikan ulasan!</p>
                    </div>
                <?php endif; ?>
            </div>

            <div class="text-center mt-12 fade-in">
                <a href="all_reviews.php" 
                   class="inline-flex items-center space-x-2 bg-orange-500 text-white px-8 py-4 rounded-full font-bold text-lg hover:bg-orange-600 transition duration-300">
                    <span>Lihat Semua Ulasan</span>
                    <i class="fas fa-arrow-right"></i>
                </a>
            </div>
        </div>
    </section>

    <!-- About Section -->
    <section id="tentang" class="py-20 bg-white">
        <div class="container mx-auto px-6">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-12 items-center">
                <div class="fade-in">
                    <h2 class="text-4xl md:text-5xl font-bold text-gray-800 mb-6">
                        Tentang <span class="text-orange-500">JusSegar</span>
                    </h2>
                    <p class="text-lg text-gray-600 mb-6 leading-relaxed">
                        JusSegar hadir untuk memberikan pengalaman terbaik dalam menikmati jus buah alami. 
                        Kami percaya bahwa kesehatan dimulai dari apa yang kita konsumsi sehari-hari.
                    </p>
                    <div class="space-y-4">
                        <div class="flex items-center space-x-4">
                            <div class="w-12 h-12 bg-green-100 rounded-full flex items-center justify-center text-green-600">
                                <i class="fas fa-leaf"></i>
                            </div>
                            <div>
                                <h4 class="font-bold text-gray-800">100% Alami</h4>
                                <p class="text-gray-600">Tanpa bahan pengawet dan tambahan gula</p>
                            </div>
                        </div>
                        <div class="flex items-center space-x-4">
                            <div class="w-12 h-12 bg-blue-100 rounded-full flex items-center justify-center text-blue-600">
                                <i class="fas fa-shipping-fast"></i>
                            </div>
                            <div>
                                <h4 class="font-bold text-gray-800">Segar Setiap Hari</h4>
                                <p class="text-gray-600">Dibuat fresh setiap pagi dengan buah pilihan</p>
                            </div>
                        </div>
                        <div class="flex items-center space-x-4">
                            <div class="w-12 h-12 bg-purple-100 rounded-full flex items-center justify-center text-purple-600">
                                <i class="fas fa-award"></i>
                            </div>
                            <div>
                                <h4 class="font-bold text-gray-800">Kualitas Terbaik</h4>
                                <p class="text-gray-600">Buah-buahan premium dengan standar tinggi</p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="fade-in">
                    <div class="grid grid-cols-2 gap-4">
                        <img src="https://images.unsplash.com/photo-1550258987-190a2d41a8ba?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=1000&q=80" 
                             alt="Fresh Juice" 
                             class="rounded-2xl shadow-lg">
                        <img src="https://images.unsplash.com/photo-1621506289937-a8e4df240d0b?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=1000&q=80" 
                             alt="Fruits" 
                             class="rounded-2xl shadow-lg mt-8">
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Location Section -->
    <section id="lokasi" class="py-20 bg-gray-900 text-white">
        <div class="container mx-auto px-6">
            <div class="text-center mb-16 fade-in">
                <h2 class="text-4xl md:text-5xl font-bold mb-4">
                    Kunjungi <span class="text-orange-500">Outlet</span> Kami
                </h2>
                <p class="text-xl text-gray-300 max-w-2xl mx-auto">
                    Datang langsung ke outlet kami untuk pengalaman terbaik menikmati jus segar
                </p>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-12 items-center">
                <div class="fade-in">
                    <div class="bg-gray-800 rounded-2xl p-8">
                        <h3 class="text-2xl font-bold mb-6">Informasi Outlet</h3>
                        <div class="space-y-4">
                            <div class="flex items-center space-x-4">
                                <i class="fas fa-map-marker-alt text-orange-500 text-xl"></i>
                                <div>
                                    <h4 class="font-bold">Alamat</h4>
                                    <p class="text-gray-300">Jl. Alamanda Regency Blok K14 No 1e, Tambun Utara, Bekasi 17510</p>
                                </div>
                            </div>
                            <div class="flex items-center space-x-4">
                                <i class="fas fa-clock text-orange-500 text-xl"></i>
                                <div>
                                    <h4 class="font-bold">Jam Operasional</h4>
                                    <p class="text-gray-300">Setiap Hari: 07:00 - 22:00 WIB</p>
                                </div>
                            </div>
                            <div class="flex items-center space-x-4">
                                <i class="fas fa-phone text-orange-500 text-xl"></i>
                                <div>
                                    <h4 class="font-bold">Telepon</h4>
                                    <p class="text-gray-300">+62 812-3456-7890</p>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mt-8">
                            <a href="https://maps.google.com/?q=Jl.+Alamanda+Regency+Blok+K14+No+1e,+Tambun+Utara,+Bekasi" 
                               target="_blank"
                               class="inline-flex items-center space-x-2 bg-orange-500 text-white px-6 py-3 rounded-lg font-semibold hover:bg-orange-600 transition duration-300">
                                <i class="fas fa-directions"></i>
                                <span>Buka di Google Maps</span>
                            </a>
                        </div>
                    </div>
                </div>
                
                <div class="fade-in">
                    <div class="rounded-2xl overflow-hidden shadow-2xl">
                        <iframe 
                            src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3966.218281713049!2d107.04821797499657!3d-6.234393293760024!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x2e698c3e2d5d366f%3A0x4c2c2e1a3d0a0a0!2sJl.%20Alamanda%20Regency%20Blok%20K14%20No%201e%2C%20Tambun%20Utara%2C%20Bekasi%2C%20Jawa%20Barat%2017510!5e0!3m2!1sen!2sid!4v1640000000000!5m2!1sen!2sid" 
                            width="100%" 
                            height="400" 
                            style="border:0;" 
                            allowfullscreen="" 
                            loading="lazy" 
                            referrerpolicy="no-referrer-when-downgrade">
                        </iframe>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-gray-800 text-white py-12">
        <div class="container mx-auto px-6">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-8">
                <div>
                    <div class="flex items-center space-x-2 mb-4">
                        <div class="w-8 h-8 bg-orange-500 rounded-full flex items-center justify-center">
                            <i class="fas fa-glass-whiskey text-white"></i>
                        </div>
                        <span class="text-xl font-bold">Jus<span class="text-orange-500">Segar</span></span>
                    </div>
                    <p class="text-gray-400">
                        Menyajikan jus buah segar dengan kualitas terbaik untuk kesehatan Anda.
                    </p>
                </div>
                
                <div>
                    <h4 class="font-bold mb-4">Quick Links</h4>
                    <ul class="space-y-2 text-gray-400">
                        <li><a href="#beranda" class="hover:text-orange-500 transition">Beranda</a></li>
                        <li><a href="#menu" class="hover:text-orange-500 transition">Menu</a></li>
                        <li><a href="#ulasan" class="hover:text-orange-500 transition">Ulasan</a></li>
                        <li><a href="#tentang" class="hover:text-orange-500 transition">Tentang</a></li>
                    </ul>
                </div>
                
                <div>
                    <h4 class="font-bold mb-4">Kontak</h4>
                    <ul class="space-y-2 text-gray-400">
                        <li class="flex items-center space-x-2">
                            <i class="fas fa-phone text-orange-500"></i>
                            <span>+62 812-3456-7890</span>
                        </li>
                        <li class="flex items-center space-x-2">
                            <i class="fas fa-envelope text-orange-500"></i>
                            <span>hello@jussegar.com</span>
                        </li>
                        <li class="flex items-center space-x-2">
                            <i class="fas fa-map-marker-alt text-orange-500"></i>
                            <span>Bekasi, Indonesia</span>
                        </li>
                    </ul>
                </div>
                
                <div>
                    <h4 class="font-bold mb-4">Follow Kami</h4>
                    <div class="flex space-x-4">
                        <a href="#" class="w-10 h-10 bg-gray-700 rounded-full flex items-center justify-center hover:bg-orange-500 transition">
                            <i class="fab fa-facebook-f"></i>
                        </a>
                        <a href="#" class="w-10 h-10 bg-gray-700 rounded-full flex items-center justify-center hover:bg-orange-500 transition">
                            <i class="fab fa-instagram"></i>
                        </a>
                        <a href="#" class="w-10 h-10 bg-gray-700 rounded-full flex items-center justify-center hover:bg-orange-500 transition">
                            <i class="fab fa-twitter"></i>
                        </a>
                        <a href="#" class="w-10 h-10 bg-gray-700 rounded-full flex items-center justify-center hover:bg-orange-500 transition">
                            <i class="fab fa-whatsapp"></i>
                        </a>
                    </div>
                </div>
            </div>
            
            <div class="border-t border-gray-700 mt-8 pt-8 text-center text-gray-400">
                <p>&copy; 2024 JusSegar. All rights reserved. Dibuat dengan <i class="fas fa-heart text-red-500"></i></p>
            </div>
        </div>
    </footer>

    <!-- Floating Action Button -->
    <div class="fab" onclick="scrollToTop()">
        <i class="fas fa-arrow-up"></i>
    </div>

    <!-- Login Modal -->
    <div class="modal" id="loginModal">
        <div class="modal-content">
            <div class="p-8">
                <div class="text-center mb-6">
                    <div class="w-16 h-16 bg-orange-500 rounded-full flex items-center justify-center mx-auto mb-4">
                        <i class="fas fa-user text-white text-2xl"></i>
                    </div>
                    <h3 class="text-2xl font-bold text-gray-800">Login Diperlukan</h3>
                    <p class="text-gray-600 mt-2">Silakan login untuk memberikan ulasan atau berbelanja</p>
                </div>
                
                <div class="flex space-x-4">
                    <button onclick="closeModal('loginModal')" class="flex-1 bg-gray-200 text-gray-800 py-3 rounded-lg font-semibold hover:bg-gray-300 transition">
                        Nanti Saja
                    </button>
                    <a href="index.php" class="flex-1 bg-orange-500 text-white py-3 rounded-lg font-semibold hover:bg-orange-600 transition text-center">
                        Login / Daftar
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Image Modal -->
    <div class="modal" id="imageModal" onclick="closeModal('imageModal')">
        <div class="modal-content" style="background: transparent; box-shadow: none; max-width: 90vw;">
            <img id="modalImage" src="" alt="Full size" class="max-w-full max-h-full rounded-lg">
        </div>
    </div>

    <script>
        // Check login status
        const isLogin = <?php echo $isLogin ? 'true' : 'false'; ?>;

        // Handle review action
        function handleReviewAction(productId) {
            if (!isLogin) {
                showLoginNotification();
                return;
            }
            openReviewModal(productId);
        }

        // Handle cart action
        function handleCartAction(name, price) {
            if (!isLogin) {
                showLoginNotification();
                return;
            }
            addToCart(name, price);
        }

        // Show login notification
        function showLoginNotification() {
            const notification = document.getElementById('loginNotification');
            notification.classList.add('show');
            
            // Auto hide after 5 seconds
            setTimeout(() => {
                hideLoginNotification();
            }, 5000);
        }

        // Hide login notification
        function hideLoginNotification() {
            const notification = document.getElementById('loginNotification');
            notification.classList.remove('show');
        }

        // Search functionality
        function searchProduct() {
            const input = document.getElementById("searchInput").value.toLowerCase();
            const products = document.querySelectorAll("#product-list > div");
            
            products.forEach(product => {
                const name = product.getAttribute("data-name").toLowerCase();
                if (name.includes(input)) {
                    product.style.display = "block";
                } else {
                    product.style.display = "none";
                }
            });
        }

        // Modal functions
        function showLoginModal() {
            document.getElementById('loginModal').style.display = 'flex';
        }

        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
        }

        function openImageModal(src) {
            document.getElementById('modalImage').src = src;
            document.getElementById('imageModal').style.display = 'flex';
        }

        // Scroll to top
        function scrollToTop() {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }

        // Add to cart (simulation)
        function addToCart(name, price) {
            const Toast = {
                init() {
                    this.hideTimeout = null;
                    this.el = document.createElement('div');
                    this.el.className = 'toast';
                    document.body.appendChild(this.el);
                },

                show(message) {
                    clearTimeout(this.hideTimeout);
                    this.el.textContent = message;
                    this.el.className = 'toast toast-visible';
                    this.hideTimeout = setTimeout(() => {
                        this.el.classList.remove('toast-visible');
                    }, 3000);
                }
            };

            Toast.init();
            Toast.show(`✅ ${name} ditambahkan ke keranjang!`);
        }

        // Fade in animation on scroll
        function checkFadeIn() {
            const fadeElements = document.querySelectorAll('.fade-in');
            fadeElements.forEach(el => {
                const elementTop = el.getBoundingClientRect().top;
                const elementVisible = 150;
                if (elementTop < window.innerHeight - elementVisible) {
                    el.classList.add('visible');
                }
            });
        }

        // Review modal function
        function openReviewModal(productId) {
            fetch(`rating_modal.php?product_id=${productId}`)
                .then(response => response.text())
                .then(html => {
                    document.body.insertAdjacentHTML('beforeend', html);
                    document.getElementById('ratingModal').style.display = 'flex';
                })
                .catch(error => {
                    console.error('Error loading rating modal:', error);
                    alert('Gagal memuat form ulasan. Silakan refresh halaman.');
                });
        }

        // Event listeners
        document.addEventListener('DOMContentLoaded', function() {
            // Search input
            const searchInput = document.getElementById('searchInput');
            if (searchInput) {
                searchInput.addEventListener('input', searchProduct);
            }
            
            // Scroll events
            window.addEventListener('scroll', checkFadeIn);
            checkFadeIn(); // Initial check
            
            // Close modals on outside click
            document.addEventListener('click', function(e) {
                if (e.target.classList.contains('modal')) {
                    e.target.style.display = 'none';
                }
            });

            // Smooth scrolling for navigation links
            document.querySelectorAll('a[href^="#"]').forEach(anchor => {
                anchor.addEventListener('click', function (e) {
                    e.preventDefault();
                    const target = document.querySelector(this.getAttribute('href'));
                    if (target) {
                        target.scrollIntoView({
                            behavior: 'smooth',
                            block: 'start'
                        });
                    }
                });
            });
        });
    </script>
</body>
</html>