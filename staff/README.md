# Website bán sách

HTML + CSS + JavaScript + PHP (mô hình MVC tự viết, không dùng framework).

## Cài đặt

1. Cài PHP 8.1+ và MySQL (hoặc XAMPP).
2. Tạo CSDL: chạy `database/schema.sql`, rồi `database/seed.sql`.
3. Copy `config/database.example.php` thành `config/database.php`, điền user/mật khẩu MySQL.
4. Chạy thử:
   ```
   php -S localhost:8000 -t public
   ```
   Mở http://localhost:8000
   (Dùng XAMPP trong `htdocs/bookstore`: đặt `base_url` = `/bookstore/public` trong `config/app.php`
   và bỏ comment `RewriteBase` trong `public/.htaccess`.)

## Luồng xử lý một request

`public/index.php` -> `Router` (theo `config/routes.php`) -> `Controller` -> `Model` (SQL) -> `View` (HTML)

| Tầng | Được làm | Không được làm |
|---|---|---|
| Controller | đọc `$_GET/$_POST`, kiểm tra, gọi Model, chọn View | viết SQL, viết HTML |
| Model | viết SQL (PDO, prepared statement) | in HTML, đọc `$_POST` |
| View | HTML + vòng lặp/điều kiện hiển thị | viết SQL, xử lý nghiệp vụ |

## Quy ước

- Tên Model = tên lớp thực thể trong biểu đồ lớp (`Sach`, `TaiKhoan`...), tên cột giữ đúng thuộc tính (`MaSach`, `TenSach`).
- Mọi dữ liệu động in ra HTML phải qua `e()`. Mọi form POST phải có `<?= csrf_field() ?>` và kiểm tra `csrf_verify()` ở Controller.
- Route mới: thêm vào `config/routes.php` (URL tiếng Việt không dấu, gạch ngang: `/gio-hang/them`).
- CSS dùng chung ở `assets/css/common/`, CSS riêng từng vai trò ở `customer/`, `staff/`, `admin/`; trang nào cần thì truyền `'extraCss' => ['customer/home.css']` khi `render()`.
- Mỗi người test code của mình trước khi push; không push `config/database.php`.

## Thêm một trang mới (ví dụ "Giỏ hàng")

1. `app/Controllers/Customer/CartController.php`: thêm phương thức `index()`, gọi `$this->render('customer/cart/index', [...])`.
2. `app/Views/customer/cart/index.php`: viết phần nội dung (`<main class="main">...`).
3. `config/routes.php`: `$r->get('/gio-hang', 'Customer\CartController@index');`

## Phần giao diện nhân viên (nhánh `tuquyen`, dữ liệu mẫu)

```
├── inc/            # dùng chung: dau.php (đầu trang + menu), cuoi.php (chân trang), ham.php, du-lieu.php
├── staff.css       # giao diện chung
├── staff-extra.css # bổ sung cho các trang chức năng
├── trang-chu.php
├── sach-*.php  kho-*.php  donhang-*.php  khachhang-*.php
```

Chạy thử: `php -S localhost:8000` trong thư mục này, mở http://localhost:8000/trang-chu.php
