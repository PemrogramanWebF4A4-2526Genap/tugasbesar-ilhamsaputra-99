<?php
// Lokasi: src/views/pages/admin/reports.php
// Laporan & Analytics Admin
$page_title = 'Laporan & Analytics';
$active_page = 'reports';

requireLogin();
requireAdmin();

global $koneksi;
require_once __DIR__ . '/../../../config/config.php';
require_once HELPER_PATH . 'db_helper.php';
require_once HELPER_PATH . 'sanitize_helper.php';
require_once HELPER_PATH . 'email_helper.php';

// Filter bulan & tahun
$month = isset($_GET['month']) ? (int)$_GET['month'] : (int)date('m');
$year = isset($_GET['year']) ? (int)$_GET['year'] : (int)date('Y');

if ($month < 1 || $month > 12) $month = (int)date('m');
if ($year < 2000 || $year > 2100) $year = (int)date('Y');

// Total Transaksi
$total_transactions = db_fetch_one(
    $koneksi,
    "SELECT COUNT(*) as total FROM orders 
     WHERE status = 'completed' 
     AND MONTH(created_at) = ? AND YEAR(created_at) = ?",
    [$month, $year],
    'ii'
);
$total_transactions = $total_transactions['total'] ?? 0;

// Total Revenue
$total_revenue = db_fetch_one(
    $koneksi,
    "SELECT SUM(total_amount) as total FROM orders 
     WHERE status = 'completed' 
     AND MONTH(created_at) = ? AND YEAR(created_at) = ?",
    [$month, $year],
    'ii'
);
$total_revenue = $total_revenue['total'] ?? 0;

// Produk Terlaris
$top_product = db_fetch_one(
    $koneksi,
    "SELECT p.name as product_name, SUM(oi.quantity) as total_sold
     FROM order_items oi
     JOIN products p ON oi.product_id = p.id
     JOIN orders o ON oi.order_id = o.id
     WHERE o.status = 'completed' 
     AND MONTH(o.created_at) = ? AND YEAR(o.created_at) = ?
     GROUP BY oi.product_id
     ORDER BY total_sold DESC
     LIMIT 1",
    [$month, $year],
    'ii'
);

// Buyer Paling Aktif
$top_buyer = db_fetch_one(
    $koneksi,
    "SELECT u.name as buyer_name, COUNT(o.id) as total_orders
     FROM orders o
     JOIN users u ON o.buyer_id = u.id
     WHERE o.status = 'completed' 
     AND MONTH(o.created_at) = ? AND YEAR(o.created_at) = ?
     GROUP BY o.buyer_id
     ORDER BY total_orders DESC
     LIMIT 1",
    [$month, $year],
    'ii'
);

// Weekly Revenue
$weekly_revenue = db_fetch_all(
    $koneksi,
    "SELECT 
        WEEK(created_at, 1) as week_number,
        SUM(total_amount) as total
     FROM orders 
     WHERE status = 'completed' 
     AND MONTH(created_at) = ? AND YEAR(created_at) = ?
     GROUP BY WEEK(created_at, 1)
     ORDER BY week_number ASC",
    [$month, $year],
    'ii'
);

$week_labels = [];
$week_data = [];
foreach ($weekly_revenue as $row) {
    $week_labels[] = 'Minggu ' . $row['week_number'];
    $week_data[] = (float)$row['total'];
}

// Category Distribution
$category_distribution = db_fetch_all(
    $koneksi,
    "SELECT c.name as category_name, COUNT(oi.id) as total_sold
     FROM order_items oi
     JOIN products p ON oi.product_id = p.id
     JOIN categories c ON p.category_id = c.id
     JOIN orders o ON oi.order_id = o.id
     WHERE o.status = 'completed' 
     AND MONTH(o.created_at) = ? AND YEAR(o.created_at) = ?
     GROUP BY p.category_id
     ORDER BY total_sold DESC",
    [$month, $year],
    'ii'
);

$category_labels = [];
$category_data = [];
foreach ($category_distribution as $row) {
    $category_labels[] = $row['category_name'] ?? 'Tanpa Kategori';
    $category_data[] = (int)$row['total_sold'];
}

