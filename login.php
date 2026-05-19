<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = db()->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $redirect = $_SESSION['redirect_after_login'] ?? ($user['role'] === 'admin' ? 'admin/index.php' : 'index.php');
        unset($_SESSION['redirect_after_login']);
        redirect($redirect);
    }

    $error = 'Email hoac mat khau khong dung.';
}

$pageTitle = 'Dang nhap';
require __DIR__ . '/includes/header.php';
?>
<main class="container section narrow">
    <h1>Dang nhap</h1>
    <?php if ($error): ?><p class="alert error"><?php echo h($error); ?></p><?php endif; ?>
    <form class="form-card" method="post">
        <label>Email <input type="email" name="email" required></label>
        <label>Mat khau <input type="password" name="password" required></label>
        <button type="submit">Dang nhap</button>
        <p>Chua co tai khoan? <a href="register.php">Dang ky</a></p>
    </form>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
