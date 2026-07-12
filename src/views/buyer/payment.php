<?php
// Lokasi: src/views/buyer/payment.php
// Session start ditangani database.php, jadi hapus dari sini

require_once __DIR__ . '/../../config/database.php';

if (!isset($_SESSION['login'])) {
    header("Location: ../public/login.php");
    exit;
}

global $koneksi;
 $user_id = $_SESSION['user_id'];
 $order_id = intval($_GET['id'] ?? 0); // Pastikan ID adalah angka

// Validasi: Pastikan order ini milik user yang login dan statusnya pending
 $query_check = "SELECT * FROM orders WHERE id='$order_id' AND user_id='$user_id' AND status='pending'";
 $result_check = mysqli_query($koneksi, $query_check);

// Cek apakah query berhasil
if (!$result_check) {
    die("Error Database: " . mysqli_error($koneksi));
}

 $order = mysqli_fetch_assoc($result_check);

if (!$order) {
    die("Pesanan tidak ditemukan atau sudah diproses.");
}

 $error = '';
 $success = '';

if (isset($_POST['upload'])) {
    // Cek apakah folder upload ada, jika tidak buat folder
    $uploadDir = __DIR__ . "/../../uploads/payments/";
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    $file_name = $_FILES['proof']['name'];
    $file_tmp = $_FILES['proof']['tmp_name'];
    
    // Perbaikan cara ambil ekstensi (lebih aman)
    $file_ext = pathinfo($file_name, PATHINFO_EXTENSION);
    $file_ext = strtolower($file_ext);

    $allowed = array("jpeg", "jpg", "png");

    if (in_array($file_ext, $allowed) === false) {
        $error = "Ekstensi file tidak diizinkan, pilih JPG, JPEG, atau PNG.";
    } else {
        // Nama file baru
        $new_name = "pay_" . $order_id . "_" . time() . "." . $file_ext;
        $upload_path = $uploadDir . $new_name;

        if (move_uploaded_file($file_tmp, $upload_path)) {
            // Insert ke tabel payments
            mysqli_query($koneksi, "INSERT INTO payments (order_id, payment_proof, status) VALUES ('$order_id', '$new_name', 'pending')");
            
            // Update status order menjadi 'paid'
            mysqli_query($koneksi, "UPDATE orders SET status='paid' WHERE id='$order_id'");

            $success = "Bukti pembayaran berhasil diunggah! Pesanan akan segera diproses.";
            // Refresh data order agar status terupdate
            $result_check = mysqli_query($koneksi, $query_check);
            $order = mysqli_fetch_assoc($result_check);
        } else {
            $error = "Gagal mengunggah file. Periksa permission folder.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pembayaran - Harta Karun</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root { --gold: #D4AF37; --black: #121212; }
        body { font-family: 'Poppins', sans-serif; margin: 0; background: #f5f5f5; }
        nav { background: var(--black); padding: 15px 40px; border-bottom: 2px solid var(--gold); display: flex; align-items: center; }
        nav a { color: var(--gold); text-decoration: none; font-weight: bold; font-size: 18px; display: flex; align-items: center; gap: 10px; }

        .container { max-width: 600px; margin: 50px auto; background: white; padding: 40px; border-radius: 15px; box-shadow: 0 5px 20px rgba(0,0,0,0.1); }
        h2 { margin-top: 0; color: #333; text-align: center; }
        
        .info-box { background: #f9f9f9; padding: 20px; border-radius: 10px; margin-bottom: 25px; border-left: 4px solid var(--gold); }
        .info-box p { margin: 5px 0; font-size: 14px; color: #555; }
        .total-price { color: var(--gold); font-weight: 700; font-size: 22px; }

        .upload-area { border: 2px dashed #ddd; border-radius: 10px; padding: 30px; text-align: center; margin-bottom: 20px; transition: 0.3s; }
        .upload-area:hover { border-color: var(--gold); background: #fffcf5; }
        .upload-area i { font-size: 40px; color: #ddd; margin-bottom: 10px; }
        .upload-area input { display: none; }
        .upload-label { cursor: pointer; color: #888; display: block; }

        button { width: 100%; padding: 15px; background: var(--gold); color: black; border: none; border-radius: 8px; cursor: pointer; font-weight: 600; font-size: 16px; transition: 0.3s; }
        button:hover { background: #FDB931; }

        .msg { padding: 15px; border-radius: 8px; margin-bottom: 20px; text-align: center; font-size: 14px;}
        .error { background: #fff0f0; color: #d9534f; border: 1px solid #ffcccc; }
        .success { background: #f0fff0; color: #5cb85c; border: 1px solid #ccffcc; }
    </style>
</head>
<body>
    <nav>
        <a href="orders.php"><i class="fas fa-arrow-left"></i> Kembali ke Pesanan</a>
    </nav>

    <div class="container">
        <h2>Konfirmasi Pembayaran</h2>
        
        <?php if($error) : ?> <div class="msg error"><?php echo $error; ?></div> <?php endif; ?>
        <?php if($success) : ?> <div class="msg success"><?php echo $success; ?></div> <?php endif; ?>

        <div class="info-box">
            <p>Order ID: <b>#<?php echo $order_id; ?></b></p>
            <p>Total Tagihan: <span class="total-price">Rp <?php echo number_format($order['total_price'], 0, ',', '.'); ?></span></p>
            <p style="margin-top:15px; font-size:12px; color:#888;">
                <i class="fas fa-university"></i> Transfer ke: <br>
                <b>Bank BCA - 123456789</b> <br>
                a.n PT Harta Karun Indonesia
            </p>
        </div>

        <form method="POST" enctype="multipart/form-data">
            <div class="upload-area">
                <input type="file" name="proof" id="proof" accept="image/*" required>
                <label for="proof" class="upload-label">
                    <i class="fas fa-cloud-upload-alt"></i> <br>
                    Klik untuk pilih Bukti Transfer (JPG/PNG)
                </label>
            </div>

            <button type="submit" name="upload">KONFIRMASI PEMBAYARAN</button>
        </form>
    </div>
</body>
</html>