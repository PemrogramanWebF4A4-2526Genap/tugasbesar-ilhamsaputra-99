<?php
// Lokasi: src/automation/OrderStatusUpdater.php
// ============================================
// ORDER STATUS UPDATER - POOR MAN'S CRON
// ============================================

require_once __DIR__ . '/../config/config.php';
require_once CONFIG_PATH . 'database.php';
require_once HELPER_PATH . 'db_helper.php';

/**
 * Auto cancel unpaid orders > 24 jam
 * Kembalikan stok produk
 * 
 * @param mysqli $conn Koneksi database
 * @return int Jumlah order yang dicancel
 */
function autoExpireUnpaidOrders($conn) {
    $cancelled = 0;
    
    // Ambil order pending > 24 jam
    $stmt = $conn->prepare(
        "SELECT o.id, oi.product_id, oi.quantity 
         FROM orders o
         JOIN order_items oi ON o.id = oi.order_id
         WHERE o.status = 'pending' 
         AND o.created_at < NOW() - INTERVAL 24 HOUR"
    );
    
    if (!$stmt) {
        return 0;
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    
    $order_products = [];
    while ($row = $result->fetch_assoc()) {
        $order_products[$row['id']][] = [
            'product_id' => $row['product_id'],
            'quantity' => $row['quantity']
        ];
    }
    $stmt->close();
    
    if (empty($order_products)) {
        return 0;
    }
    
    // Mulai transaksi
    $conn->begin_transaction();
    
    try {
        // Kembalikan stok untuk setiap order
        foreach ($order_products as $order_id => $items) {
            foreach ($items as $item) {
                $stmtStock = $conn->prepare(
                    "UPDATE products SET stock = stock + ? WHERE id = ?"
                );
                $stmtStock->bind_param("ii", $item['quantity'], $item['product_id']);
                $stmtStock->execute();
                $stmtStock->close();
                
                // Update status produk
                $stmtStatus = $conn->prepare(
                    "UPDATE products SET status = 'available' WHERE id = ?"
                );
                $stmtStatus->bind_param("i", $item['product_id']);
                $stmtStatus->execute();
                $stmtStatus->close();
            }
            
            // Update order status
            $stmtOrder = $conn->prepare(
                "UPDATE orders SET status = 'cancelled' WHERE id = ?"
            );
            $stmtOrder->bind_param("i", $order_id);
            $stmtOrder->execute();
            $stmtOrder->close();
            $cancelled++;
            
            // Buat notifikasi
            $msg = "Pesanan #$order_id otomatis dibatalkan karena tidak dibayar dalam 24 jam.";
            $stmtNotif = $conn->prepare(
                "INSERT INTO notifications (user_id, message, is_read) 
                 SELECT buyer_id, ?, 0 FROM orders WHERE id = ?"
            );
            $stmtNotif->bind_param("si", $msg, $order_id);
            $stmtNotif->execute();
            $stmtNotif->close();
        }
        
        $conn->commit();
        
    } catch (Exception $e) {
        $conn->rollback();
        error_log("Auto Expire Error: " . $e->getMessage());
    }
    
    return $cancelled;
}

/**
 * Auto complete shipped orders > 7 hari tanpa konfirmasi
 * 
 * @param mysqli $conn Koneksi database
 * @return int Jumlah order yang dikomplit
 */
function autoCompleteShippedOrders($conn) {
    $completed = 0;
    
    $stmt = $conn->prepare(
        "SELECT id, buyer_id FROM orders 
         WHERE status = 'shipped' 
         AND shipped_at < NOW() - INTERVAL 7 DAY"
    );
    
    if (!$stmt) {
        return 0;
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    
    $order_ids = [];
    $buyer_ids = [];
    
    while ($row = $result->fetch_assoc()) {
        $order_ids[] = $row['id'];
        $buyer_ids[$row['id']] = $row['buyer_id'];
    }
    $stmt->close();
    
    if (empty($order_ids)) {
        return 0;
    }
    
    $conn->begin_transaction();
    
    try {
        // Update semua order
        $ids = implode(',', array_map('intval', $order_ids));
        $conn->query("UPDATE orders SET status = 'completed' WHERE id IN ($ids)");
        $completed = count($order_ids);
        
        // Notifikasi untuk setiap buyer
        foreach ($order_ids as $order_id) {
            $buyer_id = $buyer_ids[$order_id];
            $msg = "Pesanan #$order_id otomatis diselesaikan karena sudah 7 hari sejak pengiriman.";
            $stmtNotif = $conn->prepare(
                "INSERT INTO notifications (user_id, message, is_read) VALUES (?, ?, 0)"
            );
            $stmtNotif->bind_param("is", $buyer_id, $msg);
            $stmtNotif->execute();
            $stmtNotif->close();
        }
        
        $conn->commit();
        
    } catch (Exception $e) {
        $conn->rollback();
        error_log("Auto Complete Error: " . $e->getMessage());
    }
    
    return $completed;
}

/**
 * Jalankan semua automation
 * 
 * @param mysqli $conn Koneksi database
 * @return array ['cancelled' => int, 'completed' => int]
 */
function runAutomation($conn) {
    $result = [
        'cancelled' => 0,
        'completed' => 0
    ];
    
    try {
        $result['cancelled'] = autoExpireUnpaidOrders($conn);
        $result['completed'] = autoCompleteShippedOrders($conn);
        
        if (DEBUG_MODE && ($result['cancelled'] > 0 || $result['completed'] > 0)) {
            error_log("Automation Run: Cancelled={$result['cancelled']}, Completed={$result['completed']}");
        }
        
    } catch (Exception $e) {
        if (DEBUG_MODE) {
            error_log("Automation Error: " . $e->getMessage());
        }
    }
    
    return $result;
}