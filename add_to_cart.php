<?php
require_once __DIR__ . '/config/db.php';

$bookId = (int) ($_POST['book_id'] ?? 0);
$book = findBook($bookId);

if ($book && $book['status'] === 'active' && (int) $book['stock_quantity'] > 0) {
    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }

    $currentQuantity = (int) ($_SESSION['cart'][$bookId] ?? 0);
    if ($currentQuantity < (int) $book['stock_quantity']) {
        $_SESSION['cart'][$bookId] = $currentQuantity + 1;
        $_SESSION['cart_messages'] = ['Da them sach vao gio hang.'];
    } else {
        $_SESSION['cart_messages'] = ['So luong trong gio da dat toi da theo ton kho.'];
    }
} else {
    $_SESSION['cart_messages'] = ['Sach khong ton tai hoac da het hang.'];
}

redirect('cart.php');
