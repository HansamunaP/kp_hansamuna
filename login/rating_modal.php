<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    die("User not logged in");
}

$product_id = intval($_GET['product_id']);
include "db.php";

// Get product info
$productQuery = $conn->prepare("SELECT name FROM products WHERE id = ?");
$productQuery->bind_param("i", $product_id);
$productQuery->execute();
$product = $productQuery->get_result()->fetch_assoc();
?>

<div class="modal" id="ratingModal">
    <div class="modal-content" style="max-width: 600px;">
        <div class="modal-header">
            <h3 class="modal-title">Beri Rating & Ulasan</h3>
            <button type="button" onclick="closeRatingModal()" class="close-btn">&times;</button>
        </div>
        
        <div class="modal-body">
            <div class="product-info">
                <h4><?php echo htmlspecialchars($product['name']); ?></h4>
            </div>
            
            <form id="ratingForm" enctype="multipart/form-data">
                <input type="hidden" name="product_id" value="<?php echo $product_id; ?>">
                
                <!-- Rating Stars -->
                <div class="rating-section">
                    <label>Rating Produk</label>
                    <div class="star-rating large">
                        <input type="radio" id="star5-modal" name="rating" value="5">
                        <label for="star5-modal" title="5 stars">★</label>
                        <input type="radio" id="star4-modal" name="rating" value="4">
                        <label for="star4-modal" title="4 stars">★</label>
                        <input type="radio" id="star3-modal" name="rating" value="3">
                        <label for="star3-modal" title="3 stars">★</label>
                        <input type="radio" id="star2-modal" name="rating" value="2">
                        <label for="star2-modal" title="2 stars">★</label>
                        <input type="radio" id="star1-modal" name="rating" value="1">
                        <label for="star1-modal" title="1 star">★</label>
                    </div>
                </div>
                
                <!-- Review Text -->
                <div class="form-group">
                    <label for="review">Ulasan Anda</label>
                    <textarea id="review" name="review" rows="4" placeholder="Bagikan pengalaman Anda tentang produk ini..." maxlength="500"></textarea>
                    <div class="char-count"><span id="charCount">0</span>/500 karakter</div>
                </div>
                
                <!-- Image Upload -->
                <div class="form-group">
                    <label for="reviewImages">Upload Foto (Maks 3 gambar)</label>
                    <input type="file" id="reviewImages" name="review_images[]" multiple accept="image/*" style="display: none;">
                    <div class="image-upload-area" onclick="document.getElementById('reviewImages').click()">
                        <i class="fas fa-camera"></i>
                        <p>Klik untuk upload foto</p>
                        <small>Format: JPG, PNG (Maks 2MB per gambar)</small>
                    </div>
                    <div id="imagePreview" class="image-preview"></div>
                </div>
            </form>
        </div>
        
        <div class="modal-footer">
            <button type="button" class="btn btn-cancel" onclick="closeRatingModal()">Batal</button>
            <button type="button" class="btn btn-primary" onclick="submitRating()">Kirim Ulasan</button>
        </div>
    </div>
</div>

<style>
.rating-section {
    text-align: center;
    margin-bottom: 20px;
    padding: 20px;
    background: #f8f9fa;
    border-radius: 10px;
}

.rating-section label {
    display: block;
    margin-bottom: 15px;
    font-weight: 600;
    color: #333;
}

.star-rating.large {
    direction: rtl;
    display: inline-block;
    font-size: 2.5rem;
}

.star-rating.large input[type=radio] {
    display: none;
}

.star-rating.large label {
    color: #ddd;
    cursor: pointer;
    padding: 0 5px;
    transition: color 0.2s;
}

.star-rating.large input[type=radio]:checked ~ label,
.star-rating.large label:hover,
.star-rating.large label:hover ~ label {
    color: #ffc107;
}

.image-upload-area {
    border: 2px dashed #ddd;
    border-radius: 10px;
    padding: 30px;
    text-align: center;
    cursor: pointer;
    transition: border-color 0.3s;
    background: #fafafa;
}

.image-upload-area:hover {
    border-color: #4361ee;
}

.image-upload-area i {
    font-size: 2rem;
    color: #666;
    margin-bottom: 10px;
}

.image-preview {
    display: flex;
    gap: 10px;
    margin-top: 15px;
    flex-wrap: wrap;
}

