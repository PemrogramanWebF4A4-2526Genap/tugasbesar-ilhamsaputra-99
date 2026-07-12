<?php
// Lokasi: src/config/session.php
// ============================================
// SESSION & AUTHENTICATION HELPER
// ============================================

// Load konfigurasi dulu
require_once __DIR__ . '/config.php';

// ============================================
// START SESSION DENGAN PENGATURAN AMAN
// ============================================

if (session_status() === PHP_SESSION_NONE) {
    // Set cookie parameters untuk keamanan
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_only_cookies', 1);
    ini_set('session.cookie_secure', 0); // Set 1 jika pakai HTTPS
    
    session_start();
}

// ============================================
// CSRF TOKEN
// ============================================

/**
 * Generate CSRF token dan simpan di session
 * @return string Token
 */
function generateCSRFToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Validasi CSRF token dari form
 * @param string $token Token dari form
 * @return bool
 */
function validateCSRFToken($token) {
    if (empty($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Generate hidden input CSRF untuk form
 * @return string HTML hidden input
 */
function csrfField() {
    return '<input type="hidden" name="csrf_token" value="' . generateCSRFToken() . '">';
}

/**
 * Regenerate CSRF token (untuk keamanan ekstra)
 */
function regenerateCSRFToken() {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf_token'];
}

// ============================================
// AUTHENTICATION HELPERS
// ============================================

/**
 * Cek apakah user sudah login
 */
function isLoggedIn() {
    return isset($_SESSION['login']) && $_SESSION['login'] === true;
}

/**
 * Get role user yang sedang login
 */
function getRole() {
    return $_SESSION['role'] ?? null;
}

/**
 * Get user ID yang sedang login
 */
function getUserId() {
    return $_SESSION['user_id'] ?? null;
}

/**
 * Get nama user yang sedang login
 */
function getUserName() {
    return $_SESSION['name'] ?? 'Guest';
}

/**
 * Get email user yang sedang login
 */
function getUserEmail() {
    return $_SESSION['email'] ?? '';
}

// ============================================
// REQUIRE HELPERS (Middleware sederhana)
// ============================================

/**
 * Wajib login - redirect ke login jika belum
 */
function requireLogin() {
    if (!isLoggedIn()) {
        setFlash('error', 'Silakan login terlebih dahulu');
        header('Location: index.php?page=login');
        exit;
    }
}

/**
 * Wajib role tertentu
 * @param string|array $roles Role yang diizinkan
 */
function requireRole($roles) {
    requireLogin();
    
    if (!is_array($roles)) {
        $roles = [$roles];
    }
    
    if (!in_array(getRole(), $roles)) {
        setFlash('error', 'Anda tidak memiliki akses ke halaman ini');
        header('Location: index.php?page=home');
        exit;
    }
}

/**
 * Wajib role buyer
 */
function requireBuyer() {
    requireRole('buyer');
}

/**
 * Wajib role seller
 */
function requireSeller() {
    requireRole('seller');
}

/**
 * Wajib role admin
 */
function requireAdmin() {
    requireRole('admin');
}

// ============================================
// FLASH MESSAGE
// ============================================

/**
 * Set flash message
 * @param string $type success|error|info|warning
 * @param string $message Pesan
 */
function setFlash($type, $message) {
    $_SESSION['flash'] = [
        'type' => $type,
        'message' => $message
    ];
}

/**
 * Get dan hapus flash message
 * @return array|null
 */
function getFlash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/**
 * Tampilkan flash message dalam HTML
 */
function displayFlash() {
    $flash = getFlash();
    if ($flash) {
        $type = $flash['type'];
        $message = htmlspecialchars($flash['message']);
        
        $classMap = [
            'success' => 'alert-success',
            'error' => 'alert-danger',
            'info' => 'alert-info',
            'warning' => 'alert-warning'
        ];
        
        $class = $classMap[$type] ?? 'alert-info';
        echo '<div class="alert ' . $class . '">' . $message . '</div>';
    }
}

// ============================================
// LOGIN HELPER
// ============================================

/**
 * Set session login
 */
function setLoginSession($user) {
    $_SESSION['login'] = true;
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['name'] = $user['name'];
    $_SESSION['email'] = $user['email'];
    $_SESSION['role'] = $user['role'];
    session_regenerate_id(true);
    
    // Regenerate CSRF token untuk keamanan
    regenerateCSRFToken();
}

/**
 * Logout - hapus semua session
 */
function logout() {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params['path'], $params['domain'],
            $params['secure'], $params['httponly']
        );
    }
    session_destroy();
}