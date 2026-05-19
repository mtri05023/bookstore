<?php
require_once __DIR__ . '/../../includes/auth.php';
requireRole('admin');
$pageTitle = 'Chi nhanh';
require_once __DIR__ . '/../../includes/admin_header.php';
$edit = null;
if (isset($_GET['edit'])) {
    $stmt = db()->prepare('SELECT * FROM branches WHERE id=?');
    $stmt->execute([(int) $_GET['edit']]);
    $edit = $stmt->fetch();
}
if (isset($_GET['delete'])) {
    db()->prepare("UPDATE branches SET status='inactive' WHERE id=?")->execute([(int) $_GET['delete']]);
    redirect('index.php');
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!empty($_POST['id'])) {
        db()->prepare('UPDATE branches SET name=?, address=?, phone=?, status=? WHERE id=?')->execute([trim($_POST['name']), trim($_POST['address']), trim($_POST['phone']), $_POST['status'], (int) $_POST['id']]);
    } else {
        db()->prepare('INSERT INTO branches (name, address, phone, status) VALUES (?, ?, ?, ?)')->execute([trim($_POST['name']), trim($_POST['address']), trim($_POST['phone']), $_POST['status']]);
    }
    redirect('index.php');
}
$branches = db()->query('SELECT * FROM branches ORDER BY id DESC')->fetchAll();
?>
<form class="form-card compact-form" method="post">
    <input type="hidden" name="id" value="<?php echo h($edit['id'] ?? ''); ?>">
    <label>Ten <input name="name" value="<?php echo h($edit['name'] ?? ''); ?>" required></label>
    <label>Dia chi <input name="address" value="<?php echo h($edit['address'] ?? ''); ?>"></label>
    <label>Phone <input name="phone" value="<?php echo h($edit['phone'] ?? ''); ?>"></label>
    <label>Trang thai <select name="status"><option value="active">active</option><option value="inactive" <?php echo ($edit['status'] ?? '') === 'inactive' ? 'selected' : ''; ?>>inactive</option></select></label>
    <button><?php echo $edit ? 'Cap nhat' : 'Them'; ?></button>
</form>
<div class="table-wrap"><table><thead><tr><th>Ten</th><th>Dia chi</th><th>Phone</th><th>Trang thai</th><th></th></tr></thead><tbody><?php foreach ($branches as $b): ?><tr><td><?php echo h($b['name']); ?></td><td><?php echo h($b['address']); ?></td><td><?php echo h($b['phone']); ?></td><td><?php echo h($b['status']); ?></td><td><a href="?edit=<?php echo (int) $b['id']; ?>">Sua</a> | <a href="?delete=<?php echo (int) $b['id']; ?>">An</a> | <a href="../inventory/index.php">Ton kho</a></td></tr><?php endforeach; ?></tbody></table></div>
<?php require_once __DIR__ . '/../../includes/admin_footer.php'; ?>
