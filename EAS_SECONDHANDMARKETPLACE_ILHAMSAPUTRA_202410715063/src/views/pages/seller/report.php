<?php
// Lokasi: src/views/pages/seller/report.php
$page_title = 'Laporan Penjualan';
$active_page = 'report';

requireLogin();
requireSeller();

global $koneksi;
require_once __DIR__ . '/../../../config/config.php';
require_once HELPER_PATH . 'db_helper.php';
require_once HELPER_PATH . 'sanitize_helper.php';

$user_id = getUserId();

$month = isset($_GET['month']) ? (int)$_GET['month'] : (int)date('m');
$year = isset($_GET['year']) ? (int)$_GET['year'] : (int)date('Y');

$sql = "SELECT 
            o.id as order_id,
            o.created_at,
            o.status,
            o.total_amount,
            u.name as buyer_name,
            p.name as product_name,
            oi.quantity,
            oi.price,
            (oi.price * oi.quantity) as subtotal
        FROM orders o
        JOIN order_items oi ON o.id = oi.order_id
        JOIN products p ON oi.product_id = p.id
        JOIN users u ON o.buyer_id = u.id
        WHERE p.seller_id = ?
        AND MONTH(o.created_at) = ?
        AND YEAR(o.created_at) = ?
        AND o.status IN ('paid', 'processing', 'shipped', 'completed')
        ORDER BY o.id DESC";

$reports = db_fetch_all($koneksi, $sql, [$user_id, $month, $year], 'iii');

$total_transactions = 0;
$total_revenue = 0;
$order_ids = [];

foreach ($reports as $r) {
    if (!in_array($r['order_id'], $order_ids)) {
        $order_ids[] = $r['order_id'];
        $total_transactions++;
    }
    $total_revenue += $r['subtotal'];
}

$months = [
    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
];
?>
<div class="seller-report">
    <div class="page-header">
        <h1><i class="fas fa-chart-line"></i> Laporan Penjualan</h1>
        <button onclick="window.print()" class="btn btn-primary">
            <i class="fas fa-print"></i> Cetak Laporan
        </button>
    </div>

    <div class="filter-section">
        <form method="GET" action="index.php" class="filter-form">
            <input type="hidden" name="page" value="seller/report">
            <div class="filter-group">
                <label>Bulan:</label>
                <select name="month">
                    <?php foreach ($months as $m => $name) : ?>
                    <option value="<?php echo $m; ?>" <?php echo $m == $month ? 'selected' : ''; ?>>
                        <?php echo $name; ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filter-group">
                <label>Tahun:</label>
                <select name="year">
                    <?php for ($y = date('Y') - 3; $y <= date('Y'); $y++) : ?>
                    <option value="<?php echo $y; ?>" <?php echo $y == $year ? 'selected' : ''; ?>>
                        <?php echo $y; ?>
                    </option>
                    <?php endfor; ?>
                </select>
            </div>
            <button type="submit" class="btn btn-secondary btn-sm">
                <i class="fas fa-filter"></i> Tampilkan
            </button>
        </form>
    </div>

    <div class="summary-grid">
        <div class="summary-card">
            <div class="summary-icon"><i class="fas fa-shopping-bag"></i></div>
            <div class="summary-info">
                <h3>Total Transaksi</h3>
                <p><?php echo $total_transactions; ?></p>
            </div>
        </div>
        <div class="summary-card">
            <div class="summary-icon"><i class="fas fa-money-bill-wave"></i></div>
            <div class="summary-info">
                <h3>Total Pendapatan</h3>
                <p>Rp <?php echo number_format($total_revenue, 0, ',', '.'); ?></p>
            </div>
        </div>
        <div class="summary-card">
            <div class="summary-icon"><i class="fas fa-calendar-alt"></i></div>
            <div class="summary-info">
                <h3>Periode</h3>
                <p><?php echo $months[$month] . ' ' . $year; ?></p>
            </div>
        </div>
    </div>

    <?php if (count($reports) > 0) : ?>
    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Order</th>
                    <th>Produk</th>
                    <th>Pembeli</th>
                    <th>Qty</th>
                    <th>Harga</th>
                    <th>Subtotal</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($reports as $row) : ?>
                <tr>
                    <td><?php echo date('d M Y', strtotime($row['created_at'])); ?></td>
                    <td>#<?php echo $row['order_id']; ?></td>
                    <td><?php echo safeEcho($row['product_name']); ?></td>
                    <td><?php echo safeEcho($row['buyer_name']); ?></td>
                    <td><?php echo $row['quantity']; ?></td>
                    <td>Rp <?php echo number_format($row['price'], 0, ',', '.'); ?></td>
                    <td><strong>Rp <?php echo number_format($row['subtotal'], 0, ',', '.'); ?></strong></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr>
                    <th colspan="6" style="text-align:right;">TOTAL</th>
                    <th><strong>Rp <?php echo number_format($total_revenue, 0, ',', '.'); ?></strong></th>
                </tr>
            </tfoot>
        </table>
    </div>
    <?php else : ?>
    <div class="empty-state">
        <i class="fas fa-chart-pie"></i>
        <h3>Belum Ada Data</h3>
        <p>Belum ada transaksi pada periode <?php echo $months[$month] . ' ' . $year; ?>.</p>
    </div>
    <?php endif; ?>
