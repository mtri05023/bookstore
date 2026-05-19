<?php
$pageTitle = 'Chi tiet don hang';
require_once __DIR__ . '/../../includes/admin_header.php';
$id = (int) ($_GET['id'] ?? 0);

$stmt = db()->prepare('SELECT o.*, u.email, staff.name AS staff_name, br.name AS branch_name FROM orders o LEFT JOIN users u ON u.id=o.user_id LEFT JOIN users staff ON staff.id=o.staff_id LEFT JOIN branches br ON br.id=o.branch_id WHERE o.id=?');
$stmt->execute([$id]);
$order = $stmt->fetch();
if (!$order) { redirect('index.php'); }

requireBranchAccess((int) $order['branch_id']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!in_array($admin['role'], ['admin', 'branch_manager'], true)) {
        http_response_code(403);
        exit('Khong co quyen cap nhat don hang.');
    }
    db()->prepare('UPDATE orders SET order_status=?, payment_status=? WHERE id=?')->execute([$_POST['order_status'], $_POST['payment_status'], $id]);
    redirect('detail.php?id=' . $id);
}

$stmt = db()->prepare('SELECT oi.*, b.title FROM order_items oi JOIN books b ON b.id=oi.book_id WHERE oi.order_id=?');
$stmt->execute([$id]);
$items = $stmt->fetchAll();
?>
<section class="details-grid">
    <div class="form-card">
        <h2>Cap nhat trang thai</h2>
        <?php if ($admin['role'] === 'staff'): ?>
            <p class="small-note">Nhan vien chi duoc xem don hang chi nhanh, khong duoc cap nhat trang thai.</p>
        <?php else: ?>
        <form method="post">
            <label>Trang thai don <select name="order_status"><?php foreach (['pending','confirmed','shipping','completed','cancelled'] as $s): ?><option value="<?php echo $s; ?>" <?php echo $order['order_status'] === $s ? 'selected' : ''; ?>><?php echo $s; ?></option><?php endforeach; ?></select></label>
            <label>Thanh toan <select name="payment_status"><?php foreach (['unpaid','paid','refunded'] as $s): ?><option value="<?php echo $s; ?>" <?php echo $order['payment_status'] === $s ? 'selected' : ''; ?>><?php echo $s; ?></option><?php endforeach; ?></select></label>
            <button>Cap nhat</button>
        </form>
        <?php endif; ?>
    </div>
    <div class="cart-summary">
        <h2>Don #<?php echo (int) $order['id']; ?></h2>
        <p><?php echo h($order['customer_name']); ?> - <?php echo h($order['customer_phone']); ?></p>
        <p><?php echo h($order['customer_address']); ?></p>
        <p>Chi nhanh: <?php echo h($order['branch_name']); ?></p>
        <p>Loai don: <?php echo h($order['order_type'] ?? 'online'); ?></p>
        <?php if (!empty($order['staff_name'])): ?><p>Nhan vien: <?php echo h($order['staff_name']); ?></p><?php endif; ?>
        <div class="summary-row"><span>Tam tinh</span><strong><?php echo money($order['subtotal']); ?></strong></div>
        <div class="summary-row"><span>Giam gia</span><strong><?php echo money($order['discount_amount']); ?></strong></div>
        <div class="summary-row total"><span>Tong</span><strong><?php echo money($order['total_amount']); ?></strong></div>
    </div>
</section>
<div class="table-wrap"><table><thead><tr><th>Sach</th><th>SL</th><th>Gia</th><th>Tong</th></tr></thead><tbody><?php foreach ($items as $i): ?><tr><td><?php echo h($i['title']); ?></td><td><?php echo (int) $i['quantity']; ?></td><td><?php echo money($i['price']); ?></td><td><?php echo money($i['total']); ?></td></tr><?php endforeach; ?></tbody></table></div>
<?php require_once __DIR__ . '/../../includes/admin_footer.php'; ?>
