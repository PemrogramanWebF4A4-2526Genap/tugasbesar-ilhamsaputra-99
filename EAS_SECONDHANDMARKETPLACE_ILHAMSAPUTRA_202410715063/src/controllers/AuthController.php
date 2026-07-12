<?php
// Lokasi: src/controllers/AuthController.php
// ============================================
// AUTH CONTROLLER - REGISTER & LOGIN
// ============================================

require_once __DIR__ . '/../config/config.php';
require_once CONFIG_PATH . 'database.php';
require_once CONFIG_PATH . 'session.php';
require_once HELPER_PATH . 'db_helper.php';
require_once HELPER_PATH . 'sanitize_helper.php';
require_once HELPER_PATH . 'email_helper.php';

class AuthController {
    private $db;
    
    public function __construct() {
        global $koneksi;
        $this->db = $koneksi;
    }
    
    // ============================================
    // REGISTER
    // ============================================
    public function actionRegister() {
        // CSRF Validation
        if (!isset($_POST['csrf_token']) || !validateCSRFToken($_POST['csrf_token'])) {
            setFlash('error', 'Token keamanan tidak valid. Silakan coba lagi.');
            header('Location: index.php?page=register');
            exit;
        }
        
        // Ambil & sanitize data
        $name = sanitizeString($_POST['name'] ?? '');
        $email = sanitizeEmail($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';
        $role = $_POST['role'] ?? 'buyer';
        
        // Validasi
        if (empty($name) || empty($email) || empty($password) || empty($confirm)) {
            setFlash('error', 'Semua field wajib diisi!');
            header('Location: index.php?page=register');
            exit;
        }
        
        if (strlen($name) < 3) {
            setFlash('error', 'Nama minimal 3 karakter!');
            header('Location: index.php?page=register');
            exit;
        }
        
        if (!validateEmail($email)) {
            setFlash('error', 'Format email tidak valid!');
            header('Location: index.php?page=register');
            exit;
        }
        
        if (strlen($password) < 8) {
            setFlash('error', 'Password minimal 8 karakter!');
            header('Location: index.php?page=register');
            exit;
        }
        
        if ($password !== $confirm) {
            setFlash('error', 'Konfirmasi password tidak cocok!');
            header('Location: index.php?page=register');
            exit;
        }
        
        if (!in_array($role, ['buyer', 'seller'])) {
            setFlash('error', 'Role tidak valid!');
            header('Location: index.php?page=register');
            exit;
        }
        
        // Cek email duplikat
        $existingUser = db_fetch_one(
            $this->db,
            "SELECT id FROM users WHERE email = ?",
            [$email],
            's'
        );
        
        if ($existingUser) {
            setFlash('error', 'Email sudah terdaftar!');
            header('Location: index.php?page=register');
            exit;
        }
        
        // Hash password & insert
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        
        $insertId = db_insert(
            $this->db,
            "INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)",
            [$name, $email, $passwordHash, $role],
            'ssss'
        );
        
        if ($insertId > 0) {
            // 🔥 Email log - Welcome
            try {
                emailWelcome($this->db, $email, $name, $role);
            } catch (Exception $e) {
                if (DEBUG_MODE) error_log('Email Log Error: ' . $e->getMessage());
            }
            
            setFlash('success', 'Registrasi berhasil! Silakan login.');
            header('Location: index.php?page=login');
            exit;
        } else {
            setFlash('error', 'Gagal mendaftar. Silakan coba lagi.');
            header('Location: index.php?page=register');
            exit;
        }
    }
    
    // ============================================
    // LOGIN
    // ============================================
    public function actionLogin() {
        // CSRF Validation
        if (!isset($_POST['csrf_token']) || !validateCSRFToken($_POST['csrf_token'])) {
            setFlash('error', 'Token keamanan tidak valid. Silakan coba lagi.');
            header('Location: index.php?page=login');
            exit;
        }
        
        // Ambil & sanitize data
        $email = sanitizeEmail($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $login_type = $_POST['login_type'] ?? 'buyer';
        
        // Validasi
        if (empty($email) || empty($password)) {
            setFlash('error', 'Email dan Password wajib diisi!');
            header('Location: index.php?page=login');
            exit;
        }
        
        if (!validateEmail($email)) {
            setFlash('error', 'Format email tidak valid!');
            header('Location: index.php?page=login');
            exit;
        }
        
        if (!in_array($login_type, ['buyer', 'seller', 'admin'])) {
            setFlash('error', 'Role tidak valid!');
            header('Location: index.php?page=login');
            exit;
        }
        
        // Cek user di database
        $user = db_fetch_one(
            $this->db,
            "SELECT id, name, email, password, role FROM users WHERE email = ?",
            [$email],
            's'
        );
        
        if (!$user) {
            setFlash('error', 'Email tidak ditemukan!');
            header('Location: index.php?page=login');
            exit;
        }
        
        // Verifikasi password
        if (!password_verify($password, $user['password'])) {
            setFlash('error', 'Password salah!');
            header('Location: index.php?page=login');
            exit;
        }
        
        // Validasi role
        $roleMap = [
            'buyer' => 'buyer',
            'seller' => 'seller',
            'admin' => 'admin'
        ];
        
        $dbRole = $user['role'];
        $expectedRole = $roleMap[$login_type];
        
        if ($dbRole !== $expectedRole) {
            $roleName = ucfirst($expectedRole);
            setFlash('error', "Akun ini bukan $roleName!");
            header('Location: index.php?page=login');
            exit;
        }
        
        // Set session
        setLoginSession($user);
        
        $userName = safeEcho($user['name']);
        setFlash('success', 'Selamat datang, ' . $userName . '!');
        
        // Redirect ke dashboard
        $dashboardMap = [
            'admin' => 'admin/dashboard',
            'seller' => 'seller/dashboard',
            'buyer' => 'buyer/dashboard'
        ];
        
        $target = $dashboardMap[$dbRole] ?? 'home';
        header('Location: index.php?page=' . $target);
        exit;
    }
    
    // ============================================
    // LOGOUT
    // ============================================
    public function actionLogout() {
        logout();
        setFlash('info', 'Anda telah logout.');
        header('Location: index.php?page=login');
        exit;
    }
}