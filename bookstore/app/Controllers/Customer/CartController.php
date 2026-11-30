<?php
declare(strict_types=1);

namespace App\Controllers\Customer;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Session;

/** Giỏ hàng. Hiện mới có "thêm vào giỏ" ở mức khung - hoàn thiện ở tuần code chức năng giỏ hàng. */
final class CartController extends Controller
{
    public function them(): void
    {
        if (!Auth::check()) {
            $this->redirect('/dang-nhap');
        }
        if (!csrf_verify($_POST['csrf_token'] ?? null)) {
            $this->abort(403);
        }

        $maSach   = (int) ($_POST['ma_sach'] ?? 0);
        $soLuong  = max(1, (int) ($_POST['so_luong'] ?? 1));
        if ($maSach <= 0) {
            $this->abort(404);
        }

        // TODO: kiểm tra sách tồn tại + còn hàng bằng Model Sach, lưu giỏ vào CSDL nếu cần
        $cart = Session::get('cart', []);
        $cart[$maSach] = ($cart[$maSach] ?? 0) + $soLuong;
        Session::set('cart', $cart);

        Session::flash('success', 'Đã thêm sách vào giỏ hàng.');
        $this->redirect(safe_redirect_path($_POST['redirect'] ?? '', '/'));
    }
}
