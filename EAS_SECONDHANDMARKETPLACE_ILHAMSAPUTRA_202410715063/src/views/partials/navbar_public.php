<?php
// Lokasi: src/views/partials/navbar_public.php
// Navbar untuk halaman publik (belum login)
$active_page = $active_page ?? 'home';
?>
<nav class="navbar navbar-public">
    <div class="navbar-container">
        <a href="index.php?page=home" class="navbar-brand">
            <i class="fas fa-gem"></i> <?php echo APP_NAME; ?>
        </a>
        
        <div class="navbar-menu">
            <a href="index.php?page=home" class="<?php echo $active_page === 'home' ? 'active' : ''; ?>">
                <i class="fas fa-home"></i> Beranda
            </a>
            <a href="index.php?page=login" class="<?php echo $active_page === 'login' ? 'active' : ''; ?>">
                <i class="fas fa-sign-in-alt"></i> Login
            </a>
            <a href="index.php?page=register" class="<?php echo $active_page === 'register' ? 'active' : ''; ?>">
                <i class="fas fa-user-plus"></i> Daftar
            </a>
        </div>
    </div>
</nav>