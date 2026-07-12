<?php
// Lokasi: src/controllers/OrderController.php
// ============================================
// ORDER CONTROLLER - CHECKOUT & ORDER MANAGEMENT
// ============================================

require_once __DIR__ . '/../config/config.php';
require_once CONFIG_PATH . 'database.php';
require_once CONFIG_PATH . 'session.php';
require_once HELPER_PATH . 'db_helper.php';
require_once HELPER_PATH . 'sanitize_helper.php';
require_once HELPER_PATH . 'shipping_helper.php'; 

class OrderController {
    private $db;
    
    public function __construct() {
        global $koneksi;
        $this->db = $koneksi;
    }
    
    // ============================================
    // CHECKOUT - BUAT PESANAN
    // ============================================
    public function actionCheckout() {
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
        
        // Ambil & validasi data
        $receiver_name = sanitizeString($_POST['receiver_name'] ?? '');
        $phone = sanitizeString($_POST['phone'] ?? '');
        $address = sanitizeString($_POST['address'] ?? '');
        $city = sanitizeString($_POST['city'] ?? '');
        $payment_method = sanitizeString($_POST['payment_method'] ?? '');
        $client_ongkir = isset($_POST['shipping_cost']) ? (int)$_POST['shipping_cost'] : 0;
        
        if (empty($receiver_name) || empty($phone) || empty($address) || empty($city) || empty($payment_method)) {
            setFlash('error', 'Semua field wajib diisi!');
            header('Location: index.php?page=buyer/checkout');
            exit;
        }
        
        // Validasi ongkir di server
        $server_ongkir = getShippingCost($city);
        $shipping_cost = ($client_ongkir !== $server_ongkir) ? $server_ongkir : $client_ongkir;
        
        // Ambil cart items
        $cart_items = db_fetch_all(
            $this->db,
            "SELECT cart.id as cart_id, cart.quantity, products.id as product_id,
                    products.name, products.price, products.stock
             FROM cart
             JOIN products ON cart.product_id = products.id
             WHERE cart.user_id = ?",
            [$user_id],
            'i'
        );
        
        if (count($cart_items) == 0) {
            setFlash('error', 'Keranjang belanja kosong!');
            header('Location: index.php?page=buyer/dashboard');
            exit;
        }
        
        // Cek stok
        foreach ($cart_items as $item) {
            if ($item['stock'] < $item['quantity']) {
                setFlash('error', "Stok produk '{$item['name']}' tidak mencukupi! (Tersisa: {$item['stock']})");
                header('Location: index.php?page=buyer/cart');
                exit;
            }
        }
        
        // Hitung total
        $subtotal = 0;
        foreach ($cart_items as $item) {
            $subtotal += $item['price'] * $item['quantity'];
        }
        $total = $subtotal + $shipping_cost;
        
        // START TRANSACTION
        $this->db->begin_transaction();
        
        try {
            // 1. INSERT ke orders
            $order_id = db_insert(
                $this->db,
                "INSERT INTO orders (buyer_id, total_amount, shipping_cost, shipping_address, receiver_name, phone, city, payment_method, status) 
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending')",
                [$user_id, $total, $shipping_cost, $address, $receiver_name, $phone, $city, $payment_method],
                'iddsssss'
            );
            
            if (!$order_id) {
                throw new Exception('Gagal membuat pesanan.');
            }
            
            // 2. INSERT order_items & auto update stok
            foreach ($cart_items as $item) {
                db_insert(
                    $this->db,
                    "INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)",
                    [$order_id, $item['product_id'], $item['quantity'], $item['price']],
                    'iiid'
                );
                
                // 🔥 UPDATE STOK (TAPI JANGAN UBAH STATUS KE SOLD)
                db_execute(
                    $this->db,
                    "UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?",
                    [$item['quantity'], $item['product_id'], $item['quantity']],
                    'iii'
                );
                
                // 🔥 HAPUS KODE YANG MENGUBAH STATUS PRODUK MENJADI SOLD DI SINI!
                // Status produk hanya berubah saat admin verifikasi pembayaran
            }
            
            // 3. Kosongkan keranjang
            db_execute(
                $this->db,
                "DELETE FROM cart WHERE user_id = ?",
                [$user_id],
                'i'
            );
            
            // 4. Notifikasi ke user
            $message = "Pesanan #$order_id berhasil dibuat. Total: Rp " . number_format($total, 0, ',', '.');
            db_insert(
                $this->db,
                "INSERT INTO notifications (user_id, message) VALUES (?, ?)",
                [$user_id, $message],
                'is'
            );
            
            $this->db->commit();
            
            setFlash('success', 'Pesanan berhasil dibuat! Silakan lakukan pembayaran.');
            header('Location: index.php?page=buyer/payment&order_id=' . $order_id);
            exit;
            
        } catch (Exception $e) {
            $this->db->rollback();
            setFlash('error', 'Gagal membuat pesanan: ' . $e->getMessage());
            header('Location: index.php?page=buyer/cart');
            exit;
        }
    }
    
