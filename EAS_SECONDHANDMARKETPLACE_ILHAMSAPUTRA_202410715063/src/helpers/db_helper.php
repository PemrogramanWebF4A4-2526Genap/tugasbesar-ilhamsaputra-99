<?php
// Lokasi: src/helpers/db_helper.php
// ============================================
// DATABASE HELPER - PREPARED STATEMENTS WRAPPER
// ============================================

require_once __DIR__ . '/../config/config.php';
require_once CONFIG_PATH . 'database.php';

function db_prepare($conn, $sql, $params = [], $types = '') {
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        if (defined('DEBUG_MODE') && DEBUG_MODE) {
            die('Error prepare: ' . $conn->error);
        }
        return false;
    }
    
    if (!empty($params)) {
        if (empty($types)) {
            $types = '';
            foreach ($params as $param) {
                if (is_int($param)) $types .= 'i';
                elseif (is_float($param) || is_double($param)) $types .= 'd';
                elseif (is_string($param)) $types .= 's';
                else $types .= 's';
            }
        }
        $stmt->bind_param($types, ...$params);
    }
    
    if (!$stmt->execute()) {
        if (defined('DEBUG_MODE') && DEBUG_MODE) {
            die('Error execute: ' . $stmt->error);
        }
        return false;
    }
    
    return $stmt;
}

function db_fetch_all($conn, $sql, $params = [], $types = '') {
    $stmt = db_prepare($conn, $sql, $params, $types);
    if (!$stmt) return [];
    $result = $stmt->get_result();
    $rows = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return $rows;
}

function db_fetch_one($conn, $sql, $params = [], $types = '') {
    $stmt = db_prepare($conn, $sql, $params, $types);
    if (!$stmt) return null;
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $stmt->close();
    return $row;
}

function db_insert($conn, $sql, $params = [], $types = '') {
    $stmt = db_prepare($conn, $sql, $params, $types);
    if (!$stmt) return 0;
    $id = $conn->insert_id;
    $stmt->close();
    return $id;
}

function db_execute($conn, $sql, $params = [], $types = '') {
    $stmt = db_prepare($conn, $sql, $params, $types);
    if (!$stmt) return 0;
    $affected = $stmt->affected_rows;
    $stmt->close();
    return $affected;
}

function db_count($conn, $sql, $params = [], $types = '') {
    $stmt = db_prepare($conn, $sql, $params, $types);
    if (!$stmt) return 0;
    $result = $stmt->get_result();
    $count = $result->num_rows;
    $stmt->close();
    return $count;
}

function db_exists($conn, $sql, $params = [], $types = '') {
    $result = db_fetch_one($conn, $sql, $params, $types);
    return $result !== null && !empty($result);
}

function db_escape($conn, $string) {
    return $conn->real_escape_string($string);
}