<?php
session_start();
if (!isset($_SESSION['login'])) { header("Location: ../public/login.php"); exit; }
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Pesanan Berhasil</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Poppins', sans-serif; background: #000; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; text-align: center; color: white; }
        .box { background: rgba(255,255,255,0.05); padding: 50px; border-radius: 15px; border: 1px solid #D4AF37; }
        .icon { font-size: 60px; color: #D4AF37; margin-bottom: 20px; }
        h1 { color: #D4AF37; }
        a { display: inline-block; margin-top: 20px; padding: 10px 30px; background: #D4AF37; color: black; text-decoration: none; border-radius: 5px; font-weight: bold; }
    </style>
</head>
<body>
    <div class="box">
        <div class="icon"><i class="fas fa-check-circle"></i></div>
        <h1>Pembayaran Berhasil!</h1>
        <p>Terima kasih telah berbelanja di Harta Karun.</p>
        <p style="color:#aaa;">Pesanan Anda sedang diproses.</p>
        <a href="index.php">Kembali Berbelanja</a>
    </div>
</body>
</html>