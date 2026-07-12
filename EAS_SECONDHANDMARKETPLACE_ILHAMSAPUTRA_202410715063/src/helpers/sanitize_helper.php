<?php
// Lokasi: src/helpers/sanitize_helper.php
// ============================================
// SANITIZE HELPER - INPUT VALIDATION & SANITIZATION
// ============================================

require_once __DIR__ . '/../config/config.php';

function sanitizeString($input, $flags = ENT_QUOTES | ENT_HTML5) {
    if ($input === null || $input === '') {
        return '';
    }
    return htmlspecialchars(trim($input), $flags, 'UTF-8');
}

function sanitizeInt($input) {
    return (int) $input;
}

function sanitizeFloat($input) {
    return (float) $input;
}

function sanitizeEmail($email) {
    return filter_var(trim($email), FILTER_SANITIZE_EMAIL);
}

function validateEmail($email) {
    return filter_var(trim($email), FILTER_VALIDATE_EMAIL) !== false;
}

function validateUrl($url) {
    return filter_var(trim($url), FILTER_VALIDATE_URL) !== false;
}

function validatePhone($phone) {
    $phone = preg_replace('/[^0-9]/', '', $phone);
    return preg_match('/^(08|628|62|8)[0-9]{8,14}$/', $phone) === 1;
}

function safeEcho($string, $flags = ENT_QUOTES | ENT_HTML5) {
    if ($string === null || $string === '') {
        return '';
    }
    return htmlspecialchars($string, $flags, 'UTF-8');
}

function safeEchoDefault($string, $default = '-', $flags = ENT_QUOTES | ENT_HTML5) {
    if (empty($string) && $string !== '0' && $string !== 0) {
        return $default;
    }
    return htmlspecialchars($string, $flags, 'UTF-8');
}

function safePrint($string, $flags = ENT_QUOTES | ENT_HTML5) {
    if ($string === null || $string === '') {
        echo '';
        return;
    }
    echo htmlspecialchars($string, $flags, 'UTF-8');
}

function truncateText($text, $length = 100, $suffix = '...') {
    $text = strip_tags($text);
    if (strlen($text) <= $length) {
        return $text;
    }
    return substr($text, 0, $length) . $suffix;
}

function slugify($text) {
    $text = preg_replace('/[^a-zA-Z0-9]/', '-', strtolower(trim($text)));
    $text = preg_replace('/-+/', '-', $text);
    return trim($text, '-');
}