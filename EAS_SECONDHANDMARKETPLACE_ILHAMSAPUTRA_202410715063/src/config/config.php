<?php
// Lokasi: src/config/config.php
// ============================================
// KONFIGURASI UTAMA APLIKASI
// ============================================

// Waktu Indonesia
date_default_timezone_set('Asia/Jakarta');

// ============================================
// KONFIGURASI APLIKASI
// ============================================

define('APP_NAME', 'Harta Karun');
define('APP_TAGLINE', 'Temukan Harta Karun Impianmu');
define('APP_VERSION', '1.0.0');

// ============================================
// BASE URL & BASE PATH
// ============================================

// 🔥 DETEKSI ENVIRONMENT
$is_local = ($_SERVER['SERVER_NAME'] === 'localhost' || $_SERVER['SERVER_NAME'] === '127.0.0.1');

if ($is_local) {
    define('ROOT_PATH', $_SERVER['DOCUMENT_ROOT'] . '/EAS_SECONDHANDMARKETPLACE_ILHAMSAPUTRA_202410715063/');
    define('BASE_URL', 'http://localhost/EAS_SECONDHANDMARKETPLACE_ILHAMSAPUTRA_202410715063/src/views/public/');
} else {
    define('ROOT_PATH', $_SERVER['DOCUMENT_ROOT'] . '/');
    define('BASE_URL', 'https://if0-42313802-2.infinityfreeapp.com/');
}

define('SRC_PATH', ROOT_PATH . 'src/');
define('HELPER_PATH', SRC_PATH . 'helpers/');
define('CONTROLLER_PATH', SRC_PATH . 'controllers/');
define('CONFIG_PATH', SRC_PATH . 'config/');
define('BASE_PATH', $_SERVER['DOCUMENT_ROOT'] . '/EAS_SECONDHANDMARKETPLACE_ILHAMSAPUTRA_202410715063/');

// ============================================
// KONFIGURASI UPLOAD
// ============================================

define('UPLOAD_PATH', BASE_PATH . 'uploads/');
define('PRODUCT_IMAGE_PATH', UPLOAD_PATH . 'products/');
define('PAYMENT_PROOF_PATH', UPLOAD_PATH . 'payments/');
define('MAX_FILE_SIZE', 5 * 1024 * 1024);

$ALLOWED_EXTENSIONS = ['jpg', 'jpeg', 'png', 'gif'];

// ============================================
// KONFIGURASI ONGKIR
// ============================================

define('SHIPPING_COST', 15000);

// ============================================
// KONFIGURASI EMAIL
// ============================================

define('SMTP_FROM_EMAIL', 'noreply@harta-karun.com');
define('SMTP_FROM_NAME', 'Harta Karun');

// ============================================
// KONFIGURASI CSRF
// ============================================

define('CSRF_TOKEN_NAME', 'csrf_token');

// ============================================
// AUTO STATUS CONFIG
// ============================================

define('AUTO_CANCEL_HOURS', 24);
define('AUTO_COMPLETE_DAYS', 7);

// ============================================
// MODE DEVELOPMENT
// ============================================

define('DEBUG_MODE', true);

if (DEBUG_MODE) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}