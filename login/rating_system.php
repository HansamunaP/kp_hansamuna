<?php
session_start();
if (!isset($_SESSION['user'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

include "db.php";

$user_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $product_id = intval($_POST['product_id']);
    $rating = intval($_POST['rating']);
    $review = trim($_POST['review'] ?? '');
    
    // Validasi rating
    if ($rating < 1 || $rating > 5) {
        echo json_encode(['success' => false, 'message' => 'Rating harus antara 1-5']);
        exit;
    }
    
    // Cek apakah user sudah membeli produk ini
    $purchase_check = $conn->query("
        SELECT od.id 
        FROM order_details od 
        JOIN orders o ON od.order_id = o.id 
        WHERE o.user_id = $user_id 
        AND od.product_name = (SELECT name FROM products WHERE id = $product_id)
        AND o.status = 'completed'
        LIMIT 1
    ");
    
    if ($purchase_check->num_rows == 0) {
        echo json_encode(['success' => false, 'message' => 'Anda harus membeli produk ini terlebih dahulu sebelum memberikan rating']);
        exit;
    }
    
    // Cek apakah sudah memberikan rating untuk produk ini
    $existing_rating = $conn->query("
        SELECT id FROM product_ratings 
        WHERE user_id = $user_id AND product_id = $product_id
    ");
    
    if ($existing_rating->num_rows > 0) {
        // Update rating yang sudah ada
        $stmt = $conn->prepare("UPDATE product_ratings SET rating = ?, review = ? WHERE user_id = ? AND product_id = ?");
        $stmt->bind_param("isii", $rating, $review, $user_id, $product_id);
    } else {
        // Insert rating baru
        $stmt = $conn->prepare("INSERT INTO product_ratings (user_id, product_id, rating, review) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("iiis", $user_id, $product_id, $rating, $review);
    }
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Rating berhasil disimpan']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Gagal menyimpan rating: ' . $conn->error]);
    }
    
    $stmt->close();
    exit;
}

// GET request - ambil data rating
if (isset($_GET['product_id'])) {
    $product_id = intval($_GET['product_id']);
    
    // Ambil rating user untuk produk ini
    $user_rating = $conn->query("
        SELECT rating, review 
        FROM product_ratings 
        WHERE user_id = $user_id AND product_id = $product_id
    ")->fetch_assoc();
    
    // Ambil rating rata-rata dan total reviews
    $product_stats = $conn->query("
        SELECT 
            AVG(rating) as avg_rating,
            COUNT(*) as total_ratings,
            COUNT(CASE WHEN review IS NOT NULL AND review != '' THEN 1 END) as total_reviews
        FROM product_ratings 
        WHERE product_id = $product_id
    ")->fetch_assoc();
    
    // Ambil reviews terbaru
    $recent_reviews = $conn->query("
        SELECT pr.rating, pr.review, pr.created_at, u.name 
        FROM product_ratings pr 
        JOIN users u ON pr.user_id = u.id 
        WHERE pr.product_id = $product_id AND pr.review IS NOT NULL AND pr.review != ''
        ORDER BY pr.created_at DESC 
        LIMIT 5
    ")->fetch_all(MYSQLI_ASSOC);
    
    header('Content-Type: application/json');
    echo json_encode([
        'user_rating' => $user_rating,
        'stats' => $product_stats,
        'recent_reviews' => $recent_reviews
    ]);
    exit;
}
?>