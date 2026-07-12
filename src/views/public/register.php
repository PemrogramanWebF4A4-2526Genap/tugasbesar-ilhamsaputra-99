<?php
// Lokasi: src/views/public/register.php
require_once __DIR__ . '/../../controllers/AuthController.php';

 $auth = new AuthController();
 $error = '';
 $success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';
    $role = $_POST['role'] ?? 'buyer'; // Ambil pilihan role

    // Validasi dasar
    if (empty($name) || empty($email) || empty($password)) {
        $error = "Semua field wajib diisi!";
    } elseif ($password !== $confirm) {
        $error = "Konfirmasi password tidak cocok!";
    } elseif (strlen($password) < 5) {
        $error = "Password minimal 5 karakter!";
    } else {
        // Panggil fungsi register dengan parameter role
        $result = $auth->register($name, $email, $password, $role);
        if ($result === "success") {
            $success = "Registrasi berhasil! <a href='login.php' style='color:white; text-decoration:underline;'>Silakan login</a>.";
        } else {
            $error = $result;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Register - Harta Karun</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root { --gold: #D4AF37; --black: #121212; }
        body { font-family: 'Poppins', sans-serif; background-color: #000; color: white; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; background-image: radial-gradient(circle at center, #333, #000); }
        
        .auth-box { background: rgba(255, 255, 255, 0.05); backdrop-filter: blur(10px); padding: 40px; border-radius: 15px; width: 380px; border: 1px solid rgba(212, 175, 55, 0.3); box-shadow: 0 0 30px rgba(212, 175, 55, 0.1); text-align: center; }
        
        .logo-icon { font-size: 50px; color: var(--gold); margin-bottom: 10px; }
        h2 { color: var(--gold); margin-bottom: 5px; }
        p.subtitle { color: #aaa; margin-bottom: 30px; font-size: 14px; }

        input { width: 100%; padding: 14px; margin: 10px 0; border-radius: 8px; border: 1px solid #444; background: #222; color: white; box-sizing: border-box; transition: 0.3s; }
        input:focus { border-color: var(--gold); outline: none; }

        /* Style Toggle Role (Sama seperti Login) */
        .role-selector { display: flex; gap: 10px; margin-bottom: 15px; }
        .role-selector input { display: none; }
        .role-label {
            flex: 1; padding: 10px 5px; border-radius: 8px; border: 2px solid #444; cursor: pointer;
            transition: 0.3s; color: #888; font-weight: 600; font-size: 13px;
            display: flex; flex-direction: column; align-items: center; gap: 5px;
        }
        .role-label i { font-size: 16px; }
        .role-selector input:checked + .role-label {
            background: var(--gold); border-color: var(--gold); color: black; box-shadow: 0 0 10px rgba(212, 175, 55, 0.5);
        }

        button { width: 100%; padding: 14px; background: linear-gradient(45deg, var(--gold), #FDB931); color: black; border: none; border-radius: 8px; cursor: pointer; font-weight: bold; font-size: 16px; margin-top: 5px; transition: 0.3s; }
        button:hover { box-shadow: 0 0 15px var(--gold); transform: scale(1.02); }

        .msg-error { background: rgba(255,0,0,0.1); color: #ff6b6b; padding: 10px; border-radius: 5px; margin-bottom: 15px; font-size: 13px; border: 1px solid #ff6b6b; }
        .msg-success { background: rgba(212, 175, 55, 0.1); color: #fff; padding: 10px; border-radius: 5px; margin-bottom: 15px; font-size: 13px; border: 1px solid var(--gold); }
        
        .links { margin-top: 20px; font-size: 14px; color: #aaa; }
        .links a { color: var(--gold); text-decoration: none; font-weight: bold; }
    </style>
</head>
<body>
    <div class="auth-box">
        <div class="logo-icon"><i class="fas fa-gem"></i></div>
        <h2>HARTA KARUN</h2>
        <p class="subtitle">Daftar akun baru</p>

        <?php if ($error) : ?> <div class="msg-error"><?php echo $error; ?></div> <?php endif; ?>
        <?php if ($success) : ?> <div class="msg-success"><?php echo $success; ?></div> <?php endif; ?>

        <form method="POST">
            <input type="text" name="name" placeholder="Nama Lengkap" required>
            <input type="email" name="email" placeholder="Alamat Email" required>
            <input type="password" name="password" placeholder="Password Rahasia" required>
            <input type="password" name="confirm_password" placeholder="Ulangi Password" required>

            <!-- Toggle Pilih Role -->
            <div class="role-selector">
                <input type="radio" name="role" value="buyer" id="reg-buyer" checked>
                <label for="reg-buyer" class="role-label">
                    <i class="fas fa-shopping-bag"></i>
                    Pembeli
                </label>

                <input type="radio" name="role" value="seller" id="reg-seller">
                <label for="reg-seller" class="role-label">
                    <i class="fas fa-store"></i>
                    Penjual
                </label>
            </div>

            <button type="submit">DAFTAR</button>
        </form>

        <div class="links">
            Sudah punya akun? <a href="login.php">Masuk Disini</a>
        </div>
    </div>
</body>
</html>