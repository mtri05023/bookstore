# Online Bookstore Management System

Web ban sach va quan ly nha sach online xay dung bang PHP thuan, MySQL/MariaDB va chay tot tren XAMPP. He thong gom khu vuc khach hang de xem sach, dat hang va khu vuc admin de quan ly danh muc, sach, ton kho, don hang, khuyen mai, chi nhanh va bao cao doanh thu.

## Tinh nang chinh

- Khach hang xem danh sach sach, loc theo danh muc, xem chi tiet sach.
- Gio hang dung PHP session.
- Dang ky, dang nhap, dang xuat cho khach hang.
- Checkout voi thong tin nguoi nhan, chi nhanh, ma khuyen mai, COD hoac Bank Transfer.
- Tu dong tao don hang, luu chi tiet don va tru ton kho.
- Khach hang xem lich su don hang va chi tiet don hang.
- Admin dashboard voi tong sach, tong don, doanh thu, don moi va sach sap het hang.
- Admin quan ly sach, danh muc, don hang, ton kho theo chi nhanh, ma khuyen mai, chi nhanh va khach hang.
- Bao cao doanh thu va sach ban chay.
- Chatbox ho tro khach hang rule-based, khong can API ben ngoai.

## Cong nghe

- PHP 8+
- MySQL hoac MariaDB
- PDO prepared statements
- HTML, CSS, JavaScript
- XAMPP tren Windows

## Cau truc thu muc

```text
admin/       Trang quan tri
api/         Endpoint AJAX, chatbot
assets/      CSS va JavaScript
config/      Cau hinh local, khong commit file config that
data/        Du lieu/helper noi bo
database/    File SQL tao database va seed du lieu mau
includes/    Header, footer, auth helper
storage/     Session/log runtime local
uploads/     File upload local
```

## Cai dat

1. Clone repo vao thu muc web root cua XAMPP:

```bash
git clone https://github.com/mtri05023/bookstore-management-system.git C:\xampp\htdocs\bookstore
```

2. Tao file cau hinh local:

```bash
copy config\db.example.php config\db.php
```

3. Mo `config/db.php` va cap nhat thong tin database neu may cua ban khac cau hinh mac dinh:

```php
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'bookstore_openclaw');
define('DB_USER', 'root');
define('DB_PASS', '');
```

4. Mo XAMPP Control Panel va start `Apache` + `MySQL`.

## Import database

Project co san file SQL mau tai:

```text
database/bookstore_openclaw.sql
```

Import bang phpMyAdmin:

1. Truy cap `http://localhost/phpmyadmin`.
2. Chon tab `Import`.
3. Chon file `C:\xampp\htdocs\bookstore\database\bookstore_openclaw.sql`.
4. Bam `Import`.

File SQL se tao database `bookstore_openclaw`, tao bang va seed du lieu mau.

## Chay project

Trang khach hang:

```text
http://localhost/bookstore/
```

Trang admin:

```text
http://localhost/bookstore/admin/
```

## Tai khoan mau

Admin:

```text
email: admin@bookstore.local
password: 123456
```

Customer:

```text
email: customer@bookstore.local
password: 123456
```

## Bao mat va ghi chu commit

- File `config/db.php` la cau hinh that cua moi may va duoc ignore khoi Git.
- Dung `config/db.example.php` lam mau cau hinh khi deploy hoac clone project.
- Thu muc `uploads/`, `storage/sessions/`, log, `vendor/`, `node_modules/` va file `.env` khong duoc commit.
- Mat khau nguoi dung trong database dung `password_hash()` va xac thuc bang `password_verify()`.
- Truy van database dung PDO prepared statements cho input dong.

## Huong nang cap

- Phan trang danh sach sach, don hang va khach hang.
- Gui email xac nhan don hang.
- Rollback ton kho khi huy don.
- Xoa file anh cu khi admin thay anh moi.
- Them thong ke doanh thu theo thang, nam va chi nhanh.
