<?php
// Lokasi: src/views/partials/navbar_admin.php
$admin_name = htmlspecialchars(getUserName());
?>
<nav class="navbar navbar-admin">
    <div class="navbar-container">
        <div class="navbar-brand">
            <i class="fas fa-gem"></i> 
            <span><?php echo APP_NAME; ?></span>
            <small class="role-badge">Admin</small>
        </div>
        
        <div class="navbar-menu">
            <span class="navbar-user">
                <i class="fas fa-user-shield"></i> <?php echo $admin_name; ?>
            </span>
            <a href="index.php?page=logout" class="btn-logout">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </div>
    </div>
</nav>