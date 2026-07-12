<?php
// Lokasi: src/config/database.php
// ============================================
// KONEKSI DATABASE MySQLi
// ============================================

require_once __DIR__ . '/config.php';

// ============================================
// KONFIGURASI DATABASE
// ============================================

$is_local = ($_SERVER['SERVER_NAME'] === 'localhost' || $_SERVER['SERVER_NAME'] === '127.0.0.1');

if ($is_local) {
    $db_host = 'localhost';
    $db_user = 'root';
    $db_pass = '';
    $db_name = 'secondhand_marketplace';
} else {
    $db_host = 'sql423.infinityfree.com';
    $db_user = 'if0_42313802';
    $db_pass = 'password_anda';
    $db_name = 'if0_42313802_hartakarun';
}

// ============================================
// KONEKSI
// ============================================

$koneksi = new mysqli($db_host, $db_user, $db_pass, $db_name);

if ($koneksi->connect_error) {
    die('Koneksi database gagal: ' . $koneksi->connect_error);
}

$koneksi->set_charset('utf8mb4');

// ============================================
// HELPER FUNCTION - PREPARED STATEMENTS
// ============================================

/**
 * Execute prepared statement
 * 
 * @param string $sql Query dengan placeholder ?
 * @param string $types Jenis data: s=string, i=integer, d=double
 * @param array $params Array parameter
 * @return mysqli_stmt|false
 */
function prepareExecute($sql, $types = '', $params = []) {
    global $koneksi;
    
    $stmt = $koneksi->prepare($sql);
    if (!$stmt) {
        if (DEBUG_MODE) {
            die('Error prepare: ' . $koneksi->error);
        }
        return false;
    }
    
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    
    if (!$stmt->execute()) {
        if (DEBUG_MODE) {
            die('Error execute: ' . $stmt->error);
        }
        return false;
    }
    
    return $stmt;
}

/**
 * Ambil satu baris data
 */
function fetchOne($sql, $types = '', $params = []) {
    $stmt = prepareExecute($sql, $types, $params);
    if (!$stmt) return null;
    
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $stmt->close();
    
    return $row;
}

/**
 * Ambil semua baris data
 */
function fetchAll($sql, $types = '', $params = []) {
    $stmt = prepareExecute($sql, $types, $params);
    if (!$stmt) return [];
    
    $result = $stmt->get_result();
    $rows = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    
    return $rows;
}

/**
 * Insert data dan return last insert ID
 */
function insertGetId($sql, $types = '', $params = []) {
    global $koneksi;
    
    $stmt = prepareExecute($sql, $types, $params);
    if (!$stmt) return 0;
    
    $id = $koneksi->insert_id;
    $stmt->close();
    
    return $id;
}

/**
 * Execute query (INSERT, UPDATE, DELETE)
 * Return affected rows
 */
function executeQuery($sql, $types = '', $params = []) {
    $stmt = prepareExecute($sql, $types, $params);
    if (!$stmt) return 0;
    
    $affected = $stmt->affected_rows;
    $stmt->close();
    
    return $affected;
}

/**
 * Count rows dari query
 */
function countRows($sql, $types = '', $params = []) {
    $stmt = prepareExecute($sql, $types, $params);
    if (!$stmt) return 0;
    
    $result = $stmt->get_result();
    $count = $result->num_rows;
    $stmt->close();
    
    return $count;
}