<?php
// Lokasi: src/views/pages/seller/add_product.php
$page_title = 'Tambah Produk';
$active_page = 'products';

requireLogin();
requireSeller();

global $koneksi;
require_once __DIR__ . '/../../../config/config.php';
require_once HELPER_PATH . 'db_helper.php';
require_once HELPER_PATH . 'sanitize_helper.php';

$user_id = getUserId();
$categories = db_fetch_all($koneksi, "SELECT * FROM categories ORDER BY name ASC");

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_product'])) {
    if (!isset($_POST['csrf_token']) || !validateCSRFToken($_POST['csrf_token'])) {
        setFlash('error', 'Token keamanan tidak valid.');
        header('Location: index.php?page=seller/add_product');
        exit;
    }
    
    $name = sanitizeString($_POST['name'] ?? '');
    $category_id = (int)($_POST['category_id'] ?? 0);
    $price = (float)($_POST['price'] ?? 0);
    $stock = (int)($_POST['stock'] ?? 0);
    $condition_status = $_POST['condition_status'] ?? 'used';
    $condition_note = sanitizeString($_POST['condition_note'] ?? '');
    $description = sanitizeString($_POST['description'] ?? '');
    
    if (empty($name) || $category_id <= 0 || $price <= 0 || $stock <= 0) {
        setFlash('error', 'Semua field wajib diisi dengan benar!');
        header('Location: index.php?page=seller/add_product');
        exit;
    }
    
    if (!isset($_FILES['image']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
        setFlash('error', 'Silakan pilih gambar produk.');
        header('Location: index.php?page=seller/add_product');
        exit;
    }
    
    $file = $_FILES['image'];
    $file_ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowed_ext = ['jpg', 'jpeg', 'png'];
    
    if (!in_array($file_ext, $allowed_ext)) {
        setFlash('error', 'Format gambar tidak didukung. Gunakan JPG atau PNG.');
        header('Location: index.php?page=seller/add_product');
        exit;
    }
    
    if ($file['size'] > 2 * 1024 * 1024) {
        setFlash('error', 'Ukuran gambar maksimal 2MB.');
        header('Location: index.php?page=seller/add_product');
        exit;
    }
    
    $upload_dir = PRODUCT_IMAGE_PATH;
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }
    
    $new_filename = 'product_' . time() . '_' . uniqid() . '.' . $file_ext;
    $upload_path = $upload_dir . $new_filename;
    
    if (!move_uploaded_file($file['tmp_name'], $upload_path)) {
        setFlash('error', 'Gagal mengupload gambar.');
        header('Location: index.php?page=seller/add_product');
        exit;
    }
    
    $insertId = db_insert(
        $koneksi,
        "INSERT INTO products (seller_id, category_id, name, description, price, stock, 
                               image, condition_status, condition_note, status) 
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'available')",
        [$user_id, $category_id, $name, $description, $price, $stock, 
         $new_filename, $condition_status, $condition_note],
        'iissdisss'
    );
    
    if ($insertId > 0) {
        setFlash('success', 'Produk berhasil ditambahkan!');
        header('Location: index.php?page=seller/products');
        exit;
    } else {
        @unlink($upload_path);
        setFlash('error', 'Gagal menyimpan produk.');
        header('Location: index.php?page=seller/add_product');
        exit;
    }
}
?>
<div class="seller-form">
    <div class="form-header">
        <h1><i class="fas fa-plus-circle"></i> Tambah Produk</h1>
        <a href="index.php?page=seller/products" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Kembali
        </a>
    </div>

    <div class="form-container">
        <form method="POST" enctype="multipart/form-data">
            <?php echo csrfField(); ?>
            <input type="hidden" name="action" value="add_product">
            
            <div class="form-row">
                <div class="form-group">
                    <label for="name">Nama Produk <span class="required">*</span></label>
                    <input type="text" id="name" name="name" placeholder="Contoh: iPhone 11 Pro 64GB" required>
                </div>
                <div class="form-group">
                    <label for="category_id">Kategori <span class="required">*</span></label>
                    <select id="category_id" name="category_id" required>
                        <option value="">-- Pilih Kategori --</option>
                        <?php foreach ($categories as $cat) : ?>
                        <option value="<?php echo $cat['id']; ?>"><?php echo safeEcho($cat['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="price">Harga (Rp) <span class="required">*</span></label>
                    <input type="number" id="price" name="price" placeholder="Contoh: 1500000" min="0" required>
                </div>
                <div class="form-group">
                    <label for="stock">Stok <span class="required">*</span></label>
                    <input type="number" id="stock" name="stock" placeholder="Jumlah stok" min="1" required>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="condition_status">Kondisi <span class="required">*</span></label>
                    <select id="condition_status" name="condition_status" required>
                        <option value="new">Baru</option>
                        <option value="used" selected>Bekas</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="condition_note">Catatan Kondisi</label>
                    <input type="text" id="condition_note" name="condition_note" placeholder="Contoh: Mulus, sedikit baret di layar">
                </div>
            </div>

            <div class="form-group">
                <label for="description">Deskripsi <span class="required">*</span></label>
                <textarea id="description" name="description" rows="4" placeholder="Jelaskan detail produk dengan lengkap..." required></textarea>
            </div>

            <div class="form-group">
                <label for="image">Gambar Produk <span class="required">*</span></label>
                <div class="upload-area" id="uploadArea">
                    <i class="fas fa-cloud-upload-alt"></i>
                    <p>Klik untuk pilih gambar</p>
                    <p class="upload-hint">JPG, PNG • Max 2MB</p>
                    <input type="file" id="image" name="image" accept=".jpg,.jpeg,.png" required>
                </div>
                <div id="fileInfo" class="file-info" style="display:none;">
                    <i class="fas fa-file-image"></i>
                    <span id="fileName"></span>
                    <button type="button" class="btn-remove-file" onclick="removeFile()">×</button>
                </div>
            </div>

            <button type="submit" name="add_product" class="btn btn-primary btn-block">
                <i class="fas fa-save"></i> Simpan Produk
            </button>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const uploadArea = document.getElementById('uploadArea');
    const fileInput = document.getElementById('image');
    const fileInfo = document.getElementById('fileInfo');
    const fileName = document.getElementById('fileName');

    uploadArea.addEventListener('click', function() { fileInput.click(); });

    fileInput.addEventListener('change', function() {
        if (this.files.length) {
            const file = this.files[0];
            uploadArea.style.display = 'none';
            fileInfo.style.display = 'flex';
            fileName.textContent = file.name + ' (' + (file.size / 1024).toFixed(1) + ' KB)';
        }
    });

    window.removeFile = function() {
        fileInput.value = '';
        fileInfo.style.display = 'none';
        uploadArea.style.display = 'block';
    };
});
</script>

