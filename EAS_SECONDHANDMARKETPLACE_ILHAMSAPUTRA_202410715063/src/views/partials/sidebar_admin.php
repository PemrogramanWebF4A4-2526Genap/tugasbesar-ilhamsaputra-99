<?php
// Lokasi: src/views/partials/sidebar_admin.php
// Sidebar untuk role ADMIN
$active_page = $active_page ?? 'dashboard';
?>
<aside class="sidebar-admin">
    <div class="sidebar-admin-header">
        <div class="sidebar-logo">
            <i class="fas fa-gem"></i>
            <span>Admin Panel</span>
        </div>
    </div>
    
    <nav class="sidebar-admin-nav">
        <a href="index.php?page=admin/dashboard" class="<?php echo $active_page === 'dashboard' ? 'active' : ''; ?>">
            <i class="fas fa-tachometer-alt"></i>
            <span>Dashboard</span>
        </a>
        
        <a href="index.php?page=admin/users" class="<?php echo $active_page === 'users' ? 'active' : ''; ?>">
            <i class="fas fa-users"></i>
            <span>Kelola User</span>
        </a>
        
        <a href="index.php?page=admin/categories" class="<?php echo $active_page === 'categories' ? 'active' : ''; ?>">
            <i class="fas fa-list"></i>
            <span>Kategori</span>
        </a>
        
        <a href="index.php?page=admin/payments" class="<?php echo $active_page === 'payments' ? 'active' : ''; ?>">
            <i class="fas fa-credit-card"></i>
            <span>Pembayaran</span>
            <?php 
            global $koneksi;
            $pending_count = 0;
            if (isset($koneksi)) {
                $result = $koneksi->query("SELECT COUNT(*) as total FROM payments WHERE status = 'pending'");
                if ($result) {
                    $data = $result->fetch_assoc();
                    $pending_count = (int)($data['total'] ?? 0);
                }
            }
            if ($pending_count > 0) : ?>
            <span class="badge"><?php echo $pending_count; ?></span>
            <?php endif; ?>
        </a>
        
        <a href="index.php?page=admin/reports" class="<?php echo $active_page === 'reports' ? 'active' : ''; ?>">
            <i class="fas fa-chart-bar"></i>
            <span>Laporan</span>
        </a>
        
        <a href="index.php?page=admin/email_logs" class="<?php echo $active_page === 'email_logs' ? 'active' : ''; ?>">
            <i class="fas fa-envelope"></i>
            <span>Email Logs</span>
        </a>
    </nav>
    
    <div class="sidebar-admin-footer">
        <a href="index.php?page=logout" class="btn-logout-sidebar">
            <i class="fas fa-sign-out-alt"></i>
            <span>Logout</span>
        </a>
    </div>
</aside>