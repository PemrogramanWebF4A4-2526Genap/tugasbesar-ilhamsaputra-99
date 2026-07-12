<?php
// Lokasi: src/controllers/ProductController.php
// ============================================
// PRODUCT CONTROLLER - CRUD & CART
// ============================================

require_once __DIR__ . '/../config/config.php';
require_once CONFIG_PATH . 'database.php';
require_once CONFIG_PATH . 'session.php';
require_once HELPER_PATH . 'db_helper.php';
require_once HELPER_PATH . 'sanitize_helper.php';
require_once HELPER_PATH . 'email_helper.php';

class ProductController {
    private $db;
    
    public function __construct() {
        global $koneksi;
        $this->db = $koneksi;
    }
    
    // ============================================
    // GET PRODUCTS (dengan filter)
    // ============================================
    public function actionGetProducts($filters = []) {
        $sql = "SELECT p.*, u.name as seller_name, c.name as category_name 
                FROM products p 
                LEFT JOIN users u ON p.seller_id = u.id 
                LEFT JOIN categories c ON p.category_id = c.id 
                WHERE p.status = 'available'";
        
        $params = [];
        $types = '';
        
        if (!empty($filters['category'])) {
            $sql .= " AND p.category_id = ?";
            $params[] = (int)$filters['category'];
            $types .= 'i';
        }
        
        if (!empty($filters['search'])) {
            $sql .= " AND (p.name LIKE ? OR p.description LIKE ?)";
            $search = '%' . $filters['search'] . '%';
            $params[] = $search;
            $params[] = $search;
            $types .= 'ss';
        }
        
        if (!empty($filters['condition'])) {
            $sql .= " AND p.condition_status = ?";
            $params[] = $filters['condition'];
            $types .= 's';
        }
        
        if (!empty($filters['limit'])) {
            $sql .= " ORDER BY p.id DESC LIMIT ?";
            $params[] = (int)$filters['limit'];
            $types .= 'i';
        } else {
            $sql .= " ORDER BY p.id DESC";
        }
        
        return db_fetch_all($this->db, $sql, $params, $types);
    }
    
    // ============================================
    // GET PRODUCT BY ID
    // ============================================
    public function actionGetProductById($id) {
        $id = (int)$id;
        if ($id <= 0) {
            return null;
        }
        
        return db_fetch_one(
            $this->db,
            "SELECT p.*, u.name as seller_name, c.name as category_name 
             FROM products p 
             LEFT JOIN users u ON p.seller_id = u.id 
             LEFT JOIN categories c ON p.category_id = c.id 
             WHERE p.id = ? AND p.status = 'available'",
            [$id],
            'i'
        );
    }
    
    // ============================================
    // ADD TO CART
    // ============================================
    public function actionAddToCart() {
        // CSRF Validation
        if (!isset($_POST['csrf_token']) || !validateCSRFToken($_POST['csrf_token'])) {
            setFlash('error', 'Token keamanan tidak valid.');
            header('Location: index.php?page=buyer/dashboard');
            exit;
        }
        
        $user_id = getUserId();
        if (!$user_id) {
            setFlash('error', 'Silakan login terlebih dahulu.');
            header('Location: index.php?page=login');
            exit;
        }
        
        $product_id = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;
        
        if ($product_id <= 0) {
            setFlash('error', 'Produk tidak valid.');
            header('Location: index.php?page=buyer/dashboard');
            exit;
        }
        
        // Cek produk tersedia
        $product = db_fetch_one(
            $this->db,
            "SELECT id, status, stock FROM products WHERE id = ?",
            [$product_id],
            'i'
        );
        
        if (!$product || $product['status'] !== 'available') {
            setFlash('error', 'Produk tidak tersedia.');
            header('Location: index.php?page=buyer/dashboard');
            exit;
        }
        
        if ($product['stock'] <= 0) {
            setFlash('error', 'Stok produk habis!');
            header('Location: index.php?page=buyer/dashboard');
            exit;
        }
        
        // Cek apakah sudah ada di keranjang
        $existing = db_fetch_one(
            $this->db,
            "SELECT id, quantity FROM cart WHERE user_id = ? AND product_id = ?",
            [$user_id, $product_id],
            'ii'
        );
        
        if ($existing) {
            // Update quantity +1 (max stok)
            $new_qty = $existing['quantity'] + 1;
            if ($new_qty > $product['stock']) {
                $new_qty = $product['stock'];
            }
            db_execute(
                $this->db,
                "UPDATE cart SET quantity = ? WHERE id = ?",
                [$new_qty, $existing['id']],
                'ii'
            );
        } else {
            // Insert baru
            db_insert(
                $this->db,
                "INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, 1)",
                [$user_id, $product_id],
                'ii'
            );
        }
        
        setFlash('success', 'Produk berhasil ditambahkan ke keranjang!');
        
        // Redirect back
        $referer = $_SERVER['HTTP_REFERER'] ?? 'index.php?page=buyer/dashboard';
        header('Location: ' . $referer);
        exit;
    }
    
