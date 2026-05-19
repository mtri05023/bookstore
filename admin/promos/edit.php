<?php
require_once __DIR__ . '/../../includes/auth.php';
requireRole('admin');
$pageTitle = 'Sua ma khuyen mai';
require_once __DIR__ . '/../../includes/admin_header.php';
$id = (int) ($_GET['id'] ?? 0);
$stmt = db()->prepare('SELECT * FROM promo_codes WHERE id=?');
$stmt->execute([$id]);
$promo = $stmt->fetch();
if (!$promo) { redirect('index.php'); }
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $stmt = db()->prepare('UPDATE promo_codes SET code=?, discount_type=?, discount_value=?, min_order_amount=?, start_date=?, end_date=?, usage_limit=?, status=? WHERE id=?');
    $stmt->execute([strtoupper(trim($_POST['code'])), $_POST['discount_type'], (float) $_POST['discount_value'], (float) $_POST['min_order_amount'], $_POST['start_date'], $_POST['end_date'], (int) $_POST['usage_limit'], $_POST['status'], $id]);
    redirect('index.php');
}
?>
<form class="form-card" method="post">
    <label>Code <input name="code" value="<?php echo h($promo['code']); ?>" required></label>
    <label>Kieu giam <select name="discount_type"><option value="percent" <?php echo $promo['discount_type'] === 'percent' ? 'selected' : ''; ?>>percent</option><option value="fixed" <?php echo $promo['discount_type'] === 'fixed' ? 'selected' : ''; ?>>fixed</option></select></label>
    <label>Gia tri <input type="number" name="discount_value" value="<?php echo h($promo['discount_value']); ?>" min="0" required></label>
    <label>Don toi thieu <input type="number" name="min_order_amount" value="<?php echo h($promo['min_order_amount']); ?>" min="0"></label>
    <label>Ngay bat dau <input type="date" name="start_date" value="<?php echo h($promo['start_date']); ?>" required></label>
    <label>Ngay ket thuc <input type="date" name="end_date" value="<?php echo h($promo['end_date']); ?>" required></label>
    <label>Gioi han dung <input type="number" name="usage_limit" value="<?php echo (int) $promo['usage_limit']; ?>" min="1"></label>
    <label>Trang thai <select name="status"><option value="active" <?php echo $promo['status'] === 'active' ? 'selected' : ''; ?>>active</option><option value="inactive" <?php echo $promo['status'] === 'inactive' ? 'selected' : ''; ?>>inactive</option></select></label>
    <button>Luu</button>
</form>
<?php require_once __DIR__ . '/../../includes/admin_footer.php'; ?>
