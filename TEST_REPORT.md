# TEST_REPORT

## Thoi gian test

- 2026-05-19 13:30:44 +07:00

## Moi truong test

- Thu muc project: `C:\xampp\htdocs\bookstore_openclaw`
- PHP: `C:\xampp\php\php.exe`
- MySQL/MariaDB: `C:\xampp\mysql\bin\mysql.exe`
- Database: `bookstore_openclaw`
- Test server tam thoi: `http://127.0.0.1:8097/bookstore_openclaw`

## Lenh/URL da test

- Import database: `cmd /c "C:\xampp\mysql\bin\mysql.exe -u root < database\bookstore_openclaw.sql"`
- Kiem tra cu phap PHP: `C:\xampp\php\php.exe -l <file>`
- Trang chu: `GET /bookstore_openclaw/index.php`
- Checkout khi chua login: `GET /bookstore_openclaw/checkout.php`
- Dang ky: `POST /bookstore_openclaw/register.php`
- Dang nhap customer: `POST /bookstore_openclaw/login.php`
- Them gio hang: `POST /bookstore_openclaw/add_to_cart.php`
- Checkout: `POST /bookstore_openclaw/checkout.php`
- Don hang cua toi: `GET /bookstore_openclaw/my_orders.php`
- Admin login: `POST /bookstore_openclaw/admin/login.php`
- Admin them sach: `POST /bookstore_openclaw/admin/books/create.php`
- Admin sua sach: `POST /bookstore_openclaw/admin/books/edit.php?id=<id>`
- Admin xem don hang: `GET /bookstore_openclaw/admin/orders/index.php`
- Admin cap nhat don hang: `POST /bookstore_openclaw/admin/orders/detail.php?id=<id>`
- Admin tao ma khuyen mai: `POST /bookstore_openclaw/admin/promos/create.php`
- Bao cao doanh thu: `GET /bookstore_openclaw/admin/reports/revenue.php`

## Ket qua test

| Case | Ket qua |
| --- | --- |
| 1. Trang chu mo duoc | PASS |
| 2. Dang ky customer | PASS |
| 3. Dang nhap customer | PASS |
| 4. Them sach vao gio hang | PASS |
| 5. Checkout khi chua login chuyen sang login | PASS |
| 6. Checkout khi da login tao don hang | PASS |
| 7. Admin dang nhap duoc | PASS |
| 8. Admin them sach duoc | PASS |
| 9. Admin sua sach duoc | PASS |
| 10. Admin xem don hang duoc | PASS |
| 11. Admin cap nhat trang thai don hang duoc | PASS |
| 12. Admin tao ma khuyen mai duoc | PASS |
| 13. Ma khuyen mai SALE10 ap dung dung | PASS |
| 14. Ton kho giam sau khi dat hang | PASS |
| 15. Bao cao doanh thu hien thi co ban | PASS |
| 16. Form admin them/sua sach co input chon file anh va preview | PASS |
| 17. Admin upload file anh sach that qua form create | PASS |
| 18. Admin them sach voi ton kho theo chi nhanh | PASS |

## Loi gap phai va cach sua

- PowerShell khong ho tro import SQL bang ky tu `<` truc tiep. Da chay qua `cmd /c`.
- PHP built-in server ban dau tro thang vao thu muc project nen redirect `/bookstore_openclaw/...` cua admin bi 404. Da test lai voi document root `C:\xampp\htdocs`, giong XAMPP Apache.
- PHP khong ghi duoc session vao `C:\xampp\tmp` trong moi truong test. Da cau hinh `session_save_path` sang `storage/sessions` trong project.
- Seed `SALE10` ban dau yeu cau don toi thieu 100.000 VND, trong khi test mot sach la 78.000 VND. Da chinh seed `SALE10` ve don toi thieu 50.000 VND de test ma khuyen mai mot sach.

## Ket luan

Website chay duoc sau khi import database. Cac luong khach hang, checkout, admin quan ly sach/don hang/khuyen mai/ton kho/doanh thu da test PASS.

## Cap nhat them anh sach

- Thoi gian: 2026-05-19
- Da them upload anh sach trong `admin/books/create.php` va `admin/books/edit.php`.
- Anh upload luu vao `uploads/books`.
- Form co preview anh bang JavaScript truoc khi luu.
- Da test render form admin them/sua sach: co `type="file"` va `data-preview-image`.
- Da test upload that qua HTTP: duong dan anh luu dang `uploads/books/*.png`, file upload duoc tao thanh cong, sau do da xoa du lieu test.

## Cap nhat ton kho theo chi nhanh khi them sach

- Thoi gian: 2026-05-19
- Da sua `admin/books/create.php`: khi them sach, admin nhap so luong cho tung chi nhanh; sach phai co ton kho o it nhat 1 chi nhanh.
- Da sua `admin/books/edit.php`: khi sua sach, admin cap nhat ton kho theo tung chi nhanh; `books.stock_quantity` duoc tinh lai tu tong `branch_inventory`.
- Da sua `admin/inventory/index.php`: khi sua ton kho chi nhanh, ton kho tong cua sach duoc tinh lai.
- Test tao sach `Branch Stock Test` voi chi nhanh 1 = 3, chi nhanh 2 = 4: `books.stock_quantity = 7`, tong `branch_inventory = 7`, PASS. Du lieu test da duoc xoa.

