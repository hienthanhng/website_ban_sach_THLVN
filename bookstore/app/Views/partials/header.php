<?php
/** Header: tự đổi theo trạng thái đăng nhập (khách vãng lai / khách hàng). */
use App\Core\Auth;
use App\Core\Session;

$user      = Auth::user();
$cartCount = array_sum((array) Session::get('cart', []));
?>
<header class="top">
  <a class="logo" href="<?= e(url()) ?>">
    <?= e(config('app.name')) ?>
    <small><?= e(config('app.tagline')) ?></small>
  </a>

  <form class="search" role="search" action="<?= e(url('tim-kiem')) ?>" method="get">
    <select name="the_loai" aria-label="Thể loại">
      <option value="">Tất cả</option>
      <?php /* TODO: lặp danh sách TheLoai từ CSDL */ ?>
    </select>
    <input type="search" name="q"
           value="<?= e(is_string($_GET['q'] ?? null) ? $_GET['q'] : '') ?>"
           placeholder="Tìm tên sách, tác giả..." aria-label="Tìm kiếm">
    <button type="submit">Tìm</button>
  </form>

  <?php if ($user): ?>
    <!-- KHÁCH HÀNG ĐÃ ĐĂNG NHẬP: giỏ hàng + menu tài khoản -->
    <div class="actions">
      <a class="icon-btn" href="<?= e(url('gio-hang')) ?>" aria-label="Giỏ hàng">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
          <path d="M3 4h3l2 11h10l2-8H7"/><circle cx="9" cy="20" r="1.5"/><circle cx="17" cy="20" r="1.5"/>
        </svg>
        <?php if ($cartCount > 0): ?><span class="badge"><?= (int) $cartCount ?></span><?php endif; ?>
      </a>

      <div class="account">
        <button class="icon-btn" type="button" aria-label="Tài khoản của <?= e($user['name']) ?>" aria-haspopup="true">
          <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <circle cx="12" cy="8" r="4"/><path d="M4 21c1-5 15-5 16 0"/>
          </svg>
        </button>
        <ul class="account-menu">
          <li><a href="<?= e(url('tai-khoan')) ?>">Hồ sơ</a></li>
          <li><a href="<?= e(url('don-hang')) ?>">Đơn hàng</a></li>
          <li>
            <form action="<?= e(url('dang-xuat')) ?>" method="post">
              <?= csrf_field() ?>
              <button type="submit">Đăng xuất</button>
            </form>
          </li>
        </ul>
      </div>
    </div>
  <?php else: ?>
    <!-- KHÁCH VÃNG LAI: không có giỏ hàng / tài khoản -->
    <div class="auth-btns">
      <a class="btn-outline" href="<?= e(url('dang-nhap')) ?>">Đăng nhập</a>
      <a class="btn-solid" href="<?= e(url('dang-ky')) ?>">Đăng ký</a>
    </div>
  <?php endif; ?>
</header>
