<?php
// Lokasi: src/views/pages/seller/reviews.php
// Halaman Ulasan Produk untuk Seller
$page_title = 'Ulasan Produk';
$active_page = 'reviews';

requireLogin();
requireSeller();

global $koneksi;
require_once __DIR__ . '/../../../config/config.php';
require_once HELPER_PATH . 'db_helper.php';
require_once HELPER_PATH . 'sanitize_helper.php';

$user_id = getUserId();

// Ambil semua ulasan untuk produk milik seller ini
$reviews = db_fetch_all(
    $koneksi,
    "SELECT r.*, u.name as buyer_name, p.name as product_name, p.id as product_id
     FROM reviews r
     JOIN products p ON r.product_id = p.id
     JOIN users u ON r.user_id = u.id
     WHERE p.seller_id = ?
     ORDER BY r.id DESC",
    [$user_id],
    'i'
);

// Hitung statistik rating
$total_reviews = count($reviews);
$avg_rating = 0;
$rating_counts = [1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0];

if ($total_reviews > 0) {
    $total = 0;
    foreach ($reviews as $r) {
        $total += $r['rating'];
        $rating_counts[$r['rating']]++;
    }
    $avg_rating = round($total / $total_reviews, 1);
}
?>
<div class="seller-reviews">
    <div class="page-header">
        <h1><i class="fas fa-star"></i> Ulasan Produk</h1>
        <span class="review-count">Total: <?php echo $total_reviews; ?> ulasan</span>
    </div>

    <!-- STATISTIK RATING -->
    <?php if ($total_reviews > 0) : ?>
    <div class="rating-summary">
        <div class="rating-average">
            <div class="rating-number"><?php echo $avg_rating; ?></div>
            <div class="rating-stars">
                <?php for ($i = 1; $i <= 5; $i++) : ?>
                    <i class="fas fa-star <?php echo $i <= round($avg_rating) ? 'active' : ''; ?>"></i>
                <?php endfor; ?>
            </div>
            <div class="rating-label">dari <?php echo $total_reviews; ?> ulasan</div>
        </div>
        <div class="rating-bars">
            <?php for ($i = 5; $i >= 1; $i--) : 
                $count = $rating_counts[$i] ?? 0;
                $percent = $total_reviews > 0 ? round(($count / $total_reviews) * 100) : 0;
            ?>
            <div class="rating-bar-item">
                <span class="rating-bar-label"><?php echo $i; ?> <i class="fas fa-star"></i></span>
                <div class="rating-bar-track">
                    <div class="rating-bar-fill" style="width: <?php echo $percent; ?>%;"></div>
                </div>
                <span class="rating-bar-count"><?php echo $count; ?></span>
            </div>
            <?php endfor; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- TABEL ULASAN -->
    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>Produk</th>
                    <th>Pembeli</th>
                    <th>Rating</th>
                    <th>Komentar</th>
                    <th>Tanggal</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($total_reviews > 0) : ?>
                    <?php foreach ($reviews as $r) : ?>
                    <tr>
                        <td>
                            <a href="index.php?page=buyer/detail&id=<?php echo $r['product_id']; ?>" target="_blank">
                                <?php echo safeEcho($r['product_name']); ?>
                            </a>
                        </td>
                        <td><?php echo safeEcho($r['buyer_name']); ?></td>
                        <td>
                            <?php for ($i = 1; $i <= 5; $i++) : ?>
                                <i class="fas fa-star <?php echo $i <= $r['rating'] ? 'active' : ''; ?>" style="font-size:14px;"></i>
                            <?php endfor; ?>
                            <span style="color:var(--grey); font-size:12px; margin-left:5px;">(<?php echo $r['rating']; ?>)</span>
                        </td>
                        <td><?php echo safeEcho($r['comment']); ?></td>
                        <td><?php echo date('d M Y', strtotime($r['created_at'])); ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php else : ?>
                    <tr>
                        <td colspan="5" class="empty-row">Belum ada ulasan untuk produk Anda.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php if ($total_reviews > 0) : ?>
    <div class="info-box">
        <h4><i class="fas fa-info-circle"></i> Tips Meningkatkan Rating</h4>
        <ul>
            <li>✨ Pastikan deskripsi produk sesuai dengan kondisi barang</li>
            <li>📸 Upload foto produk yang jelas dan menarik</li>
            <li>📦 Kirim pesanan dengan cepat dan aman</li>
            <li>💬 Tanggapi ulasan pembeli dengan baik</li>
        </ul>
    </div>
    <?php endif; ?>
