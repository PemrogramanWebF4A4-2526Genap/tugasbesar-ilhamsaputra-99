<?php
// Lokasi: src/views/buyer/orders.php
session_start();
if (!isset($_SESSION['login'])) { header("Location: ../public/login.php"); exit; }

require_once __DIR__ . '/../../config/database.php';
global $koneksi;

 $user_id = $_SESSION['user_id'];

// Ambil data pesanan
 $query = "SELECT * FROM orders WHERE user_id = '$user_id' ORDER BY id DESC";
 $result = mysqli_query($koneksi, $query);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Pesanan Saya - Harta Karun</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root { --gold: #D4AF37; --black: #121212; }
        body { font-family: 'Poppins', sans-serif; margin: 0; background: #f5f5f5; }
        
        /* Navbar Standard */
        nav { background: var(--black); padding: 15px 40px; display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid var(--gold); }
        nav a.logo { color: var(--gold); font-size: 22px; font-weight: bold; text-decoration: none; }
        nav a.menu { color: #aaa; text-decoration: none; margin-left: 20px; font-size: 14px; }
        nav a.menu.active { color: var(--gold); font-weight: bold; }

        .container { max-width: 900px; margin: 40px auto; padding: 0 20px; }
        
        .order-card { background: white; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); margin-bottom: 20px; overflow: hidden; }
        .order-header { background: #f9f9f9; padding: 15px 20px; display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #eee; }
        .order-id { font-weight: bold; color: #333; }
        
        .badge { padding: 5px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; }
        .badge-pending { background: #fff3cd; color: #856404; }
        .badge-paid { background: #d1ecf1; color: #0c5460; }
        .badge-shipped { background: #d4edda; color: #155724; }

        .order-body { padding: 20px; }
        .order-date { font-size: 13px; color: #888; margin-bottom: 5px; }
        .order-total { font-size: 18px; font-weight: bold; color: var(--black); margin-bottom: 15px; }
        
        .btn-action { display: inline-block; padding: 8px 20px; border-radius: 5px; text-decoration: none; font-size: 14px; font-weight: 600; transition: 0.3s; }
        .btn-pay { background: var(--gold); color: black; }
        .btn-pay:hover { background: #FDB931; box-shadow: 0 0 10px rgba(212, 175, 55, 0.5); }
        .btn-detail { background: white; color: #333; border: 1px solid #ddd; }

        .empty-state { text-align: center; padding: 50px; color: #888; }
    </style>
</head>
<body>
    <nav>
        <a href="index.php" class="logo"><i class="fas fa-gem"></i> Harta Karun</a>
        <div>
            <a href="index.php" class="menu">Produk</a>
            <a href="cart.php" class="menu">Keranjang</a>
            <a href="orders.php" class="menu active">Pesanan Saya</a>
        </div>
    </nav>

    <div class="container">
        <h2 style="margin-bottom: 20px;">Riwayat Transaksi</h2>

        <?php if (mysqli_num_rows($result) > 0) : ?>
            <?php while($row = mysqli_fetch_assoc($result)) : ?>
                <div class="order-card">
                    <div class="order-header">
                        <span class="order-id">Order #<?php echo $row['id']; ?></span>
                        <span class="badge badge-<?php echo $row['status']; ?>">
                            <?php echo ucfirst($row['status']); ?>
                        </span>
                    </div>
                    <div class="order-body">
                        <div class="order-date">
                            <i class="fas fa-calendar-alt"></i> <?php echo date('d M Y, H:i', strtotime($row['created_at'])); ?>
                        </div>
                        <div class="order-total">
                            Total: Rp <?php echo number_format($row['total_price'], 0, ',', '.'); ?>
                        </div>
                        
                        <?php if ($row['status'] == 'pending') : ?>
                            <a href="payment.php?id=<?php echo $row['id']; ?>" class="btn-action btn-pay">
                                <i class="fas fa-upload"></i> Konfirmasi Pembayaran
                            </a>
                        <?php elseif ($row['status'] == 'paid') : ?>
                            <span style="color: #155724; font-size: 14px;"><i class="fas fa-check"></i> Menunggu dikirim</span>
                        <?php else : ?>
                            <span style="color: #888; font-size: 14px;">Pesanan Selesai</span>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else : ?>
            <div class="empty-state">
                <i class="fas fa-receipt" style="font-size: 50px; margin-bottom: 15px; color: #ddd;"></i>
                <h3>Belum ada transaksi</h3>
                <p>Sepertinya Anda belum pernah berbelanja.</p>
                <a href="index.php" style="color: var(--gold); font-weight: bold;">Mulai Belanja</a>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>