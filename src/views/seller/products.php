<?php
// Lokasi: src/views/seller/products.php
session_start();
if (!isset($_SESSION['login']) || $_SESSION['role'] != 'seller') { header("Location: ../public/login.php"); exit; }

require_once __DIR__ . '/../../controllers/SellerController.php';
 $controller = new SellerController();
 $user_id = $_SESSION['user_id'];

// Hapus Produk
if (isset($_GET['delete'])) {
    $controller->deleteProduct($_GET['delete']);
    header("Location: products.php?msg=deleted");
    exit;
}

 $products = $controller->getMyProducts($user_id);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Produk Saya - Harta Karun</title>
    <!-- CSS Sama seperti Dashboard Seller -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        /* Copy CSS dari index.php seller untuk konsistensi sidebar */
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
        .card-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; border-bottom:1px solid #eee; padding-bottom:15px; }
        .btn-add { background: var(--gold); color: black; padding: 10px 20px; border-radius: 5px; text-decoration: none; font-weight: bold; font-size: 14px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #eee; font-size: 14px; }
        th { color: #888; font-weight: 600; }
        .btn-delete { color: red; text-decoration: none; font-size: 12px; background: #fff0f0; padding: 3px 8px; border-radius: 3px; }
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
            <li><a href="products.php" class="active"><i class="fas fa-box"></i> Produk Saya</a></li>
            <li><a href="orders.php"><i class="fas fa-shopping-bag"></i> Pesanan Masuk</a></li>
            <li style="margin-top:auto; border-top:1px solid #333;"><a href="../public/logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
        </ul>
    </div>

    <div class="main">
        <div class="card-box">
            <div class="card-header">
                <h2>Daftar Produk Anda</h2>
                <a href="add_product.php" class="btn-add"><i class="fas fa-plus"></i> Tambah Produk</a>
            </div>

            <table>
                <thead>
                    <tr>
                        <th>Nama Produk</th>
                        <th>Kategori</th>
                        <th>Harga</th>
                        <th>Kondisi</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($p = mysqli_fetch_assoc($products)) : ?>
                        <tr>
                            <td><b><?php echo htmlspecialchars($p['name']); ?></b></td>
                            <td><?php echo htmlspecialchars($p['category_name'] ?? 'N/A'); ?></td>
                            <td>Rp <?php echo number_format($p['price'], 0, ',', '.'); ?></td>
                            <td><?php echo $p['condition_status']; ?></td>
                            <td>
                                <span class="badge-<?php echo $p['status']; ?>">
                                    <?php echo ucfirst($p['status']); ?>
                                </span>
                            </td>
                            <td>
                                <a href="products.php?delete=<?php echo $p['id']; ?>" class="btn-delete" onclick="return confirm('Hapus?')"><i class="fas fa-trash"></i> Hapus</a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

</body>
</html>