<?php
// Lokasi: src/views/pages/buyer/detail.php
$page_title = 'Detail Produk';
$active_page = 'products';

requireLogin();
requireBuyer();

global $koneksi;
require_once __DIR__ . '/../../../config/config.php';
require_once HELPER_PATH . 'db_helper.php';
require_once HELPER_PATH . 'sanitize_helper.php';

$product_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($product_id <= 0) {
    setFlash('error', 'Produk tidak ditemukan.');
    header('Location: index.php?page=buyer/dashboard');
    exit;
}

$product = db_fetch_one(
    $koneksi,
    "SELECT p.*, u.name as seller_name, c.name as category_name 
     FROM products p 
     LEFT JOIN users u ON p.seller_id = u.id 
     LEFT JOIN categories c ON p.category_id = c.id 
     WHERE p.id = ? AND p.status = 'available'",
    [$product_id],
    'i'
);

if (!$product) {
    setFlash('error', 'Produk tidak ditemukan atau sudah terjual.');
    header('Location: index.php?page=buyer/dashboard');
    exit;
}

$reviews = db_fetch_all(
    $koneksi,
    "SELECT r.*, u.name as user_name 
     FROM reviews r 
     LEFT JOIN users u ON r.user_id = u.id 
     WHERE r.product_id = ? 
     ORDER BY r.id DESC",
    [$product_id],
    'i'
);

$avg_rating = 0;
if (count($reviews) > 0) {
    $total = 0;
    foreach ($reviews as $r) { $total += $r['rating']; }
    $avg_rating = round($total / count($reviews), 1);
}

$cart_check = db_fetch_one(
    $koneksi,
    "SELECT * FROM cart WHERE user_id = ? AND product_id = ?",
    [getUserId(), $product_id],
    'ii'
);
$in_cart = $cart_check !== null;
?>
<div class="detail-container">
    <div class="detail-back">
        <a href="index.php?page=buyer/dashboard" class="btn btn-secondary btn-sm">
            <i class="fas fa-arrow-left"></i> Kembali
        </a>
    </div>

    <div class="detail-content">
        <div class="detail-image">
            <?php if (!empty($product['image']) && $product['image'] != 'default.jpg') : ?>
                <img src="/EAS_SECONDHANDMARKETPLACE_ILHAMSAPUTRA_202410715063/uploads/products/<?php echo $product['image']; ?>" alt="<?php echo safeEcho($product['name']); ?>">
            <?php else : ?>
                <div class="image-placeholder">
                    <i class="fas fa-box-open"></i>
                </div>
            <?php endif; ?>
            <span class="condition-badge <?php echo $product['condition_status']; ?>">
                <?php echo $product['condition_status'] === 'new' ? 'Baru' : 'Bekas'; ?>
            </span>
        </div>

        <div class="detail-info">
            <div class="detail-category"><?php echo safeEcho($product['category_name'] ?? 'Lainnya'); ?></div>
            <h1 class="detail-title"><?php echo safeEcho($product['name']); ?></h1>
            <div class="detail-price">Rp <?php echo number_format($product['price'], 0, ',', '.'); ?></div>
            
            <div class="detail-meta">
                <div class="meta-item"><i class="fas fa-user"></i> <span>Penjual: <strong><?php echo safeEcho($product['seller_name'] ?? 'Unknown'); ?></strong></span></div>
                <div class="meta-item"><i class="fas fa-tag"></i> <span>Kondisi: <strong><?php echo $product['condition_status'] === 'new' ? 'Baru' : 'Bekas'; ?></strong></span></div>
                <div class="meta-item"><i class="fas fa-star"></i> <span>Rating: <strong><?php echo $avg_rating > 0 ? $avg_rating . ' / 5' : 'Belum ada rating'; ?></strong></span></div>
            </div>

            <div class="detail-description">
                <h3>Deskripsi Produk</h3>
                <p><?php echo nl2br(safeEcho($product['description'])); ?></p>
            </div>

            <?php if ($in_cart) : ?>
                <div class="alert alert-info">Produk sudah ada di keranjang Anda.</div>
            <?php else : ?>
                <form method="POST" action="index.php" class="detail-cart-form">
                    <input type="hidden" name="action" value="add_to_cart">
                    <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                    <?php echo csrfField(); ?>
                    <button type="submit" class="btn btn-primary btn-lg btn-block">
                        <i class="fas fa-cart-plus"></i> Tambah ke Keranjang
                    </button>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <div class="review-section">
        <div class="review-header">
            <h2>Ulasan Produk</h2>
            <?php if (count($reviews) > 0) : ?>
            <span class="review-count"><?php echo count($reviews); ?> ulasan</span>
            <?php endif; ?>
        </div>

        <?php if (count($reviews) > 0) : ?>
            <div class="review-list">
                <?php foreach ($reviews as $r) : ?>
                <div class="review-item">
                    <div class="review-user"><i class="fas fa-user-circle"></i> <span><?php echo safeEcho($r['user_name']); ?></span></div>
                    <div class="review-rating">
                        <?php for ($i = 1; $i <= 5; $i++) : ?>
                            <i class="fas fa-star <?php echo $i <= $r['rating'] ? 'active' : ''; ?>"></i>
                        <?php endfor; ?>
                    </div>
                    <div class="review-date"><?php echo date('d M Y', strtotime($r['created_at'])); ?></div>
                    <p class="review-comment"><?php echo safeEcho($r['comment']); ?></p>
                </div>
                <?php endforeach; ?>
            </div>
        <?php else : ?>
            <div class="empty-review">
                <i class="fas fa-comment-slash"></i>
                <p>Belum ada ulasan untuk produk ini.</p>
                <p class="empty-sub">Jadilah yang pertama memberi ulasan!</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<style>
