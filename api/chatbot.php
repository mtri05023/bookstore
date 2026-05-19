<?php
header('Content-Type: application/json; charset=utf-8');

$message = trim($_POST['message'] ?? '');
$text = mb_strtolower($message, 'UTF-8');

function hasAnyKeyword(string $text, array $keywords): bool
{
    foreach ($keywords as $keyword) {
        if (mb_strpos($text, mb_strtolower($keyword, 'UTF-8')) !== false) {
            return true;
        }
    }

    return false;
}

$reply = 'Xin lỗi, tôi chưa hiểu câu hỏi của bạn. Bạn có thể hỏi về mua sách, giỏ hàng, thanh toán, mã khuyến mãi hoặc chi nhánh.';

if ($message !== '') {
    if (hasAnyKeyword($text, ['mua', 'đặt hàng', 'dat hang', 'checkout'])) {
        $reply = 'Bạn hãy thêm sách vào giỏ hàng, sau đó vào Giỏ hàng và chọn Thanh toán. Nếu chưa đăng nhập, hệ thống sẽ yêu cầu đăng nhập trước.';
    } elseif (hasAnyKeyword($text, ['đăng nhập', 'dang nhap', 'login', 'tài khoản', 'tai khoan'])) {
        $reply = 'Bạn có thể đăng nhập bằng nút Đăng nhập trên thanh menu. Nếu chưa có tài khoản, hãy chọn Đăng ký.';
    } elseif (hasAnyKeyword($text, ['giỏ hàng', 'gio hang', 'cart'])) {
        $reply = 'Bạn có thể thêm sách vào giỏ hàng từ trang danh sách hoặc trang chi tiết sách. Sau đó vào Giỏ hàng để kiểm tra số lượng và tổng tiền.';
    } elseif (hasAnyKeyword($text, ['thanh toán', 'thanh toan', 'payment', 'cod', 'chuyển khoản', 'chuyen khoan'])) {
        $reply = 'Website hỗ trợ thanh toán COD và chuyển khoản ngân hàng. Đây là chức năng mô phỏng cho mục đích học tập.';
    } elseif (hasAnyKeyword($text, ['mã', 'ma', 'khuyến mãi', 'khuyen mai', 'voucher', 'promo'])) {
        $reply = 'Bạn có thể nhập mã khuyến mãi tại trang thanh toán. Mã phải còn hạn, đang hoạt động và đạt giá trị đơn tối thiểu.';
    } elseif (hasAnyKeyword($text, ['chi nhánh', 'chi nhanh', 'cửa hàng', 'cua hang'])) {
        $reply = 'Bạn có thể chọn chi nhánh khi thanh toán. Admin có thể quản lý chi nhánh trong trang quản trị.';
    } elseif (hasAnyKeyword($text, ['liên hệ', 'lien he', 'hỗ trợ', 'ho tro', 'admin'])) {
        $reply = 'Bạn có thể liên hệ Bookstore qua email support@bookstore.local hoặc gọi hotline 0123 456 789.';
    } elseif (hasAnyKeyword($text, ['sách', 'sach', 'tìm sách', 'tim sach', 'tác giả', 'tac gia'])) {
        $reply = 'Bạn có thể dùng ô tìm kiếm ở trang Sách đang bán để tìm theo tên sách hoặc tác giả.';
    }
}

echo json_encode(['reply' => $reply], JSON_UNESCAPED_UNICODE);
