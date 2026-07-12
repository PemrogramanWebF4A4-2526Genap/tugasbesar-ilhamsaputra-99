<?php
// Lokasi: src/views/pages/buyer/orders.php
$page_title = 'Pesanan Saya';
$active_page = 'orders';

requireLogin();
requireBuyer();

global $koneksi;
require_once __DIR__ . '/../../../config/config.php';
require_once HELPER_PATH . 'db_helper.php';
require_once HELPER_PATH . 'sanitize_helper.php';

$user_id = getUserId();

$orders = db_fetch_all(
    $koneksi,
    "SELECT o.*, 
            (SELECT COUNT(*) FROM order_items WHERE order_id = o.id) as item_count,
            (SELECT status FROM payments WHERE order_id = o.id) as payment_status
     FROM orders o
     WHERE o.buyer_id = ?
     ORDER BY o.id DESC",
    [$user_id],
    'i'
);

$reviewed_products = [];
if (count($orders) > 0) {
    $order_ids = array_column($orders, 'id');
    $placeholders = implode(',', array_fill(0, count($order_ids), '?'));
    
    $order_items = db_fetch_all(
        $koneksi,
        "SELECT product_id, order_id FROM order_items WHERE order_id IN ($placeholders)",
        $order_ids
    );
    
    if (count($order_items) > 0) {
        $product_ids = array_column($order_items, 'product_id');
        $product_placeholders = implode(',', array_fill(0, count($product_ids), '?'));
        
        $reviews = db_fetch_all(
            $koneksi,
            "SELECT product_id FROM reviews 
             WHERE product_id IN ($product_placeholders) AND user_id = ?",
            array_merge($product_ids, [$user_id])
        );
        
        $reviewed_product_ids = array_column($reviews, 'product_id');
        
        foreach ($order_items as $item) {
            if (in_array($item['product_id'], $reviewed_product_ids)) {
                $reviewed_products[$item['order_id']][] = $item['product_id'];
            }
        }
    }
}
?>
<div class="orders-container">
    <h1 class="orders-title"><i class="fas fa-receipt"></i> Pesanan Saya</h1>

    <?php if (count($orders) > 0) : ?>
        <div class="orders-list">
            <?php foreach ($orders as $order) : ?>
            <div class="order-card">
                <div class="order-header">
                    <div class="order-id">
                        <span class="label">Nomor Order</span>
                        <span class="value">#<?php echo $order['id']; ?></span>
                    </div>
                    <div class="order-date">
                        <i class="fas fa-calendar-alt"></i>
                        <?php echo date('d M Y, H:i', strtotime($order['created_at'])); ?>
                    </div>
                    <div class="order-status">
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
                    </div>
                </div>
                
                <div class="order-body">
                    <div class="order-details">
                        <div class="detail-item">
                            <span class="label">Total</span>
                            <span class="value total">Rp <?php echo number_format($order['total_amount'], 0, ',', '.'); ?></span>
                        </div>
                        <div class="detail-item">
                            <span class="label">Item</span>
                            <span class="value"><?php echo $order['item_count']; ?> produk</span>
                        </div>
                        <?php if (!empty($order['resi_number'])) : ?>
                        <div class="detail-item">
                            <span class="label">No. Resi</span>
                            <span class="value highlight"><?php echo safeEcho($order['resi_number']); ?></span>
                        </div>
                        <?php endif; ?>
                        <?php if (!empty($order['shipper_name'])) : ?>
                        <div class="detail-item">
                            <span class="label">Kurir</span>
                            <span class="value"><?php echo safeEcho($order['shipper_name']); ?></span>
                        </div>
                        <?php endif; ?>
                        <?php if ($order['payment_status'] === 'pending') : ?>
                        <div class="detail-item">
                            <span class="label">Status Pembayaran</span>
                            <span class="value" style="color: #ffa502;">Menunggu Verifikasi Admin</span>
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="order-actions">
                        <!-- 🔥 TOMBOL UPLOAD BUKTI: HANYA TAMPIL JIKA STATUS PENDING DAN BELUM ADA PAYMENT -->
                        <?php if ($order['status'] === 'pending' && empty($order['payment_status'])) : ?>
                            <a href="index.php?page=buyer/payment&order_id=<?php echo $order['id']; ?>" class="btn btn-primary btn-sm">
                                <i class="fas fa-upload"></i> Upload Bukti Bayar
                            </a>
                        <?php endif; ?>
                        
                        <!-- 🔥 TOMBOL BATALKAN: HANYA TAMPIL JIKA STATUS PENDING DAN BELUM ADA PAYMENT -->
                        <?php if ($order['status'] === 'pending' && empty($order['payment_status'])) : ?>
                            <form method="POST" action="index.php" onsubmit="return confirm('Batalkan pesanan ini?')">
                                <input type="hidden" name="action" value="cancel_order">
                                <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                <?php echo csrfField(); ?>
                                <button type="submit" class="btn btn-danger btn-sm">
                                    <i class="fas fa-times"></i> Batalkan
                                </button>
                            </form>
                        <?php endif; ?>
                        
                        <!-- 🔥 TAMPILKAN PESAN MENUNGGU VERIFIKASI -->
                        <?php if ($order['status'] === 'pending' && !empty($order['payment_status']) && $order['payment_status'] === 'pending') : ?>
                            <span class="status-waiting">
                                <i class="fas fa-clock"></i> Menunggu Verifikasi Admin
                            </span>
                        <?php endif; ?>
                        
                        <?php if ($order['status'] === 'shipped') : ?>
                            <form method="POST" action="index.php" onsubmit="return confirm('Konfirmasi barang sudah diterima?')">
                                <input type="hidden" name="action" value="confirm_received">
                                <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                <?php echo csrfField(); ?>
                                <button type="submit" class="btn btn-success btn-sm">
                                    <i class="fas fa-check"></i> Konfirmasi Terima
                                </button>
                            </form>
                        <?php endif; ?>
                        
                        <?php if (in_array($order['status'], ['paid', 'processing', 'shipped', 'completed'])) : ?>
                            <a href="index.php?page=buyer/invoice&order_id=<?php echo $order['id']; ?>" class="btn btn-secondary btn-sm btn-invoice">
                                <i class="fas fa-file-invoice"></i> Invoice
                            </a>
                        <?php endif; ?>
                        
                        <?php if ($order['status'] === 'completed') : ?>
                            <?php 
                            $order_items = db_fetch_all(
                                $koneksi,
                                "SELECT product_id FROM order_items WHERE order_id = ?",
                                [$order['id']],
                                'i'
                            );
                            $has_unreviewed = false;
                            $unreviewed_products = [];
                            foreach ($order_items as $item) {
                                if (!in_array($item['product_id'], $reviewed_products[$order['id']] ?? [])) {
                                    $has_unreviewed = true;
                                    $unreviewed_products[] = $item['product_id'];
                                }
                            }
                            ?>
                            <?php if ($has_unreviewed) : ?>
                                <?php foreach ($unreviewed_products as $pid) : ?>
                                <a href="index.php?page=buyer/review&order_id=<?php echo $order['id']; ?>&product_id=<?php echo $pid; ?>" class="btn btn-secondary btn-sm">
                                    <i class="fas fa-star"></i> Beri Review
                                </a>
                                <?php endforeach; ?>
                            <?php else : ?>
                                <span class="review-done"><i class="fas fa-check-circle"></i> Sudah direview</span>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    <?php else : ?>
        <div class="orders-empty">
            <i class="fas fa-receipt"></i>
            <h2>Belum Ada Pesanan</h2>
            <p>Yuk mulai belanja di SecondHand Marketplace!</p>
            <a href="index.php?page=buyer/dashboard" class="btn btn-primary">
                <i class="fas fa-store"></i> Mulai Belanja
            </a>
        </div>
    <?php endif; ?>
