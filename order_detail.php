<?php
require_once __DIR__ . '/includes/auth.php';
$user = requireLogin();
$orderId = (int) ($_GET['id'] ?? 0);

$stmt = db()->prepare('SELECT o.*, b.name AS branch_name FROM orders o LEFT JOIN branches b ON b.id = o.branch_id WHERE o.id = ?');
$stmt->execute([$orderId]);
$order = $stmt->fetch();

if (!$order || ($order['user_id'] != $user['id'] && $user['role'] !== 'admin')) {
    http_response_code(404);
    $order = null;
    $items = [];
} else {
    $stmt = db()->prepare('SELECT oi.*, b.title FROM order_items oi JOIN books b ON b.id = oi.book_id WHERE oi.order_id = ?');
    $stmt->execute([$orderId]);
    $items = $stmt->fetchAll();
}

$pageTitle = 'Chi tiet don hang';
require __DIR__ . '/includes/header.php';
?>
<main class="container section">
    <?php if (!$order): ?>
        <section class="empty-state"><h1>Khong tim thay don hang</h1></section>
    <?php else: ?>
        <h1>Don hang #<?php echo (int) $order['id']; ?></h1>
        <section class="details-grid">
            <div class="form-card">
                <h2>Thong tin nhan hang</h2>
                <p><?php echo h($order['customer_name']); ?> - <?php echo h($order['customer_phone']); ?></p>
                <p><?php echo h($order['customer_address']); ?></p>
                <p>Chi nhanh: <?php echo h($order['branch_name']); ?></p>
                <p>Trang thai: <?php echo h($order['order_status']); ?> / <?php echo h($order['payment_status']); ?></p>
            </div>
            <div class="cart-summary">
                <h2>Tong tien</h2>
                <div class="summary-row"><span>Tam tinh</span><strong><?php echo money($order['subtotal']); ?></strong></div>
                <div class="summary-row"><span>Giam gia</span><strong><?php echo money($order['discount_amount']); ?></strong></div>
                <div class="summary-row total"><span>Thanh tien</span><strong><?php echo money($order['total_amount']); ?></strong></div>
            </div>
        </section>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Sach</th><th>So luong</th><th>Gia</th><th>Tong</th></tr></thead>
                <tbody>
                <?php foreach ($items as $item): ?>
                    <tr><td><?php echo h($item['title']); ?></td><td><?php echo (int) $item['quantity']; ?></td><td><?php echo money($item['price']); ?></td><td><?php echo money($item['total']); ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
