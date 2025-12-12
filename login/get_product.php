<?php
session_start();
if (!isset($_SESSION['user']) || !in_array($_SESSION['role'], ['admin', 'penjualan'])) {
    header('HTTP/1.1 403 Forbidden');
    exit;
}

include "db.php";

if (isset($_GET['id'])) {
    $productId = intval($_GET['id']);
    $query = $conn->query("SELECT * FROM products WHERE id = $productId");
    
    if ($query->num_rows > 0) {
        $product = $query->fetch_assoc();
        header('Content-Type: application/json');
        echo json_encode($product);
    } else {
        header('HTTP/1.1 404 Not Found');
        echo json_encode(['error' => 'Product not found']);
    }
} else {
    header('HTTP/1.1 400 Bad Request');
    echo json_encode(['error' => 'Product ID required']);
}
?>