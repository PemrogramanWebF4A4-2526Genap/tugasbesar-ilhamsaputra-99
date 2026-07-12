<?php
// Lokasi: src/views/pages/seller/orders.php
$page_title = 'Pesanan Masuk';
$active_page = 'orders';

requireLogin();
requireSeller();

global $koneksi;
require_once __DIR__ . '/../../../config/config.php';
require_once HELPER_PATH . 'db_helper.php';
require_once HELPER_PATH . 'sanitize_helper.php';

$user_id = getUserId();

$status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';
$allowed_status = ['all', 'pending', 'paid', 'processing', 'shipped', 'completed'];
if (!in_array($status_filter, $allowed_status)) {
    $status_filter = 'all';
}

$sql = "SELECT 
            o.id as order_id,
            o.created_at,
            o.status,
            o.total_amount,
            o.receiver_name,
            o.resi_number,
            o.shipper_name,
            o.shipped_at,
            u.name as buyer_name,
            u.email as buyer_email,
            GROUP_CONCAT(p.name SEPARATOR ', ') as product_names,
            COUNT(oi.id) as item_count
        FROM orders o
        JOIN order_items oi ON o.id = oi.order_id
        JOIN products p ON oi.product_id = p.id
        JOIN users u ON o.buyer_id = u.id
        WHERE p.seller_id = ?";

$params = [$user_id];
$types = 'i';

if ($status_filter !== 'all') {
    $sql .= " AND o.status = ?";
    $params[] = $status_filter;
    $types .= 's';
}

$sql .= " GROUP BY o.id ORDER BY o.id DESC";

$orders = db_fetch_all($koneksi, $sql, $params, $types);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ship_order'])) {
    if (!isset($_POST['csrf_token']) || !validateCSRFToken($_POST['csrf_token'])) {
        setFlash('error', 'Token keamanan tidak valid.');
        header('Location: index.php?page=seller/orders');
        exit;
    }
    require_once __DIR__ . '/../../../controllers/SellerController.php';
    $sellerCtrl = new SellerController();
    $sellerCtrl->actionShipOrder();
    exit;
}
?>
<div class="seller-orders">
    <div class="page-header">
        <h1><i class="fas fa-shopping-bag"></i> Pesanan Masuk</h1>
    </div>

    <div class="filter-section">
        <form method="GET" action="index.php" class="filter-form">
            <input type="hidden" name="page" value="seller/orders">
            <div class="filter-group">
                <label>Status:</label>
                <select name="status" onchange="this.form.submit()">
                    <option value="all" <?php echo $status_filter === 'all' ? 'selected' : ''; ?>>Semua</option>
                    <option value="pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>Menunggu Bayar</option>
                    <option value="paid" <?php echo $status_filter === 'paid' ? 'selected' : ''; ?>>Dibayar</option>
                    <option value="processing" <?php echo $status_filter === 'processing' ? 'selected' : ''; ?>>Diproses</option>
                    <option value="shipped" <?php echo $status_filter === 'shipped' ? 'selected' : ''; ?>>Dikirim</option>
                    <option value="completed" <?php echo $status_filter === 'completed' ? 'selected' : ''; ?>>Selesai</option>
                </select>
            </div>
            <div class="filter-group">
                <span class="order-count"><?php echo count($orders); ?> pesanan</span>
            </div>
        </form>
    </div>

    <?php if (count($orders) > 0) : ?>
    <div class="orders-list">
        <?php foreach ($orders as $order) : ?>
        <div class="order-card">
            <div class="order-header">
                <div class="order-id">
                    <span class="label">Order #</span>
                    <span class="value"><?php echo $order['order_id']; ?></span>
                </div>
                <div class="order-buyer">
                    <i class="fas fa-user"></i>
                    <?php echo safeEcho($order['buyer_name']); ?>
                    <small>(<?php echo safeEcho($order['buyer_email']); ?>)</small>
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
                <div class="order-date">
                    <i class="fas fa-calendar-alt"></i>
                    <?php echo date('d M Y H:i', strtotime($order['created_at'])); ?>
                </div>
            </div>
            
            <div class="order-body">
                <div class="order-details">
                    <div class="detail-item">
                        <span class="label">Produk</span>
                        <span class="value"><?php echo safeEcho($order['product_names']); ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="label">Item</span>
                        <span class="value"><?php echo $order['item_count']; ?> produk</span>
                    </div>
                    <div class="detail-item">
                        <span class="label">Total</span>
                        <span class="value total">Rp <?php echo number_format($order['total_amount'], 0, ',', '.'); ?></span>
                    </div>
                    <?php if (!empty($order['resi_number'])) : ?>
                    <div class="detail-item">
                        <span class="label">No. Resi</span>
                        <span class="value highlight"><?php echo safeEcho($order['resi_number']); ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="label">Kurir</span>
                        <span class="value"><?php echo safeEcho($order['shipper_name']); ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="label">Dikirim</span>
                        <span class="value"><?php echo date('d M Y H:i', strtotime($order['shipped_at'])); ?></span>
                    </div>
                    <?php endif; ?>
                    <div class="detail-item">
                        <span class="label">Penerima</span>
                        <span class="value"><?php echo safeEcho($order['receiver_name'] ?? '-'); ?></span>
                    </div>
                </div>
                
                <div class="order-actions">
                    <?php if ($order['status'] === 'paid') : ?>
                        <form method="POST" action="index.php" style="display:inline;">
                            <input type="hidden" name="action" value="process_order">
                            <input type="hidden" name="order_id" value="<?php echo $order['order_id']; ?>">
                            <?php echo csrfField(); ?>
                            <button type="submit" class="btn btn-primary btn-sm">
                                <i class="fas fa-check"></i> Proses
                            </button>
                        </form>
                    <?php endif; ?>
                    
                    <?php if ($order['status'] === 'processing') : ?>
                        <button type="button" class="btn btn-success btn-sm btn-ship" 
                                onclick="openShipModal('<?php echo $order['order_id']; ?>')">
                            <i class="fas fa-truck"></i> Kirim
                        </button>
                    <?php endif; ?>
                    
                    <?php if ($order['status'] === 'shipped') : ?>
                        <span class="status-done"><i class="fas fa-check-circle"></i> Sudah dikirim</span>
                    <?php endif; ?>
                    
                    <?php if ($order['status'] === 'completed') : ?>
                        <span class="status-done"><i class="fas fa-check-circle"></i> Selesai</span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php else : ?>
    <div class="empty-state">
        <i class="fas fa-inbox"></i>
        <h3>Tidak Ada Pesanan</h3>
        <p>Belum ada pesanan yang masuk untuk produk Anda.</p>
    </div>
    <?php endif; ?>
