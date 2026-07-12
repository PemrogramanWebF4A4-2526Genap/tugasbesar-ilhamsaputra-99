<?php
// Lokasi: src/views/pages/buyer/payment.php
$page_title = 'Konfirmasi Pembayaran';
$active_page = 'orders';

requireLogin();
requireBuyer();

global $koneksi;
require_once __DIR__ . '/../../../config/config.php';
require_once HELPER_PATH . 'db_helper.php';
require_once HELPER_PATH . 'sanitize_helper.php';

$user_id = getUserId();
$order_id = isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0;

if ($order_id <= 0) {
    setFlash('error', 'Order tidak valid.');
    header('Location: index.php?page=buyer/orders');
    exit;
}

$order = db_fetch_one(
    $koneksi,
    "SELECT * FROM orders WHERE id = ? AND buyer_id = ?",
    [$order_id, $user_id],
    'ii'
);

if (!$order) {
    setFlash('error', 'Order tidak ditemukan.');
    header('Location: index.php?page=buyer/orders');
    exit;
}

if ($order['status'] !== 'pending') {
    setFlash('info', 'Order ini sudah diproses.');
    header('Location: index.php?page=buyer/orders');
    exit;
}

$existing_payment = db_fetch_one(
    $koneksi,
    "SELECT * FROM payments WHERE order_id = ?",
    [$order_id],
    'i'
);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !validateCSRFToken($_POST['csrf_token'])) {
        setFlash('error', 'Token keamanan tidak valid.');
        header('Location: index.php?page=buyer/payment&order_id=' . $order_id);
        exit;
    }
    
    $payment_method = sanitizeString($_POST['payment_method'] ?? 'transfer');
    
    if (!isset($_FILES['payment_proof']) || $_FILES['payment_proof']['error'] !== UPLOAD_ERR_OK) {
        setFlash('error', 'Silakan pilih bukti pembayaran.');
        header('Location: index.php?page=buyer/payment&order_id=' . $order_id);
        exit;
    }
    
    $file = $_FILES['payment_proof'];
    $file_name = $file['name'];
    $file_tmp = $file['tmp_name'];
    $file_size = $file['size'];
    $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
    
    $allowed_ext = ['jpg', 'jpeg', 'png', 'pdf'];
    if (!in_array($file_ext, $allowed_ext)) {
        setFlash('error', 'Format file tidak didukung. Gunakan JPG, PNG, atau PDF.');
        header('Location: index.php?page=buyer/payment&order_id=' . $order_id);
        exit;
    }
    
    if ($file_size > 2 * 1024 * 1024) {
        setFlash('error', 'Ukuran file maksimal 2MB.');
        header('Location: index.php?page=buyer/payment&order_id=' . $order_id);
        exit;
    }
    
    $upload_dir = PAYMENT_PROOF_PATH;
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }
    
    $new_filename = 'payment_' . $order_id . '_' . time() . '.' . $file_ext;
    $upload_path = $upload_dir . $new_filename;
    
    if (move_uploaded_file($file_tmp, $upload_path)) {
        if ($existing_payment) {
            db_execute(
                $koneksi,
                "UPDATE payments SET payment_proof = ?, payment_method = ?, status = 'pending' WHERE order_id = ?",
                [$new_filename, $payment_method, $order_id],
                'ssi'
            );
        } else {
            db_insert(
                $koneksi,
                "INSERT INTO payments (order_id, payment_method, payment_proof, status) VALUES (?, ?, ?, 'pending')",
                [$order_id, $payment_method, $new_filename],
                'iss'
            );
        }
        
        setFlash('success', 'Bukti pembayaran berhasil diupload! Menunggu verifikasi admin.');
        header('Location: index.php?page=buyer/orders');
        exit;
    } else {
        setFlash('error', 'Gagal mengupload file. Silakan coba lagi.');
        header('Location: index.php?page=buyer/payment&order_id=' . $order_id);
        exit;
    }
}

