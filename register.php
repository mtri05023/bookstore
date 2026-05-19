<?php
require_once __DIR__ . '/config/db.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');

    if ($name === '' || $email === '' || strlen($password) < 6) {
        $error = 'Vui long nhap du thong tin, mat khau toi thieu 6 ky tu.';
    } else {
        try {
            $stmt = db()->prepare("INSERT INTO users (name, email, password, role, phone, address) VALUES (?, ?, ?, 'customer', ?, ?)");
            $stmt->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), $phone, $address]);
            $_SESSION['user_id'] = (int) db()->lastInsertId();
            redirect('index.php');
        } catch (PDOException $e) {
            $error = 'Email da ton tai.';
        }
    }
}

$pageTitle = 'Dang ky';
require __DIR__ . '/includes/header.php';
?>
<main class="container section narrow">
    <h1>Dang ky tai khoan</h1>
    <?php if ($error): ?><p class="alert error"><?php echo h($error); ?></p><?php endif; ?>
    <form class="form-card" method="post">
        <label>Ho ten <input type="text" name="name" required></label>
        <label>Email <input type="email" name="email" required></label>
        <label>Mat khau <input type="password" name="password" required minlength="6"></label>
        <label>So dien thoai <input type="text" name="phone"></label>
        <label>Dia chi <textarea name="address" rows="3"></textarea></label>
        <button type="submit">Tao tai khoan</button>
    </form>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
