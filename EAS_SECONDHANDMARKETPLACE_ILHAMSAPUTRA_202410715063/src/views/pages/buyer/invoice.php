<?php
// Lokasi: src/views/pages/buyer/invoice.php
// Halaman Invoice / Faktur Pembelian
$page_title = 'Invoice';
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

if ($order_id <= 0) {
    setFlash('error', 'Order tidak valid.');
    header('Location: index.php?page=buyer/orders');
    exit;
}

// Ambil data order + buyer
$order = db_fetch_one(
    $koneksi,
    "SELECT o.*, u.name as buyer_name, u.email as buyer_email 
     FROM orders o
     JOIN users u ON o.buyer_id = u.id
     WHERE o.id = ? AND o.buyer_id = ?",
    [$order_id, $user_id],
    'ii'
);

if (!$order) {
    setFlash('error', 'Order tidak ditemukan atau bukan milik Anda.');
    header('Location: index.php?page=buyer/orders');
    exit;
}

// Hanya order dengan status tertentu yang bisa dilihat invoice-nya
$allowed_status = ['paid', 'processing', 'shipped', 'completed'];
if (!in_array($order['status'], $allowed_status)) {
    setFlash('info', 'Invoice tersedia setelah pembayaran dikonfirmasi.');
    header('Location: index.php?page=buyer/orders');
    exit;
}

// Ambil items
$items = db_fetch_all(
    $koneksi,
    "SELECT oi.*, p.name as product_name 
     FROM order_items oi
     JOIN products p ON oi.product_id = p.id
     WHERE oi.order_id = ?",
    [$order_id],
    'i'
);

// Generate nomor invoice
$invoice_number = 'INV-' . str_pad($order_id, 6, '0', STR_PAD_LEFT) . '-' . date('Ym', strtotime($order['created_at']));

// Status label
$status_map = [
    'pending' => 'Menunggu Pembayaran',
    'paid' => 'Dibayar',
    'processing' => 'Diproses',
    'shipped' => 'Dikirim',
    'completed' => 'Selesai',
    'cancelled' => 'Dibatalkan'
];

