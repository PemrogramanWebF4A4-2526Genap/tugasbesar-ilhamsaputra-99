<?php
// Lokasi: src/views/pages/admin/dashboard.php
// Dashboard Admin
$page_title = 'Dashboard Admin';
$active_page = 'dashboard';

requireLogin();
requireAdmin();

global $koneksi;
require_once __DIR__ . '/../../../config/config.php';
require_once HELPER_PATH . 'db_helper.php';
require_once HELPER_PATH . 'sanitize_helper.php';
require_once HELPER_PATH . 'email_helper.php';

// ============================================
// AMBIL DATA STATISTIK
// ============================================

// Total User
$total_users = db_fetch_one($koneksi, "SELECT COUNT(*) as total FROM users")['total'] ?? 0;

// Total Produk
$total_products = db_fetch_one($koneksi, "SELECT COUNT(*) as total FROM products WHERE status = 'available'")['total'] ?? 0;

// Pesanan Hari Ini
$today_orders = db_fetch_one(
    $koneksi,
    "SELECT COUNT(*) as total FROM orders WHERE DATE(created_at) = CURDATE()"
)['total'] ?? 0;

// Pembayaran Pending
$pending_payments = db_fetch_one(
    $koneksi,
    "SELECT COUNT(*) as total FROM payments WHERE status = 'pending'"
)['total'] ?? 0;

// ============================================
// DATA CHART.JS - Pesanan per Bulan (6 bulan terakhir)
// ============================================

$monthly_orders = db_fetch_all(
    $koneksi,
    "SELECT 
        DATE_FORMAT(created_at, '%Y-%m') as month,
        COUNT(*) as total,
        MONTHNAME(created_at) as month_name,
        YEAR(created_at) as year
     FROM orders 
     WHERE created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
     GROUP BY DATE_FORMAT(created_at, '%Y-%m')
     ORDER BY month ASC"
);

// Format untuk Chart.js
$labels = [];
$data = [];
foreach ($monthly_orders as $row) {
    $labels[] = $row['month_name'] . ' ' . $row['year'];
    $data[] = (int)$row['total'];
}

// Jika data kurang dari 6 bulan, isi dengan 0
while (count($labels) < 6) {
    array_unshift($labels, '');
    array_unshift($data, 0);
}

// ============================================
// PEMBAYARAN PENDING TERBARU
// ============================================
$pending_payments_list = db_fetch_all(
    $koneksi,
    "SELECT p.*, u.name as buyer_name, o.total_amount 
     FROM payments p
     JOIN orders o ON p.order_id = o.id
     JOIN users u ON o.buyer_id = u.id
     WHERE p.status = 'pending'
     ORDER BY p.id DESC
     LIMIT 5"
);
?>
<div class="admin-dashboard">
    <h1 class="dashboard-title"><i class="fas fa-tachometer-alt"></i> Dashboard Admin</h1>
    <p class="dashboard-subtitle">Selamat datang, <?php echo safeEcho(getUserName()); ?>!</p>

    <!-- STATISTIK -->
    <div class="stat-grid">
        <div class="stat-card">
            <div class="stat-icon" style="background:rgba(52,152,219,0.15); color:#3498db;">
                <i class="fas fa-users"></i>
            </div>
            <div class="stat-info">
                <h3>Total User</h3>
                <p><?php echo $total_users; ?></p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon" style="background:rgba(46,213,115,0.15); color:#2ed573;">
                <i class="fas fa-box"></i>
            </div>
            <div class="stat-info">
                <h3>Produk Tersedia</h3>
                <p><?php echo $total_products; ?></p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon" style="background:rgba(243,156,18,0.15); color:#f39c12;">
                <i class="fas fa-shopping-bag"></i>
            </div>
            <div class="stat-info">
                <h3>Pesanan Hari Ini</h3>
                <p><?php echo $today_orders; ?></p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon" style="background:rgba(255,71,87,0.15); color:#ff4757;">
                <i class="fas fa-clock"></i>
            </div>
            <div class="stat-info">
                <h3>Pending Payment</h3>
                <p><?php echo $pending_payments; ?></p>
            </div>
        </div>
    </div>

    <!-- CHART & PAYMENTS -->
    <div class="dashboard-grid">
        <!-- CHART -->
        <div class="dashboard-card chart-card">
            <div class="card-header">
                <h3><i class="fas fa-chart-line"></i> Pesanan 6 Bulan Terakhir</h3>
            </div>
            <div class="card-body">
                <canvas id="ordersChart" height="250"></canvas>
            </div>
        </div>

        <!-- PAYMENTS PENDING -->
        <div class="dashboard-card payments-card">
            <div class="card-header">
                <h3><i class="fas fa-credit-card"></i> Pembayaran Pending</h3>
                <a href="index.php?page=admin/payments" class="view-all">Lihat Semua →</a>
            </div>
            <div class="card-body">
                <?php if (count($pending_payments_list) > 0) : ?>
                <div class="payment-list">
                    <?php foreach ($pending_payments_list as $payment) : ?>
                    <div class="payment-item">
                        <div class="payment-info">
                            <span class="payment-id">#<?php echo $payment['order_id']; ?></span>
                            <span class="payment-buyer"><?php echo safeEcho($payment['buyer_name']); ?></span>
                            <span class="payment-amount">Rp <?php echo number_format($payment['total_amount'], 0, ',', '.'); ?></span>
                        </div>
                        <a href="index.php?page=admin/payments&verify=<?php echo $payment['id']; ?>" 
                           class="btn btn-success btn-sm btn-verify"
                           onclick="return confirm('Verifikasi pembayaran ini?')">
                            <i class="fas fa-check"></i> Verifikasi
                        </a>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php else : ?>
                <p class="empty-text">Tidak ada pembayaran pending.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
