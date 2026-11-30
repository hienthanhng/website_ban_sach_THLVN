<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Session;
use App\Models\TaiKhoan;

/** Đăng ký / đăng nhập / đăng xuất. */
final class AuthController extends Controller
{
    public function hienFormDangNhap(): void
    {
        if (Auth::check()) {
            $this->redirect('/');
        }
        $this->render('auth/login', [
            'pageTitle'   => 'Đăng nhập',
            'showSidebar' => false,
            'extraCss'    => ['customer/auth.css'],
            'redirect'    => safe_redirect_path($_GET['redirect'] ?? ''),
        ]);
    }

    public function xuLyDangNhap(): void
    {
        if (!csrf_verify($_POST['csrf_token'] ?? null)) {
            $this->abort(403);
        }
        $email    = trim((string) ($_POST['email'] ?? ''));
        $matKhau  = (string) ($_POST['mat_khau'] ?? '');
        $redirect = safe_redirect_path($_POST['redirect'] ?? '');

        $tk = (new TaiKhoan())->timTheoEmail($email);

        if (!$tk || !password_verify($matKhau, $tk['MatKhau'])) {
            Session::flash('error', 'Email hoặc mật khẩu không đúng.');
            $this->redirect('/dang-nhap?redirect=' . urlencode($redirect));
        }
        if ((int) $tk['TrangThai'] !== 1) {
            Session::flash('error', 'Tài khoản đã bị khóa.');
            $this->redirect('/dang-nhap');
        }

        Auth::login([
            'id'   => (int) $tk['MaTaiKhoan'],
            'name' => $tk['HoTen'] ?? $tk['Email'],
            'role' => $tk['VaiTro'],
        ]);
        $this->redirect($redirect);
    }

    public function hienFormDangKy(): void
    {
        if (Auth::check()) {
            $this->redirect('/');
        }
        $this->render('auth/register', [
            'pageTitle'   => 'Đăng ký',
            'showSidebar' => false,
            'extraCss'    => ['customer/auth.css'],
        ]);
    }

    public function xuLyDangKy(): void
    {
        if (!csrf_verify($_POST['csrf_token'] ?? null)) {
            $this->abort(403);
        }
        $hoTen   = trim((string) ($_POST['ho_ten'] ?? ''));
        $email   = trim((string) ($_POST['email'] ?? ''));
        $matKhau = (string) ($_POST['mat_khau'] ?? '');
        $nhapLai = (string) ($_POST['nhap_lai'] ?? '');

        $loi = null;
        if ($hoTen === '' || mb_strlen($hoTen) > 100) {
            $loi = 'Vui lòng nhập họ tên (tối đa 100 ký tự).';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $loi = 'Email không hợp lệ.';
        } elseif (strlen($matKhau) < 8) {
            $loi = 'Mật khẩu phải có ít nhất 8 ký tự.';
        } elseif ($matKhau !== $nhapLai) {
            $loi = 'Mật khẩu nhập lại không khớp.';
        }

        $taiKhoan = new TaiKhoan();
        if ($loi === null && $taiKhoan->timTheoEmail($email)) {
            $loi = 'Email này đã được đăng ký.';
        }
        if ($loi !== null) {
            Session::flash('error', $loi);
            $this->redirect('/dang-ky');
        }

        $id = $taiKhoan->taoKhachHang($hoTen, $email, $matKhau);
        Auth::login(['id' => $id, 'name' => $hoTen, 'role' => Auth::KHACH_HANG]);
        Session::flash('success', 'Đăng ký thành công. Chào mừng bạn!');
        $this->redirect('/');
    }

    public function dangXuat(): void
    {
        if (!csrf_verify($_POST['csrf_token'] ?? null)) {
            $this->abort(403);
        }
        Auth::logout();
        $this->redirect('/');
    }
}