</div>

<div class="modal" id="shipModal" style="display:none;">
    <div class="modal-overlay" onclick="closeShipModal()"></div>
    <div class="modal-content">
        <div class="modal-header">
            <h3><i class="fas fa-truck"></i> Konfirmasi Pengiriman</h3>
            <button type="button" class="modal-close" onclick="closeShipModal()">×</button>
        </div>
        <form method="POST" action="index.php">
            <input type="hidden" name="action" value="ship_order">
            <input type="hidden" name="order_id" id="shipOrderId" value="">
            <?php echo csrfField(); ?>
            <div class="form-group">
                <label for="shipper_name">Nama Kurir / Ekspedisi</label>
                <input type="text" id="shipper_name" name="shipper_name" placeholder="Contoh: JNE, SiCepat, J&T" required>
            </div>
            <div class="form-group">
                <label for="resi_number">Nomor Resi</label>
                <input type="text" id="resi_number" name="resi_number" placeholder="Masukkan nomor resi" required>
            </div>
            <div class="modal-actions">
                <button type="button" class="btn btn-secondary" onclick="closeShipModal()">Batal</button>
                <button type="submit" name="ship_order" class="btn btn-primary">
                    <i class="fas fa-paper-plane"></i> Konfirmasi Kirim
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function openShipModal(orderId) {
    document.getElementById('shipOrderId').value = orderId;
    document.getElementById('shipModal').style.display = 'flex';
}
function closeShipModal() {
    document.getElementById('shipModal').style.display = 'none';
}
document.addEventListener('click', function(e) {
    if (e.target.classList.contains('modal-overlay')) {
        closeShipModal();
    }
});
</script>

