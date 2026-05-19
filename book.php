<?php
require_once __DIR__ . '/config/db.php';

$book = findBook((int) ($_GET['id'] ?? 0));
$pageTitle = $book ? $book['title'] : 'Khong tim thay sach';
require __DIR__ . '/includes/header.php';
?>
<main class="container section">
    <?php if (!$book || $book['status'] !== 'active'): ?>
        <section class="empty-state">
            <h1>Khong tim thay sach</h1>
            <p>Sach khong ton tai hoac dang tam an.</p>
            <a class="primary-button" href="index.php">Ve trang chu</a>
        </section>
    <?php else: ?>
        <section class="book-detail">
            <div class="book-detail-image">
                <img src="<?php echo h(imageUrl($book['image'])); ?>" alt="<?php echo h($book['title']); ?>">
            </div>
            <div class="book-detail-info">
                <p class="eyebrow"><?php echo h($book['category_name'] ?? 'Sach'); ?></p>
                <h1><?php echo h($book['title']); ?></h1>
                <p class="detail-author">Tac gia: <?php echo h($book['author']); ?></p>
                <p class="detail-price"><?php echo money($book['price']); ?></p>
                <p class="detail-description"><?php echo h($book['description']); ?></p>
                <p class="stock">Ton kho: <?php echo (int) $book['stock_quantity']; ?></p>
                <form class="detail-actions" action="add_to_cart.php" method="post">
                    <input type="hidden" name="book_id" value="<?php echo (int) $book['id']; ?>">
                    <button type="submit" <?php echo (int) $book['stock_quantity'] <= 0 ? 'disabled' : ''; ?>>Them vao gio hang</button>
                    <a href="index.php">Tiep tuc xem sach</a>
                </form>
            </div>
        </section>
    <?php endif; ?>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
