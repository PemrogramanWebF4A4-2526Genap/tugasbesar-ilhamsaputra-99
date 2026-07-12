<?php
// Lokasi: src/views/pages/seller/dashboard.php
$page_title = 'Dashboard Penjual';
$active_page = 'dashboard';

requireLogin();
requireSeller();

global $koneksi;
require_once __DIR__ . '/../../../config/config.php';
require_once HELPER_PATH . 'db_helper.php';
require_once HELPER_PATH . 'sanitize_helper.php';

$user_id = getUserId();
$user_name = getUserName();

$total_products = db_fetch_one(
    $koneksi,
    "SELECT COUNT(*) as total FROM products WHERE seller_id = ? AND status = 'available'",
    [$user_id],
    'i'
);
$total_products = $total_products['total'] ?? 0;

$total_sold = db_fetch_one(
    $koneksi,
    "SELECT COUNT(*) as total FROM products WHERE seller_id = ? AND status = 'sold'",
    [$user_id],
    'i'
);
$total_sold = $total_sold['total'] ?? 0;

$total_orders = db_fetch_one(
    $koneksi,
    "SELECT COUNT(DISTINCT o.id) as total 
     FROM orders o
     JOIN order_items oi ON o.id = oi.order_id
     JOIN products p ON oi.product_id = p.id
     WHERE p.seller_id = ? AND o.status IN ('pending', 'paid', 'processing', 'shipped')",
    [$user_id],
    'i'
);
$total_orders = $total_orders['total'] ?? 0;

$total_revenue = db_fetch_one(
    $koneksi,
    "SELECT SUM(oi.price * oi.quantity) as total 
     FROM orders o
     JOIN order_items oi ON o.id = oi.order_id
     JOIN products p ON oi.product_id = p.id
     WHERE p.seller_id = ? AND o.status = 'completed' 
     AND MONTH(o.created_at) = MONTH(CURRENT_DATE()) 
     AND YEAR(o.created_at) = YEAR(CURRENT_DATE())",
    [$user_id],
    'i'
);
$total_revenue = $total_revenue['total'] ?? 0;

$recent_orders = db_fetch_all(
    $koneksi,
    "SELECT o.id as order_id, o.created_at, o.status, u.name as buyer_name,
            SUM(oi.price * oi.quantity) as total
     FROM orders o
     JOIN order_items oi ON o.id = oi.order_id
     JOIN products p ON oi.product_id = p.id
     JOIN users u ON o.buyer_id = u.id
     WHERE p.seller_id = ?
     GROUP BY o.id
     ORDER BY o.id DESC
     LIMIT 5",
    [$user_id],
    'i'
);
?>
<div class="seller-dashboard">
    <div class="greeting-section">
        <h1>Halo, <?php echo safeEcho($user_name); ?>! 👋</h1>
        <p>Kelola toko SecondHand Anda dengan mudah.</p>
    </div>

    <div class="stat-grid">
        <div class="stat-card">
            <div class="stat-icon"><i class="fas fa-box"></i></div>
            <div class="stat-info">
                <h3>Produk Aktif</h3>
                <p><?php echo $total_products; ?></p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon"><i class="fas fa-shopping-bag"></i></div>
            <div class="stat-info">
                <h3>Pesanan Masuk</h3>
                <p><?php echo $total_orders; ?></p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
            <div class="stat-info">
                <h3>Produk Terjual</h3>
                <p><?php echo $total_sold; ?></p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon"><i class="fas fa-money-bill-wave"></i></div>
            <div class="stat-info">
                <h3>Pendapatan Bulan Ini</h3>
                <p>Rp <?php echo number_format($total_revenue, 0, ',', '.'); ?></p>
            </div>
        </div>
    </div>

    <div class="quick-links">
        <a href="index.php?page=seller/add_product" class="quick-link">
            <i class="fas fa-plus-circle"></i>
            <span>Tambah Produk</span>
        </a>
        <a href="index.php?page=seller/products" class="quick-link">
            <i class="fas fa-box"></i>
            <span>Kelola Produk</span>
        </a>
        <a href="index.php?page=seller/orders" class="quick-link">
            <i class="fas fa-shopping-bag"></i>
            <span>Pesanan Masuk</span>
        </a>
        <a href="index.php?page=seller/report" class="quick-link">
            <i class="fas fa-chart-line"></i>
            <span>Laporan</span>
        </a>
        <!-- 🔥 TAMBAHAN: ULASAN PRODUK -->
        <a href="index.php?page=seller/reviews" class="quick-link">
            <i class="fas fa-star"></i>
            <span>Ulasan Produk</span>
        </a>
    </div>

    <div class="recent-orders">
        <div class="section-header">
            <h2>Pesanan Terbaru</h2>
            <a href="index.php?page=seller/orders" class="view-all">Lihat Semua →</a>
        </div>
        
        <?php if (count($recent_orders) > 0) : ?>
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Order ID</th>
                        <th>Pembeli</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Tanggal</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recent_orders as $order) : ?>
                    <tr>
                        <td>#<?php echo $order['order_id']; ?></td>
                        <td><?php echo safeEcho($order['buyer_name']); ?></td>
                        <td>Rp <?php echo number_format($order['total'], 0, ',', '.'); ?></td>
                        <td>
                            <span class="badge badge-<?php echo $order['status']; ?>">
                                <?php 
                                    $status_map = [
                                        'pending' => 'Menunggu Bayar',
                                        'paid' => 'Dibayar',
                                        'processing' => 'Diproses',
                                        'shipped' => 'Dikirim',
                                        'completed' => 'Selesai',
                                        'cancelled' => 'Dibatalkan'
                                    ];
                                    echo $status_map[$order['status']] ?? ucfirst($order['status']);
                                ?>
                            </span>
                        </td>
                        <td><?php echo date('d M Y', strtotime($order['created_at'])); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php else : ?>
        <div class="empty-state">
            <p>Belum ada pesanan masuk.</p>
        </div>
        <?php endif; ?>
    </div>
