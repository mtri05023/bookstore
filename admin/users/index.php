<?php
require_once __DIR__ . '/../../includes/auth.php';
requireRole('admin');
$pageTitle = 'Tai khoan';
require_once __DIR__ . '/../../includes/admin_header.php';

$roles = ['customer', 'staff', 'branch_manager', 'admin'];
$branches = db()->query("SELECT * FROM branches ORDER BY name")->fetchAll();
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? 'staff';
    $branchId = (int) ($_POST['branch_id'] ?? 0);
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');

    if ($name === '' || $email === '' || strlen($password) < 6 || !in_array($role, $roles, true)) {
        $error = 'Vui long nhap du thong tin, mat khau toi thieu 6 ky tu.';
    } elseif (in_array($role, ['staff', 'branch_manager'], true) && $branchId <= 0) {
        $error = 'Nhan vien va quan ly chi nhanh bat buoc phai chon chi nhanh.';
    } else {
        try {
            $stmt = db()->prepare('INSERT INTO users (name, email, password, role, branch_id, phone, address) VALUES (?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([
                $name,
                $email,
                password_hash($password, PASSWORD_DEFAULT),
                $role,
                $branchId > 0 ? $branchId : null,
                $phone,
                $address,
            ]);
            $success = 'Da tao tai khoan.';
        } catch (PDOException $e) {
            $error = 'Email da ton tai hoac du lieu khong hop le.';
        }
    }
}

$roleFilter = $_GET['role'] ?? '';
if (!in_array($roleFilter, $roles, true)) {
    $roleFilter = '';
}
$branchFilter = max(0, (int) ($_GET['branch_id'] ?? 0));

$sql = "SELECT u.*, br.name AS branch_name, COUNT(o.id) AS order_count, COALESCE(SUM(CASE WHEN o.order_status <> 'cancelled' AND o.payment_status <> 'refunded' THEN o.total_amount ELSE 0 END),0) AS total_spent
    FROM users u
    LEFT JOIN branches br ON br.id = u.branch_id
    LEFT JOIN orders o ON o.user_id = u.id";
$where = [];
$params = [];
if ($roleFilter !== '') {
    $where[] = 'u.role = ?';
    $params[] = $roleFilter;
}
if ($branchFilter > 0) {
    $where[] = 'u.branch_id = ?';
    $params[] = $branchFilter;
}
if ($where) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' GROUP BY u.id ORDER BY u.id DESC';
$stmt = db()->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll();
?>
<?php if ($error): ?><p class="alert error"><?php echo h($error); ?></p><?php endif; ?>
<?php if ($success): ?><p class="alert success"><?php echo h($success); ?></p><?php endif; ?>

<section class="panel compact-form">
    <h2>Tao tai khoan</h2>
    <form class="form-card" method="post">
        <label>Ten <input name="name" required></label>
        <label>Email <input type="email" name="email" required></label>
        <label>Mat khau <input type="password" name="password" minlength="6" required></label>
        <label>Vai tro
            <select name="role" required>
                <option value="staff">staff</option>
                <option value="branch_manager">branch_manager</option>
                <option value="customer">customer</option>
                <option value="admin">admin</option>
            </select>
        </label>
        <label>Chi nhanh
            <select name="branch_id">
                <option value="0">Khong gan chi nhanh</option>
                <?php foreach ($branches as $branch): ?>
                    <option value="<?php echo (int) $branch['id']; ?>"><?php echo h($branch['name']); ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Phone <input name="phone"></label>
        <label>Dia chi <textarea name="address" rows="2"></textarea></label>
        <button type="submit">Tao tai khoan</button>
    </form>
</section>

<form class="filter-form compact-form" method="get">
    <select name="role">
        <option value="">Tat ca vai tro</option>
        <?php foreach ($roles as $role): ?><option value="<?php echo h($role); ?>" <?php echo $roleFilter === $role ? 'selected' : ''; ?>><?php echo h($role); ?></option><?php endforeach; ?>
    </select>
    <select name="branch_id">
        <option value="0">Tat ca chi nhanh</option>
        <?php foreach ($branches as $branch): ?><option value="<?php echo (int) $branch['id']; ?>" <?php echo $branchFilter === (int) $branch['id'] ? 'selected' : ''; ?>><?php echo h($branch['name']); ?></option><?php endforeach; ?>
    </select>
    <button>Loc</button>
</form>

<div class="table-wrap"><table><thead><tr><th>ID</th><th>Ten</th><th>Email</th><th>Vai tro</th><th>Chi nhanh</th><th>Phone</th><th>Don hang</th><th>Da mua</th></tr></thead><tbody>
<?php foreach ($users as $u): ?><tr><td><?php echo (int) $u['id']; ?></td><td><?php echo h($u['name']); ?></td><td><?php echo h($u['email']); ?></td><td><?php echo h($u['role']); ?></td><td><?php echo h($u['branch_name'] ?? ''); ?></td><td><?php echo h($u['phone']); ?></td><td><?php echo (int) $u['order_count']; ?></td><td><?php echo money($u['total_spent']); ?></td></tr><?php endforeach; ?>
</tbody></table></div>
<?php require_once __DIR__ . '/../../includes/admin_footer.php'; ?>
