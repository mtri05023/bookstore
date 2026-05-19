<?php
require_once __DIR__ . '/includes/auth.php';

$user = requireLogin();
$cartData = cartItems();
$items = $cartData['items'];
$subtotal = $cartData['subtotal'];
if (!$items) {
    redirect('cart.php');
}

$error = '';
$promoMessage = '';
$discount = 0;
$promo = null;

$branches = activeBranches();
$selectedBranchId = (int) ($_POST['branch_id'] ?? 0);
$branchStock = [];
$branchAvailability = [];
$canAnyBranchFulfill = false;

if ($branches && $items) {
    $branchIds = array_map(static fn($branch) => (int) $branch['id'], $branches);
    $bookIds = array_map(static fn($item) => (int) $item['book']['id'], $items);
    $branchPlaceholders = implode(',', array_fill(0, count($branchIds), '?'));
    $bookPlaceholders = implode(',', array_fill(0, count($bookIds), '?'));
    $stmt = db()->prepare("SELECT branch_id, book_id, quantity FROM branch_inventory WHERE branch_id IN ($branchPlaceholders) AND book_id IN ($bookPlaceholders)");
    $stmt->execute([...$branchIds, ...$bookIds]);

    foreach ($stmt->fetchAll() as $row) {
        $branchStock[(int) $row['branch_id']][(int) $row['book_id']] = (int) $row['quantity'];
    }

    foreach ($branches as $branch) {
        $branchId = (int) $branch['id'];
        $canFulfill = true;
        $lines = [];

        foreach ($items as $item) {
            $bookId = (int) $item['book']['id'];
            $available = (int) ($branchStock[$branchId][$bookId] ?? 0);
            $required = (int) $item['quantity'];

            if ($available < $required) {
                $canFulfill = false;
            }

            $lines[] = [
                'title' => $item['book']['title'],
                'required' => $required,
                'available' => $available,
            ];
        }

        $branchAvailability[$branchId] = [
            'can_fulfill' => $canFulfill,
            'lines' => $lines,
        ];
        $canAnyBranchFulfill = $canAnyBranchFulfill || $canFulfill;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $customerName = trim($_POST['customer_name'] ?? '');
    $customerPhone = trim($_POST['customer_phone'] ?? '');
    $customerAddress = trim($_POST['customer_address'] ?? '');
    $branchId = (int) ($_POST['branch_id'] ?? 0);
    $promoCode = strtoupper(trim($_POST['promo_code'] ?? ''));
    $paymentMethod = $_POST['payment_method'] ?? 'COD';
    $note = trim($_POST['note'] ?? '');

    if ($promoCode !== '') {
        $stmt = db()->prepare("SELECT * FROM promo_codes WHERE code = ? AND status = 'active' AND start_date <= CURDATE() AND end_date >= CURDATE() AND used_count < usage_limit AND min_order_amount <= ?");
        $stmt->execute([$promoCode, $subtotal]);
        $promo = $stmt->fetch();
        if ($promo) {
            $discount = $promo['discount_type'] === 'percent'
                ? $subtotal * ((float) $promo['discount_value'] / 100)
                : (float) $promo['discount_value'];
            $discount = min($discount, $subtotal);
        } else {
            $error = 'Ma khuyen mai khong hop le.';
        }
    }

    if (!$error && ($customerName === '' || $customerPhone === '' || $customerAddress === '' || $branchId <= 0)) {
        $error = 'Vui long nhap day du thong tin giao hang.';
    }

    if (!$error) {
        try {
            db()->beginTransaction();

            foreach ($items as $item) {
                $stmt = db()->prepare('SELECT stock_quantity FROM books WHERE id = ? FOR UPDATE');
                $stmt->execute([$item['book']['id']]);
                $stock = (int) $stmt->fetchColumn();
                if ($stock < $item['quantity']) {
                    throw new RuntimeException('Sach "' . $item['book']['title'] . '" khong du ton kho.');
                }

                $stmt = db()->prepare('SELECT quantity FROM branch_inventory WHERE branch_id = ? AND book_id = ? FOR UPDATE');
                $stmt->execute([$branchId, $item['book']['id']]);
                $branchStock = (int) $stmt->fetchColumn();
                if ($branchStock < $item['quantity']) {
                    throw new RuntimeException('Chi nhanh da chon khong du ton kho sach "' . $item['book']['title'] . '".');
                }
            }

            $total = $subtotal - $discount;
            $paymentStatus = $paymentMethod === 'Bank Transfer' ? 'paid' : 'unpaid';
            $stmt = db()->prepare("INSERT INTO orders (user_id, branch_id, subtotal, discount_amount, total_amount, promo_code, payment_method, payment_status, order_status, customer_name, customer_phone, customer_address, note) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending', ?, ?, ?, ?)");
            $stmt->execute([$user['id'], $branchId, $subtotal, $discount, $total, $promoCode ?: null, $paymentMethod, $paymentStatus, $customerName, $customerPhone, $customerAddress, $note]);
            $orderId = (int) db()->lastInsertId();

            foreach ($items as $item) {
                $stmt = db()->prepare('INSERT INTO order_items (order_id, book_id, quantity, price, total) VALUES (?, ?, ?, ?, ?)');
                $stmt->execute([$orderId, $item['book']['id'], $item['quantity'], $item['book']['price'], $item['total']]);
                db()->prepare('UPDATE books SET stock_quantity = stock_quantity - ? WHERE id = ?')->execute([$item['quantity'], $item['book']['id']]);
                db()->prepare('UPDATE branch_inventory SET quantity = quantity - ? WHERE branch_id = ? AND book_id = ?')->execute([$item['quantity'], $branchId, $item['book']['id']]);
            }

            if ($promo) {
                db()->prepare('UPDATE promo_codes SET used_count = used_count + 1 WHERE id = ?')->execute([$promo['id']]);
            }

            db()->commit();
            unset($_SESSION['cart']);
            redirect('order_detail.php?id=' . $orderId);
        } catch (Throwable $e) {
            if (db()->inTransaction()) {
                db()->rollBack();
            }
            $error = $e->getMessage();
        }
    }
}

$pageTitle = 'Checkout';
require __DIR__ . '/includes/header.php';
?>
<main class="container section">
    <div class="section-heading">
        <p class="eyebrow">Checkout</p>
        <h1>Thong tin thanh toan</h1>
    </div>
    <?php if ($error): ?><p class="alert error"><?php echo h($error); ?></p><?php endif; ?>
    <?php if ($promoMessage): ?><p class="alert success"><?php echo h($promoMessage); ?></p><?php endif; ?>
    <?php if (!$canAnyBranchFulfill): ?><p class="alert error">Hien khong co chi nhanh nao du ton kho cho gio hang nay.</p><?php endif; ?>
    <section class="checkout-layout">
        <form class="form-card" method="post">
            <label>Ten nguoi nhan <input type="text" name="customer_name" value="<?php echo h($_POST['customer_name'] ?? $user['name']); ?>" required></label>
            <label>So dien thoai <input type="text" name="customer_phone" value="<?php echo h($_POST['customer_phone'] ?? $user['phone']); ?>" required></label>
            <label>Dia chi nhan hang <textarea name="customer_address" rows="3" required><?php echo h($_POST['customer_address'] ?? $user['address']); ?></textarea></label>
            <label>Chi nhanh
                <select name="branch_id" required>
                    <option value="">Chon chi nhanh</option>
                    <?php foreach ($branches as $branch): ?>
                        <?php
                        $branchId = (int) $branch['id'];
                        $available = $branchAvailability[$branchId]['can_fulfill'] ?? false;
                        ?>
                        <option value="<?php echo $branchId; ?>" <?php echo $selectedBranchId === $branchId ? 'selected' : ''; ?> <?php echo $available ? '' : 'disabled'; ?>>
                            <?php echo h($branch['name'] . ($available ? ' - du hang' : ' - khong du ton kho')); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <div class="branch-stock-list">
                <?php foreach ($branches as $branch): ?>
                    <?php
                    $branchId = (int) $branch['id'];
                    $availability = $branchAvailability[$branchId] ?? ['can_fulfill' => false, 'lines' => []];
                    ?>
                    <section class="branch-stock-card <?php echo $availability['can_fulfill'] ? 'available' : 'unavailable'; ?>">
                        <h3><?php echo h($branch['name']); ?></h3>
                        <p><?php echo $availability['can_fulfill'] ? 'Du hang cho gio nay' : 'Khong du ton kho'; ?></p>
                        <?php foreach ($availability['lines'] as $line): ?>
                            <div class="branch-stock-row">
                                <span><?php echo h($line['title']); ?></span>
                                <strong><?php echo (int) $line['available']; ?> / can <?php echo (int) $line['required']; ?></strong>
                            </div>
                        <?php endforeach; ?>
                    </section>
                <?php endforeach; ?>
            </div>
            <label>Ma khuyen mai <input type="text" name="promo_code" value="<?php echo h($_POST['promo_code'] ?? ''); ?>"></label>
            <label>Phuong thuc thanh toan
                <select name="payment_method">
                    <option value="COD">COD</option>
                    <option value="Bank Transfer">Bank Transfer</option>
            </select>
            </label>
            <label>Ghi chu <textarea name="note" rows="3"></textarea></label>
            <button type="submit" <?php echo $canAnyBranchFulfill ? '' : 'disabled'; ?>>Dat hang</button>
        </form>
        <aside class="cart-summary">
            <h2>Don hang</h2>
            <?php foreach ($items as $item): ?>
                <div class="summary-row"><span><?php echo h($item['book']['title']); ?> x <?php echo (int) $item['quantity']; ?></span><strong><?php echo money($item['total']); ?></strong></div>
            <?php endforeach; ?>
            <div class="summary-row total"><span>Tam tinh</span><strong><?php echo money($subtotal); ?></strong></div>
            <p class="small-note">Nhap ma <strong>SALE10</strong> de duoc giam 10% neu don hang dat dieu kien.</p>
        </aside>
    </section>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