<style>
.seller-orders { max-width: 1100px; margin: 0 auto; padding: 0 20px; }
.page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; }
.page-header h1 { font-size: 28px; color: var(--white); margin: 0; }
.page-header h1 i { color: var(--gold); }
.filter-section {
    background: var(--black-light); padding: 15px 20px;
    border-radius: var(--radius); margin-bottom: 25px;
    border: 1px solid rgba(255, 215, 0, 0.08);
}
.filter-form { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px; }
.filter-group { display: flex; align-items: center; gap: 10px; }
.filter-group label { color: var(--grey-light); font-size: 14px; font-weight: 600; }
.filter-group select { padding: 8px 14px; border-radius: 8px; border: 1px solid var(--grey-dark); background: var(--black); color: var(--white); font-family: 'Poppins', sans-serif; cursor: pointer; }
.order-count { color: var(--grey); font-size: 14px; }
.orders-list { display: flex; flex-direction: column; gap: 20px; }
.order-card {
    background: var(--black-light); border-radius: var(--radius);
    border: 1px solid rgba(255, 215, 0, 0.08); overflow: hidden;
}
.order-header {
    display: grid; grid-template-columns: auto 1fr auto auto;
    gap: 15px; align-items: center; padding: 14px 20px;
    background: var(--black); border-bottom: 1px solid var(--grey-dark);
}
.order-id .label { font-size: 11px; color: var(--grey); display: block; }
.order-id .value { font-weight: 700; color: var(--gold); font-size: 16px; }
.order-buyer { color: var(--grey-light); font-size: 14px; }
.order-buyer i { color: var(--gold); margin-right: 5px; }
.order-buyer small { color: var(--grey); font-size: 12px; }
.order-date { color: var(--grey); font-size: 13px; }
.order-status .badge { padding: 4px 14px; border-radius: 20px; font-size: 12px; font-weight: 600; }
.badge-pending { background: #ffa502; color: #fff; }
.badge-paid { background: #3498db; color: #fff; }
.badge-processing { background: #9b59b6; color: #fff; }
.badge-shipped { background: #f39c12; color: #fff; }
.badge-completed { background: #2ed573; color: #fff; }
.badge-cancelled { background: #ff4757; color: #fff; }
.order-body {
    display: flex; justify-content: space-between; align-items: center;
    padding: 15px 20px; flex-wrap: wrap; gap: 15px;
}
.order-details { display: flex; gap: 25px; flex-wrap: wrap; }
.detail-item .label { font-size: 11px; color: var(--grey); display: block; }
.detail-item .value { font-size: 14px; color: var(--grey-light); }
.detail-item .value.total { font-weight: 700; color: var(--gold); }
.detail-item .value.highlight { color: var(--gold); }
.order-actions { display: flex; gap: 8px; flex-wrap: wrap; }
.status-done { color: #2ed573; font-size: 14px; display: flex; align-items: center; gap: 5px; }
.modal {
    position: fixed; top: 0; left: 0; right: 0; bottom: 0;
    display: flex; align-items: center; justify-content: center; z-index: 9999;
}
.modal-overlay {
    position: fixed; top: 0; left: 0; right: 0; bottom: 0;
    background: rgba(0,0,0,0.7); z-index: 9998;
}
.modal-content {
    background: var(--black-light); padding: 30px;
    border-radius: var(--radius); width: 100%; max-width: 450px;
    border: 1px solid rgba(255, 215, 0, 0.15); z-index: 10000; position: relative;
}
.modal-header {
    display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;
}
.modal-header h3 { color: var(--white); margin: 0; }
.modal-header h3 i { color: var(--gold); }
.modal-close { background: none; border: none; color: var(--grey); font-size: 28px; cursor: pointer; transition: var(--transition); }
.modal-close:hover { color: #ff4757; }
.modal-content .form-group { margin-bottom: 18px; }
.modal-content .form-group label { display: block; margin-bottom: 5px; font-weight: 600; font-size: 13px; color: var(--grey-light); }
.modal-content .form-group input {
    width: 100%; padding: 10px 14px; border-radius: 8px;
    border: 1px solid var(--grey-dark); background: var(--black);
    color: var(--white); font-family: 'Poppins', sans-serif; box-sizing: border-box;
}
.modal-content .form-group input:focus { border-color: var(--gold); outline: none; }
.modal-actions { display: flex; gap: 10px; justify-content: flex-end; margin-top: 10px; }
.empty-state { text-align: center; padding: 60px 20px; color: var(--grey); }
.empty-state i { font-size: 60px; color: var(--grey-dark); margin-bottom: 20px; }
.empty-state h3 { color: var(--white); margin-bottom: 10px; }
@media (max-width: 768px) {
    .order-header { grid-template-columns: 1fr; gap: 8px; }
    .order-body { flex-direction: column; align-items: stretch; }
    .order-details { gap: 12px; }
    .filter-form { flex-direction: column; align-items: stretch; }
    .page-header h1 { font-size: 22px; }
}
</style>