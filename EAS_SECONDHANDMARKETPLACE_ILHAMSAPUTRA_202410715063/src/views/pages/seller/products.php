<?php
// Lokasi: src/views/pages/seller/products.php
$page_title = 'Produk Saya';
$active_page = 'products';

requireLogin();
requireSeller();

global $koneksi;
require_once __DIR__ . '/../../../config/config.php';
require_once HELPER_PATH . 'db_helper.php';
require_once HELPER_PATH . 'sanitize_helper.php';

$user_id = getUserId();

$products = db_fetch_all(
    $koneksi,
    "SELECT p.*, c.name as category_name 
     FROM products p
     LEFT JOIN categories c ON p.category_id = c.id
     WHERE p.seller_id = ?
     ORDER BY p.id DESC",
    [$user_id],
    'i'
);
?>
<div class="seller-products">
    <div class="page-header">
        <h1>Produk Saya</h1>
        <a href="index.php?page=seller/add_product" class="btn btn-primary">
            <i class="fas fa-plus"></i> Tambah Produk
        </a>
    </div>

    <?php if (count($products) > 0) : ?>
    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th style="width:60px;">Gambar</th>
                    <th>Nama Produk</th>
                    <th>Kategori</th>
                    <th>Harga</th>
                    <th>Stok</th>
                    <th>Kondisi</th>
                    <th>Status</th>
                    <th style="width:120px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($products as $p) : ?>
                <tr>
                    <td>
                        <?php if (!empty($p['image']) && $p['image'] != 'default.jpg') : ?>
                            <img src="<?php echo BASE_URL; ?>../uploads/products/<?php echo $p['image']; ?>" alt="<?php echo safeEcho($p['name']); ?>" class="product-thumb">
                        <?php else : ?>
                            <div class="product-thumb placeholder">
                                <i class="fas fa-box"></i>
                            </div>
                        <?php endif; ?>
                    </td>
                    <td><strong><?php echo safeEcho($p['name']); ?></strong></td>
                    <td><?php echo safeEcho($p['category_name'] ?? 'N/A'); ?></td>
                    <td>Rp <?php echo number_format($p['price'], 0, ',', '.'); ?></td>
                    <td><?php echo $p['stock']; ?></td>
                    <td>
                        <span class="condition-badge <?php echo $p['condition_status']; ?>">
                            <?php echo $p['condition_status'] === 'new' ? 'Baru' : 'Bekas'; ?>
                        </span>
                    </td>
                    <td>
                        <span class="status-badge <?php echo $p['status']; ?>">
                            <?php echo $p['status'] === 'available' ? 'Tersedia' : 'Terjual'; ?>
                        </span>
                    </td>
                    <td>
                        <div class="action-buttons">
                            <?php if ($p['status'] === 'available') : ?>
                                <a href="index.php?page=seller/edit_product&id=<?php echo $p['id']; ?>" 
                                   class="btn btn-secondary btn-sm btn-edit">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <form method="POST" action="index.php" style="display:inline;">
                                    <input type="hidden" name="action" value="delete_product">
                                    <input type="hidden" name="product_id" value="<?php echo $p['id']; ?>">
                                    <?php echo csrfField(); ?>
                                    <button type="submit" class="btn btn-danger btn-sm btn-delete" 
                                            onclick="return confirm('Hapus produk <?php echo addslashes($p['name']); ?>?')">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            <?php else : ?>
                                <span class="text-muted"><i class="fas fa-lock"></i> Terkunci</span>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php else : ?>
    <div class="empty-state">
        <i class="fas fa-box-open"></i>
        <h3>Belum Ada Produk</h3>
        <p>Mulai jual barang bekas berkualitas Anda!</p>
        <a href="index.php?page=seller/add_product" class="btn btn-primary">
            <i class="fas fa-plus"></i> Tambah Produk Pertama
        </a>
    </div>
    <?php endif; ?>
</div>

<style>
.seller-products { max-width: 1200px; margin: 0 auto; padding: 0 20px; }
.page-header {
    display: flex; justify-content: space-between; align-items: center;
    margin-bottom: 25px; flex-wrap: wrap; gap: 15px;
}
.page-header h1 { font-size: 28px; color: var(--white); margin: 0; }
.product-thumb { width: 50px; height: 50px; object-fit: cover; border-radius: 8px; background: var(--black); }
.product-thumb.placeholder { display: flex; align-items: center; justify-content: center; color: var(--grey-dark); font-size: 20px; }
.status-badge { padding: 3px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; }
.status-badge.available { background: #2ed573; color: #fff; }
.status-badge.sold { background: var(--grey-dark); color: var(--grey-light); }
.action-buttons { display: flex; gap: 5px; }
.btn-edit { background: var(--gold); color: var(--black); border: none; padding: 4px 10px; }
.btn-edit:hover { background: var(--gold-light); }
.btn-delete { background: #ff4757; color: #fff; border: none; padding: 4px 10px; }
.btn-delete:hover { background: #ff6b81; }
.text-muted { color: var(--grey); font-size: 13px; }
.empty-state { text-align: center; padding: 80px 20px; color: var(--grey); }
.empty-state i { font-size: 60px; color: var(--grey-dark); margin-bottom: 20px; }
.empty-state h3 { color: var(--white); margin-bottom: 10px; }
.empty-state p { margin-bottom: 25px; }
@media (max-width: 768px) {
    .page-header h1 { font-size: 22px; }
    .table-container { overflow-x: auto; }
    table { font-size: 13px; }
    table th, table td { padding: 10px 12px; }
}
@media (max-width: 480px) {
    table { font-size: 12px; }
    table th, table td { padding: 8px 10px; }
    .product-thumb { width: 35px; height: 35px; }
}
</style>