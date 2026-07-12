<?php
// Lokasi: src/controllers/AdminController.php
// ============================================
// ADMIN CONTROLLER - DASHBOARD & USER MANAGEMENT
// ============================================

require_once __DIR__ . '/../config/config.php';
require_once CONFIG_PATH . 'database.php';
require_once CONFIG_PATH . 'session.php';
require_once HELPER_PATH . 'db_helper.php';
require_once HELPER_PATH . 'sanitize_helper.php';
require_once HELPER_PATH . 'email_helper.php';

class AdminController {
    private $db;
    
    public function __construct() {
        global $koneksi;
        $this->db = $koneksi;
    }
    
    // ============================================
    // DASHBOARD STATISTICS
    // ============================================
    
    public function actionGetDashboardStats() {
        $stats = [];
        
        $result = db_fetch_one($this->db, "SELECT COUNT(*) as total FROM users");
        $stats['total_users'] = $result['total'] ?? 0;
        
        $result = db_fetch_one($this->db, "SELECT COUNT(*) as total FROM products WHERE status = 'available'");
        $stats['total_products'] = $result['total'] ?? 0;
        
        $result = db_fetch_one(
            $this->db,
            "SELECT COUNT(*) as total FROM orders WHERE DATE(created_at) = CURDATE()"
        );
        $stats['today_orders'] = $result['total'] ?? 0;
        
        $result = db_fetch_one(
            $this->db,
            "SELECT COUNT(*) as total FROM payments WHERE status = 'pending'"
        );
        $stats['pending_payments'] = $result['total'] ?? 0;
        
        return $stats;
    }
    
    public function actionGetMonthlyOrders() {
        return db_fetch_all(
            $this->db,
            "SELECT 
                DATE_FORMAT(created_at, '%Y-%m') as month,
                COUNT(*) as total,
                MONTHNAME(created_at) as month_name,
                YEAR(created_at) as year
             FROM orders 
             WHERE created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
             GROUP BY DATE_FORMAT(created_at, '%Y-%m')
             ORDER BY month ASC"
        );
    }
    
    // ============================================
    // USER MANAGEMENT
    // ============================================
    
    /**
     * Get users with admin on top, then seller, then buyer
     */
    public function actionGetUsers($role = 'all') {
        if ($role === 'all') {
            // 🔥 Admin di atas, lalu seller, lalu buyer, lalu berdasarkan id
            return db_fetch_all(
                $this->db,
                "SELECT * FROM users ORDER BY 
                    CASE role 
                        WHEN 'admin' THEN 1 
                        WHEN 'seller' THEN 2 
                        WHEN 'buyer' THEN 3 
                        ELSE 4 
                    END, id ASC"
            );
        }
        return db_fetch_all(
            $this->db,
            "SELECT * FROM users WHERE role = ? ORDER BY id DESC",
            [$role],
            's'
        );
    }
    
    public function actionDeleteUser() {
        if (!isset($_POST['csrf_token']) || !validateCSRFToken($_POST['csrf_token'])) {
            setFlash('error', 'Token keamanan tidak valid.');
            header('Location: index.php?page=admin/users');
            exit;
        }
        
        $user_id = isset($_POST['user_id']) ? (int)$_POST['user_id'] : 0;
        
        if ($user_id <= 0) {
            setFlash('error', 'User tidak valid.');
            header('Location: index.php?page=admin/users');
            exit;
        }
        
        $user = db_fetch_one(
            $this->db,
            "SELECT role FROM users WHERE id = ?",
            [$user_id],
            'i'
        );
        
        if (!$user) {
            setFlash('error', 'User tidak ditemukan.');
            header('Location: index.php?page=admin/users');
            exit;
        }
        
        if ($user['role'] === 'admin') {
            setFlash('error', 'Tidak dapat menghapus akun admin.');
            header('Location: index.php?page=admin/users');
            exit;
        }
        
        $affected = db_execute(
            $this->db,
            "DELETE FROM users WHERE id = ?",
            [$user_id],
            'i'
        );
        
        if ($affected > 0) {
            setFlash('success', 'User berhasil dihapus.');
        } else {
            setFlash('error', 'Gagal menghapus user.');
        }
        
        header('Location: index.php?page=admin/users');
        exit;
    }
    
    // ============================================
    // PAYMENT MANAGEMENT
    // ============================================
    
    public function actionGetPendingPayments() {
        return db_fetch_all(
            $this->db,
            "SELECT p.*, u.name as buyer_name, o.total_amount 
             FROM payments p
             JOIN orders o ON p.order_id = o.id
             JOIN users u ON o.buyer_id = u.id
             WHERE p.status = 'pending'
             ORDER BY p.id DESC"
        );
    }
    
