<?php
require_once __DIR__ . '/config/db.php';

$messages = [];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('cart.php');
}

$removeId = (int) ($_POST['remove_id'] ?? 0);
if ($removeId > 0) {
    unset($_SESSION['cart'][$removeId]);
    $_SESSION['cart_messages'] = ['Da xoa sach khoi gio hang.'];
    redirect('cart.php');
}

$quantities = $_POST['quantities'] ?? [];
if (!is_array($quantities)) {
    $_SESSION['cart_messages'] = ['Du lieu gio hang khong hop le.'];
    redirect('cart.php');
}

foreach ($quantities as $bookId => $quantity) {
    $bookId = (int) $bookId;
    $quantity = max(0, (int) $quantity);

    if ($bookId <= 0 || !isset($_SESSION['cart'][$bookId])) {
        continue;
    }

    if ($quantity === 0) {
        unset($_SESSION['cart'][$bookId]);
        continue;
    }

    $book = findBook($bookId);
    if (!$book || $book['status'] !== 'active' || (int) $book['stock_quantity'] <= 0) {
        unset($_SESSION['cart'][$bookId]);
        $messages[] = 'Mot sach khong con duoc ban hoac da het hang nen da duoc xoa.';
        continue;
    }

    $stock = (int) $book['stock_quantity'];
    if ($quantity > $stock) {
        $quantity = $stock;
        $messages[] = 'So luong sach "' . $book['title'] . '" da duoc giam ve dung ton kho.';
    }

    $_SESSION['cart'][$bookId] = $quantity;
}

if (empty($_SESSION['cart'])) {
    unset($_SESSION['cart']);
}

$messages[] = 'Da cap nhat gio hang.';
$_SESSION['cart_messages'] = $messages;
redirect('cart.php');