</div>

<style>
.seller-dashboard { max-width: 1200px; margin: 0 auto; padding: 0 20px; }
.greeting-section { margin-bottom: 30px; }
.greeting-section h1 { font-size: 28px; color: var(--white); margin: 0; }
.greeting-section p { color: var(--grey); margin: 5px 0 0; }
.stat-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px; }
.stat-card { background: var(--black-light); padding: 20px; border-radius: var(--radius); border: 1px solid rgba(255, 215, 0, 0.08); display: flex; align-items: center; gap: 18px; transition: var(--transition); }
.stat-card:hover { border-color: rgba(255, 215, 0, 0.2); }
.stat-icon { width: 50px; height: 50px; background: var(--black); border-radius: 10px; display: flex; align-items: center; justify-content: center; color: var(--gold); font-size: 22px; }
.stat-info h3 { color: var(--grey); font-size: 12px; font-weight: 600; margin: 0; text-transform: uppercase; letter-spacing: 0.5px; }
.stat-info p { color: var(--white); font-size: 24px; font-weight: 700; margin: 5px 0 0; }
.quick-links { display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 15px; margin-bottom: 40px; }
.quick-link { background: var(--black-light); padding: 20px; border-radius: var(--radius); text-align: center; text-decoration: none; color: var(--grey-light); border: 1px solid rgba(255, 215, 0, 0.05); transition: var(--transition); }
.quick-link:hover { border-color: var(--gold); transform: translateY(-3px); }
.quick-link i { font-size: 28px; color: var(--gold); display: block; margin-bottom: 8px; }
.quick-link span { font-size: 14px; font-weight: 500; }
.recent-orders { background: var(--black-light); padding: 24px; border-radius: var(--radius); border: 1px solid rgba(255, 215, 0, 0.08); }
.section-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
.section-header h2 { color: var(--white); font-size: 18px; margin: 0; }
.view-all { color: var(--gold); text-decoration: none; font-size: 14px; font-weight: 600; }
.view-all:hover { color: var(--gold-light); }
.empty-state { text-align: center; padding: 20px; color: var(--grey); }
.table-container { overflow-x: auto; }
table { width: 100%; border-collapse: collapse; font-size: 14px; }
table th { background: var(--black); color: var(--gold); padding: 12px 16px; text-align: left; font-weight: 600; border-bottom: 2px solid var(--gold); }
table td { padding: 10px 16px; border-bottom: 1px solid var(--grey-dark); color: var(--grey-light); }
table tr:hover td { background: rgba(255, 215, 0, 0.03); }
.badge { padding: 4px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; }
.badge-pending { background: #ffa502; color: #fff; }
.badge-paid { background: #3498db; color: #fff; }
.badge-processing { background: #9b59b6; color: #fff; }
.badge-shipped { background: #f39c12; color: #fff; }
.badge-completed { background: #2ed573; color: #fff; }
.badge-cancelled { background: #ff4757; color: #fff; }
@media (max-width: 768px) { .greeting-section h1 { font-size: 22px; } .stat-grid { grid-template-columns: repeat(2, 1fr); } .stat-card { padding: 15px; } .stat-info p { font-size: 18px; } .quick-links { grid-template-columns: repeat(2, 1fr); } }
@media (max-width: 480px) { .stat-grid { grid-template-columns: 1fr; } .quick-links { grid-template-columns: 1fr; } }
</style>