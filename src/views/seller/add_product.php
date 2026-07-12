<?php
// Lokasi: src/views/seller/add_product.php
session_start();

// 1. KEAMANAN: Cek apakah sudah login dan role-nya Seller
if (!isset($_SESSION['login']) || $_SESSION['role'] != 'seller') {
    header("Location: ../public/login.php");
    exit;
}

// 2. PANGGIL KONEKSI & CONTROLLER
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../controllers/SellerController.php';

 $controller = new SellerController();
global $koneksi;
 $user_id = $_SESSION['user_id'];

// 3. AMBIL DATA KATEGORI (Untuk Dropdown)
 $cats = mysqli_query($koneksi, "SELECT * FROM categories ORDER BY name ASC");

 $error = '';
 $success = '';

// 4. LOGIKA SAAT TOMBOL "SIMPAN" DITEKAN
if (isset($_POST['submit'])) {
    // Ambil data text biasa
    $name = $_POST['name'];
    $cat_id = $_POST['category_id'];
    $price = $_POST['price'];
    $cond = $_POST['condition'];
    $desc = $_POST['description'];

    // Panggil fungsi addProduct di Controller
    // Kita kirim $_FILES (data file gambar)
    $result = $controller->addProduct($user_id, $name, $cat_id, $price, $cond, $desc, $_FILES);

    if ($result === "success") {
        $success = "Produk berhasil ditambahkan!";
    } else {
        $error = $result;
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Tambah Produk - Harta Karun</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root { --gold: #D4AF37; --black: #121212; }
        body { font-family: 'Poppins', sans-serif; margin: 0; background: #f4f4f4; display: flex; height: 100vh; }
        
        /* Sidebar CSS */
        .sidebar { width: 250px; background: var(--black); color: white; display: flex; flex-direction: column; padding-top: 20px; border-right: 2px solid var(--gold); }
        .sidebar-header { padding: 0 20px 20px; text-align: center; border-bottom: 1px solid #333; }
        .sidebar-header h2 { color: var(--gold); margin: 0; font-size: 22px; }
        .nav-menu { list-style: none; padding: 0; margin: 0; }
        .nav-menu li a { display: block; padding: 15px 25px; color: #aaa; text-decoration: none; border-left: 4px solid transparent; }
        .nav-menu li a:hover, .nav-menu li a.active { background: #1E1E1E; color: var(--gold); border-left-color: var(--gold); }
        
        /* Main Content */
        .main { flex: 1; padding: 30px; overflow-y: auto; display: flex; justify-content: center; align-items: flex-start; padding-top: 50px; background: #f0f2f5; }
        
        .form-box { background: white; padding: 40px; border-radius: 10px; width: 500px; box-shadow: 0 5px 15px rgba(0,0,0,0.1); }
        h2 { margin-top: 0; color: var(--black); border-bottom: 2px solid var(--gold); padding-bottom: 10px; display:inline-block; }
        
        .form-group { margin-bottom: 20px; }
        label { display: block; margin-bottom: 8px; font-weight: 600; color: #555; font-size: 14px; }
        
        input, select, textarea { 
            width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px; 
            box-sizing: border-box; font-family: 'Poppins', sans-serif; 
        }
        input:focus, select:focus, textarea:focus { border-color: var(--gold); outline: none; }
        
        /* Style khusus input file */
        input[type="file"] { 
            border: 2px dashed #ddd; padding: 15px; cursor: pointer; background: #fafafa;
        }
        input[type="file"]::file-selector-button {
            background: var(--black); color: var(--gold); border: none; padding: 8px 15px; border-radius: 5px; cursor: pointer; margin-right: 10px;
        }

        button { width: 100%; padding: 14px; background: var(--gold); color: black; border: none; border-radius: 8px; font-weight: bold; font-size: 16px; cursor: pointer; transition: 0.3s; }
        button:hover { background: #FDB931; box-shadow: 0 0 10px rgba(212, 175, 55, 0.5); }

        .msg { padding: 10px; margin-bottom: 20px; border-radius: 5px; text-align: center; }
        .error { background: #ffe6e6; color: red; }
        .success { background: #e6ffe6; color: green; }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-header">
            <h2><i class="fas fa-gem"></i> Seller</h2>
        </div>
        <ul class="nav-menu">
            <li><a href="index.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
            <li><a href="products.php" class="active"><i class="fas fa-box"></i> Produk Saya</a></li>
            <li><a href="orders.php"><i class="fas fa-shopping-bag"></i> Pesanan Masuk</a></li>
            <li style="margin-top:auto; border-top:1px solid #333;"><a href="../public/logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
        </ul>
    </div>

    <!-- Main Content -->
    <div class="main">
        <div class="form-box">
            <h2>Tambah Produk Baru</h2>
            
            <?php if($error) : ?> <div class="msg error"><?php echo $error; ?></div> <?php endif; ?>
            <?php if($success) : ?> <div class="msg success"><?php echo $success; ?></div> <?php endif; ?>

            <!-- PENTING: enctype="multipart/form-data" agar bisa kirim gambar -->
            <form method="POST" enctype="multipart/form-data">
                
                <div class="form-group">
                    <label>Nama Produk</label>
                    <input type="text" name="name" placeholder="Contoh: iPhone 11 Second" required>
                </div>

                <div class="form-group">
                    <label>Kategori</label>
                    <select name="category_id" required>
                        <option value="">-- Pilih Kategori --</option>
                        <?php while($c = mysqli_fetch_assoc($cats)) : ?>
                            <option value="<?php echo $c['id']; ?>"><?php echo $c['name']; ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Harga (Rp)</label>
                    <input type="number" name="price" placeholder="Contoh: 1500000" required>
                </div>

                <div class="form-group">
                    <label>Kondisi</label>
                    <select name="condition" required>
                        <option value="new">Baru</option>
                        <option value="used">Bekas</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Deskripsi Produk</label>
                    <textarea name="description" rows="4" placeholder="Jelaskan kondisi barang detail..." required></textarea>
                </div>

                <!-- INPUT UPLOAD GAMBAR -->
                <div class="form-group">
                    <label>Foto Produk (JPG/PNG)</label>
                    <input type="file" name="image" accept="image/*" required>
                </div>

                <button type="submit" name="submit">SIMPAN PRODUK</button>
            </form>
        </div>
    </div>
</body>
</html>