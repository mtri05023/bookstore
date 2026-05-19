<?php
require_once __DIR__ . '/../../includes/auth.php';
requireRole('admin');
$pageTitle = 'Ma khuyen mai';
require_once __DIR__ . '/../../includes/admin_header.php';
if (isset($_GET['toggle'])) {
    $stmt = db()->prepare("UPDATE promo_codes SET status = IF(status='active','inactive','active') WHERE id=?");
    $stmt->execute([(int) $_GET['toggle']]);
    redirect('index.php');
}
$promos = db()->query('SELECT * FROM promo_codes ORDER BY id DESC')->fetchAll();
?>
<div class="admin-actions"><a class="primary-button" href="create.php">Tao ma</a></div>
<div class="table-wrap"><table><thead><tr><th>Code</th><th>Kieu</th><th>Gia tri</th><th>Don toi thieu</th><th>Han</th><th>Da dung</th><th>Trang thai</th><th></th></tr></thead><tbody>
<?php foreach ($promos as $p): ?><tr><td><?php echo h($p['code']); ?></td><td><?php echo h($p['discount_type']); ?></td><td><?php echo h($p['discount_value']); ?></td><td><?php echo money($p['min_order_amount']); ?></td><td><?php echo h($p['start_date']); ?> - <?php echo h($p['end_date']); ?></td><td><?php echo (int) $p['used_count']; ?>/<?php echo (int) $p['usage_limit']; ?></td><td><?php echo h($p['status']); ?></td><td><a href="edit.php?id=<?php echo (int) $p['id']; ?>">Sua</a> | <a href="?toggle=<?php echo (int) $p['id']; ?>">Bat/tat</a></td></tr><?php endforeach; ?>
</tbody></table></div>
<?php require_once __DIR__ . '/../../includes/admin_footer.php'; ?>
