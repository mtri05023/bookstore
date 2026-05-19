<?php
require_once __DIR__ . '/../../includes/auth.php';

$admin = requireRole(['admin', 'branch_manager']);
$validStatuses = ['pending', 'confirmed', 'shipping', 'completed', 'cancelled'];

function validReportDate(?string $value, string $fallback): string
{
    if (!$value) {
        return $fallback;
    }

    $date = DateTime::createFromFormat('Y-m-d', $value);
    return $date && $date->format('Y-m-d') === $value ? $value : $fallback;
}

function revenueReportFilters(array $validStatuses): array
{
    $from = validReportDate($_GET['from'] ?? null, date('Y-m-01'));
    $to = validReportDate($_GET['to'] ?? null, date('Y-m-d'));

    if ($from > $to) {
        [$from, $to] = [$to, $from];
    }

    $branchId = max(0, (int) ($_GET['branch_id'] ?? 0));
    $scopeBranchId = scopedBranchId();
    if ($scopeBranchId > 0) {
        $branchId = $scopeBranchId;
    }
    $status = $_GET['status'] ?? '';
    if (!in_array($status, $validStatuses, true)) {
        $status = '';
    }

    return [$from, $to, $branchId, $status];
}

function revenueReportWhere(string $from, string $to, int $branchId, string $status): array
{
    $where = ['DATE(o.created_at) BETWEEN ? AND ?'];
    $params = [$from, $to];

    if ($branchId > 0) {
        $where[] = 'o.branch_id = ?';
        $params[] = $branchId;
    }

    if ($status !== '') {
        $where[] = 'o.order_status = ?';
        $params[] = $status;
    }

    return [' WHERE ' . implode(' AND ', $where), $params];
}

function revenueReportRows(string $whereSql, array $params): array
{
    $stmt = db()->prepare("SELECT o.*, br.name AS branch_name
        FROM orders o
        LEFT JOIN branches br ON br.id = o.branch_id
        $whereSql
        ORDER BY o.created_at DESC, o.id DESC");
    $stmt->execute($params);
    return $stmt->fetchAll();
}

[$from, $to, $branchId, $status] = revenueReportFilters($validStatuses);
[$whereSql, $params] = revenueReportWhere($from, $to, $branchId, $status);

if (($_GET['export'] ?? '') === 'csv') {
    $rows = revenueReportRows($whereSql, $params);
    $fileName = 'bao-cao-doanh-thu-' . date('Y-m-d') . '.csv';

    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $fileName . '"');
    header('Pragma: no-cache');
    header('Expires: 0');

    $output = fopen('php://output', 'w');
    fwrite($output, "\xEF\xBB\xBF");
    fputcsv($output, ['Mã đơn hàng', 'Ngày đặt', 'Khách hàng', 'Số điện thoại', 'Chi nhánh', 'Trạng thái', 'Tạm tính', 'Giảm giá', 'Tổng tiền']);

    foreach ($rows as $row) {
        fputcsv($output, [
            '#' . (int) $row['id'],
            date('d/m/Y H:i', strtotime($row['created_at'])),
            $row['customer_name'],
            $row['customer_phone'],
            $row['branch_name'] ?? '',
            $row['order_status'],
            (float) $row['subtotal'],
            (float) $row['discount_amount'],
            (float) $row['total_amount'],
        ]);
    }

    fclose($output);
    exit;
}

$scopeBranchId = scopedBranchId($admin);
if ($scopeBranchId > 0) {
    $stmt = db()->prepare('SELECT * FROM branches WHERE id = ? ORDER BY name');
    $stmt->execute([$scopeBranchId]);
    $branches = $stmt->fetchAll();
} else {
    $branches = db()->query("SELECT * FROM branches ORDER BY name")->fetchAll();
}
$orders = revenueReportRows($whereSql, $params);