.detail-container { max-width: 1000px; margin: 0 auto; padding: 0 20px; }
.detail-back { margin-bottom: 20px; }
.detail-content { display: grid; grid-template-columns: 1fr 1fr; gap: 40px; background: var(--black-light); border-radius: var(--radius); padding: 30px; border: 1px solid rgba(255, 215, 0, 0.08); margin-bottom: 40px; }
.detail-image { position: relative; background: var(--black); border-radius: var(--radius); overflow: hidden; min-height: 300px; display: flex; align-items: center; justify-content: center; }
.detail-image img { width: 100%; height: 100%; max-height: 400px; object-fit: contain; }
.image-placeholder { width: 100%; height: 300px; display: flex; align-items: center; justify-content: center; }
.image-placeholder i { font-size: 80px; color: var(--grey-dark); }
.detail-image .condition-badge { position: absolute; top: 15px; right: 15px; padding: 6px 16px; border-radius: 20px; font-size: 12px; font-weight: 600; text-transform: uppercase; }
.detail-category { color: var(--gold); font-size: 14px; font-weight: 600; margin-bottom: 8px; }
.detail-title { font-size: 28px; font-weight: 700; color: var(--white); margin: 0 0 10px; }
.detail-price { font-size: 32px; font-weight: 800; color: var(--gold); margin-bottom: 20px; }
.detail-meta { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; padding: 15px 0; border-top: 1px solid var(--grey-dark); border-bottom: 1px solid var(--grey-dark); margin-bottom: 20px; }
.meta-item { color: var(--grey-light); font-size: 14px; }
.meta-item i { color: var(--gold); width: 18px; }
.detail-description h3 { color: var(--white); font-size: 16px; margin-bottom: 10px; }
.detail-description p { color: var(--grey-light); line-height: 1.8; font-size: 14px; }
.detail-cart-form { margin-top: 20px; }
.btn-block { width: 100%; justify-content: center; }
.review-section { background: var(--black-light); border-radius: var(--radius); padding: 30px; border: 1px solid rgba(255, 215, 0, 0.08); }
.review-header { display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid var(--grey-dark); padding-bottom: 15px; margin-bottom: 20px; }
.review-header h2 { color: var(--white); font-size: 20px; margin: 0; }
.review-count { color: var(--grey); font-size: 14px; }
.review-list { display: flex; flex-direction: column; gap: 20px; }
.review-item { background: var(--black); padding: 18px 20px; border-radius: var(--radius); border: 1px solid var(--grey-dark); }
.review-user { display: flex; align-items: center; gap: 10px; margin-bottom: 5px; }
.review-user i { font-size: 24px; color: var(--gold); }
.review-user span { font-weight: 600; color: var(--white); }
.review-rating { margin-bottom: 5px; }
.review-rating i { color: var(--grey-dark); font-size: 14px; }
.review-rating i.active { color: var(--gold); }
.review-date { font-size: 12px; color: var(--grey); margin-bottom: 8px; }
.review-comment { color: var(--grey-light); font-size: 14px; margin: 0; line-height: 1.6; }
.empty-review { text-align: center; padding: 40px 20px; color: var(--grey); }
.empty-review i { font-size: 40px; color: var(--grey-dark); margin-bottom: 15px; }
.empty-sub { font-size: 13px; color: var(--grey-dark); }
@media (max-width: 768px) {
    .detail-content { grid-template-columns: 1fr; gap: 25px; padding: 20px; }
    .detail-image { min-height: 200px; }
    .detail-image img { max-height: 250px; }
    .detail-title { font-size: 22px; }
    .detail-price { font-size: 26px; }
    .detail-meta { grid-template-columns: 1fr; }
    .review-section { padding: 20px; }
}
@media (max-width: 480px) {
    .detail-content { padding: 15px; }
    .detail-image { min-height: 150px; }
    .detail-image img { max-height: 200px; }
    .detail-title { font-size: 18px; }
    .detail-price { font-size: 22px; }
}
</style>