<style>
.seller-form { max-width: 800px; margin: 0 auto; padding: 0 20px; }
.form-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; }
.form-header h1 { font-size: 28px; color: var(--white); margin: 0; }
.form-header h1 i { color: var(--gold); }
.form-container { background: var(--black-light); padding: 30px; border-radius: var(--radius); border: 1px solid rgba(255, 215, 0, 0.08); }
.form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; }
.form-group { margin-bottom: 18px; }
.form-group label { display: block; margin-bottom: 5px; font-weight: 600; font-size: 13px; color: var(--grey-light); }
.form-group .required { color: #ff4757; }
.form-group input, .form-group select, .form-group textarea { width: 100%; padding: 10px 14px; border-radius: 8px; border: 1px solid var(--grey-dark); background: var(--black); color: var(--white); font-family: 'Poppins', sans-serif; transition: var(--transition); box-sizing: border-box; }
.form-group input:focus, .form-group select:focus, .form-group textarea:focus { border-color: var(--gold); outline: none; box-shadow: 0 0 15px var(--shadow); }
.form-group textarea { resize: vertical; }
.upload-area { border: 2px dashed var(--grey-dark); border-radius: var(--radius); padding: 30px; text-align: center; cursor: pointer; transition: var(--transition); }
.upload-area:hover { border-color: var(--gold); }
.upload-area i { font-size: 40px; color: var(--grey-dark); margin-bottom: 10px; }
.upload-area p { color: var(--grey-light); margin: 5px 0; }
.upload-hint { font-size: 12px; color: var(--grey); }
.upload-area input[type="file"] { display: none; }
.file-info { display: flex; align-items: center; gap: 10px; background: var(--black); padding: 12px 16px; border-radius: 8px; border: 1px solid var(--gold); }
.file-info i { color: var(--gold); font-size: 20px; }
.file-info span { flex: 1; color: var(--grey-light); font-size: 13px; }
.btn-remove-file { background: none; border: none; color: #ff4757; font-size: 20px; cursor: pointer; }
.btn-block { width: 100%; justify-content: center; padding: 14px; font-size: 16px; }
@media (max-width: 768px) { .form-row { grid-template-columns: 1fr; gap: 0; } .form-header h1 { font-size: 22px; } .form-container { padding: 20px; } }
</style>