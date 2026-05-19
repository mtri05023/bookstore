CREATE DATABASE IF NOT EXISTS bookstore_openclaw CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE bookstore_openclaw;

DROP TABLE IF EXISTS order_items;
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS branch_inventory;
DROP TABLE IF EXISTS promo_codes;
DROP TABLE IF EXISTS books;
DROP TABLE IF EXISTS branches;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS users;

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('customer','staff','branch_manager','admin') NOT NULL DEFAULT 'customer',
    branch_id INT NULL,
    phone VARCHAR(30),
    address TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    description TEXT
);

CREATE TABLE books (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(180) NOT NULL,
    author VARCHAR(150) NOT NULL,
    price DECIMAL(12,2) NOT NULL DEFAULT 0,
    description TEXT,
    image VARCHAR(255),
    category_id INT,
    stock_quantity INT NOT NULL DEFAULT 0,
    status ENUM('active','hidden') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_books_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
);

CREATE TABLE branches (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    address TEXT,
    phone VARCHAR(30),
    status ENUM('active','inactive') NOT NULL DEFAULT 'active'
);

CREATE TABLE branch_inventory (
    id INT AUTO_INCREMENT PRIMARY KEY,
    branch_id INT NOT NULL,
    book_id INT NOT NULL,
    quantity INT NOT NULL DEFAULT 0,
    UNIQUE KEY uq_branch_book (branch_id, book_id),
    CONSTRAINT fk_inventory_branch FOREIGN KEY (branch_id) REFERENCES branches(id) ON DELETE CASCADE,
    CONSTRAINT fk_inventory_book FOREIGN KEY (book_id) REFERENCES books(id) ON DELETE CASCADE
);

CREATE TABLE promo_codes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(40) NOT NULL UNIQUE,
    discount_type ENUM('percent','fixed') NOT NULL,
    discount_value DECIMAL(12,2) NOT NULL DEFAULT 0,
    min_order_amount DECIMAL(12,2) NOT NULL DEFAULT 0,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    usage_limit INT NOT NULL DEFAULT 1,
    used_count INT NOT NULL DEFAULT 0,
    status ENUM('active','inactive') NOT NULL DEFAULT 'active'
);

CREATE TABLE orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    staff_id INT NULL,
    order_type ENUM('online','offline') NOT NULL DEFAULT 'online',
    branch_id INT NOT NULL,
    subtotal DECIMAL(12,2) NOT NULL DEFAULT 0,
    discount_amount DECIMAL(12,2) NOT NULL DEFAULT 0,
    total_amount DECIMAL(12,2) NOT NULL DEFAULT 0,
    promo_code VARCHAR(40),
    payment_method ENUM('COD','Bank Transfer') NOT NULL DEFAULT 'COD',
    payment_status ENUM('unpaid','paid','refunded') NOT NULL DEFAULT 'unpaid',
    order_status ENUM('pending','confirmed','shipping','completed','cancelled') NOT NULL DEFAULT 'pending',
    customer_name VARCHAR(120) NOT NULL,
    customer_phone VARCHAR(30) NOT NULL,
    customer_address TEXT NOT NULL,
    note TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_orders_user FOREIGN KEY (user_id) REFERENCES users(id),
    CONSTRAINT fk_orders_staff FOREIGN KEY (staff_id) REFERENCES users(id) ON DELETE SET NULL,
    CONSTRAINT fk_orders_branch FOREIGN KEY (branch_id) REFERENCES branches(id)
);

CREATE TABLE order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    book_id INT NOT NULL,
    quantity INT NOT NULL,
    price DECIMAL(12,2) NOT NULL,
    total DECIMAL(12,2) NOT NULL,
    CONSTRAINT fk_items_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    CONSTRAINT fk_items_book FOREIGN KEY (book_id) REFERENCES books(id)
);

INSERT INTO users (name, email, password, role, phone, address) VALUES
('Admin Bookstore', 'admin@bookstore.local', '$2y$10$dO.pmiJxJqIPN1GRrvNIVe.6oocy32Pjm1iIeYkViDZQOkK9r5Ezu', 'admin', '0900000000', 'Admin office'),
('Customer Demo', 'customer@bookstore.local', '$2y$10$dO.pmiJxJqIPN1GRrvNIVe.6oocy32Pjm1iIeYkViDZQOkK9r5Ezu', 'customer', '0911111111', '123 Demo Street');

INSERT INTO categories (name, description) VALUES
('Van hoc', 'Sach van hoc va tieu thuyet'),
('Ky nang', 'Sach phat trien ban than'),
('Kinh doanh', 'Sach quan tri va kinh doanh'),
('Lap trinh', 'Sach cong nghe va lap trinh');

