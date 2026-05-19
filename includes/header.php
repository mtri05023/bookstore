<?php
require_once __DIR__ . '/auth.php';
$pageTitle = $pageTitle ?? 'Bookstore';
$user = currentUser();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo h($pageTitle); ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<header class="site-header">
    <div class="container header-inner">
        <a class="brand" href="index.php">Bookstore</a>
        <nav class="main-nav">
            <a href="index.php">Trang chu</a>
            <a href="cart.php">Gio hang <span><?php echo cartCount(); ?></span></a>
            <?php if ($user): ?>
                <a href="my_orders.php">Don hang cua toi</a>
                <?php if ($user['role'] === 'admin'): ?>
                    <a href="admin/index.php">Admin</a>
                <?php endif; ?>
                <a href="logout.php">Dang xuat</a>
            <?php else: ?>
                <a href="login.php">Dang nhap</a>
                <a href="register.php">Dang ky</a>
            <?php endif; ?>
        </nav>
    </div>
</header>
