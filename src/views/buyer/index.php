<?php
// Lokasi: src/views/buyer/index.php
require_once __DIR__ . '/../../config/database.php';

// Proteksi
if (!isset($_SESSION['login'])) {
    header("Location: ../public/login.php");
    exit;
}

global $koneksi;

// 1. Ambil ID kategori dari URL (untuk filter)
 $category_filter = isset($_GET['category']) ? intval($_GET['category']) : 0;

// 2. Bangun Query Produk
if ($category_filter > 0) {
    // Query Filter
    $query = "SELECT p.*, c.name as category_name 
              FROM products p 
              JOIN categories c ON p.category_id = c.id 
              WHERE p.status = 'available' AND p.category_id = '$category_filter' 
              ORDER BY p.id DESC";
} else {
    // Query Semua
    $query = "SELECT p.*, c.name as category_name 
              FROM products p 
              LEFT JOIN categories c ON p.category_id = c.id 
              WHERE p.status = 'available' 
              ORDER BY p.id DESC";
}

 $result_produk = mysqli_query($koneksi, $query);

// 3. Ambil data kategori untuk tombol
 $categories = mysqli_query($koneksi, "SELECT * FROM categories ORDER BY name ASC");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Harta Karun - Marketplace</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        /* Reset & Variabel */
        :root { --gold: #D4AF37; --black: #121212; --dark-grey: #222; --light-bg: #F8F9FA; }
        * { box-sizing: border-box; }
        body { font-family: 'Poppins', sans-serif; margin: 0; background-color: var(--light-bg); color: #333; }

        /* NAVBAR (Simetris) */
        nav { 
            background-color: var(--black); 
            padding: 15px 5%; 
            display: flex; 
            justify-content: space-between; 
            align-items: center; 
            border-bottom: 2px solid var(--gold);
            position: sticky; top: 0; z-index: 100;
        }
        .logo { color: var(--gold); font-size: 24px; font-weight: 700; text-decoration: none; display: flex; align-items: center; gap: 10px; }
        
        .search-box { flex: 1; max-width: 500px; margin: 0 30px; position: relative; }
        .search-box input { width: 100%; padding: 12px 20px; border-radius: 30px; border: none; background: var(--dark-grey); color: white; outline: none; }
        .search-box input::placeholder { color: #777; }
        .search-box i { position: absolute; right: 20px; top: 11px; color: var(--gold); }

        .nav-profile { display: flex; align-items: center; gap: 20px; color: white; }
        .nav-profile a { color: #ddd; text-decoration: none; transition: 0.3s; font-size: 14px; }
        .nav-profile a:hover { color: var(--gold); }
        .btn-logout { background: transparent; border: 1px solid var(--gold); color: var(--gold); padding: 8px 20px; border-radius: 20px; text-decoration: none; font-weight: 500; }
        .btn-logout:hover { background: var(--gold); color: var(--black); }

        /* HERO */
        .hero { background: linear-gradient(rgba(0,0,0,0.85), rgba(0,0,0,0.85)), url('https://source.unsplash.com/1600x900/?gold,vintage'); background-size: cover; color: white; text-align: center; padding: 50px 20px; }
        .hero h1 { font-size: 36px; margin: 0; color: var(--gold); }
        .hero p { margin-top: 10px; color: #ddd; }

        /* CONTAINER */
        .container { padding: 40px 5%; max-width: 1400px; margin: auto; }

        /* CATEGORY BUTTONS */
        .section-title { margin-bottom: 20px; border-bottom: 1px solid #eee; padding-bottom: 10px; }
        .section-title h3 { margin: 0; font-size: 20px; color: var(--black); }
        
        .category-grid { 
            display: flex; 
            gap: 12px; 
            margin-bottom: 40px; 
            overflow-x: auto; /* Scrollable di HP */
            padding-bottom: 10px; 
        }
        
        .category-item { 
            background: white; padding: 12px 25px; border-radius: 50px; 
            box-shadow: 0 2px 5px rgba(0,0,0,0.05); text-align: center; 
            cursor: pointer; transition: 0.3s; border: 1px solid #ddd; 
            white-space: nowrap; text-decoration: none; color: #444;
            font-size: 14px;
            display: flex; align-items: center; gap: 8px;
        }
        .category-item:hover { border-color: var(--gold); color: var(--gold); }
        .category-item.active { background: var(--black); color: var(--gold); border-color: var(--black); }

        /* PRODUCT GRID (Simetris) */
        .product-grid { 
            display: grid; 
            /* Grid 4 kolom untuk desktop, simetris */
            grid-template-columns: repeat(4, 1fr); 
            gap: 25px; 
        }
        
        /* Responsive Grid untuk Tablet & HP */
        @media (max-width: 1000px) { .product-grid { grid-template-columns: repeat(3, 1fr); } }
        @media (max-width: 700px) { .product-grid { grid-template-columns: repeat(2, 1fr); } }

        .card { background: white; border-radius: 12px; overflow: hidden; box-shadow: 0 2px 8px rgba(0,0,0,0.05); transition: 0.3s; display: flex; flex-direction: column; }
        .card:hover { transform: translateY(-5px); box-shadow: 0 5px 15px rgba(0,0,0,0.1); }
        
        .card-img { height: 180px; background: #eee; display: flex; align-items: center; justify-content: center; overflow: hidden; }
        .card-img img { width: 100%; height: 100%; object-fit: cover; }
        
        .card-body { padding: 15px; display: flex; flex-direction: column; height: 100%; }
        .card-title { font-size: 15px; font-weight: 600; margin: 0 0 5px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .card-price { font-size: 16px; font-weight: 700; color: var(--gold); margin-bottom: 10px; }
        .card-meta { font-size: 12px; color: #888; margin-bottom: 15px; margin-top: auto; }
        .btn-detail { display: block; text-align: center; background: var(--black); color: var(--gold); padding: 10px; border-radius: 6px; text-decoration: none; font-weight: 600; font-size: 13px; }
        .btn-detail:hover { background: var(--gold); color: var(--black); }

        .empty-state { text-align: center; padding: 50px; color: #888; grid-column: 1 / -1; background: white; border-radius: 10px; }
        
        footer { background: var(--black); color: #666; padding: 30px; text-align: center; border-top: 2px solid var(--gold); margin-top: 50px; }
        footer .brand { color: var(--gold); font-size: 20px; font-weight: bold; }
    </style>
</head>
<body>

    <!-- Navbar -->
    <nav>
        <a href="index.php" class="logo"><i class="fas fa-gem"></i> Harta Karun</a>
        
        <div class="search-box">
            <input type="text" placeholder="Cari harta karun impianmu...">
            <i class="fas fa-search"></i>
        </div>

        <div class="nav-profile">
            <a href="notifications.php"><i class="fas fa-bell"></i></a>
            <a href="cart.php"><i class="fas fa-shopping-cart"></i></a>
            <span>Halo, <b><?php echo htmlspecialchars($_SESSION['name']); ?></b></span>
            <a href="../public/logout.php" class="btn-logout">Logout</a>
        </div>
    </nav>

    <!-- Hero -->
    <div class="hero">
        <h1>Temukan Harta Karunmu</h1>
        <p>Ribuan barang bekas berkualitas menanti tuan barunya.</p>
    </div>

    <div class="container">
        <!-- Kategori -->
        <div class="section-title">
            <h3>Kategori Pilihan</h3>
        </div>
        <div class="category-grid">
            <!-- Tombol Semua -->
            <a href="index.php" class="category-item <?php if($category_filter == 0) echo 'active'; ?>">
                <i class="fas fa-th-large"></i> Semua
            </a>

            <!-- Loop Kategori dari DB -->
            <?php if(mysqli_num_rows($categories) > 0) : ?>
                <?php while($cat = mysqli_fetch_assoc($categories)) : ?>
                    <a href="index.php?category=<?php echo $cat['id']; ?>" 
                       class="category-item <?php if($category_filter == $cat['id']) echo 'active'; ?>">
                        <?php echo htmlspecialchars($cat['name']); ?>
                    </a>
                <?php endwhile; ?>
            <?php else : ?>
                <!-- Jika belum ada kategori di DB -->
                <p style="color:red; font-size:13px;">Admin belum menambahkan kategori.</p>
            <?php endif; ?>
        </div>

        <!-- Produk -->
        <div class="section-title">
            <h3>Produk Tersedia</h3>
        </div>
        <div class="product-grid">
            <?php if ($result_produk && mysqli_num_rows($result_produk) > 0) : ?>
                <?php while ($p = mysqli_fetch_assoc($result_produk)) : ?>
                    <div class="card">
                       <div class="card-img">
    <?php if (!empty($p['image']) && $p['image'] != 'default.jpg') : ?>
        <!-- Alamat gambar dari folder buyer -->
        <img src="../../uploads/products/<?php echo $p['image']; ?>" style="width:100%; height:100%; object-fit:cover;">
    <?php else : ?>
        <i class="fas fa-box-open" style="font-size:40px; color:#ddd;"></i>
    <?php endif; ?>
</div>
                        </div>
                        <div class="card-body">
                            <h4 class="card-title"><?php echo htmlspecialchars($p['name']); ?></h4>
                            <div class="card-price">Rp <?php echo number_format($p['price'], 0, ',', '.'); ?></div>
                            <div class="card-meta">
                                <span><i class="fas fa-tag"></i> <?php echo htmlspecialchars($p['category_name'] ?? 'Lainnya'); ?></span>
                            </div>
                            <a href="detail.php?id=<?php echo $p['id']; ?>" class="btn-detail">Lihat Detail</a>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else : ?>
                <div class="empty-state">
                    <i class="fas fa-boxes" style="font-size: 40px; margin-bottom: 10px; color: #ddd;"></i>
                    <p>Belum ada produk di kategori ini.</p>
                    <small>Hubungi seller untuk menambah produk baru.</small>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <footer>
        <div class="brand"><i class="fas fa-gem"></i> Harta Karun</div>
        <p>&copy; 2024 Harta Karun Marketplace.</p>
    </footer>

</body>
</html>