</div>

<style>
.seller-report { max-width: 1100px; margin: 0 auto; padding: 0 20px; }
.page-header {
    display: flex; justify-content: space-between; align-items: center;
    margin-bottom: 25px; flex-wrap: wrap; gap: 15px;
}
.page-header h1 { font-size: 28px; color: var(--white); margin: 0; }
.page-header h1 i { color: var(--gold); }
.filter-section {
    background: var(--black-light); padding: 15px 20px;
    border-radius: var(--radius); margin-bottom: 25px;
    border: 1px solid rgba(255, 215, 0, 0.08);
}
.filter-form { display: flex; gap: 20px; align-items: center; flex-wrap: wrap; }
.filter-group { display: flex; align-items: center; gap: 10px; }
.filter-group label { color: var(--grey-light); font-size: 14px; font-weight: 600; }
.filter-group select { padding: 8px 14px; border-radius: 8px; border: 1px solid var(--grey-dark); background: var(--black); color: var(--white); font-family: 'Poppins', sans-serif; cursor: pointer; }
.summary-grid {
    display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 20px; margin-bottom: 30px;
}
.summary-card {
    background: var(--black-light); padding: 20px; border-radius: var(--radius);
    border: 1px solid rgba(255, 215, 0, 0.08);
    display: flex; align-items: center; gap: 18px;
}
.summary-icon {
    width: 50px; height: 50px; background: var(--black);
    border-radius: 10px; display: flex; align-items: center;
    justify-content: center; color: var(--gold); font-size: 22px;
}
.summary-info h3 { color: var(--grey); font-size: 12px; font-weight: 600; margin: 0; text-transform: uppercase; letter-spacing: 0.5px; }
.summary-info p { color: var(--white); font-size: 20px; font-weight: 700; margin: 5px 0 0; }
.table-container {
    overflow-x: auto; border-radius: var(--radius);
    border: 1px solid var(--grey-dark); background: var(--black-light);
}
table { width: 100%; border-collapse: collapse; font-size: 14px; }
table th { background: var(--black); color: var(--gold); padding: 14px 18px; text-align: left; font-weight: 600; border-bottom: 2px solid var(--gold); }
table td { padding: 12px 18px; border-bottom: 1px solid var(--grey-dark); color: var(--grey-light); }
table tr:hover td { background: rgba(255, 215, 0, 0.03); }
table tfoot th { background: var(--black); color: var(--gold); font-size: 16px; }
.empty-state { text-align: center; padding: 60px 20px; color: var(--grey); }
.empty-state i { font-size: 60px; color: var(--grey-dark); margin-bottom: 20px; }
.empty-state h3 { color: var(--white); margin-bottom: 10px; }
@media print {
    .navbar, .page-header .btn, .filter-section { display: none !important; }
    body { background: #fff !important; color: #000 !important; }
    .seller-report { padding: 0 !important; }
    .summary-card, .table-container { background: #fff !important; border: 1px solid #ddd !important; }
    .summary-icon { background: #f5f5f5 !important; color: #000 !important; }
    .summary-info h3 { color: #666 !important; }
    .summary-info p { color: #000 !important; }
    table th { background: #f5f5f5 !important; color: #000 !important; border-bottom: 2px solid #000 !important; }
    table td { color: #333 !important; border-bottom: 1px solid #ddd !important; }
    .badge { background: #eee !important; color: #000 !important; }
}
@media (max-width: 768px) {
    .page-header h1 { font-size: 22px; }
    .filter-form { flex-direction: column; align-items: stretch; }
    .summary-grid { grid-template-columns: 1fr; }
}
</style>