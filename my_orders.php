<?php
require_once __DIR__ . '/includes/auth.php';
$user = requireLogin();

$stmt = db()->prepare('SELECT o.*, b.name AS branch_name FROM orders o LEFT JOIN branches b ON b.id = o.branch_id WHERE o.user_id = ? ORDER BY o.created_at DESC');
$stmt->execute([$user['id']]);
$orders = $stmt->fetchAll();

$pageTitle = 'Don hang cua toi';
require __DIR__ . '/includes/header.php';
?>
<main class="container section">
    <h1>Don hang cua toi</h1>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Ma</th><th>Ngay</th><th>Chi nhanh</th><th>Tong tien</th><th>Trang thai</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($orders as $order): ?>
                <tr>
                    <td>#<?php echo (int) $order['id']; ?></td>
                    <td><?php echo h($order['created_at']); ?></td>
                    <td><?php echo h($order['branch_name']); ?></td>
                    <td><?php echo money($order['total_amount']); ?></td>
                    <td><?php echo h($order['order_status']); ?></td>
                    <td><a href="order_detail.php?id=<?php echo (int) $order['id']; ?>">Chi tiet</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
