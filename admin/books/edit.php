<?php
require_once __DIR__ . '/../../includes/auth.php';
requireRole('admin');
$pageTitle = 'Sua sach';
require_once __DIR__ . '/../../includes/admin_header.php';
$id = (int) ($_GET['id'] ?? 0);
$book = findBook($id);
if (!$book) { redirect('index.php'); }
$categories = db()->query('SELECT * FROM categories ORDER BY name')->fetchAll();
$branches = db()->query("SELECT * FROM branches WHERE status = 'active' ORDER BY name")->fetchAll();
$inventoryStmt = db()->prepare('SELECT branch_id, quantity FROM branch_inventory WHERE book_id = ?');
$inventoryStmt->execute([$id]);
$inventoryByBranch = [];
foreach ($inventoryStmt->fetchAll() as $inventoryRow) {
    $inventoryByBranch[(int) $inventoryRow['branch_id']] = (int) $inventoryRow['quantity'];
}
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $branchQuantities = $_POST['branch_quantity'] ?? [];
        $totalStock = 0;
        foreach ($branches as $branch) {
            $quantity = max(0, (int) ($branchQuantities[$branch['id']] ?? 0));
            $totalStock += $quantity;
        }

        if ($totalStock <= 0 && $_POST['status'] === 'active') {
            throw new RuntimeException('Sach dang ban phai co ton kho o it nhat 1 chi nhanh.');
        }

        $image = uploadBookImage('image_file', $book['image'], $_POST['image_url'] ?? null);
        db()->beginTransaction();
        $stmt = db()->prepare('UPDATE books SET title=?, author=?, price=?, description=?, image=?, category_id=?, stock_quantity=?, status=? WHERE id=?');
        $stmt->execute([
            trim($_POST['title']), trim($_POST['author']), (float) $_POST['price'], trim($_POST['description']),
            $image, (int) $_POST['category_id'], $totalStock, $_POST['status'], $id
        ]);

        $inventoryUpsert = db()->prepare('INSERT INTO branch_inventory (branch_id, book_id, quantity) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE quantity = VALUES(quantity)');
        foreach ($branches as $branch) {
            $quantity = max(0, (int) ($branchQuantities[$branch['id']] ?? 0));
            $inventoryUpsert->execute([(int) $branch['id'], $id, $quantity]);
        }

        db()->commit();
        redirect('index.php');
    } catch (Throwable $e) {
        if (db()->inTransaction()) {
            db()->rollBack();
        }
        $error = $e->getMessage();
    }
}
?>
<?php if ($error): ?><p class="alert error"><?php echo h($error); ?></p><?php endif; ?>
<form class="form-card" method="post" enctype="multipart/form-data">
    <label>Ten sach <input name="title" value="<?php echo h($book['title']); ?>" required></label>
    <label>Tac gia <input name="author" value="<?php echo h($book['author']); ?>" required></label>
    <label>Gia <input type="number" name="price" min="0" value="<?php echo h($book['price']); ?>" required></label>
    <label>Mo ta <textarea name="description" rows="4" required><?php echo h($book['description']); ?></textarea></label>
    <label>Anh sach
        <input type="file" name="image_file" accept="image/png,image/jpeg,image/gif,image/webp" data-preview-input>
    </label>
    <label>Hoac URL anh
        <input type="url" name="image_url" value="<?php echo str_starts_with($book['image'], 'http://') || str_starts_with($book['image'], 'https://') ? h($book['image']) : ''; ?>" placeholder="https://example.com/book.jpg" data-preview-url>
    </label>
    <div class="image-preview">
        <img src="<?php echo h(imageUrl($book['image'])); ?>" alt="Xem truoc anh sach" data-preview-image>
    </div>
    <label>Danh muc <select name="category_id"><?php foreach ($categories as $c): ?><option value="<?php echo (int) $c['id']; ?>" <?php echo (int) $book['category_id'] === (int) $c['id'] ? 'selected' : ''; ?>><?php echo h($c['name']); ?></option><?php endforeach; ?></select></label>
    <fieldset class="branch-stock-grid">
        <legend>Ton kho theo chi nhanh</legend>
        <p class="small-note">Tong ton kho hien tai: <?php echo (int) $book['stock_quantity']; ?>. Khi luu, tong se duoc tinh lai tu cac chi nhanh.</p>
        <?php foreach ($branches as $branch): ?>
            <label><?php echo h($branch['name']); ?>
                <input type="number" name="branch_quantity[<?php echo (int) $branch['id']; ?>]" min="0" value="<?php echo (int) ($inventoryByBranch[(int) $branch['id']] ?? 0); ?>">
            </label>
        <?php endforeach; ?>
    </fieldset>
    <label>Trang thai <select name="status"><option value="active" <?php echo $book['status'] === 'active' ? 'selected' : ''; ?>>active</option><option value="hidden" <?php echo $book['status'] === 'hidden' ? 'selected' : ''; ?>>hidden</option></select></label>
    <button>Luu</button>
</form>
<script>
const input = document.querySelector('[data-preview-input]');
const urlInput = document.querySelector('[data-preview-url]');
const preview = document.querySelector('[data-preview-image]');
if (input && preview) {
    input.addEventListener('change', function () {
        const file = this.files && this.files[0];
        if (file) {
            preview.src = URL.createObjectURL(file);
        }
    });
}
if (urlInput && preview) {
    urlInput.addEventListener('input', function () {
        if (this.value.trim() !== '' && (!input || !input.files.length)) {
            preview.src = this.value.trim();
        }
    });
}
</script>
<?php require_once __DIR__ . '/../../includes/admin_footer.php'; ?>