    // ============================================
    // REMOVE FROM CART
    // ============================================
    public function actionRemoveFromCart() {
        // CSRF Validation
        if (!isset($_POST['csrf_token']) || !validateCSRFToken($_POST['csrf_token'])) {
            setFlash('error', 'Token keamanan tidak valid.');
            header('Location: index.php?page=buyer/cart');
            exit;
        }
        
        $user_id = getUserId();
        if (!$user_id) {
            setFlash('error', 'Silakan login terlebih dahulu.');
            header('Location: index.php?page=login');
            exit;
        }
        
        $cart_id = isset($_POST['cart_id']) ? (int)$_POST['cart_id'] : 0;
        
        if ($cart_id <= 0) {
            setFlash('error', 'Item tidak valid.');
            header('Location: index.php?page=buyer/cart');
            exit;
        }
        
        // Pastikan item milik user ini
        $item = db_fetch_one(
            $this->db,
            "SELECT id FROM cart WHERE id = ? AND user_id = ?",
            [$cart_id, $user_id],
            'ii'
        );
        
        if (!$item) {
            setFlash('error', 'Item tidak ditemukan.');
            header('Location: index.php?page=buyer/cart');
            exit;
        }
        
        db_execute(
            $this->db,
            "DELETE FROM cart WHERE id = ?",
            [$cart_id],
            'i'
        );
        
        setFlash('success', 'Item berhasil dihapus dari keranjang.');
        header('Location: index.php?page=buyer/cart');
        exit;
    }
    
    // ============================================
    // UPDATE CART QUANTITY
    // ============================================
    public function actionUpdateCart() {
        // CSRF Validation
        if (!isset($_POST['csrf_token']) || !validateCSRFToken($_POST['csrf_token'])) {
            setFlash('error', 'Token keamanan tidak valid.');
            header('Location: index.php?page=buyer/cart');
            exit;
        }
        
        $user_id = getUserId();
        if (!$user_id) {
            setFlash('error', 'Silakan login terlebih dahulu.');
            header('Location: index.php?page=login');
            exit;
        }
        
        $cart_id = isset($_POST['cart_id']) ? (int)$_POST['cart_id'] : 0;
        $qty_action = $_POST['qty_action'] ?? '';
        
        if ($cart_id <= 0) {
            setFlash('error', 'Item tidak valid.');
            header('Location: index.php?page=buyer/cart');
            exit;
        }
        
        // Ambil quantity saat ini dan stok produk
        $item = db_fetch_one(
            $this->db,
            "SELECT cart.id, cart.quantity, products.stock 
             FROM cart 
             JOIN products ON cart.product_id = products.id 
             WHERE cart.id = ? AND cart.user_id = ?",
            [$cart_id, $user_id],
            'ii'
        );
        
        if (!$item) {
            setFlash('error', 'Item tidak ditemukan.');
            header('Location: index.php?page=buyer/cart');
            exit;
        }
        
        $new_qty = $item['quantity'];
        if ($qty_action === 'plus') {
            $new_qty++;
            if ($new_qty > $item['stock']) {
                $new_qty = $item['stock'];
            }
        } elseif ($qty_action === 'minus') {
            $new_qty--;
        } else {
            // Jika ada input number langsung
            $new_qty = isset($_POST['quantity']) ? (int)$_POST['quantity'] : $item['quantity'];
        }
        
        if ($new_qty < 1) {
            $new_qty = 1;
        }
        
        if ($new_qty > $item['stock']) {
            $new_qty = $item['stock'];
        }
        
        db_execute(
            $this->db,
            "UPDATE cart SET quantity = ? WHERE id = ?",
            [$new_qty, $cart_id],
            'ii'
        );
        
        setFlash('success', 'Jumlah item berhasil diupdate.');
        header('Location: index.php?page=buyer/cart');
        exit;
    }
    
    // ============================================
    // GET CART ITEMS
    // ============================================
    public function actionGetCartItems($user_id) {
        return db_fetch_all(
            $this->db,
            "SELECT cart.id as cart_id, cart.quantity, products.id as product_id,
                    products.name, products.price, products.image, products.condition_status
             FROM cart
             JOIN products ON cart.product_id = products.id
             WHERE cart.user_id = ?",
            [$user_id],
            'i'
        );
    }
}