// Detail Reports
$reports = db_fetch_all(
    $koneksi,
    "SELECT 
        o.id as order_id,
        o.created_at,
        o.total_amount,
        u.name as buyer_name,
        p.name as product_name,
        oi.quantity,
        seller.name as seller_name
     FROM orders o
     JOIN order_items oi ON o.id = oi.order_id
     JOIN products p ON oi.product_id = p.id
     JOIN users u ON o.buyer_id = u.id
     JOIN users seller ON p.seller_id = seller.id
     WHERE o.status = 'completed' 
     AND MONTH(o.created_at) = ? AND YEAR(o.created_at) = ?
     ORDER BY o.id DESC
     LIMIT 100",
    [$month, $year],
    'ii'
);

$months = [
    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
];
?>
<div class="admin-reports">
    <div class="page-header">
        <h1><i class="fas fa-chart-bar"></i> Laporan & Analytics</h1>
        <span class="period-label">Periode: <?php echo $months[$month] . ' ' . $year; ?></span>
    </div>

    <div class="filter-section">
        <form method="GET" action="index.php" class="filter-form">
            <input type="hidden" name="page" value="admin/reports">
            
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

    <div class="stat-grid">
        <div class="stat-card">
            <div class="stat-icon" style="background:rgba(46,213,115,0.15); color:#2ed573;">
                <i class="fas fa-shopping-bag"></i>
            </div>
            <div class="stat-info">
                <h3>Total Transaksi</h3>
                <p><?php echo $total_transactions; ?></p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon" style="background:rgba(255,215,0,0.15); color:#FFD700;">
                <i class="fas fa-money-bill-wave"></i>
            </div>
            <div class="stat-info">
                <h3>Total Revenue</h3>
                <p>Rp <?php echo number_format($total_revenue, 0, ',', '.'); ?></p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon" style="background:rgba(52,152,219,0.15); color:#3498db;">
                <i class="fas fa-crown"></i>
            </div>
            <div class="stat-info">
                <h3>Produk Terlaris</h3>
                <p><?php echo safeEcho($top_product['product_name'] ?? '-'); ?></p>
                <small><?php echo $top_product['total_sold'] ?? 0; ?> terjual</small>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon" style="background:rgba(155,89,182,0.15); color:#9b59b6;">
                <i class="fas fa-user-tie"></i>
            </div>
            <div class="stat-info">
                <h3>Buyer Paling Aktif</h3>
                <p><?php echo safeEcho($top_buyer['buyer_name'] ?? '-'); ?></p>
                <small><?php echo $top_buyer['total_orders'] ?? 0; ?> transaksi</small>
            </div>
        </div>
    </div>

    <div class="charts-grid">
        <div class="chart-card">
            <div class="card-header">
                <h3><i class="fas fa-chart-line"></i> Revenue per Minggu</h3>
            </div>
            <div class="card-body">
                <canvas id="revenueChart" height="200"></canvas>
            </div>
        </div>
        <div class="chart-card">
            <div class="card-header">
                <h3><i class="fas fa-chart-pie"></i> Distribusi Kategori</h3>
            </div>
            <div class="card-body">
                <canvas id="categoryChart" height="200"></canvas>
            </div>
        </div>
    </div>

    <div class="table-section">
        <div class="table-header">
            <h3><i class="fas fa-table"></i> Detail Transaksi</h3>
            <button onclick="exportTableToCSV('report-table', 'laporan_penjualan_<?php echo $year . '_' . str_pad($month, 2, '0', STR_PAD_LEFT); ?>.csv')" 
                    class="btn btn-primary btn-sm">
                <i class="fas fa-file-csv"></i> Export CSV
            </button>
        </div>
        <div class="table-container">
            <table id="report-table">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Order</th>
                        <th>Pembeli</th>
                        <th>Penjual</th>
                        <th>Produk</th>
                        <th>Qty</th>
                        <th>Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($reports) > 0) : ?>
                        <?php foreach ($reports as $row) : ?>
                        <tr>
                            <td><?php echo date('d M Y', strtotime($row['created_at'])); ?></td>
                            <td>#<?php echo $row['order_id']; ?></td>
                            <td><?php echo safeEcho($row['buyer_name']); ?></td>
                            <td><?php echo safeEcho($row['seller_name']); ?></td>
                            <td><?php echo safeEcho($row['product_name']); ?></td>
                            <td><?php echo $row['quantity']; ?></td>
                            <td><strong>Rp <?php echo number_format($row['total_amount'], 0, ',', '.'); ?></strong></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else : ?>
                        <tr>
                            <td colspan="7" class="empty-row">Belum ada transaksi pada periode ini.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <th colspan="6" style="text-align:right;">TOTAL</th>
                        <th><strong>Rp <?php echo number_format($total_revenue, 0, ',', '.'); ?></strong></th>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const ctx1 = document.getElementById('revenueChart').getContext('2d');
    const weekLabels = <?php echo json_encode($week_labels); ?>;
    const weekData = <?php echo json_encode($week_data); ?>;
    
    new Chart(ctx1, {
        type: 'bar',
        data: {
            labels: weekLabels.length > 0 ? weekLabels : ['Belum Ada Data'],
            datasets: [{
                label: 'Revenue (Rp)',
                data: weekData.length > 0 ? weekData : [0],
                backgroundColor: 'rgba(255, 215, 0, 0.6)',
                borderColor: '#FFD700',
                borderWidth: 2,
                borderRadius: 4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    labels: {
                        color: '#cccccc',
                        font: { family: 'Poppins' }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        color: '#888888',
                        callback: function(value) {
                            return 'Rp ' + value.toLocaleString('id-ID');
                        }
                    },
                    grid: {
                        color: 'rgba(255,255,255,0.05)'
                    }
                },
                x: {
                    ticks: {
                        color: '#888888'
                    },
                    grid: {
                        display: false
                    }
                }
            }
        }
    });
});

