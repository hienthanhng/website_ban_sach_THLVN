<?php
/**
 * Khai báo TOÀN BỘ route tại đây.
 * Cú pháp: $r->get('/duong-dan', 'Thư mục\TênController@phươngThức');
 * Tham số động: '/sach/{id}' -> truyền vào phương thức dưới dạng đối số.
 */
use App\Core\Router;

return static function (Router $r): void {
    // ----- Khách hàng / khách vãng lai -----
    $r->get('/', 'Customer\HomeController@index');
    $r->post('/gio-hang/them', 'Customer\CartController@them');

    // ----- Xác thực -----
    $r->get('/dang-nhap',  'AuthController@hienFormDangNhap');
    $r->post('/dang-nhap', 'AuthController@xuLyDangNhap');
    $r->get('/dang-ky',    'AuthController@hienFormDangKy');
    $r->post('/dang-ky',   'AuthController@xuLyDangKy');
    $r->post('/dang-xuat', 'AuthController@dangXuat');

    // TODO (các tuần sau):
    // $r->get('/sach/{id}',   'Customer\BookController@chiTiet');
    // $r->get('/tim-kiem',    'Customer\BookController@timKiem');
    // $r->get('/gio-hang',    'Customer\CartController@index');
    // $r->get('/don-hang',    'Customer\OrderController@index');
    // $r->get('/tai-khoan',   'Customer\AccountController@index');
    // $r->get('/lien-he',     'Customer\SupportController@index');
    // $r->get('/staff/don-hang', 'Staff\OrderManageController@index');   // + RoleMiddleware
    // $r->get('/admin/sach',     'Admin\BookManageController@index');    // + RoleMiddleware
};
