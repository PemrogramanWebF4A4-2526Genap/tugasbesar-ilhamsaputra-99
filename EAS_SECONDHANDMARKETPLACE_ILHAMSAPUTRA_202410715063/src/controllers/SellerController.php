<?php
// Lokasi: src/controllers/SellerController.php
// ============================================
// SELLER CONTROLLER - CRUD PRODUK & ORDER
// ============================================

require_once __DIR__ . '/../config/config.php';
require_once CONFIG_PATH . 'database.php';
require_once CONFIG_PATH . 'session.php';
require_once HELPER_PATH . 'db_helper.php';
require_once HELPER_PATH . 'sanitize_helper.php';
require_once HELPER_PATH . 'email_helper.php';

class SellerController {
    private $db;
    
    public function __construct() {
        global $koneksi;
        $this->db = $koneksi;
    }
    
    // ============================================
    // ADD PRODUCT
    // ============================================
    public function actionAddProduct() {
        // CSRF Validation
        if (!isset($_POST['csrf_token']) || !validateCSRFToken($_POST['csrf_token'])) {
            setFlash('error', 'Token keamanan tidak valid.');
            header('Location: index.php?page=seller/add_product');
            exit;
        }
        
        $user_id = getUserId();
        if (!$user_id) {
            setFlash('error', 'Silakan login terlebih dahulu.');
            header('Location: index.php?page=login');
            exit;
        }
        
        $name = sanitizeString($_POST['name'] ?? '');
        $category_id = (int)($_POST['category_id'] ?? 0);
        $price = (float)($_POST['price'] ?? 0);
        $stock = (int)($_POST['stock'] ?? 0);
        $condition_status = $_POST['condition_status'] ?? 'used';
        $condition_note = sanitizeString($_POST['condition_note'] ?? '');
        $description = sanitizeString($_POST['description'] ?? '');
        
        if (empty($name) || $category_id <= 0 || $price <= 0 || $stock <= 0) {
            setFlash('error', 'Semua field wajib diisi dengan benar!');
            header('Location: index.php?page=seller/add_product');
            exit;
        }
        
        if (!isset($_FILES['image']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
            setFlash('error', 'Silakan pilih gambar produk.');
            header('Location: index.php?page=seller/add_product');
            exit;
        }
        
        $file = $_FILES['image'];
        $file_ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowed_ext = ['jpg', 'jpeg', 'png'];
        
        if (!in_array($file_ext, $allowed_ext)) {
            setFlash('error', 'Format gambar tidak didukung. Gunakan JPG atau PNG.');
            header('Location: index.php?page=seller/add_product');
            exit;
        }
        
        if ($file['size'] > 2 * 1024 * 1024) {
            setFlash('error', 'Ukuran gambar maksimal 2MB.');
            header('Location: index.php?page=seller/add_product');
            exit;
        }
        
        $upload_dir = PRODUCT_IMAGE_PATH;
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        $new_filename = 'product_' . time() . '_' . uniqid() . '.' . $file_ext;
        $upload_path = $upload_dir . $new_filename;
        
        if (!move_uploaded_file($file['tmp_name'], $upload_path)) {
            setFlash('error', 'Gagal mengupload gambar.');
            header('Location: index.php?page=seller/add_product');
            exit;
        }
        
        $insertId = db_insert(
            $this->db,
            "INSERT INTO products (seller_id, category_id, name, description, price, stock, 
                                   image, condition_status, condition_note, status) 
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'available')",
            [$user_id, $category_id, $name, $description, $price, $stock, 
             $new_filename, $condition_status, $condition_note],
            'iissdisss'
        );
        
