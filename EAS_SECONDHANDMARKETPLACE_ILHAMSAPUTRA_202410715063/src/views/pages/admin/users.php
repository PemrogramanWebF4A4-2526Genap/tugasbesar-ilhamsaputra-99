<?php
// Lokasi: src/views/pages/admin/users.php
// Manajemen User Admin
$page_title = 'Kelola User';
$active_page = 'users';

requireLogin();
requireAdmin();

global $koneksi;
require_once __DIR__ . '/../../../config/config.php';
require_once HELPER_PATH . 'db_helper.php';
require_once HELPER_PATH . 'sanitize_helper.php';

// Filter role
$role_filter = isset($_GET['role']) ? $_GET['role'] : 'all';
$allowed_filters = ['all', 'buyer', 'seller', 'admin'];
if (!in_array($role_filter, $allowed_filters)) {
    $role_filter = 'all';
}

// 🔥 Ambil data user dengan urutan: Admin → Seller → Buyer
if ($role_filter === 'all') {
    $users = db_fetch_all(
        $koneksi,
        "SELECT * FROM users ORDER BY 
            CASE role 
                WHEN 'admin' THEN 1 
                WHEN 'seller' THEN 2 
                WHEN 'buyer' THEN 3 
                ELSE 4 
            END, id ASC"
    );
} else {
    $users = db_fetch_all(
        $koneksi,
        "SELECT * FROM users WHERE role = ? ORDER BY id DESC",
        [$role_filter],
        's'
    );
}
?>
<div class="admin-users">
    <div class="page-header">
        <h1><i class="fas fa-users"></i> Kelola User</h1>
        <span class="user-count">Total: <?php echo count($users); ?> user</span>
    </div>

    <!-- FILTER TAB -->
    <div class="filter-tabs">
        <a href="index.php?page=admin/users&role=all" 
           class="tab <?php echo $role_filter === 'all' ? 'active' : ''; ?>">
            Semua
        </a>
        <a href="index.php?page=admin/users&role=buyer" 
           class="tab <?php echo $role_filter === 'buyer' ? 'active' : ''; ?>">
            Pembeli
        </a>
        <a href="index.php?page=admin/users&role=seller" 
           class="tab <?php echo $role_filter === 'seller' ? 'active' : ''; ?>">
            Penjual
        </a>
        <a href="index.php?page=admin/users&role=admin" 
           class="tab <?php echo $role_filter === 'admin' ? 'active' : ''; ?>">
            Admin
        </a>
    </div>

    <!-- TABLE -->
    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th style="width:60px;">ID</th>
                    <th>Nama</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Tanggal Daftar</th>
                    <th style="width:100px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($users) > 0) : ?>
                    <?php foreach ($users as $user) : ?>
                    <tr>
                        <td>#<?php echo $user['id']; ?></td>
                        <td><strong><?php echo safeEcho($user['name']); ?></strong></td>
                        <td><?php echo safeEcho($user['email']); ?></td>
                        <td>
                            <span class="role-badge role-<?php echo $user['role']; ?>">
                                <?php 
                                    $role_labels = [
                                        'admin' => 'Admin',
                                        'seller' => 'Penjual',
                                        'buyer' => 'Pembeli'
                                    ];
                                    echo $role_labels[$user['role']] ?? ucfirst($user['role']);
                                ?>
                            </span>
                        </td>
                        <td><?php echo date('d M Y', strtotime($user['created_at'])); ?></td>
                        <td>
                            <?php if ($user['role'] === 'admin') : ?>
                                <span class="protected-text"><i class="fas fa-lock"></i></span>
                            <?php else : ?>
                                <form method="POST" action="index.php" style="display:inline;">
                                    <input type="hidden" name="action" value="delete_user">
                                    <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                    <?php echo csrfField(); ?>
                                    <button type="submit" class="btn btn-danger btn-sm btn-delete"
                                            onclick="return confirm('Hapus user <?php echo addslashes($user['name']); ?>?')">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else : ?>
                    <tr>
                        <td colspan="6" class="empty-row">Tidak ada user dengan role ini.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<style>
.admin-users {
    max-width: 1100px;
    margin: 0 auto;
    padding: 0 20px;
}

.page-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
    flex-wrap: wrap;
    gap: 10px;
}

.page-header h1 {
    font-size: 28px;
    color: var(--white);
    margin: 0;
}

.page-header h1 i {
    color: var(--gold);
}

.user-count {
    color: var(--grey);
    font-size: 14px;
}

.filter-tabs {
    display: flex;
    gap: 5px;
    margin-bottom: 20px;
    background: var(--black-light);
    padding: 5px;
    border-radius: var(--radius);
    border: 1px solid var(--grey-dark);
    flex-wrap: wrap;
}

.tab {
    padding: 8px 20px;
    border-radius: 8px;
    color: var(--grey-light);
    text-decoration: none;
    font-size: 14px;
    font-weight: 500;
    transition: var(--transition);
}

.tab:hover {
    color: var(--white);
    background: rgba(255,255,255,0.05);
}

.tab.active {
    background: var(--gold);
    color: var(--black);
}

.role-badge {
    padding: 3px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
}

.role-admin {
    background: #2ed573;
    color: #fff;
}

.role-seller {
    background: #ffa502;
    color: #fff;
}

.role-buyer {
    background: #3498db;
    color: #fff;
}

.protected-text {
    color: var(--grey);
    font-size: 16px;
}

.btn-delete {
    background: transparent;
    color: #ff4757;
    border: 1px solid #ff4757;
    padding: 4px 10px;
    border-radius: 4px;
    cursor: pointer;
    transition: var(--transition);
}

.btn-delete:hover {
    background: #ff4757;
    color: #fff;
}

.empty-row {
    text-align: center;
    color: var(--grey);
    padding: 30px !important;
}

@media (max-width: 768px) {
    .page-header h1 {
        font-size: 22px;
    }
    
    .tab {
        padding: 6px 14px;
        font-size: 12px;
    }
    
    .table-container {
        overflow-x: auto;
    }
    
    table {
        font-size: 13px;
    }
    
    table th, table td {
        padding: 10px 12px;
    }
}
</style>