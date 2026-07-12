<?php
// src/config/database.php
 $host = "localhost";
 $user = "root";
 $pass = "";
 $db   = "secondhand_marketplace";

// INI BAGIAN PENTING AGAR CONTROLLER BISA BACA KONEKSI
global $koneksi; 
 $koneksi = mysqli_connect($host, $user, $pass, $db);

if (!$koneksi) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