document.addEventListener('DOMContentLoaded', function() {
    const ctx2 = document.getElementById('categoryChart').getContext('2d');
    const categoryLabels = <?php echo json_encode($category_labels); ?>;
    const categoryData = <?php echo json_encode($category_data); ?>;
    const categoryColors = ['#FFD700', '#3498db', '#2ed573', '#ff6b6b', '#9b59b6', '#f39c12', '#1abc9c', '#e74c3c', '#e67e22', '#2ecc71'];
    
    new Chart(ctx2, {
        type: 'pie',
        data: {
            labels: categoryLabels.length > 0 ? categoryLabels : ['Belum Ada Data'],
            datasets: [{
                data: categoryData.length > 0 ? categoryData : [1],
                backgroundColor: categoryLabels.length > 0 ? categoryColors.slice(0, categoryLabels.length) : ['#555'],
                borderColor: '#1a1a1a',
                borderWidth: 2
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'right',
                    labels: {
                        color: '#cccccc',
                        font: { family: 'Poppins', size: 11 },
                        padding: 15,
                        boxWidth: 12
                    }
                }
            }
        }
    });
});

function exportTableToCSV(tableId, filename) {
    const table = document.getElementById(tableId);
    if (!table) return;
    
    let csv = [];
    const rows = table.querySelectorAll('tr');
    
    for (const row of rows) {
        const rowData = [];
        const cols = row.querySelectorAll('th, td');
        for (const col of cols) {
            let text = col.innerText.trim();
            if (text.includes(',') || text.includes('"') || text.includes('\n')) {
                text = '"' + text.replace(/"/g, '""') + '"';
            }
            rowData.push(text);
        }
        csv.push(rowData.join(','));
    }
    
    const csvContent = csv.join('\n');
    const blob = new Blob(["\uFEFF" + csvContent], { type: 'text/csv;charset=utf-8;' });
    const link = document.createElement('a');
    const url = URL.createObjectURL(blob);
    
    link.setAttribute('href', url);
    link.setAttribute('download', filename);
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
    URL.revokeObjectURL(url);
}
</script>

<style>
.admin-reports {
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 20px;
}

.page-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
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

.period-label {
    color: var(--gold);
    font-weight: 600;
    font-size: 16px;
}

.filter-section {
    background: var(--black-light);
    padding: 15px 20px;
    border-radius: var(--radius);
    margin-bottom: 25px;
    border: 1px solid rgba(255, 215, 0, 0.08);
}

.filter-form {
    display: flex;
    gap: 20px;
    align-items: center;
    flex-wrap: wrap;
}

.filter-group {
    display: flex;
    align-items: center;
    gap: 10px;
}

.filter-group label {
    color: var(--grey-light);
    font-size: 14px;
    font-weight: 600;
}

.filter-group select {
    padding: 8px 14px;
    border-radius: 8px;
    border: 1px solid var(--grey-dark);
    background: var(--black);
    color: var(--white);
    font-family: 'Poppins', sans-serif;
    cursor: pointer;
}

.stat-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 20px;
    margin-bottom: 30px;
}