$summaryStmt = db()->prepare("SELECT COUNT(*) AS order_count,
        COALESCE(SUM(CASE WHEN o.order_status <> 'cancelled' AND o.payment_status <> 'refunded' THEN o.total_amount ELSE 0 END),0) AS revenue,
        COALESCE(SUM(CASE WHEN o.order_status <> 'cancelled' AND o.payment_status <> 'refunded' THEN o.discount_amount ELSE 0 END),0) AS discount_total
    FROM orders o
    $whereSql");
$summaryStmt->execute($params);
$summary = $summaryStmt->fetch();

$bestStmt = db()->prepare("SELECT b.title, SUM(oi.quantity) AS sold, SUM(oi.total) AS revenue
    FROM order_items oi
    JOIN books b ON b.id = oi.book_id
    JOIN orders o ON o.id = oi.order_id
    $whereSql
    AND o.order_status <> 'cancelled'
    AND o.payment_status <> 'refunded'
    GROUP BY b.id, b.title
    ORDER BY sold DESC, revenue DESC
    LIMIT 10");
$bestStmt->execute($params);
$best = $bestStmt->fetchAll();

$exportQuery = $_GET;
$exportQuery['export'] = 'csv';

$pageTitle = 'Bao cao doanh thu';
require_once __DIR__ . '/../../includes/admin_header.php';
?>
<p class="small-note">Doanh thu được tính từ các đơn chưa hủy và chưa hoàn tiền. Bộ lọc trạng thái vẫn có thể xem đơn đã hủy, nhưng đơn đã hủy không được cộng vào doanh thu.</p>

<form class="filter-form report-filter" method="get">
    <label>Từ ngày <input type="date" name="from" value="<?php echo h($from); ?>"></label>
    <label>Đến ngày <input type="date" name="to" value="<?php echo h($to); ?>"></label>
    <label>Chi nhánh
        <select name="branch_id">
            <?php if ($admin['role'] === 'admin'): ?><option value="0">Tất cả chi nhánh</option><?php endif; ?>
            <?php foreach ($branches as $branch): ?>
                <option value="<?php echo (int) $branch['id']; ?>" <?php echo $branchId === (int) $branch['id'] ? 'selected' : ''; ?>><?php echo h($branch['name']); ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>Trạng thái
        <select name="status">
            <option value="">Tất cả trạng thái</option>
            <?php foreach ($validStatuses as $validStatus): ?>
                <option value="<?php echo h($validStatus); ?>" <?php echo $status === $validStatus ? 'selected' : ''; ?>><?php echo h($validStatus); ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <button type="submit">Lọc</button>
    <a class="primary-button export-button" href="revenue.php?<?php echo h(http_build_query($exportQuery)); ?>">Xuất Excel</a>
</form>

<section class="stats-grid">
    <div class="stat-card"><span>Số đơn</span><strong><?php echo (int) $summary['order_count']; ?></strong></div>
    <div class="stat-card"><span>Tổng giảm giá</span><strong><?php echo money($summary['discount_total']); ?></strong></div>
    <div class="stat-card"><span>Doanh thu</span><strong><?php echo money($summary['revenue']); ?></strong></div>
</section>

<h2>Chi tiết doanh thu</h2>
<div class="table-wrap"><table><thead><tr><th>Mã đơn hàng</th><th>Ngày đặt</th><th>Khách hàng</th><th>Số điện thoại</th><th>Chi nhánh</th><th>Trạng thái</th><th>Tạm tính</th><th>Giảm giá</th><th>Tổng tiền</th></tr></thead><tbody>
<?php foreach ($orders as $order): ?>
    <tr>
        <td><a href="../orders/detail.php?id=<?php echo (int) $order['id']; ?>">#<?php echo (int) $order['id']; ?></a></td>
        <td><?php echo h(date('d/m/Y H:i', strtotime($order['created_at']))); ?></td>
        <td><?php echo h($order['customer_name']); ?></td>
        <td><?php echo h($order['customer_phone']); ?></td>
        <td><?php echo h($order['branch_name'] ?? ''); ?></td>
        <td><?php echo h($order['order_status']); ?></td>
        <td><?php echo money($order['subtotal']); ?></td>
        <td><?php echo money($order['discount_amount']); ?></td>
        <td><?php echo money($order['total_amount']); ?></td>
    </tr>
<?php endforeach; ?>
<?php if (!$orders): ?><tr><td colspan="9">Không có đơn hàng phù hợp bộ lọc.</td></tr><?php endif; ?>
</tbody></table></div>

<h2>Sách bán chạy theo bộ lọc</h2>
<div class="table-wrap"><table><thead><tr><th>Sách</th><th>Đã bán</th><th>Doanh thu</th></tr></thead><tbody>
<?php foreach ($best as $row): ?>
    <tr><td><?php echo h($row['title']); ?></td><td><?php echo (int) $row['sold']; ?></td><td><?php echo money($row['revenue']); ?></td></tr>
<?php endforeach; ?>
<?php if (!$best): ?><tr><td colspan="3">Chưa có dữ liệu bán hàng phù hợp bộ lọc.</td></tr><?php endif; ?>
</tbody></table></div>
<?php require_once __DIR__ . '/../../includes/admin_footer.php'; ?>
