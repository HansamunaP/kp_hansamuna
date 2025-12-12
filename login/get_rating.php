[file name]: get_ratings.php
[file content begin]
<?php
session_start();
include "db.php";

if (!isset($_SESSION['user']) || $_SESSION['role'] !== 'admin') {
    header("HTTP/1.1 403 Forbidden");
    exit;
}

if (isset($_GET['product_id'])) {
    $product_id = intval($_GET['product_id']);
    
    // Ambil nama produk
    $productQuery = $conn->prepare("SELECT name FROM products WHERE id = ?");
    $productQuery->bind_param("i", $product_id);
    $productQuery->execute();
    $productResult = $productQuery->get_result();
    $product = $productResult->fetch_assoc();
    
    // Ambil data rating
    $ratingQuery = $conn->prepare("
        SELECT u.name as user_name, pr.rating, pr.created_at 
        FROM product_ratings pr 
        JOIN users u ON pr.user_id = u.id 
        WHERE pr.product_id = ? 
        ORDER BY pr.created_at DESC
    ");
    $ratingQuery->bind_param("i", $product_id);
    $ratingQuery->execute();
    $ratingResult = $ratingQuery->get_result();
    
    $ratings = [];
    while ($row = $ratingResult->fetch_assoc()) {
        $ratings[] = $row;
    }
    
    // Hitung rata-rata rating
    $avgQuery = $conn->prepare("SELECT AVG(rating) as average_rating FROM product_ratings WHERE product_id = ?");
    $avgQuery->bind_param("i", $product_id);
    $avgQuery->execute();
    $avgResult = $avgQuery->get_result();
    $avgRating = $avgResult->fetch_assoc()['average_rating'];
    
    // Kirim response JSON
    header('Content-Type: application/json');
    echo json_encode([
        'product_name' => $product['name'],
        'average_rating' => round($avgRating, 1),
        'ratings' => $ratings
    ]);
} else {
    header("HTTP/1.1 400 Bad Request");
    echo json_encode(['error' => 'Product ID is required']);
}
?>
[file content end]