.stat-card {
    background: var(--black-light);
    padding: 20px;
    border-radius: var(--radius);
    border: 1px solid rgba(255, 215, 0, 0.08);
    display: flex;
    align-items: center;
    gap: 18px;
    transition: var(--transition);
}

.stat-card:hover {
    border-color: rgba(255, 215, 0, 0.2);
}

.stat-icon {
    width: 50px;
    height: 50px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 22px;
}

.stat-info h3 {
    color: var(--grey);
    font-size: 12px;
    font-weight: 600;
    margin: 0;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.stat-info p {
    color: var(--white);
    font-size: 20px;
    font-weight: 700;
    margin: 3px 0 0;
}

.stat-info small {
    color: var(--grey);
    font-size: 12px;
}

.charts-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 25px;
    margin-bottom: 30px;
}

.chart-card {
    background: var(--black-light);
    border-radius: var(--radius);
    border: 1px solid rgba(255, 215, 0, 0.08);
    overflow: hidden;
}

.card-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 14px 20px;
    border-bottom: 1px solid var(--grey-dark);
}

.card-header h3 {
    color: var(--white);
    font-size: 14px;
    margin: 0;
}

.card-header h3 i {
    color: var(--gold);
    margin-right: 8px;
}

.card-body {
    padding: 16px 20px 20px;
    height: 230px;
}

.table-section {
    background: var(--black-light);
    border-radius: var(--radius);
    border: 1px solid rgba(255, 215, 0, 0.08);
    overflow: hidden;
}

.table-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 14px 20px;
    border-bottom: 1px solid var(--grey-dark);
    flex-wrap: wrap;
    gap: 10px;
}

.table-header h3 {
    color: var(--white);
    font-size: 14px;
    margin: 0;
}

.table-header h3 i {
    color: var(--gold);
    margin-right: 8px;
}

.table-container {
    overflow-x: auto;
    padding: 0 0 1px 0;
}

table {
    width: 100%;
    border-collapse: collapse;
    font-size: 13px;
}

table th {
    background: var(--black);
    color: var(--gold);
    padding: 12px 16px;
    text-align: left;
    font-weight: 600;
    border-bottom: 2px solid var(--gold);
}

table td {
    padding: 10px 16px;
    border-bottom: 1px solid var(--grey-dark);
    color: var(--grey-light);
}

table tr:hover td {
    background: rgba(255, 215, 0, 0.03);
}

table tfoot th {
    background: var(--black);
    color: var(--gold);
    font-size: 15px;
}

.empty-row {
    text-align: center;
    color: var(--grey);
    padding: 30px !important;
}

@media (max-width: 1024px) {
    .charts-grid {
        grid-template-columns: 1fr;
    }
    
    .chart-card .card-body {
        height: 200px;
    }
}

@media (max-width: 768px) {
    .page-header h1 {
        font-size: 22px;
    }
    
    .filter-form {
        flex-direction: column;
        align-items: stretch;
    }
    
    .stat-grid {
        grid-template-columns: repeat(2, 1fr);
    }
    
    .stat-card {
        padding: 15px;
    }
    
    .stat-info p {
        font-size: 16px;
    }
    
    table {
        font-size: 12px;
    }
    
    table th, table td {
        padding: 8px 10px;
    }
}

@media (max-width: 480px) {
    .stat-grid {
        grid-template-columns: 1fr;
    }
}
</style>