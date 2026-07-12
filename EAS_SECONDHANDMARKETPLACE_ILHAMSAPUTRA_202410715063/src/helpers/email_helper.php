<?php
// Lokasi: src/helpers/email_helper.php
// ============================================
// EMAIL HELPER - SIMULASI LOG KE DATABASE (TANPA LIBRARY)
// ============================================

require_once __DIR__ . '/../config/config.php';
require_once HELPER_PATH . 'db_helper.php';

/**
 * Log email ke database
 * 
 * @param mysqli $conn Koneksi database
 * @param string $to_email Email penerima
 * @param string $to_name Nama penerima
 * @param string $subject Subject email
 * @param string $message Isi email
 * @param string $trigger_event Event pemicu
 * @return bool
 */
function logEmail($conn, $to_email, $to_name, $subject, $message, $trigger_event) {
    try {
        $insertId = db_insert(
            $conn,
            "INSERT INTO email_logs (to_email, to_name, subject, message, trigger_event, status) 
             VALUES (?, ?, ?, ?, ?, 'sent')",
            [$to_email, $to_name, $subject, $message, $trigger_event],
            'sssss'
        );
        return $insertId > 0;
    } catch (Exception $e) {
        if (defined('DEBUG_MODE') && DEBUG_MODE) {
            error_log('Email Log Error: ' . $e->getMessage());
        }
        return false;
    }
}

/**
 * Email: Order Confirmation
 */
function emailOrderConfirmation($conn, $buyer_email, $buyer_name, $order_id, $total) {
    $subject = "Konfirmasi Pesanan #$order_id - " . APP_NAME;
    $message = "Halo $buyer_name,\n\n";
    $message .= "Pesanan kamu #$order_id senilai Rp " . number_format($total, 0, ',', '.') . " telah berhasil dibuat.\n";
    $message .= "Silakan lakukan pembayaran dalam 24 jam.\n\n";
    $message .= "Terima kasih telah berbelanja di " . APP_NAME . "!";
    
    return logEmail($conn, $buyer_email, $buyer_name, $subject, $message, 'order_created');
}

/**
 * Email: Payment Verified
 */
function emailPaymentVerified($conn, $buyer_email, $buyer_name, $order_id) {
    $subject = "Pembayaran Dikonfirmasi #$order_id - " . APP_NAME;
    $message = "Halo $buyer_name,\n\n";
    $message .= "Pembayaran pesanan #$order_id kamu telah dikonfirmasi.\n";
    $message .= "Penjual akan segera memproses pesananmu.\n\n";
    $message .= "Terima kasih telah berbelanja di " . APP_NAME . "!";
    
    return logEmail($conn, $buyer_email, $buyer_name, $subject, $message, 'payment_verified');
}

/**
 * Email: Order Shipped
 */
function emailOrderShipped($conn, $buyer_email, $buyer_name, $order_id, $resi, $kurir) {
    $subject = "Pesanan Dikirim #$order_id - " . APP_NAME;
    $message = "Halo $buyer_name,\n\n";
    $message .= "Pesanan #$order_id sudah dikirim via $kurir.\n";
    $message .= "No. Resi: $resi\n";
    $message .= "Estimasi tiba 1-7 hari kerja.\n\n";
    $message .= "Terima kasih telah berbelanja di " . APP_NAME . "!";
    
    return logEmail($conn, $buyer_email, $buyer_name, $subject, $message, 'order_shipped');
}

/**
 * Email: Order Completed (ke Seller)
 */
function emailOrderCompleted($conn, $seller_email, $seller_name, $order_id) {
    $subject = "Pesanan Selesai #$order_id - " . APP_NAME;
    $message = "Halo $seller_name,\n\n";
    $message .= "Pembeli telah mengkonfirmasi pesanan #$order_id diterima.\n";
    $message .= "Dana akan segera masuk ke saldo kamu.\n\n";
    $message .= "Terima kasih telah berjualan di " . APP_NAME . "!";
    
    return logEmail($conn, $seller_email, $seller_name, $subject, $message, 'order_completed');
}

/**
 * Email: Welcome Registration
 */
function emailWelcome($conn, $email, $name, $role) {
    $role_label = $role === 'seller' ? 'Penjual' : 'Pembeli';
    $subject = "Selamat Datang di " . APP_NAME . "!";
    $message = "Halo $name,\n\n";
    $message .= "Akun kamu sebagai $role_label telah berhasil dibuat.\n";
    $message .= "Selamat berbelanja/berjualan di " . APP_NAME . "!\n\n";
    $message .= "Temukan harta karunmu sekarang!";
    
    return logEmail($conn, $email, $name, $subject, $message, 'register');
}

/**
 * Get email logs (untuk admin)
 */
function getEmailLogs($conn, $limit = 50, $trigger = null) {
    $sql = "SELECT * FROM email_logs";
    $params = [];
    $types = '';
    
    if ($trigger && $trigger !== 'all') {
        $sql .= " WHERE trigger_event = ?";
        $params[] = $trigger;
        $types .= 's';
    }
    
    $sql .= " ORDER BY id DESC LIMIT ?";
    $params[] = (int)$limit;
    $types .= 'i';
    
    return db_fetch_all($conn, $sql, $params, $types);
}

/**
 * Get trigger events list (untuk filter)
 */
function getTriggerEvents($conn) {
    $result = db_fetch_all(
        $conn,
        "SELECT DISTINCT trigger_event FROM email_logs ORDER BY trigger_event ASC"
    );
    return array_column($result, 'trigger_event');
}