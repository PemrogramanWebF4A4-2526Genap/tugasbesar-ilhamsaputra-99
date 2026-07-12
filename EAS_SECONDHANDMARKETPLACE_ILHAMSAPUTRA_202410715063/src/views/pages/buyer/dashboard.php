<?php
// Lokasi: src/views/pages/buyer/dashboard.php
$page_title = 'Dashboard Pembeli';
$active_page = 'dashboard';

requireLogin();
requireBuyer();

global $koneksi;
require_once __DIR__ . '/../../../config/config.php';
require_once HELPER_PATH . 'db_helper.php';
require_once HELPER_PATH . 'sanitize_helper.php';

$user_id = getUserId();
$user_name = getUserName();

$category_filter = isset($_GET['category']) ? (int)$_GET['category'] : 0;
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$condition_filter = isset($_GET['condition']) ? $_GET['condition'] : '';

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

if (!empty($search)) {
    $sql .= " AND (p.name LIKE ? OR p.description LIKE ?)";
    $searchTerm = "%$search%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $types .= 'ss';
}

if (!empty($condition_filter) && in_array($condition_filter, ['new', 'used'])) {
    $sql .= " AND p.condition_status = ?";
    $params[] = $condition_filter;
    $types .= 's';
}

$sql .= " ORDER BY p.id DESC";

$products = db_fetch_all($koneksi, $sql, $params, $types);
$categories = db_fetch_all($koneksi, "SELECT * FROM categories ORDER BY name ASC");
?>
<div class="buyer-dashboard">
    <div class="greeting-section">
        <div class="greeting-text">
            <h1>Halo, <?php echo safeEcho($user_name); ?>! 👋</h1>
            <p>Temukan harta karun berkualitas untukmu.</p>
        </div>
        <div class="greeting-actions">
            <a href="index.php?page=buyer/orders" class="btn btn-secondary btn-sm">
                <i class="fas fa-receipt"></i> Pesanan Saya
            </a>
            <a href="index.php?page=buyer/cart" class="btn btn-primary btn-sm">
                <i class="fas fa-shopping-cart"></i> Keranjang
            </a>
        </div>
    </div>

    <div class="filter-section">
        <form method="GET" action="index.php" class="filter-form">
            <input type="hidden" name="page" value="buyer/dashboard">
            <div class="search-group">
                <input type="text" name="search" placeholder="Cari produk..." value="<?php echo safeEcho($search); ?>">
                <button type="submit"><i class="fas fa-search"></i></button>
            </div>
            <div class="filter-group">
                <select name="category">
                    <option value="0">Semua Kategori</option>
                    <?php foreach ($categories as $cat) : ?>
                    <option value="<?php echo $cat['id']; ?>" <?php echo $category_filter == $cat['id'] ? 'selected' : ''; ?>>
                        <?php echo safeEcho($cat['name']); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
                <select name="condition">
                    <option value="">Semua Kondisi</option>
                    <option value="new" <?php echo $condition_filter === 'new' ? 'selected' : ''; ?>>Baru</option>
                    <option value="used" <?php echo $condition_filter === 'used' ? 'selected' : ''; ?>>Bekas</option>
                </select>
                <button type="submit" class="btn btn-secondary btn-sm">Filter</button>
                <a href="index.php?page=buyer/dashboard" class="btn btn-sm btn-reset">Reset</a>
            </div>
        </form>
    </div>

    <div class="products-section">
        <div class="section-header">
            <h2>Produk Tersedia</h2>
            <span class="product-count"><?php echo count($products); ?> produk</span>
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
                <form method="POST" action="index.php" class="add-to-cart-form">
                    <input type="hidden" name="action" value="add_to_cart">
                    <input type="hidden" name="product_id" value="<?php echo $p['id']; ?>">
                    <?php echo csrfField(); ?>
                    <button type="submit" class="btn btn-add-cart">
                        <i class="fas fa-cart-plus"></i> Keranjang
                    </button>
                </form>
            </div>
            <?php endforeach; ?>
        </div>
        <?php else : ?>
        <div class="empty-state">
            <i class="fas fa-boxes"></i>
            <p>Belum ada produk yang sesuai.</p>
        </div>
        <?php endif; ?>
    </div>
</div>

