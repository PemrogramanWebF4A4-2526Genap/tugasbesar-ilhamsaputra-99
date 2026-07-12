<?php
// Lokasi: src/controllers/ProductController.php

class ProductController {
    private $koneksi;

    public function __construct() {
        require_once __DIR__ . '/../config/database.php';
        global $koneksi;
        $this->koneksi = $koneksi;
    }

    // 1. Ambil detail produk berdasarkan ID
    public function getProductById($id) {
        $id = mysqli_real_escape_string($this->koneksi, $id);
        $query = "SELECT * FROM products WHERE id = '$id'";
        $result = mysqli_query($this->koneksi, $query);
        return mysqli_fetch_assoc($result);
    }

    // 2. Tambah produk ke keranjang
    public function addToCart($user_id, $product_id) {
        $user_id = mysqli_real_escape_string($this->koneksi, $user_id);
        $product_id = mysqli_real_escape_string($this->koneksi, $product_id);

        // Cek apakah produk sudah ada di cart
        $cek = mysqli_query($this->koneksi, "SELECT * FROM cart WHERE user_id='$user_id' AND product_id='$product_id'");
        
        if (mysqli_num_rows($cek) > 0) {
            // Jika sudah ada, update quantity +1
            mysqli_query($this->koneksi, "UPDATE cart SET quantity = quantity + 1 WHERE user_id='$user_id' AND product_id='$product_id'");
        } else {
            // Jika belum, insert baru
            mysqli_query($this->koneksi, "INSERT INTO cart (user_id, product_id, quantity) VALUES ('$user_id', '$product_id', 1)");
        }
        
        return "Produk berhasil ditambahkan ke keranjang!";
    }

    // 3. Tampilkan isi keranjang
    public function getCartItems($user_id) {
        $query = "SELECT cart.id as cart_id, products.name, products.price, cart.quantity 
                  FROM cart 
                  JOIN products ON cart.product_id = products.id 
                  WHERE cart.user_id = '$user_id'";
        return mysqli_query($this->koneksi, $query);
    }

    // 4. Hapus item dari keranjang
    public function removeFromCart($cart_id) {
        mysqli_query($this->koneksi, "DELETE FROM cart WHERE id = '$cart_id'");
    }
}
?>