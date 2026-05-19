<?php
$pageTitle = 'Ban hang tai quay';
require_once __DIR__ . '/../../includes/admin_header.php';
requireRole(['admin', 'branch_manager', 'staff']);

$user = currentUser();
$scopeBranchId = scopedBranchId($user);
$branches = db()->query("SELECT * FROM branches WHERE status = 'active' ORDER BY name")->fetchAll();
$branchId = $scopeBranchId > 0 ? $scopeBranchId : (int) ($_GET['branch_id'] ?? ($_POST['branch_id'] ?? ($branches[0]['id'] ?? 0)));
requireBranchAccess($branchId);

$branchStmt = db()->prepare('SELECT * FROM branches WHERE id = ?');
$branchStmt->execute([$branchId]);
$branch = $branchStmt->fetch();
if (!$branch) {
    redirect(appUrl('admin/index.php'));
}

if (!isset($_SESSION['pos_cart'])) {
    $_SESSION['pos_cart'] = [];
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $bookId = (int) ($_POST['book_id'] ?? 0);
        $quantity = max(1, (int) ($_POST['quantity'] ?? 1));
        $stmt = db()->prepare("SELECT b.*, bi.quantity AS branch_quantity FROM books b JOIN branch_inventory bi ON bi.book_id = b.id WHERE b.id = ? AND bi.branch_id = ? AND b.status = 'active'");
        $stmt->execute([$bookId, $branchId]);
        $book = $stmt->fetch();

        if (!$book) {
            $error = 'Sach khong ton tai trong chi nhanh nay.';
        } else {
            $current = (int) ($_SESSION['pos_cart'][$bookId] ?? 0);
            $available = (int) $book['branch_quantity'];
            if ($current + $quantity > $available) {
                $error = 'Sach ' . $book['title'] . ': can ' . ($current + $quantity) . ', chi nhanh chi con ' . $available . '.';
            } else {
                $_SESSION['pos_cart'][$bookId] = $current + $quantity;
                $success = 'Da them sach vao don tai quay.';
            }
        }
    }

    if ($action === 'update') {
        $quantities = $_POST['quantities'] ?? [];
        if (is_array($quantities)) {
            foreach ($quantities as $bookId => $quantity) {
                $bookId = (int) $bookId;
                $quantity = max(0, (int) $quantity);
                if ($quantity === 0) {
                    unset($_SESSION['pos_cart'][$bookId]);
                } else {
                    $_SESSION['pos_cart'][$bookId] = $quantity;
                }
            }
            $success = 'Da cap nhat don tai quay.';
        }
    }

    if ($action === 'checkout') {
        $customerName = trim($_POST['customer_name'] ?? 'Khach tai quay');
        $customerPhone = trim($_POST['customer_phone'] ?? '');
        if ($customerName === '') {
            $customerName = 'Khach tai quay';
        }

        try {
            db()->beginTransaction();

            $items = [];
            $subtotal = 0;
            foreach ($_SESSION['pos_cart'] as $bookId => $quantity) {
                $bookId = (int) $bookId;
                $quantity = (int) $quantity;
                if ($quantity <= 0) {
                    continue;
                }

                $stmt = db()->prepare("SELECT b.id, b.title, b.price, bi.quantity AS branch_quantity
                    FROM books b
                    JOIN branch_inventory bi ON bi.book_id = b.id
                    WHERE b.id = ? AND bi.branch_id = ? AND b.status = 'active'
                    FOR UPDATE");
                $stmt->execute([$bookId, $branchId]);
                $book = $stmt->fetch();

                if (!$book) {
                    throw new RuntimeException('Mot sach trong don khong con duoc ban tai chi nhanh nay.');
                }

                $available = (int) $book['branch_quantity'];
                if ($available < $quantity) {
                    throw new RuntimeException('Sach ' . $book['title'] . ': can ' . $quantity . ', chi nhanh chi con ' . $available . '.');
                }

                $total = (float) $book['price'] * $quantity;
                $items[] = ['book' => $book, 'quantity' => $quantity, 'total' => $total];
                $subtotal += $total;
            }

            if (!$items) {
                throw new RuntimeException('Don tai quay dang trong.');
            }

            $stmt = db()->prepare("INSERT INTO orders (user_id, staff_id, order_type, branch_id, subtotal, discount_amount, total_amount, payment_method, payment_status, order_status, customer_name, customer_phone, customer_address, note) VALUES (?, ?, 'offline', ?, ?, 0, ?, 'COD', 'paid', 'completed', ?, ?, ?, ?)");
            $stmt->execute([
                $user['id'],
                $user['id'],
                $branchId,
                $subtotal,
                $subtotal,
                $customerName,
                $customerPhone,
                $branch['name'],
                'Ban hang tai quay',
            ]);
            $orderId = (int) db()->lastInsertId();

            $itemStmt = db()->prepare('INSERT INTO order_items (order_id, book_id, quantity, price, total) VALUES (?, ?, ?, ?, ?)');
            foreach ($items as $item) {
                $book = $item['book'];
                $quantity = (int) $item['quantity'];
                $itemStmt->execute([$orderId, $book['id'], $quantity, $book['price'], $item['total']]);
                db()->prepare('UPDATE branch_inventory SET quantity = quantity - ? WHERE branch_id = ? AND book_id = ? AND quantity >= ?')->execute([$quantity, $branchId, $book['id'], $quantity]);
                db()->prepare('UPDATE books SET stock_quantity = stock_quantity - ? WHERE id = ?')->execute([$quantity, $book['id']]);
            }

            db()->commit();
            unset($_SESSION['pos_cart']);
            redirect(appUrl('admin/orders/detail.php?id=' . $orderId));
        } catch (Throwable $e) {
            if (db()->inTransaction()) {
                db()->rollBack();
            }
            $error = $e->getMessage();
        }
    }
}

