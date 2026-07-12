<?php
// src/controllers/AuthController.php

class AuthController {
    private $koneksi;

    public function __construct() {
        require_once __DIR__ . '/../config/database.php';
        global $koneksi;
        $this->koneksi = $koneksi;
    }

    // ==================================================
    // FUNGSI REGISTER (Dengan Pilihan Role)
    // ==================================================
    public function register($name, $email, $password, $role) {
        // 1. Bersihkan data
        $name = mysqli_real_escape_string($this->koneksi, $name);
        $email = mysqli_real_escape_string($this->koneksi, $email);

        // 2. Hash password
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);

        // 3. Validasi Role (Hanya bouh 'buyer' atau 'seller')
        if ($role != 'buyer' && $role != 'seller') {
            return "Role tidak valid!";
        }

        // 4. Cek email duplikat
        $query_cek = "SELECT email FROM users WHERE email = '$email'";
        $result_cek = mysqli_query($this->koneksi, $query_cek);

        if (mysqli_num_rows($result_cek) > 0) {
            return "Email sudah terdaftar! Silakan gunakan email lain.";
        }

        // 5. Insert ke database dengan role yang dipilih user
        $query_insert = "INSERT INTO users (name, email, password, role) 
                          VALUES ('$name', '$email', '$passwordHash', '$role')";
        
        $result_insert = mysqli_query($this->koneksi, $query_insert);

        if ($result_insert) {
            return "success";
        } else {
            return "Gagal mendaftar. Terjadi kesalahan sistem.";
        }
    }

    // ==================================================
    // FUNGSI LOGIN
    // ==================================================
    public function login($email, $password) {
        $email = mysqli_real_escape_string($this->koneksi, $email);
        $query = "SELECT * FROM users WHERE email = '$email'";
        $result = mysqli_query($this->koneksi, $query);

        if (mysqli_num_rows($result) === 1) {
            $row = mysqli_fetch_assoc($result);
            if (password_verify($password, $row['password'])) {
                $_SESSION['login'] = true;
                $_SESSION['user_id'] = $row['id'];
                $_SESSION['name'] = $row['name'];
                $_SESSION['role'] = $row['role'];
                return "success";
            } else {
                return "Password yang Anda masukkan salah!";
            }
        } else {
            return "Email tidak ditemukan!";
        }
    }
}