.preview-item {
    position: relative;
    width: 100px;
    height: 100px;
    border-radius: 8px;
    overflow: hidden;
}

.preview-item img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.remove-image {
    position: absolute;
    top: 5px;
    right: 5px;
    background: rgba(0,0,0,0.7);
    color: white;
    border: none;
    border-radius: 50%;
    width: 20px;
    height: 20px;
    cursor: pointer;
    font-size: 12px;
}

.char-count {
    text-align: right;
    font-size: 0.8rem;
    color: #666;
    margin-top: 5px;
}

.modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 20px;
    border-bottom: 1px solid #eee;
}

.close-btn {
    background: none;
    border: none;
    font-size: 1.5rem;
    cursor: pointer;
    color: #666;
}

.modal-body {
    padding: 20px;
}

.modal-footer {
    padding: 20px;
    border-top: 1px solid #eee;
    text-align: right;
    display: flex;
    gap: 10px;
    justify-content: flex-end;
}
</style>

<script>
let selectedImages = [];

function openRatingModal(productId) {
    // Load modal content via AJAX
    fetch(`rating_modal.php?product_id=${productId}`)
        .then(response => response.text())
        .then(html => {
            document.body.insertAdjacentHTML('beforeend', html);
            document.getElementById('ratingModal').style.display = 'flex';
            initRatingModal();
        });
}

function closeRatingModal() {
    const modal = document.getElementById('ratingModal');
    if (modal) {
        modal.remove();
    }
}

function initRatingModal() {
    // Character count for review
    const reviewTextarea = document.getElementById('review');
    const charCount = document.getElementById('charCount');
    
    reviewTextarea.addEventListener('input', function() {
        charCount.textContent = this.value.length;
    });

    // Image upload handling
    const fileInput = document.getElementById('reviewImages');
    fileInput.addEventListener('change', handleImageUpload);
}

function handleImageUpload(e) {
    const files = e.target.files;
    const preview = document.getElementById('imagePreview');
    const maxFiles = 3;
    
    if (files.length + selectedImages.length > maxFiles) {
        alert(`Maksimal ${maxFiles} gambar yang diizinkan`);
        return;
    }
    
    for (let file of files) {
        if (file.size > 2 * 1024 * 1024) {
            alert(`File ${file.name} terlalu besar. Maksimal 2MB.`);
            continue;
        }
        
        if (!file.type.startsWith('image/')) {
            alert(`File ${file.name} bukan gambar`);
            continue;
        }
        
        const reader = new FileReader();
        reader.onload = function(e) {
            const previewItem = document.createElement('div');
            previewItem.className = 'preview-item';
            previewItem.innerHTML = `
                <img src="${e.target.result}" alt="Preview">
                <button type="button" class="remove-image" onclick="removeImage(this)">&times;</button>
            `;
            preview.appendChild(previewItem);
            
            selectedImages.push({
                file: file,
                preview: previewItem
            });
        };
        reader.readAsDataURL(file);
    }
    
    // Reset file input
    e.target.value = '';
}

function removeImage(button) {
    const previewItem = button.parentElement;
    const index = selectedImages.findIndex(item => item.preview === previewItem);
    
    if (index !== -1) {
        selectedImages.splice(index, 1);
        previewItem.remove();
    }
}

function submitRating() {
    const formData = new FormData(document.getElementById('ratingForm'));
    const rating = formData.get('rating');
    
    if (!rating) {
        alert('Silakan beri rating terlebih dahulu');
        return;
    }
    
    // Append selected images
    selectedImages.forEach((item, index) => {
        formData.append(`review_images[${index}]`, item.file);
    });
    
    // Show loading
    const submitBtn = document.querySelector('.modal-footer .btn-primary');
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Mengirim...';
    submitBtn.disabled = true;
    
    fetch('save_rating_review.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.status === 'success') {
            alert(data.message);
            closeRatingModal();
            location.reload(); // Refresh to show new review
        } else {
            alert(data.message);
        }
    })
    .catch(error => {
        alert('Terjadi kesalahan: ' + error);
    })
    .finally(() => {
        submitBtn.innerHTML = 'Kirim Ulasan';
        submitBtn.disabled = false;
    });
}
</script>