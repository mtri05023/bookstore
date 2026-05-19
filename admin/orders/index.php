<?php
$pageTitle = 'Don hang';
require_once __DIR__ . '/../../includes/admin_header.php';
$status = $_GET['status'] ?? '';
$scopeBranchId = scopedBranchId($admin);
$validStatuses = ['pending','confirmed','shipping','completed','cancelled'];
if (!in_array($status, $validStatuses, true)) {
    $status = '';
}

$sql = 'SELECT o.*, u.email, staff.name AS staff_name, br.name AS branch_name FROM orders o LEFT JOIN users u ON u.id=o.user_id LEFT JOIN users staff ON staff.id=o.staff_id LEFT JOIN branches br ON br.id=o.branch_id WHERE 1=1';
$params = [];
if ($status !== '') {
    $sql .= ' AND o.order_status = ?';
    $params[] = $status;
}
if ($scopeBranchId > 0) {
    $sql .= ' AND o.branch_id = ?';
    $params[] = $scopeBranchId;
}
$sql .= ' ORDER BY o.created_at DESC';
$stmt = db()->prepare($sql);
$stmt->execute($params);
$orders = $stmt->fetchAll();
?>
<form class="filter-form" method="get">
    <select name="status"><option value="">Tat ca trang thai</option><?php foreach (['pending','confirmed','shipping','completed','cancelled'] as $s): ?><option value="<?php echo $s; ?>" <?php echo $status === $s ? 'selected' : ''; ?>><?php echo $s; ?></option><?php endforeach; ?></select>
    <button>Loc</button>
</form>
<div class="table-wrap"><table><thead><tr><th>Ma</th><th>Khach</th><th>Chi nhanh</th><th>Loai</th><th>Nhan vien</th><th>Tong</th><th>Don</th><th>Thanh toan</th><th></th></tr></thead><tbody>
<?php foreach ($orders as $o): ?><tr><td>#<?php echo (int) $o['id']; ?></td><td><?php echo h($o['customer_name']); ?><br><small><?php echo h($o['email']); ?></small></td><td><?php echo h($o['branch_name']); ?></td><td><?php echo h($o['order_type'] ?? 'online'); ?></td><td><?php echo h($o['staff_name'] ?? ''); ?></td><td><?php echo money($o['total_amount']); ?></td><td><?php echo h($o['order_status']); ?></td><td><?php echo h($o['payment_status']); ?></td><td><a href="detail.php?id=<?php echo (int) $o['id']; ?>">Chi tiet</a></td></tr><?php endforeach; ?>
</tbody></table></div>
<?php require_once __DIR__ . '/../../includes/admin_footer.php'; ?>