    public function actionVerifyPayment($payment_id) {
        // 1. Update status pembayaran
        $result1 = db_execute(
            $this->db,
            "UPDATE payments SET status = 'verified' WHERE id = ?",
            [$payment_id],
            'i'
        );
        
        if (!$result1) return false;
        
        // 2. Ambil Order ID
        $payment = db_fetch_one(
            $this->db,
            "SELECT order_id FROM payments WHERE id = ?",
            [$payment_id],
            'i'
        );
        
        if (!$payment) return false;
        $order_id = $payment['order_id'];
        
        // 3. Ambil data order
        $order = db_fetch_one(
            $this->db,
            "SELECT buyer_id, total_amount FROM orders WHERE id = ?",
            [$order_id],
            'i'
        );
        
        if (!$order) return false;
        $buyer_id = $order['buyer_id'];
        
        // 4. Ambil seller dari produk di order
        $seller = db_fetch_one(
            $this->db,
            "SELECT DISTINCT u.id, u.name, u.email 
             FROM users u
             JOIN products p ON u.id = p.seller_id
             JOIN order_items oi ON p.id = oi.product_id
             WHERE oi.order_id = ? LIMIT 1",
            [$order_id],
            'i'
        );
        
        // 5. Update status order
        db_execute(
            $this->db,
            "UPDATE orders SET status = 'paid' WHERE id = ?",
            [$order_id],
            'i'
        );
        
        // 6. Update status produk menjadi sold
        $order_items = db_fetch_all(
            $this->db,
            "SELECT product_id, quantity FROM order_items WHERE order_id = ?",
            [$order_id],
            'i'
        );
        
        foreach ($order_items as $item) {
            $stock_now = db_fetch_one(
                $this->db,
                "SELECT stock FROM products WHERE id = ?",
                [$item['product_id']],
                'i'
            );
            
            if ($stock_now && $stock_now['stock'] <= 0) {
                db_execute(
                    $this->db,
                    "UPDATE products SET status = 'sold' WHERE id = ?",
                    [$item['product_id']],
                    'i'
                );
            }
        }
        
        // 7. Notifikasi ke Pembeli
        $message = "Pembayaran untuk Order #$order_id telah diverifikasi. Pesanan sedang diproses.";
        db_insert(
            $this->db,
            "INSERT INTO notifications (user_id, message) VALUES (?, ?)",
            [$buyer_id, $message],
            'is'
        );
        
        // 8. Notifikasi ke Seller
        if ($seller) {
            $seller_message = "Ada pesanan baru (#$order_id) yang sudah dibayar dan siap diproses!";
            db_insert(
                $this->db,
                "INSERT INTO notifications (user_id, message) VALUES (?, ?)",
                [$seller['id'], $seller_message],
                'is'
            );
        }
        
        // 9. Email log - Payment Verified
        try {
            $buyer = db_fetch_one(
                $this->db,
                "SELECT name, email FROM users WHERE id = ?",
                [$buyer_id],
                'i'
            );
            
            if ($buyer) {
                emailPaymentVerified($this->db, $buyer['email'], $buyer['name'], $order_id);
            }
        } catch (Exception $e) {
            if (defined('DEBUG_MODE') && DEBUG_MODE) {
                error_log('Email Log Error: ' . $e->getMessage());
            }
        }
        
        return true;
    }
    
    public function actionRejectPayment($payment_id) {
        // 1. Update status pembayaran
        $result1 = db_execute(
            $this->db,
            "UPDATE payments SET status = 'rejected' WHERE id = ?",
            [$payment_id],
            'i'
        );
        
        if (!$result1) return false;
        
        // 2. Ambil Order ID
        $payment = db_fetch_one(
            $this->db,
            "SELECT order_id FROM payments WHERE id = ?",
            [$payment_id],
            'i'
        );
        
        if (!$payment) return false;
        $order_id = $payment['order_id'];
        
        // 3. Ambil data order
        $order = db_fetch_one(
            $this->db,
            "SELECT buyer_id FROM orders WHERE id = ?",
            [$order_id],
            'i'
        );
        
        if (!$order) return false;
        $buyer_id = $order['buyer_id'];
        
        // 4. Update status order
        db_execute(
            $this->db,
            "UPDATE orders SET status = 'pending' WHERE id = ?",
            [$order_id],
            'i'
        );
        
        // 5. Notifikasi ke Pembeli
        $message = "Pembayaran untuk Order #$order_id ditolak. Silakan upload ulang bukti pembayaran yang valid.";
        db_insert(
            $this->db,
            "INSERT INTO notifications (user_id, message) VALUES (?, ?)",
            [$buyer_id, $message],
            'is'
        );
        
        return true;
    }
    
    // ============================================
    // CATEGORY MANAGEMENT
    // ============================================
    
    /**
     * Get categories with count of available products only
     * @return array
     */
    public function actionGetCategories() {
        return db_fetch_all(
            $this->db,
            "SELECT c.*, COUNT(p.id) as product_count 
             FROM categories c
             LEFT JOIN products p ON c.id = p.category_id AND p.status = 'available'
             GROUP BY c.id
             ORDER BY c.name ASC"
        );
    }
    
    public function actionAddCategory($name, $description = '') {
        $name = sanitizeString($name);
        if (empty($name)) return 0;
        
        $existing = db_fetch_one(
            $this->db,
            "SELECT id FROM categories WHERE name = ?",
            [$name],
            's'
        );
        
        if ($existing) {
            return -1;
        }
        
        return db_insert(
            $this->db,
            "INSERT INTO categories (name, description) VALUES (?, ?)",
            [$name, $description],
            'ss'
        );
    }
    
