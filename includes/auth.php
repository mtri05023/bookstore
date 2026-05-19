<?php
require_once __DIR__ . '/../config/db.php';

function currentUser(): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }

    static $user = null;
    if ($user === null) {
        $stmt = db()->prepare('SELECT * FROM users WHERE id = ?');
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch() ?: null;
    }

    return $user;
}

function isLoggedIn(): bool
{
    return currentUser() !== null;
}

function isAdmin(): bool
{
    $user = currentUser();
    return $user !== null && $user['role'] === 'admin';
}

function isBranchUser(?array $user = null): bool
{
    $user = $user ?: currentUser();
    return $user !== null && in_array($user['role'], ['staff', 'branch_manager'], true);
}

function requireLogin(): array
{
    $user = currentUser();
    if ($user === null) {
        $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'] ?? 'checkout.php';
        redirect('login.php');
    }

    return $user;
}

function requireRole(array|string $roles): array
{
    $user = currentUser();
    $roles = (array) $roles;

    if ($user === null || !in_array($user['role'], $roles, true)) {
        redirect(appUrl('admin/login.php'));
    }

    return $user;
}

function requireAdmin(): array
{
    return requireRole('admin');
}

function requireAdminArea(): array
{
    return requireRole(['admin', 'branch_manager', 'staff']);
}

function requireBranchAccess(int $branchId): array
{
    $user = requireAdminArea();

    if ($user['role'] === 'admin') {
        return $user;
    }

    if ((int) ($user['branch_id'] ?? 0) !== $branchId) {
        http_response_code(403);
        exit('Khong co quyen truy cap chi nhanh nay.');
    }

    return $user;
}

function scopedBranchId(?array $user = null): int
{
    $user = $user ?: currentUser();
    if ($user && in_array($user['role'], ['staff', 'branch_manager'], true)) {
        return (int) ($user['branch_id'] ?? 0);
    }

    return 0;
}
