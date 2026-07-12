<?php
// Lokasi: src/views/pages/seller/edit_product.php
$page_title = 'Edit Produk';
$active_page = 'products';

requireLogin();
requireSeller();

global $koneksi;
require_once __DIR__ . '/../../../config/config.php';
require_once HELPER_PATH . 'db_helper.php';
require_once HELPER_PATH . 'sanitize_helper.php';

$user_id = getUserId();
$product_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($product_id <= 0) {
    setFlash('error', 'Produk tidak valid.');
    header('Location: index.php?page=seller/products');
    exit;
}

$product = db_fetch_one(
    $koneksi,
    "SELECT * FROM products WHERE id = ? AND seller_id = ?",
    [$product_id, $user_id],
    'ii'
);

if (!$product) {
    setFlash('error', 'Produk tidak ditemukan atau bukan milik Anda.');
    header('Location: index.php?page=seller/products');
    exit;
}

$categories = db_fetch_all($koneksi, "SELECT * FROM categories ORDER BY name ASC");

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_product'])) {
    if (!isset($_POST['csrf_token']) || !validateCSRFToken($_POST['csrf_token'])) {
        setFlash('error', 'Token keamanan tidak valid.');
        header('Location: index.php?page=seller/edit_product&id=' . $product_id);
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
        header('Location: index.php?page=seller/edit_product&id=' . $product_id);
        exit;
    }
    
    $image_filename = $product['image'];
    
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['image'];
        $file_ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowed_ext = ['jpg', 'jpeg', 'png'];
        
        if (!in_array($file_ext, $allowed_ext)) {
            setFlash('error', 'Format gambar tidak didukung.');
            header('Location: index.php?page=seller/edit_product&id=' . $product_id);
            exit;
        }
        
        if ($file['size'] > 2 * 1024 * 1024) {
            setFlash('error', 'Ukuran gambar maksimal 2MB.');
            header('Location: index.php?page=seller/edit_product&id=' . $product_id);
            exit;
        }
        
        $upload_dir = PRODUCT_IMAGE_PATH;
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        $new_filename = 'product_' . time() . '_' . uniqid() . '.' . $file_ext;
        $upload_path = $upload_dir . $new_filename;
        
        if (move_uploaded_file($file['tmp_name'], $upload_path)) {
            if (!empty($product['image']) && $product['image'] != 'default.jpg') {
                @unlink($upload_dir . $product['image']);
            }
            $image_filename = $new_filename;
        } else {
            setFlash('error', 'Gagal mengupload gambar baru.');
            header('Location: index.php?page=seller/edit_product&id=' . $product_id);
            exit;
        }
    }
    
    db_execute(
        $koneksi,
        "UPDATE products 
         SET category_id = ?, name = ?, description = ?, price = ?, stock = ?,
             condition_status = ?, condition_note = ?, image = ?
         WHERE id = ? AND seller_id = ?",
        [$category_id, $name, $description, $price, $stock, 
         $condition_status, $condition_note, $image_filename, $product_id, $user_id],
        'issdisssii'
    );
    
    setFlash('success', 'Produk berhasil diperbarui!');
    header('Location: index.php?page=seller/products');
    exit;
}
?>
<div class="seller-form">
    <div class="form-header">
        <h1><i class="fas fa-edit"></i> Edit Produk</h1>
        <a href="index.php?page=seller/products" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Kembali
        </a>
    </div>

    <div class="form-container">
        <form method="POST" enctype="multipart/form-data">
            <?php echo csrfField(); ?>
            <input type="hidden" name="action" value="edit_product">
            <input type="hidden" name="product_id" value="<?php echo $product_id; ?>">
            
            <div class="form-row">
                <div class="form-group">
                    <label for="name">Nama Produk <span class="required">*</span></label>
                    <input type="text" id="name" name="name" value="<?php echo safeEcho($product['name']); ?>" required>
                </div>
                <div class="form-group">
                    <label for="category_id">Kategori <span class="required">*</span></label>
                    <select id="category_id" name="category_id" required>
                        <option value="">-- Pilih Kategori --</option>
                        <?php foreach ($categories as $cat) : ?>
                        <option value="<?php echo $cat['id']; ?>" <?php echo $cat['id'] == $product['category_id'] ? 'selected' : ''; ?>>
                            <?php echo safeEcho($cat['name']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="price">Harga (Rp) <span class="required">*</span></label>
                    <input type="number" id="price" name="price" value="<?php echo $product['price']; ?>" min="0" required>
                </div>
                <div class="form-group">
                    <label for="stock">Stok <span class="required">*</span></label>
                    <input type="number" id="stock" name="stock" value="<?php echo $product['stock']; ?>" min="1" required>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="condition_status">Kondisi <span class="required">*</span></label>
                    <select id="condition_status" name="condition_status" required>
                        <option value="new" <?php echo $product['condition_status'] === 'new' ? 'selected' : ''; ?>>Baru</option>
                        <option value="used" <?php echo $product['condition_status'] === 'used' ? 'selected' : ''; ?>>Bekas</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="condition_note">Catatan Kondisi</label>
                    <input type="text" id="condition_note" name="condition_note" value="<?php echo safeEcho($product['condition_note'] ?? ''); ?>" placeholder="Contoh: Mulus, sedikit baret di layar">
                </div>
            </div>

            <div class="form-group">
                <label for="description">Deskripsi <span class="required">*</span></label>
                <textarea id="description" name="description" rows="4" required><?php echo safeEcho($product['description']); ?></textarea>
            </div>

            <div class="form-group">
                <label>Gambar Saat Ini</label>
                <div class="current-image">
                    <?php if (!empty($product['image']) && $product['image'] != 'default.jpg') : ?>
                        <img src="/EAS_SECONDHANDMARKETPLACE_ILHAMSAPUTRA_202410715063/uploads/products/<?php echo $product['image']; ?>" alt="<?php echo safeEcho($product['name']); ?>" class="current-image-preview">
                    <?php else : ?>
                        <p class="no-image">Tidak ada gambar</p>
                    <?php endif; ?>
                </div>
            </div>

            <div class="form-group">
                <label for="image">Ganti Gambar (Opsional)</label>
                <div class="upload-area" id="uploadArea">
                    <i class="fas fa-cloud-upload-alt"></i>
                    <p>Klik untuk pilih gambar baru</p>
                    <p class="upload-hint">JPG, PNG • Max 2MB • Kosongkan jika tidak ingin mengganti</p>
                    <input type="file" id="image" name="image" accept=".jpg,.jpeg,.png">
                </div>
                <div id="fileInfo" class="file-info" style="display:none;">
                    <i class="fas fa-file-image"></i>
                    <span id="fileName"></span>
                    <button type="button" class="btn-remove-file" onclick="removeFile()">×</button>
                </div>
            </div>

            <button type="submit" name="edit_product" class="btn btn-primary btn-block">
                <i class="fas fa-save"></i> Update Produk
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
        } else {
            uploadArea.style.display = 'block';
            fileInfo.style.display = 'none';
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
.current-image { padding: 10px; background: var(--black); border-radius: 8px; border: 1px solid var(--grey-dark); }
.current-image-preview { max-width: 150px; max-height: 150px; border-radius: 8px; }
.no-image { color: var(--grey); font-size: 14px; margin: 10px 0; }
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