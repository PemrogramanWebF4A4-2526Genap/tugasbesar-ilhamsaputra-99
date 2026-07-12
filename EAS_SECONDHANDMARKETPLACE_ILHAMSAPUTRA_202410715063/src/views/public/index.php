<?php
// ============================================
// Lokasi: src/views/public/index.php
// SINGLE ENTRY POINT - ROUTER UTAMA
// ============================================

// ============================================
// 1. LOAD CORE CONFIG
// ============================================

require_once __DIR__ . '/../../config/config.php';
require_once CONFIG_PATH . 'session.php';
require_once CONFIG_PATH . 'database.php';

// ============================================
// 2. AUTO STATUS UPDATE (Poor Man's Cron)
// ============================================

require_once ROOT_PATH . 'src/automation/OrderStatusUpdater.php';

// Jalankan automation setiap 1 jam sekali
if (!isset($_SESSION['last_automation']) || 
    time() - $_SESSION['last_automation'] > 3600) {
    runAutomation($koneksi);
    $_SESSION['last_automation'] = time();
}

// ============================================
// 3. HANDLE POST REQUEST (ACTION)
// ============================================

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    
    // Load AuthController untuk action login/register/logout
    require_once __DIR__ . '/../../controllers/AuthController.php';
    $auth = new AuthController();
    
    switch ($action) {
        // ============================================
        // AUTH
        // ============================================
        case 'login':
            $auth->actionLogin();
            break;
            
        case 'register':
            $auth->actionRegister();
            break;
            
        case 'logout':
            $auth->actionLogout();
            break;
            
        // ============================================
        // PRODUCT CONTROLLER - KERANJANG
        // ============================================
        case 'add_to_cart':
            require_once __DIR__ . '/../../controllers/ProductController.php';
            $productCtrl = new ProductController();
            $productCtrl->actionAddToCart();
            break;
            
        case 'remove_from_cart':
            require_once __DIR__ . '/../../controllers/ProductController.php';
            $productCtrl = new ProductController();
            $productCtrl->actionRemoveFromCart();
            break;
            
        case 'update_cart':
            require_once __DIR__ . '/../../controllers/ProductController.php';
            $productCtrl = new ProductController();
            $productCtrl->actionUpdateCart();
            break;
            
        // ============================================
        // ORDER CONTROLLER - CHECKOUT & ORDER
        // ============================================
        case 'checkout':
            require_once __DIR__ . '/../../controllers/OrderController.php';
            $orderCtrl = new OrderController();
            $orderCtrl->actionCheckout();
            break;
            
        case 'confirm_received':
            require_once __DIR__ . '/../../controllers/OrderController.php';
            $orderCtrl = new OrderController();
            $orderCtrl->actionConfirmReceived();
            break;
            
        case 'cancel_order':
            require_once __DIR__ . '/../../controllers/OrderController.php';
            $orderCtrl = new OrderController();
            $orderCtrl->actionCancelOrder();
            break;
            
        // ============================================
        // SELLER CONTROLLER - CRUD PRODUK
        // ============================================
        case 'add_product':
            require_once __DIR__ . '/../../controllers/SellerController.php';
            $sellerCtrl = new SellerController();
            $sellerCtrl->actionAddProduct();
            break;
            
        case 'edit_product':
            require_once __DIR__ . '/../../controllers/SellerController.php';
            $sellerCtrl = new SellerController();
            $sellerCtrl->actionEditProduct();
            break;
            
        case 'delete_product':
            require_once __DIR__ . '/../../controllers/SellerController.php';
            $sellerCtrl = new SellerController();
            $sellerCtrl->actionDeleteProduct();
            break;
            
        // ============================================
        // SELLER CONTROLLER - PESANAN
        // ============================================
        case 'process_order':
            require_once __DIR__ . '/../../controllers/SellerController.php';
            $sellerCtrl = new SellerController();
            $sellerCtrl->actionProcessOrder();
            break;
            
        case 'ship_order':
            require_once __DIR__ . '/../../controllers/SellerController.php';
            $sellerCtrl = new SellerController();
            $sellerCtrl->actionShipOrder();
            break;
            
        // ============================================
        // ADMIN CONTROLLER - USER MANAGEMENT
        // ============================================
        case 'delete_user':
            require_once __DIR__ . '/../../controllers/AdminController.php';
            $adminCtrl = new AdminController();
            $adminCtrl->actionDeleteUser();
            break;
            
        // ============================================
        // ADMIN CONTROLLER - CATEGORY
        // ============================================
        case 'add_category':
            require_once __DIR__ . '/../../controllers/AdminController.php';
            $adminCtrl = new AdminController();
            
            $name = $_POST['name'] ?? '';
            $description = $_POST['description'] ?? '';
            $result = $adminCtrl->actionAddCategory($name, $description);
            
            if ($result > 0) {
                setFlash('success', 'Kategori berhasil ditambahkan.');
            } elseif ($result === -1) {
                setFlash('error', 'Kategori dengan nama tersebut sudah ada.');
            } else {
                setFlash('error', 'Gagal menambahkan kategori.');
            }
            header('Location: index.php?page=admin/categories');
            exit;
            
        // ============================================
        // SUBMIT REVIEW
        // ============================================
        case 'submit_review':
            $referer = $_SERVER['HTTP_REFERER'] ?? 'index.php?page=buyer/orders';
            header('Location: ' . $referer);
            exit;
            
        // ============================================
        // DEFAULT
        // ============================================
        default:
            setFlash('error', 'Aksi tidak valid!');
            header('Location: index.php?page=home');
            exit;
    }
    
    // Jika action sudah di-handle, exit (redirect sudah dilakukan di controller)
    exit;
}

