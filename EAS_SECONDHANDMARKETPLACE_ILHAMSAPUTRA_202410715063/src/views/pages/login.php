<?php
// Lokasi: src/views/pages/login.php
// Halaman Login
require_once __DIR__ . '/../../config/config.php';
require_once CONTROLLER_PATH . 'AuthController.php';
$page_title = 'Login';

// Cek apakah sudah login (di index.php sudah handle)
// Tapi tetap cek untuk jaga-jaga
if (isLoggedIn()) {
    $dashboardMap = [
        'admin' => 'admin/dashboard',
        'seller' => 'seller/dashboard',
        'buyer' => 'buyer/dashboard',
    ];
    $target = $dashboardMap[getRole()] ?? 'home';
    header('Location: index.php?page=' . $target);
    exit;
}
?>
<div class="auth-container">
    <div class="auth-box">
        <div class="auth-icon">
            <i class="fas fa-gem"></i>
        </div>
        <h1><?php echo APP_NAME; ?></h1>
        <p class="auth-subtitle">Masuk ke akun Anda</p>

        <form method="POST" action="index.php" class="auth-form">
            <input type="hidden" name="action" value="login">
            <?php echo csrfField(); ?>
            
            <div class="form-group">
                <label for="email">Alamat Email</label>
                <input type="email" id="email" name="email" placeholder="Masukkan email Anda" required>
            </div>
            
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" placeholder="Masukkan password" required>
            </div>
            
            <div class="form-group">
                <label>Login Sebagai</label>
                <div class="role-selector">
                    <input type="radio" name="login_type" value="buyer" id="login-buyer" checked>
                    <label for="login-buyer" class="role-label">
                        <i class="fas fa-shopping-bag"></i>
                        Pembeli
                    </label>
                    
                    <input type="radio" name="login_type" value="seller" id="login-seller">
                    <label for="login-seller" class="role-label">
                        <i class="fas fa-store"></i>
                        Penjual
                    </label>
                    
                    <input type="radio" name="login_type" value="admin" id="login-admin">
                    <label for="login-admin" class="role-label">
                        <i class="fas fa-user-shield"></i>
                        Admin
                    </label>
                </div>
            </div>
            
            <button type="submit" class="btn btn-primary btn-block">MASUK</button>
        </form>
        
        <div class="auth-footer">
            Belum punya akun? <a href="index.php?page=register">Daftar Sekarang</a>
        </div>
    </div>
</div>

<style>
.auth-container {
    display: flex;
    justify-content: center;
    align-items: center;
    min-height: 80vh;
    padding: 20px;
}

.auth-box {
    background: var(--black-light);
    padding: 40px;
    border-radius: var(--radius);
    width: 100%;
    max-width: 420px;
    border: 1px solid rgba(255, 215, 0, 0.15);
    box-shadow: 0 10px 40px rgba(0,0,0,0.3);
}

.auth-icon {
    text-align: center;
    font-size: 48px;
    color: var(--gold);
    margin-bottom: 10px;
}

.auth-box h1 {
    text-align: center;
    color: var(--gold);
    font-size: 24px;
    font-weight: 700;
    margin: 0;
}

.auth-subtitle {
    text-align: center;
    color: var(--grey);
    font-size: 14px;
    margin-bottom: 25px;
}

.auth-form .form-group {
    margin-bottom: 18px;
}

.auth-form .form-group label {
    display: block;
    margin-bottom: 6px;
    font-weight: 600;
    font-size: 14px;
    color: var(--grey-light);
}

.auth-form .form-group input {
    width: 100%;
    padding: 12px 16px;
    border-radius: 8px;
    border: 1px solid var(--grey-dark);
    background: var(--black);
    color: var(--white);
    font-family: 'Poppins', sans-serif;
    transition: var(--transition);
    box-sizing: border-box;
}

.auth-form .form-group input:focus {
    border-color: var(--gold);
    outline: none;
    box-shadow: 0 0 15px var(--shadow);
}

.role-selector {
    display: flex;
    gap: 10px;
}

.role-selector input {
    display: none;
}

.role-label {
    flex: 1;
    padding: 10px 5px;
    border-radius: 8px;
    border: 2px solid var(--grey-dark);
    cursor: pointer;
    transition: var(--transition);
    color: var(--grey);
    font-weight: 600;
    font-size: 12px;
    text-align: center;
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 5px;
}

.role-label i {
    font-size: 18px;
}

.role-selector input:checked + .role-label {
    background: var(--gold);
    border-color: var(--gold);
    color: var(--black);
    box-shadow: 0 0 20px var(--shadow);
}

.btn-block {
    width: 100%;
    justify-content: center;
    padding: 14px;
    font-size: 16px;
}

.auth-footer {
    text-align: center;
    margin-top: 20px;
    color: var(--grey);
    font-size: 14px;
}

.auth-footer a {
    color: var(--gold);
    font-weight: 600;
    transition: var(--transition);
}

.auth-footer a:hover {
    color: var(--gold-light);
    text-decoration: underline;
}

@media (max-width: 480px) {
    .auth-box {
        padding: 25px 20px;
    }
    
    .role-label {
        font-size: 10px;
        padding: 8px 4px;
    }
    
    .role-label i {
        font-size: 14px;
    }
}
</style>