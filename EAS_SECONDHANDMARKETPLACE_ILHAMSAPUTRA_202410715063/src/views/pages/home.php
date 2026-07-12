<?php
// Lokasi: src/views/pages/home.php
$page_title = 'Beranda';

require_once __DIR__ . '/../../config/config.php';
require_once HELPER_PATH . 'db_helper.php';
require_once HELPER_PATH . 'sanitize_helper.php';

// 🔥 AMBIL FILTER KATEGORI DARI URL
$category_filter = isset($_GET['category']) ? (int)$_GET['category'] : 0;

// 🔥 BUILD QUERY DENGAN FILTER
$sql = "SELECT p.*, u.name as seller_name, c.name as category_name 
        FROM products p 
        LEFT JOIN users u ON p.seller_id = u.id 
        LEFT JOIN categories c ON p.category_id = c.id 
        WHERE p.status = 'available'";

$params = [];
$types = '';

if ($category_filter > 0) {
    $sql .= " AND p.category_id = ?";
    $params[] = $category_filter;
    $types .= 'i';
}

$sql .= " ORDER BY p.id DESC LIMIT 8";

$products = db_fetch_all($koneksi, $sql, $params, $types);

// Ambil semua kategori untuk filter
$categories = db_fetch_all($koneksi, "SELECT * FROM categories ORDER BY name ASC");
?>
<div class="home-container">
    <!-- HERO SECTION -->
    <section class="hero-section">
        <div class="hero-content">
            <div class="hero-text">
                <h1>Jual Beli Barang Bekas <span class="highlight">Terpercaya</span></h1>
                <p>Temukan harta karun berkualitas dengan harga terbaik. Setiap produk terverifikasi kualitasnya.</p>
                <div class="hero-buttons">
                    <a href="index.php?page=register" class="btn btn-primary btn-lg">
                        <i class="fas fa-store"></i> Mulai Belanja
                    </a>
                    <a href="index.php?page=login" class="btn btn-secondary btn-lg">
                        <i class="fas fa-sign-in-alt"></i> Login
                    </a>
                </div>
            </div>
            <div class="hero-image">
                <i class="fas fa-gem"></i>
            </div>
        </div>
        <div class="hero-stats">
            <div class="stat-item">
                <span class="stat-number">1000+</span>
                <span class="stat-label">Produk Tersedia</span>
            </div>
            <div class="stat-item">
                <span class="stat-number">500+</span>
                <span class="stat-label">Penjual Aktif</span>
            </div>
            <div class="stat-item">
                <span class="stat-number">98%</span>
                <span class="stat-label">Kepuasan Pembeli</span>
            </div>
        </div>
    </section>

    <!-- KATEGORI FILTER -->
    <section class="categories-section">
        <h2>Kategori Produk</h2>
        <div class="categories-scroll">
            <a href="index.php?page=home" class="category-chip <?php echo $category_filter == 0 ? 'active' : ''; ?>">Semua</a>
            <?php foreach ($categories as $cat) : ?>
            <a href="index.php?page=home&category=<?php echo $cat['id']; ?>" 
               class="category-chip <?php echo $category_filter == $cat['id'] ? 'active' : ''; ?>">
                <?php echo safeEcho($cat['name']); ?>
            </a>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- PRODUCT GRID -->
    <section class="products-section">
        <div class="section-header">
            <h2>Produk Terbaru</h2>
            <a href="index.php?page=login" class="view-all">Lihat Semua →</a>
        </div>
        
        <?php if (count($products) > 0) : ?>
        <div class="product-grid">
            <?php foreach ($products as $p) : ?>
            <div class="product-card">
                <a href="index.php?page=buyer/detail&id=<?php echo $p['id']; ?>" class="product-link">
                    <div class="product-image">
                        <?php if (!empty($p['image']) && $p['image'] != 'default.jpg') : ?>
                            <img src="/EAS_SECONDHANDMARKETPLACE_ILHAMSAPUTRA_202410715063/uploads/products/<?php echo $p['image']; ?>" alt="<?php echo safeEcho($p['name']); ?>">
                        <?php else : ?>
                            <i class="fas fa-box-open"></i>
                        <?php endif; ?>
                        <span class="condition-badge <?php echo $p['condition_status']; ?>">
                            <?php echo $p['condition_status'] === 'new' ? 'Baru' : 'Bekas'; ?>
                        </span>
                    </div>
                    <div class="product-info">
                        <h3 class="product-name"><?php echo safeEcho($p['name']); ?></h3>
                        <div class="product-meta">
                            <span class="product-price">Rp <?php echo number_format($p['price'], 0, ',', '.'); ?></span>
                            <span class="product-seller"><?php echo safeEcho($p['seller_name'] ?? 'Unknown'); ?></span>
                        </div>
                    </div>
                </a>
            </div>
            <?php endforeach; ?>
        </div>
        <?php else : ?>
        <div class="empty-state">
            <i class="fas fa-boxes"></i>
            <p>Belum ada produk di kategori ini.</p>
        </div>
        <?php endif; ?>
    </section>
</div>

<style>
.home-container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 20px;
}

