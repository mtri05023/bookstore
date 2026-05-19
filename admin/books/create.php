<?php
require_once __DIR__ . '/../../includes/auth.php';
requireRole('admin');
$pageTitle = 'Them sach';
require_once __DIR__ . '/../../includes/admin_header.php';
$categories = db()->query('SELECT * FROM categories ORDER BY name')->fetchAll();
$branches = db()->query("SELECT * FROM branches WHERE status = 'active' ORDER BY name")->fetchAll();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $branchQuantities = $_POST['branch_quantity'] ?? [];
        $totalStock = 0;
        foreach ($branches as $branch) {
            $quantity = max(0, (int) ($branchQuantities[$branch['id']] ?? 0));
            $totalStock += $quantity;
        }

        if ($totalStock <= 0) {
            throw new RuntimeException('Sach phai co ton kho o it nhat 1 chi nhanh.');
        }

        $image = uploadBookImage('image_file', null, $_POST['image_url'] ?? null);
        db()->beginTransaction();
        $stmt = db()->prepare('INSERT INTO books (title, author, price, description, image, category_id, stock_quantity, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([
            trim($_POST['title']), trim($_POST['author']), (float) $_POST['price'], trim($_POST['description']),
            $image, (int) $_POST['category_id'], $totalStock, $_POST['status']
        ]);
        $bookId = (int) db()->lastInsertId();

        $inventoryStmt = db()->prepare('INSERT INTO branch_inventory (branch_id, book_id, quantity) VALUES (?, ?, ?)');
        foreach ($branches as $branch) {
            $quantity = max(0, (int) ($branchQuantities[$branch['id']] ?? 0));
            $inventoryStmt->execute([(int) $branch['id'], $bookId, $quantity]);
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
    <label>Ten sach <input name="title" required></label>
    <label>Tac gia <input name="author" required></label>
    <label>Gia <input type="number" name="price" min="0" required></label>
    <label>Mo ta <textarea name="description" rows="4" required></textarea></label>
    <label>Anh sach
        <input type="file" name="image_file" accept="image/png,image/jpeg,image/gif,image/webp" data-preview-input>
    </label>
    <label>Hoac URL anh
        <input type="url" name="image_url" placeholder="https://example.com/book.jpg" data-preview-url>
    </label>
    <div class="image-preview">
        <img src="https://placehold.co/420x560/165a4c/ffffff?text=Book" alt="Xem truoc anh sach" data-preview-image>
    </div>
    <label>Danh muc <select name="category_id"><?php foreach ($categories as $c): ?><option value="<?php echo (int) $c['id']; ?>"><?php echo h($c['name']); ?></option><?php endforeach; ?></select></label>
    <fieldset class="branch-stock-grid">
        <legend>Ton kho theo chi nhanh</legend>
        <p class="small-note">Nhap so luong sach o tung chi nhanh. Tong ton kho se duoc tinh tu cac so luong nay.</p>
        <?php foreach ($branches as $branch): ?>
            <label><?php echo h($branch['name']); ?>
                <input type="number" name="branch_quantity[<?php echo (int) $branch['id']; ?>]" min="0" value="0">
            </label>
        <?php endforeach; ?>
    </fieldset>
    <label>Trang thai <select name="status"><option value="active">active</option><option value="hidden">hidden</option></select></label>
    <button>Them sach</button>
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
