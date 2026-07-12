<?php
// Lokasi: src/views/partials/navbar_buyer.php
$active_page = $active_page ?? 'dashboard';
$user_name = htmlspecialchars(getUserName());

global $koneksi;
$user_id = getUserId();

$cart_count = 0;
$notif_count = 0;
$order_count = 0;

if ($user_id && isset($koneksi)) {
    // 🔥 HITUNG ITEM DI KERANJANG
    $cart_result = $koneksi->query("SELECT SUM(quantity) as total FROM cart WHERE user_id = $user_id");
    if ($cart_result) {
        $cart_data = $cart_result->fetch_assoc();
        $cart_count = (int)($cart_data['total'] ?? 0);
    }
    
    // 🔥 HITUNG NOTIFIKASI BELUM DIBACA
    $notif_result = $koneksi->query("SELECT COUNT(*) as total FROM notifications WHERE user_id = $user_id AND is_read = 0");
    if ($notif_result) {
        $notif_data = $notif_result->fetch_assoc();
        $notif_count = (int)($notif_data['total'] ?? 0);
    }
    
    // 🔥 HITUNG PESANAN AKTIF (belum selesai)
    $order_result = $koneksi->query("SELECT COUNT(*) as total FROM orders WHERE buyer_id = $user_id AND status NOT IN ('completed', 'cancelled')");
    if ($order_result) {
        $order_data = $order_result->fetch_assoc();
        $order_count = (int)($order_data['total'] ?? 0);
    }
}
?>
<nav class="navbar navbar-buyer">
    <div class="navbar-container">
        <a href="index.php?page=buyer/dashboard" class="navbar-brand">
            <i class="fas fa-gem"></i> <?php echo APP_NAME; ?>
        </a>
        
        <div class="navbar-search">
            <input type="text" placeholder="Cari harta karun..." id="searchInput">
            <button><i class="fas fa-search"></i></button>
        </div>
        
        <div class="navbar-menu">
            <a href="index.php?page=buyer/dashboard" class="<?php echo $active_page === 'dashboard' ? 'active' : ''; ?>">
                <i class="fas fa-th-large"></i> <span>Produk</span>
            </a>
            
            <a href="index.php?page=buyer/cart" class="<?php echo $active_page === 'cart' ? 'active' : ''; ?>">
                <i class="fas fa-shopping-cart"></i> <span>Keranjang</span>
                <?php if ($cart_count > 0) : ?>
                <span class="badge"><?php echo $cart_count; ?></span>
                <?php endif; ?>
            </a>
            
            <a href="index.php?page=buyer/orders" class="<?php echo $active_page === 'orders' ? 'active' : ''; ?>">
                <i class="fas fa-receipt"></i> <span>Pesanan</span>
                <?php if ($order_count > 0) : ?>
                <span class="badge"><?php echo $order_count; ?></span>
                <?php endif; ?>
            </a>
            
            <a href="index.php?page=buyer/notifications" class="<?php echo $active_page === 'notifications' ? 'active' : ''; ?>">
                <i class="fas fa-bell"></i> <span>Notifikasi</span>
                <?php if ($notif_count > 0) : ?>
                <span class="badge badge-notif"><?php echo $notif_count; ?></span>
                <?php endif; ?>
            </a>
            
            <div class="navbar-dropdown">
                <span class="dropdown-trigger">
                    <i class="fas fa-user-circle"></i> <?php echo $user_name; ?>
                    <i class="fas fa-chevron-down" style="font-size:10px; margin-left:5px;"></i>
                </span>
                <div class="dropdown-menu">
                    <a href="index.php?page=buyer/dashboard">
                        <i class="fas fa-tachometer-alt"></i> Dashboard
                    </a>
                    <a href="index.php?page=buyer/orders">
                        <i class="fas fa-receipt"></i> Pesanan Saya
                    </a>
                    <hr>
                    <a href="index.php?page=logout" style="color: #ff4757;">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </a>
                </div>
            </div>
        </div>
    </div>
</nav>