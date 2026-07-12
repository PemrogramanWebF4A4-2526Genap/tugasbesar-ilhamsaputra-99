<?php
require_once __DIR__ . '/../../controllers/AuthController.php';

 $auth = new AuthController();
 $error = '';

if (isset($_SESSION['login'])) {
    // Redirect otomatis berdasarkan role yang tersimpan
    if ($_SESSION['role'] == 'admin') {
        header("Location: ../admin/index.php");
    } elseif ($_SESSION['role'] == 'seller') {
        header("Location: ../seller/index.php");
    } else {
        header("Location: ../buyer/index.php");
    }
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $login_type = $_POST['login_type'] ?? 'buyer'; // Ambil pilihan (buyer/seller/admin)

    if (empty($email) || empty($password)) {
        $error = "Email dan Password wajib diisi!";
    } else {
        $result = $auth->login($email, $password);
        
        if ($result === "success") {
            $db_role = $_SESSION['role'];

            // Logika Pengecekan Role
            $valid = false;
            $redirect = '';

            if ($login_type == 'admin' && $db_role == 'admin') {
                $valid = true;
                $redirect = "../admin/index.php";
            } elseif ($login_type == 'seller' && $db_role == 'seller') {
                $valid = true;
                $redirect = "../seller/index.php";
            } elseif ($login_type == 'buyer' && $db_role == 'buyer') {
                $valid = true;
                $redirect = "../buyer/index.php";
            }

            if ($valid) {
                header("Location: $redirect");
                exit;
            } else {
                // Jika role tidak cocok
                session_destroy();
                if ($login_type == 'admin') {
                    $error = "Akun ini bukan Admin!";
                } elseif ($login_type == 'seller') {
                    $error = "Akun ini bukan Penjual!";
                } else {
                    $error = "Akun ini bukan Pembeli!";
                }
            }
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
    <title>Login - Harta Karun</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root { --gold: #D4AF37; --black: #121212; }
        body { font-family: 'Poppins', sans-serif; background-color: #000; color: white; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; background-image: radial-gradient(circle at center, #333, #000); }
        
        .login-box { background: rgba(255, 255, 255, 0.05); backdrop-filter: blur(10px); padding: 40px; border-radius: 15px; width: 400px; border: 1px solid rgba(212, 175, 55, 0.3); box-shadow: 0 0 30px rgba(212, 175, 55, 0.1); text-align: center; }
        
        .logo-icon { font-size: 50px; color: var(--gold); margin-bottom: 10px; }
        h2 { color: var(--gold); margin-bottom: 5px; }
        p.subtitle { color: #aaa; margin-bottom: 25px; font-size: 14px; }

        input[type="email"], input[type="password"] { 
            width: 100%; padding: 14px; margin: 10px 0; border-radius: 8px; 
            border: 1px solid #444; background: #222; color: white; box-sizing: border-box; 
        }
        input:focus { border-color: var(--gold); outline: none; }

        /* Style Toggle 3 Tombol */
        .role-selector { 
            display: flex; 
            gap: 10px; 
            margin-bottom: 15px; 
        }
        
        .role-selector input { display: none; }
        
        .role-label {
            flex: 1; /* Membagi ruang sama rata */
            padding: 10px 5px;
            border-radius: 8px;
            border: 2px solid #444;
            cursor: pointer;
            transition: 0.3s;
            color: #888;
            font-weight: 600;
            font-size: 13px; /* Ukuran font agak kecil agar muat 3 */
            display: flex;
            flex-direction: column; /* Icon di atas teks */
            align-items: center;
            gap: 5px;
        }
        
        .role-label i { font-size: 16px; }
        
        .role-selector input:checked + .role-label {
            background: var(--gold);
            border-color: var(--gold);
            color: black;
            box-shadow: 0 0 10px rgba(212, 175, 55, 0.5);
        }

        button { width: 100%; padding: 14px; background: linear-gradient(45deg, var(--gold), #FDB931); color: black; border: none; border-radius: 8px; cursor: pointer; font-weight: bold; font-size: 16px; margin-top: 5px; transition: 0.3s; }
        button:hover { box-shadow: 0 0 15px var(--gold); transform: scale(1.02); }

        .error-msg { background: rgba(255,0,0,0.1); color: #ff6b6b; padding: 10px; border-radius: 5px; margin-bottom: 15px; font-size: 13px; border: 1px solid #ff6b6b; text-align: center; }
        
        .links { margin-top: 20px; font-size: 14px; color: #aaa; }
        .links a { color: var(--gold); text-decoration: none; font-weight: bold; }
    </style>
</head>
<body>
    <div class="login-box">
        <div class="logo-icon"><i class="fas fa-gem"></i></div>
        <h2>HARTA KARUN</h2>
        <p class="subtitle">Temukan barang impianmu</p>

        <?php if ($error) : ?>
            <div class="error-msg"><i class="fas fa-exclamation-circle"></i> <?php echo $error; ?></div>
        <?php endif; ?>

        <form method="POST">
            <input type="email" name="email" placeholder="Alamat Email" required>
            <input type="password" name="password" placeholder="Password" required>

            <!-- Toggle 3 Pilihan -->
            <div class="role-selector">
                <!-- Pembeli -->
                <input type="radio" name="login_type" value="buyer" id="buyer" checked>
                <label for="buyer" class="role-label">
                    <i class="fas fa-shopping-bag"></i>
                    Pembeli
                </label>

                <!-- Penjual -->
                <input type="radio" name="login_type" value="seller" id="seller">
                <label for="seller" class="role-label">
                    <i class="fas fa-store"></i>
                    Penjual
                </label>

                <!-- Admin -->
                <input type="radio" name="login_type" value="admin" id="admin">
                <label for="admin" class="role-label">
                    <i class="fas fa-user-shield"></i>
                    Admin
                </label>
            </div>

            <button type="submit">MASUK</button>
        </form>

        <div class="links">
            Belum punya akun? <a href="register.php">Daftar Sekarang</a>
        </div>
    </div>
</body>
</html>