// ============================================
// CHART.JS - LINE CHART
// ============================================
document.addEventListener('DOMContentLoaded', function() {
    const ctx = document.getElementById('ordersChart').getContext('2d');
    
    // Data dari PHP
    const labels = <?php echo json_encode($labels); ?>;
    const data = <?php echo json_encode($data); ?>;
    
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: labels,
            datasets: [{
                label: 'Jumlah Pesanan',
                data: data,
                backgroundColor: 'rgba(255, 215, 0, 0.1)',
                borderColor: '#FFD700',
                borderWidth: 3,
                pointBackgroundColor: '#FFD700',
                pointBorderColor: '#1a1a1a',
                pointBorderWidth: 2,
                tension: 0.3,
                fill: true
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
                        stepSize: 1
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
</script>

<style>
.admin-dashboard {
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 20px;
}

.dashboard-title {
    font-size: 28px;
    color: var(--white);
    margin: 0;
}

.dashboard-title i {
    color: var(--gold);
}

.dashboard-subtitle {
    color: var(--grey);
    margin: 5px 0 25px;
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
    transform: translateY(-2px);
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
    font-size: 24px;
    font-weight: 700;
    margin: 5px 0 0;
}

.dashboard-grid {
    display: grid;
    grid-template-columns: 2fr 1fr;
    gap: 25px;
}

.dashboard-card {
    background: var(--black-light);
    border-radius: var(--radius);
    border: 1px solid rgba(255, 215, 0, 0.08);
    overflow: hidden;
}

.card-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 18px 24px;
    border-bottom: 1px solid var(--grey-dark);
}

.card-header h3 {
    color: var(--white);
    font-size: 16px;
    margin: 0;
}

.card-header h3 i {
    color: var(--gold);
    margin-right: 8px;
}

.view-all {
    color: var(--gold);
    text-decoration: none;
    font-size: 13px;
    font-weight: 600;
}

.view-all:hover {
    color: var(--gold-light);
}

.card-body {
    padding: 20px 24px;
}

.chart-card .card-body {
    padding: 10px 20px 20px;
    height: 280px;
}

.payment-list {
    display: flex;
    flex-direction: column;
    gap: 10px;
}

.payment-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 10px 14px;
    background: var(--black);
    border-radius: 8px;
    border: 1px solid var(--grey-dark);
}

.payment-info {
    display: flex;
    align-items: center;
    gap: 15px;
    flex-wrap: wrap;
}

.payment-id {
    color: var(--gold);
    font-weight: 600;
    font-size: 13px;
}

.payment-buyer {
    color: var(--grey-light);
    font-size: 13px;
}

.payment-amount {
    color: var(--white);
    font-weight: 600;
    font-size: 14px;
}

.btn-verify {
    padding: 4px 12px;
    font-size: 11px;
}

.empty-text {
    color: var(--grey);
    text-align: center;
    padding: 15px 0;
    margin: 0;
}

@media (max-width: 1024px) {
    .dashboard-grid {
        grid-template-columns: 1fr;
    }
    
    .chart-card .card-body {
        height: 220px;
    }
}

@media (max-width: 768px) {
    .dashboard-title {
        font-size: 22px;
    }
    
    .stat-grid {
        grid-template-columns: repeat(2, 1fr);
    }
    
    .payment-item {
        flex-direction: column;
        align-items: stretch;
        gap: 10px;
    }
}

@media (max-width: 480px) {
    .stat-grid {
        grid-template-columns: 1fr;
    }
    
    .payment-info {
        flex-direction: column;
        align-items: flex-start;
        gap: 5px;
    }
}
</style>