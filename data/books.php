<?php
$books = [
    [
        'id' => 1,
        'title' => 'Dế Mèn Phiêu Lưu Ký',
        'author' => 'Tô Hoài',
        'price' => 78000,
        'short_description' => 'Một chuyến phiêu lưu giàu trí tưởng tượng, phù hợp với nhiều thế hệ độc giả.',
        'description' => 'Dế Mèn Phiêu Lưu Ký kể về hành trình trưởng thành của Dế Mèn qua những cuộc gặp gỡ, va vấp và bài học về lòng nhân ái.',
        'image' => 'https://placehold.co/420x560/165a4c/ffffff?text=De+Men',
    ],
    [
        'id' => 2,
        'title' => 'Nhà Giả Kim',
        'author' => 'Paulo Coelho',
        'price' => 99000,
        'short_description' => 'Câu chuyện nhẹ nhàng về ước mơ, niềm tin và hành trình theo đuổi mục tiêu.',
        'description' => 'Nhà Giả Kim theo chân Santiago trên hành trình tìm kho báu, đồng thời khám phá tiếng gọi bên trong mỗi con người.',
        'image' => 'https://placehold.co/420x560/bc6c25/ffffff?text=Nha+Gia+Kim',
    ],
    [
        'id' => 3,
        'title' => 'Tuổi Trẻ Đáng Giá Bao Nhiêu',
        'author' => 'Rosie Nguyễn',
        'price' => 86000,
        'short_description' => 'Một cuốn sách truyền cảm hứng về học tập, trải nghiệm và tự định hướng.',
        'description' => 'Cuốn sách chia sẻ các góc nhìn gần gũi giúp người trẻ đọc nhiều hơn, đi nhiều hơn và hiểu bản thân rõ hơn.',
        'image' => 'https://placehold.co/420x560/2d6cdf/ffffff?text=Tuoi+Tre',
    ],
    [
        'id' => 4,
        'title' => 'Tôi Thấy Hoa Vàng Trên Cỏ Xanh',
        'author' => 'Nguyễn Nhật Ánh',
        'price' => 112000,
        'short_description' => 'Tác phẩm trong trẻo về tuổi thơ, tình anh em và ký ức làng quê.',
        'description' => 'Câu chuyện mở ra thế giới tuổi thơ với những rung động đầu đời, lỗi lầm nhỏ và vẻ đẹp bình dị của tình thân.',
        'image' => 'https://placehold.co/420x560/f4a261/1f2933?text=Hoa+Vang',
    ],
    [
        'id' => 5,
        'title' => 'Sapiens: Lược Sử Loài Người',
        'author' => 'Yuval Noah Harari',
        'price' => 189000,
        'short_description' => 'Một góc nhìn cô đọng về lịch sử phát triển của loài người.',
        'description' => 'Sapiens trình bày các bước ngoặt lớn trong lịch sử nhân loại, từ cách mạng nhận thức đến xã hội hiện đại.',
        'image' => 'https://placehold.co/420x560/6b7280/ffffff?text=Sapiens',
    ],
    [
        'id' => 6,
        'title' => 'Clean Code',
        'author' => 'Robert C. Martin',
        'price' => 245000,
        'short_description' => 'Tài liệu nền tảng cho lập trình viên muốn viết code rõ ràng và dễ bảo trì.',
        'description' => 'Clean Code giới thiệu nguyên tắc đặt tên, tổ chức hàm, xử lý lỗi và cải thiện chất lượng mã nguồn trong dự án phần mềm.',
        'image' => 'https://placehold.co/420x560/111827/ffffff?text=Clean+Code',
    ],
];

function getBookById(int $id, array $books): ?array
{
    foreach ($books as $book) {
        if ($book['id'] === $id) {
            return $book;
        }
    }

    return null;
}

function countCartItems(array $cart): int
{
    return array_sum($cart);
}

function formatPrice(float|int $price): string
{
    return number_format($price, 0, ',', '.') . ' đ';
}
