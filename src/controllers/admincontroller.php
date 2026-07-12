<?php
// src/controllers/AdminController.php

class AdminController {
    private $koneksi;

    // Constructor: Koneksi ke database saat class dipanggil
    public function __construct() {
        require_once __DIR__ . '/../config/database.php';
        global $koneksi;
        $this->koneksi = $koneksi;
    }

    // ==================================================
    // 1. FUNGSI MANAJEMEN USER
    // ==================================================

    // Ambil semua data user
    public function getAllUsers() {
        return mysqli_query($this->koneksi, "SELECT * FROM users ORDER BY id DESC");
    }

    // Hapus user berdasarkan ID
    public function deleteUser($id) {
        mysqli_query($this->koneksi, "DELETE FROM users WHERE id = '$id'");
    }

    // ==================================================
    // 2. FUNGSI MANAJEMEN PEMBAYARAN
    // ==================================================

    // Ambil daftar pembayaran yang statusnya 'pending'
    public function getPendingPayments() {
        $query = "SELECT payments.*, users.name as buyer_name, orders.total_price 
                  FROM payments 
                  JOIN orders ON payments.order_id = orders.id 
                  JOIN users ON orders.user_id = users.id
                  WHERE payments.status = 'pending'
                  ORDER BY payments.id DESC";
        return mysqli_query($this->koneksi, $query);
    }

    // Verifikasi pembayaran (Saat tombol Approve diklik)
    public function verifyPayment($payment_id) {
        // 1. Update status pembayaran jadi 'verified'
        mysqli_query($this->koneksi, "UPDATE payments SET status='verified' WHERE id='$payment_id'");
        
        // 2. Ambil Order ID dari tabel payments
        $res = mysqli_query($this->koneksi, "SELECT order_id FROM payments WHERE id='$payment_id'");
        $pay = mysqli_fetch_assoc($res);
        $order_id = $pay['order_id'];

        // 3. Ambil User ID (Pembeli) dari tabel orders
        $user_res = mysqli_query($this->koneksi, "SELECT user_id FROM orders WHERE id='$order_id'");
        $usr = mysqli_fetch_assoc($user_res);
        $buyer_id = $usr['user_id'];

        // 4. Update status order jadi 'paid' (Lunas/Diproses)
        mysqli_query($this->koneksi, "UPDATE orders SET status='paid' WHERE id='$order_id'");

        // 5. Kirim Notifikasi ke Pembeli
        $msg = "Pembayaran untuk Order #$order_id telah diverifikasi. Pesanan sedang diproses.";
        mysqli_query($this->koneksi, "INSERT INTO notifications (user_id, message) VALUES ('$buyer_id', '$msg')");
    }

    // ==================================================
    // 3. FUNGSI MANAJEMEN KATEGORI
    // ==================================================

    // Ambil semua kategori (Urut A-Z agar sama dengan tampilan buyer)
    public function getAllCategories() {
        return mysqli_query($this->koneksi, "SELECT * FROM categories ORDER BY name ASC");
    }

    // Tambah kategori baru
    public function addCategory($name) {
        $name = mysqli_real_escape_string($this->koneksi, $name);
        mysqli_query($this->koneksi, "INSERT INTO categories (name) VALUES ('$name')");
    }

    // Hapus kategori
    public function deleteCategory($id) {
        mysqli_query($this->koneksi, "DELETE FROM categories WHERE id = '$id'");
    }
}