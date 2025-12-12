[file name]: save_rating.php
[file content begin]
<?php
session_start();
include "db.php";

if (!isset($_SESSION['user_id'])) {
    die("ERROR: User not logged in");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = $_SESSION['user_id'];
    $product_id = intval($_POST['product_id']);
    $rating = intval($_POST['rating']);
    
    // Validasi rating
    if ($rating < 1 || $rating > 5) {
        die("ERROR: Invalid rating value");
    }
    
    // Cek apakah user sudah memberikan rating untuk produk ini
    $checkQuery = $conn->prepare("SELECT id FROM product_ratings WHERE user_id = ? AND product_id = ?");
    $checkQuery->bind_param("ii", $user_id, $product_id);
    $checkQuery->execute();
    $result = $checkQuery->get_result();
    
    if ($result->num_rows > 0) {
        // Update rating yang sudah ada
        $updateQuery = $conn->prepare("UPDATE product_ratings SET rating = ? WHERE user_id = ? AND product_id = ?");
        $updateQuery->bind_param("iii", $rating, $user_id, $product_id);
        if ($updateQuery->execute()) {
            echo "OK: Rating updated";
        } else {
            echo "ERROR: " . $conn->error;
        }
    } else {
        // Insert rating baru
        $insertQuery = $conn->prepare("INSERT INTO product_ratings (user_id, product_id, rating) VALUES (?, ?, ?)");
        $insertQuery->bind_param("iii", $user_id, $product_id, $rating);
        if ($insertQuery->execute()) {
            echo "OK: Rating saved";
        } else {
            echo "ERROR: " . $conn->error;
        }
    }
} else {
    echo "ERROR: Invalid request method";
}
?>
[file content end]