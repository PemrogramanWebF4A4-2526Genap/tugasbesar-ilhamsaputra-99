<?php
// Lokasi: src/views/pages/buyer/review.php
// Halaman Beri Review
$page_title = 'Beri Review';
$active_page = 'orders';

requireLogin();
requireBuyer();

global $koneksi;

// 🔥 PATH ABSOLUT
require_once __DIR__ . '/../../../config/config.php';
require_once HELPER_PATH . 'db_helper.php';
require_once HELPER_PATH . 'sanitize_helper.php';

$user_id = getUserId();
$order_id = isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0;
$product_id = isset($_GET['product_id']) ? (int)$_GET['product_id'] : 0;

if ($order_id <= 0 || $product_id <= 0) {
    setFlash('error', 'Data tidak valid.');
    header('Location: index.php?page=buyer/orders');
    exit;
}

// Validasi: order milik user & status completed
$order = db_fetch_one(
    $koneksi,
    "SELECT * FROM orders WHERE id = ? AND buyer_id = ? AND status = 'completed'",
    [$order_id, $user_id],
    'ii'
);

if (!$order) {
    setFlash('error', 'Order tidak ditemukan atau belum selesai.');
    header('Location: index.php?page=buyer/orders');
    exit;
}

// Validasi: produk ada di order tersebut
$order_item = db_fetch_one(
    $koneksi,
    "SELECT oi.*, p.name as product_name, p.seller_id 
     FROM order_items oi
     JOIN products p ON oi.product_id = p.id
     WHERE oi.order_id = ? AND oi.product_id = ?",
    [$order_id, $product_id],
    'ii'
);

if (!$order_item) {
    setFlash('error', 'Produk tidak ditemukan di pesanan ini.');
    header('Location: index.php?page=buyer/orders');
    exit;
}

// Cek apakah sudah pernah review
$existing_review = db_fetch_one(
    $koneksi,
    "SELECT * FROM reviews WHERE user_id = ? AND product_id = ? AND order_id = ?",
    [$user_id, $product_id, $order_id],
    'iii'
);

if ($existing_review) {
    setFlash('info', 'Anda sudah memberikan review untuk produk ini.');
    header('Location: index.php?page=buyer/orders');
    exit;
}

// Proses submit review
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF Validation
    if (!isset($_POST['csrf_token']) || !validateCSRFToken($_POST['csrf_token'])) {
        setFlash('error', 'Token keamanan tidak valid.');
        header('Location: index.php?page=buyer/review&order_id=' . $order_id . '&product_id=' . $product_id);
        exit;
    }
    
    $rating = isset($_POST['rating']) ? (int)$_POST['rating'] : 0;
    $comment = sanitizeString($_POST['comment'] ?? '');
    
    if ($rating < 1 || $rating > 5) {
        setFlash('error', 'Rating harus 1-5.');
        header('Location: index.php?page=buyer/review&order_id=' . $order_id . '&product_id=' . $product_id);
        exit;
    }
    
    if (empty($comment)) {
        setFlash('error', 'Komentar wajib diisi.');
        header('Location: index.php?page=buyer/review&order_id=' . $order_id . '&product_id=' . $product_id);
        exit;
    }
    
    // 🔥 FIX: Parameter types harus sesuai jumlah parameter (5 = 'iiiss')
    db_insert(
        $koneksi,
        "INSERT INTO reviews (product_id, user_id, order_id, rating, comment) VALUES (?, ?, ?, ?, ?)",
        [$product_id, $user_id, $order_id, $rating, $comment],
        'iiiss'  // ✅ 5 karakter untuk 5 parameter
    );
    
    // Notifikasi ke seller
    $seller_message = "Pembeli memberikan review untuk produk #$product_id: " . $rating . " bintang";
    db_insert(
        $koneksi,
        "INSERT INTO notifications (user_id, message) VALUES (?, ?)",
        [$order_item['seller_id'], $seller_message],
        'is'
    );
    
    setFlash('success', 'Terima kasih atas review Anda!');
    header('Location: index.php?page=buyer/orders');
    exit;
}
?>
<div class="review-container">
    <h1 class="review-title"><i class="fas fa-star"></i> Beri Review</h1>

    <div class="review-content">
        <div class="review-product">
            <h3>Produk: <?php echo safeEcho($order_item['product_name']); ?></h3>
            <p>Order #<?php echo $order_id; ?></p>
        </div>

        <form method="POST">
            <?php echo csrfField(); ?>
            
            <div class="form-group">
                <label>Rating</label>
                <div class="star-rating">
                    <input type="radio" name="rating" value="5" id="star5">
                    <label for="star5"><i class="fas fa-star"></i></label>
                    <input type="radio" name="rating" value="4" id="star4">
                    <label for="star4"><i class="fas fa-star"></i></label>
                    <input type="radio" name="rating" value="3" id="star3">
                    <label for="star3"><i class="fas fa-star"></i></label>
                    <input type="radio" name="rating" value="2" id="star2">
                    <label for="star2"><i class="fas fa-star"></i></label>
                    <input type="radio" name="rating" value="1" id="star1" checked>
                    <label for="star1"><i class="fas fa-star"></i></label>
                </div>
                <span class="rating-text" id="ratingText">1 Bintang</span>
            </div>

            <div class="form-group">
                <label for="comment">Komentar</label>
                <textarea name="comment" id="comment" rows="5" placeholder="Bagikan pengalaman Anda menggunakan produk ini..." required></textarea>
            </div>

            <button type="submit" name="submit_review" class="btn btn-primary btn-block">
                <i class="fas fa-paper-plane"></i> Kirim Review
            </button>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const stars = document.querySelectorAll('.star-rating input');
    const ratingText = document.getElementById('ratingText');
    
    const ratingLabels = ['', '1 Bintang - Sangat Buruk', '2 Bintang - Buruk', '3 Bintang - Cukup', '4 Bintang - Baik', '5 Bintang - Sangat Baik'];
    
    stars.forEach(function(star) {
        star.addEventListener('change', function() {
            const val = parseInt(this.value);
            ratingText.textContent = ratingLabels[val];
            
            document.querySelectorAll('.star-rating label').forEach(function(label) {
                label.style.color = 'var(--grey-dark)';
            });
            document.querySelectorAll('.star-rating input:checked ~ label').forEach(function(label) {
                label.style.color = 'var(--gold)';
            });
        });
    });
    
    const checked = document.querySelector('.star-rating input:checked');
    if (checked) {
        const val = parseInt(checked.value);
        ratingText.textContent = ratingLabels[val];
    }
});
</script>

