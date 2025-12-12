<?php
// update_order_auto.php - Auto update status order
include "db.php";

// Ambil pesanan yang perlu di-update
$orders = $conn->query("
    SELECT * FROM orders 
    WHERE status NOT IN ('completed', 'cancelled')
    AND created_at >= DATE_SUB(NOW(), INTERVAL 1 HOUR)
    ORDER BY created_at ASC
");

date_default_timezone_set('Asia/Jakarta');

while ($order = $orders->fetch_assoc()) {
    $order_id = $order['id'];
    $current_status = $order['status'];
    $created_time = strtotime($order['created_at']);
    $current_time = time();
    $minutes_passed = ($current_time - $created_time) / 60;
    
    $new_status = $current_status;
    
    // Logic auto update berdasarkan waktu
    if ($current_status == 'paid' && $minutes_passed >= 1) {
        $new_status = 'process';
    } 
    elseif ($current_status == 'process' && $minutes_passed >= 3) {
        $new_status = 'packing';
    }
    elseif ($current_status == 'packing' && $minutes_passed >= 5) {
        $new_status = 'shipping';
    }
    elseif ($current_status == 'shipping' && $minutes_passed >= 8) {
        $new_status = 'completed';
    }
    
    // Update jika status berubah
    if ($new_status != $current_status) {
        $update = $conn->prepare("UPDATE orders SET status = ? WHERE id = ?");
        $update->bind_param("si", $new_status, $order_id);
        
        if ($update->execute()) {
            error_log("Order #$order_id updated: $current_status -> $new_status (After: " . round($minutes_passed) . " minutes)");
        }
        $update->close();
    }
}

echo "Auto update completed at " . date('Y-m-d H:i:s');
?>