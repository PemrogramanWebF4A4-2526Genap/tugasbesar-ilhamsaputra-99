<?php
// Lokasi: src/views/pages/buyer/cart.php
$page_title = 'Keranjang Belanja';
$active_page = 'cart';

requireLogin();
requireBuyer();

global $koneksi;
require_once __DIR__ . '/../../../config/config.php';
require_once HELPER_PATH . 'db_helper.php';
require_once HELPER_PATH . 'sanitize_helper.php';

$user_id = getUserId();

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

$total = 0;
?>
<div class="cart-container">
    <h1 class="cart-title"><i class="fas fa-shopping-cart"></i> Keranjang Belanja</h1>

    <?php if (count($cart_items) > 0) : ?>
        <div class="cart-content">
            <div class="cart-items">
                <?php foreach ($cart_items as $item) :
                    $subtotal = $item['price'] * $item['quantity'];
                    $total += $subtotal;
                ?>
                <div class="cart-item" data-cart-id="<?php echo $item['cart_id']; ?>">
                    <div class="cart-item-image">
                        <?php if (!empty($item['image']) && $item['image'] != 'default.jpg') : ?>
                            <img src="/EAS_SECONDHANDMARKETPLACE_ILHAMSAPUTRA_202410715063/uploads/products/<?php echo $item['image']; ?>" alt="<?php echo safeEcho($item['name']); ?>">
                        <?php else : ?>
                            <i class="fas fa-box-open"></i>
                        <?php endif; ?>
                    </div>
                    <div class="cart-item-info">
                        <h3 class="cart-item-name"><?php echo safeEcho($item['name']); ?></h3>
                        <span class="cart-item-condition <?php echo $item['condition_status']; ?>">
                            <?php echo $item['condition_status'] === 'new' ? 'Baru' : 'Bekas'; ?>
                        </span>
                        <div class="cart-item-price">Rp <?php echo number_format($item['price'], 0, ',', '.'); ?></div>
                    </div>
                    <div class="cart-item-quantity">
                        <form method="POST" action="index.php" class="update-qty-form">
                            <input type="hidden" name="action" value="update_cart">
                            <input type="hidden" name="cart_id" value="<?php echo $item['cart_id']; ?>">
                            <?php echo csrfField(); ?>
                            <button type="submit" name="qty_action" value="minus" class="qty-btn">−</button>
                            <input type="number" name="quantity" value="<?php echo $item['quantity']; ?>" min="1" max="10" readonly>
                            <button type="submit" name="qty_action" value="plus" class="qty-btn">+</button>
                        </form>
                    </div>
                    <div class="cart-item-subtotal">
                        Rp <?php echo number_format($subtotal, 0, ',', '.'); ?>
                    </div>
                    <div class="cart-item-remove">
                        <form method="POST" action="index.php">
                            <input type="hidden" name="action" value="remove_from_cart">
                            <input type="hidden" name="cart_id" value="<?php echo $item['cart_id']; ?>">
                            <?php echo csrfField(); ?>
                            <button type="submit" class="btn-remove" onclick="return confirm('Hapus item ini?')">
                                <i class="fas fa-trash"></i>
                            </button>
                        </form>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <div class="cart-summary">
                <h3>Ringkasan Belanja</h3>
                <div class="summary-row">
                    <span>Total Item</span>
                    <span><?php echo count($cart_items); ?> produk</span>
                </div>
                <div class="summary-row">
                    <span>Subtotal</span>
                    <span>Rp <?php echo number_format($total, 0, ',', '.'); ?></span>
                </div>
                <div class="summary-divider"></div>
                <div class="summary-total">
                    <span>Total</span>
                    <span>Rp <?php echo number_format($total, 0, ',', '.'); ?></span>
                </div>
                <a href="index.php?page=buyer/checkout" class="btn btn-primary btn-block btn-checkout">
                    <i class="fas fa-arrow-right"></i> Lanjut ke Checkout
                </a>
            </div>
        </div>
    <?php else : ?>
        <div class="cart-empty">
            <i class="fas fa-shopping-cart"></i>
            <h2>Keranjang Masih Kosong</h2>
            <p>Yuk mulai cari harta karunmu!</p>
            <a href="index.php?page=buyer/dashboard" class="btn btn-primary">
                <i class="fas fa-store"></i> Mulai Belanja
            </a>
        </div>
    <?php endif; ?>
