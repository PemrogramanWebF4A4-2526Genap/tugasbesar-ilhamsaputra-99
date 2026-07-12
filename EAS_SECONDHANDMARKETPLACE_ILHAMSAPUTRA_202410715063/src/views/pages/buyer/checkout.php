<?php
// Lokasi: src/views/pages/buyer/checkout.php
$page_title = 'Checkout';
$active_page = 'checkout';

requireLogin();
requireBuyer();

global $koneksi;
require_once __DIR__ . '/../../../config/config.php';
require_once HELPER_PATH . 'db_helper.php';
require_once HELPER_PATH . 'sanitize_helper.php';

$user_id = getUserId();
$user = db_fetch_one($koneksi, "SELECT name, email FROM users WHERE id = ?", [$user_id], 'i');

$cart_items = db_fetch_all(
    $koneksi,
    "SELECT cart.id as cart_id, cart.quantity, products.id as product_id,
            products.name, products.price, products.image, products.condition_status
     FROM cart
     JOIN products ON cart.product_id = products.id
     WHERE cart.user_id = ?",
    [$user_id],
    'i'
);

if (count($cart_items) == 0) {
    setFlash('error', 'Keranjang belanja kosong!');
    header('Location: index.php?page=buyer/dashboard');
    exit;
}

$subtotal = 0;
foreach ($cart_items as $item) { $subtotal += $item['price'] * $item['quantity']; }
?>
<div class="checkout-container">
    <h1 class="checkout-title"><i class="fas fa-clipboard-list"></i> Checkout</h1>

    <div class="checkout-content">
        <div class="checkout-form">
            <form method="POST" action="index.php" id="checkoutForm">
                <input type="hidden" name="action" value="checkout">
                <?php echo csrfField(); ?>

                <div class="form-section">
                    <h3><i class="fas fa-user"></i> Informasi Pengiriman</h3>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="receiver_name">Nama Penerima</label>
                            <input type="text" id="receiver_name" name="receiver_name" value="<?php echo safeEcho($user['name'] ?? ''); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="phone">Nomor HP</label>
                            <input type="text" id="phone" name="phone" placeholder="08xxxxxxxxxx" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="address">Alamat Lengkap</label>
                        <textarea id="address" name="address" rows="3" placeholder="Jalan, RT/RW, Kelurahan, Kecamatan" required></textarea>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="city">Kota</label>
                            <input type="text" id="city" name="city" placeholder="Kota tujuan" required>
                        </div>
                        <div class="form-group">
                            <label for="payment_method">Metode Pembayaran</label>
                            <select id="payment_method" name="payment_method" required>
                                <option value="">-- Pilih Metode --</option>
                                <option value="transfer">Transfer Bank</option>
                                <option value="cod">COD (Bayar di Tempat)</option>
                            </select>
                        </div>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-block btn-place-order">
                    <i class="fas fa-check"></i> Buat Pesanan
                </button>
            </form>
        </div>

        <div class="checkout-summary">
            <h3>Ringkasan Pesanan</h3>
            
            <div class="summary-items">
                <?php foreach ($cart_items as $item) : ?>
                <div class="summary-item">
                    <span class="summary-item-name">
                        <?php echo safeEcho($item['name']); ?> 
                        <span class="summary-item-qty">x<?php echo $item['quantity']; ?></span>
                    </span>
                    <span class="summary-item-price">
                        Rp <?php echo number_format($item['price'] * $item['quantity'], 0, ',', '.'); ?>
                    </span>
                </div>
                <?php endforeach; ?>
            </div>

            <div class="summary-divider"></div>

            <div class="summary-row">
                <span>Subtotal</span>
                <span>Rp <?php echo number_format($subtotal, 0, ',', '.'); ?></span>
            </div>
            
            <div class="summary-row">
                <span>Ongkos Kirim</span>
                <span>Rp <?php echo number_format(SHIPPING_COST, 0, ',', '.'); ?></span>
            </div>

            <div class="summary-divider"></div>

            <div class="summary-total">
                <span>Total</span>
                <span>Rp <?php echo number_format($subtotal + SHIPPING_COST, 0, ',', '.'); ?></span>
            </div>

            <input type="hidden" name="shipping_cost" value="<?php echo SHIPPING_COST; ?>">
        </div>
    </div>
</div>

<style>
.checkout-container { max-width: 1100px; margin: 0 auto; padding: 0 20px; }
.checkout-title { font-size: 28px; color: var(--white); margin-bottom: 30px; border-bottom: 2px solid var(--gold); padding-bottom: 15px; }
.checkout-content { display: grid; grid-template-columns: 1fr 360px; gap: 30px; }
.checkout-form { background: var(--black-light); padding: 30px; border-radius: var(--radius); border: 1px solid rgba(255, 215, 0, 0.08); }
.form-section { margin-bottom: 25px; }
.form-section h3 { color: var(--white); font-size: 18px; margin: 0 0 18px; border-bottom: 1px solid var(--grey-dark); padding-bottom: 10px; }
.form-section h3 i { color: var(--gold); margin-right: 10px; }
.form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; }
.form-group { margin-bottom: 15px; }
.form-group label { display: block; margin-bottom: 5px; font-weight: 600; font-size: 13px; color: var(--grey-light); }
.form-group input, .form-group select, .form-group textarea { width: 100%; padding: 10px 14px; border-radius: 8px; border: 1px solid var(--grey-dark); background: var(--black); color: var(--white); font-family: 'Poppins', sans-serif; transition: var(--transition); box-sizing: border-box; }
.form-group input:focus, .form-group select:focus, .form-group textarea:focus { border-color: var(--gold); outline: none; box-shadow: 0 0 15px var(--shadow); }
.btn-place-order { width: 100%; justify-content: center; padding: 14px; font-size: 16px; }
.checkout-summary { background: var(--black-light); padding: 24px; border-radius: var(--radius); border: 1px solid rgba(255, 215, 0, 0.08); position: sticky; top: 90px; height: fit-content; }
.checkout-summary h3 { color: var(--white); font-size: 18px; margin: 0 0 15px; border-bottom: 1px solid var(--grey-dark); padding-bottom: 12px; }
.summary-items { max-height: 200px; overflow-y: auto; margin-bottom: 12px; }
.summary-item { display: flex; justify-content: space-between; padding: 6px 0; font-size: 13px; color: var(--grey-light); border-bottom: 1px solid rgba(255,255,255,0.03); }
.summary-item-name { flex: 1; }
.summary-item-qty { color: var(--grey); font-size: 12px; }
.summary-item-price { font-weight: 600; color: var(--white); }
.summary-divider { border-top: 1px solid var(--grey-dark); margin: 12px 0; }
.summary-row { display: flex; justify-content: space-between; padding: 6px 0; color: var(--grey-light); font-size: 14px; }
.summary-total { display: flex; justify-content: space-between; font-size: 20px; font-weight: 700; color: var(--gold); padding: 10px 0; }
@media (max-width: 992px) { .checkout-content { grid-template-columns: 1fr; } .checkout-summary { position: static; order: -1; } }
@media (max-width: 768px) { .checkout-title { font-size: 22px; } .checkout-form { padding: 20px; } .form-row { grid-template-columns: 1fr; gap: 0; } }
@media (max-width: 480px) { .checkout-form { padding: 15px; } .summary-total { font-size: 17px; } }
</style>