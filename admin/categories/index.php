<?php
require_once __DIR__ . '/../../includes/auth.php';
requireRole('admin');
$pageTitle = 'Danh muc';
require_once __DIR__ . '/../../includes/admin_header.php';
$edit = null;
if (isset($_GET['edit'])) {
    $stmt = db()->prepare('SELECT * FROM categories WHERE id = ?');
    $stmt->execute([(int) $_GET['edit']]);
    $edit = $stmt->fetch();
}
if (isset($_GET['delete'])) {
    db()->prepare('DELETE FROM categories WHERE id = ?')->execute([(int) $_GET['delete']]);
    redirect('index.php');
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!empty($_POST['id'])) {
        db()->prepare('UPDATE categories SET name=?, description=? WHERE id=?')->execute([trim($_POST['name']), trim($_POST['description']), (int) $_POST['id']]);
    } else {
        db()->prepare('INSERT INTO categories (name, description) VALUES (?, ?)')->execute([trim($_POST['name']), trim($_POST['description'])]);
    }
    redirect('index.php');
}
$categories = db()->query('SELECT * FROM categories ORDER BY id DESC')->fetchAll();
?>
<form class="form-card compact-form" method="post">
    <input type="hidden" name="id" value="<?php echo h($edit['id'] ?? ''); ?>">
    <label>Ten danh muc <input name="name" value="<?php echo h($edit['name'] ?? ''); ?>" required></label>
    <label>Mo ta <input name="description" value="<?php echo h($edit['description'] ?? ''); ?>"></label>
    <button><?php echo $edit ? 'Cap nhat' : 'Them'; ?></button>
</form>
<div class="table-wrap"><table><thead><tr><th>ID</th><th>Ten</th><th>Mo ta</th><th></th></tr></thead><tbody>
<?php foreach ($categories as $c): ?><tr><td><?php echo (int) $c['id']; ?></td><td><?php echo h($c['name']); ?></td><td><?php echo h($c['description']); ?></td><td><a href="?edit=<?php echo (int) $c['id']; ?>">Sua</a> | <a href="?delete=<?php echo (int) $c['id']; ?>" onclick="return confirm('Xoa?')">Xoa</a></td></tr><?php endforeach; ?>
</tbody></table></div>
<?php require_once __DIR__ . '/../../includes/admin_footer.php'; ?>
