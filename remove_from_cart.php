<?php
require_once __DIR__ . '/config/db.php';

$bookId = (int) ($_POST['book_id'] ?? 0);

if ($bookId > 0 && isset($_SESSION['cart'][$bookId])) {
    unset($_SESSION['cart'][$bookId]);
    $_SESSION['cart_messages'] = ['Da xoa sach khoi gio hang.'];
}

redirect('cart.php');
