<?php
// Lokasi: src/views/buyer/cart.php
session_start();

if (!isset($_SESSION['login'])) {
    header("Location: ../public/login.php");
    exit;
}

require_once __DIR__ . '/../../controllers/ProductController.php';

 $controller = new ProductController();

// Logika Hapus Item
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $controller->removeFromCart($_GET['id']);
    header("Location: cart.php?msg=deleted");
    exit;
}

// Ambil data keranjang
 $cart_items = $controller->getCartItems($_SESSION['user_id']);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Keranjang - Harta Karun</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root { --gold: #D4AF37; --black: #121212; --dark-grey: #1E1E1E; }
        body { font-family: 'Poppins', sans-serif; margin: 0; background: #f5f5f5; }

        /* Navbar Mini */
        nav { background: var(--black); padding: 15px 40px; display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid var(--gold); }
        nav a { color: var(--gold); text-decoration: none; font-weight: bold; font-size: 20px; display: flex; align-items: center; gap: 10px; }
        .btn-back { color: #aaa; text-decoration: none; font-size: 14px; display: flex; align-items: center; gap: 5px; }
        .btn-back:hover { color: var(--gold); }

        .container { max-width: 1000px; margin: 40px auto; background: white; border-radius: 15px; box-shadow: 0 5px 20px rgba(0,0,0,0.1); overflow: hidden; border: 1px solid #eee; }

        /* Header Tabel */
        .cart-header { background: var(--black); color: white; padding: 20px 30px; display: flex; justify-content: space-between; align-items: center; }
        .cart-header h2 { margin: 0; color: var(--gold); font-size: 24px; }

        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; padding: 20px; background: #f9f9f9; color: #555; font-size: 14px; border-bottom: 1px solid #eee; }
        td { padding: 20px; border-bottom: 1px solid #eee; vertical-align: top; }
        
        .product-info { display: flex; gap: 15px; align-items: center; }
        .product-img { width: 80px; height: 80px; background: #eee; border-radius: 8px; display: flex; align-items: center; justify-content: center; color: #aaa; }
        .product-name { font-weight: 600; font-size: 16px; color: #333; }
        .product-price { color: #888; font-size: 14px; margin-top: 5px; }

        .btn-hapus { color: #ff6b6b; text-decoration: none; font-size: 13px; background: #fff0f0; padding: 5px 10px; border-radius: 4px; }
        .btn-hapus:hover { background: #ffdddd; }

        /* Total & Checkout */
        .cart-footer { padding: 30px; background: #fff; display: flex; justify-content: space-between; align-items: center; border-top: 2px solid var(--gold); }
        .total-section h3 { margin: 0; font-size: 14px; color: #888; }
        .total-price { color: var(--gold); font-size: 28px; font-weight: 700; }
        
        .btn-checkout { background: var(--black); color: var(--gold); padding: 15px 40px; border-radius: 8px; text-decoration: none; font-weight: 600; transition: 0.3s; border: 1px solid var(--black); }
        .btn-checkout:hover { background: var(--gold); color: var(--black); box-shadow: 0 0 15px rgba(212, 175, 55, 0.4); }

        .empty-state { text-align: center; padding: 60px; color: #888; }
    </style>
</head>
<body>
    <nav>
        <a href="index.php"><i class="fas fa-gem"></i> Harta Karun</a>
        <a href="index.php" class="btn-back"><i class="fas fa-arrow-left"></i> Lanjut Belanja</a>
    </nav>

    <div class="container">
        <div class="cart-header">
            <h2><i class="fas fa-shopping-bag"></i> Keranjang Anda</h2>
            <span style="color:#aaa;"><?php echo mysqli_num_rows($cart_items); ?> Barang</span>
        </div>

        <?php if (mysqli_num_rows($cart_items) > 0) : ?>
            <table>
                <thead>
                    <tr>
                        <th>PRODUK</th>
                        <th style="width:150px;">HARGA</th>
                        <th style="width:80px;">QTY</th>
                        <th style="width:150px;">SUBTOTAL</th>
                        <th style="width:80px;"></th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $total_belanja = 0;
                    while ($item = mysqli_fetch_assoc($cart_items)) :
                        $subtotal = $item['price'] * $item['quantity'];
                        $total_belanja += $subtotal;
                    ?>
                        <tr>
                            <td>
                                <div class="product-info">
                                    <div class="product-img"><i class="fas fa-box"></i></div>
                                    <div>
                                        <div class="product-name"><?php echo htmlspecialchars($item['name']); ?></div>
                                        <div class="product-price">Barang Bekas Berkualitas</div>
                                    </div>
                                </div>
                            </td>
                            <td>Rp <?php echo number_format($item['price'], 0, ',', '.'); ?></td>
                            <td><?php echo $item['quantity']; ?></td>
                            <td style="font-weight:600; color:var(--black);">Rp <?php echo number_format($subtotal, 0, ',', '.'); ?></td>
                            <td>
                                <a href="cart.php?action=delete&id=<?php echo $item['cart_id']; ?>" class="btn-hapus" onclick="return confirm('Hapus item ini?')"><i class="fas fa-trash"></i></a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>

            <div class="cart-footer">
                <div class="total-section">
                    <h3>Total Pembayaran</h3>
                    <div class="total-price">Rp <?php echo number_format($total_belanja, 0, ',', '.'); ?></div>
                </div>
                <a href="checkout.php" class="btn-checkout">Checkout Sekarang <i class="fas fa-arrow-right"></i></a>
            </div>

        <?php else : ?>
            <div class="empty-state">
                <i class="fas fa-shopping-cart" style="font-size: 50px; color: #ddd; margin-bottom: 15px;"></i>
                <h3>Keranjang Masih Kosong</h3>
                <p>Yuk mulai cari harta karunmu!</p>
                <a href="index.php" style="color: var(--gold); text-decoration: none; font-weight: bold;">Kembali Berbelanja</a>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>