$bank_accounts = [
    'BCA' => '1234567890 a.n PT SecondHand Marketplace',
    'Mandiri' => '9876543210 a.n PT SecondHand Marketplace',
    'BNI' => '5678912345 a.n PT SecondHand Marketplace'
];
?>
<div class="payment-container">
    <h1 class="payment-title"><i class="fas fa-credit-card"></i> Konfirmasi Pembayaran</h1>

    <div class="payment-content">
        <div class="payment-info">
            <div class="order-summary">
                <h3>Detail Pesanan</h3>
                <div class="info-row">
                    <span>Nomor Order</span>
                    <span class="highlight">#<?php echo $order_id; ?></span>
                </div>
                <div class="info-row">
                    <span>Total Pembayaran</span>
                    <span class="total-amount">Rp <?php echo number_format($order['total_amount'], 0, ',', '.'); ?></span>
                </div>
                <div class="info-row">
                    <span>Status</span>
                    <span class="badge-pending">Menunggu Pembayaran</span>
                </div>
            </div>

            <div class="bank-info">
                <h3><i class="fas fa-university"></i> Transfer ke Rekening</h3>
                <?php foreach ($bank_accounts as $bank => $account) : ?>
                <div class="bank-item">
                    <span class="bank-name"><?php echo $bank; ?></span>
                    <span class="bank-account"><?php echo $account; ?></span>
                </div>
                <?php endforeach; ?>
                <p class="bank-note">* Transfer sesuai dengan total pembayaran</p>
            </div>
        </div>

        <div class="payment-form">
            <h3><i class="fas fa-upload"></i> Upload Bukti Transfer</h3>
            
            <form method="POST" enctype="multipart/form-data">
                <?php echo csrfField(); ?>
                <input type="hidden" name="order_id" value="<?php echo $order_id; ?>">
                
                <div class="form-group">
                    <label for="payment_method">Metode Pembayaran</label>
                    <select name="payment_method" id="payment_method" required>
                        <option value="transfer_bca">Transfer BCA</option>
                        <option value="transfer_mandiri">Transfer Mandiri</option>
                        <option value="transfer_bni">Transfer BNI</option>
                        <option value="cod">COD (Bayar di Tempat)</option>
                    </select>
                </div>
                
                <div class="form-group upload-group">
                    <label for="payment_proof">Bukti Transfer</label>
                    <div class="upload-area" id="uploadArea">
                        <i class="fas fa-cloud-upload-alt"></i>
                        <p>Klik atau drag & drop untuk upload</p>
                        <p class="upload-hint">JPG, PNG, PDF • Max 2MB</p>
                        <input type="file" name="payment_proof" id="payment_proof" accept=".jpg,.jpeg,.png,.pdf" required>
                    </div>
                    <div id="fileInfo" class="file-info" style="display:none;">
                        <i class="fas fa-file-image"></i>
                        <span id="fileName"></span>
                        <button type="button" class="btn-remove-file" onclick="removeFile()">×</button>
                    </div>
                </div>
                
                <button type="submit" class="btn btn-primary btn-block">
                    <i class="fas fa-check"></i> Konfirmasi Pembayaran
                </button>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const uploadArea = document.getElementById('uploadArea');
    const fileInput = document.getElementById('payment_proof');
    const fileInfo = document.getElementById('fileInfo');
    const fileName = document.getElementById('fileName');

    uploadArea.addEventListener('click', function() {
        fileInput.click();
    });

    uploadArea.addEventListener('dragover', function(e) {
        e.preventDefault();
        this.style.borderColor = 'var(--gold)';
        this.style.background = 'rgba(255,215,0,0.05)';
    });

    uploadArea.addEventListener('dragleave', function(e) {
        e.preventDefault();
        this.style.borderColor = 'var(--grey-dark)';
        this.style.background = 'transparent';
    });

    uploadArea.addEventListener('drop', function(e) {
        e.preventDefault();
        this.style.borderColor = 'var(--grey-dark)';
        this.style.background = 'transparent';
        if (e.dataTransfer.files.length) {
            fileInput.files = e.dataTransfer.files;
            updateFileInfo(fileInput.files[0]);
        }
    });

    fileInput.addEventListener('change', function() {
        if (this.files.length) {
            updateFileInfo(this.files[0]);
        }
    });

    function updateFileInfo(file) {
        uploadArea.style.display = 'none';
        fileInfo.style.display = 'flex';
        fileName.textContent = file.name + ' (' + (file.size / 1024).toFixed(1) + ' KB)';
    }

    window.removeFile = function() {
        fileInput.value = '';
        fileInfo.style.display = 'none';
        uploadArea.style.display = 'block';
    };
});
</script>

