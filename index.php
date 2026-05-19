<?php
require_once __DIR__ . '/config/db.php';

$search = trim($_GET['q'] ?? '');
$categoryId = isset($_GET['category_id']) ? (int) $_GET['category_id'] : 0;
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 6;
$offset = ($page - 1) * $perPage;
$categories = db()->query('SELECT * FROM categories ORDER BY name')->fetchAll();

$where = "WHERE b.status = 'active'";
$params = [];

if ($search !== '') {
    $where .= ' AND (b.title LIKE ? OR b.author LIKE ?)';
    $params[] = '%' . $search . '%';
    $params[] = '%' . $search . '%';
}

if ($categoryId > 0) {
    $where .= ' AND b.category_id = ?';
    $params[] = $categoryId;
}

$countSql = "SELECT COUNT(*) FROM books b $where";
$countStmt = db()->prepare($countSql);
$countStmt->execute($params);
$totalBooks = (int) $countStmt->fetchColumn();
$totalPages = max(1, (int) ceil($totalBooks / $perPage));

if ($page > $totalPages) {
    $page = $totalPages;
    $offset = ($page - 1) * $perPage;
}

$sql = "SELECT b.*, c.name AS category_name
        FROM books b
        LEFT JOIN categories c ON c.id = b.category_id
        $where
        ORDER BY b.created_at DESC, b.id DESC
        LIMIT $perPage OFFSET $offset";
$stmt = db()->prepare($sql);
$stmt->execute($params);
$books = $stmt->fetchAll();

function pageUrl(int $targetPage, string $search, int $categoryId): string
{
    $query = ['page' => $targetPage];

    if ($search !== '') {
        $query['q'] = $search;
    }

    if ($categoryId > 0) {
        $query['category_id'] = $categoryId;
    }

    return 'index.php?' . http_build_query($query);
}

$pageTitle = 'Bookstore';
require __DIR__ . '/includes/header.php';
?>
<main>
    <section id="books" class="container section books-section">
        <div class="section-heading books-heading">
            <div>
                <p class="eyebrow">Danh sách sách</p>
                <h1>Sách đang bán</h1>
                <p class="section-description">Tìm kiếm và chọn những cuốn sách phù hợp với bạn.</p>
            </div>
            <form class="filter-form" method="get">
                <input type="text" name="q" placeholder="Tìm tên sách, tác giả" value="<?php echo h($search); ?>">
                <select name="category_id">
                    <option value="0">Tất cả danh mục</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?php echo (int) $category['id']; ?>" <?php echo $categoryId === (int) $category['id'] ? 'selected' : ''; ?>>
                            <?php echo h($category['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <button type="submit">Tìm</button>
            </form>
        </div>

        <?php if (!$books): ?>
            <section class="empty-state">
                <h2>Không tìm thấy sách phù hợp.</h2>
                <p>Hãy thử từ khóa khác hoặc chọn lại danh mục.</p>
            </section>
        <?php else: ?>
            <div class="books-grid">
                <?php foreach ($books as $book): ?>
                    <article class="book-card">
                        <a href="book.php?id=<?php echo (int) $book['id']; ?>">
                            <img src="<?php echo h(imageUrl($book['image'])); ?>" alt="<?php echo h($book['title']); ?>">
                        </a>
                        <div class="book-card-body">
                            <p class="book-author"><?php echo h($book['author']); ?> / <?php echo h($book['category_name'] ?? 'Khác'); ?></p>
                            <h3><a href="book.php?id=<?php echo (int) $book['id']; ?>"><?php echo h($book['title']); ?></a></h3>
                            <p class="book-description"><?php echo h(substr($book['description'], 0, 110)); ?>...</p>
                            <p class="stock">Tồn kho: <?php echo (int) $book['stock_quantity']; ?></p>
                            <div class="book-card-footer">
                                <strong class="price"><?php echo money($book['price']); ?></strong>
                                <form action="add_to_cart.php" method="post">
                                    <input type="hidden" name="book_id" value="<?php echo (int) $book['id']; ?>">
                                    <button type="submit" <?php echo (int) $book['stock_quantity'] <= 0 ? 'disabled' : ''; ?>>Thêm vào giỏ</button>
                                </form>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if ($totalPages > 1): ?>
            <nav class="pagination" aria-label="Phân trang sách">
                <?php if ($page > 1): ?>
                    <a href="<?php echo h(pageUrl($page - 1, $search, $categoryId)); ?>">Trước</a>
                <?php else: ?>
                    <span class="disabled">Trước</span>
                <?php endif; ?>

                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                    <a class="<?php echo $i === $page ? 'active' : ''; ?>" href="<?php echo h(pageUrl($i, $search, $categoryId)); ?>"><?php echo $i; ?></a>
                <?php endfor; ?>

                <?php if ($page < $totalPages): ?>
                    <a href="<?php echo h(pageUrl($page + 1, $search, $categoryId)); ?>">Sau</a>
                <?php else: ?>
                    <span class="disabled">Sau</span>
                <?php endif; ?>
            </nav>
        <?php endif; ?>
    </section>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
