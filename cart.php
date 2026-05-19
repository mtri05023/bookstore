<?php
require_once __DIR__ . '/config/db.php';

$cartData = cartItems();
$items = $cartData['items'];
$subtotal = $cartData['subtotal'];
$messages = array_merge($_SESSION['cart_messages'] ?? [], $cartData['messages']);
unset($_SESSION['cart_messages']);

$pageTitle = 'Gio hang';
require __DIR__ . '/includes/header.php';
?>
<main class="container section">
    <div class="section-heading">
        <p class="eyebrow">Gio hang</p>
        <h1>Sach da chon</h1>
    </div>

    <?php foreach ($messages as $message): ?>
        <p class="alert success"><?php echo h($message); ?></p>
    <?php endforeach; ?>

    <?php if (!$items): ?>
        <section class="empty-state">
            <h2>Gio hang dang trong</h2>
            <p>Hay chon sach truoc khi thanh toan.</p>
            <a class="primary-button" href="index.php">Xem sach</a>
        </section>
    <?php else: ?>
        <section class="cart-layout">
            <form class="cart-items" action="update_cart.php" method="post">
                    <?php foreach ($items as $item): ?>
                        <article class="cart-item">
                            <img src="<?php echo h(imageUrl($item['book']['image'])); ?>" alt="<?php echo h($item['book']['title']); ?>">
                            <div>
                                <p class="book-author"><?php echo h($item['book']['author']); ?></p>
                                <h2><?php echo h($item['book']['title']); ?></h2>
                                <p>Don gia: <?php echo money($item['book']['price']); ?></p>
                                <p>Ton kho: <?php echo (int) $item['book']['stock_quantity']; ?></p>
                                <label class="quantity-field">So luong
                                    <input type="number" name="quantities[<?php echo (int) $item['book']['id']; ?>]" min="0" max="<?php echo (int) $item['book']['stock_quantity']; ?>" value="<?php echo (int) $item['quantity']; ?>">
                                </label>
                                <p class="item-subtotal">Tam tinh: <?php echo money($item['total']); ?></p>
                            </div>
                            <button class="remove-button" type="submit" name="remove_id" value="<?php echo (int) $item['book']['id']; ?>">Xoa</button>
                        </article>
                    <?php endforeach; ?>
                    <div class="cart-actions">
                        <button type="submit">Cap nhat gio hang</button>
                    </div>
            </form>
            <aside class="cart-summary">
                <h2>Tong don hang</h2>
                <div class="summary-row"><span>So sach</span><strong><?php echo cartCount(); ?></strong></div>
                <div class="summary-row total"><span>Tong tien</span><strong><?php echo money($subtotal); ?></strong></div>
                <a class="checkout-button" href="checkout.php">Thanh toán</a>
                <a href="index.php">Tiep tuc mua sach</a>
            </aside>
        </section>
    <?php endif; ?>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