## Cap nhat trang chu bo hero

- Thoi gian: 2026-05-19
- File da sua: `index.php`, `assets/css/style.css`, `TEST_REPORT.md`.
- Da xoa toan bo hero/slideshow nen trang chu khong con mang nen xanh dam lon.
- Section `Danh sách sách` / `Sách đang bán` da duoc dua len ngay sau header/menu.
- Da them mo ta: `Tìm kiếm và chọn những cuốn sách phù hợp với bạn.`
- Da sua chu tieng Viet co dau cho `Sách đang bán`, `Danh sách sách`, `Tìm`, `Tất cả danh mục`.
- Da them phan trang don gian cho danh sach sach; hien tai da cap nhat thanh 6 sach/trang, co `Trước`, so trang, `Sau`, giu lai keyword va category khi chuyen trang.
- Test: `GET /bookstore_openclaw/index.php` tra ve HTTP 200, khong co `class="hero"`, co tieu de/mota/filter moi, khong con text hero cu `Mua sach don gian bang PHP va MySQL`.

## Cap nhat phan trang trang chu

- Thoi gian: 2026-05-19
- File da sua: `index.php`, `database/bookstore_openclaw.sql`, `TEST_REPORT.md`.
- Da doi phan trang trang chu thanh 6 sach/trang.
- Da bo sung seed SQL len 16 sach mau de co du du lieu test phan trang.
- Neu khong co ket qua tim kiem/loc, trang hien thi: `Không tìm thấy sách phù hợp.`
- Phan trang gom `Trước`, so trang, `Sau`; trang hien tai co class `active`.
- Link phan trang giu lai `q` va `category_id`.
- Test HTTP:
  - `GET /bookstore_openclaw/index.php?page=1`: PASS, hien 6 card sach, co link `Sau`.
  - `GET /bookstore_openclaw/index.php?page=2`: PASS, hien 6 card sach, co link `Trước`, trang 2 duoc highlight.
  - `GET /bookstore_openclaw/index.php?category_id=1&page=1`: PASS, link sang trang 2 giu `category_id=1`.
  - `GET /bookstore_openclaw/index.php?q=a&page=1`: PASS, link sang trang 2 giu `q=a`.
  - `GET /bookstore_openclaw/index.php?q=khongcosachnaonhuvay`: PASS, hien thong bao khong tim thay.

## Cap nhat anh sach bang URL

- Thoi gian: 2026-05-19
- File da sua: `config/db.php`, `admin/books/create.php`, `admin/books/edit.php`, `TEST_REPORT.md`.
- Form them/sua sach hien co 2 cach chon anh:
  - Upload file anh tu may.
  - Nhap URL anh.
- Neu admin chon ca file va URL, file upload duoc uu tien.
- Da them preview anh khi nhap URL.
- Test them sach `URL Image Test` bang URL anh: database luu dung URL `https://placehold.co/420x560/123456/ffffff?text=URL+Image`, PASS. Du lieu test da duoc xoa.

## Cap nhat chatbox ho tro khach hang

- Thoi gian: 2026-05-19
- File da tao/sua: `includes/footer.php`, `assets/css/style.css`, `assets/js/chatbot.js`, `api/chatbot.php`, `README.md`, `TEST_REPORT.md`.
- Chatbox duoc nhung trong `includes/footer.php`, hien tren cac trang public.
- Da them nut chat noi goc duoi ben phai, panel `Hỗ trợ Bookstore`, loi chao mac dinh, o nhap, nut gui va nut dong.
- Chatbox gui tin nhan bang JavaScript `fetch()` toi `api/chatbot.php`, khong reload trang.
- `api/chatbot.php` tra loi rule-based theo cac nhom tu khoa: mua/dat hang/checkout, dang nhap/login/tai khoan, gio hang/cart, thanh toan/payment/COD/chuyen khoan, ma khuyen mai/voucher/promo, chi nhanh/cua hang, lien he/ho tro/admin, sach/tim sach/tac gia.
- Test HTTP:
  - `GET /bookstore_openclaw/index.php`: PASS, co `data-chatbox` va `assets/js/chatbot.js`.
  - `GET /bookstore_openclaw/book.php?id=1`: PASS, co chatbox.
  - `GET /bookstore_openclaw/cart.php`: PASS, co chatbox.
  - `POST /bookstore_openclaw/api/chatbot.php` voi `Làm sao để mua sách?`: PASS, tra loi huong dan them sach vao gio va thanh toan.
  - `POST /bookstore_openclaw/api/chatbot.php` voi `Có mã khuyến mãi không?`: PASS, tra loi ve dieu kien ma khuyen mai.
  - `POST /bookstore_openclaw/api/chatbot.php` voi `Thanh toán như thế nào?`: PASS, tra loi COD va chuyen khoan.
  - `POST /bookstore_openclaw/api/chatbot.php` voi cau khong lien quan: PASS, tra loi mac dinh.