.hero-section {
    padding: 60px 0 40px;
    border-bottom: 1px solid var(--grey-dark);
    margin-bottom: 40px;
}

.hero-content {
    display: flex;
    align-items: center;
    gap: 50px;
}

.hero-text {
    flex: 1;
}

.hero-text h1 {
    font-size: 42px;
    font-weight: 800;
    color: var(--white);
    line-height: 1.2;
    margin-bottom: 15px;
}

.hero-text h1 .highlight {
    color: var(--gold);
}

.hero-text p {
    font-size: 18px;
    color: var(--grey);
    margin-bottom: 25px;
    max-width: 500px;
}

.hero-buttons {
    display: flex;
    gap: 15px;
    flex-wrap: wrap;
}

.btn-lg {
    padding: 14px 32px;
    font-size: 16px;
}

.hero-image {
    flex: 0 0 200px;
    height: 200px;
    background: linear-gradient(135deg, var(--black-light), var(--black));
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    border: 2px solid var(--gold);
}

.hero-image i {
    font-size: 80px;
    color: var(--gold);
}

.hero-stats {
    display: flex;
    justify-content: space-around;
    margin-top: 40px;
    padding-top: 30px;
    border-top: 1px solid var(--grey-dark);
}

.stat-item {
    text-align: center;
}

.stat-number {
    display: block;
    font-size: 28px;
    font-weight: 700;
    color: var(--gold);
}

.stat-label {
    font-size: 14px;
    color: var(--grey);
}

.categories-section {
    margin-bottom: 40px;
}

.categories-section h2 {
    font-size: 20px;
    color: var(--white);
    margin-bottom: 15px;
}

.categories-scroll {
    display: flex;
    gap: 10px;
    overflow-x: auto;
    padding-bottom: 10px;
    scrollbar-width: thin;
}

.category-chip {
    padding: 8px 20px;
    border-radius: 50px;
    border: 1px solid var(--grey-dark);
    color: var(--grey-light);
    font-size: 14px;
    white-space: nowrap;
    transition: var(--transition);
    text-decoration: none;
}

.category-chip:hover {
    background: var(--gold);
    color: var(--black);
    border-color: var(--gold);
}

.category-chip.active {
    background: var(--gold);
    color: var(--black);
    border-color: var(--gold);
}

.products-section {
    margin-bottom: 50px;
}

.section-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 25px;
}

.section-header h2 {
    font-size: 24px;
    color: var(--white);
}

.view-all {
    color: var(--gold);
    text-decoration: none;
    font-weight: 600;
    transition: var(--transition);
}

.view-all:hover {
    color: var(--gold-light);
}

.product-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
    gap: 25px;
}

.product-card {
    background: var(--black-light);
    border-radius: var(--radius);
    overflow: hidden;
    transition: var(--transition);
    border: 1px solid rgba(255, 215, 0, 0.05);
}

.product-card:hover {
    transform: translateY(-5px);
    border-color: rgba(255, 215, 0, 0.2);
    box-shadow: 0 10px 30px rgba(0,0,0,0.3);
}

.product-link {
    text-decoration: none;
    color: inherit;
    display: block;
}

.product-image {
    position: relative;
    height: 180px;
    background: var(--black);
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
}

.product-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.product-image i {
    font-size: 50px;
    color: var(--grey-dark);
}

.condition-badge {
    position: absolute;
    top: 10px;
    right: 10px;
    padding: 4px 12px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 600;
    text-transform: uppercase;
}

.condition-badge.new {
    background: #2ed573;
    color: #fff;
}

.condition-badge.used {
    background: #ffa502;
    color: #fff;
}

.product-info {
    padding: 15px;
}

.product-name {
    font-size: 14px;
    font-weight: 600;
    color: var(--white);
    margin-bottom: 8px;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.product-meta {
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.product-price {
    font-size: 16px;
    font-weight: 700;
    color: var(--gold);
}

.product-seller {
    font-size: 12px;
    color: var(--grey);
}

.empty-state {
    text-align: center;
    padding: 60px 20px;
    color: var(--grey);
}

.empty-state i {
    font-size: 50px;
    color: var(--grey-dark);
    margin-bottom: 15px;
}

@media (max-width: 768px) {
    .hero-content {
        flex-direction: column;
        text-align: center;
    }
    .hero-text p {
        max-width: 100%;
    }
    .hero-buttons {
        justify-content: center;
    }
    .hero-image {
        flex: 0 0 150px;
        height: 150px;
    }
    .hero-image i {
        font-size: 60px;
    }
    .hero-text h1 {
        font-size: 30px;
    }
    .hero-stats {
        flex-wrap: wrap;
        gap: 20px;
    }
    .product-grid {
        grid-template-columns: repeat(auto-fill, minmax(160px, 1fr));
        gap: 15px;
    }
}

@media (max-width: 480px) {
    .product-grid {
        grid-template-columns: repeat(2, 1fr);
        gap: 12px;
    }
    .product-image {
        height: 140px;
    }
    .product-name {
        font-size: 12px;
    }
    .product-price {
        font-size: 14px;
    }
}
</style>