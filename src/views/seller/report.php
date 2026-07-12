<?php
session_start();
require_once __DIR__ . '/../../config/database.php';
if (!isset($_SESSION['login']) || $_SESSION['role'] != 'seller') { header("Location: ../public/login.php"); exit; }

global $koneksi;
 $user_id = $_SESSION['user_id'];

// Query Laporan Penjualan
 $query = "SELECT DATE_FORMAT(o.created_at, '%M %Y') as bulan, SUM(o.total_price) as total 
          FROM orders o
          JOIN order_items oi ON o.id = oi.order_id
          JOIN products p ON oi.product_id = p.id
          WHERE p.user_id = '$user_id' AND (o.status = 'shipped' OR o.status = 'paid')
          GROUP BY DATE_FORMAT(o.created_at, '%M %Y')
          ORDER BY o.created_at DESC";
 $result = mysqli_query($koneksi, $query);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <title>Laporan Penjualan</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins&display=swap" rel="stylesheet">
    <style>
        :root { --gold: #D4AF37; --black: #121212; }
        body { font-family: 'Poppins', sans-serif; margin: 0; background: #f4f4f4; display: flex; }
        .sidebar { width: 250px; background: var(--black); color: white; height: 100vh; display:flex; flex-direction:column; }
        .sidebar-header { padding: 20px; border-bottom: 1px solid #333; }
        .sidebar-header h2 { color: var(--gold); margin: 0; text-align:center; }
        .nav-menu { list-style: none; padding: 0; margin: 0; flex:1; }
        .nav-menu li a { display: block; padding: 15px 25px; color: #aaa; text-decoration: none; }
        .nav-menu li a:hover, .nav-menu li a.active { background: #1E1E1E; color: var(--gold); }
        .main { flex: 1; padding: 30px; }
        table { width: 100%; background: white; border-collapse: collapse; margin-top: 20px; border-radius:10px; overflow:hidden; }
        th, td { padding: 15px; border: 1px solid #eee; text-align: left; }
        th { background: var(--black); color: var(--gold); }
        .btn-print { padding: 10px 20px; background: var(--gold); color: black; border: none; border-radius: 5px; cursor: pointer; font-weight: bold; }
        @media print { .sidebar { display: none; } body { background: white; } }
    </style>
</head>
<body>
    <div class="sidebar">
        <div class="sidebar-header"><h2><i class="fas fa-gem"></i> Seller</h2></div>
        <ul class="nav-menu">
            <li><a href="index.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
            <li><a href="products.php"><i class="fas fa-box"></i> Produk</a></li>
            <li><a href="orders.php"><i class="fas fa-shopping-bag"></i> Pesanan</a></li>
            <li><a href="report.php" class="active"><i class="fas fa-chart-line"></i> Laporan</a></li>
            <li style="margin-top:auto; border-top:1px solid #333;"><a href="../public/logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
        </ul>
    </div>

    <div class="main">
        <h1>Laporan Penjualan</h1>
        <button onclick="window.print()" class="btn-print"><i class="fas fa-print"></i> Cetak Laporan</button>
        
        <table>
            <thead>
                <tr>
                    <th>Bulan</th>
                    <th>Total Penjualan (Rp)</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $grand_total = 0;
                if ($result && mysqli_num_rows($result) > 0) :
                    while($row = mysqli_fetch_assoc($result)) : 
                        $grand_total += $row['total'];
                ?>
                    <tr>
                        <td><?php echo $row['bulan']; ?></td>
                        <td>Rp <?php echo number_format($row['total'], 0, ',', '.'); ?></td>
                    </tr>
                <?php endwhile; ?>
                <tr style="font-weight:bold; background:#f9f9f9;">
                    <td>TOTAL KESELURUHAN</td>
                    <td>Rp <?php echo number_format($grand_total, 0, ',', '.'); ?></td>
                </tr>
                <?php else: ?>
                    <tr><td colspan="2" style="text-align:center;">Belum ada penjualan.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</body>
</html>