<?php
$pageTitle = 'Dashboard';
require_once __DIR__ . '/../includes/admin_header.php';

if ($admin['role'] === 'staff') {
    redirect(appUrl('admin/sales/index.php'));
}

$scopeBranchId = scopedBranchId($admin);
$revenueWhere = "order_status <> 'cancelled' AND payment_status <> 'refunded'";
$branchFilterSql = $scopeBranchId > 0 ? ' AND branch_id = ' . $scopeBranchId : '';
$orderBranchWhere = $scopeBranchId > 0 ? ' WHERE branch_id = ' . $scopeBranchId : '';
$orderBranchAnd = $scopeBranchId > 0 ? ' AND branch_id = ' . $scopeBranchId : '';
$orderAliasBranchAnd = $scopeBranchId > 0 ? ' AND o.branch_id = ' . $scopeBranchId : '';
$today = date('Y-m-d');
$monthStart = date('Y-m-01');

$totalRevenue = (float) db()->query("SELECT COALESCE(SUM(total_amount),0) FROM orders WHERE $revenueWhere $branchFilterSql")->fetchColumn();

$stmt = db()->prepare("SELECT COALESCE(SUM(total_amount),0) FROM orders WHERE $revenueWhere $branchFilterSql AND DATE(created_at) = ?");
$stmt->execute([$today]);
$todayRevenue = (float) $stmt->fetchColumn();

$stmt = db()->prepare("SELECT COALESCE(SUM(total_amount),0) FROM orders WHERE $revenueWhere $branchFilterSql AND DATE(created_at) BETWEEN ? AND ?");
$stmt->execute([$monthStart, $today]);
$monthRevenue = (float) $stmt->fetchColumn();

$totalOrders = (int) db()->query("SELECT COUNT(*) FROM orders $orderBranchWhere")->fetchColumn();
$pendingOrders = (int) db()->query("SELECT COUNT(*) FROM orders WHERE order_status = 'pending' $orderBranchAnd")->fetchColumn();
$completedOrders = (int) db()->query("SELECT COUNT(*) FROM orders WHERE order_status = 'completed' $orderBranchAnd")->fetchColumn();
$cancelledOrders = (int) db()->query("SELECT COUNT(*) FROM orders WHERE order_status = 'cancelled' $orderBranchAnd")->fetchColumn();
$totalBooks = (int) db()->query('SELECT COUNT(*) FROM books')->fetchColumn();
$totalCustomers = (int) db()->query("SELECT COUNT(*) FROM users WHERE role = 'customer'")->fetchColumn();
$lowStockCount = (int) db()->query('SELECT COUNT(*) FROM branch_inventory WHERE quantity <= 5' . ($scopeBranchId > 0 ? ' AND branch_id = ' . $scopeBranchId : ''))->fetchColumn();

$recentOrders = db()->query("SELECT o.*, br.name AS branch_name FROM orders o LEFT JOIN branches br ON br.id = o.branch_id WHERE 1=1 $orderAliasBranchAnd ORDER BY o.created_at DESC LIMIT 8")->fetchAll();

