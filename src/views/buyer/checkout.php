<?php
// Lokasi: src/views/buyer/checkout.php
session_start();

if (!isset($_SESSION['login'])) {
    header("Location: ../public/login.php");
    exit;
}

require_once __DIR__ . '/../../config/database.php';
global $koneksi;

 $user_id = $_SESSION['user_id'];

// Ambil item keranjang
 $query_cart = "SELECT cart.*, products.name, products.price FROM cart JOIN products ON cart.product_id = products.id WHERE cart.user_id = '$user_id'";
 $result_cart = mysqli_query($koneksi, $query_cart);

if (mysqli_num_rows($result_cart) == 0) {
    header("Location: cart.php");
    exit;
}

// Proses Checkout
if (isset($_POST['checkout'])) {
    $address = mysqli_real_escape_string($koneksi, $_POST['address']);
    $total_price = $_POST['total_price'];

    // 1. Insert ke tabel Orders
    $query_order = "INSERT INTO orders (user_id, total_price, shipping_address, status) VALUES ('$user_id', '$total_price', '$address', 'pending')";
    if (mysqli_query($koneksi, $query_order)) {
        $order_id = mysqli_insert_id($koneksi);

        // 2. Pindahkan item dari cart ke order_items
        while ($item = mysqli_fetch_assoc($result_cart)) {
            $p_id = $item['product_id'];
            $qty = $item['quantity'];
            $price = $item['price'];
            mysqli_query($koneksi, "INSERT INTO order_items (order_id, product_id, quantity, price) VALUES ('$order_id', '$p_id', '$qty', '$price')");
            
            // Update status produk jadi 'sold' (terjual)
            mysqli_query($koneksi, "UPDATE products SET status='sold' WHERE id='$p_id'");
        }

        // 3. Kosongkan keranjang
        mysqli_query($koneksi, "DELETE FROM cart WHERE user_id='$user_id'");

        // Redirect ke halaman sukses
        header("Location: order_success.php?id=$order_id");
        exit;
    } else {
        $error = "Gagal memproses pesanan: " . mysqli_error($koneksi);
    }
}

// Hitung total
 $total = 0;
while ($row = mysqli_fetch_assoc($result_cart)) { $total += $row['price'] * $row['quantity']; }
// Reset pointer array
mysqli_data_seek($result_cart, 0);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Checkout - Harta Karun</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
    <style>
        :root { --gold: #D4AF37; --black: #121212; }
        body { font-family: 'Poppins', sans-serif; margin: 0; background: #f5f5f5; }
        nav { background: var(--black); padding: 15px 40px; border-bottom: 2px solid var(--gold); }
        nav a { color: var(--gold); text-decoration: none; font-weight: bold; font-size: 20px; }
        
        .container { max-width: 800px; margin: 40px auto; display: grid; grid-template-columns: 1fr 350px; gap: 30px; }
        
        .card { background: white; border-radius: 10px; padding: 25px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        h3 { margin-top: 0; border-bottom: 2px solid #eee; padding-bottom: 10px; color: #333; }
        
        .form-group { margin-bottom: 20px; }
        label { display: block; margin-bottom: 8px; font-weight: 600; color: #555; }
        textarea { width: 100%; padding: 10px; border-radius: 8px; border: 1px solid #ddd; height: 100px; resize: none; }
        
        .summary-item { display: flex; justify-content: space-between; margin-bottom: 10px; font-size: 14px; color: #555; }
        .total-row { display: flex; justify-content: space-between; font-weight: 700; font-size: 18px; margin-top: 15px; padding-top: 15px; border-top: 1px solid #eee; }
        .total-price { color: var(--gold); }

        .btn-pay { width: 100%; padding: 15px; background: var(--black); color: var(--gold); border: none; border-radius: 8px; font-size: 16px; font-weight: bold; cursor: pointer; margin-top: 20px; }
        .btn-pay:hover { background: var(--gold); color: black; }

        .product-list { max-height: 200px; overflow-y: auto; border: 1px solid #eee; padding: 10px; border-radius: 8px; margin-bottom: 15px; }
        .mini-item { display: flex; justify-content: space-between; font-size: 13px; margin-bottom: 5px; }
    </style>
</head>
<body>
    <nav>
        <a href="#"><i class="fas fa-gem"></i> Checkout</a>
    </nav>

    <div class="container">
        <!-- Form Alamat -->
        <div class="card">
            <h3><i class="fas fa-map-marker-alt"></i> Alamat Pengiriman</h3>
            <?php if(isset($error)) echo "<p style='color:red;'>$error</p>"; ?>
            <form method="POST">
                <div class="form-group">
                    <label>Nama Penerima</label>
                    <input type="text" value="<?php echo $_SESSION['name']; ?>" disabled style="width:100%; padding:10px; border:1px solid #ddd; border-radius:8px; background:#f9f9f9;">
                </div>
                <div class="form-group">
                    <label>Alamat Lengkap</label>
                    <textarea name="address" placeholder="Masukkan alamat lengkap rumah/kantor..." required></textarea>
                </div>
                <button type="submit" name="checkout" class="btn-pay">BAYAR SEKARANG</button>
            </form>
        </div>

        <!-- Ringkasan Belanja -->
        <div class="card" style="background: #222; color: white; border: 1px solid #333;">
            <h3 style="color: var(--gold); border-bottom: 1px solid #444;">Ringkasan Pesanan</h3>
            
            <div class="product-list">
                <?php while($p = mysqli_fetch_assoc($result_cart)) : ?>
                    <div class="mini-item">
                        <span style="color:#ddd;"><?php echo $p['name']; ?> x<?php echo $p['quantity']; ?></span>
                        <span style="color:#aaa;">Rp <?php echo number_format($p['price'] * $p['quantity'], 0, ',', '.'); ?></span>
                    </div>
                <?php endwhile; ?>
            </div>

            <div class="total-row" style="border-color: #444;">
                <span style="color:#fff;">Total</span>
                <span class="total-price">Rp <?php echo number_format($total, 0, ',', '.'); ?></span>
            </div>
            <input type="hidden" name="total_price" value="<?php echo $total; ?>">
        </div>
    </div>
</body>
</html>