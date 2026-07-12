<?php
require_once __DIR__ . '/../../config/config.php';
require_once CONTROLLER_PATH . 'AuthController.php';
// Lokasi: src/views/pages/logout.php
// Halaman logout - langsung redirect ke index.php?page=logout
// Sebenarnya tidak perlu file ini karena sudah ditangani di index.php
// Tapi dibuat untuk fallback jika ada yang akses langsung

header('Location: index.php?page=login');
exit;
?>