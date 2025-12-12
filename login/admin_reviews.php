<?php
session_start();
if (!isset($_SESSION['user']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit;
}

include "db.php";

// Handle review actions
if (isset($_POST['action'])) {
    $review_id = intval($_POST['review_id']);
    $action = $_POST['action'];
    
    if (in_array($action, ['approve', 'reject', 'delete'])) {
        $status = $action === 'approve' ? 'approved' : ($action === 'reject' ? 'rejected' : 'pending');
        
        if ($action === 'delete') {
            $stmt = $conn->prepare("DELETE FROM product_ratings WHERE id = ?");
            $stmt->bind_param("i", $review_id);
        } else {
            $stmt = $conn->prepare("UPDATE product_ratings SET status = ? WHERE id = ?");
            $stmt->bind_param("si", $status, $review_id);
        }
        
        if ($stmt->execute()) {
            $message = "Review berhasil di" . $action . "!";
        }
        $stmt->close();
    }
}

// Get all reviews with product and user info
$reviewsQuery = $conn->query("
    SELECT pr.*, p.name as product_name, u.name as user_name, u.email as user_email
    FROM product_ratings pr
    JOIN products p ON pr.product_id = p.id
    JOIN users u ON pr.user_id = u.id
    ORDER BY pr.created_at DESC
");
$reviews = $reviewsQuery->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Kelola Ulasan</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .review-item {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            border-left: 4px solid #ddd;
        }
        
        .review-item.approved { border-left-color: #28a745; }
        .review-item.rejected { border-left-color: #dc3545; }
        .review-item.pending { border-left-color: #ffc107; }
        
        .review-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 15px;
        }
        
        .review-meta {
            display: flex;
            gap: 15px;
            align-items: center;
        }
        
        .status-badge {
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 0.8rem;
            font-weight: 600;
        }
        
        .status-pending { background: #fff3cd; color: #856404; }
        .status-approved { background: #d4edda; color: #155724; }
        .status-rejected { background: #f8d7da; color: #721c24; }
        
        .review-images {
            display: flex;
            gap: 10px;
            margin: 15px 0;
            flex-wrap: wrap;
        }
        
        .review-image {
            width: 100px;
            height: 100px;
            border-radius: 8px;
            object-fit: cover;
            cursor: pointer;
        }
        
        .action-buttons {
            display: flex;
            gap: 10px;
            margin-top: 15px;
        }
        
        .btn {
            padding: 8px 16px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 0.9rem;
        }
        
        .btn-approve { background: #28a745; color: white; }
        .btn-reject { background: #dc3545; color: white; }
        .btn-delete { background: #6c757d; color: white; }
        
        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 10px;
            text-align: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
    </style>
</head>
<body>
    <div class="container">
        <h1><i class="fas fa-comments"></i> Kelola Ulasan Pelanggan</h1>
        
        <?php
        $pendingCount = array_filter($reviews, function($r) { return $r['status'] == 'pending'; });
        $approvedCount = array_filter($reviews, function($r) { return $r['status'] == 'approved'; });
        $rejectedCount = array_filter($reviews, function($r) { return $r['status'] == 'rejected'; });
        ?>
        
        <div class="stats">
            <div class="stat-card">
                <h3><?php echo count($reviews); ?></h3>
                <p>Total Ulasan</p>
            </div>
            <div class="stat-card">
                <h3 style="color: #ffc107;"><?php echo count($pendingCount); ?></h3>
                <p>Menunggu Review</p>
            </div>
            <div class="stat-card">
                <h3 style="color: #28a745;"><?php echo count($approvedCount); ?></h3>
                <p>Disetujui</p>
            </div>
            <div class="stat-card">
                <h3 style="color: #dc3545;"><?php echo count($rejectedCount); ?></h3>
                <p>Ditolak</p>
            </div>
        </div>
        
        <div class="reviews-list">
            <?php foreach ($reviews as $review): 
                $reviewImages = $review['review_images'] ? json_decode($review['review_images'], true) : [];
            ?>
            <div class="review-item <?php echo $review['status']; ?>">
                <div class="review-header">
                    <div>
                        <div class="review-meta">
                            <strong><?php echo htmlspecialchars($review['user_name']); ?></strong>
                            <span><?php echo htmlspecialchars($review['user_email']); ?></span>
                            <span class="status-badge status-<?php echo $review['status']; ?>">
                                <?php echo strtoupper($review['status']); ?>
                            </span>
                        </div>
                        <p><strong>Produk:</strong> <?php echo htmlspecialchars($review['product_name']); ?></p>
                        <div class="stars">
                            <?php
                            for ($i = 1; $i <= 5; $i++) {
                                echo $i <= $review['rating'] ? '★' : '☆';
                            }
                            ?>
                            <span>(<?php echo $review['rating']; ?>/5)</span>
                        </div>
                    </div>
                    <span class="review-date">
                        <?php echo date('d M Y H:i', strtotime($review['created_at'])); ?>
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
                
                <div class="action-buttons">
                    <form method="POST" style="display: inline;">
                        <input type="hidden" name="review_id" value="<?php echo $review['id']; ?>">
                        
                        <?php if ($review['status'] != 'approved'): ?>
                        <button type="submit" name="action" value="approve" class="btn btn-approve">
                            <i class="fas fa-check"></i> Setujui
                        </button>
                        <?php endif; ?>
                        
                        <?php if ($review['status'] != 'rejected'): ?>
                        <button type="submit" name="action" value="reject" class="btn btn-reject">
                            <i class="fas fa-times"></i> Tolak
                        </button>
                        <?php endif; ?>
                        
                        <button type="submit" name="action" value="delete" class="btn btn-delete"
                                onclick="return confirm('Hapus ulasan ini?')">
                            <i class="fas fa-trash"></i> Hapus
                        </button>
                    </form>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Image Modal -->
    <div class="modal" id="imageModal" onclick="closeImageModal()">
        <div class="modal-content" style="background: transparent; box-shadow: none;">
            <img id="modalImage" src="" alt="Full size" style="max-width: 90vw; max-height: 90vh;">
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
    </script>
</body>
</html>