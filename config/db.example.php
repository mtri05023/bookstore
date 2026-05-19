<?php
if (session_status() === PHP_SESSION_NONE) {
    $sessionPath = __DIR__ . '/../storage/sessions';
    if (!is_dir($sessionPath)) {
        mkdir($sessionPath, 0777, true);
    }
    session_save_path($sessionPath);
    session_start();
}

define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'bookstore_openclaw');
define('DB_USER', 'root');
define('DB_PASS', '');

function db(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    }

    return $pdo;
}

function h($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function money($amount): string
{
    return number_format((float) $amount, 0, ',', '.') . ' VND';
}

function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

function appBasePath(): string
{
    $scriptName = $_SERVER['SCRIPT_NAME'] ?? '';
    $parts = explode('/', trim($scriptName, '/'));
    $folder = $parts[0] ?? '';

    return $folder !== '' ? '/' . $folder : '';
}

function appUrl(string $path = ''): string
{
    return appBasePath() . '/' . ltrim($path, '/');
}

function cartCount(): int
{
    return array_sum($_SESSION['cart'] ?? []);
}

function cartItems(bool $sync = true): array
{
    $cart = $_SESSION['cart'] ?? [];
    $items = [];
    $subtotal = 0;
    $messages = [];

    foreach ($cart as $bookId => $quantity) {
        $bookId = (int) $bookId;
        $quantity = (int) $quantity;

        if ($quantity <= 0) {
            if ($sync) {
                unset($_SESSION['cart'][$bookId]);
            }
            continue;
        }

        $book = findBook($bookId);
        if (!$book || $book['status'] !== 'active') {
            if ($sync) {
                unset($_SESSION['cart'][$bookId]);
            }
            $messages[] = 'Mot sach trong gio hang khong con duoc ban va da duoc xoa.';
            continue;
        }

        $stock = (int) $book['stock_quantity'];
        if ($stock <= 0) {
            if ($sync) {
                unset($_SESSION['cart'][$bookId]);
            }
            $messages[] = 'Sach "' . $book['title'] . '" da het hang va da duoc xoa khoi gio.';
            continue;
        }

        if ($quantity > $stock) {
            $quantity = $stock;
            if ($sync) {
                $_SESSION['cart'][$bookId] = $quantity;
            }
            $messages[] = 'So luong sach "' . $book['title'] . '" da duoc dieu chinh theo ton kho hien co.';
        }

        $lineTotal = $book['price'] * $quantity;
        $items[] = ['book' => $book, 'quantity' => $quantity, 'total' => $lineTotal];
        $subtotal += $lineTotal;
    }

    if ($sync && empty($_SESSION['cart'])) {
        unset($_SESSION['cart']);
    }

    return ['items' => $items, 'subtotal' => $subtotal, 'messages' => $messages];
}

function findBook(int $id): ?array
{
    $stmt = db()->prepare('SELECT b.*, c.name AS category_name FROM books b LEFT JOIN categories c ON c.id = b.category_id WHERE b.id = ?');
    $stmt->execute([$id]);
    $book = $stmt->fetch();

    return $book ?: null;
}

function activeBranches(): array
{
    return db()->query("SELECT * FROM branches WHERE status = 'active' ORDER BY name")->fetchAll();
}

function uploadBookImage(string $fieldName, ?string $currentImage = null, ?string $imageUrl = null): string
{
    $imageUrl = trim((string) $imageUrl);

    if (empty($_FILES[$fieldName]) || $_FILES[$fieldName]['error'] === UPLOAD_ERR_NO_FILE) {
        if ($imageUrl !== '') {
            if (!filter_var($imageUrl, FILTER_VALIDATE_URL)) {
                throw new RuntimeException('URL anh sach khong hop le.');
            }

            return $imageUrl;
        }

        return $currentImage ?: 'https://placehold.co/420x560/165a4c/ffffff?text=Book';
    }

    if ($_FILES[$fieldName]['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Khong upload duoc anh sach.');
    }

    $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    $originalName = $_FILES[$fieldName]['name'];
    $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

    if (!in_array($extension, $allowedExtensions, true)) {
        throw new RuntimeException('Anh sach chi chap nhan JPG, PNG, GIF hoac WEBP.');
    }

    if ($_FILES[$fieldName]['size'] > 2 * 1024 * 1024) {
        throw new RuntimeException('Anh sach toi da 2MB.');
    }

    $uploadDir = __DIR__ . '/../uploads/books';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    $fileName = 'book_' . date('YmdHis') . '_' . bin2hex(random_bytes(4)) . '.' . $extension;
    $targetPath = $uploadDir . '/' . $fileName;

    if (!move_uploaded_file($_FILES[$fieldName]['tmp_name'], $targetPath)) {
        throw new RuntimeException('Khong luu duoc file anh sach.');
    }

    return 'uploads/books/' . $fileName;
}

function imageUrl(?string $path): string
{
    if (!$path) {
        return 'https://placehold.co/420x560/165a4c/ffffff?text=Book';
    }

    if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://') || str_starts_with($path, '/')) {
        return $path;
    }

    return appUrl($path);
}
