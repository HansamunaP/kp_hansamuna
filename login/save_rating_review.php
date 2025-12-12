<?php
session_start();
include "db.php";

if (!isset($_SESSION['user_id'])) {
    die(json_encode(['status' => 'error', 'message' => 'User not logged in']));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = $_SESSION['user_id'];
    $product_id = intval($_POST['product_id']);
    $rating = intval($_POST['rating']);
    $review = trim($_POST['review']);
    
    // Validasi rating
    if ($rating < 1 || $rating > 5) {
        die(json_encode(['status' => 'error', 'message' => 'Invalid rating value']));
    }
    
    // Handle image uploads
    $uploaded_images = [];
    if (!empty($_FILES['review_images']['name'][0])) {
        $uploadDir = 'uploads/reviews/';
        if (!file_exists($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }
        
        foreach ($_FILES['review_images']['tmp_name'] as $key => $tmp_name) {
            if ($_FILES['review_images']['error'][$key] === 0) {
                $fileName = time() . '_' . $user_id . '_' . basename($_FILES['review_images']['name'][$key]);
                $targetPath = $uploadDir . $fileName;
                
                if (move_uploaded_file($tmp_name, $targetPath)) {
                    $uploaded_images[] = $targetPath;
                }
            }
        }
    }
    
    // Handle existing images
    $existing_images = [];
    if (!empty($_POST['existing_images'])) {
        $existing_images = is_array($_POST['existing_images']) ? $_POST['existing_images'] : [$_POST['existing_images']];
    }
    
    // Combine existing and new images
    $all_images = array_merge($existing_images, $uploaded_images);
    $review_images = !empty($all_images) ? json_encode($all_images) : null;
    
    // Cek apakah user sudah memberikan rating untuk produk ini
    $checkQuery = $conn->prepare("SELECT id FROM product_ratings WHERE user_id = ? AND product_id = ?");
    $checkQuery->bind_param("ii", $user_id, $product_id);
    $checkQuery->execute();
    $result = $checkQuery->get_result();
    
    if ($result->num_rows > 0) {
        // Update rating yang sudah ada
        $updateQuery = $conn->prepare("UPDATE product_ratings SET rating = ?, review = ?, review_images = ?, updated_at = NOW() WHERE user_id = ? AND product_id = ?");
        $updateQuery->bind_param("issii", $rating, $review, $review_images, $user_id, $product_id);
        $query = $updateQuery;
    } else {
        // Insert rating baru
        $insertQuery = $conn->prepare("INSERT INTO product_ratings (user_id, product_id, rating, review, review_images) VALUES (?, ?, ?, ?, ?)");
        $insertQuery->bind_param("iiiss", $user_id, $product_id, $rating, $review, $review_images);
        $query = $insertQuery;
    }
    
    if ($query->execute()) {
        echo json_encode(['status' => 'success', 'message' => 'Rating dan review berhasil disimpan!']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Error: ' . $conn->error]);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method']);
}
?>