INSERT INTO books (title, author, price, description, image, category_id, stock_quantity, status) VALUES
('De Men Phieu Luu Ky', 'To Hoai', 78000, 'Tac pham thieu nhi kinh dien ve hanh trinh truong thanh va long nhan ai.', 'https://placehold.co/420x560/165a4c/ffffff?text=De+Men', 1, 30, 'active'),
('Nha Gia Kim', 'Paulo Coelho', 99000, 'Cau chuyen ve uoc mo, niem tin va hanh trinh theo duoi muc tieu.', 'https://placehold.co/420x560/bc6c25/ffffff?text=Nha+Gia+Kim', 1, 22, 'active'),
('Tuoi Tre Dang Gia Bao Nhieu', 'Rosie Nguyen', 86000, 'Sach truyen cam hung ve hoc tap, trai nghiem va dinh huong ban than.', 'https://placehold.co/420x560/2d6cdf/ffffff?text=Tuoi+Tre', 2, 18, 'active'),
('Toi Thay Hoa Vang Tren Co Xanh', 'Nguyen Nhat Anh', 112000, 'Cau chuyen tuoi tho trong treo ve tinh anh em va ky uc lang que.', 'https://placehold.co/420x560/f4a261/1f2933?text=Hoa+Vang', 1, 15, 'active'),
('Sapiens', 'Yuval Noah Harari', 189000, 'Goc nhin tong quan ve lich su phat trien cua loai nguoi.', 'https://placehold.co/420x560/6b7280/ffffff?text=Sapiens', 3, 12, 'active'),
('Clean Code', 'Robert C. Martin', 245000, 'Nguyen tac viet code ro rang, de doc va de bao tri.', 'https://placehold.co/420x560/111827/ffffff?text=Clean+Code', 4, 8, 'active'),
('Atomic Habits', 'James Clear', 156000, 'Sach ve cach xay dung thoi quen nho de tao thay doi lon trong cuoc song.', 'https://placehold.co/420x560/0f766e/ffffff?text=Atomic+Habits', 2, 20, 'active'),
('Dac Nhan Tam', 'Dale Carnegie', 118000, 'Cuon sach kinh dien ve giao tiep, thau hieu con nguoi va xay dung moi quan he.', 'https://placehold.co/420x560/92400e/ffffff?text=Dac+Nhan+Tam', 2, 26, 'active'),
('Khong Gia Dinh', 'Hector Malot', 135000, 'Cau chuyen cam dong ve hanh trinh truong thanh, tinh ban va long nhan hau.', 'https://placehold.co/420x560/7c3aed/ffffff?text=Khong+Gia+Dinh', 1, 14, 'active'),
('Harry Potter Tap 1', 'J.K. Rowling', 150000, 'Cau chuyen mo dau ve the gioi phu thuy, tinh ban va nhung chuyen phieu luu ky thu.', 'https://placehold.co/420x560/1d4ed8/ffffff?text=Harry+Potter', 1, 17, 'active'),
('The Lean Startup', 'Eric Ries', 175000, 'Phuong phap xay dung san pham va doanh nghiep bang cach thu nghiem nhanh.', 'https://placehold.co/420x560/15803d/ffffff?text=Lean+Startup', 3, 11, 'active'),
('Tu Tot Den Vi Dai', 'Jim Collins', 168000, 'Phan tich cach cac cong ty tot co the tro thanh doanh nghiep vi dai.', 'https://placehold.co/420x560/4338ca/ffffff?text=Good+To+Great', 3, 9, 'active'),
('Design Patterns', 'Erich Gamma', 265000, 'Gioi thieu cac mau thiet ke phan mem pho bien giup code de mo rong va bao tri.', 'https://placehold.co/420x560/0f172a/ffffff?text=Design+Patterns', 4, 7, 'active'),
('Refactoring', 'Martin Fowler', 275000, 'Huong dan cai tien cau truc code ma van giu nguyen hanh vi cua phan mem.', 'https://placehold.co/420x560/334155/ffffff?text=Refactoring', 4, 6, 'active'),
('Mat Biec', 'Nguyen Nhat Anh', 95000, 'Truyen dai ve tinh yeu tuoi tre, ky uc lang que va nhung nuoi tiec diu dang.', 'https://placehold.co/420x560/be123c/ffffff?text=Mat+Biec', 1, 16, 'active'),
('Cho Toi Xin Mot Ve Di Tuoi Tho', 'Nguyen Nhat Anh', 98000, 'Cau chuyen hoai niem ve tuoi tho voi giong van trong treo va am ap.', 'https://placehold.co/420x560/ea580c/ffffff?text=Tuoi+Tho', 1, 13, 'active');

INSERT INTO branches (name, address, phone, status) VALUES
('Bookstore Quan 1', '1 Nguyen Hue, Quan 1, TP.HCM', '02811110001', 'active'),
('Bookstore Quan 7', '7 Nguyen Thi Thap, Quan 7, TP.HCM', '02811110007', 'active');

ALTER TABLE users
    ADD CONSTRAINT fk_users_branch FOREIGN KEY (branch_id) REFERENCES branches(id) ON DELETE SET NULL;

INSERT INTO branch_inventory (branch_id, book_id, quantity)
SELECT br.id, b.id, CASE WHEN br.id = 1 THEN 10 ELSE 8 END
FROM branches br CROSS JOIN books b;

INSERT INTO promo_codes (code, discount_type, discount_value, min_order_amount, start_date, end_date, usage_limit, used_count, status) VALUES
('SALE10', 'percent', 10, 50000, '2026-01-01', '2026-12-31', 100, 0, 'active'),
('FIX50', 'fixed', 50000, 300000, '2026-01-01', '2026-12-31', 50, 0, 'active');
