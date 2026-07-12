<?php
// Lokasi: src/views/seller/orders.php
session_start();
if (!isset($_SESSION['login']) || $_SESSION['role'] != 'seller') { 
    header("Location: ../public/login.php"); 
    exit; 
}

require_once __DIR__ . '/../../config/database.php';
global $koneksi;
// Di paling atas file setelah require controller
if (isset($_GET['ship'])) {
    $controller->shipOrder($_GET['ship']); // Panggil fungsi baru
    header("Location: orders.php?msg=shipped");
    exit;
}
 $seller_id = $_SESSION['user_id'];

// Logika: Update Status Kirim (Ketika tombol diklik)
if (isset($_GET['ship'])) {
    $order_id = intval($_GET['ship']);
    // Update status order menjadi 'shipped'
    mysqli_query($koneksi, "UPDATE orders SET status='shipped' WHERE id='$order_id'");
    header("Location: orders.php?msg=shipped");
    exit;
}

// Query: Ambil pesanan yang mengandung produk milik seller ini
// Kita join tabel orders, order_items, products, dan users (pembeli)
 $query = "SELECT 
            o.id as order_id,
            o.status as order_status,
            o.created_at,
            u.name as buyer_name,
            p.name as product_name,
            oi.quantity,
            oi.price
          FROM orders o
          JOIN order_items oi ON o.id = oi.order_id
          JOIN products p ON oi.product_id = p.id
          JOIN users u ON o.user_id = u.id
          WHERE p.user_id = '$seller_id'
          ORDER BY o.id DESC";

 $result = mysqli_query($koneksi, $query);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Pesanan Masuk - Harta Karun</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        /* CSS Sama seperti Dashboard Seller */
        :root { --gold: #D4AF37; --black: #121212; --dark-grey: #1E1E1E; }
        body { font-family: 'Poppins', sans-serif; margin: 0; background: #f4f4f4; display: flex; height: 100vh; }
        .sidebar { width: 250px; background: var(--black); color: white; display: flex; flex-direction: column; padding-top: 20px; border-right: 2px solid var(--gold); }
        .sidebar-header { padding: 0 20px 20px; text-align: center; border-bottom: 1px solid #333; }
        .sidebar-header h2 { color: var(--gold); margin: 0; font-size: 22px; }
        .nav-menu { list-style: none; padding: 0; margin: 0; }
        .nav-menu li a { display: block; padding: 15px 25px; color: #aaa; text-decoration: none; transition: 0.3s; border-left: 4px solid transparent; }
        .nav-menu li a:hover, .nav-menu li a.active { background: var(--dark-grey); color: var(--gold); border-left-color: var(--gold); }
        .nav-menu li a i { margin-right: 10px; }
        
        .main { flex: 1; padding: 30px; overflow-y: auto; }
        .card-box { background: white; border-radius: 10px; padding: 25px; box-shadow: 0 2px 5px rgba(0,0,0,0.05); }
        h2 { margin-top: 0; color: #333; }
        
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { padding: 15px; text-align: left; border-bottom: 1px solid #eee; font-size: 14px; }
        th { background: #f9f9f9; color: #555; }
        
        .badge-paid { background: #d1ecf1; color: #0c5460; padding: 4px 8px; border-radius: 4px; font-size: 12px; }
        .badge-shipped { background: #d4edda; color: #155724; padding: 4px 8px; border-radius: 4px; font-size: 12px; }
        
        .btn-process { background: var(--black); color: var(--gold); padding: 6px 12px; border-radius: 4px; text-decoration: none; font-size: 12px; border: 1px solid var(--black); }
        .btn-process:hover { background: var(--gold); color: var(--black); }
    </style>
</head>
<body>

    <!-- Sidebar (Sama persis) -->
    <div class="sidebar">
        <div class="sidebar-header">
            <h2><i class="fas fa-gem"></i> Seller</h2>
            <small style="color:#666;">Harta Karun</small>
        </div>
        <ul class="nav-menu">
            <li><a href="index.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
            <li><a href="products.php"><i class="fas fa-box"></i> Produk Saya</a></li>
            <li><a href="orders.php" class="active"><i class="fas fa-shopping-bag"></i> Pesanan Masuk</a></li>
            <li style="margin-top:auto; border-top:1px solid #333;"><a href="../public/logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
        </ul>
    </div>

    <!-- Main Content -->
    <div class="main">
        <h2>Pesanan Masuk</h2>
        <p style="color:#888;">Daftar produk Anda yang dipesan oleh pembeli.</p>

        <div class="card-box">
            <table>
                <thead>
                    <tr>
                        <th>Order ID</th>
                        <th>Tanggal</th>
                        <th>Pembeli</th>
                        <th>Produk</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    // Grouping sederhana untuk tampilan (agar tidak membingungkan)
                    $current_order_id = 0;
                    while($row = mysqli_fetch_assoc($result)) : 
                    ?>
                        <tr>
                            <td><b>#<?php echo $row['order_id']; ?></b></td>
                            <td><?php echo date('d M Y', strtotime($row['created_at'])); ?></td>
                            <td><?php echo htmlspecialchars($row['buyer_name']); ?></td>
                            <td>
                                <?php echo htmlspecialchars($row['product_name']); ?> 
                                <span style="color:#888;">(x<?php echo $row['quantity']; ?>)</span>
                            </td>
                            <td>Rp <?php echo number_format($row['price'] * $row['quantity'], 0, ',', '.'); ?></td>
                            <td>
                                <span class="badge-<?php echo $row['order_status']; ?>">
                                    <?php echo ucfirst($row['order_status']); ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($row['order_status'] == 'paid') : ?>
                                    <a href="orders.php?ship=<?php echo $row['order_id']; ?>" class="btn-process" onclick="return confirm('Konfirmasi produk sudah dikirim?')">
                                        <i class="fas fa-truck"></i> Kirim Barang
                                    </a>
                                <?php elseif ($row['order_status'] == 'shipped') : ?>
                                    <span style="color:#155724; font-size:12px;"><i class="fas fa-check"></i> Dikirim</span>
                                <?php else: ?>
                                    <span style="color:#888;">Menunggu</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

</body>
</html>