<?php
require_once __DIR__ . '/auth.php';
$admin = requireAdminArea();
$pageTitle = $pageTitle ?? 'Admin';
$isSystemAdmin = $admin['role'] === 'admin';
$isBranchManager = $admin['role'] === 'branch_manager';
$isStaff = $admin['role'] === 'staff';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo h($pageTitle); ?> - Admin</title>
    <link rel="stylesheet" href="<?php echo h(appUrl('assets/css/style.css')); ?>">
</head>
<body>
<div class="admin-shell">
    <aside class="admin-sidebar">
        <a class="admin-brand" href="<?php echo h(appUrl('admin/index.php')); ?>">Admin</a>
        <?php if (!$isStaff): ?><a href="<?php echo h(appUrl('admin/index.php')); ?>">Dashboard</a><?php endif; ?>
        <?php if ($isStaff): ?><a href="<?php echo h(appUrl('admin/sales/index.php')); ?>">Ban hang tai quay</a><?php endif; ?>
        <?php if ($isSystemAdmin): ?>
        <a href="<?php echo h(appUrl('admin/books/index.php')); ?>">Sach</a>
        <a href="<?php echo h(appUrl('admin/categories/index.php')); ?>">Danh muc</a>
        <?php endif; ?>
        <a href="<?php echo h(appUrl('admin/orders/index.php')); ?>">Don hang</a>
        <?php if (!$isStaff): ?><a href="<?php echo h(appUrl('admin/reports/revenue.php')); ?>">Doanh thu</a><?php endif; ?>
        <a href="<?php echo h(appUrl('admin/inventory/index.php')); ?>">Ton kho</a>
        <?php if ($isSystemAdmin): ?>
        <a href="<?php echo h(appUrl('admin/promos/index.php')); ?>">Khuyen mai</a>
        <a href="<?php echo h(appUrl('admin/branches/index.php')); ?>">Chi nhanh</a>
        <a href="<?php echo h(appUrl('admin/users/index.php')); ?>">Tai khoan</a>
        <?php elseif ($isBranchManager): ?>
        <a href="<?php echo h(appUrl('admin/sales/index.php')); ?>">Ban hang tai quay</a>
        <?php endif; ?>
        <a href="<?php echo h(appUrl('index.php')); ?>">Ve website</a>
        <a href="<?php echo h(appUrl('admin/logout.php')); ?>">Dang xuat</a>
    </aside>
    <main class="admin-main">
        <div class="admin-topbar">
            <h1><?php echo h($pageTitle); ?></h1>
            <span><?php echo h($admin['name']); ?> (<?php echo h($admin['role']); ?>)</span>
        </div>
