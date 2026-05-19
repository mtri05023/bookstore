<?php
require_once __DIR__ . '/../../includes/auth.php';
requireRole('admin');
$pageTitle = 'Tao ma khuyen mai';
require_once __DIR__ . '/../../includes/admin_header.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $stmt = db()->prepare('INSERT INTO promo_codes (code, discount_type, discount_value, min_order_amount, start_date, end_date, usage_limit, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
    $stmt->execute([strtoupper(trim($_POST['code'])), $_POST['discount_type'], (float) $_POST['discount_value'], (float) $_POST['min_order_amount'], $_POST['start_date'], $_POST['end_date'], (int) $_POST['usage_limit'], $_POST['status']]);
    redirect('index.php');
}
?>
<form class="form-card" method="post">
    <label>Code <input name="code" required></label>
    <label>Kieu giam <select name="discount_type"><option value="percent">percent</option><option value="fixed">fixed</option></select></label>
    <label>Gia tri <input type="number" name="discount_value" min="0" required></label>
    <label>Don toi thieu <input type="number" name="min_order_amount" min="0" value="0"></label>
    <label>Ngay bat dau <input type="date" name="start_date" required></label>
    <label>Ngay ket thuc <input type="date" name="end_date" required></label>
    <label>Gioi han dung <input type="number" name="usage_limit" min="1" value="100"></label>
    <label>Trang thai <select name="status"><option value="active">active</option><option value="inactive">inactive</option></select></label>
    <button>Tao ma</button>
</form>
<?php require_once __DIR__ . '/../../includes/admin_footer.php'; ?>