<style>
.buyer-dashboard { max-width: 1200px; margin: 0 auto; }
.greeting-section { display: flex; justify-content: space-between; align-items: center; padding: 20px 0 30px; border-bottom: 1px solid var(--grey-dark); margin-bottom: 30px; flex-wrap: wrap; gap: 15px; }
.greeting-text h1 { font-size: 28px; color: var(--white); margin: 0; }
.greeting-text p { color: var(--grey); margin: 5px 0 0; }
.greeting-actions { display: flex; gap: 10px; }
.filter-section { background: var(--black-light); padding: 20px; border-radius: var(--radius); margin-bottom: 30px; border: 1px solid rgba(255, 215, 0, 0.08); }
.filter-form { display: flex; flex-wrap: wrap; gap: 15px; align-items: center; }
.search-group { flex: 1; min-width: 200px; display: flex; align-items: center; background: var(--black); border-radius: 8px; border: 1px solid var(--grey-dark); overflow: hidden; }
.search-group input { flex: 1; padding: 10px 16px; background: transparent; border: none; color: var(--white); outline: none; font-family: 'Poppins', sans-serif; }
.search-group button { padding: 10px 16px; background: transparent; border: none; color: var(--gold); cursor: pointer; }
.filter-group { display: flex; gap: 10px; flex-wrap: wrap; align-items: center; }
.filter-group select { padding: 10px 14px; border-radius: 8px; border: 1px solid var(--grey-dark); background: var(--black); color: var(--white); font-family: 'Poppins', sans-serif; min-width: 140px; }
.filter-group select:focus { border-color: var(--gold); outline: none; }
.btn-reset { background: transparent; color: var(--grey); border: 1px solid var(--grey-dark); }
.btn-reset:hover { color: var(--white); border-color: var(--grey-light); }
.product-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 25px; }
.product-card { background: var(--black-light); border-radius: var(--radius); overflow: hidden; transition: var(--transition); border: 1px solid rgba(255, 215, 0, 0.05); display: flex; flex-direction: column; }
.product-card:hover { transform: translateY(-5px); border-color: rgba(255, 215, 0, 0.2); box-shadow: 0 10px 30px rgba(0,0,0,0.3); }
.product-link { text-decoration: none; color: inherit; display: block; flex: 1; }
.product-image { position: relative; height: 180px; background: var(--black); display: flex; align-items: center; justify-content: center; overflow: hidden; }
.product-image img { width: 100%; height: 100%; object-fit: cover; }
.product-image i { font-size: 50px; color: var(--grey-dark); }
.condition-badge { position: absolute; top: 10px; right: 10px; padding: 4px 12px; border-radius: 20px; font-size: 11px; font-weight: 600; text-transform: uppercase; }
.condition-badge.new { background: #2ed573; color: #fff; }
.condition-badge.used { background: #ffa502; color: #fff; }
.product-info { padding: 15px; }
.product-name { font-size: 14px; font-weight: 600; color: var(--white); margin-bottom: 8px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.product-meta { display: flex; justify-content: space-between; align-items: center; }
.product-price { font-size: 16px; font-weight: 700; color: var(--gold); }
.product-seller { font-size: 12px; color: var(--grey); }
.add-to-cart-form { padding: 10px 15px 15px; border-top: 1px solid var(--grey-dark); }
.btn-add-cart { width: 100%; padding: 8px; background: var(--gold); color: var(--black); border: none; border-radius: 6px; cursor: pointer; font-weight: 600; font-size: 13px; transition: var(--transition); font-family: 'Poppins', sans-serif; }
.btn-add-cart:hover { background: var(--gold-light); transform: scale(1.02); }
.product-count { color: var(--grey); font-size: 14px; }
.empty-state { text-align: center; padding: 60px 20px; color: var(--grey); }
.empty-state i { font-size: 50px; color: var(--grey-dark); margin-bottom: 15px; }
.products-section { margin-bottom: 50px; }
.section-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; }
.section-header h2 { font-size: 24px; color: var(--white); }
@media (max-width: 768px) { .greeting-text h1 { font-size: 22px; } .filter-form { flex-direction: column; } .search-group { width: 100%; } .filter-group { width: 100%; } .filter-group select { flex: 1; min-width: 0; } .product-grid { grid-template-columns: repeat(auto-fill, minmax(160px, 1fr)); gap: 15px; } }
@media (max-width: 480px) { .product-grid { grid-template-columns: repeat(2, 1fr); gap: 12px; } .product-image { height: 140px; } .product-name { font-size: 12px; } .product-price { font-size: 14px; } }
</style>