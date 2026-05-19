<?php
$pageTitle = 'Ton kho';
require_once __DIR__ . '/../../includes/admin_header.php';
$scopeBranchId = scopedBranchId($admin);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!in_array($admin['role'], ['admin', 'branch_manager'], true)) {
        http_response_code(403);
        exit('Khong co quyen cap nhat ton kho.');
    }
    $inventoryId = (int) $_POST['inventory_id'];
    $stmt = db()->prepare('SELECT branch_id FROM branch_inventory WHERE id=?');
    $stmt->execute([$inventoryId]);
    $inventoryBranchId = (int) $stmt->fetchColumn();
    requireBranchAccess($inventoryBranchId);

    db()->prepare('UPDATE branch_inventory SET quantity=? WHERE id=?')->execute([max(0, (int) $_POST['quantity']), $inventoryId]);

    $stmt = db()->prepare('SELECT book_id FROM branch_inventory WHERE id=?');
    $stmt->execute([$inventoryId]);
    $bookId = (int) $stmt->fetchColumn();

    if ($bookId > 0) {
        $stmt = db()->prepare('SELECT COALESCE(SUM(quantity), 0) FROM branch_inventory WHERE book_id=?');
        $stmt->execute([$bookId]);
        $totalStock = (int) $stmt->fetchColumn();
        db()->prepare('UPDATE books SET stock_quantity=? WHERE id=?')->execute([$totalStock, $bookId]);
    }

    redirect('index.php');
}

$sql = 'SELECT bi.id, br.name AS branch_name, b.title, b.stock_quantity, bi.quantity FROM branch_inventory bi JOIN branches br ON br.id=bi.branch_id JOIN books b ON b.id=bi.book_id';
$params = [];
if ($scopeBranchId > 0) {
    $sql .= ' WHERE bi.branch_id = ?';
    $params[] = $scopeBranchId;
}
$sql .= ' ORDER BY br.name, b.title';
$stmt = db()->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();
?>
<div class="table-wrap"><table><thead><tr><th>Chi nhanh</th><th>Sach</th><th>Ton tong</th><th>Ton chi nhanh</th><th>Canh bao</th><th>Cap nhat</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr>
    <td><?php echo h($r['branch_name']); ?></td><td><?php echo h($r['title']); ?></td><td><?php echo (int) $r['stock_quantity']; ?></td><td><?php echo (int) $r['quantity']; ?></td><td><?php echo (int) $r['quantity'] <= 5 ? 'Sap het' : ''; ?></td>
    <td>
        <?php if ($admin['role'] === 'staff'): ?>
            <span class="small-note">Chi xem</span>
        <?php else: ?>
            <form class="inline-form" method="post"><input type="hidden" name="inventory_id" value="<?php echo (int) $r['id']; ?>"><input type="number" name="quantity" value="<?php echo (int) $r['quantity']; ?>" min="0"><button>Luu</button></form>
        <?php endif; ?>
    </td>
</tr><?php endforeach; ?>
</tbody></table></div>
<?php require_once __DIR__ . '/../../includes/admin_footer.php'; ?>
