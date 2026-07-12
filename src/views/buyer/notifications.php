<?php
session_start();
require_once __DIR__ . '/../../config/database.php';
if (!isset($_SESSION['login'])) { header("Location: ../public/login.php"); exit; }

global $koneksi;
 $user_id = $_SESSION['user_id'];

// Tandai sudah dibaca
mysqli_query($koneksi, "UPDATE notifications SET is_read=1 WHERE user_id='$user_id'");

 $notifs = mysqli_query($koneksi, "SELECT * FROM notifications WHERE user_id='$user_id' ORDER BY id DESC");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <title>Notifikasi</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body { font-family: 'Poppins', sans-serif; background: #f4f4f4; margin: 0; }
        nav { background: #121212; padding: 15px 40px; border-bottom: 2px solid #D4AF37; display: flex; justify-content: space-between; }
        nav a { color: #D4AF37; text-decoration: none; font-weight: bold; font-size: 20px; display:flex; align-items:center; gap:10px; }
        .container { max-width: 600px; margin: 30px auto; background: white; border-radius: 10px; padding: 20px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        h2 { margin-top:0; color: #121212; }
        .notif-item { padding: 15px; border-bottom: 1px solid #eee; display:flex; gap:15px; align-items:center; }
        .notif-item:last-child { border-bottom: none; }
        .notif-item i { font-size: 24px; color: #D4AF37; }
        .content p { margin: 0; font-size: 14px; }
        .content span { font-size: 11px; color: #888; }
    </style>
</head>
<body>
    <nav>
        <a href="index.php"><i class="fas fa-gem"></i> Harta Karun</a>
        <a href="index.php" style="font-size:14px; color:#aaa;"><i class="fas fa-arrow-left"></i> Kembali</a> 
    </nav>

    <div class="container">
        <h2><i class="fas fa-bell"></i> Notifikasi Saya</h2>
        
        <?php if(mysqli_num_rows($notifs) > 0) : ?>
            <?php while($n = mysqli_fetch_assoc($notifs)) : ?>
                <div class="notif-item">
                    <i class="fas fa-envelope-circle-check"></i>
                    <div class="content">
                        <p><?php echo $n['message']; ?></p>
                        <span><?php echo date('d M Y H:i', strtotime($n['created_at'])); ?></span>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else : ?>
            <p style="text-align:center; color:#888; padding:20px;">Belum ada notifikasi.</p>
        <?php endif; ?>
    </div>
</body>
</html>