    public function actionDeleteCategory($id) {
        // Cek apakah kategori masih dipakai oleh produk aktif
        $used = db_fetch_one(
            $this->db,
            "SELECT COUNT(*) as total FROM products WHERE category_id = ? AND status = 'available'",
            [$id],
            'i'
        );
        
        if ($used && $used['total'] > 0) {
            return -1;
        }
        
        $affected = db_execute(
            $this->db,
            "DELETE FROM categories WHERE id = ?",
            [$id],
            'i'
        );
        
        return $affected > 0;
    }
    
    // ============================================
    // REPORTS & ANALYTICS
    // ============================================
    
    /**
     * Get report data with filter by month/year
     * @param int $month
     * @param int $year
     * @return array
     */
    public function actionGetReports($month, $year) {
        return db_fetch_all(
            $this->db,
            "SELECT 
                o.id as order_id,
                o.created_at,
                o.total_amount,
                u.name as buyer_name,
                p.name as product_name,
                oi.quantity,
                seller.name as seller_name
             FROM orders o
             JOIN order_items oi ON o.id = oi.order_id
             JOIN products p ON oi.product_id = p.id
             JOIN users u ON o.buyer_id = u.id
             JOIN users seller ON p.seller_id = seller.id
             WHERE o.status = 'completed' 
             AND MONTH(o.created_at) = ? AND YEAR(o.created_at) = ?
             ORDER BY o.id DESC
             LIMIT 100",
            [$month, $year],
            'ii'
        );
    }
    
    /**
     * Get revenue per week for bar chart
     * @param int $month
     * @param int $year
     * @return array
     */
    public function actionGetRevenueByWeek($month, $year) {
        return db_fetch_all(
            $this->db,
            "SELECT 
                WEEK(created_at, 1) as week_number,
                SUM(total_amount) as total
             FROM orders 
             WHERE status = 'completed' 
             AND MONTH(created_at) = ? AND YEAR(created_at) = ?
             GROUP BY WEEK(created_at, 1)
             ORDER BY week_number ASC",
            [$month, $year],
            'ii'
        );
    }
    
    /**
     * Get category distribution for pie chart
     * @param int $month
     * @param int $year
     * @return array
     */
    public function actionGetCategoryDistribution($month, $year) {
        return db_fetch_all(
            $this->db,
            "SELECT c.name as category_name, COUNT(oi.id) as total_sold
             FROM order_items oi
             JOIN products p ON oi.product_id = p.id
             JOIN categories c ON p.category_id = c.id
             JOIN orders o ON oi.order_id = o.id
             WHERE o.status = 'completed' 
             AND MONTH(o.created_at) = ? AND YEAR(o.created_at) = ?
             GROUP BY p.category_id
             ORDER BY total_sold DESC",
            [$month, $year],
            'ii'
        );
    }
    
    /**
     * Get report statistics
     * @param int $month
     * @param int $year
     * @return array
     */
    public function actionGetReportStats($month, $year) {
        $stats = [];
        
        // Total Transaksi
        $result = db_fetch_one(
            $this->db,
            "SELECT COUNT(*) as total FROM orders 
             WHERE status = 'completed' 
             AND MONTH(created_at) = ? AND YEAR(created_at) = ?",
            [$month, $year],
            'ii'
        );
        $stats['total_transactions'] = $result['total'] ?? 0;
        
        // Total Revenue
        $result = db_fetch_one(
            $this->db,
            "SELECT SUM(total_amount) as total FROM orders 
             WHERE status = 'completed' 
             AND MONTH(created_at) = ? AND YEAR(created_at) = ?",
            [$month, $year],
            'ii'
        );
        $stats['total_revenue'] = $result['total'] ?? 0;
        
        // Produk Terlaris
        $result = db_fetch_one(
            $this->db,
            "SELECT p.name as product_name, SUM(oi.quantity) as total_sold
             FROM order_items oi
             JOIN products p ON oi.product_id = p.id
             JOIN orders o ON oi.order_id = o.id
             WHERE o.status = 'completed' 
             AND MONTH(o.created_at) = ? AND YEAR(o.created_at) = ?
             GROUP BY oi.product_id
             ORDER BY total_sold DESC
             LIMIT 1",
            [$month, $year],
            'ii'
        );
        $stats['top_product'] = $result;
        
        // Buyer Paling Aktif
        $result = db_fetch_one(
            $this->db,
            "SELECT u.name as buyer_name, COUNT(o.id) as total_orders
             FROM orders o
             JOIN users u ON o.buyer_id = u.id
             WHERE o.status = 'completed' 
             AND MONTH(o.created_at) = ? AND YEAR(o.created_at) = ?
             GROUP BY o.buyer_id
             ORDER BY total_orders DESC
             LIMIT 1",
            [$month, $year],
            'ii'
        );
        $stats['top_buyer'] = $result;
        
        return $stats;
    }
}