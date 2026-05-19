<?php
require_once __DIR__ . '/../config/db.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = db()->prepare("SELECT * FROM users WHERE email = ? AND role IN ('admin','branch_manager','staff') LIMIT 1");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $target = $user['role'] === 'staff' ? appUrl('admin/sales/index.php') : appUrl('admin/index.php');
        redirect($target);
    }

    $error = 'Tai khoan quan tri khong dung.';
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login</title>
    <link rel="stylesheet" href="<?php echo h(appUrl('assets/css/style.css')); ?>">
</head>
<body>
<main class="container section narrow">
    <h1>Dang nhap quan tri</h1>
    <?php if ($error): ?><p class="alert error"><?php echo h($error); ?></p><?php endif; ?>
    <form class="form-card" method="post">
        <label>Email <input type="email" name="email" required></label>
        <label>Mat khau <input type="password" name="password" required></label>
        <button type="submit">Dang nhap</button>
    </form>
</main>
</body>
</html>