// ============================================
// 4. AMBIL PARAMETER PAGE DARI URL
// ============================================

$page = isset($_GET['page']) ? $_GET['page'] : 'home';
$page = trim($page);
$page = str_replace('..', '', $page);

// ============================================
// 5. WHITELIST SEMUA HALAMAN
// ============================================

$allowed_pages = [
    // PUBLIC PAGES
    'home',
    'login',
    'register',
    'logout',
    
    // BUYER PAGES
    'buyer/dashboard',
    'buyer/products',
    'buyer/detail',
    'buyer/cart',
    'buyer/checkout',
    'buyer/payment',
    'buyer/orders',
    'buyer/review',
    'buyer/notifications',
    'buyer/invoice',
    
    // SELLER PAGES
    'seller/dashboard',
    'seller/products',
    'seller/add_product',
    'seller/edit_product',
    'seller/orders',
    'seller/report',
    'seller/reviews',  // 🔥 TAMBAHAN
    
    // ADMIN PAGES
    'admin/dashboard',
    'admin/users',
    'admin/categories',
    'admin/payments',
    'admin/reports',
    'admin/email_logs',
];

// ============================================
// 6. DEFINE ROLE PER PAGE
// ============================================

$page_roles = [
    'buyer/dashboard' => 'buyer',
    'buyer/products' => 'buyer',
    'buyer/detail' => 'buyer',
    'buyer/cart' => 'buyer',
    'buyer/checkout' => 'buyer',
    'buyer/payment' => 'buyer',
    'buyer/orders' => 'buyer',
    'buyer/review' => 'buyer',
    'buyer/notifications' => 'buyer',
    'buyer/invoice' => 'buyer',
    
    'seller/dashboard' => 'seller',
    'seller/products' => 'seller',
    'seller/add_product' => 'seller',
    'seller/edit_product' => 'seller',
    'seller/orders' => 'seller',
    'seller/report' => 'seller',
    'seller/reviews' => 'seller',  // 🔥 TAMBAHAN
    
    'admin/dashboard' => 'admin',
    'admin/users' => 'admin',
    'admin/categories' => 'admin',
    'admin/payments' => 'admin',
    'admin/reports' => 'admin',
    'admin/email_logs' => 'admin',
];

// Public pages (no login required)
$public_pages = ['home', 'login', 'register', 'logout'];

// ============================================
// 7. VALIDASI: PAGE ADA DI WHITELIST?
// ============================================

if (!in_array($page, $allowed_pages)) {
    $page = '404';
    $view_file = __DIR__ . '/../pages/404.php';
} else {
    $view_file = __DIR__ . '/../pages/' . $page . '.php';
}

// ============================================
// 8. CEK AKSES PER ROLE
// ============================================

$is_logged_in = isLoggedIn();
$user_role = getRole();

// Jika halaman logout, langsung proses
if ($page === 'logout') {
    require_once __DIR__ . '/../../controllers/AuthController.php';
    $auth = new AuthController();
    $auth->actionLogout();
    exit;
}

// Jika halaman butuh login (bukan public)
if (!in_array($page, $public_pages)) {
    if (!$is_logged_in) {
        setFlash('error', 'Silakan login terlebih dahulu');
        header('Location: index.php?page=login');
        exit;
    }
    
    if (isset($page_roles[$page]) && $user_role !== $page_roles[$page]) {
        setFlash('error', 'Anda tidak memiliki akses ke halaman ini');
        header('Location: index.php?page=home');
        exit;
    }
}

// Jika sudah login dan akses login/register, redirect ke dashboard
if ($is_logged_in && in_array($page, ['login', 'register'])) {
    $dashboardMap = [
        'admin' => 'admin/dashboard',
        'seller' => 'seller/dashboard',
        'buyer' => 'buyer/dashboard',
    ];
    $target = $dashboardMap[$user_role] ?? 'home';
    header('Location: index.php?page=' . $target);
    exit;
}

// ============================================
// 9. SET VARIABLE UNTUK VIEW
// ============================================

$page_title = ucfirst(str_replace('/', ' - ', $page));
$active_page = $page;

// ============================================
// 10. INCLUDE HEADER
// ============================================

require_once __DIR__ . '/../partials/header.php';

// ============================================
// 11. TAMPILKAN FLASH MESSAGE
// ============================================

displayFlash();

// ============================================
// 12. INCLUDE HALAMAN YANG DIMINTA
// ============================================

if (file_exists($view_file)) {
    require_once $view_file;
} else {
    require_once __DIR__ . '/../pages/404.php';
}

// ============================================
// 13. INCLUDE FOOTER
// ============================================

require_once __DIR__ . '/../partials/footer.php';