$lowStock = db()->query("SELECT b.title, br.name AS branch_name, bi.quantity, b.status
    FROM branch_inventory bi
    JOIN books b ON b.id = bi.book_id
    JOIN branches br ON br.id = bi.branch_id
    WHERE bi.quantity <= 5" . ($scopeBranchId > 0 ? ' AND bi.branch_id = ' . $scopeBranchId : '') . "
    ORDER BY bi.quantity ASC, b.title ASC
    LIMIT 10")->fetchAll();

$topBooks = db()->query("SELECT b.title, COALESCE(SUM(oi.quantity),0) AS sold, COALESCE(SUM(oi.total),0) AS revenue
    FROM order_items oi
    JOIN books b ON b.id = oi.book_id
    JOIN orders o ON o.id = oi.order_id
    WHERE o.order_status <> 'cancelled' AND o.payment_status <> 'refunded' $orderAliasBranchAnd
    GROUP BY b.id, b.title
    ORDER BY sold DESC, revenue DESC
    LIMIT 10")->fetchAll();

$branchCount = $scopeBranchId > 0 ? 1 : (int) db()->query('SELECT COUNT(*) FROM branches')->fetchColumn();
$branchStats = [];
if ($branchCount > 1) {
    $branchStats = db()->query("SELECT br.name AS branch_name, COUNT(o.id) AS order_count, COALESCE(SUM(CASE WHEN o.order_status <> 'cancelled' AND o.payment_status <> 'refunded' THEN o.total_amount ELSE 0 END),0) AS revenue
        FROM branches br
        LEFT JOIN orders o ON o.branch_id = br.id
        " . ($scopeBranchId > 0 ? 'WHERE br.id = ' . $scopeBranchId : '') . "
        GROUP BY br.id, br.name
        ORDER BY revenue DESC, order_count DESC")->fetchAll();
}
?>
<p class="small-note">Doanh thu được tính từ các đơn chưa hủy và chưa hoàn tiền. Đơn đã hủy hoặc hoàn tiền không được cộng doanh thu.</p>

<section class="stats-grid dashboard-stats">
    <div class="stat-card"><span>Tổng doanh thu</span><strong><?php echo money($totalRevenue); ?></strong></div>
    <div class="stat-card"><span>Doanh thu hôm nay</span><strong><?php echo money($todayRevenue); ?></strong></div>
    <div class="stat-card"><span>Doanh thu tháng này</span><strong><?php echo money($monthRevenue); ?></strong></div>
    <div class="stat-card"><span>Tổng đơn hàng</span><strong><?php echo $totalOrders; ?></strong></div>
    <div class="stat-card"><span>Đơn chờ xử lý</span><strong><?php echo $pendingOrders; ?></strong></div>
    <div class="stat-card"><span>Đơn hoàn thành</span><strong><?php echo $completedOrders; ?></strong></div>
    <div class="stat-card"><span>Đơn đã hủy</span><strong><?php echo $cancelledOrders; ?></strong></div>
    <div class="stat-card"><span>Tổng sách</span><strong><?php echo $totalBooks; ?></strong></div>
    <div class="stat-card"><span>Tổng khách hàng</span><strong><?php echo $totalCustomers; ?></strong></div>
    <div class="stat-card"><span>Sách sắp hết hàng</span><strong><?php echo $lowStockCount; ?></strong></div>
</section>

<section class="dashboard-grid">
    <div class="panel">
        <h2>Đơn hàng gần đây</h2>
        <div class="table-wrap"><table><thead><tr><th>Mã đơn</th><th>Khách hàng</th><th>Chi nhánh</th><th>Tổng tiền</th><th>Trạng thái</th><th>Ngày đặt</th></tr></thead><tbody>
        <?php foreach ($recentOrders as $order): ?>
            <tr>
                <td><a href="orders/detail.php?id=<?php echo (int) $order['id']; ?>">#<?php echo (int) $order['id']; ?></a></td>
                <td><?php echo h($order['customer_name']); ?></td>
                <td><?php echo h($order['branch_name'] ?? ''); ?></td>
                <td><?php echo money($order['total_amount']); ?></td>
                <td><?php echo h($order['order_status']); ?></td>
                <td><?php echo h(date('d/m/Y H:i', strtotime($order['created_at']))); ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$recentOrders): ?><tr><td colspan="6">Chưa có đơn hàng.</td></tr><?php endif; ?>
        </tbody></table></div>
    </div>

    <div class="panel">
        <h2>Sách sắp hết hàng</h2>
        <div class="table-wrap"><table><thead><tr><th>Tên sách</th><th>Chi nhánh</th><th>Tồn kho</th><th>Trạng thái</th></tr></thead><tbody>
        <?php foreach ($lowStock as $book): ?>
            <tr><td><?php echo h($book['title']); ?></td><td><?php echo h($book['branch_name']); ?></td><td><?php echo (int) $book['quantity']; ?></td><td><?php echo h($book['status']); ?></td></tr>
        <?php endforeach; ?>
        <?php if (!$lowStock): ?><tr><td colspan="4">Không có sách sắp hết hàng.</td></tr><?php endif; ?>
        </tbody></table></div>
    </div>

    <div class="panel">
        <h2>Top sách bán chạy</h2>
        <div class="table-wrap"><table><thead><tr><th>Tên sách</th><th>Số lượng bán</th><th>Doanh thu</th></tr></thead><tbody>
        <?php foreach ($topBooks as $book): ?>
            <tr><td><?php echo h($book['title']); ?></td><td><?php echo (int) $book['sold']; ?></td><td><?php echo money($book['revenue']); ?></td></tr>
        <?php endforeach; ?>
        <?php if (!$topBooks): ?><tr><td colspan="3">Chưa có dữ liệu bán hàng.</td></tr><?php endif; ?>
        </tbody></table></div>
    </div>

    <?php if ($branchStats): ?>
        <div class="panel">
            <h2>Doanh thu theo chi nhánh</h2>
            <div class="table-wrap"><table><thead><tr><th>Chi nhánh</th><th>Số đơn hàng</th><th>Doanh thu</th></tr></thead><tbody>
            <?php foreach ($branchStats as $branch): ?>
                <tr><td><?php echo h($branch['branch_name']); ?></td><td><?php echo (int) $branch['order_count']; ?></td><td><?php echo money($branch['revenue']); ?></td></tr>
            <?php endforeach; ?>
            </tbody></table></div>
        </div>
    <?php endif; ?>
</section>
<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
