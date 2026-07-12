<?php
// Lokasi: src/views/admin/index.php
require_once __DIR__ . '/../../config/database.php';

if (!isset($_SESSION['login']) || $_SESSION['role'] != 'admin') {
    header("Location: ../public/login.php");
    exit;
}

global $koneksi;
// Statistik
 $total_user = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as total FROM users"))['total'];
 $total_produk = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as total FROM products"))['total'];
 $pending_pay = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as total FROM payments WHERE status='pending'"))['total'];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard - Harta Karun</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root { --accent: #dc3545; --black: #121212; }
        body { font-family: 'Poppins', sans-serif; margin: 0; background: #f4f4f4; display: flex; height: 100vh; }
        
        /* Sidebar Admin (Merah) */
        .sidebar { width: 250px; background: var(--black); color: white; display: flex; flex-direction: column; border-right: 2px solid var(--accent); }
        .sidebar-header { padding: 20px; text-align: center; border-bottom: 1px solid #333; }
        .sidebar-header h2 { color: var(--accent); margin: 0; }
        
        .nav-menu { list-style: none; padding: 0; margin: 0; }
        .nav-menu li a { display: block; padding: 15px 25px; color: #aaa; text-decoration: none; border-left: 4px solid transparent; }
        .nav-menu li a:hover, .nav-menu li a.active { background: #222; color: #fff; border-left-color: var(--accent); }
        .nav-menu li a i { margin-right: 10px; }

        .main { flex: 1; padding: 30px; overflow-y: auto; }
        .stat-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: white; padding: 25px; border-radius: 10px; box-shadow: 0 2px 5px rgba(0,0,0,0.05); display: flex; align-items: center; gap: 20px; }
        .stat-icon { width: 60px; height: 60px; background: var(--black); color: var(--accent); border-radius: 8px; display: flex; align-items: center; justify-content: center; font-size: 24px; }
        .stat-info h3 { margin: 0; font-size: 14px; color: #888; }
        .stat-info p { margin: 5px 0 0; font-size: 28px; font-weight: bold; }

        .alert-badge { background: var(--accent); color: white; padding: 2px 8px; border-radius: 10px; font-size: 12px; margin-left: auto; }
    </style>
</head>
<body>

    <div class="sidebar">
        <div class="sidebar-header">
            <h2><i class="fas fa-user-shield"></i> Admin</h2>
        </div>
        <ul class="nav-menu">
            <li><a href="index.php" class="active"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
            <li><a href="users.php"><i class="fas fa-users"></i> Kelola User</a></li>
            <li><a href="categories.php"><i class="fas fa-list"></i> Kategori</a></li>
            <li>
                <a href="payments.php">
                    <i class="fas fa-credit-card"></i> Verifikasi Pembayaran
                    <?php if($pending_pay > 0) echo "<span class='alert-badge'>$pending_pay</span>"; ?>
                </a>
            </li>
            <li style="margin-top:auto; border-top:1px solid #333;"><a href="../public/logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
        </ul>
    </div>

    <div class="main">
        <h1>Dashboard Admin</h1>
        <p>Selamat datang, <b><?php echo $_SESSION['name']; ?></b></p>

        <div class="stat-grid">
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-users"></i></div>
                <div class="stat-info"><h3>Total User</h3><p><?php echo $total_user; ?></p></div>
            </div>
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-box"></i></div>
                <div class="stat-info"><h3>Total Produk</h3><p><?php echo $total_produk; ?></p></div>
            </div>
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-clock"></i></div>
                <div class="stat-info"><h3>Pending Payment</h3><p><?php echo $pending_pay; ?></p></div>
            </div>
        </div>
    </div>
</body>
</html>