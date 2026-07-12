<?php
session_start();
require_once __DIR__ . '/../../config/database.php';

if (!isset($_SESSION['login'])) { header("Location: ../public/login.php"); exit; }

global $koneksi;
 $user_id = $_SESSION['user_id'];
 $product_id = $_GET['product_id'] ?? 0;

// Simpan Review
if (isset($_POST['submit_review'])) {
    $rating = intval($_POST['rating']);
    $comment = mysqli_real_escape_string($koneksi, $_POST['comment']);
    
    mysqli_query($koneksi, "INSERT INTO reviews (user_id, product_id, rating, comment) VALUES ('$user_id', '$product_id', '$rating', '$comment')");
    
    // Update order item status review (opsional, tapi bagus)
    // Asumsi: kita hanya kasih tombol review setelah selesai, tanpa cek rumit.
    
    echo "<script>alert('Terima kasih atas ulasan Anda!'); window.location='orders.php';</script>";
}

 $product = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT name FROM products WHERE id='$product_id'"));
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Beri Ulasan</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Poppins', sans-serif; background: #f4f4f4; display: flex; justify-content: center; padding-top: 50px; }
        .box { background: white; padding: 30px; width: 400px; border-radius: 10px; box-shadow: 0 5px 15px rgba(0,0,0,0.1); }
        h2 { margin-top: 0; color: #D4AF37; }
        textarea { width: 100%; height: 100px; border: 1px solid #ddd; border-radius: 5px; padding: 10px; box-sizing: border-box; }
        select, button { width: 100%; padding: 10px; margin-top: 10px; border-radius: 5px; border: 1px solid #ddd; }
        button { background: #121212; color: #D4AF37; border: none; font-weight: bold; cursor: pointer; }
    </style>
</head>
<body>
    <div class="box">
        <h2>Beri Ulasan</h2>
        <p>Produk: <b><?php echo $product['name']; ?></b></p>
        
        <form method="POST">
            <label>Rating (1-5)</label>
            <select name="rating" required>
                <option value="5">⭐⭐⭐⭐⭐ (Sangat Baik)</option>
                <option value="4">⭐⭐⭐⭐ (Baik)</option>
                <option value="3">⭐⭐⭐ (Cukup)</option>
                <option value="2">⭐⭐ (Kurang)</option>
                <option value="1">⭐ (Buruk)</option>
            </select>
            
            <label>Komentar</label>
            <textarea name="comment" placeholder="Bagikan pengalaman Anda..." required></textarea>
            
            <button type="submit" name="submit_review">Kirim Ulasan</button>
        </form>
    </div>
</body>
</html>