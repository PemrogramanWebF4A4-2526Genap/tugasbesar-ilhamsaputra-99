<?php
// Lokasi: src/views/admin/payments.php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../controllers/AdminController.php';

if (!isset($_SESSION['login']) || $_SESSION['role'] != 'admin') {
    header("Location: ../public/login.php");
    exit;
}

 $admin = new AdminController();

// Logika Verifikasi
if (isset($_GET['verify'])) {
    $admin->verifyPayment($_GET['verify']);
    header("Location: payments.php?msg=success");
    exit;
}

 $payments = $admin->getPendingPayments();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <title>Verifikasi Pembayaran</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root { --accent: #dc3545; --black: #121212; }
        body { font-family: 'Poppins', sans-serif; margin: 0; background: #f4f4f4; display: flex; height: 100vh; }
        .sidebar { width: 250px; background: var(--black); color: white; display: flex; flex-direction: column; border-right: 2px solid var(--accent); }
        .sidebar-header { padding: 20px; text-align: center; border-bottom: 1px solid #333; }
        .sidebar-header h2 { color: var(--accent); margin: 0; font-size: 22px; }
        .nav-menu { list-style: none; padding: 0; margin: 0; }
        .nav-menu li a { display: block; padding: 15px 25px; color: #aaa; text-decoration: none; }
        .nav-menu li a:hover, .nav-menu li a.active { background: #222; color: #fff; }
        .main { flex: 1; padding: 30px; overflow-y: auto; }
        table { width: 100%; background: white; border-collapse: collapse; border-radius: 10px; overflow: hidden; margin-top: 20px; }
        th, td { padding: 15px; text-align: left; border-bottom: 1px solid #eee; }
        th { background: #333; color: white; }
        .btn-verify { background: #28a745; color: white; padding: 8px 15px; border-radius: 5px; text-decoration: none; font-size: 13px; }
        .img-proof { width: 80px; height: 80px; object-fit: cover; border-radius: 5px; border: 1px solid #ddd; }
    </style>
</head>
<body>
    <div class="sidebar">
        <div class="sidebar-header"><h2><i class="fas fa-user-shield"></i> Admin</h2></div>
        <ul class="nav-menu">
            <li><a href="index.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
            <li><a href="users.php"><i class="fas fa-users"></i> Kelola User</a></li>
            <li><a href="categories.php"><i class="fas fa-list"></i> Kategori</a></li>
            <li><a href="payments.php" class="active"><i class="fas fa-credit-card"></i> Pembayaran</a></li>
            <li style="margin-top:auto; border-top:1px solid #333;"><a href="../public/logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
        </ul>
    </div>

    <div class="main">
        <h1>Verifikasi Bukti Pembayaran</h1>
        <?php if(isset($_GET['msg'])) echo "<p style='color:green; background:#e6ffe6; padding:10px; border-radius:5px;'>Verifikasi berhasil!</p>"; ?>
        
        <table>
            <thead>
                <tr>
                    <th>Bukti Transfer</th>
                    <th>Pembeli</th>
                    <th>Total</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if($payments && mysqli_num_rows($payments) > 0) : ?>
                    <?php while($p = mysqli_fetch_assoc($payments)) : ?>
                    <tr>
                        <td>
                            <a href="../../uploads/payments/<?php echo $p['payment_proof']; ?>" target="_blank">
                                <img src="../../uploads/payments/<?php echo $p['payment_proof']; ?>" class="img-proof">
                            </a>
                        </td>
                        <td><?php echo htmlspecialchars($p['buyer_name']); ?></td>
                        <td>Rp <?php echo number_format($p['total_price'], 0, ',', '.'); ?></td>
                        <td>
                            <a href="payments.php?verify=<?php echo $p['id']; ?>" class="btn-verify" onclick="return confirm('Verifikasi?')">
                                <i class="fas fa-check"></i> Approve
                            </a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                <?php else : ?>
                    <tr><td colspan="4" style="text-align:center;">Tidak ada pembayaran pending.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</body>
</html>