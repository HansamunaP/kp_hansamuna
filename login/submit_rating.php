<?php
session_start();

// Database connection
$host = "localhost";
$username = "root";
$password = "";
$database = "order_tracking";

$conn = mysqli_connect($host, $username, $password, $database);

if (!$conn) {
    $_SESSION['error'] = "Koneksi database gagal";
    header("Location: order_tracking_with_rating.php");
    exit;
}

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $order_id = mysqli_real_escape_string($conn, $_POST['order_id']);
    $rating = mysqli_real_escape_string($conn, $_POST['rating']);
    $review = mysqli_real_escape_string($conn, trim($_POST['review']));
    
    // Validasi input
    if(empty($rating) || empty($order_id)) {
        $_SESSION['error'] = "Rating harus diisi";
        header("Location: order_tracking_with_rating.php?order_code=" . $order_id);
        exit;
    }
    
    // Simpan rating ke database
    $sql = "INSERT INTO order_ratings (order_id, rating, review, created_at) VALUES ('$order_id', '$rating', '$review', NOW())";
    
    if(mysqli_query($conn, $sql)) {
        $_SESSION['success'] = "🎉 Terima kasih! Rating Anda telah berhasil disimpan.";
    } else {
        $_SESSION['error'] = "😔 Maaf, terjadi kesalahan. Silakan coba lagi.";
    }
    
    // Redirect kembali ke halaman tracking dengan order code
    $order_sql = "SELECT order_code FROM orders WHERE id = '$order_id'";
    $order_result = mysqli_query($conn, $order_sql);
    $order_data = mysqli_fetch_assoc($order_result);
    
    header("Location: order_tracking_with_rating.php?order_code=" . $order_data['order_code']);
    exit;
}

mysqli_close($conn);
?>