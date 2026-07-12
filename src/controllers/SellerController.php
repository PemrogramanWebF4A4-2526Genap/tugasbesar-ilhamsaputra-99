<?php
// src/controllers/SellerController.php

class SellerController {
    private $koneksi;

    public function __construct() {
        require_once __DIR__ . '/../config/database.php';
        global $koneksi;
        $this->koneksi = $koneksi;
    }

    public function addProduct($user_id, $name, $category_id, $price, $condition, $description, $file) {
        $name = mysqli_real_escape_string($this->koneksi, $name);
        $price = mysqli_real_escape_string($this->koneksi, $price);
        $desc = mysqli_real_escape_string($this->koneksi, $description);

        $namaGambar = 'default.jpg';

        // LOGIKA UPLOAD FOTO YANG SUDAH AMAN
        if (isset($file['image']) && $file['image']['error'] === 0) {
            // Path dinamis (otomatis menyesuaikan lokasi file ini)
            $targetDir = __DIR__ . "/../uploads/products/";
            
            // Jika folder tidak ada, buat otomatis (coba sekali)
            if (!is_dir($targetDir)) {
                @mkdir($targetDir, 0777, true);
            }

            $tmpName = $file['image']['tmp_name'];
            $ext = strtolower(pathinfo($file['image']['name'], PATHINFO_EXTENSION));
            $validExt = ['jpg', 'jpeg', 'png', 'gif'];

            if (in_array($ext, $validExt)) {
                $newName = uniqid() . '.' . $ext;
                $destination = $targetDir . $newName;

                // Coba pindahkan file
                if (move_uploaded_file($tmpName, $destination)) {
                    $namaGambar = $newName;
                }
            }
        }

        // SIMPAN KE DATABASE
        $query = "INSERT INTO products (seller_id, category_id, name, description, price, condition_status, image, status) 
          VALUES ('$user_id', '$category_id', '$name', '$desc', '$price', '$condition', '$namaGambar', 'available')";
        
        if (mysqli_query($this->koneksi, $query)) {
            return "success";
        } else {
            return "Gagal DB: " . mysqli_error($this->koneksi);
        }
    }

public function getMyProducts($user_id) {
    $q = "SELECT p.*, c.name AS category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE p.seller_id = '$user_id' ORDER BY p.id DESC";
    return mysqli_query($this->koneksi, $q);
}

    public function deleteProduct($id) { 
        mysqli_query($this->koneksi, "DELETE FROM products WHERE id = '$id'"); 
    }

    public function shipOrder($order_id) {
        mysqli_query($this->koneksi, "UPDATE orders SET status='shipped' WHERE id='$order_id'");
        $res = mysqli_query($this->koneksi, "SELECT user_id FROM orders WHERE id='$order_id'");
        $row = mysqli_fetch_assoc($res);
        $uid = $row['user_id'];
        mysqli_query($this->koneksi, "INSERT INTO notifications (user_id, message) VALUES ('$uid', 'Pesanan telah dikirim')");
    }
}
?>