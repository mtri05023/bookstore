<?php
require_once __DIR__ . '/../../includes/auth.php';
requireAdmin();
$id = (int) ($_GET['id'] ?? 0);
db()->prepare("UPDATE books SET status = 'hidden' WHERE id = ?")->execute([$id]);
redirect('index.php');