$search = trim($_GET['q'] ?? '');
$bookSql = "SELECT b.*, bi.quantity AS branch_quantity
    FROM books b
    JOIN branch_inventory bi ON bi.book_id = b.id
    WHERE bi.branch_id = ? AND b.status = 'active'";
$bookParams = [$branchId];
if ($search !== '') {
    $bookSql .= ' AND (b.title LIKE ? OR b.author LIKE ?)';
    $bookParams[] = '%' . $search . '%';
    $bookParams[] = '%' . $search . '%';
}
$bookSql .= ' ORDER BY b.title LIMIT 20';
$stmt = db()->prepare($bookSql);
$stmt->execute($bookParams);
$books = $stmt->fetchAll();

$cartItems = [];
$subtotal = 0;
foreach ($_SESSION['pos_cart'] ?? [] as $bookId => $quantity) {
    $stmt = db()->prepare("SELECT b.*, bi.quantity AS branch_quantity FROM books b JOIN branch_inventory bi ON bi.book_id = b.id WHERE b.id = ? AND bi.branch_id = ?");
    $stmt->execute([(int) $bookId, $branchId]);
    $book = $stmt->fetch();
    if (!$book) {
        continue;
    }
    $quantity = (int) $quantity;
    $lineTotal = (float) $book['price'] * $quantity;
    $cartItems[] = ['book' => $book, 'quantity' => $quantity, 'total' => $lineTotal];
    $subtotal += $lineTotal;
}
?>
<?php if ($error): ?><p class="alert error"><?php echo h($error); ?></p><?php endif; ?>
<?php if ($success): ?><p class="alert success"><?php echo h($success); ?></p><?php endif; ?>

<p class="small-note">Chi nhanh ban hang: <strong><?php echo h($branch['name']); ?></strong></p>

<?php if ($admin['role'] === 'admin'): ?>
    <form class="filter-form compact-form" method="get">
        <select name="branch_id">
            <?php foreach ($branches as $item): ?><option value="<?php echo (int) $item['id']; ?>" <?php echo $branchId === (int) $item['id'] ? 'selected' : ''; ?>><?php echo h($item['name']); ?></option><?php endforeach; ?>
        </select>
        <button>Chon chi nhanh</button>
    </form>
<?php endif; ?>

<section class="pos-layout">
    <div class="panel">
        <h2>Tim sach</h2>
        <form class="filter-form compact-form" method="get">
            <?php if ($admin['role'] === 'admin'): ?><input type="hidden" name="branch_id" value="<?php echo (int) $branchId; ?>"><?php endif; ?>
            <input name="q" value="<?php echo h($search); ?>" placeholder="Ten sach hoac tac gia">
            <button>Tim</button>
        </form>
        <div class="table-wrap"><table><thead><tr><th>Sach</th><th>Gia</th><th>Ton chi nhanh</th><th>So luong</th><th></th></tr></thead><tbody>
        <?php foreach ($books as $book): ?>
            <tr>
                <td><?php echo h($book['title']); ?><br><small><?php echo h($book['author']); ?></small></td>
                <td><?php echo money($book['price']); ?></td>
                <td><?php echo (int) $book['branch_quantity']; ?></td>
                <td>
                    <form class="inline-form" method="post">
                        <?php if ($admin['role'] === 'admin'): ?><input type="hidden" name="branch_id" value="<?php echo (int) $branchId; ?>"><?php endif; ?>
                        <input type="hidden" name="action" value="add">
                        <input type="hidden" name="book_id" value="<?php echo (int) $book['id']; ?>">
                        <input type="number" name="quantity" min="1" max="<?php echo (int) $book['branch_quantity']; ?>" value="1">
                        <button <?php echo (int) $book['branch_quantity'] <= 0 ? 'disabled' : ''; ?>>Them</button>
                    </form>
                </td>
                <td></td>
            </tr>
        <?php endforeach; ?>
        </tbody></table></div>
    </div>

    <aside class="cart-summary">
        <h2>Don tai quay</h2>
        <form method="post">
            <?php if ($admin['role'] === 'admin'): ?><input type="hidden" name="branch_id" value="<?php echo (int) $branchId; ?>"><?php endif; ?>
            <input type="hidden" name="action" value="update">
            <?php foreach ($cartItems as $item): ?>
                <div class="summary-row">
                    <span><?php echo h($item['book']['title']); ?></span>
                    <input type="number" name="quantities[<?php echo (int) $item['book']['id']; ?>]" min="0" max="<?php echo (int) $item['book']['branch_quantity']; ?>" value="<?php echo (int) $item['quantity']; ?>">
                </div>
            <?php endforeach; ?>
            <?php if ($cartItems): ?><button type="submit">Cap nhat</button><?php endif; ?>
        </form>
        <div class="summary-row total"><span>Tong tien</span><strong><?php echo money($subtotal); ?></strong></div>
        <form class="form-card" method="post">
            <?php if ($admin['role'] === 'admin'): ?><input type="hidden" name="branch_id" value="<?php echo (int) $branchId; ?>"><?php endif; ?>
            <input type="hidden" name="action" value="checkout">
            <label>Ten khach <input name="customer_name" value="Khach tai quay"></label>
            <label>So dien thoai <input name="customer_phone"></label>
            <button type="submit" <?php echo $cartItems ? '' : 'disabled'; ?>>Tao don tai quay</button>
        </form>
    </aside>
</section>
<?php require_once __DIR__ . '/../../includes/admin_footer.php'; ?>
