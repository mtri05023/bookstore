<?php
require_once __DIR__ . '/../../includes/auth.php';
requireRole('admin');
$pageTitle = 'Quan ly sach';
require_once __DIR__ . '/../../includes/admin_header.php';

$q = trim($_GET['q'] ?? '');
$sql = 'SELECT b.*, c.name AS category_name FROM books b LEFT JOIN categories c ON c.id = b.category_id';
$params = [];
if ($q !== '') {
    $sql .= ' WHERE b.title LIKE ? OR b.author LIKE ?';
    $params = ['%' . $q . '%', '%' . $q . '%'];
}
$sql .= ' ORDER BY b.id DESC';
$stmt = db()->prepare($sql);
$stmt->execute($params);
$books = $stmt->fetchAll();
?>
<div class="admin-actions">
    <form class="filter-form" method="get"><input name="q" value="<?php echo h($q); ?>" placeholder="Tim sach"><button>Tim</button></form>
    <a class="primary-button" href="create.php">Them sach</a>
</div>
<div class="table-wrap"><table>
    <thead><tr><th>ID</th><th>Ten sach</th><th>Tac gia</th><th>Gia</th><th>Ton</th><th>Trang thai</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($books as $book): ?>
        <tr>
            <td><?php echo (int) $book['id']; ?></td>
            <td><?php echo h($book['title']); ?></td>
            <td><?php echo h($book['author']); ?></td>
            <td><?php echo money($book['price']); ?></td>
            <td><?php echo (int) $book['stock_quantity']; ?></td>
            <td><?php echo h($book['status']); ?></td>
            <td><a href="edit.php?id=<?php echo (int) $book['id']; ?>">Sua</a> | <a href="delete.php?id=<?php echo (int) $book['id']; ?>" onclick="return confirm('An sach nay?')">An</a></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table></div>
<?php require_once __DIR__ . '/../../includes/admin_footer.php'; ?>