</div>

<style>
.cart-container { max-width: 1100px; margin: 0 auto; padding: 0 20px; }
.cart-title { font-size: 28px; color: var(--white); margin-bottom: 30px; border-bottom: 2px solid var(--gold); padding-bottom: 15px; }
.cart-content { display: grid; grid-template-columns: 1fr 320px; gap: 30px; }
.cart-items { display: flex; flex-direction: column; gap: 15px; }
.cart-item { display: grid; grid-template-columns: 80px 1fr 100px 120px 50px; gap: 15px; align-items: center; background: var(--black-light); padding: 15px 20px; border-radius: var(--radius); border: 1px solid rgba(255, 215, 0, 0.05); }
.cart-item:hover { border-color: rgba(255, 215, 0, 0.15); }
.cart-item-image { width: 70px; height: 70px; background: var(--black); border-radius: 8px; display: flex; align-items: center; justify-content: center; overflow: hidden; }
.cart-item-image img { width: 100%; height: 100%; object-fit: cover; }
.cart-item-image i { font-size: 30px; color: var(--grey-dark); }
.cart-item-info { display: flex; flex-direction: column; gap: 4px; }
.cart-item-name { font-size: 14px; font-weight: 600; color: var(--white); margin: 0; }
.cart-item-condition { font-size: 11px; font-weight: 600; padding: 2px 10px; border-radius: 20px; display: inline-block; width: fit-content; }
.cart-item-condition.new { background: #2ed573; color: #fff; }
.cart-item-condition.used { background: #ffa502; color: #fff; }
.cart-item-price { font-size: 14px; color: var(--grey); }
.cart-item-quantity { display: flex; align-items: center; gap: 5px; }
.update-qty-form { display: flex; align-items: center; gap: 5px; }
.qty-btn { width: 30px; height: 30px; border-radius: 50%; border: 1px solid var(--grey-dark); background: transparent; color: var(--white); cursor: pointer; font-size: 16px; transition: var(--transition); display: flex; align-items: center; justify-content: center; }
.qty-btn:hover { background: var(--gold); color: var(--black); border-color: var(--gold); }
.update-qty-form input[type="number"] { width: 45px; text-align: center; padding: 5px; background: var(--black); border: 1px solid var(--grey-dark); border-radius: 4px; color: var(--white); font-family: 'Poppins', sans-serif; }
.cart-item-subtotal { font-weight: 600; color: var(--gold); }
.btn-remove { background: transparent; border: none; color: #ff4757; cursor: pointer; font-size: 18px; transition: var(--transition); }
.btn-remove:hover { transform: scale(1.2); }
.cart-summary { background: var(--black-light); padding: 24px; border-radius: var(--radius); border: 1px solid rgba(255, 215, 0, 0.08); position: sticky; top: 90px; }
.cart-summary h3 { color: var(--white); font-size: 18px; margin: 0 0 20px; border-bottom: 1px solid var(--grey-dark); padding-bottom: 12px; }
.summary-row { display: flex; justify-content: space-between; padding: 8px 0; color: var(--grey-light); font-size: 14px; }
.summary-divider { border-top: 1px solid var(--grey-dark); margin: 12px 0; }
.summary-total { display: flex; justify-content: space-between; font-size: 18px; font-weight: 700; color: var(--gold); padding: 10px 0; }
.btn-checkout { margin-top: 15px; justify-content: center; }
.cart-empty { text-align: center; padding: 80px 20px; color: var(--grey); }
.cart-empty i { font-size: 80px; color: var(--grey-dark); margin-bottom: 20px; }
.cart-empty h2 { color: var(--white); margin-bottom: 10px; }
.cart-empty p { margin-bottom: 25px; }
@media (max-width: 992px) { .cart-content { grid-template-columns: 1fr; } .cart-summary { position: static; } }
@media (max-width: 768px) {
    .cart-item { grid-template-columns: 60px 1fr; grid-template-rows: auto auto auto; gap: 10px; padding: 12px 15px; }
    .cart-item-image { width: 55px; height: 55px; grid-row: 1 / 4; }
    .cart-item-info { grid-column: 2; grid-row: 1; }
    .cart-item-quantity { grid-column: 2; grid-row: 2; }
    .cart-item-subtotal { grid-column: 2; grid-row: 3; }
    .cart-item-remove { grid-column: 2; grid-row: 1; justify-self: end; }
}
</style>