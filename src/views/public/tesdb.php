<?php
// Lokasi: src/views/public/tes_db.php

// Aktifkan pelaporan error untuk debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Panggil file konfigurasi
require '../../config/database.php';

echo "<h1>Tes Koneksi Database</h1>";

// Cek apakah variabel $koneksi ada DAN berhasil terhubung
if (isset($koneksi) && $koneksi) {
    echo "<p style='color:green; font-weight:bold;'>✅ Status: Koneksi BERHASIL!</p>";

    // Coba query untuk mengambil data user
    $query = mysqli_query($koneksi, "SELECT * FROM users");
    
    if ($query) {
        $jumlah_user = mysqli_num_rows($query);
        echo "<p>Jumlah data user di database: <b>$jumlah_user</b></p>";
        
        if ($jumlah_user > 0) {
            echo "<table border='1' cellpadding='10' cellspacing='0'>";
            echo "<tr style='background:#eee'><th>ID</th><th>Nama</th><th>Email</th><th>Role</th></tr>";
            while ($row = mysqli_fetch_assoc($query)) {
                echo "<tr>";
                echo "<td>" . htmlspecialchars($row['id']) . "</td>";
                echo "<td>" . htmlspecialchars($row['name']) . "</td>";
                echo "<td>" . htmlspecialchars($row['email']) . "</td>";
                echo "<td>" . htmlspecialchars($row['role']) . "</td>";
                echo "</tr>";
            }
            echo "</table>";
        } else {
            echo "<p>Tabel users kosong, silakan jalankan SQL insert data.</p>";
        }
    } else {
        echo "<p style='color:red'>❌ Error Query: " . mysqli_error($koneksi) . "</p>";
    }

} else {
    echo "<p style='color:red; font-weight:bold;'>❌ Status: Koneksi GAGAL!</p>";
    echo "<p>Kemungkinan file config/database.php salah atau password database salah.</p>";
}
?>