$status_class = [
    'pending' => 'status-pending',
    'paid' => 'status-paid',
    'processing' => 'status-processing',
    'shipped' => 'status-shipped',
    'completed' => 'status-completed',
    'cancelled' => 'status-cancelled'
];
?>
<div class="invoice-container" id="invoiceContainer">
    <!-- Tombol Print -->
    <div class="invoice-print-btn no-print">
        <button onclick="window.print()" class="btn btn-primary">
            <i class="fas fa-print"></i> Cetak Invoice
        </button>
        <a href="index.php?page=buyer/orders" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Kembali
        </a>
    </div>

    <!-- INVOICE CONTENT -->
    <div class="invoice-content">
        <div class="invoice-header">
            <div class="invoice-logo">
                <i class="fas fa-gem"></i>
                <h1><?php echo APP_NAME; ?></h1>
                <p>SecondHand Marketplace</p>
            </div>
            <div class="invoice-title">
                <h2>INVOICE</h2>
                <p>#<?php echo $invoice_number; ?></p>
            </div>
        </div>

        <div class="invoice-divider"></div>

        <div class="invoice-info">
            <div class="invoice-buyer">
                <h3>Informasi Pembeli</h3>
                <p><strong>Nama:</strong> <?php echo safeEcho($order['buyer_name']); ?></p>
                <p><strong>Email:</strong> <?php echo safeEcho($order['buyer_email']); ?></p>
                <p><strong>Telepon:</strong> <?php echo safeEcho($order['phone'] ?? '-'); ?></p>
                <p><strong>Alamat:</strong> <?php echo safeEcho($order['shipping_address'] ?? '-'); ?></p>
                <p><strong>Kota:</strong> <?php echo safeEcho($order['city'] ?? '-'); ?></p>
            </div>
            <div class="invoice-order">
                <h3>Informasi Pesanan</h3>
                <p><strong>Order ID:</strong> #<?php echo $order_id; ?></p>
                <p><strong>Tanggal:</strong> <?php echo date('d F Y, H:i', strtotime($order['created_at'])); ?></p>
                <p><strong>Status:</strong> 
                    <span class="status-badge <?php echo $status_class[$order['status']] ?? ''; ?>">
                        <?php echo $status_map[$order['status']] ?? ucfirst($order['status']); ?>
                    </span>
                </p>
                <p><strong>Metode Pembayaran:</strong> <?php echo strtoupper($order['payment_method'] ?? '-'); ?></p>
                <?php if (!empty($order['resi_number'])) : ?>
                <p><strong>No. Resi:</strong> <?php echo safeEcho($order['resi_number']); ?></p>
                <p><strong>Kurir:</strong> <?php echo safeEcho($order['shipper_name'] ?? '-'); ?></p>
                <?php endif; ?>
            </div>
        </div>

        <div class="invoice-divider"></div>

        <div class="invoice-items">
            <h3>Detail Produk</h3>
            <table>
                <thead>
                    <tr>
                        <th style="text-align:left;">Produk</th>
                        <th style="text-align:center;">Qty</th>
                        <th style="text-align:right;">Harga</th>
                        <th style="text-align:right;">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $item) : ?>
                    <tr>
                        <td><?php echo safeEcho($item['product_name']); ?></td>
                        <td style="text-align:center;"><?php echo $item['quantity']; ?></td>
                        <td style="text-align:right;">Rp <?php echo number_format($item['price'], 0, ',', '.'); ?></td>
                        <td style="text-align:right; font-weight:600;">
                            Rp <?php echo number_format($item['price'] * $item['quantity'], 0, ',', '.'); ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="3" style="text-align:right; font-weight:600;">Subtotal</td>
                        <td style="text-align:right; font-weight:600;">
                            Rp <?php echo number_format($order['total_amount'] - $order['shipping_cost'], 0, ',', '.'); ?>
                        </td>
                    </tr>
                    <tr>
                        <td colspan="3" style="text-align:right;">Ongkos Kirim</td>
                        <td style="text-align:right;">
                            Rp <?php echo number_format($order['shipping_cost'] ?? 0, 0, ',', '.'); ?>
                        </td>
                    </tr>
                    <tr class="total-row">
                        <td colspan="3" style="text-align:right; font-size:18px; font-weight:700;">TOTAL</td>
                        <td style="text-align:right; font-size:18px; font-weight:700; color:var(--gold);">
                            Rp <?php echo number_format($order['total_amount'], 0, ',', '.'); ?>
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <div class="invoice-footer">
            <p>Terima kasih telah berbelanja di <?php echo APP_NAME; ?>!</p>
            <p class="invoice-note">* Invoice ini adalah bukti transaksi resmi.</p>
        </div>
    </div>
</div>

<style>
.invoice-container {
    max-width: 900px;
    margin: 0 auto;
    padding: 20px;
}

.invoice-print-btn {
    display: flex;
    gap: 10px;
    margin-bottom: 30px;
    justify-content: flex-end;
}

.invoice-content {
    background: var(--black-light);
    padding: 40px;
    border-radius: var(--radius);
    border: 1px solid rgba(255, 215, 0, 0.08);
}

.invoice-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
}

.invoice-logo {
    display: flex;
    align-items: center;
    gap: 15px;
}

.invoice-logo i {
    font-size: 40px;
    color: var(--gold);
}

.invoice-logo h1 {
    font-size: 24px;
    color: var(--gold);
    margin: 0;
}

.invoice-logo p {
    color: var(--grey);
    font-size: 12px;
    margin: 0;
}

.invoice-title {
    text-align: right;
}

.invoice-title h2 {
    font-size: 28px;
    color: var(--gold);
    margin: 0;
}

.invoice-title p {
    color: var(--grey);
    font-size: 14px;
    margin: 5px 0 0;
}

.invoice-divider {
    border-top: 1px solid var(--grey-dark);
    margin: 20px 0;
}

.invoice-info {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 30px;
}