</div>

<style>
.orders-container { max-width: 900px; margin: 0 auto; padding: 0 20px; }
.orders-title { font-size: 28px; color: var(--white); margin-bottom: 30px; border-bottom: 2px solid var(--gold); padding-bottom: 15px; }
.orders-list { display: flex; flex-direction: column; gap: 20px; }
.order-card { background: var(--black-light); border-radius: var(--radius); border: 1px solid rgba(255, 215, 0, 0.08); overflow: hidden; }
.order-header { display: flex; justify-content: space-between; align-items: center; padding: 15px 20px; background: var(--black); border-bottom: 1px solid var(--grey-dark); flex-wrap: wrap; gap: 10px; }
.order-id .label { font-size: 11px; color: var(--grey); display: block; }
.order-id .value { font-weight: 700; color: var(--gold); font-size: 16px; }
.order-date { color: var(--grey); font-size: 13px; }
.order-status .badge { padding: 4px 14px; border-radius: 20px; font-size: 12px; font-weight: 600; }
.badge-pending { background: #ffa502; color: #fff; }
.badge-paid { background: #3498db; color: #fff; }
.badge-processing { background: #9b59b6; color: #fff; }
.badge-shipped { background: #f39c12; color: #fff; }
.badge-completed { background: #2ed573; color: #fff; }
.badge-cancelled { background: #ff4757; color: #fff; }
.order-body { display: flex; justify-content: space-between; align-items: center; padding: 15px 20px; flex-wrap: wrap; gap: 15px; }
.order-details { display: flex; gap: 25px; flex-wrap: wrap; }
.detail-item .label { font-size: 11px; color: var(--grey); display: block; }
.detail-item .value { font-size: 14px; color: var(--grey-light); }
.detail-item .value.total { font-weight: 700; color: var(--gold); }
.detail-item .value.highlight { color: var(--gold); }
.order-actions { display: flex; gap: 8px; flex-wrap: wrap; align-items: center; }
.btn-invoice { background: transparent; border: 1px solid var(--gold); color: var(--gold); }
.btn-invoice:hover { background: var(--gold); color: var(--black); }
.review-done { color: #2ed573; font-size: 13px; display: flex; align-items: center; gap: 5px; }
.status-waiting { color: #ffa502; font-size: 13px; display: flex; align-items: center; gap: 5px; }
.orders-empty { text-align: center; padding: 80px 20px; color: var(--grey); }
.orders-empty i { font-size: 80px; color: var(--grey-dark); margin-bottom: 20px; }
.orders-empty h2 { color: var(--white); margin-bottom: 10px; }
.orders-empty p { margin-bottom: 25px; }
@media (max-width: 768px) { .orders-title { font-size: 22px; } .order-header { flex-direction: column; align-items: flex-start; } .order-body { flex-direction: column; align-items: stretch; } .order-details { gap: 15px; } .order-actions { width: 100%; } .order-actions .btn { flex: 1; justify-content: center; } }
@media (max-width: 480px) { .order-actions { flex-direction: column; } .order-actions .btn { width: 100%; justify-content: center; } }
</style>