    // ============================================
    // CONFIRM RECEIVED
    // ============================================
    public function actionConfirmReceived() {
        // CSRF Validation
        if (!isset($_POST['csrf_token']) || !validateCSRFToken($_POST['csrf_token'])) {
            setFlash('error', 'Token keamanan tidak valid.');
            header('Location: index.php?page=buyer/orders');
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
            header('Location: index.php?page=buyer/orders');
            exit;
        }
        
        $order = db_fetch_one(
            $this->db,
            "SELECT id, status, total_amount FROM orders WHERE id = ? AND buyer_id = ?",
            [$order_id, $user_id],
            'ii'
        );
        
        if (!$order) {
            setFlash('error', 'Order tidak ditemukan.');
            header('Location: index.php?page=buyer/orders');
            exit;
        }
        
        if ($order['status'] !== 'shipped') {
            setFlash('error', 'Order belum dikirim.');
            header('Location: index.php?page=buyer/orders');
            exit;
        }
        
        db_execute(
            $this->db,
            "UPDATE orders SET status = 'completed' WHERE id = ?",
            [$order_id],
            'i'
        );
        
        setFlash('success', 'Barang telah diterima. Terima kasih!');
        header('Location: index.php?page=buyer/orders');
        exit;
    }
    
    // ============================================
    // CANCEL ORDER
    // ============================================
    public function actionCancelOrder() {
        // CSRF Validation
        if (!isset($_POST['csrf_token']) || !validateCSRFToken($_POST['csrf_token'])) {
            setFlash('error', 'Token keamanan tidak valid.');
            header('Location: index.php?page=buyer/orders');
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
            header('Location: index.php?page=buyer/orders');
            exit;
        }
        
        $order = db_fetch_one(
            $this->db,
            "SELECT id, status FROM orders WHERE id = ? AND buyer_id = ? AND status = 'pending'",
            [$order_id, $user_id],
            'ii'
        );
        
        if (!$order) {
            setFlash('error', 'Order tidak ditemukan atau tidak bisa dibatalkan.');
            header('Location: index.php?page=buyer/orders');
            exit;
        }
        
        $this->db->begin_transaction();
        
        try {
            $items = db_fetch_all(
                $this->db,
                "SELECT product_id, quantity FROM order_items WHERE order_id = ?",
                [$order_id],
                'i'
            );
            
            foreach ($items as $item) {
                db_execute(
                    $this->db,
                    "UPDATE products SET stock = stock + ? WHERE id = ?",
                    [$item['quantity'], $item['product_id']],
                    'ii'
                );
                
                // Hanya ubah status jika stok > 0
                $stock_now = db_fetch_one(
                    $this->db,
                    "SELECT stock FROM products WHERE id = ?",
                    [$item['product_id']],
                    'i'
                );
                if ($stock_now && $stock_now['stock'] > 0) {
                    db_execute(
                        $this->db,
                        "UPDATE products SET status = 'available' WHERE id = ?",
                        [$item['product_id']],
                        'i'
                    );
                }
            }
            
            db_execute(
                $this->db,
                "UPDATE orders SET status = 'cancelled' WHERE id = ?",
                [$order_id],
                'i'
            );
            
            $this->db->commit();
            
            setFlash('success', 'Pesanan berhasil dibatalkan. Stok telah dikembalikan.');
            header('Location: index.php?page=buyer/orders');
            exit;
            
        } catch (Exception $e) {
            $this->db->rollback();
            setFlash('error', 'Gagal membatalkan pesanan: ' . $e->getMessage());
            header('Location: index.php?page=buyer/orders');
            exit;
        }
    }
    
    // ============================================
    // GET ORDERS BY USER
    // ============================================
    public function getOrdersByUser($user_id) {
        return db_fetch_all(
            $this->db,
            "SELECT * FROM orders WHERE buyer_id = ? ORDER BY id DESC",
            [$user_id],
            'i'
        );
    }
    
    // ============================================
    // GET ORDER DETAIL
    // ============================================
    public function getOrderDetail($order_id, $user_id) {
        $order = db_fetch_one(
            $this->db,
            "SELECT * FROM orders WHERE id = ? AND buyer_id = ?",
            [$order_id, $user_id],
            'ii'
        );
        
        if (!$order) return null;
        
        $items = db_fetch_all(
            $this->db,
            "SELECT oi.*, p.name, p.image 
             FROM order_items oi
             JOIN products p ON oi.product_id = p.id
             WHERE oi.order_id = ?",
            [$order_id],
            'i'
        );
        
        $order['items'] = $items;
        return $order;
    }
    
    // ============================================
    // UPDATE ORDER STATUS
    // ============================================
    public function updateStatus($order_id, $status) {
        $allowed_status = ['pending', 'paid', 'processing', 'shipped', 'completed', 'cancelled'];
        if (!in_array($status, $allowed_status)) {
            return false;
        }
        
        return db_execute(
            $this->db,
            "UPDATE orders SET status = ? WHERE id = ?",
            [$status, $order_id],
            'si'
        ) > 0;
    }
}