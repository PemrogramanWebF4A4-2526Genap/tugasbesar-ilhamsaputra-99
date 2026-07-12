<?php
// Lokasi: src/views/partials/navbar_seller.php
// Navbar untuk role SELLER
$active_page = $active_page ?? 'dashboard';
$user_name = htmlspecialchars(getUserName());
$store_name = htmlspecialchars($_SESSION['store_name'] ?? $user_name);
?>
<nav class="navbar navbar-seller">
    <div class="navbar-container">
        <a href="index.php?page=seller/dashboard" class="navbar-brand">
            <i class="fas fa-gem"></i> <?php echo APP_NAME; ?>
            <small class="role-badge">Seller</small>
        </a>
        
        <div class="navbar-menu">
            <a href="index.php?page=seller/dashboard" class="<?php echo $active_page === 'dashboard' ? 'active' : ''; ?>">
                <i class="fas fa-tachometer-alt"></i> Dashboard
            </a>
            <a href="index.php?page=seller/products" class="<?php echo $active_page === 'products' ? 'active' : ''; ?>">
                <i class="fas fa-box"></i> Produk
            </a>
            <a href="index.php?page=seller/orders" class="<?php echo $active_page === 'orders' ? 'active' : ''; ?>">
                <i class="fas fa-shopping-bag"></i> Pesanan
            </a>
            <a href="index.php?page=seller/report" class="<?php echo $active_page === 'report' ? 'active' : ''; ?>">
                <i class="fas fa-chart-line"></i> Laporan
            </a>
            
            <div class="navbar-dropdown">
                <span class="dropdown-trigger">
                    <i class="fas fa-store"></i> <?php echo $store_name; ?>
                    <i class="fas fa-chevron-down" style="font-size:10px; margin-left:5px;"></i>
                </span>
                <div class="dropdown-menu">
                    <a href="index.php?page=seller/dashboard">
                        <i class="fas fa-tachometer-alt"></i> Dashboard
                    </a>
                    <a href="index.php?page=seller/products">
                        <i class="fas fa-box"></i> Produk Saya
                    </a>
                    <a href="index.php?page=seller/orders">
                        <i class="fas fa-shopping-bag"></i> Pesanan Masuk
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