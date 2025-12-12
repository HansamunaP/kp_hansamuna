<?php
session_start();
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Pastikan user sudah login
    if (!isset($_SESSION['user_id'])) {
        header("Location: login.php");
        exit();
    }

    $user_id = $_SESSION['user_id'];
    $product_id = $_POST['product_id'] ?? null;
    $rating = $_POST['rating'] ?? null;
    $review = $_POST['review'] ?? null;

    // Validasi input
    if (!$product_id || !$rating) {
        header("Location: product_reviews.php?error=Data rating tidak lengkap");
        exit();
    }

    if ($review && strlen(trim($review)) < 10) {
        header("Location: product_reviews.php?error=Review harus minimal 10 karakter");
        exit();
    }

    try {
        // Cek apakah user sudah memberikan rating untuk produk ini
        $check_sql = "SELECT id FROM product_ratings WHERE user_id = ? AND product_id = ?";
        $check_stmt = $conn->prepare($check_sql);
        $check_stmt->bind_param("ii", $user_id, $product_id);
        $check_stmt->execute();
        
        if ($check_stmt->get_result()->num_rows > 0) {
            header("Location: product_reviews.php?error=Anda sudah memberikan rating untuk produk ini");
            exit();
        }

        // Insert rating baru
        $stmt = $conn->prepare("INSERT INTO product_ratings (user_id, product_id, rating, review, created_at) VALUES (?, ?, ?, ?, NOW())");
        $review_text = $review ? trim($review) : null;
        $stmt->bind_param("iiis", $user_id, $product_id, $rating, $review_text);
        
        if ($stmt->execute()) {
            header("Location: product_reviews.php?success=Terima kasih! Rating Anda berhasil dikirim.");
            exit();
        } else {
            header("Location: product_reviews.php?error=Gagal menyimpan rating. Silakan coba lagi.");
            exit();
        }
    } catch (Exception $e) {
        error_log("Error saving rating: " . $e->getMessage());
        header("Location: product_reviews.php?error=Terjadi kesalahan sistem. Silakan coba lagi.");
        exit();
    }
} else {
    header("Location: product_reviews.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rating Jus - Juice Shop</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .rating-stars {
            color: #FFD700;
            font-size: 1.1rem;
        }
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
        <div class="text-center mb-8">
            <h1 class="text-4xl font-bold text-gray-800 mb-4">Rating & Review Jus</h1>
            <p class="text-lg text-gray-600">Lihat jus mana yang paling disukai pelanggan</p>
            <div class="mt-4 flex justify-center gap-4">
                <a href="product_reviews.php" class="bg-orange-500 hover:bg-orange-600 text-white px-6 py-2 rounded-lg font-semibold transition inline-block">
                    <i class="fas fa-star mr-2"></i>Beri Rating
                </a>
                <a href="dashboard.php#menu" class="bg-green-500 hover:bg-green-600 text-white px-6 py-2 rounded-lg font-semibold transition inline-block">
                    <i class="fas fa-shopping-cart mr-2"></i>Pesan Jus
                </a>
            </div>
        </div>

        <!-- Statistik Rating -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
            <div class="bg-white rounded-xl shadow-lg p-6 text-center">
                <div class="text-3xl font-bold text-orange-500 mb-2"><?php echo count($rated_products); ?></div>
                <div class="text-gray-600">Jus yang Sudah Di-rating</div>
            </div>
            <div class="bg-white rounded-xl shadow-lg p-6 text-center">
                <div class="text-3xl font-bold text-green-500 mb-2">
                    <?php 
                    $total_ratings = array_sum(array_column($rated_products, 'total_ratings'));
                    echo $total_ratings; 
                    ?>
                </div>
                <div class="text-gray-600">Total Rating</div>
            </div>
            <div class="bg-white rounded-xl shadow-lg p-6 text-center">
                <div class="text-3xl font-bold text-blue-500 mb-2">
                    <?php 
                    $total_reviews = array_sum(array_column($rated_products, 'total_reviews'));
                    echo $total_reviews; 
                    ?>
                </div>
                <div class="text-gray-600">Total Review</div>
            </div>
        </div>

        <!-- Daftar Jus Terbaik -->
        <div class="bg-white rounded-xl shadow-lg p-6 mb-8">
            <h2 class="text-2xl font-bold text-gray-800 mb-6 flex items-center gap-2">
                <i class="fas fa-trophy text-yellow-500"></i>
                Jus Terbaik Berdasarkan Rating
            </h2>
            
            <?php if (count($rated_products) > 0): ?>
                <div class="space-y-4">
                    <?php foreach ($rated_products as $index => $product): 
                        $avg_rating = round($product['avg_rating'], 1);
                    ?>
                    <div class="flex items-center gap-4 p-4 border rounded-lg hover:bg-gray-50 transition">
                        <div class="flex-shrink-0">
                            <div class="w-16 h-16 bg-orange-100 rounded-lg flex items-center justify-center text-orange-600 font-bold text-lg">
                                #<?php echo $index + 1; ?>
                            </div>
                        </div>
                        
                        <img src="<?php echo $product['image'] ?: 'default-juice.jpg'; ?>" 
                             alt="<?php echo htmlspecialchars($product['name']); ?>" 
                             class="w-16 h-16 object-cover rounded-lg">
                        
                        <div class="flex-1">
                            <h3 class="font-semibold text-gray-800 text-lg"><?php echo htmlspecialchars($product['name']); ?></h3>
                            <p class="text-gray-600 text-sm"><?php echo htmlspecialchars($product['description']); ?></p>
                            
                            <div class="flex items-center gap-4 mt-2">
                                <div class="flex items-center gap-2">
                                    <div class="rating-stars">
                                        <?php 
                                        $full_stars = floor($avg_rating);
                                        $empty_stars = 5 - $full_stars;
                                        echo str_repeat('★', $full_stars) . str_repeat('☆', $empty_stars); 
                                        ?>
                                    </div>
                                    <span class="font-bold text-gray-800"><?php echo $avg_rating; ?></span>
                                </div>
                                <span class="text-gray-500 text-sm">(<?php echo $product['total_ratings']; ?> rating)</span>
                            </div>
                        </div>
                        
                        <div class="text-right">
                            <div class="text-2xl font-bold text-orange-600">Rp <?php echo number_format($product['price'], 0, ',', '.'); ?></div>
                            <button onclick="showProductReviews(<?php echo $product['id']; ?>)" 
                                    class="text-orange-500 hover:text-orange-600 font-medium text-sm mt-1">
                                Lihat Reviews
                            </button>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="text-center py-8">
                    <i class="fas fa-star text-gray-300 text-6xl mb-4"></i>
                    <h3 class="text-xl font-semibold text-gray-600 mb-2">Belum Ada Rating</h3>
                    <p class="text-gray-500">Jadilah yang pertama memberikan rating untuk jus kami!</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Reviews Terbaru -->
        <div class="bg-white rounded-xl shadow-lg p-6">
            <h2 class="text-2xl font-bold text-gray-800 mb-6 flex items-center gap-2">
                <i class="fas fa-comments text-blue-500"></i>
                Reviews Terbaru dari Pelanggan
            </h2>
            
            <?php if (count($recent_reviews) > 0): ?>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <?php foreach ($recent_reviews as $review): ?>
                    <div class="border rounded-lg p-4 hover:shadow-md transition">
                        <div class="flex items-start gap-3 mb-3">
                            <div class="w-10 h-10 bg-gradient-to-br from-orange-400 to-yellow-300 rounded-full flex items-center justify-center text-white font-bold">
                                <?php echo strtoupper(substr($review['user_name'], 0, 1)); ?>
                            </div>
                            <div class="flex-1">
                                <div class="font-semibold text-gray-800"><?php echo htmlspecialchars($review['user_name']); ?></div>
                                <div class="text-sm text-gray-500"><?php echo date('d M Y', strtotime($review['created_at'])); ?></div>
                            </div>
                            <div class="rating-stars text-sm">
                                <?php echo str_repeat('★', $review['rating']) . str_repeat('☆', 5 - $review['rating']); ?>
                            </div>
                        </div>
                        
                        <div class="mb-2">
                            <span class="font-medium text-gray-700"><?php echo htmlspecialchars($review['product_name']); ?></span>
                        </div>
                        
                        <p class="text-gray-700">"<?php echo htmlspecialchars($review['review']); ?>"</p>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="text-center py-8">
                    <i class="fas fa-comment-slash text-gray-300 text-6xl mb-4"></i>
                    <h3 class="text-xl font-semibold text-gray-600 mb-2">Belum Ada Reviews</h3>
                    <p class="text-gray-500">Belum ada yang memberikan review untuk jus kami.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Modal Reviews Produk -->
    <div id="reviews-modal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center hidden z-50">
        <div class="bg-white rounded-xl shadow-2xl max-w-2xl w-full mx-4 max-h-[80vh] overflow-hidden">
            <div class="flex justify-between items-center p-6 border-b">
                <h3 class="text-xl font-bold text-gray-800" id="modal-title">Reviews Produk</h3>
                <button onclick="closeReviews()" class="text-gray-500 hover:text-gray-700">
                    <i class="fas fa-times text-2xl"></i>
                </button>
            </div>
            <div class="p-6 overflow-y-auto">
                <div id="reviews-content"></div>
            </div>
        </div>
    </div>

    <script>
        async function showProductReviews(productId) {
            try {
                const response = await fetch(`rating_system.php?product_id=${productId}`);
                const data = await response.json();
                
                const modal = document.getElementById('reviews-modal');
                const content = document.getElementById('reviews-content');
                const title = document.getElementById('modal-title');
                
                let html = `
                    <div class="mb-6 p-4 bg-orange-50 rounded-lg">
                        <div class="flex items-center gap-4">
                            <div class="text-3xl font-bold text-orange-600">${parseFloat(data.stats.avg_rating || 0).toFixed(1)}</div>
                            <div>
                                <div class="rating-stars text-xl">${generateStars(parseFloat(data.stats.avg_rating || 0))}</div>
                                <div class="text-gray-600">${data.stats.total_ratings || 0} total ratings</div>
                            </div>
                        </div>
                    </div>
                `;
                
                if (data.recent_reviews && data.recent_reviews.length > 0) {
                    html += '<div class="space-y-4">';
                    data.recent_reviews.forEach(review => {
                        html += `
                            <div class="border-b pb-4">
                                <div class="flex justify-between items-start mb-2">
                                    <div>
                                        <span class="font-semibold">${review.name}</span>
                                        <div class="rating-stars text-sm">${generateStars(review.rating)}</div>
                                    </div>
                                    <span class="text-sm text-gray-500">${new Date(review.created_at).toLocaleDateString('id-ID')}</span>
                                </div>
                                ${review.review ? `<p class="text-gray-700">${review.review}</p>` : ''}
                            </div>
                        `;
                    });
                    html += '</div>';
                } else {
                    html += '<p class="text-gray-500 text-center py-8">Belum ada reviews untuk produk ini</p>';
                }
                
                content.innerHTML = html;
                modal.classList.remove('hidden');
            } catch (error) {
                console.error('Error loading reviews:', error);
            }
        }

        function generateStars(rating) {
            let stars = '';
            const fullStars = Math.floor(rating);
            const hasHalfStar = rating % 1 >= 0.5;
            
            for (let i = 1; i <= 5; i++) {
                if (i <= fullStars) {
                    stars += '★';
                } else if (i === fullStars + 1 && hasHalfStar) {
                    stars += '⯨';
                } else {
                    stars += '☆';
                }
            }
            return stars;
        }

        function closeReviews() {
            document.getElementById('reviews-modal').classList.add('hidden');
        }

        // Close modal when clicking outside
        document.getElementById('reviews-modal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeReviews();
            }
        });
    </script>
</body>
</html>