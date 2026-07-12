<?php
// Lokasi: src/views/pages/admin/categories.php
$page_title = 'Kelola Kategori';
$active_page = 'categories';

requireLogin();
requireAdmin();

global $koneksi;
require_once __DIR__ . '/../../../config/config.php';
require_once HELPER_PATH . 'db_helper.php';
require_once HELPER_PATH . 'sanitize_helper.php';
require_once HELPER_PATH . 'email_helper.php';

// Proses tambah kategori
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_category'])) {
    if (!isset($_POST['csrf_token']) || !validateCSRFToken($_POST['csrf_token'])) {
        setFlash('error', 'Token keamanan tidak valid.');
        header('Location: index.php?page=admin/categories');
        exit;
    }
    
    $name = sanitizeString($_POST['name'] ?? '');
    $description = sanitizeString($_POST['description'] ?? '');
    
    if (empty($name)) {
        setFlash('error', 'Nama kategori wajib diisi.');
        header('Location: index.php?page=admin/categories');
        exit;
    }
    
    $existing = db_fetch_one(
        $koneksi,
        "SELECT id FROM categories WHERE name = ?",
        [$name],
        's'
    );
    
    if ($existing) {
        setFlash('error', 'Kategori dengan nama tersebut sudah ada.');
        header('Location: index.php?page=admin/categories');
        exit;
    }
    
    $insertId = db_insert(
        $koneksi,
        "INSERT INTO categories (name, description) VALUES (?, ?)",
        [$name, $description],
        'ss'
    );
    
    if ($insertId > 0) {
        setFlash('success', 'Kategori berhasil ditambahkan.');
    } else {
        setFlash('error', 'Gagal menambahkan kategori.');
    }
    
    header('Location: index.php?page=admin/categories');
    exit;
}

// Proses hapus kategori
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $category_id = (int)$_GET['delete'];
    
    if (!isset($_GET['csrf_token']) || !validateCSRFToken($_GET['csrf_token'])) {
        setFlash('error', 'Token keamanan tidak valid.');
        header('Location: index.php?page=admin/categories');
        exit;
    }
    
    // Cek apakah kategori masih dipakai oleh produk (hanya yang available)
    $used = db_fetch_one(
        $koneksi,
        "SELECT COUNT(*) as total FROM products WHERE category_id = ? AND status = 'available'",
        [$category_id],
        'i'
    );
    
    if ($used && $used['total'] > 0) {
        setFlash('error', 'Kategori tidak bisa dihapus karena masih digunakan oleh ' . $used['total'] . ' produk aktif.');
        header('Location: index.php?page=admin/categories');
        exit;
    }
    
    $affected = db_execute(
        $koneksi,
        "DELETE FROM categories WHERE id = ?",
        [$category_id],
        'i'
    );
    
    if ($affected > 0) {
        setFlash('success', 'Kategori berhasil dihapus.');
    } else {
        setFlash('error', 'Gagal menghapus kategori.');
    }
    
    header('Location: index.php?page=admin/categories');
    exit;
}

// 🔥 HANYA HITUNG PRODUK DENGAN STATUS 'available'
$categories = db_fetch_all(
    $koneksi,
    "SELECT c.*, COUNT(p.id) as product_count 
     FROM categories c
     LEFT JOIN products p ON c.id = p.category_id AND p.status = 'available'
     GROUP BY c.id
     ORDER BY c.name ASC"
);
?>
<div class="admin-categories">
    <div class="page-header">
        <h1><i class="fas fa-list"></i> Kelola Kategori</h1>
    </div>

    <div class="form-card">
        <h3><i class="fas fa-plus-circle"></i> Tambah Kategori Baru</h3>
        <form method="POST" action="index.php" class="category-form">
            <input type="hidden" name="action" value="add_category">
            <?php echo csrfField(); ?>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="name">Nama Kategori <span class="required">*</span></label>
                    <input type="text" id="name" name="name" placeholder="Contoh: Elektronik" required>
                </div>
                <div class="form-group">
                    <label for="description">Deskripsi</label>
                    <input type="text" id="description" name="description" placeholder="Deskripsi singkat kategori">
                </div>
                <div class="form-group btn-group">
                    <button type="submit" name="add_category" class="btn btn-primary">
                        <i class="fas fa-save"></i> Simpan
                    </button>
                </div>
            </div>
        </form>
    </div>

    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th style="width:60px;">ID</th>
                    <th>Nama Kategori</th>
                    <th>Deskripsi</th>
                    <th style="text-align:center;">Produk Tersedia</th>
                    <th style="width:100px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($categories) > 0) : ?>
                    <?php foreach ($categories as $cat) : ?>
                    <tr>
                        <td>#<?php echo $cat['id']; ?></td>
                        <td><strong><?php echo safeEcho($cat['name']); ?></strong></td>
                        <td><?php echo safeEcho($cat['description'] ?? '-'); ?></td>
                        <td style="text-align:center;">
                            <?php if ($cat['product_count'] > 0) : ?>
                                <span class="product-count-badge"><?php echo $cat['product_count']; ?></span>
                            <?php else : ?>
                                <span class="product-count-zero">0</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($cat['product_count'] > 0) : ?>
                                <span class="protected-text" title="Masih digunakan oleh <?php echo $cat['product_count']; ?> produk aktif">
                                    <i class="fas fa-lock"></i>
                                </span>
                            <?php else : ?>
                                <a href="index.php?page=admin/categories&delete=<?php echo $cat['id']; ?>&csrf_token=<?php echo generateCSRFToken(); ?>" 
                                   class="btn btn-danger btn-sm btn-delete"
                                   onclick="return confirm('Hapus kategori <?php echo addslashes($cat['name']); ?>?')">
                                    <i class="fas fa-trash"></i>
                                </a>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else : ?>
                    <tr>
                        <td colspan="5" class="empty-row">Belum ada kategori.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<style>