</div>

<style>
.seller-reviews {
    max-width: 1100px;
    margin: 0 auto;
    padding: 0 20px;
}

.page-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 25px;
    flex-wrap: wrap;
    gap: 10px;
}

.page-header h1 {
    font-size: 28px;
    color: var(--white);
    margin: 0;
}

.page-header h1 i {
    color: var(--gold);
}

.review-count {
    color: var(--grey);
    font-size: 14px;
}

/* ============================================
   RATING SUMMARY
   ============================================ */
.rating-summary {
    display: grid;
    grid-template-columns: 200px 1fr;
    gap: 30px;
    background: var(--black-light);
    padding: 24px 30px;
    border-radius: var(--radius);
    border: 1px solid rgba(255, 215, 0, 0.08);
    margin-bottom: 25px;
}

.rating-average {
    text-align: center;
    display: flex;
    flex-direction: column;
    justify-content: center;
}

.rating-number {
    font-size: 48px;
    font-weight: 800;
    color: var(--gold);
    line-height: 1;
}

.rating-stars {
    margin: 8px 0;
}

.rating-stars i {
    color: var(--grey-dark);
    font-size: 18px;
}

.rating-stars i.active {
    color: var(--gold);
}

.rating-label {
    color: var(--grey);
    font-size: 13px;
}

.rating-bars {
    display: flex;
    flex-direction: column;
    gap: 6px;
    justify-content: center;
}

.rating-bar-item {
    display: flex;
    align-items: center;
    gap: 10px;
}

.rating-bar-label {
    color: var(--grey-light);
    font-size: 13px;
    min-width: 50px;
}

.rating-bar-label i {
    color: var(--gold);
    font-size: 12px;
}

.rating-bar-track {
    flex: 1;
    height: 8px;
    background: var(--grey-dark);
    border-radius: 10px;
    overflow: hidden;
}

.rating-bar-fill {
    height: 100%;
    background: var(--gold);
    border-radius: 10px;
    transition: width 0.5s ease;
}

.rating-bar-count {
    color: var(--grey);
    font-size: 12px;
    min-width: 30px;
    text-align: right;
}

/* ============================================
   TABLE
   ============================================ */
.table-container {
    overflow-x: auto;
    border-radius: var(--radius);
    border: 1px solid var(--grey-dark);
    background: var(--black-light);
}

table {
    width: 100%;
    border-collapse: collapse;
    font-size: 14px;
}

table th {
    background: var(--black);
    color: var(--gold);
    padding: 14px 18px;
    text-align: left;
    font-weight: 600;
    border-bottom: 2px solid var(--gold);
}

table td {
    padding: 12px 18px;
    border-bottom: 1px solid var(--grey-dark);
    color: var(--grey-light);
}

table tr:hover td {
    background: rgba(255, 215, 0, 0.03);
}

table td .fa-star.active {
    color: var(--gold);
}

table td .fa-star:not(.active) {
    color: var(--grey-dark);
}

.empty-row {
    text-align: center;
    color: var(--grey);
    padding: 30px !important;
}

/* ============================================
   INFO BOX
   ============================================ */
.info-box {
    background: var(--black-light);
    padding: 20px 24px;
    border-radius: var(--radius);
    margin-top: 20px;
    border: 1px solid rgba(255, 215, 0, 0.08);
}

.info-box h4 {
    color: var(--gold);
    margin: 0 0 10px;
}

.info-box ul {
    color: var(--grey-light);
    font-size: 13px;
    padding-left: 20px;
    margin: 0;
}

.info-box ul li {
    margin: 4px 0;
}

/* ============================================
   RESPONSIVE
   ============================================ */
@media (max-width: 768px) {
    .page-header h1 {
        font-size: 22px;
    }
    
    .rating-summary {
        grid-template-columns: 1fr;
        gap: 15px;
        padding: 20px;
    }
    
    .rating-average {
        flex-direction: row;
        align-items: center;
        gap: 15px;
        justify-content: center;
    }
    
    .rating-number {
        font-size: 32px;
    }
    
    .rating-stars i {
        font-size: 14px;
    }
    
    .table-container {
        overflow-x: auto;
    }
    
    table {
        font-size: 13px;
    }
    
    table th, table td {
        padding: 10px 12px;
    }
}

@media (max-width: 480px) {
    .rating-bar-label {
        min-width: 35px;
        font-size: 11px;
    }
    
    .rating-bar-count {
        font-size: 10px;
        min-width: 20px;
    }
}
</style>