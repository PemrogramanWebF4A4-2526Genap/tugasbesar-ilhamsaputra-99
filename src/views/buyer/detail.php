<?php
// Lokasi: src/views/buyer/detail.php
session_start();
if (!isset($_SESSION['login'])) { header("Location: ../public/login.php"); exit; }

require_once __DIR__ . '/../../config/database.php';

global $koneksi; // PENTING: Agar variabel $koneksi dikenali

 $product = null;
if (isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $query = "SELECT p.*, c.name as category_name, u.name as seller_name FROM products p 
              LEFT JOIN categories c ON p.category_id = c.id 
              LEFT JOIN users u ON p.user_id = u.id
              WHERE p.id = '$id'";
    $result = mysqli_query($koneksi, $query);
    $product = mysqli_fetch_assoc($result);
}

if (isset($_POST['add_to_cart']) && $product) {
    $user_id = $_SESSION['user_id'];
    $prod_id = $product['id'];
    $cek = mysqli_query($koneksi, "SELECT * FROM cart WHERE user_id='$user_id' AND product_id='$prod_id'");
    if (mysqli_num_rows($cek) > 0) {
        mysqli_query($koneksi, "UPDATE cart SET quantity = quantity + 1 WHERE user_id='$user_id' AND product_id='$prod_id'");
    } else {
        mysqli_query($koneksi, "INSERT INTO cart (user_id, product_id, quantity) VALUES ('$user_id', '$prod_id', 1)");
    }
    header("Location: cart.php?msg=added");
    exit;
}

if (!$product) { die("Produk tidak ditemukan."); }

 $gambar = isset($product['image']) ? $product['image'] : 'default.jpg';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Detail Produk</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root { --gold: #D4AF37; --black: #121212; }
        body { font-family: 'Poppins', sans-serif; margin: 0; background: #f4f4f4; }
        nav { background: var(--black); padding: 15px 40px; display: flex; justify-content: space-between; align-items: center; }
        nav a { color: var(--gold); text-decoration: none; font-weight: bold; font-size: 20px; }
        .container { max-width: 900px; margin: 40px auto; background: white; border-radius: 15px; box-shadow: 0 5px 20px rgba(0,0,0,0.1); display: flex; overflow: hidden; }
        .img-section { flex: 1; background: #222; min-height: 400px; display: flex; align-items: center; justify-content: center; }
        .img-section img { width: 100%; height: 100%; object-fit: cover; }
        .img-section i { font-size: 80px; color: #444; }
        .info-section { flex: 1; padding: 40px; }
        .badge { background: var(--gold); color: black; padding: 5px 15px; border-radius: 20px; font-size: 12px; font-weight: bold; display: inline-block; margin-bottom: 15px; }
        h1 { margin: 0 0 10px; font-size: 28px; color: #333; }
        .price-tag { font-size: 32px; color: var(--gold); font-weight: 700; margin: 20px 0; }
        .meta-info { display: flex; gap: 20px; color: #666; font-size: 14px; margin-bottom: 20px; border-bottom: 1px solid #eee; padding-bottom: 20px; }
        .desc { line-height: 1.6; color: #555; margin-bottom: 30px; }
        .btn-cart { width: 100%; padding: 15px; background: var(--black); color: var(--gold); border: none; border-radius: 8px; cursor: pointer; font-size: 16px; font-weight: bold; }
        .btn-cart:hover { background: var(--gold); color: black; }
    </style>
</head>
<body>
    <nav>
        <a href="index.php"><i class="fas fa-gem"></i> Harta Karun</a>
        <span style="color:#aaa; font-size:14px;">Dashboard Pembeli</span>
    </nav>

    <div class="container">
        <div class="img-section">
            <?php if ($gambar != 'default.jpg') : ?>
                <img src="../../uploads/products/<?php echo $gambar; ?>">
            <?php else : ?>
                <i class="fas fa-box-open"></i>
            <?php endif; ?>
        </div>
        <div class="info-section">
            <div class="badge"><?php echo htmlspecialchars($product['condition_status']); ?></div>
            <h1><?php echo htmlspecialchars($product['name']); ?></h1>
            
            <div class="meta-info">
                <span><i class="fas fa-tag"></i> Kategori: <?php echo htmlspecialchars($product['category_name'] ?? 'N/A'); ?></span>
                <span><i class="fas fa-user"></i> Penjual: <?php echo htmlspecialchars($product['seller_name'] ?? 'User'); ?></span>
            </div>

            <div class="price-tag">Rp <?php echo number_format($product['price'], 0, ',', '.'); ?></div>
            
            <p class="desc"><?php echo htmlspecialchars($product['description']); ?></p>

            <form method="POST">
                <button type="submit" name="add_to_cart" class="btn-cart">
                    <i class="fas fa-shopping-cart"></i> Masukkan Keranjang
                </button>
            </form>
        </div>
    </div>
</body>
</html>