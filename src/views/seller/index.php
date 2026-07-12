<?php
// Lokasi: src/views/seller/index.php

// 1. Panggil koneksi database terlebih dahulu
require_once __DIR__ . '/../../config/database.php';

// 2. Cek login dan role
if (!isset($_SESSION['login']) || $_SESSION['role'] != 'seller') {
    if (isset($_SESSION['login'])) {
        header("Location: ../buyer/index.php");
    } else {
        header("Location: ../public/login.php");
    }
    exit;
}

global $koneksi;
 $user_id = $_SESSION['user_id'];

// ========================
// AMBIL DATA STATISTIK
// ========================

// 1. Total Produk
$query_total = "SELECT COUNT(*) as total FROM products WHERE seller_id='$user_id'";
$res_total = mysqli_query($koneksi, $query_total);
 $total_produk = 0;
if ($res_total) {
    $total_produk = mysqli_fetch_assoc($res_total)['total'];
} else {
    // Debug jika query salah
    die("Error Query Total Produk: " . mysqli_error($koneksi));
}

// 2. Produk Terjual
$query_terjual = "SELECT COUNT(*) as total FROM products WHERE seller_id='$user_id' AND status='sold'";
$res_terjual = mysqli_query($koneksi, $query_terjual);
 $terjual = 0;
if ($res_terjual) {
    $terjual = mysqli_fetch_assoc($res_terjual)['total'];
} else {
    die("Error Query Terjual: " . mysqli_error($koneksi));
}

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Dashboard Seller - Harta Karun</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root { --gold: #D4AF37; --black: #121212; --dark-grey: #1E1E1E; }
        body { font-family: 'Poppins', sans-serif; margin: 0; background: #f4f4f4; display: flex; height: 100vh; }

        /* Sidebar */
        .sidebar { width: 250px; background: var(--black); color: white; display: flex; flex-direction: column; padding-top: 20px; border-right: 2px solid var(--gold); }
        .sidebar-header { padding: 0 20px 20px; text-align: center; border-bottom: 1px solid #333; }
        .sidebar-header h2 { color: var(--gold); margin: 0; font-size: 22px; }
        
        .nav-menu { list-style: none; padding: 0; margin: 0; }
        .nav-menu li a { display: block; padding: 15px 25px; color: #aaa; text-decoration: none; transition: 0.3s; border-left: 4px solid transparent; }
        .nav-menu li a:hover, .nav-menu li a.active { background: var(--dark-grey); color: var(--gold); border-left-color: var(--gold); }
        .nav-menu li a i { margin-right: 10px; }

        /* Main Content */
        .main { flex: 1; padding: 30px; overflow-y: auto; }
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }
        h1 { margin: 0; font-size: 28px; color: #333; }
        .user-info { color: #666; }
        .user-info b { color: var(--gold); }

        /* Cards */
        .stat-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: white; padding: 25px; border-radius: 10px; box-shadow: 0 2px 5px rgba(0,0,0,0.05); display: flex; align-items: center; gap: 20px; }
        .stat-icon { width: 50px; height: 50px; background: var(--black); color: var(--gold); border-radius: 8px; display: flex; align-items: center; justify-content: center; font-size: 20px; }
        .stat-info h3 { margin: 0; font-size: 14px; color: #888; }
        .stat-info p { margin: 5px 0 0; font-size: 24px; font-weight: bold; color: #333; }

        /* Table */
        .card-box { background: white; border-radius: 10px; padding: 25px; box-shadow: 0 2px 5px rgba(0,0,0,0.05); }
        .card-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
        .btn-add { background: var(--gold); color: black; padding: 10px 20px; border-radius: 5px; text-decoration: none; font-weight: bold; font-size: 14px; }
        .btn-add:hover { box-shadow: 0 0 10px rgba(212, 175, 55, 0.5); }
        
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #eee; font-size: 14px; }
        th { color: #888; font-weight: 600; }
        .badge-available { background: #d4edda; color: #155724; padding: 3px 8px; border-radius: 4px; font-size: 12px; }
        .badge-sold { background: #eee; color: #666; padding: 3px 8px; border-radius: 4px; font-size: 12px; }
        .btn-delete { color: red; text-decoration: none; font-size: 12px; }
    </style>
</head>
<body>

    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-header">
            <h2><i class="fas fa-gem"></i> Seller</h2>
            <small style="color:#666;">Harta Karun</small>
        </div>
        <ul class="nav-menu">
            <li><a href="index.php" class="active"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
            <li><a href="products.php"><i class="fas fa-box"></i> Produk Saya</a></li>
            <li><a href="orders.php"><i class="fas fa-shopping-bag"></i> Pesanan Masuk</a></li>
            <li style="margin-top:auto; border-top:1px solid #333;"><a href="../public/logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
        </ul>
    </div>

    <!-- Main Content -->
    <div class="main">
        <div class="header">
            <h1>Dashboard</h1>
            <div class="user-info">Selamat datang, <b><?php echo $_SESSION['name']; ?></b></div>
        </div>

        <!-- Statistik -->
        <div class="stat-grid">
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-box"></i></div>
                <div class="stat-info">
                    <h3>Total Produk</h3>
                    <p><?php echo $total_produk; ?></p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
                <div class="stat-info">
                    <h3>Produk Terjual</h3>
                    <p><?php echo $terjual; ?></p>
                </div>
            </div>
        </div>

        <!-- Aktivitas Terbaru -->
        <div class="card-box">
            <div class="card-header">
                <h3>Produk Terbaru Anda</h3>
                <a href="products.php" style="color:var(--gold); text-decoration:none; font-size:14px;">Lihat Semua</a>
            </div>
            <p style="color:#888; text-align:center; padding:20px;">Kelola produk Anda di menu "Produk Saya".</p>
        </div>
    </div>

</body>
</html>