<style>
.payment-container {
    max-width: 1000px;
    margin: 0 auto;
    padding: 0 20px;
}

.payment-title {
    font-size: 28px;
    color: var(--white);
    margin-bottom: 30px;
    border-bottom: 2px solid var(--gold);
    padding-bottom: 15px;
}

.payment-content {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 30px;
}

.payment-info {
    display: flex;
    flex-direction: column;
    gap: 20px;
}

.order-summary,
.bank-info {
    background: var(--black-light);
    padding: 24px;
    border-radius: var(--radius);
    border: 1px solid rgba(255, 215, 0, 0.08);
}

.order-summary h3,
.bank-info h3 {
    color: var(--white);
    font-size: 16px;
    margin: 0 0 15px;
    border-bottom: 1px solid var(--grey-dark);
    padding-bottom: 10px;
}

.info-row {
    display: flex;
    justify-content: space-between;
    padding: 8px 0;
    color: var(--grey-light);
    font-size: 14px;
}

.info-row .highlight {
    color: var(--gold);
    font-weight: 600;
}

.total-amount {
    color: var(--gold);
    font-size: 18px;
    font-weight: 700;
}

.badge-pending {
    background: #ffa502;
    color: #fff;
    padding: 2px 12px;
    border-radius: 20px;
    font-size: 12px;
}

.bank-item {
    padding: 10px 0;
    border-bottom: 1px solid var(--grey-dark);
    display: flex;
    justify-content: space-between;
    font-size: 13px;
}

.bank-item:last-child {
    border-bottom: none;
}

.bank-name {
    color: var(--gold);
    font-weight: 600;
}

.bank-account {
    color: var(--grey-light);
}

.bank-note {
    color: var(--grey);
    font-size: 12px;
    margin-top: 10px;
    font-style: italic;
}

.payment-form {
    background: var(--black-light);
    padding: 24px;
    border-radius: var(--radius);
    border: 1px solid rgba(255, 215, 0, 0.08);
    height: fit-content;
}

.payment-form h3 {
    color: var(--white);
    font-size: 16px;
    margin: 0 0 20px;
    border-bottom: 1px solid var(--grey-dark);
    padding-bottom: 10px;
}

.payment-form .form-group {
    margin-bottom: 18px;
}

.payment-form .form-group label {
    display: block;
    margin-bottom: 5px;
    font-weight: 600;
    font-size: 13px;
    color: var(--grey-light);
}

.payment-form .form-group select,
.payment-form .form-group input {
    width: 100%;
    padding: 10px 14px;
    border-radius: 8px;
    border: 1px solid var(--grey-dark);
    background: var(--black);
    color: var(--white);
    font-family: 'Poppins', sans-serif;
}

.payment-form .form-group select:focus,
.payment-form .form-group input:focus {
    border-color: var(--gold);
    outline: none;
}

.upload-area {
    border: 2px dashed var(--grey-dark);
    border-radius: var(--radius);
    padding: 30px;
    text-align: center;
    cursor: pointer;
    transition: var(--transition);
}

.upload-area:hover {
    border-color: var(--gold);
}

.upload-area i {
    font-size: 40px;
    color: var(--grey-dark);
    margin-bottom: 10px;
}

.upload-area p {
    color: var(--grey-light);
    margin: 5px 0;
}

.upload-hint {
    font-size: 12px;
    color: var(--grey);
}

.upload-area input[type="file"] {
    display: none;
}

.file-info {
    display: flex;
    align-items: center;
    gap: 10px;
    background: var(--black);
    padding: 12px 16px;
    border-radius: 8px;
    border: 1px solid var(--gold);
}

.file-info i {
    color: var(--gold);
    font-size: 20px;
}

.file-info span {
    flex: 1;
    color: var(--grey-light);
    font-size: 13px;
}

.btn-remove-file {
    background: none;
    border: none;
    color: #ff4757;
    font-size: 20px;
    cursor: pointer;
}

.btn-block {
    width: 100%;
    justify-content: center;
}

@media (max-width: 768px) {
    .payment-content {
        grid-template-columns: 1fr;
    }
    
    .payment-title {
        font-size: 22px;
    }
    
    .bank-item {
        flex-direction: column;
        gap: 3px;
    }
}
</style>