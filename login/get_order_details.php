[file name]: get_order_details.php
[file content begin]
<?php
session_start();
if (!isset($_SESSION['admin'])) {
    header("HTTP/1.1 403 Forbidden");
    exit;
}

include "db.php";

$orderId = intval($_GET['order_id']);

// Ambil data pesanan
$orderQuery = $conn->query("
    SELECT o.*, u.name as user_name 
    FROM orders o 
    JOIN users u ON o.user_id = u.id 
    WHERE o.id = $orderId
");
$order = $orderQuery->fetch_assoc();

// Ambil detail pesanan
$detailQuery = $conn->query("
    SELECT * FROM order_details 
    WHERE order_id = $orderId
");
$details = $detailQuery->fetch_all(MYSQLI_ASSOC);

header('Content-Type: application/json');
echo json_encode([
    'order' => $order,
    'details' => $details
]);
?>
[file content end]