<style>
.review-container {
    max-width: 600px;
    margin: 0 auto;
    padding: 0 20px;
}

.review-title {
    font-size: 28px;
    color: var(--white);
    margin-bottom: 30px;
    border-bottom: 2px solid var(--gold);
    padding-bottom: 15px;
}

.review-content {
    background: var(--black-light);
    padding: 30px;
    border-radius: var(--radius);
    border: 1px solid rgba(255, 215, 0, 0.08);
}

.review-product {
    margin-bottom: 25px;
    padding-bottom: 15px;
    border-bottom: 1px solid var(--grey-dark);
}

.review-product h3 {
    color: var(--white);
    font-size: 18px;
    margin: 0;
}

.review-product p {
    color: var(--grey);
    font-size: 13px;
    margin: 5px 0 0;
}

.star-rating {
    display: flex;
    flex-direction: row-reverse;
    gap: 5px;
    justify-content: flex-end;
}

.star-rating input {
    display: none;
}

.star-rating label {
    font-size: 30px;
    color: var(--grey-dark);
    cursor: pointer;
    transition: var(--transition);
}

.star-rating label:hover,
.star-rating label:hover ~ label {
    color: var(--gold);
}

.star-rating input:checked ~ label {
    color: var(--gold);
}

.rating-text {
    display: block;
    margin-top: 8px;
    color: var(--grey-light);
    font-size: 14px;
}

.review-content .form-group {
    margin-bottom: 18px;
}

.review-content .form-group label {
    display: block;
    margin-bottom: 5px;
    font-weight: 600;
    color: var(--grey-light);
    font-size: 14px;
}

.review-content .form-group textarea {
    width: 100%;
    padding: 12px 16px;
    border-radius: 8px;
    border: 1px solid var(--grey-dark);
    background: var(--black);
    color: var(--white);
    font-family: 'Poppins', sans-serif;
    resize: vertical;
    transition: var(--transition);
}

.review-content .form-group textarea:focus {
    border-color: var(--gold);
    outline: none;
}

.btn-block {
    width: 100%;
    justify-content: center;
}

@media (max-width: 480px) {
    .review-title {
        font-size: 22px;
    }
    
    .review-content {
        padding: 20px;
    }
    
    .star-rating label {
        font-size: 24px;
    }
}
</style>