.invoice-buyer h3,
.invoice-order h3 {
    color: var(--gold);
    font-size: 14px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 1px;
    margin: 0 0 10px;
}

.invoice-buyer p,
.invoice-order p {
    color: var(--grey-light);
    font-size: 14px;
    margin: 4px 0;
}

.invoice-buyer p strong,
.invoice-order p strong {
    color: var(--white);
}

.status-badge {
    padding: 3px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
}

.status-pending { background: #ffa502; color: #fff; }
.status-paid { background: #3498db; color: #fff; }
.status-processing { background: #9b59b6; color: #fff; }
.status-shipped { background: #f39c12; color: #fff; }
.status-completed { background: #2ed573; color: #fff; }
.status-cancelled { background: #ff4757; color: #fff; }

.invoice-items h3 {
    color: var(--gold);
    font-size: 14px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 1px;
    margin: 0 0 15px;
}

.invoice-items table {
    width: 100%;
    border-collapse: collapse;
}

.invoice-items table th {
    color: var(--grey);
    font-size: 12px;
    font-weight: 600;
    text-transform: uppercase;
    padding: 10px 12px;
    border-bottom: 1px solid var(--grey-dark);
}

.invoice-items table td {
    padding: 10px 12px;
    border-bottom: 1px solid var(--grey-dark);
    color: var(--grey-light);
    font-size: 14px;
}

.invoice-items table tfoot td {
    border-bottom: none;
    padding: 8px 12px;
}

.total-row td {
    border-top: 2px solid var(--gold);
    padding-top: 15px;
}

.invoice-footer {
    text-align: center;
    margin-top: 30px;
    padding-top: 20px;
    border-top: 1px solid var(--grey-dark);
}

.invoice-footer p {
    color: var(--grey);
    font-size: 14px;
    margin: 5px 0;
}

.invoice-footer .invoice-note {
    font-size: 12px;
    color: var(--grey-dark);
}

@media print {
    .no-print { display: none !important; }
    .navbar, .footer, .btn, .invoice-print-btn { display: none !important; }
    body { background: #fff !important; color: #000 !important; }
    .invoice-container { padding: 0 !important; }
    .invoice-content { background: #fff !important; border: none !important; padding: 20px !important; border-radius: 0 !important; box-shadow: none !important; }
    .invoice-logo h1, .invoice-title h2 { color: #000 !important; }
    .invoice-logo i { color: #000 !important; }
    .invoice-divider { border-top-color: #ddd !important; }
    .invoice-buyer h3, .invoice-order h3, .invoice-items h3 { color: #000 !important; }
    .invoice-buyer p, .invoice-order p, .invoice-items table td { color: #333 !important; }
    .invoice-buyer p strong, .invoice-order p strong { color: #000 !important; }
    .invoice-items table th { color: #666 !important; border-bottom: 1px solid #ddd !important; }
    .invoice-items table td { border-bottom: 1px solid #eee !important; }
    .total-row td { border-top: 2px solid #000 !important; }
    .status-badge { color: #fff !important; }
    .status-pending { background: #ffa502 !important; }
    .status-paid { background: #3498db !important; }
    .status-processing { background: #9b59b6 !important; }
    .status-shipped { background: #f39c12 !important; }
    .status-completed { background: #2ed573 !important; }
    .status-cancelled { background: #ff4757 !important; }
    .invoice-footer { border-top-color: #ddd !important; }
    .invoice-footer p { color: #666 !important; }
    .invoice-footer .invoice-note { color: #999 !important; }
}

@media (max-width: 768px) {
    .invoice-header { flex-direction: column; text-align: center; gap: 15px; }
    .invoice-title { text-align: center; }
    .invoice-info { grid-template-columns: 1fr; gap: 15px; }
    .invoice-content { padding: 20px; }
    .invoice-print-btn { justify-content: center; }
}

@media (max-width: 480px) {
    .invoice-content { padding: 15px; }
    .invoice-items table th, .invoice-items table td { padding: 6px 8px; font-size: 12px; }
    .invoice-logo h1 { font-size: 18px; }
    .invoice-title h2 { font-size: 22px; }
}
</style>