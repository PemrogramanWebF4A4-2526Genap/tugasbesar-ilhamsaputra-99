<?php
// Lokasi: src/views/partials/header.php
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo APP_NAME; ?> - <?php echo $page_title ?? 'Marketplace'; ?></title>
    
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body>

<?php
// ============================================
// TAMPILKAN NAVBAR SESUAI ROLE
// ============================================

$active_page = $active_page ?? 'home';
$user_role = getRole();

if (isLoggedIn()) {
    if ($user_role === 'admin') {
        require_once __DIR__ . '/navbar_admin.php';
    } elseif ($user_role === 'seller') {
        require_once __DIR__ . '/navbar_seller.php';
    } elseif ($user_role === 'buyer') {
        require_once __DIR__ . '/navbar_buyer.php';
    }
} else {
    require_once __DIR__ . '/navbar_public.php';
}
?>

<?php if (isLoggedIn() && getRole() === 'admin') : ?>
<div class="admin-layout">
    <?php require_once __DIR__ . '/sidebar_admin.php'; ?>
    <main class="admin-main">
        <?php displayFlash(); ?>
<?php else : ?>
<main class="main-container">
    <?php displayFlash(); ?>
<?php endif; ?>