.admin-categories {
    max-width: 1000px;
    margin: 0 auto;
    padding: 0 20px;
}

.page-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
}

.page-header h1 {
    font-size: 28px;
    color: var(--white);
    margin: 0;
}

.page-header h1 i {
    color: var(--gold);
}

.form-card {
    background: var(--black-light);
    padding: 24px;
    border-radius: var(--radius);
    border: 1px solid rgba(255, 215, 0, 0.08);
    margin-bottom: 25px;
}

.form-card h3 {
    color: var(--white);
    font-size: 16px;
    margin: 0 0 18px;
}

.form-card h3 i {
    color: var(--gold);
    margin-right: 8px;
}

.category-form .form-row {
    display: grid;
    grid-template-columns: 1fr 1fr auto;
    gap: 15px;
    align-items: end;
}

.form-group {
    margin-bottom: 0;
}

.form-group label {
    display: block;
    margin-bottom: 5px;
    font-weight: 600;
    font-size: 13px;
    color: var(--grey-light);
}

.form-group .required {
    color: #ff4757;
}

.form-group input {
    width: 100%;
    padding: 10px 14px;
    border-radius: 8px;
    border: 1px solid var(--grey-dark);
    background: var(--black);
    color: var(--white);
    font-family: 'Poppins', sans-serif;
    transition: var(--transition);
    box-sizing: border-box;
}

.form-group input:focus {
    border-color: var(--gold);
    outline: none;
    box-shadow: 0 0 15px var(--shadow);
}

.btn-group {
    display: flex;
    align-items: end;
}

.btn-group button {
    padding: 10px 24px;
    white-space: nowrap;
}

.table-container {
    overflow-x: auto;
    border-radius: var(--radius);
    border: 1px solid var(--grey-dark);
    background: var(--black-light);
}

table {
    width: 100%;
    border-collapse: collapse;
    font-size: 14px;
}

table th {
    background: var(--black);
    color: var(--gold);
    padding: 14px 18px;
    text-align: left;
    font-weight: 600;
    border-bottom: 2px solid var(--gold);
}

table td {
    padding: 12px 18px;
    border-bottom: 1px solid var(--grey-dark);
    color: var(--grey-light);
}

table tr:hover td {
    background: rgba(255, 215, 0, 0.03);
}

.product-count-badge {
    background: var(--gold);
    color: var(--black);
    padding: 2px 10px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 700;
}

.product-count-zero {
    color: var(--grey);
    font-size: 13px;
}

.protected-text {
    color: var(--grey);
    font-size: 16px;
    cursor: not-allowed;
}

.btn-delete {
    background: transparent;
    color: #ff4757;
    border: 1px solid #ff4757;
    padding: 4px 10px;
    border-radius: 4px;
    text-decoration: none;
    transition: var(--transition);
    font-size: 13px;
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
    
    .category-form .form-row {
        grid-template-columns: 1fr;
        gap: 12px;
    }
    
    .btn-group {
        width: 100%;
    }
    
    .btn-group button {
        width: 100%;
        justify-content: center;
    }
    
    table {
        font-size: 13px;
    }
    
    table th, table td {
        padding: 10px 12px;
    }
}
</style>