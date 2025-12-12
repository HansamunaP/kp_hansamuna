<?php
session_start();
include "db.php";

$product_id = isset($_GET['product_id']) ? intval($_GET['product_id']) : 1;

// Get product info
$productQuery = $conn->prepare("SELECT * FROM products WHERE id = ?");
$productQuery->bind_param("i", $product_id);
$productQuery->execute();
$productResult = $productQuery->get_result();
$product = $productResult->fetch_assoc();

if (!$product) {
    die("Produk tidak ditemukan");
}

// Get approved reviews with user info - PERBAIKAN: Hapus kondisi status
$reviewsQuery = $conn->prepare("
    SELECT pr.*, u.name as user_name 
    FROM product_ratings pr 
    JOIN users u ON pr.user_id = u.id 
    WHERE pr.product_id = ? 
    ORDER BY pr.created_at DESC
");
$reviewsQuery->bind_param("i", $product_id);
$reviewsQuery->execute();
$reviewsResult = $reviewsQuery->get_result();
$reviews = $reviewsResult->fetch_all(MYSQLI_ASSOC);

// Calculate average rating - PERBAIKAN: Hapus kondisi status
$avgRatingQuery = $conn->prepare("
    SELECT AVG(rating) as avg_rating, COUNT(*) as total_reviews 
    FROM product_ratings 
    WHERE product_id = ?
");
$avgRatingQuery->bind_param("i", $product_id);
$avgRatingQuery->execute();
$ratingResult = $avgRatingQuery->get_result();
$ratingStats = $ratingResult->fetch_assoc();

// Jika tidak ada rating, set default
$avg_rating = $ratingStats['avg_rating'] ? round($ratingStats['avg_rating'], 1) : 0;
$total_reviews = $ratingStats['total_reviews'] ? $ratingStats['total_reviews'] : 0;
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ulasan Produk - <?php echo htmlspecialchars($product['name']); ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        .review-container {
            max-width: 800px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .product-header {
            display: flex;
            align-items: center;
            gap: 20px;
            margin-bottom: 30px;
            padding: 20px;
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }
        
        .product-header img {
            width: 100px;
            height: 100px;
            object-fit: cover;
            border-radius: 10px;
        }
        
        .rating-summary {
            text-align: center;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 30px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }
        
        .avg-rating {
            font-size: 4rem;
            font-weight: bold;
            color: #ffd700;
            text-shadow: 0 2px 10px rgba(0,0,0,0.3);
        }
        
        .review-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 20px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
            border-left: 4px solid #667eea;
        }
        
        .review-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 15px;
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .user-avatar {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 18px;
        }
        
        .review-images {
            display: flex;
            gap: 10px;
            margin-top: 15px;
            flex-wrap: wrap;
        }
        
        .review-image {
            width: 100px;
            height: 100px;
            border-radius: 10px;
            object-fit: cover;
            cursor: pointer;
            transition: transform 0.2s;
            box-shadow: 0 3px 10px rgba(0,0,0,0.2);
        }
        
        .review-image:hover {
            transform: scale(1.05);
        }
        
        .no-reviews {
            text-align: center;
            padding: 60px 20px;
            color: #666;
        }
        
        .stars {
            color: #ffd700;
            font-size: 1.1rem;
        }
        
        .review-date {
            color: #888;
            font-size: 0.9rem;
        }
        
        .review-text {
            color: #333;
            line-height: 1.6;
            margin-bottom: 10px;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            padding: 12px 25px;
            border-radius: 25px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }
        
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100vw;
            height: 100vh;
            background: rgba(0,0,0,0.8);
            backdrop-filter: blur(10px);
            z-index: 1000;
            align-items: center;
            justify-content: center;
        }
        
        .modal-content {
            background: transparent;
            border: none;
            max-width: 90vw;
            max-height: 90vh;
        }
        
        .modal-content img {
            border-radius: 10px;
            box-shadow: 0 20px 50px rgba(0,0,0,0.5);
        }
    </style>
</head>
<body class="bg-gray-50 min-h-screen">
    <!-- Navigation -->
    <nav class="bg-white shadow-lg py-4">
        <div class="container mx-auto px-6">
            <div class="flex justify-between items-center">
                <a href="beranda.php" class="text-2xl font-bold text-purple-600">
                    <i class="fas fa-arrow-left mr-2"></i>
                    Kembali
                </a>
                <h1 class="text-xl font-semibold text-gray-800">Ulasan Produk</h1>
            </div>
        </div>
    </nav>

    <div class="review-container">
        <!-- Product Header -->
        <div class="product-header">
            <img src="<?php echo $product['image']; ?>" alt="<?php echo htmlspecialchars($product['name']); ?>">
            <div>
                <h1 class="text-2xl font-bold text-gray-800"><?php echo htmlspecialchars($product['name']); ?></h1>
                <p class="text-gray-600"><?php echo htmlspecialchars($product['description']); ?></p>
                <p class="text-lg font-bold text-purple-600 mt-2">Rp <?php echo number_format($product['price'], 0, ',', '.'); ?></p>
            </div>
        </div>
        
        <!-- Rating Summary -->
        <div class="rating-summary">
            <div class="avg-rating"><?php echo $avg_rating; ?></div>
            <div class="stars text-2xl mb-2">
                <?php
                for ($i = 1; $i <= 5; $i++) {
                    if ($i <= floor($avg_rating)) {
                        echo '★';
                    } elseif ($i == ceil($avg_rating) && ($avg_rating - floor($avg_rating)) >= 0.5) {
                        echo '⯨';
                    } else {
                        echo '☆';
                    }
                }
                ?>
            </div>
            <p class="text-xl"><?php echo $total_reviews; ?> Ulasan</p>
        </div>
        
        <!-- Action Button -->
        <?php if (isset($_SESSION['user_id'])): ?>
        <div style="text-align: center; margin-bottom: 30px;">
            <button onclick="openRatingModal(<?php echo $product_id; ?>)" class="btn-primary">
                <i class="fas fa-edit"></i> Beri Ulasan
            </button>
        </div>
        <?php else: ?>
        <div style="text-align: center; margin-bottom: 30px;">
            <a href="index.php" class="btn-primary">
                <i class="fas fa-sign-in-alt"></i> Login untuk Beri Ulasan
            </a>
        </div>
        <?php endif; ?>
        
        <!-- Reviews List -->
        <div class="reviews-list">
            <?php if (count($reviews) > 0): ?>
                <?php foreach ($reviews as $review): 
                    $reviewImages = $review['review_images'] ? json_decode($review['review_images'], true) : [];
                ?>
                <div class="review-card">
                    <div class="review-header">
                        <div class="user-info">
                            <div class="user-avatar">
                                <?php echo strtoupper(substr($review['user_name'], 0, 1)); ?>
                            </div>
                            <div>
                                <strong class="text-gray-800"><?php echo htmlspecialchars($review['user_name']); ?></strong>
                                <div class="stars">
                                    <?php
                                    for ($i = 1; $i <= 5; $i++) {
                                        echo $i <= $review['rating'] ? '★' : '☆';
                                    }
                                    ?>
                                    <span class="text-yellow-600 ml-2">(<?php echo $review['rating']; ?>/5)</span>
                                </div>
                            </div>
                        </div>
                        <span class="review-date">
                            <?php echo date('d M Y', strtotime($review['created_at'])); ?>
                        </span>
                    </div>
                    
                    <?php if (!empty($review['review'])): ?>
                    <div class="review-text">
                        <?php echo nl2br(htmlspecialchars($review['review'])); ?>
                    </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($reviewImages)): ?>
                    <div class="review-images">
                        <?php foreach ($reviewImages as $image): ?>
                        <img src="<?php echo $image; ?>" alt="Review image" class="review-image" 
                             onclick="openImageModal('<?php echo $image; ?>')">
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="no-reviews">
                    <i class="fas fa-comment-slash text-5xl mb-4 text-gray-400"></i>
                    <h3 class="text-2xl font-bold text-gray-600 mb-2">Belum ada ulasan</h3>
                    <p class="text-gray-500">Jadilah yang pertama memberikan ulasan untuk produk ini!</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Image Modal -->
    <div class="modal" id="imageModal" onclick="closeImageModal()">
        <div class="modal-content">
            <img id="modalImage" src="" alt="Full size">
        </div>
    </div>

    <script>
    function openImageModal(src) {
        document.getElementById('modalImage').src = src;
        document.getElementById('imageModal').style.display = 'flex';
    }
    
    function closeImageModal() {
        document.getElementById('imageModal').style.display = 'none';
    }
    
    function openRatingModal(productId) {
        // Load modal content via AJAX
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
    
    // Close modal when clicking outside
    document.addEventListener('click', function(e) {
        if (e.target.classList.contains('modal')) {
            e.target.style.display = 'none';
        }
    });
    </script>
</body>
</html>