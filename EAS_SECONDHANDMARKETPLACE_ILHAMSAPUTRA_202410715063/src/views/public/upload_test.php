<?php
$target_dir = $_SERVER['DOCUMENT_ROOT'] . '/EAS_SECONDHANDMARKETPLACE_ILHAMSAPUTRA_202410715063/uploads/products/';

echo "Target dir: " . $target_dir . "<br>";

// Buat folder jika belum ada
if (!is_dir($target_dir)) {
    mkdir($target_dir, 0777, true);
    echo "Folder dibuat!<br>";
}

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['image'])) {
    $file_ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
    $new_filename = 'test_' . time() . '.' . $file_ext;
    $target_file = $target_dir . $new_filename;
    
    if (move_uploaded_file($_FILES['image']['tmp_name'], $target_file)) {
        $message = '✅ Upload berhasil! File: ' . $new_filename;
        $message .= '<br>Lokasi: ' . $target_file;
    } else {
        $message = '❌ Upload gagal! Error: ' . $_FILES['image']['error'];
    }
}

// Cek isi folder
$files = is_dir($target_dir) ? scandir($target_dir) : [];
?>
<!DOCTYPE html>
<html>
<head>
    <title>Test Upload 2</title>
</head>
<body style="background:#1a1a1a; color:#fff; font-family:Arial; padding:30px;">
    <h1>🧪 Test Upload 2</h1>
    <p>Target: <?php echo $target_dir; ?></p>
    
    <?php if ($message) : ?>
        <div style="padding:15px; background:<?php echo strpos($message, '✅') !== false ? '#2ed573' : '#ff4757'; ?>; border-radius:5px; margin:15px 0;">
            <?php echo $message; ?>
        </div>
    <?php endif; ?>
    
    <form method="POST" enctype="multipart/form-data">
        <input type="file" name="image" accept=".jpg,.jpeg,.png" required>
        <br><br>
        <button type="submit" style="background:#FFD700; color:#000; border:none; padding:10px 30px; border-radius:5px; cursor:pointer; font-weight:bold;">Upload</button>
    </form>
    
    <div style="margin-top:30px;">
        <h3>📁 File di Folder Uploads:</h3>
        <?php foreach ($files as $file) : ?>
            <?php if ($file != '.' && $file != '..') : ?>
                <div style="margin:5px 0;">
                    <?php echo $file; ?>
                    <?php if (in_array(strtolower(pathinfo($file, PATHINFO_EXTENSION)), ['jpg','jpeg','png','gif'])) : ?>
                        <br><img src="/EAS_SECONDHANDMARKETPLACE_ILHAMSAPUTRA_202410715063/uploads/products/<?php echo $file; ?>" style="max-width:150px; border:1px solid #555; border-radius:5px; margin-top:5px;">
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        <?php endforeach; ?>
    </div>
</body>
</html>