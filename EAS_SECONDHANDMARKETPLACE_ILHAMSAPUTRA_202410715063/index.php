<?php
/**
 * ====================================================================
 * FILE INI HANYA SEBAGAI PINTU MASUK (REDIRECT)
 * ====================================================================
 * Letakkan file ini di ROOT folder project (sejajar dengan folder src/,
 * database/, docs/, dll), BUKAN di dalam src/views/public/.
 *
 * Tujuannya supaya user cukup akses:
 *   http://localhost/secondhand_marketplace/
 * tanpa perlu mengetik path panjang ke entry point asli:
 *   http://localhost/secondhand_marketplace/src/views/public/index.php
 *
 * File ini TIDAK berisi logic apapun, murni redirect.
 * Entry point asli dan satu-satunya tetap di src/views/public/index.php
 * sesuai arsitektur routing yang sudah ditentukan.
 * ====================================================================
 */

// Sertakan query string asli (misal ?page=login) saat redirect
$queryString = $_SERVER['QUERY_STRING'] ?? '';
$target = 'src/views/public/index.php';

if (!empty($queryString)) {
    $target .= '?' . $queryString;
}

header("Location: " . $target);
exit;