        if ($insertId > 0) {
            setFlash('success', 'Produk berhasil ditambahkan!');
            header('Location: index.php?page=seller/products');
            exit;
        } else {
            @unlink($upload_path);
            setFlash('error', 'Gagal menyimpan produk.');
            header('Location: index.php?page=seller/add_product');
            exit;
        }
    }
    
    // ============================================
    // EDIT PRODUCT (DENGAN VALIDASI SOLD)
    // ============================================
    public function actionEditProduct() {
        // CSRF Validation
        if (!isset($_POST['csrf_token']) || !validateCSRFToken($_POST['csrf_token'])) {
            setFlash('error', 'Token keamanan tidak valid.');
            header('Location: index.php?page=seller/products');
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
            header('Location: index.php?page=seller/products');
            exit;
        }
        
        // 🔥 AMBIL STATUS PRODUK
        $product = db_fetch_one(
            $this->db,
            "SELECT image, status FROM products WHERE id = ? AND seller_id = ?",
            [$product_id, $user_id],
            'ii'
        );
        
        if (!$product) {
            setFlash('error', 'Produk tidak ditemukan atau bukan milik Anda.');
            header('Location: index.php?page=seller/products');
            exit;
        }
        
        // 🔥 CEK APAKAH PRODUK SUDAH TERJUAL
        if ($product['status'] === 'sold') {
            setFlash('error', 'Produk sudah terjual, tidak dapat diedit.');
            header('Location: index.php?page=seller/products');
            exit;
        }
        
        $name = sanitizeString($_POST['name'] ?? '');
        $category_id = (int)($_POST['category_id'] ?? 0);
        $price = (float)($_POST['price'] ?? 0);
        $stock = (int)($_POST['stock'] ?? 0);
        $condition_status = $_POST['condition_status'] ?? 'used';
        $condition_note = sanitizeString($_POST['condition_note'] ?? '');
        $description = sanitizeString($_POST['description'] ?? '');
        
        if (empty($name) || $category_id <= 0 || $price <= 0 || $stock <= 0) {
            setFlash('error', 'Semua field wajib diisi dengan benar!');
            header('Location: index.php?page=seller/edit_product&id=' . $product_id);
            exit;
        }
        
        $image_filename = $product['image'];
        
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['image'];
            $file_ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            $allowed_ext = ['jpg', 'jpeg', 'png'];
            
            if (!in_array($file_ext, $allowed_ext)) {
                setFlash('error', 'Format gambar tidak didukung.');
                header('Location: index.php?page=seller/edit_product&id=' . $product_id);
                exit;
            }
            
            if ($file['size'] > 2 * 1024 * 1024) {
                setFlash('error', 'Ukuran gambar maksimal 2MB.');
                header('Location: index.php?page=seller/edit_product&id=' . $product_id);
                exit;
            }
            
            $upload_dir = PRODUCT_IMAGE_PATH;
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $new_filename = 'product_' . time() . '_' . uniqid() . '.' . $file_ext;
            $upload_path = $upload_dir . $new_filename;
            
            if (move_uploaded_file($file['tmp_name'], $upload_path)) {
                if (!empty($product['image']) && $product['image'] != 'default.jpg') {
                    @unlink($upload_dir . $product['image']);
                }
                $image_filename = $new_filename;
            } else {
                setFlash('error', 'Gagal mengupload gambar baru.');
                header('Location: index.php?page=seller/edit_product&id=' . $product_id);
                exit;
            }
        }
        
        db_execute(
            $this->db,
            "UPDATE products 
             SET category_id = ?, name = ?, description = ?, price = ?, stock = ?,
                 condition_status = ?, condition_note = ?, image = ?
             WHERE id = ? AND seller_id = ?",
            [$category_id, $name, $description, $price, $stock, 
             $condition_status, $condition_note, $image_filename, $product_id, $user_id],
            'issdisssii'
        );
        
        setFlash('success', 'Produk berhasil diperbarui!');
        header('Location: index.php?page=seller/products');
        exit;
    }
    
    // ============================================
    // DELETE PRODUCT (DENGAN VALIDASI SOLD)
    // ============================================
    public function actionDeleteProduct() {
        // CSRF Validation
        if (!isset($_POST['csrf_token']) || !validateCSRFToken($_POST['csrf_token'])) {
            setFlash('error', 'Token keamanan tidak valid.');
            header('Location: index.php?page=seller/products');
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
            header('Location: index.php?page=seller/products');
            exit;
        }
        
        // 🔥 AMBIL STATUS PRODUK
        $product = db_fetch_one(
            $this->db,
            "SELECT image, status FROM products WHERE id = ? AND seller_id = ?",
            [$product_id, $user_id],
            'ii'
        );
        
        if (!$product) {
            setFlash('error', 'Produk tidak ditemukan atau bukan milik Anda.');
            header('Location: index.php?page=seller/products');
            exit;
        }
        
        // 🔥 CEK APAKAH PRODUK SUDAH TERJUAL
        if ($product['status'] === 'sold') {
            setFlash('error', 'Produk sudah terjual, tidak dapat dihapus.');
            header('Location: index.php?page=seller/products');
            exit;
        }
        
        if (!empty($product['image']) && $product['image'] != 'default.jpg') {
            @unlink(PRODUCT_IMAGE_PATH . $product['image']);
        }
        
        db_execute(
            $this->db,
            "DELETE FROM products WHERE id = ? AND seller_id = ?",
            [$product_id, $user_id],
            'ii'
        );
        
        setFlash('success', 'Produk berhasil dihapus!');
        header('Location: index.php?page=seller/products');
        exit;
    }
    
    // ============================================
    // PROCESS ORDER
    // ============================================
    public function actionProcessOrder() {
        // CSRF Validation
        if (!isset($_POST['csrf_token']) || !validateCSRFToken($_POST['csrf_token'])) {
            setFlash('error', 'Token keamanan tidak valid.');
            header('Location: index.php?page=seller/orders');
            exit;
        }
        
        $user_id = getUserId();
        if (!$user_id) {
            setFlash('error', 'Silakan login terlebih dahulu.');
            header('Location: index.php?page=login');
            exit;
        }
        
        $order_id = isset($_POST['order_id']) ? (int)$_POST['order_id'] : 0;
        
        if ($order_id <= 0) {
            setFlash('error', 'Order tidak valid.');
            header('Location: index.php?page=seller/orders');
            exit;
        }
        
        $check = db_fetch_one(
            $this->db,
            "SELECT o.id 
             FROM orders o
             JOIN order_items oi ON o.id = oi.order_id
             JOIN products p ON oi.product_id = p.id
             WHERE o.id = ? AND p.seller_id = ? AND o.status = 'paid'
             LIMIT 1",
            [$order_id, $user_id],
            'ii'
        );
        
        if (!$check) {
            setFlash('error', 'Order tidak valid atau bukan milik Anda.');
            header('Location: index.php?page=seller/orders');
            exit;
        }
        
        db_execute(
            $this->db,
            "UPDATE orders SET status = 'processing' WHERE id = ?",
            [$order_id],
            'i'
        );
        
        setFlash('success', 'Pesanan berhasil diproses.');
        header('Location: index.php?page=seller/orders');
        exit;
    }
    
    // ============================================
    // SHIP ORDER
    // ============================================
    public function actionShipOrder() {
        // CSRF Validation
        if (!isset($_POST['csrf_token']) || !validateCSRFToken($_POST['csrf_token'])) {
            setFlash('error', 'Token keamanan tidak valid.');
            header('Location: index.php?page=seller/orders');
            exit;
        }
        
        $user_id = getUserId();
        if (!$user_id) {
            setFlash('error', 'Silakan login terlebih dahulu.');
            header('Location: index.php?page=login');
            exit;
        }
        
        $order_id = isset($_POST['order_id']) ? (int)$_POST['order_id'] : 0;
        $shipper_name = sanitizeString($_POST['shipper_name'] ?? '');
        $resi_number = sanitizeString($_POST['resi_number'] ?? '');
        
        if ($order_id <= 0 || empty($shipper_name) || empty($resi_number)) {
            setFlash('error', 'Semua field wajib diisi!');
            header('Location: index.php?page=seller/orders');
            exit;
        }
        
        $check = db_fetch_one(
            $this->db,
            "SELECT o.id, o.buyer_id 
             FROM orders o
             JOIN order_items oi ON o.id = oi.order_id
             JOIN products p ON oi.product_id = p.id
             WHERE o.id = ? AND p.seller_id = ? AND o.status = 'processing'
             LIMIT 1",
            [$order_id, $user_id],
            'ii'
        );
        
        if (!$check) {
            setFlash('error', 'Order tidak valid atau bukan milik Anda.');
            header('Location: index.php?page=seller/orders');
            exit;
        }
        
        $buyer_id = $check['buyer_id'];
        
        db_execute(
            $this->db,
            "UPDATE orders 
             SET status = 'shipped', 
                 shipper_name = ?, 
                 resi_number = ?,
                 shipped_at = NOW()
             WHERE id = ?",
            [$shipper_name, $resi_number, $order_id],
            'ssi'
        );
        
        // Notifikasi ke buyer
        $message = "Pesanan #{$order_id} telah dikirim via {$shipper_name}. No. Resi: {$resi_number}";
        db_insert(
            $this->db,
            "INSERT INTO notifications (user_id, message) VALUES (?, ?)",
            [$buyer_id, $message],
            'is'
        );
        
        // Email log - Order Shipped
        try {
            $buyer = db_fetch_one(
                $this->db,
                "SELECT name, email FROM users WHERE id = ?",
                [$buyer_id],
                'i'
            );
            if ($buyer) {
                emailOrderShipped($this->db, $buyer['email'], $buyer['name'], $order_id, $resi_number, $shipper_name);
            }
        } catch (Exception $e) {
            if (defined('DEBUG_MODE') && DEBUG_MODE) {
                error_log('Email Log Error: ' . $e->getMessage());
            }
        }
        
        setFlash('success', 'Pesanan berhasil dikirim! Pembeli telah dinotifikasi.');
        header('Location: index.php?page=seller/orders');
        exit;
    }
    
    // ============================================
    // GET PRODUCTS BY SELLER
    // ============================================
    public function getProductsBySeller($user_id) {
        return db_fetch_all(
            $this->db,
            "SELECT p.*, c.name as category_name 
             FROM products p
             LEFT JOIN categories c ON p.category_id = c.id
             WHERE p.seller_id = ?
             ORDER BY p.id DESC",
            [$user_id],
            'i'
        );
    }
}