<?php
// Lokasi: src/views/admin/categories.php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../controllers/AdminController.php';

if (!isset($_SESSION['login']) || $_SESSION['role'] != 'admin') {
    header("Location: ../public/login.php");
    exit;
}

 $admin = new AdminController();

// Tambah Kategori
if (isset($_POST['add_category'])) {
    $name = $_POST['category_name'];
    $admin->addCategory($name);
    header("Location: categories.php?msg=added");
    exit;
}

// Hapus Kategori
if (isset($_GET['delete'])) {
    $admin->deleteCategory($_GET['delete']);
    header("Location: categories.php?msg=deleted");
    exit;
}

// Ambil data kategori (Sudah urut A-Z dari Controller)
 $cats = $admin->getAllCategories();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kelola Kategori</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root { --accent: #dc3545; --black: #121212; }
        body { font-family: 'Poppins', sans-serif; margin: 0; background: #f4f4f4; display: flex; height: 100vh; }
        
        /* Sidebar */
        .sidebar { width: 250px; background: var(--black); color: white; display: flex; flex-direction: column; border-right: 2px solid var(--accent); }
        .sidebar-header { padding: 20px; text-align: center; border-bottom: 1px solid #333; }
        .sidebar-header h2 { color: var(--accent); margin: 0; font-size: 20px; }
        .nav-menu { list-style: none; padding: 0; margin: 0; }
        .nav-menu li a { display: block; padding: 15px 25px; color: #aaa; text-decoration: none; }
        .nav-menu li a:hover, .nav-menu li a.active { background: #222; color: #fff; }
        
        /* Main */
        .main { flex: 1; padding: 30px; overflow-y: auto; }
        .card { background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 5px rgba(0,0,0,0.05); margin-bottom: 20px; }
        
        /* Form */
        .form-row { display: flex; gap: 10px; margin-bottom: 20px; }
        input[type="text"] { flex: 1; padding: 10px; border: 1px solid #ddd; border-radius: 5px; }
        button { padding: 10px 20px; background: var(--accent); color: white; border: none; border-radius: 5px; cursor: pointer; font-weight: bold; }
        
        /* Table */
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #eee; }
        th { background: #f8f9fa; color: #555; }
        .btn-del { color: red; text-decoration: none; font-size: 12px; background: #fff0f0; padding: 5px 10px; border-radius: 3px; }

        /* Alert */
        .alert { padding: 10px; margin-bottom: 15px; border-radius: 5px; font-size: 14px; }
        .alert-success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
    </style>
</head>
<body>
    <div class="sidebar">
        <div class="sidebar-header"><h2><i class="fas fa-user-shield"></i> Admin</h2></div>
        <ul class="nav-menu">
            <li><a href="index.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
            <li><a href="users.php"><i class="fas fa-users"></i> Kelola User</a></li>
            <li><a href="categories.php" class="active"><i class="fas fa-list"></i> Kategori</a></li>
            <li><a href="payments.php"><i class="fas fa-credit-card"></i> Pembayaran</a></li>
            <li style="margin-top:auto; border-top:1px solid #333;"><a href="../public/logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
        </ul>
    </div>

    <div class="main">
        <h1>Kelola Kategori Produk</h1>

        <!-- Notifikasi -->
        <?php if(isset($_GET['msg'])) : ?>
            <div class="alert alert-success">
                <?php 
                    if($_GET['msg'] == 'added') echo "Kategori berhasil ditambahkan!";
                    if($_GET['msg'] == 'deleted') echo "Kategori berhasil dihapus!";
                ?>
            </div>
        <?php endif; ?>

        <div class="card">
            <h3>Tambah Kategori Baru</h3>
            <form method="POST">
                <div class="form-row">
                    <input type="text" name="category_name" placeholder="Nama Kategori (cth: Sepatu)" required>
                    <button type="submit" name="add_category">Tambah</button>
                </div>
            </form>
        </div>

        <div class="card">
            <h3>Daftar Kategori</h3>
            <table>
                <thead>
                    <tr>
                        <th style="width: 50px;">No</th> <!-- Kolom Nomor -->
                        <th>Nama Kategori</th>
                        <th style="width: 100px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $no = 1; // Inisialisasi Nomor
                    while($c = mysqli_fetch_assoc($cats)) : 
                    ?>
                    <tr>
                        <td><?php echo $no++; ?></td> <!-- Menampilkan Nomor -->
                        <td><?php echo htmlspecialchars($c['name']); ?></td>
                        <td>
                            <a href="categories.php?delete=<?php echo $c['id']; ?>" class="btn-del" onclick="return confirm('Hapus kategori ini?')">
                                <i class="fas fa-trash"></i> Hapus
                            </a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>